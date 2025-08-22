<?php

namespace App\Models;

use Jenssegers\Mongodb\Eloquent\Model;

class Topic extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'topics';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'order',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer'
    ];

    public $timestamps = false;

    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    public function notes()
    {
        return $this->hasMany(Note::class);
    }
}