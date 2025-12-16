<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Answers extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_email',
        'question_id',
        'answer',
        'like_count',
        'dislike_count',
    ];
}
