<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CountDemo extends Command
{
    protected $signature = 'demo:count';

    protected $description = 'Compare loading related posts with an SQL count aggregate';

    public function handle(): int
    {
        $user = User::has('posts')->first();
        if (! $user) {
            $this->error('Seed the sample data first: php artisan db:seed');

            return self::FAILURE;
        }
        $posts = $user->posts()->get();
        $count = $user->posts()->count();
        $this->table(['Method', 'Result', 'Post models loaded'], [
            ['posts()->get()->count()', $posts->count(), $posts->count()],
            ['posts()->count()', $count, 0],
        ]);
        $this->line('Both use a query here. The aggregate avoids loading every Post model.');
        $this->line('If the relationship is already loaded and you need its data, counting that collection is valid.');

        return self::SUCCESS;
    }
}
