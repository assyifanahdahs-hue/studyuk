<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudyHistory extends Model
{
    protected $fillable = [
        'user_id',
        'study_date',
        'study_time',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}