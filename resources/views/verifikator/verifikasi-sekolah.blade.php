@extends('layouts.navbar')
@yield('title', 'Pengaturan Data Sekolah')

@section('content')
    <main>
        <header class="page-header page-header-dark bg-gradient-primary-to-secondary pb-10">
            <div class="container-xl px-4">
                <div class="page-header-content pt-4">
                    <div class="row align-items-center justify-content-between">
                        <div class="col-auto mt-4">
                            <h1 class="page-header-title">
                                <div class="page-header-icon"><i data-feather="list"></i></div>
                                Monitoring dan Verifikasi Data Sekolah
                            </h1>
                        </div>
                        <div class="col-12 col-xl-auto mt-4">Monitoring dan Verifikasi Data Sekolah</div>
                    </div>
                </div>
            </div>
        </header>

        <div class="container-xl px-4 mt-n10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Daftar Sekolah</span>

                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="tabel-sekolah">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>NPSN</th>
                                    <th>Nama Sekolah</th>
                                    <th>Tingkatan</th>
                                    <th>Kecamatan</th>
                                    <th>Kabupaten/Kota</th>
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
            const URL_DETAIL = @json(route('verifikasi-sekolah.show', ':id'));
            const STATUS = {
                1: ['warning', 'clock', 'Menunggu Verifikasi'],
                2: ['success', 'check-circle', 'Terverifikasi'],
                3: ['primary', 'edit', 'Revisi'],
            };
            const MENUNGGU_INPUTAN = ['secondary', 'minus-circle', 'Menunggu Inputan'];
            const badge = ([warna, ikon, label]) =>
                `<span class="badge bg-${warna} d-inline-flex align-items-center">${feather.icons[ikon].toSvg({ class: 'me-1' })} ${label}</span>`;
            const teks = data => ({ data, defaultContent: '-', render: $.fn.dataTable.render.text() });

            $('#tabel-sekolah').DataTable({
                data: @json($data).map((sekolah, i) => ({ ...sekolah, no: i + 1 })),
                deferRender: true, // baris hanya dibuat saat halamannya dibuka
                columns: [
                    { data: 'no' },
                    teks('npsn'),
                    teks('nama'),
                    teks('tingkatan'),
                    teks('kecamatan'),
                    teks('kota'),
                    {
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        render: (id, t, sekolah) => STATUS[sekolah.status_verifikasi] ?
                            `<a href="${URL_DETAIL.replace(':id', id)}" target="_blank" class="btn btn-info btn-sm">Lihat</a>` : '-',
                    },
                    {
                        data: 'status_verifikasi',
                        render: (status, tipe) => {
                            const isi = STATUS[status] ?? MENUNGGU_INPUTAN;
                            return tipe === 'display' ? badge(isi) : isi[2];
                        },
                    },
                    teks('keterangan_verifikasi'),
                ],
            });
        });
    </script>
@endsection
