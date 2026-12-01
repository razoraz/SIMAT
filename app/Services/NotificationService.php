<?php

namespace App\Services;

use App\Models\SystemNotification;
use App\Models\User;
use App\Models\Unit;
use App\Models\Astap;
use App\Models\AstapKemitraan;
use App\Models\PeriodeTutupBuku;
use App\Models\Distribusi;
use App\Models\AstapMutasi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    /**
     * Kirim notifikasi ke Admin & Super Admin
     */
    public static function sendToAdminAndMaster(string $title, string $message, string $type = 'info', ?string $link = null): SystemNotification
    {
        $currentUserId = auth()->id();
        $initialReaders = $currentUserId ? [$currentUserId] : [];

        return SystemNotification::create([
            'role_target'   => 'admin,master_admin',
            'unit_id'       => null,
            'ruangan_target'=> null,
            'user_id'       => null,
            'title'         => $title,
            'message'       => $message,
            'type'          => $type,
            'link'          => $link,
            'read_by_users' => $initialReaders,
        ]);
    }

    /**
     * Kirim notifikasi ke Sub Admin dari Unit / Ruangan Tertentu
     */
    public static function sendToUnitSubAdmin(?int $unitId, ?string $ruanganName, string $title, string $message, string $type = 'info', ?string $link = null): SystemNotification
    {
        return SystemNotification::create([
            'role_target'   => 'sub_admin',
            'unit_id'       => $unitId,
            'ruangan_target'=> $ruanganName,
            'user_id'       => null,
            'title'         => $title,
            'message'       => $message,
            'type'          => $type,
            'link'          => $link,
            'read_by_users' => [],
        ]);
    }

    /**
     * Kirim notifikasi ke Pengguna Spesifik
     */
    public static function sendToUser(int $userId, string $title, string $message, string $type = 'info', ?string $link = null): SystemNotification
    {
        return SystemNotification::create([
            'role_target'   => 'user',
            'unit_id'       => null,
            'ruangan_target'=> null,
            'user_id'       => $userId,
            'title'         => $title,
            'message'       => $message,
            'type'          => $type,
            'link'          => $link,
            'read_by_users' => [],
        ]);
    }

    /**
     * Ambil daftar notifikasi yang relevan untuk pengguna tertentu
     */
    public static function getForUser(?User $user, int $limit = 20): array
    {
        if (!$user) {
            return [
                'notifications' => collect([]),
                'unread_count'  => 0,
            ];
        }

        $userId = $user->id;
        $role = $user->role;
        $userUnitId = $user->unit_id;
        $userUnitNama = $user->unit?->nama;

        // Bersihkan notifikasi lawas (> 14 hari) secara berkala (maksimal 1x per 6 jam)
        if (!Cache::has('sys_notif_cleanup_lock')) {
            Cache::put('sys_notif_cleanup_lock', true, now()->addHours(6));
            try {
                SystemNotification::where('created_at', '<', now()->subDays(14))->delete();
            } catch (\Throwable $e) {
                // Abaikan kesalahan transien
            }
        }

        // Sinkronisasi otomatis notifikasi domain (Kemitraan Siap Reklas & Barang Sudah Tutup Buku)
        if (in_array($role, ['admin', 'master_admin'])) {
            self::syncDomainNotifications();
        }

        $query = SystemNotification::query()->where('created_at', '>=', now()->subDays(14));

        if (in_array($role, ['admin', 'master_admin'])) {
            $query->where(function ($q) use ($userId) {
                $q->where('role_target', 'admin,master_admin')
                  ->orWhere('role_target', 'all')
                  ->orWhere('user_id', $userId);
            });
        } else {
            $query->where(function ($q) use ($userId, $userUnitId, $userUnitNama) {
                $q->where('user_id', $userId)
                  ->orWhere(function ($subQ) use ($userUnitId, $userUnitNama) {
                      $subQ->where('role_target', 'sub_admin')
                           ->where(function ($inner) use ($userUnitId, $userUnitNama) {
                               if ($userUnitId) {
                                   $inner->where('unit_id', $userUnitId);
                               }
                               if ($userUnitNama) {
                                   $inner->orWhere('ruangan_target', 'LIKE', '%' . $userUnitNama . '%');
                               }
                               $inner->orWhere(function ($noTarget) {
                                   $noTarget->whereNull('unit_id')->whereNull('ruangan_target');
                               });
                           });
                  })
                  ->orWhere('role_target', 'all');
            });
        }

        $notifications = $query->orderBy('id', 'desc')->take($limit)->get();

        $unreadCount = $notifications->filter(function ($notif) use ($userId) {
            $readers = $notif->read_by_users ?? [];
            return !in_array($userId, $readers);
        })->count();

        // Format waktu relatif dalam Bahasa Indonesia (singkat & rapi)
        Carbon::setLocale('id');

        $formatted = $notifications->map(function ($notif) use ($userId) {
            $readers = $notif->read_by_users ?? [];
            $isUnread = !in_array($userId, $readers);

            $createdAt = $notif->created_at ? Carbon::parse($notif->created_at) : now();
            $timeAgo = $createdAt->locale('id')->diffForHumans([
                'parts' => 1,
                'short' => false,
            ]);

            return [
                'id'         => $notif->id,
                'title'      => $notif->title,
                'message'    => $notif->message,
                'type'       => $notif->type,
                'link'       => self::normalizeLink($notif),
                'is_unread'  => $isUnread,
                'time_ago'   => $timeAgo,
                'created_at' => $createdAt->format('d/m/Y H:i'),
            ];
        });

        return [
            'notifications' => $formatted,
            'unread_count'  => $unreadCount,
        ];
    }

    /**
     * Tandai satu notifikasi tertentu sebagai telah dibaca
     */
    public static function markAsReadForUser(int $notifId, ?User $user): bool
    {
        if (!$user) return false;

        return DB::transaction(function () use ($notifId, $user) {
            $notif = SystemNotification::find($notifId);
            if (!$notif) return false;

            $readers = $notif->read_by_users ?? [];
            if (!in_array($user->id, $readers)) {
                $readers[] = $user->id;
                $notif->read_by_users = array_values(array_unique($readers));
                $notif->save();
            }
            return true;
        });
    }

    /**
     * Tandai semua notifikasi pengguna sebagai telah dibaca
     */
    public static function markAllAsReadForUser(?User $user): bool
    {
        if (!$user) return false;

        return DB::transaction(function () use ($user) {
            $res = self::getForUser($user, 100);
            $ids = collect($res['notifications'])->pluck('id')->toArray();

            if (empty($ids)) return true;

            $notifs = SystemNotification::whereIn('id', $ids)->get();
            foreach ($notifs as $notif) {
                $readers = $notif->read_by_users ?? [];
                if (!in_array($user->id, $readers)) {
                    $readers[] = $user->id;
                    $notif->read_by_users = array_values(array_unique($readers));
                    $notif->save();
                }
            }

            return true;
        });
    }

    /**
     * Isi data notifikasi awal dari transaksi riil yang sudah ada di sistem (format singkat & padat)
     */
    public static function seedInitialNotifications(): void
    {
        SystemNotification::truncate();

        // 1. Notifikasi ASTAP Baru
        $recentAstaps = Astap::latest('id')->take(4)->get();
        foreach ($recentAstaps as $a) {
            self::sendToAdminAndMaster(
                "Aset Baru: {$a->nama_barang}",
                "{$a->jumlah_volume} {$a->satuan} • " . ($a->tahun_perolehan ?: date('Y')),
                'astap',
                route('astap.index')
            );
        }

        // 2. Notifikasi Distribusi
        $recentDistribusis = Distribusi::with('unit')->latest('id')->take(4)->get();
        foreach ($recentDistribusis as $d) {
            $unitName = $d->unit?->nama ?? 'Ruangan RSUD';
            $status = $d->status ?: 'Telah Diterima';
            
            // Untuk Admin & Master Admin
            self::sendToAdminAndMaster(
                "Distribusi: {$unitName}",
                "{$d->kode} • Status: {$status}",
                'distribusi',
                route('distribusi.index')
            );

            // Untuk Sub Admin unit tersebut
            if ($d->unit_id) {
                self::sendToUnitSubAdmin(
                    $d->unit_id,
                    $unitName,
                    "Distribusi Masuk: {$unitName}",
                    "{$d->kode} • Status: {$status}",
                    'distribusi',
                    route('distribusi.index')
                );
            }
        }

        // 3. Notifikasi Mutasi
        $recentMutasis = AstapMutasi::latest('id')->take(4)->get();
        foreach ($recentMutasis as $m) {
            $status = $m->status ?: 'Selesai';

            // Untuk Admin & Master Admin
            self::sendToAdminAndMaster(
                "Mutasi: {$m->ruangan_asal} → {$m->ruangan_tujuan}",
                "{$m->nomor_bamb} • Status: {$status}",
                'mutasi',
                route('mutasi.index')
            );

            // Untuk Sub Admin ruangan tujuan
            $targetUnit = Unit::where('nama', $m->ruangan_tujuan)->first();
            self::sendToUnitSubAdmin(
                $targetUnit?->id,
                $m->ruangan_tujuan,
                "Mutasi Masuk: dari {$m->ruangan_asal}",
                "{$m->nomor_bamb} • Status: {$status}",
                'mutasi',
                route('mutasi.index')
            );
        }
    }

    /**
     * Sinkronisasi notifikasi domain otomatis (throttled 5 menit):
     * 1. Kemitraan (KSO/Sewa/BGS/KSPI) dengan status Konsesi Berakhir (siap direklasifikasi)
     * 2. Barang / ASTAP yang statusnya sudah Tutup Buku
     */
    public static function syncDomainNotifications(bool $force = false): void
    {
        if (!$force && Cache::has('sys_notif_domain_sync_lock')) {
            return;
        }
        Cache::put('sys_notif_domain_sync_lock', true, now()->addMinutes(5));

        try {
            $today = Carbon::today();

            // 1. Sinkronkan status konsesi kemitraan yang sudah melewati tanggal_selesai
            AstapKemitraan::where('is_deleted', 0)
                ->whereIn('status_konsesi', ['Aktif', 'Perpanjangan'])
                ->whereNotNull('tanggal_selesai')
                ->where('tanggal_selesai', '<', $today)
                ->update(['status_konsesi' => 'Konsesi Berakhir']);

            // Ambil daftar kemitraan yang berstatus Konsesi Berakhir (siap direklasifikasi / ditindaklanjuti)
            $readyKemitraans = AstapKemitraan::with('astap')
                ->where('is_deleted', 0)
                ->where('status_konsesi', 'Konsesi Berakhir')
                ->whereHas('astap', function ($q) {
                    $q->where('is_deleted', 0)
                      ->whereHas('registers', fn($rq) => $rq->where('is_deleted', 0));
                })
                ->orderBy('tanggal_selesai', 'desc')
                ->get();

            if ($readyKemitraans->isNotEmpty()) {
                $recentKmtMsgs = SystemNotification::where('type', 'kemitraan')
                    ->where('created_at', '>=', now()->subDays(14))
                    ->pluck('message')
                    ->implode("\n");

                $notifiedIds = Cache::get('sys_notif_kmt_ready_ids', []);
                $unnotified = $readyKemitraans->filter(function ($k) use ($recentKmtMsgs, $notifiedIds) {
                    if (in_array($k->id, $notifiedIds)) {
                        return false;
                    }
                    $pks = trim((string) ($k->nomor_pks ?? ''));
                    if ($pks !== '' && $pks !== '-' && str_contains($recentKmtMsgs, $pks)) {
                        return false;
                    }
                    return true;
                })->values();

                if ($unnotified->isNotEmpty()) {
                    if ($unnotified->count() === 1) {
                        $k = $unnotified->first();
                        $namaBarang = $k->astap?->nama_barang ?? 'Aset Kemitraan';
                        $pks = trim((string) ($k->nomor_pks ?? '-'));
                        $mitra = trim((string) ($k->mitra_nama ?? 'Mitra Pihak Ketiga'));
                        $params = ['status' => 'Konsesi Berakhir'];
                        if ($pks !== '' && $pks !== '-') {
                            $params['search'] = $pks;
                        }

                        self::sendToAdminAndMaster(
                            "Kemitraan Siap Reklas: {$namaBarang}",
                            "PKS: {$pks} ({$mitra}) • Masa konsesi berakhir, siap direklasifikasi",
                            'kemitraan',
                            route('master.kemitraan', $params, false) . '#tabel-kemitraan'
                        );
                    } else {
                        $count = $unnotified->count();
                        $pksSample = $unnotified->pluck('nomor_pks')
                            ->filter(fn($v) => $v && $v !== '-')
                            ->take(3)
                            ->implode(', ');
                        $pksInfo = $pksSample ? "PKS: {$pksSample}" . ($count > 3 ? ', dll.' : '') : "{$count} kontrak PKS";

                        self::sendToAdminAndMaster(
                            "Kemitraan Siap Direklas ({$count} Kontrak)",
                            "{$pksInfo} • Konsesi berakhir — siap direklasifikasi",
                            'kemitraan',
                            route('master.kemitraan', ['status' => 'Konsesi Berakhir'], false) . '#tabel-kemitraan'
                        );
                    }

                    $mergedIds = array_values(array_unique(array_merge($notifiedIds, $unnotified->pluck('id')->all())));
                    Cache::put('sys_notif_kmt_ready_ids', $mergedIds, now()->addDays(14));
                }
            }

            // 2. Rekap barang / ASTAP yang statusnya sudah Tutup Buku
            $lockedAstaps = Astap::where('is_deleted', 0)
                ->get(['id', 'nama_barang', 'tahun_perolehan', 'triwulan'])
                ->filter(fn($a) => $a->isTutupBuku());

            $lockedCount = $lockedAstaps->count();
            if ($lockedCount > 0) {
                $expectedTitle = "Barang Sudah Tutup Buku ({$lockedCount} Aset)";
                $alreadyExists = SystemNotification::where('type', 'tutup_buku')
                    ->where('title', $expectedTitle)
                    ->where('created_at', '>=', now()->subDays(7))
                    ->exists();

                if (!$alreadyExists) {
                    $sampleNames = $lockedAstaps->take(2)->pluck('nama_barang')->filter()->implode(', ');
                    $sampleSuffix = $lockedCount > 2 ? ', dll.' : '';
                    $detailMsg = $sampleNames
                        ? "{$sampleNames}{$sampleSuffix} • Terkunci Read-Only (Tutup Buku)"
                        : "{$lockedCount} barang berstatus Tutup Buku • Terkunci Read-Only";

                    self::sendToAdminAndMaster(
                        $expectedTitle,
                        $detailMsg,
                        'tutup_buku',
                        route('astap.index', ['tutup_buku' => 'locked'], false) . '#tabel-astap'
                    );
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal sinkronisasi notifikasi domain: ' . $e->getMessage());
        }
    }

    /**
     * Normalisasi link notifikasi agar klik langsung mengarah ke tabel data target (termasuk notifikasi lama).
     */
    public static function normalizeLink(SystemNotification $notif): string
    {
        $rawLink = trim((string) ($notif->link ?? ''));
        $title = (string) ($notif->title ?? '');
        $message = (string) ($notif->message ?? '');
        $type = (string) ($notif->type ?? '');

        // Ubah URL absolut menjadi root-relative agar konsisten antara localhost, 127.0.0.1, maupun IP LAN
        if ($rawLink !== '' && preg_match('#^https?://#i', $rawLink)) {
            $parsedPath = parse_url($rawLink, PHP_URL_PATH) ?: '/';
            $parsedQuery = parse_url($rawLink, PHP_URL_QUERY);
            $parsedFrag = parse_url($rawLink, PHP_URL_FRAGMENT);
            $rawLink = $parsedPath
                . ($parsedQuery ? '?' . $parsedQuery : '')
                . ($parsedFrag ? '#' . $parsedFrag : '');
        }

        // Khusus notifikasi SK Penghapusan lama yang sempat mengarah ke /astap
        if (str_starts_with($title, 'SK Penghapusan Aset:')) {
            if ($rawLink === '' || str_contains($rawLink, '/astap')) {
                $params = ['tab' => 'sk_penghapusan'];
                if (preg_match('/SK:\s*([^•\n]+)/u', $message, $m)) {
                    $skNo = trim($m[1]);
                    if ($skNo !== '' && $skNo !== '-') {
                        $params['search'] = $skNo;
                    }
                }
                return route('recycle_bin.index', $params, false) . '#tabel-recycle-bin';
            }
        }

        if ($rawLink === '' || $rawLink === '#') {
            return match ($type) {
                'astap'          => route('astap.index', [], false) . '#tabel-astap',
                'belanja_barang' => route('master.belanja_barang', [], false) . '#tabel-belanja-barang',
                'distribusi'     => route('distribusi.index', [], false) . '#tabel-distribusi',
                'mutasi'         => route('mutasi.index', [], false) . '#tabel-mutasi',
                'tutup_buku'     => route('astap.index', ['tutup_buku' => 'locked'], false) . '#tabel-astap',
                'kemitraan'      => route('master.kemitraan', ['status' => 'Konsesi Berakhir'], false) . '#tabel-kemitraan',
                default          => '#',
            };
        }

        // Jika sudah memiliki fragment #..., pertahankan langsung
        if (str_contains($rawLink, '#')) {
            return $rawLink;
        }

        $path = parse_url($rawLink, PHP_URL_PATH) ?: $rawLink;

        if ($type === 'astap' && $path === '/astap') {
            return $rawLink . '#tabel-astap';
        }
        if ($type === 'belanja_barang' && str_contains($path, '/master-data/belanja-barang')) {
            if (!str_contains($rawLink, 'search=') && preg_match('/Faktur Belanja Barang:\s*(.+)$/u', $title, $m)) {
                $sep = str_contains($rawLink, '?') ? '&' : '?';
                return $rawLink . $sep . 'search=' . urlencode(trim($m[1])) . '#tabel-belanja-barang';
            }
            return $rawLink . '#tabel-belanja-barang';
        }
        if ($type === 'distribusi' && str_contains($path, '/distribusi')) {
            return $rawLink . '#tabel-distribusi';
        }
        if ($type === 'mutasi') {
            if (str_contains($path, '/mutasi-aset/eksternal')) {
                return $rawLink . '#tabel-mutasi-eksternal';
            }
            if (str_contains($path, '/mutasi-aset')) {
                if (!str_contains($rawLink, 'search=') && preg_match('/^([^•\n]+)/u', $message, $m)) {
                    $bamb = trim(str_replace('BAST:', '', $m[1]));
                    if ($bamb !== '') {
                        $sep = str_contains($rawLink, '?') ? '&' : '?';
                        return $rawLink . $sep . 'search=' . urlencode($bamb) . '#tabel-mutasi';
                    }
                }
                return $rawLink . '#tabel-mutasi';
            }
        }
        if ($type === 'tutup_buku') {
            if (str_contains($path, '/tutup-buku')) {
                return $rawLink . '#panel-tabel-aset';
            }
            return $rawLink . '#tabel-astap';
        }
        if ($type === 'kemitraan' && str_contains($path, '/master-data/kemitraan')) {
            return $rawLink . '#tabel-kemitraan';
        }

        return $rawLink;
    }
}
