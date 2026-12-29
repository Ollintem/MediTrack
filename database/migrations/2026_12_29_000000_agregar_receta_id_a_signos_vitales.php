<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Signos vitales tomados al emitir una receta sin consulta. Al borrar la receta se conservan en el historial del paciente. */
    public function up(): void
    {
        if (!Schema::hasColumn('signos_vitales', 'receta_id')) {
            Schema::table('signos_vitales', function (Blueprint $table) {
                $table->foreignId('receta_id')->nullable()->after('consulta_id')
                      ->constrained('recetas')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('signos_vitales', 'receta_id')) {
            Schema::table('signos_vitales', function (Blueprint $table) {
                $table->dropConstrainedForeignId('receta_id');
            });
        }
    }
};
