@extends('layouts.auth')

@section('title', 'Login')

@section('content')
    <h2 class="text-xl font-bold text-slate-900">Selamat datang kembali</h2>
    <p class="mt-1 text-sm text-slate-500">Masuk untuk melanjutkan aktivitasmu.</p>

    @if ($errors->any())
        <div class="mt-5 rounded-lg bg-red-50 p-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                required autofocus autocomplete="username"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
        </div>

        <div>
            <label for="password" class="mb-2 block text-sm font-medium text-slate-700">Password</label>
            <div class="flex items-center rounded-xl border border-slate-200 transition focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-100">
                <input id="password" name="password" type="password"
                    required autocomplete="current-password"
                    class="min-w-0 flex-1 rounded-l-xl border-0 bg-transparent px-4 py-3 text-sm outline-none focus:ring-0">
                <button type="button" onclick="togglePassword('password', this)"
                    class="flex shrink-0 items-center justify-center px-4 py-3 text-slate-400 hover:text-teal-600"
                    aria-label="Lihat password">
                    <svg class="eye-icon h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-7 9.75-7 9.75 7 9.75 7-3.5 7-9.75 7-9.75-7-9.75-7Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300 text-teal-600">
            Ingat saya
        </label>

        <button type="submit"
            class="w-full rounded-xl bg-slate-900 px-4 py-3 font-semibold text-white transition hover:bg-teal-700">
            Masuk ke akun
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-teal-700 hover:underline">Daftar sekarang</a>
    </p>
@endsection
