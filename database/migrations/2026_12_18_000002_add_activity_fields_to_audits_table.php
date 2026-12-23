<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddActivityFieldsToAuditsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('audits')) {
            require_once __DIR__.'/2026_06_03_000001_create_audits_table.php';
            (new CreateAuditsTable)->up();
        }
        if (Schema::hasColumn('audits', 'actor_name')) return;

        Schema::table('audits', function (Blueprint $table) {
            $table->string('actor_name')->nullable();
            $table->string('actor_role', 100)->nullable();
            $table->string('module_key', 100)->nullable();
            $table->string('module_name')->nullable();
            $table->string('route_name')->nullable();
            $table->string('http_method', 10)->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->index(['created_at', 'id'], 'audits_activity_date');
            $table->index(['event', 'created_at'], 'audits_activity_event');
            $table->index(['module_key', 'created_at'], 'audits_activity_module');
            $table->index(['user_id', 'created_at'], 'audits_activity_user');
        });
    }

    public function down()
    {
        if (!Schema::hasColumn('audits', 'actor_name')) return;
        Schema::table('audits', function (Blueprint $table) {
            foreach (['date', 'event', 'module', 'user'] as $index) $table->dropIndex('audits_activity_'.$index);
            $table->dropColumn(['actor_name', 'actor_role', 'module_key', 'module_name', 'route_name', 'http_method', 'response_status']);
        });
    }
}
