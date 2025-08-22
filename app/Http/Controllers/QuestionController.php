<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Question;
use App\Models\Topic;

class QuestionController extends Controller
{
    public function index(Request $request)
    {
        $query = Question::with('topic')->where('is_active', true);

        // Filter by difficulty
        if ($request->has('difficulty')) {
            $query->where('difficulty', $request->difficulty);
        }

        // Filter by topic
        if ($request->has('topic_id')) {
            $query->where('topic_id', $request->topic_id);
        }

        // Search in question text
        if ($request->has('search')) {
            $query->where('question_text', 'like', '%' . $request->search . '%');
        }

        $questions = $query->paginate($request->get('per_page', 15));
        return response()->json($questions);
    }

    public function getByTopic($slug, Request $request)
    {
        $topic = Topic::where('slug', $slug)->firstOrFail();
        
        // Add pagination to prevent large response payloads
        $questions = Question::where('topic_id', $topic->_id)
                           ->where('is_active', true)
                           ->paginate($request->get('per_page', 10));

        return response()->json([
            'topic' => $topic,
            'questions' => $questions->items(),
            'pagination' => [
                'current_page' => $questions->currentPage(),
                'total_pages' => $questions->lastPage(),
                'per_page' => $questions->perPage(),
                'total_questions' => $questions->total(),
            ]
        ]);
    }

    public function show($id)
    {
        $question = Question::with('topic')->findOrFail($id);
        return response()->json($question);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'topic_id' => 'required|exists:topics,_id',
            'question_text' => 'required|string',
            'options' => 'required|array|min:2',
            'correct_answer' => 'required|integer|min:0',
            'explanation' => 'nullable|string',
            'difficulty' => 'required|in:Easy,Medium,Hard',
            'tags' => 'nullable|array',
        ]);

        $question = Question::create($validated);
        return response()->json($question, 201);
    }

    public function update(Request $request, $id)
    {
        $question = Question::findOrFail($id);
        
        $validated = $request->validate([
            'topic_id' => 'exists:topics,_id',
            'question_text' => 'string',
            'options' => 'array|min:2',
            'correct_answer' => 'integer|min:0',
            'explanation' => 'nullable|string',
            'difficulty' => 'in:Easy,Medium,Hard',
            'tags' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        $question->update($validated);
        return response()->json($question);
    }

    public function destroy($id)
    {
        $question = Question::findOrFail($id);
        $question->delete();
        
        return response()->json(['message' => 'Question deleted successfully']);
    }
}