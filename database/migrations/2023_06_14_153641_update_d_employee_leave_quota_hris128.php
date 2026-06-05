<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdateDEmployeeLeaveQuotaHris128 extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement('SET sql_mode = ""');

        Schema::table('d_employee_leave_quotas', function (Blueprint $table) {
            $table->boolean('is_special')->after('expired_date')->default(false);
            $table->dateTime('claim_at')->after('is_special')->nullable();
            $table->boolean('is_alternate')->after('claim_at')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement('SET sql_mode = ""');
        Schema::table('d_employee_leave_quotas', function (Blueprint $table) {
            $table->dropColumn('is_special');
            $table->dropColumn('claim_at');
        });
    }
}
