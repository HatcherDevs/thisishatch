@php
    $values = $values == '[null]' ? '[]' : $values;
    $attributes = $attributes ?? [];
    $enableCrop = $enableCrop ?? false;
    $allowThumb = Arr::get($attributes, 'allow_thumb', !$enableCrop);
    $images = array_filter((array) old($name, !is_array($values) ? json_decode($values ?: '', true) : $values));
@endphp

<x-core::form.images :name="$name" :allow-thumb="$allowThumb" :allow-crop="$enableCrop" :images="$images" />
