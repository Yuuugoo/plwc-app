<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Accounts are created as "pending" and must be approved by a leader
     * before they can sign in.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->index()->after('password');
            $table->text('request_note')->nullable()->after('status');
            $table->timestamp('approved_at')->nullable()->after('request_note');
            $table->foreignId('approved_by')->nullable()->after('approved_at')
                ->constrained('users')->nullOnDelete();
        });

        // Accounts that already exist keep working.
        DB::table('users')->update(['status' => 'approved', 'approved_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['status', 'request_note', 'approved_at']);
        });
    }
};
