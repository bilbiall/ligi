<?php

namespace App\Http\Controllers;

use App\Models\MatchEvent;
use App\Models\TeamMatch;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PredictionController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $selectedFormation = trim((string) $request->input('formation', ''));
        $selectedPlayers = collect($request->input('players', []))
            ->map(fn ($value) => (int) $value)
            ->filter(fn (int $value) => $value > 0)
            ->unique()
            ->values();

        $matches = TeamMatch::query()
            ->with([
                'players' => fn ($query) => $query->select('users.id', 'users.name', 'users.jersey_number'),
                'events' => fn ($query) => $query->select('id', 'team_match_id', 'team_side', 'event_type'),
            ])
            ->orderByDesc('match_date')
            ->get(['id', 'opponent', 'match_date', 'formation', 'category']);

        $snapshots = $matches->map(function (TeamMatch $match): array {
            $goalsFor = (int) $match->players->sum('pivot.goals');
            $goalsAgainst = (int) $match->events
                ->where('team_side', MatchEvent::TEAM_OPPONENT)
                ->whereIn('event_type', [MatchEvent::TYPE_GOAL, MatchEvent::TYPE_PENALTY])
                ->count();

            $outcome = 'draw';
            if ($goalsFor > $goalsAgainst) {
                $outcome = 'win';
            } elseif ($goalsFor < $goalsAgainst) {
                $outcome = 'loss';
            }

            $participants = $match->players
                ->filter(fn ($player) => (int) $player->pivot->minutes_played > 0 || (bool) $player->pivot->is_starter)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            return [
                'id' => $match->id,
                'match_date' => $match->match_date,
                'opponent' => $match->opponent,
                'category' => $match->category,
                'formation' => $match->formation ?: '4-3-3',
                'outcome' => $outcome,
                'players' => $participants,
            ];
        })->values();

        $overall = $this->summarize($snapshots);

        $formationStats = $snapshots
            ->groupBy('formation')
            ->map(function ($rows, string $formation) {
                $summary = $this->summarize(collect($rows));

                return [
                    'formation' => $formation,
                    ...$summary,
                ];
            })
            ->sortByDesc('win_rate')
            ->values();

        $playerList = User::query()
            ->where('role', User::ROLE_PLAYER)
            ->orderBy('jersey_number')
            ->orderBy('name')
            ->get(['id', 'name', 'jersey_number']);

        $playerInsights = $playerList->map(function (User $player) use ($snapshots, $overall) {
            $withPlayer = $snapshots->filter(fn ($row) => in_array($player->id, $row['players'], true))->values();
            $summary = $this->summarize($withPlayer);
            $uplift = $summary['win_rate'] - $overall['win_rate'];

            return [
                'id' => $player->id,
                'name' => $player->name,
                'jersey_number' => $player->jersey_number,
                ...$summary,
                'uplift' => round($uplift, 1),
            ];
        })
            ->filter(fn ($row) => $row['matches'] > 0)
            ->sortByDesc('uplift')
            ->values();

        $formationLookup = collect($formationStats)->keyBy('formation');
        $selectedFormationSummary = $selectedFormation !== ''
            ? ($formationLookup->get($selectedFormation) ?: $overall)
            : $overall;

        $selectedPlayerInsights = $selectedPlayers
            ->map(fn (int $playerId) => $playerInsights->firstWhere('id', $playerId))
            ->filter();

        $averageUplift = $selectedPlayerInsights->count() > 0
            ? (float) collect($selectedPlayerInsights)->avg('uplift')
            : 0.0;

        $sample = $snapshots->filter(function ($row) use ($selectedFormation, $selectedPlayers) {
            if ($selectedFormation !== '' && $row['formation'] !== $selectedFormation) {
                return false;
            }

            if ($selectedPlayers->isEmpty()) {
                return true;
            }

            foreach ($selectedPlayers as $playerId) {
                if (!in_array($playerId, $row['players'], true)) {
                    return false;
                }
            }

            return true;
        })->values();

        $sampleSummary = $this->summarize($sample);
        $prediction = $this->predictDistribution($sampleSummary, $selectedFormationSummary, $averageUplift);

        $availableFormations = collect([
            ['id' => '4-3-3', 'label' => '4-3-3'],
            ['id' => '4-4-2', 'label' => '4-4-2'],
            ['id' => '3-5-2', 'label' => '3-5-2'],
        ])
            ->concat(collect($formationStats)->map(fn ($stat) => [
                'id' => $stat['formation'],
                'label' => $stat['formation'],
            ]))
            ->unique('id')
            ->values();

        return Inertia::render('Predictions/Index', [
            'availableFormations' => $availableFormations,
            'availablePlayers' => $playerList,
            'selectedFormation' => $selectedFormation,
            'selectedPlayers' => $selectedPlayers,
            'prediction' => $prediction,
            'overallSummary' => $overall,
            'formationStats' => $formationStats,
            'playerInsights' => $playerInsights->take(12)->values(),
            'sampleSummary' => $sampleSummary,
        ]);
    }

    private function summarize($rows): array
    {
        $total = (int) $rows->count();

        if ($total === 0) {
            return [
                'matches' => 0,
                'wins' => 0,
                'draws' => 0,
                'losses' => 0,
                'win_rate' => 0.0,
                'draw_rate' => 0.0,
                'loss_rate' => 0.0,
            ];
        }

        $wins = (int) $rows->where('outcome', 'win')->count();
        $draws = (int) $rows->where('outcome', 'draw')->count();
        $losses = (int) $rows->where('outcome', 'loss')->count();

        return [
            'matches' => $total,
            'wins' => $wins,
            'draws' => $draws,
            'losses' => $losses,
            'win_rate' => round(($wins / $total) * 100, 1),
            'draw_rate' => round(($draws / $total) * 100, 1),
            'loss_rate' => round(($losses / $total) * 100, 1),
        ];
    }

    private function predictDistribution(array $sampleSummary, array $priorSummary, float $averageUplift): array
    {
        $priorWin = max(8.0, min(88.0, $priorSummary['win_rate'] + $averageUplift));
        $priorDraw = max(6.0, min(45.0, $priorSummary['draw_rate']));
        $priorLoss = max(6.0, 100.0 - $priorWin - $priorDraw);

        $totalPrior = $priorWin + $priorDraw + $priorLoss;
        $priorWin = ($priorWin / $totalPrior) * 100;
        $priorDraw = ($priorDraw / $totalPrior) * 100;
        $priorLoss = ($priorLoss / $totalPrior) * 100;

        $matches = max(0, (int) ($sampleSummary['matches'] ?? 0));
        $weight = min(1, $matches / 6);

        $sampleWin = (float) ($sampleSummary['win_rate'] ?? 0);
        $sampleDraw = (float) ($sampleSummary['draw_rate'] ?? 0);
        $sampleLoss = (float) ($sampleSummary['loss_rate'] ?? 0);

        $win = ($sampleWin * $weight) + ($priorWin * (1 - $weight));
        $draw = ($sampleDraw * $weight) + ($priorDraw * (1 - $weight));
        $loss = ($sampleLoss * $weight) + ($priorLoss * (1 - $weight));

        $total = $win + $draw + $loss;
        $win = ($win / $total) * 100;
        $draw = ($draw / $total) * 100;
        $loss = ($loss / $total) * 100;

        return [
            'win' => round($win, 1),
            'draw' => round($draw, 1),
            'loss' => round($loss, 1),
            'confidence' => $matches >= 8 ? 'High' : ($matches >= 4 ? 'Medium' : 'Low'),
            'sample_matches' => $matches,
            'data_note' => $matches > 0
                ? 'Prediction blends selected historical sample with long-term team performance.'
                : 'No exact sample found. Prediction uses formation trend, player uplift, and baseline team history.',
        ];
    }
}
