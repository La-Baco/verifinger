<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Rekap Presensi Guru - {{ $recap['month_name'] }} {{ $recap['year'] }}</title>
    <style>
        @page {
            margin-top: 110px;
            margin-bottom: 35px;
            margin-left: 30px;
            margin-right: 30px;
        }

        * {
            box-sizing: border-box;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        }

        body {
            font-size: 8.5pt;
            color: #0f172a;
            line-height: 1.3;
        }

        /* Fixed Header on Every Page */
        header {
            position: fixed;
            top: -95px;
            left: 0;
            right: 0;
            height: 90px;
        }

        .kop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2px;
        }

        .kop-table td {
            padding: 0;
            vertical-align: middle;
        }

        .kop-logo-col {
            width: 65px;
            text-align: center;
        }

        .kop-logo {
            height: 58px;
            width: auto;
        }

        .kop-text-col {
            text-align: center;
            padding-left: 10px;
        }

        .kop-yayasan {
            font-size: 10pt;
            font-weight: bold;
            color: #1e293b;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .kop-sekolah {
            font-size: 14.5pt;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: 0.5px;
            margin: 1px 0;
            text-transform: uppercase;
        }

        .kop-nss {
            font-size: 7.5pt;
            font-weight: bold;
            color: #334155;
            margin-bottom: 1px;
        }

        .kop-alamat {
            font-size: 7.5pt;
            font-weight: 600;
            color: #475569;
        }

        .kop-detail {
            font-size: 7pt;
            color: #64748b;
        }

        .kop-divider-thick {
            border-top: 2px solid #0f172a;
            margin-top: 4px;
        }

        .kop-divider-thin {
            border-top: 0.75px solid #0f172a;
            margin-top: 1.5px;
            margin-bottom: 8px;
        }

        /* Report Title */
        .report-header {
            text-align: center;
            margin-bottom: 14px;
        }

        .report-title {
            font-size: 11.5pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .report-period {
            font-size: 9pt;
            font-weight: bold;
            color: #334155;
            margin-top: 2px;
        }

        /* Table */
        .recap-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .recap-table thead {
            display: table-header-group;
        }

        .recap-table tr {
            page-break-inside: avoid;
        }

        .recap-table th,
        .recap-table td {
            border: 0.5px solid #cbd5e1;
            padding: 6px 8px;
            vertical-align: middle;
        }

        .recap-table th {
            background-color: #f1f5f9;
            color: #1e293b;
            font-weight: bold;
            font-size: 8pt;
            text-align: center;
        }

        .recap-table th.col-no { width: 35px; }
        .recap-table th.col-name { text-align: left; }
        .recap-table th.col-nip { width: 110px; text-align: left; }
        .recap-table th.col-duty { width: 65px; }
        .recap-table th.col-stat { width: 45px; }

        .recap-table td.col-no { text-align: center; color: #64748b; font-size: 8pt; }
        .recap-table td.col-name { font-weight: bold; color: #0f172a; font-size: 8.5pt; }
        .recap-table td.col-nip { font-family: monospace; font-size: 8pt; color: #475569; }
        .recap-table td.col-duty { text-align: center; font-weight: 600; color: #4338ca; font-size: 8.5pt; }
        .recap-table td.col-stat { text-align: center; font-weight: bold; font-size: 8.5pt; }

        .th-h, .td-h { background-color: #dcfce7; color: #166534; }
        .th-t, .td-t { background-color: #fef3c7; color: #9a3412; }
        .th-s, .td-s { background-color: #f3e8ff; color: #6b21a8; }
        .th-i, .td-i { background-color: #e0f2fe; color: #075985; }
        .th-a, .td-a { background-color: #ffe4e6; color: #9f1239; }

        /* Legend */
        .legend-box {
            margin-top: 10px;
            padding: 6px 10px;
            background-color: #f8fafc;
            border: 0.5px solid #e2e8f0;
            font-size: 7.5pt;
            color: #475569;
            page-break-inside: avoid;
        }

        .legend-item {
            display: inline-block;
            margin-right: 14px;
        }

        .legend-badge {
            display: inline-block;
            padding: 1px 4px;
            border-radius: 2px;
            font-weight: bold;
            margin-right: 3px;
            font-size: 7pt;
        }
    </style>
</head>
<body>

    <!-- Fixed Header Kop on Every Page -->
    <header>
        <table class="kop-table">
            <tr>
                <td class="kop-logo-col">
                    <img src="{{ $logoBase64 }}" class="kop-logo" alt="Logo">
                </td>
                <td class="kop-text-col">
                    <div class="kop-yayasan">YAYASAN AL-ASY'ARIYAH</div>
                    <div class="kop-sekolah">SMA ISLAM BAITURRAHMAN</div>
                    <div class="kop-nss">NSS/NPSN: 302052822002/69904899 &nbsp; TERAKREDITASI B</div>
                    <div class="kop-alamat">DESA KETUPAT KECAMATAN RAAS KABUPATEN SUMENEP</div>
                    <div class="kop-detail">Alamat: Jl. Ketupat Port Road No.44 Ra'as Kode Pos 69485 &bull; Email: sma.islam.baiturrahman@gmail.com</div>
                </td>
            </tr>
        </table>
        <div class="kop-divider-thick"></div>
        <div class="kop-divider-thin"></div>
    </header>

    <!-- Report Title -->
    <div class="report-header">
        <div class="report-title">REKAP PRESENSI GURU</div>
        <div class="report-period">BULAN {{ strtoupper($recap['month_name']) }} {{ $recap['year'] }}</div>
    </div>

    <!-- Teacher Summary Table -->
    <table class="recap-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-name">Nama Guru</th>
                <th class="col-nip">NIP</th>
                <th class="col-duty">Kewajiban Hadir</th>
                <th class="col-stat th-h">Hadir (H)</th>
                <th class="col-stat th-t">Terlambat (T)</th>
                <th class="col-stat th-s">Sakit (S)</th>
                <th class="col-stat th-i">Izin (I)</th>
                <th class="col-stat th-a">Alfa (A)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($recap['teacher_rows'] as $index => $row)
                <tr>
                    <td class="col-no">{{ $index + 1 }}</td>
                    <td class="col-name">{{ $row['teacher']->name }}</td>
                    <td class="col-nip">{{ $row['teacher']->nip ?? '-' }}</td>
                    <td class="col-duty">{{ $row['total_duty_days'] }} Hari</td>
                    <td class="col-stat td-h">{{ $row['total_h'] }}</td>
                    <td class="col-stat td-t">{{ $row['total_t'] }}</td>
                    <td class="col-stat td-s">{{ $row['total_s'] }}</td>
                    <td class="col-stat td-i">{{ $row['total_i'] }}</td>
                    <td class="col-stat td-a">{{ $row['total_a'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center; padding: 15px; color: #94a3b8;">
                        Tidak ada data guru aktif yang ditemukan.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if(!empty($recap['teacher_rows']))
            <tfoot>
                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td colspan="4" style="text-align: right; padding-right: 10px; font-weight: bold; color: #1e293b; font-size: 8pt;">
                        TOTAL:
                    </td>
                    <td class="col-stat td-h">{{ array_sum(array_column($recap['teacher_rows'], 'total_h')) }}</td>
                    <td class="col-stat td-t">{{ array_sum(array_column($recap['teacher_rows'], 'total_t')) }}</td>
                    <td class="col-stat td-s">{{ array_sum(array_column($recap['teacher_rows'], 'total_s')) }}</td>
                    <td class="col-stat td-i">{{ array_sum(array_column($recap['teacher_rows'], 'total_i')) }}</td>
                    <td class="col-stat td-a">{{ array_sum(array_column($recap['teacher_rows'], 'total_a')) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <!-- Legend Footer -->
    <div class="legend-box">
        <strong>Catatan:</strong> &nbsp;
        <span>Kehadiran guru dihitung secara otomatis berdasarkan <strong>Jadwal Tugas Guru</strong> (Tugas Mengajar & Piket) pada hari kerja efektif non-libur.</span>
        <div style="margin-top: 4px;">
            <span class="legend-item"><span class="legend-badge td-h">H</span> = Hadir Tepat Waktu</span>
            <span class="legend-item"><span class="legend-badge td-t">T</span> = Hadir Terlambat</span>
            <span class="legend-item"><span class="legend-badge td-s">S</span> = Sakit</span>
            <span class="legend-item"><span class="legend-badge td-i">I</span> = Izin</span>
            <span class="legend-item"><span class="legend-badge td-a">A</span> = Alfa (Tidak Hadir saat ada Jadwal Tugas)</span>
        </div>
    </div>

</body>
</html>
