<!-- ========================================================================= -->
<!-- ALPINE.JS STATE & SCRIPT LOGIC (KEMITRAAN PIHAK KETIGA 1.5.2)             -->
<!-- ========================================================================= -->
<script>
    window.dbMasterJenisAstap108 = @json(!empty($dbMaster108) ? $dbMaster108 : []);
    window.dbUnits = @json(!empty($dbUnits) ? $dbUnits : []);
    window.dbPejabats = @json(!empty($dbPejabats) ? $dbPejabats : []);
    window.dbPenyedias = @json(!empty($dbPenyedias) ? $dbPenyedias : []);
    window.dbMitraKemitraans = @json(!empty($dbMitraKemitraans) ? $dbMitraKemitraans : []);
    window.dbPpkKemitraans = @json(!empty($dbPpkKemitraans) ? $dbPpkKemitraans : []);

    function formKemitraan() {
        return {
            currentStep: 1,
            totalSteps: 3,
            isSubmitting: false,
            isDataVerified: false,

            // Tipe Kemitraan: 'dimanfaatkan' (BMD RSUD disewakan/dimanfaatkan) vs 'ditambahkan' (Aset Baru Rekanan)
            tipeKemitraan: (function() {
                const urlParam = new URLSearchParams(window.location.search).get('tipe');
                if (urlParam === 'ditambahkan' || urlParam === 'dimanfaatkan') {
                    return urlParam;
                }
                if (window.initialTipeKemitraan && ['dimanfaatkan', 'ditambahkan'].includes(window.initialTipeKemitraan)) {
                    return window.initialTipeKemitraan;
                }
                if (window.editAstapData) {
                    const k = window.editAstapData.kemitraan || {};
                    const spec = (typeof window.editAstapData.spesifikasi_json === 'object' && window.editAstapData.spesifikasi_json !== null) 
                        ? window.editAstapData.spesifikasi_json 
                        : (typeof window.editAstapData.spesifikasi_json === 'string' ? (JSON.parse(window.editAstapData.spesifikasi_json) || {}) : {});
                    if (k.tipe_kemitraan && ['dimanfaatkan', 'ditambahkan'].includes(k.tipe_kemitraan)) return k.tipe_kemitraan;
                    if (spec.tipe_kemitraan && ['dimanfaatkan', 'ditambahkan'].includes(spec.tipe_kemitraan)) return spec.tipe_kemitraan;
                    if (window.editAstapData.is_reklas) return 'dimanfaatkan';
                    return 'ditambahkan';
                }
                return 'dimanfaatkan';
            })(),

            // Flag status kepemilikan aset sudah menjadi Milik RSUD (Konsesi Selesai / Hasil Reklasifikasi Balik)
            isMilikRsud: (typeof window.isMilikRsud === 'boolean') ? window.isMilikRsud : Boolean(
                window.editAstapData && (
                    (window.editAstapData.kemitraan && ['Selesai / Reklasifikasi', 'Selesai'].includes(window.editAstapData.kemitraan.status_konsesi)) ||
                    (window.editAstapData.is_kemitraan_reklas === true)
                )
            ),

            // Mode Produksi: Lock KIB aktif secara ketat sesuai data aset BMD yang dimanfaatkan (kecuali aset sudah Milik RSUD)
            isKibLockActive: true,
            forcedObjekType: null,

            setTipeKemitraan(t) {
                if (this.tipeKemitraan === t) return;
                this.tipeKemitraan = t;
                if (t === 'ditambahkan') {
                    this.clearObjekAset();
                    if (this.formData.skema_kemitraan === 'Sewa') {
                        this.formData.skema_kemitraan = 'KSO';
                    }
                    this.showToast('Mode Penambahan Aset Mitra', 'Beralih ke template pencatatan aset baru yang didatangkan/ditambahkan oleh pihak ketiga (Mitra Rekanan Kerja Sama).', 'success');
                } else {
                    if (this.formData.skema_kemitraan === 'KSO') {
                        this.formData.skema_kemitraan = 'Sewa';
                    }
                    this.showToast('Mode Pemanfaatan BMD', 'Beralih ke template pemanfaatan aset milik RSUD yang disewakan / dikerjasamakan.', 'info');
                }
                this.syncCascadingToActiveSkema();
            },

            // Error state per langkah — ditampilkan sebagai banner inline di tiap step
            stepErrors: { 1: '', 2: '', 3: '' },

            // Autocomplete Riwayat Mitra Kemitraan (object: {nama, pimpinan, alamat})
            // 100% MURNI hanya dari data yang pernah disimpan di database
            masterMitraList: (window.dbMitraKemitraans && Array.isArray(window.dbMitraKemitraans)) 
                ? [...window.dbMitraKemitraans] 
                : [],
            isMitraDropdownOpen: false,
            isPejabatDropdownOpen: false,
            isAlamatDropdownOpen: false,
            selectedFile: null,
            selectedFilePreview: null,
            isImageFile: false,

            async handleFileSelect(event) {
                const file = event.target.files && event.target.files[0];
                if (!file) return;

                let finalFile = file;
                if (typeof window.prepareUploadDocument === 'function') {
                    const prep = await window.prepareUploadDocument(file, {
                        inputEl: event.target,
                        maxBytesAfter: 10 * 1024 * 1024,
                        onToast: (msg, t) => {
                            if (t === 'error') this.setStepError(1, msg);
                            this.showToast(t === 'error' ? 'Gagal Memilih Berkas' : 'Optimasi Berkas', msg, t === 'error' ? 'danger' : t);
                        },
                    });
                    if (!prep.ok) return;
                    finalFile = prep.file;
                } else if (file.size > 10 * 1024 * 1024) {
                    this.setStepError(1, 'Ukuran berkas melebihi batas maksimal 10 MB.');
                    this.showToast('Gagal Memilih Berkas', 'Ukuran berkas tidak boleh melebihi 10 MB.', 'danger');
                    event.target.value = '';
                    return;
                }

                if (this.selectedFilePreview) {
                    URL.revokeObjectURL(this.selectedFilePreview);
                }

                this.selectedFile = finalFile;
                const ext = finalFile.name.split('.').pop().toLowerCase();
                this.isImageFile = ['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext);

                if (this.isImageFile) {
                    this.selectedFilePreview = URL.createObjectURL(finalFile);
                } else {
                    this.selectedFilePreview = null;
                }
            },

            removeSelectedFile() {
                if (this.selectedFilePreview) {
                    URL.revokeObjectURL(this.selectedFilePreview);
                }
                this.selectedFile = null;
                this.selectedFilePreview = null;
                this.isImageFile = false;
                const input = document.getElementById('inputDokumenBastForm');
                if (input) input.value = '';
            },

            triggerFormFileSelect() {
                const input = document.getElementById('inputDokumenBastForm');
                if (input) input.click();
            },

            // Backward-compatible aliases for form file selection
            handleFormFileSelect(event) {
                this.handleFileSelect(event);
            },
            clearFormFileSelect() {
                this.removeSelectedFile();
            },

            // Daftar PPK dari riwayat kemitraan (object: {nama, nip})
            masterPpkList: (function() {
                const list = (window.dbPpkKemitraans && Array.isArray(window.dbPpkKemitraans)) ? [...window.dbPpkKemitraans] : [];
                if (!list.some(item => (item.nama || '').toLowerCase().includes('budi hartono'))) {
                    list.unshift({ nama: 'BUDI HARTONO, S.Sos', nip: '19760229 200801 1 010' });
                }
                return list;
            })(),
            isPpkDropdownOpen: false,

            get pejabatsList() {
                return this.masterPpkList;
            },

            get filteredMitraList() {
                const q = (this.formData.mitra_nama || '').toLowerCase().trim();
                if (!q) return this.masterMitraList.slice(0, 15);
                return this.masterMitraList.filter(m => m && m.nama && m.nama.toLowerCase().includes(q));
            },

            // Mendapatkan objek mitra terpilih saat ini berdasarkan input nama
            get currentMitraData() {
                const q = (this.formData.mitra_nama || '').toLowerCase().trim();
                if (!q) return null;
                return this.masterMitraList.find(m => m && m.nama && m.nama.toLowerCase().trim() === q) || null;
            },

            // Daftar opsi riwayat pejabat/pimpinan (paling baru berada di indeks 0)
            get availablePejabatList() {
                if (this.currentMitraData && Array.isArray(this.currentMitraData.history_pimpinan) && this.currentMitraData.history_pimpinan.length > 0) {
                    return this.currentMitraData.history_pimpinan;
                }
                const all = [];
                this.masterMitraList.forEach(m => {
                    if (Array.isArray(m.history_pimpinan)) {
                        m.history_pimpinan.forEach(p => { if (p && !all.includes(p)) all.push(p); });
                    } else if (m.pimpinan && !all.includes(m.pimpinan)) {
                        all.push(m.pimpinan);
                    }
                });
                return all;
            },

            get filteredPejabatList() {
                const q = (this.formData.mitra_pimpinan || '').toLowerCase().trim();
                const list = this.availablePejabatList;
                if (!q) return list.slice(0, 10);
                return list.filter(p => p && p.toLowerCase().includes(q));
            },

            // Daftar opsi riwayat alamat domisili kantor (paling baru berada di indeks 0)
            get availableAlamatList() {
                if (this.currentMitraData && Array.isArray(this.currentMitraData.history_alamat) && this.currentMitraData.history_alamat.length > 0) {
                    return this.currentMitraData.history_alamat;
                }
                const all = [];
                this.masterMitraList.forEach(m => {
                    if (Array.isArray(m.history_alamat)) {
                        m.history_alamat.forEach(a => { if (a && !all.includes(a)) all.push(a); });
                    } else if (m.alamat && !all.includes(m.alamat)) {
                        all.push(m.alamat);
                    }
                });
                return all;
            },

            get filteredAlamatList() {
                const q = (this.formData.mitra_alamat || '').toLowerCase().trim();
                const list = this.availableAlamatList;
                if (!q) return list.slice(0, 10);
                return list.filter(a => a && a.toLowerCase().includes(q));
            },

            selectPejabat(pejabat) {
                this.formData.mitra_pimpinan = pejabat || '';
                this.isPejabatDropdownOpen = false;
            },

            selectAlamat(alamat) {
                this.formData.mitra_alamat = alamat || '';
                this.isAlamatDropdownOpen = false;
            },

            get filteredPpkList() {
                const q = (this.formData.ppk_nama || '').toLowerCase().trim();
                if (!q) return this.masterPpkList.slice(0, 15);
                return this.masterPpkList.filter(p => p && p.nama && p.nama.toLowerCase().includes(q));
            },

            // Handler input manual nama mitra: jika nama cocok dengan riwayat, auto-fill pimpinan & alamat
            onMitraInput(val) {
                const q = (val !== undefined ? val : (this.formData.mitra_nama || '')).trim().toLowerCase();
                if (!q) return;
                const match = this.masterMitraList.find(m => m && m.nama && m.nama.trim().toLowerCase() === q);
                if (match) {
                    const latestPimpinan = match.pimpinan || (Array.isArray(match.history_pimpinan) ? match.history_pimpinan[0] : '');
                    const latestAlamat   = match.alamat   || (Array.isArray(match.history_alamat)   ? match.history_alamat[0]   : '');
                    if (latestPimpinan) this.formData.mitra_pimpinan = latestPimpinan;
                    if (latestAlamat)   this.formData.mitra_alamat   = latestAlamat;
                }
            },

            // Pilih mitra dari dropdown atau tombol rekomendasi → autofill nama, pimpinan, alamat
            selectMitra(mitra) {
                let target = null;
                if (typeof mitra === 'string') {
                    this.formData.mitra_nama = mitra;
                    target = this.masterMitraList.find(m => m && m.nama && m.nama.trim().toLowerCase() === mitra.trim().toLowerCase());
                } else if (mitra && typeof mitra === 'object') {
                    this.formData.mitra_nama = mitra.nama || '';
                    target = mitra;
                }
                if (target) {
                    const latestPimpinan = target.pimpinan || (Array.isArray(target.history_pimpinan) ? target.history_pimpinan[0] : '');
                    const latestAlamat   = target.alamat   || (Array.isArray(target.history_alamat)   ? target.history_alamat[0]   : '');
                    if (latestPimpinan) this.formData.mitra_pimpinan = latestPimpinan;
                    if (latestAlamat)   this.formData.mitra_alamat   = latestAlamat;
                }
                this.isMitraDropdownOpen = false;
            },

            // Handler input manual nama PPK: jika nama cocok dengan riwayat/datalist, auto-fill NIP
            onPpkInput(val) {
                const q = (val !== undefined ? val : (this.formData.ppk_nama || '')).trim().toLowerCase();
                if (!q) return;
                const match = this.masterPpkList.find(p => p && p.nama && p.nama.trim().toLowerCase() === q);
                if (match && match.nip) {
                    this.formData.ppk_nip = match.nip;
                }
            },

            // Pilih PPK dari tombol rekomendasi / dropdown / history → autofill nama + NIP
            selectPpk(namaOrObj, nip = null) {
                if (typeof namaOrObj === 'object' && namaOrObj !== null) {
                    this.formData.ppk_nama = namaOrObj.nama || '';
                    this.formData.ppk_nip  = namaOrObj.nip  || '';
                } else {
                    const nama = namaOrObj || '';
                    this.formData.ppk_nama = nama;
                    if (nip) {
                        this.formData.ppk_nip = nip;
                    } else {
                        const match = this.masterPpkList.find(p => p && p.nama && p.nama.trim().toLowerCase() === nama.trim().toLowerCase());
                        if (match && match.nip) {
                            this.formData.ppk_nip = match.nip;
                        }
                    }
                }
                this.isPpkDropdownOpen = false;
            },

            selectPpkFromHistory(ppk) {
                this.selectPpk(ppk);
            },

            // =========================================================================
            // MANAJEMEN OBJEK ASET BMD RSUD (TANAH / GEDUNG / RUANGAN YANG DISEWAKAN)
            // =========================================================================
            dbObjekAsetList: (window.dbObjekAsetKemitraan && Array.isArray(window.dbObjekAsetKemitraan))
                ? [...window.dbObjekAsetKemitraan]
                : [],
            objekSearchQuery: '',
            isObjekDropdownOpen: false,
            objekKibFilter: 'ALL',

            get filteredObjekAsetList() {
                const q = (this.objekSearchQuery || '').toLowerCase().trim();
                let list = this.dbObjekAsetList;
                if (this.objekKibFilter === 'EXTRACOM') {
                    list = list.filter(item => item.kib === 'EXTRACOM' || !!item.is_extracomtable);
                } else if (this.objekKibFilter !== 'ALL') {
                    list = list.filter(item => item.kib === this.objekKibFilter && !item.is_extracomtable);
                }
                if (!q) return list.slice(0, 10);
                return list.filter(item => {
                    const nama = (item.nama_barang || '').toLowerCase();
                    const pks = (item.nomor_pks || '').toLowerCase();
                    const mitra = (item.mitra_nama || '').toLowerCase();
                    const kode = (item.kode_108 || '').toLowerCase();
                    const unit = (item.unit_nama || '').toLowerCase();
                    const alamat = (item.alamat_barang || '').toLowerCase();
                    const merk = (item.merk_type || '').toLowerCase();
                    return nama.includes(q) || pks.includes(q) || mitra.includes(q) || kode.includes(q) || unit.includes(q) || alamat.includes(q) || merk.includes(q);
                }).slice(0, 10);
            },

            get totalFilteredObjekCount() {
                const q = (this.objekSearchQuery || '').toLowerCase().trim();
                let list = this.dbObjekAsetList;
                if (this.objekKibFilter === 'EXTRACOM') {
                    list = list.filter(item => item.kib === 'EXTRACOM' || !!item.is_extracomtable);
                } else if (this.objekKibFilter !== 'ALL') {
                    list = list.filter(item => item.kib === this.objekKibFilter && !item.is_extracomtable);
                }
                if (!q) return list.length;
                return list.filter(item => {
                    const nama = (item.nama_barang || '').toLowerCase();
                    const pks = (item.nomor_pks || '').toLowerCase();
                    const mitra = (item.mitra_nama || '').toLowerCase();
                    const kode = (item.kode_108 || '').toLowerCase();
                    const unit = (item.unit_nama || '').toLowerCase();
                    const alamat = (item.alamat_barang || '').toLowerCase();
                    const merk = (item.merk_type || '').toLowerCase();
                    return nama.includes(q) || pks.includes(q) || mitra.includes(q) || kode.includes(q) || unit.includes(q) || alamat.includes(q) || merk.includes(q);
                }).length;
            },

            getObjekStatSlot1(obj) {
                if (!obj) return { label: '📍 Lokasi / Ruangan', value: '-' };
                const kib = obj.kib || '';
                let label = '📍 Lokasi / Ruangan';
                if (kib === 'KIB A') label = '📍 Lokasi / Alamat';
                else if (kib === 'KIB C') label = '📍 Lokasi / Kawasan';
                else if (kib === 'KIB D') label = '📍 Lokasi / Ruas';
                return {
                    label: label,
                    value: obj.unit_nama || obj.alamat_barang || 'RSUD Dr. H. Koesnandi'
                };
            },

            getObjekStatSlot2(obj) {
                if (!obj) return { label: '🏷️ Spesifikasi', value: '-' };
                const kib = obj.kib || '';
                const isExtracom = !!obj.is_extracomtable || kib === 'EXTRACOM';

                if (isExtracom || kib === 'KIB B') {
                    const val = obj.merk_type || obj.spesifikasi_raw?.merk || obj.spesifikasi_raw?.type || obj.spesifikasi_raw?.spesifikasi || '-';
                    return {
                        label: '🏷️ Merk / Type',
                        value: val
                    };
                }
                if (kib === 'KIB A') {
                    return {
                        label: '📐 Luas Tanah',
                        value: obj.luas ? (obj.luas + ' m²') : '-'
                    };
                }
                if (kib === 'KIB C') {
                    return {
                        label: '📐 Luas Lantai',
                        value: obj.luas ? (obj.luas + ' m²') : '-'
                    };
                }
                if (kib === 'KIB D') {
                    return {
                        label: '📐 Luas / Panjang',
                        value: obj.luas ? (obj.luas + ' m²') : (obj.panjang ? (obj.panjang + ' m') : '-')
                    };
                }
                if (kib === 'KIB E') {
                    return {
                        label: '📚 Judul / Pencipta',
                        value: obj.judul || obj.spesifikasi_raw?.judul || obj.spesifikasi_raw?.pencipta || '-'
                    };
                }
                // Fallback dinamis jika kategori belum spesifik
                if (obj.luas) {
                    return { label: '📐 Luas Objek', value: obj.luas + ' m²' };
                }
                if (obj.merk_type) {
                    return { label: '🏷️ Merk / Type', value: obj.merk_type };
                }
                return { label: '🏷️ Spesifikasi', value: obj.spesifikasi_raw?.spesifikasi || '-' };
            },

            getObjekStatSlot3(obj) {
                if (!obj) return { label: '📜 Dokumen / Legalitas', value: '-' };
                const kib = obj.kib || '';
                const isExtracom = !!obj.is_extracomtable || kib === 'EXTRACOM';

                if (isExtracom || kib === 'KIB B') {
                    const noPabrik = obj.no_pabrik || obj.spesifikasi_raw?.no_pabrik || obj.spesifikasi_raw?.mesin_no_pabrik || obj.spesifikasi_raw?.mesin_no_polisi;
                    const ukuran = obj.ukuran || obj.spesifikasi_raw?.ukuran || obj.spesifikasi_raw?.mesin_ukuran;
                    const val = ukuran || noPabrik || (obj.volume ? (obj.volume + ' ' + (obj.satuan || 'Unit')) : '-');
                    const lbl = ukuran ? '📏 Ukuran / Kapasitas' : (noPabrik ? '🔢 No. Pabrik / Seri' : '📏 Ukuran / No. Seri');
                    return {
                        label: lbl,
                        value: val
                    };
                }
                if (kib === 'KIB A') {
                    return {
                        label: '📜 Sertifikat / Dokumen',
                        value: obj.sertifikat || obj.spesifikasi_raw?.sertifikat_no || '-'
                    };
                }
                if (kib === 'KIB C') {
                    return {
                        label: '🏢 Konstruksi / Dokumen',
                        value: obj.konstruksi || obj.sertifikat || obj.spesifikasi_raw?.gedung_konstruksi_bertingkat || '-'
                    };
                }
                if (kib === 'KIB D') {
                    return {
                        label: '🛣️ Konstruksi',
                        value: obj.konstruksi || obj.sertifikat || '-'
                    };
                }
                if (kib === 'KIB E') {
                    return {
                        label: '🧪 Bahan / Spesifikasi',
                        value: obj.bahan || obj.ukuran || obj.spesifikasi_raw?.bahan || '-'
                    };
                }
                // Fallback dinamis
                if (obj.sertifikat) {
                    return { label: '📜 Sertifikat / Dokumen', value: obj.sertifikat };
                }
                return { label: '📜 Dokumen / Legalitas', value: '-' };
            },

            selectObjekAset(item) {
                if (!item) return;
                this.formData.objek_astap_id = item.astap_id;
                this.formData.objek_register_id = item.register_id;
                this.formData.objek_nibar = item.nibar;
                this.formData.objek_aset_terpilih = item;
                this.isObjekDropdownOpen = false;
                this.objekSearchQuery = '';

                // OTOMATIS IKUTI DATA KEMITRAAN DARI ASET YANG DIMANFAATKAN KE INPUTAN LANGKAH 1
                const kData = item.kemitraan_data || item.pks_aktif || {};
                const mitraNama = kData.mitra_nama || (item.pks_aktif ? item.pks_aktif.mitra_nama : '') || item.mitra_nama || '';
                const nomorPks  = kData.nomor_pks || (item.pks_aktif ? item.pks_aktif.nomor_pks : '') || item.nomor_pks || '';
                const tglPks    = kData.tanggal_pks || item.tanggal_pks || '';
                const tglMulai  = kData.tanggal_mulai || item.tanggal_mulai || '';
                const tglSelesai = kData.tanggal_selesai || (item.pks_aktif ? item.pks_aktif.tanggal_selesai : '') || item.tanggal_selesai || '';
                const pimpinan  = kData.mitra_pimpinan || item.mitra_pimpinan || '';
                const alamat    = kData.mitra_alamat || item.mitra_alamat || '';
                const skema     = kData.skema_kemitraan || item.skema_kemitraan || '';
                const tahunPerolehan = item.tahun_perolehan || kData.tahun || '';

                if (mitraNama && mitraNama !== '-') {
                    this.formData.mitra_nama = mitraNama;
                    this.onMitraInput(mitraNama);
                }
                if (pimpinan) {
                    this.formData.mitra_pimpinan = pimpinan;
                }
                if (alamat) {
                    this.formData.mitra_alamat = alamat;
                }
                if (nomorPks && nomorPks !== '-') {
                    this.formData.nomor_pks = nomorPks;
                }
                if (tglPks) {
                    this.formData.tanggal_pks = this.cleanDateString(tglPks);
                    this.syncTahunTriwulanFromPks(this.formData.tanggal_pks);
                }
                if (tglMulai) {
                    this.formData.tanggal_mulai = this.cleanDateString(tglMulai);
                }
                if (tglSelesai) {
                    this.formData.tanggal_selesai = this.cleanDateString(tglSelesai);
                }
                if (skema) {
                    this.formData.skema_kemitraan = skema;
                }
                if (tahunPerolehan) {
                    this.formData.tahun_perolehan = parseInt(tahunPerolehan, 10);
                }

                // SINKRONISASI LOKASI RUANGAN / UNIT (UNTUK MODE DITAMBAHKAN MITRA)
                if (this.tipeKemitraan === 'ditambahkan') {
                    if (item.unit_id) {
                        this.formData.unit_id = item.unit_id;
                    }
                    if (item.alamat_barang) {
                        this.formData.alamat_barang = item.alamat_barang;
                    }
                }

                // JANGAN SENTUH KLASIFIKASI BARANG LANGKAH 2 & 3 JIKA TIPE KEMITRAAN ADALAH 'DITAMBAHKAN'!
                // Karena aset yang ditambahkan mitra (Langkah 2 & 3) berbeda klasifikasi barangnya (misal gedung baru di atas tanah sewa)
                if (this.tipeKemitraan === 'dimanfaatkan') {
                    if (item.nama_barang && !this.isJenisKemitraan(item.nama_barang)) {
                        this.formData.nama_barang = item.nama_barang;
                    }
                    this.$nextTick(() => {
                        this.autoSelectLockedSubSub();
                        this.syncStep3WithLockedObjek();
                    });
                }

                // SINKRONISASIKAN LANGSUNG KE FLATPICKR DOM AGAR TAMPILAN DATEPICKER SEGERA TERISI
                this.syncDurationComponentsFromDates();
                this.$nextTick(() => {
                    ['tanggal_pks', 'tanggal_mulai', 'tanggal_selesai'].forEach(field => {
                        const inputEl = document.querySelector(`input[x-model="formData.${field}"]`);
                        if (inputEl && inputEl._flatpickr && this.formData[field]) {
                            inputEl._flatpickr.setDate(this.formData[field], false);
                        }
                    });
                });

                const displayNama = (item.nama_barang && item.nama_barang !== '--' && item.nama_barang !== '- -') ? item.nama_barang : ('Objek Pemanfaatan ' + (item.kib || 'BMD'));
                if (mitraNama || nomorPks) {
                    this.showToast('Data PKS & Mitra Tersinkron', `Inputan Langkah 1 otomatis mengikuti kontrak: ${displayNama} (${mitraNama || nomorPks}). Anda tetap dapat mengedit tanggal jika diperlukan.`, 'success');
                } else if (item.pks_aktif) {
                    this.showToast('Perhatian Status Konsesi', `Aset ini sedang dalam PKS aktif: ${item.pks_aktif.nomor_pks} (${item.pks_aktif.mitra_nama}).`, 'warning');
                } else {
                    this.showToast('Objek Aset Dipilih', `Berhasil memilih objek BMD: ${displayNama}`, 'success');
                }
            },

            clearObjekAset() {
                this.formData.objek_astap_id = null;
                this.formData.objek_register_id = null;
                this.formData.objek_nibar = '';
                this.formData.objek_aset_terpilih = null;
                this.objekSearchQuery = '';
                this.showToast('Objek Dikosongkan', 'Pencatatan kemitraan tidak menautkan objek aset BMD tertentu.', 'info');
            },

            // Toast State
            toast: {
                show: false,
                title: '',
                message: '',
                type: 'success'
            },

            showToast(title, message, type = 'success') {
                this.toast.title = title;
                this.toast.message = message;
                this.toast.type = type;
                this.toast.show = true;
                setTimeout(() => {
                    this.toast.show = false;
                }, 5000);
            },

            formatRupiah(val) {
                if (!val) return '0';
                return Number(val).toLocaleString('id-ID');
            },

            // Normalisasi skema kemitraan agar seragam dengan opsi tombol UI (Sewa, KSP, BGS/BSG, KSPI, KSO)
            normalizeSkemaKemitraan(raw) {
                if (!raw) return (this.tipeKemitraan === 'dimanfaatkan' ? 'Sewa' : 'KSO');
                const s = String(raw).trim();
                const upper = s.toUpperCase();

                if (upper.includes('SEWA')) return 'Sewa';
                if (upper.includes('BGS') || upper.includes('BSG') || upper.includes('BANGUN GUNA') || upper.includes('BANGUN SERAH')) {
                    return 'BGS/BSG';
                }
                if (upper.includes('KSPI') || upper.includes('INFRASTRUKTUR')) {
                    return 'KSPI';
                }
                if (upper.includes('KSP') || upper.includes('PEMANFAATAN') || upper.includes('(KP)')) {
                    return 'KSP';
                }
                if (upper.includes('KSO') || upper.includes('OPERASI')) {
                    return 'KSO';
                }

                return s;
            },

            cleanDateString(val) {
                if (!val) return '';
                val = String(val).trim();
                if (val.includes('T')) {
                    val = val.split('T')[0];
                }
                return val;
            },

            formatTanggalIndo(val) {
                if (!val) return '';
                val = String(val).trim();
                if (val.includes('T')) {
                    val = val.split('T')[0];
                }
                if (/^\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2}$/.test(val)) {
                    const parts = val.split(/[\/\-]/);
                    return `${parts[2].padStart(2, '0')}/${parts[1].padStart(2, '0')}/${parts[0]}`;
                }
                return val;
            },

            parseDateToTimestamp(val) {
                if (!val) return 0;
                if (val instanceof Date) {
                    return new Date(val.getFullYear(), val.getMonth(), val.getDate()).getTime();
                }
                val = String(val).trim();
                if (val.includes('T')) {
                    val = val.split('T')[0];
                }
                // Format DD/MM/YYYY atau DD-MM-YYYY
                if (/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4}$/.test(val)) {
                    const parts = val.split(/[\/\-]/);
                    return new Date(parseInt(parts[2], 10), parseInt(parts[1], 10) - 1, parseInt(parts[0], 10)).getTime();
                }
                // Format YYYY-MM-DD
                if (/^\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2}$/.test(val)) {
                    const parts = val.split(/[\/\-]/);
                    return new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10)).getTime();
                }
                const d = new Date(val);
                return isNaN(d.getTime()) ? 0 : new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
            },

            getTodayTimestamp() {
                const now = new Date();
                return new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime();
            },

            formatDateToIso(val) {
                if (!val) return undefined;
                val = String(val).trim();
                if (val.includes('T')) {
                    val = val.split('T')[0];
                }
                if (/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4}$/.test(val)) {
                    const parts = val.split(/[\/\-]/);
                    const d = parts[0].padStart(2, '0');
                    const m = parts[1].padStart(2, '0');
                    const y = parts[2];
                    return `${y}-${m}-${d}`;
                }
                if (/^\d{4}-\d{1,2}-\d{1,2}$/.test(val)) {
                    const parts = val.split('-');
                    return `${parts[0]}-${parts[1].padStart(2, '0')}-${parts[2].padStart(2, '0')}`;
                }
                return val;
            },

            isTanggalPksInvalid() {
                if (!this.formData.tanggal_pks) return false;
                const tPks = this.parseDateToTimestamp(this.formData.tanggal_pks);
                const today = this.getTodayTimestamp();
                return tPks > 0 && tPks > today;
            },

            isTanggalMulaiInvalid() {
                if (!this.formData.tanggal_mulai) return false;
                if (this.formData.tanggal_selesai) {
                    const tMulai = this.parseDateToTimestamp(this.formData.tanggal_mulai);
                    const tSelesai = this.parseDateToTimestamp(this.formData.tanggal_selesai);
                    if (tMulai > 0 && tSelesai > 0 && tMulai > tSelesai) return true;
                }
                return false;
            },

            getTanggalMulaiErrorMsg() {
                if (!this.formData.tanggal_mulai) return '';
                if (this.formData.tanggal_selesai) {
                    const tMulai = this.parseDateToTimestamp(this.formData.tanggal_mulai);
                    const tSelesai = this.parseDateToTimestamp(this.formData.tanggal_selesai);
                    if (tMulai > 0 && tSelesai > 0 && tMulai > tSelesai) {
                        return 'Tanggal mulai kerjasama tidak boleh melebihi tanggal berakhir!';
                    }
                }
                return '';
            },

            isTanggalSelesaiInvalid() {
                if (!this.formData.tanggal_mulai || !this.formData.tanggal_selesai) return false;
                const tMulai = this.parseDateToTimestamp(this.formData.tanggal_mulai);
                const tSelesai = this.parseDateToTimestamp(this.formData.tanggal_selesai);
                return tMulai > 0 && tSelesai > 0 && tSelesai < tMulai;
            },

            // 3 Kolom Durasi Terpisah
            durasiTahun: 0,
            durasiBulan: 0,
            durasiHari: 0,

            get durasiKonsesiDetail() {
                const y = parseInt(this.durasiTahun, 10) || 0;
                const m = parseInt(this.durasiBulan, 10) || 0;
                const d = parseInt(this.durasiHari, 10) || 0;
                const parts = [];
                if (y > 0) parts.push(`${y} Tahun`);
                if (m > 0) parts.push(`${m} Bulan`);
                if (d > 0) parts.push(`${d} Hari`);

                let totalDays = 0;
                if (this.formData.tanggal_mulai && this.formData.tanggal_selesai) {
                    const isoM = this.formatDateToIso(this.formData.tanggal_mulai) || this.formData.tanggal_mulai;
                    const isoS = this.formatDateToIso(this.formData.tanggal_selesai) || this.formData.tanggal_selesai;
                    const dM = new Date(isoM);
                    const dS = new Date(isoS);
                    if (!isNaN(dM.getTime()) && !isNaN(dS.getTime()) && dS >= dM) {
                        totalDays = Math.round((dS.getTime() - dM.getTime()) / (1000 * 60 * 60 * 24));
                    }
                }

                return {
                    years: y,
                    months: m,
                    days: d,
                    formatted: parts.join(' ') || (this.formData.jangka_waktu || ''),
                    totalDays: totalDays
                };
            },

            get durasiKonsesiText() {
                const detail = this.durasiKonsesiDetail;
                return detail.formatted || this.formData.jangka_waktu || '';
            },

            // Sinkronisasi ketika user mengubah angka Tahun, Bulan, atau Hari
            onDurasiComponentChange() {
                if (this.durasiTahun < 0 || isNaN(this.durasiTahun)) this.durasiTahun = 0;
                if (this.durasiBulan < 0 || isNaN(this.durasiBulan)) this.durasiBulan = 0;
                if (this.durasiHari < 0 || isNaN(this.durasiHari)) this.durasiHari = 0;

                const y = parseInt(this.durasiTahun, 10) || 0;
                const m = parseInt(this.durasiBulan, 10) || 0;
                const d = parseInt(this.durasiHari, 10) || 0;

                const parts = [];
                if (y > 0) parts.push(`${y} Tahun`);
                if (m > 0) parts.push(`${m} Bulan`);
                if (d > 0) parts.push(`${d} Hari`);
                this.formData.jangka_waktu = parts.join(' ');

                // Otomatis hitung Tanggal Selesai jika Tanggal Mulai sudah ada
                let tM = this.formData.tanggal_mulai;
                if (!tM && (y > 0 || m > 0 || d > 0)) {
                    tM = new Date().toISOString().split('T')[0];
                    this.formData.tanggal_mulai = tM;
                    const inputMulai = document.querySelector('input[x-model="formData.tanggal_mulai"]');
                    if (inputMulai && inputMulai._flatpickr) {
                        inputMulai._flatpickr.setDate(tM, false);
                    }
                }

                if (tM && (y > 0 || m > 0 || d > 0)) {
                    const newEnd = this.computeKemitraanEndDate(tM, { years: y, months: m, days: d });
                    if (newEnd) {
                        this.formData.tanggal_selesai = newEnd;
                        this.$nextTick(() => {
                            const inputSelesai = document.querySelector('input[x-model="formData.tanggal_selesai"]');
                            if (inputSelesai && inputSelesai._flatpickr) {
                                inputSelesai._flatpickr.setDate(newEnd, false);
                            }
                        });
                    }
                }
            },

            setKemitraanDurasiComponents(years, months, days) {
                this.durasiTahun = years;
                this.durasiBulan = months;
                this.durasiHari = days;
                this.onDurasiComponentChange();
            },

            setKemitraanDurasiQuick(amount, unit) {
                if (unit === 'tahun') {
                    this.setKemitraanDurasiComponents(amount, 0, 0);
                } else if (unit === 'bulan') {
                    this.setKemitraanDurasiComponents(0, amount, 0);
                } else {
                    this.setKemitraanDurasiComponents(0, 0, amount);
                }
            },

            syncDurationComponentsFromDates() {
                if (!this.formData.tanggal_mulai || !this.formData.tanggal_selesai) return;
                const diff = this.calcDifferenceInYMD(this.formData.tanggal_mulai, this.formData.tanggal_selesai);
                if (diff) {
                    this.durasiTahun = diff.years;
                    this.durasiBulan = diff.months;
                    this.durasiHari = diff.days;
                    const parts = [];
                    if (diff.years > 0) parts.push(`${diff.years} Tahun`);
                    if (diff.months > 0) parts.push(`${diff.months} Bulan`);
                    if (diff.days > 0) parts.push(`${diff.days} Hari`);
                    this.formData.jangka_waktu = parts.join(' ') || (diff.totalDays > 0 ? `${diff.totalDays} Hari` : '1 Hari');
                }
            },

            calcDifferenceInYMD(startDateStr, endDateStr) {
                if (!startDateStr || !endDateStr) return null;
                const isoStart = this.formatDateToIso(startDateStr) || startDateStr;
                const isoEnd = this.formatDateToIso(endDateStr) || endDateStr;
                let dM, dS;
                if (typeof isoStart === 'string' && isoStart.includes('/')) {
                    const p = isoStart.split('/');
                    dM = new Date(parseInt(p[2], 10), parseInt(p[1], 10) - 1, parseInt(p[0], 10));
                } else {
                    const p = String(isoStart).split('T')[0].split('-');
                    dM = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
                }
                if (typeof isoEnd === 'string' && isoEnd.includes('/')) {
                    const p = isoEnd.split('/');
                    dS = new Date(parseInt(p[2], 10), parseInt(p[1], 10) - 1, parseInt(p[0], 10));
                } else {
                    const p = String(isoEnd).split('T')[0].split('-');
                    dS = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
                }
                if (isNaN(dM.getTime()) || isNaN(dS.getTime()) || dS < dM) return null;

                let years = dS.getFullYear() - dM.getFullYear();
                let months = dS.getMonth() - dM.getMonth();
                let days = dS.getDate() - dM.getDate();

                if (days < 0) {
                    months -= 1;
                    const prevMonthDate = new Date(dS.getFullYear(), dS.getMonth(), 0);
                    days += prevMonthDate.getDate();
                }
                if (months < 0) {
                    years -= 1;
                    months += 12;
                }

                const diffMs = dS.getTime() - dM.getTime();
                const totalDays = Math.round(diffMs / (1000 * 60 * 60 * 24));

                return {
                    years: Math.max(0, years),
                    months: Math.max(0, months),
                    days: Math.max(0, days),
                    totalDays: totalDays
                };
            },

            parseKemitraanDuration(text) {
                if (!text || typeof text !== 'string') return null;
                const str = text.trim().toLowerCase();
                if (!str) return null;

                let y = 0, m = 0, d = 0;
                let matched = false;

                const yearMatch = str.match(/(\d+)\s*(?:tahun|thn|th|y|year|years)\b/);
                if (yearMatch) {
                    y = parseInt(yearMatch[1], 10);
                    matched = true;
                }

                const monthMatch = str.match(/(\d+)\s*(?:bulan|bln|bl|mo|month|months)\b/);
                if (monthMatch) {
                    m = parseInt(monthMatch[1], 10);
                    matched = true;
                }

                const dayMatch = str.match(/(\d+)\s*(?:hari|hr|d|day|days)\b/);
                if (dayMatch) {
                    d = parseInt(dayMatch[1], 10);
                    matched = true;
                }

                if (!matched) {
                    const plainNumMatch = str.match(/^(\d+)$/);
                    if (plainNumMatch) {
                        const num = parseInt(plainNumMatch[1], 10);
                        if (num > 0) {
                            if (num <= 30) y = num;
                            else d = num;
                            matched = true;
                        }
                    }
                }

                if (!matched) return null;
                return { years: y, months: m, days: d };
            },

            computeKemitraanEndDate(startDateStr, durationObj) {
                if (!startDateStr || !durationObj) return null;
                let d;
                const isoStart = this.formatDateToIso(startDateStr) || startDateStr;
                if (typeof isoStart === 'string' && isoStart.includes('/')) {
                    const p = isoStart.split('/');
                    d = new Date(parseInt(p[2], 10), parseInt(p[1], 10) - 1, parseInt(p[0], 10));
                } else {
                    const p = String(isoStart).split('T')[0].split('-');
                    d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
                }
                if (isNaN(d.getTime())) return null;

                if (durationObj.years > 0) {
                    d.setFullYear(d.getFullYear() + durationObj.years);
                }
                if (durationObj.months > 0) {
                    d.setMonth(d.getMonth() + durationObj.months);
                }
                if (durationObj.days > 0) {
                    d.setDate(d.getDate() + durationObj.days);
                }

                const yyyy = d.getFullYear();
                const mm = String(d.getMonth() + 1).padStart(2, '0');
                const dd = String(d.getDate()).padStart(2, '0');
                return `${yyyy}-${mm}-${dd}`;
            },

            formatKemitraanDurationFromDates(startDateStr, endDateStr) {
                const diff = this.calcDifferenceInYMD(startDateStr, endDateStr);
                if (!diff) return '';
                const parts = [];
                if (diff.years > 0) parts.push(`${diff.years} Tahun`);
                if (diff.months > 0) parts.push(`${diff.months} Bulan`);
                if (diff.days > 0) parts.push(`${diff.days} Hari`);
                if (parts.length === 0) {
                    return diff.totalDays > 0 ? `${diff.totalDays} Hari` : '1 Hari';
                }
                return parts.join(' ');
            },

            onDurasiInputChange() {
                this.onDurasiComponentChange();
            },

            onTanggalMulaiKerjasamaChange() {
                if (this.formData.tanggal_mulai && this.formData.tanggal_selesai) {
                    this.syncDurationComponentsFromDates();
                } else if (this.durasiTahun > 0 || this.durasiBulan > 0 || this.durasiHari > 0) {
                    this.onDurasiComponentChange();
                }
            },

            onTanggalSelesaiKerjasamaChange() {
                if (this.formData.tanggal_mulai && this.formData.tanggal_selesai) {
                    this.syncDurationComponentsFromDates();
                }
            },

            // State Mode Edit Kemitraan
            isEditMode: false,
            editId: null,

            // Form Data Payload (Sesuai Controller backend `astap.store_kemitraan` & `astap.update_kemitraan`)
            formData: {
                // Step 1: Legalitas PKS & Mitra
                mitra_nama: '',
                mitra_pimpinan: '',
                mitra_alamat: '',
                nomor_pks: '',
                tanggal_pks: '',
                skema_kemitraan: 'Sewa',
                tanggal_mulai: '',
                tanggal_selesai: '',
                jangka_waktu: '',
                tahun_perolehan: {{ date('Y') }},
                triwulan: '{{ (date('n') <= 3) ? 'TW I' : ((date('n') <= 6) ? 'TW II' : ((date('n') <= 9) ? 'TW III' : 'TW IV')) }}',
                kemitraan_keterangan: '',
                dokumen_path: '',

                // Objek Aset Terkait RSUD yang dikerjasamakan (misal sewa tanah/gedung/ruangan)
                objek_astap_id: null,
                objek_register_id: null,
                objek_nibar: '',
                objek_aset_terpilih: null,

                // Step 2: Klasifikasi 108 & Nilai Aset
                nama_barang: '',
                jenis_astap_id: null,
                jumlah_volume: 1,
                satuan: 'Unit',
                total_realisasi: 0,

                // Step 3: Rincian Fisik, Ruangan & PPK
                unit_id: '',
                kondisi: 'Baik',
                alamat_barang: 'RSUD Dr. H. Koesnandi Bondowoso, Jl. Piere Tendean No. 1',
                ppk_nama: 'BUDI HARTONO, S.Sos',
                ppk_nip: '19760229 200801 1 010',
                // BUG-10 FIX: deklarasikan is_extracomtable di state awal agar reaktivitas Alpine terjaga
                is_extracomtable: false,
                spesifikasi_json: {},

                // Sheet KIB A: Tanah
                tanah_luas_m2: null,
                tanah_hak: 'Hak Pakai',
                tanah_sertifikat_no: '',
                tanah_sertifikat_tgl: '',
                tanah_penggunaan: '',
                tanah_kondisi: 'Baik',
                tanah_batas: '',
                tanah_alamat: '',
                tanah_items: [
                    {
                        tanah_kode_barang: '',
                        tanah_nama_barang: '',
                        isFilterOpen: false,
                        searchFilter: '',
                        tanah_luas_m2: null,
                        tanah_hak: 'Hak Pakai',
                        tanah_sertifikat_no: '',
                        tanah_sertifikat_tgl: '',
                        tanah_penggunaan: '',
                        tanah_kondisi: 'Baik',
                        tanah_batas: '',
                        tanah_alamat: '',
                        tanah_jumlah_barang: 1,
                        tanah_satuan: 'Bidang',
                        tanah_nilai_satuan: 0
                    }
                ],

                // Sheet KIB B: Peralatan & Mesin (Repeater Multi-Item)
                merk: '',
                type: '',
                no_pabrik: '',
                bahan: '',
                ukuran: '',
                tahun_pembuatan: null,
                no_rangka: '',
                no_mesin: '',
                no_bpkb: '',
                no_polisi: '',
                mesin_items: [
                    {
                        is_extracom: false,
                        mesin_kode_barang: '',
                        mesin_nama_barang: '',
                        isFilterOpen: false,
                        searchFilter: '',
                        mesin_merk: '',
                        mesin_type: '',
                        mesin_ukuran: '',
                        mesin_no_pabrik: '',
                        mesin_bahan: '',
                        mesin_tahun_pembuatan: null,
                        mesin_kondisi: 'Baik',
                        mesin_no_rangka: '',
                        mesin_no_mesin: '',
                        mesin_no_bpkb: '',
                        mesin_no_polisi: '',
                        mesin_jumlah_barang: 1,
                        mesin_satuan: 'Unit',
                        mesin_nilai_satuan: 0,
                        mesin_keterangan: ''
                    }
                ],

                // Sheet KIB C: Gedung & Bangunan (Multi-Item Repeater)
                gedung_bertingkat: 'Tidak',
                gedung_beton: 'Beton',
                gedung_luas_lantai: null,
                gedung_kondisi: 'Baik',
                gedung_dokumen_no: '',
                gedung_dokumen_tgl: '',
                gedung_status_tanah: 'Tanah Milik RSUD',
                gedung_alamat: '',
                gedung_fungsi: '',
                gedung_is_baru: 'Lama',
                gedung_kapitalisasi_tahun_induk: '',
                gedung_items: [
                    {
                        gedung_kode_barang: '',
                        gedung_nama_barang: '',
                        isFilterOpen: false,
                        searchFilter: '',
                        gedung_is_baru: 'Lama',
                        gedung_kapitalisasi_tahun_induk: '',
                        gedung_luas_lantai: null,
                        gedung_kondisi: 'Baik',
                        gedung_bertingkat: 'Tidak',
                        gedung_beton: 'Beton',
                        gedung_status_tanah: 'Tanah Milik RSUD',
                        gedung_dokumen_no: '',
                        gedung_dokumen_tgl: '',
                        gedung_alamat: '',
                        gedung_fungsi: '',
                        gedung_jumlah_bangunan: 1,
                        gedung_satuan: 'Gedung',
                        gedung_nilai_satuan: 0
                    }
                ],

                // Sheet KIB D: Jalan, Irigasi & Jaringan (Multi-Item Repeater)
                jaringan_konstruksi: '',
                jaringan_luas: null,
                jaringan_panjang: null,
                jaringan_lebar: null,
                jaringan_kondisi: 'Baik',
                jaringan_dokumen_no: '',
                jaringan_dokumen_tgl: '',
                jaringan_alamat: '',
                jaringan_is_baru: 'Lama',
                jaringan_kapitalisasi_tahun_induk: '',
                jaringan_items: [
                    {
                        jaringan_kode_barang: '',
                        jaringan_nama_barang: '',
                        isFilterOpen: false,
                        searchFilter: '',
                        jaringan_is_baru: 'Lama',
                        jaringan_kapitalisasi_tahun_induk: '',
                        jaringan_konstruksi: '',
                        jaringan_panjang: null,
                        jaringan_lebar: null,
                        jaringan_luas: null,
                        jaringan_bertingkat: 'Tidak',
                        jaringan_beton: 'Beton',
                        jaringan_kondisi: 'Baik',
                        jaringan_dokumen_no: '',
                        jaringan_dokumen_tgl: '',
                        jaringan_status_tanah: 'Tanah Hak Pakai RSUD',
                        jaringan_kode_aset_tanah: '',
                        jaringan_alamat: '',
                        jaringan_jumlah: 1,
                        jaringan_satuan: 'Ruas',
                        jaringan_nilai_satuan: 0,
                        jaringan_keterangan: ''
                    }
                ],

                // Sheet KIB E: Aset Tetap Lainnya (Multi-Item Repeater)
                kib_e_type: 'buku',
                lainnya_judul: '',
                lainnya_pencipta: '',
                lainnya_spesifikasi: '',
                lainnya_penerbit: '',
                lainnya_tahun: null,
                lainnya_asal_daerah: '',
                lainnya_jenis: '',
                lainnya_ukuran: '',
                lainnya_bahan: '',
                lainnya_asal: '',
                lainnya_items: [
                    {
                        is_extracom: false,
                        kib_e_type: 'buku',
                        lainnya_kode_barang: '',
                        lainnya_nama_barang: '',
                        isFilterOpen: false,
                        searchFilter: '',
                        lainnya_judul: '',
                        lainnya_pencipta: '',
                        lainnya_spesifikasi: '',
                        lainnya_tahun: null,
                        lainnya_ukuran: '',
                        lainnya_asal_daerah: '',
                        lainnya_bahan: '',
                        lainnya_jenis: '',
                        lainnya_kondisi: 'Baik',
                        lainnya_jumlah: 1,
                        lainnya_satuan: 'Buah',
                        lainnya_nilai_satuan: 0,
                        lainnya_keterangan: ''
                    }
                ],

                // Spesifikasi JSON
                spesifikasi_json: {}
            },

            // Master Data & Filtering
            masterUnits: window.dbUnits || [],
            pejabatsList: window.dbPejabats || [],
            master108Raw: window.dbMasterJenisAstap108 || {},
            master108: [],
            flat108: [],
            search108: '',
            searchResults108: [],

            selectedJenisIdx: '',
            selectedSubIdx: '',
            currentSubList: [],
            currentSubSubList: [],
            selectedSubSub: null,

            init() {
                this.prepareMaster108();

                // Cek apakah sedang dalam Mode Ubah Data (data di-inject oleh Controller backend)
                if (window.editAstapData && window.editAstapData.id) {
                    this.isEditMode = true;
                    this.editId = window.editAstapData.id;
                    this.hydrateFromEditData(window.editAstapData);
                } else {
                    // Prefill otomatis jika form dibuka dari tombol Catat Aset Ditambahkan Mitra pada Detail Pemanfaatan
                    try {
                        const urlParams = new URLSearchParams(window.location.search);
                        const qPks = urlParams.get('pks');
                        const qMitra = urlParams.get('mitra');
                        const qPimpinan = urlParams.get('pimpinan');
                        const qAlamat = urlParams.get('alamat');
                        const qSkema = urlParams.get('skema');
                        const qObjekId = urlParams.get('objek_id');
                        const qObjekNibar = urlParams.get('objek_nibar');

                        if (qPks) this.formData.nomor_pks = qPks;
                        if (qMitra) {
                            this.formData.mitra_nama = qMitra;
                            this.onMitraInput(qMitra);
                        }
                        if (qPimpinan) this.formData.mitra_pimpinan = qPimpinan;
                        if (qAlamat) this.formData.mitra_alamat = qAlamat;
                        if (qSkema) {
                            this.formData.skema_kemitraan = this.normalizeSkemaKemitraan(qSkema);
                        } else if (!qSkema && this.tipeKemitraan === 'ditambahkan' && this.formData.skema_kemitraan === 'Sewa') {
                            this.formData.skema_kemitraan = 'KSO';
                        }
                        if (qObjekId) this.formData.objek_astap_id = qObjekId;
                        if (qObjekNibar) this.formData.objek_nibar = qObjekNibar;

                        if (qObjekId || qObjekNibar) {
                            const foundObjek = this.dbObjekAsetList.find(o => 
                                (qObjekId && o.astap_id == qObjekId) || 
                                (qObjekNibar && o.nibar == qObjekNibar)
                            );
                            if (foundObjek) {
                                this.selectObjekAset(foundObjek);
                            }
                        }
                    } catch(e) {
                        console.error('Error prefill query params:', e);
                    }

                    this.syncTahunTriwulanFromPks();
                    this.syncCascadingToActiveSkema();
                    this.syncTotalsFromItems();
                }

                if (this.lockedKibFromData) {
                    this.autoSelectLockedSubSub();
                }

                this.$watch('formData.tanggal_pks', (newVal) => {
                    this.syncTahunTriwulanFromPks(newVal);
                });

                this.$watch('formData.skema_kemitraan', (newVal) => {
                    this.syncCascadingToActiveSkema();
                });

                // Sinkronisasi otomatis setiap kali kategori objek (KIB / 108) berubah
                this.$watch('selectedObjekType', () => {
                    this.$nextTick(() => {
                        this.syncTotalsFromItems();
                    });
                });

                this.$watch('selectedSubSub', () => {
                    this.$nextTick(() => {
                        this.syncTotalsFromItems();
                    });
                });

                this.$watch('formData.is_extracomtable', (val) => {
                    const isExtra = Boolean(val);
                    if (this.formData.mesin_items && Array.isArray(this.formData.mesin_items)) {
                        this.formData.mesin_items.forEach(m => { m.is_extracom = isExtra; });
                    }
                    if (this.formData.lainnya_items && Array.isArray(this.formData.lainnya_items)) {
                        this.formData.lainnya_items.forEach(l => { l.is_extracom = isExtra; });
                    }
                });

                this.$watch('formData.mesin_items', () => {
                    this.syncTotalsFromItems();
                }, { deep: true });

                this.$watch('formData.tanah_items', () => {
                    this.syncTotalsFromItems();
                }, { deep: true });

                this.$watch('formData.gedung_items', () => {
                    this.syncTotalsFromItems();
                }, { deep: true });

                this.$watch('formData.jaringan_items', () => {
                    this.syncTotalsFromItems();
                }, { deep: true });

                this.$watch('formData.lainnya_items', () => {
                    this.syncTotalsFromItems();
                }, { deep: true });

                // Reaktivitas estimasi durasi konsesi (perhitungan tanggal ditangani oleh getter durasiKonsesiText)
                this.$watch('formData.tanggal_mulai', () => {});
                this.$watch('formData.tanggal_selesai', () => {});
            },

            // Sinkronisasi otomatis Tahun Pembukuan dan Triwulan dari Tanggal Penandatanganan PKS
            syncTahunTriwulanFromPks(explicitVal = null) {
                let val = explicitVal;
                if (typeof val !== 'string' || !val) {
                    val = this.formData.tanggal_pks;
                }
                if (!val) return;
                val = String(val).trim();

                if (val.includes('T')) {
                    val = val.split('T')[0];
                }

                let year = null;
                let month = null;

                // Format DD/MM/YYYY atau D/M/YYYY
                if (/^\d{1,2}\/\d{1,2}\/\d{4}$/.test(val)) {
                    const parts = val.split('/');
                    month = parseInt(parts[1], 10);
                    year = parseInt(parts[2], 10);
                } 
                // Format YYYY-MM-DD atau YYYY-M-D
                else if (/^\d{4}-\d{1,2}-\d{1,2}$/.test(val)) {
                    const parts = val.split('-');
                    year = parseInt(parts[0], 10);
                    month = parseInt(parts[1], 10);
                }
                // Format DD-MM-YYYY atau D-M-YYYY
                else if (/^\d{1,2}-\d{1,2}-\d{4}$/.test(val)) {
                    const parts = val.split('-');
                    month = parseInt(parts[1], 10);
                    year = parseInt(parts[2], 10);
                }
                // Fallback standard Date parsing
                else {
                    const d = new Date(val);
                    if (!isNaN(d.getTime())) {
                        year = d.getFullYear();
                        month = d.getMonth() + 1;
                    }
                }

                const currentYear = new Date().getFullYear();
                if (year && year >= 1990) {
                    // BUG-03 FIX: hapus Math.min agar tahun kontrak masa depan bisa disimpan
                    this.formData.tahun_perolehan = (year <= currentYear + 2) ? year : currentYear;
                }

                if (month && month >= 1 && month <= 12) {
                    if (month <= 3) {
                        this.formData.triwulan = 'TW I';
                    } else if (month <= 6) {
                        this.formData.triwulan = 'TW II';
                    } else if (month <= 9) {
                        this.formData.triwulan = 'TW III';
                    } else {
                        this.formData.triwulan = 'TW IV';
                    }
                }
            },

            prepareMaster108() {
                const raw = this.master108Raw || [];
                const parsed = [];
                const flat = [];

                if (Array.isArray(raw)) {
                    raw.forEach(j => {
                        if (!j || !j.kode) return;
                        const subList = [];
                        const subs = j.subRincian || j.subs || [];
                        subs.forEach(s => {
                            if (!s || !s.kode) return;
                            const ssList = [];
                            const subSubs = s.subSubRincian || s.subSubs || [];
                            subSubs.forEach(ss => {
                                if (!ss || !ss.id) return;
                                const entry = {
                                    id: ss.id,
                                    kode: ss.kode,
                                    nama: ss.nama
                                };
                                ssList.push(entry);
                                flat.push({
                                    ...entry,
                                    jenisKode: j.kode,
                                    subKode: s.kode
                                });
                            });
                            subList.push({
                                kode: s.kode,
                                nama: s.nama,
                                subSubs: ssList
                            });
                        });
                        parsed.push({
                            kode: j.kode,
                            nama: j.nama,
                            subs: subList
                        });
                    });
                } else if (typeof raw === 'object') {
                    Object.entries(raw).forEach(([jenisKode, jObj]) => {
                        if (!jObj || typeof jObj !== 'object') return;
                        const subList = [];
                        Object.entries(jObj).forEach(([subKode, sObj]) => {
                            if (!sObj) return;
                            const ssList = [];
                            const arr = Array.isArray(sObj) ? sObj : (sObj.subSubRincian || sObj.subSubs || []);
                            arr.forEach(item => {
                                if (!item || !item.id) return;
                                const entry = {
                                    id: item.id,
                                    kode: item.kode,
                                    nama: item.nama
                                };
                                ssList.push(entry);
                                flat.push({
                                    ...entry,
                                    jenisKode: jenisKode,
                                    subKode: subKode
                                });
                            });
                            subList.push({
                                kode: subKode,
                                nama: arr[0]?.nama_sub || subKode,
                                subSubs: ssList
                            });
                        });
                        parsed.push({
                            kode: jenisKode,
                            nama: ('Kelompok ' + jenisKode),
                            subs: subList
                        });
                    });
                }

                this.master108 = parsed;
                this.flat108 = flat;
            },

            // Hidrasi form input dari data eksisting saat mode Ubah Aset Kemitraan
            hydrateFromEditData(d) {
                if (!d) return;
                const reklasItem = (Array.isArray(d.reklas) && d.reklas.length > 0) ? d.reklas[0] : (d.reklas || null);
                const specLama = (reklasItem && typeof reklasItem.spesifikasi_lama === 'object') ? reklasItem.spesifikasi_lama : {};
                const kemitraan = d.kemitraan || specLama.kemitraan || {};
                const spec = (typeof d.spesifikasi_json === 'object' && d.spesifikasi_json !== null) 
                    ? d.spesifikasi_json 
                    : (typeof d.spesifikasi_json === 'string' ? (JSON.parse(d.spesifikasi_json) || {}) : {});

                // Tentukan tipe kemitraan berdasarkan parameter URL, spesifikasi, atau data relasi
                const urlParam = new URLSearchParams(window.location.search).get('tipe');
                if (urlParam && ['dimanfaatkan', 'ditambahkan'].includes(urlParam)) {
                    this.tipeKemitraan = urlParam;
                } else if (window.initialTipeKemitraan && ['dimanfaatkan', 'ditambahkan'].includes(window.initialTipeKemitraan)) {
                    this.tipeKemitraan = window.initialTipeKemitraan;
                } else if (spec.tipe_kemitraan && ['dimanfaatkan', 'ditambahkan'].includes(spec.tipe_kemitraan)) {
                    this.tipeKemitraan = spec.tipe_kemitraan;
                } else if (kemitraan.tipe_kemitraan && ['dimanfaatkan', 'ditambahkan'].includes(kemitraan.tipe_kemitraan)) {
                    this.tipeKemitraan = kemitraan.tipe_kemitraan;
                } else if (specLama.tipe_kemitraan && ['dimanfaatkan', 'ditambahkan'].includes(specLama.tipe_kemitraan)) {
                    this.tipeKemitraan = specLama.tipe_kemitraan;
                } else if (d.is_reklas) {
                    this.tipeKemitraan = 'dimanfaatkan';
                } else {
                    this.tipeKemitraan = 'ditambahkan';
                }

                // Step 1: Legalitas PKS & Mitra
                this.formData.mitra_nama = kemitraan.mitra_nama || specLama.mitra_nama || spec.mitra_nama || '';
                this.formData.mitra_pimpinan = kemitraan.mitra_pimpinan || specLama.mitra_pimpinan || spec.mitra_pimpinan || '';
                this.formData.mitra_alamat = kemitraan.mitra_alamat || specLama.mitra_alamat || spec.mitra_alamat || '';
                this.formData.nomor_pks = kemitraan.nomor_pks || specLama.nomor_pks || d.bast_dokumen_nomor || spec.nomor_pks || '';
                this.formData.tanggal_pks = this.cleanDateString(kemitraan.tanggal_pks || specLama.tanggal_pks || d.bast_dokumen_tanggal || spec.tanggal_pks || '');
                const rawSkema = kemitraan.skema_kemitraan || specLama.skema_kemitraan || spec.skema_kemitraan || '';
                this.formData.skema_kemitraan = this.normalizeSkemaKemitraan(rawSkema) || (this.tipeKemitraan === 'dimanfaatkan' ? 'Sewa' : 'KSO');
                this.formData.tanggal_mulai = this.cleanDateString(kemitraan.tanggal_mulai || specLama.tanggal_mulai || spec.tanggal_mulai || '');
                this.formData.tanggal_selesai = this.cleanDateString(kemitraan.tanggal_selesai || specLama.tanggal_selesai || spec.tanggal_selesai || '');
                this.formData.jangka_waktu = kemitraan.jangka_waktu || specLama.jangka_waktu || spec.jangka_waktu || (this.formData.tanggal_mulai && this.formData.tanggal_selesai ? this.formatKemitraanDurationFromDates(this.formData.tanggal_mulai, this.formData.tanggal_selesai) : '');
                this.syncDurationComponentsFromDates();
                if (this.durasiTahun === 0 && this.durasiBulan === 0 && this.durasiHari === 0 && this.formData.jangka_waktu) {
                    const parsedDur = this.parseKemitraanDuration(this.formData.jangka_waktu);
                    if (parsedDur) {
                        this.durasiTahun = parsedDur.years || 0;
                        this.durasiBulan = parsedDur.months || 0;
                        this.durasiHari = parsedDur.days || 0;
                    }
                }
                this.formData.tahun_perolehan = d.tahun_perolehan || kemitraan.tahun || specLama.tahun || {{ date('Y') }};
                this.formData.triwulan = d.triwulan || kemitraan.triwulan || specLama.triwulan || 'TW I';
                this.formData.kemitraan_keterangan = d.keterangan_tambahan || kemitraan.keterangan || specLama.keterangan || spec.keterangan || '';
                this.formData.dokumen_path = kemitraan.dokumen_path || spec.dokumen_path || '';

                // Objek Aset Terkait RSUD yang Dikerjasamakan
                if (this.tipeKemitraan === 'dimanfaatkan') {
                    // Mode Dimanfaatkan: Aset d ini sendiri merupakan objek BMD milik RSUD yang dimanfaatkan / disewakan
                    const firstReg = (Array.isArray(d.registers) && d.registers.length > 0) ? d.registers[0] : null;
                    const kibName = d.category || (this.lockedKibFromData ? ('KIB ' + this.lockedKibFromData) : 'KIB Terkait');
                    const nibarVal = (firstReg && firstReg.nibar) || kemitraan.objek_nibar || spec.nibar || '-';
                    const unitName = (firstReg && firstReg.unit && firstReg.unit.nama)
                        || (firstReg && firstReg.ruang_pemegang)
                        || d.alamat_barang
                        || 'RSUD Dr. H. Koesnandi';

                    this.formData.objek_astap_id = null; // Tetap null di payload agar tidak self-referencing
                    this.formData.objek_register_id = null;
                    this.formData.objek_nibar = nibarVal !== '-' ? nibarVal : '';
                    this.formData.objek_aset_terpilih = {
                        astap_id: d.id,
                        register_id: firstReg ? firstReg.id : null,
                        nama_barang: d.nama_barang || 'Aset BMD RSUD Terpilih',
                        kib: kibName,
                        kode_108: d.jenis_astap?.sub_sub_rincian_objek || d.jenis_astap?.sub_rincian_objek || d.jenis_astap?.kode_108 || spec.kode_108 || '1.5.2',
                        nibar: nibarVal,
                        unit_nama: unitName,
                        alamat_barang: d.alamat_barang || 'RSUD Dr. H. Koesnandi',
                        volume: d.jumlah_volume || 1,
                        satuan: d.satuan || 'Unit',
                        total_realisasi: Number(d.total_realisasi || kemitraan.nilai_aset || 0),
                        nilai_aset: Number(kemitraan.nilai_aset || d.total_realisasi || 0),
                        nomor_pks: this.formData.nomor_pks || kemitraan.nomor_pks || '-',
                        kondisi: firstReg?.kondisi || spec.kondisi || 'Baik',
                        luas: spec.luas_m2 || spec.luas || null,
                        sertifikat: spec.sertifikat_no || spec.no_sertifikat || null,
                    };
                } else {
                    this.formData.objek_astap_id = kemitraan.objek_astap_id || spec.objek_astap_id || null;
                    this.formData.objek_register_id = kemitraan.objek_register_id || spec.objek_register_id || null;
                    this.formData.objek_nibar = kemitraan.objek_nibar || spec.objek_nibar || '';
                    if (this.formData.objek_astap_id || this.formData.objek_register_id) {
                        const foundObj = this.dbObjekAsetList.find(o => 
                            (this.formData.objek_astap_id && o.astap_id == this.formData.objek_astap_id) ||
                            (this.formData.objek_register_id && o.register_id == this.formData.objek_register_id)
                        );
                        if (foundObj) {
                            this.formData.objek_aset_terpilih = foundObj;
                        } else if (this.formData.objek_astap_id) {
                            this.formData.objek_aset_terpilih = {
                                register_id: this.formData.objek_register_id,
                                astap_id: this.formData.objek_astap_id,
                                nama_barang: 'Aset BMD RSUD Terpilih',
                                kib: 'KIB Terkait',
                                unit_nama: 'RSUD Dr. H. Koesnandi',
                            };
                        }
                    }
                }

                // Step 2: Klasifikasi 108 & Nilai Aset
                this.formData.nama_barang = d.nama_barang || '';
                this.formData.jenis_astap_id = d.jenis_astap_id || null;
                this.formData.jumlah_volume = d.jumlah_volume || 1;
                this.formData.satuan = d.satuan || 'Unit';
                this.formData.total_realisasi = Number(d.total_realisasi || kemitraan.nilai_aset || specLama.nilai_aset || 0);
                this.formData.nilai_aset = Number(kemitraan.nilai_aset || d.total_realisasi || specLama.nilai_aset || 0);

                // Step 3: Rincian Fisik, Ruangan & PPK
                this.formData.unit_id = d.unit_id || '';
                this.formData.kondisi = spec.kondisi || 'Baik';
                this.formData.alamat_barang = d.alamat_barang || 'RSUD Dr. H. Koesnandi Bondowoso, Jl. Piere Tendean No. 1';
                this.formData.ppk_nama = d.ppk_nama || spec.ppk_nama || 'BUDI HARTONO, S.Sos';
                const isAsetExtracom = Boolean(
                    d.is_extracomtable || 
                    spec.is_extracomtable || 
                    spec.is_extracom || 
                    (d.category === 'EXTRACOM') || 
                    (d.jenis_reklas === 'EKSTRAKOMPTABEL') || 
                    (specLama && (specLama.is_extracomtable || specLama.is_extracom)) ||
                    (Array.isArray(spec.mesin_items) && spec.mesin_items.some(m => !!m.is_extracom || !!m.is_extracomtable)) ||
                    (Array.isArray(spec.lainnya_items) && spec.lainnya_items.some(l => !!l.is_extracom || !!l.is_extracomtable))
                );
                this.formData.is_extracomtable = isAsetExtracom;

                // Rehidrasi Repeater KIB A-E (Kaitkan data fisik HANYA ke kategori KIB aset yang sedang diedit)
                const dCat = (d.category || '').toUpperCase();
                const dKode = (d.jenis_astap?.kode || d.kode_108 || spec.kode_108 || '');
                const dNama = (d.nama_barang || '').toLowerCase();

                let isEditTanah = dKode.endsWith('.001') || dKode.startsWith('1.3.1') || dCat.includes('KIB A') || dCat.includes('TANAH');
                let isEditGedung = dKode.endsWith('.003') || dKode.startsWith('1.3.3') || dCat.includes('KIB C') || dCat.includes('GEDUNG') || dCat.includes('BANGUNAN');
                let isEditJaringan = dKode.endsWith('.004') || dKode.startsWith('1.3.4') || dCat.includes('KIB D') || dCat.includes('JARINGAN') || dCat.includes('JALAN');
                let isEditLainnya = dKode.endsWith('.005') || dKode.startsWith('1.3.5') || dCat.includes('KIB E') || dCat.includes('LAINNYA') || (spec.kategori_kib && String(spec.kategori_kib).toUpperCase().includes('KIB E')) || (Array.isArray(spec.lainnya_items) && spec.lainnya_items.length > 0 && (!Array.isArray(spec.mesin_items) || spec.mesin_items.every(m => !m.mesin_nama_barang || ['-', '--', '- -'].includes(m.mesin_nama_barang.trim()))));
                let isEditMesin = !isEditTanah && !isEditGedung && !isEditJaringan && !isEditLainnya && (dKode.endsWith('.002') || dKode.startsWith('1.3.2') || dCat.includes('KIB B') || dCat.includes('MESIN') || dCat.includes('ALAT'));

                if (!isEditTanah && !isEditMesin && !isEditGedung && !isEditJaringan && !isEditLainnya) {
                    if (dNama.includes('tanah') || dNama.includes('lahan')) isEditTanah = true;
                    else if (dNama.includes('gedung') || dNama.includes('bangunan') || dNama.includes('ruang') || dNama.includes('rumah')) isEditGedung = true;
                    else if (dNama.includes('jalan') || dNama.includes('irigasi') || dNama.includes('jaringan') || dNama.includes('pipa')) isEditJaringan = true;
                    else if (dNama.includes('buku') || dNama.includes('kesenian') || dNama.includes('hewan') || dNama.includes('pedoman') || dNama.includes('klinis')) isEditLainnya = true;
                    else isEditMesin = true;
                }

                // 1. KIB B: Peralatan & Mesin
                if (Array.isArray(spec.mesin_items) && spec.mesin_items.length > 0) {
                    this.formData.mesin_items = spec.mesin_items.map(m => ({
                        ...m,
                        mesin_kode_barang: m.mesin_kode_barang || d.jenis_astap?.kode || '',
                        mesin_nama_barang: m.mesin_nama_barang || m.nama_barang || spec.mesin_nama_barang || (isEditMesin ? d.nama_barang : '') || '',
                        mesin_merk: m.mesin_merk || m.merk || spec.merk || spec.mesin_merk || '',
                        mesin_type: m.mesin_type || m.type || spec.type || spec.mesin_type || '',
                        mesin_ukuran: m.mesin_ukuran || m.mesin_ukuran_cc || m.ukuran || m.ukuran_cc || spec.ukuran || spec.ukuran_cc || spec.mesin_ukuran || spec.mesin_ukuran_cc || '',
                        mesin_bahan: m.mesin_bahan || m.bahan || spec.bahan || spec.mesin_bahan || 'Logam / Komponen Elektronik',
                        mesin_no_pabrik: m.mesin_no_pabrik || m.no_pabrik || spec.no_pabrik || spec.mesin_no_pabrik || '',
                        mesin_no_rangka: m.mesin_no_rangka || m.no_rangka || spec.no_rangka || spec.mesin_no_rangka || '',
                        mesin_no_mesin: m.mesin_no_mesin || m.no_mesin || spec.no_mesin || spec.mesin_no_mesin || '',
                        mesin_no_polisi: m.mesin_no_polisi || m.no_polisi || spec.no_polisi || spec.mesin_no_polisi || '',
                        mesin_no_bpkb: m.mesin_no_bpkb || m.no_bpkb || spec.no_bpkb || spec.mesin_no_bpkb || '',
                        mesin_keterangan: m.mesin_keterangan || m.keterangan || spec.keterangan || spec.mesin_keterangan || '',
                        mesin_kondisi: m.mesin_kondisi || m.kondisi || spec.kondisi || 'Baik',
                        mesin_ruang_pemegang: m.mesin_ruang_pemegang || m.ruang_pemegang || '',
                        mesin_nilai_satuan: Number(m.mesin_nilai_satuan || m.mesin_nilai_fisik || m.mesin_harga_satuan || (spec.mesin_items.length > 0 ? Math.round((d.total_realisasi || kemitraan.nilai_aset || 0) / spec.mesin_items.length) : 0) || 0),
                        mesin_jumlah_barang: parseInt(m.mesin_jumlah_barang || m.jumlah || 1),
                        mesin_satuan: m.mesin_satuan || (isEditMesin ? d.satuan : 'Unit') || 'Unit',
                        is_extracom: (m.is_extracom !== undefined && m.is_extracom !== null) ? Boolean(m.is_extracom) : (m.is_extracomtable !== undefined ? Boolean(m.is_extracomtable) : isAsetExtracom)
                    }));
                } else if (isEditMesin) {
                    this.formData.mesin_items = [{
                        mesin_kode_barang: spec.mesin_kode_barang || d.jenis_astap?.kode || '',
                        mesin_nama_barang: spec.mesin_nama_barang || d.nama_barang || '',
                        isFilterOpen: false,
                        searchFilter: '',
                        mesin_merk: spec.mesin_merk || spec.merk || '',
                        mesin_type: spec.mesin_type || spec.type || '',
                        mesin_no_pabrik: spec.mesin_no_pabrik || spec.no_pabrik || '',
                        mesin_bahan: spec.mesin_bahan || spec.bahan || 'Logam / Komponen Elektronik',
                        mesin_ukuran: spec.mesin_ukuran || spec.mesin_ukuran_cc || spec.ukuran || spec.ukuran_cc || '',
                        mesin_no_rangka: spec.mesin_no_rangka || spec.no_rangka || '',
                        mesin_no_mesin: spec.mesin_no_mesin || spec.no_mesin || '',
                        mesin_no_polisi: spec.mesin_no_polisi || spec.no_polisi || '',
                        mesin_no_bpkb: spec.mesin_no_bpkb || spec.no_bpkb || '',
                        mesin_keterangan: spec.mesin_keterangan || spec.keterangan || '',
                        mesin_kondisi: spec.mesin_kondisi || spec.kondisi || 'Baik',
                        mesin_jumlah_barang: d.jumlah_volume || 1,
                        mesin_satuan: d.satuan || 'Unit',
                        mesin_nilai_satuan: Number(spec.mesin_nilai_satuan || spec.mesin_nilai_fisik || d.total_realisasi || kemitraan.nilai_aset || 0),
                        is_extracom: isAsetExtracom
                    }];
                } else {
                    this.formData.mesin_items = [{
                        is_extracom: false,
                        mesin_kode_barang: '',
                        mesin_nama_barang: '',
                        isFilterOpen: false,
                        searchFilter: '',
                        mesin_merk: '',
                        mesin_type: '',
                        mesin_ukuran: '',
                        mesin_no_pabrik: '',
                        mesin_bahan: 'Logam / Komponen Elektronik',
                        mesin_tahun_pembuatan: null,
                        mesin_kondisi: 'Baik',
                        mesin_no_rangka: '',
                        mesin_no_mesin: '',
                        mesin_no_bpkb: '',
                        mesin_no_polisi: '',
                        mesin_jumlah_barang: 1,
                        mesin_satuan: 'Unit',
                        mesin_nilai_satuan: 0,
                        mesin_keterangan: ''
                    }];
                }

                // 2. KIB A: Tanah
                if (Array.isArray(spec.tanah_items) && spec.tanah_items.length > 0) {
                    this.formData.tanah_items = spec.tanah_items.map(t => ({
                        ...t,
                        tanah_kode_barang: t.tanah_kode_barang || d.jenis_astap?.kode || '',
                        tanah_nama_barang: t.tanah_nama_barang || t.nama_barang || spec.tanah_nama_barang || (isEditTanah ? d.nama_barang : '') || t.tanah_penggunaan || '',
                        tanah_luas_m2: t.tanah_luas_m2 ?? (t.luas_m2 ?? (t.luas ?? (spec.luas_m2 ?? null))),
                        tanah_hak: t.tanah_hak || t.hak_tanah || t.hak || spec.hak_tanah || 'Hak Pakai',
                        tanah_sertifikat_no: t.tanah_sertifikat_no || t.sertifikat_no || t.sertifikat_nomor || spec.sertifikat_no || '',
                        tanah_sertifikat_tgl: t.tanah_sertifikat_tgl || t.sertifikat_tgl || t.sertifikat_tanggal || spec.sertifikat_tgl || '',
                        tanah_penggunaan: t.tanah_penggunaan || t.penggunaan || spec.penggunaan || '',
                        tanah_kondisi: t.tanah_kondisi || t.kondisi || spec.kondisi || 'Baik',
                        tanah_batas: t.tanah_batas || t.batas || spec.batas_wilayah || '',
                        tanah_alamat: t.tanah_alamat || t.alamat || d.alamat_barang || '',
                        tanah_nilai_satuan: Number(t.tanah_nilai_satuan || t.tanah_nilai_fisik || (spec.tanah_items.length > 0 ? Math.round((d.total_realisasi || kemitraan.nilai_aset || 0) / spec.tanah_items.length) : 0) || 0),
                        tanah_jumlah_barang: parseInt(t.tanah_jumlah_barang || t.tanah_jumlah_bidang || 1),
                        tanah_satuan: t.tanah_satuan || (isEditTanah ? d.satuan : 'Bidang') || 'Bidang'
                    }));
                } else if (isEditTanah) {
                    this.formData.tanah_items = [{
                        tanah_kode_barang: d.jenis_astap?.kode || '',
                        tanah_nama_barang: d.nama_barang || '',
                        isFilterOpen: false,
                        searchFilter: '',
                        tanah_luas_m2: spec.tanah_luas_m2 ?? (spec.luas_m2 ?? null),
                        tanah_hak: spec.tanah_hak || spec.hak_tanah || 'Hak Pakai',
                        tanah_sertifikat_no: spec.tanah_sertifikat_no || spec.sertifikat_no || spec.sertifikat_nomor || '',
                        tanah_sertifikat_tgl: spec.tanah_sertifikat_tgl || spec.sertifikat_tgl || spec.sertifikat_tanggal || '',
                        tanah_penggunaan: spec.tanah_penggunaan || spec.penggunaan || '',
                        tanah_kondisi: spec.tanah_kondisi || spec.kondisi || 'Baik',
                        tanah_batas: spec.tanah_batas || spec.batas_wilayah || '',
                        tanah_alamat: spec.tanah_alamat || d.alamat_barang || '',
                        tanah_jumlah_barang: d.jumlah_volume || 1,
                        tanah_satuan: d.satuan || 'Bidang',
                        tanah_nilai_satuan: Number(spec.tanah_nilai_satuan || spec.tanah_nilai_fisik || d.total_realisasi || kemitraan.nilai_aset || 0)
                    }];
                } else {
                    this.formData.tanah_items = [{
                        tanah_kode_barang: '',
                        tanah_nama_barang: '',
                        isFilterOpen: false,
                        searchFilter: '',
                        tanah_luas_m2: null,
                        tanah_hak: 'Hak Pakai',
                        tanah_sertifikat_no: '',
                        tanah_sertifikat_tgl: '',
                        tanah_penggunaan: '',
                        tanah_kondisi: 'Baik',
                        tanah_batas: '',
                        tanah_alamat: '',
                        tanah_jumlah_barang: 1,
                        tanah_satuan: 'Bidang',
                        tanah_nilai_satuan: 0
                    }];
                }

                // 3. KIB C: Gedung & Bangunan
                if (Array.isArray(spec.gedung_items) && spec.gedung_items.length > 0) {
                    this.formData.gedung_items = spec.gedung_items.map(g => ({
                        ...g,
                        gedung_kode_barang: g.gedung_kode_barang || d.jenis_astap?.kode || '',
                        gedung_nama_barang: g.gedung_nama_barang || g.gedung_nama_bangunan || g.nama_barang || spec.gedung_nama_bangunan || (isEditGedung ? d.nama_barang : '') || '',
                        gedung_nama_bangunan: g.gedung_nama_bangunan || g.gedung_nama_barang || spec.gedung_nama_bangunan || (isEditGedung ? d.nama_barang : '') || '',
                        gedung_nilai_satuan: Number(g.gedung_nilai_satuan || g.gedung_nilai_fisik || (spec.gedung_items.length > 0 ? Math.round((d.total_realisasi || kemitraan.nilai_aset || 0) / spec.gedung_items.length) : 0) || 0),
                        gedung_jumlah_bangunan: parseInt(g.gedung_jumlah_bangunan || 1),
                        gedung_satuan: g.gedung_satuan || (isEditGedung ? d.satuan : 'Gedung') || 'Gedung',
                        gedung_luas_lantai: g.gedung_luas_lantai ?? (g.gedung_luas_lantai_m2 ?? (g.luas_lantai_m2 ?? (g.luas_lantai ?? (g.luas_m2 ?? (spec.luas_lantai_m2 ?? null))))),
                        gedung_bertingkat: g.gedung_bertingkat || (g.gedung_konstruksi_bertingkat && String(g.gedung_konstruksi_bertingkat).toLowerCase().includes('tidak') ? 'Tidak' : (g.gedung_konstruksi_bertingkat ? 'Bertingkat' : (spec.konstruksi_bertingkat || 'Tidak'))),
                        gedung_beton: g.gedung_beton || (g.gedung_konstruksi_beton && String(g.gedung_konstruksi_beton).toLowerCase().includes('tidak') ? 'Tidak' : (g.gedung_konstruksi_beton ? 'Beton' : (spec.konstruksi_beton || 'Beton'))),
                        gedung_status_tanah: g.gedung_status_tanah || g.status_tanah || spec.status_tanah || 'Tanah Milik RSUD',
                        gedung_dokumen_no: g.gedung_dokumen_no || g.gedung_dokumen_nomor || g.dokumen_nomor || spec.dokumen_nomor || (kemitraan ? kemitraan.nomor_pks : '') || '',
                        gedung_dokumen_tgl: g.gedung_dokumen_tgl || g.gedung_dokumen_tanggal || spec.dokumen_tgl || (kemitraan ? kemitraan.tanggal_mulai : '') || '',
                        gedung_alamat: g.gedung_alamat || g.alamat || d.alamat_barang || '',
                        gedung_fungsi: g.gedung_fungsi || g.fungsi || spec.fungsi || '',
                        gedung_kondisi: g.gedung_kondisi || g.kondisi || spec.kondisi || 'Baik',
                        gedung_is_baru: g.gedung_is_baru || 'Lama',
                        gedung_kapitalisasi_tahun_induk: g.gedung_kapitalisasi_tahun_induk || ''
                    }));
                } else if (isEditGedung) {
                    this.formData.gedung_items = [{
                        gedung_kode_barang: spec.gedung_kode_barang || d.jenis_astap?.kode || '',
                        gedung_nama_barang: spec.gedung_nama_bangunan || d.nama_barang || '',
                        gedung_nama_bangunan: spec.gedung_nama_bangunan || d.nama_barang || '',
                        isFilterOpen: false,
                        searchFilter: '',
                        gedung_is_baru: spec.gedung_is_baru || 'Lama',
                        gedung_kapitalisasi_tahun_induk: spec.gedung_kapitalisasi_tahun_induk || '',
                        gedung_luas_lantai: spec.gedung_luas_lantai ?? (spec.gedung_luas_lantai_m2 ?? (spec.luas_lantai_m2 ?? null)),
                        gedung_kondisi: spec.gedung_kondisi || spec.kondisi || 'Baik',
                        gedung_bertingkat: spec.gedung_bertingkat || (spec.konstruksi_bertingkat && String(spec.konstruksi_bertingkat).toLowerCase().includes('tidak') ? 'Tidak' : (spec.konstruksi_bertingkat ? 'Bertingkat' : 'Tidak')),
                        gedung_beton: spec.gedung_beton || (spec.konstruksi_beton && String(spec.konstruksi_beton).toLowerCase().includes('tidak') ? 'Tidak' : 'Beton'),
                        gedung_status_tanah: spec.gedung_status_tanah || spec.status_tanah || 'Tanah Milik RSUD',
                        gedung_dokumen_no: spec.gedung_dokumen_no || spec.gedung_dokumen_nomor || spec.dokumen_nomor || (kemitraan ? kemitraan.nomor_pks : '') || '',
                        gedung_dokumen_tgl: spec.gedung_dokumen_tgl || spec.gedung_dokumen_tanggal || spec.dokumen_tgl || (kemitraan ? kemitraan.tanggal_mulai : '') || '',
                        gedung_alamat: spec.gedung_alamat || d.alamat_barang || '',
                        gedung_fungsi: spec.gedung_fungsi || spec.fungsi || '',
                        gedung_jumlah_bangunan: d.jumlah_volume || 1,
                        gedung_satuan: d.satuan || 'Gedung',
                        gedung_nilai_satuan: Number(spec.gedung_nilai_satuan || spec.gedung_nilai_fisik || d.total_realisasi || kemitraan.nilai_aset || 0)
                    }];
                } else {
                    this.formData.gedung_items = [{
                        gedung_kode_barang: '',
                        gedung_nama_barang: '',
                        gedung_nama_bangunan: '',
                        isFilterOpen: false,
                        searchFilter: '',
                        gedung_is_baru: 'Lama',
                        gedung_kapitalisasi_tahun_induk: '',
                        gedung_luas_lantai: null,
                        gedung_kondisi: 'Baik',
                        gedung_bertingkat: 'Tidak',
                        gedung_beton: 'Beton',
                        gedung_status_tanah: 'Tanah Milik RSUD',
                        gedung_dokumen_no: '',
                        gedung_dokumen_tgl: '',
                        gedung_alamat: '',
                        gedung_fungsi: '',
                        gedung_jumlah_bangunan: 1,
                        gedung_satuan: 'Gedung',
                        gedung_nilai_satuan: 0
                    }];
                }

                // 4. KIB D: Jalan, Irigasi & Jaringan
                if (Array.isArray(spec.jaringan_items) && spec.jaringan_items.length > 0) {
                    this.formData.jaringan_items = spec.jaringan_items.map(j => ({
                        ...j,
                        jaringan_kode_barang: j.jaringan_kode_barang || d.jenis_astap?.kode || '',
                        jaringan_nama_barang: j.jaringan_nama_barang || j.jaringan_nama || j.nama_barang || spec.jaringan_nama_barang || (isEditJaringan ? d.nama_barang : '') || '',
                        jaringan_nilai_satuan: Number(j.jaringan_nilai_satuan || j.jaringan_nilai_fisik || (spec.jaringan_items.length > 0 ? Math.round((d.total_realisasi || kemitraan.nilai_aset || 0) / spec.jaringan_items.length) : 0) || 0),
                        jaringan_jumlah: parseInt(j.jaringan_jumlah || 1),
                        jaringan_satuan: j.jaringan_satuan || (isEditJaringan ? d.satuan : 'Ruas') || 'Ruas',
                        jaringan_is_baru: j.jaringan_is_baru || 'Lama',
                        jaringan_kapitalisasi_tahun_induk: j.jaringan_kapitalisasi_tahun_induk || '',
                        jaringan_konstruksi: j.jaringan_konstruksi || j.konstruksi || spec.konstruksi || 'Aspal / Beton',
                        jaringan_panjang: j.jaringan_panjang ?? (j.jaringan_panjang_km ?? (j.panjang_km ?? (j.panjang ?? (spec.panjang_km ?? (spec.panjang ?? null))))),
                        jaringan_lebar: j.jaringan_lebar ?? (j.jaringan_lebar_m ?? (j.lebar_m ?? (j.lebar ?? (spec.lebar_m ?? (spec.lebar ?? null))))),
                        jaringan_luas: j.jaringan_luas ?? (j.jaringan_luas_m2 ?? (j.luas_m2 ?? (j.luas ?? (spec.luas_m2 ?? (spec.luas ?? null))))),
                        jaringan_bertingkat: j.jaringan_bertingkat || 'Tidak',
                        jaringan_beton: j.jaringan_beton || 'Beton',
                        jaringan_kondisi: j.jaringan_kondisi || j.kondisi || spec.kondisi || 'Baik',
                        jaringan_dokumen_no: j.jaringan_dokumen_no || j.jaringan_dokumen_nomor || j.dokumen_nomor || spec.dokumen_nomor || (kemitraan ? kemitraan.nomor_pks : '') || '',
                        jaringan_dokumen_tgl: j.jaringan_dokumen_tgl || j.jaringan_dokumen_tanggal || spec.dokumen_tgl || (kemitraan ? kemitraan.tanggal_mulai : '') || '',
                        jaringan_status_tanah: j.jaringan_status_tanah || j.status_tanah || spec.status_tanah || 'Tanah Hak Pakai RSUD',
                        jaringan_kode_aset_tanah: j.jaringan_kode_aset_tanah || spec.jaringan_kode_aset_tanah || '',
                        jaringan_alamat: j.jaringan_alamat || j.alamat || d.alamat_barang || '',
                        jaringan_keterangan: j.jaringan_keterangan || j.keterangan || spec.jaringan_keterangan || ''
                    }));
                } else if (isEditJaringan) {
                    this.formData.jaringan_items = [{
                        jaringan_kode_barang: spec.jaringan_kode_barang || d.jenis_astap?.kode || '',
                        jaringan_nama_barang: spec.jaringan_nama_barang || d.nama_barang || '',
                        isFilterOpen: false,
                        searchFilter: '',
                        jaringan_is_baru: spec.jaringan_is_baru || 'Lama',
                        jaringan_kapitalisasi_tahun_induk: spec.jaringan_kapitalisasi_tahun_induk || '',
                        jaringan_konstruksi: spec.jaringan_konstruksi || spec.konstruksi || 'Aspal / Beton',
                        jaringan_panjang: spec.jaringan_panjang ?? (spec.jaringan_panjang_km ?? (spec.panjang_km ?? (spec.panjang ?? null))),
                        jaringan_lebar: spec.jaringan_lebar ?? (spec.jaringan_lebar_m ?? (spec.lebar_m ?? (spec.lebar ?? null))),
                        jaringan_luas: spec.jaringan_luas ?? (spec.jaringan_luas_m2 ?? (spec.luas_m2 ?? (spec.luas ?? null))),
                        jaringan_bertingkat: spec.jaringan_bertingkat || 'Tidak',
                        jaringan_beton: spec.jaringan_beton || 'Beton',
                        jaringan_kondisi: spec.jaringan_kondisi || spec.kondisi || 'Baik',
                        jaringan_dokumen_no: spec.jaringan_dokumen_no || spec.jaringan_dokumen_nomor || spec.dokumen_nomor || (kemitraan ? kemitraan.nomor_pks : '') || '',
                        jaringan_dokumen_tgl: spec.jaringan_dokumen_tgl || spec.jaringan_dokumen_tanggal || spec.dokumen_tgl || (kemitraan ? kemitraan.tanggal_mulai : '') || '',
                        jaringan_status_tanah: spec.jaringan_status_tanah || spec.status_tanah || 'Tanah Hak Pakai RSUD',
                        jaringan_kode_aset_tanah: spec.jaringan_kode_aset_tanah || '',
                        jaringan_alamat: spec.jaringan_alamat || d.alamat_barang || '',
                        jaringan_jumlah: d.jumlah_volume || 1,
                        jaringan_satuan: d.satuan || 'Ruas',
                        jaringan_nilai_satuan: Number(spec.jaringan_nilai_satuan || spec.jaringan_nilai_fisik || d.total_realisasi || kemitraan.nilai_aset || 0),
                        jaringan_keterangan: spec.jaringan_keterangan || ''
                    }];
                } else {
                    this.formData.jaringan_items = [{
                        jaringan_kode_barang: '',
                        jaringan_nama_barang: '',
                        isFilterOpen: false,
                        searchFilter: '',
                        jaringan_is_baru: 'Lama',
                        jaringan_kapitalisasi_tahun_induk: '',
                        jaringan_konstruksi: '',
                        jaringan_panjang: null,
                        jaringan_lebar: null,
                        jaringan_luas: null,
                        jaringan_bertingkat: 'Tidak',
                        jaringan_beton: 'Beton',
                        jaringan_kondisi: 'Baik',
                        jaringan_dokumen_no: '',
                        jaringan_dokumen_tgl: '',
                        jaringan_status_tanah: 'Tanah Hak Pakai RSUD',
                        jaringan_kode_aset_tanah: '',
                        jaringan_alamat: '',
                        jaringan_jumlah: 1,
                        jaringan_satuan: 'Ruas',
                        jaringan_nilai_satuan: 0,
                        jaringan_keterangan: ''
                    }];
                }

                // 5. KIB E: Aset Tetap Lainnya
                if (Array.isArray(spec.lainnya_items) && spec.lainnya_items.length > 0) {
                    this.formData.lainnya_items = spec.lainnya_items.map(l => ({
                        ...l,
                        lainnya_kode_barang: l.lainnya_kode_barang || d.jenis_astap?.kode || '',
                        lainnya_nama_barang: l.lainnya_nama_barang || l.lainnya_judul || l.nama_barang || spec.lainnya_nama_barang || (isEditLainnya ? d.nama_barang : '') || '',
                        lainnya_judul: l.lainnya_judul || l.judul || l.lainnya_judul_pencipta || spec.judul || spec.lainnya_judul || '',
                        lainnya_pencipta: l.lainnya_pencipta || l.pencipta || spec.pencipta || spec.lainnya_pencipta || '',
                        lainnya_spesifikasi: l.lainnya_spesifikasi || l.spesifikasi || spec.spesifikasi || spec.lainnya_spesifikasi || '',
                        lainnya_ukuran: l.lainnya_ukuran || l.ukuran || spec.ukuran || spec.lainnya_ukuran || '',
                        lainnya_bahan: l.lainnya_bahan || l.bahan || spec.bahan || spec.lainnya_bahan || 'Kertas / Kanvas / Lainnya',
                        lainnya_asal_daerah: l.lainnya_asal_daerah || l.asal_daerah || spec.asal_daerah || '',
                        lainnya_no_pabrik: l.lainnya_no_pabrik || l.no_pabrik || spec.no_pabrik || '',
                        lainnya_kondisi: l.lainnya_kondisi || l.kondisi || spec.kondisi || 'Baik',
                        lainnya_keterangan: l.lainnya_keterangan || l.keterangan || spec.keterangan || '',
                        lainnya_nilai_satuan: Number(l.lainnya_nilai_satuan || l.lainnya_nilai_fisik || (spec.lainnya_items.length > 0 ? Math.round((d.total_realisasi || kemitraan.nilai_aset || 0) / spec.lainnya_items.length) : 0) || 0),
                        lainnya_jumlah: parseInt(l.lainnya_jumlah || l.lainnya_jumlah_barang || 1),
                        lainnya_satuan: l.lainnya_satuan || (isEditLainnya ? d.satuan : 'Buah') || 'Buah',
                        is_extracom: (l.is_extracom !== undefined && l.is_extracom !== null) ? Boolean(l.is_extracom) : (l.is_extracomtable !== undefined ? Boolean(l.is_extracomtable) : isAsetExtracom)
                    }));
                } else if (isEditLainnya) {
                    this.formData.lainnya_items = [{
                        lainnya_kode_barang: spec.lainnya_kode_barang || d.jenis_astap?.kode || '',
                        lainnya_nama_barang: spec.lainnya_nama_barang || d.nama_barang || '',
                        isFilterOpen: false,
                        searchFilter: '',
                        lainnya_judul: spec.lainnya_judul || spec.judul || spec.lainnya_judul_pencipta || d.nama_barang || '',
                        lainnya_pencipta: spec.lainnya_pencipta || spec.pencipta || '',
                        lainnya_spesifikasi: spec.lainnya_spesifikasi || spec.spesifikasi || '',
                        lainnya_ukuran: spec.lainnya_ukuran || spec.ukuran || '',
                        lainnya_bahan: spec.lainnya_bahan || spec.bahan || 'Kertas / Kanvas / Lainnya',
                        lainnya_asal_daerah: spec.lainnya_asal_daerah || spec.asal_daerah || '',
                        lainnya_no_pabrik: spec.lainnya_no_pabrik || spec.no_pabrik || '',
                        lainnya_kondisi: spec.lainnya_kondisi || spec.kondisi || 'Baik',
                        lainnya_keterangan: spec.lainnya_keterangan || spec.keterangan || '',
                        is_extracom: isAsetExtracom,
                        lainnya_jumlah_barang: d.jumlah_volume || 1,
                        lainnya_jumlah: d.jumlah_volume || 1,
                        lainnya_satuan: d.satuan || 'Unit',
                        lainnya_nilai_satuan: Number(spec.lainnya_nilai_satuan || spec.lainnya_nilai_fisik || d.total_realisasi || kemitraan.nilai_aset || 0)
                    }];
                } else {
                    this.formData.lainnya_items = [{
                        is_extracom: false,
                        kib_e_type: 'buku',
                        lainnya_kode_barang: '',
                        lainnya_nama_barang: '',
                        isFilterOpen: false,
                        searchFilter: '',
                        lainnya_judul: '',
                        lainnya_pencipta: '',
                        lainnya_spesifikasi: '',
                        lainnya_tahun: null,
                        lainnya_ukuran: '',
                        lainnya_asal_daerah: '',
                        lainnya_bahan: '',
                        lainnya_jenis: '',
                        lainnya_kondisi: 'Baik',
                        lainnya_jumlah: 1,
                        lainnya_satuan: 'Buah',
                        lainnya_nilai_satuan: 0,
                        lainnya_keterangan: ''
                    }];
                }

                // Pastikan konsistensi status extracom pada seluruh repeater item
                if (this.formData.is_extracomtable) {
                    if (this.formData.mesin_items) this.formData.mesin_items.forEach(m => m.is_extracom = true);
                    if (this.formData.lainnya_items) this.formData.lainnya_items.forEach(l => l.is_extracom = true);
                }

                // Rehidrasi Sub-Sub 108
                this.syncCascadingToActiveSkema();
                if (this.formData.jenis_astap_id) {
                    let targetSubSub = this.flat108.find(x => x.id === this.formData.jenis_astap_id);
                    if (!targetSubSub && d.jenis_astap) {
                        targetSubSub = {
                            id: d.jenis_astap.id,
                            kode: d.jenis_astap.kode,
                            nama: d.jenis_astap.nama,
                            jenisKode: '1.5.2',
                            subKode: this.activeSkemaKode
                        };
                        this.flat108.push(targetSubSub);
                    }
                    if (targetSubSub) {
                        this.selectedSubSub = targetSubSub;
                    }
                }

                // Pastikan formData.nama_barang tetap terisi dari d.nama_barang jika kosong
                if (!this.formData.nama_barang && d.nama_barang) {
                    this.formData.nama_barang = d.nama_barang;
                }

                // Sinkronisasikan nama barang ke item fisik lembar aktif
                this.syncNameToActiveItem();

                // Jika mode pemanfaatan BMD terkunci (bukan aset milik RSUD), sinkronisasikan detail fisik
                if (this.tipeKemitraan === 'dimanfaatkan' && !this.isMilikRsud) {
                    this.syncStep3WithLockedObjek();
                }

                this.syncTotalsFromItems();
            },

            // Getter: Deteksi jenis objek aset berdasarkan kode 108 atau nama barang
            get selectedKode108() {
                if (this.selectedSubSub && this.selectedSubSub.kode) return this.selectedSubSub.kode;
                if (this.formData.jenis_astap_id) {
                    const found = this.flat108.find(x => x.id === this.formData.jenis_astap_id);
                    if (found && found.kode) return found.kode;
                }
                return '';
            },

            get selectedObjekType() {
                // 0. Manual override jika pengguna memilih kartu KIB di Langkah 2
                if (this.forcedObjekType) return this.forcedObjekType;

                const kode = this.selectedKode108;
                const nama = ((this.selectedSubSub?.nama || '') + ' ' + (this.formData.nama_barang || '')).toLowerCase();

                // 1. Berdasarkan Kode 108 Permendagri (Prioritas Utama):
                // Akun 1.5.2 Kemitraan: .001 (Tanah), .002 (Mesin/Alat), .003 (Gedung), .004 (Jaringan), .005 (Lainnya)
                if (kode && kode.startsWith('1.5.2')) {
                    if (kode.endsWith('.005')) return 'lainnya';
                    if (kode.endsWith('.002')) return 'mesin';
                    if (kode.endsWith('.003')) return 'gedung';
                    if (kode.endsWith('.004')) return 'jaringan';
                    if (kode.endsWith('.001')) return 'tanah';
                }

                // Akun 1.3 Belanja Modal / Milik RSUD: 1.3.1 (Tanah), 1.3.2 (Mesin), 1.3.3 (Gedung), 1.3.4 (Jaringan), 1.3.5 (Lainnya)
                if (kode) {
                    if (kode.startsWith('1.3.5') || kode.endsWith('.005')) return 'lainnya';
                    if (kode.startsWith('1.3.2') || kode.endsWith('.002')) return 'mesin';
                    if (kode.startsWith('1.3.3') || kode.endsWith('.003')) return 'gedung';
                    if (kode.startsWith('1.3.4') || kode.endsWith('.004')) return 'jaringan';
                    if (kode.startsWith('1.3.1') || kode.endsWith('.001')) return 'tanah';
                }

                // 2. Kategori KIB dari data aset yang diedit (window.editAstapData)
                if (window.editAstapData) {
                    const spec = (typeof window.editAstapData.spesifikasi_json === 'object' && window.editAstapData.spesifikasi_json !== null) 
                        ? window.editAstapData.spesifikasi_json 
                        : (typeof window.editAstapData.spesifikasi_json === 'string' ? (JSON.parse(window.editAstapData.spesifikasi_json) || {}) : {});
                    if (spec.kategori_kib) {
                        const sk = String(spec.kategori_kib).toUpperCase();
                        if (sk.includes('KIB E') || sk.includes('LAINNYA')) return 'lainnya';
                        if (sk.includes('KIB A') || sk.includes('TANAH')) return 'tanah';
                        if (sk.includes('KIB C') || sk.includes('GEDUNG')) return 'gedung';
                        if (sk.includes('KIB D') || sk.includes('JARINGAN')) return 'jaringan';
                        if (sk.includes('KIB B') || sk.includes('MESIN')) return 'mesin';
                    }

                    if (Array.isArray(spec.lainnya_items) && spec.lainnya_items.length > 0 && (!Array.isArray(spec.mesin_items) || spec.mesin_items.every(m => !m.mesin_nama_barang || ['-', '--', '- -'].includes(m.mesin_nama_barang.trim())))) {
                        return 'lainnya';
                    }

                    const cat = (window.editAstapData.category || '').toUpperCase();
                    if (cat.includes('KIB E') || cat === 'E' || cat.includes('LAINNYA')) return 'lainnya';
                    if (cat.includes('KIB A') || cat === 'A' || cat.includes('TANAH')) return 'tanah';
                    if (cat.includes('KIB C') || cat === 'C' || cat.includes('GEDUNG') || cat.includes('BANGUNAN')) return 'gedung';
                    if (cat.includes('KIB D') || cat === 'D' || cat.includes('JARINGAN') || cat.includes('JALAN')) return 'jaringan';
                    if (cat.includes('KIB B') || cat === 'B' || cat.includes('MESIN') || cat.includes('ALAT')) return 'mesin';
                }

                // 3. Berdasarkan kecocokan teks nama
                if (nama.includes('tanah') || nama.includes('lahan') || nama.includes('kavling')) return 'tanah';
                if (nama.includes('gedung') || nama.includes('bangunan') || nama.includes('ruang') || nama.includes('paviliun') || nama.includes('rumah')) return 'gedung';
                if (nama.includes('jalan') || nama.includes('irigasi') || nama.includes('jaringan') || nama.includes('pipa') || nama.includes('saluran') || nama.includes('kabel')) return 'jaringan';
                if (nama.includes('lainnya') || nama.includes('buku') || nama.includes('seni') || nama.includes('hewan') || nama.includes('tanaman')) return 'lainnya';

                // Default jenis kemitraan umum: Peralatan & Mesin (Alat medis / operasional)
                return 'mesin';
            },

            get isTanah() {
                return this.selectedObjekType === 'tanah';
            },

            get isMesin() {
                return this.selectedObjekType === 'mesin';
            },

            get isGedung() {
                return this.selectedObjekType === 'gedung';
            },

            get isJaringan() {
                return this.selectedObjekType === 'jaringan';
            },

            get isLainnya() {
                return this.selectedObjekType === 'lainnya';
            },

            get hasSelected108() {
                return !!(this.selectedSubSub && this.selectedSubSub.kode) || !!this.formData.jenis_astap_id;
            },

            get kibLabel() {
                if (this.isTanah) return 'Tanah (KIB A)';
                if (this.isMesin) return 'Peralatan & Mesin (KIB B)';
                if (this.isGedung) return 'Gedung & Bangunan (KIB C)';
                if (this.isJaringan) return 'Jalan & Jaringan (KIB D)';
                if (this.isLainnya) return 'Aset Tetap Lainnya (KIB E)';
                return 'Spesifikasi Aset';
            },

            get kibStepTitle() {
                return 'Spesifikasi Aset';
            },

            get kibStepSubtitle() {
                return 'Penjelasan Aset (Spesifikasi JSON)';
            },

            getUnitName(id) {
                if (!id) return 'Belum ditentukan';
                const u = (window.dbUnits || []).find(item => String(item.id) === String(id));
                return u ? (u.nama + (u.kode_unit ? ' (' + u.kode_unit + ')' : '')) : ('Unit ID #' + id);
            },

            getSimulatedNibar(idx = 0) {
                const tahun = this.formData.tahun_perolehan || '{{ date('Y') }}';
                const rawKode = this.selectedKode108 || '1.5.2.01.01.01.001';
                const kodeClean = rawKode.replace(/\./g, '');
                const seq = String(idx + 1).padStart(7, '0');
                return `1201351102000000280000${tahun}${kodeClean}${seq}`;
            },

            get simulatedNibar() {
                return this.getSimulatedNibar(0);
            },

            // Getter: Mengecek apakah sheet aktif mendukung multi-item repeater
            get isMultiItemActive() {
                return this.isMesin || this.isTanah || this.isGedung || this.isJaringan || this.isLainnya;
            },

            // Getter: Daftar simulasi NIBAR untuk seluruh unit register aset
            get simulatedRegistersList() {
                const list = [];
                let runningOffset = 0;
                if (this.isMesin && this.formData.mesin_items && this.formData.mesin_items.length > 0) {
                    this.formData.mesin_items.forEach((m, mIdx) => {
                        const qty = Math.max(1, parseInt(m.mesin_jumlah_barang) || 1);
                        for (let q = 0; q < qty; q++) {
                            const subUnitNo = qty > 1 ? ` (Unit #${q + 1})` : '';
                            list.push({
                                unitNo: runningOffset + 1,
                                itemIndex: mIdx,
                                itemName: (m.mesin_nama_barang || this.formData.nama_barang || `Barang #${mIdx + 1}`) + subUnitNo,
                                spec: [m.mesin_merk, m.mesin_type, m.mesin_no_pabrik ? ('SN: ' + m.mesin_no_pabrik) : ''].filter(Boolean).join(' • ') || 'Spesifikasi Standar',
                                kondisi: m.mesin_kondisi || 'Baik',
                                nibar: this.getSimulatedNibar(runningOffset)
                            });
                            runningOffset++;
                        }
                    });
                } else if (this.isTanah && this.formData.tanah_items && this.formData.tanah_items.length > 0) {
                    this.formData.tanah_items.forEach((t, tIdx) => {
                        const qty = Math.max(1, parseInt(t.tanah_jumlah_barang) || 1);
                        for (let q = 0; q < qty; q++) {
                            list.push({
                                unitNo: runningOffset + 1,
                                itemIndex: tIdx,
                                itemName: (t.tanah_nama_barang || this.formData.nama_barang || 'Tanah') + ` (Bidang #${tIdx + 1})`,
                                spec: (t.tanah_luas_m2 ? t.tanah_luas_m2 + ' m²' : '') + (t.tanah_hak ? ' • ' + t.tanah_hak : '') + (t.tanah_sertifikat_no ? ' • Sert: ' + t.tanah_sertifikat_no : ''),
                                kondisi: t.tanah_kondisi || 'Baik',
                                nibar: this.getSimulatedNibar(runningOffset)
                            });
                            runningOffset++;
                        }
                    });
                } else if (this.isGedung && this.formData.gedung_items && this.formData.gedung_items.length > 0) {
                    this.formData.gedung_items.forEach((g, gIdx) => {
                        const qty = Math.max(1, parseInt(g.gedung_jumlah_bangunan) || 1);
                        for (let q = 0; q < qty; q++) {
                            const subGedungNo = qty > 1 ? ` (Bangunan #${q + 1})` : '';
                            list.push({
                                unitNo: runningOffset + 1,
                                itemIndex: gIdx,
                                itemName: (g.gedung_nama_barang || this.formData.nama_barang || `Gedung #${gIdx + 1}`) + subGedungNo,
                                spec: [g.gedung_luas_lantai ? (g.gedung_luas_lantai + ' m²') : '', g.gedung_bertingkat === 'Bertingkat' ? 'Bertingkat' : '', g.gedung_beton].filter(Boolean).join(' • ') || 'Konstruksi Gedung',
                                kondisi: g.gedung_kondisi || 'Baik',
                                nibar: this.getSimulatedNibar(runningOffset)
                            });
                            runningOffset++;
                        }
                    });
                } else if (this.isJaringan && this.formData.jaringan_items && this.formData.jaringan_items.length > 0) {
                    this.formData.jaringan_items.forEach((j, jIdx) => {
                        const qty = Math.max(1, parseInt(j.jaringan_jumlah) || 1);
                        for (let q = 0; q < qty; q++) {
                            const subJarNo = qty > 1 ? ` (Ruas #${q + 1})` : '';
                            list.push({
                                unitNo: runningOffset + 1,
                                itemIndex: jIdx,
                                itemName: (j.jaringan_nama_barang || this.formData.nama_barang || `Ruas Jaringan #${jIdx + 1}`) + subJarNo,
                                spec: [j.jaringan_konstruksi, j.jaringan_luas ? (j.jaringan_luas + ' m²') : (j.jaringan_panjang ? (j.jaringan_panjang + ' M') : '')].filter(Boolean).join(' • ') || 'Fisik Jaringan',
                                kondisi: j.jaringan_kondisi || 'Baik',
                                nibar: this.getSimulatedNibar(runningOffset)
                            });
                            runningOffset++;
                        }
                    });
                } else if (this.isLainnya && this.formData.lainnya_items && this.formData.lainnya_items.length > 0) {
                    this.formData.lainnya_items.forEach((l, lIdx) => {
                        const qty = Math.max(1, parseInt(l.lainnya_jumlah) || 1);
                        for (let q = 0; q < qty; q++) {
                            const subLainNo = qty > 1 ? ` #${q + 1}` : '';
                            const catLabel = l.kib_e_type === 'buku' ? 'Buku' : (l.kib_e_type === 'kesenian' ? 'Seni' : 'Tanaman/Hewan');
                            list.push({
                                unitNo: runningOffset + 1,
                                itemIndex: lIdx,
                                itemName: (l.lainnya_nama_barang || l.lainnya_judul || this.formData.nama_barang || `Item Aset Lainnya #${lIdx + 1}`) + subLainNo,
                                spec: [catLabel, l.lainnya_pencipta || l.lainnya_spesifikasi || l.lainnya_bahan].filter(Boolean).join(' • ') || 'Aset Tetap Lainnya',
                                kondisi: l.lainnya_kondisi || 'Baik',
                                nibar: this.getSimulatedNibar(runningOffset)
                            });
                            runningOffset++;
                        }
                    });
                } else {
                    const totalVol = Math.max(1, parseInt(this.formData.jumlah_volume) || 1);
                    for (let q = 0; q < totalVol; q++) {
                        list.push({
                            unitNo: q + 1,
                            itemIndex: 0,
                            itemName: (this.formData.nama_barang || 'Unit') + (totalVol > 1 ? ` #${q + 1}` : ''),
                            spec: this.formData.satuan || 'Unit',
                            kondisi: this.formData.kondisi || 'Baik',
                            nibar: this.getSimulatedNibar(q)
                        });
                    }
                }
                return list;
            },

            // Setter Global Status Akuntansi (Aset Tetap Reguler vs Ekstrakomtabel)
            setGlobalExtracom(val) {
                const isExtra = Boolean(val);
                this.formData.is_extracomtable = isExtra;
                if (this.formData.mesin_items && Array.isArray(this.formData.mesin_items)) {
                    this.formData.mesin_items.forEach(m => {
                        m.is_extracom = isExtra;
                    });
                }
                if (this.formData.lainnya_items && Array.isArray(this.formData.lainnya_items)) {
                    this.formData.lainnya_items.forEach(l => {
                        l.is_extracom = isExtra;
                    });
                }
                this.syncTotalsFromItems();
            },

            // --- MULTI-ITEM REPEATER PERALATAN & MESIN ---
            addMesinItem() {
                if (!this.formData.mesin_items) {
                    this.formData.mesin_items = [];
                }
                const defaultName = (this.tipeKemitraan === 'dimanfaatkan') 
                    ? (this.formData.objek_aset_terpilih?.nama_barang || '') 
                    : '';
                const defaultKode = (this.tipeKemitraan === 'dimanfaatkan')
                    ? (this.selectedSubSub?.kode || '1.5.2.01.01.01.002')
                    : (this.selectedSubSub?.kode || '');
                this.formData.mesin_items.push({
                    is_extracom: Boolean(this.formData.is_extracomtable),
                    mesin_kode_barang: defaultKode,
                    mesin_nama_barang: defaultName,
                    isFilterOpen: false,
                    searchFilter: '',
                    mesin_merk: '',
                    mesin_type: '',
                    mesin_ukuran: '',
                    mesin_no_pabrik: '',
                    mesin_bahan: '',
                    mesin_tahun_pembuatan: null,
                    mesin_kondisi: 'Baik',
                    mesin_no_rangka: '',
                    mesin_no_mesin: '',
                    mesin_no_bpkb: '',
                    mesin_no_polisi: '',
                    mesin_jumlah_barang: 1,
                    mesin_satuan: 'Unit',
                    mesin_nilai_satuan: 0,
                    mesin_keterangan: ''
                });
                this.syncTotalsFromItems();
            },

            removeMesinItem(idx) {
                if (this.formData.mesin_items && this.formData.mesin_items.length > 1) {
                    this.formData.mesin_items.splice(idx, 1);
                    this.syncTotalsFromItems();
                }
            },

            getMesinSubtotal(item) {
                if (!item) return 0;
                const unitVal = Number(item.mesin_nilai_satuan || item.mesin_nilai_fisik || item.mesin_harga_satuan || 0);
                return (Number(item.mesin_jumlah_barang || 1) * unitVal);
            },

            get totalNilaiMesin() {
                if (this.formData.mesin_items && this.formData.mesin_items.length > 0) {
                    return this.formData.mesin_items.reduce((sum, item) => sum + this.getMesinSubtotal(item), 0);
                }
                return Number(this.formData.total_realisasi || 0);
            },

            get totalVolumeMesin() {
                if (this.formData.mesin_items && this.formData.mesin_items.length > 0) {
                    return this.formData.mesin_items.reduce((sum, item) => sum + (parseInt(item.mesin_jumlah_barang) || 1), 0);
                }
                return parseInt(this.formData.jumlah_volume) || 1;
            },

            // --- MULTI-ITEM REPEATER TANAH ---
            addTanahItem() {
                if (!this.formData.tanah_items) {
                    this.formData.tanah_items = [];
                }
                const defaultName = (this.tipeKemitraan === 'dimanfaatkan') 
                    ? (this.formData.objek_aset_terpilih?.nama_barang || '') 
                    : '';
                const defaultKode = (this.tipeKemitraan === 'dimanfaatkan')
                    ? (this.selectedSubSub?.kode || '1.5.2.01.01.01.001')
                    : (this.selectedSubSub?.kode || '');
                this.formData.tanah_items.push({
                    tanah_kode_barang: defaultKode,
                    tanah_nama_barang: defaultName,
                    isFilterOpen: false,
                    searchFilter: '',
                    tanah_luas_m2: null,
                    tanah_hak: 'Hak Pakai',
                    tanah_sertifikat_no: '',
                    tanah_sertifikat_tgl: '',
                    tanah_penggunaan: '',
                    tanah_kondisi: 'Baik',
                    tanah_batas: '',
                    tanah_alamat: '',
                    tanah_jumlah_barang: 1,
                    tanah_satuan: 'Bidang',
                    tanah_nilai_satuan: 0
                });
                this.syncTotalsFromItems();
            },

            removeTanahItem(idx) {
                if (this.formData.tanah_items && this.formData.tanah_items.length > 1) {
                    this.formData.tanah_items.splice(idx, 1);
                    this.syncTotalsFromItems();
                }
            },

            getTanahSubtotal(item) {
                if (!item) return 0;
                // Untuk aset tanah (KIB A), taksiran nilai wajar adalah nilai per bidang (lump-sum)
                const direct = Number(item.tanah_nilai_satuan || item.tanah_nilai_fisik || 0);
                if (direct > 0) return direct;
                if (this.formData?.tanah_items?.length === 1 && Number(this.formData?.total_realisasi || 0) > 0) {
                    return Number(this.formData.total_realisasi);
                }
                return 0;
            },

            get totalNilaiTanah() {
                if (this.formData.tanah_items && this.formData.tanah_items.length > 0) {
                    return this.formData.tanah_items.reduce((sum, item) => sum + this.getTanahSubtotal(item), 0);
                }
                return Number(this.formData.total_realisasi || 0);
            },

            get totalVolumeTanah() {
                if (this.formData.tanah_items && this.formData.tanah_items.length > 0) {
                    return this.formData.tanah_items.reduce((sum, item) => sum + (parseInt(item.tanah_jumlah_barang) || 1), 0);
                }
                return parseInt(this.formData.jumlah_volume) || 1;
            },

            // --- MULTI-ITEM REPEATER GEDUNG & BANGUNAN ---
            addGedungItem() {
                if (!this.formData.gedung_items) {
                    this.formData.gedung_items = [];
                }
                const defaultName = (this.tipeKemitraan === 'dimanfaatkan') 
                    ? (this.formData.objek_aset_terpilih?.nama_barang || '') 
                    : '';
                const defaultKode = (this.tipeKemitraan === 'dimanfaatkan')
                    ? (this.selectedSubSub?.kode || '1.5.2.01.01.01.003')
                    : (this.selectedSubSub?.kode || '');
                this.formData.gedung_items.push({
                    gedung_kode_barang: defaultKode,
                    gedung_nama_barang: defaultName,
                    gedung_nama_bangunan: defaultName,
                    isFilterOpen: false,
                    searchFilter: '',
                    gedung_is_baru: 'Lama',
                    gedung_kapitalisasi_tahun_induk: '',
                    gedung_luas_lantai: null,
                    gedung_kondisi: 'Baik',
                    gedung_bertingkat: 'Tidak',
                    gedung_beton: 'Beton',
                    gedung_status_tanah: 'Tanah Milik RSUD',
                    gedung_dokumen_no: '',
                    gedung_dokumen_tgl: '',
                    gedung_alamat: '',
                    gedung_fungsi: '',
                    gedung_jumlah_bangunan: 1,
                    gedung_satuan: 'Gedung',
                    gedung_nilai_satuan: 0
                });
                this.syncTotalsFromItems();
            },

            removeGedungItem(idx) {
                if (this.formData.gedung_items && this.formData.gedung_items.length > 1) {
                    this.formData.gedung_items.splice(idx, 1);
                    this.syncTotalsFromItems();
                }
            },

            getGedungSubtotal(item) {
                if (!item) return 0;
                // Untuk aset gedung & bangunan (KIB C), taksiran nilai wajar adalah nilai keseluruhan per bangunan (lump-sum)
                const direct = Number(item.gedung_nilai_satuan || item.gedung_nilai_fisik || 0);
                if (direct > 0) return direct;
                if (this.formData?.gedung_items?.length === 1 && Number(this.formData?.total_realisasi || 0) > 0) {
                    return Number(this.formData.total_realisasi);
                }
                return 0;
            },

            get totalNilaiGedung() {
                if (this.formData.gedung_items && this.formData.gedung_items.length > 0) {
                    return this.formData.gedung_items.reduce((sum, item) => sum + this.getGedungSubtotal(item), 0);
                }
                return Number(this.formData.total_realisasi || 0);
            },

            get totalVolumeGedung() {
                if (this.formData.gedung_items && this.formData.gedung_items.length > 0) {
                    return this.formData.gedung_items.reduce((sum, item) => sum + (parseInt(item.gedung_jumlah_bangunan) || 1), 0);
                }
                return parseInt(this.formData.jumlah_volume) || 1;
            },

            // --- MULTI-ITEM REPEATER JALAN, IRIGASI & JARINGAN ---
            addJaringanItem() {
                if (!this.formData.jaringan_items) {
                    this.formData.jaringan_items = [];
                }
                const defaultName = (this.tipeKemitraan === 'dimanfaatkan') 
                    ? (this.formData.objek_aset_terpilih?.nama_barang || '') 
                    : '';
                const defaultKode = (this.tipeKemitraan === 'dimanfaatkan')
                    ? (this.selectedSubSub?.kode || '1.5.2.01.01.01.004')
                    : (this.selectedSubSub?.kode || '');
                this.formData.jaringan_items.push({
                    jaringan_kode_barang: defaultKode,
                    jaringan_nama_barang: defaultName,
                    isFilterOpen: false,
                    searchFilter: '',
                    jaringan_is_baru: 'Lama',
                    jaringan_kapitalisasi_tahun_induk: '',
                    jaringan_konstruksi: '',
                    jaringan_panjang: null,
                    jaringan_lebar: null,
                    jaringan_luas: null,
                    jaringan_bertingkat: 'Tidak',
                    jaringan_beton: 'Beton',
                    jaringan_kondisi: 'Baik',
                    jaringan_dokumen_no: '',
                    jaringan_dokumen_tgl: '',
                    jaringan_status_tanah: 'Tanah Hak Pakai RSUD',
                    jaringan_kode_aset_tanah: '',
                    jaringan_alamat: '',
                    jaringan_jumlah: 1,
                    jaringan_satuan: 'Ruas',
                    jaringan_nilai_satuan: 0,
                    jaringan_keterangan: ''
                });
                this.syncTotalsFromItems();
            },

            removeJaringanItem(idx) {
                if (this.formData.jaringan_items && this.formData.jaringan_items.length > 1) {
                    this.formData.jaringan_items.splice(idx, 1);
                    this.syncTotalsFromItems();
                }
            },

            getJaringanSubtotal(item) {
                if (!item) return 0;
                // Untuk aset jalan, irigasi & jaringan (KIB D), taksiran nilai wajar adalah nilai keseluruhan per ruas/jaringan (lump-sum)
                const direct = Number(item.jaringan_nilai_satuan || item.jaringan_nilai_fisik || 0);
                if (direct > 0) return direct;
                if (this.formData?.jaringan_items?.length === 1 && Number(this.formData?.total_realisasi || 0) > 0) {
                    return Number(this.formData.total_realisasi);
                }
                return 0;
            },

            get totalNilaiJaringan() {
                if (this.formData.jaringan_items && this.formData.jaringan_items.length > 0) {
                    return this.formData.jaringan_items.reduce((sum, item) => sum + this.getJaringanSubtotal(item), 0);
                }
                return Number(this.formData.total_realisasi || 0);
            },

            get totalVolumeJaringan() {
                if (this.formData.jaringan_items && this.formData.jaringan_items.length > 0) {
                    return this.formData.jaringan_items.reduce((sum, item) => sum + (parseInt(item.jaringan_jumlah) || 1), 0);
                }
                return parseInt(this.formData.jumlah_volume) || 1;
            },

            // --- MULTI-ITEM REPEATER ASET TETAP LAINNYA ---
            addLainnyaItem() {
                if (!this.formData.lainnya_items) {
                    this.formData.lainnya_items = [];
                }
                const defaultName = (this.tipeKemitraan === 'dimanfaatkan') 
                    ? (this.formData.objek_aset_terpilih?.nama_barang || '') 
                    : '';
                const defaultKode = (this.tipeKemitraan === 'dimanfaatkan')
                    ? (this.selectedSubSub?.kode || '1.5.2.01.01.01.005')
                    : (this.selectedSubSub?.kode || '');
                this.formData.lainnya_items.push({
                    is_extracom: Boolean(this.formData.is_extracomtable),
                    kib_e_type: 'buku',
                    lainnya_kode_barang: defaultKode,
                    lainnya_nama_barang: defaultName,
                    isFilterOpen: false,
                    searchFilter: '',
                    lainnya_judul: '',
                    lainnya_pencipta: '',
                    lainnya_spesifikasi: '',
                    lainnya_tahun: null,
                    lainnya_ukuran: '',
                    lainnya_asal_daerah: '',
                    lainnya_bahan: '',
                    lainnya_jenis: '',
                    lainnya_kondisi: 'Baik',
                    lainnya_jumlah: 1,
                    lainnya_satuan: 'Buah',
                    lainnya_nilai_satuan: 0,
                    lainnya_keterangan: ''
                });
                this.syncTotalsFromItems();
            },

            removeLainnyaItem(idx) {
                if (this.formData.lainnya_items && this.formData.lainnya_items.length > 1) {
                    this.formData.lainnya_items.splice(idx, 1);
                    this.syncTotalsFromItems();
                }
            },

            getLainnyaSubtotal(item) {
                if (!item) return 0;
                const unitVal = Number(item.lainnya_nilai_satuan || item.lainnya_nilai_fisik || 0);
                return (Number(item.lainnya_jumlah || item.lainnya_jumlah_barang || 1) * unitVal);
            },

            getKibEPrefix(item) {
                if (!item) return '1.3.5';
                if (item.kib_e_type === 'kesenian') return '1.3.5.02';
                if (item.kib_e_type === 'hewan_tumbuhan') return '1.3.5.03';
                return '1.3.5.01';
            },

            // Helper Live Search 108 untuk Tiap Item Sheet KIB (Max 5 hasil, Zero-Lag)
            filterJenisAstap108(prefix, query, isOpen) {
                if (!isOpen) return [];
                const q = (query || '').toLowerCase().trim();
                const results = [];
                const list = this.flat108 || [];
                const pfx = prefix || '';

                for (let i = 0; i < list.length; i++) {
                    const it = list[i];
                    if (!it || !it.kode || !it.kode.startsWith(pfx)) continue;
                    if (!q || (it.nama && it.nama.toLowerCase().includes(q)) || (it.kode && it.kode.includes(q))) {
                        results.push(it);
                        if (results.length >= 5) break; // Strict 5-item cutoff agar tidak lag!
                    }
                }

                // Fallback jika tidak ada hasil spesifik di sub-prefix (misal 1.3.5.01), cari di parent prefix 1.3.5
                if (results.length === 0 && pfx.length > 5) {
                    const parentPrefix = pfx.substring(0, 5); // '1.3.5'
                    for (let i = 0; i < list.length; i++) {
                        const it = list[i];
                        if (!it || !it.kode || !it.kode.startsWith(parentPrefix)) continue;
                        if (!q || (it.nama && it.nama.toLowerCase().includes(q)) || (it.kode && it.kode.includes(q))) {
                            results.push(it);
                            if (results.length >= 5) break;
                        }
                    }
                }
                return results;
            },

            // Pilih barang 108 dari filter dropdown
            select108ForItem(item, opt, type) {
                if (type === 'tanah') {
                    item.tanah_kode_barang = opt.kode;
                    item.tanah_nama_barang = opt.nama;
                    item.searchFilter = opt.nama;
                } else if (type === 'mesin') {
                    item.mesin_kode_barang = opt.kode;
                    item.mesin_nama_barang = opt.nama;
                    item.searchFilter = opt.nama;
                } else if (type === 'gedung') {
                    item.gedung_kode_barang = opt.kode;
                    item.gedung_nama_barang = opt.nama;
                    item.gedung_nama_bangunan = opt.nama;
                    item.searchFilter = opt.nama;
                } else if (type === 'jaringan') {
                    item.jaringan_kode_barang = opt.kode;
                    item.jaringan_nama_barang = opt.nama;
                    item.searchFilter = opt.nama;
                } else if (type === 'lainnya') {
                    item.lainnya_kode_barang = opt.kode;
                    item.lainnya_nama_barang = opt.nama;
                    if (!item.lainnya_judul && opt.nama) {
                        item.lainnya_judul = opt.nama;
                    }
                    item.searchFilter = opt.nama;
                }
                if (opt && opt.id) {
                    this.formData.jenis_astap_id = opt.id;
                }
                if (opt && opt.kode) {
                    this.formData.jenis_aset_kode = opt.kode;
                }
                if (opt && opt.nama) {
                    this.formData.nama_barang = opt.nama;
                }
                item.isFilterOpen = false;
                this.syncTotalsFromItems();
            },

            selectCustom108ForItem(item, type) {
                if (!item) return;

                let customName = '';
                let defaultPrefix = '1.3';

                if (type === 'tanah') {
                    customName = (item.tanah_nama_barang || '').trim();
                    defaultPrefix = '1.3.1';
                    if (!item.tanah_kode_barang) {
                        item.tanah_kode_barang = (this.formData.jenis_aset_kode && this.formData.jenis_aset_kode.startsWith('1.3.1'))
                            ? this.formData.jenis_aset_kode
                            : (this.activeKodeBarang || defaultPrefix);
                    }
                    item.tanah_nama_barang = customName;
                    item.searchFilter = customName;
                } else if (type === 'mesin') {
                    customName = (item.mesin_nama_barang || '').trim();
                    defaultPrefix = '1.3.2';
                    if (!item.mesin_kode_barang) {
                        item.mesin_kode_barang = (this.formData.jenis_aset_kode && this.formData.jenis_aset_kode.startsWith('1.3.2'))
                            ? this.formData.jenis_aset_kode
                            : (this.activeKodeBarang || defaultPrefix);
                    }
                    item.mesin_nama_barang = customName;
                    item.searchFilter = customName;
                } else if (type === 'gedung') {
                    customName = (item.gedung_nama_barang || '').trim();
                    defaultPrefix = '1.3.3';
                    if (!item.gedung_kode_barang) {
                        item.gedung_kode_barang = (this.formData.jenis_aset_kode && this.formData.jenis_aset_kode.startsWith('1.3.3'))
                            ? this.formData.jenis_aset_kode
                            : (this.activeKodeBarang || defaultPrefix);
                    }
                    item.gedung_nama_barang = customName;
                    item.gedung_nama_bangunan = customName;
                    item.searchFilter = customName;
                } else if (type === 'jaringan') {
                    customName = (item.jaringan_nama_barang || '').trim();
                    defaultPrefix = '1.3.4';
                    if (!item.jaringan_kode_barang) {
                        item.jaringan_kode_barang = (this.formData.jenis_aset_kode && this.formData.jenis_aset_kode.startsWith('1.3.4'))
                            ? this.formData.jenis_aset_kode
                            : (this.activeKodeBarang || defaultPrefix);
                    }
                    item.jaringan_nama_barang = customName;
                    item.searchFilter = customName;
                } else if (type === 'lainnya') {
                    customName = (item.lainnya_nama_barang || '').trim();
                    defaultPrefix = (typeof this.getKibEPrefix === 'function') ? this.getKibEPrefix(item) : '1.3.5';
                    if (!item.lainnya_kode_barang) {
                        item.lainnya_kode_barang = (this.formData.jenis_aset_kode && this.formData.jenis_aset_kode.startsWith('1.3.5'))
                            ? this.formData.jenis_aset_kode
                            : (this.activeKodeBarang || defaultPrefix);
                    }
                    item.lainnya_nama_barang = customName;
                    if (!item.lainnya_judul && customName) {
                        item.lainnya_judul = customName;
                    }
                    item.searchFilter = customName;
                }

                if (customName) {
                    this.formData.nama_barang = customName;
                }
                if (!this.formData.jenis_aset_kode) {
                    this.formData.jenis_aset_kode = defaultPrefix;
                }
                if (!this.formData.jenis_astap_id && Array.isArray(this.flat108)) {
                    const matchObj = this.flat108.find(x => x.kode && x.kode.startsWith(defaultPrefix));
                    if (matchObj && matchObj.id) {
                        this.formData.jenis_astap_id = matchObj.id;
                    }
                }

                item.isFilterOpen = false;
                this.syncTotalsFromItems();
            },

            // Bersihkan pilihan jenis 108 pada item dan buka dropdown rekomendasi
            clearItem108(item, type) {
                if (!item) return;
                if (type === 'tanah') {
                    item.tanah_kode_barang = '';
                    item.tanah_nama_barang = '';
                    item.searchFilter = '';
                } else if (type === 'mesin') {
                    item.mesin_kode_barang = '';
                    item.mesin_nama_barang = '';
                    item.searchFilter = '';
                } else if (type === 'gedung') {
                    item.gedung_kode_barang = '';
                    item.gedung_nama_barang = '';
                    item.gedung_nama_bangunan = '';
                    item.searchFilter = '';
                } else if (type === 'jaringan') {
                    item.jaringan_kode_barang = '';
                    item.jaringan_nama_barang = '';
                    item.searchFilter = '';
                } else if (type === 'lainnya') {
                    item.lainnya_kode_barang = '';
                    item.lainnya_nama_barang = '';
                    item.lainnya_judul = '';
                    item.searchFilter = '';
                }
                item.isFilterOpen = true;
                this.formData.nama_barang = '';
                this.syncTotalsFromItems();
            },

            get totalNilaiLainnya() {
                if (this.formData.lainnya_items && this.formData.lainnya_items.length > 0) {
                    return this.formData.lainnya_items.reduce((sum, item) => sum + this.getLainnyaSubtotal(item), 0);
                }
                return Number(this.formData.total_realisasi || 0);
            },

            get totalVolumeLainnya() {
                if (this.formData.lainnya_items && this.formData.lainnya_items.length > 0) {
                    return this.formData.lainnya_items.reduce((sum, item) => sum + (parseInt(item.lainnya_jumlah) || 1), 0);
                }
                return parseInt(this.formData.jumlah_volume) || 1;
            },

            // Deteksi apakah suatu teks adalah nama jenis/rekening kemitraan (Bukan Nama Fisik Barang)
            isJenisKemitraan(name) {
                if (!name) return false;
                const n = String(name).toLowerCase().trim();
                return n.startsWith('kerja sama pemanfaatan') ||
                       n.startsWith('sewa ') ||
                       n.startsWith('bangun guna serah') ||
                       n.startsWith('bangun serah guna') ||
                       n.startsWith('ksp ') ||
                       n.startsWith('kso ') ||
                       n === 'sewa tanah' ||
                       n === 'sewa peralatan dan mesin' ||
                       n === 'sewa gedung dan bangunan' ||
                       n === 'sewa jalan, irigasi dan jaringan' ||
                       n === 'sewa aset tetap lainnya' ||
                       n === 'kerja sama pemanfaatan tanah' ||
                       n === 'kerja sama pemanfaatan peralatan dan mesin' ||
                       n === 'kerja sama pemanfaatan gedung dan bangunan' ||
                       n === 'kerja sama pemanfaatan jalan, irigasi dan jaringan' ||
                       n === 'kerja sama pemanfaatan aset tetap lainnya';
            },

            // Sinkronisasi Nama Barang Fisik Utama ke Lembar Spesifikasi Sheet Terpilih
            syncNameToActiveItem() {
                // Jangan paksa menyalin nama ke sheet lain jika mode ditambahkan (aset baru mitra mandiri per KIB)
                if (this.tipeKemitraan !== 'dimanfaatkan') return;
                const val = (this.formData.nama_barang || '').trim();
                if (!val) return;

                if (this.isTanah && this.formData.tanah_items) {
                    this.formData.tanah_items.forEach((t) => {
                        if (!t.tanah_nama_barang || this.isJenisKemitraan(t.tanah_nama_barang)) {
                            t.tanah_nama_barang = val;
                        }
                    });
                } else if (this.isMesin && this.formData.mesin_items) {
                    this.formData.mesin_items.forEach((m) => {
                        if (!m.mesin_nama_barang || this.isJenisKemitraan(m.mesin_nama_barang)) {
                            m.mesin_nama_barang = val;
                        }
                    });
                } else if (this.isGedung && this.formData.gedung_items) {
                    this.formData.gedung_items.forEach((g) => {
                        if (!g.gedung_nama_barang || this.isJenisKemitraan(g.gedung_nama_barang)) {
                            g.gedung_nama_barang = val;
                        }
                        if (!g.gedung_nama_bangunan) {
                            g.gedung_nama_bangunan = val;
                        }
                    });
                } else if (this.isJaringan && this.formData.jaringan_items) {
                    this.formData.jaringan_items.forEach((j) => {
                        if (!j.jaringan_nama_barang || this.isJenisKemitraan(j.jaringan_nama_barang)) {
                            j.jaringan_nama_barang = val;
                        }
                    });
                } else if (this.isLainnya && this.formData.lainnya_items) {
                    this.formData.lainnya_items.forEach((l) => {
                        if (!l.lainnya_nama_barang || this.isJenisKemitraan(l.lainnya_nama_barang)) {
                            l.lainnya_nama_barang = val;
                        }
                    });
                }
            },

            // Sinkronisasi total volume, realisasi, dan nama dari repeater ke formData utama
            syncTotalsFromItems() {
                if (this.isMesin) {
                    if (!this.formData.mesin_items || this.formData.mesin_items.length === 0) return;
                    this.formData.jumlah_volume = this.totalVolumeMesin;
                    this.formData.total_realisasi = this.totalNilaiMesin;
                    
                    const first = this.formData.mesin_items[0];
                    if (this.formData.mesin_items.length === 1) {
                        if (first.mesin_nama_barang && !this.isJenisKemitraan(first.mesin_nama_barang)) {
                            this.formData.nama_barang = first.mesin_nama_barang;
                        } else if (!first.mesin_nama_barang) {
                            if (this.tipeKemitraan === 'dimanfaatkan' && this.formData.objek_aset_terpilih?.nama_barang) {
                                first.mesin_nama_barang = this.formData.objek_aset_terpilih.nama_barang;
                                this.formData.nama_barang = this.formData.objek_aset_terpilih.nama_barang;
                            } else {
                                this.formData.nama_barang = '';
                            }
                        }
                        this.formData.satuan = first.mesin_satuan || 'Unit';
                    } else {
                        const names = this.formData.mesin_items.map(m => m.mesin_nama_barang || (m.mesin_merk ? m.mesin_merk + ' ' + m.mesin_type : '')).filter(n => n && !this.isJenisKemitraan(n));
                        const uniqueNames = [...new Set(names)];
                        if (uniqueNames.length > 0) {
                            this.formData.nama_barang = uniqueNames.join(', ');
                        } else {
                            this.formData.nama_barang = '';
                        }
                        this.formData.satuan = 'Unit';
                    }

                    if (first) {
                        this.formData.merk = first.mesin_merk || '';
                        this.formData.type = first.mesin_type || '';
                        this.formData.no_pabrik = first.mesin_no_pabrik || '';
                        this.formData.bahan = first.mesin_bahan || '';
                        this.formData.ukuran = first.mesin_ukuran || '';
                        this.formData.tahun_pembuatan = first.mesin_tahun_pembuatan || null;
                        const mConditions = (this.formData.mesin_items || []).map(m => m.mesin_kondisi || 'Baik');
                        if (mConditions.includes('Rusak Berat')) {
                            this.formData.kondisi = 'Rusak Berat';
                        } else if (mConditions.includes('Kurang Baik')) {
                            this.formData.kondisi = 'Kurang Baik';
                        } else {
                            this.formData.kondisi = first.mesin_kondisi || 'Baik';
                        }
                        this.formData.no_rangka = first.mesin_no_rangka || '';
                        this.formData.no_mesin = first.mesin_no_mesin || '';
                        this.formData.no_bpkb = first.mesin_no_bpkb || '';
                        this.formData.no_polisi = first.mesin_no_polisi || '';
                    }
                } else if (this.isTanah) {
                    if (!this.formData.tanah_items || this.formData.tanah_items.length === 0) return;
                    const first = this.formData.tanah_items[0];
                    if (this.formData.tanah_items.length === 1 && !first.tanah_nilai_satuan && Number(this.formData.total_realisasi || 0) > 0) {
                        first.tanah_nilai_satuan = Number(this.formData.total_realisasi);
                    }
                    this.formData.jumlah_volume = this.totalVolumeTanah;
                    this.formData.total_realisasi = this.totalNilaiTanah;
                    if (this.formData.tanah_items.length === 1) {
                        if (first.tanah_nama_barang && !this.isJenisKemitraan(first.tanah_nama_barang)) {
                            this.formData.nama_barang = first.tanah_nama_barang;
                        } else if (!first.tanah_nama_barang) {
                            if (this.tipeKemitraan === 'dimanfaatkan' && this.formData.objek_aset_terpilih?.nama_barang) {
                                first.tanah_nama_barang = this.formData.objek_aset_terpilih.nama_barang;
                                this.formData.nama_barang = this.formData.objek_aset_terpilih.nama_barang;
                            } else {
                                this.formData.nama_barang = '';
                            }
                        }
                        this.formData.satuan = first.tanah_satuan || 'Bidang';
                    } else {
                        const names = this.formData.tanah_items.map(t => t.tanah_nama_barang).filter(n => n && !this.isJenisKemitraan(n));
                        const uniqueNames = [...new Set(names)];
                        if (uniqueNames.length > 0) {
                            this.formData.nama_barang = uniqueNames.join(', ');
                        } else {
                            this.formData.nama_barang = '';
                        }
                        this.formData.satuan = 'Bidang';
                    }
                    if (first) {
                        this.formData.tanah_luas_m2 = first.tanah_luas_m2;
                        this.formData.tanah_hak = first.tanah_hak;
                        this.formData.tanah_sertifikat_no = first.tanah_sertifikat_no;
                        this.formData.tanah_sertifikat_tgl = first.tanah_sertifikat_tgl;
                        this.formData.tanah_penggunaan = first.tanah_penggunaan;
                        this.formData.tanah_kondisi = first.tanah_kondisi;
                        this.formData.tanah_batas = first.tanah_batas;
                        this.formData.tanah_alamat = first.tanah_alamat;
                        this.formData.kondisi = first.tanah_kondisi;
                    }
                } else if (this.isGedung) {
                    if (!this.formData.gedung_items || this.formData.gedung_items.length === 0) return;
                    this.formData.jumlah_volume = this.totalVolumeGedung;
                    this.formData.total_realisasi = this.totalNilaiGedung;
                    const first = this.formData.gedung_items[0];
                    if (this.formData.gedung_items.length === 1) {
                        if (first.gedung_nama_barang && !this.isJenisKemitraan(first.gedung_nama_barang)) {
                            this.formData.nama_barang = first.gedung_nama_barang;
                        } else if (!first.gedung_nama_barang) {
                            if (this.tipeKemitraan === 'dimanfaatkan' && this.formData.objek_aset_terpilih?.nama_barang) {
                                first.gedung_nama_barang = this.formData.objek_aset_terpilih.nama_barang;
                                first.gedung_nama_bangunan = this.formData.objek_aset_terpilih.nama_barang;
                                this.formData.nama_barang = this.formData.objek_aset_terpilih.nama_barang;
                            } else {
                                this.formData.nama_barang = '';
                            }
                        }
                        this.formData.satuan = first.gedung_satuan || 'Gedung';
                    } else {
                        const names = this.formData.gedung_items.map(g => g.gedung_nama_barang || g.gedung_nama_bangunan).filter(n => n && !this.isJenisKemitraan(n));
                        const uniqueNames = [...new Set(names)];
                        if (uniqueNames.length > 0) {
                            this.formData.nama_barang = uniqueNames.join(', ');
                        } else {
                            this.formData.nama_barang = '';
                        }
                        this.formData.satuan = 'Gedung';
                    }
                    if (first) {
                        this.formData.gedung_luas_lantai = first.gedung_luas_lantai;
                        this.formData.gedung_kondisi = first.gedung_kondisi;
                        this.formData.gedung_bertingkat = first.gedung_bertingkat;
                        this.formData.gedung_beton = first.gedung_beton;
                        this.formData.gedung_status_tanah = first.gedung_status_tanah;
                        this.formData.gedung_dokumen_no = first.gedung_dokumen_no;
                        this.formData.gedung_dokumen_tgl = first.gedung_dokumen_tgl;
                        this.formData.gedung_fungsi = first.gedung_fungsi;
                        this.formData.kondisi = first.gedung_kondisi;
                    }
                } else if (this.isJaringan) {
                    if (!this.formData.jaringan_items || this.formData.jaringan_items.length === 0) return;
                    this.formData.jumlah_volume = this.totalVolumeJaringan;
                    this.formData.total_realisasi = this.totalNilaiJaringan;
                    const first = this.formData.jaringan_items[0];
                    if (this.formData.jaringan_items.length === 1) {
                        if (first.jaringan_nama_barang && !this.isJenisKemitraan(first.jaringan_nama_barang)) {
                            this.formData.nama_barang = first.jaringan_nama_barang;
                        } else if (!first.jaringan_nama_barang) {
                            if (this.tipeKemitraan === 'dimanfaatkan' && this.formData.objek_aset_terpilih?.nama_barang) {
                                first.jaringan_nama_barang = this.formData.objek_aset_terpilih.nama_barang;
                                this.formData.nama_barang = this.formData.objek_aset_terpilih.nama_barang;
                            } else {
                                this.formData.nama_barang = '';
                            }
                        }
                        this.formData.satuan = first.jaringan_satuan || 'Ruas';
                    } else {
                        const names = this.formData.jaringan_items.map(j => j.jaringan_nama_barang).filter(n => n && !this.isJenisKemitraan(n));
                        const uniqueNames = [...new Set(names)];
                        if (uniqueNames.length > 0) {
                            this.formData.nama_barang = uniqueNames.join(', ');
                        } else {
                            this.formData.nama_barang = '';
                        }
                        this.formData.satuan = 'Ruas';
                    }
                    if (first) {
                        this.formData.jaringan_konstruksi = first.jaringan_konstruksi;
                        this.formData.jaringan_panjang = first.jaringan_panjang;
                        this.formData.jaringan_lebar = first.jaringan_lebar;
                        this.formData.jaringan_luas = first.jaringan_luas;
                        this.formData.jaringan_kondisi = first.jaringan_kondisi;
                        this.formData.jaringan_dokumen_no = first.jaringan_dokumen_no;
                        this.formData.jaringan_dokumen_tgl = first.jaringan_dokumen_tgl;
                        this.formData.kondisi = first.jaringan_kondisi;
                    }
                } else if (this.isLainnya) {
                    if (!this.formData.lainnya_items || this.formData.lainnya_items.length === 0) return;
                    this.formData.jumlah_volume = this.totalVolumeLainnya;
                    this.formData.total_realisasi = this.totalNilaiLainnya;
                    const first = this.formData.lainnya_items[0];
                    if (this.formData.lainnya_items.length === 1) {
                        const nLain = first.lainnya_nama_barang || first.lainnya_judul;
                        if (nLain && !this.isJenisKemitraan(nLain)) {
                            this.formData.nama_barang = nLain;
                        } else if (!nLain) {
                            if (this.tipeKemitraan === 'dimanfaatkan' && this.formData.objek_aset_terpilih?.nama_barang) {
                                first.lainnya_nama_barang = this.formData.objek_aset_terpilih.nama_barang;
                                this.formData.nama_barang = this.formData.objek_aset_terpilih.nama_barang;
                            } else {
                                this.formData.nama_barang = '';
                            }
                        }
                        this.formData.satuan = first.lainnya_satuan || 'Buah';
                    } else {
                        const names = this.formData.lainnya_items.map(l => l.lainnya_nama_barang || l.lainnya_judul).filter(n => n && !this.isJenisKemitraan(n));
                        const uniqueNames = [...new Set(names)];
                        if (uniqueNames.length > 0) {
                            this.formData.nama_barang = uniqueNames.join(', ');
                        } else {
                            this.formData.nama_barang = '';
                        }
                        this.formData.satuan = 'Unit';
                    }
                    if (first) {
                        this.formData.kib_e_type = first.kib_e_type;
                        this.formData.lainnya_nama_barang = first.lainnya_nama_barang;
                        if (!first.lainnya_judul && first.lainnya_nama_barang) {
                            first.lainnya_judul = first.lainnya_nama_barang;
                        }
                        this.formData.lainnya_judul = first.lainnya_judul || first.lainnya_nama_barang || this.formData.nama_barang || '';
                        this.formData.lainnya_pencipta = first.lainnya_pencipta;
                        this.formData.lainnya_spesifikasi = first.lainnya_spesifikasi;
                        this.formData.lainnya_tahun = first.lainnya_tahun;
                        this.formData.lainnya_ukuran = first.lainnya_ukuran;
                        this.formData.lainnya_asal_daerah = first.lainnya_asal_daerah;
                        this.formData.lainnya_bahan = first.lainnya_bahan;
                        const lConditions = (this.formData.lainnya_items || []).map(l => l.lainnya_kondisi || 'Baik');
                        if (lConditions.includes('Rusak Berat')) {
                            this.formData.kondisi = 'Rusak Berat';
                        } else if (lConditions.includes('Kurang Baik')) {
                            this.formData.kondisi = 'Kurang Baik';
                        } else {
                            this.formData.kondisi = first.lainnya_kondisi || 'Baik';
                        }
                        this.formData.lainnya_kondisi = this.formData.kondisi;
                    }
                }
            },

            // Getter: Kode sub-rincian akun 1.5.2 berdasarkan skema kemitraan aktif di Langkah 1
            get activeSkemaKode() {
                const skema = (this.formData.skema_kemitraan || 'Sewa').toUpperCase();
                if (skema.includes('KSP')) return '1.5.2.01.01.02';
                if (skema.includes('BGS') || skema.includes('BSG')) return '1.5.2.01.01.03';
                if (skema.includes('KSPI') || skema.includes('KSO')) return '1.5.2.01.01.04';
                return '1.5.2.01.01.01'; // Default Sewa
            },

            // Getter: Label nama skema aktif
            get activeSkemaLabel() {
                const code = this.activeSkemaKode;
                if (code === '1.5.2.01.01.02') return 'KSP (Kerja Sama Pemanfaatan)';
                if (code === '1.5.2.01.01.03') return 'BGS / BSG (Bangun Guna / Serah Guna)';
                if (code === '1.5.2.01.01.04') return 'KSPI (Penyediaan Infrastruktur)';
                return 'Sewa (Sewa Barang / Alat)';
            },

            // Getter: Daftar 5 Sub-Sub Rincian Objek Permendagri 108 sesuai skema aktif
            get currentSubSubRecommendations() {
                if (this.isMilikRsud) {
                    return [
                        { id: 'kib_a', type: 'tanah', kode: '1.3.1 (KIB A)', nama: 'Tanah', deskripsi: 'Tanah & Lahan Milik RSUD', icon: '🌾' },
                        { id: 'kib_b', type: 'mesin', kode: '1.3.2 (KIB B)', nama: 'Peralatan & Mesin', deskripsi: 'Alat Medis, Operasional & Kendaraan', icon: '⚙️' },
                        { id: 'kib_c', type: 'gedung', kode: '1.3.3 (KIB C)', nama: 'Gedung & Bangunan', deskripsi: 'Bangunan Gedung, Ruang & Paviliun', icon: '🏢' },
                        { id: 'kib_d', type: 'jaringan', kode: '1.3.4 (KIB D)', nama: 'Jalan, Irigasi & Jaringan', deskripsi: 'Instalasi Air, Listrik, Gas & Jaringan', icon: '🛣️' },
                        { id: 'kib_e', type: 'lainnya', kode: '1.3.5 (KIB E)', nama: 'Aset Tetap Lainnya', deskripsi: 'Buku, Kesenian, Koleksi & Lainnya', icon: '📦' }
                    ];
                }

                const prefix = this.activeSkemaKode;
                let items = this.flat108.filter(it => it.kode && it.kode.startsWith(prefix));
                
                // Fallback otomatis jika data master flat108 belum termuat
                if (!items || items.length === 0) {
                    const fallbackData = {
                        '1.5.2.01.01.01': [
                            { id: 14972, kode: '1.5.2.01.01.01.001', nama: 'Sewa Tanah' },
                            { id: 14973, kode: '1.5.2.01.01.01.002', nama: 'Sewa Peralatan dan Mesin' },
                            { id: 14974, kode: '1.5.2.01.01.01.003', nama: 'Sewa Gedung dan Bangunan' },
                            // BUG-11 FIX: typo 'Jalam' → 'Jalan'
                            { id: 14975, kode: '1.5.2.01.01.01.004', nama: 'Sewa Jalan, Irigasi dan Jaringan' },
                            { id: 14976, kode: '1.5.2.01.01.01.005', nama: 'Sewa Aset Tetap lainnya' }
                        ],
                        '1.5.2.01.01.02': [
                            { id: 14977, kode: '1.5.2.01.01.02.001', nama: 'Kerja Sama Pemanfaatan Tanah' },
                            { id: 14978, kode: '1.5.2.01.01.02.002', nama: 'Kerja Sama Pemanfaatan Peralatan dan Mesin' },
                            { id: 14979, kode: '1.5.2.01.01.02.003', nama: 'Kerja Sama Pemanfaatan Gedung dan Bangunan' },
                            { id: 14980, kode: '1.5.2.01.01.02.004', nama: 'Kerja Sama Pemanfaatan Jalan, Irigasi dan Jaringan' },
                            { id: 14981, kode: '1.5.2.01.01.02.005', nama: 'Kerja Sama Pemanfaatan Aset Tetap Lainnya' }
                        ],
                        '1.5.2.01.01.03': [
                            { id: 14982, kode: '1.5.2.01.01.03.001', nama: 'Bangun Guna Serah/Bangun Serah Guna (BGS/BSG) Tanah' },
                            { id: 14983, kode: '1.5.2.01.01.03.002', nama: 'Bangun Serah Guna (BSG) Peralatan dan Mesin' },
                            { id: 14984, kode: '1.5.2.01.01.03.003', nama: 'Bangun Serah Guna (BSG) Gedung dan Bangunan' },
                            { id: 14985, kode: '1.5.2.01.01.03.004', nama: 'Bangun Serah Guna (BSG) Jalan, Irigasi dan Jaringan' },
                            { id: 14986, kode: '1.5.2.01.01.03.005', nama: 'Bangun Serah Guna (BSG) Aset Tetap Lainnya' }
                        ],
                        '1.5.2.01.01.04': [
                            { id: 14987, kode: '1.5.2.01.01.04.001', nama: 'Kerja Sama Penyediaan Infrastruktur Tanah' },
                            { id: 14988, kode: '1.5.2.01.01.04.002', nama: 'Kerja Sama Penyediaan Infrastruktur Peralatan dan Mesin' },
                            { id: 14989, kode: '1.5.2.01.01.04.003', nama: 'Kerja Sama Penyediaan Infrastruktur Bangunan dan Gedung' },
                            { id: 14990, kode: '1.5.2.01.01.04.004', nama: 'Kerja Sama Penyediaan Infrastruktur Jalan, Irigasi dan Jaringan' },
                            { id: 14991, kode: '1.5.2.01.01.04.005', nama: 'Kerja Sama Penyediaan Infrastruktur Aset Tetap Lainnya' }
                        ]
                    };
                    items = (fallbackData[prefix] || []).map(f => ({
                        ...f,
                        jenisKode: '1.5.2',
                        subKode: prefix
                    }));
                }

                return items.sort((a, b) => a.kode.localeCompare(b.kode));
            },

            // Getter: Mendeteksi kategori KIB aset yang dimanfaatkan mitra (dari Objek BMD Langkah 1 atau Mode Reklas/Edit)
            get lockedKibFromData() {
                if (this.isMilikRsud) return null; // Jika aset sudah Milik RSUD, jangan kunci KIB (bebas ubah/pilih)
                if (this.tipeKemitraan !== 'dimanfaatkan') return null;

                // 1. Cek dari Objek BMD terpilih di Langkah 1
                const obj = this.formData.objek_aset_terpilih;
                if (obj) {
                    if (obj.kib) {
                        const k = String(obj.kib).toUpperCase();
                        if (k.includes('A')) return 'A';
                        if (k.includes('B')) return 'B';
                        if (k.includes('C')) return 'C';
                        if (k.includes('D')) return 'D';
                        if (k.includes('E')) return 'E';
                    }
                    if (obj.kode_108) {
                        const c = String(obj.kode_108).trim();
                        if (c.startsWith('1.3.1') || c.endsWith('.001')) return 'A';
                        if (c.startsWith('1.3.2') || c.endsWith('.002')) return 'B';
                        if (c.startsWith('1.3.3') || c.endsWith('.003')) return 'C';
                        if (c.startsWith('1.3.4') || c.endsWith('.004')) return 'D';
                        if (c.startsWith('1.3.5') || c.endsWith('.005')) return 'E';
                    }
                }

                // 2. Cek dari data Mode Edit / Reklas (window.editAstapData)
                if (window.editAstapData) {
                    const d = window.editAstapData;
                    const spec = (typeof d.spesifikasi_json === 'object' && d.spesifikasi_json !== null) 
                        ? d.spesifikasi_json 
                        : (typeof d.spesifikasi_json === 'string' ? (JSON.parse(d.spesifikasi_json) || {}) : {});
                    
                    if (spec.kategori_kib) {
                        const sk = String(spec.kategori_kib).toUpperCase();
                        if (sk.includes('KIB A') || sk.includes('TANAH')) return 'A';
                        if (sk.includes('KIB B') || sk.includes('MESIN')) return 'B';
                        if (sk.includes('KIB C') || sk.includes('GEDUNG')) return 'C';
                        if (sk.includes('KIB D') || sk.includes('JARINGAN')) return 'D';
                        if (sk.includes('KIB E') || sk.includes('LAINNYA')) return 'E';
                    }
                    if (d.jenis_astap?.sub_sub_rincian_objek || d.jenis_astap?.kode) {
                        const kd = String(d.jenis_astap.sub_sub_rincian_objek || d.jenis_astap.kode).trim();
                        if (kd.startsWith('1.3.1') || kd.endsWith('.001')) return 'A';
                        if (kd.startsWith('1.3.2') || kd.endsWith('.002')) return 'B';
                        if (kd.startsWith('1.3.3') || kd.endsWith('.003')) return 'C';
                        if (kd.startsWith('1.3.4') || kd.endsWith('.004')) return 'D';
                        if (kd.startsWith('1.3.5') || kd.endsWith('.005')) return 'E';
                    }
                }

                return null;
            },

            // Cek apakah kartu sub-sub tertentu terkunci (disabled) karena tidak cocok dengan KIB aset yang dimanfaatkan
            isSubSubCardLocked(item) {
                if (this.isMilikRsud) return false; // Aset milik RSUD bebas ubah klasifikasi 108
                if (!this.isKibLockActive) return false;
                if (this.tipeKemitraan !== 'dimanfaatkan') return false;
                const lockedKib = this.lockedKibFromData;
                if (!lockedKib) return false;
                const kibMap = { '001': 'A', '002': 'B', '003': 'C', '004': 'D', '005': 'E' };
                const suffix = (item?.kode || '').slice(-3);
                const itemKib = kibMap[suffix];
                return itemKib ? (itemKib !== lockedKib) : false;
            },

            // Auto-select kartu yang cocok dengan KIB aset yang dimanfaatkan
            autoSelectLockedSubSub() {
                if (this.isMilikRsud) return;
                if (!this.isKibLockActive) return;
                if (this.tipeKemitraan !== 'dimanfaatkan') return;
                const lockedKib = this.lockedKibFromData;
                if (!lockedKib || !this.currentSubSubRecommendations) return;
                const kibMap = { 'A': '001', 'B': '002', 'C': '003', 'D': '004', 'E': '005' };
                const targetSuffix = kibMap[lockedKib];
                if (!targetSuffix) return;
                const matchingItem = this.currentSubSubRecommendations.find(it => (it.kode || '').endsWith('.' + targetSuffix));
                if (matchingItem) {
                    if (!this.selectedSubSub || !(this.selectedSubSub.kode || '').endsWith('.' + targetSuffix)) {
                        this.selectSubSubItem(matchingItem);
                    }
                }
            },

            // Sinkronisasi data aset BMD terkunci ke sheet fisik Langkah 3
            syncStep3WithLockedObjek() {
                if (this.isMilikRsud) return;
                if (this.tipeKemitraan !== 'dimanfaatkan') return;
                const obj = this.formData.objek_aset_terpilih;
                const subSubKode = this.selectedSubSub?.kode;
                const objNama = (obj?.nama_barang && !this.isJenisKemitraan(obj.nama_barang)) ? obj.nama_barang : (this.formData.nama_barang && !this.isJenisKemitraan(this.formData.nama_barang) ? this.formData.nama_barang : '');

                if (objNama) {
                    this.formData.nama_barang = objNama;
                }

                if (this.isTanah && this.formData.tanah_items && this.formData.tanah_items.length > 0) {
                    this.formData.tanah_items.forEach((t) => {
                        if (subSubKode) t.tanah_kode_barang = subSubKode;
                        if (objNama) t.tanah_nama_barang = objNama;
                        if (obj?.luas && !t.tanah_luas_m2) t.tanah_luas_m2 = parseFloat(obj.luas) || obj.luas;
                        if (obj?.sertifikat && !t.tanah_sertifikat_no) t.tanah_sertifikat_no = obj.sertifikat;
                        if (obj?.alamat_barang && !t.tanah_alamat) t.tanah_alamat = obj.alamat_barang;
                        if ((obj?.penggunaan || obj?.spesifikasi_json?.penggunaan) && !t.tanah_penggunaan) {
                            t.tanah_penggunaan = obj.penggunaan || obj.spesifikasi_json.penggunaan;
                        }
                        if ((obj?.batas_wilayah || obj?.spesifikasi_json?.batas_wilayah) && !t.tanah_batas) {
                            t.tanah_batas = obj.batas_wilayah || obj.spesifikasi_json.batas_wilayah;
                        }
                    });
                } else if (this.isGedung && this.formData.gedung_items && this.formData.gedung_items.length > 0) {
                    this.formData.gedung_items.forEach((g) => {
                        if (subSubKode) g.gedung_kode_barang = subSubKode;
                        if (objNama) {
                            g.gedung_nama_barang = objNama;
                            g.gedung_nama_bangunan = objNama;
                        }
                        if (obj?.luas && !g.gedung_luas_lantai_m2) g.gedung_luas_lantai_m2 = parseFloat(obj.luas) || obj.luas;
                        if (obj?.alamat_barang && !g.gedung_lokasi) g.gedung_lokasi = obj.alamat_barang;
                    });
                } else if (this.isMesin && this.formData.mesin_items && this.formData.mesin_items.length > 0) {
                    this.formData.mesin_items.forEach((m) => {
                        if (subSubKode) m.mesin_kode_barang = subSubKode;
                        if (objNama) m.mesin_nama_barang = objNama;
                        if (obj?.merk && !m.merk) m.merk = obj.merk;
                    });
                } else if (this.isJaringan && this.formData.jaringan_items && this.formData.jaringan_items.length > 0) {
                    this.formData.jaringan_items.forEach((j) => {
                        if (subSubKode) j.jaringan_kode_barang = subSubKode;
                        if (objNama) j.jaringan_nama_barang = objNama;
                        if (obj?.luas && !j.jaringan_luas_m2) j.jaringan_luas_m2 = parseFloat(obj.luas) || obj.luas;
                        if (obj?.alamat_barang && !j.jaringan_lokasi) j.jaringan_lokasi = obj.alamat_barang;
                    });
                } else if (this.isLainnya && this.formData.lainnya_items && this.formData.lainnya_items.length > 0) {
                    this.formData.lainnya_items.forEach((l) => {
                        if (subSubKode) l.lainnya_kode_barang = subSubKode;
                        if (objNama) l.lainnya_nama_barang = objNama;
                    });
                }
            },

            // Helper Icon per Kategori Objek
            getSubSubIcon(kode) {
                if (!kode) return '📦';
                if (kode.includes('1.3.1') || (kode.startsWith('1.5.2') && kode.endsWith('.001'))) return '🏞️'; // Tanah
                if (kode.includes('1.3.2') || (kode.startsWith('1.5.2') && kode.endsWith('.002'))) return '⚙️'; // Peralatan dan Mesin
                if (kode.includes('1.3.3') || (kode.startsWith('1.5.2') && kode.endsWith('.003'))) return '🏢'; // Gedung dan Bangunan
                if (kode.includes('1.3.4') || (kode.startsWith('1.5.2') && kode.endsWith('.004'))) return '🌐'; // Jalan, Irigasi dan Jaringan
                if (kode.includes('1.3.5') || (kode.startsWith('1.5.2') && kode.endsWith('.005'))) return '📦'; // Aset Tetap Lainnya
                return '📑';
            },

            // Helper Nama Pendek Objek
            getSubSubShortLabel(kode, rawNama) {
                if (!kode) return rawNama || 'Objek Aset';
                if (kode.includes('1.3.1') || (kode.startsWith('1.5.2') && kode.endsWith('.001'))) return 'Tanah';
                if (kode.includes('1.3.2') || (kode.startsWith('1.5.2') && kode.endsWith('.002'))) return 'Peralatan & Mesin';
                if (kode.includes('1.3.3') || (kode.startsWith('1.5.2') && kode.endsWith('.003'))) return 'Gedung & Bangunan';
                if (kode.includes('1.3.4') || (kode.startsWith('1.5.2') && kode.endsWith('.004'))) return 'Jalan, Irigasi & Jaringan';
                if (kode.includes('1.3.5') || (kode.startsWith('1.5.2') && kode.endsWith('.005'))) return 'Aset Tetap Lainnya';
                return rawNama;
            },

            // Helper: Cek apakah kartu objek / KIB sedang terpilih
            isSubSubSelected(item) {
                if (!item) return false;
                if (this.isMilikRsud) {
                    return this.selectedObjekType === item.type;
                }
                return this.selectedSubSub?.id === item.id || (this.selectedSubSub?.kode && this.selectedSubSub.kode === item.kode);
            },

            // Ganti Skema Kemitraan dari Langkah 2
            setSkemaFromStep2(skemaName) {
                this.formData.skema_kemitraan = skemaName;
                this.syncCascadingToActiveSkema();
                this.showToast('Skema Diganti', `Menampilkan 5 sub-sub rincian untuk ${skemaName}`, 'info');
            },

            // Klik salah satu kartu Sub-Sub Rincian Objek
            selectSubSubItem(item) {
                if (this.isSubSubCardLocked(item)) {
                    this.showToast('Objek Terkunci', `Kategori ini terkunci karena data aset yang dimanfaatkan adalah KIB ${this.lockedKibFromData}.`, 'warning');
                    return;
                }
                if (this.isMilikRsud) {
                    this.forcedObjekType = item.type;
                    this.showToast('Kategori Objek Terpilih', `Menampilkan formulir klasifikasi KIB untuk ${item.nama}`, 'success');
                    this.syncTotalsFromItems();
                    return;
                }
                this.selectFromSearch(item);
            },

            // Sinkronisasi dropdown cascading ke akun 1.5.2 dan sub-rincian skema aktif
            syncCascadingToActiveSkema() {
                const subKode = this.activeSkemaKode;
                const jIdx = this.master108.findIndex(j => j.kode === '1.5.2');
                if (jIdx !== -1) {
                    this.selectedJenisIdx = jIdx;
                    this.currentSubList = this.master108[jIdx].subs || [];
                    const sIdx = this.currentSubList.findIndex(s => s.kode === subKode);
                    if (sIdx !== -1) {
                        this.selectedSubIdx = sIdx;
                        this.currentSubSubList = this.currentSubList[sIdx].subSubs || [];
                    }
                }
            },

            // Live Search 108
            performSearch108() {
                const q = (this.search108 || '').trim().toLowerCase();
                if (!q || q.length < 2) {
                    this.searchResults108 = [];
                    return;
                }
                this.searchResults108 = this.flat108.filter(it => 
                    it.kode.toLowerCase().includes(q) || it.nama.toLowerCase().includes(q)
                ).slice(0, 15);
            },

            selectFromSearch(item) {
                const prevNama = this.formData.nama_barang || '';
                this.selectedSubSub = item;
                this.formData.jenis_astap_id = item.id;
                
                const kode = item.kode || '';
                const nama = (item.nama || '').toLowerCase();

                // Deteksi tipe objek yang baru dipilih (tanah, mesin, gedung, jaringan, lainnya)
                let targetType = 'mesin';
                if (kode.endsWith('.001') || kode.startsWith('1.3.1') || nama.includes('tanah') || nama.includes('lahan') || nama.includes('kavling')) {
                    targetType = 'tanah';
                } else if (kode.endsWith('.002') || kode.startsWith('1.3.2') || nama.includes('peralatan') || nama.includes('mesin') || nama.includes('alat') || nama.includes('medis')) {
                    targetType = 'mesin';
                } else if (kode.endsWith('.003') || kode.startsWith('1.3.3') || nama.includes('gedung') || nama.includes('bangunan') || nama.includes('ruang') || nama.includes('rumah')) {
                    targetType = 'gedung';
                } else if (kode.endsWith('.004') || kode.startsWith('1.3.4') || nama.includes('jalan') || nama.includes('irigasi') || nama.includes('jaringan') || nama.includes('pipa')) {
                    targetType = 'jaringan';
                } else if (kode.endsWith('.005') || kode.startsWith('1.3.5') || nama.includes('lainnya') || nama.includes('buku') || nama.includes('hewan')) {
                    targetType = 'lainnya';
                }

                this.forcedObjekType = targetType;

                // JANGAN menimpa nama_barang dengan nama akun/jenis kemitraan (item.nama)!
                // Pertahankan nama barang fisik yang diinput user, atau wariskan dari nama objek BMD jika mode dimanfaatkan
                if (this.tipeKemitraan === 'dimanfaatkan') {
                    if (!this.formData.nama_barang || this.isJenisKemitraan(this.formData.nama_barang)) {
                        const objNama = this.formData.objek_aset_terpilih?.nama_barang;
                        if (objNama && !this.isJenisKemitraan(objNama)) {
                            this.formData.nama_barang = objNama;
                        } else {
                            this.formData.nama_barang = '';
                        }
                    }
                } else {
                    // Mode 'ditambahkan': Sinkronkan nama_barang dengan data yang tersimpan di sheet kategori aktif (targetType).
                    // Jika kategori ini belum pernah diisi, kosongkan agar sheet baru tidak mewarisi nama dari sheet lain!
                    let activeCategoryName = '';
                    if (targetType === 'tanah') {
                        const tNames = (this.formData.tanah_items || []).map(t => t.tanah_nama_barang).filter(n => n && !this.isJenisKemitraan(n));
                        activeCategoryName = [...new Set(tNames)].join(', ');
                    } else if (targetType === 'mesin') {
                        const mNames = (this.formData.mesin_items || []).map(m => m.mesin_nama_barang || (m.mesin_merk ? m.mesin_merk + ' ' + m.mesin_type : '')).filter(n => n && !this.isJenisKemitraan(n));
                        activeCategoryName = [...new Set(mNames)].join(', ');
                    } else if (targetType === 'gedung') {
                        const gNames = (this.formData.gedung_items || []).map(g => g.gedung_nama_barang || g.gedung_nama_bangunan).filter(n => n && !this.isJenisKemitraan(n));
                        activeCategoryName = [...new Set(gNames)].join(', ');
                    } else if (targetType === 'jaringan') {
                        const jNames = (this.formData.jaringan_items || []).map(j => j.jaringan_nama_barang).filter(n => n && !this.isJenisKemitraan(n));
                        activeCategoryName = [...new Set(jNames)].join(', ');
                    } else if (targetType === 'lainnya') {
                        const lNames = (this.formData.lainnya_items || []).map(l => l.lainnya_nama_barang || l.lainnya_judul).filter(n => n && !this.isJenisKemitraan(n));
                        activeCategoryName = [...new Set(lNames)].join(', ');
                    }

                    this.formData.nama_barang = activeCategoryName;
                }

                // Reset status extracom jika memilih objek yang tidak mengizinkan extracom (Tanah, Gedung, Jaringan)
                if (targetType === 'tanah' || targetType === 'gedung' || targetType === 'jaringan') {
                    this.formData.is_extracomtable = false;
                    if (this.formData.mesin_items) this.formData.mesin_items.forEach(m => m.is_extracom = false);
                    if (this.formData.lainnya_items) this.formData.lainnya_items.forEach(l => l.is_extracom = false);
                }

                this.search108 = '';
                this.searchResults108 = [];

                // Sinkronkan dropdown cascading
                if (item.jenisKode && this.master108) {
                    const jIdx = this.master108.findIndex(j => j.kode === item.jenisKode);
                    if (jIdx !== -1) {
                        this.selectedJenisIdx = jIdx;
                        this.currentSubList = this.master108[jIdx].subs || [];
                        if (item.subKode) {
                            const sIdx = this.currentSubList.findIndex(s => s.kode === item.subKode);
                            if (sIdx !== -1) {
                                this.selectedSubIdx = sIdx;
                                this.currentSubSubList = this.currentSubList[sIdx].subSubs || [];
                            }
                        }
                    }
                }

                // Sinkronkan skema bentuk kemitraan di Langkah 1 sesuai kode akun 1.5.2
                if (item.kode) {
                    if (item.kode.startsWith('1.5.2.01.01.01')) {
                        this.formData.skema_kemitraan = 'Sewa';
                    } else if (item.kode.startsWith('1.5.2.01.01.02')) {
                        this.formData.skema_kemitraan = 'KSP';
                    } else if (item.kode.startsWith('1.5.2.01.01.03')) {
                        this.formData.skema_kemitraan = 'BGS/BSG';
                    } else if (item.kode.startsWith('1.5.2.01.01.04')) {
                        this.formData.skema_kemitraan = 'KSPI';
                    }

                    // Khusus mode dimanfaatkan: kunci kode 108 di item sheet KIB ke akun 1.5.2 objek terpilih
                    if (this.tipeKemitraan === 'dimanfaatkan') {
                        if (targetType === 'tanah' && this.formData.tanah_items?.[0]) {
                            this.formData.tanah_items[0].tanah_kode_barang = item.kode;
                            if (this.formData.nama_barang && !this.formData.tanah_items[0].tanah_nama_barang) {
                                this.formData.tanah_items[0].tanah_nama_barang = this.formData.nama_barang;
                            }
                        } else if (targetType === 'mesin' && this.formData.mesin_items?.[0]) {
                            this.formData.mesin_items[0].mesin_kode_barang = item.kode;
                            if (this.formData.nama_barang && !this.formData.mesin_items[0].mesin_nama_barang) {
                                this.formData.mesin_items[0].mesin_nama_barang = this.formData.nama_barang;
                            }
                        } else if (targetType === 'gedung' && this.formData.gedung_items?.[0]) {
                            this.formData.gedung_items[0].gedung_kode_barang = item.kode;
                            if (this.formData.nama_barang && !this.formData.gedung_items[0].gedung_nama_barang) {
                                this.formData.gedung_items[0].gedung_nama_barang = this.formData.nama_barang;
                                this.formData.gedung_items[0].gedung_nama_bangunan = this.formData.nama_barang;
                            }
                        } else if (targetType === 'jaringan' && this.formData.jaringan_items?.[0]) {
                            this.formData.jaringan_items[0].jaringan_kode_barang = item.kode;
                            if (this.formData.nama_barang && !this.formData.jaringan_items[0].jaringan_nama_barang) {
                                this.formData.jaringan_items[0].jaringan_nama_barang = this.formData.nama_barang;
                            }
                        } else if (targetType === 'lainnya' && this.formData.lainnya_items?.[0]) {
                            this.formData.lainnya_items[0].lainnya_kode_barang = item.kode;
                            if (this.formData.nama_barang && !this.formData.lainnya_items[0].lainnya_nama_barang) {
                                this.formData.lainnya_items[0].lainnya_nama_barang = this.formData.nama_barang;
                            }
                        }
                    }
                }

                // BUG-12 FIX: hapus redundant syncTotalsFromItems — nextTick saja sudah cukup
                this.$nextTick(() => {
                    this.syncTotalsFromItems();
                });

                this.showToast('Klasifikasi Terpilih', `${item.kode} • ${item.nama}`, 'info');
            },

            // Quick select shortcut Akun 1.5.2 (Sesuai Permendagri 108 Gambar 2 & 3)
            quickSelectKemitraan(subKode) {
                if (subKode === '1.5.2.01.01.01') {
                    this.setSkemaFromStep2('Sewa');
                } else if (subKode === '1.5.2.01.01.02') {
                    this.setSkemaFromStep2('KSP');
                } else if (subKode === '1.5.2.01.01.03') {
                    this.setSkemaFromStep2('BGS/BSG');
                } else if (subKode === '1.5.2.01.01.04') {
                    this.setSkemaFromStep2('KSPI');
                }
            },

            onJenisChange() {
                if (this.selectedJenisIdx === '') {
                    this.currentSubList = [];
                    this.currentSubSubList = [];
                    this.selectedSubIdx = '';
                    return;
                }
                this.currentSubList = this.master108[this.selectedJenisIdx]?.subs || [];
                this.currentSubSubList = [];
                this.selectedSubIdx = '';
            },

            onSubChange() {
                if (this.selectedSubIdx === '') {
                    this.currentSubSubList = [];
                    return;
                }
                this.currentSubSubList = this.currentSubList[this.selectedSubIdx]?.subSubs || [];
            },

            onSubSubChange(e) {
                const id = parseInt(e.target.value);
                const it = this.flat108.find(x => x.id === id);
                if (it) {
                    this.selectFromSearch(it);
                }
            },

            onPpkSelect() {
                const found = this.pejabatsList.find(p => p.nama === this.formData.ppk_nama);
                if (found) {
                    this.formData.ppk_nip = found.nip || '';
                } else if (this.formData.ppk_nama === 'BUDI HARTONO, S.Sos') {
                    this.formData.ppk_nip = '19760229 200801 1 010';
                } else {
                    this.formData.ppk_nip = '';
                }
            },

            selectPpk(nama, nip) {
                this.formData.ppk_nama = nama || '';
                this.formData.ppk_nip = nip || '';
            },

            onPpkInput(val) {
                const query = (val || '').trim().toLowerCase();
                if (!query) return;
                if (query === 'budi hartono, s.sos' || query === 'budi hartono') {
                    this.formData.ppk_nip = '19760229 200801 1 010';
                    return;
                }
                const found = this.pejabatsList.find(p => p.nama && p.nama.toLowerCase() === query);
                if (found && found.nip) {
                    this.formData.ppk_nip = found.nip;
                }
            },

            // Stepper Navigation
            goToStep(s) {
                if (s > this.currentStep) {
                    for (let stepCheck = this.currentStep; stepCheck < s; stepCheck++) {
                        if (!this.validateStep(stepCheck)) return;
                    }
                }
                this.currentStep = s;
                if (s === 2) {
                    this.syncCascadingToActiveSkema();
                    if (this.lockedKibFromData) {
                        this.autoSelectLockedSubSub();
                    } else {
                        // Hanya auto-select jika user belum pernah memilih apapun
                        const belumDiisi = !this.formData.jenis_astap_id && !this.formData.nama_barang;
                        if (belumDiisi && !this.selectedSubSub && this.currentSubSubRecommendations && this.currentSubSubRecommendations.length > 0) {
                            this.selectSubSubItem(this.currentSubSubRecommendations[0]);
                        }
                    }
                } else if (s === 3) {
                    if (this.formData.is_extracomtable) {
                        if (this.formData.mesin_items) this.formData.mesin_items.forEach(m => m.is_extracom = true);
                        if (this.formData.lainnya_items) this.formData.lainnya_items.forEach(l => l.is_extracom = true);
                    }
                    this.syncStep3WithLockedObjek();
                }
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },

            nextStep() {
                if (this.validateStep(this.currentStep)) {
                    this.currentStep++;
                    if (this.currentStep === 2) {
                        this.syncCascadingToActiveSkema();
                        if (this.lockedKibFromData) {
                            this.autoSelectLockedSubSub();
                        } else {
                            const belumDiisi = !this.formData.jenis_astap_id && !this.formData.nama_barang;
                            if (belumDiisi && !this.selectedSubSub && this.currentSubSubRecommendations && this.currentSubSubRecommendations.length > 0) {
                                this.selectSubSubItem(this.currentSubSubRecommendations[0]);
                            }
                        }
                    } else if (this.currentStep === 3) {
                        if (this.formData.is_extracomtable) {
                            if (this.formData.mesin_items) this.formData.mesin_items.forEach(m => m.is_extracom = true);
                            if (this.formData.lainnya_items) this.formData.lainnya_items.forEach(l => l.is_extracom = true);
                        }
                        this.syncStep3WithLockedObjek();
                    }
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            },

            prevStep() {
                if (this.currentStep > 1) {
                    this.currentStep--;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            },

            // Helper: set / clear error pada step tertentu
            setStepError(s, msg) {
                this.stepErrors[s] = msg || '';
            },

            clearStepError(s) {
                this.stepErrors[s] = '';
            },

            clearAllStepErrors() {
                this.stepErrors = { 1: '', 2: '', 3: '' };
            },

            validateStep(s) {
                // Bersihkan error lama untuk step ini sebelum validasi ulang
                this.clearStepError(s);

                if (s === 1) {
                    // Jika aset berstatus Milik RSUD, Langkah 1 adalah wadah informasi rekam jejak legalitas asal murni (Read-only)
                    if (this.isMilikRsud) {
                        return true;
                    }

                    // Validasi khusus mode Pemanfaatan BMD RSUD vs Penambahan Aset Mitra
                    // Mode 'dimanfaatkan': tidak lagi wajib memilih objek BMD eksisting (Gambar 1 dihapus)
                    if (this.tipeKemitraan === 'ditambahkan') {
                        // Jika tidak ada objek pemanfaatan asal yang ditautkan, pastikan dinetralkan agar tidak mengirim string kosong
                        if (!this.formData.objek_astap_id && !this.formData.objek_nibar) {
                            this.formData.objek_astap_id = null;
                            this.formData.objek_register_id = null;
                            this.formData.objek_nibar = '';
                            this.formData.objek_aset_terpilih = null;
                        }
                    }

                    if (!this.formData.mitra_nama || !this.formData.mitra_nama.trim()) {
                        const msg = 'Mohon isi nama perusahaan mitra / rekanan pihak ketiga.';
                        this.showToast('Validasi Langkah 1 Gagal', msg, 'error');
                        this.setStepError(1, msg);
                        return false;
                    }
                    if (!this.formData.nomor_pks || !this.formData.nomor_pks.trim()) {
                        const msg = 'Mohon isi nomor dokumen Perjanjian Kerja Sama (PKS).';
                        this.showToast('Validasi Langkah 1 Gagal', msg, 'error');
                        this.setStepError(1, msg);
                        return false;
                    }
                    // Sanitasi format tanggal sebelum validasi
                    if (this.formData.tanggal_pks) this.formData.tanggal_pks = this.cleanDateString(this.formData.tanggal_pks);
                    if (this.formData.tanggal_mulai) this.formData.tanggal_mulai = this.cleanDateString(this.formData.tanggal_mulai);
                    if (this.formData.tanggal_selesai) this.formData.tanggal_selesai = this.cleanDateString(this.formData.tanggal_selesai);

                    if (!this.formData.tanggal_pks) {
                        const msg = 'Mohon isi tanggal penandatanganan PKS.';
                        this.showToast('Validasi Langkah 1 Gagal', msg, 'error');
                        this.setStepError(1, msg);
                        return false;
                    }
                    const tPks = this.parseDateToTimestamp(this.formData.tanggal_pks);
                    if (!tPks || tPks <= 0) {
                        const msg = 'Format tanggal penandatanganan PKS tidak valid.';
                        this.showToast('Validasi Langkah 1 Gagal', msg, 'error');
                        this.setStepError(1, msg);
                        return false;
                    }
                    const today = this.getTodayTimestamp();
                    if (tPks > today) {
                        const msg = 'Tanggal penandatanganan PKS tidak boleh melebihi tanggal hari ini.';
                        this.showToast('Validasi Langkah 1 Gagal', msg, 'error');
                        this.setStepError(1, msg);
                        return false;
                    }
                    if (!this.formData.tahun_perolehan) {
                        const msg = 'Mohon tentukan tahun pembukuan.';
                        this.showToast('Validasi Langkah 1 Gagal', msg, 'error');
                        this.setStepError(1, msg);
                        return false;
                    }
                    // Validasi tanggal mulai & selesai (fleksibel untuk masa depan dan berlaku surut)
                    if (this.formData.tanggal_mulai && this.formData.tanggal_selesai) {
                        const tMulai = this.parseDateToTimestamp(this.formData.tanggal_mulai);
                        const tSelesai = this.parseDateToTimestamp(this.formData.tanggal_selesai);
                        if (tMulai > 0 && tSelesai > 0 && tSelesai < tMulai) {
                            const msg = 'Tanggal berakhir kerjasama tidak boleh di bawah (lebih awal dari) tanggal mulai kerjasama.';
                            this.showToast('Validasi Langkah 1 Gagal', msg, 'error');
                            this.setStepError(1, msg);
                            return false;
                        }
                    }
                } else if (s === 2) {
                    if (!this.formData.jenis_astap_id) {
                        const msg = 'Mohon pilih klasifikasi kode barang 108 — pilih salah satu kartu objek kemitraan (rekomendasi Akun 1.5.2).';
                        this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                        this.setStepError(2, msg);
                        return false;
                    }

                    // Validasi khusus repeater Peralatan & Mesin (KIB B)
                    if (this.isMesin) {
                        this.syncTotalsFromItems();
                        if (!this.formData.mesin_items || this.formData.mesin_items.length === 0) {
                            const msg = 'Mohon tambahkan minimal 1 item barang / unit pada rincian mesin.';
                            this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                            this.setStepError(2, msg);
                            return false;
                        }
                        for (let i = 0; i < this.formData.mesin_items.length; i++) {
                            const it = this.formData.mesin_items[i];
                            const num = i + 1;
                            if (!it.mesin_nama_barang || !it.mesin_nama_barang.trim()) {
                                const msg = `Nama Barang / Unit #${num} tidak boleh kosong.`;
                                this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                            if (!it.mesin_jumlah_barang || parseInt(it.mesin_jumlah_barang) < 1) {
                                const msg = `Jumlah volume pada Barang #${num} minimal 1 unit.`;
                                this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                            const valMesin = parseFloat(it.mesin_nilai_satuan) || 0;
                            if (valMesin <= 0 || isNaN(valMesin)) {
                                const msg = `Taksiran nilai satuan pada Barang #${num} harus lebih dari 0.`;
                                this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                            const isItemExtracom = Boolean(it.is_extracom || this.formData.is_extracomtable);
                            if (isItemExtracom && valMesin > 300000) {
                                const msg = `Nilai satuan pada Barang Extracom #${num} tidak boleh melebihi Rp 300.000.`;
                                this.showToast('Validasi Extracom Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                            if (!isItemExtracom && valMesin <= 300000) {
                                const msg = `Nilai satuan pada Peralatan & Mesin (Aset Reguler/Non-Extracom) #${num} wajib lebih dari Rp 300.000! Barang ≤ Rp 300.000 tergolong Ekstrakomptabel (Extracom).`;
                                this.showToast('Validasi Batas Kapitalisasi Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                        }
                    } else if (this.isTanah) {
                        this.syncTotalsFromItems();
                        if (!this.formData.tanah_items || this.formData.tanah_items.length === 0) {
                            const msg = 'Mohon tambahkan minimal 1 bidang tanah pada rincian tanah.';
                            this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                            this.setStepError(2, msg);
                            return false;
                        }
                        for (let i = 0; i < this.formData.tanah_items.length; i++) {
                            const it = this.formData.tanah_items[i];
                            const num = i + 1;
                            if (!it.tanah_luas_m2 || parseFloat(it.tanah_luas_m2) <= 0) {
                                const msg = `Luas tanah (m²) pada Bidang Tanah #${num} harus lebih dari 0.`;
                                this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                        }
                    } else if (this.isGedung) {
                        this.syncTotalsFromItems();
                        if (!this.formData.gedung_items || this.formData.gedung_items.length === 0) {
                            const msg = 'Mohon tambahkan minimal 1 bangunan gedung pada rincian gedung.';
                            this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                            this.setStepError(2, msg);
                            return false;
                        }
                        for (let i = 0; i < this.formData.gedung_items.length; i++) {
                            const it = this.formData.gedung_items[i];
                            const num = i + 1;
                            if (!it.gedung_nama_barang || !it.gedung_nama_barang.trim()) {
                                const msg = `Nama Bangunan #${num} tidak boleh kosong.`;
                                this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                            if (!it.gedung_jumlah_bangunan || parseInt(it.gedung_jumlah_bangunan) < 1) {
                                const msg = `Jumlah unit pada Bangunan #${num} minimal 1.`;
                                this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                        }
                    } else if (this.isJaringan) {
                        this.syncTotalsFromItems();
                        if (!this.formData.jaringan_items || this.formData.jaringan_items.length === 0) {
                            const msg = 'Mohon tambahkan minimal 1 ruas pada rincian jalan & jaringan.';
                            this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                            this.setStepError(2, msg);
                            return false;
                        }
                        for (let i = 0; i < this.formData.jaringan_items.length; i++) {
                            const it = this.formData.jaringan_items[i];
                            const num = i + 1;
                            if (!it.jaringan_nama_barang || !it.jaringan_nama_barang.trim()) {
                                const msg = `Nama Ruas #${num} tidak boleh kosong.`;
                                this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                            if (!it.jaringan_jumlah || parseInt(it.jaringan_jumlah) < 1) {
                                const msg = `Jumlah volume pada Ruas #${num} minimal 1.`;
                                this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                        }
                    } else if (this.isLainnya) {
                        this.syncTotalsFromItems();
                        if (!this.formData.lainnya_items || this.formData.lainnya_items.length === 0) {
                            const msg = 'Mohon tambahkan minimal 1 item pada rincian aset tetap lainnya.';
                            this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                            this.setStepError(2, msg);
                            return false;
                        }
                        for (let i = 0; i < this.formData.lainnya_items.length; i++) {
                            const it = this.formData.lainnya_items[i];
                            const num = i + 1;
                            if (!it.lainnya_nama_barang || !it.lainnya_nama_barang.trim()) {
                                if (this.selectedSubSub?.nama) {
                                    it.lainnya_nama_barang = this.selectedSubSub.nama;
                                } else {
                                    const msg = `Nama Barang pada Item #${num} tidak boleh kosong.`;
                                    this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                    this.setStepError(2, msg);
                                    return false;
                                }
                            }
                            // Validasi spesifikasi berdasarkan status akuntansi (Extracom vs Reguler)
                            if (it.is_extracom) {
                                const namaBarang = (it.lainnya_nama_barang || it.lainnya_judul || this.formData.nama_barang || this.selectedSubSub?.nama || '').trim();
                                if (!namaBarang) {
                                    const msg = `Nama / Uraian Rincian Barang Extracom pada Item #${num} tidak boleh kosong.`;
                                    this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                    this.setStepError(2, msg);
                                    return false;
                                }
                                // Sinkronkan nilai nama agar konsisten di form dan payload database
                                it.lainnya_nama_barang = namaBarang;
                                it.lainnya_judul = namaBarang;
                            } else {
                                if (it.kib_e_type === 'buku' && (!it.lainnya_judul || !it.lainnya_judul.trim())) {
                                    const msg = `Judul Buku pada Item #${num} tidak boleh kosong.`;
                                    this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                    this.setStepError(2, msg);
                                    return false;
                                }
                                if (it.kib_e_type === 'kesenian' && (!it.lainnya_judul || !it.lainnya_judul.trim())) {
                                    if (it.lainnya_nama_barang && it.lainnya_nama_barang.trim()) {
                                        it.lainnya_judul = it.lainnya_nama_barang.trim();
                                    } else {
                                        const msg = `Judul Karya Seni / Benda Budaya pada Item #${num} tidak boleh kosong.`;
                                        this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                        this.setStepError(2, msg);
                                        return false;
                                    }
                                }
                                if (it.kib_e_type === 'hewan_tumbuhan' && (!it.lainnya_judul || !it.lainnya_judul.trim())) {
                                    const msg = `Jenis Hewan / Tanaman pada Item #${num} tidak boleh kosong.`;
                                    this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                    this.setStepError(2, msg);
                                    return false;
                                }
                            }
                            if (!it.lainnya_jumlah || parseInt(it.lainnya_jumlah) < 1) {
                                const msg = `Jumlah volume pada Item #${num} minimal 1.`;
                                this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                            const valLainnya = parseFloat(it.lainnya_nilai_satuan) || 0;
                            if (valLainnya <= 0 || isNaN(valLainnya)) {
                                const msg = `Taksiran nilai satuan pada Item #${num} harus lebih dari 0.`;
                                this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                            const isLainnyaExtracom = Boolean(it.is_extracom || this.formData.is_extracomtable);
                            if (isLainnyaExtracom && valLainnya > 300000) {
                                const msg = `Nilai satuan pada Barang Extracom #${num} tidak boleh melebihi Rp 300.000.`;
                                this.showToast('Validasi Extracom Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                            if (!isLainnyaExtracom && valLainnya <= 300000) {
                                const msg = `Nilai satuan pada Aset Tetap Lainnya (Aset Reguler/Non-Extracom) #${num} wajib lebih dari Rp 300.000! Barang ≤ Rp 300.000 tergolong Ekstrakomptabel (Extracom).`;
                                this.showToast('Validasi Batas Kapitalisasi Gagal', msg, 'error');
                                this.setStepError(2, msg);
                                return false;
                            }
                        }
                    }

                    if (!this.formData.nama_barang || !this.formData.nama_barang.trim()) {
                        const msg = 'Mohon isi nama spesifik barang kemitraan.';
                        this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                        this.setStepError(2, msg);
                        return false;
                    }
                    if (!this.formData.jumlah_volume || this.formData.jumlah_volume < 1) {
                        const msg = 'Jumlah volume barang minimal 1.';
                        this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                        this.setStepError(2, msg);
                        return false;
                    }
                    // Satuan ditiadakan dari ringkasan Step 2 agar fleksibel jika input 2 barang dengan beda satuan
                    if (!this.formData.satuan || !this.formData.satuan.trim()) {
                        this.formData.satuan = this.isTanah ? 'Bidang' : (this.isGedung ? 'Gedung' : (this.isJaringan ? 'Ruas' : 'Unit'));
                    }
                    if (!this.formData.total_realisasi || this.formData.total_realisasi <= 0) {
                        const msg = 'Mohon masukkan total taksiran nilai wajar aset kemitraan (Rp).';
                        this.showToast('Validasi Langkah 2 Gagal', msg, 'error');
                        this.setStepError(2, msg);
                        return false;
                    }
                } else if (s === 3) {
                    const today = this.getTodayTimestamp();

                    if (this.isTanah && this.formData.tanah_items) {
                        for (let i = 0; i < this.formData.tanah_items.length; i++) {
                            const tgl = this.formData.tanah_items[i].tanah_sertifikat_tgl;
                            if (tgl && this.parseDateToTimestamp(tgl) > today) {
                                const msg = `Tanggal Terbit Sertifikat pada Bidang Tanah #${i + 1} tidak boleh melebihi tanggal hari ini.`;
                                this.showToast('Validasi Tanggal Gagal', msg, 'error');
                                this.setStepError(3, msg);
                                return false;
                            }
                        }
                    }

                    if (this.isGedung && this.formData.gedung_items) {
                        for (let i = 0; i < this.formData.gedung_items.length; i++) {
                            const tgl = this.formData.gedung_items[i].gedung_dokumen_tgl;
                            if (tgl && this.parseDateToTimestamp(tgl) > today) {
                                const msg = `Tanggal Terbit PBG/IMB pada Bangunan #${i + 1} tidak boleh melebihi tanggal hari ini.`;
                                this.showToast('Validasi Tanggal Gagal', msg, 'error');
                                this.setStepError(3, msg);
                                return false;
                            }
                        }
                    }

                    if (this.isJaringan && this.formData.jaringan_items) {
                        for (let i = 0; i < this.formData.jaringan_items.length; i++) {
                            const tgl = this.formData.jaringan_items[i].jaringan_dokumen_tgl;
                            if (tgl && this.parseDateToTimestamp(tgl) > today) {
                                const msg = `Tanggal Dokumen Kontrak pada Ruas #${i + 1} tidak boleh melebihi tanggal hari ini.`;
                                this.showToast('Validasi Tanggal Gagal', msg, 'error');
                                this.setStepError(3, msg);
                                return false;
                            }
                        }
                    }

                    if (!this.formData.ppk_nama || !this.formData.ppk_nama.trim()) {
                        const msg = 'Mohon tentukan Nama Pejabat Pembuat Komitmen (PPK).';
                        this.showToast('Validasi Langkah 3 Gagal', msg, 'error');
                        this.setStepError(3, msg);
                        return false;
                    }
                    if (!this.isDataVerified) {
                        const msg = 'Mohon centang pernyataan bahwa data aset telah diverifikasi dengan benar sebelum disimpan.';
                        this.showToast('Verifikasi Diperlukan', msg, 'warning');
                        this.setStepError(3, msg);
                        return false;
                    }
                }
                return true;
            },

            // Submit Form via AJAX
            async submitForm() {
                // Bersihkan semua error lama terlebih dahulu
                this.clearAllStepErrors();

                // Validasi per step dan otomatis navigasi ke step bermasalah
                if (!this.validateStep(1)) {
                    this.currentStep = 1;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    return;
                }
                if (!this.validateStep(2)) {
                    this.currentStep = 2;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    return;
                }
                if (!this.validateStep(3)) {
                    this.currentStep = 3;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    return;
                }

                this.syncTotalsFromItems();

                let isExtracom = false;
                if (this.isMesin && this.formData.mesin_items) {
                    isExtracom = this.formData.mesin_items.some(m => !!m.is_extracom);
                } else if (this.isLainnya && this.formData.lainnya_items) {
                    isExtracom = this.formData.lainnya_items.some(l => !!l.is_extracom);
                }
                this.formData.is_extracomtable = isExtracom;

                // Siapkan payload spesifikasi JSON terstruktur sesuai sheet KIB yang aktif
                let specJson = {};

                if (this.isTanah) {
                    const firstT = (this.formData.tanah_items && this.formData.tanah_items[0]) ? this.formData.tanah_items[0] : {};
                    const totalLuas = this.formData.tanah_items ? this.formData.tanah_items.reduce((s, it) => s + (parseFloat(it.tanah_luas_m2) || 0), 0) : (parseFloat(this.formData.tanah_luas_m2) || 0);

                    specJson = {
                        kategori_kib: 'KIB A (Tanah)',
                        luas_m2: totalLuas,
                        hak_tanah: firstT.tanah_hak || this.formData.tanah_hak || 'Hak Pakai',
                        sertifikat_no: firstT.tanah_sertifikat_no || this.formData.tanah_sertifikat_no || '',
                        sertifikat_tgl: firstT.tanah_sertifikat_tgl || this.formData.tanah_sertifikat_tgl || '',
                        kondisi: firstT.tanah_kondisi || this.formData.tanah_kondisi || this.formData.kondisi || 'Baik',
                        penggunaan: firstT.tanah_penggunaan || this.formData.tanah_penggunaan || '',
                        batas_wilayah: firstT.tanah_batas || this.formData.tanah_batas || '',
                        alamat_lahan: firstT.tanah_alamat || this.formData.tanah_alamat || this.formData.alamat_barang || '',
                        tanah_items: this.formData.tanah_items
                    };
                } else if (this.isMesin) {
                    const firstM = (this.formData.mesin_items && this.formData.mesin_items[0]) ? this.formData.mesin_items[0] : {};

                    specJson = {
                        kategori_kib: 'KIB B (Peralatan & Mesin)',
                        is_extracomtable: !!firstM.is_extracom,
                        merk: firstM.mesin_merk || this.formData.merk || '',
                        type: firstM.mesin_type || this.formData.type || '',
                        no_pabrik: firstM.mesin_no_pabrik || this.formData.no_pabrik || '',
                        bahan: firstM.mesin_bahan || this.formData.bahan || '',
                        ukuran: firstM.mesin_ukuran || this.formData.ukuran || '',
                        tahun_pembuatan: firstM.mesin_tahun_pembuatan || this.formData.tahun_pembuatan || null,
                        kondisi: this.formData.kondisi || firstM.mesin_kondisi || 'Baik',
                        no_rangka: firstM.mesin_no_rangka || this.formData.no_rangka || '',
                        no_mesin: firstM.mesin_no_mesin || this.formData.no_mesin || '',
                        no_bpkb: firstM.mesin_no_bpkb || this.formData.no_bpkb || '',
                        no_polisi: firstM.mesin_no_polisi || this.formData.no_polisi || '',
                        keterangan: firstM.mesin_keterangan || '',
                        mesin_items: this.formData.mesin_items
                    };
                } else if (this.isGedung) {
                    const firstG = (this.formData.gedung_items && this.formData.gedung_items[0]) ? this.formData.gedung_items[0] : {};
                    const totalLuasLantai = this.formData.gedung_items ? this.formData.gedung_items.reduce((s, it) => s + (parseFloat(it.gedung_luas_lantai) || 0), 0) : (parseFloat(this.formData.gedung_luas_lantai) || 0);

                    specJson = {
                        kategori_kib: 'KIB C (Gedung & Bangunan)',
                        is_baru: firstG.gedung_is_baru || this.formData.gedung_is_baru || 'Lama',
                        gedung_is_baru: firstG.gedung_is_baru || this.formData.gedung_is_baru || 'Lama',
                        kapitalisasi_tahun_induk: firstG.gedung_kapitalisasi_tahun_induk || this.formData.gedung_kapitalisasi_tahun_induk || '',
                        gedung_kapitalisasi_tahun_induk: firstG.gedung_kapitalisasi_tahun_induk || this.formData.gedung_kapitalisasi_tahun_induk || '',
                        bertingkat: firstG.gedung_bertingkat || this.formData.gedung_bertingkat || 'Tidak',
                        beton: (firstG.gedung_beton === 'Tidak' || this.formData.gedung_beton === 'Tidak') ? 'Tidak' : 'Beton',
                        luas_lantai_m2: totalLuasLantai,
                        kondisi: firstG.gedung_kondisi || this.formData.gedung_kondisi || this.formData.kondisi || 'Baik',
                        dokumen_no: firstG.gedung_dokumen_no || this.formData.gedung_dokumen_no || '',
                        dokumen_tgl: firstG.gedung_dokumen_tgl || this.formData.gedung_dokumen_tgl || '',
                        status_tanah: firstG.gedung_status_tanah || this.formData.gedung_status_tanah || 'Tanah Milik RSUD',
                        fungsi_gedung: firstG.gedung_fungsi || this.formData.gedung_fungsi || '',
                        keterangan: firstG.gedung_fungsi || this.formData.gedung_fungsi || '',
                        gedung_items: this.formData.gedung_items
                    };
                } else if (this.isJaringan) {
                    const firstJ = (this.formData.jaringan_items && this.formData.jaringan_items[0]) ? this.formData.jaringan_items[0] : {};
                    const totalLuasJar = this.formData.jaringan_items ? this.formData.jaringan_items.reduce((s, it) => s + (parseFloat(it.jaringan_luas) || 0), 0) : (parseFloat(this.formData.jaringan_luas) || 0);

                    specJson = {
                        kategori_kib: 'KIB D (Jalan, Irigasi & Jaringan)',
                        is_baru: firstJ.jaringan_is_baru || this.formData.jaringan_is_baru || 'Lama',
                        jaringan_is_baru: firstJ.jaringan_is_baru || this.formData.jaringan_is_baru || 'Lama',
                        kapitalisasi_tahun_induk: firstJ.jaringan_kapitalisasi_tahun_induk || this.formData.jaringan_kapitalisasi_tahun_induk || '',
                        jaringan_kapitalisasi_tahun_induk: firstJ.jaringan_kapitalisasi_tahun_induk || this.formData.jaringan_kapitalisasi_tahun_induk || '',
                        konstruksi: firstJ.jaringan_konstruksi || this.formData.jaringan_konstruksi || '',
                        luas_m2: totalLuasJar,
                        panjang_m: parseFloat(firstJ.jaringan_panjang) || parseFloat(this.formData.jaringan_panjang) || 0,
                        lebar_m: parseFloat(firstJ.jaringan_lebar) || parseFloat(this.formData.jaringan_lebar) || 0,
                        bertingkat: firstJ.jaringan_bertingkat || 'Tidak',
                        beton: firstJ.jaringan_beton || 'Beton',
                        kondisi: firstJ.jaringan_kondisi || this.formData.jaringan_kondisi || this.formData.kondisi || 'Baik',
                        dokumen_no: firstJ.jaringan_dokumen_no || this.formData.jaringan_dokumen_no || '',
                        dokumen_tgl: firstJ.jaringan_dokumen_tgl || this.formData.jaringan_dokumen_tgl || '',
                        status_tanah: firstJ.jaringan_status_tanah || '',
                        kode_aset_tanah: firstJ.jaringan_kode_aset_tanah || '',
                        keterangan: firstJ.jaringan_keterangan || '',
                        jaringan_items: this.formData.jaringan_items
                    };
                } else if (this.isLainnya) {
                    const firstL = (this.formData.lainnya_items && this.formData.lainnya_items[0]) ? this.formData.lainnya_items[0] : {};

                    specJson = {
                        kategori_kib: 'KIB E (Aset Tetap Lainnya)',
                        is_extracomtable: !!firstL.is_extracom,
                        nama_barang: firstL.lainnya_nama_barang || this.formData.nama_barang || '',
                        kib_e_type: firstL.kib_e_type || this.formData.kib_e_type || 'buku',
                        judul: firstL.lainnya_judul || this.formData.lainnya_judul || '',
                        pencipta: firstL.lainnya_pencipta || this.formData.lainnya_pencipta || '',
                        spesifikasi: firstL.lainnya_spesifikasi || this.formData.lainnya_spesifikasi || '',
                        keterangan: firstL.lainnya_keterangan || firstL.lainnya_spesifikasi || '',
                        penerbit: firstL.lainnya_penerbit || this.formData.lainnya_penerbit || '',
                        tahun: firstL.lainnya_tahun || this.formData.lainnya_tahun || null,
                        asal_daerah: firstL.lainnya_asal_daerah || this.formData.lainnya_asal_daerah || '',
                        ukuran: firstL.lainnya_ukuran || this.formData.lainnya_ukuran || '',
                        bahan: firstL.lainnya_bahan || this.formData.lainnya_bahan || '',
                        asal_usul: firstL.lainnya_asal || this.formData.lainnya_asal || '',
                        kondisi: this.formData.kondisi || firstL.lainnya_kondisi || 'Baik',
                        lainnya_items: this.formData.lainnya_items
                    };
                }

                // Tautkan identitas objek BMD pemanfaatan jika ada
                specJson.tipe_kemitraan = this.tipeKemitraan;
                this.formData.tipe_kemitraan = this.tipeKemitraan;
                specJson.objek_astap_id = this.formData.objek_astap_id || null;
                specJson.objek_register_id = this.formData.objek_register_id || null;
                specJson.objek_nibar = this.formData.objek_nibar || null;
                if (this.formData.objek_aset_terpilih) {
                    specJson.objek_nama_barang = this.formData.objek_aset_terpilih.nama_barang || '';
                }
                specJson.jangka_waktu = this.formData.jangka_waktu || this.durasiKonsesiText || '';

                // Bersihkan string tanggal sebelum dikirim ke backend
                if (this.formData.tanggal_pks) this.formData.tanggal_pks = this.cleanDateString(this.formData.tanggal_pks);
                if (this.formData.tanggal_mulai) this.formData.tanggal_mulai = this.cleanDateString(this.formData.tanggal_mulai);
                if (this.formData.tanggal_selesai) this.formData.tanggal_selesai = this.cleanDateString(this.formData.tanggal_selesai);

                this.formData.spesifikasi_json = specJson;
                this.isSubmitting = true;

                const submitUrl = this.isEditMode 
                    ? ('/astap/update-kemitraan/' + this.editId)
                    : '{{ route('astap.store_kemitraan') }}';

                let submitBody;
                const submitHeaders = {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                };

                if (this.selectedFile) {
                    const fd = new FormData();
                    Object.keys(this.formData).forEach(key => {
                        const val = this.formData[key];
                        if (val !== null && val !== undefined) {
                            if (typeof val === 'object') {
                                fd.append(key, JSON.stringify(val));
                            } else {
                                fd.append(key, val);
                            }
                        }
                    });
                    fd.append('dokumen_file', this.selectedFile);
                    submitBody = fd;
                } else {
                    submitHeaders['Content-Type'] = 'application/json';
                    submitBody = JSON.stringify(this.formData);
                }

                try {
                    const res = await fetch(submitUrl, {
                        method: 'POST',
                        headers: submitHeaders,
                        body: submitBody
                    });

                    const json = await res.json();

                    if (res.ok && json.success) {
                        const successMsg = json.message || (this.isEditMode 
                            ? 'Perubahan Aset Kemitraan berhasil disimpan.' 
                            : (this.tipeKemitraan === 'dimanfaatkan' 
                                ? 'Pencatatan Pemanfaatan BMD RSUD berhasil disimpan ke SIMAT-RK.' 
                                : 'Pencatatan Aset Baru Ditambahkan Mitra berhasil disimpan ke SIMAT-RK.'));
                        this.showToast('Berhasil Disimpan!', successMsg, 'success');
                        setTimeout(() => {
                            // Redirect ke Data ASTAP jika aset milik RSUD / dibuka dari ASTAP, atau ke master kemitraan jika kemitraan aktif
                            window.location.href = json.redirect || window.backUrl || (this.isMilikRsud ? '{{ route('astap.index') }}' : '{{ route('master.kemitraan') }}');
                        }, 1200);
                    } else {
                        // Parse server-side validation errors dan petakan ke step yang relevan
                        const step1Fields = ['mitra_nama', 'mitra_pimpinan', 'mitra_alamat', 'nomor_pks', 'tanggal_pks', 'skema_kemitraan', 'tanggal_mulai', 'tanggal_selesai', 'tahun_perolehan', 'triwulan', 'kemitraan_keterangan', 'objek_astap_id', 'objek_register_id', 'objek_nibar'];
                        const step2Fields = ['jenis_astap_id', 'nama_barang', 'jumlah_volume', 'satuan', 'total_realisasi', 'mesin_items', 'tanah_items', 'gedung_items', 'jaringan_items', 'lainnya_items'];
                        const step3Fields = ['unit_id', 'kondisi', 'alamat_barang', 'ppk_nama', 'ppk_nip', 'is_extracomtable', 'spesifikasi_json'];

                        let errorsStep1 = [], errorsStep2 = [], errorsStep3 = [], errorsGeneral = [];

                        if (json.errors) {
                            Object.entries(json.errors).forEach(([field, msgs]) => {
                                const baseField = field.split('.')[0];
                                const msgList = Array.isArray(msgs) ? msgs : [msgs];
                                if (step1Fields.includes(baseField)) {
                                    errorsStep1.push(...msgList);
                                } else if (step2Fields.includes(baseField)) {
                                    errorsStep2.push(...msgList);
                                } else if (step3Fields.includes(baseField)) {
                                    errorsStep3.push(...msgList);
                                } else {
                                    errorsGeneral.push(...msgList);
                                }
                            });
                        }

                        // Tampilkan error per-step dan arahkan user ke step pertama yang bermasalah
                        if (errorsStep1.length > 0) {
                            this.setStepError(1, errorsStep1.join(' • '));
                            this.currentStep = 1;
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        } else if (errorsStep2.length > 0) {
                            this.setStepError(2, errorsStep2.join(' • '));
                            this.currentStep = 2;
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        } else if (errorsStep3.length > 0) {
                            this.setStepError(3, errorsStep3.join(' • '));
                            this.currentStep = 3;
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        }

                        const allErrors = [...errorsStep1, ...errorsStep2, ...errorsStep3, ...errorsGeneral];
                        const errMsg = json.message || 'Terjadi kesalahan validasi server.';
                        this.showToast('Gagal Menyimpan', allErrors.length > 0 ? allErrors[0] : errMsg, 'error');
                    }
                } catch (err) {
                    console.error(err);
                    this.showToast('Kesalahan Jaringan', 'Terjadi kesalahan jaringan atau server saat menyimpan data.', 'error');
                } finally {
                    this.isSubmitting = false;
                }
            }
        };
    }
</script>

