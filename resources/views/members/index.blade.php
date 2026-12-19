@extends('layouts.app')
@section('title', 'Thành viên – '.config('app.name'))
@section('page-title', 'Thành viên')

@section('content')
@php $hasFilter = $filters['generation'] || $filters['status'] || $filters['gender']; @endphp

<div class="d-flex justify-content-between align-items-center mb-2 mb-md-3 gap-2">
    <p class="text-secondary mb-0">{{ $members->total() }} thành viên</p>
    @can('member.manage')
        <div class="d-flex gap-2 align-items-center"><a href="{{ route('members.import') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2" aria-label="Nhập Excel"><i class="bi bi-file-earmark-spreadsheet"></i><span class="d-none d-md-inline">Nhập Excel</span></a><x-page-action :href="route('members.create')" label="Thêm thành viên" /></div>
    @endcan
</div>

<form method="GET" role="search">
    <div class="nh-searchbar">
        <div class="d-flex gap-2">
            <div class="nh-search flex-grow-1">
                <i class="bi bi-search"></i>
                <input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Tìm theo tên" aria-label="Tìm thành viên" enterkeyhint="search">
            </div>
            <button class="btn btn-outline-secondary position-relative flex-shrink-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#memberFilters" aria-controls="memberFilters" aria-label="Bộ lọc">
                <i class="bi bi-sliders"></i>
                @if ($hasFilter)<span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger rounded-circle"></span>@endif
            </button>
        </div>
    </div>

    {{-- Bộ lọc dạng bottom sheet --}}
    <div class="offcanvas offcanvas-bottom nh-sheet" tabindex="-1" id="memberFilters" aria-labelledby="memberFiltersTitle">
        <div class="nh-sheet__grab" aria-hidden="true"></div>
        <div class="offcanvas-header pb-0"><h2 class="offcanvas-title h5" id="memberFiltersTitle">Lọc thành viên</h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng"></button></div>
        <div class="offcanvas-body nh-filter-form">
            <div class="row g-3">
                <div class="col-12">
                    <label for="f-gen">Thế hệ</label>
                    <select id="f-gen" name="generation" class="form-select">
                        <option value="">Tất cả</option>
                        @foreach ($generations as $g)<option value="{{ $g }}" @selected($filters['generation'] === $g)>Đời {{ $g }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6">
                    <label for="f-status">Tình trạng</label>
                    <select id="f-status" name="status" class="form-select">
                        <option value="">Tất cả</option>
                        @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6">
                    <label for="f-gender">Giới tính</label>
                    <select id="f-gender" name="gender" class="form-select">
                        <option value="">Tất cả</option>
                        @foreach ($genders as $g)<option value="{{ $g->value }}" @selected($filters['gender'] === $g->value)>{{ $g->label() }}</option>@endforeach
                    </select>
                </div>
                <div class="col-12 d-flex gap-2">
                    <a href="{{ route('members.index') }}" class="btn btn-light flex-fill">Xóa lọc</a>
                    <button class="btn btn-primary flex-fill" type="submit">Áp dụng</button>
                </div>
            </div>
        </div>
    </div>
</form>

@if ($hasFilter)
    <div class="nh-chips justify-content-start mb-2">
        @if ($filters['generation'])<span class="badge rounded-pill text-bg-light border">Đời {{ $filters['generation'] }}</span>@endif
        @if ($filters['status'])<span class="badge rounded-pill text-bg-light border">{{ collect($statuses)->firstWhere('value', $filters['status'])?->label() }}</span>@endif
        @if ($filters['gender'])<span class="badge rounded-pill text-bg-light border">{{ collect($genders)->firstWhere('value', $filters['gender'])?->label() }}</span>@endif
        <a href="{{ route('members.index', array_filter(['q' => $filters['q']])) }}" class="small align-self-center">Xóa lọc</a>
    </div>
@endif

<div>
    @if ($members->isEmpty())
        <x-empty-state title="Không tìm thấy thành viên" :text="$filters['q'] || $hasFilter ? 'Thử đổi từ khóa hoặc bỏ bộ lọc.' : 'Chưa có thành viên nào trong gia phả.'">
            @can('member.manage')<a href="{{ route('members.create') }}" class="btn btn-primary">Thêm thành viên đầu tiên</a>@endcan
        </x-empty-state>
    @else
        {{-- Mobile: danh sách dòng như ứng dụng --}}
        <div class="nh-list nh-list--cols d-lg-none">
            @foreach ($members as $m)
                <a href="{{ route('members.show', $m) }}" class="nh-list__row">
                    <x-avatar :member="$m" :size="44" />
                    <span class="nh-list__main">
                        <span class="nh-list__title">{{ $m->title ? $m->title.' · ' : '' }}{{ $m->full_name }}</span>
                        <span class="nh-list__sub">Đời {{ $m->generation ?? '—' }} · {{ $m->gender->label() }}@if ($m->birthLabel(false)) · {{ $m->birthLabel(false) }}@if ($m->death_date) – {{ $m->deathLabel() }}@endif @endif</span>
                    </span>
                    <span class="badge {{ $m->status->value === 'deceased' ? 'text-bg-secondary' : 'text-bg-success' }}">{{ $m->status->label() }}</span>
                    <i class="bi bi-chevron-right nh-list__chev"></i>
                </a>
            @endforeach
        </div>
        {{-- Tablet/desktop: bảng --}}
        <div class="nh-card p-3 d-none d-lg-block">
        <table class="table align-middle mb-0">
            <thead><tr><th>Họ tên</th><th>Đời</th><th>Giới tính</th><th>Năm sinh – mất</th><th>Tình trạng</th></tr></thead>
            <tbody>
            @foreach ($members as $m)
                <tr>
                    <td class="nh-title" data-label="Họ tên">
                        <a href="{{ route('members.show', $m) }}" class="d-flex align-items-center gap-2 text-decoration-none text-body stretched-link-parent">
                            <x-avatar :member="$m" :size="40" />
                            <span>{{ $m->full_name }}@if ($m->display_name)<small class="text-secondary d-block fw-normal">{{ $m->display_name }}</small>@endif</span>
                        </a>
                    </td>
                    <td data-label="Đời">{{ $m->generation ?? '—' }}</td>
                    <td data-label="Giới tính">{{ $m->gender->label() }}</td>
                    <td data-label="Năm sinh – mất">{{ $m->birthLabel(false) }}@if ($m->death_date) – {{ $m->deathLabel() }}@endif</td>
                    <td data-label="Tình trạng"><span class="badge {{ $m->status->value === 'deceased' ? 'text-bg-secondary' : 'text-bg-success' }}">{{ $m->status->label() }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <div class="mt-3">{{ $members->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection