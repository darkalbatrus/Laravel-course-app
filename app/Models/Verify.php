<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Verify extends Model
{
    use HasFactory;

    protected $table = 'email_verifications';

    protected $fillable = [
        'id',
        'code',
        'expires_at',
    ];

    protected $dates = [
        'expires_at',
        'created_at',
        'updated_at',
    ];

    public $timestamps = true;
}
