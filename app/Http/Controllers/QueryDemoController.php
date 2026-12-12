<?php

namespace App\Http\Controllers;

use App\Services\QueryDemo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QueryDemoController extends Controller
{
    public function index(Request $request, QueryDemo $demo): JsonResponse
    {
        $limit = $this->postLimit($request);

        return response()->json([
            'lesson' => 'Laravel N+1 queries and eager loading',
            'note' => 'Counts include only the posts and authors queries in each example.',
            'lazy' => $demo->run('lazy', $limit),
            'eager' => $demo->run('eager', $limit),
            'try' => ['/demo/lazy?posts=5', '/demo/eager?posts=5', '/?posts=100'],
        ], 200, [], JSON_PRETTY_PRINT);
    }

    public function show(Request $request, QueryDemo $demo, string $mode): JsonResponse
    {
        return response()->json($demo->run($mode, $this->postLimit($request)), 200, [], JSON_PRETTY_PRINT);
    }

    private function postLimit(Request $request): int
    {
        $data = $request->validate(['posts' => ['sometimes', 'integer', 'min:1', 'max:100']]);

        return (int) ($data['posts'] ?? 5);
    }
}
