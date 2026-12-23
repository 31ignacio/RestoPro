@extends('layouts.app')
@section('title', 'Rôles et permissions')
@section('page_title', 'Rôles et permissions')
@section('breadcrumb', 'Administration')

@section('content')

@php
    $toutesPermissions = collect($permissionsByCategory)->flatten(1);
    $totalPermissions  = $toutesPermissions->count();
@endphp

<div class="rl">

    {{-- EN-TÊTE --}}
    <div class="rl-head">
        <p class="rl-sub">Définissez les accès de chaque rôle aux fonctionnalités de l’application.</p>
        <button class="rl-btn rl-btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#rl-create" aria-expanded="{{ $errors->any() || old('nom') ? 'true' : 'false' }}" aria-controls="rl-create">
            <i class="bi bi-plus-lg"></i> Nouveau rôle
        </button>
    </div>

    {{-- CRÉER UN RÔLE --}}
    <div class="collapse {{ $errors->any() || old('nom') ? 'show' : '' }}" id="rl-create">
        <form method="POST" action="{{ route('admin.roles.store') }}" class="rl-card rl-create">
            @csrf
            <div class="rl-create-grid">
                <div>
                    <label class="rl-label" for="new-role-name">Identifiant</label>
                    <input class="form-control" id="new-role-name" name="nom" value="{{ old('nom') }}" placeholder="ex. superviseur" required>
                    <div class="rl-hint">Lettres, chiffres, tirets et tirets bas.</div>
                </div>
                <div>
                    <label class="rl-label" for="new-role-label">Nom affiché</label>
                    <input class="form-control" id="new-role-label" name="label" value="{{ old('label') }}" placeholder="ex. Superviseur" required>
                </div>
                <div class="rl-create-submit">
                    <button class="rl-btn rl-btn-primary" type="submit"><i class="bi bi-check-lg"></i> Créer le rôle</button>
                </div>
            </div>
        </form>
    </div>

    {{-- LISTE DES RÔLES --}}
    <div class="rl-list">
    @foreach($roles as $role)
        @php
            $estAdmin = $role->nom === 'admin';
            $accordes = $estAdmin
                ? $totalPermissions
                : $toutesPermissions->filter(fn($p) => $role->hasPermission($p->name))->count();
            $supprimable = !$estAdmin && $role->users_count === 0;
        @endphp
        <section class="rl-card" data-role="{{ $role->id }}">

            <div class="rl-card-head">
                <button class="rl-toggle collapsed" type="button" data-bs-toggle="collapse"
                    data-bs-target="#rl-body-{{ $role->id }}" aria-expanded="false" aria-controls="rl-body-{{ $role->id }}">
                    <span class="rl-avatar {{ $estAdmin ? 'is-admin' : '' }}">{{ mb_strtoupper(mb_substr($role->label, 0, 1)) }}</span>
                    <span class="rl-info">
                        <span class="rl-name">
                            {{ $role->label }}
                            @if($estAdmin)<span class="rl-badge">Accès complet</span>@endif
                        </span>
                        <span class="rl-meta">{{ $role->nom }} · {{ $role->users_count }} utilisateur(s)</span>
                    </span>
                    <span class="rl-progress">
                        <span class="rl-count"><b data-granted>{{ $accordes }}</b> / {{ $totalPermissions }} accès</span>
                        <span class="rl-bar"><span data-bar style="width:{{ $totalPermissions ? round($accordes / $totalPermissions * 100) : 0 }}%"></span></span>
                    </span>
                    <i class="bi bi-chevron-down rl-chevron"></i>
                </button>

                @if($supprimable)
                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Supprimer ce rôle ?')">
                        @csrf
                        @method('DELETE')
                        <button class="rl-icon is-danger" type="submit" title="Supprimer ce rôle" aria-label="Supprimer ce rôle">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                @endif
            </div>

            <div class="collapse" id="rl-body-{{ $role->id }}">
                <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="rl-body">
                    @csrf
                    @method('PUT')

                    <div class="rl-field">
                        <label class="rl-label" for="label-{{ $role->id }}">Nom affiché</label>
                        <input class="form-control" id="label-{{ $role->id }}" name="label" value="{{ $role->label }}" required>
                    </div>

                    @foreach($permissionsByCategory as $category => $permissions)
                        <fieldset class="rl-group">
                            <div class="rl-group-head">
                                <legend>{{ $category }}</legend>
                                @unless($estAdmin)
                                    <button type="button" class="rl-link" data-toggle-group>Tout cocher</button>
                                @endunless
                            </div>
                            <div class="rl-perms">
                                @foreach($permissions as $permission)
                                    <label class="rl-perm">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                            @checked($estAdmin || $role->hasPermission($permission->name))
                                            @disabled($estAdmin)>
                                        <span>{{ $permission->label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach

                    <div class="rl-foot">
                        @if($estAdmin)
                            <p class="rl-hint mb-0"><i class="bi bi-shield-lock me-1"></i>Le rôle administrateur conserve toujours l’accès complet.</p>
                        @else
                            <button class="rl-btn rl-btn-primary" type="submit"><i class="bi bi-check-lg"></i> Enregistrer les accès</button>
                        @endif
                    </div>
                </form>
            </div>
        </section>
    @endforeach
    </div>
</div>
@endsection

@push('styles')
<style>
.rl{
    --ink:#1f2937; --muted:#6b7280; --faint:#9ca3af; --line:#e5e7eb; --soft:#f9fafb;
    --accent:#4f46e5; --accent-soft:#eef2ff;
    --ok:#15803d; --ok-soft:#ecfdf3; --danger:#b91c1c; --danger-soft:#fef2f2; --warn:#b45309; --warn-soft:#fffbeb;
    color:var(--ink);
}

/* En-tête */
.rl-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.rl-sub{margin:0;color:var(--muted);font-size:14px}

/* Boutons */
.rl-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:38px;padding:0 16px;border:1px solid var(--line);border-radius:9px;background:#fff;color:var(--ink);font-size:13px;font-weight:600;cursor:pointer;transition:background .15s}
.rl-btn-primary{background:var(--accent);border-color:var(--accent);color:#fff}
.rl-btn-primary:hover{background:#4338ca;color:#fff}
.rl-btn:focus-visible,.rl-toggle:focus-visible,.rl-icon:focus-visible,.rl-link:focus-visible{outline:2px solid var(--accent);outline-offset:2px}

/* Messages */
.rl-flash{display:flex;align-items:center;gap:9px;margin-bottom:16px;padding:12px 16px;border-radius:12px;font-size:14px}
.rl-flash.is-success{background:var(--ok-soft);border:1px solid #bbf7d0;color:var(--ok)}
.rl-flash.is-danger{background:var(--danger-soft);border:1px solid #fecaca;color:var(--danger)}

/* Cartes */
.rl-card{border:1px solid var(--line);border-radius:14px;background:#fff;overflow:hidden}
.rl-list{display:flex;flex-direction:column;gap:12px}
.rl-create{margin-bottom:18px;padding:18px 20px}
.rl-create-grid{display:grid;grid-template-columns:1fr 1.3fr auto;gap:14px;align-items:start}
.rl-create-submit{padding-top:23px}
.rl-label{display:block;margin-bottom:5px;color:var(--muted);font-size:13px;font-weight:600}
.rl-hint{margin-top:5px;color:var(--faint);font-size:12px}
.rl .form-control{height:40px;border-color:var(--line);border-radius:9px;font-size:14px}
.rl .form-control:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-soft)}

/* En-tête d'un rôle */
.rl-card-head{display:flex;align-items:center;gap:8px;padding-right:14px}
.rl-toggle{flex:1;display:flex;align-items:center;gap:14px;min-width:0;padding:16px 18px;border:0;background:none;text-align:left;color:inherit}
.rl-toggle:hover{background:var(--soft)}
.rl-avatar{display:grid;place-items:center;width:40px;height:40px;flex:none;border-radius:11px;background:var(--accent-soft);color:var(--accent);font-weight:700;font-size:16px}
.rl-avatar.is-admin{background:var(--warn-soft);color:var(--warn)}
.rl-info{flex:1;min-width:0;display:flex;flex-direction:column;gap:2px}
.rl-name{font-size:15px;font-weight:700}
.rl-meta{color:var(--muted);font-size:12px}
.rl-badge{margin-left:8px;padding:2px 9px;border-radius:20px;background:var(--warn-soft);color:var(--warn);font-size:11px;font-weight:600;vertical-align:1px}
.rl-progress{display:flex;flex-direction:column;align-items:flex-end;gap:6px;flex:none}
.rl-count{color:var(--muted);font-size:12px;white-space:nowrap}
.rl-count b{color:var(--ink)}
.rl-bar{width:110px;height:5px;border-radius:5px;background:#eef0f3;overflow:hidden}
.rl-bar span{display:block;height:100%;border-radius:5px;background:var(--accent);transition:width .2s}
.rl-chevron{flex:none;color:var(--faint);transition:transform .2s}
.rl-toggle:not(.collapsed) .rl-chevron{transform:rotate(180deg)}
.rl-icon{display:grid;place-items:center;width:34px;height:34px;border:1px solid var(--line);border-radius:9px;background:#fff;color:var(--muted)}
.rl-icon.is-danger:hover{background:var(--danger-soft);border-color:#fecaca;color:var(--danger)}

/* Contenu d'un rôle */
.rl-body{padding:6px 20px 20px;border-top:1px solid var(--line);background:#fff}
.rl-field{max-width:420px;margin:16px 0 8px}
.rl-group{margin:0;padding:16px 0;border:0;border-bottom:1px solid #f1f3f5}
.rl-group:last-of-type{border-bottom:0}
.rl-group-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.rl-group-head legend{float:none;width:auto;margin:0;padding:0;font-size:14px;font-weight:700;color:var(--ink)}
.rl-link{border:0;background:none;padding:0;color:var(--accent);font-size:12px;font-weight:600}
.rl-link:hover{text-decoration:underline}
.rl-perms{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:8px}
.rl-perm{display:flex;align-items:center;gap:10px;margin:0;padding:9px 12px;border:1px solid var(--line);border-radius:9px;background:#fff;font-size:13px;cursor:pointer;transition:background .15s,border-color .15s}
.rl-perm:hover{background:var(--soft)}
.rl-perm input{width:16px;height:16px;margin:0;flex:none;accent-color:var(--accent);cursor:pointer}
.rl-perm:has(input:checked){background:var(--accent-soft);border-color:#c7d2fe}
.rl-perm:has(input:disabled){cursor:default;opacity:.75}
.rl-perm:has(input:disabled) input{cursor:default}
.rl-foot{display:flex;justify-content:flex-end;padding-top:16px;border-top:1px solid var(--line);margin-top:4px}

@media(max-width:700px){
    .rl-create-grid{grid-template-columns:1fr}
    .rl-create-submit{padding-top:0}
    .rl-progress{display:none}
    .rl-toggle{padding:14px}
}
@media(prefers-reduced-motion:reduce){.rl *{transition:none!important}}
</style>
@endpush

@push('scripts')
<script>
(function () {
    function majCompteur(carte) {
        const cases   = carte.querySelectorAll('input[name="permissions[]"]');
        const cochees = carte.querySelectorAll('input[name="permissions[]"]:checked').length;
        const total   = cases.length;
        const nb      = carte.querySelector('[data-granted]');
        const barre   = carte.querySelector('[data-bar]');
        if (nb)    nb.textContent = cochees;
        if (barre) barre.style.width = (total ? Math.round(cochees / total * 100) : 0) + '%';
    }

    document.addEventListener('change', function (e) {
        const carte = e.target.closest('.rl-card[data-role]');
        if (carte && e.target.matches('input[name="permissions[]"]')) majCompteur(carte);
    });

    document.addEventListener('click', function (e) {
        const bouton = e.target.closest('[data-toggle-group]');
        if (!bouton) return;
        const groupe = bouton.closest('.rl-group');
        const cases  = [...groupe.querySelectorAll('input[type="checkbox"]:not(:disabled)')];
        const toutesCochees = cases.every(c => c.checked);
        cases.forEach(c => { c.checked = !toutesCochees; });
        bouton.textContent = toutesCochees ? 'Tout cocher' : 'Tout décocher';
        majCompteur(bouton.closest('.rl-card'));
    });
})();
</script>
@endpush