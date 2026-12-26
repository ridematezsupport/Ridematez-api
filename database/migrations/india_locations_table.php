<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('india_locations_table', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('name', 255);
            $table->string('state_name', 100)->index();
            $table->string('district_name', 120)->nullable()->default('');
            $table->string('location_type', 40)->index();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedBigInteger('osm_id');
            $table->string('osm_type', 15);

            $table->index(['state_name', 'location_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('india_locations_table');
    }
};
