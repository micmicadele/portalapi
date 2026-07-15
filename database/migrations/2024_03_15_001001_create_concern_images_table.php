<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::connection("system")->create('tbl_Concerns_convo_images', function (Blueprint $table) {
            $table->id("uid");
            $table->string("concernid");
            $table->string("img_src");
            $table->string("img_id");
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tbl_Concerns_convo_images');
    }
};
