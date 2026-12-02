<x-layout title="Penyusutan Aset (1.3.7 & 1.5.5) - SIMAT-RK" :fullWidth="true">
    @section('page-title', 'Penyusutan Aset')
    @section('breadcrumb', 'Audit & Pemulihan / Penyusutan Aset Tetap (1.3.7) & Amortisasi ATB (1.5.5)')

    @include('pages.penyusutan_aset.partials.scripts')

    <div class="space-y-6 pb-12" x-data="amortisasiAtbApp()" x-cloak>
        {{-- 1. Header Banner & Filter Tahun/Triwulan --}}
        @include('pages.penyusutan_aset.partials.header')

        {{-- 2. KPI Cards Ringkasan Penyusutan Aset --}}
        @include('pages.penyusutan_aset.partials.kpi_cards')

        {{-- 3. Tabel Kertas Kerja Penyusutan Aset (Tunggal) --}}
        @include('pages.penyusutan_aset.partials.table_penyusutan')

        {{-- 4. Modal Rincian Jadwal Penyusutan Per Aset --}}
        @include('pages.penyusutan_aset.partials.modal_jadwal')

        {{-- 5. Modal Pengaturan Tarif & Rekap Akumulasi --}}
        @include('pages.penyusutan_aset.partials.rekap_jenis')
    </div>
</x-layout>
