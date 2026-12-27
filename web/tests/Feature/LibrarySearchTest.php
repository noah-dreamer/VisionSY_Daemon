<?php

namespace Tests\Feature;

use App\Models\ManagementApiKey;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * 原生媒体库 / 图库与管理 API 的检索语义：
 * - q 搜索文本字段与标签文本子串（中文 / emoji / ASCII 同样适用），
 *   tag 精确匹配 JSON 标签数组且区分大小写，两者以 AND 组合；
 * - 只展示可见图库与未被归档 / 丢失的素材；
 * - LIKE 对中文、引号、% / _ / 反斜杠均按字面量处理。
 */
class LibrarySearchTest extends TestCase
{
    use RefreshDatabase;

    private MediaStorageSource $source;

    private string $managementToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->source = MediaStorageSource::create([
            'name' => '检索测试目录',
            'driver' => 'local',
            'root_path' => sys_get_temp_dir(),
            'is_enabled' => true,
            'is_read_only' => true,
        ]);

        $admin = User::factory()->systemAdmin()->create();
        $this->managementToken = ManagementApiKey::issue($admin, 'search test')['token'];
    }

    /* ---------------- 原生媒体库 ---------------- */

    public function test_q_search_matches_title_exact_tag_and_partial_tag_while_tag_stays_exact(): void
    {
        $titleMatch = $this->resource(['title' => '秋季运动会']);
        $tagMatch = $this->resource(['title' => '普通素材', 'tags' => ['秋季运动会']]);
        // q 是关键词搜索：标签文本子串也应命中；tag 参数则仍然只做精确匹配。
        $partialTag = $this->resource(['title' => '其它素材', 'tags' => ['秋季运动会花絮']]);

        $byKeyword = $this->get(route('media.index', [
            'view' => 'photos', 'q' => '秋季运动会',
        ]))->assertOk();
        // q 命中标题、完整中文标签以及标签子串。
        $this->assertEqualsCanonicalizing(
            [$titleMatch->id, $tagMatch->id, $partialTag->id],
            $this->resourceIds($byKeyword)
        );

        $byTag = $this->get(route('media.index', [
            'view' => 'photos', 'tag' => '秋季运动会',
        ]))->assertOk();
        // tag 精确匹配仍不命中子串标签。
        $this->assertEquals([$tagMatch->id], $this->resourceIds($byTag));
    }

    public function test_exact_tag_search_distinguishes_tag_case(): void
    {
        $upperResource = $this->resource(['title' => '大写标签素材', 'tags' => ['Beach']]);
        $lowerResource = $this->resource(['title' => '小写标签素材', 'tags' => ['beach']]);
        $upperGallery = $this->gallery(['name' => '大写标签图库', 'tags' => ['Beach']]);
        $lowerGallery = $this->gallery(['name' => '小写标签图库', 'tags' => ['beach']]);

        $this->assertEquals(
            [$upperResource->id],
            $this->resourceIds($this->get(route('media.index', [
                'view' => 'photos', 'tag' => 'Beach',
            ]))->assertOk())
        );
        $this->assertEquals(
            [$lowerResource->id],
            $this->resourceIds($this->get(route('media.index', [
                'view' => 'photos', 'tag' => 'beach',
            ]))->assertOk())
        );

        $this->assertEquals(
            [$upperGallery->id],
            $this->galleryIds($this->get(route('media.galleries.index', ['tag' => 'Beach']))->assertOk())
        );
        $this->assertEquals(
            [$lowerGallery->id],
            $this->galleryIds($this->get(route('media.galleries.index', ['tag' => 'beach']))->assertOk())
        );
    }

    public function test_resource_q_search_matches_cjk_ascii_partial_and_literal_wildcard_tags(): void
    {
        // 标题均不含关键词，确保命中的是标签文本而不是文本字段。
        $cjk = $this->resource(['title' => '资源甲', 'tags' => ['校园风景']]);
        $emoji = $this->resource(['title' => '资源乙', 'tags' => ['笑脸😀']]);
        $ascii = $this->resource(['title' => '资源丙', 'tags' => ['Seaside Beach']]);
        $percent = $this->resource(['title' => '资源丁', 'tags' => ['完成100%']]);
        $underscore = $this->resource(['title' => '资源戊', 'tags' => ['file_name']]);
        $backslash = $this->resource(['title' => '资源己', 'tags' => ['C:\\media\\photo']]);
        $bang = $this->resource(['title' => '资源庚', 'tags' => ['重点!标签']]);

        // 不应被误命中的近似标签，用于证明通配符 / 转义符按字面量处理。
        $this->resource(['title' => '干扰百分号', 'tags' => ['完成1000分']]);
        $this->resource(['title' => '干扰下划线', 'tags' => ['fileXname']]);
        $this->resource(['title' => '干扰反斜杠', 'tags' => ['C:/media/photo']]);
        $this->resource(['title' => '干扰感叹号', 'tags' => ['重点标签']]);

        // CJK 子串、emoji 子串、ASCII 子串（大小写不敏感）与字面量元字符。
        $cases = [
            ['校园', $cjk],
            ['笑脸', $emoji],
            ['Beach', $ascii],
            ['beach', $ascii],
            ['100%', $percent],
            ['file_name', $underscore],
            ['\\media\\', $backslash],
            ['!标签', $bang],
        ];

        foreach ($cases as [$keyword, $expected]) {
            $response = $this->get(route('media.index', [
                'view' => 'photos', 'q' => $keyword,
            ]))->assertOk();

            $this->assertEquals(
                [$expected->id],
                $this->resourceIds($response),
                "q [{$keyword}] 未按解码后的标签文本子串匹配。"
            );
        }

        // tag 参数仍是精确、区分大小写匹配：部分标签文本不会被 tag 命中。
        $this->assertEquals([], $this->resourceIds($this->get(route('media.index', [
            'view' => 'photos', 'tag' => '校园',
        ]))->assertOk()));
    }

    public function test_resource_search_treats_chinese_quotes_percent_underscore_and_backslash_literally(): void
    {
        $chinese = $this->resource(['title' => '校园开放日']);
        $quotes = $this->resource(['title' => '他说"你好"']);
        $percent = $this->resource(['title' => '完成度100%']);
        $underscore = $this->resource(['title' => 'file_name']);
        $backslash = $this->resource(['title' => 'C:\\media\\photo']);

        $cases = [
            ['校园开放日', $chinese],
            ['"你好"', $quotes],
            ['100%', $percent],
            ['file_name', $underscore],
            ['\\media\\', $backslash],
        ];

        foreach ($cases as [$keyword, $expected]) {
            $response = $this->get(route('media.index', [
                'view' => 'photos', 'q' => $keyword,
            ]))->assertOk();

            $this->assertEquals(
                [$expected->id],
                $this->resourceIds($response),
                "关键词 [{$keyword}] 未按字面量匹配。"
            );
        }
    }

    public function test_media_filters_combine_q_tag_and_type_with_and_semantics(): void
    {
        $wanted = $this->resource([
            'title' => '运动会视频', 'tags' => ['精选'], 'type' => 'video',
        ]);
        $this->resource(['title' => '运动会照片', 'tags' => ['精选'], 'type' => 'image']);
        $this->resource(['title' => '运动会视频', 'tags' => ['其他'], 'type' => 'video']);
        $this->resource(['title' => '无关视频', 'tags' => ['精选'], 'type' => 'video']);

        $response = $this->get(route('media.index', [
            'view' => 'photos',
            'q' => '运动会',
            'tag' => '精选',
            'type' => 'video',
        ]))->assertOk();

        $this->assertEquals([$wanted->id], $this->resourceIds($response));
        $response->assertViewHas('keyword', '运动会')
            ->assertViewHas('selectedTag', '精选')
            ->assertViewHas('type', 'video');
    }

    public function test_media_index_switches_to_photos_only_when_a_filter_is_non_blank(): void
    {
        $this->gallery(['name' => '默认图库']);

        // 没有筛选条件时，保留“存在图库就默认图库模式”的偏好。
        $this->get(route('media.index'))
            ->assertOk()
            ->assertViewHas('viewMode', 'galleries');

        foreach ([['q' => '默认'], ['tag' => '默认'], ['type' => 'image']] as $filters) {
            $this->get(route('media.index', $filters))
                ->assertOk()
                ->assertViewHas('viewMode', 'photos');
        }

        // 纯空白不视为筛选条件。
        $this->get(route('media.index', ['q' => '   ']))
            ->assertOk()
            ->assertViewHas('viewMode', 'galleries');
    }

    public function test_zero_tag_survives_display_edit_and_exact_search_for_legacy_data(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $this->actingAs($admin);

        $resource = $this->resource([
            'title' => '零标签素材',
            'uploaded_by' => $admin->id,
            'tags' => ['campus', '0', 'photo'],
        ]);
        $gallery = $this->gallery([
            'name' => '零标签图库',
            'tags' => ['campus', '0', 'photo'],
        ]);

        // 标签 "0" 是合法值，不能被 array_filter 的默认真值判断丢弃。
        $this->assertSame(['campus', '0', 'photo'], $resource->tagList());
        $this->assertSame(['campus', '0', 'photo'], $gallery->tagList());

        // 素材详情仍把 0 渲染为可点击、可访问的精确标签链接。
        $this->get(route('media.show', $resource))->assertOk()
            ->assertSee('素材标签：0，按此标签精确筛选')
            ->assertSee(route('media.index', ['tag' => '0', 'view' => 'photos']));

        // 两个图库列表入口都实际渲染出 0 标签链接。
        foreach ([
            route('media.galleries.index'),
            route('media.index', ['view' => 'galleries']),
        ] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('图库标签：0，按此标签精确筛选')
                ->assertSee(route('media.galleries.index', ['tag' => '0']));
        }
        $this->get(route('media.galleries.show', $gallery))->assertOk()
            ->assertSee('图库标签：0，按此标签精确筛选')
            ->assertSee(route('media.galleries.index', ['tag' => '0']));

        // 原生编辑页的初始值保留 0；不修改直接保存不会静默清空该标签。
        $this->get(route('media.edit', $resource))->assertOk()
            ->assertSee('value="campus, 0, photo"', false);
        $this->put(route('media.update', $resource), [
            'title' => $resource->title,
            'description' => $resource->description,
            'tags' => implode(', ', $resource->tagList()),
        ])->assertRedirect(route('media.show', $resource));
        $this->assertSame(['campus', '0', 'photo'], $resource->fresh()->tagList());

        // tag=0 仍按精确标签命中素材与图库。
        $this->assertEquals(
            [$resource->id],
            $this->resourceIds($this->get(route('media.index', [
                'view' => 'photos', 'tag' => '0',
            ]))->assertOk())
        );
        $this->assertEquals(
            [$gallery->id],
            $this->galleryIds($this->get(route('media.galleries.index', [
                'tag' => '0',
            ]))->assertOk())
        );

        // 历史标量 JSON（"0"）以及超过当前 12 个上限的旧数据都必须能安全展示，
        // 且不得引入严格规范化异常或静默截断。
        DB::table($resource->getTable())->where('id', $resource->id)
            ->update(['tags' => json_encode('0')]);
        $resource->refresh();
        $this->assertSame(['0'], $resource->tagList());
        $this->get(route('media.show', $resource))->assertOk()
            ->assertSee('素材标签：0，按此标签精确筛选')
            ->assertSee(route('media.index', ['tag' => '0', 'view' => 'photos']));

        $overLimitGallery = $this->gallery(['name' => '历史超限图库', 'tags' => []]);
        $legacyTags = array_merge(['0'], array_map(fn (int $i) => 'legacy-'.$i, range(1, 12)));
        $this->storeRawTags($overLimitGallery, $legacyTags);
        $this->assertSame($legacyTags, $overLimitGallery->tagList());
        $this->get(route('media.galleries.index'))->assertOk()
            ->assertSee('legacy-12');
    }

    /* ---------------- 图库检索 ---------------- */

    public function test_gallery_search_treats_chinese_quotes_percent_underscore_and_backslash_literally(): void
    {
        $chinese = $this->gallery(['name' => '中文图库']);
        $quotes = $this->gallery(['name' => '引号"图库"']);
        $percent = $this->gallery(['name' => '比例100%']);
        $underscore = $this->gallery(['name' => '下划线_图库']);
        $backslash = $this->gallery(['name' => '路径\\图库']);

        $cases = [
            ['中文图库', $chinese],
            ['引号"图库"', $quotes],
            ['比例100%', $percent],
            ['下划线_图库', $underscore],
            ['路径\\图库', $backslash],
        ];

        foreach ($cases as [$keyword, $expected]) {
            $response = $this->get(route('media.galleries.index', ['q' => $keyword]))->assertOk();

            $this->assertEquals(
                [$expected->id],
                $this->galleryIds($response),
                "图库关键词 [{$keyword}] 未按字面量匹配。"
            );
        }
    }

    public function test_gallery_q_search_matches_decoded_tag_text_partials_not_json_escape_syntax(): void
    {
        // 图库名称均不含关键词，确保命中的是解码后的标签文本。
        $cjk = $this->gallery(['name' => '图库甲', 'tags' => ['校园风景']]);
        $rawCjk = $this->gallery(['name' => '图库乙', 'tags' => []]);
        $this->storeRawTags($rawCjk, ['校园风景']);
        // 该标签在 Eloquent 转义 JSON 中写作 \u6821\u56ed，但 q 不应匹配转义序列。
        $escapedUnicode = $this->gallery(['name' => '图库丙', 'tags' => ['校园']]);
        $ascii = $this->gallery(['name' => '图库丁', 'tags' => ['Seaside Beach']]);
        $percent = $this->gallery(['name' => '图库戊', 'tags' => ['完成100%']]);
        $underscore = $this->gallery(['name' => '图库己', 'tags' => ['file_name']]);
        $backslash = $this->gallery(['name' => '图库庚', 'tags' => ['C:\\media\\photo']]);
        $bang = $this->gallery(['name' => '图库辛', 'tags' => ['重点!标签']]);

        // 转义与原始两种 JSON 编码都能按解码后的子串命中。
        $this->assertEqualsCanonicalizing(
            [$cjk->id, $rawCjk->id, $escapedUnicode->id],
            $this->galleryIds($this->get(route('media.galleries.index', ['q' => '校园']))->assertOk())
        );

        // "u6821" 只是转义语法，不是真实标签文本。
        $this->assertEquals(
            [],
            $this->galleryIds($this->get(route('media.galleries.index', ['q' => 'u6821']))->assertOk())
        );

        $cases = [
            ['Beach', $ascii],
            ['beach', $ascii],
            ['100%', $percent],
            ['file_name', $underscore],
            ['\\media\\', $backslash],
            ['!标签', $bang],
        ];

        foreach ($cases as [$keyword, $expected]) {
            $response = $this->get(route('media.galleries.index', ['q' => $keyword]))->assertOk();

            $this->assertEquals(
                [$expected->id],
                $this->galleryIds($response),
                "图库 q [{$keyword}] 未按解码后的标签文本子串匹配。"
            );
        }

        // tag 参数保持精确、区分大小写：子串标签文本不会被 tag 命中，
        // 只有恰好等于 "校园" 的完整标签才命中。
        $this->assertEquals(
            [$escapedUnicode->id],
            $this->galleryIds($this->get(route('media.galleries.index', ['tag' => '校园']))->assertOk())
        );
        $this->assertEquals(
            [],
            $this->galleryIds($this->get(route('media.galleries.index', ['tag' => 'beach']))->assertOk())
        );
        $this->assertEquals(
            [$ascii->id],
            $this->galleryIds($this->get(route('media.galleries.index', ['tag' => 'Seaside Beach']))->assertOk())
        );
    }

    public function test_gallery_description_and_exact_tag_search_work_through_both_native_entries_and_management(): void
    {
        $gallery = $this->gallery([
            'name' => '春季活动',
            'description' => '开幕式与颁奖典礼',
            'tags' => ['校园', '精选'],
        ]);
        // 名称含有“精选”，但标签只有“运动会”；tag=精选 不应命中。
        $this->gallery([
            'name' => '校园精选',
            'description' => '另一段描述',
            'tags' => ['运动会'],
        ]);
        $hidden = $this->gallery([
            'name' => '隐藏图库',
            'description' => '开幕式与颁奖典礼',
            'tags' => ['精选'],
            'is_visible' => false,
        ]);

        $embedded = $this->get(route('media.index', [
            'view' => 'galleries', 'q' => '颁奖', 'tag' => '精选',
        ]))->assertOk();
        $this->assertEquals([$gallery->id], $this->galleryIds($embedded));
        $embedded->assertViewHas('keyword', '颁奖')
            ->assertViewHas('selectedTag', '精选');

        $native = $this->get(route('media.galleries.index', [
            'q' => '颁奖', 'tag' => '精选',
        ]))->assertOk();
        $this->assertEquals([$gallery->id], $this->galleryIds($native));
        $native->assertViewHas('keyword', '颁奖')
            ->assertViewHas('selectedTag', '精选');

        // 精确标签且隐藏图库不出现在原生列表。
        $tagOnly = $this->get(route('media.galleries.index', ['tag' => '精选']))->assertOk();
        $this->assertEquals([$gallery->id], $this->galleryIds($tagOnly));

        // 管理端沿用相同 q/tag 语义，但保留其可见全部图库的行为。
        $managed = $this->managementGet('galleries?q='.urlencode('颁奖').'&tag='.urlencode('精选'))
            ->assertOk();
        $managedIds = collect($managed->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$gallery->id, $hidden->id], $managedIds);
    }

    /* ---------------- JSON 编码兼容 ---------------- */

    /**
     * Eloquent 会以转义 Unicode 写入 JSON，而历史数据可能保存原始 Unicode。
     * 两种合法编码都必须能被 q 的完整标签与 tag 精确筛选命中，
     * 包括 emoji 与 % / _ / 引号 / 反斜杠等 LIKE 元字符。
     */
    public function test_exact_tag_search_matches_escaped_and_raw_unicode_json_encodings(): void
    {
        $tags = ['精选', '笑脸😀', '引号"标签"', '完成100%', '下划线_标签', '路径\\标签'];

        $escapedResource = $this->resource(['title' => '转义编码素材', 'tags' => $tags]);
        $rawResource = $this->resource(['title' => '原始编码素材', 'tags' => []]);
        $this->storeRawTags($rawResource, $tags);

        $escapedGallery = $this->gallery(['name' => '转义编码图库', 'tags' => $tags]);
        $rawGallery = $this->gallery(['name' => '原始编码图库', 'tags' => []]);
        $this->storeRawTags($rawGallery, $tags);

        foreach ($tags as $tag) {
            $resourceIds = [$escapedResource->id, $rawResource->id];
            $galleryIds = [$escapedGallery->id, $rawGallery->id];

            $this->assertEqualsCanonicalizing(
                $resourceIds,
                $this->resourceIds($this->get(route('media.index', [
                    'view' => 'photos', 'tag' => $tag,
                ]))->assertOk()),
                "资源 tag [{$tag}] 未同时匹配两种 JSON 编码。"
            );

            $this->assertEqualsCanonicalizing(
                $resourceIds,
                $this->resourceIds($this->get(route('media.index', [
                    'view' => 'photos', 'q' => $tag,
                ]))->assertOk()),
                "资源 q [{$tag}] 未按完整标签匹配。"
            );

            $this->assertEqualsCanonicalizing(
                $galleryIds,
                $this->galleryIds($this->get(route('media.galleries.index', [
                    'tag' => $tag,
                ]))->assertOk()),
                "图库 tag [{$tag}] 未同时匹配两种 JSON 编码。"
            );

            $this->assertEqualsCanonicalizing(
                $galleryIds,
                $this->galleryIds($this->get(route('media.galleries.index', [
                    'q' => $tag,
                ]))->assertOk()),
                "图库 q [{$tag}] 未按完整标签匹配。"
            );

            $managed = $this->managementGet('resources?tag='.urlencode($tag))->assertOk();
            $this->assertEqualsCanonicalizing(
                $resourceIds,
                collect($managed->json('data'))->pluck('id')->all(),
                "管理 API tag [{$tag}] 未同时匹配两种 JSON 编码。"
            );
        }
    }

    /* ---------------- 可见性 ---------------- */

    public function test_normal_users_never_see_archived_or_missing_media_and_gallery_counts_exclude_them(): void
    {
        $gallery = $this->gallery(['name' => '可见图库']);
        $active = $this->resource([
            'title' => '正常素材', 'gallery_id' => $gallery->id,
        ]);
        $archived = $this->resource([
            'title' => '归档素材', 'gallery_id' => $gallery->id, 'status' => 'archived',
        ]);
        $this->resource([
            'title' => '丢失素材', 'gallery_id' => $gallery->id, 'index_status' => 'missing',
        ]);

        $user = User::factory()->create();
        $this->actingAs($user);

        $show = $this->get(route('media.galleries.show', $gallery))->assertOk();
        $this->assertEquals([$active->id], $this->resourceIds($show));

        $photos = $this->get(route('media.index', ['view' => 'photos']))->assertOk();
        $this->assertEquals([$active->id], $this->resourceIds($photos));

        foreach ([
            $this->get(route('media.index', ['view' => 'galleries']))->assertOk(),
            $this->get(route('media.galleries.index'))->assertOk(),
        ] as $response) {
            $card = $response->viewData('galleries')->getCollection()->firstWhere('id', $gallery->id);
            $this->assertNotNull($card);
            $this->assertSame(1, $card->media_resources_count);
        }

        // 管理员仍可通过 status=archived 查看归档素材（权限行为保持不变）。
        $admin = User::factory()->systemAdmin()->create();
        $adminShow = $this->actingAs($admin)->get(route('media.galleries.show', [
            'gallery' => $gallery, 'status' => 'archived',
        ]))->assertOk();
        $this->assertEquals([$archived->id], $this->resourceIds($adminShow));
    }

    /* ---------------- 管理 API ---------------- */

    public function test_management_resources_filter_by_exact_tag_type_and_status(): void
    {
        $wanted = $this->resource([
            'title' => '普通素材', 'tags' => ['精选'], 'type' => 'video', 'status' => 'archived',
        ]);
        $titleOnly = $this->resource([
            'title' => '精选专题', 'tags' => ['其他'], 'type' => 'video', 'status' => 'archived',
        ]);
        $taggedPhoto = $this->resource([
            'title' => '普通照片', 'tags' => ['精选'], 'type' => 'image', 'status' => 'archived',
        ]);
        $taggedVideo = $this->resource([
            'title' => '普通视频', 'tags' => ['精选'], 'type' => 'video', 'status' => 'active',
        ]);

        $filtered = $this->managementGet(
            'resources?tag='.urlencode('精选').'&type=video&status=archived'
        )->assertOk();
        $this->assertEquals([$wanted->id], collect($filtered->json('data'))->pluck('id')->all());

        // q 匹配文本字段或完整标签，因此这里同时命中标题与标签；精确标签仍通过 tag 参数组合。
        $byKeyword = $this->managementGet('resources?q='.urlencode('精选'))->assertOk();
        $this->assertEqualsCanonicalizing(
            [$wanted->id, $titleOnly->id, $taggedPhoto->id, $taggedVideo->id],
            collect($byKeyword->json('data'))->pluck('id')->all()
        );
    }

    public function test_malformed_q_and_tag_arrays_are_ignored_without_server_errors(): void
    {
        $this->resource(['title' => '数组过滤素材', 'tags' => ['精选']]);
        $gallery = $this->gallery(['name' => '数组过滤图库', 'tags' => ['精选']]);

        // 原生媒体库（素材与图库两种视图）以及原生图库入口都必须忽略非字符串过滤值。
        $this->get(route('media.index', [
            'view' => 'photos', 'q' => ['数组'], 'tag' => ['精选'],
        ]))->assertOk();
        $this->get(route('media.index', [
            'view' => 'galleries', 'q' => ['数组'], 'tag' => ['精选'],
        ]))->assertOk();
        $this->get(route('media.galleries.index', [
            'q' => ['数组'], 'tag' => ['精选'],
        ]))->assertOk();
        $this->get(route('media.galleries.show', [
            'gallery' => $gallery, 'q' => ['数组'], 'tag' => ['精选'],
        ]))->assertOk();

        // 管理端两组列表接口同样不能因 q[] / tag[] 抛 TypeError 而 500。
        $malformed = http_build_query(['q' => ['数组'], 'tag' => ['精选']]);
        $this->managementGet('galleries?'.$malformed)->assertOk();
        $this->managementGet('resources?'.$malformed)->assertOk();
    }

    /* ---------------- 测试数据 ---------------- */

    private function managementGet(string $path)
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->managementToken)
            ->getJson('/api/management/v1/'.$path);
    }

    public function test_login_returns_to_viewer_with_download_menu_and_filtered_list_context(): void
    {
        $photo = $this->resource();
        $reader = User::factory()->create();
        $list = '/media?view=photos&type=image';
        $this->post(route('login'), [
            'email' => $reader->email, 'password' => 'test-only-password',
            'media_id' => $photo->id, 'return_to' => $list, 'intent' => 'download',
        ])->assertRedirect(route('media.show', ['resource' => $photo, 'return_to' => $list]).'#download');
    }

    public function test_home_without_public_trailers_still_has_library_and_guide(): void
    {
        config(['showcase' => []]);
        $this->get('/')->assertOk()->assertDontSee('<video', false)->assertSee('校园网激活')
            ->assertSee(route('media.index', ['view' => 'photos']));
    }

    public function test_cinema_uses_public_trailers_and_only_browsable_story_covers(): void
    {
        $gallery = $this->gallery(['name' => '可公开专题', 'tags' => ['摄影手记']]);
        $private = $this->gallery(['name' => '隐藏专题', 'is_visible' => false]);
        $this->resource(['gallery_id' => $private->id, 'has_thumb' => true]);
        $photo = $this->resource(['gallery_id' => $gallery->id, 'has_thumb' => true]);
        $this->get('/')->assertOk()->assertSee('showcase/0.mp4')->assertSee('可公开专题')
            ->assertSee(route('media.thumb', $photo))->assertDontSee('隐藏专题')
            ->assertDontSee(route('media.preview', $photo))->assertDontSee('name="q"', false);

        config(['visionsy.media.guest_browse' => false]);
        $this->get('/')->assertOk()->assertDontSee('可公开专题')->assertDontSee(route('media.thumb', $photo));
    }

    public function test_activity_names_only_match_visible_galleries_in_the_public_library(): void
    {
        $gallery = $this->gallery(['name' => '校庆%_现场']);
        $hidden = $this->gallery(['name' => '校庆%_后台', 'is_visible' => false]);
        $photo = $this->resource(['gallery_id' => $gallery->id]);
        $this->resource(['gallery_id' => $hidden->id]);
        $this->resource(['gallery_id' => $this->gallery(['name' => '校庆幕后'])->id]);
        $response = $this->get(route('media.index', ['view' => 'photos', 'q' => '校庆%_']))->assertOk();
        $this->assertSame([$photo->id], $this->resourceIds($response));
    }

    public function test_filmstrip_respects_gallery_scope_sort_and_page_boundaries(): void
    {
        $gallery = $this->gallery();
        $outside = $this->resource(['title' => '其他活动']);
        $this->resource(['gallery_id' => $gallery->id, 'index_status' => 'missing']);
        $this->resource(['gallery_id' => $gallery->id, 'status' => 'archived']);
        $this->resource(['gallery_id' => $gallery->id, 'title' => '跳过']);
        for ($i = 25; $i >= 1; $i--) {
            $photos[$i] = $this->resource(['gallery_id' => $gallery->id, 'title' => '操场'.$i,
                'shot_date' => sprintf('2026-05-%02d', $i)]);
        }
        $url = route('media.galleries.show', ['gallery' => $gallery, 'q' => '操场', 'sort' => 'shot'], false);
        $response = $this->get(route('media.show', ['resource' => $photos[2], 'return_to' => $url]))->assertOk();
        $strip = collect($response->viewData('strip'));
        $this->assertCount(25, $strip);
        $next = $strip->firstWhere('delta', 1);
        $this->assertSame('操场1', $next['title']);
        $last = $this->get($next['url'])->assertOk();
        $this->assertStringContainsString('page=2', $last->viewData('returnTo'));
        $this->assertSame('操场2', collect($last->viewData('strip'))->firstWhere('delta', -1)['title']);
        $this->assertSame([], $this->get(route('media.show', ['resource' => $outside,
            'return_to' => $url]))->assertOk()->viewData('strip'));
    }

    public function test_member_portfolio_cannot_be_retargeted_or_expose_hidden_and_missing_work(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->resource(['uploaded_by' => $me->id, 'title' => '本人投稿']);
        $this->resource(['uploaded_by' => $other->id, 'title' => '其他投稿']);
        $this->resource(['uploaded_by' => $me->id, 'title' => '隐藏投稿',
            'gallery_id' => $this->gallery(['is_visible' => false])->id]);
        $this->resource(['uploaded_by' => $me->id, 'index_status' => 'missing']);
        $this->resource(['uploaded_by' => $me->id, 'status' => 'archived']);
        $url = '/media?view=photos&mine=1&uploaded_by='.$other->id;
        $this->assertSame([], $this->resourceIds($this->get($url)->assertOk()));
        $dashboard = $this->actingAs($me)->get('/dashboard')->assertOk();
        $this->assertSame([$mine->id], $dashboard->viewData('submissions')->pluck('id')->all());
        $this->assertSame([$mine->id], $this->resourceIds($this->get($url)->assertOk()));
    }

    private function gallery(array $attributes = []): MediaGallery
    {
        return MediaGallery::create(array_merge([
            'storage_source_id' => $this->source->id,
            'relative_path' => 'gallery-'.bin2hex(random_bytes(6)),
            'name' => '图库',
            'is_managed' => false,
            'is_visible' => true,
            'scan_status' => 'completed',
        ], $attributes));
    }

    private function resource(array $attributes = []): MediaResource
    {
        return MediaResource::create(array_merge([
            'title' => '素材',
            'type' => 'image',
            'status' => 'active',
            'index_status' => 'active',
            'original_name' => 'photo.jpg',
            'original_ext' => 'jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 1,
            'checksum_sha256' => hash('sha256', bin2hex(random_bytes(16))),
            'storage_dir' => 'resource-'.bin2hex(random_bytes(8)),
            'storage_source_id' => $this->source->id,
        ], $attributes));
    }

    /** 测试夹具：直接写入 tags 列，模拟历史数据中的原始 Unicode JSON 编码。 */
    private function storeRawTags(MediaGallery|MediaResource $model, array $tags): void
    {
        DB::table($model->getTable())
            ->where('id', $model->id)
            ->update(['tags' => json_encode($tags, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);

        $model->refresh();
    }

    private function resourceIds($response): array
    {
        return $response->viewData('resources')->getCollection()->pluck('id')->all();
    }

    private function galleryIds($response): array
    {
        return $response->viewData('galleries')->getCollection()->pluck('id')->all();
    }
}
