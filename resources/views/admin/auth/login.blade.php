<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in · Portfolio admin</title>
    <x-admin.head-assets />
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 px-4 font-sans antialiased">
    <div class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-slate-900 text-lg font-bold text-white">SN</div>
            <h1 class="text-xl font-semibold text-slate-900">Portfolio admin</h1>
            <p class="mt-1 text-sm text-slate-500">Sign in to manage your content</p>
        </div>
        <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            @error('email')
                <div class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</div>
            @enderror
            <label class="block space-y-1.5">
                <span class="text-sm font-medium text-slate-700">Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input">
            </label>
            <label class="block space-y-1.5">
                <span class="text-sm font-medium text-slate-700">Password</span>
                <input type="password" name="password" required autocomplete="current-password" class="input">
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300"> Remember me
            </label>
            <button type="submit" class="btn-primary w-full justify-center">Sign in</button>
        </form>
    </div>
</body>
</html>
