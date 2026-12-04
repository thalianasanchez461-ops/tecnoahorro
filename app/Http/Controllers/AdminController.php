<?php

namespace App\Http\Controllers;

use App\Models\ConsejoFinanciero;
use App\Models\ContenidoEducativo;
use App\Models\Deuda;
use App\Models\Gasto;
use App\Models\Ingreso;
use App\Models\MetaAhorro;
use App\Models\Notificacion;
use App\Models\Presupuesto;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\EstadisticasGlobalesService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index()
    {
        // Conteos éticos de adopción por usuario (sin montos ni descripciones privadas)
        $ingresosCount = Ingreso::select('id_usuario', DB::raw('COUNT(*) as total'))
            ->groupBy('id_usuario')->pluck('total', 'id_usuario');
        $gastosCount = Gasto::select('id_usuario', DB::raw('COUNT(*) as total'))
            ->groupBy('id_usuario')->pluck('total', 'id_usuario');
        $metasTotalCount = MetaAhorro::select('id_usuario', DB::raw('COUNT(*) as total'))
            ->groupBy('id_usuario')->pluck('total', 'id_usuario');
        $metasCompletadasCount = MetaAhorro::where('estado', 'Completada')
            ->select('id_usuario', DB::raw('COUNT(*) as total'))
            ->groupBy('id_usuario')->pluck('total', 'id_usuario');
        $presupuestosCount = Presupuesto::select('id_usuario', DB::raw('COUNT(*) as total'))
            ->groupBy('id_usuario')->pluck('total', 'id_usuario');
        $deudasCount = Deuda::select('id_usuario', DB::raw('COUNT(*) as total'))
            ->groupBy('id_usuario')->pluck('total', 'id_usuario');
        $notificacionesSinLeerCount = Notificacion::where('leida', false)
            ->select('id_usuario', DB::raw('COUNT(*) as total'))
            ->groupBy('id_usuario')->pluck('total', 'id_usuario');

        $usuarios = Usuario::with('rol')
            ->orderByDesc('fecha_registro')
            ->get()
            ->map(function ($u) use (
                $ingresosCount,
                $gastosCount,
                $metasTotalCount,
                $metasCompletadasCount,
                $presupuestosCount,
                $deudasCount,
                $notificacionesSinLeerCount
            ) {
                $id = $u->id_usuario;
                $u->uso_plataforma = (object) [
                    'ingresos'                => (int) ($ingresosCount[$id] ?? 0),
                    'gastos'                  => (int) ($gastosCount[$id] ?? 0),
                    'movimientos'             => (int) ($ingresosCount[$id] ?? 0) + (int) ($gastosCount[$id] ?? 0),
                    'metas_total'             => (int) ($metasTotalCount[$id] ?? 0),
                    'metas_completadas'       => (int) ($metasCompletadasCount[$id] ?? 0),
                    'presupuestos'            => (int) ($presupuestosCount[$id] ?? 0),
                    'deudas'                  => (int) ($deudasCount[$id] ?? 0),
                    'notificaciones_sin_leer' => (int) ($notificacionesSinLeerCount[$id] ?? 0),
                ];

                return $u;
            });

        $consejos = ConsejoFinanciero::orderByDesc('fecha_publicacion')->get();
        $contenidos = ContenidoEducativo::orderByDesc('fecha_publicacion')->get();
        $auditorias = RegistroAuditoria::with('administrador')
            ->orderByDesc('fecha')
            ->limit(25)
            ->get();

        $totalClientes = $usuarios->where('id_rol', 2)->count();
        $clientesActivos = $usuarios->where('id_rol', 2)->where('estado', true)->count();
        $totalAdmins = $usuarios->where('id_rol', 1)->count();
        $totalMovimientos = Ingreso::count() + Gasto::count();
        $globales = EstadisticasGlobalesService::obtenerMetricasGlobales();

        return view('admin.dashboard', compact(
            'usuarios',
            'consejos',
            'contenidos',
            'auditorias',
            'totalClientes',
            'clientesActivos',
            'totalAdmins',
            'totalMovimientos',
            'globales'
        ));
    }

    public function toggleUsuario($id)
    {
        if ((int) $id === (int) Auth::id()) {
            return redirect()->route('admin.dashboard')->withErrors(['error' => 'No puedes desactivar tu propia cuenta de administrador.']);
        }

        $usuario = Usuario::findOrFail($id);
        $usuario->estado = !$usuario->estado;
        $usuario->save();

        RegistroAuditoria::create([
            'id_administrador'     => Auth::id(),
            'accion'               => $usuario->estado ? 'Activar usuario' : 'Desactivar usuario',
            'tabla_afectada'       => 'usuarios',
            'id_registro_afectado' => $usuario->id_usuario,
            'descripcion'          => 'Cambio de estado para ' . $usuario->correo,
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Estado del usuario actualizado.');
    }

    public function storeConsejo(Request $request)
    {
        $validated = $request->validate([
            'titulo'    => 'required|string|max:100',
            'categoria' => 'required|string|max:30',
            'contenido' => 'required|string',
        ]);

        $consejo = ConsejoFinanciero::create([
            'id_administrador' => Auth::id(),
            'titulo'           => $validated['titulo'],
            'categoria'        => $validated['categoria'],
            'contenido'        => $validated['contenido'],
            'estado'           => true,
        ]);

        // Notificar a los clientes activos
        $clientesIds = Usuario::where('id_rol', 2)->where('estado', true)->pluck('id_usuario');
        foreach ($clientesIds as $clienteId) {
            Notificacion::create([
                'id_usuario' => $clienteId,
                'titulo'     => 'Nuevo consejo financiero',
                'mensaje'    => mb_substr($consejo->titulo, 0, 150),
                'tipo'       => 'Consejo',
            ]);
        }

        RegistroAuditoria::create([
            'id_administrador'     => Auth::id(),
            'accion'               => 'Publicar consejo',
            'tabla_afectada'       => 'consejos_financieros',
            'id_registro_afectado' => $consejo->id_consejo,
            'descripcion'          => 'Consejo publicado: ' . $consejo->titulo,
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Consejo financiero publicado.');
    }

    public function destroyConsejo($id)
    {
        $consejo = ConsejoFinanciero::findOrFail($id);
        $titulo = $consejo->titulo;
        $consejo->delete();

        RegistroAuditoria::create([
            'id_administrador'     => Auth::id(),
            'accion'               => 'Eliminar consejo',
            'tabla_afectada'       => 'consejos_financieros',
            'id_registro_afectado' => $id,
            'descripcion'          => 'Consejo eliminado: ' . $titulo,
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Consejo financiero eliminado.');
    }

    public function storeContenido(Request $request)
    {
        $validated = $request->validate([
            'titulo'      => 'required|string|max:100',
            'descripcion' => 'required|string|max:150',
            'tipo'        => 'required|string|max:20',
            'categoria'   => 'required|string|max:30',
            'url'         => 'nullable|url|max:255',
        ]);

        $contenido = ContenidoEducativo::create([
            'id_administrador' => Auth::id(),
            'titulo'           => $validated['titulo'],
            'descripcion'      => $validated['descripcion'],
            'tipo'             => $validated['tipo'],
            'categoria'        => $validated['categoria'],
            'url'              => $validated['url'] ?? null,
            'estado'           => true,
        ]);

        // Notificar a los clientes activos
        $clientesIds = Usuario::where('id_rol', 2)->where('estado', true)->pluck('id_usuario');
        foreach ($clientesIds as $clienteId) {
            Notificacion::create([
                'id_usuario' => $clienteId,
                'titulo'     => 'Nuevo recurso educativo',
                'mensaje'    => mb_substr($contenido->titulo, 0, 150),
                'tipo'       => 'Educación',
            ]);
        }

        RegistroAuditoria::create([
            'id_administrador'     => Auth::id(),
            'accion'               => 'Publicar contenido',
            'tabla_afectada'       => 'contenido_educativo',
            'id_registro_afectado' => $contenido->id_contenido,
            'descripcion'          => 'Recurso publicado: ' . $contenido->titulo,
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Contenido educativo publicado.');
    }

    public function destroyContenido($id)
    {
        $contenido = ContenidoEducativo::findOrFail($id);
        $titulo = $contenido->titulo;
        $contenido->delete();

        RegistroAuditoria::create([
            'id_administrador'     => Auth::id(),
            'accion'               => 'Eliminar contenido',
            'tabla_afectada'       => 'contenido_educativo',
            'id_registro_afectado' => $id,
            'descripcion'          => 'Recurso eliminado: ' . $titulo,
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Contenido educativo eliminado.');
    }

    public function exportarReporteCsv(Request $request)
    {
        $tipo = $request->query('tipo', 'usuarios');
        $desde = $request->query('desde');
        $hasta = $request->query('hasta');

        if ($tipo === 'auditoria') {
            $query = RegistroAuditoria::with('administrador')->orderByDesc('fecha');
            if ($desde) {
                $query->whereDate('fecha', '>=', $desde);
            }
            if ($hasta) {
                $query->whereDate('fecha', '<=', $hasta);
            }
            $registros = $query->get();

            RegistroAuditoria::create([
                'id_administrador' => Auth::id(),
                'accion'           => 'Exportar Reporte',
                'tabla_afectada'   => 'registro_auditoria',
                'descripcion'      => 'Descarga de reporte CSV de auditoría del sistema (' . $registros->count() . ' registros).',
            ]);

            $nombreArchivo = 'reporte_auditoria_tecnoahorro_' . date('Y-m-d_His') . '.csv';

            return response()->streamDownload(function () use ($registros) {
                $handle = fopen('php://output', 'w');
                // BOM UTF-8 para que Excel reconozca tildes y eñes correctamente
                fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

                fputcsv($handle, ['ID', 'Fecha y Hora', 'Administrador', 'Acción', 'Tabla Afectada', 'Descripción'], ';');

                foreach ($registros as $aud) {
                    fputcsv($handle, [
                        $aud->id_auditoria ?? $aud->id,
                        $aud->fecha,
                        $aud->administrador->correo ?? 'ID #' . $aud->id_administrador,
                        $aud->accion,
                        $aud->tabla_afectada,
                        $aud->descripcion,
                    ], ';');
                }
                fclose($handle);
            }, $nombreArchivo, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        // Por defecto: Reporte Ético de Usuarios y Adopción (sin montos privados)
        $queryUsuarios = Usuario::orderBy('id_usuario', 'asc');
        if ($desde) {
            $queryUsuarios->whereDate('fecha_registro', '>=', $desde);
        }
        if ($hasta) {
            $queryUsuarios->whereDate('fecha_registro', '<=', $hasta);
        }
        $usuarios = $queryUsuarios->get();

        // Conteos agrupados para evitar múltiples consultas dentro del ciclo
        $ingresosCount = Ingreso::select('id_usuario', DB::raw('COUNT(*) as total'))->groupBy('id_usuario')->pluck('total', 'id_usuario');
        $gastosCount = Gasto::select('id_usuario', DB::raw('COUNT(*) as total'))->groupBy('id_usuario')->pluck('total', 'id_usuario');
        $metasCount = MetaAhorro::select('id_usuario', DB::raw('COUNT(*) as total'))->groupBy('id_usuario')->pluck('total', 'id_usuario');
        $presupuestosCount = Presupuesto::select('id_usuario', DB::raw('COUNT(*) as total'))->groupBy('id_usuario')->pluck('total', 'id_usuario');
        $deudasCount = Deuda::select('id_usuario', DB::raw('COUNT(*) as total'))->groupBy('id_usuario')->pluck('total', 'id_usuario');

        RegistroAuditoria::create([
            'id_administrador' => Auth::id(),
            'accion'           => 'Exportar Reporte',
            'tabla_afectada'   => 'usuarios',
            'descripcion'      => 'Descarga de reporte CSV de adopción y actividad de usuarios (' . $usuarios->count() . ' cuentas).',
        ]);

        $nombreArchivo = 'reporte_usuarios_adopcion_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($usuarios, $ingresosCount, $gastosCount, $metasCount, $presupuestosCount, $deudasCount) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'ID Usuario',
                'Nombre Completo',
                'Correo',
                'Rol',
                'Estado',
                'Fecha Registro',
                'Total Ingresos (Cant.)',
                'Total Gastos (Cant.)',
                'Metas Creadas',
                'Presupuestos',
                'Deudas Registradas',
            ], ';');

            foreach ($usuarios as $u) {
                $id = $u->id_usuario;
                fputcsv($handle, [
                    $id,
                    $u->nombre . ' ' . $u->apellido,
                    $u->correo,
                    $u->id_rol == 1 ? 'Administrador' : 'Cliente',
                    $u->estado ? 'Activo' : 'Inactivo',
                    $u->fecha_registro ?? 'N/D',
                    (int) ($ingresosCount[$id] ?? 0),
                    (int) ($gastosCount[$id] ?? 0),
                    (int) ($metasCount[$id] ?? 0),
                    (int) ($presupuestosCount[$id] ?? 0),
                    (int) ($deudasCount[$id] ?? 0),
                ], ';');
            }
            fclose($handle);
        }, $nombreArchivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function reporteEjecutivo()
    {
        $usuarios = Usuario::all();
        $totalClientes = $usuarios->where('id_rol', 2)->count();
        $clientesActivos = $usuarios->where('id_rol', 2)->where('estado', true)->count();
        $totalAdmins = $usuarios->where('id_rol', 1)->count();
        $totalMovimientos = Ingreso::count() + Gasto::count();
        $totalConsejos = ConsejoFinanciero::count();
        $totalContenidos = ContenidoEducativo::count();
        $globales = EstadisticasGlobalesService::obtenerMetricasGlobales();
        $ultimasAuditorias = RegistroAuditoria::with('administrador')->orderByDesc('fecha')->take(10)->get();

        RegistroAuditoria::create([
            'id_administrador' => Auth::id(),
            'accion'           => 'Generar Reporte Ejecutivo',
            'tabla_afectada'   => 'sistema',
            'descripcion'      => 'Generación de reporte ejecutivo institucional en vista imprimible / PDF.',
        ]);

        return view('admin.reporte_ejecutivo', compact(
            'totalClientes',
            'clientesActivos',
            'totalAdmins',
            'totalMovimientos',
            'totalConsejos',
            'totalContenidos',
            'globales',
            'ultimasAuditorias'
        ));
    }
}