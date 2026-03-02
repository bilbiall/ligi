<?php

namespace App\Http\Controllers;

use App\Models\MatchEvent;
use App\Models\TeamMatch;
use App\Models\TeamSettings;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MatchController extends Controller
{
    private function availableFormations(): array
    {
        $defaults = [
            ['id' => '4-3-3', 'label' => '4-3-3'],
            ['id' => '4-4-2', 'label' => '4-4-2'],
            ['id' => '3-5-2', 'label' => '3-5-2'],
            ['id' => '4-2-3-1', 'label' => '4-2-3-1'],
        ];

        $raw = TeamSettings::getValue('formation_presets', '[]') ?: '[]';
        $custom = json_decode($raw, true);
        $custom = is_array($custom) ? $custom : [];

        return collect($defaults)
            ->concat(collect($custom)->map(fn ($preset) => [
                'id' => (string) ($preset['id'] ?? ''),
                'label' => (string) ($preset['name'] ?? 'Custom Preset'),
            ]))
            ->filter(fn ($formation) => !empty($formation['id']))
            ->unique('id')
            ->values()
            ->all();
    }

    private function mapMatchCard(TeamMatch $match): array
    {
        $ourGoals = (int) $match->players()->sum('match_player.goals');
        $opponentGoals = (int) $match->events()
            ->where('team_side', MatchEvent::TEAM_OPPONENT)
            ->whereIn('event_type', [MatchEvent::TYPE_GOAL, MatchEvent::TYPE_PENALTY])
            ->count();

        return [
            'id' => $match->id,
            'opponent' => $match->opponent,
            'match_date' => $match->match_date,
            'location' => $match->location,
            'category' => $match->category,
            'formation' => $match->formation,
            'our_score' => $ourGoals,
            'opponent_score' => $opponentGoals,
        ];
    }

    private function getMatchesList(string $sort)
    {
        return TeamMatch::query()
            ->orderBy('match_date', $sort)
            ->get(['id', 'opponent', 'match_date', 'location', 'category', 'formation'])
            ->map(fn (TeamMatch $match): array => $this->mapMatchCard($match));
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $sort = $request->string('sort')->lower()->value() === 'desc' ? 'desc' : 'asc';

        $matches = $this->getMatchesList($sort);

        return Inertia::render('Matches/Index', [
            'matches' => $matches,
            'sort' => $sort,
        ]);
    }

    public function publicIndex(Request $request): Response
    {
        $sort = $request->string('sort')->lower()->value() === 'desc' ? 'desc' : 'asc';

        return Inertia::render('Matches/PublicIndex', [
            'matches' => $this->getMatchesList($sort),
            'sort' => $sort,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        $this->authorize('create', TeamMatch::class);

        return Inertia::render('Matches/CreateEdit', [
            'match' => null,
            'availableCategories' => TeamMatch::CATEGORIES,
            'availableFormations' => $this->availableFormations(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', TeamMatch::class);

        $validated = $request->validate([
            'opponent' => ['required', 'string', 'max:255'],
            'match_date' => ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in(TeamMatch::CATEGORIES)],
            'formation' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
        ]);

        TeamMatch::create($validated);

        return redirect()->route('matches.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(TeamMatch $teamMatch): Response
    {
        $teamMatch->load([
            'players' => fn ($query) => $query->orderBy('jersey_number'),
            'events' => fn ($query) => $query->orderBy('minute')->orderBy('id'),
        ]);

        $viewingUser = auth()->user();
        $players = $teamMatch->players;

        $availablePlayers = User::query()
            ->where('role', User::ROLE_PLAYER)
            ->orderBy('jersey_number')
            ->get(['id', 'name', 'position', 'jersey_number']);

        $ourGoals = (int) $teamMatch->players->sum('pivot.goals');
        $opponentGoals = (int) $teamMatch->events
            ->where('team_side', MatchEvent::TEAM_OPPONENT)
            ->whereIn('event_type', [MatchEvent::TYPE_GOAL, MatchEvent::TYPE_PENALTY])
            ->count();

        $eventTimeline = $teamMatch->events
            ->map(fn (MatchEvent $event) => [
                'id' => $event->id,
                'team_side' => $event->team_side,
                'event_type' => $event->event_type,
                'minute' => (int) $event->minute,
                'user_id' => $event->user_id,
                'player_name' => $event->player_name,
                'details' => $event->details,
            ])
            ->values();

        return Inertia::render('Matches/Show', [
            'match' => $teamMatch,
            'startingLineup' => $players->where('pivot.is_starter', true)->values(),
            'substitutes' => $players->where('pivot.is_starter', false)->values(),
            'availablePlayers' => $availablePlayers,
            'eventTimeline' => $eventTimeline,
            'matchScore' => [
                'our' => $ourGoals,
                'opponent' => $opponentGoals,
            ],
            'canEditStats' => $viewingUser->isCoachOrCaptain(),
            'canEditMatch' => $viewingUser->isCoachOrCaptain(),
            'availableEventTypes' => MatchEvent::EVENT_TYPES,
        ]);
    }

    public function publicShow(TeamMatch $teamMatch): Response
    {
        $teamMatch->load([
            'players' => fn ($query) => $query->orderBy('jersey_number'),
            'events' => fn ($query) => $query->orderBy('minute')->orderBy('id'),
        ]);

        $ourGoals = (int) $teamMatch->players->sum('pivot.goals');
        $opponentGoals = (int) $teamMatch->events
            ->where('team_side', MatchEvent::TEAM_OPPONENT)
            ->whereIn('event_type', [MatchEvent::TYPE_GOAL, MatchEvent::TYPE_PENALTY])
            ->count();

        $eventTimeline = $teamMatch->events
            ->map(fn (MatchEvent $event) => [
                'id' => $event->id,
                'team_side' => $event->team_side,
                'event_type' => $event->event_type,
                'minute' => (int) $event->minute,
                'user_id' => $event->user_id,
                'player_name' => $event->player_name,
                'details' => $event->details,
            ])
            ->values();

        return Inertia::render('Matches/PublicShow', [
            'match' => $teamMatch,
            'startingLineup' => $teamMatch->players->where('pivot.is_starter', true)->values(),
            'substitutes' => $teamMatch->players->where('pivot.is_starter', false)->values(),
            'eventTimeline' => $eventTimeline,
            'matchScore' => [
                'our' => $ourGoals,
                'opponent' => $opponentGoals,
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TeamMatch $teamMatch): Response
    {
        $this->authorize('update', $teamMatch);

        return Inertia::render('Matches/CreateEdit', [
            'match' => $teamMatch,
            'availableCategories' => TeamMatch::CATEGORIES,
            'availableFormations' => $this->availableFormations(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TeamMatch $teamMatch)
    {
        $this->authorize('update', $teamMatch);

        $validated = $request->validate([
            'opponent' => ['required', 'string', 'max:255'],
            'match_date' => ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in(TeamMatch::CATEGORIES)],
            'formation' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
        ]);

        $teamMatch->update($validated);

        return redirect()->route('matches.show', $teamMatch);
    }

    public function updateEvents(Request $request, TeamMatch $teamMatch)
    {
        $this->authorize('update', $teamMatch);

        $validated = $request->validate([
            'events' => ['required', 'array'],
            'events.*.team_side' => ['required', 'string', Rule::in([MatchEvent::TEAM_OUR, MatchEvent::TEAM_OPPONENT])],
            'events.*.event_type' => ['required', 'string', Rule::in(MatchEvent::EVENT_TYPES)],
            'events.*.minute' => ['required', 'integer', 'min:0', 'max:130'],
            'events.*.user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_PLAYER))],
            'events.*.player_name' => ['nullable', 'string', 'max:255'],
            'events.*.details' => ['nullable', 'string', 'max:1000'],
        ]);

        $teamMatch->events()->delete();

        foreach ($validated['events'] as $event) {
            $teamMatch->events()->create([
                'team_side' => $event['team_side'],
                'event_type' => $event['event_type'],
                'minute' => $event['minute'],
                'user_id' => $event['team_side'] === MatchEvent::TEAM_OUR ? ($event['user_id'] ?? null) : null,
                'player_name' => $event['team_side'] === MatchEvent::TEAM_OUR
                    ? null
                    : ($event['player_name'] ?? null),
                'details' => $event['details'] ?? null,
            ]);
        }

        return redirect()->route('matches.show', $teamMatch)->with('success', 'Match highlights updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TeamMatch $teamMatch)
    {
        $this->authorize('delete', $teamMatch);

        $teamMatch->delete();

        return redirect()->route('matches.index');
    }
}
