<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, \App\Traits\TrackableSoftDelete;

    /**
     * Atribut yang boleh diisi pada tabel users
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'penugasan',
        'permissions',
        'status',
        'deskripsi',
        'unit_id',
        'is_deleted',
        'deleted_by',
        'deleted_by_id',
        'deleted_at',
    ];

    /**
     * Atribut yang disembunyikan saat model diserialisasi ke JSON / Array
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casting tipe data kolom model
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'permissions'       => 'array',
            'is_deleted'        => 'integer',
            'deleted_at'        => 'datetime',
        ];
    }

    /**
     * Accessor yang otomatis disertakan saat model diserialisasi ke JSON / Array
     */
    protected $appends = [
        'unit',
        'nip',
    ];

    /**
     * Daftar Definisi Hak Akses Modul & Sub-Aksi Operasional SIMAT-RK (Hierarchical Tree)
     */
    public const AVAILABLE_PERMISSIONS = [
        // ═══════════════════════════════════════════════════════════════════
        // KELOMPOK 1: OPERASIONAL INVENTARIS & PERBEKALAN
        // ═══════════════════════════════════════════════════════════════════
        'astap' => [
            'label' => 'Data ASTAP (KIB A–F & ATB)',
            'icon' => '📦',
            'color' => 'emerald',
            'description' => 'Inventaris aset tetap, form input, edit kondisi, export Excel, label QR, TTE, & SK penghapusan',
            'actions' => [
                'view' => [
                    'label' => 'Lihat & Filter Data ASTAP',
                    'desc' => 'Melihat katalog aset tetap, spesifikasi detail, riwayat register, dan pencarian',
                    'critical' => false,
                    'default' => true,
                ],
                'create' => [
                    'label' => 'Tambah Data ASTAP Baru',
                    'desc' => 'Menginput aset tetap baru (KIB A s/d F, ATB, dan KDP)',
                    'critical' => false,
                    'default' => true,
                ],
                'edit' => [
                    'label' => 'Ubah / Edit Data ASTAP',
                    'desc' => 'Memperbarui data teknis, nilai perolehan, kondisi, dan spesifikasi aset',
                    'critical' => false,
                    'default' => true,
                ],
                'export' => [
                    'label' => 'Export Excel & Laporan ASTAP',
                    'desc' => 'Mengunduh rekap inventaris, Lampiran Ekstrakomptabel/ATB, dan cetak laporan',
                    'critical' => false,
                    'default' => true,
                ],
                'qr' => [
                    'label' => 'Cetak Barcode & QR Label',
                    'desc' => 'Mencetak stiker barcode/QR inventaris untuk fisik barang',
                    'critical' => false,
                    'default' => true,
                ],
                'tte' => [
                    'label' => 'Tanda Tangan Elektronik (BSrE)',
                    'desc' => 'Otorisasi verifikasi TTE digital bersertifikat BSrE pada dokumen aset',
                    'critical' => false,
                    'default' => false,
                ],
                'delete' => [
                    'label' => 'Hapus Data ASTAP & SK Penghapusan',
                    'desc' => 'Menghapus aset tetap ke Recycle Bin atau memproses SK Penghapusan BMD',
                    'critical' => true,
                    'default' => false,
                ],
            ],
        ],
        'belanja_barang' => [
            'label' => 'Belanja Barang',
            'icon' => '🛒',
            'color' => 'cyan',
            'description' => 'Faktur perbekalan/belanja barang operasional ruangan, ubah kondisi, cetak BAST, & hapus data',
            'actions' => [
                'view' => [
                    'label' => 'Lihat Daftar Belanja Barang',
                    'desc' => 'Melihat daftar faktur belanja barang operasional dan rincian item ruangan',
                    'critical' => false,
                    'default' => true,
                ],
                'create' => [
                    'label' => 'Input Belanja Barang Baru',
                    'desc' => 'Mencatat pengadaan/faktur belanja barang baru untuk instalasi/ruangan',
                    'critical' => false,
                    'default' => true,
                ],
                'edit' => [
                    'label' => 'Ubah Data / Kondisi Belanja Barang',
                    'desc' => 'Memperbarui kondisi item atau rincian data belanja barang',
                    'critical' => false,
                    'default' => true,
                ],
                'cetak' => [
                    'label' => 'Cetak BAST Belanja Barang',
                    'desc' => 'Mencetak dokumen resmi Berita Acara Serah Terima Belanja Barang',
                    'critical' => false,
                    'default' => true,
                ],
                'delete' => [
                    'label' => 'Hapus Data Belanja Barang',
                    'desc' => 'Menghapus transaksi faktur belanja barang ke Recycle Bin',
                    'critical' => true,
                    'default' => false,
                ],
            ],
        ],
        'distribusi' => [
            'label' => 'Distribusi ASTAP',
            'icon' => '🚚',
            'color' => 'teal',
            'description' => 'Penyaluran aset ke ruangan, ubah distribusi, konfirmasi penerimaan unit, & cetak bukti',
            'actions' => [
                'view' => [
                    'label' => 'Lihat Daftar Distribusi',
                    'desc' => 'Melihat status pengajuan dan alur distribusi aset ke unit/ruangan',
                    'critical' => false,
                    'default' => true,
                ],
                'create' => [
                    'label' => 'Buat Distribusi Baru',
                    'desc' => 'Menerbitkan penyaluran aset baru ke unit/ruangan pemohon',
                    'critical' => false,
                    'default' => true,
                ],
                'edit' => [
                    'label' => 'Ubah Data Distribusi',
                    'desc' => 'Memperbarui rincian penyaluran atau kondisi register pada distribusi',
                    'critical' => false,
                    'default' => true,
                ],
                'konfirmasi' => [
                    'label' => 'Konfirmasi Penerimaan Unit',
                    'desc' => 'Memvalidasi serah terima fisik barang telah diterima di ruangan',
                    'critical' => false,
                    'default' => true,
                ],
                'cetak' => [
                    'label' => 'Cetak Dokumen Distribusi',
                    'desc' => 'Mencetak bukti penyerahan barang distribusi ke ruangan',
                    'critical' => false,
                    'default' => true,
                ],
                'delete' => [
                    'label' => 'Batalkan / Hapus Distribusi',
                    'desc' => 'Membatalkan atau menghapus transaksi distribusi yang belum selesai',
                    'critical' => true,
                    'default' => false,
                ],
            ],
        ],

        // ═══════════════════════════════════════════════════════════════════
        // KELOMPOK 2: PERPINDAHAN & TRANSAKSI ASET KHUSUS
        // ═══════════════════════════════════════════════════════════════════
        'mutasi_internal' => [
            'label' => 'Mutasi Internal (Antar-Unit RSUD)',
            'icon' => '🔄',
            'color' => 'amber',
            'description' => 'Perpindahan aset antar ruangan dalam RSUD, validasi pengesahan, ubah, & cetak BAMB internal',
            'actions' => [
                'view' => [
                    'label' => 'Lihat Riwayat Mutasi Internal',
                    'desc' => 'Melihat daftar pengajuan dan log perpindahan aset antar ruangan RSUD',
                    'critical' => false,
                    'default' => true,
                ],
                'create' => [
                    'label' => 'Buat Pengajuan Mutasi Internal',
                    'desc' => 'Mengajukan perpindahan aset antar unit/ruangan di dalam RSUD',
                    'critical' => false,
                    'default' => true,
                ],
                'edit' => [
                    'label' => 'Ubah Pengajuan Mutasi Internal',
                    'desc' => 'Memperbarui data pengajuan mutasi internal yang belum selesai',
                    'critical' => false,
                    'default' => true,
                ],
                'approve' => [
                    'label' => 'Validasi / Sahkan Mutasi Internal',
                    'desc' => 'Memberikan pengesahan akhir Admin pada permohonan mutasi internal',
                    'critical' => false,
                    'default' => false,
                ],
                'cetak' => [
                    'label' => 'Cetak BAMB Mutasi Internal',
                    'desc' => 'Mencetak dokumen resmi Berita Acara Mutasi Barang antar ruangan',
                    'critical' => false,
                    'default' => true,
                ],
                'delete' => [
                    'label' => 'Hapus / Batalkan Mutasi Internal',
                    'desc' => 'Membatalkan dan memindahkan pengajuan mutasi internal ke Recycle Bin',
                    'critical' => true,
                    'default' => false,
                ],
            ],
        ],
        'mutasi_eksternal' => [
            'label' => 'Mutasi Eksternal (Antar-OPD)',
            'icon' => '🏛️',
            'color' => 'orange',
            'description' => 'Mutasi aset masuk/keluar antar-OPD Pemkab, pengesahan transaksi, & cetak BAST eksternal',
            'actions' => [
                'view' => [
                    'label' => 'Lihat Data Mutasi Eksternal',
                    'desc' => 'Melihat daftar transaksi mutasi aset masuk & keluar antar-OPD',
                    'critical' => false,
                    'default' => true,
                ],
                'create' => [
                    'label' => 'Input Mutasi Eksternal Baru',
                    'desc' => 'Mencatat penerimaan mutasi masuk atau pengajuan mutasi keluar OPD lain',
                    'critical' => false,
                    'default' => false,
                ],
                'edit' => [
                    'label' => 'Ubah Data Mutasi Eksternal',
                    'desc' => 'Memperbarui rincian data aset atau pihak OPD pada mutasi eksternal',
                    'critical' => false,
                    'default' => false,
                ],
                'approve' => [
                    'label' => 'Sahkan / Batalkan Mutasi Eksternal',
                    'desc' => 'Mengesahkan mutasi keluar atau membatalkan transaksi mutasi eksternal',
                    'critical' => false,
                    'default' => false,
                ],
                'cetak' => [
                    'label' => 'Cetak BAST Mutasi Eksternal',
                    'desc' => 'Mencetak dokumen resmi Berita Acara Serah Terima Mutasi Antar-OPD',
                    'critical' => false,
                    'default' => true,
                ],
                'delete' => [
                    'label' => 'Hapus Data Mutasi Eksternal',
                    'desc' => 'Menghapus catatan transaksi mutasi eksternal dari daftar aktif',
                    'critical' => true,
                    'default' => false,
                ],
            ],
        ],
        'reklas' => [
            'label' => 'Reklasifikasi Aset',
            'icon' => '🔀',
            'color' => 'indigo',
            'description' => 'Pemindahan aset antar kelompok/kategori (KDP, Ekstrakomptabel, Kemitraan, & Aset Lain-lain)',
            'actions' => [
                'view' => [
                    'label' => 'Lihat Daftar Reklasifikasi',
                    'desc' => 'Melihat riwayat pemindahan antar akun aset tetap & catatan reklasifikasi',
                    'critical' => false,
                    'default' => true,
                ],
                'create' => [
                    'label' => 'Buat Reklasifikasi Aset Baru',
                    'desc' => 'Memproses reklasifikasi masuk/keluar, penyelesaian KDP, atau Aset Lain-lain',
                    'critical' => false,
                    'default' => false,
                ],
                'delete' => [
                    'label' => 'Hapus / Batalkan Reklasifikasi',
                    'desc' => 'Membatalkan dan mengembalikan akun aset ke kondisi sebelum reklasifikasi',
                    'critical' => true,
                    'default' => false,
                ],
            ],
        ],
        'hibah' => [
            'label' => 'Hibah Aset (Masuk & Keluar)',
            'icon' => '🎁',
            'color' => 'purple',
            'description' => 'Pencatatan penerimaan hibah masuk, hibah keluar RSUD, cetak BAST hibah, & hapus data',
            'actions' => [
                'view' => [
                    'label' => 'Lihat Daftar Hibah Aset',
                    'desc' => 'Melihat data aset perolehan hibah masuk dan pengajuan hibah keluar',
                    'critical' => false,
                    'default' => true,
                ],
                'create' => [
                    'label' => 'Catat / Ubah Hibah Masuk & Keluar',
                    'desc' => 'Menginput dan memperbarui dokumen perolehan hibah masuk maupun hibah keluar',
                    'critical' => false,
                    'default' => false,
                ],
                'cetak' => [
                    'label' => 'Cetak BAST Hibah',
                    'desc' => 'Mencetak dokumen Berita Acara Serah Terima Hibah resmi',
                    'critical' => false,
                    'default' => true,
                ],
                'delete' => [
                    'label' => 'Hapus Data Hibah',
                    'desc' => 'Menghapus catatan hibah masuk/keluar atau register hibah keluar',
                    'critical' => true,
                    'default' => false,
                ],
            ],
        ],
        'kemitraan' => [
            'label' => 'Kemitraan Aset (KSO / BGS / Sewa)',
            'icon' => '🤝',
            'color' => 'blue',
            'description' => 'Pengelolaan aset kemitraan pihak ketiga, perpanjangan konsesi, serah terima RSUD, & PKS',
            'actions' => [
                'view' => [
                    'label' => 'Lihat Daftar Kemitraan',
                    'desc' => 'Melihat daftar objek pemanfaatan dan aset kemitraan mitra pihak ketiga',
                    'critical' => false,
                    'default' => true,
                ],
                'create' => [
                    'label' => 'Catat / Kelola Konsesi Kemitraan',
                    'desc' => 'Menginput, mengubah data, perpanjang konsesi, unggah dokumen PKS, & serah terima',
                    'critical' => false,
                    'default' => false,
                ],
                'delete' => [
                    'label' => 'Hapus Data Kemitraan',
                    'desc' => 'Menghapus data kontrak/aset kemitraan ke Recycle Bin',
                    'critical' => true,
                    'default' => false,
                ],
            ],
        ],

        // ═══════════════════════════════════════════════════════════════════
        // KELOMPOK 3: LEGALITAS, AUDIT & PELAPORAN BMD
        // ═══════════════════════════════════════════════════════════════════
        'bast' => [
            'label' => 'Berita Acara (BAST)',
            'icon' => '📜',
            'color' => 'blue',
            'description' => 'Pembuatan, penandatanganan elektronik BSrE Berita Acara Serah Terima, & rekap triwulan',
            'actions' => [
                'view' => [
                    'label' => 'Lihat Arsip BAST',
                    'desc' => 'Melihat dokumen BAST tersimpan, nomor register, dan status legalitas',
                    'critical' => false,
                    'default' => true,
                ],
                'create' => [
                    'label' => 'Buat Dokumen BAST Baru',
                    'desc' => 'Membuat berita acara penyerahan fisik barang antar pihak',
                    'critical' => false,
                    'default' => true,
                ],
                'tte' => [
                    'label' => 'TTE Digital BSrE BAST',
                    'desc' => 'Melakukan penandatanganan elektronik resmi pada lembar BAST',
                    'critical' => false,
                    'default' => false,
                ],
                'cetak' => [
                    'label' => 'Cetak BAST & Rekap Triwulan',
                    'desc' => 'Mencetak fisik BAST dan laporan rekapitulasi berkala',
                    'critical' => false,
                    'default' => true,
                ],
                'delete' => [
                    'label' => 'Hapus / Batalkan BAST',
                    'desc' => 'Menghapus arsip dokumen BAST ke Recycle Bin',
                    'critical' => true,
                    'default' => false,
                ],
            ],
        ],
        'audit_laporan' => [
            'label' => 'Audit & Pelaporan BMD',
            'icon' => '📊',
            'color' => 'cyan',
            'description' => 'Rekonsiliasi Belanja Modal (RMB), Audit Koreksi Nilai BMD, & Penyusutan Aset',
            'actions' => [
                'rmb' => [
                    'label' => 'Rekon Belanja Modal (RMB)',
                    'desc' => 'Melihat kertas kerja 17 kolom RMB & ekspor laporan rekonsiliasi BPKAD',
                    'critical' => false,
                    'default' => true,
                ],
                'audit_koreksi' => [
                    'label' => 'Audit Koreksi Nilai BMD',
                    'desc' => 'Melihat jejak audit koreksi nilai aset & ekspor laporan koreksi',
                    'critical' => false,
                    'default' => true,
                ],
                'amortisasi_atb' => [
                    'label' => 'Penyusutan Aset',
                    'desc' => 'Melihat jadwal penyusutan & amortisasi aset serta mengatur tarif penyusutan',
                    'critical' => false,
                    'default' => true,
                ],
            ],
        ],

        // ═══════════════════════════════════════════════════════════════════
        // KELOMPOK 4: MASTER DATA & ADMINISTRASI SISTEM
        // ═══════════════════════════════════════════════════════════════════
        'unit' => [
            'label' => 'Unit & Paviliun',
            'icon' => '🏥',
            'color' => 'indigo',
            'description' => 'Katalog data unit, ruangan, paviliun, penanggung jawab, & cetak KIR',
            'actions' => [
                'view' => [
                    'label' => 'Lihat Katalog Unit & Ruangan',
                    'desc' => 'Melihat daftar ruangan, penanggung jawab, dan lokasi inventaris',
                    'critical' => false,
                    'default' => true,
                ],
                'edit' => [
                    'label' => 'Tambah / Ubah Data Unit & Pejabat',
                    'desc' => 'Menambah ruangan atau memperbarui nama, NIP, dan kepala unit penanggung jawab',
                    'critical' => false,
                    'default' => true,
                ],
                'kir' => [
                    'label' => 'Cetak Lembar KIR Ruangan',
                    'desc' => 'Mencetak lembar Kartu Inventaris Ruangan (KIR) resmi',
                    'critical' => false,
                    'default' => true,
                ],
                'delete' => [
                    'label' => 'Hapus Unit / Ruangan',
                    'desc' => 'Menghapus master ruangan dari katalog sistem',
                    'critical' => true,
                    'default' => false,
                ],
            ],
        ],
        'master_data' => [
            'label' => 'Master SIPD (Kode 108, Pengadaan & Rekening)',
            'icon' => '⚙️',
            'color' => 'cyan',
            'description' => 'Data master Jenis ASTAP (Kode 108), Jenis Pengadaan, dan Rekening Belanja SIPD',
            'actions' => [
                'view' => [
                    'label' => 'Lihat Master Data SIPD',
                    'desc' => 'Melihat daftar pengadaan, rekening belanja, dan kode klasifikasi',
                    'critical' => false,
                    'default' => true,
                ],
                'jenis_astap' => [
                    'label' => 'Kelola Jenis ASTAP & Kode 108',
                    'desc' => 'Menambah atau memodifikasi tabel mapping Klasifikasi Kode 108',
                    'critical' => false,
                    'default' => false,
                ],
                'jenis_pengadaan' => [
                    'label' => 'Kelola Jenis Pengadaan',
                    'desc' => 'Menambah, mengubah, atau menghapus kategori pengadaan',
                    'critical' => false,
                    'default' => true,
                ],
                'rekening' => [
                    'label' => 'Kelola Rekening Belanja SIPD',
                    'desc' => 'Menambah, mengubah, atau menghapus kode rekening belanja',
                    'critical' => false,
                    'default' => true,
                ],
            ],
        ],
        'users' => [
            'label' => 'Manajemen Pengguna',
            'icon' => '👥',
            'color' => 'rose',
            'description' => 'Kelola akun pegawai, staf operasional, dan hak akses otorisasi',
            'actions' => [
                'view' => [
                    'label' => 'Lihat Daftar Pengguna',
                    'desc' => 'Melihat daftar akun, email, role, dan status aktif pegawai',
                    'critical' => false,
                    'default' => true,
                ],
                'create' => [
                    'label' => 'Tambah Pengguna Baru',
                    'desc' => 'Mendaftarkan akun staf admin atau sub admin ruangan baru',
                    'critical' => false,
                    'default' => true,
                ],
                'edit' => [
                    'label' => 'Ubah Data & Hak Akses User',
                    'desc' => 'Memperbarui profil pegawai dan konfigurasi wewenang akun',
                    'critical' => false,
                    'default' => false,
                ],
                'delete' => [
                    'label' => 'Hapus / Nonaktifkan User',
                    'desc' => 'Menonaktifkan akun atau memindahkan user ke Recycle Bin',
                    'critical' => true,
                    'default' => false,
                ],
            ],
        ],
        'recycle_bin' => [
            'label' => 'Pusat Data Terhapus (Recycle Bin)',
            'icon' => '🗑️',
            'color' => 'emerald',
            'description' => 'Melihat arsip data terhapus, memulihkan (restore), dan menghapus permanen',
            'actions' => [
                'view' => [
                    'label' => 'Lihat Data Terhapus',
                    'desc' => 'Melihat tabulasi aset, mutasi, distribusi, dan unit yang terhapus sementara',
                    'critical' => false,
                    'default' => true,
                ],
                'restore' => [
                    'label' => 'Pulihkan Data (Restore)',
                    'desc' => 'Mengembalikan item yang terhapus kembali ke status aktif operasional',
                    'critical' => false,
                    'default' => true,
                ],
                'force_delete' => [
                    'label' => 'Hapus Permanen (Force Delete)',
                    'desc' => 'Menghapus data secara permanen dari basis data sistem secara mutlak',
                    'critical' => true,
                    'default' => false,
                ],
            ],
        ],
    ];

    /**
     * Pengelompokan Modul Admin Berdasarkan Bidang Penugasan RSUD
     */
    public const ADMIN_MODULE_GROUPS = [
        'admin_ruang' => [
            'label'       => 'Admin Ruang & Distribusi',
            'icon'        => '🏥',
            'badge'       => 'Operasional Ruang',
            'color'       => 'emerald',
            'description' => 'Penyaluran unit, mutasi internal antar ruangan, belanja barang operasional, & KIR ruangan.',
            'modules'     => ['belanja_barang', 'distribusi', 'mutasi_internal', 'unit'],
        ],
        'admin_luar' => [
            'label'       => 'Admin Bagian Luar & Pihak Ketiga',
            'icon'        => '🌐',
            'badge'       => 'Eksternal & Mitra',
            'color'       => 'cyan',
            'description' => 'Mutasi aset antar-OPD luar, pengelolaan hibah masuk/keluar, & kemitraan pihak ketiga.',
            'modules'     => ['mutasi_eksternal', 'hibah', 'kemitraan'],
        ],
        'admin_pembukuan' => [
            'label'       => 'Admin ASTAP, Reklas & Pembukuan',
            'icon'        => '🏛️',
            'badge'       => 'Induk & Legal BMD',
            'color'       => 'indigo',
            'description' => 'Buku induk ASTAP KIB A–F & ATB, reklasifikasi PMDN 108, arsip BAST, & audit/laporan RMB.',
            'modules'     => ['astap', 'reklas', 'bast', 'audit_laporan'],
        ],
        'admin_sistem' => [
            'label'       => 'Admin Sistem & Master Data',
            'icon'        => '⚙️',
            'badge'       => 'Referensi & Kontrol',
            'color'       => 'amber',
            'description' => 'Referensi Master SIPD 108/Rekening, Manajemen Pengguna, & Pusat Pemulihan Data (Recycle Bin).',
            'modules'     => ['master_data', 'users', 'recycle_bin'],
        ],
    ];

    /**
     * Template Preset Cepat untuk Kemudahan Master Admin (1-Klik / Dropdown)
     */
    public const ROLE_PRESETS = [
        'admin_ruang' => [
            'title' => 'Admin Ruang & Distribusi',
            'icon' => '🏥',
            'color' => 'emerald',
            'description' => 'Kelola Belanja Barang, Distribusi Unit, Mutasi Internal antar ruang RSUD, & KIR Ruangan.',
        ],
        'admin_luar' => [
            'title' => 'Admin Bagian Luar (Kemitraan & Eksternal)',
            'icon' => '🌐',
            'color' => 'cyan',
            'description' => 'Kelola Mutasi Eksternal Antar-OPD, Hibah Masuk/Keluar, Kemitraan Pihak Ketiga, & Cetak BAST.',
        ],
        'keuangan_legal' => [
            'title' => 'Admin ASTAP, Reklas & Pembukuan',
            'icon' => '🏛️',
            'color' => 'blue',
            'description' => 'Fokus Buku Induk ASTAP, Reklasifikasi 108, BAST & TTE BSrE, serta Laporan Audit BMD.',
        ],
        'inventaris' => [
            'title' => 'Pengelola Inventaris & Sarpras',
            'icon' => '📦',
            'color' => 'emerald',
            'description' => 'Fokus inventarisasi harian (ASTAP, Distribusi, Unit) tanpa hak hapus atau tanda tangan legal.',
        ],
        'data_entry' => [
            'title' => 'Staf Input & Data Entry',
            'icon' => '✍️',
            'color' => 'amber',
            'description' => 'Input data baru, edit spesifikasi, cetak label barcode QR, dan export Excel tanpa hak hapus.',
        ],
        'auditor' => [
            'title' => 'Pengawas / Auditor (Read-Only)',
            'icon' => '🔍',
            'color' => 'purple',
            'description' => 'Hanya melihat seluruh katalog inventaris dan mengunduh laporan rekap tanpa izin modifikasi.',
        ],
        'full_admin' => [
            'title' => 'Admin Operasional Penuh',
            'icon' => '🛡️',
            'color' => 'cyan',
            'description' => 'Wewenang mutlak seluruh modul dan seluruh sub-aksi operasional pusat.',
        ],
    ];

    /**
     * Bangun konfigurasi default untuk sebuah preset
     */
    public static function getPresetPermissions(string $presetKey): array
    {
        $tree = self::AVAILABLE_PERMISSIONS;
        $result = [];

        foreach ($tree as $modKey => $modDef) {
            $allActions = array_keys($modDef['actions']);
            $defaultActions = [];
            foreach ($modDef['actions'] as $actKey => $actDef) {
                if (!empty($actDef['default'])) {
                    $defaultActions[] = $actKey;
                }
            }

            switch ($presetKey) {
                case 'admin_ruang':
                    $isAllowed = in_array($modKey, ['belanja_barang', 'distribusi', 'mutasi_internal', 'unit', 'bast']);
                    $actions = [];
                    if ($modKey === 'belanja_barang') {
                        $actions = array_values(array_intersect($allActions, ['view', 'create', 'edit', 'cetak']));
                    } elseif ($modKey === 'distribusi') {
                        $actions = array_values(array_intersect($allActions, ['view', 'create', 'edit', 'konfirmasi', 'cetak']));
                    } elseif ($modKey === 'mutasi_internal') {
                        $actions = array_values(array_intersect($allActions, ['view', 'create', 'edit', 'approve', 'cetak']));
                    } elseif ($modKey === 'unit') {
                        $actions = array_values(array_intersect($allActions, ['view', 'edit', 'kir']));
                    } elseif ($modKey === 'bast') {
                        $actions = array_values(array_intersect($allActions, ['view', 'cetak']));
                    }
                    $result[$modKey] = [
                        'enabled' => $isAllowed && count($actions) > 0,
                        'actions' => $actions,
                    ];
                    break;

                case 'admin_luar':
                    $isAllowed = in_array($modKey, ['mutasi_eksternal', 'hibah', 'kemitraan', 'bast', 'astap']);
                    $actions = [];
                    if ($modKey === 'mutasi_eksternal') {
                        $actions = array_values(array_intersect($allActions, ['view', 'create', 'edit', 'approve', 'cetak']));
                    } elseif ($modKey === 'hibah') {
                        $actions = array_values(array_intersect($allActions, ['view', 'create', 'cetak']));
                    } elseif ($modKey === 'kemitraan') {
                        $actions = array_values(array_intersect($allActions, ['view', 'create']));
                    } elseif ($modKey === 'bast') {
                        $actions = array_values(array_intersect($allActions, ['view', 'create', 'cetak']));
                    } elseif ($modKey === 'astap') {
                        $actions = array_values(array_intersect($allActions, ['view', 'export']));
                    }
                    $result[$modKey] = [
                        'enabled' => $isAllowed && count($actions) > 0,
                        'actions' => $actions,
                    ];
                    break;

                case 'full_admin':
                    $result[$modKey] = [
                        'enabled' => true,
                        'actions' => $allActions,
                    ];
                    break;

                case 'inventaris':
                    $isAllowed = in_array($modKey, ['astap', 'belanja_barang', 'distribusi', 'unit']);
                    $actions = [];
                    if ($isAllowed) {
                        $actions = array_values(array_filter($defaultActions, fn($a) => !in_array($a, ['delete', 'tte'])));
                    }
                    $result[$modKey] = [
                        'enabled' => $isAllowed,
                        'actions' => $actions,
                    ];
                    break;

                case 'keuangan_legal':
                    $isAllowed = in_array($modKey, ['astap', 'mutasi_internal', 'mutasi_eksternal', 'reklas', 'hibah', 'kemitraan', 'bast', 'audit_laporan']);
                    $actions = [];
                    if ($modKey === 'astap') {
                        $actions = ['view', 'export', 'tte'];
                    } elseif ($modKey === 'mutasi_internal') {
                        $actions = ['view', 'create', 'edit', 'approve', 'cetak'];
                    } elseif ($modKey === 'mutasi_eksternal') {
                        $actions = ['view', 'create', 'edit', 'approve', 'cetak'];
                    } elseif ($modKey === 'reklas') {
                        $actions = ['view', 'create'];
                    } elseif ($modKey === 'hibah') {
                        $actions = ['view', 'create', 'cetak'];
                    } elseif ($modKey === 'kemitraan') {
                        $actions = ['view', 'create'];
                    } elseif ($modKey === 'bast') {
                        $actions = ['view', 'create', 'tte', 'cetak'];
                    } elseif ($modKey === 'audit_laporan') {
                        $actions = ['rmb', 'audit_koreksi', 'amortisasi_atb'];
                    }
                    $result[$modKey] = [
                        'enabled' => $isAllowed,
                        'actions' => $actions,
                    ];
                    break;

                case 'data_entry':
                    $isAllowed = in_array($modKey, ['astap', 'belanja_barang', 'distribusi']);
                    $actions = [];
                    if ($modKey === 'astap') {
                        $actions = ['view', 'create', 'edit', 'export', 'qr'];
                    } elseif ($modKey === 'belanja_barang') {
                        $actions = ['view', 'create', 'edit', 'cetak'];
                    } elseif ($modKey === 'distribusi') {
                        $actions = ['view', 'create', 'edit', 'konfirmasi', 'cetak'];
                    }
                    $result[$modKey] = [
                        'enabled' => $isAllowed,
                        'actions' => $actions,
                    ];
                    break;

                case 'auditor':
                    // Read only untuk seluruh modul
                    $actions = [];
                    if ($modKey === 'audit_laporan') {
                        $actions = ['rmb', 'audit_koreksi', 'amortisasi_atb'];
                    } else {
                        if (isset($modDef['actions']['view'])) {
                            $actions[] = 'view';
                        }
                        if (isset($modDef['actions']['export'])) {
                            $actions[] = 'export';
                        }
                    }
                    $result[$modKey] = [
                        'enabled' => true,
                        'actions' => $actions,
                    ];
                    break;

                default:
                    $result[$modKey] = [
                        'enabled' => in_array($modKey, ['astap', 'distribusi']),
                        'actions' => $defaultActions,
                    ];
                    break;
            }
        }

        return $result;
    }

    /**
     * Normalisasi format permissions ke struktur hirarki JSON yang aman & terstandarisasi
     */
    public static function normalizePermissions(mixed $rawPermissions): ?array
    {
        if ($rawPermissions === null) {
            return null;
        }

        // Jika dikirim sebagai JSON string (misal dari request body)
        if (is_string($rawPermissions)) {
            $decoded = json_decode($rawPermissions, true);
            if (is_array($decoded)) {
                $rawPermissions = $decoded;
            }
        }

        if (!is_array($rawPermissions)) {
            return null;
        }

        $tree = self::AVAILABLE_PERMISSIONS;
        $normalized = [];

        // Kasus 1: Format lama (flat array of module string keys)
        // Contoh: ["astap", "distribusi", "bast"]
        if (array_is_list($rawPermissions) || (isset($rawPermissions[0]) && is_string($rawPermissions[0]))) {
            foreach ($tree as $modKey => $modDef) {
                $isEnabled = in_array($modKey, $rawPermissions, true);
                $actions = [];
                if ($isEnabled) {
                    // Defaultkan ke seluruh sub-aksi default modul tersebut
                    foreach ($modDef['actions'] as $actKey => $actDef) {
                        if (!empty($actDef['default'])) {
                            $actions[] = $actKey;
                        }
                    }
                }
                $normalized[$modKey] = [
                    'enabled' => $isEnabled,
                    'actions' => $actions,
                ];
            }
            return $normalized;
        }

        // Kasus 2: Format baru (associative array berdasarkan key modul)
        foreach ($tree as $modKey => $modDef) {
            $modInput = $rawPermissions[$modKey] ?? null;
            $isEnabled = false;
            $actions = [];

            if (is_array($modInput)) {
                // Dukungan format tuple lama misal [true, ['rmb', ...]]
                if (array_is_list($modInput) && isset($modInput[0])) {
                    $isEnabled = !empty($modInput[0]);
                    $rawActions = is_array($modInput[1] ?? null) ? $modInput[1] : [];
                } else {
                    $isEnabled = !empty($modInput['enabled']);
                    $rawActions = $modInput['actions'] ?? [];
                }

                if (is_array($rawActions)) {
                    if (in_array('*', $rawActions, true)) {
                        $actions = array_keys($modDef['actions']);
                    } else {
                        $validActions = array_keys($modDef['actions']);
                        $actions = array_values(array_intersect($rawActions, $validActions));
                    }
                }
            } elseif ($modInput === true || $modInput === 1 || $modInput === '1') {
                $isEnabled = true;
                $actions = array_keys($modDef['actions']);
            } elseif (isset($rawPermissions['mutasi']) && in_array($modKey, ['mutasi_internal', 'mutasi_eksternal'], true)) {
                // Migrasi otomatis format lama 'mutasi' jika belum ada key terpisah
                $legacyMutasi = $rawPermissions['mutasi'];
                $legacyEnabled = is_array($legacyMutasi) ? !empty($legacyMutasi['enabled']) : (bool) $legacyMutasi;
                $legacyActs = is_array($legacyMutasi['actions'] ?? null) ? $legacyMutasi['actions'] : [];
                if ($legacyEnabled) {
                    $flag = $modKey === 'mutasi_internal' ? 'internal' : 'eksternal';
                    if (in_array('*', $legacyActs, true) || in_array($flag, $legacyActs, true) || ($modKey === 'mutasi_internal' && !empty($legacyActs))) {
                        $isEnabled = true;
                        $validActions = array_keys($modDef['actions']);
                        $actions = array_values(array_intersect($legacyActs, $validActions));
                        if (in_array('create', $validActions, true) && in_array($flag, $legacyActs, true)) {
                            $actions = array_values(array_unique(array_merge($actions, ['create', 'edit'])));
                        }
                    }
                }
            } elseif (in_array($modKey, ['belanja_barang', 'reklas', 'hibah', 'kemitraan'], true) && isset($rawPermissions['astap'])) {
                // Migrasi otomatis sub-fitur lama yang sebelumnya menempel di 'astap'
                $legacyAstap = $rawPermissions['astap'];
                $legacyEnabled = is_array($legacyAstap) ? !empty($legacyAstap['enabled']) : (bool) $legacyAstap;
                $legacyActs = is_array($legacyAstap['actions'] ?? null) ? $legacyAstap['actions'] : [];
                if ($legacyEnabled && (in_array('*', $legacyActs, true) || in_array($modKey, $legacyActs, true))) {
                    $isEnabled = true;
                    $actions = array_values(array_intersect(['view', 'create', 'edit', 'cetak'], array_keys($modDef['actions'])));
                    if (in_array('delete', $legacyActs, true) && isset($modDef['actions']['delete'])) {
                        $actions[] = 'delete';
                    }
                }
            }

            $normalized[$modKey] = [
                'enabled' => $isEnabled,
                'actions' => $isEnabled ? $actions : [],
            ];
        }

        return $normalized;
    }

    /**
     * Cek Hak Akses Modul Operasional untuk User (Backward-Compatible)
     */
    public function canAccess(string $module): bool
    {
        // 1. Master Admin memiliki akses mutlak ke seluruh modul
        if ($this->role === 'master_admin') {
            return true;
        }

        // 2. Sub Admin bukan admin operasional pusat
        if ($this->role === 'sub_admin') {
            return false;
        }

        // 3. Admin Operasional: cek permissions
        $permissions = $this->permissions;

        // Fallback backward compatibility jika belum diset permissions
        if ($permissions === null || !is_array($permissions)) {
            return true;
        }

        // Format legacy (flat array)
        if (array_is_list($permissions) || (isset($permissions[0]) && is_string($permissions[0]))) {
            if (in_array($module, $permissions, true)) {
                return true;
            }
            if (in_array($module, ['mutasi_internal', 'mutasi_eksternal'], true) && in_array('mutasi', $permissions, true)) {
                return true;
            }
            return false;
        }

        // Format hirarki baru
        if (isset($permissions[$module])) {
            if (is_array($permissions[$module])) {
                if (array_is_list($permissions[$module]) && isset($permissions[$module][0])) {
                    return !empty($permissions[$module][0]);
                }
                return !empty($permissions[$module]['enabled']);
            }
            return (bool) $permissions[$module];
        }

        // Kompatibilitas backward jika JSON belum dimigrasi
        if (in_array($module, ['mutasi_internal', 'mutasi_eksternal'], true) && isset($permissions['mutasi'])) {
            $m = $permissions['mutasi'];
            $mEnabled = is_array($m) ? !empty($m['enabled']) : (bool) $m;
            if (!$mEnabled) {
                return false;
            }
            $mActs = is_array($m['actions'] ?? null) ? $m['actions'] : [];
            return $module === 'mutasi_internal'
                ? (in_array('internal', $mActs, true) || in_array('view', $mActs, true) || in_array('*', $mActs, true))
                : (in_array('eksternal', $mActs, true) || in_array('*', $mActs, true));
        }

        if ($module === 'mutasi') {
            return $this->canAccess('mutasi_internal') || $this->canAccess('mutasi_eksternal');
        }

        if (in_array($module, ['belanja_barang', 'reklas', 'hibah', 'kemitraan'], true) && isset($permissions['astap'])) {
            $a = $permissions['astap'];
            $aEnabled = is_array($a) ? !empty($a['enabled']) : (bool) $a;
            $aActs = is_array($a['actions'] ?? null) ? $a['actions'] : [];
            return $aEnabled && (in_array($module, $aActs, true) || in_array('*', $aActs, true));
        }

        return false;
    }

    /**
     * Cek Hak Akses Sub-Aksi Spesifik di dalam Modul (Hierarchical Tree Check)
     * Contoh: $user->canDo('astap', 'delete'), $user->canDo('bast', 'tte')
     */
    public function canDo(string $module, string $action): bool
    {
        // 1. Master Admin memiliki wewenang mutlak seluruh aksi
        if ($this->role === 'master_admin') {
            return true;
        }

        // 2. Sub Admin tidak berwenang pada aksi operasional admin pusat
        if ($this->role === 'sub_admin') {
            return false;
        }

        // Pemetaan backward-compatible jika pemanggil lama masih mengirim key lama
        if ($module === 'mutasi') {
            $module = $action === 'eksternal' ? 'mutasi_eksternal' : 'mutasi_internal';
            if (in_array($action, ['internal', 'eksternal'], true)) {
                $action = 'view';
            }
        } elseif ($module === 'astap' && in_array($action, ['belanja_barang', 'reklas', 'hibah', 'kemitraan'], true)) {
            $module = $action;
            $action = 'view';
        } elseif ($module === 'master_data' && $action === 'rekening_belanja') {
            $action = 'rekening';
        }

        // 3. Pastikan modul induk memiliki izin akses terlebih dahulu
        if (!$this->canAccess($module)) {
            return false;
        }

        $permissions = $this->permissions;

        // Fallback jika belum diset permissions: izinkan aksi default (non-kritis)
        if ($permissions === null || !is_array($permissions)) {
            $isCritical = self::AVAILABLE_PERMISSIONS[$module]['actions'][$action]['critical'] ?? false;
            return !$isCritical;
        }

        // Format legacy (flat array): izinkan seluruh aksi non-kritis
        if (array_is_list($permissions) || (isset($permissions[0]) && is_string($permissions[0]))) {
            $isCritical = self::AVAILABLE_PERMISSIONS[$module]['actions'][$action]['critical'] ?? false;
            return !$isCritical;
        }

        // Format hirarki baru
        if (isset($permissions[$module]) && is_array($permissions[$module])) {
            if (array_is_list($permissions[$module]) && isset($permissions[$module][0])) {
                $enabled = !empty($permissions[$module][0]);
                $actions = is_array($permissions[$module][1] ?? null) ? $permissions[$module][1] : [];
            } else {
                $enabled = !empty($permissions[$module]['enabled']);
                $actions = $permissions[$module]['actions'] ?? [];
            }

            if (!$enabled || !is_array($actions)) {
                return false;
            }

            return in_array('*', $actions, true) || in_array($action, $actions, true);
        }

        // Kompatibilitas JSON belum dimigrasi: mutasi -> mutasi_internal / mutasi_eksternal
        if (in_array($module, ['mutasi_internal', 'mutasi_eksternal'], true) && isset($permissions['mutasi']['enabled'])) {
            if (empty($permissions['mutasi']['enabled'])) {
                return false;
            }
            $mActs = $permissions['mutasi']['actions'] ?? [];
            if (in_array('*', $mActs, true)) {
                return true;
            }
            if (in_array($action, $mActs, true)) {
                return true;
            }
            if (in_array($action, ['create', 'edit'], true)) {
                $flag = $module === 'mutasi_internal' ? 'internal' : 'eksternal';
                return in_array($flag, $mActs, true);
            }
            return false;
        }

        // Kompatibilitas JSON belum dimigrasi: astap sub-fitur -> modul terpisah
        if (in_array($module, ['belanja_barang', 'reklas', 'hibah', 'kemitraan'], true) && !empty($permissions['astap']['enabled'])) {
            $aActs = $permissions['astap']['actions'] ?? [];
            if (in_array('*', $aActs, true)) {
                return true;
            }
            if (!in_array($module, $aActs, true)) {
                return false;
            }
            if ($action === 'delete') {
                return in_array('delete', $aActs, true);
            }
            return in_array($action, ['view', 'create', 'edit', 'cetak'], true);
        }

        return false;
    }

    /**
     * Ambil daftar seluruh sub-aksi yang diizinkan untuk modul tertentu
     */
    public function getAllowedActions(string $module): array
    {
        if ($this->role === 'master_admin') {
            return array_keys(self::AVAILABLE_PERMISSIONS[$module]['actions'] ?? []);
        }

        if (!$this->canAccess($module)) {
            return [];
        }

        $permissions = $this->permissions;
        $treeActions = array_keys(self::AVAILABLE_PERMISSIONS[$module]['actions'] ?? []);

        if ($permissions === null || !is_array($permissions)) {
            return $treeActions;
        }

        if (array_is_list($permissions) || (isset($permissions[0]) && is_string($permissions[0]))) {
            return $treeActions;
        }

        $modConfig = $permissions[$module] ?? null;
        if (!$modConfig || empty($modConfig['enabled'])) {
            return [];
        }

        $actions = $modConfig['actions'] ?? [];
        if (in_array('*', $actions, true)) {
            return $treeActions;
        }

        return $actions;
    }

    /**
     * Cek apakah pengguna memiliki peran Sub Admin Unit / Ruangan
     */
    public function isSubAdmin(): bool
    {
        return $this->role === 'sub_admin';
    }

    /**
     * Cek apakah pengguna memiliki peran Admin Operasional
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Cek apakah pengguna memiliki peran Master Admin
     */
    public function isMasterAdmin(): bool
    {
        return $this->role === 'master_admin';
    }

    /**
     * Relasi ke master Unit / Ruangan
     */
    public function unitModel()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /**
     * Accessor atribut unit untuk nama unit/ruangan resmi
     */
    public function getUnitAttribute(): ?string
    {
        return $this->unitModel?->nama ?? ($this->attributes['unit'] ?? null);
    }

    /**
     * Accessor atribut NIP resmi pegawai dari master ruangan
     */
    public function getNipAttribute(): ?string
    {
        return $this->unitModel?->nip ?? ($this->attributes['nip'] ?? null);
    }

    /**
     * Booted Hook: Sinkronisasi otomatis ke tabel units saat name / email user diubah
     */
    protected static function booted(): void
    {
        static::updated(function (User $user) {
            if ($user->unit_id) {
                $unit = Unit::find($user->unit_id);
                if ($unit) {
                    // Cek jika nama atau email berubah -> sinkronkan ke data Unit
                    if ($unit->kepala !== $user->name || ($user->email && $unit->email !== $user->email)) {
                        $unit->withoutEvents(function () use ($unit, $user) {
                            $unit->update([
                                'kepala' => $user->name,
                                'email' => $user->email,
                            ]);
                        });
                    }
                }
            }
        });
    }

    /**
     * Relasi ke riwayat log audit perubahan wewenang & status akun
     */
    public function accessLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AccessAuditLog::class, 'user_id')->latest();
    }
}
