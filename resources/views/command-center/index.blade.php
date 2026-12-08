<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>My Command Center - Personal AI Assistant</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <header class="border-b border-slate-800 bg-slate-900/80 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-500 font-bold text-slate-950">
                    AI
                </div>
                <div>
                    <h1 class="text-lg font-bold tracking-tight text-white">My Command Center</h1>
                    <p class="text-xs text-slate-400">Halo, {{ auth()->user()->name }} — Pengingat & prioritas jadwalmu terpantau.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-700 px-3.5 py-2 text-xs font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-6 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-teal-500/30 bg-teal-500/10 px-4 py-3 text-sm text-teal-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Kolom Prioritas Jadwal -->
            <section class="space-y-4 lg:col-span-7">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-white">Prioritas Jadwal Aktif</h2>
                    <span class="rounded-full bg-slate-800 px-3 py-1 text-xs text-slate-300">
                        {{ $schedules->count() }} agenda
                    </span>
                </div>

                @forelse ($schedules as $schedule)
                    @php
                        $badgeColor = match($schedule->priority_level) {
                            'high' => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
                            'medium' => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
                            default => 'bg-slate-700/60 text-slate-300 border-slate-600',
                        };
                    @endphp
                    <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5 shadow-lg">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-md border px-2.5 py-0.5 text-xs font-semibold uppercase {{ $badgeColor }}">
                                        {{ $schedule->priority_level }} ({{ $schedule->priority_score }})
                                    </span>
                                    <span class="text-xs text-slate-400">
                                        {{ $schedule->starts_at->format('d M Y, H:i') }} WIB
                                    </span>
                                </div>

                                <h3 class="mt-2 text-base font-semibold text-white">{{ $schedule->title }}</h3>

                                @if ($schedule->remind_at)
                                    <p class="mt-1 text-xs text-teal-400">
                                        Pengingat: {{ $schedule->remind_at->format('d M Y, H:i') }}
                                    </p>
                                @endif

                                @if ($schedule->attachment_path)
                                    <a href="{{ asset('storage/' . $schedule->attachment_path) }}" target="_blank"
                                        class="mt-2.5 inline-flex items-center gap-1.5 rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1 text-xs text-teal-300 transition hover:border-teal-500">
                                        Lampiran: {{ $schedule->attachment_name ?? 'Lihat File' }}
                                    </a>
                                @endif
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <form method="POST" action="{{ route('command-center.schedules.complete', $schedule) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-medium text-slate-200 transition hover:bg-teal-600 hover:text-white">
                                        Selesai
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('command-center.schedules.destroy', $schedule) }}"
                                    onsubmit="return confirm('Yakin ingin menghapus jadwal ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-1.5 text-xs font-medium text-rose-300 transition hover:bg-rose-600 hover:text-white">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>

                        <details class="mt-3 rounded-xl border border-slate-800/90 bg-slate-950/60 px-3.5 py-2.5">
                            <summary class="cursor-pointer text-xs font-medium text-slate-400 transition hover:text-teal-300">
                                Edit tanggal, jam, atau prioritas
                            </summary>

                            <form method="POST" action="{{ route('command-center.schedules.update', $schedule) }}"
                                class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                                @csrf
                                @method('PATCH')

                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-[11px] text-slate-400">Tanggal & Jam Mulai</label>
                                    <input type="datetime-local" name="starts_at"
                                        value="{{ $schedule->starts_at->format('Y-m-d\TH:i') }}" required
                                        class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white outline-none focus:border-teal-500">
                                </div>

                                <div>
                                    <label class="mb-1 block text-[11px] text-slate-400">Prioritas</label>
                                    <select name="priority_level"
                                        class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white outline-none focus:border-teal-500">
                                        <option value="high" @selected($schedule->priority_level === 'high')>HIGH</option>
                                        <option value="medium" @selected($schedule->priority_level === 'medium')>MEDIUM</option>
                                        <option value="low" @selected($schedule->priority_level === 'low')>LOW</option>
                                    </select>
                                </div>

                                <div class="flex justify-end sm:col-span-3">
                                    <button type="submit"
                                        class="rounded-lg bg-teal-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-teal-500">
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </details>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-800 bg-slate-900/40 p-8 text-center">
                        <p class="text-sm text-slate-400">Belum ada jadwal aktif. Kirim pesan jadwal atau lampirkan surat undangan di sebelah kanan.</p>
                    </div>
                @endforelse
            </section>

            <!-- Kolom Pengingat & Chat Asisten -->
            <aside class="space-y-6 lg:col-span-5">
                <!-- Pengingat Terdekat -->
                <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-teal-400">Pengingat 24 Jam Ke Depan</h2>
                    <div class="mt-3 space-y-2.5">
                        @forelse ($upcomingReminders as $reminder)
                            <div class="rounded-xl bg-slate-950/80 px-3.5 py-2.5 text-xs">
                                <p class="font-medium text-slate-200">{{ $reminder->title }}</p>
                                <p class="mt-0.5 text-slate-400">Mulai {{ $reminder->starts_at->diffForHumans() }} ({{ $reminder->starts_at->format('H:i') }})</p>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">Tidak ada pengingat mendesak dalam 24 jam ke depan.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Chat Intake Asisten -->
                <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                    <h2 class="text-sm font-semibold text-white">Chat Pengingat Jadwal</h2>
                    <p class="mt-0.5 text-xs text-slate-400">Contoh: "Hari kamis jam 8 pagi ada rapat" atau kirim foto/PDF surat undangan.</p>

                    <div class="mt-4 max-h-64 space-y-2.5 overflow-y-auto rounded-xl bg-slate-950 p-3.5">
                        @forelse ($messages as $msg)
                            <div class="{{ $msg->role === 'user' ? 'ml-6 bg-teal-600/20 text-teal-100 border-teal-500/30' : 'mr-6 bg-slate-900 text-slate-200 border-slate-800' }} rounded-xl border px-3 py-2 text-xs">
                                <p class="mb-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                                    {{ $msg->role === 'user' ? 'Kamu' : 'Asisten' }}
                                </p>
                                <p>{{ $msg->content }}</p>

                                @if ($msg->attachment_path)
                                    <a href="{{ asset('storage/' . $msg->attachment_path) }}" target="_blank"
                                        class="mt-1.5 inline-block text-[11px] text-teal-300 underline hover:text-teal-200">
                                        File: {{ $msg->attachment_name ?? 'Lihat Lampiran' }}
                                    </a>
                                @endif
                            </div>
                        @empty
                            <p class="text-center text-xs text-slate-500">Mulai ketik jadwal atau lampirkan file di bawah.</p>
                        @endforelse
                    </div>

                    <form method="POST" action="{{ route('command-center.chat') }}" enctype="multipart/form-data" class="mt-3 space-y-2">
                        @csrf
                        <div class="flex gap-2">
                            <input type="text" name="message" placeholder="Tulis jadwal pengingat atau catatan..."
                                class="min-w-0 flex-1 rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-xs text-white placeholder-slate-500 outline-none focus:border-teal-500">
                            <button type="submit" class="rounded-xl bg-teal-500 px-4 py-2.5 text-xs font-semibold text-slate-950 transition hover:bg-teal-400">
                                Kirim
                            </button>
                        </div>

                        <div class="flex items-center justify-between gap-2 rounded-xl border border-dashed border-slate-800 bg-slate-950/70 px-3 py-2">
                            <input type="file" name="attachment" accept=".pdf,.doc,.docx,.txt,.md,.jpg,.jpeg,.png,.webp"
                                class="block w-full text-[11px] text-slate-400 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-800 file:px-2.5 file:py-1 file:text-[11px] file:font-medium file:text-teal-300 hover:file:bg-slate-700">
                        </div>
                    </form>
                </div>
            </aside>
        </div>
    </main>
</body>
</html>