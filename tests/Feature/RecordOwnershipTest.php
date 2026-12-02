<?php

namespace Tests\Feature;

use App\Modules\Admin\Models\News;
use App\Modules\Admin\Models\Setting;
use App\Modules\Admin\Models\User\Admin;
use App\Modules\Admin\Models\User\Investor;
use App\Modules\Lead\Models\Lead;
use App\Modules\Lead\Models\Sale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RecordOwnershipTest extends TestCase
{
    use DatabaseTransactions;

    private function adminWithRole(string $role): Admin
    {
        $admin = Admin::whereHas('roles', fn ($q) => $q->where('name', $role))->first();

        if (! $admin) {
            $this->markTestSkipped("Test database needs an admin with the $role role.");
        }

        return $admin;
    }

    private function payload(Model $model): array
    {
        return collect($model->getAttributes())
            ->except(['password', 'remember_token', 'created_at', 'updated_at', 'deleted_at'])
            ->map(fn ($v) => $v === null ? 'null' : (string) $v)
            ->all();
    }

    private function publishedNewsFor(Investor ...$investors): News
    {
        Setting::setValue('news_enabled', 1);

        $news = News::create([
            'title' => 'Quarterly update',
            'content' => '<p>Hello</p>',
            'status' => 'published',
            'published_at' => now(),
            'admin_id' => $this->adminWithRole('administrator')->id,
            'created_by_type' => 'admin',
        ]);
        $news->investors()->attach(collect($investors)->pluck('id'));

        return $news;
    }

    public function test_investor_cannot_see_other_recipients_in_news_data(): void
    {
        [$investor, $other] = Investor::whereNotNull('email')->take(2)->get()->all() + [null, null];

        if (! $other) {
            $this->markTestSkipped('Test database needs two investors.');
        }

        $news = $this->publishedNewsFor($investor, $other);

        $response = $this->actingAs($investor, 'investor')
            ->postJson('/investor/news/create-form-data', ['id' => $news->id])
            ->assertOk()
            ->assertJsonPath('data.item.id', $news->id)
            ->assertJsonMissingPath('data.item.investors')
            ->assertJsonMissingPath('data.item.investor_ids')
            ->assertJsonMissingPath('data.item.admin');

        $this->assertStringNotContainsString($other->email, $response->getContent());
    }

    public function test_news_editors_get_recipient_names_only(): void
    {
        $investor = Investor::whereNotNull('email')->first() ?? $this->markTestSkipped('Test database needs an investor.');
        $news = $this->publishedNewsFor($investor);

        $item = $this->actingAs($this->adminWithRole('administrator'), 'admin')
            ->postJson('/admin/news/create-form-data', ['id' => $news->id])
            ->assertOk()
            ->assertJsonPath('data.item.investor_ids', [$investor->id])
            ->assertJsonMissingPath('data.item.admin')
            ->json('data.item');

        $this->assertSame(['id', 'name', 'surname', 'full_name', 'pivot'], array_keys($item['investors'][0]));
    }

    public function test_manager_cannot_reach_an_investor_outside_their_portfolio(): void
    {
        $manager = $this->adminWithRole('Asset Manager');
        $foreign = Investor::whereNotIn('id', Investor::visibleTo($manager->id)->select('id'))->first();

        if (! $foreign) {
            $this->markTestSkipped('Test database needs an investor the Asset Manager cannot see.');
        }

        $this->actingAs($manager, 'admin');
        $this->postJson('/admin/investors/create-form-data', ['id' => $foreign->id])->assertNotFound();
        $this->postJson('/admin/investors/save', ['full_name' => 'Changed'] + $this->payload($foreign))->assertNotFound();
        $this->postJson('/admin/investors/delete', ['id' => $foreign->id])->assertNotFound();
        $this->postJson('/admin/investors/archive/'.$foreign->id)->assertNotFound();
        $this->postJson('/admin/investors/notify', ['investor_id' => $foreign->id, 'body' => 'Hi'])->assertNotFound();

        $this->assertSame($foreign->full_name, $foreign->fresh()->full_name);
        $this->assertSame((bool) $foreign->is_archived, (bool) $foreign->fresh()->is_archived);
    }

    public function test_manager_cannot_change_an_investors_manager(): void
    {
        $manager = $this->adminWithRole('Asset Manager');
        $investor = Investor::visibleTo($manager->id)->first();
        $otherManager = Admin::whereKeyNot($manager->id)->whereKeyNot($investor?->admin_id ?? 0)->first();

        if (! $investor || ! $otherManager) {
            $this->markTestSkipped('Test database needs an investor the Asset Manager can see and a second admin.');
        }

        $this->actingAs($manager, 'admin')->postJson('/admin/investors/create-form-data', ['id' => $investor->id])->assertOk();

        $payload = $this->payload($investor);
        $payload['admin_id'] = (string) $otherManager->id;
        $payload['password'] = 'null';
        $response = $this->actingAs($manager, 'admin')->post('/admin/investors/save', $payload);

        $this->assertTrue($response->isSuccessful(), 'Save returned '.$response->getStatusCode().': '.$response->getContent());
        $this->assertSame($investor->admin_id, $investor->fresh()->admin_id);

        $this->actingAs($manager, 'admin')
            ->postJson('/admin/investors/update-manager', ['investor_id' => $investor->id, 'manager_id' => $otherManager->id])
            ->assertForbidden();
        $this->assertSame($investor->admin_id, $investor->fresh()->admin_id);
    }

    public function test_sales_manager_cannot_touch_another_managers_lead(): void
    {
        $manager = $this->adminWithRole('Sales Manager');
        $manager->givePermissionTo('lead_delete');
        $foreign = Lead::where(fn ($q) => $q->where('admin_id', '!=', $manager->id)->orWhereNull('admin_id'))->first();

        if (! $foreign) {
            $this->markTestSkipped('Test database needs a lead owned by someone else.');
        }

        $this->actingAs($manager->fresh(), 'admin');
        $this->postJson('/lead/create-data', ['id' => $foreign->id])->assertNotFound();
        $this->postJson('/lead/store', [
            'id' => $foreign->id,
            'full_name' => 'Taken Over',
            'phone' => '555000000',
            'prefix' => '+995',
            'marketing_channel' => 'Web',
            'admin_id' => $manager->id,
        ])->assertNotFound();
        $this->postJson('/lead/status-update/'.$foreign->id, ['status' => 'Refused'])->assertNotFound();
        $this->getJson('/lead/'.$foreign->id.'/comments')->assertNotFound();
        $this->postJson('/lead/delete', ['id' => $foreign->id])->assertNotFound();
        $this->postJson('/lead/update-manager', ['lead_id' => $foreign->id, 'manager_id' => $manager->id])->assertForbidden();

        $this->assertEquals($foreign->getAttributes(), $foreign->fresh()->getAttributes());

        $own = Lead::create(['full_name' => 'Own Lead', 'phone' => '1', 'prefix' => '+995', 'admin_id' => $manager->id, 'status' => 'New']);
        $this->postJson('/lead/delete', ['id' => $own->id])->assertOk();
        $this->assertNull(Lead::find($own->id));
    }

    public function test_sales_manager_cannot_touch_another_managers_sale(): void
    {
        $manager = $this->adminWithRole('Sales Manager');
        $manager->givePermissionTo('sale_delete');
        $foreign = Sale::where(fn ($q) => $q->where('admin_id', '!=', $manager->id)->orWhereNull('admin_id'))->first();

        if (! $foreign) {
            $this->markTestSkipped('Test database needs a sale owned by someone else.');
        }

        $this->actingAs($manager->fresh(), 'admin');
        $this->postJson('/sale/create-data', ['id' => $foreign->id])->assertNotFound();
        $this->postJson('/sale/store', ['project' => 'Taken Over', 'admin_id' => $manager->id] + $this->payload($foreign))->assertNotFound();
        $this->postJson('/sale/delete', ['id' => $foreign->id])->assertNotFound();
        $this->postJson('/sale/update-manager', ['sale_id' => $foreign->id, 'manager_id' => $manager->id])->assertForbidden();

        $this->assertEquals($foreign->getAttributes(), $foreign->fresh()->getAttributes());
    }

    public function test_user_delete_is_guarded_and_keeps_the_users_news(): void
    {
        $administrator = $this->adminWithRole('administrator');
        $manager = $this->adminWithRole('Asset Manager');
        $manager->givePermissionTo('user_delete');

        $this->actingAs($manager->fresh(), 'admin')->postJson('/admin/users/delete', ['id' => $administrator->id])->assertForbidden();
        $this->actingAs($manager->fresh(), 'admin')->postJson('/admin/users/delete', ['id' => $manager->id])->assertForbidden();

        $target = Admin::whereKeyNot($administrator->id)->whereDoesntHave('investors')->whereDoesntHave('managedAssets')->first()
            ?? $this->markTestSkipped('Test database needs an admin without investors or managed assets.');
        $news = News::create(['title' => 'Old', 'content' => 'x', 'status' => 'draft', 'admin_id' => $target->id, 'manager_id' => $target->id, 'created_by_type' => 'manager']);

        $this->actingAs($administrator, 'admin')->postJson('/admin/users/delete', ['id' => $target->id])->assertOk();

        $this->assertNull(Admin::find($target->id));
        $this->assertNull($news->fresh()->admin_id);
        $this->assertNull($news->fresh()->manager_id);
    }
}
