<?php

namespace Tests\Feature;

use App\Modules\Admin\Models\Setting;
use App\Modules\Admin\Models\User\Admin;
use App\Modules\Admin\Models\User\Investor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use DatabaseTransactions;

    private Admin $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        $administrator = Admin::whereHas('roles', fn ($q) => $q->where('name', 'administrator'))->first();

        if (! $administrator) {
            $this->markTestSkipped('No administrator account in the test database.');
        }

        $this->administrator = $administrator;
        Setting::query()->delete();
    }

    public function test_news_is_off_by_default(): void
    {
        $this->assertFalse(Setting::isEnabled('news'));

        $this->actingAs($this->administrator, 'admin')->get('/admin/news')->assertNotFound();
        $this->actingAs($this->administrator, 'admin')->get('/admin/users')
            ->assertDontSee(route('admin.news.index'), false);
    }

    public function test_investor_news_is_hidden_while_off(): void
    {
        $investor = Investor::find(DB::table('asset_investor')->min('investor_id'));

        if (! $investor) {
            $this->markTestSkipped('No investor linked to an asset in the test database.');
        }

        $this->actingAs($investor, 'investor')->get('/investor/news')->assertNotFound();
        $this->actingAs($investor, 'investor')->get('/investor/news/unread-count')->assertNotFound();
    }

    public function test_settings_page_renders(): void
    {
        $this->actingAs($this->administrator, 'admin')->get('/admin/settings')->assertOk();
        $this->actingAs($this->administrator, 'admin')->getJson('/admin/settings/data')
            ->assertOk()
            ->assertJsonPath('data.settings.news_enabled', false);
    }

    public function test_turning_news_on_and_off(): void
    {
        $this->actingAs($this->administrator, 'admin')
            ->postJson('/admin/settings/save', ['news_enabled' => 1])
            ->assertOk()
            ->assertJsonPath('data.settings.news_enabled', true);

        $this->actingAs($this->administrator, 'admin')->get('/admin/news')->assertOk();
        $this->actingAs($this->administrator, 'admin')->get('/admin/users')
            ->assertSee(route('admin.news.index'), false);

        $this->actingAs($this->administrator, 'admin')
            ->postJson('/admin/settings/save', ['news_enabled' => 0])
            ->assertOk();

        $this->actingAs($this->administrator, 'admin')->get('/admin/news')->assertNotFound();
    }

    public function test_save_rejects_non_boolean_values(): void
    {
        $this->actingAs($this->administrator, 'admin')
            ->postJson('/admin/settings/save', ['news_enabled' => 'maybe'])
            ->assertUnprocessable();
    }
}
