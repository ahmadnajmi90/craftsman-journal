<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Post;
use App\Services\PostWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $query = Post::with([
            'user' => fn ($query) => $query->withCount(['posts' => fn ($query) => $query->where('status', 'published')]),
            'tags',
        ])->latest();
        if (! $request->user()?->is_admin) {
            $query->where(fn ($query) => $query->where('status', 'published')->when($request->user(), fn ($query, $user) => $query->orWhere('user_id', $user->id)));
        }
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $query->when($search !== '', fn ($query) => $query->where('title', 'like', '%'.$search.'%'));
        $status = $request->validate([
            'status' => ['nullable', Rule::in(['draft', 'published'])],
        ])['status'] ?? null;
        $query->when($status, fn ($query) => $query->where('status', $status));
        if ($request->query('mine') && $request->user()) {
            $query->where('user_id', $request->user()->id);
        }

        return view('posts.index', ['posts' => $query->paginate(6)->withQueryString(), 'search' => $search, 'status' => $status]);
    }

    public function show(Post $post)
    {
        Gate::authorize('view', $post);

        return view('posts.show', ['post' => $post->load(['user', 'tags'])]);
    }

    public function create()
    {
        Gate::authorize('create', Post::class);

        return view('posts.create', ['post' => new Post(['status' => 'draft'])]);
    }

    public function store(StorePostRequest $request, PostWriter $writer)
    {
        $post = $writer->save($request->user(), $request->validated());

        return to_route('posts.show', $post)->with('status', 'Your journal entry was created.');
    }

    public function edit(Post $post)
    {
        Gate::authorize('update', $post);

        return view('posts.edit', ['post' => $post->load('tags')]);
    }

    public function update(UpdatePostRequest $request, Post $post, PostWriter $writer)
    {
        $writer->save($request->user(), $request->validated(), $post);

        return to_route('posts.show', $post)->with('status', 'Your changes were saved.');
    }

    public function destroy(Post $post, PostWriter $writer)
    {
        Gate::authorize('delete', $post);
        $writer->delete($post);

        return to_route('posts.index')->with('status', 'The entry and its files were deleted.');
    }

    public function attachment(Post $post)
    {
        Gate::authorize('downloadAttachment', $post);
        abort_unless($post->attachment_path && Storage::disk('local')->exists($post->attachment_path), 404);

        return Storage::disk('local')->download($post->attachment_path);
    }
}
