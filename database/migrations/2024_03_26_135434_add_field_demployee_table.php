<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFieldDemployeeTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_employee', function (Blueprint $table) {
            $table->string('no_ktp', 30)->after('date_of_birth')->nullable();
            $table->string('no_npwp', 30)->after('no_ktp')->nullable();
            $table->string('no_bpjs', 30)->after('no_npwp')->nullable();
            $table->string('no_rek', 30)->after('no_bpjs')->nullable();
            $table->string('no_kpj', 30)->after('no_rek')->nullable();
            $table->enum('ptkp_status', ['tk0', 'tk0', 'tk0', 'k0', 'k1', 'k2', 'k3'])->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_employee', function (Blueprint $table) {
            $table->dropColumn('no_ktp');
            $table->dropColumn('no_npwp');
            $table->dropColumn('no_bpjs');
            $table->dropColumn('no_rek');
            $table->dropColumn('no_kpj');
            $table->dropColumn('ptkp_status');
        });
    }
}
