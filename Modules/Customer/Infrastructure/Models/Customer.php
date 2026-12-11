<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Customer\Database\Factories\CustomerFactory;
use Modules\Customer\Domain\Enums\CustomerGroupCode;
use Modules\Customer\Infrastructure\Notifications\ResetCustomerPassword;
use Modules\Customer\Infrastructure\Notifications\VerifyCustomerEmail;

/**
 * Pembeli (guard web).
 *
 * @property int $id
 * @property string $ulid
 * @property int $customer_group_id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string $password
 * @property string|null $google_id
 * @property Carbon|null $email_verified_at
 * @property-read CustomerGroup $customerGroup
 */
final class Customer extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'customers';

    /**
     * customer_group_id sengaja tidak fillable: grup hanya berubah lewat persetujuan reseller.
     *
     * @var list<string>
     */
    protected $fillable = ['name', 'email', 'phone', 'password'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['password' => 'hashed', 'email_verified_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        self::creating(function (Customer $customer): void {
            $customer->ulid = $customer->ulid ?: strtolower((string) Str::ulid());
            $customer->customer_group_id = $customer->customer_group_id ?: CustomerGroup::idFor(CustomerGroupCode::Retail);
        });
    }

    /** @return BelongsTo<CustomerGroup, $this> */
    public function customerGroup(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class);
    }

    public function group(): CustomerGroupCode
    {
        return CustomerGroupCode::from($this->customerGroup->code);
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyCustomerEmail);
    }

    /**
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetCustomerPassword($token));
    }

    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }
}
