<script>
    function amortisasiAtbApp() {
        const rekapList = {{ Js::from($rekapPerJenis ?? []) }};
        const subRincianList = {{ Js::from($subRincianList ?? []) }};
        const initialRates = {};
        const initialSnapshot = {};
        rekapList.forEach(item => {
            const val = Number(item.persen_tahunan ?? 5);
            initialRates[item.kode_akumulasi] = val;
            initialSnapshot[item.kode_akumulasi] = val;
        });

        let savedStandar = { kib_b: 20, kib_c: 2, kib_d: 5, kib_e: 20, atb: 5, kemitraan: 5, aset_lain: 0 };
        try {
            const rawStandar = localStorage.getItem('simat_penyusutan_standar_rates');
            if (rawStandar) {
                savedStandar = { ...savedStandar, ...JSON.parse(rawStandar) };
            }
        } catch (e) {}

        return {
            rows: {{ Js::from($rows ?? []) }},
            totals: {{ Js::from($totals ?? []) }},
            rekapPerJenis: rekapList,
            subRincianList: subRincianList,
            rateInputs: initialRates,
            initialRateSnapshot: initialSnapshot,
            searchQuery: '',
            groupFilter: 'all',
            statusFilter: 'all',
            jenisFilter: 'all',
            showJadwalModal: false,
            showTarifModal: false,
            showStandarModal: false,
            isSavingStandar: false,
            standarRates: savedStandar,
            tarifTab: 'tetap',
            tarifKibFilter: 'all',
            tarifLainnyaFilter: 'all',
            tarifSearch: '',
            expandedSubRincian: {},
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

            toggleSubRincian(kode) {
                const isOpen = !!this.expandedSubRincian[kode];
                this.expandedSubRincian = isOpen ? {} : { [kode]: true };
            },

            getSubRincianRate(grp) {
                if (!grp || !grp.children || grp.children.length === 0) return '';
                const first = Number(this.rateInputs[grp.children[0].kode_akumulasi] ?? 0);
                const allSame = grp.children.every(c => Number(this.rateInputs[c.kode_akumulasi] ?? 0) === first);
                return allSame ? first : '';
            },

            setSubRincianRate(grp, val) {
                if (!grp || !grp.children || val === '' || val === null || isNaN(Number(val))) return;
                const cleanVal = Math.max(0, Math.min(100, Number(val)));
                grp.children.forEach(c => {
                    this.rateInputs[c.kode_akumulasi] = cleanVal;
                });
            },

            async applyGroupRate(grp) {
                if (this.isSavingRates || !grp || !grp.children || grp.children.length === 0) return;
                const rateVal = this.getSubRincianRate(grp);
                if (rateVal === '' || isNaN(Number(rateVal))) {
                    this.rateSaveOk = false;
                    this.rateSaveMsg = `Isi persentase tarif pada baris ${grp.kode} terlebih dahulu sebelum menerapkan ke semua akun.`;
                    return;
                }
                const cleanVal = Math.max(0, Math.min(100, Number(rateVal)));
                this.isSavingRates = true;
                this.rateSaveMsg = '';
                const payload = grp.children.map(c => {
                    this.rateInputs[c.kode_akumulasi] = cleanVal;
                    return { kode_akumulasi: c.kode_akumulasi, persen_tahunan: cleanVal };
                });
                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const res = await fetch('{{ route('penyusutan_aset.update_rates') }}', {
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
                        throw new Error(data.message || 'Gagal menerapkan tarif ke sub-rincian.');
                    }
                    payload.forEach(p => { this.initialRateSnapshot[p.kode_akumulasi] = p.persen_tahunan; });
                    this.rateSaveOk = true;
                    this.rateSaveMsg = `Tarif ${cleanVal}% berhasil diterapkan ke ${payload.length} akun di bawah ${grp.kode}.`;
                } catch (err) {
                    this.rateSaveOk = false;
                    this.rateSaveMsg = err.message || 'Terjadi kesalahan saat menerapkan tarif.';
                } finally {
                    this.isSavingRates = false;
                }
            },

            isSubRincianExpanded(kode) {
                if ((this.tarifSearch || '').trim() !== '') return true;
                return !!this.expandedSubRincian[kode];
            },

            expandAllSubRincian() {
                const next = { ...this.expandedSubRincian };
                this.groupedTetapModal.forEach(g => { next[g.kode] = true; });
                this.expandedSubRincian = next;
            },

            collapseAllSubRincian() {
                this.expandedSubRincian = {};
            },

            get filteredRekapModal() {
                const q = (this.tarifSearch || '').trim().toLowerCase();
                return (this.rekapPerJenis || []).filter(rk => {
                    if (this.tarifTab === 'lainnya') {
                        if (rk.group_kind !== 'kemitraan' && rk.group_kind !== 'aset_lain') return false;
                        if (this.tarifLainnyaFilter !== 'all' && rk.group_kind !== this.tarifLainnyaFilter) return false;
                    } else if (rk.group_kind !== this.tarifTab) {
                        return false;
                    }
                    if (this.tarifTab === 'tetap' && this.tarifKibFilter !== 'all' && rk.kib_group !== this.tarifKibFilter) {
                        return false;
                    }
                    if (!q) return true;
                    return String(rk.kode_akumulasi || '').toLowerCase().includes(q)
                        || String(rk.kode_aset_prefix || '').toLowerCase().includes(q)
                        || String(rk.sub_rincian_kode || '').toLowerCase().includes(q)
                        || String(rk.sub_rincian_nama || '').toLowerCase().includes(q)
                        || String(rk.nama_jenis || '').toLowerCase().includes(q);
                });
            },

            get groupedTetapModal() {
                const map = {};
                const order = [];
                this.filteredRekapModal.forEach(rk => {
                    const key = rk.sub_rincian_kode || '1.3.7.04';
                    if (!map[key]) {
                        map[key] = {
                            kode: key,
                            nama: rk.sub_rincian_nama || 'AKUMULASI PENYUSUTAN ASET TETAP LAINNYA',
                            kib_group: rk.kib_group,
                            total_items: 0,
                            total_akum: 0,
                            total_nilai_buku: 0,
                            children: []
                        };
                        order.push(key);
                    }
                    map[key].children.push(rk);
                    map[key].total_items += Number(rk.jumlah_item || 0);
                    map[key].total_akum += Number(rk.akum_akhir || 0);
                    map[key].total_nilai_buku += Number(rk.nilai_buku || 0);
                });
                return order.map(k => map[k]);
            },

            setAllRates(val) {
                this.filteredRekapModal.forEach(rk => {
                    this.rateInputs[rk.kode_akumulasi] = Number(val);
                });
            },

            openStandarModal() {
                this.showStandarModal = true;
            },

            async saveStandarRates() {
                if (this.isSavingStandar) return;
                this.isSavingStandar = true;
                this.rateSaveMsg = '';
                const s = this.standarRates;
                const payload = Object.keys(this.rateInputs).map(k => {
                    let val = Number(s.atb ?? 5);
                    if (k.startsWith('1.3.7.01')) val = Number(s.kib_b ?? 20);
                    else if (k.startsWith('1.3.7.02')) val = Number(s.kib_c ?? 2);
                    else if (k.startsWith('1.3.7.03')) val = Number(s.kib_d ?? 5);
                    else if (k.startsWith('1.3.7.04')) val = Number(s.kib_e ?? 20);
                    else if (k.startsWith('1.5.6.01.01.01')) val = Number(s.kemitraan ?? 5);
                    else if (k.startsWith('1.5.6.01.01.02')) val = Number(s.aset_lain ?? 0);
                    const cleanVal = Math.max(0, Math.min(100, val));
                    this.rateInputs[k] = cleanVal;
                    return { kode_akumulasi: k, persen_tahunan: cleanVal };
                });
                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const res = await fetch('{{ route('penyusutan_aset.update_rates') }}', {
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
                        throw new Error(data.message || 'Gagal menyimpan tarif standar.');
                    }
                    payload.forEach(p => { this.initialRateSnapshot[p.kode_akumulasi] = p.persen_tahunan; });
                    try {
                        localStorage.setItem('simat_penyusutan_standar_rates', JSON.stringify(this.standarRates));
                    } catch (e) {}
                    this.showStandarModal = false;
                    this.rateSaveOk = true;
                    this.rateSaveMsg = 'Tarif standar baru berhasil direset, diterapkan, dan disimpan ke seluruh kelompok akun.';
                } catch (err) {
                    this.showStandarModal = false;
                    this.rateSaveOk = false;
                    this.rateSaveMsg = err.message || 'Terjadi kesalahan saat menyimpan tarif standar.';
                } finally {
                    this.isSavingStandar = false;
                }
            },

            setDefaultStandardRates() {
                Object.keys(this.rateInputs).forEach(k => {
                    if (k.startsWith('1.3.7.01') || k.startsWith('1.3.7.04')) {
                        this.rateInputs[k] = 20;
                    } else if (k.startsWith('1.3.7.02')) {
                        this.rateInputs[k] = 2;
                    } else if (k.startsWith('1.3.7.03')) {
                        this.rateInputs[k] = 5;
                    } else if (k.startsWith('1.5.6.01.01.02')) {
                        this.rateInputs[k] = 0;
                    } else {
                        this.rateInputs[k] = 5;
                    }
                });
            },

            async saveRates() {
                if (this.isSavingRates) return;
                this.isSavingRates = true;
                this.rateSaveMsg = '';

                const dirtyPayload = Object.keys(this.rateInputs)
                    .filter(k => Number(this.rateInputs[k] || 0) !== Number(this.initialRateSnapshot[k] ?? -1))
                    .map(k => ({
                        kode_akumulasi: k,
                        persen_tahunan: Math.max(0, Math.min(100, Number(this.rateInputs[k] || 0)))
                    }));

                const payload = dirtyPayload.length > 0
                    ? dirtyPayload
                    : this.filteredRekapModal.slice(0, 50).map(rk => ({
                        kode_akumulasi: rk.kode_akumulasi,
                        persen_tahunan: Math.max(0, Math.min(100, Number(this.rateInputs[rk.kode_akumulasi] || 0)))
                    }));

                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const res = await fetch('{{ route('penyusutan_aset.update_rates') }}', {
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
