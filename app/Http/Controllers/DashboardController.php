<?php

namespace App\Http\Controllers;

use App\Models\TeamMatch;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $currentUser = auth()->user();

        $upcomingMatches = TeamMatch::query()
            ->where('match_date', '>=', now())
            ->orderBy('match_date')
            ->limit(3)
            ->get();

        $playedMatches = TeamMatch::query()
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('match_player')
                    ->whereColumn('match_player.team_match_id', 'matches.id');
            })
            ->orderBy('match_date')
            ->select([
                'id',
                'opponent',
                'match_date',
            ])
            ->selectSub(function ($query) {
                $query->from('match_player')
                    ->selectRaw('COALESCE(SUM(goals), 0)')
                    ->whereColumn('match_player.team_match_id', 'matches.id');
            }, 'team_goals')
            ->selectSub(function ($query) {
                $query->from('match_player')
                    ->selectRaw('COALESCE(SUM(assists), 0)')
                    ->whereColumn('match_player.team_match_id', 'matches.id');
            }, 'team_assists')
            ->selectSub(function ($query) {
                $query->from('match_player')
                    ->selectRaw('COALESCE(SUM(yellow_cards), 0)')
                    ->whereColumn('match_player.team_match_id', 'matches.id');
            }, 'team_yellow_cards')
            ->selectSub(function ($query) {
                $query->from('match_player')
                    ->selectRaw('COALESCE(SUM(CASE WHEN red_cards > 0 OR yellow_cards >= 2 THEN 1 ELSE 0 END), 0)')
                    ->whereColumn('match_player.team_match_id', 'matches.id');
            }, 'team_red_cards')
            ->selectSub(function ($query) {
                $query->from('match_player')
                    ->selectRaw('COALESCE(SUM(CASE WHEN clean_sheet = 1 AND is_starter = 1 THEN 1 ELSE 0 END), 0)')
                    ->whereColumn('match_player.team_match_id', 'matches.id');
            }, 'clean_sheet_flags')
            ->selectSub(function ($query) {
                $query->from('match_player')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('match_player.team_match_id', 'matches.id');
            }, 'player_rows_count')
            ->get();

        $recentResults = $playedMatches
            ->sortByDesc('match_date')
            ->take(3)
            ->values();

        $played = $playedMatches->count();
        $goalsFor = (int) $playedMatches->sum('team_goals');
        $assists = (int) $playedMatches->sum('team_assists');
        $yellowCards = (int) $playedMatches->sum('team_yellow_cards');
        $redCards = (int) $playedMatches->sum('team_red_cards');
        $cleanSheets = $playedMatches->filter(fn (TeamMatch $match) => (int) $match->clean_sheet_flags > 0)->count();
        $avgGoals = $played > 0 ? round($goalsFor / $played, 2) : 0;

        $teamSummary = [
            'played' => $played,
            'goals_for' => $goalsFor,
            'assists' => $assists,
            'yellow_cards' => $yellowCards,
            'red_cards' => $redCards,
            'clean_sheets' => $cleanSheets,
            'avg_goals' => $avgGoals,
            'wins' => $playedMatches->filter(fn (TeamMatch $match) => (int) ($match->team_goals ?? 0) > 0)->count(),
            'points' => $playedMatches->sum(fn (TeamMatch $match) => (int) ($match->team_goals ?? 0) > 0 ? 3 : 1),
        ];

        $maxGoalsInForm = max(1, (int) $playedMatches->max('team_goals'));

        $formSeries = $playedMatches
            ->take(-5)
            ->values()
            ->map(function (TeamMatch $match): array {
                $goals = (int) ($match->team_goals ?? 0);

                return [
                    'id' => $match->id,
                    'label' => $match->match_date?->format('d M') ?? 'Match',
                    'opponent' => $match->opponent,
                    'goals_for' => $goals,
                    'assists' => (int) $match->team_assists,
                    'yellow_cards' => (int) $match->team_yellow_cards,
                    'red_cards' => (int) $match->team_red_cards,
                    'win_flag' => $goals > 0 ? 1 : 0,
                    'points' => $goals > 0 ? 3 : 1,
                ];
            })
            ->all();

        $playerTrendRows = TeamMatch::query()
            ->join('match_player', 'match_player.team_match_id', '=', 'matches.id')
            ->join('users', 'users.id', '=', 'match_player.user_id')
            ->where('users.role', User::ROLE_PLAYER)
            ->orderBy('matches.match_date', 'desc')
            ->get([
                'users.id as user_id',
                'users.name as user_name',
                'users.position as user_position',
                'users.jersey_number as user_jersey_number',
                'users.profile_image_path as user_profile_image_path',
                'matches.id as match_id',
                'matches.opponent',
                'matches.match_date',
                'match_player.goals',
                'match_player.assists',
                'match_player.minutes_played',
                'match_player.yellow_cards',
                'match_player.red_cards',
                'match_player.clean_sheet',
                'match_player.is_starter',
            ]);

        $playerTrends = $playerTrendRows
            ->groupBy('user_id')
            ->map(function ($rows) {
                $first = $rows->first();

                $matches = $rows
                    ->take(5)
                    ->values()
                    ->map(fn ($row) => [
                        'match_id' => (int) $row->match_id,
                        'label' => optional($row->match_date)->format('d M') ?? 'Match',
                        'opponent' => $row->opponent,
                        'goals' => (int) $row->goals,
                        'assists' => (int) $row->assists,
                        'minutes' => (int) $row->minutes_played,
                        'yellow_cards' => (int) $row->yellow_cards,
                        'red_cards' => (int) $row->red_cards,
                        'clean_sheet' => (bool) $row->clean_sheet,
                        'is_starter' => (bool) $row->is_starter,
                    ])
                    ->all();

                return [
                    'id' => (int) $first->user_id,
                    'name' => $first->user_name,
                    'position' => $first->user_position,
                    'jersey_number' => $first->user_jersey_number,
                    'profile_image_url' => $first->user_profile_image_path
                        ? (str_starts_with($first->user_profile_image_path, 'http://') || str_starts_with($first->user_profile_image_path, 'https://') || str_starts_with($first->user_profile_image_path, '/')
                            ? $first->user_profile_image_path
                            : '/storage/'.ltrim($first->user_profile_image_path, '/'))
                        : null,
                    'matches' => $matches,
                ];
            })
            ->sortBy('jersey_number')
            ->values()
            ->all();

        $maxPlayerTrendValue = (int) collect($playerTrends)
            ->flatMap(fn (array $player) => collect($player['matches'])->flatMap(fn (array $match) => [
                (int) $match['goals'],
                (int) $match['assists'],
                (int) $match['minutes'],
            ]))
            ->max();

        $topPlayers = User::query()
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
                    ->selectRaw('COALESCE(SUM(clean_sheet), 0)')
                    ->whereColumn('match_player.user_id', 'users.id');
            }, 'total_clean_sheets')
            ->selectSub(function ($query) {
                $query->from('training_attendances')
                    ->selectRaw('ROUND(COALESCE((SUM(COALESCE(pace, 0)) + SUM(COALESCE(shooting, 0)) + SUM(COALESCE(passing, 0)) + SUM(COALESCE(dribbling, 0)) + SUM(COALESCE(defending, 0)) + SUM(COALESCE(physicality, 0))) / NULLIF(COUNT(*) * 6, 0), 0), 2)')
                    ->whereColumn('training_attendances.user_id', 'users.id');
            }, 'overall_form')
            ->get(['id', 'name', 'position', 'jersey_number', 'profile_image_path'])
            ->map(function (User $player) {
                $goals = (int) ($player->total_goals ?? 0);
                $assists = (int) ($player->total_assists ?? 0);
                $cleanSheets = (int) ($player->total_clean_sheets ?? 0);
                $appearances = (int) ($player->appearances ?? 0);
                $overallForm = (float) ($player->overall_form ?? 0);
                $impactScore = $this->calculateImpactScore(
                    $player->position,
                    $goals,
                    $assists,
                    $cleanSheets,
                    $appearances,
                    $overallForm
                );

                return [
                    'id' => $player->id,
                    'name' => $player->name,
                    'position' => $player->position,
                    'jersey_number' => $player->jersey_number,
                    'profile_image_url' => $player->profileImageUrl(),
                    'appearances' => $appearances,
                    'goals' => $goals,
                    'assists' => $assists,
                    'clean_sheets' => $cleanSheets,
                    'overall_form' => $overallForm,
                    'impact_score' => $impactScore,
                ];
            })
            ->sortByDesc(fn (array $player) => $player['impact_score'])
            ->take(6)
            ->values()
            ->all();

        $teammateStats = User::query()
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
                    ->selectRaw('COALESCE(SUM(minutes_played), 0)')
                    ->whereColumn('match_player.user_id', 'users.id');
            }, 'total_minutes')
            ->selectSub(function ($query) {
                $query->from('match_player')
                    ->selectRaw('COALESCE(SUM(clean_sheet), 0)')
                    ->whereColumn('match_player.user_id', 'users.id');
            }, 'total_clean_sheets')
            ->orderBy('jersey_number')
            ->get(['id', 'name', 'position', 'jersey_number', 'profile_image_path'])
            ->map(fn (User $player) => [
                'id' => $player->id,
                'name' => $player->name,
                'position' => $player->position,
                'jersey_number' => $player->jersey_number,
                'profile_image_url' => $player->profileImageUrl(),
                'appearances' => (int) ($player->appearances ?? 0),
                'goals' => (int) ($player->total_goals ?? 0),
                'assists' => (int) ($player->total_assists ?? 0),
                'clean_sheets' => (int) ($player->total_clean_sheets ?? 0),
                'minutes' => (int) ($player->total_minutes ?? 0),
            ])
            ->values()
            ->all();

        $myPlayerSummary = null;

        if ($currentUser->isPlayer()) {
            $myPlayerSummary = collect($teammateStats)
                ->firstWhere('id', $currentUser->id);
        }

        return Inertia::render('Dashboard', [
            'upcomingMatches' => $upcomingMatches,
            'recentResults' => $recentResults,
            'teamSummary' => $teamSummary,
            'formSeries' => $formSeries,
            'maxGoalsInForm' => $maxGoalsInForm,
            'playerTrends' => $playerTrends,
            'maxPlayerTrendValue' => max(1, $maxPlayerTrendValue),
            'topPlayers' => $topPlayers,
            'teammateStats' => $teammateStats,
            'myPlayerSummary' => $myPlayerSummary,
        ]);
    }

    private function calculateImpactScore(?string $position, int $goals, int $assists, int $cleanSheets, int $appearances, float $overallForm): int
    {
        $positionCode = strtoupper((string) $position);
        $formContribution = (int) round($overallForm / 12);

        if ($this->isGoalkeeper($positionCode)) {
            return ($cleanSheets * 7) + ($goals * 2) + ($assists * 2) + $appearances + $formContribution;
        }

        if ($this->isDefender($positionCode)) {
            return ($cleanSheets * 5) + ($goals * 3) + ($assists * 3) + $appearances + $formContribution;
        }

        return ($goals * 4) + ($assists * 3) + $appearances + $formContribution;
    }

    private function isGoalkeeper(string $position): bool
    {
        return $position === 'GK';
    }

    private function isDefender(string $position): bool
    {
        return in_array($position, ['LB', 'LCB', 'CB', 'RCB', 'RB', 'LWB', 'RWB'], true);
    }
}
