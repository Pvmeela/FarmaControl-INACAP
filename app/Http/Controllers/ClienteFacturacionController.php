<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
class ClienteFacturacionController extends Controller {
 public function index() { return Inertia::render('ClientesFacturacion/Index', ['clientes'=>DB::table('clientes_facturacion')->orderBy('razon_social')->get()]); }
 private function datos(Request $r, ?int $id=null): array {
  $rut=strtoupper(preg_replace('/[.\s-]/','',(string)$r->input('rut')));
  if (!preg_match('/^[0-9]{1,8}[0-9K]$/D',$rut)) throw ValidationException::withMessages(['rut'=>'Ingrese un RUT válido.']);
  $n=substr($rut,0,-1); $s=0; $f=2;
  foreach(str_split(strrev($n)) as $d){$s+=(int)$d*$f;$f=$f===7?2:$f+1;}
  $v=11-$s%11; $dv=$v===11?'0':($v===10?'K':(string)$v);
  if (!(int)$n || substr($rut,-1)!==$dv) throw ValidationException::withMessages(['rut'=>'Dígito verificador inválido.']);
  $r->merge(['rut'=>$n.'-'.$dv]);
  $unique=Rule::unique('clientes_facturacion','rut'); if($id!==null)$unique->ignore($id);
  return $r->validate(['rut'=>['required',$unique],'razon_social'=>'required|string|max:150','giro'=>'required|string|max:150','direccion'=>'required|string|max:150','comuna'=>'required|string|max:150','correo'=>'nullable|email|max:254']);
 }
 public function store(Request $r){ DB::table('clientes_facturacion')->insert($this->datos($r)+['activo'=>true,'created_at'=>now(),'updated_at'=>now()]); return back()->with('success','Cliente registrado.'); }
 public function update(Request $r,int $id){abort_unless(DB::table('clientes_facturacion')->where('id',$id)->exists(),404);DB::table('clientes_facturacion')->where('id',$id)->update($this->datos($r,$id)+['updated_at'=>now()]);return back()->with('success','Cliente actualizado.');}
 public function estado(Request $r,int $id){$d=$r->validate(['activo'=>'required|boolean']);abort_unless(DB::table('clientes_facturacion')->where('id',$id)->exists(),404);DB::table('clientes_facturacion')->where('id',$id)->update($d+['updated_at'=>now()]);return back()->with('success','Estado actualizado.');}
}
