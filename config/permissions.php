<?php

/*
 * Ma trận quyền – nguồn duy nhất cho Gate, Policy, giao diện và test.
 * ability => danh sách vai trò được phép. Tài khoản bị vô hiệu không có quyền nào.
 * Các quyền phụ thuộc đối tượng (sửa hồ sơ của chính mình, giao dịch đã xác nhận…) nằm ở Policy.
 */
return [
    'abilities' => [
        'member.view' => ['admin', 'member'],
        'member.manage' => ['admin'],
        'member.update-self' => ['admin', 'member'],
        'member.view-private' => ['admin'],
        'member.history' => ['admin'],

        'event.view' => ['admin', 'member'],
        'event.register' => ['admin', 'member'],
        'event.manage' => ['admin'],

        'fund.view' => ['admin'],
        'fund.manage' => ['admin'],

        'library.view' => ['admin', 'member'],
        'library.manage' => ['admin'],

        'post.view' => ['admin', 'member'],
        'post.manage' => ['admin'],

        'user.manage' => ['admin'],
        'audit.view' => ['admin'],
        'settings.manage' => ['admin'],
    ],

    'invitation_ttl_days' => 7,
];
