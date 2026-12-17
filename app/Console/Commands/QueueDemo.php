<?php

namespace App\Console\Commands;

use App\Jobs\SendDemoWelcomeEmail;
use App\Models\QueueDemoRun;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;

class QueueDemo extends Command
{
    protected $signature = 'demo:queue {mode=queued : queued, sync, or status} {--email=student@example.com} {--id=}';

    protected $description = 'Compare blocking welcome email work with a database queue and inspect completion';

    public function handle(): int
    {
        $mode = $this->argument('mode');
        if ($mode === 'status') {
            $query = QueueDemoRun::latest('id');
            if ($this->option('id')) {
                $query->whereKey($this->option('id'));
            }
            $this->table(['ID', 'Email', 'Mode', 'Status', 'Completed'], $query->limit(10)->get()->map(fn ($run) => [
                $run->id, $run->email, $run->mode, $run->status, $run->completed_at?->toDateTimeString() ?? '-',
            ])->all());

            return self::SUCCESS;
        }
        if (! in_array($mode, ['sync', 'queued'], true) || ! filter_var($this->option('email'), FILTER_VALIDATE_EMAIL)) {
            $this->error('Use sync, queued, or status and a valid --email address.');

            return self::FAILURE;
        }

        $start = hrtime(true);
        $run = QueueDemoRun::create(['email' => $this->option('email'), 'mode' => $mode]);
        $job = new SendDemoWelcomeEmail($run->id);
        if ($mode === 'sync') {
            Bus::dispatchSync($job);
        } else {
            // Explicit connection keeps this example asynchronous even if QUEUE_CONNECTION=sync.
            Bus::dispatch($job->onConnection('database')->onQueue('demo'));
        }
        $elapsed = (hrtime(true) - $start) / 1e6;
        $this->info("Run #{$run->id}: ".$run->fresh()->status);
        $this->line(sprintf('Caller returned in %.1f ms (includes database/dispatch overhead).', $elapsed));
        $this->line('Default mailer writes to storage/logs/laravel.log; no email provider is required.');
        if ($mode === 'queued') {
            $this->line('Process it with: php artisan queue:work database --queue=demo --tries=1 --timeout=30');
        }

        return self::SUCCESS;
    }
}
