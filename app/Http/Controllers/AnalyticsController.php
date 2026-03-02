<?php

namespace App\Http\Controllers;

use App\Models\MatchEvent;
use App\Models\TeamMatch;
use App\Models\TeamSettings;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function index(): Response
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $formationRaw = TeamSettings::getValue('formation_presets', '[]') ?: '[]';
        $savedPresets = json_decode($formationRaw, true);
        $savedPresets = is_array($savedPresets) ? $savedPresets : [];

        $defaultFormations = ['4-3-3', '4-4-2', '3-5-2'];
        $allPresets = collect($defaultFormations)
            ->map(fn (string $formation) => ['id' => $formation, 'label' => $formation, 'type' => 'default'])
            ->concat(collect($savedPresets)->map(fn ($preset) => [
                'id' => (string) ($preset['id'] ?? ''),
                'label' => (string) ($preset['name'] ?? 'Custom Preset'),
                'type' => 'custom',
            ]))
            ->filter(fn ($preset) => $preset['id'] !== '')
            ->unique('id')
            ->values();

        $matches = TeamMatch::query()
            ->whereNotNull('formation')
            ->orderByDesc('match_date')
            ->get(['id', 'opponent', 'match_date', 'category', 'formation']);

        $formationStats = $matches
            ->groupBy('formation')
            ->map(function ($formationMatches, $formation) {
                $matchIds = $formationMatches->pluck('id');

                $goalsFor = (int) DB::table('match_player')
                    ->whereIn('team_match_id', $matchIds)
                    ->sum('goals');

                $goalsAgainst = (int) MatchEvent::query()
                    ->whereIn('team_match_id', $matchIds)
                    ->where('team_side', MatchEvent::TEAM_OPPONENT)
                    ->whereIn('event_type', [MatchEvent::TYPE_GOAL, MatchEvent::TYPE_PENALTY])
                    ->count();

                $foulsAgainst = (int) MatchEvent::query()
                    ->whereIn('team_match_id', $matchIds)
                    ->where('team_side', MatchEvent::TEAM_OPPONENT)
                    ->where('event_type', MatchEvent::TYPE_FOUL)
                    ->count();

                $foulsByUs = (int) MatchEvent::query()
                    ->whereIn('team_match_id', $matchIds)
                    ->where('team_side', MatchEvent::TEAM_OUR)
                    ->where('event_type', MatchEvent::TYPE_FOUL)
                    ->count();

                $matchesCount = max(1, $formationMatches->count());
                $score = (2.5 * ($goalsFor / $matchesCount))
                    - (2.0 * ($goalsAgainst / $matchesCount))
                    - (0.8 * ($foulsByUs / $matchesCount))
                    + (0.3 * ($foulsAgainst / $matchesCount));

                return [
                    'formation' => $formation,
                    'matches' => $formationMatches->count(),
                    'goals_for' => $goalsFor,
                    'goals_against' => $goalsAgainst,
                    'fouls_by_us' => $foulsByUs,
                    'fouls_against' => $foulsAgainst,
                    'score' => round($score, 2),
                    'rating' => $score >= 2.5 ? 'Excellent' : ($score >= 1 ? 'Good' : ($score >= 0 ? 'Average' : 'Risky')),
                ];
            })
            ->sortByDesc('score')
            ->values();

        return Inertia::render('Analytics/Index', [
            'formationPresets' => $allPresets,
            'formationStats' => $formationStats,
            'recentMatches' => $matches->take(12)->map(fn (TeamMatch $match) => [
                'id' => $match->id,
                'opponent' => $match->opponent,
                'match_date' => $match->match_date,
                'category' => $match->category,
                'formation' => $match->formation,
            ])->values(),
        ]);
    }
}
