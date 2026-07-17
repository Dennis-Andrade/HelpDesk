<?php
use App\Controllers\Auth\LoginController;
use App\Controllers\Shared\CalendarController;
use App\Controllers\Shared\UbicacionesController;
use App\Controllers\Shared\NotificacionesController;
use App\Controllers\Shared\TicketViewerController;
use App\Controllers\Shared\PerfilController;
use App\Controllers\Comercial\DashboardController as ComercialDashboard;
use App\Controllers\Contabilidad\DashboardController as ContabDashboard;
use App\Controllers\Contabilidad\EntidadesController as ContabEntidadesController;
use App\Controllers\Contabilidad\ContratosController as ContabContratosController;
use App\Controllers\Contabilidad\FacturacionController as ContabFacturacionController;
use App\Controllers\Contabilidad\HistorialController as ContabHistorialController;
use App\Controllers\Contabilidad\SwitchController as ContabSwitchController;
use App\Controllers\Contabilidad\SeguimientoController as ContabSeguimientoController;
use App\Controllers\Contabilidad\TicketsController as ContabTicketsController;
use App\Controllers\Contabilidad\InventarioController as ContabInventarioController;
use App\Controllers\Contabilidad\DocumentacionController as ContabDocumentacionController;
use App\Controllers\Contabilidad\PendientesController as ContabPendientesController;
use App\Controllers\Sistemas\DashboardController as SistemasDashboard;
use App\Controllers\Sistemas\InventarioController as SistemasInventarioController;
use App\Controllers\Sistemas\DocumentacionController as SistemasDocumentacionController;
use App\Controllers\Sistemas\TicketsController as SistemasTicketsController;
use App\Controllers\Sistemas\SeguimientoController as SistemasSeguimientoController;
use App\Controllers\Sistemas\EntidadesController as SistemasEntidadesController;
use App\Controllers\Sistemas\CronogramaController as SistemasCronogramaController;
use App\Controllers\Cumplimiento\DashboardController as CumplimientoDashboard;
use App\Controllers\Cumplimiento\ContactosController as CumplimientoContactosController;
use App\Controllers\Cumplimiento\DocumentacionController as CumplimientoDocumentacionController;
use App\Controllers\Cumplimiento\SeguimientoController as CumplimientoSeguimientoController;
use App\Controllers\Cumplimiento\TicketsController as CumplimientoTicketsController;
use App\Controllers\Cumplimiento\CronogramaController as CumplimientoCronogramaController;
use App\Controllers\Providencias\DashboardController as ProvidenciasDashboard;
use App\Controllers\Providencias\DigitadoresController as ProvidenciasDigitadoresController;
use App\Controllers\Providencias\TicketsController as ProvidenciasTicketsController;
use App\Controllers\Providencias\SeguimientoController as ProvidenciasSeguimientoController;
use App\Controllers\Providencias\EntidadesController as ProvidenciasEntidadesController;
use App\Controllers\Administrador\DashboardController as AdminDashboard;
use App\Controllers\Superusuario\DashboardController as SuperDashboard;
use App\Controllers\Superusuario\UsuariosController as SuperUsuariosController;
use App\Controllers\Comercial\EntidadesController as ComercialEntidadesController;
use App\Controllers\Comercial\AlertasController as ComercialAlertasController;
use App\Controllers\Comercial\AgendaController;
use App\Controllers\Comercial\ProspectosController;
use App\Controllers\Comercial\CronogramaController;
use App\Controllers\Comercial\TicketsController as ComercialTicketsController;
use App\Controllers\Comercial\EntidadesTicketsController as ComercialEntidadesTicketsController;
use App\Controllers\Comercial\SeguimientosHistorialController;
use App\Controllers\Comercial\PendientesController;
use App\Controllers\RRHH\DashboardController as RRHHDashboard;
use App\Controllers\RRHH\EmpleadosController as RRHHEmpleadosController;
use App\Controllers\RRHH\HistorialPagosController as RRHHHistorialPagosController;
use App\Controllers\RRHH\CapacitacionesController as RRHHCapacitacionesController;
use App\Controllers\RRHH\TicketsController as RRHHTicketsController;
use App\Controllers\RRHH\SeguimientoController as RRHHSeguimientoController;
use App\Controllers\Redes\DashboardController as RedesDashboard;
use App\Controllers\Redes\EntidadesController as RedesEntidadesController;
use App\Controllers\Redes\SeguimientoController as RedesSeguimientoController;
use App\Controllers\Redes\ComplianceController as RedesComplianceController;
use App\Controllers\Redes\DocumentacionController as RedesDocumentacionController;
use App\Controllers\Redes\TicketsController as RedesTicketsController;
use App\Controllers\Redes\LlamadasController as RedesLlamadasController;
use App\Controllers\Redes\CronogramaController as RedesCronogramaController;
use App\Controllers\Gerencia\DashboardController as GerenciaDashboard;
use App\Controllers\Gerencia\AdministracionController as GerenciaAdministracion;

$router->get('/login',  [LoginController::class, 'show']);
$router->post('/login', [LoginController::class, 'login']);
$router->get('/logout', [LoginController::class, 'logout']);

$router->get('/', [LoginController::class, 'home']);

$router->get('/calendario', [CalendarController::class, 'index'], ['middleware'=>['auth']]);
$router->get('/calendario/eventos', [CalendarController::class, 'events'], ['middleware'=>['auth']]);
$router->get('/notificaciones/{id}', [NotificacionesController::class, 'open'], ['middleware'=>['auth']]);
$router->get('/notificaciones', [NotificacionesController::class, 'listar'], ['middleware'=>['auth']]);
$router->post('/notificaciones/limpiar', [NotificacionesController::class, 'limpiar'], ['middleware'=>['auth']]);
$router->post('/notificaciones/leidas', [NotificacionesController::class, 'marcarTodasLeidas'], ['middleware'=>['auth']]);
$router->post('/notificaciones/{id}/eliminar', [NotificacionesController::class, 'eliminar'], ['middleware'=>['auth']]);
$router->get('/tickets/ver', [TicketViewerController::class, 'show'], ['middleware'=>['auth']]);

$router->get('/perfil', [PerfilController::class, 'index'], ['middleware'=>['auth']]);
$router->post('/perfil', [PerfilController::class, 'update'], ['middleware'=>['auth']]);

