<?php

namespace Tests\Unit;

use App\Support\TagList;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TagListTest extends TestCase
{
    public function test_null_and_empty_values_return_null(): void
    {
        $this->assertNull(TagList::normalize(null));
        $this->assertNull(TagList::normalize(''));
        $this->assertNull(TagList::normalize(" \t\r\n\u{3000}"));
        $this->assertNull(TagList::normalize([]));
        $this->assertNull(TagList::normalize(['', '   ', "\u{3000}"]));
        $this->assertNull(TagList::normalize('，；,;'));
    }

    public function test_string_splits_english_and_chinese_separators(): void
    {
        $result = TagList::normalize("风景，人像；活动;旅行\n校园");

        $this->assertSame(['风景', '人像', '活动', '旅行', '校园'], $result);
    }

    public function test_string_splits_crlf_and_trims_unicode_whitespace(): void
    {
        $result = TagList::normalize("\u{3000}风景\u{3000}\r\n\t人像\u{00A0}");

        $this->assertSame(['风景', '人像'], $result);
    }

    public function test_array_items_are_trimmed_but_not_split(): void
    {
        $result = TagList::normalize(['  a,b  ', 'c;d']);

        $this->assertSame(['a,b', 'c;d'], $result);
        $this->assertSame(["校园\n活动"], TagList::normalize(["校园\n活动"]));
    }

    public function test_zero_string_is_kept_as_a_valid_tag(): void
    {
        $this->assertSame(['0'], TagList::normalize('0'));
        $this->assertSame(['0', '1'], TagList::normalize(' 0 , 1 '));
        $this->assertSame(['0'], TagList::normalize(['0']));
        $this->assertSame(['0', 'a'], TagList::normalize(['', '0', 'a']));
    }

    public function test_exact_duplicates_are_removed_and_order_is_preserved(): void
    {
        $this->assertSame(['a', 'A', 'b'], TagList::normalize('a,A,a,b,A'));
        $this->assertSame(['风景', '人像'], TagList::normalize(['风景', ' 风景 ', '人像', '风景']));
    }

    public function test_case_is_preserved_without_case_folding(): void
    {
        $this->assertSame(['Photo', 'photo'], TagList::normalize('Photo,photo'));
    }

    public function test_exactly_twelve_unique_tags_are_allowed(): void
    {
        $tags = array_map(fn (int $i) => "标签{$i}", range(1, 12));

        $this->assertSame($tags, TagList::normalize($tags));
        $this->assertSame($tags, TagList::normalize(implode(',', $tags)));
    }

    public function test_more_than_twelve_unique_tags_throws_without_truncation(): void
    {
        $tags = array_map(fn (int $i) => "标签{$i}", range(1, 13));

        try {
            TagList::normalize($tags);
            $this->fail('13 个标签应抛出 ValidationException，而不是静默截断。');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tags', $exception->errors());
            $this->assertStringContainsString('12', $exception->errors()['tags'][0]);
        }
    }

    public function test_duplicates_do_not_count_toward_the_twelve_tag_limit(): void
    {
        $raw = [];
        foreach (range(1, 12) as $i) {
            $raw[] = "标签{$i}";
            $raw[] = "标签{$i}";
        }

        $result = TagList::normalize($raw);

        $this->assertCount(12, $result);
        $this->assertSame('标签1', $result[0]);
        $this->assertSame('标签12', $result[11]);
    }

    public function test_eighty_emoji_characters_are_allowed(): void
    {
        $tag = str_repeat('😀', 80);

        $this->assertSame([$tag], TagList::normalize($tag));
    }

    public function test_eighty_one_emoji_characters_throw_instead_of_truncating(): void
    {
        $tag = str_repeat('😀', 81);

        try {
            TagList::normalize($tag);
            $this->fail('81 个字符的标签应抛出 ValidationException，而不是静默截断。');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tags', $exception->errors());
            $this->assertStringContainsString('80', $exception->errors()['tags'][0]);
        }
    }

    public function test_oversized_tag_in_array_throws_instead_of_truncating(): void
    {
        try {
            TagList::normalize(['正常标签', str_repeat('长', 81)]);
            $this->fail('超长标签应抛出 ValidationException，而不是静默截断。');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tags', $exception->errors());
            $this->assertStringContainsString('80', $exception->errors()['tags'][0]);
        }
    }

    public function test_null_array_items_are_treated_as_blank_and_dropped(): void
    {
        $this->assertSame(['有效', '0'], TagList::normalize(['有效', null, '  ', null, '0']));
        $this->assertNull(TagList::normalize(['', null, '  ']));
    }

    public function test_non_string_array_items_are_rejected(): void
    {
        foreach ([['有效', 123], ['有效', ['嵌套']], ['有效', true], ['有效', false]] as $value) {
            try {
                TagList::normalize($value);
                $this->fail('非文本标签项应抛出 ValidationException。');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('tags', $exception->errors());
            }
        }
    }

    public function test_unsupported_scalar_and_object_types_are_rejected(): void
    {
        foreach ([123, 1.5, true, false, new \stdClass] as $value) {
            try {
                TagList::normalize($value);
                $this->fail('不支持的标签类型应抛出 ValidationException。');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('tags', $exception->errors());
            }
        }
    }
}
