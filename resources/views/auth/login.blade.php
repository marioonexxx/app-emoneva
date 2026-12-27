<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description"
        content="Halaman login Emon & Eva, aplikasi E-Monitoring dan E-Evaluasi Berbasis TIK Dinas Pendidikan Provinsi Maluku.">
    <title>Login - EMON & EVA | Balai Teknologi Informasi dan Komunikasi Dinas Pendidikan Provinsi Maluku</title>
    <link rel="icon" href="{{ asset('images/logo/logo_pemprov.png') }}">

    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="{{ asset('constructo/assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">

    <style>
        :root {
            --biru: #1e40af;
            --biru-terang: #2563eb;
            --teks: #0f172a;
            --teks-redup: #5b6b82;
            --garis: #dbe2ec;
            --latar: #f8fafc;
            --bahaya: #b91c1c;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Manrope", system-ui, -apple-system, "Segoe UI", sans-serif;
            color: var(--teks);
            background: var(--latar);
            line-height: 1.6;
        }

        a {
            color: var(--biru);
            font-weight: 600;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        h1,
        h2,
        h3,
        p {
            margin: 0;
        }

        .halaman {
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
            min-height: 100vh;
        }

        /* Panel kiri */
        .profil {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 40px;
            padding: 48px;
            color: #fff;
            background: linear-gradient(150deg, var(--biru-terang) 0%, var(--biru) 42%, #172554 76%, #0b1226 100%);
        }

        .merek {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .merek img {
            height: 60px;
            width: auto;
        }

        .merek span {
            display: block;
            font-size: 14px;
            color: #cfdcfb;
        }

        .merek strong {
            display: block;
            font-size: 20px;
            font-weight: 800;
            line-height: 1.3;
        }

        .profil h1 {
            max-width: 15em;
            font-size: clamp(32px, 3.2vw, 48px);
            font-weight: 800;
            line-height: 1.18;
            letter-spacing: -0.02em;
            text-wrap: balance;
        }

        .profil .pengantar {
            max-width: 36em;
            margin-top: 20px;
            font-size: 17px;
            color: #dbe6fd;
        }

        .fitur {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0 36px;
            margin: 48px 0 0;
            padding: 0;
            list-style: none;
        }

        .fitur li {
            display: flex;
            gap: 16px;
            padding: 18px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.24);
        }

        .fitur i {
            font-size: 20px;
            line-height: 1.3;
            color: #cfdcfb;
        }

        .fitur h2 {
            font-size: 16px;
            font-weight: 700;
            line-height: 1.5;
        }

        .fitur p {
            font-size: 14px;
            color: #cfdcfb;
        }

        .profil footer {
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.24);
            font-size: 14px;
            color: #cfdcfb;
        }

        /* Panel kanan */
        .masuk {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 48px 24px;
        }

        .kartu {
            width: 100%;
            max-width: 460px;
            padding: 40px;
            background: #fff;
            border: 1px solid #e8edf4;
            border-radius: 24px;
            box-shadow: 0 18px 44px rgba(15, 23, 42, 0.07);
        }

        .kartu h2 {
            font-size: 30px;
            font-weight: 800;
            line-height: 1.25;
            letter-spacing: -0.02em;
        }

        .kartu .petunjuk {
            margin-top: 8px;
            color: var(--teks-redup);
        }

        .kartu .petunjuk strong {
            color: var(--teks);
        }

        .galat {
            display: flex;
            gap: 10px;
            margin-top: 24px;
            padding: 12px 16px;
            border-radius: 10px;
            background: #fef2f2;
            color: var(--bahaya);
            font-size: 15px;
            font-weight: 600;
        }

        form {
            margin-top: 28px;
        }

        .isian {
            margin-bottom: 20px;
        }

        .isian label {
            display: block;
            margin-bottom: 8px;
            font-size: 15px;
            font-weight: 600;
        }

        .kolom {
            position: relative;
        }

        .isian input {
            width: 100%;
            height: 52px;
            padding: 0 16px;
            font: inherit;
            color: inherit;
            background: var(--latar);
            border: 1px solid var(--garis);
            border-radius: 10px;
        }

        .isian input::placeholder {
            color: #6b7a90;
        }

        .isian input:focus {
            outline: 2px solid var(--biru);
            outline-offset: -1px;
            background: #fff;
        }

        .isian input[aria-invalid="true"] {
            border-color: var(--bahaya);
        }

        #password {
            padding-right: 54px;
        }

        .lihat {
            position: absolute;
            top: 4px;
            right: 4px;
            width: 44px;
            height: 44px;
            font-size: 19px;
            color: var(--teks-redup);
            background: none;
            border: 0;
            border-radius: 8px;
            cursor: pointer;
        }

        .ingat {
            display: flex;
            align-items: center;
            gap: 10px;
            width: fit-content;
            font-size: 15px;
            cursor: pointer;
        }

        .ingat input {
            width: 18px;
            height: 18px;
            margin: 0;
            accent-color: var(--biru);
        }

        .tombol {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            height: 52px;
            margin-top: 24px;
            font: inherit;
            font-weight: 700;
            color: #fff;
            background: var(--biru);
            border: 0;
            border-radius: 14px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .tombol:hover {
            background: #1b3a9c;
        }

        a:focus-visible,
        .lihat:focus-visible,
        .ingat input:focus-visible,
        .tombol:focus-visible {
            outline: 2px solid var(--biru-terang);
            outline-offset: 2px;
        }

        .bantuan {
            margin-top: 24px;
            font-size: 15px;
            text-align: center;
            color: var(--teks-redup);
        }

        .bantuan p+p {
            margin-top: 6px;
        }

        .bantuan .wa {
            white-space: nowrap;
            color: #0b7a43;
        }

        @media (max-width: 1199px) {
            .fitur {
                grid-template-columns: 1fr;
            }
        }

        /* Di ponsel dan tablet, panel kiri menjadi kepala halaman supaya form langsung terlihat */
        @media (max-width: 991px) {
            .halaman {
                grid-template-columns: minmax(0, 1fr);
                grid-template-rows: auto 1fr;
            }

            .profil {
                padding: 24px;
            }

            .profil .isi,
            .profil footer {
                display: none;
            }

            .masuk {
                justify-content: flex-start;
                padding: 32px 16px;
            }
        }

        @media (max-width: 575px) {
            .profil {
                padding: 20px 16px;
            }

            .merek img {
                height: 48px;
            }

            .merek span {
                font-size: 13px;
            }

            .kartu {
                padding: 28px 20px;
                border-radius: 18px;
            }

            .kartu h2 {
                font-size: 26px;
            }
        }
    </style>
</head>

<body>
    <div class="halaman">
        <section class="profil" aria-label="Tentang Emon & Eva">
            <div class="merek">
                <img src="{{ asset('images/logo/logo_pemprov.png') }}" alt="Logo Pemerintah Provinsi Maluku">
                <div>
                    <strong>EMON & EVA PAKE BATIK</strong>
                    <span>Dinas Pendidikan Provinsi Maluku</span>
                </div>
            </div>

            <div class="isi">
                <h1>E&#8209;Monitoring dan E&#8209;Evaluasi Berbasis TIK</h1>
                <p class="pengantar">
                    Aplikasi Balai Teknologi Informasi dan Komunikasi untuk mendata dan memantau fasilitas TIK sekolah
                    serta kompetensi guru di Provinsi Maluku.
                </p>

                <ul class="fitur">
                    <li>
                        <i class="bi bi-pc-display" aria-hidden="true"></i>
                        <div>
                            <h2>Fasilitas TIK sekolah</h2>
                            <p>Data lab komputer, internet, dan listrik.</p>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-person-badge" aria-hidden="true"></i>
                        <div>
                            <h2>Kompetensi guru</h2>
                            <p>Penguasaan TIK, sertifikasi, dan kebutuhan pelatihan.</p>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-patch-check" aria-hidden="true"></i>
                        <div>
                            <h2>Verifikasi data</h2>
                            <p>Data sekolah dan guru diperiksa oleh verifikator.</p>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-bar-chart" aria-hidden="true"></i>
                        <div>
                            <h2>Statistik untuk pimpinan</h2>
                            <p>Grafik akreditasi, bantuan, dan kondisi sekolah.</p>
                        </div>
                    </li>
                </ul>
            </div>

            <footer>&copy; {{ now()->year }} Balai Teknologi Informasi dan Komunikasi</footer>
        </section>

        <main class="masuk">
            <div class="kartu">
                <h2>Masuk ke Dashboard</h2>
                <p class="petunjuk">Bagi Operator Sekolah, silakan login menggunakan <strong>NPSN Sekolah</strong>.</p>

                @if ($errors->any())
                    <div class="galat" id="galat" role="alert">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="isian">
                        <label for="email">NPSN / Email</label>
                        <input id="email" type="text" name="email" value="{{ old('email') }}"
                            placeholder="Masukkan NPSN atau email" autocomplete="username" autocapitalize="none"
                            @error('email') aria-invalid="true" aria-describedby="galat" @enderror required autofocus>
                    </div>

                    <div class="isian">
                        <label for="password">Password</label>
                        <div class="kolom">
                            <input id="password" type="password" name="password" placeholder="Masukkan password"
                                autocomplete="current-password" required>
                            <button type="button" class="lihat" id="lihat-password" aria-label="Tampilkan password"
                                aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <label class="ingat" for="remember_me">
                        <input id="remember_me" type="checkbox" name="remember" @checked(old('remember'))>
                        Ingat saya
                    </label>

                    <button type="submit" class="tombol">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        Login
                    </button>
                </form>
            </div>

            <div class="bantuan">
                <p>
                    Lupa password atau ada pertanyaan?
                    <a class="wa" href="https://wa.me/6282198769133" target="_blank" rel="noopener"><i
                            class="bi bi-whatsapp" aria-hidden="true"></i> Hubungi admin</a>
                </p>
                <p>Kembali ke <a href="{{ route('homepage') }}">halaman utama</a></p>
            </div>
        </main>
    </div>

    <script>
        document.getElementById('lihat-password').addEventListener('click', function() {
            const input = document.getElementById('password');
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            this.setAttribute('aria-pressed', tampil);
            this.querySelector('i').className = tampil ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    </script>
</body>

</html>
