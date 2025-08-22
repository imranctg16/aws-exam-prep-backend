<?php

namespace App\Models;

use Jenssegers\Mongodb\Eloquent\Model;

class UserAnswer extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'user_answers';

    protected $fillable = [
        'user_id',
        'question_id',
        'quiz_id',
        'selected_answer',
        'is_correct',
        'status'
    ];

    protected $casts = [
        'selected_answer' => 'integer',
        'is_correct' => 'boolean'
    ];

    const STATUS_UNDERSTOOD = 'understood';
    const STATUS_REVISIT = 'revisit';
    const STATUS_FLAGGED = 'flagged';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }
}