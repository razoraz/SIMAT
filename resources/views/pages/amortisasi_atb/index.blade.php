<x-layout title="Amortisasi ATB (Aset Tidak Berwujud) - SIMAT-RK" :fullWidth="true">
    @section('page-title', 'Amortisasi ATB')
    @section('breadcrumb', 'Audit & Pemulihan / Amortisasi Aset Tidak Berwujud (ATB)')

    @include('pages.amortisasi_atb.partials.scripts')

    <div class="space-y-6 pb-12" x-data="amortisasiAtbApp()" x-cloak>
        {{-- 1. Header Banner & Filter Tahun/Triwulan --}}
        @include('pages.amortisasi_atb.partials.header')

        {{-- 2. KPI Cards Ringkasan Amortisasi ATB --}}
        @include('pages.amortisasi_atb.partials.kpi_cards')

        {{-- 3. Tabel Kertas Kerja Amortisasi ATB (Garis Lurus 5 Tahun) --}}
        @include('pages.amortisasi_atb.partials.table_amortisasi')

        {{-- 4. Modal Rincian Jadwal Amortisasi 5 Tahun Per Aset --}}
        @include('pages.amortisasi_atb.partials.modal_jadwal')
    </div>
</x-layout>
