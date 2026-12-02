<?php

namespace Tests\Feature;

use App\Modules\Admin\Models\User\Admin;
use App\Modules\Admin\Models\User\Investor;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\PaymentsHistory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use DatabaseTransactions;

    #[DataProvider('protectedRouteProvider')]
    public function test_guests_cannot_reach_protected_routes(string $method, string $url): void
    {
        $assetId = Asset::value('id') ?? 1;
        $response = $this->json($method, str_replace('{asset}', (string) $assetId, $url), ['id' => $assetId]);

        $this->assertContains($response->getStatusCode(), [401, 403], "$method $url answered {$response->getStatusCode()} to a guest");
    }

    public static function protectedRouteProvider(): array
    {
        return [
            ['POST', '/assets/create-data'],
            ['GET', '/assets/{asset}/comments'],
            ['GET', '/assets/{asset}/payments/export'],
            ['GET', '/assets/{asset}/dept-statement/export'],
            ['GET', '/assets/revenues/view/{asset}'],
            ['POST', '/assets/revenues/rental/delete/1'],
            ['POST', '/assets/current-value/update/1'],
            ['DELETE', '/assets/current-value/delete/1'],
            ['GET', '/assets/notifications/pending-payment'],
            ['GET', '/lead/1/comments'],
            ['POST', '/lead/1/comments'],
            ['POST', '/lead/create-data'],
            ['POST', '/sale/create-data'],
            ['GET', '/templates/filter'],
        ];
    }

    public function test_public_lead_form_stays_open(): void
    {
        $this->getJson('/lead/prefixes')->assertOk();
        $this->assertNotContains($this->postJson('/lead/add', [])->getStatusCode(), [401, 403]);
    }

    public function test_investor_can_only_open_their_own_assets(): void
    {
        $investorId = DB::table('asset_investor')->min('investor_id');
        $investor = $investorId ? Investor::find($investorId) : null;
        $otherAsset = $investor
            ? Asset::whereDoesntHave('investors', fn ($q) => $q->whereKey($investor->id))->first()
            : null;

        if (! $investor || ! $otherAsset) {
            $this->markTestSkipped('Test database needs an investor with assets and an asset they do not own.');
        }

        $ownAssetId = $investor->assets()->value('assets.id');

        $this->actingAs($investor, 'investor')->postJson('/assets/create-data', ['id' => $ownAssetId])->assertOk();
        $this->actingAs($investor, 'investor')->postJson('/assets/create-data', ['id' => $otherAsset->id])->assertNotFound();
        $this->actingAs($investor, 'investor')->get('/assets/details/'.$otherAsset->id)->assertNotFound();
        $this->actingAs($investor, 'investor')->getJson('/assets/'.$otherAsset->id.'/comments')->assertNotFound();
    }

    public function test_manager_can_only_open_assets_they_own_or_manage(): void
    {
        $manager = Admin::whereHas('roles', fn ($q) => $q->where('name', 'Asset Manager'))->first();
        $foreign = $manager
            ? Asset::where('admin_id', '!=', $manager->id)->where(fn ($q) => $q->whereNull('manager_id')->orWhere('manager_id', '!=', $manager->id))->first()
            : null;

        if (! $manager || ! $foreign) {
            $this->markTestSkipped('Test database needs an Asset Manager and an asset outside their portfolio.');
        }

        $this->actingAs($manager, 'admin')->postJson('/assets/create-data', ['id' => $foreign->id])->assertNotFound();

        $foreign->manager_id = $manager->id;
        $foreign->save();
        $this->actingAs($manager, 'admin')->postJson('/assets/create-data', ['id' => $foreign->id])->assertOk();
    }

    public function test_payment_cannot_be_deleted_through_another_assets_url(): void
    {
        $admin = Admin::whereHas('roles', fn ($q) => $q->where('name', 'administrator'))->first();
        $payment = PaymentsHistory::first();
        $otherAssetId = $payment ? Asset::whereKeyNot($payment->asset_id)->value('id') : null;

        if (! $admin || ! $payment || ! $otherAssetId) {
            $this->markTestSkipped('Test database needs an administrator, a payment and a second asset.');
        }

        $this->actingAs($admin, 'admin')->postJson("/assets/{$otherAssetId}/payments/delete", ['id' => $payment->id]);

        $this->assertNotNull(PaymentsHistory::find($payment->id), 'A payment was deleted through a different asset\'s URL.');
    }
}
