<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class ExportacionReporteService
{
    public function exportar(array $r, string $formato)
    {
        abort_unless(in_array($formato, ['pdf', 'xlsx'], true), 404);

        $nombre = 'FarmaControl-'
            .$r['tipo'].'-'
            .$r['entorno'].'-'
            .now('America/Santiago')->format('Ymd');

        if ($formato === 'pdf') {

            $pdf = Pdf::loadView('reportes.pdf', ['r' => $r])
                ->setPaper('a4', 'landscape')
                ->setOptions([
                    'isRemoteEnabled' => false,
                    'isPhpEnabled' => false,
                    'isJavascriptEnabled' => false,
                    'defaultFont' => 'DejaVu Sans',
                ]);

            $pdf->render();

            $canvas = $pdf->getDomPDF()->getCanvas();

            $canvas->page_text(
                710,
                568,
                'Página {PAGE_NUM} de {PAGE_COUNT}',
                $pdf->getDomPDF()->getFontMetrics()
                    ->getFont('DejaVu Sans', 'normal'),
                8,
                [0.35, 0.35, 0.35]
            );

            return $pdf->download($nombre.'.pdf');
        }

        $cesfam = $r['entorno'] === 'cesfam';

        $primario = $cesfam ? '594475' : '294E82';
        $pastel = $cesfam ? 'EDE5F7' : 'DCEBFA';
        $fondo = $cesfam ? 'F8F6FC' : 'F4F8FD';
        $borde = $cesfam ? 'E3D9F0' : 'D8E5F2';

        $book = new Spreadsheet();

        try {
            $sheet = $book->getActiveSheet();
            $sheet->setTitle('Reporte');

            $book->getProperties()
                ->setCreator('FarmaControl - INACAP')
                ->setTitle($r['titulo'])
                ->setSubject('Simulación académica')
                ->setDescription(
                    'Reporte académico sin validez legal.'
                );

            $book->getDefaultStyle()
                ->getFont()
                ->setName('Calibri')
                ->setSize(11)
                ->getColor()
                ->setRGB('1F2937');

            $sheet->setShowGridlines(false);

            $cantidad = count($r['columnas']);

            $last = Coordinate::stringFromColumnIndex(
                max(4, $cantidad)
            );

            $lastDatos = Coordinate::stringFromColumnIndex(
                $cantidad
            );


            // Encabezado institucional compacto.

            $sheet->mergeCells('A1:B2');

            $this->logo(
                $sheet,
                'images/logo-farmacontrol.png',
                'A1',
                42
            );

            $this->logo(
                $sheet,
                'images/logo-inacap.png',
                $last.'1',
                28
            );

            $sheet->getRowDimension(1)->setRowHeight(20);
            $sheet->getRowDimension(2)->setRowHeight(20);
            $sheet->getRowDimension(3)->setRowHeight(8);

            $sheet->mergeCells('A4:'.$last.'4');

            $sheet->setCellValueExplicit(
                'A4',
                $r['titulo'],
                DataType::TYPE_STRING
            );

            $sheet->mergeCells('A5:'.$last.'5');

            $sheet->setCellValueExplicit(
                'A5',
                'FARMACONTROL | '.
                    mb_strtoupper($r['nombreEntorno']),
                DataType::TYPE_STRING
            );

            $sheet->getStyle('A4:'.$last.'5')
                ->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $pastel],
                    ],
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => $primario],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'indent' => 1,
                    ],
                ]);

            $sheet->getStyle('A4')->getFont()->setSize(19);
            $sheet->getStyle('A5')->getFont()->setSize(10);

            $sheet->getRowDimension(4)->setRowHeight(34);
            $sheet->getRowDimension(5)->setRowHeight(23);
            $sheet->getRowDimension(6)->setRowHeight(8);

            // Metadatos en dos columnas.

            $mitad = (int) floor(max(4, $cantidad) / 2);

            $colMitad = Coordinate::stringFromColumnIndex(
                $mitad
            );

            $colDerecha = Coordinate::stringFromColumnIndex(
                $mitad + 1
            );

            $fecha = \Carbon\Carbon::parse(
                $r['generado'],
                'America/Santiago'
            )->setTimezone('America/Santiago')
                ->format('d/m/Y H:i:s');

            $metadatos = [
                ['A', $colMitad, 7,
                    'Periodo: '.$r['periodo']],

                [$colDerecha, $last, 7,
                    'Generado: '.$fecha.' (Chile)'],

                ['A', $colMitad, 8,
                    'Registros: '.$r['registros']],

                [$colDerecha, $last, 8,
                    'Entorno: '.$r['nombreEntorno']],
            ];

            foreach ($metadatos as [$a, $b, $f, $texto]) {

                $rango = $a.$f.':'.$b.$f;

                $sheet->mergeCells($rango);

                $sheet->setCellValueExplicit(
                    $a.$f,
                    $texto,
                    DataType::TYPE_STRING
                );

                $sheet->getStyle($rango)
                    ->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => $fondo],
                        ],
                        'borders' => [
                            'outline' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['rgb' => $borde],
                            ],
                        ],
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_CENTER,
                            'wrapText' => true,
                            'indent' => 1,
                        ],
                    ]);

                $sheet->getRowDimension($f)
                    ->setRowHeight(28);
            }

            $sheet->mergeCells('A9:'.$last.'9');

            $sheet->setCellValueExplicit(
                'A9',
                'Filtros aplicados: '.$r['descripcionFiltros'],
                DataType::TYPE_STRING
            );

            $sheet->getStyle('A9')
                ->getAlignment()
                ->setWrapText(true)
                ->setIndent(1);

            $sheet->getRowDimension(9)->setRowHeight(30);

            $sheet->mergeCells('A10:'.$last.'10');

            $sheet->setCellValue(
                'A10',
                'USO ACADÉMICO INACAP · SIMULACIÓN'
            );

            $sheet->getStyle('A10')
                ->getFont()
                ->setBold(true)
                ->setSize(9)
                ->getColor()
                ->setRGB($primario);

            $sheet->getStyle('A10')
                ->getAlignment()
                ->setIndent(1);

            $sheet->getRowDimension(10)->setRowHeight(20);
            $sheet->getRowDimension(11)->setRowHeight(8);

            // Encabezados de la tabla.

            $filaCabecera = 12;
            $filaInicial = 13;

            foreach ($r['columnas'] as $i => $valor) {

                $celda = Coordinate::stringFromColumnIndex(
                    $i + 1
                ).$filaCabecera;

                $sheet->setCellValueExplicit(
                    $celda,
                    $valor,
                    DataType::TYPE_STRING
                );
            }

            $rangoCabecera =
                'A'.$filaCabecera.':'.$lastDatos.$filaCabecera;


            $sheet->getStyle($rangoCabecera)
                ->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 11,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $primario],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                        'indent' => 1,
                    ],
                ]);

            $sheet->getRowDimension($filaCabecera)
                ->setRowHeight(32);

            // Datos del reporte.

            foreach ($r['filas'] as $j => $fila) {

                $numero = $j + $filaInicial;

                foreach ($fila as $i => $v) {

                    $cell = Coordinate::stringFromColumnIndex(
                        $i + 1
                    ).$numero;

                    $col = $r['columnas'][$i];

                    if (
                        $v !== null &&
                        in_array($col, [
                            'Vencimiento',
                            'Emisión',
                            'Fecha Chile',
                            'Horario Chile',
                        ], true)
                    ) {

                        $sheet->setCellValue(
                            $cell,
                            Date::PHPToExcel(
                                new \DateTimeImmutable(
                                    $v,
                                    new \DateTimeZone('UTC')
                                )
                            )
                        );

                        $sheet->getStyle($cell)
                            ->getNumberFormat()
                            ->setFormatCode(
                                in_array($col, [
                                    'Vencimiento',
                                    'Emisión',
                                ], true)
                                    ? 'dd/mm/yyyy'
                                    : 'dd/mm/yyyy hh:mm:ss'
                            );

                    } elseif (
                        $col === 'Total CLP' &&
                        is_numeric($v)
                    ) {

                        $sheet->setCellValue($cell, (float)$v);

                        $sheet->getStyle($cell)
                            ->getNumberFormat()
                            ->setFormatCode(
                                floor((float)$v) == (float)$v
                                    ? '"$"#,##0'
                                    : '"$"#,##0.00'
                            );

                    } elseif (is_int($v) || is_float($v)) {

                        $sheet->setCellValue($cell, $v);

                        $sheet->getStyle($cell)
                            ->getNumberFormat()
                            ->setFormatCode(
                                is_int($v)
                                    ? '#,##0'
                                    : '#,##0.00'
                            );

                    } else {

                        $sheet->setCellValueExplicit(
                            $cell,
                            (string)$v,
                            DataType::TYPE_STRING
                        );
                    }
                }

                $rango = 'A'.$numero.':'.$lastDatos.$numero;

                $sheet->getStyle($rango)->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => [
                            'rgb' => $j % 2 === 0
                                ? 'FFFFFF'
                                : $fondo,
                        ],
                    ],
                    'borders' => [
                        'bottom' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => $borde],
                        ],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                ]);

                $altura = 26;

                foreach ($fila as $valor) {
                    if (mb_strlen((string)$valor) > 45) {
                        $altura = 44;
                    }
                }

                $sheet->getRowDimension($numero)
                    ->setRowHeight($altura);

                foreach ($fila as $i => $valor) {

                    if (
                        mb_strtolower(
                            $r['columnas'][$i]
                        ) !== 'estado'
                    ) {
                        continue;
                    }

                    $estado = mb_strtolower(
                        trim((string)$valor)
                    );

                    $colores = match ($estado) {
                        'vigente', 'activo', 'entregada',
                        'completada', 'recepcionada' =>
                            ['DCFCE7', '166534'],

                        'pendiente', 'preparada',
                        'próximo a vencer' =>
                            ['FFF1DF', '92400E'],

                        'vencido', 'cancelada', 'inactivo' =>
                            ['FEE2E2', '991B1B'],

                        default => [$pastel, $primario],
                    };

                    $celdaEstado =
                        Coordinate::stringFromColumnIndex(
                            $i + 1
                        ).$numero;

                    $sheet->getStyle($celdaEstado)
                        ->applyFromArray([
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => [
                                    'rgb' => $colores[0],
                                ],
                            ],
                            'font' => [
                                'bold' => true,
                                'color' => [
                                    'rgb' => $colores[1],
                                ],
                            ],
                            'alignment' => [
                                'horizontal' =>
                                    Alignment::HORIZONTAL_CENTER,
                            ],
                        ]);
                }
            }

            $ultimaFila = max(
                $filaCabecera,
                count($r['filas']) + $filaCabecera
            );

            if (empty($r['filas'])) {

                $sheet->mergeCells(
                    'A13:'.$lastDatos.'13'
                );

                $sheet->setCellValue(
                    'A13',
                    'No se encontraron registros.'
                );
            }

            $sheet->setAutoFilter(
                'A'.$filaCabecera.':'.$lastDatos.$ultimaFila
            );

            $sheet->freezePane('A13');

            // Totales.

            $n = max(15, $ultimaFila + 2);

            foreach ($r['totales'] as $label => $valor) {

                $sheet->setCellValueExplicit(
                    'A'.$n,
                    $label,
                    DataType::TYPE_STRING
                );

                if (is_numeric($valor)) {

                    $sheet->setCellValue(
                        'B'.$n,
                        (float)$valor
                    );

                } else {

                    $sheet->setCellValueExplicit(
                        'B'.$n,
                        (string)$valor,
                        DataType::TYPE_STRING
                    );
                }

                if (
                    $label === 'Total CLP' &&
                    is_numeric($valor)
                ) {

                    $sheet->getStyle('B'.$n)
                        ->getNumberFormat()
                        ->setFormatCode(
                            floor((float)$valor) == (float)$valor
                                ? '"$"#,##0'
                                : '"$"#,##0.00'
                        );
                }

                $sheet->getStyle('A'.$n.':B'.$n)
                    ->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'color' => ['rgb' => $primario],
                        ],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => $pastel],
                        ],
                    ]);

                if (is_numeric($valor) && $label !== 'Total CLP') {

                    $sheet->getStyle('B'.$n)
                        ->getNumberFormat()
                        ->setFormatCode(
                            floor((float)$valor) == (float)$valor
                                ? '#,##0'
                                : '#,##0.00'
                        );
                }

                $sheet->getStyle('B'.$n)
                    ->getFont()
                    ->setSize(15);

                $sheet->getStyle('A'.$n.':B'.$n)
                    ->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER);

                $sheet->getRowDimension($n)
                    ->setRowHeight(32);

                $n++;
            }

            $n += 2;

            $sheet->mergeCells('A'.$n.':'.$last.$n);

            $sheet->setCellValue(
                'A'.$n,
                'Documento exclusivamente académico de INACAP. '
                .'Simulación sin validez legal.'
            );

            $sheet->getStyle('A'.$n)
                ->getFont()
                ->setItalic(true)
                ->setSize(9);

            $sheet->getStyle('A'.$n)
                ->getAlignment()
                ->setWrapText(true);

            $sheet->getRowDimension($n)->setRowHeight(30);


            // Anchos según el contenido de cada columna.

            for ($i = 1; $i <= max(4, $cantidad); $i++) {

                $letra = Coordinate::stringFromColumnIndex($i);

                $titulo = mb_strtolower(
                    $r['columnas'][$i - 1] ?? ''
                );

                $ancho = match (true) {

                    str_contains($titulo, 'medicamento'),
                    str_contains($titulo, 'ubicación'),
                    str_contains($titulo, 'paciente'),
                    str_contains($titulo, 'proveedor') => 30,

                    str_contains($titulo, 'observación'),
                    str_contains($titulo, 'descripción') => 38,

                    str_contains($titulo, 'fecha'),
                    str_contains($titulo, 'horario') => 23,

                    str_contains($titulo, 'lote') => 22,

                    str_contains($titulo, 'vencimiento') => 19,

                    str_contains($titulo, 'unidades'),
                    str_contains($titulo, 'cantidad'),
                    str_contains($titulo, 'stock') => 15,

                    str_contains($titulo, 'estado') => 19,

                    default => 23,
                };

                $sheet->getColumnDimension($letra)
                    ->setWidth($ancho);
            }

            // Evitar que el logo institucional quede recortado.
            $dimensionLogo = $sheet->getColumnDimension($last);

            $dimensionLogo->setWidth(
                max(23, $dimensionLogo->getWidth())
            );

            // Abrir el documento desde el encabezado.
            $sheet->setSelectedCell('A1');
            $sheet->getSheetView()->setZoomScale(90);

            $sheet->getPageSetup()
                ->setOrientation('landscape')
                ->setPaperSize(
                    \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4
                )
                ->setFitToWidth(1)
                ->setFitToHeight(0)
                ->setRowsToRepeatAtTopByStartAndEnd(12, 12);

            $sheet->getHeaderFooter()->setOddFooter(
                '&LFarmaControl - Uso académico INACAP'
                .'&RPágina &P de &N'
            );

            // Generar antes de devolver la respuesta.
            // Permite detectar errores de generación en Auditoría.

            $temporal = tempnam(
                sys_get_temp_dir(),
                'farmacontrol_'
            );

            if ($temporal === false) {
                throw new \RuntimeException(
                    'No se pudo generar el archivo temporal.'
                );
            }

            try {

                (new Xlsx($book))->save($temporal);

                return response()->download(
                    $temporal,
                    $nombre.'.xlsx',
                    [
                        'Content-Type' =>
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'Cache-Control' => 'private, no-store',
                    ]
                )->deleteFileAfterSend(true);

            } catch (\Throwable $e) {

                @unlink($temporal);
                throw $e;
            }

        } finally {

            $book->disconnectWorksheets();
        }
    }

    private function logo(
        $sheet,
        string $archivo,
        string $celda,
        int $altura
    ): void {

        $ruta = public_path($archivo);

        if (!is_file($ruta)) {
            return;
        }

        $imagen = new Drawing();

        $imagen->setPath($ruta);
        $imagen->setHeight($altura);
        $imagen->setCoordinates($celda);
        $imagen->setOffsetX(8);
        $imagen->setOffsetY(5);
        $imagen->setWorksheet($sheet);
    }
}
