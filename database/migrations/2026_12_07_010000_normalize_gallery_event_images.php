<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Older gallery rows were saved with json_encode() on top of the model's
     * array cast, so event_images holds a JSON *string* containing JSON.
     * Rewrite every row as a plain JSON array of paths.
     */
    public function up(): void
    {
        DB::table('galleries')->orderBy('id')->each(function ($row) {
            $value = $row->event_images;
            for ($i = 0; $i < 3 && is_string($value); $i++) {
                $decoded = json_decode($value, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    break;
                }
                $value = $decoded;
            }

            $paths = is_array($value)
                ? array_values(array_filter($value, 'is_string'))
                : (is_string($value) && $value !== '' ? [$value] : []);

            DB::table('galleries')->where('id', $row->id)
                ->update(['event_images' => json_encode($paths, JSON_UNESCAPED_SLASHES)]);
        });
    }

    public function down(): void
    {
        // Data fix only; nothing to undo.
    }
};
