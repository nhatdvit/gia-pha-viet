@props(['title', 'text' => null])
<div class="text-center text-secondary py-5">
    <div class="h5 text-body">{{ $title }}</div>
    @if ($text)<p class="mb-3">{{ $text }}</p>@endif
    {{ $slot }}
</div>
