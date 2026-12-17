<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_guests')->nullable()->after('maxChildren');
        });

        // Start existing rooms from their adult + child limits, where those were set.
        DB::table('rooms')->select(['id', 'maxAdults', 'maxChildren'])->orderBy('id')->each(function ($room) {
            $total = max(0, (int) $room->maxAdults) + max(0, (int) $room->maxChildren);
            if ($total > 0) {
                DB::table('rooms')->where('id', $room->id)->update(['max_guests' => $total]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn('max_guests');
        });
    }
};
