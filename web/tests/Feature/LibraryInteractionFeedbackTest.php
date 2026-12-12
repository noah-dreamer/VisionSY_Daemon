<?php

namespace Tests\Feature;

use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryInteractionFeedbackTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: MediaGallery, 1: MediaStorageSource}
     */
    private function gallery(array $tags = ['图库标签']): array
    {
        $source = MediaStorageSource::create([
            'name' => '本地图库源',
            'driver' => 'local',
            'root_path' => sys_get_temp_dir().'/visionsy-feedback-source',
            'is_enabled' => true,
            'is_read_only' => true,
        ]);

        $gallery = MediaGallery::create([
            'storage_source_id' => $source->id,
            'relative_path' => '2026-归档图库',
            'name' => '归档图库',
            'tags' => $tags,
            'is_visible' => true,
        ]);

        return [$gallery, $source];
    }

    private function resource(MediaGallery $gallery, MediaStorageSource $source, string $status, string $title, array $tags = ['素材标签']): MediaResource
    {
        return MediaResource::create([
            'title' => $title,
            'type' => 'image',
            'status' => $status,
            'original_name' => $title.'.jpg',
            'original_ext' => 'jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 1024,
            'checksum_sha256' => hash('sha256', $title),
            'storage_dir' => 'feedback/'.$gallery->id.'/'.$title,
            'storage_source_id' => $source->id,
            'gallery_id' => $gallery->id,
            'relative_path' => $title.'.jpg',
            'index_status' => 'active',
            'tags' => $tags,
        ]);
    }

    public function test_scan_action_is_absent_when_legacy_admin_is_disabled_without_dashboard(): void
    {
        config([
            'management.legacy_admin_enabled' => false,
            'management.dashboard_url' => '',
        ]);

        [$gallery] = $this->gallery();
        $admin = User::factory()->systemAdmin()->create();

        $this->actingAs($admin)
            ->get(route('media.galleries.show', $gallery))
            ->assertOk()
            ->assertDontSee('扫描图库')
            ->assertDontSee(route('admin.galleries.scan', $gallery), false)
            ->assertSee('独立管理控制台');
    }

    public function test_gallery_admin_anchor_uses_configured_dashboard_url(): void
    {
        config([
            'management.legacy_admin_enabled' => false,
            'management.dashboard_url' => 'https://dashboard.example.test',
        ]);

        [$gallery] = $this->gallery();
        $admin = User::factory()->systemAdmin()->create();

        $this->actingAs($admin)
            ->get(route('media.galleries.show', $gallery))
            ->assertOk()
            ->assertSee('管理图库')
            ->assertSee('href="https://dashboard.example.test#galleries"', false)
            ->assertDontSee(route('admin.galleries.scan', $gallery), false)
            ->assertDontSee('扫描图库');
    }

    public function test_gallery_scan_form_is_retained_when_legacy_admin_is_enabled(): void
    {
        config([
            'management.legacy_admin_enabled' => true,
            'management.dashboard_url' => 'https://dashboard.example.test',
        ]);

        [$gallery] = $this->gallery();
        $admin = User::factory()->systemAdmin()->create();

        $this->actingAs($admin)
            ->get(route('media.galleries.show', $gallery))
            ->assertOk()
            ->assertSee('扫描图库')
            ->assertSee('action="'.route('admin.galleries.scan', $gallery).'"', false)
            ->assertDontSee('管理图库');
    }

    public function test_guest_and_normal_user_do_not_see_gallery_admin_actions(): void
    {
        config([
            'management.legacy_admin_enabled' => true,
            'management.dashboard_url' => 'https://dashboard.example.test',
        ]);

        [$gallery] = $this->gallery();

        $this->get(route('media.galleries.show', $gallery))
            ->assertOk()
            ->assertDontSee('扫描图库')
            ->assertDontSee('管理图库')
            ->assertDontSee(route('admin.galleries.scan', $gallery), false);

        $this->actingAs(User::factory()->create())
            ->get(route('media.galleries.show', $gallery))
            ->assertOk()
            ->assertDontSee('扫描图库')
            ->assertDontSee('管理图库')
            ->assertDontSee(route('admin.galleries.scan', $gallery), false);
    }

    public function test_archived_gallery_filters_and_tag_links_preserve_status(): void
    {
        config(['management.legacy_admin_enabled' => false]);

        [$gallery, $source] = $this->gallery();
        $this->resource($gallery, $source, 'active', '正常素材');
        $this->resource($gallery, $source, 'archived', '归档素材');

        $admin = User::factory()->systemAdmin()->create();
        $tagUrl = route('media.galleries.show', [
            'gallery' => $gallery,
            'tag' => '素材标签',
            'status' => 'archived',
        ]);

        $response = $this->actingAs($admin)->get(route('media.galleries.show', [
            'gallery' => $gallery,
            'status' => 'archived',
            'tag' => '素材标签',
        ]));

        $response->assertOk()
            ->assertSee('name="status" value="archived"', false)
            ->assertSee('data-tag-filter', false)
            ->assertSee('按标签筛选')
            ->assertViewHas('showingArchived', true)
            ->assertSee('归档素材')
            ->assertSee('标签：')
            ->assertSee('href="'.e($tagUrl).'"', false);

        $this->assertMatchesRegularExpression(
            '/<details[^>]*data-tag-filter[^>]*\bopen\b/',
            $response->getContent()
        );
    }
}
