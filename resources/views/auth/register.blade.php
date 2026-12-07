@extends('layouts.auth')

@section('title', 'Register')

@section('content')
    <h2 class="text-xl font-bold text-slate-900">Buat akun baru</h2>
    <p class="mt-1 text-sm text-slate-500">Mulai kelola aktivitasmu dengan lebih teratur.</p>

    @if ($errors->any())
        <div class="mt-5 rounded-lg bg-red-50 p-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="name" class="mb-2 block text-sm font-medium text-slate-700">Nama lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}"
                required autofocus autocomplete="name"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
        </div>

        <div>
            <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                required autocomplete="username"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
        </div>

        <div>
            <label for="password" class="mb-2 block text-sm font-medium text-slate-700">Password</label>
            <div class="flex items-center rounded-xl border border-slate-200 transition focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-100">
                <input id="password" name="password" type="password"
                    required autocomplete="new-password"
                    class="min-w-0 flex-1 rounded-l-xl border-0 bg-transparent px-4 py-3 text-sm outline-none focus:ring-0">
                <button type="button" onclick="togglePassword('password', this)"
                    class="flex shrink-0 items-center justify-center px-4 py-3 text-slate-400 hover:text-teal-600"
                    aria-label="Lihat password">
                    <svg class="eye-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>
        </div>

        <div>
            <label for="password_confirmation" class="mb-2 block text-sm font-medium text-slate-700">Konfirmasi password</label>
            <div class="flex items-center rounded-xl border border-slate-200 transition focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-100">
                <input id="password_confirmation" name="password_confirmation" type="password"
                    required autocomplete="new-password"
                    class="min-w-0 flex-1 rounded-l-xl border-0 bg-transparent px-4 py-3 text-sm outline-none focus:ring-0">
                <button type="button" onclick="togglePassword('password_confirmation', this)"
                    class="flex shrink-0 items-center justify-center px-4 py-3 text-slate-400 hover:text-teal-600"
                    aria-label="Lihat password">
                    <svg class="eye-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>
        </div>

        <button type="submit"
            class="w-full rounded-xl bg-slate-900 px-4 py-3 font-semibold text-white transition hover:bg-teal-700">
            Buat akun
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-teal-700 hover:underline">Masuk</a>
    </p>
@endsection
