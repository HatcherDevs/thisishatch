@php
    $shortcodes = Shortcode::getAll();

    if (isset($shortcodes['project-images'])) {
        Assets::addStyles('cropper')
            ->addScripts('cropper')
            ->addScriptsDirectly(
                'vendor/core/plugins/projects/js/project-images-crop.js?v=' .
                    filemtime(public_path('vendor/core/plugins/projects/js/project-images-crop.js')),
            );
    }
@endphp

<script>
    window.BB_SHORTCODES = {!! Js::from(
        collect($shortcodes)->mapWithKeys(
                fn($shortcode, $key) => [
                    $key => !empty($shortcode['name']) ? $shortcode['name'] : (!empty($shortcode['description']) ?: $key),
                ],
            )->toArray(),
    ) !!}
    window.BB_SHORTCODE_PREVIEW = {!! Js::from([
        'codesUrl' => route('short-codes.ajax-preview-codes'),
        'icons' => [
            'fit' => \Botble\Icon\Facades\Icon::render('ti ti-device-desktop'),
            'tablet' => \Botble\Icon\Facades\Icon::render('ti ti-device-tablet'),
            'phone' => \Botble\Icon\Facades\Icon::render('ti ti-device-mobile'),
        ],
        'actions' => [
            'edit' => \Botble\Icon\Facades\Icon::render('ti ti-pencil'),
            'up' => \Botble\Icon\Facades\Icon::render('ti ti-arrow-up'),
            'down' => \Botble\Icon\Facades\Icon::render('ti ti-arrow-down'),
            'delete' => \Botble\Icon\Facades\Icon::render('ti ti-trash'),
        ],
        'styles' => [
            asset('themes/hatch-concept-studio/css/bootstrap.min.css') .
            '?v=' .
            theme_asset_version('css/bootstrap.min.css'),
            asset('themes/hatch-concept-studio/css/about.css') . '?v=' . theme_asset_version('css/about.css'),
            asset('themes/hatch-concept-studio/css/swiper-bundle.min.css') .
            '?v=' .
            theme_asset_version('css/swiper-bundle.min.css'),
            asset('themes/hatch-concept-studio/css/project-details-2.css') .
            '?v=' .
            theme_asset_version('css/project-details-2.css'),
        ],
        'scripts' => [
            asset('themes/hatch-concept-studio/js/swiper-bundle.min.js') .
            '?v=' .
            theme_asset_version('js/swiper-bundle.min.js'),
        ],
    ]) !!}
</script>

<style>
    .ck-editor__editable_inline .bb-shortcode-inline {
        padding: 0 !important;
        border: 0 !important;
        background: transparent !important;
        color: transparent !important;
        font-size: 0 !important;
        line-height: 0 !important;
    }

    .ck-editor__editable_inline .bb-shortcode-inline::after {
        display: none !important;
    }

    .shortcode-preview-viewport-controls .btn {
        display: inline-flex;
        width: 36px;
        height: 36px;
        align-items: center;
        justify-content: center;
        padding: 0;
    }

    .shortcode-preview-viewport-controls svg {
        width: 18px;
        height: 18px;
    }

    .shortcode-preview-inline-toolbar {
        position: fixed;
        z-index: 1080;
        display: inline-flex;
        gap: 2px;
        padding: 4px;
        border: 1px solid rgba(15, 23, 42, 0.1);
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.18);
    }

    .shortcode-preview-inline-toolbar[hidden] {
        display: none;
    }

    .shortcode-preview-inline-toolbar .btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 32px;
        padding: 0 10px;
        font-size: 13px;
        line-height: 1;
        white-space: nowrap;
    }

    .shortcode-preview-inline-toolbar svg {
        width: 16px;
        height: 16px;
    }

    .shortcode-preview-inline-toolbar [data-shortcode-action='delete'] {
        color: #d63939;
    }
</style>

