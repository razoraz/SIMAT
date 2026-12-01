<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Route;

class PageHelpService
{
    /**
     * Ambil konteks lengkap pusat bantuan berdasarkan route aktif & role pengguna.
     */
    public static function getContext(?User $user, ?string $routeName = null): array
    {
        $role = $user?->role ?? 'sub_admin';
        $currentRoute = $routeName ?: (Route::currentRouteName() ?? '');

        $roleInfo = self::getRoleInfo($role);
        $guides = self::getAllPageGuides($role);

        $guideKey = self::resolveGuideKey($currentRoute, $role);
        $currentGuide = $guides[$guideKey] ?? self::getDefaultGuide($currentRoute);

        $quickMap = [];
        foreach ($guides as $key => $g) {
            if (!empty($g['roles']) && !in_array($role, $g['roles'], true)) {
                continue;
            }
            if (empty($g['show_in_map'])) {
                continue;
            }
            $quickMap[] = [
                'key'     => $key,
                'title'   => $g['title'],
                'badge'   => $g['badge'],
                'icon'    => $g['icon'],
                'summary' => $g['short_summary'] ?? $g['purpose'],
                'url'     => $g['url'] ?? '#',
                'is_current' => $key === $guideKey,
            ];
        }

        return [
            'role'         => $role,
            'roleInfo'     => $roleInfo,
            'currentRoute' => $currentRoute,
            'guideKey'     => $guideKey,
            'currentGuide' => $currentGuide,
            'quickMap'     => $quickMap,
        ];
    }

    /**
     * Informasi hak akses & batasan peran pengguna.
     */
    public static function getRoleInfo(string $role): array
    {
        return match ($role) {
            'master_admin' => [
                'title'      => 'Master Admin System',
                'color'      => 'amber',
                'badgeBg'    => 'bg-amber-500/20 text-amber-300 border-amber-500/30',
                'desc'       => 'Wewenang Penuh: Anda memiliki kontrol penuh ke seluruh modul sistem, mencakup manajemen pengguna, pembuatan akun baru, pengaturan data master, penguncian & pembukaan tutup buku, serta laporan audit aset.',
                'allowed'    => [
                    'Mengelola seluruh data aset (ASTAP, Hibah, Kemitraan, Belanja Barang, Mutasi, Reklasifikasi).',
                    'Menutup buku periode & membuka kunci darurat (Unlock Periode Tutup Buku).',
                    'Menyetujui final Mutasi Aset, menerbitkan SK Penghapusan, & memulihkan/hapus permanen Recycle Bin.',
                    'Mengelola akun pengguna, hak akses, dan mode impersonasi pengecekan unit.',
                ],
                'restricted' => [
                    'Aset pada periode Tutup Buku terkunci dari edit langsung (gunakan modul Reklasifikasi atau Buka Kunci darurat jika benar-benar diperlukan).',
                ],
            ],
            'admin' => [
                'title'      => 'Admin Operasional',
                'color'      => 'cyan',
                'badgeBg'    => 'bg-cyan-500/20 text-cyan-300 border-cyan-500/30',
                'desc'       => 'Wewenang Operasional: Anda dapat mengelola data ASTAP, menginput data pengadaan barang, mengatur distribusi aset RSUD, mereklasifikasi aset, serta menerbitkan Berita Acara (BAST).',
                'allowed'    => [
                    'Input & kelola ASTAP, Belanja Barang, Hibah, Kemitraan, Mutasi Internal/Eksternal, & Reklasifikasi.',
                    'Ekspor seluruh format Excel resmi (Rekap KIB, Triwulan, Extrakomptabel, Lampiran ATB, RMB).',
                    'Menutup buku periode Triwulan/Tahunan dengan nomor BAR BPKAD.',
                ],
                'restricted' => [
                    'Tidak dapat membuka kembali periode yang sudah Tutup Buku (khusus Master Admin).',
                    'Tidak dapat mengelola akun/impersonasi Master Admin.',
                ],
            ],
            'sub_admin' => [
                'title'      => 'Sub Admin / Pengurus Ruangan',
                'color'      => 'emerald',
                'badgeBg'    => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
                'desc'       => 'Wewenang Pengguna Ruangan: Anda dapat memantau aset ruangan pada Katalog ASTAP & Lembar KIR, mengajukan/mengonfirmasi distribusi barang, serta menyetujui mutasi barang antar-ruangan.',
                'allowed'    => [
                    'Melihat daftar barang milik unit/ruangan sendiri pada Katalog ASTAP & Lembar KIR Ruangan.',
                    'Memperbarui kondisi fisik barang ruangan (Baik / Kurang Baik / Rusak Berat) di KIR.',
                    'Mengajukan/menerima distribusi masuk & menyetujui mutasi barang ruangan.',
                ],
                'restricted' => [
                    'Tidak dapat mengubah/menghapus master pengadaan ASTAP, Tutup Buku, Reklasifikasi, maupun Recycle Bin.',
                    'Tidak dapat mencetak/mengubah dokumen BAMB/BAST tertentu yang khusus wewenang Admin Pengurus Barang.',
                ],
            ],
            default => [
                'title'      => 'Pengguna',
                'color'      => 'slate',
                'badgeBg'    => 'bg-slate-500/20 text-slate-300 border-slate-500/30',
                'desc'       => 'Akses standar sistem SIMAT-RK.',
                'allowed'    => ['Melihat informasi dasar sesuai hak akses akun.'],
                'restricted' => ['Hubungi Master Admin jika memerlukan akses modul tambahan.'],
            ],
        };
    }

    /**
     * Petakan route name aktif ke key panduan halaman.
     */
    private static function resolveGuideKey(string $routeName, string $role): string
    {
        return match (true) {
            in_array($routeName, ['masteradmin.dashboard', 'admin.dashboard', 'subadmin.dashboard'], true) => 'dashboard',
            $routeName === 'subadmin.profile' => 'profile',
            str_starts_with($routeName, 'astap.create_kemitraan') || str_starts_with($routeName, 'astap.edit_kemitraan') => 'kemitraan_form',
            str_starts_with($routeName, 'astap.create_hibah') || str_starts_with($routeName, 'astap.edit_hibah') => 'hibah_form',
            str_starts_with($routeName, 'astap.create_belanja_barang') => 'belanja_barang_form',
            str_starts_with($routeName, 'astap.create_mutasi_eksternal') || str_starts_with($routeName, 'astap.edit_mutasi_eksternal') => 'mutasi_eksternal_form',
            in_array($routeName, ['astap.create', 'astap.edit', 'astap.pilih_jenis'], true) => 'astap_form',
            str_starts_with($routeName, 'astap') => 'astap',
            str_starts_with($routeName, 'tutup_buku') => 'tutup_buku',
            str_starts_with($routeName, 'kir') => 'kir',
            in_array($routeName, ['distribusi.create', 'distribusi.edit'], true) => 'distribusi_form',
            str_starts_with($routeName, 'distribusi') => 'distribusi',
            str_starts_with($routeName, 'bast') => 'bast',
            in_array($routeName, ['mutasi.create', 'mutasi.edit'], true) => 'mutasi_form',
            str_starts_with($routeName, 'mutasi.eksternal') => 'mutasi_eksternal',
            str_starts_with($routeName, 'mutasi') => 'mutasi',
            $routeName === 'master.reklasifikasi.create' => 'reklasifikasi_form',
            str_starts_with($routeName, 'master.reklasifikasi') => 'reklasifikasi',
            str_starts_with($routeName, 'master.hibah') => 'hibah',
            str_starts_with($routeName, 'master.kemitraan') => 'kemitraan',
            str_starts_with($routeName, 'master.belanja_barang') => 'belanja_barang',
            str_starts_with($routeName, 'rmb') => 'rmb',
            str_starts_with($routeName, 'audit_koreksi') => 'audit_koreksi',
            str_starts_with($routeName, 'amortisasi_atb') => 'amortisasi_atb',
            str_starts_with($routeName, 'recycle_bin') => 'recycle_bin',
            str_starts_with($routeName, 'master.users') => 'master_users',
            str_starts_with($routeName, 'master.jenis_astap') => 'master_jenis_astap',
            str_starts_with($routeName, 'master.jenis_pengadaan') => 'master_jenis_pengadaan',
            str_starts_with($routeName, 'master.rekening_belanja') => 'master_rekening',
            str_starts_with($routeName, 'unit') => 'unit',
            default => $role === 'sub_admin' ? 'dashboard' : 'default',
        };
    }

    private static function getDefaultGuide(string $routeName): array
    {
        return [
            'title'         => 'Panduan Halaman SIMAT-RK',
            'badge'         => 'Sistem Informasi Aset',
            'icon'          => '🧭',
            'accent'        => 'cyan',
            'show_in_map'   => false,
            'purpose'       => 'Halaman ini merupakan bagian dari modul operasional SIMAT-RK RSUD Dr. H. Koesnandi Bondowoso untuk pengelolaan Barang Milik Daerah (BMD).',
            'when_to_use'   => 'Gunakan menu di sisi kiri untuk berpindah antar modul pencatatan, distribusi, mutasi, reklasifikasi, hingga pelaporan audit.',
            'buttons'       => [
                ['label' => 'Info & Bantuan (i)', 'icon' => 'ℹ️', 'color' => 'cyan', 'desc' => 'Membuka panduan fungsi halaman aktif, penjelasan tombol, dan ringkasan hak akses akun Anda.', 'note' => null],
                ['label' => 'Lonceng Notifikasi', 'icon' => '🔔', 'color' => 'emerald', 'desc' => 'Melihat pembaruan aset, distribusi, mutasi, tutup buku, serta kemitraan siap reklas — klik item untuk langsung ke tabel datanya.', 'note' => null],
            ],
            'steps'         => [
                'Gunakan sidebar kiri untuk memilih modul kerja sesuai kebutuhan.',
                'Periksa ikon notifikasi di pojok kanan atas untuk menindaklanjuti transaksi terbaru.',
            ],
            'tips'          => 'Route aktif: ' . ($routeName ?: '-'),
        ];
    }

