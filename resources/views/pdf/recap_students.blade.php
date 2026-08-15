<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Rekap Presensi Siswa - {{ $recap['month_name'] }} {{ $recap['year'] }}</title>
    <style>
        @page {
            margin-top: 95px;
            margin-bottom: 25px;
            margin-left: 15px;
            margin-right: 15px;
        }

        * {
            box-sizing: border-box;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        }

        body {
            font-size: 7.5pt;
            color: #0f172a;
            line-height: 1.2;
        }

        /* Fixed Header on Every Page */
        header {
            position: fixed;
            top: -85px;
            left: 0;
            right: 0;
            height: 80px;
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
            width: 55px;
            text-align: center;
        }

        .kop-logo {
            height: 48px;
            width: auto;
        }

        .kop-text-col {
            text-align: center;
            padding-left: 8px;
        }

        .kop-yayasan {
            font-size: 9pt;
            font-weight: bold;
            color: #1e293b;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .kop-sekolah {
            font-size: 13pt;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: 0.5px;
            margin: 1px 0;
            text-transform: uppercase;
        }

        .kop-nss {
            font-size: 7pt;
            font-weight: bold;
            color: #334155;
            margin-bottom: 1px;
        }

        .kop-alamat {
            font-size: 7pt;
            font-weight: 600;
            color: #475569;
        }

        .kop-detail {
            font-size: 6.5pt;
            color: #64748b;
        }

        .kop-divider-thick {
            border-top: 2px solid #0f172a;
            margin-top: 3px;
        }

        .kop-divider-thin {
            border-top: 0.75px solid #0f172a;
            margin-top: 1.5px;
            margin-bottom: 5px;
        }

        /* Report Title */
        .report-header {
            text-align: center;
            margin-bottom: 6px;
        }

        .report-title {
            font-size: 10pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .report-period {
            font-size: 8pt;
            font-weight: bold;
            color: #334155;
            margin-top: 1px;
        }

        /* Class Block */
        .class-block {
            margin-bottom: 12px;
            page-break-inside: avoid;
        }

        .class-label {
            font-size: 8.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 3px;
            background-color: #f1f5f9;
            padding: 2.5px 8px;
            border-left: 3px solid #4f46e5;
            display: inline-block;
        }

        /* Table Matrix */
        .matrix-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2px;
            table-layout: fixed;
        }

        .matrix-table thead {
            display: table-header-group;
        }

        .matrix-table tr {
            page-break-inside: avoid;
        }

        .matrix-table th,
        .matrix-table td {
            border: 0.5px solid #cbd5e1;
            padding: 2px 1px;
            text-align: center;
            vertical-align: middle;
            font-size: 6.5pt;
        }

        .matrix-table th {
            background-color: #f1f5f9;
            color: #1e293b;
            font-weight: bold;
        }

        .matrix-table th.col-no {
            font-size: 7pt;
        }

        .matrix-table th.col-name {
            text-align: left;
            padding-left: 6px;
            font-size: 7.5pt;
        }

        .matrix-table td.col-name {
            text-align: left;
            padding-left: 6px;
            padding-right: 4px;
            white-space: nowrap;
            overflow: hidden;
            font-size: 7.5pt;
            font-weight: bold;
            color: #0f172a;
        }

        .matrix-table th.col-day {
            font-size: 6pt;
            padding: 1px 0;
        }

        .matrix-table th.col-tot {
            font-weight: 800;
            font-size: 6.5pt;
        }

        .matrix-table th.th-h { background-color: #dcfce7; color: #166534; }
        .matrix-table th.th-t { background-color: #fef3c7; color: #9a3412; }
        .matrix-table th.th-s { background-color: #f3e8ff; color: #6b21a8; }
        .matrix-table th.th-i { background-color: #e0f2fe; color: #075985; }
        .matrix-table th.th-a { background-color: #ffe4e6; color: #9f1239; }

        .matrix-table td.cell-tot {
            font-weight: bold;
            font-size: 6.5pt;
        }

        /* Status Colors (Soft Pale) */
        .status-H { background-color: #dcfce7; color: #166534; font-weight: bold; }
        .status-T { background-color: #fef3c7; color: #9a3412; font-weight: bold; }
        .status-S { background-color: #f3e8ff; color: #6b21a8; font-weight: bold; }
        .status-I { background-color: #e0f2fe; color: #075985; font-weight: bold; }
        .status-A { background-color: #ffe4e6; color: #9f1239; font-weight: bold; }
        .status-off { background-color: #f1f5f9; color: #94a3b8; font-weight: normal; }

        /* Legend Box */
        .legend-box {
            margin-top: 6px;
            padding: 4px 8px;
            background-color: #f8fafc;
            border: 0.5px solid #cbd5e1;
            page-break-inside: avoid;
        }

        .legend-badge {
            display: inline-block;
            padding: 0.5px 4px;
            border-radius: 2px;
            font-weight: bold;
            margin-right: 2px;
            font-size: 6pt;
            text-align: center;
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
        <div class="report-title">REKAP PRESENSI SISWA</div>
        <div class="report-period">BULAN {{ strtoupper($recap['month_name']) }} {{ $recap['year'] }}</div>
    </div>

    @php
        $dayWidth = 65 / $recap['total_days'];
    @endphp

    <!-- Class Tables -->
    @foreach ($recap['class_matrices'] as $classId => $matrix)
        @php
            $classTotalH = 0;
            $classTotalT = 0;
            $classTotalS = 0;
            $classTotalI = 0;
            $classTotalA = 0;
        @endphp
        <div class="class-block">
            <div class="class-label">KELAS: {{ strtoupper($matrix['class']->name) }} ({{ $matrix['total_students'] }} Siswa)</div>

            <table class="matrix-table">
                <colgroup>
                    <col style="width: 3%;">
                    <col style="width: 20%;">
                    @for ($d = 1; $d <= $recap['total_days']; $d++)
                        <col style="width: {{ $dayWidth }}%;">
                    @endfor
                    <col style="width: 2.4%;">
                    <col style="width: 2.4%;">
                    <col style="width: 2.4%;">
                    <col style="width: 2.4%;">
                    <col style="width: 2.4%;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="col-no" style="width: 3%;">No</th>
                        <th class="col-name" style="width: 20%;">Nama Siswa</th>
                        @for ($d = 1; $d <= $recap['total_days']; $d++)
                            <th class="col-day" style="width: {{ $dayWidth }}%;">
                                <div style="font-size: 6pt; font-weight: bold; line-height: 1;">{{ $d }}</div>
                                <div style="font-size: 4.5pt; font-weight: normal; color: #64748b; line-height: 1; margin-top: 1px;">
                                    {{ substr($recap['days_info'][$d]['day_name_short'], 0, 1) }}
                                </div>
                            </th>
                        @endfor
                        <th class="col-tot th-h" style="width: 2.4%;">H</th>
                        <th class="col-tot th-t" style="width: 2.4%;">T</th>
                        <th class="col-tot th-s" style="width: 2.4%;">S</th>
                        <th class="col-tot th-i" style="width: 2.4%;">I</th>
                        <th class="col-tot th-a" style="width: 2.4%;">A</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($matrix['student_rows'] as $index => $row)
                        @php
                            $classTotalH += $row['total_h'];
                            $classTotalT += $row['total_t'];
                            $classTotalS += $row['total_s'];
                            $classTotalI += $row['total_i'];
                            $classTotalA += $row['total_a'];
                        @endphp
                        <tr>
                            <td style="color: #64748b;">{{ $index + 1 }}</td>
                            <td class="col-name">{{ $row['student']->name }}</td>

                            @for ($d = 1; $d <= $recap['total_days']; $d++)
                                @php
                                    $cell = $row['days'][$d];
                                    $statusClass = 'status-off';
                                    if ($cell['code'] === 'H') $statusClass = 'status-H';
                                    elseif ($cell['code'] === 'T') $statusClass = 'status-T';
                                    elseif ($cell['code'] === 'S') $statusClass = 'status-S';
                                    elseif ($cell['code'] === 'I') $statusClass = 'status-I';
                                    elseif ($cell['code'] === 'A') $statusClass = 'status-A';
                                @endphp
                                <td class="{{ $statusClass }}">{{ $cell['code'] }}</td>
                            @endfor

                            <td class="cell-tot th-h">{{ $row['total_h'] }}</td>
                            <td class="cell-tot th-t">{{ $row['total_t'] }}</td>
                            <td class="cell-tot th-s">{{ $row['total_s'] }}</td>
                            <td class="cell-tot th-i">{{ $row['total_i'] }}</td>
                            <td class="cell-tot th-a">{{ $row['total_a'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $recap['total_days'] + 7 }}" style="padding: 10px; color: #94a3b8;">
                                Belum ada data siswa terdaftar di kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(!empty($matrix['student_rows']))
                    <tfoot>
                        <tr style="background-color: #f8fafc; font-weight: bold;">
                            <td colspan="{{ $recap['total_days'] + 2 }}" style="text-align: right; padding-right: 6px; font-size: 6.5pt; font-weight: bold; color: #1e293b;">
                                TOTAL REKAPITULASI KELAS:
                            </td>
                            <td class="cell-tot th-h">{{ $classTotalH }}</td>
                            <td class="cell-tot th-t">{{ $classTotalT }}</td>
                            <td class="cell-tot th-s">{{ $classTotalS }}</td>
                            <td class="cell-tot th-i">{{ $classTotalI }}</td>
                            <td class="cell-tot th-a">{{ $classTotalA }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    @endforeach

    <!-- Legend Footer -->
    <div class="legend-box">
        <table style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td style="width: 90px; font-weight: bold; color: #0f172a; font-size: 6.5pt; border: none; padding: 2px 0;">
                    KETERANGAN:
                </td>
                <td style="border: none; padding: 2px 2px; font-size: 6.5pt; white-space: nowrap;">
                    <span class="legend-badge status-H">H</span> <strong>Hadir</strong>
                </td>
                <td style="border: none; padding: 2px 2px; font-size: 6.5pt; white-space: nowrap;">
                    <span class="legend-badge status-T">T</span> <strong>Terlambat</strong>
                </td>
                <td style="border: none; padding: 2px 2px; font-size: 6.5pt; white-space: nowrap;">
                    <span class="legend-badge status-S">S</span> <strong>Sakit</strong>
                </td>
                <td style="border: none; padding: 2px 2px; font-size: 6.5pt; white-space: nowrap;">
                    <span class="legend-badge status-I">I</span> <strong>Izin</strong>
                </td>
                <td style="border: none; padding: 2px 2px; font-size: 6.5pt; white-space: nowrap;">
                    <span class="legend-badge status-A">A</span> <strong>Alfa</strong>
                </td>
                <td style="border: none; padding: 2px 2px; font-size: 6.5pt; white-space: nowrap;">
                    <span class="legend-badge status-off">-</span> <strong>Libur</strong>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
