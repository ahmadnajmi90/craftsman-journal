<?php

namespace App\Http\Requests;

use App\Models\Post;

class UpdatePostRequest extends StorePostRequest
{
    public function authorize(): bool
    {
        $post = $this->route('post');

        return $post instanceof Post && ($this->user()?->can('update', $post) ?? false);
    }
}
