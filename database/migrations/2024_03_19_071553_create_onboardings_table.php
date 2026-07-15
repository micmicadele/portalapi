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
        Schema::connection("system")->create('tbl_onboardings', function (Blueprint $table) {
            $table->string("empid");
            $table->string("home")->default(0);
            $table->string("application")->default(0);
            $table->string("admin")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tbl_onboardings');
    }
};
