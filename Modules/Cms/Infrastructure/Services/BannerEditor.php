<?php

declare(strict_types=1);

namespace Modules\Cms\Infrastructure\Services;

use Illuminate\Http\UploadedFile;
use Modules\Cms\Infrastructure\Models\Banner;
use Modules\SharedKernel\Domain\Exceptions\UnsafeImage;
use Throwable;

/**
 * Tambah, ubah, dan hapus banner (FR-16). File lama baru dihapus setelah baris tersimpan, dan
 * file baru dibuang bila penyimpanan baris gagal.
 *
 * @phpstan-type BannerData array{title: string, link_url: string|null, starts_at: \Illuminate\Support\Carbon|null, ends_at: \Illuminate\Support\Carbon|null, sort_order: int, is_active: bool}
 */
final class BannerEditor
{
    public function __construct(private readonly BannerImages $images) {}

    /**
     * @param  BannerData  $data
     *
     * @throws UnsafeImage
     */
    public function create(array $data, UploadedFile $image): Banner
    {
        $path = $this->images->store($image);

        try {
            return Banner::create([...$data, 'image_path' => $path]);
        } catch (Throwable $e) {
            $this->images->delete($path);

            throw $e;
        }
    }

    /**
     * @param  BannerData  $data
     *
     * @throws UnsafeImage
     */
    public function update(Banner $banner, array $data, ?UploadedFile $image): void
    {
        if ($image === null) {
            $banner->update($data);

            return;
        }

        $old = $banner->image_path;
        $path = $this->images->store($image);

        try {
            $banner->update([...$data, 'image_path' => $path]);
        } catch (Throwable $e) {
            $this->images->delete($path);

            throw $e;
        }

        $this->images->delete($old);
    }

    public function delete(Banner $banner): void
    {
        $banner->delete();
        $this->images->delete($banner->image_path);
    }
}
