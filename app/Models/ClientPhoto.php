<?php

namespace App\Models;

use Database\Factories\ClientPhotoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $client_id
 * @property int|null $appointment_id
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property int $size
 * @property string $label
 * @property Carbon|null $taken_on
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ClientPhoto extends Model
{
    /** @use HasFactory<ClientPhotoFactory> */
    use HasFactory;

    protected $fillable = [
        'client_id',
        'appointment_id',
        'path',
        'original_name',
        'mime',
        'size',
        'label',
        'taken_on',
    ];

    protected function casts(): array
    {
        return [
            'taken_on' => 'date',
        ];
    }

    protected static function newFactory(): ClientPhotoFactory
    {
        return ClientPhotoFactory::new();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
