@props(['member', 'size' => 48])
@if ($member->avatar_path)
    <img src="{{ route('members.avatar', $member) }}?v={{ $member->updated_at?->timestamp }}" alt="Ảnh của {{ $member->full_name }}" loading="lazy"
         width="{{ $size }}" height="{{ $size }}" class="rounded-circle flex-shrink-0 border" style="object-fit: cover; width: {{ $size }}px; height: {{ $size }}px">
@else
    <span class="rounded-circle flex-shrink-0 d-inline-flex align-items-center justify-content-center text-white fw-semibold {{ $member->gender->value === 'female' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-secondary' }}"
          style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * 0.42) }}px; {{ $member->gender->value === 'female' ? 'background:#c98b93 !important;color:#fff !important' : '' }}" aria-hidden="true">{{ $member->initial() }}</span>
@endif