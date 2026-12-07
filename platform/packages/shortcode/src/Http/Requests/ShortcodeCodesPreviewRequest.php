<?php

namespace Botble\Shortcode\Http\Requests;

use Botble\Support\Http\Requests\Request;

class ShortcodeCodesPreviewRequest extends Request
{
    public function rules(): array
    {
        return [
            'codes' => ['required', 'array', 'min:1', 'max:50'],
            'codes.*' => ['required', 'string', 'max:20000'],
        ];
    }
}
