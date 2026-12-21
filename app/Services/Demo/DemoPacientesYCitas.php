<?php

namespace App\Services\Demo;

use App\Models\Cita;
use App\Models\Disponibilidad;
use App\Models\Evento;
use App\Models\Historia;
use App\Models\Paciente;
use App\Models\PeriodoVacaciones;
use App\Services\CitaBloqueoService;
use App\Services\CitaService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Pacientes, disponibilidad, vacaciones, citas y historias clínicas de la
 * instalación de demostración.
 */
class DemoPacientesYCitas
{
    private const NOMBRES = ['Valentina', 'Santiago', 'Mariana', 'Camila', 'Andrés Felipe', 'Laura', 'Sebastián', 'Isabella', 'Daniel', 'Sara', 'Tomás', 'Gabriela', 'Nicolás', 'Valeria', 'Juliana', 'Esteban', 'Manuela', 'Felipe', 'Daniela', 'Juan Pablo', 'Natalia', 'Alejandro', 'Paula', 'Simón', 'Antonia'];
    private const APELLIDOS = ['Gómez', 'Restrepo', 'Ochoa', 'Arango', 'Zapata', 'Mejía', 'Cardona', 'Vélez', 'Montoya', 'Muñoz', 'Londoño', 'Henao', 'Correa', 'Giraldo', 'Toro'];
    private const BARRIOS = ['El Poblado', 'Laureles', 'Belén', 'Envigado', 'Sabaneta', 'Itagüí', 'La América', 'Robledo'];

    public function __construct(private CitaService $citas, private CitaBloqueoService $bloqueo)
    {
    }

    public function sembrarPacientes(): Collection
    {
        $generos = array_keys(\App\Models\Paciente::GENEROS);
        $pacientes = collect();

        for ($i = 1; $i <= 20; $i++) {
            $nombre = self::NOMBRES[($i - 1) % count(self::NOMBRES)];
            $apellido = self::APELLIDOS[($i - 1) % count(self::APELLIDOS)];
            $telefono = '57' . sprintf('30000%05d', $i);

            $pacientes->push(Paciente::create([
                'nombre' => $nombre,
                'apellidos' => $apellido,
                'telefono' => $telefono,
                'email' => strtolower(str_replace(' ', '.', \Illuminate\Support\Str::ascii($nombre))) . '.' . strtolower(\Illuminate\Support\Str::ascii($apellido)) . $i . '@example.com',
                'fecha_nacimiento' => now()->subYears(random_int(19, 65))->subDays(random_int(0, 364))->format('Y-m-d'),
                'genero' => $generos[array_rand($generos)],
                'direccion' => 'Calle ' . random_int(10, 90) . ' # ' . random_int(10, 90) . '-' . random_int(10, 99) . ', ' . self::BARRIOS[array_rand(self::BARRIOS)] . ', Medellín',
                'motivo_inicial' => 'Consulta inicial por manejo de ansiedad y estrés.',
                'origen' => $i % 3 === 0 ? 'publica' : 'manual',
                'es_demo' => true,
            ]));
        }

        return $pacientes;
    }

    public function sembrarDisponibilidadYVacaciones(): void
    {
        Disponibilidad::query()->delete();

        $duracionPresencial = 50;
        $duracionOnline = 50;
        $descanso = 10;

        foreach ([1, 2, 3, 4, 5] as $dia) {
            foreach (['presencial', 'online'] as $modalidad) {
                $duracion = $modalidad === 'presencial' ? $duracionPresencial : $duracionOnline;
                foreach ($this->citas->generarSlots('08:00', '12:00', $duracion, $descanso) as $slot) {
                    Disponibilidad::create([
                        'modalidad' => $modalidad, 'dia_semana' => $dia,
                        'hora_inicio' => $slot['inicio'] . ':00', 'hora_fin' => $slot['fin'] . ':00',
                        'activa' => true,
                    ]);
                }
                foreach ($this->citas->generarSlots('14:00', '18:00', $duracion, $descanso) as $slot) {
                    Disponibilidad::create([
                        'modalidad' => $modalidad, 'dia_semana' => $dia,
                        'hora_inicio' => $slot['inicio'] . ':00', 'hora_fin' => $slot['fin'] . ':00',
                        'activa' => true,
                    ]);
                }
            }
        }

        PeriodoVacaciones::create([
            'fecha_inicio' => now()->addDays(28)->format('Y-m-d'),
            'fecha_fin' => now()->addDays(35)->format('Y-m-d'),
            'es_demo' => true,
        ]);
    }

