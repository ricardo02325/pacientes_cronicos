<?php

namespace Tests\Feature;

use App\Models\Medico;
use App\Models\Paciente;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PacienteMultipleDiagnosticosTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_puede_registrar_paciente_con_varios_diagnosticos(): void
    {
        $now = now();
        foreach ([
            1 => 'Administrador',
            2 => 'Médico',
            3 => 'Paciente',
        ] as $id => $nombre) {
            DB::table('roles')->insertOrIgnore([
                'id' => $id,
                'nombre' => $nombre,
                'descripcion' => $nombre,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $admin = Usuario::create([
            'primer_nombre' => 'Admin',
            'apellido_paterno' => 'Pruebas',
            'apellido_materno' => '',
            'rol_id' => 1,
            'email' => 'admin_'.uniqid().'@example.com',
            'password' => Hash::make('password'),
            'estado' => 'Activo',
        ]);

        $medico = $this->crearMedico('Medicina Interna y Cardiología', 'cardio');
        $medico->especialidades()->createMany([
            ['especialidad' => 'Endocrinología'],
            ['especialidad' => 'Medicina Bariátrica'],
        ]);

        $response = $this->actingAs($admin)->post(route('pacientes.store'), [
            'primer_nombre' => 'Laura',
            'apellido_paterno' => 'Paciente',
            'apellido_materno' => 'Prueba',
            'email' => 'paciente_'.uniqid().'@example.com',
            'medico_ids' => [$medico->id],
            'medico_principal_id' => $medico->id,
            'fecha_nacimiento' => '1985-06-15',
            'telefono_emergencia' => '5551234567',
            'sexo' => 'Femenino',
            'estatura' => 1.65,
            'diagnosticos' => ['Hipertensión', 'Diabetes tipo 2', 'Obesidad'],
            'diagnostico_principal' => 'Diabetes tipo 2',
            'nivel_riesgo' => 'Bajo',
        ]);

        $response->assertRedirect(route('admin.pacientes'));

        $paciente = Paciente::whereHas('usuario', fn ($query) => $query->where('apellido_paterno', 'Paciente'))
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('Diabetes tipo 2', $paciente->diagnostico_principal);
        $this->assertEqualsCanonicalizing(
            ['Hipertensión', 'Diabetes tipo 2', 'Obesidad'],
            $paciente->diagnosticos()->pluck('diagnostico')->all()
        );
        $this->assertEqualsCanonicalizing(
            ['Hipertensión', 'Diabetes tipo 2', 'Obesidad'],
            $medico->fresh()->diagnosticosCompatibles()
        );
        $this->assertDatabaseHas('paciente_diagnosticos', [
            'paciente_id' => $paciente->id,
            'diagnostico' => 'Diabetes tipo 2',
            'es_principal' => true,
        ]);
    }

    private function crearMedico(string $especialidad, string $prefijo): Medico
    {
        $usuario = Usuario::create([
            'primer_nombre' => ucfirst($prefijo),
            'apellido_paterno' => 'Medico',
            'apellido_materno' => '',
            'rol_id' => 2,
            'email' => $prefijo.'_'.uniqid().'@example.com',
            'password' => Hash::make('password'),
            'estado' => 'Activo',
        ]);

        return Medico::create([
            'usuario_id' => $usuario->id,
            'cedula_profesional' => strtoupper($prefijo).uniqid(),
            'especialidad' => $especialidad,
            'telefono' => '5551234567',
            'turno' => 'Matutino',
        ]);
    }
}
