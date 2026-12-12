<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class QueryDemo
{
    public function run(string $mode, int $limit = 5): array
    {
        if (! in_array($mode, ['lazy', 'eager'], true) || $limit < 1 || $limit > 100) {
            throw new InvalidArgumentException('Use lazy or eager mode and between 1 and 100 posts.');
        }

        $connection = DB::connection();
        $connection->getPdo(); // Connect before measuring this example.
        $wasLogging = $connection->logging();
        $connection->flushQueryLog();
        $connection->enableQueryLog();

        try {
            $query = Post::query()->orderBy('id')->limit($limit);

            if ($mode === 'eager') {
                $query->with('user'); // The fix demonstrated in the Reel.
            }

            $posts = $query->get();
            $rows = [];

            foreach ($posts as $post) {
                $rows[] = [
                    'title' => $post->title,
                    'author' => $post->user->name,
                ];
            }

            // Capture after accessing the relationship, including lazy queries.
            $queries = $connection->getQueryLog();
        } finally {
            $connection->disableQueryLog();
            $connection->flushQueryLog();

            if ($wasLogging) {
                $connection->enableQueryLog();
            }
        }

        return [
            'mode' => $mode,
            'post_count' => count($rows),
            'query_count' => count($queries),
            'posts' => $rows,
            'queries' => $queries,
        ];
    }
}
