<?php

namespace App\Http\Controllers;

use App\Models\Convenio;
use App\Models\Paciente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ConvenioController extends Controller
{
    public function index()
    {
        $convenios = Convenio::with([
            'pacientes' => function ($query) {
                $query->select(
                    'pacientes.id',
                    'pacientes.codigo_paciente',
                    'pacientes.nombres',
                    'pacientes.apellidos',
                    'pacientes.rut',
                    'pacientes.activo'
                );
            },
        ])
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get();

        $pacientes = Paciente::query()
            ->where('activo', true)
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get([
                'id',
                'codigo_paciente',
                'nombres',
                'apellidos',
                'rut',
            ]);

        return Inertia::render('Convenios/Index', [
            'convenios' => $convenios,
            'pacientes' => $pacientes,
        ]);
    }

    private function validar(
        Request $request,
        ?Convenio $convenio = null
    ): array {
        $nombreUnico = Rule::unique(
            'convenios',
            'nombre'
        )->where(function ($query) use ($request) {
            return $query
                ->where('institucion', $request->institucion)
                ->where('tipo', $request->tipo);
        });

        if ($convenio) {
            $nombreUnico->ignore($convenio->id);
        }

        return $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:150',
                $nombreUnico,
            ],

            'institucion' => [
                'required',
                'string',
                'max:150',
            ],

            'tipo' => [
                'required',
                Rule::in([
                    'comercial',
                    'isapre',
                    'seguro_complementario',
                    'descuento_especial',
                ]),
            ],

            'modalidad_acreditacion' => [
                'required',
                Rule::in(['afiliacion', 'directa']),
            ],

            'documento_acreditacion' => [
                'nullable',
                'required_if:modalidad_acreditacion,directa',
                'exclude_unless:modalidad_acreditacion,directa',
                Rule::in([
                    'tne',
                    'credencial_estudiantil',
                    'tne_o_credencial',
                    'cedula',
                    'credencial_institucional',
                    'otro',
                ]),
            ],

            'porcentaje' => [
                'required',
                'numeric',
                'min:0.01',
                'max:100',
                'decimal:0,2',
            ],

            'fecha_inicio' => [
                'required',
                'date_format:Y-m-d',
            ],

            'fecha_termino' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:fecha_inicio',
            ],

            'descripcion' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'nombre.required' => 'Ingresa el nombre del beneficio.',
            'nombre.unique' => 'Este beneficio ya está registrado.',
            'institucion.required' => 'Ingresa la institución.',
            'tipo.required' => 'Selecciona el tipo de beneficio.',
            'porcentaje.required' => 'Ingresa el porcentaje.',
            'porcentaje.min' => 'El porcentaje debe ser mayor a cero.',
            'porcentaje.max' => 'El porcentaje no puede superar el 100%.',
            'porcentaje.decimal' => 'Utiliza hasta dos decimales.',
            'fecha_inicio.required' => 'Ingresa la fecha de inicio.',
            'fecha_termino.after_or_equal' =>
                'La fecha de término no puede ser anterior al inicio.',
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        if ($datos['modalidad_acreditacion'] === 'afiliacion') {
            $datos['documento_acreditacion'] = null;
        }


        $datos['activo'] = true;

        Convenio::create($datos);

        return back()->with(
            'success',
            'Beneficio registrado correctamente.'
        );
    }

    public function update(
        Request $request,
        Convenio $convenio
    ) {
        $datos = $this->validar($request, $convenio);

        if ($datos['modalidad_acreditacion'] === 'afiliacion') {
            $datos['documento_acreditacion'] = null;
        }


        if ($datos['tipo'] !== $convenio->tipo) {
            throw ValidationException::withMessages([
                'tipo' => 'El tipo no puede modificarse después del registro.',
            ]);
        }

        if (
            $datos['modalidad_acreditacion'] !==
                $convenio->modalidad_acreditacion &&
            $convenio->pacientes()->exists()
        ) {
            throw ValidationException::withMessages([
                'modalidad_acreditacion' =>
                    'No puede cambiar la modalidad de un beneficio con afiliaciones registradas.',
            ]);
        }

        $convenio->update($datos);

        return back()->with(
            'success',
            'Beneficio actualizado correctamente.'
        );
    }

    public function cambiarEstado(
        Request $request,
        Convenio $convenio
    ) {
        $datos = $request->validate([
            'activo' => ['required', 'boolean'],
        ]);

        $convenio->update([
            'activo' => $datos['activo'],
        ]);

        return back()->with(
            'success',
            'Estado actualizado correctamente.'
        );
    }

    public function asignarPaciente(
        Request $request,
        Convenio $convenio
    ) {

        if ($convenio->modalidad_acreditacion === 'directa') {
            throw ValidationException::withMessages([
                'paciente_id' =>
                    'Este beneficio se acredita directamente en Ventas y no requiere afiliación.',
            ]);
        }

        $datos = $request->validate([
            'paciente_id' => [
                'required',
                'integer',
                Rule::exists('pacientes', 'id')
                    ->where('activo', true),
            ],

            'numero_afiliacion' => [
                'nullable',
                'string',
                'max:100',
            ],

            'fecha_inicio' => [
                'required',
                'date_format:Y-m-d',
            ],

            'fecha_termino' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:fecha_inicio',
            ],
        ]);

        DB::transaction(function () use ($datos, $convenio) {
            $beneficio = Convenio::query()
                ->lockForUpdate()
                ->findOrFail($convenio->id);

            $paciente = Paciente::query()
                ->lockForUpdate()
                ->findOrFail($datos['paciente_id']);

            if (!$beneficio->activo || !$paciente->activo) {
                throw ValidationException::withMessages([
                    'paciente_id' =>
                        'El paciente y el beneficio deben estar activos.',
                ]);
            }

            $inicio = $beneficio->fecha_inicio->toDateString();

            $termino = $beneficio->fecha_termino
                ?->toDateString();

            if ($datos['fecha_inicio'] < $inicio) {
                throw ValidationException::withMessages([
                    'fecha_inicio' =>
                        'La afiliación no puede comenzar antes del beneficio.',
                ]);
            }

            $fin = $datos['fecha_termino'] ?? $termino;

            if ($termino && (
                $datos['fecha_inicio'] > $termino
                || ($fin && $fin > $termino)
            )) {
                throw ValidationException::withMessages([
                    'fecha_termino' =>
                        'La afiliación debe respetar la vigencia del beneficio.',
                ]);
            }

            if ($beneficio->pacientes()
                ->where('pacientes.id', $paciente->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'paciente_id' =>
                        'El paciente ya tiene una afiliación a este beneficio.',
                ]);
            }

            $beneficio->pacientes()->attach(
                $paciente->id,
                [
                    'numero_afiliacion' =>
                        $datos['numero_afiliacion'] ?? null,
                    'fecha_inicio' => $datos['fecha_inicio'],
                    'fecha_termino' => $fin,
                    'activo' => true,
                ]
            );
        }, 3);

        return back()->with(
            'success',
            'Paciente asociado correctamente.'
        );
    }

    public function estadoPaciente(
        Request $request,
        Convenio $convenio,
        Paciente $paciente
    ) {
        $datos = $request->validate([
            'activo' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use (
            $datos,
            $convenio,
            $paciente
        ) {
            $beneficio = Convenio::query()
                ->lockForUpdate()
                ->findOrFail($convenio->id);

            $persona = Paciente::query()
                ->lockForUpdate()
                ->findOrFail($paciente->id);

            $asociacion = $beneficio->pacientes()
                ->where('pacientes.id', $persona->id)
                ->first();

            abort_unless($asociacion, 404);

            if ($datos['activo']) {
                $hoy = now('America/Santiago')
                    ->toDateString();

                if (
                    !$beneficio->vigente
                    || !$persona->activo
                    || $asociacion->pivot->fecha_inicio > $hoy
                    || (
                        $asociacion->pivot->fecha_termino
                        && $asociacion->pivot->fecha_termino < $hoy
                    )
                ) {
                    throw ValidationException::withMessages([
                        'activo' =>
                            'La afiliación no cumple las condiciones de vigencia.',
                    ]);
                }
            }

            $beneficio->pacientes()->updateExistingPivot(
                $persona->id,
                ['activo' => $datos['activo']]
            );
        }, 3);

        return back()->with(
            'success',
            'Estado de afiliación actualizado.'
        );
    }
}
