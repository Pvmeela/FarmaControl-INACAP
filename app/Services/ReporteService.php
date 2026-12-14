<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ReporteService
{
    public function generar(string $entorno, array $f): array
    {
        abort_unless(in_array($entorno, ['privada','cesfam'], true), 403);
        $tipos = ['inventario'=>'Existencias por ubicación','vencimientos'=>'Vencimientos','movimientos'=>'Movimientos de inventario','transferencias'=>'Transferencias','compras'=>'Órdenes de compra'];
        $tipos += $entorno === 'cesfam' ? ['dispensaciones'=>'Dispensaciones','unidosis'=>'Preparaciones unidosis'] : ['ventas'=>'Ventas'];
        $tipo = $f['tipo'] ?? 'inventario';
        abort_unless(isset($tipos[$tipo]), 403);
        $hoy = now('America/Santiago')->toDateString();
        $limite = now('America/Santiago')->addDays(30)->toDateString();
        $fecha = null;
        $carros = $entorno === 'cesfam' ? DB::table('carros_unidosis as c')->join('ubicaciones as u','u.id','=','c.ubicacion_id')->where('u.entorno',$entorno)->orderBy('u.nombre')->get(['c.id','u.nombre']) : collect();
        if ($tipo === 'unidosis' && !empty($f['carro_id']) && !$carros->contains(fn($c)=>(int)$c->id === (int)$f['carro_id'])) throw ValidationException::withMessages(['carro_id'=>'Carro no disponible.']);
        switch ($tipo) {
            case 'inventario': case 'vencimientos':
                $q = DB::table('stock_ubicaciones as s')->join('lotes as l','l.id','=','s.lote_id')->join('ubicaciones as u','u.id','=','s.ubicacion_id')->join('medicamentos as m','m.id','=','l.medicamento_id')->where('l.entorno',$entorno)->where('u.entorno',$entorno)->where('s.cantidad','>',0)->select('m.nombre','l.numero_lote','u.nombre as ubicacion','l.fecha_vencimiento','s.cantidad')->selectRaw('CASE WHEN l.fecha_vencimiento <= ? THEN ? WHEN l.fecha_vencimiento <= ? THEN ? ELSE ? END as estado',[$hoy,'Vencido',$limite,'Próximo a vencer','Vigente'])->orderBy('l.fecha_vencimiento')->orderBy('s.id');
                if ($tipo === 'vencimientos') $q->whereDate('l.fecha_vencimiento','<=',$limite);
                $cols=['Medicamento','Lote','Ubicación','Vencimiento','Unidades','Estado']; break;
            case 'movimientos':
                $q=DB::table('movimientos_inventario as x')->join('lotes as l','l.id','=','x.lote_id')->join('ubicaciones as u','u.id','=','x.ubicacion_id')->join('medicamentos as m','m.id','=','l.medicamento_id')->where('l.entorno',$entorno)->where('u.entorno',$entorno)->select('x.id','x.created_at','m.nombre','l.numero_lote','u.nombre as ubicacion','x.tipo','x.cantidad','x.stock_anterior','x.stock_posterior');
                $cols=['ID','Fecha Chile','Medicamento','Lote','Ubicación','Tipo','Cantidad','Anterior','Posterior']; $fecha='x.created_at'; break;
            case 'transferencias':
                $q=DB::table('transferencia_inventarios as x')->join('lotes as l','l.id','=','x.lote_id')->join('ubicaciones as o','o.id','=','x.ubicacion_origen_id')->join('ubicaciones as d','d.id','=','x.ubicacion_destino_id')->join('medicamentos as m','m.id','=','l.medicamento_id')->where('x.entorno',$entorno)->where('l.entorno',$entorno)->where('o.entorno',$entorno)->where('d.entorno',$entorno)->select('x.id','x.created_at','m.nombre','l.numero_lote','o.nombre as origen','d.nombre as destino','x.cantidad');
                $cols=['ID','Fecha Chile','Medicamento','Lote','Origen','Destino','Cantidad']; $fecha='x.created_at'; break;
            case 'compras':
                $q=DB::table('ordenes_compra as x')->where('x.entorno',$entorno)->select('x.numero_orden','x.fecha_emision','x.proveedor_id','x.estado','x.total');
                $cols=['Orden','Emisión','ID proveedor','Estado','Total CLP']; $fecha='x.fecha_emision'; break;
            case 'ventas':
                $q=DB::table('ventas as x')->select('x.id','x.fecha_venta','x.tipo_comprobante','x.total'); $cols=['Venta','Fecha Chile','Comprobante','Total CLP']; $fecha='x.fecha_venta'; break;
            case 'dispensaciones':
                $q=DB::table('dispensaciones as x')->join('detalle_dispensaciones as d','d.dispensacion_id','=','x.id')->join('medicamentos as m','m.id','=','d.medicamento_id')->select('x.id','x.fecha_dispensacion','m.nombre','d.cantidad'); $cols=['Dispensación','Fecha Chile','Medicamento','Cantidad']; $fecha='x.fecha_dispensacion'; break;
            case 'unidosis':
                $q=DB::table('preparaciones_unidosis as x')->join('carros_unidosis as c','c.id','=','x.carro_unidosis_id')->join('ubicaciones as u','u.id','=','c.ubicacion_id')->join('detalle_unidosis as d','d.preparacion_unidosis_id','=','x.id')->join('medicamentos as m','m.id','=','d.medicamento_id')->where('u.entorno',$entorno)->join('pacientes as p','p.id','=','x.paciente_id')->join('recetas as r','r.id','=','x.receta_id')->join('lotes as l','l.id','=','d.lote_id')->select('x.id','x.created_at','u.nombre as carro',DB::raw("CONCAT_WS(' ',p.nombres,p.apellidos) as paciente"),'r.codigo_receta as receta','m.nombre as medicamento','l.numero_lote','d.horario','d.cantidad','x.estado'); if (!empty($f['carro_id'])) $q->where('c.id',$f['carro_id']); if (!empty($f['estado'])) $q->where('x.estado',$f['estado']); $cols=['Preparación','Fecha Chile','Carro','Paciente','N.º receta','Medicamento','Lote','Horario Chile','Cantidad','Estado']; $fecha='x.created_at'; break;
        }
        if ($fecha) {
            if ($tipo === 'compras') {
                foreach (['desde'=>'>=','hasta'=>'<='] as $key=>$op) if (!empty($f[$key])) $q->whereDate($fecha,$op,$f[$key]);
            } else {
                if (!empty($f['desde'])) $q->where($fecha,'>=',Carbon::parse($f['desde'],'America/Santiago')->startOfDay()->utc());
                if (!empty($f['hasta'])) $q->where($fecha,'<',Carbon::parse($f['hasta'],'America/Santiago')->addDay()->startOfDay()->utc());
            }
            $q->orderByDesc($fecha)->orderByDesc('x.id');
        }
        $rows=$q->limit(5001)->get();
        if ($rows->count()>5000) throw ValidationException::withMessages(['tipo'=>'Más de 5000 filas. Reduzca el período o consulte al administrador.']);
        $filas=$rows->map(function($r) use ($cols) {
            $v=array_values((array)$r);
            foreach ($cols as $i=>$col) if (in_array($col,['Fecha Chile','Horario Chile'],true) && $v[$i] !== null) $v[$i]=Carbon::parse($v[$i],'UTC')->setTimezone('America/Santiago')->format('Y-m-d H:i:s');
            return $v;
        })->all();
        $totales=[];
        foreach (['Unidades','Cantidad','Total CLP'] as $col) if (($i=array_search($col,$cols,true)) !== false && $tipo !== 'unidosis') $totales[$col]=array_sum(array_column($filas,$i));
        if ($tipo === 'unidosis') foreach (['borrador','preparada','validada','entregada','cancelada'] as $estado) $totales[match($estado){'borrador'=>'Unidades en borrador','preparada'=>'Unidades preparadas','validada'=>'Unidades validadas','entregada'=>'Unidades entregadas','cancelada'=>'Unidades canceladas'}]=array_sum(array_map(fn($v)=>$v[9]===$estado ? $v[8] : 0,$filas));
        foreach ($filas as &$fila) foreach ($cols as $i=>$col) if (in_array($col,['Estado','Comprobante','Tipo'],true) && is_string($fila[$i])) $fila[$i]=mb_convert_case(str_replace('_',' ',$fila[$i]), MB_CASE_TITLE, 'UTF-8');
        unset($fila);
        $f['tipo']=$tipo;
        $nombreEntorno=$entorno==='cesfam'?'Farmacia Asistencial CESFAM':'Farmacia Privada';
        $periodo=$fecha ? 'Período Chile: '.(!empty($f['desde'])?Carbon::parse($f['desde'])->format('d/m/Y'):'Sin inicio').' / '.(!empty($f['hasta'])?Carbon::parse($f['hasta'])->format('d/m/Y'):'Sin fin') : 'Existencias actuales';
        $descripcionFiltros=$tipos[$tipo].' · '.$periodo;
        if ($tipo==='unidosis') $descripcionFiltros.=' · Carro: '.($carros->firstWhere('id',(int)($f['carro_id']??0))->nombre??'Todos').' · Estado: '.(!empty($f['estado'])?ucfirst($f['estado']):'Todos');
        $registros=count($filas).' '.(count($filas)===1?'registro':'registros');
        return ['nombreEntorno'=>$nombreEntorno,'periodo'=>$periodo,'descripcionFiltros'=>$descripcionFiltros,'registros'=>$registros,'carros'=>$carros,'totales'=>$totales,'generado'=>now('America/Santiago')->format('Y-m-d H:i:s'),'tipos'=>$tipos,'tipo'=>$tipo,'titulo'=>$tipos[$tipo],'columnas'=>$cols,'filas'=>$filas,'entorno'=>$entorno,'filtros'=>$f,'historico'=>$fecha!==null];
    }
}
