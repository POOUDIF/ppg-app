<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDSubAgendaCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_sub_agenda_comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_sub_agenda');
            $table->unsignedBigInteger('id_employee');
            $table->text('body');
            $table->timestamps();

            $table->foreign('id_sub_agenda')->references('id')->on('d_emp_sub_agendas')->onDelete('cascade')->onUpdate('cascade');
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
        Schema::dropIfExists('d_sub_agenda_comments');
    }
}
