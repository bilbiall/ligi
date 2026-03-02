<?php

namespace App\Http\Controllers;

use App\Models\TeamSelection;
use App\Models\TeamSettings;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    private const SLOT_COORDINATES = [
        'GK' => ['left' => 50, 'top' => 10],
        'LB' => ['left' => 18, 'top' => 30],
        'LCB' => ['left' => 38, 'top' => 24],
        'CB' => ['left' => 50, 'top' => 22],
        'RCB' => ['left' => 62, 'top' => 24],
        'RB' => ['left' => 82, 'top' => 30],
        'LWB' => ['left' => 12, 'top' => 50],
        'RWB' => ['left' => 88, 'top' => 50],
        'LDM' => ['left' => 34, 'top' => 47],
        'CDM' => ['left' => 50, 'top' => 37],
        'RDM' => ['left' => 66, 'top' => 47],
        'LM' => ['left' => 16, 'top' => 52],
        'LCM' => ['left' => 38, 'top' => 46],
        'CM' => ['left' => 50, 'top' => 42],
        'RCM' => ['left' => 62, 'top' => 46],
        'RM' => ['left' => 84, 'top' => 52],
        'LW' => ['left' => 16, 'top' => 66],
        'LAM' => ['left' => 42, 'top' => 58],
        'CAM' => ['left' => 50, 'top' => 60],
        'RAM' => ['left' => 58, 'top' => 58],
        'RW' => ['left' => 84, 'top' => 66],
        'LF' => ['left' => 40, 'top' => 71],
        'CF' => ['left' => 50, 'top' => 71],
        'RF' => ['left' => 60, 'top' => 71],
        'ST' => ['left' => 50, 'top' => 73],
    ];

    private function buildTeamPageData(bool $canManageSquad): array
    {
        $players = User::query()
            ->where('role', User::ROLE_PLAYER)
            ->withCount('matches as appearances')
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
            ->selectSub(function ($query) {
                $query->from('suspension_clearances')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('suspension_clearances.user_id', 'users.id');
            }, 'suspension_clearances_count')
            ->orderBy('jersey_number')
            ->get(['id', 'name', 'position', 'playable_positions', 'profile_image_path', 'jersey_number'])
            ->map(fn (User $player) => [
                'id' => $player->id,
                'name' => $player->name,
                'position' => $player->position,
                'leadership_role' => $player->leadership_role,
                'playable_positions' => $player->normalizedPlayablePositions(),
                'profile_image_url' => $player->profileImageUrl(),
                'jersey_number' => $player->jersey_number,
                'appearances' => (int) ($player->appearances ?? 0),
                'total_goals' => (int) ($player->total_goals ?? 0),
                'total_assists' => (int) ($player->total_assists ?? 0),
                'total_yellow_cards' => (int) ($player->total_yellow_cards ?? 0),
                'total_red_cards' => (int) ($player->total_red_cards ?? 0),
                'has_red_card' => (int) ($player->total_red_cards ?? 0) > (int) ($player->suspension_clearances_count ?? 0),
            ]);

        $playersById = $players->keyBy('id');

        $selections = TeamSelection::query()
            ->with('user:id,name,position,playable_positions,profile_image_path,jersey_number')
            ->orderBy('sort_order')
            ->get();

        $starters = $selections
            ->where('squad_role', TeamSelection::ROLE_STARTER)
            ->values()
            ->map(function (TeamSelection $selection, int $index) use ($playersById): array {
                $position = $selection->position_override ?: $selection->user?->position ?: 'CM';
                $default = self::SLOT_COORDINATES[$position] ?? [
                    'left' => 24 + (($index % 4) * 16),
                    'top' => 20 + (floor($index / 4) * 12),
                ];

                $statRow = $playersById->get($selection->user?->id) ?? [];

                return [
                    'selection_id' => $selection->id,
                    'id' => $selection->user?->id,
                    'name' => $selection->user?->name,
                    'position' => $position,
                    'leadership_role' => $selection->user?->leadership_role,
                    'playable_positions' => $selection->user?->normalizedPlayablePositions() ?? [],
                    'profile_image_url' => $selection->user?->profileImageUrl(),
                    'jersey_number' => $selection->user?->jersey_number,
                    'appearances' => (int) ($statRow['appearances'] ?? 0),
                    'total_goals' => (int) ($statRow['total_goals'] ?? 0),
                    'total_assists' => (int) ($statRow['total_assists'] ?? 0),
                    'total_yellow_cards' => (int) ($statRow['total_yellow_cards'] ?? 0),
                    'total_red_cards' => (int) ($statRow['total_red_cards'] ?? 0),
                    'has_red_card' => (bool) ($statRow['has_red_card'] ?? false),
                    'sort_order' => $selection->sort_order,
                    'pitch_x' => $selection->pitch_x ?? $default['left'],
                    'pitch_y' => $selection->pitch_y ?? $default['top'],
                ];
            });

        $bench = $selections
            ->where('squad_role', TeamSelection::ROLE_BENCH)
            ->values()
            ->map(function (TeamSelection $selection) use ($playersById): array {
                $statRow = $playersById->get($selection->user?->id) ?? [];

                return [
                    'selection_id' => $selection->id,
                    'id' => $selection->user?->id,
                    'name' => $selection->user?->name,
                    'position' => $selection->position_override ?: $selection->user?->position,
                    'leadership_role' => $selection->user?->leadership_role,
                    'playable_positions' => $selection->user?->normalizedPlayablePositions() ?? [],
                    'profile_image_url' => $selection->user?->profileImageUrl(),
                    'jersey_number' => $selection->user?->jersey_number,
                    'appearances' => (int) ($statRow['appearances'] ?? 0),
                    'total_goals' => (int) ($statRow['total_goals'] ?? 0),
                    'total_assists' => (int) ($statRow['total_assists'] ?? 0),
                    'total_yellow_cards' => (int) ($statRow['total_yellow_cards'] ?? 0),
                    'total_red_cards' => (int) ($statRow['total_red_cards'] ?? 0),
                    'has_red_card' => (bool) ($statRow['has_red_card'] ?? false),
                    'sort_order' => $selection->sort_order,
                ];
            });

        return [
            'starters' => $starters,
            'bench' => $bench,
            'players' => $players,
            'canManageSquad' => $canManageSquad,
            'captainId' => optional(User::query()->where('leadership_role', User::LEADERSHIP_CAPTAIN)->first(['id']))->id,
            'viceCaptainId' => optional(User::query()->where('leadership_role', User::LEADERSHIP_VICE_CAPTAIN)->first(['id']))->id,
            'availablePositions' => User::POSITIONS,
            'savedFormationPresets' => $this->savedFormationPresets(),
        ];
    }

    private function savedFormationPresets(): array
    {
        $raw = TeamSettings::getValue('formation_presets', '[]') ?: '[]';
        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            return [];
        }

        return collect($decoded)
            ->filter(fn ($preset) => is_array($preset) && !empty($preset['id']) && !empty($preset['name']) && is_array($preset['slots'] ?? null))
            ->map(fn ($preset) => [
                'id' => (string) $preset['id'],
                'name' => (string) $preset['name'],
                'slots' => collect($preset['slots'])->map(fn ($slot) => [
                    'position' => (string) ($slot['position'] ?? 'CM'),
                    'x' => (float) ($slot['x'] ?? 50),
                    'y' => (float) ($slot['y'] ?? 50),
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    public function index(): Response
    {
        return Inertia::render('Team/Index', $this->buildTeamPageData(auth()->user()->isCoachOrAdmin()));
    }

    public function publicIndex(): Response
    {
        return Inertia::render('Team/Public', $this->buildTeamPageData(false));
    }

    public function updateSquad(Request $request)
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate([
            'starters' => ['required', 'array', 'max:11'],
            'starters.*.id' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'starters.*.position' => ['nullable', 'string', 'in:'.implode(',', User::POSITIONS)],
            'starters.*.pitch_x' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'starters.*.pitch_y' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'bench' => ['nullable', 'array', 'max:6'],
            'bench.*' => ['integer', 'distinct', 'exists:users,id'],
            'captain_id' => ['nullable', 'integer', 'exists:users,id'],
            'vice_captain_id' => ['nullable', 'integer', 'different:captain_id', 'exists:users,id'],
            'formation_presets' => ['nullable', 'array', 'max:20'],
            'formation_presets.*.id' => ['required', 'string', 'max:120'],
            'formation_presets.*.name' => ['required', 'string', 'max:120'],
            'formation_presets.*.slots' => ['required', 'array', 'max:20'],
            'formation_presets.*.slots.*.position' => ['required', 'string', 'in:'.implode(',', User::POSITIONS)],
            'formation_presets.*.slots.*.x' => ['required', 'numeric', 'min:0', 'max:100'],
            'formation_presets.*.slots.*.y' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $starterRows = collect($validated['starters'])
            ->map(fn (array $row) => [
                'id' => (int) $row['id'],
                'position' => $row['position'] ?? null,
                'pitch_x' => isset($row['pitch_x']) ? (float) $row['pitch_x'] : null,
                'pitch_y' => isset($row['pitch_y']) ? (float) $row['pitch_y'] : null,
            ])
            ->values();

        $starterIds = $starterRows->pluck('id')->values();
        $benchIds = collect($validated['bench'] ?? [])->map(fn ($id) => (int) $id)->values();
        $captainId = isset($validated['captain_id']) ? (int) $validated['captain_id'] : null;
        $viceCaptainId = isset($validated['vice_captain_id']) ? (int) $validated['vice_captain_id'] : null;

        if ($starterIds->intersect($benchIds)->isNotEmpty()) {
            return back()->withErrors([
                'bench' => 'A player cannot be in both starters and bench.',
            ]);
        }

        if ($captainId !== null && !$starterIds->contains($captainId)) {
            return back()->withErrors([
                'captain_id' => 'Captain must be selected from current starters.',
            ]);
        }

        if ($viceCaptainId !== null && !$starterIds->contains($viceCaptainId)) {
            return back()->withErrors([
                'vice_captain_id' => 'Vice Captain must be selected from current starters.',
            ]);
        }

        $allowedPlayerIds = User::query()
            ->where('role', User::ROLE_PLAYER)
            ->pluck('id');

        if ($starterIds->diff($allowedPlayerIds)->isNotEmpty() || $benchIds->diff($allowedPlayerIds)->isNotEmpty()) {
            return back()->withErrors([
                'starters' => 'Only players can be assigned to the squad.',
            ]);
        }

        $redCardedPlayerIds = User::query()
            ->whereIn('id', $starterIds->merge($benchIds)->unique())
            ->where('role', User::ROLE_PLAYER)
            ->whereRaw('(
                SELECT COALESCE(SUM(CASE WHEN red_cards > 0 OR yellow_cards >= 2 THEN 1 ELSE 0 END), 0)
                FROM match_player
                WHERE match_player.user_id = users.id
            ) > (
                SELECT COUNT(*)
                FROM suspension_clearances
                WHERE suspension_clearances.user_id = users.id
            )')
            ->pluck('id');

        if ($redCardedPlayerIds->isNotEmpty()) {
            return back()->withErrors([
                'starters' => 'Players with a red card cannot be selected until cleared.',
            ]);
        }

        $starterPlayers = User::query()
            ->whereIn('id', $starterIds)
            ->get(['id', 'position', 'playable_positions'])
            ->keyBy('id');

        foreach ($starterRows as $row) {
            $starterPlayer = $starterPlayers->get($row['id']);

            if (!$starterPlayer || !$starterPlayer->canPlayPosition($row['position'])) {
                return back()->withErrors([
                    'starters' => 'One or more starters are assigned to positions they are not allocated to play.',
                ]);
            }
        }

        DB::transaction(function () use ($starterRows, $benchIds, $captainId, $viceCaptainId): void {
            TeamSelection::query()->delete();

            foreach ($starterRows as $index => $row) {
                TeamSelection::create([
                    'user_id' => $row['id'],
                    'squad_role' => TeamSelection::ROLE_STARTER,
                    'position_override' => $row['position'],
                    'pitch_x' => $row['pitch_x'],
                    'pitch_y' => $row['pitch_y'],
                    'sort_order' => $index + 1,
                ]);
            }

            foreach ($benchIds as $index => $playerId) {
                TeamSelection::create([
                    'user_id' => $playerId,
                    'squad_role' => TeamSelection::ROLE_BENCH,
                    'sort_order' => $index + 1,
                ]);
            }

            User::query()
                ->where('role', User::ROLE_PLAYER)
                ->whereIn('leadership_role', [User::LEADERSHIP_CAPTAIN, User::LEADERSHIP_VICE_CAPTAIN])
                ->update(['leadership_role' => null]);

            if ($captainId !== null) {
                User::query()->where('id', $captainId)->update(['leadership_role' => User::LEADERSHIP_CAPTAIN]);
            }

            if ($viceCaptainId !== null) {
                User::query()->where('id', $viceCaptainId)->update(['leadership_role' => User::LEADERSHIP_VICE_CAPTAIN]);
            }
        });

        $presets = collect($validated['formation_presets'] ?? [])
            ->map(fn (array $preset) => [
                'id' => (string) $preset['id'],
                'name' => (string) $preset['name'],
                'slots' => collect($preset['slots'])->map(fn (array $slot) => [
                    'position' => (string) $slot['position'],
                    'x' => (float) $slot['x'],
                    'y' => (float) $slot['y'],
                ])->values()->all(),
            ])
            ->values()
            ->all();

        TeamSettings::setValue('formation_presets', json_encode($presets));

        return redirect()->route('team.index')->with('success', 'Team setup saved.');
    }
}
