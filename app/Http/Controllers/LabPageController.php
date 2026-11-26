<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class LabPageController extends Controller
{
    private function entries(): array
    {
        return [
            1 => ['id' => 1, 'title' => 'First journal entry'],
            2 => ['id' => 2, 'title' => 'Learning named routes'],
        ];
    }

    public function index(): JsonResponse
    {
        return response()->json(array_values($this->entries()));
    }

    public function show(int $id): JsonResponse
    {
        $posts = $this->entries();
        abort_unless(isset($posts[$id]), 404);

        return response()->json($posts[$id]);
    }

    public function summary(int $id): JsonResponse
    {
        $posts = $this->entries();
        abort_unless(isset($posts[$id]), 404);

        return response()->json([
            'id' => $id,
            'title' => $posts[$id]['title'],
            'words' => str_word_count($posts[$id]['title']),
            'url' => route('lab.posts.show', $id),
        ]);
    }
}
