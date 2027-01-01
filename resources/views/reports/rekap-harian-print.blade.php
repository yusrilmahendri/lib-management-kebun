<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Harian Operasional Kebun</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #eef3f0;
            color: #172923;
            font: 10pt/1.35 Arial, Helvetica, sans-serif;
        }

        .sheet {
            width: 100%;
            max-width: 297mm;
            min-height: 185mm;
            margin: 24px auto;
            padding: 12mm;
            background: #fff;
            box-shadow: 0 8px 30px rgb(15 61 46 / 12%);
        }

        .toolbar {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 14px;
        }

        .print-button {
            border: 0;
            border-radius: 7px;
            background: #064e3b;
            color: #fff;
            cursor: pointer;
            font: inherit;
            font-weight: 700;
            padding: 9px 14px;
        }

        .report-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            border-bottom: 2px solid #064e3b;
            padding-bottom: 12px;
        }

        .organization {
            margin: 0 0 4px;
            color: #047857;
            font-size: 9pt;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        h1 {
            margin: 0;
            color: #064e3b;
            font-size: 19pt;
            line-height: 1.15;
        }

        .report-date {
            margin: 6px 0 0;
            color: #475569;
            font-weight: 600;
        }

        .report-code {
            flex: 0 0 auto;
            border: 1px solid #d1e7dc;
            border-radius: 8px;
            color: #065f46;
            font-size: 8pt;
            font-weight: 700;
            padding: 7px 9px;
        }

        .overview {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 7px;
            margin: 10px 0 12px;
        }

        .overview-card {
            border: 1px solid #dce9e2;
            border-radius: 7px;
            padding: 7px 9px;
        }

        .overview-label {
            display: block;
            color: #64748b;
            font-size: 8pt;
        }

        .overview-value {
            display: block;
            margin-top: 2px;
            color: #064e3b;
            font-size: 12pt;
            font-weight: 700;
        }

        .report-section {
            margin-top: 11px;
        }

        .section-heading {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            margin: 0 0 5px;
        }

        h2 {
            margin: 0;
            color: #064e3b;
            font-size: 10.5pt;
        }

        .section-note {
            color: #64748b;
            font-size: 8pt;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }

        thead {
            display: table-header-group;
        }

        tfoot {
            display: table-row-group;
        }

        th,
        td {
            border: 1px solid #dce4df;
            padding: 5px 6px;
            text-align: left;
            vertical-align: top;
            overflow-wrap: anywhere;
        }

        th {
            background: #e8f2ec;
            color: #064e3b;
            font-size: 8pt;
            font-weight: 700;
        }

        td {
            font-size: 8.5pt;
        }

        tbody tr:nth-child(even) {
            background: #f8faf9;
        }

        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .workers-table {
            table-layout: fixed;
        }

        .workers-table th:nth-child(1) { width: 5%; }
        .workers-table th:nth-child(2) { width: 15%; }
        .workers-table th:nth-child(3) { width: 18%; }
        .workers-table th:nth-child(4) { width: 14%; }
        .workers-table th:nth-child(5) { width: 13%; }
        .workers-table th:nth-child(6) { width: 11%; }
        .workers-table th:nth-child(7) { width: 11%; }
        .workers-table th:nth-child(8) { width: 13%; }

        .workers-table th:first-child {
            white-space: nowrap;
        }

        .amount {
            text-align: right;
            white-space: nowrap;
        }

        .muted {
            color: #64748b;
            font-size: 7.5pt;
        }

        .payment-date {
            display: block;
            margin-top: 3px;
            color: #047857;
            font-size: 7.5pt;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 7px;
            margin-top: 7px;
        }

        .summary-card {
            border: 1px solid #dce9e2;
            border-radius: 7px;
            padding: 7px 9px;
            break-inside: avoid;
        }

        .summary-card span {
            display: block;
            color: #64748b;
            font-size: 8pt;
        }

        .summary-card strong {
            display: block;
            margin-top: 3px;
            color: #172923;
            font-size: 10pt;
            text-align: right;
        }

        .summary-card.grand-total {
            border-color: #064e3b;
            background: #064e3b;
        }

        .summary-card.grand-total span,
        .summary-card.grand-total strong {
            color: #fff;
        }

        .signature {
            display: flex;
            justify-content: flex-end;
            margin-top: 18px;
            break-inside: avoid;
        }

        .signature-box {
            width: 46%;
            text-align: center;
        }

        .signature-space {
            height: 38px;
        }

        .signature-line {
            border-top: 1px solid #64748b;
            padding-top: 5px;
            font-weight: 700;
        }

        @media screen {
            .sheet {
                min-height: 185mm;
            }
        }

        @media print {
            body {
                background: #fff;
                font-size: 9.5pt;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .sheet {
                width: auto;
                max-width: none;
                min-height: 0;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            .toolbar {
                display: none;
            }

            .report-section {
                break-inside: auto;
            }

            .overview,
            .summary,
            .signature {
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    @php
        $attendanceLabels = [
            'penuh' => 'Penuh',
            'setengah' => 'Setengah hari',
            'tidak_hadir' => 'Tidak hadir',
        ];
        $paymentStatusLabels = [
            'sudah_dibayar' => 'Sudah dibayar',
            'dibayar_sebagian' => 'Dibayar sebagian',
            'belum_dibayar' => 'Belum dibayar',
        ];
        $jobStatusLabels = [
            'direncanakan' => 'Direncanakan',
            'sedang_dikerjakan' => 'Sedang dikerjakan',
            'selesai' => 'Selesai',
            'dilanjutkan' => 'Dilanjutkan',
            'dibatalkan' => 'Dibatalkan',
        ];
        $currency = static fn (float|int|string|null $amount): string => 'Rp '.number_format((float) $amount, 0, ',', '.');
    @endphp

    <main class="sheet">
        <div class="toolbar">
            <button type="button" class="print-button" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>

        <header class="report-header">
            <div>
                <p class="organization">Manajemen Pekerja Kebun</p>
                <h1>Rekap Harian Operasional Kebun</h1>
                <p class="report-date">
                    {{ \Illuminate\Support\Carbon::parse($report['tanggal'])->locale('id')->translatedFormat('l, d F Y') }}
                </p>
            </div>
            <div class="report-code">LAPORAN HARIAN</div>
        </header>

        <section class="overview" aria-label="Ringkasan kegiatan harian">
            <div class="overview-card">
                <span class="overview-label">Jumlah pekerja</span>
                <strong class="overview-value">{{ $report['jumlah_pekerja'] }}</strong>
            </div>
            <div class="overview-card">
                <span class="overview-label">Jumlah blok</span>
                <strong class="overview-value">{{ $report['jumlah_blok'] }}</strong>
            </div>
            <div class="overview-card">
                <span class="overview-label">Jumlah kegiatan</span>
                <strong class="overview-value">{{ $report['jumlah_kegiatan'] }}</strong>
            </div>
            <div class="overview-card">
                <span class="overview-label">Total HOK</span>
                <strong class="overview-value">{{ number_format($report['total_hok'], 2, ',', '.') }}</strong>
            </div>
        </section>

        <section class="report-section">
            <div class="section-heading">
                <h2>Rincian Pekerja</h2>
                <span class="section-note">Setiap pekerja dan upah ditampilkan satu kali per tanggal.</span>
            </div>
            <table class="workers-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama pekerja</th>
                        <th>Jenis pekerjaan</th>
                        <th>Blok kebun</th>
                        <th>Kehadiran / HOK</th>
                        <th class="amount">Tarif harian</th>
                        <th class="amount">Total upah</th>
                        <th>Status pembayaran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['pekerja'] as $index => $worker)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td><strong>{{ $worker['nama'] }}</strong></td>
                            <td>{{ implode(', ', $worker['jenis_pekerjaan']) ?: '—' }}</td>
                            <td>{{ implode(', ', $worker['blok']) ?: '—' }}</td>
                            <td>
                                {{ $worker['kehadiran'] ? ($attendanceLabels[$worker['kehadiran']] ?? $worker['kehadiran']) : '—' }}
                                <span class="muted">
                                    {{ number_format($worker['hok'], 2, ',', '.') }} HOK
                                </span>
                            </td>
                            <td class="amount">{{ $worker['tarif_harian'] === null ? '—' : $currency($worker['tarif_harian']) }}</td>
                            <td class="amount">{{ $worker['total_upah'] === null ? '—' : $currency($worker['total_upah']) }}</td>
                            <td>
                                {{ $paymentStatusLabels[$worker['status_pembayaran']] ?? ($worker['status_pembayaran'] ?? 'Belum ada data upah') }}
                                @foreach ($worker['pembayaran'] as $payment)
                                    <span class="payment-date">
                                        Dibayar {{ \Illuminate\Support\Carbon::parse($payment['tanggal'])->format('d/m/Y') }}
                                        · {{ $currency($payment['nominal']) }}
                                    </span>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">Tidak ada data pekerja pada tanggal pekerjaan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="report-section">
            <div class="section-heading">
                <h2>Rincian Kegiatan Pekerjaan</h2>
                <span class="section-note">Pekerja per blok mengikuti relasi penugasan aktual.</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Jenis pekerjaan</th>
                        <th>Blok kebun</th>
                        <th>Nama pekerja yang ditugaskan</th>
                        <th>Realisasi</th>
                        <th>Status pekerjaan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['kegiatan'] as $activity)
                        <tr>
                            <td>{{ $activity['jenis_pekerjaan'] }}</td>
                            <td>{{ $activity['blok'] }}</td>
                            <td>{{ $activity['pekerja'] ?: '—' }}</td>
                            <td>
                                {{ $activity['realisasi'] === null ? '—' : $activity['realisasi'] }}
                                {{ $activity['satuan'] }}
                            </td>
                            <td>{{ $jobStatusLabels[$activity['status']] ?? $activity['status'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Tidak ada kegiatan pada tanggal pekerjaan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="report-section">
            <div class="section-heading">
                <h2>Rincian Biaya Operasional</h2>
                <span class="section-note">Termasuk pengeluaran umum yang tidak dialokasikan ke blok atau pekerjaan.</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Nama pengeluaran</th>
                        <th>Kategori</th>
                        <th>Kuantitas</th>
                        <th class="amount">Nominal</th>
                        <th>Status pembayaran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['biaya'] as $expense)
                        <tr>
                            <td>{{ $expense->nama }}</td>
                            <td>{{ $expense->kategoriBiaya?->nama ?? 'Kategori tidak tersedia' }}</td>
                            <td>
                                @if ($expense->kuantitas !== null)
                                    {{ rtrim(rtrim(number_format((float) $expense->kuantitas, 3, ',', '.'), '0'), ',') }}
                                    {{ $expense->satuan }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="amount">{{ $currency($expense->jumlah) }}</td>
                            <td>{{ $expense->status_pembayaran === 'sudah_dibayar' ? 'Sudah dibayar' : 'Belum dibayar' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Tidak ada biaya operasional pada tanggal pekerjaan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="report-section">
            <div class="section-heading">
                <h2>Ringkasan Keuangan</h2>
                <span class="section-note">Pengeluaran kas hanya menghitung pembayaran upah yang tercatat.</span>
            </div>
            <div class="summary">
                <div class="summary-card">
                    <span>Total upah harian</span>
                    <strong>{{ $currency($report['ringkasan']['total_upah_harian']) }}</strong>
                </div>
                <div class="summary-card">
                    <span>Total biaya operasional</span>
                    <strong>{{ $currency($report['ringkasan']['total_biaya_operasional']) }}</strong>
                </div>
                <div class="summary-card grand-total">
                    <span>Total biaya kegiatan kebun</span>
                    <strong>{{ $currency($report['ringkasan']['total_biaya_kegiatan_kebun']) }}</strong>
                </div>
                <div class="summary-card">
                    <span>Total upah sudah dibayar</span>
                    <strong>{{ $currency($report['ringkasan']['total_upah_dibayar']) }}</strong>
                </div>
                <div class="summary-card">
                    <span>Total upah belum dibayar</span>
                    <strong>{{ $currency($report['ringkasan']['total_upah_belum_dibayar']) }}</strong>
                </div>
                <div class="summary-card">
                    <span>Total pengeluaran kas aktual</span>
                    <strong>{{ $currency($report['ringkasan']['total_pengeluaran_kas']) }}</strong>
                </div>
            </div>
        </section>

        <section class="signature">
            <div class="signature-box">
                <p>Pengelola Kebun</p>
                <div class="signature-space"></div>
                <div class="signature-line">(........................................)</div>
            </div>
        </section>
    </main>
</body>
</html>
