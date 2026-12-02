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
        Schema::create('contacts', function (Blueprint $table) {
            $table->bigIncrements('id')->from(1000);

            $table->string('lastname', 50)->nullable();
            $table->string('firstname', 20);
            $table->string('email', 50)->nullable()->index();
            $table->string('telephone', 15)->nullable();
            $table->string('descr', 500)->nullable();
            $table->json('services')->nullable();

            $table->timestamps();
            // Модель Contact использует SoftDeletes — колонка обязательна.
            $table->softDeletes();
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('contacts');
    }
};
