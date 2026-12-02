<?php

namespace Tests\Feature;

use App\Modules\Admin\Models\User\Admin;
use App\Modules\Admin\Models\User\Investor;
use App\Modules\Asset\Models\Asset;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InvestorManagerAssignmentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_changing_manager_on_the_edit_form_updates_investor_and_assets(): void
    {
        $admin = Admin::whereHas('roles', fn ($q) => $q->where('name', 'administrator'))->first();
        $investor = Investor::whereHas('assets')->first();
        $newManager = Admin::whereHas('roles', fn ($q) => $q->where('name', 'like', '%asset%manager%'))
            ->where('id', '!=', $investor?->admin_id)
            ->first();

        if (! $admin || ! $investor || ! $newManager) {
            $this->markTestSkipped('Test database lacks an administrator, an investor with assets or a second manager.');
        }

        $payload = collect($investor->getAttributes())
            ->except(['password', 'remember_token', 'created_at', 'updated_at', 'deleted_at'])
            ->map(fn ($v) => $v === null ? 'null' : (string) $v)
            ->all();
        $payload['admin_id'] = (string) $newManager->id;
        $payload['password'] = 'null';

        $response = $this->actingAs($admin, 'admin')->post('/admin/investors/save', $payload);

        $this->assertTrue($response->isSuccessful(), 'Save returned '.$response->getStatusCode().': '.$response->getContent());
        $this->assertSame($newManager->id, (int) $investor->fresh()->admin_id, 'Investor manager not changed.');
        $this->assertSame(
            0,
            Asset::whereHas('investors', fn ($q) => $q->where('id', $investor->id))
                ->where('admin_id', '!=', $newManager->id)
                ->count(),
            "Investor's assets were not moved to the new manager."
        );
    }

    public function test_editing_to_another_investors_email_is_a_validation_error(): void
    {
        $admin = Admin::whereHas('roles', fn ($q) => $q->where('name', 'administrator'))->first();
        [$investor, $other] = Investor::orderBy('id')->take(2)->get()->all() + [null, null];

        if (! $admin || ! $investor || ! $other) {
            $this->markTestSkipped('Test database needs an administrator and two investors.');
        }

        $payload = collect($investor->getAttributes())
            ->except(['password', 'remember_token', 'created_at', 'updated_at', 'deleted_at'])
            ->map(fn ($v) => $v === null ? 'null' : (string) $v)
            ->all();
        $payload['email'] = $other->email;
        $payload['password'] = 'null';

        $this->actingAs($admin, 'admin')
            ->postJson('/admin/investors/save', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }
}
