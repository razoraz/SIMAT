<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    <!-- 1. Total Nilai Perolehan ATB -->
    <div class="p-4 rounded-2xl bg-slate-900/90 border border-slate-800 shadow-lg relative overflow-hidden">
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold text-slate-400">Nilai Perolehan ATB</span>
            <span class="w-8 h-8 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 flex items-center justify-center text-sm">💎</span>
        </div>
        <div class="text-lg sm:text-xl font-black font-mono text-white" x-text="formatRp(totals.nilai_perolehan)">
            Rp {{ number_format($totals['nilai_perolehan'], 0, ',', '.') }}
        </div>
        <p class="text-[11px] text-slate-400 mt-1">
            Total <strong class="text-cyan-300" x-text="rows.length">{{ count($rows) }}</strong> aset tidak berwujud (1.5.3)
        </p>
    </div>

    <!-- 2. Beban Amortisasi Tahun Berjalan -->
    <div class="p-4 rounded-2xl bg-slate-900/90 border border-indigo-500/30 shadow-lg relative overflow-hidden">
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold text-indigo-300">Beban Amortisasi {{ $calcYear }}</span>
            <span class="w-8 h-8 rounded-xl bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 flex items-center justify-center text-sm">📉</span>
        </div>
        <div class="text-lg sm:text-xl font-black font-mono text-indigo-300" x-text="formatRp(totals.beban_tahun_ini)">
            Rp {{ number_format($totals['beban_tahun_ini'], 0, ',', '.') }}
        </div>
        <p class="text-[11px] text-slate-400 mt-1">
            Garis lurus {{ $masaManfaat }} tahun (20% per tahun aktif)
        </p>
    </div>

    <!-- 3. Total Akumulasi Amortisasi -->
    <div class="p-4 rounded-2xl bg-slate-900/90 border border-amber-500/30 shadow-lg relative overflow-hidden">
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold text-amber-300">Akumulasi s.d. {{ $calcYear }}</span>
            <span class="w-8 h-8 rounded-xl bg-amber-500/15 border border-amber-500/30 text-amber-300 flex items-center justify-center text-sm">📊</span>
        </div>
        <div class="text-lg sm:text-xl font-black font-mono text-amber-300" x-text="formatRp(totals.akum_akhir)">
            Rp {{ number_format($totals['akum_akhir'], 0, ',', '.') }}
        </div>
        <p class="text-[11px] text-slate-400 mt-1">
            Akum. awal {{ $calcYear - 1 }}: <span class="font-mono text-slate-300" x-text="formatRp(totals.akum_awal)"></span>
        </p>
    </div>

    <!-- 4. Nilai Buku Bersih -->
    <div class="p-4 rounded-2xl bg-slate-900/90 border border-emerald-500/30 shadow-lg relative overflow-hidden">
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-[10px] font-mono uppercase tracking-wider font-bold text-emerald-300">Nilai Buku Bersih</span>
            <span class="w-8 h-8 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 flex items-center justify-center text-sm">✅</span>
        </div>
        <div class="text-lg sm:text-xl font-black font-mono text-emerald-300" x-text="formatRp(totals.nilai_buku)">
            Rp {{ number_format($totals['nilai_buku'], 0, ',', '.') }}
        </div>
        <p class="text-[11px] text-slate-400 mt-1">
            Nilai Perolehan − Akumulasi Amortisasi
        </p>
    </div>
</div>
