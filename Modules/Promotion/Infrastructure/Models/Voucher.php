<?php

declare(strict_types=1);

namespace Modules\Promotion\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Promotion\Database\Factories\VoucherFactory;
use Modules\Promotion\Domain\Enums\VoucherStatus;
use Modules\Promotion\Domain\Enums\VoucherType;
use Modules\Promotion\Domain\ValueObjects\VoucherTerms;

/**
 * Voucher (FR-14). Berlaku dari starts_at sampai sebelum ends_at; batas yang kosong berarti tanpa batas.
 *
 * @property int $id
 * @property string $code
 * @property VoucherType $type
 * @property int $value rupiah, atau persen bila type percent
 * @property int|null $max_discount
 * @property int $min_subtotal
 * @property int|null $quota
 * @property int|null $per_customer_limit
 * @property int $used_count
 * @property bool $for_resellers
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property bool $is_active
 */
final class Voucher extends Model
{
    /** @use HasFactory<VoucherFactory> */
    use HasFactory, SoftDeletes;

    /** Jadwal diisi dan ditampilkan ke admin dalam zona waktu toko. */
    public const TIMEZONE = 'Asia/Jakarta';

    /** Format input datetime-local. */
    public const SCHEDULE_FORMAT = 'Y-m-d\TH:i';

    protected $table = 'vouchers';

    // used_count sengaja tidak fillable: hanya diubah oleh VoucherDesk dengan UPDATE atomik.
    /** @var list<string> */
    protected $fillable = [
        'code', 'type', 'value', 'max_discount', 'min_subtotal', 'quota', 'per_customer_limit', 'for_resellers',
        'starts_at', 'ends_at', 'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => VoucherType::class,
            'value' => 'integer',
            'max_discount' => 'integer',
            'min_subtotal' => 'integer',
            'quota' => 'integer',
            'per_customer_limit' => 'integer',
            'used_count' => 'integer',
            'for_resellers' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function terms(): VoucherTerms
    {
        return new VoucherTerms($this->type, $this->value, $this->max_discount);
    }

    public function status(): VoucherStatus
    {
        return match (true) {
            ! $this->is_active => VoucherStatus::Off,
            $this->ends_at !== null && $this->ends_at->lessThanOrEqualTo(Carbon::now()) => VoucherStatus::Ended,
            $this->quota !== null && $this->used_count >= $this->quota => VoucherStatus::Exhausted,
            $this->starts_at !== null && $this->starts_at->greaterThan(Carbon::now()) => VoucherStatus::Scheduled,
            default => VoucherStatus::Live,
        };
    }

    /**
     * Kategori yang didukung; kosong berarti semua barang.
     *
     * @return list<int>
     */
    public function categoryIds(): array
    {
        return array_values(DB::table('voucher_categories')->where('voucher_id', $this->id)->orderBy('category_id')
            ->pluck('category_id')->map(fn (mixed $id): int => (int) $id)->all());
    }

    /** @param list<int> $categoryIds */
    public function syncCategories(array $categoryIds): void
    {
        DB::transaction(function () use ($categoryIds): void {
            DB::table('voucher_categories')->where('voucher_id', $this->id)->delete();
            DB::table('voucher_categories')->insert(array_map(
                fn (int $id) => ['voucher_id' => $this->id, 'category_id' => $id],
                array_values(array_unique($categoryIds)),
            ));
        });
    }

    protected static function newFactory(): VoucherFactory
    {
        return VoucherFactory::new();
    }
}
