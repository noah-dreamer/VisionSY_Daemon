<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\MediaResource;
use App\Models\User;
use App\Services\Media\DerivativeVariant;
use App\Services\Media\PathResolverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('gd')) {
            $this->markTestSkipped('PHP GD 扩展不可用。');
        }

        Storage::fake('local');
    }

    private function uploadAs(User $user, string $title = '校运会开幕式'): MediaResource
    {
        $this->actingAs($user)->post(route('media.store'), [
            'file' => UploadedFile::fake()->image('photo.jpg', 1200, 800),
            'title' => $title,
            'description' => '测试素材',
            'tags' => '校运会, 测试',
        ])->assertSessionHasNoErrors();

        return MediaResource::where('title', $title)->firstOrFail();
    }

    /* ---------------- 上传 ---------------- */

    public function test_native_media_explains_processing_failure_and_partial_previews(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $resource = $this->uploadAs($admin);
        $resource->update(['has_preview' => false, 'has_thumb' => false, 'derivative_status' => 'pending']);
        $this->get(route('media.show', $resource))->assertOk()
            ->assertSee('预览正在生成，请稍后刷新。')->assertDontSee('该类型素材暂无网页预览');

        $resource->update(['derivative_status' => 'failed', 'derivative_error' => '仅供管理员查看的处理诊断']);
        $this->get(route('media.show', $resource))->assertOk()->assertSee('预览生成失败')
            ->assertSee('仅供管理员查看的处理诊断')->assertSee('重建预览');
        $this->actingAs(User::factory()->create())->get(route('media.show', $resource))->assertOk()
            ->assertSee('预览生成失败')->assertDontSee('仅供管理员查看的处理诊断');

        $resource->update(['has_preview' => true, 'has_thumb' => true, 'derivative_status' => 'partial']);
        $this->get(route('media.show', $resource))->assertOk()->assertSee('部分预览尚未生成。')
            ->assertSee(route('media.preview', $resource), false);
    }

    public function test_native_media_explains_group_denial_to_an_already_active_user(): void
    {
        $resource = $this->uploadAs(User::factory()->systemAdmin()->create());
        $group = \App\Models\UserGroup::create([
            'name' => 'Browse only', 'can_browse' => true, 'can_preview' => false,
            'can_download_original' => false, 'can_download_watermarked' => false,
        ]);
        $reader = User::factory()->create(['user_group_id' => $group->id]);
        $this->actingAs($reader)->get(route('media.show', $resource))->assertOk()
            ->assertSee('当前账号无高清预览权限，请联系管理员。')
            ->assertSee('当前账号无下载权限，请联系管理员。')
            ->assertDontSee('登录后可查看高清带水印预览。')->assertDontSee('请在校园网环境登录一次完成激活');
    }

    public function test_propaganda_member_can_upload_and_derivatives_are_generated(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();

        $resource = $this->uploadAs($member);

        $this->assertTrue($resource->has_thumb);
        $this->assertTrue($resource->has_preview);
        $resolver = app(PathResolverService::class);
        $this->assertFileExists($resolver->resolveOriginalAbsolute($resource));
        $this->assertFileExists($resolver->resolveDerivativeAbsolute($resource, DerivativeVariant::Thumb));
        $this->assertFileExists($resolver->resolveDerivativeAbsolute($resource, DerivativeVariant::Large));
        $this->assertDatabaseHas('audit_logs', ['action' => 'media.uploaded']);
    }

    public function test_normal_user_cannot_upload(): void
    {
        $user = User::factory()->create(); // 已激活普通用户

        $this->actingAs($user)->get(route('media.create'))->assertForbidden();

        $this->actingAs($user)->post(route('media.store'), [
            'file' => UploadedFile::fake()->image('photo.jpg'),
            'title' => '越权上传',
        ])->assertForbidden();
    }

    public function test_duplicate_content_is_rejected(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();

        // 固定像素内容，保证两次上传 sha256 相同
        $img = imagecreatetruecolor(50, 50);
        imagefilledrectangle($img, 0, 0, 50, 50, imagecolorallocate($img, 10, 20, 30));
        $path = tempnam(sys_get_temp_dir(), 'dup').'.png';
        imagepng($img, $path);
        imagedestroy($img);

        $make = fn () => new UploadedFile($path, 'same.png', 'image/png', null, true);

        $this->actingAs($member)->post(route('media.store'), [
            'file' => $make(), 'title' => '第一次',
        ])->assertSessionHasNoErrors();

        $this->actingAs($member)->post(route('media.store'), [
            'file' => $make(), 'title' => '第二次',
        ])->assertSessionHasErrors('file');

        @unlink($path);
    }

    public function test_missing_index_does_not_prevent_reupload_but_archived_files_still_do(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $resource = $this->uploadAs($admin);
        $original = app(PathResolverService::class)->resolveOriginalAbsolute($resource);
        $file = fn () => new UploadedFile($original, 'recovered.jpg', 'image/jpeg', null, true);
        $resource->update(['status' => 'archived']);
        $this->post(route('media.store'), ['file' => $file(), 'title' => '仍存在的归档原件'])
            ->assertSessionHasErrors('file');
        $resource->update(['index_status' => 'missing', 'missing_at' => now()]);
        $this->post(route('media.store'), ['file' => $file(), 'title' => '重新上传恢复'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(2, MediaResource::where('checksum_sha256', $resource->checksum_sha256)->count());
        $this->assertSame(1, MediaResource::notMissing()->where('checksum_sha256', $resource->checksum_sha256)->count());
    }

    /* ---------------- 分级下载 ---------------- */

    public function test_normal_user_gets_watermarked_but_not_original(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $resource = $this->uploadAs($member);

        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('media.download.watermarked', $resource))
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg');

        $this->actingAs($student)
            ->get(route('media.download.original', $resource))
            ->assertForbidden();
    }

    public function test_teacher_and_member_can_download_original(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $teacher = User::factory()->role(UserRole::WechatEditorTeacher, '张老师')->create();
        $resource = $this->uploadAs($member);

        foreach ([$member, $teacher] as $user) {
            $this->actingAs($user)
                ->get(route('media.download.original', $resource))
                ->assertOk();
        }

        $this->assertSame(2, $resource->fresh()->download_count_original);
    }

    public function test_pending_activation_user_cannot_download(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $resource = $this->uploadAs($member);

        $pending = User::factory()->pendingActivation()->create();

        $this->actingAs($pending)
            ->get(route('media.download.watermarked', $resource))
            ->assertForbidden();
    }

    /* ---------------- 浏览 ---------------- */

    public function test_guest_can_browse_index_and_thumbs_but_not_preview(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $resource = $this->uploadAs($member);

        auth()->logout();

        $this->get(route('media.index', ['view' => 'photos']))->assertOk()->assertSee('校运会开幕式');
        $this->get(route('media.thumb', $resource))->assertOk();
        $this->get(route('media.preview', $resource))->assertRedirect(route('login'));
    }

    public function test_media_detail_back_link_has_relative_index_fallback_without_history_hook(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $resource = $this->uploadAs($member);

        $this->actingAs($member)
            ->get(route('media.show', $resource))
            ->assertOk()
            ->assertSee('返回浏览结果')
            ->assertSee('href="/media?view=photos"', false)
            ->assertSee('data-media-library-back', false)
            ->assertDontSee('window.history.back()', false);
    }

    public function test_archived_resource_hidden_from_normal_users(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $resource = $this->uploadAs($member);

        $this->actingAs($member)
            ->post(route('media.toggle-archive', $resource))
            ->assertSessionHasNoErrors();

        $student = User::factory()->create();
        $this->actingAs($student)->get(route('media.show', $resource))->assertForbidden();
        $this->actingAs($student)->get(route('media.index', ['view' => 'photos']))->assertDontSee('校运会开幕式');
    }

    /* ---------------- 管理 ---------------- */

    public function test_uploader_can_edit_and_delete_own_resource(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $resource = $this->uploadAs($member);

        $this->actingAs($member)->put(route('media.update', $resource), [
            'title' => '改名后的素材',
            'tags' => '新标签',
        ])->assertRedirect(route('media.show', $resource));

        $this->assertSame('改名后的素材', $resource->fresh()->title);

        $original = app(PathResolverService::class)->resolveOriginalAbsolute($resource);
        $this->actingAs($member)->delete(route('media.destroy', $resource))
            ->assertRedirect(route('media.index'));

        $this->assertDatabaseMissing('media_resources', ['id' => $resource->id]);
        $this->assertFileDoesNotExist($original);
    }

    public function test_other_member_cannot_manage_someone_elses_resource(): void
    {
        $owner = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $other = User::factory()->role(UserRole::PropagandaMember, '王拍摄')->create();
        $resource = $this->uploadAs($owner);

        $this->actingAs($other)->get(route('media.edit', $resource))->assertForbidden();
        $this->actingAs($other)->delete(route('media.destroy', $resource))->assertForbidden();
    }
}
