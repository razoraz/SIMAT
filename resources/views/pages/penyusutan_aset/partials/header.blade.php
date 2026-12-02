<div class="relative overflow-hidden p-4 sm:p-6 rounded-3xl bg-gradient-to-br from-slate-900 via-slate-900/95 to-slate-950 border border-slate-800 shadow-2xl backdrop-blur-xl">
    <style>
        /* Mode Layar Medium ke Bawah (< 1024px): Rata Tengah Simetris */
        @media (max-width: 1023px) {
            .atb-banner-wrap {
                flex-direction: column !important;
                align-items: center !important;
                text-align: center !important;
                gap: 1.25rem !important;
            }
            .atb-text-col {
                width: 100% !important;
                text-align: center !important;
            }
            .atb-badges-row,
            .atb-title {
                justify-content: center !important;
                text-align: center !important;
            }
            .atb-desc {
                margin-left: auto !important;
                margin-right: auto !important;
                text-align: center !important;
            }
            .atb-controls-wrap,
            .atb-filter-form {
                justify-content: center !important;
                width: 100% !important;
            }
        }
        /* Mode Desktop Luas (>= 1024px): Rata Kiri Standar */
        @media (min-width: 1024px) {
            .atb-banner-wrap {
                flex-direction: row !important;
                align-items: center !important;
                justify-content: space-between !important;
            }
            .atb-text-col {
                text-align: left !important;
            }
            .atb-badges-row,
            .atb-title {
                justify-content: flex-start !important;
                text-align: left !important;
            }
            .atb-desc {
                margin-left: 0 !important;
                margin-right: 0 !important;
                text-align: left !important;
            }
            .atb-controls-wrap,
            .atb-filter-form {
                justify-content: flex-end !important;
                width: auto !important;
            }
        }
    </style>

    <div class="absolute -right-16 -top-16 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute right-32 -bottom-16 w-56 h-56 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="atb-banner-wrap relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
        {{-- Sisi Kiri: Judul & Keterangan --}}
        <div class="atb-text-col space-y-2 min-w-0">
            <div class="atb-badges-row flex items-center gap-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-[10px] font-mono font-black uppercase tracking-wider bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 flex items-center gap-1.5 shadow-sm max-w-full">
                    <span class="w-2 h-2 rounded-full bg-indigo-400 animate-pulse shrink-0"></span>
                    <span class="truncate sm:whitespace-normal">Penyusutan &amp; Amortisasi Aset</span>
                </span>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-slate-800/80 text-slate-300 border border-slate-700">
                    KIB B–E (1.3.7) • ATB (1.5.5)
                </span>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-cyan-500/10 text-cyan-300 border border-cyan-500/30">
                    Tarif Garis Lurus per Kelompok
                </span>
            </div>

            <h1 class="atb-title text-xl sm:text-2xl font-black text-white tracking-tight flex flex-wrap items-center gap-2.5 break-words">
                <span>📉</span>
                <span>Penyusutan Aset (1.3.7 &amp; 1.5.5)</span>
            </h1>
            <p class="atb-desc text-xs text-slate-400 max-w-3xl leading-relaxed break-words">
                Perhitungan akumulasi penyusutan Aset Tetap <code class="text-cyan-300 font-mono">1.3.7</code> (KIB B–E) dan amortisasi ATB <code class="text-indigo-300 font-mono">1.5.5</code> (<code class="text-cyan-300 font-mono">Nilai Perolehan × Tarif %</code>), beban tahun berjalan, serta nilai buku bersih tanpa mengubah NIBAR aset (<code class="text-slate-300 font-mono">1.3.2–1.3.5</code> &amp; <code class="text-slate-300 font-mono">1.5.3</code>).
            </p>
        </div>

        {{-- Sisi Kanan: Filter Periode & Tombol Atur Tarif --}}
        <div class="atb-controls-wrap flex flex-wrap items-end gap-2.5 shrink-0 max-w-full">
            <form method="GET" action="{{ route('penyusutan_aset.index') }}" class="atb-filter-form flex items-end gap-2.5 flex-wrap max-w-full">
                <div class="space-y-1 min-w-0 max-w-full">
                    <label class="block text-[10px] font-mono uppercase tracking-wider text-slate-400 font-bold text-left">Tahun:</label>
                    <select name="tahun" onchange="this.form.submit()"
                            class="px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs font-mono font-bold text-white focus:outline-none focus:border-indigo-500 shadow-inner max-w-full cursor-pointer">
                        <option value="all" {{ $selectedTahun === 'all' ? 'selected' : '' }}>Semua Tahun</option>
                        @foreach ($tahunList as $th)
                            <option value="{{ $th }}" {{ (string) $selectedTahun === (string) $th ? 'selected' : '' }}>
                                {{ $th }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1 min-w-0 max-w-full">
                    <label class="block text-[10px] font-mono uppercase tracking-wider text-slate-400 font-bold text-left">Periode:</label>
                    <select name="triwulan" onchange="this.form.submit()"
                            class="px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-xs font-semibold text-white focus:outline-none focus:border-indigo-500 shadow-inner max-w-full cursor-pointer">
                        <option value="all" {{ $selectedTw === 'all' ? 'selected' : '' }}>Seluruh Tahun</option>
                        <option value="1" {{ $selectedTw === '1' ? 'selected' : '' }}>Triwulan I (TW I)</option>
                        <option value="2" {{ $selectedTw === '2' ? 'selected' : '' }}>Triwulan II (TW II)</option>
                        <option value="3" {{ $selectedTw === '3' ? 'selected' : '' }}>Triwulan III (TW III)</option>
                        <option value="4" {{ $selectedTw === '4' ? 'selected' : '' }}>Triwulan IV (TW IV)</option>
                    </select>
                </div>
            </form>

            <a :href="'{{ route('penyusutan_aset.export') }}?tahun=' + encodeURIComponent('{{ $selectedTahun }}') + '&triwulan=' + encodeURIComponent('{{ $selectedTw }}') + '&group=' + encodeURIComponent(groupFilter) + '&jenis=' + encodeURIComponent(jenisFilter) + '&status=' + encodeURIComponent(statusFilter) + '&q=' + encodeURIComponent(searchQuery)"
               class="px-3.5 py-2 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-300 border border-emerald-500/40 text-xs font-extrabold transition-all flex items-center gap-1.5 shadow-lg shadow-emerald-500/10 cursor-pointer active:scale-95 whitespace-nowrap">
                <span>📥</span>
                <span>Export Excel</span>
            </a>

            <button type="button" @click="openTarifModal()"
                    class="px-3.5 py-2 rounded-xl bg-cyan-500/15 hover:bg-cyan-500/25 text-cyan-300 border border-cyan-500/40 text-xs font-extrabold transition-all flex items-center gap-1.5 shadow-lg shadow-cyan-500/10 cursor-pointer active:scale-95 whitespace-nowrap">
                <span>⚙️</span>
                <span>Atur Tarif</span>
            </button>
        </div>
    </div>
</div>
