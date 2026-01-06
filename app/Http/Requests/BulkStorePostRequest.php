<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkStorePostRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'posts' => ['required', 'array', 'min:1'],
            'posts.*.title' => ['required', 'string', 'max:255'],
            'posts.*.slug' => ['nullable', 'string', 'max:255', 'distinct', 'unique:posts,slug'],
            'posts.*.excerpt' => ['nullable', 'string'],
            'posts.*.body' => ['required', 'string'],
            'posts.*.category_id' => ['required', 'integer', 'exists:categories,id'],
            'posts.*.published_at' => ['nullable', 'date'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
