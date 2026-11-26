<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:20'],
            'status' => ['sometimes', 'required', 'in:draft,published'],
            'tags' => ['nullable', 'string', 'max:255'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,txt', 'max:5120'],
            'remove_cover' => ['sometimes', 'boolean'],
            'remove_attachment' => ['sometimes', 'boolean'],
        ];
    }
}
