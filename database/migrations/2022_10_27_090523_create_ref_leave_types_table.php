<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRefLeaveTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ref_leave_types', function (Blueprint $table) {
            $table->id();
            $table->char('name', 255);
            $table->char('alias', 5);
            // maksimum kuota yang dapat digunakan 
            // ex: untuk cuti melahirkan dapat cuti 3 kali selama bekerja
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ref_leave_types');
    }
}
