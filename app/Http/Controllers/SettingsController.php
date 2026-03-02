<?php

namespace App\Http\Controllers;

use App\Models\TeamJoinRequest;
use App\Models\TeamSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(): Response
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $homepageSlides = $this->getHomepageSlides();
        $joinRequests = collect();
        if (Schema::hasTable('team_join_requests')) {
            $joinRequests = TeamJoinRequest::query()
                ->latest()
                ->limit(40)
                ->get()
                ->map(fn (TeamJoinRequest $request) => [
                    'id' => $request->id,
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'age' => $request->age,
                    'preferred_position' => $request->preferred_position,
                    'experience' => $request->experience,
                    'message' => $request->message,
                    'status' => $request->status,
                    'reviewed_at' => $request->reviewed_at?->toDateTimeString(),
                    'created_at' => $request->created_at?->toDateTimeString(),
                ])
                ->values();
        }

        return Inertia::render('Settings/Index', [
            'teamSettings' => [
                'jerseyColor' => TeamSettings::getValue('jersey_color', '#3b82f6'),
                'goalkeeperJerseyColor' => TeamSettings::getValue('goalkeeper_jersey_color', '#eab308'),
            ],
            'homepageSlides' => $homepageSlides,
            'teamJoinRequests' => $joinRequests,
        ]);
    }

    public function update(Request $request)
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate([
            'jerseyColor' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'goalkeeperJerseyColor' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        TeamSettings::setValue('jersey_color', $validated['jerseyColor']);
        TeamSettings::setValue('goalkeeper_jersey_color', $validated['goalkeeperJerseyColor']);

        return redirect()->route('settings.index')->with('success', 'Team settings saved.');
    }

    public function storeHomepageSlide(Request $request)
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'primaryCtaLabel' => ['nullable', 'string', 'max:60'],
            'primaryCtaUrl' => ['nullable', 'string', 'max:255'],
            'secondaryCtaLabel' => ['nullable', 'string', 'max:60'],
            'secondaryCtaUrl' => ['nullable', 'string', 'max:255'],
            'image' => ['required', 'image', 'max:5120'],
        ]);

        $slides = $this->getHomepageSlides();
        $slides[] = [
            'id' => (string) Str::uuid(),
            'src' => $this->storeSliderImage($request->file('image')),
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? '',
            'primaryCtaLabel' => $validated['primaryCtaLabel'] ?? 'Join Team',
            'primaryCtaUrl' => $validated['primaryCtaUrl'] ?? '#join-team',
            'secondaryCtaLabel' => $validated['secondaryCtaLabel'] ?? 'Recent Matches',
            'secondaryCtaUrl' => $validated['secondaryCtaUrl'] ?? '#upcoming-events',
        ];

        $this->setHomepageSlides($slides);

        return back()->with('success', 'Homepage slide added.');
    }

    public function updateHomepageSlide(Request $request, string $slideId)
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'primaryCtaLabel' => ['nullable', 'string', 'max:60'],
            'primaryCtaUrl' => ['nullable', 'string', 'max:255'],
            'secondaryCtaLabel' => ['nullable', 'string', 'max:60'],
            'secondaryCtaUrl' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        $slides = $this->getHomepageSlides();
        foreach ($slides as &$slide) {
            if (($slide['id'] ?? null) !== $slideId) {
                continue;
            }

            $slide['title'] = $validated['title'];
            $slide['subtitle'] = $validated['subtitle'] ?? '';
            $slide['primaryCtaLabel'] = $validated['primaryCtaLabel'] ?? 'Join Team';
            $slide['primaryCtaUrl'] = $validated['primaryCtaUrl'] ?? '#join-team';
            $slide['secondaryCtaLabel'] = $validated['secondaryCtaLabel'] ?? 'Recent Matches';
            $slide['secondaryCtaUrl'] = $validated['secondaryCtaUrl'] ?? '#upcoming-events';

            if ($request->hasFile('image')) {
                $this->deleteSliderImage($slide['src'] ?? null);
                $slide['src'] = $this->storeSliderImage($request->file('image'));
            }

            break;
        }

        $this->setHomepageSlides($slides);

        return back()->with('success', 'Homepage slide updated.');
    }

    public function destroyHomepageSlide(string $slideId)
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $slides = collect($this->getHomepageSlides());
        $slide = $slides->first(fn ($item) => ($item['id'] ?? null) === $slideId);

        if ($slide) {
            $this->deleteSliderImage($slide['src'] ?? null);
        }

        $this->setHomepageSlides(
            $slides
                ->reject(fn ($item) => ($item['id'] ?? null) === $slideId)
                ->values()
                ->all()
        );

        return back()->with('success', 'Homepage slide removed.');
    }

    public function reorderHomepageSlides(Request $request)
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'string'],
        ]);

        $slides = collect($this->getHomepageSlides());
        $indexed = $slides->keyBy('id');

        $ordered = collect($validated['order'])
            ->map(fn (string $id) => $indexed->get($id))
            ->filter()
            ->values();

        $remaining = $slides
            ->reject(fn ($slide) => in_array($slide['id'], $validated['order'], true))
            ->values();

        $this->setHomepageSlides($ordered->concat($remaining)->values()->all());

        return back()->with('success', 'Slide order updated.');
    }

    public function updateJoinRequest(Request $request, TeamJoinRequest $teamJoinRequest)
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,contacted,approved,rejected'],
        ]);

        $teamJoinRequest->update([
            'status' => $validated['status'],
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Join request status updated.');
    }

    public function destroyJoinRequest(TeamJoinRequest $teamJoinRequest)
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $teamJoinRequest->delete();

        return back()->with('success', 'Join request deleted.');
    }

    private function getHomepageSlides(): array
    {
        $raw = TeamSettings::getValue('homepage_slides', '[]');
        $decoded = json_decode($raw ?: '[]', true);

        if (!is_array($decoded)) {
            return [];
        }

        return collect($decoded)
            ->filter(fn ($slide) => is_array($slide) && !empty($slide['src']))
            ->map(fn ($slide) => [
                'id' => $slide['id'] ?? (string) Str::uuid(),
                'src' => (string) ($slide['src'] ?? ''),
                'title' => (string) ($slide['title'] ?? ''),
                'subtitle' => (string) ($slide['subtitle'] ?? ''),
                'primaryCtaLabel' => (string) ($slide['primaryCtaLabel'] ?? 'Join Team'),
                'primaryCtaUrl' => (string) ($slide['primaryCtaUrl'] ?? '#join-team'),
                'secondaryCtaLabel' => (string) ($slide['secondaryCtaLabel'] ?? 'Recent Matches'),
                'secondaryCtaUrl' => (string) ($slide['secondaryCtaUrl'] ?? '#upcoming-events'),
            ])
            ->values()
            ->all();
    }

    private function setHomepageSlides(array $slides): void
    {
        TeamSettings::setValue('homepage_slides', json_encode(array_values($slides)));
    }

    private function storeSliderImage($file): string
    {
        $directory = public_path('img/slider');

        if (!File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $filename = now()->format('YmdHis').'_'.Str::random(8).'.'.$file->getClientOriginalExtension();
        $file->move($directory, $filename);

        return '/img/slider/'.$filename;
    }

    private function deleteSliderImage(?string $src): void
    {
        if (!$src || !str_starts_with($src, '/img/slider/')) {
            return;
        }

        $fullPath = public_path(ltrim($src, '/'));
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}