    /**
     * Kamus lengkap panduan setiap halaman SIMAT-RK.
     */
    private static function getAllPageGuides(string $role): array
    {
        $dashboardUrl = match ($role) {
            'master_admin' => route('masteradmin.dashboard', [], false),
            'admin'        => route('admin.dashboard', [], false),
            default        => route('subadmin.dashboard', [], false),
        };

        return [
            'dashboard' => [
                'title'         => 'Dashboard Ringkasan Aset',
                'badge'         => 'Master Utama',
                'icon'          => '📊',
                'accent'        => 'emerald',
                'show_in_map'   => true,
                'url'           => $dashboardUrl,
                'roles'         => ['master_admin', 'admin', 'sub_admin'],
                'short_summary' => 'Pantau ringkasan total nilai aset, kondisi barang, aktivitas distribusi, & grafik per KIB.',
                'purpose'       => 'Halaman beranda eksekutif untuk memantau kondisi menyeluruh Barang Milik Daerah (BMD) RSUD secara cepat: total nominal aset, komposisi per KIB (A s.d. E & ATB), grafik penyebaran per unit, dan transaksi terbaru.',
                'when_to_use'   => 'Dibuka saat awal login untuk melihat kesehatan data aset atau mengecek ringkasan angka sebelum masuk ke detail transaksi.',
                'buttons'       => [
                    ['label' => 'Kartu Statistik KPI', 'icon' => '💳', 'color' => 'emerald', 'desc' => 'Menampilkan total nilai perolehan, jumlah paket/unit NIBAR, aset aktif, serta status kondisi.', 'note' => 'Pada Sub Admin, angka yang tampil otomatis difilter khusus aset ruangan Anda.'],
                    ['label' => 'Pintasan Menu Sidebar', 'icon' => '🧭', 'color' => 'cyan', 'desc' => 'Menavigasi langsung ke Data ASTAP, Distribusi, Mutasi, Reklasifikasi, atau Audit RMB.', 'note' => null],
                    ['label' => 'Filter Tahun / Grafik', 'icon' => '📈', 'color' => 'indigo', 'desc' => 'Memperbarui visualisasi grafik nilai aset per kategori KIB dan kondisi fisik.', 'note' => null],
                ],
                'steps'         => [
                    'Periksa kartu ringkasan dan notifikasi lonceng di kanan atas untuk melihat pekerjaan yang menunggu.',
                    'Klik menu modul di sidebar kiri bila ingin menginput, menyetujui, atau mencetak dokumen.',
                ],
                'tips'          => 'Data di Dashboard bersifat real-time mengikuti perubahan terakhir pada Data ASTAP, Mutasi, Reklasifikasi, dan Penghapusan.',
            ],

            'astap' => [
                'title'         => 'Data ASTAP (Katalog Induk Aset Tetap)',
                'badge'         => 'Master Utama',
                'icon'          => '📦',
                'accent'        => 'emerald',
                'show_in_map'   => true,
                'url'           => route('astap.index', [], false),
                'roles'         => ['master_admin', 'admin', 'sub_admin'],
                'short_summary' => 'Pusat katalog seluruh aset BMD (KIB A–E, ATB, Extrakom) beserta register NIBAR & ekspor Excel.',
                'purpose'       => 'Buku induk seluruh aset tetap & aset lainnya RSUD Dr. H. Koesnandi. Mencatat detail perolehan (Belanja Modal, Hibah, Kemitraan, Mutasi Masuk, Belanja Barang), nomor register NIBAR per unit, status Tutup Buku, hingga riwayat reklasifikasi.',
                'when_to_use'   => 'Saat ingin menginput pengadaan aset baru, mengecek NIBAR barang, mencetak QR label barang, memproses SK Penghapusan, atau mengekspor laporan KIB/Triwulan/ATB/Extrakom ke Excel.',
                'buttons'       => [
                    ['label' => '+ Tambah Data ASTAP', 'icon' => '➕', 'color' => 'emerald', 'desc' => 'Membuka halaman pemilihan jenis perolehan baru (Belanja Modal, Hibah, Kemitraan, Mutasi Eksternal, atau Belanja Barang).', 'note' => 'Khusus Admin & Master Admin.'],
                    ['label' => 'Ekspor Excel Laporan', 'icon' => '📥', 'color' => 'emerald', 'desc' => 'Membuka modal ekspor Excel resmi multi-sheet (Rekap KIB A–E & ATB, Laporan Triwulan, Lampiran Extrakomptabel, dan Lampiran ATB 3-Sheet).', 'note' => 'Pilih format & filter tahun terlebih dahulu di dalam modal.'],
                    ['label' => 'Berita Acara (BAST)', 'icon' => '🖨️', 'color' => 'purple', 'desc' => 'Menuju halaman penerbitan dan pencetakan BAST Pengadaan / Triwulan.', 'note' => null],
                    ['label' => 'Status Tutup Buku', 'icon' => '🔒', 'color' => 'rose', 'desc' => 'Menuju manajemen penguncian periode buku atau memfilter barang yang sudah terkunci (Read-Only) vs belum.', 'note' => 'Barang yang sudah Tutup Buku tidak bisa diedit langsung; perubahan akun memakai Reklasifikasi.'],
                    ['label' => 'SK Penghapusan BMD', 'icon' => '📋', 'color' => 'rose', 'desc' => 'Menghapus aset secara resmi berdasarkan SK Penghapusan Bupati/Direktur (multi-barang), otomatis masuk Kolom 11 RMB & Tab SK Penghapusan.', 'note' => 'Berbeda dengan Hapus biasa (Tong Sampah koreksi input).'],
                    ['label' => 'Rapikan NIBAR', 'icon' => '🔢', 'color' => 'indigo', 'desc' => 'Mengurutkan ulang nomor register NIBAR secara berurutan per kode 108 & tahun.', 'note' => null],
                    ['label' => 'Aksi Baris: Detail (👁️)', 'icon' => '👁️', 'color' => 'cyan', 'desc' => 'Melihat spesifikasi lengkap paket, daftar seluruh unit NIBAR, lokasi ruangan pemegang, dan riwayat mutasi/reklas tiap unit.', 'note' => null],
                    ['label' => 'Aksi Baris: QR Code (📱)', 'icon' => '📱', 'color' => 'indigo', 'desc' => 'Pratinjau & unduh stiker label QR Code per unit NIBAR yang dapat dipindai dengan kamera HP.', 'note' => null],
                    ['label' => 'Aksi Baris: Reklasifikasi (🔄)', 'icon' => '🔄', 'color' => 'amber', 'desc' => 'Mengubah klasifikasi akun 108 / KIB, Ekstrakomptabel, Aset Hilang, Kemitraan, atau Koreksi Nilai saldo aset.', 'note' => 'Tombol aktif hanya jika aset sudah Tutup Buku.'],
                    ['label' => 'Aksi Baris: Ubah (✏️) & Hapus (🗑️)', 'icon' => '✏️', 'color' => 'rose', 'desc' => 'Mengedit detail pengadaan atau memindahkan paket ke Recycle Bin jika ada kesalahan input.', 'note' => 'Tombol Ubah terkunci otomatis setelah periode aset Tutup Buku.'],
                ],
                'steps'         => [
                    'Gunakan Search Bar & filter KIB / Tahun / Sumber Dana / Status Tutup Buku untuk menemukan barang.',
                    'Untuk pengadaan baru, klik "+ Tambah Data ASTAP" lalu isi form sesuai dokumen SPK/BAST.',
                    'Klik ikon Mata (Detail) untuk mengecek nomor NIBAR satuan atau mencetak QR label.',
                    'Jika akhir triwulan/tahun telah direkonsiliasi, kunci periode di modul Tutup Buku agar aset siap direklasifikasi bila perlu.',
                ],
                'tips'          => 'Aset tahun berjalan dapat langsung diedit jika salah ketik. Setelah tahun berganti atau periode dikunci di Tutup Buku, pengeditan terkunci dan penyesuaian wajib melalui Reklasifikasi atau Audit Koreksi.',
            ],

            'astap_form' => [
                'title'         => 'Form Input / Edit Aset ASTAP',
                'badge'         => 'Input Pengadaan',
                'icon'          => '📝',
                'accent'        => 'emerald',
                'show_in_map'   => false,
                'purpose'       => 'Formulir pencatatan detail paket pengadaan aset baru atau pembaruan paket aset yang belum ditutup buku.',
                'when_to_use'   => 'Saat memasukkan kontrak pengadaan baru (KIB A–F, ATB, atau Extrakomptabel) maupun memperbaiki data pengadaan periode terbuka.',
                'buttons'       => [
                    ['label' => 'Pilih Kategori KIB / Kode 108', 'icon' => '🏷️', 'color' => 'cyan', 'desc' => 'Menentukan kelompok akun Permendagri 108 dan menghasilkan awalan nomor NIBAR secara otomatis.', 'note' => null],
                    ['label' => 'Simpan Data ASTAP', 'icon' => '💾', 'color' => 'emerald', 'desc' => 'Menyimpan paket pengadaan beserta seluruh unit register NIBAR ke database SIMAT-RK.', 'note' => 'Pastikan volume & harga satuan sesuai total realisasi kontrak.'],
                    ['label' => 'Kembali / Batal', 'icon' => '⬅️', 'color' => 'slate', 'desc' => 'Membatalkan perubahan dan kembali ke tabel Katalog Data ASTAP.', 'note' => null],
                ],
                'steps'         => [
                    'Pilih jenis pengadaan & kode rekening belanja SIPD / kode barang 108.',
                    'Isi nama barang, tahun, triwulan BAST, volume, harga satuan, dan spesifikasi.',
                    'Klik Simpan Data ASTAP untuk men-generate NIBAR otomatis.',
                ],
                'tips'          => 'Periksa duplikasi nama barang/BAST bila muncul peringatan sistem agar tidak tercatat ganda.',
            ],

            'tutup_buku' => [
                'title'         => 'Manajemen Tutup Buku BMD',
                'badge'         => 'Penguncian Periode',
                'icon'          => '🔒',
                'accent'        => 'rose',
                'show_in_map'   => true,
                'url'           => route('tutup_buku.index', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Kunci periode Triwulan/Tahunan dengan nomor BAR BPKAD agar data laporan aman & tidak berubah.',
                'purpose'       => 'Mengunci data aset per periode Triwulan (TW I–IV) atau Tahunan setelah rekonsiliasi BPKAD selesai. Data pada periode terkunci berubah menjadi Read-Only (terlindungi dari edit/hapus langsung) sekaligus mengaktifkan fitur Reklasifikasi.',
                'when_to_use'   => 'Setiap selesai rekonsiliasi triwulanan/tahunan dengan BPKAD, atau ketika ingin memeriksa daftar aset mana saja yang masuk pada periode tertentu.',
                'buttons'       => [
                    ['label' => 'Tab Triwulan / Tahunan', 'icon' => '🗂️', 'color' => 'cyan', 'desc' => 'Beralih antara kartu periode per Triwulan (TW I–IV) dan rekap konsolidasi Tahunan.', 'note' => null],
                    ['label' => 'Kartu Periode (Klik Kartu)', 'icon' => '📅', 'color' => 'indigo', 'desc' => 'Menampilkan seluruh daftar rincian aset yang tercatat pada periode tersebut di panel tabel bawah.', 'note' => null],
                    ['label' => 'Kunci Periode (Tutup Buku)', 'icon' => '🔒', 'color' => 'rose', 'desc' => 'Mengunci periode terpilih dengan mewajibkan pengisian Nomor BAR BPKAD & Tanggal Tutup Buku.', 'note' => 'Jika Tutup Buku Tahunan dikunci, seluruh TW I–IV di tahun tersebut ikut terkunci.'],
                    ['label' => 'Buka Kunci (Unlock Darurat)', 'icon' => '🔓', 'color' => 'amber', 'desc' => 'Membuka kembali kunci periode apabila ada revisi mendesak dengan mencatat alasan audit trail.', 'note' => 'Khusus wewenang Master Admin System.'],
                    ['label' => 'Aksi Tabel: Detail & Reklasifikasi', 'icon' => '🔄', 'color' => 'emerald', 'desc' => 'Melihat rincian NIBAR aset atau langsung melakukan reklasifikasi penyesuaian akun.', 'note' => null],
                ],
                'steps'         => [
                    'Pilih tahun anggaran dan tab Triwulan atau Tahunan.',
                    'Klik salah satu kartu periode untuk memeriksa daftar barang di panel bawah.',
                    'Jika semua angka sudah cocok dengan Berita Acara Rekonsiliasi (BAR), klik tombol Kunci Periode dan masukkan nomor BAR.',
                ],
                'tips'          => 'Tahun anggaran lampau (sebelum tahun berjalan) otomatis berstatus terkunci (Tutup Buku) oleh sistem demi menjaga integritas saldo awal.',
            ],

            'distribusi' => [
                'title'         => 'Distribusi ASTAP ke Ruangan',
                'badge'         => 'Master Utama',
                'icon'          => '🚚',
                'accent'        => 'teal',
                'show_in_map'   => true,
                'url'           => route('distribusi.index', [], false),
                'roles'         => ['master_admin', 'admin', 'sub_admin'],
                'short_summary' => 'Serahkan barang dari gudang/pengadaan ke Unit/Paviliun ruangan disertai TTD BAST.',
                'purpose'       => 'Mengatur penyerahan dan penempatan aset dari Gudang Aset Utama ke Unit / Paviliun / Ruangan pemegang tertentu lengkap dengan penomoran BAST Distribusi dan status penerimaan oleh Sub Admin ruangan.',
                'when_to_use'   => 'Setelah barang selesai diinput di ASTAP dan siap disalurkan ke ruangan pengguna, atau ketika Sub Admin ingin mengonfirmasi penerimaan barang.',
                'buttons'       => [
                    ['label' => '+ Tambah Distribusi', 'icon' => '➕', 'color' => 'teal', 'desc' => 'Membuat dokumen BAST distribusi baru dan memilih unit-unit NIBAR mana yang dikirim ke ruangan.', 'note' => null],
                    ['label' => 'Detail (👁️)', 'icon' => '👁️', 'color' => 'cyan', 'desc' => 'Melihat rincian item & nomor NIBAR dalam satu dokumen BAST distribusi beserta tombol cetak BAST.', 'note' => null],
                    ['label' => 'Tandai Diterima / Tolak', 'icon' => '✅', 'color' => 'emerald', 'desc' => 'Mengonfirmasi bahwa barang fisik sudah diterima oleh ruangan pemegang.', 'note' => null],
                    ['label' => 'TTD Elektronik (BSrE)', 'icon' => '✍️', 'color' => 'purple', 'desc' => 'Mengesahkan BAST distribusi secara elektronik dengan QR verifikasi.', 'note' => null],
                    ['label' => 'Ubah / Hapus (🗑️)', 'icon' => '🗑️', 'color' => 'rose', 'desc' => 'Merevisi daftar barang sebelum selesai atau membatalkan pengiriman (NIBAR otomatis kembali ke status Tersedia).', 'note' => null],
                ],
                'steps'         => [
                    'Klik "+ Tambah Distribusi" lalu pilih Ruangan/Unit tujuan.',
                    'Centang NIBAR barang yang akan diserahkan.',
                    'Simpan, lalu sahkan/terima barang agar lokasi pemegang otomatis terupdate di Data ASTAP & KIR Ruangan.',
                ],
                'tips'          => 'Hanya barang dengan status Tersedia (belum dipegang ruangan lain) yang muncul pada daftar pilih distribusi.',
            ],

            'distribusi_form' => [
                'title'         => 'Form Distribusi & BAST Penyerahan',
                'badge'         => 'Form Transaksi',
                'icon'          => '📋',
                'accent'        => 'teal',
                'show_in_map'   => false,
                'purpose'       => 'Formulir pembuatan atau perubahan paket pengiriman aset ke satu ruangan/paviliun tertentu.',
                'when_to_use'   => 'Saat mendistribusikan barang baru ke ruangan atau mengubah item sebelum dokumen diselesaikan.',
                'buttons'       => [
                    ['label' => 'Pilih Ruangan / Unit Tujuan', 'icon' => '🏥', 'color' => 'cyan', 'desc' => 'Menentukan unit pemegang akhir yang akan muncul di Lembar KIR ruangan tersebut.', 'note' => null],
                    ['label' => 'Tambah Item & Pilih NIBAR', 'icon' => '☑️', 'color' => 'teal', 'desc' => 'Memilih nomor NIBAR spesifik agar pelacakan inventaris akurat per unit.', 'note' => null],
                    ['label' => 'Simpan Distribusi', 'icon' => '💾', 'color' => 'emerald', 'desc' => 'Mencatat dokumen distribusi dan memperbarui lokasi NIBAR.', 'note' => null],
                ],
                'steps'         => [
                    'Pilih unit tujuan dan tanggal/nomor BAST distribusi.',
                    'Pilih aset dan centang unit NIBAR yang diserahkan.',
                    'Klik Simpan Distribusi.',
                ],
                'tips'          => 'Nomor BAST berikutnya disarankan otomatis oleh sistem, namun tetap dapat disesuaikan bila perlu.',
            ],

            'kir' => [
                'title'         => 'Lembar KIR Ruangan (Kartu Inventaris Ruangan)',
                'badge'         => 'Master Utama',
                'icon'          => '🏥',
                'accent'        => 'cyan',
                'show_in_map'   => true,
                'url'           => route('kir.index', [], false),
                'roles'         => ['master_admin', 'admin', 'sub_admin'],
                'short_summary' => 'Lihat inventaris per ruangan, perbarui kondisi fisik barang, & cetak lembar KIR resmi.',
                'purpose'       => 'Menampilkan daftar seluruh aset yang secara fisik berada/tercatat pada tiap ruangan/unit RSUD (Kartu Inventaris Ruangan), lengkap dengan kondisi terbaru dan fitur cetak KIR.',
                'when_to_use'   => 'Untuk audit kesesuaian barang per ruangan, memperbarui kondisi barang (Baik/Kurang Baik/Rusak Berat), atau menempelkan lembar KIR di dinding ruangan.',
                'buttons'       => [
                    ['label' => 'Filter Unit / Ruangan', 'icon' => '🔍', 'color' => 'cyan', 'desc' => 'Memilih ruangan tertentu untuk melihat daftar barang yang berada di dalamnya.', 'note' => 'Sub Admin otomatis menampilkan unitnya masing-masing.'],
                    ['label' => 'Ubah Kondisi Barang', 'icon' => '🩺', 'color' => 'amber', 'desc' => 'Memperbarui kondisi fisik unit NIBAR (Baik, Kurang Baik, Rusak Berat) secara langsung.', 'note' => null],
                    ['label' => 'Cetak Lembar KIR', 'icon' => '🖨️', 'color' => 'emerald', 'desc' => 'Menghasilkan format cetak Kartu Inventaris Ruangan resmi untuk ditandatangani penanggung jawab ruang.', 'note' => null],
                ],
                'steps'         => [
                    'Pilih nama unit/ruangan pada filter atas.',
                    'Periksa kecocokan barang fisik di ruangan dengan daftar NIBAR.',
                    'Perbarui kondisi bila ada kerusakan lalu cetak Lembar KIR.',
                ],
                'tips'          => 'Daftar barang di KIR otomatis mengikuti hasil Distribusi masuk dan Mutasi antar-ruangan yang telah selesai.',
            ],

            'bast' => [
                'title'         => 'Berita Acara (BAST)',
                'badge'         => 'Master Utama',
                'icon'          => '📄',
                'accent'        => 'purple',
                'show_in_map'   => true,
                'url'           => route('bast.index', [], false),
                'roles'         => ['master_admin', 'admin', 'sub_admin'],
                'short_summary' => 'Kelola, tanda tangani elektronik (QR BSrE), dan cetak berbagai Berita Acara resmi BMD.',
                'purpose'       => 'Pusat pengelolaan dokumen resmi Berita Acara Serah Terima (BAST Distribusi, Mutasi, Triwulan, maupun Mutasi Eksternal) beserta pengesahan tanda tangan QR terverifikasi.',
                'when_to_use'   => 'Saat ingin mencetak dokumen BAST resmi, mengecek status tanda tangan para pihak, atau mengesahkan BAST.',
                'buttons'       => [
                    ['label' => 'Tab Kategori BAST', 'icon' => '📑', 'color' => 'purple', 'desc' => 'Memilih jenis Berita Acara (Distribusi, Mutasi, Triwulan, Mutasi Eksternal).', 'note' => null],
                    ['label' => 'Tanda Tangan / Sahkan QR', 'icon' => '✍️', 'color' => 'emerald', 'desc' => 'Membubuhkan tanda tangan verifikasi digital pada dokumen BAST terkait.', 'note' => null],
                    ['label' => 'Pratinjau & Cetak BAST', 'icon' => '🖨️', 'color' => 'cyan', 'desc' => 'Membuka tampilan siap cetak / PDF lengkap dengan kop RSUD dan tabel rincian barang.', 'note' => null],
                ],
                'steps'         => [
                    'Pilih kategori BAST yang ingin dicetak atau disahkan.',
                    'Cari nomor dokumen/ruangan, lalu klik Pratinjau/Cetak atau Sahkan TTD.',
                ],
                'tips'          => 'Setiap QR Code yang tercetak pada BAST dapat dipindai untuk halaman validasi keaslian dokumen.',
            ],

            'mutasi' => [
                'title'         => 'Mutasi Internal Antar-Ruangan',
                'badge'         => 'Master Aset',
                'icon'          => '🔄',
                'accent'        => 'amber',
                'show_in_map'   => true,
                'url'           => route('mutasi.index', [], false),
                'roles'         => ['master_admin', 'admin', 'sub_admin'],
                'short_summary' => 'Pindahkan aset antar unit/ruangan di dalam RSUD beserta persetujuan 3 pihak & BAMB.',
                'purpose'       => 'Mencatat perpindahan aset antar ruangan/instalasi di lingkungan internal RSUD Dr. H. Koesnandi dengan alur persetujuan berjenjang (Pengirim, Penerima, dan Admin Pengurus Barang) hingga terbit Berita Acara Mutasi Barang (BAMB).',
                'when_to_use'   => 'Ketika barang dipindahkan dari satu ruangan ke ruangan lain (permanen atau pinjam pakai internal) agar pencatatan KIR tetap akurat.',
                'buttons'       => [
                    ['label' => '+ Ajukan Mutasi Baru', 'icon' => '➕', 'color' => 'emerald', 'desc' => 'Membuat pengajuan mutasi (pilih ruangan asal, tujuan, jenis mutasi, dan NIBAR barang).', 'note' => null],
                    ['label' => 'Setujui Pengirim / Penerima / Admin', 'icon' => '✅', 'color' => 'teal', 'desc' => 'Persetujuan berjenjang. Pemindahan lokasi NIBAR terjadi resmi setelah ketiga pihak menyetujui.', 'note' => 'Sub Admin hanya dapat menyetujui sisi ruangannya; Admin memfinalisasi persetujuan akhir.'],
                    ['label' => 'Tolak Mutasi', 'icon' => '❌', 'color' => 'rose', 'desc' => 'Menolak pengajuan mutasi beserta alasan penolakan yang wajib diisi.', 'note' => null],
                    ['label' => 'Detail (👁️) & Cetak BAMB', 'icon' => '👁️', 'color' => 'cyan', 'desc' => 'Melihat rincian item mutasi, status persetujuan tiap pihak, dan tautan cetak BAMB.', 'note' => null],
                ],
                'steps'         => [
                    'Klik "+ Ajukan Mutasi Baru" dan pilih barang dari ruangan asal ke ruangan tujuan.',
                    'Minta konfirmasi Pengirim & Penerima.',
                    'Admin klik Setujui Admin untuk menyelesaikan mutasi dan memperbarui KIR tujuan.',
                ],
                'tips'          => 'Gunakan kolom pencarian untuk mencari berdasarkan nomor BAMB, nama barang, NIBAR, maupun nama ruangan.',
            ],

            'mutasi_form' => [
                'title'         => 'Form Pengajuan Mutasi Internal',
                'badge'         => 'Form Transaksi',
                'icon'          => '📝',
                'accent'        => 'amber',
                'show_in_map'   => false,
                'purpose'       => 'Formulir pembuatan atau pengubahan pengajuan mutasi barang antar-ruangan di RSUD.',
                'when_to_use'   => 'Saat memulai pemindahan barang antar-unit dan menentukan daftar unit NIBAR beserta kondisi terkininya.',
                'buttons'       => [
                    ['label' => 'Pilih Ruangan Asal & Tujuan', 'icon' => '🏥', 'color' => 'cyan', 'desc' => 'Menampilkan daftar barang yang sedang aktif berada di ruangan asal.', 'note' => null],
                    ['label' => 'Simpan Pengajuan Mutasi', 'icon' => '💾', 'color' => 'emerald', 'desc' => 'Mengirim pengajuan mutasi dan memicu notifikasi ke Admin & unit tujuan.', 'note' => null],
                ],
                'steps'         => [
                    'Tentukan ruangan asal dan tujuan serta penanggung jawabnya.',
                    'Pilih unit NIBAR yang dipindahkan beserta kondisi terbarunya, lalu Simpan.',
                ],
                'tips'          => 'Barang baru resmi berpindah ruangan di KIR setelah status mencapai Disetujui Admin (Selesai).',
            ],

            'mutasi_eksternal' => [
                'title'         => 'Mutasi Eksternal (Transfer Antar-OPD)',
                'badge'         => 'Master Aset',
                'icon'          => '🏛️',
                'accent'        => 'indigo',
                'show_in_map'   => true,
                'url'           => route('mutasi.eksternal', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Kelola pelimpahan/transfer aset masuk dari OPD lain atau keluar ke SKPD/OPD lain.',
                'purpose'       => 'Mengelola aset yang berpindah kepemilikan/penggunaan antar-OPD (Mutasi Masuk dari Dinas/Pemda lain ke RSUD, maupun Mutasi Keluar dari RSUD ke OPD lain) dengan BAST Transfer OPD.',
                'when_to_use'   => 'Saat menerima pelimpahan barang dari Dinkes/Pemkab/OPD lain atau menyerahkan aset RSUD keluar OPD.',
                'buttons'       => [
                    ['label' => 'Tab Mutasi Masuk / Keluar', 'icon' => '⇄', 'color' => 'indigo', 'desc' => 'Memisahkan daftar aset pelimpahan masuk ke RSUD dan aset keluar ke OPD lain.', 'note' => null],
                    ['label' => '+ Tambah Mutasi Eksternal', 'icon' => '➕', 'color' => 'emerald', 'desc' => 'Mencatat transfer masuk baru dari OPD asal lengkap dengan dokumen BAST.', 'note' => 'Untuk mutasi keluar, dapat dilakukan dari modul ASTAP (Reklas/Mutasi Keluar) atau menu ini.'],
                    ['label' => 'Ekspor Excel Mutasi', 'icon' => '📥', 'color' => 'emerald', 'desc' => 'Mengunduh laporan mutasi masuk/keluar dalam format Excel resmi.', 'note' => null],
                    ['label' => 'Sahkan / Batalkan / Cetak BAST', 'icon' => '🖨️', 'color' => 'purple', 'desc' => 'Mengesahkan dokumen transfer, membatalkan transaksi yang salah, atau mencetak BAST antar-OPD.', 'note' => null],
                ],
                'steps'         => [
                    'Pilih tab Mutasi Masuk atau Mutasi Keluar sesuai transaksi yang dicari.',
                    'Gunakan fitur detail (👁️) untuk mengecek unit NIBAR & dokumen BAST OPD.',
                ],
                'tips'          => 'Aset Mutasi Keluar Penuh otomatis dicatat sebagai pengurangan pada Rekap Mutasi Belanja Modal (RMB).',
            ],

            'mutasi_eksternal_form' => [
                'title'         => 'Form Mutasi Eksternal (Antar-OPD)',
                'badge'         => 'Form Transaksi',
                'icon'          => '🏛️',
                'accent'        => 'indigo',
                'show_in_map'   => false,
                'purpose'       => 'Formulir pencatatan aset pelimpahan masuk dari OPD lain ke RSUD atau penyuntingan datanya.',
                'when_to_use'   => 'Saat ada BAST pelimpahan barang milik daerah dari SKPD/OPD luar masuk ke RSUD.',
                'buttons'       => [
                    ['label' => 'Direktori SKPD/OPD Asal', 'icon' => '🏢', 'color' => 'indigo', 'desc' => 'Memilih instansi/OPD asal pengirim beserta pejabat penyerah.', 'note' => null],
                    ['label' => 'Simpan Mutasi Eksternal', 'icon' => '💾', 'color' => 'emerald', 'desc' => 'Menyimpan aset masuk ke inventaris RSUD sekaligus menerbitkan NIBAR.', 'note' => null],
                ],
                'steps'         => [
                    'Lengkapi nomor SK/BAST, nama OPD asal, dan identitas pejabat penyerah.',
                    'Isi detail barang, rekening 108, volume, nilai perolehan, lalu Simpan.',
                ],
                'tips'          => 'Pastikan tahun perolehan asli aset dari OPD pengirim tetap diisi sesuai KIB lama, sedangkan tahun BAST dicatat sesuai dokumen pelimpahan.',
            ],

            'reklasifikasi' => [
                'title'         => 'Reklasifikasi Aset BMD',
                'badge'         => 'Master Aset',
                'icon'          => '🔀',
                'accent'        => 'emerald',
                'show_in_map'   => true,
                'url'           => route('master.reklasifikasi', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Riwayat & pengajuan perubahan akun 108, KIB, Extrakom, Kemitraan, atau Koreksi Nilai.',
                'purpose'       => 'Mencatat perubahan status akuntansi/klasifikasi aset yang sudah Tutup Buku: perpindahan KIB/kode 108, konversi Intrakomptabel ↔ Ekstrakomptabel, Aset Rusak Berat / Hilang (1.5.4), ke Kemitraan (1.5.2), hingga Koreksi Nilai.',
                'when_to_use'   => 'Ketika ada penyesuaian kode akun 108, kapitalisasi/ekstrakomptabel, pemindahan KDP ke aset definitif, aset hilang/rusak berat ke Aset Lain-lain, atau pengoreksian saldo BPK.',
                'buttons'       => [
                    ['label' => '+ Buat Reklasifikasi Baru', 'icon' => '➕', 'color' => 'emerald', 'desc' => 'Membuka form reklasifikasi untuk memilih aset sumber yang sudah Tutup Buku dan target klasifikasinya.', 'note' => null],
                    ['label' => 'Filter Tahun / Jenis / Search', 'icon' => '🔍', 'color' => 'cyan', 'desc' => 'Mencari log berita acara reklasifikasi berdasarkan nomor BA, nama barang, atau jenis reklas.', 'note' => null],
                    ['label' => 'Detail & Loncat ke ASTAP', 'icon' => '👁️', 'color' => 'indigo', 'desc' => 'Melihat perbandingan klasifikasi sebelum vs sesudah beserta dampak saldo di RMB.', 'note' => null],
                    ['label' => 'Hapus Log Reklasifikasi', 'icon' => '🗑️', 'color' => 'rose', 'desc' => 'Membatalkan/memindahkan catatan reklasifikasi bermasalah ke Recycle Bin.', 'note' => null],
                ],
                'steps'         => [
                    'Pastikan aset yang akan direklasifikasi sudah berstatus Tutup Buku.',
                    'Klik "+ Buat Reklasifikasi Baru" (atau langsung klik ikon 🔄 di tabel Data ASTAP).',
                    'Pilih jenis reklasifikasi, kode 108 tujuan, dan nomor Berita Acara Reklasifikasi, lalu Simpan.',
                ],
                'tips'          => 'Setiap reklasifikasi otomatis memengaruhi kolom mutasi tambah/kurang pada laporan Rekon Belanja Modal (RMB) & Lampiran ATB.',
            ],

            'reklasifikasi_form' => [
                'title'         => 'Form Reklasifikasi Aset',
                'badge'         => 'Form Transaksi',
                'icon'          => '🔀',
                'accent'        => 'emerald',
                'show_in_map'   => false,
                'purpose'       => 'Menentukan aset asal dan kategori tujuan reklasifikasi secara presisi sesuai kode 108.',
                'when_to_use'   => 'Saat membuat berita acara reklasifikasi akun BMD baru.',
                'buttons'       => [
                    ['label' => 'Pilih Aset Sumber', 'icon' => '📦', 'color' => 'cyan', 'desc' => 'Menampilkan daftar aset aktif yang sudah memenuhi syarat Tutup Buku.', 'note' => null],
                    ['label' => 'Pilih Tujuan Reklas & Kode 108', 'icon' => '🏷️', 'color' => 'emerald', 'desc' => 'Mengubah tujuan ke KIB A–E, ATB, Ekstrakom, Kemitraan (1.5.2), atau Aset Lain-lain (1.5.4).', 'note' => null],
                ],
                'steps'         => [
                    'Pilih aset sumber, lalu tentukan jenis reklasifikasi dan kode 108 barunya.',
                    'Isi nomor BA Reklasifikasi, tanggal, dan alasan perubahan lalu Simpan.',
                ],
                'tips'          => 'Untuk ATB yang direklas menjadi Aset Lain-lain Tidak Berwujud, gunakan kode 1.5.4.01.01.03.030 agar otomatis terpetakan di Sheet 2 Lampiran ATB.',
            ],

            'hibah' => [
                'title'         => 'Kelola Hibah Aset (Masuk & Keluar)',
                'badge'         => 'Master Aset',
                'icon'          => '🎁',
                'accent'        => 'emerald',
                'show_in_map'   => true,
                'url'           => route('master.hibah', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Kelola aset yang diterima dari hibah maupun aset RSUD yang dihibahkan keluar.',
                'purpose'       => 'Mencatat aset perolehan Hibah Masuk (dari Kemenkes, Provinsi, CSR, atau lembaga lain) serta proses Hibah Keluar (penyerahan aset milik RSUD kepada pihak luar disertai Naskah Perjanjian Hibah Daerah/BAST).',
                'when_to_use'   => 'Saat RSUD menerima hibah barang baru maupun ketika mengeluarkan aset RSUD melalui skema hibah resmi.',
                'buttons'       => [
                    ['label' => '+ Tambah Hibah Masuk', 'icon' => '➕', 'color' => 'emerald', 'desc' => 'Membuka form pencatatan barang penerimaan hibah lengkap dengan NPHD & pemberi hibah.', 'note' => null],
                    ['label' => 'Hibah Keluar', 'icon' => '📤', 'color' => 'amber', 'desc' => 'Memilih aset/NIBAR RSUD yang dihibahkan keluar kepada instansi/pihak penerima.', 'note' => 'Hibah keluar otomatis mengurangi saldo efektif di RMB.'],
                    ['label' => 'Cetak BAST Hibah', 'icon' => '🖨️', 'color' => 'purple', 'desc' => 'Mencetak bukti dokumen serah terima aset hibah.', 'note' => null],
                ],
                'steps'         => [
                    'Untuk hibah masuk, klik "+ Tambah Hibah Masuk" dan lengkapi NPHD serta nilai wajar/perolehan barang.',
                    'Untuk hibah keluar, gunakan fitur Hibah Keluar dan pilih NIBAR terkait.',
                ],
                'tips'          => 'Aset dari Hibah Masuk tercatat pada kolom Hibah/Lainnya pada laporan RMB dan tidak terhitung sebagai belanja modal APBD.',
            ],

            'hibah_form' => [
                'title'         => 'Form Input / Edit Hibah Masuk',
                'badge'         => 'Form Transaksi',
                'icon'          => '🎁',
                'accent'        => 'emerald',
                'show_in_map'   => false,
                'purpose'       => 'Formulir pencatatan detail barang penerimaan hibah masuk beserta pihak pemberi dan dokumen NPHD.',
                'when_to_use'   => 'Saat menerima barang hibah baru ke inventaris RSUD.',
                'buttons'       => [
                    ['label' => 'Simpan Hibah', 'icon' => '💾', 'color' => 'emerald', 'desc' => 'Menyimpan aset hibah ke katalog ASTAP dan menerbitkan register NIBAR.', 'note' => null],
                ],
                'steps'         => [
                    'Isi nama pemberi hibah, nomor NPHD/BAST hibah, kode 108, dan nilai barang.',
                    'Klik Simpan untuk mencatat barang dan nomor NIBAR.',
                ],
                'tips'          => 'Jika barang hibah terdiri atas beberapa unit identik, isi jumlah volume sesuai fisik agar NIBAR terbentuk otomatis per unit.',
            ],

            'kemitraan' => [
                'title'         => 'Kelola Kemitraan Aset (Akun 1.5.2)',
                'badge'         => 'Master Aset',
                'icon'          => '🤝',
                'accent'        => 'cyan',
                'show_in_map'   => true,
                'url'           => route('master.kemitraan', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Monitor KSO/KSP/BGS/Sewa: aset RSUD dipakai mitra, aset mitra di RSUD, perpanjangan & terminasi.',
                'purpose'       => 'Pusat kendali aset kerja sama pihak ketiga (KSO, Sewa, KSP, BGS/BSG, KSPI) Akun 1.5.2 — memisahkan Aset RSUD yang dimanfaatkan mitra (Tabel 1) dan Aset yang didatangkan mitra (Tabel 2), memantau jatuh tempo konsesi, perpanjangan adendum PKS, pengembalian ke mitra, hingga serah terima menjadi milik RSUD.',
                'when_to_use'   => 'Saat mengecek sisa masa kontrak PKS kemitraan, memperpanjang adendum PKS, mengekspor laporan kemitraan, atau menindaklanjuti kontrak berstatus Konsesi Berakhir (🔄 Siap Reklas).',
                'buttons'       => [
                    ['label' => '+ Tambah Kemitraan', 'icon' => '➕', 'color' => 'cyan', 'desc' => 'Mendaftarkan aset baru dalam perjanjian kerja sama pihak ketiga (aset RSUD maupun alat mitra KSO).', 'note' => null],
                    ['label' => 'Filter Status Konsesi', 'icon' => '⏱️', 'color' => 'amber', 'desc' => 'Menyaring kontrak Aktif, Akan Berakhir (7/30 hari), Konsesi Berakhir (Siap Reklas), atau Sudah Milik RSUD.', 'note' => null],
                    ['label' => 'Perpanjang / Adendum PKS', 'icon' => '📅', 'color' => 'indigo', 'desc' => 'Memperbarui tanggal berakhir konsesi berdasarkan adendum PKS baru (termasuk sinkronisasi batch alat mitra).', 'note' => null],
                    ['label' => 'Kembalikan ke Mitra', 'icon' => '📦', 'color' => 'purple', 'desc' => 'Mencatat pengembalian aset KSO milik rekanan setelah masa kerja sama berakhir.', 'note' => null],
                    ['label' => 'Serah Terima Milik RSUD', 'icon' => '🏛️', 'color' => 'emerald', 'desc' => 'Mereklasifikasi/mengalihkan aset kemitraan (misal BGS/hibah akhir KSO) menjadi aset definitif milik RSUD pada KIB tujuan.', 'note' => null],
                    ['label' => 'Reklasifikasi Balik (🔄)', 'icon' => '🔄', 'color' => 'amber', 'desc' => 'Mereklasifikasi balik aset BMD RSUD dari akun 1.5.2 kembali ke KIB asal setelah konsesi berakhir.', 'note' => null],
                    ['label' => 'Ekspor Excel Kemitraan', 'icon' => '📥', 'color' => 'emerald', 'desc' => 'Mengunduh rekap aset kemitraan sesuai filter tahun, triwulan, dan skema.', 'note' => null],
                ],
                'steps'         => [
                    'Pantau badge sisa hari atau filter status "Konsesi Berakhir" (notifikasi akan muncul otomatis saat kontrak habis).',
                    'Jika kontrak diperpanjang, klik tombol Perpanjang (Adendum PKS).',
                    'Jika kerja sama selesai, pilih apakah dikembalikan ke rekanan, diserahterimakan menjadi Milik RSUD, atau direklas balik ke KIB asal.',
                ],
                'tips'          => 'Kontrak dengan status "Konsesi Berakhir" bertanda 🔄 SIAP REKLAS BALIK wajib segera diputuskan tindak lanjutnya agar laporan neraca 1.5.2 tetap bersih.',
            ],

            'kemitraan_form' => [
                'title'         => 'Form Input / Edit Kemitraan Aset',
                'badge'         => 'Form Transaksi',
                'icon'          => '🤝',
                'accent'        => 'cyan',
                'show_in_map'   => false,
                'purpose'       => 'Formulir pengikatan kontrak kerja sama kemitraan (PKS) untuk aset milik RSUD maupun alat operasional dari mitra KSO.',
                'when_to_use'   => 'Saat mendaftarkan perjanjian PKS kemitraan baru atau mengedit isi dokumen PKS.',
                'buttons'       => [
                    ['label' => 'Tipe: Dimanfaatkan vs Ditambahkan', 'icon' => '🔀', 'color' => 'cyan', 'desc' => 'Memilih apakah objek berupa aset RSUD yang dipakai mitra atau alat milik mitra yang ditaruh di RSUD.', 'note' => null],
                    ['label' => 'Simpan Kemitraan', 'icon' => '💾', 'color' => 'emerald', 'desc' => 'Menyimpan PKS kemitraan ke tabel monitoring dan mengunggah lampiran berkas PKS.', 'note' => null],
                ],
                'steps'         => [
                    'Pilih tipe kemitraan, nama mitra rekanan, nomor PKS, skema (KSO/Sewa/BGS/KSP), dan tanggal mulai–selesai.',
                    'Lengkapi data aset & lampiran dokumen, lalu klik Simpan.',
                ],
                'tips'          => 'Tanggal berakhir kontrak digunakan sistem untuk menghitung countdown otomatis dan memicu notifikasi saat konsesi berakhir.',
            ],

            'belanja_barang' => [
                'title'         => 'Kelola Belanja Barang (Akun 5.1.02)',
                'badge'         => 'Master Aset',
                'icon'          => '🛒',
                'accent'        => 'indigo',
                'show_in_map'   => true,
                'url'           => route('master.belanja_barang', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Kelola faktur belanja barang/perbekalan ruangan multi-item (Akun 5.1.02) & cetak BAST.',
                'purpose'       => 'Mencatat pengadaan berbasis faktur/kuitansi belanja barang habis pakai/perbekalan operasional (Akun 5.1.02) yang berisi satu atau banyak jenis barang dalam satu transaksi.',
                'when_to_use'   => 'Saat memasukkan faktur pembelian perbekalan ruangan, mencetak BAST faktur belanja barang, atau melihat rincian NIBAR item per faktur.',
                'buttons'       => [
                    ['label' => '+ Input Belanja Barang Baru', 'icon' => '➕', 'color' => 'emerald', 'desc' => 'Membuka formulir faktur multi-item baru (satu nomor faktur dapat berisi banyak macam barang).', 'note' => null],
                    ['label' => 'Detail Faktur (👁️)', 'icon' => '👁️', 'color' => 'cyan', 'desc' => 'Melihat seluruh rincian barang, nomor NIBAR tiap item, serta berkas faktur/kuitansi.', 'note' => null],
                    ['label' => 'Cetak BAST Faktur', 'icon' => '🖨️', 'color' => 'purple', 'desc' => 'Mencetak Berita Acara penerimaan barang berdasarkan faktur toko/penyedia.', 'note' => null],
                    ['label' => 'Hapus Faktur (🗑️)', 'icon' => '🗑️', 'color' => 'rose', 'desc' => 'Memindahkan faktur beserta item terkait ke Recycle Bin.', 'note' => null],
                ],
                'steps'         => [
                    'Gunakan Filter Tahun/Triwulan atau Search nomor faktur/penyedia di bar atas.',
                    'Klik "+ Input Belanja Barang Baru" untuk memasukkan faktur baru.',
                    'Klik ikon Mata (Detail) untuk mengecek rincian barang dan mencetak BAST.',
                ],
                'tips'          => 'Item belanja barang berakun 5.1.02 dipisahkan dari belanja modal 5.2 pada laporan Rekonsiliasi Belanja Modal.',
            ],

            'belanja_barang_form' => [
                'title'         => 'Form Input Faktur Belanja Barang (5.1.02)',
                'badge'         => 'Form Transaksi',
                'icon'          => '🛒',
                'accent'        => 'indigo',
                'show_in_map'   => false,
                'purpose'       => 'Formulir multi-item untuk menginput satu faktur/kuitansi belanja barang lengkap dengan lampiran nota/kuitansi.',
                'when_to_use'   => 'Saat menginput belanja barang operasional ruangan dengan banyak rincian barang dalam satu faktur.',
                'buttons'       => [
                    ['label' => '+ Tambah Baris Barang', 'icon' => '➕', 'color' => 'cyan', 'desc' => 'Menambahkan baris item barang baru di dalam faktur yang sama.', 'note' => null],
                    ['label' => 'Simpan Faktur Belanja', 'icon' => '💾', 'color' => 'emerald', 'desc' => 'Menyimpan faktur dan seluruh itemnya secara transaksi atomik ke database.', 'note' => null],
                ],
                'steps'         => [
                    'Isi info header faktur (nomor faktur, toko penyedia, tanggal, & unggah bukti).',
                    'Tambahkan seluruh rincian barang dan kuantitasnya, lalu klik Simpan.',
                ],
                'tips'          => 'Total pembelian faktur dihitung otomatis dari penjumlahan seluruh baris item.',
            ],

            'rmb' => [
                'title'         => 'Rekon Belanja Modal (RMB)',
                'badge'         => 'Audit & Pemulihan',
                'icon'          => '📑',
                'accent'        => 'emerald',
                'show_in_map'   => true,
                'url'           => route('rmb.index', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Rekonsiliasi saldo awal, penambahan, reklas, mutasi, penghapusan, & saldo akhir BMD per KIB.',
                'purpose'       => 'Menyajikan kertas kerja Rekonsiliasi Belanja Modal & Mutasi Aset (17 Kolom standar akuntansi BMD): Saldo Awal, Belanja Modal, Hibah/Mutasi Masuk, Reklas Masuk/Keluar, SK Penghapusan (Kolom 11), Aset Hilang (Kolom 16), Koreksi Nilai, hingga Saldo Akhir per KIB A–F & ATB.',
                'when_to_use'   => 'Saat menyusun laporan rekonsiliasi aset dengan bagian keuangan (SIPD) atau rekonsiliasi BPKAD akhir triwulan/tahun.',
                'buttons'       => [
                    ['label' => 'Filter Tahun / Periode', 'icon' => '📅', 'color' => 'cyan', 'desc' => 'Menghitung ulang neraca saldo awal dan mutasi RMB secara otomatis untuk tahun anggaran terpilih.', 'note' => null],
                    ['label' => 'Bentangkan / Ciutkan KIB', 'icon' => '🔽', 'color' => 'indigo', 'desc' => 'Membuka rincian kode rekening 108 di bawah setiap kelompok KIB (A s.d. F, ATB, Extrakom).', 'note' => null],
                    ['label' => 'Ekspor Excel RMB', 'icon' => '📥', 'color' => 'emerald', 'desc' => 'Mengunduh file Excel kertas kerja RMB resmi lengkap dengan rumus penjumlahan.', 'note' => null],
                ],
                'steps'         => [
                    'Pilih Tahun Anggaran yang akan direkonsiliasi.',
                    'Periksa kesesuaian nilai pada Kolom Penambahan (Belanja Modal/Hibah/Reklas Masuk) dan Kolom Pengurangan (SK Penghapusan, Mutasi Keluar, Aset Hilang).',
                    'Klik Ekspor Excel untuk bahan lampiran rekonsiliasi BPKAD/BPK.',
                ],
                'tips'          => 'Angka RMB selalu sinkron dengan transaksi pada ASTAP, Reklasifikasi, Audit Koreksi, Mutasi Eksternal, Hibah, dan SK Penghapusan.',
            ],

            'audit_koreksi' => [
                'title'         => 'Audit Koreksi Nilai BMD',
                'badge'         => 'Audit & Pemulihan',
                'icon'          => '⚖️',
                'accent'        => 'amber',
                'show_in_map'   => true,
                'url'           => route('audit_koreksi.index', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Jejak audit koreksi tambah/kurang nilai saldo aset (hasil temuan LKD/Manset/BPK).',
                'purpose'       => 'Menampilkan rekap dan riwayat terperinci seluruh penyesuaian nilai nominal rupiah aset (Koreksi Tambah & Koreksi Kurang, termasuk koreksi saldo LKD/Manset atau kapitalisasi biaya) beserta alasan dan selisihnya.',
                'when_to_use'   => 'Saat mengaudit asal-usul perubahan nilai perolehan suatu aset atau mengekspor kertas kerja koreksi nilai untuk pemeriksaan BPK/Inspektorat.',
                'buttons'       => [
                    ['label' => 'Filter Tahun & Tipe Koreksi', 'icon' => '🔍', 'color' => 'cyan', 'desc' => 'Menyaring riwayat koreksi tambah (+) atau koreksi kurang (-) pada tahun tertentu.', 'note' => null],
                    ['label' => 'Detail Perubahan (👁️)', 'icon' => '👁️', 'color' => 'indigo', 'desc' => 'Melihat perbandingan nilai sebelum koreksi, nominal koreksi, nilai setelah koreksi, serta dasar Berita Acara.', 'note' => null],
                    ['label' => 'Ekspor Laporan Koreksi', 'icon' => '📥', 'color' => 'emerald', 'desc' => 'Mengunduh daftar riwayat audit koreksi nilai dalam format Excel.', 'note' => null],
                ],
                'steps'         => [
                    'Pilih tahun audit pada filter atas.',
                    'Klik ikon Detail untuk memverifikasi dasar dokumen koreksi nilai aset.',
                ],
                'tips'          => 'Input koreksi nilai baru dilakukan melalui fitur Reklasifikasi -> Koreksi Nilai pada aset yang sudah Tutup Buku agar tercatat lengkap jejak auditnya.',
            ],

            'amortisasi_atb' => [
                'title'         => 'Amortisasi Aset Tidak Berwujud (ATB)',
                'badge'         => 'Audit & Pemulihan',
                'icon'          => '📉',
                'accent'        => 'indigo',
                'show_in_map'   => true,
                'url'           => route('amortisasi_atb.index', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Hitung otomatis beban amortisasi tahunan, akumulasi amortisasi, & nilai buku ATB (5 tahun).',
                'purpose'       => 'Menghitung dan memantau penyusutan nilai Aset Tidak Berwujud (ATB: Software SIMRS, Lisensi, Hak Paten/Cipta, dll.) menggunakan metode garis lurus masa manfaat 5 tahun (20% per tahun), menampilkan Saldo Perolehan, Akumulasi Awal, Beban Tahun Berjalan, Pengurangan/Reklas ATB Lain-lain, Akumulasi Akhir, dan Nilai Buku.',
                'when_to_use'   => 'Untuk verifikasi angka amortisasi ATB sebelum ekspor Lampiran ATB 3-Sheet atau penyusunan Neraca LKPD akhir tahun.',
                'buttons'       => [
                    ['label' => 'Filter Tahun Pelaporan', 'icon' => '📅', 'color' => 'cyan', 'desc' => 'Menghitung simulasi akumulasi awal (s.d. 31 Des tahun lalu), beban tahun berjalan, dan nilai buku sesuai tahun dipilih.', 'note' => null],
                    ['label' => 'Cari Nama / Kode ATB', 'icon' => '🔍', 'color' => 'indigo', 'desc' => 'Menyaring baris aset ATB secara instan di tabel.', 'note' => null],
                    ['label' => 'Ekspor Lampiran ATB', 'icon' => '📥', 'color' => 'emerald', 'desc' => 'Mengunduh Excel 3-Sheet (Daftar ATB, ATB Lain-lain, dan Amortisasi ATB) yang angkanya sama persis dengan tabel ini.', 'note' => null],
                ],
                'steps'         => [
                    'Pilih Tahun Pelaporan (misal 2026) untuk melihat beban dan akumulasi pada tahun tersebut.',
                    'Cek kartu KPI total perolehan, beban tahun berjalan, akumulasi akhir, & nilai buku bersih.',
                    'Cocokkan atau ekspor Excel Lampiran ATB 3-Sheet bila diperlukan untuk laporan tahunan.',
                ],
                'tips'          => 'ATB dengan umur >= 5 tahun otomatis berhenti diamortisasi (nilai buku Rp 0), sedangkan ATB yang direklas ke Aset Lain-lain Tidak Berwujud (1.5.4.01.01.03.030) otomatis tercatat pengurangannya.',
            ],

            'recycle_bin' => [
                'title'         => 'Pusat Pemulihan Data (Recycle Bin)',
                'badge'         => 'Audit & Pemulihan',
                'icon'          => '🗑️',
                'accent'        => 'rose',
                'show_in_map'   => true,
                'url'           => route('recycle_bin.index', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Kelola SK Penghapusan BMD & pulihkan atau hapus permanen data yang masuk tong sampah.',
                'purpose'       => 'Menampung dua hal penting: (1) Arsip resmi **SK Penghapusan BMD** (Kolom 11 RMB) lengkap dengan cetak SK Penghapusan & pemulihan darurat, serta (2) **Tong Sampah sementara** seluruh modul (Belanja Modal, Mutasi, Distribusi, Hibah, Kemitraan, Belanja Barang, Reklas, Unit, User) sebelum dihapus permanen.',
                'when_to_use'   => 'Saat ingin mencetak dokumen SK Penghapusan, memulihkan data yang tidak sengaja terhapus, atau membersihkan database secara permanen.',
                'buttons'       => [
                    ['label' => 'Tab Kategori Modul (Header)', 'icon' => '🗂️', 'color' => 'indigo', 'desc' => 'Berpindah antara Tab SK Penghapusan, Belanja Modal, Mutasi, Distribusi, Hibah, Kemitraan, Belanja Barang, Reklas, Unit, & Users.', 'note' => null],
                    ['label' => 'Detail & Cetak SK Penghapusan', 'icon' => '🖨️', 'color' => 'purple', 'desc' => 'Melihat daftar barang dalam satu nomor SK Penghapusan dan mencetak lembar SK resmi berlogo Pemkab/RSUD.', 'note' => null],
                    ['label' => 'Pulihkan (Restore ♻️)', 'icon' => '♻️', 'color' => 'emerald', 'desc' => 'Mengembalikan data & unit NIBAR yang terhapus kembali aktif ke modul asalnya.', 'note' => null],
                    ['label' => 'Hapus Permanen (💀)', 'icon' => '💀', 'color' => 'rose', 'desc' => 'Menghapus data secara permanen dari database (tidak dapat dibatalkan).', 'note' => 'Untuk SK Penghapusan hanya bisa dihapus permanen oleh Master Admin atau sesuai hak akses recycle_bin.force_delete.'],
                ],
                'steps'         => [
                    'Pilih tab modul yang sesuai di bagian atas (default: SK Penghapusan).',
                    'Gunakan pencarian untuk menemukan nomor SK / kode transaksi / nama barang.',
                    'Pilih Cetak, Pulihkan (Restore), atau Hapus Permanen sesuai kebutuhan audit.',
                ],
                'tips'          => 'Data di Tab SK Penghapusan tetap dihitung sebagai pengurang resmi Kolom 11 laporan RMB selama belum dipulihkan atau dihapus permanen.',
            ],

            'master_users' => [
                'title'         => 'Manajemen Pengguna & Hak Akses',
                'badge'         => 'Master Data Sistem',
                'icon'          => '👥',
                'accent'        => 'cyan',
                'show_in_map'   => true,
                'url'           => route('master.users', [], false),
                'roles'         => ['master_admin'],
                'short_summary' => 'Buat akun Admin/Sub Admin ruangan, atur izin modul granular, reset password, & impersonasi.',
                'purpose'       => 'Mengatur seluruh akun pengguna aplikasi SIMAT-RK (Master Admin, Admin Operasional, Sub Admin ruangan), menetapkan unit/ruangan pemegang, mengatur izin per modul secara detail, mereset password, hingga fitur Login Sebagai (Impersonasi) untuk pengecekan.',
                'when_to_use'   => 'Saat ada pegawai/pengurus barang ruangan baru, perubahan penanggung jawab ruangan, atau penyesuaian izin akses menu.',
                'buttons'       => [
                    ['label' => '+ Tambah Pengguna Baru', 'icon' => '➕', 'color' => 'emerald', 'desc' => 'Membuat akun user baru beserta role dan unit ruangan yang diampunya.', 'note' => null],
                    ['label' => 'Edit & Atur Modul Izin', 'icon' => '🔐', 'color' => 'cyan', 'desc' => 'Mengubah profil, role, maupun centang hak akses spesifik per fitur.', 'note' => null],
                    ['label' => 'Reset Password', 'icon' => '🔑', 'color' => 'amber', 'desc' => 'Mereset kata sandi user yang lupa password.', 'note' => null],
                    ['label' => 'Impersonasi (👁️ Masuk Sebagai)', 'icon' => '👁️', 'color' => 'purple', 'desc' => 'Mensimulasikan tampilan SIMAT-RK persis seperti yang dilihat user tersebut untuk troubleshooting.', 'note' => 'Klik "Kembali ke Master Admin" pada banner atas jika sudah selesai.'],
                ],
                'steps'         => [
                    'Klik "+ Tambah Pengguna Baru" untuk mendaftarkan user.',
                    'Pastikan "Unit / Ruangan" diisi tepat bagi role Sub Admin agar Katalog & KIR ruangannya sinkron.',
                ],
                'tips'          => 'Gunakan mode Impersonasi setiap kali selesai mengatur izin akun Sub Admin untuk memastikan tampilan ruangannya sudah sesuai.',
            ],

            'master_jenis_astap' => [
                'title'         => 'Master Data Jenis ASTAP (Kode 108)',
                'badge'         => 'Master Data Sistem',
                'icon'          => '🏷️',
                'accent'        => 'indigo',
                'show_in_map'   => true,
                'url'           => route('master.jenis_astap', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Kelola referensi kode barang Permendagri 108 (hingga sub-sub rincian objek) & impor Excel.',
                'purpose'       => 'Menyimpan pohon klasifikasi kode barang Permendagri Nomor 108 Tahun 2016 yang digunakan seluruh form ASTAP, Kemitraan, Hibah, Reklasifikasi, dan pemetaan kolom RMB.',
                'when_to_use'   => 'Ketika ada kode barang 108 baru yang belum tersedia saat hendak menginput pengadaan atau reklasifikasi.',
                'buttons'       => [
                    ['label' => '+ Tambah Kode 108', 'icon' => '➕', 'color' => 'emerald', 'desc' => 'Menambahkan entri kode & uraian jenis/sub-sub rincian objek 108 baru.', 'note' => null],
                    ['label' => 'Impor Excel / Unduh Template', 'icon' => '📥', 'color' => 'cyan', 'desc' => 'Mengimpor daftar kode 108 secara massal menggunakan template baku.', 'note' => null],
                ],
                'steps'         => [
                    'Cari terlebih dahulu kode 108 sebelum menambahkan baru agar tidak duplikat.',
                    'Klik "+ Tambah" atau gunakan Impor Excel bila menambah banyak kode sekaligus.',
                ],
                'tips'          => 'Penulisan format kode 108 yang konsisten (misal `1.3.2.xx.xx.xx.xxx` atau `1.5.4...`) sangat penting agar pengelompokan KIB & RMB otomatis akurat.',
            ],

            'master_jenis_pengadaan' => [
                'title'         => 'Master Jenis Pengadaan',
                'badge'         => 'Master Data Sistem',
                'icon'          => '🗂️',
                'accent'        => 'cyan',
                'show_in_map'   => true,
                'url'           => route('master.jenis_pengadaan', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Kelola daftar referensi metode/jenis pengadaan (BLUD, APBD, e-Catalog, PL, Tender, dll.).',
                'purpose'       => 'Menyediakan pilihan jenis pengadaan baku yang muncul pada form input ASTAP.',
                'when_to_use'   => 'Jika diperlukan penambahan kategori metode pengadaan baru.',
                'buttons'       => [
                    ['label' => '+ Tambah Jenis Pengadaan', 'icon' => '➕', 'color' => 'emerald', 'desc' => 'Menambah master jenis pengadaan baru.', 'note' => null],
                    ['label' => 'Ubah / Hapus', 'icon' => '✏️', 'color' => 'amber', 'desc' => 'Memperbarui nama jenis pengadaan atau menghapus yang tidak dipakai.', 'note' => null],
                ],
                'steps'         => ['Tambah atau edit daftar jenis pengadaan sesuai nomenklatur pengadaan RSUD.'],
                'tips'          => 'Pastikan tidak menghapus jenis pengadaan yang sudah digunakan banyak data ASTAP aktif.',
            ],

            'master_rekening' => [
                'title'         => 'Master Rekening Belanja SIPD',
                'badge'         => 'Master Data Sistem',
                'icon'          => '💳',
                'accent'        => 'emerald',
                'show_in_map'   => true,
                'url'           => route('master.rekening_belanja', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Kelola referensi kode rekening belanja SIPD (5.2 Belanja Modal & 5.1.02 Belanja Barang).',
                'purpose'       => 'Menyimpan referensi kode rekening belanja SIPD Kemendagri agar pencatatan anggaran & realisasi aset terhubung rapi dengan data keuangan.',
                'when_to_use'   => 'Saat ada pembaruan kode rekening belanja DPA/RBA tahun anggaran baru.',
                'buttons'       => [
                    ['label' => '+ Tambah Rekening SIPD', 'icon' => '➕', 'color' => 'emerald', 'desc' => 'Mendaftarkan kode rekening & uraian belanja SIPD baru.', 'note' => null],
                    ['label' => 'Ubah / Hapus', 'icon' => '✏️', 'color' => 'amber', 'desc' => 'Mengoreksi uraian atau menghapus rekening yang sudah tidak berlaku.', 'note' => null],
                ],
                'steps'         => ['Samakan kode dan nama rekening belanja dengan dokumen DPA/SIPD terbaru.'],
                'tips'          => 'Pemisahan akun 5.2 (Belanja Modal) dan 5.1.02 (Belanja Barang) membantu keakuratan laporan rekonsiliasi.',
            ],

            'unit' => [
                'title'         => 'Master Unit & Paviliun (Ruangan)',
                'badge'         => 'Master Data Sistem',
                'icon'          => '🏢',
                'accent'        => 'teal',
                'show_in_map'   => true,
                'url'           => route('unit.index', [], false),
                'roles'         => ['master_admin', 'admin'],
                'short_summary' => 'Kelola daftar seluruh unit kerja, poli, IGD, paviliun, & penanggung jawab ruangannya.',
                'purpose'       => 'Mengatur daftar seluruh ruangan/unit/instalasi pemegang aset RSUD yang digunakan dalam Distribusi, Mutasi Antar-Ruangan, Lembar KIR, dan penetapan unit akun Sub Admin.',
                'when_to_use'   => 'Saat ada pembentukan ruangan/poli/paviliun baru atau pergantian kepala ruangan/penanggung jawab barang ruangan.',
                'buttons'       => [
                    ['label' => '+ Tambah Unit Baru', 'icon' => '➕', 'color' => 'emerald', 'desc' => 'Menambahkan unit/ruangan baru beserta nama penanggung jawab & NIP-nya.', 'note' => null],
                    ['label' => 'Ubah / Hapus Unit', 'icon' => '✏️', 'color' => 'amber', 'desc' => 'Memperbarui nama penanggung jawab ruangan (otomatis tertera pada BAST & KIR) atau memindahkan unit tidak aktif ke Recycle Bin.', 'note' => null],
                ],
                'steps'         => [
                    'Pastikan nama penanggung jawab & NIP ruangan selalu mutakhir agar cetakan KIR dan BAST langsung benar.',
                ],
                'tips'          => 'Jika terjadi pergantian kepala ruangan, cukup ubah profil unit di sini tanpa perlu mengubah data barang satu per satu.',
            ],

            'profile' => [
                'title'         => 'Profil Akun & Pengaturan Saya',
                'badge'         => 'Pengaturan Akun',
                'icon'          => '👤',
                'accent'        => 'cyan',
                'show_in_map'   => true,
                'url'           => route('subadmin.profile', [], false),
                'roles'         => ['master_admin', 'admin', 'sub_admin'],
                'short_summary' => 'Perbarui nama tampilan, email/username, atau ganti kata sandi akun Anda.',
                'purpose'       => 'Halaman pengaturan profil pribadi bagi pengguna yang sedang login, mencakup pembaruan identitas akun dan penggantian password secara mandiri.',
                'when_to_use'   => 'Saat ingin mengganti password berkala atau memperbarui nama/kontak akun Anda.',
                'buttons'       => [
                    ['label' => 'Simpan Perubahan Profil', 'icon' => '💾', 'color' => 'emerald', 'desc' => 'Menyimpan pembaruan nama/username/password baru ke database.', 'note' => 'Isi password baru hanya jika ingin mengganti kata sandi.'],
                ],
                'steps'         => [
                    'Periksa nama & informasi unit akun Anda.',
                    'Jika mengganti password, masukkan password baru dan konfirmasinya lalu klik Simpan.',
                ],
                'tips'          => 'Gunakan kombinasi password yang kuat dan jangan bagikan kredensial akun ke pihak lain karena seluruh aksi tercatat di audit trail.',
            ],
        ];
    }
}
