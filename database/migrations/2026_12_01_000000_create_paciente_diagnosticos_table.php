<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paciente_diagnosticos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paciente_id')
                ->constrained('pacientes')
                ->cascadeOnDelete();
            $table->string('diagnostico', 255);
            $table->boolean('es_principal')->default(false);
            $table->timestamps();

            $table->unique(['paciente_id', 'diagnostico']);
        });

        DB::table('pacientes')
            ->whereNotNull('diagnostico_principal')
            ->orderBy('id')
            ->chunkById(500, function ($pacientes) {
                $now = now();
                DB::table('paciente_diagnosticos')->insert(
                    $pacientes->map(fn ($paciente) => [
                        'paciente_id' => $paciente->id,
                        'diagnostico' => $paciente->diagnostico_principal,
                        'es_principal' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all()
                );
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('paciente_diagnosticos');
    }
};
