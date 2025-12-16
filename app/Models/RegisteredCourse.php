<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegisteredCourse extends Model
{
    protected $fillable = [
        'user_email',
        'course_id',
    ];
}
