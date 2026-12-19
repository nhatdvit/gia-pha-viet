<div class="nh-segment mb-3" role="tablist" aria-label="Mục quỹ">
    <a href="{{ route('fund.index') }}" class="{{ request()->routeIs('fund.index') ? 'active' : '' }}">Tổng quan</a>
    <a href="{{ route('fund.transactions.index') }}" class="{{ request()->routeIs('fund.transactions.*') ? 'active' : '' }}">Giao dịch</a>
    <a href="{{ route('fund.reports') }}" class="{{ request()->routeIs('fund.reports*') ? 'active' : '' }}">Báo cáo</a>
    @can("fund.manage")<a href="{{ route('fund.categories.index') }}" class="{{ request()->routeIs('fund.categories.*') ? 'active' : '' }}">Danh mục</a>@endcan
</div>
