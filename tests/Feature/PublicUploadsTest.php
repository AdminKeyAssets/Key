<?php

namespace Tests\Feature;

use App\Modules\Asset\Models\Asset;
use App\Utilities\PublicUploads;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicUploadsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function realUpload(string $name, string $content): \Illuminate\Http\UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $content);

        return new \Illuminate\Http\UploadedFile($path, $name, null, null, true);
    }

    private function upload(string $name, int $ageInDays = 2): string
    {
        $disk = Storage::disk('public');
        $disk->put("uploads/$name", 'x');
        touch($disk->path("uploads/$name"), now()->subDays($ageInDays)->getTimestamp());

        return "/storage/uploads/$name";
    }

    public function test_replaced_file_is_deleted_once_nothing_links_to_it(): void
    {
        $url = $this->upload('1700000000_old-plan.pdf');
        $asset = Asset::firstOrFail();
        $asset->update(['floor_plan' => $url]);

        $uploads = app(PublicUploads::class);
        $uploads->discard($url);
        $asset->update(['floor_plan' => '/storage/uploads/1700000001_new-plan.pdf']);
        $uploads->flush();

        Storage::disk('public')->assertMissing('uploads/1700000000_old-plan.pdf');
    }

    public function test_shared_file_is_kept_while_another_record_links_to_it(): void
    {
        $url = $this->upload('1700000000_shared-icon.jpg');
        [$first, $second] = Asset::take(2)->get()->all();
        $first->update(['icon' => $url]);
        $second->update(['icon' => $url]);

        $uploads = app(PublicUploads::class);
        $uploads->discard($url);
        $first->update(['icon' => null]);
        $uploads->flush();

        Storage::disk('public')->assertExists('uploads/1700000000_shared-icon.jpg');
    }

    public function test_paths_outside_uploads_are_never_touched(): void
    {
        $uploads = app(PublicUploads::class);

        $this->assertNull($uploads->diskPath('/storage/uploads/..'));
        $this->assertNull($uploads->diskPath('/storage/other/file.pdf'));
        $this->assertNull($uploads->diskPath(null));
        $this->assertSame('uploads/a.pdf', $uploads->diskPath('https://crm.keyasset.ge/storage/uploads/a.pdf'));
    }

    public function test_prune_only_deletes_old_unlinked_files(): void
    {
        $linked = $this->upload('1700000000_linked.pdf');
        Storage::disk('public')->put('uploads/1700000000_orphan.pdf', 'x');
        touch(Storage::disk('public')->path('uploads/1700000000_orphan.pdf'), now()->subDays(2)->getTimestamp());
        Storage::disk('public')->put('uploads/1700000000_fresh.pdf', 'x');
        Asset::firstOrFail()->update(['flat_plan' => $linked]);

        $this->artisan('uploads:prune')->assertSuccessful();
        Storage::disk('public')->assertExists('uploads/1700000000_orphan.pdf');

        $this->artisan('uploads:prune --force')->assertSuccessful();
        Storage::disk('public')->assertMissing('uploads/1700000000_orphan.pdf');
        Storage::disk('public')->assertExists('uploads/1700000000_linked.pdf');
        Storage::disk('public')->assertExists('uploads/1700000000_fresh.pdf');
    }

    public function test_prune_keeps_linked_files_with_spaces_or_unicode_in_their_names(): void
    {
        $spaced = $this->upload('1700000000_Profile Photo.jpg');
        $georgian = $this->upload('1700000000_ხელშეკრულება.pdf');
        [$first, $second] = Asset::take(2)->get()->all();
        $first->update(['flat_plan' => $spaced]);
        $second->update(['flat_plan' => $georgian]);

        $this->artisan('uploads:prune --force')->assertSuccessful();

        Storage::disk('public')->assertExists('uploads/1700000000_Profile Photo.jpg');
        Storage::disk('public')->assertExists('uploads/1700000000_ხელშეკრულება.pdf');
    }

    public function test_unsafe_uploads_are_rejected_before_reaching_any_controller(): void
    {
        $admin = \App\Modules\Admin\Models\User\Admin::whereHas('roles', fn ($q) => $q->where('name', 'administrator'))->firstOrFail();
        $assetId = Asset::value('id');
        $url = "/assets/{$assetId}/comments";

        $php = $this->realUpload('shell.php', '<?php echo 1;');
        $this->actingAs($admin, 'admin')->postJson($url, ['comment' => 'x', 'attachment' => $php])
            ->assertJsonValidationErrors('attachment');

        foreach (['<?php system($_GET[1]);', '<html><script>alert(1)</script></html>', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'] as $content) {
            $this->actingAs($admin, 'admin')->postJson($url, ['comment' => 'x', 'attachment' => $this->realUpload('statement.pdf', $content)])
                ->assertJsonValidationErrors('attachment');
        }

        $pdf = $this->realUpload('statement.pdf', "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $this->actingAs($admin, 'admin')->postJson($url, ['comment' => 'x', 'attachment' => $pdf])
            ->assertJsonMissingValidationErrors('attachment');
    }

    public function test_html_table_exports_saved_as_xls_are_still_accepted(): void
    {
        $admin = \App\Modules\Admin\Models\User\Admin::whereHas('roles', fn ($q) => $q->where('name', 'administrator'))->firstOrFail();
        $export = $this->realUpload('statement.xls', '<html><body><table><tr><td>1</td></tr></table></body></html>');

        $this->actingAs($admin, 'admin')
            ->postJson('/assets/'.Asset::value('id').'/comments', ['comment' => 'x', 'attachment' => $export])
            ->assertJsonMissingValidationErrors('attachment');
    }
}
