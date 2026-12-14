<?php

namespace App\Http\Controllers;

use App\Models\ProgramaSalud;
use App\Models\Paciente;
use App\Models\Medicamento;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProgramaSaludController extends Controller
{
    public function index()
    {
        $programas = ProgramaSalud::with([
            'pacientes',
            'medicamentos'
        ])
            ->orderBy('nombre')
            ->get();

        $pacientes = Paciente::where('activo', true)
            ->orderBy('nombres')
            ->get();

        $medicamentos = Medicamento::where('activo', true)
            ->orderBy('nombre')
            ->get();

        return Inertia::render('ProgramasSalud/Index', [
            'programas' => $programas,
            'pacientes' => $pacientes,
            'medicamentos' => $medicamentos,
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validarPrograma($request);
        ProgramaSalud::create($datos + ['activo' => true]);
        return back()->with('success', 'Programa registrado correctamente.');
    }

    private function validarPrograma(Request $request, ?ProgramaSalud $programa = null): array
    {
        $nombre = Rule::unique('programas_salud', 'nombre')->where('tipo', $request->tipo);
        $codigo = Rule::unique('programas_salud', 'codigo_ges');
        if ($programa) { $nombre->ignore($programa->id); $codigo->ignore($programa->id); }
        $datos = $request->validate([
            'nombre'=>['required','string','max:150',$nombre],
            'tipo'=>['required',Rule::in(['GES','Cronico'])],
            'codigo_ges'=>['nullable','integer','min:1','max:999999',$codigo],
            'fuente'=>['nullable','string','max:255'],
            'descripcion'=>['nullable','string','max:1000'],
        ]);
        if ($datos['tipo'] !== 'GES') $datos['codigo_ges'] = null;
        if ($programa && $programa->codigo_ges !== null && ((int)($datos['codigo_ges'] ?? 0) !== (int)$programa->codigo_ges || $datos['tipo'] !== 'GES')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['codigo_ges'=>'No se puede cambiar el código GES existente.']);
        }
        return $datos;
    }

    public function update(Request $request, ProgramaSalud $programa)
    {
        $programa->update($this->validarPrograma($request, $programa));
        return back()->with('success', 'Programa actualizado.');
    }

    public function estadoPrograma(Request $request, ProgramaSalud $programa)
    {
        $datos = $request->validate(['activo'=>['required','boolean']]);
        $programa->update($datos);
        return back()->with('success', 'Estado actualizado. Se conservan las asociaciones históricas.');
    }

    public function asignar(Request $request)
    {
        $datos = $request->validate([
            'paciente_id' => [
                'required',
                'integer',
                Rule::exists('pacientes', 'id')
                    ->where('activo', true),
            ],
            'programa_id' => [
                'required',
                'integer',
                Rule::exists('programas_salud', 'id')
                    ->where('activo', true),
            ],
            'fecha_ingreso' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
        ]);

        $programa = ProgramaSalud::findOrFail(
            $datos['programa_id']
        );

        if ($programa->pacientes()
            ->where('pacientes.id', $datos['paciente_id'])
            ->exists()) {

            return back()->withErrors([
                'paciente_id' =>
                    'El paciente ya pertenece a este programa.',
            ]);
        }

        $programa->pacientes()->attach(
            $datos['paciente_id'],
            [
                'fecha_ingreso' => $datos['fecha_ingreso'],
                'estado' => 'Activo',
            ]
        );

        return back()->with(
            'success',
            'Paciente incorporado correctamente al programa.'
        );
    }

    public function cambiarEstado(
        Request $request,
        ProgramaSalud $programa,
        Paciente $paciente
    ) {
        $datos = $request->validate([
            'estado' => [
                'required',
                Rule::in(['Activo', 'Inactivo']),
            ],
        ]);

        abort_unless(
            $programa->pacientes()
                ->where('pacientes.id', $paciente->id)
                ->exists(),
            404
        );

        if (
            $datos['estado'] === 'Activo' &&
            (!$paciente->activo || !$programa->activo)
        ) {
            return back()->withErrors([
                'estado' =>
                    'El paciente y el programa deben estar activos.',
            ]);
        }

        $programa->pacientes()->updateExistingPivot(
            $paciente->id,
            [
                'estado' => $datos['estado'],
            ]
        );

        return back()->with(
            'success',
            'Estado del beneficiario actualizado correctamente.'
        );
    }
}