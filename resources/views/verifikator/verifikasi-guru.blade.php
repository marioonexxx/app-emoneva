@extends('layouts.navbar')
@section('title', 'Dashboard Verifikator EMON & EVA Pake Batik')

@section('content')
    <main>
        <header class="page-header page-header-dark bg-gradient-primary-to-secondary pb-10">
            <div class="container-xl px-4">
                <div class="page-header-content pt-4">
                    <div class="row align-items-center justify-content-between">
                        <div class="col-auto mt-4">
                            <h1 class="page-header-title">
                                <div class="page-header-icon"><i data-feather="check"></i></div>
                                Verfikasi Data Guru
                            </h1>
                        </div>
                        <div class="col-12 col-xl-auto mt-4">Verifikasi Data Guru</div>
                    </div>
                </div>
            </div>
        </header>

        <div class="container-xl px-4 mt-n10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Daftar Guru</span>


                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="tabel-sekolah">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Guru</th>
                                    <th>Asal Sekolah</th>
                                    <th>Kecamatan</th>
                                    <th>Kabupaten/Kota</th>
                                    <th>Status</th>
                                    <th>NIP</th>
                                    <th>NUPTK</th>
                                    <th>Detail</th>
                                    <th>Status</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>




    </main>
@endsection

@section('scripts')
    <script>
        @if (session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: '{{ session('success') }}',
                timer: 2000,
                showConfirmButton: false
            });
        @endif

        @if (session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: '{{ session('error') }}',
            });
        @endif
    </script>

    {{-- jQuery & DataTables --}}
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(function() {
            const URL_DETAIL = @json(route('verifikasi-guru.show', ':id'));
            const STATUS = {
                0: ['warning', 'clock', 'Menunggu Verifikasi'],
                1: ['success', 'check-circle', 'Terverifikasi'],
                2: ['danger', 'x-circle', 'Ditolak'],
                3: ['primary', 'edit', 'Revisi'],
            };
            const LAINNYA = ['secondary', 'minus-circle', '-'];
            const badge = ([warna, ikon, label]) =>
                `<span class="badge bg-${warna} d-inline-flex align-items-center">${feather.icons[ikon].toSvg({ class: 'me-1' })} ${label}</span>`;
            const teks = data => ({ data, defaultContent: '-', render: $.fn.dataTable.render.text() });

            $.fn.dataTable.ext.errMode = 'none';

            // Server hanya mengirim baris untuk halaman yang dibuka
            $('#tabel-sekolah')
                .on('error.dt', () => Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: 'Data guru gagal dimuat. Muat ulang halaman, lalu login kembali jika diminta.',
                }))
                .DataTable({
                    serverSide: true,
                    processing: true,
                    searchDelay: 400,
                    ajax: @json(route('verifikasi-guru.data')),
                    order: [],
                    columns: [
                        { data: null, orderable: false, render: (d, t, r, meta) => meta.settings._iDisplayStart + meta.row + 1 },
                        teks('nama'),
                        teks('sekolah'),
                        teks('kecamatan'),
                        teks('kota'),
                        teks('status'),
                        teks('nip'),
                        teks('nuptk'),
                        {
                            data: 'id',
                            orderable: false,
                            render: (id, t, guru) => (guru.status_verifikasi ?? 0) == 0 ?
                                `<a href="${URL_DETAIL.replace(':id', id)}" class="btn btn-info btn-sm">Lihat</a>` : '-',
                        },
                        { data: 'status_verifikasi', render: status => badge(STATUS[status ?? 0] ?? LAINNYA) },
                        teks('catatan_verifikasi'),
                    ],
                });
        });
    </script>
@endsection
