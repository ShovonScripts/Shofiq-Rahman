<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Series;
use App\Services\SlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SeriesController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $series = Series::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->with('author:id,name')
            ->withCount('posts')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Series $s) => [
                'id' => $s->id,
                'title' => $s->title,
                'slug' => $s->slug,
                'status' => $s->status,
                'posts_count' => (int) $s->posts_count,
                'author' => $s->author?->name,
                'created_at' => optional($s->created_at)->toDateString(),
            ]);

        return Inertia::render('Dashboard/Series/Index', [
            'seriesList' => $series,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Dashboard/Series/Create');
    }

    public function store(Request $request, SlugService $slugService): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:series,slug'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:draft,published'],
        ]);

        $slug = trim((string) ($data['slug'] ?? '')) !== ''
            ? Str::slug($data['slug'])
            : $slugService->generateUniqueSlug(new Series, $data['title']);

        if (Series::where('slug', $slug)->exists()) {
            $slug = $slugService->generateUniqueSlug(new Series, $slug);
        }

        Series::create([
            'user_id' => $request->user()->id,
            'title' => trim($data['title']),
            'slug' => $slug,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'status' => $data['status'],
        ]);

        return redirect()->route('dashboard.series.index')
            ->with('success', 'Series created successfully.');
    }

    public function edit(Request $request, Series $series): Response
    {
        $this->authorizeSeries($request, $series);

        $chapters = $series->posts()
            ->get(['id', 'title', 'slug', 'status', 'series_order', 'published_at'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'status' => $p->status,
                'series_order' => $p->series_order,
            ]);

        return Inertia::render('Dashboard/Series/Edit', [
            'series' => [
                'id' => $series->id,
                'title' => $series->title,
                'slug' => $series->slug,
                'description' => $series->description ?? '',
                'status' => $series->status,
                'chapters' => $chapters,
            ],
        ]);
    }

    public function update(Request $request, Series $series, SlugService $slugService): RedirectResponse
    {
        $this->authorizeSeries($request, $series);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('series', 'slug')->ignore($series->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:draft,published'],
        ]);

        $slug = trim((string) ($data['slug'] ?? '')) !== ''
            ? Str::slug($data['slug'])
            : $series->slug;

        $series->update([
            'title' => trim($data['title']),
            'slug' => $slug,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'status' => $data['status'],
        ]);

        return redirect()->route('dashboard.series.index')
            ->with('success', 'Series updated successfully.');
    }

    public function destroy(Request $request, Series $series): RedirectResponse
    {
        $this->authorizeSeries($request, $series);

        $series->delete();

        return redirect()->route('dashboard.series.index')
            ->with('success', 'Series deleted.');
    }

    protected function authorizeSeries(Request $request, Series $series): void
    {
        $user = $request->user();
        if (! $user->isAdmin() && (int) $series->user_id !== (int) $user->id) {
            abort(403);
        }
    }
}
