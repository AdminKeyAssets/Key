<?php


Route::prefix('assets')->name('asset.')->group(function () {
    $controller = 'AssetController';
    $moduleName = 'asset';

    Route::get('/list', $controller . '@index')->name('index')->middleware(['permission:' . getPermissionKey($moduleName, 'index', true)]);
    //Create/Update view.
    Route::get('/create', $controller . '@create')->name('create')->middleware(['permission:' . getPermissionKey($moduleName, 'create', true)]);
    Route::post('/create-data', $controller . '@createData')->name('create_data')->middleware('asset.access:id');
    Route::get('/edit/{id?}', $controller . '@edit')->name('edit')->middleware(['permission:' . getPermissionKey($moduleName, 'update', true)])->middleware('asset.access:id');
    Route::get('/developer_access/{id?}', $controller . '@developerAccess')->name('developer_access')->middleware(['auth:admin', 'permission:' . getPermissionKey($moduleName, 'update', true)])->middleware('asset.access:id');
    Route::post('/developer_access_bulk/{id?}', $controller . '@developerAccessBulk')->name('developer_access_bulk')->middleware(['auth:admin', 'permission:' . getPermissionKey($moduleName, 'update', true)])->middleware('asset.access:id');
    Route::post('/sell/{id?}', $controller . '@sell')->name('sell')->middleware(['permission:' . getPermissionKey($moduleName, 'update', true)])->middleware('asset.access:id');
    Route::post('/delete/sell/{id?}', $controller . '@deleteSell')->name('deleteSell')->middleware(['permission:' . getPermissionKey($moduleName, 'update', true)])->middleware('asset.access:id');
    Route::get('/view/{id?}', $controller . '@view')->name('view')->middleware(['permission:' . getPermissionKey($moduleName, 'view', true)])->middleware('asset.access:id');
    Route::get('/names', $controller . '@getAssetsToClone')->name('assets.to.clone')->middleware(['permission:' . getPermissionKey($moduleName, 'view', true)]);
    Route::post('/clone/{name?}', $controller . '@clone')->name('clone')->middleware(['permission:' . getPermissionKey($moduleName, 'view', true)]);

    //For investor and developer
    Route::get('', $controller . '@myassets')->name('myassets')->middleware(['auth:investor,developer']);
    Route::get('/details/{id?}', $controller . '@investorView')->name('details')->middleware(['auth:investor,developer'])->middleware('asset.access:id');
    //Save
    Route::post('/store', $controller . '@store')->name('store')->middleware(['permission:' . getPermissionKey($moduleName, 'create', true)])->middleware('asset.access:id');
    Route::post('/save-project-details', $controller . '@saveProjectDetails')->name('save-project-details')->middleware(['permission:' . getPermissionKey($moduleName, 'create', true)])->middleware('asset.access:id');
    // Delete
    Route::post('/delete', $controller . '@destroy')->name('delete')->middleware(['permission:' . getPermissionKey($moduleName, 'delete', true)])->middleware('asset.access:id');
    // Archive and Unarchive
    Route::post('/archive/{id}', $controller . '@archive')->name('archive')->middleware(['permission:' . getPermissionKey($moduleName, 'update', true)])->middleware('asset.access:id');
    Route::post('/unarchive/{id}', $controller . '@unarchive')->name('unarchive')->middleware(['permission:' . getPermissionKey($moduleName, 'update', true)])->middleware('asset.access:id');
    Route::get('/filter-options', $controller . '@filterOptions')
        ->name('assets.filters');
    Route::get('/available-managers', $controller . '@getAvailableManagers')
        ->name('available.managers')->middleware(['permission:' . getPermissionKey($moduleName, 'index', true)]);
    Route::get('/investor/filter-options', $controller . '@investorFilterOptions')
        ->name('assets.investor.filters')->middleware(['auth:investor']);
    Route::get('/export', $controller . '@export')
        ->name('export.assets')->middleware(['auth:admin,developer,investor']);

    Route::get('/developer/filter-options', $controller . '@developerFilterOptions')
        ->name('assets.developer.filters')->middleware(['auth:developer']);

    $paymentController = 'PaymentsHistoryController';
    $paymentModuleName = 'payment';

    Route::get('/{asset}/payments', $paymentController . '@index')->name('payments.list')->middleware(['permission:' . getPermissionKey($paymentModuleName, 'index', true)]);
    //Create/Update view.
    Route::get('/{asset}/payments/create', $paymentController . '@create')->name('payments.create')->middleware(['permission:' . getPermissionKey($paymentModuleName, 'create', true)]);
    Route::post('/{asset}/payments/create-data', $paymentController . '@createData')->name('payments.create_data')->middleware(['permission:' . getPermissionKey($paymentModuleName, 'view', true)]);
    Route::get('/{asset}/payments/edit/{id?}', $paymentController . '@edit')->name('payments.edit')->middleware(['permission:' . getPermissionKey($paymentModuleName, 'update', true)]);
    Route::get('/{asset}/payments/view/{id?}', $paymentController . '@view')->name('payments.view')->middleware(['permission:' . getPermissionKey($paymentModuleName, 'view', true)]);
    //Save
    Route::post('/{asset}/payments/store', $paymentController . '@store')->name('payments.store')->middleware(['permission:' . getPermissionKey($paymentModuleName, 'create', true)]);
    // Delete
    Route::post('/{asset}/payments/delete', $paymentController . '@destroy')->name('payments.delete')->middleware(['permission:' . getPermissionKey($paymentModuleName, 'delete', true)]);
    //Export Rentals

    Route::get('/{asset}/payments/export', $paymentController . '@export')
        ->name('export');
    Route::get('/{asset}/payments-history/export', $paymentController . '@exportHistory')
        ->name('export.history');
    Route::get('/{asset}/dept-statement/export', $paymentController . '@deptStatement')
        ->name('export.dept_statement');

    // Agreement Details Export
    $agreementDetailsController = 'AgreementDetailsExportController';
    Route::post('/{asset}/agreement-details/export', $agreementDetailsController . '@exportAgreementDetails')
        ->name('agreement.details.export');


    $commentController = 'CommentController';
    $commentModuleName = 'comment';

    Route::get('/{asset}/comments', $commentController . '@index')->name('comments.list');
    Route::get('/comments/unread', $commentController . '@unread')->name('comments.list.unread');
    Route::get('/comments/{id}', $commentController . '@read')->name('comments.view');
    //Save
    Route::post('/{asset}/comments', $commentController . '@store')->name('comments.store')->middleware(['permission:' . getPermissionKey($commentModuleName, 'create', true)]);
    Route::post('/{asset}/investor/comments', $commentController . '@investorStore')->name('comments.investor.store')->middleware(['auth:investor']);
    Route::post('/{asset}/developer/comments', $commentController . '@developerStore')->name('comments.developer.store')->middleware(['auth:developer']);
    // Delete
    Route::post('/{asset}/comments/delete/{id?}', $commentController . '@destroy')->name('comments.delete')->middleware(['permission:' . getPermissionKey($commentModuleName, 'delete', true)]);


    $leaseController = 'RentalPaymentsHistoryController';
    $leaseModuleName = 'rental';

    Route::get('/{asset}/rental', $leaseController . '@index')->name('rental.index')->middleware(['permission:' . getPermissionKey($leaseModuleName, 'index', true)]);
    //Create/Update view.
    Route::get('/{asset}/rental/create', $leaseController . '@create')->name('rental.create')->middleware(['permission:' . getPermissionKey($leaseModuleName, 'create', true)]);
    Route::post('/{asset}/rental/create-data', $leaseController . '@createData')->name('rental.create_data')->middleware(['permission:' . getPermissionKey($leaseModuleName, 'view', true)]);
    Route::get('/{asset}/rental/edit/{id?}', $leaseController . '@edit')->name('rental.edit')->middleware(['permission:' . getPermissionKey($leaseModuleName, 'update', true)]);
    Route::get('/{asset}/rental/view/{id?}', $leaseController . '@view')->name('rental.view')->middleware(['permission:' . getPermissionKey($leaseModuleName, 'view', true)]);
    //Save
    Route::post('/{asset}/rental/store', $leaseController . '@store')->name('rental.store')->middleware(['permission:' . getPermissionKey($leaseModuleName, 'create', true)]);
    // Delete
    Route::post('/{asset}/rental/delete', $leaseController . '@destroy')->name('rental.delete')->middleware(['permission:' . getPermissionKey($leaseModuleName, 'delete', true)]);
    //Complete
    Route::post('/{asset}/rental/complete', $leaseController . '@complete')->name('rental.complete')->middleware(['permission:' . getPermissionKey($leaseModuleName, 'update', true)]);
    //Export Rentals
    // Developers never see tenant or rent data; investors export these from their asset page
    Route::get('/{asset}/rental/export', $leaseController . '@export')
        ->name('export')->middleware(['auth:admin,investor']);
    Route::get('/{asset}/rental-payments-history/export', $leaseController . '@exportHistory')
        ->name('export.history')->middleware(['auth:admin,investor']);


    $renovationPaymentsController = 'RenovationPaymentsHistoryController';
    $renovationPaymentsModuleName = 'renovation';

    Route::get('/{asset}/renovation', $renovationPaymentsController . '@index')->name('renovation.index')->middleware(['permission:' . getPermissionKey($renovationPaymentsModuleName, 'index', true)]);
    //Create/Update view.
    Route::get('/{asset}/renovation/create', $renovationPaymentsController . '@create')->name('renovation.create')->middleware(['permission:' . getPermissionKey($renovationPaymentsModuleName, 'create', true)]);
    Route::post('/{asset}/renovation/create-data', $renovationPaymentsController . '@createData')->name('renovation.create_data')->middleware(['permission:' . getPermissionKey($renovationPaymentsModuleName, 'view', true)]);
    Route::get('/{asset}/renovation/edit/{id?}', $renovationPaymentsController . '@edit')->name('renovation.edit')->middleware(['permission:' . getPermissionKey($renovationPaymentsModuleName, 'update', true)]);
    Route::get('/{asset}/renovation/view/{id?}', $renovationPaymentsController . '@view')->name('renovation.view')->middleware(['permission:' . getPermissionKey($renovationPaymentsModuleName, 'view', true)]);
    //Save
    Route::post('/{asset}/renovation/store', $renovationPaymentsController . '@store')->name('renovation.store')->middleware(['permission:' . getPermissionKey($renovationPaymentsModuleName, 'create', true)]);
    // Delete
    Route::post('/{asset}/renovation/delete', $renovationPaymentsController . '@destroy')->name('renovation.delete')->middleware(['permission:' . getPermissionKey($renovationPaymentsModuleName, 'delete', true)]);
    //Export renovations
    Route::get('/{asset}/renovation/export', $renovationPaymentsController . '@export')
        ->name('export')->middleware(['auth:admin,investor']);
    Route::get('/{asset}/renovation-payments-history/export', $renovationPaymentsController . '@exportHistory')
        ->name('export.history')->middleware(['auth:admin,investor']);


    $revenueController = 'RevenueController';
    $revenueModuleName = 'revenue';

    Route::get('/revenue', $revenueController . '@investorRevenues')->name('revenue.investor')->middleware(['auth:investor']);
    Route::get('/revenues', $revenueController . '@index')->name('revenue.index')->middleware(['permission:' . getPermissionKey($moduleName, 'index', true)]);
    Route::get('/revenues/export', $revenueController . '@export')
        ->name('revenue_export');
    Route::get('/revenues/view/{id?}', $revenueController . '@view')->name('revenue.view')->middleware('asset.access:id');
    Route::get('/revenues/details/{id?}', $revenueController . '@investorView')->name('revenue.details')->middleware(['auth:investor'])->middleware('asset.access:id');
    Route::post('/revenues/create-data', $revenueController . '@createData')->name('revenue_create_form_data')->middleware('asset.access:id');
    Route::get('/revenues/filter-options', $revenueController . '@filterOptions')
        ->name('revenues.filters');
    Route::get('/revenues/admin/filter-options', $revenueController . '@adminFilterOptions')
        ->name('revenues.admin.filters')->middleware(['permission:' . getPermissionKey($moduleName, 'index', true)]);
    Route::get('/revenues/investor/filter-options', $revenueController . '@investorFilterOptions')
        ->name('revenues.investor.filters')->middleware(['auth:investor']);
    Route::post('/revenues/rental/delete/{id?}', $revenueController . '@deleteRental')->middleware(['auth:admin', 'permission:' . getPermissionKey('rental', 'delete', true)]);

    Route::get('/revenues/{id?}/rentals/export', $revenueController . '@exportRentals')
        ->name('revenue_export_rentals')->middleware(['auth:admin,investor'])->middleware('asset.access:id');
    Route::get('/revenues/{id?}/investments/export', $revenueController . '@exportInvestments')
        ->name('revenue_export_investments')->middleware(['auth:admin,investor'])->middleware('asset.access:id');
    Route::get('/revenues/{id?}/asset-value-history/export', $revenueController . '@exportAssetValueHistory')
        ->name('revenue_export_asset_value_history')->middleware('asset.access:id');
    Route::get('/revenues/investor/filter-options', $revenueController . '@investorFilterOptions')
        ->name('revenues.investor.filters')->middleware(['auth:investor']);
    $notificationController = 'NotificationController';
    $notificationModuleName = 'notification';

    Route::get('/notifications/pending-payment', $notificationController . '@payment')->name('notification.list.payment');
    Route::get('/notifications/pending-rentals', $notificationController . '@rental')->name('notification.list.rental');


    $currentValueController = 'CurrentValueController';
    $currentValueModuleName = 'currentValue';

    Route::post('/current-value/update/{currentValue}', $currentValueController . '@update')->name('update.current_value')->middleware(['auth:admin', 'permission:' . getPermissionKey('asset', 'update', true)]);
    Route::delete('/current-value/delete/{currentValue}', $currentValueController . '@destroy')->name('delete.current_value')->middleware(['auth:admin', 'permission:' . getPermissionKey('asset', 'update', true)]);


    $investmentController = 'InvestmentController';
    $investmentModuleName = 'investment';

    Route::get('/{asset}/investment', $investmentController . '@index')->name('investment.index')->middleware(['permission:' . getPermissionKey($investmentModuleName, 'index', true)]);
    //Create/Update view.
    Route::get('/{asset}/investment/create', $investmentController . '@create')->name('investment.create')->middleware(['permission:' . getPermissionKey($investmentModuleName, 'create', true)]);
    Route::post('/{asset}/investment/create-data', $investmentController . '@createData')->name('investment.create_data')->middleware(['permission:' . getPermissionKey($investmentModuleName, 'view', true)]);
    Route::get('/{asset}/investment/edit/{id?}', $investmentController . '@edit')->name('investment.edit')->middleware(['permission:' . getPermissionKey($investmentModuleName, 'update', true)]);
    Route::get('/{asset}/investment/view/{id?}', $investmentController . '@view')->name('investment.view')->middleware(['permission:' . getPermissionKey($investmentModuleName, 'view', true)]);
    //Save
    Route::post('/{asset}/investment/store', $investmentController . '@store')->name('investment.store')->middleware(['permission:' . getPermissionKey($investmentModuleName, 'create', true)]);
    // Delete
    Route::post('/{asset}/investment/delete', $investmentController . '@destroy')->name('investment.delete')->middleware(['permission:' . getPermissionKey($investmentModuleName, 'delete', true)]);

});

