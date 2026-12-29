<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login | TCO Toyota</title><link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}"><link rel="stylesheet" href="{{ asset('assets/css/admin-studio.css') }}?v=20261229b"></head>
<body class="login-page"><main class="login-card"><div class="brand">TCO <span>TOYOTA</span></div><h1>Masuk ke Admin Panel</h1>
<form method="post" action="{{ route('login.submit') }}">@csrf
<label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
<label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required>
@foreach ($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<button class="primary" type="submit">Masuk</button></form></main></body></html>
