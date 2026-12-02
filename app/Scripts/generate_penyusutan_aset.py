import sys
import os
import json

for _extra_site in [
    r"C:\Users\Windows\AppData\Roaming\Python\Python314\site-packages",
    os.path.join(os.path.expanduser("~"), "AppData", "Roaming", "Python", f"Python{sys.version_info.major}{sys.version_info.minor}", "site-packages"),
]:
    if os.path.isdir(_extra_site) and _extra_site not in sys.path:
        sys.path.insert(0, _extra_site)

import openpyxl
from openpyxl.styles import Font, Alignment, Border, Side, PatternFill
from openpyxl.utils import get_column_letter


def main():
    if len(sys.argv) < 2:
        raise ValueError("Output path argument is required.")
    out_path = sys.argv[1]
    if hasattr(sys.stdin, "reconfigure"):
        sys.stdin.reconfigure(encoding="utf-8")
    payload = json.load(sys.stdin)

    calc_year = int(payload.get("calcYear", 2026))
    prev_year = calc_year - 1
    periode_label = str(payload.get("periodeLabel", f"Tahun Anggaran {calc_year}"))
    filter_label = str(payload.get("filterLabel", "Semua Kategori"))
    rows = payload.get("rows", [])
    rekap = payload.get("rekapPerJenis", [])

    wb = openpyxl.Workbook()
    wb.calculation.calcMode = "auto"
    wb.calculation.fullCalcOnLoad = True

    font_title = Font(name="Arial", size=12, bold=True, color="FF0F172A")
    font_sub = Font(name="Arial", size=10, bold=False, color="FF334155")
    font_hdr = Font(name="Arial", size=10, bold=True, color="FFFFFFFF")
    font_reg = Font(name="Arial", size=9.5, bold=False, color="FF0F172A")
    font_bold = Font(name="Arial", size=10, bold=True, color="FF0F172A")

    fill_hdr = PatternFill(start_color="FF0F172A", end_color="FF0F172A", fill_type="solid")
    fill_alt = PatternFill(start_color="FFF8FAFC", end_color="FFF8FAFC", fill_type="solid")
    fill_tot = PatternFill(start_color="FFE2E8F0", end_color="FFE2E8F0", fill_type="solid")

    thin = Side(border_style="thin", color="FFCBD5E1")
    border_all = Border(left=thin, right=thin, top=thin, bottom=thin)

    align_c = Alignment(horizontal="center", vertical="center", wrap_text=True)
    align_l = Alignment(horizontal="left", vertical="center", wrap_text=True)
    align_r = Alignment(horizontal="right", vertical="center", wrap_text=True)
    num_rp = "#,##0"

    # =========================================================
    # SHEET 1: KERTAS KERJA PENYUSUTAN ASET
    # =========================================================
    ws = wb.active
    ws.title = "Kertas Kerja Penyusutan"

    ws.merge_cells("A1:N1")
    ws["A1"] = "KERTAS KERJA PENYUSUTAN & AMORTISASI ASET (1.3.7 / 1.5.5 / 1.5.6)"
    ws["A1"].font = font_title
    ws["A1"].alignment = align_l

    ws.merge_cells("A2:N2")
    ws["A2"] = f"RSUD dr. H. Koesnandi Bondowoso  •  {periode_label}  •  Filter: {filter_label}"
    ws["A2"].font = font_sub
    ws["A2"].alignment = align_l
    ws.row_dimensions[1].height = 24
    ws.row_dimensions[2].height = 18

    headers = [
        "NO",
        "KATEGORI",
        "NAMA BARANG / ASET",
        "KODE 108",
        "KODE AKUMULASI",
        "TAHUN",
        "SUMBER / SKEMA",
        "TARIF (%)",
        "NILAI PEROLEHAN",
        f"AKUM. PER 31 DES {prev_year}",
        f"BEBAN {calc_year}",
        f"AKUM. S.D {calc_year}",
        "NILAI BUKU",
        "STATUS",
    ]
    hdr_row = 4
    ws.row_dimensions[hdr_row].height = 28
    for c_idx, title in enumerate(headers, start=1):
        cell = ws.cell(row=hdr_row, column=c_idx, value=title)
        cell.font = font_hdr
        cell.fill = fill_hdr
        cell.alignment = align_c
        cell.border = border_all

    start_row = 5
    status_map = {
        "aktif": "Aktif",
        "habis": "Habis Masa Manfaat",
        "non_amortisasi": "Tidak Disusutkan (0%)",
        "deleted": "Dihapus (SK)",
    }

    if rows:
        for idx, r in enumerate(rows):
            row_num = start_row + idx
            ws.row_dimensions[row_num].height = 22
            vals = [
                idx + 1,
                r.get("kib_label", "-"),
                r.get("nama_barang", "-"),
                r.get("kode_108", "-"),
                r.get("detail_kode_akum", r.get("kode_akumulasi", "-")),
                int(r.get("tahun_perolehan", calc_year)),
                r.get("sumber_dana", "-"),
                float(r.get("persen_tahunan", 0)) / 100.0,
                float(r.get("nilai_akhir", 0)),
                float(r.get("akum_awal", 0)),
                float(r.get("beban_tahun_ini", 0)),
                float(r.get("akum_akhir", 0)),
                float(r.get("nilai_buku", 0)),
                status_map.get(r.get("status_key", ""), "-"),
            ]
            for c_idx, val in enumerate(vals, start=1):
                cell = ws.cell(row=row_num, column=c_idx, value=val)
                cell.font = font_reg
                cell.border = border_all
                if idx % 2 == 1:
                    cell.fill = fill_alt
                if c_idx in (1, 2, 4, 5, 6, 14):
                    cell.alignment = align_c
                elif c_idx == 8:
                    cell.alignment = align_r
                    cell.number_format = "0.00%"
                elif 9 <= c_idx <= 13:
                    cell.alignment = align_r
                    cell.number_format = num_rp
                else:
                    cell.alignment = align_l
        end_row = start_row + len(rows) - 1
    else:
        end_row = start_row
        ws.merge_cells(f"A{start_row}:N{start_row}")
        ws[f"A{start_row}"] = "Tidak ada data aset sesuai filter yang dipilih."
        ws[f"A{start_row}"].font = font_sub
        ws[f"A{start_row}"].alignment = align_c
        for c_idx in range(1, 15):
            ws.cell(row=start_row, column=c_idx).border = border_all

    tot_row = end_row + 1
    ws.row_dimensions[tot_row].height = 24
    ws.merge_cells(f"A{tot_row}:H{tot_row}")
    ws[f"A{tot_row}"] = "JUMLAH TOTAL"
    ws[f"A{tot_row}"].font = font_bold
    ws[f"A{tot_row}"].alignment = align_c
    for c_idx in range(1, 15):
        cell = ws.cell(row=tot_row, column=c_idx)
        cell.fill = fill_tot
        cell.border = border_all
        cell.font = font_bold
        if 9 <= c_idx <= 13:
            col_l = get_column_letter(c_idx)
            cell.value = f"=SUM({col_l}{start_row}:{col_l}{end_row})" if rows else 0
            cell.alignment = align_r
            cell.number_format = num_rp

    ws.freeze_panes = "A5"
    widths1 = [6, 13, 36, 22, 24, 9, 20, 11, 20, 22, 18, 20, 20, 20]
    for idx, w in enumerate(widths1, start=1):
        ws.column_dimensions[get_column_letter(idx)].width = w

    # =========================================================
    # SHEET 2: REKAP PER KELOMPOK AKUN
    # =========================================================
    ws2 = wb.create_sheet(title="Rekap Per Kelompok")
    ws2.merge_cells("A1:J1")
    ws2["A1"] = f"REKAPITULASI PENYUSUTAN PER KELOMPOK AKUN ({calc_year})"
    ws2["A1"].font = font_title
    ws2["A1"].alignment = align_l
    ws2.row_dimensions[1].height = 24

    hdr2 = [
        "NO",
        "KODE AKUMULASI",
        "PASANGAN ASET",
        "KELOMPOK / JENIS AKUMULASI",
        "ITEM",
        "TARIF (%)",
        "NILAI PEROLEHAN",
        f"AKUM. PER 31 DES {prev_year}",
        f"BEBAN {calc_year}",
        "NILAI BUKU",
    ]
    ws2.row_dimensions[3].height = 26
    for c_idx, title in enumerate(hdr2, start=1):
        cell = ws2.cell(row=3, column=c_idx, value=title)
        cell.font = font_hdr
        cell.fill = fill_hdr
        cell.alignment = align_c
        cell.border = border_all

    s2_start = 4
    for idx, rk in enumerate(rekap):
        r_num = s2_start + idx
        ws2.row_dimensions[r_num].height = 21
        vals2 = [
            idx + 1,
            rk.get("kode_akumulasi", "-"),
            rk.get("kode_aset_prefix", "-") + ".*",
            rk.get("nama_jenis", "-"),
            int(rk.get("jumlah_item", 0)),
            float(rk.get("persen_tahunan", 0)) / 100.0,
            float(rk.get("nilai_perolehan", 0)),
            float(rk.get("akum_awal", 0)),
            float(rk.get("beban_tahun_ini", 0)),
            float(rk.get("nilai_buku", 0)),
        ]
        for c_idx, val in enumerate(vals2, start=1):
            cell = ws2.cell(row=r_num, column=c_idx, value=val)
            cell.font = font_reg
            cell.border = border_all
            if idx % 2 == 1:
                cell.fill = fill_alt
            if c_idx in (1, 2, 3, 5):
                cell.alignment = align_c
            elif c_idx == 6:
                cell.alignment = align_r
                cell.number_format = "0.00%"
            elif 7 <= c_idx <= 10:
                cell.alignment = align_r
                cell.number_format = num_rp
            else:
                cell.alignment = align_l

    s2_end = s2_start + max(0, len(rekap) - 1)
    s2_tot = s2_end + 1
    ws2.row_dimensions[s2_tot].height = 24
    ws2.merge_cells(f"A{s2_tot}:D{s2_tot}")
    ws2[f"A{s2_tot}"] = "JUMLAH TOTAL"
    ws2[f"A{s2_tot}"].alignment = align_c
    for c_idx in range(1, 11):
        cell = ws2.cell(row=s2_tot, column=c_idx)
        cell.fill = fill_tot
        cell.border = border_all
        cell.font = font_bold
        if c_idx == 5 or (7 <= c_idx <= 10):
            col_l = get_column_letter(c_idx)
            cell.value = f"=SUM({col_l}{s2_start}:{col_l}{s2_end})" if rekap else 0
            cell.alignment = align_c if c_idx == 5 else align_r
            if c_idx >= 7:
                cell.number_format = num_rp

    ws2.freeze_panes = "A4"
    widths2 = [6, 22, 18, 46, 9, 11, 20, 22, 18, 20]
    for idx, w in enumerate(widths2, start=1):
        ws2.column_dimensions[get_column_letter(idx)].width = w

    wb.save(out_path)


if __name__ == "__main__":
    main()
