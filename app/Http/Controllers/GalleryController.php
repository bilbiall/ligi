<?php

namespace App\Http\Controllers;

use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function publicIndex(Request $request): Response
    {
        $this->seedInitialGalleryIfEmpty();

        $selectedCategory = $request->string('category')->value();
        $selectedCategory = $selectedCategory !== '' ? $selectedCategory : null;

        $categories = GalleryCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->withCount(['images' => fn ($query) => $query->where('is_published', true)])
            ->get(['id', 'name', 'slug'])
            ->map(fn (GalleryCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'images_count' => (int) $category->images_count,
            ])
            ->values();

        $imagesPage = $this->galleryQuery($selectedCategory)
            ->paginate(18)
            ->withQueryString();

        return Inertia::render('Gallery/Public', [
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'images' => $imagesPage->getCollection()->map(fn (GalleryImage $image) => $this->mapPublicImage($image))->values(),
            'pagination' => [
                'current_page' => $imagesPage->currentPage(),
                'last_page' => $imagesPage->lastPage(),
                'has_more' => $imagesPage->hasMorePages(),
            ],
        ]);
    }

    public function publicFeed(Request $request): JsonResponse
    {
        $selectedCategory = $request->string('category')->value();
        $selectedCategory = $selectedCategory !== '' ? $selectedCategory : null;

        $imagesPage = $this->galleryQuery($selectedCategory)
            ->paginate(18)
            ->withQueryString();

        return response()->json([
            'images' => $imagesPage->getCollection()->map(fn (GalleryImage $image) => $this->mapPublicImage($image))->values(),
            'pagination' => [
                'current_page' => $imagesPage->currentPage(),
                'last_page' => $imagesPage->lastPage(),
                'has_more' => $imagesPage->hasMorePages(),
            ],
        ]);
    }

    public function index(): Response
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $this->seedInitialGalleryIfEmpty();

        $categories = GalleryCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->withCount('images')
            ->get()
            ->map(fn (GalleryCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'is_active' => (bool) $category->is_active,
                'images_count' => (int) $category->images_count,
            ])
            ->values();

        $images = GalleryImage::query()
            ->with('category:id,name,slug')
            ->latest('id')
            ->limit(80)
            ->get()
            ->map(fn (GalleryImage $image) => [
                'id' => $image->id,
                'title' => $image->title,
                'caption' => $image->caption,
                'image_url' => $image->image_path,
                'is_published' => (bool) $image->is_published,
                'created_at' => $image->created_at?->format('M d, Y'),
                'category' => $image->category ? [
                    'id' => $image->category->id,
                    'name' => $image->category->name,
                    'slug' => $image->category->slug,
                ] : null,
            ])
            ->values();

        return Inertia::render('Gallery/Manage', [
            'categories' => $categories,
            'images' => $images,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug !== '' ? $baseSlug : Str::random(8);

        $counter = 1;
        while (GalleryCategory::query()->where('slug', $slug)->exists()) {
            $counter += 1;
            $slug = $baseSlug.'-'.$counter;
        }

        GalleryCategory::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Gallery category created.');
    }

    public function storeImage(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:gallery_categories,id'],
            'title' => ['nullable', 'string', 'max:180'],
            'caption' => ['nullable', 'string', 'max:1000'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:6144'],
        ]);

        $file = $request->file('image');
        $folder = public_path('img/gallery');

        if (!File::isDirectory($folder)) {
            File::makeDirectory($folder, 0755, true);
        }

        $filename = now()->format('YmdHis').'-'.Str::random(8).'.'.$file->getClientOriginalExtension();
        $file->move($folder, $filename);

        GalleryImage::query()->create([
            'category_id' => (int) $validated['category_id'],
            'title' => $validated['title'] ?: null,
            'caption' => $validated['caption'] ?: null,
            'image_path' => '/img/gallery/'.$filename,
            'is_published' => true,
            'uploaded_by' => auth()->id(),
        ]);

        return back()->with('success', 'Gallery image uploaded.');
    }

    public function destroyImage(GalleryImage $galleryImage): RedirectResponse
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        if ($galleryImage->image_path && str_starts_with($galleryImage->image_path, '/img/gallery/')) {
            $fullPath = public_path(ltrim($galleryImage->image_path, '/'));
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }

        $galleryImage->delete();

        return back()->with('success', 'Gallery image deleted.');
    }

    private function galleryQuery(?string $categorySlug)
    {
        return GalleryImage::query()
            ->with('category:id,name,slug')
            ->where('is_published', true)
            ->when($categorySlug, function ($query, $slug) {
                $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('slug', $slug));
            })
            ->orderByDesc('sort_order')
            ->orderByDesc('id');
    }

    private function mapPublicImage(GalleryImage $image): array
    {
        return [
            'id' => $image->id,
            'title' => $image->title,
            'caption' => $image->caption,
            'image_url' => $image->image_path,
            'category' => $image->category ? [
                'name' => $image->category->name,
                'slug' => $image->category->slug,
            ] : null,
        ];
    }

    private function seedInitialGalleryIfEmpty(): void
    {
        if (GalleryImage::query()->exists()) {
            return;
        }

        $category = GalleryCategory::query()->firstOrCreate(
            ['slug' => 'academy-moments'],
            [
                'name' => 'Academy Moments',
                'description' => 'Highlights from LearningHub Academy football activities.',
                'is_active' => true,
            ]
        );

        $paths = collect([])
            ->concat($this->imagesFromDirectory(public_path('img'), '/img'))
            ->concat($this->imagesFromDirectory(public_path('img/slider'), '/img/slider'))
            ->unique()
            ->values();

        foreach ($paths as $index => $path) {
            GalleryImage::query()->create([
                'category_id' => $category->id,
                'title' => 'HubFC Gallery '.($index + 1),
                'caption' => 'LearningHub Academy football moments',
                'image_path' => $path,
                'sort_order' => 0,
                'is_published' => true,
                'uploaded_by' => auth()->id(),
            ]);
        }
    }

    private function imagesFromDirectory(string $absolutePath, string $publicPrefix)
    {
        if (!File::isDirectory($absolutePath)) {
            return collect([]);
        }

        return collect(File::files($absolutePath))
            ->filter(fn ($file) => in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp', 'avif'], true))
            ->map(fn ($file) => rtrim($publicPrefix, '/').'/'.$file->getFilename())
            ->values();
    }
}
