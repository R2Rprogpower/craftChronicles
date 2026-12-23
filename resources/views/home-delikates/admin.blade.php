<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — Адміністрування</title>
    <style>
        :root{color-scheme:light;--ink:#261b16;--wine:#6e231f;--cream:#f7f2e9;--paper:#fff;--line:#dfd4c3;--muted:#806f67;--sidebar:#251814}*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,sans-serif;color:var(--ink);background:var(--cream)}a{color:inherit}.admin-shell{min-height:100vh;display:grid;grid-template-columns:270px minmax(0,1fr)}.sidebar{position:sticky;top:0;height:100vh;display:flex;flex-direction:column;padding:22px 16px;background:var(--sidebar);color:#fff}.brand{padding:4px 10px 20px;text-decoration:none}.brand strong{display:block;font:1.2rem Georgia,serif}.brand small{color:#cdbdb3}.sidebar nav{display:grid;gap:4px;overflow:auto;padding-right:4px}.nav-label{margin:16px 10px 5px;color:#8f7b72;font-size:.66rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase}.sidebar nav a{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;text-decoration:none;color:#dfd1c8;font-size:.87rem}.sidebar nav a:hover,.sidebar nav a.active{background:#ffffff14;color:#fff}.sidebar nav a.active{box-shadow:inset 3px 0 #d2a363}.sidebar-footer{margin-top:auto;padding-top:18px;display:grid;gap:8px}.sidebar-footer a,.sidebar-footer button{width:100%;padding:10px;border:1px solid #ffffff28;border-radius:10px;background:transparent;color:#fff;text-align:center;text-decoration:none}.workspace{min-width:0}.topbar{position:sticky;top:0;z-index:5;display:flex;align-items:center;gap:14px;padding:18px clamp(18px,4vw,52px);border-bottom:1px solid var(--line);background:#fffdf9ef;backdrop-filter:blur(10px)}.topbar h1{margin:0;font:1.7rem Georgia,serif}.menu-toggle{display:none;width:42px;height:42px;border:0;border-radius:10px;background:var(--sidebar);color:#fff;font-size:1.3rem}.content{width:min(1500px,100%);padding:28px clamp(18px,4vw,52px) 80px}.flash,.errors{padding:14px 18px;margin-bottom:18px;border-radius:14px}.flash{background:#dfeeda;border:1px solid #a9c7a3}.errors{background:#f8d9d5;border:1px solid #d99b93}.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:24px}.stat,.panel{background:var(--paper);border:1px solid #eee5da;border-radius:16px;box-shadow:0 5px 18px #321b1110}.stat{padding:20px}.stat b{display:block;font-size:1.8rem;color:var(--wine)}.panel{margin-bottom:20px;padding:22px}.panel-header{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:18px}.panel h2,.panel h3{margin:0;font-family:Georgia,serif}.button,button{font:inherit}.button,button[type=submit]{display:inline-flex;align-items:center;justify-content:center;width:auto;padding:10px 14px;border:0;border-radius:10px;background:var(--wine);color:#fff;font-weight:800;text-decoration:none;cursor:pointer}.button.secondary,button.secondary{background:#735f55}.danger,button.danger{background:#a33a32}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.grid.three{grid-template-columns:repeat(3,minmax(0,1fr))}label{display:grid;gap:6px;font-size:.84rem;font-weight:700}input,select,textarea{width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:#fff;font:inherit}textarea{min-height:84px;resize:vertical}.check{display:flex;align-items:center;gap:8px;padding:10px 0}.check input{width:auto}.actions,.inline{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:760px}th,td{padding:12px 10px;text-align:left;border-bottom:1px solid #eee5d8;vertical-align:top}th{font-size:.72rem;text-transform:uppercase;color:#76645c}.pill{display:inline-block;padding:4px 9px;border-radius:999px;background:#eee5d8;font-size:.72rem}.pill.ok{background:#dfeeda;color:#31562f}.pill.warn{background:#f7e5bd;color:#785311}.muted{color:var(--muted)}.category-row{display:grid;grid-template-columns:2fr 1.4fr .7fr .7fr auto;gap:10px;align-items:end;padding:12px 0;border-top:1px solid #eee5d8}.option-groups{display:flex;flex-wrap:wrap;gap:14px;padding:12px 0}.option-group{min-width:190px;padding:14px;background:#faf7f1;border-radius:12px}.option-group strong{display:block;margin-bottom:7px}.option-group label{display:flex;font-weight:500}.option-group input{width:auto}.product-form{padding:0}.variant-list{display:grid;gap:8px;margin:12px 0}.variant-row{display:grid;grid-template-columns:1.5fr 1.2fr .8fr .8fr .8fr .7fr auto;gap:8px;align-items:end;padding:10px;background:#f8f4ec;border-radius:12px}.empty{padding:50px 20px;text-align:center;color:var(--muted)}.empty strong{display:block;margin-bottom:8px;color:var(--ink);font:1.4rem Georgia,serif}.pagination nav{margin-top:18px}.integration-card{padding:18px;border:1px solid var(--line);border-radius:14px;background:#fff}.integration-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.channel-choice{display:flex;gap:8px;align-items:center}.channel-choice input{width:auto}.mobile-backdrop{display:none}
        @media(max-width:1000px){.admin-shell{grid-template-columns:1fr}.sidebar{position:fixed;left:0;top:0;bottom:0;z-index:30;width:280px;transform:translateX(-105%);transition:.2s}.sidebar.open{transform:translateX(0)}.menu-toggle{display:inline-grid;place-items:center}.mobile-backdrop{position:fixed;inset:0;z-index:20;background:#1a0c0977}.mobile-backdrop.open{display:block}.stats{grid-template-columns:1fr 1fr}.grid.three,.variant-row{grid-template-columns:1fr 1fr}.category-row{grid-template-columns:1fr 1fr}.integration-grid{grid-template-columns:1fr}}
        @media(max-width:620px){.stats,.grid,.grid.three,.variant-row,.category-row{grid-template-columns:1fr}.content{padding-inline:14px}.panel{padding:16px}.topbar{padding-inline:14px}.topbar h1{font-size:1.3rem}}
    </style>
</head>
<body>
<div class="admin-shell">
    <div class="mobile-backdrop" data-admin-backdrop></div>
    <aside class="sidebar" data-admin-sidebar>
        <a class="brand" href="{{ route('home-delikates.admin.index') }}"><strong>Домашні делікатеси</strong><small>Адміністрування</small></a>
        <nav>
            <a href="{{ route('home-delikates.admin.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.index')])>◫ Огляд</a>
            <div class="nav-label">Продажі</div>
            <a href="{{ route('home-delikates.admin.orders.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.orders.*')])>▣ Замовлення</a>
            <a href="{{ route('home-delikates.admin.customers.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.customers.*')])>◎ Клієнти</a>
            <a href="{{ route('home-delikates.admin.callbacks.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.callbacks.*')])>☎ Передзвонити</a>
            <a href="{{ route('home-delikates.admin.claims.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.claims.*')])>◇ Претензії</a>
            <a href="{{ route('home-delikates.admin.inquiries.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.inquiries.*')])>↗ B2B-заявки</a>
            <div class="nav-label">Каталог</div>
            <a href="{{ route('home-delikates.admin.products.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.products.*')])>▤ Товари</a>
            <a href="{{ route('home-delikates.admin.categories.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.categories.*')])>◈ Категорії</a>
            <a href="{{ route('home-delikates.admin.attributes.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.attributes.*')])>⌁ Атрибути</a>
            <a href="{{ route('home-delikates.admin.inventory.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.inventory.*')])>▥ Залишки</a>
            <div class="nav-label">Система</div>
            <a href="{{ route('home-delikates.admin.notifications.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.notifications.*')])>◉ Сповіщення</a>
            <a href="{{ route('home-delikates.admin.integrations.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.integrations.*')])>⚙ Інтеграції</a>
            <a href="{{ route('home-delikates.admin.team.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.team.*')])>♙ Команда та ролі</a>
            <a href="{{ route('home-delikates.admin.settings.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.settings.*')])>☷ Налаштування</a>
            <a href="{{ route('home-delikates.admin.audit.index') }}" @class(['active'=>request()->routeIs('home-delikates.admin.audit.*')])>◌ Аудит</a>
        </nav>
        <div class="sidebar-footer"><a href="{{ route('home-delikates.storefront') }}">Відкрити магазин</a><form method="post" action="{{ route('home-delikates.admin.logout') }}">@csrf<button type="submit">Вийти</button></form></div>
    </aside>
    <div class="workspace">
        <header class="topbar"><button class="menu-toggle" type="button" data-admin-menu aria-label="Відкрити меню">☰</button><h1>{{ $title }}</h1></header>
        <main class="content">
            @if(session('success'))<div class="flash">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="errors"><strong>Перевірте форму:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @include('home-delikates.admin-pages.'.$section)
        </main>
    </div>
</div>
<script>
const sidebar=document.querySelector('[data-admin-sidebar]');const backdrop=document.querySelector('[data-admin-backdrop]');document.querySelector('[data-admin-menu]')?.addEventListener('click',()=>{sidebar.classList.add('open');backdrop.classList.add('open')});backdrop?.addEventListener('click',()=>{sidebar.classList.remove('open');backdrop.classList.remove('open')});document.addEventListener('click',(event)=>{const add=event.target.closest('[data-add-variant]');if(add){const list=document.querySelector(`#${add.dataset.addVariant} .variant-list`);const row=list.querySelector('.variant-row').cloneNode(true);row.querySelectorAll('input').forEach((input)=>input.value='');list.append(row)}const remove=event.target.closest('[data-remove-variant]');if(remove&&remove.closest('.variant-list').querySelectorAll('.variant-row').length>1)remove.closest('.variant-row').remove()});
</script>
</body>
</html>
