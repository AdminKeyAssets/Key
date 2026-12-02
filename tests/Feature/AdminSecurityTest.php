<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Modules\Admin\Models\News;
use App\Modules\Admin\Models\User\Admin;
use App\Modules\Admin\Models\User\Investor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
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

    public function test_only_administrators_can_open_the_log_viewer(): void
    {
        $this->actingAs($this->adminWithRole('Asset Manager'), 'admin')->get('/admin/log')->assertForbidden();
        $this->actingAs($this->adminWithRole('administrator'), 'admin')->get('/admin/log')->assertOk();
    }

    public function test_non_administrator_cannot_grant_the_administrator_role(): void
    {
        $manager = $this->adminWithRole('Asset Manager');
        $manager->roles->first()->givePermissionTo('user_create');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($manager->fresh(), 'admin')->postJson('/admin/users/save', [
            'id' => $manager->id,
            'full_name' => $manager->full_name,
            'email' => $manager->email,
            'pid' => $manager->pid ?: 'x',
            'phone' => $manager->phone ?: '1',
            'prefix' => $manager->prefix ?: '+995',
            'roles' => Role::where('name', 'administrator')->value('id'),
        ])->assertForbidden();

        $this->assertFalse($manager->fresh()->hasRole('administrator'));
    }

    public function test_non_administrator_cannot_save_roles(): void
    {
        $manager = $this->adminWithRole('Asset Manager');
        $manager->roles->first()->givePermissionTo('role_create');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($manager->fresh(), 'admin')
            ->postJson('/admin/roles/save', ['name' => 'Everything'])
            ->assertForbidden();
    }

    public function test_investor_cannot_take_another_investors_email(): void
    {
        [$investor, $other] = Investor::whereNotNull('email')->where('email', '!=', '')->take(2)->get()->all() + [null, null];

        if (! $other) {
            $this->markTestSkipped('Test database needs two investors with emails.');
        }

        $this->actingAs($investor, 'investor')
            ->postJson('/investor/profile/save', ['email' => $other->email])
            ->assertJsonValidationErrors('email');
    }

    public function test_admin_email_must_be_unique_when_editing_a_user(): void
    {
        $administrator = $this->adminWithRole('administrator');
        $other = Admin::whereKeyNot($administrator->id)->firstOrFail();

        $this->actingAs($administrator, 'admin')->postJson('/admin/users/save', [
            'id' => $administrator->id,
            'full_name' => $administrator->full_name,
            'email' => $other->email,
            'pid' => $administrator->pid ?: 'x',
            'phone' => '1',
            'prefix' => '+995',
            'roles' => $administrator->roles->first()->id,
        ])->assertJsonValidationErrors('email');
    }

    public function test_news_content_is_sanitized(): void
    {
        $news = new News(['content' => '<p>Hi</p><img src=x onerror=alert(1)><script>alert(2)</script>']);

        $this->assertStringContainsString('<p>Hi</p>', $news->content);
        $this->assertStringNotContainsString('onerror', $news->content);
        $this->assertStringNotContainsString('<script', $news->content);
    }
}
