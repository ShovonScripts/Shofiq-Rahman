<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\StatusUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class StatusUpdateController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $status = trim((string) $request->query('status', ''));

        $updates = StatusUpdate::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when(in_array($status, ['draft', 'published'], true), fn ($q) => $q->where('status', $status))
            ->with('author:id,name')
            ->feedOrder()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (StatusUpdate $item) => [
                'id' => $item->id,
                'content' => $item->content,
                'image_url' => $item->image_url,
                'mood' => $item->mood,
                'is_pinned' => (bool) $item->is_pinned,
                'status' => $item->status,
                'published_at' => optional($item->published_at)->format('d M Y, h:i A'),
                'published_human' => optional($item->published_at)->diffForHumans(),
                'author_name' => $item->author?->name,
            ]);

        return Inertia::render('Dashboard/Alapcharita/Index', [
            'updates' => $updates,
            'filters' => ['status' => $status],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'content' => ['nullable', 'string', 'max:5000', 'required_without:image'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:8192', 'required_without:content'],
            'mood' => ['nullable', 'string', 'max:60'],
            'is_pinned' => ['nullable', 'boolean'],
            'status' => ['required', 'in:draft,published'],
        ], [
            'content.required_without' => 'লেখা অথবা ছবি—অন্তত একটি দিন।',
            'image.required_without' => 'লেখা অথবা ছবি—অন্তত একটি দিন।',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = app(\App\Services\ImageOptimizationService::class)->store(
                $request->file('image'),
                'alapcharita',
                maxWidth: 1600,
                maxHeight: 1600,
                quality: 82
            );
        }

        StatusUpdate::create([
            'user_id' => $request->user()->id,
            'content' => trim((string) ($data['content'] ?? '')) ?: null,
            'image' => $imagePath,
            'mood' => trim((string) ($data['mood'] ?? '')) ?: null,
            'is_pinned' => $request->boolean('is_pinned'),
            'status' => $data['status'],
            'published_at' => $data['status'] === 'published' ? now() : null,
        ]);

        return redirect()->route('dashboard.alapcharita.index')
            ->with('success', $data['status'] === 'published' ? 'নতুন আলাপচারিতা প্রকাশিত হয়েছে!' : 'ড্রাফট হিসেবে সেভ হয়েছে।');
    }

    public function edit(Request $request, StatusUpdate $statusUpdate): Response
    {
        $this->authorizeOwner($request, $statusUpdate);

        return Inertia::render('Dashboard/Alapcharita/Edit', [
            'item' => [
                'id' => $statusUpdate->id,
                'content' => $statusUpdate->content ?? '',
                'image_url' => $statusUpdate->image_url,
                'mood' => $statusUpdate->mood ?? '',
                'is_pinned' => (bool) $statusUpdate->is_pinned,
                'status' => $statusUpdate->status,
                'published_at' => optional($statusUpdate->published_at)->format('Y-m-d\TH:i') ?? '',
            ],
        ]);
    }

    public function update(Request $request, StatusUpdate $statusUpdate): RedirectResponse
    {
        $this->authorizeOwner($request, $statusUpdate);

        $data = $request->validate([
            'content' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:8192'],
            'remove_image' => ['nullable', 'boolean'],
            'mood' => ['nullable', 'string', 'max:60'],
            'is_pinned' => ['nullable', 'boolean'],
            'status' => ['required', 'in:draft,published'],
            'published_at' => ['nullable', 'date'],
        ]);

        $content = trim((string) ($data['content'] ?? '')) ?: null;
        $removeImage = $request->boolean('remove_image');
        $hasNewImage = $request->hasFile('image');
        $willHaveImage = $hasNewImage || ($statusUpdate->image && ! $removeImage);

        if (! $content && ! $willHaveImage) {
            return back()->withErrors(['content' => 'লেখা অথবা ছবি—অন্তত একটি থাকতে হবে।']);
        }

        $oldImage = $statusUpdate->image;
        $imagePath = $oldImage;

        if ($hasNewImage) {
            $imagePath = app(\App\Services\ImageOptimizationService::class)->store(
                $request->file('image'),
                'alapcharita',
                maxWidth: 1600,
                maxHeight: 1600,
                quality: 82
            );
        } elseif ($removeImage) {
            $imagePath = null;
        }

        $publishedAt = $data['status'] === 'published'
            ? (! empty($data['published_at']) ? $data['published_at'] : ($statusUpdate->published_at ?? now()))
            : null;

        $statusUpdate->update([
            'content' => $content,
            'image' => $imagePath,
            'mood' => trim((string) ($data['mood'] ?? '')) ?: null,
            'is_pinned' => $request->boolean('is_pinned'),
            'status' => $data['status'],
            'published_at' => $publishedAt,
        ]);

        if ($oldImage && $imagePath !== $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('dashboard.alapcharita.index')
            ->with('success', 'আলাপচারিতা আপডেট হয়েছে।');
    }

    public function togglePin(Request $request, StatusUpdate $statusUpdate): RedirectResponse
    {
        $this->authorizeOwner($request, $statusUpdate);

        $statusUpdate->update(['is_pinned' => ! $statusUpdate->is_pinned]);

        return back()->with('success', $statusUpdate->is_pinned ? 'পোস্টটি পিন করা হয়েছে।' : 'পোস্টটি আনপিন করা হয়েছে।');
    }

    public function toggleStatus(Request $request, StatusUpdate $statusUpdate): RedirectResponse
    {
        $this->authorizeOwner($request, $statusUpdate);

        $next = $statusUpdate->status === 'published' ? 'draft' : 'published';
        $statusUpdate->update([
            'status' => $next,
            'published_at' => $next === 'published' ? ($statusUpdate->published_at ?? now()) : null,
        ]);

        return back()->with('success', $next === 'published' ? 'পোস্টটি প্রকাশ করা হয়েছে।' : 'পোস্টটি ড্রাফটে রাখা হয়েছে।');
    }

    public function destroy(Request $request, StatusUpdate $statusUpdate): RedirectResponse
    {
        $this->authorizeOwner($request, $statusUpdate);

        $image = $statusUpdate->image;
        $statusUpdate->delete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return redirect()->route('dashboard.alapcharita.index')
            ->with('success', 'আলাপচারিতা মুছে ফেলা হয়েছে।');
    }

    protected function authorizeOwner(Request $request, StatusUpdate $statusUpdate): void
    {
        $user = $request->user();
        if (! $user->isAdmin() && (int) $statusUpdate->user_id !== (int) $user->id) {
            abort(403);
        }
    }
}
