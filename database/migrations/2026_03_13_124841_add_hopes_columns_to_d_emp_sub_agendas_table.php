<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddHopesColumnsToDEmpSubAgendasTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_emp_sub_agendas', function (Blueprint $table) {
            $table->string('ppk')->nullable()->after('file_out');
            $table->string('cix_no')->nullable()->after('ppk');
            $table->string('main_cd')->nullable()->default('10')->after('cix_no');
            $table->string('sub_cd')->nullable()->after('main_cd');
            $table->string('hopes_sync_status')->nullable()->after('sub_cd');
            $table->text('hopes_response')->nullable()->after('hopes_sync_status');
            $table->timestamp('hopes_synced_at')->nullable()->after('hopes_response');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_emp_sub_agendas', function (Blueprint $table) {
            $table->dropColumn([
                'ppk', 'cix_no', 'main_cd', 'sub_cd',
                'hopes_sync_status', 'hopes_response', 'hopes_synced_at',
            ]);
        });
    }
}
