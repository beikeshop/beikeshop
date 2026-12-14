<?php

/**
 * Country.php
 *
 * @copyright  2022 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2022-06-30 15:22:18
 * @modified   2022-06-30 15:22:18
 */

namespace Beike\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Base
{
    use HasFactory;

    protected $fillable = ['name', 'country_id', 'code', 'continent', 'sort_order', 'active'];

    protected $appends = ['continent_format'];

    public function zones(): HasMany
    {
        return $this->hasMany(Zone::class);
    }

    public function activeZones(): HasMany
    {
        return $this->hasMany(Zone::class)->where('active', true);
    }

    public function getContinentFormatAttribute(): string
    {
        return Continent::query()->where('code', $this->continent)->value('name')
            ?: trans('country.' . $this->continent);
    }
}
