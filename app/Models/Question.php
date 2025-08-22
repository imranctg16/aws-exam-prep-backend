<?php

namespace App\Models;

use Jenssegers\Mongodb\Eloquent\Model;

class Question extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'questions';

    protected $fillable = [
        'topic_id',
        'question_text',
        'options',
        'correct_answer',
        'explanation',
        'difficulty',
        'tags',
        'is_active'
    ];

    protected $casts = [
        'options' => 'array',
        'tags' => 'array',
        'is_active' => 'boolean',
        'correct_answer' => 'integer'
    ];

    public $timestamps = false;

    public function topic()
    {
        return $this->belongsTo(Topic::class);
    }

    public function userAnswers()
    {
        return $this->hasMany(UserAnswer::class);
    }

    public function scopeByDifficulty($query, $difficulty)
    {
        return $query->where('difficulty', $difficulty);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}