<script>
    function amortisasiAtbApp() {
        const rekapList = {{ Js::from($rekapPerJenis ?? []) }};
        const initialRates = {};
        rekapList.forEach(item => {
            initialRates[item.kode_akumulasi] = Number(item.persen_tahunan ?? 5);
        });

        return {
            rows: {{ Js::from($rows ?? []) }},
            totals: {{ Js::from($totals ?? []) }},
            rekapPerJenis: rekapList,
            rateInputs: initialRates,
            searchQuery: '',
            groupFilter: 'all',
            statusFilter: 'all',
            jenisFilter: 'all',
            showJadwalModal: false,
            showTarifModal: false,
            selectedRow: null,
            isSavingRates: false,
            rateSaveMsg: '',
            rateSaveOk: true,

            get filteredRows() {
                const q = (this.searchQuery || '').trim().toLowerCase();
                return (this.rows || []).filter(r => {
                    if (this.groupFilter !== 'all' && r.group_kind !== this.groupFilter) {
                        return false;
                    }
                    if (this.statusFilter !== 'all' && r.status_key !== this.statusFilter) {
                        return false;
                    }
                    if (this.jenisFilter !== 'all' && r.kode_akumulasi !== this.jenisFilter) {
                        return false;
                    }
                    if (!q) return true;
                    return String(r.nama_barang || '').toLowerCase().includes(q)
                        || String(r.kode_108 || '').toLowerCase().includes(q)
                        || String(r.kode_akumulasi || '').toLowerCase().includes(q)
                        || String(r.detail_kode_akum || '').toLowerCase().includes(q)
                        || String(r.kib_label || '').toLowerCase().includes(q)
                        || String(r.nama_jenis_akum || '').toLowerCase().includes(q)
                        || String(r.tahun_perolehan || '').toLowerCase().includes(q)
                        || String(r.sumber_dana || '').toLowerCase().includes(q);
                });
            },

            get filteredTotals() {
                return this.filteredRows.reduce((acc, r) => {
                    acc.nilai_akhir += Number(r.nilai_akhir || 0);
                    acc.akum_awal += Number(r.akum_awal || 0);
                    acc.beban_tahun_ini += Number(r.beban_tahun_ini || 0);
                    acc.akum_akhir += Number(r.akum_akhir || 0);
                    acc.nilai_buku += Number(r.nilai_buku || 0);
                    return acc;
                }, {
                    nilai_akhir: 0,
                    akum_awal: 0,
                    beban_tahun_ini: 0,
                    akum_akhir: 0,
                    nilai_buku: 0
                });
            },

            toggleJenisFilter(kodeAkum) {
                this.jenisFilter = (this.jenisFilter === kodeAkum) ? 'all' : kodeAkum;
            },

            setAllRates(val) {
                Object.keys(this.rateInputs).forEach(k => {
                    this.rateInputs[k] = Number(val);
                });
            },

            setDefaultStandardRates() {
                const defaults = {
                    '1.3.7.01': 20,
                    '1.3.7.02': 2,
                    '1.3.7.03': 5,
                    '1.3.7.04': 20,
                };
                Object.keys(this.rateInputs).forEach(k => {
                    this.rateInputs[k] = defaults[k] ?? 5;
                });
            },

            async saveRates() {
                if (this.isSavingRates) return;
                this.isSavingRates = true;
                this.rateSaveMsg = '';

                const payload = Object.keys(this.rateInputs).map(k => ({
                    kode_akumulasi: k,
                    persen_tahunan: Math.max(0, Math.min(100, Number(this.rateInputs[k] || 0)))
                }));

                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const res = await fetch('{{ route('amortisasi_atb.update_rates') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ rates: payload })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        throw new Error(data.message || 'Gagal menyimpan tarif amortisasi.');
                    }
                    this.rateSaveOk = true;
                    this.rateSaveMsg = data.message || 'Tarif berhasil disimpan. Memuat ulang perhitungan...';
                    setTimeout(() => window.location.reload(), 450);
                } catch (err) {
                    this.rateSaveOk = false;
                    this.rateSaveMsg = err.message || 'Terjadi kesalahan saat menyimpan tarif.';
                } finally {
                    this.isSavingRates = false;
                }
            },

            formatRp(val) {
                const num = Number(val || 0);
                return 'Rp ' + Math.round(num).toLocaleString('id-ID');
            },

            openTarifModal() {
                this.rateSaveMsg = '';
                (this.rekapPerJenis || []).forEach(item => {
                    this.rateInputs[item.kode_akumulasi] = Number(item.persen_tahunan ?? 5);
                });
                this.showTarifModal = true;
            },

            closeTarifModal() {
                this.showTarifModal = false;
                this.rateSaveMsg = '';
                (this.rekapPerJenis || []).forEach(item => {
                    this.rateInputs[item.kode_akumulasi] = Number(item.persen_tahunan ?? 5);
                });
            },

            openJadwalModal(row) {
                this.selectedRow = row;
                this.showJadwalModal = true;
            }
        };
    }
</script>
