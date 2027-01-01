@extends('_admin.budgeting.layout')

@php
    use App\Usecase\Budgeting\BudgetingHelper;
    $month = $data['month'];
    $categories = $data['categories'];
    $defaultPeriod = $openPeriod && in_array($openPeriod, ['1-10', '11-20', '21-end'], true)
        ? $openPeriod
        : BudgetingHelper::currentPeriodKey();
@endphp

@section('context_hint')
    Klik baris kategori di kiri untuk melihat rincian & menambah pengeluaran langsung di panel kanan
@endsection

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Workbench Anggaran</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400 mt-0.5">Pantau realisasi 3 periode, inspeksi transaksi, dan tambah pengeluaran tanpa pindah halaman.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="document.getElementById('dlg-categories').showModal()" class="btn-rn-glass min-h-[44px] px-4 rounded-xl text-sm font-bold">
                Kelola Kategori
            </button>
            <button type="button" onclick="document.getElementById('dlg-allocations').showModal()" class="btn-rn-primary min-h-[44px] px-4 rounded-xl text-sm font-bold">
                Atur Anggaran
            </button>
        </div>
    </div>

    {{-- Period Tablist (Modern Web Guidance: single-row scrollable tabs with aria-selected underline) --}}
    <div class="border-b border-slate-200 dark:border-slate-800 mb-5 overflow-x-auto">
        <div role="tablist" aria-label="Pilih periode anggaran" class="flex items-center gap-1 min-w-max">
            @foreach (['1-10' => 'Periode 1 (1 - 10)', '11-20' => 'Periode 2 (11 - 20)', '21-end' => 'Periode 3 (21 - Akhir)', 'all' => 'Semua 3 Periode'] as $pKey => $pLabel)
                @php
                    $isSelected = $pKey === $defaultPeriod;
                    $hasOver = $pKey !== 'all' && collect($data['periods'][$pKey]['rows'])->contains(fn ($r) => $r->status === 'danger');
                @endphp
                <button type="button"
                        role="tab"
                        id="btab-{{ $pKey }}"
                        aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                        onclick="selectBudgetPeriodTab('{{ $pKey }}')"
                        class="rn-tab inline-flex items-center gap-2 px-4 min-h-[44px] text-sm font-bold text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white">
                    <span>{{ $pLabel }}</span>
                    @if ($hasOver)
                        <span class="w-2 h-2 rounded-full bg-rose-600" title="Ada kategori lewat anggaran"></span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    {{-- Split-Pane Workbench: Left 8 cols Master Tables + Right 4 cols Live Inspector --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- LEFT: Master Budget Table(s) --}}
        <div class="lg:col-span-8 space-y-5">
            @foreach ($data['periods'] as $period)
                @php $pKey = $period['key']; @endphp
                <section id="bpanel-{{ $pKey }}"
                         data-period-panel="{{ $pKey }}"
                         role="tabpanel"
                         aria-labelledby="btab-{{ $pKey }}"
                         @if($pKey !== $defaultPeriod) hidden @endif
                         class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $period['label'] }}</h2>
                        <div class="text-xs text-slate-600 dark:text-slate-400 num">
                            Anggaran: <strong class="text-slate-900 dark:text-white">{{ BudgetingHelper::formatRupiah($period['totals']['budget']) }}</strong>
                            <span class="mx-1.5">|</span>
                            Realisasi: <strong class="text-primary-700 dark:text-primary-400">{{ BudgetingHelper::formatRupiah($period['totals']['actual']) }}</strong>
                            <span class="mx-1.5">|</span>
                            Sisa: <strong class="{{ $period['totals']['remaining'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">{{ BudgetingHelper::formatRupiah($period['totals']['remaining']) }}</strong>
                        </div>
                    </div>

                    <div tabindex="0" role="region" aria-label="{{ $period['label'] }}" class="table-scroll-region">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wide">
                                <tr>
                                    <th scope="col" class="sticky-col bg-slate-50 dark:bg-slate-800 px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Kategori & Pemakaian</th>
                                    <th scope="col" class="px-3 py-3 text-right font-semibold border-b border-slate-200 dark:border-slate-700">Bln Lalu</th>
                                    <th scope="col" class="px-3 py-3 text-right font-semibold border-b border-slate-200 dark:border-slate-700">Anggaran</th>
                                    <th scope="col" class="px-3 py-3 text-right font-semibold border-b border-slate-200 dark:border-slate-700">Realisasi</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold border-b border-slate-200 dark:border-slate-700">Sisa</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($period['rows'] as $row)
                                    @php
                                        $barColor = match ($row->status) {
                                            'danger' => 'bg-rose-600',
                                            'warning' => 'bg-amber-500',
                                            'safe' => 'bg-emerald-600',
                                            default => 'bg-slate-300 dark:bg-slate-700',
                                        };
                                        $pillClass = match ($row->status) {
                                            'danger' => 'bg-rose-50 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
                                            'warning' => 'bg-amber-50 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                                            'safe' => 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
                                            default => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
                                        };
                                        $barWidth = min(100, max(0, $row->percent));
                                    @endphp
                                    <tr data-budget-row="{{ $pKey }}-{{ $row->category_id }}"
                                        class="budget-master-row hover:bg-primary-50/40 dark:hover:bg-slate-800/60 transition-colors">
                                        <th scope="row" class="sticky-col bg-white dark:bg-slate-900 px-4 py-2.5 min-w-[200px]">
                                            <button type="button"
                                                    onclick="inspectBudgetCategory('{{ $month }}', '{{ $pKey }}', {{ $row->category_id }})"
                                                    class="w-full text-left group">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-bold text-slate-900 dark:text-white group-hover:text-primary-700 dark:group-hover:text-primary-400">{{ $row->category_name }}</span>
                                                    <span class="text-[11px] font-semibold num text-slate-500 dark:text-slate-400">{{ $row->percent }}%</span>
                                                </div>
                                                <div class="mt-1.5 w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                                    <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $barWidth }}%"></div>
                                                </div>
                                            </button>
                                        </th>
                                        <td class="px-3 py-2.5 text-right num text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ BudgetingHelper::formatRupiah($row->prev_actual, false) }}</td>
                                        <td class="px-3 py-2.5 text-right num text-slate-700 dark:text-slate-300 whitespace-nowrap">{{ BudgetingHelper::formatRupiah($row->budget, false) }}</td>
                                        <td class="px-3 py-2.5 text-right num font-semibold text-slate-900 dark:text-white whitespace-nowrap">{{ BudgetingHelper::formatRupiah($row->actual, false) }}</td>
                                        <td class="px-4 py-2.5 text-right num whitespace-nowrap">
                                            <span class="inline-flex px-2 py-0.5 rounded-md text-xs font-bold {{ $pillClass }}">
                                                {{ BudgetingHelper::formatRupiah($row->remaining, false) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endforeach
        </div>

        {{-- RIGHT: Sticky Live Category Inspector & Inline Quick-Add --}}
        <aside id="budget-inspector" aria-label="Inspektor rincian kategori" class="lg:col-span-4 lg:sticky lg:top-32 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                <div class="text-xs font-bold uppercase tracking-wider text-primary-700 dark:text-primary-400">Inspektor Kategori</div>
                <h2 id="insp-title" class="text-base font-extrabold text-slate-900 dark:text-white mt-0.5">Pilih kategori di tabel kiri</h2>
                <p id="insp-sub" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Klik baris mana saja untuk melihat daftar transaksi, mengubah, menghapus, atau mencatat pengeluaran baru langsung ke kategori itu.</p>
            </div>

            <div id="insp-body" class="p-5">
                <div class="p-6 text-center rounded-xl border border-dashed border-slate-300 dark:border-slate-700 text-sm text-slate-500 dark:text-slate-400">
                    Belum ada kategori dipilih.
                </div>
            </div>
        </aside>
    </div>

    {{-- NATIVE DIALOG: Atur Anggaran 3 Periode --}}
    <dialog id="dlg-allocations" class="rn-dialog" aria-labelledby="dlg-alloc-title">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl max-h-[90vh] flex flex-col shadow-2xl">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h2 id="dlg-alloc-title" class="text-lg font-bold text-slate-900 dark:text-white">Atur Nominal Anggaran 3 Periode</h2>
                <button type="button" onclick="document.getElementById('dlg-allocations').close()" class="w-10 h-10 rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 text-xl" aria-label="Tutup">&times;</button>
            </div>
            <form method="POST" action="{{ route('admin.budgets.allocations.save') }}" class="flex-1 overflow-y-auto flex flex-col">
                @csrf
                <div class="p-6 overflow-y-auto flex-1">
                    <table class="w-full text-sm">
                        <thead class="text-xs uppercase text-slate-600 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="pb-2 text-left">Kategori</th>
                                <th class="pb-2 text-right">Tgl 1 - 10</th>
                                <th class="pb-2 text-right">Tgl 11 - 20</th>
                                <th class="pb-2 text-right">Tgl 21 - Akhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($categories as $cat)
                                <tr>
                                    <td class="py-2 pr-3 font-semibold text-slate-900 dark:text-white">{{ $cat->name }}</td>
                                    @foreach (['1-10', '11-20', '21-end'] as $pKey)
                                        <td class="py-2 pl-2">
                                            <input type="text" inputmode="numeric" data-rupiah-input name="allocations[{{ $cat->id }}][{{ $pKey }}]" value="{{ BudgetingHelper::formatRupiah($cat->amounts[$pKey], false) }}" class="w-full rounded-lg px-2.5 py-1.5 text-right num bg-white dark:bg-slate-950 text-sm">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('dlg-allocations').close()" class="min-h-[44px] px-4 rounded-lg border border-slate-300 dark:border-slate-700 text-sm font-semibold">Batal</button>
                    <button type="submit" class="min-h-[44px] px-5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">Simpan Anggaran</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- NATIVE DIALOG: Kelola Kategori --}}
    <dialog id="dlg-categories" class="rn-dialog" aria-labelledby="dlg-cat-title">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl max-h-[90vh] flex flex-col shadow-2xl">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h2 id="dlg-cat-title" class="text-lg font-bold text-slate-900 dark:text-white">Kelola Kategori Anggaran</h2>
                <button type="button" onclick="document.getElementById('dlg-categories').close()" class="w-10 h-10 rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 text-xl" aria-label="Tutup">&times;</button>
            </div>
            <div class="p-6 overflow-y-auto space-y-6">
                <form method="POST" action="{{ route('admin.budgets.categories.store') }}" class="flex flex-col sm:flex-row gap-2 items-end bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl">
                    @csrf
                    <div class="flex-1 w-full">
                        <label for="new-cat-name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Kategori Baru</label>
                        <input id="new-cat-name" name="name" type="text" required maxlength="120" placeholder="Contoh: Perawatan Server" class="w-full rounded-lg px-3 py-2 bg-white dark:bg-slate-950 text-sm">
                    </div>
                    <div class="w-full sm:w-40">
                        <label for="new-cat-type" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tipe</label>
                        <select id="new-cat-type" name="type" class="w-full rounded-lg px-3 py-2 bg-white dark:bg-slate-950 text-sm">
                            <option value="Rutin">Rutin</option>
                            <option value="Insidental">Insidental</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full sm:w-auto min-h-[44px] px-4 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">Tambah</button>
                </form>

                <div class="divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($categories as $cat)
                        <div class="py-3 space-y-2">
                            <form method="POST" action="{{ route('admin.budgets.categories.update', $cat->id) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="name" value="{{ $cat->name }}" required class="flex-1 min-w-[160px] rounded-lg px-3 py-1.5 bg-white dark:bg-slate-950 text-sm font-medium">
                                <select name="type" class="rounded-lg px-2.5 py-1.5 bg-white dark:bg-slate-950 text-sm">
                                    <option value="Rutin" @selected($cat->type === 'Rutin')>Rutin</option>
                                    <option value="Insidental" @selected($cat->type === 'Insidental')>Insidental</option>
                                </select>
                                <button type="submit" class="min-h-[40px] px-3 rounded-lg border border-primary-600 text-primary-700 dark:text-primary-300 text-xs font-semibold">Simpan</button>
                            </form>

                            <form method="POST" action="{{ route('admin.budgets.categories.destroy', $cat->id) }}" class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                @csrf
                                @method('DELETE')
                                <span class="text-slate-500 dark:text-slate-400">Dipakai di <strong class="num">{{ $cat->expense_count }}</strong> transaksi</span>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($cat->expense_count > 0)
                                        <select name="reassign_to" required class="rounded-lg px-2.5 py-1 bg-white dark:bg-slate-950 text-xs !min-h-[36px]">
                                            <option value="">Alihkan transaksi ke...</option>
                                            @foreach ($categories as $other)
                                                @if ($other->id !== $cat->id)
                                                    <option value="{{ $other->id }}">{{ $other->name }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    @endif
                                    <button type="submit" onclick="return confirm('Hapus kategori {{ addslashes($cat->name) }}?')" class="min-h-[36px] px-3 rounded-lg border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-400 font-semibold hover:bg-rose-50 dark:hover:bg-rose-950/40">
                                        Hapus
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </dialog>
@endsection

@push('scripts')
<script>
    const allCats = @js($categories);
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    function selectBudgetPeriodTab(periodKey) {
        ['1-10', '11-20', '21-end', 'all'].forEach(k => {
            const tab = document.getElementById('btab-' + k);
            if (tab) tab.setAttribute('aria-selected', String(k === periodKey));
        });

        document.querySelectorAll('[data-period-panel]').forEach(panel => {
            const p = panel.dataset.periodPanel;
            panel.hidden = !(periodKey === 'all' || p === periodKey);
        });
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
    }

    function defaultDateForPeriod(month, periodKey) {
        const day = periodKey === '1-10' ? '01' : (periodKey === '11-20' ? '11' : '21');
        const today = new Date().toISOString().slice(0, 10);
        if (today.startsWith(month)) return today;
        return `${month}-${day}`;
    }

    async function inspectBudgetCategory(month, period, categoryId) {
        // Highlight selected master row
        document.querySelectorAll('.budget-master-row').forEach(tr => {
            tr.classList.remove('bg-primary-50/70', 'dark:bg-primary-950/40');
        });
        const activeRow = document.querySelector(`[data-budget-row="${period}-${categoryId}"]`);
        if (activeRow) activeRow.classList.add('bg-primary-50/70', 'dark:bg-primary-950/40');

        const body = document.getElementById('insp-body');
        body.innerHTML = '<div class="py-8 text-center text-sm text-slate-500">Memuat rincian transaksi...</div>';

        try {
            const url = `{{ route('admin.expenses.period_detail') }}?month=${encodeURIComponent(month)}&period=${encodeURIComponent(period)}&category_id=${encodeURIComponent(categoryId)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Gagal memuat');
            const data = await res.json();

            const remaining = data.budget_amount - data.total_spent;
            const pct = data.budget_amount > 0 ? Math.round((data.total_spent / data.budget_amount) * 100) : (data.total_spent > 0 ? 100 : 0);
            const barClass = pct > 100 ? 'bg-rose-600' : (pct >= 80 ? 'bg-amber-500' : 'bg-emerald-600');

            document.getElementById('insp-title').textContent = data.category?.name || 'Rincian Kategori';
            document.getElementById('insp-sub').textContent = `Bulan ${data.month} · Periode ${data.period_key} · ${data.items.length} transaksi`;

            const catOptions = allCats.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
            const presetDate = defaultDateForPeriod(data.month, data.period_key);

            const itemsHtml = data.items.length === 0
                ? '<div class="p-4 text-center text-xs text-slate-500 border border-dashed border-slate-200 dark:border-slate-700 rounded-lg">Belum ada pengeluaran pada periode ini.</div>'
                : data.items.map(item => `
                    <div class="p-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 space-y-2">
                        <form method="POST" action="{{ url('/admin/expenses') }}/${item.id}" class="space-y-2">
                            <input type="hidden" name="_token" value="${csrfToken}">
                            <input type="hidden" name="_method" value="PUT">
                            <div class="grid grid-cols-2 gap-1.5">
                                <input type="date" name="expense_date" value="${item.expense_date}" required class="rounded-lg px-2 py-1 !min-h-[36px] text-xs bg-white dark:bg-slate-950">
                                <select name="category_id" class="rounded-lg px-2 py-1 !min-h-[36px] text-xs bg-white dark:bg-slate-950">${catOptions.replace(`value="${item.category_id}"`, `value="${item.category_id}" selected`)}</select>
                            </div>
                            <input type="text" name="name" value="${escapeHtml(item.name)}" required class="w-full rounded-lg px-2.5 py-1 !min-h-[36px] text-xs font-semibold bg-white dark:bg-slate-950">
                            <div class="flex items-center gap-1.5">
                                <input type="text" inputmode="numeric" data-rupiah-input name="amount" value="${window.formatRupiah(item.amount, false)}" required class="flex-1 rounded-lg px-2.5 py-1 !min-h-[36px] text-xs num font-bold bg-white dark:bg-slate-950">
                                <button type="submit" class="min-h-[36px] px-3 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">Simpan</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ url('/admin/expenses') }}/${item.id}" onsubmit="return confirm('Hapus transaksi ini?')" class="flex justify-end">
                            <input type="hidden" name="_token" value="${csrfToken}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="text-[11px] font-semibold text-rose-700 dark:text-rose-400 hover:underline">Hapus</button>
                        </form>
                    </div>
                `).join('');

            body.innerHTML = `
                <div class="space-y-4">
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <div class="flex justify-between text-xs mb-1">
                            <span class="text-slate-500 dark:text-slate-400">Realisasi / Anggaran</span>
                            <span class="font-bold num">${pct}%</span>
                        </div>
                        <div class="text-sm font-extrabold num text-slate-900 dark:text-white">
                            ${window.formatRupiah(data.total_spent)} <span class="text-xs font-medium text-slate-500">/ ${window.formatRupiah(data.budget_amount)}</span>
                        </div>
                        <div class="mt-2 w-full h-2 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                            <div class="h-full ${barClass}" style="width: ${Math.min(100, pct)}%"></div>
                        </div>
                        <div class="mt-1.5 text-xs font-bold num ${remaining >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400'}">
                            Sisa: ${window.formatRupiah(remaining)}
                        </div>
                    </div>

                    {{-- Inline Quick-Add directly to this category --}}
                    <form method="POST" action="{{ route('admin.expenses.store') }}" class="p-3.5 rounded-xl border border-primary-200 dark:border-primary-900 bg-primary-50/40 dark:bg-primary-950/20 space-y-2">
                        <input type="hidden" name="_token" value="${csrfToken}">
                        <input type="hidden" name="from_global" value="1">
                        <input type="hidden" name="category_id" value="${categoryId}">
                        <div class="text-xs font-bold text-primary-800 dark:text-primary-300">+ Tambah Cepat ke ${escapeHtml(data.category?.name)}</div>
                        <input type="date" name="expense_date" value="${presetDate}" required class="w-full rounded-lg px-2.5 py-1.5 !min-h-[38px] text-xs bg-white dark:bg-slate-950">
                        <input type="text" name="name" required placeholder="Nama pengeluaran..." class="w-full rounded-lg px-2.5 py-1.5 !min-h-[38px] text-xs bg-white dark:bg-slate-950">
                        <div class="flex gap-1.5">
                            <input type="text" inputmode="numeric" data-rupiah-input name="amount" required placeholder="Nominal (Rp)" class="flex-1 rounded-lg px-2.5 py-1.5 !min-h-[38px] text-xs num bg-white dark:bg-slate-950">
                            <button type="submit" class="min-h-[38px] px-3.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold">Tambah</button>
                        </div>
                    </form>

                    <div class="space-y-2 max-h-[420px] overflow-y-auto pr-1">
                        ${itemsHtml}
                    </div>
                </div>
            `;

            window.bindRupiahInputs(body);

            if (window.innerWidth < 1024) {
                document.getElementById('budget-inspector').scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        } catch (err) {
            body.innerHTML = '<div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 text-sm">Gagal memuat rincian pengeluaran.</div>';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        @if ($openCategoryId && $openPeriod)
            selectBudgetPeriodTab(@js($openPeriod));
            inspectBudgetCategory(@js($month), @js($openPeriod), {{ (int) $openCategoryId }});
        @endif
    });
</script>
@endpush
