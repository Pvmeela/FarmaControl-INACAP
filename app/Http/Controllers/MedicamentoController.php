<?php

namespace App\Http\Controllers;

use App\Models\Medicamento;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MedicamentoController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Listar medicamentos y calcular stock
    |--------------------------------------------------------------------------
    */

    public function index(): Response
    {
        $hoy = Carbon::today();

        $medicamentos = Medicamento::with('lotes')
            ->orderBy('nombre')
            ->get()
            ->map(function (Medicamento $medicamento) use ($hoy) {

                $stockFisico = $medicamento->lotes
                    ->sum('cantidad_disponible');

                $stockUtilizable = $medicamento->lotes
                    ->filter(function ($lote) use ($hoy) {
                        return $lote->fecha_vencimiento
                            && Carbon::parse($lote->fecha_vencimiento)
                                ->startOfDay()
                                ->greaterThan($hoy);
                    })
                    ->sum('cantidad_disponible');

                $stockMinimo = (int) $medicamento->stock_minimo;

                if ($stockUtilizable <= 0) {
                    $estadoStock = 'quiebre';
                } elseif ($stockMinimo === 0) {
                    $estadoStock = 'sin_configurar';
                } elseif ($stockUtilizable <= $stockMinimo) {
                    $estadoStock = 'bajo';
                } else {
                    $estadoStock = 'suficiente';
                }

                $medicamento->setAttribute(
                    'stock_fisico',
                    (int) $stockFisico
                );

                $medicamento->setAttribute(
                    'stock_utilizable',
                    (int) $stockUtilizable
                );

                $medicamento->setAttribute(
                    'estado_stock',
                    $estadoStock
                );

                $medicamento->unsetRelation('lotes');

                return $medicamento;
            });

        return Inertia::render('Medicamentos/Index', [
            'medicamentos' => $medicamentos,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Validar información del medicamento
    |--------------------------------------------------------------------------
    */

    private function validarDatos(
        Request $request,
        ?Medicamento $medicamento = null
    ): array {

        $gruposTerapeuticos = json_decode(
            file_get_contents(
                resource_path('js/Data/gruposTerapeuticos.json')
            ),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $datos = $request->validate([

            'grupo_terapeutico' => [
                'required',
                'string',
                Rule::in($gruposTerapeuticos),
            ],

            'laboratorio' => [
                'required',
                'string',
                'max:150',
            ],

            'tipo_producto' => [
                'required',
                Rule::in(['generico', 'marca']),
            ],


            'nombre' => [
                'required',
                'string',
                'max:150',
            ],

            'principio_activo' => [
                'required',
                'string',
                'max:150',
            ],

            'concentracion' => [
                'required',
                'string',
                'max:100',
            ],

            'forma_farmaceutica' => [
                'required',
                'string',
                'max:100',
            ],

            'presentacion' => [
                'required',
                'string',
                'max:150',
            ],

            'cantidad_contenido' => [
                'nullable',
                'required_with:unidad_contenido',
                'numeric',
                'min:0.0001',
                'max:99999999.9999',
                'decimal:0,4',
            ],

            'unidad_contenido' => [
                'nullable',
                'required_with:cantidad_contenido',
                Rule::in([
                    'mL',
                    'L',
                    'mg',
                    'g',
                    'kg',
                    'mcg',
                    'unidades',
                    'comprimidos',
                    'capsulas',
                    'dosis',
                    'sobres',
                    'ampollas',
                    'UI',
                ]),
            ],

            'stock_minimo' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
            ],

            'precio_venta' => [
                'nullable',
                'numeric',
                'min:0',
                'decimal:0,2',
                'max:9999999999.99',
            ],

            'es_controlado' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'tipo_control' => [
                'nullable',
                Rule::in([
                    'estupefaciente',
                    'psicotropico',
                ]),
            ],

            'requiere_receta' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'tipo_receta' => [
                'nullable',
                Rule::in([
                    'simple',
                    'retenida',
                    'cheque',
                ]),
            ],

        ], [

            'grupo_terapeutico.required' =>
                'Debes seleccionar un grupo terapéutico.',

            'grupo_terapeutico.in' =>
                'El grupo terapéutico seleccionado no es válido.',

            'laboratorio.required' =>
                'Debes indicar el laboratorio fabricante.',

            'tipo_producto.required' =>
                'Debes seleccionar el tipo de producto.',

            'tipo_producto.in' =>
                'El tipo de producto no es válido.',

            'nombre.required' =>
                'Debes ingresar el nombre del medicamento.',

            'cantidad_contenido.required_with' =>
                'Debes indicar la cantidad de contenido.',

            'cantidad_contenido.min' =>
                'La cantidad debe ser mayor que cero.',

            'unidad_contenido.required_with' =>
                'Debes seleccionar la unidad de medida.',

            'unidad_contenido.in' =>
                'La unidad de medida no es valida.',

            'tipo_control.in' =>
                'La clasificación seleccionada no es válida.',

            'tipo_receta.in' =>
                'El tipo de receta seleccionado no es válido.',

            'stock_minimo.min' =>
                'El stock mínimo no puede ser negativo.',

            'precio_venta.min' =>
                'El precio no puede ser negativo.',

        ]);

        /*
        |--------------------------------------------------------------------------
        | Conservar datos existentes durante la edición
        |--------------------------------------------------------------------------
        */

        // FC-COMPATIBILIDAD-FARMACEUTICA

        $reglas = json_decode(
            file_get_contents(
                resource_path('js/Data/compatibilidadFarmaceutica.json')
            ),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $forma = $datos['forma_farmaceutica'];
        $regla = $reglas[$forma] ?? null;
        $errores = [];

        if (!$regla) {
            throw ValidationException::withMessages([
                'forma_farmaceutica' =>
                    'Selecciona una forma farmacéutica válida.',
            ]);
        }

        $concentracion = trim($datos['concentracion']);

        $partes = preg_split(
            '/\s*\+\s*/u',
            $concentracion
        );

        foreach ($partes as $parte) {
            if (!preg_match(
                '/^([0-9]+(?:[.,][0-9]{1,6})?)\s+(.+)$/u',
                $parte,
                $coincidencias
            )) {
                $errores['concentracion'] =
                    'Ingresa una concentración numérica y su unidad.';
                break;
            }

            $valor = (float) str_replace(
                ',',
                '.',
                $coincidencias[1]
            );

            $unidad = trim($coincidencias[2]);

            if (
                $valor <= 0 ||
                !is_finite($valor) ||
                !in_array(
                    $unidad,
                    $regla['concentraciones'],
                    true
                ) ||
                ($unidad === '%' && $valor > 100)
            ) {
                $errores['concentracion'] =
                    'La concentración no es compatible con la forma farmacéutica.';
                break;
            }
        }

        if (!in_array(
            $datos['presentacion'],
            $regla['presentaciones'],
            true
        )) {
            $errores['presentacion'] =
                'Selecciona una presentación compatible.';
        }

        $cantidad = $datos['cantidad_contenido'] ?? null;
        $unidadContenido = $datos['unidad_contenido'] ?? null;

        if ($cantidad === null || $cantidad === '') {
            $errores['cantidad_contenido'] =
                'Debes indicar la cantidad por envase.';
        }

        if (!in_array(
            $unidadContenido,
            $regla['contenidos'],
            true
        )) {
            $errores['unidad_contenido'] =
                'La unidad de contenido no es compatible.';
        }

        if (
            $cantidad !== null &&
            in_array(
                $unidadContenido,
                [
                    'unidades',
                    'comprimidos',
                    'capsulas',
                    'dosis',
                    'sobres',
                    'ampollas',
                ],
                true
            ) &&
            floor((float) $cantidad) !== (float) $cantidad
        ) {
            $errores['cantidad_contenido'] =
                'La cantidad debe ser un número entero.';
        }

        if ($errores) {
            throw ValidationException::withMessages($errores);
        }

        $datos['concentracion'] = str_replace(
            ',',
            '.',
            $concentracion
        );

        $duplicado = Medicamento::query();

        $duplicado->where(
            'laboratorio',
            $datos['laboratorio']
        );

        foreach ([
            'nombre',
            'principio_activo',
            'concentracion',
            'forma_farmaceutica',
            'presentacion',
            'cantidad_contenido',
            'unidad_contenido',
        ] as $campo) {
            $duplicado->where($campo, $datos[$campo]);
        }

        if ($medicamento) {
            $duplicado->where('id', '!=', $medicamento->id);
        }

        if ($duplicado->exists()) {
            throw ValidationException::withMessages([
                'nombre' =>
                    'Ya existe un medicamento con estas mismas características.',
            ]);
        }

        $esControlado = (bool) (
            $datos['es_controlado']
            ?? $medicamento?->es_controlado
            ?? false
        );

        $requiereReceta = (bool) (
            $datos['requiere_receta']
            ?? $medicamento?->requiere_receta
            ?? false
        );

        $tipoControl = array_key_exists(
            'tipo_control',
            $datos
        )
            ? $datos['tipo_control']
            : $medicamento?->tipo_control;

        $tipoReceta = array_key_exists(
            'tipo_receta',
            $datos
        )
            ? $datos['tipo_receta']
            : $medicamento?->tipo_receta;

        /*
        |--------------------------------------------------------------------------
        | Validar medicamentos controlados
        |--------------------------------------------------------------------------
        */

        if ($esControlado) {

            if (!$tipoControl) {

                throw ValidationException::withMessages([
                    'tipo_control' =>
                        'Debes indicar si corresponde a un estupefaciente o psicotrópico.',
                ]);
            }

            $requiereReceta = true;

            if (!in_array(
                $tipoReceta,
                ['retenida', 'cheque'],
                true
            )) {

                throw ValidationException::withMessages([
                    'tipo_receta' =>
                        'Un medicamento controlado requiere una receta retenida o cheque en esta simulación.',
                ]);
            }

        } else {

            $tipoControl = null;
        }

        /*
        |--------------------------------------------------------------------------
        | Validar condición de receta
        |--------------------------------------------------------------------------
        */

        if ($requiereReceta && !$tipoReceta) {

            throw ValidationException::withMessages([
                'tipo_receta' =>
                    'Debes seleccionar el tipo de receta requerida.',
            ]);
        }

        if (!$requiereReceta) {
            $tipoReceta = null;
        }

        $datos['es_controlado'] = $esControlado;

        $datos['tipo_control'] = $tipoControl;

        $datos['requiere_receta'] = $requiereReceta;

        $datos['tipo_receta'] = $tipoReceta;

        return $datos;
    }

    /*
    |--------------------------------------------------------------------------
    | Registrar medicamento
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request
    ): RedirectResponse {

        $datos = $this->validarDatos($request);

        $datos['activo'] = true;

        $datos['stock_minimo'] =
            $datos['stock_minimo'] ?? 0;

        DB::transaction(function () use ($datos) {
            $datos['codigo'] = 'TMP-' . Str::uuid();

            $medicamento = Medicamento::create($datos);

            $base = 'MED-' . str_pad(
                (string) $medicamento->id,
                6,
                '0',
                STR_PAD_LEFT
            );

            $codigo = $base;
            $sufijo = 1;

            while (
                Medicamento::where('codigo', $codigo)
                    ->where('id', '!=', $medicamento->id)
                    ->exists()
            ) {
                $codigo = $base . '-' . $sufijo;
                $sufijo++;
            }

            $medicamento->update([
                'codigo' => $codigo,
            ]);
        }, 3);

        return redirect()
            ->route('medicamentos.index')
            ->with(
                'success',
                'Medicamento registrado correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Actualizar medicamento
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Medicamento $medicamento
    ): RedirectResponse {

        $datos = $this->validarDatos(
            $request,
            $medicamento
        );

        $medicamento->update($datos);

        return redirect()
            ->route('medicamentos.index')
            ->with(
                'success',
                'Medicamento actualizado correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Activar o desactivar medicamento
    |--------------------------------------------------------------------------
    */

    public function cambiarEstado(
        Medicamento $medicamento
    ): RedirectResponse {

        $medicamento->update([
            'activo' => !$medicamento->activo,
        ]);

        return redirect()
            ->route('medicamentos.index')
            ->with(
                'success',
                $medicamento->activo
                    ? 'Medicamento activado correctamente.'
                    : 'Medicamento desactivado correctamente.'
            );
    }
}