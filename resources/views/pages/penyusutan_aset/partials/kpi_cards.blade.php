<style>
    .kpi-atb-grid {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        gap: 0.75rem;
    }
    .kpi-atb-grid > div {
        min-width: 0;
    }
    @media (min-width: 640px) {
        .kpi-atb-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.875rem;
        }
    }
    @media (min-width: 1280px) {
        .kpi-atb-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }
    }
    .kpi-atb-val {
        font-size: 1.05rem;
        line-height: 1.5rem;
    }
    @media (min-width: 640px) {
        .kpi-atb-val {
            font-size: 1.15rem;
            line-height: 1.75rem;
        }
    }
    @media (min-width: 1280px) {
        .kpi-atb-val {
            font-size: 1.25rem;
            line-height: 1.75rem;
        }
    }
</style>

<div class="kpi-atb-grid">
    <!-- 1. Total Nilai Perolehan Aset -->
    <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-slate-800 shadow-lg relative overflow-hidden flex flex-col justify-between min-w-0">
        <div class="flex items-center justify-between gap-2 mb-2 min-w-0">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold text-slate-400 truncate">Nilai Perolehan Aset</span>
            <span class="w-8 h-8 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 flex items-center justify-center text-sm shrink-0">💎</span>
        </div>
        <div class="kpi-atb-val font-black font-mono text-white truncate whitespace-nowrap" x-text="formatRp(totals.nilai_perolehan)">
            Rp {{ number_format($totals['nilai_perolehan'], 0, ',', '.') }}
        </div>
        <p class="text-[11px] text-slate-400 mt-1 truncate">
            Total <strong class="text-cyan-300" x-text="rows.length">{{ count($rows) }}</strong> aset disusutkan (1.3.7 &amp; 1.5.5)
        </p>
    </div>

    <!-- 2. Beban Penyusutan & Amortisasi Tahun Berjalan -->
    <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-indigo-500/30 shadow-lg relative overflow-hidden flex flex-col justify-between min-w-0">
        <div class="flex items-center justify-between gap-2 mb-2 min-w-0">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold text-indigo-300 truncate">Beban Penyusutan {{ $calcYear }}</span>
            <span class="w-8 h-8 rounded-xl bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 flex items-center justify-center text-sm shrink-0">📉</span>
        </div>
        <div class="kpi-atb-val font-black font-mono text-indigo-300 truncate whitespace-nowrap" x-text="formatRp(totals.beban_tahun_ini)">
            Rp {{ number_format($totals['beban_tahun_ini'], 0, ',', '.') }}
        </div>
        <p class="text-[11px] text-slate-400 mt-1 truncate">
            Garis lurus sesuai tarif % per kelompok 1.3.7 &amp; 1.5.5
        </p>
    </div>

    <!-- 3. Total Akumulasi Amortisasi -->
    <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-amber-500/30 shadow-lg relative overflow-hidden flex flex-col justify-between min-w-0">
        <div class="flex items-center justify-between gap-2 mb-2 min-w-0">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold text-amber-300 truncate">Akumulasi s.d. {{ $calcYear }}</span>
            <span class="w-8 h-8 rounded-xl bg-amber-500/15 border border-amber-500/30 text-amber-300 flex items-center justify-center text-sm shrink-0">📊</span>
        </div>
        <div class="kpi-atb-val font-black font-mono text-amber-300 truncate whitespace-nowrap" x-text="formatRp(totals.akum_akhir)">
            Rp {{ number_format($totals['akum_akhir'], 0, ',', '.') }}
        </div>
        <p class="text-[11px] text-slate-400 mt-1 truncate">
            Akum. awal {{ $calcYear - 1 }}: <span class="font-mono text-slate-300" x-text="formatRp(totals.akum_awal)"></span>
        </p>
    </div>

    <!-- 4. Nilai Buku Bersih -->
    <div class="p-4 sm:p-5 rounded-2xl bg-slate-900/90 border border-emerald-500/30 shadow-lg relative overflow-hidden flex flex-col justify-between min-w-0">
        <div class="flex items-center justify-between gap-2 mb-2 min-w-0">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold text-emerald-300 truncate">Nilai Buku Bersih</span>
            <span class="w-8 h-8 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 flex items-center justify-center text-sm shrink-0">✅</span>
        </div>
        <div class="kpi-atb-val font-black font-mono text-emerald-300 truncate whitespace-nowrap" x-text="formatRp(totals.nilai_buku)">
            Rp {{ number_format($totals['nilai_buku'], 0, ',', '.') }}
        </div>
        <p class="text-[11px] text-slate-400 mt-1 truncate">
            Nilai Perolehan − Akumulasi Amortisasi
        </p>
    </div>
</div>
