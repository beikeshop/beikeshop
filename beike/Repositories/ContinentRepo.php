<?php

namespace Beike\Repositories;

use Beike\Models\Continent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContinentRepo
{
    private static function params(array $data): array
    {
        return [
            'name'       => $data['name'] ?? '',
            'code'       => strtoupper(trim($data['code'] ?? '')),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'active'     => (bool) ($data['active'] ?? true),
        ];
    }

    public static function list(array $filters = []): LengthAwarePaginator
    {
        $query = Continent::query();

        if (isset($filters['name'])) {
            $query->where('name', 'like', "%{$filters['name']}%");
        }
        if (isset($filters['code'])) {
            $query->where('code', 'like', "%{$filters['code']}%");
        }
        if (isset($filters['active']) && $filters['active'] !== '') {
            $query->where('active', (bool) $filters['active']);
        }

        return $query->orderBy('sort_order')->orderBy('id')->paginate(perPage())->withQueryString();
    }

    public static function enabled(): array
    {
        return Continent::query()->where('active', true)->orderBy('sort_order')->orderBy('id')->get()->all();
    }

    public static function create(array $data): Continent
    {
        return Continent::query()->create(self::params($data));
    }

    public static function update(int $id, array $data): Continent
    {
        $continent = Continent::query()->findOrFail($id);
        $continent->update(self::params($data));

        return $continent;
    }

    public static function delete(int $id): void
    {
        $continent = Continent::query()->findOrFail($id);
        if (\Beike\Models\Country::query()->where('continent', $continent->code)->exists()) {
            throw new \Exception(trans('admin/continent.used'));
        }
        $continent->delete();
    }
}
