<script>
    function amortisasiAtbApp() {
        return {
            rows: {{ Js::from($rows ?? []) }},
            totals: {{ Js::from($totals ?? []) }},
            searchQuery: '',
            statusFilter: 'all',
            showJadwalModal: false,
            selectedRow: null,

            get filteredRows() {
                const q = (this.searchQuery || '').trim().toLowerCase();
                return (this.rows || []).filter(r => {
                    if (this.statusFilter !== 'all' && r.status_key !== this.statusFilter) {
                        return false;
                    }
                    if (!q) return true;
                    return String(r.nama_barang || '').toLowerCase().includes(q)
                        || String(r.kode_108 || '').toLowerCase().includes(q)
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

            formatRp(val) {
                const num = Number(val || 0);
                return 'Rp ' + Math.round(num).toLocaleString('id-ID');
            },

            openJadwalModal(row) {
                this.selectedRow = row;
                this.showJadwalModal = true;
            }
        };
    }
</script>
