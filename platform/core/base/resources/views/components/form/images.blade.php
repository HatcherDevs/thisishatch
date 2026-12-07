@props([
    'name',
    'allowThumb' => true,
    'allowCrop' => false,
    'images' => [],
    'addImagesLabel' => trans('core/base::forms.add_images'),
    'resetLabel' => trans('core/base::forms.reset'),
])

<div {{ $attributes->merge(['class' => 'gallery-images-wrapper list-images form-fieldset']) }}>
    <div class="images-wrapper mb-2">
        <div data-bb-toggle="gallery-add" @class([
            'text-center cursor-pointer default-placeholder-gallery-image',
            'hidden' => !empty($images),
        ]) data-name="{{ $name }}">
            <div class="mb-3">
                <x-core::icon name="ti ti-photo-plus" size="md" class="text-secondary" />
            </div>
            <p class="mb-0 text-body">
                {{ trans('core/base::base.click_here') }}
                {{ trans('core/base::base.to_add_more_image') }}.
            </p>
        </div>
        <input name="{{ $name }}" type="hidden">
        <div class="row w-100 list-gallery-media-images @if (empty($images)) hidden @endif"
            data-name="{{ $name }}" data-allow-thumb="{{ $allowThumb }}">
            @if (!empty($images))
                @foreach ($images as $image)
                    @if (!empty($image))
                        <div class="col-lg-2 col-md-3 col-4 gallery-image-item-handler mb-2">
                            <div class="custom-image-box image-box">
                                <input class="image-data" name="{{ $name }}" type="hidden"
                                    value="{{ $image }}">
                                <div @class([
                                    'preview-image-wrapper w-100 mb-1',
                                    'preview-image-wrapper-not-allow-thumb' => !$allowThumb,
                                ])>
                                    <div class="preview-image-inner">
                                        <x-core::image class="preview-image"
                                            data-default="{{ $defaultImage = RvMedia::getDefaultImage() }}"
                                            src="{{ RvMedia::getImageUrl($image, $allowThumb ? 'thumb' : null, false, $defaultImage) }}" />
                                        <div class="image-picker-backdrop"></div>

                                        @if ($allowCrop)
                                            <x-core::button class="position-absolute top-0 start-0 m-1" type="button"
                                                size="sm" color="primary" icon="ti ti-crop" :icon-only="true"
                                                :title="__('Crop image')" data-bb-toggle="project-image-crop"
                                                style="z-index: 13;">
                                                {{ __('Crop image') }}
                                            </x-core::button>
                                        @endif

                                        <span class="image-picker-remove-button">
                                            <x-core::button class="p-0" @style(['display: none' => empty($image)]) :pill="true"
                                                data-bb-toggle="image-picker-remove" size="sm" icon="ti ti-x"
                                                :icon-only="true">
                                                {{ __('Remove image') }}
                                            </x-core::button>
                                        </span>
                                        <div data-bb-toggle="image-picker-edit"
                                            class="image-box-actions cursor-pointer"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            @endif
        </div>
    </div>
    <div @style(['display: none' => empty($image)]) class="footer-action">
        <a data-bb-toggle="gallery-add" href="#" class="me-2 cursor-pointer">{{ $addImagesLabel }}</a>
        <a href="#" class="text-danger" data-bb-toggle="gallery-reset">
            {{ $resetLabel }}
        </a>
    </div>

    @if ($allowCrop)
        <x-core::modal id="{{ $name }}-crop-modal" :title="__('Crop image')" size="xl"
            class="project-image-crop-modal">
            <input type="hidden" class="project-image-crop-upload-url"
                value="{{ route('media.files.upload.from.editor') }}">
            <div class="project-image-crop-messages d-none"
                data-success-message="{{ __('Cropped image saved to the media library.') }}"
                data-error-message="{{ __('Unable to save the cropped image.') }}"
                data-size-error="{{ __('Enter both dimensions between 1 and 4096 pixels.') }}"></div>
            <div class="row g-3">
                <div class="col-lg-8">
                    <img class="project-image-crop-target" src="" alt="{{ __('Crop image') }}"
                        style="display: block; max-width: 100%; max-height: 70vh;">
                </div>
                <div class="col-lg-4">
                    <div class="mb-3">
                        <label class="form-label"
                            for="{{ $name }}-crop-ratio">{{ __('Aspect ratio') }}</label>
                        <select id="{{ $name }}-crop-ratio" class="form-select project-image-crop-ratio">
                            <option value="free">{{ __('Free') }}</option>
                            <option value="original">{{ __('Original') }}</option>
                            <option value="1">1:1</option>
                            <option value="1.333333">4:3</option>
                            <option value="1.5">3:2</option>
                            <option value="1.777778">16:9</option>
                            <option value="0.75">3:4</option>
                            <option value="0.666667">2:3</option>
                            <option value="custom">{{ __('Custom size') }}</option>
                        </select>
                    </div>

                    <label class="form-label">{{ __('Output size (px)') }}</label>
                    <div class="row g-2">
                        <div class="col-6">
                            <input class="form-control project-image-crop-width" type="number" min="1"
                                max="4096" step="1" inputmode="numeric" placeholder="{{ __('Width') }}"
                                aria-label="{{ __('Output width in pixels') }}">
                        </div>
                        <div class="col-6">
                            <input class="form-control project-image-crop-height" type="number" min="1"
                                max="4096" step="1" inputmode="numeric" placeholder="{{ __('Height') }}"
                                aria-label="{{ __('Output height in pixels') }}">
                        </div>
                    </div>
                    <p class="form-hint mt-2">{{ __('Leave both sizes empty to keep the crop at its natural size.') }}
                    </p>
                </div>
            </div>

            <x-slot:footer>
                <x-core::button data-bs-dismiss="modal" type="button">
                    {{ trans('core/base::base.close') }}
                </x-core::button>
                <x-core::button type="button" color="primary" class="ms-auto"
                    data-bb-toggle="project-image-crop-save" icon="ti ti-crop">
                    {{ __('Save cropped copy') }}
                </x-core::button>
            </x-slot:footer>
        </x-core::modal>
    @endif
</div>
