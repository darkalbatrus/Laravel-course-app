<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class VoteStatus extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'answer_id',
        'user_email',
        'vote',
    ];
}
