<?php

namespace App\Http\Controllers;

use App\Models\User;

class UserController extends Controller
{
    public function index()
    {
        $users = User::withCount('notes')
            ->with(['studyHistories' => function ($query) {
                $query->orderBy('study_date', 'desc');
            }])
            ->get();

        $result = $users->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'study_days' => $user->studyHistories->count(),
                'study_time' => $user->studyHistories->sum('study_time'),
                'study_sessions' => $user->study_sessions ?? 0,
                'notes_count' => $user->notes_count,
                'study_histories' => $user->studyHistories->map(function ($item) {
                    return [
                        'date' => $item->study_date,
                        'study_time' => $item->study_time,
                    ];
                })->values(),
            ];
        });

        return response()->json($result);
    }
}