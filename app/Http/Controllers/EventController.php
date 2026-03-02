<?php

namespace App\Http\Controllers;

use App\Models\TeamSettings;
use App\Models\TeamMatch;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function publicIndex(): Response
    {
        $clubEvents = collect($this->getHomepageEvents())
            ->map(fn (array $event) => [
                'id' => $event['id'] ?? (string) Str::uuid(),
                'type' => 'club',
                'name' => $event['name'],
                'date' => $event['date'],
                'time' => $event['time'] ?: 'TBD',
                'location' => $event['location'] ?: 'TBD',
                'description' => $event['description'] ?: 'HubFC event update.',
            ]);

        $upcomingMatches = TeamMatch::query()
            ->where('match_date', '>=', now())
            ->orderBy('match_date')
            ->limit(20)
            ->get(['id', 'opponent', 'match_date', 'location', 'category'])
            ->map(fn (TeamMatch $match) => [
                'id' => 'match-'.$match->id,
                'type' => 'match',
                'name' => 'HubFC vs '.$match->opponent,
                'date' => optional($match->match_date)->format('Y-m-d'),
                'time' => optional($match->match_date)->format('g:i A') ?: 'TBD',
                'location' => $match->location ?: 'TBD',
                'description' => strtoupper((string) ($match->category ?: 'match')).' fixture',
            ]);

        return Inertia::render('Events/Public', [
            'events' => $clubEvents
                ->concat($upcomingMatches)
                ->sortBy('date')
                ->values()
                ->all(),
            'canLogin' => \Illuminate\Support\Facades\Route::has('login'),
        ]);
    }

    public function index(): Response
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        return Inertia::render('Events/Index', [
            'events' => $this->getHomepageEvents(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'date' => ['required', 'date'],
            'time' => ['required', 'string', 'max:40'],
            'location' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:500'],
        ]);

        $events = $this->getHomepageEvents();
        $events[] = [
            'id' => (string) Str::uuid(),
            ...$validated,
        ];

        $this->setHomepageEvents($events);

        return back()->with('success', 'Event created successfully.');
    }

    public function update(Request $request, string $eventId)
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'date' => ['required', 'date'],
            'time' => ['required', 'string', 'max:40'],
            'location' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:500'],
        ]);

        $events = collect($this->getHomepageEvents())
            ->map(function (array $event) use ($eventId, $validated) {
                if (($event['id'] ?? null) !== $eventId) {
                    return $event;
                }

                return [
                    'id' => $eventId,
                    ...$validated,
                ];
            })
            ->values()
            ->all();

        $this->setHomepageEvents($events);

        return back()->with('success', 'Event updated successfully.');
    }

    public function destroy(string $eventId)
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $events = collect($this->getHomepageEvents())
            ->reject(fn (array $event) => ($event['id'] ?? null) === $eventId)
            ->values()
            ->all();

        $this->setHomepageEvents($events);

        return back()->with('success', 'Event deleted successfully.');
    }

    private function getHomepageEvents(): array
    {
        $decoded = json_decode(TeamSettings::getValue('homepage_events', '[]') ?: '[]', true);

        if (!is_array($decoded)) {
            return [];
        }

        return collect($decoded)
            ->filter(fn ($event) => is_array($event) && !empty($event['name']) && !empty($event['date']))
            ->map(fn ($event) => [
                'id' => $event['id'] ?? (string) Str::uuid(),
                'name' => (string) ($event['name'] ?? ''),
                'date' => (string) ($event['date'] ?? ''),
                'time' => (string) ($event['time'] ?? ''),
                'location' => (string) ($event['location'] ?? ''),
                'description' => (string) ($event['description'] ?? ''),
            ])
            ->sortBy('date')
            ->values()
            ->all();
    }

    private function setHomepageEvents(array $events): void
    {
        TeamSettings::setValue('homepage_events', json_encode(array_values($events)));
    }
}
