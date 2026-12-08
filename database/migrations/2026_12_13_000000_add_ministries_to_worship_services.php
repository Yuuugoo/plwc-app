<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('worship_services', function (Blueprint $table) {
            // [{ role, people }], e.g. { role: "Emcee", people: "Angeline" }
            $table->json('ministries')->nullable()->after('items');
            // [{ title, body, note }], e.g. Performances / Cleaners
            $table->json('ministry_blocks')->nullable()->after('ministries');
        });

        // Poster backgrounds uploaded by officers, for "Save as PNG".
        Schema::create('poster_backgrounds', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('path');
            $table->timestamps();
        });

        // Items move from { type, title, detail, link } to the church's own format:
        // { section: before|main, label, type: song|scripture|text, value, note, link }.
        $labels = ['song' => 'Praise', 'scripture' => 'Bible Reading', 'sermon' => 'Sermon', 'offering' => 'Offering'];
        DB::table('worship_services')->orderBy('id')->each(function ($row) use ($labels) {
            $items = array_map(function ($item) use ($labels) {
                if (isset($item['label'])) {
                    return $item;
                }
                $type = $item['type'] ?? 'other';
                $named = isset($labels[$type]);

                return [
                    'section' => 'main',
                    'label' => $named ? $labels[$type] : ($item['title'] ?? ''),
                    'type' => in_array($type, ['song', 'scripture'], true) ? $type : 'text',
                    'value' => $named ? ($item['title'] ?? null) : ($item['detail'] ?? null),
                    'note' => $named ? ($item['detail'] ?? null) : null,
                    'link' => $item['link'] ?? null,
                ];
            }, json_decode($row->items ?? '[]', true) ?: []);

            DB::table('worship_services')->where('id', $row->id)->update(['items' => json_encode($items)]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poster_backgrounds');
        Schema::table('worship_services', fn (Blueprint $t) => $t->dropColumn(['ministries', 'ministry_blocks']));
    }
};
