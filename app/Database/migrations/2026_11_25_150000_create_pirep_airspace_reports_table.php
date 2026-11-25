<?php

use App\Contracts\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Informe automatico de incursion de espacio aereo por PIREP.
 *
 * Se genera cuando un PIREP llega a revision por invadir un area restringida o
 * prohibida. Guarda la evidencia calculada (area, entrada/salida, altitud,
 * muestras dentro), el mapa renderizado y el resumen de la IA. Piloto y revisor
 * lo ven en la ficha del PIREP: es la base para aceptar, rechazar o tomar medidas.
 *
 * One row per PIREP (`unique`), so regenerating replaces instead of duplicating.
 */
return new class() extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pirep_airspace_reports')) {
            Schema::create('pirep_airspace_reports', function (Blueprint $table) {
                $table->bigIncrements('id');

                $table->string('pirep_id', 36)->unique();

                $table->string('area', 191);
                $table->string('area_type', 50)->nullable();
                $table->string('limits', 100)->nullable();
                $table->unsignedInteger('ceiling_ft')->nullable();

                $table->timestamp('entry_at')->nullable();
                $table->timestamp('exit_at')->nullable();
                $table->unsignedInteger('seconds_inside')->default(0);
                $table->unsignedInteger('samples_inside')->default(0);
                $table->unsignedInteger('min_alt_ft')->nullable();
                $table->unsignedInteger('max_alt_ft')->nullable();
                $table->boolean('below_ceiling')->default(false);

                $table->string('image_path', 255)->nullable();

                $table->string('ai_model', 50)->nullable();
                $table->string('ai_verdict', 191)->nullable();
                $table->text('ai_summary')->nullable();
                $table->json('ai_points')->nullable();
                $table->json('facts')->nullable();

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pirep_airspace_reports');
    }
};
