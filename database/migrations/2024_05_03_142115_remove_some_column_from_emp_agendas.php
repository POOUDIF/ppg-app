<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveSomeColumnFromEmpAgendas extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_employee_agendas', function (Blueprint $table) {
            $table->dropColumn('title');
            $table->dropColumn('description');
            $table->dropColumn('time_in');
            $table->dropColumn('time_out');
            $table->dropColumn('lat_in');
            $table->dropColumn('lng_in');
            $table->dropColumn('lat_out');
            $table->dropColumn('lng_out');
            $table->dropColumn('file_in');
            $table->dropColumn('file_out');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_employee_agendas', function (Blueprint $table) {
            $table->string('title');
            $table->string('description');
            $table->string('time_in');
            $table->string('time_out');
            $table->string('lat_in');
            $table->string('lng_in');
            $table->string('lat_out');
            $table->string('lng_out');
            $table->string('file_in');
            $table->string('file_out');
        });
    }
}
