<?php
namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class ExportacionReporteService
{
    public function exportar(array $r,string $formato)
    {
        $nombre='FarmaControl-'.$r['tipo'].'-'.$r['entorno'].'-'.now()->format('Ymd');
        if ($formato==='pdf') return Pdf::loadView('reportes.pdf',['r'=>$r])->setPaper('a4','landscape')->download($nombre.'.pdf');
        return response()->streamDownload(function() use ($r) {
            $book=new Spreadsheet(); $sheet=$book->getActiveSheet(); $sheet->setTitle('Reporte');
            $sheet->setCellValue('A1','FarmaControl · '.$r['titulo']);
            $sheet->setCellValue('A2','Simulación académica · '.$r['nombreEntorno']);
            $sheet->setCellValue('A3',$r['periodo']);
            $sheet->setCellValue('A4','Generado (Chile): '.\Carbon\Carbon::parse($r['generado'])->format('d/m/Y H:i:s'));
            foreach ($r['columnas'] as $i=>$v) $sheet->setCellValue(Coordinate::stringFromColumnIndex($i+1).'5',$v);
            foreach ($r['filas'] as $j=>$fila) foreach ($fila as $i=>$v) {
                $cell=Coordinate::stringFromColumnIndex($i+1).($j+6);
                $col=$r['columnas'][$i];
                if ($v !== null && in_array($col,['Vencimiento','Emisión','Fecha Chile','Horario Chile'],true)) {
                    $sheet->setCellValue($cell,Date::PHPToExcel(new \DateTimeImmutable($v,new \DateTimeZone('UTC'))));
                    $sheet->getStyle($cell)->getNumberFormat()->setFormatCode(in_array($col,['Vencimiento','Emisión'])?'dd/mm/yyyy':'dd/mm/yyyy hh:mm:ss');
                } elseif ($col==='Total CLP' && is_numeric($v)) {
                    $sheet->setCellValue($cell,(float)$v); $sheet->getStyle($cell)->getNumberFormat()->setFormatCode(floor((float)$v)==(float)$v?'"$"#,##0':'"$"#,##0.00');
                } elseif (is_int($v)||is_float($v)) $sheet->setCellValue($cell,$v);
                else $sheet->setCellValueExplicit($cell,(string)$v,DataType::TYPE_STRING);
            }
            $last=Coordinate::stringFromColumnIndex(count($r['columnas']));
            $sheet->getStyle('A5:'.$last.'5')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A5:'.$last.'5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($r['entorno']==='cesfam'?'426B35':'1C388A');
            for($i=1;$i<=4;$i++) $sheet->mergeCells('A'.$i.':'.$last.$i);
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
            $n=count($r['filas'])+7;
            foreach ($r['totales'] as $label=>$valor) { $sheet->setCellValue('A'.$n,$label); $sheet->setCellValue('B'.$n,$valor); if ($label==='Total CLP') $sheet->getStyle('B'.$n)->getNumberFormat()->setFormatCode(floor((float)$valor)==(float)$valor?'"$"#,##0':'"$"#,##0.00'); $sheet->getStyle('A'.$n.':B'.$n)->getFont()->setBold(true); $n++; }
            $sheet->setCellValue('A'.$n,'Filtros: '.$r['descripcionFiltros']);
            $sheet->mergeCells('A'.$n.':'.$last.$n);
            $sheet->setAutoFilter('A5:'.$last.max(5,count($r['filas'])+5)); $sheet->freezePane('A6');
            for($i=1;$i<=count($r['columnas']);$i++) $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(25);
            (new Xlsx($book))->save('php://output'); $book->disconnectWorksheets();
        },$nombre.'.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
