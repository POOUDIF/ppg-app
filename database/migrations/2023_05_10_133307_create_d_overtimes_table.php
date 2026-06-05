<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDOvertimesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_overtimes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_submission');
            $table->unsignedBigInteger('id_overtime_type');
            $table->string('code', 20)->nullable();
            $table->text('purpose');
            $table->json('members');
            $table->json('date_range');
            $table->text('detail')->nullable();
            $table->timestamps();

            // foreign key
            $table->foreign('id_submission')->references('id')->on('t_employee_submissions')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_overtime_type')->references('id')->on('ref_overtime_types')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('d_overtimes');
    }
}
