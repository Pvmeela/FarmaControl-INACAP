<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
class ClienteComercialController extends Controller {
 public function index() { return Inertia::render('ClientesComerciales/Index', ['clientes'=>DB::table('clientes')->orderBy('apellidos')->orderBy('nombres')->get()]); }
 public function detalle(int $id)
 {
    $cliente = \App\Models\Cliente::findOrFail($id);

    $ventas = $cliente->ventas()
        ->with('detalles.medicamento')
        ->orderByDesc('fecha_venta')
        ->get();

    $recetas = \App\Models\Receta::comerciales()
        ->whereRaw("REPLACE(titular_rut, '.', '') = ?", [$cliente->rut])
        ->orderByDesc('fecha_emision')
        ->get();

    $hoy = now('America/Santiago')->toDateString();

    $afiliaciones = $cliente->convenios()->get()->map(
        function ($convenio) use ($cliente, $hoy) {
            $p = $convenio->pivot;

            $convenio->afiliacion_vigente =
                $cliente->activo &&
                $convenio->vigente &&
                $p->activo &&
                $p->acreditado &&
                $p->fecha_inicio <= $hoy &&
                (!$p->fecha_termino || $p->fecha_termino >= $hoy);

            return $convenio;
        }
    );

    return response()->json([
        'cliente' => $cliente,
        'ventas' => $ventas,
        'recetas' => $recetas,
        'afiliaciones' => $afiliaciones,
        'total_compras' => $ventas->count(),
        'total_acumulado' => $ventas->sum('total'),
    ])->header('Cache-Control', 'private, no-store');
 }

 private function datos(Request $r, ?int $id=null): array {
  $rut=strtoupper(preg_replace('/[.\s-]/','',(string)$r->input('rut')));
  if (!preg_match('/^[0-9]{1,8}[0-9K]$/D',$rut)) throw ValidationException::withMessages(['rut'=>'Ingrese un RUT válido.']);
  $n=ltrim(substr($rut,0,-1),'0'); $s=0; $f=2;
  foreach(str_split(strrev($n)) as $d){$s+=(int)$d*$f;$f=$f===7?2:$f+1;}
  $v=11-$s%11; $dv=$v===11?'0':($v===10?'K':(string)$v);
  if (!(int)$n || substr($rut,-1)!==$dv) throw ValidationException::withMessages(['rut'=>'Dígito verificador inválido.']);
  $r->merge(['rut'=>$n.'-'.$dv]);
  $unique=Rule::unique('clientes','rut'); if($id!==null)$unique->ignore($id);
  return $r->validate(['rut'=>['required',$unique],'nombres'=>'required|string|max:150','apellidos'=>'required|string|max:150','telefono'=>'nullable|string|max:30','correo'=>'nullable|email|max:254']);
 }
 public function store(Request $r){ DB::table('clientes')->insert($this->datos($r)+['activo'=>true,'created_at'=>now(),'updated_at'=>now()]); return back()->with('success','Cliente registrado.'); }
 public function update(Request $r,int $id){abort_unless(DB::table('clientes')->where('id',$id)->exists(),404);DB::table('clientes')->where('id',$id)->update($this->datos($r,$id)+['updated_at'=>now()]);return back()->with('success','Cliente actualizado.');}
 public function estado(Request $r,int $id){$d=$r->validate(['activo'=>'required|boolean']);abort_unless(DB::table('clientes')->where('id',$id)->exists(),404);DB::table('clientes')->where('id',$id)->update($d+['updated_at'=>now()]);return back()->with('success','Estado actualizado.');}
}
