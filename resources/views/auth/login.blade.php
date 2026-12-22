<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in - PeopleHub</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800" rel="stylesheet">
    <style>
        *{box-sizing:border-box} body{margin:0;font-family:"Manrope",sans-serif;color:#17213b;background:#f8f9fd}
        .login-page{min-height:100vh;display:grid;grid-template-columns:minmax(380px,44%) 1fr}.login-panel{background:#fff;display:flex;align-items:center;justify-content:center;padding:48px}
        .login-box{width:min(390px,100%)}.brand{display:flex;align-items:center;gap:10px;font-size:20px;font-weight:800;margin-bottom:58px}.brand-mark{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#8068e8,#ed87bb);display:grid;place-items:center;color:#fff}
        h1{font-size:32px;margin:0 0 8px}.subtitle{color:#9298a9;margin:0 0 34px;font-size:14px}.field{margin-bottom:18px}.field label{display:block;font-size:12px;font-weight:700;margin-bottom:8px}.field input{width:100%;height:48px;border:1px solid #e7e9f1;border-radius:10px;padding:0 14px;outline:none}.field input:focus{border-color:#8068e8;box-shadow:0 0 0 3px #8068e81a}
        .options{display:flex;justify-content:space-between;align-items:center;font-size:12px;margin:4px 0 24px}.options label{display:flex;align-items:center;gap:7px}.submit{width:100%;height:48px;border:0;border-radius:10px;background:linear-gradient(135deg,#7259d9,#8f73e7);color:#fff;font-weight:800;cursor:pointer}
        .error{font-size:12px;color:#d84d66;margin:8px 0}.visual{position:relative;overflow:hidden;background:linear-gradient(145deg,#ecedff 0%,#dcd9ff 45%,#f6ddeb 100%);display:flex;align-items:center;justify-content:center}
        .visual:before,.visual:after{content:"";position:absolute;border-radius:50%;filter:blur(4px)}.visual:before{width:440px;height:440px;background:#b9acf9;opacity:.55;right:-100px;top:-130px}.visual:after{width:300px;height:300px;background:#f3a8c8;opacity:.55;left:-70px;bottom:-100px}
        .hero-card{position:relative;width:min(520px,78%);border-radius:24px;background:rgba(255,255,255,.78);box-shadow:0 24px 70px rgba(92,82,156,.18);padding:26px;backdrop-filter:blur(10px)}
        .hero-card h2{margin:0 0 22px;font-size:20px}.team-row{display:flex;align-items:center;gap:12px;padding:13px 0;border-top:1px solid #eceafa}.team-avatar{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;color:#fff;font-weight:800}.team-row strong{display:block;font-size:13px}.team-row span{display:block;color:#9298a9;font-size:11px;margin-top:3px}.tag{margin-left:auto;color:#6e58c5;background:#eeebfb;padding:6px 9px;border-radius:8px;font-size:10px;font-weight:700}
        @media(max-width:800px){.login-page{grid-template-columns:1fr}.visual{display:none}.login-panel{min-height:100vh}.brand{margin-bottom:38px}}
    </style>
</head>
<body>
<main class="login-page">
    <section class="login-panel">
        <div class="login-box">
            <div class="brand"><span class="brand-mark">P</span> PeopleHub</div>
            <h1>Welcome back</h1><p class="subtitle">Sign in to manage your team.</p>
            <form method="POST" action="{{ route('login.submit') }}">@csrf
                <div class="field"><label for="email">Email address <span style="color:#d84d66">*</span></label><input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@company.com" required autofocus>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field"><label for="password">Password <span style="color:#d84d66">*</span></label><input id="password" type="password" name="password" placeholder="Enter your password" required></div>
                <div class="options"><label><input type="checkbox" name="remember"> Remember me</label></div>
                <button class="submit" type="submit">Sign in</button>
            </form>
        </div>
    </section>
    <section class="visual">
        <div><h2 class="text-center">Sai Techno Solutions</h2>
            <!-- <div class="team-row"><div class="team-avatar" style="background:#67b9ef">AS</div><div><strong>Ava Simmons</strong><span>Product Designer</span></div><span class="tag">Design</span></div>
            <div class="team-row"><div class="team-avatar" style="background:#8170da">JT</div><div><strong>James Taylor</strong><span>Frontend Developer</span></div><span class="tag">Engineering</span></div>
            <div class="team-row"><div class="team-avatar" style="background:#ed91ad">ML</div><div><strong>Mia Lewis</strong><span>People Manager</span></div><span class="tag">People</span></div> -->
        </div>
    </section>
</main>
</body>
</html>
