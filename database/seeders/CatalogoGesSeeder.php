<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class CatalogoGesSeeder extends Seeder
{
    public function run(): void
    {
        $catalogo = json_decode(file_get_contents(database_path('data/ges90.json')), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($catalogo) {
            foreach ($catalogo as $fila) {
                if (DB::table('programas_salud')->where('codigo_ges', $fila['codigo_ges'])->exists()) continue;
                $existente = DB::table('programas_salud')->where('tipo', 'GES')->where('nombre', $fila['nombre'])->first();
                if ($existente) {
                    if ($existente->codigo_ges === null) DB::table('programas_salud')->where('id', $existente->id)->update(['codigo_ges'=>$fila['codigo_ges'], 'fuente'=>'MINSAL — LEP', 'updated_at'=>now()]);
                    continue;
                }
                DB::table('programas_salud')->insert($fila + ['tipo'=>'GES','activo'=>true,'fuente'=>'MINSAL — LEP','created_at'=>now(),'updated_at'=>now()]);
            }
        });
    }
}
