<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\MediaResource;
use App\Models\User;
use App\Support\LibraryNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaNavigationTest extends TestCase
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

    private function uploadAs(User $user, string $title = '校运会导航素材'): MediaResource
    {
        $this->actingAs($user)->post(route('media.store'), [
            'file' => UploadedFile::fake()->image('navigation.jpg', 1200, 800),
            'title' => $title,
            'description' => '校运会导航上下文测试素材',
            'tags' => '校运会, 导航',
        ])->assertSessionHasNoErrors();

        return MediaResource::where('title', $title)->firstOrFail();
    }

    private function fallback(): string
    {
        return route('media.index', ['view' => 'photos'], false);
    }

    public function test_listing_context_survives_detail_edit_and_update(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $resource = $this->uploadAs($member);

        $listingQuery = [
            'view' => 'photos',
            'q' => '校运会',
            'tag' => '导航',
            'type' => 'image',
            'page' => 1,
        ];
        $listing = route('media.index', $listingQuery, false);

        // Cards rendered by the filtered listing must carry the exact listing
        // (path + allow-listed query) into the detail URL.
        $this->actingAs($member)
            ->get(route('media.index', $listingQuery))
            ->assertOk()
            ->assertSee(route('media.show', ['resource' => $resource, 'return_to' => $listing]));

        $detailUrl = route('media.show', ['resource' => $resource, 'return_to' => $listing]);
        $editUrl = route('media.edit', ['resource' => $resource, 'return_to' => $listing]);

        $this->actingAs($member)
            ->get($detailUrl)
            ->assertOk()
            ->assertSee('返回浏览结果')
            ->assertDontSee('返回媒体库')
            ->assertSee($listing)
            ->assertSee($editUrl);

        // The edit page keeps the same detail context on both back and cancel,
        // and embeds it in the PUT form.
        $this->actingAs($member)
            ->get($editUrl)
            ->assertOk()
            ->assertSee('返回素材详情')
            ->assertSee($detailUrl)
            ->assertSee('name="return_to"', false)
            ->assertSee('value="'.e($listing).'"', false);

        $this->actingAs($member)
            ->put(route('media.update', $resource), [
                'title' => '更新后的导航素材',
                'tags' => '导航',
                'return_to' => $listing,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('media.show', ['resource' => $resource, 'return_to' => $listing]));

        $this->assertSame('更新后的导航素材', $resource->fresh()->title);
    }

    public function test_gallery_scoped_listing_is_retained_end_to_end(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $resource = $this->uploadAs($member);

        $listing = '/media/galleries/42?'.http_build_query([
            'q' => '校运会',
            'tag' => '导航',
            'page' => 2,
        ], '', '&', PHP_QUERY_RFC3986);

        // The gallery id must survive validation, not collapse to /media.
        $this->assertSame($listing, LibraryNavigation::returnUrl($listing));

        $detailUrl = route('media.show', ['resource' => $resource, 'return_to' => $listing]);

        $this->actingAs($member)
            ->get($detailUrl)
            ->assertOk()
            ->assertSee('返回浏览结果')
            ->assertSee($listing)
            ->assertSee(route('media.edit', ['resource' => $resource, 'return_to' => $listing]));

        $this->actingAs($member)
            ->put(route('media.update', $resource), [
                'title' => '图库内更新',
                'tags' => '导航',
                'return_to' => $listing,
            ])
            ->assertRedirect(route('media.show', ['resource' => $resource, 'return_to' => $listing]));
    }

    public function test_direct_detail_uses_an_understandable_safe_fallback(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $resource = $this->uploadAs($member);

        $fallback = $this->fallback();

        $this->actingAs($member)
            ->get(route('media.show', $resource))
            ->assertOk()
            ->assertSee('返回浏览结果')
            ->assertSee('href="'.$fallback.'"', false)
            ->assertSee(route('media.edit', ['resource' => $resource, 'return_to' => $fallback]));
    }

    public function test_external_and_malformed_return_values_fall_back_safely(): void
    {
        $member = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $resource = $this->uploadAs($member);

        $unsafeValues = [
            'https://evil.example/phish',
            '//evil.example/phish',
            '/\\evil.example/phish',
            '/media/'.$resource->id,
            '/media/'.$resource->id.'/edit',
            '/media/galleries/0',
            '/media/../admin',
            '/media?q=ok#fragment',
            '/media%5Cevil',
            '/media?view=photos&q=%00evil',
        ];

        foreach ($unsafeValues as $unsafe) {
            $url = route('media.show', $resource).'?'.http_build_query(['return_to' => $unsafe]);

            $this->actingAs($member)
                ->get($url)
                ->assertOk()
                ->assertSee('返回浏览结果')
                ->assertSee('href="'.$this->fallback().'"', false)
                ->assertDontSee('href="https://evil', false)
                ->assertDontSee('href="//evil', false);
        }

        // Repeated/array query parameters are not strings and must fall back.
        $arrayUrl = route('media.show', $resource)
            .'?'.http_build_query(['return_to' => ['https://evil.example/phish']]);

        $this->actingAs($member)
            ->get($arrayUrl)
            ->assertOk()
            ->assertSee('href="'.$this->fallback().'"', false)
            ->assertDontSee('href="https://evil', false);

        // Edit and update must never echo or redirect to the external value.
        $this->actingAs($member)
            ->get(route('media.edit', ['resource' => $resource, 'return_to' => 'https://evil.example/phish']))
            ->assertOk()
            ->assertDontSee('href="https://evil', false)
            ->assertSee('value="'.e($this->fallback()).'"', false);

        $this->actingAs($member)
            ->put(route('media.update', $resource), [
                'title' => '安全更新',
                'tags' => '导航',
                'return_to' => 'https://evil.example/phish',
            ])
            ->assertRedirect(route('media.show', [
                'resource' => $resource,
                'return_to' => $this->fallback(),
            ]));
    }

    public function test_return_url_normalizes_allowlisted_fields_only(): void
    {
        $this->assertSame(
            '/media?view=photos&q=%E6%A0%A1&page=2',
            LibraryNavigation::returnUrl('/media?view=photos&q=%E6%A0%A1&private_token=secret&sort=raw&page=2')
        );

        // Backslashes encoded inside q/tag are plain search data (a file
        // keyword or literal tag), not path separators, and are retained.
        $this->assertSame(
            '/media?view=photos&q=C%3A%5Cmedia&tag=a%5Cb',
            LibraryNavigation::returnUrl('/media?view=photos&q=C%3A%5Cmedia&tag=a%5Cb')
        );

        $this->assertSame(
            '/media?view=photos&type=video&status=archived&page=3',
            LibraryNavigation::returnUrl('/media?view=photos&type=video&status=archived&page=3')
        );
        $this->assertSame('/media', LibraryNavigation::returnUrl('/media?view=hack&type=exe&status=active&page=0'));
        $this->assertSame('/media', LibraryNavigation::returnUrl('/media?q='.str_repeat('a', 201)));
        $this->assertSame('/media/galleries/5?page=1', LibraryNavigation::returnUrl('/media/galleries/5/?page=1'));
        $this->assertSame($this->fallback(), LibraryNavigation::returnUrl('/media?q='.str_repeat('a', 5000)));
        $this->assertSame($this->fallback(), LibraryNavigation::returnUrl(['/media']));
        $this->assertSame($this->fallback(), LibraryNavigation::returnUrl('javascript:alert(1)'));
    }

    public function test_return_to_never_grants_manage_permissions(): void
    {
        $owner = User::factory()->role(UserRole::PropagandaMember, '李拍摄')->create();
        $other = User::factory()->role(UserRole::PropagandaMember, '王拍摄')->create();
        $resource = $this->uploadAs($owner);

        $listing = '/media?view=photos&q=%E6%A0%A1';
        $originalTitle = $resource->title;

        $this->actingAs($other)
            ->get(route('media.edit', ['resource' => $resource, 'return_to' => $listing]))
            ->assertForbidden();

        $this->actingAs($other)
            ->put(route('media.update', $resource), [
                'title' => '越权改名',
                'return_to' => $listing,
            ])
            ->assertForbidden();

        $this->assertSame($originalTitle, $resource->fresh()->title);
    }
}
