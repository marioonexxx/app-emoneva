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
                                <div class="page-header-icon"><i data-feather="home"></i></div>
                                Data Sekolah
                            </h1>
                        </div>
                        <div class="col-12 col-xl-auto mt-4">Pengaturan Data Sekolah</div>
                    </div>
                </div>
            </div>
        </header>

        <div class="container-xl px-4 mt-n10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold">Daftar Sekolah</span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-primary d-flex align-items-center" id="btnTambah">
                            <i data-feather="plus" class="me-1"></i>
                            <span>Tambah</span>
                        </button>
                        <button class="btn btn-sm btn-success d-flex align-items-center" data-bs-toggle="modal"
                            data-bs-target="#modalUpload">
                            <i data-feather="upload" class="me-1"></i>
                            <span>Upload Excel</span>
                        </button>
                    </div>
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
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Satu modal dipakai bersama untuk tambah dan edit semua sekolah --}}
        <div class="modal fade" id="modalForm" tabindex="-1">
            <div class="modal-dialog">
                <form id="formData" class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="inputNpsn">NPSN</label>
                            <input type="text" name="npsn" id="inputNpsn" class="form-control" maxlength="255" required>
                            <div class="invalid-feedback" data-error="npsn"></div>
                        </div>
                        <div class="mb-3">
                            <label for="inputNama">Nama Sekolah</label>
                            <input type="text" name="nama" id="inputNama" class="form-control" maxlength="255" required>
                            <div class="invalid-feedback" data-error="nama"></div>
                        </div>
                        <div class="mb-3">
                            <label for="inputTingkatan">Tingkatan</label>
                            <select name="tingkatan" id="inputTingkatan" class="form-control" required>
                                <option value="">-- Pilih Tingkatan --</option>
                                @foreach (['TK', 'SD', 'SMP', 'SMA', 'SMK', 'TKLB', 'SDLB', 'SMPLB', 'SMALB', 'SLB'] as $tingkatan)
                                    <option value="{{ $tingkatan }}">{{ $tingkatan }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error="tingkatan"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-primary" type="submit">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Satu modal hapus untuk semua sekolah --}}
        <div class="modal fade" id="modalHapus" tabindex="-1">
            <div class="modal-dialog">
                <form id="formHapus" class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Hapus Sekolah</h5>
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

        {{-- Modal Upload Excel --}}
        <div class="modal fade" id="modalUpload" tabindex="-1">
            <div class="modal-dialog">
                <form id="formUpload" action="{{ route('sekolah.import') }}" method="POST" enctype="multipart/form-data"
                    class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Upload Data Sekolah dari Excel</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3 text-muted">
                            Pastikan file Excel memiliki kolom:
                            <strong>NPSN, Nama Sekolah, Tingkatan</strong>.
                        </p>
                        <div class="mb-3">
                            <label class="form-label">Pilih File Excel (.xlsx / .xls)</label>
                            <input type="file" name="file" accept=".xlsx,.xls" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-success" type="submit">Upload</button>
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
                tabel: '#tabel-sekolah',
                url: @json(route('sekolah.index')),
                csrf: @json(csrf_token()),
                data: @json($data),
                kolom: ['npsn', 'nama', 'tingkatan'],
                nama: sekolah => `${sekolah.npsn ?? '-'} - ${sekolah.nama ?? '-'}`,
                label: 'Sekolah',
            });

            document.getElementById('formUpload').addEventListener('submit', function() {
                tombolMemproses(this, true);
            });
        });
    </script>
@endsection
