<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('property_type');
            $table->string('address');
            $table->string('city');
            $table->string('neighborhood')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('surface', 10, 2);
            $table->unsignedSmallInteger('rooms')->default(1);
            $table->unsignedSmallInteger('bedrooms')->default(0);
            $table->unsignedSmallInteger('bathrooms')->default(0);
            $table->unsignedSmallInteger('floor')->nullable();
            $table->unsignedSmallInteger('year_built')->nullable();
            $table->json('features')->nullable();
            $table->text('description')->nullable();
            $table->string('certification_status')->default('none');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['city', 'property_type']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
