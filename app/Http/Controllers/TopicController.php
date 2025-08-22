<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Topic;

class TopicController extends Controller
{
    public function index()
    {
        $topics = Topic::where('is_active', true)
                      ->orderBy('order')
                      ->get();

        return response()->json($topics);
    }

    public function show($id)
    {
        $topic = Topic::findOrFail($id);
        return response()->json($topic);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:topics',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:10',
            'order' => 'integer',
        ]);

        $topic = Topic::create($validated);
        return response()->json($topic, 201);
    }

    public function update(Request $request, $id)
    {
        $topic = Topic::findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'string|max:255',
            'slug' => 'string|max:255|unique:topics,slug,' . $topic->id,
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:10',
            'order' => 'integer',
            'is_active' => 'boolean',
        ]);

        $topic->update($validated);
        return response()->json($topic);
    }

    public function destroy($id)
    {
        $topic = Topic::findOrFail($id);
        $topic->delete();
        
        return response()->json(['message' => 'Topic deleted successfully']);
    }
}