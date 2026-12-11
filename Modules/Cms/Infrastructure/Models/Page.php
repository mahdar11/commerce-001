<?php

declare(strict_types=1);

namespace Modules\Cms\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $body Markdown
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property bool $is_published
 * @property Carbon $updated_at
 */
final class Page extends Model
{
    /** Halaman yang wajib ada: tidak bisa dihapus dan slug-nya tetap. */
    public const REQUIRED = ['kebijakan-privasi', 'syarat-ketentuan'];

    /** Penanda bagian draf yang harus dilengkapi pemilik toko sebelum tayang. */
    public const PLACEHOLDER = '[ISI:';

    protected $table = 'pages';

    /** @var list<string> */
    protected $fillable = ['slug', 'title', 'body', 'meta_title', 'meta_description', 'is_published'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function isRequired(): bool
    {
        return in_array($this->slug, self::REQUIRED, true);
    }

    public static function placeholdersIn(string $body): int
    {
        return substr_count($body, self::PLACEHOLDER);
    }
}
