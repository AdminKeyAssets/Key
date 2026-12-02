<?php

namespace Tests\Feature;

use App\Modules\Admin\Models\User\Admin;
use App\Modules\Admin\Models\User\Developer;
use App\Modules\Admin\Models\User\Investor;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\Comment;
use App\Modules\Asset\Models\CurrentValue;
use App\Modules\Asset\Models\DeveloperAsset;
use App\Modules\Asset\Models\Payment;
use App\Modules\Asset\Models\RenovationPayment;
use App\Modules\Asset\Models\RenovationPaymentsHistory;
use App\Modules\Asset\Models\Tenant;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AssetIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    private function administrator(): Admin
    {
        return Admin::whereHas('roles', fn ($q) => $q->where('name', 'administrator'))->first()
            ?? $this->markTestSkipped('Test database needs an administrator.');
    }

    private function asset(array $attributes = []): Asset
    {
        $asset = Asset::firstOrFail()->replicate();
        $asset->forceFill($attributes + ['project_name' => 'Integrity '.uniqid(), 'developer_access' => 0])->save();

        return $asset;
    }

    private function installmentAsset(float $total): Asset
    {
        $asset = $this->asset(['agreement_status' => 'Installments']);
        Payment::create(['number' => 1, 'payment_date' => now()->addMonth()->format('Y/m/d'), 'amount' => $total, 'left_amount' => $total, 'asset_id' => $asset->id]);

        return $asset;
    }

    public function test_developer_notifications_only_list_accessible_assets(): void
    {
        $developer = Developer::first() ?? $this->markTestSkipped('Test database needs a developer.');

        $own = $this->asset(['developer_access' => 1]);
        DeveloperAsset::create(['developer_id' => $developer->id, 'asset_name' => $own->project_name]);
        $foreign = $this->asset();

        foreach ([$own, $foreign] as $asset) {
            Payment::create(['number' => 1, 'payment_date' => '2000/01/01', 'amount' => 10, 'left_amount' => 10, 'status' => 0, 'asset_id' => $asset->id]);
        }

        $names = collect($this->actingAs($developer, 'developer')->getJson('/assets/notifications/pending-payment')->assertOk()->json('data'))
            ->pluck('project_name');

        $this->assertContains($own->project_name, $names);
        $this->assertNotContains($foreign->project_name, $names);
    }

    public function test_reading_comments_only_marks_that_asset(): void
    {
        $admin = $this->administrator();
        [$first, $second] = [$this->asset(), $this->asset()];
        $comment = Comment::create(['comment' => 'a', 'asset_id' => $first->id, 'read' => 0, 'status' => 1]);
        $other = Comment::create(['comment' => 'b', 'asset_id' => $second->id, 'read' => 0, 'status' => 1]);

        $this->actingAs($admin, 'admin')->get('/assets/comments/'.$comment->id)->assertRedirect();

        $this->assertEquals(1, $comment->fresh()->read);
        $this->assertEquals(0, $other->fresh()->read);
    }

    public function test_overpayment_is_rejected_without_completing_the_installment(): void
    {
        $asset = $this->installmentAsset(100);

        $this->actingAs($this->administrator(), 'admin')
            ->postJson("/assets/{$asset->id}/payments/store", ['date' => now()->format('Y/m/d'), 'amount' => 150, 'currency' => 'USD'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');

        $this->assertSame('Installments', $asset->fresh()->agreement_status);
        $this->assertSame(0, $asset->paymentsHistories()->count());
    }

    public function test_negative_payment_amount_is_rejected(): void
    {
        $asset = $this->installmentAsset(100);

        $this->actingAs($this->administrator(), 'admin')
            ->postJson("/assets/{$asset->id}/payments/store", ['date' => now()->format('Y/m/d'), 'amount' => -50, 'currency' => 'USD'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');

        $this->assertSame(0, $asset->paymentsHistories()->count());
    }

    public function test_deleting_the_last_renovation_payment_reopens_renovation_not_the_agreement(): void
    {
        $asset = $this->asset(['agreement_status' => 'Complete', 'renovation_status' => 'Completed', 'current_value' => 1100]);
        CurrentValue::create(['asset_id' => $asset->id, 'value' => 1100, 'date' => now()->format('Y/m/d')]);
        RenovationPayment::create(['payment_date' => now()->format('Y/m/d'), 'status' => 1, 'amount' => 100, 'left_amount' => 0, 'asset_id' => $asset->id]);
        $history = RenovationPaymentsHistory::create(['asset_id' => $asset->id, 'date' => now()->format('Y/m/d'), 'amount' => 100, 'currency' => 'USD']);

        $this->actingAs($this->administrator(), 'admin')
            ->postJson("/assets/{$asset->id}/renovation/delete", ['id' => $history->id])
            ->assertOk();

        $asset->refresh();
        $this->assertSame('Complete', $asset->agreement_status);
        $this->assertSame('In Progress', $asset->renovation_status);
        $this->assertEquals(1000, $asset->current_value);
    }

    public function test_saving_an_asset_cannot_take_over_another_assets_tenant(): void
    {
        $asset = $this->asset();
        $foreignTenant = Tenant::where('asset_id', '!=', $asset->id)->first() ?? $this->markTestSkipped('Test database needs a tenant.');
        $originalName = $foreignTenant->name;

        $this->actingAs($this->administrator(), 'admin')->postJson('/assets/store', [
            'id' => $asset->id,
            'project_name' => $asset->project_name,
            'address' => 'Somewhere 1',
            'cadastral_number' => '1.1',
            'investor_ids' => (string) Investor::value('id'),
            'city' => 'Tbilisi',
            'currency' => 'USD',
            'area' => 50,
            'total_price' => 100000,
            'price' => 2000,
            'type' => 'Flat',
            'asset_status' => 'Rented',
            'agreement_date' => '2024/01/01',
            'agreement_status' => 'Complete',
            'ownership_status' => 'Ownership',
            'current_value' => 100000,
            'tenant' => [
                'id' => $foreignTenant->id,
                'name' => 'Hijacked', 'surname' => 'Tenant', 'email' => null, 'id_number' => '1', 'citizenship' => 'GE',
                'prefix' => '+995', 'phone' => '555000000', 'agreement_date' => '2024/01/01', 'agreement_term' => 12,
                'monthly_rent' => 500, 'currency' => 'USD', 'representative' => null,
            ],
        ])->assertNotFound();

        $this->assertSame($originalName, $foreignTenant->fresh()->name);
        $this->assertSame($foreignTenant->asset_id, $foreignTenant->fresh()->asset_id);
    }
}
