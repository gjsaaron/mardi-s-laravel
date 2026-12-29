@php
    $brand = \App\Models\SiteSetting::current();
    $brandName = $brand->business_name ?: config('app.name');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set New Password | {{ $brandName }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/tokens.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/components.css') }}" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3" style="background: #F8F3EA;">
<main class="w-100" style="max-width: 440px;">
    <div class="card brand-card rounded-4 shadow-lg p-4 p-md-5">
        <h1 class="h4 mb-2">Choose a New Password</h1>
        <p class="small text-muted-brand mb-4">Use at least 8 characters for your owner account.</p>

        @if($errors->any())
            <div class="alert alert-danger small rounded-3">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('owner.password.update') }}" class="d-flex flex-column gap-3">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label for="email" class="form-label fw-medium">Email</label>
                <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $email) }}" required>
            </div>
            <div>
                <label for="password" class="form-label fw-medium">New Password</label>
                <input id="password" name="password" type="password" class="form-control" required minlength="8">
            </div>
            <div>
                <label for="password_confirmation" class="form-label fw-medium">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required minlength="8">
            </div>
            <button type="submit" class="btn btn-brand w-100">Update Password</button>
        </form>
    </div>
</main>
</body>
</html>
