<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\StudyHistory;

class StudyController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'study_time' => 'required|integer|min:0',
            'study_days' => 'nullable|integer|min:0',
            'study_sessions' => 'nullable|integer|min:0',
        ]);

        $user = auth('api')->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated'
            ], 401);
        }

        $today = now()->toDateString();

        StudyHistory::updateOrCreate(
            [
                'user_id' => $user->id,
                'study_date' => $today,
            ],
            [
                'study_time' => $request->study_time,
            ]
        );

        $totalStudyDays = StudyHistory::where('user_id', $user->id)->count();
        $totalStudyTime = StudyHistory::where('user_id', $user->id)->sum('study_time');

        $user->update([
            'study_time' => $totalStudyTime,
            'study_days' => $totalStudyDays,
            'study_sessions' => $request->study_sessions ?? $user->study_sessions ?? 0,
        ]);

        return response()->json([
            'message' => 'Data study berhasil disimpan',
            'study_time' => $totalStudyTime,
            'study_days' => $totalStudyDays,
            'study_histories' => StudyHistory::where('user_id', $user->id)
                ->orderBy('study_date', 'desc')
                ->get(['study_date as date', 'study_time']),
        ]);
    }
}