<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNatureOfBusinessToDistributorAreas extends Migration
{
    public function up()
    {
        foreach (['ad_areas', 'provincial_distributor_areas'] as $name) {
            if (Schema::hasTable($name) && !Schema::hasColumn($name, 'nature_of_business')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->string('nature_of_business')->nullable();
                });
            }
        }
    }

    public function down()
    {
        foreach (['ad_areas', 'provincial_distributor_areas'] as $name) {
            if (Schema::hasTable($name) && Schema::hasColumn($name, 'nature_of_business')) {
                Schema::table($name, function (Blueprint $table) { $table->dropColumn('nature_of_business'); });
            }
        }
    }
}
