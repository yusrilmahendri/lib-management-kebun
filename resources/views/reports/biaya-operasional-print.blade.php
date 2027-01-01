<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Biaya Operasional</title>
    <style>
        body { color: #172923; font: 14px Arial, sans-serif; margin: 32px; }
        header { align-items: start; display: flex; justify-content: space-between; margin-bottom: 24px; }
        h1 { margin: 0 0 6px; }
        p { color: #64748b; margin: 4px 0; }
        button { background: #064e3b; border: 0; border-radius: 8px; color: white; cursor: pointer; padding: 10px 16px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 10px 8px; text-align: left; }
        th { background: #f1f5f9; font-size: 12px; text-transform: uppercase; }
        tfoot td { font-weight: bold; }
        .amount { text-align: right; white-space: nowrap; }
        @media print { body { margin: 0; } button { display: none; } }
    </style>
</head>
<body>
    <header>
        <div>
            <h1>Laporan Biaya Operasional Kebun</h1>
            <p>Periode: {{ $filters['start'] ?? 'Semua tanggal' }} s/d {{ $filters['end'] ?? 'Hari ini' }}</p>
            <p>{{ $items->count() }} transaksi · biaya operasional nonpanen</p>
        </div>
        <button type="button" onclick="window.print()">Cetak laporan</button>
    </header>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Pengeluaran</th>
                <th>Kategori</th>
                <th>Blok / pekerjaan</th>
                <th>Status</th>
                <th class="amount">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $item)
                <tr>
                    <td>{{ $item->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $item->nama }}</td>
                    <td>{{ $item->kategoriBiaya?->nama }}</td>
                    <td>
                        {{ $item->bloks->pluck('nama')->join(', ') ?: 'Umum' }}
                        @if ($item->pekerjaans->isNotEmpty())
                            / {{ $item->pekerjaans->map(fn ($job) => $job->jenisPekerjaan?->nama)->filter()->unique()->join(', ') }}
                        @endif
                    </td>
                    <td>{{ $item->status_pembayaran === 'sudah_dibayar' ? 'Dibayar' : 'Belum dibayar' }}</td>
                    <td class="amount">Rp{{ number_format((float) $item->jumlah, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada biaya operasional pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr><td colspan="5">Total</td><td class="amount">Rp{{ number_format((float) $total, 0, ',', '.') }}</td></tr>
        </tfoot>
    </table>
</body>
</html>
