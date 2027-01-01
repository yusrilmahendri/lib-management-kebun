<?php

namespace App\Services;

use App\Models\BiayaOperasional;
use App\Models\Pekerjaan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class OperationalCostService
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, BiayaOperasional>
     */
    public function createMany(array $items, ?Pekerjaan $pekerjaan = null): Collection
    {
        $storedFiles = [];

        try {
            return DB::transaction(function () use ($items, $pekerjaan, &$storedFiles): Collection {
                return new Collection(array_map(
                    fn (array $item): BiayaOperasional => $this->createOne($item, $pekerjaan, $storedFiles),
                    $items,
                ));
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedFiles);

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(BiayaOperasional $biayaOperasional, array $data): BiayaOperasional
    {
        $storedFiles = [];

        try {
            return DB::transaction(function () use ($biayaOperasional, $data, &$storedFiles): BiayaOperasional {
                $before = $this->snapshot($biayaOperasional);
                $attributes = $this->attributes($data);

                if (($data['bukti_pembayaran'] ?? null) instanceof UploadedFile) {
                    $attributes['bukti_pembayaran'] = $this->storeEvidence(
                        $data['bukti_pembayaran'],
                        $storedFiles,
                    );
                } elseif (! empty($data['hapus_bukti'])) {
                    $attributes['bukti_pembayaran'] = null;
                }

                $biayaOperasional->update($attributes);
                $biayaOperasional->bloks()->sync($data['blok_ids'] ?? []);
                $biayaOperasional->pekerjaans()->sync($data['pekerjaan_ids'] ?? []);
                $biayaOperasional->refresh()->load(['kategoriBiaya', 'bloks', 'pekerjaans']);

                $this->recordActivity('diperbarui', $biayaOperasional, [
                    'sebelum' => $before,
                    'sesudah' => $this->snapshot($biayaOperasional),
                ]);

                return $biayaOperasional;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedFiles);

            throw $exception;
        }
    }

    public function cancel(BiayaOperasional $biayaOperasional): void
    {
        DB::transaction(function () use ($biayaOperasional): void {
            $before = $this->snapshot($biayaOperasional);
            $biayaOperasional->delete();

            $this->recordActivity('dibatalkan', $biayaOperasional, ['sebelum' => $before]);
        });
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<int, string>  $storedFiles
     */
    private function createOne(array $item, ?Pekerjaan $pekerjaan, array &$storedFiles): BiayaOperasional
    {
        $attributes = $this->attributes($item);
        $attributes['bukti_pembayaran'] = ($item['bukti_pembayaran'] ?? null) instanceof UploadedFile
            ? $this->storeEvidence($item['bukti_pembayaran'], $storedFiles)
            : null;

        $biayaOperasional = BiayaOperasional::create($attributes);
        $biayaOperasional->bloks()->sync($item['blok_ids'] ?? []);
        $pekerjaanIds = array_values(array_unique([
            ...($item['pekerjaan_ids'] ?? []),
            ...($pekerjaan ? [$pekerjaan->id] : []),
        ]));
        $biayaOperasional->pekerjaans()->sync($pekerjaanIds);
        $biayaOperasional->load(['kategoriBiaya', 'bloks', 'pekerjaans']);

        $this->recordActivity('ditambahkan', $biayaOperasional, [
            'sesudah' => $this->snapshot($biayaOperasional),
        ]);

        return $biayaOperasional;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $quantity = $data['kuantitas'] ?? null;
        $unitPrice = $data['harga_satuan'] ?? null;
        $amount = $quantity !== null && $quantity !== '' && $unitPrice !== null && $unitPrice !== ''
            ? number_format((float) $quantity * (float) $unitPrice, 2, '.', '')
            : $data['jumlah'];

        return [
            'kategori_biaya_id' => $data['kategori_biaya_id'],
            'tanggal' => $data['tanggal'],
            'nama' => $data['nama'],
            'kuantitas' => $quantity ?: null,
            'satuan' => ($data['satuan'] ?? null) ?: null,
            'harga_satuan' => $unitPrice ?: null,
            'jumlah' => $amount,
            'metode_pembayaran' => $data['metode_pembayaran'] ?? 'tunai',
            'status_pembayaran' => $data['status_pembayaran'] ?? 'sudah_dibayar',
            'catatan' => ($data['catatan'] ?? null) ?: null,
        ];
    }

    /**
     * @param  array<int, string>  $storedFiles
     */
    private function storeEvidence(UploadedFile $file, array &$storedFiles): string
    {
        $path = Storage::disk('public')->putFile('biaya-operasional', $file);

        if (! is_string($path)) {
            throw new RuntimeException('Bukti pembayaran gagal disimpan.');
        }

        $storedFiles[] = $path;

        return $path;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(BiayaOperasional $biayaOperasional): array
    {
        $biayaOperasional->loadMissing(['bloks', 'pekerjaans']);

        return [
            ...$biayaOperasional->attributesToArray(),
            'blok_ids' => $biayaOperasional->bloks->modelKeys(),
            'pekerjaan_ids' => $biayaOperasional->pekerjaans->modelKeys(),
        ];
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function recordActivity(string $action, BiayaOperasional $biayaOperasional, array $detail): void
    {
        DB::table('workforce_activity_logs')->insert([
            'aksi' => $action,
            'entitas' => 'biaya_operasional',
            'entitas_id' => $biayaOperasional->id,
            'detail' => json_encode($detail, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
