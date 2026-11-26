<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\PostWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PostController extends Controller
{
    public function index(Request $request)
    {
        return PostResource::collection($request->user()->posts()->with(['user', 'tags'])->latest()->paginate(10));
    }

    private function authorizeOwned(Request $request, Post $post, string $ability): void
    {
        // API tokens are owner-scoped for every account, including administrators.
        abort_unless($post->user_id === $request->user()->id, 403);
        Gate::authorize($ability, $post);
    }

    public function show(Request $request, Post $post)
    {
        $this->authorizeOwned($request, $post, 'view');

        return new PostResource($post->load(['user', 'tags']));
    }

    public function store(StorePostRequest $request, PostWriter $writer)
    {
        return (new PostResource($writer->save($request->user(), $request->validated())))->response()->setStatusCode(201);
    }

    public function update(UpdatePostRequest $request, Post $post, PostWriter $writer)
    {
        $this->authorizeOwned($request, $post, 'update');

        return new PostResource($writer->save($request->user(), $request->validated(), $post));
    }

    public function destroy(Request $request, Post $post, PostWriter $writer)
    {
        $this->authorizeOwned($request, $post, 'delete');
        $writer->delete($post);

        return response()->noContent();
    }
}
