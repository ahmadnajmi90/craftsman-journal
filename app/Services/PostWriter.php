<?php

namespace App\Services;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PostWriter
{
    public function save(User $user, array $data, ?Post $post = null): Post
    {
        $post ??= $user->posts()->make();
        $newFiles = [];
        $oldFiles = [];

        try {
            foreach (['cover' => 'public', 'attachment' => 'local'] as $field => $disk) {
                $column = $field.'_path';
                if (($data[$field] ?? null) instanceof UploadedFile) {
                    $path = $data[$field]->store($field === 'cover' ? 'covers' : 'attachments', $disk);
                    $newFiles[] = [$disk, $path];
                    if ($post->$column) {
                        $oldFiles[] = [$disk, $post->$column];
                    }
                    $data[$column] = $path;
                } elseif ($data['remove_'.$field] ?? false) {
                    if ($post->$column) {
                        $oldFiles[] = [$disk, $post->$column];
                    }
                    $data[$column] = null;
                }
            }

            DB::transaction(function () use ($post, $data) {
                $post->fill(Arr::except($data, ['tags', 'cover', 'attachment', 'remove_cover', 'remove_attachment']));
                $post->status ??= 'draft';
                $post->published_at = $post->status === 'published' ? ($post->published_at ?? now()) : null;
                $post->save();

                if (array_key_exists('tags', $data)) {
                    $names = collect(explode(',', $data['tags'] ?? ''))->map(fn ($name) => Str::lower(mb_substr(trim($name), 0, 50)))->filter()->unique();
                    $ids = $names->map(fn ($name) => Tag::firstOrCreate(['name' => $name])->id);
                    $post->tags()->sync($ids);
                }
            });
        } catch (Throwable $exception) {
            foreach ($newFiles as [$disk, $path]) {
                Storage::disk($disk)->delete($path);
            }
            throw $exception;
        }

        foreach ($oldFiles as [$disk, $path]) {
            Storage::disk($disk)->delete($path);
        }

        return $post->load(['user', 'tags']);
    }

    public function delete(Post $post): void
    {
        $cover = $post->cover_path;
        $attachment = $post->attachment_path;
        DB::transaction(fn () => $post->delete());
        if ($cover) {
            Storage::disk('public')->delete($cover);
        }
        if ($attachment) {
            Storage::disk('local')->delete($attachment);
        }
    }
}
