<?php

namespace App\Models;

use App\Jobs\SendLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Log extends Model
{
    use HasFactory;
    protected $fillable = [
        'key',
        'message',
        'data',
        'user_id',
    ];

    protected $casts = [
        'context' => 'array'
    ];

    public static function createLog($key, $message, $data = [], $email)
    {
        SendLog::dispatch(
            $key,
            $message,
            $data,
            $email,
        );
    }
}
