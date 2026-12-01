<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medico_especialidades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medico_id')
                ->constrained('medicos')
                ->cascadeOnDelete();
            $table->string('especialidad', 100);
            $table->timestamps();

            $table->unique(['medico_id', 'especialidad']);
        });

        $especialidades = ['Cardiología', 'Endocrinología', 'Medicina Bariátrica'];
        DB::table('medicos')
            ->orderBy('id')
            ->chunkById(500, function ($medicos) use ($especialidades) {
                $rows = [];
                $now = now();

                foreach ($medicos as $medico) {
                    $especialidadActual = Str::ascii(Str::lower($medico->especialidad));

                    foreach ($especialidades as $especialidad) {
                        if (Str::contains($especialidadActual, Str::ascii(Str::lower($especialidad)))) {
                            $rows[] = [
                                'medico_id' => $medico->id,
                                'especialidad' => $especialidad,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }
                }

                if ($rows !== []) {
                    DB::table('medico_especialidades')->insertOrIgnore($rows);
                }
            });

        $medicoIds = DB::table('usuarios')
            ->join('medicos', 'medicos.usuario_id', '=', 'usuarios.id')
            ->where('usuarios.primer_nombre', 'Carlos')
            ->where('usuarios.segundo_nombre', 'Eduardo')
            ->where('usuarios.apellido_paterno', 'Hernández')
            ->where('usuarios.apellido_materno', 'Torres')
            ->pluck('medicos.id');

        if ($medicoIds->isNotEmpty()) {
            $now = now();
            $rows = [];
            foreach ($medicoIds as $medicoId) {
                foreach (['Endocrinología', 'Medicina Bariátrica'] as $especialidad) {
                    $rows[] = [
                        'medico_id' => $medicoId,
                        'especialidad' => $especialidad,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            DB::table('medico_especialidades')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medico_especialidades');
    }
};
