<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MedicamentoController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\MovimientoInventarioController;
use App\Http\Controllers\TransferenciaInventarioController;
use App\Http\Controllers\VentaController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\ConvenioController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\RecetaController;
use App\Http\Controllers\DispensacionController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\ProgramaSaludController;
use App\Http\Controllers\CanastaMedicamentoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\OrdenCompraController;
use App\Http\Controllers\ReposicionStockController;
use App\Http\Controllers\CarroParoController;

/*
|--------------------------------------------------------------------------
| Página principal de FarmaControl
|--------------------------------------------------------------------------
*/

Route::get('/', function (Request $request) {
    if (!auth()->check()) {
        return redirect()->route('login');
    }

    $rol = $request->user()->rol?->nombre;

    if ($rol === 'Vendedor') {
        $request->session()->put('entorno', 'privada');

        return redirect()->route('dashboard');
    }

    if ($rol === 'Personal Clinico') {
        $request->session()->put('entorno', 'cesfam');

        return redirect()->route('dashboard');
    }

    return Inertia::render('Inicio');
})->middleware(['cache.sensible', 'usuario.activo'])
  ->name('inicio');

/*
|--------------------------------------------------------------------------
| Selección del entorno de trabajo
|--------------------------------------------------------------------------
|
| Farmacia Privada y Farmacia Asistencial (CESFAM).
| La selección no modifica roles ni permisos.
|
*/

Route::get('/seleccionar-entorno/{entorno}', function (
    Request $request,
    string $entorno
) {
    abort_unless(
        in_array($entorno, ['privada', 'cesfam'], true),
        404
    );

    $rol = $request->user()->rol?->nombre;

    $entornosPermitidos = match ($rol) {
        'Administrador',
        'Quimico Farmaceutico',
        'Tecnico en Farmacia' => ['privada', 'cesfam'],
        'Vendedor' => ['privada'],
        'Personal Clinico' => ['cesfam'],
        default => [],
    };

    abort_unless(
        in_array($entorno, $entornosPermitidos, true),
        403,
        'Tu rol no tiene acceso a este entorno.'
    );

    $request->session()->put('entorno', $entorno);

    Inertia::clearHistory();

    return redirect()->route('dashboard');

})->middleware(['cache.sensible', 'auth', 'usuario.activo'])
  ->name('seleccionar.entorno');

/*
|--------------------------------------------------------------------------
| Autenticación
|--------------------------------------------------------------------------
*/

Route::middleware(['cache.sensible', 'guest'])->group(function () {

    Route::get('/login', [
        LoginController::class,
        'mostrarLogin'
    ])->name('login');

    Route::post('/login', [
        LoginController::class,
        'iniciarSesion'
    ])
        ->middleware('throttle:5,1')
        ->name('login.attempt');

});

/*
|--------------------------------------------------------------------------
| Rutas protegidas
|--------------------------------------------------------------------------
|
| Solo pueden acceder usuarios autenticados,
| con una cuenta activa y un rol asignado.
|
*/

