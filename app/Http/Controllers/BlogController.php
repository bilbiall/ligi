<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\BlogComment;
use App\Models\BlogVote;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class BlogController extends Controller
{
    private function isManagedCoverImage(?string $coverImage): bool
    {
        return is_string($coverImage) && str_starts_with($coverImage, '/storage/blog-covers/');
    }

    private function coverImageStoragePath(?string $coverImage): ?string
    {
        if (! $this->isManagedCoverImage($coverImage)) {
            return null;
        }

        return ltrim(str_replace('/storage/', '', $coverImage), '/');
    }

    private function isManagedComponentImage(?string $imageUrl): bool
    {
        return is_string($imageUrl) && str_starts_with($imageUrl, '/storage/blog-components/');
    }

    private function componentImageStoragePath(?string $imageUrl): ?string
    {
        if (! $this->isManagedComponentImage($imageUrl)) {
            return null;
        }

        return ltrim(str_replace('/storage/', '', $imageUrl), '/');
    }

    private function managedComponentPaths(array $components): array
    {
        return collect($components)
            ->filter(fn ($component) => is_array($component) && ($component['type'] ?? null) === 'image')
            ->map(fn ($component) => $this->componentImageStoragePath($component['url'] ?? null))
            ->filter(fn ($path) => is_string($path) && $path !== '')
            ->unique()
            ->values()
            ->all();
    }

    private function resolveComponentImages(Request $request, array $components): array
    {
        return collect($components)
            ->map(function ($component, $index) use ($request) {
                if (! is_array($component)) {
                    return $component;
                }

                if (($component['type'] ?? null) !== 'image') {
                    unset($component['image_file']);

                    return $component;
                }

                if ($request->hasFile("components.$index.image_file")) {
                    $path = $request->file("components.$index.image_file")->store('blog-components', 'public');
                    $component['url'] = Storage::url($path);
                }

                unset($component['image_file']);

                return $component;
            })
            ->values()
            ->all();
    }

    private function generateFallbackContent(?array $components, ?string $excerpt = null): string
    {
        $parts = collect($components ?? [])
            ->map(function ($component) {
                if (!is_array($component)) {
                    return null;
                }

                return $component['content']
                    ?? $component['text']
                    ?? $component['caption']
                    ?? null;
            })
            ->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->map(fn ($value) => trim($value))
            ->values();

        if ($parts->isEmpty() && filled($excerpt)) {
            return (string) $excerpt;
        }

        return $parts->implode("\n\n");
    }

    public function publicIndex(): Response
    {
        $hasVotesTable = Schema::hasTable('blog_votes');
        $hasCommentsTable = Schema::hasTable('blog_comments');

        $query = Blog::query()
            ->approved()
            ->with('author:id,name,role')
            ->latest('approved_at');

        if ($hasVotesTable) {
            $query->withCount('votes');
        }

        if ($hasCommentsTable) {
            $query->withCount('comments');
        }

        $blogs = $query->get()
            ->map(fn (Blog $blog) => [
                'id' => $blog->id,
                'title' => $blog->title,
                'excerpt' => $blog->excerpt,
                'cover_image' => $blog->cover_image,
                'read_time' => $blog->read_time,
                'created_at' => $blog->created_at,
                'author' => $blog->author?->name,
                'votes_count' => $hasVotesTable ? (int) ($blog->votes_count ?? 0) : 0,
                'comments_count' => $hasCommentsTable ? (int) ($blog->comments_count ?? 0) : 0,
            ]);

        return Inertia::render('Blogs/Public', [
            'blogs' => $blogs,
        ]);
    }

    public function publicShow(Blog $blog): Response
    {
        abort_if($blog->status !== Blog::STATUS_APPROVED, 404);

        $hasVotesTable = Schema::hasTable('blog_votes');
        $hasCommentsTable = Schema::hasTable('blog_comments');

        $relations = ['author:id,name,role,profile_image_path'];
        if ($hasCommentsTable) {
            $relations[] = 'comments.user:id,name,profile_image_path';
        }

        $blog->load($relations);

        if ($hasVotesTable) {
            $blog->loadCount('votes');
        }

        if ($hasCommentsTable) {
            $blog->loadCount('comments');
        }

        $user = auth()->user();
        $hasVoted = false;
        if ($user && Schema::hasTable('blog_votes')) {
            $hasVoted = BlogVote::query()
                ->where('blog_id', $blog->id)
                ->where('user_id', $user->id)
                ->exists();
        }

        $blogPayload = [
            'id' => $blog->id,
            'title' => $blog->title,
            'excerpt' => $blog->excerpt,
            'cover_image' => $blog->cover_image,
            'read_time' => $blog->read_time,
            'created_at' => $blog->created_at,
            'components' => $blog->components,
            'author' => $blog->author?->name,
            'author_avatar' => $blog->author?->profileImageUrl(),
            'votes_count' => $hasVotesTable ? (int) ($blog->votes_count ?? 0) : 0,
            'comments_count' => $hasCommentsTable ? (int) ($blog->comments_count ?? 0) : 0,
            'has_voted' => $hasVoted,
            'comments' => $hasCommentsTable ? $blog->comments->map(fn (BlogComment $comment) => [
                'id' => $comment->id,
                'content' => $comment->content,
                'created_at' => $comment->created_at,
                'user' => [
                    'id' => $comment->user?->id,
                    'name' => $comment->user?->name,
                    'avatar' => $comment->user?->profileImageUrl(),
                ],
            ])->values() : [],
        ];

        return Inertia::render('Blogs/Show', [
            'blog' => $blogPayload,
        ]);
    }

    public function toggleVote(Blog $blog)
    {
        abort_unless(auth()->check(), 403);
        abort_if($blog->status !== Blog::STATUS_APPROVED, 404);

        if (!Schema::hasTable('blog_votes')) {
            return back()->with('error', 'Voting is currently unavailable. Please run migrations.');
        }

        $existing = BlogVote::query()
            ->where('blog_id', $blog->id)
            ->where('user_id', auth()->id())
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            BlogVote::create([
                'blog_id' => $blog->id,
                'user_id' => auth()->id(),
            ]);
        }

        return back();
    }

    public function addComment(Request $request, Blog $blog)
    {
        abort_unless(auth()->check(), 403);
        abort_if($blog->status !== Blog::STATUS_APPROVED, 404);

        if (!Schema::hasTable('blog_comments')) {
            return back()->with('error', 'Comments are currently unavailable. Please run migrations.');
        }

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:1500'],
        ]);

        BlogComment::create([
            'blog_id' => $blog->id,
            'user_id' => auth()->id(),
            'content' => $validated['content'],
        ]);

        return back();
    }

    public function index(): Response
    {
        $user = auth()->user();
        $this->authorize('viewAny', Blog::class);

        $query = Blog::query()->with(['author:id,name,role', 'approver:id,name']);

        if ($user->role === User::ROLE_PLAYER) {
            $query->where('status', Blog::STATUS_APPROVED);
        } elseif ($user->role !== User::ROLE_COACH) {
            $query->where(function ($builder) use ($user) {
                $builder->where('status', Blog::STATUS_APPROVED)
                    ->orWhere('user_id', $user->id);
            });
        }

        $blogs = $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        return Inertia::render('Blogs/Index', [
            'blogs' => $blogs,
            'isCoach' => $user->role === User::ROLE_COACH,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Blog::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string', 'max:10000'],
            'cover_image' => ['nullable', 'string', 'max:500'],
            'cover_image_file' => ['nullable', 'image', 'max:5120'],
            'components' => ['nullable', 'array'],
            'components.*.type' => ['required', 'string', 'in:heading,paragraph,image,link'],
            'components.*.image_file' => ['nullable', 'image', 'max:5120'],
            'read_time' => ['nullable', 'integer', 'min:1'],
        ]);

        $validated['components'] = $this->resolveComponentImages($request, $validated['components'] ?? []);

        if (blank($validated['content'] ?? null)) {
            $validated['content'] = $this->generateFallbackContent(
                $validated['components'] ?? [],
                $validated['excerpt'] ?? null,
            );
        }

        if ($request->hasFile('cover_image_file')) {
            $path = $request->file('cover_image_file')->store('blog-covers', 'public');
            $validated['cover_image'] = Storage::url($path);
        }

        unset($validated['cover_image_file']);

        $status = auth()->user()->role === 'coach' ? Blog::STATUS_APPROVED : Blog::STATUS_PENDING;

        Blog::create([
            ...$validated,
            'user_id' => auth()->id(),
            'status' => $status,
            'approved_by' => $status === Blog::STATUS_APPROVED ? auth()->id() : null,
            'approved_at' => $status === Blog::STATUS_APPROVED ? now() : null,
        ]);

        return redirect()->route('blogs.index');
    }

    public function update(Request $request, Blog $blog)
    {
        $this->authorize('update', $blog);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string', 'max:10000'],
            'cover_image' => ['nullable', 'string', 'max:500'],
            'cover_image_file' => ['nullable', 'image', 'max:5120'],
            'components' => ['nullable', 'array'],
            'components.*.type' => ['required', 'string', 'in:heading,paragraph,image,link'],
            'components.*.image_file' => ['nullable', 'image', 'max:5120'],
            'read_time' => ['nullable', 'integer', 'min:1'],
        ]);

        $oldComponentPaths = $this->managedComponentPaths($blog->components ?? []);
        $validated['components'] = $this->resolveComponentImages($request, $validated['components'] ?? []);

        if (blank($validated['content'] ?? null)) {
            $validated['content'] = $this->generateFallbackContent(
                $validated['components'] ?? [],
                $validated['excerpt'] ?? null,
            );
        }

        if ($request->hasFile('cover_image_file')) {
            $oldPath = $this->coverImageStoragePath($blog->cover_image);
            $path = $request->file('cover_image_file')->store('blog-covers', 'public');
            $validated['cover_image'] = Storage::url($path);

            if ($oldPath) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        unset($validated['cover_image_file']);

        $blog->update($validated);

        $newComponentPaths = $this->managedComponentPaths($validated['components'] ?? []);
        $componentPathsToDelete = array_diff($oldComponentPaths, $newComponentPaths);

        if (! empty($componentPathsToDelete)) {
            Storage::disk('public')->delete($componentPathsToDelete);
        }

        return redirect()->route('blogs.index');
    }

    public function destroy(Blog $blog)
    {
        $this->authorize('delete', $blog);

        $coverImagePath = $this->coverImageStoragePath($blog->cover_image);
        $componentPaths = $this->managedComponentPaths($blog->components ?? []);

        $blog->delete();

        if ($coverImagePath) {
            Storage::disk('public')->delete($coverImagePath);
        }

        if (! empty($componentPaths)) {
            Storage::disk('public')->delete($componentPaths);
        }

        return redirect()->route('blogs.index');
    }

    public function approve(Blog $blog)
    {
        $this->authorize('approve', Blog::class);

        $blog->update([
            'status' => Blog::STATUS_APPROVED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return redirect()->route('blogs.index');
    }

    public function reject(Blog $blog)
    {
        $this->authorize('approve', Blog::class);

        $blog->update([
            'status' => Blog::STATUS_REJECTED,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        return redirect()->route('blogs.index');
    }
}
