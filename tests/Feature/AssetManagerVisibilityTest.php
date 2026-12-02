<?php

namespace Tests\Feature;

use App\Modules\Admin\Models\User\Admin;
use App\Modules\Admin\Models\User\Investor;
use App\Modules\Asset\Models\Asset;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AssetManagerVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_asset_manager_sees_assets_and_investors_they_manage_but_did_not_create(): void
    {
        $administrator = Admin::whereHas('roles', fn ($q) => $q->where('name', 'administrator'))->first();
        $manager = Admin::whereHas('roles', fn ($q) => $q->where('name', 'Asset Manager'))->first();
        $investor = $manager ? Investor::where('admin_id', '!=', $manager->id)->first() : null;

        if (! $administrator || ! $manager || ! $investor) {
            $this->markTestSkipped('Test database needs an administrator, an Asset Manager and an investor managed by someone else.');
        }

        $asset = Asset::firstOrFail()->replicate();
        $asset->project_name = 'Visibility test '.uniqid();
        $asset->admin_id = $administrator->id;
        $asset->manager_id = $manager->id;
        $asset->is_archived = false;
        $asset->save();
        $asset->investors()->sync([$investor->id]);

        $this->assertTrue(Asset::visibleTo($manager->id)->whereKey($asset->id)->exists());
        $this->assertTrue(Investor::visibleTo($manager->id)->whereKey($investor->id)->exists());
        $this->assertFalse(Asset::visibleTo($administrator->id + 100000)->whereKey($asset->id)->exists());

        $this->actingAs($manager, 'admin')->get('/assets/list')
            ->assertOk()
            ->assertSee($asset->project_name);
    }
}
