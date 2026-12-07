<?php

use Botble\Base\Facades\AdminHelper;
use Illuminate\Support\Facades\Route;

AdminHelper::registerRoutes(function (): void {
    Route::group(['prefix' => 'short-codes', 'namespace' => 'Botble\Shortcode\Http\Controllers'], function (): void {
        Route::post('ajax-preview-codes', [
            'as' => 'short-codes.ajax-preview-codes',
            'uses' => 'ShortcodeController@ajaxPreviewCodes',
            'permission' => false,
        ]);

        Route::post('ajax-get-admin-config/{key}', [
            'as' => 'short-codes.ajax-get-admin-config',
            'uses' => 'ShortcodeController@ajaxGetAdminConfig',
            'permission' => false,
        ]);
    });
});
