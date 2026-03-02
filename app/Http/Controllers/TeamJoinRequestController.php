<?php

namespace App\Http\Controllers;

use App\Models\TeamJoinRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class TeamJoinRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        if (!Schema::hasTable('team_join_requests')) {
            return back()->with('error', 'Join requests are temporarily unavailable. Please ask admin to run migrations.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'age' => ['nullable', 'integer', 'between:5,25'],
            'preferred_position' => ['nullable', 'string', 'max:30'],
            'experience' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:1500'],
        ]);

        TeamJoinRequest::create([
            ...$validated,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Your join request was sent to the coach successfully.');
    }
}
