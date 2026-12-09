

    <!-- Library SheetJS dengan Dukungan Penuh Cell Styling (Lokal Offline) -->
    <script src="{{ asset('js/xlsx.bundle.js') }}"></script>
    <!-- Library QR Code Generator Offline (Self-Hosted Standalone) -->
    <script src="{{ asset('js/qrcode.min.js') }}"></script>

    <!-- Script Global Export Multi-Sheet Excel Berwarna 4 Langkah (Rekapitulasi, KIB A-F, ATB, Extracom) -->
    <script>
    function getColName(colIdx) {
        let temp = '';
        let letter = '';
        while (colIdx >= 0) {
            temp = colIdx % 26;
            letter = String.fromCharCode(temp + 65) + letter;
            colIdx = Math.floor(colIdx / 26) - 1;
        }
        return letter;
    }

    function cleanDash(v) {
        if (!v) return '-';
        const s = String(v).trim();
        if (s === '' || s === '-' || s === '- -' || s === '- / - / -' || s === '- / -') return '-';
        return s;
    }

    function cleanNip(nip) {
        if (!nip) return '-';
        const cleaned = String(nip).replace(/^NIP\.?\s*/i, '').trim();
        return cleaned || '-';
    }

    // STYLING ENGINE KHUSUS SHEET 1: REKAPITULASI
    function applyRekapSheetStyling(ws, rowCount, colCount, titleRowCount = 5, totalRowIdx = 14, signStartRow = 16) {
        const thinBorder = {
            top: { style: "thin", color: { rgb: "64748B" } },
            bottom: { style: "thin", color: { rgb: "64748B" } },
            left: { style: "thin", color: { rgb: "64748B" } },
            right: { style: "thin", color: { rgb: "64748B" } }
        };

        const doubleBottomBorder = {
            top: { style: "thin", color: { rgb: "0F172A" } },
            bottom: { style: "double", color: { rgb: "0F172A" } },
            left: { style: "thin", color: { rgb: "64748B" } },
            right: { style: "thin", color: { rgb: "64748B" } }
        };

        for (let r = 0; r < rowCount; r++) {
            for (let c = 0; c < colCount; c++) {
                const cellRef = getColName(c) + (r + 1);
                if (!ws[cellRef]) {
                    ws[cellRef] = { v: "", t: "s" };
                }

                const cell = ws[cellRef];
                let fill = "FFFFFF";
                let fontColor = "0F172A";
                let bold = false;
                let align = "center";
                let border = thinBorder;
                let fontSize = 9.5;
                let numFmt = null;

                // 1. BARIS JUDUL LAPORAN (r < titleRowCount)
                if (r < titleRowCount) {
                    fill = "FFFFFF";
                    fontColor = "0F172A";
                    bold = true;
                    fontSize = (r === 0 || r === 1) ? 12 : 11;
                    align = "center";
                    border = null;
                }
                // 2. HEADER TABEL REKAPITULASI (r === titleRowCount)
                else if (r === titleRowCount) {
                    fill = "1E3A8A"; // Deep Navy Header
                    fontColor = "FFFFFF"; // White text
                    bold = true;
                    fontSize = 10;
                    align = "center";
                    border = thinBorder;
                }
                // 3. BARIS TOTAL / FOOTER TABEL (r === totalRowIdx)
                else if (r === totalRowIdx) {
                    fill = "93C5FD"; // Soft Blue matching master sheets
                    fontColor = "0F172A";
                    bold = true;
                    fontSize = 10;
                    border = doubleBottomBorder;

                    if (c === 0) {
                        align = "center";
                    } else if (c === 3 || c === 7) {
                        align = "center";
                    } else if (c === 4 || c === 5 || c === 6) {
                        align = "right";
                        numFmt = "Rp #,##0.00";
                    } else {
                        align = "left";
                    }
                }
                // 4. BAGIAN TANDA TANGAN / PENGESAHAN (r >= signStartRow)
                else if (r >= signStartRow) {
                    continue; // Ditangani khusus oleh applySignatureBlockStyling
                }
                // 5. BARIS DATA BIASA (r > titleRowCount && r < totalRowIdx)
                else {
                    fill = (r % 2 === 0) ? "FFFFFF" : "F8FAFC";

                    if (c === 0) {
                        align = "center"; // No
                    } else if (c === 1) {
                        align = "left"; // Kelompok Aset
                        bold = true;
                    } else if (c === 2) {
                        align = "center"; // Kode Rekening
                    } else if (c === 3) {
                        align = "center"; // Volume / Item
                    } else if (c === 4) {
                        align = "right"; // Anggaran
                        numFmt = "Rp #,##0.00";
                    } else if (c === 5) {
                        align = "right"; // Realisasi
                        bold = true;
                        fill = "EFF6FF"; // Soft blue highlight
                        numFmt = "Rp #,##0.00";
                    } else if (c === 6) {
                        align = "right"; // Selisih / Sisa
                        numFmt = "Rp #,##0.00";
                    } else if (c === 7) {
                        align = "center"; // Persentase
                        bold = true;
                    } else {
                        align = "left"; // Keterangan
                    }
                }

                cell.s = {
                    font: { name: "Calibri", sz: fontSize, bold: bold, color: { rgb: fontColor } },
                    alignment: { horizontal: align, vertical: "center", wrapText: true },
                    fill: { fgColor: { rgb: fill } },
                    border: border
                };
                if (numFmt) {
                    cell.z = numFmt;
                }
            }
        }
    }

    // HELPER MEMBUAT JUDUL LAPORAN BAKU PER KIB SESUAI FORMAT GAMBAR
    function getKibTitleRows(kibCategoryName, yearLabel, filterTw) {
        let isTw = false;
        let twRoman = "";
        if (filterTw && filterTw !== 'all') {
            const twKey = String(filterTw).replace(/[\s_]/g, '').toUpperCase();
            if (twKey === 'TWI' || twKey === 'TW1' || twKey === 'TRIWULAN1' || twKey === '1') {
                isTw = true;
                twRoman = "TRIWULAN I";
            } else if (twKey === 'TWII' || twKey === 'TW2' || twKey === 'TRIWULAN2' || twKey === '2') {
                isTw = true;
                twRoman = "TRIWULAN II";
            } else if (twKey === 'TWIII' || twKey === 'TW3' || twKey === 'TRIWULAN3' || twKey === '3') {
                isTw = true;
                twRoman = "TRIWULAN III";
            } else if (twKey === 'TWIV' || twKey === 'TW4' || twKey === 'TRIWULAN4' || twKey === '4') {
                isTw = true;
                twRoman = "TRIWULAN IV";
            }
        }

        if (isTw) {
            return [
                ["PEMERINTAH KABUPATEN BONDOWOSO"],
                ["RUMAH SAKIT UMUM DAERAH dr.H.KOESNANDI"],
                ["LAMPIRAN BERITA ACARA SERAH TERIMA BARANG BELANJA MODAL " + kibCategoryName + " TAHUN " + yearLabel],
                ["Nomor : 000.2.3.2/112/430.10.7/" + yearLabel],
                [twRoman + " TAHUN " + yearLabel]
            ];
        } else {
            return [
                ["PEMERINTAH KABUPATEN BONDOWOSO"],
                ["RUMAH SAKIT UMUM DAERAH dr.H.KOESNANDI"],
                ["LAMPIRAN BERITA ACARA SERAH TERIMA BARANG BELANJA MODAL " + kibCategoryName + " TAHUN " + yearLabel],
                ["TAHUN ANGGARAN " + yearLabel]
            ];
        }
    }

    // HELPER MERGE CELLS DINAMIS PER KIB (TITLE, FOOTER, HEADER)
    function getKibMerges(baseMerges, colCount, titleRowCount, totalRowCount, hasSignature = false) {
        const offset = titleRowCount - 3; // Baseline merge header tabel adalah index row 3
        const titleMerges = [];
        for (let r = 0; r < titleRowCount; r++) {
            titleMerges.push({ s: { r: r, c: 0 }, e: { r: r, c: colCount - 1 } });
        }
        const shiftedBaseMerges = baseMerges.map(m => ({
            s: { r: m.s.r + offset, c: m.s.c },
            e: { r: m.e.r + offset, c: m.e.c }
        }));
        const footerRowIdx = hasSignature ? (totalRowCount - 1 - 9) : (totalRowCount - 1);
        const footerMerge = {
            s: { r: footerRowIdx, c: 0 },
            e: { r: footerRowIdx, c: 12 }
        };
        return [...titleMerges, footerMerge, ...shiftedBaseMerges];
    }

    /**
     * Menghasilkan teks tanggal akhir periode untuk tanda tangan (misal: "30 Juni 2026")
     */
    function getReportSignDate(filterTw, filterYear) {
        const yr = (filterYear && filterYear !== 'all') ? filterYear : (new Date().getFullYear());
        const twKey = String(filterTw || '').replace(/[\s_]/g, '').toUpperCase();
        if (twKey === 'TWI' || twKey === 'TW1') return '31 Maret ' + yr;
        if (twKey === 'TWII' || twKey === 'TW2') return '30 Juni ' + yr;
        if (twKey === 'TWIII' || twKey === 'TW3') return '30 September ' + yr;
        if (twKey === 'TWIV' || twKey === 'TW4') return '31 Desember ' + yr;
        return new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    }

    /**
     * Membuat 9 baris tanda tangan baku sesuai format resmi RSUD Koesnadi (screenshot):
     *   r+0: kosong (spasi pemisah)
     *   r+1: "MENGETAHUI,"                         /  "Bondowoso, [tanggal]" (di rightStartCol)
     *   r+2: "DIREKTUR"                            /  "PENGURUS BARANG ASET"
     *   r+3: "RSUD dr.H.KOESNADI BONDOWOSO"        /  ""
     *   r+4: kosong (spasi tanda tangan)
     *   r+5: kosong (spasi tanda tangan)
     *   r+6: "dr. YUS PRIYATNA ADRYANTO,Sp.P,FISR" /  "BUDI HARTONO,S.sos" (bold & underline)
     *   r+7: "Pembina Tk.I-IV/b"                   /  "NIP. 19760229 200801 1 010"
     *   r+8: "NIP. 19771002 200604 1 007"         /  ""
     */
    function buildKibSignatureRows(numCols, rightStartCol, ppkNama = '', ppkNip = '', signDate = '', leftStartCol = 1) {
        const today = signDate || new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        const dirNama  = ppkNama && ppkNama !== '-' && ppkNama !== 'Pejabat Pembuat Komitmen (PPK)' ? ppkNama : 'dr. YUS PRIYATNA ADRYANTO,Sp.P,FISR';
        const dirNip   = ppkNip  && ppkNip  !== '-' && ppkNip  !== '19780101 200501 1 008' ? ppkNip  : '19771002 200604 1 007';

        function makeRow(leftVal, rightVal) {
            const row = Array(numCols).fill('');
            row[leftStartCol]   = leftVal;
            row[rightStartCol]  = rightVal;
            return row;
        }

        return [
            Array(numCols).fill(''),                                                              // r+0 kosong
            makeRow('MENGETAHUI,',                   'Bondowoso, ' + today),                      // r+1 tanggal & mengetahui
            makeRow('DIREKTUR',                      'PENGURUS BARANG ASET'),                     // r+2 jabatan
            makeRow('RSUD dr.H.KOESNADI BONDOWOSO', ''),                                          // r+3 instansi kiri
            Array(numCols).fill(''),                                                              // r+4 spasi tanda tangan
            Array(numCols).fill(''),                                                              // r+5 spasi tanda tangan
            makeRow(dirNama,                         'BUDI HARTONO,S.sos'),                       // r+6 nama pejabat (bold, underline)
            makeRow('Pembina Tk.I-IV/b',             'NIP. 19760229 200801 1 010'),               // r+7 pangkat kiri & NIP kanan
            makeRow('NIP. ' + dirNip,                '')                                          // r+8 NIP kiri
        ];
    }

    /**
     * Menghasilkan array merges untuk 9 baris tanda tangan agar lurus tegak presisi.
     */
    function getKibSignatureMerges(signStartRow, numCols, rightStartCol, leftStartCol = 1, leftEndCol = null, rightEndCol = null) {
        const lS = leftStartCol;
        const lE = leftEndCol !== null ? leftEndCol : Math.min(lS + 5, rightStartCol - 2);
        const rS = rightStartCol;
        const rE = rightEndCol !== null ? rightEndCol : (numCols - 1);

        const merges = [];
        // Baris r+1: "MENGETAHUI," (kiri) & "Bondowoso, [tanggal]" (kanan)
        merges.push({ s: { r: signStartRow + 1, c: lS }, e: { r: signStartRow + 1, c: lE } });
        merges.push({ s: { r: signStartRow + 1, c: rS }, e: { r: signStartRow + 1, c: rE } });

        // Baris r+2: "DIREKTUR" (kiri) & "PENGURUS BARANG ASET" (kanan)
        merges.push({ s: { r: signStartRow + 2, c: lS }, e: { r: signStartRow + 2, c: lE } });
        merges.push({ s: { r: signStartRow + 2, c: rS }, e: { r: signStartRow + 2, c: rE } });

        // Baris r+3: "RSUD dr.H.KOESNADI BONDOWOSO" (kiri)
        merges.push({ s: { r: signStartRow + 3, c: lS }, e: { r: signStartRow + 3, c: lE } });

        // Baris r+6: Nama Direktur (kiri) & Nama Pengurus Barang (kanan)
        merges.push({ s: { r: signStartRow + 6, c: lS }, e: { r: signStartRow + 6, c: lE } });
        merges.push({ s: { r: signStartRow + 6, c: rS }, e: { r: signStartRow + 6, c: rE } });

        // Baris r+7: Pembina Tk.I-IV/b (kiri) & NIP Pengurus Barang (kanan)
        merges.push({ s: { r: signStartRow + 7, c: lS }, e: { r: signStartRow + 7, c: lE } });
        merges.push({ s: { r: signStartRow + 7, c: rS }, e: { r: signStartRow + 7, c: rE } });

        // Baris r+8: NIP Direktur (kiri)
        merges.push({ s: { r: signStartRow + 8, c: lS }, e: { r: signStartRow + 8, c: lE } });

        return merges;
    }

    /**
     * Menerapkan style baku (putih bersih, tanpa border, alignment tengah, bold, underline) pada 9 baris tanda tangan.
     */
    function applySignatureBlockStyling(ws, signStartRow, numCols) {
        for (let offset = 0; offset < 9; offset++) {
            const r = signStartRow + offset;
            for (let c = 0; c < numCols; c++) {
                const cellRef = getColName(c) + (r + 1);
                if (!ws[cellRef]) {
                    ws[cellRef] = { v: "", t: "s" };
                }
                const cell = ws[cellRef];
                const hasText = cell.v && String(cell.v).trim() !== '';

                cell.s = {
                    fill: { fgColor: { rgb: "FFFFFF" } },
                    font: {
                        name: "Calibri",
                        sz: (offset === 6) ? 10.5 : (offset === 7 || offset === 8 ? 9.5 : 10),
                        bold: (offset === 1 || offset === 2 || offset === 3 || offset === 6),
                        underline: (offset === 6 && hasText),
                        color: { rgb: "000000" }
                    },
                    alignment: {
                        vertical: "center",
                        horizontal: "center",
                        wrapText: false
                    },
                    border: null
                };
            }
        }
    }

    // HELPER GENERATE UNIQUE GROUP KEY (PER TAHUN, PER TRIWULAN, PER PROGRAM, KEGIATAN, SUB-KEGIATAN, REKENING, & SUB-RINCIAN PMDN 108)
    function getAstapGroupKey(item, fallbackPrefix = 'DEFAULT') {
        const yearKey = item.tahun_perolehan ? String(item.tahun_perolehan) : '-';
        const twKey = item.triwulan ? String(item.triwulan).replace(/[\s_]/g, '').toUpperCase() : '-';
        const progKey = item.program_kode || '-';
        const kegKey = item.kegiatan_kode || '-';
        const subKegKey = item.sub_kegiatan_kode || '-';
        const rekKey = item.rekening_kode || '-';
        const subRincianKey = item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : fallbackPrefix));
        
        return `${yearKey}___${twKey}___${progKey}___${kegKey}___${subKegKey}___${rekKey}___${subRincianKey}`;
    }

    // HELPER FORMAT DATE DD/MM/YYYY
    function formatAstapDate(val) {
        if (!val || val === '-' || val === '') return '-';
        if (/^\d{2}\/\d{2}\/\d{4}$/.test(val)) return val;
        const match = String(val).match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (match) {
            return `${match[3]}/${match[2]}/${match[1]}`;
        }
        const d = new Date(val);
        if (!isNaN(d.getTime())) {
            const day = String(d.getDate()).padStart(2, '0');
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const year = d.getFullYear();
            return `${day}/${month}/${year}`;
        }
        return val;
    }

    // HELPER FUNGSI UNTUK MENGAMBIL NIBAR DARI ASTAP REGISTERS (DENGAN FALLBACK)
    function getAstapNibar(item, subItem = null, idx = 0) {
        let spec = item ? item.spesifikasi_json : null;
        if (typeof spec === 'string') {
            try { spec = JSON.parse(spec); } catch (e) { spec = {}; }
        }

        // 1. Cek subItem registers jika ada
        if (subItem && subItem.registers && Array.isArray(subItem.registers) && subItem.registers.length > 0) {
            const list = subItem.registers.map(r => r.nibar || r.no_register).filter(Boolean);
            if (list.length > 0) return list.join(', ');
        }

        // 2. Cek item.registers (dari relasi astaps register)
        if (item && item.registers && Array.isArray(item.registers) && item.registers.length > 0) {
            if (subItem && item.registers[idx] && (item.registers[idx].nibar || item.registers[idx].no_register)) {
                return item.registers[idx].nibar || item.registers[idx].no_register;
            }
            const list = item.registers.map(r => r.nibar || r.no_register).filter(Boolean);
            if (list.length > 0) return list.join(', ');
        }

        // 3. Fallback ke property kapitalisasi_nibar / nibar
        return (subItem && (subItem.gedung_kapitalisasi_nibar || subItem.jaringan_kapitalisasi_nibar || subItem.nibar))
            || (item && (item.gedung_kapitalisasi_nibar || item.jaringan_kapitalisasi_nibar || (spec ? spec.kapitalisasi_nibar : null) || item.nibar))
            || '-';
    }

    // STYLING ENGINE MASTER 4 LANGKAH (LANGKAH 1 s/d 4)
    function applyUnified4StepMasterSheetStyling(ws, rowCount, colCount, kibL3ColCount, titleRowCount = 5, hasSignature = false) {
        const thinBorder = {
            top: { style: "thin", color: { rgb: "64748B" } },
            bottom: { style: "thin", color: { rgb: "64748B" } },
            left: { style: "thin", color: { rgb: "64748B" } },
            right: { style: "thin", color: { rgb: "64748B" } }
        };

        const headerStartRow = titleRowCount;
        const headerEndRow = titleRowCount + 4;

        const l3Start = 15;
        const l3End = 15 + kibL3ColCount - 1;
        const l4Start = 15 + kibL3ColCount;
        const footerRowIdx = hasSignature ? (rowCount - 1 - 9) : (rowCount - 1);

        for (let r = 0; r < rowCount; r++) {
            if (hasSignature && r > footerRowIdx) {
                continue; // 9 baris tanda tangan ditangani khusus oleh applySignatureBlockStyling
            }
            for (let c = 0; c < colCount; c++) {
                const cellRef = getColName(c) + (r + 1);
                if (!ws[cellRef]) {
                    ws[cellRef] = { v: "", t: "s" };
                }

                const cell = ws[cellRef];
                let fill = "FFFFFF";
                let fontColor = "0F172A";
                let bold = false;
                let align = "center";
                let border = thinBorder;
                let fontSize = 9.5;
                let numFmt = null;

                // 1. BANNER JUDUL UTAMA (BARIS r < titleRowCount)
                if (r < titleRowCount) {
                    fill = "FFFFFF"; // White clean header background sesuai screenshot
                    fontColor = "000000";
                    bold = true;
                    fontSize = (r === 0 || r === 1) ? 12 : (r === 2 ? 11 : 10.5);
                    border = null;
                }
                // 2. HEADER TABEL 4 LANGKAH (BARIS r=headerStartRow s/d headerEndRow)
                else if (r >= headerStartRow && r <= headerEndRow) {
                    bold = true;
                    fontSize = r === headerStartRow ? 10.5 : (r === headerEndRow ? 9 : 9.5);
                    fontColor = "0F172A";

                    if (c === 0) {
                        fill = "D7E4BC"; // NO (Hijau Pastel)
                    }
                    // LANGKAH 1: PENGANGGARAN SIPD
                    else if (c >= 1 && c <= 2) {
                        fill = (r === headerStartRow) ? "D7E4BC" : "EAF1DD"; // Program (Hijau Pastel)
                    } else if (c >= 3 && c <= 4) {
                        fill = (r === headerStartRow) ? "FDE9D9" : "FFF2E8"; // Kegiatan (Peach / Soft Orange)
                    } else if (c >= 5 && c <= 6) {
                        fill = (r === headerStartRow) ? "E4DFEC" : "F2EEF8"; // Sub Kegiatan (Soft Lavender)
                    }
                    // LANGKAH 2: BELANJA MODAL & PMDN 108 (BLUE SOFT - SESUAI GAMBAR 1)
                    else if (c >= 7 && c <= 14) {
                        fill = (r === headerEndRow) ? "DBEAFE" : "BFDBFE"; // Kolom 8 s/d 15 Header Biru
                    }
                    // LANGKAH 3: RINCIAN KIB PER KATEGORI (SESUAI GAMBAR 2)
                    else if (c >= l3Start && c <= l3End) {
                        if (r === headerStartRow) {
                            fill = "D7E4BC"; // Top Banner Hijau Pastel
                        } else if (c === 15 || (c >= 28 && c <= 34 && colCount <= 49) || (c >= 36 && c <= 39)) {
                            fill = "D7E4BC"; // Sub headers Hijau Pastel (Nama Barang, Volume, Nilai Satuan, Admin Proyek)
                        } else {
                            fill = "FDE9D9"; // Sub headers Peach (Kode Barang, Spesifikasi, Riwayat Pembelian, SP2D, BAST, Ruang, dll)
                        }
                    }
                    // LANGKAH 4: REKANAN PENYEDIA & PPK (PEACH - SESUAI GAMBAR 3)
                    else if (c >= l4Start) {
                        fill = "FDE9D9"; // Peach header sesuai gambar 3
                    }
                }
                // 3. BARIS FOOTER / TOTAL
                else if (r === footerRowIdx) {
                    fill = "93C5FD"; // Soft Blue Background (sesuai gambar format baku)
                    fontColor = "0F172A";
                    bold = true;
                    fontSize = 10;
                    border = {
                        top: { style: "thin", color: { rgb: "0F172A" } },
                        bottom: { style: "double", color: { rgb: "0F172A" } },
                        left: { style: "thin", color: { rgb: "64748B" } },
                        right: { style: "thin", color: { rgb: "64748B" } }
                    };
                    if (typeof cell.v === 'number') {
                        align = "right";
                        if (cell.v >= 1000) {
                            numFmt = "Rp #,##0.00";
                        } else {
                            numFmt = "#,##0";
                        }
                    } else {
                        align = "center";
                    }
                }
                // 4. BARIS DATA BIASA
                else {
                    if (c >= 1 && c <= 2) {
                        fill = (r % 2 === 0) ? "F4F9EC" : "FFFFFF"; // Soft Green tint
                    } else if (c >= 3 && c <= 4) {
                        fill = (r % 2 === 0) ? "FFF7F2" : "FFFFFF"; // Soft Peach tint
                    } else if (c >= 5 && c <= 6) {
                        fill = (r % 2 === 0) ? "F8F6FC" : "FFFFFF"; // Soft Lavender tint
                    } else if (c >= 7 && c <= 14) {
                        fill = (r % 2 === 0) ? "EFF6FF" : "FFFFFF"; // Soft Blue tint
                    } else if (c >= l3Start && c <= l3End) {
                        fill = (r % 2 === 0) ? "FFFFFF" : "F8FAFC"; // Clean White & Slate tint
                    } else if (c >= l4Start) {
                        fill = (r % 2 === 0) ? "FFFBEB" : "FFFFFF"; // Soft Peach/Cream tint
                    }

                    if (typeof cell.v === 'number') {
                        align = "right";
                        if (cell.v > 1000) {
                            numFmt = "Rp #,##0";
                        }
                    } else if (c === 2 || c === 4 || c === 6 || c === 8 || c === 10 || c === 12 || c === l3Start || c === (l4Start) || c === (l4Start + 1) || c === (l4Start + 4)) {
                        align = "left"; // Text Uraian/Nama -> Left align
                    } else {
                        align = "center";
                    }

                    // Highlight Kolom Realisasi Total Belanja Modal (Kolom 14 & 15)
                    if (c === 13 || c === 14) {
                        fill = "DBEAFE"; // Blue highlight total realisasi
                        bold = true;
                    }
                }

                cell.s = {
                    font: { name: "Calibri", sz: fontSize, bold: bold, color: { rgb: fontColor } },
                    alignment: { horizontal: align, vertical: "center", wrapText: true },
                    fill: { fgColor: { rgb: fill } },
                    border: border
                };
                if (numFmt) {
                    cell.z = numFmt;
                }
            }
        }
    }

    function resolveItemCategory(item) {
        if (!item) return 'KIB B';

        // 1. Cek kode barang / jenis aset terlebih dahulu untuk KIB yang mutlak sesuai PMDN 108 (termasuk objek kemitraan 1.5.2)
        const kode = String(item.kode_barang || item.kode_108 || item.jenis_aset_kode || '').trim();
        const isKemitraanTanah = kode.startsWith('1.5.2.01.01.01.001') || kode.startsWith('1.5.2.01.01.02.001');
        const isKemitraanMesin = kode.startsWith('1.5.2.01.01.01.002') || kode.startsWith('1.5.2.01.01.02.002');
        const isKemitraanGedung = kode.startsWith('1.5.2.01.01.01.003') || kode.startsWith('1.5.2.01.01.02.003');
        const isKemitraanJaringan = kode.startsWith('1.5.2.01.01.01.004') || kode.startsWith('1.5.2.01.01.02.004');
        const isKemitraanLainnya = kode.startsWith('1.5.2.01.01.01.005') || kode.startsWith('1.5.2.01.01.02.005');

        if (kode.startsWith('1.5.4')) return 'ASET LAIN';
        if (kode.startsWith('1.5.3')) return 'ATB';
        if (kode.startsWith('1.3.1') || isKemitraanTanah) return 'KIB A';
        if (kode.startsWith('1.3.3') || isKemitraanGedung) return 'KIB C';
        if (kode.startsWith('1.3.4') || isKemitraanJaringan) return 'KIB D';
        if (kode.startsWith('1.3.6')) return 'KIB F';

        // 2. Kategori tekstual eksplisit (kecuali EXTRACOM yang nanti dicek validitasnya)
        if (item.category) {
            const cUpper = item.category.toUpperCase().trim();
            if (cUpper === 'ASET LAIN' || cUpper === 'ASET LAINNYA' || cUpper === 'ASET LAIN-LAIN' || cUpper.includes('1.5.4')) return 'ASET LAIN';
            if (cUpper === 'KIB A' || cUpper === 'A' || cUpper.includes('TANAH')) return 'KIB A';
            if (cUpper === 'KIB C' || cUpper === 'C' || cUpper.includes('GEDUNG') || cUpper.includes('BANGUNAN')) return 'KIB C';
            if (cUpper === 'KIB D' || cUpper === 'D' || cUpper.includes('JALAN') || cUpper.includes('JARINGAN')) return 'KIB D';
            if (cUpper === 'KIB F' || cUpper === 'F' || cUpper.includes('KDP') || cUpper.includes('KONSTRUKSI')) return 'KIB F';
            if (cUpper === 'ATB' || cUpper.includes('TIDAK BERWUJUD') || cUpper.includes('1.5.3')) return 'ATB';
        }

        // 3. Hanya KIB B (Peralatan & Mesin) atau KIB E (Aset Tetap Lainnya) yang boleh menjadi EXTRACOM
        const isExtracom = item.is_extracomtable === true || item.is_extracomtable === 1 || item.is_extracomtable === '1' || (item.category && item.category.toUpperCase() === 'EXTRACOM');
        if (isExtracom && (kode.startsWith('1.3.2') || kode.startsWith('1.3.5') || isKemitraanMesin || isKemitraanLainnya || !kode)) {
            return 'EXTRACOM';
        }

        if (kode.startsWith('1.3.2') || isKemitraanMesin) return 'KIB B';
        if (kode.startsWith('1.3.5') || isKemitraanLainnya) return 'KIB E';

        if (item.category) {
            const cUpper = item.category.toUpperCase().trim();
            if (cUpper === 'KIB B' || cUpper === 'B' || cUpper.includes('MESIN') || cUpper.includes('PERALATAN')) return 'KIB B';
            if (cUpper === 'KIB E' || cUpper === 'E' || (cUpper.includes('LAINNYA') && !cUpper.includes('ASET LAIN'))) return 'KIB E';
        }

        const rekKode = item.rekening_kode || '';
        const rekNama = (item.rekening_nama || '').toUpperCase();
        if (rekKode.startsWith('5.2.01.01') || rekNama.includes('TANAH')) return 'KIB A';
        if (rekKode.startsWith('5.2.01.02') || rekNama.includes('PERALATAN') || rekNama.includes('MESIN')) return 'KIB B';
        if (rekKode.startsWith('5.2.01.03') || rekNama.includes('GEDUNG') || rekNama.includes('BANGUNAN')) return 'KIB C';
        if (rekKode.startsWith('5.2.01.04') || rekNama.includes('JALAN') || rekNama.includes('JARINGAN') || rekNama.includes('IRIGASI')) return 'KIB D';
        if (rekKode.startsWith('5.2.01.05') || rekNama.includes('ASET TETAP LAINNYA')) return 'KIB E';
        if (rekKode.startsWith('5.2.01.06') || rekNama.includes('KONSTRUKSI') || rekNama.includes('KDP')) return 'KIB F';
        if (rekKode.startsWith('5.2.01.07') || rekKode.startsWith('5.2.05') || rekNama.includes('TIDAK BERWUJUD') || rekNama.includes('ATB')) return 'ATB';

        const nama = (item.nama_barang || '').toUpperCase();
        if (nama.includes('TANAH')) return 'KIB A';
        if (nama.includes('GEDUNG') || nama.includes('BANGUNAN')) return 'KIB C';
        if (nama.includes('JALAN') || nama.includes('IRIGASI') || nama.includes('JARINGAN')) return 'KIB D';
        if (nama.includes('GOODWILL') || nama.includes('LISENSI') || nama.includes('FRANCHISE') || nama.includes('FRENCHISE') || nama.includes('HAK CIPTA') || nama.includes('TIDAK BERWUJUD')) return 'ATB';
        if (nama.includes('PENGERJAAN') || nama.includes('KDP')) return 'KIB F';
        if (nama.includes('TRACTOR') || nama.includes('KENDARAAN') || nama.includes('MESIN') || nama.includes('ALAT') || nama.includes('AMBULANS')) return 'KIB B';

        return 'KIB B';
    }

    let isExportingAstap = false;
    function exportAstapToExcel(params = {}) {
        if (isExportingAstap) return;
        isExportingAstap = true;

        if (typeof XLSX === 'undefined') {
            alert('⚠️ Pustaka Excel sedang dimuat, silakan coba 1 detik lagi...');
            isExportingAstap = false;
            return;
        }

        const rawAstaps = window.__simatAstaps || [];
        const wb = XLSX.utils.book_new();

        const filterYear = params.year || 'all';
        const filterTw = params.triwulan || 'all';
        const filterCat = params.category || 'all';

        // Filter data berdasarkan Tahun, Triwulan, dan Klasifikasi KIB (Khusus Belanja Modal untuk SIPENERBANG)
        let filteredAstaps = rawAstaps.filter(item => {
            if (item.sumber_dana && item.sumber_dana !== 'belanja_modal') {
                return false;
            }
            const matchYear = filterYear === 'all' || String(item.tahun_perolehan) === String(filterYear);
            
            let matchTw = true;
            if (filterTw !== 'all') {
                const targetKey = filterTw.replace(/[\s_]/g, '').toUpperCase(); // 'TWI', 'TW1', etc
                const itemTw = (item.triwulan || 'TWI').replace(/[\s_]/g, '').toUpperCase();
                matchTw = (itemTw === targetKey) ||
                          (targetKey === 'TWI' && itemTw === 'TW1') || (targetKey === 'TW1' && itemTw === 'TWI') ||
                          (targetKey === 'TWII' && itemTw === 'TW2') || (targetKey === 'TW2' && itemTw === 'TWII') ||
                          (targetKey === 'TWIII' && itemTw === 'TW3') || (targetKey === 'TW3' && itemTw === 'TWIII') ||
                          (targetKey === 'TWIV' && itemTw === 'TW4') || (targetKey === 'TW4' && itemTw === 'TWIV');
            }

            const itemCat = resolveItemCategory(item);
            const matchCategory = (filterCat === 'all' || filterCat === 'REKAP') || (itemCat === filterCat);
            return matchYear && matchTw && matchCategory;
        });

        // Kelompokkan data per Kategori Aset (Dengan Dukungan Pemilahan Item KIB B vs EXTRACOM)
        const categories = {
            'KIB A': [],
            'KIB B': [],
            'KIB C': [],
            'KIB D': [],
            'KIB E': [],
            'KIB F': [],
            'ATB': [],
            'EXTRACOM': []
        };

        filteredAstaps.forEach(item => {
            const cat = resolveItemCategory(item);
            if (categories[cat]) {
                categories[cat].push(item);
            } else {
                categories['KIB B'].push(item);
            }
        });

        // Label Dinamis untuk Header Laporan BAST
        let twLabel = "KESELURUHAN (TAHUNAN)";
        if (filterTw === 'TW I' || filterTw === 'TW1') twLabel = "TRIWULAN I (JANUARI - MARET)";
        else if (filterTw === 'TW II' || filterTw === 'TW2') twLabel = "TRIWULAN II (APRIL - JUNI)";
        else if (filterTw === 'TW III' || filterTw === 'TW3') twLabel = "TRIWULAN III (JULI - SEPTEMBER)";
        else if (filterTw === 'TW IV' || filterTw === 'TW4') twLabel = "TRIWULAN IV (OKTOBER - DESEMBER)";

        const yearLabel = filterYear === 'all' ? (new Date().getFullYear()) : filterYear;
        const bannerHeader = `REKAPITULASI REALISASI BELANJA MODAL ASET TETAP (${twLabel}) TAHUN ANGGARAN ${yearLabel}`;

        const ppkNama = (filteredAstaps.find(a => cleanDash(a.ppk_nama) !== '-') || {}).ppk_nama || "dr. YUS PRIYATNA ADRYANTO,Sp.P,FISR";
        const ppkNip  = (filteredAstaps.find(a => cleanNip(a.ppk_nip) !== '-') || {}).ppk_nip || "19771002 200604 1 007";
        const signDate = getReportSignDate(filterTw, filterYear);

        // ------------------------------------------------------------------------
        // 1. REKAPITULASI DYNAMIS (LENGKAP 9 KOLOM: ANGGARAN, REALISASI, SELISIH, PERSENTASE & TANDA TANGAN)
        // ------------------------------------------------------------------------
        function getCategorySummary(kibKey, isMesin = false) {
            const items = categories[kibKey] || [];
            let totalReal = 0;
            let totalAngg = 0;
            let totalUnits = 0;

            const groups = {};
            items.forEach(it => {
                const groupKey = getAstapGroupKey(it, 'DEFAULT');
                if (!groups[groupKey]) groups[groupKey] = [];
                groups[groupKey].push(it);
            });

            Object.keys(groups).forEach(groupKey => {
                const groupItems = groups[groupKey];
                const groupReal = groupItems.reduce((acc, it) => acc + (parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0), 0);
                let groupAngg = 0;
                groupItems.forEach(it => {
                    groupAngg += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0));
                });
                
                totalReal += groupReal;
                totalAngg += groupAngg;

                groupItems.forEach(it => {
                    let spec = it.spesifikasi_json;
                    if (typeof spec === 'string') {
                        try { spec = JSON.parse(spec); } catch (e) { spec = {}; }
                    }
                    if (isMesin && spec && Array.isArray(spec.mesin_items) && spec.mesin_items.length > 0) {
                        spec.mesin_items.forEach(mi => {
                            totalUnits += Math.max(1, parseInt(mi.mesin_jumlah_barang) || 1);
                        });
                    } else if (spec && Array.isArray(spec.gedung_items) && spec.gedung_items.length > 0) {
                        spec.gedung_items.forEach(gi => {
                            totalUnits += Math.max(1, parseInt(gi.gedung_jumlah_bangunan) || 1);
                        });
                    } else if (spec && Array.isArray(spec.tanah_items) && spec.tanah_items.length > 0) {
                        spec.tanah_items.forEach(ti => {
                            totalUnits += Math.max(1, parseInt(ti.tanah_jumlah_bidang) || 1);
                        });
                    } else {
                        totalUnits += parseInt(it.jumlah_volume) || parseInt(it.jumlah_unit) || 1;
                    }
                });
            });

            const selisih = Math.max(0, totalAngg - totalReal);
            const persen = totalAngg > 0 ? ((totalReal / totalAngg) * 100).toFixed(2) + '%' : (totalReal > 0 ? '100.00%' : '0.00%');

            return {
                totalReal,
                totalAngg,
                totalUnits,
                selisih,
                persen,
                itemCount: items.length
            };
        }

        const kibASummary = getCategorySummary('KIB A', false);
        const kibBSummary = getCategorySummary('KIB B', true);
        const kibCSummary = getCategorySummary('KIB C', false);
        const kibDSummary = getCategorySummary('KIB D', false);
        const kibESummary = getCategorySummary('KIB E', false);
        const kibFSummary = getCategorySummary('KIB F', false);
        const atbSummary  = getCategorySummary('ATB', false);
        const extSummary  = getCategorySummary('EXTRACOM', true);

        const grandTotalAnggaran  = kibASummary.totalAngg + kibBSummary.totalAngg + kibCSummary.totalAngg + kibDSummary.totalAngg + kibESummary.totalAngg + kibFSummary.totalAngg + atbSummary.totalAngg + extSummary.totalAngg;
        const grandTotalRealisasi = kibASummary.totalReal + kibBSummary.totalReal + kibCSummary.totalReal + kibDSummary.totalReal + kibESummary.totalReal + kibFSummary.totalReal + atbSummary.totalReal + extSummary.totalReal;
        const grandTotalUnits     = kibASummary.totalUnits + kibBSummary.totalUnits + kibCSummary.totalUnits + kibDSummary.totalUnits + kibESummary.totalUnits + kibFSummary.totalUnits + atbSummary.totalUnits + extSummary.totalUnits;
        const grandTotalSelisih   = Math.max(0, grandTotalAnggaran - grandTotalRealisasi);
        const grandTotalPersen    = grandTotalAnggaran > 0 ? ((grandTotalRealisasi / grandTotalAnggaran) * 100).toFixed(2) + '%' : (grandTotalRealisasi > 0 ? '100.00%' : '0.00%');

        const bannerHeaderTw = filterTw === 'all' 
            ? ("KESELURUHAN (TAHUNAN) TAHUN ANGGARAN " + yearLabel)
            : (twLabel + " TAHUN ANGGARAN " + yearLabel);

        const rekapData = [
            // r0: Judul Laporan Baris 1
            ["PEMERINTAH KABUPATEN BONDOWOSO"],
            // r1: Judul Laporan Baris 2
            ["RUMAH SAKIT UMUM DAERAH dr. H. KOESNANDI"],
            // r2: Judul Laporan Baris 3
            ["REKAPITULASI REALISASI BELANJA MODAL ASET TETAP TAHUN ANGGARAN " + yearLabel],
            // r3: Judul Laporan Baris 4 (Periode)
            [bannerHeaderTw],
            // r4: Baris Kosong Pemisah
            [""],
            // r5: Header Tabel (9 Kolom)
            [
                "NO",
                "KELOMPOK / KATEGORI ASET",
                "KODE REKENING BELANJA",
                "JUMLAH ITEM / UNIT",
                "JUMLAH ANGGARAN (Rp)",
                "JUMLAH REALISASI (Rp)",
                "SELISIH / SISA (Rp)",
                "PERSENTASE",
                "KETERANGAN"
            ],
            // r6: KIB A
            [
                "1", "2. A - TANAH (KIB A)", "5.2.02.01.01.0001",
                kibASummary.totalUnits + " Bidang", kibASummary.totalAngg, kibASummary.totalReal, kibASummary.selisih, kibASummary.persen,
                "Lahan RSUD Hak Pakai BPN"
            ],
            // r7: KIB B
            [
                "2", "3. B - PERALATAN DAN MESIN (KIB B >= Rp 300.000)", "5.2.02.02.01.0005",
                kibBSummary.totalUnits + " Unit", kibBSummary.totalAngg, kibBSummary.totalReal, kibBSummary.selisih, kibBSummary.persen,
                "Alat Kedokteran, Komputer & Mesin"
            ],
            // r8: KIB C
            [
                "3", "4. C - GEDUNG DAN BANGUNAN (KIB C)", "5.2.02.03.01.0008",
                kibCSummary.totalUnits + " Bangunan", kibCSummary.totalAngg, kibCSummary.totalReal, kibCSummary.selisih, kibCSummary.persen,
                "Gedung Rawat Inap & Fasilitas Medis"
            ],
            // r9: KIB D
            [
                "4", "5. D - JALAN, IRIGASI DAN JARINGAN (KIB D)", "5.2.02.04.01.0004",
                kibDSummary.totalUnits + " Ruas / Jaringan", kibDSummary.totalAngg, kibDSummary.totalReal, kibDSummary.selisih, kibDSummary.persen,
                "Jaringan Pipa, IPAL & Instalasi Listrik"
            ],
            // r10: KIB E
            [
                "5", "6. E - ASET TETAP LAINNYA (KIB E)", "5.2.02.05.01.0002",
                kibESummary.totalUnits + " Unit / Buku", kibESummary.totalAngg, kibESummary.totalReal, kibESummary.selisih, kibESummary.persen,
                "Buku Medis, Koleksi & Seni Budaya"
            ],
            // r11: KIB F
            [
                "6", "7. F - KONSTRUKSI DALAM PENGERJAAN (KIB F)", "5.2.02.06.01.0001",
                kibFSummary.totalUnits + " Bangunan", kibFSummary.totalAngg, kibFSummary.totalReal, kibFSummary.selisih, kibFSummary.persen,
                "Proyek Fisik Konstruksi KDP"
            ],
            // r12: ATB
            [
                "7", "8. ATB - ASET TIDAK BERWUJUD (ATB / 1.5.3)", "5.2.02.08.01.0005",
                atbSummary.totalUnits + " Lisensi / Item", atbSummary.totalAngg, atbSummary.totalReal, atbSummary.selisih, atbSummary.persen,
                "Software SIMRS, Aplikasi & Lisensi"
            ],
            // r13: EXTRACOM
            [
                "8", "9. EXTRACOM - EKSTRAKOMTABEL (< Rp 300.000)", "5.2.02.02.01.0099",
                extSummary.totalUnits + " Barang", extSummary.totalAngg, extSummary.totalReal, extSummary.selisih, extSummary.persen,
                "Peralatan & Barang Kecil < Rp 300.000"
            ],
            // r14: Footer Total Row (JUMLAH)
            [
                "JUMLAH TOTAL REALISASI BELANJA MODAL", "", "",
                grandTotalUnits + " Item/Unit Total",
                grandTotalAnggaran,
                grandTotalRealisasi,
                grandTotalSelisih,
                grandTotalPersen,
                "Laporan Realisasi " + twLabel + " " + yearLabel
            ],
        ];

        // Tanda Tangan Rekapitulasi (Format Baku RSUD Koesnadi)
        const rekapSignStartRow = rekapData.length;
        const rekapSignRows = buildKibSignatureRows(9, 5, ppkNama, ppkNip, signDate, 1);
        rekapSignRows.forEach(r => rekapData.push(r));

        const wsRekap = XLSX.utils.aoa_to_sheet(rekapData);

        // Lebar Kolom yang Proporsional & Rapi (9 Kolom)
        wsRekap['!cols'] = [
            {wch: 6},   // c0: NO
            {wch: 48},  // c1: KELOMPOK / KATEGORI ASET
            {wch: 24},  // c2: KODE REKENING BELANJA
            {wch: 22},  // c3: JUMLAH ITEM / UNIT
            {wch: 25},  // c4: JUMLAH ANGGARAN (Rp)
            {wch: 25},  // c5: JUMLAH REALISASI (Rp)
            {wch: 22},  // c6: SELISIH / SISA (Rp)
            {wch: 16},  // c7: PERSENTASE (%)
            {wch: 40}   // c8: KETERANGAN
        ];

        // Merge Cells Rekapitulasi (Title, Footer, & Tanda Tangan Lurus Presisi)
        wsRekap['!merges'] = [
            // Title Banners (r0 - r3, c0 s/d c8)
            { s: { r: 0, c: 0 }, e: { r: 0, c: 8 } },
            { s: { r: 1, c: 0 }, e: { r: 1, c: 8 } },
            { s: { r: 2, c: 0 }, e: { r: 2, c: 8 } },
            { s: { r: 3, c: 0 }, e: { r: 3, c: 8 } },

            // Footer Total Banner (r14: c0 s/d c2)
            { s: { r: 14, c: 0 }, e: { r: 14, c: 2 } },

            // Tanda Tangan Rekapitulasi (c1 s/d c3 kiri, c5 s/d c8 kanan)
            ...getKibSignatureMerges(rekapSignStartRow, 9, 5, 1, 3, 8)
        ];

        applyRekapSheetStyling(wsRekap, rekapData.length, 9, 5, 14, rekapSignStartRow);
        applySignatureBlockStyling(wsRekap, rekapSignStartRow, 9);
        if (filterCat === 'all' || filterCat === 'REKAP') {
            XLSX.utils.book_append_sheet(wb, wsRekap, filterCat === 'all' ? "1. Rekapitulasi" : "Rekapitulasi Realisasi");
        }

        // HELPER FUNGSI UNTUK MENGAMBIL DATA LANGKAH 1 & LANGKAH 2 (KOLOM 1-15)
        function getCommonColumns(item, idx) {
            const totalVal = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || 0);
            const anggaranVal = typeof item.jumlah_anggaran === 'number' ? item.jumlah_anggaran : (parseFloat(item.jumlah_anggaran) || totalVal);
            return [
                idx + 1,
                item.program_kode || '-',
                item.program_nama || '-',
                item.kegiatan_kode || '-',
                item.kegiatan_nama || '-',
                item.sub_kegiatan_kode || '-',
                item.sub_kegiatan_nama || '-',
                item.rekening_kode || '-',
                item.rekening_nama || '-',
                item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '-'),
                item.jenis_aset_nama || '-',
                item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : '-'),
                item.sub_rincian_nama || '-',
                anggaranVal,
                totalVal,
            ];
        }

        // HELPER FUNGSI UNTUK MENGAMBIL DATA LANGKAH 4 (REKANAN PENYEDIA & PPK)
        function getStep4Columns(item, isSpecial = false) {
            let spec = item.spesifikasi_json;
            if (typeof spec === 'string') {
                try { spec = JSON.parse(spec); } catch (e) { spec = {}; }
            }
            const noHpWa = cleanDash(item.penyedia_telepon) !== '-' ? item.penyedia_telepon 
                         : ((spec && cleanDash(spec.penyedia_telepon) !== '-') ? spec.penyedia_telepon 
                         : (cleanDash(item.penyedia_kontak) !== '-' ? item.penyedia_kontak 
                         : ((spec && cleanDash(spec.penyedia_kontak) !== '-') ? spec.penyedia_kontak 
                         : (cleanDash(item.telepon) !== '-' ? item.telepon 
                         : (cleanDash(item.no_hp) !== '-' ? item.no_hp : '-')))));

            const isBelanjaBarangItem = item.sumber_dana === 'belanja_barang' || item.sumber_dana_raw === 'belanja_barang';
            const defaultItemPpkNama = isBelanjaBarangItem ? 'BUDI HARTONO, S.Sos' : ppkNama;
            const defaultItemPpkNip  = isBelanjaBarangItem ? '19760229 200801 1 010' : ppkNip;

            const rawPpkNama = (item.ppk_nama && cleanDash(item.ppk_nama) !== '-') ? item.ppk_nama 
                             : ((spec && cleanDash(spec.ppk_nama) !== '-') ? spec.ppk_nama : defaultItemPpkNama);
            const rawPpkNip  = (item.ppk_nip && cleanDash(item.ppk_nip) !== '-') ? item.ppk_nip 
                             : ((spec && cleanDash(spec.ppk_nip) !== '-') ? spec.ppk_nip : defaultItemPpkNip);

            const rowPpkNama = cleanDash(rawPpkNama || defaultItemPpkNama || '-');
            const rowPpkNip  = cleanNip(rawPpkNip || defaultItemPpkNip || '-');

            if (isSpecial) {
                return [
                    item.penyedia_nama || '-',
                    item.penyedia_pemilik || '-',
                    noHpWa,
                    item.penyedia_rekening_nama || (item.penyedia_nama || '-'),
                    item.penyedia_rekening_nomor || '-',
                    item.penyedia_alamat || '-',
                    rowPpkNama,
                    rowPpkNip,
                    item.keterangan_tambahan || item.keterangan || '-'
                ];
            }

            return [
                item.penyedia_nama || '-',
                item.penyedia_pemilik || '-',
                item.penyedia_rekening_nama || (item.penyedia_nama || '-'),
                item.penyedia_rekening_nomor || '-',
                item.penyedia_alamat || '-',
                rowPpkNama,
                rowPpkNip,
                item.keterangan_tambahan || item.keterangan || '-'
            ];
        }

        // ------------------------------------------------------------------------
        // 2. KIB A (TANAH) - COMPLETE 4-STEP MASTER SHEET (49 KOLOM SESUAI FORMAT BAKU)
        // ------------------------------------------------------------------------
        const kibATitleRows = getKibTitleRows("TANAH", yearLabel, filterTw);
        const kibARows = [
            ...kibATitleRows,
            [
                "NO",
                "Program Pengadaan SIPD", "",
                "Kegiatan Pengadaan SIPD", "",
                "Sub Kegiatan Pengadaan SIPD", "",
                "BELANJA MODAL", "", "", "", "", "", "", "",
                "RINCIAN BELANJA MODAL SESUAI SPK / SURAT PESANAN / KWITANSI / INVOICE / " + yearLabel, "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "",
                "Letak / Alamat Barang",
                "PIHAK PENYEDIA", "", "", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            [
                "",
                "", "",
                "", "",
                "", "",
                "Rekening Belanja Untuk Pengadaan SIPD", "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH ANGGARAN (Rp)",
                "JUMLAH REALISASI (Rp)",
                "NAMA BARANG\n(Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang\n(Kode Sub Sub Rincian Objek PMDN 108)",
                "Status Tanah", "", "",
                "Riwayat Pembelian", "", "", "", "", "", "", "",
                "Kondisi\n(B/KB/RB)",
                "Penggunaan",
                "VOLUME", "",
                "Nilai Barang (Rp)", "", "",
                "Total Nilai Barang (Rp)",
                "SP2D", "",
                "BAST pada SPK/Surat Pesanan/Kwitansi/Invoice", "",
                "",
                "", "", "", "", "",
                "", "",
                ""
            ],
            [
                "",
                "Kode", "Nama Program",
                "Kode", "Nama Kegiatan Pengadaan",
                "Kode", "Nama Sub Kegiatan Pengadaan",
                "Kode Rek", "Nama Belanja Pengadaan",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "",
                "",
                "",
                "",
                "Hak Tanah\n(Hak Pakai / Hak Pengelolaan)", "Sertifikat", "",
                "SPK", "", "Surat Pesanan", "", "Kwitansi", "", "Invoice (Tanggal dan Nomor)", "",
                "",
                "",
                "Jumlah Bidang Tanah", "Luas Tanah (m²)",
                "Nilai Perencanaan (Rp)", "Nilai Fisik (Rp)", "Nilai Pengawasan",
                "36 = 33+34+35",
                "", "",
                "", "",
                "",
                "Nama Penyedia", "Pemilik Penyedia", "Rekening", "", "Alamat Penyedia",
                "Nama", "NIP",
                ""
            ],
            [
                "",
                "", "",
                "", "",
                "", "",
                "", "",
                "", "",
                "", "",
                "",
                "",
                "",
                "",
                "", "Tanggal", "Nomor",
                "Nomor", "Tanggal", "Nomor", "Tanggal", "Nomor", "Tanggal", "Nomor", "Tanggal",
                "",
                "",
                "", "",
                "", "", "",
                "",
                "NOMOR", "TANGGAL",
                "NOMOR", "TANGGAL",
                "",
                "", "", "Nama Rek", "Nomor Rek", "",
                "", "",
                ""
            ],
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10",
                "11", "12", "13", "14", "15", "16", "17", "18", "19", "20",
                "21", "22", "23", "24", "25", "26", "27", "28", "29", "30",
                "31", "32", "33", "34", "35", "36", "37", "38", "39", "40",
                "41", "42", "43", "44", "45", "46", "47", "48", "49"
            ]
        ];

        // ------------------------------------------------------------------------
        // 2. KIB A (TANAH) - HIERARCHICAL GROUPING SESUAI SUB RINCIAN OBJEK (PMDN 108)
        // ------------------------------------------------------------------------
        const kibAGroups = {};
        categories['KIB A'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.3.1.01.01.01');
            if (!kibAGroups[groupKey]) {
                kibAGroups[groupKey] = [];
            }
            kibAGroups[groupKey].push(item);
        });

        let globalKibANo = 1;
        let kibATotalAnggaran = 0, kibATotalRealisasi = 0, kibATotalUnit = 0, kibATotalLuas = 0;
        let kibATotalPerencanaan = 0, kibATotalFisik = 0, kibATotalPengawasan = 0, kibATotalNilaiBarang = 0;

        Object.keys(kibAGroups).forEach(groupKey => {
            const groupItems = kibAGroups[groupKey];
            const groupRealisasiTotal = groupItems.reduce((acc, it) => acc + (parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0), 0);
            let groupAnggaranTotal = 0;
            groupItems.forEach(it => {
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0));
            });

            kibATotalAnggaran += groupAnggaranTotal;
            kibATotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                let spec = item.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch (e) { spec = {}; }
                }

                const tanahItems = (spec && Array.isArray(spec.tanah_items) && spec.tanah_items.length > 0)
                    ? spec.tanah_items
                    : null;

                if (tanahItems) {
                    tanahItems.forEach((tItem) => {
                        const nilaiPerencanaan = parseFloat(tItem.tanah_nilai_perencanaan) || 0;
                        const nilaiFisik = parseFloat(tItem.tanah_nilai_fisik) || 0;
                        const nilaiPengawasan = parseFloat(tItem.tanah_nilai_pengawasan) || 0;
                        const totalNilaiBidang = (nilaiPerencanaan + nilaiFisik + nilaiPengawasan) || 0;
                        const jumlahBidang = parseInt(tItem.tanah_jumlah_bidang) || 1;
                        const luasM2 = parseFloat(tItem.tanah_luas_m2) || 0;

                        kibATotalUnit += jumlahBidang;
                        kibATotalLuas += luasM2;
                        kibATotalPerencanaan += nilaiPerencanaan;
                        kibATotalFisik += nilaiFisik;
                        kibATotalPengawasan += nilaiPengawasan;
                        kibATotalNilaiBarang += totalNilaiBidang;

                        const rawKondisi = tItem.tanah_kondisi || item.kondisi || 'Baik';
                        const kondisiLabel = rawKondisi === 'B' || rawKondisi === 'Baik' ? 'Baik' 
                                           : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                           : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));

                        let col1to15 = [];
                        if (isFirstRowInGroup) {
                            // Baris Pertama Group Sub Rincian: Isi Lengkap Kolom 1 s/d 15
                            col1to15 = [
                                globalKibANo++,
                                item.program_kode || '-',
                                item.program_nama || '-',
                                item.kegiatan_kode || '-',
                                item.kegiatan_nama || '-',
                                item.sub_kegiatan_kode || '-',
                                item.sub_kegiatan_nama || '-',
                                item.rekening_kode || '-',
                                item.rekening_nama || '-',
                                item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.3.1'),
                                item.jenis_aset_nama || 'TANAH',
                                item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : '-'),
                                item.sub_rincian_nama || '-',
                                groupAnggaranTotal,
                                groupRealisasiTotal
                            ];
                            isFirstRowInGroup = false;
                        } else {
                            // Baris Anak (Sub-Sub Rincian / Bidang ke-2 dst): Kolom 1 s/d 15 Dikosongkan (Blank)
                            col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                        }

                        kibARows.push([
                            ...col1to15,
                            item.nama_barang || '-',
                            item.kode_barang || '-',
                            tItem.tanah_hak || item.hak_tanah || 'Hak Pakai',
                            tItem.tanah_sertifikat_tgl ? formatAstapDate(tItem.tanah_sertifikat_tgl) : (item.sertifikat_tanggal ? formatAstapDate(item.sertifikat_tanggal) : '-'),
                            tItem.tanah_sertifikat_no || item.sertifikat_nomor || '-',
                            item.spk_nomor || '-',
                            formatAstapDate(item.spk_tanggal),
                            item.surat_pesanan_nomor || '-',
                            formatAstapDate(item.surat_pesanan_tanggal),
                            item.kwitansi_nomor || '-',
                            formatAstapDate(item.kwitansi_tanggal),
                            item.faktur_nomor || '-',
                            formatAstapDate(item.faktur_tanggal),
                            kondisiLabel,
                            tItem.tanah_penggunaan || item.penggunaan || 'Bangunan Rumah Sakit & Fasilitas Kesehatan',
                            jumlahBidang,
                            luasM2,
                            nilaiPerencanaan,
                            nilaiFisik,
                            nilaiPengawasan,
                            totalNilaiBidang,
                            item.sp2d_nomor || '-',
                            formatAstapDate(item.sp2d_tanggal),
                            item.bast_dokumen_nomor || '-',
                            formatAstapDate(item.bast_dokumen_tanggal),
                            tItem.tanah_alamat || item.alamat_barang || '-',
                            ...getStep4Columns(item)
                        ]);
                    });
                } else {
                    // Fallback Single Item jika data belum memakai tanah_items array
                    const totalVal = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || 0);
                    const nilaiPerencanaan = parseFloat(item.nilai_perencanaan) || 0;
                    const nilaiFisik = parseFloat(item.nilai_fisik) || totalVal;
                    const nilaiPengawasan = parseFloat(item.nilai_pengawasan) || 0;
                    const totalNilaiBarang = (nilaiPerencanaan + nilaiFisik + nilaiPengawasan) || totalVal;
                    const jumlahBidang = item.jumlah_bidang || (item.jumlah_volume || 1);
                    const luasM2 = parseFloat(item.luas_m2) || 0;

                    kibATotalUnit += jumlahBidang;
                    kibATotalLuas += luasM2;
                    kibATotalPerencanaan += nilaiPerencanaan;
                    kibATotalFisik += nilaiFisik;
                    kibATotalPengawasan += nilaiPengawasan;
                    kibATotalNilaiBarang += totalNilaiBarang;

                    const rawKondisi = item.kondisi || 'Baik';
                    const kondisiLabel = rawKondisi === 'B' || rawKondisi === 'Baik' ? 'Baik' 
                                       : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                       : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));

                    let col1to15 = [];
                    if (isFirstRowInGroup) {
                        // Baris Pertama Group Sub Rincian: Isi Lengkap Kolom 1 s/d 15
                        col1to15 = [
                            globalKibANo++,
                            item.program_kode || '-',
                            item.program_nama || '-',
                            item.kegiatan_kode || '-',
                            item.kegiatan_nama || '-',
                            item.sub_kegiatan_kode || '-',
                            item.sub_kegiatan_nama || '-',
                            item.rekening_kode || '-',
                            item.rekening_nama || '-',
                            item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.3.1'),
                            item.jenis_aset_nama || 'TANAH',
                            item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : '-'),
                            item.sub_rincian_nama || '-',
                            groupAnggaranTotal,
                            groupRealisasiTotal
                        ];
                        isFirstRowInGroup = false;
                    } else {
                        // Baris Anak: Kolom 1 s/d 15 Dikosongkan (Blank)
                        col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                    }

                    kibARows.push([
                        ...col1to15,
                        item.nama_barang || '-',
                        item.kode_barang || '-',
                        item.hak_tanah || 'Hak Pakai',
                        formatAstapDate(item.sertifikat_tanggal),
                        item.sertifikat_nomor || '-',
                        item.spk_nomor || '-',
                        formatAstapDate(item.spk_tanggal),
                        item.surat_pesanan_nomor || '-',
                        formatAstapDate(item.surat_pesanan_tanggal),
                        item.kwitansi_nomor || '-',
                        formatAstapDate(item.kwitansi_tanggal),
                        item.faktur_nomor || '-',
                        formatAstapDate(item.faktur_tanggal),
                        kondisiLabel,
                        item.penggunaan || 'Bangunan Rumah Sakit & Fasilitas Kesehatan',
                        jumlahBidang,
                        luasM2,
                        nilaiPerencanaan,
                        nilaiFisik,
                        nilaiPengawasan,
                        totalNilaiBarang,
                        item.sp2d_nomor || '-',
                        formatAstapDate(item.sp2d_tanggal),
                        item.bast_dokumen_nomor || '-',
                        formatAstapDate(item.bast_dokumen_tanggal),
                        item.alamat_barang || '-',
                        ...getStep4Columns(item)
                    ]);
                }
            });
        });

        // ── Baris Footer Total KIB A (49 Kolom) ──────────────────────────────────
        const kibAFooterRow = Array(49).fill("");
        kibAFooterRow[0] = "JUMLAH";
        kibAFooterRow[13] = kibATotalAnggaran;
        kibAFooterRow[14] = kibATotalRealisasi;
        kibAFooterRow[30] = kibATotalUnit;
        kibAFooterRow[31] = kibATotalLuas;
        kibAFooterRow[32] = kibATotalPerencanaan;
        kibAFooterRow[33] = kibATotalFisik;
        kibAFooterRow[34] = kibATotalPengawasan;
        kibAFooterRow[35] = kibATotalNilaiBarang;
        kibARows.push(kibAFooterRow);

        // Tanda Tangan KIB A (Format Baku RSUD Koesnadi)
        const kibASignStartRow = kibARows.length;
        const kibASignRows = buildKibSignatureRows(49, 35, ppkNama, ppkNip, signDate, 1);
        kibASignRows.forEach(r => kibARows.push(r));

        const wsKibA = XLSX.utils.aoa_to_sheet(kibARows);
        wsKibA['!cols'] = Array(49).fill({wch: 18});
        wsKibA['!cols'][0] = {wch: 6};
        wsKibA['!cols'][1] = {wch: 14}; wsKibA['!cols'][2] = {wch: 32};
        wsKibA['!cols'][3] = {wch: 14}; wsKibA['!cols'][4] = {wch: 28};
        wsKibA['!cols'][5] = {wch: 18}; wsKibA['!cols'][6] = {wch: 30};
        wsKibA['!cols'][7] = {wch: 18}; wsKibA['!cols'][8] = {wch: 30};
        wsKibA['!cols'][9] = {wch: 14}; wsKibA['!cols'][10] = {wch: 24};
        wsKibA['!cols'][11] = {wch: 18}; wsKibA['!cols'][12] = {wch: 32};
        wsKibA['!cols'][13] = {wch: 22}; wsKibA['!cols'][14] = {wch: 22};
        wsKibA['!cols'][15] = {wch: 32}; wsKibA['!cols'][16] = {wch: 22};
        wsKibA['!cols'][17] = {wch: 38}; // Kolom 18: Hak Tanah diperlebar agar rapi
        wsKibA['!cols'][18] = {wch: 14}; wsKibA['!cols'][19] = {wch: 16};
        wsKibA['!cols'][20] = {wch: 16}; wsKibA['!cols'][21] = {wch: 14};
        wsKibA['!cols'][22] = {wch: 16}; wsKibA['!cols'][23] = {wch: 14};
        wsKibA['!cols'][24] = {wch: 16}; wsKibA['!cols'][25] = {wch: 14};
        wsKibA['!cols'][26] = {wch: 16}; wsKibA['!cols'][27] = {wch: 14};
        wsKibA['!cols'][28] = {wch: 14}; wsKibA['!cols'][29] = {wch: 26};
        wsKibA['!cols'][30] = {wch: 18}; wsKibA['!cols'][31] = {wch: 16};
        wsKibA['!cols'][32] = {wch: 20}; wsKibA['!cols'][33] = {wch: 20};
        wsKibA['!cols'][34] = {wch: 20}; wsKibA['!cols'][35] = {wch: 22};
        wsKibA['!cols'][36] = {wch: 18}; wsKibA['!cols'][37] = {wch: 14};
        wsKibA['!cols'][38] = {wch: 22}; wsKibA['!cols'][39] = {wch: 14};
        wsKibA['!cols'][40] = {wch: 32}; wsKibA['!cols'][41] = {wch: 28};
        wsKibA['!cols'][42] = {wch: 24}; wsKibA['!cols'][43] = {wch: 24};
        wsKibA['!cols'][44] = {wch: 24}; wsKibA['!cols'][45] = {wch: 30};
        wsKibA['!cols'][46] = {wch: 24}; wsKibA['!cols'][47] = {wch: 22};
        wsKibA['!cols'][48] = {wch: 26};

        // ── Merge Cells KIB A (Persis Format 49 Kolom Sesuai Gambar) ──────────────
        wsKibA['!merges'] = getKibMerges([
            // Column 1: NO (r3 to r6, c0)
            {s:{r:3,c:0}, e:{r:6,c:0}},

            // Column 2-3: Program Pengadaan SIPD
            {s:{r:3,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}}, // Kode
            {s:{r:5,c:2}, e:{r:6,c:2}}, // Nama Program

            // Column 4-5: Kegiatan Pengadaan SIPD
            {s:{r:3,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}}, // Kode
            {s:{r:5,c:4}, e:{r:6,c:4}}, // Nama Kegiatan Pengadaan

            // Column 6-7: Sub Kegiatan Pengadaan SIPD
            {s:{r:3,c:5}, e:{r:4,c:6}},
            {s:{r:5,c:5}, e:{r:6,c:5}}, // Kode
            {s:{r:5,c:6}, e:{r:6,c:6}}, // Nama Sub Kegiatan Pengadaan

            // Column 8-15: BELANJA MODAL (Top Banner r3, c7 to c14)
            {s:{r:3,c:7}, e:{r:3,c:14}},
            // Col 8-9: Rekening Belanja Untuk Pengadaan SIPD
            {s:{r:4,c:7}, e:{r:4,c:8}},
            {s:{r:5,c:7}, e:{r:6,c:7}}, // Kode Rek
            {s:{r:5,c:8}, e:{r:6,c:8}}, // Nama Belanja Pengadaan
            // Col 10-11: Jenis Aset (PMDN 108)
            {s:{r:4,c:9}, e:{r:4,c:10}},
            {s:{r:5,c:9}, e:{r:6,c:9}}, // Kode
            {s:{r:5,c:10}, e:{r:6,c:10}}, // Nama Jenis Aset
            // Col 12-13: Sub Rincian Objek (PMDN 108)
            {s:{r:4,c:11}, e:{r:4,c:12}},
            {s:{r:5,c:11}, e:{r:6,c:11}}, // Kode
            {s:{r:5,c:12}, e:{r:6,c:12}}, // Nama Uraian Sub Rincian Objek
            // Col 14: JUMLAH ANGGARAN (Rp)
            {s:{r:4,c:13}, e:{r:6,c:13}},
            // Col 15: JUMLAH REALISASI (Rp)
            {s:{r:4,c:14}, e:{r:6,c:14}},

            // Column 16-40: RINCIAN BELANJA MODAL SESUAI SPK / SURAT PESANAN / KWITANSI / INVOICE / 2026 (r3, c15 to c39)
            {s:{r:3,c:15}, e:{r:3,c:39}},
            // Col 16: NAMA BARANG
            {s:{r:4,c:15}, e:{r:6,c:15}},
            // Col 17: Kode Barang
            {s:{r:4,c:16}, e:{r:6,c:16}},
            // Col 18-20: Status Tanah
            {s:{r:4,c:17}, e:{r:4,c:19}},
            {s:{r:5,c:17}, e:{r:6,c:17}}, // Hak Tanah (Hak Pakai / Hak Pengelolaan)
            {s:{r:5,c:18}, e:{r:5,c:19}}, // Sertifikat (r5) -> r6: Tanggal (c18), Nomor (c19)
            // Col 21-28: Riwayat Pembelian
            {s:{r:4,c:20}, e:{r:4,c:27}},
            {s:{r:5,c:20}, e:{r:5,c:21}}, // SPK -> r6: Nomor (c20), Tanggal (c21)
            {s:{r:5,c:22}, e:{r:5,c:23}}, // Surat Pesanan -> r6: Nomor (c22), Tanggal (c23)
            {s:{r:5,c:24}, e:{r:5,c:25}}, // Kwitansi -> r6: Nomor (c24), Tanggal (c25)
            {s:{r:5,c:26}, e:{r:5,c:27}}, // Invoice (Tanggal dan Nomor) -> r6: Nomor (c26), Tanggal (c27)
            // Col 29: Kondisi (B/KB/RB)
            {s:{r:4,c:28}, e:{r:6,c:28}},
            // Col 30: Penggunaan
            {s:{r:4,c:29}, e:{r:6,c:29}},
            // Col 31-32: VOLUME
            {s:{r:4,c:30}, e:{r:4,c:31}},
            {s:{r:5,c:30}, e:{r:6,c:30}}, // Jumlah Bidang Tanah
            {s:{r:5,c:31}, e:{r:6,c:31}}, // Luas Tanah (m²)
            // Col 33-35: Nilai Barang (Rp)
            {s:{r:4,c:32}, e:{r:4,c:34}},
            {s:{r:5,c:32}, e:{r:6,c:32}}, // Nilai Perencanaan (Rp)
            {s:{r:5,c:33}, e:{r:6,c:33}}, // Nilai Fisik (Rp)
            {s:{r:5,c:34}, e:{r:6,c:34}}, // Nilai Pengawasan
            // Col 36: Total Nilai Barang (Rp)
            {s:{r:4,c:35}, e:{r:4,c:35}},
            {s:{r:5,c:35}, e:{r:6,c:35}}, // 36 = 33+34+35
            // Col 37-38: SP2D
            {s:{r:4,c:36}, e:{r:5,c:37}}, // SP2D spans r4-r5 -> r6: NOMOR (c36), TANGGAL (c37)
            // Col 39-40: BAST pada SPK/Surat Pesanan/Kwitansi/Invoice
            {s:{r:4,c:38}, e:{r:5,c:39}}, // BAST spans r4-r5 -> r6: NOMOR (c38), TANGGAL (c39)

            // Column 41: LETAK / ALAMAT BARANG (Berdiri sendiri r3 sampai r6, c40)
            {s:{r:3,c:40}, e:{r:6,c:40}},

            // Column 42-46: PIHAK PENYEDIA (Top Banner r3 s/d r4, c41 to c45)
            {s:{r:3,c:41}, e:{r:4,c:45}},
            {s:{r:5,c:41}, e:{r:6,c:41}}, // Nama Penyedia
            {s:{r:5,c:42}, e:{r:6,c:42}}, // Pemilik Penyedia
            {s:{r:5,c:43}, e:{r:5,c:44}}, // Rekening -> r6: Nama Rek (c43), Nomor Rek (c44)
            {s:{r:5,c:45}, e:{r:6,c:45}}, // Alamat Penyedia

            // Column 47-48: Pejabat Pembuat Komitmen (Top Banner r3 s/d r4, c46 to c47)
            {s:{r:3,c:46}, e:{r:4,c:47}},
            {s:{r:5,c:46}, e:{r:6,c:46}}, // Nama
            {s:{r:5,c:47}, e:{r:6,c:47}}, // NIP

            // Column 49: KET. (Berdiri sendiri r3 sampai r6, c48)
            {s:{r:3,c:48}, e:{r:6,c:48}}
        ], 49, kibATitleRows.length, kibARows.length, true);
        wsKibA['!merges'].push(...getKibSignatureMerges(kibASignStartRow, 49, 35, 1, 6, 48));
        // ─────────────────────────────────────────────────────────────────────────
        applyUnified4StepMasterSheetStyling(wsKibA, kibARows.length, 49, 25, kibATitleRows.length, true);
        applySignatureBlockStyling(wsKibA, kibASignStartRow, 49);
        if (filterCat === 'all' || filterCat === 'KIB A') {
            XLSX.utils.book_append_sheet(wb, wsKibA, filterCat === 'all' ? "2. A" : "KIB A - Tanah");
        }

        // ------------------------------------------------------------------------
        // ------------------------------------------------------------------------
        // 3. KIB B (PERALATAN DAN MESIN) - COMPLETE 4-STEP MASTER SHEET (54 KOLOM)
        // Sesuai Format Baku: 1-15 (Langkah 1-2), 16-46 (Langkah 3), 47-54 (Langkah 4)
        // ------------------------------------------------------------------------
        const kibBTitleRows = getKibTitleRows("PERALATAN DAN MESIN", yearLabel, filterTw);
        const kibBRows = [
            ...kibBTitleRows,
            // r3: Main Banner (54 kolom)
            [
                "NO",
                "Program Pengadaan SIPD", "",
                "Kegiatan Pengadaan SIPD", "",
                "Sub Kegiatan Pengadaan SIPD", "",
                "BELANJA MODAL", "", "", "", "", "", "", "",
                "RINCIAN BELANJA MODAL SESUAI SPK / SURAT PESANAN / KWITANSI / INVOICE / 2026",
                "", "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "",
                "RUANG /\nPEMEGANG",
                "PIHAK PENYEDIA", "", "", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub-Banner Level 1 (54 kolom)
            [
                "",
                "", "",
                "", "",
                "", "",
                "Rekening Belanja Untuk Pengadaan SIPD", "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH ANGGARAN (Rp)",
                "JUMLAH REALISASI (Rp)",
                "NAMA BARANG\n(Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang\n(Kode Sub Sub Rincian Objek PMDN 108)",
                "Merk", "Type", "Ukuran / CC",
                "No. Pabrik", "No. Rangka", "No. Mesin", "No. BTKB", "No. POLISI",
                "BAHAN", "Tahun Perolehan",
                "Riwayat Pembelian", "", "", "", "", "", "", "",
                "Kondisi\n(B,KB,RB)",
                "VOLUME", "",
                "Nilai Satuan Barang (Rp)",
                "ADMINISTRASI PROYEK (Rp)",
                "Total Nilai Barang\n(Rp) = 39+40",
                "SP2D", "",
                "BAST pada SPK/Surat Pesanan/Kwitansi/Invoice", "",
                "",
                "", "", "", "", "",
                "", "",
                ""
            ],
            // r5: Sub-Banner Level 2 (54 kolom)
            [
                "",
                "Kode", "Nama Program",
                "Kode", "Nama Kegiatan",
                "Kode", "Nama Sub Kegiatan",
                "Kode Rek", "Nama Belanja Pengadaan",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "", "",
                "", "", "", "", "", "", "", "", "", "", "", "",
                "SPK", "", "Surat Pesanan", "", "Kwitansi", "", "Invoice", "",
                "",
                "Jumlah Barang", "Nama Satuan Barang",
                "", "", "",
                "", "",
                "", "",
                "",
                "Nama Penyedia", "Pemilik Penyedia", "Rekening", "", "Alamat Penyedia",
                "Nama", "NIP",
                ""
            ],
            // r6: Sub-Banner Level 3 / Nomor-Tanggal (54 kolom)
            [
                "",
                "", "", "", "", "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "", "", "", "", "", "",
                "Nomor", "Tanggal", "Nomor", "Tanggal", "Nomor", "Tanggal", "Nomor", "Tanggal",
                "", "", "", "", "", "",
                "NOMOR", "TANGGAL",
                "NOMOR", "TANGGAL",
                "",
                "", "", "Nama Rek", "No Rek", "",
                "", "",
                ""
            ],
            // r7: Nomor Kolom (54 kolom)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26", "27",
                "28", "29", "30", "31", "32", "33", "34", "35",
                "36", "37", "38", "39", "40", "41", "42", "43", "44", "45", "46",
                "47", "48", "49", "50", "51", "52", "53", "54"
            ]
        ];

        // ── Kelompokkan Data KIB B per Sub Rincian Objek (PMDN 108) ───────────────
        const kibBGroups = {};
        categories['KIB B'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.3.2');
            if (!kibBGroups[groupKey]) {
                kibBGroups[groupKey] = [];
            }
            kibBGroups[groupKey].push(item);
        });

        let globalKibBNo = 1;
        let kibBTotalAnggaran = 0, kibBTotalRealisasi = 0, kibBTotalUnit = 0, kibBTotalAdminProyek = 0, kibBTotalNilaiBarang = 0;

        Object.keys(kibBGroups).forEach(groupKey => {
            const groupItems = kibBGroups[groupKey];
            const groupRealisasiTotal = groupItems.reduce((acc, it) => acc + (parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0), 0);
            let groupAnggaranTotal = 0;
            groupItems.forEach(it => {
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0));
            });

            kibBTotalAnggaran += groupAnggaranTotal;
            kibBTotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                let spec = item.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch (e) { spec = {}; }
                }

                const mesinItems = (spec && Array.isArray(spec.mesin_items) && spec.mesin_items.length > 0)
                    ? spec.mesin_items
                    : null;

                if (mesinItems) {
                    mesinItems.forEach((mItem) => {
                        const qty = Math.max(1, parseInt(mItem.mesin_jumlah_barang) || 1);
                        const nilaiSatuan = parseFloat(mItem.mesin_nilai_satuan) || 0;
                        const adminProyek = parseFloat(mItem.mesin_administrasi_proyek) || 0;
                        const totalNilaiBarang = (qty * nilaiSatuan) + adminProyek;

                        kibBTotalUnit += qty;
                        kibBTotalAdminProyek += adminProyek;
                        kibBTotalNilaiBarang += totalNilaiBarang;

                        const rawKondisi = mItem.mesin_kondisi || item.kondisi || 'Baik';
                        const kondisiLabel = rawKondisi === 'B' || rawKondisi === 'Baik' ? 'Baik' 
                                           : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                           : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));
                        const ruangUnit = mItem.ruang_pemegang_mesin || item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : '-');

                        let col1to15 = [];
                        if (isFirstRowInGroup) {
                            // Baris Pertama Group Sub Rincian: Isi Lengkap Kolom 1 s/d 15
                            col1to15 = [
                                globalKibBNo++,
                                item.program_kode || '-',
                                item.program_nama || '-',
                                item.kegiatan_kode || '-',
                                item.kegiatan_nama || '-',
                                item.sub_kegiatan_kode || '-',
                                item.sub_kegiatan_nama || '-',
                                item.rekening_kode || '-',
                                item.rekening_nama || '-',
                                item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.3.2'),
                                item.jenis_aset_nama || 'PERALATAN DAN MESIN',
                                item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : '-')),
                                item.sub_rincian_nama || '-',
                                groupAnggaranTotal,
                                groupRealisasiTotal
                            ];
                            isFirstRowInGroup = false;
                        } else {
                            // Baris Anak: Kolom 1 s/d 15 Dikosongkan (Blank)
                            col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                        }

                        kibBRows.push([
                            ...col1to15,                                 // c0-c14: cols 1-15
                            item.nama_barang || '-',                     // c15: col 16
                            item.kode_barang || '-',                     // c16: col 17
                            mItem.mesin_merk || item.merk || '-',        // c17: col 18
                            mItem.mesin_type || item.type || '-',        // c18: col 19
                            mItem.mesin_ukuran || item.ukuran || '-',    // c19: col 20
                            mItem.mesin_no_pabrik || item.no_pabrik || '-', // c20: col 21
                            mItem.mesin_no_rangka || item.no_rangka || '-', // c21: col 22
                            mItem.mesin_no_mesin || item.no_mesin || '-',   // c22: col 23
                            mItem.mesin_no_bpkb || item.no_btkb || '-',     // c23: col 24
                            mItem.mesin_no_polisi || item.no_polisi || '-', // c24: col 25
                            mItem.mesin_bahan || item.bahan || '-',         // c25: col 26
                            item.tahun_perolehan || '-',                 // c26: col 27
                            item.spk_nomor || '-',                       // c27: col 28 (SPK Nomor)
                            formatAstapDate(item.spk_tanggal),           // c28: col 29
                            item.surat_pesanan_nomor || '-',             // c29: col 30
                            formatAstapDate(item.surat_pesanan_tanggal), // c30: col 31
                            item.kwitansi_nomor || '-',                  // c31: col 32
                            formatAstapDate(item.kwitansi_tanggal),      // c32: col 33
                            item.faktur_nomor || '-',                    // c33: col 34 (Invoice Nomor)
                            formatAstapDate(item.faktur_tanggal),        // c34: col 35
                            kondisiLabel,                                // c35: col 36
                            qty,                                         // c36: col 37 (Jumlah Barang)
                            mItem.mesin_satuan || item.satuan || 'Unit', // c37: col 38 (Nama Satuan Barang)
                            nilaiSatuan,                                 // c38: col 39 (Nilai Satuan)
                            adminProyek,                                 // c39: col 40 (Admin Proyek)
                            totalNilaiBarang,                            // c40: col 41 (Total Nilai Barang)
                            item.sp2d_nomor || '-',                      // c41: col 42 (SP2D NOMOR)
                            formatAstapDate(item.sp2d_tanggal),          // c42: col 43 (SP2D TANGGAL)
                            item.bast_dokumen_nomor || '-',              // c43: col 44 (BAST NOMOR)
                            formatAstapDate(item.bast_dokumen_tanggal),  // c44: col 45 (BAST TANGGAL)
                            ruangUnit,                                   // c45: col 46 (Ruang / Unit Pemegang)
                            ...getStep4Columns(item)                     // c46-c53: cols 47-54
                        ]);
                    });
                } else {
                    const totalVal = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || 0);
                    const nilaiSatuan = typeof item.harga_satuan_num === 'number' ? item.harga_satuan_num : (parseFloat(item.harga_satuan) || 0);
                    const adminProyek = typeof item.biaya_administrasi_proyek_num === 'number' ? item.biaya_administrasi_proyek_num : (parseFloat(item.biaya_administrasi_proyek) || 0);
                    const jumlahBarang = typeof item.jumlah_volume === 'number' ? item.jumlah_volume : (parseInt(item.jumlah_volume) || 1);
                    const totalNilaiBarang = totalVal || ((jumlahBarang * nilaiSatuan) + adminProyek);
                    const ruangUnit = item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : '-');
                    
                    kibBTotalUnit += jumlahBarang;
                    kibBTotalAdminProyek += adminProyek;
                    kibBTotalNilaiBarang += totalNilaiBarang;

                    const rawKondisi = item.kondisi || 'Baik';
                    const kondisiLabel = rawKondisi === 'B' || rawKondisi === 'Baik' ? 'Baik' 
                                       : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                       : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));

                    let col1to15 = [];
                    if (isFirstRowInGroup) {
                        col1to15 = [
                            globalKibBNo++,
                            item.program_kode || '-',
                            item.program_nama || '-',
                            item.kegiatan_kode || '-',
                            item.kegiatan_nama || '-',
                            item.sub_kegiatan_kode || '-',
                            item.sub_kegiatan_nama || '-',
                            item.rekening_kode || '-',
                            item.rekening_nama || '-',
                            item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.3.2'),
                            item.jenis_aset_nama || 'PERALATAN DAN MESIN',
                            item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : '-')),
                            item.sub_rincian_nama || '-',
                            groupAnggaranTotal,
                            groupRealisasiTotal
                        ];
                        isFirstRowInGroup = false;
                    } else {
                        col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                    }

                    kibBRows.push([
                        ...col1to15,                                 // c0-c14: cols 1-15
                        item.nama_barang || '-',                     // c15: col 16
                        item.kode_barang || '-',                     // c16: col 17
                        item.merk || '-',                            // c17: col 18
                        item.type || '-',                            // c18: col 19
                        item.ukuran || '-',                          // c19: col 20
                        item.no_pabrik || '-',                       // c20: col 21
                        item.no_rangka || '-',                       // c21: col 22
                        item.no_mesin || '-',                        // c22: col 23
                        item.no_btkb || '-',                         // c23: col 24
                        item.no_polisi || '-',                       // c24: col 25
                        item.bahan || '-',                           // c25: col 26
                        item.tahun_perolehan || '-',                 // c26: col 27
                        item.spk_nomor || '-',                       // c27: col 28 (SPK Nomor)
                        formatAstapDate(item.spk_tanggal),           // c28: col 29
                        item.surat_pesanan_nomor || '-',             // c29: col 30
                        formatAstapDate(item.surat_pesanan_tanggal), // c30: col 31
                        item.kwitansi_nomor || '-',                  // c31: col 32
                        formatAstapDate(item.kwitansi_tanggal),      // c32: col 33
                        item.faktur_nomor || '-',                    // c33: col 34 (Invoice Nomor)
                        formatAstapDate(item.faktur_tanggal),        // c34: col 35
                        kondisiLabel,                                // c35: col 36
                        jumlahBarang,                                // c36: col 37 (Jumlah Barang)
                        item.satuan || 'Unit',                       // c37: col 38 (Nama Satuan Barang)
                        nilaiSatuan,                                 // c38: col 39 (Nilai Satuan)
                        adminProyek,                                 // c39: col 40 (Admin Proyek)
                        totalNilaiBarang,                            // c40: col 41 (Total = 39+40)
                        item.sp2d_nomor || '-',                      // c41: col 42
                        formatAstapDate(item.sp2d_tanggal),          // c42: col 43
                        item.bast_dokumen_nomor || '-',              // c43: col 44
                        formatAstapDate(item.bast_dokumen_tanggal),  // c44: col 45
                        ruangUnit,                                   // c45: col 46
                        ...getStep4Columns(item)                     // c46-c53: cols 47-54
                    ]);
                }
            });
        });

        // ── Baris Footer Total KIB B (54 Kolom) ──────────────────────────────────
        const kibBFooterRow = Array(54).fill("");
        kibBFooterRow[0] = "JUMLAH";
        kibBFooterRow[13] = kibBTotalAnggaran;
        kibBFooterRow[14] = kibBTotalRealisasi;
        kibBFooterRow[36] = kibBTotalUnit;
        kibBFooterRow[39] = kibBTotalAdminProyek;
        kibBFooterRow[40] = kibBTotalNilaiBarang;
        kibBRows.push(kibBFooterRow);

        // Tanda Tangan KIB B (Format Baku RSUD Koesnadi)
        const kibBSignStartRow = kibBRows.length;
        const kibBSignRows = buildKibSignatureRows(54, 40, ppkNama, ppkNip, signDate, 1);
        kibBSignRows.forEach(r => kibBRows.push(r));

        const wsKibB = XLSX.utils.aoa_to_sheet(kibBRows);
        wsKibB['!cols'] = Array(54).fill({wch: 18});
        wsKibB['!cols'][0] = {wch: 6};
        wsKibB['!cols'][1] = {wch: 14}; wsKibB['!cols'][2] = {wch: 32};
        wsKibB['!cols'][3] = {wch: 14}; wsKibB['!cols'][4] = {wch: 28};
        wsKibB['!cols'][5] = {wch: 16}; wsKibB['!cols'][6] = {wch: 30};
        wsKibB['!cols'][7] = {wch: 18}; wsKibB['!cols'][8] = {wch: 30};
        wsKibB['!cols'][9] = {wch: 14}; wsKibB['!cols'][10] = {wch: 24};
        wsKibB['!cols'][11] = {wch: 18}; wsKibB['!cols'][12] = {wch: 32};
        wsKibB['!cols'][13] = {wch: 22}; wsKibB['!cols'][14] = {wch: 22};
        wsKibB['!cols'][15] = {wch: 32}; wsKibB['!cols'][16] = {wch: 22};
        wsKibB['!cols'][17] = {wch: 20}; wsKibB['!cols'][18] = {wch: 20};
        wsKibB['!cols'][19] = {wch: 22}; wsKibB['!cols'][20] = {wch: 20};
        wsKibB['!cols'][21] = {wch: 20}; wsKibB['!cols'][22] = {wch: 20};
        wsKibB['!cols'][23] = {wch: 20}; wsKibB['!cols'][24] = {wch: 16};
        wsKibB['!cols'][25] = {wch: 16}; wsKibB['!cols'][26] = {wch: 14};
        wsKibB['!cols'][27] = {wch: 22}; wsKibB['!cols'][28] = {wch: 14};
        wsKibB['!cols'][29] = {wch: 22}; wsKibB['!cols'][30] = {wch: 14};
        wsKibB['!cols'][31] = {wch: 22}; wsKibB['!cols'][32] = {wch: 14};
        wsKibB['!cols'][33] = {wch: 22}; wsKibB['!cols'][34] = {wch: 14};
        wsKibB['!cols'][35] = {wch: 14}; wsKibB['!cols'][36] = {wch: 14};
        wsKibB['!cols'][37] = {wch: 18}; wsKibB['!cols'][38] = {wch: 22};
        wsKibB['!cols'][39] = {wch: 22}; wsKibB['!cols'][40] = {wch: 22};
        wsKibB['!cols'][41] = {wch: 20}; wsKibB['!cols'][42] = {wch: 14};
        wsKibB['!cols'][43] = {wch: 28}; wsKibB['!cols'][44] = {wch: 14};
        wsKibB['!cols'][45] = {wch: 28}; wsKibB['!cols'][46] = {wch: 28};
        wsKibB['!cols'][47] = {wch: 24}; wsKibB['!cols'][48] = {wch: 24};
        wsKibB['!cols'][49] = {wch: 22}; wsKibB['!cols'][50] = {wch: 30};
        wsKibB['!cols'][51] = {wch: 24}; wsKibB['!cols'][52] = {wch: 22};
        wsKibB['!cols'][53] = {wch: 26};

        // ── Merge Cells KIB B (54 Kolom Sesuai Format Baku Gambar) ───────────────
        wsKibB['!merges'] = getKibMerges([
            // Col 1: NO (r3-r6, c0)
            {s:{r:3,c:0}, e:{r:6,c:0}},

            // Col 2-3: Program Pengadaan SIPD (r3-r4 banner, r5-r6 sub-headers)
            {s:{r:3,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},  // Kode
            {s:{r:5,c:2}, e:{r:6,c:2}},  // Nama Program

            // Col 4-5: Kegiatan Pengadaan SIPD
            {s:{r:3,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},  // Kode
            {s:{r:5,c:4}, e:{r:6,c:4}},  // Nama Kegiatan

            // Col 6-7: Sub Kegiatan Pengadaan SIPD
            {s:{r:3,c:5}, e:{r:4,c:6}},
            {s:{r:5,c:5}, e:{r:6,c:5}},  // Kode
            {s:{r:5,c:6}, e:{r:6,c:6}},  // Nama Sub Kegiatan

            // Col 8-15: BELANJA MODAL (Top Banner r3, c7-c14)
            {s:{r:3,c:7}, e:{r:3,c:14}},
            // Col 8-9: Rekening Belanja Untuk Pengadaan SIPD
            {s:{r:4,c:7}, e:{r:4,c:8}},
            {s:{r:5,c:7}, e:{r:6,c:7}},   // Kode Rek
            {s:{r:5,c:8}, e:{r:6,c:8}},   // Nama Belanja Pengadaan
            // Col 10-11: Jenis Aset (PMDN 108)
            {s:{r:4,c:9}, e:{r:4,c:10}},
            {s:{r:5,c:9}, e:{r:6,c:9}},   // Kode
            {s:{r:5,c:10}, e:{r:6,c:10}}, // Nama Jenis Aset
            // Col 12-13: Sub Rincian Objek (PMDN 108)
            {s:{r:4,c:11}, e:{r:4,c:12}},
            {s:{r:5,c:11}, e:{r:6,c:11}}, // Kode
            {s:{r:5,c:12}, e:{r:6,c:12}}, // Nama Uraian Sub Rincian Objek
            // Col 14: JUMLAH ANGGARAN (Rp)
            {s:{r:4,c:13}, e:{r:6,c:13}},
            // Col 15: JUMLAH REALISASI (Rp)
            {s:{r:4,c:14}, e:{r:6,c:14}},

            // Col 16-45: RINCIAN BELANJA MODAL ... (Top Banner r3, c15-c44)
            {s:{r:3,c:15}, e:{r:3,c:44}},
            // Kolom standalone (r4-r6 merged):
            {s:{r:4,c:15}, e:{r:6,c:15}},  // Col 16: NAMA BARANG
            {s:{r:4,c:16}, e:{r:6,c:16}},  // Col 17: Kode Barang
            {s:{r:4,c:17}, e:{r:6,c:17}},  // Col 18: Merk
            {s:{r:4,c:18}, e:{r:6,c:18}},  // Col 19: Type
            {s:{r:4,c:19}, e:{r:6,c:19}},  // Col 20: Ukuran / CC
            {s:{r:4,c:20}, e:{r:6,c:20}},  // Col 21: No. Pabrik
            {s:{r:4,c:21}, e:{r:6,c:21}},  // Col 22: No. Rangka
            {s:{r:4,c:22}, e:{r:6,c:22}},  // Col 23: No. Mesin
            {s:{r:4,c:23}, e:{r:6,c:23}},  // Col 24: No. BTKB
            {s:{r:4,c:24}, e:{r:6,c:24}},  // Col 25: No. POLISI
            {s:{r:4,c:25}, e:{r:6,c:25}},  // Col 26: BAHAN
            {s:{r:4,c:26}, e:{r:6,c:26}},  // Col 27: Tahun Perolehan
            // Col 28-35: Riwayat Pembelian (r4 banner c27-c34)
            {s:{r:4,c:27}, e:{r:4,c:34}},
            {s:{r:5,c:27}, e:{r:5,c:28}},  // SPK (r5) -> r6: Nomor (c27), Tanggal (c28)
            {s:{r:5,c:29}, e:{r:5,c:30}},  // Surat Pesanan -> r6: Nomor (c29), Tanggal (c30)
            {s:{r:5,c:31}, e:{r:5,c:32}},  // Kwitansi -> r6: Nomor (c31), Tanggal (c32)
            {s:{r:5,c:33}, e:{r:5,c:34}},  // Invoice -> r6: Nomor (c33), Tanggal (c34)
            // Col 36: Kondisi (B,KB,RB) standalone (r4-r6, c35)
            {s:{r:4,c:35}, e:{r:6,c:35}},
            // Col 37-38: VOLUME (r4 banner c36-c37)
            {s:{r:4,c:36}, e:{r:4,c:37}},
            {s:{r:5,c:36}, e:{r:6,c:36}},  // Jumlah Barang
            {s:{r:5,c:37}, e:{r:6,c:37}},  // Nama Satuan Barang
            // Col 39: Nilai Satuan Barang (r4-r6, c38)
            {s:{r:4,c:38}, e:{r:6,c:38}},
            // Col 40: ADMINISTRASI PROYEK (r4-r6, c39)
            {s:{r:4,c:39}, e:{r:6,c:39}},
            // Col 41: Total Nilai Barang (r4-r6, c40)
            {s:{r:4,c:40}, e:{r:6,c:40}},
            // Col 42-43: SP2D (r4-r5 banner, c41-c42) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:41}, e:{r:5,c:42}},
            // Col 44-45: BAST pada SPK/... (r4-r5 banner, c43-c44) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:43}, e:{r:5,c:44}},
            // Col 46: RUANG / PEMEGANG (Berdiri Sendiri r3-r6, c45)
            {s:{r:3,c:45}, e:{r:6,c:45}},

            // Col 47-51: PIHAK PENYEDIA (Top Banner r3-r4, c46-c50)
            {s:{r:3,c:46}, e:{r:4,c:50}},
            {s:{r:5,c:46}, e:{r:6,c:46}},  // Nama Penyedia
            {s:{r:5,c:47}, e:{r:6,c:47}},  // Pemilik Penyedia
            {s:{r:5,c:48}, e:{r:5,c:49}},  // Rekening -> r6: Nama Rek (c48), Nomor Rek (c49)
            {s:{r:5,c:50}, e:{r:6,c:50}},  // Alamat Penyedia

            // Col 52-53: Pejabat Pembuat Komitmen (r3-r4, c51-c52)
            {s:{r:3,c:51}, e:{r:4,c:52}},
            {s:{r:5,c:51}, e:{r:6,c:51}},  // Nama
            {s:{r:5,c:52}, e:{r:6,c:52}},  // NIP

            // Col 54: KET. (berdiri sendiri r3-r6, c53)
            {s:{r:3,c:53}, e:{r:6,c:53}}
        ], 54, kibBTitleRows.length, kibBRows.length, true);
        wsKibB['!merges'].push(...getKibSignatureMerges(kibBSignStartRow, 54, 40, 1, 6, 53));

        applyUnified4StepMasterSheetStyling(wsKibB, kibBRows.length, 54, 31, kibBTitleRows.length, true);
        applySignatureBlockStyling(wsKibB, kibBSignStartRow, 54);
        if (filterCat === 'all' || filterCat === 'KIB B') {
            XLSX.utils.book_append_sheet(wb, wsKibB, filterCat === 'all' ? "3. B" : "KIB B - Peralatan & Mesin");
        }

        // ------------------------------------------------------------------------
        // 4. KIB C (GEDUNG DAN BANGUNAN) - COMPLETE 4-STEP MASTER SHEET (55 KOLOM)
        // Sesuai Format Baku Gambar: 1-15 (Langkah 1-2), 16-46 (Langkah 3), 47-55 (Langkah 4)
        // ------------------------------------------------------------------------
        const kibCTitleRows = getKibTitleRows("GEDUNG DAN BANGUNAN", yearLabel, filterTw);
        const kibCRows = [
            ...kibCTitleRows,
            // r3: Main Banner (55 kolom)
            [
                "NO",
                "Program Pengadaan SIPD", "",
                "Kegiatan Pengadaan SIPD", "",
                "Sub Kegiatan Pengadaan SIPD", "",
                "BELANJA MODAL", "", "", "", "", "", "", "",
                "RINCIAN BELANJA MODAL SESUAI SPK / SURAT PESANAN / KWITANSI / INVOICE / " + yearLabel, "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "",
                "Letak/ Alamat",
                "PIHAK PENYEDIA", "", "", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub Banner (Level 2)
            [
                "",
                "", "",
                "", "",
                "", "",
                "Rekening Belanja Untuk Pengadaan SIPD", "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH ANGGARAN (Rp)",
                "JUMLAH REALISASI (Rp)",
                "NAMA BARANG (Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang (Kode Sub Sub Rincian Objek PMDN 108)",
                "Luas Lantai (m²)",
                "Kondisi / Spesifikasi", "", "",
                "Jenis Bangunan", "", "", "", "", "",
                "Riwayat Pembelian", "", "", "", "", "", "", "",
                "VOLUME", "",
                "Nilai Barang (Rp)", "", "", "",
                "Total Nilai Barang (Rp)",
                "SP2D", "",
                "BAST pada SPK/Surat Pesanan/Kwitansi/Invoice", "",
                "",
                "", "",
                "Rekening", "",
                "",
                "", "",
                ""
            ],
            // r5: Sub Header (Level 3)
            [
                "",
                "Kode", "Nama Program",
                "Kode", "Nama Kegiatan Pengadaan",
                "Kode", "Nama Sub Kegiatan Pengadaan",
                "Kode Rek", "Nama Belanja Pengadaan",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "",
                "",
                "",
                "",
                "",
                "(B,KB,RB)", "Bertingkat / Tidak", "Beton / Tidak",
                "Status Tanah",
                "Kode aset Tanah",
                "Baru",
                "Kapitalisasi", "", "",
                "SPK", "",
                "Surat Pesanan", "",
                "Kwitansi", "",
                "Invoice", "",
                "Jumlah Bangunan", "Nama Satuan Barang",
                "Nilai Perencanaan (Rp)", "Nilai Fisik (Rp)", "Nilai Pengawasan", "Nilai AP",
                "",
                "", "",
                "", "",
                "",
                "Nama Penyedia", "Pemilik Penyedia",
                "", "",
                "Alamat Penyedia",
                "Nama", "NIP",
                ""
            ],
            // r6: Technical Sub Detail (Level 4)
            [
                "", "", "", "", "", "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "",
                "", "", "",
                "Nibar", "Tahun Induk", "Nilai Induk s/d " + (parseInt(yearLabel) - 1 || '2025'),
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "", "",
                "", "", "", "",
                "",
                "NOMOR", "TANGGAL",
                "NOMOR", "TANGGAL",
                "",
                "", "", "Nama Rek", "Nomor Rek", "",
                "", "",
                ""
            ],
            // r7: Column Numbers (1 s/d 55)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26", "27", "28", "29", "30", "31", "32", "33", "34", "35", "36", "37", "38", "39", "40", "41", "42", "43", "44", "45",
                "46", "47", "48", "49", "50", "51", "52", "53", "54", "55"
            ]
        ];

        // ── Grouping KIB C Berdasarkan Sub Rincian Objek PMDN 108 ──────────────
        const kibCGroups = {};
        categories['KIB C'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.3.3.01.01.01');
            if (!kibCGroups[groupKey]) kibCGroups[groupKey] = [];
            kibCGroups[groupKey].push(item);
        });

        let globalKibCNo = 1;
        let kibCTotalAnggaran = 0, kibCTotalRealisasi = 0, kibCTotalLuas = 0, kibCTotalUnit = 0;
        let kibCTotalPerencanaan = 0, kibCTotalFisik = 0, kibCTotalPengawasan = 0, kibCTotalAp = 0, kibCTotalNilaiBarang = 0;

        Object.keys(kibCGroups).forEach(groupKey => {
            const groupItems = kibCGroups[groupKey];
            let groupAnggaranTotal = 0;
            groupItems.forEach(it => {
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0));
            });
            const groupRealisasiTotal = groupItems.reduce((acc, curr) => {
                const val = typeof curr.total_realisasi_num === 'number' ? curr.total_realisasi_num : (parseFloat(curr.total_realisasi) || 0);
                return acc + val;
            }, 0);

            kibCTotalAnggaran += groupAnggaranTotal;
            kibCTotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                const subGedungItems = (item.spesifikasi_json && Array.isArray(item.spesifikasi_json.gedung_items) && item.spesifikasi_json.gedung_items.length > 0)
                    ? item.spesifikasi_json.gedung_items
                    : null;

                if (subGedungItems) {
                    subGedungItems.forEach((gItem, gIdx) => {
                        const nilaiPerencanaan = parseFloat(gItem.gedung_nilai_perencanaan) || 0;
                        const nilaiFisik = parseFloat(gItem.gedung_nilai_fisik) || 0;
                        const nilaiPengawasan = parseFloat(gItem.gedung_nilai_pengawasan) || 0;
                        const nilaiAp = parseFloat(gItem.gedung_nilai_ap) || parseFloat(gItem.gedung_nilai_pip) || 0;
                        const totalNilaiBarang = (nilaiPerencanaan + nilaiFisik + nilaiPengawasan + nilaiAp) || (parseFloat(item.total_realisasi) || 0);
                        const jumlahBangunan = parseInt(gItem.gedung_jumlah_bangunan) || 1;
                        const luasM2 = parseFloat(gItem.gedung_luas_m2) || 0;

                        kibCTotalLuas += luasM2;
                        kibCTotalUnit += jumlahBangunan;
                        kibCTotalPerencanaan += nilaiPerencanaan;
                        kibCTotalFisik += nilaiFisik;
                        kibCTotalPengawasan += nilaiPengawasan;
                        kibCTotalAp += nilaiAp;
                        kibCTotalNilaiBarang += totalNilaiBarang;

                        const rawKondisi = gItem.gedung_kondisi || item.kondisi || 'B';
                        const kondisiLabel = (rawKondisi === 'B' || rawKondisi === 'Baik') ? 'Baik' : ((rawKondisi === 'KB' || rawKondisi === 'Kurang Baik') ? 'Kurang Baik' : ((rawKondisi === 'RB' || rawKondisi === 'Rusak Berat') ? 'Rusak Berat' : rawKondisi));

                        let col1to15 = [];
                        if (isFirstRowInGroup) {
                            col1to15 = [
                                globalKibCNo++,
                                item.program_kode || '-',
                                item.program_nama || '-',
                                item.kegiatan_kode || '-',
                                item.kegiatan_nama || '-',
                                item.sub_kegiatan_kode || '-',
                                item.sub_kegiatan_nama || '-',
                                item.rekening_kode || '-',
                                item.rekening_nama || '-',
                                item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.3.3'),
                                item.jenis_aset_nama || 'GEDUNG DAN BANGUNAN',
                                item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : '-')),
                                item.sub_rincian_nama || '-',
                                groupAnggaranTotal,
                                groupRealisasiTotal
                            ];
                            isFirstRowInGroup = false;
                        } else {
                            col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                        }

                        const isGedungBaru = (gItem.gedung_is_baru === 'Baru' || !gItem.gedung_is_baru);

                        kibCRows.push([
                            ...col1to15,                                                 // c0-c14: cols 1-15
                            gItem.gedung_nama_barang || item.nama_barang || '-',         // c15: col 16 (Nama Barang)
                            gItem.gedung_kode_barang || item.kode_barang || '-',         // c16: col 17 (Kode Barang)
                            luasM2,                                                      // c17: col 18 (Luas Lantai M²)
                            kondisiLabel,                                                // c18: col 19 (Kondisi B/KB/RB)
                            gItem.gedung_bertingkat || 'Bertingkat',                      // c19: col 20 (Bertingkat / Tidak)
                            gItem.gedung_beton || 'Beton',                                // c20: col 21 (Beton / Tidak)
                            gItem.gedung_status_tanah || 'Tanah Hak Pakai RSUD',          // c21: col 22 (Status Tanah)
                            gItem.gedung_kode_aset_tanah || '-',                          // c22: col 23 (Kode aset Tanah)
                            isGedungBaru ? '1' : '-',                                     // c23: col 24 (Baru: '1' jika Baru, '-' jika Lama)
                            getAstapNibar(item, gItem, gIdx),                            // c24: col 25 (Nibar diambil dari astaps register)
                            isGedungBaru ? '-' : (gItem.gedung_kapitalisasi_tahun_induk || '-'), // c25: col 26 (Tahun Induk)
                            isGedungBaru ? '-' : (parseFloat(gItem.gedung_kapitalisasi_nilai_induk) || 0), // c26: col 27 (Nilai Induk s/d ...)
                            item.spk_nomor || '-',                                       // c27: col 28 (SPK No)
                            formatAstapDate(item.spk_tanggal),                           // c28: col 29 (SPK Tgl)
                            item.surat_pesanan_nomor || '-',                             // c29: col 30 (Surat Pesanan No)
                            formatAstapDate(item.surat_pesanan_tanggal),                 // c30: col 31 (Surat Pesanan Tgl)
                            item.kwitansi_nomor || '-',                                  // c31: col 32 (Kwitansi No)
                            formatAstapDate(item.kwitansi_tanggal),                      // c32: col 33 (Kwitansi Tgl)
                            item.faktur_nomor || '-',                                    // c33: col 34 (Invoice No)
                            formatAstapDate(item.faktur_tanggal),                        // c34: col 35 (Invoice Tgl)
                            jumlahBangunan,                                              // c35: col 36 (Jumlah Bangunan)
                            gItem.gedung_satuan || item.satuan || 'Gedung',              // c36: col 37 (Nama Satuan Barang)
                            nilaiPerencanaan,                                            // c37: col 38 (Nilai Perencanaan)
                            nilaiFisik,                                                  // c38: col 39 (Nilai Fisik)
                            nilaiPengawasan,                                             // c39: col 40 (Nilai Pengawasan)
                            nilaiAp,                                                     // c40: col 41 (Nilai AP)
                            totalNilaiBarang,                                            // c41: col 42 (Total Nilai Barang)
                            item.sp2d_nomor || '-',                                      // c42: col 43 (SP2D NOMOR)
                            formatAstapDate(item.sp2d_tanggal),                          // c43: col 44 (SP2D TANGGAL)
                            item.bast_dokumen_nomor || '-',                              // c44: col 45 (BAST NOMOR)
                            formatAstapDate(item.bast_dokumen_tanggal),                  // c45: col 46 (BAST TANGGAL)
                            gItem.gedung_alamat || item.alamat_barang || '-',            // c46: col 47 (Letak/ Alamat)
                            ...getStep4Columns(item)                                     // c47-c54: cols 48-55
                        ]);
                    });
                } else {
                    const totalVal = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || 0);
                    const nilaiPerencanaan = parseFloat(item.gedung_nilai_perencanaan) || parseFloat(item.nilai_perencanaan) || 0;
                    const nilaiFisik = parseFloat(item.gedung_nilai_fisik) || parseFloat(item.nilai_fisik) || totalVal;
                    const nilaiPengawasan = parseFloat(item.gedung_nilai_pengawasan) || parseFloat(item.nilai_pengawasan) || 0;
                    const nilaiAp = parseFloat(item.gedung_nilai_ap) || parseFloat(item.gedung_nilai_pip) || parseFloat(item.nilai_ap) || parseFloat(item.nilai_pip) || 0;
                    const totalNilaiBarang = (nilaiPerencanaan + nilaiFisik + nilaiPengawasan + nilaiAp) || totalVal;
                    const jumlahBangunan = parseInt(item.jumlah_volume) || parseInt(item.jumlah_unit) || 1;
                    const luasM2 = parseFloat(item.luas_m2) || 0;

                    kibCTotalLuas += luasM2;
                    kibCTotalUnit += jumlahBangunan;
                    kibCTotalPerencanaan += nilaiPerencanaan;
                    kibCTotalFisik += nilaiFisik;
                    kibCTotalPengawasan += nilaiPengawasan;
                    kibCTotalAp += nilaiAp;
                    kibCTotalNilaiBarang += totalNilaiBarang;

                    const kondisiLabel = item.kondisi ? (item.kondisi === 'B' ? 'Baik' : (item.kondisi === 'KB' ? 'Kurang Baik' : (item.kondisi === 'RB' ? 'Rusak Berat' : item.kondisi))) : 'Baik';

                    let col1to15 = [];
                    if (isFirstRowInGroup) {
                        col1to15 = [
                            globalKibCNo++,
                            item.program_kode || '-',
                            item.program_nama || '-',
                            item.kegiatan_kode || '-',
                            item.kegiatan_nama || '-',
                            item.sub_kegiatan_kode || '-',
                            item.sub_kegiatan_nama || '-',
                            item.rekening_kode || '-',
                            item.rekening_nama || '-',
                            item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.3.3'),
                            item.jenis_aset_nama || 'GEDUNG DAN BANGUNAN',
                            item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : '-')),
                            item.sub_rincian_nama || '-',
                            groupAnggaranTotal,
                            groupRealisasiTotal
                        ];
                        isFirstRowInGroup = false;
                    } else {
                        col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                    }

                    const isGedungBaru = (item.gedung_is_baru === 'Baru' || !item.gedung_is_baru);

                    kibCRows.push([
                        ...col1to15,                                                 // c0-c14: cols 1-15
                        item.nama_barang || '-',                                     // c15: col 16 (Nama Barang)
                        item.kode_barang || '-',                                     // c16: col 17 (Kode Barang)
                        luasM2,                                                      // c17: col 18 (Luas Lantai M²)
                        kondisiLabel,                                                // c18: col 19 (Kondisi B/KB/RB)
                        item.gedung_bertingkat || 'Bertingkat',                      // c19: col 20 (Bertingkat / Tidak)
                        item.gedung_beton || 'Beton',                                // c20: col 21 (Beton / Tidak)
                        item.gedung_status_tanah || 'Tanah Hak Pakai RSUD',          // c21: col 22 (Status Tanah)
                        item.gedung_kode_aset_tanah || '-',                          // c22: col 23 (Kode aset Tanah)
                        isGedungBaru ? '1' : '-',                                    // c23: col 24 (Baru: '1' jika Baru, '-' jika Lama)
                        getAstapNibar(item),                                         // c24: col 25 (Nibar diambil dari astaps register)
                        isGedungBaru ? '-' : (item.gedung_kapitalisasi_tahun_induk || '-'), // c25: col 26 (Tahun Induk)
                        isGedungBaru ? '-' : (parseFloat(item.gedung_kapitalisasi_nilai_induk) || 0), // c26: col 27 (Nilai Induk s/d ...)
                        item.spk_nomor || '-',                                       // c27: col 28 (SPK No)
                        formatAstapDate(item.spk_tanggal),                           // c28: col 29 (SPK Tgl)
                        item.surat_pesanan_nomor || '-',                             // c29: col 30 (Surat Pesanan No)
                        formatAstapDate(item.surat_pesanan_tanggal),                 // c30: col 31 (Surat Pesanan Tgl)
                        item.kwitansi_nomor || '-',                                  // c31: col 32 (Kwitansi No)
                        formatAstapDate(item.kwitansi_tanggal),                      // c32: col 33 (Kwitansi Tgl)
                        item.faktur_nomor || '-',                                    // c33: col 34 (Invoice No)
                        formatAstapDate(item.faktur_tanggal),                        // c34: col 35 (Invoice Tgl)
                        jumlahBangunan,                                              // c35: col 36 (Jumlah Bangunan)
                        item.satuan || 'Unit Bangunan',                              // c36: col 37 (Nama Satuan Barang)
                        nilaiPerencanaan,                                            // c37: col 38 (Nilai Perencanaan)
                        nilaiFisik,                                                  // c38: col 39 (Nilai Fisik)
                        nilaiPengawasan,                                             // c39: col 40 (Nilai Pengawasan)
                        nilaiAp,                                                     // c40: col 41 (Nilai AP)
                        totalNilaiBarang,                                            // c41: col 42 (Total Nilai Barang)
                        item.sp2d_nomor || '-',                                      // c42: col 43 (SP2D NOMOR)
                        formatAstapDate(item.sp2d_tanggal),                          // c43: col 44 (SP2D TANGGAL)
                        item.bast_dokumen_nomor || '-',                              // c44: col 45 (BAST NOMOR)
                        formatAstapDate(item.bast_dokumen_tanggal),                  // c45: col 46 (BAST TANGGAL)
                        item.alamat_barang || '-',                                   // c46: col 47 (Letak/ Alamat)
                        ...getStep4Columns(item)                                     // c47-c54: cols 48-55
                    ]);
                }
            });
        });

        // ── Baris Footer Total KIB C (55 Kolom) ──────────────────────────────────
        const kibCFooterRow = Array(55).fill("");
        kibCFooterRow[0] = "JUMLAH";
        kibCFooterRow[13] = kibCTotalAnggaran;
        kibCFooterRow[14] = kibCTotalRealisasi;
        kibCFooterRow[17] = kibCTotalLuas;
        kibCFooterRow[35] = kibCTotalUnit;
        kibCFooterRow[37] = kibCTotalPerencanaan;
        kibCFooterRow[38] = kibCTotalFisik;
        kibCFooterRow[39] = kibCTotalPengawasan;
        kibCFooterRow[40] = kibCTotalAp;
        kibCFooterRow[41] = kibCTotalNilaiBarang;
        kibCRows.push(kibCFooterRow);

        // Tanda Tangan KIB C (Format Baku RSUD Koesnadi)
        const kibCSignStartRow = kibCRows.length;
        const kibCSignRows = buildKibSignatureRows(55, 41, ppkNama, ppkNip, signDate, 1);
        kibCSignRows.forEach(r => kibCRows.push(r));

        const wsKibC = XLSX.utils.aoa_to_sheet(kibCRows);
        wsKibC['!cols'] = Array(55).fill({wch: 18});
        wsKibC['!cols'][0] = {wch: 6};
        wsKibC['!cols'][1] = {wch: 14}; wsKibC['!cols'][2] = {wch: 32};
        wsKibC['!cols'][3] = {wch: 14}; wsKibC['!cols'][4] = {wch: 28};
        wsKibC['!cols'][5] = {wch: 16}; wsKibC['!cols'][6] = {wch: 30};
        wsKibC['!cols'][7] = {wch: 18}; wsKibC['!cols'][8] = {wch: 30};
        wsKibC['!cols'][9] = {wch: 14}; wsKibC['!cols'][10] = {wch: 24};
        wsKibC['!cols'][11] = {wch: 18}; wsKibC['!cols'][12] = {wch: 32};
        wsKibC['!cols'][13] = {wch: 22}; wsKibC['!cols'][14] = {wch: 22};
        wsKibC['!cols'][15] = {wch: 32}; wsKibC['!cols'][16] = {wch: 22};
        wsKibC['!cols'][17] = {wch: 16}; wsKibC['!cols'][18] = {wch: 14};
        wsKibC['!cols'][19] = {wch: 18}; wsKibC['!cols'][20] = {wch: 16};
        wsKibC['!cols'][21] = {wch: 24}; wsKibC['!cols'][22] = {wch: 20};
        wsKibC['!cols'][23] = {wch: 16}; wsKibC['!cols'][24] = {wch: 22};
        wsKibC['!cols'][25] = {wch: 16}; wsKibC['!cols'][26] = {wch: 22};
        wsKibC['!cols'][27] = {wch: 22}; wsKibC['!cols'][28] = {wch: 14};
        wsKibC['!cols'][29] = {wch: 22}; wsKibC['!cols'][30] = {wch: 14};
        wsKibC['!cols'][31] = {wch: 22}; wsKibC['!cols'][32] = {wch: 14};
        wsKibC['!cols'][33] = {wch: 22}; wsKibC['!cols'][34] = {wch: 14};
        wsKibC['!cols'][35] = {wch: 18}; wsKibC['!cols'][36] = {wch: 20};
        wsKibC['!cols'][37] = {wch: 22}; wsKibC['!cols'][38] = {wch: 22};
        wsKibC['!cols'][39] = {wch: 22}; wsKibC['!cols'][40] = {wch: 22};
        wsKibC['!cols'][41] = {wch: 22}; wsKibC['!cols'][42] = {wch: 20};
        wsKibC['!cols'][43] = {wch: 14}; wsKibC['!cols'][44] = {wch: 28};
        wsKibC['!cols'][45] = {wch: 14}; wsKibC['!cols'][46] = {wch: 32};
        wsKibC['!cols'][47] = {wch: 28}; wsKibC['!cols'][48] = {wch: 24};
        wsKibC['!cols'][49] = {wch: 24}; wsKibC['!cols'][50] = {wch: 22};
        wsKibC['!cols'][51] = {wch: 30}; wsKibC['!cols'][52] = {wch: 24};
        wsKibC['!cols'][53] = {wch: 22}; wsKibC['!cols'][54] = {wch: 26};

        // ── Merge Cells KIB C (55 Kolom Sesuai Format Baku Gambar) ──────────────
        wsKibC['!merges'] = getKibMerges([
            // Col 1: NO (r3-r6, c0)
            {s:{r:3,c:0}, e:{r:6,c:0}},

            // Col 2-3: Program Pengadaan SIPD (r3-r4 banner c1-c2, r5-r6 sub-headers)
            {s:{r:3,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},  // Kode
            {s:{r:5,c:2}, e:{r:6,c:2}},  // Nama Program

            // Col 4-5: Kegiatan Pengadaan SIPD (r3-r4 banner c3-c4)
            {s:{r:3,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},  // Kode
            {s:{r:5,c:4}, e:{r:6,c:4}},  // Nama Kegiatan Pengadaan

            // Col 6-7: Sub Kegiatan Pengadaan SIPD (r3-r4 banner c5-c6)
            {s:{r:3,c:5}, e:{r:4,c:6}},
            {s:{r:5,c:5}, e:{r:6,c:5}},  // Kode
            {s:{r:5,c:6}, e:{r:6,c:6}},  // Nama Sub Kegiatan Pengadaan

            // Col 8-15: BELANJA MODAL (Top Banner r3, c7-c14)
            {s:{r:3,c:7}, e:{r:3,c:14}},
            // Col 8-9: Rekening Belanja Untuk Pengadaan SIPD
            {s:{r:4,c:7}, e:{r:4,c:8}},
            {s:{r:5,c:7}, e:{r:6,c:7}},   // Kode Rek
            {s:{r:5,c:8}, e:{r:6,c:8}},   // Nama Belanja Pengadaan
            // Col 10-11: Jenis Aset (PMDN 108)
            {s:{r:4,c:9}, e:{r:4,c:10}},
            {s:{r:5,c:9}, e:{r:6,c:9}},   // Kode
            {s:{r:5,c:10}, e:{r:6,c:10}}, // Nama Jenis Aset
            // Col 12-13: Sub Rincian Objek (PMDN 108)
            {s:{r:4,c:11}, e:{r:4,c:12}},
            {s:{r:5,c:11}, e:{r:6,c:11}}, // Kode
            {s:{r:5,c:12}, e:{r:6,c:12}}, // Nama Uraian Sub Rincian Objek
            // Col 14: JUMLAH ANGGARAN (Rp)
            {s:{r:4,c:13}, e:{r:6,c:13}},
            // Col 15: JUMLAH REALISASI (Rp)
            {s:{r:4,c:14}, e:{r:6,c:14}},

            // Col 16-46: RINCIAN BELANJA MODAL ... (Top Banner r3, c15-c45)
            {s:{r:3,c:15}, e:{r:3,c:45}},
            // Kolom standalone (r4-r6 merged):
            {s:{r:4,c:15}, e:{r:6,c:15}},  // Col 16: NAMA BARANG
            {s:{r:4,c:16}, e:{r:6,c:16}},  // Col 17: Kode Barang
            {s:{r:4,c:17}, e:{r:6,c:17}},  // Col 18: Luas Lantai (m²)
            // Col 19-21: Kondisi / Spesifikasi (r4 banner c18-c20)
            {s:{r:4,c:18}, e:{r:4,c:20}},
            {s:{r:5,c:18}, e:{r:6,c:18}},  // Col 19: (B,KB,RB)
            {s:{r:5,c:19}, e:{r:6,c:19}},  // Col 20: Bertingkat / Tidak
            {s:{r:5,c:20}, e:{r:6,c:20}},  // Col 21: Beton / Tidak

            // Col 22-27: Jenis Bangunan (Top banner on r4, c21-c26)
            {s:{r:4,c:21}, e:{r:4,c:26}},
            {s:{r:5,c:21}, e:{r:6,c:21}},  // Col 22: Status Tanah (r5-r6)
            {s:{r:5,c:22}, e:{r:6,c:22}},  // Col 23: Kode aset Tanah (r5-r6)
            {s:{r:5,c:23}, e:{r:6,c:23}},  // Col 24: Baru (r5-r6)
            // Col 25-27: Kapitalisasi (Sub banner on r5, c24-c26)
            {s:{r:5,c:24}, e:{r:5,c:26}},
            // r6: Nibar (c24), Tahun Induk (c25), Nilai Induk (c26)

            // Col 28-35: Riwayat Pembelian (r4 banner c27-c34)
            {s:{r:4,c:27}, e:{r:4,c:34}},
            {s:{r:5,c:27}, e:{r:5,c:28}},  // SPK (r5) -> r6: Nomor (c27), Tanggal (c28)
            {s:{r:5,c:29}, e:{r:5,c:30}},  // Surat Pesanan -> r6: Nomor (c29), Tanggal (c30)
            {s:{r:5,c:31}, e:{r:5,c:32}},  // Kwitansi -> r6: Nomor (c31), Tanggal (c32)
            {s:{r:5,c:33}, e:{r:5,c:34}},  // Invoice -> r6: Nomor (c33), Tanggal (c34)
            // Col 36-37: VOLUME (r4 banner c35-c36)
            {s:{r:4,c:35}, e:{r:4,c:36}},
            {s:{r:5,c:35}, e:{r:6,c:35}},  // Jumlah Bangunan
            {s:{r:5,c:36}, e:{r:6,c:36}},  // Nama Satuan Barang
            // Col 38-41: Nilai Barang (Rp) (r4 banner c37-c40)
            {s:{r:4,c:37}, e:{r:4,c:40}},
            {s:{r:5,c:37}, e:{r:6,c:37}},  // Nilai Perencanaan (Rp)
            {s:{r:5,c:38}, e:{r:6,c:38}},  // Nilai Fisik (Rp)
            {s:{r:5,c:39}, e:{r:6,c:39}},  // Nilai Pengawasan
            {s:{r:5,c:40}, e:{r:6,c:40}},  // Nilai AP
            // Col 42: Total Nilai Barang (Rp) (r4-r6, c41)
            {s:{r:4,c:41}, e:{r:6,c:41}},
            // Col 43-44: SP2D (r4-r5 banner, c42-c43) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:42}, e:{r:5,c:43}},
            // Col 45-46: BAST pada SPK/... (r4-r5 banner, c44-c45) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:44}, e:{r:5,c:45}},

            // Col 47: Letak/ Alamat (Berdiri Sendiri r3-r6, c46)
            {s:{r:3,c:46}, e:{r:6,c:46}},

            // Col 48-52: PIHAK PENYEDIA (Top Banner r3-r4, c47-c51)
            {s:{r:3,c:47}, e:{r:4,c:51}},
            {s:{r:5,c:47}, e:{r:6,c:47}},  // Nama Penyedia
            {s:{r:5,c:48}, e:{r:6,c:48}},  // Pemilik Penyedia
            {s:{r:5,c:49}, e:{r:5,c:50}},  // Rekening -> r6: Nama Rek (c49), Nomor Rek (c50)
            {s:{r:5,c:51}, e:{r:6,c:51}},  // Alamat Penyedia

            // Col 53-54: Pejabat Pembuat Komitmen (r3-r4, c52-c53)
            {s:{r:3,c:52}, e:{r:4,c:53}},
            {s:{r:5,c:52}, e:{r:6,c:52}},  // Nama
            {s:{r:5,c:53}, e:{r:6,c:53}},  // NIP

            // Col 55: KET. (berdiri sendiri r3-r6, c54)
            {s:{r:3,c:54}, e:{r:6,c:54}}
        ], 55, kibCTitleRows.length, kibCRows.length, true);
        wsKibC['!merges'].push(...getKibSignatureMerges(kibCSignStartRow, 55, 41, 1, 6, 54));

        applyUnified4StepMasterSheetStyling(wsKibC, kibCRows.length, 55, 30, kibCTitleRows.length, true);
        applySignatureBlockStyling(wsKibC, kibCSignStartRow, 55);
        if (filterCat === 'all' || filterCat === 'KIB C') {
            XLSX.utils.book_append_sheet(wb, wsKibC, filterCat === 'all' ? "4. C" : "KIB C - Gedung & Bangunan");
        }

        // ------------------------------------------------------------------------
        // 5. KIB D (JALAN, IRIGASI DAN JARINGAN) - COMPLETE 4-STEP MASTER SHEET (54 KOLOM)
        // Sesuai Format Baku Gambar: 1-15 (Langkah 1-2), 16-45 (Langkah 3), 46-54 (Langkah 4)
        // ------------------------------------------------------------------------
        const kibDTitleRows = getKibTitleRows("JALAN, IRIGASI DAN JARINGAN", yearLabel, filterTw);
        const kibDRows = [
            ...kibDTitleRows,
            // r3: Main Banner (54 kolom)
            [
                "NO",
                "Program Pengadaan SIPD", "",
                "Kegiatan Pengadaan SIPD", "",
                "Sub Kegiatan Pengadaan SIPD", "",
                "BELANJA MODAL", "", "", "", "", "", "", "",
                "RINCIAN BELANJA MODAL SESUAI SPK / SURAT PESANAN / KWITANSI / INVOICE / " + yearLabel, "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "",
                "Letak/ Alamat",
                "PIHAK PENYEDIA", "", "", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub Banner (Level 2)
            [
                "",
                "", "",
                "", "",
                "", "",
                "Rekening Belanja Untuk Pengadaan SIPD", "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH ANGGARAN (Rp)",
                "JUMLAH REALISASI (Rp)",
                "NAMA BARANG (Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang (Kode Sub Sub Rincian Objek PMDN 108)",
                "Luas  (P X L)",
                "Kondisi / Spesifikasi", "", "",
                "Jenis Bangunan", "", "", "", "", "",
                "Riwayat Pembelian", "", "", "", "", "", "", "",
                "VOLUME", "",
                "Nilai Satuan Barang (Rp)", "", "",
                "Total Nilai Barang (Rp)",
                "SP2D", "",
                "BAST pada SPK/Surat Pesanan/Kwitansi/Invoice", "",
                "",
                "", "",
                "Rekening", "",
                "",
                "", "",
                ""
            ],
            // r5: Sub Header (Level 3)
            [
                "",
                "Kode", "Nama Program",
                "Kode", "Nama Kegiatan Pengadaan",
                "Kode", "Nama Sub Kegiatan Pengadaan",
                "Kode Rek", "Nama Belanja Pengadaan",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "",
                "",
                "",
                "",
                "",
                "(B,KB,RB)", "Bertingkat/ Tidak", "Beton/ Tidak",
                "Status Tanah",
                "Kode aset Tanah",
                "Baru",
                "Kapitalisasi", "", "",
                "SPK", "",
                "Surat Pesanan", "",
                "Kwitansi", "",
                "Invoice", "",
                "Jumlah", "Nama Satuan Barang",
                "Nilai Perencanaan (Rp)", "Nilai Fisik (Rp)", "Nilai Pengawasan",
                "",
                "", "",
                "", "",
                "",
                "Nama Penyedia", "Pemilik Penyedia",
                "", "",
                "Alamat Penyedia",
                "Nama", "NIP",
                ""
            ],
            // r6: Technical Sub Detail (Level 4)
            [
                "", "", "", "", "", "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "",
                "", "", "",
                "Nibar", "Tahun Induk", "Nilai Induk s/d " + (parseInt(yearLabel) - 1 || '2025'),
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "", "",
                "", "", "",
                "",
                "NOMOR", "TANGGAL",
                "NOMOR", "TANGGAL",
                "",
                "", "", "Nama Rek", "Nomor Rek", "",
                "", "",
                ""
            ],
            // r7: Column Numbers (1 s/d 54)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26", "27", "28", "29", "30", "31", "32", "33", "34", "35", "36", "37", "38", "39", "40", "41", "42", "43", "44", "45",
                "46", "47", "48", "49", "50", "51", "52", "53", "54"
            ]
        ];

        // ── Grouping KIB D Berdasarkan Sub Rincian Objek PMDN 108 ──────────────
        const kibDGroups = {};
        categories['KIB D'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.3.4.01.01.01');
            if (!kibDGroups[groupKey]) kibDGroups[groupKey] = [];
            kibDGroups[groupKey].push(item);
        });

        let globalKibDNo = 1;
        let kibDTotalAnggaran = 0, kibDTotalRealisasi = 0, kibDTotalLuas = 0, kibDTotalUnit = 0;
        let kibDTotalPerencanaan = 0, kibDTotalFisik = 0, kibDTotalPengawasan = 0, kibDTotalNilaiBarang = 0;

        Object.keys(kibDGroups).forEach(groupKey => {
            const groupItems = kibDGroups[groupKey];
            let groupAnggaranTotal = 0;
            groupItems.forEach(it => {
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0));
            });
            const groupRealisasiTotal = groupItems.reduce((acc, curr) => {
                const val = typeof curr.total_realisasi_num === 'number' ? curr.total_realisasi_num : (parseFloat(curr.total_realisasi) || 0);
                return acc + val;
            }, 0);

            kibDTotalAnggaran += groupAnggaranTotal;
            kibDTotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                let spec = item.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch (e) { spec = {}; }
                }
                const totalVal = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || 0);
                const nilaiPerencanaan = parseFloat(item.jaringan_nilai_perencanaan) || parseFloat(item.nilai_perencanaan) || 0;
                const nilaiFisik = parseFloat(item.jaringan_nilai_fisik) || parseFloat(item.nilai_fisik) || totalVal;
                const nilaiPengawasan = parseFloat(item.jaringan_nilai_pengawasan) || parseFloat(item.nilai_pengawasan) || 0;
                const totalNilaiBarang = (nilaiPerencanaan + nilaiFisik + nilaiPengawasan) || totalVal;
                const jumlahUnit = parseInt(item.jumlah_volume) || parseInt(item.jumlah_unit) || 1;
                const luasM2 = parseFloat(item.jaringan_luas_m2) || parseFloat(item.luas_m2) || 0;

                kibDTotalLuas += luasM2;
                kibDTotalUnit += jumlahUnit;
                kibDTotalPerencanaan += nilaiPerencanaan;
                kibDTotalFisik += nilaiFisik;
                kibDTotalPengawasan += nilaiPengawasan;
                kibDTotalNilaiBarang += totalNilaiBarang;

                const kondisiLabel = item.kondisi ? (item.kondisi === 'B' ? 'Baik' : (item.kondisi === 'KB' ? 'Kurang Baik' : (item.kondisi === 'RB' ? 'Rusak Berat' : item.kondisi))) : 'Baik';

                let col1to15 = [];
                if (isFirstRowInGroup) {
                    col1to15 = [
                        globalKibDNo++,
                        item.program_kode || '-',
                        item.program_nama || '-',
                        item.kegiatan_kode || '-',
                        item.kegiatan_nama || '-',
                        item.sub_kegiatan_kode || '-',
                        item.sub_kegiatan_nama || '-',
                        item.rekening_kode || '-',
                        item.rekening_nama || '-',
                        item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.3.4'),
                        item.jenis_aset_nama || 'JALAN, IRIGASI DAN JARINGAN',
                        item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : '-')),
                        item.sub_rincian_nama || '-',
                        groupAnggaranTotal,
                        groupRealisasiTotal
                    ];
                    isFirstRowInGroup = false;
                } else {
                    col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                }

                const isBaru = (item.jaringan_is_baru === 'Baru' || item.gedung_is_baru === 'Baru' || !item.jaringan_is_baru);

                kibDRows.push([
                    ...col1to15,                                                 // c0-c14: cols 1-15
                    item.nama_barang || '-',                                     // c15: col 16 (Nama Barang)
                    item.kode_barang || '-',                                     // c16: col 17 (Kode Barang)
                    luasM2,                                                      // c17: col 18 (Luas M²)
                    kondisiLabel,                                                // c18: col 19 (Kondisi B/KB/RB)
                    item.jaringan_bertingkat || item.bertingkat || item.gedung_bertingkat || '-', // c19: col 20 (Bertingkat/ Tidak)
                    item.jaringan_beton || item.beton || item.gedung_beton || '-',                // c20: col 21 (Beton/ Tidak)
                    item.jaringan_status_tanah || item.gedung_status_tanah || 'Tanah Hak Pakai RSUD', // c21: col 22 (Status Tanah)
                    item.jaringan_kode_aset_tanah || item.gedung_kode_aset_tanah || '-', // c22: col 23 (Kode aset Tanah)
                    isBaru ? '1' : '-',                                          // c23: col 24 (Baru: '1' jika Baru, '-' jika Lama)
                    getAstapNibar(item),                                         // c24: col 25 (Nibar diambil dari astaps register)
                    isBaru ? '-' : (item.jaringan_kapitalisasi_tahun_induk || item.gedung_kapitalisasi_tahun_induk || '-'),                 // c25: col 26 (Tahun Induk)
                    isBaru ? '-' : (parseFloat(item.jaringan_kapitalisasi_nilai_induk || item.gedung_kapitalisasi_nilai_induk) || 0),       // c26: col 27 (Nilai Induk s/d ...)
                    item.spk_nomor || '-',                                       // c27: col 28 (SPK No)
                    formatAstapDate(item.spk_tanggal),                           // c28: col 29 (SPK Tgl)
                    item.surat_pesanan_nomor || '-',                             // c29: col 30 (Surat Pesanan No)
                    formatAstapDate(item.surat_pesanan_tanggal),                 // c30: col 31 (Surat Pesanan Tgl)
                    item.kwitansi_nomor || '-',                                  // c31: col 32 (Kwitansi No)
                    formatAstapDate(item.kwitansi_tanggal),                      // c32: col 33 (Kwitansi Tgl)
                    item.faktur_nomor || '-',                                    // c33: col 34 (Invoice No)
                    formatAstapDate(item.faktur_tanggal),                        // c34: col 35 (Invoice Tgl)
                    jumlahUnit,                                                  // c35: col 36 (Jumlah)
                    item.satuan || 'Meter / Jaringan',                           // c36: col 37 (Nama Satuan Barang)
                    nilaiPerencanaan,                                            // c37: col 38 (Nilai Perencanaan)
                    nilaiFisik,                                                  // c38: col 39 (Nilai Fisik)
                    nilaiPengawasan,                                             // c39: col 40 (Nilai Pengawasan)
                    totalNilaiBarang,                                            // c40: col 41 (Total Nilai Barang)
                    item.sp2d_nomor || '-',                                      // c41: col 42 (SP2D NOMOR)
                    formatAstapDate(item.sp2d_tanggal),                          // c42: col 43 (SP2D TANGGAL)
                    item.bast_dokumen_nomor || '-',                              // c43: col 44 (BAST NOMOR)
                    formatAstapDate(item.bast_dokumen_tanggal),                  // c44: col 45 (BAST TANGGAL)
                    item.alamat_barang || '-',                                   // c45: col 46 (Letak/ Alamat)
                    ...getStep4Columns(item)                                     // c46-c53: cols 47-54
                ]);
            });
        });

        // ── Baris Footer Total KIB D (54 Kolom) ──────────────────────────────────
        const kibDFooterRow = Array(54).fill("");
        kibDFooterRow[0] = "JUMLAH";
        kibDFooterRow[13] = kibDTotalAnggaran;
        kibDFooterRow[14] = kibDTotalRealisasi;
        kibDFooterRow[17] = kibDTotalLuas;
        kibDFooterRow[35] = kibDTotalUnit;
        kibDFooterRow[37] = kibDTotalPerencanaan;
        kibDFooterRow[38] = kibDTotalFisik;
        kibDFooterRow[39] = kibDTotalPengawasan;
        kibDFooterRow[40] = kibDTotalNilaiBarang;
        kibDRows.push(kibDFooterRow);

        // Tanda Tangan KIB D (Format Baku RSUD Koesnadi)
        const kibDSignStartRow = kibDRows.length;
        const kibDSignRows = buildKibSignatureRows(54, 40, ppkNama, ppkNip, signDate, 1);
        kibDSignRows.forEach(r => kibDRows.push(r));

        const wsKibD = XLSX.utils.aoa_to_sheet(kibDRows);
        wsKibD['!cols'] = Array(54).fill({wch: 18});
        wsKibD['!cols'][0] = {wch: 6};
        wsKibD['!cols'][1] = {wch: 14}; wsKibD['!cols'][2] = {wch: 32};
        wsKibD['!cols'][3] = {wch: 14}; wsKibD['!cols'][4] = {wch: 28};
        wsKibD['!cols'][5] = {wch: 16}; wsKibD['!cols'][6] = {wch: 30};
        wsKibD['!cols'][7] = {wch: 18}; wsKibD['!cols'][8] = {wch: 30};
        wsKibD['!cols'][9] = {wch: 14}; wsKibD['!cols'][10] = {wch: 24};
        wsKibD['!cols'][11] = {wch: 18}; wsKibD['!cols'][12] = {wch: 32};
        wsKibD['!cols'][13] = {wch: 22}; wsKibD['!cols'][14] = {wch: 22};
        wsKibD['!cols'][15] = {wch: 32}; wsKibD['!cols'][16] = {wch: 22};
        wsKibD['!cols'][17] = {wch: 16}; wsKibD['!cols'][18] = {wch: 14};
        wsKibD['!cols'][19] = {wch: 20}; wsKibD['!cols'][20] = {wch: 18};
        wsKibD['!cols'][21] = {wch: 24}; wsKibD['!cols'][22] = {wch: 20};
        wsKibD['!cols'][23] = {wch: 16}; wsKibD['!cols'][24] = {wch: 22};
        wsKibD['!cols'][25] = {wch: 16}; wsKibD['!cols'][26] = {wch: 22};
        wsKibD['!cols'][27] = {wch: 22}; wsKibD['!cols'][28] = {wch: 14};
        wsKibD['!cols'][29] = {wch: 22}; wsKibD['!cols'][30] = {wch: 14};
        wsKibD['!cols'][31] = {wch: 22}; wsKibD['!cols'][32] = {wch: 14};
        wsKibD['!cols'][33] = {wch: 22}; wsKibD['!cols'][34] = {wch: 14};
        wsKibD['!cols'][35] = {wch: 18}; wsKibD['!cols'][36] = {wch: 20};
        wsKibD['!cols'][37] = {wch: 22}; wsKibD['!cols'][38] = {wch: 22};
        wsKibD['!cols'][39] = {wch: 22}; wsKibD['!cols'][40] = {wch: 22};
        wsKibD['!cols'][41] = {wch: 20}; wsKibD['!cols'][42] = {wch: 14};
        wsKibD['!cols'][43] = {wch: 28}; wsKibD['!cols'][44] = {wch: 14};
        wsKibD['!cols'][45] = {wch: 32}; wsKibD['!cols'][46] = {wch: 28};
        wsKibD['!cols'][47] = {wch: 24}; wsKibD['!cols'][48] = {wch: 24};
        wsKibD['!cols'][49] = {wch: 22}; wsKibD['!cols'][50] = {wch: 30};
        wsKibD['!cols'][51] = {wch: 24}; wsKibD['!cols'][52] = {wch: 22};
        wsKibD['!cols'][53] = {wch: 26};

        // ── Merge Cells KIB D (54 Kolom Sesuai Format Baku Gambar) ──────────────
        wsKibD['!merges'] = getKibMerges([
            // Col 1: NO (r3-r6, c0)
            {s:{r:3,c:0}, e:{r:6,c:0}},

            // Col 2-3: Program Pengadaan SIPD (r3-r4 banner c1-c2, r5-r6 sub-headers)
            {s:{r:3,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},  // Kode
            {s:{r:5,c:2}, e:{r:6,c:2}},  // Nama Program

            // Col 4-5: Kegiatan Pengadaan SIPD (r3-r4 banner c3-c4)
            {s:{r:3,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},  // Kode
            {s:{r:5,c:4}, e:{r:6,c:4}},  // Nama Kegiatan Pengadaan

            // Col 6-7: Sub Kegiatan Pengadaan SIPD (r3-r4 banner c5-c6)
            {s:{r:3,c:5}, e:{r:4,c:6}},
            {s:{r:5,c:5}, e:{r:6,c:5}},  // Kode
            {s:{r:5,c:6}, e:{r:6,c:6}},  // Nama Sub Kegiatan Pengadaan

            // Col 8-15: BELANJA MODAL (Top Banner r3, c7-c14)
            {s:{r:3,c:7}, e:{r:3,c:14}},
            // Col 8-9: Rekening Belanja Untuk Pengadaan SIPD
            {s:{r:4,c:7}, e:{r:4,c:8}},
            {s:{r:5,c:7}, e:{r:6,c:7}},   // Kode Rek
            {s:{r:5,c:8}, e:{r:6,c:8}},   // Nama Belanja Pengadaan
            // Col 10-11: Jenis Aset (PMDN 108)
            {s:{r:4,c:9}, e:{r:4,c:10}},
            {s:{r:5,c:9}, e:{r:6,c:9}},   // Kode
            {s:{r:5,c:10}, e:{r:6,c:10}}, // Nama Jenis Aset
            // Col 12-13: Sub Rincian Objek (PMDN 108)
            {s:{r:4,c:11}, e:{r:4,c:12}},
            {s:{r:5,c:11}, e:{r:6,c:11}}, // Kode
            {s:{r:5,c:12}, e:{r:6,c:12}}, // Nama Uraian Sub Rincian Objek
            // Col 14: JUMLAH ANGGARAN (Rp)
            {s:{r:4,c:13}, e:{r:6,c:13}},
            // Col 15: JUMLAH REALISASI (Rp)
            {s:{r:4,c:14}, e:{r:6,c:14}},

            // Col 16-45: RINCIAN BELANJA MODAL ... (Top Banner r3, c15-c44)
            {s:{r:3,c:15}, e:{r:3,c:44}},
            // Kolom standalone (r4-r6 merged):
            {s:{r:4,c:15}, e:{r:6,c:15}},  // Col 16: NAMA BARANG
            {s:{r:4,c:16}, e:{r:6,c:16}},  // Col 17: Kode Barang
            {s:{r:4,c:17}, e:{r:6,c:17}},  // Col 18: Luas  (P X L)
            // Col 19-21: Kondisi / Spesifikasi (r4 banner c18-c20)
            {s:{r:4,c:18}, e:{r:4,c:20}},
            {s:{r:5,c:18}, e:{r:6,c:18}},  // Col 19: (B,KB,RB)
            {s:{r:5,c:19}, e:{r:6,c:19}},  // Col 20: Bertingkat/ Tidak
            {s:{r:5,c:20}, e:{r:6,c:20}},  // Col 21: Beton/ Tidak

            // Col 22-27: Jenis Bangunan (Top banner on r4, c21-c26)
            {s:{r:4,c:21}, e:{r:4,c:26}},
            {s:{r:5,c:21}, e:{r:6,c:21}},  // Col 22: Status Tanah (r5-r6)
            {s:{r:5,c:22}, e:{r:6,c:22}},  // Col 23: Kode aset Tanah (r5-r6)
            {s:{r:5,c:23}, e:{r:6,c:23}},  // Col 24: Baru (r5-r6)
            // Col 25-27: Kapitalisasi (Sub banner on r5, c24-c26)
            {s:{r:5,c:24}, e:{r:5,c:26}},
            // r6: Nibar (c24), Tahun Induk (c25), Nilai Induk (c26)

            // Col 28-35: Riwayat Pembelian (r4 banner c27-c34)
            {s:{r:4,c:27}, e:{r:4,c:34}},
            {s:{r:5,c:27}, e:{r:5,c:28}},  // SPK (r5) -> r6: Nomor (c27), Tanggal (c28)
            {s:{r:5,c:29}, e:{r:5,c:30}},  // Surat Pesanan -> r6: Nomor (c29), Tanggal (c30)
            {s:{r:5,c:31}, e:{r:5,c:32}},  // Kwitansi -> r6: Nomor (c31), Tanggal (c32)
            {s:{r:5,c:33}, e:{r:5,c:34}},  // Invoice -> r6: Nomor (c33), Tanggal (c34)
            // Col 36-37: VOLUME (r4 banner c35-c36)
            {s:{r:4,c:35}, e:{r:4,c:36}},
            {s:{r:5,c:35}, e:{r:6,c:35}},  // Jumlah
            {s:{r:5,c:36}, e:{r:6,c:36}},  // Nama Satuan Barang
            // Col 38-40: Nilai Satuan Barang (Rp) (r4 banner c37-c39)
            {s:{r:4,c:37}, e:{r:4,c:39}},
            {s:{r:5,c:37}, e:{r:6,c:37}},  // Nilai Perencanaan (Rp)
            {s:{r:5,c:38}, e:{r:6,c:38}},  // Nilai Fisik (Rp)
            {s:{r:5,c:39}, e:{r:6,c:39}},  // Nilai Pengawasan
            // Col 41: Total Nilai Barang (Rp) (r4-r6, c40)
            {s:{r:4,c:40}, e:{r:6,c:40}},
            // Col 42-43: SP2D (r4-r5 banner, c41-c42) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:41}, e:{r:5,c:42}},
            // Col 44-45: BAST pada SPK/... (r4-r5 banner, c43-c44) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:43}, e:{r:5,c:44}},

            // Col 46: Letak/ Alamat (Berdiri Sendiri r3-r6, c45)
            {s:{r:3,c:45}, e:{r:6,c:45}},

            // Col 47-51: PIHAK PENYEDIA (Top Banner r3-r4, c46-c50)
            {s:{r:3,c:46}, e:{r:4,c:50}},
            {s:{r:5,c:46}, e:{r:6,c:46}},  // Nama Penyedia
            {s:{r:5,c:47}, e:{r:6,c:47}},  // Pemilik Penyedia
            {s:{r:5,c:48}, e:{r:5,c:49}},  // Rekening -> r6: Nama Rek (c48), Nomor Rek (c49)
            {s:{r:5,c:50}, e:{r:6,c:50}},  // Alamat Penyedia

            // Col 52-53: Pejabat Pembuat Komitmen (r3-r4, c51-c52)
            {s:{r:3,c:51}, e:{r:4,c:52}},
            {s:{r:5,c:51}, e:{r:6,c:51}},  // Nama
            {s:{r:5,c:52}, e:{r:6,c:52}},  // NIP

            // Col 54: KET. (berdiri sendiri r3-r6, c53)
            {s:{r:3,c:53}, e:{r:6,c:53}}
        ], 54, kibDTitleRows.length, kibDRows.length, true);
        wsKibD['!merges'].push(...getKibSignatureMerges(kibDSignStartRow, 54, 40, 1, 6, 53));

        applyUnified4StepMasterSheetStyling(wsKibD, kibDRows.length, 54, 30, kibDTitleRows.length, true);
        applySignatureBlockStyling(wsKibD, kibDSignStartRow, 54);
        if (filterCat === 'all' || filterCat === 'KIB D') {
            XLSX.utils.book_append_sheet(wb, wsKibD, filterCat === 'all' ? "5. D" : "KIB D - Jalan & Jaringan");
        }

        // ------------------------------------------------------------------------
        // 6. KIB E (ASET TETAP LAINNYA) - COMPLETE 4-STEP MASTER SHEET
        // Sesuai Format Baku: 1-15 (Langkah 1-2), 16-45 (Langkah 3), 46-54 (Langkah 4)
        // ------------------------------------------------------------------------
        const kibETitleRows = getKibTitleRows("ASET TETAP LAINNYA", yearLabel, filterTw);
        const kibERows = [
            ...kibETitleRows,
            // r3: Main Banner (53 kolom: c0-c14 Langkah 1-2, c15-c43 Langkah 3, c44-c52 Langkah 4)
            [
                "NO",
                "Program Pengadaan SIPD", "",
                "Kegiatan Pengadaan SIPD", "",
                "Sub Kegiatan Pengadaan SIPD", "",
                "BELANJA MODAL", "", "", "", "", "", "", "",
                "RINCIAN BELANJA MODAL SESUAI SPK / SURAT PESANAN / KWITANSI / INVOICE / " + yearLabel,
                "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "", "",
                "RUANG /\nPEMEGANG",
                "PIHAK PENYEDIA", "", "", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub-Banner Level 1 (53 kolom)
            [
                "",
                "", "",
                "", "",
                "", "",
                "Rekening Belanja Untuk Pengadaan SIPD", "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH ANGGARAN (Rp)",
                "JUMLAH REALISASI (Rp)",
                "NAMA BARANG\n(Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang\n(Kode Sub Sub Rincian Objek PMDN 108)",
                "BUKU PERPUSTAKAAN", "", "",
                "Barang Bercorak Kesenian / Kebudayaan", "", "", "",
                "Hewan Ternak / Tumbuhan", "", "",
                "Riwayat Pembelian", "", "", "", "", "", "", "",
                "VOLUME", "", "",
                "ADMINISTRASI PROYEK (Rp)",
                "Total Nilai Barang (Rp)",
                "SP2D", "",
                "BAST pada SPK/Surat Pesanan/Kwitansi/Invoice", "",
                "",
                "Nama Penyedia", "Pemilik Penyedia", "Rekening", "", "Alamat Penyedia",
                "", "",
                ""
            ],
            // r5: Sub-Banner Level 2 (53 kolom: c0-c14, c15-c43, c44-c52)
            [
                "",
                "Kode", "Nama Program",
                "Kode", "Nama Kegiatan Pengadaan",
                "Kode", "Nama Sub Kegiatan Pengadaan",
                "Kode Rek", "Nama Belanja Pengadaan",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "", "",
                "",
                "",
                "", "", "",
                "", "", "", "",
                "", "", "",
                "SPK", "", "Surat Pesanan", "", "Kwitansi", "", "Invoice", "",
                "", "", "",
                "",
                "",
                "", "",
                "", "",
                "",
                "", "", "Nama Rek", "Nomor Rek", "",
                "Nama", "NIP",
                ""
            ],
            // r6: Technical Sub Detail (Level 4 - 53 kolom: c0-c14, c15-c43, c44-c52)
            [
                "",
                "", "", "", "", "", "", "", "", "", "", "", "", "", "",
                "",
                "",
                "Judul", "Pencipta", "Spesifikasi",
                "Asal Daerah", "Pencipta", "Spesifikasi", "Bahan",
                "Ukuran (m/cm)", "Judul", "Spesifikasi",
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "Jumlah Barang", "Nama Satuan Barang", "Nilai Satuan Barang (Rp)",
                "",
                "",
                "NOMOR", "TANGGAL",
                "NOMOR", "TANGGAL",
                "",
                "", "", "", "", "",
                "", "",
                ""
            ],
            // r7: Column Numbers (53 kolom: 1-15, 16-44, 45-53)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26", "27", "28", "29", "30", "31", "32", "33", "34", "35", "36", "37", "38", "39", "40 = 38+39", "41", "42", "43", "44",
                "45", "46", "47", "48", "49", "50", "51", "52", "53"
            ]
        ];

        // ── Grouping KIB E Berdasarkan Sub Rincian Objek PMDN 108 ──────────────
        const kibEGroups = {};
        categories['KIB E'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.3.5.01.01.01');
            if (!kibEGroups[groupKey]) kibEGroups[groupKey] = [];
            kibEGroups[groupKey].push(item);
        });

        let globalKibENo = 1;
        let kibETotalAnggaran = 0, kibETotalRealisasi = 0, kibETotalUnit = 0, kibETotalAdminProyek = 0, kibETotalNilaiBarang = 0;
        Object.keys(kibEGroups).forEach(groupKey => {
            const groupItems = kibEGroups[groupKey];
            let groupAnggaranTotal = 0;
            groupItems.forEach(it => {
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0));
            });
            const groupRealisasiTotal = groupItems.reduce((acc, curr) => {
                const val = typeof curr.total_realisasi_num === 'number' ? curr.total_realisasi_num : (parseFloat(curr.total_realisasi) || 0);
                return acc + val;
            }, 0);

            kibETotalAnggaran += groupAnggaranTotal;
            kibETotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                let spec = item.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch (e) { spec = {}; }
                } else if (!spec || typeof spec !== 'object') {
                    spec = {};
                }

                if (spec.lainnya_items && Array.isArray(spec.lainnya_items) && spec.lainnya_items.length > 0) {
                    spec.lainnya_items.forEach((lItem) => {
                        const qty = parseInt(lItem.lainnya_jumlah_barang) || 1;
                        const nilaiSatuan = parseFloat(lItem.lainnya_nilai_satuan) || 0;
                        const adminProyek = parseFloat(lItem.lainnya_administrasi_proyek) || 0;
                        const totalNilaiBarang = (qty * nilaiSatuan) + adminProyek;
                        const ruangUnit = lItem.ruang_pemegang_lainnya || lItem.ruang_pemegang || item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : '-');

                        kibETotalUnit += qty;
                        kibETotalAdminProyek += adminProyek;
                        kibETotalNilaiBarang += totalNilaiBarang;

                        const subType = lItem.kib_e_sub_type || spec.kib_e_sub_type || 'buku';

                        const judulBuku = (subType === 'buku') ? (lItem.lainnya_buku_judul || lItem.lainnya_nama_barang || item.nama_barang || '-') : '-';
                        const penciptaBuku = (subType === 'buku') ? (lItem.lainnya_buku_pencipta || '-') : '-';
                        const spesifikasiBuku = (subType === 'buku') ? (lItem.lainnya_buku_spesifikasi || '-') : '-';

                        const asalKesenian = (subType === 'kesenian') ? (lItem.lainnya_kesenian_asal || '-') : '-';
                        const penciptaKesenian = (subType === 'kesenian') ? (lItem.lainnya_kesenian_pencipta || '-') : '-';
                        const spesifikasiKesenian = (subType === 'kesenian') ? (lItem.lainnya_kesenian_spesifikasi || '-') : '-';
                        const bahanKesenian = (subType === 'kesenian') ? (lItem.lainnya_kesenian_bahan || '-') : '-';
                        const ukuranKesenian = (subType === 'kesenian') ? (lItem.lainnya_kesenian_ukuran || '-') : '-';

                        const judulHewan = (subType === 'hewan_tumbuhan') ? (lItem.lainnya_hewan_judul || lItem.lainnya_hewan_jenis || lItem.lainnya_nama_barang || item.nama_barang || '-') : '-';
                        const spesifikasiHewan = (subType === 'hewan_tumbuhan') ? (lItem.lainnya_hewan_spesifikasi || '-') : '-';

                        let col1to15 = [];
                        if (isFirstRowInGroup) {
                            col1to15 = [
                                globalKibENo++,
                                item.program_kode || '-',
                                item.program_nama || '-',
                                item.kegiatan_kode || '-',
                                item.kegiatan_nama || '-',
                                item.sub_kegiatan_kode || '-',
                                item.sub_kegiatan_nama || '-',
                                item.rekening_kode || '-',
                                item.rekening_nama || '-',
                                item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.3.5'),
                                item.jenis_aset_nama || 'ASET TETAP LAINNYA',
                                item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : '-')),
                                item.sub_rincian_nama || '-',
                                groupAnggaranTotal,
                                groupRealisasiTotal
                            ];
                            isFirstRowInGroup = false;
                        } else {
                            col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                        }

                        kibERows.push([
                            ...col1to15,                                                 // c0-c14: cols 1-15
                            lItem.lainnya_nama_barang || item.nama_barang || '-',        // c15: col 16/17 (Nama Barang)
                            lItem.lainnya_kode_barang || item.kode_barang || '-',        // c16: col 17/18 (Kode Barang)
                            judulBuku,                                                   // c17: col 19 (Judul Buku)
                            penciptaBuku,                                                // c18: col 20 (Pencipta Buku)
                            spesifikasiBuku,                                             // c19: col 21 (Spesifikasi Buku)
                            asalKesenian,                                                // c20: col 22 (Asal Daerah)
                            penciptaKesenian,                                            // c21: col 23 (Pencipta Seni)
                            spesifikasiKesenian,                                         // c22: col 24 (Spesifikasi Seni)
                            bahanKesenian,                                               // c23: col 25 (Bahan Seni)
                            ukuranKesenian,                                              // c24: col 26 (Ukuran m/cm)
                            judulHewan,                                                  // c25: col 27 (Judul/Jenis Hewan)
                            spesifikasiHewan,                                            // c26: col 28 (Spesifikasi Hewan)
                            item.spk_nomor || '-',                                       // c27: col 29 (SPK No)
                            formatAstapDate(item.spk_tanggal),                           // c28: col 30 (SPK Tgl)
                            item.surat_pesanan_nomor || '-',                             // c29: col 31 (Surat Pesanan No)
                            formatAstapDate(item.surat_pesanan_tanggal),                 // c30: col 32 (Surat Pesanan Tgl)
                            item.kwitansi_nomor || '-',                                  // c31: col 33 (Kwitansi No)
                            formatAstapDate(item.kwitansi_tanggal),                      // c32: col 34 (Kwitansi Tgl)
                            item.faktur_nomor || '-',                                    // c33: col 35 (Invoice No)
                            formatAstapDate(item.faktur_tanggal),                        // c34: col 36 (Invoice Tgl)
                            qty,                                                         // c35: col 37 (Jumlah Barang)
                            lItem.lainnya_satuan || item.satuan || 'Eksemplar',          // c36: col 38 (Nama Satuan Barang)
                            nilaiSatuan,                                                 // c37: col 39 (Nilai Satuan Barang)
                            adminProyek,                                                 // c38: col 40 (Administrasi Proyek)
                            totalNilaiBarang,                                            // c39: col 41 (Total Nilai Barang)
                            item.sp2d_nomor || '-',                                      // c40: col 42 (SP2D NOMOR)
                            item.sp2d_tanggal || '-',                                    // c41: col 43 (SP2D TANGGAL)
                            item.bast_dokumen_nomor || '-',                              // c42: col 44 (BAST NOMOR)
                            item.bast_dokumen_tanggal || '-',                            // c43: col 45 (BAST TANGGAL)
                            ruangUnit,                                                   // c44: col 46 (RUANG / PEMEGANG)
                            ...getStep4Columns(item)                                     // c45-c52: cols 47-54 (Penyedia, PPK, Ket)
                        ]);
                    });
                } else {
                    const totalVal = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || 0);
                    const jumlahUnit = parseInt(item.jumlah_volume) || parseInt(item.jumlah_unit) || 1;
                    const hargaSatuan = parseFloat(item.harga_satuan) || (jumlahUnit > 0 ? (totalVal / jumlahUnit) : totalVal);
                    const adminProyek = parseFloat(item.administrasi_proyek) || parseFloat(item.admin_proyek) || 0;
                    const totalNilaiBarang = (hargaSatuan * jumlahUnit + adminProyek) || totalVal;
                    const ruangUnit = item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : '-');

                    kibETotalUnit += jumlahUnit;
                    kibETotalAdminProyek += adminProyek;
                    kibETotalNilaiBarang += totalNilaiBarang;

                    const subType = spec.kib_e_sub_type || (spec.buku_judul || item.judul_buku ? 'buku' : (spec.kesenian_asal || item.asal_kesenian ? 'kesenian' : (spec.hewan_jenis || item.judul_hewan ? 'hewan_tumbuhan' : '')));

                    const judulBuku = (subType === 'buku' || (!subType && (spec.buku_judul || item.judul_buku))) ? (spec.buku_judul || item.judul_buku || item.judul_pencipta || item.nama_barang || '-') : '-';
                    const penciptaBuku = (subType === 'buku' || (!subType && (spec.buku_pencipta || item.pencipta))) ? (spec.buku_pencipta || item.pencipta || item.judul_pencipta || '-') : '-';
                    const spesifikasiBuku = (subType === 'buku' || (!subType && (spec.buku_spesifikasi || item.spesifikasi))) ? (spec.buku_spesifikasi || item.spesifikasi || '-') : '-';

                    const asalKesenian = (subType === 'kesenian' || (!subType && (spec.kesenian_asal || item.asal_kesenian))) ? (spec.kesenian_asal || item.asal_kesenian || '-') : '-';
                    const penciptaKesenian = (subType === 'kesenian' || (!subType && (spec.kesenian_pencipta || item.pencipta_kesenian))) ? (spec.kesenian_pencipta || item.pencipta_kesenian || item.pencipta || '-') : '-';
                    const spesifikasiKesenian = (subType === 'kesenian' || (!subType && (spec.kesenian_spesifikasi || item.spesifikasi))) ? (spec.kesenian_spesifikasi || item.spesifikasi || '-') : '-';
                    const bahanKesenian = (subType === 'kesenian' || (!subType && (spec.kesenian_bahan || spec.bahan || item.bahan))) ? (spec.kesenian_bahan || spec.bahan || item.bahan || '-') : '-';
                    const ukuranKesenian = (subType === 'kesenian' || (!subType && (spec.kesenian_ukuran || spec.ukuran || item.ukuran))) ? (spec.kesenian_ukuran || spec.ukuran || item.ukuran || '-') : '-';

                    const judulHewan = (subType === 'hewan_tumbuhan' || (!subType && (spec.hewan_judul || spec.hewan_jenis || item.judul_hewan))) ? (spec.hewan_judul || spec.hewan_jenis || item.judul_hewan || item.nama_barang || '-') : '-';
                    const spesifikasiHewan = (subType === 'hewan_tumbuhan' || (!subType && (spec.hewan_spesifikasi || item.spesifikasi))) ? (spec.hewan_spesifikasi || item.spesifikasi || '-') : '-';

                    let col1to15 = [];
                    if (isFirstRowInGroup) {
                        col1to15 = [
                            globalKibENo++,
                            item.program_kode || '-',
                            item.program_nama || '-',
                            item.kegiatan_kode || '-',
                            item.kegiatan_nama || '-',
                            item.sub_kegiatan_kode || '-',
                            item.sub_kegiatan_nama || '-',
                            item.rekening_kode || '-',
                            item.rekening_nama || '-',
                            item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.3.5'),
                            item.jenis_aset_nama || 'ASET TETAP LAINNYA',
                            item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : '-')),
                            item.sub_rincian_nama || '-',
                            groupAnggaranTotal,
                            groupRealisasiTotal
                        ];
                        isFirstRowInGroup = false;
                    } else {
                        col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                    }

                    kibERows.push([
                        ...col1to15,                                                 // c0-c14: cols 1-15
                        item.nama_barang || '-',                                     // c15: col 16/17 (Nama Barang)
                        item.kode_barang || '-',                                     // c16: col 17/18 (Kode Barang)
                        judulBuku,                                                   // c17: col 19 (Judul Buku)
                        penciptaBuku,                                                // c18: col 20 (Pencipta Buku)
                        spesifikasiBuku,                                             // c19: col 21 (Spesifikasi Buku)
                        asalKesenian,                                                // c20: col 22 (Asal Daerah)
                        penciptaKesenian,                                            // c21: col 23 (Pencipta Seni)
                        spesifikasiKesenian,                                         // c22: col 24 (Spesifikasi Seni)
                        bahanKesenian,                                               // c23: col 25 (Bahan Seni)
                        ukuranKesenian,                                              // c24: col 26 (Ukuran m/cm)
                        judulHewan,                                                  // c25: col 27 (Judul/Jenis Hewan)
                        spesifikasiHewan,                                            // c26: col 28 (Spesifikasi Hewan)
                        item.spk_nomor || '-',                                       // c27: col 29 (SPK No)
                        formatAstapDate(item.spk_tanggal),                           // c28: col 30 (SPK Tgl)
                        item.surat_pesanan_nomor || '-',                             // c29: col 31 (Surat Pesanan No)
                        formatAstapDate(item.surat_pesanan_tanggal),                 // c30: col 32 (Surat Pesanan Tgl)
                        item.kwitansi_nomor || '-',                                  // c31: col 33 (Kwitansi No)
                        formatAstapDate(item.kwitansi_tanggal),                      // c32: col 34 (Kwitansi Tgl)
                        item.faktur_nomor || '-',                                    // c33: col 35 (Invoice No)
                        formatAstapDate(item.faktur_tanggal),                        // c34: col 36 (Invoice Tgl)
                        jumlahUnit,                                                  // c35: col 37 (Jumlah Barang)
                        item.satuan || 'Eks / Buah',                                 // c36: col 38 (Nama Satuan Barang)
                        hargaSatuan,                                                 // c37: col 39 (Nilai Satuan Barang)
                        adminProyek,                                                 // c38: col 40 (Administrasi Proyek)
                        totalNilaiBarang,                                            // c39: col 41 (Total Nilai Barang)
                        item.sp2d_nomor || '-',                                      // c40: col 42 (SP2D NOMOR)
                        item.sp2d_tanggal || '-',                                    // c41: col 43 (SP2D TANGGAL)
                        item.bast_dokumen_nomor || '-',                              // c42: col 44 (BAST NOMOR)
                        item.bast_dokumen_tanggal || '-',                            // c43: col 45 (BAST TANGGAL)
                        ruangUnit,                                                   // c44: col 46 (RUANG / PEMEGANG)
                        ...getStep4Columns(item)                                     // c45-c52: cols 47-54 (Penyedia, PPK, Ket)
                    ]);
                }
            });
        });

        // ── Baris Footer Total KIB E (53 Kolom) ──────────────────────────────────
        const kibEFooterRow = Array(53).fill("");
        kibEFooterRow[0] = "JUMLAH";
        kibEFooterRow[13] = kibETotalAnggaran;
        kibEFooterRow[14] = kibETotalRealisasi;
        kibEFooterRow[35] = kibETotalUnit;
        kibEFooterRow[38] = kibETotalAdminProyek;
        kibEFooterRow[39] = kibETotalNilaiBarang;
        kibERows.push(kibEFooterRow);

        // Tanda Tangan KIB E (Format Baku RSUD Koesnadi)
        const kibESignStartRow = kibERows.length;
        const kibESignRows = buildKibSignatureRows(53, 39, ppkNama, ppkNip, signDate, 1);
        kibESignRows.forEach(r => kibERows.push(r));

        const wsKibE = XLSX.utils.aoa_to_sheet(kibERows);
        wsKibE['!cols'] = Array(53).fill({wch: 18});
        wsKibE['!cols'][0] = {wch: 6};
        wsKibE['!cols'][1] = {wch: 14}; wsKibE['!cols'][2] = {wch: 32};
        wsKibE['!cols'][3] = {wch: 14}; wsKibE['!cols'][4] = {wch: 28};
        wsKibE['!cols'][5] = {wch: 16}; wsKibE['!cols'][6] = {wch: 30};
        wsKibE['!cols'][7] = {wch: 18}; wsKibE['!cols'][8] = {wch: 30};
        wsKibE['!cols'][9] = {wch: 14}; wsKibE['!cols'][10] = {wch: 24};
        wsKibE['!cols'][11] = {wch: 18}; wsKibE['!cols'][12] = {wch: 32};
        wsKibE['!cols'][13] = {wch: 22}; wsKibE['!cols'][14] = {wch: 22};
        wsKibE['!cols'][15] = {wch: 32}; wsKibE['!cols'][16] = {wch: 22};
        wsKibE['!cols'][17] = {wch: 24}; wsKibE['!cols'][18] = {wch: 20};
        wsKibE['!cols'][19] = {wch: 24}; wsKibE['!cols'][20] = {wch: 20};
        wsKibE['!cols'][21] = {wch: 20}; wsKibE['!cols'][22] = {wch: 24};
        wsKibE['!cols'][23] = {wch: 18}; wsKibE['!cols'][24] = {wch: 16};
        wsKibE['!cols'][25] = {wch: 20}; wsKibE['!cols'][26] = {wch: 22};
        wsKibE['!cols'][27] = {wch: 22}; wsKibE['!cols'][28] = {wch: 14};
        wsKibE['!cols'][29] = {wch: 22}; wsKibE['!cols'][30] = {wch: 14};
        wsKibE['!cols'][31] = {wch: 22}; wsKibE['!cols'][32] = {wch: 14};
        wsKibE['!cols'][33] = {wch: 22}; wsKibE['!cols'][34] = {wch: 14};
        wsKibE['!cols'][35] = {wch: 14}; wsKibE['!cols'][36] = {wch: 18};
        wsKibE['!cols'][37] = {wch: 22}; wsKibE['!cols'][38] = {wch: 22};
        wsKibE['!cols'][39] = {wch: 22}; wsKibE['!cols'][40] = {wch: 20};
        wsKibE['!cols'][41] = {wch: 14}; wsKibE['!cols'][42] = {wch: 28};
        wsKibE['!cols'][43] = {wch: 14}; wsKibE['!cols'][44] = {wch: 28};
        wsKibE['!cols'][45] = {wch: 28}; wsKibE['!cols'][46] = {wch: 24};
        wsKibE['!cols'][47] = {wch: 24}; wsKibE['!cols'][48] = {wch: 22};
        wsKibE['!cols'][49] = {wch: 30}; wsKibE['!cols'][50] = {wch: 24};
        wsKibE['!cols'][51] = {wch: 22}; wsKibE['!cols'][52] = {wch: 26};

        // ── Merge Cells KIB E (53 Kolom Sesuai Format Baku Gambar) ──────────────
        wsKibE['!merges'] = getKibMerges([
            // Col 1: NO (r3-r6, c0)
            {s:{r:3,c:0}, e:{r:6,c:0}},

            // Col 2-3: Program Pengadaan SIPD (r3-r4 banner c1-c2, r5-r6 sub-headers)
            {s:{r:3,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},  // Kode
            {s:{r:5,c:2}, e:{r:6,c:2}},  // Nama Program

            // Col 4-5: Kegiatan Pengadaan SIPD (r3-r4 banner c3-c4)
            {s:{r:3,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},  // Kode
            {s:{r:5,c:4}, e:{r:6,c:4}},  // Nama Kegiatan Pengadaan

            // Col 6-7: Sub Kegiatan Pengadaan SIPD (r3-r4 banner c5-c6)
            {s:{r:3,c:5}, e:{r:4,c:6}},
            {s:{r:5,c:5}, e:{r:6,c:5}},  // Kode
            {s:{r:5,c:6}, e:{r:6,c:6}},  // Nama Sub Kegiatan Pengadaan

            // Col 8-15: BELANJA MODAL (Top Banner r3, c7-c14)
            {s:{r:3,c:7}, e:{r:3,c:14}},
            // Col 8-9: Rekening Belanja Untuk Pengadaan SIPD
            {s:{r:4,c:7}, e:{r:4,c:8}},
            {s:{r:5,c:7}, e:{r:6,c:7}},   // Kode Rek
            {s:{r:5,c:8}, e:{r:6,c:8}},   // Nama Belanja Pengadaan
            // Col 10-11: Jenis Aset (PMDN 108)
            {s:{r:4,c:9}, e:{r:4,c:10}},
            {s:{r:5,c:9}, e:{r:6,c:9}},   // Kode
            {s:{r:5,c:10}, e:{r:6,c:10}}, // Nama Jenis Aset
            // Col 12-13: Sub Rincian Objek (PMDN 108)
            {s:{r:4,c:11}, e:{r:4,c:12}},
            {s:{r:5,c:11}, e:{r:6,c:11}}, // Kode
            {s:{r:5,c:12}, e:{r:6,c:12}}, // Nama Uraian Sub Rincian Objek
            // Col 14: JUMLAH ANGGARAN (Rp)
            {s:{r:4,c:13}, e:{r:6,c:13}},
            // Col 15: JUMLAH REALISASI (Rp)
            {s:{r:4,c:14}, e:{r:6,c:14}},

            // Col 16-44: RINCIAN BELANJA MODAL ... (Top Banner r3, c15-c43)
            {s:{r:3,c:15}, e:{r:3,c:43}},
            // Kolom standalone (r4-r6 merged):
            {s:{r:4,c:15}, e:{r:6,c:15}},  // Col 16/17: NAMA BARANG
            {s:{r:4,c:16}, e:{r:6,c:16}},  // Col 17/18: Kode Barang
            // Col 18-20: BUKU PERPUSTAKAAN (r4-r5 banner c17-c19) -> r6: Judul, Pencipta, Spesifikasi
            {s:{r:4,c:17}, e:{r:5,c:19}},
            // Col 21-24: Barang Bercorak Kesenian / Kebudayaan (r4-r5 banner c20-c23) -> r6: Asal Daerah, Pencipta, Spesifikasi, Bahan
            {s:{r:4,c:20}, e:{r:5,c:23}},
            // Col 25-27: Hewan Ternak / Tumbuhan (r4-r5 banner c24-c26) -> r6: Ukuran (m/cm), Judul, Spesifikasi
            {s:{r:4,c:24}, e:{r:5,c:26}},
            // Col 28-35: Riwayat Pembelian (r4 banner c27-c34)
            {s:{r:4,c:27}, e:{r:4,c:34}},
            {s:{r:5,c:27}, e:{r:5,c:28}},  // SPK (r5) -> r6: Nomor (c27), Tanggal (c28)
            {s:{r:5,c:29}, e:{r:5,c:30}},  // Surat Pesanan -> r6: Nomor (c29), Tanggal (c30)
            {s:{r:5,c:31}, e:{r:5,c:32}},  // Kwitansi -> r6: Nomor (c31), Tanggal (c32)
            {s:{r:5,c:33}, e:{r:5,c:34}},  // Invoice -> r6: Nomor (c33), Tanggal (c34)
            // Col 36-38: VOLUME (r4-r5 banner c35-c37) -> r6: Jumlah Barang, Nama Satuan Barang, Nilai Satuan Barang (Rp)
            {s:{r:4,c:35}, e:{r:5,c:37}},
            // Col 39: ADMINISTRASI PROYEK (Rp) (r4-r6, c38)
            {s:{r:4,c:38}, e:{r:6,c:38}},
            // Col 40: Total Nilai Barang (Rp) (r4-r6, c39)
            {s:{r:4,c:39}, e:{r:6,c:39}},
            // Col 41-42: SP2D (r4-r5 banner, c40-c41) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:40}, e:{r:5,c:41}},
            // Col 43-44: BAST pada SPK/... (r4-r5 banner, c42-c43) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:42}, e:{r:5,c:43}},

            // Col 45: RUANG / PEMEGANG (Berdiri Sendiri r3-r6, c44)
            {s:{r:3,c:44}, e:{r:6,c:44}},

            // Col 46-50: PIHAK PENYEDIA (Top Banner r3, c45-c49)
            {s:{r:3,c:45}, e:{r:3,c:49}},
            {s:{r:4,c:45}, e:{r:6,c:45}},  // Nama Penyedia (r4-r6, c45)
            {s:{r:4,c:46}, e:{r:6,c:46}},  // Pemilik Penyedia (r4-r6, c46)
            {s:{r:4,c:47}, e:{r:4,c:48}},  // Rekening (r4, c47-c48)
            {s:{r:5,c:47}, e:{r:6,c:47}},  // Nama Rek (r5-r6, c47)
            {s:{r:5,c:48}, e:{r:6,c:48}},  // Nomor Rek (r5-r6, c48)
            {s:{r:4,c:49}, e:{r:6,c:49}},  // Alamat Penyedia (r4-r6, c49)

            // Col 51-52: Pejabat Pembuat Komitmen (Top Banner r3-r4, c50-c51)
            {s:{r:3,c:50}, e:{r:4,c:51}},
            {s:{r:5,c:50}, e:{r:6,c:50}},  // Nama (r5-r6, c50)
            {s:{r:5,c:51}, e:{r:6,c:51}},  // NIP (r5-r6, c51)

            // Col 53: KET. (Berdiri Sendiri r3-r6, c52)
            {s:{r:3,c:52}, e:{r:6,c:52}}
        ], 53, kibETitleRows.length, kibERows.length, true);
        wsKibE['!merges'].push(...getKibSignatureMerges(kibESignStartRow, 53, 39, 1, 6, 52));

        applyUnified4StepMasterSheetStyling(wsKibE, kibERows.length, 53, 29, kibETitleRows.length, true);
        applySignatureBlockStyling(wsKibE, kibESignStartRow, 53);
        if (filterCat === 'all' || filterCat === 'KIB E') {
            XLSX.utils.book_append_sheet(wb, wsKibE, filterCat === 'all' ? "6. E" : "KIB E - Aset Tetap Lainnya");
        }

        // ------------------------------------------------------------------------
        // 7. KIB F (KONSTRUKSI DALAM PENGERJAAN) - COMPLETE 4-STEP MASTER SHEET (55 KOLOM)
        // Sesuai Format Baku: 1-15 (Langkah 1-2), 16-46 (Langkah 3), 47-55 (Langkah 4)
        // ------------------------------------------------------------------------
        const kibFTitleRows = getKibTitleRows("KONSTRUKSI DALAM PENGERJAAN", yearLabel, filterTw);
        const kibFRows = [
            ...kibFTitleRows,
            // r3: Main Banner (55 kolom: c0-c14 Langkah 1-2, c15-c45 Langkah 3, c46-c54 Langkah 4)
            [
                "NO",
                "Program Pengadaan SIPD", "",
                "Kegiatan Pengadaan SIPD", "",
                "Sub Kegiatan Pengadaan SIPD", "",
                "BELANJA MODAL", "", "", "", "", "", "", "",
                "RINCIAN BELANJA MODAL SESUAI SPK / SURAT PESANAN / KWITANSI / INVOICE / " + yearLabel,
                "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "", "", "", "",
                "Letak/ Alamat",
                "PIHAK PENYEDIA", "", "", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub-Banner Level 1 (55 kolom)
            [
                "",
                "", "",
                "", "",
                "", "",
                "Rekening Belanja Untuk Pengadaan SIPD", "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH ANGGARAN (Rp)",
                "JUMLAH REALISASI (Rp)",
                "NAMA BARANG\n(Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang\n(Kode Sub Sub Rincian Objek PMDN 108)",
                "Luas Lantai\n(m²)",
                "Kondisi / Spesifikasi", "", "",
                "Jenis Bangunan", "", "", "", "", "",
                "Riwayat Pembelian", "", "", "", "", "", "", "",
                "VOLUME", "",
                "Nilai Barang (Rp)", "", "", "",
                "Total Nilai Barang (Rp)",
                "BAST pada SPK/Surat Pesanan/Kwitansi/Invoice", "",
                "SP2D", "",
                "",
                "Nama Penyedia", "Pemilik Penyedia", "Rekening", "", "Alamat Penyedia",
                "", "",
                ""
            ],
            // r5: Sub-Banner Level 2 (55 kolom)
            [
                "",
                "Kode", "Nama Program",
                "Kode", "Nama Kegiatan Pengadaan",
                "Kode", "Nama Sub Kegiatan Pengadaan",
                "Kode Rek", "Nama Belanja Pengadaan",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "", "",
                "",
                "",
                "",
                "(B,KB,RB)", "Bertingkat/\ntidak", "Beton/\ntidak",
                "Status Tanah", "Kode aset\nTanah", "Baru",
                "Kapitalisasi", "", "",
                "SPK", "", "Surat Pesanan", "", "Kwitansi", "", "Invoice", "",
                "Jumlah\nBangunan", "Nama Satuan\nBarang",
                "Nilai Perencanaan\n(Rp)", "Nilai Fisik (Rp)", "Nilai Pengawasan", "Nilai AP",
                "",
                "", "",
                "", "",
                "",
                "", "", "Nama Rek", "Nomor Rek", "",
                "Nama", "NIP",
                ""
            ],
            // r6: Technical Sub Detail (Level 4 - 55 kolom)
            [
                "",
                "", "", "", "", "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "", "", "",
                "Nibar", "Tahun\nInduk", "Nilai Induk s/d\n" + (parseInt(yearLabel) - 1 || '2025'),
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "", "",
                "", "", "", "",
                "",
                "NOMOR", "TANGGAL",
                "NOMOR", "TANGGAL",
                "",
                "", "", "", "", "",
                "", "",
                ""
            ],
            // r7: Column Numbers (55 kolom)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26", "27", "28", "29", "30", "31", "32", "33", "34", "35", "36", "37", "38", "39", "40", "41", "42", "43", "44", "45", "46",
                "47", "48", "49", "50", "51", "52", "53", "54", "55"
            ]
        ];

        // ── Grouping KIB F Berdasarkan Sub Rincian Objek PMDN 108 ──────────────
        const kibFGroups = {};
        categories['KIB F'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.3.6.01.01.01');
            if (!kibFGroups[groupKey]) kibFGroups[groupKey] = [];
            kibFGroups[groupKey].push(item);
        });

        let globalKibFNo = 1;
        let kibFTotalAnggaran = 0, kibFTotalRealisasi = 0, kibFTotalLuas = 0, kibFTotalUnit = 0, kibFTotalPerencanaan = 0, kibFTotalFisik = 0, kibFTotalPengawasan = 0, kibFTotalAdminProyek = 0, kibFTotalNilaiBarang = 0;
        Object.keys(kibFGroups).forEach(groupKey => {
            const groupItems = kibFGroups[groupKey];
            let groupAnggaranTotal = 0;
            groupItems.forEach(it => {
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0));
            });
            const groupRealisasiTotal = groupItems.reduce((acc, curr) => {
                const val = typeof curr.total_realisasi_num === 'number' ? curr.total_realisasi_num : (parseFloat(curr.total_realisasi) || 0);
                return acc + val;
            }, 0);

            kibFTotalAnggaran += groupAnggaranTotal;
            kibFTotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                let spec = item.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch (e) { spec = {}; }
                }
                const totalVal = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || 0);
                const nilaiPerencanaan = parseFloat(item.gedung_nilai_perencanaan) || parseFloat(item.nilai_perencanaan) || 0;
                const nilaiFisik = parseFloat(item.gedung_nilai_fisik) || parseFloat(item.nilai_fisik) || totalVal;
                const nilaiPengawasan = parseFloat(item.gedung_nilai_pengawasan) || parseFloat(item.nilai_pengawasan) || 0;
                const adminProyek = parseFloat(item.administrasi_proyek) || parseFloat(item.admin_proyek) || 0;
                const totalNilaiBarang = (nilaiPerencanaan + nilaiFisik + nilaiPengawasan + adminProyek) || totalVal;
                const jumlahBangunan = parseInt(item.jumlah_volume) || parseInt(item.jumlah_unit) || 1;
                const luasM2 = parseFloat(item.luas_m2) || parseFloat(item.gedung_luas_m2) || 0;
                const kondisiLabel = item.kondisi ? (item.kondisi === 'B' ? 'Baik' : (item.kondisi === 'KB' ? 'Kurang Baik' : (item.kondisi === 'RB' ? 'Rusak Berat' : item.kondisi))) : 'Baik';

                kibFTotalLuas += luasM2;
                kibFTotalUnit += jumlahBangunan;
                kibFTotalPerencanaan += nilaiPerencanaan;
                kibFTotalFisik += nilaiFisik;
                kibFTotalPengawasan += nilaiPengawasan;
                kibFTotalAdminProyek += adminProyek;
                kibFTotalNilaiBarang += totalNilaiBarang;

                let col1to15 = [];
                if (isFirstRowInGroup) {
                    col1to15 = [
                        globalKibFNo++,
                        item.program_kode || '-',
                        item.program_nama || '-',
                        item.kegiatan_kode || '-',
                        item.kegiatan_nama || '-',
                        item.sub_kegiatan_kode || '-',
                        item.sub_kegiatan_nama || '-',
                        item.rekening_kode || '-',
                        item.rekening_nama || '-',
                        item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.3.6'),
                        item.jenis_aset_nama || 'KONSTRUKSI DALAM PENGERJAAN',
                        item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : '-')),
                        item.sub_rincian_nama || '-',
                        groupAnggaranTotal,
                        groupRealisasiTotal
                    ];
                    isFirstRowInGroup = false;
                } else {
                    col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                }

                kibFRows.push([
                    ...col1to15,                                                 // c0-c14: cols 1-15
                    item.nama_barang || '-',                                     // c15: col 16 (Nama Barang)
                    item.kode_barang || '-',                                     // c16: col 17 (Kode Barang)
                    luasM2,                                                      // c17: col 18 (Luas Lantai M²)
                    kondisiLabel,                                                // c18: col 19 (Kondisi B/KB/RB)
                    item.gedung_bertingkat || 'Bertingkat',                      // c19: col 20 (Bertingkat / Tidak)
                    item.gedung_beton || 'Beton',                                // c20: col 21 (Beton / Tidak)
                    item.gedung_status_tanah || 'Tanah Hak Pakai RSUD',          // c21: col 22 (Status Tanah)
                    item.gedung_kode_aset_tanah || '-',                          // c22: col 23 (Kode aset Tanah)
                    item.gedung_is_baru || 'Baru',                               // c23: col 24 (Baru)
                    getAstapNibar(item),                                         // c24: col 25 (Nibar diambil dari astaps register)
                    item.gedung_kapitalisasi_tahun_induk || '-',                 // c25: col 26 (Tahun Induk)
                    parseFloat(item.gedung_kapitalisasi_nilai_induk) || 0,       // c26: col 27 (Nilai Induk s/d ...)
                    item.spk_nomor || '-',                                       // c27: col 28 (SPK No)
                    formatAstapDate(item.spk_tanggal),                           // c28: col 29 (SPK Tgl)
                    item.surat_pesanan_nomor || '-',                             // c29: col 30 (Surat Pesanan No)
                    formatAstapDate(item.surat_pesanan_tanggal),                 // c30: col 31 (Surat Pesanan Tgl)
                    item.kwitansi_nomor || '-',                                  // c31: col 32 (Kwitansi No)
                    formatAstapDate(item.kwitansi_tanggal),                      // c32: col 33 (Kwitansi Tgl)
                    item.faktur_nomor || '-',                                    // c33: col 34 (Invoice No)
                    formatAstapDate(item.faktur_tanggal),                        // c34: col 35 (Invoice Tgl)
                    jumlahBangunan,                                              // c35: col 36 (Jumlah Bangunan)
                    item.satuan || 'Unit / Bangunan',                            // c36: col 37 (Nama Satuan Barang)
                    nilaiPerencanaan,                                            // c37: col 38 (Nilai Perencanaan)
                    nilaiFisik,                                                  // c38: col 39 (Nilai Fisik)
                    nilaiPengawasan,                                             // c39: col 40 (Nilai Pengawasan)
                    adminProyek,                                                 // c40: col 41 (Nilai AP)
                    totalNilaiBarang,                                            // c41: col 42 (Total Nilai Barang)
                    item.bast_dokumen_nomor || '-',                              // c42: col 43 (BAST NOMOR)
                    formatAstapDate(item.bast_dokumen_tanggal),                  // c43: col 44 (BAST TANGGAL)
                    item.sp2d_nomor || '-',                                      // c44: col 45 (SP2D NOMOR)
                    formatAstapDate(item.sp2d_tanggal),                          // c45: col 46 (SP2D TANGGAL)
                    item.alamat_barang || '-',                                   // c46: col 47 (Letak/ Alamat)
                    ...getStep4Columns(item)                                     // c47-c54: cols 48-55
                ]);
            });
        });

        // ── Baris Footer Total KIB F (55 Kolom) ──────────────────────────────────
        const kibFFooterRow = Array(55).fill("");
        kibFFooterRow[0] = "JUMLAH";
        kibFFooterRow[13] = kibFTotalAnggaran;
        kibFFooterRow[14] = kibFTotalRealisasi;
        kibFFooterRow[17] = kibFTotalLuas;
        kibFFooterRow[35] = kibFTotalUnit;
        kibFFooterRow[37] = kibFTotalPerencanaan;
        kibFFooterRow[38] = kibFTotalFisik;
        kibFFooterRow[39] = kibFTotalPengawasan;
        kibFFooterRow[40] = kibFTotalAdminProyek;
        kibFFooterRow[41] = kibFTotalNilaiBarang;
        kibFRows.push(kibFFooterRow);

        // Tanda Tangan KIB F (Format Baku RSUD Koesnadi)
        const kibFSignStartRow = kibFRows.length;
        const kibFSignRows = buildKibSignatureRows(55, 41, ppkNama, ppkNip, signDate, 1);
        kibFSignRows.forEach(r => kibFRows.push(r));

        const wsKibF = XLSX.utils.aoa_to_sheet(kibFRows);
        wsKibF['!cols'] = Array(55).fill({wch: 18});
        wsKibF['!cols'][0] = {wch: 6};
        wsKibF['!cols'][1] = {wch: 14}; wsKibF['!cols'][2] = {wch: 32};
        wsKibF['!cols'][3] = {wch: 14}; wsKibF['!cols'][4] = {wch: 28};
        wsKibF['!cols'][5] = {wch: 16}; wsKibF['!cols'][6] = {wch: 30};
        wsKibF['!cols'][7] = {wch: 18}; wsKibF['!cols'][8] = {wch: 30};
        wsKibF['!cols'][9] = {wch: 14}; wsKibF['!cols'][10] = {wch: 24};
        wsKibF['!cols'][11] = {wch: 18}; wsKibF['!cols'][12] = {wch: 32};
        wsKibF['!cols'][13] = {wch: 22}; wsKibF['!cols'][14] = {wch: 22};
        wsKibF['!cols'][15] = {wch: 32}; wsKibF['!cols'][16] = {wch: 22};
        wsKibF['!cols'][17] = {wch: 16}; wsKibF['!cols'][18] = {wch: 14};
        wsKibF['!cols'][19] = {wch: 18}; wsKibF['!cols'][20] = {wch: 18};
        wsKibF['!cols'][21] = {wch: 24}; wsKibF['!cols'][22] = {wch: 20};
        wsKibF['!cols'][23] = {wch: 16}; wsKibF['!cols'][24] = {wch: 22};
        wsKibF['!cols'][25] = {wch: 16}; wsKibF['!cols'][26] = {wch: 22};
        wsKibF['!cols'][27] = {wch: 22}; wsKibF['!cols'][28] = {wch: 14};
        wsKibF['!cols'][29] = {wch: 22}; wsKibF['!cols'][30] = {wch: 14};
        wsKibF['!cols'][31] = {wch: 22}; wsKibF['!cols'][32] = {wch: 14};
        wsKibF['!cols'][33] = {wch: 22}; wsKibF['!cols'][34] = {wch: 14};
        wsKibF['!cols'][35] = {wch: 18}; wsKibF['!cols'][36] = {wch: 20};
        wsKibF['!cols'][37] = {wch: 22}; wsKibF['!cols'][38] = {wch: 22};
        wsKibF['!cols'][39] = {wch: 22}; wsKibF['!cols'][40] = {wch: 20};
        wsKibF['!cols'][41] = {wch: 22}; wsKibF['!cols'][42] = {wch: 28};
        wsKibF['!cols'][43] = {wch: 14}; wsKibF['!cols'][44] = {wch: 20};
        wsKibF['!cols'][45] = {wch: 14}; wsKibF['!cols'][46] = {wch: 32};
        wsKibF['!cols'][47] = {wch: 28}; wsKibF['!cols'][48] = {wch: 24};
        wsKibF['!cols'][49] = {wch: 24}; wsKibF['!cols'][50] = {wch: 22};
        wsKibF['!cols'][51] = {wch: 30}; wsKibF['!cols'][52] = {wch: 24};
        wsKibF['!cols'][53] = {wch: 22}; wsKibF['!cols'][54] = {wch: 26};

        // ── Merge Cells KIB F (55 Kolom Sesuai Format Baku Gambar) ──────────────
        wsKibF['!merges'] = getKibMerges([
            // Col 1: NO (r3-r6, c0)
            {s:{r:3,c:0}, e:{r:6,c:0}},

            // Col 2-3: Program Pengadaan SIPD (r3-r4 banner c1-c2, r5-r6 sub-headers)
            {s:{r:3,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},  // Kode
            {s:{r:5,c:2}, e:{r:6,c:2}},  // Nama Program

            // Col 4-5: Kegiatan Pengadaan SIPD (r3-r4 banner c3-c4)
            {s:{r:3,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},  // Kode
            {s:{r:5,c:4}, e:{r:6,c:4}},  // Nama Kegiatan Pengadaan

            // Col 6-7: Sub Kegiatan Pengadaan SIPD (r3-r4 banner c5-c6)
            {s:{r:3,c:5}, e:{r:4,c:6}},
            {s:{r:5,c:5}, e:{r:6,c:5}},  // Kode
            {s:{r:5,c:6}, e:{r:6,c:6}},  // Nama Sub Kegiatan Pengadaan

            // Col 8-15: BELANJA MODAL (Top Banner r3, c7-c14)
            {s:{r:3,c:7}, e:{r:3,c:14}},
            // Col 8-9: Rekening Belanja Untuk Pengadaan SIPD
            {s:{r:4,c:7}, e:{r:4,c:8}},
            {s:{r:5,c:7}, e:{r:6,c:7}},   // Kode Rek
            {s:{r:5,c:8}, e:{r:6,c:8}},   // Nama Belanja Pengadaan
            // Col 10-11: Jenis Aset (PMDN 108)
            {s:{r:4,c:9}, e:{r:4,c:10}},
            {s:{r:5,c:9}, e:{r:6,c:9}},   // Kode
            {s:{r:5,c:10}, e:{r:6,c:10}}, // Nama Jenis Aset
            // Col 12-13: Sub Rincian Objek (PMDN 108)
            {s:{r:4,c:11}, e:{r:4,c:12}},
            {s:{r:5,c:11}, e:{r:6,c:11}}, // Kode
            {s:{r:5,c:12}, e:{r:6,c:12}}, // Nama Uraian Sub Rincian Objek
            // Col 14: JUMLAH ANGGARAN (Rp)
            {s:{r:4,c:13}, e:{r:6,c:13}},
            // Col 15: JUMLAH REALISASI (Rp)
            {s:{r:4,c:14}, e:{r:6,c:14}},

            // Col 16-46: RINCIAN BELANJA MODAL ... (Top Banner r3, c15-c45)
            {s:{r:3,c:15}, e:{r:3,c:45}},
            // Kolom standalone (r4-r6 merged):
            {s:{r:4,c:15}, e:{r:6,c:15}},  // Col 16: NAMA BARANG
            {s:{r:4,c:16}, e:{r:6,c:16}},  // Col 17: Kode Barang
            {s:{r:4,c:17}, e:{r:6,c:17}},  // Col 18: Luas Lantai (m²)
            // Col 19-21: Kondisi / Spesifikasi (r4 banner c18-c20) -> r5-r6: (B,KB,RB), Bertingkat, Beton
            {s:{r:4,c:18}, e:{r:4,c:20}},
            {s:{r:5,c:18}, e:{r:6,c:18}},  // Col 19: (B,KB,RB)
            {s:{r:5,c:19}, e:{r:6,c:19}},  // Col 20: Bertingkat/ tidak
            {s:{r:5,c:20}, e:{r:6,c:20}},  // Col 21: Beton/ tidak
            // Col 22-27: Jenis Bangunan (r4 banner c21-c26)
            {s:{r:4,c:21}, e:{r:4,c:26}},
            {s:{r:5,c:21}, e:{r:6,c:21}},  // Col 22: Status Tanah
            {s:{r:5,c:22}, e:{r:6,c:22}},  // Col 23: Kode aset Tanah
            {s:{r:5,c:23}, e:{r:6,c:23}},  // Col 24: Baru
            {s:{r:5,c:24}, e:{r:5,c:26}},  // Col 25-27: Kapitalisasi (r5) -> r6: Nilai, Tahun Induk, Nilai Induk
            // Col 28-35: Riwayat Pembelian (r4 banner c27-c34)
            {s:{r:4,c:27}, e:{r:4,c:34}},
            {s:{r:5,c:27}, e:{r:5,c:28}},  // SPK (r5) -> r6: Nomor (c27), Tanggal (c28)
            {s:{r:5,c:29}, e:{r:5,c:30}},  // Surat Pesanan -> r6: Nomor (c29), Tanggal (c30)
            {s:{r:5,c:31}, e:{r:5,c:32}},  // Kwitansi -> r6: Nomor (c31), Tanggal (c32)
            {s:{r:5,c:33}, e:{r:5,c:34}},  // Invoice -> r6: Nomor (c33), Tanggal (c34)
            // Col 36-37: VOLUME (r4 banner c35-c36)
            {s:{r:4,c:35}, e:{r:4,c:36}},
            {s:{r:5,c:35}, e:{r:6,c:35}},  // Col 36: Jumlah Bangunan
            {s:{r:5,c:36}, e:{r:6,c:36}},  // Col 37: Nama Satuan Barang
            // Col 38-41: Nilai Barang (Rp) (r4 banner c37-c40)
            {s:{r:4,c:37}, e:{r:4,c:40}},
            {s:{r:5,c:37}, e:{r:6,c:37}},  // Col 38: Nilai Perencanaan
            {s:{r:5,c:38}, e:{r:6,c:38}},  // Col 39: Nilai Fisik
            {s:{r:5,c:39}, e:{r:6,c:39}},  // Col 40: Nilai Pengawasan
            {s:{r:5,c:40}, e:{r:6,c:40}},  // Col 41: Nilai AP
            // Col 42: Total Nilai Barang (Rp) (r4-r6, c41)
            {s:{r:4,c:41}, e:{r:6,c:41}},
            // Col 43-44: BAST pada SPK/... (r4-r5 banner, c42-c43) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:42}, e:{r:5,c:43}},
            // Col 45-46: SP2D (r4-r5 banner, c44-c45) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:44}, e:{r:5,c:45}},

            // Col 47: Letak/ Alamat (Berdiri Sendiri r3-r6, c46)
            {s:{r:3,c:46}, e:{r:6,c:46}},

            // Col 48-52: PIHAK PENYEDIA (Top Banner r3, c47-c51)
            {s:{r:3,c:47}, e:{r:3,c:51}},
            {s:{r:4,c:47}, e:{r:6,c:47}},  // Nama Penyedia (r4-r6, c47)
            {s:{r:4,c:48}, e:{r:6,c:48}},  // Pemilik Penyedia (r4-r6, c48)
            {s:{r:4,c:49}, e:{r:4,c:50}},  // Rekening (r4, c49-c50)
            {s:{r:5,c:49}, e:{r:6,c:49}},  // Nama Rek (r5-r6, c49)
            {s:{r:5,c:50}, e:{r:6,c:50}},  // Nomor Rek (r5-r6, c50)
            {s:{r:4,c:51}, e:{r:6,c:51}},  // Alamat Penyedia (r4-r6, c51)

            // Col 53-54: Pejabat Pembuat Komitmen (Top Banner r3-r4, c52-c53)
            {s:{r:3,c:52}, e:{r:4,c:53}},
            {s:{r:5,c:52}, e:{r:6,c:52}},  // Nama (r5-r6, c52)
            {s:{r:5,c:53}, e:{r:6,c:53}},  // NIP (r5-r6, c53)

            // Col 55: KET. (Berdiri Sendiri r3-r6, c54)
            {s:{r:3,c:54}, e:{r:6,c:54}}
        ], 55, kibFTitleRows.length, kibFRows.length, true);
        wsKibF['!merges'].push(...getKibSignatureMerges(kibFSignStartRow, 55, 41, 1, 6, 54));

        applyUnified4StepMasterSheetStyling(wsKibF, kibFRows.length, 55, 31, kibFTitleRows.length, true);
        applySignatureBlockStyling(wsKibF, kibFSignStartRow, 55);
        if (filterCat === 'all' || filterCat === 'KIB F') {
            XLSX.utils.book_append_sheet(wb, wsKibF, filterCat === 'all' ? "7. F" : "KIB F - Konstruksi KDP");
        }

        // ------------------------------------------------------------------------
        // 8. ATB (ASET TIDAK BERWUJUD) - COMPLETE 4-STEP MASTER SHEET (47 KOLOM)
        // Sesuai Format Baku: 1-15 (Langkah 1-2), 16-37 (Langkah 3), 38-47 (Langkah 4)
        // ------------------------------------------------------------------------
        const atbTitleRows = getKibTitleRows("ASET TIDAK BERWUJUD", yearLabel, filterTw);
        const atbRows = [
            ...atbTitleRows,
            // r3: Main Banner (47 kolom: c0-c14 Langkah 1-2, c15-c36 Langkah 3, c37-c46 Langkah 4)
            [
                "NO",
                "Program Pengadaan SIPD", "",
                "Kegiatan Pengadaan SIPD", "",
                "Sub Kegiatan Pengadaan SIPD", "",
                "BELANJA MODAL", "", "", "", "", "", "", "",
                "RINCIAN BELANJA MODAL SESUAI SPK / SURAT PESANAN / KWITANSI / INVOICE / " + yearLabel,
                "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "", "", "", "", "",
                "Ruang /\nPemegang",
                "PIHAK PENYEDIA", "", "", "", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub-Banner Level 1 (47 kolom)
            [
                "",
                "", "",
                "", "",
                "", "",
                "Rekening Belanja Untuk Pengadaan SIPD", "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH ANGGARAN (Rp)",
                "JUMLAH REALISASI (Rp)",
                "NAMA BARANG\n(Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang\n(Kode Sub Sub Rincian Objek PMDN 108)",
                "Judul / Nama",
                "Pencipta",
                "Spesifikasi",
                "Riwayat Pembelian", "", "", "", "", "", "", "",
                "VOLUME", "",
                "Nilai Satuan Barang\n(Rp)",
                "ADMINISTRASI PROYEK (Rp)",
                "Total Nilai Barang (Rp)",
                "SP2D", "",
                "BAST pada SPK/Surat Pesanan/Kwitansi/Invoice", "",
                "",
                "Nama Penyedia", "Pemilik Penyedia", "No Hp / wa\nYang Aktif", "Rekening", "", "Alamat\nPenyedia",
                "", "",
                ""
            ],
            // r5: Sub-Banner Level 2 (47 kolom)
            [
                "",
                "Kode", "Nama Program",
                "Kode", "Nama Kegiatan Pengadaan",
                "Kode", "Nama Sub Kegiatan Pengadaan",
                "Kode Rek", "Nama Belanja Pengadaan",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "", "",
                "",
                "",
                "",
                "",
                "",
                "SPK", "", "Surat Pesanan", "", "Kwitansi", "", "Invoice", "",
                "Jumlah", "Nama Satuan\nBarang",
                "",
                "",
                "",
                "", "",
                "", "",
                "",
                "", "", "", "Nama Rek", "Nomor Rek", "",
                "Nama", "NIP",
                ""
            ],
            // r6: Technical Sub Detail (Level 4 - 47 kolom)
            [
                "",
                "", "", "", "", "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "",
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "Nomor", "Tanggal",
                "", "",
                "",
                "",
                "",
                "NOMOR", "TANGGAL",
                "NOMOR", "TANGGAL",
                "",
                "", "", "", "", "", "",
                "", "",
                ""
            ],
            // r7: Column Numbers (47 kolom: 1-15, 16-37, 38-47)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26", "27", "28", "29", "30", "31", "32", "33 = 31+32", "34", "35", "36", "37",
                "38", "39", "40", "41", "42", "43", "44", "45", "46", "47"
            ]
        ];

        // ── Grouping ATB Berdasarkan Sub Rincian Objek PMDN 108 ──────────────
        const atbGroups = {};
        categories['ATB'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.5.3.01.01.01');
            if (!atbGroups[groupKey]) atbGroups[groupKey] = [];
            atbGroups[groupKey].push(item);
        });

        let globalAtbNo = 1;
        let atbTotalAnggaran = 0, atbTotalRealisasi = 0, atbTotalUnit = 0, atbTotalAdminProyek = 0, atbTotalNilaiBarang = 0;
        Object.keys(atbGroups).forEach(groupKey => {
            const groupItems = atbGroups[groupKey];
            let groupAnggaranTotal = 0;
            groupItems.forEach(it => {
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0));
            });
            const groupRealisasiTotal = groupItems.reduce((acc, curr) => {
                const val = typeof curr.total_realisasi_num === 'number' ? curr.total_realisasi_num : (parseFloat(curr.total_realisasi) || 0);
                return acc + val;
            }, 0);

            atbTotalAnggaran += groupAnggaranTotal;
            atbTotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                let spec = item.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch (e) { spec = {}; }
                }
                const totalVal = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || 0);
                const jumlahUnit = parseInt(item.jumlah_volume) || parseInt(item.jumlah_unit) || 1;
                const hargaSatuan = parseFloat(item.harga_satuan) || (jumlahUnit > 0 ? (totalVal / jumlahUnit) : totalVal);
                const adminProyek = parseFloat(item.administrasi_proyek) || parseFloat(item.admin_proyek) || 0;
                const totalNilaiBarang = (hargaSatuan * jumlahUnit + adminProyek) || totalVal;
                const ruangUnit = item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : '-');
                const noHppWa = item.penyedia_kontak || item.penyedia_telepon || item.telepon || item.no_hp || '-';

                atbTotalUnit += jumlahUnit;
                atbTotalAdminProyek += adminProyek;
                atbTotalNilaiBarang += totalNilaiBarang;

                let col1to15 = [];
                if (isFirstRowInGroup) {
                    col1to15 = [
                        globalAtbNo++,
                        item.program_kode || '-',
                        item.program_nama || '-',
                        item.kegiatan_kode || '-',
                        item.kegiatan_nama || '-',
                        item.sub_kegiatan_kode || '-',
                        item.sub_kegiatan_nama || '-',
                        item.rekening_kode || '-',
                        item.rekening_nama || '-',
                        item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.5.3'),
                        item.jenis_aset_nama || 'ASET TIDAK BERWUJUD',
                        item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : '-')),
                        item.sub_rincian_nama || '-',
                        groupAnggaranTotal,
                        groupRealisasiTotal
                    ];
                    isFirstRowInGroup = false;
                } else {
                    col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                }

                atbRows.push([
                    ...col1to15,                                                 // c0-c14: cols 1-15
                    item.nama_barang || '-',                                     // c15: col 16 (Nama Barang)
                    item.kode_barang || '-',                                     // c16: col 17 (Kode Barang)
                    item.judul_pencipta || item.judul_buku || item.nama_barang || '-', // c17: col 18 (Judul / Nama)
                    item.pencipta || item.pengarang || item.vendor || '-',       // c18: col 19 (Pencipta)
                    item.spesifikasi || '-',                                     // c19: col 20 (Spesifikasi)
                    item.spk_nomor || '-',                                       // c20: col 21 (SPK No)
                    formatAstapDate(item.spk_tanggal),                           // c21: col 22 (SPK Tgl)
                    item.surat_pesanan_nomor || '-',                             // c22: col 23 (Surat Pesanan No)
                    formatAstapDate(item.surat_pesanan_tanggal),                 // c23: col 24 (Surat Pesanan Tgl)
                    item.kwitansi_nomor || '-',                                  // c24: col 25 (Kwitansi No)
                    formatAstapDate(item.kwitansi_tanggal),                      // c25: col 26 (Kwitansi Tgl)
                    item.faktur_nomor || '-',                                    // c26: col 27 (Invoice No)
                    formatAstapDate(item.faktur_tanggal),                        // c27: col 28 (Invoice Tgl)
                    jumlahUnit,                                                  // c28: col 29 (Jumlah)
                    item.satuan || 'Paket Lisensi',                              // c29: col 30 (Nama Satuan Barang)
                    hargaSatuan,                                                 // c30: col 31 (Nilai Satuan Barang)
                    adminProyek,                                                 // c31: col 32 (ADMINISTRASI PROYEK)
                    totalNilaiBarang,                                            // c32: col 33 (Total Nilai Barang)
                    item.sp2d_nomor || '-',                                      // c33: col 34 (SP2D NOMOR)
                    formatAstapDate(item.sp2d_tanggal),                          // c34: col 35 (SP2D TANGGAL)
                    item.bast_dokumen_nomor || '-',                              // c35: col 36 (BAST NOMOR)
                    formatAstapDate(item.bast_dokumen_tanggal),                  // c36: col 37 (BAST TANGGAL)
                    ruangUnit,                                                   // c37: col 38 (Ruang / Pemegang)
                    item.penyedia_nama || '-',                                   // c38: col 39 (Nama Penyedia)
                    item.penyedia_pemilik || '-',                                // c39: col 40 (Pemilik Penyedia)
                    noHppWa,                                                     // c40: col 41 (No Hp / wa Yang Aktif)
                    item.penyedia_rekening_nama || (item.penyedia_nama || '-'),  // c41: col 42 (Nama Rek)
                    item.penyedia_rekening_nomor || '-',                         // c42: col 43 (Nomor Rek)
                    item.penyedia_alamat || '-',                                 // c43: col 44 (Alamat Penyedia)
                    cleanDash((item.ppk_nama && cleanDash(item.ppk_nama) !== '-') ? item.ppk_nama : ((spec && cleanDash(spec.ppk_nama) !== '-') ? spec.ppk_nama : ((item.sumber_dana === 'belanja_barang' || item.sumber_dana_raw === 'belanja_barang') ? 'BUDI HARTONO, S.Sos' : ppkNama))), // c44: col 45 (Nama PPK)
                    cleanNip((item.ppk_nip && cleanDash(item.ppk_nip) !== '-') ? item.ppk_nip : ((spec && cleanDash(spec.ppk_nip) !== '-') ? spec.ppk_nip : ((item.sumber_dana === 'belanja_barang' || item.sumber_dana_raw === 'belanja_barang') ? '19760229 200801 1 010' : ppkNip))),      // c45: col 46 (NIP PPK)
                    item.keterangan_tambahan || item.keterangan || '-'           // c46: col 47 (KET.)
                ]);
            });
        });

        // ── Baris Footer Total ATB (47 Kolom) ────────────────────────────────────
        const atbFooterRow = Array(47).fill("");
        atbFooterRow[0] = "JUMLAH";
        atbFooterRow[13] = atbTotalAnggaran;
        atbFooterRow[14] = atbTotalRealisasi;
        atbFooterRow[28] = atbTotalUnit;
        atbFooterRow[31] = atbTotalAdminProyek;
        atbFooterRow[32] = atbTotalNilaiBarang;
        atbRows.push(atbFooterRow);

        // Tanda Tangan ATB (Format Baku RSUD Koesnadi)
        const atbSignStartRow = atbRows.length;
        const atbSignRows = buildKibSignatureRows(47, 34, ppkNama, ppkNip, signDate, 1);
        atbSignRows.forEach(r => atbRows.push(r));

        const wsAtb = XLSX.utils.aoa_to_sheet(atbRows);
        wsAtb['!cols'] = Array(47).fill({wch: 18});
        wsAtb['!cols'][0] = {wch: 6};
        wsAtb['!cols'][1] = {wch: 14}; wsAtb['!cols'][2] = {wch: 32};
        wsAtb['!cols'][3] = {wch: 14}; wsAtb['!cols'][4] = {wch: 28};
        wsAtb['!cols'][5] = {wch: 16}; wsAtb['!cols'][6] = {wch: 30};
        wsAtb['!cols'][7] = {wch: 18}; wsAtb['!cols'][8] = {wch: 30};
        wsAtb['!cols'][9] = {wch: 14}; wsAtb['!cols'][10] = {wch: 24};
        wsAtb['!cols'][11] = {wch: 18}; wsAtb['!cols'][12] = {wch: 32};
        wsAtb['!cols'][13] = {wch: 22}; wsAtb['!cols'][14] = {wch: 22};
        wsAtb['!cols'][15] = {wch: 32}; wsAtb['!cols'][16] = {wch: 22};
        wsAtb['!cols'][17] = {wch: 26}; wsAtb['!cols'][18] = {wch: 22};
        wsAtb['!cols'][19] = {wch: 28}; wsAtb['!cols'][20] = {wch: 22};
        wsAtb['!cols'][21] = {wch: 14}; wsAtb['!cols'][22] = {wch: 22};
        wsAtb['!cols'][23] = {wch: 14}; wsAtb['!cols'][24] = {wch: 22};
        wsAtb['!cols'][25] = {wch: 14}; wsAtb['!cols'][26] = {wch: 22};
        wsAtb['!cols'][27] = {wch: 14}; wsAtb['!cols'][28] = {wch: 14};
        wsAtb['!cols'][29] = {wch: 18}; wsAtb['!cols'][30] = {wch: 22};
        wsAtb['!cols'][31] = {wch: 22}; wsAtb['!cols'][32] = {wch: 22};
        wsAtb['!cols'][33] = {wch: 20}; wsAtb['!cols'][34] = {wch: 14};
        wsAtb['!cols'][35] = {wch: 28}; wsAtb['!cols'][36] = {wch: 14};
        wsAtb['!cols'][37] = {wch: 24}; wsAtb['!cols'][38] = {wch: 28};
        wsAtb['!cols'][39] = {wch: 24}; wsAtb['!cols'][40] = {wch: 20};
        wsAtb['!cols'][41] = {wch: 24}; wsAtb['!cols'][42] = {wch: 22};
        wsAtb['!cols'][43] = {wch: 30}; wsAtb['!cols'][44] = {wch: 24};
        wsAtb['!cols'][45] = {wch: 22}; wsAtb['!cols'][46] = {wch: 26};

        // ── Merge Cells ATB (47 Kolom Sesuai Format Baku Gambar) ──────────────
        wsAtb['!merges'] = getKibMerges([
            // Col 1: NO (r3-r6, c0)
            {s:{r:3,c:0}, e:{r:6,c:0}},

            // Col 2-3: Program Pengadaan SIPD (r3-r4 banner c1-c2, r5-r6 sub-headers)
            {s:{r:3,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},  // Kode
            {s:{r:5,c:2}, e:{r:6,c:2}},  // Nama Program

            // Col 4-5: Kegiatan Pengadaan SIPD (r3-r4 banner c3-c4)
            {s:{r:3,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},  // Kode
            {s:{r:5,c:4}, e:{r:6,c:4}},  // Nama Kegiatan Pengadaan

            // Col 6-7: Sub Kegiatan Pengadaan SIPD (r3-r4 banner c5-c6)
            {s:{r:3,c:5}, e:{r:4,c:6}},
            {s:{r:5,c:5}, e:{r:6,c:5}},  // Kode
            {s:{r:5,c:6}, e:{r:6,c:6}},  // Nama Sub Kegiatan Pengadaan

            // Col 8-15: BELANJA MODAL (Top Banner r3, c7-c14)
            {s:{r:3,c:7}, e:{r:3,c:14}},
            // Col 8-9: Rekening Belanja Untuk Pengadaan SIPD
            {s:{r:4,c:7}, e:{r:4,c:8}},
            {s:{r:5,c:7}, e:{r:6,c:7}},   // Kode Rek
            {s:{r:5,c:8}, e:{r:6,c:8}},   // Nama Belanja Pengadaan
            // Col 10-11: Jenis Aset (PMDN 108)
            {s:{r:4,c:9}, e:{r:4,c:10}},
            {s:{r:5,c:9}, e:{r:6,c:9}},   // Kode
            {s:{r:5,c:10}, e:{r:6,c:10}}, // Nama Jenis Aset
            // Col 12-13: Sub Rincian Objek (PMDN 108)
            {s:{r:4,c:11}, e:{r:4,c:12}},
            {s:{r:5,c:11}, e:{r:6,c:11}}, // Kode
            {s:{r:5,c:12}, e:{r:6,c:12}}, // Nama Uraian Sub Rincian Objek
            // Col 14: JUMLAH ANGGARAN (Rp)
            {s:{r:4,c:13}, e:{r:6,c:13}},
            // Col 15: JUMLAH REALISASI (Rp)
            {s:{r:4,c:14}, e:{r:6,c:14}},

            // Col 16-37: RINCIAN BELANJA MODAL ... (Top Banner r3, c15-c36)
            {s:{r:3,c:15}, e:{r:3,c:36}},
            // Kolom standalone (r4-r6 merged):
            {s:{r:4,c:15}, e:{r:6,c:15}},  // Col 16: NAMA BARANG
            {s:{r:4,c:16}, e:{r:6,c:16}},  // Col 17: Kode Barang
            {s:{r:4,c:17}, e:{r:6,c:17}},  // Col 18: Judul / Nama
            {s:{r:4,c:18}, e:{r:6,c:18}},  // Col 19: Pencipta
            {s:{r:4,c:19}, e:{r:6,c:19}},  // Col 20: Spesifikasi
            // Col 21-28: Riwayat Pembelian (r4 banner c20-c27)
            {s:{r:4,c:20}, e:{r:4,c:27}},
            {s:{r:5,c:20}, e:{r:5,c:21}},  // SPK (r5) -> r6: Nomor (c20), Tanggal (c21)
            {s:{r:5,c:22}, e:{r:5,c:23}},  // Surat Pesanan -> r6: Nomor (c22), Tanggal (c23)
            {s:{r:5,c:24}, e:{r:5,c:25}},  // Kwitansi -> r6: Nomor (c24), Tanggal (c25)
            {s:{r:5,c:26}, e:{r:5,c:27}},  // Invoice -> r6: Nomor (c26), Tanggal (c27)
            // Col 29-30: VOLUME (r4 banner c28-c29)
            {s:{r:4,c:28}, e:{r:4,c:29}},
            {s:{r:5,c:28}, e:{r:6,c:28}},  // Col 29: Jumlah
            {s:{r:5,c:29}, e:{r:6,c:29}},  // Col 30: Nama Satuan Barang
            // Col 31: Nilai Satuan Barang (Rp) (r4-r6, c30)
            {s:{r:4,c:30}, e:{r:6,c:30}},
            // Col 32: ADMINISTRASI PROYEK (Rp) (r4-r6, c31)
            {s:{r:4,c:31}, e:{r:6,c:31}},
            // Col 33: Total Nilai Barang (Rp) (r4-r6, c32)
            {s:{r:4,c:32}, e:{r:6,c:32}},
            // Col 34-35: SP2D (r4-r5 banner, c33-c34) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:33}, e:{r:5,c:34}},
            // Col 36-37: BAST pada SPK/... (r4-r5 banner, c35-c36) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:35}, e:{r:5,c:36}},

            // Col 38: Ruang / Pemegang (Berdiri Sendiri r3-r6, c37)
            {s:{r:3,c:37}, e:{r:6,c:37}},

            // Col 39-44: PIHAK PENYEDIA (Top Banner r3, c38-c43)
            {s:{r:3,c:38}, e:{r:3,c:43}},
            {s:{r:4,c:38}, e:{r:6,c:38}},  // Nama Penyedia (r4-r6, c38)
            {s:{r:4,c:39}, e:{r:6,c:39}},  // Pemilik Penyedia (r4-r6, c39)
            {s:{r:4,c:40}, e:{r:6,c:40}},  // No Hp / wa Yang Aktif (r4-r6, c40)
            {s:{r:4,c:41}, e:{r:4,c:42}},  // Rekening (r4, c41-c42)
            {s:{r:5,c:41}, e:{r:6,c:41}},  // Nama Rek (r5-r6, c41)
            {s:{r:5,c:42}, e:{r:6,c:42}},  // Nomor Rek (r5-r6, c42)
            {s:{r:4,c:43}, e:{r:6,c:43}},  // Alamat Penyedia (r4-r6, c43)

            // Col 45-46: Pejabat Pembuat Komitmen (Top Banner r3-r4, c44-c45)
            {s:{r:3,c:44}, e:{r:4,c:45}},
            {s:{r:5,c:44}, e:{r:6,c:44}},  // Nama (r5-r6, c44)
            {s:{r:5,c:45}, e:{r:6,c:45}},  // NIP (r5-r6, c45)

            // Col 47: KET. (Berdiri Sendiri r3-r6, c46)
            {s:{r:3,c:46}, e:{r:6,c:46}}
        ], 47, atbTitleRows.length, atbRows.length, true);
        wsAtb['!merges'].push(...getKibSignatureMerges(atbSignStartRow, 47, 34, 1, 6, 46));

        applyUnified4StepMasterSheetStyling(wsAtb, atbRows.length, 47, 22, atbTitleRows.length, true);
        applySignatureBlockStyling(wsAtb, atbSignStartRow, 47);
        if (filterCat === 'all' || filterCat === 'ATB') {
            XLSX.utils.book_append_sheet(wb, wsAtb, filterCat === 'all' ? "8. ATB" : "ATB - Aset Tidak Berwujud");
        }

        // ------------------------------------------------------------------------
        // 9. EXTRACOM (EKSTRAKOMTABEL) - COMPLETE 4-STEP MASTER SHEET (54 KOLOM)
        // ------------------------------------------------------------------------
        // 9. EXTRACOM (EKSTRAKOMTABEL) - COMPLETE 4-STEP MASTER SHEET (51 KOLOM)
        // Format Khusus Tanpa Kolom Kendaraan (No. Rangka, Mesin, BPKB, Polisi)
        // Serta Kolom Khusus: No Hp / Wa Yang Aktif pada Pihak Penyedia
        // ------------------------------------------------------------------------
        const extracomTitleRows = getKibTitleRows("BARANG EKSTRAKOMTABEL", yearLabel, filterTw);
        const extracomRows = [
            ...extracomTitleRows,
            // r3: Main Banner (51 kolom)
            [
                "NO",
                "Program Pengadaan SIPD", "",
                "Kegiatan Pengadaan SIPD", "",
                "Sub Kegiatan Pengadaan SIPD", "",
                "BELANJA MODAL", "", "", "", "", "", "", "",
                "RINCIAN BELANJA MODAL EKSTRAKOMTABEL SESUAI SPK / SURAT PESANAN / KWITANSI / INVOICE / " + yearLabel,
                "", "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "", "", "", "", "",
                "", "", "",
                "RUANG /\nPEMEGANG",
                "PIHAK PENYEDIA", "", "", "", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub-Banner Level 1 (51 kolom)
            [
                "",
                "", "",
                "", "",
                "", "",
                "Rekening Belanja Untuk Pengadaan SIPD", "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH ANGGARAN (Rp)",
                "JUMLAH REALISASI (Rp)",
                "NAMA BARANG\n(Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang\n(Kode Sub Sub Rincian Objek PMDN 108)",
                "Merk", "Type", "Ukuran / Kapasitas",
                "No. Pabrik",
                "BAHAN", "Tahun Perolehan",
                "Riwayat Pembelian", "", "", "", "", "", "", "",
                "Kondisi\n(B,KB,RB)",
                "VOLUME", "",
                "Nilai Satuan Barang (Rp)",
                "ADMINISTRASI PROYEK (Rp)",
                "Total Nilai Barang\n(Rp) = 35+36",
                "SP2D", "",
                "BAST pada SPK/Surat Pesanan/Kwitansi/Invoice", "",
                "",
                "Nama Penyedia", "Pemilik Penyedia", "No Hp / wa\nYang Aktif", "Rekening", "", "Alamat\nPenyedia",
                "", "",
                ""
            ],
            // r5: Sub-Banner Level 2 (51 kolom)
            [
                "",
                "Kode", "Nama Program",
                "Kode", "Nama Kegiatan",
                "Kode", "Nama Sub Kegiatan",
                "Kode Rek", "Nama Belanja Pengadaan",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "", "",
                "", "", "", "", "", "", "", "",
                "SPK", "", "Surat Pesanan", "", "Kwitansi", "", "Invoice", "",
                "",
                "Jumlah Barang", "Nama Satuan Barang",
                "", "", "",
                "", "",
                "", "",
                "",
                "", "", "", "Nama Rek", "Nomor Rek", "",
                "Nama", "NIP",
                ""
            ],
            // r6: Sub-Banner Level 3 / Nomor-Tanggal (51 kolom)
            [
                "",
                "", "", "", "", "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "", "",
                "Nomor", "Tanggal", "Nomor", "Tanggal", "Nomor", "Tanggal", "Nomor", "Tanggal",
                "", "", "", "", "", "",
                "NOMOR", "TANGGAL",
                "NOMOR", "TANGGAL",
                "",
                "", "", "", "", "", "",
                "", "",
                ""
            ],
            // r7: Nomor Kolom (51 kolom)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23",
                "24", "25", "26", "27", "28", "29", "30", "31",
                "32", "33", "34", "35", "36", "37", "38", "39", "40", "41",
                "42", "43", "44", "45", "46", "47", "48", "49", "50", "51"
            ]
        ];

        // ── Kelompokkan Data EXTRACOM per Sub Rincian Objek (PMDN 108) ─────────────
        const extracomGroups = {};
        categories['EXTRACOM'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.5.4.01.01.01');
            if (!extracomGroups[groupKey]) {
                extracomGroups[groupKey] = [];
            }
            extracomGroups[groupKey].push(item);
        });

        let globalExtracomNo = 1;
        let extracomTotalAnggaran = 0, extracomTotalRealisasi = 0, extracomTotalUnit = 0, extracomTotalAdminProyek = 0, extracomTotalNilaiBarang = 0;
        Object.keys(extracomGroups).forEach(groupKey => {
            const groupItems = extracomGroups[groupKey];
            let groupAnggaranTotal = 0;
            groupItems.forEach(it => {
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0));
            });
            const groupRealisasiTotal = groupItems.reduce((acc, it) => acc + (parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0), 0);

            extracomTotalAnggaran += groupAnggaranTotal;
            extracomTotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                let spec = item.spesifikasi_json;
                if (typeof spec === 'string') {
                    try { spec = JSON.parse(spec); } catch (e) { spec = {}; }
                }

                const mesinItems = (spec && Array.isArray(spec.mesin_items) && spec.mesin_items.length > 0)
                    ? spec.mesin_items
                    : null;

                if (mesinItems) {
                    mesinItems.forEach((mItem) => {
                        const qty = Math.max(1, parseInt(mItem.mesin_jumlah_barang) || 1);
                        const nilaiSatuan = parseFloat(mItem.mesin_nilai_satuan) || 0;
                        const adminProyek = parseFloat(mItem.mesin_administrasi_proyek) || 0;
                        const totalNilaiBarang = (qty * nilaiSatuan) + adminProyek;

                        extracomTotalUnit += qty;
                        extracomTotalAdminProyek += adminProyek;
                        extracomTotalNilaiBarang += totalNilaiBarang;

                        const rawKondisi = mItem.mesin_kondisi || item.kondisi || 'Baik';
                        const kondisiLabel = rawKondisi === 'B' || rawKondisi === 'Baik' ? 'Baik' 
                                           : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                           : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));
                        const ruangUnit = mItem.ruang_pemegang_mesin || item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : '-');

                        let col1to15 = [];
                        if (isFirstRowInGroup) {
                            // Baris Pertama Group Sub Rincian: Isi Lengkap Kolom 1 s/d 15
                            col1to15 = [
                                globalExtracomNo++,
                                item.program_kode || '-',
                                item.program_nama || '-',
                                item.kegiatan_kode || '-',
                                item.kegiatan_nama || '-',
                                item.sub_kegiatan_kode || '-',
                                item.sub_kegiatan_nama || '-',
                                item.rekening_kode || '-',
                                item.rekening_nama || '-',
                                item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.5.4'),
                                item.jenis_aset_nama || 'EKSTRAKOMTABEL',
                                item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : '-')),
                                item.sub_rincian_nama || '-',
                                groupAnggaranTotal,
                                groupRealisasiTotal
                            ];
                            isFirstRowInGroup = false;
                        } else {
                            // Baris Anak: Kolom 1 s/d 15 Dikosongkan (Blank)
                            col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                        }

                        extracomRows.push([
                            ...col1to15,                                 // c0-c14: cols 1-15
                            item.nama_barang || '-',                     // c15: col 16
                            item.kode_barang || '-',                     // c16: col 17
                            mItem.mesin_merk || item.merk || '-',        // c17: col 18
                            mItem.mesin_type || item.type || '-',        // c18: col 19
                            mItem.mesin_ukuran || item.ukuran || '-',    // c19: col 20
                            mItem.mesin_no_pabrik || item.no_pabrik || '-', // c20: col 21
                            mItem.mesin_bahan || item.bahan || '-',         // c21: col 22
                            item.tahun_perolehan || '-',                 // c22: col 23
                            item.spk_nomor || '-',                       // c23: col 24 (SPK Nomor)
                            formatAstapDate(item.spk_tanggal),           // c24: col 25
                            item.surat_pesanan_nomor || '-',             // c25: col 26
                            formatAstapDate(item.surat_pesanan_tanggal), // c26: col 27
                            item.kwitansi_nomor || '-',                  // c27: col 28
                            formatAstapDate(item.kwitansi_tanggal),      // c28: col 29
                            item.faktur_nomor || '-',                    // c29: col 30 (Invoice Nomor)
                            formatAstapDate(item.faktur_tanggal),        // c30: col 31
                            kondisiLabel,                                // c31: col 32
                            qty,                                         // c32: col 33 (Jumlah Barang)
                            mItem.mesin_satuan || item.satuan || 'Unit', // c33: col 34 (Nama Satuan Barang)
                            nilaiSatuan,                                 // c34: col 35 (Nilai Satuan)
                            adminProyek,                                 // c35: col 36 (Admin Proyek)
                            totalNilaiBarang,                            // c36: col 37 (Total = 35+36)
                            item.sp2d_nomor || '-',                      // c37: col 38
                            formatAstapDate(item.sp2d_tanggal),          // c38: col 39
                            item.bast_dokumen_nomor || '-',              // c39: col 40
                            formatAstapDate(item.bast_dokumen_tanggal),  // c40: col 41
                            ruangUnit,                                   // c41: col 42
                            ...getStep4Columns(item, true)               // c42-c50: cols 43-51
                        ]);
                    });
                } else {
                    const totalVal = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || 0);
                    const adminProyek = parseFloat(item.biaya_administrasi_proyek) || parseFloat(item.admin_proyek) || 0;
                    const jumlahBarang = parseInt(item.jumlah_volume) || parseInt(item.jumlah_unit) || 1;
                    const nilaiSatuan = parseFloat(item.harga_satuan) || (jumlahBarang > 0 ? (totalVal / jumlahBarang) : totalVal);
                    const totalNilaiBarang = totalVal || (nilaiSatuan * jumlahBarang + adminProyek);
                    const ruangUnit = item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : '-');
                    
                    extracomTotalUnit += jumlahBarang;
                    extracomTotalAdminProyek += adminProyek;
                    extracomTotalNilaiBarang += totalNilaiBarang;

                    const rawKondisi = item.kondisi || 'Baik';
                    const kondisiLabel = rawKondisi === 'B' || rawKondisi === 'Baik' ? 'Baik' 
                                       : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                       : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));

                    let col1to15 = [];
                    if (isFirstRowInGroup) {
                        col1to15 = [
                            globalExtracomNo++,
                            item.program_kode || '-',
                            item.program_nama || '-',
                            item.kegiatan_kode || '-',
                            item.kegiatan_nama || '-',
                            item.sub_kegiatan_kode || '-',
                            item.sub_kegiatan_nama || '-',
                            item.rekening_kode || '-',
                            item.rekening_nama || '-',
                            item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : '1.5.4'),
                            item.jenis_aset_nama || 'EKSTRAKOMTABEL',
                            item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : '-')),
                            item.sub_rincian_nama || '-',
                            groupAnggaranTotal,
                            groupRealisasiTotal
                        ];
                        isFirstRowInGroup = false;
                    } else {
                        col1to15 = ["", "", "", "", "", "", "", "", "", "", "", "", "", "", ""];
                    }

                    extracomRows.push([
                        ...col1to15,                                 // c0-c14: cols 1-15
                        item.nama_barang || '-',                     // c15: col 16
                        item.kode_barang || '-',                     // c16: col 17
                        item.merk || '-',                            // c17: col 18
                        item.type || '-',                            // c18: col 19
                        item.ukuran || '-',                          // c19: col 20
                        item.no_pabrik || '-',                       // c20: col 21
                        item.bahan || '-',                           // c21: col 22
                        item.tahun_perolehan || '-',                 // c22: col 23
                        item.spk_nomor || '-',                       // c23: col 24 (SPK Nomor)
                        formatAstapDate(item.spk_tanggal),           // c24: col 25
                        item.surat_pesanan_nomor || '-',             // c25: col 26
                        formatAstapDate(item.surat_pesanan_tanggal), // c26: col 27
                        item.kwitansi_nomor || '-',                  // c27: col 28
                        formatAstapDate(item.kwitansi_tanggal),      // c28: col 29
                        item.faktur_nomor || '-',                    // c29: col 30 (Invoice Nomor)
                        formatAstapDate(item.faktur_tanggal),        // c30: col 31
                        kondisiLabel,                                // c31: col 32
                        jumlahBarang,                                // c32: col 33 (Jumlah Barang)
                        item.satuan || 'Unit',                       // c33: col 34 (Nama Satuan Barang)
                        nilaiSatuan,                                 // c34: col 35 (Nilai Satuan)
                        adminProyek,                                 // c35: col 36 (Admin Proyek)
                        totalNilaiBarang,                            // c36: col 37 (Total = 35+36)
                        item.sp2d_nomor || '-',                      // c37: col 38
                        formatAstapDate(item.sp2d_tanggal),          // c38: col 39
                        item.bast_dokumen_nomor || '-',              // c39: col 40
                        formatAstapDate(item.bast_dokumen_tanggal),  // c40: col 41
                        ruangUnit,                                   // c41: col 42
                        ...getStep4Columns(item, true)               // c42-c50: cols 43-51
                    ]);
                }
            });
        });

        // ── Baris Footer Total EXTRACOM (51 Kolom) ───────────────────────────────
        const extracomFooterRow = Array(51).fill("");
        extracomFooterRow[0] = "JUMLAH";
        extracomFooterRow[13] = extracomTotalAnggaran;
        extracomFooterRow[14] = extracomTotalRealisasi;
        extracomFooterRow[32] = extracomTotalUnit;
        extracomFooterRow[35] = extracomTotalAdminProyek;
        extracomFooterRow[36] = extracomTotalNilaiBarang;
        extracomRows.push(extracomFooterRow);

        // Tanda Tangan EXTRACOM (Format Baku RSUD Koesnadi)
        const extracomSignStartRow = extracomRows.length;
        const extracomSignRows = buildKibSignatureRows(51, 37, ppkNama, ppkNip, signDate, 1);
        extracomSignRows.forEach(r => extracomRows.push(r));

        const wsExtracom = XLSX.utils.aoa_to_sheet(extracomRows);
        wsExtracom['!cols'] = Array(51).fill({wch: 18});
        wsExtracom['!cols'][0] = {wch: 6};
        wsExtracom['!cols'][1] = {wch: 14}; wsExtracom['!cols'][2] = {wch: 32};
        wsExtracom['!cols'][3] = {wch: 14}; wsExtracom['!cols'][4] = {wch: 28};
        wsExtracom['!cols'][5] = {wch: 16}; wsExtracom['!cols'][6] = {wch: 30};
        wsExtracom['!cols'][7] = {wch: 18}; wsExtracom['!cols'][8] = {wch: 30};
        wsExtracom['!cols'][9] = {wch: 14}; wsExtracom['!cols'][10] = {wch: 24};
        wsExtracom['!cols'][11] = {wch: 18}; wsExtracom['!cols'][12] = {wch: 32};
        wsExtracom['!cols'][13] = {wch: 22}; wsExtracom['!cols'][14] = {wch: 22};
        wsExtracom['!cols'][15] = {wch: 32}; wsExtracom['!cols'][16] = {wch: 22};
        wsExtracom['!cols'][17] = {wch: 20}; wsExtracom['!cols'][18] = {wch: 20};
        wsExtracom['!cols'][19] = {wch: 22}; wsExtracom['!cols'][20] = {wch: 20};
        wsExtracom['!cols'][21] = {wch: 16}; wsExtracom['!cols'][22] = {wch: 14};
        wsExtracom['!cols'][23] = {wch: 22}; wsExtracom['!cols'][24] = {wch: 14};
        wsExtracom['!cols'][25] = {wch: 22}; wsExtracom['!cols'][26] = {wch: 14};
        wsExtracom['!cols'][27] = {wch: 22}; wsExtracom['!cols'][28] = {wch: 14};
        wsExtracom['!cols'][29] = {wch: 22}; wsExtracom['!cols'][30] = {wch: 14};
        wsExtracom['!cols'][31] = {wch: 14}; wsExtracom['!cols'][32] = {wch: 14};
        wsExtracom['!cols'][33] = {wch: 18}; wsExtracom['!cols'][34] = {wch: 22};
        wsExtracom['!cols'][35] = {wch: 22}; wsExtracom['!cols'][36] = {wch: 22};
        wsExtracom['!cols'][37] = {wch: 20}; wsExtracom['!cols'][38] = {wch: 14};
        wsExtracom['!cols'][39] = {wch: 28}; wsExtracom['!cols'][40] = {wch: 14};
        wsExtracom['!cols'][41] = {wch: 28}; wsExtracom['!cols'][42] = {wch: 28};
        wsExtracom['!cols'][43] = {wch: 24}; wsExtracom['!cols'][44] = {wch: 20};
        wsExtracom['!cols'][45] = {wch: 24}; wsExtracom['!cols'][46] = {wch: 22};
        wsExtracom['!cols'][47] = {wch: 30}; wsExtracom['!cols'][48] = {wch: 24};
        wsExtracom['!cols'][49] = {wch: 22}; wsExtracom['!cols'][50] = {wch: 26};

        // ── Merge Cells EXTRACOM (51 Kolom Sesuai Format Baku Khusus Ekstrakomtabel) ──
        wsExtracom['!merges'] = getKibMerges([
            // Col 1: NO (r3-r6, c0)
            {s:{r:3,c:0}, e:{r:6,c:0}},

            // Col 2-3: Program Pengadaan SIPD (r3-r4 banner, r5-r6 sub-headers)
            {s:{r:3,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},  // Kode
            {s:{r:5,c:2}, e:{r:6,c:2}},  // Nama Program

            // Col 4-5: Kegiatan Pengadaan SIPD
            {s:{r:3,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},  // Kode
            {s:{r:5,c:4}, e:{r:6,c:4}},  // Nama Kegiatan

            // Col 6-7: Sub Kegiatan Pengadaan SIPD
            {s:{r:3,c:5}, e:{r:4,c:6}},
            {s:{r:5,c:5}, e:{r:6,c:5}},  // Kode
            {s:{r:5,c:6}, e:{r:6,c:6}},  // Nama Sub Kegiatan

            // Col 8-15: BELANJA MODAL (Top Banner r3, c7-c14)
            {s:{r:3,c:7}, e:{r:3,c:14}},
            // Col 8-9: Rekening Belanja Untuk Pengadaan SIPD
            {s:{r:4,c:7}, e:{r:4,c:8}},
            {s:{r:5,c:7}, e:{r:6,c:7}},   // Kode Rek
            {s:{r:5,c:8}, e:{r:6,c:8}},   // Nama Belanja Pengadaan
            // Col 10-11: Jenis Aset (PMDN 108)
            {s:{r:4,c:9}, e:{r:4,c:10}},
            {s:{r:5,c:9}, e:{r:6,c:9}},   // Kode
            {s:{r:5,c:10}, e:{r:6,c:10}}, // Nama Jenis Aset
            // Col 12-13: Sub Rincian Objek (PMDN 108)
            {s:{r:4,c:11}, e:{r:4,c:12}},
            {s:{r:5,c:11}, e:{r:6,c:11}}, // Kode
            {s:{r:5,c:12}, e:{r:6,c:12}}, // Nama Uraian Sub Rincian Objek
            // Col 14: JUMLAH ANGGARAN (Rp)
            {s:{r:4,c:13}, e:{r:6,c:13}},
            // Col 15: JUMLAH REALISASI (Rp)
            {s:{r:4,c:14}, e:{r:6,c:14}},

            // Col 16-41: RINCIAN BELANJA MODAL EKSTRAKOMTABEL ... (Top Banner r3, c15-c40)
            {s:{r:3,c:15}, e:{r:3,c:40}},
            // Kolom standalone (r4-r6 merged):
            {s:{r:4,c:15}, e:{r:6,c:15}},  // Col 16: NAMA BARANG
            {s:{r:4,c:16}, e:{r:6,c:16}},  // Col 17: Kode Barang
            {s:{r:4,c:17}, e:{r:6,c:17}},  // Col 18: Merk
            {s:{r:4,c:18}, e:{r:6,c:18}},  // Col 19: Type
            {s:{r:4,c:19}, e:{r:6,c:19}},  // Col 20: Ukuran / Kapasitas
            {s:{r:4,c:20}, e:{r:6,c:20}},  // Col 21: No. Pabrik
            {s:{r:4,c:21}, e:{r:6,c:21}},  // Col 22: BAHAN
            {s:{r:4,c:22}, e:{r:6,c:22}},  // Col 23: Tahun Perolehan
            // Col 24-31: Riwayat Pembelian (r4 banner c23-c30)
            {s:{r:4,c:23}, e:{r:4,c:30}},
            {s:{r:5,c:23}, e:{r:5,c:24}},  // SPK (r5) -> r6: Nomor (c23), Tanggal (c24)
            {s:{r:5,c:25}, e:{r:5,c:26}},  // Surat Pesanan -> r6: Nomor (c25), Tanggal (c26)
            {s:{r:5,c:27}, e:{r:5,c:28}},  // Kwitansi -> r6: Nomor (c27), Tanggal (c28)
            {s:{r:5,c:29}, e:{r:5,c:30}},  // Invoice -> r6: Nomor (c29), Tanggal (c30)
            // Col 32: Kondisi (B,KB,RB) standalone (r4-r6, c31)
            {s:{r:4,c:31}, e:{r:6,c:31}},
            // Col 33-34: VOLUME (r4 banner c32-c33)
            {s:{r:4,c:32}, e:{r:4,c:33}},
            {s:{r:5,c:32}, e:{r:6,c:32}},  // Jumlah Barang
            {s:{r:5,c:33}, e:{r:6,c:33}},  // Nama Satuan Barang
            // Col 35: Nilai Satuan Barang (r4-r6, c34)
            {s:{r:4,c:34}, e:{r:6,c:34}},
            // Col 36: ADMINISTRASI PROYEK (r4-r6, c35)
            {s:{r:4,c:35}, e:{r:6,c:35}},
            // Col 37: Total Nilai Barang (r4-r6, c36)
            {s:{r:4,c:36}, e:{r:6,c:36}},
            // Col 38-39: SP2D (r4-r5 banner, c37-c38) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:37}, e:{r:5,c:38}},
            // Col 40-41: BAST pada SPK/... (r4-r5 banner, c39-c40) -> r6: NOMOR, TANGGAL
            {s:{r:4,c:39}, e:{r:5,c:40}},
            // Col 42: RUANG / PEMEGANG (Berdiri Sendiri r3-r6, c41)
            {s:{r:3,c:41}, e:{r:6,c:41}},

            // Col 43-48: PIHAK PENYEDIA (Top Banner r3, c42-c47)
            {s:{r:3,c:42}, e:{r:3,c:47}},
            {s:{r:4,c:42}, e:{r:6,c:42}},  // Nama Penyedia (r4-r6, c42)
            {s:{r:4,c:43}, e:{r:6,c:43}},  // Pemilik Penyedia (r4-r6, c43)
            {s:{r:4,c:44}, e:{r:6,c:44}},  // No Hp / wa Yang Aktif (r4-r6, c44)
            {s:{r:4,c:45}, e:{r:4,c:46}},  // Rekening (r4, c45-c46)
            {s:{r:5,c:45}, e:{r:6,c:45}},  // Nama Rek (r5-r6, c45)
            {s:{r:5,c:46}, e:{r:6,c:46}},  // Nomor Rek (r5-r6, c46)
            {s:{r:4,c:47}, e:{r:6,c:47}},  // Alamat Penyedia (r4-r6, c47)

            // Col 49-50: Pejabat Pembuat Komitmen (Top Banner r3-r4, c48-c49)
            {s:{r:3,c:48}, e:{r:4,c:49}},
            {s:{r:5,c:48}, e:{r:6,c:48}},  // Nama (r5-r6, c48)
            {s:{r:5,c:49}, e:{r:6,c:49}},  // NIP (r5-r6, c49)

            // Col 51: KET. (Berdiri Sendiri r3-r6, c50)
            {s:{r:3,c:50}, e:{r:6,c:50}}
        ], 51, extracomTitleRows.length, extracomRows.length, true);
        wsExtracom['!merges'].push(...getKibSignatureMerges(extracomSignStartRow, 51, 37, 1, 6, 50));

        applyUnified4StepMasterSheetStyling(wsExtracom, extracomRows.length, 51, 27, extracomTitleRows.length, true);
        applySignatureBlockStyling(wsExtracom, extracomSignStartRow, 51);
        if (filterCat === 'all' || filterCat === 'EXTRACOM') {
            XLSX.utils.book_append_sheet(wb, wsExtracom, filterCat === 'all' ? "9. Extracom" : "Extracom");
        }

        // Pastikan ada lembar sheet yang dimasukkan ke workbook
        if (!wb.SheetNames || wb.SheetNames.length === 0) {
            alert('⚠️ Tidak ada lembar sheet yang dipilih atau data tidak ditemukan.');
            isExportingAstap = false;
            return;
        }

        // DOWNLOAD FILE EXCEL SESUAI PILIHAN KLASIFIKASI SHEET
        let sheetSlug = 'SEMUA_KIB_9_SHEET';
        if (filterCat === 'REKAP') sheetSlug = 'REKAPITULASI';
        else if (filterCat === 'KIB A') sheetSlug = 'KIB_A_TANAH';
        else if (filterCat === 'KIB B') sheetSlug = 'KIB_B_PERALATAN_MESIN';
        else if (filterCat === 'KIB C') sheetSlug = 'KIB_C_GEDUNG_BANGUNAN';
        else if (filterCat === 'KIB D') sheetSlug = 'KIB_D_JALAN_JARINGAN';
        else if (filterCat === 'KIB E') sheetSlug = 'KIB_E_ASET_TETAP_LAINNYA';
        else if (filterCat === 'KIB F') sheetSlug = 'KIB_F_KONSTRUKSI_KDP';
        else if (filterCat === 'ATB') sheetSlug = 'ATB_ASET_TIDAK_BERWUJUD';
        else if (filterCat === 'EXTRACOM') sheetSlug = 'EXTRACOM';

        const twSlug = filterTw === 'all' ? 'TAHUNAN' : filterTw.replace(/[\s_]/g, '');
        const fileName = "LAPORAN_ASTAP_" + sheetSlug + "_RSUD_KOESNANDI_" + yearLabel + "_" + twSlug + ".xlsx";
        XLSX.writeFile(wb, fileName);
        setTimeout(() => { isExportingAstap = false; }, 1500);
    }

    // =========================================================================
    // FUNGSI EKSPOR FORMAT BARU: PAKET REKAPITULASI TRIWULAN (4 SHEET LENGKAP)
    // 1. DAFTAR AT TW | 2. PENGURANGAN AT | 3. REKLAS | 4. RMB (EXCEL) RSDK
    // =========================================================================
    function applyCleanReportStyling(ws, rowCount, colCount, headerStartRow, headerRowCount, totalRowIndex) {
        if (!ws) return;
        for (let r = 0; r < rowCount; r++) {
            for (let c = 0; c < colCount; c++) {
                const cellRef = XLSX.utils.encode_cell({ r: r, c: c });
                if (!ws[cellRef]) ws[cellRef] = { t: 's', v: '' };
                const cell = ws[cellRef];

                let align = "left";
                let bold = false;
                let fill = "FFFFFF";
                let fontColor = "0F172A";
                let fontSize = 10;
                let numFmt = null;
                let border = {
                    top: { style: "thin", color: { rgb: "CBD5E1" } },
                    bottom: { style: "thin", color: { rgb: "CBD5E1" } },
                    left: { style: "thin", color: { rgb: "CBD5E1" } },
                    right: { style: "thin", color: { rgb: "CBD5E1" } }
                };

                if (r < 4) {
                    fill = r === 0 ? "064E3B" : (r === 1 ? "065F46" : (r === 2 ? "0F766E" : "115E59"));
                    fontColor = "FFFFFF";
                    bold = true;
                    fontSize = r <= 2 ? 11 : 10;
                    align = "center";
                    border = null;
                } else if (r >= headerStartRow && r < (headerStartRow + headerRowCount)) {
                    fill = "0F172A";
                    fontColor = "F8FAFC";
                    bold = true;
                    fontSize = 10;
                    align = "center";
                    border = {
                        top: { style: "medium", color: { rgb: "334155" } },
                        bottom: { style: "medium", color: { rgb: "334155" } },
                        left: { style: "thin", color: { rgb: "334155" } },
                        right: { style: "thin", color: { rgb: "334155" } }
                    };
                } else if (r === totalRowIndex) {
                    fill = "ECFDF5";
                    fontColor = "064E3B";
                    bold = true;
                    fontSize = 10.5;
                    if (typeof cell.v === 'number') {
                        align = "right";
                        numFmt = "#,##0";
                    } else {
                        align = "center";
                    }
                    border = {
                        top: { style: "medium", color: { rgb: "059669" } },
                        bottom: { style: "double", color: { rgb: "059669" } },
                        left: { style: "thin", color: { rgb: "94A3B8" } },
                        right: { style: "thin", color: { rgb: "94A3B8" } }
                    };
                } else if (r > (headerStartRow + headerRowCount - 1) && r < totalRowIndex) {
                    fill = (r % 2 === 0) ? "FFFFFF" : "F8FAFC";
                    if (typeof cell.v === 'number') {
                        align = "right";
                        numFmt = "#,##0";
                    } else if (c === 0 || c === 1 || c === 2 || c === 3 || c === 4 || c === 7 || c === 8 || c === 11) {
                        align = "center";
                    } else {
                        align = "left";
                    }
                } else if (r > totalRowIndex) {
                    continue; // Ditangani khusus oleh applySignatureBlockStyling
                }

                cell.s = {
                    font: { name: "Calibri", sz: fontSize, bold: bold, color: { rgb: fontColor } },
                    alignment: { horizontal: align, vertical: "center", wrapText: true },
                    fill: { fgColor: { rgb: fill } },
                    border: border
                };
                if (numFmt) cell.z = numFmt;
            }
        }
    }

    function formatAstapDate(val) {
        if (!val || val === '-' || val === '') return '-';
        if (typeof val === 'string' && /^\d{2}\/\d{2}\/\d{4}$/.test(val.trim())) return val.trim();
        try {
            const d = new Date(val);
            if (isNaN(d.getTime())) return String(val);
            const day = String(d.getDate()).padStart(2, '0');
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const year = d.getFullYear();
            return `${day}/${month}/${year}`;
        } catch(e) {
            return String(val);
        }
    }

    // STYLING ENGINE KHUSUS SHEET 1: DAFTAR AT (19 KOLOM RESMI SESUAI SPJ DENGAN WARNA PASTEL BLUE & GREEN)
    // STYLING ENGINE KHUSUS SHEET 1: DAFTAR AT (19 KOLOM RESMI SESUAI SPJ DENGAN WARNA PASTEL BLUE & GREEN)
    function applyDaftarAtReportStyling(ws, rowCount, colCount = 19, headerStartRow = 5, headerRowCount = 4, totalRowIndex = -1, categoryHeaderRows = [], groupRanges = []) {
        if (!ws) return;

        const thinBlackBorder = {
            top: { style: "thin", color: { rgb: "000000" } },
            bottom: { style: "thin", color: { rgb: "000000" } },
            left: { style: "thin", color: { rgb: "000000" } },
            right: { style: "thin", color: { rgb: "000000" } }
        };

        const numberRowBorder = {
            top: { style: "thin", color: { rgb: "000000" } },
            bottom: { style: "double", color: { rgb: "000000" } },
            left: { style: "thin", color: { rgb: "000000" } },
            right: { style: "thin", color: { rgb: "000000" } }
        };

        const totalRowBorder = {
            top: { style: "thin", color: { rgb: "000000" } },
            bottom: { style: "double", color: { rgb: "000000" } },
            left: { style: "thin", color: { rgb: "64748B" } },
            right: { style: "thin", color: { rgb: "64748B" } }
        };

        for (let r = 0; r < rowCount; r++) {
            for (let c = 0; c < colCount; c++) {
                const cellRef = XLSX.utils.encode_cell({ r: r, c: c });
                if (!ws[cellRef]) ws[cellRef] = { t: 's', v: '' };
                const cell = ws[cellRef];

                let align = "left";
                let bold = false;
                let italic = false;
                let fill = "FFFFFF";
                let fontColor = "000000";
                let fontSize = 9.5;
                let numFmt = null;
                let border = null;

                // 1. BANNER TITLE RESMI (Row 0 - 3) -> TEKS HITAM TEBAL DI TENGAH DENGAN LATAR BERSIH
                if (r < 4) {
                    fill = "FFFFFF";
                    fontColor = "000000";
                    bold = true;
                    fontSize = (r === 2) ? 13.5 : ((r === 0 || r === 1) ? 12.5 : 11.5);
                    align = "center";
                    border = null;
                }
                // 2. BARIS SUMBER DANA (Row 4) -> SUMBER DANA : KELOMPOK ANGGARAN (BLUD)
                else if (r === 4) {
                    fill = "FFFFFF";
                    fontColor = "000000";
                    bold = true;
                    fontSize = 10.5;
                    align = "left";
                    border = null;
                }
                // 3. HEADER TABEL (Row 5 - 7) -> WARNA PASTEL BLUE (#BDD7EE) SESUAI STANDAR RESMI
                else if (r >= headerStartRow && r < (headerStartRow + 3)) {
                    fill = "BDD7EE"; // Soft Pastel Blue as requested in screenshot
                    fontColor = "000000";
                    bold = true;
                    fontSize = 9.5;
                    align = "center";
                    border = thinBlackBorder;
                }
                // 4. BARIS NOMOR KOLOM (Row 8: 1 s/d 19) -> WARNA PASTEL GREEN/KHAKI (#E2EFDA)
                else if (r === (headerStartRow + 3)) {
                    fill = "E2EFDA"; // Soft Pastel Green as requested in screenshot
                    fontColor = "000000";
                    bold = true;
                    fontSize = 9.5;
                    align = "center";
                    border = numberRowBorder;
                    if (c === 14) { // "15 = 13 + 14"
                        italic = true;
                    }
                }
                // 4.5. BARIS HEADER KATEGORI / JENIS ASET (MISAL: Belanja Modal Tanah / Peralatan dan Mesin)
                else if (categoryHeaderRows && categoryHeaderRows.includes(r)) {
                    fill = "D9D9D9"; // Neutral Soft Grey as in template screenshot
                    fontColor = "000000";
                    bold = true;
                    fontSize = 10;
                    align = (c === 2) ? "left" : "center";
                    border = thinBlackBorder;
                }
                // 5. BARIS TOTAL AKHIR (JUMLAH TOTAL)
                else if (r === totalRowIndex) {
                    fill = "E2EFDA"; // Light green highlight for total row
                    fontColor = "000000";
                    bold = true;
                    fontSize = 10;
                    border = totalRowBorder;

                    if (typeof cell.v === 'number') {
                        align = "right";
                        numFmt = (c === 10) ? "#,##0" : "#,##0.00";
                        if (c === 4) bold = true;
                    } else {
                        align = "center";
                    }
                }
                // 6. BARIS DATA UTAMA (Row 9 s/d totalRowIndex - 1)
                else if (r > (headerStartRow + headerRowCount - 1) && r < totalRowIndex) {
                    fill = "FFFFFF"; // Bersih putih murni sesuai template resmi
                    fontColor = "000000";
                    fontSize = 9.5;

                    const grp = (groupRanges && groupRanges.length > 0) ? groupRanges.find(g => r >= g.start && r <= g.end) : null;
                    const isGroupStart = grp ? (r === grp.start) : true;
                    const isGroupEnd = grp ? (r === grp.end) : true;

                    // Seluruh Kolom 1 s/d 19 (TIDAK di-merge vertikal, sesuai contoh Gambar 1):
                    // - Garis vertikal pembatas kolom solid thin
                    // - Garis horizontal pemisah antar baris unit barang menggunakan garis putus-putus (dashed)
                    // - Garis penutup baris terakhir paket belanja menggunakan garis solid utuh
                    border = {
                        left: { style: "thin", color: { rgb: "000000" } },
                        right: { style: "thin", color: { rgb: "000000" } },
                        top: isGroupStart ? { style: "thin", color: { rgb: "000000" } } : { style: "dashed", color: { rgb: "000000" } },
                        bottom: isGroupEnd ? { style: "thin", color: { rgb: "000000" } } : { style: "dashed", color: { rgb: "000000" } }
                    };

                    // Format angka & penataan posisi isi sel
                    if (c === 0) {
                        align = "center"; // Kolom 1 (NO) selalu di tengah
                    } else if (typeof cell.v === 'number') {
                        align = "right";
                        numFmt = (c === 10) ? "#,##0" : "#,##0.00";
                        if (c === 4) bold = true; // Kolom 5: REALISASI SPM dibuat BOLD seperti di template resmi
                    } else if (c === 1 || c === 5 || c === 7 || c === 8 || c === 10 || c === 11 || c === 15 || c === 16) {
                        align = "center"; // Kolom Kode, Nomor, Tanggal, Satuan -> Center
                    } else {
                        align = "left"; // Kolom Nama Barang, Rekening, Spesifikasi, Lokasi, Keterangan -> Left
                    }
                }
                // 7. AREA TANDA TANGAN (Row > totalRowIndex)
                else if (r > totalRowIndex) {
                    continue; // Ditangani khusus oleh applySignatureBlockStyling
                }

                cell.s = {
                    font: { name: "Calibri", sz: fontSize, bold: bold, italic: italic, color: { rgb: fontColor } },
                    alignment: { horizontal: align, vertical: "center", wrapText: (r < 5 || (categoryHeaderRows && categoryHeaderRows.includes(r)) ? false : true) },
                    fill: { fgColor: { rgb: fill } },
                    border: border
                };
                if (numFmt) cell.z = numFmt;
            }
        }
    }

    function applyPenguranganAtReportStyling(ws, rowCount, colCount = 14, headerStartRow = 5, headerRowCount = 3, totalRowIndex = -1, categoryHeaderRows = [], groupRanges = []) {
        if (!ws) return;

        const thinBlackBorder = {
            top: { style: "thin", color: { rgb: "000000" } },
            bottom: { style: "thin", color: { rgb: "000000" } },
            left: { style: "thin", color: { rgb: "000000" } },
            right: { style: "thin", color: { rgb: "000000" } }
        };

        const numberRowBorder = {
            top: { style: "thin", color: { rgb: "000000" } },
            bottom: { style: "double", color: { rgb: "000000" } },
            left: { style: "thin", color: { rgb: "000000" } },
            right: { style: "thin", color: { rgb: "000000" } }
        };

        const totalRowBorder = {
            top: { style: "thin", color: { rgb: "000000" } },
            bottom: { style: "double", color: { rgb: "000000" } },
            left: { style: "thin", color: { rgb: "64748B" } },
            right: { style: "thin", color: { rgb: "64748B" } }
        };

        for (let r = 0; r < rowCount; r++) {
            for (let c = 0; c < colCount; c++) {
                const cellRef = XLSX.utils.encode_cell({ r: r, c: c });
                if (!ws[cellRef]) ws[cellRef] = { t: 's', v: '' };
                const cell = ws[cellRef];

                let align = "left";
                let bold = false;
                let italic = false;
                let fill = "FFFFFF";
                let fontColor = "000000";
                let fontSize = 9.5;
                let numFmt = null;
                let border = null;

                // 1. BANNER TITLE RESMI (Row 0 - 3)
                if (r < 4) {
                    fill = "FFFFFF";
                    fontColor = "000000";
                    bold = true;
                    fontSize = (r === 2) ? 13.5 : ((r === 0 || r === 1) ? 12.5 : 11.5);
                    align = "center";
                    border = null;
                }
                // 2. BARIS SUMBER DANA (Row 4)
                else if (r === 4) {
                    fill = "FFFFFF";
                    fontColor = "000000";
                    bold = true;
                    fontSize = 10.5;
                    align = "left";
                    border = null;
                }
                // 3. HEADER TABEL (Row 5 - 6) -> Soft Pastel Blue (#BDD7EE)
                else if (r >= headerStartRow && r < (headerStartRow + 2)) {
                    fill = "BDD7EE";
                    fontColor = "000000";
                    bold = true;
                    fontSize = 9.5;
                    align = "center";
                    border = thinBlackBorder;
                }
                // 4. BARIS NOMOR KOLOM (Row 7: 1 s/d 14) -> Soft Pastel Green (#E2EFDA)
                else if (r === (headerStartRow + 2)) {
                    fill = "E2EFDA";
                    fontColor = "000000";
                    bold = true;
                    fontSize = 9.5;
                    align = "center";
                    border = numberRowBorder;
                }
                // 4.5. BARIS HEADER KATEGORI (MISAL: KIB A / KIB B dst.) - TIDAK DI-MERGE, BERI GARIS UTUH ABU-ABU
                else if (categoryHeaderRows && categoryHeaderRows.includes(r)) {
                    fill = "D9D9D9"; // Neutral Soft Grey
                    fontColor = "000000";
                    bold = true;
                    fontSize = 10;
                    align = (c === 0 || c === 2) ? "left" : "center";
                    border = thinBlackBorder;
                }
                // 5. BARIS TOTAL AKHIR (JUMLAH TOTAL PENGURANGAN ASET TETAP)
                else if (r === totalRowIndex) {
                    fill = "E2EFDA"; // Light green highlight for total row
                    fontColor = "000000";
                    bold = true;
                    fontSize = 10;
                    border = totalRowBorder;

                    if (typeof cell.v === 'number') {
                        align = "right";
                        numFmt = (c === 11) ? "#,##0" : "#,##0.00";
                        bold = true;
                    } else {
                        align = "center";
                    }
                }
                // 6. BARIS DATA UTAMA (Row 8 s/d totalRowIndex - 1)
                else if (r > (headerStartRow + headerRowCount - 1) && r < totalRowIndex) {
                    fill = "FFFFFF";
                    fontColor = "000000";
                    fontSize = 9.5;

                    border = thinBlackBorder;

                    if (c === 0) {
                        align = "center"; // No. Urut
                    } else if (typeof cell.v === 'number') {
                        align = "right";
                        numFmt = (c === 11) ? "#,##0" : "#,##0.00";
                    } else if (c === 1 || c === 2 || c === 5 || c === 6 || c === 7 || c === 8 || c === 9 || c === 10) {
                        align = "center"; // Kode 108, Register, No Sertifikat/Pabrik/Mesin, Bahan, Asal Perolehan, Tahun, Satuan, Keadaan
                    } else {
                        align = "left"; // Nama Barang, Merk/Type, Keterangan
                    }
                }
                // 7. AREA TANDA TANGAN (Row > totalRowIndex)
                else if (r > totalRowIndex) {
                    continue; // Ditangani khusus oleh applySignatureBlockStyling
                }

                cell.s = {
                    font: { name: "Calibri", sz: fontSize, bold: bold, italic: italic, color: { rgb: fontColor } },
                    alignment: { horizontal: align, vertical: "center", wrapText: (r < 5 || (categoryHeaderRows && categoryHeaderRows.includes(r)) ? false : true) },
                    fill: { fgColor: { rgb: fill } },
                    border: border
                };
                if (numFmt) cell.z = numFmt;
            }
        }
    }

    // =========================================================================
    // STYLING ENGINE KHUSUS SHEET 3: REKLAS RSDK (5 KOLOM SESUAI FORMAT BAKU RSUD KOESNANDI)
    // =========================================================================
    function applySheet3ReklasRsdkStyling(ws, rowCount, colCount = 5, meta = {}) {
        if (!ws) return;

        const thinBorder = {
            top: { style: "thin", color: { rgb: "000000" } },
            bottom: { style: "thin", color: { rgb: "000000" } },
            left: { style: "thin", color: { rgb: "000000" } },
            right: { style: "thin", color: { rgb: "000000" } }
        };

        const dottedBorder = {
            top: { style: "hair", color: { rgb: "94A3B8" } },
            bottom: { style: "hair", color: { rgb: "94A3B8" } },
            left: { style: "thin", color: { rgb: "000000" } },
            right: { style: "thin", color: { rgb: "000000" } }
        };

        const doubleBottomBorder = {
            top: { style: "thin", color: { rgb: "000000" } },
            bottom: { style: "double", color: { rgb: "000000" } },
            left: { style: "thin", color: { rgb: "000000" } },
            right: { style: "thin", color: { rgb: "000000" } }
        };

        for (let r = 0; r < rowCount; r++) {
            for (let c = 0; c < colCount; c++) {
                const cellRef = XLSX.utils.encode_cell({ r: r, c: c });
                if (!ws[cellRef]) ws[cellRef] = { t: 's', v: '' };
                const cell = ws[cellRef];

                let align = "left";
                let bold = false;
                let italic = false;
                let underline = false;
                let fill = "FFFFFF";
                let fontColor = "000000";
                let fontSize = 10;
                let numFmt = null;
                let border = null;

                // 1. Judul Laporan (Baris 0-1)
                if (r === 0 || r === 1) {
                    bold = true;
                    fontSize = r === 0 ? 12 : 11;
                    align = "center";
                    fill = "FFFFFF";
                    border = null;
                }
                // 2. Header Tabel (Baris 3-5)
                else if (r >= 3 && r <= 5) {
                    fill = "FFFFFF";
                    bold = true;
                    fontSize = 10;
                    align = "center";
                    border = thinBorder;
                }
                // 3. Baris Induk ASET TETAP & ASET LAINNYA (Double Bottom Border, Fill D9D9D9)
                else if (meta.highlightRows && meta.highlightRows.includes(r)) {
                    fill = "D9D9D9";
                    bold = true;
                    fontSize = 10;
                    border = doubleBottomBorder;
                    if (c > 0) {
                        align = "right";
                        numFmt = "#,##0.00";
                        if (typeof cell.v === 'string' && !isNaN(cell.v) && cell.v.trim() !== '') {
                            cell.v = parseFloat(cell.v);
                            cell.t = 'n';
                        } else if (typeof cell.v === 'number') {
                            cell.t = 'n';
                        } else if (cell.v == null || cell.v === '') {
                            cell.v = 0;
                            cell.t = 'n';
                        }
                    } else {
                        align = "left";
                    }
                }
                // 3b. Baris JUMLAH ASET (Gambar 2: Fill D9D9D9 Abu-Abu, Bold, Double Bottom Border, numFmt #,##0.00)
                else if (meta.jumlahAsetRows && meta.jumlahAsetRows.includes(r)) {
                    fill = "D9D9D9";
                    bold = true;
                    fontSize = 10;
                    border = doubleBottomBorder;
                    if (c > 0) {
                        align = "right";
                        numFmt = "#,##0.00";
                        if (typeof cell.v === 'string' && !isNaN(cell.v) && cell.v.trim() !== '') {
                            cell.v = parseFloat(cell.v);
                            cell.t = 'n';
                        } else if (typeof cell.v === 'number') {
                            cell.t = 'n';
                        } else if (cell.v == null || cell.v === '') {
                            cell.v = 0;
                            cell.t = 'n';
                        }
                    } else {
                        align = "left";
                    }
                }
                // 3c. Baris Header Koreksi Atas Aset Tetap (Gambar 2: Fill D9D9D9 Abu-Abu, Bold, Thin Border, numFmt #,##0.00)
                else if (meta.koreksiHeaderRows && meta.koreksiHeaderRows.includes(r)) {
                    fill = "D9D9D9";
                    bold = true;
                    fontSize = 10;
                    border = thinBorder;
                    if (c > 0) {
                        align = "right";
                        numFmt = "#,##0.00";
                        if (typeof cell.v === 'string' && !isNaN(cell.v) && cell.v.trim() !== '') {
                            cell.v = parseFloat(cell.v);
                            cell.t = 'n';
                        } else if (typeof cell.v === 'number') {
                            cell.t = 'n';
                        } else if (cell.v == null || cell.v === '') {
                            cell.v = 0;
                            cell.t = 'n';
                        }
                    } else {
                        align = "left";
                    }
                }
                // 3c-item. Baris Rincian Koreksi (Hibah, Dibawah Kapitalisasi, Koreksi Lain-Lain - Gambar 2)
                else if (meta.koreksiItemRows && meta.koreksiItemRows.includes(r)) {
                    fill = "FFFFFF";
                    bold = false;
                    fontSize = 9.5;
                    const isLastKoreksi = meta.koreksiItemRows && (meta.koreksiItemRows[meta.koreksiItemRows.length - 1] === r);
                    border = {
                        top: { style: "hair", color: { rgb: "000000" } },
                        bottom: isLastKoreksi ? { style: "thin", color: { rgb: "000000" } } : { style: "hair", color: { rgb: "000000" } },
                        left: { style: "thin", color: { rgb: "000000" } },
                        right: { style: "thin", color: { rgb: "000000" } }
                    };
                    if (c > 0) {
                        align = "right";
                        numFmt = "#,##0.00";
                        if (typeof cell.v === 'string' && !isNaN(cell.v) && cell.v.trim() !== '') {
                            cell.v = parseFloat(cell.v);
                            cell.t = 'n';
                        } else if (typeof cell.v === 'number') {
                            cell.t = 'n';
                        } else if (cell.v == null || cell.v === '') {
                            cell.v = 0;
                            cell.t = 'n';
                        }
                    } else {
                        align = "left";
                    }
                }
                // 3d. Baris REALISASI BELANJA MODAL (Gambar 2: Fill FFFFFF Putih, Bold, Thin Border, numFmt #,##0.00)
                else if (meta.realisasiModalRows && meta.realisasiModalRows.includes(r)) {
                    fill = "FFFFFF";
                    bold = true;
                    fontSize = 10;
                    border = thinBorder;
                    if (c > 0) {
                        align = "right";
                        numFmt = "#,##0.00";
                        if (typeof cell.v === 'string' && !isNaN(cell.v) && cell.v.trim() !== '') {
                            cell.v = parseFloat(cell.v);
                            cell.t = 'n';
                        } else if (typeof cell.v === 'number') {
                            cell.t = 'n';
                        } else if (cell.v == null || cell.v === '') {
                            cell.v = 0;
                            cell.t = 'n';
                        }
                    } else {
                        align = "left";
                    }
                }
                // 3e. Baris Perencanaan/DED/SPV/AP (Gambar 2: Fill D9D9D9 Abu-Abu Penuh Seluruh Kolom, Thin Border, Kolom 4 TRUE)
                else if (meta.perencanaanRows && meta.perencanaanRows.includes(r)) {
                    fill = "D9D9D9";
                    fontSize = 10;
                    border = thinBorder;
                    if (c === 4 && cell.v === 'TRUE') {
                        align = "center";
                        bold = false;
                        fontColor = "7F7F7F";
                    } else if (c === 0) {
                        align = "left";
                        bold = false;
                    } else {
                        align = "center";
                    }
                }
                // 3f. Baris REALISASI BELANJA [TAHUN] (Gambar 2: Fill FFFFFF Putih, Bold, Double Bottom Border, numFmt #,##0.00)
                else if (meta.realisasiTahunRows && meta.realisasiTahunRows.includes(r)) {
                    fill = "FFFFFF";
                    bold = true;
                    fontSize = 10;
                    border = doubleBottomBorder;
                    if (c > 0) {
                        align = "right";
                        numFmt = "#,##0.00";
                        if (typeof cell.v === 'string' && !isNaN(cell.v) && cell.v.trim() !== '') {
                            cell.v = parseFloat(cell.v);
                            cell.t = 'n';
                        } else if (typeof cell.v === 'number') {
                            cell.t = 'n';
                        } else if (cell.v == null || cell.v === '') {
                            cell.v = 0;
                            cell.t = 'n';
                        }
                    } else {
                        align = "left";
                    }
                }
                // 4. Baris Header KIB / Kelompok (TANAH, PERALATAN DAN MESIN, GEDUNG, dll.)
                else if (meta.groupHeaderRows && meta.groupHeaderRows.includes(r)) {
                    fill = "FFFFFF";
                    bold = true;
                    fontSize = 10;
                    border = thinBorder;
                    if (typeof cell.v === 'number') {
                        align = "right";
                        numFmt = "#,##0.00";
                    } else {
                        align = "left";
                    }
                }
                // 5. Baris Koreksi Header & REALISASI BELANJA MODAL (Fallback SubHeader)
                else if (meta.subHeaderRows && meta.subHeaderRows.includes(r)) {
                    fill = "D9D9D9";
                    bold = true;
                    fontSize = 10;
                    border = thinBorder;
                    if (typeof cell.v === 'number') {
                        align = "right";
                        numFmt = "#,##0.00";
                    } else {
                        align = "left";
                    }
                }
                // 6. Baris Sub-Rincian & Koreksi Items (Isi Data Biasa: border putus-putus)
                else if ((meta.dataRows && meta.dataRows.includes(r)) || (meta.koreksiItemRows && meta.koreksiItemRows.includes(r))) {
                    fill = "FFFFFF";
                    bold = false;
                    fontSize = 9.5;
                    border = dottedBorder;
                    if (typeof cell.v === 'number') {
                        align = "right";
                        numFmt = "#,##0.00";
                    } else if (cell.v === 'TRUE') {
                        align = "center";
                        bold = true;
                        fontColor = "64748B";
                    } else {
                        align = "left";
                    }
                }
                // 7. Header KETERANGAN :
                else if (r === meta.keteranganHeaderRow) {
                    bold = true;
                    italic = true;
                    underline = true;
                    fontSize = 10.5;
                    align = "left";
                    fill = "FFFFFF";
                    border = null;
                }
                // 8. Baris Isi Keterangan (Kotak Border)
                else if (meta.keteranganItemRows && meta.keteranganItemRows.includes(r)) {
                    fill = "FFFFFF";
                    fontSize = 9.5;
                    border = thinBorder;
                    if (c === 4) {
                        align = "right";
                        bold = true;
                        fontSize = 10;
                        numFmt = typeof cell.v === 'number' ? '"Rp"\\ #,##0.00' : null;
                    } else {
                        align = "left";
                    }
                }
                // 9. Area Tanda Tangan
                else if (meta.signStartRow && r >= meta.signStartRow) {
                    fill = "FFFFFF";
                    align = "center";
                    border = null;
                    if (meta.signBoldUnderlineRows && meta.signBoldUnderlineRows.includes(r)) {
                        bold = true;
                        underline = true;
                        fontSize = 10.5;
                    } else {
                        bold = (r === meta.signStartRow || r === meta.signStartRow + 1 || r === meta.signStartRow + 2);
                        fontSize = 9.5;
                    }
                }

                cell.s = {
                    font: { name: "Calibri", sz: fontSize, bold: bold, italic: italic, underline: underline, color: { rgb: fontColor } },
                    alignment: { horizontal: align, vertical: "center", wrapText: true },
                    fill: { fgColor: { rgb: fill } },
                    border: border
                };
                if (numFmt) cell.z = numFmt;
            }
        }
    }

    // =========================================================================
    // STYLING ENGINE KHUSUS SHEET 4: RMB (REKAPITULASI MUTASI BARANG) ASET TETAP
    // 23 KOLOM RESMI RSUD dr. H. KOESNANDI / BPK DENGAN WARNA PASTEL BLUE, GREEN, PINK
    // =========================================================================
    function applyRmbSheetStyling(ws, rowCount, colCount = 23, meta = {}) {
        if (!ws) return;

        const thinBorder = {
            top: { style: "thin", color: { rgb: "000000" } },
            bottom: { style: "thin", color: { rgb: "000000" } },
            left: { style: "thin", color: { rgb: "000000" } },
            right: { style: "thin", color: { rgb: "000000" } }
        };

        const dottedBorder = {
            top: { style: "hair", color: { rgb: "94A3B8" } },
            bottom: { style: "hair", color: { rgb: "94A3B8" } },
            left: { style: "thin", color: { rgb: "000000" } },
            right: { style: "thin", color: { rgb: "000000" } }
        };

        const doubleBottomBorder = {
            top: { style: "thin", color: { rgb: "000000" } },
            bottom: { style: "double", color: { rgb: "000000" } },
            left: { style: "thin", color: { rgb: "000000" } },
            right: { style: "thin", color: { rgb: "000000" } }
        };

        for (let r = 0; r < rowCount; r++) {
            for (let c = 0; c < colCount; c++) {
                const cellRef = XLSX.utils.encode_cell({ r: r, c: c });
                if (!ws[cellRef]) ws[cellRef] = { t: 's', v: '' };
                const cell = ws[cellRef];

                let align = "left";
                let bold = false;
                let italic = false;
                let underline = false;
                let fill = "FFFFFF";
                let fontColor = "000000";
                let fontSize = 9;
                let numFmt = null;
                let border = null;

                // 1. Judul Laporan (Baris 0 - 3)
                if (r >= 0 && r <= 3) {
                    bold = true;
                    fontSize = (r === 1) ? 12 : 11;
                    align = "center";
                    fill = "FFFFFF";
                    border = null;
                }
                // 2. Baris Spasi Kosong (Baris 4)
                else if (r === 4) {
                    border = null;
                    fill = "FFFFFF";
                }
                // 3. Header Tabel (Baris 5 & 6)
                else if (r === 5 || r === 6) {
                    bold = true;
                    align = "center";
                    border = thinBorder;
                    fontSize = 9;

                    // Col 0 (REKENING) & Col 22 (TOTAL ASET TETAP) -> Biru Muda #D9E1F2
                    if (c === 0 || c === 22) {
                        fill = "D9E1F2";
                        fontSize = 9.5;
                    } else {
                        // Col 1 (Saldo Awal), Cols 2-10 (PENAMBAHAN), Cols 11-21 (PENGURANGAN) -> Soft Olive / Khaki Green #E2EFDA
                        fill = "E2EFDA";
                        if (r === 5) fontSize = 10;
                        else fontSize = (c >= 11 && c <= 21) ? 8.5 : 9;
                    }
                }
                // 4. Baris Nomor Kolom (Baris 7 - Pink/Rose #FCE4D6)
                else if (r === 7) {
                    fill = "FCE4D6";
                    bold = true;
                    italic = true;
                    fontSize = 8.5;
                    align = "center";
                    border = thinBorder;
                }
                // 5. Baris Induk Utama: ASET TETAP (meta.asetTetapRow) -> Biru Muda #D9E1F2
                else if (r === meta.asetTetapRow) {
                    fill = "D9E1F2";
                    bold = true;
                    fontSize = 10;
                    border = thinBorder;
                    if (c > 0) {
                        align = "right";
                        numFmt = "#,##0.00";
                        if (typeof cell.v === 'string' && !isNaN(cell.v) && cell.v.trim() !== '') {
                            cell.v = parseFloat(cell.v);
                            cell.t = 'n';
                        } else if (typeof cell.v === 'number') {
                            cell.t = 'n';
                        } else if (cell.v == null || cell.v === '') {
                            cell.v = 0;
                            cell.t = 'n';
                        }
                    } else {
                        align = "left";
                    }
                }
                // 6. Baris Sub-Induk Kelompok KIB (meta.groupHeaderRows: Tanah, Peralatan & Mesin, dst) -> Soft Olive #E2EFDA
                else if (meta.groupHeaderRows && meta.groupHeaderRows.includes(r)) {
                    fill = "E2EFDA";
                    bold = true;
                    fontSize = 9.5;
                    border = thinBorder;
                    if (c > 0) {
                        align = "right";
                        numFmt = "#,##0.00";
                        if (typeof cell.v === 'string' && !isNaN(cell.v) && cell.v.trim() !== '') {
                            cell.v = parseFloat(cell.v);
                            cell.t = 'n';
                        } else if (typeof cell.v === 'number') {
                            cell.t = 'n';
                        } else if (cell.v == null || cell.v === '') {
                            cell.v = 0;
                            cell.t = 'n';
                        }
                    } else {
                        align = "left";
                    }
                }
                // 7. Baris Sub-Rincian Akun (meta.subRincianRows) -> Putih #FFFFFF dengan garis dotted
                else if (meta.subRincianRows && meta.subRincianRows.includes(r)) {
                    fill = "FFFFFF";
                    bold = false;
                    fontSize = 9;
                    border = dottedBorder;
                    if (c > 0) {
                        align = "right";
                        numFmt = "#,##0.00";
                        if (typeof cell.v === 'string' && !isNaN(cell.v) && cell.v.trim() !== '') {
                            cell.v = parseFloat(cell.v);
                            cell.t = 'n';
                        } else if (typeof cell.v === 'number') {
                            cell.t = 'n';
                        } else if (cell.v == null || cell.v === '') {
                            cell.v = 0;
                            cell.t = 'n';
                        }
                    } else {
                        align = "left";
                    }
                }
                // 8. Baris Grand Total: JUMLAH ASET TETAP (meta.jumlahAsetTetapRow) -> Biru Muda #D9E1F2 dengan Double Bottom Border
                else if (r === meta.jumlahAsetTetapRow) {
                    fill = "D9E1F2";
                    bold = true;
                    fontSize = 10.5;
                    border = doubleBottomBorder;
                    if (c > 0) {
                        align = "right";
                        numFmt = "#,##0.00";
                        if (typeof cell.v === 'string' && !isNaN(cell.v) && cell.v.trim() !== '') {
                            cell.v = parseFloat(cell.v);
                            cell.t = 'n';
                        } else if (typeof cell.v === 'number') {
                            cell.t = 'n';
                        } else if (cell.v == null || cell.v === '') {
                            cell.v = 0;
                            cell.t = 'n';
                        }
                    } else {
                        align = "left";
                    }
                }
                // 9. Area Tanda Tangan (r >= meta.signStartRow)
                else if (meta.signStartRow && r >= meta.signStartRow) {
                    fill = "FFFFFF";
                    align = "center";
                    border = null;
                    if (meta.signBoldUnderlineRows && meta.signBoldUnderlineRows.includes(r)) {
                        bold = true;
                        underline = true;
                        fontSize = 10.5;
                    } else {
                        bold = (r === meta.signStartRow + 1 || r === meta.signStartRow + 2);
                        fontSize = 9.5;
                    }
                }

                cell.s = {
                    font: { name: "Calibri", sz: fontSize, bold: bold, italic: italic, underline: underline, color: { rgb: fontColor } },
                    alignment: { horizontal: align, vertical: "center", wrapText: true },
                    fill: { fgColor: { rgb: fill } },
                    border: border
                };
                if (numFmt) cell.z = numFmt;
            }
        }
    }

    function formatRupiahReklas(num) {
        if (num == null || isNaN(num)) return '0,00';
        return Number(num).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    let isExportingRekapTriwulan = false;
    async function exportRekapTriwulanToExcel(params = {}) {
        if (isExportingRekapTriwulan) return;
        isExportingRekapTriwulan = true;
        try {

        if (typeof XLSX === 'undefined') {
            alert('⚠️ Pustaka Excel sedang dimuat, silakan coba 1 detik lagi...');
            isExportingRekapTriwulan = false;
            return;
        }

        const rawAstaps = window.__simatAstaps || [];
        const rawDeletedAstaps = window.__simatDeletedAstaps || [];
        const wb = XLSX.utils.book_new();

        const filterYear = params.year || 'all';
        const filterTw = params.triwulan || 'all';
        const filterSheet = params.sheet || 'all'; // 'all' | 'sheet1' | 'sheet2' | 'sheet3' | 'sheet4'

        // Filter data belanja modal (Aset Tetap) berdasarkan Tahun dan Triwulan
        let filteredAstaps = rawAstaps.filter(item => {
            const matchYear = filterYear === 'all' || String(item.tahun_perolehan) === String(filterYear);
            let matchTw = true;
            if (filterTw !== 'all') {
                const targetKey = filterTw.replace(/[\s_]/g, '').toUpperCase();
                const itemTw = (item.triwulan || 'TWI').replace(/[\s_]/g, '').toUpperCase();
                matchTw = (itemTw === targetKey) ||
                          (targetKey === 'TWI' && itemTw === 'TW1') || (targetKey === 'TW1' && itemTw === 'TWI') ||
                          (targetKey === 'TWII' && itemTw === 'TW2') || (targetKey === 'TW2' && itemTw === 'TWII') ||
                          (targetKey === 'TWIII' && itemTw === 'TW3') || (targetKey === 'TW3' && itemTw === 'TWIII') ||
                          (targetKey === 'TWIV' && itemTw === 'TW4') || (targetKey === 'TW4' && itemTw === 'TWIV');
            }
            return matchYear && matchTw;
        });

        // Filter data pengurangan aset tetap (Recycle Bin is_deleted = 1, Hibah Keluar, & Mutasi Eksternal Keluar) berdasarkan Tahun dan Triwulan
        window.normalizePenguranganTw = window.normalizePenguranganTw || function(twStr) {
            const raw = String(twStr || 'TWI').replace(/[\s_]/g, '').toUpperCase();
            const alias = { 'TW1': 'TWI', '1': 'TWI', 'I': 'TWI', 'TW2': 'TWII', '2': 'TWII', 'II': 'TWII', 'TW3': 'TWIII', '3': 'TWIII', 'III': 'TWIII', 'TW4': 'TWIV', '4': 'TWIV', 'IV': 'TWIV' };
            return alias[raw] || raw;
        };
        window.matchesPenguranganPeriod = window.matchesPenguranganPeriod || function(item, targetYear, targetTw) {
            const yr = String(targetYear || 'all');
            let matchYear = true;
            if (yr !== 'all') {
                if (item.reduction_source) {
                    matchYear = String(item.deleted_year || '') === yr;
                } else {
                    matchYear = String(item.deleted_year || '') === yr || String(item.tahun_perolehan || '') === yr;
                }
            }
            const tw = String(targetTw || 'all');
            let matchTw = true;
            if (tw !== 'all') {
                matchTw = window.normalizePenguranganTw(item.deleted_tw || item.triwulan || 'TWI') === window.normalizePenguranganTw(tw);
            }
            return matchYear && matchTw;
        };
        let filteredDeletedAstaps = rawDeletedAstaps.filter(item => window.matchesPenguranganPeriod(item, filterYear, filterTw));

        // Label Dinamis untuk Periode Laporan
        let twLabel = "KESELURUHAN (TAHUNAN)";
        let twTabName = "TW";
        if (filterTw === 'TW I' || filterTw === 'TW1') { twLabel = "TRIWULAN I (JANUARI - MARET)"; twTabName = "TW I"; }
        else if (filterTw === 'TW II' || filterTw === 'TW2') { twLabel = "TRIWULAN II (APRIL - JUNI)"; twTabName = "TW II"; }
        else if (filterTw === 'TW III' || filterTw === 'TW3') { twLabel = "TRIWULAN III (JULI - SEPTEMBER)"; twTabName = "TW III"; }
        else if (filterTw === 'TW IV' || filterTw === 'TW4') { twLabel = "TRIWULAN IV (OKTOBER - DESEMBER)"; twTabName = "TW IV"; }

        const yearLabel = filterYear === 'all' ? (new Date().getFullYear()) : filterYear;
        const bannerTw = filterTw === 'all' ? ("TAHUN ANGGARAN " + yearLabel) : (twLabel + " TAHUN ANGGARAN " + yearLabel);

        // Judul Dinamis Periode Laporan Sesuai Standar Resmi
        let judulPeriode = "TAHUN ANGGARAN " + yearLabel;
        if (filterTw === 'TW I' || filterTw === 'TW1') { judulPeriode = "TRIWULAN I TAHUN ANGGARAN " + yearLabel; }
        else if (filterTw === 'TW II' || filterTw === 'TW2') { judulPeriode = "TRIWULAN II TAHUN ANGGARAN " + yearLabel; }
        else if (filterTw === 'TW III' || filterTw === 'TW3') { judulPeriode = "TRIWULAN III TAHUN ANGGARAN " + yearLabel; }
        else if (filterTw === 'TW IV' || filterTw === 'TW4') { judulPeriode = "TRIWULAN IV TAHUN ANGGARAN " + yearLabel; }

        const ppkNama = (filteredAstaps.find(a => cleanDash(a.ppk_nama) !== '-') || {}).ppk_nama || "dr. YUS PRIYATNA ADRYANTO,Sp.P,FISR";
        const ppkNip  = (filteredAstaps.find(a => cleanNip(a.ppk_nip) !== '-') || {}).ppk_nip || "19771002 200604 1 007";
        const signDate = getReportSignDate(filterTw, filterYear);

        // =========================================================================
        // SHEET 1: 1. DAFTAR AT (DAFTAR ASET TETAP PENAMBAHAN SESUAI SPJ - 19 KOLOM)
        // KOLOM 1-5: BELANJA MODAL | KOLOM 6-18: RINCIAN ASET INVENTARIS | KOLOM 19: KET. (BERDIRI SENDIRI)
        // =========================================================================
        const superHeaderBelanja = "BELANJA MODAL";
        const superHeaderRincian = "RINCIAN ASET INVENTARIS PENAMBAHAN " + yearLabel + " SESUAI SPJ";

        let sheet1Rows = [
            // Baris 0 - 3: Judul Resmi Laporan Sesuai Permintaan
            ["PEMERINTAH KABUPATEN BONDOWOSO"],
            ["RUMAH SAKIT UMUM dr. H. KOESNANDI"],
            ["DAFTAR PENAMBAHAN ASET TETAP"],
            [judulPeriode],

            // Baris 4: Sumber Dana Sesuai Format Resmi (Col A & B untuk SUMBER DANA, Col C dst untuk sisanya)
            ["SUMBER DANA", "", ": KELOMPOK ANGGARAN  (BLUD)"],

            // Baris 5 (Header Level 1 - Superheader)
            // Kolom 19 (KET.) Berdiri Sendiri di Baris 5-7, tidak masuk dalam RINCIAN ASET INVENTARIS
            [
                "NO",                           // Col 0 (No 1)
                superHeaderBelanja, "", "", "", // Col 1, 2, 3, 4 (No 2-5: BELANJA MODAL)
                superHeaderRincian,             // Col 5 (No 6: No Rek 108)
                "",                             // Col 6 (No 7: Nama Aset)
                "",                             // Col 7 (No 8: Merk)
                "",                             // Col 8 (No 9: Type)
                "",                             // Col 9 (No 10: No Pabrik)
                "",                             // Col 10 (No 11: Volume Jumlah)
                "",                             // Col 11 (No 12: Volume Satuan)
                "",                             // Col 12 (No 13: Nilai Perolehan)
                "",                             // Col 13 (No 14: Administrasi Proyek)
                "",                             // Col 14 (No 15: Nilai Aset)
                "",                             // Col 15 (No 16: Bukti Nomor)
                "",                             // Col 16 (No 17: Bukti Tanggal)
                "",                             // Col 17 (No 18: Lokasi Barang)
                "KET."                          // Col 18 (No 19: KET. - BERDIRI SENDIRI!)
            ],

            // Baris 6 (Header Level 2 - Nama Kolom Utama & Sub-Superheader)
            [
                "",                             // Col 0: Merged with NO
                "No Rek. Bel. Modal",           // Col 1
                "RINCIAN BELANJA MODAL",        // Col 2
                "JUMLAH ANGGARAN\n(Rp)",        // Col 3
                "JUMLAH REALISASI\nSPM (Rp)",   // Col 4
                "No Rek. Menurut\nPERMENDAGRI 108/2016", // Col 5
                "NAMA ASET INVENTARIS",         // Col 6
                "MERK",                         // Col 7
                "TYPE",                         // Col 8
                "NO PABRIK/NO\nCHASIS/NO MESIN",// Col 9
                "VOLUME", "",                   // Col 10-11: Merged horizontal VOLUME
                "NILAI\nPEROLEHAN (Rp)",        // Col 12
                "ADMINISTRASI PROYEK\n(Pengawasan, Perencanaan,\nAP) (Rp)", // Col 13
                "NILAI ASET (Rp)",              // Col 14
                "BUKTI PENGADAAN", "",          // Col 15-16: Merged horizontal BUKTI PENGADAAN
                "LOKASI BARANG",                // Col 17
                "KET."                          // Col 18: KET. (Berdiri Sendiri)
            ],

            // Baris 7 (Header Level 3 - Sub Kolom VOLUME & BUKTI PENGADAAN)
            [
                "", "", "", "", "", "", "", "", "", "", // Col 0 s/d 9 (10 kolom)
                "JUMLAH\nBARANG",               // Col 10
                "NAMA\nSATUAN\nBARANG",         // Col 11
                "", "", "",                     // Col 12, 13, 14
                "NOMOR",                        // Col 15
                "TANGGAL",                      // Col 16
                "",                             // Col 17
                "KET."                          // Col 18: KET. (Berdiri Sendiri)
            ],

            // Baris 8 (Header Level 4 - Penomoran Kolom 1 s/d 19)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10",
                "11", "12", "13", "14", "15 = 13 + 14", "16", "17", "18", "19"
            ]
        ];

        let totalS1Anggaran = 0;
        let totalS1RealisasiSpm = 0;
        let totalS1Volume = 0;
        let totalS1NilaiPerolehan = 0;
        let totalS1AdminProyek = 0;
        let totalS1NilaiAset = 0;

        const categoryConfigs = [
            { key: 'KIB A', title: 'Belanja Modal Tanah' },
            { key: 'KIB B', title: 'Belanja Modal Peralatan dan Mesin' },
            { key: 'KIB C', title: 'Belanja Modal Gedung dan Bangunan' },
            { key: 'KIB D', title: 'Belanja Modal Jalan, Irigasi dan Jaringan' },
            { key: 'KIB E', title: 'Belanja Modal Aset Tetap Lainnya' },
            { key: 'KIB F', title: 'Belanja Modal Konstruksi Dalam Pengerjaan' },
            { key: 'ATB',   title: 'Belanja Modal Aset Tidak Berwujud' },
            { key: 'EXTRACOM', title: 'Belanja Modal Ekstrakomptabel' }
        ];

        let globalS1No = 1;
        const categoryHeaderRowIndices = [];
        const groupRanges = [];

        function extractAstapRincianRows(item) {
            let spec = item.spesifikasi_json;
            if (typeof spec === 'string') {
                try { spec = JSON.parse(spec); } catch (e) { spec = {}; }
            }
            
            // 1. KIB B / EXTRACOM: mesin_items
            if (spec && Array.isArray(spec.mesin_items) && spec.mesin_items.length > 0) {
                return spec.mesin_items.map(m => {
                    const vol = parseInt(m.mesin_jumlah_barang) || 1;
                    const rawNilaiSatuan = parseFloat(m.mesin_nilai_satuan);
                    const nilaiSatuan = !isNaN(rawNilaiSatuan) && rawNilaiSatuan > 0 
                        ? rawNilaiSatuan 
                        : (parseFloat(item.harga_satuan) || (parseFloat(item.total_realisasi) / (parseInt(item.jumlah_volume) || 1)) || 0);
                    const adminProyek = parseFloat(m.mesin_administrasi_proyek) || 0;
                    const nilaiPerolehan = Math.max(0, vol * nilaiSatuan);
                    const nilaiAset = nilaiPerolehan + adminProyek;
                    
                    let noIdentifiers = [];
                    if (m.mesin_no_pabrik && m.mesin_no_pabrik !== '-') noIdentifiers.push(m.mesin_no_pabrik);
                    if (m.mesin_no_rangka && m.mesin_no_rangka !== '-') noIdentifiers.push('Chasis: ' + m.mesin_no_rangka);
                    if (m.mesin_no_mesin && m.mesin_no_mesin !== '-') noIdentifiers.push('Mesin: ' + m.mesin_no_mesin);
                    if (m.mesin_no_polisi && m.mesin_no_polisi !== '-') noIdentifiers.push('Nopol: ' + m.mesin_no_polisi);
                    const noPabrik = noIdentifiers.length > 0 ? noIdentifiers.join(' / ') : (item.no_pabrik || item.no_mesin || item.no_rangka || '-');

                    const lokasi = m.ruang_pemegang_mesin || m.ruang_pemegang || item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : '') || item.alamat_barang || 'RSUD Dr. H. Koesnandi';

                    return {
                        kode_108: m.mesin_kode_barang || item.kode_barang || item.jenis_aset_kode || item.sub_rincian_kode || '-',
                        nama_barang: m.mesin_nama_barang || item.nama_barang || '-',
                        merk: m.mesin_merk || item.merk || '-',
                        type: m.mesin_type || item.type || '-',
                        no_pabrik: noPabrik,
                        vol: vol,
                        satuan: m.mesin_satuan || item.satuan || 'Buah',
                        nilai_perolehan: nilaiPerolehan,
                        admin_proyek: adminProyek,
                        nilai_aset: nilaiAset,
                        lokasi: lokasi
                    };
                });
            }

            // 2. KIB C: gedung_items
            if (spec && Array.isArray(spec.gedung_items) && spec.gedung_items.length > 0) {
                return spec.gedung_items.map(g => {
                    const vol = parseInt(g.gedung_jumlah_bangunan) || 1;
                    const nilaiSatuan = parseFloat(g.gedung_nilai_satuan) || 0;
                    const adminProyek = parseFloat(g.gedung_administrasi_proyek) || 0;
                    const nilaiPerolehan = Math.max(0, vol * nilaiSatuan);
                    const nilaiAset = nilaiPerolehan + adminProyek;
                    const lokasi = g.gedung_lokasi || g.ruang_pemegang || item.ruang_unit || item.alamat_barang || 'RSUD Dr. H. Koesnandi';

                    return {
                        kode_108: g.gedung_kode_barang || item.kode_barang || item.jenis_aset_kode || item.sub_rincian_kode || '-',
                        nama_barang: g.gedung_nama_bangunan || item.nama_barang || '-',
                        merk: '-',
                        type: g.gedung_konstruksi || item.type || '-',
                        no_pabrik: g.gedung_dokumen_nomor ? ('Dok: ' + g.gedung_dokumen_nomor) : '-',
                        vol: vol,
                        satuan: g.gedung_satuan || item.satuan || 'Unit',
                        nilai_perolehan: nilaiPerolehan,
                        admin_proyek: adminProyek,
                        nilai_aset: nilaiAset,
                        lokasi: lokasi
                    };
                });
            }

            // 3. KIB A: tanah_items
            if (spec && Array.isArray(spec.tanah_items) && spec.tanah_items.length > 0) {
                return spec.tanah_items.map(t => {
                    const vol = parseInt(t.tanah_jumlah_bidang) || 1;
                    const nilaiSatuan = parseFloat(t.tanah_nilai_satuan) || 0;
                    const adminProyek = parseFloat(t.tanah_administrasi_proyek) || 0;
                    const nilaiPerolehan = Math.max(0, vol * nilaiSatuan);
                    const nilaiAset = nilaiPerolehan + adminProyek;
                    const lokasi = t.tanah_letak_alamat || item.alamat_barang || 'RSUD Dr. H. Koesnandi';

                    return {
                        kode_108: t.tanah_kode_barang || item.kode_barang || item.jenis_aset_kode || item.sub_rincian_kode || '-',
                        nama_barang: t.tanah_nama_barang || item.nama_barang || '-',
                        merk: '-',
                        type: '-', // Tanah tidak memiliki tipe pabrikan
                        no_pabrik: t.tanah_sertifikat_no ? ('Sertifikat: ' + t.tanah_sertifikat_no) : (item.sertifikat_nomor && item.sertifikat_nomor !== '-' ? ('Sertifikat: ' + item.sertifikat_nomor) : '-'),
                        vol: vol,
                        satuan: t.tanah_satuan || item.satuan || 'Bidang',
                        nilai_perolehan: nilaiPerolehan,
                        admin_proyek: adminProyek,
                        nilai_aset: nilaiAset,
                        lokasi: lokasi
                    };
                });
            }

            // 4. Fallback Multi-Register jika registers > 1
            if (item.registers && Array.isArray(item.registers) && item.registers.length > 1) {
                const totalVol = parseInt(item.jumlah_volume) || item.registers.length;
                const realisasiSpm = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || 0);
                const adminProyekTotal = typeof item.biaya_administrasi_proyek === 'number' ? item.biaya_administrasi_proyek : (parseFloat(item.biaya_administrasi_proyek) || 0);
                const nilaiPerolehanTotal = Math.max(0, realisasiSpm - adminProyekTotal);
                
                const unitPerolehan = Math.max(0, nilaiPerolehanTotal / totalVol);
                const unitAdmin = adminProyekTotal / totalVol;
                const unitAset = unitPerolehan + unitAdmin;

                let noIdentifiers = [];
                if (item.no_pabrik && item.no_pabrik !== '-') noIdentifiers.push('Pabrik: ' + item.no_pabrik);
                if (item.no_rangka && item.no_rangka !== '-') noIdentifiers.push('Chasis: ' + item.no_rangka);
                if (item.no_mesin && item.no_mesin !== '-') noIdentifiers.push('Mesin: ' + item.no_mesin);
                if (item.no_polisi && item.no_polisi !== '-') noIdentifiers.push('Nopol: ' + item.no_polisi);
                let noPabrikChasisMesin = noIdentifiers.length > 0 ? noIdentifiers.join(' / ') : (item.no_pabrik || item.no_mesin || item.no_rangka || '-');
                // Sanitasi ketat: Jangan biarkan NIBAR atau string register masuk ke Kolom No Pabrik/Chasis/Mesin
                if (typeof noPabrikChasisMesin === 'string' && noPabrikChasisMesin.length > 25 && /^\d+$/.test(noPabrikChasisMesin.replace(/[\.\s]/g, ''))) {
                    noPabrikChasisMesin = '-';
                }

                return item.registers.map(reg => ({
                    kode_108: item.kode_barang || item.jenis_aset_kode || item.sub_rincian_kode || '-',
                    nama_barang: item.nama_barang || '-',
                    merk: item.merk || '-',
                    type: (item.category === 'KIB A' || (item.kode_barang && item.kode_barang.startsWith('1.3.1'))) ? '-' : (item.type || '-'),
                    no_pabrik: noPabrikChasisMesin, // Murni no pabrik / chasis / mesin, BUKAN NIBAR
                    vol: 1,
                    satuan: item.satuan || 'Unit',
                    nilai_perolehan: unitPerolehan,
                    admin_proyek: unitAdmin,
                    nilai_aset: unitAset,
                    lokasi: reg.ruang_pemegang || item.ruang_unit || item.alamat_barang || 'RSUD Dr. H. Koesnandi'
                }));
            }

            // 5. Default / Single Item
            const vol = parseInt(item.jumlah_volume) || 1;
            const realisasiSpm = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || 0);
            const adminProyek = typeof item.biaya_administrasi_proyek === 'number' ? item.biaya_administrasi_proyek : (parseFloat(item.biaya_administrasi_proyek) || 0);
            const nilaiPerolehan = Math.max(0, realisasiSpm - adminProyek);
            const nilaiAset = realisasiSpm;

            let noIdentifiers = [];
            if (item.no_pabrik && item.no_pabrik !== '-') noIdentifiers.push('Pabrik: ' + item.no_pabrik);
            if (item.no_rangka && item.no_rangka !== '-') noIdentifiers.push('Chasis: ' + item.no_rangka);
            if (item.no_mesin && item.no_mesin !== '-') noIdentifiers.push('Mesin: ' + item.no_mesin);
            if (item.no_polisi && item.no_polisi !== '-') noIdentifiers.push('Nopol: ' + item.no_polisi);
            let noPabrikChasisMesin = noIdentifiers.length > 0 ? noIdentifiers.join(' / ') : (item.no_pabrik || item.no_mesin || item.no_rangka || '-');
            if (typeof noPabrikChasisMesin === 'string' && noPabrikChasisMesin.length > 25 && /^\d+$/.test(noPabrikChasisMesin.replace(/[\.\s]/g, ''))) {
                noPabrikChasisMesin = '-';
            }
            const lokasiBarang = item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : '') || item.alamat_barang || 'RSUD Dr. H. Koesnandi';

            return [{
                kode_108: item.kode_barang || item.jenis_aset_kode || item.sub_rincian_kode || '-',
                nama_barang: item.nama_barang || '-',
                merk: item.merk || '-',
                type: (item.category === 'KIB A' || (item.kode_barang && item.kode_barang.startsWith('1.3.1'))) ? '-' : (item.type || '-'),
                no_pabrik: noPabrikChasisMesin,
                vol: vol,
                satuan: item.satuan || 'Unit',
                nilai_perolehan: nilaiPerolehan,
                admin_proyek: adminProyek,
                nilai_aset: nilaiAset,
                lokasi: lokasiBarang
            }];
        }

        categoryConfigs.forEach(cfg => {
            const catItems = filteredAstaps.filter(it => resolveItemCategory(it) === cfg.key);
            // Sesuai permintaan user: jika jenis aset tidak ada barangnya (misal ATB kosong), jangan tulis
            if (catItems.length === 0) return;

            // Baris Header Kategori (Latar Abu-abu, Teks Bold di Kolom 3)
            // Sesuai Gambar 3: TIDAK di-merge, setiap kolom memiliki garis vertikal pemisah utuh
            categoryHeaderRowIndices.push(sheet1Rows.length);
            sheet1Rows.push([
                "",                     // 1. NO
                "",                     // 2. No Rek. Bel. Modal
                cfg.title,              // 3. RINCIAN BELANJA MODAL (e.g. Belanja Modal Peralatan dan Mesin)
                "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", ""
            ]);

            // Kelompokkan item berdasarkan Rekening Belanja & Nilai Anggaran/Realisasi yang sama
            const rekGroups = [];
            const rekGroupMap = new Map();

            catItems.forEach(item => {
                const rekKode = item.rekening_kode || '-';
                const rekNama = item.rekening_nama || '-';
                const anggaran = typeof item.jumlah_anggaran === 'number' ? item.jumlah_anggaran : (parseFloat(item.jumlah_anggaran) || 0);
                const realisasiSpm = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || 0);

                const cleanRekKode = String(rekKode).trim();
                const cleanRekNama = String(rekNama).trim();
                const numAnggaran = Math.round(anggaran * 100) / 100;
                const numRealisasi = Math.round(realisasiSpm * 100) / 100;

                // Kunci kelompok: Rekening Belanja + Anggaran + Realisasi (dijadikan 1 sesuai instruksi user)
                const groupKey = (cleanRekKode !== '-' && cleanRekKode !== '') 
                    ? `${cleanRekKode}__${cleanRekNama}__${numAnggaran}__${numRealisasi}` 
                    : `ITEM_${item.id || Math.random()}`;

                if (!rekGroupMap.has(groupKey)) {
                    const newGrp = {
                        rekKode: cleanRekKode,
                        rekNama: cleanRekNama,
                        anggaran: numAnggaran,
                        realisasiSpm: numRealisasi,
                        items: []
                    };
                    rekGroupMap.set(groupKey, newGrp);
                    rekGroups.push(newGrp);
                }
                rekGroupMap.get(groupKey).items.push(item);
            });

            rekGroups.forEach(grp => {
                const groupStartRow = sheet1Rows.length;
                const currentNo = globalS1No++;

                // Akumulasi Anggaran & Realisasi dihitung 1x saja per Belanja Modal
                totalS1Anggaran += grp.anggaran;
                totalS1RealisasiSpm += grp.realisasiSpm;

                let isFirstRowInGroup = true;

                grp.items.forEach(item => {
                    // Bukti Pengadaan (Nomor & Tanggal)
                    const buktiNomor = (item.spk_nomor && item.spk_nomor !== '-') ? item.spk_nomor :
                                       ((item.surat_pesanan_nomor && item.surat_pesanan_nomor !== '-') ? item.surat_pesanan_nomor :
                                       ((item.bast_dokumen_nomor && item.bast_dokumen_nomor !== '-') ? item.bast_dokumen_nomor :
                                       ((item.faktur_nomor && item.faktur_nomor !== '-') ? item.faktur_nomor :
                                       ((item.sp2d_nomor && item.sp2d_nomor !== '-') ? item.sp2d_nomor :
                                       ((item.kwitansi_nomor && item.kwitansi_nomor !== '-') ? item.kwitansi_nomor : '-')))));

                    const rawBuktiDate = (item.spk_nomor && item.spk_nomor !== '-') ? item.spk_tanggal :
                                         ((item.surat_pesanan_nomor && item.surat_pesanan_nomor !== '-') ? item.surat_pesanan_tanggal :
                                         ((item.bast_dokumen_nomor && item.bast_dokumen_nomor !== '-') ? item.bast_dokumen_tanggal :
                                         ((item.faktur_nomor && item.faktur_nomor !== '-') ? item.faktur_tanggal :
                                         ((item.sp2d_nomor && item.sp2d_nomor !== '-') ? item.sp2d_tanggal :
                                         ((item.kwitansi_nomor && item.kwitansi_nomor !== '-') ? item.kwitansi_tanggal : (item.spk_tanggal || item.bast_dokumen_tanggal || '-'))))));

                    const buktiTanggal = (rawBuktiDate && rawBuktiDate !== '-') ? formatAstapDate(rawBuktiDate) : '-';

                    // Keterangan: Jika diisi maka gunakan isinya, jika kosong fallback format resmi Dana BLUD-BM.[NamaBarang]
                    let keterangan = item.keterangan_tambahan || item.keterangan || '';
                    if (!keterangan || keterangan === '-') {
                        const asalDana = item.asal_usul ? ('Dana ' + item.asal_usul) : 'Dana BLUD';
                        const namaSingkat = (item.nama_barang || '').replace(/^(Pengadaan|Belanja Modal|Pembelian)\s+/i, '');
                        keterangan = asalDana + '-BM.' + (namaSingkat || 'Aset Tetap');
                    }

                    const rincianList = extractAstapRincianRows(item);

                    rincianList.forEach(rincian => {
                        totalS1Volume += rincian.vol;
                        totalS1NilaiAset += rincian.nilai_aset;

                        let col1to5 = [];
                        if (isFirstRowInGroup) {
                            col1to5 = [
                                currentNo,          // 1. NO
                                grp.rekKode,        // 2. No Rek. Bel. Modal
                                grp.rekNama,        // 3. RINCIAN BELANJA MODAL
                                grp.anggaran,       // 4. JUMLAH ANGGARAN (Rp)
                                grp.realisasiSpm    // 5. JUMLAH REALISASI SPM (Rp) (Bold)
                            ];
                            isFirstRowInGroup = false;
                        } else {
                            // Baris ke-2 dst dalam kelompok Belanja Modal yang sama dikosongkan (akan di-merge vertikal)
                            col1to5 = ["", "", "", "", ""];
                        }

                        sheet1Rows.push([
                            ...col1to5,
                            rincian.kode_108,          // 6. No Rek. Menurut PERMENDAGRI 108/2016
                            rincian.nama_barang,       // 7. NAMA ASET INVENTARIS
                            rincian.merk,              // 8. MERK
                            rincian.type,              // 9. TYPE
                            rincian.no_pabrik,         // 10. NO PABRIK/NO CHASIS/NO MESIN
                            rincian.vol,               // 11. JUMLAH BARANG
                            rincian.satuan,            // 12. NAMA SATUAN BARANG
                            rincian.nilai_perolehan,   // 13. NILAI PEROLEHAN (Rp)
                            rincian.admin_proyek,      // 14. ADMINISTRASI PROYEK (Rp)
                            rincian.nilai_aset,        // 15 = 13 + 14. NILAI ASET (Rp)
                            buktiNomor,                // 16. BUKTI PENGADAAN NOMOR
                            buktiTanggal,              // 17. BUKTI PENGADAAN TANGGAL
                            rincian.lokasi,            // 18. LOKASI BARANG
                            keterangan                 // 19. KET. (Berdiri Sendiri)
                        ]);
                    });
                });

                const groupEndRow = sheet1Rows.length - 1;
                groupRanges.push({ start: groupStartRow, end: groupEndRow });
            });
        });

        // Baris Total Sheet 1
        const s1TotalRowIdx = sheet1Rows.length;
        sheet1Rows.push([
            "JUMLAH TOTAL", "", "",
            totalS1Anggaran,
            totalS1RealisasiSpm,
            "", "", "", "", "",
            totalS1Volume,
            "",
            "", // 13. NILAI PEROLEHAN: Kosong (tidak dijumlah di bawah)
            "", // 14. ADMINISTRASI PROYEK: Kosong (tidak dijumlah di bawah)
            totalS1NilaiAset, // 15. NILAI ASET: Tetap dijumlah
            "", "", "", ""
        ]);

        // Tanda Tangan Sheet 1 (Format Baku RSUD Koesnadi)
        const s1SignStartRow = sheet1Rows.length;
        const s1SignRows = buildKibSignatureRows(19, 13, ppkNama, ppkNip, signDate, 1);
        s1SignRows.forEach(r => sheet1Rows.push(r));

        const wsSheet1 = XLSX.utils.aoa_to_sheet(sheet1Rows);
        wsSheet1['!cols'] = [
            {wch: 6},   // 1. NO
            {wch: 22},  // 2. No Rek. Bel. Modal
            {wch: 38},  // 3. RINCIAN BELANJA MODAL
            {wch: 22},  // 4. JUMLAH ANGGARAN (Rp)
            {wch: 24},  // 5. JUMLAH REALISASI SPM (Rp)
            {wch: 26},  // 6. No Rek. Menurut PERMENDAGRI 108/2016
            {wch: 38},  // 7. NAMA ASET INVENTARIS
            {wch: 20},  // 8. MERK
            {wch: 32},  // 9. TYPE (Diperlebar dari 20 ke 32)
            {wch: 38},  // 10. NO PABRIK/NO CHASIS/NO MESIN (Diperlebar dari 28 ke 38)
            {wch: 14},  // 11. JUMLAH BARANG
            {wch: 18},  // 12. NAMA SATUAN BARANG
            {wch: 22},  // 13. NILAI PEROLEHAN (Rp)
            {wch: 26},  // 14. ADMINISTRASI PROYEK (Rp)
            {wch: 22},  // 15. NILAI ASET (Rp)
            {wch: 28},  // 16. BUKTI PENGADAAN NOMOR
            {wch: 16},  // 17. BUKTI PENGADAAN TANGGAL
            {wch: 28},  // 18. LOKASI BARANG
            {wch: 55}   // 19. KET. (Berdiri Sendiri) (Diperlebar dari 28 ke 55)
        ];

        const rowsHeights = [
            { hpt: 22 }, // 0: PEMERINTAH KABUPATEN BONDOWOSO
            { hpt: 22 }, // 1: RUMAH SAKIT UMUM dr. H. KOESNANDI
            { hpt: 26 }, // 2: DAFTAR PENAMBAHAN ASET TETAP
            { hpt: 22 }, // 3: TRIWULAN ... TAHUN ANGGARAN ...
            { hpt: 22 }, // 4: SUMBER DANA : KELOMPOK ANGGARAN  (BLUD)
            { hpt: 28 }, // 5: Superheader BELANJA MODAL & RINCIAN ASET...
            { hpt: 46 }, // 6: Header Kolom Utama & Sub-Superheader
            { hpt: 46 }, // 7: Subheader Volume (NAMA SATUAN BARANG) & Bukti Pengadaan
            { hpt: 20 }  // 8: Baris Nomor 1 s/d 19
        ];
        for (let rIdx = 9; rIdx < sheet1Rows.length; rIdx++) {
            if (categoryHeaderRowIndices.includes(rIdx)) {
                rowsHeights.push({ hpt: 22 });
            } else if (rIdx === s1TotalRowIdx) {
                rowsHeights.push({ hpt: 24 });
            } else if (rIdx > s1TotalRowIdx) {
                rowsHeights.push({ hpt: 20 });
            } else {
                rowsHeights.push({ hpt: 24 });
            }
        }
        wsSheet1['!rows'] = rowsHeights;
        wsSheet1['!merges'] = [
            // Judul Laporan (Row 0 - 3, Col 0 - 18)
            { s: { r: 0, c: 0 }, e: { r: 0, c: 18 } },
            { s: { r: 1, c: 0 }, e: { r: 1, c: 18 } },
            { s: { r: 2, c: 0 }, e: { r: 2, c: 18 } },
            { s: { r: 3, c: 0 }, e: { r: 3, c: 18 } },

            // Baris 4: Sumber Dana (Col A & B di-merge untuk SUMBER DANA, Col C dst untuk sisanya)
            { s: { r: 4, c: 0 }, e: { r: 4, c: 1 } },   // SUMBER DANA (Merge Kolom A & B)
            { s: { r: 4, c: 2 }, e: { r: 4, c: 8 } },   // : KELOMPOK ANGGARAN  (BLUD) (Merge Kolom C s/d I)

            // Superheader Row 5
            { s: { r: 5, c: 0 }, e: { r: 7, c: 0 } },   // NO (vertical merge Row 5 s/d Row 7 - Berdiri Sendiri)
            { s: { r: 5, c: 1 }, e: { r: 5, c: 4 } },   // BELANJA MODAL (Col 1 s/d Col 4)
            { s: { r: 5, c: 5 }, e: { r: 5, c: 17 } },  // RINCIAN ASET INVENTARIS... (Col 5 s/d Col 17 HANYA sampai LOKASI BARANG)
            { s: { r: 5, c: 18 }, e: { r: 7, c: 18 } }, // KET. (vertical merge Row 5 s/d Row 7 - BERDIRI SENDIRI!)

            // Sub-header Row 6 & 7 (vertical merges untuk kolom yang tidak punya subheader di row 7)
            { s: { r: 6, c: 1 }, e: { r: 7, c: 1 } },   // No Rek. Bel. Modal
            { s: { r: 6, c: 2 }, e: { r: 7, c: 2 } },   // RINCIAN BELANJA MODAL
            { s: { r: 6, c: 3 }, e: { r: 7, c: 3 } },   // JUMLAH ANGGARAN (Rp)
            { s: { r: 6, c: 4 }, e: { r: 7, c: 4 } },   // JUMLAH REALISASI SPM (Rp)
            { s: { r: 6, c: 5 }, e: { r: 7, c: 5 } },   // No Rek. Menurut PERMENDAGRI 108/2016
            { s: { r: 6, c: 6 }, e: { r: 7, c: 6 } },   // NAMA ASET INVENTARIS
            { s: { r: 6, c: 7 }, e: { r: 7, c: 7 } },   // MERK
            { s: { r: 6, c: 8 }, e: { r: 7, c: 8 } },   // TYPE
            { s: { r: 6, c: 9 }, e: { r: 7, c: 9 } },   // NO PABRIK/NO CHASIS/NO MESIN
            { s: { r: 6, c: 10 }, e: { r: 6, c: 11 } }, // VOLUME (horizontal merge Col 10 s/d Col 11 di row 6)
            { s: { r: 6, c: 12 }, e: { r: 7, c: 12 } }, // NILAI PEROLEHAN (Rp)
            { s: { r: 6, c: 13 }, e: { r: 7, c: 13 } }, // ADMINISTRASI PROYEK (Rp)
            { s: { r: 6, c: 14 }, e: { r: 7, c: 14 } }, // NILAI ASET (Rp)
            { s: { r: 6, c: 15 }, e: { r: 6, c: 16 } }, // BUKTI PENGADAAN (horizontal merge Col 15 s/d Col 16 di row 6)
            { s: { r: 6, c: 17 }, e: { r: 7, c: 17 } }, // LOKASI BARANG
            // Kolom 18 (KET.) berdiri sendiri, sudah di-merge vertikal dari row 5 s/d 7 di atas!

            // Baris Total Sheet 1 (JUMLAH TOTAL di Col 0 s/d Col 2)
            { s: { r: s1TotalRowIdx, c: 0 }, e: { r: s1TotalRowIdx, c: 2 } },

            // Tanda Tangan Sheet 1 (c1 s/d c5 kiri, c13 s/d c18 kanan)
            ...getKibSignatureMerges(s1SignStartRow, 19, 13, 1, 5, 18)
        ];
        applyDaftarAtReportStyling(wsSheet1, sheet1Rows.length, 19, 5, 4, s1TotalRowIdx, categoryHeaderRowIndices, groupRanges);
        applySignatureBlockStyling(wsSheet1, s1SignStartRow, 19);
        if (filterSheet === 'all' || filterSheet === 'sheet1') {
            const s1TabTitle = filterTw === 'all' ? "1. Daftar AT Tahunan" : ("1. Daftar AT " + twTabName);
            XLSX.utils.book_append_sheet(wb, wsSheet1, filterSheet === 'sheet1' ? ("Daftar AT " + (filterTw === 'all' ? 'Tahunan' : twTabName)) : s1TabTitle);
        }

        // =========================================================================
        // SHEET 2: 2. DAFTAR PENGURANGAN AT RSDK (Template Resmi 14 Kolom)
        // Data diambil dari Recycle Bin (is_deleted = 1), Hibah Keluar, & Mutasi Eksternal Keluar
        // =========================================================================
        let sheet2Rows = [
            ["PEMERINTAH KABUPATEN BONDOWOSO"],
            ["RUMAH SAKIT UMUM DAERAH dr. H. KOESNANDI"],
            ["DAFTAR PENGURANGAN ASET TETAP TAHUN ANGGARAN " + yearLabel],
            ["PERIODE: " + bannerTw],
            ["SUMBER DANA", "", ": KELOMPOK ANGGARAN (BLUD)"],
            [
                "No.\nUrut",
                "Kode Barang\nSesuai\nPERMENDAGRI\n108/2016",
                "Register",
                "Spesifikasi Barang",
                "",
                "",
                "Bahan",
                "Asal/Cara\nPerolehan",
                "Tahun\nBeli/\nPerolehan",
                "Satuan",
                "Keadaan\nBarang\n(B/KB/RB)",
                "Jumlah",
                "",
                "Keterangan"
            ],
            [
                "",
                "",
                "",
                "Nama/Jenis\nBarang",
                "Merk/Type",
                "No.Sertifikat\nNo. Pabrik\nNo. Mesin",
                "",
                "",
                "",
                "",
                "",
                "Barang",
                "Nilai",
                ""
            ],
            [
                1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14
            ]
        ];

        let totalS2Volume = 0;
        let totalS2Nilai = 0;
        let s2ItemCounter = 0;
        const s2CategoryHeaderRowIndices = [];
        const s2GroupRanges = [];

        const s2Categories = [
            { code: 'KIB A', label: 'Tanah' },
            { code: 'KIB B', label: 'Peralatan dan Mesin' },
            { code: 'KIB C', label: 'Gedung dan Bangunan' },
            { code: 'KIB D', label: 'Jalan, Irigasi dan Jaringan' },
            { code: 'KIB E', label: 'Aset Tetap Lainnya' },
            { code: 'KIB F', label: 'Konstruksi Dalam Pengerjaan' },
            { code: 'KEMITRAAN', label: 'Kemitraan dengan Pihak Ketiga' },
            { code: 'ATB', label: 'Aset Tak Berwujud' },
            { code: 'ASET LAIN', label: 'Aset Lain-Lain' },
            { code: 'EXTRACOM', label: 'Aset Ekstrakomptabel' }
        ];

        s2Categories.forEach(cat => {
            const catItems = filteredDeletedAstaps.filter(item => {
                const c = (item.category || '').toUpperCase().trim();
                const isExtracomItem = Boolean(item.is_extracomtable) || c === 'EXTRACOM';
                if (cat.code === 'EXTRACOM') return isExtracomItem;
                if (isExtracomItem) return false;
                if (cat.code === 'ATB') return c === 'ATB' || c === 'ASET TAK BERWUJUD';
                if (cat.code === 'ASET LAIN') return c === 'ASET LAIN' || c === 'ASET LAIN-LAIN' || c === 'ASET LAINNYA';
                if (cat.code === 'KEMITRAAN') return c === 'KEMITRAAN';
                return c === cat.code || c.startsWith(cat.code);
            });

            if (catItems.length === 0) return;

            // Baris header judul kategori aset - Diperlebar (merge Kolom 0 s/d 5) agar terbaca jelas & tidak terpotong
            const catRow = new Array(14).fill("");
            catRow[0] = "  " + cat.code + " : " + cat.label.toUpperCase();
            s2CategoryHeaderRowIndices.push(sheet2Rows.length);
            sheet2Rows.push(catRow);

            catItems.forEach(item => {
                const groupStartRow = sheet2Rows.length;
                const registers = (item.registers && item.registers.length > 0) ? item.registers : null;
                const cleanStr = (v) => (v !== null && v !== undefined && String(v).trim() !== '' && String(v).trim() !== '-') ? String(v).trim() : null;
                const pushSheet2Row = (kode108, regVal, namaBrg, merkVal, typeVal, docIds, bahanVal, asalVal, thnVal, satVal, kondVal, volVal, nilaiVal, ketVal) => {
                    s2ItemCounter++;
                    totalS2Volume += volVal;
                    totalS2Nilai += nilaiVal;

                    const s2MerkType = [cleanStr(merkVal), cleanStr(typeVal)].filter(x => x && x !== 'Baik').join(' / ') || '-';
                    let docIdentitas = docIds.filter(Boolean).join(' / ') || '-';
                    if (docIdentitas === regVal || (docIdentitas.length > 25 && /^\d+$/.test(docIdentitas.replace(/[\.\s]/g, '')))) {
                        docIdentitas = '-';
                    }

                    sheet2Rows.push([
                        s2ItemCounter,                      // 1. No. Urut
                        cleanStr(kode108) || "-",           // 2. Kode Barang 108
                        cleanStr(regVal) || "-",            // 3. Register
                        cleanStr(namaBrg) || "-",           // 4. Nama/Jenis Barang
                        s2MerkType,                         // 5. Merk/Type
                        docIdentitas,                       // 6. No.Sertifikat No. Pabrik No. Mesin
                        cleanStr(bahanVal) || "-",          // 7. Bahan
                        cleanStr(asalVal) || "Pembelian BLUD", // 8. Asal/Cara Perolehan
                        thnVal || yearLabel,                // 9. Tahun Beli/Perolehan
                        cleanStr(satVal) || "Unit",         // 10. Satuan
                        cleanStr(kondVal) || "RB",          // 11. Keadaan Barang (B/KB/RB)
                        volVal,                             // 12. Jumlah Barang
                        nilaiVal,                           // 13. Jumlah Nilai
                        cleanStr(ketVal) || "-"             // 14. Keterangan
                    ]);
                };

                const buildItemDocs = (src) => {
                    const docs = [];
                    if (cleanStr(src.sertifikat_nomor)) docs.push('Sertifikat: ' + cleanStr(src.sertifikat_nomor));
                    else if (cleanStr(src.dokumen_nomor)) docs.push('Dok: ' + cleanStr(src.dokumen_nomor));
                    if (cleanStr(src.no_pabrik)) docs.push('Pabrik: ' + cleanStr(src.no_pabrik));
                    if (cleanStr(src.no_rangka)) docs.push('Chasis: ' + cleanStr(src.no_rangka));
                    if (cleanStr(src.no_mesin)) docs.push('Mesin: ' + cleanStr(src.no_mesin));
                    if (cleanStr(src.no_polisi)) docs.push('Nopol: ' + cleanStr(src.no_polisi));
                    if (docs.length === 0 && cleanStr(src.dokumen_identitas)) docs.push(cleanStr(src.dokumen_identitas));
                    return docs;
                };

                if (registers && registers.length > 0) {
                    registers.forEach((reg) => {
                        const regNibar = reg.nibar || reg.no_register || item.nibar || item.no_register || "-";
                        const regKondisi = reg.kondisi || item.kondisi || "RB";
                        const vol = 1;
                        const nilai = (reg.nilai_aset !== undefined && reg.nilai_aset !== null)
                            ? (parseFloat(reg.nilai_aset) || 0)
                            : (registers.length > 1 ? (item.harga_satuan || (item.total_realisasi_num / registers.length) || 0) : (item.total_realisasi_num || item.harga_satuan || 0));
                        pushSheet2Row(
                            item.kode_barang,
                            regNibar,
                            item.nama_barang,
                            item.merk,
                            item.type,
                            buildItemDocs(item),
                            item.bahan,
                            item.asal_usul,
                            item.tahun_perolehan,
                            item.satuan,
                            regKondisi,
                            vol,
                            nilai,
                            item.keterangan || item.alasan_hapus
                        );
                    });
                } else {
                    const rincianList = extractAstapRincianRows(item);
                    if (rincianList && rincianList.length > 0) {
                        rincianList.forEach((rRow) => {
                            const rDocs = cleanStr(rRow.no_pabrik) ? [cleanStr(rRow.no_pabrik)] : buildItemDocs(item);
                            pushSheet2Row(
                                cleanStr(rRow.kode_108) || item.kode_barang,
                                item.nibar || item.no_register || "-",
                                cleanStr(rRow.nama_barang) || item.nama_barang,
                                cleanStr(rRow.merk) || item.merk,
                                cleanStr(rRow.type) || item.type,
                                rDocs,
                                item.bahan,
                                item.asal_usul,
                                item.tahun_perolehan,
                                cleanStr(rRow.satuan) || item.satuan,
                                item.kondisi,
                                rRow.vol || 1,
                                rRow.nilai_aset || item.total_realisasi_num || 0,
                                item.keterangan || item.alasan_hapus
                            );
                        });
                    } else {
                        const vol = item.jumlah_volume || 1;
                        const nilai = item.total_realisasi_num || (item.harga_satuan * vol) || 0;
                        pushSheet2Row(
                            item.kode_barang,
                            item.nibar || item.no_register || "-",
                            item.nama_barang,
                            item.merk,
                            item.type,
                            buildItemDocs(item),
                            item.bahan,
                            item.asal_usul,
                            item.tahun_perolehan,
                            item.satuan,
                            item.kondisi,
                            vol,
                            nilai,
                            item.keterangan || item.alasan_hapus
                        );
                    }
                }

                const groupEndRow = sheet2Rows.length - 1;
                s2GroupRanges.push({ start: groupStartRow, end: groupEndRow });
            });
        });

        // Baris Total Sheet 2 (JUMLAH TOTAL PENGURANGAN ASET TETAP)
        const s2TotalRowIdx = sheet2Rows.length;
        sheet2Rows.push([
            "JUMLAH TOTAL PENGURANGAN ASET TETAP", "", "", "", "", "", "", "", "", "", "",
            totalS2Volume,
            totalS2Nilai,
            ""
        ]);

        // Tanda Tangan Sheet 2 (Format Baku RSUD Koesnadi)
        const s2SignStartRow = sheet2Rows.length;
        const s2SignRows = buildKibSignatureRows(14, 9, ppkNama, ppkNip, signDate, 1);
        s2SignRows.forEach(r => sheet2Rows.push(r));

        const wsSheet2 = XLSX.utils.aoa_to_sheet(sheet2Rows);
        wsSheet2['!cols'] = [
            { wch: 6 },  // 1. No. Urut (c=0)
            { wch: 22 }, // 2. Kode Barang 108 (c=1)
            { wch: 50 }, // 3. Register / NIBAR (c=2) - Lebar 50 muat NIBAR 45 digit tanpa terpotong
            { wch: 40 }, // 4. Nama/Jenis Barang (c=3) - Lebar diperbesar agar nama barang panjang terbaca rapi
            { wch: 22 }, // 5. Merk/Type (c=4)
            { wch: 38 }, // 6. No Sertifikat/Pabrik/Mesin (c=5) - Diperlebar dari 30 ke 38 agar teks header 3 baris dan nomor dokumen leluasa
            { wch: 16 }, // 7. Bahan (c=6)
            { wch: 20 }, // 8. Asal/Cara Perolehan (c=7)
            { wch: 14 }, // 9. Tahun Beli/Perolehan (c=8)
            { wch: 12 }, // 10. Satuan (c=9)
            { wch: 14 }, // 11. Keadaan Barang (B/KB/RB) (c=10)
            { wch: 12 }, // 12. Jumlah Barang (c=11)
            { wch: 22 }, // 13. Jumlah Nilai (c=12)
            { wch: 55 }  // 14. Keterangan (c=13) - Diperlebar dari 28 ke 55 agar keterangan panjang muat 1 baris utuh
        ];

        const s2RowHeights = [
            { hpt: 22 }, // 0: PEMERINTAH KABUPATEN BONDOWOSO
            { hpt: 22 }, // 1: RUMAH SAKIT UMUM DAERAH dr. H. KOESNANDI
            { hpt: 26 }, // 2: DAFTAR PENGURANGAN ASET TETAP
            { hpt: 22 }, // 3: PERIODE: ... TAHUN ANGGARAN ...
            { hpt: 22 }, // 4: SUMBER DANA : KELOMPOK ANGGARAN (BLUD)
            { hpt: 32 }, // 5: Superheader
            { hpt: 48 }, // 6: Subheader - Dipertinggi dari 30 ke 48 agar teks 3 baris "No.Sertifikat\nNo. Pabrik\nNo. Mesin" tidak terpotong
            { hpt: 20 }  // 7: Baris Nomor 1 s/d 14
        ];
        for (let rIdx = 8; rIdx < sheet2Rows.length; rIdx++) {
            if (s2CategoryHeaderRowIndices.includes(rIdx)) {
                s2RowHeights.push({ hpt: 22 });
            } else if (rIdx === s2TotalRowIdx) {
                s2RowHeights.push({ hpt: 24 });
            } else if (rIdx > s2TotalRowIdx) {
                s2RowHeights.push({ hpt: 20 });
            } else {
                s2RowHeights.push({ hpt: 24 });
            }
        }
        wsSheet2['!rows'] = s2RowHeights;

        wsSheet2['!merges'] = [
            // Banner Judul Laporan (Row 0 - 3, Col 0 - 13)
            { s: { r: 0, c: 0 }, e: { r: 0, c: 13 } },
            { s: { r: 1, c: 0 }, e: { r: 1, c: 13 } },
            { s: { r: 2, c: 0 }, e: { r: 2, c: 13 } },
            { s: { r: 3, c: 0 }, e: { r: 3, c: 13 } },

            // Baris 4: Sumber Dana
            { s: { r: 4, c: 0 }, e: { r: 4, c: 1 } },   // SUMBER DANA
            { s: { r: 4, c: 2 }, e: { r: 4, c: 6 } },   // : KELOMPOK ANGGARAN (BLUD)

            // Superheader & Subheader (Row 5 & 6) - Mengikuti template resmi 14 kolom
            { s: { r: 5, c: 0 }, e: { r: 6, c: 0 } },   // 1. No. Urut (vertical)
            { s: { r: 5, c: 1 }, e: { r: 6, c: 1 } },   // 2. Kode Barang PERMENDAGRI 108/2016 (vertical)
            { s: { r: 5, c: 2 }, e: { r: 6, c: 2 } },   // 3. Register (vertical)
            { s: { r: 5, c: 3 }, e: { r: 5, c: 5 } },   // Spesifikasi Barang (horizontal merge Col 3 s/d 5 di Row 5)
            { s: { r: 5, c: 6 }, e: { r: 6, c: 6 } },   // 7. Bahan (vertical)
            { s: { r: 5, c: 7 }, e: { r: 6, c: 7 } },   // 8. Asal/Cara Perolehan (vertical)
            { s: { r: 5, c: 8 }, e: { r: 6, c: 8 } },   // 9. Tahun Beli/Perolehan (vertical)
            { s: { r: 5, c: 9 }, e: { r: 6, c: 9 } },   // 10. Satuan (vertical)
            { s: { r: 5, c: 10 }, e: { r: 6, c: 10 } }, // 11. Keadaan Barang (B/KB/RB) (vertical)
            { s: { r: 5, c: 11 }, e: { r: 5, c: 12 } }, // Jumlah (horizontal merge Col 11 s/d 12 di Row 5)
            { s: { r: 5, c: 13 }, e: { r: 6, c: 13 } }, // 14. Keterangan (vertical)

            // Baris Judul Kategori Aset (Merge Kolom 0 s/d 5 agar teks kategori lebar dan tidak terpotong)
            ...s2CategoryHeaderRowIndices.map(catRowIdx => ({ s: { r: catRowIdx, c: 0 }, e: { r: catRowIdx, c: 5 } })),

            // Baris Total Sheet 2 (JUMLAH TOTAL PENGURANGAN ASET TETAP di Col 0 s/d Col 10)
            { s: { r: s2TotalRowIdx, c: 0 }, e: { r: s2TotalRowIdx, c: 10 } },

            // Tanda Tangan Sheet 2 (c1 s/d c4 kiri, c9 s/d c13 kanan)
            ...getKibSignatureMerges(s2SignStartRow, 14, 9, 1, 4, 13)
        ];

        applyPenguranganAtReportStyling(wsSheet2, sheet2Rows.length, 14, 5, 3, s2TotalRowIdx, s2CategoryHeaderRowIndices, s2GroupRanges);
        applySignatureBlockStyling(wsSheet2, s2SignStartRow, 14);
        if (filterSheet === 'all' || filterSheet === 'sheet2') {
            const s2TabTitle = filterTw === 'all' ? "2. Pengurangan AT Tahunan" : ("2. Pengurangan AT " + twTabName);
            XLSX.utils.book_append_sheet(wb, wsSheet2, filterSheet === 'sheet2' ? ("Pengurangan AT " + (filterTw === 'all' ? 'Tahunan' : twTabName)) : s2TabTitle);
        }

        let cachedRmbJson = null;
        if (filterSheet === 'all' || filterSheet === 'sheet3' || filterSheet === 'sheet4') {
            try {
                const rmbRes = await fetch("{{ route('rmb.data') }}?tahun=" + encodeURIComponent(filterYear) + "&triwulan=" + encodeURIComponent(filterTw), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (rmbRes.ok) {
                    const parsedRmb = await rmbRes.json();
                    if (parsedRmb && parsedRmb.success && parsedRmb.rows) {
                        cachedRmbJson = parsedRmb;
                    }
                }
            } catch (e) {
                console.warn('Fallback lokal RMB Excel:', e);
            }
        }

        // =========================================================================
        // SHEET 3: 3. REKLAS RSDK (FORMAT RESMI RSUD dr. H. KOESNANDI)
        // REKLASIFIKASI ASET TETAP PER JENIS TRIWULAN BERJALAN
        // =========================================================================
        const reklasDefs = [
            // KIB A - TANAH
            { code: '1.3.1.01', group: 'TANAH', label: 'TANAH', prefix: '1.3.1' },

            // KIB B - PERALATAN DAN MESIN (19 Sub Rincian Baku)
            { code: '1.3.2.01', group: 'PERALATAN DAN MESIN', label: 'ALAT BESAR', prefix: '1.3.2.01' },
            { code: '1.3.2.02', group: 'PERALATAN DAN MESIN', label: 'ALAT ANGKUTAN', prefix: '1.3.2.02' },
            { code: '1.3.2.03', group: 'PERALATAN DAN MESIN', label: 'ALAT BENGKEL DAN ALAT UKUR', prefix: '1.3.2.03' },
            { code: '1.3.2.04', group: 'PERALATAN DAN MESIN', label: 'ALAT PERTANIAN', prefix: '1.3.2.04' },
            { code: '1.3.2.05', group: 'PERALATAN DAN MESIN', label: 'ALAT KANTOR DAN RUMAH TANGGA', prefix: '1.3.2.05' },
            { code: '1.3.2.06', group: 'PERALATAN DAN MESIN', label: 'ALAT STUDIO, KOMUNIKASI DAN PEMANCAR', prefix: '1.3.2.06' },
            { code: '1.3.2.07', group: 'PERALATAN DAN MESIN', label: 'ALAT KEDOKTERAN DAN KESEHATAN', prefix: '1.3.2.07' },
            { code: '1.3.2.08', group: 'PERALATAN DAN MESIN', label: 'ALAT LABORATORIUM', prefix: '1.3.2.08' },
            { code: '1.3.2.09', group: 'PERALATAN DAN MESIN', label: 'ALAT PERSENJATAAN', prefix: '1.3.2.09' },
            { code: '1.3.2.10', group: 'PERALATAN DAN MESIN', label: 'KOMPUTER', prefix: '1.3.2.10' },
            { code: '1.3.2.11', group: 'PERALATAN DAN MESIN', label: 'ALAT EKSPLORASI', prefix: '1.3.2.11' },
            { code: '1.3.2.12', group: 'PERALATAN DAN MESIN', label: 'ALAT PENGEBORAN', prefix: '1.3.2.12' },
            { code: '1.3.2.13', group: 'PERALATAN DAN MESIN', label: 'ALAT PRODUKSI, PENGOLAHAN DAN PEMURNIAN', prefix: '1.3.2.13' },
            { code: '1.3.2.14', group: 'PERALATAN DAN MESIN', label: 'ALAT BANTU EKSPLORASI', prefix: '1.3.2.14' },
            { code: '1.3.2.15', group: 'PERALATAN DAN MESIN', label: 'ALAT KESELAMATAN KERJA', prefix: '1.3.2.15' },
            { code: '1.3.2.16', group: 'PERALATAN DAN MESIN', label: 'ALAT PERAGA', prefix: '1.3.2.16' },
            { code: '1.3.2.17', group: 'PERALATAN DAN MESIN', label: 'PERALATAN PROSES/PRODUKSI', prefix: '1.3.2.17' },
            { code: '1.3.2.18', group: 'PERALATAN DAN MESIN', label: 'RAMBU - RAMBU', prefix: '1.3.2.18' },
            { code: '1.3.2.19', group: 'PERALATAN DAN MESIN', label: 'PERALATAN OLAH RAGA', prefix: '1.3.2.19' },

            // KIB C - GEDUNG DAN BANGUNAN (4 Sub Rincian Baku)
            { code: '1.3.3.01', group: 'GEDUNG DAN BANGUNAN', label: 'BANGUNAN GEDUNG', prefix: '1.3.3.01' },
            { code: '1.3.3.02', group: 'GEDUNG DAN BANGUNAN', label: 'MONUMEN', prefix: '1.3.3.02' },
            { code: '1.3.3.03', group: 'GEDUNG DAN BANGUNAN', label: 'BANGUNAN MENARA', prefix: '1.3.3.03' },
            { code: '1.3.3.04', group: 'GEDUNG DAN BANGUNAN', label: 'TUGU TITIK KONTROL/PASTI', prefix: '1.3.3.04' },

            // KIB D - JALAN, JARINGAN DAN IRIGASI (4 Sub Rincian Baku)
            { code: '1.3.4.01', group: 'JALAN, JARINGAN DAN IRIGASI', label: 'JALAN DAN JEMBATAN', prefix: '1.3.4.01' },
            { code: '1.3.4.02', group: 'JALAN, JARINGAN DAN IRIGASI', label: 'BANGUNAN AIR', prefix: '1.3.4.02' },
            { code: '1.3.4.03', group: 'JALAN, JARINGAN DAN IRIGASI', label: 'INSTALASI', prefix: '1.3.4.03' },
            { code: '1.3.4.04', group: 'JALAN, JARINGAN DAN IRIGASI', label: 'JARINGAN', prefix: '1.3.4.04' },

            // KIB E - ASET TETAP LAINNYA (7 Sub Rincian Baku)
            { code: '1.3.5.01', group: 'ASET TETAP LAINNYA', label: 'BAHAN PERPUSTAKAAN', prefix: '1.3.5.01' },
            { code: '1.3.5.02', group: 'ASET TETAP LAINNYA', label: 'BARANG BERCORAK KESENIAN/KEBUDAYAAN/OLAHRAGA', prefix: '1.3.5.02' },
            { code: '1.3.5.03', group: 'ASET TETAP LAINNYA', label: 'HEWAN', prefix: '1.3.5.03' },
            { code: '1.3.5.04', group: 'ASET TETAP LAINNYA', label: 'BIOTA PERAIRAN', prefix: '1.3.5.04' },
            { code: '1.3.5.05', group: 'ASET TETAP LAINNYA', label: 'TANAMAN', prefix: '1.3.5.05' },
            { code: '1.3.5.06', group: 'ASET TETAP LAINNYA', label: 'BARANG KOLEKSI NON BUDAYA', prefix: '1.3.5.06' },
            { code: '1.3.5.07', group: 'ASET TETAP LAINNYA', label: 'ASET TETAP DALAM RENOVASI', prefix: '1.3.5.07' },

            // KIB F - KONSTRUKSI DALAM PENGERJAAN
            { code: '1.3.6.01', group: 'KONSTRUKSI DALAM PENGERJAAN', label: 'KONSTRUKSI DALAM PENGERJAAN', prefix: '1.3.6' },

            // ASET LAINNYA
            { code: '1.5.2', group: 'ASET LAINNYA', subGroup: 'KEMITRAAN DENGAN PIHAK KETIGA', label: 'KEMITRAAN DENGAN PIHAK KETIGA', prefix: '1.5.2' },
            { code: '1.5.3', group: 'ASET LAINNYA', subGroup: 'ASET TIDAK BERWUJUD', label: 'ASET TIDAK BERWUJUD', prefix: '1.5.3' },
            { code: '1.5.4', group: 'ASET LAINNYA', subGroup: 'ASET LAIN-LAIN', label: 'ASET LAIN-LAIN', prefix: '1.5.4' }
        ];

        const rowVals = {};
        reklasDefs.forEach(d => {
            rowVals[d.code] = { saldo_awal: 0, tambah: 0, kurang: 0, akhir: 0 };
        });

        const reklasNotesItems = [];
        const s3SyncedFromServer = Boolean(cachedRmbJson && cachedRmbJson.rows);

        if (s3SyncedFromServer) {
            // Sinkronisasi 36 Rekening Aset Tetap (1.3.1 - 1.3.6) langsung dari perhitungan resmi server (termasuk mutasi aset tahun lampau)
            Object.entries(cachedRmbJson.rows).forEach(([code, src]) => {
                if (!rowVals[code] || !src) return;
                const sAwalBM = Number(src.saldo_awal || 0) + Number(src.c1_belanja_modal || 0);
                const mTambahNetto = Math.max(0, Number(src.total_penambahan || 0) - Number(src.c1_belanja_modal || 0));
                const mKurang = Number(src.total_pengurangan || 0);
                rowVals[code] = {
                    saldo_awal: sAwalBM,
                    tambah: mTambahNetto,
                    kurang: mKurang,
                    akhir: Number(src.saldo_akhir || 0)
                };
            });

            // Sinkronisasi 3 Rekening Aset Lainnya (1.5.2, 1.5.3, 1.5.4)
            if (cachedRmbJson.asetLainnya) {
                ['1.5.2', '1.5.3', '1.5.4'].forEach(code => {
                    const src = cachedRmbJson.asetLainnya[code];
                    if (!src || !rowVals[code]) return;
                    rowVals[code] = {
                        saldo_awal: Number(src.saldo_awal || 0),
                        tambah: Number(src.tambah || 0),
                        kurang: Number(src.kurang || 0),
                        akhir: Number(src.akhir || 0)
                    };
                });
            }

            // Sinkronisasi catatan transaksi reklasifikasi aktif periode berjalan
            if (Array.isArray(cachedRmbJson.reklasNotes)) {
                cachedRmbJson.reklasNotes.forEach(n => {
                    reklasNotesItems.push({
                        item: {
                            nama_barang: n.nama_barang,
                            kode_barang: n.kode_barang,
                            asal_kib: n.asal_kib,
                            tujuan_kib: n.tujuan_kib,
                            jumlah_volume: n.jumlah_volume,
                            opd_tujuan: n.opd_tujuan,
                            jenis_reklas: n.jenis
                        },
                        val: Number(n.val || 0),
                        targetCode: n.targetCode,
                        jenis: n.jenis,
                        keterangan: n.keterangan || ''
                    });
                });
            }
        } else {
        filteredAstaps.forEach(item => {
            const val = parseFloat(item.total_realisasi_num) || parseFloat(item.total_realisasi) || 0;
            const isExtracom = Boolean(item.is_extracomtable || resolveItemCategory(item) === 'EXTRACOM');

            let targetCode = '1.3.2.05'; // default ALAT KANTOR DAN RUMAH TANGGA
            const code = String(item.kode_barang || item.sub_rincian_kode || '').trim();
            const cat = String(item.category || '').toUpperCase();
            const nama = String(item.sub_rincian_nama || item.nama_barang || '').toUpperCase();

            // Resolusi Rekening Asal Pengadaan (targetCode):
            // Jika aset direklasifikasi (misal KIB B -> Kemitraan 1.5.2), rekening asal pengadaan
            // harus berada di rekening/KIB ASAL (KIB B), bukan di rekening tujuan (1.5.2) agar neraca tidak minus
            // dan angka kemitraan tidak terisi dobel di kolom kurang & awal.
            let originCode = null;
            if (item.is_reklas) {
                const asalKode = String(item.asal_kode || '').trim();
                const asalKib = String(item.asal_kib || '').toUpperCase().trim();
                if (asalKode) {
                    const m = reklasDefs.find(d => asalKode.startsWith(d.prefix));
                    if (m) originCode = m.code;
                }
                if (!originCode && asalKib) {
                    if (asalKib === 'KIB A') originCode = '1.3.1.01';
                    else if (asalKib === 'KIB B') originCode = '1.3.2.05';
                    else if (asalKib === 'KIB C') originCode = '1.3.3.01';
                    else if (asalKib === 'KIB D') originCode = '1.3.4.01';
                    else if (asalKib === 'KIB E') originCode = '1.3.5.01';
                    else if (asalKib === 'KIB F') originCode = '1.3.6.01';
                    else if (asalKib === 'ATB') originCode = '1.5.3';
                    else if (asalKib === 'KEMITRAAN') originCode = '1.5.2';
                    else if (asalKib === 'ASET LAIN' || asalKib === 'ASET LAIN-LAIN') originCode = '1.5.4';
                }
                if (!originCode && cat) {
                    if (cat === 'KIB A') originCode = '1.3.1.01';
                    else if (cat === 'KIB B') originCode = '1.3.2.05';
                    else if (cat === 'KIB C') originCode = '1.3.3.01';
                    else if (cat === 'KIB D') originCode = '1.3.4.01';
                    else if (cat === 'KIB E') originCode = '1.3.5.01';
                    else if (cat === 'KIB F') originCode = '1.3.6.01';
                    else if (cat === 'ATB') originCode = '1.5.3';
                }
            }

            if (originCode) {
                targetCode = originCode;
            } else {
                const matchedDef = reklasDefs.find(d => code && (code.startsWith(d.prefix) || (d.code === '1.5.2' && (code.startsWith('1.4') || code.startsWith('1.5.2') || code.startsWith('1.5.1')))));
                if (matchedDef) {
                    targetCode = matchedDef.code;
                } else if (cat === 'KIB A') {
                    targetCode = '1.3.1.01';
                } else if (cat === 'KIB B') {
                    const found = reklasDefs.filter(d => d.group === 'PERALATAN DAN MESIN').find(d => nama.includes(d.label));
                    targetCode = found ? found.code : '1.3.2.05';
                } else if (cat === 'KIB C') {
                    targetCode = '1.3.3.01';
                } else if (cat === 'KIB D') {
                    targetCode = '1.3.4.01';
                } else if (cat === 'KIB E') {
                    targetCode = '1.3.5.01';
                } else if (cat === 'KIB F') {
                    targetCode = '1.3.6.01';
                } else if (cat === 'ATB') {
                    targetCode = '1.5.3';
                } else if (cat === 'KEMITRAAN' || item.sumber_dana === 'kemitraan') {
                    targetCode = '1.5.2';
                } else if (cat === 'ASET LAIN' || cat === 'ASET LAIN-LAIN') {
                    targetCode = '1.5.4';
                }
            }

            // Khusus HIBAH_MASUK: bukan dari Saldo Awal Belanja Modal, melainkan masuk langsung sebagai Mutasi Tambah
            if (item.jenis_reklas === 'HIBAH_MASUK') {
                if (rowVals[targetCode]) {
                    rowVals[targetCode].tambah += val;
                }
                reklasNotesItems.push({
                    item: item,
                    val: val,
                    targetCode: targetCode,
                    jenis: 'HIBAH_MASUK'
                });
                return;
            }

            if (rowVals[targetCode]) {
                rowVals[targetCode].saldo_awal += val;
                const isKoreksiRek = (item.jenis_reklas === 'KOREKSI_REKENING');
                const isKdp = (item.jenis_reklas === 'KDP_TO_DEFINITIF');
                const isDefinitifToKdp = (item.jenis_reklas === 'DEFINITIF_TO_KDP');
                const isKoreksiLain = (item.jenis_reklas === 'KOREKSI_LAIN');
                const isHibahKeluar = (item.jenis_reklas === 'HIBAH_KELUAR') || Boolean(item.is_hibah_keluar);
                const isMutasiKeluar = (item.jenis_reklas === 'MUTASI_EKSTERNAL');

                if (isExtracom) {
                    rowVals[targetCode].kurang += val;
                    reklasNotesItems.push({
                        item: item,
                        val: val,
                        targetCode: targetCode,
                        jenis: 'EKSTRAKOMPTABEL'
                    });
                } else if (isHibahKeluar) {
                    rowVals[targetCode].kurang += val;
                    reklasNotesItems.push({
                        item: item,
                        val: val,
                        targetCode: targetCode,
                        jenis: 'HIBAH_KELUAR'
                    });
                } else if (isMutasiKeluar) {
                    rowVals[targetCode].kurang += val;
                    reklasNotesItems.push({
                        item: item,
                        val: val,
                        targetCode: targetCode,
                        jenis: 'MUTASI_EKSTERNAL'
                    });
                } else if (isKoreksiRek) {
                    rowVals[targetCode].kurang += val;

                    // Akumulasi tambah pada rekening tujuan reklasifikasi
                    let destCode = null;
                    const destCat = String(item.tujuan_kib || '').toUpperCase();
                    const destBarangCode = String(item.tujuan_kode_barang || item.tujuan_kode || '').trim();
                    if (destCat === 'ASET LAIN' || destCat.includes('ASET LAIN') || destBarangCode.startsWith('1.5.4')) {
                        destCode = '1.5.4';
                    } else if (destCat === 'ATB' || destCat.includes('BERWUJUD') || destBarangCode.startsWith('1.5.3')) {
                        destCode = '1.5.3';
                    } else if (destCat === 'KEMITRAAN' || destBarangCode.startsWith('1.4') || destBarangCode.startsWith('1.5.2') || destBarangCode.startsWith('1.5.1')) {
                        destCode = '1.5.2';
                    } else if (destBarangCode) {
                        const matchedDest = reklasDefs.find(d => destBarangCode.startsWith(d.prefix));
                        if (matchedDest) destCode = matchedDest.code;
                    }
                    if (!destCode && destCat) {
                        if (destCat === 'KIB A') destCode = '1.3.1.01';
                        else if (destCat === 'KIB B') destCode = '1.3.2.05';
                        else if (destCat === 'KIB C') destCode = '1.3.3.01';
                        else if (destCat === 'KIB D') destCode = '1.3.4.01';
                        else if (destCat === 'KIB E') destCode = '1.3.5.01';
                        else if (destCat === 'KIB F') destCode = '1.3.6.01';
                    }
                    if (destCode && rowVals[destCode]) {
                        rowVals[destCode].tambah += val;
                    }

                    reklasNotesItems.push({
                        item: item,
                        val: val,
                        targetCode: targetCode,
                        jenis: 'KOREKSI_REKENING'
                    });
                } else if (isKdp) {
                    rowVals[targetCode].kurang += val;
                    let destCode = '1.3.3.01';
                    const destCat = String(item.tujuan_kib || '').toUpperCase();
                    if (destCat === 'KIB D') destCode = '1.3.4.01';
                    else if (destCat === 'KIB B') destCode = '1.3.2.01';
                    if (rowVals[destCode]) rowVals[destCode].tambah += val;

                    reklasNotesItems.push({
                        item: item,
                        val: val,
                        targetCode: targetCode,
                        jenis: 'KDP_TO_DEFINITIF'
                    });
                } else if (isDefinitifToKdp) {
                    rowVals[targetCode].kurang += val;
                    if (rowVals['1.3.6.01']) rowVals['1.3.6.01'].tambah += val;
                    reklasNotesItems.push({
                        item: item,
                        val: val,
                        targetCode: targetCode,
                        jenis: 'DEFINITIF_TO_KDP'
                    });
                } else if (isKoreksiLain) {
                    rowVals[targetCode].kurang += val;
                    reklasNotesItems.push({
                        item: item,
                        val: val,
                        targetCode: targetCode,
                        jenis: 'KOREKSI_LAIN'
                    });
                }
            }
        });
        }

        // Hitung saldo akhir tiap sub-rincian (mode fallback offline)
        if (!s3SyncedFromServer) {
            reklasDefs.forEach(d => {
                const r = rowVals[d.code];
                r.akhir = r.saldo_awal + r.tambah - r.kurang;
            });
        }

        // Agregat per Kelompok KIB
        const groupSums = {};
        reklasDefs.forEach(d => {
            if (!groupSums[d.group]) {
                groupSums[d.group] = { saldo_awal: 0, tambah: 0, kurang: 0, akhir: 0 };
            }
            groupSums[d.group].saldo_awal += rowVals[d.code].saldo_awal;
            groupSums[d.group].tambah += rowVals[d.code].tambah;
            groupSums[d.group].kurang += rowVals[d.code].kurang;
            groupSums[d.group].akhir += rowVals[d.code].akhir;
        });

        // Total ASET TETAP (KIB A s/d KIB F)
        const totalAsetTetap = { saldo_awal: 0, tambah: 0, kurang: 0, akhir: 0 };
        ['TANAH', 'PERALATAN DAN MESIN', 'GEDUNG DAN BANGUNAN', 'JALAN, JARINGAN DAN IRIGASI', 'ASET TETAP LAINNYA', 'KONSTRUKSI DALAM PENGERJAAN'].forEach(g => {
            if (groupSums[g]) {
                totalAsetTetap.saldo_awal += groupSums[g].saldo_awal;
                totalAsetTetap.tambah += groupSums[g].tambah;
                totalAsetTetap.kurang += groupSums[g].kurang;
                totalAsetTetap.akhir += groupSums[g].akhir;
            }
        });

        // Total ASET LAINNYA
        const totalAsetLainnya = groupSums['ASET LAINNYA'] || { saldo_awal: 0, tambah: 0, kurang: 0, akhir: 0 };

        // JUMLAH ASET
        const jumlahAset = {
            saldo_awal: totalAsetTetap.saldo_awal + totalAsetLainnya.saldo_awal,
            tambah: totalAsetTetap.tambah + totalAsetLainnya.tambah,
            kurang: totalAsetTetap.kurang + totalAsetLainnya.kurang,
            akhir: totalAsetTetap.akhir + totalAsetLainnya.akhir
        };

        // Metadata Styling
        const s3Meta = {
            highlightRows: [],
            groupHeaderRows: [],
            subHeaderRows: [],
            dataRows: [],
            jumlahAsetRows: [],
            koreksiHeaderRows: [],
            koreksiItemRows: [],
            realisasiModalRows: [],
            perencanaanRows: [],
            realisasiTahunRows: [],
            keteranganHeaderRow: -1,
            keteranganItemRows: [],
            signStartRow: -1,
            signBoldUnderlineRows: []
        };

        // Bangun Baris Excel Sheet 3
        let sheet3Rows = [
            ["REKLASIFIKASI ASET  TETAP PER JENIS", "", "", "", ""],
            [judulPeriode, "", "", "", ""],
            ["", "", "", "", ""],
            ["URAIAN", "RUMAH SAKIT UMUM DAERAH dr.H.KOESNADI", "", "", ""],
            ["", "SALDO AWAL", "MUTASI", "", "SALDO"],
            ["", "Berdasarkan Belanja\nModal", "Tambah", "Kurang", "Per " + signDate]
        ];

        const s3Merges = [
            { s: { r: 0, c: 0 }, e: { r: 0, c: 4 } },
            { s: { r: 1, c: 0 }, e: { r: 1, c: 4 } },
            { s: { r: 3, c: 0 }, e: { r: 5, c: 0 } },
            { s: { r: 3, c: 1 }, e: { r: 3, c: 4 } },
            { s: { r: 4, c: 2 }, e: { r: 4, c: 3 } }
        ];

        // 1. Baris Induk ASET TETAP (Sesuai instruksi: ASET TETAP menggantikan AKTIVA TETAP)
        sheet3Rows.push([
            "ASET TETAP",
            totalAsetTetap.saldo_awal,
            totalAsetTetap.tambah,
            totalAsetTetap.kurang,
            totalAsetTetap.akhir
        ]);
        s3Meta.highlightRows.push(sheet3Rows.length - 1);

        // 2. Kelompok KIB A s/d KIB F beserta sub-rinciannya
        const kibGroups = [
            { name: 'TANAH', label: 'TANAH', items: reklasDefs.filter(d => d.group === 'TANAH') },
            { name: 'PERALATAN DAN MESIN', label: 'PERALATAN DAN MESIN', items: reklasDefs.filter(d => d.group === 'PERALATAN DAN MESIN') },
            { name: 'GEDUNG DAN BANGUNAN', label: 'GEDUNG DAN BANGUNAN', items: reklasDefs.filter(d => d.group === 'GEDUNG DAN BANGUNAN') },
            { name: 'JALAN, JARINGAN DAN IRIGASI', label: 'JALAN, JARINGAN DAN IRIGASI', items: reklasDefs.filter(d => d.group === 'JALAN, JARINGAN DAN IRIGASI') },
            { name: 'ASET TETAP LAINNYA', label: 'ASET TETAP LAINNYA', items: reklasDefs.filter(d => d.group === 'ASET TETAP LAINNYA') },
            { name: 'KONSTRUKSI DALAM PENGERJAAN', label: 'KONSTRUKSI DALAM PENGERJAAN', items: reklasDefs.filter(d => d.group === 'KONSTRUKSI DALAM PENGERJAAN') }
        ];

        kibGroups.forEach(kg => {
            const gSum = groupSums[kg.name] || { saldo_awal: 0, tambah: 0, kurang: 0, akhir: 0 };
            sheet3Rows.push([
                kg.label,
                gSum.saldo_awal,
                gSum.tambah,
                gSum.kurang,
                gSum.akhir
            ]);
            s3Meta.groupHeaderRows.push(sheet3Rows.length - 1);

            kg.items.forEach(it => {
                const vals = rowVals[it.code];
                sheet3Rows.push([
                    "  " + it.label,
                    vals.saldo_awal,
                    vals.tambah,
                    vals.kurang,
                    vals.akhir
                ]);
                s3Meta.dataRows.push(sheet3Rows.length - 1);
            });
        });

        // 3. Kelompok ASET LAINNYA
        sheet3Rows.push([
            "ASET LAINNYA",
            totalAsetLainnya.saldo_awal,
            totalAsetLainnya.tambah,
            totalAsetLainnya.kurang,
            totalAsetLainnya.akhir
        ]);
        s3Meta.highlightRows.push(sheet3Rows.length - 1);

        const asetLainnyaDefs = reklasDefs.filter(d => d.group === 'ASET LAINNYA');
        asetLainnyaDefs.forEach(it => {
            const vals = rowVals[it.code];
            sheet3Rows.push([
                "  " + it.label,
                vals.saldo_awal,
                vals.tambah,
                vals.kurang,
                vals.akhir
            ]);
            s3Meta.dataRows.push(sheet3Rows.length - 1);
        });

        // 4. JUMLAH ASET (Gambar 2: Abu-abu D9D9D9, Bold, Double Bottom Border, numFmt #,##0.00)
        sheet3Rows.push([
            "JUMLAH ASET",
            jumlahAset.saldo_awal,
            jumlahAset.tambah,
            jumlahAset.kurang,
            jumlahAset.akhir
        ]);
        s3Meta.jumlahAsetRows.push(sheet3Rows.length - 1);

        let koreksiHeaderTambah = 0;
        let koreksiHeaderKurang = 0;
        let koreksiHeaderSaldo = 0;
        let hibahRow = [0, 0, 0]; // [tambah, kurang, saldo]
        let extracomRow = [0, 0, 0];
        let koreksiLainRow = [0, 0, 0];
        let realisasiBelanjaAwal = jumlahAset.saldo_awal;
        let realisasiBelanjaSaldo = jumlahAset.saldo_awal;

        if (s3SyncedFromServer && cachedRmbJson.kertasKerja && cachedRmbJson.grandTotal) {
            const kk = cachedRmbJson.kertasKerja;
            const gt = cachedRmbJson.grandTotal;
            const hibahTambahVal = Number(gt.c10_dihibahkan || 0);
            const hibahKurangVal = Number(gt.c2_hibah || 0);
            const hibahNettoVal = Number(kk.koreksi_hibah || 0);
            const extracomNettoVal = Number(kk.koreksi_ekstrakom || 0);
            const korLainNettoVal = Number(kk.koreksi_lain_lain || 0);
            const korLainTambahVal = korLainNettoVal > 0 ? korLainNettoVal : 0;
            const korLainKurangVal = korLainNettoVal < 0 ? Math.abs(korLainNettoVal) : 0;

            hibahRow = [hibahTambahVal, hibahKurangVal, hibahNettoVal];
            extracomRow = [extracomNettoVal, 0, extracomNettoVal];
            koreksiLainRow = [korLainTambahVal, korLainKurangVal, korLainNettoVal];

            koreksiHeaderTambah = hibahTambahVal + extracomNettoVal + korLainTambahVal;
            koreksiHeaderKurang = hibahKurangVal + korLainKurangVal;
            koreksiHeaderSaldo = hibahNettoVal + extracomNettoVal + korLainNettoVal;

            realisasiBelanjaAwal = Number(kk.saldo_awal_belanja || 0);
            realisasiBelanjaSaldo = Number(kk.total_rekon_belanja || realisasiBelanjaAwal);
        } else {
            let totalHibahVal = 0;
            let totalExtracomVal = 0;
            let totalKoreksiLainVal = 0;

            filteredAstaps.forEach(item => {
                const val = parseFloat(item.total_realisasi_num) || parseFloat(item.total_realisasi) || 0;
                const isHibah = String(item.asal_usul || item.sumber_dana || '').toUpperCase().includes('HIBAH')
                    || (item.jenis_reklas === 'HIBAH_MASUK')
                    || (item.jenis_reklas === 'HIBAH_KELUAR')
                    || Boolean(item.is_hibah_keluar);
                const isExtracom = Boolean(item.is_extracomtable || resolveItemCategory(item) === 'EXTRACOM' || item.jenis_reklas === 'EKSTRAKOMPTABEL');
                const isOtherReklas = Boolean((item.is_reklas && !isExtracom && !isHibah)
                    || (item.jenis_reklas === 'KOREKSI_LAIN' || item.jenis_reklas === 'KOREKSI_REKENING' || item.jenis_reklas === 'KDP_TO_DEFINITIF' || item.jenis_reklas === 'DEFINITIF_TO_KDP' || item.jenis_reklas === 'KAPITALISASI_INTRAKOM' || item.jenis_reklas === 'MUTASI_EKSTERNAL'));

                if (isHibah) {
                    totalHibahVal += val;
                } else if (isExtracom) {
                    totalExtracomVal += val;
                } else if (isOtherReklas) {
                    totalKoreksiLainVal += val;
                }
            });

            if (totalExtracomVal === 0 && jumlahAset.kurang > 0 && totalKoreksiLainVal === 0 && totalHibahVal === 0) {
                totalExtracomVal = jumlahAset.kurang;
            }

            const totalKoreksiPenyeimbang = totalHibahVal + totalExtracomVal + totalKoreksiLainVal;
            koreksiHeaderTambah = totalKoreksiPenyeimbang;
            koreksiHeaderSaldo = totalKoreksiPenyeimbang;
            hibahRow = [totalHibahVal, 0, totalHibahVal];
            extracomRow = [totalExtracomVal, 0, totalExtracomVal];
            koreksiLainRow = [totalKoreksiLainVal, 0, totalKoreksiLainVal];
        }

        // 5. Bagian Koreksi Penyeimbang (Gambar 2: Header Abu-abu D9D9D9, Thin Border)
        sheet3Rows.push([
            "Koreksi Atas Aset Tetap",
            0,
            koreksiHeaderTambah,
            koreksiHeaderKurang,
            koreksiHeaderSaldo
        ]);
        s3Meta.koreksiHeaderRows.push(sheet3Rows.length - 1);

        sheet3Rows.push(["Hibah", 0, hibahRow[0], hibahRow[1], hibahRow[2]]);
        s3Meta.koreksiItemRows.push(sheet3Rows.length - 1);

        sheet3Rows.push(["Dibawah Kapitalisasi (Extra Comptable)", 0, extracomRow[0], extracomRow[1], extracomRow[2]]);
        s3Meta.koreksiItemRows.push(sheet3Rows.length - 1);

        sheet3Rows.push(["Koreksi Lain-Lain", 0, koreksiLainRow[0], koreksiLainRow[1], koreksiLainRow[2]]);
        s3Meta.koreksiItemRows.push(sheet3Rows.length - 1);

        // 6. REALISASI BELANJA MODAL (Gambar 2: Putih FFFFFF, Bold, Thin Border)
        sheet3Rows.push([
            "REALISASI BELANJA MODAL",
            totalAsetTetap.saldo_awal,
            totalAsetTetap.tambah,
            totalAsetTetap.kurang,
            totalAsetTetap.akhir
        ]);
        s3Meta.realisasiModalRows.push(sheet3Rows.length - 1);

        // 7. Perencanaan/DED/SPV/AP (Gambar 2: Abu-abu D9D9D9 Penuh, Thin Border, Kolom 4: TRUE)
        sheet3Rows.push([
            "Perencanaan/DED/SPV/AP",
            "",
            "",
            "",
            "TRUE"
        ]);
        s3Meta.perencanaanRows.push(sheet3Rows.length - 1);

        // 8. REALISASI BELANJA [TAHUN] (Gambar 2: Putih FFFFFF, Bold, Double Bottom Border)
        sheet3Rows.push([
            "REALISASI BELANJA " + yearLabel,
            realisasiBelanjaAwal,
            koreksiHeaderTambah,
            koreksiHeaderKurang,
            realisasiBelanjaSaldo
        ]);
        s3Meta.realisasiTahunRows.push(sheet3Rows.length - 1);

        // 9. KETERANGAN Narasi Reklasifikasi
        sheet3Rows.push(["", "", "", "", ""]);
        s3Meta.keteranganHeaderRow = sheet3Rows.length;
        sheet3Rows.push(["KETERANGAN :", "", "", "", ""]);

        if (reklasNotesItems.length > 0) {
            reklasNotesItems.forEach((n, idx) => {
                const it = n.item;
                const docType = (it.surat_pesanan_nomor && it.surat_pesanan_nomor !== '-') ? 'surat pesanan'
                    : ((it.kwitansi_nomor && it.kwitansi_nomor !== '-') ? 'Kwitansi'
                    : ((it.spk_nomor && it.spk_nomor !== '-') ? 'SPK'
                    : ((it.bast_dokumen_nomor && it.bast_dokumen_nomor !== '-') ? 'BAST' : 'bukti belanja')));
                const docNo = it.surat_pesanan_nomor || it.kwitansi_nomor || it.spk_nomor || it.bast_dokumen_nomor || '';
                const docDate = formatAstapDate(it.surat_pesanan_tanggal || it.kwitansi_tanggal || it.spk_tanggal || it.bast_dokumen_tanggal || '');
                const subRek = it.sub_rincian_kode || (it.kode_barang && it.kode_barang.length >= 14 ? it.kode_barang.substring(0, 14) : '1.3.2.05.02.006');
                const subNama = (it.sub_rincian_nama && it.sub_rincian_nama !== '-') ? it.sub_rincian_nama : 'ALAT RUMAH TANGGA LAINNYA (HOME USE)';
                const kdBrg = it.kode_barang || '1.3.2.05.02.06.111';
                const nmBrg = it.nama_barang || 'Barang Reklas';
                const vol = it.jumlah_volume || 1;
                const fmtNilaiText = formatRupiahReklas(n.val);

                // Susun kalimat bukti secara bersih tanpa duplikasi kata 'bukti' atau tanda '-' menggantung
                let buktiStr = "atas dasar bukti transaksi belanja";
                const hasRealDoc = docNo && docNo !== '-' && docNo !== '';
                const hasRealDate = docDate && docDate !== '-' && docDate !== '';

                if (hasRealDoc) {
                    const cleanDocLabel = (docType && docType !== 'bukti belanja') ? docType : 'dokumen';
                    buktiStr = `atas dasar bukti ${cleanDocLabel} ${docNo}`;
                    if (hasRealDate) {
                        buktiStr += ` tanggal ${docDate}`;
                    }
                } else if (hasRealDate) {
                    buktiStr = `atas dasar bukti transaksi belanja tanggal ${docDate}`;
                }

                let noteText = '';
                if (n.keterangan && String(n.keterangan).trim() !== '') {
                    noteText = `${idx + 1}. ${String(n.keterangan).trim()}`;
                } else if (n.jenis === 'KOREKSI_REKENING' || it.jenis_reklas === 'KOREKSI_REKENING') {
                    const tujuanStr = it.tujuan_kib ? ` ke ${it.tujuan_kib}` : '';
                    noteText = `${idx + 1}. Reklasifikasi dan koreksi rekening dari rekening ${subRek} ${subNama} senilai Rp ${fmtNilaiText} ${buktiStr} pada RSUD dr.H.Koesnadi${tujuanStr} berupa ${kdBrg} ${nmBrg} (${vol}) karena penyesuaian klasifikasi wujud aset / kodefikasi Simda BMD 108.`;
                } else if (n.jenis === 'KDP_TO_DEFINITIF' || it.jenis_reklas === 'KDP_TO_DEFINITIF') {
                    noteText = `${idx + 1}. Kapitalisasi KDP selesai dari rekening ${subRek} ${subNama} senilai Rp ${fmtNilaiText} ${buktiStr} pada RSUD dr.H.Koesnadi ke Aset Definitif berupa ${kdBrg} ${nmBrg} (${vol}) karena pekerjaan fisik telah selesai 100% dan terbit BAST.`;
                } else if (n.jenis === 'DEFINITIF_TO_KDP' || it.jenis_reklas === 'DEFINITIF_TO_KDP') {
                    noteText = `${idx + 1}. Reklasifikasi Aset Definitif ke KDP dari rekening ${subRek} ${subNama} senilai Rp ${fmtNilaiText} ${buktiStr} pada RSUD dr.H.Koesnadi untuk renovasi/rehabilitasi fisik bertahap.`;
                } else if (n.jenis === 'HIBAH_KELUAR' || it.jenis_reklas === 'HIBAH_KELUAR') {
                    noteText = `${idx + 1}. Hibah keluar barang milik daerah dari rekening ${subRek} ${subNama} senilai Rp ${fmtNilaiText} ${buktiStr} kepada pihak penerima hibah sesuai Berita Acara Serah Terima (BAST).`;
                } else if (n.jenis === 'HIBAH_MASUK' || it.jenis_reklas === 'HIBAH_MASUK') {
                    noteText = `${idx + 1}. Penerimaan hibah masuk barang milik daerah ke rekening ${subRek} ${subNama} senilai Rp ${fmtNilaiText} ${buktiStr} dari pihak pemberi hibah sesuai BAST.`;
                } else if (n.jenis === 'MUTASI_EKSTERNAL' || it.jenis_reklas === 'MUTASI_EKSTERNAL') {
                    noteText = `${idx + 1}. Mutasi eksternal keluar barang milik daerah dari rekening ${subRek} ${subNama} senilai Rp ${fmtNilaiText} ${buktiStr} ke ${it.opd_tujuan || 'OPD lain'} sesuai BAMB.`;
                } else if (n.jenis === 'KOREKSI_LAIN' || it.jenis_reklas === 'KOREKSI_LAIN') {
                    noteText = `${idx + 1}. Koreksi nilai aset tetap pada rekening ${subRek} ${subNama} senilai Rp ${fmtNilaiText} ${buktiStr} pada RSUD dr.H.Koesnandi berdasarkan rekomendasi audit BPK / rekonsiliasi LKD.`;
                } else {
                    noteText = `${idx + 1}. Reklasifikasi dari rekening ${subRek} ${subNama} senilai Rp ${fmtNilaiText} ${buktiStr} pada RSUD dr.H.Koesnadi ke Extracompetable berupa ${kdBrg} ${nmBrg} (${vol}) karena sesuai dengan kode rekening Simda BMD 108.`;
                }

                const curRowIdx = sheet3Rows.length;
                sheet3Rows.push([noteText, "", "", "", n.val]);
                s3Merges.push({ s: { r: curRowIdx, c: 0 }, e: { r: curRowIdx, c: 3 } });
                s3Meta.keteranganItemRows.push(curRowIdx);
            });
        } else {
            const curRowIdx = sheet3Rows.length;
            sheet3Rows.push(["Tidak ada transaksi reklasifikasi aset pada periode ini.", "", "", "", ""]);
            s3Merges.push({ s: { r: curRowIdx, c: 0 }, e: { r: curRowIdx, c: 4 } });
            s3Meta.keteranganItemRows.push(curRowIdx);
        }

        // 10. Area Tanda Tangan Resmi
        sheet3Rows.push(["", "", "", "", ""]);
        sheet3Rows.push(["", "", "", "", ""]);

        const s3SignStartRow = sheet3Rows.length;
        s3Meta.signStartRow = s3SignStartRow;

        sheet3Rows.push(["MENGETAHUI,", "", "", "Bondowoso, " + signDate, ""]);
        sheet3Rows.push(["DIREKTUR", "", "", "PENGURUS BARANG ASET TETAP", ""]);
        sheet3Rows.push(["RSUD dr. H. KOESNADI BONDOWOSO", "", "", "RSUD dr.H.KOESNADI BONDOWOSO", ""]);
        sheet3Rows.push(["", "", "", "", ""]);
        sheet3Rows.push(["", "", "", "", ""]);

        const dirNama = ppkNama && ppkNama !== '-' ? ppkNama : 'dr. YUS PRIYATNA ADRYANTO,Sp.P,FISR';
        const dirNip = ppkNip && ppkNip !== '-' ? ppkNip : '19771002 200604 1 007';
        const pengurusNama = 'BUDI HARTONO,S.Sos';
        const pengurusNip = '19760229 200801 1 010';

        const nameRowIdx = sheet3Rows.length;
        sheet3Rows.push([dirNama, "", "", pengurusNama, ""]);
        s3Meta.signBoldUnderlineRows = [nameRowIdx];

        sheet3Rows.push(["Pembina Tk.I-IV/b", "", "", "NIP. " + pengurusNip, ""]);
        sheet3Rows.push(["NIP. " + dirNip, "", "", "", ""]);

        for (let r = s3SignStartRow; r < sheet3Rows.length; r++) {
            s3Merges.push({ s: { r: r, c: 0 }, e: { r: r, c: 1 } });
            s3Merges.push({ s: { r: r, c: 3 }, e: { r: r, c: 4 } });
        }

        // Terapkan Tinggi Baris (Row Heights) Eksplisit agar teks keterangan tidak terpotong
        const s3RowHeights = [];
        for (let r = 0; r < sheet3Rows.length; r++) {
            if (r === 0 || r === 1) {
                s3RowHeights.push({ hpt: 22 });
            } else if (r === 2) {
                s3RowHeights.push({ hpt: 10 });
            } else if (r >= 3 && r <= 5) {
                s3RowHeights.push({ hpt: 21 });
            } else if (s3Meta.highlightRows && s3Meta.highlightRows.includes(r)) {
                s3RowHeights.push({ hpt: 20 });
            } else if (s3Meta.groupHeaderRows && s3Meta.groupHeaderRows.includes(r)) {
                s3RowHeights.push({ hpt: 19 });
            } else if (s3Meta.subHeaderRows && s3Meta.subHeaderRows.includes(r)) {
                s3RowHeights.push({ hpt: 19 });
            } else if (s3Meta.dataRows && s3Meta.dataRows.includes(r)) {
                s3RowHeights.push({ hpt: 18.5 });
            } else if (s3Meta.jumlahAsetRows && s3Meta.jumlahAsetRows.includes(r)) {
                s3RowHeights.push({ hpt: 21 });
            } else if (s3Meta.koreksiHeaderRows && s3Meta.koreksiHeaderRows.includes(r)) {
                s3RowHeights.push({ hpt: 20 });
            } else if (s3Meta.koreksiItemRows && s3Meta.koreksiItemRows.includes(r)) {
                s3RowHeights.push({ hpt: 18.5 });
            } else if (s3Meta.realisasiModalRows && s3Meta.realisasiModalRows.includes(r)) {
                s3RowHeights.push({ hpt: 20 });
            } else if (s3Meta.perencanaanRows && s3Meta.perencanaanRows.includes(r)) {
                s3RowHeights.push({ hpt: 19 });
            } else if (s3Meta.realisasiTahunRows && s3Meta.realisasiTahunRows.includes(r)) {
                s3RowHeights.push({ hpt: 21 });
            } else if (r === s3Meta.keteranganHeaderRow) {
                s3RowHeights.push({ hpt: 24 });
            } else if (s3Meta.keteranganItemRows && s3Meta.keteranganItemRows.includes(r)) {
                const rowData = sheet3Rows[r];
                const txt = (rowData && rowData[0]) ? String(rowData[0]) : '';
                const estLines = Math.max(2, Math.ceil(txt.length / 85));
                s3RowHeights.push({ hpt: Math.max(48, estLines * 22) });
            } else if (s3Meta.signStartRow && r >= s3Meta.signStartRow) {
                if (r === s3Meta.signStartRow + 3 || r === s3Meta.signStartRow + 4) {
                    s3RowHeights.push({ hpt: 26 });
                } else {
                    s3RowHeights.push({ hpt: 19 });
                }
            } else {
                s3RowHeights.push({ hpt: 16 });
            }
        }

        const wsSheet3 = XLSX.utils.aoa_to_sheet(sheet3Rows);
        wsSheet3['!cols'] = [
            { wch: 54 }, // URAIAN
            { wch: 20 }, // SALDO AWAL
            { wch: 18 }, // MUTASI Tambah
            { wch: 18 }, // MUTASI Kurang
            { wch: 22 }  // SALDO Per ...
        ];
        wsSheet3['!merges'] = s3Merges;
        wsSheet3['!rows'] = s3RowHeights;

        applySheet3ReklasRsdkStyling(wsSheet3, sheet3Rows.length, 5, s3Meta);

        if (filterSheet === 'all' || filterSheet === 'sheet3') {
            XLSX.utils.book_append_sheet(wb, wsSheet3, filterSheet === 'sheet3' ? "Reklas RSDK" : "3. Reklas RSDK");
        }

        // =========================================================================
        // SHEET 4: 4. RMB (excel) RSDK (REKAPITULASI MUTASI BARANG ASET TETAP)
        // FORMAT RESMI RSUD dr. H. KOESNANDI / BPK (23 KOLOM PENAMBAHAN & PENGURANGAN)
        // =========================================================================
        const astapRmbDefs = [
            // KIB A - TANAH
            { code: '1.3.1.01', group: 'Tanah', label: 'TANAH', prefix: '1.3.1' },

            // KIB B - PERALATAN DAN MESIN (19 Sub Rincian Baku)
            { code: '1.3.2.01', group: 'Peralatan dan Mesin', label: 'ALAT BESAR', prefix: '1.3.2.01' },
            { code: '1.3.2.02', group: 'Peralatan dan Mesin', label: 'ALAT ANGKUTAN', prefix: '1.3.2.02' },
            { code: '1.3.2.03', group: 'Peralatan dan Mesin', label: 'ALAT BENGKEL DAN ALAT UKUR', prefix: '1.3.2.03' },
            { code: '1.3.2.04', group: 'Peralatan dan Mesin', label: 'ALAT PERTANIAN', prefix: '1.3.2.04' },
            { code: '1.3.2.05', group: 'Peralatan dan Mesin', label: 'ALAT KANTOR DAN RUMAH TANGGA', prefix: '1.3.2.05' },
            { code: '1.3.2.06', group: 'Peralatan dan Mesin', label: 'ALAT STUDIO, KOMUNIKASI DAN PEMANCAR', prefix: '1.3.2.06' },
            { code: '1.3.2.07', group: 'Peralatan dan Mesin', label: 'ALAT KEDOKTERAN DAN KESEHATAN', prefix: '1.3.2.07' },
            { code: '1.3.2.08', group: 'Peralatan dan Mesin', label: 'ALAT LABORATORIUM', prefix: '1.3.2.08' },
            { code: '1.3.2.09', group: 'Peralatan dan Mesin', label: 'ALAT PERSENJATAAN', prefix: '1.3.2.09' },
            { code: '1.3.2.10', group: 'Peralatan dan Mesin', label: 'KOMPUTER', prefix: '1.3.2.10' },
            { code: '1.3.2.11', group: 'Peralatan dan Mesin', label: 'ALAT EKSPLORASI', prefix: '1.3.2.11' },
            { code: '1.3.2.12', group: 'Peralatan dan Mesin', label: 'ALAT PENGEBORAN', prefix: '1.3.2.12' },
            { code: '1.3.2.13', group: 'Peralatan dan Mesin', label: 'ALAT PRODUKSI, PENGOLAHAN DAN PEMURNIAN', prefix: '1.3.2.13' },
            { code: '1.3.2.14', group: 'Peralatan dan Mesin', label: 'ALAT BANTU EKSPLORASI', prefix: '1.3.2.14' },
            { code: '1.3.2.15', group: 'Peralatan dan Mesin', label: 'ALAT KESELAMATAN KERJA', prefix: '1.3.2.15' },
            { code: '1.3.2.16', group: 'Peralatan dan Mesin', label: 'ALAT PERAGA', prefix: '1.3.2.16' },
            { code: '1.3.2.17', group: 'Peralatan dan Mesin', label: 'PERALATAN PROSES/PRODUKSI', prefix: '1.3.2.17' },
            { code: '1.3.2.18', group: 'Peralatan dan Mesin', label: 'RAMBU - RAMBU', prefix: '1.3.2.18' },
            { code: '1.3.2.19', group: 'Peralatan dan Mesin', label: 'PERALATAN OLAH RAGA', prefix: '1.3.2.19' },

            // KIB C - GEDUNG DAN BANGUNAN (4 Sub Rincian Baku)
            { code: '1.3.3.01', group: 'Gedung dan Bangunan', label: 'BANGUNAN GEDUNG', prefix: '1.3.3.01' },
            { code: '1.3.3.02', group: 'Gedung dan Bangunan', label: 'MONUMEN', prefix: '1.3.3.02' },
            { code: '1.3.3.03', group: 'Gedung dan Bangunan', label: 'BANGUNAN MENARA', prefix: '1.3.3.03' },
            { code: '1.3.3.04', group: 'Gedung dan Bangunan', label: 'TUGU TITIK KONTROL/PASTI', prefix: '1.3.3.04' },

            // KIB D - JALAN, JARINGAN DAN IRIGASI (4 Sub Rincian Baku)
            { code: '1.3.4.01', group: 'Jalan, Jaringan dan Irigasi', label: 'JALAN DAN JEMBATAN', prefix: '1.3.4.01' },
            { code: '1.3.4.02', group: 'Jalan, Jaringan dan Irigasi', label: 'BANGUNAN AIR', prefix: '1.3.4.02' },
            { code: '1.3.4.03', group: 'Jalan, Jaringan dan Irigasi', label: 'INSTALASI', prefix: '1.3.4.03' },
            { code: '1.3.4.04', group: 'Jalan, Jaringan dan Irigasi', label: 'JARINGAN', prefix: '1.3.4.04' },

            // KIB E - ASET TETAP LAINNYA (7 Sub Rincian Baku)
            { code: '1.3.5.01', group: 'Aset Tetap Lainnya', label: 'BAHAN PERPUSTAKAAN', prefix: '1.3.5.01' },
            { code: '1.3.5.02', group: 'Aset Tetap Lainnya', label: 'BARANG BERCORAK KESENIAN/KEBUDAYAAN/OLAHRAGA', prefix: '1.3.5.02' },
            { code: '1.3.5.03', group: 'Aset Tetap Lainnya', label: 'HEWAN', prefix: '1.3.5.03' },
            { code: '1.3.5.04', group: 'Aset Tetap Lainnya', label: 'BIOTA PERAIRAN', prefix: '1.3.5.04' },
            { code: '1.3.5.05', group: 'Aset Tetap Lainnya', label: 'TANAMAN', prefix: '1.3.5.05' },
            { code: '1.3.5.06', group: 'Aset Tetap Lainnya', label: 'ASET TETAP LAINNYA', prefix: '1.3.5.06' },
            { code: '1.3.5.07', group: 'Aset Tetap Lainnya', label: 'ASET TETAP DALAM RENOVASI', prefix: '1.3.5.07' },

            // KIB F - KONSTRUKSI DALAM PENGERJAAN (1 Sub Rincian Baku)
            { code: '1.3.6.01', group: 'Konstruksi Dalam Pengerjaan', label: 'KONSTRUKSI DALAM PENGERJAAN', prefix: '1.3.6' }
        ];

        const rmbGroups = [
            {
                name: 'Tanah',
                codes: ['1.3.1.01']
            },
            {
                name: 'Peralatan dan Mesin',
                codes: [
                    '1.3.2.01', '1.3.2.02', '1.3.2.03', '1.3.2.04', '1.3.2.05',
                    '1.3.2.06', '1.3.2.07', '1.3.2.08', '1.3.2.09', '1.3.2.10',
                    '1.3.2.11', '1.3.2.12', '1.3.2.13', '1.3.2.14', '1.3.2.15',
                    '1.3.2.16', '1.3.2.17', '1.3.2.18', '1.3.2.19'
                ]
            },
            {
                name: 'Gedung dan Bangunan',
                codes: ['1.3.3.01', '1.3.3.02', '1.3.3.03', '1.3.3.04']
            },
            {
                name: 'Jalan, Jaringan dan Irigasi',
                codes: ['1.3.4.01', '1.3.4.02', '1.3.4.03', '1.3.4.04']
            },
            {
                name: 'Aset Tetap Lainnya',
                codes: ['1.3.5.01', '1.3.5.02', '1.3.5.03', '1.3.5.04', '1.3.5.05', '1.3.5.06', '1.3.5.07']
            },
            {
                name: 'Konstruksi Dalam Pengerjaan',
                codes: ['1.3.6.01']
            }
        ];

        function resolveRmbCode(item) {
            if (!item) return null;
            const code = String(item.kode_barang || item.sub_rincian_kode || item.jenis_aset_kode || '').trim();
            const cat = String(item.category || resolveItemCategory(item) || '').toUpperCase();
            const nama = String(item.sub_rincian_nama || item.nama_barang || '').toUpperCase();

            if (code) {
                const found = astapRmbDefs.find(d => code.startsWith(d.prefix));
                if (found) return found.code;
            }
            if (cat === 'KIB A') return '1.3.1.01';
            if (cat === 'KIB B') {
                const found = astapRmbDefs.filter(d => d.group === 'Peralatan dan Mesin').find(d => nama.includes(d.label));
                return found ? found.code : '1.3.2.05';
            }
            if (cat === 'KIB C') return '1.3.3.01';
            if (cat === 'KIB D') return '1.3.4.01';
            if (cat === 'KIB E') return '1.3.5.01';
            if (cat === 'KIB F') return '1.3.6.01';
            return null; // Aset non-Aset Tetap (ATB / Kemitraan / Lain-Lain) tidak dimasukkan ke baris RMB
        }

        // Struktur penampung 22 kolom data per sub-rincian (disinkronkan dengan RmbController)
        const rmbVals = {};
        astapRmbDefs.forEach(d => {
            rmbVals[d.code] = {
                c1_saldo_awal: 0,
                c2_belanja_modal: 0,
                c3_hibah: 0,
                c4_belanja_barang: 0,
                c5_mutasi_tambah: 0,
                c6_koreksi_rek_tambah: 0,
                c7_koreksi_lkd_tambah: 0,
                c8_koreksi_manset_tambah: 0,
                c9_kdp_tambah: 0,
                c10_total_tambah: 0,
                c11_sk_penghapusan: 0,
                c12_dihibahkan: 0,
                c13_mutasi_kurang: 0,
                c14_kapitalisasi_kurang: 0,
                c15_direklas_aset_lain: 0,
                c16_hilang: 0,
                c17_koreksi_kurang: 0,
                c18_koreksi_lkd_kurang: 0,
                c19_koreksi_manset_kurang: 0,
                c20_kdp_kurang: 0,
                c21_total_kurang: 0,
                c22_total_akhir: 0
            };
        });

        let rmbSyncedFromServer = false;
        if ((filterSheet === 'all' || filterSheet === 'sheet4') && cachedRmbJson && cachedRmbJson.rows) {
            Object.entries(cachedRmbJson.rows).forEach(([code, src]) => {
                if (!rmbVals[code] || !src) return;
                rmbVals[code].c1_saldo_awal = Number(src.saldo_awal || 0);
                rmbVals[code].c2_belanja_modal = Number(src.c1_belanja_modal || 0);
                rmbVals[code].c3_hibah = Number(src.c2_hibah || 0);
                rmbVals[code].c4_belanja_barang = Number(src.c3_belanja_barang || 0);
                rmbVals[code].c5_mutasi_tambah = Number(src.c4_mutasi_tambah || 0);
                rmbVals[code].c6_koreksi_rek_tambah = Number(src.c5_koreksi_rek_tambah || 0);
                rmbVals[code].c7_koreksi_lkd_tambah = Number(src.c6_koreksi_lkd_tambah || 0);
                rmbVals[code].c8_koreksi_manset_tambah = Number(src.c7_koreksi_manset_tambah || 0);
                rmbVals[code].c9_kdp_tambah = Number(src.c8_kdp_tambah || 0);
                rmbVals[code].c10_total_tambah = Number(src.total_penambahan || 0);
                rmbVals[code].c11_sk_penghapusan = Number(src.c9_sk_penghapusan || 0);
                rmbVals[code].c12_dihibahkan = Number(src.c10_dihibahkan || 0);
                rmbVals[code].c13_mutasi_kurang = Number(src.c11_mutasi_kurang || 0);
                rmbVals[code].c14_kapitalisasi_kurang = Number(src.c12_kapitalisasi_kurang || 0);
                rmbVals[code].c15_direklas_aset_lain = Number(src.c13_direklas_aset_lain || 0);
                rmbVals[code].c16_hilang = Number(src.c14_hilang || 0);
                rmbVals[code].c17_koreksi_kurang = Number(src.c15_koreksi_kurang || 0);
                rmbVals[code].c18_koreksi_lkd_kurang = Number(src.c16_koreksi_lkd_kurang || 0);
                rmbVals[code].c19_koreksi_manset_kurang = Number(src.c17_koreksi_manset_kurang || 0);
                rmbVals[code].c20_kdp_kurang = Number(src.c18_kdp_kurang || 0);
                rmbVals[code].c21_total_kurang = Number(src.total_pengurangan || 0);
                rmbVals[code].c22_total_akhir = Number(src.saldo_akhir || 0);
            });
            rmbSyncedFromServer = true;
        }

        if (!rmbSyncedFromServer && (filterSheet === 'all' || filterSheet === 'sheet4')) {
            // Fallback offline: hitung dari filteredAstaps (tanpa Recycle Bin dan tanpa kemitraan 1.5.2)
            filteredAstaps.forEach(item => {
                if (item.sumber_dana === 'kemitraan') return;
                const code = resolveRmbCode(item);
                if (!code || !rmbVals[code]) return;

                const val = parseFloat(item.total_realisasi_num) || parseFloat(item.total_realisasi) || 0;
                const isExtracom = Boolean(item.is_extracomtable || resolveItemCategory(item) === 'EXTRACOM');

                if (item.sumber_dana === 'hibah') {
                    rmbVals[code].c3_hibah += val;
                } else if (item.sumber_dana === 'belanja_barang' || (item.jenis_pengadaan && item.jenis_pengadaan.includes('barang'))) {
                    rmbVals[code].c4_belanja_barang += val;
                } else if (['mutasi_eksternal', 'pelimpahan_skpd', 'mutasi_masuk', 'mutasi'].includes(item.sumber_dana) || item.jenis_pengadaan === 'mutasi_masuk') {
                    rmbVals[code].c5_mutasi_tambah += val;
                } else {
                    rmbVals[code].c2_belanja_modal += val;
                }

                if (item.is_reklas) {
                    const reklasVal = parseFloat(item.nilai_reklas) || val;
                    if (item.jenis_reklas === 'EKSTRAKOMPTABEL') {
                        rmbVals[code].c14_kapitalisasi_kurang += reklasVal;
                    } else if (item.jenis_reklas === 'KAPITALISASI_INTRAKOM') {
                        rmbVals[code].c4_belanja_barang += reklasVal;
                    } else if (item.jenis_reklas === 'HIBAH_KELUAR') {
                        rmbVals[code].c12_dihibahkan += reklasVal;
                    } else if (item.jenis_reklas === 'MUTASI_EKSTERNAL') {
                        rmbVals[code].c13_mutasi_kurang += reklasVal;
                    } else if (item.jenis_reklas === 'ASET_LAIN_LAIN') {
                        rmbVals[code].c15_direklas_aset_lain += reklasVal;
                    }
                } else if (isExtracom) {
                    rmbVals[code].c14_kapitalisasi_kurang += val;
                }
            });

            astapRmbDefs.forEach(d => {
                const v = rmbVals[d.code];
                v.c10_total_tambah = v.c2_belanja_modal + v.c3_hibah + v.c4_belanja_barang + v.c5_mutasi_tambah +
                                     v.c6_koreksi_rek_tambah + v.c7_koreksi_lkd_tambah + v.c8_koreksi_manset_tambah + v.c9_kdp_tambah;
                v.c21_total_kurang = v.c11_sk_penghapusan + v.c12_dihibahkan + v.c13_mutasi_kurang + v.c14_kapitalisasi_kurang +
                                     v.c15_direklas_aset_lain + v.c16_hilang + v.c17_koreksi_kurang + v.c18_koreksi_lkd_kurang +
                                     v.c19_koreksi_manset_kurang + v.c20_kdp_kurang;
                v.c22_total_akhir = v.c1_saldo_awal + v.c10_total_tambah - v.c21_total_kurang;
            });
        }

        // 5. Agregasi per Kelompok KIB
        function makeEmptyCols() {
            return {
                c1: 0, c2: 0, c3: 0, c4: 0, c5: 0, c6: 0, c7: 0, c8: 0, c9: 0, c10: 0,
                c11: 0, c12: 0, c13: 0, c14: 0, c15: 0, c16: 0, c17: 0, c18: 0, c19: 0, c20: 0,
                c21: 0, c22: 0
            };
        }

        const rmbGroupSums = {};
        rmbGroups.forEach(grp => {
            rmbGroupSums[grp.name] = makeEmptyCols();
            grp.codes.forEach(code => {
                const v = rmbVals[code];
                if (v) {
                    rmbGroupSums[grp.name].c1 += v.c1_saldo_awal;
                    rmbGroupSums[grp.name].c2 += v.c2_belanja_modal;
                    rmbGroupSums[grp.name].c3 += v.c3_hibah;
                    rmbGroupSums[grp.name].c4 += v.c4_belanja_barang;
                    rmbGroupSums[grp.name].c5 += v.c5_mutasi_tambah;
                    rmbGroupSums[grp.name].c6 += v.c6_koreksi_rek_tambah;
                    rmbGroupSums[grp.name].c7 += v.c7_koreksi_lkd_tambah;
                    rmbGroupSums[grp.name].c8 += v.c8_koreksi_manset_tambah;
                    rmbGroupSums[grp.name].c9 += v.c9_kdp_tambah;
                    rmbGroupSums[grp.name].c10 += v.c10_total_tambah;
                    rmbGroupSums[grp.name].c11 += v.c11_sk_penghapusan;
                    rmbGroupSums[grp.name].c12 += v.c12_dihibahkan;
                    rmbGroupSums[grp.name].c13 += v.c13_mutasi_kurang;
                    rmbGroupSums[grp.name].c14 += v.c14_kapitalisasi_kurang;
                    rmbGroupSums[grp.name].c15 += v.c15_direklas_aset_lain;
                    rmbGroupSums[grp.name].c16 += v.c16_hilang;
                    rmbGroupSums[grp.name].c17 += v.c17_koreksi_kurang;
                    rmbGroupSums[grp.name].c18 += v.c18_koreksi_lkd_kurang;
                    rmbGroupSums[grp.name].c19 += v.c19_koreksi_manset_kurang;
                    rmbGroupSums[grp.name].c20 += v.c20_kdp_kurang;
                    rmbGroupSums[grp.name].c21 += v.c21_total_kurang;
                    rmbGroupSums[grp.name].c22 += v.c22_total_akhir;
                }
            });
        });

        // Grand Total Seluruh Aset Tetap
        const rmbTotalAsetTetap = makeEmptyCols();
        rmbGroups.forEach(grp => {
            const s = rmbGroupSums[grp.name];
            for (let i = 1; i <= 22; i++) {
                rmbTotalAsetTetap['c' + i] += s['c' + i];
            }
        });

        // Header Label Tanggal Dinamis
        const prevYear = parseInt(yearLabel) - 1;
        const saldoAwalHeader = "Audited " + prevYear + " / Saldo\nPer 31 Desember " + prevYear;

        let saldoAkhirDateStr = "31 DESEMBER " + yearLabel;
        const s4TwKey = String(filterTw || '').replace(/[\s_]/g, '').toUpperCase();
        if (s4TwKey === 'TWI' || s4TwKey === 'TW1') saldoAkhirDateStr = "31 MARET " + yearLabel;
        else if (s4TwKey === 'TWII' || s4TwKey === 'TW2') saldoAkhirDateStr = "30 JUNI " + yearLabel;
        else if (s4TwKey === 'TWIII' || s4TwKey === 'TW3') saldoAkhirDateStr = "30 SEPTEMBER " + yearLabel;
        else if (s4TwKey === 'TWIV' || s4TwKey === 'TW4') saldoAkhirDateStr = "31 DESEMBER " + yearLabel;
        const saldoAkhirHeader = "TOTAL ASET TETAP\nPER " + saldoAkhirDateStr;

        // Bangun Baris Sheet 4 RMB
        let sheet4Rows = [
            ["PEMERINTAH KABUPATEN BONDOWOSO"],
            ["RUMAH SAKIT UMUM DAERAH dr. H. KOESNANDI"],
            ["REKAPITULASI MUTASI BARANG (RMB) ASET TETAP TAHUN ANGGARAN " + yearLabel],
            ["PERIODE: " + bannerTw],
            [""],
            // Row 5: Superheader
            [
                "REKENING",
                saldoAwalHeader,
                "PENAMBAHAN", "", "", "", "", "", "", "", "",
                "PENGURANGAN", "", "", "", "", "", "", "", "", "", "",
                saldoAkhirHeader
            ],
            // Row 6: Subheader
            [
                "",
                "",
                "BELANJA MODAL",
                "HIBAH",
                "BELANJA BARANG",
                "MUTASI (+)",
                "KOREKSI REKENING",
                "KOREKSI LKD",
                "KOREKSI MANSET",
                "KDP",
                "TOTAL",
                "SK PENGHAPUSAN",
                "DIHIBAHKAN",
                "MUTASI (-)",
                "KAPITALISASI (-)",
                "DIREKLAS KE ASET LAIN",
                "HILANG",
                "KOREKSI (-)",
                "KOREKSI LKD",
                "KOREKSI MANSET",
                "KDP",
                "TOTAL",
                ""
            ],
            // Row 7: Penomoran Kolom Pink
            [
                "",
                "1",
                "2",
                "3",
                "4",
                "5",
                "6",
                "7",
                "8",
                "9",
                "10 =\n2+3+4+5+6+7+8+9",
                "11",
                "12",
                "13",
                "14",
                "15",
                "16",
                "17",
                "18",
                "19",
                "20",
                "21 =\n11+12+13+14+15+16+17+18+19+20",
                "22 = 1 + 10 - 21"
            ]
        ];

        const s4Meta = {
            asetTetapRow: sheet4Rows.length, // Row 8
            groupHeaderRows: [],
            subRincianRows: [],
            jumlahAsetTetapRow: -1,
            signStartRow: -1,
            signBoldUnderlineRows: []
        };

        // Row 8: ASET TETAP (Baris Induk Pertama - Biru Muda #D9E1F2)
        sheet4Rows.push([
            "ASET TETAP",
            rmbTotalAsetTetap.c1,
            rmbTotalAsetTetap.c2,
            rmbTotalAsetTetap.c3,
            rmbTotalAsetTetap.c4,
            rmbTotalAsetTetap.c5,
            rmbTotalAsetTetap.c6,
            rmbTotalAsetTetap.c7,
            rmbTotalAsetTetap.c8,
            rmbTotalAsetTetap.c9,
            rmbTotalAsetTetap.c10,
            rmbTotalAsetTetap.c11,
            rmbTotalAsetTetap.c12,
            rmbTotalAsetTetap.c13,
            rmbTotalAsetTetap.c14,
            rmbTotalAsetTetap.c15,
            rmbTotalAsetTetap.c16,
            rmbTotalAsetTetap.c17,
            rmbTotalAsetTetap.c18,
            rmbTotalAsetTetap.c19,
            rmbTotalAsetTetap.c20,
            rmbTotalAsetTetap.c21,
            rmbTotalAsetTetap.c22
        ]);

        // 6 Kelompok KIB & 36 Sub-Rincian (Hanya Aset Tetap, Tanpa Aset Lain-Lain sesuai instruksi)
        rmbGroups.forEach(grp => {
            const s = rmbGroupSums[grp.name];
            s4Meta.groupHeaderRows.push(sheet4Rows.length);
            sheet4Rows.push([
                grp.name,
                s.c1, s.c2, s.c3, s.c4, s.c5, s.c6, s.c7, s.c8, s.c9, s.c10,
                s.c11, s.c12, s.c13, s.c14, s.c15, s.c16, s.c17, s.c18, s.c19, s.c20,
                s.c21, s.c22
            ]);

            grp.codes.forEach(code => {
                const d = astapRmbDefs.find(def => def.code === code);
                const v = rmbVals[code];
                if (d && v) {
                    s4Meta.subRincianRows.push(sheet4Rows.length);
                    sheet4Rows.push([
                        "  " + d.label,
                        v.c1_saldo_awal,
                        v.c2_belanja_modal,
                        v.c3_hibah,
                        v.c4_belanja_barang,
                        v.c5_mutasi_tambah,
                        v.c6_koreksi_rek_tambah,
                        v.c7_koreksi_lkd_tambah,
                        v.c8_koreksi_manset_tambah,
                        v.c9_kdp_tambah,
                        v.c10_total_tambah,
                        v.c11_sk_penghapusan,
                        v.c12_dihibahkan,
                        v.c13_mutasi_kurang,
                        v.c14_kapitalisasi_kurang,
                        v.c15_direklas_aset_lain,
                        v.c16_hilang,
                        v.c17_koreksi_kurang,
                        v.c18_koreksi_lkd_kurang,
                        v.c19_koreksi_manset_kurang,
                        v.c20_kdp_kurang,
                        v.c21_total_kurang,
                        v.c22_total_akhir
                    ]);
                }
            });
        });

        // Baris Grand Total: JUMLAH ASET TETAP (Double Bottom Border)
        s4Meta.jumlahAsetTetapRow = sheet4Rows.length;
        sheet4Rows.push([
            "JUMLAH ASET TETAP",
            rmbTotalAsetTetap.c1,
            rmbTotalAsetTetap.c2,
            rmbTotalAsetTetap.c3,
            rmbTotalAsetTetap.c4,
            rmbTotalAsetTetap.c5,
            rmbTotalAsetTetap.c6,
            rmbTotalAsetTetap.c7,
            rmbTotalAsetTetap.c8,
            rmbTotalAsetTetap.c9,
            rmbTotalAsetTetap.c10,
            rmbTotalAsetTetap.c11,
            rmbTotalAsetTetap.c12,
            rmbTotalAsetTetap.c13,
            rmbTotalAsetTetap.c14,
            rmbTotalAsetTetap.c15,
            rmbTotalAsetTetap.c16,
            rmbTotalAsetTetap.c17,
            rmbTotalAsetTetap.c18,
            rmbTotalAsetTetap.c19,
            rmbTotalAsetTetap.c20,
            rmbTotalAsetTetap.c21,
            rmbTotalAsetTetap.c22
        ]);

        // Tanda Tangan Sheet 4 (Format Baku RSUD dr. H. Koesnandi)
        s4Meta.signStartRow = sheet4Rows.length;
        s4Meta.signBoldUnderlineRows = [s4Meta.signStartRow + 6];
        const s4SignRows = buildKibSignatureRows(23, 16, ppkNama, ppkNip, signDate, 1);
        s4SignRows.forEach(r => sheet4Rows.push(r));

        const wsSheet4 = XLSX.utils.aoa_to_sheet(sheet4Rows);
        wsSheet4['!cols'] = [
            { wch: 44 }, // Col 0: REKENING
            { wch: 24 }, // Col 1: Audited 2025 / Saldo Per 31 Desember
            { wch: 18 }, // Col 2: BELANJA MODAL
            { wch: 16 }, // Col 3: HIBAH
            { wch: 18 }, // Col 4: BELANJA BARANG
            { wch: 16 }, // Col 5: MUTASI (+)
            { wch: 18 }, // Col 6: KOREKSI REKENING
            { wch: 16 }, // Col 7: KOREKSI LKD
            { wch: 16 }, // Col 8: KOREKSI MANSET
            { wch: 16 }, // Col 9: KDP
            { wch: 24 }, // Col 10: TOTAL (PENAMBAHAN)
            { wch: 18 }, // Col 11: SK PENGHAPUSAN
            { wch: 16 }, // Col 12: DIHIBAHKAN
            { wch: 16 }, // Col 13: MUTASI (-)
            { wch: 18 }, // Col 14: KAPITALISASI (-)
            { wch: 22 }, // Col 15: DIREKLAS KE ASET LAIN
            { wch: 16 }, // Col 16: HILANG
            { wch: 18 }, // Col 17: KOREKSI (-)
            { wch: 16 }, // Col 18: KOREKSI LKD
            { wch: 16 }, // Col 19: KOREKSI MANSET
            { wch: 16 }, // Col 20: KDP
            { wch: 32 }, // Col 21: TOTAL (PENGURANGAN)
            { wch: 24 }  // Col 22: TOTAL ASET TETAP PER ...
        ];

        const s4RowHeights = [
            { hpt: 20 }, // 0
            { hpt: 22 }, // 1
            { hpt: 22 }, // 2
            { hpt: 20 }, // 3
            { hpt: 12 }, // 4
            { hpt: 26 }, // 5: Superheader
            { hpt: 30 }, // 6: Subheader
            { hpt: 34 }  // 7: Baris Angka Pink (Rumus TOTAL terlihat penuh)
        ];
        for (let rIdx = 8; rIdx < sheet4Rows.length; rIdx++) {
            if (rIdx === s4Meta.asetTetapRow) s4RowHeights.push({ hpt: 22 });
            else if (s4Meta.groupHeaderRows.includes(rIdx)) s4RowHeights.push({ hpt: 20 });
            else if (rIdx === s4Meta.jumlahAsetTetapRow) s4RowHeights.push({ hpt: 24 });
            else if (rIdx >= s4Meta.signStartRow) s4RowHeights.push({ hpt: 20 });
            else s4RowHeights.push({ hpt: 18 });
        }

        const s4Merges = [
            // Banner Judul
            { s: { r: 0, c: 0 }, e: { r: 0, c: 22 } },
            { s: { r: 1, c: 0 }, e: { r: 1, c: 22 } },
            { s: { r: 2, c: 0 }, e: { r: 2, c: 22 } },
            { s: { r: 3, c: 0 }, e: { r: 3, c: 22 } },

            // Header Tabel
            { s: { r: 5, c: 0 }, e: { r: 6, c: 0 } },   // Col 0: REKENING
            { s: { r: 5, c: 1 }, e: { r: 6, c: 1 } },   // Col 1: Audited / Saldo Awal
            { s: { r: 5, c: 2 }, e: { r: 5, c: 10 } },  // Col 2-10: PENAMBAHAN
            { s: { r: 5, c: 11 }, e: { r: 5, c: 21 } }, // Col 11-21: PENGURANGAN
            { s: { r: 5, c: 22 }, e: { r: 6, c: 22 } }, // Col 22: TOTAL ASET TETAP PER ...

            // Tanda Tangan: Col 1-5 kiri (Direktur), Col 16-21 kanan (Pengurus Barang Aset Tetap)
            ...getKibSignatureMerges(s4Meta.signStartRow, 23, 16, 1, 5, 21)
        ];

        wsSheet4['!merges'] = s4Merges;
        wsSheet4['!rows'] = s4RowHeights;
        wsSheet4['!views'] = [{ showGridLines: true }];

        applyRmbSheetStyling(wsSheet4, sheet4Rows.length, 23, s4Meta);

        if (filterSheet === 'all' || filterSheet === 'sheet4') {
            XLSX.utils.book_append_sheet(wb, wsSheet4, filterSheet === 'sheet4' ? "RMB (excel) RSDK" : "4. RMB (excel) RSDK");
        }

        // Pastikan ada lembar sheet yang dimasukkan ke workbook
        if (!wb.SheetNames || wb.SheetNames.length === 0) {
            alert('⚠️ Tidak ada lembar sheet yang dipilih atau data tidak ditemukan.');
            isExportingRekapTriwulan = false;
            return;
        }

        // DOWNLOAD FILE EXCEL SESUAI PILIHAN SHEET REKAPITULASI
        let sheetSlug = 'PAKET_4_SHEET';
        if (filterSheet === 'sheet1') sheetSlug = 'DAFTAR_AT';
        else if (filterSheet === 'sheet2') sheetSlug = 'PENGURANGAN_AT';
        else if (filterSheet === 'sheet3') sheetSlug = 'REKLAS';
        else if (filterSheet === 'sheet4') sheetSlug = 'RMB';

        const twSlug = filterTw === 'all' ? 'TAHUNAN' : filterTw.replace(/[\s_]/g, '');
        const fileName = "LAPORAN_REKAP_TRIWULAN_" + sheetSlug + "_RSDK_" + yearLabel + "_" + twSlug + ".xlsx";
        XLSX.writeFile(wb, fileName);
        } finally {
            setTimeout(() => { isExportingRekapTriwulan = false; }, 1000);
        }
    }

    // =========================================================================
    // MODUL EKSPOR EXCEL BUKU INDUK ASET KEMITRAAN (AKUN 1.5.2) - MULTI-SHEET
    // =========================================================================
    let isExportingKemitraan = false;

    function normalizeSkemaKemitraan(raw) {
        if (!raw) return 'sewa';
        const s = String(raw).toUpperCase().trim();
        if (s.includes('SEWA')) return 'sewa';
        if (s.includes('KSP') || s.includes('PEMANFAATAN')) return 'ksp';
        if (s.includes('BGS') || s.includes('BSG') || s.includes('BANGUN')) return 'bgs_bsg';
        if (s.includes('KSO') || s.includes('KSPI') || s.includes('INFRASTRUKTUR') || s.includes('OPERASIONAL')) return 'kso';
        return 'kso';
    }

    function getSkemaLabelKemitraan(skemaKey) {
        if (skemaKey === 'sewa') return 'SEWA (1.5.2.01.01.01)';
        if (skemaKey === 'ksp') return 'KERJA SAMA PEMANFAATAN / KSP (1.5.2.01.01.02)';
        if (skemaKey === 'bgs_bsg') return 'BANGUN GUNA SERAH / BSG (1.5.2.01.01.03)';
        if (skemaKey === 'kso') return 'KERJA SAMA PENYEDIAAN INFRASTRUKTUR / KSO (1.5.2.01.01.04)';
        return 'SEMUA SKEMA KEMITRAAN (AKUN 1.5.2)';
    }

    function exportKemitraanToExcel(params = {}) {
        if (isExportingKemitraan) return;
        isExportingKemitraan = true;

        if (typeof XLSX === 'undefined') {
            alert('⚠️ Pustaka Excel sedang dimuat, silakan coba 1 detik lagi...');
            isExportingKemitraan = false;
            return;
        }

        const rawAstaps = window.__simatAstaps || [];
        const wb = XLSX.utils.book_new();

        const filterYear = params.year || 'all';
        const filterTw   = params.triwulan || 'all';
        const filterSkema= params.skema || 'all';
        const filterCat  = params.category || 'all';

        const isTwMatch = (itemTw, targetTw) => {
            if (targetTw === 'all') return true;
            const targetKey = targetTw.replace(/[\s_]/g, '').toUpperCase();
            const curTw = (itemTw || 'TWI').replace(/[\s_]/g, '').toUpperCase();
            return (curTw === targetKey) ||
                   (targetKey === 'TWI' && curTw === 'TW1') || (targetKey === 'TW1' && curTw === 'TWI') ||
                   (targetKey === 'TWII' && curTw === 'TW2') || (targetKey === 'TW2' && curTw === 'TWII') ||
                   (targetKey === 'TWIII' && curTw === 'TW3') || (targetKey === 'TW3' && curTw === 'TWIII') ||
                   (targetKey === 'TWIV' && curTw === 'TW4') || (targetKey === 'TW4' && curTw === 'TWIV');
        };

        // Filter data khusus kemitraan
        let filteredKemitraans = rawAstaps.filter(item => {
            const isKemitraan = item.sumber_dana === 'kemitraan' || !!item.kemitraan;
            if (!isKemitraan) return false;

            const itemYear = (item.kemitraan && item.kemitraan.tahun) || item.tahun_perolehan;
            const matchYear = filterYear === 'all' || String(itemYear) === String(filterYear);

            const itemTw = (item.kemitraan && item.kemitraan.triwulan) || item.triwulan || 'TWI';
            const matchTw = isTwMatch(itemTw, filterTw);

            let matchSkema = true;
            if (filterSkema !== 'all') {
                const rawSkema = (item.kemitraan && item.kemitraan.skema_kemitraan) 
                    || (item.spesifikasi_json && item.spesifikasi_json.skema_kemitraan) 
                    || '';
                matchSkema = normalizeSkemaKemitraan(rawSkema) === filterSkema;
            }

            let matchCat = true;
            if (filterCat !== 'all' && filterCat !== 'REKAP') {
                const spec = getSafeSpec(item);
                const isItemExtracom = !!item.is_extracomtable || 
                                       (item.category && item.category.toUpperCase() === 'EXTRACOM') || 
                                       (spec && spec.is_extracomtable) ||
                                       (Array.isArray(spec.mesin_items) && spec.mesin_items.some(m => !!m.is_extracom)) ||
                                       (Array.isArray(spec.lainnya_items) && spec.lainnya_items.some(l => !!l.is_extracom));
                if (filterCat === 'EXTRACOM') {
                    matchCat = isItemExtracom;
                } else {
                    if (isItemExtracom) {
                        matchCat = false;
                    } else {
                        const itemCat = typeof resolveItemCategory === 'function' ? resolveItemCategory(item) : item.category;
                        matchCat = (itemCat === filterCat);
                    }
                }
            }

            return matchYear && matchTw && matchSkema && matchCat;
        });

        // Pengelompokan Data per Kategori KIB Kemitraan (Khusus Akun 1.5.2: KIB A s/d E & EXTRACOM)
        const categories = {
            'KIB A': [],
            'KIB B': [],
            'KIB C': [],
            'KIB D': [],
            'KIB E': [],
            'EXTRACOM': []
        };

        filteredKemitraans.forEach(item => {
            const spec = getSafeSpec(item);
            const isItemExtracom = !!item.is_extracomtable || 
                                   (item.category && item.category.toUpperCase() === 'EXTRACOM') || 
                                   (spec && spec.is_extracomtable) ||
                                   (Array.isArray(spec.mesin_items) && spec.mesin_items.some(m => !!m.is_extracom)) ||
                                   (Array.isArray(spec.lainnya_items) && spec.lainnya_items.some(l => !!l.is_extracom));

            if (isItemExtracom) {
                categories['EXTRACOM'].push(item);
            } else {
                const cat = typeof resolveItemCategory === 'function' ? resolveItemCategory(item) : (item.category || 'KIB B');
                if (categories[cat]) {
                    categories[cat].push(item);
                } else {
                    categories['KIB B'].push(item);
                }
            }
        });

        // Label Dinamis
        let twLabel = "KESELURUHAN (TAHUNAN)";
        if (filterTw === 'TW I' || filterTw === 'TW1') twLabel = "TRIWULAN I (JANUARI - MARET)";
        else if (filterTw === 'TW II' || filterTw === 'TW2') twLabel = "TRIWULAN II (APRIL - JUNI)";
        else if (filterTw === 'TW III' || filterTw === 'TW3') twLabel = "TRIWULAN III (JULI - SEPTEMBER)";
        else if (filterTw === 'TW IV' || filterTw === 'TW4') twLabel = "TRIWULAN IV (OKTOBER - DESEMBER)";

        const yearLabel = filterYear === 'all' ? (new Date().getFullYear()) : filterYear;
        const skemaLabel = getSkemaLabelKemitraan(filterSkema);
        const signDate = typeof getReportSignDate === 'function' ? getReportSignDate(filterTw, filterYear) : (new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }));

        let sampleMitra = '';
        for (const it of filteredKemitraans) {
            const m = (it.kemitraan && it.kemitraan.mitra_nama) || (it.spesifikasi_json && it.spesifikasi_json.mitra_nama);
            if (m && m !== '-' && m !== 'Mitra Pihak Ketiga') {
                sampleMitra = m;
                break;
            }
        }

        function buildKemitraanSignRows(numCols, rightStartCol, leftStartCol = 1) {
            const today = signDate || (new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }));
            const mTitle = sampleMitra ? sampleMitra : 'MITRA / REKANAN KERJA SAMA';

            function makeRow(leftVal, rightVal) {
                const row = Array(numCols).fill('');
                row[leftStartCol]  = leftVal;
                row[rightStartCol] = rightVal;
                return row;
            }

            return [
                Array(numCols).fill(''),
                makeRow('MENGETAHUI,',                      'Bondowoso, ' + today),
                makeRow('PENGURUS BARANG PENGGUNA',         'PIHAK KETIGA / REKANAN'),
                makeRow('RSUD dr. H. KOESNANDI BONDOWOSO',  mTitle),
                Array(numCols).fill(''),
                Array(numCols).fill(''),
                makeRow('BUDI HARTONO, S.Sos',              '( .................................................. )'),
                makeRow('NIP. 19760229 200801 1 010',       'Direktur / Pimpinan Rekanan'),
                Array(numCols).fill('')
            ];
        }

        function getKemitraanCatSummary(kibKey) {
            const items = categories[kibKey] || [];
            let totalVal = 0;
            let totalUnits = 0;

            items.forEach(it => {
                const val = (it.kemitraan && typeof it.kemitraan.nilai_aset === 'number')
                    ? it.kemitraan.nilai_aset
                    : (parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0);
                totalVal += val;

                const vol = (it.kemitraan && it.kemitraan.jumlah_volume)
                    ? it.kemitraan.jumlah_volume
                    : (parseInt(it.jumlah_volume) || 1);
                totalUnits += vol;
            });

            return { totalVal, totalUnits, itemCount: items.length };
        }

        const sumA = getKemitraanCatSummary('KIB A');
        const sumB = getKemitraanCatSummary('KIB B');
        const sumC = getKemitraanCatSummary('KIB C');
        const sumD = getKemitraanCatSummary('KIB D');
        const sumE = getKemitraanCatSummary('KIB E');
        const sumExtracom = getKemitraanCatSummary('EXTRACOM');

        const grandTotalVal = sumA.totalVal + sumB.totalVal + sumC.totalVal + sumD.totalVal + sumE.totalVal + sumExtracom.totalVal;
        const grandTotalUnits = sumA.totalUnits + sumB.totalUnits + sumC.totalUnits + sumD.totalUnits + sumE.totalUnits + sumExtracom.totalUnits;

        // 1. REKAPITULASI KEMITRAAN (Sheet 1 - Persis Format Belanja Modal KIB A s/d E & Extracom)
        const rekapData = [
            ["PEMERINTAH KABUPATEN BONDOWOSO"],
            ["RUMAH SAKIT UMUM DAERAH dr. H. KOESNANDI"],
            ["BUKU REKAPITULASI ASET KEMITRAAN DENGAN PIHAK KETIGA (AKUN 1.5.2)"],
            [`SKEMA: ${skemaLabel} · PERIODE: ${twLabel} TAHUN ANGGARAN ${yearLabel}`],
            [""],
            [
                "NO",
                "KLASIFIKASI KIB / AKUN 108 KEMITRAAN",
                "KODE AKUN REKENING BMD",
                "SKEMA KERJA SAMA",
                "JUMLAH ITEM / UNIT",
                "TOTAL TAKSIRAN NILAI ASET (Rp)",
                "KETERANGAN / STATUS KONSESI"
            ],
            [
                "1", "KIB A - TANAH KEMITRAAN", "1.5.2.01.01.01.001",
                "Sewa / KSP Lahan & Lapangan",
                sumA.totalUnits + " Bidang", sumA.totalVal,
                sumA.itemCount > 0 ? "Tercatat di Buku Tanah Akun 1.5.2" : "-"
            ],
            [
                "2", "KIB B - PERALATAN DAN MESIN (KSO ALAT KESEHATAN)", "1.5.2.01.01.04.002",
                "KSO Alat Medis, Laboratorium & Radiologi",
                sumB.totalUnits + " Unit", sumB.totalVal,
                sumB.itemCount > 0 ? "Aktif Operasional Penunjang Medis" : "-"
            ],
            [
                "3", "KIB C - GEDUNG DAN BANGUNAN (BGS/BSG)", "1.5.2.01.01.03.003",
                "Bangun Guna Serah Fasilitas Rekanan",
                sumC.totalUnits + " Bangunan", sumC.totalVal,
                sumC.itemCount > 0 ? "Fasilitas Bangunan Konsesi Mitra" : "-"
            ],
            [
                "4", "KIB D - JALAN, IRIGASI DAN JARINGAN", "1.5.2.01.01.04.004",
                "Infrastruktur Server & Jaringan IT",
                sumD.totalUnits + " Jaringan", sumD.totalVal,
                sumD.itemCount > 0 ? "Jaringan & Utilitas Kerja Sama" : "-"
            ],
            [
                "5", "KIB E - ASET TETAP LAINNYA", "1.5.2.01.01.02.005",
                "Aset Kerja Sama Lainnya",
                sumE.totalUnits + " Unit/Item", sumE.totalVal,
                sumE.itemCount > 0 ? "Aset Kemitraan Khusus Lainnya" : "-"
            ],
            [
                "6", "EXTRACOM - BARANG EKSTRAKOMTABEL (< Rp 300.000)", "1.5.2.01.01.04.002",
                "Peralatan, Mesin & Barang Ekstrakomtabel",
                sumExtracom.totalUnits + " Unit/Item", sumExtracom.totalVal,
                sumExtracom.itemCount > 0 ? "Barang Ekstrakomtabel Nilai < Rp 300.000" : "-"
            ],
            [
                "JUMLAH TOTAL NILAI ASET KEMITRAAN (AKUN 1.5.2)", "", "", "",
                grandTotalUnits + " Unit Total",
                grandTotalVal,
                "Rekapitulasi " + twLabel + " " + yearLabel
            ]
        ];

        const rekapSignStart = rekapData.length;
        const rekapSigns = buildKemitraanSignRows(7, 4, 1);
        rekapSigns.forEach(r => rekapData.push(r));

        const wsRekap = XLSX.utils.aoa_to_sheet(rekapData);

        wsRekap['!cols'] = [
            { wch: 6 }, { wch: 42 }, { wch: 22 }, { wch: 38 }, { wch: 20 }, { wch: 28 }, { wch: 36 }
        ];
        wsRekap['!merges'] = [
            { s: { r: 0, c: 0 }, e: { r: 0, c: 6 } },
            { s: { r: 1, c: 0 }, e: { r: 1, c: 6 } },
            { s: { r: 2, c: 0 }, e: { r: 2, c: 6 } },
            { s: { r: 3, c: 0 }, e: { r: 3, c: 6 } },
            { s: { r: 12, c: 0 }, e: { r: 12, c: 3 } },
            ...getKibSignatureMerges(rekapSignStart, 7, 4, 1, 2, 6)
        ];

        applyRekapSheetStyling(wsRekap, rekapData.length, 7, 5, 12, rekapSignStart);
        applySignatureBlockStyling(wsRekap, rekapSignStart, 7);

        if (filterCat === 'all' || filterCat === 'REKAP') {
            XLSX.utils.book_append_sheet(wb, wsRekap, filterCat === 'all' ? "1. Rekapitulasi" : "Rekapitulasi Kemitraan");
        }

        function getSafeSpec(it) {
            let spec = it.spesifikasi_json || {};
            if (typeof spec === 'string') {
                try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
            }
            return spec || {};
        }

        function getKemitraanKibTitleRows(kibCategoryName, yearLabel, filterTw, skemaLabel) {
            let twRoman = "TAHUNAN";
            if (filterTw && filterTw !== 'all') {
                const twKey = String(filterTw).replace(/[\s_]/g, '').toUpperCase();
                if (twKey === 'TWI' || twKey === 'TW1') twRoman = "TRIWULAN I";
                else if (twKey === 'TWII' || twKey === 'TW2') twRoman = "TRIWULAN II";
                else if (twKey === 'TWIII' || twKey === 'TW3') twRoman = "TRIWULAN III";
                else if (twKey === 'TWIV' || twKey === 'TW4') twRoman = "TRIWULAN IV";
            }

            return [
                ["PEMERINTAH KABUPATEN BONDOWOSO"],
                ["RUMAH SAKIT UMUM DAERAH dr. H. KOESNANDI"],
                ["DAFTAR ASET KEMITRAAN DENGAN PIHAK KETIGA (AKUN 1.5.2) - " + kibCategoryName.toUpperCase() + " TAHUN " + yearLabel],
                ["SKEMA KERJA SAMA: " + (skemaLabel || 'SEMUA SKEMA') + " · KONSESI OPERASIONAL FASILITAS RUMAH SAKIT"],
                [twRoman + " TAHUN ANGGARAN " + yearLabel]
            ];
        }

        function getKemitraanStep4Cols(item) {
            const k = item.kemitraan || {};
            const spec = getSafeSpec(item);
            const mitraNama = k.mitra_nama || spec.mitra_nama || item.penyedia_nama || 'Mitra Rekanan';
            const mitraPimpinan = k.mitra_pimpinan || spec.mitra_pimpinan || item.penyedia_pemilik || '-';
            const mitraAlamat = k.mitra_alamat || spec.mitra_alamat || item.penyedia_alamat || '-';
            const ppkNama = (item.ppk_nama && item.ppk_nama !== '-') ? item.ppk_nama : ((spec.ppk_nama && spec.ppk_nama !== '-') ? spec.ppk_nama : 'BUDI HARTONO, S.Sos');
            const ppkNip = (item.ppk_nip && item.ppk_nip !== '-') ? item.ppk_nip : ((spec.ppk_nip && spec.ppk_nip !== '-') ? spec.ppk_nip : '19760229 200801 1 010');
            const ket = (k.keterangan && k.keterangan !== '-') ? k.keterangan : (item.keterangan_tambahan && item.keterangan_tambahan !== '-' ? item.keterangan_tambahan : (k.status_konsesi ? ('Konsesi: ' + k.status_konsesi) : '-'));

            return [
                mitraNama,
                mitraPimpinan,
                mitraAlamat,
                ppkNama,
                ppkNip,
                ket
            ];
        }

        function getKemitraanKontrakCols(item) {
            const k = item.kemitraan || {};
            const spec = getSafeSpec(item);
            const spkNo = k.nomor_pks || spec.nomor_pks || item.bast_dokumen_nomor || item.spk_nomor || '-';
            const spkTgl = formatAstapDate(k.tanggal_pks || spec.tanggal_pks || item.bast_dokumen_tanggal || item.spk_tanggal);

            return [
                spkNo, spkTgl
            ];
        }

        function buildKemitraanCol1to7(item, globalNo, isFirstRow, groupTotalAnggaran, groupTotalRealisasi, defaultPrefix, defaultAsetNama) {
            if (!isFirstRow) {
                return ["", "", "", "", "", "", ""];
            }
            const jenisKode = item.jenis_aset_kode || (item.kode_barang ? item.kode_barang.substring(0, 5) : defaultPrefix);
            const jenisNama = item.jenis_aset_nama || defaultAsetNama;
            const subRincianKode = item.sub_rincian_kode || (item.kode_barang && item.kode_barang.length >= 14 ? item.kode_barang.substring(0, 14) : (item.kode_barang ? item.kode_barang.substring(0, 11) : '-'));
            const subRincianNama = item.sub_rincian_nama || item.nama_barang || defaultAsetNama;

            return [
                globalNo,
                jenisKode, jenisNama,
                subRincianKode, subRincianNama,
                groupTotalAnggaran,
                groupTotalRealisasi
            ];
        }

        function getKemitraanKibMerges(baseMerges, colCount, titleRowCount, totalRowCount, hasSignature = false) {
            const offset = titleRowCount - 3;
            const titleMerges = [];
            for (let r = 0; r < titleRowCount; r++) {
                titleMerges.push({ s: { r: r, c: 0 }, e: { r: r, c: colCount - 1 } });
            }
            const shiftedBaseMerges = baseMerges.map(m => ({
                s: { r: m.s.r + offset, c: m.s.c },
                e: { r: m.e.r + offset, c: m.e.c }
            }));
            const footerRowIdx = hasSignature ? (totalRowCount - 1 - 9) : (totalRowCount - 1);
            const footerMerge = {
                s: { r: footerRowIdx, c: 0 },
                e: { r: footerRowIdx, c: 4 } // Merge "JUMLAH" di c0..c4 (sebelum c5: Taksiran & c6: Nilai Wajar)
            };
            return [...titleMerges, footerMerge, ...shiftedBaseMerges];
        }

        function applyKemitraanMasterSheetStyling(ws, rowCount, colCount, kibL3ColCount, titleRowCount = 5, hasSignature = false) {
            const thinBorder = {
                top: { style: "thin", color: { rgb: "64748B" } },
                bottom: { style: "thin", color: { rgb: "64748B" } },
                left: { style: "thin", color: { rgb: "64748B" } },
                right: { style: "thin", color: { rgb: "64748B" } }
            };
            const doubleBottomBorder = {
                top: { style: "thin", color: { rgb: "0F172A" } },
                bottom: { style: "double", color: { rgb: "0F172A" } },
                left: { style: "thin", color: { rgb: "64748B" } },
                right: { style: "thin", color: { rgb: "64748B" } }
            };

            const headerStartRow = titleRowCount;
            const headerEndRow = titleRowCount + 4; // 5 baris header: r5..r9

            const l3Start = 7;
            const l3End = 7 + kibL3ColCount - 1;
            const footerRowIdx = hasSignature ? (rowCount - 1 - 9) : (rowCount - 1);

            for (let r = 0; r < rowCount; r++) {
                if (hasSignature && r > footerRowIdx) continue;

                for (let c = 0; c < colCount; c++) {
                    const cellRef = getColName(c) + (r + 1);
                    if (!ws[cellRef]) ws[cellRef] = { v: "", t: "s" };
                    const cell = ws[cellRef];

                    let fill = "FFFFFF";
                    let fontColor = "0F172A";
                    let bold = false;
                    let align = "left";
                    let border = thinBorder;
                    let fontSize = 9;
                    let numFmt = null;

                    // 1. BANNER TITLE KEMITRAAN
                    if (r < titleRowCount) {
                        fill = "FFFFFF";
                        fontColor = "000000";
                        bold = true;
                        align = "center";
                        fontSize = (r === 0 || r === 1) ? 12 : (r === 2 ? 11 : 10);
                        border = null;
                    }
                    // 2. HEADER TABEL (PALET PASTEL BAKU)
                    else if (r >= headerStartRow && r <= headerEndRow) {
                        bold = true;
                        fontSize = 9;
                        fontColor = "0F172A";
                        align = "center";

                        if (r === headerEndRow) {
                            fill = "CBD5E1"; // Baris nomor kolom
                            fontSize = 8.5;
                        } else if (c === 0) {
                            fill = "D7E4BC"; // NO (Hijau pastel)
                        } else if (c >= 1 && c <= 4) {
                            fill = "D7E4BC"; // Klasifikasi 108 (Hijau pastel)
                        } else if (c === 5 || c === 6) {
                            fill = "BFDBFE"; // Taksiran & Wajar (Soft blue)
                        } else if (c >= l3Start && c <= l3End) {
                            fill = "E4DFEC"; // Spesifikasi teknis (Lavender)
                        } else {
                            fill = "FDE9D9"; // Pihak Penyedia / Mitra & PPK (Peach)
                        }
                    }
                    // 3. BARIS FOOTER TOTAL (JUMLAH)
                    else if (r === footerRowIdx) {
                        fill = "93C5FD";
                        fontColor = "0F172A";
                        bold = true;
                        fontSize = 9.5;
                        border = doubleBottomBorder;
                        align = (c === 0) ? "center" : "right";
                        if (typeof cell.v === 'number') numFmt = "Rp #,##0.00";
                    }
                    // 4. BARIS DATA
                    else {
                        fill = (r % 2 === 0) ? "FFFFFF" : "F8FAFC";
                        if (c === 0) align = "center";
                        else if (c === 1 || c === 3 || c === 8) align = "center";
                        else align = "left";

                        if (c === 5 || c === 6) {
                            fill = "EFF6FF";
                            bold = true;
                            align = "right";
                            if (typeof cell.v === 'number') numFmt = "Rp #,##0.00";
                        } else if (typeof cell.v === 'number') {
                            align = "right";
                            if (cell.v >= 1000) numFmt = "Rp #,##0.00";
                            else numFmt = "#,##0";
                        }
                    }

                    cell.s = {
                        font: { name: "Calibri", sz: fontSize, bold: bold, color: { rgb: fontColor } },
                        alignment: { horizontal: align, vertical: "center", wrapText: true },
                        fill: { fgColor: { rgb: fill } },
                        border: border
                    };
                    if (numFmt) cell.z = numFmt;
                }
            }
        }

        // ========================================================================
        // 2. KIB A (TANAH KEMITRAAN) - FORMAT MURNI MITRA (26 KOLOM)
        // ========================================================================
        const kibATitleRows = getKemitraanKibTitleRows("TANAH KEMITRAAN", yearLabel, filterTw, skemaLabel);
        const kibARows = [
            ...kibATitleRows,
            // r3: Main Banner (26 kolom)
            [
                "NO",
                "ASET KEMITRAAN (AKUN 1.5.2)", "", "", "", "", "",
                "RINCIAN ASET KEMITRAAN SESUAI PKS / PERJANJIAN KERJA SAMA / " + yearLabel,
                "", "", "", "", "", "", "", "", "", "", "",
                "LETAK / ALAMAT BARANG",
                "PIHAK PENYEDIA / MITRA", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub Banner (Level 2)
            [
                "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH TAKSIRAN (Rp)",
                "NILAI ASET WAJAR (Rp)",
                "NAMA BARANG\n(Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang\n(Kode Sub Sub Rincian Objek PMDN 108)",
                "Status Tanah", "", "",
                "Dokumen PKS / Kontrak", "",
                "Kondisi\n(B/KB/RB)",
                "Penggunaan",
                "VOLUME", "",
                "Total Nilai Barang (Rp)",
                "",
                "", "", "",
                "", "",
                ""
            ],
            // r5: Sub Header (Level 3)
            [
                "",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "",
                "",
                "",
                "",
                "Hak Tanah\n(Hak Pakai / Hak Pengelolaan)", "Sertifikat", "",
                "", "",
                "",
                "",
                "Jumlah Bidang Tanah", "Luas Tanah (m²)",
                "",
                "",
                "Nama Mitra Rekanan", "Pimpinan Mitra", "Alamat Mitra",
                "Nama", "NIP",
                ""
            ],
            // r6: Technical Sub Detail (Level 4)
            [
                "", "", "", "", "", "", "",
                "", "", "",
                "Tanggal", "Nomor",
                "Nomor", "Tanggal",
                "", "", "", "", "",
                "",
                "", "", "",
                "", "",
                ""
            ],
            // r7: Column Numbers (1 s/d 26)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26"
            ]
        ];

        const kibAGroups = {};
        categories['KIB A'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.5.2.01.01.01');
            if (!kibAGroups[groupKey]) kibAGroups[groupKey] = [];
            kibAGroups[groupKey].push(item);
        });

        let globalKibANo = 1;
        let kibATotalAnggaran = 0, kibATotalRealisasi = 0, kibATotalUnit = 0, kibATotalLuas = 0, kibATotalNilaiBarang = 0;

        Object.keys(kibAGroups).forEach(groupKey => {
            const groupItems = kibAGroups[groupKey];
            let groupAnggaranTotal = 0;
            let groupRealisasiTotal = 0;

            groupItems.forEach(it => {
                const k = it.kemitraan || {};
                const val = typeof k.nilai_aset === 'number' ? k.nilai_aset : (parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0);
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || val));
                groupRealisasiTotal += val;
            });

            kibATotalAnggaran += groupAnggaranTotal;
            kibATotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                const k = item.kemitraan || {};
                const spec = getSafeSpec(item);
                const subTanahItems = (spec.tanah_items && Array.isArray(spec.tanah_items) && spec.tanah_items.length > 0)
                    ? spec.tanah_items
                    : null;

                if (subTanahItems) {
                    subTanahItems.forEach((tItem) => {
                        const jumlahBidang = Math.max(1, parseInt(tItem.tanah_jumlah_barang) || 1);
                        const luasM2 = parseFloat(tItem.tanah_luas_m2) || 0;
                        const totalNilaiBidang = typeof tItem.tanah_nilai_satuan === 'number' ? tItem.tanah_nilai_satuan : (parseFloat(tItem.tanah_nilai_satuan) || (groupRealisasiTotal / subTanahItems.length) || 0);

                        kibATotalUnit += jumlahBidang;
                        kibATotalLuas += luasM2;
                        kibATotalNilaiBarang += totalNilaiBidang;

                        const rawKondisi = tItem.tanah_kondisi || item.kondisi || 'Baik';
                        const kondisiLabel = (rawKondisi === 'B' || rawKondisi === 'Baik') ? 'Baik' 
                                           : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                           : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));

                        const col1to7 = buildKemitraanCol1to7(item, globalKibANo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'TANAH KEMITRAAN');
                        if (isFirstRowInGroup) { globalKibANo++; isFirstRowInGroup = false; }

                        kibARows.push([
                            ...col1to7,
                            tItem.tanah_nama_barang || item.nama_barang || '-',
                            tItem.tanah_kode_barang || spec.tanah_kode_barang || item.kode_barang || '1.5.2.01.01.01.001',
                            tItem.tanah_hak || spec.hak_tanah || item.hak_tanah || 'Hak Pakai',
                            formatAstapDate(tItem.tanah_sertifikat_tgl || spec.sertifikat_tgl || item.sertifikat_tanggal),
                            tItem.tanah_sertifikat_no || spec.sertifikat_no || item.sertifikat_nomor || '-',
                            ...getKemitraanKontrakCols(item),
                            kondisiLabel,
                            tItem.tanah_penggunaan || spec.penggunaan || 'Lahan RSUD Kerja Sama Mitra',
                            jumlahBidang,
                            luasM2,
                            totalNilaiBidang,
                            tItem.tanah_alamat || item.alamat_barang || '-',
                            ...getKemitraanStep4Cols(item)
                        ]);
                    });
                } else {
                    const totalVal = typeof k.nilai_aset === 'number' ? k.nilai_aset : (parseFloat(item.total_realisasi_num) || parseFloat(item.total_realisasi) || 0);
                    const totalNilaiBarang = totalVal;
                    const jumlahBidang = parseInt(item.jumlah_bidang) || (parseInt(item.jumlah_volume) || 1);
                    const luasM2 = parseFloat(spec.luas_m2 || item.luas_m2) || 0;

                    kibATotalUnit += jumlahBidang;
                    kibATotalLuas += luasM2;
                    kibATotalNilaiBarang += totalNilaiBarang;

                    const rawKondisi = item.kondisi || 'Baik';
                    const kondisiLabel = (rawKondisi === 'B' || rawKondisi === 'Baik') ? 'Baik' 
                                       : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                       : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));

                    const col1to7 = buildKemitraanCol1to7(item, globalKibANo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'TANAH KEMITRAAN');
                    if (isFirstRowInGroup) { globalKibANo++; isFirstRowInGroup = false; }

                    kibARows.push([
                        ...col1to7,
                        item.nama_barang || '-',
                        spec.tanah_kode_barang || item.kode_barang || '1.5.2.01.01.01.001',
                        spec.hak_tanah || item.hak_tanah || 'Hak Pakai',
                        formatAstapDate(spec.sertifikat_tgl || item.sertifikat_tanggal),
                        spec.sertifikat_no || item.sertifikat_nomor || '-',
                        ...getKemitraanKontrakCols(item),
                        kondisiLabel,
                        spec.penggunaan || 'Lahan RSUD Kerja Sama Mitra',
                        jumlahBidang,
                        luasM2,
                        totalNilaiBarang,
                        item.alamat_barang || '-',
                        ...getKemitraanStep4Cols(item)
                    ]);
                }
            });
        });

        // Baris Footer Total KIB A (26 Kolom)
        const kibAFooterRow = Array(26).fill("");
        kibAFooterRow[0] = "JUMLAH";
        kibAFooterRow[5] = kibATotalAnggaran;
        kibAFooterRow[6] = kibATotalRealisasi;
        kibAFooterRow[16] = kibATotalUnit;
        kibAFooterRow[17] = kibATotalLuas;
        kibAFooterRow[18] = kibATotalNilaiBarang;
        kibARows.push(kibAFooterRow);

        const kibASignStartRow = kibARows.length;
        const kibASignRows = buildKemitraanSignRows(26, 17, 1);
        kibASignRows.forEach(r => kibARows.push(r));

        const wsKibA = XLSX.utils.aoa_to_sheet(kibARows);
        wsKibA['!cols'] = Array(26).fill({wch: 18});
        wsKibA['!cols'][0] = {wch: 6};
        wsKibA['!cols'][1] = {wch: 14}; wsKibA['!cols'][2] = {wch: 26};
        wsKibA['!cols'][3] = {wch: 18}; wsKibA['!cols'][4] = {wch: 32};
        wsKibA['!cols'][5] = {wch: 22}; wsKibA['!cols'][6] = {wch: 22};
        wsKibA['!cols'][7] = {wch: 32}; wsKibA['!cols'][8] = {wch: 22};
        wsKibA['!cols'][9] = {wch: 28}; wsKibA['!cols'][10] = {wch: 14};
        wsKibA['!cols'][11] = {wch: 18}; wsKibA['!cols'][12] = {wch: 24};
        wsKibA['!cols'][13] = {wch: 14}; wsKibA['!cols'][14] = {wch: 14};
        wsKibA['!cols'][15] = {wch: 22}; wsKibA['!cols'][16] = {wch: 18};
        wsKibA['!cols'][17] = {wch: 16}; wsKibA['!cols'][18] = {wch: 22};
        wsKibA['!cols'][19] = {wch: 28}; wsKibA['!cols'][20] = {wch: 26};
        wsKibA['!cols'][21] = {wch: 22}; wsKibA['!cols'][22] = {wch: 26};
        wsKibA['!cols'][23] = {wch: 24}; wsKibA['!cols'][24] = {wch: 22};
        wsKibA['!cols'][25] = {wch: 24};

        wsKibA['!merges'] = getKemitraanKibMerges([
            {s:{r:3,c:0}, e:{r:6,c:0}},
            {s:{r:3,c:1}, e:{r:3,c:6}},
            {s:{r:4,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},
            {s:{r:5,c:2}, e:{r:6,c:2}},
            {s:{r:4,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},
            {s:{r:5,c:4}, e:{r:6,c:4}},
            {s:{r:4,c:5}, e:{r:6,c:5}},
            {s:{r:4,c:6}, e:{r:6,c:6}},
            {s:{r:3,c:7}, e:{r:3,c:18}},
            {s:{r:4,c:7}, e:{r:6,c:7}},
            {s:{r:4,c:8}, e:{r:6,c:8}},
            {s:{r:4,c:9}, e:{r:4,c:11}},
            {s:{r:5,c:9}, e:{r:6,c:9}},
            {s:{r:5,c:10}, e:{r:5,c:11}},
            {s:{r:4,c:12}, e:{r:5,c:13}},
            {s:{r:4,c:14}, e:{r:6,c:14}},
            {s:{r:4,c:15}, e:{r:6,c:15}},
            {s:{r:4,c:16}, e:{r:4,c:17}},
            {s:{r:5,c:16}, e:{r:6,c:16}},
            {s:{r:5,c:17}, e:{r:6,c:17}},
            {s:{r:4,c:18}, e:{r:6,c:18}},
            {s:{r:3,c:19}, e:{r:6,c:19}},
            {s:{r:3,c:20}, e:{r:4,c:22}},
            {s:{r:5,c:20}, e:{r:6,c:20}},
            {s:{r:5,c:21}, e:{r:6,c:21}},
            {s:{r:5,c:22}, e:{r:6,c:22}},
            {s:{r:3,c:23}, e:{r:4,c:24}},
            {s:{r:5,c:23}, e:{r:6,c:23}},
            {s:{r:5,c:24}, e:{r:6,c:24}},
            {s:{r:3,c:25}, e:{r:6,c:25}}
        ], 26, kibATitleRows.length, kibARows.length, true);
        wsKibA['!merges'].push(...getKibSignatureMerges(kibASignStartRow, 26, 17, 1, 6, 25));

        applyKemitraanMasterSheetStyling(wsKibA, kibARows.length, 26, 12, kibATitleRows.length, true);
        applySignatureBlockStyling(wsKibA, kibASignStartRow, 26);
        if (filterCat === 'all' || filterCat === 'KIB A') {
            XLSX.utils.book_append_sheet(wb, wsKibA, filterCat === 'all' ? "2. KIB A - Tanah" : "KIB A - Tanah");
        }

        // ========================================================================
        // 3. KIB B (PERALATAN DAN MESIN / KSO) - FORMAT KHUSUS MITRA (46 KOLOM)
        // ========================================================================
        const kibBTitleRows = getKemitraanKibTitleRows("PERALATAN DAN MESIN (KSO)", yearLabel, filterTw, skemaLabel);
        const kibBRows = [
            ...kibBTitleRows,
            // r3: Main Banner (33 kolom)
            [
                "NO",
                "ASET KEMITRAAN (AKUN 1.5.2)", "", "", "", "", "",
                "RINCIAN ASET KEMITRAAN SESUAI PKS / PERJANJIAN KERJA SAMA / " + yearLabel,
                "", "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "",
                "RUANG /\nPEMEGANG",
                "PIHAK PENYEDIA / MITRA", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub Banner (Level 2)
            [
                "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH TAKSIRAN (Rp)",
                "NILAI ASET WAJAR (Rp)",
                "NAMA BARANG\n(Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang\n(Kode Sub Sub Rincian Objek PMDN 108)",
                "Merk", "Type", "Ukuran / CC",
                "No. Pabrik", "No. Rangka", "No. Mesin", "No. BPKB", "No. POLISI",
                "BAHAN", "Tahun Perolehan",
                "Riwayat Kerja Sama / PKS", "",
                "Kondisi\n(B,KB,RB)",
                "VOLUME", "",
                "Nilai Barang (Rp)", "",
                "",
                "", "", "",
                "", "",
                ""
            ],
            // r5: Sub Header (Level 3)
            [
                "",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "", "",
                "", "", "", "", "", "", "", "", "", "", "", "",
                "PKS", "",
                "",
                "Jumlah Barang", "Nama Satuan Barang",
                "Nilai Satuan Barang (Rp)", "Total Nilai Barang (Rp)",
                "",
                "Nama Mitra Rekanan", "Pimpinan Mitra", "Alamat Mitra",
                "Nama", "NIP",
                ""
            ],
            // r6: Technical Sub Detail (Level 4)
            [
                "",
                "", "", "", "", "", "",
                "", "", "", "", "", "", "", "", "", "", "", "",
                "Nomor", "Tanggal",
                "",
                "", "",
                "", "",
                "",
                "", "", "",
                "", "",
                ""
            ],
            // r7: Column Numbers (1 s/d 33)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26", "27", "28", "29", "30", "31", "32", "33"
            ]
        ];

        const kibBGroups = {};
        categories['KIB B'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.5.2.01.01.04');
            if (!kibBGroups[groupKey]) kibBGroups[groupKey] = [];
            kibBGroups[groupKey].push(item);
        });

        let globalKibBNo = 1;
        let kibBTotalAnggaran = 0, kibBTotalRealisasi = 0, kibBTotalUnit = 0, kibBTotalNilaiBarang = 0;

        Object.keys(kibBGroups).forEach(groupKey => {
            const groupItems = kibBGroups[groupKey];
            let groupAnggaranTotal = 0;
            let groupRealisasiTotal = 0;

            groupItems.forEach(it => {
                const k = it.kemitraan || {};
                const val = typeof k.nilai_aset === 'number' ? k.nilai_aset : (parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0);
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || val));
                groupRealisasiTotal += val;
            });

            kibBTotalAnggaran += groupAnggaranTotal;
            kibBTotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                const k = item.kemitraan || {};
                const spec = getSafeSpec(item);
                const subMesinItems = (spec.mesin_items && Array.isArray(spec.mesin_items) && spec.mesin_items.length > 0)
                    ? spec.mesin_items
                    : null;

                if (subMesinItems) {
                    subMesinItems.forEach((mItem) => {
                        const qty = Math.max(1, parseInt(mItem.mesin_jumlah_barang) || 1);
                        const nilaiSatuan = parseFloat(mItem.mesin_nilai_satuan) || (parseFloat(k.nilai_aset) / qty) || 0;
                        const adminProyek = parseFloat(mItem.mesin_administrasi_proyek) || 0;
                        const totalNilaiBarang = (qty * nilaiSatuan) + adminProyek;

                        kibBTotalUnit += qty;
                        kibBTotalNilaiBarang += totalNilaiBarang;

                        const rawKondisi = mItem.mesin_kondisi || item.kondisi || 'Baik';
                        const kondisiLabel = (rawKondisi === 'B' || rawKondisi === 'Baik') ? 'Baik' 
                                           : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                           : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));
                        const ruangUnit = mItem.ruang_pemegang || spec.ruang_pemegang || item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : 'RSUD dr. H. Koesnandi');

                        const col1to7 = buildKemitraanCol1to7(item, globalKibBNo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'PERALATAN DAN MESIN');
                        if (isFirstRowInGroup) { globalKibBNo++; isFirstRowInGroup = false; }

                        kibBRows.push([
                            ...col1to7,
                            mItem.mesin_nama_barang || item.nama_barang || '-',
                            mItem.mesin_kode_barang || spec.mesin_kode_barang || item.kode_barang || '1.5.2.01.01.04.002',
                            mItem.mesin_merk || spec.merk || item.merk || '-',
                            mItem.mesin_type || spec.type || item.type || '-',
                            mItem.mesin_ukuran || spec.ukuran || item.ukuran || '-',
                            mItem.mesin_no_pabrik || spec.no_pabrik || item.no_pabrik || '-',
                            mItem.mesin_no_rangka || spec.no_rangka || item.no_rangka || '-',
                            mItem.mesin_no_mesin || spec.no_mesin || item.no_mesin || '-',
                            mItem.mesin_no_bpkb || spec.no_bpkb || item.no_bpkb || '-',
                            mItem.mesin_no_polisi || spec.no_polisi || item.no_polisi || '-',
                            mItem.mesin_bahan || spec.bahan || item.bahan || '-',
                            mItem.mesin_tahun_pembuatan || spec.tahun_pembuatan || item.tahun_perolehan || '-',
                            ...getKemitraanKontrakCols(item),
                            kondisiLabel,
                            qty,
                            mItem.mesin_satuan || item.satuan || 'Unit',
                            nilaiSatuan,
                            totalNilaiBarang,
                            ruangUnit,
                            ...getKemitraanStep4Cols(item)
                        ]);
                    });
                } else {
                    const totalVal = typeof k.nilai_aset === 'number' ? k.nilai_aset : (parseFloat(item.total_realisasi_num) || parseFloat(item.total_realisasi) || 0);
                    const nilaiSatuan = typeof item.harga_satuan_num === 'number' ? item.harga_satuan_num : (parseFloat(item.harga_satuan) || totalVal);
                    const adminProyek = typeof item.biaya_administrasi_proyek_num === 'number' ? item.biaya_administrasi_proyek_num : (parseFloat(item.biaya_administrasi_proyek) || 0);
                    const jumlahBarang = typeof k.jumlah_volume === 'number' ? k.jumlah_volume : (parseInt(item.jumlah_volume) || 1);
                    const totalNilaiBarang = totalVal || ((jumlahBarang * nilaiSatuan) + adminProyek);
                    const ruangUnit = item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : 'RSUD dr. H. Koesnandi');

                    kibBTotalUnit += jumlahBarang;
                    kibBTotalNilaiBarang += totalNilaiBarang;

                    const rawKondisi = item.kondisi || 'Baik';
                    const kondisiLabel = (rawKondisi === 'B' || rawKondisi === 'Baik') ? 'Baik' 
                                       : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                       : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));

                    const col1to7 = buildKemitraanCol1to7(item, globalKibBNo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'PERALATAN DAN MESIN');
                    if (isFirstRowInGroup) { globalKibBNo++; isFirstRowInGroup = false; }

                    kibBRows.push([
                        ...col1to7,
                        item.nama_barang || '-',
                        spec.mesin_kode_barang || item.kode_barang || '1.5.2.01.01.04.002',
                        item.merk || spec.merk || '-',
                        item.type || spec.type || '-',
                        item.ukuran || spec.ukuran || '-',
                        item.no_pabrik || spec.no_pabrik || '-',
                        item.no_rangka || spec.no_rangka || '-',
                        item.no_mesin || spec.no_mesin || '-',
                        item.no_btkb || spec.no_bpkb || '-',
                        item.no_polisi || spec.no_polisi || '-',
                        item.bahan || spec.bahan || '-',
                        item.tahun_perolehan || spec.tahun_pembuatan || '-',
                        ...getKemitraanKontrakCols(item),
                        kondisiLabel,
                        jumlahBarang,
                        item.satuan || 'Unit',
                        nilaiSatuan,
                        totalNilaiBarang,
                        ruangUnit,
                        ...getKemitraanStep4Cols(item)
                    ]);
                }
            });
        });

        // Baris Footer Total KIB B (33 Kolom)
        const kibBFooterRow = Array(33).fill("");
        kibBFooterRow[0] = "JUMLAH";
        kibBFooterRow[5] = kibBTotalAnggaran;
        kibBFooterRow[6] = kibBTotalRealisasi;
        kibBFooterRow[22] = kibBTotalUnit;
        kibBFooterRow[25] = kibBTotalNilaiBarang;
        kibBRows.push(kibBFooterRow);

        const kibBSignStartRow = kibBRows.length;
        const kibBSignRows = buildKemitraanSignRows(33, 22, 1);
        kibBSignRows.forEach(r => kibBRows.push(r));

        const wsKibB = XLSX.utils.aoa_to_sheet(kibBRows);
        wsKibB['!cols'] = Array(33).fill({wch: 18});
        wsKibB['!cols'][0] = {wch: 6};
        wsKibB['!cols'][1] = {wch: 14}; wsKibB['!cols'][2] = {wch: 26};
        wsKibB['!cols'][3] = {wch: 18}; wsKibB['!cols'][4] = {wch: 32};
        wsKibB['!cols'][5] = {wch: 22}; wsKibB['!cols'][6] = {wch: 22};
        wsKibB['!cols'][7] = {wch: 32}; wsKibB['!cols'][8] = {wch: 22};
        wsKibB['!cols'][9] = {wch: 20}; wsKibB['!cols'][10] = {wch: 20};
        wsKibB['!cols'][11] = {wch: 22}; wsKibB['!cols'][12] = {wch: 20};
        wsKibB['!cols'][13] = {wch: 20}; wsKibB['!cols'][14] = {wch: 20};
        wsKibB['!cols'][15] = {wch: 20}; wsKibB['!cols'][16] = {wch: 16};
        wsKibB['!cols'][17] = {wch: 16}; wsKibB['!cols'][18] = {wch: 14};
        wsKibB['!cols'][19] = {wch: 22}; wsKibB['!cols'][20] = {wch: 14};
        wsKibB['!cols'][21] = {wch: 14}; wsKibB['!cols'][22] = {wch: 14};
        wsKibB['!cols'][23] = {wch: 16}; wsKibB['!cols'][24] = {wch: 22};
        wsKibB['!cols'][25] = {wch: 22}; wsKibB['!cols'][26] = {wch: 20};
        wsKibB['!cols'][27] = {wch: 28}; wsKibB['!cols'][28] = {wch: 24};
        wsKibB['!cols'][29] = {wch: 30}; wsKibB['!cols'][30] = {wch: 24};
        wsKibB['!cols'][31] = {wch: 22}; wsKibB['!cols'][32] = {wch: 26};

        wsKibB['!merges'] = getKemitraanKibMerges([
            {s:{r:3,c:0}, e:{r:6,c:0}},
            {s:{r:3,c:1}, e:{r:3,c:6}},
            {s:{r:4,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},
            {s:{r:5,c:2}, e:{r:6,c:2}},
            {s:{r:4,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},
            {s:{r:5,c:4}, e:{r:6,c:4}},
            {s:{r:4,c:5}, e:{r:6,c:5}},
            {s:{r:4,c:6}, e:{r:6,c:6}},
            {s:{r:3,c:7}, e:{r:3,c:25}},
            {s:{r:4,c:7}, e:{r:6,c:7}},
            {s:{r:4,c:8}, e:{r:6,c:8}},
            {s:{r:4,c:9}, e:{r:6,c:9}},
            {s:{r:4,c:10}, e:{r:6,c:10}},
            {s:{r:4,c:11}, e:{r:6,c:11}},
            {s:{r:4,c:12}, e:{r:6,c:12}},
            {s:{r:4,c:13}, e:{r:6,c:13}},
            {s:{r:4,c:14}, e:{r:6,c:14}},
            {s:{r:4,c:15}, e:{r:6,c:15}},
            {s:{r:4,c:16}, e:{r:6,c:16}},
            {s:{r:4,c:17}, e:{r:6,c:17}},
            {s:{r:4,c:18}, e:{r:6,c:18}},
            {s:{r:4,c:19}, e:{r:4,c:20}},
            {s:{r:5,c:19}, e:{r:5,c:20}},
            {s:{r:4,c:21}, e:{r:6,c:21}},
            {s:{r:4,c:22}, e:{r:4,c:23}},
            {s:{r:5,c:22}, e:{r:6,c:22}},
            {s:{r:5,c:23}, e:{r:6,c:23}},
            {s:{r:4,c:24}, e:{r:4,c:25}},
            {s:{r:5,c:24}, e:{r:6,c:24}},
            {s:{r:5,c:25}, e:{r:6,c:25}},
            {s:{r:3,c:26}, e:{r:6,c:26}},
            {s:{r:3,c:27}, e:{r:4,c:29}},
            {s:{r:5,c:27}, e:{r:6,c:27}},
            {s:{r:5,c:28}, e:{r:6,c:28}},
            {s:{r:5,c:29}, e:{r:6,c:29}},
            {s:{r:3,c:30}, e:{r:4,c:31}},
            {s:{r:5,c:30}, e:{r:6,c:30}},
            {s:{r:5,c:31}, e:{r:6,c:31}},
            {s:{r:3,c:32}, e:{r:6,c:32}}
        ], 33, kibBTitleRows.length, kibBRows.length, true);
        wsKibB['!merges'].push(...getKibSignatureMerges(kibBSignStartRow, 33, 22, 1, 6, 32));

        applyKemitraanMasterSheetStyling(wsKibB, kibBRows.length, 33, 19, kibBTitleRows.length, true);
        applySignatureBlockStyling(wsKibB, kibBSignStartRow, 33);
        if (filterCat === 'all' || filterCat === 'KIB B') {
            XLSX.utils.book_append_sheet(wb, wsKibB, filterCat === 'all' ? "3. KIB B - Mesin & Alkes" : "KIB B - Peralatan & Mesin");
        }

        // ========================================================================
        // 4. KIB C (GEDUNG DAN BANGUNAN / BGS) - FORMAT KHUSUS MITRA (47 KOLOM)
        // ========================================================================
        const kibCTitleRows = getKemitraanKibTitleRows("GEDUNG DAN BANGUNAN (BGS/BSG)", yearLabel, filterTw, skemaLabel);
        const kibCRows = [
            ...kibCTitleRows,
            // r3: Main Banner (31 kolom)
            [
                "NO",
                "ASET KEMITRAAN (AKUN 1.5.2)", "", "", "", "", "",
                "RINCIAN ASET KEMITRAAN SESUAI PKS / PERJANJIAN KERJA SAMA / " + yearLabel, "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "",
                "Letak/ Alamat",
                "PIHAK PENYEDIA / MITRA", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub Banner (Level 2)
            [
                "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH TAKSIRAN (Rp)",
                "NILAI ASET WAJAR (Rp)",
                "NAMA BARANG (Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang (Kode Sub Sub Rincian Objek PMDN 108)",
                "Luas Lantai (m²)",
                "Kondisi / Spesifikasi", "", "",
                "Jenis Bangunan", "", "", "", "", "",
                "Riwayat Kerja Sama / PKS", "",
                "VOLUME", "",
                "Total Nilai Barang (Rp)",
                "",
                "", "", "",
                "", "",
                ""
            ],
            // r5: Sub Header (Level 3)
            [
                "",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "",
                "",
                "",
                "",
                "",
                "(B,KB,RB)", "Bertingkat / Tidak", "Beton / Tidak",
                "Status Tanah",
                "Kode aset Tanah",
                "Baru",
                "Kapitalisasi", "", "",
                "PKS", "",
                "Jumlah Bangunan", "Nama Satuan Barang",
                "",
                "",
                "Nama Mitra Rekanan", "Pimpinan Mitra", "Alamat Mitra",
                "Nama", "NIP",
                ""
            ],
            // r6: Technical Sub Detail (Level 4)
            [
                "", "", "", "", "", "", "",
                "", "", "", "", "", "",
                "", "", "",
                "Nibar", "Tahun Induk", "Nilai Induk s/d " + (parseInt(yearLabel) - 1 || '2025'),
                "Nomor", "Tanggal",
                "", "",
                "",
                "",
                "", "", "",
                "", "",
                ""
            ],
            // r7: Column Numbers (1 s/d 31)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26", "27", "28", "29", "30", "31"
            ]
        ];

        const kibCGroups = {};
        categories['KIB C'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.5.2.01.01.03');
            if (!kibCGroups[groupKey]) kibCGroups[groupKey] = [];
            kibCGroups[groupKey].push(item);
        });

        let globalKibCNo = 1;
        let kibCTotalAnggaran = 0, kibCTotalRealisasi = 0, kibCTotalLuas = 0, kibCTotalUnit = 0;
        let kibCTotalNilaiBarang = 0;

        Object.keys(kibCGroups).forEach(groupKey => {
            const groupItems = kibCGroups[groupKey];
            let groupAnggaranTotal = 0;
            let groupRealisasiTotal = 0;

            groupItems.forEach(it => {
                const k = it.kemitraan || {};
                const val = typeof k.nilai_aset === 'number' ? k.nilai_aset : (parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0);
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || val));
                groupRealisasiTotal += val;
            });

            kibCTotalAnggaran += groupAnggaranTotal;
            kibCTotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                const k = item.kemitraan || {};
                const spec = getSafeSpec(item);
                const subGedungItems = (spec.gedung_items && Array.isArray(spec.gedung_items) && spec.gedung_items.length > 0)
                    ? spec.gedung_items
                    : null;

                if (subGedungItems) {
                    subGedungItems.forEach((gItem, gIdx) => {
                        const nilaiPerencanaan = parseFloat(gItem.gedung_nilai_perencanaan) || 0;
                        const nilaiFisik = parseFloat(gItem.gedung_nilai_satuan) || parseFloat(gItem.gedung_nilai_fisik) || (parseFloat(k.nilai_aset) || parseFloat(item.total_realisasi) || 0);
                        const nilaiPengawasan = parseFloat(gItem.gedung_nilai_pengawasan) || 0;
                        const nilaiAp = parseFloat(gItem.gedung_nilai_ap) || 0;
                        const totalNilaiBarang = (nilaiPerencanaan + nilaiFisik + nilaiPengawasan + nilaiAp) || nilaiFisik;
                        const jumlahBangunan = Math.max(1, parseInt(gItem.gedung_jumlah_bangunan) || 1);
                        const luasM2 = parseFloat(gItem.gedung_luas_lantai) || parseFloat(gItem.gedung_luas_m2) || 0;

                        kibCTotalLuas += luasM2;
                        kibCTotalUnit += jumlahBangunan;
                        kibCTotalNilaiBarang += totalNilaiBarang;

                        const rawKondisi = gItem.gedung_kondisi || item.kondisi || 'Baik';
                        const kondisiLabel = (rawKondisi === 'B' || rawKondisi === 'Baik') ? 'Baik' 
                                           : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                           : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));

                        const isGedungBaru = (gItem.gedung_is_baru === 'Baru' || !gItem.gedung_is_baru);

                        const col1to7 = buildKemitraanCol1to7(item, globalKibCNo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'GEDUNG DAN BANGUNAN');
                        if (isFirstRowInGroup) { globalKibCNo++; isFirstRowInGroup = false; }

                        kibCRows.push([
                            ...col1to7,
                            gItem.gedung_nama_barang || item.nama_barang || '-',
                            gItem.gedung_kode_barang || spec.gedung_kode_barang || item.kode_barang || '1.5.2.01.01.03.003',
                            luasM2,
                            kondisiLabel,
                            gItem.gedung_bertingkat || 'Bertingkat',
                            gItem.gedung_beton || 'Beton',
                            gItem.gedung_status_tanah || 'Tanah Hak Pakai RSUD',
                            gItem.gedung_kode_aset_tanah || '-',
                            isGedungBaru ? '1' : '-',
                            getAstapNibar(item, gItem, gIdx),
                            isGedungBaru ? '-' : (gItem.gedung_kapitalisasi_tahun_induk || '-'),
                            isGedungBaru ? '-' : (parseFloat(gItem.gedung_kapitalisasi_nilai_induk) || 0),
                            ...getKemitraanKontrakCols(item),
                            jumlahBangunan,
                            gItem.gedung_satuan || item.satuan || 'Gedung',
                            totalNilaiBarang,
                            gItem.gedung_alamat || item.alamat_barang || '-',
                            ...getKemitraanStep4Cols(item)
                        ]);
                    });
                } else {
                    const totalVal = typeof k.nilai_aset === 'number' ? k.nilai_aset : (parseFloat(item.total_realisasi_num) || parseFloat(item.total_realisasi) || 0);
                    const nilaiPerencanaan = parseFloat(item.nilai_perencanaan) || 0;
                    const nilaiFisik = parseFloat(item.nilai_fisik) || totalVal;
                    const nilaiPengawasan = parseFloat(item.nilai_pengawasan) || 0;
                    const nilaiAp = parseFloat(item.nilai_ap) || 0;
                    const totalNilaiBarang = (nilaiPerencanaan + nilaiFisik + nilaiPengawasan + nilaiAp) || totalVal;
                    const jumlahBangunan = parseInt(item.jumlah_volume) || 1;
                    const luasM2 = parseFloat(spec.luas_m2 || item.luas_m2) || 0;

                    kibCTotalLuas += luasM2;
                    kibCTotalUnit += jumlahBangunan;
                    kibCTotalNilaiBarang += totalNilaiBarang;

                    const rawKondisi = item.kondisi || 'Baik';
                    const kondisiLabel = (rawKondisi === 'B' || rawKondisi === 'Baik') ? 'Baik' 
                                       : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                       : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));

                    const isGedungBaru = true;

                    const col1to7 = buildKemitraanCol1to7(item, globalKibCNo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'GEDUNG DAN BANGUNAN');
                    if (isFirstRowInGroup) { globalKibCNo++; isFirstRowInGroup = false; }

                    kibCRows.push([
                        ...col1to7,
                        item.nama_barang || '-',
                        spec.gedung_kode_barang || item.kode_barang || '1.5.2.01.01.03.003',
                        luasM2,
                        kondisiLabel,
                        spec.gedung_bertingkat || 'Bertingkat',
                        spec.gedung_beton || 'Beton',
                        spec.gedung_status_tanah || 'Tanah Hak Pakai RSUD',
                        spec.gedung_kode_aset_tanah || '-',
                        isGedungBaru ? '1' : '-',
                        getAstapNibar(item),
                        '-',
                        0,
                        ...getKemitraanKontrakCols(item),
                        jumlahBangunan,
                        item.satuan || 'Gedung',
                        totalNilaiBarang,
                        item.alamat_barang || '-',
                        ...getKemitraanStep4Cols(item)
                    ]);
                }
            });
        });

        // Baris Footer Total KIB C (31 Kolom)
        const kibCFooterRow = Array(31).fill("");
        kibCFooterRow[0] = "JUMLAH";
        kibCFooterRow[5] = kibCTotalAnggaran;
        kibCFooterRow[6] = kibCTotalRealisasi;
        kibCFooterRow[9] = kibCTotalLuas;
        kibCFooterRow[21] = kibCTotalUnit;
        kibCFooterRow[23] = kibCTotalNilaiBarang;
        kibCRows.push(kibCFooterRow);

        const kibCSignStartRow = kibCRows.length;
        const kibCSignRows = buildKemitraanSignRows(31, 21, 1);
        kibCSignRows.forEach(r => kibCRows.push(r));

        const wsKibC = XLSX.utils.aoa_to_sheet(kibCRows);
        wsKibC['!cols'] = Array(31).fill({wch: 18});
        wsKibC['!cols'][0] = {wch: 6};
        wsKibC['!cols'][1] = {wch: 14}; wsKibC['!cols'][2] = {wch: 26};
        wsKibC['!cols'][3] = {wch: 18}; wsKibC['!cols'][4] = {wch: 32};
        wsKibC['!cols'][5] = {wch: 22}; wsKibC['!cols'][6] = {wch: 22};
        wsKibC['!cols'][7] = {wch: 32}; wsKibC['!cols'][8] = {wch: 22};
        wsKibC['!cols'][9] = {wch: 18}; wsKibC['!cols'][10] = {wch: 14};
        wsKibC['!cols'][11] = {wch: 18}; wsKibC['!cols'][12] = {wch: 16};
        wsKibC['!cols'][13] = {wch: 24}; wsKibC['!cols'][14] = {wch: 20};
        wsKibC['!cols'][15] = {wch: 14}; wsKibC['!cols'][16] = {wch: 22};
        wsKibC['!cols'][17] = {wch: 16}; wsKibC['!cols'][18] = {wch: 22};
        wsKibC['!cols'][19] = {wch: 22}; wsKibC['!cols'][20] = {wch: 14};
        wsKibC['!cols'][21] = {wch: 18}; wsKibC['!cols'][22] = {wch: 20};
        wsKibC['!cols'][23] = {wch: 22}; wsKibC['!cols'][24] = {wch: 24};
        wsKibC['!cols'][25] = {wch: 28}; wsKibC['!cols'][26] = {wch: 24};
        wsKibC['!cols'][27] = {wch: 30}; wsKibC['!cols'][28] = {wch: 24};
        wsKibC['!cols'][29] = {wch: 22}; wsKibC['!cols'][30] = {wch: 26};

        wsKibC['!merges'] = getKemitraanKibMerges([
            {s:{r:3,c:0}, e:{r:6,c:0}},
            {s:{r:3,c:1}, e:{r:3,c:6}},
            {s:{r:4,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},
            {s:{r:5,c:2}, e:{r:6,c:2}},
            {s:{r:4,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},
            {s:{r:5,c:4}, e:{r:6,c:4}},
            {s:{r:4,c:5}, e:{r:6,c:5}},
            {s:{r:4,c:6}, e:{r:6,c:6}},
            {s:{r:3,c:7}, e:{r:3,c:23}},
            {s:{r:4,c:7}, e:{r:6,c:7}},
            {s:{r:4,c:8}, e:{r:6,c:8}},
            {s:{r:4,c:9}, e:{r:6,c:9}},
            {s:{r:4,c:10}, e:{r:4,c:12}},
            {s:{r:5,c:10}, e:{r:6,c:10}},
            {s:{r:5,c:11}, e:{r:6,c:11}},
            {s:{r:5,c:12}, e:{r:6,c:12}},
            {s:{r:4,c:13}, e:{r:4,c:18}},
            {s:{r:5,c:13}, e:{r:6,c:13}},
            {s:{r:5,c:14}, e:{r:6,c:14}},
            {s:{r:5,c:15}, e:{r:6,c:15}},
            {s:{r:5,c:16}, e:{r:5,c:18}},
            {s:{r:4,c:19}, e:{r:4,c:20}},
            {s:{r:5,c:19}, e:{r:5,c:20}},
            {s:{r:4,c:21}, e:{r:4,c:22}},
            {s:{r:5,c:21}, e:{r:6,c:21}},
            {s:{r:5,c:22}, e:{r:6,c:22}},
            {s:{r:4,c:23}, e:{r:6,c:23}},
            {s:{r:3,c:24}, e:{r:6,c:24}},
            {s:{r:3,c:25}, e:{r:4,c:27}},
            {s:{r:5,c:25}, e:{r:6,c:25}},
            {s:{r:5,c:26}, e:{r:6,c:26}},
            {s:{r:5,c:27}, e:{r:6,c:27}},
            {s:{r:3,c:28}, e:{r:4,c:29}},
            {s:{r:5,c:28}, e:{r:6,c:28}},
            {s:{r:5,c:29}, e:{r:6,c:29}},
            {s:{r:3,c:30}, e:{r:6,c:30}}
        ], 31, kibCTitleRows.length, kibCRows.length, true);
        wsKibC['!merges'].push(...getKibSignatureMerges(kibCSignStartRow, 31, 21, 1, 6, 30));

        applyKemitraanMasterSheetStyling(wsKibC, kibCRows.length, 31, 17, kibCTitleRows.length, true);
        applySignatureBlockStyling(wsKibC, kibCSignStartRow, 31);
        if (filterCat === 'all' || filterCat === 'KIB C') {
            XLSX.utils.book_append_sheet(wb, wsKibC, filterCat === 'all' ? "4. KIB C - Bangunan" : "KIB C - Gedung & Bangunan");
        }

        // ========================================================================
        // 5. KIB D (JALAN, IRIGASI DAN JARINGAN) - FORMAT KHUSUS MITRA (46 KOLOM)
        // ========================================================================
        const kibDTitleRows = getKemitraanKibTitleRows("JALAN, IRIGASI DAN JARINGAN", yearLabel, filterTw, skemaLabel);
        const kibDRows = [
            ...kibDTitleRows,
            // r3: Main Banner (31 kolom)
            [
                "NO",
                "ASET KEMITRAAN (AKUN 1.5.2)", "", "", "", "", "",
                "RINCIAN ASET KEMITRAAN SESUAI PKS / PERJANJIAN KERJA SAMA / " + yearLabel, "", "", "", "", "", "", "", "", "", "", "", "", "", "", "", "",
                "Letak/ Alamat",
                "PIHAK PENYEDIA / MITRA", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub Banner (Level 2)
            [
                "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH TAKSIRAN (Rp)",
                "NILAI ASET WAJAR (Rp)",
                "NAMA BARANG (Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang (Kode Sub Sub Rincian Objek PMDN 108)",
                "Luas  (P X L)",
                "Kondisi / Spesifikasi", "", "",
                "Jenis Bangunan", "", "", "", "", "",
                "Riwayat Kerja Sama / PKS", "",
                "VOLUME", "",
                "Total Nilai Barang (Rp)",
                "",
                "", "", "",
                "", "",
                ""
            ],
            // r5: Sub Header (Level 3)
            [
                "",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "",
                "",
                "",
                "",
                "",
                "(B,KB,RB)", "Bertingkat/ Tidak", "Beton/ Tidak",
                "Status Tanah",
                "Kode aset Tanah",
                "Baru",
                "Kapitalisasi", "", "",
                "PKS", "",
                "Jumlah", "Nama Satuan Barang",
                "",
                "",
                "Nama Mitra Rekanan", "Pimpinan Mitra", "Alamat Mitra",
                "Nama", "NIP",
                ""
            ],
            // r6: Technical Sub Detail (Level 4)
            [
                "", "", "", "", "", "", "",
                "", "", "", "", "", "",
                "", "", "",
                "Nibar", "Tahun Induk", "Nilai Induk s/d " + (parseInt(yearLabel) - 1 || '2025'),
                "Nomor", "Tanggal",
                "", "",
                "",
                "",
                "", "", "",
                "", "",
                ""
            ],
            // r7: Column Numbers (1 s/d 31)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26", "27", "28", "29", "30", "31"
            ]
        ];

        const kibDGroups = {};
        categories['KIB D'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.5.2.01.01.04');
            if (!kibDGroups[groupKey]) kibDGroups[groupKey] = [];
            kibDGroups[groupKey].push(item);
        });

        let globalKibDNo = 1;
        let kibDTotalAnggaran = 0, kibDTotalRealisasi = 0, kibDTotalLuas = 0, kibDTotalUnit = 0;
        let kibDTotalNilaiBarang = 0;

        Object.keys(kibDGroups).forEach(groupKey => {
            const groupItems = kibDGroups[groupKey];
            let groupAnggaranTotal = 0;
            let groupRealisasiTotal = 0;

            groupItems.forEach(it => {
                const k = it.kemitraan || {};
                const val = typeof k.nilai_aset === 'number' ? k.nilai_aset : (parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0);
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || val));
                groupRealisasiTotal += val;
            });

            kibDTotalAnggaran += groupAnggaranTotal;
            kibDTotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                const k = item.kemitraan || {};
                const spec = getSafeSpec(item);
                const subJaringanItems = (spec.jaringan_items && Array.isArray(spec.jaringan_items) && spec.jaringan_items.length > 0)
                    ? spec.jaringan_items
                    : null;

                if (subJaringanItems) {
                    subJaringanItems.forEach((jItem, jIdx) => {
                        const nilaiPerencanaan = parseFloat(jItem.jaringan_nilai_perencanaan) || 0;
                        const nilaiFisik = parseFloat(jItem.jaringan_nilai_satuan) || parseFloat(jItem.jaringan_nilai_fisik) || (parseFloat(k.nilai_aset) || parseFloat(item.total_realisasi) || 0);
                        const nilaiPengawasan = parseFloat(jItem.jaringan_nilai_pengawasan) || 0;
                        const totalNilaiBarang = (nilaiPerencanaan + nilaiFisik + nilaiPengawasan) || nilaiFisik;
                        const jumlahUnit = Math.max(1, parseInt(jItem.jaringan_jumlah) || 1);
                        const luasM2 = parseFloat(jItem.jaringan_luas) || (parseFloat(jItem.jaringan_panjang) && parseFloat(jItem.jaringan_lebar) ? parseFloat(jItem.jaringan_panjang) * parseFloat(jItem.jaringan_lebar) : 0);

                        kibDTotalLuas += luasM2;
                        kibDTotalUnit += jumlahUnit;
                        kibDTotalNilaiBarang += totalNilaiBarang;

                        const rawKondisi = jItem.jaringan_kondisi || item.kondisi || 'Baik';
                        const kondisiLabel = (rawKondisi === 'B' || rawKondisi === 'Baik') ? 'Baik' 
                                           : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                           : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));

                        const isBaru = (jItem.jaringan_is_baru === 'Baru' || !jItem.jaringan_is_baru);

                        const col1to7 = buildKemitraanCol1to7(item, globalKibDNo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'JALAN, IRIGASI DAN JARINGAN');
                        if (isFirstRowInGroup) { globalKibDNo++; isFirstRowInGroup = false; }

                        kibDRows.push([
                            ...col1to7,
                            jItem.jaringan_nama_barang || item.nama_barang || '-',
                            jItem.jaringan_kode_barang || spec.jaringan_kode_barang || item.kode_barang || '1.5.2.01.01.04.004',
                            luasM2,
                            kondisiLabel,
                            jItem.jaringan_bertingkat || '-',
                            jItem.jaringan_beton || '-',
                            jItem.jaringan_status_tanah || 'Tanah Hak Pakai RSUD',
                            jItem.jaringan_kode_aset_tanah || '-',
                            isBaru ? '1' : '-',
                            getAstapNibar(item, jItem, jIdx),
                            isBaru ? '-' : (jItem.jaringan_kapitalisasi_tahun_induk || '-'),
                            isBaru ? '-' : (parseFloat(jItem.jaringan_kapitalisasi_nilai_induk) || 0),
                            ...getKemitraanKontrakCols(item),
                            jumlahUnit,
                            jItem.jaringan_satuan || item.satuan || 'Paket / Jaringan',
                            totalNilaiBarang,
                            jItem.jaringan_alamat || item.alamat_barang || '-',
                            ...getKemitraanStep4Cols(item)
                        ]);
                    });
                } else {
                    const totalVal = typeof k.nilai_aset === 'number' ? k.nilai_aset : (parseFloat(item.total_realisasi_num) || parseFloat(item.total_realisasi) || 0);
                    const nilaiPerencanaan = parseFloat(item.nilai_perencanaan) || 0;
                    const nilaiFisik = parseFloat(item.nilai_fisik) || totalVal;
                    const nilaiPengawasan = parseFloat(item.nilai_pengawasan) || 0;
                    const totalNilaiBarang = (nilaiPerencanaan + nilaiFisik + nilaiPengawasan) || totalVal;
                    const jumlahUnit = parseInt(item.jumlah_volume) || 1;
                    const luasM2 = parseFloat(spec.luas_m2 || item.luas_m2) || 0;

                    kibDTotalLuas += luasM2;
                    kibDTotalUnit += jumlahUnit;
                    kibDTotalNilaiBarang += totalNilaiBarang;

                    const rawKondisi = item.kondisi || 'Baik';
                    const kondisiLabel = (rawKondisi === 'B' || rawKondisi === 'Baik') ? 'Baik' 
                                       : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                       : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));

                    const isBaru = true;

                    const col1to7 = buildKemitraanCol1to7(item, globalKibDNo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'JALAN, IRIGASI DAN JARINGAN');
                    if (isFirstRowInGroup) { globalKibDNo++; isFirstRowInGroup = false; }

                    kibDRows.push([
                        ...col1to7,
                        item.nama_barang || '-',
                        spec.jaringan_kode_barang || item.kode_barang || '1.5.2.01.01.04.004',
                        luasM2,
                        kondisiLabel,
                        spec.jaringan_bertingkat || '-',
                        spec.jaringan_beton || '-',
                        spec.jaringan_status_tanah || 'Tanah Hak Pakai RSUD',
                        spec.jaringan_kode_aset_tanah || '-',
                        isBaru ? '1' : '-',
                        getAstapNibar(item),
                        '-',
                        0,
                        ...getKemitraanKontrakCols(item),
                        jumlahUnit,
                        item.satuan || 'Paket / Jaringan',
                        totalNilaiBarang,
                        item.alamat_barang || '-',
                        ...getKemitraanStep4Cols(item)
                    ]);
                }
            });
        });

        // Baris Footer Total KIB D (31 Kolom)
        const kibDFooterRow = Array(31).fill("");
        kibDFooterRow[0] = "JUMLAH";
        kibDFooterRow[5] = kibDTotalAnggaran;
        kibDFooterRow[6] = kibDTotalRealisasi;
        kibDFooterRow[9] = kibDTotalLuas;
        kibDFooterRow[21] = kibDTotalUnit;
        kibDFooterRow[23] = kibDTotalNilaiBarang;
        kibDRows.push(kibDFooterRow);

        const kibDSignStartRow = kibDRows.length;
        const kibDSignRows = buildKemitraanSignRows(31, 21, 1);
        kibDSignRows.forEach(r => kibDRows.push(r));

        const wsKibD = XLSX.utils.aoa_to_sheet(kibDRows);
        wsKibD['!cols'] = Array(31).fill({wch: 18});
        wsKibD['!cols'][0] = {wch: 6};
        wsKibD['!cols'][1] = {wch: 14}; wsKibD['!cols'][2] = {wch: 26};
        wsKibD['!cols'][3] = {wch: 18}; wsKibD['!cols'][4] = {wch: 32};
        wsKibD['!cols'][5] = {wch: 22}; wsKibD['!cols'][6] = {wch: 22};
        wsKibD['!cols'][7] = {wch: 32}; wsKibD['!cols'][8] = {wch: 22};
        wsKibD['!cols'][9] = {wch: 16}; wsKibD['!cols'][10] = {wch: 14};
        wsKibD['!cols'][11] = {wch: 20}; wsKibD['!cols'][12] = {wch: 18};
        wsKibD['!cols'][13] = {wch: 24}; wsKibD['!cols'][14] = {wch: 20};
        wsKibD['!cols'][15] = {wch: 16}; wsKibD['!cols'][16] = {wch: 22};
        wsKibD['!cols'][17] = {wch: 16}; wsKibD['!cols'][18] = {wch: 22};
        wsKibD['!cols'][19] = {wch: 22}; wsKibD['!cols'][20] = {wch: 14};
        wsKibD['!cols'][21] = {wch: 18}; wsKibD['!cols'][22] = {wch: 20};
        wsKibD['!cols'][23] = {wch: 22}; wsKibD['!cols'][24] = {wch: 24};
        wsKibD['!cols'][25] = {wch: 28}; wsKibD['!cols'][26] = {wch: 24};
        wsKibD['!cols'][27] = {wch: 30}; wsKibD['!cols'][28] = {wch: 24};
        wsKibD['!cols'][29] = {wch: 22}; wsKibD['!cols'][30] = {wch: 26};

        wsKibD['!merges'] = getKemitraanKibMerges([
            {s:{r:3,c:0}, e:{r:6,c:0}},
            {s:{r:3,c:1}, e:{r:3,c:6}},
            {s:{r:4,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},
            {s:{r:5,c:2}, e:{r:6,c:2}},
            {s:{r:4,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},
            {s:{r:5,c:4}, e:{r:6,c:4}},
            {s:{r:4,c:5}, e:{r:6,c:5}},
            {s:{r:4,c:6}, e:{r:6,c:6}},
            {s:{r:3,c:7}, e:{r:3,c:23}},
            {s:{r:4,c:7}, e:{r:6,c:7}},
            {s:{r:4,c:8}, e:{r:6,c:8}},
            {s:{r:4,c:9}, e:{r:6,c:9}},
            {s:{r:4,c:10}, e:{r:4,c:12}},
            {s:{r:5,c:10}, e:{r:6,c:10}},
            {s:{r:5,c:11}, e:{r:6,c:11}},
            {s:{r:5,c:12}, e:{r:6,c:12}},
            {s:{r:4,c:13}, e:{r:4,c:18}},
            {s:{r:5,c:13}, e:{r:6,c:13}},
            {s:{r:5,c:14}, e:{r:6,c:14}},
            {s:{r:5,c:15}, e:{r:6,c:15}},
            {s:{r:5,c:16}, e:{r:5,c:18}},
            {s:{r:4,c:19}, e:{r:4,c:20}},
            {s:{r:5,c:19}, e:{r:5,c:20}},
            {s:{r:4,c:21}, e:{r:4,c:22}},
            {s:{r:5,c:21}, e:{r:6,c:21}},
            {s:{r:5,c:22}, e:{r:6,c:22}},
            {s:{r:4,c:23}, e:{r:6,c:23}},
            {s:{r:3,c:24}, e:{r:6,c:24}},
            {s:{r:3,c:25}, e:{r:4,c:27}},
            {s:{r:5,c:25}, e:{r:6,c:25}},
            {s:{r:5,c:26}, e:{r:6,c:26}},
            {s:{r:5,c:27}, e:{r:6,c:27}},
            {s:{r:3,c:28}, e:{r:4,c:29}},
            {s:{r:5,c:28}, e:{r:6,c:28}},
            {s:{r:5,c:29}, e:{r:6,c:29}},
            {s:{r:3,c:30}, e:{r:6,c:30}}
        ], 31, kibDTitleRows.length, kibDRows.length, true);
        wsKibD['!merges'].push(...getKibSignatureMerges(kibDSignStartRow, 31, 21, 1, 6, 30));

        applyKemitraanMasterSheetStyling(wsKibD, kibDRows.length, 31, 17, kibDTitleRows.length, true);
        applySignatureBlockStyling(wsKibD, kibDSignStartRow, 31);
        if (filterCat === 'all' || filterCat === 'KIB D') {
            XLSX.utils.book_append_sheet(wb, wsKibD, filterCat === 'all' ? "5. KIB D - Jaringan" : "KIB D - Jalan & Jaringan");
        }

        // ========================================================================
        // 6. KIB E (ASET TETAP LAINNYA) - FORMAT KHUSUS MITRA (32 KOLOM)
        // ========================================================================
        const kibETitleRows = getKemitraanKibTitleRows("ASET TETAP LAINNYA", yearLabel, filterTw, skemaLabel);
        const kibERows = [
            ...kibETitleRows,
            // r3: Main Banner (32 kolom)
            [
                "NO",
                "ASET KEMITRAAN (AKUN 1.5.2)", "", "", "", "", "",
                "RINCIAN ASET KEMITRAAN SESUAI PKS / PERJANJIAN KERJA SAMA / " + yearLabel,
                "", "", "", "", "", "", "", "", "", "",
                "", "", "", "", "", "", "",
                "RUANG /\nPEMEGANG",
                "PIHAK PENYEDIA / MITRA", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub-Banner Level 1 (32 kolom)
            [
                "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH TAKSIRAN (Rp)",
                "NILAI ASET WAJAR (Rp)",
                "NAMA BARANG\n(Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang\n(Kode Sub Sub Rincian Objek PMDN 108)",
                "BUKU PERPUSTAKAAN", "", "",
                "Barang Bercorak Kesenian / Kebudayaan", "", "", "",
                "Hewan Ternak / Tumbuhan", "", "",
                "Riwayat Kerja Sama / PKS", "",
                "VOLUME", "",
                "Nilai Barang (Rp)", "",
                "",
                "", "", "",
                "", "",
                ""
            ],
            // r5: Sub-Banner Level 2 (32 kolom)
            [
                "",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "", "",
                "",
                "",
                "Judul", "Pencipta", "Spesifikasi",
                "Asal Daerah", "Pencipta", "Spesifikasi", "Bahan",
                "Ukuran (m/cm)", "Judul", "Spesifikasi",
                "PKS", "",
                "Jumlah Barang", "Nama Satuan Barang",
                "Nilai Satuan Barang (Rp)", "Total Nilai Barang (Rp)",
                "",
                "Nama Mitra Rekanan", "Pimpinan Mitra", "Alamat Mitra",
                "Nama", "NIP",
                ""
            ],
            // r6: Technical Sub Detail (Level 4)
            [
                "",
                "", "", "", "", "", "",
                "",
                "",
                "", "", "",
                "", "", "", "",
                "", "", "",
                "Nomor", "Tanggal",
                "", "",
                "", "",
                "",
                "", "", "",
                "", "",
                ""
            ],
            // r7: Column Numbers (32 kolom: 1-7, 8-25, 26-32)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26", "27", "28", "29", "30", "31", "32"
            ]
        ];

        const kibEGroups = {};
        categories['KIB E'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.5.2.01.01.02');
            if (!kibEGroups[groupKey]) kibEGroups[groupKey] = [];
            kibEGroups[groupKey].push(item);
        });

        let globalKibENo = 1;
        let kibETotalAnggaran = 0, kibETotalRealisasi = 0, kibETotalUnit = 0, kibETotalNilaiBarang = 0;

        Object.keys(kibEGroups).forEach(groupKey => {
            const groupItems = kibEGroups[groupKey];
            let groupAnggaranTotal = 0;
            let groupRealisasiTotal = 0;

            groupItems.forEach(it => {
                const k = it.kemitraan || {};
                const val = typeof k.nilai_aset === 'number' ? k.nilai_aset : (parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0);
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || val));
                groupRealisasiTotal += val;
            });

            kibETotalAnggaran += groupAnggaranTotal;
            kibETotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                const k = item.kemitraan || {};
                const spec = getSafeSpec(item);
                const subLainnyaItems = (spec.lainnya_items && Array.isArray(spec.lainnya_items) && spec.lainnya_items.length > 0)
                    ? spec.lainnya_items
                    : null;

                if (subLainnyaItems) {
                    subLainnyaItems.forEach((lItem) => {
                        const qty = Math.max(1, parseInt(lItem.lainnya_jumlah) || parseInt(lItem.lainnya_jumlah_barang) || 1);
                        const nilaiSatuan = parseFloat(lItem.lainnya_nilai_satuan) || (parseFloat(k.nilai_aset) / qty) || 0;
                        const adminProyek = parseFloat(lItem.lainnya_administrasi_proyek) || 0;
                        const totalNilaiBarang = (qty * nilaiSatuan) + adminProyek;
                        const ruangUnit = lItem.ruang_pemegang_lainnya || lItem.ruang_pemegang || item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : 'RSUD dr. H. Koesnandi');

                        kibETotalUnit += qty;
                        kibETotalNilaiBarang += totalNilaiBarang;

                        const subType = lItem.kib_e_sub_type || spec.kib_e_sub_type || (lItem.lainnya_buku_judul || lItem.lainnya_pencipta ? 'buku' : (lItem.lainnya_asal_daerah || lItem.lainnya_bahan ? 'kesenian' : (lItem.lainnya_hewan_jenis ? 'hewan_tumbuhan' : 'buku')));

                        const judulBuku = (subType === 'buku') ? (lItem.lainnya_buku_judul || lItem.lainnya_judul || lItem.lainnya_nama_barang || item.nama_barang || '-') : '-';
                        const penciptaBuku = (subType === 'buku') ? (lItem.lainnya_buku_pencipta || lItem.lainnya_pencipta || '-') : '-';
                        const spesifikasiBuku = (subType === 'buku') ? (lItem.lainnya_buku_spesifikasi || lItem.lainnya_spesifikasi || '-') : '-';

                        const asalKesenian = (subType === 'kesenian') ? (lItem.lainnya_kesenian_asal || lItem.lainnya_asal_daerah || '-') : '-';
                        const penciptaKesenian = (subType === 'kesenian') ? (lItem.lainnya_kesenian_pencipta || lItem.lainnya_pencipta || '-') : '-';
                        const spesifikasiKesenian = (subType === 'kesenian') ? (lItem.lainnya_kesenian_spesifikasi || lItem.lainnya_spesifikasi || '-') : '-';
                        const bahanKesenian = (subType === 'kesenian') ? (lItem.lainnya_kesenian_bahan || lItem.lainnya_bahan || '-') : '-';

                        const ukuranHewan = (subType === 'hewan_tumbuhan') ? (lItem.lainnya_ukuran || '-') : '-';
                        const judulHewan = (subType === 'hewan_tumbuhan') ? (lItem.lainnya_hewan_jenis || lItem.lainnya_judul || item.nama_barang || '-') : '-';
                        const spesifikasiHewan = (subType === 'hewan_tumbuhan') ? (lItem.lainnya_hewan_spesifikasi || lItem.lainnya_spesifikasi || '-') : '-';

                        const col1to7 = buildKemitraanCol1to7(item, globalKibENo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'ASET TETAP LAINNYA');
                        if (isFirstRowInGroup) { globalKibENo++; isFirstRowInGroup = false; }

                        kibERows.push([
                            ...col1to7,
                            lItem.lainnya_nama_barang || item.nama_barang || '-',
                            lItem.lainnya_kode_barang || spec.lainnya_kode_barang || item.kode_barang || '1.5.2.01.01.02.005',
                            judulBuku,
                            penciptaBuku,
                            spesifikasiBuku,
                            asalKesenian,
                            penciptaKesenian,
                            spesifikasiKesenian,
                            bahanKesenian,
                            ukuranHewan,
                            judulHewan,
                            spesifikasiHewan,
                            ...getKemitraanKontrakCols(item),
                            qty,
                            lItem.lainnya_satuan || item.satuan || 'Unit',
                            nilaiSatuan,
                            totalNilaiBarang,
                            ruangUnit,
                            ...getKemitraanStep4Cols(item)
                        ]);
                    });
                } else {
                    const totalVal = typeof k.nilai_aset === 'number' ? k.nilai_aset : (parseFloat(item.total_realisasi_num) || parseFloat(item.total_realisasi) || 0);
                    const nilaiSatuan = typeof item.harga_satuan_num === 'number' ? item.harga_satuan_num : (parseFloat(item.harga_satuan) || totalVal);
                    const adminProyek = typeof item.biaya_administrasi_proyek_num === 'number' ? item.biaya_administrasi_proyek_num : (parseFloat(item.biaya_administrasi_proyek) || 0);
                    const jumlahBarang = typeof k.jumlah_volume === 'number' ? k.jumlah_volume : (parseInt(item.jumlah_volume) || 1);
                    const totalNilaiBarang = totalVal || ((jumlahBarang * nilaiSatuan) + adminProyek);
                    const ruangUnit = item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : 'RSUD dr. H. Koesnandi');

                    kibETotalUnit += jumlahBarang;
                    kibETotalNilaiBarang += totalNilaiBarang;

                    const col1to7 = buildKemitraanCol1to7(item, globalKibENo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'ASET TETAP LAINNYA');
                    if (isFirstRowInGroup) { globalKibENo++; isFirstRowInGroup = false; }

                    kibERows.push([
                        ...col1to7,
                        item.nama_barang || '-',
                        spec.lainnya_kode_barang || item.kode_barang || '1.5.2.01.01.02.005',
                        spec.buku_judul || item.nama_barang || '-',
                        spec.buku_pencipta || '-',
                        spec.buku_spesifikasi || spec.spesifikasi || '-',
                        spec.kesenian_asal || '-',
                        spec.kesenian_pencipta || '-',
                        spec.kesenian_spesifikasi || '-',
                        spec.kesenian_bahan || '-',
                        spec.hewan_ukuran || '-',
                        spec.hewan_jenis || item.nama_barang || '-',
                        spec.hewan_spesifikasi || '-',
                        ...getKemitraanKontrakCols(item),
                        jumlahBarang,
                        item.satuan || 'Unit',
                        nilaiSatuan,
                        totalNilaiBarang,
                        ruangUnit,
                        ...getKemitraanStep4Cols(item)
                    ]);
                }
            });
        });

        // Baris Footer Total KIB E (32 Kolom)
        const kibEFooterRow = Array(32).fill("");
        kibEFooterRow[0] = "JUMLAH";
        kibEFooterRow[5] = kibETotalAnggaran;
        kibEFooterRow[6] = kibETotalRealisasi;
        kibEFooterRow[21] = kibETotalUnit;
        kibEFooterRow[24] = kibETotalNilaiBarang;
        kibERows.push(kibEFooterRow);

        const kibESignStartRow = kibERows.length;
        const kibESignRows = buildKemitraanSignRows(32, 21, 1);
        kibESignRows.forEach(r => kibERows.push(r));

        const wsKibE = XLSX.utils.aoa_to_sheet(kibERows);
        wsKibE['!cols'] = Array(32).fill({wch: 18});
        wsKibE['!cols'][0] = {wch: 6};
        wsKibE['!cols'][1] = {wch: 14}; wsKibE['!cols'][2] = {wch: 26};
        wsKibE['!cols'][3] = {wch: 18}; wsKibE['!cols'][4] = {wch: 32};
        wsKibE['!cols'][5] = {wch: 22}; wsKibE['!cols'][6] = {wch: 22};
        wsKibE['!cols'][7] = {wch: 32}; wsKibE['!cols'][8] = {wch: 22};
        wsKibE['!cols'][9] = {wch: 22}; wsKibE['!cols'][10] = {wch: 20};
        wsKibE['!cols'][11] = {wch: 24}; wsKibE['!cols'][12] = {wch: 18};
        wsKibE['!cols'][13] = {wch: 20}; wsKibE['!cols'][14] = {wch: 24};
        wsKibE['!cols'][15] = {wch: 18}; wsKibE['!cols'][16] = {wch: 16};
        wsKibE['!cols'][17] = {wch: 20}; wsKibE['!cols'][18] = {wch: 24};
        wsKibE['!cols'][19] = {wch: 22}; wsKibE['!cols'][20] = {wch: 14};
        wsKibE['!cols'][21] = {wch: 16}; wsKibE['!cols'][22] = {wch: 18};
        wsKibE['!cols'][23] = {wch: 22}; wsKibE['!cols'][24] = {wch: 22};
        wsKibE['!cols'][25] = {wch: 20};
        wsKibE['!cols'][26] = {wch: 28}; wsKibE['!cols'][27] = {wch: 24};
        wsKibE['!cols'][28] = {wch: 30}; wsKibE['!cols'][29] = {wch: 24};
        wsKibE['!cols'][30] = {wch: 22}; wsKibE['!cols'][31] = {wch: 26};

        wsKibE['!merges'] = getKemitraanKibMerges([
            {s:{r:3,c:0}, e:{r:6,c:0}},
            {s:{r:3,c:1}, e:{r:3,c:6}},
            {s:{r:4,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},
            {s:{r:5,c:2}, e:{r:6,c:2}},
            {s:{r:4,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},
            {s:{r:5,c:4}, e:{r:6,c:4}},
            {s:{r:4,c:5}, e:{r:6,c:5}},
            {s:{r:4,c:6}, e:{r:6,c:6}},
            {s:{r:3,c:7}, e:{r:3,c:24}},
            {s:{r:4,c:7}, e:{r:6,c:7}},
            {s:{r:4,c:8}, e:{r:6,c:8}},
            {s:{r:4,c:9}, e:{r:4,c:11}},
            {s:{r:5,c:9}, e:{r:6,c:9}},
            {s:{r:5,c:10}, e:{r:6,c:10}},
            {s:{r:5,c:11}, e:{r:6,c:11}},
            {s:{r:4,c:12}, e:{r:4,c:15}},
            {s:{r:5,c:12}, e:{r:6,c:12}},
            {s:{r:5,c:13}, e:{r:6,c:13}},
            {s:{r:5,c:14}, e:{r:6,c:14}},
            {s:{r:5,c:15}, e:{r:6,c:15}},
            {s:{r:4,c:16}, e:{r:4,c:18}},
            {s:{r:5,c:16}, e:{r:6,c:16}},
            {s:{r:5,c:17}, e:{r:6,c:17}},
            {s:{r:5,c:18}, e:{r:6,c:18}},
            {s:{r:4,c:19}, e:{r:4,c:20}},
            {s:{r:5,c:19}, e:{r:5,c:20}},
            {s:{r:4,c:21}, e:{r:4,c:22}},
            {s:{r:5,c:21}, e:{r:6,c:21}},
            {s:{r:5,c:22}, e:{r:6,c:22}},
            {s:{r:4,c:23}, e:{r:4,c:24}},
            {s:{r:5,c:23}, e:{r:6,c:23}},
            {s:{r:5,c:24}, e:{r:6,c:24}},
            {s:{r:3,c:25}, e:{r:6,c:25}},
            {s:{r:3,c:26}, e:{r:4,c:28}},
            {s:{r:5,c:26}, e:{r:6,c:26}},
            {s:{r:5,c:27}, e:{r:6,c:27}},
            {s:{r:5,c:28}, e:{r:6,c:28}},
            {s:{r:3,c:29}, e:{r:4,c:30}},
            {s:{r:5,c:29}, e:{r:6,c:29}},
            {s:{r:5,c:30}, e:{r:6,c:30}},
            {s:{r:3,c:31}, e:{r:6,c:31}}
        ], 32, kibETitleRows.length, kibERows.length, true);
        wsKibE['!merges'].push(...getKibSignatureMerges(kibESignStartRow, 32, 21, 1, 6, 31));

        applyKemitraanMasterSheetStyling(wsKibE, kibERows.length, 32, 18, kibETitleRows.length, true);
        applySignatureBlockStyling(wsKibE, kibESignStartRow, 32);
        if (filterCat === 'all' || filterCat === 'KIB E') {
            XLSX.utils.book_append_sheet(wb, wsKibE, filterCat === 'all' ? "6. KIB E - Aset Lainnya" : "KIB E - Aset Lainnya");
        }

        // ========================================================================
        // 7. EXTRACOM (BARANG EKSTRAKOMTABEL < Rp 300.000) - 29 KOLOM
        // ========================================================================
        const extracomTitleRows = getKemitraanKibTitleRows("BARANG EKSTRAKOMTABEL (< Rp 300.000)", yearLabel, filterTw, skemaLabel);
        const extracomRows = [
            ...extracomTitleRows,
            // r3: Main Banner (29 kolom)
            [
                "NO",
                "ASET KEMITRAAN (AKUN 1.5.2)", "", "", "", "", "",
                "RINCIAN ASET EKSTRAKOMTABEL SESUAI PKS / PERJANJIAN KERJA SAMA / " + yearLabel,
                "", "", "", "", "", "", "", "", "", "", "", "", "",
                "RUANG /\nPEMEGANG",
                "PIHAK PENYEDIA / MITRA", "", "",
                "Pejabat Pembuat Komitmen", "",
                "KET."
            ],
            // r4: Sub Banner (Level 2)
            [
                "",
                "Jenis Aset (PMDN 108)", "",
                "Sub Rincian Objek (PMDN 108)", "",
                "JUMLAH TAKSIRAN (Rp)",
                "NILAI ASET WAJAR (Rp)",
                "NAMA BARANG\n(Uraian Sub Sub Rincian Objek PMDN 108)",
                "Kode Barang\n(Kode Sub Sub Rincian Objek PMDN 108)",
                "Merk", "Type", "Ukuran / Spesifikasi",
                "No. Pabrik",
                "BAHAN", "Tahun Perolehan",
                "Riwayat Kerja Sama / PKS", "",
                "Kondisi\n(B,KB,RB)",
                "VOLUME", "",
                "Nilai Barang (Rp)", "",
                "",
                "", "", "",
                "", "",
                ""
            ],
            // r5: Sub Header (Level 3)
            [
                "",
                "Kode", "Nama Jenis Aset",
                "Kode", "Nama Uraian Sub Rincian Objek",
                "", "",
                "", "", "", "", "", "",
                "", "",
                "PKS", "",
                "",
                "Jumlah Barang", "Nama Satuan Barang",
                "Nilai Satuan Barang (Rp)", "Total Nilai Barang (Rp)",
                "",
                "Nama Mitra Rekanan", "Pimpinan Mitra", "Alamat Mitra",
                "Nama", "NIP",
                ""
            ],
            // r6: Technical Sub Detail (Level 4)
            [
                "",
                "", "", "", "", "", "",
                "", "", "", "", "", "",
                "", "",
                "Nomor", "Tanggal",
                "",
                "", "",
                "", "",
                "",
                "", "", "",
                "", "",
                ""
            ],
            // r7: Column Numbers (1 s/d 29)
            [
                "1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15",
                "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26", "27", "28", "29"
            ]
        ];

        const extracomGroups = {};
        categories['EXTRACOM'].forEach(item => {
            const groupKey = getAstapGroupKey(item, '1.5.2.01.01.04');
            if (!extracomGroups[groupKey]) extracomGroups[groupKey] = [];
            extracomGroups[groupKey].push(item);
        });

        let globalExtracomNo = 1;
        let extTotalAnggaran = 0, extTotalRealisasi = 0, extTotalUnit = 0, extTotalNilaiBarang = 0;

        Object.keys(extracomGroups).forEach(groupKey => {
            const groupItems = extracomGroups[groupKey];
            let groupAnggaranTotal = 0;
            let groupRealisasiTotal = 0;

            groupItems.forEach(it => {
                const k = it.kemitraan || {};
                const val = typeof k.nilai_aset === 'number' ? k.nilai_aset : (parseFloat(it.total_realisasi_num) || parseFloat(it.total_realisasi) || 0);
                groupAnggaranTotal += (typeof it.anggaran_num === 'number' ? it.anggaran_num : (parseFloat(it.jumlah_anggaran) || val));
                groupRealisasiTotal += val;
            });

            extTotalAnggaran += groupAnggaranTotal;
            extTotalRealisasi += groupRealisasiTotal;

            let isFirstRowInGroup = true;

            groupItems.forEach((item) => {
                const k = item.kemitraan || {};
                const spec = getSafeSpec(item);
                const subMesinItems = (spec.mesin_items && Array.isArray(spec.mesin_items) && spec.mesin_items.length > 0)
                    ? spec.mesin_items
                    : null;
                const subLainnyaItems = (spec.lainnya_items && Array.isArray(spec.lainnya_items) && spec.lainnya_items.length > 0)
                    ? spec.lainnya_items
                    : null;

                if (subMesinItems) {
                    subMesinItems.forEach((mItem) => {
                        const qty = Math.max(1, parseInt(mItem.mesin_jumlah_barang) || 1);
                        const nilaiSatuan = parseFloat(mItem.mesin_nilai_satuan) || (parseFloat(k.nilai_aset) / qty) || 0;
                        const adminProyek = parseFloat(mItem.mesin_administrasi_proyek) || 0;
                        const totalNilaiBarang = (qty * nilaiSatuan) + adminProyek;

                        extTotalUnit += qty;
                        extTotalNilaiBarang += totalNilaiBarang;

                        const rawKondisi = mItem.mesin_kondisi || item.kondisi || 'Baik';
                        const kondisiLabel = (rawKondisi === 'B' || rawKondisi === 'Baik') ? 'Baik' 
                                           : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                           : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));
                        const ruangUnit = mItem.ruang_pemegang || spec.ruang_pemegang || item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : 'RSUD dr. H. Koesnandi');

                        const col1to7 = buildKemitraanCol1to7(item, globalExtracomNo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'BARANG EKSTRAKOMTABEL');
                        if (isFirstRowInGroup) { globalExtracomNo++; isFirstRowInGroup = false; }

                        extracomRows.push([
                            ...col1to7,
                            mItem.mesin_nama_barang || item.nama_barang || '-',
                            mItem.mesin_kode_barang || spec.mesin_kode_barang || item.kode_barang || '1.5.2.01.01.04.002',
                            mItem.mesin_merk || spec.merk || item.merk || '-',
                            mItem.mesin_type || spec.type || item.type || '-',
                            mItem.mesin_ukuran || spec.ukuran || item.ukuran || '-',
                            mItem.mesin_no_pabrik || spec.no_pabrik || item.no_pabrik || '-',
                            mItem.mesin_bahan || spec.bahan || item.bahan || '-',
                            mItem.mesin_tahun_pembuatan || spec.tahun_pembuatan || item.tahun_perolehan || '-',
                            ...getKemitraanKontrakCols(item),
                            kondisiLabel,
                            qty,
                            mItem.mesin_satuan || item.satuan || 'Unit',
                            nilaiSatuan,
                            totalNilaiBarang,
                            ruangUnit,
                            ...getKemitraanStep4Cols(item)
                        ]);
                    });
                } else if (subLainnyaItems) {
                    subLainnyaItems.forEach((lItem) => {
                        const qty = Math.max(1, parseInt(lItem.lainnya_jumlah) || parseInt(lItem.lainnya_jumlah_barang) || 1);
                        const nilaiSatuan = parseFloat(lItem.lainnya_nilai_satuan) || (parseFloat(k.nilai_aset) / qty) || 0;
                        const adminProyek = parseFloat(lItem.lainnya_administrasi_proyek) || 0;
                        const totalNilaiBarang = (qty * nilaiSatuan) + adminProyek;

                        extTotalUnit += qty;
                        extTotalNilaiBarang += totalNilaiBarang;

                        const rawKondisi = lItem.lainnya_kondisi || item.kondisi || 'Baik';
                        const kondisiLabel = (rawKondisi === 'B' || rawKondisi === 'Baik') ? 'Baik' 
                                           : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                           : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));
                        const ruangUnit = lItem.ruang_pemegang_lainnya || lItem.ruang_pemegang || item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : 'RSUD dr. H. Koesnandi');

                        const col1to7 = buildKemitraanCol1to7(item, globalExtracomNo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'BARANG EKSTRAKOMTABEL');
                        if (isFirstRowInGroup) { globalExtracomNo++; isFirstRowInGroup = false; }

                        extracomRows.push([
                            ...col1to7,
                            lItem.lainnya_nama_barang || item.nama_barang || '-',
                            lItem.lainnya_kode_barang || spec.lainnya_kode_barang || item.kode_barang || '1.5.2.01.01.02.005',
                            lItem.lainnya_judul || spec.judul || '-',
                            lItem.lainnya_pencipta || spec.pencipta || '-',
                            lItem.lainnya_ukuran || spec.ukuran || lItem.lainnya_spesifikasi || '-',
                            '-',
                            lItem.lainnya_bahan || spec.bahan || '-',
                            lItem.lainnya_tahun || spec.tahun || item.tahun_perolehan || '-',
                            ...getKemitraanKontrakCols(item),
                            kondisiLabel,
                            qty,
                            lItem.lainnya_satuan || item.satuan || 'Buah',
                            nilaiSatuan,
                            totalNilaiBarang,
                            ruangUnit,
                            ...getKemitraanStep4Cols(item)
                        ]);
                    });
                } else {
                    const qty = parseInt(k.jumlah_volume) || parseInt(item.jumlah_volume) || 1;
                    const totalVal = typeof k.nilai_aset === 'number' ? k.nilai_aset : (parseFloat(item.total_realisasi_num) || parseFloat(item.total_realisasi) || 0);
                    const nilaiSatuan = typeof item.harga_satuan_num === 'number' ? item.harga_satuan_num : (parseFloat(item.harga_satuan) || (totalVal / qty));
                    const adminProyek = typeof item.biaya_administrasi_proyek_num === 'number' ? item.biaya_administrasi_proyek_num : (parseFloat(item.biaya_administrasi_proyek) || 0);
                    const totalNilaiBarang = totalVal || ((qty * nilaiSatuan) + adminProyek);
                    const ruangUnit = item.ruang_unit || (item.registers && item.registers.length > 0 ? item.registers[0].ruang_pemegang : 'RSUD dr. H. Koesnandi');

                    extTotalUnit += qty;
                    extTotalNilaiBarang += totalNilaiBarang;

                    const rawKondisi = item.kondisi || 'Baik';
                    const kondisiLabel = (rawKondisi === 'B' || rawKondisi === 'Baik') ? 'Baik' 
                                       : (rawKondisi === 'KB' || rawKondisi === 'Kurang Baik' ? 'Kurang Baik' 
                                       : (rawKondisi === 'RB' || rawKondisi === 'Rusak Berat' ? 'Rusak Berat' : rawKondisi));

                    const col1to7 = buildKemitraanCol1to7(item, globalExtracomNo, isFirstRowInGroup, groupAnggaranTotal, groupRealisasiTotal, '1.5.2', 'BARANG EKSTRAKOMTABEL');
                    if (isFirstRowInGroup) { globalExtracomNo++; isFirstRowInGroup = false; }

                    extracomRows.push([
                        ...col1to7,
                        item.nama_barang || '-',
                        spec.mesin_kode_barang || spec.lainnya_kode_barang || item.kode_barang || '1.5.2.01.01.04.002',
                        spec.merk || item.merk || '-',
                        spec.type || item.type || '-',
                        spec.ukuran || item.ukuran || spec.spesifikasi || '-',
                        spec.no_pabrik || item.no_pabrik || '-',
                        spec.bahan || item.bahan || '-',
                        spec.tahun_pembuatan || spec.tahun || item.tahun_perolehan || '-',
                        ...getKemitraanKontrakCols(item),
                        kondisiLabel,
                        qty,
                        item.satuan || 'Unit',
                        nilaiSatuan,
                        totalNilaiBarang,
                        ruangUnit,
                        ...getKemitraanStep4Cols(item)
                    ]);
                }
            });
        });

        // Baris Footer Total Extracom (29 Kolom)
        const extracomFooterRow = Array(29).fill("");
        extracomFooterRow[0] = "JUMLAH";
        extracomFooterRow[5] = extTotalAnggaran;
        extracomFooterRow[6] = extTotalRealisasi;
        extracomFooterRow[18] = extTotalUnit;
        extracomFooterRow[21] = extTotalNilaiBarang;
        extracomRows.push(extracomFooterRow);

        const extracomSignStartRow = extracomRows.length;
        const extracomSignRows = buildKemitraanSignRows(29, 23, 1);
        extracomSignRows.forEach(r => extracomRows.push(r));

        const wsExtracom = XLSX.utils.aoa_to_sheet(extracomRows);
        wsExtracom['!cols'] = Array(29).fill({wch: 18});
        wsExtracom['!cols'][0] = {wch: 6};
        wsExtracom['!cols'][1] = {wch: 14}; wsExtracom['!cols'][2] = {wch: 26};
        wsExtracom['!cols'][3] = {wch: 18}; wsExtracom['!cols'][4] = {wch: 32};
        wsExtracom['!cols'][5] = {wch: 22}; wsExtracom['!cols'][6] = {wch: 22};
        wsExtracom['!cols'][7] = {wch: 32}; wsExtracom['!cols'][8] = {wch: 22};
        wsExtracom['!cols'][9] = {wch: 18}; wsExtracom['!cols'][10] = {wch: 18};
        wsExtracom['!cols'][11] = {wch: 18}; wsExtracom['!cols'][12] = {wch: 18};
        wsExtracom['!cols'][13] = {wch: 16}; wsExtracom['!cols'][14] = {wch: 16};
        wsExtracom['!cols'][15] = {wch: 24}; wsExtracom['!cols'][16] = {wch: 14};
        wsExtracom['!cols'][17] = {wch: 14}; wsExtracom['!cols'][18] = {wch: 14};
        wsExtracom['!cols'][19] = {wch: 16}; wsExtracom['!cols'][20] = {wch: 22};
        wsExtracom['!cols'][21] = {wch: 22}; wsExtracom['!cols'][22] = {wch: 24};
        wsExtracom['!cols'][23] = {wch: 28}; wsExtracom['!cols'][24] = {wch: 24};
        wsExtracom['!cols'][25] = {wch: 28}; wsExtracom['!cols'][26] = {wch: 24};
        wsExtracom['!cols'][27] = {wch: 22}; wsExtracom['!cols'][28] = {wch: 26};

        wsExtracom['!merges'] = getKemitraanKibMerges([
            {s:{r:3,c:0}, e:{r:6,c:0}},
            {s:{r:3,c:1}, e:{r:3,c:6}},
            {s:{r:4,c:1}, e:{r:4,c:2}},
            {s:{r:5,c:1}, e:{r:6,c:1}},
            {s:{r:5,c:2}, e:{r:6,c:2}},
            {s:{r:4,c:3}, e:{r:4,c:4}},
            {s:{r:5,c:3}, e:{r:6,c:3}},
            {s:{r:5,c:4}, e:{r:6,c:4}},
            {s:{r:4,c:5}, e:{r:6,c:5}},
            {s:{r:4,c:6}, e:{r:6,c:6}},
            {s:{r:3,c:7}, e:{r:3,c:21}},
            {s:{r:4,c:7}, e:{r:6,c:7}},
            {s:{r:4,c:8}, e:{r:6,c:8}},
            {s:{r:4,c:9}, e:{r:6,c:9}},
            {s:{r:4,c:10}, e:{r:6,c:10}},
            {s:{r:4,c:11}, e:{r:6,c:11}},
            {s:{r:4,c:12}, e:{r:6,c:12}},
            {s:{r:4,c:13}, e:{r:6,c:13}},
            {s:{r:4,c:14}, e:{r:6,c:14}},
            {s:{r:4,c:15}, e:{r:4,c:16}},
            {s:{r:5,c:15}, e:{r:5,c:16}},
            {s:{r:4,c:17}, e:{r:6,c:17}},
            {s:{r:4,c:18}, e:{r:4,c:19}},
            {s:{r:5,c:18}, e:{r:6,c:18}},
            {s:{r:5,c:19}, e:{r:6,c:19}},
            {s:{r:4,c:20}, e:{r:4,c:21}},
            {s:{r:5,c:20}, e:{r:6,c:20}},
            {s:{r:5,c:21}, e:{r:6,c:21}},
            {s:{r:3,c:22}, e:{r:6,c:22}},
            {s:{r:3,c:23}, e:{r:4,c:25}},
            {s:{r:5,c:23}, e:{r:6,c:23}},
            {s:{r:5,c:24}, e:{r:6,c:24}},
            {s:{r:5,c:25}, e:{r:6,c:25}},
            {s:{r:3,c:26}, e:{r:4,c:27}},
            {s:{r:5,c:26}, e:{r:6,c:26}},
            {s:{r:5,c:27}, e:{r:6,c:27}},
            {s:{r:3,c:28}, e:{r:6,c:28}}
        ], 29, extracomTitleRows.length, extracomRows.length, true);
        wsExtracom['!merges'].push(...getKibSignatureMerges(extracomSignStartRow, 29, 23, 1, 6, 28));

        applyKemitraanMasterSheetStyling(wsExtracom, extracomRows.length, 29, 15, extracomTitleRows.length, true);
        applySignatureBlockStyling(wsExtracom, extracomSignStartRow, 29);
        if (filterCat === 'all' || filterCat === 'EXTRACOM') {
            XLSX.utils.book_append_sheet(wb, wsExtracom, filterCat === 'all' ? "7. Extracom" : "Extracom - Barang Ekstrakomtabel");
        }

        // Tulis Berkas Excel dan Simpan (Khusus Kemitraan: Lengkap 7 Sheet: Rekap, KIB A s/d E & Extracom)
        const twSlug = filterTw === 'all' ? 'TAHUNAN' : filterTw.replace(/[\s_]/g, '');
        const skemaSlug = filterSkema === 'all' ? 'SEMUA_SKEMA' : filterSkema.toUpperCase();
        const catSlug = filterCat === 'all' ? 'LENGKAP_7SHEET' : filterCat.replace(/[\s_]/g, '');
        const fileName = `BUKU_ASET_KEMITRAAN_AKUN_152_RSDK_${skemaSlug}_${catSlug}_${yearLabel}_${twSlug}.xlsx`;

        XLSX.writeFile(wb, fileName);
        setTimeout(() => { isExportingKemitraan = false; }, 1500);
    }

    // ============================================================================
    // MODUL EKSPOR EXCEL KHUSUS: BELANJA BARANG (AKUN 5.1.02 / OPERASIONAL RUANGAN)
    // STANDAR DATA ASTAP: DEEP NAVY (#1E3A8A), SOFT BLUE (#93C5FD), CALIBRI FONT
    // ============================================================================
    let isExportingBelanjaBarang = false;

    function applyBelanjaBarangTableStyling(ws, rowCount, colCount, titleRowCount = 4, totalRowIdx = -1, signStartRow = -1, currencyCols = [], dateCols = [], centerCols = []) {
        const thinBorder = {
            top: { style: "thin", color: { rgb: "64748B" } },
            bottom: { style: "thin", color: { rgb: "64748B" } },
            left: { style: "thin", color: { rgb: "64748B" } },
            right: { style: "thin", color: { rgb: "64748B" } }
        };

        const doubleBottomBorder = {
            top: { style: "thin", color: { rgb: "0F172A" } },
            bottom: { style: "double", color: { rgb: "0F172A" } },
            left: { style: "thin", color: { rgb: "64748B" } },
            right: { style: "thin", color: { rgb: "64748B" } }
        };

        for (let r = 0; r < rowCount; r++) {
            if (signStartRow > 0 && r >= signStartRow) continue;

            for (let c = 0; c < colCount; c++) {
                const cellRef = getColName(c) + (r + 1);
                if (!ws[cellRef]) ws[cellRef] = { v: "", t: "s" };
                const cell = ws[cellRef];

                let fill = "FFFFFF";
                let fontColor = "0F172A";
                let bold = false;
                let align = "left";
                let border = thinBorder;
                let fontSize = 9.5;
                let numFmt = null;

                // 1. Baris Judul
                if (r < titleRowCount) {
                    fill = "FFFFFF";
                    fontColor = "0F172A";
                    bold = true;
                    align = "center";
                    fontSize = (r === 0 || r === 1) ? 12 : 11;
                    border = null;
                }
                // 2. Baris Header Tabel (Standar Deep Navy ASTAP)
                else if (r === titleRowCount || r === titleRowCount + 1) {
                    fill = (r === titleRowCount + 1) ? "172554" : "1E3A8A";
                    fontColor = "FFFFFF";
                    bold = true;
                    align = "center";
                    fontSize = (r === titleRowCount + 1) ? 8.5 : 10;
                    border = thinBorder;
                }
                // 3. Baris Total / Footer (Standar Soft Blue ASTAP)
                else if (r === totalRowIdx) {
                    fill = "93C5FD";
                    fontColor = "0F172A";
                    bold = true;
                    fontSize = 10;
                    border = doubleBottomBorder;
                    if (c === 0) align = "center";
                    else if (currencyCols.includes(c)) {
                        align = "right";
                        numFmt = "Rp #,##0.00";
                    } else if (centerCols.includes(c)) {
                        align = "center";
                    } else {
                        align = "left";
                    }
                }
                // 4. Baris Data Biasa (Zebra Soft Slate)
                else {
                    fill = (r % 2 === 0) ? "FFFFFF" : "F8FAFC";
                    if (c === 0 || centerCols.includes(c)) {
                        align = "center";
                    } else if (dateCols.includes(c)) {
                        align = "center";
                    } else if (currencyCols.includes(c)) {
                        align = "right";
                        bold = true;
                        fill = "E0F2FE"; // Aksen Biru Muda ASTAP
                        numFmt = "Rp #,##0.00";
                    } else {
                        align = "left";
                    }
                }

                cell.s = {
                    fill: fill ? { fgColor: { rgb: fill } } : undefined,
                    font: {
                        name: "Calibri",
                        sz: fontSize,
                        bold: bold,
                        color: { rgb: fontColor }
                    },
                    alignment: {
                        horizontal: align,
                        vertical: "center",
                        wrapText: true
                    },
                    border: border || undefined
                };
                if (numFmt) cell.z = numFmt;
            }
        }
    }

    function exportBelanjaBarangToExcel(params = {}) {
        if (isExportingBelanjaBarang) return;
        isExportingBelanjaBarang = true;

        if (typeof XLSX === 'undefined') {
            alert('⚠️ Pustaka Excel sedang dimuat, silakan coba 1 detik lagi...');
            isExportingBelanjaBarang = false;
            return;
        }

        const rawAstaps = window.__simatAstaps || [];
        const wb = XLSX.utils.book_new();

        const filterYear = params.year || 'all';
        const filterTw   = params.triwulan || 'all';
        const filterCat  = params.category || 'all';

        // Filter data belanja barang (Akun 5.1.02)
        const filteredItems = rawAstaps.filter(item => {
            const isBB = item.sumber_dana === 'belanja_barang' || item.sumber_dana === 'belanja_rekening' || item.sumber_dana_raw === 'belanja_barang';
            if (!isBB) return false;

            const matchYear = filterYear === 'all' || String(item.tahun_perolehan) === String(filterYear);
            let matchTw = true;
            if (filterTw !== 'all') {
                const targetKey = filterTw.replace(/[\s_]/g, '').toUpperCase();
                const itemTw = (item.triwulan || 'TWI').replace(/[\s_]/g, '').toUpperCase();
                matchTw = (itemTw === targetKey) ||
                          (targetKey === 'TWI' && itemTw === 'TW1') || (targetKey === 'TW1' && itemTw === 'TWI') ||
                          (targetKey === 'TWII' && itemTw === 'TW2') || (targetKey === 'TW2' && itemTw === 'TWII') ||
                          (targetKey === 'TWIII' && itemTw === 'TW3') || (targetKey === 'TW3' && itemTw === 'TWIII') ||
                          (targetKey === 'TWIV' && itemTw === 'TW4') || (targetKey === 'TW4' && itemTw === 'TWIV');
            }
            return matchYear && matchTw;
        });

        // Tentukan Label Triwulan & Tahun
        let twLabel = "TAHUN ANGGARAN";
        if (filterTw === 'TW I' || filterTw === 'TW1') twLabel = "TRIWULAN I (JANUARI - MARET)";
        else if (filterTw === 'TW II' || filterTw === 'TW2') twLabel = "TRIWULAN II (APRIL - JUNI)";
        else if (filterTw === 'TW III' || filterTw === 'TW3') twLabel = "TRIWULAN III (JULI - SEPTEMBER)";
        else if (filterTw === 'TW IV' || filterTw === 'TW4') twLabel = "TRIWULAN IV (OKTOBER - DESEMBER)";

        const yearLabel = filterYear === 'all' ? (new Date().getFullYear()) : filterYear;
        const signDate  = getReportSignDate(filterTw, filterYear);

        // Cari fallback PPK Belanja Barang (Defensive check)
        let ppkNama = 'BUDI HARTONO, S.Sos';
        let ppkNip  = '19760229 200801 1 010';
        const foundPpk = filteredItems.find(a => {
            const sp = typeof a.spesifikasi_json === 'string' ? (JSON.parse(a.spesifikasi_json || '{}') || {}) : (a.spesifikasi_json || {});
            return (a.ppk_nama && a.ppk_nama !== '-') || (sp.ppk_nama && sp.ppk_nama !== '-');
        });
        if (foundPpk) {
            const sp = typeof foundPpk.spesifikasi_json === 'string' ? (JSON.parse(foundPpk.spesifikasi_json || '{}') || {}) : (foundPpk.spesifikasi_json || {});
            ppkNama = cleanDash(foundPpk.ppk_nama || sp.ppk_nama) || ppkNama;
            ppkNip  = cleanNip(foundPpk.ppk_nip  || sp.ppk_nip)  || ppkNip;
        }

        // Helper Klasifikasi KIB
        function classifyItem(item) {
            let spec = item.spesifikasi_json;
            if (typeof spec === 'string') {
                try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
            }
            const harga = parseFloat(item.harga_satuan) || 0;
            const isItemExtracom = item.is_extracom || spec.is_extracom || (harga > 0 && harga <= 300000);
            if (isItemExtracom) return 'EXTRACOM';

            const kode108 = String(item.kode_barang || (item.jenisAstap ? item.jenisAstap.sub_sub_rincian_objek : '') || '');
            if (kode108.startsWith('1.3.5')) return 'KIB E';
            return 'KIB B';
        }

        // ------------------------------------------------------------------------
        // LEMBAR 1: REKAPITULASI FAKTUR PEMBELIAN (PER TOKO REKANAN - 12 KOLOM)
        // ------------------------------------------------------------------------
        const fakturMap = {};
        filteredItems.forEach(item => {
            const spec = typeof item.spesifikasi_json === 'string' ? (JSON.parse(item.spesifikasi_json || '{}') || {}) : (item.spesifikasi_json || {});
            const toko = cleanDash(item.penyedia_nama || spec.toko_penyedia || spec.rekening_penyedia || 'Pusat Perbekalan RSUD');
            const noFaktur = cleanDash(spec.nomor_faktur || spec.rekening_nomor_faktur || item.bast_dokumen_nomor);
            const tglFaktur = cleanDash(formatAstapDate(spec.tanggal_faktur || spec.rekening_tanggal_faktur || item.bast_dokumen_tanggal || item.created_at));
            const key = item.belanja_barang_id ? `BB_${item.belanja_barang_id}` : (noFaktur !== '-' ? `${toko}_${noFaktur}` : `ASTAP_${item.id}`);

            if (!fakturMap[key]) {
                fakturMap[key] = {
                    toko: toko,
                    nomorFaktur: noFaktur,
                    tanggalFaktur: tglFaktur,
                    bankToko: cleanDash(spec.rekening_bank || spec.bank_toko || item.penyedia_bank),
                    rekeningToko: cleanDash(spec.nomor_rekening || spec.rekening_nomor || item.penyedia_rekening_nomor),
                    ppkNama: cleanDash(item.ppk_nama || spec.ppk_nama) !== '-' ? cleanDash(item.ppk_nama || spec.ppk_nama) : ppkNama,
                    ppkNip: cleanDash(item.ppk_nip || spec.ppk_nip) !== '-' ? cleanDash(item.ppk_nip || spec.ppk_nip) : ppkNip,
                    keterangan: cleanDash(item.keterangan_tambahan || spec.keterangan || spec.rekening_keterangan),
                    itemCount: 0,
                    totalVol: 0,
                    totalNilai: 0,
                    items: []
                };
            }
            const vol = parseInt(item.jumlah_volume || item.volume_satuan) || 1;
            const nilai = typeof item.total_realisasi_num === 'number' ? item.total_realisasi_num : (parseFloat(item.total_realisasi) || (vol * (parseFloat(item.harga_satuan) || 0)));
            fakturMap[key].itemCount += 1;
            fakturMap[key].totalVol += vol;
            fakturMap[key].totalNilai += nilai;
            fakturMap[key].items.push(item);
        });

        const rekapRows = [
            ["PEMERINTAH KABUPATEN BONDOWOSO"],
            ["RUMAH SAKIT UMUM DAERAH DR. H. KOESNANDI"],
            [`REKAPITULASI PEMBELIAN BELANJA BARANG OPERASIONAL (${twLabel})`],
            [`TAHUN ANGGARAN ${yearLabel}`],
            [
                "NO", "NAMA TOKO / REKANAN PENYEDIA", "NOMOR FAKTUR / NOTA", "TANGGAL FAKTUR",
                "BANK TOKO", "NOMOR REKENING TOKO", "JUMLAH ITEM", "TOTAL VOLUME",
                "TOTAL PEMBELIAN (RP)", "PEJABAT PEMBUAT KOMITMEN", "NIP PPK", "KETERANGAN"
            ],
            ["1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12"]
        ];

        let grandFakturItems = 0;
        let grandFakturVol   = 0;
        let grandFakturNilai = 0;
        let fakturIdx = 1;

        Object.values(fakturMap).forEach(f => {
            grandFakturItems += f.itemCount;
            grandFakturVol   += f.totalVol;
            grandFakturNilai += f.totalNilai;

            rekapRows.push([
                fakturIdx++,
                f.toko,
                f.nomorFaktur,
                f.tanggalFaktur,
                f.bankToko,
                f.rekeningToko,
                f.itemCount,
                f.totalVol,
                f.totalNilai,
                f.ppkNama,
                f.ppkNip,
                f.keterangan
            ]);
        });

        const rekapTotalRowIdx = rekapRows.length;
        rekapRows.push([
            "TOTAL KESELURUHAN PEMBELIAN FAKTUR", "", "", "", "", "",
            grandFakturItems,
            grandFakturVol,
            grandFakturNilai,
            "", "", ""
        ]);

        const rekapSignStartRow = rekapRows.length;
        const rekapSignRows = buildKibSignatureRows(12, 8, ppkNama, ppkNip, signDate, 1);
        rekapSignRows.forEach(r => rekapRows.push(r));

        const wsRekap = XLSX.utils.aoa_to_sheet(rekapRows);
        wsRekap['!cols'] = [
            {wch: 6},   // NO
            {wch: 32},  // Toko
            {wch: 24},  // No Faktur
            {wch: 16},  // Tgl Faktur
            {wch: 18},  // Bank
            {wch: 22},  // No Rekening
            {wch: 14},  // Jml Item
            {wch: 16},  // Total Vol
            {wch: 24},  // Total Nilai
            {wch: 26},  // PPK
            {wch: 24},  // NIP
            {wch: 30}   // Ket
        ];
        wsRekap['!merges'] = [
            {s:{r:0,c:0}, e:{r:0,c:11}},
            {s:{r:1,c:0}, e:{r:1,c:11}},
            {s:{r:2,c:0}, e:{r:2,c:11}},
            {s:{r:3,c:0}, e:{r:3,c:11}},
            {s:{r:rekapTotalRowIdx,c:0}, e:{r:rekapTotalRowIdx,c:5}},
            ...getKibSignatureMerges(rekapSignStartRow, 12, 8, 1, 3, 11)
        ];

        applyBelanjaBarangTableStyling(
            wsRekap,
            rekapRows.length,
            12,
            4,
            rekapTotalRowIdx,
            rekapSignStartRow,
            [8],       // Currency
            [3],       // Date
            [0, 6, 7]  // Center
        );
        applySignatureBlockStyling(wsRekap, rekapSignStartRow, 12);

        if (filterCat === 'all' || filterCat === 'REKAP') {
            XLSX.utils.book_append_sheet(wb, wsRekap, filterCat === 'all' ? "1. Rekap Faktur Toko" : "Rekapitulasi Faktur");
        }

        // ------------------------------------------------------------------------
        // HELPER BUILDER UNTUK LEMBAR RINCIAN BARANG (21 KOLOM STANDAR ASTAP)
        // ------------------------------------------------------------------------
        function buildRincianSheet(itemsList, sheetTitle, subTitle = "") {
            const rows = [
                ["PEMERINTAH KABUPATEN BONDOWOSO"],
                ["RUMAH SAKIT UMUM DAERAH DR. H. KOESNANDI"],
                [sheetTitle.toUpperCase()],
                [`${subTitle ? subTitle + ' - ' : ''}${twLabel} TAHUN ANGGARAN ${yearLabel}`],
                [
                    "NO", "TANGGAL FAKTUR", "NAMA TOKO / PENYEDIA", "NOMOR FAKTUR",
                    "NAMA BARANG BELANJA", "KODE BARANG (108)", "REKENING BELANJA (5.1.02)", "KLASIFIKASI KIB",
                    "VOLUME", "SATUAN", "HARGA SATUAN (RP)", "TOTAL REALISASI (RP)",
                    "KONDISI", "LOKASI / RUANGAN", "MODE ALOKASI", "BANK TOKO",
                    "NO. REKENING TOKO", "PPK NAMA", "PPK NIP", "NO. BAST / SP2D", "KETERANGAN"
                ],
                [
                    "1", "2", "3", "4", "5", "6", "7", "8", "9", "10",
                    "11", "12", "13", "14", "15", "16", "17", "18", "19", "20", "21"
                ]
            ];

            let sumVol = 0;
            let sumNilai = 0;

            itemsList.forEach((it, idx) => {
                const spec = typeof it.spesifikasi_json === 'string' ? (JSON.parse(it.spesifikasi_json || '{}') || {}) : (it.spesifikasi_json || {});
                const vol = parseInt(it.jumlah_volume || it.volume_satuan) || 1;
                const harga = parseFloat(it.harga_satuan) || 0;
                const subtotal = typeof it.total_realisasi_num === 'number' ? it.total_realisasi_num : (parseFloat(it.total_realisasi) || (vol * harga));

                sumVol += vol;
                sumNilai += subtotal;

                const toko = cleanDash(it.penyedia_nama || spec.toko_penyedia || spec.rekening_penyedia || 'Pusat Perbekalan RSUD');
                const noFaktur = cleanDash(spec.nomor_faktur || spec.rekening_nomor_faktur || it.bast_dokumen_nomor);
                const tglFaktur = cleanDash(formatAstapDate(spec.tanggal_faktur || spec.rekening_tanggal_faktur || it.bast_dokumen_tanggal || it.created_at));
                const kode108 = cleanDash(it.kode_barang || (it.jenisAstap ? it.jenisAstap.sub_sub_rincian_objek : ''));
                const rekBelanja = cleanDash(it.rekening_kode || spec.rekening_belanja || '5.1.02 (Belanja Barang & Jasa)');
                const kibKlas = classifyItem(it);
                const ruangan = cleanDash(it.unit ? it.unit.nama : (it.alamat_barang || spec.ruangan || spec.unit_nama || 'Gudang Farmasi / Logistik'));
                const modeAlokasi = cleanDash(spec.mode_penempatan || (it.unit_id ? 'Ruangan' : 'Gudang'));
                const bank = cleanDash(spec.rekening_bank || spec.bank_toko || it.penyedia_bank);
                const noRek = cleanDash(spec.nomor_rekening || spec.rekening_nomor || it.penyedia_rekening_nomor);
                const rowPpk = cleanDash(it.ppk_nama || spec.ppk_nama) !== '-' ? cleanDash(it.ppk_nama || spec.ppk_nama) : ppkNama;
                const rowNip = cleanDash(it.ppk_nip || spec.ppk_nip) !== '-' ? cleanDash(it.ppk_nip || spec.ppk_nip) : ppkNip;
                const bast = cleanDash(it.bast_dokumen_nomor || spec.nomor_bast || it.sp2d_nomor);
                const ket = cleanDash(it.keterangan_tambahan || spec.keterangan || spec.rekening_keterangan);

                rows.push([
                    idx + 1,
                    tglFaktur,
                    toko,
                    noFaktur,
                    it.nama_barang,
                    kode108,
                    rekBelanja,
                    kibKlas,
                    vol,
                    it.satuan || 'Unit',
                    harga,
                    subtotal,
                    it.kondisi || 'Baik',
                    ruangan,
                    modeAlokasi,
                    bank,
                    noRek,
                    rowPpk,
                    rowNip,
                    bast,
                    ket
                ]);
            });

            const totalIdx = rows.length;
            rows.push([
                "TOTAL KESELURUHAN REALISASI", "", "", "", "", "", "", "",
                sumVol,
                "",
                "",
                sumNilai,
                "", "", "", "", "", "", "", "", ""
            ]);

            const signStartRow = rows.length;
            const signRows = buildKibSignatureRows(21, 15, ppkNama, ppkNip, signDate, 1);
            signRows.forEach(r => rows.push(r));

            const ws = XLSX.utils.aoa_to_sheet(rows);
            ws['!cols'] = [
                {wch: 6},   // NO
                {wch: 15},  // Tanggal
                {wch: 28},  // Toko
                {wch: 22},  // No Faktur
                {wch: 34},  // Nama Barang
                {wch: 22},  // Kode 108
                {wch: 26},  // Rek Belanja
                {wch: 16},  // Klas KIB
                {wch: 12},  // Volume
                {wch: 14},  // Satuan
                {wch: 20},  // Harga Satuan
                {wch: 22},  // Total Nilai
                {wch: 14},  // Kondisi
                {wch: 28},  // Ruangan
                {wch: 16},  // Mode Alokasi
                {wch: 16},  // Bank
                {wch: 22},  // No Rek
                {wch: 26},  // PPK Nama
                {wch: 24},  // PPK NIP
                {wch: 24},  // BAST/SP2D
                {wch: 30}   // Ket
            ];
            ws['!merges'] = [
                {s:{r:0,c:0}, e:{r:0,c:20}},
                {s:{r:1,c:0}, e:{r:1,c:20}},
                {s:{r:2,c:0}, e:{r:2,c:20}},
                {s:{r:3,c:0}, e:{r:3,c:20}},
                {s:{r:totalIdx,c:0}, e:{r:totalIdx,c:7}},
                ...getKibSignatureMerges(signStartRow, 21, 15, 1, 5, 20)
            ];

            applyBelanjaBarangTableStyling(
                ws,
                rows.length,
                21,
                4,
                totalIdx,
                signStartRow,
                [10, 11],       // Currency
                [1],            // Date
                [0, 5, 7, 8, 9, 12, 14] // Center
            );
            applySignatureBlockStyling(ws, signStartRow, 21);

            return ws;
        }

        // ------------------------------------------------------------------------
        // LEMBAR 2: RINCIAN SELURUH BARANG BELANJA (LENGKAP SEMUA KIB)
        // ------------------------------------------------------------------------
        const wsRincian = buildRincianSheet(
            filteredItems,
            "RINCIAN LENGKAP PENGADAAN BELANJA BARANG OPERASIONAL",
            "DAFTAR RINCIAN INVENTARIS BARANG"
        );
        if (filterCat === 'all' || filterCat === 'RINCIAN') {
            XLSX.utils.book_append_sheet(wb, wsRincian, filterCat === 'all' ? "2. Rincian Seluruh Barang" : "Rincian Barang");
        }

        // ------------------------------------------------------------------------
        // LEMBAR 3: KHUSUS KIB B (PERALATAN & MESIN / OPERASIONAL MEDIS & NON-MEDIS)
        // ------------------------------------------------------------------------
        const kibBItems = filteredItems.filter(it => classifyItem(it) === 'KIB B');
        const wsKibB = buildRincianSheet(
            kibBItems,
            "RINCIAN BELANJA BARANG - KIB B (PERALATAN & MESIN)",
            "KIB B PERBEKALAN & PERALATAN RUANGAN"
        );
        if (filterCat === 'all' || filterCat === 'KIB B') {
            XLSX.utils.book_append_sheet(wb, wsKibB, filterCat === 'all' ? "3. KIB B - Peralatan & Mesin" : "KIB B - Peralatan & Mesin");
        }

        // ------------------------------------------------------------------------
        // LEMBAR 4: KHUSUS EXTRACOM (BARANG EKSTRAKOMTABEL <= RP 300.000)
        // ------------------------------------------------------------------------
        const extracomItems = filteredItems.filter(it => classifyItem(it) === 'EXTRACOM');
        const wsExtracom = buildRincianSheet(
            extracomItems,
            "RINCIAN BELANJA BARANG - BARANG EKSTRAKOMTABEL (EXTRACOM)",
            "NILAI PEROLEHAN <= RP 300.000"
        );
        if (filterCat === 'all' || filterCat === 'EXTRACOM') {
            XLSX.utils.book_append_sheet(wb, wsExtracom, filterCat === 'all' ? "4. Extracom" : "Extracom - Barang Ekstrakomtabel");
        }

        // ------------------------------------------------------------------------
        // LEMBAR 5: KHUSUS KIB E (ASET TETAP LAINNYA)
        // ------------------------------------------------------------------------
        const kibEItems = filteredItems.filter(it => classifyItem(it) === 'KIB E');
        const wsKibE = buildRincianSheet(
            kibEItems,
            "RINCIAN BELANJA BARANG - KIB E (ASET TETAP LAINNYA)",
            "KIB E ASET TETAP LAINNYA"
        );
        if (filterCat === 'all' || filterCat === 'KIB E') {
            XLSX.utils.book_append_sheet(wb, wsKibE, filterCat === 'all' ? "5. KIB E - Aset Tetap Lain" : "KIB E - Aset Tetap Lainnya");
        }

        // Unduh File Excel Belanja Barang
        const twSlug = filterTw === 'all' ? 'TAHUNAN' : filterTw.replace(/[\s_]/g, '');
        const catSlug = filterCat === 'all' ? 'LENGKAP_5SHEET' : filterCat.replace(/[\s_]/g, '');
        const fileName = `RSUD_Koesnandi_Belanja_Barang_5.1.02_${catSlug}_${yearLabel}_${twSlug}.xlsx`;

        XLSX.writeFile(wb, fileName);
        setTimeout(() => { isExportingBelanjaBarang = false; }, 1500);
    }
    </script>

    <script>
        window.__simatAstaps = @json(!empty($astaps) ? $astaps : []);
        window.__simatDeletedAstaps = @json(!empty($deletedAstaps) ? $deletedAstaps : []);
        window.dbMasterJenisAstap108 = @json(!empty($dbMaster108) ? $dbMaster108 : \App\Models\JenisAstap::getNested108());

        function astapCatalog() {
            return {
                astaps: window.__simatAstaps || [],
                highlightedAstapId: null,
                
                // State Modal Export Excel Berita Acara / Laporan
                showExportModal: false,
                exportSumberDana: 'belanja_modal', // 'belanja_modal' | 'kemitraan' | 'hibah' | 'belanja_barang'
                exportFormatType: 'sipenerbang', // 'sipenerbang' | 'rekap_triwulan'
                exportYear: '2026',
                exportTriwulan: 'all',
                exportCategory: 'all',
                exportRekapSheet: 'all', // 'all' | 'sheet1' | 'sheet2' | 'sheet3' | 'sheet4'
                exportKemitraanSkema: 'all', // 'all' | 'sewa' | 'ksp' | 'bgs_bsg' | 'kso'
                exportKemitraanCategory: 'all', // 'all' | 'REKAP' | 'KIB A' | 'KIB B' | 'KIB C' | 'KIB D' | 'KIB E' | 'EXTRACOM'
                exportMutasiCategory: 'all', // 'all' | 'REKAP' | 'KIB A' | 'KIB B' | 'KIB C' | 'KIB D' | 'KIB E' | 'EXTRACOM'
                exportBarangCategory: 'all', // 'all' | 'REKAP' | 'RINCIAN' | 'KIB B' | 'EXTRACOM' | 'KIB E'
                isSubmittingExport: false,

                // State Modal Rapikan / Urutkan Ulang NIBAR (Auto-Resequence)
                showResequenceModal: false,
                resequenceYear: 'all',
                resequenceCategory: 'all',
                isSubmittingResequence: false,

                // State Modal Reklasifikasi Aset Tetap (RSDK)
                showReklasModal: false,
                reklasReturnToUrl: null,
                selectedAstapReklas: null,
                reklasJenis: 'extracom', // 'extracom' | 'intracom' | 'pindah_kib' | 'kdp' | 'koreksi_nilai' | 'hibah' | 'mutasi_eksternal'
                reklasTujuanKib: '',
                reklasTujuanKode: '',
                reklasTujuanNama: '',
                reklasSubRincianKode: '',
                reklasSubRincianNama: '',
                reklasSubSubRincianKode: '',
                reklasSubSubRincianNama: '',
                searchReklasSubRincian: '',
                isReklasSubRincianOpen: false,
                searchReklasSubSubRincian: '',
                isReklasSubSubRincianOpen: false,
                reklasNomorBa: '',
                reklasTanggal: new Date().toLocaleDateString('en-CA'),
                reklasAlasan: '',
                reklasExtracomItems: [],
                reklasTipeKoreksiNilai: 'kurang', // 'kurang' | 'tambah'
                reklasSubKoreksi: 'biasa', // 'biasa' | 'lkd' | 'manset'
                reklasNominalKoreksi: 0,
                reklasNilaiRealisasiBaru: 0,
                reklasNilaiAnggaran: 0,
                reklasNoDokumenKoreksi: '',
                reklasDokumenTglKoreksi: new Date().toLocaleDateString('en-CA'),
                reklasTipeHibah: 'keluar', // 'keluar' | 'masuk'
                reklasNomorBastHibah: '',
                reklasTanggalBastHibah: new Date().toLocaleDateString('en-CA'),
                reklasPihakHibah: '',
                reklasPenerimaNama: '',
                reklasPenerimaJabatan: '',
                reklasPenerimaAlamat: '',
                reklasPenerimaNip: '',
                reklasNomorBastMutasi: '',
                reklasTanggalBastMutasi: new Date().toLocaleDateString('en-CA'),
                reklasSkpdTujuan: '',
                reklasPejabatOpdTujuan: '',
                reklasNipPejabatOpdTujuan: '',
                reklasJabatanOpdTujuan: 'Pengurus Barang / Pengelola Aset OPD',
                reklasPjAsalNama: 'BUDI HARTONO, S.Sos',
                reklasPjAsalNip: '19760229 200801 1 010',
                reklasPjAsalJabatan: 'Pengurus Barang Pengguna',
                reklasAlamatInstansi: '',
                reklasNomorSkDasar: '',
                reklasSelectedNibarIds: [],
                reklasRegisterKondisiMap: {},
                skpdDirectory: window.dbSkpdDirectory || {},
                skpdList: window.dbSkpdAsals || [],
                dbPejabats: window.dbPejabats || [],
                isSkpdDropdownOpen: false,
                isPejabatTujuanDropdownOpen: false,
                isPejabatAsalDropdownOpen: false,
                isInstansiHibahDropdownOpen: false,
                isPejabatHibahDropdownOpen: false,
                selectedDokumenFile: null,
                isSubmittingReklas: false,
                reklasKdpProgresAwal: 0,
                reklasKemitraanTipeFisik: 'mesin', // 'tanah' | 'mesin' | 'gedung' | 'jaringan' | 'lainnya'

                // State Modal Manajemen Periode & Tutup Buku BMD (Rekonsiliasi BPKAD)
                tutupBukuModalOpen: false,
                tutupBukuTab: 'overview', // 'overview' | 'form_lock' | 'form_unlock'
                tutupBukuYear: new Date().getFullYear(),
                tutupBukuPeriods: [],
                tutupBukuStatusCache: {},
                isSubmittingTutupBuku: false,
                formLock: {
                    tahun: new Date().getFullYear(),
                    triwulan: 1,
                    nomor_bar_bpkad: '',
                    tanggal_tutup: new Date().toLocaleDateString('en-CA'),
                    keterangan: '',
                },
                formUnlock: {
                    tahun: new Date().getFullYear(),
                    triwulan: 1,
                    alasan_unlock: '',
                },

                get availableYearsTutupBuku() {
                    return this.availableYears;
                },

                // Konversi format triwulan ke integer 1-4 atau 0
                normalizeTriwulanNumber(tw) {
                    if (tw === undefined || tw === null) return 1;
                    if (typeof tw === 'number') return (tw >= 0 && tw <= 4) ? tw : 1;
                    const str = String(tw).toUpperCase().trim();
                    if (str.includes('IV') || str.includes('4')) return 4;
                    if (str.includes('III') || str.includes('3')) return 3;
                    if (str.includes('II') || str.includes('2')) return 2;
                    if (str.includes('I') || str.includes('1')) return 1;
                    if (str.includes('TAHUN') || str.includes('0')) return 0;
                    return 1;
                },

                // Cek apakah periode (tahun & triwulan) berstatus terkunci
                isPeriodLocked(year, tw) {
                    const yr = parseInt(year);
                    if (isNaN(yr)) return false;
                    const periods = this.tutupBukuStatusCache[yr] || (this.tutupBukuYear === yr ? this.tutupBukuPeriods : null);
                    if (!periods || !Array.isArray(periods)) return false;

                    // Kunci tahunan (triwulan = 0) mengunci semua triwulan di tahun tersebut
                    const annualPeriod = periods.find(p => p.triwulan === 0);
                    if (annualPeriod && annualPeriod.is_locked) {
                        return true;
                    }

                    if (tw !== undefined && tw !== null && tw !== 'all') {
                        const twNum = this.normalizeTriwulanNumber(tw);
                        const match = periods.find(p => p.triwulan === twNum);
                        return match ? Boolean(match.is_locked) : false;
                    }

                    return false;
                },

                // Cek apakah filter tahun & triwulan saat ini berstatus terkunci
                get isCurrentFilterLocked() {
                    if (this.tahunFilter === 'all') return false;
                    const yr = parseInt(this.tahunFilter);
                    if (isNaN(yr)) return false;

                    if (this.triwulanFilter === 'all') {
                        return this.isPeriodLocked(yr, 0);
                    }
                    return this.isPeriodLocked(yr, this.triwulanFilter);
                },

                // Cek apakah aset tertentu berada pada periode terkunci (sudah tutup buku)
                isItemLocked(item) {
                    if (!item) return false;
                    if (item.is_tutup_buku !== undefined && item.is_tutup_buku !== null) {
                        return !!item.is_tutup_buku;
                    }
                    const currentYear = new Date().getFullYear();
                    const yr = parseInt(item.tahun_perolehan || (item.kemitraan && item.kemitraan.tahun) || currentYear);
                    if (yr < currentYear) return true;
                    const tw = item.triwulan || 'TW I';
                    return this.isPeriodLocked(yr, tw);
                },

                // Helper Cek apakah Aset Boleh Direklas (Hanya jika SUDAH TUTUP BUKU & BUKAN ASET TERMINAL KELUAR / KONSESI AKTIF)
                isReklasAllowed(item) {
                    if (!item) return false;
                    if (this.isKemitraanReturned(item) || this.isKemitraanKonsesiAktif(item) || this.isMutasiKeluarFull(item) || this.isHibahKeluar(item)) {
                        return false;
                    }
                    const isClosed = this.isItemLocked(item);
                    if (!isClosed) return false; // Belum tutup buku: reklas dinonaktifkan
                    return true;
                },

                // Helper Cek apakah Aset Boleh Diubah (Hanya jika BELUM TUTUP BUKU, BELUM DIREKLAS, & BUKAN ASET TERMINAL KELUAR)
                isEditAllowed(item) {
                    if (!item) return false;
                    if (this.isKemitraanReturned(item) || this.isMutasiKeluarFull(item) || this.isHibahKeluar(item) || this.isReklasAset(item)) {
                        return false;
                    }
                    const isClosed = this.isItemLocked(item);
                    if (isClosed) return false; // Sudah tutup buku: ubah dinonaktifkan
                    return true;
                },

                // Helper Cek apakah Aset Telah Direklasifikasi
                isReklasAset(item) {
                    if (!item) return false;
                    const cat = (item.category || '').toUpperCase();
                    const kd = String(item.kode_barang || item.kode_108 || '');
                    const jkd = String(item.jenis_astap?.jenis || item.jenis_astap?.sub_sub_rincian_objek || '');
                    return Boolean(
                        item.is_reklas ||
                        item.jenis_reklas ||
                        cat === 'ASET LAIN' ||
                        cat === 'ASET LAIN-LAIN' ||
                        kd.startsWith('1.5.4') ||
                        jkd.startsWith('1.5.4')
                    );
                },

                // Buka Modal Tutup Buku
                openModalTutupBuku() {
                    if (this.tahunFilter !== 'all') {
                        this.tutupBukuYear = parseInt(this.tahunFilter);
                    } else if (!this.tutupBukuYear) {
                        this.tutupBukuYear = new Date().getFullYear();
                    }
                    this.tutupBukuTab = 'overview';
                    this.formLock.tahun = this.tutupBukuYear;
                    this.formUnlock.tahun = this.tutupBukuYear;
                    this.tutupBukuModalOpen = true;
                    this.fetchTutupBukuStatus();
                },

                closeModalTutupBuku() {
                    this.tutupBukuModalOpen = false;
                },

                async fetchTutupBukuStatus(targetYear) {
                    const yr = targetYear || this.tutupBukuYear || new Date().getFullYear();
                    try {
                        const res = await fetch(`/api/tutup-buku/status?tahun=${yr}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        if (data.success && Array.isArray(data.periods)) {
                            this.tutupBukuStatusCache[yr] = data.periods;
                            if (this.tutupBukuYear === yr) {
                                this.tutupBukuPeriods = data.periods;
                            }
                        }
                    } catch (e) {
                        console.error('fetchTutupBukuStatus error:', e);
                    }
                },

                prepareLockPeriod(tw) {
                    this.formLock.tahun = this.tutupBukuYear;
                    this.formLock.triwulan = tw;
                    this.formLock.tanggal_tutup = new Date().toLocaleDateString('en-CA');
                    this.tutupBukuTab = 'form_lock';
                },

                prepareUnlockPeriod(tw) {
                    this.formUnlock.tahun = this.tutupBukuYear;
                    this.formUnlock.triwulan = tw;
                    this.formUnlock.alasan_unlock = '';
                    this.tutupBukuTab = 'form_unlock';
                },

                async submitLockPeriod() {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    if (!this.formLock.nomor_bar_bpkad || !this.formLock.tanggal_tutup) {
                        this.showToast('Harap lengkapi nomor BAR BPKAD dan tanggal penutupan!', 'error');
                        return;
                    }
                    this.isSubmittingTutupBuku = true;
                    try {
                        const res = await fetch('/api/tutup-buku/lock', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(this.formLock)
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.showToast(data.message || 'Periode berhasil ditutup buku resmi.', 'success');
                            await this.fetchTutupBukuStatus(this.tutupBukuYear);
                            this.tutupBukuTab = 'overview';
                        } else {
                            this.showToast(data.message || 'Gagal menutup buku periode.', 'error');
                        }
                    } catch (err) {
                        console.error('submitLockPeriod error:', err);
                        this.showToast('Terjadi kesalahan jaringan saat menyimpan status tutup buku.', 'error');
                    } finally {
                        this.isSubmittingTutupBuku = false;
                    }
                },

                async submitUnlockPeriod() {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    if (!this.formUnlock.alasan_unlock || this.formUnlock.alasan_unlock.length < 5) {
                        this.showToast('Uraikan alasan pembukaan kunci minimal 5 karakter!', 'error');
                        return;
                    }
                    this.isSubmittingTutupBuku = true;
                    try {
                        const res = await fetch('/api/tutup-buku/unlock', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(this.formUnlock)
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.showToast(data.message || 'Kunci periode berhasil dibuka kembali.', 'success');
                            await this.fetchTutupBukuStatus(this.tutupBukuYear);
                            this.tutupBukuTab = 'overview';
                        } else {
                            this.showToast(data.message || 'Gagal membuka kunci periode.', 'error');
                        }
                    } catch (err) {
                        console.error('submitUnlockPeriod error:', err);
                        this.showToast('Terjadi kesalahan jaringan saat membuka kunci periode.', 'error');
                    } finally {
                        this.isSubmittingTutupBuku = false;
                    }
                },

                showLockedWarning(item) {
                    const yr = item?.tahun_perolehan || '-';
                    const tw = item?.triwulan || '-';
                    const name = item?.nama_barang || 'Aset';
                    this.askConfirmation({
                        title: 'Periode Telah Ditutup Buku (Read-Only)',
                        message: `Aset "${name}" berada pada periode yang telah resmi ditutup buku (T.A. ${yr} ${tw}) berdasarkan Berita Acara Rekonsiliasi (BAR) BPKAD.`,
                        itemName: `${name} (T.A. ${yr} ${tw})`,
                        itemDetails: {
                            nama: name,
                            kode: item?.kode_barang || '-',
                            badgeText: 'STATUS TERKUNCI 🔒'
                        },
                        type: 'danger',
                        isBlocked: true,
                        actionUrl: null,
                        assetWarning: 'Data aset pada periode yang telah ditutup buku dilindungi secara permanen demi kepatuhan LKPD audited BPK RI. Jika diperlukan revisi mendesak, silakan lakukan pembukaan kunci melalui tombol Tutup Buku (khusus Master Administrator).',
                        btnText: null,
                        onConfirm: null
                    });
                },

                showBelumTutupBukuReklasWarning(item) {
                    const yr = item?.tahun_perolehan || '-';
                    const name = item?.nama_barang || 'Aset';
                    this.askConfirmation({
                        title: 'Aset Belum Ditutup Buku (Reklas Terkunci)',
                        message: `Aset "${name}" (T.A. ${yr}) belum berstatus Tutup Buku. Sesuai tata kelola aset, Reklasifikasi (pindah KIB, ekstrakomptabel, koreksi rekening) hanya dapat dilakukan pada aset yang telah resmi ditutup buku.`,
                        itemName: `${name} (T.A. ${yr})`,
                        itemDetails: {
                            nama: name,
                            kode: item?.kode_barang || '-',
                            badgeText: 'BELUM TUTUP BUKU ⏳'
                        },
                        type: 'warning',
                        isBlocked: true,
                        actionUrl: null,
                        assetWarning: 'Silakan gunakan tombol "Ubah" untuk memperbaiki data perolehan aset jika terdapat kesalahan sebelum buku tahunan ditutup.',
                        btnText: null,
                        onConfirm: null
                    });
                },

                showSudahTutupBukuEditWarning(item) {
                    const yr = item?.tahun_perolehan || '-';
                    const name = item?.nama_barang || 'Aset';
                    this.askConfirmation({
                        title: 'Periode Telah Ditutup Buku (Ubah Terkunci)',
                        message: `Aset "${name}" (T.A. ${yr}) telah resmi ditutup buku. Data perolehan awal dilindungi dan tidak dapat diubah lagi secara langsung.`,
                        itemName: `${name} (T.A. ${yr})`,
                        itemDetails: {
                            nama: name,
                            kode: item?.kode_barang || '-',
                            badgeText: 'STATUS TUTUP BUKU 🔒'
                        },
                        type: 'danger',
                        isBlocked: true,
                        actionUrl: null,
                        assetWarning: 'Untuk melakukan penyesuaian nilai atau koreksi klasifikasi pada aset yang telah ditutup buku, silakan gunakan tombol "Reklas" (Reklasifikasi).',
                        btnText: null,
                        onConfirm: null
                    });
                },

                showReklasLockedWarning(item) {
                    const name = item?.nama_barang || 'Aset';
                    const cat = this.getEffectiveKibCategory ? this.getEffectiveKibCategory(item) : (item?.category || 'ASET LAIN');
                    const isAsetLain = (cat === 'ASET LAIN' || cat === 'ASET LAIN-LAIN' || String(item?.kode_barang || item?.kode_108 || '').startsWith('1.5.4'));
                    const statusText = isAsetLain ? 'Reklasifikasi ke Aset Lain-Lain (Akun 1.5.4)' : ('Reklasifikasi ' + (item?.jenis_reklas || 'Aset'));

                    this.askConfirmation({
                        title: 'Aset Telah Direklasifikasi (Ubah Terkunci)',
                        message: `Aset "${name}" telah berpindah status melalui transaksi Reklasifikasi (${statusText}). Data belanja modal awal dilindungi demi konsistensi neraca BMD RSUD.`,
                        itemName: `${name} (${statusText})`,
                        itemDetails: {
                            nama: name,
                            kode: item?.kode_barang || item?.kode_108 || '-',
                            badgeText: isAsetLain ? 'AKUN 1.5.4 (ASET LAIN) 📦' : 'REKLASIFIKASI 🔄'
                        },
                        type: 'danger',
                        isBlocked: true,
                        actionUrl: '/reklasifikasi',
                        actionText: 'Buka Menu Reklasifikasi',
                        assetWarning: 'Data pengadaan aset yang telah direklasifikasi tidak dapat diubah langsung melalui form belanja modal. Jika terdapat penyesuaian atau pembatalan, silakan kelola melalui Menu Reklasifikasi.',
                        btnText: null,
                        onConfirm: null
                    });
                },

                // Helper Cek Status Mutasi Keluar Penuh (100% Unit Keluar dari RSUD)
                isMutasiKeluarFull(item) {
                    if (!item) return false;
                    if (item.is_mutasi_keluar_full || item.jenis_reklas === 'MUTASI_EKSTERNAL') return true;
                    if (item.mutasi_keluar && !item.is_mutasi_keluar_partial) return true;
                    if (item.registers && Array.isArray(item.registers) && item.registers.length > 0) {
                        const hasMutasi = item.registers.some(r => r.status === 'Mutasi Keluar OPD');
                        const activeCount = item.registers.filter(r => r.status !== 'Mutasi Keluar OPD' && r.is_deleted != 1).length;
                        if (hasMutasi && activeCount === 0) return true;
                    }
                    return false;
                },

                // Helper Cek Status Mutasi Keluar Parsial (Sebagian Unit Keluar, Sebagian Masih di RSUD)
                isMutasiKeluarPartial(item) {
                    if (!item) return false;
                    if (item.is_mutasi_keluar_partial) return true;
                    if (item.registers && Array.isArray(item.registers) && item.registers.length > 0) {
                        const hasMutasi = item.registers.some(r => r.status === 'Mutasi Keluar OPD');
                        const activeCount = item.registers.filter(r => r.status !== 'Mutasi Keluar OPD' && r.is_deleted != 1).length;
                        return hasMutasi && activeCount > 0;
                    }
                    return false;
                },

                // Helper Cek Apakah Aset Memiliki Rekam Jejak Mutasi Keluar (Full / Parsial)
                hasMutasiKeluar(item) {
                    return this.isMutasiKeluarFull(item) || this.isMutasiKeluarPartial(item) || Boolean(item?.mutasi_keluar);
                },

                // Modal Peringatan Interaktif saat Tombol Aset Terkunci Mutasi Keluar Diklik
                showMutasiKeluarLockedWarning(item, actionType = 'ubah') {
                    if (!item) return;
                    const name = item.nama_barang || 'Aset';
                    const isFull = this.isMutasiKeluarFull(item);
                    const opdTujuan = item.opd_tujuan || item.mutasi_keluar?.opd_tujuan || 'OPD / SKPD Luar';
                    const noBast = item.mutasi_keluar?.nomor_bamb || '-';
                    const tglBast = item.mutasi_keluar?.tanggal_mutasi || '-';
                    const volKeluar = item.mutasi_keluar_count || (item.jumlah_volume || 1);

                    let title = 'Aset Telah Dimutasi Keluar (Terkunci)';
                    let msgAction = 'mengubah data pokok aset ini';
                    if (actionType === 'hapus') {
                        title = 'Aset Tidak Dapat Dihapus';
                        msgAction = 'menghapus aset ini ke Recycle Bin';
                    } else if (actionType === 'reklas') {
                        title = 'Aset Tidak Dapat Direklasifikasi';
                        msgAction = 'melakukan reklasifikasi pada aset ini';
                    }

                    this.askConfirmation({
                        title: title,
                        message: `Aset "${name}" ${isFull ? 'telah resmi diserahterimakan 100% (penuh)' : 'memiliki riwayat serah terima unit'} ke ${opdTujuan} berdasarkan dokumen Berita Acara BAST No. ${noBast} tanggal ${tglBast}.`,
                        itemName: `${name} (Tujuan: ${opdTujuan})`,
                        itemDetails: {
                            nama: name,
                            kode: item.kode_barang || '-',
                            badgeText: isFull ? '100% MUTASI KELUAR 🏛️' : `${volKeluar} UNIT KELUAR 🏛️`,
                            totalAset: volKeluar,
                            nilaiFmt: item.total_realisasi || 'Rp 0'
                        },
                        type: 'danger',
                        isBlocked: true,
                        actionUrl: '/mutasi-aset/eksternal',
                        actionText: 'Buka Menu Mutasi Eksternal',
                        assetWarning: `Demi integritas dokumen pertanggungjawaban Barang Milik Daerah (BMD) dan kesesuaian neraca aset dengan BPKAD, Anda tidak dapat ${msgAction} secara sepihak. Apabila terjadi kekeliruan atau serah terima dibatalkan, silakan lakukan pembatalan mutasi melalui menu Mutasi Eksternal agar aset dipulihkan kembali ke inventaris aktif RSUD.`,
                        btnText: null,
                        onConfirm: null
                    });
                },

                // Helper Cek Status Kemitraan: Apakah Aset merupakan Aset Kemitraan
                isKemitraanAset(item) {
                    if (!item) return false;
                    return item.sumber_dana === 'kemitraan' || 
                           item.sumber_dana_raw === 'kemitraan' || 
                           !!item.kemitraan || 
                           (item.kode_barang && String(item.kode_barang).startsWith('1.5.2')) || 
                           item.category === 'KEMITRAAN';
                },

                // Helper Cek Status Kemitraan: Apakah Aset telah sah menjadi Milik RSUD (Reklasifikasi / Serah Terima Selesai)
                isKemitraanMilikRsud(item) {
                    if (!item) return false;
                    const statusKonsesi = (item.kemitraan?.status_konsesi || item.status_konsesi || '').trim();
                    return !!(
                        item.is_kemitraan_reklas || 
                        statusKonsesi === 'Selesai / Reklasifikasi' || 
                        statusKonsesi === 'Selesai'
                    );
                },

                // Helper Cek Status Kemitraan: Apakah Aset Telah Dikembalikan ke Rekanan / Dibatalkan
                isKemitraanReturned(item) {
                    if (!item) return false;
                    const status = item.kemitraan?.status_konsesi || item.status_konsesi;
                    if (status === 'Dikembalikan ke Rekanan' || status === 'Dibatalkan') return true;
                    if (item.registers && Array.isArray(item.registers) && item.registers.length > 0) {
                        const hasReturned = item.registers.some(r => r.status === 'Dikembalikan ke Rekanan' || (r.ruang_pemegang && r.ruang_pemegang.toLowerCase().startsWith('telah dikembalikan')));
                        const activeCount = item.registers.filter(r => r.status !== 'Dikembalikan ke Rekanan' && (!r.ruang_pemegang || !r.ruang_pemegang.toLowerCase().startsWith('telah dikembalikan')) && r.is_deleted != 1).length;
                        if (hasReturned && activeCount === 0) return true;
                    }
                    return false;
                },

                // Helper Status Badge Kemitraan untuk Kolom Status Tabel ASTAP
                getKemitraanStatusInfo(item) {
                    if (!item || !this.isKemitraanAset(item)) return null;

                    // 1. Jika sudah selesai & diserahterimakan menjadi Milik RSUD
                    if (this.isKemitraanMilikRsud(item)) {
                        return {
                            type: 'milik_rsud',
                            label: 'Aktif (Milik RSUD)',
                            badgeClass: 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30',
                            dotClass: 'bg-emerald-400 animate-pulse',
                            title: 'Aset telah resmi diserahterimakan dan sah menjadi aset inventaris milik RSUD Dr. H. Koesnandi'
                        };
                    }

                    // 2. Jika telah dikembalikan ke rekanan pihak ketiga
                    if (this.isKemitraanReturned(item)) {
                        return {
                            type: 'returned',
                            label: 'Ke Rekanan',
                            badgeClass: 'bg-purple-500/15 text-purple-300 border border-purple-500/30',
                            dotClass: 'bg-purple-400',
                            title: 'Aset kemitraan telah resmi dialihkan / dikembalikan kepada pihak ketiga rekanan mitra'
                        };
                    }

                    // 3. Evaluasi status konsesi & sisa hari
                    const rawStatus = (item.kemitraan?.status_konsesi || item.status_konsesi || '').trim();
                    const sisaHari = item.kemitraan?.sisa_hari ?? null;

                    if (rawStatus.toLowerCase() === 'dibatalkan' || rawStatus.toLowerCase() === 'dihentikan') {
                        return {
                            type: 'dibatalkan',
                            label: 'Dibatalkan',
                            badgeClass: 'bg-rose-500/15 text-rose-300 border border-rose-500/30',
                            dotClass: 'bg-rose-400',
                            title: 'Perjanjian kerja sama kemitraan telah dibatalkan / dihentikan'
                        };
                    }

                    if (rawStatus.toLowerCase() === 'konsesi berakhir' || (sisaHari !== null && sisaHari < 0)) {
                        return {
                            type: 'expired',
                            label: 'Konsesi Berakhir',
                            badgeClass: 'bg-amber-500/15 text-amber-300 border border-amber-500/30',
                            dotClass: 'bg-amber-400 animate-pulse',
                            title: 'Masa konsesi perjanjian kemitraan telah berakhir. Menunggu tindak lanjut Serah Terima RSUD atau Pengembalian ke Rekanan.'
                        };
                    }

                    // 4. Default kemitraan aktif (dalam masa konsesi berjalan)
                    const isBmd = item.is_bmd_dimanfaatkan || item.kemitraan?.tipe_kemitraan === 'dimanfaatkan';
                    return {
                        type: 'konsesi_aktif',
                        label: 'Masa Konsesi',
                        badgeClass: isBmd ? 'bg-cyan-500/15 text-cyan-300 border border-cyan-500/30' : 'bg-teal-500/15 text-teal-300 border border-teal-500/30',
                        dotClass: isBmd ? 'bg-cyan-400 animate-pulse' : 'bg-teal-400 animate-pulse',
                        title: isBmd 
                            ? 'BMD RSUD sedang aktif dimanfaatkan oleh mitra pihak ketiga dalam masa konsesi' 
                            : 'Aset mitra pihak ketiga sedang aktif digunakan dalam masa konsesi kerja sama'
                    };
                },

                // Helper Cek apakah Aset Kemitraan masih dalam masa konsesi Aktif
                isKemitraanKonsesiAktif(item) {
                    if (!item || !this.isKemitraanAset(item)) return false;
                    const info = this.getKemitraanStatusInfo(item);
                    return info?.type === 'konsesi_aktif';
                },

                showKemitraanAktifReklasWarning(item) {
                    const name = item?.nama_barang || 'Aset Kemitraan';
                    const noPks = item?.kemitraan?.nomor_pks || item?.bast_dokumen_nomor || '-';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'info',
                            title: 'PKS Kemitraan Masih Aktif',
                            html: `<p class="text-sm text-slate-300">Aset <b>"${name}"</b> (PKS: <span class="font-mono text-cyan-300">${noPks}</span>) masih dalam masa konsesi aktif.</p><p class="mt-2 text-xs text-amber-400">Silakan akhiri konsesi terlebih dahulu melalui menu <b>Kelola Kemitraan</b> jika ingin melakukan reklasifikasi.</p>`,
                            confirmButtonColor: '#06b6d4',
                            background: '#0f172a',
                            color: '#f8fafc',
                            confirmButtonText: 'Mengerti'
                        });
                    } else {
                        alert(`PKS Kemitraan "${name}" (${noPks}) masih Aktif. Akhiri konsesi terlebih dahulu sebelum reklasifikasi.`);
                    }
                },

                // Modal Peringatan Interaktif saat Tombol Aset Kemitraan Dikembalikan Diklik
                showKemitraanReturnedWarning(item, actionType = 'ubah') {
                    if (!item) return;
                    const name = item.nama_barang || 'Aset Kemitraan';
                    const mitra = item.kemitraan?.mitra_nama || 'Mitra Rekanan Kerja Sama';
                    const noPks = item.kemitraan?.nomor_pks || '-';
                    const status = item.kemitraan?.status_konsesi || 'Dikembalikan ke Rekanan';

                    let title = 'Aset Telah Dikembalikan ke Rekanan (Terkunci)';
                    let msgAction = 'mengubah data pokok aset ini';
                    if (actionType === 'reklas') {
                        title = 'Aset Tidak Dapat Direklasifikasi';
                        msgAction = 'melakukan reklasifikasi pada aset ini';
                    } else if (actionType === 'hapus') {
                        title = 'Aset Tidak Dapat Dihapus';
                        msgAction = 'menghapus data aset ini';
                    }

                    this.askConfirmation({
                        title: title,
                        message: `Aset "${name}" telah resmi dialihkan / dikembalikan kepada pihak ketiga rekanan kerja sama (${mitra}) berdasarkan dokumen PKS No. ${noPks}. Data aset telah terkunci permanen demi tertib pembukuan BMD RSUD.`,
                        itemName: `${name} (${mitra})`,
                        itemDetails: {
                            nama: name,
                            kode: item.kode_barang || '-',
                            badgeText: '📦 DIKEMBALIKAN KE REKANAN',
                            totalAset: item.jumlah_volume || 1,
                            nilaiFmt: item.total_realisasi || 'Rp 0'
                        },
                        type: 'danger',
                        isBlocked: true,
                        actionUrl: '/master/kemitraan',
                        actionText: 'Buka Menu Kemitraan',
                        assetWarning: `Aset yang telah diserahterimakan kembali kepada pihak ketiga (rekanan) status kepemilikannya bukan lagi aset operasional RSUD, sehingga Anda tidak dapat ${msgAction}. Apabila pengembalian aset perlu ditinjau atau dibatalkan, silakan lakukan proses pembatalan pengembalian melalui menu Kemitraan agar aset dapat dipulihkan kembali ke inventaris aktif.`,
                        btnText: null,
                        onConfirm: null
                    });
                },

                // Helper Cek Status Hibah Keluar: Apakah Aset Telah Dihibahkan Keluar dari RSUD
                isHibahKeluar(item) {
                    if (!item) return false;
                    if (item.is_hibah_keluar) return true;
                    if (item.hibah_keluar) return true;
                    if (item.jenis_reklas === 'HIBAH_KELUAR' || item.tujuan_kib === 'HIBAH') return true;
                    if (item.keterangan_tambahan && item.keterangan_tambahan.toLowerCase().includes('dihibahkan')) return true;
                    if (item.registers && Array.isArray(item.registers) && item.registers.length > 0) {
                        const hasHibah = item.registers.some(r => r.status === 'Dihibahkan');
                        const activeCount = item.registers.filter(r => r.status !== 'Dihibahkan' && r.is_deleted != 1).length;
                        if (hasHibah && activeCount === 0) return true;
                    }
                    return false;
                },

                // Modal Peringatan Interaktif saat Tombol Aset Hibah Keluar Diklik
                showHibahKeluarLockedWarning(item, actionType = 'reklas') {
                    if (!item) return;
                    const name = item.nama_barang || 'Aset';
                    const penerima = item.hibah_keluar?.penerima || 'Pihak Luar RSUD';
                    const noBast = item.hibah_keluar?.nomor_bast || '-';

                    let title = 'Aset Telah Dihibahkan Keluar (Terkunci)';
                    let msgAction = 'mengubah data pokok aset ini';
                    if (actionType === 'reklas') {
                        title = 'Aset Tidak Dapat Direklasifikasi';
                        msgAction = 'melakukan reklasifikasi pada aset ini';
                    } else if (actionType === 'hapus') {
                        title = 'Aset Tidak Dapat Dihapus';
                        msgAction = 'menghapus data aset ini';
                    }

                    this.askConfirmation({
                        title: title,
                        message: `Aset "${name}" telah resmi diserahkan / dihibahkan ke luar RSUD kepada "${penerima}" berdasarkan BAST No. ${noBast}. Seluruh unit telah berstatus non-aktif permanen sehingga terkunci dari ${msgAction}.`,
                        itemName: `${name} (${penerima})`,
                        itemDetails: {
                            nama: name,
                            kode: item.kode_barang || '-',
                            badgeText: '📤 TELAH DIHIBAHKAN KELUAR',
                            totalAset: item.jumlah_volume || 1,
                            nilaiFmt: item.total_realisasi || 'Rp 0'
                        },
                        type: 'danger',
                        isBlocked: true,
                        actionUrl: '/master-data/hibah',
                        actionText: 'Buka Menu Hibah Aset',
                        actionIcon: '🎁',
                        assetWarning: `Aset yang telah diserahterimakan ke pihak luar statusnya telah diproses sebagai pengurangan aset tetap RSUD, sehingga Anda tidak dapat ${msgAction}. Jika ingin membatalkan hibah keluar, silakan lakukan pembatalan/hapus transaksi melalui Menu Kelola Hibah.`,
                        btnText: null,
                        onConfirm: null
                    });
                },

                // Helper Cek apakah Aksi Reklas & Ubah pada Aset ASTAP Terkunci
                isAstapActionLocked(item) {
                    if (!item) return false;
                    return !!(
                        this.isItemLocked(item) || 
                        this.isMutasiKeluarFull(item) || 
                        this.isKemitraanReturned(item) || 
                        this.isHibahKeluar(item)
                    );
                },

                isReklasBelanjaModal() {
                    const it = this.selectedAstapReklas;
                    if (!it) return true;
                    const sd = String(it.sumber_dana || it.sumber_dana_raw || '').toLowerCase();
                    if (sd === 'hibah' || sd === 'kemitraan' || sd === 'belanja_barang' || sd === 'belanja_rekening' || sd === 'pelimpahan_skpd' || sd === 'mutasi_masuk' || sd === 'pelimpahan' || sd === 'mutasi') {
                        return false;
                    }
                    if (it.kemitraan || it.category === 'KEMITRAAN' || it.jenis_reklas === 'HIBAH_MASUK') {
                        return false;
                    }
                    return true;
                },

                getReklasKemitraanPhysicalType() {
                    return this.detectKemitraanPhysicalType();
                },

                getSourcePhysicalType(item) {
                    const it = item || this.selectedAstapReklas;
                    if (!it) return null;
                    const effKib = (typeof this.getEffectiveKibCategory === 'function') ? this.getEffectiveKibCategory(it) : (it.category || '');
                    if (effKib === 'KIB C') return 'gedung';
                    if (effKib === 'KIB B') return 'mesin';
                    if (effKib === 'KIB A') return 'tanah';
                    if (effKib === 'KIB D') return 'jaringan';
                    if (effKib === 'KIB E') return 'lainnya';
                    if (effKib === 'ATB') return 'atb';
                    return this.detectKemitraanPhysicalType(it);
                },

                getTargetPhysicalType() {
                    if (!this.reklasTujuanKib) return null;
                    if (this.reklasTujuanKib === 'KEMITRAAN') {
                        return this.getReklasKemitraanPhysicalType();
                    }
                    if (this.reklasTujuanKib === 'KIB A') return 'tanah';
                    if (this.reklasTujuanKib === 'KIB B') return 'mesin';
                    if (this.reklasTujuanKib === 'KIB C') return 'gedung';
                    if (this.reklasTujuanKib === 'KIB D') return 'jaringan';
                    if (this.reklasTujuanKib === 'KIB E') return 'lainnya';
                    if (this.reklasTujuanKib === 'ATB') return 'atb';
                    if (this.reklasTujuanKib === 'ASET LAIN' || this.reklasTujuanKib === 'ASET LAIN-LAIN') return 'aset_lain';
                    return null;
                },

                isReklasSamePhysicalType() {
                    const src = this.getSourcePhysicalType();
                    const tgt = this.getTargetPhysicalType();
                    return Boolean(src && tgt && src === tgt);
                },

                getPhysicalTypeLabel(type) {
                    if (!type) return '';
                    const map = {
                        'tanah': 'Tanah (KIB A)',
                        'mesin': 'Peralatan & Mesin (KIB B)',
                        'gedung': 'Gedung & Bangunan (KIB C)',
                        'jaringan': 'Jalan, Irigasi & Jaringan (KIB D)',
                        'lainnya': 'Aset Tetap Lainnya (KIB E)',
                        'atb': 'Aset Tak Berwujud (ATB)',
                        'aset_lain': 'Aset Lain-Lain'
                    };
                    return map[type] || String(type).toUpperCase();
                },

                getEffectiveKibCategory(astap) {
                    if (!astap) return 'KIB B';
                    let cat = String(astap.category || '').toUpperCase().trim();
                    if (cat === 'KIB A' || cat === 'KIB B' || cat === 'KIB C' || cat === 'KIB D' || cat === 'KIB E') {
                        return cat;
                    }

                    let spec = astap.spesifikasi_json;
                    if (typeof spec === 'string') {
                        try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                    }

                    // 1. Periksa kategori_kib dari spesifikasi_json
                    const kibSpec = String(spec?.kategori_kib || '').toUpperCase();
                    if (kibSpec.includes('KIB A') || kibSpec.includes('TANAH')) return 'KIB A';
                    if (kibSpec.includes('KIB B') || kibSpec.includes('MESIN') || kibSpec.includes('PERALATAN')) return 'KIB B';
                    if (kibSpec.includes('KIB C') || kibSpec.includes('GEDUNG') || kibSpec.includes('BANGUNAN')) return 'KIB C';
                    if (kibSpec.includes('KIB D') || kibSpec.includes('JARINGAN') || kibSpec.includes('JALAN') || kibSpec.includes('IRIGASI')) return 'KIB D';
                    if (kibSpec.includes('KIB E') || kibSpec.includes('LAINNYA') || kibSpec.includes('BUKU')) return 'KIB E';

                    // 2. Periksa kode barang 108
                    const kd = String(astap.kode_barang || astap.kode_108 || astap.jenis_astap?.sub_sub_rincian_objek || '');
                    if (kd.endsWith('.001') || kd.includes('.01.001') || kd.startsWith('1.3.1') || kd.includes('.01.01.01.001')) return 'KIB A';
                    if (kd.endsWith('.002') || kd.includes('.01.002') || kd.startsWith('1.3.2') || kd.includes('.01.01.01.002')) return 'KIB B';
                    if (kd.endsWith('.003') || kd.includes('.01.003') || kd.startsWith('1.3.3') || kd.includes('.01.01.01.003')) return 'KIB C';
                    if (kd.endsWith('.004') || kd.includes('.01.004') || kd.startsWith('1.3.4') || kd.includes('.01.01.01.004')) return 'KIB D';
                    if (kd.endsWith('.005') || kd.includes('.01.005') || kd.startsWith('1.3.5') || kd.includes('.01.01.01.005')) return 'KIB E';

                    // 3. Periksa isi repeater yang valid
                    if (spec?.mesin_items?.some(m => m.mesin_nama_barang || m.mesin_merk || m.mesin_type || m.mesin_no_pabrik || (parseFloat(m.mesin_nilai_satuan) > 0))) return 'KIB B';
                    if (spec?.tanah_items?.some(t => t.tanah_luas_m2 || t.tanah_hak || t.tanah_sertifikat_no || (parseFloat(t.tanah_nilai_satuan) > 0))) return 'KIB A';
                    if (spec?.gedung_items?.some(g => g.gedung_nama_barang || g.gedung_luas_m2 || g.gedung_luas_lantai || g.gedung_bertingkat || (parseFloat(g.gedung_nilai_satuan) > 0))) return 'KIB C';
                    if (spec?.jaringan_items?.some(j => j.jaringan_nama_barang || j.jaringan_konstruksi || j.jaringan_panjang || (parseFloat(j.jaringan_nilai_satuan) > 0))) return 'KIB D';
                    if (spec?.lainnya_items?.some(l => l.lainnya_nama_barang || l.lainnya_judul || l.lainnya_pencipta || (parseFloat(l.lainnya_nilai_satuan) > 0))) return 'KIB E';

                    // 4. Periksa nama barang
                    const nama = String(astap.nama_barang || '').toLowerCase();
                    if (nama.includes('tanah')) return 'KIB A';
                    if (nama.includes('gedung') || nama.includes('bangunan')) return 'KIB C';
                    if (nama.includes('jalan') || nama.includes('jaringan') || nama.includes('irigasi')) return 'KIB D';
                    if (nama.includes('buku') || nama.includes('hewan') || nama.includes('kesenian')) return 'KIB E';

                    return 'KIB B';
                },

                detectKemitraanPhysicalType(item) {
                    const it = item || this.selectedAstapReklas;
                    const kem = it?.kemitraan || {};

                    // 1. PRIORITAS TERTINGGI: Periksa spesifikasi_json (kategori_kib & repeater items)
                    let spec = it?.spesifikasi_json;
                    if (typeof spec === 'string') {
                        try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                    }
                    spec = (spec && typeof spec === 'object') ? spec : {};

                    const kibSpec = String(spec.kategori_kib || '').toUpperCase();
                    if (kibSpec.includes('KIB C') || kibSpec.includes('GEDUNG') || kibSpec.includes('BANGUNAN')) return 'gedung';
                    if (kibSpec.includes('KIB B') || kibSpec.includes('MESIN') || kibSpec.includes('PERALATAN')) return 'mesin';
                    if (kibSpec.includes('KIB A') || kibSpec.includes('TANAH')) return 'tanah';
                    if (kibSpec.includes('KIB D') || kibSpec.includes('JARINGAN') || kibSpec.includes('JALAN') || kibSpec.includes('IRIGASI')) return 'jaringan';
                    if (kibSpec.includes('KIB E') || kibSpec.includes('LAINNYA') || kibSpec.includes('BUKU')) return 'lainnya';

                    if (Array.isArray(spec.gedung_items) && spec.gedung_items.length > 0 && spec.gedung_items.some(g => g.gedung_nama_barang || g.gedung_luas_m2 || g.gedung_luas_lantai || g.gedung_bertingkat || (parseFloat(g.gedung_nilai_satuan) > 0))) return 'gedung';
                    if (Array.isArray(spec.mesin_items) && spec.mesin_items.length > 0 && spec.mesin_items.some(m => m.mesin_nama_barang || m.mesin_merk || m.mesin_type || m.mesin_no_pabrik || (parseFloat(m.mesin_nilai_satuan) > 0))) return 'mesin';
                    if (Array.isArray(spec.tanah_items) && spec.tanah_items.length > 0 && spec.tanah_items.some(t => t.tanah_nama_barang || t.tanah_luas_m2 || t.tanah_hak || t.tanah_sertifikat_no || (parseFloat(t.tanah_nilai_satuan) > 0))) return 'tanah';
                    if (Array.isArray(spec.jaringan_items) && spec.jaringan_items.length > 0 && spec.jaringan_items.some(j => j.jaringan_nama_barang || j.jaringan_konstruksi || (parseFloat(j.jaringan_nilai_satuan) > 0))) return 'jaringan';
                    if (Array.isArray(spec.lainnya_items) && spec.lainnya_items.length > 0 && spec.lainnya_items.some(l => l.lainnya_nama_barang || l.lainnya_judul || (parseFloat(l.lainnya_nilai_satuan) > 0))) return 'lainnya';

                    // 2. PRIORITAS KEDUA: Sub-Sub 108 / Sub-Rincian yang aktif dipilih di modal
                    const subSubKd = this.reklasSubSubRincianKode || '';
                    const subSubNm = (this.reklasSubSubRincianNama || '').toLowerCase();
                    if (subSubKd) {
                        if (subSubKd.endsWith('.001') || subSubKd.endsWith('.01') || subSubKd.includes('.01.01.001') || subSubKd.startsWith('1.3.1')) return 'tanah';
                        if (subSubKd.endsWith('.003') || subSubKd.endsWith('.03') || subSubKd.includes('.01.01.003') || subSubKd.startsWith('1.3.3')) return 'gedung';
                        if (subSubKd.endsWith('.004') || subSubKd.endsWith('.04') || subSubKd.includes('.01.01.004') || subSubKd.startsWith('1.3.4')) return 'jaringan';
                        if (subSubKd.endsWith('.005') || subSubKd.endsWith('.05') || subSubKd.includes('.01.01.005') || subSubKd.startsWith('1.3.5')) return 'lainnya';
                        if (subSubKd.endsWith('.002') || subSubKd.endsWith('.02') || subSubKd.includes('.01.01.002') || subSubKd.startsWith('1.3.2')) return 'mesin';
                    }
                    if (subSubNm) {
                        if (subSubNm.includes('tanah') || subSubNm.includes('lahan')) return 'tanah';
                        if (subSubNm.includes('gedung') || subSubNm.includes('bangunan')) return 'gedung';
                        if (subSubNm.includes('jalan') || subSubNm.includes('jaringan') || subSubNm.includes('irigasi') || subSubNm.includes('pipa')) return 'jaringan';
                        if (subSubNm.includes('lainnya') || subSubNm.includes('buku') || subSubNm.includes('seni')) return 'lainnya';
                        if (subSubNm.includes('peralatan') || subSubNm.includes('mesin') || subSubNm.includes('alat') || subSubNm.includes('kendaraan') || subSubNm.includes('alkes')) return 'mesin';
                    }

                    // 3. PRIORITAS KETIGA: Kode 108 Aset Asal / Sub-Sub Rincian Akun Kemitraan (1.5.2)
                    const asalKode = String(it?.kode_barang || it?.kode_108 || kem?.kode_108 || it?.jenis_aset_kode || it?.jenis_astap?.sub_sub_rincian_objek || '').trim();
                    if (asalKode) {
                        if (asalKode.endsWith('.001') || asalKode.includes('.01.01.01.001') || asalKode.includes('.01.01.001') || asalKode.startsWith('1.3.1')) return 'tanah';
                        if (asalKode.endsWith('.003') || asalKode.includes('.01.01.01.003') || asalKode.includes('.01.01.003') || asalKode.startsWith('1.3.3')) return 'gedung';
                        if (asalKode.endsWith('.004') || asalKode.includes('.01.01.01.004') || asalKode.includes('.01.01.004') || asalKode.startsWith('1.3.4')) return 'jaringan';
                        if (asalKode.endsWith('.005') || asalKode.includes('.01.01.01.005') || asalKode.includes('.01.01.005') || asalKode.startsWith('1.3.5')) return 'lainnya';
                        if (asalKode.endsWith('.002') || asalKode.includes('.01.01.01.002') || asalKode.includes('.01.01.002') || asalKode.startsWith('1.3.2')) return 'mesin';
                    }

                    // 4. PRIORITAS KEEMPAT: Uraian Sub-Sub Rincian 108 Aset Asal
                    const uraianSub = String(it?.jenis_astap?.uraian_sub_sub_rincian || it?.jenis_astap?.uraian_sub_rincian || kem?.jenis_astap?.uraian_sub_sub_rincian || '').toLowerCase();
                    if (uraianSub.includes('tanah')) return 'tanah';
                    if (uraianSub.includes('gedung') || uraianSub.includes('bangunan')) return 'gedung';
                    if (uraianSub.includes('jalan') || uraianSub.includes('jaringan') || uraianSub.includes('irigasi')) return 'jaringan';
                    if (uraianSub.includes('lainnya') || uraianSub.includes('buku') || uraianSub.includes('seni')) return 'lainnya';
                    if (uraianSub.includes('mesin') || uraianSub.includes('peralatan') || uraianSub.includes('alat')) return 'mesin';

                    // 5. PRIORITAS KELIMA: Satuan Barang
                    const satuan = String(it?.satuan || kem?.satuan || '').toLowerCase().trim();
                    if (satuan.includes('gedung') || satuan.includes('bangunan') || satuan.includes('ruang') || satuan.includes('lantai')) return 'gedung';
                    if (satuan.includes('bidang') || satuan.includes('persil') || satuan.includes('hektar') || satuan.includes('are')) return 'tanah';
                    if (satuan.includes('km') || satuan.includes('meter') || satuan.includes('ruas')) return 'jaringan';

                    // 6. PRIORITAS KEENAM: Nama Barang / Keterangan
                    const asalNama = String(it?.nama_barang || kem?.keterangan || '').toLowerCase();
                    if (asalNama.includes('tanah') || asalNama.includes('lahan') || asalNama.includes('kavling')) return 'tanah';
                    if (asalNama.includes('gedung') || asalNama.includes('bangunan') || asalNama.includes('rumah potong') || asalNama.includes('ruang') || asalNama.includes('paviliun') || asalNama.includes('rumah') || asalNama.includes('gudang') || asalNama.includes('instalasi') || asalNama.includes('kantor') || asalNama.includes('aula') || asalNama.includes('rph')) return 'gedung';
                    if (asalNama.includes('jalan') || asalNama.includes('irigasi') || asalNama.includes('jaringan') || asalNama.includes('pipa') || asalNama.includes('saluran') || asalNama.includes('kabel') || asalNama.includes('drainase') || asalNama.includes('aspal')) return 'jaringan';
                    if (asalNama.includes('buku') || asalNama.includes('seni') || asalNama.includes('hewan') || asalNama.includes('tanaman') || asalNama.includes('software') || asalNama.includes('aplikasi')) return 'lainnya';
                    if (asalNama.includes('mesin') || asalNama.includes('alat') || asalNama.includes('kendaraan') || asalNama.includes('peralatan') || asalNama.includes('alkes') || asalNama.includes('analyzer') || asalNama.includes('centrifuge') || asalNama.includes('ventilator') || asalNama.includes('komputer') || asalNama.includes('printer') || asalNama.includes('server') || asalNama.includes('genset') || asalNama.includes('pompa')) return 'mesin';

                    // 7. PRIORITAS KETUJUH: Atribut spesifikasi individu
                    if (spec.konstruksi_bertingkat || spec.luas_lantai_m2 || spec.luas_m2_gedung || spec.bertingkat || spec.beton) return 'gedung';
                    if (spec.merk || spec.type || spec.no_pabrik || spec.no_rangka || spec.no_mesin || spec.ukuran_cc) return 'mesin';
                    if (spec.luas_m2 || spec.hak_tanah || spec.sertifikat_no || spec.tanah_hak) return 'tanah';
                    if (spec.panjang_km || spec.lebar_m) return 'jaringan';

                    // 8. Asal KIB jika ada
                    const asalKib = String(it?.asal_kib || kem?.asal_kib || '').toUpperCase().trim();
                    if (asalKib === 'KIB C') return 'gedung';
                    if (asalKib === 'KIB B') return 'mesin';
                    if (asalKib === 'KIB A') return 'tanah';
                    if (asalKib === 'KIB D') return 'jaringan';
                    if (asalKib === 'KIB E') return 'lainnya';

                    return 'mesin';
                },

                // State Autocomplete Mitra Rekanan Kemitraan (Sinkron dengan Form Kemitraan)
                masterMitraList: (window.dbMitraKemitraans && Array.isArray(window.dbMitraKemitraans)) ? [...window.dbMitraKemitraans] : [],
                isReklasMitraDropdownOpen: false,

                get filteredReklasMitraList() {
                    const q = (this.reklasSpekBaru?.kemitraan_mitra || '').toLowerCase().trim();
                    if (!q) return this.masterMitraList.slice(0, 15);
                    return this.masterMitraList.filter(m => m && m.nama && m.nama.toLowerCase().includes(q));
                },

                onReklasMitraInput(val) {
                    const q = (val !== undefined ? val : (this.reklasSpekBaru?.kemitraan_mitra || '')).trim().toLowerCase();
                    if (!q) return;
                    const match = this.masterMitraList.find(m => m && m.nama && m.nama.trim().toLowerCase() === q);
                    if (match) {
                        if (match.pimpinan && !this.reklasSpekBaru.kemitraan_pimpinan) {
                            this.reklasSpekBaru.kemitraan_pimpinan = match.pimpinan;
                        }
                        if (match.alamat && !this.reklasSpekBaru.kemitraan_alamat) {
                            this.reklasSpekBaru.kemitraan_alamat = match.alamat;
                        }
                    }
                },

                selectReklasMitra(mitra) {
                    if (!this.reklasSpekBaru) this.reklasSpekBaru = {};
                    if (typeof mitra === 'string') {
                        this.reklasSpekBaru.kemitraan_mitra = mitra;
                        const match = this.masterMitraList.find(m => m && m.nama && m.nama.trim().toLowerCase() === mitra.trim().toLowerCase());
                        if (match) {
                            if (match.pimpinan) this.reklasSpekBaru.kemitraan_pimpinan = match.pimpinan;
                            if (match.alamat) this.reklasSpekBaru.kemitraan_alamat = match.alamat;
                        }
                    } else if (mitra && typeof mitra === 'object') {
                        this.reklasSpekBaru.kemitraan_mitra = mitra.nama || '';
                        if (mitra.pimpinan) this.reklasSpekBaru.kemitraan_pimpinan = mitra.pimpinan;
                        if (mitra.alamat) this.reklasSpekBaru.kemitraan_alamat = mitra.alamat;
                    }
                    this.isReklasMitraDropdownOpen = false;
                },

                reklasSpekBaruItems: [],
                activeSpekUnitTab: 0,

                reklasSpekBaru: {
                    // KIB A - Tanah
                    tanah_luas_m2: '',
                    tanah_hak: 'Hak Pakai',
                    tanah_sertifikat_no: '',
                    tanah_sertifikat_tgl: '',
                    tanah_penggunaan: '',
                    tanah_asal_usul: 'Pengadaan APBD / BLUD',
                    tanah_alamat: '',

                    // KIB B - Mesin
                    mesin_merk: '',
                    mesin_type: '',
                    mesin_no_pabrik: '',
                    mesin_ukuran_cc: '',
                    mesin_bahan: 'Logam / Komponen Elektronik',
                    mesin_no_polisi: '',

                    // KIB C - Gedung
                    gedung_konstruksi_bertingkat: 'Bertingkat',
                    gedung_konstruksi_beton: 'Beton',
                    gedung_luas_lantai_m2: '',
                    gedung_dokumen_nomor: '',
                    gedung_dokumen_tgl: '',
                    gedung_status_tanah: 'Tanah Pemda',
                    gedung_alamat: '',

                    // KIB D - Jaringan
                    jaringan_konstruksi: 'Aspal / Beton',
                    jaringan_panjang_km: '',
                    jaringan_lebar_m: '',
                    jaringan_luas_m2: '',

                    // KIB E - Lainnya
                    lainnya_judul_pencipta: '',
                    lainnya_bahan: 'Kertas / Kanvas / Lainnya',

                    // ATB - Aset Tak Berwujud
                    atb_judul_nama: '',
                    atb_nama_software: '',
                    atb_pencipta: '',
                    atb_pengembang: '',
                    atb_spesifikasi: '',
                    atb_masa_manfaat: '4',
                    atb_nomor_lisensi: '',

                    // KEMITRAAN - Kemitraan Pihak Ketiga (1.5.2)
                    kemitraan_skema: 'Sewa',
                    kemitraan_mitra: '',
                    kemitraan_pimpinan: '',
                    kemitraan_alamat: '',
                    kemitraan_perjanjian_no: '',
                    kemitraan_tanggal_pks: new Date().toISOString().split('T')[0],
                    kemitraan_tanggal_mulai: new Date().toISOString().split('T')[0],
                    kemitraan_tanggal_selesai: '',
                    kemitraan_jangka_waktu: '5 Tahun',
                    kemitraan_harga_sewa: '',
                    kemitraan_periode_sewa: 'Per Tahun',
                    kemitraan_nilai_kontribusi: '',
                    kemitraan_keterangan_kontribusi: '',
                },

                isItemExtracom(it) {
                    if (!it) return false;

                    // Tanah (KIB A), Gedung (KIB C), Jaringan (KIB D), KDP (KIB F), ATB, & Aset Lain tidak menjadi ekstrakomptabel kecuali eksplisit ditandai
                    const cat = (it.category || '').toString().trim().toUpperCase();
                    const kode = (it.kode_barang || it.kode_108 || it.jenis_aset_kode || '').toString().trim();
                    if (['KIB A', 'KIB C', 'KIB D', 'KDP', 'KIB F', 'ATB', 'ASET LAIN', 'ASET LAINNYA', 'ASET LAIN-LAIN'].includes(cat)
                        || kode.startsWith('1.3.1') || kode.startsWith('1.3.3') || kode.startsWith('1.3.4') || kode.startsWith('1.3.6') || kode.startsWith('1.5.3') || kode.startsWith('1.5.4')) {
                        return false;
                    }

                    if (it.is_extracomtable === true || it.is_extracomtable === 1 || it.is_extracomtable === '1') return true;
                    if (it.jenis_reklas === 'EKSTRAKOMPTABEL' || it.tujuan_kib === 'EKSTRAKOMPTABEL') return true;
                    if (cat === 'EXTRACOM') return true;
                    if (typeof resolveItemCategory === 'function' && resolveItemCategory(it) === 'EXTRACOM') return true;

                    let spec = it.spesifikasi_json;
                    if (typeof spec === 'string') {
                        try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                    }
                    if (spec && typeof spec === 'object') {
                        if (spec.is_extracomtable === true || spec.is_extracom === true) return true;
                        if (it.is_extracomtable !== false) {
                            if (Array.isArray(spec.lainnya_items) && spec.lainnya_items.some(l => !!l.is_extracom || (parseFloat(l.lainnya_nilai_satuan || 0) > 0 && parseFloat(l.lainnya_nilai_satuan || 0) <= 300000))) return true;
                            if (Array.isArray(spec.mesin_items) && spec.mesin_items.some(m => !!m.is_extracom || (parseFloat(m.mesin_nilai_satuan || 0) > 0 && parseFloat(m.mesin_nilai_satuan || 0) <= 300000))) return true;
                        }
                    }

                    // Cek harga satuan barang / nilai reklas (<= 300.000) hanya berlaku untuk KIB B / KIB E yang belum definitif intrakom
                    if (cat === 'KIB B' || cat === 'KIB E' || !cat) {
                        const unitPrice = parseFloat(it.harga_satuan || (it.jumlah_volume > 0 ? (it.total_realisasi_num || it.total_realisasi || 0) / it.jumlah_volume : 0));
                        if (unitPrice > 0 && unitPrice <= 300000 && it.is_extracomtable !== false) return true;
                    }

                    return false;
                },

                isCurrentAstapExtracom() {
                    return this.isItemExtracom(this.selectedAstapReklas);
                },

                isExtracomAllowedTujuanKib(kib) {
                    const normalized = String(kib || '').trim().toUpperCase();
                    return ['KIB B', 'KIB E', 'KEMITRAAN', 'ASET LAIN', 'ASET LAIN-LAIN', 'ASET LAINNYA'].includes(normalized);
                },

                isTargetExtracom() {
                    // Kemitraan (Akun 1.5.2) selalu menggunakan format spesifikasi teknis lengkap (Reguler / Gambar 1)
                    if (this.reklasTujuanKib === 'KEMITRAAN') return false;

                    if (this.reklasSpekBaru && typeof this.reklasSpekBaru.is_extracom === 'boolean') {
                        return this.reklasSpekBaru.is_extracom;
                    }
                    if (this.reklasJenis === 'extracom') return true;
                    if (this.reklasJenis === 'intracom') return false;
                    return this.isCurrentAstapExtracom();
                },

                isKemitraanAktif() {
                    const it = this.selectedAstapReklas;
                    if (!it) return false;
                    const cat = (it.category || '').toString().trim().toUpperCase();
                    const kode = (it.kode_barang || it.kode_108 || it.jenis_aset_kode || '').toString().trim();
                    const isKemitraan = cat === 'KEMITRAAN' || kode.startsWith('1.5.2') || !!it.kemitraan;
                    if (!isKemitraan) return false;

                    const rawStatus = (it.status_konsesi || it.kemitraan?.status_konsesi || '').toString().trim();
                    if (!rawStatus) return true;

                    const endedStatuses = [
                        'konsesi berakhir',
                        'selesai / reklasifikasi',
                        'selesai',
                        'dihentikan',
                        'berakhir',
                        'putus kontrak'
                    ];
                    return !endedStatuses.includes(rawStatus.toLowerCase());
                },

                isReklasExtracomDisabled() {
                    if (!this.selectedAstapReklas) return false;
                    if (this.isKemitraanAktif()) return true;
                    if (this.isCurrentAstapExtracom()) return false; // Selalu aktif untuk direklas balik ke Intrakom
                    const it = this.selectedAstapReklas;
                    const cat = typeof resolveItemCategory === 'function' ? resolveItemCategory(it) : (it.category || '');
                    const kode = it.kode_barang || it.jenis_aset_kode || '';
                    if (kode.startsWith('1.3.1') || kode.startsWith('1.3.3') || kode.startsWith('1.3.4') || kode.startsWith('1.3.6') || kode.startsWith('1.5.3') || kode.startsWith('1.5.2')) {
                        return true;
                    }
                    return (cat === 'KIB A' || cat === 'KIB C' || cat === 'KIB D' || cat === 'KIB F' || cat === 'ATB' || cat === 'KEMITRAAN');
                },

                isCurrentAstapKdp() {
                    if (!this.selectedAstapReklas) return false;
                    const it = this.selectedAstapReklas;
                    const cat = typeof resolveItemCategory === 'function' ? resolveItemCategory(it) : (it.category || '');
                    const kode = it.kode_barang || it.jenis_aset_kode || '';
                    return (cat === 'KIB F' || kode.startsWith('1.3.6'));
                },

                isCurrentAstapKonstruksi() {
                    return this.isCurrentAstapKdp();
                },

                isReklasKdpDisabled() {
                    if (!this.selectedAstapReklas) return true;
                    if (this.isKemitraanAktif()) return true;
                    return !this.isCurrentAstapKdp();
                },

                getReklasNilaiBaru() {
                    if (!this.selectedAstapReklas) return 0;
                    if (this.reklasJenis === 'koreksi_nilai') {
                        return parseFloat(this.reklasNilaiRealisasiBaru) || this.getReklasExtracomTotal();
                    }
                    const baseVal = parseFloat(this.selectedAstapReklas.total_realisasi_num || this.selectedAstapReklas.harga_satuan || 0);
                    const selisih = parseFloat(this.reklasNominalKoreksi) || 0;
                    if (this.reklasTipeKoreksiNilai === 'kurang') {
                        return Math.max(0, baseVal - selisih);
                    } else {
                        return baseVal + selisih;
                    }
                },

                setReklasArahKoreksi(tipe) {
                    this.reklasTipeKoreksiNilai = tipe;
                    this.reklasNilaiRealisasiBaru = this.getReklasNilaiBaru();
                },

                onReklasSelisihChanged() {
                    this.reklasNilaiRealisasiBaru = this.getReklasNilaiBaru();
                },

                onReklasNilaiBaruChanged() {
                    if (!this.selectedAstapReklas) return;
                    const baseVal = parseFloat(this.selectedAstapReklas.total_realisasi_num || this.selectedAstapReklas.harga_satuan || 0);
                    const targetBaru = parseFloat(this.reklasNilaiRealisasiBaru) || 0;
                    
                    if (targetBaru < baseVal) {
                        this.reklasTipeKoreksiNilai = 'kurang';
                        this.reklasNominalKoreksi = Math.max(0, baseVal - targetBaru);
                    } else {
                        this.reklasTipeKoreksiNilai = 'tambah';
                        this.reklasNominalKoreksi = Math.max(0, targetBaru - baseVal);
                    }
                },

                formatRupiahInput(val) {
                    if (val === undefined || val === null || val === '') return '';
                    const num = Math.round(Number(val));
                    if (isNaN(num)) return '';
                    return num.toLocaleString('id-ID');
                },

                updateItemHargaSatuan(item, eventOrText) {
                    let rawText = '';
                    let targetEl = null;
                    if (eventOrText && typeof eventOrText === 'object') {
                        if (eventOrText.target) {
                            targetEl = eventOrText.target;
                            rawText = targetEl.value || '';
                        }
                    } else {
                        rawText = String(eventOrText || '');
                    }

                    const cleanDigits = String(rawText || '').replace(/[^0-9]/g, '');
                    const num = cleanDigits ? parseInt(cleanDigits, 10) : 0;
                    item.harga_satuan = num;

                    if (targetEl) {
                        targetEl.value = num > 0 ? num.toLocaleString('id-ID') : '';
                    }

                    this.onReklasItemPriceChanged();
                },

                onReklasItemPriceChanged() {
                    if (!this.selectedAstapReklas) return;
                    const baseVal = parseFloat(this.selectedAstapReklas.total_realisasi_num || this.selectedAstapReklas.harga_satuan || 0);
                    const totalNew = this.getReklasExtracomTotal();
                    this.reklasNilaiRealisasiBaru = totalNew;

                    if (totalNew < baseVal) {
                        this.reklasTipeKoreksiNilai = 'kurang';
                        this.reklasNominalKoreksi = Math.max(0, baseVal - totalNew);
                    } else {
                        this.reklasTipeKoreksiNilai = 'tambah';
                        this.reklasNominalKoreksi = Math.max(0, totalNew - baseVal);
                    }
                },

                getRmbAsalLabel() {
                    if (!this.selectedAstapReklas) return '-';
                    const cat = this.selectedAstapReklas.category || 'KIB B';
                    if (this.reklasJenis === 'kdp') return 'KIB F (KDP / Konstruksi)';
                    if (this.reklasJenis === 'intracom') return 'Ekstrakomptabel (Luar Neraca)';
                    if (this.reklasJenis === 'extracom') return `${cat} (Neraca Aset Tetap)`;
                    if (this.reklasJenis === 'pindah_kib') return `${cat} (KIB Asal / Akun Lama)`;
                    if (this.reklasJenis === 'koreksi_nilai') return `${cat} (Nilai Tercatat Semula)`;
                    return `${cat} (Rekening Semula)`;
                },

                getRmbTujuanLabel() {
                    if (!this.selectedAstapReklas) return '-';
                    if (this.reklasJenis === 'kdp') return `${this.reklasTujuanKib || 'KIB C'} (Definitif)`;
                    if (this.reklasJenis === 'extracom') return 'Ekstrakomptabel (Luar Neraca)';
                    if (this.reklasJenis === 'intracom') return `${this.reklasTujuanKib || 'KIB B'} (Neraca Aset Tetap)`;
                    if (this.reklasJenis === 'pindah_kib') {
                        const tujuanKib = this.reklasTujuanKib || 'KIB Tujuan';
                        const tujuanKd = this.reklasTujuanKode ? ` (${this.reklasTujuanKode})` : '';
                        return `${tujuanKib}${tujuanKd}`;
                    }
                    if (this.reklasJenis === 'koreksi_nilai') {
                        const sign = this.reklasTipeKoreksiNilai === 'kurang' ? '-' : '+';
                        const selisihFmt = 'Rp ' + Number(this.reklasNominalKoreksi || 0).toLocaleString('id-ID');
                        return `Koreksi Nilai ${sign} ${selisihFmt} (Nilai Baru: Rp ${Number(this.getReklasNilaiBaru()).toLocaleString('id-ID')})`;
                    }
                    return 'Rekening Simda Baru';
                },

                isCurrentAstapMutasiKeluarFull() {
                    if (!this.selectedAstapReklas) return false;
                    const it = this.selectedAstapReklas;
                    if (it.jenis_reklas === 'MUTASI_EKSTERNAL' || it.is_mutasi_keluar_full) return true;
                    if (it.mutasi_keluar && !it.is_mutasi_keluar_partial) return true;
                    if (it.registers && Array.isArray(it.registers) && it.registers.length > 0) {
                        const activeCount = it.registers.filter(r => r.status !== 'Mutasi Keluar OPD').length;
                        if (activeCount === 0) return true;
                    }
                    return false;
                },

                closeReklasModal() {
                    this.showReklasModal = false;
                    if (this.reklasReturnToUrl) {
                        window.location.href = this.reklasReturnToUrl;
                    }
                },

                openReklas(item, specificReg = null) {
                    this.selectedAstapReklas = item;

                    // Proteksi jika aset kemitraan telah dikembalikan ke rekanan / dibatalkan
                    if (this.isKemitraanReturned(item)) {
                        this.showKemitraanReturnedWarning(item, 'reklas');
                        return;
                    }

                    // Proteksi jika aset kemitraan masih dalam masa konsesi Aktif
                    if (this.isKemitraanKonsesiAktif(item)) {
                        this.showKemitraanAktifReklasWarning(item);
                        return;
                    }

                    // Proteksi jika aset telah 100% mutasi keluar ke OPD lain
                    if (this.isMutasiKeluarFull(item)) {
                        this.showMutasiKeluarLockedWarning(item, 'reklas');
                        return;
                    }

                    // Proteksi jika aset telah dihibahkan keluar dari RSUD
                    if (this.isHibahKeluar(item)) {
                        this.showHibahKeluarLockedWarning(item, 'reklas');
                        return;
                    }

                    // Proteksi jika aset belum tutup buku
                    if (!this.isItemLocked(item)) {
                        this.showBelumTutupBukuReklasWarning(item);
                        return;
                    }

                    // Jika register spesifik sudah berstatus Mutasi Keluar OPD
                    if (specificReg && specificReg.id && specificReg.status === 'Mutasi Keluar OPD') {
                        this.showToast('Unit register ini sudah dimutasi keluar ke OPD lain dan tidak dapat dimutasi lagi.', 'error');
                        return;
                    }

                    const kode = item.kode_barang || item.jenis_aset_kode || item.kode_rekening || '';
                    const isExtracomNow = this.isCurrentAstapExtracom();
                    const cat = (typeof this.getEffectiveKibCategory === 'function')
                        ? this.getEffectiveKibCategory(item)
                        : (typeof resolveItemCategory === 'function' ? resolveItemCategory(item) : (item.category || ''));
                    const namaBarang = (item.nama_barang || '').toLowerCase();
                    const isKemitraanOrSewa = (cat === 'KEMITRAAN' || kode.startsWith('1.5.2') || kode.startsWith('1.4') || namaBarang.includes('kemitraan') || namaBarang.startsWith('sewa '));
                    const isNonExtracom = (kode.startsWith('1.3.1') || kode.startsWith('1.3.3') || kode.startsWith('1.3.4') || kode.startsWith('1.3.6') || kode.startsWith('1.5.3') || isKemitraanOrSewa || cat === 'KIB A' || cat === 'KIB C' || cat === 'KIB D' || cat === 'KIB F' || cat === 'ATB' || cat === 'KEMITRAAN');
                    const isAlreadyOut = this.isCurrentAstapMutasiKeluarFull();
                    const isKdp = (cat === 'KIB F' || kode.startsWith('1.3.6'));

                    // Inisialisasi NIBAR yang dipilih untuk mutasi eksternal (KDP belum selesai, tidak boleh mutasi eksternal)
                    if (specificReg && specificReg.id && !isAlreadyOut && !isKdp) {
                        this.reklasSelectedNibarIds = [specificReg.id];
                        this.reklasJenis = 'mutasi_eksternal';
                        this.reklasTujuanKib = 'MUTASI_OPD';
                    } else {
                        const activeRegs = (item.registers || []).filter(r => r.status !== 'Mutasi Keluar OPD' && r.status !== 'Dihibahkan');
                        this.reklasSelectedNibarIds = activeRegs.map(r => r.id);
                        if (this.isKemitraanAktif()) {
                            this.reklasJenis = 'pindah_kib';
                            this.reklasTujuanKib = 'KEMITRAAN';
                            this.reklasKemitraanTipeFisik = this.detectKemitraanPhysicalType(item);
                        } else if (isAlreadyOut) {
                            // Aset yang sudah mutasi keluar tidak boleh mutasi eksternal lagi
                            this.reklasJenis = 'pindah_kib';
                            this.reklasTujuanKib = cat || 'KIB B';
                        } else if (isExtracomNow) {
                            // Kebalikan: dari Ekstrakomptabel dikapitalisasi ke Intrakomptabel
                            this.reklasJenis = 'intracom';
                            this.reklasTujuanKib = (kode.startsWith('1.3.5') || cat === 'KIB E') ? 'KIB E' : 'KIB B';
                        } else if (cat === 'KIB F' || kode.startsWith('1.3.6')) {
                            // Proyek KDP selesai -> Kapitalisasi ke KIB C / D Definitif
                            this.reklasJenis = 'kdp';
                            this.reklasTujuanKib = 'KIB C';
                        } else if (isKemitraanOrSewa) {
                            this.reklasJenis = 'pindah_kib';
                            const pType = this.detectKemitraanPhysicalType(item);
                            this.reklasKemitraanTipeFisik = pType;
                            let autoKib = 'KIB B';
                            if (pType === 'gedung') autoKib = 'KIB C';
                            else if (pType === 'mesin') autoKib = 'KIB B';
                            else if (pType === 'tanah') autoKib = 'KIB A';
                            else if (pType === 'jaringan') autoKib = 'KIB D';
                            else if (pType === 'lainnya') autoKib = 'KIB E';
                            this.reklasTujuanKib = autoKib;
                        } else if (isNonExtracom) {
                            this.reklasJenis = 'pindah_kib';
                            this.reklasTujuanKib = cat === 'KIB A' ? 'KIB C' : 'KIB B';
                        } else {
                            // Normal KIB B / KIB E -> opsi ke Ekstrakomptabel
                            this.reklasJenis = 'extracom';
                            this.reklasTujuanKib = 'EKSTRAKOMPTABEL';
                        }
                    }
                    this.reklasTipeKoreksiNilai = 'kurang';
                    this.reklasNominalKoreksi = 0;
                    this.reklasNilaiRealisasiBaru = parseFloat(item.total_realisasi_num || item.harga_satuan || 0);
                    this.reklasNilaiAnggaran = this.isReklasBelanjaModal() ? parseFloat(item.jumlah_anggaran || 0) : 0;
                    this.reklasNoDokumenKoreksi = '';

                    // Inisialisasi rincian barang untuk Ekstrakomptabel / Intrakomptabel / Koreksi Nilai
                    let spec = item.spesifikasi_json;
                    if (typeof spec === 'string') {
                        try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                    }
                    if (!spec || typeof spec !== 'object') spec = {};

                    // Ekstraksi progres fisik KDP semula untuk indikator komparasi
                    let kdpProgres = 0;
                    if (spec.kdp_progres_persen !== undefined && spec.kdp_progres_persen !== null) {
                        kdpProgres = parseFloat(spec.kdp_progres_persen) || 0;
                    } else if (spec.progres_persen !== undefined && spec.progres_persen !== null) {
                        kdpProgres = parseFloat(spec.progres_persen) || 0;
                    } else if (Array.isArray(spec.kdp_items) && spec.kdp_items.length > 0) {
                        kdpProgres = parseFloat(spec.kdp_items[0].kdp_progres_persen) || 0;
                    }
                    this.reklasKdpProgresAwal = kdpProgres;

                    // Helper untuk menentukan nama barang asli vs nama rekening akun belanja
                    const rekName = (item.nama_barang || '').trim();
                    const isDashOrEmpty = (str) => !str || String(str).trim() === '' || String(str).trim() === '-' || String(str).trim() === '--' || String(str).trim() === '- -';

                    const resolveItemName = (rawName, merk, type, defaultName) => {
                        const cleanRaw = (rawName || '').trim();
                        
                        // Bersihkan merk & type agar tidak pernah mengambil tanda strip '-'
                        const validMerk = (!isDashOrEmpty(merk)) ? String(merk).trim() : '';
                        const validType = (!isDashOrEmpty(type)) ? String(type).trim() : '';
                        const merkType = [validMerk, validType].filter(Boolean).join(' ').trim();

                        const isGenericBelanja = (name) => {
                            if (!name) return true;
                            const n = String(name).trim().toLowerCase();
                            return n.startsWith('sewa ') || n.startsWith('belanja ') || n.startsWith('pengadaan ');
                        };

                        // 1. Jika rawName valid dan bukan strip
                        if (!isDashOrEmpty(cleanRaw)) {
                            // Jika rawName adalah nama spesifik barang (bukan akun belanja generic), langsung gunakan
                            if (!isGenericBelanja(cleanRaw)) {
                                return cleanRaw;
                            }
                            // Jika rawName generic belanja tapi ada merk/type spesifik, gunakan merk/type
                            if (merkType && !isDashOrEmpty(merkType)) {
                                return merkType;
                            }
                            return cleanRaw;
                        }

                        // 2. Jika rawName kosong/strip, coba gunakan merkType jika valid
                        if (merkType && !isDashOrEmpty(merkType)) {
                            return merkType;
                        }

                        // 3. Gunakan nama barang dari master aset induk jika bukan strip
                        if (!isDashOrEmpty(rekName) && !isGenericBelanja(rekName)) {
                            return rekName;
                        }

                        // 4. Default fallback jika semua kosong
                        return defaultName;
                    };

                    if (Array.isArray(spec.mesin_items) && spec.mesin_items.length > 0) {
                        this.reklasExtracomItems = spec.mesin_items.map((m, idx) => {
                            const displayName = resolveItemName(m.mesin_nama_barang, m.mesin_merk, m.mesin_type, 'Barang #' + (idx + 1));
                            return {
                                nama_barang: displayName,
                                raw_nama: m.mesin_nama_barang || '',
                                rekening_label: (m.mesin_nama_barang && m.mesin_nama_barang !== displayName) ? m.mesin_nama_barang : (rekName !== displayName ? rekName : ''),
                                merk: m.mesin_merk || '',
                                type: m.mesin_type || '',
                                no_pabrik: m.mesin_no_pabrik || m.mesin_nomor_pabrik || '',
                                jumlah_volume: parseInt(m.mesin_jumlah_barang) || 1,
                                satuan: m.mesin_satuan || item.satuan || 'Unit',
                                harga_satuan: parseFloat(m.mesin_nilai_satuan || m.mesin_harga_satuan || item.harga_satuan || 0),
                                kode_barang: m.mesin_kode_barang || item.kode_barang || '',
                            };
                        });
                    } else if (Array.isArray(spec.lainnya_items) && spec.lainnya_items.length > 0) {
                        this.reklasExtracomItems = spec.lainnya_items.map((m, idx) => {
                            const itemTitle = m.lainnya_buku_judul || m.lainnya_kesenian_judul || m.lainnya_hewan_judul || m.lainnya_hewan_jenis || m.lainnya_judul || m.lainnya_nama_barang;
                            const itemAuthor = m.lainnya_buku_pencipta || m.lainnya_kesenian_pencipta || m.lainnya_pencipta || m.lainnya_buku_spesifikasi || m.lainnya_spesifikasi;
                            const displayName = resolveItemName(itemTitle, itemAuthor, '', 'Barang #' + (idx + 1));
                            return {
                                nama_barang: displayName,
                                raw_nama: itemTitle || m.lainnya_nama_barang || '',
                                rekening_label: (rekName !== displayName) ? rekName : '',
                                jumlah_volume: parseInt(m.lainnya_jumlah_barang) || 1,
                                satuan: m.lainnya_satuan || item.satuan || 'Unit',
                                harga_satuan: parseFloat(m.lainnya_nilai_satuan || m.lainnya_harga_satuan || item.harga_satuan || 0),
                                kode_barang: m.lainnya_kode_barang || item.kode_barang || '',
                            };
                        });
                    } else if (Array.isArray(spec.gedung_items) && spec.gedung_items.length > 0) {
                        this.reklasExtracomItems = spec.gedung_items.map((m, idx) => {
                            const displayName = resolveItemName(m.gedung_nama_bangunan || m.gedung_nama, '', '', 'Bangunan #' + (idx + 1));
                            return {
                                nama_barang: displayName,
                                raw_nama: m.gedung_nama_bangunan || m.gedung_nama || '',
                                rekening_label: (rekName !== displayName) ? rekName : '',
                                jumlah_volume: parseInt(m.gedung_jumlah_bangunan) || 1,
                                satuan: m.gedung_satuan || item.satuan || 'Unit',
                                harga_satuan: parseFloat(m.gedung_nilai_fisik || m.gedung_harga_satuan || item.harga_satuan || 0),
                                kode_barang: m.gedung_kode_barang || item.kode_barang || '',
                            };
                        });
                    } else if (Array.isArray(spec.jaringan_items) && spec.jaringan_items.length > 0) {
                        this.reklasExtracomItems = spec.jaringan_items.map((m, idx) => {
                            const displayName = resolveItemName(m.jaringan_nama_barang || m.jaringan_nama, '', '', 'Jaringan #' + (idx + 1));
                            return {
                                nama_barang: displayName,
                                raw_nama: m.jaringan_nama_barang || m.jaringan_nama || '',
                                rekening_label: (rekName !== displayName) ? rekName : '',
                                jumlah_volume: parseInt(m.jaringan_jumlah_barang) || 1,
                                satuan: m.jaringan_satuan || item.satuan || 'Unit',
                                harga_satuan: parseFloat(m.jaringan_nilai_fisik || m.jaringan_harga_satuan || item.harga_satuan || 0),
                                kode_barang: m.jaringan_kode_barang || item.kode_barang || '',
                            };
                        });
                    } else if (Array.isArray(spec.kdp_items) && spec.kdp_items.length > 0) {
                        this.reklasExtracomItems = spec.kdp_items.map((m, idx) => {
                            const displayName = resolveItemName(m.kdp_nama_barang, '', '', 'KDP #' + (idx + 1));
                            return {
                                nama_barang: displayName,
                                raw_nama: m.kdp_nama_barang || '',
                                rekening_label: (rekName !== displayName) ? rekName : '',
                                jumlah_volume: parseInt(m.kdp_jumlah_barang) || 1,
                                satuan: m.kdp_satuan || item.satuan || 'Unit',
                                harga_satuan: parseFloat(m.kdp_nilai_fisik || m.kdp_harga_satuan || item.harga_satuan || 0),
                                kode_barang: m.kdp_kode_barang || item.kode_barang || '',
                            };
                        });
                    } else if (Array.isArray(spec.tanah_items) && spec.tanah_items.length > 0) {
                        this.reklasExtracomItems = spec.tanah_items.map((m, idx) => {
                            const displayName = resolveItemName(m.tanah_nama_barang, '', '', 'Bidang Tanah #' + (idx + 1));
                            return {
                                nama_barang: displayName,
                                raw_nama: m.tanah_nama_barang || '',
                                rekening_label: (rekName !== displayName) ? rekName : '',
                                jumlah_volume: parseInt(m.tanah_jumlah_bidang || m.tanah_jumlah_barang) || 1,
                                satuan: m.tanah_satuan || item.satuan || 'Bidang',
                                harga_satuan: parseFloat(m.tanah_nilai_fisik || m.tanah_harga_satuan || item.harga_satuan || 0),
                                kode_barang: m.tanah_kode_barang || item.kode_barang || '',
                            };
                        });
                    } else if (Array.isArray(spec.atb_items) && spec.atb_items.length > 0) {
                        this.reklasExtracomItems = spec.atb_items.map((m, idx) => {
                            const displayName = resolveItemName(m.atb_judul_nama || m.atb_nama_software || m.atb_nama_barang, '', '', 'Software #' + (idx + 1));
                            return {
                                nama_barang: displayName,
                                raw_nama: m.atb_judul_nama || m.atb_nama_software || m.atb_nama_barang || '',
                                rekening_label: (rekName !== displayName) ? rekName : '',
                                jumlah_volume: parseInt(m.atb_jumlah_barang || m.atb_jumlah) || 1,
                                satuan: m.atb_satuan || item.satuan || 'Unit',
                                harga_satuan: parseFloat(m.atb_nilai_satuan || m.atb_harga_satuan || item.harga_satuan || 0),
                                kode_barang: m.atb_kode_barang || item.kode_barang || '',
                            };
                        });
                    } else {
                        const fallbackVol = parseInt(item.jumlah_volume) || 1;
                        const fallbackHarga = parseFloat(item.harga_satuan) || (fallbackVol > 0 && item.total_realisasi_num ? (parseFloat(item.total_realisasi_num) / fallbackVol) : 0);
                        const displayName = resolveItemName(item.nama_barang, item.merk, item.type, 'Barang Aset');
                        this.reklasExtracomItems = [{
                            nama_barang: displayName,
                            raw_nama: item.nama_barang || '',
                            rekening_label: '',
                            jumlah_volume: fallbackVol,
                            satuan: item.satuan || 'Unit',
                            harga_satuan: fallbackHarga,
                            kode_barang: item.kode_barang || '',
                        }];
                    }

                    // Rekonsiliasi & validasi konsistensi rincian barang terhadap total_realisasi buku aset riil:
                    // Jika total rincian kartu berbeda dari total_realisasi riil (misal aset hasil split/pemecahan atau spesifikasi usang),
                    // lakukan rekonsiliasi agar nilai kartu dan ringkasan buku aset 100% klop dan sinkron.
                    const actualTotalRealisasi = parseFloat(item.total_realisasi_num || item.harga_satuan || 0);
                    const actualVolume = parseInt(item.jumlah_volume) || 1;
                    const currentExtracomSum = this.reklasExtracomItems.reduce((acc, itm) => acc + ((parseInt(itm.jumlah_volume) || 1) * (parseFloat(itm.harga_satuan) || 0)), 0);
                    const diffSum = Math.abs(currentExtracomSum - actualTotalRealisasi);

                    if (diffSum > 0.01) {
                        if (this.reklasExtracomItems.length === 1) {
                            // Untuk aset tunggal (1 rincian item), sinkronkan langsung ke nilai buku riil
                            this.reklasExtracomItems[0].jumlah_volume = actualVolume;
                            this.reklasExtracomItems[0].satuan = item.satuan || this.reklasExtracomItems[0].satuan || 'Unit';
                            this.reklasExtracomItems[0].harga_satuan = actualVolume > 0 ? (actualTotalRealisasi / actualVolume) : actualTotalRealisasi;
                        } else if (currentExtracomSum === 0 && actualTotalRealisasi > 0) {
                            // Jika semua item bernilai 0, bagi rata
                            const perItem = actualTotalRealisasi / this.reklasExtracomItems.length;
                            this.reklasExtracomItems.forEach(itm => {
                                itm.harga_satuan = perItem / (parseInt(itm.jumlah_volume) || 1);
                            });
                        }
                    }

                    // Sinkronisasi nilai awal realisasi baru dari rincian barang jika koreksi nilai
                    if (this.reklasJenis === 'koreksi_nilai') {
                        this.onReklasItemPriceChanged();
                    }

                    const isValidDoc = (val) => val && typeof val === 'string' && val.trim() !== '' && val.trim() !== '-' && val.trim().toLowerCase() !== 'null';
                    let docs = [];
                    if (isValidDoc(item.bast_dokumen_nomor)) docs.push('BAST: ' + item.bast_dokumen_nomor.trim());
                    if (isValidDoc(item.spk_nomor)) docs.push('SPK: ' + item.spk_nomor.trim());
                    if (docs.length === 0) {
                        if (isValidDoc(item.surat_pesanan_nomor)) docs.push('SP: ' + item.surat_pesanan_nomor.trim());
                        else if (isValidDoc(item.faktur_nomor)) docs.push('Faktur: ' + item.faktur_nomor.trim());
                        else if (isValidDoc(item.kwitansi_nomor)) docs.push('Kwitansi: ' + item.kwitansi_nomor.trim());
                        else if (isValidDoc(item.sp2d_nomor)) docs.push('SP2D: ' + item.sp2d_nomor.trim());
                    }
                    this.reklasNomorBa = docs.length > 0 ? docs.join(' | ') : '';
                    if (this.isKemitraanAktif()) {
                        this.reklasJenis = 'pindah_kib';
                        this.reklasTujuanKib = 'KEMITRAAN';
                        this.reklasKemitraanTipeFisik = this.detectKemitraanPhysicalType(item);
                    } else if (this.reklasJenis === 'pindah_kib') {
                        if (isKemitraanOrSewa) {
                            this.reklasTujuanKib = 'KEMITRAAN';
                            this.reklasKemitraanTipeFisik = this.detectKemitraanPhysicalType(item);
                        } else {
                            this.reklasTujuanKib = (cat && cat !== 'EXTRACOM') ? cat : 'KIB B';
                        }
                    } else if (this.reklasJenis === 'intracom') {
                        this.reklasTujuanKib = (kode.startsWith('1.3.5') || cat === 'KIB E') ? 'KIB E' : 'KIB B';
                    } else if (this.reklasJenis === 'kdp') {
                        this.reklasTujuanKib = 'KIB C';
                    } else {
                        this.reklasTujuanKib = (cat && cat !== 'EXTRACOM') ? cat : '';
                    }
                    this.reklasTujuanKode = '';
                    this.reklasTujuanNama = '';
                    this.reklasSubRincianKode = '';
                    this.reklasSubRincianNama = '';
                    this.reklasSubSubRincianKode = '';
                    this.reklasSubSubRincianNama = '';
                    this.searchReklasSubRincian = '';
                    this.isReklasSubRincianOpen = false;
                    this.searchReklasSubSubRincian = '';
                    this.isReklasSubSubRincianOpen = false;
                    this.reklasTanggal = new Date().toLocaleDateString('en-CA');
                    this.reklasAlasan = this.isKemitraanAktif()
                        ? 'Penyesuaian / koreksi sub-rincian rekening 108 pemanfaatan kemitraan (Akun 1.5.2)'
                        : '';
                    this.reklasSubKoreksi = 'biasa';
                    this.reklasNoDokumenKoreksi = '';
                    this.reklasDokumenTglKoreksi = new Date().toLocaleDateString('en-CA');
                    this.reklasTipeHibah = 'keluar';
                    this.reklasNomorBastHibah = '';
                    this.reklasTanggalBastHibah = new Date().toLocaleDateString('en-CA');
                    this.reklasPihakHibah = '';
                    this.reklasPenerimaNama = '';
                    this.reklasPenerimaJabatan = '';
                    this.reklasPenerimaAlamat = '';
                    this.reklasPenerimaNip = '';
                    this.reklasNomorBastMutasi = '';
                    this.reklasTanggalBastMutasi = new Date().toLocaleDateString('en-CA');
                    this.reklasSkpdTujuan = '';
                    this.reklasPejabatOpdTujuan = '';
                    this.reklasNipPejabatOpdTujuan = '';
                    this.reklasJabatanOpdTujuan = 'Pengurus Barang / Pengelola Aset OPD';
                    this.reklasPjAsalNama = 'BUDI HARTONO, S.Sos';
                    this.reklasPjAsalNip = '19760229 200801 1 010';
                    this.reklasPjAsalJabatan = 'Pengurus Barang Pengguna';
                    this.reklasAlamatInstansi = '';
                    this.reklasNomorSkDasar = '';
                    this.reklasRegisterKondisiMap = {};
                    if (item.registers && Array.isArray(item.registers)) {
                        item.registers.forEach(r => {
                            this.reklasRegisterKondisiMap[r.id] = r.kondisi || 'Baik';
                        });
                    }
                    this.clearDokumenFile();
                    this.initReklasSpekBaru();
                    this.showReklasModal = true;
                },

                onReklasJenisChange() {
                    const it = this.selectedAstapReklas;
                    if (!it) return;
                    if (this.isKemitraanAktif()) {
                        this.reklasJenis = 'pindah_kib';
                        this.reklasTujuanKib = 'KEMITRAAN';
                        this.reklasKemitraanTipeFisik = this.detectKemitraanPhysicalType(it);
                        this.showToast('Status kemitraan masih aktif: reklasifikasi hanya diperbolehkan Pindah Sub-Rekening Kemitraan (1.5.2).', 'warning');
                        this.initReklasSpekBaru();
                        return;
                    }
                    const cat = (typeof this.getEffectiveKibCategory === 'function')
                        ? this.getEffectiveKibCategory(it)
                        : (typeof resolveItemCategory === 'function' ? resolveItemCategory(it) : (it.category || 'KIB B'));
                    const kode = it.kode_barang || it.jenis_aset_kode || '';
                    const namaBarang = (it.nama_barang || '').toLowerCase();
                    const isKemitraanOrSewa = (cat === 'KEMITRAAN' || kode.startsWith('1.5.2') || kode.startsWith('1.4') || namaBarang.includes('kemitraan') || namaBarang.startsWith('sewa '));

                    if (this.reklasJenis === 'pindah_kib') {
                        if (isKemitraanOrSewa) {
                            this.reklasTujuanKib = 'KEMITRAAN';
                            this.reklasKemitraanTipeFisik = this.detectKemitraanPhysicalType(it);
                        } else if (this.isCurrentAstapKdp()) {
                            this.reklasTujuanKib = 'ASET LAIN';
                            this.initReklasSpekBaru();
                            let kdpStopItem = {
                                kode: '1.5.4.01.01.03.022',
                                nama: 'KDP Dihentikan'
                            };
                            if (window.dbMasterJenisAstap108) {
                                for (const j of window.dbMasterJenisAstap108) {
                                    for (const sr of (j.subRincian || [])) {
                                        const found = (sr.subSubRincian || []).find(ss => ss.kode === '1.5.4.01.01.03.022');
                                        if (found) { kdpStopItem = found; break; }
                                    }
                                }
                            }
                            this.selectReklasSubSubRincian(kdpStopItem);
                            if (this.reklasSpekBaru) {
                                this.reklasSpekBaru.aset_lain_kondisi = 'KDP Dihentikan (Tidak Dilanjutkan)';
                            }
                            return;
                        } else if (this.isCurrentAstapExtracom()) {
                            if (!this.isExtracomAllowedTujuanKib(this.reklasTujuanKib)) {
                                this.reklasTujuanKib = (kode.startsWith('1.3.5') || cat === 'KIB E') ? 'KIB E' : 'KIB B';
                                this.clearReklasSubRincian();
                                this.clearReklasSubSubRincian();
                            }
                        } else if (!this.reklasTujuanKib || this.reklasTujuanKib === 'EKSTRAKOMPTABEL') {
                            this.reklasTujuanKib = (cat && cat !== 'EXTRACOM') ? cat : 'KIB B';
                        }
                    } else if (this.reklasJenis === 'intracom') {
                        this.reklasTujuanKib = (kode.startsWith('1.3.5') || cat === 'KIB E') ? 'KIB E' : 'KIB B';
                    } else if (this.reklasJenis === 'kdp') {
                        this.reklasTujuanKib = 'KIB C';
                    } else if (this.reklasJenis === 'extracom') {
                        this.reklasTujuanKib = 'EKSTRAKOMPTABEL';
                    } else if (this.reklasJenis === 'hibah') {
                        this.reklasTujuanKib = 'HIBAH';
                        if (!this.reklasSelectedNibarIds || this.reklasSelectedNibarIds.length === 0) {
                            const regs = this.getReklasAvailableRegisters();
                            this.reklasSelectedNibarIds = regs
                                .filter(r => r.status !== 'Mutasi Keluar OPD' && r.status !== 'Dihibahkan')
                                .map(r => r.id);
                        }
                    } else if (this.reklasJenis === 'mutasi_eksternal') {
                        this.reklasTujuanKib = 'MUTASI_OPD';
                        if (!this.reklasSelectedNibarIds || this.reklasSelectedNibarIds.length === 0) {
                            const regs = this.getReklasAvailableRegisters();
                            this.reklasSelectedNibarIds = regs
                                .filter(r => r.status !== 'Mutasi Keluar OPD' && r.status !== 'Dihibahkan')
                                .map(r => r.id);
                        }
                    } else if (this.reklasJenis === 'koreksi_nilai') {
                        this.reklasTujuanKib = (cat && cat !== 'EXTRACOM') ? cat : 'KIB B';
                        this.onReklasItemPriceChanged();
                    }
                    this.initReklasSpekBaru();
                },

                getReklasNoBuktiDisplay() {
                    if (!this.selectedAstapReklas) return '-';
                    const it = this.selectedAstapReklas;
                    const isValidDoc = (val) => val && typeof val === 'string' && val.trim() !== '' && val.trim() !== '-' && val.trim().toLowerCase() !== 'null';
                    
                    const docs = [];
                    if (isValidDoc(it.bast_dokumen_nomor)) docs.push(`BAST: ${it.bast_dokumen_nomor.trim()}`);
                    if (isValidDoc(it.spk_nomor)) docs.push(`SPK: ${it.spk_nomor.trim()}`);
                    
                    if (docs.length === 0) {
                        if (isValidDoc(it.surat_pesanan_nomor)) docs.push(`SP: ${it.surat_pesanan_nomor.trim()}`);
                        else if (isValidDoc(it.faktur_nomor)) docs.push(`Faktur: ${it.faktur_nomor.trim()}`);
                        else if (isValidDoc(it.kwitansi_nomor)) docs.push(`Kwitansi: ${it.kwitansi_nomor.trim()}`);
                        else if (isValidDoc(it.sp2d_nomor)) docs.push(`SP2D: ${it.sp2d_nomor.trim()}`);
                    }

                    if (docs.length > 0) return docs.join(' | ');
                    if (isValidDoc(this.reklasNomorBa)) return this.reklasNomorBa.trim();
                    return 'Bukti Transaksi Belanja';
                },

                // Getters & Methods Filter Bertingkat 108 untuk Reklas Pindah KIB / Rekening
                get reklasTargetJenisKode() {
                    const kibMap = {
                        'KIB A': '1.3.1',
                        'KIB B': '1.3.2',
                        'KIB C': '1.3.3',
                        'KIB D': '1.3.4',
                        'KIB E': '1.3.5',
                        'KIB F': '1.3.6',
                        'ATB': '1.5.3',
                        'ASET LAIN': '1.5.4',
                        'ASET LAIN-LAIN': '1.5.4',
                        'KEMITRAAN': '1.5.2',
                    };
                    return kibMap[this.reklasTujuanKib] || '';
                },

                get reklasTargetJenisAstap() {
                    if (!window.dbMasterJenisAstap108 || !this.reklasTujuanKib) return null;
                    const prefix = this.reklasTargetJenisKode;
                    if (!prefix) return null;
                    return window.dbMasterJenisAstap108.find(j => j.kode === prefix || j.kode.startsWith(prefix)) || null;
                },

                get availableReklasSubRincian108() {
                    if (this.reklasTargetJenisAstap && this.reklasTargetJenisAstap.subRincian) {
                        return this.reklasTargetJenisAstap.subRincian;
                    }
                    let all = [];
                    (window.dbMasterJenisAstap108 || []).forEach(j => {
                        if (j.subRincian) all = all.concat(j.subRincian);
                    });
                    if (this.isCurrentAstapExtracom() && this.reklasJenis === 'pindah_kib') {
                        const allowedPrefixes = ['1.3.2', '1.3.5', '1.5.2', '1.5.4'];
                        return all.filter(s => s.kode && allowedPrefixes.some(p => String(s.kode).startsWith(p)));
                    }
                    return all;
                },

                get filteredReklasSubRincian108() {
                    const list = this.availableReklasSubRincian108 || [];
                    const q = (this.searchReklasSubRincian || '').toLowerCase().trim();
                    if (!q) return list.slice(0, 30);
                    return list.filter(s => 
                        (s.nama && s.nama.toLowerCase().includes(q)) || 
                        (s.kode && s.kode.toLowerCase().includes(q))
                    ).slice(0, 30);
                },

                detectKemitraanSkema(kode, nama) {
                    const k = (kode || '').trim();
                    const n = (nama || '').toLowerCase();
                    if (k.includes('.01.01.02') || k.endsWith('.01.02') || k === '1.5.2.01.01.02' || n.includes('kerjasama pemanfaatan') || n.includes('kerja sama pemanfaatan') || n.includes('pemanfaatan') || n.includes('kp')) {
                        return 'Kerjasama Pemanfaatan (KP)';
                    }
                    if (k.includes('.01.01.03') || k.endsWith('.01.03') || k === '1.5.2.01.01.03' || n.includes('bangun guna') || n.includes('bangun serah') || n.includes('bgs') || n.includes('bsg')) {
                        return 'BGS/BSG';
                    }
                    if (k.includes('.01.01.04') || k.endsWith('.01.04') || k === '1.5.2.01.01.04' || n.includes('infrastruktur') || n.includes('kspi')) {
                        return 'KSPI';
                    }
                    if (k.includes('.01.01.01') || k.endsWith('.01.01') || k === '1.5.2.01.01.01' || n.includes('sewa')) {
                        return 'Sewa';
                    }
                    if (k.endsWith('.02')) return 'Kerjasama Pemanfaatan (KP)';
                    if (k.endsWith('.03')) return 'BGS/BSG';
                    if (k.endsWith('.04')) return 'KSPI';
                    if (k.endsWith('.01')) return 'Sewa';
                    return 'Sewa';
                },

                syncKemitraanSkema(kode, nama) {
                    const targetKode = kode || this.reklasSubRincianKode || this.reklasSubSubRincianKode || this.reklasTujuanKode || '';
                    const targetNama = nama || this.reklasSubRincianNama || this.reklasSubSubRincianNama || this.reklasTujuanNama || '';
                    const detected = this.detectKemitraanSkema(targetKode, targetNama);
                    if (this.reklasSpekBaru) {
                        this.reklasSpekBaru.kemitraan_skema = detected;
                    }
                    if (Array.isArray(this.reklasSpekBaruItems)) {
                        this.reklasSpekBaruItems.forEach(item => {
                            if (item) item.kemitraan_skema = detected;
                        });
                    }
                    return detected;
                },

                selectReklasSubRincian(s) {
                    this.reklasSubRincianKode = s.kode;
                    this.reklasSubRincianNama = s.nama;
                    this.searchReklasSubRincian = '';
                    this.isReklasSubRincianOpen = false;

                    // Reset Sub-Sub Rincian agar pengguna dapat memilih sendiri secara manual
                    this.reklasSubSubRincianKode = '';
                    this.reklasSubSubRincianNama = '';
                    this.searchReklasSubSubRincian = '';
                    this.isReklasSubSubRincianOpen = false;

                    this.reklasTujuanKode = s.kode;
                    this.reklasTujuanNama = s.nama;
                    if (this.reklasTujuanKib === 'KEMITRAAN') {
                        this.reklasKemitraanTipeFisik = this.detectKemitraanPhysicalType();
                        this.syncKemitraanSkema(s.kode, s.nama);
                    }
                    if (this.reklasTujuanKib === 'ASET LAIN' || this.reklasTujuanKib === 'ASET LAIN-LAIN' || s.kode.startsWith('1.5.4')) {
                        this.syncAsetLainConditionFromAccount(s.kode, s.nama);
                    }
                },

                clearReklasSubRincian() {
                    this.reklasSubRincianKode = '';
                    this.reklasSubRincianNama = '';
                    this.searchReklasSubRincian = '';
                    this.isReklasSubRincianOpen = false;
                    this.reklasSubSubRincianKode = '';
                    this.reklasSubSubRincianNama = '';
                    this.searchReklasSubSubRincian = '';
                    this.isReklasSubSubRincianOpen = false;
                    this.reklasTujuanKode = '';
                    this.reklasTujuanNama = '';
                    if (this.reklasTujuanKib === 'KEMITRAAN') {
                        this.reklasKemitraanTipeFisik = this.detectKemitraanPhysicalType();
                        this.syncKemitraanSkema();
                    }
                },

                get currentReklasSubRincianObj() {
                    if (!this.reklasSubRincianKode) return null;
                    return (this.availableReklasSubRincian108 || []).find(s => s.kode === this.reklasSubRincianKode) || null;
                },

                get availableReklasSubSubRincian108() {
                    // 1. Jika sudah memilih sub-rincian spesifik
                    if (this.currentReklasSubRincianObj && this.currentReklasSubRincianObj.subSubRincian) {
                        return this.currentReklasSubRincianObj.subSubRincian;
                    }

                    // 2. Jika belum, ambil dari KIB tujuan
                    if (this.reklasTargetJenisAstap) {
                        if (!this.reklasTargetJenisAstap._flatSubSub) {
                            const flat = [];
                            (this.reklasTargetJenisAstap.subRincian || []).forEach(sr => {
                                if (sr.subSubRincian) {
                                    sr.subSubRincian.forEach(ssr => flat.push(ssr));
                                }
                            });
                            this.reklasTargetJenisAstap._flatSubSub = flat;
                        }
                        return this.reklasTargetJenisAstap._flatSubSub;
                    }

                    // 3. Fallback jika belum memilih KIB tujuan: ambil semua
                    let all = [];
                    (window.dbMasterJenisAstap108 || []).forEach(j => {
                        (j.subRincian || []).forEach(sr => {
                            if (sr.subSubRincian) {
                                sr.subSubRincian.forEach(ssr => all.push(ssr));
                            }
                        });
                    });
                    return all;
                },

                getReklas108ItemMeta(item) {
                    if (!item) return { kibTag: '', badgeClass: '', isOriginMatch: false };
                    const cd = (item.kode || '').trim();
                    const nm = (item.nama || '').toLowerCase().trim();
                    const originCat = (this.selectedAstapReklas?.category || '').toUpperCase().trim();

                    let kibTag = '';
                    let badgeClass = 'bg-slate-800 text-slate-300 border-slate-700';
                    let targetKib = '';

                    // 1. Akun 1.5.4.01.01.02 (Tidak Digunakan dalam Operasional)
                    if (cd.startsWith('1.5.4.01.01.02') || (cd.startsWith('1.5.4') && nm.includes('tidak digunakan'))) {
                        if (cd.endsWith('.001') || nm.includes('tanah')) {
                            kibTag = 'EKS KIB A • TANAH';
                            badgeClass = 'bg-rose-500/20 text-rose-300 border-rose-500/40';
                            targetKib = 'KIB A';
                        } else if (cd.endsWith('.002') || nm.includes('mesin') || nm.includes('peralatan')) {
                            kibTag = 'EKS KIB B • PERALATAN & MESIN';
                            badgeClass = 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40';
                            targetKib = 'KIB B';
                        } else if (cd.endsWith('.003') || nm.includes('gedung') || nm.includes('bangunan')) {
                            kibTag = 'EKS KIB C • GEDUNG & BANGUNAN';
                            badgeClass = 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40';
                            targetKib = 'KIB C';
                        } else if (cd.endsWith('.004') || nm.includes('jalan') || nm.includes('irigasi') || nm.includes('jaringan')) {
                            kibTag = 'EKS KIB D • JALAN & JARINGAN';
                            badgeClass = 'bg-blue-500/20 text-blue-300 border-blue-500/40';
                            targetKib = 'KIB D';
                        } else if (cd.endsWith('.005') || nm.includes('lainnya')) {
                            kibTag = 'EKS KIB E • ASET TETAP LAINNYA';
                            badgeClass = 'bg-violet-500/20 text-violet-300 border-violet-500/40';
                            targetKib = 'KIB E';
                        } else if (cd.endsWith('.006') || nm.includes('konstruksi') || nm.includes('pengerjaan') || nm.includes('kdp')) {
                            kibTag = 'EKS KIB F • KONSTRUKSI (KDP)';
                            badgeClass = 'bg-amber-500/20 text-amber-300 border-amber-500/40';
                            targetKib = 'KIB F';
                        } else {
                            kibTag = 'ASET NON-OPERASIONAL';
                            badgeClass = 'bg-amber-500/20 text-amber-300 border-amber-500/40';
                        }
                    } 
                    // 2. Akun 1.5.4.01.01.01 (Rusak Berat / Usang)
                    else if (cd.startsWith('1.5.4.01.01.01') || (cd.startsWith('1.5.4') && (nm.includes('rusak berat') || nm.includes('usang')))) {
                        if (cd.endsWith('.001') || nm.includes('tanah')) {
                            kibTag = 'KIB A • TANAH (RUSAK)';
                            badgeClass = 'bg-rose-500/20 text-rose-300 border-rose-500/40';
                            targetKib = 'KIB A';
                        } else if (cd.endsWith('.002') || nm.includes('mesin') || nm.includes('peralatan')) {
                            kibTag = 'KIB B • MESIN (RUSAK)';
                            badgeClass = 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40';
                            targetKib = 'KIB B';
                        } else if (cd.endsWith('.003') || nm.includes('gedung') || nm.includes('bangunan')) {
                            kibTag = 'KIB C • GEDUNG (RUSAK)';
                            badgeClass = 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40';
                            targetKib = 'KIB C';
                        } else if (cd.endsWith('.004') || nm.includes('jalan') || nm.includes('jaringan')) {
                            kibTag = 'KIB D • JARINGAN (RUSAK)';
                            badgeClass = 'bg-blue-500/20 text-blue-300 border-blue-500/40';
                            targetKib = 'KIB D';
                        } else if (cd.endsWith('.005') || nm.includes('lainnya')) {
                            kibTag = 'KIB E • LAINNYA (RUSAK)';
                            badgeClass = 'bg-violet-500/20 text-violet-300 border-violet-500/40';
                            targetKib = 'KIB E';
                        } else if (cd.endsWith('.006') || nm.includes('konstruksi') || nm.includes('kdp')) {
                            kibTag = 'KIB F • KDP (RUSAK)';
                            badgeClass = 'bg-amber-500/20 text-amber-300 border-amber-500/40';
                            targetKib = 'KIB F';
                        } else {
                            kibTag = 'RUSAK BERAT / USANG';
                            badgeClass = 'bg-red-500/20 text-red-300 border-red-500/40';
                        }
                    }
                    // 3. Akun 1.5.4 Lainnya (Sewa Dimuka, Pinjam Pakai, Hilang, dll)
                    else if (cd.startsWith('1.5.4')) {
                        if (cd.includes('.03.019') || nm.includes('sewa dibayar dimuka')) {
                            kibTag = 'HAK SEWA • DIBAYAR DIMUKA';
                            badgeClass = 'bg-teal-500/20 text-teal-300 border-teal-500/40';
                        } else if (cd.includes('.03.003') || nm.includes('hilang')) {
                            kibTag = 'TGR • HILANG / TIDAK DITEMUKAN';
                            badgeClass = 'bg-rose-500/20 text-rose-300 border-rose-500/40';
                        } else if (nm.includes('pinjam pakai')) {
                            kibTag = 'PINJAM PAKAI';
                            badgeClass = 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40';
                        } else {
                            kibTag = 'ASET LAIN-LAIN';
                            badgeClass = 'bg-violet-500/20 text-violet-300 border-violet-500/40';
                        }
                    }
                    // 4. Kemitraan (1.5.2)
                    else if (cd.startsWith('1.5.2')) {
                        kibTag = 'KEMITRAAN DENGAN PIHAK KETIGA';
                        badgeClass = 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40';
                        targetKib = 'KEMITRAAN';
                    }
                    // 5. ATB (1.5.3)
                    else if (cd.startsWith('1.5.3')) {
                        kibTag = 'ATB • ASET TAK BERWUJUD';
                        badgeClass = 'bg-fuchsia-500/20 text-fuchsia-300 border-fuchsia-500/40';
                        targetKib = 'ATB';
                    }
                    // 6. KIB Operasional Standard (1.3.x)
                    else if (cd.startsWith('1.3.1')) {
                        kibTag = 'KIB A • TANAH';
                        badgeClass = 'bg-rose-500/20 text-rose-300 border-rose-500/40';
                        targetKib = 'KIB A';
                    } else if (cd.startsWith('1.3.2')) {
                        kibTag = 'KIB B • PERALATAN & MESIN';
                        badgeClass = 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40';
                        targetKib = 'KIB B';
                    } else if (cd.startsWith('1.3.3')) {
                        kibTag = 'KIB C • GEDUNG & BANGUNAN';
                        badgeClass = 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40';
                        targetKib = 'KIB C';
                    } else if (cd.startsWith('1.3.4')) {
                        kibTag = 'KIB D • JALAN, IRIGASI & JARINGAN';
                        badgeClass = 'bg-blue-500/20 text-blue-300 border-blue-500/40';
                        targetKib = 'KIB D';
                    } else if (cd.startsWith('1.3.5')) {
                        kibTag = 'KIB E • ASET TETAP LAINNYA';
                        badgeClass = 'bg-violet-500/20 text-violet-300 border-violet-500/40';
                        targetKib = 'KIB E';
                    } else if (cd.startsWith('1.3.6')) {
                        kibTag = 'KIB F • KONSTRUKSI (KDP)';
                        badgeClass = 'bg-amber-500/20 text-amber-300 border-amber-500/40';
                        targetKib = 'KIB F';
                    }

                    const isOriginMatch = !!(targetKib && originCat && (
                        targetKib === originCat ||
                        (originCat === 'EXTRACOM' && (targetKib === 'KIB B' || targetKib === 'KIB E'))
                    ));

                    return { kibTag, badgeClass, isOriginMatch };
                },

                get filteredReklasSubSubRincian108() {
                    const list = this.availableReklasSubSubRincian108 || [];
                    const q = (this.searchReklasSubSubRincian || '').toLowerCase().trim();
                    if (!q) {
                        return [...list].sort((a, b) => {
                            const aMatch = this.getReklas108ItemMeta(a).isOriginMatch ? 1 : 0;
                            const bMatch = this.getReklas108ItemMeta(b).isOriginMatch ? 1 : 0;
                            return bMatch - aMatch;
                        }).slice(0, 30);
                    }
                    return list.filter(item => 
                        (item.nama && item.nama.toLowerCase().includes(q)) || 
                        (item.kode && item.kode.toLowerCase().includes(q))
                    ).slice(0, 30);
                },

                selectReklasSubSubRincian(item) {
                    this.reklasSubSubRincianKode = item.kode;
                    this.reklasSubSubRincianNama = item.nama;
                    this.searchReklasSubSubRincian = '';
                    this.isReklasSubSubRincianOpen = false;

                    // Otomatis isi Sub-Rincian dan KIB Tujuan jika belum dipilih
                    if (window.dbMasterJenisAstap108) {
                        for (const j of window.dbMasterJenisAstap108) {
                            for (const sr of (j.subRincian || [])) {
                                if (item.kode.startsWith(sr.kode)) {
                                    this.reklasSubRincianKode = sr.kode;
                                    this.reklasSubRincianNama = sr.nama;
                                    if (!this.reklasTujuanKib) {
                                        const reverseKibMap = {
                                            '1.3.1': 'KIB A',
                                            '1.3.2': 'KIB B',
                                            '1.3.3': 'KIB C',
                                            '1.3.4': 'KIB D',
                                            '1.3.5': 'KIB E',
                                            '1.3.6': 'KIB F',
                                            '1.3.6.01': 'KIB F',
                                            '1.5.3': 'ATB',
                                            '1.5.4': 'ASET LAIN',
                                            '1.5.2': 'KEMITRAAN',
                                        };
                                        this.reklasTujuanKib = reverseKibMap[j.kode] || '';
                                    }
                                    break;
                                }
                            }
                        }
                    }

                    this.reklasTujuanKode = item.kode;
                    this.reklasTujuanNama = item.nama;
                    if (this.reklasTujuanKib === 'KEMITRAAN') {
                        this.reklasKemitraanTipeFisik = this.detectKemitraanPhysicalType();
                        this.syncKemitraanSkema(item.kode, item.nama);
                    }
                    if (this.reklasTujuanKib === 'ASET LAIN' || this.reklasTujuanKib === 'ASET LAIN-LAIN' || item.kode.startsWith('1.5.4')) {
                        this.syncAsetLainConditionFromAccount(item.kode, item.nama);
                    }
                },

                clearReklasSubSubRincian() {
                    this.reklasSubSubRincianKode = '';
                    this.reklasSubSubRincianNama = '';
                    this.searchReklasSubSubRincian = '';
                    this.isReklasSubSubRincianOpen = false;
                    this.reklasTujuanKode = this.reklasSubRincianKode || '';
                    this.reklasTujuanNama = this.reklasSubRincianNama || '';
                    if (this.reklasTujuanKib === 'KEMITRAAN') {
                        this.reklasKemitraanTipeFisik = this.detectKemitraanPhysicalType();
                        this.syncKemitraanSkema();
                    }
                },

                syncAsetLainConditionFromAccount(kode, nama) {
                    if (!this.reklasSpekBaru) this.reklasSpekBaru = {};
                    const cd = (kode || this.reklasSubSubRincianKode || this.reklasSubRincianKode || this.reklasTujuanKode || '').trim();
                    const nm = (nama || this.reklasSubSubRincianNama || this.reklasSubRincianNama || this.reklasTujuanNama || '').toLowerCase().trim();

                    let targetKondisi = 'Rusak Berat (Menunggu Penghapusan)';
                    let mappedStd = 'Rusak Berat';

                    if (cd.startsWith('1.5.4.01.01.01') || nm.includes('rusak berat') || nm.includes('usang')) {
                        targetKondisi = 'Rusak Berat (Menunggu Penghapusan)';
                        mappedStd = 'Rusak Berat';
                    } else if (cd.startsWith('1.5.4.01.01.03.019') || nm.includes('sewa dibayar dimuka') || nm.includes('pinjam pakai') || nm.includes('akan diserahkan')) {
                        targetKondisi = 'Baik';
                        mappedStd = 'Baik';
                    } else if (cd.startsWith('1.5.4.01.01.03.003') || nm.includes('hilang')) {
                        targetKondisi = 'Hilang / Tidak Ditemukan';
                        mappedStd = 'Rusak Berat';
                    } else if (cd.startsWith('1.5.4.01.01.02') || nm.includes('tidak digunakan')) {
                        const oldK = this.selectedAstapReklas?.kondisi || 'Baik';
                        targetKondisi = (oldK === 'Rusak Berat' || oldK.includes('Rusak')) ? 'Rusak Berat (Menunggu Penghapusan)' : oldK;
                        mappedStd = (oldK === 'Kurang Baik' || oldK === 'Rusak Berat') ? oldK : 'Baik';
                    }

                    this.reklasSpekBaru.aset_lain_kondisi = targetKondisi;
                    this.reklasSpekBaru.kondisi = mappedStd;

                    if (Array.isArray(this.reklasSpekBaruItems)) {
                        this.reklasSpekBaruItems.forEach(item => {
                            if (item.is_selected !== false) {
                                item.aset_lain_kondisi = targetKondisi;
                                item.kondisi = mappedStd;
                            }
                        });
                    }
                },

                onAsetLainKondisiChange() {
                    if (!this.reklasSpekBaru) return;
                    const val = this.reklasSpekBaru.aset_lain_kondisi || 'Rusak Berat (Menunggu Penghapusan)';
                    let mappedStd = 'Rusak Berat';
                    if (val === 'Baik' || val.startsWith('Baik')) mappedStd = 'Baik';
                    else if (val === 'Kurang Baik' || val.startsWith('Kurang Baik')) mappedStd = 'Kurang Baik';

                    this.reklasSpekBaru.kondisi = mappedStd;
                    if (Array.isArray(this.reklasSpekBaruItems) && this.reklasSpekBaruItems[this.activeSpekUnitTab]) {
                        this.reklasSpekBaruItems[this.activeSpekUnitTab].aset_lain_kondisi = val;
                        this.reklasSpekBaruItems[this.activeSpekUnitTab].kondisi = mappedStd;
                    }
                },

                onReklasTujuanKibChange() {
                    if (this.isKemitraanAktif() && this.reklasTujuanKib !== 'KEMITRAAN') {
                        this.reklasTujuanKib = 'KEMITRAAN';
                        this.showToast('Status kemitraan masih aktif: kelompok tujuan terkunci pada Kemitraan Pihak Ketiga (Akun 1.5.2).', 'warning');
                        return;
                    }
                    if (this.reklasJenis === 'pindah_kib' && this.isCurrentAstapExtracom() && this.reklasTujuanKib && !this.isExtracomAllowedTujuanKib(this.reklasTujuanKib)) {
                        this.reklasTujuanKib = '';
                        this.clearReklasSubRincian();
                        this.clearReklasSubSubRincian();
                        this.reklasTujuanKode = '';
                        this.reklasTujuanNama = '';
                        this.showToast('Barang berstatus Ekstrakomptabel hanya dapat dipindah ke KIB B (Mesin), KIB E (Aset Tetap Lainnya), Kemitraan (1.5.2), atau Aset Lain-Lain (1.5.4).', 'warning');
                        return;
                    }
                    const prefix = this.reklasTargetJenisKode;
                    if (prefix) {
                        if (this.reklasSubRincianKode && !this.reklasSubRincianKode.startsWith(prefix)) {
                            this.clearReklasSubRincian();
                            this.clearReklasSubSubRincian();
                        }
                        if (this.reklasSubSubRincianKode && !this.reklasSubSubRincianKode.startsWith(prefix)) {
                            this.clearReklasSubSubRincian();
                        }
                    }
                    this.reklasTujuanKode = this.reklasSubSubRincianKode || this.reklasSubRincianKode || '';
                    this.reklasTujuanNama = this.reklasSubSubRincianNama || this.reklasSubRincianNama || '';
                    if (this.reklasTujuanKib === 'KEMITRAAN') {
                        this.reklasKemitraanTipeFisik = this.detectKemitraanPhysicalType();
                    }
                    if (this.reklasTujuanKib === 'ASET LAIN' || this.reklasTujuanKib === 'ASET LAIN-LAIN') {
                        this.syncAsetLainConditionFromAccount();
                    }
                    this.initReklasSpekBaru();
                },

                initReklasSpekBaru() {
                    const it = this.selectedAstapReklas;
                    if (!it) return;
                    let spec = it.spesifikasi_json;
                    if (typeof spec === 'string') {
                        try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                    }
                    if (!spec || typeof spec !== 'object') spec = {};

                    const target = this.reklasTujuanKib;
                    const defaultAlamat = it.alamat_barang || spec.alamat || 'RSUD Dr. H. Koesnandi';

                    // Sub-item arrays jika ada (dari form pengadaan astap multi-item)
                    const mItemsDetail = (typeof this.getMesinItemsForDetail === 'function') ? this.getMesinItemsForDetail(it) : [];
                    const tItemsDetail = (typeof this.getTanahItemsForDetail === 'function') ? this.getTanahItemsForDetail(it) : [];
                    const gItemsDetail = (typeof this.getGedungItemsForDetail === 'function') ? this.getGedungItemsForDetail(it) : [];
                    const jItemsDetail = (typeof this.getJaringanItemsForDetail === 'function') ? this.getJaringanItemsForDetail(it) : [];
                    const lItemsDetail = (typeof this.getLainnyaItemsForDetail === 'function') ? this.getLainnyaItemsForDetail(it) : [];
                    const aItemsDetail = (typeof this.getAtbItemsForDetail === 'function') ? this.getAtbItemsForDetail(it) : [];

                    const mItems = mItemsDetail.length > 0 ? mItemsDetail : (Array.isArray(spec.mesin_items) ? spec.mesin_items : []);
                    const tItems = tItemsDetail.length > 0 ? tItemsDetail : (Array.isArray(spec.tanah_items) ? spec.tanah_items : []);
                    const gItems = gItemsDetail.length > 0 ? gItemsDetail : (Array.isArray(spec.gedung_items) ? spec.gedung_items : []);
                    const jItems = jItemsDetail.length > 0 ? jItemsDetail : (Array.isArray(spec.jaringan_items) ? spec.jaringan_items : []);
                    const lItems = lItemsDetail.length > 0 ? lItemsDetail : (Array.isArray(spec.lainnya_items) ? spec.lainnya_items : []);
                    const aItems = aItemsDetail.length > 0 ? aItemsDetail : (Array.isArray(spec.atb_items) ? spec.atb_items : []);
                    const kData = it.kemitraan || {};
                    // Dapatkan kategori KIB sumber dari aset yang sedang direklas
                    const sourceKib = (typeof this.getEffectiveKibCategory === 'function')
                        ? this.getEffectiveKibCategory(it)
                        : (typeof resolveItemCategory === 'function' ? resolveItemCategory(it) : (it.category || 'KIB B'));

                    let existingItems = [];
                    const pType = (typeof this.getSourcePhysicalType === 'function')
                        ? this.getSourcePhysicalType(it)
                        : ((typeof this.detectKemitraanPhysicalType === 'function') ? this.detectKemitraanPhysicalType(it) : '');
                    if (pType === 'gedung' && gItems.length > 0) existingItems = gItems;
                    else if (pType === 'mesin' && mItems.length > 0) existingItems = mItems;
                    else if (pType === 'tanah' && tItems.length > 0) existingItems = tItems;
                    else if (pType === 'jaringan' && jItems.length > 0) existingItems = jItems;
                    else if (pType === 'lainnya' && lItems.length > 0) existingItems = lItems;
                    else if (pType === 'atb' && aItems.length > 0) existingItems = aItems;
                    else if (sourceKib === 'KIB A' && tItems.length > 0) existingItems = tItems;
                    else if (sourceKib === 'KIB B' && mItems.length > 0) existingItems = mItems;
                    else if (sourceKib === 'KIB C' && gItems.length > 0) existingItems = gItems;
                    else if (sourceKib === 'KIB D' && jItems.length > 0) existingItems = jItems;
                    else if (sourceKib === 'KIB E' && Array.isArray(spec.lainnya_items) && spec.lainnya_items.length > 0) existingItems = lItems;
                    else if (sourceKib === 'ATB' && Array.isArray(spec.atb_items) && spec.atb_items.length > 0) existingItems = aItems;
                    else if (this.reklasExtracomItems && this.reklasExtracomItems.length > 1) {
                        existingItems = this.reklasExtracomItems;
                    } else {
                        // Cek repeater mana yang memiliki data sesungguhnya di spec
                        if (gItems.length > 0) existingItems = gItems;
                        else if (mItems.length > 0) existingItems = mItems;
                        else if (tItems.length > 0) existingItems = tItems;
                        else if (jItems.length > 0) existingItems = jItems;
                        else if (lItems.length > 0) existingItems = lItems;
                        else if (aItems.length > 0) existingItems = aItems;
                    }

                    const regs = Array.isArray(it.registers) ? it.registers : [];
                    let totalUnits = existingItems.length > 1 ? existingItems.length : (this.reklasExtracomItems && this.reklasExtracomItems.length > 1 ? this.reklasExtracomItems.length : 1);

                    // Buat template spek default dari data KIB target dan sumber asal
                    const createDefaultSpekForUnit = (idx) => {
                        const reg = regs[idx] || null;
                        const currItem = existingItems[idx]
                            || (this.reklasExtracomItems && this.reklasExtracomItems[idx])
                            || existingItems[0]
                            || {};

                        const tItem = tItems[idx] || (sourceKib === 'KIB A' || pType === 'tanah' ? currItem : (tItems[0] || currItem || {}));
                        const mItem = mItems[idx] || (sourceKib === 'KIB B' || pType === 'mesin' ? currItem : (mItems[0] || currItem || {}));
                        const gItem = gItems[idx] || (sourceKib === 'KIB C' || pType === 'gedung' ? currItem : (gItems[0] || currItem || {}));
                        const jItem = jItems[idx] || (sourceKib === 'KIB D' || pType === 'jaringan' ? currItem : (jItems[0] || currItem || {}));
                        const lItem = lItems[idx] || (sourceKib === 'KIB E' || pType === 'lainnya' ? currItem : (lItems[0] || currItem || {}));
                        const aItem = aItems[idx] || (sourceKib === 'ATB' || pType === 'atb' ? currItem : (aItems[0] || currItem || {}));

                        const isDash = (v) => !v || String(v).trim() === '' || String(v).trim() === '-' || String(v).trim() === '--' || String(v).trim() === '- -';
                        const candidateNames = [
                            currItem.mesin_nama_barang,
                            currItem.lainnya_nama_barang,
                            currItem.gedung_nama_bangunan,
                            currItem.jaringan_nama,
                            currItem.tanah_nama_barang,
                            currItem.atb_judul_nama,
                            currItem.atb_nama_software,
                            currItem.nama_barang,
                            (this.reklasExtracomItems && this.reklasExtracomItems[idx] ? this.reklasExtracomItems[idx].nama_barang : null),
                            it.nama_barang
                        ];
                        const itemNama = candidateNames.find(n => !isDash(n)) || `Barang #${idx + 1}`;

                        const itemVol = parseInt(currItem.mesin_jumlah_barang || currItem.lainnya_jumlah || currItem.gedung_jumlah_bangunan || currItem.jaringan_jumlah || currItem.tanah_jumlah_bidang || currItem.atb_jumlah_barang || currItem.jumlah_volume || (this.reklasExtracomItems && this.reklasExtracomItems[idx] ? this.reklasExtracomItems[idx].jumlah_volume : 1));
                        const itemSatuan = currItem.mesin_satuan || currItem.lainnya_satuan || currItem.gedung_satuan || currItem.jaringan_satuan || currItem.tanah_satuan || currItem.atb_satuan || (this.reklasExtracomItems && this.reklasExtracomItems[idx] ? this.reklasExtracomItems[idx].satuan : null) || it.satuan || 'Unit';

                        const targetIsAsetLain = (target === 'ASET LAIN' || target === 'ASET LAIN-LAIN' || (this.reklasTargetJenisKode && this.reklasTargetJenisKode.startsWith('1.5.4')));
                        const cd108 = (this.reklasSubSubRincianKode || this.reklasSubRincianKode || this.reklasTujuanKode || '').trim();
                        const nm108 = (this.reklasSubSubRincianNama || this.reklasSubRincianNama || this.reklasTujuanNama || '').toLowerCase().trim();

                        const defAsetLainKondisi = (() => {
                            if (spec.aset_lain_kondisi) return spec.aset_lain_kondisi;
                            if (cd108.startsWith('1.5.4.01.01.01') || nm108.includes('rusak berat') || nm108.includes('usang')) {
                                return 'Rusak Berat (Menunggu Penghapusan)';
                            }
                            if (cd108.startsWith('1.5.4.01.01.03.019') || nm108.includes('sewa dibayar dimuka') || nm108.includes('pinjam pakai')) {
                                return 'Baik';
                            }
                            if (cd108.startsWith('1.5.4.01.01.03.003') || nm108.includes('hilang')) {
                                return 'Hilang / Tidak Ditemukan';
                            }
                            return targetIsAsetLain ? 'Rusak Berat (Menunggu Penghapusan)' : (reg?.kondisi || it.kondisi || 'Baik');
                        })();

                        const defUnitKondisi = (() => {
                            if (targetIsAsetLain) {
                                if (defAsetLainKondisi === 'Baik' || defAsetLainKondisi.startsWith('Baik')) return 'Baik';
                                if (defAsetLainKondisi === 'Kurang Baik' || defAsetLainKondisi.startsWith('Kurang Baik')) return 'Kurang Baik';
                                return 'Rusak Berat';
                            }
                            return reg?.kondisi || it.kondisi || 'Baik';
                        })();

                        return {
                            unit_index: idx,
                            is_selected: true,
                            item_nama: itemNama,
                            item_volume: itemVol,
                            item_satuan: itemSatuan,
                            nibar: reg?.nibar || reg?.no_register || `Unit #${idx + 1}`,
                            ruang_pemegang: reg?.ruang_pemegang || it.ruang_unit || '-',
                            kondisi: defUnitKondisi,

                            // KIB A - Tanah
                            tanah_luas_m2: tItem.tanah_luas_m2 || tItem.tanah_luas || spec.luas_m2 || spec.tanah_luas_m2 || (it.luas_m2 && it.luas_m2 > 0 ? it.luas_m2 : '') || '',
                            tanah_hak: tItem.tanah_hak || tItem.hak_tanah || spec.hak_tanah || spec.tanah_hak || (it.hak_tanah && it.hak_tanah !== '-' ? it.hak_tanah : 'Hak Pakai'),
                            tanah_sertifikat_no: tItem.tanah_sertifikat_no || tItem.sertifikat_no || spec.sertifikat_no || spec.tanah_sertifikat_no || spec.sertifikat_nomor || (it.sertifikat_nomor && it.sertifikat_nomor !== '-' ? it.sertifikat_nomor : '') || '',
                            tanah_sertifikat_tgl: (() => {
                                let t = tItem.tanah_sertifikat_tgl || tItem.sertifikat_tgl || spec.sertifikat_tgl || spec.tanah_sertifikat_tgl || spec.sertifikat_tanggal || (it.sertifikat_tanggal && it.sertifikat_tanggal !== '-' ? it.sertifikat_tanggal : '') || '';
                                if (t && typeof t === 'string' && t.includes('/')) {
                                    let parts = t.split('/');
                                    if (parts.length === 3 && parts[2].length === 4) return `${parts[2]}-${parts[1].padStart(2, '0')}-${parts[0].padStart(2, '0')}`;
                                }
                                return t;
                            })(),
                            tanah_penggunaan: tItem.tanah_penggunaan || tItem.penggunaan || spec.penggunaan || spec.tanah_penggunaan || (it.penggunaan && it.penggunaan !== '-' ? it.penggunaan : '') || itemNama || 'Bangunan Rumah Sakit & Fasilitas',
                            tanah_asal_usul: tItem.tanah_asal_usul || spec.tanah_asal_usul || spec.asal_usul || (it.asal_usul && it.asal_usul !== '-' ? it.asal_usul : 'Pengadaan APBD / BLUD'),
                            tanah_alamat: tItem.tanah_alamat || spec.tanah_alamat || spec.alamat || it.alamat_barang || defaultAlamat,

                            // KIB B - Mesin
                            mesin_merk: mItem.mesin_merk || spec.merk || it.merk || (it.merk_type && it.merk_type !== '-' ? it.merk_type : '') || '',
                            mesin_type: mItem.mesin_type || spec.type || it.type || '',
                            mesin_no_pabrik: mItem.mesin_nomor_pabrik || mItem.mesin_no_pabrik || spec.no_pabrik || spec.mesin_no_pabrik || (it.no_pabrik && it.no_pabrik !== '-' ? it.no_pabrik : '') || '',
                            mesin_ukuran: mItem.mesin_ukuran || mItem.mesin_ukuran_cc || spec.ukuran_cc || spec.ukuran || (it.ukuran && it.ukuran !== '-' ? it.ukuran : '') || '',
                            mesin_ukuran_cc: mItem.mesin_ukuran || mItem.mesin_ukuran_cc || spec.ukuran_cc || spec.ukuran || (it.ukuran && it.ukuran !== '-' ? it.ukuran : '') || '',
                            mesin_bahan: mItem.mesin_bahan || spec.bahan || (it.bahan && it.bahan !== '-' ? it.bahan : 'Logam / Komponen Elektronik'),
                            mesin_no_rangka: mItem.mesin_no_rangka || spec.no_rangka || spec.mesin_no_rangka || (it.no_rangka && it.no_rangka !== '-' ? it.no_rangka : '') || '',
                            mesin_no_mesin: mItem.mesin_no_mesin || spec.no_mesin || spec.mesin_no_mesin || (it.no_mesin && it.no_mesin !== '-' ? it.no_mesin : '') || '',
                            mesin_no_bpkb: mItem.mesin_no_bpkb || spec.no_bpkb || spec.mesin_no_bpkb || (it.no_bpkb && it.no_bpkb !== '-' ? it.no_bpkb : '') || '',
                            mesin_no_polisi: mItem.mesin_nomor_polisi || mItem.mesin_no_polisi || spec.no_polisi || (it.no_polisi && it.no_polisi !== '-' ? it.no_polisi : '') || '',
                            mesin_kondisi: mItem.mesin_kondisi || reg?.kondisi || it.kondisi || 'Baik',

                            // KIB C - Gedung
                            gedung_konstruksi_bertingkat: (() => {
                                let b = gItem.gedung_bertingkat || spec.konstruksi_bertingkat || spec.bertingkat || (it.gedung_bertingkat && it.gedung_bertingkat !== '-' ? it.gedung_bertingkat : 'Bertingkat');
                                return (b === 'Tidak') ? 'Tidak Bertingkat' : b;
                            })(),
                            gedung_konstruksi_beton: (() => {
                                let bt = gItem.gedung_beton || spec.konstruksi_beton || spec.beton || (it.gedung_beton && it.gedung_beton !== '-' ? it.gedung_beton : 'Beton');
                                return (bt === 'Tidak' || bt === 'Bukan Beton') ? 'Tidak' : 'Beton';
                            })(),
                            gedung_luas_lantai_m2: gItem.gedung_luas_lantai || gItem.gedung_luas_lantai_m2 || gItem.luas_lantai || gItem.gedung_luas_m2 || spec.gedung_luas_lantai || spec.luas_lantai_m2 || spec.luas_m2 || (it.luas_m2 && it.luas_m2 > 0 ? it.luas_m2 : '') || '',
                            gedung_dokumen_nomor: gItem.gedung_dokumen_no || gItem.gedung_dokumen_nomor || gItem.dokumen_nomor || spec.gedung_dokumen_no || spec.dokumen_nomor || it.spk_nomor || '',
                            gedung_dokumen_tgl: (() => {
                                let t = gItem.gedung_dokumen_tgl || spec.gedung_dokumen_tgl || spec.dokumen_tgl || it.spk_tanggal || '';
                                if (t && typeof t === 'string' && t.includes('/')) {
                                    let parts = t.split('/');
                                    if (parts.length === 3 && parts[2].length === 4) return `${parts[2]}-${parts[1].padStart(2, '0')}-${parts[0].padStart(2, '0')}`;
                                }
                                return t;
                            })(),
                            gedung_status_tanah: gItem.gedung_status_tanah || spec.gedung_status_tanah || spec.status_tanah || (it.gedung_status_tanah && it.gedung_status_tanah !== '-' ? it.gedung_status_tanah : 'Tanah Pemda'),
                            gedung_alamat: gItem.gedung_alamat || spec.gedung_alamat || spec.alamat || it.alamat_barang || defaultAlamat,

                            // KIB D - Jaringan
                            jaringan_nama_barang: jItem.jaringan_nama_barang || spec.jaringan_nama_barang || spec.nama_barang || it.nama_barang || '',
                            jaringan_konstruksi: jItem.jaringan_konstruksi || spec.konstruksi || (it.jaringan_konstruksi && it.jaringan_konstruksi !== '-' ? it.jaringan_konstruksi : 'Aspal / Beton'),
                            jaringan_panjang_m: jItem.jaringan_panjang_m || spec.panjang_m || (it.jaringan_panjang_m && it.jaringan_panjang_m > 0 ? it.jaringan_panjang_m : '') || '',
                            jaringan_panjang_km: jItem.jaringan_panjang_m || spec.panjang_km || spec.panjang_m || (it.jaringan_panjang_m && it.jaringan_panjang_m > 0 ? it.jaringan_panjang_m : '') || '',
                            jaringan_lebar_m: jItem.jaringan_lebar_m || spec.lebar_m || (it.jaringan_lebar_m && it.jaringan_lebar_m > 0 ? it.jaringan_lebar_m : '') || '',
                            jaringan_luas_m2: jItem.jaringan_luas_m2 || spec.luas_m2 || (it.jaringan_luas_m2 && it.jaringan_luas_m2 > 0 ? it.jaringan_luas_m2 : '') || '',
                            jaringan_kondisi: jItem.jaringan_kondisi || spec.jaringan_kondisi || (it.kondisi === 'Kurang Baik' || it.kondisi === 'KB' ? 'KB' : (it.kondisi === 'Rusak Berat' || it.kondisi === 'RB' ? 'RB' : 'B')),
                            jaringan_bertingkat: (jItem.jaringan_bertingkat === 'Tidak' || spec.jaringan_bertingkat === 'Tidak' || spec.bertingkat === 'Tidak') ? 'Tidak' : 'Bertingkat',
                            jaringan_beton: (jItem.jaringan_beton === 'Tidak' || spec.jaringan_beton === 'Tidak' || spec.beton === 'Tidak') ? 'Tidak' : 'Beton',
                            jaringan_status_tanah: jItem.jaringan_status_tanah || spec.jaringan_status_tanah || spec.status_tanah || 'Tanah Hak Pakai RSUD',
                            jaringan_kode_aset_tanah: jItem.jaringan_kode_aset_tanah || spec.jaringan_kode_aset_tanah || '',
                            jaringan_is_baru: jItem.jaringan_is_baru || spec.jaringan_is_baru || spec.is_baru || 'Lama',
                            jaringan_kapitalisasi_tahun_induk: jItem.jaringan_kapitalisasi_tahun_induk || spec.jaringan_kapitalisasi_tahun_induk || spec.tahun_induk || '',
                            jaringan_kapitalisasi_nilai_induk: jItem.jaringan_kapitalisasi_nilai_induk || spec.jaringan_kapitalisasi_nilai_induk || spec.nilai_induk || '',
                            jaringan_alamat: jItem.jaringan_alamat || spec.jaringan_alamat || spec.alamat || it.alamat_barang || defaultAlamat,

                            // KIB E - Lainnya
                            is_extracom: !!(lItem.is_extracom || currItem.is_extracom || it.is_extracomtable || (spec && spec.is_extracomtable) || (parseFloat(lItem.lainnya_nilai_satuan || currItem.harga_satuan || it.harga_satuan || 0) <= 300000)),
                            kib_e_type: (() => {
                                if (lItem.kib_e_sub_type) return lItem.kib_e_sub_type;
                                if (lItem.kib_e_type) return lItem.kib_e_type;
                                if (spec.kib_e_sub_type) return spec.kib_e_sub_type;
                                if (spec.kib_e_type) return spec.kib_e_type;
                                const kode = (this.reklasSubSubRincianKode || this.reklasSubRincianKode || this.reklasTujuanKode || it.kode_108 || it.kode_barang || '').trim();
                                if (kode.includes('.02') || kode.includes('1.3.5.02') || lItem.lainnya_kesenian_asal || lItem.lainnya_kesenian_pencipta || (lItem.lainnya_asal_daerah && lItem.lainnya_asal_daerah !== '-')) return 'kesenian';
                                if (kode.includes('.03') || kode.includes('1.3.5.03') || lItem.lainnya_hewan_jenis || lItem.lainnya_hewan_judul || spec.hewan_jenis || spec.hewan_judul) return 'hewan_tumbuhan';
                                return 'buku';
                            })(),
                            ...(() => {
                                const kibESub = lItem.kib_e_sub_type || lItem.kib_e_type || spec.kib_e_sub_type || spec.kib_e_type || 'buku';
                                const specificJudul = (kibESub === 'kesenian')
                                    ? (lItem.lainnya_kesenian_judul || lItem.lainnya_judul || spec.kesenian_judul || spec.judul)
                                    : ((kibESub === 'hewan_tumbuhan')
                                        ? (lItem.lainnya_hewan_judul || lItem.lainnya_hewan_jenis || lItem.lainnya_judul || spec.hewan_judul || spec.hewan_jenis || spec.judul)
                                        : (lItem.lainnya_buku_judul || lItem.lainnya_judul || spec.buku_judul || spec.judul));

                                const specificPencipta = (kibESub === 'kesenian')
                                    ? (lItem.lainnya_kesenian_pencipta || lItem.lainnya_pencipta || spec.kesenian_pencipta || spec.pencipta)
                                    : (lItem.lainnya_buku_pencipta || lItem.lainnya_pencipta || spec.buku_pencipta || spec.pencipta);

                                const specificSpesifikasi = (kibESub === 'kesenian')
                                    ? (lItem.lainnya_kesenian_spesifikasi || lItem.lainnya_spesifikasi || spec.kesenian_spesifikasi || spec.spesifikasi)
                                    : ((kibESub === 'hewan_tumbuhan')
                                        ? (lItem.lainnya_hewan_spesifikasi || lItem.lainnya_spesifikasi || spec.hewan_spesifikasi || spec.spesifikasi)
                                        : (lItem.lainnya_buku_spesifikasi || lItem.lainnya_spesifikasi || spec.buku_spesifikasi || spec.spesifikasi));

                                const finalJudul = specificJudul
                                    || lItem.lainnya_buku_judul
                                    || lItem.lainnya_kesenian_judul
                                    || lItem.lainnya_hewan_judul
                                    || lItem.lainnya_hewan_jenis
                                    || lItem.lainnya_judul
                                    || spec.buku_judul
                                    || spec.kesenian_judul
                                    || spec.hewan_judul
                                    || spec.judul
                                    || lItem.lainnya_nama_barang
                                    || itemNama
                                    || '';

                                const finalPencipta = specificPencipta
                                    || lItem.lainnya_buku_pencipta
                                    || lItem.lainnya_kesenian_pencipta
                                    || lItem.lainnya_pencipta
                                    || spec.buku_pencipta
                                    || spec.kesenian_pencipta
                                    || spec.pencipta
                                    || (it.pencipta && it.pencipta !== '-' ? it.pencipta : '')
                                    || '';

                                const finalSpesifikasi = specificSpesifikasi
                                    || lItem.lainnya_buku_spesifikasi
                                    || lItem.lainnya_kesenian_spesifikasi
                                    || lItem.lainnya_hewan_spesifikasi
                                    || lItem.lainnya_spesifikasi
                                    || spec.buku_spesifikasi
                                    || spec.kesenian_spesifikasi
                                    || spec.hewan_spesifikasi
                                    || spec.spesifikasi
                                    || (it.spesifikasi && it.spesifikasi !== '-' ? it.spesifikasi : '')
                                    || '';

                                const finalAsalDaerah = lItem.lainnya_kesenian_asal
                                    || lItem.lainnya_asal_daerah
                                    || spec.kesenian_asal
                                    || spec.asal_daerah
                                    || (it.asal_daerah && it.asal_daerah !== '-' ? it.asal_daerah : '')
                                    || '';

                                const finalBahan = lItem.lainnya_kesenian_bahan
                                    || lItem.lainnya_bahan
                                    || spec.kesenian_bahan
                                    || spec.bahan
                                    || (it.bahan && it.bahan !== '-' ? it.bahan : 'Kertas / Kanvas / Lainnya');

                                const finalUkuran = lItem.lainnya_kesenian_ukuran
                                    || lItem.lainnya_ukuran
                                    || spec.kesenian_ukuran
                                    || spec.ukuran
                                    || (it.ukuran && it.ukuran !== '-' ? it.ukuran : '')
                                    || '';

                                const finalJudulPencipta = (finalJudul && finalPencipta)
                                    ? `${finalJudul} - ${finalPencipta}`
                                    : (finalJudul || lItem.lainnya_nama_barang || itemNama || '');

                                return {
                                    lainnya_judul: finalJudul,
                                    lainnya_pencipta: finalPencipta,
                                    lainnya_spesifikasi: finalSpesifikasi,
                                    lainnya_asal_daerah: finalAsalDaerah,
                                    lainnya_bahan: finalBahan,
                                    lainnya_ukuran: finalUkuran,
                                    lainnya_no_pabrik: lItem.lainnya_no_pabrik || lItem.no_pabrik || spec.no_pabrik || '',
                                    lainnya_keterangan: lItem.lainnya_keterangan || spec.keterangan || '',
                                    lainnya_kondisi: lItem.lainnya_kondisi || reg?.kondisi || it.kondisi || 'Baik',
                                    lainnya_judul_pencipta: finalJudulPencipta,
                                    lainnya_buku_judul: finalJudul,
                                    lainnya_buku_pencipta: finalPencipta,
                                    lainnya_buku_spesifikasi: finalSpesifikasi,
                                    lainnya_kesenian_judul: finalJudul,
                                    lainnya_kesenian_asal: finalAsalDaerah,
                                    lainnya_kesenian_pencipta: finalPencipta,
                                    lainnya_kesenian_spesifikasi: finalSpesifikasi,
                                    lainnya_kesenian_bahan: finalBahan,
                                    lainnya_kesenian_ukuran: finalUkuran,
                                    lainnya_hewan_jenis: finalJudul,
                                    lainnya_hewan_judul: finalJudul,
                                    lainnya_hewan_spesifikasi: finalSpesifikasi,
                                };
                            })(),

                            // ATB - Aset Tak Berwujud
                            atb_judul_nama: aItem.atb_judul_nama || aItem.atb_nama_software || spec.atb_judul_nama || spec.nama_software || itemNama || '',
                            atb_nama_software: aItem.atb_judul_nama || aItem.atb_nama_software || spec.atb_judul_nama || spec.nama_software || itemNama || '',
                            atb_pencipta: aItem.atb_pencipta || aItem.atb_pengembang || spec.atb_pencipta || spec.pengembang || '',
                            atb_pengembang: aItem.atb_pencipta || aItem.atb_pengembang || spec.atb_pencipta || spec.pengembang || '',
                            atb_spesifikasi: aItem.atb_spesifikasi || spec.atb_spesifikasi || spec.spesifikasi || '',
                            atb_masa_manfaat: aItem.atb_masa_manfaat || spec.masa_manfaat || '4',
                            atb_nomor_lisensi: aItem.atb_nomor_lisensi || spec.nomor_lisensi || '',

                            // KEMITRAAN - Kemitraan Pihak Ketiga (1.5.2)
                            kemitraan_skema: kData.skema_kemitraan || spec.kemitraan_skema || spec.skema || 'Sewa',
                            kemitraan_mitra: kData.mitra_nama || spec.mitra || spec.mitra_nama || spec.kemitraan_mitra || '',
                            kemitraan_pimpinan: spec.pimpinan || spec.mitra_pimpinan || spec.kemitraan_pimpinan || '',
                            kemitraan_alamat: spec.alamat || spec.mitra_alamat || spec.kemitraan_alamat || '',
                            kemitraan_perjanjian_no: kData.nomor_pks || spec.perjanjian_no || spec.nomor_pks || spec.kemitraan_perjanjian_no || '',
                            kemitraan_tanggal_pks: kData.tanggal_pks || spec.tanggal_pks || spec.kemitraan_tanggal_pks || new Date().toISOString().split('T')[0],
                            kemitraan_tanggal_mulai: kData.tanggal_mulai || spec.tanggal_mulai || spec.kemitraan_tanggal_mulai || new Date().toISOString().split('T')[0],
                            kemitraan_tanggal_selesai: kData.tanggal_selesai || spec.tanggal_selesai || spec.kemitraan_tanggal_selesai || '',
                            kemitraan_jangka_waktu: spec.jangka_waktu || spec.kemitraan_jangka_waktu || '5 Tahun',
                            kemitraan_harga_sewa: spec.harga_sewa || spec.kemitraan_harga_sewa || kData.harga_sewa || '',
                            kemitraan_periode_sewa: spec.periode_sewa || spec.kemitraan_periode_sewa || kData.periode_sewa || 'Per Tahun',
                            kemitraan_nilai_kontribusi: spec.nilai_kontribusi || spec.kemitraan_nilai_kontribusi || kData.nilai_kontribusi || '',
                            kemitraan_keterangan_kontribusi: spec.keterangan_kontribusi || spec.kemitraan_keterangan_kontribusi || '',

                            // ASET LAIN
                            aset_lain_kondisi: defAsetLainKondisi,
                            aset_lain_alasan: spec.alasan || spec.aset_lain_alasan || 'Pengalihan ke Akun 1.5.4 Aset Lain-Lain',
                        };
                    };

                    this.reklasSpekBaruItems = [];
                    for (let i = 0; i < totalUnits; i++) {
                        this.reklasSpekBaruItems.push(createDefaultSpekForUnit(i));
                    }

                    this.activeSpekUnitTab = 0;
                    if (this.reklasSpekBaruItems.length > 0) {
                        this.reklasSpekBaru = Object.assign({}, this.reklasSpekBaruItems[0]);
                    }
                    if (this.reklasTujuanKib === 'KEMITRAAN') {
                        this.syncKemitraanSkema();
                    }
                },

                getSelectedReklasItems() {
                    if (!this.reklasSpekBaruItems || this.reklasSpekBaruItems.length === 0) {
                        return this.reklasSpekBaru ? [this.reklasSpekBaru] : [];
                    }
                    return this.reklasSpekBaruItems.filter(item => item.is_selected !== false);
                },

                getUnselectedReklasItems() {
                    if (!this.reklasSpekBaruItems || this.reklasSpekBaruItems.length <= 1) return [];
                    return this.reklasSpekBaruItems.filter(item => item.is_selected === false);
                },

                isPartialReklas() {
                    if (!this.reklasSpekBaruItems || this.reklasSpekBaruItems.length <= 1) return false;
                    const selected = this.getSelectedReklasItems();
                    return selected.length > 0 && selected.length < this.reklasSpekBaruItems.length;
                },

                toggleItemReklasSelection(idx) {
                    if (!this.reklasSpekBaruItems || !this.reklasSpekBaruItems[idx]) return;
                    this.syncCurrentSpekToActiveItem();
                    const current = this.reklasSpekBaruItems[idx].is_selected !== false;
                    const selectedCount = this.reklasSpekBaruItems.filter(it => it.is_selected !== false).length;
                    if (current && selectedCount <= 1) {
                        this.showToast('Minimal 1 rincian barang harus dipilih untuk dialihkan!', 'warning');
                        return;
                    }
                    this.reklasSpekBaruItems[idx].is_selected = !current;
                    if (this.activeSpekUnitTab === idx) {
                        this.reklasSpekBaru.is_selected = !current;
                    }
                },

                getUnitEstimatedPrice(idx) {
                    const it = this.selectedAstapReklas;
                    if (!it) return 0;
                    let rawNilai = it.jumlah_realisasi_raw ?? it.total_realisasi_num ?? it.total_realisasi ?? it.harga_satuan ?? 0;
                    if (typeof rawNilai === 'string') rawNilai = parseFloat(rawNilai.replace(/[^0-9.-]/g, '')) || 0;
                    const totalUnits = (this.reklasSpekBaruItems && this.reklasSpekBaruItems.length > 0) ? this.reklasSpekBaruItems.length : 1;
                    return Math.round(rawNilai / totalUnits);
                },

                getReklasSelectedNilai() {
                    const it = this.selectedAstapReklas;
                    if (!it) return 0;
                    let rawNilai = it.jumlah_realisasi_raw ?? it.total_realisasi_num ?? it.total_realisasi ?? it.harga_satuan ?? 0;
                    if (typeof rawNilai === 'string') rawNilai = parseFloat(rawNilai.replace(/[^0-9.-]/g, '')) || 0;
                    
                    if (!this.reklasSpekBaruItems || this.reklasSpekBaruItems.length <= 1) {
                        return rawNilai;
                    }
                    const totalUnits = this.reklasSpekBaruItems.length;
                    const selectedCount = this.getSelectedReklasItems().length;
                    if (selectedCount === totalUnits) return rawNilai;
                    return Math.round((rawNilai / totalUnits) * selectedCount);
                },

                getReklasRemainingNilai() {
                    const it = this.selectedAstapReklas;
                    if (!it) return 0;
                    let rawNilai = it.jumlah_realisasi_raw ?? it.total_realisasi_num ?? it.total_realisasi ?? it.harga_satuan ?? 0;
                    if (typeof rawNilai === 'string') rawNilai = parseFloat(rawNilai.replace(/[^0-9.-]/g, '')) || 0;
                    return Math.max(0, rawNilai - this.getReklasSelectedNilai());
                },

                switchActiveSpekUnit(idx) {
                    if (!this.reklasSpekBaruItems || idx < 0 || idx >= this.reklasSpekBaruItems.length) return;
                    this.syncCurrentSpekToActiveItem();
                    this.activeSpekUnitTab = idx;
                    this.reklasSpekBaru = Object.assign({}, this.reklasSpekBaruItems[idx]);
                },

                syncCurrentSpekToActiveItem() {
                    if (this.reklasSpekBaruItems && this.reklasSpekBaruItems[this.activeSpekUnitTab]) {
                        if (this.reklasSpekBaru.kondisi) {
                            this.reklasSpekBaru.mesin_kondisi = this.reklasSpekBaru.kondisi;
                            this.reklasSpekBaru.lainnya_kondisi = this.reklasSpekBaru.kondisi;
                        }
                        if (this.reklasSpekBaru.mesin_ukuran_cc) {
                            this.reklasSpekBaru.mesin_ukuran = this.reklasSpekBaru.mesin_ukuran_cc;
                        }
                        if (this.reklasSpekBaru.lainnya_judul) {
                            this.reklasSpekBaru.item_nama = this.reklasSpekBaru.lainnya_judul;
                            this.reklasSpekBaru.lainnya_nama_barang = this.reklasSpekBaru.lainnya_judul;
                            this.reklasSpekBaru.lainnya_judul_pencipta = (this.reklasSpekBaru.lainnya_judul || '') + (this.reklasSpekBaru.lainnya_pencipta ? ' - ' + this.reklasSpekBaru.lainnya_pencipta : '');
                        }
                        if (this.reklasSpekBaru.kib_e_type === 'buku') {
                            this.reklasSpekBaru.lainnya_buku_judul = this.reklasSpekBaru.lainnya_judul;
                            this.reklasSpekBaru.lainnya_buku_pencipta = this.reklasSpekBaru.lainnya_pencipta;
                            this.reklasSpekBaru.lainnya_buku_spesifikasi = this.reklasSpekBaru.lainnya_spesifikasi;
                        } else if (this.reklasSpekBaru.kib_e_type === 'kesenian') {
                            this.reklasSpekBaru.lainnya_kesenian_judul = this.reklasSpekBaru.lainnya_judul;
                            this.reklasSpekBaru.lainnya_kesenian_asal = this.reklasSpekBaru.lainnya_asal_daerah;
                            this.reklasSpekBaru.lainnya_kesenian_pencipta = this.reklasSpekBaru.lainnya_pencipta;
                            this.reklasSpekBaru.lainnya_kesenian_spesifikasi = this.reklasSpekBaru.lainnya_spesifikasi;
                            this.reklasSpekBaru.lainnya_kesenian_bahan = this.reklasSpekBaru.lainnya_bahan;
                            this.reklasSpekBaru.lainnya_kesenian_ukuran = this.reklasSpekBaru.lainnya_ukuran;
                        } else if (this.reklasSpekBaru.kib_e_type === 'hewan_tumbuhan') {
                            this.reklasSpekBaru.lainnya_hewan_jenis = this.reklasSpekBaru.lainnya_judul;
                            this.reklasSpekBaru.lainnya_hewan_judul = this.reklasSpekBaru.lainnya_judul;
                            this.reklasSpekBaru.lainnya_hewan_spesifikasi = this.reklasSpekBaru.lainnya_spesifikasi;
                        }

                        if (this.reklasTujuanKib === 'ATB') {
                            if (this.reklasSpekBaru.atb_judul_nama) {
                                this.reklasSpekBaru.atb_nama_software = this.reklasSpekBaru.atb_judul_nama;
                                this.reklasSpekBaru.item_nama = this.reklasSpekBaru.atb_judul_nama;
                            }
                            if (this.reklasSpekBaru.atb_pencipta) {
                                this.reklasSpekBaru.atb_pengembang = this.reklasSpekBaru.atb_pencipta;
                            }
                        }

                        if (this.reklasTujuanKib === 'ASET LAIN' || this.reklasTujuanKib === 'ASET LAIN-LAIN' || (this.reklasTargetJenisKode && this.reklasTargetJenisKode.startsWith('1.5.4'))) {
                            const alk = this.reklasSpekBaru.aset_lain_kondisi || 'Rusak Berat (Menunggu Penghapusan)';
                            let std = 'Rusak Berat';
                            if (alk === 'Baik' || alk.startsWith('Baik')) std = 'Baik';
                            else if (alk === 'Kurang Baik' || alk.startsWith('Kurang Baik')) std = 'Kurang Baik';
                            this.reklasSpekBaru.kondisi = std;
                        }
                        Object.assign(this.reklasSpekBaruItems[this.activeSpekUnitTab], this.reklasSpekBaru);
                    }
                },

                copyActiveSpekToAll() {
                    this.syncCurrentSpekToActiveItem();
                    const current = Object.assign({}, this.reklasSpekBaru);
                    this.reklasSpekBaruItems.forEach((item) => {
                        const keepProps = {
                            unit_index: item.unit_index,
                            is_selected: item.is_selected,
                            nibar: item.nibar,
                            ruang_pemegang: item.ruang_pemegang,
                            kondisi: item.kondisi,
                            item_nama: item.item_nama,
                            item_volume: item.item_volume,
                            item_satuan: item.item_satuan,
                        };
                        Object.assign(item, current, keepProps);
                    });
                    this.showToast('Spesifikasi item aktif berhasil disalin ke seluruh ' + this.reklasSpekBaruItems.length + ' rincian barang!', 'success');
                },

                getUnitTabTitle(idx) {
                    const item = this.reklasSpekBaruItems[idx];
                    if (!item) return `Barang #${idx + 1}`;
                    const num = idx + 1;
                    const cat = (typeof this.getEffectiveKibCategory === 'function') 
                        ? this.getEffectiveKibCategory(this.selectedAstapReklas) 
                        : (this.selectedAstapReklas?.category || '');

                    // KIB A (Tanah): Tampilkan "Bidang Tanah #1", "Bidang Tanah #2"
                    if (cat === 'KIB A' || String(item.item_nama || '').toLowerCase().includes('tanah')) {
                        const raw = (item.tanah_nama_barang || item.item_nama || '').trim();
                        const astapName = (this.selectedAstapReklas?.nama_barang || '').trim();
                        if (raw && raw !== astapName && !raw.toLowerCase().startsWith('bidang tanah') && !raw.toLowerCase().startsWith('tanah bangunan')) {
                            return `Bidang #${num}: ${raw}`;
                        }
                        return `Bidang Tanah #${num}`;
                    }

                    // KIB C (Gedung & Bangunan): Tampilkan "Bangunan #1", "Bangunan #2"
                    if (cat === 'KIB C' || String(item.item_nama || '').toLowerCase().includes('gedung') || String(item.item_nama || '').toLowerCase().includes('bangunan')) {
                        const raw = (item.gedung_nama_bangunan || item.item_nama || '').trim();
                        const astapName = (this.selectedAstapReklas?.nama_barang || '').trim();
                        if (raw && raw !== astapName && !raw.toLowerCase().startsWith('bangunan #') && !raw.toLowerCase().startsWith('gedung #')) {
                            return `Bangunan #${num}: ${raw}`;
                        }
                        return `Bangunan #${num}`;
                    }

                    // KIB D (Jalan, Irigasi & Jaringan): Tampilkan "Jaringan #1", "Jaringan #2"
                    if (cat === 'KIB D' || String(item.item_nama || '').toLowerCase().includes('jaringan') || String(item.item_nama || '').toLowerCase().includes('pipa')) {
                        const raw = (item.jaringan_nama || item.item_nama || '').trim();
                        const astapName = (this.selectedAstapReklas?.nama_barang || '').trim();
                        if (raw && raw !== astapName && !raw.toLowerCase().startsWith('jaringan #')) {
                            return `Jaringan #${num}: ${raw}`;
                        }
                        return `Jaringan #${num}`;
                    }

                    // KIB B (Peralatan & Mesin)
                    if (cat === 'KIB B') {
                        const merk = (item.mesin_merk || '').trim();
                        const type = (item.mesin_type || '').trim();
                        const merkType = [merk, type].filter(Boolean).join(' ');
                        const raw = (item.mesin_nama_barang || item.item_nama || '').trim();
                        const astapName = (this.selectedAstapReklas?.nama_barang || '').trim();

                        if (merkType && !raw.toLowerCase().startsWith('barang #')) {
                            return `Barang #${num}: ${merkType}`;
                        }
                        if (raw && raw !== astapName && !raw.toLowerCase().startsWith('barang #')) {
                            return `Barang #${num}: ${raw}`;
                        }
                        return `Barang #${num}`;
                    }

                    // ATB
                    if (cat === 'ATB') {
                        const sw = (item.atb_judul_nama || item.atb_nama_software || item.item_nama || '').trim();
                        const astapName = (this.selectedAstapReklas?.nama_barang || '').trim();
                        if (sw && sw !== astapName && !sw.toLowerCase().startsWith('software #')) {
                            return `Software #${num}: ${sw}`;
                        }
                        return `Software #${num}`;
                    }

                    // Default / KIB Lainnya
                    const raw = (item.item_nama || '').trim();
                    const astapName = (this.selectedAstapReklas?.nama_barang || '').trim();
                    if (raw && raw !== astapName && !raw.toLowerCase().startsWith('barang #')) {
                        return `Barang #${num}: ${raw}`;
                    }
                    return `Barang #${num}`;
                },

                getUnitFullTitle(idx) {
                    const item = this.reklasSpekBaruItems[idx];
                    if (!item) return '';
                    const astapName = (this.selectedAstapReklas?.nama_barang || '').trim();
                    const cat = (typeof this.getEffectiveKibCategory === 'function') 
                        ? this.getEffectiveKibCategory(this.selectedAstapReklas) 
                        : (this.selectedAstapReklas?.category || '');

                    if (cat === 'KIB A') {
                        const p = item.tanah_penggunaan || item.tanah_alamat || astapName;
                        return p || 'Aset Tanah RSUD';
                    }
                    if (cat === 'KIB B') {
                        const merk = [item.mesin_merk, item.mesin_type].filter(Boolean).join(' ');
                        return merk || item.mesin_nama_barang || astapName || 'Peralatan & Mesin';
                    }
                    if (cat === 'KIB C') {
                        return item.gedung_nama_bangunan || astapName || 'Bangunan Gedung';
                    }
                    if (cat === 'KIB D') {
                        return item.jaringan_nama || astapName || 'Jaringan / Instalasi';
                    }
                    return item.item_nama || astapName || 'Barang Aset';
                },

                getUnitTabSubtitle(uItem) {
                    if (!uItem) return '';
                    const vol = uItem.item_volume || 1;
                    const sat = uItem.item_satuan || 'Unit';
                    const r = uItem.ruang_pemegang && uItem.ruang_pemegang !== '-' ? uItem.ruang_pemegang : '';
                    return r ? `${vol} ${sat} • ${r}` : `${vol} ${sat}`;
                },

                parseKemitraanDuration(text) {
                    if (!text || typeof text !== 'string') return null;
                    const str = text.trim().toLowerCase();
                    if (!str) return null;

                    let totalMonths = 0;
                    let totalDays = 0;
                    let matched = false;

                    // Match decimal years e.g. "2.5 tahun" or "2,5 thn"
                    const decimalYearMatch = str.match(/^([\d]+[.,][\d]+)\s*(?:tahun|thn|th|y|year|years)?$/);
                    if (decimalYearMatch) {
                        const num = parseFloat(decimalYearMatch[1].replace(',', '.'));
                        if (!isNaN(num) && num > 0) {
                            const m = Math.round(num * 12);
                            return { years: Math.floor(m / 12), months: m % 12, days: 0 };
                        }
                    }

                    // Years: e.g. "2 tahun", "2 thn", "2 th", "2y", "2 year"
                    const yearMatch = str.match(/(\d+)\s*(?:tahun|thn|th|y|year|years)\b/);
                    if (yearMatch) {
                        totalMonths += parseInt(yearMatch[1], 10) * 12;
                        matched = true;
                    }

                    // Months: e.g. "6 bulan", "6 bln", "6 mo", "6 month"
                    const monthMatch = str.match(/(\d+)\s*(?:bulan|bln|bl|mo|month|months)\b/);
                    if (monthMatch) {
                        totalMonths += parseInt(monthMatch[1], 10);
                        matched = true;
                    }

                    // Days: e.g. "90 hari", "90 hr", "90 d"
                    const dayMatch = str.match(/(\d+)\s*(?:hari|hr|d|day|days)\b/);
                    if (dayMatch) {
                        totalDays += parseInt(dayMatch[1], 10);
                        matched = true;
                    }

                    // Plain digits without unit (e.g. "2" or "5")
                    if (!matched) {
                        const plainNumMatch = str.match(/^(\d+)$/);
                        if (plainNumMatch) {
                            const num = parseInt(plainNumMatch[1], 10);
                            if (num > 0) {
                                if (num <= 30) {
                                    totalMonths += num * 12;
                                } else {
                                    totalDays += num;
                                }
                                matched = true;
                            }
                        }
                    }

                    if (!matched || (totalMonths === 0 && totalDays === 0)) return null;

                    return {
                        years: Math.floor(totalMonths / 12),
                        months: totalMonths % 12,
                        days: totalDays
                    };
                },

                computeKemitraanEndDate(startDateStr, durationObj) {
                    if (!startDateStr || !durationObj) return null;
                    let d;
                    if (typeof startDateStr === 'string' && startDateStr.includes('/')) {
                        const p = startDateStr.split('/');
                        d = new Date(parseInt(p[2], 10), parseInt(p[1], 10) - 1, parseInt(p[0], 10));
                    } else {
                        const p = String(startDateStr).split('T')[0].split('-');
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
                    if (!startDateStr || !endDateStr) return '';
                    let dM, dS;
                    if (typeof startDateStr === 'string' && startDateStr.includes('/')) {
                        const p = startDateStr.split('/');
                        dM = new Date(parseInt(p[2], 10), parseInt(p[1], 10) - 1, parseInt(p[0], 10));
                    } else {
                        const p = String(startDateStr).split('T')[0].split('-');
                        dM = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
                    }
                    if (typeof endDateStr === 'string' && endDateStr.includes('/')) {
                        const p = endDateStr.split('/');
                        dS = new Date(parseInt(p[2], 10), parseInt(p[1], 10) - 1, parseInt(p[0], 10));
                    } else {
                        const p = String(endDateStr).split('T')[0].split('-');
                        dS = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
                    }
                    if (isNaN(dM.getTime()) || isNaN(dS.getTime()) || dS < dM) return '';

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

                    const parts = [];
                    if (years > 0) parts.push(`${years} Tahun`);
                    if (months > 0) parts.push(`${months} Bulan`);
                    if (days > 0) parts.push(`${days} Hari`);

                    if (parts.length === 0) {
                        const diffMs = dS.getTime() - dM.getTime();
                        const diffDays = Math.round(diffMs / (1000 * 60 * 60 * 24));
                        return diffDays > 0 ? `${diffDays} Hari` : '1 Hari';
                    }
                    return parts.join(' ');
                },

                calcReklasKemitraanDurasi() {
                    const tM = this.reklasSpekBaru?.kemitraan_tanggal_mulai;
                    const tS = this.reklasSpekBaru?.kemitraan_tanggal_selesai;
                    if (!tM || !tS) return;
                    const durText = this.formatKemitraanDurationFromDates(tM, tS);
                    if (durText) {
                        this.reklasSpekBaru.kemitraan_jangka_waktu = durText;
                    }
                },

                onReklasKemitraanDurasiInput() {
                    const durText = this.reklasSpekBaru?.kemitraan_jangka_waktu;
                    if (!durText) return;
                    const parsed = this.parseKemitraanDuration(durText);
                    if (!parsed) return;

                    let tM = this.reklasSpekBaru.kemitraan_tanggal_mulai;
                    if (!tM) {
                        tM = new Date().toISOString().split('T')[0];
                        this.reklasSpekBaru.kemitraan_tanggal_mulai = tM;
                    }
                    const newEnd = this.computeKemitraanEndDate(tM, parsed);
                    if (newEnd) {
                        this.reklasSpekBaru.kemitraan_tanggal_selesai = newEnd;
                    }
                },

                onReklasKemitraanTanggalMulaiChange() {
                    const durText = this.reklasSpekBaru?.kemitraan_jangka_waktu;
                    const parsed = durText ? this.parseKemitraanDuration(durText) : null;
                    const tM = this.reklasSpekBaru?.kemitraan_tanggal_mulai;
                    if (parsed && tM) {
                        const newEnd = this.computeKemitraanEndDate(tM, parsed);
                        if (newEnd) {
                            this.reklasSpekBaru.kemitraan_tanggal_selesai = newEnd;
                            return;
                        }
                    }
                    this.calcReklasKemitraanDurasi();
                },

                setReklasKemitraanDurasiQuick(amount, unit) {
                    const unitText = unit === 'tahun' ? 'Tahun' : (unit === 'bulan' ? 'Bulan' : 'Hari');
                    this.reklasSpekBaru.kemitraan_jangka_waktu = `${amount} ${unitText}`;
                    let tM = this.reklasSpekBaru.kemitraan_tanggal_mulai;
                    if (!tM) {
                        tM = new Date().toISOString().split('T')[0];
                        this.reklasSpekBaru.kemitraan_tanggal_mulai = tM;
                    }
                    const parsed = {
                        years: unit === 'tahun' ? amount : 0,
                        months: unit === 'bulan' ? amount : 0,
                        days: unit === 'hari' ? amount : 0
                    };
                    const newEnd = this.computeKemitraanEndDate(tM, parsed);
                    if (newEnd) {
                        this.reklasSpekBaru.kemitraan_tanggal_selesai = newEnd;
                    }
                },

                getReklasEstimasiTotalSewa() {
                    const harga = parseFloat(this.reklasSpekBaru?.kemitraan_harga_sewa || 0);
                    if (!harga || harga <= 0) return 0;
                    const periode = this.reklasSpekBaru?.kemitraan_periode_sewa || 'Per Tahun';
                    if (periode === 'Total Selama Kontrak') return harga;

                    const tM = this.reklasSpekBaru?.kemitraan_tanggal_mulai;
                    const tS = this.reklasSpekBaru?.kemitraan_tanggal_selesai;
                    if (!tM || !tS) return harga;
                    const dM = new Date(tM);
                    const dS = new Date(tS);
                    if (isNaN(dM.getTime()) || isNaN(dS.getTime()) || dS <= dM) return harga;

                    const diffDays = Math.round((dS - dM) / (1000 * 60 * 60 * 24));
                    if (periode === 'Per Tahun') {
                        const years = Math.max(1, Math.round(diffDays / 365));
                        return harga * years;
                    } else if (periode === 'Per Bulan') {
                        const months = Math.max(1, Math.round(diffDays / 30));
                        return harga * months;
                    }
                    return harga;
                },

                getReklasExtracomTotal() {
                    if (!this.reklasExtracomItems || this.reklasExtracomItems.length === 0) {
                        return parseFloat(this.selectedAstapReklas?.total_realisasi_num || this.selectedAstapReklas?.harga_satuan || 0);
                    }
                    return this.reklasExtracomItems.reduce((acc, item) => {
                        const qty = parseInt(item.jumlah_volume) || 1;
                        const price = parseFloat(item.harga_satuan) || 0;
                        return acc + (qty * price);
                    }, 0);
                },

                getReklasExtracomTotalVolume() {
                    if (!this.reklasExtracomItems || this.reklasExtracomItems.length === 0) {
                        return parseInt(this.selectedAstapReklas?.jumlah_volume) || 1;
                    }
                    return this.reklasExtracomItems.reduce((acc, item) => {
                        return acc + (parseInt(item.jumlah_volume) || 1);
                    }, 0);
                },

                addExtracomItem() {
                    this.reklasExtracomItems.push({
                        nama_barang: '',
                        jumlah_volume: 1,
                        satuan: this.selectedAstapReklas?.satuan || 'Unit',
                        harga_satuan: 0,
                        kode_barang: this.selectedAstapReklas?.kode_barang || '',
                    });
                },

                getReklasAvailableRegisters() {
                    if (!this.selectedAstapReklas) return [];
                    const it = this.selectedAstapReklas;
                    if (it.registers && Array.isArray(it.registers) && it.registers.length > 0) {
                        return it.registers;
                    }
                    return [];
                },

                toggleSelectAllNibars(selectAll = true) {
                    if (!selectAll) {
                        this.reklasSelectedNibarIds = [];
                        return;
                    }
                    const regs = this.getReklasAvailableRegisters();
                    this.reklasSelectedNibarIds = regs
                        .filter(r => r.status !== 'Mutasi Keluar OPD' && r.status !== 'Dihibahkan')
                        .map(r => r.id);
                },

                getRegisterNilaiSatuan(reg) {
                    if (reg && reg.harga_satuan && parseFloat(reg.harga_satuan) > 0) {
                        return parseFloat(reg.harga_satuan);
                    }
                    const it = this.selectedAstapReklas;
                    if (!it) return 0;
                    const totalVal = parseFloat(it.total_realisasi_num || it.total_realisasi || it.jumlah_realisasi || 0);
                    const totalVol = parseInt(it.jumlah_volume) || (it.registers ? it.registers.length : 1) || 1;
                    return totalVol > 0 ? (totalVal / totalVol) : totalVal;
                },

                getReklasMutasiSelectedVolume() {
                    const regs = this.getReklasAvailableRegisters();
                    if (!regs || regs.length === 0) {
                        return this.selectedAstapReklas ? (parseInt(this.selectedAstapReklas.jumlah_volume) || 1) : 0;
                    }
                    return this.reklasSelectedNibarIds.length;
                },

                isNibarSelected(regId) {
                    if (!this.reklasSelectedNibarIds || !Array.isArray(this.reklasSelectedNibarIds)) return false;
                    return this.reklasSelectedNibarIds.some(id => String(id) === String(regId));
                },

                onNibarCheckboxChange() {
                    if (this.reklasSelectedNibarIds && Array.isArray(this.reklasSelectedNibarIds)) {
                        this.reklasSelectedNibarIds = this.reklasSelectedNibarIds.map(id => Number(id));
                    }
                },

                getReklasMutasiSelectedNilai() {
                    const regs = this.getReklasAvailableRegisters();
                    if (!regs || regs.length === 0) {
                        if (!this.selectedAstapReklas) return 0;
                        let val = this.selectedAstapReklas.total_realisasi_num 
                            ?? this.selectedAstapReklas.total_realisasi 
                            ?? this.selectedAstapReklas.jumlah_realisasi 
                            ?? this.selectedAstapReklas.harga_satuan 
                            ?? 0;
                        if (typeof val === 'string') {
                            val = parseFloat(val.replace(/[^0-9.-]/g, '')) || 0;
                        }
                        return isNaN(val) ? 0 : Number(val);
                    }
                    let total = 0;
                    for (const id of (this.reklasSelectedNibarIds || [])) {
                        const r = regs.find(x => String(x.id) === String(id));
                        if (r) {
                            let sat = this.getRegisterNilaiSatuan(r);
                            if (typeof sat === 'string') {
                                sat = parseFloat(sat.replace(/[^0-9.-]/g, '')) || 0;
                            }
                            total += (Number(sat) || 0);
                        }
                    }
                    return isNaN(total) ? 0 : total;
                },

                getReklasSelectedTotalNilai() {
                    return this.getReklasMutasiSelectedNilai();
                },

                getReklasMutasiRemainingVolume() {
                    const regs = this.getReklasAvailableRegisters();
                    const activeRegs = regs.filter(r => r.status !== 'Mutasi Keluar OPD' && r.status !== 'Dihibahkan');
                    return Math.max(0, activeRegs.length - this.reklasSelectedNibarIds.length);
                },

                getReklasMutasiRemainingNilai() {
                    const regs = this.getReklasAvailableRegisters();
                    const activeRegs = regs.filter(r => r.status !== 'Mutasi Keluar OPD' && r.status !== 'Dihibahkan');
                    let totalActive = 0;
                    for (const r of activeRegs) {
                        totalActive += this.getRegisterNilaiSatuan(r);
                    }
                    return Math.max(0, totalActive - this.getReklasMutasiSelectedNilai());
                },

                // ===== SKPD & PEJABAT MUTASI EKSTERNAL KELUAR =====
                get filteredSkpdList() {
                    const q = (this.reklasSkpdTujuan || '').toLowerCase().trim();
                    const list = this.skpdList || [];
                    if (!q) return list.slice(0, 25);
                    return list.filter(s => s.toLowerCase().includes(q)).slice(0, 25);
                },

                rememberCustomPejabat(nama, nip, jabatan) {
                    if (!nama || !nama.trim()) return;
                    const cleanNama = nama.trim();
                    const cleanNip = (nip || '').trim();
                    const cleanJabatan = (jabatan || '').trim();
                    try {
                        let custom = JSON.parse(localStorage.getItem('rsud_custom_pejabats') || '[]');
                        const idx = custom.findIndex(p => p.nama && p.nama.toLowerCase() === cleanNama.toLowerCase());
                        if (idx >= 0) {
                            custom[idx] = { nama: cleanNama, nip: cleanNip || custom[idx].nip, jabatan: cleanJabatan || custom[idx].jabatan };
                        } else {
                            custom.unshift({ nama: cleanNama, nip: cleanNip, jabatan: cleanJabatan });
                        }
                        localStorage.setItem('rsud_custom_pejabats', JSON.stringify(custom.slice(0, 50)));

                        if (!this.dbPejabats) this.dbPejabats = [];
                        const memIdx = this.dbPejabats.findIndex(p => p.nama && p.nama.toLowerCase() === cleanNama.toLowerCase());
                        if (memIdx >= 0) {
                            this.dbPejabats[memIdx] = { nama: cleanNama, nip: cleanNip || this.dbPejabats[memIdx].nip, jabatan: cleanJabatan || this.dbPejabats[memIdx].jabatan };
                        } else {
                            this.dbPejabats.unshift({ nama: cleanNama, nip: cleanNip, jabatan: cleanJabatan });
                        }
                    } catch (e) {}
                },

                get availablePejabatAsalList() {
                    let localSaved = [];
                    try {
                        localSaved = JSON.parse(localStorage.getItem('rsud_custom_pejabats') || '[]');
                    } catch (e) {}

                    const defaults = [
                        { nama: 'BUDI HARTONO, S.Sos', nip: '19760229 200801 1 010', jabatan: 'Pengurus Barang Pengguna' },
                        { nama: 'dr. YUS PRIYATNA ADISIWIBOWO, Sp.P', nip: '19760814 200212 1 005', jabatan: 'Direktur RSUD dr. H. Koesnadi' }
                    ];

                    const combined = [...localSaved, ...(this.dbPejabats || []), ...defaults];
                    const seen = new Set();
                    const list = [];
                    for (const p of combined) {
                        if (!p || !p.nama) continue;
                        const key = p.nama.trim().toLowerCase();
                        if (!seen.has(key)) {
                            seen.add(key);
                            list.push({
                                nama: p.nama.trim(),
                                nip: (p.nip || '').trim(),
                                jabatan: (p.jabatan || '').trim() || 'Pengurus Barang / Pejabat RSUD'
                            });
                        }
                    }
                    return list;
                },

                get filteredPejabatAsalList() {
                    const list = this.availablePejabatAsalList;
                    const q = (this.reklasPjAsalNama || '').toLowerCase().trim();
                    if (!q) return list;
                    return list.filter(p => 
                        (p.nama && p.nama.toLowerCase().includes(q)) ||
                        (p.nip && p.nip.toLowerCase().includes(q)) ||
                        (p.jabatan && p.jabatan.toLowerCase().includes(q))
                    );
                },

                get availablePejabatTujuanList() {
                    const skpd = this.reklasSkpdTujuan;
                    if (!skpd || !this.skpdDirectory || !this.skpdDirectory[skpd]) return [];
                    return this.skpdDirectory[skpd].pejabats || [];
                },

                get filteredPejabatTujuanList() {
                    const list = this.availablePejabatTujuanList;
                    const q = (this.reklasPejabatOpdTujuan || '').toLowerCase().trim();
                    if (!q) return list;
                    return list.filter(p => p.nama && p.nama.toLowerCase().includes(q));
                },

                selectSkpd(skpd) {
                    this.reklasSkpdTujuan = skpd;
                    this.isSkpdDropdownOpen = false;
                    if (this.skpdDirectory && this.skpdDirectory[skpd]) {
                        if (this.skpdDirectory[skpd].alamat) {
                            this.reklasAlamatInstansi = this.skpdDirectory[skpd].alamat;
                        }
                        const pejabats = this.skpdDirectory[skpd].pejabats || [];
                        if (pejabats.length === 1) {
                            this.selectPejabatTujuan(pejabats[0]);
                        }
                    }
                },

                selectPejabatTujuan(p) {
                    if (!p) return;
                    this.reklasPejabatOpdTujuan = p.nama || '';
                    this.reklasNipPejabatOpdTujuan = p.nip || '';
                    if (p.jabatan) this.reklasJabatanOpdTujuan = p.jabatan;
                    this.isPejabatTujuanDropdownOpen = false;
                    this.rememberCustomPejabat(p.nama, p.nip, p.jabatan);
                },

                selectPejabatAsal(p) {
                    if (!p) return;
                    this.reklasPjAsalNama = p.nama || '';
                    this.reklasPjAsalNip = p.nip || '';
                    this.reklasPjAsalJabatan = p.jabatan || '';
                    this.isPejabatAsalDropdownOpen = false;
                    this.rememberCustomPejabat(p.nama, p.nip, p.jabatan);
                },

                // ===== DIREKTORI INSTANSI & PEJABAT PENERIMA HIBAH =====
                get filteredInstansiHibahList() {
                    const q = (this.reklasPihakHibah || '').toLowerCase().trim();
                    const list = this.skpdList || [];
                    if (!q) return list.slice(0, 25);
                    return list.filter(s => s.toLowerCase().includes(q)).slice(0, 25);
                },

                get availablePejabatPenerimaHibahList() {
                    const instansi = this.reklasPihakHibah;
                    if (instansi && this.skpdDirectory && this.skpdDirectory[instansi]) {
                        const data = this.skpdDirectory[instansi];
                        if (data.pejabats && data.pejabats.length > 0) {
                            return data.pejabats;
                        }
                        if (data.pj_nama) {
                            return [{
                                nama: data.pj_nama,
                                nip: data.pj_nip || '',
                                jabatan: data.pj_jabatan || 'Pimpinan / Kepala Instansi'
                            }];
                        }
                    }
                    return [];
                },

                get filteredPejabatPenerimaHibahList() {
                    const list = this.availablePejabatPenerimaHibahList;
                    const q = (this.reklasPenerimaNama || '').toLowerCase().trim();
                    if (!q) return list;
                    return list.filter(p => 
                        (p.nama && p.nama.toLowerCase().includes(q)) ||
                        (p.nip && p.nip.toLowerCase().includes(q)) ||
                        (p.jabatan && p.jabatan.toLowerCase().includes(q))
                    );
                },

                selectInstansiHibah(instansi) {
                    this.reklasPihakHibah = instansi;
                    this.isInstansiHibahDropdownOpen = false;
                    if (this.skpdDirectory && this.skpdDirectory[instansi]) {
                        const data = this.skpdDirectory[instansi];
                        if (data.alamat) {
                            this.reklasPenerimaAlamat = data.alamat;
                        }
                        if (data.pejabats && data.pejabats.length > 0) {
                            this.selectPejabatPenerimaHibah(data.pejabats[0]);
                        } else if (data.pj_nama) {
                            this.selectPejabatPenerimaHibah({
                                nama: data.pj_nama,
                                nip: data.pj_nip || '',
                                jabatan: data.pj_jabatan || 'Pimpinan / Kepala Instansi'
                            });
                        }
                    }
                },

                selectPejabatPenerimaHibah(p) {
                    if (!p) return;
                    this.reklasPenerimaNama = p.nama || '';
                    this.reklasPenerimaNip = p.nip || '';
                    if (p.jabatan) this.reklasPenerimaJabatan = p.jabatan;
                    this.isPejabatHibahDropdownOpen = false;
                    this.rememberCustomPejabat(p.nama, p.nip, p.jabatan);
                },

                async handleDokumenFile(e) {
                    const file = e.target.files && e.target.files[0];
                    if (!file) return;

                    if (typeof window.prepareUploadDocument === 'function') {
                        const prep = await window.prepareUploadDocument(file, {
                            inputEl: e.target,
                            maxBytesAfter: 10 * 1024 * 1024,
                            onToast: (msg, t) => this.showToast(msg, t),
                        });
                        if (!prep.ok) {
                            this.selectedDokumenFile = null;
                            return;
                        }
                        this.selectedDokumenFile = prep.file;
                    } else {
                        if (file.size > 10 * 1024 * 1024) {
                            this.showToast('Ukuran file dokumen melebihi 10MB!', 'error');
                            e.target.value = '';
                            return;
                        }
                        this.selectedDokumenFile = file;
                    }
                },

                clearDokumenFile() {
                    this.selectedDokumenFile = null;
                    const el = document.getElementById('astap_reklas_dokumen_file_input');
                    if (el) el.value = '';
                    const elKor = document.getElementById('astap_reklas_koreksi_dokumen_file');
                    if (elKor) elKor.value = '';
                },

                isTanggalBastInvalid() {
                    if (!this.reklasTanggalBastMutasi) return false;
                    const today = new Date().toISOString().split('T')[0];
                    return this.reklasTanggalBastMutasi > today;
                },

                getReklasNarasiPreview() {
                    const it = this.selectedAstapReklas;
                    if (!it) return 'Pilih aset terlebih dahulu untuk melihat pratinjau narasi...';

                    const subRek = it.sub_rincian_objek || it.kode_barang || '';
                    const subNama = it.nama_barang || '';
                    const buktiStr = it.sp2d_nomor ? `(SP2D: ${it.sp2d_nomor})` : (it.bast_dokumen_nomor ? `(BAST: ${it.bast_dokumen_nomor})` : '');
                    const spacerTgl = it.sp2d_tanggal ? ` tgl ${it.sp2d_tanggal}` : '';

                    let narasi = '';
                    if (this.reklasJenis === 'extracom') {
                        const totalVal = this.getReklasExtracomTotal();
                        const valStr = 'Rp ' + Number(totalVal).toLocaleString('id-ID');
                        
                        let rincianBrgStr = '';
                        if (this.reklasExtracomItems && this.reklasExtracomItems.length > 1) {
                            const detailList = this.reklasExtracomItems.map((item, idx) => {
                                const nm = item.nama_barang || ('Barang #' + (idx + 1));
                                const qty = item.jumlah_volume || 1;
                                const sat = item.satuan || 'Unit';
                                const hrg = 'Rp ' + Number(item.harga_satuan || 0).toLocaleString('id-ID');
                                return `${nm} (${qty} ${sat} @ ${hrg})`;
                            }).join(', ');
                            rincianBrgStr = `berupa ${this.reklasExtracomItems.length} rincian barang: ${detailList}`;
                        } else {
                            const firstItem = (this.reklasExtracomItems && this.reklasExtracomItems[0]) || {};
                            const kdBrg = firstItem.kode_barang || it.kode_barang || '';
                            const nmBrg = firstItem.nama_barang || it.nama_barang || '';
                            const vol = (firstItem.jumlah_volume || it.jumlah_volume || 1) + ' ' + (firstItem.satuan || it.satuan || 'Unit');
                            rincianBrgStr = `berupa ${kdBrg} ${nmBrg} (${vol})`;
                        }

                        narasi = `Reklasifikasi dari rekening ${subRek} ${subNama} senilai ${valStr} ${buktiStr}${spacerTgl} pada RSUD dr.H.Koesnandi ke Extracompetable ${rincianBrgStr} karena sesuai dengan batas kapitalisasi Simda BMD 108.`;
                    } else if (this.reklasJenis === 'intracom') {
                        const totalVal = this.getReklasExtracomTotal();
                        const valStr = 'Rp ' + Number(totalVal).toLocaleString('id-ID');
                        const tujuanKib = this.reklasTujuanKib || 'KIB B';
                        
                        let rincianBrgStr = '';
                        if (this.reklasExtracomItems && this.reklasExtracomItems.length > 1) {
                            const detailList = this.reklasExtracomItems.map((item, idx) => {
                                const nm = item.nama_barang || ('Barang #' + (idx + 1));
                                const qty = item.jumlah_volume || 1;
                                const sat = item.satuan || 'Unit';
                                const hrg = 'Rp ' + Number(item.harga_satuan || 0).toLocaleString('id-ID');
                                return `${nm} (${qty} ${sat} @ ${hrg})`;
                            }).join(', ');
                            rincianBrgStr = `berupa ${this.reklasExtracomItems.length} rincian barang: ${detailList}`;
                        } else {
                            const firstItem = (this.reklasExtracomItems && this.reklasExtracomItems[0]) || {};
                            const kdBrg = firstItem.kode_barang || it.kode_barang || '';
                            const nmBrg = firstItem.nama_barang || it.nama_barang || '';
                            const vol = (firstItem.jumlah_volume || it.jumlah_volume || 1) + ' ' + (firstItem.satuan || it.satuan || 'Unit');
                            rincianBrgStr = `berupa ${kdBrg} ${nmBrg} (${vol})`;
                        }

                        narasi = `Kapitalisasi dan reklasifikasi dari kelompok Extracompetable ke Aset Tetap ${tujuanKib} rekening ${subRek} ${subNama} senilai ${valStr} ${buktiStr}${spacerTgl} pada RSUD dr.H.Koesnandi ${rincianBrgStr} karena nilai riil perolehan telah memenuhi syarat kapitalisasi aset tetap.`;
                    } else if (this.reklasJenis === 'kdp') {
                        const val = it.jumlah_realisasi || 'Rp 0';
                        const kdBrg = it.kode_barang || '';
                        const nmBrg = it.nama_barang || '';
                        const vol = (it.jumlah_volume || 1) + ' Unit';
                        const tujuan = this.reklasTujuanKib || 'KIB C';
                        narasi = `Kapitalisasi KDP selesai dari rekening ${subRek} ${subNama} senilai ${val} ${buktiStr}${spacerTgl} pada RSUD dr.H.Koesnandi ke ${tujuan} berupa ${kdBrg} ${nmBrg} (${vol}) karena pekerjaan fisik telah selesai 100% dan terbit BAST.`;
                    } else if (this.reklasJenis === 'pindah_kib') {
                        const val = it.jumlah_realisasi || 'Rp 0';
                        const vol = (it.jumlah_volume || 1) + ' Unit';
                        const tujuanKib = this.reklasTujuanKib || 'KIB Tujuan';
                        const kodeTarget = this.reklasSubSubRincianKode || this.reklasSubRincianKode || this.reklasTujuanKode;
                        const namaTarget = this.reklasSubSubRincianNama || this.reklasSubRincianNama || this.reklasTujuanNama;
                        let tujuanStr = ` ke kelompok ${tujuanKib}`;
                        if (kodeTarget) {
                            tujuanStr = ` ke rekening ${kodeTarget}` + (namaTarget ? ` (${namaTarget})` : '') + ` kelompok ${tujuanKib}`;
                        }
                        narasi = `Reklasifikasi dan koreksi rekening dari ${it.category || 'KIB Asal'} ${subRek} ${subNama} senilai ${val} ${buktiStr}${spacerTgl} pada RSUD dr.H.Koesnandi${tujuanStr} berupa ${it.kode_barang || ''} ${it.nama_barang || ''} (${vol}) karena penyesuaian klasifikasi wujud aset / kodefikasi Simda BMD 108.`;
                    } else if (this.reklasJenis === 'koreksi_nilai') {
                        const valAwal = it.jumlah_realisasi || ('Rp ' + Number(it.total_realisasi_num || 0).toLocaleString('id-ID'));
                        const selisihVal = 'Rp ' + Number(this.reklasNominalKoreksi || 0).toLocaleString('id-ID');
                        const valBaru = 'Rp ' + Number(this.getReklasNilaiBaru()).toLocaleString('id-ID');
                        const tipeStr = this.reklasTipeKoreksiNilai === 'kurang' ? 'pengurangan nilai buku sebesar' : 'penambahan nilai buku sebesar';
                        const cleanDoc = (this.reklasNoDokumenKoreksi || this.reklasNomorBa || '').trim();
                        let subLabel = 'Rekonsiliasi Internal RSUD';
                        let docPrefix = 'Dokumen Rekon';
                        if (this.reklasSubKoreksi === 'lkd') {
                            subLabel = 'Tindak Lanjut LHP BPK RI';
                            docPrefix = 'LHP BPK RI';
                        } else if (this.reklasSubKoreksi === 'manset') {
                            subLabel = 'Penyelarasan Bidang Aset BPKAD (Manset)';
                            docPrefix = 'BA Rekonsiliasi Manset';
                        }
                        const docStr = cleanDoc ? ` berdasarkan ${docPrefix} No. ${cleanDoc}` : ` berdasarkan ${subLabel}`;
                        narasi = `Koreksi nilai aset tetap (${subLabel}) pada ${subRek} ${subNama} semula ${valAwal} disesuaikan menjadi ${valBaru} (${tipeStr} ${selisihVal})${docStr}${spacerTgl} pada RSUD dr.H.Koesnandi.`;
                    } else if (this.reklasJenis === 'hibah') {
                        const val = it.jumlah_realisasi || ('Rp ' + Number(it.total_realisasi_num || 0).toLocaleString('id-ID'));
                        const vol = (it.jumlah_volume || 1) + ' Unit';
                        const noBast = (this.reklasNomorBastHibah || '').trim();
                        const pihak = (this.reklasPihakHibah || '').trim();
                        const bastStr = noBast ? ` berdasarkan BAST No. ${noBast}` : '';
                        const pihakStr = pihak ? ` kepada ${pihak}` : '';
                        narasi = `Reklasifikasi hibah keluar atas aset ${it.category || 'KIB B'} ${subRek} ${subNama} senilai ${val} berupa ${it.nama_barang || ''} (${vol})${pihakStr}${bastStr}${spacerTgl} pada RSUD dr.H.Koesnandi (Pengurangan Aset Tetap ke Baris 40 Hibah).`;
                    } else if (this.reklasJenis === 'mutasi_eksternal') {
                        const val = it.jumlah_realisasi || ('Rp ' + Number(it.total_realisasi_num || 0).toLocaleString('id-ID'));
                        const vol = (it.jumlah_volume || 1) + ' Unit';
                        const noBast = (this.reklasNomorBastMutasi || '').trim();
                        const skpd = (this.reklasSkpdTujuan || '').trim();
                        const bastStr = noBast ? ` berdasarkan BAST Mutasi No. ${noBast}` : '';
                        const skpdStr = skpd ? ` kepada ${skpd}` : '';
                        narasi = `Mutasi pengalihan aset keluar antar-OPD atas barang ${it.category || 'KIB B'} ${subRek} ${subNama} senilai ${val} berupa ${it.nama_barang || ''} (${vol})${skpdStr}${bastStr}${spacerTgl} dari RSUD dr.H.Koesnandi (Pengurangan Aset Tetap ke Baris 42 Koreksi Lain / Mutasi OPD).`;
                    } else {
                        const val = it.jumlah_realisasi || 'Rp 0';
                        const kdBrg = it.kode_barang || '';
                        const nmBrg = it.nama_barang || '';
                        const vol = (it.jumlah_volume || 1) + ' Unit';
                        const tujuanStr = this.reklasTujuanKode ? ` ke rekening ${this.reklasTujuanKode}` : ' ke rekening Simda BMD 108 yang sesuai';
                        narasi = `Koreksi kode rekening dari ${subRek} ${subNama} senilai ${val} ${buktiStr}${spacerTgl} pada RSUD dr.H.Koesnandi${tujuanStr} berupa ${kdBrg} ${nmBrg} (${vol}) untuk penyesuaian sub-rincian objek Simda BMD.`;
                    }

                    const alasanClean = (this.reklasAlasan || '').trim();
                    if (alasanClean) {
                        narasi += ` Catatan/Alasan Reklas: ${alasanClean}.`;
                    }
                    return narasi;
                },

                async submitReklas() {
                    if (!this.selectedAstapReklas) return;

                    // 1. Validasi Alasan Reklasifikasi WAJIB diisi untuk SEMUA jenis reklas
                    const alasanClean = (this.reklasAlasan || '').trim();
                    if (!alasanClean) {
                        this.showToast('Alasan kenapa melakukan reklasifikasi wajib diisi untuk semua jenis reklasifikasi!', 'error');
                        return;
                    }

                    // Proteksi Kemitraan Aktif: Hanya boleh antar-rekening 1.5.2 Kemitraan
                    if (this.isKemitraanAktif()) {
                        if (this.reklasJenis !== 'pindah_kib') {
                            this.showToast('Aset dalam status kemitraan aktif hanya diperbolehkan reklasifikasi Pindah Sub-Rekening 108 Kemitraan!', 'error');
                            return;
                        }
                        if (this.reklasTujuanKib !== 'KEMITRAAN') {
                            this.showToast('Status kemitraan masih aktif: kelompok tujuan wajib KEMITRAAN (Akun 1.5.2).', 'error');
                            return;
                        }
                        const targetKodeCheck = (this.reklasSubSubRincianKode || this.reklasSubRincianKode || this.reklasTujuanKode || '').trim();
                        if (targetKodeCheck && !targetKodeCheck.startsWith('1.5.2')) {
                            this.showToast('Kode rekening tujuan harus berada dalam kelompok Akun 1.5.2 Kemitraan Pihak Ketiga.', 'error');
                            return;
                        }
                    }

                    // Proteksi KDP (Konstruksi Dalam Pengerjaan / KIB F):
                    // KDP hanya boleh pindah ke Aset Lain-Lain (1.5.4 - KDP Dihentikan), Kapitalisasi KDP Selesai, atau Koreksi Nilai
                    if (this.isCurrentAstapKdp()) {
                        if (['hibah', 'mutasi_eksternal', 'extracom', 'intracom'].includes(this.reklasJenis)) {
                            this.showToast('Aset Konstruksi Dalam Pengerjaan (KDP / KIB F) belum berwujud barang jadi dan tidak dapat dihibahkan, dimutasi ke luar OPD, atau diekstrakomptabelkan.', 'error');
                            return;
                        }
                        if (this.reklasJenis === 'pindah_kib') {
                            if (!['ASET LAIN', 'ASET LAIN-LAIN', 'ASET LAINNYA'].includes((this.reklasTujuanKib || '').toUpperCase())) {
                                this.showToast('Aset KDP Dihentikan hanya dapat dipindahkan ke kelompok Aset Lain-Lain (1.5.4).', 'error');
                                return;
                            }
                            const targetKodeKdp = String(this.reklasSubSubRincianKode || this.reklasSubRincianKode || this.reklasTujuanKode || '').trim();
                            if (targetKodeKdp && !targetKodeKdp.startsWith('1.5.4')) {
                                this.showToast('Kode rekening tujuan untuk KDP Dihentikan wajib di bawah Akun 1.5.4 (Aset Lain-Lain).', 'error');
                                return;
                            }
                        }
                    }

                    // Proteksi Barang Ekstrakomptabel pada Pindah KIB / Koreksi Rekening
                    if (this.reklasJenis === 'pindah_kib' && this.isCurrentAstapExtracom()) {
                        if (!this.isExtracomAllowedTujuanKib(this.reklasTujuanKib)) {
                            this.showToast('Barang berstatus Ekstrakomptabel hanya dapat dipindah ke Peralatan & Mesin (KIB B), Aset Tetap Lainnya (KIB E), Kemitraan Pihak Ketiga (1.5.2), atau Aset Lain-Lain (1.5.4).', 'error');
                            return;
                        }
                        const targetKodeExtracom = String(this.reklasSubSubRincianKode || this.reklasSubRincianKode || this.reklasTujuanKode || '').trim();
                        const allowedExtracomPrefixes = ['1.3.2', '1.3.5', '1.5.2', '1.5.4'];
                        if (targetKodeExtracom && !allowedExtracomPrefixes.some(p => targetKodeExtracom.startsWith(p))) {
                            this.showToast('Kode rekening tujuan untuk barang Ekstrakomptabel wajib termasuk kelompok Mesin (1.3.2), Aset Tetap Lainnya (1.3.5), Kemitraan (1.5.2), atau Aset Lain-Lain (1.5.4).', 'error');
                            return;
                        }
                    }

                    // Validasi Ekstrakomptabel vs Intrakomptabel
                    if (this.reklasJenis === 'extracom') {
                        if (!this.reklasExtracomItems || this.reklasExtracomItems.length === 0) {
                            this.showToast('Minimal harus ada 1 rincian barang untuk Ekstrakomtable.', 'error');
                            return;
                        }

                        for (let i = 0; i < this.reklasExtracomItems.length; i++) {
                            const rItem = this.reklasExtracomItems[i];
                            const vol = parseInt(rItem.jumlah_volume !== undefined && rItem.jumlah_volume !== null && rItem.jumlah_volume !== '' ? rItem.jumlah_volume : 1) || 0;
                            const hrg = parseFloat(rItem.harga_satuan) || 0;
                            const nm = (rItem.nama_barang || '').trim() || ('Barang #' + (i + 1));
                            if (vol < 1) {
                                this.showToast(`Volume / Jumlah unit untuk "${nm}" minimal bernilai 1!`, 'error');
                                return;
                            }
                            if (hrg <= 0) {
                                this.showToast(`Harga satuan untuk "${nm}" harus lebih dari Rp 0!`, 'error');
                                return;
                            }
                            if (hrg > 300000) {
                                this.showToast(`Harga satuan untuk "${nm}" (Rp ${Number(hrg).toLocaleString('id-ID')}) melebihi batas nilai Ekstrakomtable (Maksimal Rp 300.000)!`, 'error');
                                return;
                            }
                        }
                    } else if (this.reklasJenis === 'intracom') {
                        if (!this.reklasExtracomItems || this.reklasExtracomItems.length === 0) {
                            this.showToast('Minimal harus ada 1 rincian barang untuk Intrakomtable.', 'error');
                            return;
                        }

                        for (let i = 0; i < this.reklasExtracomItems.length; i++) {
                            const rItem = this.reklasExtracomItems[i];
                            const vol = parseInt(rItem.jumlah_volume !== undefined && rItem.jumlah_volume !== null && rItem.jumlah_volume !== '' ? rItem.jumlah_volume : 1) || 0;
                            const hrg = parseFloat(rItem.harga_satuan) || 0;
                            const nm = (rItem.nama_barang || '').trim() || ('Barang #' + (i + 1));
                            if (vol < 1) {
                                this.showToast(`Volume / Jumlah unit untuk "${nm}" minimal bernilai 1!`, 'error');
                                return;
                            }
                            if (hrg <= 300000) {
                                this.showToast(`Harga satuan untuk "${nm}" (Rp ${Number(hrg).toLocaleString('id-ID')}) belum memenuhi syarat nilai Intrakomtable (Wajib > Rp 300.000)!`, 'error');
                                return;
                            }
                        }
                    } else if (this.reklasJenis === 'koreksi_nilai') {
                        const nom = parseFloat(this.reklasNominalKoreksi) || 0;
                        const it = this.selectedAstapReklas;
                        const baseVal = parseFloat(it.total_realisasi_num || it.total_realisasi || it.harga_satuan || 0);

                        if (nom <= 0) {
                            this.showToast('Nilai realisasi baru sama dengan nilai semula (selisih Rp 0). Tidak ada perubahan nominal untuk disimpan!', 'error');
                            return;
                        }

                        if (this.reklasTipeKoreksiNilai === 'kurang' && nom >= baseVal && baseVal > 0) {
                            this.showToast('Nominal pengurangan nilai tidak boleh melebihi atau sama dengan total nilai barang saat ini!', 'error');
                            return;
                        }

                        if (this.reklasSubKoreksi === 'lkd' || this.reklasSubKoreksi === 'manset') {
                            const noDok = (this.reklasNoDokumenKoreksi || '').trim();
                            if (!noDok) {
                                const docLabel = (this.reklasSubKoreksi === 'lkd') ? 'Nomor LHP BPK RI / Rekomendasi' : 'Nomor BA Rekonsiliasi Manset BPKAD';
                                this.showToast(`${docLabel} wajib diisi sebagai dasar hukum penyesuaian nilai!`, 'warning');
                                return;
                            }
                            if (!this.reklasDokumenTglKoreksi) {
                                this.showToast('Tanggal Dokumen Dasar Koreksi wajib dipilih!', 'warning');
                                return;
                            }
                        }
                    } else if (this.reklasJenis === 'hibah') {
                        if (!this.reklasNomorBastHibah || !this.reklasNomorBastHibah.trim()) {
                            this.showToast('Nomor Dokumen BAST Hibah wajib diisi!', 'warning');
                            return;
                        }
                        if (!this.reklasTanggalBastHibah) {
                            this.showToast('Tanggal Dokumen BAST Hibah wajib dipilih!', 'warning');
                            return;
                        }
                        if (!this.reklasPihakHibah || !this.reklasPihakHibah.trim()) {
                            this.showToast('Instansi / Pihak Penerima Hibah wajib diisi!', 'warning');
                            return;
                        }
                        if (!this.reklasPenerimaNama || !this.reklasPenerimaNama.trim()) {
                            this.showToast('Nama Pejabat / Perwakilan Penerima Hibah wajib diisi!', 'warning');
                            return;
                        }
                        if (!this.reklasPenerimaJabatan || !this.reklasPenerimaJabatan.trim()) {
                            this.showToast('Jabatan Pejabat Penerima Hibah wajib diisi!', 'warning');
                            return;
                        }
                        if (!this.reklasPenerimaAlamat || !this.reklasPenerimaAlamat.trim()) {
                            this.showToast('Alamat Kantor / Domisili Penerima Hibah wajib diisi!', 'warning');
                            return;
                        }
                    } else if (this.reklasJenis === 'mutasi_eksternal') {
                        if (!this.reklasSkpdTujuan || !this.reklasSkpdTujuan.trim()) {
                            this.showToast('SKPD / Dinas Penerima Mutasi wajib diisi!', 'warning');
                            return;
                        }
                        const hasRealRegs = (this.selectedAstapReklas?.registers && this.selectedAstapReklas.registers.length > 0);
                        if (hasRealRegs && (!this.reklasSelectedNibarIds || this.reklasSelectedNibarIds.length === 0)) {
                            this.showToast('Pilih minimal 1 unit register NIBAR yang akan dimutasikan!', 'warning');
                            return;
                        }
                        if (!this.reklasNomorBastMutasi || !this.reklasNomorBastMutasi.trim()) {
                            this.showToast('Nomor BAST Mutasi Antar-OPD wajib diisi!', 'warning');
                            return;
                        }
                        if (!this.reklasTanggalBastMutasi) {
                            this.showToast('Tanggal BAST Mutasi Antar-OPD wajib dipilih!', 'warning');
                            return;
                        }
                        if (this.isTanggalBastInvalid()) {
                            this.showToast('Tanggal BAST tidak boleh melebihi tanggal hari ini!', 'error');
                            return;
                        }
                    }

                    // Validasi form Kemitraan Pihak Ketiga (Wajib ada Nama Mitra, Pejabat, Nomor PKS, Tanggal PKS, Tanggal Mulai & Tanggal Berakhir)
                    if (this.reklasTujuanKib === 'KEMITRAAN') {
                        const mitraNama = (this.reklasSpekBaru?.kemitraan_mitra || '').trim();
                        if (!mitraNama) {
                            this.showToast('Nama Perusahaan Mitra / Rekanan wajib diisi!', 'warning');
                            return;
                        }
                        const pimpinan = (this.reklasSpekBaru?.kemitraan_pimpinan || '').trim();
                        if (!pimpinan) {
                            this.showToast('Pejabat Mitra / Direktur Rekanan wajib diisi!', 'warning');
                            return;
                        }
                        const pksNo = (this.reklasSpekBaru?.kemitraan_perjanjian_no || '').trim();
                        if (!pksNo) {
                            this.showToast('Nomor Dokumen Perjanjian (PKS / MoU) wajib diisi!', 'warning');
                            return;
                        }
                        const pksTgl = (this.reklasSpekBaru?.kemitraan_tanggal_pks || '').trim();
                        if (!pksTgl) {
                            this.showToast('Tanggal Penandatanganan PKS wajib dipilih!', 'warning');
                            return;
                        }
                        const tglMulai = (this.reklasSpekBaru?.kemitraan_tanggal_mulai || '').trim();
                        if (!tglMulai) {
                            this.showToast('Tanggal Mulai Berlaku Konsesi wajib dipilih!', 'warning');
                            return;
                        }
                        const tglSelesai = (this.reklasSpekBaru?.kemitraan_tanggal_selesai || '').trim();
                        if (!tglSelesai) {
                            this.showToast('Tanggal Berakhir Konsesi wajib dipilih!', 'warning');
                            return;
                        }
                        if (new Date(tglSelesai) < new Date(tglMulai)) {
                            this.showToast('Tanggal Berakhir Konsesi tidak boleh mendahului Tanggal Mulai!', 'warning');
                            return;
                        }
                    }

                    this.syncCurrentSpekToActiveItem();
                    this.isSubmittingReklas = true;
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

                    try {
                        const it = this.selectedAstapReklas;

                        if (this.reklasJenis === 'mutasi_eksternal' && this.isCurrentAstapMutasiKeluarFull()) {
                            this.showToast('Aset ini sudah dimutasi keluar ke OPD lain dan tidak dapat dimutasi lagi.', 'error');
                            return;
                        }

                        const tgl = this.reklasTanggal || new Date().toISOString().split('T')[0];
                        const dateObj = new Date(tgl);
                        const month = dateObj.getMonth() + 1;
                        const tw = Math.ceil(month / 3);
                        const thn = dateObj.getFullYear() || it.tahun_perolehan || new Date().getFullYear();

                        let jenisReklasDb = 'KOREKSI_REKENING';
                        if (this.reklasJenis === 'extracom') jenisReklasDb = 'EKSTRAKOMPTABEL';
                        else if (this.reklasJenis === 'intracom') jenisReklasDb = 'KAPITALISASI_INTRAKOM';
                        else if (this.reklasJenis === 'kdp') jenisReklasDb = 'KDP_TO_DEFINITIF';
                        else if (this.reklasJenis === 'pindah_kib') jenisReklasDb = 'KOREKSI_REKENING';
                        else if (this.reklasJenis === 'koreksi_nilai') jenisReklasDb = 'KOREKSI_LAIN';
                        else if (this.reklasJenis === 'hibah') jenisReklasDb = 'HIBAH_KELUAR';
                        else if (this.reklasJenis === 'mutasi_eksternal') jenisReklasDb = 'MUTASI_EKSTERNAL';

                        let asalKib = (it.category || 'KIB B');
                        let targetKib = this.reklasTujuanKib || 'KIB C';

                        if (this.reklasJenis === 'intracom') {
                            asalKib = 'EKSTRAKOMPTABEL';
                            targetKib = this.reklasTujuanKib || 'KIB B';
                        } else if (this.reklasJenis === 'extracom') {
                            targetKib = 'EKSTRAKOMPTABEL';
                        } else if (this.reklasJenis === 'kdp') {
                            asalKib = 'KIB F';
                            targetKib = (this.reklasTujuanKib === 'KIB D') ? 'KIB D' : 'KIB C';
                        } else if (this.reklasJenis === 'pindah_kib') {
                            asalKib = it.category || 'KIB B';
                            targetKib = this.reklasTujuanKib || asalKib;
                        } else if (this.reklasJenis === 'koreksi_nilai') {
                            asalKib = it.category || 'KIB B';
                            targetKib = asalKib;
                        } else if (this.reklasJenis === 'hibah') {
                            asalKib = it.category || 'KIB B';
                            targetKib = 'HIBAH';
                        } else if (this.reklasJenis === 'mutasi_eksternal') {
                            asalKib = it.category || 'KIB B';
                            targetKib = 'MUTASI_OPD';
                        }

                        const isPartial = this.isPartialReklas();
                        const selectedItems = this.getSelectedReklasItems();
                        const unselectedItems = this.getUnselectedReklasItems();
                        const selectedIndices = (this.reklasSpekBaruItems && this.reklasSpekBaruItems.length > 0)
                            ? this.reklasSpekBaruItems.map((item, idx) => item.is_selected !== false ? idx : null).filter(x => x !== null)
                            : [0];

                        if (this.reklasSpekBaruItems && this.reklasSpekBaruItems.length > 1 && selectedItems.length === 0) {
                            this.showToast('Pilih minimal 1 rincian barang yang akan dialihkan!', 'warning');
                            return;
                        }

                        let rawNilai = it.jumlah_realisasi_raw ?? it.total_realisasi_num ?? it.total_realisasi ?? it.harga_satuan ?? 0;
                        if (typeof rawNilai === 'string') {
                            rawNilai = parseFloat(rawNilai.replace(/[^0-9.-]/g, '')) || 0;
                        }

                        let nilaiReklas = (this.reklasJenis === 'extracom' || this.reklasJenis === 'intracom') 
                            ? this.getReklasExtracomTotal()
                            : (this.reklasJenis === 'koreksi_nilai' 
                                ? (parseFloat(this.reklasNominalKoreksi) || 0) 
                                : ((this.reklasJenis === 'mutasi_eksternal' || this.reklasJenis === 'hibah') 
                                    ? this.getReklasMutasiSelectedNilai() 
                                    : (isPartial ? this.getReklasSelectedNilai() : rawNilai)));

                        const targetKode = (this.reklasSubSubRincianKode || this.reklasSubRincianKode || this.reklasTujuanKode || '').trim() || null;
                        const targetNama = (this.reklasSubSubRincianNama || this.reklasSubRincianNama || this.reklasTujuanNama || '').trim() || null;

                        let nomorBaFinal = (this.reklasNoDokumenKoreksi || this.reklasNomorBa || '').trim() || null;
                        if (this.reklasJenis === 'hibah') {
                            nomorBaFinal = (this.reklasNomorBastHibah || '').trim() || nomorBaFinal;
                        } else if (this.reklasJenis === 'mutasi_eksternal') {
                            nomorBaFinal = (this.reklasNomorBastMutasi || '').trim() || nomorBaFinal;
                        }

                        const payload = {
                            astap_id: it.id,
                            jenis_reklas: jenisReklasDb,
                            is_partial_reklas: isPartial,
                            selected_indices: isPartial ? selectedIndices : null,
                            selected_items: isPartial ? selectedItems : null,
                            unselected_items: isPartial ? unselectedItems : null,
                            tipe_koreksi: this.reklasTipeKoreksiNilai,
                            sub_koreksi: (this.reklasJenis === 'koreksi_nilai') ? this.reklasSubKoreksi : null,
                            asal_kib: asalKib,
                            tujuan_kib: targetKib,
                            tujuan_kode: targetKode,
                            tujuan_nama: targetNama,
                            kode_108: targetKode,
                            nilai_reklas: nilaiReklas,
                            tanggal_reklas: tgl,
                            triwulan: tw,
                            tahun: thn,
                            nomor_ba_reklas: nomorBaFinal,
                            alasan_reklas: (this.reklasAlasan || '').trim() || null,
                            pihak_hibah: (this.reklasJenis === 'hibah') ? this.reklasPihakHibah : null,
                            penerima_nama: (this.reklasJenis === 'hibah') ? this.reklasPenerimaNama : null,
                            penerima_jabatan: (this.reklasJenis === 'hibah') ? this.reklasPenerimaJabatan : null,
                            penerima_nip: (this.reklasJenis === 'hibah') ? this.reklasPenerimaNip : null,
                            skpd_tujuan: (this.reklasJenis === 'mutasi_eksternal') ? this.reklasSkpdTujuan : null,
                            pejabat_opd_tujuan: (this.reklasJenis === 'mutasi_eksternal') ? this.reklasPejabatOpdTujuan : ((this.reklasJenis === 'hibah') ? this.reklasPenerimaNama : null),
                            nip_pejabat_opd_tujuan: (this.reklasJenis === 'mutasi_eksternal') ? this.reklasNipPejabatOpdTujuan : ((this.reklasJenis === 'hibah') ? this.reklasPenerimaNip : null),
                            jabatan_opd_tujuan: (this.reklasJenis === 'mutasi_eksternal') ? this.reklasJabatanOpdTujuan : ((this.reklasJenis === 'hibah') ? this.reklasPenerimaJabatan : null),
                            pj_asal_nama: (this.reklasJenis === 'mutasi_eksternal' || this.reklasJenis === 'hibah') ? (this.reklasPjAsalNama || 'BUDI HARTONO, S.Sos') : null,
                            pj_asal_nip: (this.reklasJenis === 'mutasi_eksternal' || this.reklasJenis === 'hibah') ? (this.reklasPjAsalNip || '19760229 200801 1 010') : null,
                            pj_asal_jabatan: (this.reklasJenis === 'mutasi_eksternal' || this.reklasJenis === 'hibah') ? (this.reklasPjAsalJabatan || 'Pengurus Barang Pengguna') : null,
                            alamat_instansi: (this.reklasJenis === 'hibah') ? this.reklasPenerimaAlamat : ((this.reklasJenis === 'mutasi_eksternal') ? this.reklasAlamatInstansi : null),
                            nomor_sk_dasar: (this.reklasJenis === 'mutasi_eksternal') ? this.reklasNomorSkDasar : null,
                            tanggal_bast: (this.reklasJenis === 'hibah') ? this.reklasTanggalBastHibah : ((this.reklasJenis === 'mutasi_eksternal') ? this.reklasTanggalBastMutasi : null),
                            tanggal_dokumen_koreksi: (this.reklasJenis === 'koreksi_nilai') ? this.reklasDokumenTglKoreksi : null,
                            selected_register_ids: ((this.reklasJenis === 'mutasi_eksternal' || this.reklasJenis === 'hibah') && (this.selectedAstapReklas?.registers && this.selectedAstapReklas.registers.length > 0)) ? this.reklasSelectedNibarIds : null,
                            register_kondisi_map: (this.reklasJenis === 'mutasi_eksternal' || this.reklasJenis === 'hibah') ? this.reklasRegisterKondisiMap : null,
                            keterangan: this.getReklasNarasiPreview(),
                            progres_persen: (this.reklasJenis === 'kdp') ? 100 : undefined,
                            jumlah_anggaran: (this.reklasJenis === 'koreksi_nilai') ? (this.isReklasBelanjaModal() ? this.reklasNilaiAnggaran : null) : (parseFloat(it.jumlah_anggaran) || null),
                            reklas_items: (this.reklasJenis === 'extracom' || this.reklasJenis === 'intracom' || this.reklasJenis === 'koreksi_nilai') ? (Array.isArray(this.reklasExtracomItems) ? this.reklasExtracomItems : []) : null,
                            spesifikasi_baru: (this.reklasJenis === 'pindah_kib' || this.reklasJenis === 'kdp') 
                                ? Object.assign({}, this.reklasSpekBaru, {
                                    progres_persen: (this.reklasJenis === 'kdp') ? 100 : (this.reklasSpekBaru.progres_persen || undefined),
                                    kdp_progres_persen: (this.reklasJenis === 'kdp') ? 100 : undefined,
                                    progres_fisik: (this.reklasJenis === 'kdp') ? '100%' : undefined,
                                    items: isPartial
                                        ? selectedItems
                                        : ((this.reklasSpekBaruItems && this.reklasSpekBaruItems.length > 0) ? this.reklasSpekBaruItems : [this.reklasSpekBaru])
                                }) 
                                : null,
                        };

                        let bodyData;
                        let headers = {
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                        };

                        if (this.selectedDokumenFile) {
                            const fd = new FormData();
                            for (const key in payload) {
                                if (payload[key] === null || payload[key] === undefined) continue;
                                if (typeof payload[key] === 'object') {
                                    fd.append(key, JSON.stringify(payload[key]));
                                } else {
                                    fd.append(key, payload[key]);
                                }
                            }
                            fd.append('dokumen_file', this.selectedDokumenFile);
                            bodyData = fd;
                        } else {
                            headers['Content-Type'] = 'application/json';
                            bodyData = JSON.stringify(payload);
                        }

                        const res = await fetch('{{ route("master.reklasifikasi.store") }}', {
                            method: 'POST',
                            headers: headers,
                            body: bodyData,
                        });

                        const resJson = await res.json();

                        if (!res.ok || !resJson.success) {
                            let errMsg = resJson.message || 'Gagal mencatat reklasifikasi.';
                            if (resJson.errors && typeof resJson.errors === 'object') {
                                const firstErr = Object.values(resJson.errors).flat()[0];
                                if (firstErr) errMsg = firstErr;
                            }
                            this.showToast(errMsg, 'error');
                            return;
                        }

                        if (resJson.success) {
                            it.is_reklas = true;
                            it.jenis_reklas = jenisReklasDb;

                            // Jika mutasi eksternal atau hibah keluar: cek apakah transfer penuh (100%) atau parsial
                            if (this.reklasJenis === 'mutasi_eksternal' || this.reklasJenis === 'hibah') {
                                if (this.reklasPjAsalNama) {
                                    this.rememberCustomPejabat(this.reklasPjAsalNama, this.reklasPjAsalNip, this.reklasPjAsalJabatan);
                                }
                                if (this.reklasJenis === 'mutasi_eksternal' && this.reklasPejabatOpdTujuan) {
                                    this.rememberCustomPejabat(this.reklasPejabatOpdTujuan, this.reklasNipPejabatOpdTujuan, this.reklasJabatanOpdTujuan);
                                }

                                const isFull = (resJson.is_full_transfer !== undefined)
                                    ? resJson.is_full_transfer
                                    : (this.getReklasMutasiRemainingVolume() <= 0);

                                const statusTarget = (this.reklasJenis === 'hibah') ? 'Dihibahkan' : 'Mutasi Keluar OPD';
                                const ruangTarget = (this.reklasJenis === 'hibah') 
                                    ? ('Dihibahkan: ' + (this.reklasPihakHibah || 'Pihak Luar'))
                                    : (this.reklasSkpdTujuan || 'OPD Luar');

                                if (it.registers && Array.isArray(it.registers)) {
                                    it.registers.forEach(r => {
                                        if (isFull || this.isNibarSelected(r.id)) {
                                            r.status = statusTarget;
                                            r.ruang_pemegang = ruangTarget;
                                            if (this.reklasJenis === 'mutasi_eksternal') {
                                                r.opd_tujuan = this.reklasSkpdTujuan || 'OPD Luar';
                                            }
                                        }
                                    });
                                }

                                if (this.reklasJenis === 'mutasi_eksternal') {
                                    it.is_mutasi_keluar_full = isFull;
                                    it.is_mutasi_keluar_partial = !isFull;
                                    it.jenis_reklas = 'MUTASI_EKSTERNAL';
                                    it.opd_tujuan = this.reklasSkpdTujuan;
                                    it.active_regs_count = isFull ? 0 : Math.max(0, (it.active_regs_count || (it.registers ? it.registers.length : 1)) - this.reklasSelectedNibarIds.length);
                                    it.mutasi_keluar_count = isFull ? (it.jumlah_volume || 1) : ((it.mutasi_keluar_count || 0) + this.reklasSelectedNibarIds.length);
                                    if (resJson.mutasi_keluar) {
                                        it.mutasi_keluar = resJson.mutasi_keluar;
                                    }
                                } else {
                                    if (isFull) {
                                        it.jenis_reklas = 'HIBAH_KELUAR';
                                        it.kondisi = 'Dihibahkan';
                                    }
                                    it.active_regs_count = isFull ? 0 : Math.max(0, (it.active_regs_count || (it.registers ? it.registers.length : 1)) - this.reklasSelectedNibarIds.length);
                                }

                                const idxInList = this.astaps.findIndex(a => a.id === it.id);
                                if (idxInList !== -1) {
                                    if (this.reklasJenis === 'mutasi_eksternal') {
                                        Object.assign(this.astaps[idxInList], {
                                            is_mutasi_keluar_full: isFull,
                                            is_mutasi_keluar_partial: !isFull,
                                            jenis_reklas: 'MUTASI_EKSTERNAL',
                                            opd_tujuan: it.opd_tujuan,
                                            active_regs_count: it.active_regs_count,
                                            mutasi_keluar_count: it.mutasi_keluar_count,
                                            mutasi_keluar: it.mutasi_keluar
                                        });
                                    } else {
                                        Object.assign(this.astaps[idxInList], {
                                            jenis_reklas: isFull ? 'HIBAH_KELUAR' : it.jenis_reklas,
                                            kondisi: isFull ? 'Dihibahkan' : it.kondisi,
                                            active_regs_count: it.active_regs_count
                                        });
                                    }
                                }
                                this.showReklasModal = false;
                                this.showDetailModal = false;
                                this.selectedAstapDetail = null;
                                this.selectedAstapReklas = null;
                            } else {
                                // Jika ada data astap terbaru dikembalikan dari backend
                                if (resJson.astap) {
                                    it.total_realisasi = resJson.astap.total_realisasi;
                                    it.total_realisasi_num = resJson.astap.total_realisasi_num;
                                    it.jumlah_realisasi = resJson.astap.total_realisasi;
                                    it.jumlah_anggaran = resJson.astap.jumlah_anggaran ?? it.jumlah_anggaran;
                                    it.jumlah_volume = resJson.astap.jumlah_volume;
                                    it.harga_satuan = resJson.astap.harga_satuan;
                                    it.is_extracomtable = resJson.astap.is_extracomtable;
                                    it.category = resJson.astap.category;
                                    it.spesifikasi_json = resJson.astap.spesifikasi_json;

                                    // Update juga di array astaps jika matching id
                                    const idxInList = this.astaps.findIndex(a => a.id === it.id);
                                    if (idxInList !== -1) {
                                        Object.assign(this.astaps[idxInList], {
                                            total_realisasi: resJson.astap.total_realisasi,
                                            total_realisasi_num: resJson.astap.total_realisasi_num,
                                            jumlah_realisasi: resJson.astap.total_realisasi,
                                            jumlah_anggaran: resJson.astap.jumlah_anggaran ?? this.astaps[idxInList].jumlah_anggaran,
                                            jumlah_volume: resJson.astap.jumlah_volume,
                                            harga_satuan: resJson.astap.harga_satuan,
                                            is_extracomtable: resJson.astap.is_extracomtable,
                                            category: resJson.astap.category,
                                            is_reklas: true,
                                            jenis_reklas: jenisReklasDb,
                                            spesifikasi_json: resJson.astap.spesifikasi_json,
                                        });
                                    }
                                }
                            }

                            const safeReload = (delay) => {
                                setTimeout(() => {
                                    if (this.reklasReturnToUrl) {
                                        window.location.href = this.reklasReturnToUrl;
                                        return;
                                    }
                                    const url = new URL(window.location.href);
                                    url.searchParams.delete('open_reklas');
                                    url.searchParams.delete('search');
                                    url.searchParams.delete('returnTo');
                                    window.location.href = url.pathname + (url.search ? url.search : '');
                                }, delay);
                            };

                            if (resJson.is_partial) {
                                this.showToast('Reklasifikasi Parsial berhasil! ' + (resJson.split_volume || 1) + ' unit berhasil dialihkan ke ' + (resJson.tujuan_kib || 'Kemitraan') + ' dan sisa ' + (resJson.remaining_volume || 1) + ' unit tetap di ' + (resJson.asal_kib || 'KIB Asal') + '.', 'success');
                                if (resJson.cetak_bast_url) {
                                    setTimeout(() => {
                                        window.open(resJson.cetak_bast_url, '_blank');
                                    }, 700);
                                }
                                safeReload(1400);
                            } else if (resJson.cetak_bast_mutasi_url) {
                                this.showToast('Mutasi keluar antar-OPD berhasil! Aset telah dialihkan ke Katalog Mutasi Eksternal Keluar.', 'success');
                                safeReload(1200);
                            } else if (resJson.cetak_bast_url) {
                                this.showToast('Reklasifikasi ke Kemitraan berhasil! Draf resmi BAST dibuka di tab baru.', 'success');
                                setTimeout(() => {
                                    window.open(resJson.cetak_bast_url, '_blank');
                                }, 700);
                                safeReload(1400);
                            } else {
                                this.showToast(resJson.message || 'Reklasifikasi aset berhasil dicatat!', 'success');
                                safeReload(1200);
                            }
                            this.showReklasModal = false;
                        } else {
                            this.showToast(resJson.message || 'Gagal mencatat reklasifikasi.', 'error');
                        }
                    } catch (err) {
                        this.showToast('Gagal memproses reklasifikasi: ' + err.message, 'error');
                    } finally {
                        this.isSubmittingReklas = false;
                    }
                },

                openResequenceModal() {
                    this.resequenceYear = this.tahunFilter !== 'all' ? this.tahunFilter : 'all';
                    this.resequenceCategory = this.categoryFilter !== 'all' ? this.categoryFilter : 'all';
                    this.showResequenceModal = true;
                },

                async submitResequence() {
                    this.isSubmittingResequence = true;
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    try {
                        const res = await fetch('{{ route('astap.resequence_nibar') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                tahun: this.resequenceYear,
                                category: this.resequenceCategory
                            })
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.showResequenceModal = false;
                            this.showToast(data.message, 'success');
                            setTimeout(() => { window.location.reload(); }, 1200);
                        } else {
                            this.showToast('Gagal: ' + (data.message || 'Terjadi kesalahan'), 'error');
                        }
                    } catch (err) {
                        this.showToast('Terjadi kendala saat merapikan NIBAR: ' + err.message, 'error');
                    } finally {
                        this.isSubmittingResequence = false;
                    }
                },

                resequenceSingleAstap(astap) {
                    if (!astap || !astap.id) return;
                    this.askConfirmation({
                        title: '🔄 Konfirmasi Rapikan NIBAR Barang Ini',
                        message: 'Sistem akan merapatkan nomor urut register (NIBAR) yang kosong khusus untuk aset yang BELUM DITEMPATKAN (di gudang).\n\n🔒 Aset yang SUDAH DITEMPATKAN di unit/ruangan TIDAK AKAN BERUBAH agar label stiker QR fisik di ruangan tidak tertukar.\n\n📦 Aset gudang setelahnya akan dimajukan untuk mengisi nomor yang kosong. Jika tidak ada aset gudang setelahnya, celah nomor dibiarkan dulu menunggu ada inputan baru dengan jenis & tahun yang sama atau sampai aset ruangan dikembalikan ke gudang.',
                        itemName: (astap.nama_barang || 'Barang') + ' (Tahun ' + (astap.tahun_perolehan || '2026') + ')',
                        type: 'warning',
                        btnText: '⚡ Ya, Rapikan NIBAR',
                        onConfirm: async () => {
                            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                            try {
                                const res = await fetch('{{ route('astap.resequence_nibar') }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': token,
                                        'Accept': 'application/json'
                                    },
                                    body: JSON.stringify({
                                        astap_id: astap.id
                                    })
                                });
                                const data = await res.json();
                                if (data.success) {
                                    this.showDetailModal = false;
                                    this.showToast(data.message, 'success');
                                    setTimeout(() => { window.location.reload(); }, 1200);
                                } else {
                                    this.showToast('Gagal: ' + (data.message || 'Terjadi kesalahan'), 'error');
                                }
                            } catch (err) {
                                this.showToast('Terjadi kendala saat merapikan NIBAR: ' + err.message, 'error');
                            }
                        }
                    });
                },

                openExportModal() {
                    this.exportSumberDana = 'belanja_modal';
                    this.exportFormatType = 'sipenerbang';
                    this.exportRekapSheet = 'all';
                    this.exportKemitraanSkema = 'all';
                    this.exportKemitraanCategory = 'all';
                    this.exportMutasiCategory = 'all';
                    this.exportYear = this.tahunFilter !== 'all' ? this.tahunFilter : (this.availableYears.length > 0 ? this.availableYears[0] : '2026');
                    this.exportTriwulan = this.triwulanFilter !== 'all' ? this.triwulanFilter : 'all';
                    this.exportCategory = this.categoryFilter !== 'all' ? this.categoryFilter : 'all';
                    this.showExportModal = true;
                },

                get availableYears() {
                    const yearsSet = new Set();
                    (this.astaps || []).forEach(item => {
                        const yr = parseInt(item.tahun_perolehan || (item.kemitraan && item.kemitraan.tahun));
                        if (!isNaN(yr)) yearsSet.add(yr);
                    });
                    // Pastikan tahun sekarang selalu ada jika data masih kosong
                    yearsSet.add(new Date().getFullYear());
                    return Array.from(yearsSet).sort((a, b) => b - a);
                },

                get exportFilteredCount() {
                    const sDana = this.exportSumberDana;
                    const fYear = this.exportYear;
                    const fTw = this.exportTriwulan;

                    const isTwMatch = (itemTw, targetTw) => {
                        if (targetTw === 'all') return true;
                        const targetKey = targetTw.replace(/[\s_]/g, '').toUpperCase();
                        const curTw = (itemTw || 'TWI').replace(/[\s_]/g, '').toUpperCase();
                        return (curTw === targetKey) ||
                               (targetKey === 'TWI' && curTw === 'TW1') || (targetKey === 'TW1' && curTw === 'TWI') ||
                               (targetKey === 'TWII' && curTw === 'TW2') || (targetKey === 'TW2' && curTw === 'TWII') ||
                               (targetKey === 'TWIII' && curTw === 'TW3') || (targetKey === 'TW3' && curTw === 'TWIII') ||
                               (targetKey === 'TWIV' && curTw === 'TW4') || (targetKey === 'TW4' && curTw === 'TWIV');
                    };

                    // KHUSUS LAMPIRAN EXTRACOM (Hanya Data ASTAP yang sudah di-reklas menjadi Extracom)
                    if (this.exportFormatType === 'lampiran_extracom') {
                        return (this.astaps || []).filter(item => {
                            const isReklasEx = !!item.has_reklas_extracom || (!!item.is_reklas && (item.jenis_reklas === 'EKSTRAKOMPTABEL' || item.tujuan_kib === 'EKSTRAKOMPTABEL'));
                            if (!isReklasEx) return false;
                            const exYear = item.reklas_extracom_tahun || item.tahun_perolehan;
                            const exTw = item.reklas_extracom_tw || item.triwulan;
                            const matchYear = fYear === 'all' || String(exYear) === String(fYear);
                            const matchTw = isTwMatch(exTw, fTw);
                            return matchYear && matchTw;
                        }).length;
                    }

                    // KHUSUS LAMPIRAN ASET TETAP & LAMPIRAN ATB (Prioritas di atas filter sumber dana)
                    if (['lampiran_aset_tetap', 'lampiran_atb'].includes(this.exportFormatType)) {
                        return (this.astaps || []).filter(item => {
                            const matchYear = fYear === 'all' || String(item.tahun_perolehan) === String(fYear);
                            const matchTw = isTwMatch(item.triwulan, fTw);
                            if (!matchYear || !matchTw) return false;

                            const isExtracom = this.isItemExtracom(item);
                            const kode = String(item.kode_barang || item.kode_108 || item.jenis_aset_kode || '').trim();
                            const catUp = String(item.category || '').toUpperCase().trim();
                            const isAtb = kode.startsWith('1.5.3') || catUp === 'ATB' || catUp.includes('TIDAK BERWUJUD');
                            const isAsetLain = kode.startsWith('1.5.4') || catUp === 'ASET LAIN' || catUp === 'ASET LAINNYA' || catUp === 'ASET LAIN-LAIN';

                            if (this.exportFormatType === 'lampiran_atb') {
                                return !isExtracom && isAtb;
                            }
                            return !isExtracom && !isAtb && !isAsetLain;
                        }).length;
                    }

                    // KHUSUS KEMITRAAN (Akun 1.5.2)
                    if (sDana === 'kemitraan') {
                        const fSkema = this.exportKemitraanSkema;
                        const fCat = this.exportKemitraanCategory;

                        return (this.astaps || []).filter(item => {
                            const isKemitraan = item.sumber_dana === 'kemitraan' || !!item.kemitraan;
                            if (!isKemitraan) return false;

                            const itemYear = (item.kemitraan && item.kemitraan.tahun) || item.tahun_perolehan;
                            const matchYear = fYear === 'all' || String(itemYear) === String(fYear);

                            const itemTw = (item.kemitraan && item.kemitraan.triwulan) || item.triwulan || 'TWI';
                            const matchTw = isTwMatch(itemTw, fTw);

                            let matchSkema = true;
                            if (fSkema !== 'all') {
                                const rawSkema = (item.kemitraan && item.kemitraan.skema_kemitraan) 
                                    || (item.spesifikasi_json && item.spesifikasi_json.skema_kemitraan) 
                                    || '';
                                matchSkema = normalizeSkemaKemitraan(rawSkema) === fSkema;
                            }

                            let matchCat = true;
                            if (fCat !== 'all' && fCat !== 'REKAP') {
                                const spec = (item.spesifikasi_json && typeof item.spesifikasi_json === 'object') ? item.spesifikasi_json : {};
                                const isItemExtracom = !!item.is_extracomtable || 
                                                       (item.category && item.category.toUpperCase() === 'EXTRACOM') || 
                                                       (spec && spec.is_extracomtable) ||
                                                       (Array.isArray(spec.mesin_items) && spec.mesin_items.some(m => !!m.is_extracom)) ||
                                                       (Array.isArray(spec.lainnya_items) && spec.lainnya_items.some(l => !!l.is_extracom));
                                if (fCat === 'EXTRACOM') {
                                    matchCat = isItemExtracom;
                                } else {
                                    if (isItemExtracom) {
                                        matchCat = false;
                                    } else {
                                        const itemCat = typeof resolveItemCategory === 'function' ? resolveItemCategory(item) : item.category;
                                        matchCat = (itemCat === fCat);
                                    }
                                }
                            }

                            return matchYear && matchTw && matchSkema && matchCat;
                        }).length;
                    }

                    // KHUSUS HIBAH
                    if (sDana === 'hibah') {
                        return (this.astaps || []).filter(item => {
                            if (item.sumber_dana !== 'hibah') return false;
                            const matchYear = fYear === 'all' || String(item.tahun_perolehan) === String(fYear);
                            return matchYear && isTwMatch(item.triwulan, fTw);
                        }).length;
                    }

                    // KHUSUS MUTASI MASUK / TRANSFER ANTAR-OPD
                    if (sDana === 'mutasi_eksternal' || sDana === 'pelimpahan' || sDana === 'mutasi' || sDana === 'pelimpahan_skpd' || sDana === 'mutasi_masuk') {
                        const fCat = this.exportMutasiCategory || 'all';
                        return (this.astaps || []).filter(item => {
                            const isMutasiMasuk = item.sumber_dana === 'mutasi_eksternal' || item.sumber_dana === 'pelimpahan' || item.sumber_dana === 'pelimpahan_skpd' || item.sumber_dana === 'mutasi_masuk' || item.sumber_dana_raw === 'mutasi_eksternal' || item.sumber_dana_raw === 'pelimpahan_skpd' || item.sumber_dana_raw === 'mutasi_masuk' || !!item.mutasi_asal;
                            if (!isMutasiMasuk) return false;
                            const matchYear = fYear === 'all' || String(item.tahun_perolehan) === String(fYear);
                            const matchTw = isTwMatch(item.triwulan, fTw);

                            let matchCat = true;
                            if (fCat !== 'all' && fCat !== 'REKAP') {
                                const spec = (item.spesifikasi_json && typeof item.spesifikasi_json === 'object') ? item.spesifikasi_json : {};
                                const isItemExtracom = !!item.is_extracomtable || 
                                                       (item.category && item.category.toUpperCase() === 'EXTRACOM') || 
                                                       (spec && spec.is_extracomtable) ||
                                                       (Array.isArray(spec.mesin_items) && spec.mesin_items.some(m => !!m.is_extracom)) ||
                                                       (Array.isArray(spec.lainnya_items) && spec.lainnya_items.some(l => !!l.is_extracom));
                                if (fCat === 'EXTRACOM') {
                                    matchCat = isItemExtracom;
                                } else {
                                    if (isItemExtracom) {
                                        matchCat = false;
                                    } else {
                                        const itemCat = typeof resolveItemCategory === 'function' ? resolveItemCategory(item) : item.category;
                                        matchCat = (itemCat === fCat);
                                    }
                                }
                            }

                            return matchYear && matchTw && matchCat;
                        }).length;
                    }

                    // KHUSUS BELANJA BARANG (OPERASIONAL / AKUN 5.1.02)
                    if (sDana === 'belanja_barang') {
                        const fCat = this.exportBarangCategory || 'all';
                        return (this.astaps || []).filter(item => {
                            const isBB = item.sumber_dana === 'belanja_barang' || item.sumber_dana === 'belanja_rekening' || item.sumber_dana_raw === 'belanja_barang';
                            if (!isBB) return false;
                            const matchYear = fYear === 'all' || String(item.tahun_perolehan) === String(fYear);
                            const matchTw = isTwMatch(item.triwulan, fTw);
                            if (!matchYear || !matchTw) return false;
                            if (fCat === 'all' || fCat === 'REKAP' || fCat === 'RINCIAN') return true;

                            let spec = item.spesifikasi_json;
                            if (typeof spec === 'string') {
                                try { spec = JSON.parse(spec); } catch (e) { spec = {}; }
                            }
                            const harga = parseFloat(item.harga_satuan) || 0;
                            const isItemExtracom = item.is_extracom || spec.is_extracom || (harga > 0 && harga <= 300000);
                            if (fCat === 'EXTRACOM') return isItemExtracom;
                            if (isItemExtracom) return false;

                            const kode108 = String(item.kode_barang || (item.jenisAstap ? item.jenisAstap.sub_sub_rincian_objek : '') || '');
                            if (fCat === 'KIB B') {
                                return kode108.startsWith('1.3.2') || (!kode108.startsWith('1.3.5') && !kode108.startsWith('1.5.3'));
                            }
                            if (fCat === 'KIB E') {
                                return kode108.startsWith('1.3.5');
                            }
                            return true;
                        }).length;
                    }

                    // KHUSUS BELANJA MODAL (Default)
                    const fCat = this.exportCategory;
                    const isRekap = this.exportFormatType === 'rekap_triwulan';

                    if (isRekap && this.exportRekapSheet === 'sheet2') {
                        const deletedItems = window.__simatDeletedAstaps || [];
                        return deletedItems.filter(item => {
                            if (typeof window.matchesPenguranganPeriod === 'function') {
                                return window.matchesPenguranganPeriod(item, fYear, fTw);
                            }
                            const matchYear = fYear === 'all' || (item.reduction_source ? String(item.deleted_year) === String(fYear) : (String(item.deleted_year) === String(fYear) || String(item.tahun_perolehan) === String(fYear)));
                            const itemTw = item.deleted_tw || item.triwulan || 'TWI';
                            return matchYear && isTwMatch(itemTw, fTw);
                        }).length;
                    }

                    if (isRekap && (this.exportRekapSheet === 'sheet5' || this.exportRekapSheet === 'sheet5_hibah')) {
                        return (this.astaps || []).filter(item => {
                            if (item.sumber_dana !== 'hibah') return false;
                            const matchYear = fYear === 'all' || String(item.tahun_perolehan) === String(fYear);
                            return matchYear && isTwMatch(item.triwulan, fTw);
                        }).length;
                    }

                    return (this.astaps || []).filter(item => {
                        // Khusus format SIPENERBANG hanya memproses Belanja Modal
                        if (!isRekap && item.sumber_dana && item.sumber_dana !== 'belanja_modal') {
                            return false;
                        }
                        const matchYear = fYear === 'all' || String(item.tahun_perolehan) === String(fYear);
                        const matchTw = isTwMatch(item.triwulan, fTw);

                        if (isRekap) {
                            if (this.exportRekapSheet === 'sheet1' && item.sumber_dana && item.sumber_dana !== 'belanja_modal') {
                                return false;
                            }
                            return matchYear && matchTw;
                        }
                        const itemCat = typeof resolveItemCategory === 'function' ? resolveItemCategory(item) : item.category;
                        const matchCat = (fCat === 'all' || fCat === 'REKAP') || (itemCat === fCat);
                        return matchYear && matchTw && matchCat;
                    }).length;
                },

                async submitExport() {
                    this.isSubmittingExport = true;
                    try {
                        if (this.exportFormatType === 'lampiran_extracom' || this.exportFormatType === 'lampiran_atb') {
                            const params = new URLSearchParams({
                                tahun: this.exportYear || 'all',
                                triwulan: this.exportTriwulan || 'all'
                            });
                            const isAtb = this.exportFormatType === 'lampiran_atb';
                            const exportUrl = (isAtb ? "{{ route('astap.export_lampiran_atb') }}" : "{{ route('astap.export_lampiran_extracom') }}") + "?" + params.toString();
                            const resp = await fetch(exportUrl, {
                                method: 'GET',
                                headers: { 'X-Requested-With': 'XMLHttpRequest' }
                            });
                            if (!resp.ok) {
                                throw new Error('Server gagal membuat file Excel (' + resp.status + ')');
                            }
                            const blob = await resp.blob();
                            const yearLabel = (this.exportYear === 'all' || !this.exportYear) ? new Date().getFullYear() : this.exportYear;
                            const twSlug = (this.exportTriwulan === 'all' || !this.exportTriwulan) ? 'Tahunan' : String(this.exportTriwulan).replace(/\s+/g, '');
                            const fallbackName = isAtb
                                ? ('Lampiran_ATB_' + twSlug + '-RSDK-' + yearLabel + '.xlsx')
                                : ('Lampiran_Extracom_RSUD-' + yearLabel + '_RSDK_' + yearLabel + '.xlsx');
                            const disposition = resp.headers.get('Content-Disposition') || '';
                            const fnMatch = disposition.match(/filename\*?=(?:UTF-8''|")?([^";\n]+)"?/i);
                            const fileName = fnMatch && fnMatch[1] ? decodeURIComponent(fnMatch[1].trim()) : fallbackName;

                            const blobUrl = window.URL.createObjectURL(blob);
                            const a = document.createElement('a');
                            a.href = blobUrl;
                            a.download = fileName;
                            document.body.appendChild(a);
                            a.click();
                            a.remove();
                            window.URL.revokeObjectURL(blobUrl);

                            this.isSubmittingExport = false;
                            this.showExportModal = false;
                            this.showToast('Berhasil mengekspor ' + fileName + '!', 'success');
                            return;
                        }

                        if (this.exportFormatType === 'lampiran_aset_tetap') {
                            this.isSubmittingExport = false;
                            this.showToast('Format lampiran ini sudah terdaftar di dropdown — struktur isi sheet Excel menyusul.', 'info');
                            return;
                        }

                        if (this.exportSumberDana === 'kemitraan') {
                            exportKemitraanToExcel({
                                year: this.exportYear,
                                triwulan: this.exportTriwulan,
                                skema: this.exportKemitraanSkema,
                                category: this.exportKemitraanCategory
                            });
                            setTimeout(() => {
                                this.isSubmittingExport = false;
                                this.showExportModal = false;
                                const catLabel = this.exportKemitraanCategory === 'all'
                                    ? 'Lengkap (7 Sheet: Rekap, KIB A-E & Extracom)'
                                    : (this.exportKemitraanCategory === 'REKAP' ? 'Rekapitulasi' : (this.exportKemitraanCategory === 'EXTRACOM' ? 'Extracom' : this.exportKemitraanCategory));
                                this.showToast('Berhasil mengekspor Laporan Aset Kemitraan ' + catLabel + ' (' + (this.exportTriwulan === 'all' ? 'Tahunan' : this.exportTriwulan) + ') ' + this.exportYear + '!', 'success');
                            }, 800);
                            return;
                        }

                        if (this.exportSumberDana === 'hibah') {
                            this.isSubmittingExport = false;
                            this.showExportModal = false;
                            window.location.href = "{{ route('master.hibah') }}";
                            return;
                        }

                        if (this.exportSumberDana === 'mutasi_eksternal' || this.exportSumberDana === 'pelimpahan' || this.exportSumberDana === 'mutasi') {
                            if (typeof exportMutasiEksternalToExcel === 'function') {
                                exportMutasiEksternalToExcel({
                                    direction: 'masuk',
                                    year: this.exportYear,
                                    triwulan: this.exportTriwulan,
                                    category: this.exportMutasiCategory || 'all'
                                });
                                setTimeout(() => {
                                    this.isSubmittingExport = false;
                                    this.showExportModal = false;
                                    const catLabel = (this.exportMutasiCategory || 'all') === 'all'
                                        ? 'Lengkap (7 Sheet: Rekap, KIB A-E & Extracom)'
                                        : (this.exportMutasiCategory === 'REKAP' ? 'Rekapitulasi' : (this.exportMutasiCategory === 'EXTRACOM' ? 'Extracom' : this.exportMutasiCategory));
                                    this.showToast('Berhasil mengekspor Laporan Mutasi Masuk ' + catLabel + ' (' + (this.exportTriwulan === 'all' ? 'Tahunan' : this.exportTriwulan) + ') ' + this.exportYear + '!', 'success');
                                }, 800);
                                return;
                            }
                            this.isSubmittingExport = false;
                            this.showExportModal = false;
                            window.location.href = "{{ route('mutasi.eksternal') }}";
                            return;
                        }

                        if (this.exportSumberDana === 'belanja_barang') {
                            if (typeof exportBelanjaBarangToExcel === 'function') {
                                exportBelanjaBarangToExcel({
                                    year: this.exportYear,
                                    triwulan: this.exportTriwulan,
                                    category: this.exportBarangCategory || 'all'
                                });
                                setTimeout(() => {
                                    this.isSubmittingExport = false;
                                    this.showExportModal = false;
                                    const catLabel = (this.exportBarangCategory || 'all') === 'all'
                                        ? 'Lengkap (5 Sheet: Rekap, Rincian, KIB B, Extracom & KIB E)'
                                        : (this.exportBarangCategory === 'REKAP' ? 'Rekapitulasi Faktur' : (this.exportBarangCategory === 'RINCIAN' ? 'Rincian Barang' : this.exportBarangCategory));
                                    this.showToast('Berhasil mengekspor Laporan Belanja Barang ' + catLabel + ' (' + (this.exportTriwulan === 'all' ? 'Tahunan' : this.exportTriwulan) + ') ' + this.exportYear + '!', 'success');
                                }, 800);
                                return;
                            }
                            this.isSubmittingExport = false;
                            this.showExportModal = false;
                            window.location.href = "{{ route('master.belanja_barang') }}";
                            return;
                        }

                        // Belanja Modal
                        if (this.exportFormatType === 'rekap_triwulan') {
                            await exportRekapTriwulanToExcel({
                                year: this.exportYear,
                                triwulan: this.exportTriwulan,
                                sheet: this.exportRekapSheet
                            });
                            setTimeout(() => {
                                this.isSubmittingExport = false;
                                this.showExportModal = false;
                                let sheetName = 'Paket Lengkap Rekapitulasi';
                                if (this.exportRekapSheet === 'sheet1') sheetName = 'Daftar AT ' + (this.exportTriwulan === 'all' ? 'Tahunan' : this.exportTriwulan);
                                else if (this.exportRekapSheet === 'sheet2') sheetName = 'Daftar Pengurangan AT RSDK';
                                else if (this.exportRekapSheet === 'sheet3') sheetName = 'Reklas RSDK';
                                else if (this.exportRekapSheet === 'sheet4') sheetName = 'RMB (excel) RSDK';
                                this.showToast('Berhasil mengekspor Laporan ' + sheetName + ' ' + (this.exportTriwulan === 'all' ? 'Tahunan' : this.exportTriwulan) + ' ' + this.exportYear + '!', 'success');
                            }, 800);
                        } else {
                            exportAstapToExcel({
                                year: this.exportYear,
                                triwulan: this.exportTriwulan,
                                category: this.exportCategory
                            });
                            setTimeout(() => {
                                this.isSubmittingExport = false;
                                this.showExportModal = false;
                                const catLabel = this.exportCategory === 'all'
                                    ? 'Lengkap (9 Sheet)'
                                    : (this.exportCategory === 'REKAP' ? 'Rekapitulasi Realisasi' : this.exportCategory);
                                this.showToast('Berhasil mengekspor Laporan ASTAP ' + catLabel + ' ' + (this.exportTriwulan === 'all' ? 'Tahunan' : this.exportTriwulan) + ' ' + this.exportYear + '!', 'success');
                            }, 800);
                        }
                    } catch (err) {
                        console.error('Error saat ekspor excel:', err);
                        this.isSubmittingExport = false;
                        if (typeof isExportingAstap !== 'undefined') isExportingAstap = false;
                        if (typeof isExportingRekapTriwulan !== 'undefined') isExportingRekapTriwulan = false;
                        if (typeof isExportingKemitraan !== 'undefined') isExportingKemitraan = false;
                        this.showToast('Gagal mengekspor file: ' + (err.message || 'Terjadi kesalahan sistem'), 'error');
                    }
                },

                downloadExcel() {
                    this.openExportModal();
                },
                searchQuery: '',
                categoryFilter: 'all',
                kondisiFilter: 'all',
                asalUsulFilter: 'all',
                sumberDanaFilter: 'all',
                tahunFilter: 'all',
                triwulanFilter: 'all',
                tutupBukuFilter: 'all',
                viewMode: 'catalog',
                showAddModal: false,
                showEditModal: false,
                showDetailModal: false,
                showQrModal: false,
                selectedAstap: null,
                selectedAstapDetail: null,
                selectedQrItem: null,
                qrDataUrl: '',
                isGeneratingQr: false,
                detailKondisiFilter: 'all',
                detailPenempatanFilter: 'all',
                detailSearchQuery: '',

                formatRupiah(val) {
                    const num = parseFloat(val) || 0;
                    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
                },

                get totalVolumeUnit() {
                    return (this.astaps || []).reduce((acc, item) => {
                        const vol = parseInt(item.volume_satuan) || 1;
                        return acc + vol;
                    }, 0);
                },

                get totalInvestasiRupiah() {
                    const total = (this.astaps || []).reduce((acc, item) => acc + (parseFloat(item.total_realisasi_num) || 0), 0);
                    if (total >= 1000000000) {
                        return 'Rp ' + (total / 1000000000).toFixed(2).replace('.', ',') + ' M';
                    } else if (total >= 1000000) {
                        return 'Rp ' + (total / 1000000).toFixed(2).replace('.', ',') + ' Juta';
                    }
                    return 'Rp ' + Math.round(total).toLocaleString('id-ID');
                },

                get kondisiBaikPercent() {
                    let totalReg = 0;
                    let baikReg = 0;
                    (this.astaps || []).forEach(item => {
                        if (item.registers && item.registers.length > 0) {
                            item.registers.forEach(r => {
                                totalReg++;
                                if (r.kondisi === 'Baik') baikReg++;
                            });
                        } else {
                            totalReg++;
                            if ((item.kondisi || 'Baik') === 'Baik') baikReg++;
                        }
                    });
                    if (totalReg === 0) return '100% (0 Reg)';
                    const pct = Math.round((baikReg / totalReg) * 100);
                    return pct + '% (' + baikReg + ' Reg)';
                },

                get totalLokasiCount() {
                    const lokasiSet = new Set();
                    (this.astaps || []).forEach(item => {
                        if (item.registers && item.registers.length > 0) {
                            item.registers.forEach(r => {
                                if (r.ruang_pemegang) lokasiSet.add(r.ruang_pemegang);
                            });
                        }
                    });
                    return lokasiSet.size > 0 ? (lokasiSet.size + ' Lokasi RSUD') : 'Gudang Aset';
                },
                
                // Multi-Step Form State
                currentStep: 1,
                totalSteps: 4,
                
                // Form Data Model
                formData: {
                    category: 'KIB A',
                    jenis_aset_kode: '1.3.1',
                    jenis_aset_nama: 'TANAH',
                    sub_rincian_kode: '1.3.1.01.01.01',
                    sub_rincian_nama: 'TANAH BANGUNAN PERUMAHAN/G.TEMPAT TINGGAL',
                    kode_barang: '1.3.1.01.01.01.001',
                    nama_barang: '',
                    volume_satuan: '1,5 Hektar (15.000 m²)',
                    
                    // Blok 1: Penganggaran & Akuntansi
                    program_kode: '0.00.01',
                    program_nama: 'Program Penunjang Urusan Pemerintah Daerah Kabupaten/Kota',
                    kegiatan_kode: '0.00.01.2.10',
                    kegiatan_nama: 'Peningkatan Pelayanan BLUD',
                    sub_kegiatan_kode: '0.00.01.2.10.0001',
                    sub_kegiatan_nama: 'Pelayanan dan Penunjang Pelayanan BLUD',
                    rekening_kode: '5.2.02.01.01.0001',
                    rekening_nama: 'Belanja Modal Tanah',
                    jumlah_anggaran: '',
                    jumlah_realisasi: '',
                    
                    // Blok 2: Dokumen Pembelian & Pengadaan
                    spk_nomor: '',
                    spk_tanggal: '',
                    surat_pesanan_nomor: '',
                    surat_pesanan_tanggal: '',
                    kwitansi_nomor: '',
                    kwitansi_tanggal: '',
                    faktur_nomor: '',
                    faktur_tanggal: '',
                    
                    // Blok 3: Spesifikasi Teknis
                    luas_tanah: '',
                    tahun_pengadaan: new Date().getFullYear(),
                    letak_lokasi: '',
                    hak_tanah: 'Hak Pakai',
                    sertifikat_nomor: '',
                    sertifikat_tanggal: '',
                    penggunaan: 'Bangunan Rumah Sakit & Fasilitas Kesehatan',
                    asal_usul: 'APBD Kabupaten',
                    harga_satuan: '',
                    kondisi: 'Baik',
                    keterangan: '',
                    
                    // Non-tanah extras
                    merk: '',
                    type: '',
                    ukuran: '',
                    bahan: '',
                    no_pabrik: ''
                },

                selectCategory(kib, kode, nama) {
                    this.formData.category = kib;
                    this.formData.jenis_aset_kode = kode;
                    this.formData.jenis_aset_nama = nama;
                },

                // Global Custom Confirmation Modal State
                showConfirmModal: false,
                confirmData: {
                    title: 'Konfirmasi Tindakan',
                    message: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
                    itemName: '',
                    itemDetails: null,
                    type: 'danger',
                    btnText: 'Ya, Lanjutkan',
                    assetWarning: null,
                    isBlocked: false,
                    actionUrl: null,
                    actionText: null,
                    onConfirm: null
                },

                askConfirmation({ title, message, itemName, itemDetails = null, type = 'danger', btnText, assetWarning = null, isBlocked = false, actionUrl = null, actionText = null, onConfirm }) {
                    this.confirmData = {
                        title: title || 'Konfirmasi Tindakan',
                        message: message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
                        itemName: itemName || '',
                        itemDetails: itemDetails,
                        type: type,
                        btnText: isBlocked ? null : (btnText || (type === 'danger' ? 'Pindahkan ke Tong Sampah' : (type === 'warning' ? 'Ya, Simpan Perubahan' : 'Ya, Tambahkan'))),
                        isBlocked: Boolean(isBlocked),
                        actionUrl: actionUrl,
                        actionText: actionText,
                        assetWarning: assetWarning,
                        onConfirm: onConfirm
                    };
                    this.showConfirmModal = true;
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

                executeConfirmedAction() {
                    if (typeof this.confirmData.onConfirm === 'function') {
                        this.confirmData.onConfirm();
                    }
                    this.showConfirmModal = false;
                },

                // Global Toast Notification State
                toast: {
                    show: false,
                    message: '',
                    type: 'success'
                },

                showToast(message, type = 'success') {
                    this.toast.message = String(message || '').replace(/^[\s✅✔️☑️✓✔⚠️❌🚫⛔ℹ️🗑️✏️🔑💾]+/, '').trim();
                    this.toast.type = type;
                    this.toast.show = true;
                    setTimeout(() => {
                        this.toast.show = false;
                    }, 4000);
                },

                formatTanggalIndo(dateStr) {
                    if (!dateStr || dateStr === '-') return '-';
                    if (String(dateStr).length === 4) return '01 Jan ' + dateStr;
                    try {
                        let str = String(dateStr).trim();
                        // Jika berformat DD/MM/YYYY (misal: 12/05/2026), ubah ke YYYY-MM-DD agar JS tidak salah membaca bulan/hari (US format)
                        if (str.includes('/')) {
                            const parts = str.split('/');
                            if (parts.length === 3) {
                                const day = parts[0].padStart(2, '0');
                                const month = parts[1].padStart(2, '0');
                                const year = parts[2];
                                str = `${year}-${month}-${day}`;
                            }
                        }
                        const d = new Date(str);
                        if (isNaN(d.getTime())) return String(dateStr);
                        return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                    } catch(e) {
                        return String(dateStr);
                    }
                },

                // Modal Delete (Sesuai Mutasi Eksternal)
                showDeleteModal: false,
                itemToDelete: null,
                isDeleting: false,
                deleteAlasan: '',

                // Modal SK Penghapusan Resmi BMD (Multi-Barang)
                showSkPenghapusanModal: false,
                skSearchQuery: '',
                skSelectedItems: [],
                skNomor: '',
                skTanggal: '',
                skAlasan: '',
                isSubmittingSkPenghapusan: false,

                get skFilteredAssets() {
                    const q = (this.skSearchQuery || '').trim().toLowerCase();
                    const list = Array.isArray(this.astaps) ? this.astaps : [];
                    const filtered = q === ''
                        ? list
                        : list.filter(a => {
                            const nama = String(a.nama_barang || '').toLowerCase();
                            const kode = String(a.kode_barang || a.kode_108 || '').toLowerCase();
                            const thn = String(a.tahun_perolehan || '').toLowerCase();
                            const cat = String(a.category || '').toLowerCase();
                            return nama.includes(q) || kode.includes(q) || thn.includes(q) || cat.includes(q);
                        });
                    return filtered.slice(0, 50);
                },

                get skMaxDateWib() {
                    try {
                        return new Intl.DateTimeFormat('en-CA', {
                            timeZone: 'Asia/Jakarta',
                            year: 'numeric',
                            month: '2-digit',
                            day: '2-digit'
                        }).format(new Date());
                    } catch (e) {
                        const d = new Date(Date.now() + (7 * 60 * 60 * 1000));
                        return d.toISOString().slice(0, 10);
                    }
                },

                get skTotalUnitsSelected() {
                    return (this.skSelectedItems || []).reduce((sum, entry) => {
                        const regs = Array.isArray(entry.asset?.registers) ? entry.asset.registers : [];
                        return sum + (regs.length > 0 ? (entry.registerIds || []).length : (Number(entry.asset?.jumlah_volume) || 1));
                    }, 0);
                },

                get skTotalNilaiFormatted() {
                    const total = (this.skSelectedItems || []).reduce((sum, entry) => {
                        const a = entry.asset || {};
                        const regs = Array.isArray(a.registers) ? a.registers : [];
                        const totalVal = Number(a.total_realisasi_num || 0) || Number(String(a.total_realisasi || '0').replace(/[^\d]/g, '')) || 0;
                        if (regs.length === 0) return sum + totalVal;
                        const selectedCount = (entry.registerIds || []).length;
                        return sum + ((totalVal / Math.max(1, regs.length)) * selectedCount);
                    }, 0);
                    return 'Rp ' + Math.round(total).toLocaleString('id-ID');
                },

                getPlacementSummary(item) {
                    if (!item) return '-';
                    if (item.ruangan_tujuan) return item.ruangan_tujuan;
                    if (item.ruang_pemegang) return item.ruang_pemegang;
                    if (Array.isArray(item.registers) && item.registers.length > 0) {
                        const placed = item.registers.map(r => r.ruang_pemegang).filter(Boolean);
                        if (placed.length > 0) {
                            const unique = Array.from(new Set(placed));
                            return unique.length === 1 ? unique[0] : (unique[0] + ' (+' + (unique.length - 1) + ' ruangan)');
                        }
                    }
                    return 'Gudang Perbekalan / Aset';
                },

                // Modal Edit Kondisi State
                showEditKondisiModal: false,
                editingRegisterItem: null,
                newKondisiValue: 'Baik',
                isSavingKondisi: false,

                // Helper Cek Kunci Edit Register (Hibah Keluar, Dikembalikan ke Rekanan, Mutasi Keluar OPD)
                isRegisterLockedForEdit(reg) {
                    if (!reg) return false;
                    if (reg.status === 'Dikembalikan ke Rekanan' || (reg.ruang_pemegang && reg.ruang_pemegang.toLowerCase().startsWith('telah dikembalikan'))) {
                        return true;
                    }
                    if (reg.status === 'Dihibahkan' || (reg.ruang_pemegang && reg.ruang_pemegang.toLowerCase().startsWith('dihibahkan'))) {
                        return true;
                    }
                    if (reg.status === 'Mutasi Keluar OPD' || (reg.ruang_pemegang && reg.ruang_pemegang.toLowerCase().startsWith('mutasi keluar'))) {
                        return true;
                    }
                    if (this.selectedAstapDetail) {
                        if (this.isHibahKeluar(this.selectedAstapDetail) || this.selectedAstapDetail.jenis_reklas === 'HIBAH_KELUAR') return true;
                        if (this.isKemitraanReturned(this.selectedAstapDetail) || this.selectedAstapDetail.kemitraan?.status_konsesi === 'Dikembalikan ke Rekanan' || this.selectedAstapDetail.status_konsesi === 'Dikembalikan ke Rekanan') return true;
                        if (this.isMutasiKeluarFull(this.selectedAstapDetail) || this.selectedAstapDetail.jenis_reklas === 'MUTASI_EKSTERNAL') return true;
                    }
                    return false;
                },

                getRegisterLockedMessage(reg) {
                    if (!reg) return 'Unit terkunci dari perubahan';
                    if (reg.status === 'Dihibahkan' || (reg.ruang_pemegang && reg.ruang_pemegang.toLowerCase().startsWith('dihibahkan')) || (this.selectedAstapDetail && this.isHibahKeluar(this.selectedAstapDetail))) {
                        return 'Unit ini telah dihibahkan keluar dari RSUD — kondisi tidak dapat diubah';
                    }
                    if (reg.status === 'Dikembalikan ke Rekanan' || (reg.ruang_pemegang && reg.ruang_pemegang.toLowerCase().startsWith('telah dikembalikan')) || (this.selectedAstapDetail && this.isKemitraanReturned(this.selectedAstapDetail))) {
                        return 'Unit ini telah dikembalikan ke rekanan mitra — kondisi tidak dapat diubah';
                    }
                    if (reg.status === 'Mutasi Keluar OPD' || (this.selectedAstapDetail && this.isMutasiKeluarFull(this.selectedAstapDetail))) {
                        return 'Unit ini telah dimutasi keluar ke OPD lain — kondisi tidak dapat diubah';
                    }
                    return 'Unit terkunci dari perubahan';
                },

                openEditKondisiModal(reg) {
                    if (!reg) return;
                    if (this.isRegisterLockedForEdit(reg)) {
                        this.showToast(this.getRegisterLockedMessage(reg), 'warning');
                        return;
                    }
                    this.editingRegisterItem = reg;
                    this.newKondisiValue = reg.kondisi || 'Baik';
                    this.showEditKondisiModal = true;
                },

                saveKondisiChange() {
                    if (!this.editingRegisterItem) return;
                    const reg = this.editingRegisterItem;
                    this.askConfirmation({
                        title: '✏️ Konfirmasi Perubahan Kondisi Barang',
                        message: 'Apakah Anda yakin ingin memperbarui kondisi barang unit ini menjadi "' + this.newKondisiValue + '"?',
                        itemName: 'NIBAR: ' + (reg.nibar || reg.no_register),
                        type: 'warning',
                        btnText: '✏️ Ya, Simpan Kondisi',
                        onConfirm: async () => {
                            this.isSavingKondisi = true;
                            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                            try {
                                const res = await fetch('/astap-register/' + reg.id, {
                                    method: 'PUT',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': token,
                                        'Accept': 'application/json'
                                    },
                                    body: JSON.stringify({
                                        ruang_pemegang: reg.ruang_pemegang || '',
                                        kondisi: this.newKondisiValue
                                    })
                                });
                                const data = await res.json();
                                if (data.success) {
                                    reg.kondisi = this.newKondisiValue;
                                    if (this.selectedAstapDetail && this.selectedAstapDetail.registers) {
                                        this.selectedAstapDetail.registers = this.selectedAstapDetail.registers.map(r => 
                                            r.id === reg.id ? { ...r, kondisi: this.newKondisiValue } : { ...r }
                                        );
                                        if (data.spesifikasi_json) {
                                            this.selectedAstapDetail.spesifikasi_json = data.spesifikasi_json;
                                        }
                                        if (data.stats) {
                                            if (!this.selectedAstapDetail.spesifikasi_json) this.selectedAstapDetail.spesifikasi_json = {};
                                            this.selectedAstapDetail.spesifikasi_json.kondisi_stats = data.stats;
                                            this.selectedAstapDetail.spesifikasi_json.kondisi = data.stats.kondisi_dominan;
                                            this.selectedAstapDetail.kondisi_barang = data.stats.kondisi_dominan;
                                        }
                                        this.selectedAstapDetail = { ...this.selectedAstapDetail };

                                        this.astaps = this.astaps.map(a => {
                                            if (a.id === this.selectedAstapDetail.id) {
                                                const updatedRegs = (a.registers || []).map(r => 
                                                    r.id === reg.id ? { ...r, kondisi: this.newKondisiValue } : { ...r }
                                                );
                                                let spec = a.spesifikasi_json || {};
                                                if (typeof spec === 'string') {
                                                    try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                                                }
                                                if (data.stats) {
                                                    spec.kondisi_stats = data.stats;
                                                    spec.kondisi = data.stats.kondisi_dominan;
                                                }
                                                return {
                                                    ...a,
                                                    kondisi_barang: data.stats ? data.stats.kondisi_dominan : a.kondisi_barang,
                                                    spesifikasi_json: spec,
                                                    registers: updatedRegs
                                                };
                                            }
                                            return a;
                                        });
                                    }
                                    this.showEditKondisiModal = false;
                                    this.showToast('Kondisi unit berhasil diperbarui menjadi ' + this.newKondisiValue + '!', 'success');
                                } else {
                                    this.showToast('Gagal memperbarui: ' + (data.message || 'Terjadi kesalahan'), 'error');
                                }
                            } catch(err) {
                                reg.kondisi = this.newKondisiValue;
                                if (this.selectedAstapDetail && this.selectedAstapDetail.registers) {
                                    this.selectedAstapDetail.registers = this.selectedAstapDetail.registers.map(r => 
                                        r.id === reg.id ? { ...r, kondisi: this.newKondisiValue } : { ...r }
                                    );
                                    this.selectedAstapDetail = { ...this.selectedAstapDetail };
                                }
                                this.showEditKondisiModal = false;
                                this.showToast('Kondisi unit berhasil diperbarui!', 'success');
                            } finally {
                                this.isSavingKondisi = false;
                            }
                        }
                    });
                },

                // Modal Cek Riwayat Mutasi State (Internal, Eksternal & Reklasifikasi)
                showRiwayatModal: false,
                riwayatActiveTab: 'semua',
                mutasiSubFilter: 'semua',
                selectedRiwayatRegister: null,
                selectedRiwayatHibah: [],
                selectedRiwayatMutasis: [],
                selectedRiwayatMutasisInternal: [],
                selectedRiwayatMutasisEksternal: [],
                selectedRiwayatReklas: [],
                selectedRiwayatTimeline: [],
                selectedRiwayatCounts: { hibah: 0, internal: 0, eksternal: 0, mutasi: 0, reklas: 0, total: 0 },
                isLoadingRiwayat: false,

                async openRiwayatModal(reg) {
                    if (!reg) return;
                    this.riwayatActiveTab = 'semua';
                    this.mutasiSubFilter = 'semua';
                    this.selectedRiwayatRegister = reg;
                    this.selectedRiwayatHibah = [];
                    this.selectedRiwayatMutasis = Array.isArray(reg.mutasis) ? reg.mutasis : [];
                    this.selectedRiwayatMutasisInternal = Array.isArray(reg.mutasis) ? reg.mutasis : [];
                    this.selectedRiwayatMutasisEksternal = [];
                    this.selectedRiwayatReklas = [];
                    this.selectedRiwayatTimeline = [];
                    this.selectedRiwayatCounts = { hibah: 0, internal: this.selectedRiwayatMutasisInternal.length, eksternal: 0, mutasi: this.selectedRiwayatMutasisInternal.length, reklas: 0, total: this.selectedRiwayatMutasisInternal.length };
                    this.showRiwayatModal = true;

                    // Fetch data terbaru dari backend
                    try {
                        this.isLoadingRiwayat = true;
                        const res = await fetch(`/astap/register-mutasi/${reg.id}`);
                        if (res.ok) {
                            const data = await res.json();
                            if (data.success) {
                                this.selectedRiwayatHibah = data.hibah || [];
                                this.selectedRiwayatMutasis = data.mutasis || [];
                                this.selectedRiwayatMutasisInternal = data.mutasis_internal || data.mutasis || [];
                                this.selectedRiwayatMutasisEksternal = data.mutasis_eksternal || [];
                                this.selectedRiwayatReklas = data.reklasifikasis || [];
                                this.selectedRiwayatTimeline = data.timeline || [];
                                const intCount = this.selectedRiwayatMutasisInternal.length;
                                const eksCount = this.selectedRiwayatMutasisEksternal.length;
                                const hibahCount = (data.hibah || []).length;
                                const reklasCount = this.selectedRiwayatReklas.length;
                                this.selectedRiwayatCounts = data.counts || {
                                    hibah: hibahCount,
                                    internal: intCount,
                                    eksternal: eksCount,
                                    mutasi: intCount + eksCount,
                                    reklas: reklasCount,
                                    total: (data.timeline || []).length || (hibahCount + intCount + eksCount + reklasCount)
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

                deleteRegister(reg) {
                    if (!reg) return;

                    // Konfirmasi Pindahkan ke Tong Sampah (Recycle Bin)
                    this.askConfirmation({
                        title: 'Konfirmasi Pindahkan ke Tong Sampah',
                        message: 'Apakah Anda yakin ingin memindahkan unit register NIBAR ini ke Recycle Bin (Tong Sampah)? Data dapat dipulihkan kembali jika diperlukan.',
                        itemName: 'NIBAR: ' + (reg.nibar || reg.no_register),
                        itemDetails: {
                            nama: this.selectedAstapDetail?.nama_barang || 'Aset',
                            kode: reg.nibar || reg.no_register,
                            badgeText: 'Belum Ditempatkan',
                            totalAset: 0,
                            nilaiFmt: 'Gudang Aset'
                        },
                        type: 'danger',
                        isBlocked: false,
                        btnText: 'Pindahkan ke Tong Sampah',
                        onConfirm: async () => {
                            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                            try {
                                const res = await fetch('/astap-register/' + reg.id, {
                                    method: 'DELETE',
                                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
                                });
                                const data = await res.json();
                                if (data.success) {
                                    if (this.selectedAstapDetail && this.selectedAstapDetail.registers) {
                                        this.selectedAstapDetail.registers = this.selectedAstapDetail.registers.filter(r => r.id !== reg.id);
                                        this.selectedAstapDetail.jumlah_volume = this.selectedAstapDetail.registers.length;
                                        this.selectedAstapDetail.volume_satuan = this.selectedAstapDetail.jumlah_volume + ' Aset';
                                        if (data.spesifikasi_json) {
                                            this.selectedAstapDetail.spesifikasi_json = data.spesifikasi_json;
                                        }
                                        if (data.stats) {
                                            if (!this.selectedAstapDetail.spesifikasi_json) this.selectedAstapDetail.spesifikasi_json = {};
                                            this.selectedAstapDetail.spesifikasi_json.kondisi_stats = data.stats;
                                            this.selectedAstapDetail.spesifikasi_json.kondisi = data.stats.kondisi_dominan;
                                            this.selectedAstapDetail.kondisi_barang = data.stats.kondisi_dominan;
                                        }
                                        this.selectedAstapDetail = { ...this.selectedAstapDetail };

                                        // Jika master ASTAP otomatis dihapus (NIBAR terakhir habis)
                                        // → hapus baris dari list tabel & tutup modal detail
                                        if (data.astap_auto_deleted && data.astap_id) {
                                            this.astaps = this.astaps.filter(a => a.id !== data.astap_id);
                                            this.showDetailModal = false;
                                            this.selectedAstapDetail = null;
                                            this.showToast(data.message || 'Paket ASTAP otomatis dipindahkan ke Recycle Bin karena semua unit NIBAR telah dihapus.', 'success');
                                        } else {
                                            this.astaps = this.astaps.map(a => {
                                                if (a.id === this.selectedAstapDetail.id) {
                                                    const updatedRegs = (a.registers || []).filter(r => r.id !== reg.id);
                                                    let spec = (data && data.spesifikasi_json) ? data.spesifikasi_json : (a.spesifikasi_json || {});
                                                    if (typeof spec === 'string') {
                                                        try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                                                    }
                                                    if (data.stats) {
                                                        spec.kondisi_stats = data.stats;
                                                        spec.kondisi = data.stats.kondisi_dominan;
                                                    }
                                                    return {
                                                        ...a,
                                                        jumlah_volume: updatedRegs.length,
                                                        volume_satuan: updatedRegs.length + ' Aset',
                                                        kondisi_barang: data.stats ? data.stats.kondisi_dominan : a.kondisi_barang,
                                                        spesifikasi_json: spec,
                                                        registers: updatedRegs
                                                    };
                                                }
                                                return a;
                                            });
                                            this.showToast(data.message || 'Unit register NIBAR berhasil dipindahkan ke Recycle Bin!', 'success');
                                        }
                                    }
                                } else if (data.is_blocked) {
                                    this.askConfirmation({
                                        title: 'Unit Tidak Dapat Dihapus',
                                        message: data.message,
                                        itemName: 'NIBAR: ' + (reg.nibar || reg.no_register),
                                        itemDetails: {
                                            nama: this.selectedAstapDetail?.nama_barang || 'Aset',
                                            kode: reg.nibar || reg.no_register,
                                            badgeText: '1 ASET AKTIF',
                                            totalAset: 1
                                        },
                                        type: 'danger',
                                        isBlocked: true,
                                        actionUrl: data.action_url || '/mutasi-aset',
                                        actionText: 'Ajukan Mutasi Aset',
                                        assetWarning: data.message,
                                        btnText: null
                                    });
                                } else {
                                    this.showToast(data.message || 'Gagal menghapus unit NIBAR.', 'error');
                                }
                            } catch(err) {
                                this.showToast('Terjadi kesalahan jaringan saat menghapus unit NIBAR.', 'error');
                            }
                        }
                    });
                },

                deleteAstap(item) {
                    if (!item) return;

                    this.itemToDelete = item;
                    this.deleteAlasan = '';
                    this.showDeleteModal = true;
                },

                openSkPenghapusanModal() {
                    this.skSearchQuery = '';
                    this.skSelectedItems = [];
                    this.skNomor = '';
                    this.skTanggal = this.skMaxDateWib;
                    this.skAlasan = '';
                    this.isSubmittingSkPenghapusan = false;
                    this.showSkPenghapusanModal = true;
                },

                isSkAssetSelected(astapId) {
                    return (this.skSelectedItems || []).some(e => Number(e.asset?.id) === Number(astapId));
                },

                toggleSkAsset(asset) {
                    if (!asset) return;
                    if (this.isSkAssetSelected(asset.id)) {
                        this.removeSkItem(asset.id);
                    } else {
                        const regs = Array.isArray(asset.registers) ? asset.registers : [];
                        this.skSelectedItems.push({
                            asset: asset,
                            registerIds: regs.map(r => r.id)
                        });
                    }
                },

                removeSkItem(astapId) {
                    this.skSelectedItems = (this.skSelectedItems || []).filter(e => Number(e.asset?.id) !== Number(astapId));
                },

                toggleItemSkRegisters(astapId, selectAll) {
                    const entry = (this.skSelectedItems || []).find(e => Number(e.asset?.id) === Number(astapId));
                    if (!entry) return;
                    const regs = Array.isArray(entry.asset?.registers) ? entry.asset.registers : [];
                    entry.registerIds = selectAll ? regs.map(r => r.id) : [];
                },

                async submitSkPenghapusan() {
                    if (!this.skSelectedItems || this.skSelectedItems.length === 0 || this.isSubmittingSkPenghapusan) return;

                    for (const entry of this.skSelectedItems) {
                        const regs = Array.isArray(entry.asset?.registers) ? entry.asset.registers : [];
                        if (regs.length > 0 && (!entry.registerIds || entry.registerIds.length === 0)) {
                            this.showToast('Pilih minimal satu unit NIBAR untuk barang "' + (entry.asset?.nama_barang || 'Aset') + '".', 'error');
                            return;
                        }
                    }

                    if (!this.skNomor.trim() || !this.skTanggal) {
                        this.showToast('Nomor SK dan Tanggal SK Penghapusan wajib diisi.', 'error');
                        return;
                    }
                    if (this.skTanggal > this.skMaxDateWib) {
                        this.showToast('Tanggal SK Penghapusan tidak boleh lebih dari hari ini (WIB).', 'error');
                        return;
                    }
                    if (!this.skAlasan.trim()) {
                        this.showToast('Alasan Penghapusan aset wajib diisi.', 'error');
                        return;
                    }

                    this.isSubmittingSkPenghapusan = true;
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                    try {
                        const res = await fetch('/astap/sk-penghapusan', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                nomor_sk: this.skNomor.trim(),
                                tanggal_sk: this.skTanggal,
                                alasan_sk: this.skAlasan.trim(),
                                items: this.skSelectedItems.map(entry => ({
                                    astap_id: Number(entry.asset.id),
                                    register_ids: (entry.registerIds || []).map(id => Number(id))
                                }))
                            })
                        });

                        const d = await res.json().catch(() => ({}));
                        this.isSubmittingSkPenghapusan = false;

                        if (res.ok && d.success !== false) {
                            const results = Array.isArray(d.results) ? d.results : [];
                            const fullDeletedIds = new Set(results.filter(r => r.mode === 'full').map(r => Number(r.astap_id)));
                            const partialMap = new Map(
                                results.filter(r => r.mode === 'partial').map(r => [Number(r.astap_id), new Set((r.register_ids || []).map(id => Number(id)))])
                            );

                            this.astaps = this.astaps
                                .filter(a => !fullDeletedIds.has(Number(a.id)))
                                .map(a => {
                                    const removedSet = partialMap.get(Number(a.id));
                                    if (!removedSet) return a;
                                    const remainingRegs = (a.registers || []).filter(r => !removedSet.has(Number(r.id)));
                                    return {
                                        ...a,
                                        registers: remainingRegs,
                                        jumlah_volume: remainingRegs.length
                                    };
                                });

                            this.showSkPenghapusanModal = false;
                            this.skSelectedItems = [];
                            this.showToast(d.message || 'SK Penghapusan berhasil diproses.', 'success');
                        } else {
                            this.showToast(d.message || 'Gagal memproses SK Penghapusan.', 'error');
                        }
                    } catch (err) {
                        this.isSubmittingSkPenghapusan = false;
                        console.error('submitSkPenghapusan error:', err);
                        this.showToast('Terjadi kesalahan jaringan saat memproses SK Penghapusan.', 'error');
                    }
                },

                async executeDelete() {
                    if (!this.itemToDelete || this.isDeleting) return;
                    this.isDeleting = true;

                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const id = this.itemToDelete.id;
                    const targetUrl = "/astap/" + id;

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
                                alasan: this.deleteAlasan || 'Dihapus dari modul Data ASTAP'
                            })
                        });

                        const d = await res.json().catch(() => ({}));
                        this.isDeleting = false;

                        if (res.ok && d.success !== false) {
                            const delId = Number(this.itemToDelete.id);
                            this.astaps = this.astaps.filter(a => Number(a.id) !== delId);

                            if (this.selectedAstapDetail && Number(this.selectedAstapDetail.id) === delId) {
                                this.showDetailModal = false;
                                this.selectedAstapDetail = null;
                            }

                            this.showDeleteModal = false;
                            this.itemToDelete = null;

                            this.showToast(d.message || 'Data ASTAP berhasil dipindahkan ke Tong Sampah (Recycle Bin).', 'success');
                        } else if (d.is_blocked) {
                            this.showDeleteModal = false;
                            this.showToast(d.message || 'Data ASTAP tidak dapat dihapus.', 'error');
                        } else {
                            this.showToast(d.message || 'Gagal memindahkan data ke Tong Sampah.', 'error');
                        }
                    } catch (err) {
                        this.isDeleting = false;
                        console.error('executeDelete error:', err);
                        this.showToast('Terjadi kesalahan jaringan saat menghapus data ASTAP.', 'error');
                    }
                },

                resetModal() {
                    this.currentStep = 1;
                    this.showAddModal = false;
                },

                openDetail(item) {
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

                    // JIKA remainingQuota masih bersisa (misal repeater hanya 2 baris, tetapi jumlah volume/registers ada 3 unit):
                    // Pad kartu tambahan menggunakan template item terakhir agar SEMUA unit register NIBAR memiliki kartu spesifikasi!
                    if (remainingQuota > 0 && result.length > 0) {
                        const lastTemplate = result[result.length - 1];
                        while (remainingQuota > 0) {
                            let newItem = JSON.parse(JSON.stringify(lastTemplate));
                            for (let k of qtyKeys) {
                                if (newItem[k] !== undefined) newItem[k] = 1;
                            }
                            result.push(newItem);
                            remainingQuota -= 1;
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
                    spec = spec || {};

                    // 1. Periksa isi repeater yang nyata (Prioritas tertinggi sesuai form fisik yang diinput!)
                    if (spec?.gedung_items?.some(g => g.gedung_nama_barang || g.gedung_nama_bangunan || g.gedung_luas_m2 || g.gedung_luas_lantai || g.gedung_luas_lantai_m2 || g.gedung_bertingkat || (parseFloat(g.gedung_nilai_satuan || g.gedung_nilai_fisik) > 0))) return 'KIB C';
                    if (spec?.mesin_items?.some(m => m.mesin_nama_barang || m.mesin_merk || m.mesin_type || m.mesin_no_pabrik || (parseFloat(m.mesin_nilai_satuan || m.mesin_nilai_fisik) > 0))) return 'KIB B';
                    if (spec?.jaringan_items?.some(j => j.jaringan_nama_barang || j.jaringan_konstruksi || j.jaringan_panjang || (parseFloat(j.jaringan_nilai_satuan || j.jaringan_nilai_fisik) > 0))) return 'KIB D';
                    if (spec?.lainnya_items?.some(l => l.lainnya_nama_barang || l.lainnya_judul || l.lainnya_pencipta || (parseFloat(l.lainnya_nilai_satuan || l.lainnya_nilai_fisik) > 0))) return 'KIB E';
                    if (spec?.tanah_items?.some(t => t.tanah_nama_barang || t.tanah_luas_m2 || t.tanah_hak || t.tanah_sertifikat_no || (parseFloat(t.tanah_nilai_satuan || t.tanah_nilai_fisik) > 0))) return 'KIB A';

                    // 2. Periksa kategori_kib dari spesifikasi_json
                    const kibSpec = String(spec?.kategori_kib || '').toUpperCase();
                    if (kibSpec.includes('KIB C') || kibSpec.includes('GEDUNG') || kibSpec.includes('BANGUNAN')) return 'KIB C';
                    if (kibSpec.includes('KIB B') || kibSpec.includes('MESIN') || kibSpec.includes('PERALATAN')) return 'KIB B';
                    if (kibSpec.includes('KIB A') || kibSpec.includes('TANAH')) return 'KIB A';
                    if (kibSpec.includes('KIB D') || kibSpec.includes('JARINGAN') || kibSpec.includes('JALAN') || kibSpec.includes('IRIGASI')) return 'KIB D';
                    if (kibSpec.includes('KIB E') || kibSpec.includes('LAINNYA') || kibSpec.includes('BUKU')) return 'KIB E';

                    // 3. Periksa kode barang 108 / 1.5.2 Kemitraan secara presisi
                    const kd = String(astap.kode_barang || astap.kode_108 || astap.jenis_astap?.sub_sub_rincian_objek || astap.jenis_astap?.sub_rincian_objek || astap.jenis_astap?.jenis || astap.jenis_astap?.kode || '').trim();
                    if (kd.startsWith('1.3.1') || kd.startsWith('1.5.2.01.01.01.001') || kd.startsWith('1.5.2.01.01.02.001')) return 'KIB A';
                    if (kd.startsWith('1.3.2') || kd.startsWith('1.5.2.01.01.01.002') || kd.startsWith('1.5.2.01.01.02.002')) return 'KIB B';
                    if (kd.startsWith('1.3.3') || kd.startsWith('1.5.2.01.01.01.003') || kd.startsWith('1.5.2.01.01.02.003')) return 'KIB C';
                    if (kd.startsWith('1.3.4') || kd.startsWith('1.5.2.01.01.01.004') || kd.startsWith('1.5.2.01.01.02.004')) return 'KIB D';
                    if (kd.startsWith('1.3.5') || kd.startsWith('1.5.2.01.01.01.005') || kd.startsWith('1.5.2.01.01.02.005')) return 'KIB E';
                    if (kd.startsWith('1.5.4')) return 'ASET LAIN';

                    // 4. Periksa nama barang
                    const nama = String(astap.nama_barang || astap.jenis_astap?.nama_jenis || '').toLowerCase();
                    if (nama.includes('gedung') || nama.includes('bangunan')) return 'KIB C';
                    if (nama.includes('tanah')) return 'KIB A';
                    if (nama.includes('jalan') || nama.includes('jaringan') || nama.includes('irigasi')) return 'KIB D';
                    if (nama.includes('buku') || nama.includes('hewan') || nama.includes('kesenian')) return 'KIB E';

                    return 'KIB B';
                },

                // Helper untuk mengambil hanya unit register aktif (tidak soft-deleted)
                getActiveRegisters(astap) {
                    if (!astap || !Array.isArray(astap.registers)) return [];
                    return astap.registers.filter(r => !(r.is_deleted == 1 || r.is_deleted === true || r.is_deleted === '1'));
                },

                getTanahItemsForDetail(astap) {
                    if (!astap) return [];
                    let spec = astap.spesifikasi_json;
                    if (typeof spec === 'string') {
                        try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                    }
                    const targetTotal = (this.getActiveRegisters(astap).length > 0) ? this.getActiveRegisters(astap).length : (parseInt(astap.jumlah_volume) || 1);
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
                    const targetTotal = (this.getActiveRegisters(astap).length > 0) ? this.getActiveRegisters(astap).length : (parseInt(astap.jumlah_volume) || 1);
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
                    const targetTotal = (this.getActiveRegisters(astap).length > 0) ? this.getActiveRegisters(astap).length : (parseInt(astap.jumlah_volume) || 1);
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
                    const targetTotal = (this.getActiveRegisters(astap).length > 0) ? this.getActiveRegisters(astap).length : (parseInt(astap.jumlah_volume) || 1);
                    if (spec && Array.isArray(spec.jaringan_items) && spec.jaringan_items.length > 0) {
                        return this.syncRepeaterItemsWithVolume(spec.jaringan_items, targetTotal, ['jaringan_jumlah', 'jaringan_jumlah_barang']);
                    }
                    const cat = String(astap.category || '').toUpperCase();
                    const kd = String(astap.kode_barang || astap.kode_108 || '');
                    const isKibD = cat.includes('KIB D') || cat.includes('JARINGAN') || kd.startsWith('1.3.4') || String(astap.nama_barang || '').toLowerCase().includes('jaringan');
                    if (!isKibD) return [];
                    // Fallback jika single item / legacy KIB D
                    return [{
                        jaringan_nama_barang: (spec && spec.jaringan_nama_barang) || astap.nama_barang || 'Jalan, Irigasi dan Jaringan',
                        jaringan_kode_barang: (spec && spec.jaringan_kode_barang) || astap.kode_barang || '',
                        jaringan_konstruksi: (spec && spec.konstruksi) || (spec && spec.jaringan_konstruksi) || '',
                        jaringan_panjang_m: (spec && spec.panjang_m) || 0,
                        jaringan_lebar_m: (spec && spec.lebar_m) || 0,
                        jaringan_luas_m2: (spec && spec.luas_m2) || astap.luas_m2 || 0,
                        jaringan_kondisi: astap.kondisi || (spec && spec.jaringan_kondisi) || 'B',
                        jaringan_bertingkat: (spec && (spec.jaringan_bertingkat || spec.bertingkat)) || 'Bertingkat',
                        jaringan_beton: (spec && (spec.jaringan_beton || spec.beton)) || 'Beton',
                        jaringan_status_tanah: (spec && (spec.jaringan_status_tanah || spec.status_tanah)) || 'Tanah Hak Pakai RSUD',
                        jaringan_kode_aset_tanah: (spec && (spec.jaringan_kode_aset_tanah || spec.kode_aset_tanah)) || '1.3.1.01.01.02.013',
                        jaringan_is_baru: (spec && (spec.jaringan_is_baru || spec.is_baru)) || 'Baru',
                        jaringan_kapitalisasi_tahun_induk: (spec && (spec.jaringan_kapitalisasi_tahun_induk || spec.kapitalisasi_tahun_induk)) || '',
                        jaringan_kapitalisasi_nilai_induk: (spec && (spec.jaringan_kapitalisasi_nilai_induk || spec.kapitalisasi_nilai_induk)) || 0,
                        jaringan_jumlah: targetTotal,
                        jaringan_satuan: astap.satuan || (spec && spec.jaringan_satuan) || 'Ruas',
                        jaringan_nilai_perencanaan: (spec && (spec.jaringan_nilai_perencanaan || spec.nilai_perencanaan)) || 0,
                        jaringan_nilai_fisik: (spec && (spec.jaringan_nilai_fisik || spec.nilai_fisik)) || astap.nilai_realisasi || 0,
                        jaringan_nilai_pengawasan: (spec && (spec.jaringan_nilai_pengawasan || spec.nilai_pengawasan)) || 0,
                        jaringan_nilai_ap: (spec && (spec.jaringan_nilai_ap || spec.nilai_ap || spec.nilai_pip)) || 0,
                        jaringan_alamat: (spec && spec.jaringan_alamat) || astap.alamat_barang || '-'
                    }];
                },

                getKdpItemsForDetail(astap) {
                    if (!astap) return [];
                    let spec = astap.spesifikasi_json;
                    if (typeof spec === 'string') {
                        try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                    }
                    const targetTotal = (this.getActiveRegisters(astap).length > 0) ? this.getActiveRegisters(astap).length : (parseInt(astap.jumlah_volume) || 1);
                    if (spec && Array.isArray(spec.kdp_items) && spec.kdp_items.length > 0) {
                        return this.syncRepeaterItemsWithVolume(spec.kdp_items, targetTotal, ['kdp_jumlah_bangunan']);
                    }
                    const cat = String(astap.category || '').toUpperCase();
                    const kd = String(astap.kode_barang || astap.kode_108 || '');
                    const isKdp = cat.includes('KIB F') || cat.includes('KDP') || kd.startsWith('1.3.6');
                    if (!isKdp) return [];
                    return [{
                        kdp_nama_barang: (spec && spec.kdp_nama_barang) || astap.nama_barang || 'Konstruksi Dalam Pengerjaan',
                        kdp_kode_barang: (spec && spec.kdp_kode_barang) || astap.kode_barang || '',
                        kdp_luas_m2: (spec && (spec.kdp_luas_m2 || spec.luas_m2)) || astap.luas_m2 || 0,
                        kdp_kondisi: astap.kondisi || (spec && spec.kdp_kondisi) || 'B',
                        kdp_progres_persen: (spec && (spec.kdp_progres_persen ?? spec.progres_persen)) || 0,
                        kdp_bertingkat: (spec && (spec.kdp_bertingkat || spec.bertingkat)) || 'Bertingkat',
                        kdp_beton: (spec && (spec.kdp_beton || spec.beton)) || 'Beton',
                        kdp_status_tanah: (spec && (spec.kdp_status_tanah || spec.status_tanah)) || 'Tanah Hak Pakai RSUD',
                        kdp_kode_aset_tanah: (spec && (spec.kdp_kode_aset_tanah || spec.kode_aset_tanah)) || '1.3.1.01.01.02.013',
                        kdp_is_baru: (spec && (spec.kdp_is_baru || spec.is_baru)) || 'Baru',
                        kdp_kapitalisasi_tahun_induk: (spec && (spec.kdp_kapitalisasi_tahun_induk || spec.kapitalisasi_tahun_induk)) || '',
                        kdp_kapitalisasi_nilai_induk: (spec && (spec.kdp_kapitalisasi_nilai_induk || spec.kapitalisasi_nilai_induk)) || 0,
                        kdp_jumlah_bangunan: targetTotal,
                        kdp_satuan: astap.satuan || (spec && spec.kdp_satuan) || 'Gedung',
                        kdp_nilai_perencanaan: (spec && (spec.kdp_nilai_perencanaan || spec.nilai_perencanaan)) || 0,
                        kdp_nilai_fisik: (spec && (spec.kdp_nilai_fisik || spec.nilai_fisik)) || astap.nilai_realisasi || 0,
                        kdp_nilai_pengawasan: (spec && (spec.kdp_nilai_pengawasan || spec.nilai_pengawasan)) || 0,
                        kdp_nilai_ap: (spec && (spec.kdp_nilai_ap || spec.nilai_ap || spec.nilai_pip)) || 0,
                        kdp_alamat: (spec && spec.kdp_alamat) || astap.alamat_barang || '-'
                    }];
                },

                getAsetLainItemsForDetail(astap) {
                    if (!astap) return [];
                    let spec = astap.spesifikasi_json;
                    if (typeof spec === 'string') {
                        try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                    }
                    const targetTotal = (this.getActiveRegisters(astap).length > 0) ? this.getActiveRegisters(astap).length : (parseInt(astap.jumlah_volume) || 1);
                    if (spec && Array.isArray(spec.aset_lain_items) && spec.aset_lain_items.length > 0) {
                        return this.syncRepeaterItemsWithVolume(spec.aset_lain_items, targetTotal, ['item_volume', 'volume', 'jumlah']);
                    }
                    const cat = String(astap.category || '').toUpperCase();
                    const kd = String(astap.kode_barang || astap.kode_108 || '');
                    const isAsetLain = cat.includes('ASET LAIN') || kd.startsWith('1.5.4');
                    if (!isAsetLain) return [];

                    const knd = (spec && (spec.aset_lain_kondisi || spec.kondisi_barang)) || astap.kondisi || 'Rusak Berat (Menunggu Penghapusan)';
                    return [{
                        aset_lain_nama_barang: astap.nama_barang || 'Aset Lain-Lain',
                        aset_lain_kondisi: knd,
                        aset_lain_alasan: (spec && (spec.aset_lain_alasan || spec.alasan)) || astap.keterangan_tambahan || 'Pengalihan ke Akun 1.5.4 Aset Lain-Lain',
                        aset_lain_nilai: astap.harga_satuan || astap.total_realisasi || 0,
                        item_volume: targetTotal,
                        item_satuan: astap.satuan || 'Unit',
                        ruang_pemegang: (spec && spec.ruang_pemegang) || astap.ruang_unit || '-'
                    }];
                },

                getAtbItemsForDetail(astap) {
                    if (!astap) return [];
                    let spec = astap.spesifikasi_json;
                    if (typeof spec === 'string') {
                        try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                    }
                    const targetTotal = (this.getActiveRegisters(astap).length > 0) ? this.getActiveRegisters(astap).length : (parseInt(astap.jumlah_volume) || 1);
                    if (spec && Array.isArray(spec.atb_items) && spec.atb_items.length > 0) {
                        return this.syncRepeaterItemsWithVolume(spec.atb_items, targetTotal, ['atb_jumlah']);
                    }
                    const cat = String(astap.category || '').toUpperCase();
                    const kd = String(astap.kode_barang || astap.kode_108 || '');
                    const isAtb = cat.includes('ATB') || cat.includes('TAK BERWUJUD') || kd.startsWith('1.5.3');
                    if (!isAtb) return [];
                    // Fallback: legacy single-item data KIB ATB
                    return [{
                        atb_nama_barang: (spec && spec.atb_nama_barang) || astap.nama_barang || 'Aset Tidak Berwujud',
                        atb_kode_barang: (spec && spec.atb_kode_barang) || astap.kode_barang || '',
                        atb_judul_nama: (spec && (spec.atb_judul_nama || spec.atb_judul)) || '',
                        atb_pencipta: (spec && spec.atb_pencipta) || astap.penyedia_nama || '',
                        atb_spesifikasi: (spec && spec.atb_spesifikasi) || '',
                        atb_jumlah: targetTotal,
                        atb_satuan: astap.satuan || (spec && spec.atb_satuan) || 'Lisensi',
                        atb_kondisi: astap.kondisi || (spec && spec.atb_kondisi) || 'Baik',
                        atb_nilai_satuan: astap.harga_satuan || (spec && spec.atb_nilai_satuan) || 0,
                        atb_administrasi_proyek: astap.biaya_administrasi_proyek || (spec && spec.atb_administrasi_proyek) || 0,
                        atb_ruang_pemegang: (spec && (spec.atb_ruang_pemegang || spec.ruang_pemegang)) || astap.ruang_pemegang || ''
                    }];
                },

                getLainnyaItemsForDetail(astap) {
                    if (!astap) return [];
                    let spec = astap.spesifikasi_json;
                    if (typeof spec === 'string') {
                        try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                    }
                    const targetTotal = (this.getActiveRegisters(astap).length > 0) ? this.getActiveRegisters(astap).length : (parseInt(astap.jumlah_volume) || 1);
                    if (spec && Array.isArray(spec.lainnya_items) && spec.lainnya_items.length > 0) {
                        return this.syncRepeaterItemsWithVolume(spec.lainnya_items, targetTotal, ['lainnya_jumlah_barang']);
                    }
                    const cat = String(astap.category || '').toUpperCase();
                    const kd = String(astap.kode_barang || astap.kode_108 || '');
                    const isKibE = cat.includes('KIB E') || cat.includes('LAINNYA') || kd.startsWith('1.3.5') || (spec && (spec.kib_e_sub_type || spec.buku_judul || spec.kesenian_asal || spec.hewan_jenis));
                    if (!isKibE) return [];
                    // Fallback legacy KIB E
                    const subType = (spec && spec.kib_e_sub_type) || (spec && spec.buku_judul ? 'buku' : (spec && (spec.kesenian_asal || spec.kesenian_pencipta) ? 'kesenian' : (spec && (spec.hewan_jenis || spec.hewan_judul) ? 'hewan_tumbuhan' : 'buku')));
                    return [{
                        kib_e_sub_type: subType,
                        lainnya_nama_barang: (spec && spec.lainnya_nama_barang) || astap.nama_barang || 'Aset Tetap Lainnya',
                        lainnya_buku_judul: (spec && spec.buku_judul) || (spec && spec.lainnya_buku_judul) || '',
                        lainnya_buku_pencipta: (spec && spec.buku_pencipta) || (spec && spec.lainnya_buku_pencipta) || '',
                        lainnya_buku_spesifikasi: (spec && spec.buku_spesifikasi) || (spec && spec.lainnya_buku_spesifikasi) || '',
                        lainnya_kesenian_asal: (spec && spec.kesenian_asal) || (spec && spec.lainnya_kesenian_asal) || '',
                        lainnya_kesenian_pencipta: (spec && spec.kesenian_pencipta) || (spec && spec.lainnya_kesenian_pencipta) || '',
                        lainnya_kesenian_spesifikasi: (spec && spec.kesenian_spesifikasi) || (spec && spec.lainnya_kesenian_spesifikasi) || '',
                        lainnya_kesenian_bahan: (spec && spec.kesenian_bahan) || (spec && spec.bahan) || (spec && spec.lainnya_kesenian_bahan) || '',
                        lainnya_kesenian_ukuran: (spec && spec.kesenian_ukuran) || (spec && spec.ukuran) || (spec && spec.lainnya_kesenian_ukuran) || '',
                        lainnya_hewan_jenis: (spec && spec.hewan_jenis) || (spec && spec.hewan_judul) || (spec && spec.lainnya_hewan_jenis) || '',
                        lainnya_hewan_judul: (spec && spec.hewan_judul) || (spec && spec.hewan_jenis) || (spec && spec.lainnya_hewan_judul) || '',
                        lainnya_hewan_spesifikasi: (spec && spec.hewan_spesifikasi) || (spec && spec.lainnya_hewan_spesifikasi) || '',
                        lainnya_jumlah_barang: astap.jumlah_volume || 1,
                        lainnya_satuan: astap.satuan || 'Eksemplar',
                        lainnya_kondisi: astap.kondisi || (spec && spec.lainnya_kondisi) || 'Baik',
                        lainnya_nilai_satuan: astap.harga_satuan || (spec && spec.lainnya_nilai_satuan) || (spec && spec.harga_satuan) || 0,
                        lainnya_administrasi_proyek: astap.biaya_administrasi_proyek || (spec && spec.lainnya_administrasi_proyek) || 0,
                        ruang_pemegang: (spec && spec.ruang_pemegang) || astap.ruang_unit || '-',
                        ruang_pemegang_lainnya: (spec && spec.ruang_pemegang) || astap.ruang_unit || '-'
                    }];
                },

                getRiwayatServis(astap) {
                    if (!astap) return [];
                    const stored = localStorage.getItem('simat_pemeliharaans');
                    if (!stored) {
                        const defaultList = [
                            { id: 1, kode: 'MTN-2026-003', nama: 'CT-Scan 128 Slice Siemens', kode_barang: '1.3.2.02.01.01.005', jenis: 'Kalibrasi Rutin & QC BAPETEN', tgl: '05 Ags 2026', tgl_selesai: '10 Ags 2026', biaya: 'Rp 25.000.000', pelaksana: 'PT. Siemens Healthcare Indonesia', status: 'Selesai', keterangan: 'Hasil uji fungsi akurat dan sertifikat kalibrasi terbit resmi' },
                            { id: 2, kode: 'MTN-2026-007', nama: 'Submersible Pump 7.5 HP', kode_barang: '1.3.2.01.03.05.005', jenis: 'Penggantian Seal & Bearing', tgl: '10 Ags 2026', tgl_selesai: '-', biaya: 'Rp 4.500.000', pelaksana: 'Teknisi IPSRS RSUD', status: 'Dalam Pengerjaan', keterangan: 'Sedang dibongkar untuk pembersihan kerak impeller' }
                        ];
                        localStorage.setItem('simat_pemeliharaans', JSON.stringify(defaultList));
                        return defaultList.filter(p => this.isMatchAstap(p, astap));
                    }
                    try {
                        const list = JSON.parse(stored);
                        return list.filter(p => this.isMatchAstap(p, astap));
                    } catch(e) {
                        return [];
                    }
                },

                isMatchAstap(pemeliharaan, astap) {
                    if (!pemeliharaan || !astap) return false;
                    const pNama = (pemeliharaan.nama || '').toLowerCase().trim();
                    const aNama = (astap.nama_barang || '').toLowerCase().trim();
                    const pKode = (pemeliharaan.kode_barang || '').toLowerCase().trim();
                    const aKode = (astap.kode_barang || '').toLowerCase().trim();

                    if (pKode && aKode && pKode === aKode) return true;
                    if (pNama && aNama) {
                        if (pNama === aNama || pNama.includes(aNama) || aNama.includes(pNama)) return true;
                        const words = aNama.split(' ').filter(w => w.length > 3);
                        return words.some(w => pNama.includes(w));
                    }
                    return false;
                },

                resetFilters() {
                    this.searchQuery = '';
                    this.categoryFilter = 'all';
                    this.kondisiFilter = 'all';
                    this.asalUsulFilter = 'all';
                    this.sumberDanaFilter = 'all';
                    this.tahunFilter = 'all';
                    this.triwulanFilter = 'all';
                    this.tutupBukuFilter = 'all';
                },

                astaps: window.__simatAstaps || [],

                // Hitung statistik kondisi dari registers suatu aset (Hanya 3 Kondisi: Baik, Kurang Baik, Rusak Berat)
                getKondisiStats(item) {
                    if (!item) return { total: 0, baik: 0, kurang_baik: 0, rusak_ringan: 0, rusak_berat: 0, pct_baik: 100, pct_kb: 0, pct_rr: 0, pct_rb: 0, kondisi_dominan: 'Baik', is_multi: false, text: 'Baik (100%)', badge_class: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30', dot_class: 'bg-emerald-400' };
                    const regs = this.getActiveRegisters(item);
                    const total = regs.length;
                    if (total === 0) {
                        const k = item.kondisi || item.kondisi_barang || item.spesifikasi_json?.aset_lain_kondisi || 'Baik';
                        const isKb = k === 'Kurang Baik' || k === 'KB' || k === 'Rusak Ringan' || k === 'RR';
                        const isRb = k === 'Rusak Berat' || k === 'RB' || k === 'Rusak' || String(k).includes('Rusak') || String(k).includes('Usang') || String(k).includes('Hilang');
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
                    const rb   = regs.filter(r => r.kondisi === 'Rusak Berat' || r.kondisi === 'RB' || r.kondisi === 'Rusak' || (r.kondisi && (r.kondisi.includes('Rusak') || r.kondisi.includes('Usang') || r.kondisi.includes('Hilang')))).length;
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
                        baik, kurang_baik: kb, rusak_ringan: 0, rusak_berat: rb,
                        pct_baik, pct_kb, pct_rr: 0, pct_rb,
                        kondisi_dominan: dominan,
                        is_multi: !isSingle,
                        parts,
                        text,
                        badge_class: badgeClass,
                        dot_class: dotClass
                    };
                },

                // Hitung statistik persentase kondisi untuk rincian item atau master ASTAP
                getRincianKondisiStats(astap, idx = 0, type = null) {
                    if (!astap) return { total: 0, text: 'Baik', pct_baik: 100, pct_kb: 0, pct_rb: 0, is_multi: false, badge_class: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30', dot_class: 'bg-emerald-400' };

                    let regs = this.getActiveRegisters(astap);
                    let items = [];

                    // Jika ada multi-item dalam spesifikasi_json dan type diberikan
                    if (type) {
                        if (type === 'tanah_items') items = this.getTanahItemsForDetail(astap);
                        else if (type === 'mesin_items') items = this.getMesinItemsForDetail(astap);
                        else if (type === 'gedung_items') items = this.getGedungItemsForDetail(astap);
                        else if (type === 'jaringan_items') items = this.getJaringanItemsForDetail(astap);
                        else if (type === 'lainnya_items') items = this.getLainnyaItemsForDetail(astap);
                        else if (type === 'kdp_items') items = this.getKdpItemsForDetail(astap);
                        else if (type === 'atb_items') items = this.getAtbItemsForDetail(astap);
                        else if (type === 'aset_lain_items') items = this.getAsetLainItemsForDetail(astap);

                        if (items && items.length > 0 && regs.length > 0) {
                            const qtyKeyMap = {
                                'tanah_items': 'tanah_jumlah_bidang',
                                'mesin_items': 'mesin_jumlah_barang',
                                'gedung_items': 'gedung_jumlah_bangunan',
                                'jaringan_items': 'jaringan_jumlah',
                                'lainnya_items': 'lainnya_jumlah_barang',
                                'kdp_items': 'kdp_jumlah_bangunan',
                                'atb_items': 'atb_jumlah',
                                'aset_lain_items': 'item_volume'
                            };
                            const qtyKey = qtyKeyMap[type] || 'jumlah';
                            
                            let start = 0;
                            for (let i = 0; i < idx && i < items.length; i++) {
                                start += Math.max(1, parseInt(items[i][qtyKey] || items[i].jumlah || 1));
                            }
                            const count = Math.max(1, parseInt(items[idx]?.[qtyKey] || items[idx]?.jumlah || 1));
                            regs = regs.slice(start, start + count);
                        }
                    }

                    const total = regs.length;
                    if (total === 0) {
                        let fallbackKondisi = 'Baik';
                        let it = null;
                        if (items && items[idx]) {
                            it = items[idx];
                        } else if (type && astap.spesifikasi_json) {
                            let spec = astap.spesifikasi_json;
                            if (typeof spec === 'string') {
                                try { spec = JSON.parse(spec); } catch(e) { spec = {}; }
                            }
                            if (spec && spec[type] && spec[type][idx]) {
                                it = spec[type][idx];
                            }
                        }
                        if (it) {
                            fallbackKondisi = it.tanah_kondisi || it.mesin_kondisi || it.gedung_kondisi || it.jaringan_kondisi || it.lainnya_kondisi || it.kdp_kondisi || it.atb_kondisi || astap.kondisi_barang || 'Baik';
                        } else {
                            fallbackKondisi = astap.kondisi_barang || 'Baik';
                        }
                        if (fallbackKondisi === 'B') fallbackKondisi = 'Baik';
                        if (fallbackKondisi === 'KB' || fallbackKondisi === 'RR' || fallbackKondisi === 'Rusak Ringan') fallbackKondisi = 'Kurang Baik';
                        if (fallbackKondisi === 'RB' || fallbackKondisi === 'Rusak') fallbackKondisi = 'Rusak Berat';

                        return {
                            total: 1,
                            baik: fallbackKondisi === 'Baik' ? 1 : 0,
                            kurang_baik: fallbackKondisi === 'Kurang Baik' ? 1 : 0,
                            rusak_berat: fallbackKondisi === 'Rusak Berat' ? 1 : 0,
                            pct_baik: fallbackKondisi === 'Baik' ? 100 : 0,
                            pct_kb: fallbackKondisi === 'Kurang Baik' ? 100 : 0,
                            pct_rb: fallbackKondisi === 'Rusak Berat' ? 100 : 0,
                            is_multi: false,
                            text: fallbackKondisi,
                            badge_class: fallbackKondisi === 'Baik' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30' :
                                        (fallbackKondisi === 'Kurang Baik' ? 'bg-amber-500/20 text-amber-300 border-amber-500/30' :
                                        'bg-rose-500/20 text-rose-300 border-rose-500/30'),
                            dot_class: fallbackKondisi === 'Baik' ? 'bg-emerald-400' :
                                      (fallbackKondisi === 'Kurang Baik' ? 'bg-amber-400' : 'bg-rose-400')
                        };
                    }

                    let baik = regs.filter(r => (r.kondisi || 'Baik') === 'Baik' || r.kondisi === 'B').length;
                    let kb   = regs.filter(r => r.kondisi === 'Kurang Baik' || r.kondisi === 'KB' || r.kondisi === 'Rusak Ringan' || r.kondisi === 'RR').length;
                    let rb   = regs.filter(r => r.kondisi === 'Rusak Berat' || r.kondisi === 'RB' || r.kondisi === 'Rusak').length;

                    if (baik === 0 && kb === 0 && rb === 0) {
                        baik = total;
                    }

                    const pct_baik = Math.round((baik / total) * 100);
                    const pct_kb   = Math.round((kb   / total) * 100);
                    const pct_rb   = Math.round((rb   / total) * 100);

                    const isSingle = (baik === total) || (kb === total) || (rb === total);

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
                    if (!text) text = 'Baik';

                    let badgeClass = 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30';
                    if (rb > 0 && rb >= baik && rb >= kb) {
                        badgeClass = 'bg-rose-500/20 text-rose-300 border-rose-500/30';
                    } else if (kb > 0 && kb >= baik) {
                        badgeClass = 'bg-amber-500/20 text-amber-300 border-amber-500/30';
                    } else if (!isSingle) {
                        badgeClass = 'bg-cyan-500/20 text-cyan-300 border-cyan-500/30';
                    }

                    let dotClass = pct_baik === 100 ? 'bg-emerald-400' : (pct_rb > 0 ? 'bg-rose-400' : 'bg-amber-400');

                    return {
                        total,
                        baik, kurang_baik: kb, rusak_berat: rb,
                        pct_baik, pct_kb, pct_rb,
                        is_multi: !isSingle,
                        parts,
                        text: text || 'Baik',
                        badge_class: badgeClass,
                        dot_class: dotClass
                    };
                },

                // Ambil info NIBAR terdaftar untuk kartu rincian spesifikasi (mendukung unit tunggal maupun rentang banyak unit)
                getRincianNibar(astap, idx = 0, type = null) {
                    if (!astap || !astap.registers) return null;
                    let regs = this.getActiveRegisters(astap);
                    if (regs.length === 0) return null;

                    if (type) {
                        let items = [];
                        if (type === 'tanah_items') items = this.getTanahItemsForDetail(astap);
                        else if (type === 'mesin_items') items = this.getMesinItemsForDetail(astap);
                        else if (type === 'gedung_items') items = this.getGedungItemsForDetail(astap);
                        else if (type === 'jaringan_items') items = this.getJaringanItemsForDetail(astap);
                        else if (type === 'lainnya_items') items = this.getLainnyaItemsForDetail(astap);
                        else if (type === 'kdp_items') items = this.getKdpItemsForDetail(astap);
                        else if (type === 'atb_items') items = this.getAtbItemsForDetail(astap);
                        else if (type === 'aset_lain_items') items = this.getAsetLainItemsForDetail(astap);

                        if (items && items.length > 0) {
                            const qtyKeyMap = {
                                'tanah_items': 'tanah_jumlah_bidang',
                                'mesin_items': 'mesin_jumlah_barang',
                                'gedung_items': 'gedung_jumlah_bangunan',
                                'jaringan_items': 'jaringan_jumlah',
                                'lainnya_items': 'lainnya_jumlah_barang',
                                'kdp_items': 'kdp_jumlah_bangunan',
                                'atb_items': 'atb_jumlah',
                                'aset_lain_items': 'item_volume'
                            };
                            const qtyKey = qtyKeyMap[type] || 'jumlah';

                            let start = 0;
                            for (let i = 0; i < idx && i < items.length; i++) {
                                start += Math.max(1, parseInt(items[i][qtyKey] || items[i].jumlah || 1));
                            }
                            const count = Math.max(1, parseInt(items[idx]?.[qtyKey] || items[idx]?.jumlah || 1));
                            regs = regs.slice(start, start + count);
                        }
                    }

                    if (!regs || regs.length === 0) return null;

                    const firstNibar = regs[0].nibar || regs[0].no_register || '';
                    if (!firstNibar) return null;

                    if (regs.length === 1) {
                        return {
                            label: 'NIBAR: ' + firstNibar,
                            tooltip: 'Unit Register NIBAR: ' + firstNibar,
                            is_range: false,
                            count: 1
                        };
                    }

                    const lastNibar = regs[regs.length - 1].nibar || regs[regs.length - 1].no_register || '';
                    if (!lastNibar || lastNibar === firstNibar) {
                        return {
                            label: 'NIBAR: ' + firstNibar,
                            tooltip: 'Unit Register NIBAR: ' + firstNibar,
                            is_range: false,
                            count: 1
                        };
                    }

                    // Ambil 7 digit terakhir sebagai nomor urut register penutup rentang
                    const lastSuffix = lastNibar.slice(-7);
                    return {
                        label: 'NIBAR: ' + firstNibar + ' - ' + lastSuffix,
                        tooltip: 'Rentang NIBAR: ' + firstNibar + ' s/d ' + lastNibar + ' (' + regs.length + ' Unit Aset)',
                        is_range: true,
                        count: regs.length
                    };
                },

                get filteredAstaps() {
                    const query = (this.searchQuery || '').toLowerCase();
                    return this.astaps.filter(item => {
                        const matchSearch = (item.nama_barang || '').toLowerCase().includes(query) || 
                                            (item.volume_satuan || '').toLowerCase().includes(query) ||
                                            (item.tahun_perolehan || '').toLowerCase().includes(query) ||
                                            (item.kode_barang || '').toLowerCase().includes(query) ||
                                            (item.merk || '').toLowerCase().includes(query);
                                            
                        let matchCategory = true;
                        if (this.categoryFilter !== 'all') {
                            const isExtracom = this.isItemExtracom(item);
                            const resolvedCat = typeof resolveItemCategory === 'function' ? resolveItemCategory(item) : item.category;
                            const isAsetLain = resolvedCat === 'ASET LAIN' || 
                                               item.category === 'ASET LAIN' || 
                                               item.category === 'ASET LAINNYA' || 
                                               item.category === 'ASET LAIN-LAIN' || 
                                               item.category === '1.5.4' || 
                                               (item.kode_barang && String(item.kode_barang).startsWith('1.5.4'));

                            if (this.categoryFilter === 'EXTRACOM') {
                                matchCategory = isExtracom;
                            } else if (this.categoryFilter === 'ASET LAIN') {
                                matchCategory = !isExtracom && isAsetLain;
                            } else {
                                if (isAsetLain) {
                                    matchCategory = false;
                                } else {
                                    matchCategory = !isExtracom && resolvedCat === this.categoryFilter;
                                }
                            }
                        }
                        // Filter kondisi: mencakup jika ada unit dengan kondisi tsb
                        const stats = this.getKondisiStats(item);
                        let matchKondisi = true;
                        if (this.kondisiFilter !== 'all') {
                            if (this.kondisiFilter === 'Baik') {
                                matchKondisi = stats.baik > 0 || stats.kondisi_dominan === 'Baik';
                            } else if (this.kondisiFilter === 'Kurang Baik') {
                                matchKondisi = stats.kurang_baik > 0 || stats.kondisi_dominan === 'Kurang Baik';
                            } else if (this.kondisiFilter === 'Rusak Berat') {
                                matchKondisi = stats.rusak_berat > 0 || stats.kondisi_dominan === 'Rusak Berat';
                            } else {
                                matchKondisi = stats.kondisi_dominan === this.kondisiFilter;
                            }
                        }
                        const matchAsalUsul = this.asalUsulFilter === 'all' || item.asal_usul === this.asalUsulFilter;
                        const matchTahun = this.tahunFilter === 'all' || String(item.tahun_perolehan) === String(this.tahunFilter);
                        
                        let matchTriwulan = true;
                        if (this.triwulanFilter !== 'all') {
                            const targetKey = this.triwulanFilter.replace(/[\s_]/g, '').toUpperCase();
                            const itemTw = (item.triwulan || 'TWI').replace(/[\s_]/g, '').toUpperCase();
                            matchTriwulan = (itemTw === targetKey) ||
                                      (targetKey === 'TWI' && itemTw === 'TW1') || (targetKey === 'TW1' && itemTw === 'TWI') ||
                                      (targetKey === 'TWII' && itemTw === 'TW2') || (targetKey === 'TW2' && itemTw === 'TWII') ||
                                      (targetKey === 'TWIII' && itemTw === 'TW3') || (targetKey === 'TW3' && itemTw === 'TWIII') ||
                                      (targetKey === 'TWIV' && itemTw === 'TW4') || (targetKey === 'TW4' && itemTw === 'TWIV');
                        }

                        let matchSumber = true;
                        if (this.sumberDanaFilter && this.sumberDanaFilter !== 'all') {
                            const isKemitraan = item.category === 'KEMITRAAN' || item.sumber_dana === 'kemitraan' || item.sumber_dana_raw === 'kemitraan' || !!item.kemitraan;
                            const isHibah = item.sumber_dana === 'hibah' || item.sumber_dana_raw === 'hibah' || item.jenis_reklas === 'HIBAH_MASUK' || item.jenis_reklas === 'HIBAH_KELUAR' || this.isHibahKeluar(item) || String(item.asal_usul || '').toUpperCase().includes('HIBAH');
                            const isBelanjaBarang = item.sumber_dana === 'belanja_barang' || item.sumber_dana_raw === 'belanja_barang' || item.sumber_dana === 'belanja_rekening' || (item.jenis_pengadaan && item.jenis_pengadaan.includes('barang'));
                            const isMutasiMasuk = item.sumber_dana === 'mutasi_eksternal' || item.sumber_dana === 'pelimpahan' || item.sumber_dana === 'pelimpahan_skpd' || item.sumber_dana === 'mutasi_masuk' || item.sumber_dana === 'mutasi' || item.sumber_dana_raw === 'mutasi_eksternal' || item.sumber_dana_raw === 'pelimpahan_skpd' || item.sumber_dana_raw === 'mutasi_masuk';
                            const isMutasiKeluar = item.jenis_reklas === 'MUTASI_EKSTERNAL' || !!item.is_mutasi_keluar_full || !!item.is_mutasi_keluar_partial || !!item.mutasi_keluar;

                            const isBmdDimanfaatkan = item.is_bmd_dimanfaatkan || item.kemitraan?.tipe_kemitraan === 'dimanfaatkan';
                            if (this.sumberDanaFilter === 'kemitraan') {
                                matchSumber = isKemitraan;
                            } else if (this.sumberDanaFilter === 'bmd_dimanfaatkan') {
                                matchSumber = isKemitraan && isBmdDimanfaatkan;
                            } else if (this.sumberDanaFilter === 'kemitraan_mitra') {
                                matchSumber = isKemitraan && !isBmdDimanfaatkan;
                            } else if (this.sumberDanaFilter === 'hibah') {
                                matchSumber = isHibah;
                            } else if (this.sumberDanaFilter === 'belanja_barang') {
                                matchSumber = isBelanjaBarang;
                            } else if (this.sumberDanaFilter === 'mutasi_eksternal_all' || this.sumberDanaFilter === 'mutasi_eksternal' || this.sumberDanaFilter === 'pelimpahan') {
                                matchSumber = isMutasiMasuk || isMutasiKeluar;
                            } else if (this.sumberDanaFilter === 'mutasi_eksternal_masuk') {
                                matchSumber = isMutasiMasuk;
                            } else if (this.sumberDanaFilter === 'mutasi_eksternal_keluar' || this.sumberDanaFilter === 'mutasi_keluar') {
                                matchSumber = isMutasiKeluar;
                            } else if (this.sumberDanaFilter === 'belanja_modal') {
                                matchSumber = !isKemitraan && !isHibah && !isBelanjaBarang && !isMutasiMasuk && !isMutasiKeluar;
                            }
                        }

                        let matchTutupBuku = true;
                        if (this.tutupBukuFilter === 'locked') {
                            matchTutupBuku = this.isItemLocked(item);
                        } else if (this.tutupBukuFilter === 'unlocked') {
                            matchTutupBuku = !this.isItemLocked(item);
                        }

                        return matchSearch && matchCategory && matchKondisi && matchAsalUsul && matchTahun && matchTriwulan && matchSumber && matchTutupBuku;
                    });
                },

                get filteredRegisters() {
                    if (!this.selectedAstapDetail || !this.selectedAstapDetail.registers) return [];
                    const query = (this.detailSearchQuery || '').toLowerCase().trim();
                    const filtered = this.selectedAstapDetail.registers.filter(reg => {
                        const matchKondisi = this.detailKondisiFilter === 'all' || reg.kondisi === this.detailKondisiFilter;
                        
                        let matchPenempatan = true;
                        if (this.detailPenempatanFilter === 'sudah') {
                            matchPenempatan = this.isRegisterPlacedInUnit(reg);
                        } else if (this.detailPenempatanFilter === 'belum') {
                            matchPenempatan = !this.isRegisterPlacedInUnit(reg);
                        }

                        const matchQuery = !query || 
                            (reg.nibar || '').toLowerCase().includes(query) ||
                            (reg.no_register || '').toLowerCase().includes(query) ||
                            (reg.ruang_pemegang || '').toLowerCase().includes(query);

                        return matchKondisi && matchPenempatan && matchQuery;
                    });

                    // Pastikan selalu terurut berdasarkan nomor urut NIBAR ascending (0001 di paling atas)
                    return filtered.sort((a, b) => {
                        const numA = a.no_register_int || parseInt((a.nibar || a.no_register || '').slice(-7)) || 0;
                        const numB = b.no_register_int || parseInt((b.nibar || b.no_register || '').slice(-7)) || 0;
                        if (numA !== numB) return numA - numB;
                        return (a.nibar || a.no_register || '').localeCompare(b.nibar || b.no_register || '');
                    });
                },

                downloadQrCode(item) {
                    const riwayat = this.getRiwayatServis(item);
                    let riwayatText = 'Tidak Ada Riwayat Perbaikan';
                    if (riwayat && riwayat.length > 0) {
                        riwayatText = riwayat.length + ' Kali Perbaikan (Terakhir: ' + riwayat[0].jenis + ' - ' + riwayat[0].status + ')';
                    }

                    this.selectedQrItem = {
                        kode_barang: item.kode_barang,
                        nama_barang: item.nama_barang,
                        category: item.category,
                        tahun_perolehan: item.tahun_perolehan,
                        ruang_pemegang: item.letak_lokasi || 'Gudang Aset Utama / Belum Ditempatkan',
                        kondisi: item.kondisi || 'Baik',
                        riwayat_servis: riwayatText
                    };
                    this.showQrModal = true;
                    this.generateQrImage(this.selectedQrItem);
                },

                downloadQrCodeNibar(reg, astap) {
                    const riwayat = this.getRiwayatServis(astap);
                    let riwayatText = 'Tidak Ada Riwayat Perbaikan';
                    if (riwayat && riwayat.length > 0) {
                        riwayatText = riwayat.length + ' Kali Perbaikan (Terakhir: ' + riwayat[0].jenis + ' - ' + riwayat[0].status + ')';
                    }

                    this.selectedQrItem = {
                        kode_barang: reg.nibar || (astap ? astap.kode_barang : 'ASET'),
                        nama_barang: (astap ? astap.nama_barang : 'Aset') + ' (Register ' + reg.no_register + ')',
                        category: astap ? astap.category : 'NIBAR',
                        tahun_perolehan: astap ? astap.tahun_perolehan : '-',
                        ruang_pemegang: reg.ruang_pemegang || 'Belum Ditempatkan / Di Gudang Aset',
                        kondisi: reg.kondisi || (astap ? astap.kondisi : 'Baik'),
                        riwayat_servis: riwayatText
                    };
                    this.showQrModal = true;
                    this.generateQrImage(this.selectedQrItem);
                },

                getQrPayloadUrl(item) {
                    if (!item) return '';
                    return window.location.origin + '/scan/' + encodeURIComponent(item.kode_barang || '');
                },

                getQrPayloadString(item) {
                    if (!item) return '';
                    return [
                        '=== SIMAT-RK RSUD DR. H. KOESNANDI ===',
                        '📦 Nama Barang : ' + (item.nama_barang || '-'),
                        '🏷️ NIBAR / Kode : ' + (item.kode_barang || '-'),
                        '📅 Thn Perolehan : ' + (item.tahun_perolehan || '-'),
                        '📍 Lokasi Penempatan: ' + (item.ruang_pemegang || 'Belum Ditempatkan'),
                        '⚙️ Kondisi Aset : ' + (item.kondisi || 'Baik'),
                        '🛠️ Riwayat Servis: ' + (item.riwayat_servis || 'Tidak Ada Riwayat Perbaikan'),
                        '---------------------------------------',
                        'Verifikasi Publik: ' + this.getQrPayloadUrl(item)
                    ].join('\n');
                },

                generateQrImage(item) {
                    if (!item) return;
                    this.isGeneratingQr = true;
                    this.qrDataUrl = '';
                    const scanUrl = this.getQrPayloadUrl(item);

                    const renderQr = () => {
                        if (window.QRCode && typeof window.QRCode.toDataURL === 'function') {
                            window.QRCode.toDataURL(scanUrl, {
                                width: 320,
                                margin: 2,
                                color: {
                                    dark: '#000000',
                                    light: '#ffffff'
                                },
                                errorCorrectionLevel: 'M'
                            }).then(url => {
                                this.qrDataUrl = url;
                                this.isGeneratingQr = false;
                            }).catch(err => {
                                console.error('Gagal generate QR Code lokal:', err);
                                this.qrDataUrl = typeof window.getQrCodeSvg === 'function' ? window.getQrCodeSvg(scanUrl, 2) : '';
                                this.isGeneratingQr = false;
                            });
                        } else {
                            this.qrDataUrl = typeof window.getQrCodeSvg === 'function' ? window.getQrCodeSvg(scanUrl, 2) : '';
                            this.isGeneratingQr = false;
                        }
                    };

                    if (this.$nextTick) {
                        this.$nextTick(() => renderQr());
                    } else {
                        setTimeout(renderQr, 50);
                    }
                },

                downloadQrImage() {
                    if (!this.selectedQrItem || !this.qrDataUrl) return;
                    const cleanFilename = 'QR_CODE_' + (this.selectedQrItem.kode_barang || 'ASET').replace(/[\/\.\s]/g, '_') + '.png';

                    if (this.qrDataUrl.startsWith('data:image/')) {
                        const a = document.createElement('a');
                        a.style.display = 'none';
                        a.href = this.qrDataUrl;
                        a.download = cleanFilename;
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        return;
                    }

                    // Fallback jika berupa external url
                    fetch(this.qrDataUrl)
                        .then(res => res.blob())
                        .then(blob => {
                            const url = window.URL.createObjectURL(blob);
                            const a = document.createElement('a');
                            a.style.display = 'none';
                            a.href = url;
                            a.download = cleanFilename;
                            document.body.appendChild(a);
                            a.click();
                            window.URL.revokeObjectURL(url);
                        })
                        .catch(() => {
                            window.open(this.qrDataUrl, '_blank');
                        });
                },

                downloadExcel() {
                    this.openExportModal();
                },

                openEdit(item) {
                    if (!item || !item.id) return;
                    window.location.href = '/astap/' + item.id + '/edit';
                },

                init() {
                    const params = new URLSearchParams(window.location.search);
                    const openReklasId = params.get('open_reklas');
                    const searchParam = params.get('search');
                    const returnToParam = params.get('returnTo');
                    const tutupBukuParam = params.get('tutup_buku');
                    if (returnToParam && returnToParam.startsWith('/')) {
                        this.reklasReturnToUrl = returnToParam;
                    }
                    if (searchParam && typeof this.searchQuery !== 'undefined') {
                        this.searchQuery = decodeURIComponent(searchParam);
                    }
                    if (tutupBukuParam === 'locked' || tutupBukuParam === 'unlocked') {
                        this.tutupBukuFilter = tutupBukuParam;
                        this.tahunFilter = 'all';
                    }
                    const exportParam = params.get('export');
                    if (exportParam === 'kemitraan') {
                        setTimeout(() => {
                            this.openExportModal();
                            this.exportSumberDana = 'kemitraan';
                        }, 350);
                    } else if (exportParam === 'mutasi' || exportParam === 'mutasi_eksternal' || exportParam === 'mutasi_masuk') {
                        setTimeout(() => {
                            this.openExportModal();
                            this.exportSumberDana = 'mutasi_eksternal';
                        }, 350);
                    } else if (exportParam) {
                        setTimeout(() => {
                            this.openExportModal();
                        }, 350);
                    }
                    if (openReklasId) {
                        if (typeof this.tahunFilter !== 'undefined') {
                            this.tahunFilter = 'all';
                        }
                        const target = (this.astaps || []).find(a => String(a.id) === String(openReklasId));
                        if (target) {
                            setTimeout(() => {
                                this.openReklas(target);
                            }, 350);
                        }
                        // Bersihkan parameter open_reklas, search, dan returnTo dari URL browser agar saat reload tidak mengunci modal atau filter
                        try {
                            const cleanUrl = new URL(window.location.href);
                            cleanUrl.searchParams.delete('open_reklas');
                            cleanUrl.searchParams.delete('search');
                            cleanUrl.searchParams.delete('returnTo');
                            window.history.replaceState({}, document.title, cleanUrl.pathname + (cleanUrl.search ? cleanUrl.search : ''));
                        } catch(e) {}
                    }

                    // Direct Target Navigation dari Reklasifikasi Detail Modal (astap_id / highlight_id / open_detail)
                    const targetAstapId = params.get('astap_id') || params.get('highlight_id') || params.get('open_detail');
                    if (targetAstapId) {
                        const target = (this.astaps || []).find(a => String(a.id) === String(targetAstapId));
                        if (target) {
                            if (target.tahun_perolehan && this.tahunFilter !== 'all' && String(this.tahunFilter) !== String(target.tahun_perolehan)) {
                                this.tahunFilter = String(target.tahun_perolehan);
                            }
                            this.categoryFilter = 'all';
                            this.kondisiFilter = 'all';
                            this.asalUsulFilter = 'all';
                            this.sumberDanaFilter = 'all';
                            this.triwulanFilter = 'all';
                            this.tutupBukuFilter = 'all';
                            this.searchQuery = '';
                            this.highlightedAstapId = target.id;

                            // Jika parameter open_detail dikirim, otomatis buka modal detail aset
                            if (params.get('open_detail')) {
                                setTimeout(() => {
                                    this.openDetail(target);
                                }, 350);
                            }

                            // Smooth scroll langsung ke posisi baris tabel
                            setTimeout(() => {
                                const rowEl = document.getElementById('astap-row-' + target.id);
                                if (rowEl) {
                                    rowEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                }
                            }, 500);

                            // Hilangkan highlight visual setelah 6 detik
                            setTimeout(() => {
                                this.highlightedAstapId = null;
                            }, 6000);
                        }
                    } else if (tutupBukuParam || searchParam || window.location.hash === '#tabel-astap') {
                        setTimeout(() => {
                            const tblEl = document.getElementById('tabel-astap');
                            if (tblEl) {
                                tblEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            }
                        }, 300);
                    }

                    // Inisialisasi status Tutup Buku BMD (Rekon BPKAD)
                    this.fetchTutupBukuStatus(new Date().getFullYear());
                    if (this.tahunFilter !== 'all') {
                        this.fetchTutupBukuStatus(parseInt(this.tahunFilter));
                    }
                }
            };
        }
    </script>