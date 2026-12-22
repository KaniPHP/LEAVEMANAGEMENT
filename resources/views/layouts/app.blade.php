<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-id" content="{{ auth()->id() }}">
    <script>
        window.REVERB_APP_KEY='{{ env('REVERB_APP_KEY') }}';
        window.REVERB_HOST='{{ env('REVERB_HOST', '127.0.0.1') }}';
        window.REVERB_PORT={{ env('REVERB_PORT', 8080) }};
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>@yield('title', 'PeopleHub') - Employee Management</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root{--ink:#17213b;--muted:#7b839a;--line:#edf0f7;--purple:#7259d9;--purple2:#5b43be;--bg:#f7f8fc}
        *{box-sizing:border-box} body{margin:0;font-family:"Manrope",sans-serif;color:var(--ink);background:var(--bg)}
        [aria-invalid="true"]{border-color:#d84d66!important;box-shadow:0 0 0 3px rgba(216,77,102,.08)!important}
        a{text-decoration:none;color:inherit} button,input,select{font:inherit}
        .shell{min-height:100vh;display:grid;grid-template-columns:232px 1fr}
        .sidebar{position:fixed;inset:0 auto 0 0;width:232px;background:#fff;border-right:1px solid var(--line);padding:28px 18px;display:flex;flex-direction:column;z-index:20}
        .brand{display:flex;align-items:center;gap:10px;padding:0 10px 34px;font-size:20px;font-weight:800}
        .brand-mark{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#8068e8,#ed87bb);display:grid;place-items:center;color:#fff;font-size:18px}
        .nav-label{font-size:11px;text-transform:uppercase;color:#a7adbd;letter-spacing:.12em;padding:0 12px 8px}
        .nav{display:flex;flex-direction:column;gap:5px}.nav a{display:flex;align-items:center;gap:12px;padding:11px 13px;border-radius:10px;color:#788097;font-size:14px;font-weight:600}
        .nav a.active,.nav a:hover{background:#f1effb;color:var(--purple)}.nav-icon{width:18px;text-align:center}
        .side-footer{margin-top:auto}.profile-mini{display:flex;align-items:center;gap:10px;padding:10px;border-radius:12px;background:#fafbfe}
        .avatar{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#65bff7,#a479df);display:grid;place-items:center;color:#fff;font-weight:800;font-size:13px}
        .profile-mini strong{display:block;font-size:13px}.profile-mini span{display:block;color:var(--muted);font-size:11px;margin-top:2px}
        .main{grid-column:2;min-width:0}.topbar{height:78px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 38px}
        .topbar h1{font-size:20px;margin:0}.top-actions{display:flex;align-items:center;gap:12px}.icon-btn{width:40px;height:40px;border:1px solid var(--line);border-radius:10px;background:#fff;display:grid;place-items:center}
        .logout-btn{border:0;background:none;color:#9a84d9;font-weight:700;cursor:pointer;padding:10px}
        .content{padding:28px 38px 40px}.mobile-menu{display:none;border:0;background:#fff;font-size:22px}
        .flash{margin-bottom:18px;padding:13px 16px;border-radius:10px;background:#ecfdf5;border:1px solid #bbf7d0;color:#16804a;font-size:14px}
        .card{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 8px 28px rgba(49,53,83,.04);min-width:0}
        .content-grid>*,.leave-grid>*,.layout>*{min-width:0}
        .layout-filter{display:flex;justify-content:flex-end;margin-bottom:12px}
        .layout-pagination{margin-top:12px}
        @media(min-width:901px){.layout-pagination{margin-left:338px}}
        .btn{border:0;border-radius:10px;padding:11px 16px;font-weight:700;font-size:13px;display:inline-flex;align-items:center;justify-content:center;gap:8px;cursor:pointer}
        .btn-primary{background:linear-gradient(135deg,var(--purple),#8b6be6);color:#fff}.btn-secondary{background:#f4f3fa;color:#66569d}.btn-danger{background:#fff0f2;color:#d84d66}
        .pagination-bar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:16px;flex-wrap:wrap}.pagination-range{font-size:12px;font-weight:700;color:var(--muted)}.pagination-controls{display:flex;align-items:center;gap:6px;flex-wrap:wrap}.pagination-btn{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 11px;border:1px solid var(--line);border-radius:8px;background:#fff;color:var(--ink);font-size:12px;font-weight:700}a.pagination-btn:hover{border-color:#d9d2f5;color:var(--purple)}.pagination-btn.is-active{background:var(--purple);border-color:var(--purple);color:#fff}.pagination-btn.is-disabled{color:#c0c5d4;background:#fafbfe;pointer-events:none}.pagination-dots{padding:0 4px;color:var(--muted);font-size:12px}
        .notification-wrap{position:relative}.notification-badge{position:absolute;top:-5px;right:-5px;min-width:18px;height:18px;border-radius:9px;background:#e86f91;color:#fff;font-size:10px;display:grid;place-items:center;border:2px solid #fff}.notification-menu{display:none;position:absolute;right:0;top:48px;width:340px;max-height:420px;overflow:auto;background:#fff;border:1px solid var(--line);border-radius:12px;box-shadow:0 18px 45px rgba(49,53,83,.14);z-index:50}.notification-menu.open{display:block}.notification-item{display:block;padding:12px 14px;border-bottom:1px solid var(--line);font-size:12px;position:relative}.notification-item.unread{background:#f4f1ff;border-left:3px solid #7259d9;font-weight:700}.notification-item.read{background:#fff;color:#7b839a;border-left:3px solid transparent}.notification-item strong{display:block;margin-bottom:3px}.notification-item span{color:var(--muted);font-size:10px}.notification-status{float:right;font-size:9px;text-transform:uppercase;color:#7259d9}.notification-item.read .notification-status{color:#a7adbd}.notification-head{display:flex;justify-content:space-between;align-items:center;padding:12px 14px;border-bottom:1px solid var(--line);font-size:12px;font-weight:800}.notification-head button{border:0;background:none;color:var(--purple);font-size:10px;font-weight:700;cursor:pointer}
        @media(max-width:900px){.shell{grid-template-columns:1fr}.sidebar{transform:translateX(-100%);transition:.25s}.sidebar.open{transform:translateX(0);box-shadow:20px 0 40px rgba(30,38,70,.12)}.main{grid-column:1}.mobile-menu{display:block}.topbar{padding:0 20px}.content{padding:22px 20px}}
        @media(max-width:600px){.topbar h1{font-size:17px}.top-actions .icon-btn{display:none}.content{padding:18px 14px}.profile-mini span{display:none}}
    </style>
</head>
<body>
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <a href="{{ route('dashboard') }}" class="brand"><span class="brand-mark">P</span> PeopleHub</a>
        <div class="nav-label">Workspace</div>
        <nav class="nav">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><span class="nav-icon">◫</span> Dashboard</a>
            @if(auth()->user()->is_admin)
                <a href="{{ route('employees.index') }}" class="{{ request()->routeIs('employees.*') ? 'active' : '' }}"><span class="nav-icon">♙</span> Employees</a>
                <a href="{{ route('leave-types.index') }}" class="{{ request()->routeIs('leave-types.*') ? 'active' : '' }}"><span class="nav-icon">◈</span> Leave Types</a>
                <a href="{{ route('leave-requests.index') }}" class="{{ request()->routeIs('leave-requests.*') ? 'active' : '' }}"><span class="nav-icon">✓</span> Leave Requests</a>
            @else
                <a href="{{ route('leaves.index') }}" class="{{ request()->routeIs('leaves.*') ? 'active' : '' }}"><span class="nav-icon">◷</span> My Leaves</a>
            @endif
        </nav>
        <div class="side-footer">
            <div class="profile-mini">
                <div class="avatar">{{ strtoupper(substr(auth()->user()->name,0,2)) }}</div>
                <div><strong>{{ auth()->user()->name }}</strong><span>{{ auth()->user()->designation ?? 'Employee' }}</span></div>
            </div>
        </div>
    </aside>
    <main class="main">
        <header class="topbar">
            <div style="display:flex;align-items:center;gap:10px"><button class="mobile-menu" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button><h1>@yield('page-title')</h1></div>
            <div class="top-actions">
                <div class="notification-wrap">
                    <button class="icon-btn" type="button" title="Notifications" onclick="document.querySelector('.notification-menu').classList.toggle('open')">♡</button>
                    @if(auth()->user()->unreadNotifications->count())
                        <span class="notification-badge">{{ auth()->user()->unreadNotifications->count() }}</span>
                    @endif
                    <div class="notification-menu">
                        <div class="notification-head"><span>Notifications</span>
                            <form class="mark-notifications-read" method="POST" action="{{ route('notifications.read') }}">@csrf<button type="submit">Mark all read</button></form>
                        </div>
                        @forelse(auth()->user()->notifications->take(8) as $notification)
                            <a class="notification-item {{ is_null($notification->read_at)?'unread':'read' }}"
                               data-notification-id="{{ $notification->id }}"
                               data-read-url="{{ route('notifications.read-one', $notification->id) }}"
                               href="{{ $notification->data['url'] ?? route('dashboard') }}">
                                <strong>{{ $notification->data['message'] ?? 'Leave update' }}</strong>
                                <span>{{ $notification->created_at->diffForHumans() }}</span>
                                <span class="notification-status">{{ is_null($notification->read_at)?'Unread':'Read' }}</span>
                            </a>
                        @empty
                            <div class="notification-item" style="text-align:center;color:var(--muted)">No notifications</div>
                        @endforelse
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-btn">Log out</button></form>
            </div>
        </header>
        <div class="content">
            @yield('content')
        </div>
    </main>
</div>
<script>
@if(session('success'))
Swal.fire({icon:'success',title:@js(session('success')),timer:1800,showConfirmButton:false});
@endif
@if(session('error'))
Swal.fire({icon:'error',title:'Unable to complete',text:@js(session('error'))});
@endif

function clearInlineErrors(form) {
    form.querySelectorAll('.ajax-field-error').forEach(function (element) { element.remove(); });
    form.querySelectorAll('[aria-invalid="true"]').forEach(function (field) {
        field.removeAttribute('aria-invalid');
    });
}

function showInlineErrors(form, errors) {
    clearInlineErrors(form);
    if (!errors) return;
    Object.entries(errors).forEach(function ([name, messages]) {
        const field = form.elements.namedItem(name);
        if (!field) return;
        field.setAttribute('aria-invalid', 'true');
        const wrapper = field.closest('.field') || field.parentElement;
        const message = document.createElement('div');
        message.className = 'field-error ajax-field-error';
        message.style.cssText = 'color:#d84d66;font-size:11px;margin-top:6px';
        message.textContent = Array.isArray(messages) ? messages[0] : messages;
        wrapper.appendChild(message);
    });
}

async function submitAjaxForm(form) {
    if (form.dataset.submitting === 'true') return;
    form.dataset.submitting = 'true';
    const submitter = form.querySelector('[type="submit"], button:not([type])');
    if (submitter) submitter.disabled = true;
    clearInlineErrors(form);

    try {
        const response = await fetch(form.action, {
            method: form.method,
            body: new FormData(form),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });
        const data = await response.json();
        if (!response.ok) {
            throw data;
        }
        await Swal.fire({icon:'success', title:data.message || 'Completed', timer:1200, showConfirmButton:false});
        window.location.href = data.redirect || window.location.href;
    } catch (error) {
        showInlineErrors(form, error.errors);
        if (error.errors) {
            return;
        }
        const message = error.message || (error.errors ? Object.values(error.errors).flat().join(' ') : 'Please check the form fields.');
        Swal.fire({icon:'error', title:'Unable to complete', text:message});
    } finally {
        form.dataset.submitting = 'false';
        if (submitter) submitter.disabled = false;
    }
}

document.querySelectorAll('.ajax-form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        submitAjaxForm(form);
    });
});

document.querySelectorAll('.delete-confirm').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var currentForm = this;
        Swal.fire({
            title: 'Are you sure?',
            text: currentForm.dataset.confirmText || 'This record will be deleted.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#7259d9',
            cancelButtonColor: '#a7adbd',
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel'
        }).then(function (result) {
            if (result.isConfirmed) {
                submitAjaxForm(currentForm);
            }
        });
    });
});

const markReadForm = document.querySelector('.mark-notifications-read');
if (markReadForm) {
    markReadForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (this.dataset.submitting === 'true') return;
        this.dataset.submitting = 'true';
        try {
            await fetch(this.action, {
                method: 'POST',
                body: new FormData(this),
                headers: {'X-Requested-With':'XMLHttpRequest','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}
            });
            document.querySelectorAll('.notification-badge').forEach(function (badge) { badge.remove(); });
            document.querySelectorAll('.notification-item.unread').forEach(function (item) {
                item.classList.remove('unread');
                item.classList.add('read');
                const status = item.querySelector('.notification-status');
                if (status) status.textContent = 'Read';
            });
        } finally {
            this.dataset.submitting = 'false';
        }
    });
}

document.querySelector('.notification-menu')?.addEventListener('click', async function (event) {
    const item = event.target.closest('.notification-item[data-read-url]');
    if (!item) return;

    event.preventDefault();
    const targetUrl = item.href;

        if (item.classList.contains('unread')) {
            try {
                const response = await fetch(item.dataset.readUrl, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                const data = await response.json();
                if (response.ok) {
                    item.classList.remove('unread');
                    item.classList.add('read');
                    const status = item.querySelector('.notification-status');
                    if (status) status.textContent = 'Read';

                    const badge = document.querySelector('.notification-badge');
                    if (badge) {
                        const count = Math.max(0, Number(data.count));
                        if (count > 0) {
                            badge.textContent = String(count);
                        } else {
                            badge.remove();
                        }
                    }
                }
            } catch (error) {
                console.error('Unable to mark notification as read', error);
            }
        }

        window.location.href = targetUrl;
});
</script>
</body>
</html>
