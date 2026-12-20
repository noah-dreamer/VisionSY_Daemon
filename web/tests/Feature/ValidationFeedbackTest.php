<?php

namespace Tests\Feature;

use App\Models\ManagementApiKey;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * 用户可见的校验失败提示必须是可直接行动的中文，而不是 validation.xxx 键，
 * 也不应暴露 tags.0 这类技术下标。
 */
class ValidationFeedbackTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array<int, string>>
     */
    private function messagesFor(array $data, array $rules): array
    {
        $validator = Validator::make($data, $rules);

        $this->assertTrue($validator->fails(), '期望校验失败，但实际通过了。');

        $messages = $validator->errors()->messages();

        foreach ($messages as $field => $fieldMessages) {
            foreach ($fieldMessages as $message) {
                $this->assertStringNotContainsString(
                    'validation.',
                    $message,
                    "字段 {$field} 的提示暴露了翻译键：{$message}"
                );
                $this->assertMatchesRegularExpression(
                    '/[\x{4e00}-\x{9fa5}]/u',
                    $message,
                    "字段 {$field} 的提示不是中文：{$message}"
                );
            }
        }

        return $messages;
    }

    /**
     * @param  array<string, array<int, string>>  $messages
     * @param  array<int, string>  $fragments
     */
    private function assertMessageContains(array $messages, string $field, array $fragments): void
    {
        $this->assertArrayHasKey($field, $messages, "缺少字段 {$field} 的校验提示。");

        $message = implode(' ', $messages[$field]);

        foreach ($fragments as $fragment) {
            $this->assertStringContainsString($fragment, $message, "提示「{$message}」缺少「{$fragment}」。");
        }
    }

    public function test_invalid_type_overlong_value_tag_array_and_email_have_human_chinese_messages(): void
    {
        $messages = $this->messagesFor([
            'title' => ['数组不是字符串'],
            'description' => str_repeat('描', 2001),
            'tags' => array_fill(0, 13, '标签'),
            'email' => 'not-an-email',
            'status' => 'unknown-status',
        ], [
            'title' => ['string'],
            'description' => ['string', 'max:2000'],
            'tags' => ['array', 'max:12'],
            'tags.*' => ['string', 'max:80'],
            'email' => ['email'],
            'status' => ['in:active,archived'],
        ]);

        // 类型错误
        $this->assertMessageContains($messages, 'title', ['标题', '字符串']);

        // 超长
        $this->assertMessageContains($messages, 'description', ['描述', '2000']);

        // 标签数组数量超限
        $this->assertMessageContains($messages, 'tags', ['标签', '12']);

        // 邮箱格式错误
        $this->assertMessageContains($messages, 'email', ['邮箱', '有效']);

        // 枚举值错误
        $this->assertMessageContains($messages, 'status', ['状态', '无效']);
    }

    public function test_tag_items_use_friendly_label_instead_of_dynamic_index_key(): void
    {
        $messages = $this->messagesFor([
            'tags' => [str_repeat('标', 81)],
        ], [
            'tags' => ['array'],
            'tags.*' => ['string', 'max:80'],
        ]);

        $this->assertMessageContains($messages, 'tags.0', ['标签项', '80']);

        $message = implode(' ', $messages['tags.0']);
        $this->assertStringNotContainsString('tags.0', $message);
        $this->assertStringNotContainsString('tags', $message);

        // 非字符串的标签项同样应指向“标签项”。
        $nested = $this->messagesFor([
            'tags' => [['不是字符串']],
        ], [
            'tags' => ['array'],
            'tags.*' => ['string'],
        ]);

        $this->assertMessageContains($nested, 'tags.0', ['标签项', '字符串']);
        $this->assertStringNotContainsString('tags.0', implode(' ', $nested['tags.0']));
    }

    public function test_common_rule_translations_are_complete_and_speak_about_form_fields(): void
    {
        $cases = [
            'required' => [[], ['title' => ['required']], ['标题', '不能为空']],
            'required_if' => [['role' => 'system_admin'], ['real_name' => ['required_if:role,system_admin']], ['真实姓名', '不能为空']],
            'required_without' => [[], ['display_name' => ['required_without:email']], ['显示名', '邮箱']],
            'array' => [['tags' => '不是数组'], ['tags' => ['array']], ['标签', '数组']],
            'digits' => [['code' => '12ab'], ['code' => ['digits:6']], ['验证码', '6']],
            'integer' => [['user_group_id' => 'abc'], ['user_group_id' => ['integer']], ['用户组', '整数']],
            'numeric' => [['port' => 'abc'], ['port' => ['numeric']], ['端口', '数字']],
            'boolean' => [['status' => 'maybe'], ['status' => ['boolean']], ['状态', '是或否']],
            'date' => [['event_started_at' => 'not-a-date'], ['event_started_at' => ['date']], ['开始日期', '日期']],
            'after' => [['event_started_at' => '2025-01-10', 'event_ended_at' => '2025-01-09'], ['event_ended_at' => ['after:event_started_at']], ['结束日期', '晚于']],
            'after_or_equal' => [['event_started_at' => '2025-01-10', 'event_ended_at' => '2025-01-09'], ['event_ended_at' => ['after_or_equal:event_started_at']], ['结束日期', '晚于或等于']],
            'before_or_equal' => [['event_started_at' => '2025-01-10', 'event_ended_at' => '2025-01-09'], ['event_started_at' => ['before_or_equal:event_ended_at']], ['开始日期', '早于或等于']],
            'confirmed' => [['password' => 'New-test-password'], ['password' => ['confirmed']], ['密码', '确认']],
            'regex' => [['ip_restriction' => 'abc'], ['ip_restriction' => ['regex:/^[0-9.]+$/']], ['允许访问的IP', '格式']],
            'url' => [['host' => 'not a url'], ['host' => ['url']], ['服务器地址', '网址']],
            'in' => [['role' => 'owner'], ['role' => ['in:system_admin,normal_user']], ['角色', '无效']],
            'ip' => [['host' => 'not-an-ip'], ['host' => ['ip']], ['服务器地址', 'IP']],
            'ipv4' => [['host' => '::1'], ['host' => ['ipv4']], ['服务器地址', 'IPv4']],
            'ipv6' => [['host' => '127.0.0.1'], ['host' => ['ipv6']], ['服务器地址', 'IPv6']],
            'image' => [['file' => UploadedFile::fake()->create('note.txt', 1)], ['file' => ['image']], ['文件', '图片']],
        ];

        foreach ($cases as $rule => [$data, $rules, $fragments]) {
            $messages = $this->messagesFor($data, $rules);
            $field = array_key_first($rules);
            $this->assertMessageContains($messages, $field, $fragments);
        }
    }

    public function test_string_numeric_array_and_file_size_limits_are_translated(): void
    {
        $cases = [
            'min.string' => [['title' => 'ab'], ['title' => ['min:3']], 'title', ['标题', '3', '字符']],
            'max.string' => [['title' => str_repeat('长', 51)], ['title' => ['max:50']], 'title', ['标题', '50', '字符']],
            'min.numeric' => [['port' => 1], ['port' => ['numeric', 'min:10']], 'port', ['端口', '10']],
            'max.numeric' => [['port' => 70000], ['port' => ['numeric', 'max:65535']], 'port', ['端口', '65535']],
            'between.string' => [['title' => 'ab'], ['title' => ['between:3,5']], 'title', ['标题', '3', '5', '字符']],
            'between.numeric' => [['port' => 100], ['port' => ['numeric', 'between:1,10']], 'port', ['端口', '1', '10']],
            'size.string' => [['title' => 'ab'], ['title' => ['size:5']], 'title', ['标题', '5', '字符']],
            'min.array' => [['tags' => []], ['tags' => ['array', 'min:1']], 'tags', ['标签', '1', '项']],
            'max.array' => [['tags' => ['a', 'b']], ['tags' => ['array', 'max:1']], 'tags', ['标签', '1', '项']],
            'size.array' => [['tags' => ['a', 'b']], ['tags' => ['array', 'size:3']], 'tags', ['标签', '3', '项']],
        ];

        foreach ($cases as $rule => [$data, $rules, $field, $fragments]) {
            $messages = $this->messagesFor($data, $rules);
            $this->assertMessageContains($messages, $field, $fragments);
        }

        // 文件大小参数是 KB，提示必须明确标注 KB，而不是笼统的“大小”。
        $fileMessages = $this->messagesFor([
            'file' => UploadedFile::fake()->create('large.pdf', 2048),
        ], [
            'file' => ['file', 'max:1024'],
        ]);

        $this->assertMessageContains($fileMessages, 'file', ['文件', '1024', 'KB']);
    }

    public function test_unique_and_exists_rules_name_the_field_in_chinese(): void
    {
        $existing = User::factory()->create(['email' => 'taken@example.com']);

        $unique = $this->messagesFor(
            ['email' => $existing->email],
            ['email' => ['unique:users,email']]
        );
        $this->assertMessageContains($unique, 'email', ['邮箱', '已存在']);

        $exists = $this->messagesFor(
            ['user_group_id' => 999999],
            ['user_group_id' => ['exists:user_groups,id']]
        );
        $this->assertMessageContains($exists, 'user_group_id', ['用户组', '无效']);
    }

    public function test_management_api_returns_actionable_chinese_validation_errors(): void
    {
        $owner = User::factory()->systemAdmin()->create();
        $token = ManagementApiKey::issue($owner, 'validation feedback')['token'];

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->json('POST', '/api/management/v1/users', [
                'email' => 'not-an-email',
                'display_name' => str_repeat('名', 51),
                'role' => 'not-a-role',
                'status' => 'not-a-status',
                'user_group_id' => 'not-an-integer',
                'password' => 'short',
            ]);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'email', 'display_name', 'role', 'status', 'user_group_id', 'password',
        ]);

        $errors = $response->json('errors');
        $this->assertMessageContains($errors, 'email', ['邮箱', '有效']);
        $this->assertMessageContains($errors, 'display_name', ['显示名', '50']);
        $this->assertMessageContains($errors, 'role', ['角色', '无效']);
        $this->assertMessageContains($errors, 'status', ['状态', '无效']);
        $this->assertMessageContains($errors, 'user_group_id', ['用户组', '整数']);
        $this->assertMessageContains($errors, 'password', ['密码', '8']);

        foreach ($errors as $field => $fieldMessages) {
            foreach ($fieldMessages as $message) {
                $this->assertStringNotContainsString('validation.', $message, "{$field}: {$message}");
            }
        }
    }

    public function test_management_resource_tag_validation_does_not_expose_index_keys(): void
    {
        $owner = User::factory()->systemAdmin()->create();
        $token = ManagementApiKey::issue($owner, 'validation feedback')['token'];

        $root = storage_path('app/validation-feedback');
        if (! is_dir($root)) {
            mkdir($root, 0775, true);
        }

        $source = MediaStorageSource::create([
            'name' => '校验测试目录',
            'driver' => 'local',
            'root_path' => $root,
            'is_enabled' => true,
            'is_read_only' => false,
            'created_by' => $owner->id,
        ]);

        $gallery = MediaGallery::create([
            'name' => '校验测试图库',
            'storage_source_id' => $source->id,
            'relative_path' => 'validation-feedback',
        ]);

        $resource = MediaResource::create([
            'title' => '校验测试素材',
            'original_name' => 'test.jpg',
            'original_ext' => 'jpg',
            'type' => 'image',
            'mime' => 'image/jpeg',
            'size_bytes' => 1,
            'checksum_sha256' => str_repeat('b', 64),
            'uploaded_by' => $owner->id,
            'storage_dir' => 'validation-feedback',
            'storage_source_id' => $source->id,
            'gallery_id' => $gallery->id,
            'relative_path' => 'test.jpg',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->json('PUT', '/api/management/v1/resources/'.$resource->id, [
                'title' => '校验测试素材',
                'tags' => [str_repeat('标', 81)],
                'status' => 'active',
            ]);

        $response->assertUnprocessable();
        $errors = $response->json('errors');
        $this->assertArrayHasKey('tags.0', $errors, '标签项错误应以 tags.0 为字段键返回。');

        $message = implode(' ', $errors['tags.0']);
        $this->assertStringContainsString('标签项', $message);
        $this->assertStringContainsString('80', $message);
        $this->assertStringNotContainsString('tags.0', $message);
        $this->assertStringNotContainsString('validation.', $message);
    }
}
