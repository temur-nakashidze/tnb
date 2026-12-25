<?php

namespace App\Models;

use Database\Factories\ServiceCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function newFactory(): ServiceCategoryFactory
    {
        return ServiceCategoryFactory::new();
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public static function rules(?int $ignoreId = null): array
    {
        $uniqueName = 'unique:service_categories,name';
        if ($ignoreId) {
            $uniqueName .= ','.$ignoreId;
        }

        return [
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'position' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
