<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Secretary's meeting minutes, reviewed by the president / VP.
        Schema::create('meeting_minutes', function (Blueprint $table) {
            $table->id();
            $table->date('meeting_date')->index();
            $table->string('title', 150);
            $table->string('location', 150)->nullable();
            $table->text('attendees')->nullable();
            $table->text('discussion')->nullable();
            $table->text('decisions')->nullable();
            $table->json('action_items')->nullable();
            $table->string('status', 20)->default('needs_review')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Treasurer's yearly budget, reviewed by the president / VP.
        Schema::create('budget_years', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('needs_review')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('budget_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_year_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10); // income | expense
            $table->string('category', 80)->nullable();
            $table->string('name', 120);
            $table->decimal('budgeted', 14, 2)->default(0);
            $table->json('actuals'); // 12 monthly amounts, January first
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_lines');
        Schema::dropIfExists('budget_years');
        Schema::dropIfExists('meeting_minutes');
    }
};
