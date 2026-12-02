import sys
import os
import json
import zipfile
import xml.etree.ElementTree as ET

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
    if hasattr(sys.stdin, "reconfigure"):
        sys.stdin.reconfigure(encoding="utf-8")
    payload = json.load(sys.stdin)

    is_all_years = bool(payload.get("isAllYears", False))
    year_int = int(payload.get("yearInt", 2026))
    year_label = str(payload.get("yearLabel", "2026"))
    year_tag = "All" if is_all_years else year_label
    prev_year_label = str(payload.get("prevYearLabel", "2025"))
    tw_short = str(payload.get("twShort", "Tahunan"))
    periode_title = str(payload.get("periodeTitle", f"TAHUN ANGGARAN {year_label}"))
    end_date_label = str(payload.get("endDateLabel", f"31 DESEMBER {year_label}"))
    sign_date = str(payload.get("signDate", f"Bondowoso, 31 Desember {year_label}"))
    signatories = payload.get("signatories", {})
    main_items = payload.get("mainItems", [])
    other_items = payload.get("otherItems", [])

    wb = openpyxl.Workbook()
    wb.calculation.calcMode = "auto"
    wb.calculation.fullCalcOnLoad = True
    default_ws = wb.active
    cached_values = {}  # {(sheet_title, "F8"): 630000.0}

    FONT_FAMILY = "Arial"
    font_title = Font(name=FONT_FAMILY, size=12, bold=True)
    font_subtitle = Font(name=FONT_FAMILY, size=11, bold=True)
    font_header = Font(name=FONT_FAMILY, size=10, bold=True)
    font_regular = Font(name=FONT_FAMILY, size=10, bold=False)
    font_bold = Font(name=FONT_FAMILY, size=10, bold=True)
    font_small = Font(name=FONT_FAMILY, size=9, bold=False)

    fill_gray = PatternFill(start_color="FFDFEBF7", end_color="FFDFEBF7", fill_type="solid")
    fill_subgray = PatternFill(start_color="FFEDEDED", end_color="FFEDEDED", fill_type="solid")
    fill_total = PatternFill(start_color="FFE2E8F0", end_color="FFE2E8F0", fill_type="solid")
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

        # Gabungkan 2 kolom terakhir (E:F atau F:G) untuk tanda tangan kanan agar tidak patah baris
        r_start_col = max(left_col + 1, right_col - 1)
        for offset in (0, 1, 5, 6):
            ws.merge_cells(start_row=start_row + offset, start_column=r_start_col, end_row=start_row + offset, end_column=right_col)

        ws.cell(row=start_row, column=r_start_col, value=sign_date).font = font_regular
        ws.cell(row=start_row + 1, column=r_start_col, value="PENGURUS BARANG ASET").font = font_bold
        ws.cell(row=start_row + 5, column=r_start_col, value=signatories.get("pengurus_nama", "BUDI HARTONO, S.Sos")).font = Font(name=FONT_FAMILY, size=10, bold=True, underline="single")
        ws.cell(row=start_row + 6, column=r_start_col, value="NIP. " + signatories.get("pengurus_nip", "19760229 200801 1 010")).font = font_regular

        for r in range(start_row, start_row + 8):
            ws.cell(row=r, column=left_col).alignment = align_center
            ws.cell(row=r, column=r_start_col).alignment = align_center
            ws.row_dimensions[r].height = 18

    def build_daftar_sheet(tab_name, line3_title, items, min_three_blank):
        ws = wb.create_sheet(title=tab_name[:31])
        apply_kop(ws, "F", line3_title)
        headers = [
            "NO", "URAIAN",
            f"SALDO PER 31 DES {prev_year_label}",
            f"PENAMBAHAN {year_int}",
            f"PENGURANGAN {year_int}",
            f"SALDO PER 31 DES {year_int}",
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
        ws.row_dimensions[6].height = 34
        ws.row_dimensions[7].height = 22

        row_count = len(items)
        if min_three_blank and row_count < 3:
            row_count = 3
        elif not min_three_blank and row_count == 0:
            row_count = 1

        sum_c, sum_d, sum_e, sum_f = 0.0, 0.0, 0.0, 0.0
        for i in range(row_count):
            r = 8 + i
            it = items[i] if i < len(items) else None
            s_val = float(it["saldo_awal"]) if it else 0.0
            p_val = float(it["penambahan"]) if it else 0.0
            k_val = float(it["pengurangan"]) if it else 0.0
            akhir_val = s_val + p_val - k_val
            sum_c += s_val
            sum_d += p_val
            sum_e += k_val
            sum_f += akhir_val

            ws.cell(row=r, column=1, value=i + 1).alignment = align_center
            ws.cell(row=r, column=2, value=it["uraian"] if it else "").alignment = align_left
            ws.cell(row=r, column=3, value=s_val).number_format = NUMFMT_RP
            ws.cell(row=r, column=4, value=p_val).number_format = NUMFMT_RP
            ws.cell(row=r, column=5, value=k_val).number_format = NUMFMT_RP
            ws.cell(row=r, column=6, value=f"=C{r}+D{r}-E{r}").number_format = NUMFMT_RP
            cached_values[(ws.title, f"F{r}")] = akhir_val
            for c_idx in range(1, 7):
                ws.cell(row=r, column=c_idx).font = font_regular
                if c_idx >= 3:
                    ws.cell(row=r, column=c_idx).alignment = align_right
            ws.row_dimensions[r].height = 25

        end_r = 8 + row_count - 1
        tot_r = end_r + 1
        ws.merge_cells(f"A{tot_r}:B{tot_r}")
        ws[f"A{tot_r}"].value = "JUMLAH"
        ws[f"A{tot_r}"].font = font_bold
        ws[f"A{tot_r}"].alignment = align_center
        for c_idx, col_let, tot_val in [(3, "C", sum_c), (4, "D", sum_d), (5, "E", sum_e), (6, "F", sum_f)]:
            c = ws.cell(row=tot_r, column=c_idx, value=f"=SUM({col_let}8:{col_let}{end_r})")
            c.font = font_bold
            c.alignment = align_right
            c.number_format = NUMFMT_RP
            cached_values[(ws.title, f"{col_let}{tot_r}")] = tot_val
        for c_idx in range(1, 7):
            ws.cell(row=tot_r, column=c_idx).fill = fill_total
        ws.row_dimensions[tot_r].height = 26
        apply_border_range(ws, 1, 6, 6, tot_r)
        apply_two_party_signatures(ws, tot_r + 2, 2, 6)
        for col_let, w in [("A", 6), ("B", 54), ("C", 24), ("D", 22), ("E", 22), ("F", 26)]:
            ws.column_dimensions[col_let].width = w
        return ws

    # 4 & 5. Daftar ATB & ATB Lain-Lain
    sheet4_title = f"1. Aset Tdk Berwujud RSUD-{year_tag}"[:31]
    build_daftar_sheet(sheet4_title, "DAFTAR ASET TIDAK BERWUJUD", main_items, False)
    build_daftar_sheet("2. Aset Tdk Berwujud Lain2 RSUD", "DAFTAR ASET TIDAK BERWUJUD LAIN LAIN", other_items, True)

    # 6. Amortisasi ATB
    ws6 = wb.create_sheet(title=f"3. Amortisasi ATB RSUD-{year_tag}"[:31])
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
    ws6["D6"].value = f"PENAMBAHAN {year_int}"
    ws6["D7"].value = "KOREKSI"
    ws6["E7"].value = "BEBAN"
    ws6["F6"].value = f"PENGURANGAN {year_int}"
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
    ws6.row_dimensions[6].height = 30
    ws6.row_dimensions[7].height = 24
    ws6.row_dimensions[8].height = 22

    safe_s4 = sheet4_title.replace("'", "''")
    row_count_6 = max(1, len(main_items))
    sum6_c, sum6_d, sum6_e, sum6_f, sum6_g = 0.0, 0.0, 0.0, 0.0, 0.0
    for i in range(row_count_6):
        r = 9 + i
        src_r = 8 + i
        it = main_items[i] if i < len(main_items) else None
        masih_aktif = bool(it["masih_aktif"]) if it else False
        rate_percent = float(it.get("rate_percent", 20.0)) if it else 20.0
        rate_ratio = max(0.0, min(1.0, rate_percent / 100.0))
        umur = max(0, year_int - int(it["tahun"])) if it else 0
        basis = (float(it["saldo_awal"]) + float(it["penambahan"])) if it else 0.0
        akhir_s4 = (float(it["saldo_awal"]) + float(it["penambahan"]) - float(it["pengurangan"])) if it else 0.0
        akum_prev = round(basis * min(1.0, umur * rate_ratio), 2) if (it and umur > 0 and rate_ratio > 0) else 0.0
        beban_val = round(min(max(0.0, akhir_s4 - akum_prev), akhir_s4 * rate_ratio), 2) if (it and masih_aktif and rate_ratio > 0) else 0.0
        akum_end = round(akum_prev + beban_val, 2)
        sum6_c += akum_prev
        sum6_e += beban_val
        sum6_g += akum_end

        ws6.cell(row=r, column=1, value=f"='{safe_s4}'!A{src_r}").alignment = align_center
        ws6.cell(row=r, column=2, value=f"='{safe_s4}'!B{src_r}").alignment = align_left
        cached_values[(ws6.title, f"A{r}")] = i + 1
        cached_values[(ws6.title, f"B{r}")] = it["uraian"] if it else ""
        ws6.cell(row=r, column=3, value=akum_prev).number_format = NUMFMT_RP
        ws6.cell(row=r, column=4, value=0).number_format = NUMFMT_RP
        ws6.cell(row=r, column=5, value=(f"='{safe_s4}'!F{src_r}*{rate_ratio}" if (masih_aktif and rate_ratio > 0) else 0)).number_format = NUMFMT_RP
        if masih_aktif:
            cached_values[(ws6.title, f"E{r}")] = beban_val
        ws6.cell(row=r, column=6, value=0).number_format = NUMFMT_RP
        ws6.cell(row=r, column=7, value=f"=C{r}+D{r}+E{r}-F{r}").number_format = NUMFMT_RP
        cached_values[(ws6.title, f"G{r}")] = akum_end
        for c_idx in range(1, 8):
            ws6.cell(row=r, column=c_idx).font = font_regular
            if c_idx >= 3:
                ws6.cell(row=r, column=c_idx).alignment = align_right
        ws6.row_dimensions[r].height = 25

    end_r6 = 9 + row_count_6 - 1
    tot_r6 = end_r6 + 1
    ws6.merge_cells(f"A{tot_r6}:B{tot_r6}")
    ws6[f"A{tot_r6}"].value = "JUMLAH"
    ws6[f"A{tot_r6}"].font = font_bold
    ws6[f"A{tot_r6}"].alignment = align_center
    for c_idx, col_let, tot_v in [(3, "C", sum6_c), (4, "D", sum6_d), (5, "E", sum6_e), (6, "F", sum6_f), (7, "G", sum6_g)]:
        c = ws6.cell(row=tot_r6, column=c_idx, value=f"=SUM({col_let}9:{col_let}{end_r6})")
        c.font = font_bold
        c.alignment = align_right
        c.number_format = NUMFMT_RP
        cached_values[(ws6.title, f"{col_let}{tot_r6}")] = tot_v
    for c_idx in range(1, 8):
        ws6.cell(row=tot_r6, column=c_idx).fill = fill_total
    ws6.row_dimensions[tot_r6].height = 26
    apply_border_range(ws6, 1, 6, 7, tot_r6)
    apply_two_party_signatures(ws6, tot_r6 + 2, 2, 7)
    for col_let, w in [("A", 7), ("B", 46), ("C", 30), ("D", 18), ("E", 20), ("F", 20), ("G", 30)]:
        ws6.column_dimensions[col_let].width = w

    wb.remove(default_ws)
    wb.active = 0
    sheet_index_map = {ws.title: f"xl/worksheets/sheet{idx + 1}.xml" for idx, ws in enumerate(wb.worksheets)}
    wb.save(out_path)
    inject_cached_formula_values(out_path, sheet_index_map, cached_values)


def inject_cached_formula_values(xlsx_path: str, sheet_index_map: dict, cached_values: dict) -> None:
    """Sisipkan cached value (<v>) pada sel formula agar langsung tampil di Excel Protected View / viewer."""
    if not cached_values:
        return
    by_xml = {}
    for (sheet_title, coord), val in cached_values.items():
        xml_path = sheet_index_map.get(sheet_title)
        if xml_path:
            by_xml.setdefault(xml_path, {})[coord] = val

    ns_main = "http://schemas.openxmlformats.org/spreadsheetml/2006/main"
    ET.register_namespace("", ns_main)
    tmp_zip = xlsx_path + ".tmp.zip"

    with zipfile.ZipFile(xlsx_path, "r") as zin, zipfile.ZipFile(tmp_zip, "w", zipfile.ZIP_DEFLATED) as zout:
        for item in zin.infolist():
            data = zin.read(item.filename)
            if item.filename in by_xml:
                coord_map = by_xml[item.filename]
                root = ET.fromstring(data)
                for c_el in root.findall(f".//{{{ns_main}}}c"):
                    ref = c_el.attrib.get("r")
                    if ref in coord_map:
                        val = coord_map[ref]
                        if isinstance(val, str):
                            c_el.attrib["t"] = "str"
                        else:
                            c_el.attrib.pop("t", None)
                        v_el = c_el.find(f"{{{ns_main}}}v")
                        if v_el is None:
                            v_el = ET.SubElement(c_el, f"{{{ns_main}}}v")
                        v_el.text = str(val)
                data = ET.tostring(root, encoding="utf-8", xml_declaration=True)
            zout.writestr(item, data)

    os.replace(tmp_zip, xlsx_path)

if __name__ == "__main__":
    main()
