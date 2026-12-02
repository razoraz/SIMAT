<x-layout title="Penyusutan Aset (1.3.7 & 1.5.5) - SIMAT-RK" :fullWidth="true">
    @section('page-title', 'Penyusutan Aset')
    @section('breadcrumb', 'Audit & Pemulihan / Penyusutan Aset Tetap (1.3.7) & Amortisasi ATB (1.5.5)')

    @include('pages.amortisasi_atb.partials.scripts')

    <div class="space-y-6 pb-12" x-data="amortisasiAtbApp()" x-cloak>
        {{-- 1. Header Banner & Filter Tahun/Triwulan --}}
        @include('pages.amortisasi_atb.partials.header')

        {{-- 2. KPI Cards Ringkasan Amortisasi ATB --}}
        @include('pages.amortisasi_atb.partials.kpi_cards')

        {{-- 3. Tabel Kertas Kerja Amortisasi ATB (Tunggal) --}}
        @include('pages.amortisasi_atb.partials.table_amortisasi')

        {{-- 4. Modal Rincian Jadwal Amortisasi Per Aset --}}
        @include('pages.amortisasi_atb.partials.modal_jadwal')

        {{-- 5. Modal Pengaturan Tarif & Rekap Akumulasi 1.5.5 --}}
        @include('pages.amortisasi_atb.partials.rekap_jenis')
    </div>
</x-layout>
