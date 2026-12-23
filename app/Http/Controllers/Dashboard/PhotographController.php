<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Photograph;
use App\Models\Setting;
use App\Services\ImageOptimizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PhotographController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $status = trim((string) $request->query('status', ''));

        $photos = Photograph::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when(in_array($status, ['draft', 'published'], true), fn ($q) => $q->where('status', $status))
            ->withCount(['likes', 'comments'])
            ->galleryOrder()
            ->paginate(18)
            ->withQueryString()
            ->through(fn (Photograph $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'caption' => $p->caption,
                'image_url' => $p->image_url,
                'location' => $p->location,
                'taken_at' => optional($p->taken_at)->format('d M Y'),
                'is_featured' => (bool) $p->is_featured,
                'status' => $p->status,
                'likes_count' => (int) $p->likes_count,
                'comments_count' => (int) $p->comments_count,
            ]);

        $publishedCount = Photograph::published()->count();

        return Inertia::render('Dashboard/Photography/Index', [
            'photos' => $photos,
            'filters' => ['status' => $status],
            'photographyEnabled' => Setting::get('photography_enabled', '0') === '1',
            'publishedCount' => $publishedCount,
        ]);
    }

    public function store(Request $request, ImageOptimizationService $optimizer): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'caption' => ['nullable', 'string', 'max:2000'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:10240'],
            'location' => ['nullable', 'string', 'max:160'],
            'taken_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'status' => ['required', 'in:draft,published'],
        ]);

        $imagePath = $optimizer->store(
            $request->file('image'),
            'photography',
            maxWidth: 1920,
            maxHeight: 1920,
            quality: 84
        );

        Photograph::create([
            'user_id' => $request->user()->id,
            'title' => trim($data['title']),
            'caption' => trim((string) ($data['caption'] ?? '')) ?: null,
            'image' => $imagePath,
            'location' => trim((string) ($data['location'] ?? '')) ?: null,
            'taken_at' => $data['taken_at'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'status' => $data['status'],
        ]);

        // Auto-turn ON photography when a published photo is uploaded
        if ($data['status'] === 'published') {
            Setting::set('photography_enabled', '1');
        }

        $this->clearCaches();

        return redirect()->route('dashboard.photography.index')
            ->with('success', $data['status'] === 'published'
                ? 'ছবি আপলোড হয়েছে এবং ফটোগ্রাফি সেকশন স্বয়ংক্রিয়ভাবে চালু হয়েছে!'
                : 'ছবিটি ড্রাফট হিসেবে সেভ হয়েছে।');
    }

    public function edit(Request $request, Photograph $photograph): Response
    {
        $this->authorizeOwner($request, $photograph);

        return Inertia::render('Dashboard/Photography/Edit', [
            'photo' => [
                'id' => $photograph->id,
                'title' => $photograph->title,
                'caption' => $photograph->caption ?? '',
                'image_url' => $photograph->image_url,
                'location' => $photograph->location ?? '',
                'taken_at' => optional($photograph->taken_at)->toDateString() ?? '',
                'is_featured' => (bool) $photograph->is_featured,
                'status' => $photograph->status,
            ],
        ]);
    }

    public function update(Request $request, Photograph $photograph, ImageOptimizationService $optimizer): RedirectResponse
    {
        $this->authorizeOwner($request, $photograph);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'caption' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:10240'],
            'location' => ['nullable', 'string', 'max:160'],
            'taken_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'status' => ['required', 'in:draft,published'],
        ]);

        $oldImage = $photograph->image;
        $newImage = null;

        if ($request->hasFile('image')) {
            $newImage = $optimizer->store(
                $request->file('image'),
                'photography',
                maxWidth: 1920,
                maxHeight: 1920,
                quality: 84
            );
        }

        $photograph->update([
            'title' => trim($data['title']),
            'caption' => trim((string) ($data['caption'] ?? '')) ?: null,
            'image' => $newImage ?: $oldImage,
            'location' => trim((string) ($data['location'] ?? '')) ?: null,
            'taken_at' => $data['taken_at'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'status' => $data['status'],
        ]);

        if ($newImage && $oldImage && $oldImage !== $newImage) {
            Storage::disk('public')->delete($oldImage);
        }

        // Sync auto ON/OFF if no published photos remain
        if ($data['status'] === 'published' && Setting::get('photography_enabled', '0') !== '1') {
            Setting::set('photography_enabled', '1');
        } elseif (! Photograph::published()->exists()) {
            Setting::set('photography_enabled', '0');
        }

        $this->clearCaches();

        return redirect()->route('dashboard.photography.index')
            ->with('success', 'ছবিটি আপডেট করা হয়েছে।');
    }

    public function toggleSection(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $current = Setting::get('photography_enabled', '0') === '1';
        $next = ! $current;

        if ($next && ! Photograph::published()->exists()) {
            return back()->with('error', 'ফটোগ্রাফি চালু করতে অন্তত ১টি প্রকাশিত (Published) ছবি আপলোড করুন।');
        }

        Setting::set('photography_enabled', $next ? '1' : '0');
        $this->clearCaches();

        return back()->with('success', $next ? 'ফটোগ্রাফি পেজ চালু করা হয়েছে।' : 'ফটোগ্রাফি পেজ বন্ধ করা হয়েছে।');
    }

    public function toggleStatus(Request $request, Photograph $photograph): RedirectResponse
    {
        $this->authorizeOwner($request, $photograph);

        $next = $photograph->status === 'published' ? 'draft' : 'published';
        $photograph->update(['status' => $next]);

        if ($next === 'published') {
            Setting::set('photography_enabled', '1');
        } elseif (! Photograph::published()->exists()) {
            Setting::set('photography_enabled', '0');
        }

        $this->clearCaches();

        return back()->with('success', $next === 'published' ? 'ছবিটি প্রকাশ করা হয়েছে।' : 'ছবিটি ড্রাফটে রাখা হয়েছে।');
    }

    public function toggleFeatured(Request $request, Photograph $photograph): RedirectResponse
    {
        $this->authorizeOwner($request, $photograph);

        $photograph->update(['is_featured' => ! $photograph->is_featured]);

        return back()->with('success', $photograph->is_featured ? 'ছবিটি ফিচার্ড করা হয়েছে।' : 'ফিচার্ড থেকে সরানো হয়েছে।');
    }

    public function destroy(Request $request, Photograph $photograph): RedirectResponse
    {
        $this->authorizeOwner($request, $photograph);

        $image = $photograph->image;
        $photograph->likes()->delete();
        $photograph->comments()->delete();
        $photograph->delete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        // Auto-turn OFF when the last published photo is deleted
        if (! Photograph::published()->exists()) {
            Setting::set('photography_enabled', '0');
        }

        $this->clearCaches();

        return redirect()->route('dashboard.photography.index')
            ->with('success', 'ছবিটি মুছে ফেলা হয়েছে।');
    }

    protected function authorizeOwner(Request $request, Photograph $photograph): void
    {
        $user = $request->user();
        if (! $user->isAdmin() && (int) $photograph->user_id !== (int) $user->id) {
            abort(403);
        }
    }

    protected function clearCaches(): void
    {
        Cache::forget('settings.all');
        Cache::forget('sitemap.xml');
    }
}
