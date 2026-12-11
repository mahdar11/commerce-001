<?php

declare(strict_types=1);

namespace Modules\Cms\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Cms\Database\Factories\BannerFactory;
use Modules\Cms\Domain\Enums\BannerStatus;

/**
 * Banner beranda (FR-16). Tayang dari starts_at sampai sebelum ends_at; kosong berarti tanpa batas.
 *
 * @property int $id
 * @property string $title
 * @property string $image_path WebP di disk catalog.images.disk
 * @property string|null $link_url path di toko ini
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property int $sort_order
 * @property bool $is_active
 */
final class Banner extends Model
{
    /** @use HasFactory<BannerFactory> */
    use HasFactory;

    /** Jadwal diisi dan ditampilkan ke admin dalam zona waktu toko. */
    public const TIMEZONE = 'Asia/Jakarta';

    /** Format input datetime-local. */
    public const SCHEDULE_FORMAT = 'Y-m-d\TH:i';

    protected $table = 'banners';

    /** @var list<string> */
    protected $fillable = ['title', 'image_path', 'link_url', 'starts_at', 'ends_at', 'sort_order', 'is_active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function status(): BannerStatus
    {
        return match (true) {
            ! $this->is_active => BannerStatus::Off,
            $this->ends_at !== null && $this->ends_at->lessThanOrEqualTo(Carbon::now()) => BannerStatus::Ended,
            $this->starts_at !== null && $this->starts_at->greaterThan(Carbon::now()) => BannerStatus::Scheduled,
            default => BannerStatus::Live,
        };
    }

    protected static function newFactory(): BannerFactory
    {
        return BannerFactory::new();
    }
}
