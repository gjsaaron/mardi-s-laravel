@php
    $brand = \App\Models\SiteSetting::current();
    $brandName = $brand->business_name ?: config('app.name');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Owner Login | {{ $brandName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/tokens.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/components.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/owner.css') }}" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3" style="background: linear-gradient(135deg, #F8F3EA 0%, #EFE5D4 100%);">
<main class="w-100" style="max-width: 440px;">
    <div class="card brand-card leaf-frame rounded-4 shadow-lg p-4 p-md-5">
        <div class="text-center mb-4">
            <a href="{{ route('home') }}" class="d-inline-block mb-3">
                <img src="{{ asset('assets/images/logo.png') }}" alt="{{ $brandName }}" style="height: 68px; width: auto;">
            </a>
            <h1 class="h3 mb-1">Owner Portal</h1>
            <p class="small text-muted-brand mb-0">Sign in to manage bookings, calendar, inventory &amp; loyalty.</p>
        </div>

        @if(session('status'))
            <div class="alert alert-success small rounded-3">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger small rounded-3">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('owner.login.post') }}" class="d-flex flex-column gap-3">
            @csrf
            <div>
                <label for="email" class="form-label fw-medium">Owner Email</label>
                <input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div>
                <div class="d-flex justify-content-between align-items-center">
                    <label for="password" class="form-label fw-medium mb-1">Password</label>
                    <a href="{{ route('owner.password.request') }}" class="small text-decoration-none">Forgot password?</a>
                </div>
                <input id="password" name="password" type="password" class="form-control" required autocomplete="current-password">
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                <label class="form-check-label small" for="remember">Keep me signed in on this device</label>
            </div>
            <button type="submit" class="btn btn-brand w-100 py-2">
                <i class="bi bi-box-arrow-in-right me-1"></i>Sign In
            </button>
        </form>

        <div class="text-center mt-4 pt-3 border-top">
            <a href="{{ route('home') }}" class="small text-muted-brand text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>Back to Customer Website
            </a>
        </div>
    </div>
</main>
</body>
</html>
