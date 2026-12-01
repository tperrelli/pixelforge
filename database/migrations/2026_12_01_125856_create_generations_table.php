<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('generations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('external_id')->nullable()->unique();
            $table->string('prompt', 4000);
            $table->string('size');
            $table->string('quality');
            $table->json('reference_images')->nullable();
            $table->string('status'); // queued, processing, succeeded, failed
            
            // Financials in nano-dollars (1 USD = 1,000,000,000)
            $table->unsignedBigInteger('estimated_cost_nano')->default(0);
            $table->unsignedBigInteger('actual_cost_nano')->default(0);
            $table->unsignedBigInteger('provider_cost_nano')->default(0);
            
            $table->text('image_url')->nullable();
            $table->timestamp('image_url_expires_at')->nullable();
            $table->text('error_message')->nullable();
            
            $table->timestamps();
            
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('generations');
    }
};
