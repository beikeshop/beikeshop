<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('continents', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64);
            $table->string('code', 16)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        DB::table('continents')->insert([
            ['name' => '非洲', 'code' => 'AF', 'sort_order' => 10, 'active' => true],
            ['name' => '南极洲', 'code' => 'AN', 'sort_order' => 20, 'active' => true],
            ['name' => '亚洲', 'code' => 'AS', 'sort_order' => 30, 'active' => true],
            ['name' => '欧洲', 'code' => 'EU', 'sort_order' => 40, 'active' => true],
            ['name' => '北美洲', 'code' => 'NA', 'sort_order' => 50, 'active' => true],
            ['name' => '大洋洲', 'code' => 'OA', 'sort_order' => 60, 'active' => true],
            ['name' => '南美洲', 'code' => 'SA', 'sort_order' => 70, 'active' => true],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('continents');
    }
};
