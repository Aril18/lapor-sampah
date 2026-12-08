<?php

return [
    'required' => '请填写:attribute。',
    'string' => ':attribute必须是文本。',
    'email' => '请输入有效的邮箱地址。',
    'boolean' => ':attribute必须为真或假。',
    'integer' => ':attribute必须是整数。',
    'numeric' => ':attribute必须是数字。',
    'image' => ':attribute必须是图片。',
    'mimes' => ':attribute必须是以下类型的文件：:values。',
    'uploaded' => ':attribute上传失败。请检查文件大小后重试。',
    'current_password' => '当前密码不正确。',
    'unique' => ':attribute已被使用。',
    'in' => '选择的:attribute无效。',
    'confirmed' => ':attribute的确认内容不一致。',
    'required_with' => '填写:values时，也必须填写:attribute。',
    'min' => [
        'string' => ':attribute至少需要:min个字符。',
        'numeric' => ':attribute不能小于:min。',
        'file' => ':attribute不能小于:min千字节。',
        'array' => ':attribute至少需要:min项。',
    ],
    'max' => [
        'string' => ':attribute不能超过:max个字符。',
        'file' => ':attribute不能超过:max千字节。',
        'numeric' => ':attribute不能大于:max。',
        'array' => ':attribute不能超过:max项。',
    ],
    'between' => [
        'numeric' => ':attribute必须介于:min和:max之间。',
        'string' => ':attribute必须为:min至:max个字符。',
    ],
    'attributes' => [
        'locale' => '语言', 'page' => '页码', 'q' => '搜索词',
        'sort' => '排序', 'status' => '状态', 'remove_avatar' => '删除照片',
        'email' => '电子邮箱', 'password' => '密码',
    ],
];
