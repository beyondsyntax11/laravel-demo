<?php

namespace App\Jobs;

use App\Models\QueueDemoRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendDemoWelcomeEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(public int $runId, public int $workSeconds = 2) {}

    public function handle(): void
    {
        $run = QueueDemoRun::findOrFail($this->runId);
        if ($run->completed_at) {
            return;
        }

        // Deliberately simulate a slow external task so the difference is visible.
        // Real email delivery already involves network latency; don't sleep in production.
        if ($this->workSeconds > 0) {
            sleep(min($this->workSeconds, 10));
        }

        Mail::raw("Welcome to Beyond Syntax! Your demo request #{$run->id} was processed using {$run->mode} mode.", function ($message) use ($run) {
            $message->to($run->email)->subject('Beyond Syntax: Laravel Queue demo');
        });

        $run->update(['status' => 'completed', 'completed_at' => now()]);
    }
}
