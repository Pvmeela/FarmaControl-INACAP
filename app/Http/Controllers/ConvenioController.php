<?php

namespace App\Http\Controllers;

use App\Models\Convenio;
use App\Models\Cliente;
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
            'clientes' => function ($query) {
                $query->select(
                    'clientes.id',
                    'clientes.nombres',
                    'clientes.apellidos',
                    'clientes.rut',
                    'clientes.activo'
                );
            },
        ])
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get();

        $pacientes = Cliente::query()
            ->where('activo', true)
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get([
                'id',
                'nombres',
                'apellidos',
                'rut',
            ]);

        return Inertia::render('Convenios/Index', [
            'convenios' => $convenios->map(function ($convenio) {
                $convenio->setRelation('pacientes', $convenio->clientes);
                $convenio->unsetRelation('clientes');
                return $convenio;
            }),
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
            ($convenio->clientes()->exists() || $convenio->pacientes()->exists())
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
                Rule::exists('clientes', 'id')
                    ->where('activo', true),
            ],

            'acreditado' => ['required', 'accepted'],
            'documento_acreditacion' => ['required', 'string', 'max:150'],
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

            $paciente = Cliente::query()
                ->lockForUpdate()
                ->findOrFail($datos['paciente_id']);

            if (!$beneficio->activo || !$paciente->activo) {
                throw ValidationException::withMessages([
                    'paciente_id' =>
                        'El cliente y el beneficio deben estar activos.',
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

            if ($beneficio->clientes()
                ->where('clientes.id', $paciente->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'paciente_id' =>
                        'El cliente ya tiene una afiliación a este beneficio.',
                ]);
            }

            $beneficio->clientes()->attach(
                $paciente->id,
                [
                    'numero_afiliacion' =>
                        $datos['numero_afiliacion'] ?? null,
                    'fecha_inicio' => $datos['fecha_inicio'],
                    'fecha_termino' => $fin,
                    'acreditado' => true,
                    'documento_acreditacion' => $datos['documento_acreditacion'],
                    'activo' => true,
                ]
            );
        }, 3);

        return back()->with(
            'success',
            'Cliente afiliado correctamente.'
        );
    }

    public function estadoPaciente(
        Request $request,
        Convenio $convenio,
        Cliente $paciente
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

            $persona = Cliente::query()
                ->lockForUpdate()
                ->findOrFail($paciente->id);

            $asociacion = $beneficio->clientes()
                ->where('clientes.id', $persona->id)
                ->first();

            abort_unless($asociacion, 404);

            if ($datos['activo']) {
                $hoy = now('America/Santiago')
                    ->toDateString();

                if (
                    !$beneficio->vigente
                    || !$persona->activo
                    || !$asociacion->pivot->acreditado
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

            $beneficio->clientes()->updateExistingPivot(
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
