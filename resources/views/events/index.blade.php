@extends('layouts.app')
@section('title', 'Sự kiện – '.config('app.name'))
@section('page-title', 'Sự kiện')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 gap-2">
    <div class="nh-segment flex-grow-1" role="tablist" aria-label="Chế độ xem">
        <a href="{{ route('events.index') }}" class="active"><i class="bi bi-list-ul"></i>Sắp tới</a>
        <a href="{{ route('events.calendar') }}" class=""><i class="bi bi-calendar3"></i>Lịch tháng</a>
    </div>
    @can('event.manage')
        <x-page-action :href="route('events.create')" label="Thêm sự kiện" />
    @endcan
</div>

@php $months = ['', 'Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12']; @endphp
@forelse ($items as $ym => $list)
    @php $first = $list->first()['date']; @endphp
    <h2 class="nh-section-title">{{ $months[$first->month] }} {{ $first->year }}</h2>
    <div class="nh-card mb-3">
        @foreach ($list as $o)
            @include('events._item', ['o' => $o])
        @endforeach
    </div>
@empty
    <x-empty-state title="Chưa có sự kiện nào trong 90 ngày tới" text="Giỗ của người đã mất sẽ tự xuất hiện khi hồ sơ có ngày giỗ (âm lịch)." />
@endforelse
@endsection
