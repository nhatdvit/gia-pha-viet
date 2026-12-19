@extends('layouts.base')

@section('body')
<main class="nh-auth">
    <div class="nh-auth-hall">@include('partials.hall')</div>
    <div class="nh-auth-form">
        <div class="nh-card p-4 p-md-5 w-100" style="max-width: 440px">
            <h1 class="h4 mb-1">@yield('heading')</h1>
            <p class="text-secondary mb-4">@yield('lead')</p>
            @yield('content')
        </div>
    </div>
</main>
@endsection