    public function sembrarCitasYReprogramacion(Collection $pacientes): Collection
    {
        $citas = collect();
        $total = $pacientes->count();
        $horas = [9, 10, 11, 15, 16, 17];
        $i = 0;

        // Citas pasadas: realizadas (pagadas) y algunas no asistió, repartidas
        // mes a mes en los últimos 12 meses para que ningún mes quede vacío.
        $mes = now()->copy()->subMonths(11)->startOfMonth();
        $limiteMes = now()->copy()->startOfMonth();
        while ($mes->lte($limiteMes)) {
            $finMes = $mes->isSameMonth(now()) ? now()->day : $mes->copy()->endOfMonth()->day;
            $porMes = random_int(3, 5);

            for ($j = 0; $j < $porMes; $j++, $i++) {
                $paciente = $pacientes[$i % $total];
                $fecha = $mes->copy()->day(random_int(1, max($finMes, 1)))->setTime($horas[$i % count($horas)], 0);
                $modalidad = $i % 2 === 0 ? 'presencial' : 'online';
                $estado = $i % 10 === 9 ? 'no_asistio' : 'realizada';
                $monto = $modalidad === 'presencial' ? 120000 : 100000;

                $citas->push(Cita::create([
                    'paciente_id' => $paciente->id,
                    'nombre_provisional' => $paciente->nombre_completo,
                    'telefono_provisional' => $paciente->telefono,
                    'modalidad' => $modalidad,
                    'fecha_inicio' => $fecha,
                    'fecha_fin' => $fecha->copy()->addMinutes(50),
                    'motivo' => 'Sesión de seguimiento.',
                    'estado' => $estado,
                    'pagado' => $estado === 'realizada',
                    'monto' => $estado === 'realizada' ? $monto : null,
                    'pagado_at' => $estado === 'realizada' ? $fecha->copy()->addHours(2) : null,
                    'origen' => $paciente->origen,
                    'es_demo' => true,
                ]));
            }

            $mes->addMonth();
        }

        // Citas futuras: confirmadas y pendientes.
        for ($i = 0; $i < 14; $i++) {
            $paciente = $pacientes[$i % $total];
            $diasAdelante = random_int(1, 25);
            $fecha = now()->addDays($diasAdelante)->setTime($horas[$i % count($horas)], 0);
            $modalidad = $i % 2 === 0 ? 'presencial' : 'online';
            $estado = $i % 3 === 0 ? 'pendiente' : 'confirmada';

            $citas->push(Cita::create([
                'paciente_id' => $paciente->id,
                'nombre_provisional' => $paciente->nombre_completo,
                'telefono_provisional' => $paciente->telefono,
                'modalidad' => $modalidad,
                'fecha_inicio' => $fecha,
                'fecha_fin' => $fecha->copy()->addMinutes(50),
                'motivo' => 'Sesión de seguimiento.',
                'estado' => $estado,
                'origen' => $paciente->origen,
                'es_demo' => true,
            ]));
        }

        $this->sembrarReprogramacion($pacientes->first());

        return $citas;
    }

    private function sembrarReprogramacion(Paciente $paciente): void
    {
        $inicio = now()->addDays(5)->setTime(9, 0);
        $fin = $inicio->copy()->addMinutes(50);

        $cita = Cita::create([
            'paciente_id' => $paciente->id,
            'nombre_provisional' => $paciente->nombre_completo,
            'telefono_provisional' => $paciente->telefono,
            'modalidad' => 'presencial',
            'fecha_inicio' => $inicio,
            'fecha_fin' => $fin,
            'motivo' => 'Sesión de seguimiento.',
            'estado' => 'confirmada',
            'origen' => 'manual',
            'es_demo' => true,
        ]);

        $evento = Evento::create([
            'titulo' => 'Cierre temporal del consultorio',
            'descripcion' => 'Mantenimiento del consultorio, ejemplo de evento que bloquea disponibilidad.',
            'color' => '#9b59b6',
            'fecha_inicio' => $inicio->copy()->startOfDay(),
            'fecha_fin' => $inicio->copy()->endOfDay(),
            'all_day' => true,
            'bloquea_disponibilidad' => true,
            'es_demo' => true,
        ]);

        $this->bloqueo->marcarParaReprogramar(collect([$cita]), 'evento', $evento->id);

        Evento::create([
            'titulo' => 'Supervisión clínica',
            'descripcion' => 'Ejemplo de evento de calendario que no bloquea disponibilidad.',
            'color' => '#2980b9',
            'fecha_inicio' => now()->addDays(3)->setTime(13, 0),
            'fecha_fin' => now()->addDays(3)->setTime(14, 0),
            'all_day' => false,
            'bloquea_disponibilidad' => false,
            'es_demo' => true,
        ]);
    }

    public function sembrarHistorias(Collection $pacientes): void
    {
        foreach ($pacientes as $index => $paciente) {
            if ($index % 2 === 1) {
                continue;
            }

            $sesiones = random_int(1, 3);
            for ($s = 0; $s < $sesiones; $s++) {
                Historia::create([
                    'paciente_id' => $paciente->id,
                    'fecha_sesion' => now()->subDays(random_int(10, 300))->format('Y-m-d'),
                    'titulo' => 'Sesión de seguimiento',
                    'contenido' => '<p>Se realizó seguimiento del proceso terapéutico. El paciente muestra una evolución favorable en el manejo de las herramientas trabajadas en sesiones anteriores.</p><p><strong>Tareas asignadas:</strong> ejercicios de respiración y registro de pensamientos automáticos.</p>',
                    'es_demo' => true,
                ]);
            }
        }
    }
}
