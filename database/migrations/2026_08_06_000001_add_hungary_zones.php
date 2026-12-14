<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach ($this->zones() as $zone) {
            $exists = DB::table('zones')
                ->where('country_id', 97)
                ->where('code', $zone['code'])
                ->exists();

            if (! $exists) {
                DB::table('zones')->insert([
                    'country_id' => 97,
                    'name'       => $zone['name'],
                    'code'       => $zone['code'],
                    'sort_order' => 0,
                    'active'     => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('zones')
            ->where('country_id', 97)
            ->whereIn('code', array_column($this->zones(), 'code'))
            ->delete();
    }

    private function zones(): array
    {
        return [
            ['name' => 'Bacs-Kiskun', 'code' => 'BK'],
            ['name' => 'Baranya', 'code' => 'BA'],
            ['name' => 'Bekes', 'code' => 'BE'],
            ['name' => 'Borsod-Abauj-Zemplen', 'code' => 'BZ'],
            ['name' => 'Budapest', 'code' => 'BU'],
            ['name' => 'Csongrad-Csanad', 'code' => 'CS'],
            ['name' => 'Fejer', 'code' => 'FE'],
            ['name' => 'Gyor-Moson-Sopron', 'code' => 'GS'],
            ['name' => 'Hajdu-Bihar', 'code' => 'HB'],
            ['name' => 'Heves', 'code' => 'HE'],
            ['name' => 'Jasz-Nagykun-Szolnok', 'code' => 'JN'],
            ['name' => 'Komarom-Esztergom', 'code' => 'KE'],
            ['name' => 'Nograd', 'code' => 'NO'],
            ['name' => 'Pest', 'code' => 'PE'],
            ['name' => 'Somogy', 'code' => 'SO'],
            ['name' => 'Szabolcs-Szatmar-Bereg', 'code' => 'SZ'],
            ['name' => 'Tolna', 'code' => 'TO'],
            ['name' => 'Vas', 'code' => 'VA'],
            ['name' => 'Veszprem', 'code' => 'VE'],
            ['name' => 'Zala', 'code' => 'ZA'],
        ];
    }
};
