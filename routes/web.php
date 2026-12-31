<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Catalogos\{
    LugarController,
    ObraController,
    GerenciaController,
    EmpresaController,
    UbicacionController,
    ProyectoController,
    ProductoServicioController,
    ArticuloController,
    InfCreditoController,
    InfContratoController
    };
use App\Http\Controllers\Api\Epp\{
    EppController,
    InventarioEppController,
    };
use App\Http\Controllers\Api\Usuarios\{
    TrabajadorController,
    };
use App\Http\Controllers\Api\Proveedores\{
    ProveedorController,
    ProveedorServicioController,
    DatosProveedorController,
    InformacionBancariaController,
    };
use App\Http\Controllers\Api\Compras\{
    PedidoController,
    PedidoPapeleraController,
    PedidoReporteController,
    PedidoReporteRangoController,
    CotizacionController,
    AutorizadoPorController,
    PagoController,
    AutorizacionController,
    DatosCotizacionController,
    };
use App\Http\Controllers\Api\Oficios\{
    OficiosController,
    MantenimientosController,
    OficioPdfController,
    };
use App\Http\Controllers\PanelController;
use App\Http\Middleware\AddPanelReturnLink;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\EmailTwoFactorController;
use App\Http\Controllers\Admin\SeguridadUsuarioController;
use App\Http\Controllers\Api\Usuarios\UsuarioController;
use App\Http\Controllers\Api\Usuarios\UsuariosProveedoresController;
    /*
    |--------------
    | PAGINA PRINCIPAL
    |--------------
    */
Route::get('/', function () {
    return view('welcome');
});

    /*
    |--------------
    | INICIO
    |--------------
    */
Route::get('/inicio', function () {
    return view('inicio');
})
    ->middleware('auth')
    ->name('inicio');

Route::middleware('guest')->group(function () {
    Route::get(
        '/email-two-factor-challenge',
        [
            EmailTwoFactorController::class,
            'show',
        ]
    )->name('email-2fa.challenge');
    Route::post(
        '/email-two-factor-challenge',
        [
            EmailTwoFactorController::class,
            'verify',
        ]
    )
        ->middleware('throttle:5,1')
        ->name('email-2fa.verify');
    Route::post(
        '/email-two-factor-challenge/resend',
        [
            EmailTwoFactorController::class,
            'resend',
        ]
    )
        ->middleware('throttle:1,1')
        ->name('email-2fa.resend');
    Route::post(
        '/email-two-factor-challenge/cancel',
        [
            EmailTwoFactorController::class,
            'cancel',
        ]
    )->name('email-2fa.cancel');
});

