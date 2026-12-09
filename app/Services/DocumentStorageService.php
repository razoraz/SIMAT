<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DocumentStorageService
{
    /**
     * Daftar tabel dan kolom penyimpan path berkas untuk pengecekan deduplikasi saat hapus.
     *
     * @var array<string, array<int, string>>
     */
    private const DOCUMENT_REFERENCE_MAP = [
        'astap_belanja_barangs'    => ['dokumen_faktur', 'dokumen_kuitansi'],
        'astap_hibahs'             => ['dokumen_path'],
        'astap_kemitraans'         => ['dokumen_path', 'dokumen_adendum_path', 'berkas_ba_terminasi'],
        'astap_kemitraan_adendums' => ['berkas_path'],
        'mutasi_eksternals'        => ['dokumen_lampiran'],
        'astap_reklasis'           => ['dokumen_path'],
    ];

    /**
     * Simpan file unggahan dengan deduplikasi berbasis hash SHA-256.
     * Jika file ber-isi identik sudah ada di folder tujuan, path lama dipakai ulang
     * sehingga tidak menumpuk salinan duplikat di penyimpanan server.
     */
    public static function storeUploadedFile(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        $safeFolder = trim($directory, '/');
        $realPath = $file->getRealPath();
        $hash = $realPath && is_file($realPath)
            ? hash_file('sha256', $realPath)
            : sha1(uniqid('', true) . $file->getClientOriginalName());

        $ext = strtolower($file->getClientOriginalExtension() ?: ($file->extension() ?: 'bin'));
        $ext = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'bin';

        $filename = 'sha256_' . $hash . '.' . $ext;
        $targetPath = $safeFolder !== '' ? ($safeFolder . '/' . $filename) : $filename;

        if (!Storage::disk($disk)->exists($targetPath)) {
            Storage::disk($disk)->putFileAs($safeFolder, $file, $filename);
        }

        return $targetPath;
    }

    /**
     * Hapus berkas fisik di disk hanya jika sudah tidak direferensikan oleh entri tabel lain.
     */
    public static function deleteIfUnreferenced(
        ?string $path,
        ?string $ignoreTable = null,
        mixed $ignoreId = null,
        string $disk = 'public'
    ): bool {
        if (empty($path)) {
            return false;
        }

        $cleanPath = ltrim($path, '/');
        if (!Storage::disk($disk)->exists($cleanPath)) {
            return false;
        }

        if (self::isPathReferenced($cleanPath, $ignoreTable, $ignoreId)) {
            return false;
        }

        return Storage::disk($disk)->delete($cleanPath);
    }

    /**
     * Periksa apakah path berkas masih dipakai oleh baris lain di tabel dokumen.
     */
    public static function isPathReferenced(
        string $path,
        ?string $ignoreTable = null,
        mixed $ignoreId = null
    ): bool {
        foreach (self::DOCUMENT_REFERENCE_MAP as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $existingCols = array_values(array_filter(
                $columns,
                static fn (string $col): bool => Schema::hasColumn($table, $col)
            ));

            if (empty($existingCols)) {
                continue;
            }

            $query = DB::table($table)->where(function ($q) use ($existingCols, $path) {
                foreach ($existingCols as $idx => $col) {
                    if ($idx === 0) {
                        $q->where($col, $path);
                    } else {
                        $q->orWhere($col, $path);
                    }
                }
            });

            if (Schema::hasColumn($table, 'is_deleted')) {
                $query->where('is_deleted', 0);
            }

            if ($ignoreTable === $table && $ignoreId !== null) {
                $query->where('id', '!=', $ignoreId);
            }

            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }
}
