<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDEmployeeAgendasTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_employee_agendas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->date('agenda_date');
            $table->text('title');
            $table->text('description');
            $table->dateTime('time_in')->nullable();
            $table->dateTime('time_out')->nullable();
            $table->double('lat_in', 10, 8)->nullable();
            $table->double('lng_in', 11, 8)->nullable();
            $table->double('lat_out', 10, 8)->nullable();
            $table->double('lng_out', 11, 8)->nullable();
            $table->mediumText('file_in')->nullable();
            $table->mediumText('file_out')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('id_employee')->references('id')->on('m_employees')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('d_employee_agendas');
    }
}