Route::middleware(['auth', '2fa.daily', AddPanelReturnLink::class])->group(function () {
    Route::patch(
        '/admin/usuarios/{usuario}/2fa',
        [
            SeguridadUsuarioController::class,
            'actualizarDosFactores',
        ]
    )
        ->middleware('can:administrar-usuarios')
        ->name('admin.usuarios.2fa');

    Route::get('/panel', [PanelController::class, 'index'])
        ->name('panel');



// USUARIOS DE PROVEEDORES (cuentas independientes de "usuarios")
Route::prefix('admin/usuarios-proveedores')
    ->name('admin.usuarios_proveedores.')
    ->middleware('can:administrar-usuarios')
    ->group(function () {
        Route::get('/', [UsuariosProveedoresController::class, 'vistaIndex'])
            ->name('index');
        Route::get('/crear', [UsuariosProveedoresController::class, 'vistaCreate'])
            ->name('create');
        Route::post('/', [UsuariosProveedoresController::class, 'store'])
            ->name('store');
        Route::get('/{usuario_proveedor}/editar', [UsuariosProveedoresController::class, 'vistaEdit'])
            ->name('edit');
        Route::put('/{usuario_proveedor}', [UsuariosProveedoresController::class, 'update'])
            ->name('update');
    });

//ADMINISTRACIÓN DE USUARIOS
Route::prefix('admin/usuarios')
    ->name('admin.usuarios.')
    ->middleware('can:administrar-usuarios')
    ->group(function () {
        Route::get('/', [UsuarioController::class, 'vistaIndex'])
            ->name('index');
        Route::get('/crear', [UsuarioController::class, 'vistaCreate'])
            ->name('create');
        Route::post('/', [UsuarioController::class, 'guardarWeb'])
            ->name('store');
        Route::get('/{usuario}/editar', [UsuarioController::class, 'vistaEdit'])
            ->name('edit');
        Route::put('/{usuario}', [UsuarioController::class, 'actualizarWeb'])
            ->name('update');
        Route::get('/{usuario}', [UsuarioController::class, 'vistaShow'])
            ->name('show');
    });


    /*
    |--------------
    | CATÁLOGOS
    |--------------
    */
    Route::get('/catalogos/articulo',[ArticuloController::class, 'vistaIndex'])
        ->name('articulo.index');
    Route::get('/catalogos/articulo/create',[ArticuloController::class, 'vistaCreate'])
        ->name('articulo.create');
    Route::get('/catalogos/articulo/{articulo}/edit',[ArticuloController::class, 'vistaEdit'])
        ->name('articulo.edit');
    Route::post('/catalogos/articulo',[ArticuloController::class, 'store'])
        ->name('articulo.store');
        Route::put('/catalogos/articulo/{articulo}',[ArticuloController::class, 'update'])
        ->name('articulo.update');
    Route::delete('/catalogos/articulo/{articulo}',[ArticuloController::class, 'destroy'])
        ->name('articulo.destroy');


    Route::get('/catalogos/empresa',[EmpresaController::class, 'vistaIndex'])
        ->name('empresa.index');
    Route::get('/catalogos/empresa/create',[EmpresaController::class, 'vistaCreate'])
        ->name('empresa.create');
    Route::get('/catalogos/empresa/{empresa}/edit',[EmpresaController::class, 'vistaEdit'])
        ->name('empresa.edit');
    Route::post('/catalogos/empresa',[EmpresaController::class, 'store'])
        ->name('empresa.store');
    Route::put('/catalogos/empresa/{empresa}',[EmpresaController::class, 'update'])
        ->name('empresa.update');
    Route::delete('/catalogos/empresa/{empresa}',[EmpresaController::class, 'destroy'])
        ->name('empresa.destroy');


    Route::get('/catalogos/lugar',[LugarController::class, 'vistaIndex'])
        ->name('lugar.index');
    Route::get('/catalogos/lugar/create',[LugarController::class, 'vistaCreate'])
        ->name('lugar.create');
    Route::get('/catalogos/lugar/{lugar}/edit',[LugarController::class, 'vistaEdit'])
        ->name('lugar.edit');
    Route::post('/catalogos/lugar',[LugarController::class, 'store'])
        ->name('lugar.store');
    Route::put('/catalogos/lugar/{lugar}',[LugarController::class, 'update'])
        ->name('lugar.update');
    Route::delete('/catalogos/lugar/{lugar}',[LugarController::class, 'destroy'])
        ->name('lugar.destroy');
        

    Route::get('/catalogos/gerencia',[GerenciaController::class, 'vistaIndex'])
        ->name('gerencia.index');
    Route::get('/catalogos/gerencia/create',[GerenciaController::class, 'vistaCreate'])
        ->name('gerencia.create');
    Route::get('/catalogos/gerencia/{gerencia}/edit',[GerenciaController::class, 'vistaEdit'])
    ->name('gerencia.edit');
    Route::post('/catalogos/gerencia',[GerenciaController::class, 'store'])
        ->name('gerencia.store');
    Route::put('/catalogos/gerencia/{gerencia}',[GerenciaController::class, 'update'])
    ->name('gerencia.update');
    Route::delete('/catalogos/gerencia/{gerencia}',[GerenciaController::class, 'destroy'])
        ->name('gerencia.destroy');


    Route::get('/catalogos/ubicacion',[UbicacionController::class, 'vistaIndex'])
        ->name('ubicacion.index');
    Route::get('/catalogos/ubicacion/create',[UbicacionController::class, 'vistaCreate'])
        ->name('ubicacion.create');
    Route::get('/catalogos/ubicacion/{ubicacion}/edit',[UbicacionController::class, 'vistaEdit'])
        ->name('ubicacion.edit');
    Route::post('/catalogos/ubicacion',[UbicacionController::class, 'store'])
        ->name('ubicacion.store');
    Route::put('/catalogos/ubicacion/{ubicacion}',[UbicacionController::class, 'update'])
        ->name('ubicacion.update');
    Route::delete('/catalogos/ubicacion/{ubicacion}',[UbicacionController::class, 'destroy'])
        ->name('ubicacion.destroy');

    Route::get('/catalogos/proyecto',[ProyectoController::class, 'vistaIndex'])
        ->name('proyecto.index');
    Route::get('/catalogos/proyecto/create',[ProyectoController::class, 'vistaCreate'])
        ->name('proyecto.create');
    Route::get('/catalogos/proyecto/{proyecto}/edit',[ProyectoController::class, 'vistaEdit'])
        ->name('proyecto.edit');
    Route::post('/catalogos/proyecto',[ProyectoController::class, 'store'])
        ->name('proyecto.store');
    Route::put('/catalogos/proyecto/{proyecto}',[ProyectoController::class, 'update'])
        ->name('proyecto.update');
    Route::delete('/catalogos/proyecto/{proyecto}',[ProyectoController::class, 'destroy'])
        ->name('proyecto.destroy');


    Route::get('/catalogos/obra',[ObraController::class, 'vistaIndex'])
        ->name('obra.index');
    Route::get('/catalogos/obra/create',[ObraController::class, 'vistaCreate'])
        ->name('obra.create');
    Route::get('/catalogos/obra/{obra}/edit',[ObraController::class, 'vistaEdit'])
    ->name('obra.edit');
    Route::post('/catalogos/obra',[ObraController::class, 'store'])
        ->name('obra.store');
    Route::put('/catalogos/obra/{obra}',[ObraController::class, 'update'])
    ->name('obra.update');
    Route::delete('/catalogos/obra/{obra}',[ObraController::class, 'destroy'])
        ->name('obra.destroy');

        
        Route::get('/catalogos/inf_contrato',[InfContratoController::class, 'vistaIndex'])
        ->name('inf_contrato.index');
    Route::get('/catalogos/inf_contrato/create',[InfContratoController::class, 'vistaCreate'])
        ->name('inf_contrato.create');
        Route::get('/catalogos/inf_contrato/{inf_contrato}/edit',[InfContratoController::class, 'vistaEdit'])
        ->name('inf_contrato.edit');
    Route::post('/catalogos/inf_contrato',[InfContratoController::class, 'store'])
        ->name('inf_contrato.store');
        Route::put('/catalogos/inf_contrato/{inf_contrato}',[InfContratoController::class, 'update'])
        ->name('inf_contrato.update');
    Route::delete('/catalogos/inf_contrato/{inf_contrato}',[InfContratoController::class, 'destroy'])
        ->name('inf_contrato.destroy');

        Route::get('/catalogos/inf_credito',[InfCreditoController::class, 'vistaIndex'])
        ->name('inf_credito.index');
    Route::get('/catalogos/inf_credito/create',[InfCreditoController::class, 'vistaCreate'])
        ->name('inf_credito.create');
    Route::get('/catalogos/inf_credito/{inf_credito}/edit',[InfCreditoController::class, 'vistaEdit'])
        ->name('inf_credito.edit');
    Route::post('/catalogos/inf_credito',[InfCreditoController::class, 'store'])
        ->name('inf_credito.store');
    Route::put('/catalogos/inf_credito/{inf_credito}',[InfCreditoController::class, 'update'])
        ->name('inf_credito.update');
        Route::delete('/catalogos/inf_credito/{inf_credito}',[InfCreditoController::class, 'destroy'])
        ->name('inf_credito.destroy');


    Route::get('/catalogos/producto_servicio',[ProductoServicioController::class, 'vistaIndex'])
    ->name('producto_servicio.index');
    Route::get('/catalogos/producto_servicio/create',[ProductoServicioController::class, 'vistaCreate'])
    ->name('producto_servicio.create');
    Route::get('/catalogos/producto_servicio/{producto_servicio}/edit',[ProductoServicioController::class, 'vistaEdit'])
    ->name('producto_servicio.edit');
    Route::post('/catalogos/producto_servicio',[ProductoServicioController::class, 'store'])
    ->name('producto_servicio.store');
    Route::put('/catalogos/producto_servicio/{producto_servicio}',[ProductoServicioController::class, 'update'])
    ->name('producto_servicio.update');
    Route::delete('/catalogos/producto_servicio/{producto_servicio}',[ProductoServicioController::class, 'destroy'])
        ->name('producto_servicio.destroy');

        /*
        |--------------
        | COMPRAS
        |--------------
        */
    Route::get('/pedidos',[PedidoController::class, 'vistaIndex'])
        ->name('pedido.index');
    Route::get('/papelera/pedidos', [PedidoPapeleraController::class, 'index'])
        ->name('pedido.papelera.index');
    Route::get('/papelera/pedidos/{pedido}', [PedidoPapeleraController::class, 'show'])
        ->name('pedido.papelera.show');
    Route::post('/papelera/pedidos/{pedido}/restaurar', [PedidoPapeleraController::class, 'restore'])
        ->name('pedido.papelera.restore');
    Route::delete('/papelera/pedidos/{pedido}', [PedidoPapeleraController::class, 'forceDelete'])
        ->name('pedido.papelera.force-delete');
    Route::get('/pedidos/create',[PedidoController::class, 'vistaCreate'])
        ->name('pedido.create');
    Route::get('/pedidos/create/tabular', [PedidoController::class, 'vistaCreateTabular'])
        ->name('pedido.create.tabular');
    Route::get('/pedidos/reporte/rango', PedidoReporteRangoController::class)
        ->name('pedido.reporte.rango');
    Route::get('/pedidos/{pedido}/reporte/pdf', [PedidoReporteController::class, 'pdf'])
        ->name('pedido.reporte.pdf');
    Route::get('/pedidos/{pedido}/edit/tabular', [PedidoController::class, 'vistaEditTabular'])
        ->name('pedido.edit.tabular');
    Route::get('/pedidos/{pedido}', [PedidoController::class, 'vistaShow'])
        ->name('pedido.show');
    Route::get('/pedidos/{pedido}/edit',[PedidoController::class, 'vistaEdit'])
        ->name('pedido.edit');
    Route::post('/pedidos',[PedidoController::class, 'store'])
    ->name('pedido.store');
Route::put('/pedidos/{pedido}',[PedidoController::class, 'update'])
    ->name('pedido.update');
Route::delete('/pedidos/{pedido}',[PedidoController::class, 'destroy'])
    ->name('pedido.destroy');
Route::post('/pedidos/{pedido}/enviar-gerencia', [PedidoController::class,'enviarAGerencia'])
    ->name('pedido.enviarGerencia');
Route::post('/pedidos/{pedido}/confirmar', [PedidoController::class,'confirmarPedido'])
    ->name('pedido.confirmar');
Route::patch('/pedidos/{pedido}/seguimiento', [PedidoController::class, 'actualizarSeguimiento'])
    ->name('pedido.seguimiento');
Route::patch(
    '/pedidos/{pedido}/montos',
    [PedidoController::class, 'actualizarMontos']
)->name('pedido.montos');
Route::patch('/pedidos/{pedido}/confirmar-surtido', [PedidoController::class, 'confirmarSurtido'])
    ->name('pedido.confirmarSurtido');

    Route::get('/cotizaciones', [CotizacionController::class, 'index'])
        ->name('cotizaciones.index');
    Route::get('/cotizaciones/create', [CotizacionController::class, 'create'])
        ->name('cotizaciones.create');
    Route::post('/cotizaciones', [CotizacionController::class, 'store'])
        ->name('cotizaciones.store');
    Route::get('/cotizaciones/{cotizacion}/edit', [CotizacionController::class, 'edit'])
        ->name('cotizaciones.edit');
        Route::put('/cotizaciones/{cotizacion}', [CotizacionController::class, 'update'])
        ->name('cotizaciones.update');
    Route::delete('/cotizaciones/{cotizacion}', [CotizacionController::class, 'destroy'])
        ->name('cotizaciones.destroy');

    Route::get('/autorizado_por', [AutorizadoPorController::class, 'index'])
    ->name('autorizado_por.index');
    Route::get('/autorizado_por/create', [AutorizadoPorController::class, 'create'])
        ->name('autorizado_por.create');
    Route::post('/autorizado_por', [AutorizadoPorController::class, 'store'])
    ->name('autorizado_por.store');
    Route::get('/autorizado_por/{autorizado_por}', [AutorizadoPorController::class, 'show'])
        ->name('autorizado_por.show');
    Route::get('/autorizado_por/{autorizado_por}/edit', [AutorizadoPorController::class, 'edit'])
    ->name('autorizado_por.edit');
    Route::put('/autorizado_por/{autorizado_por}', [AutorizadoPorController::class, 'update'])
        ->name('autorizado_por.update');
        Route::delete('/autorizado_por/{autorizado_por}', [AutorizadoPorController::class, 'destroy'])
        ->name('autorizado_por.destroy');


    Route::get('/pago', [PagoController::class, 'index'])
            ->name('pago.index');
            Route::get('/pago/create', [PagoController::class, 'create'])
        ->name('pago.create');
    Route::post('/pago', [PagoController::class, 'store'])
    ->name('pago.store');
    Route::get('/pago/{pago}/edit', [PagoController::class, 'edit'])
        ->name('pago.edit');
        Route::put('/pago/{pago}', [PagoController::class, 'update'])
        ->name('pago.update');
        Route::delete('/pago/{pago}', [PagoController::class, 'destroy'])
        ->name('pago.destroy');

    Route::get('/autorizacion',[AutorizacionController::class, 'vistaIndex'])
    ->name('autorizacion.index');
    Route::get('/autorizacion/create',[AutorizacionController::class, 'vistaCreate'])
        ->name('autorizacion.create');
    Route::get('/autorizacion/{autorizacion}/edit',[AutorizacionController::class, 'vistaEdit'])
    ->name('autorizacion.edit');
    Route::post('/autorizacion',[AutorizacionController::class, 'store'])
    ->name('autorizacion.store');
    Route::put('/autorizacion/{autorizacion}',[AutorizacionController::class, 'update'])
        ->name('autorizacion.update');
    Route::delete('/autorizacion/{autorizacion}',[AutorizacionController::class, 'destroy'])
        ->name('autorizacion.destroy');
        
    Route::get('/datos_cotizacion',[DatosCotizacionController::class, 'vistaIndex'])
    ->name('datos_cotizacion.index');
    Route::get('/datos_cotizacion/create',[DatosCotizacionController::class, 'vistaCreate'])
        ->name('datos_cotizacion.create');
    Route::get('/datos_cotizacion/{datos_cotizacion}/edit',[DatosCotizacionController::class, 'vistaEdit'])
    ->name('datos_cotizacion.edit');
    Route::post('/datos_cotizacion',[DatosCotizacionController::class, 'store'])
        ->name('datos_cotizacion.store');
        Route::put('/datos_cotizacion/{datos_cotizacion}',[DatosCotizacionController::class, 'update'])
        ->name('datos_cotizacion.update');
    Route::delete('/datos_cotizacion/{datos_cotizacion}',[DatosCotizacionController::class, 'destroy'])
        ->name('datos_cotizacion.destroy');
        /*
        |--------------
        | EPP
        |--------------
        */
    Route::get('/epp',[EppController::class, 'vistaIndex'])
        ->name('epp.index');
    Route::get('/epp/create',[EppController::class, 'vistaCreate'])
        ->name('epp.create');
    Route::get('/epp/{epp}/edit',[EppController::class, 'vistaEdit'])
        ->name('epp.edit');
    Route::post('/epp',[EppController::class, 'store'])
        ->name('epp.store');
    Route::put('/epp/{epp}',[EppController::class, 'update'])
        ->name('epp.update');
    Route::delete('/epp/{epp}',[EppController::class, 'destroy'])
    ->name('epp.destroy');

    Route::get('/epp/inventario',[InventarioEppController::class, 'vistaIndex'])
    ->name('inventario_epp.index');
    Route::get('/epp/inventario/create',[InventarioEppController::class, 'vistaCreate'])
        ->name('inventario_epp.create');
        Route::get('/epp/inventario/{inventario}/edit',[InventarioEppController::class, 'vistaEdit'])
        ->name('inventario_epp.edit');
    Route::post('/epp/inventario',[InventarioEppController::class, 'store'])
    ->name('inventario_epp.store');
    Route::put('/epp/inventario/{inventario}',[InventarioEppController::class, 'update'])
    ->name('inventario_epp.update');
    Route::delete('/epp/inventario/{inventario}',[InventarioEppController::class, 'destroy'])
    ->name('inventario_epp.destroy');
        /*
        |--------------
        | OFICIOS
        |--------------
        */
    Route::get('/oficios',[OficiosController::class, 'vistaIndex'])
        ->name('oficios.index');
    Route::get('/oficios/create',[OficiosController::class, 'vistaCreate'])
        ->name('oficios.create');
    Route::get('/oficios/{oficios}/edit',[OficiosController::class, 'vistaEdit'])
        ->name('oficios.edit');
        Route::post('/oficios',[OficiosController::class, 'store'])
        ->name('oficios.store');
        Route::put('/oficios/{oficios}',[OficiosController::class, 'update'])
        ->name('oficios.update');
        Route::delete('/oficios/{oficios}',[OficiosController::class, 'destroy'])
        ->name('oficios.destroy');

        Route::get('/mantenimientos',[MantenimientosController::class, 'vistaIndex'])
        ->name('mantenimientos.index');
    Route::get('/mantenimientos/create',[MantenimientosController::class, 'vistaCreate'])
        ->name('mantenimientos.create');
    Route::get('/mantenimientos/{mantenimientos}/edit',[MantenimientosController::class, 'vistaEdit'])
    ->name('mantenimientos.edit');
    Route::post('/mantenimientos',[MantenimientosController::class, 'store'])
        ->name('mantenimientos.store');
    Route::put('/mantenimientos/{mantenimientos}',[MantenimientosController::class, 'update'])
        ->name('mantenimientos.update');
    Route::delete('/mantenimientos/{mantenimientos}',[MantenimientosController::class, 'destroy'])
        ->name('mantenimientos.destroy');
        /*
        |--------------
        | PROVEEDORES
        |--------------
        */
    // Solo el gerente de Compras administra a los proveedores. El administrador
    // únicamente les crea usuario (admin.usuarios_proveedores.*).
    Route::middleware('can:administrar-catalogos')->group(function () {
    Route::get('/proveedores',[ProveedorController::class, 'vistaIndex'])
        ->name('proveedor.index');
    Route::get('/proveedores/create',[ProveedorController::class, 'vistaCreate'])
        ->name('proveedor.create');
    Route::get('/proveedores/{proveedor}/edit',[ProveedorController::class, 'vistaEdit'])
        ->name('proveedor.edit');
        Route::post('/proveedores',[ProveedorController::class, 'store'])
        ->name('proveedor.store');
    Route::put('/proveedores/{proveedor}',[ProveedorController::class, 'update'])
        ->name('proveedor.update');
    Route::delete('/proveedores/{proveedor}',[ProveedorController::class, 'destroy'])
    ->name('proveedor.destroy');

    Route::get('/proveedor_servicio',[ProveedorServicioController::class, 'vistaIndex'])
        ->name('proveedor_servicio.index');
    Route::get('/proveedor_servicio/create',[ProveedorServicioController::class, 'vistaCreate'])
        ->name('proveedor_servicio.create');
        Route::get('/proveedor_servicio/{proveedor_servicio}/edit',[ProveedorServicioController::class, 'vistaEdit'])
        ->name('proveedor_servicio.edit');
        Route::post('/proveedor_servicio',[ProveedorServicioController::class, 'store'])
        ->name('proveedor_servicio.store');
    Route::put('/proveedor_servicio/{proveedor_servicio}',[ProveedorServicioController::class, 'update'])
    ->name('proveedor_servicio.update');
    Route::delete('/proveedor_servicio/{proveedor_servicio}',[ProveedorServicioController::class, 'destroy'])
        ->name('proveedor_servicio.destroy');

    Route::get('/datos_proveedor',[DatosProveedorController::class, 'vistaIndex'])
        ->name('datos_proveedor.index');
        Route::get('/datos_proveedor/create',[DatosProveedorController::class, 'vistaCreate'])
        ->name('datos_proveedor.create');
    Route::get('/datos_proveedor/{datos_proveedor}/edit',[DatosProveedorController::class, 'vistaEdit'])
        ->name('datos_proveedor.edit');
        Route::post('/datos_proveedor',[DatosProveedorController::class, 'store'])
        ->name('datos_proveedor.store');
    Route::put('/datos_proveedor/{datos_proveedor}',[DatosProveedorController::class, 'update'])
    ->name('datos_proveedor.update');
    Route::delete('/datos_proveedor/{datos_proveedor}',[DatosProveedorController::class, 'destroy'])
        ->name('datos_proveedor.destroy');

        Route::get('/informacion_bancaria',[InformacionBancariaController::class, 'vistaIndex'])
        ->name('informacion_bancaria.index');
    Route::get('/informacion_bancaria/create',[InformacionBancariaController::class, 'vistaCreate'])
    ->name('informacion_bancaria.create');
    Route::get('/informacion_bancaria/{informacion_bancaria}/edit',[InformacionBancariaController::class, 'vistaEdit'])
        ->name('informacion_bancaria.edit');
    Route::post('/informacion_bancaria',[InformacionBancariaController::class, 'store'])
        ->name('informacion_bancaria.store');
        Route::put('/informacion_bancaria/{informacion_bancaria}',[InformacionBancariaController::class, 'update'])
        ->name('informacion_bancaria.update');
    Route::delete('/informacion_bancaria/{informacion_bancaria}',[InformacionBancariaController::class, 'destroy'])
        ->name('informacion_bancaria.destroy');
    });
        /*
        |--------------
        | USUARIOS
        |--------------
        */
    Route::get('/trabajadores',[TrabajadorController::class, 'vistaIndex'])
        ->name('trabajador.index');
    Route::get('/trabajadores/create',[TrabajadorController::class, 'vistaCreate'])
        ->name('trabajador.create');
    Route::get('/trabajadores/{trabajador}/edit',[TrabajadorController::class, 'vistaEdit'])
        ->name('trabajador.edit');
    Route::post('/trabajadores',[TrabajadorController::class, 'store'])
        ->name('trabajador.store');
    Route::put('/trabajadores/{trabajador}',[TrabajadorController::class, 'update'])
        ->name('trabajador.update');
    Route::delete('/trabajadores/{trabajador}',[TrabajadorController::class, 'destroy'])
        ->name('trabajador.destroy');

    /*
|--------------------------------------------------------------------------
| FLUJO DE AUTORIZACIÓN DE PEDIDOS
|--------------------------------------------------------------------------
*/

/*
 * Supervisor:
 * Borrador / Rechazado por Gerencia
 * -> Pendiente de Gerencia
 */
    Route::patch(
        '/pedidos/{pedido}/revision',
        [PedidoController::class, 'enviarARevision']
    )->name('pedido.revision');
    /*
    * Gerente:
    * Pendiente de Gerencia
    * -> Autorizado por Gerencia
    */
    Route::patch(
        '/pedidos/{pedido}/gerencia/autorizar',
        [PedidoController::class, 'autorizar']
    )->name('pedido.gerencia.autorizar');
    /*
    * Gerente:
    * Pendiente de Gerencia
    * -> Rechazado por Gerencia
    */
    Route::patch(
        '/pedidos/{pedido}/gerencia/rechazar',
        [PedidoController::class, 'rechazar']
    )->name('pedido.gerencia.rechazar');
    /*
    * Supervisor:
    * Autorizado por Gerencia
    * -> Enviado a Compras
    */
    Route::patch(
        '/pedidos/{pedido}/compras',
        [PedidoController::class, 'enviarACompras']
    )->name('pedido.compras.enviar');
    /*
    * Compras:
    * Enviado a Compras
    * -> En proceso
    */
    Route::patch(
        '/pedidos/{pedido}/compras/autorizar',
        [PedidoController::class, 'autorizarCompras']
    )->name('pedido.compras.autorizar');
    /*
    * Compras:
    * Enviado a Compras
    * -> Rechazado por Compras
    */
    Route::patch(
        '/pedidos/{pedido}/compras/rechazar',
        [PedidoController::class, 'rechazarCompras']
    )->name('pedido.compras.rechazar');

    Route::get(
        '/oficios/{oficios}/pdf/{destinatario}',
        [OficioPdfController::class, 'visualizar']
    )->name('oficios.pdf.visualizar');

    Route::get(
        '/oficios/{oficios}/pdf/{destinatario}/descargar',
        [OficioPdfController::class, 'descargar']
    )->name('oficios.pdf.descargar');
});