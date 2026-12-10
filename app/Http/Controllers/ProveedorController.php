<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProveedorController extends Controller
{
    public function index()
    {
        return Inertia::render('Proveedores/Index', [
            'proveedores' => Proveedor::query()
                ->orderBy('razon_social')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validarProveedor($request);

        Proveedor::create($datos);

        return back()->with(
            'success',
            'Proveedor registrado correctamente.'
        );
    }

    public function update(
        Request $request,
        Proveedor $proveedor
    ) {
        $datos = $this->validarProveedor(
            $request,
            $proveedor
        );

        $proveedor->update($datos);

        return back()->with(
            'success',
            'Proveedor actualizado correctamente.'
        );
    }

    public function cambiarEstado(Proveedor $proveedor)
    {
        $proveedor->update([
            'activo' => !$proveedor->activo,
        ]);

        return back()->with(
            'success',
            'Estado del proveedor actualizado.'
        );
    }

    private function validarProveedor(
        Request $request,
        ?Proveedor $proveedor = null
    ): array {
        $request->merge([
            'rut' => strtoupper(
                preg_replace(
                    '/[.\s-]/',
                    '',
                    (string) $request->input('rut')
                )
            ),
        ]);

        $rut = $request->input('rut');

        if (strlen($rut) > 1) {
            $request->merge([
                'rut' => substr($rut, 0, -1)
                    . '-'
                    . substr($rut, -1),
            ]);
        }

        $reglaRut = Rule::unique('proveedores', 'rut');

        if ($proveedor) {
            $reglaRut->ignore($proveedor->id);
        }

        return $request->validate([
            'rut' => [
                'required',
                'string',
                'max:12',
                'regex:/^[0-9]{7,8}-[0-9K]$/',
                $reglaRut,
                function ($attribute, $value, $fail) {
                    if (!$this->rutValido((string) $value)) {
                        $fail('El RUT ingresado no es válido.');
                    }
                },
            ],
            'razon_social' => 'required|string|max:200',
            'nombre_comercial' => 'nullable|string|max:150',
            'direccion' => 'nullable|string|max:255',
            'numero_direccion' => 'nullable|string|max:20',
            'complemento_direccion' => 'nullable|string|max:100',
            'comuna' => 'nullable|string|max:100',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'contacto' => 'nullable|string|max:150',
            'tipo' => [
                'required',
                Rule::in([
                    'laboratorio',
                    'drogueria',
                    'distribuidor',
                    'cenabast',
                    'otro',
                ]),
            ],
            'autorizacion_sanitaria' => 'nullable|string|max:100',
            'observaciones' => 'nullable|string|max:2000',
        ]);
    }

    private function rutValido(string $rut): bool
    {
        if (!preg_match('/^[0-9]{7,8}-[0-9K]$/', $rut)) {
            return false;
        }

        [$numero, $digito] = explode('-', $rut);

        if ((int) $numero === 0) {
            return false;
        }

        $suma = 0;
        $factor = 2;

        for ($i = strlen($numero) - 1; $i >= 0; $i--) {
            $suma += (int) $numero[$i] * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }

        $resultado = 11 - ($suma % 11);

        $esperado = match ($resultado) {
            11 => '0',
            10 => 'K',
            default => (string) $resultado,
        };

        return $digito === $esperado;
    }
}
