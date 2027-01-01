<?php

namespace App\Http\Controllers;

use App\Models\BiayaOperasional;
use App\Models\JenisPekerjaan;
use App\Models\KategoriBiaya;
use App\Models\Pekerjaan;
use App\Models\ReferensiBlokKebun;
use App\Services\OperationalCostService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BiayaOperasionalController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $query = $this->filteredQuery($filters);
        $summaryQuery = clone $query;

        return Inertia::render('BiayaOperasional/Index', [
            'biaya' => $query->with(['kategoriBiaya', 'bloks', 'pekerjaans.jenisPekerjaan'])
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString(),
            'summary' => [
                'total' => (float) (clone $summaryQuery)->sum('jumlah'),
                'dibayar' => (float) (clone $summaryQuery)->where('status_pembayaran', 'sudah_dibayar')->sum('jumlah'),
                'belum_dibayar' => (float) (clone $summaryQuery)->where('status_pembayaran', 'belum_dibayar')->sum('jumlah'),
            ],
            'filters' => $filters,
            'categories' => KategoriBiaya::query()->orderBy('nama')->get(['id', 'nama', 'status']),
            'blocks' => ReferensiBlokKebun::query()->orderBy('nama')->get(['id', 'nama']),
            'jobTypes' => JenisPekerjaan::query()->where('aktif', true)->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('BiayaOperasional/Form', [
            'biaya' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request, OperationalCostService $costs): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.kategori_biaya_id' => ['required', 'integer', 'exists:workforce_kategori_biaya,id'],
            'items.*.tanggal' => ['required', 'date'],
            'items.*.nama' => ['required', 'string', 'max:255'],
            'items.*.kuantitas' => ['nullable', 'numeric', 'min:0.001', 'max:999999999999.999'],
            'items.*.satuan' => ['nullable', 'string', 'max:100'],
            'items.*.harga_satuan' => ['nullable', 'numeric', 'min:0.01', 'max:9999999999999.99'],
            'items.*.jumlah' => ['nullable', 'numeric', 'min:0.01', 'max:9999999999999.99'],
            'items.*.metode_pembayaran' => ['nullable', 'in:tunai,transfer,lainnya'],
            'items.*.status_pembayaran' => ['nullable', 'in:sudah_dibayar,belum_dibayar'],
            'items.*.bukti_pembayaran' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'items.*.catatan' => ['nullable', 'string', 'max:5000'],
            'items.*.blok_ids' => ['nullable', 'array'],
            'items.*.blok_ids.*' => ['integer', 'exists:blok_kebun,id'],
            'items.*.pekerjaan_ids' => ['nullable', 'array'],
            'items.*.pekerjaan_ids.*' => ['integer', 'exists:workforce_pekerjaan,id'],
        ]);

        $validator->after(function ($validator): void {
            foreach ($validator->getData()['items'] ?? [] as $index => $item) {
                $hasQuantityAndPrice = filled($item['kuantitas'] ?? null)
                    && filled($item['harga_satuan'] ?? null);

                if (! $hasQuantityAndPrice && blank($item['jumlah'] ?? null)) {
                    $validator->errors()->add(
                        "items.{$index}.jumlah",
                        'Isi total nominal atau kuantitas beserta harga satuan.',
                    );
                }
            }
        });

        $data = $validator->validate();
        $costs->createMany($data['items']);

        return redirect()->route('biaya-operasional.index')
            ->with('success', count($data['items']).' biaya operasional berhasil disimpan.');
    }

    public function show(BiayaOperasional $biayaOperasional): Response
    {
        $biayaOperasional->load(['kategoriBiaya', 'bloks', 'pekerjaans.jenisPekerjaan']);
        $riwayat = DB::table('workforce_activity_logs')
            ->where('entitas', 'biaya_operasional')
            ->where('entitas_id', $biayaOperasional->id)
            ->latest('id')
            ->get()
            ->map(function (object $activity): object {
                $activity->detail = $activity->detail === null
                    ? null
                    : json_decode((string) $activity->detail, true, flags: JSON_THROW_ON_ERROR);

                return $activity;
            });
        $snapshots = $riwayat->flatMap(static fn (object $activity): array => array_values(array_filter([
            $activity->detail['sebelum'] ?? null,
            $activity->detail['sesudah'] ?? null,
        ], 'is_array')));
        $categoryIds = $snapshots->pluck('kategori_biaya_id')->filter()->unique()->all();
        $blockIds = $snapshots->flatMap(
            static fn (array $snapshot): array => is_array($snapshot['blok_ids'] ?? null)
                ? $snapshot['blok_ids']
                : [],
        )->filter()->unique()->all();
        $jobIds = $snapshots->flatMap(
            static fn (array $snapshot): array => is_array($snapshot['pekerjaan_ids'] ?? null)
                ? $snapshot['pekerjaan_ids']
                : [],
        )->filter()->unique()->all();

        return Inertia::render('BiayaOperasional/Show', [
            'biaya' => $biayaOperasional,
            'riwayat' => $riwayat,
            'activityReferences' => [
                'categories' => KategoriBiaya::query()
                    ->whereKey($categoryIds)
                    ->get(['id', 'nama'])
                    ->mapWithKeys(static fn (KategoriBiaya $category): array => [$category->id => $category->nama]),
                'blocks' => ReferensiBlokKebun::query()
                    ->whereKey($blockIds)
                    ->get(['id', 'nama'])
                    ->mapWithKeys(static fn (ReferensiBlokKebun $block): array => [$block->id => $block->nama]),
                'jobs' => Pekerjaan::withTrashed()
                    ->with('jenisPekerjaan')
                    ->whereKey($jobIds)
                    ->get(['id', 'jenis_pekerjaan_id', 'tanggal'])
                    ->mapWithKeys(static fn (Pekerjaan $job): array => [
                        $job->id => ($job->jenisPekerjaan?->nama ?? 'Pekerjaan').' · '.$job->tanggal->format('d/m/Y'),
                    ]),
            ],
        ]);
    }

    public function edit(BiayaOperasional $biayaOperasional): Response
    {
        $biayaOperasional->load(['kategoriBiaya', 'bloks', 'pekerjaans']);

        return Inertia::render('BiayaOperasional/Form', [
            'biaya' => $biayaOperasional,
            ...$this->formOptions($biayaOperasional),
        ]);
    }

    public function update(
        Request $request,
        BiayaOperasional $biayaOperasional,
        OperationalCostService $costs,
    ): RedirectResponse {
        $validator = Validator::make($request->all(), [
            'kategori_biaya_id' => ['required', 'integer', 'exists:workforce_kategori_biaya,id'],
            'tanggal' => ['required', 'date'],
            'nama' => ['required', 'string', 'max:255'],
            'kuantitas' => ['nullable', 'numeric', 'min:0.001', 'max:999999999999.999'],
            'satuan' => ['nullable', 'string', 'max:100'],
            'harga_satuan' => ['nullable', 'numeric', 'min:0.01', 'max:9999999999999.99'],
            'jumlah' => ['nullable', 'numeric', 'min:0.01', 'max:9999999999999.99'],
            'metode_pembayaran' => ['nullable', 'in:tunai,transfer,lainnya'],
            'status_pembayaran' => ['nullable', 'in:sudah_dibayar,belum_dibayar'],
            'bukti_pembayaran' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hapus_bukti' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:5000'],
            'blok_ids' => ['nullable', 'array'],
            'blok_ids.*' => ['integer', 'exists:blok_kebun,id'],
            'pekerjaan_ids' => ['nullable', 'array'],
            'pekerjaan_ids.*' => ['integer', 'exists:workforce_pekerjaan,id'],
        ]);
        $validator->after(function ($validator): void {
            $data = $validator->getData();
            if ((! filled($data['kuantitas'] ?? null) || ! filled($data['harga_satuan'] ?? null))
                && blank($data['jumlah'] ?? null)) {
                $validator->errors()->add(
                    'jumlah',
                    'Isi total nominal atau kuantitas beserta harga satuan.',
                );
            }
        });

        $costs->update($biayaOperasional, $validator->validate());

        return redirect()->route('biaya-operasional.show', $biayaOperasional)
            ->with('success', 'Biaya operasional berhasil diperbarui.');
    }

    public function destroy(BiayaOperasional $biayaOperasional, OperationalCostService $costs): RedirectResponse
    {
        $costs->cancel($biayaOperasional);

        return redirect()->route('biaya-operasional.index')
            ->with('success', 'Biaya operasional dibatalkan dan riwayatnya disimpan.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($this->filters($request))
            ->with(['kategoriBiaya', 'bloks', 'pekerjaans.jenisPekerjaan'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'Tanggal',
                'Kategori',
                'Pengeluaran',
                'Kuantitas',
                'Satuan',
                'Harga Satuan',
                'Total',
                'Status Pembayaran',
                'Metode Pembayaran',
                'Blok',
                'Pekerjaan',
                'Catatan',
            ], ',', '"', '');

            $query->chunk(500, function ($items) use ($stream): void {
                foreach ($items as $item) {
                    fputcsv($stream, [
                        $item->tanggal->format('Y-m-d'),
                        $this->spreadsheetSafe($item->kategoriBiaya->nama),
                        $this->spreadsheetSafe($item->nama),
                        $item->kuantitas,
                        $item->satuan,
                        $item->harga_satuan,
                        $item->jumlah,
                        $item->status_pembayaran,
                        $item->metode_pembayaran,
                        $this->spreadsheetSafe($item->bloks->pluck('nama')->join(', ') ?: 'Umum'),
                        $this->spreadsheetSafe($item->pekerjaans->map(
                            fn (Pekerjaan $job): string => $job->jenisPekerjaan?->nama ?? 'Pekerjaan',
                        )->unique()->join(', ') ?: 'Umum'),
                        $this->spreadsheetSafe($item->catatan ?? ''),
                    ], ',', '"', '');
                }
            });

            fclose($stream);
        }, 'biaya-operasional.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function print(Request $request): View
    {
        $filters = $this->filters($request);
        $items = $this->filteredQuery($filters)
            ->with(['kategoriBiaya', 'bloks', 'pekerjaans.jenisPekerjaan'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return view('reports.biaya-operasional-print', [
            'items' => $items,
            'total' => $items->sum('jumlah'),
            'filters' => $filters,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?BiayaOperasional $biayaOperasional = null): array
    {
        return [
            'categories' => KategoriBiaya::query()
                ->where('status', 'aktif')
                ->when(
                    $biayaOperasional,
                    fn ($query) => $query->orWhereKey($biayaOperasional->kategori_biaya_id),
                )
                ->orderBy('nama')
                ->get(['id', 'nama']),
            'blocks' => ReferensiBlokKebun::query()->orderBy('nama')->get(['id', 'nama']),
            'jobs' => Pekerjaan::query()
                ->with('jenisPekerjaan:id,nama')
                ->latest('tanggal')
                ->limit(100)
                ->get(['id', 'jenis_pekerjaan_id', 'tanggal', 'status']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return $request->validate([
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
            'kategori_id' => ['nullable', 'integer', 'exists:workforce_kategori_biaya,id'],
            'blok_id' => ['nullable', 'integer', 'exists:blok_kebun,id'],
            'jenis_id' => ['nullable', 'integer', 'exists:workforce_jenis_pekerjaan,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<BiayaOperasional>
     */
    private function filteredQuery(array $filters): Builder
    {
        return BiayaOperasional::query()
            ->when($filters['start'] ?? null, fn ($query, $date) => $query->whereDate('tanggal', '>=', $date))
            ->when($filters['end'] ?? null, fn ($query, $date) => $query->whereDate('tanggal', '<=', $date))
            ->when($filters['kategori_id'] ?? null, fn ($query, $category) => $query->where('kategori_biaya_id', $category))
            ->when($filters['blok_id'] ?? null, function ($query, $blockId): void {
                $query->where(function ($query) use ($blockId): void {
                    $query->whereHas('bloks', fn ($blocks) => $blocks->whereKey($blockId))
                        ->orWhereHas(
                            'pekerjaans.bloks',
                            fn ($blocks) => $blocks->where('blok_kebun_id', $blockId),
                        );
                });
            })
            ->when($filters['jenis_id'] ?? null, fn ($query, $type) => $query->whereHas(
                'pekerjaans',
                fn ($jobs) => $jobs->where('jenis_pekerjaan_id', $type),
            ))
            ->when($filters['q'] ?? null, function ($query, $term): void {
                $query->where(fn ($query) => $query
                    ->where('nama', 'like', '%'.$term.'%')
                    ->orWhere('catatan', 'like', '%'.$term.'%'));
            });
    }

    private function spreadsheetSafe(string $value): string
    {
        return preg_match('/^[\s]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }
}
