<script>
    function mutasiEksternalCatalog() {
        return {
            activeDirection: 'masuk',
            searchQuery: '',
            statusFilter: 'all',
            categoryFilter: 'all',
            showDetailModal: false,
            selectedMutasi: null,
            selectedAstapDetail: null,
            detailPenempatanFilter: 'all',
            detailKondisiFilter: 'all',
            detailSearchQuery: '',
            showPrintModal: false,
            showEditForm: false,
            printDoc: null,
            showDeleteModal: false,
            itemToDelete: null,
            deleteAlasan: '',
            isDeleting: false,

            // Modal Pembatalan Mutasi State
            showBatalModal: false,
            itemToBatal: null,
            batalAlasan: '',
            isCancelling: false,

            // Modal Reaktivasi Mutasi State
            showReaktivasiModal: false,
            itemToReaktivasi: null,
            reaktivasiAlasan: '',
            isReactivating: false,

            // Modal Edit Mutasi Keluar & Swap NIBAR State
            showEditKeluarModal: false,

            // Modal Ekspor Excel State (Standar 7 Sheet BPKAD / SIMAT-RK)
            showExportModal: false,
            exportDirection: 'all',
            exportYear: 'all',
            exportTriwulan: 'all',
            exportCategory: 'all',
            isSubmittingExport: false,

            // State Dokumen Viewer Interaktif
            previewDocModalOpen: false,
            previewDocUrl: '',
            previewDocTitle: '',
            previewDocType: '',
            editingKeluarItem: null,
            editKeluarForm: {
                id: null,
                nomor_bamb: '',
                tanggal_mutasi: '',
                opd_tujuan: '',
                pj_tujuan_nama: '',
                pj_tujuan_nip: '',
                pj_tujuan_jabatan: '',
                pj_asal_nama: '',
                pj_asal_nip: '',
                pj_asal_jabatan: '',
                nomor_sk_dasar: '',
                alasan_mutasi: '',
                selected_register_ids: [],
            },
            editKeluarAllRegisters: [],
            editKeluarSearchNibar: '',
            isSavingKeluar: false,

            // Modal Edit Kondisi Register NIBAR State
            showEditKondisiModal: false,
            editingRegisterItem: null,
            newKondisiValue: 'Baik',
            isSavingKondisi: false,

            // Modal Riwayat Mutasi Register NIBAR State
            showRiwayatModal: false,
            riwayatActiveTab: 'semua',
            selectedRiwayatRegister: null,
            selectedRiwayatMutasis: [],
            selectedRiwayatMutasisInternal: [],
            selectedRiwayatMutasisEksternal: [],
            selectedRiwayatReklas: [],
            selectedRiwayatTimeline: [],
            selectedRiwayatCounts: { internal: 0, eksternal: 0, reklas: 0, total: 0 },
            isLoadingRiwayat: false,

            getQrCodeSvg(text) {
                if (typeof window.getQrCodeSvg === 'function') {
                    return window.getQrCodeSvg(text);
                }
                return '';
            },

            mutasiEksternals: {{ Js::from($mutasiEksternals) }},

            init() {
                window.simatMutasiEksternals = this.mutasiEksternals;
                const params = new URLSearchParams(window.location.search);
                const searchParam = params.get('search');
                if (searchParam) {
                    this.searchQuery = decodeURIComponent(searchParam);
                }
                if (searchParam || window.location.hash === '#tabel-mutasi-eksternal') {
                    setTimeout(() => {
                        const tbl = document.getElementById('tabel-mutasi-eksternal');
                        if (tbl) {
                            tbl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    }, 300);
                }
            },

            get countMasuk() {
                return this.mutasiEksternals.filter(item => item.tipe !== 'keluar').length;
            },

            get countKeluar() {
                return this.mutasiEksternals.filter(item => item.tipe === 'keluar').length;
            },

            get currentDirectionItems() {
                return this.mutasiEksternals.filter(item => {
                    if (this.activeDirection === 'keluar') {
                        return item.tipe === 'keluar';
                    }
                    return item.tipe !== 'keluar';
                });
            },

            get filteredMutasis() {
                const query = (this.searchQuery || '').toLowerCase().trim();

                return this.currentDirectionItems.filter(item => {
                    // Filter Kategori KIB
                    if (this.categoryFilter !== 'all') {
                        if ((item.category || '').toLowerCase() !== this.categoryFilter.toLowerCase()) return false;
                    }

                    // Filter Status BAST
                    const itemStatus = (item.status || '').toLowerCase();
                    if (this.statusFilter === 'selesai') {
                        if (itemStatus.includes('batal')) return false;
                        if (!itemStatus.includes('selesai') && !itemStatus.includes('disahkan') && itemStatus) return false;
                    } else if (this.statusFilter === 'dibatalkan') {
                        if (!itemStatus.includes('batal')) return false;
                    }

                    // Search Query (Nama Barang, Kode 108, NIBAR, Tahun, No BAST, OPD)
                    if (query) {
                        const match =
                            (item.nama_barang || '').toLowerCase().includes(query) ||
                            (item.nama || '').toLowerCase().includes(query) ||
                            (item.kode_barang || '').toLowerCase().includes(query) ||
                            (item.kode_108 || '').toLowerCase().includes(query) ||
                            (item.tahun_perolehan || '').toLowerCase().includes(query) ||
                            (item.kode || '').toLowerCase().includes(query) ||
                            (item.opd_asal || '').toLowerCase().includes(query) ||
                            (item.opd_tujuan || '').toLowerCase().includes(query) ||
                            (item.pejabat_opd_tujuan || '').toLowerCase().includes(query) ||
                            (item.pj_tujuan_nama || '').toLowerCase().includes(query) ||
                            (item.pj_asal_nama || '').toLowerCase().includes(query) ||
                            (item.nomor_sk_dasar || '').toLowerCase().includes(query) ||
                            (item.category || '').toLowerCase().includes(query) ||
                            (item.jenis || '').toLowerCase().includes(query) ||
                            (item.ruangan_asal || '').toLowerCase().includes(query);
                        if (!match) return false;
                    }

                    return true;
                });
            },

            get countAll() {
                return this.currentDirectionItems.length;
            },

            get totalNominal() {
                return this.currentDirectionItems.reduce((acc, curr) => acc + (parseFloat(curr.nilai_perolehan || curr.total_realisasi_num) || 0), 0);
            },

            get totalUnits() {
                return this.currentDirectionItems.reduce((acc, curr) => acc + (parseInt(curr.jumlah_volume || curr.item_count || 1) || 1), 0);
            },

            // =========================================================================
            // EKSPOR EXCEL MULTI-SHEET STANDAR 7 LEMBAR SHEET BPKAD / SIMAT-RK
            // =========================================================================
            openExportModal() {
                this.exportDirection = this.activeDirection || 'all';
                this.exportCategory = 'all';
                this.exportYear = 'all';
                this.exportTriwulan = 'all';
                window.simatMutasiEksternals = this.mutasiEksternals;
                this.showExportModal = true;
            },

            get exportAvailableYears() {
                const years = new Set();
                (this.mutasiEksternals || []).forEach(item => {
                    if (item.tahun_perolehan) {
                        const y = parseInt(item.tahun_perolehan);
                        if (!isNaN(y) && y > 1900) years.add(y);
                    }
                    if (item.tgl_raw) {
                        const y = new Date(item.tgl_raw).getFullYear();
                        if (!isNaN(y) && y > 1900) years.add(y);
                    }
                });
                years.add(new Date().getFullYear());
                return Array.from(years).sort((a, b) => b - a);
            },

            get exportFilteredCount() {
                const raw = this.mutasiEksternals || [];
                const fDir = this.exportDirection;
                const fYear = this.exportYear;
                const fTw = this.exportTriwulan;
                const fCat = this.exportCategory;

                const isTwMatch = (itemDate, itemTw, targetTw) => {
                    if (targetTw === 'all') return true;
                    let tw = itemTw;
                    if (!tw && itemDate) {
                        let m = 0;
                        const dmyMatch = String(itemDate).match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})/);
                        if (dmyMatch) {
                            m = parseInt(dmyMatch[2], 10);
                        } else {
                            const parsedD = new Date(itemDate);
                            if (!isNaN(parsedD.getTime())) {
                                m = parsedD.getMonth() + 1;
                            }
                        }
                        if (m >= 1 && m <= 3) tw = 'TW I';
                        else if (m >= 4 && m <= 6) tw = 'TW II';
                        else if (m >= 7 && m <= 9) tw = 'TW III';
                        else if (m >= 10 && m <= 12) tw = 'TW IV';
                    }
                    const targetKey = String(targetTw).replace(/[\s_]/g, '').toUpperCase();
                    const curTw = String(tw || '').replace(/[\s_]/g, '').toUpperCase();
                    if (!curTw) return false;
                    return (curTw === targetKey) ||
                           (targetKey === 'TWI' && curTw === 'TW1') || (targetKey === 'TW1' && curTw === 'TWI') ||
                           (targetKey === 'TWII' && curTw === 'TW2') || (targetKey === 'TW2' && curTw === 'TWII') ||
                           (targetKey === 'TWIII' && curTw === 'TW3') || (targetKey === 'TW3' && curTw === 'TWIII') ||
                           (targetKey === 'TWIV' && curTw === 'TW4') || (targetKey === 'TW4' && curTw === 'TWIV');
                };

                return raw.filter(item => {
                    if (item.is_deleted === 1) return false;
                    const itemIsKeluar = (item.tipe === 'keluar') || 
                                         (String(item.jenis || '').toLowerCase().includes('keluar')) || 
                                         (String(item.kategori_label || '').toLowerCase().includes('keluar'));
                    if (fDir === 'masuk' && itemIsKeluar) return false;
                    if (fDir === 'keluar' && !itemIsKeluar) return false;

                    const itemYear = String(item.tahun_perolehan || (item.tgl_raw ? new Date(item.tgl_raw).getFullYear() : ''));
                    if (fYear !== 'all' && itemYear !== String(fYear)) return false;

                    if (!isTwMatch(item.tgl_raw || item.mutasi_tanggal, item.triwulan, fTw)) return false;

                    if (fCat !== 'all' && fCat !== 'REKAP') {
                        const itemCat = typeof resolveItemCategory === 'function' ? resolveItemCategory(item) : (item.category || 'KIB B');
                        if (itemCat !== fCat) return false;
                    }
                    return true;
                }).length;
            },

            submitExport() {
                this.isSubmittingExport = true;
                window.simatMutasiEksternals = this.mutasiEksternals;
                try {
                    if (typeof exportMutasiEksternalToExcel !== 'function') {
                        throw new Error('Pustaka engine ekspor belum siap. Silakan muat ulang halaman.');
                    }
                    exportMutasiEksternalToExcel({
                        direction: this.exportDirection,
                        year: this.exportYear,
                        triwulan: this.exportTriwulan,
                        category: this.exportCategory
                    });
                    setTimeout(() => {
                        this.isSubmittingExport = false;
                        this.showExportModal = false;
                        const catLabel = this.exportCategory === 'all'
                            ? 'Lengkap (7 Sheet: Rekap, KIB A-E & Extracom)'
                            : (this.exportCategory === 'REKAP' ? 'Rekapitulasi' : (this.exportCategory === 'EXTRACOM' ? 'Extracom' : this.exportCategory));
                        const arahText = this.exportDirection === 'all' ? 'Semua Arah' : (this.exportDirection === 'masuk' ? 'Mutasi Masuk' : 'Transfer Keluar');
                        this.showToast(`Berhasil mengekspor Laporan Mutasi Eksternal [${arahText}] ${catLabel} (${this.exportTriwulan === 'all' ? 'Tahunan' : this.exportTriwulan}) ${this.exportYear === 'all' ? 'Semua Tahun' : this.exportYear}!`, 'success');
                    }, 1000);
                } catch (err) {
                    console.error('Error ekspor excel mutasi eksternal:', err);
                    this.isSubmittingExport = false;
                    if (typeof isExportingMutasi !== 'undefined') isExportingMutasi = false;
                    this.showToast('Gagal mengekspor file Excel: ' + (err.message || 'Terjadi kesalahan sistem'), 'error');
                }
            },

            get countSkpd() {
                const opds = this.currentDirectionItems.map(m => (this.activeDirection === 'keluar' ? (m.opd_tujuan || '') : (m.opd_asal || '')).trim()).filter(Boolean);
                return new Set(opds).size;
            },

            get countSelesai() {
                return this.currentDirectionItems.filter(m => {
                    const st = (m.status || '').toLowerCase();
                    return !st.includes('batal') && (st.includes('selesai') || st.includes('disahkan') || !st);
                }).length;
            },

            get countDibatalkan() {
                return this.currentDirectionItems.filter(m => (m.status || '').toLowerCase().includes('batal')).length;
            },

            formatRupiah(val) {
                return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
            },

            // Hitung statistik kondisi dari registers suatu aset (Hanya 3 Kondisi: Baik, Kurang Baik, Rusak Berat)
            getKondisiStats(item) {
                if (!item) return { total: 0, baik: 0, kurang_baik: 0, rusak_ringan: 0, rusak_berat: 0, pct_baik: 100, pct_kb: 0, pct_rr: 0, pct_rb: 0, kondisi_dominan: 'Baik', is_multi: false, text: 'Baik (100%)', badge_class: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30', dot_class: 'bg-emerald-400' };
                let regs = item.registers || [];
                if (regs.length === 0 && item.items && item.items.length > 0) {
                    regs = item.items;
                }
                const total = regs.length;
                if (total === 0) {
                    const k = item.kondisi || item.kondisi_barang || 'Baik';
                    const isKb = k === 'Kurang Baik' || k === 'KB' || k === 'Rusak Ringan' || k === 'RR';
                    const isRb = k === 'Rusak Berat' || k === 'RB' || k === 'Rusak';
                    const dominan = isKb ? 'Kurang Baik' : (isRb ? 'Rusak Berat' : 'Baik');
                    const badgeClass = dominan === 'Baik' ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : (dominan === 'Kurang Baik' ? 'bg-amber-500/15 text-amber-300 border-amber-500/30' : 'bg-rose-500/15 text-rose-300 border-rose-500/30');
                    const dotClass = dominan === 'Baik' ? 'bg-emerald-400' : (dominan === 'Kurang Baik' ? 'bg-amber-400' : 'bg-rose-400');
                    return {
                        total: 1,
                        baik: dominan === 'Baik' ? 1 : 0,
                        kurang_baik: isKb ? 1 : 0,
                        rusak_ringan: 0,
                        rusak_berat: isRb ? 1 : 0,
                        pct_baik: dominan === 'Baik' ? 100 : 0,
                        pct_kb: isKb ? 100 : 0,
                        pct_rr: 0,
                        pct_rb: isRb ? 100 : 0,
                        kondisi_dominan: dominan,
                        is_multi: false,
                        text: dominan + ' (100%)',
                        badge_class: badgeClass,
                        dot_class: dotClass
                    };
                }
                const baik = regs.filter(r => (r.kondisi || 'Baik') === 'Baik' || r.kondisi === 'B').length;
                const kb   = regs.filter(r => r.kondisi === 'Kurang Baik' || r.kondisi === 'KB' || r.kondisi === 'Rusak Ringan' || r.kondisi === 'RR').length;
                const rb   = regs.filter(r => r.kondisi === 'Rusak Berat' || r.kondisi === 'RB' || r.kondisi === 'Rusak').length;
                const dominan = (baik >= kb && baik >= rb) ? 'Baik' : ((kb >= rb) ? 'Kurang Baik' : 'Rusak Berat');
                const isSingle = (baik === total) || (kb === total) || (rb === total);

                const pct_baik = Math.round((baik / total) * 100);
                const pct_kb   = Math.round((kb   / total) * 100);
                const pct_rr   = 0;
                const pct_rb   = Math.round((rb   / total) * 100);

                let parts = [];
                if (baik > 0) parts.push(`${pct_baik}% Baik (${baik}/${total})`);
                if (kb > 0)   parts.push(`${pct_kb}% Kurang Baik (${kb}/${total})`);
                if (rb > 0)   parts.push(`${pct_rb}% Rusak Berat (${rb}/${total})`);

                let text = parts.join(' • ');
                if (isSingle) {
                    if (baik === total) text = total > 1 ? `Baik (${total} Aset)` : 'Baik';
                    else if (kb === total) text = total > 1 ? `Kurang Baik (${total} Aset)` : 'Kurang Baik';
                    else if (rb === total) text = total > 1 ? `Rusak Berat (${total} Aset)` : 'Rusak Berat';
                }

                let badgeClass = 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30';
                if (rb > 0 && rb >= baik && rb >= kb) {
                    badgeClass = 'bg-rose-500/15 text-rose-300 border-rose-500/30';
                } else if (kb > 0 && kb >= baik) {
                    badgeClass = 'bg-amber-500/15 text-amber-300 border-amber-500/30';
                } else if (!isSingle) {
                    badgeClass = 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30';
                }

                let dotClass = pct_baik === 100 ? 'bg-emerald-400' : (pct_rb > 0 ? 'bg-rose-400' : 'bg-amber-400');

                return {
                    total,
                    baik,
                    kurang_baik: kb,
                    rusak_ringan: 0,
                    rusak_berat: rb,
                    pct_baik,
                    pct_kb,
                    pct_rr: 0,
                    pct_rb,
                    kondisi_dominan: dominan,
                    is_multi: !isSingle,
                    text,
                    badge_class: badgeClass,
                    dot_class: dotClass
                };
            },

            resetFilters() {
                this.searchQuery = '';
                this.statusFilter = 'all';
                this.categoryFilter = 'all';
            },

            formatTanggalIndo(val) {
                if (!val) return '-';
                val = String(val).trim();
                if (/^\d{4}-\d{2}-\d{2}/.test(val)) {
                    const parts = val.split('-');
                    return `${parts[2].slice(0, 2)}/${parts[1]}/${parts[0]}`;
                }
                return val;
            },

            isRegisterPlacedInUnit(reg) {
                if (!reg) return false;
                if (reg.unit_id) return true;
                if (!reg.ruang_pemegang) return false;
                const clean = String(reg.ruang_pemegang).trim().toLowerCase();
                const unplacedPlaceholders = [
                    '', '-', 'belum ditempatkan', 'belum ditempatkan / di gudang',
                    'belum ditempatkan / di gudang aset', 'gudang aset',
                    'gudang aset utama / belum ditempatkan', 'gudang perbekalan'
                ];
                if (unplacedPlaceholders.includes(clean)) return false;
                if (clean.startsWith('kemitraan (')) return false;
                if (clean.startsWith('telah dikembalikan')) return false;
                return true;
            },

            get filteredRegisters() {
                const target = this.selectedAstapDetail || this.selectedMutasi;
                if (!target) return [];
                let regs = target.registers || [];
                if (regs.length === 0 && target.items && target.items.length > 0) {
                    regs = target.items.map((it, idx) => ({
                        id: it.id || (idx + 1),
                        nibar: it.nibar || it.kode_barang || '-',
                        no_register: it.nibar || ('REG-' + (idx + 1)),
                        kondisi: it.kondisi || 'Baik',
                        ruang_pemegang: it.ruangan_asal || (target.opd_tujuan || 'SKPD Penerima'),
                        status: target.tipe === 'keluar' ? 'Mutasi Keluar OPD' : 'Tersedia'
                    }));
                }
                if (!regs || regs.length === 0) return [];
                const q = (this.detailSearchQuery || '').toLowerCase().trim();
                const filtered = regs.filter(reg => {
                    if (this.detailPenempatanFilter === 'sudah' && !this.isRegisterPlacedInUnit(reg)) return false;
                    if (this.detailPenempatanFilter === 'belum' && this.isRegisterPlacedInUnit(reg)) return false;
                    if (this.detailKondisiFilter !== 'all') {
                        const k = reg.kondisi || 'Baik';
                        if (this.detailKondisiFilter === 'Baik' && k !== 'Baik' && k !== 'B') return false;
                        if (this.detailKondisiFilter === 'Kurang Baik' && k !== 'Kurang Baik' && k !== 'KB' && k !== 'Rusak Ringan' && k !== 'RR') return false;
                        if (this.detailKondisiFilter === 'Rusak Berat' && k !== 'Rusak Berat' && k !== 'RB' && k !== 'Rusak') return false;
                    }
                    if (q) {
                        const nibar = (reg.nibar || reg.no_register || '').toLowerCase();
                        const ruang = (reg.ruang_pemegang || '').toLowerCase();
                        if (!nibar.includes(q) && !ruang.includes(q)) return false;
                    }
                    return true;
                });

                // Pastikan selalu terurut berdasarkan nomor urut NIBAR ascending (0001 di paling atas)
                return filtered.sort((a, b) => {
                    const numA = a.no_register_int || parseInt((a.nibar || a.no_register || '').slice(-7)) || 0;
                    const numB = b.no_register_int || parseInt((b.nibar || b.no_register || '').slice(-7)) || 0;
                    if (numA !== numB) return numA - numB;
                    return (a.nibar || a.no_register || '').localeCompare(b.nibar || b.no_register || '');
                });
            },

            syncRepeaterItemsWithVolume(items, targetTotal, qtyKeys = []) {
                if (!Array.isArray(items) || items.length === 0) return [];
                if (targetTotal <= 0) return [];

                let remainingQuota = targetTotal;
                let result = [];

                for (let i = 0; i < items.length; i++) {
                    if (remainingQuota <= 0) break;
                    let item = JSON.parse(JSON.stringify(items[i]));

                    let activeQtyKey = null;
                    let curQty = 1;
                    for (let k of qtyKeys) {
                        if (item[k] !== undefined && item[k] !== null && item[k] !== '') {
                            activeQtyKey = k;
                            curQty = parseFloat(item[k]) || 1;
                            break;
                        }
                    }

                    if (curQty <= remainingQuota) {
                        if (activeQtyKey) item[activeQtyKey] = curQty;
                        result.push(item);
                        remainingQuota -= curQty;
                    } else {
                        if (activeQtyKey) item[activeQtyKey] = remainingQuota;
                        result.push(item);
                        remainingQuota = 0;
                        break;
                    }
                }

                return result;
            },

            getEffectiveKibCategory(astap) {
                if (!astap) return 'KIB B';
                let cat = String(astap.category || '').toUpperCase().trim();
                if (cat === 'KIB A' || cat === 'KIB B' || cat === 'KIB C' || cat === 'KIB D' || cat === 'KIB E' || cat === 'KIB F' || cat === 'EXTRACOM' || cat === 'ATB' || cat === 'ASET LAIN' || cat === 'ASET LAINNYA') {
                    return (cat === 'ASET LAINNYA') ? 'ASET LAIN' : cat;
                }

                let spec = astap.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                }

                const kibSpec = String(spec?.kategori_kib || '').toUpperCase();
                if (kibSpec.includes('KIB A') || kibSpec.includes('TANAH')) return 'KIB A';
                if (kibSpec.includes('KIB B') || kibSpec.includes('MESIN') || kibSpec.includes('PERALATAN')) return 'KIB B';
                if (kibSpec.includes('KIB C') || kibSpec.includes('GEDUNG') || kibSpec.includes('BANGUNAN')) return 'KIB C';
                if (kibSpec.includes('KIB D') || kibSpec.includes('JARINGAN') || kibSpec.includes('JALAN') || kibSpec.includes('IRIGASI')) return 'KIB D';
                if (kibSpec.includes('KIB E') || kibSpec.includes('LAINNYA') || kibSpec.includes('BUKU')) return 'KIB E';

                const kd = String(astap.kode_barang || astap.kode_108 || '');
                if (kd.startsWith('1.3.1')) return 'KIB A';
                if (kd.startsWith('1.3.2')) return 'KIB B';
                if (kd.startsWith('1.3.3')) return 'KIB C';
                if (kd.startsWith('1.3.4')) return 'KIB D';
                if (kd.startsWith('1.3.5')) return 'KIB E';

                if (spec?.mesin_items?.some(m => m.mesin_nama_barang || m.mesin_merk || m.mesin_type || (parseFloat(m.mesin_nilai_satuan) > 0))) return 'KIB B';
                if (spec?.tanah_items?.some(t => t.tanah_luas_m2 || t.tanah_hak || (parseFloat(t.tanah_nilai_satuan) > 0))) return 'KIB A';
                if (spec?.gedung_items?.some(g => g.gedung_nama_barang || g.gedung_luas_m2 || (parseFloat(g.gedung_nilai_satuan) > 0))) return 'KIB C';
                if (spec?.jaringan_items?.some(j => j.jaringan_nama_barang || j.jaringan_konstruksi || (parseFloat(j.jaringan_nilai_satuan) > 0))) return 'KIB D';
                if (spec?.lainnya_items?.some(l => l.lainnya_nama_barang || l.lainnya_judul || (parseFloat(l.lainnya_nilai_satuan) > 0))) return 'KIB E';

                const nama = String(astap.nama_barang || '').toLowerCase();
                if (nama.includes('tanah')) return 'KIB A';
                if (nama.includes('gedung') || nama.includes('bangunan')) return 'KIB C';
                if (nama.includes('jalan') || nama.includes('jaringan') || nama.includes('irigasi')) return 'KIB D';
                if (nama.includes('buku') || nama.includes('hewan') || nama.includes('kesenian')) return 'KIB E';

                return 'KIB B';
            },

            getTanahItemsForDetail(astap) {
                if (!astap) return [];
                let spec = astap.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                }
                const targetTotal = (astap.registers && astap.registers.length > 0) ? astap.registers.length : (parseInt(astap.jumlah_volume) || 1);
                if (spec && Array.isArray(spec.tanah_items) && spec.tanah_items.length > 0) {
                    const valid = spec.tanah_items.filter(t => t.tanah_luas_m2 || t.tanah_hak || t.tanah_sertifikat_no || (parseFloat(t.tanah_nilai_satuan) > 0));
                    const toSync = valid.length > 0 ? valid : spec.tanah_items;
                    return this.syncRepeaterItemsWithVolume(toSync, targetTotal, ['tanah_jumlah_bidang', 'tanah_jumlah_barang']);
                }
                return [];
            },

            getMesinItemsForDetail(astap) {
                if (!astap) return [];
                let spec = astap.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                }
                const targetTotal = (astap.registers && astap.registers.length > 0) ? astap.registers.length : (parseInt(astap.jumlah_volume) || 1);
                if (spec && Array.isArray(spec.mesin_items) && spec.mesin_items.length > 0) {
                    const valid = spec.mesin_items.filter(m => m.mesin_nama_barang || m.mesin_merk || m.mesin_type || m.mesin_no_pabrik || (parseFloat(m.mesin_nilai_satuan) > 0));
                    const toSync = valid.length > 0 ? valid : spec.mesin_items;
                    return this.syncRepeaterItemsWithVolume(toSync, targetTotal, ['mesin_jumlah_barang']);
                }
                return [];
            },

            getGedungItemsForDetail(astap) {
                if (!astap) return [];
                let spec = astap.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                }
                const targetTotal = (astap.registers && astap.registers.length > 0) ? astap.registers.length : (parseInt(astap.jumlah_volume) || 1);
                if (spec && Array.isArray(spec.gedung_items) && spec.gedung_items.length > 0) {
                    return this.syncRepeaterItemsWithVolume(spec.gedung_items, targetTotal, ['gedung_jumlah_bangunan']);
                }
                return [];
            },

            getJaringanItemsForDetail(astap) {
                if (!astap) return [];
                let spec = astap.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                }
                const targetTotal = (astap.registers && astap.registers.length > 0) ? astap.registers.length : (parseInt(astap.jumlah_volume) || 1);
                if (spec && Array.isArray(spec.jaringan_items) && spec.jaringan_items.length > 0) {
                    return this.syncRepeaterItemsWithVolume(spec.jaringan_items, targetTotal, ['jaringan_jumlah', 'jaringan_jumlah_barang']);
                }
                return [];
            },

            getLainnyaItemsForDetail(astap) {
                if (!astap) return [];
                let spec = astap.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                }
                const targetTotal = (astap.registers && astap.registers.length > 0) ? astap.registers.length : (parseInt(astap.jumlah_volume) || 1);
                if (spec && Array.isArray(spec.lainnya_items) && spec.lainnya_items.length > 0) {
                    return this.syncRepeaterItemsWithVolume(spec.lainnya_items, targetTotal, ['lainnya_jumlah_barang', 'lainnya_jumlah']);
                }
                return [];
            },

            getRincianNibar(astap, idx = 0, type = null) {
                if (!astap || !astap.registers || astap.registers.length === 0) return null;
                const reg = astap.registers[idx] || astap.registers[0];
                if (!reg || !reg.nibar) return null;
                return {
                    label: 'NIBAR: ' + reg.nibar,
                    tooltip: 'Nomor Induk Barang: ' + reg.nibar
                };
            },

            downloadQrCodeNibar(reg, astap) {
                const nibar = reg.nibar || reg.no_register || (astap ? (astap.kode_barang || astap.kode) : 'ASET');
                const scanUrl = window.location.origin + '/scan/' + encodeURIComponent(nibar);
                const triggerDownload = (dataUrl, ext) => {
                    const link = document.createElement('a');
                    link.href = dataUrl;
                    link.download = 'QR_' + String(nibar).replace(/[^a-zA-Z0-9_-]/g, '_') + '.' + ext;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                };
                if (window.QRCode && typeof window.QRCode.toDataURL === 'function') {
                    window.QRCode.toDataURL(scanUrl, {
                        width: 300,
                        margin: 2,
                        color: { dark: '#000000', light: '#ffffff' },
                        errorCorrectionLevel: 'M'
                    }).then(url => triggerDownload(url, 'png'))
                      .catch(() => {
                          if (typeof window.getQrCodeSvg === 'function') {
                              triggerDownload(window.getQrCodeSvg(scanUrl, 2), 'svg');
                          }
                      });
                } else if (typeof window.getQrCodeSvg === 'function') {
                    triggerDownload(window.getQrCodeSvg(scanUrl, 2), 'svg');
                }
            },

            openDocPreview(url, title) {
                if (!url) return;
                const cleanUrl = String(url).split('?')[0].split('#')[0].toLowerCase();
                this.previewDocUrl = url;
                this.previewDocTitle = title || 'Dokumen Mutasi Eksternal';
                this.previewDocType = cleanUrl.endsWith('.pdf') ? 'pdf' : 'image';
                this.previewDocModalOpen = true;
            },

            closeDocPreview() {
                this.previewDocModalOpen = false;
                setTimeout(() => {
                    this.previewDocUrl = '';
                    this.previewDocTitle = '';
                    this.previewDocType = '';
                }, 200);
            },

            openDetail(item) {
                if (!item) return;
                this.selectedMutasi = item;
                this.selectedAstapDetail = item;
                if (this.selectedAstapDetail && typeof this.selectedAstapDetail.spesifikasi_json === 'string') {
                    try {
                        this.selectedAstapDetail.spesifikasi_json = JSON.parse(this.selectedAstapDetail.spesifikasi_json);
                    } catch(e) {}
                }
                if (this.selectedAstapDetail && Array.isArray(this.selectedAstapDetail.registers)) {
                    this.selectedAstapDetail.registers.sort((a, b) => {
                        const numA = a.no_register_int || parseInt((a.nibar || a.no_register || '').slice(-7)) || 0;
                        const numB = b.no_register_int || parseInt((b.nibar || b.no_register || '').slice(-7)) || 0;
                        if (numA !== numB) return numA - numB;
                        return (a.nibar || a.no_register || '').localeCompare(b.nibar || b.no_register || '');
                    });
                }
                this.detailKondisiFilter = 'all';
                this.detailPenempatanFilter = 'all';
                this.detailSearchQuery = '';
                this.showDetailModal = true;
            },

            showToast(message, type = 'success') {
                const cleanMsg = String(message || '').replace(/^[\s✅✔️☑️✓✔⚠️❌🚫⛔ℹ️🗑️✏️🔑💾]+/, '').trim();
                if (typeof window.showSimatToast === 'function') {
                    window.showSimatToast(cleanMsg, type);
                } else {
                    alert((type === 'error' ? '❌ ' : '✓ ') + cleanMsg);
                }
            },

            openReklas(item) {
                if (!item) return;
                if (!item.is_tutup_buku) {
                    this.showBelumTutupBukuReklasWarning(item);
                    return;
                }
                const searchKey = item.kode_barang || item.nama_murni || item.nama || item.kode || '';
                window.location.href = `/astap?search=${encodeURIComponent(searchKey)}&open_reklas=${item.id}`;
            },

            showBelumTutupBukuReklasWarning(item) {
                const yr = item?.tahun_perolehan || '-';
                const name = item?.nama_murni || item?.nama || 'Aset Mutasi';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Aset Belum Ditutup Buku',
                        html: `<p class="text-sm text-slate-300">Aset <b>"${name}"</b> (T.A. ${yr}) belum berstatus Tutup Buku.<br>Sesuai tata kelola aset, Reklasifikasi (pindah KIB, ekstrakomptabel, koreksi rekening) hanya dapat dilakukan pada aset yang telah resmi ditutup buku.</p><p class="mt-2 text-xs text-amber-400">Silakan gunakan tombol "Ubah" untuk memperbaiki data aset sebelum buku tahunan ditutup.</p>`,
                        confirmButtonColor: '#4f46e5',
                        background: '#0f172a',
                        color: '#f8fafc',
                        confirmButtonText: 'Mengerti'
                    });
                } else {
                    alert(`Aset "${name}" belum berstatus Tutup Buku. Reklasifikasi hanya dapat dilakukan setelah aset resmi ditutup buku.`);
                }
            },

            showSudahTutupBukuEditWarning(item) {
                const yr = item?.tahun_perolehan || '-';
                const name = item?.nama_murni || item?.nama || 'Aset Mutasi';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Periode Telah Ditutup Buku',
                        html: `<p class="text-sm text-slate-300">Aset <b>"${name}"</b> (T.A. ${yr}) telah resmi ditutup buku.<br>Data perolehan awal dilindungi dan tidak dapat diubah lagi secara langsung.</p><p class="mt-2 text-xs text-indigo-400">Untuk koreksi klasifikasi atau mutasi, silakan gunakan tombol Reklasifikasi.</p>`,
                        confirmButtonColor: '#4f46e5',
                        background: '#0f172a',
                        color: '#f8fafc',
                        confirmButtonText: 'Mengerti'
                    });
                } else {
                    alert(`Aset "${name}" telah berstatus Tutup Buku. Data perolehan tidak dapat diubah lagi.`);
                }
            },

            openPrintModal(item) {
                if (!item) return;
                if (((item.status || '').toLowerCase().includes('batal'))) {
                    this.showToast('Pencetakan BAST dinonaktifkan karena transaksi mutasi telah dibatalkan.', 'error');
                    return;
                }
                this.showDetailModal = false;

                const hariMap = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                const bulanMap = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

                let dateObj = new Date();
                if (item.tgl_raw) {
                    const parsed = new Date(item.tgl_raw);
                    if (!isNaN(parsed.getTime())) dateObj = parsed;
                } else if (item.tgl) {
                    const parts = String(item.tgl).split('/');
                    if (parts.length === 3) {
                        const d = parseInt(parts[0], 10);
                        const m = parseInt(parts[1], 10) - 1;
                        const y = parseInt(parts[2], 10);
                        dateObj = new Date(y, m, d);
                    }
                }

                const hari = hariMap[dateObj.getDay()] || 'Selasa';
                const tglAngka = dateObj.getDate();
                const bulan = bulanMap[dateObj.getMonth() + 1] || 'September';
                const tahun = dateObj.getFullYear();

                const id = item.mutasi_id || item.id || 1;
                const nomorBast = item.kode || `000.2.3.2/PLP-${String(id).padStart(3, '0')}/430.10.7/${tahun}`;

                let itemsList = [];
                if (item.items && Array.isArray(item.items) && item.items.length > 0) {
                    itemsList = item.items.map((it, idx) => ({
                        no: idx + 1,
                        nama_barang: it.nama_barang || item.nama_barang || item.nama || 'Barang Milik Daerah',
                        spesifikasi: it.spesifikasi || it.merk || item.keterangan || '-',
                        nibar: it.nibar || item.kode_barang || '-',
                        kode_108: it.kode_108 || item.kode_108 || '-',
                        volume: it.volume || it.qty || 1,
                        satuan: it.satuan || item.satuan || 'Unit',
                        kondisi: it.kondisi || item.kondisi || 'Baik',
                        harga_satuan: it.harga_satuan || item.harga_satuan || 0,
                        nilai_total: it.nilai_total || (it.volume ? (it.volume * (it.harga_satuan || item.harga_satuan || 0)) : (item.nilai_perolehan || 0))
                    }));
                } else {
                    const vol = parseInt(item.jumlah_volume || 1, 10);
                    const nilai = parseFloat(item.nilai_perolehan || item.total_realisasi_num || 0);
                    itemsList = [{
                        no: 1,
                        nama_barang: item.nama_barang || item.nama || 'Barang Milik Daerah',
                        spesifikasi: item.keterangan || item.spesifikasi || '-',
                        nibar: item.kode_barang || '-',
                        kode_108: item.kode_108 || '-',
                        volume: vol,
                        satuan: item.satuan || 'Unit',
                        kondisi: item.kondisi || 'Baik',
                        harga_satuan: item.harga_satuan || (vol > 0 ? (nilai / vol) : nilai),
                        nilai_total: nilai
                    }];
                }

                this.printDoc = {
                    ...item,
                    nomor_bast: nomorBast,
                    hari: hari,
                    tgl_angka: tglAngka,
                    bulan: bulan,
                    tahun: tahun,
                    tahun_anggaran: String(item.tahun_perolehan || tahun),
                    tgl_bast: `${tglAngka} ${bulan} ${tahun}`,

                    // Pihak Kesatu & Pihak Kedua (Disesuaikan dengan Arah Mutasi: Masuk vs Keluar)
                    opd_asal: (item.tipe === 'keluar') ? 'RSUD dr. H. Koesnandi Kabupaten Bondowoso' : (item.opd_asal || 'Dinas Kesehatan Kabupaten Bondowoso'),
                    alamat_instansi: (item.tipe === 'keluar') ? 'Jl. Piere Tendean No. 1, Bondowoso' : (item.alamat_instansi || (item.astap && item.astap.spesifikasi_json ? item.astap.spesifikasi_json.alamat_instansi : '') || ''),
                    pj_asal_nama: (item.tipe === 'keluar') ? ((item.pj_asal_nama && !item.pj_asal_nama.toLowerCase().includes('yus')) ? item.pj_asal_nama : 'BUDI HARTONO, S.Sos') : (item.pj_asal_nama || 'Pejabat Penyerah SKPD Pengirim'),
                    pj_asal_nip: (item.tipe === 'keluar') ? (item.pj_asal_nip || '19760229 200801 1 010') : (item.pj_asal_nip || '-'),
                    pj_asal_jabatan: (item.tipe === 'keluar') ? ((item.pj_asal_jabatan && !item.pj_asal_jabatan.toLowerCase().includes('direktur')) ? item.pj_asal_jabatan : 'Pengurus Barang Pengguna RSUD Dr. H. Koesnadi') : (item.pj_asal_jabatan || 'Pengurus Barang / PPK Asal'),
                    nomor_sk_dasar: item.nomor_sk_dasar || '',

                    // Pihak Kedua
                    opd_tujuan: (item.tipe === 'keluar') ? (item.opd_tujuan || 'SKPD / Instansi Penerima') : 'RSUD dr. H. Koesnandi Kabupaten Bondowoso',
                    pj_tujuan_nama: (item.tipe === 'keluar') 
                        ? (item.pejabat_opd_tujuan || item.pj_tujuan_nama || 'Pejabat Penerima OPD')
                        : ((item.pejabat_opd_tujuan && !item.pejabat_opd_tujuan.toLowerCase().includes('yus')) 
                            ? item.pejabat_opd_tujuan 
                            : ((item.pj_tujuan_nama && !item.pj_tujuan_nama.toLowerCase().includes('yus')) ? item.pj_tujuan_nama : 'BUDI HARTONO, S.Sos')),
                    pj_tujuan_nip: (item.tipe === 'keluar')
                        ? (item.nip_pejabat_opd_tujuan || item.pj_tujuan_nip || '-')
                        : ((item.nip_pejabat_opd_tujuan && !item.nip_pejabat_opd_tujuan.includes('19771002') && !item.nip_pejabat_opd_tujuan.includes('19690412'))
                            ? item.nip_pejabat_opd_tujuan 
                            : ((item.pj_tujuan_nip && !item.pj_tujuan_nip.includes('19771002') && !item.pj_tujuan_nip.includes('19690412')) ? item.pj_tujuan_nip : '19760229 200801 1 010')),
                    pj_tujuan_jabatan: (item.tipe === 'keluar')
                        ? (item.jabatan_opd_tujuan || 'Pengurus Barang / Pejabat Penerima OPD')
                        : (item.jabatan_opd_tujuan || 'Pengurus Barang Pengguna RSUD Dr. H. Koesnadi'),

                    // Pejabat Pengesah (Direktur RSUD Dr. H. Koesnadi)
                    direktur_nama: 'dr. YUS PRIYATNA ADRYANTO, Sp.P, FISR',
                    direktur_nip: '19771002 200604 1 006',
                    direktur_jabatan: 'Direktur RSUD dr. H. Koesnadi',

                    signed: true,
                    qr_hash: `BSRE-KOESNANDI-PLP-${id}-${tahun}`,
                    items: itemsList
                };

                this.showPrintModal = true;
                this.showEditForm = false;
            },

            toggleSign(doc) {
                if (!doc) return;
                doc.signed = !doc.signed;
                const tipeLabel = doc.tipe === 'keluar' ? 'BAST Mutasi Keluar' : 'BAST Mutasi Masuk';
                if (doc.signed) {
                    doc.qr_hash = doc.qr_hash || `BSRE-KOESNANDI-PLP-${doc.id || 1}-${doc.tahun || 2026}`;
                    if (typeof window.showSimatToast === 'function') {
                        window.showSimatToast(`✍️ ${tipeLabel} berhasil disahkan secara digital (BSrE Aktif)!`, 'success');
                    } else {
                        alert(`✍️ ${tipeLabel} berhasil disahkan secara digital (BSrE Aktif)!`);
                    }
                } else {
                    if (typeof window.showSimatToast === 'function') {
                        window.showSimatToast('↩️ Tanda tangan digital BSrE berhasil dibatalkan.', 'info');
                    } else {
                        alert('↩️ Tanda tangan digital BSrE berhasil dibatalkan.');
                    }
                }
            },

            printCurrent() {
                const el = document.getElementById('print-area-bast-eksternal');
                if (!el) {
                    window.print();
                    return;
                }

                let iframe = document.getElementById('simat-print-frame');
                if (iframe) {
                    iframe.remove();
                }

                iframe = document.createElement('iframe');
                iframe.id = 'simat-print-frame';
                iframe.style.position = 'fixed';
                iframe.style.right = '0';
                iframe.style.bottom = '0';
                iframe.style.width = '0';
                iframe.style.height = '0';
                iframe.style.border = '0';
                document.body.appendChild(iframe);

                const headStyles = Array.from(document.querySelectorAll('link[rel="stylesheet"], style'))
                    .map(elem => elem.outerHTML)
                    .join('\n');

                const doc = iframe.contentWindow.document;
                doc.open();
                doc.write(`<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>${this.printDoc?.tipe === 'keluar' ? 'BAST Mutasi Keluar BMD' : 'BAST Mutasi Masuk BMD'} - ${this.printDoc?.nomor_bast || 'RSUD Dr. H. Koesnandi'}</title>
    ${headStyles}
    <style>
        @page {
            size: auto;
            margin: 12mm 15mm 12mm 15mm;
        }
        *, *::before, *::after {
            box-sizing: border-box !important;
        }
        html, body {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            background-color: #ffffff !important;
            color: #000000 !important;
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .print-container {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 auto !important;
            padding: 0 !important;
        }
        table {
            border-collapse: collapse !important;
            width: 100% !important;
            max-width: 100% !important;
            table-layout: fixed !important;
        }
        th, td {
            border: 1px solid #000000 !important;
            word-wrap: break-word !important;
            overflow-wrap: break-word !important;
        }
        tr {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .kop-section, .ttd-section {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
    </style>
</head>
<body style="background:#ffffff; color:#000000; padding:0; margin:0;">
    <div style="width:100%; max-width:100%;">
        ${el.innerHTML}
    </div>
</body>
</html>`);
                doc.close();

                setTimeout(() => {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                }, 350);
            },

            deleteMutasi(item) {
                if (!item) return;
                this.itemToDelete = item;
                this.deleteAlasan = '';
                this.showDeleteModal = true;
            },

            async executeDelete() {
                if (!this.itemToDelete || this.isDeleting) return;
                this.isDeleting = true;

                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                const id = this.itemToDelete.mutasi_id || this.itemToDelete.id;
                const targetUrl = "{{ url('/mutasi-eksternal') }}/" + id;

                try {
                    const res = await fetch(targetUrl, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            alasan: this.deleteAlasan || 'Dihapus dari modul Mutasi Eksternal'
                        })
                    });

                    const d = await res.json();
                    this.isDeleting = false;

                    if (res.ok && d.success !== false) {
                        const delAstapId = this.itemToDelete.id;
                        const delMutasiId = this.itemToDelete.mutasi_id;

                        this.mutasiEksternals = this.mutasiEksternals.filter(m => 
                            Number(m.id) !== Number(delAstapId) && 
                            Number(m.mutasi_id) !== Number(delMutasiId)
                        );

                        if (this.selectedMutasi && (Number(this.selectedMutasi.id) === Number(delAstapId) || Number(this.selectedMutasi.mutasi_id) === Number(delMutasiId))) {
                            this.showDetailModal = false;
                            this.selectedMutasi = null;
                        }

                        this.showDeleteModal = false;
                        this.itemToDelete = null;

                        if (typeof window.showSimatToast === 'function') {
                            window.showSimatToast(d.message || 'Data mutasi aset berhasil dipindahkan ke Tong Sampah.', 'success');
                        } else {
                            alert('✓ ' + (d.message || 'Data mutasi aset berhasil dipindahkan ke Tong Sampah.'));
                        }
                    } else {
                        alert('❌ ' + (d.message || 'Gagal memindahkan data ke Tong Sampah.'));
                    }
                } catch (err) {
                    this.isDeleting = false;
                    console.error('Delete error:', err);
                    alert('❌ Terjadi kesalahan jaringan saat mencoba menghapus data.');
                }
            },

            openBatalModal(item) {
                if (!item) return;
                this.itemToBatal = item;
                this.batalAlasan = '';
                this.showBatalModal = true;
            },

            async executeBatal() {
                if (!this.itemToBatal || this.isCancelling) return;
                const reason = (this.batalAlasan || '').trim();
                if (!reason) {
                    this.showToast('Mohon isi alasan pembatalan mutasi eksternal.', 'error');
                    return;
                }

                this.isCancelling = true;
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                const id = this.itemToBatal.mutasi_id || this.itemToBatal.id;
                const targetUrl = "{{ url('/mutasi-eksternal') }}/" + id + "/batalkan";

                try {
                    const res = await fetch(targetUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            alasan_batal: reason
                        })
                    });

                    const data = await res.json();
                    this.isCancelling = false;

                    if (res.ok && data.success) {
                        const targetAstapId = this.itemToBatal.id;
                        const targetMutasiId = this.itemToBatal.mutasi_id;

                        // Update mutasiEksternals list reactively
                        this.mutasiEksternals = this.mutasiEksternals.map(m => {
                            if (Number(m.id) === Number(targetAstapId) || (targetMutasiId && Number(m.mutasi_id) === Number(targetMutasiId))) {
                                return {
                                    ...m,
                                    status: 'Dibatalkan',
                                    alasan_batal: reason,
                                    dibatalkan_by: data.dibatalkan_by,
                                    dibatalkan_at: data.dibatalkan_at
                                };
                            }
                            return m;
                        });

                        // Update open detail modal reactively if matching
                        const curDetail = this.selectedAstapDetail || this.selectedMutasi;
                        if (curDetail && (Number(curDetail.id) === Number(targetAstapId) || (targetMutasiId && Number(curDetail.mutasi_id) === Number(targetMutasiId)))) {
                            curDetail.status = 'Dibatalkan';
                            curDetail.alasan_batal = reason;
                            curDetail.dibatalkan_by = data.dibatalkan_by;
                            curDetail.dibatalkan_at = data.dibatalkan_at;
                        }

                        this.showBatalModal = false;
                        this.itemToBatal = null;
                        this.showToast(data.message || 'Transaksi Mutasi Eksternal berhasil dibatalkan.', 'success');
                    } else {
                        this.showToast(data.message || 'Gagal membatalkan transaksi mutasi eksternal.', 'error');
                    }
                } catch (err) {
                    this.isCancelling = false;
                    console.error('Batal error:', err);
                    this.showToast('Terjadi kesalahan jaringan saat membatalkan transaksi.', 'error');
                }
            },

            openReaktivasiModal(item) {
                if (!item) return;
                this.itemToReaktivasi = item;
                this.reaktivasiAlasan = '';
                this.isReactivating = false;
                this.showReaktivasiModal = true;
            },

            async executeReaktivasi() {
                if (!this.itemToReaktivasi || this.isReactivating) return;
                const reason = (this.reaktivasiAlasan || '').trim();
                if (!reason) {
                    this.showToast('Alasan pengaktifan kembali (reaktivasi) wajib diisi.', 'error');
                    return;
                }

                this.isReactivating = true;
                const id = this.itemToReaktivasi.mutasi_id || this.itemToReaktivasi.id;
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

                try {
                    const res = await fetch(`{{ url('/mutasi-eksternal') }}/${id}/sahkan`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            alasan_reaktivasi: reason
                        })
                    });

                    const data = await res.json();
                    this.isReactivating = false;

                    if (res.ok && data.success) {
                        const targetAstapId = this.itemToReaktivasi.id;
                        const targetMutasiId = this.itemToReaktivasi.mutasi_id;

                        this.mutasiEksternals = this.mutasiEksternals.map(m => {
                            if (Number(m.id) === Number(targetAstapId) || (targetMutasiId && Number(m.mutasi_id) === Number(targetMutasiId))) {
                                return {
                                    ...m,
                                    status: 'Disahkan (Selesai)',
                                    alasan_batal: null,
                                    dibatalkan_by: null,
                                    dibatalkan_at: null,
                                    alasan_reaktivasi: reason,
                                    diaktifkan_by: data.diaktifkan_by,
                                    diaktifkan_at: data.diaktifkan_at
                                };
                            }
                            return m;
                        });

                        const curDetail = this.selectedAstapDetail || this.selectedMutasi;
                        if (curDetail && (Number(curDetail.id) === Number(targetAstapId) || (targetMutasiId && Number(curDetail.mutasi_id) === Number(targetMutasiId)))) {
                            curDetail.status = 'Disahkan (Selesai)';
                            curDetail.alasan_batal = null;
                            curDetail.dibatalkan_by = null;
                            curDetail.dibatalkan_at = null;
                            curDetail.alasan_reaktivasi = reason;
                            curDetail.diaktifkan_by = data.diaktifkan_by;
                            curDetail.diaktifkan_at = data.diaktifkan_at;
                        }

                        this.showReaktivasiModal = false;
                        this.itemToReaktivasi = null;
                        this.showToast(data.message || 'Transaksi Mutasi Eksternal berhasil diaktifkan kembali.', 'success');
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000);
                    } else {
                        this.showToast(data.message || 'Gagal mengaktifkan kembali mutasi.', 'error');
                    }
                } catch (err) {
                    this.isReactivating = false;
                    console.error('Reaktivasi error:', err);
                    this.showToast('Terjadi kesalahan jaringan saat mengaktifkan kembali mutasi.', 'error');
                }
            },

            // Alias fallback
            reaktivasiMutasi(item) {
                this.openReaktivasiModal(item);
            },

            // =====================================================================
            // EDIT MUTASI KELUAR OPD & SELEKSI REGISTER NIBAR
            // =====================================================================
            openEditKeluarModal(item) {
                if (!item) return;
                this.editingKeluarItem = item;

                const targetDate = item.mutasi_tanggal || (item.tgl_raw ? item.tgl_raw.substring(0, 10) : new Date().toISOString().substring(0, 10));

                this.editKeluarForm = {
                    id: item.mutasi_id || item.id,
                    nomor_bamb: item.bast_nomor || item.kode || '',
                    tanggal_mutasi: targetDate,
                    opd_tujuan: item.opd_tujuan || '',
                    pj_tujuan_nama: item.pejabat_opd_tujuan || item.pj_tujuan_nama || '',
                    pj_tujuan_nip: item.nip_pejabat_opd_tujuan || item.pj_tujuan_nip || '',
                    pj_tujuan_jabatan: item.jabatan_opd_tujuan || item.pj_tujuan_jabatan || '',
                    pj_asal_nama: item.pj_asal_nama || 'BUDI HARTONO, S.Sos',
                    pj_asal_nip: item.pj_asal_nip || '19760229 200801 1 010',
                    pj_asal_jabatan: item.pj_asal_jabatan || 'Pengurus Barang Pengguna RSUD Dr. H. Koesnandi',
                    nomor_sk_dasar: item.nomor_sk_dasar || item.bast_nomor || item.kode || '',
                    alasan_mutasi: item.alasan_mutasi || item.mutasi_keterangan || '',
                    selected_register_ids: Array.isArray(item.mutasi_register_ids) ? [...item.mutasi_register_ids] : []
                };

                this.editKeluarAllRegisters = Array.isArray(item.all_astap_registers) 
                    ? JSON.parse(JSON.stringify(item.all_astap_registers)) 
                    : [];

                // Defensive: jika mutasi_register_ids kosong tapi ada all_astap_registers
                if (this.editKeluarForm.selected_register_ids.length === 0 && this.editKeluarAllRegisters.length > 0) {
                    this.editKeluarForm.selected_register_ids = this.editKeluarAllRegisters
                        .filter(r => r.is_selected)
                        .map(r => r.id);
                }

                this.editKeluarSearchNibar = '';
                this.isSavingKeluar = false;
                this.showEditKeluarModal = true;
            },

            toggleEditKeluarRegister(regId) {
                const id = Number(regId);
                const idx = this.editKeluarForm.selected_register_ids.findIndex(item => Number(item) === id);
                if (idx > -1) {
                    this.editKeluarForm.selected_register_ids.splice(idx, 1);
                } else {
                    this.editKeluarForm.selected_register_ids.push(id);
                }
            },

            selectAllAvailableKeluar() {
                const availableIds = this.editKeluarAllRegisters
                    .filter(r => r.is_available)
                    .map(r => r.id);
                this.editKeluarForm.selected_register_ids = [...availableIds];
            },

            deselectAllKeluar() {
                this.editKeluarForm.selected_register_ids = [];
            },

            get filteredEditKeluarRegisters() {
                const q = (this.editKeluarSearchNibar || '').toLowerCase().trim();
                if (!q) return this.editKeluarAllRegisters;
                return this.editKeluarAllRegisters.filter(r => 
                    (r.nibar || '').toLowerCase().includes(q) ||
                    (r.nomor_register || '').toLowerCase().includes(q) ||
                    (r.ruang_pemegang || '').toLowerCase().includes(q) ||
                    (r.kondisi || '').toLowerCase().includes(q)
                );
            },

            async saveEditKeluar() {
                if (this.isSavingKeluar) return;

                if (!this.editKeluarForm.nomor_bamb || !this.editKeluarForm.nomor_bamb.trim()) {
                    this.showToast('Nomor BAST wajib diisi.', 'error');
                    return;
                }
                if (!this.editKeluarForm.tanggal_mutasi) {
                    this.showToast('Tanggal penyerahan mutasi wajib diisi.', 'error');
                    return;
                }
                if (!this.editKeluarForm.opd_tujuan || !this.editKeluarForm.opd_tujuan.trim()) {
                    this.showToast('Nama SKPD / OPD penerima wajib diisi.', 'error');
                    return;
                }
                if (this.editKeluarAllRegisters.length > 0 && this.editKeluarForm.selected_register_ids.length === 0) {
                    this.showToast('Pilih minimal 1 unit NIBAR yang diserahterimakan.', 'error');
                    return;
                }

                this.isSavingKeluar = true;
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                const id = this.editKeluarForm.id;
                const targetUrl = "{{ url('/mutasi-eksternal') }}/" + id + "/update-keluar";

                try {
                    const res = await fetch(targetUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify(this.editKeluarForm)
                    });

                    const data = await res.json();
                    this.isSavingKeluar = false;

                    if (res.ok && data.success) {
                        this.showEditKeluarModal = false;
                        this.showToast(data.message || 'Perubahan Mutasi Keluar berhasil disimpan.', 'success');
                        setTimeout(() => {
                            window.location.reload();
                        }, 900);
                    } else {
                        this.showToast(data.message || 'Gagal menyimpan perubahan mutasi keluar.', 'error');
                    }
                } catch (err) {
                    this.isSavingKeluar = false;
                    console.error('Save mutasi keluar error:', err);
                    this.showToast('Terjadi kesalahan jaringan saat menyimpan perubahan mutasi keluar.', 'error');
                }
            },

            // =====================================================================
            // AKSI REGISTER NIBAR: EDIT KONDISI, RIWAYAT MUTASI, DAN HAPUS REGISTER
            // =====================================================================
            openEditKondisiModal(reg) {
                if (!reg) return;
                this.editingRegisterItem = reg;
                this.newKondisiValue = reg.kondisi || 'Baik';
                this.showEditKondisiModal = true;
            },

            async saveKondisiChange() {
                if (!this.editingRegisterItem || this.isSavingKondisi) return;
                const reg = this.editingRegisterItem;
                this.isSavingKondisi = true;
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

                try {
                    const res = await fetch('/astap-register/' + reg.id, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            ruang_pemegang: reg.ruang_pemegang || '',
                            kondisi: this.newKondisiValue
                        })
                    });

                    const data = await res.json();
                    this.isSavingKondisi = false;

                    if (res.ok && data.success) {
                        reg.kondisi = this.newKondisiValue;
                        const curDetail = this.selectedAstapDetail || this.selectedMutasi;
                        if (curDetail && curDetail.registers) {
                            curDetail.registers = curDetail.registers.map(r => 
                                r.id === reg.id ? { ...r, kondisi: this.newKondisiValue } : { ...r }
                            );
                        }
                        this.showEditKondisiModal = false;
                        this.showToast(data.message || 'Kondisi barang berhasil diperbarui.', 'success');
                    } else {
                        this.showToast(data.message || 'Gagal memperbarui kondisi barang.', 'error');
                    }
                } catch (err) {
                    this.isSavingKondisi = false;
                    console.error('Save kondisi error:', err);
                    this.showToast('Terjadi kesalahan jaringan saat menyimpan kondisi barang.', 'error');
                }
            },

            async openRiwayatModal(reg) {
                if (!reg) return;
                this.riwayatActiveTab = 'semua';
                this.selectedRiwayatRegister = reg;
                this.selectedRiwayatMutasis = Array.isArray(reg.mutasis) ? reg.mutasis : [];
                this.selectedRiwayatMutasisInternal = Array.isArray(reg.mutasis) ? reg.mutasis : [];
                this.selectedRiwayatMutasisEksternal = [];
                this.selectedRiwayatReklas = [];
                this.selectedRiwayatTimeline = [];
                this.selectedRiwayatCounts = { internal: this.selectedRiwayatMutasisInternal.length, eksternal: 0, reklas: 0, total: this.selectedRiwayatMutasisInternal.length };
                this.showRiwayatModal = true;

                try {
                    this.isLoadingRiwayat = true;
                    const res = await fetch(`/astap/register-mutasi/${reg.id}`);
                    if (res.ok) {
                        const data = await res.json();
                        if (data.success) {
                            this.selectedRiwayatMutasis = data.mutasis || [];
                            this.selectedRiwayatMutasisInternal = data.mutasis_internal || data.mutasis || [];
                            this.selectedRiwayatMutasisEksternal = data.mutasis_eksternal || [];
                            this.selectedRiwayatReklas = data.reklasifikasis || [];
                            this.selectedRiwayatTimeline = data.timeline || [];
                            this.selectedRiwayatCounts = data.counts || {
                                internal: this.selectedRiwayatMutasisInternal.length,
                                eksternal: this.selectedRiwayatMutasisEksternal.length,
                                reklas: this.selectedRiwayatReklas.length,
                                total: (data.timeline || []).length
                            };
                            reg.mutasis = this.selectedRiwayatMutasisInternal;
                            if (data.kondisi) reg.kondisi = data.kondisi;
                            if (data.ruang) reg.ruang_pemegang = data.ruang;
                        }
                    }
                } catch (err) {
                    console.error('Gagal memuat riwayat mutasi:', err);
                } finally {
                    this.isLoadingRiwayat = false;
                }
            },

            async deleteRegister(reg) {
                if (!reg) return;
                const nibarStr = reg.nibar || reg.no_register || 'Unit NIBAR';
                const confirmMsg = `Apakah Anda yakin ingin memindahkan unit register NIBAR "${nibarStr}" ke Pusat Data Terhapus (Recycle Bin)?`;
                if (!confirm(confirmMsg)) return;

                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                try {
                    const res = await fetch('/astap-register/' + reg.id, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        const curDetail = this.selectedAstapDetail || this.selectedMutasi;
                        if (curDetail && curDetail.registers) {
                            curDetail.registers = curDetail.registers.filter(r => r.id !== reg.id);
                            curDetail.jumlah_volume = curDetail.registers.length;
                            curDetail.volume_satuan = curDetail.registers.length + ' Aset';
                        }
                        this.mutasiEksternals = this.mutasiEksternals.map(m => {
                            if (curDetail && (Number(m.id) === Number(curDetail.id) || Number(m.mutasi_id) === Number(curDetail.mutasi_id))) {
                                const updatedRegs = (m.registers || []).filter(r => r.id !== reg.id);
                                return {
                                    ...m,
                                    jumlah_volume: updatedRegs.length,
                                    volume_satuan: updatedRegs.length + ' Aset',
                                    registers: updatedRegs
                                };
                            }
                            return m;
                        });
                        this.showToast(data.message || 'Unit register NIBAR berhasil dipindahkan ke Recycle Bin.', 'success');
                    } else {
                        this.showToast(data.message || 'Gagal menghapus unit register NIBAR.', 'error');
                    }
                } catch (err) {
                    console.error('Delete register error:', err);
                    this.showToast('Terjadi kesalahan jaringan saat menghapus unit register.', 'error');
                }
            }
        };
    }
</script>

