{{-- Biển phả đồ: cổng nhà thờ (ảnh nền) + chữ dựng bằng SVG để đổi theo cấu hình.
     Cần $clan. Tùy chọn: $surname (mặc định lấy từ cấu hình), $compact (chỉ mái và bảng tên, cho màn làm việc). --}}
@php
    $compact ??= false;
    $surname ??= $clan->get('surname');
    $branch = $clan->branchLine();
    $motto = $clan->motto();
    $couplets = [427 => $clan->get('couplet_left') ?: 'Tổ Tiên Công Đức', 1577 => $clan->get('couplet_right') ?: 'Con Cháu Phụng Thờ'];
    $title = trim('Gia Phả Dòng Họ '.$surname);
@endphp
<header class="nh-hall{{ $compact ? ' nh-hall--compact' : '' }}{{ ($framed ?? true) ? ' nh-hall--framed' : '' }}" aria-label="Biển phả đồ">
    @unless ($compact)
        <div class="visually-hidden">
            <h2>{{ \Illuminate\Support\Str::upper($title) }}</h2>
            <p>{{ $title }}. {{ $branch }}. {{ $motto }}. {{ $clan->get('place') }}</p>
            @foreach (['couplet_left', 'couplet_right'] as $field)
                @if ($clan->get($field))<p>Câu đối: {{ $clan->get($field) }}</p>@endif
            @endforeach
        </div>
    @endunless
    <svg class="nh-hall__art" viewBox="0 0 2000 {{ $compact ? 352 : 560 }}" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="nhTitleGold" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#fff0bd"/><stop offset=".55" stop-color="#f0cd7a"/><stop offset="1" stop-color="#c99a45"/>
            </linearGradient>
            <path id="nhTitleArc" d="M590 318Q1003 282 1416 318"/>
        </defs>
        <image href="{{ asset('images/hall-gate.webp') }}" width="2000" height="560"/>
        <text class="nh-hall__seal" x="1002" y="118" @if (mb_strlen($surname) > 3) textLength="70" lengthAdjust="spacingAndGlyphs" @endif>{{ $surname ?: 'Họ' }}</text>
        <text class="nh-hall__title"><textPath href="#nhTitleArc" startOffset="50%" textLength="810" lengthAdjust="spacingAndGlyphs">{{ \Illuminate\Support\Str::upper($title) }}</textPath></text>
        @unless ($compact)
        @foreach ($couplets as $x => $couplet)
            @php
                $words = preg_split('/\s+/u', trim($couplet));
                $step = min(52, 205 / count($words));
                $size = round(min(38, $step * 0.86));
            @endphp
            @foreach ($words as $word)
                <text class="nh-hall__couplet" x="{{ $x }}" y="{{ round(326 + $step * $loop->index + $size) }}" font-size="{{ $size }}">{{ $word }}</text>
            @endforeach
        @endforeach
        @if ($branch)
            <path class="nh-hall__rule" d="M520 410H640M1360 410H1480"/>
            <text class="nh-hall__branch" x="1000" y="426" @if (mb_strlen($branch) > 22) textLength="660" lengthAdjust="spacingAndGlyphs" @endif>{{ \Illuminate\Support\Str::upper($branch) }}</text>
        @endif
        <path class="nh-hall__rule" d="M510 476H600M1400 476H1490"/>
        <text class="nh-hall__motto" x="1000" y="492" @if (mb_strlen($motto) > 36) textLength="750" lengthAdjust="spacingAndGlyphs" @endif>{{ $motto }}</text>
        @endunless
    </svg>
</header>
