<?php

namespace App\Models;

use App\Support\AirlineLogos;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $logo_path On the public disk (see AirlineLogos).
 * @property-read string|null $logo_url
 * @property bool $is_active
 */
#[Fillable(['name', 'code', 'logo_path', 'is_active'])]
#[Appends(['logo_url'])]
class Airline extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'flight_groups_count' => 'integer',
        ];
    }

    /** @return Attribute<string|null, never> */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => AirlineLogos::url($this->logo_path));
    }

    /** @return HasMany<FlightGroup, $this> */
    public function flightGroups(): HasMany
    {
        return $this->hasMany(FlightGroup::class);
    }
}
