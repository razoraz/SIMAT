<div class="relative overflow-hidden p-4 sm:p-6 rounded-3xl bg-gradient-to-br from-slate-900 via-slate-900/95 to-slate-950 border border-slate-800 shadow-2xl backdrop-blur-xl">
    <div class="absolute -right-16 -top-16 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute right-32 -bottom-16 w-56 h-56 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
        {{-- Sisi Kiri: Judul & Keterangan --}}
        <div class="space-y-2 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-[10px] font-mono font-black uppercase tracking-wider bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 flex items-center gap-1.5 shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-indigo-400 animate-pulse shrink-0"></span>
                    <span>Amortisasi Aset Tidak Berwujud</span>
                </span>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-slate-800/80 text-slate-300 border border-slate-700">
                    Akun 1.5.3 • Masa Manfaat {{ $masaManfaat }} Tahun
                </span>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-cyan-500/10 text-cyan-300 border border-cyan-500/30">
                    Metode Garis Lurus
                </span>
            </div>

            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight flex flex-wrap items-center gap-2.5">
                <span>💾</span>
                <span>Amortisasi Aset Tidak Berwujud (ATB)</span>
            </h1>
            <p class="text-xs text-slate-400 max-w-3xl leading-relaxed">
                Perhitungan akumulasi amortisasi, beban tahun berjalan (<code class="text-indigo-300 font-mono">Nilai Perolehan ÷ {{ $masaManfaat }}</code>), sisa masa manfaat, dan nilai buku bersih seluruh perangkat lunak, lisensi, maupun aset tidak berwujud RSUD dr. H. Koesnandi.
            </p>
        </div>

        {{-- Sisi Kanan: Filter Periode & Tombol Ekspor --}}
        <div class="flex flex-wrap items-end gap-2.5 shrink-0">
            <form method="GET" action="{{ route('amortisasi_atb.index') }}" class="flex items-end gap-2.5 flex-wrap">
                <div class="space-y-1">
                    <label class="block text-[10px] font-mono uppercase tracking-wider text-slate-400 font-bold">Tahun:</label>
                    <select name="tahun" onchange="this.form.submit()"
                            class="px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs font-mono font-bold text-white focus:outline-none focus:border-indigo-500 shadow-inner cursor-pointer">
                        <option value="all" {{ $selectedTahun === 'all' ? 'selected' : '' }}>Semua Tahun</option>
                        @foreach ($tahunList as $th)
                            <option value="{{ $th }}" {{ (string) $selectedTahun === (string) $th ? 'selected' : '' }}>
                                {{ $th }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1">
                    <label class="block text-[10px] font-mono uppercase tracking-wider text-slate-400 font-bold">Periode:</label>
                    <select name="triwulan" onchange="this.form.submit()"
                            class="px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs font-semibold text-white focus:outline-none focus:border-indigo-500 shadow-inner cursor-pointer">
                        <option value="all" {{ $selectedTw === 'all' ? 'selected' : '' }}>Seluruh Tahun</option>
                        <option value="1" {{ $selectedTw === '1' ? 'selected' : '' }}>Triwulan I (TW I)</option>
                        <option value="2" {{ $selectedTw === '2' ? 'selected' : '' }}>Triwulan II (TW II)</option>
                        <option value="3" {{ $selectedTw === '3' ? 'selected' : '' }}>Triwulan III (TW III)</option>
                        <option value="4" {{ $selectedTw === '4' ? 'selected' : '' }}>Triwulan IV (TW IV)</option>
                    </select>
                </div>
            </form>

            <a href="{{ route('astap.export_lampiran_atb', ['tahun' => $selectedTahun, 'triwulan' => $selectedTw === 'all' ? 'all' : 'TW ' . $selectedTw]) }}"
               class="px-4 py-2 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/35 border border-emerald-500/40 text-xs font-bold text-emerald-300 hover:text-emerald-200 transition-all flex items-center gap-1.5 shadow-sm cursor-pointer active:scale-95">
                <span>📥</span>
                <span>Ekspor Lampiran ATB (.xlsx)</span>
            </a>
        </div>
    </div>
</div>
