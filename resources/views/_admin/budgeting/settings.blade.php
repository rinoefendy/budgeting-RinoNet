@extends('_admin.budgeting.layout')

@php
    use App\Constants\UserConst;
    use App\Usecase\Budgeting\BudgetingHelper;
    $isSuperAdmin = auth()->user() && (int) auth()->user()->access_type === UserConst::SUPERADMIN;
@endphp

@section('content')
    <div class="mb-5">
        <h1 class="rn-page-title font-extrabold tracking-tight text-[#052659] dark:text-white">Pengaturan & Log Audit</h1>
        <p class="text-xs sm:text-sm text-[#5483B3] dark:text-[#C1E8FF]/80 mt-0.5">Backup/Restore state JSON, log aktivitas permanen, dan manajemen pengguna.</p>
    </div>

    {{-- Tabs (Pure System & Audit; Mutasi Kas moved to Riwayat) --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-[#7DA0CA]/35 pb-3 mb-6" role="tablist">
        @foreach ([
            'backup' => 'Backup & Restore',
            'activity' => 'Log Aktivitas Aplikasi',
        ] as $key => $label)
            <a href="{{ route('admin.settings.index', ['tab' => $key, 'month' => $month]) }}"
               role="tab"
               aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
               class="min-h-[44px] inline-flex items-center px-4 rounded-xl text-sm font-bold transition-colors {{ $tab === $key ? 'btn-rn-primary' : 'btn-rn-glass' }}">
                {{ $label }}
            </a>
        @endforeach
        @if ($isSuperAdmin)
            <a href="{{ route('admin.users.index') }}"
               class="min-h-[44px] inline-flex items-center px-4 rounded-xl text-sm font-bold btn-rn-glass">
                Kelola Pengguna
            </a>
        @endif
    </div>

    @if ($tab === 'backup')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Backup --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 space-y-4">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Backup Data (JSON)</h2>
                <p class="text-sm text-slate-600 dark:text-slate-400">
                    Unduh seluruh state budgeting (laporan kas harian, pengeluaran, anggaran 3 periode, notifikasi, dan log aktivitas) ke dalam satu file JSON yang kompatibel untuk pemulihan.
                </p>
                <a href="{{ route('admin.settings.backup') }}" class="inline-flex items-center justify-center min-h-[44px] px-5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                    Unduh Backup JSON
                </a>
            </section>

            {{-- Restore --}}
            <section class="bg-white dark:bg-slate-900 border border-rose-200 dark:border-rose-900/70 rounded-xl p-6 space-y-4">
                <h2 class="text-base font-bold text-rose-800 dark:text-rose-400">Restore Data (Menimpa Seluruh Data)</h2>
                @if (! $isSuperAdmin)
                    <p class="text-sm text-slate-600 dark:text-slate-400">
                        Fitur Restore hanya dapat dijalankan oleh <strong>Super Admin</strong> untuk menjaga keamanan data keuangan.
                    </p>
                @else
                    <p class="text-sm text-slate-600 dark:text-slate-400">
                        Mengunggah file backup JSON akan menimpa seluruh laporan kas, pengeluaran, dan kategori anggaran saat ini. Sistem otomatis menyimpan snapshot cadangan di server sebelum menimpa data.
                    </p>
                    <form method="POST" action="{{ route('admin.settings.restore') }}" enctype="multipart/form-data" class="space-y-4" onsubmit="return confirm('Yakin menimpa seluruh data budgeting dengan file backup ini?')">
                        @csrf
                        <div>
                            <label for="backup-file" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">File Backup (.json, maks 10 MB)</label>
                            <input id="backup-file" name="backup_file" type="file" accept=".json,application/json" required class="w-full rounded-lg px-3 py-2 bg-white dark:bg-slate-950 text-sm">
                        </div>
                        <div>
                            <label for="confirm-text" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Ketik <code class="font-bold text-rose-700 dark:text-rose-400">RESTORE</code> untuk konfirmasi</label>
                            <input id="confirm-text" name="confirm_text" type="text" required placeholder="RESTORE" autocomplete="off" class="w-full rounded-lg px-3 py-2 bg-white dark:bg-slate-950 text-sm">
                        </div>
                        <button type="submit" class="min-h-[44px] px-5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">
                            Jalankan Restore
                        </button>
                    </form>
                @endif
            </section>
        </div>
    @elseif ($tab === 'activity')
        {{-- Searchable Activity Log (Append-Only, No Delete Button) --}}
        <section aria-labelledby="activity-log-heading" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
            <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 id="activity-log-heading" class="text-sm font-bold text-slate-900 dark:text-white">Log Aktivitas Aplikasi</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Catatan audit bersifat permanen dan tidak dapat dihapus dari layar aplikasi.</p>
                </div>
                <search>
                    <form method="GET" action="{{ route('admin.settings.index') }}" class="flex gap-2">
                        <input type="hidden" name="tab" value="activity">
                        <label for="log-search" class="sr-only">Cari log aktivitas</label>
                        <input id="log-search" type="search" name="q" value="{{ $search }}" placeholder="Cari aksi atau detail..." class="rounded-lg px-3 py-2 bg-white dark:bg-slate-950 text-sm w-56">
                        <button type="submit" class="min-h-[44px] px-4 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">Cari</button>
                    </form>
                </search>
            </div>

            <div tabindex="0" role="region" aria-labelledby="activity-log-heading" class="table-scroll-region">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wide">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Waktu</th>
                            <th scope="col" class="px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Aksi</th>
                            <th scope="col" class="px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Detail</th>
                            <th scope="col" class="px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Pengguna</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($activityLogs as $log)
                            <tr>
                                <td class="px-4 py-3 num text-xs text-slate-600 dark:text-slate-400 whitespace-nowrap">{{ $log->logged_at }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-900 dark:text-white whitespace-nowrap">{{ $log->action }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $log->details }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $log->user_name ?? 'Sistem / Legacy' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada catatan log yang cocok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                {{ $activityLogs->links() }}
            </div>
        </section>
    @else
        {{-- Cash Mutation History --}}
        <section aria-labelledby="mutation-heading" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
            <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="mutation-heading" class="text-sm font-bold text-slate-900 dark:text-white">Riwayat Mutasi Kas ({{ $month }})</h2>
                    <div class="text-xs text-slate-600 dark:text-slate-400 mt-0.5 num">
                        Masuk: <strong class="text-emerald-700 dark:text-emerald-400">{{ BudgetingHelper::formatRupiah($totalIn) }}</strong>
                        <span class="mx-1.5">|</span>
                        Keluar: <strong class="text-rose-700 dark:text-rose-400">{{ BudgetingHelper::formatRupiah($totalOut) }}</strong>
                    </div>
                </div>
                <form method="GET" action="{{ route('admin.settings.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="tab" value="mutations">
                    <label for="mut-month" class="sr-only">Bulan Mutasi</label>
                    <input id="mut-month" type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" class="rounded-lg px-3 py-2 bg-white dark:bg-slate-950 text-sm">
                </form>
            </div>

            <div tabindex="0" role="region" aria-labelledby="mutation-heading" class="table-scroll-region max-h-[65vh]">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wide">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Tanggal</th>
                            <th scope="col" class="px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Arus</th>
                            <th scope="col" class="px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Keterangan</th>
                            <th scope="col" class="px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Kategori</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold border-b border-slate-200 dark:border-slate-700">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($mutations as $m)
                            <tr>
                                <td class="px-4 py-3 num whitespace-nowrap">{{ $m->date }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-bold {{ $m->direction === 'in' ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-50 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300' }}">
                                        {{ $m->direction === 'in' ? 'Masuk' : 'Keluar' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ $m->title }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-400 whitespace-nowrap">{{ $m->category }}</td>
                                <td class="px-4 py-3 text-right num font-bold whitespace-nowrap {{ $m->direction === 'in' ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                                    {{ $m->direction === 'in' ? '+' : '-' }}{{ BudgetingHelper::formatRupiah($m->amount) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada mutasi kas pada bulan {{ $month }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
