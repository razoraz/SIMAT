<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\AstapBastTriwulan;
use App\Models\Astap;
use App\Models\Distribusi;
use App\Models\AstapMutasi;
use App\Models\MutasiEksternal;
use App\Models\AstapHibah;
use App\Models\AstapKemitraan;
use App\Models\AstapBelanjaBarang;
use App\Models\AstapRegister;
use App\Models\PeriodeTutupBuku;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BeritaAcaraController extends Controller
{
    /**
     * Tampilkan Halaman Utama Berita Acara (BAST) Terintegrasi
     */
    public function index(Request $request)
    {
        $tahun = $request->query('tahun', '2026');

        $dbYears = Astap::select('tahun_perolehan')
            ->distinct()
            ->whereNotNull('tahun_perolehan')
            ->where('tahun_perolehan', '!=', '')
            ->pluck('tahun_perolehan')
            ->map(fn($y) => (int) $y)
            ->filter(fn($y) => $y >= 1990)
            ->all();

        $currentYear = (int) date('Y');
        $defaultRange = range(max($currentYear + 1, 2027), 2020);

        $availableYears = collect(array_merge($defaultRange, $dbYears, [(int) $tahun]))
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        // =========================================================================
        // 1. DATA TAB 1: BAST PENAMBAHAN ASET TETAP TRIWULAN (ASTAP)
        // =========================================================================
        $triwulanKeys = ['TW1', 'TW2', 'TW3', 'TW4'];
        $triwulanMonths = [
            'TW1' => [1, 2, 3],
            'TW2' => [4, 5, 6],
            'TW3' => [7, 8, 9],
            'TW4' => [10, 11, 12],
        ];
        $triwulanNames = [
            'TW1' => 'Triwulan I (Januari - Maret) Tahun ' . $tahun,
            'TW2' => 'Triwulan II (April - Juni) Tahun ' . $tahun,
            'TW3' => 'Triwulan III (Juli - September) Tahun ' . $tahun,
            'TW4' => 'Triwulan IV (Oktober - Desember) Tahun ' . $tahun,
        ];
        $defaultDates = [
            'TW1' => 'Selasa tanggal 31 Maret ' . $tahun,
            'TW2' => 'Selasa tanggal 30 Juni ' . $tahun,
            'TW3' => 'Rabu tanggal 30 September ' . $tahun,
            'TW4' => 'Kamis tanggal 31 Desember ' . $tahun,
        ];

        $triwulanData = [];

        foreach ($triwulanKeys as $key) {
            $doc = AstapBastTriwulan::firstOrCreate(
                ['tahun' => $tahun, 'triwulan' => $key],
                [
                    'nomor_surat'    => '000.2.3.2/' . ($key === 'TW1' ? '112' : ($key === 'TW2' ? '224' : ($key === 'TW3' ? '318' : '415'))) . '/430.10.7/' . $tahun,
                    'tanggal_bast'   => $tahun . '-' . ($key === 'TW1' ? '03-31' : ($key === 'TW2' ? '06-30' : ($key === 'TW3' ? '09-30' : '12-31'))),
                    'lokasi'         => 'Rumah Sakit Umum Daerah dr.H.Koesnandi Kabupaten Bondowoso',
                    'pihak1_nama'    => 'dr. YUS PRIYATNA ADRYANTO,Sp.P,FISR.',
                    'pihak1_nip'     => '19771002 200604 1 006',
                    'pihak1_jabatan' => 'Pejabat Pembuat Komitmen (PPK) / Penerima Hasil Pengadaan RSUD dr.H.Koesnandi',
                    'pihak2_nama'    => 'BUDI HARTONO,S.Sos',
                    'pihak2_nip'     => '19760229 200801 1 010',
                    'pihak2_jabatan' => 'Pengurus Barang Aset Pada RSUD dr.H.Koesnandi Kabupaten Bondowoso',
                    'direktur_nama'  => 'dr. DIAN ARISANDI, M.Kes',
                    'direktur_nip'   => '19730514 200212 2 003',
                    'status'         => $key === 'TW4' ? 'Draft' : 'Telah Ditandatangani BSrE',
                    'signed'         => $key !== 'TW4',
                    'tgl_signed'     => $key === 'TW4' ? null : ($key === 'TW1' ? '31/03/2026 15:40 WIB' : ($key === 'TW2' ? '30/06/2026 14:32 WIB' : '30/09/2026 16:10 WIB')),
                    'qr_hash'        => $key === 'TW4' ? null : 'BSRE-KOESNANDI-BAST-' . $key . '-2026-0' . rand(100, 999),
                ]
            );

            // Query barang ASTAP yang masuk di triwulan ini
            // Prioritas 1: kolom `triwulan` yang sudah tersedia di tabel astaps (migration 2026_09_03)
            // Prioritas 2: Fallback via bulan dari sp2d_tanggal atau bast_dokumen_tanggal
            $months = $triwulanMonths[$key];

            // Map key ke semua format nilai kolom `triwulan` yang mungkin tersimpan di DB
            $triwulanValues = [
                'TW1' => ['TW1', 'TW I', 'Triwulan I', 'Triwulan 1', 'Q1', 'I'],
                'TW2' => ['TW2', 'TW II', 'Triwulan II', 'Triwulan 2', 'Q2', 'II'],
                'TW3' => ['TW3', 'TW III', 'Triwulan III', 'Triwulan 3', 'Q3', 'III'],
                'TW4' => ['TW4', 'TW IV', 'Triwulan IV', 'Triwulan 4', 'Q4', 'IV'],
            ];
            $twValues = $triwulanValues[$key] ?? [];

            $isSqlite = DB::connection()->getDriverName() === 'sqlite';
            $monthExprSp2d = $isSqlite ? "CAST(strftime('%m', sp2d_tanggal) AS INTEGER)" : "MONTH(sp2d_tanggal)";
            $monthExprBast = $isSqlite ? "CAST(strftime('%m', bast_dokumen_tanggal) AS INTEGER)" : "MONTH(bast_dokumen_tanggal)";
            $monthExprCreated = $isSqlite ? "CAST(strftime('%m', created_at) AS INTEGER)" : "MONTH(created_at)";

            $astaps = Astap::where('is_deleted', 0)
                ->with(['jenisAstap', 'rekeningBelanja', 'belanjaModal'])
                ->where('tahun_perolehan', $tahun)
                ->where(function ($sd) {
                    $sd->whereNull('sumber_dana')
                       ->orWhereNotIn('sumber_dana', ['belanja_barang', 'belanja_rekening']);
                })
                ->where(function ($q) use ($months, $tahun, $twValues, $monthExprSp2d, $monthExprBast, $monthExprCreated) {
                    // Prioritas 1: kolom triwulan sudah diisi dan sesuai
                    $q->where(function ($sub) use ($twValues) {
                        $sub->whereNotNull('triwulan')
                            ->where('triwulan', '!=', '')
                            ->whereIn('triwulan', $twValues);
                    });

                    // Fallback: kolom triwulan kosong/null — filter via relasi belanjaModal atau created_at
                    $q->orWhere(function ($sub) use ($months, $tahun, $twValues, $monthExprSp2d, $monthExprBast, $monthExprCreated) {
                        $sub->where(function ($noTw) use ($twValues) {
                            $noTw->whereNull('triwulan')
                                 ->orWhere('triwulan', '')
                                 ->orWhereNotIn('triwulan', $twValues);
                        })->where(function ($byDate) use ($months, $tahun, $monthExprSp2d, $monthExprBast, $monthExprCreated) {
                            $byDate->whereHas('belanjaModal', function ($bm) use ($months, $tahun, $monthExprSp2d, $monthExprBast) {
                                $bm->where(function ($sp2d) use ($months, $tahun, $monthExprSp2d) {
                                    $sp2d->whereYear('sp2d_tanggal', $tahun)
                                         ->whereIn(DB::raw($monthExprSp2d), $months);
                                })->orWhere(function ($bast) use ($months, $tahun, $monthExprBast) {
                                    $bast->whereNull('sp2d_tanggal')
                                         ->whereYear('bast_dokumen_tanggal', $tahun)
                                         ->whereIn(DB::raw($monthExprBast), $months);
                                });
                            })->orWhere(function ($fallback) use ($months, $tahun, $monthExprCreated) {
                                $fallback->whereDoesntHave('belanjaModal')
                                         ->whereYear('created_at', $tahun)
                                         ->whereIn(DB::raw($monthExprCreated), $months);
                            });
                        });
                    });
                })
                ->latest('id')
                ->get();

            // Hitung Rekapitulasi 8 Kategori KIB
            $rekap = [
                'tanah'       => ['qty' => 0, 'nilai' => 0],
                'peralatan'   => ['qty' => 0, 'nilai' => 0],
                'gedung'      => ['qty' => 0, 'nilai' => 0],
                'jalan'       => ['qty' => 0, 'nilai' => 0],
                'aset_lain'   => ['qty' => 0, 'nilai' => 0],
                'kdp'         => ['qty' => 0, 'nilai' => 0],
                'atb'         => ['qty' => 0, 'nilai' => 0],
                'ekstra'      => ['qty' => 0, 'nilai' => 0],
            ];

            $detailBarang = [];
            $no = 1;

            foreach ($astaps as $ast) {
                $qty = (int) ($ast->jumlah_volume ?: 1);
                $totalNilai = (float) ($ast->total_realisasi ?: 0);
                $kode108 = $ast->kode_108 ?: ($ast->jenisAstap?->sub_sub_rincian_objek ?: ($ast->jenisAstap?->sub_rincian_objek ?: '1.3.2.02.01.01.001'));

                if ($ast->is_extracomtable) {
                    $rekap['ekstra']['qty'] += $qty;
                    $rekap['ekstra']['nilai'] += $totalNilai;
                } elseif (str_starts_with($kode108, '1.3.1')) {
                    $rekap['tanah']['qty'] += $qty;
                    $rekap['tanah']['nilai'] += $totalNilai;
                } elseif (str_starts_with($kode108, '1.3.3')) {
                    $rekap['gedung']['qty'] += $qty;
                    $rekap['gedung']['nilai'] += $totalNilai;
                } elseif (str_starts_with($kode108, '1.3.4')) {
                    $rekap['jalan']['qty'] += $qty;
                    $rekap['jalan']['nilai'] += $totalNilai;
                } elseif (str_starts_with($kode108, '1.3.5') || str_starts_with($kode108, '1.5.4')) {
                    $rekap['aset_lain']['qty'] += $qty;
                    $rekap['aset_lain']['nilai'] += $totalNilai;
                } elseif (str_starts_with($kode108, '1.3.6')) {
                    $rekap['kdp']['qty'] += $qty;
                    $rekap['kdp']['nilai'] += $totalNilai;
                } elseif (str_starts_with($kode108, '1.5.3')) {
                    $rekap['atb']['qty'] += $qty;
                    $rekap['atb']['nilai'] += $totalNilai;
                } elseif (str_starts_with($kode108, '1.5.2')) {
                    $catKey = match ($ast->category) {
                        'KIB A'     => 'tanah',
                        'KIB C'     => 'gedung',
                        'KIB D'     => 'jalan',
                        'KIB E'     => 'aset_lain',
                        'KIB F'     => 'kdp',
                        default     => 'peralatan',
                    };
                    $rekap[$catKey]['qty'] += $qty;
                    $rekap[$catKey]['nilai'] += $totalNilai;
                } else {
                    $rekap['peralatan']['qty'] += $qty;
                    $rekap['peralatan']['nilai'] += $totalNilai;
                }

                $tglSp2dFormatted = '-';
                if ($ast->sp2d_tanggal) {
                    try {
                        $tglSp2dFormatted = $ast->sp2d_tanggal instanceof \DateTimeInterface
                            ? $ast->sp2d_tanggal->format('d/m/Y')
                            : Carbon::parse($ast->sp2d_tanggal)->format('d/m/Y');
                    } catch (\Throwable $e) {
                        $tglSp2dFormatted = (string) $ast->sp2d_tanggal;
                    }
                } elseif ($ast->bast_dokumen_tanggal) {
                    try {
                        $tglSp2dFormatted = $ast->bast_dokumen_tanggal instanceof \DateTimeInterface
                            ? $ast->bast_dokumen_tanggal->format('d/m/Y')
                            : Carbon::parse($ast->bast_dokumen_tanggal)->format('d/m/Y');
                    } catch (\Throwable $e) {
                        $tglSp2dFormatted = (string) $ast->bast_dokumen_tanggal;
                    }
                }

                $detailBarang[] = [
                    'no'                 => $no++,
                    'tanggal_sp2d'       => $tglSp2dFormatted,
                    'nomor_spk'          => $ast->spk_nomor ?: ($ast->sp2d_nomor ?: '-'),
                    'nomor_sp2d'         => $ast->sp2d_nomor ?: '-',
                    'nomor_bast_dokumen' => $ast->bast_dokumen_nomor ?: '-',
                    'rekening'           => $ast->rekeningBelanja?->kode_rek ?: '5.2.02.01.01.0004',
                    'kode_108'           => $kode108,
                    'nama_barang'        => $ast->nama_barang,
                    'spesifikasi'        => $ast->keterangan_tambahan ?: ($ast->satuan . ' Pengadaan ' . $tahun),
                    'penyedia'           => $ast->penyedia_nama ?: 'Penyedia Rekanan RSUD',
                    'volume'             => $qty,
                    'satuan'             => $ast->satuan ?: 'Unit',
                    'harga_satuan'       => (float) ($ast->harga_satuan ?: ($qty > 0 ? $totalNilai / $qty : $totalNilai)),
                    'nilai_realisasi'    => $totalNilai,
                    'triwulan'           => $ast->triwulan ?: $key,
                ];
            }

            $rekapItems = [
                ['no' => '1.', 'nama' => 'Tanah', 'qty' => $rekap['tanah']['qty'], 'nilai' => $rekap['tanah']['nilai']],
                ['no' => '2.', 'nama' => 'Peralatan Dan Mesin', 'qty' => $rekap['peralatan']['qty'], 'nilai' => $rekap['peralatan']['nilai']],
                ['no' => '3.', 'nama' => 'Gedung Dan Bangunan', 'qty' => $rekap['gedung']['qty'], 'nilai' => $rekap['gedung']['nilai']],
                ['no' => '4.', 'nama' => 'Jalan, Irigasi Dan Jaringan', 'qty' => $rekap['jalan']['qty'], 'nilai' => $rekap['jalan']['nilai']],
                ['no' => '5.', 'nama' => 'Aset Tetap Lainnya', 'qty' => $rekap['aset_lain']['qty'], 'nilai' => $rekap['aset_lain']['nilai']],
                ['no' => '6.', 'nama' => 'Kontruksi Dalam Pengerjaan', 'qty' => $rekap['kdp']['qty'], 'nilai' => $rekap['kdp']['nilai']],
                ['no' => '7.', 'nama' => 'Aset Tidak Berwujud', 'qty' => $rekap['atb']['qty'], 'nilai' => $rekap['atb']['nilai']],
                ['no' => '8.', 'nama' => 'Exstra Comtable', 'qty' => $rekap['ekstra']['qty'], 'nilai' => $rekap['ekstra']['nilai']],
            ];

            $tglBastObj = $doc->tanggal_bast ? Carbon::parse($doc->tanggal_bast) : Carbon::now();
            $hariIndo = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
            $bulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

            $twInt = match ($key) {
                'TW1'   => 1,
                'TW2'   => 2,
                'TW3'   => 3,
                'TW4'   => 4,
                default => 1,
            };
            $lockInfo = PeriodeTutupBuku::getLockInfo((int) $tahun, $twInt);

            $triwulanData[$key] = [
                'id'             => $doc->id,
                'key'            => $key,
                'nomor_surat'    => $doc->nomor_surat,
                'hari_tanggal'   => ($hariIndo[$tglBastObj->format('l')] ?? 'Selasa') . ' tanggal ' . $tglBastObj->format('d') . ' ' . ($bulanIndo[(int)$tglBastObj->format('m')] ?? '') . ' ' . $tglBastObj->format('Y'),
                'triwulan_nama'  => $triwulanNames[$key],
                'triwulan_label' => ($key === 'TW1' ? 'Triwulan I' : ($key === 'TW2' ? 'Triwulan II' : ($key === 'TW3' ? 'Triwulan III' : 'Triwulan IV'))) . ' Tahun ' . $tahun,
                'lokasi'         => $doc->lokasi,
                'pihak1_nama'    => $doc->pihak1_nama,
                'pihak1_nip'     => $doc->pihak1_nip,
                'pihak1_jabatan' => $doc->pihak1_jabatan,
                'pihak2_nama'    => $doc->pihak2_nama,
                'pihak2_nip'     => $doc->pihak2_nip,
                'pihak2_jabatan' => $doc->pihak2_jabatan,
                'direktur_nama'  => $doc->direktur_nama,
                'direktur_nip'   => $doc->direktur_nip,
                'pihak2_signed'  => (bool) $doc->signed,
                'pihak2_tgl_ttd' => $doc->tgl_signed ?: '-',
                'pihak2_qr_hash' => $doc->qr_hash ?: '',
                'status'         => $doc->status,
                'is_tutup_buku'  => (bool) ($lockInfo['is_locked'] ?? false),
                'nomor_bar_bpkad'=> $lockInfo['nomor_bar'] ?? null,
                'rekapItems'     => $rekapItems,
                'detailBarang'   => $detailBarang,
            ];
        }

        // =========================================================================
        // 2. DATA TAB 2: BAST DISTRIBUSI BARANG DARI GUDANG KE RUANGAN (FITUR DISTRIBUSI ASTAP)
        // =========================================================================
        $user = Auth::user();
        $isSubAdmin = $user && $user->isSubAdmin();

        $distribusiQuery = Distribusi::where('is_deleted', 0)->with([
            'unit',
            'items.astap.jenisAstap',
            'items.registers.astapRegister',
        ])->where(function($q) {
            $q->whereIn('status', ['Dalam Pengiriman', 'Telah Diterima', 'Dikirim', 'Diterima'])
              ->orWhereHas('items.registers');
        });

        // Jika sub admin, batasi data hanya untuk unit miliknya
        if ($isSubAdmin && $user->unit_id) {
            $distribusiQuery->where('unit_id', $user->unit_id);
        }

        $distribusis = $distribusiQuery->orderBy('id', 'desc')->get();

        $unitPerbekalan = Unit::where('nama', 'LIKE', '%perbekalan%')
            ->orWhere('nama', 'LIKE', '%rumah tangga%')
            ->first();

        $bulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $hariIndo = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];

        $distribusiList = [];
        foreach ($distribusis as $dst) {
            $tgl = $dst->tanggal_distribusi ? Carbon::parse($dst->tanggal_distribusi) : Carbon::now();
            $hariStr = $hariIndo[$tgl->format('l')] ?? 'Kamis';
            $tglAngka = $tgl->format('d');
            $bulanStr = $bulanIndo[(int)$tgl->format('m')] ?? 'Agustus';
            $tahunStr = $tgl->format('Y');

            $itemsData = [];
            $noIt = 1;
            foreach ($dst->items as $it) {
                $spec = is_array($it->astap?->spesifikasi_json)
                    ? $it->astap->spesifikasi_json
                    : (json_decode($it->astap?->spesifikasi_json ?? '', true) ?? []);
                $merk = $spec['merk'] ?? ($spec['type'] ?? ($spec['konstruksi'] ?? ($it->astap?->keterangan_tambahan ?? '-')));

                $nibarRegisters = $it->registers->map(function($dir) {
                    $reg = $dir->astapRegister;
                    return [
                        'nibar'   => $reg?->nibar   ?? ($reg?->no_register ?? '-'),
                        'reg_id'  => $reg?->id      ?? null,
                        'kondisi' => $reg?->kondisi ?? 'Baik',
                        'ruang'   => $reg?->ruang_pemegang ?? 'Gudang Aset',
                    ];
                })->values()->all();

                $nibarList = collect($nibarRegisters)->pluck('nibar')->filter(fn($v) => $v && $v !== '-')->values()->all();
                $nibarStr = !empty($nibarList) ? ' (NIBAR: ' . implode(', ', $nibarList) . ')' : '';

                $firstKondisi = $nibarRegisters[0]['kondisi'] ?? 'Baik';

                $itemsData[] = [
                    'no'              => $noIt++,
                    'id'              => $it->id,
                    'astap_id'        => $it->astap_id,
                    'nama_barang'     => $it->astap?->nama_barang ?: 'Barang Aset',
                    'kode_barang'     => $it->astap?->kode_108 ?: '-',
                    'jenis_nama'      => $it->astap?->jenisAstap?->nama_jenis ?: '-',
                    'merk'            => $merk,
                    'merk_type'       => $merk . $nibarStr,
                    'spesifikasi'     => $merk,
                    'qty'             => (int) $it->qty,
                    'qty_acc'         => $it->qty_acc !== null ? (int) $it->qty_acc : null,
                    // Vol. yang tampil di BAST adalah qty_acc. Jika belum di-ACC (qty_acc === null), tampilkan '-'
                    'vol_bast'        => $it->qty_acc !== null ? (int) $it->qty_acc : '-',
                    'satuan'          => $it->astap?->satuan ?: 'Unit',
                    'kondisi'         => $firstKondisi,
                    'keterangan'      => $it->keterangan ?: 'Distribusi ke ' . ($dst->unit?->nama ?: 'Ruangan'),
                    'nibar_list'      => $nibarList,
                    'nibar_registers' => $nibarRegisters,
                    'nibars'          => $nibarList,
                ];
            }

            $unitNama = $dst->unit?->nama ?: 'Ruangan RSUD';
            $unitKepala = $dst->unit?->kepala ?: 'Kepala Ruangan ' . $unitNama;
            $unitNip = $dst->unit?->nip ?: '-';

            $firstItemName = count($itemsData) > 0 ? $itemsData[0]['nama_barang'] : 'Barang Aset';
            $moreCount = count($itemsData) > 1 ? ' + ' . (count($itemsData) - 1) . ' item lainnya' : '';

            $isPlaceholderBast = empty($dst->bast_nomor) || str_contains((string)$dst->bast_nomor, 'Diterbitkan') || str_contains((string)$dst->bast_nomor, '[Auto]');
            $bastNomorResmi = !$isPlaceholderBast ? $dst->bast_nomor : ('032 / ' . str_pad($dst->id, 3, '0', STR_PAD_LEFT) . ' / 430.10.7 / ' . $tahunStr);

            $distribusiList[] = [
                'id'                => $dst->id,
                'kode'              => $dst->kode,
                'bast_nomor'        => $bastNomorResmi,
                'nomor_bast'        => $bastNomorResmi,
                'tgl'               => $tgl->format('d/m/Y'),
                'tgl_bast'          => $hariStr . ', ' . $tglAngka . ' ' . $bulanStr . ' ' . $tahunStr,
                'tanggal_distribusi'=> $tgl->format('Y-m-d'),
                'hari'              => $hariStr,
                'tanggal_angka'     => $tglAngka,
                'bulan'             => $bulanStr,
                'tahun'             => $tahunStr,
                'tahun_anggaran'    => $tahunStr,
                'sk_bupati_nomor'   => '188.45/430.10.7/2026',
                'sk_bupati_tanggal' => '02 Januari ' . $tahunStr,
                'nama'              => $firstItemName . $moreCount,
                'unit_id'           => $dst->unit_id,
                'unit_nama'         => $unitNama,
                'unit_tipe'         => $dst->unit?->tipe ?: 'Unit Pelayanan / Instalasi',
                'tujuan'            => $unitNama,
                'penerima'          => $unitKepala,
                'pj_nama'           => $unitKepala,
                'pj_nip'            => $unitNip,
                'pj_jabatan'        => 'Kepala ' . $unitNama,
                'pj_ruangan'        => $unitNama,
                'pj_jabatan_ttd'    => 'Kepala Ruangan ' . $unitNama,
                'pengurus_nama'     => $unitPerbekalan?->kepala ?: 'BUDI HARTONO, S. Sos',
                'pengurus_nip'      => $unitPerbekalan?->nip ?: '197602292008011010',
                'pengurus_jabatan'  => 'Pengurus Barang Aset',
                'pengurus_ruangan'  => $unitPerbekalan?->nama ?: 'Gudang Perbekalan',
                'status'            => $dst->signed ? 'Telah Ditandatangani BSrE' : ($dst->status ?: 'Draft'),
                'keterangan_lokasi' => $dst->keterangan ?: 'Penempatan Unit ' . $unitNama,
                'keterangan'        => $dst->keterangan,
                'signed'            => (bool) $dst->signed,
                'tgl_signed'        => $dst->tgl_signed ?: ($dst->signed ? ($dst->updated_at ? $dst->updated_at->format('d/m/Y H:i') . ' WIB' : $tgl->format('d/m/Y H:i') . ' WIB') : '-'),
                'qr_hash'           => $dst->signed ? ('BSRE-KOESNANDI-' . $dst->kode) : ('BSRE-KOESNANDI-DST-' . str_replace(' ', '', substr($unitNama, 0, 8)) . '-' . $tahunStr . '-' . $dst->id),
                'items'             => $itemsData,
            ];
        }

        // =========================================================================
        // 3. DATA TAB 3: BAMB MUTASI BARANG ANTAR RUANGAN
        // =========================================================================
        $mutasis = AstapMutasi::with(['items.register.astap.jenisAstap', 'register.astap.jenisAstap'])
            ->where('is_deleted', 0)
            ->where(function ($q) {
                $q->where('status', 'Disetujui Admin (Selesai)')
                  ->orWhere(function ($sub) {
                      $sub->where('persetujuan_pengirim', true)
                          ->where('persetujuan_penerima', true)
                          ->where('persetujuan_admin', true);
                  });
            })
            ->orderBy('id', 'desc')
            ->get();

        $mutasiList = [];
        foreach ($mutasis as $mts) {
            $tgl = $mts->tanggal_mutasi ? Carbon::parse($mts->tanggal_mutasi) : Carbon::now();
            $bulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            $hariIndo = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];

            $itemsData = [];
            $noIt = 1;
            $firstItemNama = 'Barang Aset';
            $firstItemKode = '1.3.2.02.01.01.001';
            $firstItemMerk = '-';
            $firstItemNibar = '-';
            $firstItemSatuan = 'Unit';
            $totalQty = 0;

            foreach ($mts->items as $mit) {
                $reg = $mit->register;
                $astap = $reg?->astap;
                $nama = $astap?->nama_barang ?: 'Barang Aset';
                $kode = $astap?->kode_108 ?: ($astap?->jenisAstap?->sub_rincian_objek ?: '1.3.2.02.01.01.001');
                $nibar = $reg?->nibar ?: ($reg?->no_register ?: '-');

                $spec = is_array($astap?->spesifikasi_json)
                    ? $astap->spesifikasi_json
                    : (json_decode($astap?->spesifikasi_json ?? '', true) ?? []);
                $merk = $spec['merk'] ?? ($spec['type'] ?? ($spec['konstruksi'] ?? ($astap?->keterangan_tambahan ?? '-')));
                $kondisi = $mit->kondisi ?: ($reg?->kondisi ?: 'Baik');
                $keterangan = $mit->keterangan ?: ($mts->alasan_mutasi ?: ($mts->keterangan ?: 'Pemindahan / Mutasi'));
                $satuan = $astap?->satuan ?: 'Unit';

                if ($noIt === 1) {
                    $firstItemNama = $nama;
                    $firstItemKode = $kode;
                    $firstItemMerk = $merk;
                    $firstItemNibar = $nibar;
                    $firstItemSatuan = $satuan;
                }
                $totalQty++;

                $itemsData[] = [
                    'no'          => $noIt++,
                    'nama_barang' => $nama,
                    'nibar'       => $nibar,
                    'kode_barang' => $kode,
                    'merk'        => $merk,
                    'spesifikasi' => $merk,
                    'merk_type'   => $merk,
                    'qty'         => 1,
                    'vol'         => 1,
                    'kondisi'     => $kondisi,
                    'satuan'      => $satuan,
                    'keterangan'  => $keterangan,
                    'ruang_asal'  => $mts->ruangan_asal,
                    'ruang_tujuan'=> $mts->ruangan_tujuan,
                ];
            }

            // Fallback backward-compatibility jika item di tabel relasi belum ada
            if (empty($itemsData) && $mts->register) {
                $reg = $mts->register;
                $astap = $reg->astap;
                $nama = $astap?->nama_barang ?: 'Barang Aset';
                $kode = $astap?->kode_108 ?: ($astap?->jenisAstap?->sub_rincian_objek ?: '1.3.2.02.01.01.001');
                $nibar = $reg->nibar ?: ($reg->no_register ?: '-');
                $spec = is_array($astap?->spesifikasi_json)
                    ? $astap->spesifikasi_json
                    : (json_decode($astap?->spesifikasi_json ?? '', true) ?? []);
                $merk = $spec['merk'] ?? ($spec['type'] ?? ($spec['konstruksi'] ?? ($astap?->keterangan_tambahan ?? '-')));
                $kondisi = $reg->kondisi ?: 'Baik';
                $keterangan = $mts->alasan_mutasi ?: ($mts->keterangan ?: 'Pemindahan / Mutasi');
                $satuan = $astap?->satuan ?: 'Unit';

                $itemsData[] = [
                    'no'          => 1,
                    'nama_barang' => $nama,
                    'nibar'       => $nibar,
                    'kode_barang' => $kode,
                    'merk'        => $merk,
                    'spesifikasi' => $merk,
                    'merk_type'   => $merk,
                    'qty'         => 1,
                    'vol'         => 1,
                    'satuan'      => $satuan,
                    'kondisi'     => $kondisi,
                    'keterangan'  => $keterangan,
                    'ruang_asal'  => $mts->ruangan_asal,
                    'ruang_tujuan'=> $mts->ruangan_tujuan,
                ];
                $totalQty = 1;
                $firstItemNama = $nama;
                $firstItemKode = $kode;
                $firstItemMerk = $merk;
                $firstItemNibar = $nibar;
                $firstItemSatuan = $satuan;
            }

            $seq = str_replace('MTS-', '', $mts->nomor_bamb);
            $seqOnly = explode('-', $seq);
            $cleanSeq = end($seqOnly) ?: '0000001';

            $isDone = ($mts->status === 'Disetujui Admin (Selesai)' || $mts->persetujuan_admin);
            $isSigned = $mts->signed !== null ? (bool) $mts->signed : $isDone;

            $mutasiList[] = [
                'id'                => $mts->id,
                'kode'              => $mts->nomor_bamb,
                'nomor_bast'        => $cleanSeq . ' / BAMB / 430.10.7 / ' . $tgl->format('Y'),
                'tgl_bast'          => ($hariIndo[$tgl->format('l')] ?? 'Senin') . ', ' . $tgl->format('d') . ' ' . ($bulanIndo[(int)$tgl->format('m')] ?? '') . ' ' . $tgl->format('Y'),
                'hari'              => $hariIndo[$tgl->format('l')] ?? 'Senin',
                'tanggal_angka'     => $tgl->format('d'),
                'bulan'             => $bulanIndo[(int)$tgl->format('m')] ?? '',
                'tahun'             => $tgl->format('Y'),
                'tahun_anggaran'    => $tgl->format('Y'),
                'sk_bupati_nomor'   => '188.45/969/430.4.2/2024',
                'sk_bupati_tanggal' => '02 Januari ' . $tgl->format('Y'),
                'nama'              => $firstItemNama . ($totalQty > 1 ? ' (' . $totalQty . ' Unit)' : ''),
                'nama_barang'       => $firstItemNama,
                'kode_barang'       => $firstItemKode,
                'nibar'             => $firstItemNibar,
                'merk'              => $firstItemMerk,
                'spesifikasi'       => $firstItemMerk,
                'merk_type'         => $firstItemMerk,
                'qty'               => $totalQty ?: 1,
                'vol'               => $totalQty ?: 1,
                'satuan'            => $firstItemSatuan,
                'kondisi'           => ($itemsData[0]['kondisi'] ?? ($mts->register?->kondisi ?? 'Baik')),
                'jenis_mutasi'      => $mts->jenis_mutasi ?: 'Pemindahan',
                'asal'              => $mts->ruangan_asal,
                'tujuan'            => $mts->ruangan_tujuan,
                'pemohon'           => $mts->penanggung_jawab_asal ?: 'Ka. Ruangan ' . $mts->ruangan_asal,
                'pj_asal_nama'      => $mts->penanggung_jawab_asal ?: 'Ka. Ruangan ' . $mts->ruangan_asal,
                'pj_asal_nip'       => $mts->pj_asal_nip ?: '198004152006041008',
                'pj_asal_jabatan'   => 'Kepala Ruangan ' . $mts->ruangan_asal,
                'pj_tujuan_nama'    => $mts->penanggung_jawab_tujuan ?: 'Ka. Ruangan ' . $mts->ruangan_tujuan,
                'pj_tujuan_nip'     => $mts->pj_tujuan_nip ?: '198410272009021003',
                'pj_tujuan_jabatan' => 'Kepala Ruangan ' . $mts->ruangan_tujuan,
                'pengurus_nama'     => 'BUDI HARTONO, S.Sos',
                'pengurus_nip'      => '19760229 200801 1 010',
                'pengurus_jabatan'  => 'Pengurus Barang Aset RSUD',
                'status'            => $isSigned ? 'Telah Ditandatangani BSrE' : $mts->status,
                'keterangan'        => $mts->alasan_mutasi ?: ($mts->keterangan ?: 'Mutasi Aset Antar Ruangan'),
                'signed'            => $isSigned,
                'tgl_signed'        => $isSigned ? ($mts->tgl_signed ?: ($mts->tgl_persetujuan_admin ? Carbon::parse($mts->tgl_persetujuan_admin)->format('d/m/Y H:i') . ' WIB' : $tgl->format('d/m/Y H:i') . ' WIB')) : '-',
                'qr_hash'           => $mts->qr_hash ?: ('BSRE-KOESNANDI-' . $mts->nomor_bamb),
                'items'             => $itemsData,
            ];
        }

        // =========================================================================
        // 4. DATA MUTASI EKSTERNAL (TRANSFER ANTAR-OPD / MUTASI MASUK & KELUAR)
        // =========================================================================
        $mutasiEksternals = MutasiEksternal::with([
                'astap.registers:id,astap_id,nibar,no_register,kondisi',
                'astap.jenisAstap:id,jenis,sub_sub_rincian_objek',
                'mutasiRegisters.register.astap.jenisAstap',
                'unit',
                'user'
            ])
            ->where('is_deleted', 0)
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhere('status', '!=', 'Dibatalkan');
            })
            ->latest('tanggal_mutasi')
            ->latest('id')
            ->get();

        $mutasiEksternalList = [];
        foreach ($mutasiEksternals as $m) {
            $astap = $m->astap;
            $isKeluar = ($m->tipe === 'keluar');
            $tgl = $m->tanggal_mutasi ? Carbon::parse($m->tanggal_mutasi) : ($astap?->created_at ? Carbon::parse($astap->created_at) : Carbon::now());
            $hariStr = $hariIndo[$tgl->format('l')] ?? 'Kamis';
            $tglAngka = $tgl->format('d');
            $bulanStr = $bulanIndo[(int)$tgl->format('m')] ?? 'September';
            $tahunStr = $tgl->format('Y');

            $nomorBamb = $m->nomor_bamb ?: ($astap?->bast_dokumen_nomor ?: ('000.2.3.2/PLP-' . str_pad($m->id, 3, '0', STR_PAD_LEFT) . '/430.10.7/' . $tahunStr));
            $ruangRSUD = $m->unit?->nama ?: ($m->ruangan_tujuan ?: ($astap?->alamat_barang ?: 'Gudang/Ruangan RSUD'));
            $opdAsal = $isKeluar ? 'RSUD dr. H. Koesnandi Kabupaten Bondowoso' : ($m->opd_asal ?: ($astap?->mutasi_asal ?: 'SKPD / Instansi Luar'));
            $opdTujuan = $isKeluar ? ($m->opd_tujuan ?: 'SKPD / Instansi Penerima') : 'RSUD dr. H. Koesnandi Kabupaten Bondowoso';
            $alamatInstansi = $isKeluar
                ? 'Jl. Kapten Piere Tendean No. 3, Bondowoso'
                : ($m->alamat_instansi ?: ($astap?->spesifikasi_json['alamat_instansi'] ?? ''));

            $pjAsalNama = $isKeluar
                ? ((empty($m->pj_asal_nama) || str_contains(strtolower($m->pj_asal_nama), 'yus')) ? 'BUDI HARTONO, S.Sos' : $m->pj_asal_nama)
                : ($m->pj_asal_nama ?: 'Pejabat Penyerah SKPD Pengirim');
            $pjAsalNip = $isKeluar
                ? ((empty($m->pj_asal_nip) || $m->pj_asal_nip === '-' || str_contains($m->pj_asal_nip, '19690412') || str_contains($m->pj_asal_nip, '19771002')) ? '19760229 200801 1 010' : $m->pj_asal_nip)
                : ($m->pj_asal_nip ?: '-');
            $pjAsalJabatan = $isKeluar
                ? ((empty($m->pj_asal_jabatan) || str_contains(strtolower($m->pj_asal_jabatan), 'direktur')) ? 'Pengurus Barang Pengguna RSUD Dr. H. Koesnandi' : $m->pj_asal_jabatan)
                : ($m->pj_asal_jabatan ?: 'Pengurus Barang / PPK Asal');

            $pjTujuanNama = $isKeluar
                ? ($m->pj_tujuan_nama ?: 'Pejabat Penerima OPD')
                : ((empty($m->pj_tujuan_nama) || str_contains(strtolower($m->pj_tujuan_nama), 'yus')) ? 'BUDI HARTONO, S.Sos' : $m->pj_tujuan_nama);
            $pjTujuanNip = $isKeluar
                ? ($m->pj_tujuan_nip ?: '-')
                : ((empty($m->pj_tujuan_nip) || $m->pj_tujuan_nip === '-' || str_contains($m->pj_tujuan_nip, '19690412') || str_contains($m->pj_tujuan_nip, '19771002')) ? '19760229 200801 1 010' : $m->pj_tujuan_nip);
            $pjTujuanJabatan = $m->pj_tujuan_jabatan ?: ($isKeluar ? 'Pengurus Barang / Pejabat Penerima OPD' : 'Pengurus Barang Pengguna RSUD Dr. H. Koesnandi');

            $kode108 = $astap?->kode_108 ?: ($astap?->jenisAstap?->sub_sub_rincian_objek ?: ($astap?->jenisAstap?->jenis ?: '1.3.2.00.00.00'));

            $itemsData = [];
            $registers = $astap?->registers ?? collect();
            $nilaiTotal = (float) ($m->nilai_perolehan ?: ($astap?->total_realisasi ?: 0));
            $volTotal = (int) ($m->jumlah_volume ?: (($isKeluar && $m->mutasiRegisters->isNotEmpty()) ? $m->mutasiRegisters->count() : ($registers->count() ?: 1)));
            $hargaSatuan = $volTotal > 0 ? ($nilaiTotal / $volTotal) : $nilaiTotal;

            if ($isKeluar && $m->mutasiRegisters && $m->mutasiRegisters->isNotEmpty()) {
                foreach ($m->mutasiRegisters as $idx => $mr) {
                    $reg = $mr->register;
                    $regAstap = $reg?->astap ?: $astap;
                    $kd = $regAstap?->kode_108 ?: $kode108;
                    $uHarga = (float) ($reg?->harga_satuan ?: ($regAstap?->harga_satuan ?: $hargaSatuan));
                    $itemsData[] = [
                        'no'           => $idx + 1,
                        'nama_barang'  => $regAstap?->nama_barang ?: 'Barang Mutasi Eksternal',
                        'nibar'        => $reg?->nibar ?: ($reg?->no_register ?: '-'),
                        'kode_108'     => $kd,
                        'kondisi'      => $mr->kondisi ?: ($reg?->kondisi ?: ($m->kondisi ?: 'Baik')),
                        'satuan'       => $regAstap?->satuan ?: ($m->satuan ?: 'Unit'),
                        'volume'       => 1,
                        'harga_satuan' => $uHarga,
                        'nilai_aset'   => $uHarga,
                        'nilai_total'  => $uHarga,
                    ];
                }
            } elseif ($registers->isNotEmpty()) {
                foreach ($registers as $idx => $reg) {
                    $itemsData[] = [
                        'no'           => $idx + 1,
                        'nama_barang'  => $astap?->nama_barang ?: 'Barang Mutasi Eksternal',
                        'nibar'        => $reg->nibar ?: ($reg->no_register ?: '-'),
                        'kode_108'     => $kode108,
                        'kondisi'      => $reg->kondisi ?: ($m->kondisi ?: 'Baik'),
                        'satuan'       => $astap?->satuan ?: ($m->satuan ?: 'Unit'),
                        'volume'       => 1,
                        'harga_satuan' => (float) $hargaSatuan,
                        'nilai_aset'   => (float) $hargaSatuan,
                        'nilai_total'  => (float) $hargaSatuan,
                    ];
                }
            } else {
                $itemsData[] = [
                    'no'           => 1,
                    'nama_barang'  => $astap?->nama_barang ?: 'Barang Mutasi Eksternal',
                    'nibar'        => '-',
                    'kode_108'     => $kode108,
                    'kondisi'      => $m->kondisi ?: 'Baik',
                    'satuan'       => $m->satuan ?: ($astap?->satuan ?: 'Unit'),
                    'volume'       => $volTotal,
                    'harga_satuan' => (float) $hargaSatuan,
                    'nilai_aset'   => (float) $nilaiTotal,
                    'nilai_total'  => (float) $nilaiTotal,
                ];
            }

            $firstItemNama = $astap?->nama_barang ?: ($isKeluar ? 'Aset Mutasi Keluar OPD' : 'Aset Mutasi Masuk OPD');
            $itemCount = count($itemsData);
            $namaLabel = $firstItemNama . ($itemCount > 1 ? " (+{$itemCount} unit)" : '');

            $isSigned = (bool) $m->signed;
            $qrHash = $m->qr_hash ?: ('BSRE-KOESNANDI-PLP-' . $m->id . '-' . $tahunStr);

            $mutasiEksternalList[] = [
                'id'                     => $m->id,
                'mutasi_id'              => $m->id,
                'astap_id'               => $astap?->id,
                'kode'                   => $nomorBamb,
                'nomor_bast'             => $nomorBamb,
                'nomor_bamb'             => $nomorBamb,
                'tgl_bast'               => $hariStr . ', ' . $tglAngka . ' ' . $bulanStr . ' ' . $tahunStr,
                'hari'                   => $hariStr,
                'tgl_angka'              => $tglAngka,
                'tanggal_angka'          => $tglAngka,
                'bulan'                  => $bulanStr,
                'tahun'                  => $tahunStr,
                'tahun_anggaran'         => $tahunStr,
                'tanggal_mutasi'         => $tgl->format('Y-m-d'),
                'jenis_mutasi'           => $m->jenis_mutasi ?: ($isKeluar ? 'Transfer Keluar ke OPD' : 'Transfer Antar-OPD'),
                'tipe'                   => $m->tipe ?: 'masuk',
                'tipe_label'             => $isKeluar ? 'Mutasi Keluar OPD' : 'Mutasi Masuk OPD',
                'nama'                   => $namaLabel,
                'nama_barang'            => $firstItemNama,
                'kode_barang'            => $kode108,
                'kode_108'               => $kode108,
                'nibar'                  => $itemsData[0]['nibar'] ?? '-',
                'spesifikasi'            => $astap?->keterangan_tambahan ?: ($astap?->satuan . ' Mutasi ' . ($isKeluar ? 'Keluar ' : 'Masuk ') . $tahunStr),
                'qty'                    => $volTotal,
                'vol'                    => $volTotal,
                'jumlah_volume'          => $volTotal,
                'satuan'                 => $m->satuan ?: ($astap?->satuan ?: 'Unit'),
                'kondisi'                => $m->kondisi ?: ($itemsData[0]['kondisi'] ?? 'Baik'),
                'nilai_perolehan'        => $nilaiTotal,
                'total_realisasi_num'    => $nilaiTotal,
                'nilai_perolehan_format' => 'Rp ' . number_format($nilaiTotal, 0, ',', '.'),
                'harga_satuan'           => $hargaSatuan,
                'opd_asal'               => $opdAsal,
                'alamat_instansi'        => $alamatInstansi,
                'ruangan_asal'           => $isKeluar ? $ruangRSUD : $opdAsal,
                'pj_asal_nama'           => $pjAsalNama,
                'pj_asal_nip'            => $pjAsalNip,
                'pj_asal_jabatan'        => $pjAsalJabatan,
                'opd_tujuan'             => $opdTujuan,
                'ruangan_tujuan'         => $isKeluar ? $opdTujuan : $ruangRSUD,
                'pj_tujuan_nama'         => $pjTujuanNama,
                'pj_tujuan_nip'          => $pjTujuanNip,
                'pj_tujuan_jabatan'      => $pjTujuanJabatan,
                'direktur_nama'          => 'dr. DIAN ARISANDI, M.Kes',
                'direktur_nip'           => '19730514 200212 2 003',
                'nomor_sk_dasar'         => $m->nomor_sk_dasar ?: ('SK-BUPATI-BONDOWOSO/' . $tahunStr),
                'alasan_mutasi'          => $m->alasan_mutasi ?: ($isKeluar
                    ? 'Pemindahtanganan / transfer aset barang milik daerah dari RSUD dr. H. Koesnandi ke instansi/OPD tujuan.'
                    : 'Mutasi masuk aset barang milik daerah dari OPD luar ke RSUD dr. H. Koesnandi Kabupaten Bondowoso.'),
                'status'                 => $isSigned ? 'Telah Ditandatangani BSrE' : ($m->status ?: 'Disahkan (Selesai)'),
                'signed'                 => $isSigned,
                'tgl_signed'             => $m->tgl_signed ?: ($isSigned ? ($m->updated_at ? $m->updated_at->format('d/m/Y H:i') . ' WIB' : $tgl->format('d/m/Y H:i') . ' WIB') : '-'),
                'qr_hash'                => $qrHash,
                'dokumen_lampiran'       => $m->dokumen_lampiran,
                'dokumen_lampiran_url'   => $m->dokumen_lampiran ? asset('storage/' . $m->dokumen_lampiran) : null,
                'items'                  => $itemsData,
            ];
        }

        // =========================================================================
        // 5. DATA TAB 4: BAST HIBAH ASET BMD (MASUK & KELUAR)
        // =========================================================================
        $hibahs = AstapHibah::with(['astap.jenisAstap', 'astap.registers', 'register', 'user'])
            ->where('is_deleted', 0)
            ->orderBy('id', 'desc')
            ->get();

        $hibahList = [];
        foreach ($hibahs as $h) {
            $astap = $h->astap;
            $tglObj = $h->tanggal_bast ?: ($astap?->created_at ?: now());
            $tglCarbon = Carbon::parse($tglObj);
            $tahunStr = $tglCarbon->format('Y');
            $hariStr = $hariIndo[$tglCarbon->format('l')] ?? 'Senin';
            $tglAngka = $tglCarbon->format('d');
            $blnNama = $bulanIndo[(int)$tglCarbon->format('m')] ?? '';

            $volTotal = max(1, (int) ($h->jumlah_volume ?: ($astap?->jumlah_volume ?: 1)));
            $nilaiTotal = (float) ($h->nilai_aset ?: ($astap?->total_realisasi ?: 0));
            $hargaSatuan = $volTotal > 0 ? ($nilaiTotal / $volTotal) : $nilaiTotal;
            $kode108 = $astap?->kode_108 ?: ($astap?->jenisAstap?->sub_sub_rincian_objek ?: '1.3.2.00.00.00');
            $namaBarang = $astap?->nama_barang ?: 'Barang Hibah Aset Daerah';
            $satuanStr = $h->satuan ?: ($astap?->satuan ?: 'Unit');

            // Susun item rincian register selaras dengan format BAST Hibah
            $itemsData = [];
            if ($h->register) {
                $itemsData[] = [
                    'no'           => 1,
                    'nama'         => $namaBarang,
                    'nama_barang'  => $namaBarang,
                    'kode_108'     => $kode108,
                    'nibar'        => $h->register->nibar ?: ($h->register->no_register ?: '-'),
                    'kondisi'      => $h->register->kondisi ?: 'Baik',
                    'satuan'       => $satuanStr,
                    'volume'       => 1,
                    'harga_satuan' => (float)$hargaSatuan,
                    'nilai_total'  => (float)$hargaSatuan,
                ];
            } elseif ($astap && $astap->registers && $astap->registers->isNotEmpty()) {
                $selRegs = $astap->registers->take($volTotal);
                foreach ($selRegs as $idx => $r) {
                    $itemsData[] = [
                        'no'           => $idx + 1,
                        'nama'         => $namaBarang,
                        'nama_barang'  => $namaBarang,
                        'kode_108'     => $kode108,
                        'nibar'        => $r->nibar ?: ($r->no_register ?: '-'),
                        'kondisi'      => $r->kondisi ?: 'Baik',
                        'satuan'       => $satuanStr,
                        'volume'       => 1,
                        'harga_satuan' => (float)$hargaSatuan,
                        'nilai_total'  => (float)$hargaSatuan,
                    ];
                }
            } else {
                $itemsData[] = [
                    'no'           => 1,
                    'nama'         => $namaBarang,
                    'nama_barang'  => $namaBarang,
                    'kode_108'     => $kode108,
                    'nibar'        => '-',
                    'kondisi'      => 'Baik',
                    'satuan'       => $satuanStr,
                    'volume'       => $volTotal,
                    'harga_satuan' => (float)$hargaSatuan,
                    'nilai_total'  => (float)$nilaiTotal,
                ];
            }

            $isKeluar = ($h->tipe_hibah === 'keluar');
            $isMasuk = !$isKeluar;
            $specHibah = is_array($astap?->spesifikasi_json) ? $astap->spesifikasi_json : (json_decode($astap?->spesifikasi_json ?? '[]', true) ?: []);
            $hibahInfo = $specHibah['hibah_info'] ?? [];

            $rsudNama = 'BUDI HARTONO, S.Sos';
            $rsudNip = '19760229 200801 1 010';
            $rsudJabatan = 'Pengurus Barang Pengguna Aset';
            $rsudInstansi = 'RSUD dr. H. Koesnandi Kabupaten Bondowoso';

            $pihakLuarInstansi = $h->pihak_hibah ?: ($astap?->hibah_pemberi ?: ($isKeluar ? 'Instansi Penerima Luar' : 'Pemberi Hibah / Kementerian'));
            $pihakLuarNama = $isMasuk
                ? ($specHibah['hibah_pimpinan'] ?? ($specHibah['pimpinan_pemberi'] ?? $pihakLuarInstansi))
                : ($h->nama_penerima ?: ($hibahInfo['nama_penerima'] ?? $pihakLuarInstansi));
            $pihakLuarNip = $isKeluar ? ($h->nip_penerima ?: ($hibahInfo['nip_penerima'] ?? '-')) : '-';
            $pihakLuarJabatan = $isKeluar
                ? ($h->jabatan_penerima ?: ($hibahInfo['jabatan_penerima'] ?? 'Penerima Hibah'))
                : ($specHibah['hibah_jabatan'] ?? 'Pemberi Hibah');

            $nomorBastDefault = $h->nomor_bast ?: ('000.2.3.2/BAST-HB-' . str_pad($h->id, 3, '0', STR_PAD_LEFT) . '/430.10.7/' . $tahunStr);

            $hibahList[] = [
                'id'                   => $h->id,
                'astap_id'             => $h->astap_id,
                'kode'                 => $nomorBastDefault,
                'nomor_bast'           => $nomorBastDefault,
                'tipe_hibah'           => $isKeluar ? 'keluar' : 'masuk',
                'tipe_label'           => $isKeluar ? 'Hibah Keluar RSUD' : 'Hibah Masuk ke RSUD',
                'tanggal_bast'         => $tglCarbon->format('Y-m-d'),
                'tgl_bast_format'      => $hariStr . ', ' . $tglAngka . ' ' . $blnNama . ' ' . $tahunStr,
                'hari'                 => $hariStr,
                'tanggal_angka'        => $tglAngka,
                'tgl_angka'            => $tglAngka,
                'bulan'                => $blnNama,
                'tahun'                => $tahunStr,
                'pemberi'              => $isKeluar ? $rsudInstansi : $pihakLuarInstansi,
                'pemberi_nama'         => $isKeluar ? $rsudNama : $pihakLuarNama,
                'pemberi_nip'          => $isKeluar ? $rsudNip : $pihakLuarNip,
                'pemberi_jabatan'      => $isKeluar ? $rsudJabatan : $pihakLuarJabatan,
                'penerima_instansi'    => $isKeluar ? $pihakLuarInstansi : $rsudInstansi,
                'penerima_nama'        => $isKeluar ? $pihakLuarNama : $rsudNama,
                'penerima_nip'         => $isKeluar ? $pihakLuarNip : $rsudNip,
                'penerima_jabatan'     => $isKeluar ? $pihakLuarJabatan : $rsudJabatan,
                // Alias pihak_1 & pihak_2 untuk format cetak BAST Hibah resmi
                'pihak_1_nama'         => $isMasuk ? $pihakLuarNama : $rsudNama,
                'pihak_1_nip'          => $isMasuk ? $pihakLuarNip : $rsudNip,
                'pihak_1_jabatan'      => $isMasuk ? $pihakLuarJabatan : $rsudJabatan,
                'pihak_1_instansi'     => $isMasuk ? $pihakLuarInstansi : $rsudInstansi,
                'pihak_2_nama'         => $isMasuk ? $rsudNama : $pihakLuarNama,
                'pihak_2_nip'          => $isMasuk ? $rsudNip : $pihakLuarNip,
                'pihak_2_jabatan'      => $isMasuk ? $rsudJabatan : $pihakLuarJabatan,
                'pihak_2_instansi'     => $isMasuk ? $rsudInstansi : $pihakLuarInstansi,
                'direktur_nama'        => 'dr. DIAN ARISANDI, M.Kes',
                'direktur_nip'         => '19730514 200212 2 003',
                'nama_barang'          => $namaBarang,
                'jumlah_volume'        => $volTotal,
                'satuan'               => $satuanStr,
                'nilai_aset'           => (float)$nilaiTotal,
                'nilai_aset_format'    => 'Rp ' . number_format($nilaiTotal, 0, ',', '.'),
                'keterangan'           => $h->keterangan ?: ($astap?->hibah_keterangan ?: ''),
                'dokumen_path'         => $h->dokumen_path ? asset('storage/' . $h->dokumen_path) : null,
                'signed'               => true,
                'tgl_signed'           => $tglCarbon->format('d/m/Y') . ' WIB',
                'qr_hash'              => 'BSRE-KOESNANDI-HIBAH-' . $h->id . '-' . $tahunStr,
                'items'                => $itemsData,
            ];
        }

        // =========================================================================
        // 6. DATA TAB 5: BAST PEMANFAATAN & PENAMBAHAN KEMITRAAN (AKUN 1.5.2)
        // =========================================================================
        $kemitraans = AstapKemitraan::with(['astap.jenisAstap', 'astap.registers', 'astap.reklas', 'objekAstap', 'objekRegister'])
            ->where('is_deleted', 0)
            ->where(function ($q) {
                $q->whereNull('status_konsesi')
                  ->orWhere('status_konsesi', '!=', 'Dibatalkan');
            })
            ->whereHas('astap', function ($q) {
                $q->where('is_deleted', 0);
            })
            ->orderBy('id', 'desc')
            ->get();

        $kemitraanList = [];
        foreach ($kemitraans as $k) {
            $astap = $k->astap;
            $objek = $k->objekAstap;
            $specKmt = is_array($astap?->spesifikasi_json) ? $astap->spesifikasi_json : (json_decode($astap?->spesifikasi_json ?? '[]', true) ?: []);

            $isDimanfaatkan = ($k->tipe_kemitraan ?: 'dimanfaatkan') !== 'ditambahkan';
            $isTerminasi = !empty($k->jenis_terminasi);
            $formatTipe = $isTerminasi
                ? ($k->jenis_terminasi === 'serah_terima_rsud' ? 'serah_terima_rsud' : 'pengembalian')
                : ($isDimanfaatkan ? 'dimanfaatkan' : 'ditambahkan');

            $tglPks = ($isTerminasi && !empty($k->tanggal_terminasi))
                ? $k->tanggal_terminasi
                : ($k->tanggal_pks ?: ($astap?->bast_dokumen_tanggal ?: ($astap?->created_at ?: now())));
            $tglCarbon = Carbon::parse($tglPks);
            $tahunStr = $tglCarbon->format('Y');
            $hariStr = $hariIndo[$tglCarbon->format('l')] ?? 'Senin';
            $tglAngka = $tglCarbon->format('d');
            $tglInt = (int) $tglCarbon->format('d');
            $blnNama = $bulanIndo[(int)$tglCarbon->format('m')] ?? '';

            $tglPksAsli = Carbon::parse($k->tanggal_pks ?: ($astap?->created_at ?: now()));
            $tglPksIndo = (int)$tglPksAsli->format('d') . ' ' . ($bulanIndo[(int)$tglPksAsli->format('m')] ?? '') . ' ' . $tglPksAsli->format('Y');

            $nilaiTotal = (float) ($k->nilai_aset ?: ($astap?->total_realisasi ?: 0));

            // Resolusi nama fisik barang selaras dengan halaman Kemitraan
            $objekNama = $objek?->nama_barang ?: ($astap?->nama_barang ?: 'Objek BMD Kemitraan');
            if ($isDimanfaatkan) {
                if ($astap?->reklas && $astap->reklas->isNotEmpty()) {
                    $lastReklas = $astap->reklas->last();
                    if (!empty($lastReklas?->asal_nama)) {
                        $objekNama = $lastReklas->asal_nama;
                    }
                } elseif (!empty($specKmt['mesin_items'][0]['mesin_nama_barang'])) {
                    $objekNama = $specKmt['mesin_items'][0]['mesin_nama_barang'];
                } elseif (!empty($specKmt['tanah_items'][0]['tanah_nama_barang'])) {
                    $objekNama = $specKmt['tanah_items'][0]['tanah_nama_barang'];
                }
            } else {
                $objekNama = $astap?->nama_barang ?: $objekNama;
            }

            $objekKode = $astap?->kode_108 ?: ($objek?->kode_108 ?: ($isDimanfaatkan ? '1.5.2.01.01.02.001' : '1.5.2.01.01.02.002'));
            $luasVal = $specKmt['luas_m2'] ?? ($specKmt['tanah_luas_m2'] ?? null);
            $skemaVal = $k->skema_kemitraan ?: ($specKmt['skema_kemitraan'] ?? ($isDimanfaatkan ? 'Sewa BMD' : 'Kerja Sama Operasional (KSO)'));

            $nomorPks = $k->nomor_pks ?: ($specKmt['nomor_pks'] ?? ($astap?->bast_dokumen_nomor ?: ('000.2.3.2/PKS-KMT/' . $k->id . '/' . $tahunStr)));
            $prefixKmt = $isTerminasi
                ? ($k->jenis_terminasi === 'serah_terima_rsud' ? 'BAST-KMT-MILIK' : 'BAST-KMT-KEMBALI')
                : ($formatTipe === 'ditambahkan' ? 'BAST-KMT-PENGADAAN' : 'BAST-KMT-MANFAAT');
            $nomorBast = ($isTerminasi && !empty($k->nomor_ba_terminasi))
                ? $k->nomor_ba_terminasi
                : ('000.2.3.2/' . $prefixKmt . '/' . $k->id . '/430.10.7/' . $tahunStr);

            $nibarVal = $k->objek_nibar
                ?: ($k->objekRegister?->nibar
                ?: ($astap?->registers?->first()?->nibar
                ?: ($specKmt['objek_nibar'] ?? ($specKmt['nibar'] ?? ($isDimanfaatkan ? '-' : 'BARU-KMT-' . $k->id)))));

            $volStr = $luasVal
                ? ($luasVal . ' m²')
                : (max(1, (int)($k->jumlah_volume ?: ($astap?->jumlah_volume ?: 1))) . ' ' . ($k->satuan ?: ($astap?->satuan ?: 'Unit')));

            $kondisiStr = $astap?->registers?->first()?->kondisi
                ?: ($specKmt['kondisi'] ?? ($isDimanfaatkan ? 'Baik' : 'Baik (100% Baru)'));

            $tglMulaiStr = $k->tanggal_mulai ? Carbon::parse($k->tanggal_mulai)->format('d/m/Y') : '-';
            $tglSelesaiStr = $k->tanggal_selesai ? Carbon::parse($k->tanggal_selesai)->format('d/m/Y') : '-';
            $masaKonsesi = ($k->tanggal_mulai && $k->tanggal_selesai)
                ? ($tglMulaiStr . ' s.d. ' . $tglSelesaiStr)
                : ($specKmt['jangka_waktu'] ?? '5 (Lima) Tahun');

            $kemitraanList[] = [
                'id'                   => $k->id,
                'astap_id'             => $k->astap_id,
                'kode'                 => $nomorPks,
                'nomor_pks'            => $nomorPks,
                'nomor_bast'           => $nomorBast,
                'format_tipe'          => $formatTipe,
                'mitra_nama'           => $k->mitra_nama ?: ($specKmt['mitra_nama'] ?? 'Mitra Kerja Sama'),
                'mitra_pimpinan'       => $k->mitra_pimpinan ?: ($specKmt['mitra_pimpinan'] ?? 'Pimpinan / Direktur Rekanan'),
                'mitra_jabatan'        => 'Pimpinan / Kuasa Direksi',
                'mitra_alamat'         => $k->mitra_alamat ?: ($specKmt['mitra_alamat'] ?? 'Kabupaten Bondowoso'),
                'skema_kemitraan'      => $skemaVal,
                'tipe_kemitraan'       => $isDimanfaatkan ? 'dimanfaatkan' : 'ditambahkan',
                'tipe_label'           => strtoupper($skemaVal),
                'alur_label'           => $isDimanfaatkan ? 'Aset RSUD ➔ Mitra' : 'Aset Mitra ➔ RSUD',
                'jenis_terminasi'      => $k->jenis_terminasi,
                'nomor_ba_terminasi'   => $k->nomor_ba_terminasi,
                'tanggal_ba_terminasi' => $k->tanggal_ba_terminasi ? Carbon::parse($k->tanggal_ba_terminasi)->format('d/m/Y') : null,
                'tanggal_pks'          => $tglCarbon->format('Y-m-d'),
                'tanggal_pks_indo'     => $tglPksIndo,
                'tgl_bast_format'      => $hariStr . ', ' . $tglAngka . ' ' . $blnNama . ' ' . $tahunStr,
                'hari_tanggal'         => $hariStr . ' tanggal ' . $tglInt . ' ' . $blnNama . ' ' . $tahunStr,
                'hari'                 => $hariStr,
                'tanggal_angka'        => $tglAngka,
                'bulan'                => $blnNama,
                'tahun'                => $tahunStr,
                'tanggal_mulai'        => $tglMulaiStr,
                'tanggal_selesai'      => $tglSelesaiStr,
                'masa_konsesi'         => $masaKonsesi,
                'objek_nama'           => $objekNama,
                'objek_merk'           => $specKmt['merk'] ?? ($specKmt['mesin_merk'] ?? ''),
                'objek_type'           => $specKmt['type'] ?? ($specKmt['mesin_type'] ?? ''),
                'objek_no_pabrik'      => $specKmt['no_pabrik'] ?? ($specKmt['mesin_no_pabrik'] ?? ''),
                'objek_kode'           => $objekKode,
                'objek_nibar'          => $nibarVal,
                'objek_volume'         => $volStr,
                'objek_kondisi'        => $kondisiStr,
                'objek_luas'           => $luasVal ? ($luasVal . ' m²') : '-',
                'objek_lokasi'         => $astap?->alamat_barang ?: 'Kompleks RSUD Dr. H. Koesnandi Bondowoso',
                'nilai_aset'           => (float)$nilaiTotal,
                'nilai_aset_angka'     => number_format($nilaiTotal, 0, ',', '.'),
                'nilai_aset_format'    => 'Rp ' . number_format($nilaiTotal, 0, ',', '.'),
                'direktur_nama'        => 'dr. YUS PRIYATNA ADRYANTO, Sp.P, FISR',
                'direktur_nip'         => '19771002 200604 1 006',
                'direktur_pangkat'     => 'Pembina Tingkat I (IV/b)',
                'direktur_jabatan'     => 'Direktur RSUD dr. H. Koesnandi Bondowoso',
                'pb_nama'              => 'BUDI HARTONO, S.Sos',
                'pb_nip'               => '19760229 200801 1 010',
                'status'               => $k->status_konsesi ?: 'Aktif',
                'status_pks'           => $k->status_konsesi ?: 'Aktif',
                'signed'               => true,
                'tgl_signed'           => $tglCarbon->format('d/m/Y') . ' WIB',
                'qr_hash'              => preg_replace('/[^a-zA-Z0-9]/', '-', $nomorBast) ?: ('BSRE-KOESNANDI-KMT-' . $k->id . '-' . $tahunStr),
                'dokumen_pks_path'     => $k->dokumen_path ? asset('storage/' . $k->dokumen_path) : null,
                'berkas_terminasi_url' => $k->berkas_ba_terminasi ? asset('storage/' . $k->berkas_ba_terminasi) : null,
            ];
        }

        // =========================================================================
        // 6. DATA BAST BELANJA BARANG (AKUN 5.1.02 / PERBEKALAN OPERASIONAL)
        // =========================================================================
        $belanjaBarangs = AstapBelanjaBarang::with([
                'astaps.jenisAstap',
                'astaps.registers.unit',
                'astaps.unit',
                'astap.jenisAstap',
                'astap.registers.unit',
            ])
            ->where('is_deleted', 0)
            ->orderBy('tanggal_faktur', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $belanjaBarangList = [];
        foreach ($belanjaBarangs as $b) {
            $astapsCol = $b->astaps;
            if ($astapsCol->isEmpty() && $b->astap) {
                $astapsCol = collect([$b->astap]);
            }

            $rawTgl = $b->getRawOriginal('tanggal_faktur');
            $tglCarbon = $rawTgl ? Carbon::parse($rawTgl) : ($b->created_at ? Carbon::parse($b->created_at) : Carbon::now());
            $hariStr = $hariIndo[$tglCarbon->format('l')] ?? 'Senin';
            $tglAngka = $tglCarbon->format('d');
            $bulanStr = $bulanIndo[(int)$tglCarbon->format('m')] ?? 'Januari';
            $tahunStr = $tglCarbon->format('Y');

            $nomorBast = '000.2.3.2/BAST-BLJ/' . str_pad($b->id, 3, '0', STR_PAD_LEFT) . '/430.10.7/' . $tahunStr;
            $firstAstap = $astapsCol->first();
            $specFirst = $firstAstap?->spesifikasi_json ?? [];
            $spkNomor = $specFirst['spk_nomor'] ?? ('SPK/' . str_pad($b->id, 3, '0', STR_PAD_LEFT) . '/RSUD/' . $tahunStr);

            $itemsBelanja = [];
            $totalVol = 0;
            $sumRealisasi = 0;
            foreach ($astapsCol as $it) {
                $vol = (int) ($it->jumlah_volume ?: 1);
                $harga = (float) ($it->harga_satuan ?: 0);
                $sub = (float) ($it->total_realisasi ?: ($vol * $harga));
                $totalVol += $vol;
                $sumRealisasi += $sub;

                $kode108 = $it->jenisAstap?->sub_sub_rincian_objek ?: ($it->jenisAstap?->jenis ?: '1.3.2.00.00.00');
                $regs = ($it->registers ?? collect())->map(function ($r) {
                    return [
                        'id'          => $r->id,
                        'nibar'       => $r->nibar ?: ($r->no_register ?: '-'),
                        'no_register' => $r->no_register ?: ($r->nibar ?: '-'),
                        'kondisi'     => $r->kondisi ?: 'Baik',
                    ];
                })->values()->all();

                $ruanganNama = $it->unit?->nama ?: ($it->alamat_barang ?: 'Belum Ditempatkan');
                $itemsBelanja[] = [
                    'id'            => $it->id,
                    'nama_barang'   => $it->nama_barang ?: 'Barang Pengadaan Operasional',
                    'kode_108'      => $kode108,
                    'jumlah_volume' => $vol,
                    'volume'        => $vol,
                    'satuan'        => $it->satuan ?: 'Unit',
                    'harga_satuan'  => $harga,
                    'subtotal'      => $sub,
                    'nilai_total'   => $sub,
                    'ruangan'       => $ruanganNama,
                    'registers'     => $regs,
                ];
            }

            $totalBeli = (float) ($b->total_pembelian ?: $sumRealisasi);
            $terbilangStr = trim(self::terbilang($totalBeli)) . ' Rupiah';
            if ($terbilangStr === 'Rupiah') {
                $terbilangStr = 'Nol Rupiah';
            }

            $belanjaBarangList[] = [
                'id'                     => $b->id,
                'belanja_id'             => $b->id,
                'nomor_faktur'           => $b->nomor_faktur ?: ('FKT-BLJ-' . $b->id),
                'spk_nomor'              => $spkNomor,
                'nomor_bast'             => $nomorBast,
                'tanggal_faktur'         => $tglCarbon->format('d/m/Y'),
                'tanggal_faktur_raw'     => $tglCarbon->format('Y-m-d'),
                'tgl_bast_format'        => $hariStr . ', ' . $tglAngka . ' ' . $bulanStr . ' ' . $tahunStr,
                'hari'                   => $hariStr,
                'tgl_angka'              => $tglAngka,
                'tanggal_angka'          => $tglAngka,
                'bulan'                  => $bulanStr,
                'tahun'                  => $tahunStr,
                'toko_penyedia'          => $b->toko_penyedia ?: 'Toko Rekanan Penyedia',
                'pihak_1_nama'           => $b->toko_penyedia ?: 'Toko Rekanan Penyedia',
                'pihak_1_jabatan'        => 'Pimpinan / Rekanan Penyedia',
                'pihak_2_nama'           => 'BUDI HARTONO, S.Sos',
                'pihak_2_nip'            => '19760229 200801 1 010',
                'pihak_2_jabatan'        => 'Pengurus Barang Pengguna',
                'pihak_2_instansi'       => 'RSUD dr. H. Koesnandi Kabupaten Bondowoso',
                'ppk_nama'               => 'dr. YUS PRIYATNA ADRYANTO, Sp.P, FISR.',
                'ppk_nip'                => '19771002 200604 1 006',
                'total_pembelian'        => $totalBeli,
                'total_pembelian_format' => 'Rp ' . number_format($totalBeli, 0, ',', '.'),
                'total_volume'           => $totalVol ?: 1,
                'status_alokasi'         => $b->status_alokasi ?: 'belum_ditempatkan',
                'terbilang'              => $terbilangStr,
                'keterangan'             => $b->keterangan ?: '-',
                'status'                 => 'Terverifikasi (Akun 5.1.02)',
                'signed'                 => true,
                'qr_hash'                => preg_replace('/[^a-zA-Z0-9]/', '-', $nomorBast) ?: ('BSRE-KOESNANDI-BLJ-' . $b->id),
                'dokumen_faktur_url'     => $b->dokumen_faktur ? asset('storage/' . $b->dokumen_faktur) : null,
                'dokumen_kuitansi_url'   => $b->dokumen_kuitansi ? asset('storage/' . $b->dokumen_kuitansi) : null,
                'items'                  => $itemsBelanja,
            ];
        }

        $units = Unit::orderBy('nama', 'asc')->get()->map(function($u) {
            return [
                'id'     => $u->id,
                'nama'   => $u->nama,
                'tipe'   => $u->tipe,
                'kepala' => $u->kepala,
                'nip'    => $u->nip,
            ];
        });

        return view('pages.berita_acara.index', [
            'tahun'                  => $tahun,
            'availableYears'         => $availableYears,
            'triwulanDataJson'       => json_encode($triwulanData),
            'distribusiListJson'     => json_encode($distribusiList),
            'mutasiListJson'         => json_encode($mutasiList),
            'mutasiEksternalListJson'=> json_encode($mutasiEksternalList),
            'hibahListJson'          => json_encode($hibahList),
            'kemitraanListJson'      => json_encode($kemitraanList),
            'belanjaBarangListJson'  => json_encode($belanjaBarangList),
            'unitsJson'              => json_encode($units),
        ]);
    }

    /**
     * Helper: Terbilang Angka Nominal Rupiah
     */
    public static function terbilang($angka): string
    {
        $angka = floor(abs((float) $angka));
        $baca = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
        if ($angka < 12) {
            return ' ' . $baca[(int)$angka];
        } elseif ($angka < 20) {
            return self::terbilang($angka - 10) . ' Belas';
        } elseif ($angka < 100) {
            return self::terbilang(floor($angka / 10)) . ' Puluh' . self::terbilang(fmod($angka, 10));
        } elseif ($angka < 200) {
            return ' Seratus' . self::terbilang($angka - 100);
        } elseif ($angka < 1000) {
            return self::terbilang(floor($angka / 100)) . ' Ratus' . self::terbilang(fmod($angka, 100));
        } elseif ($angka < 2000) {
            return ' Seribu' . self::terbilang($angka - 1000);
        } elseif ($angka < 1000000) {
            return self::terbilang(floor($angka / 1000)) . ' Ribu' . self::terbilang(fmod($angka, 1000));
        } elseif ($angka < 1000000000) {
            return self::terbilang(floor($angka / 1000000)) . ' Juta' . self::terbilang(fmod($angka, 1000000));
        } elseif ($angka < 1000000000000) {
            return self::terbilang(floor($angka / 1000000000)) . ' Miliar' . self::terbilang(fmod($angka, 1000000000));
        } elseif ($angka < 1000000000000000) {
            return self::terbilang(floor($angka / 1000000000000)) . ' Triliun' . self::terbilang(fmod($angka, 1000000000000));
        }
        return '';
    }

    /**
     * Simpan Perubahan Metadata BAST Triwulan
     */
    public function saveTriwulan(Request $request, $key)
    {
        $tahun = $request->input('tahun', '2026');
        $defaultLokasi = 'Rumah Sakit Umum Daerah dr. H. Koesnandi Kabupaten Bondowoso';
        $doc = AstapBastTriwulan::firstOrCreate(
            ['tahun' => $tahun, 'triwulan' => $key],
            ['lokasi' => $request->input('lokasi', $defaultLokasi)]
        );

        $doc->update([
            'nomor_surat'    => $request->input('nomor_surat', $doc->nomor_surat),
            'tanggal_bast'   => $request->input('tanggal_bast', $doc->tanggal_bast),
            'lokasi'         => $request->input('lokasi', $doc->lokasi ?: $defaultLokasi),
            'pihak1_nama'    => $request->input('pihak1_nama', $doc->pihak1_nama),
            'pihak1_nip'     => $request->input('pihak1_nip', $doc->pihak1_nip),
            'pihak1_jabatan' => $request->input('pihak1_jabatan', $doc->pihak1_jabatan),
            'pihak2_nama'    => $request->input('pihak2_nama', $doc->pihak2_nama),
            'pihak2_nip'     => $request->input('pihak2_nip', $doc->pihak2_nip),
            'pihak2_jabatan' => $request->input('pihak2_jabatan', $doc->pihak2_jabatan),
            'direktur_nama'  => $request->input('direktur_nama', $doc->direktur_nama),
            'direktur_nip'   => $request->input('direktur_nip', $doc->direktur_nip),
            'catatan'        => $request->input('catatan', $doc->catatan),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Dokumen BAST ' . $key . ' Tahun ' . $tahun . ' berhasil diperbarui!',
            'data'    => $doc
        ]);
    }

    /**
     * Tanda Tangan Digital BSrE Dokumen BAST Triwulan (Toggle TTD & Batalkan TTD)
     */
    public function signTriwulan(Request $request, $key)
    {
        $tahun = $request->input('tahun', '2026');
        $doc = AstapBastTriwulan::firstOrCreate(['tahun' => $tahun, 'triwulan' => $key]);

        // Tentukan status tanda tangan: jika dikirim di request gunakan itu, jika tidak toggle nilai saat ini
        $newSigned = $request->has('signed')
            ? filter_var($request->input('signed'), FILTER_VALIDATE_BOOLEAN)
            : !$doc->signed;

        if ($newSigned) {
            $timeStr = date('d/m/Y H:i') . ' WIB';
            $qrHash = 'BSRE-KOESNANDI-BAST-' . $key . '-' . $tahun . '-' . rand(1000, 9999);
            $status = 'Telah Ditandatangani BSrE';
            $message = 'Dokumen BAST ' . $key . ' Tahun ' . $tahun . ' berhasil ditandatangani secara elektronik (BSrE)!';
        } else {
            $timeStr = '-';
            $qrHash = '';
            $status = 'Draft';
            $message = 'Tanda tangan digital BSrE Dokumen BAST ' . $key . ' Tahun ' . $tahun . ' berhasil dibatalkan.';
        }

        $doc->update([
            'signed'     => $newSigned,
            'status'     => $status,
            'tgl_signed' => $newSigned ? $timeStr : null,
            'qr_hash'    => $newSigned ? $qrHash : null,
        ]);

        return response()->json([
            'success'    => true,
            'signed'     => $newSigned,
            'tgl_signed' => $timeStr,
            'qr_hash'    => $qrHash,
            'status'     => $status,
            'message'    => $message
        ]);
    }

    /**
     * Tanda Tangan Digital BSrE Dokumen BAST Mutasi Eksternal (Toggle TTD & Batalkan TTD)
     */
    public function signMutasiEksternal(Request $request, $id)
    {
        $mutasi = MutasiEksternal::where('is_deleted', 0)->findOrFail($id);

        $newSigned = $request->has('signed')
            ? filter_var($request->input('signed'), FILTER_VALIDATE_BOOLEAN)
            : !$mutasi->signed;

        if ($newSigned) {
            $timeStr = date('d/m/Y H:i') . ' WIB';
            $qrHash = 'BSRE-KOESNANDI-EXT-' . $mutasi->id . '-' . date('Y') . '-' . rand(1000, 9999);
            $status = 'Telah Ditandatangani BSrE';
            $message = 'Dokumen BAST Mutasi Eksternal (' . ($mutasi->nomor_bamb ?: ('ID: ' . $mutasi->id)) . ') berhasil ditandatangani secara elektronik (BSrE)!';
        } else {
            $timeStr = '-';
            $qrHash = null;
            $status = 'Draft';
            $message = 'Tanda tangan digital BSrE Dokumen BAST Mutasi Eksternal (' . ($mutasi->nomor_bamb ?: ('ID: ' . $mutasi->id)) . ') berhasil dibatalkan.';
        }

        DB::transaction(function () use ($mutasi, $newSigned, $status, $timeStr, $qrHash) {
            $mutasi->update([
                'signed'     => $newSigned,
                'status'     => $status,
                'tgl_signed' => $newSigned ? $timeStr : null,
                'qr_hash'    => $qrHash,
            ]);
        });

        return response()->json([
            'success'    => true,
            'signed'     => $newSigned,
            'tgl_signed' => $timeStr,
            'qr_hash'    => $qrHash ?? '',
            'status'     => $status,
            'message'    => $message
        ]);
    }

    /**
     * Tanda Tangan Digital BSrE Dokumen BAMB Mutasi Internal (Toggle TTD & Batalkan TTD)
     */
    public function signMutasi(Request $request, $id)
    {
        $mutasi = AstapMutasi::where('is_deleted', 0)->findOrFail($id);

        $newSigned = $request->has('signed')
            ? filter_var($request->input('signed'), FILTER_VALIDATE_BOOLEAN)
            : !$mutasi->signed;

        if ($newSigned) {
            $timeStr = date('d/m/Y H:i') . ' WIB';
            $qrHash = 'BSRE-KOESNANDI-' . ($mutasi->nomor_bamb ?: ('MTS-' . $mutasi->id));
            $status = 'Telah Ditandatangani BSrE';
            $message = 'Dokumen BAMB Mutasi Internal (' . ($mutasi->nomor_bamb ?: ('ID: ' . $mutasi->id)) . ') berhasil ditandatangani secara elektronik (BSrE)!';
        } else {
            $timeStr = '-';
            $qrHash = null;
            $status = 'Belum TTD';
            $message = 'Tanda tangan digital BSrE Dokumen BAMB Mutasi Internal (' . ($mutasi->nomor_bamb ?: ('ID: ' . $mutasi->id)) . ') berhasil dibatalkan.';
        }

        $mutasi->update([
            'signed'     => $newSigned,
            'tgl_signed' => $newSigned ? $timeStr : null,
            'qr_hash'    => $qrHash,
        ]);

        return response()->json([
            'success'    => true,
            'signed'     => $newSigned,
            'tgl_signed' => $timeStr,
            'qr_hash'    => $qrHash ?? '',
            'status'     => $status,
            'message'    => $message,
        ]);
    }

    /**
     * Halaman Publik Validasi Sertifikat TTE BSrE (Tanpa Perlu Login)
     */
    public function validasiTte($hash)
    {
        $judul = 'Berita Acara Serah Terima Barang';
        $nomor = '000.2.3.2/224/430.10.7/2026';
        $nama = 'BUDI HARTONO, S.Sos';
        $nip = '19760229 200801 1 010';
        $jabatan = 'Pengurus Barang Aset Pada RSUD dr. H. Koesnandi Kabupaten Bondowoso';
        $tgl = date('d/m/Y H:i') . ' WIB';

        // 1. Cek tabel BAST Triwulan
        $tw = \App\Models\AstapBastTriwulan::where('qr_hash', $hash)->orWhere('nomor_surat', $hash)->first();
        if ($tw) {
            $judul = 'Berita Acara Serah Terima Barang (' . $tw->triwulan . ')';
            $nomor = $tw->nomor_surat;
            $nama = $tw->pihak2_nama ?: 'BUDI HARTONO, S.Sos';
            $nip = $tw->pihak2_nip ?: '19760229 200801 1 010';
            $jabatan = $tw->pihak2_jabatan ?: 'Pengurus Barang Aset Pada RSUD dr. H. Koesnandi';
            $tgl = $tw->tgl_signed ?: ($tw->tanggal_bast ? date('d/m/Y', strtotime($tw->tanggal_bast)) . ' WIB' : date('d/m/Y H:i') . ' WIB');
        }

        // 2. Cek tabel Distribusi
        $dst = \App\Models\Distribusi::where('kode', $hash)->orWhere('bast_nomor', $hash)->first();
        if ($dst) {
            $judul = 'Berita Acara Serah Terima Distribusi Aset';
            $nomor = $dst->bast_nomor ?: ($dst->kode . ' / BAST / 430.10.7 / 2026');
            $nama = 'BUDI HARTONO, S.Sos';
            $nip = '19760229 200801 1 010';
            $jabatan = 'Pengurus Barang Aset (Instalasi Perbekalan) RSUD dr. H. Koesnandi';
            $tgl = $dst->tgl_signed ?: ($dst->tanggal_distribusi ? date('d/m/Y', strtotime($dst->tanggal_distribusi)) . ' WIB' : date('d/m/Y H:i') . ' WIB');
        }

        // 3. Cek tabel Mutasi Internal
        $mts = \App\Models\AstapMutasi::where('nomor_bamb', $hash)->where('is_deleted', 0)->first();
        if ($mts) {
            $judul = 'Berita Acara Mutasi Barang (BAMB)';
            $nomor = $mts->nomor_bamb;
            $nama = $mts->penanggung_jawab_asal ?: 'Kepala Ruangan Pengirim';
            $nip = '-';
            $jabatan = 'Penanggung Jawab Ruangan ' . ($mts->ruangan_asal ?? '');
            $tgl = $mts->tgl_persetujuan_admin ?: ($mts->tanggal_mutasi ? date('d/m/Y', strtotime($mts->tanggal_mutasi)) . ' WIB' : date('d/m/Y H:i') . ' WIB');
        }

        // 4. Cek tabel Mutasi Eksternal (Transfer Antar-OPD)
        $ext = \App\Models\MutasiEksternal::where(function($q) use ($hash) {
            $q->where('qr_hash', $hash)->orWhere('nomor_bamb', $hash);
        })->where('is_deleted', 0)->first();
        if ($ext) {
            $judul = $ext->tipe === 'keluar' ? 'Berita Acara Serah Terima (BAST) Mutasi Keluar OPD' : 'Berita Acara Serah Terima (BAST) Mutasi Masuk OPD';
            $nomor = $ext->nomor_bamb ?: ('BAST-EXT-' . $ext->id);
            if ($ext->tipe === 'keluar') {
                $nama = ($ext->pj_asal_nama && !str_contains(strtolower($ext->pj_asal_nama), 'yus')) ? $ext->pj_asal_nama : 'BUDI HARTONO, S.Sos';
                $nip = ($ext->pj_asal_nip && $ext->pj_asal_nip !== '-' && !str_contains($ext->pj_asal_nip, '19690412') && !str_contains($ext->pj_asal_nip, '19771002')) ? $ext->pj_asal_nip : '19760229 200801 1 010';
                $jabatan = ($ext->pj_asal_jabatan && !str_contains(strtolower($ext->pj_asal_jabatan), 'direktur')) ? $ext->pj_asal_jabatan : 'Pengurus Barang Pengguna RSUD Dr. H. Koesnandi';
            } else {
                $nama = $ext->pj_tujuan_nama ?: 'BUDI HARTONO, S.Sos';
                $nip = $ext->pj_tujuan_nip ?: '19760229 200801 1 010';
                $jabatan = $ext->pj_tujuan_jabatan ?: 'Pengurus Barang / PPK RSUD Dr. H. Koesnandi';
            }
            $tgl = $ext->tgl_signed ?: ($ext->tanggal_mutasi ? date('d/m/Y', strtotime($ext->tanggal_mutasi)) . ' WIB' : date('d/m/Y H:i') . ' WIB');
        }

        // Fallback parser jika hash mengandung kata kunci PPK (hanya bila tidak ditemukan record di database)
        if (!$tw && !$dst && !$mts && !$ext && str_contains($hash, 'PPK')) {
            $nama = 'dr. YUS PRIYATNA ADRYANTO, Sp.P, FISR';
            $nip = '19771002 200604 1 006';
            $jabatan = 'Pejabat Pembuat Komitmen (PPK) RSUD dr. H. Koesnandi';
        }

        return view('pages.public_tte_verify', [
            'qrHash'       => $hash,
            'judulDokumen' => $judul,
            'nomorSurat'   => $nomor,
            'signerNama'   => $nama,
            'signerNip'    => $nip,
            'signerJabatan'=> $jabatan,
            'tglSigned'    => $tgl,
        ]);
    }
}
