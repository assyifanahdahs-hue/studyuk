<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'study_time',
        'study_days',
        'study_sessions',
    ];

    protected $hidden = [
        'password'
    ];

    public function notes()
    {
        return $this->hasMany(\App\Models\Note::class);
    }

    public function studyHistories()
    {
        return $this->hasMany(\App\Models\StudyHistory::class);
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }
}