$router->get('/comercial',     function(){ redirect('/comercial/dashboard'); },     ['middleware'=>['auth']]);
$router->get('/redes',         function(){ redirect('/redes/dashboard'); },     ['middleware'=>['auth']]);
$router->get('/contabilidad',  function(){ redirect('/contabilidad/dashboard'); },  ['middleware'=>['auth']]);
$router->get('/sistemas',      function(){ redirect('/sistemas/dashboard'); },      ['middleware'=>['auth']]);
$router->get('/cumplimiento',  function(){ redirect('/cumplimiento/dashboard'); },  ['middleware'=>['auth']]);
$router->get('/providencias',  function(){ redirect('/providencias/dashboard'); },  ['middleware'=>['auth']]);
$router->get('/rrhh',          function(){ redirect('/rrhh/dashboard'); },          ['middleware'=>['auth']]);
$router->get('/administrador', function(){ redirect('/administrador/dashboard'); }, ['middleware'=>['auth']]);
$router->get('/superusuario',  function(){ redirect('/superusuario/dashboard'); },   ['middleware'=>['auth','role:superusuario,administrador']]);
$router->get('/gerencia',      function(){ redirect('/gerencia/dashboard'); },      ['middleware'=>['auth','role:gerencia,administrador']]);

$router->get('/comercial/dashboard',     [ComercialDashboard::class,   'index'], ['middleware'=>['auth','role:comercial,administrador']]);
$router->get('/redes/dashboard',         [RedesDashboard::class,       'index'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/contabilidad/dashboard',  [ContabDashboard::class,      'index'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->get('/sistemas/dashboard',      [SistemasDashboard::class,    'index'], ['middleware'=>['auth','role:sistemas,administrador']]);
$router->get('/cumplimiento/dashboard',  [CumplimientoDashboard::class,'index'], ['middleware'=>['auth','role:cumplimiento,administrador']]);
$router->get('/providencias/dashboard',  [ProvidenciasDashboard::class,'index'], ['middleware'=>['auth','role:providencias,administrador']]);
$router->get('/rrhh/dashboard',          [RRHHDashboard::class,        'index'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/administrador/dashboard', [AdminDashboard::class,       'index'], ['middleware'=>['auth','role:administrador']]);
$router->get('/superusuario/dashboard',  [SuperDashboard::class,       'index'], ['middleware'=>['auth','role:superusuario,administrador']]);
$router->get('/gerencia/dashboard',      [GerenciaDashboard::class,    'index'], ['middleware'=>['auth','role:gerencia,administrador']]);

$router->get('/gerencia/administracion', [GerenciaAdministracion::class, 'index'], ['middleware'=>['auth','role:gerencia,administrador']]);
$router->post('/gerencia/administracion/notificar', [GerenciaAdministracion::class, 'notificar'], ['middleware'=>['auth','role:gerencia,administrador']]);

$router->get(
    '/superusuario/usuarios/listado',
    [SuperUsuariosController::class, 'paginate'],
    ['middleware'=>['auth','role:superusuario,administrador']]
);
$router->get(
    '/superusuario/usuarios/resumen',
    [SuperUsuariosController::class, 'resumen'],
    ['middleware'=>['auth','role:superusuario,administrador']]
);
$router->get(
    '/superusuario/usuarios/recientes',
    [SuperUsuariosController::class, 'recientes'],
    ['middleware'=>['auth','role:superusuario,administrador']]
);
$router->post(
    '/superusuario/usuarios',
    [SuperUsuariosController::class, 'create'],
    ['middleware'=>['auth','role:superusuario,administrador']]
);
$router->post(
    '/superusuario/usuarios/{id}',
    [SuperUsuariosController::class, 'update'],
    ['middleware'=>['auth','role:superusuario,administrador']]
);
$router->post(
    '/superusuario/usuarios/{id}/eliminar',
    [SuperUsuariosController::class, 'delete'],
    ['middleware'=>['auth','role:superusuario,administrador']]
);
$router->get(
    '/comercial/entidades/cards',
    function () {
        header('Location: /comercial/entidades', true, 301);
        exit;
    },
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,gerencia,administrador']]
);

$router->get(
    '/comercial/entidades',
    [ComercialEntidadesController::class, 'index'],
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,gerencia,administrador']]
);
$router->get(
    '/comercial/entidades/sugerencias',
    [ComercialEntidadesController::class, 'suggest'],
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,gerencia,administrador']]
);
$router->get('/comercial/entidades/show', [ComercialEntidadesController::class, 'show'], ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,gerencia,administrador']]);
$router->get('/comercial/entidades/{id}/show', [ComercialEntidadesController::class, 'showJson'], ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,gerencia,administrador']]);
$router->get('/comercial/entidades/crear',     [ComercialEntidadesController::class, 'createForm'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/comercial/entidades',          [ComercialEntidadesController::class, 'create'],     ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->get('/comercial/entidades/editar',    [ComercialEntidadesController::class, 'editForm'],   ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/comercial/entidades/{id}',     [ComercialEntidadesController::class, 'update'],     ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/comercial/entidades/eliminar', [ComercialEntidadesController::class, 'delete'],     ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/comercial/actividades-economicas', [ComercialEntidadesController::class, 'createActividadEconomica'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/comercial/actividades-economicas/eliminar', [ComercialEntidadesController::class, 'deleteActividadEconomica'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/comercial/redes', [ComercialEntidadesController::class, 'createRed'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/comercial/redes/eliminar', [ComercialEntidadesController::class, 'deleteRed'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);

$router->get(
    '/comercial/prospectos',
    [ProspectosController::class, 'index'],
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,administrador']]
);
$router->get(
    '/comercial/prospectos/sugerencias',
    [ProspectosController::class, 'suggest'],
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,administrador']]
);
$router->get('/comercial/prospectos/show', [ProspectosController::class, 'show'], ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,administrador']]);
$router->get('/comercial/prospectos/crear',     [ProspectosController::class, 'createForm'], ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,administrador']]);
$router->get('/comercial/prospectos/editar',    [ProspectosController::class, 'editForm'],   ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,administrador']]);
$router->post('/comercial/prospectos',          [ProspectosController::class, 'create'],     ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,administrador']]);
$router->post('/comercial/prospectos/eliminar', [ProspectosController::class, 'delete'],     ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,administrador']]);
$router->get('/comercial/prospectos/{id}/show', [ProspectosController::class, 'showJson'], ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,administrador']]);
$router->post('/comercial/prospectos/{id}/activar', [ProspectosController::class, 'activar'], ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,administrador']]);
$router->post('/comercial/prospectos/{id}',     [ProspectosController::class, 'update'],     ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,administrador']]);

$router->get(
    '/contabilidad/entidades',
    [ContabEntidadesController::class, 'index'],
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,administrador']]
);
$router->get(
    '/contabilidad/entidades/sugerencias',
    [ContabEntidadesController::class, 'suggest'],
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,administrador']]
);
$router->get(
    '/contabilidad/entidades/crear',
    [ContabEntidadesController::class, 'createForm'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->post(
    '/contabilidad/entidades',
    [ContabEntidadesController::class, 'create'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->get(
    '/contabilidad/entidades/editar',
    [ContabEntidadesController::class, 'editForm'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->post(
    '/contabilidad/entidades/{id}',
    [ContabEntidadesController::class, 'update'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->post(
    '/contabilidad/entidades/eliminar',
    [ContabEntidadesController::class, 'delete'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);

$router->get(
    '/contabilidad/seguimiento',
    [ContabSeguimientoController::class, 'index'],
    ['middleware'=>['auth']]
);
$router->get(
    '/contabilidad/seguimiento/crear',
    [ContabSeguimientoController::class, 'createForm'],
    ['middleware'=>['auth']]
);
$router->post(
    '/contabilidad/seguimiento',
    [ContabSeguimientoController::class, 'store'],
    ['middleware'=>['auth']]
);
$router->get(
    '/contabilidad/seguimiento/sugerencias/tickets',
    [ContabSeguimientoController::class, 'ticketSearch'],
    ['middleware'=>['auth']]
);
$router->get(
    '/contabilidad/seguimiento/ticket/{id}',
    [ContabSeguimientoController::class, 'ticketInfo'],
    ['middleware'=>['auth']]
);
$router->get(
    '/contabilidad/seguimiento/exportar',
    [ContabSeguimientoController::class, 'export'],
    ['middleware'=>['auth']]
);
$router->get(
    '/contabilidad/seguimiento/historial-entidad',
    [ContabSeguimientoController::class, 'reporteHistorial'],
    ['middleware'=>['auth']]
);
$router->get(
    '/contabilidad/seguimiento/buscar-entidades',
    [ContabSeguimientoController::class, 'buscarEntidades'],
    ['middleware'=>['auth']]
);
$router->get(
    '/contabilidad/seguimiento/exportar-entidad',
    [ContabSeguimientoController::class, 'exportarEntidad'],
    ['middleware'=>['auth']]
);
$router->get(
    '/contabilidad/seguimiento/{id}',
    [ContabSeguimientoController::class, 'show'],
    ['middleware'=>['auth']]
);
$router->post(
    '/contabilidad/seguimiento/{id}',
    [ContabSeguimientoController::class, 'update'],
    ['middleware'=>['auth']]
);
$router->post(
    '/contabilidad/seguimiento/{id}/eliminar',
    [ContabSeguimientoController::class, 'delete'],
    ['middleware'=>['auth']]
);

$router->get(
    '/contabilidad/tickets',
    [ContabTicketsController::class, 'index'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/contabilidad/tickets/ver',
    [ContabTicketsController::class, 'show'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/contabilidad/tickets/sugerencias',
    [ContabTicketsController::class, 'suggest'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/contabilidad/tickets/crear',
    [ContabTicketsController::class, 'createForm'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/tickets',
    [ContabTicketsController::class, 'store'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/contabilidad/tickets/editar',
    [ContabTicketsController::class, 'editForm'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/tickets/{id}',
    [ContabTicketsController::class, 'update'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/tickets/eliminar',
    [ContabTicketsController::class, 'delete'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/contabilidad/tickets/exportar',
    [ContabTicketsController::class, 'export'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/tickets/{id}/estado',
    [ContabTicketsController::class, 'updateStatus'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);


$router->get(
    '/contabilidad/pendientes',
    [ContabPendientesController::class, 'index'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/contabilidad/pendientes/tipos',
    [ContabPendientesController::class, 'tiposIndex'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/pendientes/tipos',
    [ContabPendientesController::class, 'tipoStore'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/pendientes/tipos/{id}',
    [ContabPendientesController::class, 'tipoUpdate'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/pendientes/tipos/{id}/eliminar',
    [ContabPendientesController::class, 'tipoDelete'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/contabilidad/pendientes/crear',
    [ContabPendientesController::class, 'createForm'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/pendientes',
    [ContabPendientesController::class, 'store'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/contabilidad/pendientes/{id}',
    [ContabPendientesController::class, 'show'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/contabilidad/pendientes/{id}/editar',
    [ContabPendientesController::class, 'editForm'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/pendientes/{id}',
    [ContabPendientesController::class, 'update'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/pendientes/{id}/estado',
    [ContabPendientesController::class, 'updateEstado'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/pendientes/{id}/eliminar',
    [ContabPendientesController::class, 'delete'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/sistemas/entidades',
    [SistemasEntidadesController::class, 'index'],
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,administrador']]
);
$router->get(
    '/sistemas/entidades/sugerencias',
    [SistemasEntidadesController::class, 'suggest'],
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,administrador']]
);
$router->get(
    '/sistemas/entidades/crear',
    [SistemasEntidadesController::class, 'createForm'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->post(
    '/sistemas/entidades',
    [SistemasEntidadesController::class, 'create'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->get(
    '/sistemas/entidades/editar',
    [SistemasEntidadesController::class, 'editForm'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->post(
    '/sistemas/entidades/{id}',
    [SistemasEntidadesController::class, 'update'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->post(
    '/sistemas/entidades/eliminar',
    [SistemasEntidadesController::class, 'delete'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);

$router->get(
    '/sistemas/seguimiento',
    [SistemasSeguimientoController::class, 'index'],
    ['middleware'=>['auth']]
);
$router->get(
    '/sistemas/seguimiento/crear',
    [SistemasSeguimientoController::class, 'createForm'],
    ['middleware'=>['auth']]
);
$router->post(
    '/sistemas/seguimiento',
    [SistemasSeguimientoController::class, 'store'],
    ['middleware'=>['auth']]
);
$router->get(
    '/sistemas/seguimiento/sugerencias/tickets',
    [SistemasSeguimientoController::class, 'ticketSearch'],
    ['middleware'=>['auth']]
);
$router->get(
    '/sistemas/seguimiento/ticket/{id}',
    [SistemasSeguimientoController::class, 'ticketInfo'],
    ['middleware'=>['auth']]
);
$router->get(
    '/sistemas/seguimiento/exportar',
    [SistemasSeguimientoController::class, 'export'],
    ['middleware'=>['auth']]
);
$router->get(
    '/sistemas/seguimiento/{id}',
    [SistemasSeguimientoController::class, 'show'],
    ['middleware'=>['auth']]
);
$router->post(
    '/sistemas/seguimiento/{id}',
    [SistemasSeguimientoController::class, 'update'],
    ['middleware'=>['auth']]
);
$router->post(
    '/sistemas/seguimiento/{id}/eliminar',
    [SistemasSeguimientoController::class, 'delete'],
    ['middleware'=>['auth']]
);
$router->get(
    '/sistemas/cronograma',
    [SistemasCronogramaController::class, 'index'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->get(
    '/sistemas/cronograma/exportar',
    [SistemasCronogramaController::class, 'export'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->get(
    '/sistemas/cronograma/{id}',
    [SistemasCronogramaController::class, 'show'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->get(
    '/sistemas/tickets',
    [SistemasTicketsController::class, 'index'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->get(
    '/sistemas/tickets/ver',
    [SistemasTicketsController::class, 'show'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->get(
    '/sistemas/tickets/crear',
    [SistemasTicketsController::class, 'createForm'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->post(
    '/sistemas/tickets',
    [SistemasTicketsController::class, 'store'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->get(
    '/sistemas/tickets/editar',
    [SistemasTicketsController::class, 'editForm'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->post(
    '/sistemas/tickets/{id}',
    [SistemasTicketsController::class, 'update'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->post(
    '/sistemas/tickets/eliminar',
    [SistemasTicketsController::class, 'delete'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->get(
    '/sistemas/tickets/exportar',
    [SistemasTicketsController::class, 'export'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->get(
    '/sistemas/tickets/resumen',
    [SistemasTicketsController::class, 'resumen'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->get(
    '/sistemas/tickets/sugerencias',
    [SistemasTicketsController::class, 'suggest'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);

$router->get(
    '/contabilidad/inventario',
    [ContabInventarioController::class, 'index'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/contabilidad/inventario/crear',
    [ContabInventarioController::class, 'createForm'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/contabilidad/inventario/editar',
    [ContabInventarioController::class, 'editForm'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/inventario',
    [ContabInventarioController::class, 'store'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/inventario/{id}',
    [ContabInventarioController::class, 'update'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->post(
    '/contabilidad/inventario/eliminar',
    [ContabInventarioController::class, 'delete'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);
$router->get(
    '/contabilidad/inventario/{id}',
    [ContabInventarioController::class, 'show'],
    ['middleware'=>['auth','role:contabilidad,administrador']]
);

$router->get(
    '/sistemas/inventario',
    [SistemasInventarioController::class, 'index'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->get(
    '/sistemas/inventario/crear',
    [SistemasInventarioController::class, 'createForm'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->get(
    '/sistemas/inventario/editar',
    [SistemasInventarioController::class, 'editForm'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->post(
    '/sistemas/inventario',
    [SistemasInventarioController::class, 'store'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->post(
    '/sistemas/inventario/{id}',
    [SistemasInventarioController::class, 'update'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);
$router->get(
    '/sistemas/inventario/{id}',
    [SistemasInventarioController::class, 'show'],
    ['middleware'=>['auth','role:sistemas,administrador']]
);

$router->get(
    '/sistemas/documentacion',
    [SistemasDocumentacionController::class, 'index'],
    ['middleware'=>['auth','role:sistemas,cumplimiento,contabilidad,redes,administrador,superusuario']]
);
$router->get(
    '/sistemas/documentacion/crear',
    [SistemasDocumentacionController::class, 'createForm'],
    ['middleware'=>['auth','role:sistemas,administrador,superusuario']]
);
$router->post(
    '/sistemas/documentacion',
    [SistemasDocumentacionController::class, 'store'],
    ['middleware'=>['auth','role:sistemas,administrador,superusuario']]
);
$router->get(
    '/sistemas/documentacion/{id}/archivo',
    [SistemasDocumentacionController::class, 'descargar'],
    ['middleware'=>['auth','role:sistemas,cumplimiento,contabilidad,redes,administrador,superusuario']]
);
$router->post(
    '/sistemas/documentacion/eliminar',
    [SistemasDocumentacionController::class, 'delete'],
    ['middleware'=>['auth','role:sistemas,administrador,superusuario']]
);

$router->get(
    '/cumplimiento/documentacion',
    [CumplimientoDocumentacionController::class, 'index'],
    ['middleware'=>['auth','role:cumplimiento,sistemas,contabilidad,administrador,superusuario']]
);
$router->get(
    '/cumplimiento/documentacion/crear',
    [CumplimientoDocumentacionController::class, 'createForm'],
    ['middleware'=>['auth','role:cumplimiento,administrador,superusuario']]
);
$router->post(
    '/cumplimiento/documentacion',
    [CumplimientoDocumentacionController::class, 'store'],
    ['middleware'=>['auth','role:cumplimiento,administrador,superusuario']]
);
$router->get(
    '/cumplimiento/documentacion/{id}/archivo',
    [CumplimientoDocumentacionController::class, 'descargar'],
    ['middleware'=>['auth','role:cumplimiento,sistemas,contabilidad,administrador,superusuario']]
);
$router->post(
    '/cumplimiento/documentacion/eliminar',
    [CumplimientoDocumentacionController::class, 'delete'],
    ['middleware'=>['auth','role:cumplimiento,administrador,superusuario']]
);

$router->get(
    '/contabilidad/documentacion',
    [ContabDocumentacionController::class, 'index'],
    ['middleware'=>['auth','role:contabilidad,sistemas,cumplimiento,administrador,superusuario']]
);
$router->get(
    '/contabilidad/documentacion/crear',
    [ContabDocumentacionController::class, 'createForm'],
    ['middleware'=>['auth','role:contabilidad,administrador,superusuario']]
);
$router->post(
    '/contabilidad/documentacion',
    [ContabDocumentacionController::class, 'store'],
    ['middleware'=>['auth','role:contabilidad,administrador,superusuario']]
);
$router->get(
    '/contabilidad/documentacion/{id}/archivo',
    [ContabDocumentacionController::class, 'descargar'],
    ['middleware'=>['auth','role:contabilidad,sistemas,cumplimiento,administrador,superusuario']]
);
$router->post(
    '/contabilidad/documentacion/eliminar',
    [ContabDocumentacionController::class, 'delete'],
    ['middleware'=>['auth','role:contabilidad,administrador,superusuario']]
);

$router->get(
    '/cumplimiento/entidades',
    [SistemasEntidadesController::class, 'index'],
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,administrador']]
);
$router->get(
    '/cumplimiento/entidades/sugerencias',
    [SistemasEntidadesController::class, 'suggest'],
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,administrador']]
);
$router->get(
    '/cumplimiento/entidades/crear',
    [SistemasEntidadesController::class, 'createForm'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->post(
    '/cumplimiento/entidades',
    [SistemasEntidadesController::class, 'create'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->get(
    '/cumplimiento/entidades/editar',
    [SistemasEntidadesController::class, 'editForm'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->post(
    '/cumplimiento/entidades/{id}',
    [SistemasEntidadesController::class, 'update'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->post(
    '/cumplimiento/entidades/eliminar',
    [SistemasEntidadesController::class, 'delete'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);

$router->get(
    '/cumplimiento/contactos',
    [CumplimientoContactosController::class, 'index'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->post(
    '/cumplimiento/contactos',
    [CumplimientoContactosController::class, 'store'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->post(
    '/cumplimiento/contactos/{id}',
    [CumplimientoContactosController::class, 'update'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->post(
    '/cumplimiento/contactos/eliminar',
    [CumplimientoContactosController::class, 'delete'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->get(
    '/cumplimiento/contactos/sugerencias',
    [CumplimientoContactosController::class, 'suggest'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);

$router->get(
    '/cumplimiento/seguimiento',
    [CumplimientoSeguimientoController::class, 'index'],
    ['middleware'=>['auth']]
);
$router->get(
    '/cumplimiento/seguimiento/crear',
    [CumplimientoSeguimientoController::class, 'createForm'],
    ['middleware'=>['auth']]
);
$router->post(
    '/cumplimiento/seguimiento',
    [CumplimientoSeguimientoController::class, 'store'],
    ['middleware'=>['auth']]
);
$router->get(
    '/cumplimiento/seguimiento/sugerencias/tickets',
    [CumplimientoSeguimientoController::class, 'ticketSearch'],
    ['middleware'=>['auth']]
);
$router->get(
    '/cumplimiento/seguimiento/tickets/{id}',
    [CumplimientoSeguimientoController::class, 'ticketInfo'],
    ['middleware'=>['auth']]
);
$router->get(
    '/cumplimiento/seguimiento/exportar',
    [CumplimientoSeguimientoController::class, 'export'],
    ['middleware'=>['auth']]
);
$router->get(
    '/cumplimiento/seguimiento/{id}',
    [CumplimientoSeguimientoController::class, 'show'],
    ['middleware'=>['auth']]
);
$router->post(
    '/cumplimiento/seguimiento/{id}',
    [CumplimientoSeguimientoController::class, 'update'],
    ['middleware'=>['auth']]
);
$router->post(
    '/cumplimiento/seguimiento/{id}/eliminar',
    [CumplimientoSeguimientoController::class, 'delete'],
    ['middleware'=>['auth']]
);

$router->get(
    '/cumplimiento/cronograma',
    [CumplimientoCronogramaController::class, 'index'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->get(
    '/cumplimiento/cronograma/exportar',
    [CumplimientoCronogramaController::class, 'export'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->get(
    '/cumplimiento/cronograma/{id}',
    [CumplimientoCronogramaController::class, 'show'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->post(
    '/cumplimiento/cronograma/{id}',
    [CumplimientoCronogramaController::class, 'update'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->post(
    '/cumplimiento/cronograma/{id}/eliminar',
    [CumplimientoCronogramaController::class, 'delete'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);

$router->get(
    '/cumplimiento/tickets',
    [CumplimientoTicketsController::class, 'index'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->get(
    '/cumplimiento/tickets/ver',
    [CumplimientoTicketsController::class, 'show'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->get(
    '/cumplimiento/tickets/crear',
    [CumplimientoTicketsController::class, 'createForm'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->post(
    '/cumplimiento/tickets',
    [CumplimientoTicketsController::class, 'store'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->get(
    '/cumplimiento/tickets/editar',
    [CumplimientoTicketsController::class, 'editForm'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->post(
    '/cumplimiento/tickets/{id}',
    [CumplimientoTicketsController::class, 'update'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->post(
    '/cumplimiento/tickets/eliminar',
    [CumplimientoTicketsController::class, 'delete'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->get(
    '/cumplimiento/tickets/exportar',
    [CumplimientoTicketsController::class, 'export'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->get(
    '/cumplimiento/tickets/sugerencias',
    [CumplimientoTicketsController::class, 'suggest'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);
$router->post(
    '/cumplimiento/tickets/{id}/estado',
    [CumplimientoTicketsController::class, 'updateStatus'],
    ['middleware'=>['auth','role:cumplimiento,administrador']]
);

$router->get('/contabilidad/contratos', [ContabContratosController::class, 'index'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->get('/contabilidad/contratos/sugerencias', [ContabContratosController::class, 'suggest'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->get('/contabilidad/contratos/crear', [ContabContratosController::class, 'createForm'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->post('/contabilidad/contratos', [ContabContratosController::class, 'create'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->post('/contabilidad/contratos/redes', [ContabContratosController::class, 'createRed'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->get('/contabilidad/contratos/editar', [ContabContratosController::class, 'editForm'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->post('/contabilidad/contratos/{id}', [ContabContratosController::class, 'update'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->post('/contabilidad/contratos/{id}/notificar', [ContabContratosController::class, 'notificar'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->get('/contabilidad/contratos/{id}/documento', [ContabContratosController::class, 'downloadDocumento'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->get('/contabilidad/contratos/adjuntos/{id}/descargar', [ContabContratosController::class, 'downloadAdjuntoContrato'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->get('/contabilidad/contratos/{id}/anexos/descargar', [ContabContratosController::class, 'downloadAnexos'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->post('/contabilidad/contratos/eliminar', [ContabContratosController::class, 'delete'], ['middleware'=>['auth','role:contabilidad,administrador']]);

$router->get('/contabilidad/facturacion', [ContabFacturacionController::class, 'index'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->get('/contabilidad/facturacion/sugerencias', [ContabFacturacionController::class, 'suggest'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->get('/contabilidad/facturacion/editar', [ContabFacturacionController::class, 'editForm'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->post('/contabilidad/facturacion/guardar', [ContabFacturacionController::class, 'save'], ['middleware'=>['auth','role:contabilidad,administrador']]);

$router->get('/contabilidad/historial', [ContabHistorialController::class, 'list'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->post('/contabilidad/historial', [ContabHistorialController::class, 'store'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->post('/contabilidad/historial/plan', [ContabHistorialController::class, 'plan'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->post('/contabilidad/historial/auto', [ContabHistorialController::class, 'auto'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->post('/contabilidad/historial/{id}/pagar', [ContabHistorialController::class, 'pay'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->post('/contabilidad/historial/{id}/eliminar', [ContabHistorialController::class, 'delete'], ['middleware'=>['auth','role:contabilidad,administrador']]);

$router->get('/contabilidad/switch', [ContabSwitchController::class, 'index'], ['middleware'=>['auth','role:contabilidad,administrador']]);
$router->post('/contabilidad/switch/cambiar', [ContabSwitchController::class, 'change'], ['middleware'=>['auth','role:contabilidad,administrador']]);

$router->get('/comercial/agenda',                [AgendaController::class, 'index'],        ['middleware'=>['auth','role:comercial,redes,cumplimiento']]);
$router->get('/comercial/agenda/sugerencias',    [AgendaController::class, 'suggest'],      ['middleware'=>['auth','role:comercial,redes,cumplimiento']]);
$router->post('/comercial/agenda',               [AgendaController::class, 'store'],        ['middleware'=>['auth','role:comercial,redes,cumplimiento']]);
$router->get('/comercial/agenda/exportar',       [AgendaController::class, 'export'],       ['middleware'=>['auth','role:comercial,redes,cumplimiento']]);
$router->post('/comercial/agenda/{id}/estado',   [AgendaController::class, 'changeStatus'], ['middleware'=>['auth','role:comercial,redes,cumplimiento']]);
$router->post('/comercial/agenda/{id}/eliminar', [AgendaController::class, 'delete'],       ['middleware'=>['auth','role:comercial,redes,cumplimiento']]);

$router->get('/comercial/contratos', [ContabContratosController::class, 'index'], ['middleware'=>['auth','role:comercial,contabilidad,administrador']]);
$router->get('/comercial/contratos/sugerencias', [ContabContratosController::class, 'suggest'], ['middleware'=>['auth','role:comercial,contabilidad,administrador']]);
$router->get('/comercial/contratos/crear', [ContabContratosController::class, 'createForm'], ['middleware'=>['auth','role:comercial,contabilidad,administrador']]);
$router->post('/comercial/contratos', [ContabContratosController::class, 'create'], ['middleware'=>['auth','role:comercial,contabilidad,administrador']]);
$router->post('/comercial/contratos/redes', [ContabContratosController::class, 'createRed'], ['middleware'=>['auth','role:comercial,contabilidad,administrador']]);
$router->get('/comercial/contratos/editar', [ContabContratosController::class, 'editForm'], ['middleware'=>['auth','role:comercial,contabilidad,administrador']]);
$router->post('/comercial/contratos/{id}', [ContabContratosController::class, 'update'], ['middleware'=>['auth','role:comercial,contabilidad,administrador']]);
$router->get('/comercial/contratos/{id}/documento', [ContabContratosController::class, 'downloadDocumento'], ['middleware'=>['auth','role:comercial,contabilidad,administrador']]);
$router->get('/comercial/contratos/adjuntos/{id}/descargar', [ContabContratosController::class, 'downloadAdjuntoContrato'], ['middleware'=>['auth','role:comercial,contabilidad,administrador']]);
$router->get('/comercial/contratos/{id}/anexos/descargar', [ContabContratosController::class, 'downloadAnexos'], ['middleware'=>['auth','role:comercial,contabilidad,administrador']]);
$router->post('/comercial/contratos/eliminar', [ContabContratosController::class, 'delete'], ['middleware'=>['auth','role:comercial,contabilidad,administrador']]);

$router->get('/shared/cantones', [UbicacionesController::class, 'cantones'], ['middleware'=>['auth']]);
$router->get('/shared/buscar-entidades', [ComercialEntidadesController::class, 'suggest'], ['middleware'=>['auth']]);

$router->get(
    '/comercial/seguimiento',
    [CronogramaController::class, 'index'],
    ['middleware'=>['auth']]
);
$router->get(
    '/comercial/seguimiento/crear',
    [CronogramaController::class, 'createForm'],
    ['middleware'=>['auth']]
);
$router->post(
    '/comercial/seguimiento',
    [CronogramaController::class, 'store'],
    ['middleware'=>['auth']]
);
$router->get(
    '/comercial/seguimiento/exportar',
    [CronogramaController::class, 'export'],
    ['middleware'=>['auth']]
);
$router->get(
    '/comercial/seguimiento/{id}',
    [CronogramaController::class, 'show'],
    ['middleware'=>['auth']]
);
$router->post(
    '/comercial/seguimiento/{id}',
    [CronogramaController::class, 'update'],
    ['middleware'=>['auth']]
);
$router->post(
    '/comercial/seguimiento/{id}/eliminar',
    [CronogramaController::class, 'delete'],
    ['middleware'=>['auth']]
);

$router->get(
    '/comercial/pendientes',
    [PendientesController::class, 'index'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/pendientes/crear',
    [PendientesController::class, 'createForm'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/pendientes',
    [PendientesController::class, 'store'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);

$router->get(
    '/comercial/pendientes/tipos',
    [PendientesController::class, 'tiposIndex'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/pendientes/tipos/json',
    [PendientesController::class, 'tiposListJson'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/pendientes/tipos',
    [PendientesController::class, 'tipoStore'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/pendientes/tipos/{id}',
    [PendientesController::class, 'tipoUpdate'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/pendientes/tipos/{id}/eliminar',
    [PendientesController::class, 'tipoDelete'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);

$router->get(
    '/comercial/pendientes/{id}',
    [PendientesController::class, 'show'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/pendientes/{id}/editar',
    [PendientesController::class, 'editForm'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/pendientes/{id}',
    [PendientesController::class, 'update'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/pendientes/{id}/estado',
    [PendientesController::class, 'updateEstado'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/pendientes/{id}/eliminar',
    [PendientesController::class, 'delete'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);

$router->get(
    '/comercial/alertas',
    [ComercialAlertasController::class, 'index'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/alertas/{id}/eliminar',
    [ComercialAlertasController::class, 'delete'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);

$router->get(
    '/comercial/gestion',
    [ComercialTicketsController::class, 'index'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestion/ver',
    [ComercialTicketsController::class, 'show'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestion/crear',
    [ComercialTicketsController::class, 'createForm'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/gestion',
    [ComercialTicketsController::class, 'store'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/gestion/seguimiento',
    [ComercialTicketsController::class, 'storeSeguimiento'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestion/{id}/contrato',
    [ComercialTicketsController::class, 'contratoPrompt'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestion/{id}/contrato/descargar',
    [ComercialTicketsController::class, 'downloadContrato'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestion/adjuntos/{id}/descargar',
    [ComercialTicketsController::class, 'downloadAdjuntoContrato'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestion/{id}/adjuntos/descargar',
    [ComercialTicketsController::class, 'downloadAdjuntosContrato'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/historial/{id}/descargar',
    [ComercialTicketsController::class, 'downloadHistorial'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestion/editar',
    [ComercialTicketsController::class, 'editForm'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/gestion/{id}',
    [ComercialTicketsController::class, 'update'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/gestion/eliminar',
    [ComercialTicketsController::class, 'delete'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestion/exportar',
    [ComercialTicketsController::class, 'export'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestion/sugerencias',
    [ComercialTicketsController::class, 'suggest'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/gestion/{id}/estado',
    [ComercialTicketsController::class, 'updateStatus'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);

$router->get(
    '/comercial/gestion/historial-seguimientos',
    [SeguimientosHistorialController::class, 'index'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestion/historial-seguimientos/{id}',
    [SeguimientosHistorialController::class, 'show'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);

$router->get(
    '/comercial/gestiones-entidades',
    function () {
        redirect('/comercial/gestiones-entidades/tickets');
    },
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestiones-entidades/tickets',
    [ComercialEntidadesTicketsController::class, 'index'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestiones-entidades/tickets/ver',
    [ComercialEntidadesTicketsController::class, 'show'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestiones-entidades/tickets/crear',
    [ComercialEntidadesTicketsController::class, 'createForm'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/gestiones-entidades/tickets',
    [ComercialEntidadesTicketsController::class, 'store'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestiones-entidades/tickets/editar',
    [ComercialEntidadesTicketsController::class, 'editForm'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/gestiones-entidades/tickets/{id}',
    [ComercialEntidadesTicketsController::class, 'update'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/gestiones-entidades/tickets/eliminar',
    [ComercialEntidadesTicketsController::class, 'delete'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestiones-entidades/tickets/exportar',
    [ComercialEntidadesTicketsController::class, 'export'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->get(
    '/comercial/gestiones-entidades/tickets/sugerencias',
    [ComercialEntidadesTicketsController::class, 'suggest'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);
$router->post(
    '/comercial/gestiones-entidades/tickets/{id}/estado',
    [ComercialEntidadesTicketsController::class, 'updateStatus'],
    ['middleware'=>['auth','role:comercial,redes,administrador']]
);

$router->get(
    '/providencias/digitadores',
    [ProvidenciasDigitadoresController::class, 'index'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->get(
    '/providencias/digitadores/crear',
    [ProvidenciasDigitadoresController::class, 'createForm'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->post(
    '/providencias/digitadores',
    [ProvidenciasDigitadoresController::class, 'store'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->post(
    '/providencias/digitadores/actualizar-estado',
    [ProvidenciasDigitadoresController::class, 'updateStatusBatch'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->get(
    '/providencias/digitadores/{id}',
    [ProvidenciasDigitadoresController::class, 'show'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->post(
    '/providencias/digitadores/{id}/eliminar',
    [ProvidenciasDigitadoresController::class, 'delete'],
    ['middleware'=>['auth','role:providencias,administrador']]
);

$router->get(
    '/providencias/entidades',
    [ProvidenciasEntidadesController::class, 'index'],
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,administrador']]
);
$router->get(
    '/providencias/entidades/sugerencias',
    [ProvidenciasEntidadesController::class, 'suggest'],
    ['middleware'=>['auth','role:comercial,contabilidad,sistemas,cumplimiento,providencias,administrador']]
);
$router->get(
    '/providencias/entidades/crear',
    [ProvidenciasEntidadesController::class, 'createForm'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->post(
    '/providencias/entidades',
    [ProvidenciasEntidadesController::class, 'create'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->get(
    '/providencias/entidades/editar',
    [ProvidenciasEntidadesController::class, 'editForm'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->post(
    '/providencias/entidades/{id}',
    [ProvidenciasEntidadesController::class, 'update'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);
$router->post(
    '/providencias/entidades/eliminar',
    [ProvidenciasEntidadesController::class, 'delete'],
    ['middleware'=>['auth','role:comercial,providencias,gerencia']]
);

$router->get(
    '/providencias/tickets',
    [ProvidenciasTicketsController::class, 'index'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->get(
    '/providencias/tickets/ver',
    [ProvidenciasTicketsController::class, 'show'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->get(
    '/providencias/tickets/crear',
    [ProvidenciasTicketsController::class, 'createForm'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->post(
    '/providencias/tickets',
    [ProvidenciasTicketsController::class, 'store'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->get(
    '/providencias/tickets/editar',
    [ProvidenciasTicketsController::class, 'editForm'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->post(
    '/providencias/tickets/{id}',
    [ProvidenciasTicketsController::class, 'update'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->post(
    '/providencias/tickets/eliminar',
    [ProvidenciasTicketsController::class, 'delete'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->get(
    '/providencias/tickets/exportar',
    [ProvidenciasTicketsController::class, 'export'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->get(
    '/providencias/tickets/sugerencias',
    [ProvidenciasTicketsController::class, 'suggest'],
    ['middleware'=>['auth','role:providencias,administrador']]
);
$router->post(
    '/providencias/tickets/{id}/estado',
    [ProvidenciasTicketsController::class, 'updateStatus'],
    ['middleware'=>['auth','role:providencias,administrador']]
);

$router->get(
    '/providencias/seguimiento',
    [ProvidenciasSeguimientoController::class, 'index'],
    ['middleware'=>['auth']]
);
$router->get(
    '/providencias/seguimiento/crear',
    [ProvidenciasSeguimientoController::class, 'createForm'],
    ['middleware'=>['auth']]
);
$router->post(
    '/providencias/seguimiento',
    [ProvidenciasSeguimientoController::class, 'store'],
    ['middleware'=>['auth']]
);
$router->get(
    '/providencias/seguimiento/sugerencias/tickets',
    [ProvidenciasSeguimientoController::class, 'ticketSearch'],
    ['middleware'=>['auth']]
);
$router->get(
    '/providencias/seguimiento/ticket/{id}',
    [ProvidenciasSeguimientoController::class, 'ticketInfo'],
    ['middleware'=>['auth']]
);
$router->get(
    '/providencias/seguimiento/exportar',
    [ProvidenciasSeguimientoController::class, 'export'],
    ['middleware'=>['auth']]
);
$router->get(
    '/providencias/seguimiento/{id}',
    [ProvidenciasSeguimientoController::class, 'show'],
    ['middleware'=>['auth']]
);
$router->post(
    '/providencias/seguimiento/{id}',
    [ProvidenciasSeguimientoController::class, 'update'],
    ['middleware'=>['auth']]
);
$router->post(
    '/providencias/seguimiento/{id}/eliminar',
    [ProvidenciasSeguimientoController::class, 'delete'],
    ['middleware'=>['auth']]
);

$router->get('/rrhh/empleados', [RRHHEmpleadosController::class, 'index'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/empleados/crear', [RRHHEmpleadosController::class, 'createForm'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/empleados/sugerencias', [RRHHEmpleadosController::class, 'suggest'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/empleados/{id}/contrato', [RRHHEmpleadosController::class, 'downloadContrato'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/empleados/{id}', [RRHHEmpleadosController::class, 'show'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/empleados', [RRHHEmpleadosController::class, 'store'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/empleados/{id}', [RRHHEmpleadosController::class, 'update'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/empleados/{id}/eliminar', [RRHHEmpleadosController::class, 'delete'], ['middleware'=>['auth','role:rrhh,administrador']]);

$router->get('/rrhh/pagos', [RRHHHistorialPagosController::class, 'index'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/pagos/show', [RRHHHistorialPagosController::class, 'show'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/pagos/{id}/comprobante', [RRHHHistorialPagosController::class, 'downloadComprobante'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/pagos', [RRHHHistorialPagosController::class, 'store'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/pagos/eliminar', [RRHHHistorialPagosController::class, 'delete'], ['middleware'=>['auth','role:rrhh,administrador']]);

$router->get('/rrhh/capacitaciones', [RRHHCapacitacionesController::class, 'index'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/capacitaciones/show', [RRHHCapacitacionesController::class, 'show'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/capacitaciones/{id}/certificado', [RRHHCapacitacionesController::class, 'downloadCertificado'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/capacitaciones', [RRHHCapacitacionesController::class, 'store'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/capacitaciones/eliminar', [RRHHCapacitacionesController::class, 'delete'], ['middleware'=>['auth','role:rrhh,administrador']]);

$router->get('/rrhh/tickets', [RRHHTicketsController::class, 'index'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/tickets/ver', [RRHHTicketsController::class, 'show'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/tickets/crear', [RRHHTicketsController::class, 'createForm'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/tickets', [RRHHTicketsController::class, 'store'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/tickets/editar', [RRHHTicketsController::class, 'editForm'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/tickets/{id}', [RRHHTicketsController::class, 'update'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/tickets/eliminar', [RRHHTicketsController::class, 'delete'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/tickets/exportar', [RRHHTicketsController::class, 'export'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/tickets/sugerencias', [RRHHTicketsController::class, 'suggest'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/tickets/{id}/estado', [RRHHTicketsController::class, 'updateStatus'], ['middleware'=>['auth','role:rrhh,administrador']]);

$router->get('/rrhh/seguimiento', [RRHHSeguimientoController::class, 'index'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/seguimiento/crear', [RRHHSeguimientoController::class, 'createForm'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/seguimiento', [RRHHSeguimientoController::class, 'store'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/seguimiento/sugerencias/tickets', [RRHHSeguimientoController::class, 'ticketSearch'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/seguimiento/ticket/{id}', [RRHHSeguimientoController::class, 'ticketInfo'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/seguimiento/exportar', [RRHHSeguimientoController::class, 'export'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/seguimiento/{id}', [RRHHSeguimientoController::class, 'show'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/seguimiento/{id}', [RRHHSeguimientoController::class, 'update'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->post('/rrhh/seguimiento/{id}/eliminar', [RRHHSeguimientoController::class, 'delete'], ['middleware'=>['auth','role:rrhh,administrador']]);

use App\Controllers\RRHH\EntidadesController as RRHHEntidadesController;

$router->get('/rrhh/entidades', [RRHHEntidadesController::class, 'index'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/entidades/sugerencias', [RRHHEntidadesController::class, 'suggest'], ['middleware'=>['auth','role:rrhh,administrador']]);
$router->get('/rrhh/entidades/crear', [RRHHEntidadesController::class, 'createForm'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/rrhh/entidades', [RRHHEntidadesController::class, 'create'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->get('/rrhh/entidades/editar', [RRHHEntidadesController::class, 'editForm'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/rrhh/entidades/{id}', [RRHHEntidadesController::class, 'update'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/rrhh/entidades/eliminar', [RRHHEntidadesController::class, 'delete'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);

$router->get('/redes/entidades', [RedesEntidadesController::class, 'index'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/entidades/sugerencias', [RedesEntidadesController::class, 'suggest'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/entidades/show', [RedesEntidadesController::class, 'show'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/entidades/crear', [RedesEntidadesController::class, 'createForm'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/redes/entidades', [RedesEntidadesController::class, 'create'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->get('/redes/entidades/editar', [RedesEntidadesController::class, 'editForm'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/redes/entidades/{id}', [RedesEntidadesController::class, 'update'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);
$router->post('/redes/entidades/eliminar', [RedesEntidadesController::class, 'delete'], ['middleware'=>['auth','role:comercial,providencias,gerencia']]);

$router->get('/redes/proyectos', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/proyectos/ver', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/proyectos/sugerencias', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/proyectos/crear', function(){ redirect('/redes/compliance/crear'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/proyectos', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/proyectos/editar', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/proyectos/{id}', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/proyectos/eliminar', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/proyectos/exportar', function(){ redirect('/redes/compliance/exportar'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/proyectos/{id}/estado', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);

$router->get('/redes/tickets', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/tickets/ver', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/tickets/crear', function(){ redirect('/redes/compliance/crear'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/tickets', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/tickets/editar', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/tickets/{id}', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/tickets/eliminar', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/tickets/exportar', function(){ redirect('/redes/compliance/exportar'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/tickets/sugerencias', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/tickets/{id}/estado', function(){ redirect('/redes/compliance'); }, ['middleware'=>['auth','role:redes,administrador']]);

$router->get('/redes/seguimiento', function(){ redirect('/redes/cronograma'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/seguimiento/crear', function(){ redirect('/redes/cronograma'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/seguimiento', function(){ redirect('/redes/cronograma'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/seguimiento/sugerencias/tickets', function(){ redirect('/redes/cronograma'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/seguimiento/ticket/{id}', function(){ redirect('/redes/cronograma'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/seguimiento/exportar', function(){ redirect('/redes/cronograma/exportar'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/seguimiento/{id}', function(){ redirect('/redes/cronograma'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/seguimiento/{id}', function(){ redirect('/redes/cronograma'); }, ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/seguimiento/{id}/eliminar', function(){ redirect('/redes/cronograma'); }, ['middleware'=>['auth','role:redes,administrador']]);

$router->get('/redes/cronograma', [RedesCronogramaController::class, 'index'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/cronograma/exportar', [RedesCronogramaController::class, 'export'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/cronograma/{id}', [RedesCronogramaController::class, 'show'], ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/cronograma/{id}', [RedesCronogramaController::class, 'update'], ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/cronograma/{id}/eliminar', [RedesCronogramaController::class, 'delete'], ['middleware'=>['auth','role:redes,administrador']]);

$router->get('/redes/llamadas', [RedesLlamadasController::class, 'index'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/llamadas/crear', [RedesLlamadasController::class, 'createForm'], ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/llamadas', [RedesLlamadasController::class, 'store'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/llamadas/editar', [RedesLlamadasController::class, 'editForm'], ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/llamadas/{id}', [RedesLlamadasController::class, 'update'], ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/llamadas/eliminar', [RedesLlamadasController::class, 'delete'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/llamadas/notificaciones', [RedesLlamadasController::class, 'notificaciones'], ['middleware'=>['auth','role:redes,administrador']]);

$router->get('/redes/compliance', [RedesComplianceController::class, 'index'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/compliance/crear', [RedesComplianceController::class, 'createForm'], ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/compliance', [RedesComplianceController::class, 'store'], ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/compliance/upload-excel', [RedesComplianceController::class, 'uploadExcel'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/compliance/editar', [RedesComplianceController::class, 'editForm'], ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/compliance/{id}', [RedesComplianceController::class, 'update'], ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/compliance/eliminar', [RedesComplianceController::class, 'delete'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/compliance/archivo/{id}', [RedesComplianceController::class, 'download'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/compliance/estadisticas', [RedesComplianceController::class, 'estadisticas'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/compliance/exportar', [RedesComplianceController::class, 'exportar'], ['middleware'=>['auth','role:redes,administrador']]);

$router->get('/redes/documentacion', [RedesDocumentacionController::class, 'index'], ['middleware'=>['auth','role:redes,sistemas,cumplimiento,contabilidad,administrador']]);
$router->get('/redes/documentacion/crear', [RedesDocumentacionController::class, 'createForm'], ['middleware'=>['auth','role:redes,administrador']]);
$router->post('/redes/documentacion', [RedesDocumentacionController::class, 'store'], ['middleware'=>['auth','role:redes,administrador']]);
$router->get('/redes/documentacion/{id}/archivo', [RedesDocumentacionController::class, 'descargar'], ['middleware'=>['auth','role:redes,sistemas,cumplimiento,contabilidad,administrador']]);
$router->post('/redes/documentacion/eliminar', [RedesDocumentacionController::class, 'delete'], ['middleware'=>['auth','role:redes,administrador']]);
