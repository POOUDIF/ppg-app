<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTokenAndIsUsedInEmpDevice extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_employee_devices', function (Blueprint $table) {
            $table->string('fingerprint_id', 100)->nullable()->default(null)->change();
            $table->text('device_name')->nullable()->change();
            $table->string('token', 12)->after('id_employee')->nullable();
            $table->boolean('is_used')->after('device_name')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_employee_devices', function (Blueprint $table) {
            $table->string('fingerprint_id', 50)->change();
            $table->text('device_name')->change();
            $table->dropColumn('token');
            $table->dropColumn('is_used');
        });
    }
}
