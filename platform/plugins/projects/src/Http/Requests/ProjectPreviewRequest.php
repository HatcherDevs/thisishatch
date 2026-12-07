<?php

namespace Botble\Projects\Http\Requests;

use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class ProjectPreviewRequest extends Request
{
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'string', 'max:255'],
            'cover' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'string', 'max:10'],
            'tagline' => ['nullable', 'string', 'max:65000'],
            'content' => ['nullable', 'string'],
            'category_id' => ['nullable', Rule::exists('project_categories', 'id')],
            'tag_names' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
