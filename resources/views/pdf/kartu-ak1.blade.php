<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu AK/I - {{ $pekerja->nik }}</title>
    <style>
        @page {
            size: 215.9mm 330.2mm;
            margin: 10mm 15mm 12mm 15mm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 10pt;
            color: #000;
            line-height: 1.3;
        }
        .form-code {
            text-align: right;
            font-size: 8.5pt;
            margin-bottom: 2mm;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4mm;
        }
        .kop-logo {
            width: 22mm;
            vertical-align: top;
        }
        .kop-logo img {
            width: 20mm;
            height: auto;
        }
        .kop-text {
            text-align: center;
            vertical-align: middle;
        }
        .kop-title-1 {
            font-size: 15pt;
            font-weight: normal;
        }
        .kop-title-2 {
            font-size: 15pt;
            font-weight: normal;
        }
        .kop-addr {
            font-size: 9.5pt;
        }
        .doc-title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            margin: 4mm 0 4mm 0;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4mm;
            font-size: 10.5pt;
        }
        .info-table td {
            padding: 1px 0;
            vertical-align: top;
        }
        .layout-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6mm;
        }
        .layout-table > tbody > tr > td {
            vertical-align: top;
        }
        .photo-box {
            width: 28.5mm;
            border-collapse: collapse;
            margin: 4mm auto 4mm auto;
        }
        .photo-box td {
            width: 28.5mm;
            height: 38mm;
            border: 1px solid #000;
            text-align: center;
            vertical-align: middle;
            padding: 0;
            font-size: 8.5pt;
            line-height: 1.55;
        }
        .ttd-box {
            text-align: center;
            font-size: 9pt;
            margin-top: 4mm;
        }
        .ketentuan {
            font-size: 9pt;
            margin: 0 0 3mm 0;
        }
        .ketentuan ol {
            margin: 1mm 0 0 0;
            padding-left: 5mm;
        }
        .ketentuan li {
            margin-bottom: 1mm;
            text-align: justify;
        }
        .laporan-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-bottom: 3mm;
        }
        .laporan-table th,
        .laporan-table td {
            border: 1px solid #000;
            padding: 2mm 1.5mm;
            text-align: center;
        }
        .penempatan-box {
            border: 1px solid #000;
            padding: 2mm;
            font-size: 9pt;
        }
        .biodata-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            margin-top: 4mm;
        }
        .biodata-table td {
            padding: 1.4mm 0;
            vertical-align: top;
        }
        .underline {
            text-decoration: underline;
        }
        .bold {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="form-code">Formulir AK / I</div>

    <table class="kop-table">
        <tr>
            <td class="kop-logo">
                @if (extension_loaded('gd') && file_exists(public_path('img/logo.png')))
                    <img src="{{ public_path('img/logo.png') }}" alt="Logo">
                @elseif (file_exists(public_path('img/logo.jpg')))
                    <img src="{{ public_path('img/logo.jpg') }}" alt="Logo">
                @endif
            </td>
            <td class="kop-text">
                <div class="kop-title-1">PEMERINTAH KABUPATEN KOTABARU</div>
                <div class="kop-title-2">DINAS KETENAGAKERJAAN DAN TRANSMIGRASI</div>
                <div class="kop-addr">Jl. Veteran No. 223 Telepon / Faximile (0518) 21654 Kotabaru 72116 Kalimantan Selatan</div>
            </td>
            <td style="width: 12mm;"></td>
        </tr>
    </table>

    <div class="doc-title">KARTU TANDA BUKTI PENDAFTARAN PENCARI KERJA</div>

    <table class="info-table">
        <tr>
            <td style="width: 55mm;">No. Pendaftaran Pencari Kerja</td>
            <td style="width: 5mm; text-align: center;">:</td>
            <td>{{ $pekerja->nomor }}</td>
        </tr>
        <tr>
            <td>No. Induk Kependudukan</td>
            <td style="text-align: center;">:</td>
            <td>{{ $pekerja->nik }}</td>
        </tr>
    </table>

    <table class="layout-table">
        <tr>
            <td style="width: 58mm; padding-right: 4mm;">
                <table class="photo-box">
                    <tr>
                        <td>PAS PHOTO<br>3 X 4</td>
                    </tr>
                </table>
                <div class="ttd-box">
                    Tanda Tangan,<br><br><br><br>
                    Pencari Kerja
                </div>
            </td>
            <td>
                <div class="ketentuan">
                    <div>Ketentuan:</div>
                    <ol>
                        <li>Berlaku Nasional.</li>
                        <li>Bila ada perubahan data/keterangan lainnya atau telah mendapat pekerjaan harap melapor ke Dinas Ketenagakerjaan dan Transmigrasi Kabupaten Kotabaru paling lambat 1 (satu) minggu setelah tanggal penempatan.</li>
                        <li>Apabila pencari kerja yang bersangkutan telah diterima bekerja maka Instansi / Perusahaan yang menerima agar mengembalikan AK/I ini ke Dinas Ketenagakerjaan dan Transmigrasi Kabupaten Kotabaru.</li>
                        <li>Kartu ini berlaku selama 2 (dua) tahun dengan keharusan melapor setiap 6 (enam) bulan sekali bagi pencari kerja yang belum mendapatkan pekerjaan.</li>
                    </ol>
                </div>

                <table class="laporan-table">
                    <thead>
                        <tr>
                            <th style="width: 22%;">Laporan</th>
                            <th style="width: 30%;">Tanggal - Bulan - Tahun</th>
                            <th style="width: 48%;">Tanda Tangan Pengantar Kerja / Petugas Pendaftar (Cantumkan Nama dan NIP)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (['Kesatu', 'Kedua', 'Ketiga'] as $lp)
                            <tr>
                                <td>{{ $lp }}</td>
                                <td style="height: 6.5mm;"></td>
                                <td></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="penempatan-box">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 36mm;">Diterima Penempatan</td>
                            <td style="width: 4mm;">:</td>
                            <td>...........................................................................</td>
                        </tr>
                        <tr>
                            <td>Tanggal Penempatan</td>
                            <td>:</td>
                            <td>...........................................................................</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="biodata-table">
        @php
            $ttlFormatted = strtoupper(trim(($pekerja->tempat ?? '') . ', ' . \App\Models\Pekerja::formatTanggalIndo($pekerja->tanggal_lahir_carbon, true, ' - '), ', '));
            $biodata = [
                'NAMA LENGKAP' => strtoupper((string) $pekerja->nama),
                'TEMPAT / TANGGAL LAHIR' => $ttlFormatted,
                'JENIS KELAMIN' => strtoupper((string) $pekerja->jk),
                'STATUS' => strtoupper((string) ($pekerja->status ?: '-')),
                'AGAMA' => strtoupper((string) ($pekerja->agama ?: '-')),
                'ALAMAT DOMISILI' => strtoupper($pekerja->alamat_domisili ?: '-'),
            ];
            $tahunLulusText = $pekerja->tahun_lulus ? ' LULUS TAHUN ' . $pekerja->tahun_lulus : '';
            $namaJurusan = $pekerja->nama_jurusan;
            $pendidikanBagian = $namaJurusan !== ''
                ? trim(($pekerja->pendidikan ?? '') . ' - ' . $namaJurusan)
                : trim((string) ($pekerja->pendidikan ?? ''));
            $pendidikanText = strtoupper(trim($pendidikanBagian . $tahunLulusText));
        @endphp
        @foreach ($biodata as $label => $nilai)
            <tr>
                <td style="width: 52mm;">{{ $label }}</td>
                <td style="width: 5mm; text-align: center;">:</td>
                <td>{{ $nilai }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="3" class="underline" style="padding-top: 3mm;">PENDIDIKAN FORMAL :</td>
        </tr>
        <tr>
            <td>PENDIDIKAN TERAKHIR</td>
            <td style="text-align: center;">:</td>
            <td class="bold">{{ $pendidikanText }}</td>
        </tr>
        <tr>
            <td class="underline" style="padding-top: 2mm;">KETERAMPILAN</td>
            <td style="text-align: center; padding-top: 2mm;">:</td>
            <td></td>
        </tr>
        <tr>
            <td colspan="3" style="padding-left: 6mm;">
                1. {{ $pekerja->keterampilan1 ?? '' }}<br>
                2. {{ $pekerja->keterampilan2 ?? '' }}<br>
                3. {{ $pekerja->keterampilan3 ?? '' }}
            </td>
        </tr>
    </table>
</body>
</html>
