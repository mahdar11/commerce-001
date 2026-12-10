<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Customer\Domain\Enums\CustomerGroupCode;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property bool $requires_approval
 * @property bool $is_default
 */
final class CustomerGroup extends Model
{
    protected $table = 'customer_groups';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['requires_approval' => 'boolean', 'is_default' => 'boolean'];
    }

    public static function idFor(CustomerGroupCode $code): int
    {
        return (int) self::query()->where('code', $code->value)->valueOrFail('id');
    }
}
