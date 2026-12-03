@php($isSfuWorkspace = in_array($page ?? '', ['dashboard', 'applications', 'reports', 'settings']) && auth()->user()->role === 'sfu_head')
@php($usesUnitLayout = $isSfuWorkspace || (in_array($page ?? '', ['dashboard', 'organizations', 'proposals', 'events', 'achievements', 'points', 'reports', 'content', 'settings']) && auth()->user()->role === 'slu_head'))
@php($usesCvuLayout = in_array($page ?? '', ['dashboard', 'complaints', 'lost-found', 'readmission', 'id-replacement', 'community', 'seminars', 'clearance', 'reports', 'settings'], true) && auth()->user()->role === 'cvu_head')
@php($usesAdminDashboard = ($page ?? '') === 'dashboard' && auth()->user()->role === 'admin')
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $design['title'] ?? $title ?? 'iServe CSLD' }}</title><link rel="stylesheet" href="/staff.css?v=20261122.3"><script src="/staff.js?v=20261201.2" defer></script><link rel="stylesheet" href="{{ asset('responsive.css') }}?v=20261112">@if($usesUnitLayout || ($usesCvuLayout && ($page ?? '') === 'settings'))<link rel="stylesheet" href="/sfu-dashboard.css?v=36">@endif @if($usesUnitLayout)<script src="/sfu-dashboard.js?v=14" defer></script>@endif @if($usesCvuLayout)<link rel="stylesheet" href="/cvu-workspace.css?v=29">@endif @if($usesAdminDashboard)<link rel="stylesheet" href="/admin-dashboard.css?v=1">@endif</head>
<body data-page="{{$page??'review'}}" data-role="{{auth()->user()->role}}" class="{{ auth()->user()->preferences['theme']??'Light' }}{{ $usesUnitLayout ? ' unit-workspace' : '' }}{{ $usesCvuLayout ? ' cvu-workspace' : '' }}"><div class="workspace">
<aside class="sidebar"><a class="brand" href="/workspace"><img src="/staff-assets/afaaeb1608414bb233036355bd45d485ad6921e0.png" alt="University crest"><span>iServe</span></a><nav aria-label="Staff navigation">
@foreach($menus as $key=>$label)
 @if($usesAdminDashboard && $key==='organization-documents') @continue @endif
 @if($usesAdminDashboard && $key==='history')
     <a href="#unit-review" class="nav-item analytics-nav"><span class="nav-icon"><img src="/staff-assets/26-1709.svg" alt=""></span><span>Overall Analytics</span></a>
     <a href="/workspace/organization-documents" class="nav-item"><span class="nav-icon">@include('workspace.icon',['name'=>'organization-documents'])</span><span>{{ $menus['organization-documents'] }}</span></a>
 @endif
 @if(in_array(auth()->user()->role,['admin','assistant'])&&$key==='leadership')<div class="nav-caption">CSLD UNITS</div>@endif
 <a href="/workspace/{{ $key }}" class="nav-item {{ ($page??'')===$key?'active':'' }}"><span class="nav-icon{{ $key === 'dashboard' ? ' dashboard-nav-icon' : '' }}">@include('workspace.icon',['name'=>$key])</span><span>{{ $label }}</span>@if(in_array($key,['leadership','scholarship','values']))<span class="chevron">›</span>@endif</a>
@endforeach
</nav><form action="/logout" method="post" class="logout">@csrf<button>@include('workspace.icon',['name'=>'logout']) Log out</button></form></aside>
<main>
<header>
    <div>
        @isset($breadcrumb)
            <nav class="cvu-assignment-breadcrumb" aria-label="Breadcrumb"><a href="{{ $breadcrumb['url'] }}">{{ $breadcrumb['label'] }}</a><span aria-hidden="true"> / </span><span aria-current="page">{{ $breadcrumb['current'] }}</span></nav>
        @endisset
        <h1>{{ $design['title']??$title??'Review' }}</h1><p>{{ $design['description']??$description??'' }}</p>
    </div>
    @php($staffUser = auth()->user())
    @if($staffUser->isStaff())
        @php($unreadCount = $staffUser->unreadNotifications()->count())
        <div class="header-account">
            <a class="notification-link" href="/notifications" aria-label="Notifications ({{ $unreadCount }} unread)" @if(($page ?? '') === 'notifications') aria-current="page" @endif>
                @if($usesCvuLayout)<span class="cvu-header-icon" aria-hidden="true">🔔</span>@else<span class="notification-bell" aria-hidden="true"></span>@endif
                <span aria-hidden="true">{{ $unreadCount }}</span>
            </a>
            @if($usesCvuLayout)
                <time class="cvu-date" datetime="{{ today()->toDateString() }}"><span class="cvu-header-icon" aria-hidden="true">🗓️</span>{{ today()->format('M j, Y') }}</time>
            @elseif($usesUnitLayout)
                <time class="sfu-date" datetime="{{ today()->toDateString() }}"><span aria-hidden="true">🗓️</span>{{ today()->format('M j, Y') }}</time>
            @elseif($staffUser->role !== 'admin')
                <span>{{ now()->format('F j, Y') }}</span>
                <a class="avatar" href="/workspace/settings" title="{{ $staffUser->name }}">{{ substr($staffUser->name, 0, 1) }}</a>
            @endif
        </div>
    @endif
</header>
@if(session('success'))<div class="notice" role="status">{{session('success')}}</div>@endif
@if($errors->any())<div class="errors" role="alert">@foreach($errors->all() as $error)<p>{{$error}}</p>@endforeach</div>@endif
@yield('content')
</main></div>
@stack('dialogs')
@if($errors->any()&&old('_dialog'))<script type="application/json" id="form-restore">{!! json_encode(['dialog'=>old('_dialog'),'fields'=>collect(session()->getOldInput())->except(['_token','password','password_confirmation','current_password'])->all()],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>@endif
</body></html>
