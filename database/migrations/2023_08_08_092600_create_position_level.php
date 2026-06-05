<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePositionLevel extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('position_level', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_position');
            $table->unsignedBigInteger('id_supervisor')->nullable();
            $table->timestamps();


            // foreign key
            $table->foreign('id_position')->references('id')->on('ref_positions')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_supervisor')->references('id')->on('ref_positions')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('position_level');
    }
}
