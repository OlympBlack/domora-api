<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rejection_reason_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind');
            $table->string('title');
            $table->text('description');
            $table->decimal('price', 15, 2);
            $table->string('city');
            $table->string('status')->default('pending');
            $table->string('availability')->default('available');
            $table->boolean('is_available_immediately')->default(true);
            $table->date('available_from')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('last_renewed_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'kind', 'price']);
            $table->index(['status', 'city']);
            $table->index(['status', 'published_at']);
            $table->index('user_id');
            $table->index('property_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
