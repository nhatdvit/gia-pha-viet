<?php

/*
 * Điều hướng dùng chung cho sidebar (desktop), thanh tab dưới (mobile/tablet) và menu trượt.
 * primary = true: hiện trên thanh tab dưới (tối đa 4 mục). Thêm module = thêm một dòng.
 */
return [
    ['route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'bi-house-door', 'label' => 'Tổng quan', 'can' => null, 'primary' => true],
    ['route' => 'tree.index', 'match' => 'tree.*', 'icon' => 'bi-diagram-3', 'label' => 'Cây gia phả', 'short' => 'Cây', 'can' => 'member.view', 'primary' => true],
    ['route' => 'members.index', 'match' => 'members.*', 'icon' => 'bi-person-lines-fill', 'label' => 'Thành viên', 'can' => 'member.view', 'primary' => true],
    ['route' => 'events.index', 'match' => 'events.*', 'icon' => 'bi-calendar-event', 'label' => 'Sự kiện', 'can' => 'event.view', 'primary' => true],
    ['route' => 'posts.index', 'match' => 'posts.*', 'icon' => 'bi-megaphone', 'label' => 'Tin tức', 'can' => 'post.view', 'primary' => false],
    ['route' => 'library.index', 'match' => 'library.*', 'icon' => 'bi-folder2-open', 'label' => 'Thư viện', 'can' => 'library.view', 'primary' => false],
    ['route' => 'fund.index', 'match' => 'fund.*', 'icon' => 'bi-cash-coin', 'label' => 'Quỹ họ', 'can' => 'fund.view', 'primary' => false],
    ['route' => 'users.index', 'match' => 'users.*', 'icon' => 'bi-people', 'label' => 'Người dùng', 'short' => 'Người dùng', 'can' => 'user.manage', 'primary' => false],
    ['route' => 'audit.index', 'match' => 'audit.*', 'icon' => 'bi-journal-text', 'label' => 'Nhật ký hoạt động', 'short' => 'Nhật ký', 'can' => 'audit.view', 'primary' => false],
    ['route' => 'settings.clan', 'match' => 'settings.*', 'icon' => 'bi-gear', 'label' => 'Cài đặt dòng họ', 'short' => 'Cài đặt', 'can' => 'settings.manage', 'primary' => false],
];
