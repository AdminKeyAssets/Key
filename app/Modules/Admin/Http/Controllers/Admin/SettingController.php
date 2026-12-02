<?php

namespace App\Modules\Admin\Http\Controllers\Admin;

use App\Modules\Admin\Http\Controllers\BaseController;
use App\Modules\Admin\Models\Setting;
use App\Utilities\ServiceResponse;
use Illuminate\Http\Request;

class SettingController extends BaseController
{
    protected $baseModuleName = 'admin::';

    public function __construct()
    {
        parent::__construct();
        $this->baseData['moduleKey'] = 'setting';
    }

    public function index()
    {
        return view($this->baseModuleName . $this->baseAdminViewName . 'setting.index', $this->baseData);
    }

    public function data()
    {
        return ServiceResponse::jsonNotification('', 200, [
            'settings' => [
                'news_enabled' => Setting::isEnabled('news'),
            ],
        ]);
    }

    public function save(Request $request)
    {
        $validated = $request->validate([
            'news_enabled' => ['required', 'boolean'],
        ]);

        Setting::setValue('news_enabled', $validated['news_enabled'] ? '1' : '0');

        return ServiceResponse::jsonNotification(__('Settings saved successfully'), 200, [
            'settings' => [
                'news_enabled' => Setting::isEnabled('news'),
            ],
        ]);
    }
}
