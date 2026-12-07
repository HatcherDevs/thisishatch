<?php

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Forms\FieldOptions\MediaImageFieldOption;
use Botble\Base\Forms\FieldOptions\MediaImagesFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\MediaImageField;
use Botble\Base\Forms\Fields\MediaImagesField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Projects\Models\Project;
use Botble\Shortcode\Compilers\Shortcode as ShortcodeCompiler;
use Botble\Shortcode\Facades\Shortcode;
use Botble\Shortcode\Forms\ShortcodeForm;
use Botble\Shortcode\ShortcodeField;
use Botble\Theme\Facades\Theme;
use Botble\Theme\Supports\ThemeSupport;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;

if (! function_exists('hatch_media_images_value')) {
    /**
     * Normalize a shortcode media images attribute into a list of image paths.
     *
     * Shortcode attributes are stored as a comma-separated string, so the admin
     * form fields must be given an array to pre-fill the previously selected images.
     *
     * @return array<int, string>
     */
    function hatch_media_images_value(mixed $images): array
    {
        if (is_string($images)) {
            $decodedImages = json_decode($images, true);

            $images = is_array($decodedImages) ? $decodedImages : explode(',', $images);
        }

        return array_values(array_filter(array_map(
            fn (mixed $image): string => is_string($image) ? trim($image) : '',
            (array) $images
        )));
    }
}

