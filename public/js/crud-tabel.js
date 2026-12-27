/**
 * Tabel CRUD tanpa muat ulang halaman, dengan satu modal form dan satu modal hapus
 * untuk semua baris. Membutuhkan jQuery, DataTables, Bootstrap, Feather, dan SweetAlert2.
 *
 * Halaman harus memiliki #btnTambah, #modalForm > #formData, dan #modalHapus > #formHapus.
 * Input form diisi dari baris berdasarkan atribut name. Elemen [data-hanya-edit] hanya
 * tampil dan dikirim saat mengedit.
 *
 * Server membalas { message, data } dengan data berisi baris yang tersimpan.
 */
function crudTabel({ tabel: selektor, url, csrf, data, kolom, nama, label }) {
    const teks = $.fn.dataTable.render.text();
    const tombolAksi =
        `<button type="button" class="btn btn-sm btn-warning btn-edit" aria-label="Edit">${feather.icons['edit'].toSvg()}</button>
         <button type="button" class="btn btn-sm btn-danger btn-hapus" aria-label="Hapus">${feather.icons['trash-2'].toSvg()}</button>`;

    // Baris dibuat hanya saat halamannya dibuka (deferRender), bukan sekaligus
    const tabel = $(selektor).DataTable({
        data: data.map((baris, i) => ({ ...baris, no: i + 1 })),
        deferRender: true,
        columns: [
            { data: 'no' },
            ...kolom.map(k => ({ data: k, render: teks, defaultContent: '-' })),
            { data: null, defaultContent: tombolAksi, orderable: false, searchable: false },
        ],
    });

    const formData = document.getElementById('formData');
    const formHapus = document.getElementById('formHapus');
    const modalForm = new bootstrap.Modal('#modalForm');
    const modalHapus = new bootstrap.Modal('#modalHapus');
    let barisAktif = null; // null = tambah data baru

    function hapusPesanError() {
        formData.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    }

    function isiInput(input, nilai) {
        // Data lama bisa berisi pilihan di luar daftar; jangan sampai berubah diam-diam
        if (input.tagName === 'SELECT' && ![...input.options].some(o => o.value === nilai)) {
            const opsi = new Option(nilai, nilai);
            opsi.dataset.sementara = '';
            input.add(opsi);
        }
        input.value = nilai;
    }

    function bukaForm(baris) {
        const isi = baris?.data();
        barisAktif = baris;
        hapusPesanError();
        formData.reset();
        formData.querySelectorAll('[data-sementara]').forEach(el => el.remove());

        formData.querySelectorAll('[data-hanya-edit]').forEach(el => {
            el.hidden = !isi;
            el.querySelectorAll('input, select').forEach(input => input.disabled = !isi);
        });

        if (isi) {
            [...formData.elements]
                .filter(input => input.name in isi)
                .forEach(input => isiInput(input, String(isi[input.name] ?? '')));
        }

        formData.querySelector('.modal-title').textContent = `${isi ? 'Edit' : 'Tambah'} ${label}`;
        modalForm.show();
    }

    async function kirim(method, id, isi = {}) {
        const respons = await fetch(id ? `${url}/${id}` : url, {
            method,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(isi),
        });
        const hasil = await respons.json().catch(() => null);

        if (respons.ok && hasil) return hasil;

        const pesan = {
            401: 'Sesi Anda sudah berakhir. Muat ulang halaman lalu login kembali.',
            404: 'Data tidak ditemukan. Muat ulang halaman.',
            419: 'Sesi Anda sudah berakhir. Muat ulang halaman lalu login kembali.',
            422: 'Periksa kembali data yang diisi.',
        }[respons.status] ?? 'Terjadi kesalahan di server. Silakan coba lagi.';
        throw Object.assign(new Error(pesan), { errors: hasil?.errors });
    }

    async function proses(form, aksi) {
        tombolMemproses(form, true);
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
                Object.entries(e.errors).forEach(([input, pesan]) => {
                    form.elements[input]?.classList.add('is-invalid');
                    const tempat = form.querySelector(`[data-error="${input}"]`);
                    if (tempat) tempat.textContent = pesan[0];
                });
            } else {
                const pesan = e instanceof TypeError ? 'Koneksi ke server gagal. Silakan coba lagi.' : e.message;
                Swal.fire({ icon: 'error', title: 'Gagal', text: pesan });
            }
        } finally {
            tombolMemproses(form, false);
        }
    }

    // Pindah ke halaman tabel tempat baris itu berada
    function tampilkanBaris(baris) {
        const posisi = tabel.rows({ order: 'applied', search: 'applied' }).indexes().toArray().indexOf(baris.index());
        if (posisi >= 0) tabel.page(Math.floor(posisi / tabel.page.len())).draw(false);
    }

    document.getElementById('btnTambah').addEventListener('click', () => bukaForm(null));

    $(`${selektor} tbody`)
        .on('click', '.btn-edit', function() {
            bukaForm(tabel.row($(this).closest('tr')));
        })
        .on('click', '.btn-hapus', function() {
            barisAktif = tabel.row($(this).closest('tr'));
            document.getElementById('hapusNama').textContent = nama(barisAktif.data());
            modalHapus.show();
        });

    formData.addEventListener('submit', function(e) {
        e.preventDefault();
        const baris = barisAktif;
        const isi = Object.fromEntries(new FormData(formData));
        hapusPesanError();

        proses(formData, async () => {
            const hasil = await kirim(baris ? 'PUT' : 'POST', baris?.data().id, isi);

            if (baris) {
                baris.data({ ...baris.data(), ...hasil.data }).draw(false);
            } else {
                tampilkanBaris(tabel.row.add({ ...hasil.data, no: tabel.rows().count() + 1 }).draw(false));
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
            tabel.rows((_, lain) => lain.no > no).every(function() {
                this.data({ ...this.data(), no: this.data().no - 1 });
            });
            tabel.draw(false);
            modalHapus.hide();
            return hasil;
        });
    });
}

function tombolMemproses(form, memproses) {
    const tombol = form.querySelector('[type="submit"]');
    tombol.dataset.label ??= tombol.textContent;
    tombol.disabled = memproses;
    tombol.textContent = memproses ? 'Memproses...' : tombol.dataset.label;
}
