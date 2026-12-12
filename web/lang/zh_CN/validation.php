<?php

/*
|--------------------------------------------------------------------------
| 校验错误提示（简体中文）
|--------------------------------------------------------------------------
|
| 本文件为应用自行维护的 Laravel 校验提示。属性名与后台/管理 API 的实际
| 表单字段一一对应，确保 422 响应展示的是可直接指导用户修正的中文文案，
| 而不是 validation.xxx 之类的翻译键。
|
*/

return [

    'required' => ':attribute不能为空。',
    'required_if' => '当:other为:value时，:attribute不能为空。',
    'required_without' => '当:values不存在时，:attribute不能为空。',
    // sometimes 是条件校验修饰符，本身不会产生错误；保留文案以防被显式引用。
    'sometimes' => ':attribute为可选项。',

    'string' => ':attribute必须是字符串。',
    'array' => ':attribute必须是数组。',
    'digits' => ':attribute必须是:digits位数字。',
    'email' => ':attribute必须是有效的邮箱地址。',
    'unique' => ':attribute已存在，请使用其他值。',
    'exists' => '所选的:attribute无效。',
    'in' => '所选的:attribute无效。',

    'integer' => ':attribute必须是整数。',
    'numeric' => ':attribute必须是数字。',
    'boolean' => ':attribute只能为是或否。',

    'date' => ':attribute必须是有效的日期。',
    'after' => ':attribute必须晚于:date。',
    'after_or_equal' => ':attribute必须晚于或等于:date。',
    'before_or_equal' => ':attribute必须早于或等于:date。',

    'confirmed' => ':attribute与确认值不匹配。',
    'regex' => ':attribute格式不正确。',
    'url' => ':attribute必须是有效的网址。',

    'ip' => ':attribute必须是有效的IP地址。',
    'ipv4' => ':attribute必须是有效的IPv4地址。',
    'ipv6' => ':attribute必须是有效的IPv6地址。',

    'file' => ':attribute必须是文件。',
    'image' => ':attribute必须是图片。',
    'mimes' => ':attribute必须是以下类型的文件：:values。',
    'mimetypes' => ':attribute的文件类型必须为：:values。',
    'dimensions' => ':attribute的图片尺寸不符合要求。',

    'min' => [
        'array' => ':attribute至少需要:min项。',
        'file' => ':attribute不能小于:min KB。',
        'numeric' => ':attribute不能小于:min。',
        'string' => ':attribute不能少于:min个字符。',
    ],

    'max' => [
        'array' => ':attribute不能超过:max项。',
        'file' => ':attribute不能大于:max KB。',
        'numeric' => ':attribute不能大于:max。',
        'string' => ':attribute不能超过:max个字符。',
    ],

    'between' => [
        'array' => ':attribute必须包含:min到:max项。',
        'file' => ':attribute大小必须在:min到:max KB之间。',
        'numeric' => ':attribute必须在:min到:max之间。',
        'string' => ':attribute长度必须在:min到:max个字符之间。',
    ],

    'size' => [
        'array' => ':attribute必须包含:size项。',
        'file' => ':attribute大小必须为:size KB。',
        'numeric' => ':attribute必须等于:size。',
        'string' => ':attribute长度必须为:size个字符。',
    ],

    /*
    |--------------------------------------------------------------------------
    | 属性名称
    |--------------------------------------------------------------------------
    |
    | 使用后台与管理 API 的实际字段键，让提示语直接指向用户看到的表单项。
    | tags.* 使用通配符覆盖 tags.0、tags.1 等动态下标，避免暴露技术键名。
    |
    */

    'attributes' => [
        'title' => '标题',
        'description' => '描述',
        'tags' => '标签',
        'tags.*' => '标签项',
        'email' => '邮箱',
        'password' => '密码',
        'password_confirmation' => '确认密码',
        'display_name' => '显示名',
        'real_name' => '真实姓名',
        'role' => '角色',
        'status' => '状态',
        'user_group_id' => '用户组',
        'name' => '名称',
        'root_path' => '媒体目录路径',
        'driver' => '存储类型',
        'storage_source_id' => '媒体目录',
        'gallery_id' => '图库',
        'folder_name' => '目录名',
        'event_started_at' => '开始日期',
        'event_ended_at' => '结束日期',
        'cover_media_resource_id' => '图库封面',
        'file' => '文件',
        'recipient' => '收件邮箱',
        'host' => '服务器地址',
        'port' => '端口',
        'security' => '加密方式',
        'from_address' => '发件邮箱',
        'from_name' => '发件人名称',
        'download_limit_per_day' => '每日下载限额',
        'ip_restriction' => '允许访问的IP',
        'current_password' => '当前密码',
        'avatar' => '头像',
        'code' => '验证码',
    ],

];
