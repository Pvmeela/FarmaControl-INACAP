<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class LimpiarCatalogoGesSeeder extends Seeder {
 public function run(): void {
  $cantidad = DB::transaction(function () {
   $ids = DB::table('programas_salud')->where('tipo','GES')->where('descripcion','Catálogo GES 2025-2028. Uso académico.')->where('nombre','like','GES % - %')->lockForUpdate()->pluck('id');
   $total = 0;
   foreach ($ids as $id) {
    foreach (['paciente_programa','programa_medicamento','dispensaciones'] as $tabla) {
     if (DB::table($tabla)->where('programa_id',$id)->exists()) continue 2;
    }
    $total += DB::table('programas_salud')->where('id',$id)->delete();
   }
   return $total;
  });
  $this->command?->info("Programas de catálogo sin uso retirados: $cantidad");
 }
}