<x-core::modal :title="trans('packages/shortcode::shortcode.ui-blocks')" id="shortcode-list-modal" class="shortcode-list-modal" size="full" :scrollable="true">
    <x-core::form.text-input type="search" name="search" :placeholder="trans('packages/shortcode::shortcode.search')" :group-flat="true">
        <x-slot:prepend>
            <span class="input-group-text">
                <x-core::icon name="ti ti-search" />
            </span>
        </x-slot:prepend>

        <x-slot:append>
            <button type="button" class="input-group-text" data-bb-toggle="shortcode-clear-search">
                <x-core::icon name="ti ti-x" />
            </button>
        </x-slot:append>
    </x-core::form.text-input>

    <div class="row shortcode-list">
        @foreach ($shortcodes as $key => $shortcode)
            @continue(!isset($shortcode['name']))
            <div class="col-xl-3 col-lg-4 col-sm-6 mb-3">
                <label class="shortcode-item-wrapper w-100" data-bb-toggle="shortcode-select"
                    data-name="{{ $shortcode['name'] }}"
                    data-url="{{ route('short-codes.ajax-get-admin-config', $key) }}"
                    data-description="{{ $shortcode['description'] }}"
                    href="{{ route('short-codes.ajax-get-admin-config', $key) }}" data-key="{{ $key }}"
                    for="shortcode-item-{{ $loop->index }}">
                    <input class="d-none shortcode-item-input" id="shortcode-item-{{ $loop->index }}"
                        value="{{ $loop->index }}" type="radio" name="shortcode_name"
                        data-bb-toggle="shortcode-item-radio">
                    <div class="shortcode-item">
                        <x-core::card>
                            <div class="image-wrapper w-100 position-relative overflow-hidden">
                                <img src="{{ $image = Arr::get($shortcode, 'previewImage') ?: asset('vendor/core/packages/shortcode/images/placeholder-code.jpg') }}"
                                    alt="{{ $shortcode['name'] }}" />
                            </div>

                            <x-core::card.header>
                                <div class="w-100">
                                    <x-core::card.title class="mb-1" title="{{ $shortcode['name'] }}">
                                        {{ $shortcode['name'] }}
                                    </x-core::card.title>

                                    <div class="row align-items-center">
                                        <x-core::card.subtitle class="col-9" title="{{ $shortcode['description'] }}">
                                            {{ $shortcode['description'] }}
                                        </x-core::card.subtitle>

                                        <div class="col-3 text-end">
                                            <x-core::button size="xs" class="use-button"
                                                data-bb-toggle="shortcode-button-use">
                                                {{ trans('packages/shortcode::shortcode.use') }}
                                            </x-core::button>
                                        </div>
                                    </div>
                                </div>
                            </x-core::card.header>
                        </x-core::card>
                    </div>
                </label>
            </div>
        @endforeach
    </div>

    <x-core::empty-state :title="trans('packages/shortcode::shortcode.no_shortcode_found')" style="display: none;" class="shortcode-empty" />

    <x-slot:footer>
        <div class="btn-list">
            <x-core::button data-bs-dismiss="modal">
                {{ trans('core/base::base.close') }}
            </x-core::button>

            <x-core::button color="primary" data-bb-toggle="shortcode-use" disabled>
                {{ trans('packages/shortcode::shortcode.use') }}
            </x-core::button>
        </div>
    </x-slot:footer>
</x-core::modal>

<x-core::modal :title="trans('core/base::forms.add_short_code')" id="shortcode-modal" class="shortcode-modal" :scrollable="true"
    data-bs-backdrop="static">
    <form class="shortcode-data-form">
        <input type="hidden" class="shortcode-input-key">
        <div class="shortcode-admin-config short-code-admin-config"></div>
    </form>

    <x-slot:footer>
        <x-core::button data-bs-dismiss="modal">
            {{ trans('core/base::tables.cancel') }}
        </x-core::button>
        <x-core::button color="primary" data-bb-toggle="shortcode-add-single" :data-add-text="trans('core/base::forms.add')" :data-update-text="trans('core/base::forms.update')">
            {{ trans('core/base::forms.add') }}
        </x-core::button>
    </x-slot:footer>
</x-core::modal>
