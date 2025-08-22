<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Quiz;
use App\Models\Question;
use App\Models\Topic;

class QuizController extends Controller
{
    public function index(Request $request)
    {
        $quizzes = Quiz::with('topic')
                      ->where('user_id', $request->user()->id)
                      ->orderBy('created_at', 'desc')
                      ->paginate(15);

        return response()->json($quizzes);
    }

    public function generateQuiz($type, Request $request)
    {
        $questionCount = $this->getQuestionCount($type);
        $questions = collect();

        switch ($type) {
            case 'mock-exam':
                $questions = Question::where('is_active', true)
                                   ->get()
                                   ->shuffle()
                                   ->take($questionCount);
                break;

            case 'random':
                $questions = Question::where('is_active', true)
                                   ->get()
                                   ->shuffle()
                                   ->take($questionCount);
                break;

            case 'topic-based':
                $topicSlug = $request->get('topic');
                if ($topicSlug) {
                    $topic = Topic::where('slug', $topicSlug)->first();
                    if ($topic) {
                        $questions = Question::where('topic_id', $topic->_id)
                                           ->where('is_active', true)
                                           ->get()
                                           ->shuffle()
                                           ->take($questionCount);
                    }
                }
                break;
        }

        // Remove correct answers from the response
        $questionsForClient = $questions->map(function ($question) {
            return [
                '_id' => $question->_id,
                'question_text' => $question->question_text,
                'options' => $question->options,
                'difficulty' => $question->difficulty,
                'tags' => $question->tags,
            ];
        });

        return response()->json([
            'type' => $type,
            'questions' => $questionsForClient,
            'time_limit' => $this->getTimeLimit($type),
            'total_questions' => $questions->count(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:mock_exam,topic_based,random',
            'topic_id' => 'nullable|exists:topics,_id',
            'questions' => 'required|array',
            'user_answers' => 'required|array',
            'time_taken' => 'required|integer',
        ]);

        // Get the original questions with correct answers
        $questionIds = collect($validated['questions'])->pluck('_id');
        $originalQuestions = Question::whereIn('_id', $questionIds)->get();

        // Calculate score
        $correctAnswers = 0;
        $totalQuestions = count($validated['questions']);

        foreach ($validated['user_answers'] as $questionId => $userAnswer) {
            $question = $originalQuestions->firstWhere('_id', $questionId);
            if ($question && $question->correct_answer == $userAnswer) {
                $correctAnswers++;
            }
        }

        $score = $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100, 2) : 0;

        $quiz = Quiz::create([
            'user_id' => $request->user()->id,
            'topic_id' => $validated['topic_id'],
            'type' => $validated['type'],
            'questions' => $validated['questions'],
            'user_answers' => $validated['user_answers'],
            'score' => $score,
            'total_questions' => $totalQuestions,
            'time_taken' => $validated['time_taken'],
            'status' => Quiz::STATUS_COMPLETED,
            'started_at' => now()->subSeconds($validated['time_taken']),
            'completed_at' => now(),
        ]);

        return response()->json([
            'quiz' => $quiz,
            'score' => $score,
            'correct_answers' => $correctAnswers,
            'total_questions' => $totalQuestions,
        ]);
    }

    public function show($id, Request $request)
    {
        $quiz = Quiz::with('topic')
                   ->where('_id', $id)
                   ->where('user_id', $request->user()->id)
                   ->firstOrFail();

        return response()->json($quiz);
    }

    public function getResults($id, Request $request)
    {
        $quiz = Quiz::where('_id', $id)
                   ->where('user_id', $request->user()->id)
                   ->firstOrFail();

        // Get detailed results with correct answers
        $questionIds = collect($quiz->questions)->pluck('_id');
        $originalQuestions = Question::whereIn('_id', $questionIds)->get();

        $detailedResults = [];
        foreach ($quiz->questions as $index => $question) {
            $originalQuestion = $originalQuestions->firstWhere('_id', $question['_id']);
            $userAnswer = $quiz->user_answers[$question['_id']] ?? null;
            
            $detailedResults[] = [
                'question' => $question,
                'user_answer' => $userAnswer,
                'correct_answer' => $originalQuestion->correct_answer,
                'is_correct' => $userAnswer == $originalQuestion->correct_answer,
                'explanation' => $originalQuestion->explanation,
            ];
        }

        return response()->json([
            'quiz' => $quiz,
            'results' => $detailedResults,
        ]);
    }

    public function getDashboardStats(Request $request)
    {
        $userId = $request->user()->id;

        $stats = [
            'total_quizzes' => Quiz::where('user_id', $userId)->count(),
            'average_score' => Quiz::where('user_id', $userId)->avg('score') ?: 0,
            'total_questions_answered' => Quiz::where('user_id', $userId)->sum('total_questions'),
            'recent_quizzes' => Quiz::with('topic')
                                  ->where('user_id', $userId)
                                  ->orderBy('created_at', 'desc')
                                  ->limit(5)
                                  ->get(),
        ];

        // Calculate correct rate
        $totalQuizzes = Quiz::where('user_id', $userId)->get();
        $totalCorrect = 0;
        $totalAnswered = 0;

        foreach ($totalQuizzes as $quiz) {
            $totalAnswered += $quiz->total_questions;
            $totalCorrect += ($quiz->score / 100) * $quiz->total_questions;
        }

        $stats['correct_rate'] = $totalAnswered > 0 ? round(($totalCorrect / $totalAnswered) * 100, 1) : 0;

        return response()->json($stats);
    }

    private function getQuestionCount($type)
    {
        switch ($type) {
            case 'mock-exam':
                return 65; // AWS SAA exam has 65 questions
            case 'topic-based':
                return 20;
            case 'random':
                return 10;
            default:
                return 10;
        }
    }

    private function getTimeLimit($type)
    {
        switch ($type) {
            case 'mock-exam':
                return 130; // 130 minutes for mock exam
            default:
                return null; // No time limit for other types
        }
    }
}