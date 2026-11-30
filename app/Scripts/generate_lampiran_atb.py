import sys
import os
import json

# Pastikan user site-packages selalu terbaca meskipun dijalankan dari web server PHP tanpa APPDATA
for _extra_site in [
    r"C:\Users\Windows\AppData\Roaming\Python\Python314\site-packages",
    os.path.join(os.path.expanduser("~"), "AppData", "Roaming", "Python", f"Python{sys.version_info.major}{sys.version_info.minor}", "site-packages"),
]:
    if os.path.isdir(_extra_site) and _extra_site not in sys.path:
        sys.path.insert(0, _extra_site)

import openpyxl
from openpyxl.styles import Font, Alignment, Border, Side, PatternFill
from openpyxl.utils import get_column_letter

def int_to_roman(num: int) -> str:
    romans = [(10, "X"), (9, "IX"), (5, "V"), (4, "IV"), (1, "I")]
    res = ""
    for val, sym in romans:
        while num >= val:
            res += sym
            num -= val
    return res

def main():
    if len(sys.argv) < 2:
        raise ValueError("Output path argument is required.")
    out_path = sys.argv[1]
    payload = json.load(sys.stdin)

    year_label = str(payload.get("yearLabel", "2026"))
    prev_year_label = str(payload.get("prevYearLabel", "2025"))
    tw_short = str(payload.get("twShort", "Tahunan"))
    periode_title = str(payload.get("periodeTitle", f"TAHUN ANGGARAN {year_label}"))
    end_date_label = str(payload.get("endDateLabel", f"31 DESEMBER {year_label}"))
    sign_date = str(payload.get("signDate", f"Bondowoso, 31 Desember {year_label}"))
    signatories = payload.get("signatories", {})
    main_items = payload.get("mainItems", [])
    other_items = payload.get("otherItems", [])

    wb = openpyxl.Workbook()
    default_ws = wb.active

    FONT_FAMILY = "Arial"
    font_title = Font(name=FONT_FAMILY, size=12, bold=True)
    font_subtitle = Font(name=FONT_FAMILY, size=11, bold=True)
    font_header = Font(name=FONT_FAMILY, size=10, bold=True)
    font_regular = Font(name=FONT_FAMILY, size=10, bold=False)
    font_bold = Font(name=FONT_FAMILY, size=10, bold=True)
    font_small = Font(name=FONT_FAMILY, size=9, bold=False)

    fill_gray = PatternFill(start_color="FFD9D9D9", end_color="FFD9D9D9", fill_type="solid")
    fill_subgray = PatternFill(start_color="FFEDEDED", end_color="FFEDEDED", fill_type="solid")
    thin_side = Side(border_style="thin", color="000000")
    border_thin = Border(left=thin_side, right=thin_side, top=thin_side, bottom=thin_side)

    align_center = Alignment(horizontal="center", vertical="center", wrap_text=True)
    align_left = Alignment(horizontal="left", vertical="center", wrap_text=True)
    align_right = Alignment(horizontal="right", vertical="center", wrap_text=True)
    NUMFMT_RP = "#,##0"

    def apply_border_range(ws, min_col, min_row, max_col, max_row):
        for r in range(min_row, max_row + 1):
            for c in range(min_col, max_col + 1):
                ws.cell(row=r, column=c).border = border_thin

    def build_pembatas(tab_title, main_title, items):
        ws = wb.create_sheet(title=tab_title[:31])
        ws.merge_cells("A1:B1")
        ws["A1"].value = main_title
        ws["A1"].font = Font(name=FONT_FAMILY, size=14, bold=True)
        ws["A1"].alignment = align_center
        ws.row_dimensions[1].height = 30
        for idx, text in enumerate(items, start=1):
            r = idx + 2
            ca = ws.cell(row=r, column=1, value=f"{idx}.")
            cb = ws.cell(row=r, column=2, value=text)
            ca.font = font_bold
            cb.font = font_regular
            ca.alignment = align_center
            cb.alignment = align_left
            ca.border = border_thin
            cb.border = border_thin
            ws.row_dimensions[r].height = 24
        ws.column_dimensions["A"].width = 6
        ws.column_dimensions["B"].width = 68

    def apply_kop(ws, max_col_let, line3_title):
        for i, t in enumerate([
            "PEMERINTAH KABUPATEN BONDOWOSO",
            "RUMAH SAKIT UMUM DAERAH dr. H. KOESNADI",
            line3_title,
            periode_title,
        ], start=1):
            ws.merge_cells(f"A{i}:{max_col_let}{i}")
            c = ws[f"A{i}"]
            c.value = t
            c.font = font_title if i <= 2 else font_subtitle
            c.alignment = align_center
            ws.row_dimensions[i].height = 20

    def apply_two_party_signatures(ws, start_row, left_col, right_col):
        ws.cell(row=start_row, column=left_col, value="MENGETAHUI,").font = font_regular
        ws.cell(row=start_row + 1, column=left_col, value="DIREKTUR RSUD dr. H. KOESNADI BONDOWOSO").font = font_bold
        ws.cell(row=start_row + 5, column=left_col, value=signatories.get("direktur_nama", "dr. YUSPRIANSYAH, Sp.B")).font = Font(name=FONT_FAMILY, size=10, bold=True, underline="single")
        ws.cell(row=start_row + 6, column=left_col, value=signatories.get("direktur_pangkat", "Pembina Utama Muda")).font = font_regular
        ws.cell(row=start_row + 7, column=left_col, value="NIP. " + signatories.get("direktur_nip", "19700101 200003 1 001")).font = font_regular

        ws.cell(row=start_row, column=right_col, value=sign_date).font = font_regular
        ws.cell(row=start_row + 1, column=right_col, value="PENGURUS BARANG ASET").font = font_bold
        ws.cell(row=start_row + 5, column=right_col, value=signatories.get("pengurus_nama", "BUDI HARTONO, S.Sos")).font = Font(name=FONT_FAMILY, size=10, bold=True, underline="single")
        ws.cell(row=start_row + 6, column=right_col, value="NIP. " + signatories.get("pengurus_nip", "19760229 200801 1 010")).font = font_regular

        for r in range(start_row, start_row + 8):
            ws.cell(row=r, column=left_col).alignment = align_center
            ws.cell(row=r, column=right_col).alignment = align_center

    # 1-3. Pembatas
    build_pembatas("Pembatas TW.1", "LAPORAN ASET TETAP TW.I", [
        "LRA Sub Rincian Objek Triwulan 1 & Maping LRA",
        "BAST SIPENERBANG TW.I",
        "Daftar Penambahan Aset Tetap TW.I",
        "Daftar Pengurangan Aset Tetap TW.I",
        "Reklasifikasi Aset Tetap",
        "Rekap Mutasi Aset Tetap (Excel) TW.I",
        "Daftar Penambahan Aset Extracomp & Pengurangan Aset Extracomp TW.I",
    ])
    build_pembatas("Pembatas TW.2", "LAPORAN ASET TETAP TW.II", [
        "LRA Sub Rincian Objek Triwulan II & Maping LRA",
        "BAST SIPENERBANG TW.II",
        "Daftar Penambahan Aset Tetap TW.II",
        "Daftar Pengurangan Aset Tetap TW.II",
        "Reklasifikasi Aset Tetap",
        "Rekap Mutasi Aset Tetap (Excel) TW.II",
        "Daftar Penambahan Aset Extracomp & Pengurangan Aset Extracomp TW.II",
        "Daftar Penambahan ATB & Pengurangan ATB TW.II",
    ])
    build_pembatas("Pembatas Baru", "ASET TIDAK BERWUJUD", [
        f"Daftar Aset Tidak Berwujud T.A {year_label} (excel)",
        f"Daftar Aset Tidak Berwujud Lain-Lain T.A {year_label} (excel)",
        f"Amortisasi Aset Tidak Berwujud T.A {year_label} (excel)",
        f"Tabel Kuisioner T.A {year_label} (excel)",
    ])

    def build_daftar_sheet(tab_name, line3_title, items, min_three_blank):
        ws = wb.create_sheet(title=tab_name[:31])
        apply_kop(ws, "F", line3_title)
        headers = [
            "NO", "URAIAN",
            f"SALDO PER 31 DES {prev_year_label}",
            f"PENAMBAHAN {year_label}",
            f"PENGURANGAN {year_label}",
            f"SALDO PER 31 DES {year_label}",
        ]
        nums = ["(1)", "(2)", "(3)", "(4)", "(5)", "6=(3+4-5)"]
        for c_idx, (h, n) in enumerate(zip(headers, nums), start=1):
            ch = ws.cell(row=6, column=c_idx, value=h)
            ch.font = font_header
            ch.fill = fill_gray
            ch.alignment = align_center
            cn = ws.cell(row=7, column=c_idx, value=n)
            cn.font = font_bold
            cn.fill = fill_subgray
            cn.alignment = align_center
        ws.row_dimensions[6].height = 30
        ws.row_dimensions[7].height = 20

        row_count = len(items)
        if min_three_blank and row_count < 3:
            row_count = 3
        elif not min_three_blank and row_count == 0:
            row_count = 1

        for i in range(row_count):
            r = 8 + i
            it = items[i] if i < len(items) else None
            ws.cell(row=r, column=1, value=i + 1).alignment = align_center
            ws.cell(row=r, column=2, value=it["uraian"] if it else "").alignment = align_left
            ws.cell(row=r, column=3, value=float(it["saldo_awal"]) if it else 0).number_format = NUMFMT_RP
            ws.cell(row=r, column=4, value=float(it["penambahan"]) if it else 0).number_format = NUMFMT_RP
            ws.cell(row=r, column=5, value=float(it["pengurangan"]) if it else 0).number_format = NUMFMT_RP
            ws.cell(row=r, column=6, value=f"=C{r}+D{r}-E{r}").number_format = NUMFMT_RP
            for c_idx in range(1, 7):
                ws.cell(row=r, column=c_idx).font = font_regular
                if c_idx >= 3:
                    ws.cell(row=r, column=c_idx).alignment = align_right
            ws.row_dimensions[r].height = 24

        end_r = 8 + row_count - 1
        tot_r = end_r + 1
        ws.merge_cells(f"A{tot_r}:B{tot_r}")
        ws[f"A{tot_r}"].value = "JUMLAH"
        ws[f"A{tot_r}"].font = font_bold
        ws[f"A{tot_r}"].alignment = align_center
        for c_idx, col_let in [(3, "C"), (4, "D"), (5, "E"), (6, "F")]:
            c = ws.cell(row=tot_r, column=c_idx, value=f"=SUM({col_let}8:{col_let}{end_r})")
            c.font = font_bold
            c.alignment = align_right
            c.number_format = NUMFMT_RP
        for c_idx in range(1, 7):
            ws.cell(row=tot_r, column=c_idx).fill = fill_gray
        ws.row_dimensions[tot_r].height = 24
        apply_border_range(ws, 1, 6, 6, tot_r)
        apply_two_party_signatures(ws, tot_r + 2, 2, 6)
        for col_let, w in [("A", 6), ("B", 52), ("C", 22), ("D", 20), ("E", 20), ("F", 24)]:
            ws.column_dimensions[col_let].width = w
        return ws

    # 4 & 5. Daftar ATB & ATB Lain-Lain
    sheet4_title = f"1. Aset Tdk Berwujud RSUD-{year_label}"[:31]
    build_daftar_sheet(sheet4_title, "DAFTAR ASET TIDAK BERWUJUD", main_items, False)
    build_daftar_sheet("2. Aset Tdk Berwujud Lain2 RSUD", "DAFTAR ASET TIDAK BERWUJUD LAIN LAIN", other_items, True)

    # 6. Amortisasi ATB
    ws6 = wb.create_sheet(title=f"3. Amortisasi ATB RSUD-{year_label}"[:31])
    apply_kop(ws6, "G", "AMORTISASI ASET TIDAK BERWUJUD")
    ws6.merge_cells("A6:A7")
    ws6.merge_cells("B6:B7")
    ws6.merge_cells("C6:C7")
    ws6.merge_cells("D6:E6")
    ws6.merge_cells("F6:F7")
    ws6.merge_cells("G6:G7")
    ws6.merge_cells("D8:E8")

    ws6["A6"].value = "NO"
    ws6["B6"].value = "URAIAN"
    ws6["C6"].value = f"AKUMULASI AMORTISASI PER 31 DESEMBER {prev_year_label}"
    ws6["D6"].value = f"PENAMBAHAN {year_label}"
    ws6["D7"].value = "KOREKSI"
    ws6["E7"].value = "BEBAN"
    ws6["F6"].value = f"PENGURANGAN {year_label}"
    ws6["G6"].value = f"AKUMULASI AMORTISASI S.D {end_date_label}"
    for col_let, num_lbl in [("A", "(1)"), ("B", "(2)"), ("C", "(3)"), ("D", "(4)"), ("F", "(5)"), ("G", "6=(3+4-5)")]:
        ws6[f"{col_let}8"].value = num_lbl
    for r in (6, 7):
        for c_idx in range(1, 8):
            c = ws6.cell(row=r, column=c_idx)
            c.font = font_header
            c.fill = fill_gray
            c.alignment = align_center
    for c_idx in range(1, 8):
        c = ws6.cell(row=8, column=c_idx)
        c.font = font_bold
        c.fill = fill_subgray
        c.alignment = align_center
    ws6.row_dimensions[6].height = 24
    ws6.row_dimensions[7].height = 22
    ws6.row_dimensions[8].height = 20

    safe_s4 = sheet4_title.replace("'", "''")
    row_count_6 = max(1, len(main_items))
    for i in range(row_count_6):
        r = 9 + i
        src_r = 8 + i
        it = main_items[i] if i < len(main_items) else None
        masih_aktif = bool(it["masih_aktif"]) if it else False
        umur = max(0, int(year_label) - int(it["tahun"])) if it else 0
        basis = (float(it["saldo_awal"]) + float(it["penambahan"])) if it else 0.0
        akum_prev = round(basis * min(1.0, umur / 5.0)) if (it and umur > 0) else 0.0

        ws6.cell(row=r, column=1, value=f"='{safe_s4}'!A{src_r}").alignment = align_center
        ws6.cell(row=r, column=2, value=f"='{safe_s4}'!B{src_r}").alignment = align_left
        ws6.cell(row=r, column=3, value=akum_prev).number_format = NUMFMT_RP
        ws6.cell(row=r, column=4, value=0).number_format = NUMFMT_RP
        ws6.cell(row=r, column=5, value=(f"='{safe_s4}'!F{src_r}/5" if masih_aktif else 0)).number_format = NUMFMT_RP
        ws6.cell(row=r, column=6, value=0).number_format = NUMFMT_RP
        ws6.cell(row=r, column=7, value=f"=C{r}+D{r}+E{r}-F{r}").number_format = NUMFMT_RP
        for c_idx in range(1, 8):
            ws6.cell(row=r, column=c_idx).font = font_regular
            if c_idx >= 3:
                ws6.cell(row=r, column=c_idx).alignment = align_right
        ws6.row_dimensions[r].height = 24

    end_r6 = 9 + row_count_6 - 1
    tot_r6 = end_r6 + 1
    ws6.merge_cells(f"A{tot_r6}:B{tot_r6}")
    ws6[f"A{tot_r6}"].value = "JUMLAH"
    ws6[f"A{tot_r6}"].font = font_bold
    ws6[f"A{tot_r6}"].alignment = align_center
    for c_idx, col_let in [(3, "C"), (4, "D"), (5, "E"), (6, "F"), (7, "G")]:
        c = ws6.cell(row=tot_r6, column=c_idx, value=f"=SUM({col_let}9:{col_let}{end_r6})")
        c.font = font_bold
        c.alignment = align_right
        c.number_format = NUMFMT_RP
    for c_idx in range(1, 8):
        ws6.cell(row=tot_r6, column=c_idx).fill = fill_gray
    ws6.row_dimensions[tot_r6].height = 24
    apply_border_range(ws6, 1, 6, 7, tot_r6)
    apply_two_party_signatures(ws6, tot_r6 + 2, 2, 7)
    for col_let, w in [("A", 6), ("B", 50), ("C", 24), ("D", 16), ("E", 18), ("F", 18), ("G", 24)]:
        ws6.column_dimensions[col_let].width = w

    # 7. Kuisioner ATB
    ws7 = wb.create_sheet(title=f"4.Kuisioner ATB RSUD-{tw_short}"[:31])
    total_blocks = max(12, len(main_items))
    max_col_7 = 2 + (total_blocks * 3)
    max_col_7_let = get_column_letter(max_col_7)

    for r, txt in [(1, "TABEL KUISIONER"), (2, "AKTIVA TAK BERWUJUD (ATB)"), (3, periode_title)]:
        ws7.merge_cells(f"A{r}:{max_col_7_let}{r}")
        c = ws7[f"A{r}"]
        c.value = txt
        c.font = font_title if r <= 2 else font_subtitle
        c.alignment = align_center
        ws7.row_dimensions[r].height = 20

    ws7.merge_cells(f"A4:{max_col_7_let}4")
    ws7["A4"].value = "SKPD : RSUD dr. H. KOESNADI"
    ws7["A4"].font = font_bold
    ws7["A4"].alignment = align_left
    ws7.row_dimensions[4].height = 20

    ws7["A6"].value = "NO"
    ws7["B6"].value = "PERTANYAAN"
    for c_i in (1, 2):
        c = ws7.cell(row=6, column=c_i)
        c.font = font_header
        c.fill = fill_gray
        c.alignment = align_center
        c.border = border_thin
    ws7.row_dimensions[6].height = 24
    ws7.column_dimensions["A"].width = 5
    ws7.column_dimensions["B"].width = 44

    for b in range(total_blocks):
        sp_col = 3 + (b * 3)
        c1, c2 = sp_col + 1, sp_col + 2
        ws7.column_dimensions[get_column_letter(sp_col)].width = 2.5
        ws7.column_dimensions[get_column_letter(c1)].width = 5
        ws7.column_dimensions[get_column_letter(c2)].width = 24
        ws7.merge_cells(start_row=6, start_column=c1, end_row=6, end_column=c2)
        hc = ws7.cell(row=6, column=c1, value=f"ATB {int_to_roman(b + 1)}")
        hc.font = font_header
        hc.fill = fill_gray
        hc.alignment = align_center
        ws7.cell(row=6, column=c1).border = border_thin
        ws7.cell(row=6, column=c2).border = border_thin

    questions = [
        (1, "Nama Aktiva Tak Berwujud (ATB)", None, "nama"),
        (2, "Peruntukan/ Fungsi", None, "fungsi"),
        (3, "Jenis Aktiva Tak Berwujud (ATB)", ["Software", "Website", "Hak Paten", "Hak Cipta", "Merk Dagang", "Franchise", "Hasil Kajian", "Lainnya"], "jenis"),
        (4, "Tahun Perolehan", None, "tahun"),
        (5, "Nilai Perolehan", None, "nilai"),
        (6, "Cara Perolehan", ["Pembelian", "Kerjasama", "Pertukaran", "Hibah", "Warisan Budaya", "Pengembangan internal", "Lainnya"], "cara"),
        (7, "Status Kepemilikan", ["Milik Sendiri", "Pinjaman", "Lainnya"], "milik"),
        (8, "Dokumen Pengadaan", ["Ada dan lengkap", "Ada tapi kurang lengkap", "Tidak ada"], "dok"),
        (9, "Masa Manfaat", ["........Bulan", "5 Tahun", "Tidak terbatas"], "masa"),
        (10, "Apakah ada biaya pemeliharaan rutin agar dapat berfungsi normal ?", ["Ya", "Tidak"], "pelihara"),
        (11, 'Bila "Ya" , berapa kali periode pemeliharaannya ?', ["Bulanan", "Tahunan"], "periode"),
        (12, "Apakah sampai saat ini ATB tsb masih dipakai ?", ["Ya", "Tidak"], "pakai"),
        (13, "Apabila sudah tidak terpakai, sejak kapan ATB tsb dihentikan penggunaannya?", ["tanggal, bulan, tahun"], "henti_tgl"),
        (14, "Alasan/penyebab ATB dihentikan penggunaannya.", None, "henti_alasan"),
    ]

    cur_row = 7
    for q_no, q_text, opts, q_key in questions:
        num_rows = len(opts) if opts else 1
        end_row = cur_row + num_rows - 1
        if num_rows > 1:
            ws7.merge_cells(start_row=cur_row, start_column=1, end_row=end_row, end_column=1)
            ws7.merge_cells(start_row=cur_row, start_column=2, end_row=end_row, end_column=2)
        ws7.cell(row=cur_row, column=1, value=q_no).font = font_bold
        ws7.cell(row=cur_row, column=1).alignment = align_center
        ws7.cell(row=cur_row, column=2, value=q_text).font = font_regular
        ws7.cell(row=cur_row, column=2).alignment = align_left
        for r_i in range(cur_row, end_row + 1):
            ws7.cell(row=r_i, column=1).border = border_thin
            ws7.cell(row=r_i, column=2).border = border_thin
            ws7.row_dimensions[r_i].height = 20 if num_rows > 1 else 26

        for b in range(total_blocks):
            sp_col = 3 + (b * 3)
            c1, c2 = sp_col + 1, sp_col + 2
            it = main_items[b] if b < len(main_items) else None
            if opts is None:
                cell_1 = ws7.cell(row=cur_row, column=c1)
                cell_2 = ws7.cell(row=cur_row, column=c2)
                if q_key == "nama":
                    ws7.merge_cells(start_row=cur_row, start_column=c1, end_row=cur_row, end_column=c2)
                    cell_1.value = it["uraian"] if it else "-"
                    cell_1.alignment = align_left
                elif q_key == "fungsi":
                    ws7.merge_cells(start_row=cur_row, start_column=c1, end_row=cur_row, end_column=c2)
                    cell_1.value = "Operasional Pelayanan & Manajemen RSUD" if it else "-"
                    cell_1.alignment = align_left
                elif q_key == "tahun":
                    ws7.merge_cells(start_row=cur_row, start_column=c1, end_row=cur_row, end_column=c2)
                    cell_1.value = it["tahun"] if it else "-"
                    cell_1.alignment = align_center
                elif q_key == "nilai":
                    cell_1.value = "Rp."
                    cell_1.alignment = align_center
                    cell_2.value = f"='{safe_s4}'!F{8 + b}" if it else 0
                    cell_2.number_format = NUMFMT_RP
                    cell_2.alignment = align_right
                elif q_key == "henti_alasan":
                    ws7.merge_cells(start_row=cur_row, start_column=c1, end_row=cur_row, end_column=c2)
                    cell_1.value = ("Masa manfaat berakhir / digantikan" if (it and not it["masih_aktif"]) else "-")
                    cell_1.alignment = align_left
                cell_1.font = font_small
                cell_2.font = font_small
                cell_1.border = border_thin
                cell_2.border = border_thin
            else:
                uraian_up = it["uraian"].upper() if it else ""
                sumber = str(it["sumber_dana"]).lower() if it else ""
                aktif = bool(it["masih_aktif"]) if it else True
                for o_idx, opt_label in enumerate(opts):
                    r_i = cur_row + o_idx
                    cell_1 = ws7.cell(row=r_i, column=c1)
                    cell_2 = ws7.cell(row=r_i, column=c2, value=opt_label)
                    mark = "-"
                    if it:
                        if q_key == "jenis" and (("WEBSITE" in uraian_up and opt_label == "Website") or ("WEBSITE" not in uraian_up and opt_label == "Software")):
                            mark = "√"
                        elif q_key == "cara" and ((sumber == "hibah" and opt_label == "Hibah") or (sumber != "hibah" and opt_label == "Pembelian")):
                            mark = "√"
                        elif q_key == "milik" and opt_label == "Milik Sendiri":
                            mark = "√"
                        elif q_key == "dok" and opt_label == "Ada dan lengkap":
                            mark = "√"
                        elif q_key == "masa" and opt_label == "5 Tahun":
                            mark = "√"
                        elif q_key == "pelihara" and opt_label == "Ya":
                            mark = "√"
                        elif q_key == "periode" and opt_label == "Tahunan":
                            mark = "√"
                        elif q_key == "pakai" and ((aktif and opt_label == "Ya") or (not aktif and opt_label == "Tidak")):
                            mark = "√"
                        elif q_key == "henti_tgl":
                            mark = "-" if aktif else "31/12/2025"
                    cell_1.value = mark
                    cell_1.font = font_bold if mark == "√" else font_small
                    cell_2.font = font_small
                    cell_1.alignment = align_center
                    cell_2.alignment = align_left
                    cell_1.border = border_thin
                    cell_2.border = border_thin
        cur_row = end_row + 1

    sig_start = max(96, cur_row + 4)
    mid_col = 17
    right_col_7 = max(20, max_col_7 - 3)
    ws7.cell(row=sig_start, column=2, value="Atasan Langsung").font = font_regular
    ws7.cell(row=sig_start + 1, column=2, value="Pengurus Barang Aset").font = font_bold
    ws7.cell(row=sig_start + 6, column=2, value="....................................................").font = Font(name=FONT_FAMILY, size=10, bold=True, underline="single")
    ws7.cell(row=sig_start + 7, column=2, value="NIP. ..........................................").font = font_regular

    ws7.cell(row=sig_start, column=mid_col, value="Mengetahui,").font = font_regular
    ws7.cell(row=sig_start + 1, column=mid_col, value="Direktur RSUD dr. H. Koesnandi").font = font_bold
    ws7.cell(row=sig_start + 6, column=mid_col, value=signatories.get("direktur_nama", "dr. YUSPRIANSYAH, Sp.B")).font = Font(name=FONT_FAMILY, size=10, bold=True, underline="single")
    ws7.cell(row=sig_start + 7, column=mid_col, value="NIP. " + signatories.get("direktur_nip", "19700101 200003 1 001")).font = font_regular

    ws7.cell(row=sig_start, column=right_col_7, value=sign_date).font = font_regular
    ws7.cell(row=sig_start + 1, column=right_col_7, value="Pengurus Barang Aset").font = font_bold
    ws7.cell(row=sig_start + 6, column=right_col_7, value=signatories.get("pengurus_nama", "BUDI HARTONO, S.Sos")).font = Font(name=FONT_FAMILY, size=10, bold=True, underline="single")
    ws7.cell(row=sig_start + 7, column=right_col_7, value="NIP. " + signatories.get("pengurus_nip", "19760229 200801 1 010")).font = font_regular

    for r_i in range(sig_start, sig_start + 8):
        for c_i in (2, mid_col, right_col_7):
            ws7.cell(row=r_i, column=c_i).alignment = align_center

    wb.remove(default_ws)
    wb.active = 3
    wb.save(out_path)

if __name__ == "__main__":
    main()
