<?php

namespace App\Jobs;

use App\Models\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;


class SendLog implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $key;
    protected $message;
    protected $data;
    protected $email;
    /**
     * Create a new job instance.
     */
    public function __construct($key, $message, $data = [], $email)
    {
        $this->key = $key;
        $this->message = $message;
        $this->data = $data;
        $this->email = $email;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $dataString = is_array($this->data)
            ? json_encode($this->data, JSON_UNESCAPED_UNICODE)
            : $this->data;

        \App\Models\Log::create([
            'key' => $this->key,
            'message' => $this->message,
            'data' => $dataString,
            'user_id' => $this->email,
        ]);
    }
}
