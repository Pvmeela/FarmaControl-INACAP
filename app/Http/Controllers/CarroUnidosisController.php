<?php
namespace App\Http\Controllers;

use App\Models\Receta;
use App\Services\CarroUnidosisService;
use App\Services\SaldoRecetaService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CarroUnidosisController extends Controller
{
    public function __construct(private CarroUnidosisService $service) {}
    private function entorno(Request $r): string { return (string) $r->session()->get('entorno', ''); }
    public function index(Request $r)
    {
        $entorno = $this->entorno($r);
        $carros = $this->service->listarCarros($entorno)->map(fn($c) => ['id'=>$c->id,'nombre'=>$c->ubicacion->nombre,'servicio'=>$c->servicio,'estado'=>$c->estado,'activo'=>$c->ubicacion->activo]);
        $preparaciones = $this->service->listarPreparaciones($entorno)->map(fn($p)=>[
            'id'=>$p->id,'estado'=>$p->estado,'carro'=>$p->carro->ubicacion->nombre,'paciente'=>$p->paciente->nombres.' '.$p->paciente->apellidos,'receta'=>$p->receta->codigo_receta,'alergias'=>$p->paciente->alergias,'estado_alergias'=>$p->paciente->estado_alergias,'dispensacion_id'=>$p->dispensacion_id,
            'detalles'=>$p->detalles->map(fn($d)=>['id'=>$d->id,'medicamento'=>$d->medicamento->nombre,'lote'=>$d->lote->numero_lote,'cantidad'=>$d->cantidad,'horario'=>$d->horario?->copy()->setTimezone('America/Santiago')->format('d/m/Y H:i'),'movimientos'=>$d->movimientos->map(fn($m)=>['id'=>$m->id,'tipo'=>$m->tipo,'cantidad'=>$m->cantidad,'motivo'=>$m->motivo,'usuario'=>$m->user_id,'usuario_nombre'=>$m->usuario?->name,'fecha'=>$m->fecha_movimiento?->copy()->setTimezone('America/Santiago')->format('d/m/Y H:i')])])]);
        $recetas = Receta::where('estado','vigente')->whereDate('fecha_vencimiento','>=',now('America/Santiago')->toDateString())->whereHas('paciente',fn($q)=>$q->where('activo',true))->with(['paciente','detalles.medicamento'])->orderByDesc('id')->get()->map(function($receta){
            $medicamentos = $receta->detalles->unique('medicamento_id')->filter(fn($d)=>$d->medicamento && $d->medicamento->activo && !$d->medicamento->es_controlado && !$d->medicamento->tipo_control)->map(fn($d)=>['id'=>$d->medicamento_id,'nombre'=>$d->medicamento->nombre,'disponible'=>app(SaldoRecetaService::class)->obtener($receta,$d->medicamento_id)['disponible']])->filter(fn($d)=>$d['disponible']>0)->values();
            return [
    'id' => $receta->id,
    'codigo' => $receta->codigo_receta,
    'paciente' => $receta->paciente->nombres.' '.$receta->paciente->apellidos,
    'rut' => $receta->paciente->rut,
    'codigo_paciente' => $receta->paciente->codigo_paciente,
    'alergias' => $receta->paciente->alergias,
    'estado_alergias' => $receta->paciente->estado_alergias,
    'medicamentos' => $medicamentos,
];
        })->filter(fn($r)=>$r['medicamentos']->isNotEmpty())->values();
        return Inertia::render('CarrosUnidosis/Index',compact('carros','preparaciones','recetas'));
    }
    public function store(Request $r) { $this->service->crear($r->only('nombre','servicio','observaciones'),$this->entorno($r),$r->user()->id); return $this->ok('Carro creado.'); }
    public function preparar(Request $r) { $datos = $r->validate(['horario'=>'required|date_format:Y-m-d\TH:i']); $datos = $r->only('carro_id','receta_id','medicamento_id','cantidad','horario'); $local = \Illuminate\Support\Carbon::createFromFormat('Y-m-d\TH:i', $datos['horario'], 'America/Santiago'); if ($local->format('Y-m-d\TH:i') !== $datos['horario']) { throw \Illuminate\Validation\ValidationException::withMessages(['horario'=>'Horario local inválido.']); } $datos['horario'] = $local->utc()->toDateTimeString(); $this->service->preparar($datos,$this->entorno($r),$r->user()->id); return $this->ok('Preparación reservada.'); }
    public function validar(Request $r,int $preparacion) { $r->validate(['alergias_revisadas'=>'accepted']); $this->service->validar($preparacion,$this->entorno($r),$r->user()->id,true); return $this->ok('Preparación validada.'); }
    public function entregar(Request $r,int $preparacion) { $r->validate(['alergias_revisadas'=>'accepted']); $this->service->entregar($preparacion,$this->entorno($r),$r->user()->id,true); return $this->ok('Entrega registrada.'); }
    public function cancelar(Request $r,int $preparacion) { $datos=$r->validate(['motivo'=>'required|string|max:255']); $this->service->cancelar($preparacion,$this->entorno($r),$r->user()->id,$datos['motivo']); return $this->ok('Preparación cancelada.'); }
    private function ok(string $mensaje) { return redirect()->route('carros-unidosis.index')->with('success',$mensaje); }
}
