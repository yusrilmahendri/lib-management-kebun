<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Pembayaran {{ $payment->nomor_rekap }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #eef3f0;
            color: #172923;
            font: 10pt/1.4 Arial, Helvetica, sans-serif;
        }

        .receipt {
            width: 100%;
            max-width: 170mm;
            margin: 24px auto;
            padding: 14mm;
            background: #fff;
            box-shadow: 0 8px 30px rgb(15 61 46 / 12%);
        }

        .toolbar {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 14px;
        }

        button {
            border: 0;
            border-radius: 7px;
            background: #064e3b;
            color: #fff;
            cursor: pointer;
            font: inherit;
            font-weight: 700;
            padding: 9px 14px;
        }

        header {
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
        }

        .meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 18px;
            margin: 14px 0;
        }

        .meta dt {
            color: #64748b;
            font-size: 8pt;
        }

        .meta dd {
            margin: 2px 0 0;
            font-weight: 700;
        }

        .total {
            margin: 14px 0;
            border-radius: 8px;
            background: #064e3b;
            color: #fff;
            padding: 12px 14px;
        }

        .total span {
            display: block;
            font-size: 9pt;
        }

        .total strong {
            display: block;
            margin-top: 3px;
            font-size: 19pt;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            display: table-header-group;
        }

        th,
        td {
            border: 1px solid #dce4df;
            padding: 7px 8px;
            text-align: left;
        }

        th {
            background: #e8f2ec;
            color: #064e3b;
            font-size: 8.5pt;
        }

        td {
            font-size: 9pt;
        }

        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .amount {
            text-align: right;
            white-space: nowrap;
        }

        .confirmation {
            margin-top: 14px;
            color: #475569;
            font-size: 9pt;
        }

        @media print {
            body {
                background: #fff;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .receipt {
                max-width: none;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            .toolbar {
                display: none;
            }
        }
    </style>
</head>
<body>
    <main class="receipt">
        <div class="toolbar">
            <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>

        <header>
            <p class="organization">Manajemen Pekerja Kebun</p>
            <h1>Bukti Pembayaran Tunai</h1>
        </header>

        <dl class="meta">
            <div>
                <dt>Nomor transaksi</dt>
                <dd>{{ $payment->nomor_rekap }}</dd>
            </div>
            <div>
                <dt>Tanggal pembayaran</dt>
                <dd>{{ $payment->tanggal_pembayaran->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt>Metode</dt>
                <dd>{{ strtoupper($payment->metode) }}</dd>
            </div>
            <div>
                <dt>Catatan</dt>
                <dd>{{ $payment->catatan ?: '—' }}</dd>
            </div>
        </dl>

        <div class="total">
            <span>Total transaksi tercatat</span>
            <strong>Rp{{ number_format((float) $payment->total_nominal, 0, ',', '.') }}</strong>
        </div>

        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama pekerja</th>
                    <th>Tanggal pekerjaan</th>
                    <th class="amount">Nominal dibayar</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($details as $index => $detail)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $detail->upah->nama_pekerja_snapshot ?: ($detail->upah->pekerja?->nama ?? 'Pekerja tidak tersedia') }}</td>
                        <td>{{ $detail->upah->tanggal->format('d/m/Y') }}</td>
                        <td class="amount">Rp{{ number_format((float) $detail->nominal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="confirmation">
            Bukti ini merinci nominal yang tercatat pada transaksi pembayaran tunai di atas.
            Upah tanpa detail transaksi pembayaran tidak ditampilkan sebagai sudah dibayar.
        </p>
    </main>
</body>
</html>
