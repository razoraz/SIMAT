<?php

namespace App\Http\Controllers;

use App\Models\Astap;
use App\Models\AstapBelanjaBarang;
use App\Models\AstapBelanjaModal;
use App\Models\AstapBastTriwulan;
use App\Models\AstapKemitraan;
use App\Models\AstapMutasi;
use App\Models\AstapMutasiRegister;
use App\Models\AstapRegister;
use App\Models\AstapReklas;
use App\Models\Distribusi;
use App\Models\DistribusiItemRegister;
use App\Models\JenisAstap;
use App\Models\JenisPengadaan;
use App\Models\MutasiEksternal;
use App\Models\PeriodeTutupBuku;
use App\Models\RekeningBelanja;
use App\Models\Unit;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AstapController extends Controller
{
    /**
     * Helper data unik Rekanan / Penyedia
     */
    public static function getDistinctPenyedias()
    {
                try {
                    return \App\Models\AstapBelanjaModal::whereNotNull('penyedia_nama')
                        ->where('penyedia_nama', '!=', '')
                        ->with('astap:id,spesifikasi_json')
                        ->orderBy('id', 'desc')
                        ->get(['astap_id', 'penyedia_nama', 'penyedia_pemilik', 'penyedia_rekening_nama', 'penyedia_rekening_nomor', 'penyedia_alamat'])
                        ->map(function($m) {
                            $spec = $m->astap?->spesifikasi_json;
                            if (is_string($spec)) {
                                try { $spec = json_decode($spec, true); } catch (\Throwable $e) { $spec = []; }
                            }
                            $tel = is_array($spec) ? ($spec['penyedia_telepon'] ?? ($spec['penyedia_kontak'] ?? '')) : '';
                            return [
                                'nama'           => trim($m->penyedia_nama),
                                'pemilik'        => $m->penyedia_pemilik ?? '',
                                'telepon'        => $tel ?: '',
                                'rekening_nama'  => $m->penyedia_rekening_nama ?? '',
                                'rekening_nomor' => $m->penyedia_rekening_nomor ?? '',
                                'alamat'         => $m->penyedia_alamat ?? '',
                            ];
                        })
                        ->unique(fn($p) => strtolower(trim($p['nama'])))
                        ->values();
                } catch (\Throwable $e) {
                    return collect();
                }
    }

    /**
     * Helper data unik Pejabat Pembuat Komitmen (PPK)
     */
    public static function getDistinctPejabats()
    {
        return \App\Http\Controllers\MutasiEksternalController::getDistinctPejabats();
    }

    /**
     * Tampilkan data tabel ASTAP
     */
    public function index()
    {
        $fmtDate = function($val, $fallback = '-') {
            if (empty($val)) return $fallback;
            if ($val instanceof \DateTimeInterface) return $val->format('d/m/Y');
            if (is_string($val)) {
                $valTrim = trim($val);
                if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $valTrim)) return $valTrim;
                try {
                    return \Carbon\Carbon::parse($valTrim)->format('d/m/Y');
                } catch (\Throwable $e) {
                    return $valTrim;
                }
            }
            return $fallback;
        };

        $astaps = \App\Models\Astap::where('is_deleted', 0)
            ->with([
                'registers' => function($q) {
                    $q->where('is_deleted', 0);
                },
                'registers.unit',
                'registers.mutasis' => function($q) {
                    $q->where('status', 'Disetujui Admin (Selesai)');
                }, 
                'jenisAstap', 
                'rekeningBelanja', 
                'jenisPengadaan', 
                'unit',
                'belanjaModal',
                'belanjaBarang',
                'mutasiEksternal',
                'mutasiEksternalMasuk',
                'hibahDetail',
                'hibahs',
                'reklas' => function($q) {
                    $q->where('is_deleted', 0)->orderBy('id', 'desc');
                },
                'kemitraan',
                'mutasiEksternals' => function($q) {
                    $q->where('is_deleted', 0)->orderBy('id', 'desc');
                }
            ])
            ->orderBy('id', 'desc')
            ->get()
            ->map(function($a) use ($fmtDate) {
                $spec = is_array($a->spesifikasi_json) ? $a->spesifikasi_json : (json_decode($a->spesifikasi_json, true) ?? []);

                // Sinkronisasi otomatis repeater items spesifikasi dengan sisa unit register
                $regCount = $a->registers ? $a->registers->count() : ($a->jumlah_volume ?: 1);
                $repeatersConfig = [
                    'tanah_items' => ['tanah_jumlah_bidang'],
                    'mesin_items' => ['mesin_jumlah_barang'],
                    'gedung_items' => ['gedung_jumlah_bangunan'],
                    'jaringan_items' => ['jaringan_jumlah', 'jaringan_jumlah_barang'],
                    'lainnya_items' => ['lainnya_jumlah_barang'],
                    'atb_items' => ['atb_jumlah'],
                    'kdp_items' => ['kdp_jumlah_bangunan'],
                ];
                $needsDbUpdate = false;
                foreach ($repeatersConfig as $itemsKey => $qtyKeys) {
                    if (!empty($spec[$itemsKey]) && is_array($spec[$itemsKey])) {
                        $quota = $regCount;
                        $syncedItems = [];
                        foreach ($spec[$itemsKey] as $it) {
                            if ($quota <= 0) break;
                            $activeQtyKey = null;
                            $curQty = 1;
                            foreach ($qtyKeys as $k) {
                                if (isset($it[$k]) && is_numeric($it[$k])) {
                                    $activeQtyKey = $k;
                                    $curQty = floatval($it[$k]);
                                    break;
                                }
                            }
                            if ($curQty <= 0) $curQty = 1;

                            if ($curQty <= $quota) {
                                if ($activeQtyKey) $it[$activeQtyKey] = $curQty;
                                $syncedItems[] = $it;
                                $quota -= $curQty;
                            } else {
                                if ($activeQtyKey) $it[$activeQtyKey] = $quota;
                                $syncedItems[] = $it;
                                $quota = 0;
                                break;
                            }
                        }
                        if (count($syncedItems) !== count($spec[$itemsKey])) {
                            $needsDbUpdate = true;
                        }
                        $spec[$itemsKey] = $syncedItems;
                    }
                }

                if ($needsDbUpdate || ($a->registers && $a->registers->count() > 0 && $a->jumlah_volume != $a->registers->count())) {
                    $a->spesifikasi_json = $spec;
                    if ($a->registers && $a->registers->count() > 0) {
                        $a->jumlah_volume = $a->registers->count();
                    }
                    // Read-only in-memory synchronization for response — zero write locks on GET requests
                }

                $firstReg = $a->registers ? $a->registers->first() : null;
                $ja = $a->jenisAstap;
                $jp = $a->jenisPengadaan;
                $rb = $a->rekeningBelanja;
                $kode108Val = $a->kode_108 ?: ($ja ? ($ja->sub_sub_rincian_objek ?: $ja->jenis) : '');
                $latestReklas = $a->reklas ? $a->reklas->first() : null;
                $reklasCount = $a->reklas ? $a->reklas->count() : 0;
                $hasEverReklas = $reklasCount > 0 || (bool) $a->is_reklas || !empty($a->jenis_reklas);

                $latestMutasiKeluar = $a->mutasiEksternals ? $a->mutasiEksternals->where('tipe', 'keluar')->first() : null;
                $activeRegsCount = $a->registers ? $a->registers->where('status', '!=', 'Mutasi Keluar OPD')->count() : 0;
                $mutatedRegsCount = $a->registers ? $a->registers->where('status', 'Mutasi Keluar OPD')->count() : 0;
                $isFullMutasiKeluar = ($a->jenis_reklas === 'MUTASI_EKSTERNAL') || ($mutatedRegsCount > 0 && $activeRegsCount === 0);
                $isPartialMutasiKeluar = ($mutatedRegsCount > 0 && $activeRegsCount > 0);
                $isMutasiKeluar = $isFullMutasiKeluar || $isPartialMutasiKeluar;
                $skpdTujuanNama = $latestMutasiKeluar?->opd_tujuan ?: ($spec['mutasi_info']['skpd_tujuan'] ?? ($latestReklas?->tujuan_nama ?? null));

                // Klasifikasi Pemanfaatan BMD RSUD vs Aset Baru Ditambahkan Mitra
                $isKemitraanAset = $a->isKemitraan() || $a->sumber_dana === 'kemitraan' || !empty($a->kemitraan);
                $isBmdDimanfaatkan = false;
                $isKemitraanReklas = false;
                if ($isKemitraanAset) {
                    $statusKonsesi = $a->kemitraan?->status_konsesi;
                    $isReklasSelesai = ($statusKonsesi === 'Selesai / Reklasifikasi' || $statusKonsesi === 'Selesai')
                        || ($latestReklas && $latestReklas->asal_kib === 'KEMITRAAN' && $latestReklas->tujuan_kib !== 'KEMITRAAN');

                    if ($isReklasSelesai) {
                        $isKemitraanReklas = true;
                        $isBmdDimanfaatkan = false;
                    } else {
                        $explicitTipe = $a->kemitraan?->tipe_kemitraan ?: ($spec['tipe_kemitraan'] ?? null);
                        if ($explicitTipe === 'ditambahkan') {
                            $isBmdDimanfaatkan = false;
                        } elseif ($explicitTipe === 'dimanfaatkan') {
                            $isBmdDimanfaatkan = true;
                        } elseif ($a->is_reklas || $hasEverReklas || $a->jenis_reklas === 'KOREKSI_REKENING' || ($latestReklas && $latestReklas->tujuan_kib === 'KEMITRAAN') || !empty($spec['split_parent_id']) || !empty($a->kemitraan?->objek_astap_id)) {
                            $isBmdDimanfaatkan = true;
                        } else {
                            $nb = strtolower($a->nama_barang ?? '');
                            $isBmdDimanfaatkan = str_starts_with($nb, 'sewa ') || str_contains($nb, 'pemanfaatan');
                        }
                    }
                }

                $mutasiKeluarData = null;
                if ($latestMutasiKeluar) {
                    $mutasiKeluarData = [
                        'id' => $latestMutasiKeluar->id,
                        'nomor_bamb' => $latestMutasiKeluar->nomor_bamb,
                        'tanggal_mutasi' => $latestMutasiKeluar->tanggal_mutasi ? $latestMutasiKeluar->tanggal_mutasi->format('d M Y') : '-',
                        'tanggal_mutasi_raw' => $latestMutasiKeluar->tanggal_mutasi ? $latestMutasiKeluar->tanggal_mutasi->format('Y-m-d') : '',
                        'opd_asal' => $latestMutasiKeluar->opd_asal,
                        'opd_tujuan' => $latestMutasiKeluar->opd_tujuan,
                        'pj_tujuan_nama' => $latestMutasiKeluar->pj_tujuan_nama,
                        'pj_tujuan_nip' => $latestMutasiKeluar->pj_tujuan_nip,
                        'pj_tujuan_jabatan' => $latestMutasiKeluar->pj_tujuan_jabatan,
                        'nomor_sk_dasar' => $latestMutasiKeluar->nomor_sk_dasar,
                        'alamat_instansi' => $latestMutasiKeluar->alamat_instansi,
                        'status' => $latestMutasiKeluar->status,
                        'cetak_url' => route('mutasi.eksternal.cetak', ['id' => $latestMutasiKeluar->id]),
                    ];
                } elseif (!empty($spec['mutasi_info']) || $a->jenis_reklas === 'MUTASI_EKSTERNAL' || $isMutasiKeluar) {
                    $mInfo = $spec['mutasi_info'] ?? [];
                    $skpdTujuan = $mInfo['skpd_tujuan'] ?? ($latestReklas?->tujuan_nama ?? ($skpdTujuanNama ?: 'OPD Luar'));
                    $mutasiKeluarData = [
                        'id' => null,
                        'nomor_bamb' => $mInfo['nomor_bast'] ?? ($latestReklas?->nomor_ba_reklas ?? '-'),
                        'tanggal_mutasi' => !empty($mInfo['tanggal_bast']) ? $fmtDate($mInfo['tanggal_bast']) : ($latestReklas?->tanggal_reklas ? $latestReklas->tanggal_reklas->format('d M Y') : '-'),
                        'tanggal_mutasi_raw' => $mInfo['tanggal_bast'] ?? ($latestReklas?->tanggal_reklas ? $latestReklas->tanggal_reklas->format('Y-m-d') : ''),
                        'opd_asal' => 'RSUD Dr. H. Koesnadi',
                        'opd_tujuan' => $skpdTujuan,
                        'pj_tujuan_nama' => $mInfo['pj_tujuan_nama'] ?? ($spec['pj_tujuan_nama'] ?? '-'),
                        'pj_tujuan_nip' => $mInfo['pj_tujuan_nip'] ?? ($spec['pj_tujuan_nip'] ?? '-'),
                        'pj_tujuan_jabatan' => $mInfo['pj_tujuan_jabatan'] ?? ($spec['pj_tujuan_jabatan'] ?? '-'),
                        'nomor_sk_dasar' => $mInfo['nomor_sk_dasar'] ?? ($spec['nomor_sk_dasar'] ?? '-'),
                        'alamat_instansi' => $mInfo['alamat_instansi'] ?? ($spec['alamat_instansi'] ?? ''),
                        'status' => 'Disahkan (Selesai)',
                        'cetak_url' => null,
                    ];
                }

                // Data Transaksi Hibah Keluar & Hibah Masuk
                $hibahKeluarRecord = $a->hibahs?->where('tipe_hibah', 'keluar')->first();
                $hibahKeluarData = null;
                if ($hibahKeluarRecord) {
                    $hibahKeluarData = [
                        'id' => $hibahKeluarRecord->id,
                        'penerima' => $hibahKeluarRecord->pihak_hibah ?: ($hibahKeluarRecord->nama_penerima ?: 'Pihak Luar RSUD'),
                        'penerima_hibah' => $hibahKeluarRecord->pihak_hibah ?: ($hibahKeluarRecord->nama_penerima ?: 'Pihak Luar RSUD'),
                        'nama_penerima' => $hibahKeluarRecord->nama_penerima ?: '-',
                        'jabatan_penerima' => $hibahKeluarRecord->jabatan_penerima ?: '-',
                        'nip_penerima' => $hibahKeluarRecord->nip_penerima ?: '-',
                        'alamat_penerima' => $hibahKeluarRecord->alamat_penerima ?: '-',
                        'nomor_bast' => $hibahKeluarRecord->nomor_bast ?: '-',
                        'tanggal_bast' => $hibahKeluarRecord->tanggal_bast ? $fmtDate($hibahKeluarRecord->tanggal_bast) : '-',
                        'tanggal_bast_raw' => $hibahKeluarRecord->tanggal_bast ? (is_string($hibahKeluarRecord->tanggal_bast) ? $hibahKeluarRecord->tanggal_bast : $hibahKeluarRecord->tanggal_bast->format('Y-m-d')) : '',
                        'jumlah_volume' => (int) $hibahKeluarRecord->jumlah_volume,
                        'satuan' => $hibahKeluarRecord->satuan ?: ($a->satuan ?: 'Unit'),
                        'nilai_aset' => (float) $hibahKeluarRecord->nilai_aset,
                        'keterangan' => $hibahKeluarRecord->keterangan ?: '-',
                        'dokumen_path' => $hibahKeluarRecord->dokumen_path ?: null,
                        'cetak_url' => route('master.hibah.cetak', ['id' => $hibahKeluarRecord->id]),
                    ];
                } elseif ($a->jenis_reklas === 'HIBAH_KELUAR') {
                    $hibahKeluarData = [
                        'id' => null,
                        'penerima' => $spec['penerima_hibah'] ?? ($spec['pihak_hibah'] ?? 'Pihak Penerima Hibah'),
                        'penerima_hibah' => $spec['penerima_hibah'] ?? ($spec['pihak_hibah'] ?? 'Pihak Penerima Hibah'),
                        'nama_penerima' => $spec['nama_penerima'] ?? '-',
                        'jabatan_penerima' => $spec['jabatan_penerima'] ?? '-',
                        'nip_penerima' => $spec['nip_penerima'] ?? '-',
                        'alamat_penerima' => $spec['alamat_penerima'] ?? '-',
                        'nomor_bast' => $spec['nomor_bast'] ?? ($a->bast_dokumen_nomor ?? '-'),
                        'tanggal_bast' => !empty($spec['tanggal_bast']) ? $fmtDate($spec['tanggal_bast']) : ($a->bast_dokumen_tanggal ? $fmtDate($a->bast_dokumen_tanggal) : '-'),
                        'tanggal_bast_raw' => $spec['tanggal_bast'] ?? ($a->bast_dokumen_tanggal ? (is_string($a->bast_dokumen_tanggal) ? $a->bast_dokumen_tanggal : $a->bast_dokumen_tanggal->format('Y-m-d')) : ''),
                        'jumlah_volume' => (int) ($a->jumlah_volume ?: 1),
                        'satuan' => $a->satuan ?: 'Unit',
                        'nilai_aset' => (float) $a->total_realisasi,
                        'keterangan' => $spec['keterangan'] ?? ($a->keterangan_tambahan ?? '-'),
                        'dokumen_path' => null,
                        'cetak_url' => null,
                    ];
                }

                $hibahMasukRecord = $a->hibahs?->where('tipe_hibah', 'masuk')->first() ?: $a->hibahDetail;
                $hibahMasukData = null;
                if ($hibahMasukRecord || $a->sumber_dana === 'hibah' || ($spec['sumber_dana'] ?? '') === 'hibah') {
                    $hibahMasukData = [
                        'id' => $hibahMasukRecord?->id,
                        'pemberi' => $hibahMasukRecord?->pihak_hibah ?: ($a->hibah_pemberi ?: ($spec['pemberi'] ?? ($spec['hibah_pemberi'] ?? ($a->penyedia_nama ?: '-')))),
                        'pemberi_hibah' => $hibahMasukRecord?->pihak_hibah ?: ($a->hibah_pemberi ?: ($spec['pemberi'] ?? ($spec['hibah_pemberi'] ?? ($a->penyedia_nama ?: '-')))),
                        'pimpinan_pemberi' => $spec['hibah_pimpinan'] ?? ($spec['pimpinan_pemberi'] ?? ($a->penyedia_pemilik ?: '-')),
                        'alamat_pemberi' => $spec['hibah_alamat_pemberi'] ?? ($spec['alamat_pemberi'] ?? ($a->penyedia_alamat ?: '-')),
                        'nomor_bast' => $hibahMasukRecord?->nomor_bast ?: ($a->hibah_nomor_bast ?: ($spec['nomor_bast'] ?? ($spec['hibah_nomor_bast'] ?? ($a->bast_dokumen_nomor ?: '-')))),
                        'tanggal_bast' => $hibahMasukRecord?->tanggal_bast ? $fmtDate($hibahMasukRecord->tanggal_bast) : ($a->hibah_tanggal_bast ? $fmtDate($a->hibah_tanggal_bast) : (!empty($spec['tanggal_bast']) ? $fmtDate($spec['tanggal_bast']) : (!empty($spec['hibah_tanggal_bast']) ? $fmtDate($spec['hibah_tanggal_bast']) : ($a->bast_dokumen_tanggal ? $fmtDate($a->bast_dokumen_tanggal) : '-')))),
                        'tanggal_bast_raw' => $hibahMasukRecord?->tanggal_bast ? (is_string($hibahMasukRecord->tanggal_bast) ? $hibahMasukRecord->tanggal_bast : $hibahMasukRecord->tanggal_bast->format('Y-m-d')) : '',
                        'keterangan' => $hibahMasukRecord?->keterangan ?: ($a->hibah_keterangan ?: ($spec['keterangan'] ?? ($spec['hibah_keterangan'] ?? ($a->keterangan_tambahan ?: '-')))),
                        'dokumen_path' => $hibahMasukRecord?->dokumen_path ?: ($spec['dokumen_bast_path'] ?? ($spec['dokumen_path'] ?? null)),
                        'cetak_url' => $hibahMasukRecord ? route('master.hibah.cetak', ['id' => $hibahMasukRecord->id]) : null,
                    ];
                }

                $isHibahKeluarAset = !empty($hibahKeluarData) || ($a->jenis_reklas === 'HIBAH_KELUAR');
                $reklasExtracomRow = $a->reklas ? $a->reklas->first(fn($r) => $r->jenis_reklas === 'EKSTRAKOMPTABEL' || $r->tujuan_kib === 'EKSTRAKOMPTABEL') : null;

                return [
                    'id' => $a->id,
                    'created_at' => $a->created_at ? $a->created_at->format('Y-m-d H:i:s') : null,
                    'category' => $a->category,
                    'is_reklas' => (bool) ($a->is_reklas || $hasEverReklas),
                    'has_reklas' => $hasEverReklas,
                    'has_reklas_extracom' => (bool) ($reklasExtracomRow || ($a->is_reklas && $a->jenis_reklas === 'EKSTRAKOMPTABEL')),
                    'reklas_extracom_tahun' => $reklasExtracomRow?->tahun ? (string) $reklasExtracomRow->tahun : (($a->is_reklas && $a->jenis_reklas === 'EKSTRAKOMPTABEL') ? (string) $a->tahun_perolehan : null),
                    'reklas_extracom_tw' => $reklasExtracomRow?->triwulan ? ('TW' . $reklasExtracomRow->triwulan) : null,
                    'reklas_count' => $reklasCount,
                    'jenis_reklas' => $a->jenis_reklas ?: ($latestReklas?->jenis_reklas),
                    'is_tutup_buku' => $a->isTutupBuku(),
                    'is_bmd_dimanfaatkan' => $isBmdDimanfaatkan,
                    'is_kemitraan_reklas' => $isKemitraanReklas,
                    'is_mutasi_keluar_full' => $isFullMutasiKeluar,
                    'is_mutasi_keluar_partial' => $isPartialMutasiKeluar,
                    'mutasi_keluar_count' => $mutatedRegsCount,
                    'active_regs_count' => $activeRegsCount,
                    'mutasi_keluar' => $mutasiKeluarData,
                    'is_hibah_keluar' => $isHibahKeluarAset,
                    'hibah_keluar' => $hibahKeluarData,
                    'hibah_masuk' => $hibahMasukData,
                    'opd_tujuan' => $skpdTujuanNama,
                    'tujuan_kib' => $latestReklas?->tujuan_kib,
                    'tujuan_kode' => $latestReklas?->tujuan_kode,
                    'tujuan_kode_barang' => $latestReklas?->tujuan_kode,
                    'tujuan_nama' => $latestReklas?->tujuan_nama,
                    'asal_kib' => $latestReklas?->asal_kib,
                    'asal_kode' => $latestReklas?->asal_kode,
                    'nilai_reklas' => $latestReklas?->nilai_reklas ? (float) $latestReklas->nilai_reklas : null,
                    'sumber_dana' => ($a->isKemitraan()) ? 'kemitraan' : (in_array($a->sumber_dana, ['mutasi_eksternal', 'pelimpahan_skpd', 'mutasi_masuk', 'mutasi', 'pelimpahan'], true) ? 'mutasi_eksternal' : ($a->sumber_dana === 'hibah' ? 'hibah' : ($a->sumber_dana === 'belanja_barang' ? 'belanja_barang' : ($spec['sumber_dana'] ?? 'belanja_modal')))),
                    'sumber_dana_raw' => ($a->isKemitraan()) ? 'kemitraan' : $a->sumber_dana,
                    'sumber_dana_label' => $a->sumber_dana_label,
                    'kemitraan' => $a->kemitraan ? [
                        'id' => $a->kemitraan->id,
                        'mitra_nama' => $a->kemitraan->mitra_nama,
                        'nomor_pks' => $a->kemitraan->nomor_pks,
                        'tanggal_pks' => $a->kemitraan->tanggal_pks ? $a->kemitraan->tanggal_pks->format('Y-m-d') : ($spec['tanggal_pks'] ?? null),
                        'skema_kemitraan' => $a->kemitraan->skema_kemitraan ?: ($spec['skema_kemitraan'] ?? 'Sewa'),
                        'tipe_kemitraan' => $a->kemitraan->tipe_kemitraan ?: ($isBmdDimanfaatkan ? 'dimanfaatkan' : ($spec['tipe_kemitraan'] ?? 'dimanfaatkan')),
                        'objek_astap_id' => $a->kemitraan->objek_astap_id,
                        'tanggal_mulai' => $a->kemitraan->tanggal_mulai ? $a->kemitraan->tanggal_mulai->format('Y-m-d') : ($spec['tanggal_mulai'] ?? null),
                        'tanggal_selesai' => $a->kemitraan->tanggal_selesai ? $a->kemitraan->tanggal_selesai->format('Y-m-d') : ($spec['tanggal_selesai'] ?? null),
                        'status_konsesi' => $a->kemitraan->status_konsesi ?: 'Aktif',
                        'jumlah_volume' => (int) ($a->kemitraan->jumlah_volume ?: ($a->jumlah_volume ?: 1)),
                        'satuan' => $a->kemitraan->satuan ?: ($a->satuan ?: 'Unit'),
                        'nilai_aset' => (float) ($a->kemitraan->nilai_aset ?: $a->total_realisasi),
                        'sisa_hari' => $a->kemitraan->sisa_hari_konsesi,
                        'keterangan' => $a->kemitraan->keterangan ?: ($spec['keterangan'] ?? null),
                    ] : (
                        ($a->isKemitraan() || $a->sumber_dana === 'kemitraan') ? [
                            'id' => null,
                            'mitra_nama' => $spec['mitra_nama'] ?? 'Mitra Pihak Ketiga',
                            'nomor_pks' => $a->bast_dokumen_nomor ?? ($spec['nomor_pks'] ?? '-'),
                            'tanggal_pks' => $a->bast_dokumen_tanggal ? (is_string($a->bast_dokumen_tanggal) ? $a->bast_dokumen_tanggal : $a->bast_dokumen_tanggal->format('Y-m-d')) : ($spec['tanggal_pks'] ?? null),
                            'skema_kemitraan' => $spec['skema_kemitraan'] ?? 'Sewa',
                            'tipe_kemitraan' => $spec['tipe_kemitraan'] ?? ($isBmdDimanfaatkan ? 'dimanfaatkan' : 'ditambahkan'),
                            'objek_astap_id' => $spec['objek_astap_id'] ?? null,
                            'tanggal_mulai' => $spec['tanggal_mulai'] ?? null,
                            'tanggal_selesai' => $spec['tanggal_selesai'] ?? null,
                            'status_konsesi' => 'Aktif',
                            'jumlah_volume' => (int) ($a->jumlah_volume ?: 1),
                            'satuan' => $a->satuan ?: 'Unit',
                            'nilai_aset' => (float) $a->total_realisasi,
                            'sisa_hari' => null,
                            'keterangan' => $a->keterangan_tambahan ?? ($spec['keterangan'] ?? null),
                        ] : null
                    ),
                    'hibah_pemberi' => $a->hibah_pemberi ?? '',
                    'hibah_nomor_bast' => $a->hibah_nomor_bast ?? '',
                    'hibah_tanggal_bast' => $fmtDate($a->hibah_tanggal_bast, ''),
                    'hibah_keterangan' => $a->hibah_keterangan ?? '',
                    'mutasi_asal' => ($a->isMutasiMasuk() && !$a->isBelanjaModal()) ? ($a->mutasiEksternalMasuk?->opd_asal ?: ($a->mutasi_asal ?: ($spec['skpd_asal'] ?? ($spec['mutasi_asal'] ?? '')))) : '',
                    'mutasi_nomor_bamb' => ($a->isMutasiMasuk() && !$a->isBelanjaModal()) ? ($a->mutasiEksternalMasuk?->nomor_bamb ?: ($a->mutasi_nomor_bamb ?: ($spec['nomor_bamb'] ?? ($spec['mutasi_nomor_bamb'] ?? '')))) : '',
                    'mutasi_tanggal' => ($a->isMutasiMasuk() && !$a->isBelanjaModal()) ? $fmtDate($a->mutasiEksternalMasuk?->tanggal_mutasi ?: $a->mutasi_tanggal, $spec['tanggal_bamb'] ?? ($spec['mutasi_tanggal'] ?? '')) : '',
                    'mutasi_keterangan' => ($a->isMutasiMasuk() && !$a->isBelanjaModal()) ? ($a->mutasiEksternalMasuk?->alasan_mutasi ?: ($a->mutasi_keterangan ?: ($spec['mutasi_keterangan'] ?? ''))) : '',
                    'rekening_penyedia' => $a->belanjaBarang?->toko_penyedia ?: ($a->belanjaBarang?->nama_toko ?: ($spec['toko_penyedia'] ?? ($spec['rekening_penyedia'] ?? ($a->penyedia_nama ?: '')))),
                    'rekening_nomor_faktur' => $a->belanjaBarang?->nomor_faktur ?: ($spec['nomor_faktur'] ?? ($spec['rekening_nomor_faktur'] ?? ($a->faktur_nomor ?: ''))),
                    'rekening_tanggal_faktur' => $fmtDate($a->belanjaBarang?->tanggal_faktur, $spec['tanggal_faktur'] ?? ($spec['rekening_tanggal_faktur'] ?? '')),
                    'rekening_keterangan' => $a->belanjaBarang?->keterangan ?: ($spec['rekening_keterangan'] ?? ''),
                    'is_extracomtable' => (bool) $a->is_extracomtable,
                    'kode_barang' => $kode108Val,
                    'nama_barang' => $a->nama_barang,
                    'tahun_perolehan' => (string) $a->tahun_perolehan,
                    'triwulan' => $a->triwulan ?: ($spec['triwulan'] ?? 'TW I'),
                    'volume_satuan' => ($a->jumlah_volume ?: 1) . ' Item',
                    
                    // LANGKAH 1
                    'program_kode' => $jp ? ($jp->program_kode ?: '0.00.01') : '0.00.01',
                    'program_nama' => $jp ? ($jp->program_nama ?: 'Program Penunjang Urusan Pemerintah Daerah Kabupaten/Kota') : 'Program Penunjang Urusan Pemerintah Daerah Kabupaten/Kota',
                    'kegiatan_kode' => $jp ? ($jp->kegiatan_kode ?: '0.00.01.2.10') : '0.00.01.2.10',
                    'kegiatan_nama' => $jp ? ($jp->kegiatan_nama ?: 'Peningkatan Pelayanan BLUD') : 'Peningkatan Pelayanan BLUD',
                    'sub_kegiatan_kode' => $jp ? ($jp->sub_kegiatan_kode ?: '0.00.01.2.10.0001') : '0.00.01.2.10.0001',
                    'sub_kegiatan_nama' => $jp ? ($jp->sub_kegiatan_nama ?: 'Pelayanan dan Penunjang Pelayanan BLUD') : 'Pelayanan dan Penunjang Pelayanan BLUD',

                    // LANGKAH 2
                    'rekening_kode' => $rb ? ($rb->kode_rek ?: '5.2.02.01.01.0001') : '5.2.02.01.01.0001',
                    'rekening_nama' => $rb ? ($rb->nama_belanja ?: 'Belanja Modal Pengadaan Aset Tetap') : 'Belanja Modal Pengadaan Aset Tetap',
                    'jenis_aset_kode' => $ja ? ($ja->jenis ?: (substr($kode108Val, 0, 5) ?: '1.3.1')) : (substr($kode108Val, 0, 5) ?: '1.3.1'),
                    'jenis_aset_nama' => $ja ? ($ja->nama_jenis ?: 'ASET TETAP') : 'ASET TETAP',
                    'sub_rincian_kode' => $ja ? ($ja->sub_rincian_objek ?: (strlen($kode108Val) >= 14 ? substr($kode108Val, 0, 14) : '1.3.1.01.01.01')) : (strlen($kode108Val) >= 14 ? substr($kode108Val, 0, 14) : '1.3.1.01.01.01'),
                    'sub_rincian_nama' => $ja ? ($ja->uraian_sub_rincian ?: '-') : '-',
                    'jumlah_anggaran' => (float) ($a->jumlah_anggaran ?: ($spec['jumlah_anggaran'] ?? $a->total_realisasi)),
                    'jumlah_realisasi' => 'Rp ' . number_format($a->total_realisasi, 0, ',', '.'),
                    'total_realisasi' => (float) $a->total_realisasi,
                    'total_realisasi_num' => (float) $a->total_realisasi,
                    'jumlah_volume' => (int) ($a->jumlah_volume ?: 1),
                    'satuan' => $a->satuan ?: 'Unit',
                    'harga_satuan' => (float) ($a->harga_satuan ?: ($a->jumlah_volume > 0 ? ($a->total_realisasi / $a->jumlah_volume) : $a->total_realisasi)),
                    'biaya_administrasi_proyek' => (float) ($a->biaya_administrasi_proyek ?: ($spec['admin_proyek'] ?? 0)),

                    // LANGKAH 3 SPESIFIKASI & DOKUMEN
                    'spk_nomor' => $a->spk_nomor ?: ($spec['spk_nomor'] ?? '-'),
                    'spk_tanggal' => $fmtDate($a->spk_tanggal, $spec['spk_tanggal'] ?? '-'),
                    'surat_pesanan_nomor' => $a->surat_pesanan_nomor ?: ($spec['surat_pesanan_nomor'] ?? '-'),
                    'surat_pesanan_tanggal' => $fmtDate($a->surat_pesanan_tanggal, $spec['surat_pesanan_tanggal'] ?? '-'),
                    'kwitansi_nomor' => $a->kwitansi_nomor ?: ($spec['kwitansi_nomor'] ?? '-'),
                    'kwitansi_tanggal' => $fmtDate($a->kwitansi_tanggal, $spec['kwitansi_tanggal'] ?? '-'),
                    'faktur_nomor' => $a->faktur_nomor ?: ($spec['faktur_nomor'] ?? ($spec['invoice_nomor'] ?? '-')),
                    'faktur_tanggal' => $fmtDate($a->faktur_tanggal, $spec['faktur_tanggal'] ?? ($spec['invoice_tanggal'] ?? '-')),
                    'sp2d_nomor' => $a->sp2d_nomor ?: ($spec['sp2d_nomor'] ?? '-'),
                    'sp2d_tanggal' => $fmtDate($a->sp2d_tanggal, $spec['sp2d_tanggal'] ?? '-'),
                    'bast_dokumen_nomor' => $a->bast_dokumen_nomor ?: ($spec['bast_dokumen_nomor'] ?? '-'),
                    'bast_nomor' => $a->bast_nomor ?: ($a->bast_dokumen_nomor ?: ($spec['bast_dokumen_nomor'] ?? '-')),
                    'bast_dokumen_tanggal' => $fmtDate($a->bast_dokumen_tanggal, $spec['bast_dokumen_tanggal'] ?? '-'),
                    'bast_tanggal' => $fmtDate($a->bast_tanggal ?: $a->bast_dokumen_tanggal, $spec['bast_dokumen_tanggal'] ?? '-'),
                    
                    // Rincian Tanah Khusus (KIB A)
                    'hak_tanah' => $spec['hak_tanah'] ?? ($spec['tanah_hak'] ?? 'Hak Pakai'),
                    'sertifikat_nomor' => $spec['sertifikat_no'] ?? ($spec['tanah_sertifikat_no'] ?? '-'),
                    'sertifikat_tanggal' => $spec['sertifikat_tgl'] ?? ($spec['tanah_sertifikat_tgl'] ?? '-'),
                    'luas_m2' => (float) ($spec['luas_m2'] ?? ($spec['tanah_luas_m2'] ?? 0)),
                    'penggunaan' => $spec['penggunaan'] ?? ($spec['tanah_penggunaan'] ?? 'Bangunan Rumah Sakit & Fasilitas'),
                    'jumlah_bidang' => (int) ($spec['tanah_jumlah_bidang'] ?? ($a->jumlah_volume ?: 1)),
                    'nilai_perencanaan' => (float) ($spec['nilai_perencanaan'] ?? ($spec['tanah_nilai_perencanaan'] ?? 0)),
                    'nilai_fisik' => (float) ($spec['nilai_fisik'] ?? ($spec['tanah_nilai_fisik'] ?? $a->total_realisasi)),
                    'nilai_pengawasan' => (float) ($spec['nilai_pengawasan'] ?? ($spec['tanah_nilai_pengawasan'] ?? 0)),
                    
                    // Rincian Mesin & Peralatan (KIB B)
                    'merk' => $spec['merk'] ?? ($spec['buku_judul'] ?? ($spec['judul_lisensi'] ?? ($spec['konstruksi'] ?? '-'))),
                    'type' => $spec['type'] ?? ($spec['tipe'] ?? ($spec['model'] ?? '-')),
                    'ukuran' => $spec['ukuran'] ?? (isset($spec['luas_m2']) ? $spec['luas_m2'] . ' m²' : ($spec['buku_spesifikasi'] ?? '-')),
                    'no_pabrik' => $spec['no_pabrik'] ?? ($spec['mesin_nomor_pabrik'] ?? '-'),
                    'no_rangka' => $spec['no_rangka'] ?? ($spec['rangka'] ?? '-'),
                    'no_mesin' => $spec['no_mesin'] ?? ($spec['mesin'] ?? '-'),
                    'no_btkb' => $spec['no_btkb'] ?? ($spec['btkb'] ?? '-'),
                    'no_polisi' => $spec['no_polisi'] ?? ($spec['polisi'] ?? ($spec['nopol'] ?? '-')),
                    'bahan' => $spec['bahan'] ?? '-',
                    'kondisi' => $firstReg ? $firstReg->kondisi : ($spec['kondisi'] ?? 'Baik'),
                    'ruang_unit' => $isMutasiKeluar ? ('Mutasi Keluar: ' . ($skpdTujuanNama ?: 'OPD Luar')) : ($firstReg ? $firstReg->ruang_pemegang : ($spec['ruang_unit'] ?? ($a->unit ? $a->unit->nama_unit : '-'))),
                    'asal_usul' => 'BLUD RSUD',

                    // Rincian Gedung & Bangunan (KIB C)
                    'gedung_bertingkat' => $spec['bertingkat'] ?? ($spec['gedung_bertingkat'] ?? '-'),
                    'gedung_beton' => $spec['beton'] ?? ($spec['gedung_beton'] ?? '-'),
                    'gedung_status_tanah' => $spec['status_tanah'] ?? ($spec['gedung_status_tanah'] ?? 'Tanah Hak Pakai RSUD'),
                    'gedung_kode_aset_tanah' => $spec['kode_tanah'] ?? ($spec['gedung_kode_aset_tanah'] ?? '-'),
                    'gedung_is_baru' => $spec['is_baru'] ?? ($spec['gedung_is_baru'] ?? 'Pengadaan Baru'),
                    'gedung_kapitalisasi_tahun_induk' => $spec['kapitalisasi_tahun_induk'] ?? ($spec['gedung_kapitalisasi_tahun_induk'] ?? '-'),
                    'gedung_kapitalisasi_nilai_induk' => (float) ($spec['kapitalisasi_nilai_induk'] ?? ($spec['gedung_kapitalisasi_nilai_induk'] ?? 0)),
                    'gedung_nilai_perencanaan' => (float) ($spec['nilai_perencanaan'] ?? ($spec['gedung_nilai_perencanaan'] ?? 0)),
                    'gedung_nilai_fisik' => (float) ($spec['nilai_fisik'] ?? ($spec['gedung_nilai_fisik'] ?? $a->total_realisasi)),
                    'gedung_nilai_pengawasan' => (float) ($spec['nilai_pengawasan'] ?? ($spec['gedung_nilai_pengawasan'] ?? 0)),
                    'gedung_nilai_ap' => (float) ($spec['nilai_ap'] ?? ($spec['gedung_nilai_ap'] ?? ($spec['nilai_pip'] ?? ($spec['gedung_nilai_pip'] ?? 0)))),
                    'gedung_nilai_pip' => (float) ($spec['nilai_ap'] ?? ($spec['gedung_nilai_ap'] ?? ($spec['nilai_pip'] ?? ($spec['gedung_nilai_pip'] ?? 0)))),

                    // Rincian Jalan, Irigasi & Jaringan (KIB D)
                    'jaringan_konstruksi' => $spec['konstruksi'] ?? ($spec['jaringan_konstruksi'] ?? '-'),
                    'jaringan_panjang_m' => (float) ($spec['panjang_m'] ?? ($spec['jaringan_panjang_m'] ?? 0)),
                    'jaringan_lebar_m' => (float) ($spec['lebar_m'] ?? ($spec['jaringan_lebar_m'] ?? 0)),
                    'jaringan_luas_m2' => (float) ($spec['luas_m2'] ?? ($spec['jaringan_luas_m2'] ?? 0)),
                    'jaringan_bertingkat' => $spec['bertingkat'] ?? ($spec['jaringan_bertingkat'] ?? '-'),
                    'jaringan_beton' => $spec['beton'] ?? ($spec['jaringan_beton'] ?? '-'),
                    'jaringan_status_tanah' => $spec['status_tanah'] ?? ($spec['jaringan_status_tanah'] ?? 'Tanah Hak Pakai RSUD'),
                    'jaringan_kode_aset_tanah' => $spec['kode_tanah'] ?? ($spec['jaringan_kode_aset_tanah'] ?? '-'),
                    'jaringan_is_baru' => $spec['is_baru'] ?? ($spec['jaringan_is_baru'] ?? 'Pengadaan Baru'),
                    'jaringan_kapitalisasi_tahun_induk' => $spec['kapitalisasi_tahun_induk'] ?? ($spec['jaringan_kapitalisasi_tahun_induk'] ?? '-'),
                    'jaringan_kapitalisasi_nilai_induk' => (float) ($spec['kapitalisasi_nilai_induk'] ?? ($spec['jaringan_kapitalisasi_nilai_induk'] ?? 0)),
                    'jaringan_nilai_perencanaan' => (float) ($spec['nilai_perencanaan'] ?? ($spec['jaringan_nilai_perencanaan'] ?? 0)),
                    'jaringan_nilai_fisik' => (float) ($spec['nilai_fisik'] ?? ($spec['jaringan_nilai_fisik'] ?? $a->total_realisasi)),
                    'jaringan_nilai_pengawasan' => (float) ($spec['nilai_pengawasan'] ?? ($spec['jaringan_nilai_pengawasan'] ?? 0)),
                    'jaringan_nilai_ap' => (float) ($spec['nilai_ap'] ?? ($spec['jaringan_nilai_ap'] ?? ($spec['nilai_pip'] ?? ($spec['jaringan_nilai_pip'] ?? 0)))),
                    'jaringan_nilai_pip' => (float) ($spec['nilai_ap'] ?? ($spec['jaringan_nilai_ap'] ?? ($spec['nilai_pip'] ?? ($spec['jaringan_nilai_pip'] ?? 0)))),

                    // Rincian KIB E, F, ATB & EXTRACOM
                    'judul_pencipta' => $spec['judul'] ?? ($spec['pencipta'] ?? ($spec['buku_judul'] ?? ($spec['judul_lisensi'] ?? '-'))),
                    'spesifikasi' => $spec['spesifikasi'] ?? ($spec['buku_spesifikasi'] ?? ($spec['spesifikasi_lisensi'] ?? '-')),
                    'asal_kesenian' => $spec['asal_kesenian'] ?? ($spec['daerah_asal'] ?? ($spec['penerbit'] ?? '-')),
                    'progres_fisik' => $spec['progres_fisik'] ?? ($spec['capaian_fisik'] ?? '100%'),

                    // LANGKAH 4 (REKANAN, PPK, KETERANGAN)
                    'alamat_barang' => $isMutasiKeluar ? ('Mutasi Keluar: ' . ($skpdTujuanNama ?: 'OPD Luar')) : ($a->alamat_barang ?: ($spec['alamat_barang'] ?? 'RSUD Dr. H. Koesnandi')),
                    'penyedia_nama' => $a->penyedia_nama ?: ($spec['penyedia_nama'] ?? '-'),
                    'penyedia_pemilik' => $a->penyedia_pemilik ?: ($spec['penyedia_pemilik'] ?? '-'),
                    'penyedia_telepon' => $a->penyedia_telepon ?: ($spec['penyedia_telepon'] ?? ($spec['penyedia_kontak'] ?? '-')),
                    'penyedia_rekening_nama' => $a->penyedia_rekening_nama ?: ($a->penyedia_nama ?: ($spec['penyedia_rekening_nama'] ?? '-')),
                    'penyedia_rekening_nomor' => $a->penyedia_rekening_nomor ?: ($spec['penyedia_rekening_nomor'] ?? '-'),
                    'penyedia_alamat' => $a->penyedia_alamat ?: ($spec['penyedia_alamat'] ?? '-'),
                    'ppk_nama' => $a->ppk_nama ?: ($spec['ppk_nama'] ?? '-'),
                    'ppk_nip' => $a->ppk_nip ?: ($spec['ppk_nip'] ?? '-'),
                    'keterangan' => $a->keterangan_tambahan ?: ($a->keterangan ?: '-'),
                    'keterangan_tambahan' => $a->keterangan_tambahan ?: ($a->keterangan ?: '-'),

                    'registers' => $a->registers ? $a->registers->sortBy(function($r) {
                        return $r->no_register_int ?: intval(substr($r->nibar ?? '', -7));
                    })->values()->map(function($r) use ($isFullMutasiKeluar, $skpdTujuanNama) {
                        $isRegMutasiKeluar = $isFullMutasiKeluar || ($r->status === 'Mutasi Keluar OPD');
                        if ($isRegMutasiKeluar) {
                            $cleanOpd = $skpdTujuanNama ?: ($r->ruang_pemegang ? preg_replace('/^Mutasi Keluar:\s*/i', '', $r->ruang_pemegang) : 'OPD Luar');
                            $ruangPemegangVal = $cleanOpd;
                        } else {
                            $cleanRuang = ($r->ruang_pemegang && !str_starts_with($r->ruang_pemegang, 'Mutasi Keluar')) ? $r->ruang_pemegang : null;
                            $ruangPemegangVal = $cleanRuang ?: ($r->unit?->nama ?? null);
                        }
                        return [
                            'id' => $r->id,
                            'unit_id' => $r->unit_id,
                            'no_register_int' => $r->no_register_int ?: intval(substr($r->nibar ?? '', -7)),
                            'no_register' => $r->nibar ?: $r->no_register,
                            'nibar' => $r->nibar,
                            'ruang_pemegang' => $ruangPemegangVal,
                            'opd_tujuan' => $isRegMutasiKeluar ? $ruangPemegangVal : null,
                            'is_mutasi_keluar' => $isRegMutasiKeluar,
                            'kondisi' => $r->kondisi,
                            'status' => $isRegMutasiKeluar ? 'Mutasi Keluar OPD' : ($r->status ?: 'Aktif'),
                            'status_mutasi' => $r->status_mutasi,
                            'qr_code_path' => $r->qr_code_path,
                            'mutasis' => $r->mutasis ? $r->mutasis->where('status', 'Disetujui Admin (Selesai)')->sortByDesc('tanggal_mutasi')->map(function($m) use ($r) {
                                return [
                                    'id' => $m->id,
                                    'nomor_bamb' => $m->nomor_bamb,
                                    'tanggal_mutasi' => $m->tanggal_mutasi ? $m->tanggal_mutasi->format('d M Y') : '-',
                                    'tanggal_mutasi_raw' => $m->tanggal_mutasi ? $m->tanggal_mutasi->format('Y-m-d') : '',
                                    'ruangan_asal' => $m->ruangan_asal,
                                    'ruangan_tujuan' => $m->ruangan_tujuan,
                                    'jenis_mutasi' => $m->jenis_mutasi ?? 'Mutasi',
                                    'kondisi' => $m->pivot?->kondisi ?: ($r->kondisi ?: 'Baik'),
                                    'alasan_mutasi' => $m->alasan_mutasi ?: '-',
                                    'status' => $m->status,
                                    'penanggung_jawab_asal' => $m->penanggung_jawab_asal ?: '-',
                                    'penanggung_jawab_tujuan' => $m->penanggung_jawab_tujuan ?: '-',
                                    'catatan_penerima' => $m->catatan_penerima,
                                ];
                            })->values() : []
                        ];
                    })->values() : [],
                    'spesifikasi_json' => $spec
                ];
            });

        // Data Pengurangan Aset Tetap dari Recycle Bin (Master ASTAP is_deleted = 1 & Register NIBAR is_deleted = 1)
        $rawDeletedAstaps = \App\Models\Astap::where('is_deleted', 1)
            ->with([
                'allRegisters',
                'jenisAstap',
                'rekeningBelanja',
                'jenisPengadaan',
                'unit'
            ])
            ->orderBy('deleted_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $rawDeletedNibars = \App\Models\AstapRegister::where('is_deleted', 1)
            ->whereHas('astap', function($q) {
                $q->where('is_deleted', 0);
            })
            ->with(['astap.jenisAstap', 'astap.unit', 'unit'])
            ->orderBy('deleted_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $deletedAstapsList = $rawDeletedAstaps->map(function ($a) {
            $spec = is_array($a->spesifikasi_json) ? $a->spesifikasi_json : (json_decode($a->spesifikasi_json, true) ?? []);
            $sortedRegisters = $a->allRegisters ? $a->allRegisters->sortBy(function ($r) {
                return $r->no_register_int ?: intval(substr($r->nibar ?? '', -7));
            })->values() : collect();
            $firstReg = $sortedRegisters->first();
            $ja = $a->jenisAstap;
            $kode108Val = $a->kode_108 ?: ($ja ? ($ja->sub_sub_rincian_objek ?: $ja->jenis) : '');
            $deletedAt = $a->deleted_at ? \Carbon\Carbon::parse($a->deleted_at) : null;
            $skDate = $a->tanggal_sk_penghapusan ? \Carbon\Carbon::parse($a->tanggal_sk_penghapusan) : $deletedAt;
            $deletedTw = $skDate ? ('TW ' . (intdiv($skDate->month - 1, 3) + 1)) : ($a->triwulan ?: 'TW I');
            $isSkPenghapusan = ($a->tipe_hapus === 'sk_penghapusan');
            $skLabel = $isSkPenghapusan && $a->nomor_sk_penghapusan
                ? 'SK Penghapusan No. ' . $a->nomor_sk_penghapusan
                    . ($a->tanggal_sk_penghapusan ? ' (' . \Carbon\Carbon::parse($a->tanggal_sk_penghapusan)->format('d/m/Y') . ')' : '')
                    . ($a->alasan_sk_penghapusan ? ' — ' . $a->alasan_sk_penghapusan : '')
                : null;

            $registersMapped = $sortedRegisters->map(function ($r) {
                return [
                    'id' => $r->id,
                    'no_register' => $r->nibar ?: $r->no_register,
                    'nibar' => $r->nibar ?: $r->no_register,
                    'ruang_pemegang' => $r->ruang_pemegang,
                    'kondisi' => $r->kondisi ?: 'RB',
                ];
            })->values()->toArray();

            $specMeta = $this->extractDeletedSpecAttributes($spec);

            return array_merge([
                'id' => $a->id,
                'is_deleted' => 1,
                'deleted_at' => $deletedAt ? $deletedAt->format('Y-m-d H:i:s') : null,
                'deleted_year' => $skDate ? $skDate->format('Y') : ($a->tahun_perolehan ?: date('Y')),
                'deleted_tw' => $deletedTw,
                'deleted_by' => $a->deleted_by ?: 'Administrator',
                'tipe_hapus' => $a->tipe_hapus,
                'nomor_sk_penghapusan' => $a->nomor_sk_penghapusan,
                'tanggal_sk_penghapusan' => $a->tanggal_sk_penghapusan ? \Carbon\Carbon::parse($a->tanggal_sk_penghapusan)->format('Y-m-d') : null,
                'category' => $a->category ?: 'KIB B',
                'is_extracomtable' => (bool) $a->is_extracomtable,
                'kode_barang' => $kode108Val,
                'nama_barang' => $a->nama_barang ?: 'Aset Tetap',
                'nibar' => $firstReg ? ($firstReg->nibar ?: $firstReg->no_register) : '-',
                'no_register' => $firstReg ? ($firstReg->no_register ?: $firstReg->nibar) : '-',
                'tahun_perolehan' => (string) ($a->tahun_perolehan ?: ''),
                'triwulan' => $a->triwulan ?: ($spec['triwulan'] ?? 'TW I'),
                'satuan' => $a->satuan ?: 'Unit',
                'jumlah_volume' => (int) ($a->jumlah_volume ?: 1),
                'harga_satuan' => (float) ($a->harga_satuan ?: 0),
                'total_realisasi' => 'Rp ' . number_format($a->total_realisasi, 0, ',', '.'),
                'total_realisasi_num' => (float) $a->total_realisasi,
                'biaya_administrasi_proyek' => (float) $a->biaya_administrasi_proyek,
                'alasan_hapus' => $skLabel ?: ($a->alasan_hapus ?: ($a->keterangan_tambahan ?: ($spec['keterangan'] ?? '-'))),
                'keterangan' => $skLabel ?: ($a->keterangan_tambahan ?: ($a->alasan_hapus ?: ($a->deleted_by ? 'Dihapus oleh ' . $a->deleted_by : '-'))),
                'asal_usul' => $spec['asal_usul'] ?? ($a->asal_usul ?: 'Pembelian BLUD'),
                'kondisi' => $firstReg ? ($firstReg->kondisi ?: 'RB') : ($spec['kondisi'] ?? 'RB'),
                'spesifikasi_json' => $spec,
                'registers' => $registersMapped
            ], $specMeta);
        });

        $deletedNibarsList = $rawDeletedNibars->map(function ($r) {
            $astap = $r->astap;
            $spec = $astap ? (is_array($astap->spesifikasi_json) ? $astap->spesifikasi_json : (json_decode($astap->spesifikasi_json, true) ?? [])) : [];
            $deletedAt = $r->deleted_at ? \Carbon\Carbon::parse($r->deleted_at) : null;
            $skDate = $r->tanggal_sk_penghapusan ? \Carbon\Carbon::parse($r->tanggal_sk_penghapusan) : $deletedAt;
            $deletedTw = $skDate ? ('TW ' . (intdiv($skDate->month - 1, 3) + 1)) : ($astap?->triwulan ?: 'TW I');
            $isSkPenghapusan = ($r->tipe_hapus === 'sk_penghapusan');
            $skLabel = $isSkPenghapusan && $r->nomor_sk_penghapusan
                ? 'SK Penghapusan No. ' . $r->nomor_sk_penghapusan . ($r->tanggal_sk_penghapusan ? ' (' . \Carbon\Carbon::parse($r->tanggal_sk_penghapusan)->format('d/m/Y') . ')' : '')
                : null;
            $hargaSatuan = (float) ($astap?->harga_satuan ?: ($astap && $astap->jumlah_volume > 0 ? ($astap->total_realisasi / $astap->jumlah_volume) : 0));
            $specMeta = $this->extractDeletedSpecAttributes($spec);

            return array_merge([
                'id' => 'reg_' . $r->id,
                'is_deleted' => 1,
                'deleted_at' => $deletedAt ? $deletedAt->format('Y-m-d H:i:s') : null,
                'deleted_year' => $skDate ? $skDate->format('Y') : ($r->tahun_perolehan ?: ($astap?->tahun_perolehan ?: date('Y'))),
                'deleted_tw' => $deletedTw,
                'deleted_by' => $r->deleted_by ?: 'Administrator',
                'tipe_hapus' => $r->tipe_hapus,
                'nomor_sk_penghapusan' => $r->nomor_sk_penghapusan,
                'tanggal_sk_penghapusan' => $r->tanggal_sk_penghapusan ? \Carbon\Carbon::parse($r->tanggal_sk_penghapusan)->format('Y-m-d') : null,
                'category' => $astap?->category ?: 'KIB A',
                'is_extracomtable' => (bool) ($astap?->is_extracomtable ?? false),
                'kode_barang' => $astap?->kode_108 ?: ($astap?->jenisAstap?->sub_sub_rincian_objek ?: ($r->kode_108 ?: '-')),
                'nama_barang' => $astap?->nama_barang ?: 'Aset Register',
                'nibar' => $r->nibar ?: $r->no_register ?: '-',
                'no_register' => $r->no_register ?: $r->nibar ?: '-',
                'tahun_perolehan' => (string) ($r->tahun_perolehan ?: ($astap?->tahun_perolehan ?: '')),
                'triwulan' => $astap?->triwulan ?: 'TW I',
                'satuan' => $astap?->satuan ?: 'Unit',
                'jumlah_volume' => 1,
                'harga_satuan' => $hargaSatuan,
                'total_realisasi' => 'Rp ' . number_format($hargaSatuan, 0, ',', '.'),
                'total_realisasi_num' => $hargaSatuan,
                'biaya_administrasi_proyek' => 0,
                'alasan_hapus' => $skLabel ?: ($r->deleted_by ? 'Dihapus oleh ' . $r->deleted_by : '-'),
                'keterangan' => $skLabel ?: ($r->deleted_by ? 'Dihapus oleh ' . $r->deleted_by : ($astap?->keterangan_tambahan ?: '-')),
                'asal_usul' => $spec['asal_usul'] ?? ($astap?->asal_usul ?: 'Pembelian BLUD'),
                'kondisi' => $r->kondisi ?: 'RB',
                'spesifikasi_json' => $spec,
                'registers' => [
                    [
                        'id' => $r->id,
                        'no_register' => $r->no_register ?: $r->nibar,
                        'nibar' => $r->nibar ?: $r->no_register,
                        'ruang_pemegang' => $r->ruang_pemegang ?: ($r->unit?->nama ?? '-'),
                        'kondisi' => $r->kondisi ?: 'RB',
                    ]
                ]
            ], $specMeta);
        });

        $outReductionsList = $this->collectHibahMutasiOutReductions();
        $deletedAstaps = $deletedAstapsList->concat($deletedNibarsList)->concat($outReductionsList)->values();
        $dbMaster108 = \App\Models\JenisAstap::getNested108();

        $dbMitraKemitraans = \App\Models\AstapKemitraan::getDistinctMitras();
        $dbSkpdDirectory = \App\Http\Controllers\MutasiEksternalController::getSkpdDirectory();
        $dbSkpdAsals = array_values(array_unique(array_keys($dbSkpdDirectory)));
        $dbPejabats = \App\Http\Controllers\MutasiEksternalController::getDistinctPejabats();

        return view('pages.astap.index', compact(
            'astaps',
            'deletedAstaps',
            'dbMaster108',
            'dbMitraKemitraans',
            'dbSkpdDirectory',
            'dbSkpdAsals',
            'dbPejabats'
        ));
    }

    /**
     * Halaman Publik Scan QR Code NIBAR
     */
    public function scan($nibar)
    {
        $register = AstapRegister::where('nibar', $nibar)
            ->orWhere('no_register', $nibar)
            ->first();

        $astap = null;
        if ($register) {
            $astap = Astap::with('jenisAstap', 'jenisPengadaan', 'rekeningBelanja', 'registers')->find($register->astap_id);
        } else {
            $astap = Astap::with('jenisAstap', 'jenisPengadaan', 'rekeningBelanja', 'registers')
                ->where('kode_barang', $nibar)
                ->first();
        }

        return view('pages.public_scan', [
            'found' => ($astap !== null || $register !== null),
            'nibar' => $nibar,
            'register' => $register,
            'astap' => $astap
        ]);
    }


    /**
     * API: Ambil riwayat komprehensif satu unit register NIBAR
     */
    public function getRegisterMutasi($id)
    {
        $reg = \App\Models\AstapRegister::with([
            'astap.jenisAstap',
            'astap.hibahDetail',
            'astap.mutasiEksternalMasuk',
            'mutasis' => function($q) {
                $q->where('status', 'Disetujui Admin (Selesai)')
                  ->orderBy('tanggal_mutasi', 'desc')
                  ->orderBy('id', 'desc');
            }
        ])->find($id);

        if (!$reg) {
            return response()->json(['success' => false, 'message' => 'Register tidak ditemukan.'], 404);
        }

        // 0. Penerimaan Hibah (Jika aset bersumber dari Hibah)
        $riwayatHibah = collect([]);
        if ($reg->astap && ($reg->astap->sumber_dana === 'hibah' || $reg->astap->hibahDetail)) {
            $hd = $reg->astap->hibahDetail;
            $spec = is_array($reg->astap->spesifikasi_json) ? $reg->astap->spesifikasi_json : (json_decode($reg->astap->spesifikasi_json, true) ?? []);
            $tglHibah = $hd?->tanggal_bast ?: ($reg->astap->bast_dokumen_tanggal ?: ($spec['tanggal_bast'] ?? null));
            $carbonTgl = $tglHibah ? \Carbon\Carbon::parse($tglHibah) : null;

            $riwayatHibah->push([
                'id'                 => $hd?->id ?: 0,
                'nomor_bast'         => $hd?->nomor_bast ?: ($reg->astap->bast_dokumen_nomor ?: ($spec['nomor_bast'] ?? 'BAST-HIBAH')),
                'tanggal_hibah'      => $carbonTgl ? $carbonTgl->format('d M Y') : '-',
                'tanggal_hibah_raw'  => $carbonTgl ? $carbonTgl->format('Y-m-d') : '',
                'pihak_hibah'        => $hd?->pihak_hibah ?: ($reg->astap->hibah_pemberi ?: ($spec['pemberi'] ?? 'Pihak Pemberi Hibah')),
                'penerima'           => 'RSUD Dr. H. Koesnadi',
                'nilai_aset'         => 'Rp ' . number_format((float) ($hd?->nilai_aset ?: ($reg->astap->total_realisasi ?? 0)), 0, ',', '.'),
                'keterangan'         => $hd?->keterangan ?: ($reg->astap->keterangan_tambahan ?: 'Penerimaan hibah barang milik daerah / pemerintah / pihak ketiga'),
                'status'             => 'Resmi Diterima BAST',
                'tipe_histori'       => 'hibah',
            ]);
        }

        // 1. Mutasi Internal (Ruangan RSUD Koesnandi)
        $mutasisInternal = $reg->mutasis->map(function($m) use ($reg) {
            return [
                'id'                      => $m->id,
                'nomor_bamb'              => $m->nomor_bamb,
                'tanggal_mutasi'          => $m->tanggal_mutasi ? $m->tanggal_mutasi->format('d M Y') : '-',
                'tanggal_mutasi_raw'      => $m->tanggal_mutasi ? $m->tanggal_mutasi->format('Y-m-d') : '',
                'ruangan_asal'            => $m->ruangan_asal,
                'ruangan_tujuan'          => $m->ruangan_tujuan,
                'jenis_mutasi'            => $m->jenis_mutasi ?? 'Mutasi',
                'kondisi'                 => $m->pivot?->kondisi ?: ($reg->kondisi ?: 'Baik'),
                'alasan_mutasi'           => $m->alasan_mutasi ?: '-',
                'status'                  => $m->status,
                'penanggung_jawab_asal'   => $m->penanggung_jawab_asal ?: '-',
                'penanggung_jawab_tujuan' => $m->penanggung_jawab_tujuan ?: '-',
                'catatan_penerima'        => $m->catatan_penerima,
                'tipe_histori'            => 'internal',
            ];
        })->values();

        // 2. Mutasi Eksternal (Antar-OPD Pemkab Bondowoso)
        $rawEksternal = \App\Models\MutasiEksternal::where('astap_id', $reg->astap_id)
            ->where('is_deleted', 0)
            ->orderBy('tanggal_mutasi', 'desc')
            ->get();

        $mutasisEksternal = $rawEksternal->map(function($me) use ($reg) {
            return [
                'id'                 => $me->id,
                'nomor_bast'         => $me->nomor_bamb ?: ($me->nomor_sk_dasar ?: ($me->nomor_bast ?: 'BAST-EKSTERNAL')),
                'tanggal_mutasi'     => $me->tanggal_mutasi ? $me->tanggal_mutasi->format('d M Y') : '-',
                'tanggal_mutasi_raw' => $me->tanggal_mutasi ? $me->tanggal_mutasi->format('Y-m-d') : '',
                'tipe'               => $me->tipe ?: 'keluar',
                'opd_asal'           => $me->opd_asal ?: 'RSUD Dr. H. Koesnandi',
                'opd_tujuan'         => $me->opd_tujuan ?: 'SKPD Pemkab Bondowoso',
                'nilai_perolehan'    => 'Rp ' . number_format((float) ($me->nilai_perolehan ?: ($reg->astap?->total_realisasi ?? 0)), 0, ',', '.'),
                'alasan_mutasi'      => $me->alasan_mutasi ?: ($me->keterangan ?: 'Mutasi aset antar perangkat daerah (OPD)'),
                'status'             => $me->status ?: ($me->signed ? 'Telah Ditandatangani Elektronik (BSrE)' : 'Selesai Dimutasi'),
                'pj_asal_nama'       => $me->pj_asal_nama ?: '-',
                'pj_tujuan_nama'     => $me->pj_tujuan_nama ?: '-',
                'dokumen_lampiran'   => $me->dokumen_lampiran ? asset('storage/' . $me->dokumen_lampiran) : null,
                'tipe_histori'       => 'eksternal',
            ];
        })->values();

        // Filter out mutasi eksternal 'masuk' jika aset adalah barang hibah murni dan nomor dokumennya sama dengan hibah
        if ($riwayatHibah->isNotEmpty()) {
            $nomorBastHibah = strtolower(trim($riwayatHibah->first()['nomor_bast'] ?? ''));
            $mutasisEksternal = $mutasisEksternal->reject(function($me) use ($nomorBastHibah) {
                $docNo = strtolower(trim($me['nomor_bast'] ?? ''));
                return $me['tipe'] === 'masuk' && (
                    $docNo === $nomorBastHibah ||
                    str_contains($docNo, 'hibah') ||
                    str_contains(strtolower($me['alasan_mutasi'] ?? ''), 'hibah')
                );
            })->values();
        }

        // Fallback jika ada data mutasi masuk di master tapi belum tercatat di MutasiEksternal
        if ($mutasisEksternal->isEmpty() && $reg->astap && $reg->astap->isMutasiMasuk() && $reg->astap->mutasiEksternalMasuk) {
            $ps = $reg->astap->mutasiEksternalMasuk;
            $mutasisEksternal->push([
                'id'                 => 0,
                'nomor_bast'         => $ps->nomor_bamb ?: 'BAMB-MUTASI-MASUK',
                'tanggal_mutasi'     => $ps->tanggal_mutasi ? \Carbon\Carbon::parse($ps->tanggal_mutasi)->format('d M Y') : '-',
                'tanggal_mutasi_raw' => $ps->tanggal_mutasi ? \Carbon\Carbon::parse($ps->tanggal_mutasi)->format('Y-m-d') : '',
                'tipe'               => 'masuk',
                'opd_asal'           => $ps->opd_asal ?: 'OPD Pengirim',
                'opd_tujuan'         => 'RSUD Dr. H. Koesnadi',
                'nilai_perolehan'    => 'Rp ' . number_format((float) ($reg->astap->total_realisasi ?? 0), 0, ',', '.'),
                'alasan_mutasi'      => $ps->alasan_mutasi ?: 'Mutasi masuk aset dari OPD Pemkab Bondowoso',
                'status'             => 'Tercatat di SIMAT',
                'pj_asal_nama'       => '-',
                'pj_tujuan_nama'     => 'Pengurus Barang RSUD',
                'dokumen_lampiran'   => null,
                'tipe_histori'       => 'eksternal',
            ]);
        }

        // 3. Reklasifikasi Aset (Perubahan KIB, Akun 1.5.2 Kemitraan, Koreksi Nilai BPK/Manset)
        $rawReklas = \App\Models\AstapReklas::with('user')
            ->where('astap_id', $reg->astap_id)
            ->where('is_deleted', 0)
            ->orderBy('tanggal_reklas', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $reklasifikasis = $rawReklas->map(function($rk) {
            return [
                'id'                => $rk->id,
                'nomor_ba'          => $rk->nomor_ba_reklas ?: 'BA-REKLAS',
                'tanggal_reklas'    => $rk->tanggal_reklas ? $rk->tanggal_reklas->format('d M Y') : '-',
                'tanggal_reklas_raw'=> $rk->tanggal_reklas ? $rk->tanggal_reklas->format('Y-m-d') : '',
                'tahun'             => $rk->tahun ?: ($rk->tanggal_reklas ? $rk->tanggal_reklas->format('Y') : date('Y')),
                'triwulan'          => $rk->triwulan ?: '1',
                'jenis_reklas'      => $rk->jenis_reklas ?: 'REKLAS_KIB',
                'sub_koreksi_label' => $rk->sub_koreksi_label ?: ($rk->jenis_reklas === 'KOREKSI_LAIN' ? 'Koreksi Nilai' : ($rk->jenis_reklas === 'KEMITRAAN' ? 'Reklas Kemitraan (1.5.2)' : 'Reklasifikasi Aset')),
                'tipe_koreksi'      => $rk->tipe_koreksi ?: 'tambah',
                'nilai_reklas'      => 'Rp ' . number_format((float)$rk->nilai_reklas, 0, ',', '.'),
                'asal_kib'          => $rk->asal_kib ?: '-',
                'tujuan_kib'        => $rk->tujuan_kib ?: '-',
                'asal_kode'         => $rk->asal_kode ?: '-',
                'tujuan_kode'       => $rk->tujuan_kode ?: '-',
                'alasan_reklas'     => $rk->alasan_reklas ?: ($rk->keterangan ?: '-'),
                'user_nama'         => $rk->user?->name ?: 'Administrator',
                'tipe_histori'      => 'reklas',
            ];
        })->values();

        // 4. Gabungan Timeline Terpadu (Diurutkan dari yang paling baru)
        $timeline = collect([])
            ->concat($riwayatHibah->map(fn($item) => array_merge($item, ['sort_date' => $item['tanggal_hibah_raw'] ?: '1970-01-01', 'kategori' => 'Hibah'])))
            ->concat($mutasisInternal->map(fn($item) => array_merge($item, ['sort_date' => $item['tanggal_mutasi_raw'] ?: '1970-01-01', 'kategori' => 'Internal'])))
            ->concat($mutasisEksternal->map(fn($item) => array_merge($item, ['sort_date' => $item['tanggal_mutasi_raw'] ?: '1970-01-01', 'kategori' => 'Eksternal'])))
            ->concat($reklasifikasis->map(fn($item) => array_merge($item, ['sort_date' => $item['tanggal_reklas_raw'] ?: '1970-01-01', 'kategori' => 'Reklasifikasi'])))
            ->sortByDesc('sort_date')
            ->values();

        return response()->json([
            'success'            => true,
            'nibar'              => $reg->nibar ?: $reg->no_register,
            'kondisi'            => $reg->kondisi,
            'ruang'              => $reg->ruang_pemegang,
            'hibah'              => $riwayatHibah,
            'mutasis'            => $mutasisInternal, // backward-compatibility
            'mutasis_internal'   => $mutasisInternal,
            'mutasis_eksternal'  => $mutasisEksternal,
            'reklasifikasis'     => $reklasifikasis,
            'timeline'           => $timeline,
            'counts'             => [
                'hibah'      => $riwayatHibah->count(),
                'internal'   => $mutasisInternal->count(),
                'eksternal'  => $mutasisEksternal->count(),
                'mutasi'     => $mutasisInternal->count() + $mutasisEksternal->count(),
                'reklas'     => $reklasifikasis->count(),
                'total'      => $timeline->count(),
            ],
        ]);
    }

    /**
     * Form Tambah ASTAP Baru
     */
    public function create()
    {
                $rawMaster108 = \App\Models\JenisAstap::getNested108();
                $dbMaster108 = array_values(array_filter($rawMaster108, function ($j) {
                    $kode = (string) ($j['kode'] ?? '');
                    $nama = strtolower($j['nama'] ?? '');
                    if (str_starts_with($kode, '1.5.2') || str_starts_with($kode, '1.4') || str_contains($nama, 'kemitraan')) return false;
                    if (str_starts_with($kode, '1.5.4') || str_contains($nama, 'aset lain-lain')) return false;
                    return true;
                }));
                $dbJenisPengadaans = \App\Models\JenisPengadaan::all();
                $dbRekeningBelanjas = \App\Models\RekeningBelanja::all();
                $dbUnits = \App\Models\Unit::orderBy('nama')->get();
                $dbPenyedias = self::getDistinctPenyedias();
                $dbPejabats = self::getDistinctPejabats();
                return view('pages.astap.form', compact('dbMaster108', 'dbJenisPengadaans', 'dbRekeningBelanjas', 'dbUnits', 'dbPenyedias', 'dbPejabats'));
    }

    /**
     * Form Edit Data ASTAP
     */
    public function edit($id)
    {
                $astap = \App\Models\Astap::with(['registers', 'jenisAstap', 'rekeningBelanja', 'jenisPengadaan', 'belanjaModal', 'kemitraan', 'reklas', 'mutasiEksternals'])->findOrFail($id);

                // Proteksi Mutasi Keluar Penuh: Dilarang mengedit aset yang telah 100% keluar dari RSUD
                $activeRegsCount = $astap->registers ? $astap->registers->where('is_deleted', 0)->where('status', '!=', 'Mutasi Keluar OPD')->count() : 0;
                $mutatedRegsCount = $astap->registers ? $astap->registers->where('status', 'Mutasi Keluar OPD')->count() : 0;
                $isFullMutasiKeluar = ($astap->jenis_reklas === 'MUTASI_EKSTERNAL') || ($mutatedRegsCount > 0 && $activeRegsCount === 0);

                if ($isFullMutasiKeluar) {
                    $opdTujuan = $astap->mutasiEksternals->where('tipe', 'keluar')->first()?->opd_tujuan ?: 'SKPD / OPD Luar';
                    return redirect()->route('astap.index')->with('error', "Aset \"{$astap->nama_barang}\" telah 100% dimutasi keluar ke {$opdTujuan}. Data tidak dapat diubah langsung. Silakan batalkan mutasi di menu Mutasi Eksternal terlebih dahulu jika ingin melakukan koreksi.");
                }

                $kemitraanCheck = $astap->kemitraan ?? \App\Models\AstapKemitraan::where(function ($q) use ($astap) {
                    $q->where('astap_id', $astap->id)->orWhere('objek_astap_id', $astap->id);
                })->where('is_deleted', 0)->first();

                if ($kemitraanCheck && in_array($kemitraanCheck->status_konsesi, ['Dikembalikan ke Rekanan', 'Dibatalkan'])) {
                    $targetRoute = request('from') === 'kemitraan' ? 'master.kemitraan' : 'astap.index';
                    return redirect()->route($targetRoute)->with('error', "Aset kemitraan '{$astap->nama_barang}' berstatus {$kemitraanCheck->status_konsesi} dan terkunci dari perubahan.");
                }

                $isFullHibahKeluar = ($astap->jenis_reklas === 'HIBAH_KELUAR') || ($astap->registers && $astap->registers->where('status', 'Dihibahkan')->count() > 0 && $astap->registers->where('status', '!=', 'Dihibahkan')->where('is_deleted', 0)->count() === 0);
                if ($isFullHibahKeluar) {
                    $penerima = $astap->hibahs->where('tipe_hibah', 'keluar')->first()?->penerima_nama ?: 'Pihak Luar RSUD';
                    return redirect()->route('astap.index')->with('error', "Aset \"{$astap->nama_barang}\" telah resmi dihibahkan keluar kepada {$penerima}. Data terkunci permanen demi tertib inventaris BMD RSUD.");
                }

                $isAsetLain = ($astap->category === 'ASET LAIN') || str_starts_with((string)($astap->kode_108 ?: $astap->kode_barang), '1.5.4');
                if ($astap->is_reklas || $isAsetLain) {
                    $statusLabel = $isAsetLain ? 'Akun 1.5.4 Aset Lain-Lain' : ($astap->jenis_reklas ?: 'Reklasifikasi');
                    return redirect()->route('astap.index')->with('error', "Aset \"{$astap->nama_barang}\" telah berstatus Reklasifikasi ({$statusLabel}) dan terkunci dari perubahan data belanja modal. Silakan kelola penyesuaian melalui menu Reklasifikasi.");
                }

                if (!$astap->isBelanjaModal() && in_array($astap->sumber_dana, ['mutasi_eksternal', 'pelimpahan_skpd', 'pelimpahan', 'mutasi_masuk'], true)) {
                    return redirect()->route('astap.edit_mutasi_eksternal', ['id' => $id, 'from' => request('from', 'eksternal')]);
                }
                if ($astap->sumber_dana === 'kemitraan' 
                    || !empty($astap->kemitraan)
                    || \App\Models\AstapKemitraan::where('astap_id', $id)->where('is_deleted', 0)->exists()
                    || \App\Models\AstapKemitraan::where('objek_astap_id', $id)->where('is_deleted', 0)->exists()
                    || ($astap->is_reklas && \App\Models\AstapKemitraan::where('astap_id', $id)->exists())
                ) {
                    return redirect()->route('astap.edit_kemitraan', ['id' => $id, 'from' => request('from', 'astap')]);
                }
                $rawMaster108 = \App\Models\JenisAstap::getNested108();
                $dbMaster108 = array_values(array_filter($rawMaster108, function ($j) {
                    $kode = (string) ($j['kode'] ?? '');
                    $nama = strtolower($j['nama'] ?? '');
                    if (str_starts_with($kode, '1.5.2') || str_starts_with($kode, '1.4') || str_contains($nama, 'kemitraan')) return false;
                    if (str_starts_with($kode, '1.5.4') || str_contains($nama, 'aset lain-lain')) return false;
                    return true;
                }));
                $dbJenisPengadaans = \App\Models\JenisPengadaan::all();
                $dbRekeningBelanjas = \App\Models\RekeningBelanja::all();
                $dbUnits = \App\Models\Unit::orderBy('nama')->get();
                $dbPenyedias = self::getDistinctPenyedias();
                $dbPejabats = self::getDistinctPejabats();
                return view('pages.astap.form', [
                    'id' => $id, 
                    'astap' => $astap,
                    'dbMaster108' => $dbMaster108,
                    'dbJenisPengadaans' => $dbJenisPengadaans,
                    'dbRekeningBelanjas' => $dbRekeningBelanjas,
                    'dbUnits' => $dbUnits,
                    'dbPenyedias' => $dbPenyedias,
                    'dbPejabats' => $dbPejabats,
                ]);
    }

    /**
     * Simpan Data ASTAP Baru
     */
    public function store(Request $request)
    {
            $data = $request->all();
            
            $isExtracom = !empty($data['is_extracomtable']);
            $hasMesinItems = !empty($data['mesin_items']) && is_array($data['mesin_items']) && count($data['mesin_items']) > 0;
            if ($isExtracom && !$hasMesinItems) {
                $data['mesin_items'] = [
                    [
                        'mesin_nama_barang' => $data['mesin_nama_barang'] ?? ($data['nama_barang'] ?? ($data['sub_rincian_nama'] ?? 'Barang Ekstrakomtabel')),
                        'mesin_kode_barang' => $data['mesin_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? '')),
                        'mesin_merk' => $data['mesin_merk'] ?? '',
                        'mesin_type' => $data['mesin_type'] ?? '',
                        'mesin_ukuran' => $data['mesin_ukuran'] ?? '',
                        'mesin_bahan' => $data['mesin_bahan'] ?? '',
                        'mesin_kondisi' => $data['mesin_kondisi'] ?? 'Baik',
                        'mesin_jumlah_barang' => max(1, (int)($data['mesin_jumlah_barang'] ?? ($data['jumlah_volume'] ?? 1))),
                        'mesin_satuan' => $data['mesin_satuan'] ?? ($data['satuan'] ?? 'Unit'),
                        'mesin_nilai_satuan' => (float)($data['mesin_nilai_satuan'] ?? ($data['harga_satuan'] ?? 0)),
                        'mesin_administrasi_proyek' => (float)($data['mesin_administrasi_proyek'] ?? ($data['biaya_administrasi_proyek'] ?? 0)),
                        'ruang_pemegang' => $data['ruang_pemegang'] ?? ($data['ruang_pemegang_mesin'] ?? null)
                    ]
                ];
                $hasMesinItems = true;
            }
            $firstMesinItem = (!empty($data['mesin_items']) && is_array($data['mesin_items'])) ? ($data['mesin_items'][0] ?? []) : [];
            
            $jenisPengadaanId = $data['jenis_pengadaan_id'] ?? null;
            if (!$jenisPengadaanId && !empty($data['sub_kegiatan_kode'])) {
                $jenisPengadaanId = \App\Models\JenisPengadaan::where('sub_kegiatan_kode', 'LIKE', '%'.$data['sub_kegiatan_kode'].'%')->value('id');
            }
            $rekeningBelanjaId = null;
            if (!empty($data['kode_rek'])) {
                $rekeningBelanjaId = \App\Models\RekeningBelanja::where('kode_rek', $data['kode_rek'])->value('id');
            }

            // Dapatkan Kode 108 Sub-Sub Rincian berdasarkan jenis aset yang dipilih
            $jenisPrefix = substr($data['jenis_aset_kode'] ?? ($data['sub_rincian_kode'] ?? ''), 0, 5);
            $kode108Submitted = match(true) {
                $isExtracom => $data['mesin_kode_barang'] ?? ($firstMesinItem['mesin_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null))),
                $jenisPrefix === '1.3.1' => $data['tanah_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null)),
                $jenisPrefix === '1.3.2' => $data['mesin_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null)),
                $jenisPrefix === '1.3.3' => $data['gedung_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null)),
                $jenisPrefix === '1.3.4' => $data['jaringan_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null)),
                $jenisPrefix === '1.3.5' => $data['lainnya_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null)),
                $jenisPrefix === '1.5.3' => $data['atb_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null)),
                $jenisPrefix === '1.3.6' => $data['kdp_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null)),
                default => ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null))
            };
            
            $jenisAstapRecord = null;
            if ($kode108Submitted) {
                $jenisAstapRecord = \App\Models\JenisAstap::where('sub_sub_rincian_objek', $kode108Submitted)->first();
            }
            if (!$jenisAstapRecord && !empty($data['sub_rincian_kode'])) {
                $jenisAstapRecord = \App\Models\JenisAstap::where('sub_rincian_objek', $data['sub_rincian_kode'])->first()
                    ?? \App\Models\JenisAstap::where('jenis', substr($data['sub_rincian_kode'], 0, 5))->first();
            }
            if (!$jenisAstapRecord && !empty($data['jenis_aset_kode'])) {
                $jenisAstapRecord = \App\Models\JenisAstap::where('jenis', $data['jenis_aset_kode'])->first();
            }
            $jenisAstapId = $jenisAstapRecord ? $jenisAstapRecord->id : null;

            $namaInput = match(true) {
                $isExtracom => $firstMesinItem['mesin_nama_barang'] ?? ($data['mesin_nama_barang'] ?? ($data['sub_rincian_nama'] ?? ($data['jenis_aset_nama'] ?? 'Barang Ekstrakomtabel'))),
                $jenisPrefix === '1.3.1' => $data['tanah_nama_barang'] ?? ($data['sub_rincian_nama'] ?? ($data['jenis_aset_nama'] ?? 'Tanah')),
                $jenisPrefix === '1.3.2' => $data['mesin_nama_barang'] ?? ($data['sub_rincian_nama'] ?? ($data['jenis_aset_nama'] ?? 'Peralatan dan Mesin')),
                $jenisPrefix === '1.3.3' => $data['gedung_nama_barang'] ?? ($data['sub_rincian_nama'] ?? ($data['jenis_aset_nama'] ?? 'Gedung dan Bangunan')),
                $jenisPrefix === '1.3.4' => $data['jaringan_nama_barang'] ?? ($data['sub_rincian_nama'] ?? ($data['jenis_aset_nama'] ?? 'Jalan, Irigasi dan Jaringan')),
                $jenisPrefix === '1.3.5' => $data['lainnya_nama_barang'] ?? ($data['sub_rincian_nama'] ?? ($data['jenis_aset_nama'] ?? 'Aset Tetap Lainnya')),
                $jenisPrefix === '1.5.3' => $data['atb_nama_barang'] ?? ($data['sub_rincian_nama'] ?? ($data['jenis_aset_nama'] ?? 'Aset Tidak Berwujud')),
                $jenisPrefix === '1.3.6' => $data['kdp_nama_barang'] ?? ($data['sub_rincian_nama'] ?? ($data['jenis_aset_nama'] ?? 'Konstruksi Dalam Pengerjaan')),
                default => ($data['sub_rincian_nama'] ?? ($data['jenis_aset_nama'] ?? 'Aset Tetap'))
            };

            $namaBarang = 'Barang ASTAP';
            if ($isExtracom && !empty($namaInput) && $namaInput !== 'Barang Ekstrakomtabel' && $namaInput !== 'Aset Tetap') {
                $namaBarang = $namaInput;
            } elseif ($jenisAstapRecord && !empty($jenisAstapRecord->uraian_sub_sub_rincian)) {
                $namaBarang = $jenisAstapRecord->uraian_sub_sub_rincian;
            } elseif ($namaInput) {
                $namaBarang = $namaInput;
            } elseif (!empty($data['nama_barang'])) {
                $namaBarang = $data['nama_barang'];
            }
            $extractAstapPayload = function($data, $jenisPrefix, $jenisAstapRecord) {
                // 1. Volume & Satuan
                $volume = (int) match(true) {
                    $jenisPrefix === '1.3.1' => $data['tanah_jumlah_bidang'] ?? ($data['jumlah_volume'] ?? 1),
                    $jenisPrefix === '1.3.2' => $data['mesin_jumlah_barang'] ?? ($data['jumlah_volume'] ?? 1),
                    $jenisPrefix === '1.3.3' => $data['gedung_jumlah_bangunan'] ?? ($data['jumlah_volume'] ?? 1),
                    $jenisPrefix === '1.3.4' => $data['jaringan_jumlah'] ?? ($data['jumlah_volume'] ?? 1),
                    $jenisPrefix === '1.3.5' => $data['lainnya_jumlah_barang'] ?? ($data['jumlah_volume'] ?? 1),
                    $jenisPrefix === '1.5.3' => $data['atb_jumlah'] ?? ($data['jumlah_volume'] ?? 1),
                    $jenisPrefix === '1.3.6' => $data['kdp_jumlah_bangunan'] ?? ($data['jumlah_volume'] ?? 1),
                    default => $data['jumlah_volume'] ?? 1
                };

                $satuan = match(true) {
                    $jenisPrefix === '1.3.1' => 'Bidang',
                    $jenisPrefix === '1.3.2' => $data['mesin_satuan'] ?? ($data['satuan'] ?? 'Unit'),
                    $jenisPrefix === '1.3.3' => $data['gedung_satuan'] ?? ($data['satuan'] ?? 'Gedung'),
                    $jenisPrefix === '1.3.4' => $data['jaringan_satuan'] ?? ($data['satuan'] ?? 'Paket'),
                    $jenisPrefix === '1.3.5' => $data['lainnya_satuan'] ?? ($data['satuan'] ?? 'Eksemplar'),
                    $jenisPrefix === '1.5.3' => $data['atb_satuan'] ?? ($data['satuan'] ?? 'Lisensi'),
                    $jenisPrefix === '1.3.6' => $data['kdp_satuan'] ?? ($data['satuan'] ?? 'Gedung'),
                    default => $data['satuan'] ?? 'Unit'
                };

                // 2. Harga Satuan & Realisasi
                $totalRealisasi = (float) ($data['jumlah_realisasi'] ?? ($data['tanah_nilai_fisik'] ?? ($data['gedung_nilai_fisik'] ?? ($data['jaringan_nilai_fisik'] ?? ($data['kdp_nilai_fisik'] ?? ($data['total_realisasi'] ?? 0))))));
                
                if ($jenisPrefix === '1.5.3' && (!empty($data['atb_items']) || !empty($data['atb_nilai_satuan']))) {
                    if (!empty($data['atb_items']) && is_array($data['atb_items'])) {
                        $atbSum = 0;
                        foreach ($data['atb_items'] as $ai) {
                            $atbSum += (max(1, (int)($ai['atb_jumlah'] ?? 1)) * (float)($ai['atb_nilai_satuan'] ?? 0)) + (float)($ai['atb_administrasi_proyek'] ?? 0);
                        }
                        if ($atbSum > 0) $totalRealisasi = $atbSum;
                    } elseif ($totalRealisasi <= 0) {
                        $totalRealisasi = ((int)($data['atb_jumlah'] ?? 1) * (float)($data['atb_nilai_satuan'] ?? 0)) + (float)($data['atb_administrasi_proyek'] ?? 0);
                    }
                }

                $hargaSatuan = (float) match(true) {
                    $jenisPrefix === '1.3.2' => $data['mesin_nilai_satuan'] ?? ($data['harga_satuan'] ?? 0),
                    $jenisPrefix === '1.3.5' => $data['lainnya_nilai_satuan'] ?? ($data['harga_satuan'] ?? 0),
                    $jenisPrefix === '1.5.3' => $data['atb_nilai_satuan'] ?? ($data['harga_satuan'] ?? 0),
                    default => ($totalRealisasi > 0 && $volume > 0) ? ($totalRealisasi / $volume) : ($data['harga_satuan'] ?? 0)
                };

                $biayaAdm = (float) ($data['biaya_administrasi_proyek'] ?? ($data['mesin_administrasi_proyek'] ?? ($data['lainnya_administrasi_proyek'] ?? ($data['atb_administrasi_proyek'] ?? 0))));
                if ($jenisPrefix === '1.5.3' && !empty($data['atb_items']) && is_array($data['atb_items'])) {
                    $atbAdmSum = 0;
                    foreach ($data['atb_items'] as $ai) {
                        $atbAdmSum += (float)($ai['atb_administrasi_proyek'] ?? 0);
                    }
                    if ($atbAdmSum > 0) $biayaAdm = $atbAdmSum;
                }

                // Extracom: murni dari pilihan user pada form
                $isExtracom = !empty($data['is_extracomtable']);

                // Spesifikasi JSON
                $specJson = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'luas_m2' => $data['tanah_luas_m2'] ?? ($data['gedung_luas_m2'] ?? ($data['jaringan_luas_m2'] ?? ($data['kdp_luas_m2'] ?? null))),
                    'hak_tanah' => $data['tanah_hak'] ?? null,
                    'sertifikat_no' => $data['tanah_sertifikat_no'] ?? ($data['kdp_sertifikat_no'] ?? null),
                    'sertifikat_tgl' => $data['tanah_sertifikat_tgl'] ?? ($data['kdp_sertifikat_tgl'] ?? null),
                    'penggunaan' => $data['tanah_penggunaan'] ?? null,
                    'nilai_perencanaan' => $data['tanah_nilai_perencanaan'] ?? ($data['gedung_nilai_perencanaan'] ?? ($data['jaringan_nilai_perencanaan'] ?? ($data['kdp_nilai_perencanaan'] ?? 0))),
                    'nilai_pengawasan' => $data['tanah_nilai_pengawasan'] ?? ($data['gedung_nilai_pengawasan'] ?? ($data['jaringan_nilai_pengawasan'] ?? ($data['kdp_nilai_pengawasan'] ?? 0))),
                    'nilai_pip' => $data['gedung_nilai_pip'] ?? ($data['jaringan_nilai_pip'] ?? ($data['kdp_nilai_pip'] ?? 0)),
                    'merk' => $data['mesin_merk'] ?? null,
                    'type' => $data['mesin_type'] ?? null,
                    'ukuran' => $data['mesin_ukuran'] ?? ($data['lainnya_kesenian_ukuran'] ?? null),
                    'no_pabrik' => $data['mesin_no_pabrik'] ?? null,
                    'no_rangka' => $data['mesin_no_rangka'] ?? null,
                    'no_mesin' => $data['mesin_no_mesin'] ?? null,
                    'no_bpkb' => $data['mesin_no_bpkb'] ?? null,
                    'no_polisi' => $data['mesin_no_polisi'] ?? null,
                    'bahan' => $data['mesin_bahan'] ?? ($data['lainnya_kesenian_bahan'] ?? null),
                    'bertingkat' => $data['gedung_bertingkat'] ?? ($data['kdp_bangunan'] ?? null),
                    'beton' => $data['gedung_beton'] ?? ($data['kdp_beton'] ?? null),
                    'status_tanah' => $data['gedung_status_tanah'] ?? ($data['jaringan_status_tanah'] ?? ($data['kdp_status_tanah'] ?? null)),
                    'kode_aset_tanah' => $data['gedung_kode_aset_tanah'] ?? ($data['jaringan_kode_aset_tanah'] ?? ($data['kdp_kode_aset_tanah'] ?? null)),
                    'is_baru' => $data['gedung_is_baru'] ?? ($data['jaringan_is_baru'] ?? null),
                    'kapitalisasi_tahun_induk' => $data['gedung_kapitalisasi_tahun_induk'] ?? ($data['jaringan_kapitalisasi_tahun_induk'] ?? null),
                    'kapitalisasi_nilai_induk' => $data['gedung_kapitalisasi_nilai_induk'] ?? ($data['jaringan_kapitalisasi_nilai_induk'] ?? 0),
                    'konstruksi' => $data['jaringan_konstruksi'] ?? null,
                    'panjang_m' => $data['jaringan_panjang_m'] ?? null,
                    'lebar_m' => $data['jaringan_lebar_m'] ?? null,
                    'kib_e_sub_type' => $data['kib_e_sub_type'] ?? null,
                    'buku_judul' => $data['lainnya_buku_judul'] ?? null,
                    'buku_pencipta' => $data['lainnya_buku_pencipta'] ?? null,
                    'buku_spesifikasi' => $data['lainnya_buku_spesifikasi'] ?? null,
                    'kesenian_asal' => $data['lainnya_kesenian_asal'] ?? null,
                    'kesenian_pencipta' => $data['lainnya_kesenian_pencipta'] ?? null,
                    'kesenian_spesifikasi' => $data['lainnya_kesenian_spesifikasi'] ?? null,
                    'kesenian_bahan' => $data['lainnya_kesenian_bahan'] ?? null,
                    'kesenian_ukuran' => $data['lainnya_kesenian_ukuran'] ?? null,
                    'hewan_judul' => $data['lainnya_hewan_judul'] ?? ($data['lainnya_hewan_jenis'] ?? null),
                    'hewan_jenis' => $data['lainnya_hewan_jenis'] ?? null,
                    'hewan_spesifikasi' => $data['lainnya_hewan_spesifikasi'] ?? null,
                    'atb_judul' => $data['atb_judul_nama'] ?? ($data['atb_judul'] ?? null),
                    'atb_pencipta' => $data['atb_pencipta'] ?? null,
                    'atb_jenis_lisensi' => $data['atb_jenis_lisensi'] ?? null,
                    'atb_spesifikasi' => $data['atb_spesifikasi'] ?? null,
                    'progres_persen' => $data['kdp_progres_persen'] ?? null,
                    'tgl_mulai' => $data['kdp_tgl_mulai'] ?? null,
                    'tgl_target_selesai' => $data['kdp_tgl_target_selesai'] ?? null,
                    'ruang_pemegang' => $data['ruang_pemegang_mesin'] ?? ($data['ruang_pemegang_lainnya'] ?? ($data['ruang_pemegang_atb'] ?? null)),
                    'penyedia_telepon' => $data['penyedia_telepon'] ?? null,
                ];

                $specJson = array_filter($specJson, fn($v) => !is_null($v) && $v !== '');

                // KIB E: Simpan seluruh lainnya_items (multi-item repeater) agar item #2, #3, dst tidak hilang
                if (!empty($data['lainnya_items']) && is_array($data['lainnya_items']) && count($data['lainnya_items']) > 0) {
                    $cleanedItems = array_map(function($item) {
                        return array_filter($item, fn($v) => !is_null($v) && $v !== '' && $v !== false);
                    }, $data['lainnya_items']);
                    $specJson['lainnya_items'] = array_values($cleanedItems);
                }

                // KIB F: Simpan seluruh kdp_items (multi-item repeater)
                if (!empty($data['kdp_items']) && is_array($data['kdp_items']) && count($data['kdp_items']) > 0) {
                    $cleanedKdp = array_map(function($item) {
                        return array_filter($item, fn($v) => !is_null($v) && $v !== '' && $v !== false);
                    }, $data['kdp_items']);
                    $specJson['kdp_items'] = array_values($cleanedKdp);
                }

                // ATB: Simpan seluruh atb_items (multi-item repeater)
                if (!empty($data['atb_items']) && is_array($data['atb_items']) && count($data['atb_items']) > 0) {
                    $cleanedAtb = array_map(function($item) {
                        return array_filter($item, fn($v) => !is_null($v) && $v !== '' && $v !== false);
                    }, $data['atb_items']);
                    $specJson['atb_items'] = array_values($cleanedAtb);
                    // Sync legacy fields dari item pertama
                    $firstAtb = $data['atb_items'][0] ?? [];
                    if (!isset($specJson['atb_judul']) && !empty($firstAtb['atb_judul_nama'])) {
                        $specJson['atb_judul'] = $firstAtb['atb_judul_nama'];
                    }
                    if (!isset($specJson['atb_pencipta']) && !empty($firstAtb['atb_pencipta'])) {
                        $specJson['atb_pencipta'] = $firstAtb['atb_pencipta'];
                    }
                    if (!isset($specJson['atb_spesifikasi']) && !empty($firstAtb['atb_spesifikasi'])) {
                        $specJson['atb_spesifikasi'] = $firstAtb['atb_spesifikasi'];
                    }
                    if (!isset($specJson['ruang_pemegang']) && !empty($firstAtb['atb_ruang_pemegang'])) {
                        $specJson['ruang_pemegang'] = $firstAtb['atb_ruang_pemegang'];
                    }
                }

                return [
                    'volume' => max(1, $volume),
                    'satuan' => $satuan,
                    'harga_satuan' => $hargaSatuan,
                    'total_realisasi' => $totalRealisasi,
                    'biaya_administrasi_proyek' => $biayaAdm,
                    'is_extracomtable' => $isExtracom,
                    'spesifikasi_json' => $specJson
                ];
            };

            // =========================================================================
            // CHECK JENIS ASET
            // =========================================================================
            $isTanah = ($jenisPrefix === '1.3.1' || str_starts_with($jenisPrefix, '1.3.1') || str_starts_with($kode108Submitted ?? '', '1.3.1') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.1')));
            $isMesin = ($jenisPrefix === '1.3.2' || str_starts_with($jenisPrefix, '1.3.2') || str_starts_with($kode108Submitted ?? '', '1.3.2') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.2')));
            $isGedung = ($jenisPrefix === '1.3.3' || str_starts_with($jenisPrefix, '1.3.3') || str_starts_with($kode108Submitted ?? '', '1.3.3') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.3')));
            $isJaringan = ($jenisPrefix === '1.3.4' || str_starts_with($jenisPrefix, '1.3.4') || str_starts_with($kode108Submitted ?? '', '1.3.4') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.4')));
            $isAsetLainnya = ($jenisPrefix === '1.3.5' || str_starts_with($jenisPrefix, '1.3.5') || str_starts_with($kode108Submitted ?? '', '1.3.5') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.5')));
            $isKdp = ($jenisPrefix === '1.3.6' || str_starts_with($jenisPrefix, '1.3.6') || str_starts_with($kode108Submitted ?? '', '1.3.6') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.6')));
            $isAtb = ($jenisPrefix === '1.5.3' || str_starts_with($jenisPrefix, '1.5.3') || str_starts_with($kode108Submitted ?? '', '1.5.3') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.5.3')));

            $hasTanahItems = !empty($data['tanah_items']) && is_array($data['tanah_items']) && count($data['tanah_items']) > 0;
            $hasMesinItems = !empty($data['mesin_items']) && is_array($data['mesin_items']) && count($data['mesin_items']) > 0;
            $hasGedungItems = !empty($data['gedung_items']) && is_array($data['gedung_items']) && count($data['gedung_items']) > 0;
            $hasJaringanItems = !empty($data['jaringan_items']) && is_array($data['jaringan_items']) && count($data['jaringan_items']) > 0;
            $hasLainnyaItems = !empty($data['lainnya_items']) && is_array($data['lainnya_items']) && count($data['lainnya_items']) > 0;
            $hasKdpItems = !empty($data['kdp_items']) && is_array($data['kdp_items']) && count($data['kdp_items']) > 0;
            $hasAtbItems = !empty($data['atb_items']) && is_array($data['atb_items']) && count($data['atb_items']) > 0;

            // =========================================================================
            // VALIDASI BATAS KAPITALISASI BMD (RP 300.000)
            // =========================================================================
            if ($isExtracom) {
                if ($hasMesinItems) {
                    foreach ($data['mesin_items'] as $idx => $it) {
                        $ns = (float)($it['mesin_nilai_satuan'] ?? 0);
                        if ($ns <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan barang Ekstrakomtabel item #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                        if ($ns > 300000) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan barang Ekstrakomtabel item #'.($idx+1).' tidak boleh lebih dari Rp 300.000! (Ditemukan: Rp '.number_format($ns, 0, ',', '.').')'
                            ], 422);
                        }
                    }
                }
            } else {
                if ($isMesin && $hasMesinItems) {
                    foreach ($data['mesin_items'] as $idx => $it) {
                        $ns = (float)($it['mesin_nilai_satuan'] ?? 0);
                        if ($ns <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan Peralatan & Mesin item #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                        if ($ns <= 300000) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan Peralatan & Mesin (Reguler) item #'.($idx+1).' wajib lebih dari Rp 300.000! (Barang ≤ Rp 300.000 harus dicatat sebagai Ekstrakomtabel)'
                            ], 422);
                        }
                    }
                }
                if ($isAsetLainnya && $hasLainnyaItems) {
                    foreach ($data['lainnya_items'] as $idx => $it) {
                        $ns = (float)($it['lainnya_nilai_satuan'] ?? 0);
                        if ($ns <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan Aset Tetap Lainnya item #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                        if ($ns <= 300000) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan Aset Tetap Lainnya item #'.($idx+1).' wajib lebih dari Rp 300.000!'
                            ], 422);
                        }
                    }
                }
                if ($isAtb && $hasAtbItems) {
                    foreach ($data['atb_items'] as $idx => $it) {
                        $ns = (float)($it['atb_nilai_satuan'] ?? 0);
                        if ($ns <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan Aset Tidak Berwujud (ATB) item #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                    }
                }
                if ($isTanah && $hasTanahItems) {
                    foreach ($data['tanah_items'] as $idx => $it) {
                        $sub = (float)($it['tanah_nilai_perencanaan'] ?? 0) + (float)($it['tanah_nilai_fisik'] ?? 0) + (float)($it['tanah_nilai_pengawasan'] ?? 0);
                        if ($sub <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Subtotal nilai perolehan bidang tanah #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                    }
                }
                if ($isGedung && $hasGedungItems) {
                    foreach ($data['gedung_items'] as $idx => $it) {
                        $sub = (float)($it['gedung_nilai_perencanaan'] ?? 0) + (float)($it['gedung_nilai_fisik'] ?? 0) + (float)($it['gedung_nilai_pengawasan'] ?? 0) + (float)($it['gedung_nilai_ap'] ?? ($it['gedung_nilai_pip'] ?? 0));
                        if ($sub <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Subtotal nilai perolehan gedung & bangunan #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                    }
                }
                if ($isJaringan && $hasJaringanItems) {
                    foreach ($data['jaringan_items'] as $idx => $it) {
                        $sub = (float)($it['jaringan_nilai_perencanaan'] ?? 0) + (float)($it['jaringan_nilai_fisik'] ?? 0) + (float)($it['jaringan_nilai_pengawasan'] ?? 0) + (float)($it['jaringan_nilai_ap'] ?? ($it['jaringan_nilai_pip'] ?? 0));
                        if ($sub <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Subtotal nilai perolehan jaringan/irigasi #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                    }
                }
                if ($isKdp && $hasKdpItems) {
                    foreach ($data['kdp_items'] as $idx => $it) {
                        $sub = (float)($it['kdp_nilai_perencanaan'] ?? 0) + (float)($it['kdp_nilai_fisik'] ?? 0) + (float)($it['kdp_nilai_pengawasan'] ?? 0) + (float)($it['kdp_nilai_ap'] ?? ($it['kdp_nilai_pip'] ?? 0));
                        if ($sub <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Subtotal nilai perolehan KDP #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                    }
                }
            }

            // =========================================================================
            // KHUSUS EXTRACOM (SEMUA KIB) / PERALATAN DAN MESIN (1.3.2) MULTI-ITEM
            // =========================================================================
            if (($isExtracom || $isMesin) && $hasMesinItems) {
                $totalVolume = 0;
                $totalRealisasi = 0;
                $totalBiayaAdm = 0;
                $allMerk = [];
                $allType = [];
                $allUkuran = [];
                $allBahan = [];
                $allPabrik = [];

                foreach ($data['mesin_items'] as $mItem) {
                    $qty = max(1, (int)($mItem['mesin_jumlah_barang'] ?? 1));
                    $nilaiSatuan = (float)($mItem['mesin_nilai_satuan'] ?? 0);
                    $biayaAdmItem = (float)($mItem['mesin_administrasi_proyek'] ?? 0);
                    
                    $totalVolume += $qty;
                    $totalRealisasi += ($qty * $nilaiSatuan) + $biayaAdmItem;
                    $totalBiayaAdm += $biayaAdmItem;

                    if (!empty($mItem['mesin_merk'])) $allMerk[] = $mItem['mesin_merk'];
                    if (!empty($mItem['mesin_type'])) $allType[] = $mItem['mesin_type'];
                    if (!empty($mItem['mesin_ukuran'])) $allUkuran[] = $mItem['mesin_ukuran'];
                    if (!empty($mItem['mesin_bahan'])) $allBahan[] = $mItem['mesin_bahan'];
                    if (!empty($mItem['mesin_no_pabrik'])) $allPabrik[] = $mItem['mesin_no_pabrik'];
                }

                $firstItem = $data['mesin_items'][0] ?? [];
                $satuan = $firstItem['mesin_satuan'] ?? 'Unit';
                $hargaSatuanRata = $totalVolume > 0 ? ($totalRealisasi / $totalVolume) : 0;
                $tahun = $data['tahun_perolehan'] ?? ($data['tahun_anggaran'] ?? date('Y'));
                
                $isExtracom = !empty($data['is_extracomtable']);
                if (!empty($firstItem['mesin_nama_barang'])) {
                    $namaBarang = $firstItem['mesin_nama_barang'];
                } elseif ($isExtracom && !empty($data['sub_rincian_nama'])) {
                    $namaBarang = $data['sub_rincian_nama'];
                }

                // Hitung running nomor register
                $kode108Submitted = $data['mesin_kode_barang'] ?? ($firstItem['mesin_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null)));
                $kode108Clean = '132000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($kode108Submitted)) {
                    $kode108Clean = str_replace('.', '', $kode108Submitted);
                }

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where(function($q) use ($jenisAstapId) {
                        if ($jenisAstapId) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $jenisAstapId));
                        }
                    })
                    ->max('no_register_int') ?? 0;

                $runningRegNum = (int) $maxRegInt;

                $specJson = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'merk' => count($allMerk) > 0 ? implode(', ', array_unique($allMerk)) : ($firstItem['mesin_merk'] ?? null),
                    'type' => count($allType) > 0 ? implode(', ', array_unique($allType)) : ($firstItem['mesin_type'] ?? null),
                    'ukuran' => count($allUkuran) > 0 ? implode(', ', array_unique($allUkuran)) : ($firstItem['mesin_ukuran'] ?? null),
                    'no_pabrik' => count($allPabrik) > 0 ? implode(', ', array_unique($allPabrik)) : ($firstItem['mesin_no_pabrik'] ?? null),
                    'no_rangka' => $firstItem['mesin_no_rangka'] ?? null,
                    'no_mesin' => $firstItem['mesin_no_mesin'] ?? null,
                    'no_bpkb' => $firstItem['mesin_no_bpkb'] ?? null,
                    'no_polisi' => $firstItem['mesin_no_polisi'] ?? null,
                    'bahan' => count($allBahan) > 0 ? implode(', ', array_unique($allBahan)) : ($firstItem['mesin_bahan'] ?? null),
                    'ruang_pemegang' => $firstItem['ruang_pemegang_mesin'] ?? ($firstItem['ruang_pemegang'] ?? null),
                    'penyedia_telepon' => $data['penyedia_telepon'] ?? null,
                    'mesin_items' => $data['mesin_items']
                ];
                $specJson = array_filter($specJson, fn($v) => !is_null($v) && $v !== '');

                $astap = \Illuminate\Support\Facades\DB::transaction(function() use (
                    $data, $jenisPengadaanId, $rekeningBelanjaId, $jenisAstapId, $namaBarang,
                    $tahun, $totalVolume, $satuan, $hargaSatuanRata, $totalRealisasi, $totalBiayaAdm,
                    $isExtracom, $specJson, $kode108Clean, &$runningRegNum
                ) {
                    $astapItem = \App\Models\Astap::create([
                        'jenis_pengadaan_id' => $jenisPengadaanId,
                        'rekening_belanja_id' => $rekeningBelanjaId,
                        'jenis_astap_id' => $jenisAstapId,
                        'nama_barang' => $namaBarang,
                        'tahun_perolehan' => $tahun,
                        'triwulan' => $data['triwulan'] ?? 'TW I',
                        'jumlah_volume' => $totalVolume,
                        'satuan' => $satuan,
                        'harga_satuan' => $hargaSatuanRata,
                        'jumlah_anggaran' => !empty($data['jumlah_anggaran']) ? (float) $data['jumlah_anggaran'] : $totalRealisasi,
                        'total_realisasi' => $totalRealisasi,
                        'biaya_administrasi_proyek' => $totalBiayaAdm,
                        'is_extracomtable' => $isExtracom,
                        'spk_nomor' => $data['spk_nomor'] ?? null,
                        'spk_tanggal' => $data['spk_tanggal'] ?? null,
                        'surat_pesanan_nomor' => $data['surat_pesanan_nomor'] ?? null,
                        'surat_pesanan_tanggal' => $data['surat_pesanan_tanggal'] ?? null,
                        'kwitansi_nomor' => $data['kwitansi_nomor'] ?? null,
                        'kwitansi_tanggal' => $data['kwitansi_tanggal'] ?? null,
                        'faktur_nomor' => $data['faktur_nomor'] ?? null,
                        'faktur_tanggal' => $data['faktur_tanggal'] ?? null,
                        'sp2d_nomor' => $data['sp2d_nomor'] ?? null,
                        'sp2d_tanggal' => $data['sp2d_tanggal'] ?? null,
                        'bast_dokumen_nomor' => $data['bast_dokumen_nomor'] ?? null,
                        'bast_dokumen_tanggal' => $data['bast_dokumen_tanggal'] ?? null,
                        'alamat_barang' => $data['alamat_barang'] ?? null,
                        'penyedia_nama' => $data['penyedia_nama'] ?? null,
                        'penyedia_pemilik' => $data['penyedia_pemilik'] ?? null,
                        'penyedia_rekening_nama' => $data['penyedia_rekening_nama'] ?? null,
                        'penyedia_rekening_nomor' => $data['penyedia_rekening_nomor'] ?? null,
                        'penyedia_alamat' => $data['penyedia_alamat'] ?? null,
                        'ppk_nama' => $data['ppk_nama'] ?? null,
                        'ppk_nip' => $data['ppk_nip'] ?? null,
                        'keterangan_tambahan' => $data['keterangan_tambahan'] ?? ($data['keterangan'] ?? null),
                        'spesifikasi_json' => $specJson,
                        'user_id' => auth()->id()
                    ]);

                    // Buat AstapRegister untuk setiap unit dalam mesin_items
                    foreach ($data['mesin_items'] as $itemIdx => $mItem) {
                        $itemQty = max(1, (int)($mItem['mesin_jumlah_barang'] ?? 1));
                        $rawKondisi = strtoupper(trim((string)($mItem['mesin_kondisi'] ?? 'Baik')));
                        $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK' || $rawKondisi === 'RR' || $rawKondisi === 'RUSAK RINGAN') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');
                        $ruangPemegang = $mItem['ruang_pemegang_mesin'] ?? ($mItem['ruang_pemegang'] ?? null);

                        for ($q = 0; $q < $itemQty; $q++) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                            while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                                $runningRegNum++;
                                $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                                $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                            }

                            $qrPath = "/scan/{$nibar}";
                            \App\Models\AstapRegister::create([
                                'astap_id' => $astapItem->id,
                                'tahun_perolehan' => $tahun,
                                'no_register_int' => $runningRegNum,
                                'no_register' => $nibar,
                                'nibar' => $nibar,
                                'qr_code_path' => $qrPath,
                                'ruang_pemegang' => $ruangPemegang,
                                'kondisi' => $kondisiStr,
                                'status' => 'Tersedia'
                            ]);
                        }
                    }

                    return $astapItem;
                });

                // Kirim Notifikasi Sistem ke Admin & Super Admin
                $labelTipe = $isExtracom ? 'Barang Ekstrakomtabel' : 'Aset Peralatan & Mesin';
                try {
                    \App\Services\NotificationService::sendToAdminAndMaster(
                        "{$labelTipe} Baru ({$totalVolume} {$satuan}): {$namaBarang}",
                        "{$totalVolume} {$satuan} • " . $tahun,
                        'astap',
                        route('astap.index', ['astap_id' => $astap->id]) . '#tabel-astap'
                    );
                } catch (\Throwable $e) {
                    \Log::warning("Gagal kirim notif astap store mesin/extracom: " . $e->getMessage());
                }

                $labelMsg = $isExtracom ? 'Barang Ekstrakomtabel' : 'Peralatan & Mesin';
                session()->flash('success', 'Sebanyak ' . $totalVolume . ' ' . $satuan . ' ' . $labelMsg . ' "' . $namaBarang . '" berhasil disimpan ke database SIMAT-RK.');
                return response()->json([
                    'success' => true,
                    'message' => 'Sebanyak ' . $totalVolume . ' ' . $satuan . ' ' . $labelMsg . ' berhasil didaftarkan ke database SIMAT-RK!'
                ]);
            // =========================================================================
            // KHUSUS TANAH (1.3.1): MULTI-ITEM REPEATER BIDANG TANAH
            // =========================================================================
            } elseif ($isTanah && $hasTanahItems) {
                $totalBidang = 0;
                $totalLuas = 0;
                $totalPerencanaan = 0;
                $totalFisik = 0;
                $totalPengawasan = 0;
                $allSertifikat = [];
                $allAlamat = [];

                foreach ($data['tanah_items'] as $tItem) {
                    $bidangCount = max(1, (int)($tItem['tanah_jumlah_bidang'] ?? 1));
                    $totalBidang += $bidangCount;
                    $totalLuas += (float)($tItem['tanah_luas_m2'] ?? 0);
                    $totalPerencanaan += (float)($tItem['tanah_nilai_perencanaan'] ?? 0);
                    $totalFisik += (float)($tItem['tanah_nilai_fisik'] ?? 0);
                    $totalPengawasan += (float)($tItem['tanah_nilai_pengawasan'] ?? 0);
                    if (!empty($tItem['tanah_sertifikat_no'])) $allSertifikat[] = $tItem['tanah_sertifikat_no'];
                    if (!empty($tItem['tanah_alamat'])) $allAlamat[] = $tItem['tanah_alamat'];
                }

                $totalRealisasi = $totalPerencanaan + $totalFisik + $totalPengawasan;
                $hargaSatuan = $totalBidang > 0 ? ($totalRealisasi / $totalBidang) : $totalRealisasi;
                $tahun = $data['tahun_perolehan'] ?? ($data['tahun_anggaran'] ?? date('Y'));
                $firstItem = $data['tanah_items'][0] ?? [];

                // Hitung running nomor register awal untuk tahun dan kode 108 ini
                $kode108Submitted = $data['tanah_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null));
                $kode108Clean = '131000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($kode108Submitted)) {
                    $kode108Clean = str_replace('.', '', $kode108Submitted);
                }

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where(function($q) use ($jenisAstapId) {
                        if ($jenisAstapId) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $jenisAstapId));
                        }
                    })
                    ->max('no_register_int') ?? 0;

                $runningRegNum = (int) $maxRegInt;

                $specJson = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'luas_m2' => $totalLuas,
                    'hak_tanah' => $firstItem['tanah_hak'] ?? 'Hak Pakai',
                    'sertifikat_no' => count($allSertifikat) > 0 ? implode(', ', $allSertifikat) : ($firstItem['tanah_sertifikat_no'] ?? null),
                    'sertifikat_tgl' => $firstItem['tanah_sertifikat_tgl'] ?? null,
                    'penggunaan' => $firstItem['tanah_penggunaan'] ?? 'Bangunan Rumah Sakit & Fasilitas',
                    'tanah_jumlah_bidang' => $totalBidang,
                    'nilai_perencanaan' => $totalPerencanaan,
                    'nilai_fisik' => $totalFisik,
                    'nilai_pengawasan' => $totalPengawasan,
                    'tanah_items' => $data['tanah_items']
                ];
                $specJson = array_filter($specJson, fn($v) => !is_null($v) && $v !== '');

                $astap = \Illuminate\Support\Facades\DB::transaction(function() use (
                    $data, $jenisPengadaanId, $rekeningBelanjaId, $jenisAstapId, $namaBarang,
                    $tahun, $totalBidang, $totalRealisasi, $hargaSatuan, $firstItem, $allAlamat,
                    $specJson, $kode108Clean, &$runningRegNum
                ) {
                    // 1. Buat 1 data ASTAP perolehan belanja modal tanah dengan total volume & total realisasi
                    $astapItem = \App\Models\Astap::create([
                        'jenis_pengadaan_id' => $jenisPengadaanId,
                        'rekening_belanja_id' => $rekeningBelanjaId,
                        'jenis_astap_id' => $jenisAstapId,
                        'nama_barang' => $namaBarang,
                        'tahun_perolehan' => $tahun,
                        'triwulan' => $data['triwulan'] ?? 'TW I',
                        'jumlah_volume' => $totalBidang,
                        'satuan' => 'Bidang',
                        'harga_satuan' => $hargaSatuan,
                        'jumlah_anggaran' => !empty($data['jumlah_anggaran']) ? (float) $data['jumlah_anggaran'] : $totalRealisasi,
                        'total_realisasi' => $totalRealisasi,
                        'biaya_administrasi_proyek' => 0,
                        'is_extracomtable' => false,
                        'spk_nomor' => $data['spk_nomor'] ?? null,
                        'spk_tanggal' => $data['spk_tanggal'] ?? null,
                        'surat_pesanan_nomor' => $data['surat_pesanan_nomor'] ?? null,
                        'surat_pesanan_tanggal' => $data['surat_pesanan_tanggal'] ?? null,
                        'kwitansi_nomor' => $data['kwitansi_nomor'] ?? null,
                        'kwitansi_tanggal' => $data['kwitansi_tanggal'] ?? null,
                        'faktur_nomor' => $data['faktur_nomor'] ?? null,
                        'faktur_tanggal' => $data['faktur_tanggal'] ?? null,
                        'sp2d_nomor' => $data['sp2d_nomor'] ?? null,
                        'sp2d_tanggal' => $data['sp2d_tanggal'] ?? null,
                        'bast_dokumen_nomor' => $data['bast_dokumen_nomor'] ?? null,
                        'bast_dokumen_tanggal' => $data['bast_dokumen_tanggal'] ?? null,
                        'alamat_barang' => $firstItem['tanah_alamat'] ?? ($data['alamat_barang'] ?? (count($allAlamat) > 0 ? implode('; ', $allAlamat) : null)),
                        'penyedia_nama' => $data['penyedia_nama'] ?? null,
                        'penyedia_pemilik' => $data['penyedia_pemilik'] ?? null,
                        'penyedia_rekening_nama' => $data['penyedia_rekening_nama'] ?? null,
                        'penyedia_rekening_nomor' => $data['penyedia_rekening_nomor'] ?? null,
                        'penyedia_alamat' => $data['penyedia_alamat'] ?? null,
                        'ppk_nama' => $data['ppk_nama'] ?? null,
                        'ppk_nip' => $data['ppk_nip'] ?? null,
                        'keterangan_tambahan' => $data['keterangan_tambahan'] ?? ($data['keterangan'] ?? null),
                        'spesifikasi_json' => $specJson,
                        'user_id' => auth()->id()
                    ]);

                    // 2. Buat seluruh AstapRegister untuk masing-masing item bidang tanah (1 NIBAR per baris tanah_items)
                    foreach ($data['tanah_items'] as $itemIdx => $tItem) {
                        $alamatLokasi = !empty($tItem['tanah_alamat']) ? $tItem['tanah_alamat'] : ($data['alamat_barang'] ?? 'Bidang #' . ($itemIdx + 1));
                        $rawKondisi = strtoupper(trim((string)($tItem['tanah_kondisi'] ?? 'Baik')));
                        $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK' || $rawKondisi === 'RR' || $rawKondisi === 'RUSAK RINGAN') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');

                        $runningRegNum++;
                        $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                        $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                        while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }

                        $qrPath = "/scan/{$nibar}";
                        \App\Models\AstapRegister::create([
                            'astap_id' => $astapItem->id,
                            'tahun_perolehan' => $tahun,
                            'no_register_int' => $runningRegNum,
                            'no_register' => $nibar,
                            'nibar' => $nibar,
                            'qr_code_path' => $qrPath,
                            'ruang_pemegang' => null,
                            'kondisi' => $kondisiStr,
                            'status' => 'Tersedia'
                        ]);
                    }

                    return $astapItem;
                });

                // Kirim Notifikasi Sistem ke Admin & Super Admin
                try {
                    \App\Services\NotificationService::sendToAdminAndMaster(
                        "Aset Tanah Baru ({$totalBidang} Bidang): {$namaBarang}",
                        "{$totalBidang} Bidang Tanah • " . $tahun,
                        'astap',
                        route('astap.index', ['astap_id' => $astap->id]) . '#tabel-astap'
                    );
                } catch (\Throwable $e) {
                    \Log::warning("Gagal kirim notif astap store tanah: " . $e->getMessage());
                }

                session()->flash('success', 'Sebanyak ' . $totalBidang . ' Bidang Tanah "' . $namaBarang . '" berhasil disimpan ke database SIMAT-RK.');
                return response()->json([
                    'success' => true,
                    'message' => 'Sebanyak ' . $totalBidang . ' Bidang Tanah berhasil didaftarkan ke database SIMAT-RK!'
                ]);
            } elseif ($isGedung && $hasGedungItems) {
                $totalBangunan = 0;
                $totalLuas = 0;
                $totalPerencanaan = 0;
                $totalFisik = 0;
                $totalPengawasan = 0;
                $totalPip = 0;
                $allAlamat = [];

                foreach ($data['gedung_items'] as $gItem) {
                    $bCount = max(1, (int)($gItem['gedung_jumlah_bangunan'] ?? 1));
                    $totalBangunan += $bCount;
                    $totalLuas += (float)($gItem['gedung_luas_m2'] ?? 0);
                    $totalPerencanaan += (float)($gItem['gedung_nilai_perencanaan'] ?? 0);
                    $totalFisik += (float)($gItem['gedung_nilai_fisik'] ?? 0);
                    $totalPengawasan += (float)($gItem['gedung_nilai_pengawasan'] ?? 0);
                    $totalPip += (float)($gItem['gedung_nilai_pip'] ?? 0);
                    if (!empty($gItem['gedung_alamat'])) $allAlamat[] = $gItem['gedung_alamat'];
                }

                $totalRealisasi = $totalPerencanaan + $totalFisik + $totalPengawasan + $totalPip;
                $hargaSatuanRata = $totalBangunan > 0 ? ($totalRealisasi / $totalBangunan) : $totalRealisasi;
                $tahun = $data['tahun_perolehan'] ?? ($data['tahun_anggaran'] ?? date('Y'));
                $firstItem = $data['gedung_items'][0] ?? [];

                if (!empty($firstItem['gedung_nama_barang'])) {
                    $namaBarang = $firstItem['gedung_nama_barang'];
                }

                $kode108Clean = '133000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($data['gedung_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['gedung_kode_barang']);
                } elseif (!empty($firstItem['gedung_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $firstItem['gedung_kode_barang']);
                }

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where(function($q) use ($jenisAstapId) {
                        if ($jenisAstapId) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $jenisAstapId));
                        }
                    })
                    ->max('no_register_int') ?? 0;
                $runningRegNum = (int) $maxRegInt;

                $satuan = $firstItem['gedung_satuan'] ?? 'Gedung';
                $specJson = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'luas_m2' => $totalLuas,
                    'bertingkat' => $firstItem['gedung_bertingkat'] ?? 'Bertingkat',
                    'beton' => $firstItem['gedung_beton'] ?? 'Beton',
                    'status_tanah' => $firstItem['gedung_status_tanah'] ?? 'Tanah Hak Pakai RSUD',
                    'kode_aset_tanah' => $firstItem['gedung_kode_aset_tanah'] ?? '1.3.1.01.01.02.013',
                    'is_baru' => $firstItem['gedung_is_baru'] ?? 'Baru',
                    'kapitalisasi_tahun_induk' => $firstItem['gedung_kapitalisasi_tahun_induk'] ?? null,
                    'kapitalisasi_nilai_induk' => $firstItem['gedung_kapitalisasi_nilai_induk'] ?? 0,
                    'gedung_jumlah_bangunan' => $totalBangunan,
                    'nilai_perencanaan' => $totalPerencanaan,
                    'nilai_fisik' => $totalFisik,
                    'nilai_pengawasan' => $totalPengawasan,
                    'nilai_pip' => $totalPip,
                    'gedung_items' => $data['gedung_items']
                ];
                $specJson = array_filter($specJson, fn($v) => !is_null($v) && $v !== '');

                $astap = \Illuminate\Support\Facades\DB::transaction(function() use (
                    $data, $jenisPengadaanId, $rekeningBelanjaId, $jenisAstapId, $namaBarang,
                    $tahun, $totalBangunan, $satuan, $hargaSatuanRata, $totalRealisasi,
                    $specJson, $allAlamat, $kode108Clean, &$runningRegNum
                ) {
                    $alamatStr = count($allAlamat) > 0 ? implode('; ', array_unique($allAlamat)) : ($data['alamat_barang'] ?? null);

                    $astapItem = \App\Models\Astap::create([
                        'jenis_pengadaan_id' => $jenisPengadaanId,
                        'rekening_belanja_id' => $rekeningBelanjaId,
                        'jenis_astap_id' => $jenisAstapId,
                        'nama_barang' => $namaBarang,
                        'tahun_perolehan' => $tahun,
                        'triwulan' => $data['triwulan'] ?? 'TW I',
                        'jumlah_volume' => $totalBangunan,
                        'satuan' => $satuan,
                        'harga_satuan' => $hargaSatuanRata,
                        'jumlah_anggaran' => !empty($data['jumlah_anggaran']) ? (float) $data['jumlah_anggaran'] : $totalRealisasi,
                        'total_realisasi' => $totalRealisasi,
                        'biaya_administrasi_proyek' => 0,
                        'is_extracomtable' => false,
                        'spk_nomor' => $data['spk_nomor'] ?? null,
                        'spk_tanggal' => $data['spk_tanggal'] ?? null,
                        'surat_pesanan_nomor' => $data['surat_pesanan_nomor'] ?? null,
                        'surat_pesanan_tanggal' => $data['surat_pesanan_tanggal'] ?? null,
                        'kwitansi_nomor' => $data['kwitansi_nomor'] ?? null,
                        'kwitansi_tanggal' => $data['kwitansi_tanggal'] ?? null,
                        'faktur_nomor' => $data['faktur_nomor'] ?? null,
                        'faktur_tanggal' => $data['faktur_tanggal'] ?? null,
                        'sp2d_nomor' => $data['sp2d_nomor'] ?? null,
                        'sp2d_tanggal' => $data['sp2d_tanggal'] ?? null,
                        'bast_dokumen_nomor' => $data['bast_dokumen_nomor'] ?? null,
                        'bast_dokumen_tanggal' => $data['bast_dokumen_tanggal'] ?? null,
                        'alamat_barang' => $alamatStr,
                        'penyedia_nama' => $data['penyedia_nama'] ?? null,
                        'penyedia_pemilik' => $data['penyedia_pemilik'] ?? null,
                        'penyedia_rekening_nama' => $data['penyedia_rekening_nama'] ?? null,
                        'penyedia_rekening_nomor' => $data['penyedia_rekening_nomor'] ?? null,
                        'penyedia_alamat' => $data['penyedia_alamat'] ?? null,
                        'ppk_nama' => $data['ppk_nama'] ?? null,
                        'ppk_nip' => $data['ppk_nip'] ?? null,
                        'keterangan_tambahan' => $data['keterangan_tambahan'] ?? ($data['keterangan'] ?? null),
                        'spesifikasi_json' => $specJson,
                        'user_id' => auth()->id()
                    ]);

                    // Buat AstapRegister untuk setiap unit dalam gedung_items
                    foreach ($data['gedung_items'] as $itemIdx => $gItem) {
                        $itemQty = max(1, (int)($gItem['gedung_jumlah_bangunan'] ?? 1));
                        $rawKondisi = strtoupper(trim((string)($gItem['gedung_kondisi'] ?? 'Baik')));
                        $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');

                        for ($q = 0; $q < $itemQty; $q++) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                            while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                                $runningRegNum++;
                                $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                                $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                            }

                            $qrPath = "/scan/{$nibar}";
                            \App\Models\AstapRegister::create([
                                'astap_id' => $astapItem->id,
                                'tahun_perolehan' => $tahun,
                                'no_register_int' => $runningRegNum,
                                'no_register' => $nibar,
                                'nibar' => $nibar,
                                'qr_code_path' => $qrPath,
                                'ruang_pemegang' => null,
                                'kondisi' => $kondisiStr,
                                'status' => 'Tersedia'
                            ]);
                        }
                    }

                    return $astapItem;
                });

                // Kirim Notifikasi Sistem ke Admin & Super Admin
                try {
                    \App\Services\NotificationService::sendToAdminAndMaster(
                        "Aset Gedung & Bangunan Baru ({$totalBangunan} {$satuan}): {$namaBarang}",
                        "{$totalBangunan} {$satuan} • " . $tahun,
                        'astap',
                        route('astap.index', ['astap_id' => $astap->id]) . '#tabel-astap'
                    );
                } catch (\Throwable $e) {
                    \Log::warning("Gagal kirim notif astap store gedung: " . $e->getMessage());
                }

                session()->flash('success', 'Sebanyak ' . $totalBangunan . ' ' . $satuan . ' Gedung & Bangunan "' . $namaBarang . '" berhasil disimpan ke database SIMAT-RK.');
                return response()->json([
                    'success' => true,
                    'message' => 'Sebanyak ' . $totalBangunan . ' ' . $satuan . ' Gedung & Bangunan berhasil didaftarkan ke database SIMAT-RK!'
                ]);
            } elseif ($isJaringan && $hasJaringanItems) {
                $totalJaringan = 0;
                $totalLuas = 0;
                $totalPerencanaan = 0;
                $totalFisik = 0;
                $totalPengawasan = 0;
                $totalAp = 0;
                $allAlamat = [];

                foreach ($data['jaringan_items'] as $jItem) {
                    $jCount = max(1, (int)($jItem['jaringan_jumlah'] ?? ($jItem['jaringan_jumlah_jaringan'] ?? 1)));
                    $totalJaringan += $jCount;
                    $totalLuas += (float)($jItem['jaringan_luas_m2'] ?? 0);
                    $totalPerencanaan += (float)($jItem['jaringan_nilai_perencanaan'] ?? 0);
                    $totalFisik += (float)($jItem['jaringan_nilai_fisik'] ?? 0);
                    $totalPengawasan += (float)($jItem['jaringan_nilai_pengawasan'] ?? 0);
                    $totalAp += (float)($jItem['jaringan_nilai_ap'] ?? ($jItem['jaringan_nilai_pip'] ?? 0));
                    if (!empty($jItem['jaringan_alamat'])) $allAlamat[] = $jItem['jaringan_alamat'];
                }

                $totalRealisasi = $totalPerencanaan + $totalFisik + $totalPengawasan + $totalAp;
                $hargaSatuanRata = $totalJaringan > 0 ? ($totalRealisasi / $totalJaringan) : $totalRealisasi;
                $tahun = $data['tahun_perolehan'] ?? ($data['tahun_anggaran'] ?? date('Y'));
                $firstItem = $data['jaringan_items'][0] ?? [];

                if (!empty($firstItem['jaringan_nama_barang'])) {
                    $namaBarang = $firstItem['jaringan_nama_barang'];
                }

                $kode108Clean = '134000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($data['jaringan_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['jaringan_kode_barang']);
                } elseif (!empty($firstItem['jaringan_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $firstItem['jaringan_kode_barang']);
                }

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where(function($q) use ($jenisAstapId) {
                        if ($jenisAstapId) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $jenisAstapId));
                        }
                    })
                    ->max('no_register_int') ?? 0;
                $runningRegNum = (int) $maxRegInt;

                $satuan = $firstItem['jaringan_satuan'] ?? 'Paket';
                $specJson = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'panjang_m' => (float)($firstItem['jaringan_panjang_m'] ?? 0),
                    'lebar_m' => (float)($firstItem['jaringan_lebar_m'] ?? 0),
                    'luas_m2' => $totalLuas,
                    'bertingkat' => $firstItem['jaringan_bertingkat'] ?? 'Bertingkat',
                    'beton' => $firstItem['jaringan_beton'] ?? 'Beton',
                    'status_tanah' => $firstItem['jaringan_status_tanah'] ?? 'Tanah Hak Pakai RSUD',
                    'kode_aset_tanah' => $firstItem['jaringan_kode_aset_tanah'] ?? '1.3.1.01.01.02.013',
                    'is_baru' => $firstItem['jaringan_is_baru'] ?? 'Baru',
                    'kapitalisasi_tahun_induk' => $firstItem['jaringan_kapitalisasi_tahun_induk'] ?? null,
                    'kapitalisasi_nilai_induk' => $firstItem['jaringan_kapitalisasi_nilai_induk'] ?? 0,
                    'jaringan_jumlah' => $totalJaringan,
                    'nilai_perencanaan' => $totalPerencanaan,
                    'nilai_fisik' => $totalFisik,
                    'nilai_pengawasan' => $totalPengawasan,
                    'nilai_ap' => $totalAp,
                    'nilai_pip' => $totalAp,
                    'jaringan_items' => $data['jaringan_items']
                ];
                $specJson = array_filter($specJson, fn($v) => !is_null($v) && $v !== '');

                $astap = \Illuminate\Support\Facades\DB::transaction(function() use (
                    $data, $jenisPengadaanId, $rekeningBelanjaId, $jenisAstapId, $namaBarang,
                    $tahun, $totalJaringan, $satuan, $hargaSatuanRata, $totalRealisasi,
                    $specJson, $allAlamat, $kode108Clean, &$runningRegNum
                ) {
                    $alamatStr = count($allAlamat) > 0 ? implode('; ', array_unique($allAlamat)) : ($data['alamat_barang'] ?? null);

                    $astapItem = \App\Models\Astap::create([
                        'jenis_pengadaan_id' => $jenisPengadaanId,
                        'rekening_belanja_id' => $rekeningBelanjaId,
                        'jenis_astap_id' => $jenisAstapId,
                        'nama_barang' => $namaBarang,
                        'tahun_perolehan' => $tahun,
                        'triwulan' => $data['triwulan'] ?? 'TW I',
                        'jumlah_volume' => $totalJaringan,
                        'satuan' => $satuan,
                        'harga_satuan' => $hargaSatuanRata,
                        'jumlah_anggaran' => !empty($data['jumlah_anggaran']) ? (float) $data['jumlah_anggaran'] : $totalRealisasi,
                        'total_realisasi' => $totalRealisasi,
                        'biaya_administrasi_proyek' => 0,
                        'is_extracomtable' => false,
                        'spk_nomor' => $data['spk_nomor'] ?? null,
                        'spk_tanggal' => $data['spk_tanggal'] ?? null,
                        'surat_pesanan_nomor' => $data['surat_pesanan_nomor'] ?? null,
                        'surat_pesanan_tanggal' => $data['surat_pesanan_tanggal'] ?? null,
                        'kwitansi_nomor' => $data['kwitansi_nomor'] ?? null,
                        'kwitansi_tanggal' => $data['kwitansi_tanggal'] ?? null,
                        'faktur_nomor' => $data['faktur_nomor'] ?? null,
                        'faktur_tanggal' => $data['faktur_tanggal'] ?? null,
                        'sp2d_nomor' => $data['sp2d_nomor'] ?? null,
                        'sp2d_tanggal' => $data['sp2d_tanggal'] ?? null,
                        'bast_dokumen_nomor' => $data['bast_dokumen_nomor'] ?? null,
                        'bast_dokumen_tanggal' => $data['bast_dokumen_tanggal'] ?? null,
                        'alamat_barang' => $alamatStr,
                        'penyedia_nama' => $data['penyedia_nama'] ?? null,
                        'penyedia_pemilik' => $data['penyedia_pemilik'] ?? null,
                        'penyedia_rekening_nama' => $data['penyedia_rekening_nama'] ?? null,
                        'penyedia_rekening_nomor' => $data['penyedia_rekening_nomor'] ?? null,
                        'penyedia_alamat' => $data['penyedia_alamat'] ?? null,
                        'ppk_nama' => $data['ppk_nama'] ?? null,
                        'ppk_nip' => $data['ppk_nip'] ?? null,
                        'keterangan_tambahan' => $data['keterangan_tambahan'] ?? ($data['keterangan'] ?? null),
                        'spesifikasi_json' => $specJson,
                        'user_id' => auth()->id()
                    ]);

                    // Buat AstapRegister untuk setiap unit dalam jaringan_items
                    foreach ($data['jaringan_items'] as $itemIdx => $jItem) {
                        $itemQty = max(1, (int)($jItem['jaringan_jumlah'] ?? ($jItem['jaringan_jumlah_jaringan'] ?? 1)));
                        $rawKondisi = strtoupper(trim((string)($jItem['jaringan_kondisi'] ?? 'Baik')));
                        $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');

                        for ($q = 0; $q < $itemQty; $q++) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                            while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                                $runningRegNum++;
                                $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                                $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                            }

                            $qrPath = "/scan/{$nibar}";
                            \App\Models\AstapRegister::create([
                                'astap_id' => $astapItem->id,
                                'tahun_perolehan' => $tahun,
                                'no_register_int' => $runningRegNum,
                                'no_register' => $nibar,
                                'nibar' => $nibar,
                                'qr_code_path' => $qrPath,
                                'ruang_pemegang' => null,
                                'kondisi' => $kondisiStr,
                                'status' => 'Tersedia'
                            ]);
                        }
                    }

                    return $astapItem;
                });

                // Kirim Notifikasi Sistem ke Admin & Super Admin
                try {
                    \App\Services\NotificationService::sendToAdminAndMaster(
                        "Aset Jalan, Irigasi & Jaringan Baru ({$totalJaringan} {$satuan}): {$namaBarang}",
                        "{$totalJaringan} {$satuan} • " . $tahun,
                        'astap',
                        route('astap.index', ['astap_id' => $astap->id]) . '#tabel-astap'
                    );
                } catch (\Throwable $e) {
                    \Log::warning("Gagal kirim notif astap store jaringan: " . $e->getMessage());
                }

                session()->flash('success', 'Sebanyak ' . $totalJaringan . ' ' . $satuan . ' Jalan, Irigasi & Jaringan "' . $namaBarang . '" berhasil disimpan ke database SIMAT-RK.');
                return response()->json([
                    'success' => true,
                    'message' => 'Sebanyak ' . $totalJaringan . ' ' . $satuan . ' Jalan, Irigasi & Jaringan berhasil didaftarkan ke database SIMAT-RK!'
                ]);
            } elseif ($isKdp && $hasKdpItems) {
                $totalBangunan = 0;
                $totalLuas = 0;
                $totalPerencanaan = 0;
                $totalFisik = 0;
                $totalPengawasan = 0;
                $totalPip = 0;
                $allAlamat = [];

                foreach ($data['kdp_items'] as $kItem) {
                    $bCount = max(1, (int)($kItem['kdp_jumlah_bangunan'] ?? 1));
                    $totalBangunan += $bCount;
                    $totalLuas += (float)($kItem['kdp_luas_m2'] ?? 0);
                    $totalPerencanaan += (float)($kItem['kdp_nilai_perencanaan'] ?? 0);
                    $totalFisik += (float)($kItem['kdp_nilai_fisik'] ?? 0);
                    $totalPengawasan += (float)($kItem['kdp_nilai_pengawasan'] ?? 0);
                    $totalPip += (float)($kItem['kdp_nilai_ap'] ?? ($kItem['kdp_nilai_pip'] ?? 0));
                    if (!empty($kItem['kdp_alamat'])) $allAlamat[] = $kItem['kdp_alamat'];
                }

                $totalRealisasi = $totalPerencanaan + $totalFisik + $totalPengawasan + $totalPip;
                $hargaSatuanRata = $totalBangunan > 0 ? ($totalRealisasi / $totalBangunan) : $totalRealisasi;
                $tahun = $data['tahun_perolehan'] ?? ($data['tahun_anggaran'] ?? date('Y'));
                $firstItem = $data['kdp_items'][0] ?? [];

                if (!empty($firstItem['kdp_nama_barang'])) {
                    $namaBarang = $firstItem['kdp_nama_barang'];
                }

                $kode108Clean = '136000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($data['kdp_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['kdp_kode_barang']);
                } elseif (!empty($firstItem['kdp_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $firstItem['kdp_kode_barang']);
                }

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where(function($q) use ($jenisAstapId) {
                        if ($jenisAstapId) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $jenisAstapId));
                        }
                    })
                    ->max('no_register_int') ?? 0;
                $runningRegNum = (int) $maxRegInt;

                $satuan = $firstItem['kdp_satuan'] ?? 'Gedung';
                $specJson = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'luas_m2' => $totalLuas,
                    'progres_persen' => $firstItem['kdp_progres_persen'] ?? 0,
                    'bertingkat' => $firstItem['kdp_bertingkat'] ?? 'Bertingkat',
                    'beton' => $firstItem['kdp_beton'] ?? 'Beton',
                    'status_tanah' => $firstItem['kdp_status_tanah'] ?? 'Tanah Hak Pakai RSUD',
                    'kode_aset_tanah' => $firstItem['kdp_kode_aset_tanah'] ?? '1.3.1.01.01.02.013',
                    'is_baru' => $firstItem['kdp_is_baru'] ?? 'Baru',
                    'kapitalisasi_tahun_induk' => $firstItem['kdp_kapitalisasi_tahun_induk'] ?? null,
                    'kapitalisasi_nilai_induk' => $firstItem['kdp_kapitalisasi_nilai_induk'] ?? 0,
                    'kdp_jumlah_bangunan' => $totalBangunan,
                    'nilai_perencanaan' => $totalPerencanaan,
                    'nilai_fisik' => $totalFisik,
                    'nilai_pengawasan' => $totalPengawasan,
                    'nilai_pip' => $totalPip,
                    'kdp_items' => $data['kdp_items']
                ];
                $specJson = array_filter($specJson, fn($v) => !is_null($v) && $v !== '');

                $astap = \Illuminate\Support\Facades\DB::transaction(function() use (
                    $data, $jenisPengadaanId, $rekeningBelanjaId, $jenisAstapId, $namaBarang,
                    $tahun, $totalBangunan, $satuan, $hargaSatuanRata, $totalRealisasi,
                    $specJson, $allAlamat, $kode108Clean, &$runningRegNum
                ) {
                    $alamatStr = count($allAlamat) > 0 ? implode('; ', array_unique($allAlamat)) : ($data['alamat_barang'] ?? null);

                    $astapItem = \App\Models\Astap::create([
                        'jenis_pengadaan_id' => $jenisPengadaanId,
                        'rekening_belanja_id' => $rekeningBelanjaId,
                        'jenis_astap_id' => $jenisAstapId,
                        'nama_barang' => $namaBarang,
                        'tahun_perolehan' => $tahun,
                        'triwulan' => $data['triwulan'] ?? 'TW I',
                        'jumlah_volume' => $totalBangunan,
                        'satuan' => $satuan,
                        'harga_satuan' => $hargaSatuanRata,
                        'jumlah_anggaran' => !empty($data['jumlah_anggaran']) ? (float) $data['jumlah_anggaran'] : $totalRealisasi,
                        'total_realisasi' => $totalRealisasi,
                        'biaya_administrasi_proyek' => 0,
                        'is_extracomtable' => false,
                        'spk_nomor' => $data['spk_nomor'] ?? null,
                        'spk_tanggal' => $data['spk_tanggal'] ?? null,
                        'surat_pesanan_nomor' => $data['surat_pesanan_nomor'] ?? null,
                        'surat_pesanan_tanggal' => $data['surat_pesanan_tanggal'] ?? null,
                        'kwitansi_nomor' => $data['kwitansi_nomor'] ?? null,
                        'kwitansi_tanggal' => $data['kwitansi_tanggal'] ?? null,
                        'faktur_nomor' => $data['faktur_nomor'] ?? null,
                        'faktur_tanggal' => $data['faktur_tanggal'] ?? null,
                        'sp2d_nomor' => $data['sp2d_nomor'] ?? null,
                        'sp2d_tanggal' => $data['sp2d_tanggal'] ?? null,
                        'bast_dokumen_nomor' => $data['bast_dokumen_nomor'] ?? null,
                        'bast_dokumen_tanggal' => $data['bast_dokumen_tanggal'] ?? null,
                        'alamat_barang' => $alamatStr,
                        'penyedia_nama' => $data['penyedia_nama'] ?? null,
                        'penyedia_pemilik' => $data['penyedia_pemilik'] ?? null,
                        'penyedia_rekening_nama' => $data['penyedia_rekening_nama'] ?? null,
                        'penyedia_rekening_nomor' => $data['penyedia_rekening_nomor'] ?? null,
                        'penyedia_alamat' => $data['penyedia_alamat'] ?? null,
                        'ppk_nama' => $data['ppk_nama'] ?? null,
                        'ppk_nip' => $data['ppk_nip'] ?? null,
                        'keterangan_tambahan' => $data['keterangan_tambahan'] ?? ($data['keterangan'] ?? null),
                        'spesifikasi_json' => $specJson,
                        'user_id' => auth()->id()
                    ]);

                    // Buat AstapRegister untuk setiap unit dalam kdp_items
                    foreach ($data['kdp_items'] as $itemIdx => $kItem) {
                        $itemQty = max(1, (int)($kItem['kdp_jumlah_bangunan'] ?? 1));
                        $rawKondisi = strtoupper(trim((string)($kItem['kdp_kondisi'] ?? 'Baik')));
                        $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');

                        for ($q = 0; $q < $itemQty; $q++) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                            while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                                $runningRegNum++;
                                $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                                $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                            }

                            $qrPath = "/scan/{$nibar}";
                            \App\Models\AstapRegister::create([
                                'astap_id' => $astapItem->id,
                                'tahun_perolehan' => $tahun,
                                'no_register_int' => $runningRegNum,
                                'no_register' => $nibar,
                                'nibar' => $nibar,
                                'qr_code_path' => $qrPath,
                                'ruang_pemegang' => null,
                                'kondisi' => $kondisiStr,
                                'status' => 'Tersedia'
                            ]);
                        }
                    }

                    return $astapItem;
                });

                // Kirim Notifikasi Sistem ke Admin & Super Admin
                try {
                    \App\Services\NotificationService::sendToAdminAndMaster(
                        "Aset KDP Baru ({$totalBangunan} {$satuan}): {$namaBarang}",
                        "{$totalBangunan} {$satuan} • " . $tahun,
                        'astap',
                        route('astap.index', ['astap_id' => $astap->id]) . '#tabel-astap'
                    );
                } catch (\Throwable $e) {
                    \Log::warning("Gagal kirim notif astap store kdp: " . $e->getMessage());
                }

                session()->flash('success', 'Sebanyak ' . $totalBangunan . ' ' . $satuan . ' Konstruksi Dalam Pengerjaan "' . $namaBarang . '" berhasil disimpan ke database SIMAT-RK.');
                return response()->json([
                    'success' => true,
                    'message' => 'Sebanyak ' . $totalBangunan . ' ' . $satuan . ' Konstruksi Dalam Pengerjaan berhasil didaftarkan ke database SIMAT-RK!'
                ]);
            } elseif ($isAtb && $hasAtbItems) {
                // =========================================================================
                // KHUSUS ASET TIDAK BERWUJUD (ATB - 1.5.3) MULTI-ITEM REPEATER
                // =========================================================================
                $totalVolume = 0;
                $totalRealisasi = 0;
                $totalBiayaAdm = 0;
                $allJudul = [];
                $allPencipta = [];
                $allSpesifikasi = [];

                foreach ($data['atb_items'] as $aItem) {
                    $qty = max(1, (int)($aItem['atb_jumlah'] ?? 1));
                    $nilaiSatuan = (float)($aItem['atb_nilai_satuan'] ?? 0);
                    $biayaAdmItem = (float)($aItem['atb_administrasi_proyek'] ?? 0);

                    $totalVolume += $qty;
                    $totalRealisasi += ($qty * $nilaiSatuan) + $biayaAdmItem;
                    $totalBiayaAdm += $biayaAdmItem;

                    if (!empty($aItem['atb_judul_nama'])) $allJudul[] = $aItem['atb_judul_nama'];
                    if (!empty($aItem['atb_pencipta'])) $allPencipta[] = $aItem['atb_pencipta'];
                    if (!empty($aItem['atb_spesifikasi'])) $allSpesifikasi[] = $aItem['atb_spesifikasi'];
                }

                $firstItem = $data['atb_items'][0] ?? [];
                $satuan = $firstItem['atb_satuan'] ?? 'Lisensi';
                $hargaSatuanRata = $totalVolume > 0 ? ($totalRealisasi / $totalVolume) : 0;
                $tahun = $data['tahun_perolehan'] ?? ($data['tahun_anggaran'] ?? date('Y'));
                $isExtracom = !empty($data['is_extracomtable']);

                if (!empty($firstItem['atb_nama_barang'])) {
                    $namaBarang = $firstItem['atb_nama_barang'];
                }

                $kode108Submitted = $data['atb_kode_barang'] ?? ($firstItem['atb_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null)));
                $kode108Clean = '153000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($kode108Submitted)) {
                    $kode108Clean = str_replace('.', '', $kode108Submitted);
                }

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where(function($q) use ($jenisAstapId) {
                        if ($jenisAstapId) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $jenisAstapId));
                        }
                    })
                    ->max('no_register_int') ?? 0;
                $runningRegNum = (int) $maxRegInt;

                $ruangFirst = $firstItem['atb_ruang_pemegang'] ?? ($data['ruang_pemegang_atb'] ?? ($data['ruang_pemegang'] ?? null));

                $cleanedAtb = array_map(function($item) {
                    return array_filter($item, fn($v) => !is_null($v) && $v !== '' && $v !== false);
                }, $data['atb_items']);

                $specJson = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'atb_judul' => count($allJudul) > 0 ? implode(', ', array_unique($allJudul)) : ($firstItem['atb_judul_nama'] ?? null),
                    'atb_pencipta' => count($allPencipta) > 0 ? implode(', ', array_unique($allPencipta)) : ($firstItem['atb_pencipta'] ?? null),
                    'atb_spesifikasi' => count($allSpesifikasi) > 0 ? implode('; ', array_unique($allSpesifikasi)) : ($firstItem['atb_spesifikasi'] ?? null),
                    'atb_nama_barang' => $namaBarang,
                    'atb_kode_barang' => $kode108Submitted,
                    'ruang_pemegang' => $ruangFirst,
                    'penyedia_telepon' => $data['penyedia_telepon'] ?? null,
                    'atb_items' => array_values($cleanedAtb)
                ];
                $specJson = array_filter($specJson, fn($v) => !is_null($v) && $v !== '');

                $astap = \Illuminate\Support\Facades\DB::transaction(function() use (
                    $data, $jenisPengadaanId, $rekeningBelanjaId, $jenisAstapId, $namaBarang,
                    $tahun, $totalVolume, $satuan, $hargaSatuanRata, $totalRealisasi, $totalBiayaAdm,
                    $isExtracom, $specJson, $kode108Clean, &$runningRegNum
                ) {
                    $astapItem = \App\Models\Astap::create([
                        'jenis_pengadaan_id' => $jenisPengadaanId,
                        'rekening_belanja_id' => $rekeningBelanjaId,
                        'jenis_astap_id' => $jenisAstapId,
                        'nama_barang' => $namaBarang,
                        'tahun_perolehan' => $tahun,
                        'triwulan' => $data['triwulan'] ?? 'TW I',
                        'jumlah_volume' => $totalVolume,
                        'satuan' => $satuan,
                        'harga_satuan' => $hargaSatuanRata,
                        'jumlah_anggaran' => !empty($data['jumlah_anggaran']) ? (float) $data['jumlah_anggaran'] : $totalRealisasi,
                        'total_realisasi' => $totalRealisasi,
                        'biaya_administrasi_proyek' => $totalBiayaAdm,
                        'is_extracomtable' => $isExtracom,
                        'spk_nomor' => $data['spk_nomor'] ?? null,
                        'spk_tanggal' => $data['spk_tanggal'] ?? null,
                        'surat_pesanan_nomor' => $data['surat_pesanan_nomor'] ?? null,
                        'surat_pesanan_tanggal' => $data['surat_pesanan_tanggal'] ?? null,
                        'kwitansi_nomor' => $data['kwitansi_nomor'] ?? null,
                        'kwitansi_tanggal' => $data['kwitansi_tanggal'] ?? null,
                        'faktur_nomor' => $data['faktur_nomor'] ?? null,
                        'faktur_tanggal' => $data['faktur_tanggal'] ?? null,
                        'sp2d_nomor' => $data['sp2d_nomor'] ?? null,
                        'sp2d_tanggal' => $data['sp2d_tanggal'] ?? null,
                        'bast_dokumen_nomor' => $data['bast_dokumen_nomor'] ?? null,
                        'bast_dokumen_tanggal' => $data['bast_dokumen_tanggal'] ?? null,
                        'alamat_barang' => $data['alamat_barang'] ?? null,
                        'penyedia_nama' => $data['penyedia_nama'] ?? null,
                        'penyedia_pemilik' => $data['penyedia_pemilik'] ?? null,
                        'penyedia_rekening_nama' => $data['penyedia_rekening_nama'] ?? null,
                        'penyedia_rekening_nomor' => $data['penyedia_rekening_nomor'] ?? null,
                        'penyedia_alamat' => $data['penyedia_alamat'] ?? null,
                        'ppk_nama' => $data['ppk_nama'] ?? null,
                        'ppk_nip' => $data['ppk_nip'] ?? null,
                        'keterangan_tambahan' => $data['keterangan_tambahan'] ?? ($data['keterangan'] ?? null),
                        'spesifikasi_json' => $specJson,
                        'user_id' => auth()->id()
                    ]);

                    // Buat AstapRegister untuk setiap unit dalam atb_items
                    foreach ($data['atb_items'] as $itemIdx => $aItem) {
                        $itemQty = max(1, (int)($aItem['atb_jumlah'] ?? 1));
                        $rawKondisi = strtoupper(trim((string)($aItem['atb_kondisi'] ?? 'Baik')));
                        $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK' || $rawKondisi === 'RR' || $rawKondisi === 'RUSAK RINGAN') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');
                        $ruang = $aItem['atb_ruang_pemegang'] ?? ($data['ruang_pemegang_atb'] ?? ($data['ruang_pemegang'] ?? null));

                        for ($q = 0; $q < $itemQty; $q++) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                            while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                                $runningRegNum++;
                                $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                                $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                            }

                            $qrPath = "/scan/{$nibar}";
                            \App\Models\AstapRegister::create([
                                'astap_id' => $astapItem->id,
                                'tahun_perolehan' => $tahun,
                                'no_register_int' => $runningRegNum,
                                'no_register' => $nibar,
                                'nibar' => $nibar,
                                'qr_code_path' => $qrPath,
                                'ruang_pemegang' => $ruang,
                                'kondisi' => $kondisiStr,
                                'status' => 'Tersedia'
                            ]);
                        }
                    }

                    return $astapItem;
                });

                // Kirim Notifikasi Sistem ke Admin & Super Admin
                try {
                    \App\Services\NotificationService::sendToAdminAndMaster(
                        "Aset Tidak Berwujud Baru ({$totalVolume} {$satuan}): {$namaBarang}",
                        "{$totalVolume} {$satuan} • " . $tahun,
                        'astap',
                        route('astap.index', ['astap_id' => $astap->id]) . '#tabel-astap'
                    );
                } catch (\Throwable $e) {
                    \Log::warning("Gagal kirim notif astap store atb: " . $e->getMessage());
                }

                session()->flash('success', 'Sebanyak ' . $totalVolume . ' ' . $satuan . ' Aset Tidak Berwujud "' . $namaBarang . '" berhasil disimpan ke database SIMAT-RK.');
                return response()->json([
                    'success' => true,
                    'message' => 'Sebanyak ' . $totalVolume . ' ' . $satuan . ' Aset Tidak Berwujud berhasil didaftarkan ke database SIMAT-RK!'
                ]);
            }

            // =========================================================================
            // DEFAULT / JENIS ASET LAINNYA
            // =========================================================================
            $extracted = $extractAstapPayload($data, $jenisPrefix, $jenisAstapRecord);

            $astap = \App\Models\Astap::create([
                'jenis_pengadaan_id' => $jenisPengadaanId,
                'rekening_belanja_id' => $rekeningBelanjaId,
                'jenis_astap_id' => $jenisAstapId,
                'nama_barang' => $namaBarang,
                'tahun_perolehan' => $data['tahun_perolehan'] ?? ($data['tahun_anggaran'] ?? date('Y')),
                'triwulan' => $data['triwulan'] ?? 'TW I',
                'jumlah_volume' => $extracted['volume'],
                'satuan' => $extracted['satuan'],
                'harga_satuan' => $extracted['harga_satuan'],
                'jumlah_anggaran' => !empty($data['jumlah_anggaran']) ? (float) $data['jumlah_anggaran'] : $extracted['total_realisasi'],
                'total_realisasi' => $extracted['total_realisasi'],
                'biaya_administrasi_proyek' => $extracted['biaya_administrasi_proyek'],
                'is_extracomtable' => $extracted['is_extracomtable'],
                'spk_nomor' => $data['spk_nomor'] ?? null,
                'spk_tanggal' => $data['spk_tanggal'] ?? null,
                'surat_pesanan_nomor' => $data['surat_pesanan_nomor'] ?? null,
                'surat_pesanan_tanggal' => $data['surat_pesanan_tanggal'] ?? null,
                'kwitansi_nomor' => $data['kwitansi_nomor'] ?? null,
                'kwitansi_tanggal' => $data['kwitansi_tanggal'] ?? null,
                'faktur_nomor' => $data['faktur_nomor'] ?? null,
                'faktur_tanggal' => $data['faktur_tanggal'] ?? null,
                'sp2d_nomor' => $data['sp2d_nomor'] ?? null,
                'sp2d_tanggal' => $data['sp2d_tanggal'] ?? null,
                'bast_dokumen_nomor' => $data['bast_dokumen_nomor'] ?? null,
                'bast_dokumen_tanggal' => $data['bast_dokumen_tanggal'] ?? null,
                'alamat_barang' => $data['alamat_barang'] ?? null,
                'penyedia_nama' => $data['penyedia_nama'] ?? null,
                'penyedia_pemilik' => $data['penyedia_pemilik'] ?? null,
                'penyedia_rekening_nama' => $data['penyedia_rekening_nama'] ?? null,
                'penyedia_rekening_nomor' => $data['penyedia_rekening_nomor'] ?? null,
                'penyedia_alamat' => $data['penyedia_alamat'] ?? null,
                'ppk_nama' => $data['ppk_nama'] ?? null,
                'ppk_nip' => $data['ppk_nip'] ?? null,
                'keterangan_tambahan' => $data['keterangan_tambahan'] ?? ($data['keterangan'] ?? null),
                'spesifikasi_json' => $extracted['spesifikasi_json'],
                'user_id' => auth()->id()
            ]);

            $vol = $extracted['volume'];
            $kode108Clean = str_replace('.', '', $astap->kode_108 ?: '132000000000');
            $tahun = $astap->tahun_perolehan;

            // Cari nomor register terakhir untuk kode 108 + tahun yang sama di SELURUH ASTAP
            $maxRegInt = \App\Models\AstapRegister::whereHas('astap', function($q) use ($astap) {
                $q->where('jenis_astap_id', $astap->jenis_astap_id)
                  ->where('tahun_perolehan', $astap->tahun_perolehan);
            })->max('no_register_int') ?? 0;

            $startFrom = $maxRegInt + 1;
            $ruangSingle = $data['ruang_pemegang'] ?? ($data['ruang_pemegang_mesin'] ?? ($data['ruang_pemegang_lainnya'] ?? ($data['ruang_pemegang_atb'] ?? null)));
            $rawKondisi = strtoupper(trim((string)($data['kondisi'] ?? ($data['mesin_kondisi'] ?? ($data['gedung_kondisi'] ?? ($data['tanah_kondisi'] ?? ($data['jaringan_kondisi'] ?? ($data['lainnya_kondisi'] ?? ($data['atb_kondisi'] ?? ($data['kdp_kondisi'] ?? 'Baik'))))))))));
            $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK' || $rawKondisi === 'RR' || $rawKondisi === 'RUSAK RINGAN') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');

            for ($i = 0; $i < $vol; $i++) {
                $regNum = $startFrom + $i;
                $noRegStr = str_pad($regNum, 7, '0', STR_PAD_LEFT);
                $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                $qrPath = "/scan/{$nibar}";
                \App\Models\AstapRegister::create([
                    'astap_id' => $astap->id,
                    'tahun_perolehan' => $tahun,
                    'no_register_int' => $regNum,
                    'no_register' => $nibar,
                    'nibar' => $nibar,
                    'qr_code_path' => $qrPath,
                    'ruang_pemegang' => $ruangSingle,
                    'kondisi' => $kondisiStr,
                    'status' => 'Tersedia'
                ]);
            }

            // Kirim Notifikasi Sistem ke Admin & Super Admin (Format Singkat & Rapi)
            try {
                \App\Services\NotificationService::sendToAdminAndMaster(
                    "Aset Baru: {$astap->nama_barang}",
                    "{$vol} {$extracted['satuan']} • " . ($astap->tahun_perolehan ?: date('Y')),
                    'astap',
                    route('astap.index', ['astap_id' => $astap->id]) . '#tabel-astap'
                );
            } catch (\Throwable $e) {
                \Log::warning("Gagal kirim notif astap store: " . $e->getMessage());
            }

            session()->flash('success', 'Data ASTAP "' . ($astap->nama_barang ?? 'Aset Tetap') . '" berhasil ditambahkan.');
            return response()->json(['success' => true, 'message' => 'Data ASTAP berhasil disimpan ke database SIMAT-RK!']);
    }

    /**
     * API: Cek atau ambil pagu anggaran sub rincian objek
     */
    public function checkSubRincianAnggaran(Request $request)
    {
            $subRincianKode = $request->input('sub_rincian_kode');
            $tahun = (int) $request->input('tahun', date('Y'));
            $triwulan = $request->input('triwulan', 'TW I');
            $isExtracom = filter_var($request->input('is_extracomtable', false), FILTER_VALIDATE_BOOLEAN);

            if (empty($subRincianKode) || empty($tahun)) {
                return response()->json(['found' => false]);
            }

            // Normalisasi variasi triwulan (TW I / TW1 / dsb)
            $twVariants = match($triwulan) {
                'TW I', 'TW1' => ['TW I', 'TW1', 'TW 1', 'Triwulan I'],
                'TW II', 'TW2' => ['TW II', 'TW2', 'TW 2', 'Triwulan II'],
                'TW III', 'TW3' => ['TW III', 'TW3', 'TW 3', 'Triwulan III'],
                'TW IV', 'TW4' => ['TW IV', 'TW4', 'TW 4', 'Triwulan IV'],
                default => [$triwulan]
            };

            $existing = \App\Models\Astap::where(function($q) use ($subRincianKode) {
                    $q->whereHas('jenisAstap', function($jq) use ($subRincianKode) {
                        $jq->where('sub_rincian_objek', $subRincianKode)
                           ->orWhere('sub_rincian_objek', 'LIKE', $subRincianKode . '%');
                    })->orWhere('kode_108', 'LIKE', $subRincianKode . '%');
                })
                ->where('tahun_perolehan', $tahun)
                ->where(function($eq) use ($isExtracom) {
                    if ($isExtracom) {
                        $eq->where('is_extracomtable', true);
                    } else {
                        $eq->where('is_extracomtable', false)->orWhereNull('is_extracomtable');
                    }
                })
                ->where(function($tq) use ($twVariants) {
                    $tq->whereIn('triwulan', $twVariants);
                    foreach ($twVariants as $tv) {
                        $tq->orWhereJsonContains('spesifikasi_json->triwulan', $tv);
                    }
                })
                ->whereNotNull('jumlah_anggaran')
                ->where('jumlah_anggaran', '>', 0)
                ->orderBy('id', 'desc')
                ->first();

            if ($existing) {
                $excludeId = $request->input('exclude_id');
                $sumQuery = \App\Models\Astap::where('tahun_perolehan', $tahun)
                    ->where(function($eq) use ($isExtracom) {
                        if ($isExtracom) {
                            $eq->where('is_extracomtable', true);
                        } else {
                            $eq->where('is_extracomtable', false)->orWhereNull('is_extracomtable');
                        }
                    })
                    ->where(function($tq) use ($twVariants) {
                        $tq->whereIn('triwulan', $twVariants);
                        foreach ($twVariants as $tv) {
                            $tq->orWhereJsonContains('spesifikasi_json->triwulan', $tv);
                        }
                    })
                    ->where(function($q) use ($subRincianKode) {
                        $q->whereHas('jenisAstap', fn($jq) => $jq->where('sub_rincian_objek', $subRincianKode))
                          ->orWhere('kode_108', 'LIKE', $subRincianKode . '%');
                    });

                if (!empty($excludeId)) {
                    $sumQuery->where('id', '!=', $excludeId);
                }

                $sumRealisasi = $sumQuery->sum('total_realisasi');
                $kategoriLabel = $isExtracom ? 'Ekstrakomtabel' : 'Aset Reguler';

                return response()->json([
                    'found' => true,
                    'is_extracomtable' => $isExtracom,
                    'jumlah_anggaran' => (float) $existing->jumlah_anggaran,
                    'total_realisasi_existing' => (float) $sumRealisasi,
                    'message' => "Pagu anggaran ({$kategoriLabel}) ditemukan untuk {$triwulan} {$tahun}"
                ]);
            }

            return response()->json(['found' => false]);
    }

    /**
     * API: Cek duplikat kode 108 + tahun
     */
    public function checkDuplicate(Request $request)
    {
            $kode108 = $request->input('kode_108');
            $tahun = $request->input('tahun');

            if (empty($kode108) || empty($tahun)) {
                return response()->json(['exists' => false]);
            }

            $jenisAstap = \App\Models\JenisAstap::where('sub_sub_rincian_objek', $kode108)->first();
            if (!$jenisAstap) {
                return response()->json(['exists' => false]);
            }

            $existingAstaps = \App\Models\Astap::where('jenis_astap_id', $jenisAstap->id)
                ->where('tahun_perolehan', $tahun)
                ->get();

            if ($existingAstaps->isEmpty()) {
                return response()->json(['exists' => false]);
            }

            $totalUnit = \App\Models\AstapRegister::whereIn('astap_id', $existingAstaps->pluck('id'))
                ->count();

            $maxReg = \App\Models\AstapRegister::whereIn('astap_id', $existingAstaps->pluck('id'))
                ->max('no_register_int') ?? 0;

            return response()->json([
                'exists' => true,
                'nama_barang' => $existingAstaps->first()->nama_barang,
                'total_unit' => $totalUnit,
                'nibar_terakhir' => $maxReg,
                'nibar_selanjutnya' => $maxReg + 1,
                'jumlah_astap' => $existingAstaps->count()
            ]);
    }

    /**
     * Update Data ASTAP
     */
    public function update(Request $request, $id)
    {
            $astap = \App\Models\Astap::find($id);
            if (!$astap) {
                return response()->json(['success' => false, 'message' => 'Data ASTAP tidak ditemukan.'], 404);
            }

            // Proteksi Integritas Tutup Buku (Periode Terkunci)
            if ($astap->isTutupBuku()) {
                $twInt = \App\Models\PeriodeTutupBuku::parseTriwulan($astap->triwulan);
                $tahunAset = (int) ($astap->tahun_perolehan ?: date('Y'));
                $lockInfo = \App\Models\PeriodeTutupBuku::getLockInfo($tahunAset, $twInt);
                $barNo = $lockInfo?->nomor_bar_bpkad ?: 'Tutup Buku Tahunan (Audited)';
                return response()->json([
                    'success' => false,
                    'message' => "Data ASTAP \"{$astap->nama_barang}\" tidak dapat diubah karena periode T.A. {$tahunAset} telah resmi DITUTUP BUKU ({$barNo}). Gunakan mekanisme Reklasifikasi untuk penyesuaian aset yang telah ditutup buku."
                ], 422);
            }

            // Proteksi Integritas Aset Mutasi Keluar OPD
            $activeRegsCount = $astap->registers ? $astap->registers->where('is_deleted', 0)->where('status', '!=', 'Mutasi Keluar OPD')->count() : 0;
            $mutatedRegsCount = $astap->registers ? $astap->registers->where('status', 'Mutasi Keluar OPD')->count() : 0;
            $isFullMutasiKeluar = ($astap->jenis_reklas === 'MUTASI_EKSTERNAL') || ($mutatedRegsCount > 0 && $activeRegsCount === 0);

            if ($isFullMutasiKeluar) {
                $opdTujuan = $astap->mutasiEksternals()->where('tipe', 'keluar')->first()?->opd_tujuan ?: 'SKPD / OPD Luar';
                return response()->json([
                    'success' => false,
                    'message' => "Data ASTAP \"{$astap->nama_barang}\" tidak dapat diubah karena telah 100% dimutasi keluar ke {$opdTujuan}. Jika terjadi kekeliruan atau mutasi dibatalkan, silakan lakukan pembatalan mutasi di menu Mutasi Eksternal terlebih dahulu."
                ], 422);
            }

            $isFullHibahKeluar = ($astap->jenis_reklas === 'HIBAH_KELUAR') || ($astap->registers && $astap->registers->where('status', 'Dihibahkan')->count() > 0 && $astap->registers->where('status', '!=', 'Dihibahkan')->where('is_deleted', 0)->count() === 0);
            if ($isFullHibahKeluar) {
                return response()->json([
                    'success' => false,
                    'message' => "Data ASTAP \"{$astap->nama_barang}\" tidak dapat diubah karena telah resmi dihibahkan keluar dari RSUD."
                ], 422);
            }

            // Validasi Volume Minimum untuk Kasus Mutasi Keluar Parsial
            $newVolume = max(1, (int) ($request->input('jumlah_volume') ?? 1));
            if ($mutatedRegsCount > 0 && $newVolume < $mutatedRegsCount) {
                return response()->json([
                    'success' => false,
                    'message' => "Jumlah volume tidak boleh kurang dari {$mutatedRegsCount} unit, karena terdapat {$mutatedRegsCount} unit register yang telah resmi dimutasi keluar ke OPD lain."
                ], 422);
            }

            \Illuminate\Support\Facades\DB::beginTransaction();
            try {
                $data = $request->all();
            $isExtracom = !empty($data['is_extracomtable']);
            $hasMesinItems = !empty($data['mesin_items']) && is_array($data['mesin_items']) && count($data['mesin_items']) > 0;
            if ($isExtracom && !$hasMesinItems) {
                $data['mesin_items'] = [
                    [
                        'mesin_nama_barang' => $data['mesin_nama_barang'] ?? ($astap->nama_barang ?? 'Barang Ekstrakomtabel'),
                        'mesin_kode_barang' => $data['mesin_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? '')),
                        'mesin_merk' => $data['mesin_merk'] ?? '',
                        'mesin_type' => $data['mesin_type'] ?? '',
                        'mesin_ukuran' => $data['mesin_ukuran'] ?? '',
                        'mesin_bahan' => $data['mesin_bahan'] ?? '',
                        'mesin_kondisi' => $data['mesin_kondisi'] ?? 'Baik',
                        'mesin_jumlah_barang' => max(1, (int)($data['mesin_jumlah_barang'] ?? ($data['jumlah_volume'] ?? 1))),
                        'mesin_satuan' => $data['mesin_satuan'] ?? ($data['satuan'] ?? 'Unit'),
                        'mesin_nilai_satuan' => (float)($data['mesin_nilai_satuan'] ?? ($data['harga_satuan'] ?? 0)),
                        'mesin_administrasi_proyek' => (float)($data['mesin_administrasi_proyek'] ?? ($data['biaya_administrasi_proyek'] ?? 0)),
                        'ruang_pemegang' => $data['ruang_pemegang'] ?? ($data['ruang_pemegang_mesin'] ?? null)
                    ]
                ];
                $hasMesinItems = true;
            }
            $firstMesinItem = (!empty($data['mesin_items']) && is_array($data['mesin_items'])) ? ($data['mesin_items'][0] ?? []) : [];

            // Dapatkan Kode 108 Sub-Sub Rincian berdasarkan jenis aset yang dipilih
            $jenisPrefix = substr($data['jenis_aset_kode'] ?? ($data['sub_rincian_kode'] ?? ''), 0, 5);
            $kode108Submitted = match(true) {
                $isExtracom => $data['mesin_kode_barang'] ?? ($firstMesinItem['mesin_kode_barang'] ?? ($data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null))),
                $jenisPrefix === '1.3.1' => $data['tanah_kode_barang'] ?? ($data['tanah_items'][0]['tanah_kode_barang'] ?? null),
                $jenisPrefix === '1.3.2' => $data['mesin_kode_barang'] ?? ($data['mesin_items'][0]['mesin_kode_barang'] ?? null),
                $jenisPrefix === '1.3.3' => $data['gedung_kode_barang'] ?? ($data['gedung_items'][0]['gedung_kode_barang'] ?? null),
                $jenisPrefix === '1.3.4' => $data['jaringan_kode_barang'] ?? ($data['jaringan_items'][0]['jaringan_kode_barang'] ?? null),
                $jenisPrefix === '1.3.5' => $data['lainnya_kode_barang'] ?? null,
                $jenisPrefix === '1.5.3' => $data['atb_kode_barang'] ?? null,
                $jenisPrefix === '1.3.6' => $data['kdp_kode_barang'] ?? null,
                default => null
            };

            if (empty($kode108Submitted)) {
                $kode108Submitted = $data['sub_rincian_kode'] ?? ($data['jenis_aset_kode'] ?? null);
            }

            $jenisAstapRecord = null;
            if ($kode108Submitted) {
                $jenisAstapRecord = \App\Models\JenisAstap::where('sub_sub_rincian_objek', $kode108Submitted)->first();
            }
            if (!$jenisAstapRecord && !empty($data['sub_rincian_kode'])) {
                $jenisAstapRecord = \App\Models\JenisAstap::where('sub_rincian_objek', $data['sub_rincian_kode'])->first()
                    ?? \App\Models\JenisAstap::where('jenis', substr($data['sub_rincian_kode'], 0, 5))->first();
            }
            if ($jenisAstapRecord) {
                $astap->jenis_astap_id = $jenisAstapRecord->id;
            }

            $jenisPengadaanId = $data['jenis_pengadaan_id'] ?? null;
            if (!$jenisPengadaanId && !empty($data['sub_kegiatan_kode'])) {
                $jenisPengadaanId = \App\Models\JenisPengadaan::where('sub_kegiatan_kode', 'LIKE', '%'.$data['sub_kegiatan_kode'].'%')->value('id');
            }
            if ($jenisPengadaanId) $astap->jenis_pengadaan_id = $jenisPengadaanId;

            if (!empty($data['kode_rek'])) {
                $rekeningBelanjaId = \App\Models\RekeningBelanja::where('kode_rek', $data['kode_rek'])->value('id');
                if ($rekeningBelanjaId) $astap->rekening_belanja_id = $rekeningBelanjaId;
            }

            $isTanah = ($jenisPrefix === '1.3.1' || str_starts_with($jenisPrefix, '1.3.1') || str_starts_with($kode108Submitted ?? '', '1.3.1') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.1')));
            $isMesin = ($jenisPrefix === '1.3.2' || str_starts_with($jenisPrefix, '1.3.2') || str_starts_with($kode108Submitted ?? '', '1.3.2') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.2')));
            $isGedung = ($jenisPrefix === '1.3.3' || str_starts_with($jenisPrefix, '1.3.3') || str_starts_with($kode108Submitted ?? '', '1.3.3') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.3')));
            $isJaringan = ($jenisPrefix === '1.3.4' || str_starts_with($jenisPrefix, '1.3.4') || str_starts_with($kode108Submitted ?? '', '1.3.4') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.4')));
            $isAsetLainnya = ($jenisPrefix === '1.3.5' || str_starts_with($jenisPrefix, '1.3.5') || str_starts_with($kode108Submitted ?? '', '1.3.5') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.5')));
            $isKdp = ($jenisPrefix === '1.3.6' || str_starts_with($jenisPrefix, '1.3.6') || str_starts_with($kode108Submitted ?? '', '1.3.6') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.6')));
            $isAtb = ($jenisPrefix === '1.5.3' || str_starts_with($jenisPrefix, '1.5.3') || str_starts_with($kode108Submitted ?? '', '1.5.3') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.5.3')));

            $hasTanahItems = !empty($data['tanah_items']) && is_array($data['tanah_items']) && count($data['tanah_items']) > 0;
            $hasMesinItems = !empty($data['mesin_items']) && is_array($data['mesin_items']) && count($data['mesin_items']) > 0;
            $hasGedungItems = !empty($data['gedung_items']) && is_array($data['gedung_items']) && count($data['gedung_items']) > 0;
            $hasJaringanItems = !empty($data['jaringan_items']) && is_array($data['jaringan_items']) && count($data['jaringan_items']) > 0;
            $hasLainnyaItems = !empty($data['lainnya_items']) && is_array($data['lainnya_items']) && count($data['lainnya_items']) > 0;
            $hasKdpItems = !empty($data['kdp_items']) && is_array($data['kdp_items']) && count($data['kdp_items']) > 0;
            $hasAtbItems = !empty($data['atb_items']) && is_array($data['atb_items']) && count($data['atb_items']) > 0;

            // =========================================================================
            // VALIDASI BATAS KAPITALISASI BMD (RP 300.000)
            // =========================================================================
            if ($isExtracom) {
                if ($hasMesinItems) {
                    foreach ($data['mesin_items'] as $idx => $it) {
                        $ns = (float)($it['mesin_nilai_satuan'] ?? 0);
                        if ($ns <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan barang Ekstrakomtabel item #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                        if ($ns > 300000) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan barang Ekstrakomtabel item #'.($idx+1).' tidak boleh lebih dari Rp 300.000! (Ditemukan: Rp '.number_format($ns, 0, ',', '.').')'
                            ], 422);
                        }
                    }
                }
            } else {
                if ($isMesin && $hasMesinItems) {
                    foreach ($data['mesin_items'] as $idx => $it) {
                        $ns = (float)($it['mesin_nilai_satuan'] ?? 0);
                        if ($ns <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan Peralatan & Mesin item #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                        if ($ns <= 300000) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan Peralatan & Mesin (Reguler) item #'.($idx+1).' wajib lebih dari Rp 300.000! (Barang ≤ Rp 300.000 harus dicatat sebagai Ekstrakomtabel)'
                            ], 422);
                        }
                    }
                }
                if ($isAsetLainnya && $hasLainnyaItems) {
                    foreach ($data['lainnya_items'] as $idx => $it) {
                        $ns = (float)($it['lainnya_nilai_satuan'] ?? 0);
                        if ($ns <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan Aset Tetap Lainnya item #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                        if ($ns <= 300000) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan Aset Tetap Lainnya item #'.($idx+1).' wajib lebih dari Rp 300.000!'
                            ], 422);
                        }
                    }
                }
                if ($isAtb && $hasAtbItems) {
                    foreach ($data['atb_items'] as $idx => $it) {
                        $ns = (float)($it['atb_nilai_satuan'] ?? 0);
                        if ($ns <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Nilai satuan Aset Tidak Berwujud (ATB) item #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                    }
                }
                if ($isTanah && $hasTanahItems) {
                    foreach ($data['tanah_items'] as $idx => $it) {
                        $sub = (float)($it['tanah_nilai_perencanaan'] ?? 0) + (float)($it['tanah_nilai_fisik'] ?? 0) + (float)($it['tanah_nilai_pengawasan'] ?? 0);
                        if ($sub <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Subtotal nilai perolehan bidang tanah #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                    }
                }
                if ($isGedung && $hasGedungItems) {
                    foreach ($data['gedung_items'] as $idx => $it) {
                        $sub = (float)($it['gedung_nilai_perencanaan'] ?? 0) + (float)($it['gedung_nilai_fisik'] ?? 0) + (float)($it['gedung_nilai_pengawasan'] ?? 0) + (float)($it['gedung_nilai_ap'] ?? ($it['gedung_nilai_pip'] ?? 0));
                        if ($sub <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Subtotal nilai perolehan gedung & bangunan #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                    }
                }
                if ($isJaringan && $hasJaringanItems) {
                    foreach ($data['jaringan_items'] as $idx => $it) {
                        $sub = (float)($it['jaringan_nilai_perencanaan'] ?? 0) + (float)($it['jaringan_nilai_fisik'] ?? 0) + (float)($it['jaringan_nilai_pengawasan'] ?? 0) + (float)($it['jaringan_nilai_ap'] ?? ($it['jaringan_nilai_pip'] ?? 0));
                        if ($sub <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Subtotal nilai perolehan jaringan/irigasi #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                    }
                }
                if ($isKdp && $hasKdpItems) {
                    foreach ($data['kdp_items'] as $idx => $it) {
                        $sub = (float)($it['kdp_nilai_perencanaan'] ?? 0) + (float)($it['kdp_nilai_fisik'] ?? 0) + (float)($it['kdp_nilai_pengawasan'] ?? 0) + (float)($it['kdp_nilai_ap'] ?? ($it['kdp_nilai_pip'] ?? 0));
                        if ($sub <= 0) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Subtotal nilai perolehan KDP #'.($idx+1).' wajib diisi dan lebih dari Rp 0!'
                            ], 422);
                        }
                    }
                }
            }

            $extractAstapPayload = function($d, $prefix) {
                $vol = (int) match(true) {
                    $prefix === '1.3.1' => $d['tanah_jumlah_bidang'] ?? ($d['jumlah_volume'] ?? 1),
                    $prefix === '1.3.2' => $d['mesin_jumlah_barang'] ?? ($d['jumlah_volume'] ?? 1),
                    $prefix === '1.3.3' => $d['gedung_jumlah_bangunan'] ?? ($d['jumlah_volume'] ?? 1),
                    $prefix === '1.3.4' => $d['jaringan_jumlah'] ?? ($d['jumlah_volume'] ?? 1),
                    $prefix === '1.3.5' => $d['lainnya_jumlah_barang'] ?? ($d['jumlah_volume'] ?? 1),
                    $prefix === '1.5.3' => $d['atb_jumlah'] ?? ($d['jumlah_volume'] ?? 1),
                    $prefix === '1.3.6' => $d['kdp_jumlah_bangunan'] ?? ($d['jumlah_volume'] ?? 1),
                    default => $d['jumlah_volume'] ?? 1
                };

                $sat = match(true) {
                    $prefix === '1.3.1' => 'Bidang',
                    $prefix === '1.3.2' => $d['mesin_satuan'] ?? ($d['satuan'] ?? 'Unit'),
                    $prefix === '1.3.3' => $d['gedung_satuan'] ?? ($d['satuan'] ?? 'Gedung'),
                    $prefix === '1.3.4' => $d['jaringan_satuan'] ?? ($d['satuan'] ?? 'Paket'),
                    $prefix === '1.3.5' => $d['lainnya_satuan'] ?? ($d['satuan'] ?? 'Eksemplar'),
                    $prefix === '1.5.3' => $d['atb_satuan'] ?? ($d['satuan'] ?? 'Lisensi'),
                    $prefix === '1.3.6' => $d['kdp_satuan'] ?? ($d['satuan'] ?? 'Gedung'),
                    default => $d['satuan'] ?? 'Unit'
                };

                $totReal = (float) ($d['jumlah_realisasi'] ?? ($d['tanah_nilai_fisik'] ?? ($d['gedung_nilai_fisik'] ?? ($d['jaringan_nilai_fisik'] ?? ($d['kdp_nilai_fisik'] ?? ($d['total_realisasi'] ?? 0))))));
                
                if ($prefix === '1.5.3' && (!empty($d['atb_items']) || !empty($d['atb_nilai_satuan']))) {
                    if (!empty($d['atb_items']) && is_array($d['atb_items'])) {
                        $atbSum = 0;
                        foreach ($d['atb_items'] as $ai) {
                            $atbSum += (max(1, (int)($ai['atb_jumlah'] ?? 1)) * (float)($ai['atb_nilai_satuan'] ?? 0)) + (float)($ai['atb_administrasi_proyek'] ?? 0);
                        }
                        if ($atbSum > 0) $totReal = $atbSum;
                    } elseif ($totReal <= 0) {
                        $totReal = ((int)($d['atb_jumlah'] ?? 1) * (float)($d['atb_nilai_satuan'] ?? 0)) + (float)($d['atb_administrasi_proyek'] ?? 0);
                    }
                }

                $hrgSat = (float) match(true) {
                    $prefix === '1.3.2' => $d['mesin_nilai_satuan'] ?? ($d['harga_satuan'] ?? 0),
                    $prefix === '1.3.5' => $d['lainnya_nilai_satuan'] ?? ($d['harga_satuan'] ?? 0),
                    $prefix === '1.5.3' => $d['atb_nilai_satuan'] ?? ($d['harga_satuan'] ?? 0),
                    default => ($totReal > 0 && $vol > 0) ? ($totReal / $vol) : ($d['harga_satuan'] ?? 0)
                };

                $biaya = (float) ($d['biaya_administrasi_proyek'] ?? ($d['mesin_administrasi_proyek'] ?? ($d['lainnya_administrasi_proyek'] ?? ($d['atb_administrasi_proyek'] ?? 0))));
                if ($prefix === '1.5.3' && !empty($d['atb_items']) && is_array($d['atb_items'])) {
                    $atbAdmSum = 0;
                    foreach ($d['atb_items'] as $ai) {
                        $atbAdmSum += (float)($ai['atb_administrasi_proyek'] ?? 0);
                    }
                    if ($atbAdmSum > 0) $biaya = $atbAdmSum;
                }

                $extracom = !empty($d['is_extracomtable']);

                $spec = [
                    'jumlah_anggaran' => $d['jumlah_anggaran'] ?? null,
                    'luas_m2' => $d['tanah_luas_m2'] ?? ($d['gedung_luas_m2'] ?? ($d['jaringan_luas_m2'] ?? ($d['kdp_luas_m2'] ?? null))),
                    'hak_tanah' => $d['tanah_hak'] ?? null,
                    'sertifikat_no' => $d['tanah_sertifikat_no'] ?? ($d['kdp_sertifikat_no'] ?? null),
                    'sertifikat_tgl' => $d['tanah_sertifikat_tgl'] ?? ($d['kdp_sertifikat_tgl'] ?? null),
                    'penggunaan' => $d['tanah_penggunaan'] ?? null,
                    'nilai_perencanaan' => $d['tanah_nilai_perencanaan'] ?? ($d['gedung_nilai_perencanaan'] ?? ($d['jaringan_nilai_perencanaan'] ?? ($d['kdp_nilai_perencanaan'] ?? 0))),
                    'nilai_pengawasan' => $d['tanah_nilai_pengawasan'] ?? ($d['gedung_nilai_pengawasan'] ?? ($d['jaringan_nilai_pengawasan'] ?? ($d['kdp_nilai_pengawasan'] ?? 0))),
                    'nilai_ap' => $d['gedung_nilai_ap'] ?? ($d['gedung_nilai_pip'] ?? ($d['jaringan_nilai_pip'] ?? ($d['kdp_nilai_pip'] ?? 0))),
                    'nilai_pip' => $d['gedung_nilai_ap'] ?? ($d['gedung_nilai_pip'] ?? ($d['jaringan_nilai_pip'] ?? ($d['kdp_nilai_pip'] ?? 0))),
                    'merk' => $d['mesin_merk'] ?? null,
                    'type' => $d['mesin_type'] ?? null,
                    'ukuran' => $d['mesin_ukuran'] ?? ($d['lainnya_kesenian_ukuran'] ?? null),
                    'no_pabrik' => $d['mesin_no_pabrik'] ?? null,
                    'bahan' => $d['mesin_bahan'] ?? ($d['lainnya_kesenian_bahan'] ?? null),
                    'bertingkat' => $d['gedung_bertingkat'] ?? ($d['kdp_bangunan'] ?? null),
                    'beton' => $d['gedung_beton'] ?? ($d['kdp_beton'] ?? null),
                    'status_tanah' => $d['gedung_status_tanah'] ?? ($d['jaringan_status_tanah'] ?? ($d['kdp_status_tanah'] ?? null)),
                    'kode_aset_tanah' => $d['gedung_kode_aset_tanah'] ?? ($d['jaringan_kode_aset_tanah'] ?? ($d['kdp_kode_aset_tanah'] ?? null)),
                    'is_baru' => $d['gedung_is_baru'] ?? ($d['jaringan_is_baru'] ?? null),
                    'kapitalisasi_tahun_induk' => $d['gedung_kapitalisasi_tahun_induk'] ?? ($d['jaringan_kapitalisasi_tahun_induk'] ?? null),
                    'kapitalisasi_nilai_induk' => $d['gedung_kapitalisasi_nilai_induk'] ?? ($d['jaringan_kapitalisasi_nilai_induk'] ?? 0),
                    'konstruksi' => $d['jaringan_konstruksi'] ?? null,
                    'panjang_m' => $d['jaringan_panjang_m'] ?? null,
                    'lebar_m' => $d['jaringan_lebar_m'] ?? null,
                    'kib_e_sub_type' => $d['kib_e_sub_type'] ?? null,
                    'buku_judul' => $d['lainnya_buku_judul'] ?? null,
                    'buku_pencipta' => $d['lainnya_buku_pencipta'] ?? null,
                    'buku_spesifikasi' => $d['lainnya_buku_spesifikasi'] ?? null,
                    'kesenian_asal' => $d['lainnya_kesenian_asal'] ?? null,
                    'kesenian_pencipta' => $d['lainnya_kesenian_pencipta'] ?? null,
                    'kesenian_spesifikasi' => $d['lainnya_kesenian_spesifikasi'] ?? null,
                    'kesenian_bahan' => $d['lainnya_kesenian_bahan'] ?? null,
                    'kesenian_ukuran' => $d['lainnya_kesenian_ukuran'] ?? null,
                    'hewan_judul' => $d['lainnya_hewan_judul'] ?? ($d['lainnya_hewan_jenis'] ?? null),
                    'hewan_jenis' => $d['lainnya_hewan_jenis'] ?? null,
                    'hewan_spesifikasi' => $d['lainnya_hewan_spesifikasi'] ?? null,
                    'atb_judul' => $d['atb_judul_nama'] ?? ($d['atb_judul'] ?? null),
                    'atb_nama_barang' => $d['atb_nama_barang'] ?? null,
                    'atb_kode_barang' => $d['atb_kode_barang'] ?? null,
                    'atb_pencipta' => $d['atb_pencipta'] ?? null,
                    'atb_jenis_lisensi' => $d['atb_jenis_lisensi'] ?? null,
                    'atb_spesifikasi' => $d['atb_spesifikasi'] ?? null,
                    'progres_persen' => $d['kdp_progres_persen'] ?? null,
                    'tgl_mulai' => $d['kdp_tgl_mulai'] ?? null,
                    'tgl_target_selesai' => $d['kdp_tgl_target_selesai'] ?? null,
                    'penyedia_telepon' => $d['penyedia_telepon'] ?? null,
                ];
                $spec = array_filter($spec, fn($v) => !is_null($v) && $v !== '');

                // KIB E: Simpan seluruh lainnya_items (multi-item repeater) agar item #2, #3, dst tidak hilang saat update
                if (!empty($d['lainnya_items']) && is_array($d['lainnya_items']) && count($d['lainnya_items']) > 0) {
                    $cleanedItems = array_map(function($item) {
                        return array_filter($item, fn($v) => !is_null($v) && $v !== '' && $v !== false);
                    }, $d['lainnya_items']);
                    $spec['lainnya_items'] = array_values($cleanedItems);
                }

                // ATB: Simpan seluruh atb_items (multi-item repeater) saat update
                if (!empty($d['atb_items']) && is_array($d['atb_items']) && count($d['atb_items']) > 0) {
                    $cleanedAtb = array_map(function($item) {
                        return array_filter($item, fn($v) => !is_null($v) && $v !== '' && $v !== false);
                    }, $d['atb_items']);
                    $spec['atb_items'] = array_values($cleanedAtb);
                    // Sync legacy fields dari item pertama
                    $firstAtb = $d['atb_items'][0] ?? [];
                    if (!isset($spec['atb_judul']) && !empty($firstAtb['atb_judul_nama'])) {
                        $spec['atb_judul'] = $firstAtb['atb_judul_nama'];
                    }
                    if (!isset($spec['atb_pencipta']) && !empty($firstAtb['atb_pencipta'])) {
                        $spec['atb_pencipta'] = $firstAtb['atb_pencipta'];
                    }
                    if (!isset($spec['atb_spesifikasi']) && !empty($firstAtb['atb_spesifikasi'])) {
                        $spec['atb_spesifikasi'] = $firstAtb['atb_spesifikasi'];
                    }
                    if (!isset($spec['ruang_pemegang']) && !empty($firstAtb['atb_ruang_pemegang'])) {
                        $spec['ruang_pemegang'] = $firstAtb['atb_ruang_pemegang'];
                    }
                }

                return [

                    'vol' => max(1, $vol),
                    'sat' => $sat,
                    'hrgSat' => $hrgSat,
                    'totReal' => $totReal,
                    'biaya' => $biaya,
                    'extracom' => $extracom,
                    'spec' => $spec
                ];
            };

            $isTanah = ($jenisPrefix === '1.3.1' || str_starts_with($jenisPrefix, '1.3.1') || str_starts_with($kode108Submitted ?? '', '1.3.1') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.1')));
            $isMesin = ($jenisPrefix === '1.3.2' || str_starts_with($jenisPrefix, '1.3.2') || str_starts_with($kode108Submitted ?? '', '1.3.2') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.2')));
            $isGedung = ($jenisPrefix === '1.3.3' || str_starts_with($jenisPrefix, '1.3.3') || str_starts_with($kode108Submitted ?? '', '1.3.3') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.3')));
            $isJaringan = ($jenisPrefix === '1.3.4' || str_starts_with($jenisPrefix, '1.3.4') || str_starts_with($kode108Submitted ?? '', '1.3.4') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.4')));
            $isKdp = ($jenisPrefix === '1.3.6' || str_starts_with($jenisPrefix, '1.3.6') || str_starts_with($kode108Submitted ?? '', '1.3.6') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.3.6')));
            $isAtb = ($jenisPrefix === '1.5.3' || str_starts_with($jenisPrefix, '1.5.3') || str_starts_with($kode108Submitted ?? '', '1.5.3') || ($jenisAstapRecord && str_starts_with($jenisAstapRecord->sub_sub_rincian_objek ?? '', '1.5.3')));

            $hasTanahItems = !empty($data['tanah_items']) && is_array($data['tanah_items']) && count($data['tanah_items']) > 0;
            $hasMesinItems = !empty($data['mesin_items']) && is_array($data['mesin_items']) && count($data['mesin_items']) > 0;
            $hasGedungItems = !empty($data['gedung_items']) && is_array($data['gedung_items']) && count($data['gedung_items']) > 0;
            $hasJaringanItems = !empty($data['jaringan_items']) && is_array($data['jaringan_items']) && count($data['jaringan_items']) > 0;
            $hasKdpItems = !empty($data['kdp_items']) && is_array($data['kdp_items']) && count($data['kdp_items']) > 0;
            $hasAtbItems = !empty($data['atb_items']) && is_array($data['atb_items']) && count($data['atb_items']) > 0;

            if (($isExtracom || $isMesin) && $hasMesinItems) {
                $totalVolume = 0;
                $totalRealisasi = 0;
                $totalBiayaAdm = 0;
                $allMerk = [];
                $allType = [];
                $allUkuran = [];
                $allBahan = [];
                $allPabrik = [];

                foreach ($data['mesin_items'] as $mItem) {
                    $qty = max(1, (int)($mItem['mesin_jumlah_barang'] ?? 1));
                    $nilaiSatuan = (float)($mItem['mesin_nilai_satuan'] ?? 0);
                    $biayaAdmItem = (float)($mItem['mesin_administrasi_proyek'] ?? 0);
                    
                    $totalVolume += $qty;
                    $totalRealisasi += ($qty * $nilaiSatuan) + $biayaAdmItem;
                    $totalBiayaAdm += $biayaAdmItem;

                    if (!empty($mItem['mesin_merk'])) $allMerk[] = $mItem['mesin_merk'];
                    if (!empty($mItem['mesin_type'])) $allType[] = $mItem['mesin_type'];
                    if (!empty($mItem['mesin_ukuran'])) $allUkuran[] = $mItem['mesin_ukuran'];
                    if (!empty($mItem['mesin_bahan'])) $allBahan[] = $mItem['mesin_bahan'];
                    if (!empty($mItem['mesin_no_pabrik'])) $allPabrik[] = $mItem['mesin_no_pabrik'];
                }

                $firstItem = $data['mesin_items'][0] ?? [];
                $satuan = $firstItem['mesin_satuan'] ?? 'Unit';
                $hargaSatuanRata = $totalVolume > 0 ? ($totalRealisasi / $totalVolume) : 0;
                
                $isExtracom = !empty($data['is_extracomtable']);

                $ruangFirst = $firstItem['ruang_pemegang_mesin'] ?? ($firstItem['ruang_pemegang'] ?? ($data['ruang_pemegang_mesin'] ?? ($data['ruang_pemegang'] ?? null)));

                $spec = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'merk' => count($allMerk) > 0 ? implode(', ', array_unique($allMerk)) : ($firstItem['mesin_merk'] ?? null),
                    'type' => count($allType) > 0 ? implode(', ', array_unique($allType)) : ($firstItem['mesin_type'] ?? null),
                    'ukuran' => count($allUkuran) > 0 ? implode(', ', array_unique($allUkuran)) : ($firstItem['mesin_ukuran'] ?? null),
                    'no_pabrik' => count($allPabrik) > 0 ? implode(', ', array_unique($allPabrik)) : ($firstItem['mesin_no_pabrik'] ?? null),
                    'no_rangka' => $firstItem['mesin_no_rangka'] ?? null,
                    'no_mesin' => $firstItem['mesin_no_mesin'] ?? null,
                    'no_bpkb' => $firstItem['mesin_no_bpkb'] ?? null,
                    'no_polisi' => $firstItem['mesin_no_polisi'] ?? null,
                    'bahan' => count($allBahan) > 0 ? implode(', ', array_unique($allBahan)) : ($firstItem['mesin_bahan'] ?? null),
                    'ruang_pemegang' => $ruangFirst,
                    'penyedia_telepon' => $data['penyedia_telepon'] ?? ($astap->spesifikasi_json['penyedia_telepon'] ?? null),
                    'mesin_items' => $data['mesin_items']
                ];
                $spec = array_filter($spec, fn($v) => !is_null($v) && $v !== '');

                $ext = [
                    'vol' => max(1, $totalVolume),
                    'sat' => $satuan,
                    'hrgSat' => $hargaSatuanRata,
                    'totReal' => $totalRealisasi,
                    'biaya' => $totalBiayaAdm,
                    'extracom' => $isExtracom,
                    'spec' => $spec
                ];
            } elseif ($isTanah && $hasTanahItems) {
                $totalBidang = 0;
                $totalLuas = 0;
                $totalPerencanaan = 0;
                $totalFisik = 0;
                $totalPengawasan = 0;
                $allSertifikat = [];
                $allAlamat = [];

                foreach ($data['tanah_items'] as $tItem) {
                    $bidangCount = max(1, (int)($tItem['tanah_jumlah_bidang'] ?? 1));
                    $totalBidang += $bidangCount;
                    $totalLuas += (float)($tItem['tanah_luas_m2'] ?? 0);
                    $totalPerencanaan += (float)($tItem['tanah_nilai_perencanaan'] ?? 0);
                    $totalFisik += (float)($tItem['tanah_nilai_fisik'] ?? 0);
                    $totalPengawasan += (float)($tItem['tanah_nilai_pengawasan'] ?? 0);
                    if (!empty($tItem['tanah_sertifikat_no'])) $allSertifikat[] = $tItem['tanah_sertifikat_no'];
                    if (!empty($tItem['tanah_alamat'])) $allAlamat[] = $tItem['tanah_alamat'];
                }

                $totalRealisasi = $totalPerencanaan + $totalFisik + $totalPengawasan;
                $hargaSatuan = $totalBidang > 0 ? ($totalRealisasi / $totalBidang) : $totalRealisasi;
                $firstItem = $data['tanah_items'][0] ?? [];

                $spec = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'luas_m2' => $totalLuas,
                    'hak_tanah' => $firstItem['tanah_hak'] ?? 'Hak Pakai',
                    'sertifikat_no' => count($allSertifikat) > 0 ? implode(', ', $allSertifikat) : ($firstItem['tanah_sertifikat_no'] ?? null),
                    'sertifikat_tgl' => $firstItem['tanah_sertifikat_tgl'] ?? null,
                    'penggunaan' => $firstItem['tanah_penggunaan'] ?? 'Bangunan Rumah Sakit & Fasilitas',
                    'tanah_jumlah_bidang' => $totalBidang,
                    'nilai_perencanaan' => $totalPerencanaan,
                    'nilai_fisik' => $totalFisik,
                    'nilai_pengawasan' => $totalPengawasan,
                    'tanah_items' => $data['tanah_items']
                ];
                $spec = array_filter($spec, fn($v) => !is_null($v) && $v !== '');

                $ext = [
                    'vol' => max(1, $totalBidang),
                    'sat' => 'Bidang',
                    'hrgSat' => $hargaSatuan,
                    'totReal' => $totalRealisasi,
                    'biaya' => 0,
                    'extracom' => false,
                    'spec' => $spec
                ];
            } elseif ($isGedung && $hasGedungItems) {
                $totalBangunan = 0;
                $totalLuas = 0;
                $totalPerencanaan = 0;
                $totalFisik = 0;
                $totalPengawasan = 0;
                $totalAp = 0;
                $allAlamat = [];

                foreach ($data['gedung_items'] as $gItem) {
                    $bCount = max(1, (int)($gItem['gedung_jumlah_bangunan'] ?? 1));
                    $totalBangunan += $bCount;
                    $totalLuas += (float)($gItem['gedung_luas_m2'] ?? 0);
                    $totalPerencanaan += (float)($gItem['gedung_nilai_perencanaan'] ?? 0);
                    $totalFisik += (float)($gItem['gedung_nilai_fisik'] ?? 0);
                    $totalPengawasan += (float)($gItem['gedung_nilai_pengawasan'] ?? 0);
                    $totalAp += (float)($gItem['gedung_nilai_ap'] ?? ($gItem['gedung_nilai_pip'] ?? 0));
                    if (!empty($gItem['gedung_alamat'])) $allAlamat[] = $gItem['gedung_alamat'];
                }

                $totalRealisasi = $totalPerencanaan + $totalFisik + $totalPengawasan + $totalAp;
                $hargaSatuanRata = $totalBangunan > 0 ? ($totalRealisasi / $totalBangunan) : $totalRealisasi;
                $firstItem = $data['gedung_items'][0] ?? [];
                $satuan = $firstItem['gedung_satuan'] ?? 'Gedung';

                $spec = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'luas_m2' => $totalLuas,
                    'bertingkat' => $firstItem['gedung_bertingkat'] ?? 'Bertingkat',
                    'beton' => $firstItem['gedung_beton'] ?? 'Beton',
                    'status_tanah' => $firstItem['gedung_status_tanah'] ?? 'Tanah Hak Pakai RSUD',
                    'kode_aset_tanah' => $firstItem['gedung_kode_aset_tanah'] ?? '1.3.1.01.01.02.013',
                    'is_baru' => $firstItem['gedung_is_baru'] ?? 'Baru',
                    'kapitalisasi_tahun_induk' => $firstItem['gedung_kapitalisasi_tahun_induk'] ?? null,
                    'kapitalisasi_nilai_induk' => $firstItem['gedung_kapitalisasi_nilai_induk'] ?? 0,
                    'gedung_jumlah_bangunan' => $totalBangunan,
                    'nilai_perencanaan' => $totalPerencanaan,
                    'nilai_fisik' => $totalFisik,
                    'nilai_pengawasan' => $totalPengawasan,
                    'nilai_ap' => $totalAp,
                    'nilai_pip' => $totalAp,
                    'gedung_items' => $data['gedung_items']
                ];
                $spec = array_filter($spec, fn($v) => !is_null($v) && $v !== '');

                $ext = [
                    'vol' => max(1, $totalBangunan),
                    'sat' => $satuan,
                    'hrgSat' => $hargaSatuanRata,
                    'totReal' => $totalRealisasi,
                    'biaya' => 0,
                    'extracom' => false,
                    'spec' => $spec
                ];
            } elseif ($isJaringan && $hasJaringanItems) {
                $totalJaringan = 0;
                $totalLuas = 0;
                $totalPerencanaan = 0;
                $totalFisik = 0;
                $totalPengawasan = 0;
                $totalAp = 0;
                $allAlamat = [];

                foreach ($data['jaringan_items'] as $jItem) {
                    $jCount = max(1, (int)($jItem['jaringan_jumlah'] ?? ($jItem['jaringan_jumlah_jaringan'] ?? 1)));
                    $totalJaringan += $jCount;
                    $totalLuas += (float)($jItem['jaringan_luas_m2'] ?? 0);
                    $totalPerencanaan += (float)($jItem['jaringan_nilai_perencanaan'] ?? 0);
                    $totalFisik += (float)($jItem['jaringan_nilai_fisik'] ?? 0);
                    $totalPengawasan += (float)($jItem['jaringan_nilai_pengawasan'] ?? 0);
                    $totalAp += (float)($jItem['jaringan_nilai_ap'] ?? ($jItem['jaringan_nilai_pip'] ?? 0));
                    if (!empty($jItem['jaringan_alamat'])) $allAlamat[] = $jItem['jaringan_alamat'];
                }

                $totalRealisasi = $totalPerencanaan + $totalFisik + $totalPengawasan + $totalAp;
                $hargaSatuanRata = $totalJaringan > 0 ? ($totalRealisasi / $totalJaringan) : $totalRealisasi;
                $firstItem = $data['jaringan_items'][0] ?? [];
                $satuan = $firstItem['jaringan_satuan'] ?? 'Paket';

                $spec = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'panjang_m' => (float)($firstItem['jaringan_panjang_m'] ?? 0),
                    'lebar_m' => (float)($firstItem['jaringan_lebar_m'] ?? 0),
                    'luas_m2' => $totalLuas,
                    'bertingkat' => $firstItem['jaringan_bertingkat'] ?? 'Bertingkat',
                    'beton' => $firstItem['jaringan_beton'] ?? 'Beton',
                    'status_tanah' => $firstItem['jaringan_status_tanah'] ?? 'Tanah Hak Pakai RSUD',
                    'kode_aset_tanah' => $firstItem['jaringan_kode_aset_tanah'] ?? '1.3.1.01.01.02.013',
                    'is_baru' => $firstItem['jaringan_is_baru'] ?? 'Baru',
                    'kapitalisasi_tahun_induk' => $firstItem['jaringan_kapitalisasi_tahun_induk'] ?? null,
                    'kapitalisasi_nilai_induk' => $firstItem['jaringan_kapitalisasi_nilai_induk'] ?? 0,
                    'jaringan_jumlah' => $totalJaringan,
                    'nilai_perencanaan' => $totalPerencanaan,
                    'nilai_fisik' => $totalFisik,
                    'nilai_pengawasan' => $totalPengawasan,
                    'nilai_ap' => $totalAp,
                    'nilai_pip' => $totalAp,
                    'jaringan_items' => $data['jaringan_items']
                ];
                $spec = array_filter($spec, fn($v) => !is_null($v) && $v !== '');

                $ext = [
                    'vol' => max(1, $totalJaringan),
                    'sat' => $satuan,
                    'hrgSat' => $hargaSatuanRata,
                    'totReal' => $totalRealisasi,
                    'biaya' => 0,
                    'extracom' => false,
                    'spec' => $spec
                ];
            } elseif ($isKdp && $hasKdpItems) {
                $totalBangunan = 0;
                $totalLuas = 0;
                $totalPerencanaan = 0;
                $totalFisik = 0;
                $totalPengawasan = 0;
                $totalPip = 0;
                $allAlamat = [];

                foreach ($data['kdp_items'] as $kItem) {
                    $bCount = max(1, (int)($kItem['kdp_jumlah_bangunan'] ?? 1));
                    $totalBangunan += $bCount;
                    $totalLuas += (float)($kItem['kdp_luas_m2'] ?? 0);
                    $totalPerencanaan += (float)($kItem['kdp_nilai_perencanaan'] ?? 0);
                    $totalFisik += (float)($kItem['kdp_nilai_fisik'] ?? 0);
                    $totalPengawasan += (float)($kItem['kdp_nilai_pengawasan'] ?? 0);
                    $totalPip += (float)($kItem['kdp_nilai_ap'] ?? ($kItem['kdp_nilai_pip'] ?? 0));
                    if (!empty($kItem['kdp_alamat'])) $allAlamat[] = $kItem['kdp_alamat'];
                }

                $totalRealisasi = $totalPerencanaan + $totalFisik + $totalPengawasan + $totalPip;
                $hargaSatuanRata = $totalBangunan > 0 ? ($totalRealisasi / $totalBangunan) : $totalRealisasi;
                $firstItem = $data['kdp_items'][0] ?? [];
                $satuan = $firstItem['kdp_satuan'] ?? 'Gedung';

                $spec = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'luas_m2' => $totalLuas,
                    'progres_persen' => $firstItem['kdp_progres_persen'] ?? 0,
                    'bertingkat' => $firstItem['kdp_bertingkat'] ?? 'Bertingkat',
                    'beton' => $firstItem['kdp_beton'] ?? 'Beton',
                    'status_tanah' => $firstItem['kdp_status_tanah'] ?? 'Tanah Hak Pakai RSUD',
                    'kode_aset_tanah' => $firstItem['kdp_kode_aset_tanah'] ?? '1.3.1.01.01.02.013',
                    'is_baru' => $firstItem['kdp_is_baru'] ?? 'Baru',
                    'kapitalisasi_tahun_induk' => $firstItem['kdp_kapitalisasi_tahun_induk'] ?? null,
                    'kapitalisasi_nilai_induk' => $firstItem['kdp_kapitalisasi_nilai_induk'] ?? 0,
                    'kdp_jumlah_bangunan' => $totalBangunan,
                    'nilai_perencanaan' => $totalPerencanaan,
                    'nilai_fisik' => $totalFisik,
                    'nilai_pengawasan' => $totalPengawasan,
                    'nilai_pip' => $totalPip,
                    'kdp_items' => $data['kdp_items']
                ];
                $spec = array_filter($spec, fn($v) => !is_null($v) && $v !== '');

                $ext = [
                    'vol' => max(1, $totalBangunan),
                    'sat' => $satuan,
                    'hrgSat' => $hargaSatuanRata,
                    'totReal' => $totalRealisasi,
                    'biaya' => 0,
                    'extracom' => false,
                    'spec' => $spec
                ];
            } elseif ($isAtb && $hasAtbItems) {
                $totalVolume = 0;
                $totalRealisasi = 0;
                $totalBiayaAdm = 0;
                $allJudul = [];
                $allPencipta = [];
                $allSpesifikasi = [];

                foreach ($data['atb_items'] as $aItem) {
                    $qty = max(1, (int)($aItem['atb_jumlah'] ?? 1));
                    $nilaiSatuan = (float)($aItem['atb_nilai_satuan'] ?? 0);
                    $biayaAdmItem = (float)($aItem['atb_administrasi_proyek'] ?? 0);

                    $totalVolume += $qty;
                    $totalRealisasi += ($qty * $nilaiSatuan) + $biayaAdmItem;
                    $totalBiayaAdm += $biayaAdmItem;

                    if (!empty($aItem['atb_judul_nama'])) $allJudul[] = $aItem['atb_judul_nama'];
                    if (!empty($aItem['atb_pencipta'])) $allPencipta[] = $aItem['atb_pencipta'];
                    if (!empty($aItem['atb_spesifikasi'])) $allSpesifikasi[] = $aItem['atb_spesifikasi'];
                }

                $firstItem = $data['atb_items'][0] ?? [];
                $satuan = $firstItem['atb_satuan'] ?? 'Lisensi';
                $hargaSatuanRata = $totalVolume > 0 ? ($totalRealisasi / $totalVolume) : 0;
                $isExtracom = !empty($data['is_extracomtable']);
                $ruangFirst = $firstItem['atb_ruang_pemegang'] ?? ($data['ruang_pemegang_atb'] ?? ($data['ruang_pemegang'] ?? null));

                $cleanedAtb = array_map(function($item) {
                    return array_filter($item, fn($v) => !is_null($v) && $v !== '' && $v !== false);
                }, $data['atb_items']);

                $spec = [
                    'jumlah_anggaran' => $data['jumlah_anggaran'] ?? null,
                    'atb_judul' => count($allJudul) > 0 ? implode(', ', array_unique($allJudul)) : ($firstItem['atb_judul_nama'] ?? null),
                    'atb_pencipta' => count($allPencipta) > 0 ? implode(', ', array_unique($allPencipta)) : ($firstItem['atb_pencipta'] ?? null),
                    'atb_spesifikasi' => count($allSpesifikasi) > 0 ? implode('; ', array_unique($allSpesifikasi)) : ($firstItem['atb_spesifikasi'] ?? null),
                    'atb_nama_barang' => $firstItem['atb_nama_barang'] ?? ($data['atb_nama_barang'] ?? null),
                    'atb_kode_barang' => $firstItem['atb_kode_barang'] ?? ($data['atb_kode_barang'] ?? null),
                    'ruang_pemegang' => $ruangFirst,
                    'penyedia_telepon' => $data['penyedia_telepon'] ?? ($astap->spesifikasi_json['penyedia_telepon'] ?? null),
                    'atb_items' => array_values($cleanedAtb)
                ];
                $spec = array_filter($spec, fn($v) => !is_null($v) && $v !== '');

                $ext = [
                    'vol' => max(1, $totalVolume),
                    'sat' => $satuan,
                    'hrgSat' => $hargaSatuanRata,
                    'totReal' => $totalRealisasi,
                    'biaya' => $totalBiayaAdm,
                    'extracom' => $isExtracom,
                    'spec' => $spec
                ];
            } else {
                $ext = $extractAstapPayload($data, $jenisPrefix);
            }

            $namaInput = match(true) {
                $jenisPrefix === '1.3.1' => $data['tanah_nama_barang'] ?? ($data['tanah_items'][0]['tanah_nama_barang'] ?? null),
                $jenisPrefix === '1.3.2' => $data['mesin_nama_barang'] ?? ($data['mesin_items'][0]['mesin_nama_barang'] ?? null),
                $jenisPrefix === '1.3.3' => $data['gedung_nama_barang'] ?? ($data['gedung_items'][0]['gedung_nama_barang'] ?? null),
                $jenisPrefix === '1.3.4' => $data['jaringan_nama_barang'] ?? ($data['jaringan_items'][0]['jaringan_nama_barang'] ?? null),
                $jenisPrefix === '1.3.5' => $data['lainnya_nama_barang'] ?? null,
                $jenisPrefix === '1.5.3' => $data['atb_nama_barang'] ?? ($data['atb_items'][0]['atb_nama_barang'] ?? null),
                $jenisPrefix === '1.3.6' => $data['kdp_nama_barang'] ?? ($data['kdp_items'][0]['kdp_nama_barang'] ?? null),
                default => $data['nama_barang'] ?? null
            };

            if (!empty($namaInput)) {
                $astap->nama_barang = $namaInput;
            } elseif ($jenisAstapRecord && !empty($jenisAstapRecord->uraian_sub_sub_rincian)) {
                $astap->nama_barang = $jenisAstapRecord->uraian_sub_sub_rincian;
            }

            $newTahun = $data['tahun_anggaran'] ?? ($data['tahun_perolehan'] ?? null);
            if (!empty($newTahun)) $astap->tahun_perolehan = (int) $newTahun;
            if (!empty($data['triwulan'])) $astap->triwulan = $data['triwulan'];
            $astap->jumlah_volume = $ext['vol'];
            $astap->satuan = $ext['sat'];
            $astap->harga_satuan = $ext['hrgSat'];
            $astap->jumlah_anggaran = !empty($data['jumlah_anggaran']) ? (float) $data['jumlah_anggaran'] : $ext['totReal'];
            $astap->total_realisasi = $ext['totReal'];
            $astap->biaya_administrasi_proyek = $ext['biaya'];
            $astap->is_extracomtable = $ext['extracom'];

            $astap->spk_nomor = $data['spk_nomor'] ?? null;
            $astap->spk_tanggal = $data['spk_tanggal'] ?? null;
            $astap->surat_pesanan_nomor = $data['surat_pesanan_nomor'] ?? null;
            $astap->surat_pesanan_tanggal = $data['surat_pesanan_tanggal'] ?? null;
            $astap->kwitansi_nomor = $data['kwitansi_nomor'] ?? null;
            $astap->kwitansi_tanggal = $data['kwitansi_tanggal'] ?? null;
            $astap->faktur_nomor = $data['faktur_nomor'] ?? null;
            $astap->faktur_tanggal = $data['faktur_tanggal'] ?? null;
            $astap->sp2d_nomor = $data['sp2d_nomor'] ?? null;
            $astap->sp2d_tanggal = $data['sp2d_tanggal'] ?? null;
            $astap->bast_dokumen_nomor = $data['bast_dokumen_nomor'] ?? null;
            $astap->bast_dokumen_tanggal = $data['bast_dokumen_tanggal'] ?? null;

            if (isset($data['alamat_barang'])) $astap->alamat_barang = $data['alamat_barang'];
            if (isset($data['penyedia_nama'])) $astap->penyedia_nama = $data['penyedia_nama'];
            if (isset($data['penyedia_pemilik'])) $astap->penyedia_pemilik = $data['penyedia_pemilik'];
            if (isset($data['penyedia_telepon']) && \Schema::hasColumn('astaps', 'penyedia_telepon')) $astap->penyedia_telepon = $data['penyedia_telepon'];
            if (isset($data['penyedia_rekening_nama'])) $astap->penyedia_rekening_nama = $data['penyedia_rekening_nama'];
            if (isset($data['penyedia_rekening_nomor'])) $astap->penyedia_rekening_nomor = $data['penyedia_rekening_nomor'];
            if (isset($data['penyedia_alamat'])) $astap->penyedia_alamat = $data['penyedia_alamat'];
            if (isset($data['ppk_nama'])) $astap->ppk_nama = $data['ppk_nama'];
            if (isset($data['ppk_nip'])) $astap->ppk_nip = $data['ppk_nip'];
            if (isset($data['keterangan_tambahan']) || isset($data['keterangan'])) {
                $astap->keterangan_tambahan = $data['keterangan_tambahan'] ?? ($data['keterangan'] ?? null);
            }
            if (isset($data['penyedia_telepon']) && !empty($data['penyedia_telepon'])) {
                $ext['spec']['penyedia_telepon'] = $data['penyedia_telepon'];
            }
            $astap->spesifikasi_json = $ext['spec'];
            $astap->save();

            // Sync AstapRegisters jika mesin_items/extracom atau tanah_items
            if (($isExtracom || $isMesin) && $hasMesinItems) {
                // Flatten target units from mesin_items
                $targetUnits = [];
                foreach ($data['mesin_items'] as $mItem) {
                    $qty = max(1, (int)($mItem['mesin_jumlah_barang'] ?? 1));
                    $rawKondisi = strtoupper(trim((string)($mItem['mesin_kondisi'] ?? 'Baik')));
                    $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK' || $rawKondisi === 'RR' || $rawKondisi === 'RUSAK RINGAN') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');
                    $ruang = $mItem['ruang_pemegang_mesin'] ?? ($mItem['ruang_pemegang'] ?? ($data['ruang_pemegang_mesin'] ?? ($data['ruang_pemegang'] ?? null)));
                    for ($q = 0; $q < $qty; $q++) {
                        $targetUnits[] = [
                            'kondisi' => $kondisiStr,
                            'ruang_pemegang' => $ruang
                        ];
                    }
                }

                $targetCount = count($targetUnits);
                $existingRegs = $astap->registers()->orderBy('id')->get();
                $existingCount = $existingRegs->count();

                $kode108Clean = '132000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($data['mesin_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['mesin_kode_barang']);
                }

                $tahun = $astap->tahun_perolehan;

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where('astap_id', '!=', $astap->id)
                    ->where(function($q) use ($astap) {
                        if ($astap->jenis_astap_id) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $astap->jenis_astap_id));
                        }
                    })
                    ->max('no_register_int') ?? 0;
                $runningRegNum = (int) $maxRegInt;

                // 1. Update existing registers & create new if needed
                foreach ($targetUnits as $unitIdx => $unitData) {
                    $runningRegNum++;
                    $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                    $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                    if ($unitIdx < $existingCount) {
                        $reg = $existingRegs[$unitIdx];
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->where('id', '!=', $reg->id)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }
                        $reg->tahun_perolehan = $tahun;
                        $reg->no_register_int = $runningRegNum;
                        $reg->no_register = $nibar;
                        $reg->nibar = $nibar;
                        $reg->qr_code_path = "/scan/{$nibar}";
                        $reg->kondisi = $unitData['kondisi'];
                        $reg->ruang_pemegang = $unitData['ruang_pemegang'];
                        $reg->save();
                    } else {
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }

                        $qrPath = "/scan/{$nibar}";
                        \App\Models\AstapRegister::create([
                            'astap_id' => $astap->id,
                            'tahun_perolehan' => $tahun,
                            'no_register_int' => $runningRegNum,
                            'no_register' => $nibar,
                            'nibar' => $nibar,
                            'qr_code_path' => $qrPath,
                            'ruang_pemegang' => $unitData['ruang_pemegang'],
                            'kondisi' => $unitData['kondisi'],
                            'status' => 'Tersedia'
                        ]);
                    }
                }

                // Hapus register berlebih jika unit berkurang
                if ($existingCount > $targetCount) {
                    for ($k = $targetCount; $k < $existingCount; $k++) {
                        $existingRegs[$k]->delete();
                    }
                }
            } elseif ($isTanah && $hasTanahItems) {
                $targetCount = count($data['tanah_items']);
                $existingRegs = $astap->registers()->orderBy('id')->get();
                $existingCount = $existingRegs->count();

                $kode108Clean = '131000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($data['tanah_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['tanah_kode_barang']);
                }

                $tahun = $astap->tahun_perolehan;

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where('astap_id', '!=', $astap->id)
                    ->where(function($q) use ($astap) {
                        if ($astap->jenis_astap_id) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $astap->jenis_astap_id));
                        }
                    })
                    ->max('no_register_int') ?? 0;
                $runningRegNum = (int) $maxRegInt;

                // 1. Update existing registers with current tanah_items
                foreach ($data['tanah_items'] as $itemIdx => $tItem) {
                    $rawKondisi = strtoupper(trim((string)($tItem['tanah_kondisi'] ?? 'Baik')));
                    $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK' || $rawKondisi === 'RR' || $rawKondisi === 'RUSAK RINGAN') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');

                    $runningRegNum++;
                    $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                    $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                    if ($itemIdx < $existingCount) {
                        $reg = $existingRegs[$itemIdx];
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->where('id', '!=', $reg->id)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }
                        $reg->tahun_perolehan = $tahun;
                        $reg->no_register_int = $runningRegNum;
                        $reg->no_register = $nibar;
                        $reg->nibar = $nibar;
                        $reg->qr_code_path = "/scan/{$nibar}";
                        $reg->kondisi = $kondisiStr;
                        $reg->save();
                    } else {
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }

                        $qrPath = "/scan/{$nibar}";
                        \App\Models\AstapRegister::create([
                            'astap_id' => $astap->id,
                            'tahun_perolehan' => $tahun,
                            'no_register_int' => $runningRegNum,
                            'no_register' => $nibar,
                            'nibar' => $nibar,
                            'qr_code_path' => $qrPath,
                            'ruang_pemegang' => null,
                            'kondisi' => $kondisiStr,
                            'status' => 'Tersedia'
                        ]);
                    }
                }

                // Hapus register berlebih jika tanah_items dikurangi
                if ($existingCount > $targetCount) {
                    for ($k = $targetCount; $k < $existingCount; $k++) {
                        $existingRegs[$k]->delete();
                    }
                }

            } elseif ($hasGedungItems) {
                $targetUnits = [];
                foreach ($data['gedung_items'] as $gItem) {
                    $qty = max(1, (int)($gItem['gedung_jumlah_bangunan'] ?? 1));
                    $rawKondisi = strtoupper(trim((string)($gItem['gedung_kondisi'] ?? 'Baik')));
                    $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');
                    for ($q = 0; $q < $qty; $q++) {
                        $targetUnits[] = [
                            'kondisi' => $kondisiStr,
                            'ruang_pemegang' => null
                        ];
                    }
                }

                $targetCount = count($targetUnits);
                $existingRegs = $astap->registers()->orderBy('id')->get();
                $existingCount = $existingRegs->count();

                $kode108Clean = '133000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($data['gedung_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['gedung_kode_barang']);
                } elseif (!empty($data['gedung_items'][0]['gedung_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['gedung_items'][0]['gedung_kode_barang']);
                }

                $tahun = $astap->tahun_perolehan;

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where('astap_id', '!=', $astap->id)
                    ->where(function($q) use ($astap) {
                        if ($astap->jenis_astap_id) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $astap->jenis_astap_id));
                        }
                    })
                    ->max('no_register_int') ?? 0;
                $runningRegNum = (int) $maxRegInt;

                foreach ($targetUnits as $itemIdx => $uUnit) {
                    $runningRegNum++;
                    $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                    $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                    if ($itemIdx < $existingCount) {
                        $reg = $existingRegs[$itemIdx];
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->where('id', '!=', $reg->id)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }
                        $reg->tahun_perolehan = $tahun;
                        $reg->no_register_int = $runningRegNum;
                        $reg->no_register = $nibar;
                        $reg->nibar = $nibar;
                        $reg->qr_code_path = "/scan/{$nibar}";
                        $reg->kondisi = $uUnit['kondisi'];
                        $reg->save();
                    } else {
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }

                        $qrPath = "/scan/{$nibar}";
                        \App\Models\AstapRegister::create([
                            'astap_id' => $astap->id,
                            'tahun_perolehan' => $tahun,
                            'no_register_int' => $runningRegNum,
                            'no_register' => $nibar,
                            'nibar' => $nibar,
                            'qr_code_path' => $qrPath,
                            'ruang_pemegang' => null,
                            'kondisi' => $uUnit['kondisi'],
                            'status' => 'Tersedia'
                        ]);
                    }
                }

                if ($existingCount > $targetCount) {
                    for ($k = $targetCount; $k < $existingCount; $k++) {
                        $existingRegs[$k]->delete();
                    }
                }
            } elseif ($hasJaringanItems) {
                $targetUnits = [];
                foreach ($data['jaringan_items'] as $jItem) {
                    $qty = max(1, (int)($jItem['jaringan_jumlah'] ?? ($jItem['jaringan_jumlah_jaringan'] ?? 1)));
                    $rawKondisi = strtoupper(trim((string)($jItem['jaringan_kondisi'] ?? 'Baik')));
                    $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');
                    for ($q = 0; $q < $qty; $q++) {
                        $targetUnits[] = [
                            'kondisi' => $kondisiStr,
                            'ruang_pemegang' => null
                        ];
                    }
                }

                $targetCount = count($targetUnits);
                $existingRegs = $astap->registers()->orderBy('id')->get();
                $existingCount = $existingRegs->count();

                $kode108Clean = '134000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($data['jaringan_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['jaringan_kode_barang']);
                } elseif (!empty($data['jaringan_items'][0]['jaringan_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['jaringan_items'][0]['jaringan_kode_barang']);
                }

                $tahun = $astap->tahun_perolehan;

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where('astap_id', '!=', $astap->id)
                    ->where(function($q) use ($astap) {
                        if ($astap->jenis_astap_id) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $astap->jenis_astap_id));
                        }
                    })
                    ->max('no_register_int') ?? 0;
                $runningRegNum = (int) $maxRegInt;

                foreach ($targetUnits as $itemIdx => $uUnit) {
                    $runningRegNum++;
                    $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                    $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                    if ($itemIdx < $existingCount) {
                        $reg = $existingRegs[$itemIdx];
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->where('id', '!=', $reg->id)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }
                        $reg->tahun_perolehan = $tahun;
                        $reg->no_register_int = $runningRegNum;
                        $reg->no_register = $nibar;
                        $reg->nibar = $nibar;
                        $reg->qr_code_path = "/scan/{$nibar}";
                        $reg->kondisi = $uUnit['kondisi'];
                        $reg->save();
                    } else {
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }

                        $qrPath = "/scan/{$nibar}";
                        \App\Models\AstapRegister::create([
                            'astap_id' => $astap->id,
                            'tahun_perolehan' => $tahun,
                            'no_register_int' => $runningRegNum,
                            'no_register' => $nibar,
                            'nibar' => $nibar,
                            'qr_code_path' => $qrPath,
                            'ruang_pemegang' => null,
                            'kondisi' => $uUnit['kondisi'],
                            'status' => 'Tersedia'
                        ]);
                    }
                }

                if ($existingCount > $targetCount) {
                    for ($k = $targetCount; $k < $existingCount; $k++) {
                        $existingRegs[$k]->delete();
                    }
                }
            } elseif ($isKdp && $hasKdpItems) {
                $targetUnits = [];
                foreach ($data['kdp_items'] as $kItem) {
                    $qty = max(1, (int)($kItem['kdp_jumlah_bangunan'] ?? 1));
                    $rawKondisi = strtoupper(trim((string)($kItem['kdp_kondisi'] ?? 'Baik')));
                    $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');
                    for ($q = 0; $q < $qty; $q++) {
                        $targetUnits[] = [
                            'kondisi' => $kondisiStr,
                            'ruang_pemegang' => null
                        ];
                    }
                }

                $targetCount = count($targetUnits);
                $existingRegs = $astap->registers()->orderBy('id')->get();
                $existingCount = $existingRegs->count();

                $kode108Clean = '136000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($data['kdp_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['kdp_kode_barang']);
                } elseif (!empty($data['kdp_items'][0]['kdp_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['kdp_items'][0]['kdp_kode_barang']);
                }

                $tahun = $astap->tahun_perolehan;

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where('astap_id', '!=', $astap->id)
                    ->where(function($q) use ($astap) {
                        if ($astap->jenis_astap_id) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $astap->jenis_astap_id));
                        }
                    })
                    ->max('no_register_int') ?? 0;
                $runningRegNum = (int) $maxRegInt;

                foreach ($targetUnits as $itemIdx => $uUnit) {
                    $runningRegNum++;
                    $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                    $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                    if ($itemIdx < $existingCount) {
                        $reg = $existingRegs[$itemIdx];
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->where('id', '!=', $reg->id)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }
                        $reg->tahun_perolehan = $tahun;
                        $reg->no_register_int = $runningRegNum;
                        $reg->no_register = $nibar;
                        $reg->nibar = $nibar;
                        $reg->qr_code_path = "/scan/{$nibar}";
                        $reg->kondisi = $uUnit['kondisi'];
                        $reg->save();
                    } else {
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }

                        $qrPath = "/scan/{$nibar}";
                        \App\Models\AstapRegister::create([
                            'astap_id' => $astap->id,
                            'tahun_perolehan' => $tahun,
                            'no_register_int' => $runningRegNum,
                            'no_register' => $nibar,
                            'nibar' => $nibar,
                            'qr_code_path' => $qrPath,
                            'ruang_pemegang' => null,
                            'kondisi' => $uUnit['kondisi'],
                            'status' => 'Tersedia'
                        ]);
                    }
                }

                if ($existingCount > $targetCount) {
                    for ($k = $targetCount; $k < $existingCount; $k++) {
                        $existingRegs[$k]->delete();
                    }
                }
            } elseif ($isAtb && $hasAtbItems) {
                $targetUnits = [];
                foreach ($data['atb_items'] as $aItem) {
                    $qty = max(1, (int)($aItem['atb_jumlah'] ?? 1));
                    $rawKondisi = strtoupper(trim((string)($aItem['atb_kondisi'] ?? 'Baik')));
                    $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');
                    $itemRuang = $aItem['atb_ruang_pemegang'] ?? ($data['ruang_pemegang_atb'] ?? ($data['ruang_pemegang'] ?? null));
                    for ($q = 0; $q < $qty; $q++) {
                        $targetUnits[] = [
                            'kondisi' => $kondisiStr,
                            'ruang_pemegang' => $itemRuang
                        ];
                    }
                }

                $targetCount = count($targetUnits);
                $existingRegs = $astap->registers()->orderBy('id')->get();
                $existingCount = $existingRegs->count();

                $kode108Clean = '153000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($data['atb_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['atb_kode_barang']);
                } elseif (!empty($data['atb_items'][0]['atb_kode_barang'])) {
                    $kode108Clean = str_replace('.', '', $data['atb_items'][0]['atb_kode_barang']);
                }

                $tahun = $astap->tahun_perolehan;

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where('astap_id', '!=', $astap->id)
                    ->where(function($q) use ($astap) {
                        if ($astap->jenis_astap_id) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $astap->jenis_astap_id));
                        }
                    })
                    ->max('no_register_int') ?? 0;
                $runningRegNum = (int) $maxRegInt;

                foreach ($targetUnits as $itemIdx => $uUnit) {
                    $runningRegNum++;
                    $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                    $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                    if ($itemIdx < $existingCount) {
                        $reg = $existingRegs[$itemIdx];
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->where('id', '!=', $reg->id)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }
                        $reg->tahun_perolehan = $tahun;
                        $reg->no_register_int = $runningRegNum;
                        $reg->no_register = $nibar;
                        $reg->nibar = $nibar;
                        $reg->qr_code_path = "/scan/{$nibar}";
                        $reg->kondisi = $uUnit['kondisi'];
                        $reg->ruang_pemegang = $uUnit['ruang_pemegang'];
                        $reg->save();
                    } else {
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }

                        $qrPath = "/scan/{$nibar}";
                        \App\Models\AstapRegister::create([
                            'astap_id' => $astap->id,
                            'tahun_perolehan' => $tahun,
                            'no_register_int' => $runningRegNum,
                            'no_register' => $nibar,
                            'nibar' => $nibar,
                            'qr_code_path' => $qrPath,
                            'ruang_pemegang' => $uUnit['ruang_pemegang'],
                            'kondisi' => $uUnit['kondisi'],
                            'status' => 'Tersedia'
                        ]);
                    }
                }

                if ($existingCount > $targetCount) {
                    for ($k = $targetCount; $k < $existingCount; $k++) {
                        $existingRegs[$k]->delete();
                    }
                }
            } else {
                // Untuk single item: sync register unit sesuai jumlah volume
                $targetCount = max(1, (int)$astap->jumlah_volume);
                $existingRegs = $astap->registers()->orderBy('id')->get();
                $existingCount = $existingRegs->count();

                $kode108Clean = '130000000000';
                if ($jenisAstapRecord && !empty($jenisAstapRecord->sub_sub_rincian_objek)) {
                    $kode108Clean = str_replace('.', '', $jenisAstapRecord->sub_sub_rincian_objek);
                } elseif (!empty($kode108Submitted)) {
                    $kode108Clean = str_replace('.', '', $kode108Submitted);
                }

                $tahun = $astap->tahun_perolehan;
                $ruangSingle = $data['ruang_pemegang'] ?? ($data['ruang_pemegang_mesin'] ?? ($data['ruang_pemegang_lainnya'] ?? ($data['ruang_pemegang_atb'] ?? null)));
                $rawKondisi = strtoupper(trim((string)($data['kondisi'] ?? ($data['mesin_kondisi'] ?? ($data['gedung_kondisi'] ?? ($data['tanah_kondisi'] ?? ($data['jaringan_kondisi'] ?? ($data['lainnya_kondisi'] ?? ($data['atb_kondisi'] ?? ($data['kdp_kondisi'] ?? 'Baik'))))))))));
                $kondisiStr = ($rawKondisi === 'KB' || $rawKondisi === 'KURANG BAIK' || $rawKondisi === 'RR' || $rawKondisi === 'RUSAK RINGAN') ? 'Kurang Baik' : (($rawKondisi === 'RB' || $rawKondisi === 'RUSAK BERAT' || $rawKondisi === 'RUSAK') ? 'Rusak Berat' : 'Baik');

                $maxRegInt = \App\Models\AstapRegister::where('tahun_perolehan', $tahun)
                    ->where('astap_id', '!=', $astap->id)
                    ->where(function($q) use ($astap) {
                        if ($astap->jenis_astap_id) {
                            $q->whereHas('astap', fn($sq) => $sq->where('jenis_astap_id', $astap->jenis_astap_id));
                        }
                    })
                    ->max('no_register_int') ?? 0;
                $runningRegNum = (int) $maxRegInt;

                for ($u = 0; $u < $targetCount; $u++) {
                    $runningRegNum++;
                    $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                    $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                    if ($u < $existingCount) {
                        $reg = $existingRegs[$u];
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->where('id', '!=', $reg->id)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }
                        $reg->tahun_perolehan = $tahun;
                        $reg->no_register_int = $runningRegNum;
                        $reg->no_register = $nibar;
                        $reg->nibar = $nibar;
                        $reg->qr_code_path = "/scan/{$nibar}";
                        $reg->ruang_pemegang = $ruangSingle;
                        $reg->kondisi = $kondisiStr;
                        $reg->save();
                    } else {
                        while (\App\Models\AstapRegister::where('nibar', $nibar)->exists()) {
                            $runningRegNum++;
                            $noRegStr = str_pad($runningRegNum, 7, '0', STR_PAD_LEFT);
                            $nibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }
                        \App\Models\AstapRegister::create([
                            'astap_id' => $astap->id,
                            'tahun_perolehan' => $tahun,
                            'no_register_int' => $runningRegNum,
                            'no_register' => $nibar,
                            'nibar' => $nibar,
                            'qr_code_path' => "/scan/{$nibar}",
                            'ruang_pemegang' => $ruangSingle,
                            'kondisi' => $kondisiStr,
                            'status' => 'Tersedia'
                        ]);
                    }
                }

                if ($existingCount > $targetCount) {
                    for ($k = $targetCount; $k < $existingCount; $k++) {
                        $existingRegs[$k]->delete();
                    }
                }
            }

            \Illuminate\Support\Facades\DB::commit();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            \Illuminate\Support\Facades\Log::error("Gagal update data ASTAP ID {$id}: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem saat memperbarui data ASTAP: ' . $e->getMessage()
            ], 500);
        }

        // Sinkronkan total faktur Belanja Barang jika aset ini berasal dari belanja barang
        if ($astap->belanjaBarang) {
            $newFakturTotal = (float) $astap->belanjaBarang->astaps()
                ->where('is_deleted', 0)
                ->sum('total_realisasi');
            $astap->belanjaBarang->update(['total_pembelian' => $newFakturTotal]);
        }

        // Kirim Notifikasi Sistem ke Admin & Super Admin saat Terjadi Perubahan ASTAP
        try {
            \App\Services\NotificationService::sendToAdminAndMaster(
                "Aset Diperbarui: {$astap->nama_barang}",
                "{$astap->jumlah_volume} {$astap->satuan} • " . ($astap->tahun_perolehan ?: date('Y')),
                'astap',
                route('astap.index', ['astap_id' => $astap->id]) . '#tabel-astap'
            );
        } catch (\Throwable $e) {
            \Log::warning("Gagal kirim notif astap update: " . $e->getMessage());
        }

        session()->flash('success', 'Data ASTAP "' . ($astap->nama_barang ?? 'Aset Tetap') . '" berhasil diperbarui.');
        return response()->json(['success' => true, 'message' => 'Data ASTAP berhasil diperbarui!']);
    }

    /**
     * Hapus Data ASTAP (Soft Delete)
     */
    public function destroy($id)
    {
            if (!auth()->user()->canDo('astap', 'delete')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses Ditolak: Akun Anda tidak memiliki wewenang untuk menghapus Data ASTAP.'
                ], 403);
            }

            $astap = \App\Models\Astap::with('registers.unit')->find($id);
            if (!$astap) {
                return response()->json(['success' => false, 'message' => 'Data ASTAP tidak ditemukan.'], 404);
            }

            // Validasi Proteksi Kemitraan: Cegah penghapusan aset yang sedang aktif dalam perjanjian kemitraan / objek pemanfaatan
            $activeKemitraan = \App\Models\AstapKemitraan::where('is_deleted', 0)
                ->where(function ($q) use ($astap) {
                    $q->where('astap_id', $astap->id)
                      ->orWhere('objek_astap_id', $astap->id);
                })
                ->whereNotIn('status_konsesi', ['Dikembalikan ke Rekanan', 'Dibatalkan', 'Selesai / Reklasifikasi', 'Selesai'])
                ->first();

            if ($activeKemitraan) {
                $isObjek = ($activeKemitraan->objek_astap_id == $astap->id && $activeKemitraan->astap_id != $astap->id);
                $peran = $isObjek ? 'objek pemanfaatan aset mitra' : 'perjanjian kerja sama kemitraan aktif';
                return response()->json([
                    'success' => false,
                    'is_blocked' => true,
                    'action_url' => '/master/kemitraan',
                    'action_text' => 'Buka Menu Kemitraan',
                    'message' => "Aset \"{$astap->nama_barang}\" tidak dapat dihapus karena masih terikat sebagai {$peran} (Nomor PKS: {$activeKemitraan->nomor_pks}). Silakan selesaikan atau batalkan status kemitraannya terlebih dahulu di menu Kemitraan."
                ], 422);
            }

            // Validasi Proteksi Mutasi Keluar OPD: Cegah penghapusan aset yang memiliki riwayat serah terima keluar ke OPD lain
            $hasMutasiKeluar = $astap->mutasiEksternals()->where('tipe', 'keluar')->where('status', '!=', 'Dibatalkan')->exists()
                || $astap->registers()->where('status', 'Mutasi Keluar OPD')->exists()
                || $astap->jenis_reklas === 'MUTASI_EKSTERNAL';

            if ($hasMutasiKeluar) {
                $mutasiKeluar = $astap->mutasiEksternals()->where('tipe', 'keluar')->where('status', '!=', 'Dibatalkan')->first();
                $opdTujuan = $mutasiKeluar?->opd_tujuan ?: 'SKPD / OPD Luar';
                $noBast = $mutasiKeluar?->nomor_bamb ?: '-';
                return response()->json([
                    'success' => false,
                    'is_blocked' => true,
                    'action_url' => '/mutasi-aset/eksternal',
                    'action_text' => 'Buka Menu Mutasi Eksternal',
                    'message' => "Aset \"{$astap->nama_barang}\" tidak dapat dihapus karena memiliki rekam jejak resmi Berita Acara Mutasi Keluar ke {$opdTujuan} (BAST No: {$noBast}). Jika penyerahan ini keliru atau dibatalkan, silakan lakukan pembatalan mutasi terlebih dahulu di menu Mutasi Eksternal."
                ], 422);
            }

            $namaBarang = $astap->nama_barang ?? 'Aset Tetap';
            $tahun = $astap->tahun_perolehan ?: date('Y');
            $vol = $astap->jumlah_volume . ' ' . ($astap->satuan ?: 'Unit');
            $user = auth()->user();
            $deleterName = $user ? ($user->name . ' (' . ucfirst($user->role ?? 'user') . ')') : 'Administrator';

            \Illuminate\Support\Facades\DB::transaction(function () use ($astap, $deleterName, $user) {
                $astap->softDelete();
                $astap->registers()->update([
                    'is_deleted'    => 1,
                    'deleted_by'    => $deleterName,
                    'deleted_by_id' => $user?->id,
                    'deleted_at'    => now(),
                ]);
                if ($astap->mutasiEksternal) {
                    $astap->mutasiEksternal->softDelete();
                }
                if ($astap->kemitraan) {
                    $astap->kemitraan->softDelete();
                }
                // Soft delete Hibah jika ada
                if ($astap->hibahs) {
                    foreach ($astap->hibahs as $h) {
                        $h->softDelete();
                    }
                }
                if ($astap->hibah) {
                    $astap->hibah->softDelete();
                }
                \App\Models\AstapReklas::where('astap_id', $astap->id)->update([
                    'is_deleted'    => 1,
                    'deleted_by'    => $deleterName,
                    'deleted_by_id' => $user?->id,
                    'deleted_at'    => now(),
                ]);
            });

            // Kirim Notifikasi Sistem saat Terjadi Penghapusan ASTAP
            try {
                \App\Services\NotificationService::sendToAdminAndMaster(
                    "Aset Dihapus (Soft Delete): {$namaBarang}",
                    "{$vol} • {$tahun}",
                    'astap',
                    route('recycle_bin.index', ['tab' => 'belanja_modal', 'search' => $namaBarang]) . '#tabel-recycle-bin'
                );
            } catch (\Throwable $e) {
                \Log::warning("Gagal kirim notif astap delete: " . $e->getMessage());
            }

            session()->flash('success', 'Data ASTAP berhasil dipindahkan ke tong sampah.');
            return response()->json(['success' => true, 'message' => 'Data ASTAP berhasil dipindahkan ke tong sampah.']);
    }

    /**
     * Penghapusan Resmi Aset Tetap berdasarkan SK Penghapusan (Masuk Recycle Bin dengan tipe_hapus = 'sk_penghapusan')
     * Mendukung multi-barang (2+ barang sekaligus) dalam satu Nomor SK Penghapusan.
     */
    public function storeSkPenghapusan(Request $request)
    {
        if (!auth()->user()->canDo('astap', 'delete')) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Akun Anda tidak memiliki wewenang untuk melakukan penghapusan Data ASTAP.'
            ], 403);
        }

        // Normalisasi payload agar mendukung multi-item (items[]) maupun single-item (astap_id)
        $rawItems = $request->input('items');
        if (empty($rawItems) && $request->filled('astap_id')) {
            $rawItems = [[
                'astap_id'     => $request->input('astap_id'),
                'register_ids' => $request->input('register_ids', []),
            ]];
            $request->merge(['items' => $rawItems]);
        }

        $todayWib = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();

        $validated = $request->validate([
            'nomor_sk'                => 'required|string|max:255',
            'tanggal_sk'              => ['required', 'date', 'before_or_equal:' . $todayWib],
            'alasan_sk'               => 'required|string|max:1000',
            'items'                   => 'required|array|min:1',
            'items.*.astap_id'        => 'required|integer|exists:astaps,id',
            'items.*.register_ids'    => 'nullable|array',
            'items.*.register_ids.*'  => 'integer',
        ], [
            'nomor_sk.required'          => 'Nomor SK Penghapusan wajib diisi.',
            'tanggal_sk.required'        => 'Tanggal SK Penghapusan wajib diisi.',
            'tanggal_sk.date'            => 'Format Tanggal SK Penghapusan tidak valid.',
            'tanggal_sk.before_or_equal' => 'Tanggal SK Penghapusan tidak boleh melebihi hari ini (Waktu Indonesia Barat).',
            'alasan_sk.required'         => 'Alasan Penghapusan aset wajib diisi.',
            'items.required'             => 'Pilih minimal satu aset tetap yang akan dihapuskan.',
            'items.min'                  => 'Pilih minimal satu aset tetap yang akan dihapuskan.',
        ]);

        $nomorSk = trim($validated['nomor_sk']);
        $tanggalSk = $validated['tanggal_sk'];
        $alasanSk = trim($validated['alasan_sk']);
        $user = auth()->user();
        $deleterName = $user ? ($user->name . ' (' . ucfirst($user->role ?? 'user') . ')') : 'Administrator';

        // Validasi seluruh barang yang dipilih sebelum eksekusi transaksi
        $preparedItems = [];
        $seenAstapIds = [];
        foreach ($validated['items'] as $itemInput) {
            $astapId = (int) $itemInput['astap_id'];
            if (isset($seenAstapIds[$astapId])) {
                continue;
            }
            $seenAstapIds[$astapId] = true;

            $astap = \App\Models\Astap::with(['registers.unit', 'mutasiEksternals', 'kemitraan', 'hibahs', 'hibah'])->find($astapId);
            if (!$astap || (int) $astap->is_deleted === 1) {
                return response()->json(['success' => false, 'message' => 'Salah satu data ASTAP aktif tidak ditemukan atau sudah dihapus.'], 404);
            }

            $activeKemitraan = \App\Models\AstapKemitraan::where('is_deleted', 0)
                ->where(function ($q) use ($astap) {
                    $q->where('astap_id', $astap->id)
                      ->orWhere('objek_astap_id', $astap->id);
                })
                ->whereNotIn('status_konsesi', ['Dikembalikan ke Rekanan', 'Dibatalkan', 'Selesai / Reklasifikasi', 'Selesai'])
                ->first();

            if ($activeKemitraan) {
                $isObjek = ($activeKemitraan->objek_astap_id == $astap->id && $activeKemitraan->astap_id != $astap->id);
                $peran = $isObjek ? 'objek pemanfaatan aset mitra' : 'perjanjian kerja sama kemitraan aktif';
                return response()->json([
                    'success' => false,
                    'is_blocked' => true,
                    'action_url' => '/master/kemitraan',
                    'action_text' => 'Buka Menu Kemitraan',
                    'message' => "Aset \"{$astap->nama_barang}\" tidak dapat dihapuskan karena masih terikat sebagai {$peran} (Nomor PKS: {$activeKemitraan->nomor_pks})."
                ], 422);
            }

            $hasMutasiKeluar = $astap->mutasiEksternals()->where('tipe', 'keluar')->where('status', '!=', 'Dibatalkan')->exists()
                || $astap->registers()->where('status', 'Mutasi Keluar OPD')->exists()
                || $astap->jenis_reklas === 'MUTASI_EKSTERNAL';

            if ($hasMutasiKeluar) {
                return response()->json([
                    'success' => false,
                    'is_blocked' => true,
                    'action_url' => '/mutasi-aset/eksternal',
                    'action_text' => 'Buka Menu Mutasi Eksternal',
                    'message' => "Aset \"{$astap->nama_barang}\" tidak dapat dihapuskan karena memiliki rekam jejak Mutasi Keluar OPD."
                ], 422);
            }

            $activeRegisters = $astap->registers()->where('is_deleted', 0)->get();
            $requestedIds = collect($itemInput['register_ids'] ?? [])->map(fn($id) => (int) $id)->filter()->unique()->values();

            if ($activeRegisters->isEmpty()) {
                $targetRegisterIds = collect();
                $isFullDelete = true;
            } else {
                if ($requestedIds->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => "Pilih minimal satu unit register NIBAR untuk aset \"{$astap->nama_barang}\"."
                    ], 422);
                }
                $validIds = $activeRegisters->pluck('id')->intersect($requestedIds)->values();
                if ($validIds->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => "Unit register NIBAR yang dipilih untuk \"{$astap->nama_barang}\" tidak valid atau sudah tidak aktif."
                    ], 422);
                }
                $targetRegisterIds = $validIds;
                $isFullDelete = ($validIds->count() >= $activeRegisters->count());
            }

            $preparedItems[] = [
                'astap'        => $astap,
                'isFullDelete' => $isFullDelete,
                'registerIds'  => $targetRegisterIds,
            ];
        }

        $results = [];
        \Illuminate\Support\Facades\DB::transaction(function () use ($preparedItems, $nomorSk, $tanggalSk, $alasanSk, $deleterName, $user, &$results) {
            $skMeta = [
                'tipe_hapus'             => 'sk_penghapusan',
                'nomor_sk_penghapusan'   => $nomorSk,
                'tanggal_sk_penghapusan' => $tanggalSk,
                'alasan_sk_penghapusan'  => $alasanSk,
            ];

            foreach ($preparedItems as $entry) {
                /** @var \App\Models\Astap $astap */
                $astap = $entry['astap'];
                $isFullDelete = $entry['isFullDelete'];
                $targetRegisterIds = $entry['registerIds'];

                if ($isFullDelete) {
                    $astap->softDelete();
                    $astap->update($skMeta);

                    $astap->registers()->where('is_deleted', 0)->update(array_merge([
                        'is_deleted'    => 1,
                        'deleted_by'    => $deleterName,
                        'deleted_by_id' => $user?->id,
                        'deleted_at'    => now(),
                    ], $skMeta));

                    if ($astap->mutasiEksternal) {
                        $astap->mutasiEksternal->softDelete();
                    }
                    if ($astap->kemitraan) {
                        $astap->kemitraan->softDelete();
                    }
                    if ($astap->hibahs) {
                        foreach ($astap->hibahs as $h) {
                            $h->softDelete();
                        }
                    }
                    if ($astap->hibah) {
                        $astap->hibah->softDelete();
                    }
                    \App\Models\AstapReklas::where('astap_id', $astap->id)->update([
                        'is_deleted'    => 1,
                        'deleted_by'    => $deleterName,
                        'deleted_by_id' => $user?->id,
                        'deleted_at'    => now(),
                    ]);
                } else {
                    \App\Models\AstapRegister::whereIn('id', $targetRegisterIds->all())
                        ->where('astap_id', $astap->id)
                        ->update(array_merge([
                            'is_deleted'    => 1,
                            'deleted_by'    => $deleterName,
                            'deleted_by_id' => $user?->id,
                            'deleted_at'    => now(),
                        ], $skMeta));

                    $remainingCount = $astap->registers()->where('is_deleted', 0)->count();
                    $totalRegsCount = max(1, $astap->registers()->count());
                    $baseTotal = (float) ($astap->total_realisasi ?: ($astap->jumlah_anggaran ?: 0));
                    $unitVal = (float) ($astap->harga_satuan ?: ($baseTotal / $totalRegsCount));

                    $astap->jumlah_volume = $remainingCount;
                    $astap->total_realisasi = max(0, $unitVal * $remainingCount);
                    if ($astap->jumlah_anggaran > 0) {
                        $astap->jumlah_anggaran = $astap->total_realisasi;
                    }
                    $astap->save();
                }

                $results[] = [
                    'astap_id'     => $astap->id,
                    'mode'         => $isFullDelete ? 'full' : 'partial',
                    'register_ids' => $targetRegisterIds->all(),
                ];
            }
        });

        $itemCount = count($results);
        $firstNama = $preparedItems[0]['astap']->nama_barang ?? 'Aset Tetap';
        $summaryTitle = $itemCount === 1 ? $firstNama : "{$itemCount} Jenis Aset ({$firstNama}, dll.)";

        try {
            \App\Services\NotificationService::sendToAdminAndMaster(
                "SK Penghapusan Aset: {$summaryTitle}",
                "SK: {$nomorSk} • Tanggal: {$tanggalSk}",
                'astap',
                route('recycle_bin.index', ['tab' => 'sk_penghapusan', 'search' => $nomorSk]) . '#tabel-recycle-bin'
            );
        } catch (\Throwable $e) {
            \Log::warning("Gagal kirim notif SK Penghapusan: " . $e->getMessage());
        }

        $msg = $itemCount === 1
            ? "Aset \"{$firstNama}\" berhasil dihapuskan berdasarkan SK No. {$nomorSk} dan dipindahkan ke Recycle Bin (Tab SK Penghapusan)."
            : "{$itemCount} barang berhasil dihapuskan berdasarkan SK No. {$nomorSk} dan dipindahkan ke Recycle Bin (Tab SK Penghapusan).";

        return response()->json([
            'success' => true,
            'mode'    => $results[0]['mode'] ?? 'full',
            'results' => $results,
            'message' => $msg,
        ]);
    }

    /**
     * Pulihkan Data ASTAP dari Recycle Bin
     */
    public function restore($id)
    {
            $astap = \App\Models\Astap::findOrFail($id);
            $namaBarang = $astap->nama_barang ?? 'Aset Tetap';
            \Illuminate\Support\Facades\DB::transaction(function () use ($astap) {
                $astap->restoreData();
                $astap->update([
                    'tipe_hapus'             => null,
                    'nomor_sk_penghapusan'   => null,
                    'tanggal_sk_penghapusan' => null,
                    'alasan_sk_penghapusan'  => null,
                ]);
                $astap->registers()->update([
                    'is_deleted'             => 0,
                    'deleted_by'             => null,
                    'deleted_by_id'          => null,
                    'deleted_at'             => null,
                    'tipe_hapus'             => null,
                    'nomor_sk_penghapusan'   => null,
                    'tanggal_sk_penghapusan' => null,
                    'alasan_sk_penghapusan'  => null,
                ]);
                if ($astap->mutasiEksternal) {
                    $astap->mutasiEksternal->restoreData();
                }
                // Pulihkan data kemitraan terkait jika ada
                \App\Models\AstapKemitraan::where('astap_id', $astap->id)
                    ->where('is_deleted', 1)
                    ->update([
                        'is_deleted'    => 0,
                        'deleted_by'    => null,
                        'deleted_by_id' => null,
                        'deleted_at'    => null,
                    ]);
                $astap->jumlah_volume = max(1, $astap->registers()->where('is_deleted', 0)->count());
                $astap->save();
            });
            $msg = "Data ASTAP \"{$namaBarang}\" berhasil dipulihkan ke katalog aktif.";
            session()->flash('success', $msg);
            return response()->json(['success' => true, 'message' => $msg]);
    }

    /**
     * Update Data Register NIBAR
     */
    public function updateRegister(Request $request, $id)
    {
            if (!in_array(auth()->user()->role ?? '', ['master_admin', 'admin'])) {
                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk mengubah register ASTAP.'], 403);
            }
            $reg = \App\Models\AstapRegister::with(['astap.registers', 'astap.kemitraan'])->find($id);
            if (!$reg) {
                return response()->json(['success' => false, 'message' => 'Register tidak ditemukan.'], 404);
            }
            $isAstapHibahKeluar = $reg->astap && ($reg->astap->jenis_reklas === 'HIBAH_KELUAR' || $reg->astap->status_barang === 'Dihibahkan');
            $isAstapKemitraanReturned = $reg->astap && in_array($reg->astap->kemitraan?->status_konsesi ?? '', ['Dikembalikan ke Rekanan', 'Dibatalkan']);
            if (in_array($reg->status, ['Dihibahkan', 'Dikembalikan ke Rekanan', 'Mutasi Keluar OPD'], true) || $isAstapHibahKeluar || $isAstapKemitraanReturned) {
                return response()->json([
                    'success' => false,
                    'message' => "Unit register ini berstatus non-aktif/telah keluar dari RSUD atau menjadi milik mitra dan terkunci permanen dari perubahan kondisi."
                ], 422);
            }
            $stats = [];
            \Illuminate\Support\Facades\DB::transaction(function() use ($reg, $request, &$stats) {
                $data = $request->all();
                if (isset($data['ruang_pemegang'])) $reg->ruang_pemegang = $data['ruang_pemegang'];
                if (isset($data['kondisi'])) {
                    $rawK = trim((string)$data['kondisi']);
                    $normalizedK = ($rawK === 'KB' || $rawK === 'Kurang Baik' || $rawK === 'RR' || $rawK === 'Rusak Ringan') ? 'Kurang Baik' : (($rawK === 'RB' || $rawK === 'Rusak Berat' || $rawK === 'Rusak') ? 'Rusak Berat' : 'Baik');
                    $reg->kondisi = $normalizedK;
                }
                if (isset($data['unit_id'])) $reg->unit_id = $data['unit_id'];
                $reg->save();

                // Sinkronisasi kondisi ke parent ASTAP dan spesifikasi_json
                $astap = $reg->astap;
                if ($astap) {
                    $allRegs = $astap->registers()->get();
                    $totalRegs = $allRegs->count();
                    $baikCount = $allRegs->where('kondisi', 'Baik')->count();
                    $kbCount = $allRegs->whereIn('kondisi', ['Kurang Baik', 'KB', 'Rusak Ringan', 'RR'])->count();
                    $rbCount = $allRegs->whereIn('kondisi', ['Rusak Berat', 'Rusak', 'RB'])->count();

                    $dominan = ($baikCount >= $kbCount && $baikCount >= $rbCount) ? 'Baik'
                        : (($kbCount >= $rbCount) ? 'Kurang Baik' : 'Rusak Berat');

                    $stats = [
                        'total' => $totalRegs,
                        'baik' => $baikCount,
                        'kurang_baik' => $kbCount,
                        'rusak_berat' => $rbCount,
                        'pct_baik' => $totalRegs > 0 ? round($baikCount / $totalRegs * 100) : 0,
                        'pct_kb' => $totalRegs > 0 ? round($kbCount / $totalRegs * 100) : 0,
                        'pct_rb' => $totalRegs > 0 ? round($rbCount / $totalRegs * 100) : 0,
                        'kondisi_dominan' => $dominan,
                    ];

                    $spec = $astap->spesifikasi_json ?? [];
                    if (is_array($spec)) {
                        $spec['kondisi'] = $dominan;
                        $spec['kondisi_stats'] = $stats;
                        $astap->spesifikasi_json = $spec;
                    }
                    $astap->save();
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Data register NIBAR berhasil diperbarui!',
                'kondisi' => $reg->kondisi,
                'stats' => $stats
            ]);
    }

    /**
     * Hapus Data Register NIBAR (Soft Delete)
     */
    public function destroyRegister($id)
    {
            if (!in_array(auth()->user()->role ?? '', ['master_admin', 'admin'])) {
                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk menghapus register ASTAP.'], 403);
            }
            $reg = \App\Models\AstapRegister::with(['astap.registers', 'unit'])->find($id);
            if ($reg) {
                // 1. Validasi Proteksi Riwayat Transaksi: Cek apakah NIBAR pernah didistribusikan atau dimutasi
                $hasDistribusi = \App\Models\DistribusiItemRegister::where('astap_register_id', $reg->id)->exists();
                $hasMutasi = \App\Models\AstapMutasiRegister::where('astap_register_id', $reg->id)->exists();

                if ($hasDistribusi || $hasMutasi) {
                    $reason = $hasDistribusi ? 'telah resmi diserahterimakan via BAST Distribusi' : 'memiliki riwayat mutasi aset';
                    return response()->json([
                        'success' => false,
                        'is_blocked' => true,
                        'action_url' => '/mutasi-aset',
                        'action_text' => 'Ajukan Mutasi Aset',
                        'message' => "Penghapusan ditolak: Unit NIBAR \"{$reg->nibar}\" {$reason}. Demi integritas dokumen pertanggungjawaban aset daerah, NIBAR yang memiliki riwayat transaksi tidak boleh dihapus. Silakan lakukan mutasi aset atau ubah kondisinya.",
                    ], 422);
                }

                $astap = $reg->astap;
                $nibar = $reg->nibar ?: $reg->no_register;
                $nama = $astap?->nama_barang ?? 'Aset ASTAP';
                $astapAutoDeleted = false;
                $hasOtherActiveBelanjaItems = false;
                $spec = null;

                // 2. Lakukan Soft Delete & Sinkronisasi di dalam DB Transaction
                \Illuminate\Support\Facades\DB::transaction(function() use ($reg, $astap, &$astapAutoDeleted, &$spec, &$hasOtherActiveBelanjaItems) {
                    // Lepaskan string NIBAR dengan prefix DEL_ agar tidak membentur unique index MySQL dan slot nomor bisa dirapikan
                    $origNibar = $reg->nibar ?: $reg->no_register;
                    if ($origNibar && !str_starts_with($origNibar, 'DEL_')) {
                        $reg->nibar = substr("DEL_{$reg->id}_{$origNibar}", 0, 60);
                        $reg->no_register = substr("DEL_{$reg->id}_" . ($reg->no_register ?: $origNibar), 0, 60);
                    }
                    $reg->softDelete();

                    if ($astap) {
                        $newCount = $astap->registers()->where('is_deleted', 0)->count();

                        // Jika register terakhir habis → soft delete master ASTAP sekalian beserta dokumen PKS / transaksi terkait
                        if ($newCount === 0) {
                            $user = auth()->user();
                            $deleterName = $user ? ($user->name . ' (' . ucfirst($user->role ?? 'user') . ')') : 'Administrator';
                            $deleterId = $user?->id;
                            $now = now();

                            $astap->softDelete('Semua unit register NIBAR telah dihapus — master ASTAP otomatis dipindahkan ke Recycle Bin.');
                            if ($astap->mutasiEksternal) {
                                $astap->mutasiEksternal->softDelete();
                            }

                            // 1. Soft delete Kemitraan PKS terkait jika ada
                            $kemitraans = \App\Models\AstapKemitraan::where('astap_id', $astap->id)
                                ->orWhere('objek_astap_id', $astap->id)
                                ->get();
                            foreach ($kemitraans as $km) {
                                $km->softDelete();
                            }

                            // 2. Soft delete Belanja Modal jika ada
                            if ($astap->belanjaModal) {
                                $astap->belanjaModal->softDelete();
                            }

                            // 3. Soft delete Belanja Barang jika ada dan tidak ada item aktif lainnya
                            if ($astap->belanjaBarang) {
                                $hasOtherActiveBelanjaItems = $astap->belanjaBarang->astaps()
                                    ->where('id', '!=', $astap->id)
                                    ->where('is_deleted', 0)
                                    ->exists();
                                if (!$hasOtherActiveBelanjaItems) {
                                    $astap->belanjaBarang->softDelete();
                                } else {
                                    $newFakturTotal = (float) $astap->belanjaBarang->astaps()
                                        ->where('id', '!=', $astap->id)
                                        ->where('is_deleted', 0)
                                        ->sum('total_realisasi');
                                    $astap->belanjaBarang->update(['total_pembelian' => $newFakturTotal]);
                                }
                            }

                            // 4. Soft delete Hibah jika ada
                            if ($astap->hibahs) {
                                foreach ($astap->hibahs as $h) {
                                    $h->softDelete();
                                }
                            }
                            if ($astap->hibah) {
                                $astap->hibah->softDelete();
                            }
                            \App\Models\AstapHibah::where('astap_id', $astap->id)->update([
                                'is_deleted'    => 1,
                                'deleted_by'    => $deleterName,
                                'deleted_by_id' => $deleterId,
                                'deleted_at'    => $now,
                            ]);

                            // 5. Soft delete Riwayat Reklasifikasi terkait jika ada
                            \App\Models\AstapReklas::where('astap_id', $astap->id)->update([
                                'is_deleted'    => 1,
                                'deleted_by'    => $deleterName,
                                'deleted_by_id' => $deleterId,
                                'deleted_at'    => $now,
                            ]);

                            $astapAutoDeleted = true;
                            $spec = $astap->spesifikasi_json ?? [];
                        } else {
                            $astap->jumlah_volume = $newCount;
                            $astap->total_realisasi = $newCount * (float) $astap->harga_satuan;
                            if ($astap->jumlah_anggaran > 0) {
                                $astap->jumlah_anggaran = $astap->total_realisasi;
                            }

                            // Sinkronkan juga total faktur Belanja Barang jika aset terikat faktur
                            if ($astap->belanjaBarang) {
                                $newFakturTotal = (float) $astap->belanjaBarang->astaps()
                                    ->where('is_deleted', 0)
                                    ->sum('total_realisasi');
                                $astap->belanjaBarang->update(['total_pembelian' => $newFakturTotal]);
                            }

                            // Sinkronkan juga volume PKS Kemitraan jika aset ini terikat kontrak
                            \App\Models\AstapKemitraan::where('astap_id', $astap->id)
                                ->update(['jumlah_volume' => $newCount]);

                            // Sinkronkan juga volume Hibah jika aset ini berasal dari hibah
                            \App\Models\AstapHibah::where('astap_id', $astap->id)
                                ->update(['jumlah_volume' => $newCount]);

                            $allRegs = $astap->registers()->where('is_deleted', 0)->get();
                            $totalRegs = $allRegs->count();
                            $baikCount = $allRegs->where('kondisi', 'Baik')->count();
                            $kbCount = $allRegs->whereIn('kondisi', ['Kurang Baik', 'KB', 'Rusak Ringan', 'RR'])->count();
                            $rbCount = $allRegs->whereIn('kondisi', ['Rusak Berat', 'Rusak', 'RB'])->count();
                            $dominan = ($baikCount >= $kbCount && $baikCount >= $rbCount) ? 'Baik'
                                : (($kbCount >= $rbCount) ? 'Kurang Baik' : 'Rusak Berat');

                            $spec = $astap->spesifikasi_json ?? [];
                            if (is_array($spec)) {
                                $spec['kondisi'] = $dominan;
                                $spec['kondisi_stats'] = [
                                    'total' => $totalRegs,
                                    'baik' => $baikCount,
                                    'kurang_baik' => $kbCount,
                                    'rusak_berat' => $rbCount,
                                    'pct_baik' => $totalRegs > 0 ? round($baikCount / $totalRegs * 100) : 0,
                                    'pct_kb' => $totalRegs > 0 ? round($kbCount / $totalRegs * 100) : 0,
                                    'pct_rb' => $totalRegs > 0 ? round($rbCount / $totalRegs * 100) : 0,
                                    'kondisi_dominan' => $dominan,
                                ];

                                // Sinkronisasi volume pada repeater items agar selalu seimbang dan akurat dengan register aktif
                                $repeatersConfig = [
                                    'tanah_items'    => ['name' => 'tanah_nama_barang', 'qty' => ['tanah_jumlah_barang', 'tanah_jumlah_bidang']],
                                    'mesin_items'    => ['name' => 'mesin_nama_barang', 'qty' => ['mesin_jumlah_barang']],
                                    'gedung_items'   => ['name' => 'gedung_nama_barang', 'qty' => ['gedung_jumlah_bangunan']],
                                    'jaringan_items' => ['name' => 'jaringan_nama_barang', 'qty' => ['jaringan_jumlah', 'jaringan_jumlah_barang']],
                                    'lainnya_items'  => ['name' => 'lainnya_nama_barang', 'qty' => ['lainnya_jumlah_barang']],
                                    'atb_items'      => ['name' => 'atb_nama_barang', 'qty' => ['atb_jumlah']],
                                    'kdp_items'      => ['name' => 'kdp_nama_barang', 'qty' => ['kdp_jumlah_bangunan']],
                                ];

                                $activeRegs = $astap->registers()->where('is_deleted', 0)->get();
                                $activeCounts = $activeRegs->groupBy(fn($r) => trim((string)$r->nama_barang))->map->count();

                                foreach ($repeatersConfig as $itemsKey => $cfg) {
                                    if (!empty($spec[$itemsKey]) && is_array($spec[$itemsKey])) {
                                        $nameKey = $cfg['name'];
                                        $qtyKeys = $cfg['qty'];
                                        $syncedItems = [];

                                        foreach ($spec[$itemsKey] as $it) {
                                            $itemName = trim((string)($it[$nameKey] ?? ''));
                                            $activeQtyKey = $qtyKeys[0];
                                            foreach ($qtyKeys as $qk) {
                                                if (isset($it[$qk])) {
                                                    $activeQtyKey = $qk;
                                                    break;
                                                }
                                            }

                                            if ($activeCounts->has($itemName)) {
                                                $matchedCount = $activeCounts->get($itemName);
                                                if ($matchedCount > 0) {
                                                    $it[$activeQtyKey] = $matchedCount;
                                                    $syncedItems[] = $it;
                                                }
                                            } else {
                                                $syncedItems[] = $it;
                                            }
                                        }

                                        if (!empty($syncedItems)) {
                                            $spec[$itemsKey] = $syncedItems;
                                        }
                                    }
                                }

                                $astap->spesifikasi_json = $spec;
                            }
                            $astap->save();
                        }
                    }
                });

                // Kirim Notifikasi Sistem
                try {
                    $isKemitraan = ($astap?->sumber_dana === 'kemitraan') || !empty($astap?->kemitraan) || str_starts_with((string) $astap?->kode_108, '1.5.2');
                    $paketLabel = $isKemitraan ? 'Dokumen PKS Kemitraan' : 'Paket ASTAP';

                    $notifTitle = $astapAutoDeleted
                        ? "{$paketLabel} Dipindahkan ke Recycle Bin: {$nama}"
                        : "Unit Register Dihapus: {$nibar}";
                    $notifBody = $astapAutoDeleted
                        ? "{$nama} • Semua NIBAR habis — {$paketLabel} otomatis ke Recycle Bin"
                        : "{$nama} • Register {$nibar} dihapus";
                    \App\Services\NotificationService::sendToAdminAndMaster(
                        $notifTitle,
                        $notifBody,
                        'astap',
                        ($astapAutoDeleted ?? false)
                            ? route('recycle_bin.index', ['tab' => ($isKemitraan ? 'kemitraan' : 'belanja_modal'), 'search' => $nama]) . '#tabel-recycle-bin'
                            : route('astap.index', ['astap_id' => $astap?->id]) . '#tabel-astap'
                    );
                } catch (\Throwable $e) {
                    \Log::warning("Gagal kirim notif register delete: " . $e->getMessage());
                }
            }
            $isKemitraan = ($astap?->sumber_dana === 'kemitraan') || !empty($astap?->kemitraan) || str_starts_with((string) $astap?->kode_108, '1.5.2');
            $namaPaket = $isKemitraan ? "Dokumen Kontrak / PKS Kemitraan \"{$nama}\"" : "Paket pengadaan ASTAP \"{$nama}\"";

            if ($astapAutoDeleted ?? false) {
                if ($astap && $astap->belanjaBarang && ($hasOtherActiveBelanjaItems ?? false)) {
                    $responseMessage = "Barang \"{$nama}\" (seluruh unit register habis) berhasil dipindahkan ke Recycle Bin. Faktur tetap aktif untuk item barang lainnya.";
                } else {
                    $responseMessage = "Unit NIBAR terakhir dihapus. {$namaPaket} otomatis dipindahkan ke Pusat Data Terhapus (Recycle Bin).";
                }
            } else {
                $responseMessage = 'Unit register NIBAR berhasil dipindahkan ke Pusat Data Terhapus (Recycle Bin).';
            }

            session()->flash('success', $responseMessage);
            return response()->json([
                'success'            => true,
                'message'            => $responseMessage,
                'astap_auto_deleted' => $astapAutoDeleted ?? false,
                'astap_id'           => $astap->id ?? null,
                'stats'              => isset($spec) && isset($spec['kondisi_stats']) ? $spec['kondisi_stats'] : null,
                'spesifikasi_json'   => $spec ?? null,
            ]);
    }

    /**
     * Urutkan dan susun ulang NIBAR (Resequence)
     */
    public function resequenceNibar(Request $request)
    {
            $tahun = $request->input('tahun', 'all');
            $category = $request->input('category', 'all');
            $astapId = $request->input('astap_id');

            // 0. Self-heal: Lepaskan string NIBAR pada data register yang sudah terhapus (soft-deleted)
            // agar tidak membentur index UNIQUE di MySQL dan tidak mengunci nomor urut aktif
            \App\Models\AstapRegister::where('is_deleted', 1)
                ->where('nibar', 'not like', 'DEL_%')
                ->each(function($delReg) {
                    $origNibar = $delReg->nibar ?: $delReg->no_register;
                    if ($origNibar) {
                        $delReg->update([
                            'nibar'       => substr("DEL_{$delReg->id}_{$origNibar}", 0, 60),
                            'no_register' => substr("DEL_{$delReg->id}_" . ($delReg->no_register ?: $origNibar), 0, 60),
                        ]);
                    }
                });

            $query = \App\Models\Astap::where('is_deleted', 0)
                ->with(['registers' => fn($q) => $q->where('is_deleted', 0)->orderBy('no_register_int', 'asc')->orderBy('id', 'asc'), 'jenisAstap']);

            if ($astapId) {
                $target = \App\Models\Astap::find($astapId);
                if (!$target) {
                    return response()->json(['success' => false, 'message' => 'Data ASTAP tidak ditemukan.'], 404);
                }
                $query->where('tahun_perolehan', $target->tahun_perolehan);
                if ($target->jenis_astap_id) {
                    $query->where('jenis_astap_id', $target->jenis_astap_id);
                } else {
                    $query->where('id', $target->id);
                }
            } else {
                if ($tahun !== 'all' && !empty($tahun)) {
                    $query->where('tahun_perolehan', $tahun);
                }
                if ($category !== 'all' && !empty($category)) {
                    $prefix = match($category) {
                        'KIB A' => '1.3.1',
                        'KIB B' => '1.3.2',
                        'KIB C' => '1.3.3',
                        'KIB D' => '1.3.4',
                        'KIB E' => '1.3.5',
                        'KIB F' => '1.3.6',
                        'ATB'   => '1.5.3',
                        default => null
                    };
                    if ($prefix) {
                        $query->whereHas('jenisAstap', function($q) use ($prefix) {
                            $q->where('kode_kelompok', 'like', $prefix . '%')
                              ->orWhere('kode', 'like', $prefix . '%')
                              ->orWhere('sub_sub_rincian_objek', 'like', $prefix . '%');
                        });
                    }
                }
            }

            $allAstaps = $query->get();
            if ($allAstaps->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Tidak ada data register pada filter yang dipilih.',
                    'count' => 0
                ]);
            }

            // Group ASTAPs by (tahun_perolehan, jenis_astap_id)
            $grouped = $allAstaps->groupBy(function($item) {
                return ($item->tahun_perolehan ?? '2026') . '_' . ($item->jenis_astap_id ?? 0);
            });

            $twOrder = ['TW I' => 1, 'TW 1' => 1, 'TW II' => 2, 'TW 2' => 2, 'TW III' => 3, 'TW 3' => 3, 'TW IV' => 4, 'TW 4' => 4];
            $totalUpdated = 0;

            \Illuminate\Support\Facades\DB::transaction(function() use ($grouped, $twOrder, $astapId, &$totalUpdated) {
                foreach ($grouped as $key => $astapsInGroup) {
                    // Urutkan ASTAP berdasarkan Triwulan (TW I -> TW IV), lalu created_at, lalu id
                    $sortedAstaps = $astapsInGroup->sort(function($a, $b) use ($twOrder) {
                        $twA = $twOrder[$a->triwulan ?? 'TW I'] ?? 1;
                        $twB = $twOrder[$b->triwulan ?? 'TW I'] ?? 1;
                        if ($twA !== $twB) return $twA <=> $twB;
                        
                        $tA = $a->created_at ? $a->created_at->timestamp : $a->id;
                        $tB = $b->created_at ? $b->created_at->timestamp : $b->id;
                        if ($tA !== $tB) return $tA <=> $tB;

                        return $a->id <=> $b->id;
                    });

                    // Pisahkan register yang SUDAH DITEMPATKAN (di unit/ruangan) dan BELUM DITEMPATKAN (di gudang)
                    // Aturan Bisnis:
                    // 1. Aset yang SUDAH DITEMPATKAN nomornya DIKUNCI (tidak boleh berubah karena label fisik QR di ruangan sudah terpasang).
                    // 2. Aset yang BELUM DITEMPATKAN (di gudang aset/gudang perbekalan) akan disusun mengisi celah nomor register yang kosong dari nomor 1 secara berurutan.
                    // 3. Jika resequence spesifik untuk barang tertentu ($astapId), seluruh register barang target yang belum memiliki riwayat distribusi/mutasi ikut dirapatkan.
                    $placedRegs = [];
                    $unplacedRegs = [];
                    $lockedSlots = [];

                    $unplacedPlaceholders = [
                        '', '-', 'belum ditempatkan', 'belum ditempatkan / di gudang',
                        'belum ditempatkan / di gudang aset', 'gudang aset',
                        'gudang aset utama / belum ditempatkan', 'gudang perbekalan',
                        'gudang farmasi', 'gudang umum', 'gudang'
                    ];

                    foreach ($sortedAstaps as $astap) {
                        // Pastikan registers terurut berdasarkan no_register_int atau id
                        $orderedRegs = $astap->registers->sortBy(function($r) {
                            return $r->no_register_int ?: intval(substr($r->nibar ?? '', -7));
                        });

                        foreach ($orderedRegs as $reg) {
                            $curSlot = $reg->no_register_int ?: intval(substr($reg->nibar ?? '', -7));
                            $cleanRuang = strtolower(trim((string)$reg->ruang_pemegang));
                            $isGudang = empty($cleanRuang) || in_array($cleanRuang, $unplacedPlaceholders);
                            $isTargetAstap = ($astapId && $astap->id == $astapId);

                            // Aset dianggap placed (dikunci nomornya) JIKA:
                            // Bukan target barang tunggal ($astapId), DAN (bukan di gudang ATAU sudah dialokasikan ke unit_id)
                            $isPlaced = (!$isTargetAstap) && (!$isGudang || !empty($reg->unit_id));

                            if ($isPlaced) {
                                $placedRegs[] = ['reg' => $reg, 'astap' => $astap, 'slot' => $curSlot];
                                if ($curSlot > 0) {
                                    $lockedSlots[$curSlot] = $reg;
                                }
                            } else {
                                $unplacedRegs[] = ['reg' => $reg, 'astap' => $astap, 'oldSlot' => $curSlot];
                            }
                        }
                    }

                    // Kunci juga slot register eksternal AKTIF (hanya yang is_deleted = 0)
                    $firstAstap = $sortedAstaps->first();
                    if ($firstAstap) {
                        $sampleTahun = $firstAstap->tahun_perolehan ?? '2026';
                        $sampleKode108Clean = '132000000000';
                        if ($firstAstap->jenisAstap && !empty($firstAstap->jenisAstap->sub_sub_rincian_objek)) {
                            $sampleKode108Clean = str_replace('.', '', $firstAstap->jenisAstap->sub_sub_rincian_objek);
                        } elseif (!empty($firstAstap->kode_barang)) {
                            $sampleKode108Clean = str_replace('.', '', $firstAstap->kode_barang);
                        }
                        $groupNibarPrefix = "1201351102000000280000{$sampleTahun}{$sampleKode108Clean}";
                        $allGroupRegIds = $sortedAstaps->pluck('registers')->flatten()->pluck('id')->filter()->all();

                        $externalRegs = \App\Models\AstapRegister::where('is_deleted', 0)
                            ->where('nibar', 'like', $groupNibarPrefix . '%')
                            ->whereNotIn('id', $allGroupRegIds)
                            ->get();

                        foreach ($externalRegs as $extReg) {
                            $extSlot = $extReg->no_register_int ?: intval(substr($extReg->nibar ?? '', -7));
                            if ($extSlot > 0) {
                                $lockedSlots[$extSlot] = $extReg;
                            }
                        }
                    }

                    // Susun alokasi slot untuk aset yang BELUM DITEMPATKAN
                    $assignments = [];
                    $candidateSlot = 1;

                    foreach ($unplacedRegs as $item) {
                        // Lewati slot yang sudah ditempati/dikunci oleh aset yang sudah ditempatkan
                        while (isset($lockedSlots[$candidateSlot])) {
                            $candidateSlot++;
                        }

                        $assignments[] = [
                            'reg' => $item['reg'],
                            'astap' => $item['astap'],
                            'oldSlot' => $item['oldSlot'],
                            'newSlot' => $candidateSlot
                        ];
                        $candidateSlot++;
                    }

                    // Saring hanya aset yang nomor urutnya memang mengalami perubahan
                    $toUpdate = array_filter($assignments, function($a) {
                        return $a['newSlot'] !== $a['oldSlot'];
                    });

                    if (empty($toUpdate)) {
                        continue;
                    }

                    // Langkah 1: Berikan prefix temporer unik untuk menghindari benturan unique constraint pada field `nibar`
                    foreach ($toUpdate as $item) {
                        $reg = $item['reg'];
                        $reg->nibar = 'TEMP_' . $reg->id . '_' . uniqid();
                        $reg->no_register = $reg->nibar;
                        $reg->save();
                    }

                    // Langkah 2: Terapkan NIBAR resmi baru pada slot yang telah dialokasikan
                    foreach ($toUpdate as $item) {
                        $reg = $item['reg'];
                        $astap = $item['astap'];
                        $newSlot = $item['newSlot'];
                        $tahun = $astap->tahun_perolehan ?? '2026';

                        $kode108Clean = '132000000000';
                        if ($astap->jenisAstap && !empty($astap->jenisAstap->sub_sub_rincian_objek)) {
                            $kode108Clean = str_replace('.', '', $astap->jenisAstap->sub_sub_rincian_objek);
                        } elseif (!empty($astap->kode_barang)) {
                            $kode108Clean = str_replace('.', '', $astap->kode_barang);
                        }

                        $noRegStr = str_pad($newSlot, 7, '0', STR_PAD_LEFT);
                        $finalNibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";

                        // Defensive Check: Jika slot bentrok dengan register aktif yang ada di database, lewati ke slot unik berikutnya
                        while (\App\Models\AstapRegister::where('is_deleted', 0)->where('nibar', $finalNibar)->where('id', '!=', $reg->id)->exists()) {
                            $newSlot++;
                            $noRegStr = str_pad($newSlot, 7, '0', STR_PAD_LEFT);
                            $finalNibar = "1201351102000000280000{$tahun}{$kode108Clean}{$noRegStr}";
                        }

                        $reg->tahun_perolehan = $tahun;
                        $reg->no_register_int = $newSlot;
                        $reg->no_register = $finalNibar;
                        $reg->nibar = $finalNibar;
                        $reg->qr_code_path = "/scan/{$finalNibar}";
                        $reg->save();
                        $totalUpdated++;
                    }
                }
            });

            $message = $totalUpdated > 0
                ? "Berhasil merapikan {$totalUpdated} unit register NIBAR (nomor yang kosong berhasil dirapatkan berurutan rapi)."
                : "Nomor register NIBAR sudah berurutan rapi. Aset yang sudah ditempatkan di ruangan tetap dikunci.";

            return response()->json([
                'success' => true,
                'message' => $message,
                'count' => $totalUpdated
            ]);
    }

    /**
     * Ekstrak atribut spesifikasi teknis & nomor identitas dokumen dari spesifikasi_json aset pengurangan.
     */
    protected function extractDeletedSpecAttributes(array $spec): array
    {
        $firstNonEmpty = static function (...$values): ?string {
            foreach ($values as $v) {
                if (is_string($v) || is_numeric($v)) {
                    $trimmed = trim((string) $v);
                    if ($trimmed !== '' && $trimmed !== '-' && strtolower($trimmed) !== 'null') {
                        return $trimmed;
                    }
                }
            }
            return null;
        };

        $firstMesin = (!empty($spec['mesin_items']) && is_array($spec['mesin_items'])) ? ($spec['mesin_items'][0] ?? []) : [];
        $firstTanah = (!empty($spec['tanah_items']) && is_array($spec['tanah_items'])) ? ($spec['tanah_items'][0] ?? []) : [];
        $firstGedung = (!empty($spec['gedung_items']) && is_array($spec['gedung_items'])) ? ($spec['gedung_items'][0] ?? []) : [];
        $firstJaringan = (!empty($spec['jaringan_items']) && is_array($spec['jaringan_items'])) ? ($spec['jaringan_items'][0] ?? []) : [];
        $firstLainnya = (!empty($spec['lainnya_items']) && is_array($spec['lainnya_items'])) ? ($spec['lainnya_items'][0] ?? []) : [];

        $merk = $firstNonEmpty(
            $spec['merk'] ?? null,
            $firstMesin['mesin_merk'] ?? null,
            $spec['buku_judul'] ?? null,
            $spec['judul_lisensi'] ?? null,
            $firstLainnya['lainnya_buku_pencipta'] ?? null
        ) ?? '-';

        $type = $firstNonEmpty(
            $spec['type'] ?? null,
            $spec['tipe'] ?? null,
            $spec['model'] ?? null,
            $firstMesin['mesin_type'] ?? null,
            $firstGedung['gedung_konstruksi'] ?? null,
            $firstGedung['gedung_konstruksi_beton'] ?? null
        ) ?? '-';

        $bahan = $firstNonEmpty(
            $spec['bahan'] ?? null,
            $firstMesin['mesin_bahan'] ?? null,
            $firstGedung['gedung_beton'] ?? null,
            $firstGedung['gedung_konstruksi_beton'] ?? null
        ) ?? '-';

        $sertifikatNo = $firstNonEmpty(
            $spec['sertifikat_no'] ?? null,
            $spec['sertifikat_nomor'] ?? null,
            $spec['tanah_sertifikat_no'] ?? null,
            $firstTanah['tanah_sertifikat_no'] ?? null
        );

        $dokumenNo = $firstNonEmpty(
            $spec['gedung_dokumen_no'] ?? null,
            $spec['gedung_dokumen_nomor'] ?? null,
            $spec['dokumen_no'] ?? null,
            $spec['dokumen_nomor'] ?? null,
            $spec['jaringan_dokumen_no'] ?? null,
            $firstGedung['gedung_dokumen_nomor'] ?? null,
            $firstGedung['gedung_dokumen_no'] ?? null,
            $firstJaringan['jaringan_dokumen_no'] ?? null,
            $firstJaringan['jaringan_dokumen_nomor'] ?? null
        );

        $noPabrik = $firstNonEmpty(
            $spec['no_pabrik'] ?? null,
            $spec['mesin_nomor_pabrik'] ?? null,
            $spec['mesin_no_pabrik'] ?? null,
            $firstMesin['mesin_no_pabrik'] ?? null
        );
        $noRangka = $firstNonEmpty(
            $spec['no_rangka'] ?? null,
            $spec['mesin_nomor_rangka'] ?? null,
            $spec['rangka'] ?? null,
            $firstMesin['mesin_no_rangka'] ?? null
        );
        $noMesin = $firstNonEmpty(
            $spec['no_mesin'] ?? null,
            $spec['mesin_nomor_mesin'] ?? null,
            $spec['mesin'] ?? null,
            $firstMesin['mesin_no_mesin'] ?? null
        );
        $noPolisi = $firstNonEmpty(
            $spec['no_polisi'] ?? null,
            $spec['mesin_nomor_polisi'] ?? null,
            $spec['polisi'] ?? null,
            $spec['nopol'] ?? null,
            $firstMesin['mesin_no_polisi'] ?? null
        );
        $isbn = $firstNonEmpty(
            $spec['buku_nomor_isbn'] ?? null,
            $firstLainnya['lainnya_buku_isbn'] ?? null
        );

        $docParts = [];
        if ($sertifikatNo) {
            $docParts[] = 'Sertifikat: ' . $sertifikatNo;
        } elseif ($dokumenNo) {
            $docParts[] = 'Dok: ' . $dokumenNo;
        }
        if ($noPabrik) {
            $docParts[] = 'Pabrik: ' . $noPabrik;
        }
        if ($noRangka) {
            $docParts[] = 'Chasis: ' . $noRangka;
        }
        if ($noMesin) {
            $docParts[] = 'Mesin: ' . $noMesin;
        }
        if ($noPolisi) {
            $docParts[] = 'Nopol: ' . $noPolisi;
        }
        if (empty($docParts) && $isbn) {
            $docParts[] = 'ISBN: ' . $isbn;
        }

        return [
            'merk' => $merk,
            'type' => $type,
            'bahan' => $bahan,
            'sertifikat_nomor' => $sertifikatNo ?? '-',
            'dokumen_nomor' => $dokumenNo ?? '-',
            'no_pabrik' => $noPabrik ?? '-',
            'no_rangka' => $noRangka ?? '-',
            'no_mesin' => $noMesin ?? '-',
            'no_polisi' => $noPolisi ?? '-',
            'dokumen_identitas' => !empty($docParts) ? implode(' / ', $docParts) : '-',
        ];
    }

    /**
     * Ekspor Laporan Lampiran Ekstrakomptabel (.xlsx) 2 Sheet secara programatik (PhpSpreadsheet)
     * Sumber data diambil khusus dari aset ASTAP yang direklasifikasi menjadi Ekstrakomptabel.
     */
    public function exportLampiranExtracom(Request $request, \App\Services\LampiranExtracomExportService $exporter)
    {
        $tahun    = (string) $request->query('tahun', 'all');
        $triwulan = (string) $request->query('triwulan', 'all');

        $yearLabel   = ($tahun === 'all' || trim($tahun) === '') ? (string) date('Y') : (string) (int) $tahun;
        $spreadsheet = $exporter->buildSpreadsheet($tahun, $triwulan);
        $fileName    = "Lampiran_Extracom_RSUD-{$yearLabel}_RSDK_{$yearLabel}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Ekspor Laporan Lampiran ATB (.xlsx) 7 Sheet secara programatik
     */
    public function exportLampiranAtb(Request $request, \App\Services\LampiranAtbExportService $exporter)
    {
        $tahun    = (string) $request->query('tahun', 'all');
        $triwulan = (string) $request->query('triwulan', 'all');

        $isAllYears = ($tahun === 'all' || trim($tahun) === '');
        $yearLabel  = $isAllYears ? 'Semua_Tahun' : (string) (int) $tahun;
        $twInt      = $exporter->parseTriwulanInt($triwulan);
        $twSlug     = $twInt ? ([1 => 'TWI', 2 => 'TWII', 3 => 'TWIII', 4 => 'TWIV'][$twInt] ?? 'Tahunan') : 'Tahunan';

        $xlsxPath = $exporter->generateXlsxFile($tahun, $triwulan);
        $fileName = "Lampiran_ATB_{$twSlug}-RSDK-{$yearLabel}.xlsx";

        return response()->download($xlsxPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Kumpulkan transaksi pengeluaran aset tetap di luar Recycle Bin (Hibah Keluar & Mutasi Eksternal Keluar)
     * agar ikut masuk ke Sheet 2 (2. Pengurangan AT Tahunan) tanpa duplikasi antar-tabel.
     */
    protected function collectHibahMutasiOutReductions(): \Illuminate\Support\Collection
    {
        $entries = collect();
        $coveredRegIds = [];
        $coveredFullAstapIds = [];

        $resolveEventMeta = static function ($rawDate, $fallbackTahun = null, $fallbackTw = null): array {
            try {
                $dt = $rawDate ? \Carbon\Carbon::parse($rawDate) : null;
            } catch (\Throwable $e) {
                $dt = null;
            }
            $year = $fallbackTahun ? (string) $fallbackTahun : ($dt ? $dt->format('Y') : (string) date('Y'));
            $twNum = null;
            if (is_numeric($fallbackTw) && (int) $fallbackTw >= 1 && (int) $fallbackTw <= 4) {
                $twNum = (int) $fallbackTw;
            } elseif (is_string($fallbackTw) && preg_match('/([1-4]|I{1,3}|IV)$/i', trim($fallbackTw), $m)) {
                $roman = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4];
                $val = strtoupper($m[1]);
                $twNum = is_numeric($val) ? (int) $val : ($roman[$val] ?? null);
            }
            if (!$twNum && $dt) {
                $twNum = intdiv($dt->month - 1, 3) + 1;
            }
            return [
                'date_str' => $dt ? $dt->format('Y-m-d H:i:s') : null,
                'year'     => $year,
                'tw'       => 'TW ' . ($twNum ?: 1),
            ];
        };

        // 1. Transaksi aktif AstapReklas (HIBAH_KELUAR & MUTASI_EKSTERNAL)
        $reklasOutRows = \App\Models\AstapReklas::where('is_deleted', 0)
            ->whereIn('jenis_reklas', ['HIBAH_KELUAR', 'MUTASI_EKSTERNAL'])
            ->with(['astap.allRegisters', 'astap.jenisAstap', 'astap.unit'])
            ->orderByDesc('tanggal_reklas')
            ->orderByDesc('id')
            ->get();

        foreach ($reklasOutRows as $r) {
            $astap = $r->astap;
            if (!$astap || (int) $astap->is_deleted === 1) {
                continue;
            }

            $isHibah = $r->jenis_reklas === 'HIBAH_KELUAR';
            $targetStatus = $isHibah ? 'Dihibahkan' : 'Mutasi Keluar OPD';
            $specBaru = is_array($r->spesifikasi_baru) ? $r->spesifikasi_baru : (json_decode((string) $r->spesifikasi_baru, true) ?? []);
            $info = $isHibah ? ($specBaru['hibah_info'] ?? []) : ($specBaru['mutasi_info'] ?? []);

            $selectedIds = array_values(array_filter(array_map('intval', (array) ($info['selected_register_ids'] ?? []))));
            $nonDeletedRegs = $astap->allRegisters
                ? $astap->allRegisters->where('is_deleted', 0)->values()
                : collect();

            $pickedRegs = collect();
            if (!empty($selectedIds)) {
                $pickedRegs = $nonDeletedRegs->whereIn('id', $selectedIds)->whereNotIn('id', $coveredRegIds)->values();
            } elseif ((bool) ($info['is_full_transfer'] ?? false) || $astap->jenis_reklas === $r->jenis_reklas) {
                $byStatus = $nonDeletedRegs->where('status', $targetStatus)->whereNotIn('id', $coveredRegIds)->values();
                $pickedRegs = $byStatus->isNotEmpty()
                    ? $byStatus
                    : $nonDeletedRegs->whereNotIn('id', $coveredRegIds)->values();
            }

            if ($pickedRegs->isEmpty() && $nonDeletedRegs->isNotEmpty()) {
                $pickedRegs = $nonDeletedRegs->where('status', $targetStatus)->whereNotIn('id', $coveredRegIds)->values();
            }
            if ($pickedRegs->isEmpty() && in_array($astap->id, $coveredFullAstapIds, true)) {
                continue;
            }

            foreach ($pickedRegs as $pr) {
                $coveredRegIds[] = (int) $pr->id;
            }
            if ($pickedRegs->isEmpty() || (bool) ($info['is_full_transfer'] ?? false)) {
                $coveredFullAstapIds[] = (int) $astap->id;
            }

            $ev = $resolveEventMeta($r->tanggal_reklas ?: ($info['tanggal_bast'] ?? $r->created_at), $r->tahun, $r->triwulan);
            $noBast = trim((string) ($r->nomor_ba_reklas ?: ($info['nomor_bast'] ?? '')));
            $pihakLabel = $isHibah
                ? trim((string) ($info['pihak'] ?? 'Pihak Luar RSUD'))
                : trim((string) ($info['skpd_tujuan'] ?? 'OPD Luar'));
            $ketParts = [($isHibah ? 'Hibah Keluar ke ' : 'Mutasi Keluar OPD ke ') . ($pihakLabel ?: '-')];
            if ($noBast !== '' && $noBast !== '-') {
                $ketParts[] = 'BAST No. ' . $noBast;
            }
            if (!empty($r->alasan_reklas)) {
                $ketParts[] = trim((string) $r->alasan_reklas);
            }

            $asalCat = trim((string) ($r->asal_kib ?: $astap->category ?: 'KIB B'));
            $entries->push($this->buildPenguranganOutEntry(
                $astap,
                $pickedRegs,
                'reklas_out_' . $r->id,
                $isHibah ? 'hibah_keluar' : 'mutasi_keluar',
                [
                    'category'         => $asalCat,
                    'is_extracomtable' => (bool) $astap->is_extracomtable || strtoupper($asalCat) === 'EXTRACOM',
                    'deleted_at'       => $ev['date_str'],
                    'deleted_year'     => $ev['year'],
                    'deleted_tw'       => $ev['tw'],
                    'total_nilai'      => (float) $r->nilai_reklas > 0 ? (float) $r->nilai_reklas : (float) $astap->total_realisasi,
                    'volume'           => $pickedRegs->isNotEmpty() ? $pickedRegs->count() : max(1, (int) ($info['transferred_count'] ?? $astap->jumlah_volume ?? 1)),
                    'keterangan'       => implode(' | ', $ketParts),
                ]
            ));
        }

        // 2. Fallback MutasiEksternal (tipe = keluar) yang belum ter-cover oleh AstapReklas
        $mutasiKeluarRows = \App\Models\MutasiEksternal::where('is_deleted', 0)
            ->where('tipe', 'keluar')
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'Dibatalkan');
            })
            ->with(['astap.allRegisters', 'astap.jenisAstap', 'mutasiRegisters.register'])
            ->orderByDesc('tanggal_mutasi')
            ->orderByDesc('id')
            ->get();

        foreach ($mutasiKeluarRows as $m) {
            $astap = $m->astap;
            if (!$astap || (int) $astap->is_deleted === 1) {
                continue;
            }

            $nonDeletedRegs = $astap->allRegisters
                ? $astap->allRegisters->where('is_deleted', 0)->values()
                : collect();

            $pickedRegs = collect();
            if ($m->mutasiRegisters && $m->mutasiRegisters->isNotEmpty()) {
                $pickedRegs = $m->mutasiRegisters->pluck('register')
                    ->filter(fn ($reg) => $reg && (int) $reg->is_deleted === 0 && !in_array((int) $reg->id, $coveredRegIds, true))
                    ->values();
            } elseif (!in_array((int) $astap->id, $coveredFullAstapIds, true)) {
                $pickedRegs = $nonDeletedRegs->where('status', 'Mutasi Keluar OPD')
                    ->whereNotIn('id', $coveredRegIds)
                    ->values();
            }

            if ($pickedRegs->isEmpty() && ($nonDeletedRegs->isNotEmpty() || in_array((int) $astap->id, $coveredFullAstapIds, true))) {
                continue;
            }

            foreach ($pickedRegs as $pr) {
                $coveredRegIds[] = (int) $pr->id;
            }
            if ($pickedRegs->isEmpty()) {
                $coveredFullAstapIds[] = (int) $astap->id;
            }

            $ev = $resolveEventMeta($m->tanggal_mutasi ?: $m->created_at);
            $ketParts = ['Mutasi Keluar OPD ke ' . ($m->opd_tujuan ?: 'OPD Luar')];
            if (!empty($m->nomor_bamb)) {
                $ketParts[] = 'BAST/BAMB No. ' . $m->nomor_bamb;
            }
            if (!empty($m->alasan_mutasi)) {
                $ketParts[] = trim((string) $m->alasan_mutasi);
            }

            $entries->push($this->buildPenguranganOutEntry(
                $astap,
                $pickedRegs,
                'mutasi_out_' . $m->id,
                'mutasi_keluar',
                [
                    'deleted_at'   => $ev['date_str'],
                    'deleted_year' => $ev['year'],
                    'deleted_tw'   => $ev['tw'],
                    'total_nilai'  => (float) $m->nilai_perolehan > 0 ? (float) $m->nilai_perolehan : (float) $astap->total_realisasi,
                    'volume'       => $pickedRegs->isNotEmpty() ? $pickedRegs->count() : max(1, (int) ($m->jumlah_volume ?: 1)),
                    'keterangan'   => implode(' | ', $ketParts),
                ]
            ));
        }

        // 3. Fallback AstapHibah (tipe_hibah = keluar) yang belum ter-cover oleh AstapReklas
        $hibahKeluarRows = \App\Models\AstapHibah::where('is_deleted', 0)
            ->where('tipe_hibah', 'keluar')
            ->with(['astap.allRegisters', 'astap.jenisAstap'])
            ->orderByDesc('tanggal_bast')
            ->orderByDesc('id')
            ->get();

        foreach ($hibahKeluarRows as $h) {
            $astap = $h->astap;
            if (!$astap || (int) $astap->is_deleted === 1) {
                continue;
            }

            $nonDeletedRegs = $astap->allRegisters
                ? $astap->allRegisters->where('is_deleted', 0)->values()
                : collect();

            $pickedRegs = collect();
            if ($h->astap_register_id) {
                $pickedRegs = $nonDeletedRegs->where('id', (int) $h->astap_register_id)
                    ->whereNotIn('id', $coveredRegIds)
                    ->values();
            } elseif (!in_array((int) $astap->id, $coveredFullAstapIds, true)) {
                $pickedRegs = $nonDeletedRegs->where('status', 'Dihibahkan')
                    ->whereNotIn('id', $coveredRegIds)
                    ->values();
            }

            if ($pickedRegs->isEmpty() && ($nonDeletedRegs->isNotEmpty() || in_array((int) $astap->id, $coveredFullAstapIds, true))) {
                continue;
            }

            foreach ($pickedRegs as $pr) {
                $coveredRegIds[] = (int) $pr->id;
            }
            if ($pickedRegs->isEmpty()) {
                $coveredFullAstapIds[] = (int) $astap->id;
            }

            $ev = $resolveEventMeta($h->tanggal_bast ?: $h->created_at);
            $ketParts = ['Hibah Keluar ke ' . ($h->pihak_hibah ?: ($h->nama_penerima ?: 'Pihak Luar RSUD'))];
            if (!empty($h->nomor_bast)) {
                $ketParts[] = 'BAST No. ' . $h->nomor_bast;
            }
            if (!empty($h->keterangan)) {
                $ketParts[] = trim((string) $h->keterangan);
            }

            $entries->push($this->buildPenguranganOutEntry(
                $astap,
                $pickedRegs,
                'hibah_out_' . $h->id,
                'hibah_keluar',
                [
                    'deleted_at'   => $ev['date_str'],
                    'deleted_year' => $ev['year'],
                    'deleted_tw'   => $ev['tw'],
                    'total_nilai'  => (float) $h->nilai_aset > 0 ? (float) $h->nilai_aset : (float) $astap->total_realisasi,
                    'volume'       => $pickedRegs->isNotEmpty() ? $pickedRegs->count() : max(1, (int) ($h->jumlah_volume ?: 1)),
                    'keterangan'   => implode(' | ', $ketParts),
                ]
            ));
        }

        // 4. Fallback Legacy ASTAP & register berstatus 'Dihibahkan' / 'Mutasi Keluar OPD' tanpa log AstapReklas
        $legacyOutAstaps = \App\Models\Astap::where('is_deleted', 0)
            ->where(function ($q) {
                $q->whereIn('jenis_reklas', ['HIBAH_KELUAR', 'MUTASI_EKSTERNAL'])
                  ->orWhereHas('allRegisters', function ($rq) {
                      $rq->where('is_deleted', 0)->whereIn('status', ['Dihibahkan', 'Mutasi Keluar OPD']);
                  });
            })
            ->with(['allRegisters', 'jenisAstap', 'unit'])
            ->get();

        foreach ($legacyOutAstaps as $a) {
            if (in_array((int) $a->id, $coveredFullAstapIds, true)) {
                continue;
            }

            $nonDeletedRegs = $a->allRegisters ? $a->allRegisters->where('is_deleted', 0)->values() : collect();
            $spec = is_array($a->spesifikasi_json) ? $a->spesifikasi_json : (json_decode((string) $a->spesifikasi_json, true) ?? []);

            foreach (['Dihibahkan' => 'hibah_keluar', 'Mutasi Keluar OPD' => 'mutasi_keluar'] as $regStatus => $srcType) {
                $uncoveredRegs = $nonDeletedRegs->where('status', $regStatus)
                    ->whereNotIn('id', $coveredRegIds)
                    ->values();

                $isLegacyAstapFlag = ($srcType === 'hibah_keluar' && $a->jenis_reklas === 'HIBAH_KELUAR')
                    || ($srcType === 'mutasi_keluar' && $a->jenis_reklas === 'MUTASI_EKSTERNAL');

                if ($uncoveredRegs->isEmpty() && !($isLegacyAstapFlag && $nonDeletedRegs->isEmpty())) {
                    continue;
                }

                foreach ($uncoveredRegs as $ur) {
                    $coveredRegIds[] = (int) $ur->id;
                }

                $info = $srcType === 'hibah_keluar' ? ($spec['hibah_info'] ?? []) : ($spec['mutasi_info'] ?? []);
                $ev = $resolveEventMeta($info['tanggal_bast'] ?? $a->updated_at, null, null);
                $totalRegCount = max(1, $nonDeletedRegs->count());
                $pickedCount = $uncoveredRegs->isNotEmpty() ? $uncoveredRegs->count() : max(1, (int) ($a->jumlah_volume ?: 1));
                $propNilai = ($uncoveredRegs->isNotEmpty() && $uncoveredRegs->count() < $totalRegCount)
                    ? round(((float) $a->total_realisasi / $totalRegCount) * $pickedCount, 2)
                    : (float) $a->total_realisasi;

                $pihak = $srcType === 'hibah_keluar'
                    ? ($info['pihak'] ?? ($spec['pihak_hibah'] ?? 'Pihak Luar'))
                    : ($info['skpd_tujuan'] ?? 'OPD Luar');
                $noBast = trim((string) ($info['nomor_bast'] ?? ''));
                $ketParts = [($srcType === 'hibah_keluar' ? 'Hibah Keluar ke ' : 'Mutasi Keluar OPD ke ') . $pihak];
                if ($noBast !== '' && $noBast !== '-') {
                    $ketParts[] = 'BAST No. ' . $noBast;
                }
                if (!empty($info['alasan'])) {
                    $ketParts[] = trim((string) $info['alasan']);
                }

                $entries->push($this->buildPenguranganOutEntry(
                    $a,
                    $uncoveredRegs,
                    'legacy_' . $srcType . '_' . $a->id,
                    $srcType,
                    [
                        'deleted_at'   => $ev['date_str'],
                        'deleted_year' => $ev['year'],
                        'deleted_tw'   => $ev['tw'],
                        'total_nilai'  => $propNilai,
                        'volume'       => $pickedCount,
                        'keterangan'   => implode(' | ', $ketParts),
                    ]
                ));
            }
        }

        return $entries->values();
    }

    /**
     * Format satu entri pengurangan (Hibah Keluar / Mutasi Eksternal Keluar) ke struktur Sheet 2 Excel.
     */
    protected function buildPenguranganOutEntry(\App\Models\Astap $astap, \Illuminate\Support\Collection $registers, string $entryId, string $sourceType, array $meta = []): array
    {
        $spec = is_array($astap->spesifikasi_json) ? $astap->spesifikasi_json : (json_decode((string) $astap->spesifikasi_json, true) ?? []);
        $sortedRegisters = $registers->sortBy(function ($r) {
            return $r->no_register_int ?: intval(substr($r->nibar ?? '', -7));
        })->values();
        $firstReg = $sortedRegisters->first();

        $ja = $astap->jenisAstap;
        $kode108Val = $astap->kode_108 ?: ($ja ? ($ja->sub_sub_rincian_objek ?: $ja->jenis) : '');
        $regCount = $sortedRegisters->count();
        $vol = $regCount > 0 ? $regCount : max(1, (int) ($meta['volume'] ?? ($astap->jumlah_volume ?: 1)));
        $totalNilai = (float) ($meta['total_nilai'] ?? $astap->total_realisasi);
        $hargaPerUnit = $vol > 0 ? round($totalNilai / $vol, 2) : $totalNilai;

        $registersMapped = $sortedRegisters->values()->map(function ($r, $idx) use ($regCount, $totalNilai, $hargaPerUnit, $spec) {
            $nilaiUnit = ($idx === $regCount - 1)
                ? round($totalNilai - ($hargaPerUnit * ($regCount - 1)), 2)
                : $hargaPerUnit;
            $rawKondisi = trim((string) ($r->kondisi ?? ''));
            $cleanKondisi = ($rawKondisi !== '' && !in_array($rawKondisi, ['Dihibahkan', 'Mutasi Keluar OPD'], true))
                ? $rawKondisi
                : ($spec['kondisi'] ?? 'B');

            return [
                'id'             => $r->id,
                'no_register'    => $r->nibar ?: $r->no_register,
                'nibar'          => $r->nibar ?: $r->no_register,
                'ruang_pemegang' => $r->ruang_pemegang,
                'kondisi'        => $cleanKondisi,
                'nilai_aset'     => $nilaiUnit,
            ];
        })->values()->toArray();

        $specMeta = $this->extractDeletedSpecAttributes($spec);
        $category = trim((string) ($meta['category'] ?? ($astap->category ?: 'KIB B')));
        $isExtracom = array_key_exists('is_extracomtable', $meta)
            ? (bool) $meta['is_extracomtable']
            : ((bool) $astap->is_extracomtable || strtoupper($category) === 'EXTRACOM');

        return array_merge([
            'id'                        => $entryId,
            'is_deleted'                => 0,
            'reduction_source'          => $sourceType,
            'deleted_at'                => $meta['deleted_at'] ?? null,
            'deleted_year'              => (string) ($meta['deleted_year'] ?? ($astap->tahun_perolehan ?: date('Y'))),
            'deleted_tw'                => (string) ($meta['deleted_tw'] ?? ($astap->triwulan ?: 'TW I')),
            'deleted_by'                => auth()->user()->name ?? 'Administrator',
            'category'                  => $category,
            'is_extracomtable'          => $isExtracom,
            'kode_barang'               => $kode108Val,
            'nama_barang'               => $astap->nama_barang ?: 'Aset Tetap',
            'nibar'                     => $firstReg ? ($firstReg->nibar ?: $firstReg->no_register) : '-',
            'no_register'               => $firstReg ? ($firstReg->no_register ?: $firstReg->nibar) : '-',
            'tahun_perolehan'           => (string) ($astap->tahun_perolehan ?: ''),
            'triwulan'                  => $astap->triwulan ?: ($spec['triwulan'] ?? 'TW I'),
            'satuan'                    => $astap->satuan ?: 'Unit',
            'jumlah_volume'             => $vol,
            'harga_satuan'              => $hargaPerUnit,
            'total_realisasi'           => 'Rp ' . number_format($totalNilai, 0, ',', '.'),
            'total_realisasi_num'       => $totalNilai,
            'biaya_administrasi_proyek' => 0,
            'alasan_hapus'              => $meta['keterangan'] ?? '-',
            'keterangan'                => $meta['keterangan'] ?? '-',
            'asal_usul'                 => $spec['asal_usul'] ?? ($astap->asal_usul ?: 'Pembelian BLUD'),
            'kondisi'                   => $firstReg ? ($firstReg->kondisi ?: ($spec['kondisi'] ?? 'B')) : ($spec['kondisi'] ?? 'B'),
            'spesifikasi_json'          => $spec,
            'registers'                 => $registersMapped,
        ], $specMeta);
    }

}
