<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Garante unicidade do slug das filas no banco.
     */
    public function up(): void
    {
        // slugs vazios viram null (null pode repetir no índice único)
        DB::table('filas')->where('slug', '')->update(['slug' => null]);

        Schema::table('filas', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('filas', function (Blueprint $table) {
            $table->dropUnique(['slug']);
        });
    }
};
