<?php


Route::prefix('lead')->name('lead.')->group(function () {
    $controller = 'LeadController';
    $moduleName = 'lead';

    Route::get('/list', $controller . '@index')->name('index')->middleware(['permission:' . getPermissionKey($moduleName, 'index', true)]);
    //Create/Update view.
    Route::get('/create', $controller . '@create')->name('create')->middleware(['permission:' . getPermissionKey($moduleName, 'create', true)]);
    Route::post('/create-data', $controller . '@createData')->name('create_data')->middleware(['permission:' . implode('|', [getPermissionKey($moduleName, 'view', true), getPermissionKey($moduleName, 'create', true), getPermissionKey($moduleName, 'update', true)])]);
    Route::get('/edit/{id?}', $controller . '@edit')->name('edit')->middleware(['permission:' . getPermissionKey($moduleName, 'update', true)]);
    Route::get('/view/{id?}', $controller . '@view')->name('view')->middleware(['permission:' . getPermissionKey($moduleName, 'view', true)]);
//
//    //Save
    Route::post('/store', $controller . '@store')->name('store')->middleware(['permission:' . getPermissionKey($moduleName, 'create', true)]);
    Route::post('/status-update/{id?}', $controller . '@storeStatus')->name('store.status')->middleware(['permission:' . getPermissionKey($moduleName, 'create', true)]);
    Route::post('/add', $controller . '@storeWeb')->name('store.web')->withoutMiddleware('auth:admin')->middleware('throttle:10,1');
    Route::get('/prefixes', $controller . '@prefixes')->name('prefixes')->withoutMiddleware('auth:admin');
//    // Delete
    Route::post('/delete', $controller . '@destroy')->name('delete')->middleware(['permission:' . getPermissionKey($moduleName, 'delete', true)]);

    Route::get('filter-options', $controller . '@filterOptions')
        ->name('filters');

    Route::post('update-manager', $controller . '@updateManager')->name('update.manager')->middleware(['permission:' . getPermissionKey($moduleName, 'update', true)]);
    Route::post('import', $controller . '@import')->name('import.leads')->middleware(['permission:' . getPermissionKey($moduleName, 'update', true)]);
    Route::post('import-status', $controller . '@importStatus')->name('import.leads.status')->middleware(['permission:' . getPermissionKey($moduleName, 'update', true)]);
    Route::post('import-manager', $controller . '@importManager')->name('import.leads.manager')->middleware(['permission:' . getPermissionKey($moduleName, 'update', true)]);

    /**
     * Export leads.
     */
    Route::get('export', $controller . '@export')
        ->name('export')
        ->middleware(['permission:' . getPermissionKey($moduleName, 'export', false)]);

    Route::get('export-import-sample', $controller . '@exportImportSample')
        ->name('export_import_sample')
        ->middleware(['permission:' . getPermissionKey($moduleName, 'export', false)]);

    Route::get('export-import-status-sample', $controller . '@exportImportStatusSample')
        ->name('export_import_status_sample')
        ->middleware(['permission:' . getPermissionKey($moduleName, 'export', false)]);

    Route::get('export-import-manager-sample', $controller . '@exportImportManagerSample')
        ->name('export_import_manager_sample')
        ->middleware(['permission:' . getPermissionKey($moduleName, 'export', false)]);


    $commentController = 'LeadCommentController';
    $commentModuleName = 'lead_comment';

    Route::get('/{lead}/comments', $commentController . '@index')->name('comments.list')->middleware(['permission:' . getPermissionKey('lead', 'view', true)]);
    //Save
    Route::post('/{lead}/comments', $commentController . '@store')->name('comments.store')->middleware(['permission:' . getPermissionKey('lead', 'update', true)]);
    // Delete
    Route::post('/{lead}/comments/delete/{id?}', $commentController . '@destroy')->name('lead.comments.delete')->middleware(['permission:' . getPermissionKey('lead', 'update', true)]);

});

