<?php

namespace App\Http\Controllers;

use App\Models\CarroParo;
use App\Models\Medicamento;
use App\Services\CarroParoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CarroParoController extends Controller
{
    public function __construct(
        private CarroParoService $service
    ) {}

    private function entorno(Request $request): string
    {
        $entorno = (string) $request->session()->get('entorno', '');

        $this->service->validarEntorno($entorno);

        return $entorno;
    }

    public function index(Request $request)
    {
        $entorno = $this->entorno($request);

        $carros = CarroParo::with([
            'ubicacion',
            'detalles.medicamento',
            'ultimaRevision.detalles.medicamento',
        ])
            ->whereHas('ubicacion', fn ($q) => $q
                ->where('entorno', 'cesfam')
                ->where('tipo', 'carro_paro'))
            ->orderBy('id')
            ->get();

        $carros->each(function ($carro) {
            $carro->setAttribute(
                'alertas',
                $this->service->alertas($carro)
            );

            $carro->setRelation(
                'usos',
                $carro->usos()
                    ->with(['lote.medicamento', 'usuario'])
                    ->latest('fecha_utilizacion')
                    ->orderByDesc('id')
                    ->limit(100)
                    ->get()
            );

            $carro->setRelation(
                'reposiciones',
                $carro->reposiciones()
                    ->with(['lote.medicamento', 'origen', 'destino', 'usuario'])
                    ->latest('created_at')
                    ->orderByDesc('id')
                    ->limit(100)
                    ->get()
            );

            $carro->setRelation(
                'revisiones',
                $carro->revisiones()
                    ->with(['detalles.medicamento'])
                    ->latest('fecha_revision')
                    ->orderByDesc('id')
                    ->limit(50)
                    ->get()
            );
        });

        $medicamentos = Medicamento::where('activo', true)
            ->where('es_controlado', false)
            ->where(fn ($q) => $q
                ->whereNull('tipo_control')
                ->orWhereNotIn('tipo_control', [
                    'estupefaciente',
                    'psicotropico',
                ]))
            ->orderBy('nombre')
            ->get();

        return Inertia::render(
            'CarrosParo/Index',
            compact('entorno', 'carros', 'medicamentos')
        );
    }

    private function datosCarro(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'servicio' => ['required', 'string', 'max:150'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    public function store(Request $request)
    {
        $entorno = $this->entorno($request);

        $this->service->crear(
            $this->datosCarro($request),
            $entorno,
            $request->user()->id
        );

        return redirect()
            ->route('carros-paro.index')
            ->with('success', 'Carro de paro creado.');
    }

    public function update(Request $request, int $carro)
    {
        $entorno = $this->entorno($request);

        $this->service->actualizar(
            $carro,
            $this->datosCarro($request),
            $entorno
        );

        return redirect()
            ->route('carros-paro.index')
            ->with('success', 'Carro actualizado.');
    }

    public function configurarMedicamento(
        Request $request,
        int $carro
    ) {
        $entorno = $this->entorno($request);

        $datos = $request->validate([
            'medicamento_id' => [
                'required',
                'integer',
                'exists:medicamentos,id',
            ],
            'cantidad_minima' => [
                'required',
                'integer',
                'min:1',
                'max:1000000',
            ],
            'cantidad_objetivo' => [
                'required',
                'integer',
                'gte:cantidad_minima',
                'max:1000000',
            ],
            'observaciones' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $this->service->configurarMedicamento(
            $carro,
            $datos,
            $entorno
        );

        return redirect()
            ->route('carros-paro.index')
            ->with('success', 'Medicamento configurado.');
    }

    public function reponer(Request $request, int $carro)
    {
        $entorno = $this->entorno($request);

        $datos = $request->validate([
            'medicamento_id' => [
                'required',
                'integer',
                'exists:medicamentos,id',
            ],
            'cantidad' => [
                'required',
                'integer',
                'min:1',
                'max:1000000',
            ],
        ]);

        $this->service->reponer(
            $carro,
            (int) $datos['medicamento_id'],
            (int) $datos['cantidad'],
            $entorno,
            $request->user()->id
        );

        return redirect()
            ->route('carros-paro.index')
            ->with('success', 'Reposición registrada.');
    }

    public function registrarUso(Request $request, int $carro)
    {
        $entorno = $this->entorno($request);

        $datos = $request->validate([
            'medicamento_id' => [
                'required',
                'integer',
                'exists:medicamentos,id',
            ],
            'cantidad' => [
                'required',
                'integer',
                'min:1',
                'max:1000000',
            ],
            'motivo' => [
                'required',
                'string',
                'max:255',
            ],
            'referencia_evento' => [
                'nullable',
                'string',
                'max:100',
            ],
            'observaciones' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $this->service->registrarUso(
            $carro,
            $datos,
            $entorno,
            $request->user()->id
        );

        return redirect()
            ->route('carros-paro.index')
            ->with('success', 'Utilización registrada.');
    }

    public function registrarRevision(
        Request $request,
        int $carro
    ) {
        $entorno = $this->entorno($request);

        $datos = $request->validate([
            'sello_nuevo' => [
                'required',
                'string',
                'max:100',
            ],
            'sello_integro' => [
                'required',
                'boolean',
            ],
            'limpieza_conforme' => [
                'required',
                'boolean',
            ],
            'orden_conforme' => [
                'required',
                'boolean',
            ],
            'envases_conformes' => [
                'required',
                'boolean',
            ],
            'observaciones' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'conteos' => [
                'required',
                'array',
                'min:1',
            ],
            'conteos.*.medicamento_id' => [
                'required',
                'integer',
                'distinct',
                'exists:medicamentos,id',
            ],
            'conteos.*.stock_fisico' => [
                'required',
                'integer',
                'min:0',
                'max:1000000',
            ],
            'conteos.*.observaciones' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $revision = $this->service->registrarRevision(
            $carro,
            $datos,
            $entorno,
            $request->user()->id
        );

        $resultado = match ($revision->resultado) {
            'conforme' => 'Conforme',
            'con_observaciones' => 'Con observaciones',
            'no_conforme' => 'No conforme',
            default => $revision->resultado,
        };

        return redirect()
            ->route('carros-paro.index')
            ->with(
                'success',
                'Revisión registrada correctamente. Resultado: '
                    . $resultado . '.'
            );
    }

    public function cambiarEstado(Request $request, int $carro)
    {
        $entorno = $this->entorno($request);

        $datos = $request->validate([
            'estado' => [
                'required',
                Rule::in([
                    'operativo',
                    'revision',
                    'inactivo',
                ]),
            ],
        ]);

        $this->service->cambiarEstado(
            $carro,
            $datos['estado'],
            $entorno
        );

        return redirect()
            ->route('carros-paro.index')
            ->with('success', 'Estado actualizado.');
    }
}
