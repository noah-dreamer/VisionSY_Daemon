<?php

namespace Tests\Feature;

use App\Enums\MediaStatus;
use App\Enums\UserRole;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 归档可见性：只复用既有的管理权限边界，不扩大任何实际管理能力。
 *
 * 归档列表只对以下已激活用户开放，且数据范围与 MediaResourcePolicy::manage() 一致：
 * - 系统管理员
 * - 用户组 can_manage_media = true
 * - 宣传部成员（仅自己上传的素材）
 *
 * 普通用户、受限用户组、未激活用户与游客即使显式请求 status=archived，
 * 也只能看到正常素材列表，绝不会看到或计数任何归档素材。
 */
class ArchiveVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private int $fixtureCounter = 0;

    private function group(bool $canManageMedia): UserGroup
    {
        return UserGroup::create([
            'name' => 'Archive group '.uniqid(),
            'can_browse' => true,
            'can_preview' => true,
            'can_download_watermarked' => true,
            'can_download_original' => false,
            'can_upload' => false,
            'can_manage_media' => $canManageMedia,
        ]);
    }

    private function gallery(): MediaGallery
    {
        $source = MediaStorageSource::create([
            'name' => 'Archive source '.uniqid(),
            'driver' => 'local',
            'root_path' => '/tmp/visionsy-archive-fixture-'.uniqid(),
            'is_enabled' => true,
            'is_read_only' => false,
            'is_managed' => false,
            'scan_recursive' => true,
        ]);

        return MediaGallery::create([
            'storage_source_id' => $source->id,
            'relative_path' => '',
            'name' => 'Archive gallery',
            'is_visible' => true,
            'scan_status' => 'ready',
        ]);
    }

    /**
     * 列表测试只需要数据库记录，不依赖真实文件或派生图。
     */
    private function resource(array $attributes = []): MediaResource
    {
        $this->fixtureCounter++;

        return MediaResource::create(array_merge([
            'title' => 'Fixture resource '.$this->fixtureCounter,
            'type' => 'image',
            'status' => MediaStatus::Active,
            'original_name' => 'fixture.jpg',
            'original_ext' => 'jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 1024,
            'checksum_sha256' => hash('sha256', 'archive-visibility-'.uniqid('', true)),
            'storage_dir' => 'fixture-'.uniqid('', true),
            'has_thumb' => false,
            'has_preview' => false,
        ], $attributes));
    }

    private function archived(array $attributes = []): MediaResource
    {
        return $this->resource(array_merge(['status' => MediaStatus::Archived], $attributes));
    }

    public function test_full_management_group_sees_all_archived_in_global_and_gallery_lists(): void
    {
        $manager = User::factory()->create([
            'user_group_id' => $this->group(canManageMedia: true)->id,
        ]);
        $gallery = $this->gallery();

        $own = $this->archived([
            'title' => 'Manager own archived',
            'uploaded_by' => $manager->id,
            'gallery_id' => $gallery->id,
        ]);
        $foreign = $this->archived([
            'title' => 'Foreign archived',
            'uploaded_by' => User::factory()->create()->id,
            'gallery_id' => $gallery->id,
        ]);
        $active = $this->resource([
            'title' => 'Active fixture',
            'uploaded_by' => $manager->id,
            'gallery_id' => $gallery->id,
        ]);

        $global = $this->actingAs($manager)
            ->get(route('media.index', ['view' => 'photos', 'status' => 'archived']));
        $global->assertOk()
            ->assertSee($own->title)
            ->assertSee($foreign->title)
            ->assertDontSee($active->title);
        $this->assertTrue($global->viewData('canManageArchived'));
        $this->assertTrue($global->viewData('showingArchived'));

        // 实际视图：组内可管理全部素材的用户能看到归档状态导航。
        $global->assertSee(route('media.index', ['view' => 'photos', 'status' => 'archived']))
            ->assertSee('已归档');

        $galleryResponse = $this->actingAs($manager)
            ->get(route('media.galleries.show', ['gallery' => $gallery, 'status' => 'archived']));
        $galleryResponse->assertOk()
            ->assertSee($own->title)
            ->assertSee($foreign->title)
            ->assertDontSee($active->title)
            ->assertSee('2 项素材');
        $this->assertTrue($galleryResponse->viewData('canManageArchived'));
        $this->assertTrue($galleryResponse->viewData('showingArchived'));

        // 图库详情内的归档状态导航同样按 canManageArchived 显示。
        $galleryResponse->assertSee(route('media.galleries.show', ['gallery' => $gallery, 'status' => 'archived']))
            ->assertSee('已归档');

        // 组内可管理素材不等于图库目录管理员：扫描 / 目录管理入口仍仅限管理员。
        $this->assertFalse($galleryResponse->viewData('canManage'));
        $galleryResponse->assertDontSee('扫描图库');

        // 既有 manage 权限未被扩大，也已允许该组管理员恢复他人的归档素材。
        $this->actingAs($manager)
            ->post(route('media.toggle-archive', $foreign))
            ->assertRedirect();
        $this->assertSame(MediaStatus::Active, $foreign->fresh()->status);
    }

    public function test_propaganda_owner_discovers_only_own_archived_and_normal_lists_stay_active(): void
    {
        $owner = User::factory()->role(UserRole::PropagandaMember, '归档拥有人')->create();
        $other = User::factory()->role(UserRole::PropagandaMember, '其他宣传部成员')->create();
        $gallery = $this->gallery();

        $own = $this->archived([
            'title' => 'Owner archived fixture',
            'uploaded_by' => $owner->id,
            'gallery_id' => $gallery->id,
        ]);
        $foreign = $this->archived([
            'title' => 'Other creator archived fixture',
            'uploaded_by' => $other->id,
            'gallery_id' => $gallery->id,
        ]);
        $active = $this->resource([
            'title' => 'Owner active fixture',
            'uploaded_by' => $owner->id,
            'gallery_id' => $gallery->id,
        ]);

        $global = $this->actingAs($owner)
            ->get(route('media.index', ['view' => 'photos', 'status' => 'archived']));
        $global->assertOk()
            ->assertSee($own->title)
            ->assertDontSee($foreign->title)
            ->assertDontSee($active->title);
        $this->assertTrue($global->viewData('canManageArchived'));
        $this->assertTrue($global->viewData('showingArchived'));

        $galleryResponse = $this->actingAs($owner)
            ->get(route('media.galleries.show', ['gallery' => $gallery, 'status' => 'archived']));
        $galleryResponse->assertOk()
            ->assertSee($own->title)
            ->assertDontSee($foreign->title)
            ->assertDontSee($active->title)
            ->assertSee('1 项素材');

        // 不请求归档时仍只展示正常素材，原有列表行为不变。
        $normal = $this->actingAs($owner)
            ->get(route('media.index', ['view' => 'photos']));
        $normal->assertOk()
            ->assertSee($active->title)
            ->assertDontSee($own->title)
            ->assertDontSee($foreign->title);
        $this->assertTrue($normal->viewData('canManageArchived'));
        $this->assertFalse($normal->viewData('showingArchived'));
    }

    public function test_normal_restricted_and_guest_never_see_archived_even_when_requested(): void
    {
        $gallery = $this->gallery();
        $active = $this->resource([
            'title' => 'Public active fixture',
            'uploaded_by' => User::factory()->create()->id,
            'gallery_id' => $gallery->id,
        ]);
        $archived = $this->archived([
            'title' => 'Hidden archived fixture',
            'uploaded_by' => User::factory()->create()->id,
            'gallery_id' => $gallery->id,
        ]);

        $normal = User::factory()->create();
        $restricted = User::factory()->create([
            'user_group_id' => $this->group(canManageMedia: false)->id,
        ]);

        foreach ([$normal, $restricted] as $viewer) {
            foreach ([
                route('media.index', ['view' => 'photos', 'status' => 'archived']),
                route('media.galleries.show', ['gallery' => $gallery, 'status' => 'archived']),
            ] as $url) {
                $response = $this->actingAs($viewer)->get($url);
                $response->assertOk()
                    ->assertSee($active->title)
                    ->assertDontSee($archived->title)
                    ->assertDontSee(route('media.index', ['view' => 'photos', 'status' => 'archived']))
                    ->assertDontSee(route('media.galleries.show', ['gallery' => $gallery, 'status' => 'archived']))
                    ->assertDontSee('已归档');
                $this->assertFalse($response->viewData('canManageArchived'));
                $this->assertFalse($response->viewData('showingArchived'));
            }
        }

        auth()->logout();

        foreach ([
            route('media.index', ['view' => 'photos', 'status' => 'archived']),
            route('media.galleries.show', ['gallery' => $gallery, 'status' => 'archived']),
        ] as $url) {
            $response = $this->get($url);
            $response->assertOk()
                ->assertSee($active->title)
                ->assertDontSee($archived->title)
                ->assertDontSee(route('media.index', ['view' => 'photos', 'status' => 'archived']))
                ->assertDontSee(route('media.galleries.show', ['gallery' => $gallery, 'status' => 'archived']))
                ->assertDontSee('已归档');
            $this->assertFalse($response->viewData('canManageArchived'));
            $this->assertFalse($response->viewData('showingArchived'));
        }
    }

    public function test_unactivated_management_group_user_cannot_list_archived(): void
    {
        $pending = User::factory()->pendingActivation()->create([
            'user_group_id' => $this->group(canManageMedia: true)->id,
        ]);
        $gallery = $this->gallery();
        $archived = $this->archived([
            'title' => 'Archived for unactivated user',
            'uploaded_by' => $pending->id,
            'gallery_id' => $gallery->id,
        ]);

        foreach ([
            route('media.index', ['view' => 'photos', 'status' => 'archived']),
            route('media.galleries.show', ['gallery' => $gallery, 'status' => 'archived']),
        ] as $url) {
            $response = $this->actingAs($pending)->get($url);
            $response->assertOk()->assertDontSee($archived->title);
            $this->assertFalse($response->viewData('canManageArchived'));
            $this->assertFalse($response->viewData('showingArchived'));
        }
    }

    public function test_restore_uses_existing_toggle_action_only_when_authorized_and_keeps_lists_consistent(): void
    {
        $owner = User::factory()->role(UserRole::PropagandaMember, '归档拥有人')->create();
        $stranger = User::factory()->create();
        $gallery = $this->gallery();
        $resource = $this->archived([
            'title' => 'Restorable archived fixture',
            'uploaded_by' => $owner->id,
            'gallery_id' => $gallery->id,
        ]);

        $this->actingAs($stranger)
            ->post(route('media.toggle-archive', $resource))
            ->assertForbidden();
        $this->assertSame(MediaStatus::Archived, $resource->fresh()->status);

        $this->actingAs($owner)
            ->get(route('media.galleries.show', ['gallery' => $gallery, 'status' => 'archived']))
            ->assertOk()
            ->assertSee($resource->title);

        $this->actingAs($owner)
            ->post(route('media.toggle-archive', $resource))
            ->assertRedirect();
        $this->assertSame(MediaStatus::Active, $resource->fresh()->status);

        // 恢复后归档列表不再包含它，正常列表立即可见，两个列表保持一致。
        $this->actingAs($owner)
            ->get(route('media.galleries.show', ['gallery' => $gallery, 'status' => 'archived']))
            ->assertOk()
            ->assertDontSee($resource->title);
        $this->actingAs($owner)
            ->get(route('media.index', ['view' => 'photos']))
            ->assertOk()
            ->assertSee($resource->title);
    }
}
