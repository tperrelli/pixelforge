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
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('generation_id')->nullable()->constrained()->nullOnDelete();
            
            $table->string('type'); // credit, debit
            $table->string('description');
            
            // Amount in nano-dollars
            $table->bigInteger('amount_nano'); 
            
            $table->timestamps();
            
            $table->index(['user_id', 'created_at']);
        });

        // Add balance to users for quick lookup
        Schema::table('users', function (Blueprint $table) {
            $table->bigInteger('balance_nano')->default(0)->after('password');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
        
        if (Schema::hasColumn('users', 'balance_nano')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('balance_nano');
            });
        }
    }
};
