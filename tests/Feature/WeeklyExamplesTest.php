<?php

namespace Tests\Feature;

use App\Models\DemoOrder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeeklyExamplesTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_key_replays_one_order_and_changed_payload_is_rejected(): void
    {
        $data = ['sku' => 'laravel-guide', 'quantity' => 2];
        $a = $this->postJson('/demo/orders', $data, ['Idempotency-Key' => 'purchase-123'])->assertCreated()->assertHeader('Idempotency-Replayed', 'false');
        $b = $this->postJson('/demo/orders', $data, ['Idempotency-Key' => 'purchase-123'])->assertOk()->assertHeader('Idempotency-Replayed', 'true');
        $this->assertSame($a->json(), $b->json());
        $this->postJson('/demo/orders', ['sku' => 'laravel-guide', 'quantity' => 1], ['Idempotency-Key' => 'purchase-123'])->assertStatus(409);
        $this->assertDatabaseCount('demo_orders', 1);
        $this->assertSame(99800, DemoOrder::first()->total_paise);
    }

    public function test_different_keys_create_different_purchases_and_bad_input_creates_none(): void
    {
        $data = ['sku' => 'laravel-guide', 'quantity' => 1];
        $this->postJson('/demo/orders', $data)->assertUnprocessable();
        $this->postJson('/demo/orders', ['sku' => 'fake', 'quantity' => 0], ['Idempotency-Key' => 'x'])->assertUnprocessable();
        $this->assertDatabaseCount('demo_orders', 0);
        $this->postJson('/demo/orders', $data, ['Idempotency-Key' => 'a'])->assertCreated();
        $this->postJson('/demo/orders', $data, ['Idempotency-Key' => 'b'])->assertCreated();
        $this->assertDatabaseCount('demo_orders', 2);
    }

    public function test_count_example_runs_with_sample_relationship(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->artisan('demo:count')->expectsOutputToContain('aggregate avoids loading')->assertSuccessful();
    }
}
