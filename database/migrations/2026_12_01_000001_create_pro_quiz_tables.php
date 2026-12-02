<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_results', function (Blueprint $table) {
            $table->string('mode')->default('quick')->after('user_id');
            $table->string('niche')->nullable()->after('scores');
            $table->text('explanation')->nullable()->after('niche');
        });

        Schema::create('pro_quiz_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('base_result_id')->nullable()->constrained('quiz_results')->nullOnDelete();
            $table->foreignId('quiz_result_id')->nullable()->constrained()->nullOnDelete();
            $table->json('turns');
            $table->json('assessment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pro_quiz_sessions');

        Schema::table('quiz_results', function (Blueprint $table) {
            $table->dropColumn(['mode', 'niche', 'explanation']);
        });
    }
};
