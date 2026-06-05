<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDPermitTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_permits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_submission');
            $table->unsignedBigInteger('id_permit_type');
            $table->string('code', 20)->nullable();
            $table->date('from')->nullable();
            $table->date('until')->nullable();
            $table->text('reason');
            $table->time('time_in')->nullable();
            $table->time('time_out')->nullable();
            $table->enum('hrd_status', ['edit', 'submit', 'approve', 'revisi'])->default('edit');
            $table->text('message')->nullable();
            $table->boolean('is_cut_leave')->default(false);
            $table->integer('use_cut_leave')->nullable();
            $table->integer('use_unpaid_leave')->nullable();
            $table->timestamps();

            // foreign key
            $table->foreign('id_submission')->references('id')->on('t_employee_submissions')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_permit_type')->references('id')->on('ref_permit_type')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('d_permits');
    }
}
