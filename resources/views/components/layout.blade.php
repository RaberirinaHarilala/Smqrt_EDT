<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Smart EDT · LTA Ampefiloha</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
    @livewireStyles
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="/dashboard"><span class="brand-icon">S<span>✦</span></span><span>smart<span class="brand-light">edt</span><small>LE TEMPS, BIEN PENSÉ.</small></span></a>
        <div class="workspace-label">ESPACE DE TRAVAIL</div>
        <nav aria-label="Navigation principale">
            @foreach(['dashboard'=>['◫','Vue d’ensemble'],'edt'=>['▦','Emploi du temps'],'assistant'=>['✦','Assistant IA'],'conflits'=>['△','Conflits'],'imports'=>['↥','Import de données']] as $key=>[$icon,$label])
                <a href="/{{ $key }}" class="nav-item {{ $page===$key ? 'active' : '' }}"><span class="nav-icon">{{ $icon }}</span>{{ $label }}@if($key==='assistant')<span class="ai-pill">IA</span>@endif</a>
            @endforeach
        </nav>
        <div class="workspace-label">ADMINISTRATION</div>
        <nav aria-label="Référentiels">
            @foreach(['formateurs'=>['♙','Formateurs'],'classes'=>['♧','Classes'],'salles'=>['▣','Salles'],'matieres'=>['▤','Matières'],'besoins'=>['≡','Besoins pédagogiques'],'creneaux'=>['◷','Créneaux'],'contraintes'=>['☷','Contraintes']] as $slug=>[$icon,$label])
                <a class="nav-item" href="/admin/{{ $slug }}"><span class="nav-icon">{{ $icon }}</span>{{ $label }}<span class="external">↗</span></a>
            @endforeach
        </nav>
        <div class="sidebar-bottom"><div class="school-symbol">LTA</div><div><strong>LTA Ampefiloha</strong><small>Antananarivo · Madagascar</small></div><span class="online-dot"></span></div>
    </aside>
    <div class="main-shell">
        <header class="topbar"><div class="breadcrumb">Espace de travail <span>/</span> <strong>{{ ['dashboard'=>'Vue d’ensemble','edt'=>'Emploi du temps','assistant'=>'Assistant IA','imports'=>'Import de données','conflits'=>'Conflits'][$page] }}</strong></div><div class="topbar-right"><span class="timezone">◷ &nbsp; Madagascar · UTC+3</span><a href="/admin" class="user-menu"><span class="avatar">{{ mb_substr(auth()->user()->name,0,1) }}</span><span>{{ auth()->user()->name }}<small>Administration</small></span><span>⌄</span></a></div></header>
        <main>{{ $slot }}</main>
        <footer>Smart EDT <span>·</span> L’intelligence au service de votre organisation.<span class="footer-right">LTA Ampefiloha</span></footer>
    </div>
</div>
@livewireScripts
</body>
</html>
