<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Note;
use App\Models\Topic;

class NoteController extends Controller
{
    public function index(Request $request)
    {
        $query = Note::with(['topic', 'user'])
                    ->where('user_id', $request->user()->id);

        if ($request->has('topic_id')) {
            $query->where('topic_id', $request->topic_id);
        }

        $notes = $query->orderBy('updated_at', 'desc')->get();
        return response()->json($notes);
    }

    public function getByTopic($slug, Request $request)
    {
        $topic = Topic::where('slug', $slug)->firstOrFail();
        
        $note = Note::where('topic_id', $topic->id)
                   ->where('user_id', $request->user()->id)
                   ->first();

        return response()->json([
            'topic' => $topic,
            'note' => $note,
            'content' => $note ? $note->content : ''
        ]);
    }

    public function storeByTopic($slug, Request $request)
    {
        $topic = Topic::where('slug', $slug)->firstOrFail();
        
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'required|string',
        ]);

        $note = Note::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'topic_id' => $topic->id,
            ],
            [
                'title' => $validated['title'] ?? $topic->name . ' Notes',
                'content' => $validated['content'],
            ]
        );

        return response()->json($note);
    }

    public function show($id, Request $request)
    {
        $note = Note::where('id', $id)
                   ->where('user_id', $request->user()->id)
                   ->firstOrFail();
        
        return response()->json($note);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'topic_id' => 'required|exists:topics,_id',
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'is_public' => 'boolean',
        ]);

        $validated['user_id'] = $request->user()->id;
        
        $note = Note::create($validated);
        return response()->json($note, 201);
    }

    public function update(Request $request, $id)
    {
        $note = Note::where('id', $id)
                   ->where('user_id', $request->user()->id)
                   ->firstOrFail();
        
        $validated = $request->validate([
            'title' => 'string|max:255',
            'content' => 'string',
            'is_public' => 'boolean',
        ]);

        $note->update($validated);
        return response()->json($note);
    }

    public function destroy($id, Request $request)
    {
        $note = Note::where('id', $id)
                   ->where('user_id', $request->user()->id)
                   ->firstOrFail();
        
        $note->delete();
        
        return response()->json(['message' => 'Note deleted successfully']);
    }
}