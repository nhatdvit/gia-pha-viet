@props(['href', 'label', 'icon' => 'bi-plus-lg'])
{{-- Nút hành động chính: ở đầu trang (≥ md) và FAB (mobile). --}}
<a href="{{ $href }}" class="btn btn-primary d-none d-md-inline-flex align-items-center gap-2"><i class="bi {{ $icon }}"></i>{{ $label }}</a>
<a href="{{ $href }}" class="btn btn-primary nh-fab d-md-none" aria-label="{{ $label }}"><i class="bi {{ $icon }}"></i></a>