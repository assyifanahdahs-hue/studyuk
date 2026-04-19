<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NoteController extends Controller
{
    public function index()
    {
        $user = Auth::guard('api')->user();

        $notes = Note::where('user_id', $user->id)
            ->latest()
            ->get();

        return response()->json($notes);
    }

    public function store(Request $request)
    {
        $user = Auth::guard('api')->user();

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $note = Note::create([
            'user_id' => $user->id,
            'title' => $request->title,
            'description' => $request->description,
        ]);

        return response()->json([
            'message' => 'Note berhasil ditambahkan',
            'note' => $note,
        ], 201);
    }

    public function show($id)
    {
        $user = Auth::guard('api')->user();

        $note = Note::where('user_id', $user->id)->findOrFail($id);

        return response()->json($note);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::guard('api')->user();

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $note = Note::where('user_id', $user->id)->findOrFail($id);

        $note->update([
            'title' => $request->title,
            'description' => $request->description,
        ]);

        return response()->json([
            'message' => 'Note berhasil diupdate',
            'note' => $note,
        ]);
    }

    public function destroy($id)
    {
        $user = Auth::guard('api')->user();

        $note = Note::where('user_id', $user->id)->findOrFail($id);
        $note->delete();

        return response()->json([
            'message' => 'Note berhasil dihapus'
        ]);
    }
}