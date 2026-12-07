<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\CurrencyRate;
use App\Models\Item;
use App\Models\PoLine;
use App\Models\PoLinePhoto;
use App\Models\PoStatusHistory;
use App\Models\PurchaseOrder;
use App\Models\SpkMspLine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Purchase Order: create/update dari SPK/MSP (D11), status workflow (D10),
 * kurs snapshot (D12), foto per baris.
 *
 * Semua nominal (subtotal/tax/total/total_idr) dihitung server-side — nilai
 * klien untuk kolom tersebut diabaikan.
 */
class PurchaseOrderService
{
    public const PHOTO_DISK = 'public';

    public const PHOTO_DIR = 'po-photos';

    public function __construct(private readonly DocumentNumberService $numbers) {}

    /**
     * Baris default dari SPK/MSP terpilih (D11): qty = kebutuhan_msp,
     * price = items.price (boleh null → 0). Dipakai form create untuk prefill.
     *
     * @param  array<int, int|string>  $spkMspIds
     * @return array<int, array<string, mixed>>
     */
    public function defaultLinesFromSpks(array $spkMspIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $spkMspIds)));

        if ($ids === []) {
            return [];
        }

        return SpkMspLine::query()
            ->with(['item.unit', 'spkMsp:id,spk_msp_no'])
            ->whereIn('spk_msp_id', $ids)
            ->orderBy('spk_msp_id')
            ->orderBy('id')
            ->get()
            ->map(function (SpkMspLine $line): array {
                /** @var Item|null $item */
                $item = $line->item;

                return [
                    'spk_msp_id' => $line->spk_msp_id,
                    'spk_msp_no' => $line->spkMsp?->spk_msp_no,
                    'spk_msp_line_id' => $line->id,
                    'item_id' => $line->item_id,
                    'item_code' => $item?->item_code,
                    'description_snapshot' => $item?->description ?? '',
                    'unit_id' => $item?->unit_id,
                    'unit_code' => $item?->unit?->code,
                    'qty' => (float) $line->kebutuhan_msp,
                    'price' => (float) ($item?->price ?? 0),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Kurs snapshot (D12): currency_rates terbaru dengan effective_date ≤ tanggal
     * PO, fallback currencies.exchange_rate.
     */
    public function snapshotRate(int $currencyId, ?Carbon $date = null): string
    {
        $date ??= now();

        /** @var CurrencyRate|null $rate */
        $rate = CurrencyRate::query()
            ->where('currency_id', $currencyId)
            ->whereDate('effective_date', '<=', $date->toDateString())
            ->orderByDesc('effective_date')
            ->first();

        if ($rate !== null) {
            return number_format((float) $rate->rate, 6, '.', '');
        }

        /** @var Currency|null $currency */
        $currency = Currency::query()->find($currencyId);

        return number_format((float) ($currency?->exchange_rate ?? 1), 6, '.', '');
    }

    /**
     * Buat PO baru. Header + baris + foto + history draft dalam satu transaksi.
     *
     * @param  array<string, mixed>  $data  header tervalidasi (tanpa nominal)
     * @param  array<int, array<string, mixed>>  $lines  baris tervalidasi
     * @param  array<int, array<int, UploadedFile>>  $photos  [index_baris => [file]]
     */
    public function create(array $data, array $lines, array $photos = []): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $lines, $photos): PurchaseOrder {
            $date = Carbon::parse($data['date']);
            $rate = $this->snapshotRate((int) $data['currency_id'], $date);

            /** @var PurchaseOrder $po */
            $po = PurchaseOrder::create([
                'po_no' => $this->numbers->next('PO', $date),
                'date' => $date->toDateString(),
                'supplier_id' => $data['supplier_id'],
                'currency_id' => $data['currency_id'],
                'exchange_rate' => $rate,
                'payment_term' => $data['payment_term'] ?? null,
                'delivery_date' => $data['delivery_date'] ?? null,
                'status' => PurchaseOrder::STATUS_DRAFT,
                'notes' => $data['notes'] ?? null,
                'tax_pct' => $data['tax_pct'] ?? 0,
                'created_by' => auth()->id(),
            ]);

            $this->writeLines($po, $lines, $photos);
            $this->recalculate($po);
            $this->recordHistory($po, null, PurchaseOrder::STATUS_DRAFT, 'PO dibuat.');

            return $po->refresh();
        });
    }

    /**
     * Ubah PO (hanya draft/rejected). Baris dengan `id` di-update, tanpa id dibuat,
     * id yang hilang di-soft-delete (foto pada baris terhapus ikut tersembunyi).
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<int, array<int, UploadedFile>>  $photos
     */
    public function update(PurchaseOrder $po, array $data, array $lines, array $photos = []): PurchaseOrder
    {
        return DB::transaction(function () use ($po, $data, $lines, $photos): PurchaseOrder {
            $this->assertEditable($po);

            $date = Carbon::parse($data['date']);
            $currencyChanged = (int) $po->currency_id !== (int) $data['currency_id'];

            $po->update([
                'date' => $date->toDateString(),
                'supplier_id' => $data['supplier_id'],
                'currency_id' => $data['currency_id'],
                'exchange_rate' => $currencyChanged ? $this->snapshotRate((int) $data['currency_id'], $date) : $po->exchange_rate,
                'payment_term' => $data['payment_term'] ?? null,
                'delivery_date' => $data['delivery_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'tax_pct' => $data['tax_pct'] ?? 0,
                'status' => PurchaseOrder::STATUS_DRAFT,
            ]);

            $this->syncLines($po, $lines, $photos);
            $this->recalculate($po);

            return $po->refresh();
        });
    }

    /**
     * Transisi status (D10) + catat di po_status_histories.
     *
     * @throws ValidationException bila transisi tidak diizinkan
     */
    public function transition(PurchaseOrder $po, string $to, ?string $note = null): PurchaseOrder
    {
        return DB::transaction(function () use ($po, $to, $note): PurchaseOrder {
            /** @var PurchaseOrder $locked */
            $locked = PurchaseOrder::query()->lockForUpdate()->findOrFail($po->id);
            $from = (string) $locked->status;

            if ($from === $to) {
                return $locked;
            }

            if (! PoCalculator::canTransition($from, $to)) {
                throw ValidationException::withMessages([
                    'status' => "Transisi status PO dari '{$from}' ke '{$to}' tidak diizinkan.",
                ]);
            }

            $attributes = ['status' => $to];

            if ($to === PurchaseOrder::STATUS_APPROVED) {
                $attributes['approved_by'] = auth()->id();
                $attributes['approved_at'] = now();
            } elseif ($to === PurchaseOrder::STATUS_REJECTED) {
                $attributes['approved_by'] = null;
                $attributes['approved_at'] = null;
            }

            $locked->update($attributes);
            $this->recordHistory($locked, $from, $to, $note);

            return $locked->refresh();
        });
    }

    /**
     * Tambah foto ke satu baris PO (multipart). Validasi mime/ukuran sudah
     * dilakukan FormRequest; di sini hanya menyimpan file + baris DB.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, PoLinePhoto>
     */
    public function addPhotos(PoLine $line, array $files): array
    {
        $this->assertEditable($line->po);

        return DB::transaction(function () use ($line, $files): array {
            $created = [];

            foreach ($files as $file) {
                $path = $file->store(self::PHOTO_DIR.'/'.$line->po_id, self::PHOTO_DISK);

                $created[] = PoLinePhoto::create([
                    'po_line_id' => $line->id,
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }

            return $created;
        });
    }

    public function deletePhoto(PoLinePhoto $photo): void
    {
        $this->assertEditable($photo->poLine->po);

        DB::transaction(function () use ($photo): void {
            Storage::disk(self::PHOTO_DISK)->delete($photo->path);
            $photo->delete();
        });
    }

    /** Hapus PO (soft delete) — hanya draft/rejected. */
    public function delete(PurchaseOrder $po): void
    {
        $this->assertEditable($po);
        $po->delete();
    }

    /**
     * Hitung ulang subtotal/tax/total/total_idr dari baris (server-side).
     */
    public function recalculate(PurchaseOrder $po): PurchaseOrder
    {
        $subtotal = 0.0;

        foreach ($po->lines()->get() as $line) {
            $subtotal += (float) $line->subtotal;
        }

        $po->update(PoCalculator::totals($subtotal, $po->tax_pct, $po->exchange_rate));

        return $po;
    }

    /**
     * Tulis baris baru (create). Subtotal per baris dihitung server-side.
     *
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<int, array<int, UploadedFile>>  $photos
     */
    private function writeLines(PurchaseOrder $po, array $lines, array $photos = []): void
    {
        foreach ($lines as $index => $input) {
            $line = $this->createLine($po, $input);

            foreach ($photos[$index] ?? [] as $file) {
                $path = $file->store(self::PHOTO_DIR.'/'.$po->id, self::PHOTO_DISK);

                PoLinePhoto::create([
                    'po_line_id' => $line->id,
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }
        }
    }

    /**
     * Sinkronkan baris saat update: update yang punya id, buat yang baru,
     * soft-delete yang hilang. Foto baru ditambahkan ke baris sesuai index.
     *
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<int, array<int, UploadedFile>>  $photos
     */
    private function syncLines(PurchaseOrder $po, array $lines, array $photos = []): void
    {
        $existing = $po->lines()->get()->keyBy('id');
        $kept = [];

        foreach ($lines as $index => $input) {
            $id = (int) ($input['id'] ?? 0);
            /** @var PoLine|null $line */
            $line = $id > 0 ? ($existing->get($id) ?? null) : null;

            if ($line === null) {
                $line = $this->createLine($po, $input);
            } else {
                $line->update($this->lineAttributes($input));
            }

            $kept[] = $line->id;

            foreach ($photos[$index] ?? [] as $file) {
                $path = $file->store(self::PHOTO_DIR.'/'.$po->id, self::PHOTO_DISK);

                PoLinePhoto::create([
                    'po_line_id' => $line->id,
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }
        }

        foreach ($existing as $id => $line) {
            if (! in_array($id, $kept, true)) {
                $line->delete();
            }
        }
    }

    /** @param  array<string, mixed>  $input */
    private function createLine(PurchaseOrder $po, array $input): PoLine
    {
        return $po->lines()->create($this->lineAttributes($input));
    }

    /**
     * Atribut baris dari input tervalidasi. description_snapshot selalu dari
     * items.description (snapshot server, bukan teks klien).
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function lineAttributes(array $input): array
    {
        /** @var Item $item */
        $item = Item::query()->findOrFail((int) $input['item_id']);

        $qty = (float) ($input['qty'] ?? 0);
        $price = (float) ($input['price'] ?? $item->price ?? 0);

        return [
            'item_id' => $item->id,
            'description_snapshot' => $item->description,
            'unit_id' => (int) ($input['unit_id'] ?? $item->unit_id),
            'qty' => $qty,
            'price' => $price,
            'subtotal' => PoCalculator::lineSubtotal($qty, $price),
            'spk_msp_line_id' => $input['spk_msp_line_id'] ?? null,
            'spk_msp_id' => $input['spk_msp_id'] ?? null,
        ];
    }

    private function recordHistory(PurchaseOrder $po, ?string $from, string $to, ?string $note): void
    {
        PoStatusHistory::create([
            'po_id' => $po->id,
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => auth()->id(),
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    /** PO hanya boleh diubah/dihapus saat draft atau rejected. */
    private function assertEditable(PurchaseOrder $po): void
    {
        if (! in_array($po->status, [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'po' => 'PO hanya dapat diubah saat status draft atau rejected.',
            ]);
        }
    }
}
