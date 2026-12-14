<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wilayas', function (Blueprint $table) {
            $table->char('code', 2)->primary();
            $this->addNames($table);
        });

        Schema::create('dairas', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->char('wilaya_code', 2);
            $this->addNames($table);
            $table->foreign('wilaya_code')->references('code')->on('wilayas');
        });

        Schema::create('communes', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->char('wilaya_code', 2);
            $table->unsignedInteger('daira_id');
            $this->addNames($table);
            $table->foreign('wilaya_code')->references('code')->on('wilayas');
            $table->foreign('daira_id')->references('id')->on('dairas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communes');
        Schema::dropIfExists('dairas');
        Schema::dropIfExists('wilayas');
    }

    private function addNames(Blueprint $table): void
    {
        $table->string('name_fr', 100);
        $table->string('name_en', 100);
        $table->string('name_ar', 100);
    }
};
