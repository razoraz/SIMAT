<x-layout title="Data ASTAP - SIMAT-RK" :fullWidth="true">
    @section('page-title', 'Data ASTAP')
    @section('breadcrumb', 'Master Utama / Data ASTAP')

    <script>
        window.dbMitraKemitraans = @json($dbMitraKemitraans ?? []);
        window.dbSkpdDirectory = @json($dbSkpdDirectory ?? []);
        window.dbSkpdAsals = @json($dbSkpdAsals ?? []);
        window.dbPejabats = @json($dbPejabats ?? []);
    </script>

    <!-- 1. Script Ekspor Multi-Sheet Excel & Logika Alpine.js (astapCatalog) -->
    @include('pages.astap.index_partials.scripts')
    @include('pages.mutasi_eksternal.index_partials.scripts_export')

    <div x-data="astapCatalog()" x-cloak class="space-y-6">

        <!-- 2. Header Banner & Statistik Ringkas -->
        @include('pages.astap.index_partials.header_banner')

        <!-- 3. Filter Bar (KIB, Tahun, Triwulan, Search & Tombol Ekspor) -->
        @include('pages.astap.index_partials.filter_bar')

        <!-- 4. Tabel Katalog Data ASTAP Utama -->
        @include('pages.astap.index_partials.table')

        <!-- 5. Modal Detail Lengkap ASTAP & Rincian Register NIBAR -->
        @include('pages.astap.index_partials.modal_detail')

        <!-- 6. Modal Pratinjau & Download Label QR Code -->
        @include('pages.astap.index_partials.modal_qr')

        <!-- 7. Modal Konfirmasi Tindakan Global -->
        @include('pages.astap.index_partials.modal_confirm')

        <!-- 7b. Modal Konfirmasi Pindahkan ke Tong Sampah (Sesuai Mutasi Eksternal) -->
        @include('pages.astap.index_partials.modal_delete')

        <!-- 7c. Modal SK Penghapusan Resmi BMD -->
        @include('pages.astap.index_partials.modal_sk_penghapusan')

        <!-- 8. Modal Pilih Tahun & Triwulan untuk Ekspor Excel -->
        @include('pages.astap.index_partials.modal_export_excel')

        <!-- 9. Modal Dialog: Rapikan & Urutkan Ulang NIBAR -->
        @include('pages.astap.index_partials.modal_resequence_nibar')

        <!-- 10. Modal Dialog: Reklasifikasi Aset Tetap (RSDK) -->
        @include('pages.astap.index_partials.modal_reklas')

        <!-- 11. Global Floating Toast Notification Popup -->
        @include('pages.astap.index_partials.toast')

    </div>
</x-layout>
