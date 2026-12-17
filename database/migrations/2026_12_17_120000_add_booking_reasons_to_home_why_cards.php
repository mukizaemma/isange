<?php

use App\Models\PageHeader;
use App\Support\PageContentDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Saved admin lists now replace the defaults instead of being topped up by them,
 * so add the new "why stay" cards to a home page that already saved its own four.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('page_headers')) {
            return;
        }

        $home = PageHeader::query()->where('page_key', 'home')->first();
        $sections = is_array($home?->sections_json) ? $home->sections_json : null;
        $saved = $sections['why_cards'] ?? null;
        if (! is_array($saved) || count($saved) > 4) {
            return;
        }

        $savedTitles = array_map(static fn ($card) => mb_strtolower(trim((string) ($card['title'] ?? ''))), $saved);
        $extra = array_filter(
            array_slice(PageContentDefaults::sections('home')['why_cards'] ?? [], 4),
            static fn (array $card) => ! in_array(mb_strtolower($card['title']), $savedTitles, true)
        );

        $sections['why_cards'] = array_values(array_merge($saved, $extra));
        $home->sections_json = $sections;
        $home->save();
    }

    public function down(): void
    {
        // Content edit only; admins can remove cards in Website content.
    }
};
