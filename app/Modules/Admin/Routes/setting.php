<?php

Route::group(['prefix' => 'admin', 'middleware' => ['auth:admin']], function () {
    Route::name('admin.setting.')->prefix('settings')->group(function () {
        $controller = 'Admin\SettingController';
        $moduleName = 'setting';

        Route::get('', $controller . '@index')
            ->name('index')
            ->middleware(['permission:' . getPermissionKey($moduleName, 'index', true)]);

        Route::get('data', $controller . '@data')
            ->name('data')
            ->middleware(['permission:' . getPermissionKey($moduleName, 'index', true)]);

        Route::post('save', $controller . '@save')
            ->name('save')
            ->middleware(['permission:' . getPermissionKey($moduleName, 'update', true)]);
    });
});
