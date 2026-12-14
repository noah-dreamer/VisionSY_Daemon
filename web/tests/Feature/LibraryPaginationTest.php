<?php

namespace Tests\Feature;

use App\Enums\MediaStatus;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 原生媒体库 / 图库列表的越界分页处理。
 *
 * 只有数据库轻量记录，不依赖真实文件或派生图；断言的是实际 HTTP 响应
 * （重定向目标、状态码、最终渲染出的空状态），不声称做过浏览器 E2E。
 */
class LibraryPaginationTest extends TestCase
{
    use RefreshDatabase;

    private int $fixtureCounter = 0;

    private ?MediaStorageSource $source = null;

    private function source(): MediaStorageSource
    {
        return $this->source ??= MediaStorageSource::create([
            'name' => 'Pagination source',
            'driver' => 'local',
            'root_path' => '/tmp/visionsy-pagination-fixture',
            'is_enabled' => true,
            'is_read_only' => false,
            'is_managed' => false,
            'scan_recursive' => true,
        ]);
    }

    private function gallery(array $attributes = []): MediaGallery
    {
        $this->fixtureCounter++;

        return MediaGallery::create(array_merge([
            'storage_source_id' => $this->source()->id,
            'relative_path' => 'gallery-'.$this->fixtureCounter,
            'name' => 'Gallery '.$this->fixtureCounter,
            'is_visible' => true,
            'scan_status' => 'ready',
        ], $attributes));
    }

    private function resource(array $attributes = []): MediaResource
    {
        $this->fixtureCounter++;

        return MediaResource::create(array_merge([
            'title' => 'Fixture resource '.$this->fixtureCounter,
            'type' => 'image',
            'status' => MediaStatus::Active,
            'original_name' => 'fixture-'.$this->fixtureCounter.'.jpg',
            'original_ext' => 'jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 1024,
            'checksum_sha256' => hash('sha256', 'pagination-'.$this->fixtureCounter.uniqid('', true)),
            'storage_dir' => 'pagination-fixture-'.$this->fixtureCounter.'-'.uniqid(),
            'has_thumb' => false,
            'has_preview' => false,
        ], $attributes));
    }

