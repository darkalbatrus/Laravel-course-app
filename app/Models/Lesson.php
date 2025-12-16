<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
      protected $fillable = [
        'title',
        'description',
        'video_url',
        'file_url',
        'order',
        'section_id',
    ];
}  
