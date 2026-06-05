<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRefBranchLocationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ref_branch_locations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_branch');
            $table->char('ip', 20)->nullable();
            $table->char('ipv6', 50)->nullable();
            $table->double('lat', 10, 8)->nullable();
            $table->double('lng', 11, 8)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_branch')->references('id')->on('m_branches')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ref_branch_locations');
    }
}
