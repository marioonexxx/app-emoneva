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
                <form id="formSekolah" class="modal-content">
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

    <script>
        $(function() {
            const URL_SEKOLAH = @json(route('sekolah.index'));
            const CSRF = @json(csrf_token());
            const teks = $.fn.dataTable.render.text();
            const tombolAksi =
                `<button type="button" class="btn btn-sm btn-warning btn-edit" aria-label="Edit">${feather.icons['edit'].toSvg()}</button>
                 <button type="button" class="btn btn-sm btn-danger btn-hapus" aria-label="Hapus">${feather.icons['trash-2'].toSvg()}</button>`;

            // Baris dibuat hanya saat halamannya dibuka (deferRender), bukan sekaligus
            const tabel = $('#tabel-sekolah').DataTable({
                data: @json($data).map((sekolah, i) => ({ ...sekolah, no: i + 1 })),
                deferRender: true,
                columns: [
                    { data: 'no' },
                    { data: 'npsn', render: teks },
                    { data: 'nama', render: teks },
                    { data: 'tingkatan', render: teks },
                    { data: null, defaultContent: tombolAksi, orderable: false, searchable: false },
                ],
            });

            const formSekolah = document.getElementById('formSekolah');
            const formHapus = document.getElementById('formHapus');
            const modalForm = new bootstrap.Modal('#modalForm');
            const modalHapus = new bootstrap.Modal('#modalHapus');
            let barisAktif = null; // null = tambah sekolah baru

            function hapusPesanError() {
                formSekolah.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            }

            function bukaForm(baris) {
                const sekolah = baris?.data();
                const pilihan = formSekolah.elements.tingkatan;
                barisAktif = baris;
                hapusPesanError();
                formSekolah.reset();
                pilihan.querySelector('[data-sementara]')?.remove();

                if (sekolah) {
                    const tingkatan = sekolah.tingkatan ?? '';
                    // Data hasil impor bisa berisi tingkatan di luar daftar; jangan sampai berubah diam-diam
                    if (![...pilihan.options].some(o => o.value === tingkatan)) {
                        const opsi = new Option(tingkatan, tingkatan);
                        opsi.dataset.sementara = '';
                        pilihan.add(opsi);
                    }
                    formSekolah.elements.npsn.value = sekolah.npsn ?? '';
                    formSekolah.elements.nama.value = sekolah.nama ?? '';
                    pilihan.value = tingkatan;
                }

                formSekolah.querySelector('.modal-title').textContent = sekolah ? 'Edit Sekolah' : 'Tambah Sekolah';
                modalForm.show();
            }

            function setMemproses(form, memproses) {
                const tombol = form.querySelector('[type="submit"]');
                tombol.dataset.label ??= tombol.textContent;
                tombol.disabled = memproses;
                tombol.textContent = memproses ? 'Memproses...' : tombol.dataset.label;
            }

            async function kirim(method, id, data = {}) {
                const respons = await fetch(id ? `${URL_SEKOLAH}/${id}` : URL_SEKOLAH, {
                    method,
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                    },
                    body: JSON.stringify(data),
                });
                const hasil = await respons.json().catch(() => null);

                if (respons.ok && hasil) return hasil;

                const pesan = {
                    401: 'Sesi Anda sudah berakhir. Muat ulang halaman lalu login kembali.',
                    404: 'Data sekolah tidak ditemukan. Muat ulang halaman.',
                    419: 'Sesi Anda sudah berakhir. Muat ulang halaman lalu login kembali.',
                    422: 'Periksa kembali data yang diisi.',
                } [respons.status] ?? 'Terjadi kesalahan di server. Silakan coba lagi.';
                throw Object.assign(new Error(pesan), { errors: hasil?.errors });
            }

            async function proses(form, aksi) {
                setMemproses(form, true);
                try {
                    const hasil = await aksi();
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: hasil.message,
                        timer: 2500,
                        showConfirmButton: false,
                    });
                } catch (e) {
                    if (e.errors) {
                        Object.entries(e.errors).forEach(([nama, pesan]) => {
                            form.elements[nama]?.classList.add('is-invalid');
                            const tempat = form.querySelector(`[data-error="${nama}"]`);
                            if (tempat) tempat.textContent = pesan[0];
                        });
                    } else {
                        const pesan = e instanceof TypeError ? 'Koneksi ke server gagal. Silakan coba lagi.' : e.message;
                        Swal.fire({ icon: 'error', title: 'Gagal', text: pesan });
                    }
                } finally {
                    setMemproses(form, false);
                }
            }

            // Pindah ke halaman tabel tempat baris itu berada
            function tampilkanBaris(baris) {
                const posisi = tabel.rows({ order: 'applied', search: 'applied' }).indexes().toArray().indexOf(baris.index());
                if (posisi >= 0) tabel.page(Math.floor(posisi / tabel.page.len())).draw(false);
            }

            document.getElementById('btnTambah').addEventListener('click', () => bukaForm(null));

            $('#tabel-sekolah tbody')
                .on('click', '.btn-edit', function() {
                    bukaForm(tabel.row($(this).closest('tr')));
                })
                .on('click', '.btn-hapus', function() {
                    barisAktif = tabel.row($(this).closest('tr'));
                    const { npsn, nama } = barisAktif.data();
                    document.getElementById('hapusNama').textContent = `${npsn ?? '-'} - ${nama ?? '-'}`;
                    modalHapus.show();
                });

            formSekolah.addEventListener('submit', function(e) {
                e.preventDefault();
                const baris = barisAktif;
                hapusPesanError();

                proses(formSekolah, async () => {
                    const isi = Object.fromEntries(new FormData(formSekolah));
                    const hasil = await kirim(baris ? 'PUT' : 'POST', baris?.data().id, isi);

                    if (baris) {
                        baris.data({ ...baris.data(), ...hasil.sekolah }).draw(false);
                    } else {
                        const barisBaru = tabel.row.add({ ...hasil.sekolah, no: tabel.rows().count() + 1 }).draw(false);
                        tampilkanBaris(barisBaru);
                    }
                    modalForm.hide();
                    return hasil;
                });
            });

            formHapus.addEventListener('submit', function(e) {
                e.preventDefault();
                const baris = barisAktif;

                proses(formHapus, async () => {
                    const { id, no } = baris.data();
                    const hasil = await kirim('DELETE', id);

                    baris.remove();
                    // Rapatkan kembali kolom No
                    tabel.rows((_, sekolah) => sekolah.no > no).every(function() {
                        this.data({ ...this.data(), no: this.data().no - 1 });
                    });
                    tabel.draw(false);
                    modalHapus.hide();
                    return hasil;
                });
            });

            document.getElementById('formUpload').addEventListener('submit', function() {
                setMemproses(this, true);
            });
        });
    </script>
@endsection
