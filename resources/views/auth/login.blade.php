<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ $faviconUrl ?: asset('POS-Software/Frontend/assets/icons/package.svg') }}">
<title>Sign in · {{ $brand['name'] }}</title>
<style>
@font-face{font-family:'Poppins';font-weight:400;font-display:swap;src:url('{{ asset('POS-Software/Frontend/assets/fonts/Poppins-Regular.ttf') }}') format('truetype')}
@font-face{font-family:'Poppins';font-weight:600;font-display:swap;src:url('{{ asset('POS-Software/Frontend/assets/fonts/Poppins-SemiBold.ttf') }}') format('truetype')}
:root{--accent:{{ $brand['accent'] }};--on-accent:{{ $brand['accentText'] }};--bg:#f4f7f4;--card:#fff;--ink:#14201a;--muted:#5d6b61;--line:#cfdad2;--err:#b3261e;--err-bg:#fdeceb}
@media(prefers-color-scheme:dark){:root{--bg:#0f1511;--card:#18211b;--ink:#f1f6f2;--muted:#a3b2a7;--line:#33433a;--err:#ff9a93;--err-bg:#3a1f1d}}
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%}
body{font-family:'Poppins',system-ui,-apple-system,'Segoe UI',sans-serif;background:var(--bg);color:var(--ink);display:grid;grid-template-columns:minmax(280px,5fr) minmax(320px,6fr);min-height:100svh;line-height:1.5}
.identity{background:var(--accent);color:var(--on-accent);padding:48px;display:flex;flex-direction:column;justify-content:space-between;gap:32px}
.mark{width:72px;height:72px;border-radius:18px;background:color-mix(in srgb,var(--on-accent) 16%,transparent);display:grid;place-items:center;font-size:32px;font-weight:600;overflow:hidden}
.mark img{width:100%;height:100%;object-fit:contain;padding:8px}
.identity h1{font-size:clamp(1.7rem,3.2vw,2.5rem);font-weight:600;line-height:1.2}
.identity p{margin-top:8px;opacity:.85;font-size:.95rem}
.panel{display:flex;align-items:center;justify-content:center;padding:32px}
form{width:min(100%,380px);display:grid;gap:18px}
form h2{font-size:1.5rem;font-weight:600}
.sub{color:var(--muted);font-size:.9rem;margin-top:-10px}
label{display:block;font-size:.85rem;font-weight:600;margin-bottom:6px}
.field input[type=email],.field input[type=password],.field input[type=text]{width:100%;padding:12px 14px;font:inherit;color:var(--ink);background:var(--card);border:1.5px solid var(--line);border-radius:10px}
.pw{position:relative}
.pw button{position:absolute;right:6px;top:50%;transform:translateY(-50%);background:none;border:0;color:var(--muted);font:inherit;font-size:.8rem;padding:6px 8px;cursor:pointer;border-radius:6px}
.pw input{padding-right:64px!important}
input:focus-visible,button:focus-visible{outline:3px solid color-mix(in srgb,var(--accent) 55%,transparent);outline-offset:2px;border-color:var(--accent)}
.remember{display:flex;align-items:center;gap:8px;font-size:.85rem;color:var(--muted)}
.remember input{width:16px;height:16px;accent-color:var(--accent)}
.submit{width:100%;padding:13px;border:0;border-radius:10px;background:var(--accent);color:var(--on-accent);font:inherit;font-weight:600;cursor:pointer}
.submit:hover{filter:brightness(.94)}
.error{background:var(--err-bg);color:var(--err);border-radius:10px;padding:10px 12px;font-size:.85rem}
@media(max-width:760px){body{grid-template-columns:1fr;grid-template-rows:auto 1fr}.identity{padding:24px;flex-direction:row;align-items:center;justify-content:flex-start;gap:16px}.mark{width:52px;height:52px;font-size:22px;border-radius:14px}.identity h1{font-size:1.2rem}.identity p{margin:0;font-size:.8rem}.identity .spacer{display:none}}
</style>
</head>
<body>
<section class="identity" aria-label="Store">
  <div class="mark" aria-hidden="true">@if($brand['logo'])<img src="{{ $brand['logo'] }}" alt="">@else{{ $brand['initial'] }}@endif</div>
  <div class="spacer"></div>
  <div><h1>{{ $brand['store'] }}</h1><p>{{ $brand['name'] }} · {{ $brand['subtitle'] }}</p></div>
</section>
<main class="panel">
<form method="POST" action="{{ route('login.submit') }}">
@csrf
<h2>Sign in</h2>
<p class="sub">Use the account your store owner created for you.</p>
@if($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
<div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></div>
<div class="field"><label for="password">Password</label><div class="pw"><input id="password" type="password" name="password" autocomplete="current-password" required><button type="button" id="togglePw" aria-controls="password" aria-pressed="false">Show</button></div></div>
<label class="remember"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
<button class="submit" type="submit">Sign in</button>
</form>
</main>
<script>
(function(){var b=document.getElementById('togglePw'),i=document.getElementById('password');b.addEventListener('click',function(){var s=i.type==='password';i.type=s?'text':'password';b.textContent=s?'Hide':'Show';b.setAttribute('aria-pressed',s?'true':'false')})})();
</script>
</body>
</html>
