<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presences', function (Blueprint $table) {
            if (!Schema::hasColumn('presences', 'catatan_masuk')) {
                $table->string('catatan_masuk')->nullable()->default('-');
            }
            if (!Schema::hasColumn('presences', 'catatan_pulang')) {
                $table->string('catatan_pulang')->nullable()->default('-');
            }
        });
    }

    public function down(): void
    {
        Schema::table('presences', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('presences', 'catatan_masuk')) {
                $columns[] = 'catatan_masuk';
            }
            if (Schema::hasColumn('presences', 'catatan_pulang')) {
                $columns[] = 'catatan_pulang';
            }
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
