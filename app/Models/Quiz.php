<?php

namespace App\Models;

use Jenssegers\Mongodb\Eloquent\Model;

class Quiz extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'quizzes';
    
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'topic_id',
        'type',
        'questions',
        'user_answers',
        'score',
        'total_questions',
        'time_limit',
        'time_taken',
        'status',
        'started_at',
        'completed_at'
    ];

    protected $casts = [
        'questions' => 'array',
        'user_answers' => 'array',
        'score' => 'integer',
        'total_questions' => 'integer',
        'time_limit' => 'integer',
        'time_taken' => 'integer',
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $dates = [
        'started_at',
        'completed_at',
    ];

    const TYPE_MOCK_EXAM = 'mock_exam';
    const TYPE_TOPIC_BASED = 'topic_based';
    const TYPE_RANDOM = 'random';

    const STATUS_NOT_STARTED = 'not_started';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_ABANDONED = 'abandoned';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function topic()
    {
        return $this->belongsTo(Topic::class);
    }

    public function calculateScore()
    {
        if (empty($this->user_answers) || empty($this->questions)) {
            return 0;
        }

        $correct = 0;
        foreach ($this->user_answers as $questionId => $userAnswer) {
            $question = collect($this->questions)->firstWhere('_id', $questionId);
            if ($question && $question['correct_answer'] == $userAnswer) {
                $correct++;
            }
        }

        return round(($correct / count($this->questions)) * 100, 2);
    }

    /**
     * Convert a DateTime to a storable string.
     *
     * @param  mixed  $value
     * @return mixed
     */
    public function fromDateTime($value)
    {
        // If the value is already a UTCDateTime instance, we don't need to parse it.
        if ($value instanceof \MongoDB\BSON\UTCDateTime) {
            return $value;
        }

        // Let Eloquent convert the value to a DateTime instance.
        if (! $value instanceof \DateTimeInterface) {
            $value = parent::asDateTime($value);
        }

        // Convert to milliseconds timestamp for MongoDB
        $timestamp = (int) ($value->getTimestamp() * 1000);
        
        return new \MongoDB\BSON\UTCDateTime($timestamp);
    }
}