    private function photoFixtures(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $this->resource([
                'title' => 'Photo page '.$i,
                'tags' => ['fixture-photo-tag'],
            ]);
        }
    }

    private function galleryFixtures(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $this->gallery([
                'name' => 'Gallery page '.$i,
                'tags' => ['fixture-gallery-tag'],
            ]);
        }
    }

    private function scopedFixtures(MediaGallery $gallery, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $this->resource([
                'title' => 'Scoped page '.$i,
                'tags' => ['fixture-scoped-tag'],
                'gallery_id' => $gallery->id,
                'storage_source_id' => $gallery->storage_source_id,
                'relative_path' => 'scoped-'.$i.'.jpg',
            ]);
        }
    }

    private function locationPath(string $location): string
    {
        $path = parse_url($location, PHP_URL_PATH) ?: '/';
        $query = parse_url($location, PHP_URL_QUERY);

        return $query ? $path.'?'.$query : $path;
    }

    private function assertSameAppLocation(string $location): void
    {
        $this->assertSame(
            parse_url((string) config('app.url'), PHP_URL_HOST),
            parse_url($location, PHP_URL_HOST),
        );
    }

    public function test_native_photo_page_past_the_end_redirects_to_last_page_and_keeps_filters(): void
    {
        $viewer = User::factory()->create();
        $this->photoFixtures(25); // 24 per page => last page is 2

        $response = $this->actingAs($viewer)->get(route('media.index', [
            'view' => 'photos',
            'q' => 'Photo page',
            'tag' => 'fixture-photo-tag',
            'type' => 'image',
            'page' => 9999,
        ]));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertSameAppLocation($location);
        $this->assertStringContainsString('/media', $location);
        $this->assertStringContainsString('page=2', $location);
        $this->assertStringNotContainsString('page=9999', $location);
        $this->assertStringContainsString('view=photos', $location);
        $this->assertStringContainsString('q=Photo', $location);
        $this->assertStringContainsString('tag=fixture-photo-tag', $location);
        $this->assertStringContainsString('type=image', $location);

        // 跟随重定向后落在真实存在的最后一页，仍能看到该项筛选结果。
        $this->get($this->locationPath($location))
            ->assertOk()
            ->assertSee('Photo page 1');
    }

    public function test_native_global_gallery_pages_past_the_end_redirect_and_keep_filters(): void
    {
        $viewer = User::factory()->create();
        $this->galleryFixtures(25);

        // 媒体库内嵌图库视图 / 独立图库列表两个入口使用同一分页边界。
        foreach ([
            route('media.index', [
                'view' => 'galleries',
                'q' => 'Gallery page',
                'tag' => 'fixture-gallery-tag',
                'page' => 9999,
            ]),
            route('media.galleries.index', [
                'q' => 'Gallery page',
                'tag' => 'fixture-gallery-tag',
                'page' => 9999,
            ]),
        ] as $url) {
            $response = $this->actingAs($viewer)->get($url);

            $response->assertRedirect();
            $location = (string) $response->headers->get('Location');
            $this->assertSameAppLocation($location);
            $this->assertStringContainsString('page=2', $location);
            $this->assertStringNotContainsString('page=9999', $location);
            $this->assertStringContainsString('q=Gallery', $location);
            $this->assertStringContainsString('tag=fixture-gallery-tag', $location);

            $this->get($this->locationPath($location))
                ->assertOk()
                ->assertSee('Gallery page');
        }
    }

    public function test_native_gallery_scoped_page_past_the_end_redirects_and_keeps_gallery_path(): void
    {
        $viewer = User::factory()->create();
        $gallery = $this->gallery(['name' => 'Scoped gallery']);
        $this->scopedFixtures($gallery, 25);

        $response = $this->actingAs($viewer)->get(route('media.galleries.show', [
            'gallery' => $gallery,
            'q' => 'Scoped page',
            'tag' => 'fixture-scoped-tag',
            'type' => 'image',
            'page' => 9999,
        ]));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertSameAppLocation($location);
        $this->assertStringContainsString('/media/galleries/'.$gallery->id, $location);
        $this->assertStringContainsString('page=2', $location);
        $this->assertStringNotContainsString('page=9999', $location);
        $this->assertStringContainsString('q=Scoped', $location);
        $this->assertStringContainsString('tag=fixture-scoped-tag', $location);
        $this->assertStringContainsString('type=image', $location);

        $this->get($this->locationPath($location))
            ->assertOk()
            ->assertSee('Scoped page 1');
    }

    public function test_empty_filtered_result_requested_past_page_redirects_once_to_first_page(): void
    {
        $viewer = User::factory()->create();
        $this->photoFixtures(25);

        $response = $this->actingAs($viewer)->get(route('media.index', [
            'view' => 'photos',
            'q' => 'no-such-keyword',
            'page' => 5,
        ]));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertSameAppLocation($location);
        $this->assertStringContainsString('page=1', $location);
        $this->assertStringNotContainsString('page=5', $location);
        $this->assertStringContainsString('q=no-such-keyword', $location);
        $this->assertStringContainsString('view=photos', $location);

        // 第一页是空结果但也真实存在：200 + 有帮助的空状态，不会再次重定向。
        $this->get($this->locationPath($location))
            ->assertOk()
            ->assertSee('没有符合条件的素材');
    }

    public function test_empty_result_on_requested_first_page_stays_ok_with_helpful_empty_state(): void
    {
        $viewer = User::factory()->create();

        $this->actingAs($viewer)
            ->get(route('media.index', ['view' => 'photos', 'page' => 1]))
            ->assertOk()
            ->assertSee('媒体库暂时没有素材');
    }
}
