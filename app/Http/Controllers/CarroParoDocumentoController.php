<?php

namespace App\Http\Controllers;

use App\Models\CarroParo;
use App\Services\CarroParoService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CarroParoDocumentoController extends Controller
{
    public function __construct(
        private CarroParoService $service
    ) {}

    private function obtenerCarro(
        Request $request,
        int $carro
    ): CarroParo {
        $this->service->validarEntorno(
            (string) $request->session()->get('entorno', '')
        );

        return CarroParo::with([
            'ubicacion',
            'usuario.rol',
            'ultimaRevision',
        ])
            ->whereHas('ubicacion', fn ($q) => $q
                ->where('entorno', 'cesfam')
                ->where('tipo', 'carro_paro'))
            ->findOrFail($carro);
    }

    private function documento(
        Request $request,
        string $tipo,
        string $codigo,
        array $datos
    ) {
        $pdf = Pdf::loadView('pdf.carro-paro', array_merge(
            $datos,
            [
                'tipo' => $tipo,
                'codigo' => $codigo,
                'emitidoEn' => now(),
                'emitidoPor' => $request->user(),
            ]
        ))->setPaper('a4', 'portrait');

        $archivo = $codigo . '.pdf';

        return $request->boolean('descargar')
            ? $pdf->download($archivo)
            : $pdf->stream($archivo);
    }

    public function ficha(Request $request, int $carro)
    {
        $registro = $this->obtenerCarro($request, $carro);

        return $this->documento(
            $request,
            'ficha',
            $registro->codigo_interno,
            [
                'carro' => $registro,
                'alertas' => $this->service->alertas($registro),
            ]
        );
    }

    public function revision(
        Request $request,
        int $carro,
        int $revision
    ) {
        $registro = $this->obtenerCarro($request, $carro);

        $acta = $registro->revisiones()
            ->with('detalles.medicamento')
            ->findOrFail($revision);

        return $this->documento(
            $request,
            'revision',
            $acta->codigo_interno,
            [
                'carro' => $registro,
                'revision' => $acta,
            ]
        );
    }

    public function reposicion(
        Request $request,
        int $carro,
        int $reposicion
    ) {
        $registro = $this->obtenerCarro($request, $carro);

        $transferencia = $registro->reposiciones()
            ->with([
                'lote.medicamento',
                'origen',
                'destino',
                'usuario.rol',
            ])
            ->findOrFail($reposicion);

        return $this->documento(
            $request,
            'reposicion',
            $transferencia->codigo_interno,
            [
                'carro' => $registro,
                'reposicion' => $transferencia,
            ]
        );
    }

    public function utilizacion(
        Request $request,
        int $carro,
        int $uso
    ) {
        $registro = $this->obtenerCarro($request, $carro);

        $utilizacion = $registro->usos()
            ->with([
                'lote.medicamento',
                'usuario.rol',
            ])
            ->findOrFail($uso);

        return $this->documento(
            $request,
            'utilizacion',
            'USO-' . str_pad(
                (string) $utilizacion->id,
                6,
                '0',
                STR_PAD_LEFT
            ),
            [
                'carro' => $registro,
                'uso' => $utilizacion,
            ]
        );
    }
}