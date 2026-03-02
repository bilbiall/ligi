<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    private const AVAILABLE_ROLES = ['player', 'coach', 'admin'];
    private const AVAILABLE_FEET = ['left', 'right', 'both'];

    public function index(): Response
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $users = User::query()
            ->orderByRaw("CASE role WHEN 'admin' THEN 0 WHEN 'coach' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'leadership_role' => $user->leadership_role,
                'is_active' => (bool) $user->is_active,
                'position' => $user->position,
                'playable_positions' => $user->normalizedPlayablePositions(),
                'jersey_number' => $user->jersey_number,
                'date_of_birth' => $user->date_of_birth?->format('Y-m-d'),
                'height' => $user->height,
                'foot' => $user->foot,
            ])
            ->values();

        return Inertia::render('Users/Index', [
            'users' => $users,
            'availableRoles' => self::AVAILABLE_ROLES,
            'availablePositions' => User::POSITIONS,
            'availableFeet' => self::AVAILABLE_FEET,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate($this->rules($request));

        $role = strtolower((string) $validated['role']);
        $playablePositions = $this->normalizePlayablePositions($validated['playable_positions'] ?? []);
        $primaryPosition = $validated['position'] ?? null;

        if (! $primaryPosition && ! empty($playablePositions)) {
            $primaryPosition = $playablePositions[0];
        }

        if ($primaryPosition && ! in_array($primaryPosition, $playablePositions, true)) {
            array_unshift($playablePositions, $primaryPosition);
            $playablePositions = array_values(array_unique($playablePositions));
        }

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $role,
            'position' => $role === User::ROLE_PLAYER ? $primaryPosition : null,
            'playable_positions' => $role === User::ROLE_PLAYER ? $playablePositions : [],
            'jersey_number' => $role === User::ROLE_PLAYER ? ($validated['jersey_number'] ?? null) : null,
            'date_of_birth' => $role === User::ROLE_PLAYER ? ($validated['date_of_birth'] ?? null) : null,
            'height' => $role === User::ROLE_PLAYER ? ($validated['height'] ?? null) : null,
            'foot' => $role === User::ROLE_PLAYER ? ($validated['foot'] ?? null) : null,
        ]);

        return back()->with('success', 'User created successfully.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $validated = $request->validate($this->rules($request, $user));

        $role = strtolower((string) $validated['role']);
        $playablePositions = $this->normalizePlayablePositions($validated['playable_positions'] ?? []);
        $primaryPosition = $validated['position'] ?? null;

        if (! $primaryPosition && ! empty($playablePositions)) {
            $primaryPosition = $playablePositions[0];
        }

        if ($primaryPosition && ! in_array($primaryPosition, $playablePositions, true)) {
            array_unshift($playablePositions, $primaryPosition);
            $playablePositions = array_values(array_unique($playablePositions));
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $role,
            'position' => $role === User::ROLE_PLAYER ? $primaryPosition : null,
            'playable_positions' => $role === User::ROLE_PLAYER ? $playablePositions : [],
            'jersey_number' => $role === User::ROLE_PLAYER ? ($validated['jersey_number'] ?? null) : null,
            'date_of_birth' => $role === User::ROLE_PLAYER ? ($validated['date_of_birth'] ?? null) : null,
            'height' => $role === User::ROLE_PLAYER ? ($validated['height'] ?? null) : null,
            'foot' => $role === User::ROLE_PLAYER ? ($validated['foot'] ?? null) : null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);

        return back()->with('success', 'User updated successfully.');
    }

    private function rules(Request $request, ?User $user = null): array
    {
        $isPlayer = strtolower((string) $request->input('role')) === User::ROLE_PLAYER;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', 'string', Rule::in(self::AVAILABLE_ROLES)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'position' => [Rule::requiredIf($isPlayer), 'nullable', 'string', Rule::in(User::POSITIONS)],
            'playable_positions' => [Rule::requiredIf($isPlayer), 'nullable', 'array', 'max:6'],
            'playable_positions.*' => ['string', Rule::in(User::POSITIONS), 'distinct'],
            'jersey_number' => [
                'nullable',
                'integer',
                'between:1,99',
                Rule::unique('users', 'jersey_number')
                    ->where(fn ($query) => $query->where('role', User::ROLE_PLAYER))
                    ->ignore($user?->id),
            ],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'height' => ['nullable', 'integer', 'between:90,230'],
            'foot' => ['nullable', 'string', Rule::in(self::AVAILABLE_FEET)],
        ];
    }

    public function deactivate(User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        if ((int) $user->id === (int) auth()->id()) {
            return back()->withErrors(['users' => 'You cannot deactivate your own account.']);
        }

        $user->update(['is_active' => false]);

        return back()->with('success', 'User deactivated successfully.');
    }

    public function activate(User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        $user->update(['is_active' => true]);

        return back()->with('success', 'User activated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isCoachOrAdmin(), 403);

        if ((int) $user->id === (int) auth()->id()) {
            return back()->withErrors(['users' => 'You cannot delete your own account.']);
        }

        $user->delete();

        return back()->with('success', 'User deleted successfully.');
    }

    private function normalizePlayablePositions(array $positions): array
    {
        return collect($positions)
            ->map(fn ($position) => strtoupper((string) $position))
            ->filter(fn ($position) => in_array($position, User::POSITIONS, true))
            ->unique()
            ->values()
            ->all();
    }
}
