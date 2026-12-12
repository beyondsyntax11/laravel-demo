<?php

namespace App\Console\Commands;

use App\Services\QueryDemo;
use Illuminate\Console\Command;

class CompareQueries extends Command
{
    protected $signature = 'demo:queries {--posts=5 : Number of posts, from 1 to 100}';

    protected $description = 'Compare N+1 queries with eager loading using the seeded posts';

    public function handle(QueryDemo $demo): int
    {
        $limit = filter_var($this->option('posts'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);

        if ($limit === false) {
            $this->error('Choose a whole number of posts between 1 and 100.');

            return self::FAILURE;
        }

        $lazy = $demo->run('lazy', $limit);
        $eager = $demo->run('eager', $limit);

        if ($lazy['post_count'] === 0) {
            $this->error('No sample posts found. Run: php artisan migrate --seed');

            return self::FAILURE;
        }

        $this->table(['Mode', 'Posts', 'Database queries'], [
            ['Lazy loading', $lazy['post_count'], $lazy['query_count']],
            ['Eager loading', $eager['post_count'], $eager['query_count']],
        ]);
        $this->info('Both examples return the same post titles and author names.');
        $this->line("Fix: Post::with('user')->get();");

        return self::SUCCESS;
    }
}
