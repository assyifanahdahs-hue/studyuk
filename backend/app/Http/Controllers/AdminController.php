<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\StudyHistory;

class AdminController extends Controller
{
    public function studyChart(Request $request, $userId)
    {
        $type = $request->query('type', 'daily');

        if ($type === 'daily') {
            $data = StudyHistory::where('user_id', $userId)
                ->selectRaw('study_date as label, study_time as total')
                ->orderBy('study_date')
                ->get();
        } elseif ($type === 'monthly') {
            $data = StudyHistory::where('user_id', $userId)
                ->selectRaw("DATE_FORMAT(study_date, '%Y-%m') as label, SUM(study_time) as total")
                ->groupBy('label')
                ->orderBy('label')
                ->get();
        } elseif ($type === 'yearly') {
            $data = StudyHistory::where('user_id', $userId)
                ->selectRaw("YEAR(study_date) as label, SUM(study_time) as total")
                ->groupBy('label')
                ->orderBy('label')
                ->get();
        } else {
            return response()->json([
                'message' => 'Tipe grafik tidak valid'
            ], 400);
        }

        return response()->json($data);
    }
}