<?php

namespace Botble\Projects\Forms;

use Botble\Base\Forms\FieldOptions\ContentFieldOption;
use Botble\Base\Forms\FieldOptions\HtmlFieldOption;
use Botble\Base\Forms\FieldOptions\MediaImageFieldOption;
use Botble\Base\Forms\FieldOptions\NameFieldOption;
use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\StatusFieldOption;
use Botble\Base\Forms\FieldOptions\TagFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\EditorField;
use Botble\Base\Forms\Fields\HtmlField;
use Botble\Base\Forms\Fields\MediaImageField;
use Botble\Base\Forms\Fields\OnOffCheckboxField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TagField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\Projects\Http\Requests\ProjectRequest;
use Botble\Projects\Models\Project;
use Botble\Projects\Models\ProjectCategory;
use Botble\Projects\Models\ProjectTag;

class ProjectForm extends FormAbstract
{
    public function setup(): void
    {
        $categoryChoices = ProjectCategory::query()->pluck('name', 'id')->all();
        $tagChoices = ProjectTag::query()->orderBy('name')->pluck('name', 'name')->all();

        $tagValue = null;
        $model = $this->getModel();
        $highlight = (bool) data_get($model, 'highlight', false);

        if ($model instanceof Project && $model->exists) {
            $tagValue = $model->tags()->pluck('name')->implode(',');
        }

        $this
            ->model(Project::class)
            ->setValidatorClass(ProjectRequest::class)
            ->add(
                'title',
                TextField::class,
                NameFieldOption::make()
                    ->label(trans('plugins/projects::projects.form.title'))
                    ->required()
            )
            ->add(
                'year',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/projects::projects.form.year'))
                    ->maxLength(10)
            )
            ->add(
                'tagline',
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/projects::projects.form.tagline'))
                    ->rows(4)
            )
            ->add(
                'content',
                EditorField::class,
                ContentFieldOption::make()
                    ->label(trans('plugins/projects::projects.form.content'))
                    ->allowedShortcodes()
            )
            ->add(
                'preview_action',
                HtmlField::class,
                HtmlFieldOption::make()->content(
                    $model instanceof Project && $model->exists
                        ? '<div class="mb-3"><button type="button" class="btn btn-outline-primary" data-project-preview data-preview-url="'.e(route('projects.preview', $model->getKey())).'">'.
                            e(trans('plugins/projects::projects.preview_in_new_tab')).
                            '</button></div>'
                        : ''
                )
            )
            ->add(
                'highlight',
                OnOffCheckboxField::class,
                OnOffFieldOption::make()
                    ->label(trans('plugins/projects::projects.form.highlight'))
                    ->defaultValue($highlight)
            )
            ->add(
                'status',
                SelectField::class,
                StatusFieldOption::make()
            )
            ->add(
                'category_id',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/projects::projects.form.category'))
                    ->choices($categoryChoices)
                    ->emptyValue(trans('core/base::forms.select_placeholder'))
            )
            ->add(
                'tag_names_theme_styles',
                HtmlField::class,
                HtmlFieldOption::make()->content('<style>
                    .tagify__dropdown.users-list {
                        background: var(--bb-body-bg);
                        border: var(--bb-border-width) solid var(--bb-border-color);
                        box-shadow: var(--bb-box-shadow);
                    }

                    .tagify__dropdown.users-list .tagify__dropdown__item {
                        color: var(--bb-body-color);
                    }

                    .tagify__dropdown.users-list .tagify__dropdown__item strong {
                        color: inherit;
                    }

                    .tagify__dropdown.users-list .tagify__dropdown__item:hover,
                    .tagify__dropdown.users-list .tagify__dropdown__item--active {
                        background: rgba(var(--bb-primary-rgb), 0.18);
                        color: var(--bb-body-color);
                    }
                </style>')
            )
            ->add(
                'tag_names',
                TagField::class,
                TagFieldOption::make()
                    ->label(trans('plugins/projects::projects.form.tags'))
                    ->placeholder(trans('plugins/projects::projects.form.tags'))
                    ->choices($tagChoices)
                    ->value($tagValue)
            )
            ->add(
                'image',
                MediaImageField::class,
                MediaImageFieldOption::make()->label(trans('plugins/projects::projects.form.image'))
            )
            ->add(
                'cover',
                MediaImageField::class,
                MediaImageFieldOption::make()->label(trans('plugins/projects::projects.form.cover'))
            )
            ->setBreakFieldPoint('status');
    }
}
