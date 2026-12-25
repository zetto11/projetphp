<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'CampusFlow' }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php
    $accountRole = auth()->user()->role;
    $routeRoot = $accountRole === 'ADMIN' ? 'admin' : ($accountRole === 'ENSEIGNANT' ? 'professor' : 'student');
    $roleLabel = $accountRole === 'ADMIN' ? 'Administrateur' : ($accountRole === 'ENSEIGNANT' ? 'Professeur' : 'Étudiant');
    $navigation = $accountRole === 'ADMIN'
        ? ['dashboard'=>'Tableau de bord','students'=>'Étudiants','teachers'=>'Enseignants','users'=>'Utilisateurs','departments'=>'Départements','formations'=>'Formations','filieres'=>'Filières','modules'=>'Modules','registrations'=>'Inscriptions','evaluations'=>'Évaluations','grades'=>'Notes','announcements'=>'Annonces']
        : ($accountRole === 'ENSEIGNANT'
            ? ['dashboard'=>'Tableau de bord','modules'=>'Mes modules','students'=>'Mes étudiants','evaluations'=>'Évaluations','grades'=>'Notes','announcements'=>'Annonces','notifications'=>'Notifications']
            : ['dashboard'=>'Tableau de bord','profile'=>'Mon profil','modules'=>'Mes modules','evaluations'=>'Mes évaluations','grades'=>'Mes notes','announcements'=>'Annonces','notifications'=>'Notifications']);
    $currentKey = request()->route()?->getName() === $routeRoot.'.dashboard' ? 'dashboard' : (request()->route('resource') ?? request()->route('page'));
@endphp
<div class="dashboard">
    <aside class="sidebar">
        <h2 class="logo">CampusFlow</h2>
        <p class="role">{{ $roleLabel }}</p>
        <nav>
            @foreach($navigation as $key=>$label)
                @php $active = $currentKey === $key || ($key === 'dashboard' && request()->routeIs($routeRoot.'.dashboard')); @endphp
                @if($key==='dashboard')
                    <a href="{{ route($routeRoot.'.dashboard') }}" class="{{ $active?'active':'' }}">{{ $label }}</a>
                @elseif($accountRole==='ADMIN')
                    <a href="{{ route('admin.resource',$key) }}" class="{{ $active?'active':'' }}">{{ $label }}</a>
                @else
                    <a href="{{ route($routeRoot.'.page',$key) }}" class="{{ $active?'active':'' }}">{{ $label }}</a>
                @endif
            @endforeach
        </nav>
    </aside>
    <div class="main-area">
        <header class="topbar">
            <h3>{{ $title ?? '' }}</h3>
            <details class="profile-menu">
                <summary><span class="profile-name">{{ $roleLabel }}</span></summary>
                <div class="profile-dropdown">
                    @if($accountRole!=='ADMIN')<a href="{{ route($routeRoot.'.page','profile') }}">Mon profil</a>@endif
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="logout-link" type="submit">Déconnexion</button></form>
                </div>
            </details>
        </header>
        <main class="content">
            @if(session('status'))<div class="alert-success auto-message">{{ session('status') }}</div>@endif
            @if($errors->any())<div class="alert-error auto-message">{{ $errors->first() }}</div>@endif
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
