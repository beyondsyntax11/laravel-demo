<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueryDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_five_posts_return_identical_data_with_six_vs_two_queries(): void
    {
        $this->seed(DatabaseSeeder::class);
        $response = $this->getJson('/?posts=5')->assertOk();
        $response->assertJsonPath('lazy.query_count', 6)->assertJsonPath('eager.query_count', 2);
        $this->assertSame($response->json('lazy.posts'), $response->json('eager.posts'));
    }

    public function test_eager_loading_still_uses_two_queries_for_one_hundred_posts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->getJson('/demo/lazy?posts=100')->assertOk()->assertJsonPath('query_count', 101);
        $this->getJson('/demo/eager?posts=100')->assertOk()->assertJsonPath('query_count', 2)->assertJsonCount(100, 'posts');
    }

    public function test_invalid_limits_and_modes_are_rejected(): void
    {
        $this->getJson('/demo/eager?posts=0')->assertUnprocessable();
        $this->getJson('/demo/eager?posts=101')->assertUnprocessable();
        $this->getJson('/demo/eager?posts=abc')->assertUnprocessable();
        $this->getJson('/demo/unknown')->assertNotFound();
    }

    public function test_seeder_can_be_run_again_and_command_shows_the_comparison(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('posts', 100);
        $this->assertDatabaseCount('users', 3);
        $this->artisan('demo:queries', ['--posts' => 5])->expectsOutputToContain('Lazy loading')->expectsOutputToContain('Eager loading')->assertSuccessful();
        $this->artisan('demo:queries', ['--posts' => 101])->assertFailed();
    }
}
