<?php

namespace App\Http\Controllers;

use App\Models\SuspensionClearance;
use App\Models\TrainingAttendance;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PlayerController extends Controller
{
    public function index(): Response
    {
        $players = User::query()
            ->where('role', User::ROLE_PLAYER)
            ->withCount('matches as appearances')
            ->withCount('suspensionClearances as suspension_clearances_count')
            ->selectSub(function ($query) {
                $query->from('match_player')
                    ->selectRaw('COALESCE(SUM(goals), 0)')
                    ->whereColumn('match_player.user_id', 'users.id');
            }, 'total_goals')
            ->selectSub(function ($query) {
                $query->from('match_player')
                    ->selectRaw('COALESCE(SUM(assists), 0)')
                    ->whereColumn('match_player.user_id', 'users.id');
            }, 'total_assists')
            ->selectSub(function ($query) {
                $query->from('match_player')
                    ->selectRaw('COALESCE(SUM(yellow_cards), 0)')
                    ->whereColumn('match_player.user_id', 'users.id');
            }, 'total_yellow_cards')
            ->selectSub(function ($query) {
                $query->from('match_player')
                    ->selectRaw('COALESCE(SUM(CASE WHEN red_cards > 0 OR yellow_cards >= 2 THEN 1 ELSE 0 END), 0)')
                    ->whereColumn('match_player.user_id', 'users.id');
            }, 'total_red_cards')
            ->orderBy('jersey_number')
            ->get()
            ->map(fn (User $player) => [
                'id' => $player->id,
                'name' => $player->name,
                'position' => $player->position,
                'jersey_number' => $player->jersey_number,
                'profile_image_url' => $player->profileImageUrl(),
                'appearances' => (int) ($player->appearances ?? 0),
                'total_goals' => (int) ($player->total_goals ?? 0),
                'total_assists' => (int) ($player->total_assists ?? 0),
                'total_yellow_cards' => (int) ($player->total_yellow_cards ?? 0),
                'total_red_cards' => (int) ($player->total_red_cards ?? 0),
                'is_suspended' => (int) ($player->total_red_cards ?? 0) > (int) ($player->suspension_clearances_count ?? 0),
                'suspension_clearances_count' => (int) ($player->suspension_clearances_count ?? 0),
                'active_suspensions' => max(0, (int) ($player->total_red_cards ?? 0) - (int) ($player->suspension_clearances_count ?? 0)),
            ]);

        return Inertia::render('Players/Index', [
            'players' => $players,
            'canManagePlayers' => auth()->user()->isCoachOrAdmin(),
        ]);
    }

    public function show(User $player): Response
    {
        abort_unless($player->isPlayer(), 404);

        if (auth()->user()->isPlayer() && auth()->id() !== $player->id) {
            abort(403);
        }

        $player->load([
            'matches' => fn ($query) => $query->orderByDesc('match_date'),
            'suspensionClearances' => fn ($query) => $query->latest('cleared_at')->limit(10),
        ]);

        $playerPayload = [
            'id' => $player->id,
            'name' => $player->name,
            'role' => $player->role,
            'position' => $player->position,
            'jersey_number' => $player->jersey_number,
            'date_of_birth' => $player->date_of_birth,
            'height' => $player->height,
            'foot' => $player->foot,
            'playable_positions' => $player->normalizedPlayablePositions(),
            'profile_image_url' => $player->profileImageUrl(),
        ];

        $careerStats = [
            'appearances' => $player->matches->count(),
            'total_goals' => (int) $player->matches->sum('pivot.goals'),
            'total_assists' => (int) $player->matches->sum('pivot.assists'),
            'clean_sheets' => (int) $player->matches->sum('pivot.clean_sheet'),
            'total_yellow_cards' => (int) $player->matches->sum('pivot.yellow_cards'),
            'total_red_cards' => (int) $player->matches->filter(fn ($match) => ((int) ($match->pivot->red_cards ?? 0) > 0) || ((int) ($match->pivot->yellow_cards ?? 0) >= 2))->count(),
        ];

        $clearancesCount = $player->suspensionClearances->count();
        $activeSuspensions = max(0, $careerStats['total_red_cards'] - $clearancesCount);

        $trainingSummary = TrainingAttendance::query()
            ->where('user_id', $player->id)
            ->selectRaw('COUNT(*) as sessions_total')
            ->selectRaw('SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as attended_count')
            ->selectRaw('SUM(CASE WHEN attended = 0 THEN 1 ELSE 0 END) as missed_count')
            ->selectRaw('ROUND(COALESCE(SUM(COALESCE(pace, 0)) / NULLIF(COUNT(*), 0), 0), 2) as avg_pace')
            ->selectRaw('ROUND(COALESCE(SUM(COALESCE(shooting, 0)) / NULLIF(COUNT(*), 0), 0), 2) as avg_shooting')
            ->selectRaw('ROUND(COALESCE(SUM(COALESCE(passing, 0)) / NULLIF(COUNT(*), 0), 0), 2) as avg_passing')
            ->selectRaw('ROUND(COALESCE(SUM(COALESCE(dribbling, 0)) / NULLIF(COUNT(*), 0), 0), 2) as avg_dribbling')
            ->selectRaw('ROUND(COALESCE(SUM(COALESCE(defending, 0)) / NULLIF(COUNT(*), 0), 0), 2) as avg_defending')
            ->selectRaw('ROUND(COALESCE(SUM(COALESCE(physicality, 0)) / NULLIF(COUNT(*), 0), 0), 2) as avg_physicality')
            ->first();

        $trainingAverages = [
            'pace' => (float) ($trainingSummary?->avg_pace ?? 0),
            'shooting' => (float) ($trainingSummary?->avg_shooting ?? 0),
            'passing' => (float) ($trainingSummary?->avg_passing ?? 0),
            'dribbling' => (float) ($trainingSummary?->avg_dribbling ?? 0),
            'defending' => (float) ($trainingSummary?->avg_defending ?? 0),
            'physicality' => (float) ($trainingSummary?->avg_physicality ?? 0),
        ];

        $overallForm = round(collect($trainingAverages)->avg() ?? 0, 2);

        $skillWheel = $this->buildSkillWheel(
            $careerStats,
            $trainingAverages,
            (int) ($trainingSummary?->sessions_total ?? 0)
        );

        return Inertia::render('Players/Show', [
            'player' => $playerPayload,
            'careerStats' => $careerStats,
            'matches' => $player->matches,
            'trainingStats' => [
                'sessions_total' => (int) ($trainingSummary?->sessions_total ?? 0),
                'attended_count' => (int) ($trainingSummary?->attended_count ?? 0),
                'missed_count' => (int) ($trainingSummary?->missed_count ?? 0),
                'overall_form' => $overallForm,
            ],
            'skillWheel' => $skillWheel,
            'isSuspended' => $activeSuspensions > 0,
            'suspensionSummary' => [
                'total_red_cards' => $careerStats['total_red_cards'],
                'clearances_count' => $clearancesCount,
                'active_suspensions' => $activeSuspensions,
            ],
            'canManagePlayers' => auth()->user()->isCoachOrAdmin(),
            'availablePositions' => User::POSITIONS,
            'availableFeet' => ['left', 'right', 'both'],
        ]);
    }

    public function clearSuspension(Request $request, User $player): RedirectResponse
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);
        abort_unless($player->isPlayer(), 404);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $redEvents = (int) $player->matches()
            ->selectRaw('COALESCE(SUM(CASE WHEN red_cards > 0 OR yellow_cards >= 2 THEN 1 ELSE 0 END), 0) as red_events')
            ->value('red_events');

        $clearances = (int) $player->suspensionClearances()->count();

        if ($redEvents <= $clearances) {
            return back()->withErrors([
                'suspension' => 'No active suspension to clear for this player.',
            ]);
        }

        SuspensionClearance::create([
            'user_id' => $player->id,
            'cleared_by' => auth()->id(),
            'note' => $validated['note'] ?? null,
            'cleared_at' => now(),
        ]);

        return redirect()->route('players.show', $player)->with('success', 'Suspension cleared for this player.');
    }

    private function buildSkillWheel(array $careerStats, array $trainingAverages, int $trainingSessionsTotal): array
    {
        $apps = max(1, (int) ($careerStats['appearances'] ?? 0));
        $goalsPerGame = ((int) ($careerStats['total_goals'] ?? 0)) / $apps;
        $assistsPerGame = ((int) ($careerStats['total_assists'] ?? 0)) / $apps;
        $cleanSheetRate = ((int) ($careerStats['clean_sheets'] ?? 0)) / $apps;
        $disciplinePenalty = min(18, (((int) ($careerStats['total_red_cards'] ?? 0)) * 6) + (((int) ($careerStats['total_yellow_cards'] ?? 0)) * 0.8));

        $base = static fn (float $value) => $trainingSessionsTotal > 0 ? max(0, min(100, $value)) : 55;
        $clamp = static fn (float $value): int => (int) max(1, min(100, round($value)));

        return [
            'PAC' => $clamp(($base($trainingAverages['pace']) * 0.75) + min(15, $goalsPerGame * 10) + min(8, $apps * 0.35) - ($disciplinePenalty * 0.15)),
            'SHO' => $clamp(($base($trainingAverages['shooting']) * 0.7) + min(28, $goalsPerGame * 24) + min(8, $assistsPerGame * 8) - ($disciplinePenalty * 0.1)),
            'PAS' => $clamp(($base($trainingAverages['passing']) * 0.75) + min(24, $assistsPerGame * 22) + min(8, $apps * 0.25)),
            'DRI' => $clamp(($base($trainingAverages['dribbling']) * 0.8) + min(12, $goalsPerGame * 8) + min(10, $assistsPerGame * 10)),
            'DEF' => $clamp(($base($trainingAverages['defending']) * 0.72) + min(24, $cleanSheetRate * 34) + min(8, $apps * 0.2) - ($disciplinePenalty * 0.2)),
            'PHY' => $clamp(($base($trainingAverages['physicality']) * 0.8) + min(14, $apps * 0.45) + min(8, $cleanSheetRate * 10) - ($disciplinePenalty * 0.18)),
        ];
    }

    public function update(Request $request, User $player): RedirectResponse
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);
        abort_unless($player->isPlayer(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', Rule::in(User::POSITIONS)],
            'playable_positions' => ['nullable', 'array', 'max:5'],
            'playable_positions.*' => ['string', Rule::in(User::POSITIONS), 'distinct'],
            'jersey_number' => [
                'nullable',
                'integer',
                'between:1,99',
                Rule::unique('users', 'jersey_number')
                    ->where(fn ($query) => $query->where('role', User::ROLE_PLAYER))
                    ->ignore($player->id),
            ],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'height' => ['nullable', 'integer', 'between:90,230'],
            'foot' => ['nullable', 'string', Rule::in(['left', 'right', 'both'])],
        ]);

        $playablePositions = collect($validated['playable_positions'] ?? [])
            ->map(fn ($position) => strtoupper((string) $position))
            ->filter(fn ($position) => in_array($position, User::POSITIONS, true))
            ->values();

        $primaryPosition = $validated['position'] ?? null;
        if (!$primaryPosition && $playablePositions->isNotEmpty()) {
            $primaryPosition = $playablePositions->first();
        }

        if ($primaryPosition && !$playablePositions->contains($primaryPosition)) {
            $playablePositions->prepend($primaryPosition);
        }

        $player->update([
            'name' => $validated['name'],
            'position' => $primaryPosition,
            'playable_positions' => $playablePositions->all(),
            'jersey_number' => $validated['jersey_number'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'height' => $validated['height'] ?? null,
            'foot' => $validated['foot'] ?? null,
        ]);

        return redirect()->route('players.show', $player)->with('success', 'Player profile updated.');
    }
}