Event::listen(RouteMatched::class, function (): void {
    ThemeSupport::registerGoogleMapsShortcode();
    ThemeSupport::registerYoutubeShortcode();

    Shortcode::register(
        'hero-horse',
        __('Hero section - Horse'),
        __('Display a hero section with horse image, heading and optional button'),
        function (ShortcodeCompiler $shortcode) {
            return Theme::partial('shortcodes.hero-horse', compact('shortcode'));
        }
    );

    Shortcode::setAdminConfig('hero-horse', function (array $attributes) {
        return ShortcodeForm::createFromArray($attributes)
            ->add(
                'title',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Title'))
                    ->placeholder(__('This is Hatch'))
            )
            ->add(
                'subtitle',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Subtitle'))
                    ->placeholder(__('Creative studio in Dubai'))
            )
            ->add(
                'button_text',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Button text'))
                    ->placeholder(__('Explore projects'))
            )
            ->add(
                'button_url',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Button URL'))
                    ->placeholder('/projects')
            )
            ->add(
                'horse_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(__('Horse image'))
                    ->helperText(__('Optional. If empty, default horse image from theme assets will be used.'))
            );
    });

    Shortcode::register(
        'video-section',
        __('Video section'),
        __('Display native HTML5 video with configurable options'),
        function (ShortcodeCompiler $shortcode) {
            return Theme::partial('shortcodes.video-section', compact('shortcode'));
        }
    );

    Shortcode::setAdminConfig('video-section', function (array $attributes) {
        return ShortcodeForm::createFromArray($attributes)
            ->add(
                'video_url',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Video URL'))
                    ->placeholder(__('https://example.com/video.mp4'))
                    ->required()
            )
            ->add(
                'cover_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(__('Cover image'))
                    ->helperText(__('Optional. Used as video poster image before playback.'))
            )
            ->add(
                'autoplay',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(__('Auto play'))
                    ->choices([
                        '0' => __('No'),
                        '1' => __('Yes'),
                    ])
                    ->selected($attributes['autoplay'] ?? '0')
            )
            ->add(
                'mute',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(__('Mute'))
                    ->choices([
                        '0' => __('No'),
                        '1' => __('Yes'),
                    ])
                    ->selected($attributes['mute'] ?? '1')
            )
            ->add(
                'loop',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(__('Loop'))
                    ->choices([
                        '0' => __('No'),
                        '1' => __('Yes'),
                    ])
                    ->selected($attributes['loop'] ?? '0')
            );
    });

    Shortcode::register(
        'contact-info',
        __('Contact info block'),
        __('Display contact information and social links block'),
        function (ShortcodeCompiler $shortcode) {
            return Theme::partial('shortcodes.contact-info', compact('shortcode'));
        }
    );

    Shortcode::setAdminConfig('contact-info', function (array $attributes) {
        return ShortcodeForm::createFromArray($attributes)
            ->add(
                'heading',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Heading'))
                    ->placeholder(__('Don\'t be shy'))
                    ->defaultValue('Don\'t be shy')
            )
            ->add(
                'email',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Email'))
                    ->placeholder(__('info@thisishatch.com'))
                    ->defaultValue('info@thisishatch.com')
            )
            ->add(
                'dubai_label',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Dubai label'))
                    ->placeholder(__('Dubai'))
                    ->defaultValue('Dubai')
            )
            ->add(
                'dubai_address',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(__('Dubai address'))
                    ->placeholder(__('Office B103, Bldg 6, Dubai Design District, Dubai, UAE'))
                    ->defaultValue('Office B103, Bldg 6, Dubai Design District, Dubai, UAE')
            )
            ->add(
                'dubai_phone_text',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Dubai phone text'))
                    ->placeholder(__('+971 (04) 4247 795'))
                    ->defaultValue('+971 (04) 4247 795')
            )
            ->add(
                'dubai_phone_link',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Dubai phone link'))
                    ->placeholder(__('+971044247795'))
                    ->defaultValue('+971044247795')
            )
            ->add(
                'cairo_label',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Cairo label'))
                    ->placeholder(__('Cairo'))
            )
            ->add(
                'cairo_address',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(__('Cairo address'))
                    ->placeholder(__('17 Galal Al Din Al Deswqi, Almazah, Heliopolis, Cairo, Egypt'))
            )
            ->add(
                'behance_url',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Behance URL'))
                    ->placeholder(__('https://www.behance.net/'))
            )
            ->add(
                'instagram_url',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Instagram URL'))
                    ->placeholder(__('https://www.instagram.com/thisishatch'))
            )
            ->add(
                'linkedin_url',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('LinkedIn URL'))
                    ->placeholder(__('https://www.linkedin.com/company/hatch-concept-studio'))
            );
    });

    Shortcode::register(
        'projects-carousel',
        __('Projects carousel'),
        __('Display projects as a carousel'),
        function (ShortcodeCompiler $shortcode) {
            $projects = Project::query()
                ->with(['category', 'tags'])
                ->where('status', BaseStatusEnum::PUBLISHED)
                ->where('highlight', true)
                ->orderBy('order')
                ->orderByDesc('id')
                ->get();

            return Theme::partial('shortcodes.projects-carousel', compact('shortcode', 'projects'));
        }
    );

    Shortcode::setAdminConfig('projects-carousel', function (array $attributes) {
        return ShortcodeForm::createFromArray($attributes)
            ->add(
                'right_title',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Right title'))
                    ->placeholder(__('Enter title displayed on the right'))
            )
            ->add(
                'left_description',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(__('Left description'))
                    ->placeholder(__('Enter description displayed on the left'))
            )
            ->add(
                'autoplay',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(__('Auto play'))
                    ->choices([
                        '0' => __('No'),
                        '1' => __('Yes'),
                    ])
                    ->selected($attributes['autoplay'] ?? '0')
            );
    });

    Shortcode::register(
        'image-slides',
        __('Image slides'),
        __('Display image slides'),
        function (ShortcodeCompiler $shortcode) {
            return Theme::partial('shortcodes.image-slides', compact('shortcode'));
        }
    );

    Shortcode::setAdminConfig('image-slides', function (array $attributes) {
        return ShortcodeForm::createFromArray($attributes)
            ->add(
                'images',
                MediaImagesField::class,
                MediaImagesFieldOption::make()
                    ->label(__('Images'))
                    ->values(hatch_media_images_value($attributes['images'] ?? []))
            )
            ->add(
                'autoplay',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(__('Auto play'))
                    ->choices([
                        '0' => __('No'),
                        '1' => __('Yes'),
                    ])
                    ->selected($attributes['autoplay'] ?? '0')
            );
    });

    Shortcode::register(
        'columns-row',
        __('Columns row'),
        __('Display a row of columns with title, loop name, and link'),
        function (ShortcodeCompiler $shortcode) {
            $fields = ['col_title', 'loop_name', 'link'];
            $tabs = (new ShortcodeField)->getTabsData($fields, $shortcode, 'col');

            return Theme::partial('shortcodes.columns-row', compact('shortcode', 'tabs'));
        }
    );

    Shortcode::setAdminConfig('columns-row', function (array $attributes) {
        return (new ShortcodeField)->tabs([
            'col_title' => [
                'title' => __('Column title'),
                'placeholder' => __('Column title'),
            ],
            'loop_name' => [
                'title' => __('Items (one per line)'),
                'type' => 'textarea',
                'placeholder' => __('Item 1\nItem 2\nItem 3'),
                'helper' => __('Write one item per line.'),
            ],
            'link' => [
                'title' => __('Links (one per line)'),
                'type' => 'textarea',
                'placeholder' => __('https://example.com\nhttps://example.com/page'),
                'helper' => __('Write one link per line, matching the items order.'),
            ],
        ], $attributes, 6, 1, 'col');
    });
    // ----------------------------------------------------------------
    // Register testmainels shortcode
    // ----------------------------------------------------------------
    Shortcode::register(
        'testmainels',
        __('Testmainels'),
        __('Display a fixed portfolio layout similar to static example'),
        function (ShortcodeCompiler $shortcode) {
            // Fetch projects that match previous criteria used by projects-carousel
            $projects = Project::query()
                ->with(['category', 'tags'])
                ->where('status', BaseStatusEnum::PUBLISHED)
                ->where('highlight', true)
                ->orderBy('order')
                ->orderByDesc('id')
                ->limit(8)
                ->get();

            return Theme::partial('shortcodes.testmainels', compact('shortcode', 'projects'));
        }
    );
    // Add admin config for title and description fields
    Shortcode::setAdminConfig('testmainels', function (array $attributes) {
        return ShortcodeForm::createFromArray($attributes)
            ->add(
                'title',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Title'))
                    ->placeholder(__('Enter subtitle for the section'))
            )
            ->add(
                'description',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(__('Description'))
                    ->placeholder(__('Enter description for the section'))
            );
    });

    // ----------------------------------------------------------------
    // Register two-columns-links shortcode
    // ----------------------------------------------------------------
    Shortcode::register(
        'two-columns-links',
        __('Two columns links'),
        __('Display two columns, each with an image, description and a link'),
        function (ShortcodeCompiler $shortcode) {
            return Theme::partial('shortcodes.two-columns-links', compact('shortcode'));
        }
    );

    Shortcode::setAdminConfig('two-columns-links', function (array $attributes) {
        return ShortcodeForm::createFromArray($attributes)
            ->add(
                'left_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(__('Left image'))
                    ->helperText(__('Optional. Image displayed above the left description.'))
            )
            ->add(
                'left_description',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(__('Left description'))
                    ->placeholder(__('Enter description displayed on the left'))
            )
            ->add(
                'left_href',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Left link URL'))
                    ->placeholder(__('https://example.com/left'))
            )
            ->add(
                'right_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(__('Right image'))
                    ->helperText(__('Optional. Image displayed above the right description.'))
            )
            ->add(
                'right_description',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(__('Right description'))
                    ->placeholder(__('Enter description displayed on the right'))
            )
            ->add(
                'right_href',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Right link URL'))
                    ->placeholder(__('https://example.com/right'))
            );
    });

    // ----------------------------------------------------------------
    // Register project-images shortcode
    // ----------------------------------------------------------------
    Shortcode::register(
        'project-images',
        __('Project images'),
        __('Display project images with selectable layout'),
        function (ShortcodeCompiler $shortcode) {
            return Theme::partial(
                'shortcodes.project-images',
                compact('shortcode')
            );
        }
    );

    Shortcode::setAdminConfig('project-images', function (array $attributes) {
        return ShortcodeForm::createFromArray($attributes)
            ->add(
                'layout',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(__('Images layout'))
                    ->choices([
                        'full-image' => __('Full image'),
                        'two-inline' => __('2 inline images'),
                        'two-vertical' => __('Up/down images'),
                        'three-inline' => __('3 inline images'),
                        'slides' => __('Slides (slider)'),
                    ])
                    ->selected($attributes['layout'] ?? 'full-image')
            )
            ->add(
                'images',
                MediaImagesField::class,
                MediaImagesFieldOption::make()
                    ->label(__('Images'))
                    ->helperText(
                        __('Select the required number of images for the selected layout. The slides layout displays all of the selected images.')
                    )
                    ->values(hatch_media_images_value($attributes['images'] ?? []))
                    ->enableCrop()
            );
    });
    // ----------------------------------------------------------------
    // Register project-headline shortcode
    // ----------------------------------------------------------------
    Shortcode::register(
        'project-headline',
        __('Project headline'),
        __('Display project title and description'),
        function (ShortcodeCompiler $shortcode) {
            return Theme::partial(
                'shortcodes.project-headline',
                compact('shortcode')
            );
        }
    );

    Shortcode::setAdminConfig('project-headline', function (array $attributes) {
        return ShortcodeForm::createFromArray($attributes)
            ->add(
                'title',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Title'))
                    ->placeholder(__('Enter project headline'))
                    ->required()
            )
            ->add(
                'description',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(__('Description'))
                    ->placeholder(__('Enter project description'))
            );
    });

    // ----------------------------------------------------------------
    // Register project-video shortcode
    // ----------------------------------------------------------------
    Shortcode::register(
        'project-video',
        __('Project video'),
        __('Display a project video with cover image'),
        function (ShortcodeCompiler $shortcode) {
            return Theme::partial(
                'shortcodes.project-video',
                compact('shortcode')
            );
        }
    );

    Shortcode::setAdminConfig('project-video', function (array $attributes) {
        return ShortcodeForm::createFromArray($attributes)
            ->add(
                'video_url',
                TextField::class,
                TextFieldOption::make()
                    ->label(__('Video URL'))
                    ->placeholder(__('https://www.youtube.com/watch?v=...'))
                    ->required()
            )
            ->add(
                'cover_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(__('Cover image'))
                    ->helperText(__('Cover image displayed before playing the video.'))
            );
    });
});
