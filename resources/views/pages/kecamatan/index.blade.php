@extends('layouts.navbar')
@section('title','Pengaturan Data Kecamatan')

@section('content')
    <main>
        <header class="page-header page-header-dark bg-gradient-primary-to-secondary pb-10">
            <div class="container-xl px-4">
                <div class="page-header-content pt-4">
                    <div class="row align-items-center justify-content-between">
                        <div class="col-auto mt-4">
                            <h1 class="page-header-title">
                                <div class="page-header-icon"><i data-feather="home"></i></div>
                                Pengaturan Data Kecamatan
                            </h1>
                        </div>
                        <div class="col-12 col-xl-auto mt-4">Kecamatan</div>
                    </div>
                </div>
            </div>
        </header>

        <div class="container-xl px-4 mt-n10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Tabel Kecamatan</span>
                    <button type="button" class="btn btn-primary btn-sm" id="btnTambah">
                        + Tambah
                    </button>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="tabel-kecamatan">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Kecamatan</th>
                                    <th>Nama Kota</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Satu modal dipakai bersama untuk tambah dan edit semua kecamatan --}}
        <div class="modal fade" id="modalForm" tabindex="-1">
            <div class="modal-dialog">
                <form id="formData" class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="inputNama">Nama Kecamatan</label>
                            <input type="text" name="nama" id="inputNama" class="form-control" maxlength="255" required>
                            <div class="invalid-feedback" data-error="nama"></div>
                        </div>
                        <div class="mb-3">
                            <label for="inputKota">Kabupaten/Kota</label>
                            <select name="kota_id" id="inputKota" class="form-control" required>
                                <option value="">-- Pilih Kota --</option>
                                @foreach ($kotaList as $kota)
                                    <option value="{{ $kota->id }}">{{ $kota->nama }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error="kota_id"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-primary" type="submit">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Satu modal hapus untuk semua kecamatan --}}
        <div class="modal fade" id="modalHapus" tabindex="-1">
            <div class="modal-dialog">
                <form id="formHapus" class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Hapus Kecamatan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>Yakin ingin menghapus <strong id="hapusNama"></strong>?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-danger" type="submit">Hapus</button>
                    </div>
                </form>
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

    <script src="{{ asset('js/crud-tabel.js') }}?v={{ filemtime(public_path('js/crud-tabel.js')) }}"></script>
    <script>
        $(function() {
            crudTabel({
                tabel: '#tabel-kecamatan',
                url: @json(route('kecamatan.index')),
                csrf: @json(csrf_token()),
                data: @json($data),
                kolom: ['nama', 'kota_nama'],
                nama: kecamatan => kecamatan.nama,
                label: 'Kecamatan',
            });
        });
    </script>
@endsection
