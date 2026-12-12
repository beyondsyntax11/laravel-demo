<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $authors = collect(['Asha', 'Ravi', 'Meera'])->map(fn ($name) => User::firstOrCreate(
                ['email' => strtolower($name).'@example.test'],
                ['name' => $name, 'password' => Hash::make('local-demo-only')],
            ));

            for ($number = 1; $number <= 100; $number++) {
                Post::updateOrCreate(
                    ['title' => sprintf('Laravel lesson %03d', $number)],
                    ['user_id' => $authors[($number - 1) % $authors->count()]->id, 'body' => 'A sample post for the N+1 query demo.'],
                );
            }
        });
    }
}
