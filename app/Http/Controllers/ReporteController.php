<?php
namespace App\Http\Controllers;

use App\Services\ReporteService;
use App\Services\ExportacionReporteService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ReporteController extends Controller
{
    private function datos(Request $request, ReporteService $service): array
    {
        $f=\Illuminate\Support\Facades\Validator::make($request->all(),['carro_id'=>'nullable|integer|min:1','estado'=>'nullable|in:borrador,preparada,validada,entregada,cancelada','tipo'=>'nullable|string|max:40','desde'=>'nullable|date_format:Y-m-d','hasta'=>'nullable|date_format:Y-m-d|after_or_equal:desde'], ['hasta.after_or_equal'=>'La fecha final debe ser igual o posterior a la inicial.','*.date_format'=>'Ingrese una fecha válida (AAAA-MM-DD).','*.integer'=>'Ingrese un identificador válido.','*.in'=>'El valor seleccionado no es válido.','*.min'=>'El valor seleccionado no es válido.','*.max'=>'El valor excede la longitud permitida.','*.string'=>'Ingrese un valor de texto válido.'])->validate();
        return $service->generar((string)$request->session()->get('entorno'),$f);
    }
    private function errorValidacion(Request $request, ValidationException $e)
    {
        if ($request->expectsJson()) return response()->json(['message'=>'Revise los filtros del reporte.','errors'=>$e->errors()],422);
        if ($request->header('X-Inertia')) return redirect()->route('reportes.index')->withErrors($e->errors());
        return response(implode(' ', array_merge(...array_values($e->errors()))),422)->header('Content-Type','text/plain; charset=UTF-8');
    }
    public function index(Request $request, ReporteService $service)
    {
        try { return Inertia::render('Reportes/Index',['reporte'=>$this->datos($request,$service)]); } catch (ValidationException $e) { return $this->errorValidacion($request,$e); }
    }
    public function exportar(Request $request, ReporteService $service, ExportacionReporteService $exportador, string $formato)
    {
        abort_unless(in_array($formato,['pdf','xlsx'],true),404);
        try { return $exportador->exportar($this->datos($request,$service),$formato); } catch (ValidationException $e) { return $this->errorValidacion($request,$e); }
    }
}
