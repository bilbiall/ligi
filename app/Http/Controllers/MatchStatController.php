<?php

namespace App\Http\Controllers;

use App\Models\TeamMatch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MatchStatController extends Controller
{
    public function update(Request $request, TeamMatch $teamMatch)
    {
        $this->authorize('updateStats', $teamMatch);

        $validated = $request->validate([
            'stats' => ['required', 'array'],
            'stats.*.user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_PLAYER)),
            ],
            'stats.*.goals' => ['required', 'integer', 'min:0'],
            'stats.*.assists' => ['required', 'integer', 'min:0'],
            'stats.*.yellow_cards' => ['required', 'integer', 'min:0', 'max:2'],
            'stats.*.red_card_direct' => ['nullable', 'boolean'],
            'stats.*.minutes_played' => ['required', 'integer', 'min:0', 'max:130'],
            'stats.*.clean_sheet' => ['required', 'boolean'],
            'stats.*.is_starter' => ['required', 'boolean'],
        ]);

        $syncData = collect($validated['stats'])
            ->mapWithKeys(function (array $row): array {
                $autoRed = (int) ($row['yellow_cards'] ?? 0) >= 2;
                $directRed = (bool) ($row['red_card_direct'] ?? false);

                return [
                    $row['user_id'] => [
                        'goals' => $row['goals'],
                        'assists' => $row['assists'],
                        'yellow_cards' => $row['yellow_cards'],
                        'red_cards' => $autoRed || $directRed ? 1 : 0,
                        'minutes_played' => $row['minutes_played'],
                        'clean_sheet' => $row['clean_sheet'],
                        'is_starter' => $row['is_starter'],
                    ],
                ];
            })
            ->all();

        $teamMatch->players()->sync($syncData);

        return redirect()->route('matches.show', $teamMatch);
    }
}
