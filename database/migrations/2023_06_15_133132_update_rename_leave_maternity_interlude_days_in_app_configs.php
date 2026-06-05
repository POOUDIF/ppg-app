<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateRenameLeaveMaternityInterludeDaysInAppConfigs extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('app_configs', function (Blueprint $table) {
            $table->renameColumn('leave_maternity_interlude_days', 'outside_dependent_leave_interlude_months');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('app_configs', function (Blueprint $table) {
            $table->renameColumn('outside_dependent_leave_interlude_months', 'leave_maternity_interlude_days');
        });
    }
}
