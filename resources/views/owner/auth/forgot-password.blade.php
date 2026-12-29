@php
    $brand = \App\Models\SiteSetting::current();
    $brandName = $brand->business_name ?: config('app.name');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password | {{ $brandName }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/tokens.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/components.css') }}" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3" style="background: #F8F3EA;">
<main class="w-100" style="max-width: 440px;">
    <div class="card brand-card rounded-4 shadow-lg p-4 p-md-5">
        <h1 class="h4 mb-2">Reset Owner Password</h1>
        <p class="small text-muted-brand mb-4">Enter your owner email address and we will send you a password reset link.</p>

        @if(session('status'))
            <div class="alert alert-success small rounded-3">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger small rounded-3">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('owner.password.email') }}" class="d-flex flex-column gap-3">
            @csrf
            <div>
                <label for="email" class="form-label fw-medium">Owner Email</label>
                <input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" required autofocus>
            </div>
            <button type="submit" class="btn btn-brand w-100">Send Password Reset Link</button>
        </form>

        <div class="text-center mt-4">
            <a href="{{ route('owner.login') }}" class="small text-muted-brand text-decoration-none">&larr; Back to Login</a>
        </div>
    </div>
</main>
</body>
</html>
