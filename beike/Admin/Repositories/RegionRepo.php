<?php

/**
 * RegionRepo.php
 *
 * @copyright  2022 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2022-07-27 10:48:25
 * @modified   2022-07-27 10:48:25
 */

namespace Beike\Admin\Repositories;

use Beike\Models\Region;
use Beike\Models\Country;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class RegionRepo
{
    public static function getList()
    {
        return Region::query()->with('regionZones.zone')->get()->each(function (Region $region) {
            $region->setRelation('regionZones', self::collapseContinentRows($region->regionZones));
        });
    }

    public static function createOrUpdate($data)
    {
        try {
            DB::beginTransaction();
            $region = self::pushRegion($data);
            DB::commit();

            return $region;
        } catch (\Exception $e) {
            DB::rollBack();

            throw $e;
        }
    }

    public static function pushRegion($data)
    {
        $id = $data['id'] ?? 0;
        if ($id) {
            $region = Region::query()->findOrFail($id);
        } else {
            $region = new Region;
        }
        $region->fill([
            'name'        => $data['name'],
            'description' => $data['description'],
        ]);
        $region->saveOrFail();

        $newRegionZones = [];
        foreach ($data['region_zones'] as $regionZone) {
            $continent = $regionZone['continent'] ?? '';
            $countryId  = (int) ($regionZone['country_id'] ?? 0);
            $zoneId     = (int) ($regionZone['zone_id'] ?? 0);

            if ($continent && ! $countryId) {
                $countryIds = Country::query()->where('continent', $continent)->pluck('id');
                foreach ($countryIds as $continentCountryId) {
                    $newRegionZones[] = [
                        'country_id' => $continentCountryId,
                        'zone_id'    => 0,
                    ];
                }
            } elseif ($countryId) {
                $newRegionZones[] = [
                    'country_id' => $countryId,
                    'zone_id'    => $zoneId,
                ];
            }
        }
        if ($newRegionZones) {
            $region->regionZones()->delete();
            $region->regionZones()->createMany($newRegionZones);
        }
        $region->load(['regionZones']);
        $region->setRelation('regionZones', self::collapseContinentRows($region->regionZones));

        return $region;
    }

    public static function deleteById($id)
    {
        $region = Region::query()->findOrFail($id);
        $region->regionZones()->delete();
        $region->delete();
    }

    private static function collapseContinentRows(Collection $regionZones): Collection
    {
        $countryIds = $regionZones->where('zone_id', 0)->pluck('country_id')->filter()->unique();
        $continents = Country::query()->whereIn('id', $countryIds)->pluck('continent')->filter()->unique();
        $countries  = Country::query()->whereIn('continent', $continents)->get(['id', 'continent'])->groupBy('continent');
        $collapsed  = new Collection;

        foreach ($countries as $continent => $continentCountries) {
            $ids = $continentCountries->pluck('id');
            $matching = $regionZones->where('zone_id', 0)->whereIn('country_id', $ids);
            if ($ids->isNotEmpty() && $matching->pluck('country_id')->unique()->count() === $ids->count()) {
                $row = new \Beike\Models\RegionZone;
                $row->setAttribute('continent', $continent);
                $row->setAttribute('country_id', 0);
                $row->setAttribute('zone_id', 0);
                $collapsed->push($row);
                $regionZones = $regionZones->reject(fn ($item) => $matching->contains('id', $item->id));
            }
        }

        return new Collection($collapsed->merge($regionZones->values())->all());
    }
}
