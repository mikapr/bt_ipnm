<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendVerificationCode implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $phone, public string $code = '0000') {}

    public function handle(): void
    {
        Log::info('SMS gateway stub', ['phone' => $this->phone, 'code' => $this->code]);
    }
}
