<?php

namespace Tests\Feature;

use App\Jobs\SendDemoWelcomeEmail;
use App\Models\QueueDemoRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class QueueDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_queued_command_persists_pending_work_without_sending_email(): void
    {
        Mail::shouldReceive('raw')->never();
        $this->artisan('demo:queue', ['mode' => 'queued'])->assertSuccessful();
        $this->assertDatabaseHas('queue_demo_runs', ['mode' => 'queued', 'status' => 'pending']);
        $this->assertDatabaseHas('jobs', ['queue' => 'demo']);
    }

    public function test_worker_sends_email_and_marks_completion_without_resending_completed_run(): void
    {
        $run = QueueDemoRun::create(['email' => 'student@example.com', 'mode' => 'queued']);
        Mail::shouldReceive('raw')->once();
        $job = new SendDemoWelcomeEmail($run->id, 0);
        $job->handle();
        $job->handle();
        $this->assertSame('completed', $run->fresh()->status);
        $this->assertNotNull($run->fresh()->completed_at);
    }

    public function test_invalid_mode_does_not_create_work(): void
    {
        $this->artisan('demo:queue', ['mode' => 'invalid'])->assertFailed();
        $this->assertDatabaseCount('queue_demo_runs', 0);
    }
}
