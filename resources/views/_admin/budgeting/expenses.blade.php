@extends('_admin.budgeting.layout')

@php
    use App\Usecase\Budgeting\BudgetingHelper;
    $quickDate = session('reopen_expense_modal_date') ?: (str_starts_with(now()->toDateString(), $month) ? now()->toDateString() : $month.'-01');
@endphp

@section('context_hint')
    Gunakan bar input cepat di bawah untuk mencatat beberapa pengeluaran beruntun tanpa buka modal
@endsection

@section('content')
    @include('_admin.budgeting._tabs_history')

    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h1 class="rn-page-title font-extrabold tracking-tight text-[#052659] dark:text-white">Buku Besar Pengeluaran</h1>
            <p class="text-xs sm:text-sm text-[#5483B3] dark:text-[#C1E8FF]/80 mt-0.5">Daftar transaksi pengeluaran bulan {{ $month }}.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="document.getElementById('qa-glass-drawer').classList.toggle('hidden')" class="btn-rn-glass min-h-[42px] px-3.5 rounded-xl text-xs font-bold">
                Input Cepat
            </button>
            <button type="button" onclick="openGlobalExpenseDialog()" class="btn-rn-primary min-h-[42px] px-4 rounded-xl text-xs font-bold">
                + Catat Pengeluaran
            </button>
        </div>
    </div>

    {{-- COLLAPSIBLE FROSTED-GLASS QUICK-ADD (Hidden by default so list stays immediately visible!) --}}
    <section id="qa-glass-drawer" aria-labelledby="quick-add-heading" class="hidden rn-glass-panel rounded-2xl p-4 mb-4">
        <div class="flex items-center justify-between mb-2.5">
            <h2 id="quick-add-heading" class="text-xs font-extrabold uppercase tracking-wider text-[#052659] dark:text-[#C1E8FF]">Input Cepat Beruntun</h2>
            <button type="button" onclick="document.getElementById('qa-glass-drawer').classList.add('hidden')" class="text-xs font-bold text-[#5483B3] dark:text-[#C1E8FF] hover:underline">Tutup</button>
        </div>
        <form method="POST" action="{{ route('admin.expenses.store') }}" class="grid grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
            @csrf
            <div class="col-span-1 lg:col-span-2">
                <label for="qa-date" class="block text-xs font-semibold text-[#052659] dark:text-[#C1E8FF] mb-1">Tanggal</label>
                <input id="qa-date" name="expense_date" type="date" required value="{{ $quickDate }}" class="w-full rounded-xl px-2.5 py-1.5 bg-white/90 dark:bg-[#021024]/80 text-sm">
            </div>
            <div class="col-span-1 lg:col-span-2">
                <label for="qa-amount" class="block text-xs font-semibold text-[#052659] dark:text-[#C1E8FF] mb-1">Nominal (Rp)</label>
                <input id="qa-amount" name="amount" type="text" inputmode="numeric" required data-rupiah-input placeholder="1.500.000" class="w-full rounded-xl px-2.5 py-1.5 num bg-white/90 dark:bg-[#021024]/80 text-sm font-bold">
            </div>
            <div class="col-span-2 lg:col-span-4">
                <label for="qa-name" class="block text-xs font-semibold text-[#052659] dark:text-[#C1E8FF] mb-1">Nama Pengeluaran</label>
                <input id="qa-name" name="name" type="text" required maxlength="255" placeholder="Contoh: Bayar Listrik, Beli Kabel..." class="w-full rounded-xl px-3 py-1.5 bg-white/90 dark:bg-[#021024]/80 text-sm">
            </div>
            <div class="col-span-2 sm:col-span-1 lg:col-span-3">
                <label for="qa-cat" class="block text-xs font-semibold text-[#052659] dark:text-[#C1E8FF] mb-1">Kategori</label>
                <select id="qa-cat" name="category_id" required class="w-full rounded-xl px-2.5 py-1.5 bg-white/90 dark:bg-[#021024]/80 text-sm">
                    <option value="">-- Pilih Kategori --</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 sm:col-span-1 lg:col-span-1">
                <button type="submit" class="btn-rn-primary w-full min-h-[44px] px-3 rounded-xl text-xs font-bold">
                    Simpan
                </button>
            </div>
        </form>
    </section>

    {{-- Filter Bar --}}
    <search class="block mb-5">
        <form method="GET" action="{{ route('admin.expenses.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-3.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <input type="hidden" name="month" value="{{ $month }}">
            <div>
                <label for="filter-period" class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Periode</label>
                <select id="filter-period" name="period" class="w-full rounded-lg px-3 py-2 bg-white dark:bg-slate-950 text-sm">
                    <option value="">Semua Periode</option>
                    <option value="1-10" @selected($periodKey === '1-10')>Tanggal 1 - 10</option>
                    <option value="11-20" @selected($periodKey === '11-20')>Tanggal 11 - 20</option>
                    <option value="21-end" @selected($periodKey === '21-end')>Tanggal 21 - Akhir</option>
                </select>
            </div>
            <div>
                <label for="filter-category" class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Kategori</label>
                <select id="filter-category" name="category_id" class="w-full rounded-lg px-3 py-2 bg-white dark:bg-slate-950 text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="filter-q" class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Cari Nama / Kategori</label>
                <input id="filter-q" type="search" name="q" value="{{ $search }}" placeholder="Ketik kata kunci..." class="w-full rounded-lg px-3 py-2 bg-white dark:bg-slate-950 text-sm">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 min-h-[44px] px-4 rounded-lg bg-slate-900 dark:bg-slate-700 hover:bg-slate-800 text-white text-sm font-semibold">Saring</button>
                <a href="{{ route('admin.expenses.index', ['month' => $month]) }}" class="min-h-[44px] px-3 inline-flex items-center justify-center rounded-lg border border-slate-300 dark:border-slate-700 text-sm font-semibold text-slate-700 dark:text-slate-300">Reset</a>
            </div>
        </form>
    </search>

    {{-- Ledger Table --}}
    <section aria-labelledby="expense-list-heading" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
            <h2 id="expense-list-heading" class="text-sm font-bold text-slate-900 dark:text-white">
                Daftar Pengeluaran ({{ $expenses->count() }} transaksi)
            </h2>
            <div class="text-sm font-extrabold num text-rose-700 dark:text-rose-400">
                Total: {{ BudgetingHelper::formatRupiah($totalAmount) }}
            </div>
        </div>

        @if ($expenses->isEmpty())
            <div class="p-10 text-center text-sm text-slate-600 dark:text-slate-400">
                Tidak ada pengeluaran pada filter yang dipilih.
            </div>
        @else
            <div tabindex="0" role="region" aria-labelledby="expense-list-heading" class="table-scroll-region max-h-[65vh]">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wide">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Tanggal</th>
                            <th scope="col" class="px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Nama Pengeluaran</th>
                            <th scope="col" class="px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Kategori</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold border-b border-slate-200 dark:border-slate-700">Nominal</th>
                            <th scope="col" class="px-4 py-3 text-center font-semibold border-b border-slate-200 dark:border-slate-700">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($expenses as $exp)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 num font-medium text-slate-700 dark:text-slate-300 whitespace-nowrap">{{ $exp->expense_date }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-900 dark:text-white">{{ $exp->name }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold {{ $exp->is_profit_withdrawal ? 'bg-primary-50 text-primary-800 dark:bg-primary-950/60 dark:text-primary-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                        {{ $exp->category_name }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right num font-bold text-slate-900 dark:text-white whitespace-nowrap">{{ BudgetingHelper::formatRupiah((int) $exp->amount) }}</td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" onclick='openGlobalExpenseDialog(@json($exp))' class="min-h-[36px] px-3 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">Ubah</button>
                                        <form method="POST" action="{{ route('admin.expenses.destroy', $exp->id) }}" onsubmit="return confirm('Hapus pengeluaran {{ addslashes($exp->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="min-h-[36px] px-3 rounded-lg border border-rose-200 dark:border-rose-900 text-xs font-semibold text-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
