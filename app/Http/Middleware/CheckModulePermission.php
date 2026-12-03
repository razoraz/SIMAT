<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckModulePermission
{
    /**
     * Handle an incoming request and verify module permissions.
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        if (!Auth::check()) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Sesi login telah berakhir. Silakan login kembali.'], 401);
            }
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = Auth::user();

        // 1. Master Admin selalu memiliki wewenang penuh
        if ($user->role === 'master_admin') {
            return $next($request);
        }

        $moduleList = array_map('trim', explode(',', $module));

        // 2. Admin Operasional: periksa izin modul / sub-aksi
        if ($user->role === 'admin') {
            foreach ($moduleList as $mod) {
                if (str_contains($mod, '.')) {
                    [$parentMod, $subAction] = explode('.', $mod, 2);
                    if ($user->canDo($parentMod, $subAction)) {
                        return $next($request);
                    }
                } else {
                    if ($user->canAccess($mod)) {
                        return $next($request);
                    }
                }
            }

            $moduleLabels = [
                'astap'            => 'Data ASTAP (KIB A–F & ATB)',
                'belanja_barang'   => 'Belanja Barang',
                'distribusi'       => 'Distribusi ASTAP',
                'mutasi_internal'  => 'Mutasi Internal (Antar-Unit)',
                'mutasi_eksternal' => 'Mutasi Eksternal (Antar-OPD)',
                'mutasi'           => 'Mutasi Aset',
                'reklas'           => 'Reklasifikasi Aset',
                'hibah'            => 'Hibah Aset (Masuk & Keluar)',
                'kemitraan'        => 'Kemitraan Aset (KSO / BGS / Sewa)',
                'bast'             => 'Berita Acara (BAST)',
                'audit_laporan'    => 'Audit & Pelaporan BMD',
                'unit'             => 'Unit & Paviliun',
                'master_data'      => 'Master Data SIPD',
                'users'            => 'Manajemen Pengguna',
                'recycle_bin'      => 'Pusat Data Terhapus (Recycle Bin)',
            ];
            $firstMod = explode('.', $moduleList[0])[0];
            $modName = $moduleLabels[$firstMod] ?? strtoupper($firstMod);

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "Akses Ditolak: Anda tidak memiliki wewenang untuk modul / aksi {$modName}."
                ], 403);
            }

            abort(403, "Akses Ditolak: Akun Anda tidak memiliki wewenang untuk mengakses fitur / aksi {$modName}. Silakan hubungi Master Admin untuk mendapatkan hak akses.");
        }

        // 3. Sub Admin: hanya modul tertentu yang diizinkan untuk ruangan (misal: astap katalog, kir, pengajuan distribusi, mutasi internal)
        $isRestricted = true;
        foreach ($moduleList as $mod) {
            $baseMod = explode('.', $mod)[0];
            if (!in_array($baseMod, ['unit', 'master_data', 'users', 'bast', 'mutasi_eksternal', 'reklas', 'hibah', 'kemitraan', 'belanja_barang', 'recycle_bin', 'audit_laporan'], true)) {
                $isRestricted = false;
                break;
            }
        }
        if ($isRestricted) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses Ditolak: Modul ini hanya untuk staf Admin Pusat.'
                ], 403);
            }
            abort(403, 'Akses Ditolak: Halaman ini hanya untuk wewenang Admin Operasional Pusat.');
        }

        return $next($request);
    }
}
