@extends('layouts.navbar')
@section('title', 'Pengaturan Operator Sekolah')

@section('content')
    <main>
        <header class="page-header page-header-dark bg-gradient-primary-to-secondary pb-10">
            <div class="container-xl px-4">
                <div class="page-header-content pt-4">
                    <div class="row align-items-center justify-content-between">
                        <div class="col-auto mt-4">
                            <h1 class="page-header-title">
                                <div class="page-header-icon"><i data-feather="users"></i></div>
                                Pengaturan Data Operator Sekolah
                            </h1>
                        </div>
                        <div class="col-12 col-xl-auto mt-4">Manajemen User Role Operator</div>
                    </div>
                </div>
            </div>
        </header>

        <div class="container-xl px-4 mt-n10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Daftar Operator Sekolah</span>
                    <button type="button" class="btn btn-primary btn-sm" id="btnTambah">
                        + Tambah
                    </button>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="tabel-operator">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Operator</th>
                                    <th>NPSN</th>
                                    <th>Nama Sekolah</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Satu modal dipakai bersama untuk tambah dan edit semua operator --}}
        <div class="modal fade" id="modalForm" tabindex="-1">
            <div class="modal-dialog">
                <form id="formData" class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="inputNama">Nama</label>
                            <input type="text" name="name" id="inputNama" class="form-control" required>
                            <div class="invalid-feedback" data-error="name"></div>
                        </div>
                        <div class="mb-3">
                            <label for="inputNpsn">Email/NPSN</label>
                            <input type="text" name="email" id="inputNpsn" class="form-control" required>
                            <div class="invalid-feedback" data-error="email"></div>
                        </div>
                        <div class="mb-3" data-hanya-edit>
                            <label for="inputPassword">Password Baru</label>
                            <input type="text" name="password" id="inputPassword" class="form-control" minlength="6"
                                autocomplete="off" placeholder="Kosongkan jika tidak diubah">
                            <div class="invalid-feedback" data-error="password"></div>
                        </div>
                        <div class="mb-3">
                            <label for="inputSekolah">Sekolah</label>
                            <select name="sekolah_id" id="inputSekolah" class="form-control" required>
                                <option value="">- Pilih Sekolah -</option>
                                @foreach ($sekolah as $s)
                                    <option value="{{ $s->id }}">{{ $s->nama }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error="sekolah_id"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-primary" type="submit">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Satu modal hapus untuk semua operator --}}
        <div class="modal fade" id="modalHapus" tabindex="-1">
            <div class="modal-dialog">
                <form id="formHapus" class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Hapus Operator</h5>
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
    </script>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script src="{{ asset('js/crud-tabel.js') }}?v={{ filemtime(public_path('js/crud-tabel.js')) }}"></script>
    <script>
        $(function() {
            crudTabel({
                tabel: '#tabel-operator',
                url: @json(route('operator-sekolah.index')),
                csrf: @json(csrf_token()),
                data: @json($users),
                kolom: ['name', 'email', 'sekolah_nama'],
                nama: operator => operator.name,
                label: 'Operator Sekolah',
            });
        });
    </script>
@endsection
