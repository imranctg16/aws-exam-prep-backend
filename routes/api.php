<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\TopicController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\QuizController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Authentication routes
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth:sanctum');

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // User profile
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Topics
    Route::apiResource('topics', TopicController::class);
    
    // Questions
    Route::get('/topics/{slug}/questions', [QuestionController::class, 'getByTopic']);
    Route::apiResource('questions', QuestionController::class);
    
    // Notes
    Route::get('/topics/{slug}/notes', [NoteController::class, 'getByTopic']);
    Route::post('/topics/{slug}/notes', [NoteController::class, 'storeByTopic']);
    Route::apiResource('notes', NoteController::class);
    
    // Quizzes
    Route::get('/quiz/{type}', [QuizController::class, 'generateQuiz']);
    Route::post('/quiz', [QuizController::class, 'store']);
    Route::get('/quiz/{id}/results', [QuizController::class, 'getResults']);
    Route::apiResource('quizzes', QuizController::class)->only(['index', 'show']);
    
    // User progress and statistics
    Route::get('/dashboard/stats', [QuizController::class, 'getDashboardStats']);
});
