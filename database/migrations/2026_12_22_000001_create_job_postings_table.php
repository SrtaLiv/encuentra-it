<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_postings', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->string('external_id');
            $table->string('title');
            $table->string('company')->nullable();
            $table->string('url', 500);
            $table->string('location')->nullable();
            $table->boolean('is_remote')->default(false);
            $table->timestamp('published_at')->index();
            $table->timestamps();
            $table->unique(['source', 'external_id']);
        });

        Schema::create('career_job_posting', function (Blueprint $table) {
            $table->foreignId('career_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_posting_id')->constrained()->cascadeOnDelete();
            $table->primary(['career_id', 'job_posting_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('career_job_posting');
        Schema::dropIfExists('job_postings');
    }
};
