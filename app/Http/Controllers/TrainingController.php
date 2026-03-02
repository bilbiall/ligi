<?php

namespace App\Http\Controllers;

use App\Models\TrainingAttendance;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TrainingController extends Controller
{
    public function index(): Response
    {
        $sessions = TrainingSession::query()
            ->with(['creator:id,name', 'attendances'])
            ->orderByDesc('scheduled_at')
            ->get()
            ->map(fn (TrainingSession $session) => [
                'id' => $session->id,
                'title' => $session->title,
                'scheduled_at' => $session->scheduled_at,
                'location' => $session->location,
                'notes' => $session->notes,
                'created_by' => $session->creator?->name,
                'attended_count' => $session->attendances->where('attended', true)->count(),
                'missed_count' => $session->attendances->where('attended', false)->count(),
            ]);

        return Inertia::render('Training/Index', [
            'sessions' => $sessions,
            'canManageTraining' => auth()->user()->isCoachOrAdmin(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'scheduled_at' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $session = TrainingSession::create([
            ...$validated,
            'created_by' => auth()->id(),
        ]);

        $playerIds = User::query()
            ->where('role', User::ROLE_PLAYER)
            ->pluck('id');

        $rows = $playerIds->map(fn ($playerId) => [
            'training_session_id' => $session->id,
            'user_id' => $playerId,
            'attended' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ])->all();

        TrainingAttendance::insert($rows);

        return redirect()->route('training.show', $session)->with('success', 'Training session scheduled.');
    }

    public function show(TrainingSession $training): Response
    {
        $user = auth()->user();

        $training->load(['creator:id,name']);

        $players = User::query()
            ->where('role', User::ROLE_PLAYER)
            ->orderBy('jersey_number')
            ->get(['id', 'name', 'jersey_number', 'position', 'profile_image_path']);

        if ($user->isPlayer()) {
            $players = $players->where('id', $user->id)->values();
        }

        $existing = TrainingAttendance::query()
            ->where('training_session_id', $training->id)
            ->get()
            ->keyBy('user_id');

        $attendanceRows = $players->map(function (User $player) use ($existing) {
            $row = $existing->get($player->id);

            return [
                'user_id' => $player->id,
                'name' => $player->name,
                'jersey_number' => $player->jersey_number,
                'position' => $player->position,
                'profile_image_url' => $player->profileImageUrl(),
                'attended' => (bool) ($row?->attended ?? false),
                'pace' => $row?->pace,
                'shooting' => $row?->shooting,
                'passing' => $row?->passing,
                'dribbling' => $row?->dribbling,
                'defending' => $row?->defending,
                'physicality' => $row?->physicality,
                'coach_note' => $row?->coach_note,
            ];
        })->values();

        return Inertia::render('Training/Show', [
            'training' => [
                'id' => $training->id,
                'title' => $training->title,
                'scheduled_at' => $training->scheduled_at,
                'location' => $training->location,
                'notes' => $training->notes,
                'created_by' => $training->creator?->name,
            ],
            'attendanceRows' => $attendanceRows,
            'canManageTraining' => $user->isCoachOrAdmin(),
        ]);
    }

    public function updateAttendance(Request $request, TrainingSession $training): RedirectResponse
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate([
            'rows' => ['required', 'array'],
            'rows.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'rows.*.attended' => ['required', 'boolean'],
            'rows.*.pace' => ['nullable', 'integer', 'min:1', 'max:100'],
            'rows.*.shooting' => ['nullable', 'integer', 'min:1', 'max:100'],
            'rows.*.passing' => ['nullable', 'integer', 'min:1', 'max:100'],
            'rows.*.dribbling' => ['nullable', 'integer', 'min:1', 'max:100'],
            'rows.*.defending' => ['nullable', 'integer', 'min:1', 'max:100'],
            'rows.*.physicality' => ['nullable', 'integer', 'min:1', 'max:100'],
            'rows.*.coach_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($training, $validated): void {
            foreach ($validated['rows'] as $row) {
                $attended = (bool) $row['attended'];

                TrainingAttendance::query()->updateOrCreate(
                    [
                        'training_session_id' => $training->id,
                        'user_id' => $row['user_id'],
                    ],
                    [
                        'attended' => $attended,
                        'pace' => $attended ? $row['pace'] : null,
                        'shooting' => $attended ? $row['shooting'] : null,
                        'passing' => $attended ? $row['passing'] : null,
                        'dribbling' => $attended ? $row['dribbling'] : null,
                        'defending' => $attended ? $row['defending'] : null,
                        'physicality' => $attended ? $row['physicality'] : null,
                        'coach_note' => $row['coach_note'] ?? null,
                    ]
                );
            }
        });

        return redirect()->route('training.show', $training)->with('success', 'Training attendance and ratings updated.');
    }
}
