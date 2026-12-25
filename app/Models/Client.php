<?php

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property string|null $email
 * @property Carbon|null $birth_date
 * @property string|null $notes
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'phone', 'email', 'birth_date', 'notes'])]
class Client extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Get the factory class.
     */
    protected static function newFactory(): ClientFactory
    {
        return ClientFactory::new();
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ClientPhoto::class)->latest();
    }

    public function creditMovements(): HasMany
    {
        return $this->hasMany(ClientCreditMovement::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /**
     * Get validation rules for the client.
     */
    public static function rules(?int $ignoreId = null): array
    {
        $uniqueEmail = 'unique:clients,email';
        if ($ignoreId) {
            $uniqueEmail .= ','.$ignoreId;
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', $uniqueEmail, 'max:255'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
