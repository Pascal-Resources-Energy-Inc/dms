<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProvinceCoverageToPdAwards extends Migration
{
    public function up()
    {
        Schema::table('provincial_distributor_areas', function (Blueprint $table) {
            $table->string('region_code', 20)->nullable();
            $table->string('region')->nullable();
            $table->string('province_code', 20)->nullable();
            $table->string('province')->nullable();
        });
    }

    public function down()
    {
        Schema::table('provincial_distributor_areas', function (Blueprint $table) {
            $table->dropColumn(['region_code', 'region', 'province_code', 'province']);
        });
    }
}
