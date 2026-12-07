<?php

namespace Botble\Shortcode\Http\Requests;

use Botble\Support\Http\Requests\Request;

class RenderBlockUiRequest extends Request
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'attributes' => ['nullable', 'array', 'max:30'],
            'attributes.*' => ['nullable', 'string', 'max:5000'],
            'content' => ['nullable', 'string', 'max:20000'],
        ];
    }
}
