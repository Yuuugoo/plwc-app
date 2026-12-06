<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Optional cover photo for events shown on the public site.
        Schema::table('events', function (Blueprint $table) {
            $table->string('image')->nullable()->after('location');
        });

        // Editable page text (key → value), e.g. the history page intro.
        Schema::create('site_settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Church history timeline.
        Schema::create('history_milestones', function (Blueprint $table) {
            $table->id();
            $table->string('period', 50);
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->json('details')->nullable(); // [{ year, text }]
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        // Church history photo gallery, grouped by era.
        Schema::create('history_photo_groups', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('history_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('history_photo_group_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('caption', 200)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('history_photos');
        Schema::dropIfExists('history_photo_groups');
        Schema::dropIfExists('history_milestones');
        Schema::dropIfExists('site_settings');
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('image'));
    }
};