Route::middleware([
    'cache.sensible',
    'auth',
    'usuario.activo'
])->group(function () {

    // Consulta de medicamentos sujetos a control especial.
    Route::get('/medicamentos-controlados', [
        \App\Http\Controllers\MedicamentoControladoController::class,
        'index'
    ])->middleware(
        'rol:Administrador,Quimico Farmaceutico,Tecnico en Farmacia'
    )->name('medicamentos-controlados.index');

    Route::get('/auditoria', [
        \App\Http\Controllers\AuditoriaController::class,
        'index'
    ])->middleware(
        'rol:Administrador,Quimico Farmaceutico'
    )->name('auditoria.index');

    Route::middleware(['entorno:privada','rol:Administrador,Quimico Farmaceutico'])->prefix('clientes-comerciales')->group(function () {
        Route::get('/', [\App\Http\Controllers\ClienteComercialController::class,'index']);
        Route::post('/', [\App\Http\Controllers\ClienteComercialController::class,'store']);
        Route::get('/{id}/detalle', [\App\Http\Controllers\ClienteComercialController::class,'detalle'])->whereNumber('id');

        Route::put('/{id}', [\App\Http\Controllers\ClienteComercialController::class,'update'])->whereNumber('id');
        Route::patch('/{id}/estado', [\App\Http\Controllers\ClienteComercialController::class,'estado'])->whereNumber('id');
    });

    Route::middleware(['entorno:privada','rol:Administrador,Quimico Farmaceutico'])->prefix('clientes-facturacion')->group(function () {
        Route::get('/', [\App\Http\Controllers\ClienteFacturacionController::class,'index']);
        Route::post('/', [\App\Http\Controllers\ClienteFacturacionController::class,'store']);
        Route::put('/{id}', [\App\Http\Controllers\ClienteFacturacionController::class,'update'])->whereNumber('id');
        Route::patch('/{id}/estado', [\App\Http\Controllers\ClienteFacturacionController::class,'estado'])->whereNumber('id');
    });

    // Caja diaria exclusiva de Farmacia Privada.
    Route::middleware([
        "entorno:privada",
        "rol:Administrador,Quimico Farmaceutico,Tecnico en Farmacia,Vendedor"
    ])->prefix("caja")->name("caja.")->group(function () {
        Route::get("/", [CajaController::class, "index"])->name("index");
        Route::post("/abrir", [CajaController::class, "abrir"])->name("abrir");
        Route::get("/{caja}/reporte", [CajaController::class, "reporte"])->whereNumber("caja")->name("reporte");
        Route::post("/{caja}/cerrar", [CajaController::class, "cerrar"])
            ->whereNumber("caja")->name("cerrar");
    });

    // FC-CONVENIOS-RUTAS
    // Beneficios comerciales exclusivos de farmacia privada.

    Route::middleware([
        'entorno:privada',
        'rol:Administrador,Quimico Farmaceutico'
    ])->prefix('convenios')->name('convenios.')->group(function () {

        Route::get('/', [
            ConvenioController::class,
            'index'
        ])->name('index');

        Route::post('/', [
            ConvenioController::class,
            'store'
        ])->name('store');

        Route::put('/{convenio}', [
            ConvenioController::class,
            'update'
        ])->whereNumber('convenio')
            ->name('update');

        Route::patch('/{convenio}/estado', [
            ConvenioController::class,
            'cambiarEstado'
        ])->whereNumber('convenio')
            ->name('estado');

        Route::post('/{convenio}/pacientes', [
            ConvenioController::class,
            'asignarPaciente'
        ])->whereNumber('convenio')
            ->name('pacientes.store');

        Route::patch('/{convenio}/pacientes/{paciente}/estado', [
            ConvenioController::class,
            'estadoPaciente'
        ])->whereNumber('convenio')
            ->whereNumber('paciente')
            ->name('pacientes.estado');

    });

    Route::middleware(['entorno:cesfam', 'rol:Administrador,Quimico Farmaceutico,Tecnico en Farmacia'])->prefix('carros-unidosis')->name('carros-unidosis.')->group(function () {
        Route::get('/', [\App\Http\Controllers\CarroUnidosisController::class, 'index'])->name('index');
        Route::post('/preparaciones', [\App\Http\Controllers\CarroUnidosisController::class, 'preparar'])->name('preparar');
    });
    Route::middleware(['entorno:cesfam', 'rol:Administrador,Quimico Farmaceutico'])->post('/carros-unidosis', [\App\Http\Controllers\CarroUnidosisController::class, 'store'])->name('carros-unidosis.store');
    Route::middleware(['entorno:cesfam', 'rol:Quimico Farmaceutico'])->prefix('carros-unidosis')->name('carros-unidosis.')->group(function () {
        Route::post('/{preparacion}/validar', [\App\Http\Controllers\CarroUnidosisController::class, 'validar'])->whereNumber('preparacion')->name('validar');
        Route::post('/{preparacion}/entregar', [\App\Http\Controllers\CarroUnidosisController::class, 'entregar'])->whereNumber('preparacion')->name('entregar');
        Route::post('/{preparacion}/cancelar', [\App\Http\Controllers\CarroUnidosisController::class, 'cancelar'])->whereNumber('preparacion')->name('cancelar');
    });

    Route::middleware('rol:Administrador,Quimico Farmaceutico')->group(function () {
        Route::get('/reportes', [\App\Http\Controllers\ReporteController::class, 'index'])->name('reportes.index');
        Route::get('/reportes/exportar/{formato}', [\App\Http\Controllers\ReporteController::class, 'exportar'])->name('reportes.exportar');
    });


    // Carros de paro: simulación exclusiva de CESFAM.
    Route::middleware([
        'entorno:cesfam',
        'rol:Administrador,Quimico Farmaceutico,Tecnico en Farmacia'
    ])->prefix('carros-paro')->name('carros-paro.')->group(function () {

        Route::get('/{carro}/pdf', [
            \App\Http\Controllers\CarroParoDocumentoController::class,
            'ficha',
        ])->whereNumber('carro')->name('pdf');

        Route::get('/{carro}/revisiones/{revision}/pdf', [
            \App\Http\Controllers\CarroParoDocumentoController::class,
            'revision',
        ])->whereNumber(['carro', 'revision'])->name('revision.pdf');

        Route::get('/{carro}/reposiciones/{reposicion}/pdf', [
            \App\Http\Controllers\CarroParoDocumentoController::class,
            'reposicion',
        ])->whereNumber(['carro', 'reposicion'])->name('reposicion.pdf');

        Route::get('/{carro}/usos/{uso}/pdf', [
            \App\Http\Controllers\CarroParoDocumentoController::class,
            'utilizacion',
        ])->whereNumber(['carro', 'uso'])->name('uso.pdf');


        Route::get('/', [CarroParoController::class, 'index'])
            ->name('index');

        Route::post('/{carro}/reponer', [CarroParoController::class, 'reponer'])
            ->whereNumber('carro')->name('reponer');

        Route::post('/{carro}/usos', [CarroParoController::class, 'registrarUso'])
            ->whereNumber('carro')->name('usos');

        Route::post('/{carro}/revisiones', [
            CarroParoController::class,
            'registrarRevision'
        ])->whereNumber('carro')->name('revisiones');
    });

    Route::middleware([
        'entorno:cesfam',
        'rol:Administrador,Quimico Farmaceutico'
    ])->prefix('carros-paro')->name('carros-paro.')->group(function () {

        Route::post('/', [CarroParoController::class, 'store'])
            ->name('store');

        Route::put('/{carro}', [CarroParoController::class, 'update'])
            ->whereNumber('carro')->name('update');

        Route::post('/{carro}/medicamentos', [CarroParoController::class, 'configurarMedicamento'])
            ->whereNumber('carro')->name('medicamentos');

        Route::patch('/{carro}/estado', [CarroParoController::class, 'cambiarEstado'])
            ->whereNumber('carro')->name('estado');
    });



    /*
    |--------------------------------------------------------------------------
    | Reposición y diferencias de stock
    |--------------------------------------------------------------------------
    |
    | Disponible en Farmacia Privada y CESFAM.
    | La resolución de ajustes está restringida al Administrador
    | y al Químico Farmacéutico.
    |
    */

    Route::middleware(
        'rol:Administrador,Quimico Farmaceutico,Tecnico en Farmacia'
    )->group(function () {

        Route::get('/reposicion-stock', [
            ReposicionStockController::class,
            'index'
        ])->name('reposicion-stock.index');

        Route::post('/reposicion-stock/reponer', [
            ReposicionStockController::class,
            'reponer'
        ])->name('reposicion-stock.reponer');

        Route::post('/reposicion-stock/conteos', [
            ReposicionStockController::class,
            'registrarConteo'
        ])->name('reposicion-stock.conteos');

    });

    Route::middleware(
        'rol:Administrador,Quimico Farmaceutico'
    )->group(function () {

        Route::patch('/reposicion-stock/ajustes/{ajuste}/resolver', [
            ReposicionStockController::class,
            'resolver'
        ])->whereNumber('ajuste')
            ->name('reposicion-stock.resolver');

    });

    /*
    |--------------------------------------------------------------------------
    | Gestión de proveedores y órdenes de compra
    |--------------------------------------------------------------------------
    |
    | Disponible en ambos entornos.
    | Los permisos dependen del rol del usuario autenticado.
    |
    */

    Route::middleware(
        'rol:Administrador,Quimico Farmaceutico,Tecnico en Farmacia'
    )->group(function () {

        // Consultar proveedores.

        Route::get('/proveedores', [
            ProveedorController::class,
            'index'
        ])->name('proveedores.index');

        // Consultar órdenes de compra.

        Route::get('/ordenes-compra', [
            OrdenCompraController::class,
            'index'
        ])->name('ordenes-compra.index');

        // Registrar recepción de medicamentos.

        Route::post('/ordenes-compra/{orden}/recepcionar', [
            OrdenCompraController::class,
            'recepcionar'
        ])->whereNumber('orden')
            ->name('ordenes-compra.recepcionar');

    });

    Route::middleware(
        'rol:Administrador,Quimico Farmaceutico'
    )->group(function () {

        // Registrar proveedores.

        Route::post('/proveedores', [
            ProveedorController::class,
            'store'
        ])->name('proveedores.store');

        // Actualizar proveedores.

        Route::put('/proveedores/{proveedor}', [
            ProveedorController::class,
            'update'
        ])->name('proveedores.update');

        // Activar o desactivar proveedores.

        Route::patch('/proveedores/{proveedor}/estado', [
            ProveedorController::class,
            'cambiarEstado'
        ])->name('proveedores.estado');

        // Crear órdenes de compra.

        Route::post('/ordenes-compra', [
            OrdenCompraController::class,
            'store'
        ])->name('ordenes-compra.store');

        // Emitir órdenes de compra.

        Route::patch('/ordenes-compra/{orden}/emitir', [
            OrdenCompraController::class,
            'emitir'
        ])->whereNumber('orden')
            ->name('ordenes-compra.emitir');

        // Cancelar órdenes de compra.

        Route::patch('/ordenes-compra/{orden}/cancelar', [
            OrdenCompraController::class,
            'cancelar'
        ])->whereNumber('orden')
            ->name('ordenes-compra.cancelar');

    });

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [
        DashboardController::class,
        'index'
    ])->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Gestión de medicamentos - RF-05
    |--------------------------------------------------------------------------
    |
    | Disponible en ambos entornos.
    |
    */

    Route::get('/medicamentos', [
        MedicamentoController::class,
        'index'
    ])->name('medicamentos.index');

    /*
    |--------------------------------------------------------------------------
    | Administración de medicamentos
    |--------------------------------------------------------------------------
    |
    | Acceso exclusivo para Administrador y Químico Farmacéutico.
    |
    */

    Route::middleware(
        'rol:Administrador,Quimico Farmaceutico'
    )->group(function () {

        Route::post('/medicamentos', [
            MedicamentoController::class,
            'store'
        ])->name('medicamentos.store');

        Route::put('/medicamentos/{medicamento}', [
            MedicamentoController::class,
            'update'
        ])->name('medicamentos.update');

        Route::patch('/medicamentos/{medicamento}/estado', [
            MedicamentoController::class,
            'cambiarEstado'
        ])->name('medicamentos.estado');

    });

    /*
    |--------------------------------------------------------------------------
    | Gestión de lotes - RF-07 y RF-08
    |--------------------------------------------------------------------------
    |
    | Disponible en Farmacia Privada y CESFAM.
    |
    */

    Route::get('/lotes', [
        LoteController::class,
        'index'
    ])->name('lotes.index');

    Route::post('/lotes', [
        LoteController::class,
        'store'
    ])->name('lotes.store');

    /*
    |--------------------------------------------------------------------------
    | Movimientos de inventario y FEFO
    |--------------------------------------------------------------------------
    */

    Route::get('/movimientos', [
        MovimientoInventarioController::class,
        'index'
    ])->name('movimientos.index');

    Route::post('/movimientos', [
        MovimientoInventarioController::class,
        'store'
    ])->name('movimientos.store');

    /*
    |--------------------------------------------------------------------------
    | Transferencias de inventario
    |--------------------------------------------------------------------------
    |
    | Disponible en Farmacia Privada y CESFAM.
    |
    */

    Route::middleware(
        'rol:Administrador,Quimico Farmaceutico,Tecnico en Farmacia'
    )->group(function () {

        Route::get('/transferencias', [
            TransferenciaInventarioController::class,
            'index'
        ])->name('transferencias.index');

        Route::post('/transferencias', [
            TransferenciaInventarioController::class,
            'store'
        ])->name('transferencias.store');

    });

    /*
    |--------------------------------------------------------------------------
    | Ventas simuladas - RF-10
    |--------------------------------------------------------------------------
    |
    | Exclusivo de Farmacia Privada.
    | Comprobantes académicos sin validez tributaria.
    | Sin conexión con el SII.
    |
    */

    Route::middleware('entorno:privada')->group(function () {

        // Consultar historial de ventas.

        Route::get('/ventas', [
            VentaController::class,
            'index'
        ])->name('ventas.index');

        Route::post('/ventas/buscar-paciente', [
            VentaController::class,
            'buscarPaciente'
        ])->middleware('throttle:30,1')
          ->name('ventas.buscar-paciente');

        // Registrar venta simulada.

        Route::post('/ventas', [
            VentaController::class,
            'store'
        ])->name('ventas.store');

        // Mostrar boleta o factura simulada.

        Route::get('/ventas/{venta}/comprobante', [
            VentaController::class,
            'comprobante'
        ])->name('ventas.comprobante');

        // Visualizar e imprimir comprobante PDF.

        Route::get('/ventas/{venta}/pdf', [
            VentaController::class,
            'verPdf'
        ])->name('ventas.pdf');

        // Descargar comprobante PDF.

        Route::get('/ventas/{venta}/pdf/descargar', [
            VentaController::class,
            'descargarPdf'
        ])->name('ventas.pdf.descargar');

    });

    /*
    |--------------------------------------------------------------------------
    | Pacientes simulados - RF-15
    |--------------------------------------------------------------------------
    |
    | Exclusivo de Farmacia Asistencial (CESFAM).
    |
    */

    Route::middleware('entorno:cesfam')->group(function () {

        // Consultar pacientes.

        Route::get('/pacientes', [
            PacienteController::class,
            'index'
        ])->name('pacientes.index');

        // Registrar pacientes.

        Route::post('/pacientes', [
            PacienteController::class,
            'store'
        ])->name('pacientes.store');

        // Actualizar datos y antecedentes de alergias.

        Route::put('/pacientes/{paciente}', [
            PacienteController::class,
            'update'
        ])->name('pacientes.update');

        // Activar o desactivar pacientes.

        Route::patch('/pacientes/{paciente}/estado', [
            PacienteController::class,
            'cambiarEstado'
        ])->name('pacientes.estado');

    });

    /*
    |--------------------------------------------------------------------------
    | Programas de salud GES/AUGE y pacientes crónicos
    |--------------------------------------------------------------------------
    |
    | Exclusivo de Farmacia Asistencial (CESFAM).
    | Acceso para Administrador y Químico Farmacéutico.
    | Programas y beneficiarios de simulación académica.
    |
    */

    Route::middleware([
        'entorno:cesfam',
        'rol:Administrador,Quimico Farmaceutico'
    ])->group(function () {

        // Consultar programas de salud y beneficiarios.

        Route::get('/programas-salud', [
            ProgramaSaludController::class,
            'index'
        ])->name('programas-salud.index');

        // Registrar programas de salud.

        Route::post('/programas-salud', [
            ProgramaSaludController::class,
            'store'
        ])->name('programas-salud.store');

        // Incorporar pacientes a un programa.

        Route::post('/programas-salud/asignar', [
            ProgramaSaludController::class,
            'asignar'
        ])->name('programas-salud.asignar');

        // Activar o desactivar la participación de un paciente.

        Route::patch(
            '/programas-salud/{programa}/pacientes/{paciente}/estado',
            [
                ProgramaSaludController::class,
                'cambiarEstado'
            ]
        )->name('programas-salud.estado');

        /*
        |--------------------------------------------------------------------------
        | Canastas de medicamentos GES/AUGE y crónicos
        |--------------------------------------------------------------------------
        |
        | Administración de medicamentos, cobertura,
        | cuotas y períodos de entrega.
        |
        */

        // Incorporar medicamentos a una canasta.

        Route::post(
            '/programas-salud/{programa}/medicamentos',
            [
                CanastaMedicamentoController::class,
                'store'
            ]
        )->name('canastas.store');

        // Actualizar cuotas, períodos y cobertura.

        Route::put(
            '/programas-salud/{programa}/medicamentos/{medicamento}',
            [
                CanastaMedicamentoController::class,
                'update'
            ]
        )->name('canastas.update');

        // Activar o desactivar medicamentos de una canasta.

        Route::patch(
            '/programas-salud/{programa}/medicamentos/{medicamento}/estado',
            [
                CanastaMedicamentoController::class,
                'cambiarEstado'
            ]
        )->name('canastas.estado');

    });

    /*
    |--------------------------------------------------------------------------
    | Recetas farmacéuticas - RF-13
    |--------------------------------------------------------------------------
    |
    | Disponible en ambos entornos.
    | Documentos académicos sin validez legal ni clínica.
    |
    */

    // Consultar recetas.

    Route::get('/recetas', [
        RecetaController::class,
        'index'
    ])->name('recetas.index');

    Route::post('/recetas/buscar-paciente', [
        RecetaController::class,
        'buscarPaciente'
    ])->middleware('throttle:30,1')
      ->name('recetas.buscar-paciente');


    // Registrar recetas simuladas.

    Route::post('/recetas', [
        RecetaController::class,
        'store'
    ])->name('recetas.store');

    // Visualizar e imprimir receta PDF.

    Route::get('/recetas/{receta}/pdf', [
        RecetaController::class,
        'verPdf'
    ])->name('recetas.pdf');

    // Descargar receta PDF.

    Route::get('/recetas/{receta}/pdf/descargar', [
        RecetaController::class,
        'descargarPdf'
    ])->name('recetas.pdf.descargar');

    /*
    |--------------------------------------------------------------------------
    | Dispensaciones asistenciales - RF-16
    |--------------------------------------------------------------------------
    |
    | Exclusivo de Farmacia Asistencial (CESFAM).
    |
    | Roles autorizados:
    | - Administrador.
    | - Químico Farmacéutico.
    | - Técnico en Farmacia.
    |
    */

    Route::middleware('entorno:cesfam')->group(function () {

        // Consultar dispensaciones.

        Route::get('/dispensaciones', [
            DispensacionController::class,
            'index'
        ])
            ->middleware(
                'rol:Administrador,Quimico Farmaceutico,Tecnico en Farmacia'
            )
            ->name('dispensaciones.index');

        Route::post('/dispensaciones/buscar-paciente', [
            DispensacionController::class,
            'buscarPaciente'
        ])
            ->middleware([
                'rol:Administrador,Quimico Farmaceutico,Tecnico en Farmacia',
                'throttle:30,1',
            ])
            ->name('dispensaciones.buscar-paciente');

        // Registrar dispensaciones.

        Route::post('/dispensaciones', [
            DispensacionController::class,
            'store'
        ])
            ->middleware(
                'rol:Administrador,Quimico Farmaceutico,Tecnico en Farmacia'
            )
            ->name('dispensaciones.store');

        // Visualizar e imprimir comprobante PDF.

        Route::get('/dispensaciones/{dispensacion}/pdf', [
            DispensacionController::class,
            'verPdf'
        ])
            ->middleware(
                'rol:Administrador,Quimico Farmaceutico,Tecnico en Farmacia'
            )
            ->name('dispensaciones.pdf');

        // Descargar comprobante PDF.

        Route::get('/dispensaciones/{dispensacion}/pdf/descargar', [
            DispensacionController::class,
            'descargarPdf'
        ])
            ->middleware(
                'rol:Administrador,Quimico Farmaceutico,Tecnico en Farmacia'
            )
            ->name('dispensaciones.pdf.descargar');

    });

    /*
    |--------------------------------------------------------------------------
    | Administración de usuarios y roles
    |--------------------------------------------------------------------------
    |
    | Disponible en ambos entornos.
    | Acceso exclusivo para el Administrador.
    |
    | Permite:
    | - Consultar usuarios.
    | - Registrar usuarios.
    | - Editar datos y roles.
    | - Actualizar contraseñas.
    | - Activar y desactivar cuentas.
    |
    | No se eliminan usuarios para conservar la trazabilidad.
    |
    */

    Route::middleware('rol:Administrador')->group(function () {

        // Consultar usuarios y roles.

        Route::get('/usuarios', [
            UsuarioController::class,
            'index'
        ])->name('usuarios.index');

        // Registrar nuevos usuarios.

        Route::post('/usuarios', [
            UsuarioController::class,
            'store'
        ])->name('usuarios.store');

        // Actualizar datos, contraseña y rol.

        Route::put('/usuarios/{usuario}', [
            UsuarioController::class,
            'update'
        ])->name('usuarios.update');

        // Activar o desactivar una cuenta.

        Route::patch('/usuarios/{usuario}/estado', [
            UsuarioController::class,
            'cambiarEstado'
        ])->name('usuarios.estado');

    });

});

/*
|--------------------------------------------------------------------------
| Cierre de sesión
|--------------------------------------------------------------------------
|
| Disponible para cualquier usuario autenticado,
| incluso si su cuenta fue desactivada.
|
*/

Route::middleware(['cache.sensible', 'auth'])->group(function () {

    Route::post('/logout', [
        LoginController::class,
        'cerrarSesion'
    ])->name('logout');

});
