<?php

namespace Tests\Feature;

use App\Modules\Admin\Models\User\Admin;
use App\Modules\Admin\Models\User\Investor;
use App\Modules\Asset\Models\Asset;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssetFormSaveTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function administrator(): Admin
    {
        return Admin::whereHas('roles', fn ($q) => $q->where('name', 'administrator'))->first()
            ?? $this->markTestSkipped('Test database needs an administrator.');
    }

    private function asset(array $attributes = []): Asset
    {
        $asset = Asset::firstOrFail()->replicate();
        $asset->forceFill($attributes + ['project_name' => 'Form save '.uniqid(), 'developer_access' => 0])->save();

        return $asset;
    }

    // Shaped like AssetForm.vue buildFormData(): empty values are '' and files are either uploads or stored URLs
    private function payload(Asset $asset, array $overrides = []): array
    {
        return $overrides + [
            'id' => $asset->id,
            'project_name' => $asset->project_name,
            'address' => 'Somewhere 1',
            'cadastral_number' => '1.1',
            'investor_ids' => (string) Investor::value('id'),
            'city' => 'Tbilisi',
            'currency' => 'USD',
            'area' => '50',
            'total_price' => '100000',
            'price' => '2000',
            'type' => 'Flat',
            'asset_status' => 'Vacant',
            'agreement_date' => '2024/01/01',
            'agreement_status' => 'Complete',
            'ownership_status' => 'Ownership',
            'current_value' => '100000',
            'current_value_currency' => 'USD',
            'block' => '',
            'project_description' => '',
            'developer_access' => '0',
            'floor_plan' => '',
            'flat_plan' => '',
            'payments' => '[]',
            'rentals' => '[]',
            'renovation_payments' => '[]',
        ];
    }

    private function save(array $payload)
    {
        return $this->actingAs($this->administrator(), 'admin')->post('/assets/store', $payload, ['Accept' => 'application/json']);
    }

    public function test_an_existing_file_url_is_kept(): void
    {
        $asset = $this->asset(['floor_plan' => '/storage/uploads/1700000000_plan.pdf']);

        $this->save($this->payload($asset, ['floor_plan' => '/storage/uploads/1700000000_plan.pdf']))->assertOk();

        $this->assertSame('/storage/uploads/1700000000_plan.pdf', $asset->fresh()->floor_plan);
    }

    public function test_an_empty_file_field_removes_the_file(): void
    {
        $asset = $this->asset(['floor_plan' => '/storage/uploads/1700000000_plan.pdf']);

        $this->save($this->payload($asset))->assertOk();

        $this->assertNull($asset->fresh()->floor_plan);
    }

    public function test_a_new_upload_replaces_the_file(): void
    {
        $asset = $this->asset(['floor_plan' => '/storage/uploads/1700000000_plan.pdf']);
        $pdf = tempnam(sys_get_temp_dir(), 'plan');
        file_put_contents($pdf, "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");

        $this->save($this->payload($asset, ['floor_plan' => new UploadedFile($pdf, 'new plan.pdf', null, null, true)]))->assertOk();

        $floorPlan = $asset->fresh()->floor_plan;
        $this->assertStringEndsWith('_new plan.pdf', $floorPlan);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $floorPlan));
    }

    public function test_empty_optional_fields_are_stored_as_null(): void
    {
        $asset = $this->asset(['block' => 'A', 'project_description' => 'Old']);

        $this->save($this->payload($asset))->assertOk();

        $asset->refresh();
        $this->assertNull($asset->block);
        $this->assertNull($asset->project_description);
    }
}
