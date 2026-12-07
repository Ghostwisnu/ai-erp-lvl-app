<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Snapshot baris BOM pada SPK/MSP (FREEZE #1).
 *
 * Semua input BOM (qty_spk_bom, qty_msp_bom, lost_pct, bsj_hfg, line_type,
 * range) disalin saat SPK dibuat; edit BOM sesudahnya tidak mengubah baris ini.
 * total_* adalah basis, kebutuhan_* sudah dikali (1 + lost_pct/100).
 *
 * @property int $id
 * @property int $spk_msp_id
 * @property int $item_id
 * @property int|null $department_id
 * @property string $line_type
 * @property string $qty_spk_bom
 * @property string $qty_msp_bom
 * @property string $lost_pct
 * @property string|null $bsj_hfg
 * @property string|null $note
 * @property string|null $size_range_snapshot
 * @property string $total_spk
 * @property string $total_msp
 * @property string $kebutuhan_spk
 * @property string $kebutuhan_msp
 */
class SpkMspLine extends Model
{
    use HasActivityLogs;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'qty_spk_bom' => 'decimal:3',
        'qty_msp_bom' => 'decimal:3',
        'lost_pct' => 'decimal:2',
        'bsj_hfg' => 'decimal:3',
        'total_spk' => 'decimal:3',
        'total_msp' => 'decimal:3',
        'kebutuhan_spk' => 'decimal:3',
        'kebutuhan_msp' => 'decimal:3',
        'line_type' => 'string',
    ];

    /** @return BelongsTo<SpkMsp, $this> */
    public function spkMsp(): BelongsTo
    {
        return $this->belongsTo(SpkMsp::class);
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Isi `size_range_snapshot` (JSON) sebagai array nama ukuran.
     *
     * @return array<int, string>
     */
    public function sizeRangeNames(): array
    {
        $decoded = $this->decodedSnapshot();

        return array_values(array_filter($decoded['size_names'] ?? [], 'is_string'));
    }

    /**
     * id size_run yang masuk range material sizerun_khusus (dari snapshot).
     *
     * @return array<int, int>
     */
    public function sizeRangeIds(): array
    {
        $decoded = $this->decodedSnapshot();

        return array_values(array_map('intval', $decoded['size_run_ids'] ?? []));
    }

    /** @return array{size_run_ids?: array<int, mixed>, size_names?: array<int, mixed>} */
    private function decodedSnapshot(): array
    {
        if (empty($this->size_range_snapshot)) {
            return [];
        }

        $decoded = json_decode($this->size_range_snapshot, true);

        return is_array($decoded) ? $decoded : [];
    }
}
