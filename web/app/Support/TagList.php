<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/**
 * 媒体标签的统一规范化入口。
 *
 * 图库与媒体上传必须共用这里的规则，避免不同入口出现静默截断、
 * 分隔符不一致或计数口径不同的情况。
 */
final class TagList
{
    public const MAX_TAGS = 12;

    public const MAX_TAG_LENGTH = 80;

    /** 英文逗号、中文逗号、英文分号、中文分号、换行。 */
    private const SEPARATOR_PATTERN = '/[,，;；\r\n]+/u';

    private const WHITESPACE_PATTERN = '/^[\s\p{Z}]+|[\s\p{Z}]+$/u';

    /**
     * 将用户提交的标签值规范化为去重后的字符串列表。
     *
     * 字符串会按分隔符拆分；数组只逐个去空白，不会拆分单个元素。
     * 任何超限或非法输入都会抛出带 tags 键的 ValidationException，
     * 绝不静默截断。
     *
     * @throws ValidationException
     */
    public static function normalize(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $candidates = preg_split(self::SEPARATOR_PATTERN, $value);

            if ($candidates === false) {
                throw ValidationException::withMessages([
                    'tags' => '标签内容无法解析，请检查后重试。',
                ]);
            }
        } elseif (is_array($value)) {
            $candidates = [];

            foreach ($value as $item) {
                // Laravel 的 ConvertEmptyStringsToNull 会把空数组项提前转为 null，
                // 这些空白项应与空字符串一样被忽略。
                if ($item === null) {
                    $candidates[] = '';

                    continue;
                }

                if (! is_string($item)) {
                    throw ValidationException::withMessages([
                        'tags' => '第 '.(count($candidates) + 1).' 个标签不是文本，请修改后重试。',
                    ]);
                }

                $candidates[] = $item;
            }
        } else {
            throw ValidationException::withMessages([
                'tags' => '标签格式不受支持，请传入文本或文本数组。',
            ]);
        }

        $tags = [];
        $position = 0;

        foreach ($candidates as $candidate) {
            $position++;
            $tag = self::trim($candidate);

            // 只过滤空字符串；合法的标签 "0" 必须保留。
            if ($tag === '') {
                continue;
            }

            if (mb_strlen($tag, 'UTF-8') > self::MAX_TAG_LENGTH) {
                throw ValidationException::withMessages([
                    'tags' => "第 {$position} 个标签超过 ".self::MAX_TAG_LENGTH.' 个字符，请缩短后重试。',
                ]);
            }

            // 精确去重（区分大小写），保留首次出现的顺序。
            if (! in_array($tag, $tags, true)) {
                $tags[] = $tag;
            }
        }

        if ($tags === []) {
            return null;
        }

        if (count($tags) > self::MAX_TAGS) {
            throw ValidationException::withMessages([
                'tags' => '标签最多 '.self::MAX_TAGS.' 个（去重后共 '.count($tags).' 个），请删除多余标签后重试。',
            ]);
        }

        return $tags;
    }

    private static function trim(string $value): string
    {
        return preg_replace(self::WHITESPACE_PATTERN, '', $value) ?? $value;
    }
}
