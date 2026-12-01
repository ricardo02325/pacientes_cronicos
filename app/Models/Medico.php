<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Medico extends Model
{
    public const DIAGNOSTICOS = [
        'Hipertensión',
        'Diabetes tipo 2',
        'Obesidad',
    ];

    public const ESPECIALIDADES = [
        'Cardiología',
        'Endocrinología',
        'Medicina Bariátrica',
    ];

    protected $table = 'medicos';

    protected $fillable = [
        'usuario_id',
        'cedula_profesional',
        'especialidad',
        'telefono',
        'consultorio',
        'turno',
        'observaciones',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function pacientes(): BelongsToMany
    {
        return $this->belongsToMany(Paciente::class, 'medico_paciente')
            ->withPivot('es_principal')
            ->withTimestamps();
    }

    public function especialidades(): HasMany
    {
        return $this->hasMany(MedicoEspecialidad::class, 'medico_id');
    }

    public static function diagnosticosParaEspecialidad(?string $especialidad): array
    {
        $especialidadNormalizada = Str::ascii(Str::lower($especialidad ?? ''));
        $diagnosticos = [];

        if (Str::contains($especialidadNormalizada, 'cardiologia')) {
            $diagnosticos[] = 'Hipertensión';
        }
        if (Str::contains($especialidadNormalizada, 'endocrinologia')) {
            $diagnosticos[] = 'Diabetes tipo 2';
        }
        if (Str::contains($especialidadNormalizada, 'bariatr')) {
            $diagnosticos[] = 'Obesidad';
        }

        return $diagnosticos;
    }

    public function diagnosticosCompatibles(): array
    {
        $especialidades = collect([$this->especialidad])
            ->merge($this->especialidades->pluck('especialidad'))
            ->filter()
            ->implode(', ');

        return self::diagnosticosParaEspecialidad($especialidades);
    }

    public function getEspecialidadesCompletasAttribute(): string
    {
        $especialidadActual = $this->especialidad ?? '';
        $especialidadNormalizada = Str::ascii(Str::lower($especialidadActual));
        $adicionales = $this->especialidades
            ->pluck('especialidad')
            ->reject(fn (string $especialidad) => Str::contains(
                $especialidadNormalizada,
                Str::ascii(Str::lower($especialidad))
            ))
            ->all();

        return implode(', ', array_filter(array_merge([$especialidadActual], $adicionales)));
    }

    public static function especialidadesParaDiagnostico(?string $diagnostico): array
    {
        return array_values(array_filter(
            self::ESPECIALIDADES,
            fn (string $especialidad) => in_array(
                $diagnostico,
                self::diagnosticosParaEspecialidad($especialidad),
                true
            )
        ));
    }

    public function getNombreCompletoAttribute(): string
    {
        return $this->usuario ? $this->usuario->nombre_completo : 'Dr(a). Sin Asignar';
    }

    public function getEmailAttribute(): string
    {
        return $this->usuario ? $this->usuario->email : '';
    }

    public function getEstadoAttribute(): string
    {
        return $this->usuario ? $this->usuario->estado : 'Activo';
    }
}
