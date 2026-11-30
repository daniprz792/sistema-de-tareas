<?php
namespace App\Controllers;

use App\{Auth, Database, Respuesta};
use App\Models\{Tarea, Usuario};
use App\Services\{Archivos, Avisos, Historial};

final class TareaController
{
    private const VISTAS = ['asignadas', 'vencidas', 'entregadas', 'completadas', 'asignadas_por_mi', 'todas'];

    /** GET /tareas */
    public function index(): void
    {
        $usuario = Auth::requerir();

        $vista = (string) ($_GET['vista'] ?? 'asignadas');
        if (!in_array($vista, self::VISTAS, true)) {
            $vista = 'asignadas';
        }

        $filtros = [
            'estado_id' => $vista === 'todas' ? max(0, (int) ($_GET['estado_id'] ?? 0)) : 0,
            'responsable_id' => Auth::esAdmin($usuario) ? max(0, (int) ($_GET['responsable_id'] ?? 0)) : 0,
            'buscar' => trim((string) ($_GET['buscar'] ?? '')),
            'desde' => trim((string) ($_GET['desde'] ?? '')),
            'hasta' => trim((string) ($_GET['hasta'] ?? '')),
            'vista' => $vista,
            'tarde' => in_array($vista, ['entregadas', 'completadas'], true) && (int) ($_GET['tarde'] ?? 0) === 1,
            // En "Asignadas por mí": tarjeta elegida (pendientes, por revisar, vencidas o completadas)
            'grupo' => $vista === 'asignadas_por_mi'
                && in_array($_GET['grupo'] ?? '', ['asignadas', 'entregadas', 'vencidas', 'completadas'], true)
                ? (string) $_GET['grupo']
                : '',
        ];

        Respuesta::vista('tareas/index', [
            'titulo' => 'Tareas',
            'usuario' => $usuario,
            'tareas' => Tarea::listarConFiltros($usuario, $filtros),
            'conteos' => Tarea::conteos($usuario),
            // Las tarjetas de "Asignadas por mí" muestran lo que el usuario asignó a otros
            'conteosPorMi' => $vista === 'asignadas_por_mi' ? Tarea::conteosAsignadasPorMi($usuario) : null,
            'filtros' => $filtros,
            'usuarios' => Usuario::activos(),
            'estados' => Tarea::estados(),
        ]);
    }

    /** GET /tareas/{id}/observaciones (fragmento para el modal) */
    public function observaciones(string $id): void
    {
        $usuario = Auth::requerir();
        $tarea = $this->tareaVisible($usuario, (int) $id);

        Respuesta::fragmento('tareas/_observaciones', [
            'tarea' => $tarea,
            'usuario' => $usuario,
            'observaciones' => Tarea::observaciones((int) $tarea['id']),
            'esResponsable' => Tarea::esResponsable((int) $tarea['id'], (int) $usuario['id']),
        ]);
    }

    /** GET /tareas/{id} */
    public function ver(string $id): void
    {
        $usuario = Auth::requerir();
        $tarea = $this->tareaVisible($usuario, (int) $id);
        $tareaId = (int) $tarea['id'];
        $vistaVolver = $this->vistaRetorno();

        $errorObservacion = $_SESSION['error_observacion'] ?? null;
        unset($_SESSION['error_observacion']);

        Respuesta::vista('tareas/ver', [
            'titulo' => 'Detalle de tarea',
            'usuario' => $usuario,
            'tarea' => $tarea,
            'vistaVolver' => $vistaVolver,
            'urlVolverTareas' => url('tareas') . '?vista=' . rawurlencode($vistaVolver),
            'adjuntos' => Tarea::adjuntos($tareaId),
            'responsables' => Tarea::nombresResponsables($tareaId),
            'observaciones' => Tarea::observaciones($tareaId),
            'historial' => Historial::deTarea($tareaId),
            'estados' => Tarea::estados(),
            'esResponsable' => Tarea::esResponsable($tareaId, (int) $usuario['id']),
            'puedeEntregar' => Tarea::puedeEntregar($usuario, $tarea),
            'puedeFinalizar' => Tarea::puedeFinalizar($usuario, $tarea),
            'puedeEditar' => Tarea::puedeEditar($usuario, $tarea),
            'puedeObservar' => Tarea::puedeObservar($usuario, $tarea),
            'errorObservacion' => $errorObservacion,
        ]);
    }

    /** POST /tareas */
    public function crear(): void
    {
        $usuario = Auth::requerir();
        Auth::validarCsrf();

        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $fechaEntrega = (string) ($_POST['fecha_entrega'] ?? '');
        $responsables = $this->idsResponsables();
        $fecha = \DateTime::createFromFormat('!Y-m-d', $fechaEntrega);

        if ($titulo === '' || mb_strlen($titulo) > 200) {
            Respuesta::error(422, 'El título es obligatorio');
        }
        if (!$fecha || $fecha->format('Y-m-d') !== $fechaEntrega) {
            Respuesta::error(422, 'Indica una fecha de entrega valida');
        }
        if ($fechaEntrega < date('Y-m-d')) {
            Respuesta::error(422, 'La fecha de entrega no puede ser anterior a hoy');
        }
        if (!Tarea::todosActivos($responsables)) {
            Respuesta::error(422, 'Selecciona al menos un responsable activo');
        }

        $uid = (int) $usuario['id'];
        $id = $this->enTransaccion(static function () use ($titulo, $descripcion, $fechaEntrega, $responsables, $uid): int {
            $id = Tarea::crear($titulo, $descripcion, $fechaEntrega, $uid);
            Tarea::asignar($id, $responsables);
            Historial::registrar($id, $uid, 'creada', null, $titulo);
            return $id;
        });

        // Archivos y correos van DESPUÉS del commit: un archivo en disco no se deshace con rollBack,
        // y un fallo de correo no debe deshacer la tarea
        Archivos::guardarVarios('adjuntos', $id, null, $uid);
        Avisos::asignacion($id, $titulo, $descripcion, $responsables, $usuario['nombre']);

        Respuesta::redirigir('/tareas');
    }

    /** POST /tareas/{id}/entregar */
    public function entregar(string $id): void
    {
        $usuario = Auth::requerir();
        Auth::validarCsrf();

        $tarea = $this->tareaExistente((int) $id);
        $id = (int) $tarea['id'];
        if (!Tarea::puedeEntregar($usuario, $tarea)) {
            Respuesta::error(403, 'No puedes entregar esta tarea.');
        }

        $vistaVolver = $this->vistaRetorno();
        $estadoId = $this->estadoId('En Proceso');
        $uid = (int) $usuario['id'];
        $texto = trim((string) ($_POST['texto'] ?? ''));
        $conObservacion = $texto !== '' || $this->hayArchivos('evidencias');

        $observacionId = $this->enTransaccion(static function () use ($id, $uid, $estadoId, $tarea, $texto, $conObservacion): ?int {
            Tarea::cambiarEstado($id, $estadoId);
            Historial::registrar($id, $uid, 'estado', $tarea['estado_nombre'], 'En Proceso');

            if (!$conObservacion) {
                return null;
            }
            $observacionId = Tarea::agregarObservacion($id, $uid, $texto);
            Historial::registrar($id, $uid, 'observacion', null, $texto !== '' ? $texto : '(evidencia adjunta)');
            return $observacionId;
        });

        if ($observacionId !== null) {
            Archivos::guardarVarios('evidencias', $id, $observacionId, $uid);
        }
        Avisos::entrega($tarea, $usuario);

        Respuesta::redirigir("/tareas/{$id}?volver=" . rawurlencode($vistaVolver));
    }

    /** POST /tareas/{id}/finalizar */
    public function finalizar(string $id): void
    {
        $usuario = Auth::requerir();
        Auth::validarCsrf();

        $tarea = $this->tareaExistente((int) $id);
        $id = (int) $tarea['id'];
        if (!Tarea::puedeFinalizar($usuario, $tarea)) {
            Respuesta::error(403, 'Solo quien asignó la tarea (o el administrador) puede finalizarla, y solo después de que sea entregada.');
        }

        $estadoId = $this->estadoId('Ejecutado');
        $uid = (int) $usuario['id'];

        $this->enTransaccion(static function () use ($id, $uid, $estadoId, $tarea): void {
            Tarea::cambiarEstado($id, $estadoId);
            Historial::registrar($id, $uid, 'estado', $tarea['estado_nombre'], 'Ejecutado');
        });

        Avisos::finalizada($tarea, $usuario);

        Respuesta::redirigir("/tareas/{$id}");
    }

    /** POST /tareas/{id}/observaciones (también "Devolver para corrección") */
    public function observar(string $id): void
    {
        $usuario = Auth::requerir();
        Auth::validarCsrf();

        $tarea = $this->tareaExistente((int) $id);
        $id = (int) $tarea['id'];
        if (!Tarea::puedeObservar($usuario, $tarea)) {
            Respuesta::error(403, 'Solo los responsables, el administrador o quien asignó la tarea (después de la entrega) pueden agregar observaciones.');
        }

        $texto = trim((string) ($_POST['texto'] ?? ''));
        if ($texto === '' && !$this->hayArchivos('evidencias')) {
            $_SESSION['error_observacion'] = 'Escribe una observación o adjunta una evidencia.';
            Respuesta::redirigir("/tareas/{$id}#observaciones");
        }

        // "Devolver para corrección": solo quien asignó (o el admin) y solo si la tarea está entregada
        $esCreador = (int) $tarea['creado_por'] === (int) $usuario['id'];
        $devolver = !empty($_POST['devolver']) && Tarea::puedeFinalizar($usuario, $tarea);
        if ($devolver && $texto === '') {
            $_SESSION['error_observacion'] = 'Para devolver la tarea, escribe qué debe corregirse.';
            Respuesta::redirigir("/tareas/{$id}#observaciones");
        }
        $estadoPendienteId = $devolver ? $this->estadoId('Pendiente') : null;
        $uid = (int) $usuario['id'];

        $observacionId = $this->enTransaccion(static function () use ($id, $uid, $tarea, $texto, $estadoPendienteId): int {
            if ($estadoPendienteId !== null) {
                Tarea::cambiarEstado($id, $estadoPendienteId);
                Historial::registrar($id, $uid, 'devuelta', $tarea['estado_nombre'], 'Pendiente');
            }
            $observacionId = Tarea::agregarObservacion($id, $uid, $texto);
            Historial::registrar($id, $uid, 'observacion', null, $texto !== '' ? $texto : '(evidencia adjunta)');
            return $observacionId;
        });

        Archivos::guardarVarios('evidencias', $id, $observacionId, $uid);

        // Si quien asignó la tarea deja una observación, los responsables se enteran por correo
        if ($devolver || $esCreador) {
            Avisos::observacion($tarea, $usuario, $texto, $devolver);
        }

        Respuesta::redirigir("/tareas/{$id}#observaciones");
    }

    /** GET /tareas/{id}/editar */
    public function editar(string $id): void
    {
        $usuario = Auth::requerir();
        $tarea = $this->tareaExistente((int) $id);
        if (!Tarea::puedeEditar($usuario, $tarea)) {
            Respuesta::error(403, 'Solo quien asignó la tarea puede editarla.');
        }

        $error = $_SESSION['error_edicion'] ?? null;
        unset($_SESSION['error_edicion']);

        Respuesta::vista('tareas/editar', [
            'titulo' => 'Editar: ' . $tarea['titulo'],
            'usuario' => $usuario,
            'tarea' => $tarea,
            'vistaVolver' => $this->vistaRetorno(),
            'usuarios' => Usuario::activos(),
            'responsablesActuales' => Tarea::responsablesIds((int) $tarea['id']),
            'imagenes' => Tarea::imagenesDeTarea((int) $tarea['id']),
            'error' => $error,
        ]);
    }

    /** POST /tareas/{id}/editar */
    public function actualizar(string $id): void
    {
        $usuario = Auth::requerir();
        Auth::validarCsrf();

        $tarea = $this->tareaExistente((int) $id);
        $id = (int) $tarea['id'];
        if (!Tarea::puedeEditar($usuario, $tarea)) {
            Respuesta::error(403, 'Solo quien asignó la tarea puede editarla.');
        }

        $queryVolver = '?volver=' . rawurlencode($this->vistaRetorno());

        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $fechaEntrega = (string) ($_POST['fecha_entrega'] ?? '');
        $responsables = $this->idsResponsables();
        $reemplazarImagenRaw = trim((string) ($_POST['reemplazar_imagen_id'] ?? ''));
        $reemplazarImagenId = $reemplazarImagenRaw === ''
            ? null
            : filter_var($reemplazarImagenRaw, FILTER_VALIDATE_INT);
        $fecha = \DateTime::createFromFormat('!Y-m-d', $fechaEntrega);

        $error = null;
        if ($titulo === '' || mb_strlen($titulo) > 200) {
            $error = 'El título es obligatorio y no puede superar los 200 caracteres.';
        } elseif (!$fecha || $fecha->format('Y-m-d') !== $fechaEntrega) {
            $error = 'Indica una fecha de entrega válida.';
        } elseif ($fechaEntrega !== $tarea['fecha_entrega'] && $fechaEntrega < date('Y-m-d')) {
            $error = 'La nueva fecha no puede ser anterior a hoy.';
        } elseif (!Tarea::todosActivos($responsables)) {
            $error = 'Selecciona al menos un responsable activo.';
        } elseif ($reemplazarImagenRaw !== '' && ($reemplazarImagenId === false || $reemplazarImagenId < 1)) {
            $error = 'Selecciona una imagen válida para reemplazar.';
        }

        if ($error !== null) {
            $_SESSION['error_edicion'] = $error;
            Respuesta::redirigir("/tareas/{$id}/editar{$queryVolver}");
        }

        $actuales = Tarea::responsablesIds($id);
        $agregar = array_values(array_diff($responsables, $actuales));
        $quitar = array_values(array_diff($actuales, $responsables));
        $nombresAntes = Tarea::nombresResponsables($id);
        $uid = (int) $usuario['id'];

        $this->enTransaccion(static function () use ($id, $uid, $tarea, $titulo, $descripcion, $fechaEntrega, $agregar, $quitar, $nombresAntes): void {
            Tarea::actualizar($id, $titulo, $descripcion, $fechaEntrega);
            Tarea::quitarResponsables($id, $quitar);
            Tarea::asignar($id, $agregar);

            if ($titulo !== $tarea['titulo']) {
                Historial::registrar($id, $uid, 'titulo', $tarea['titulo'], $titulo);
            }
            if ($descripcion !== (string) $tarea['descripcion']) {
                Historial::registrar($id, $uid, 'descripcion', (string) $tarea['descripcion'], $descripcion);
            }
            if ($fechaEntrega !== $tarea['fecha_entrega']) {
                Historial::registrar($id, $uid, 'fecha_entrega', $tarea['fecha_entrega'], $fechaEntrega);
            }
            if ($agregar || $quitar) {
                Historial::registrar($id, $uid, 'responsables', $nombresAntes, Tarea::nombresResponsables($id));
            }
        });

        Archivos::guardarImagen('imagen', $id, $uid, $reemplazarImagenId === null ? null : (int) $reemplazarImagenId);

        // Solo avisa a los responsables recién agregados
        Avisos::asignacion($id, $titulo, $descripcion, $agregar, $usuario['nombre']);

        Respuesta::redirigir("/tareas/{$id}{$queryVolver}");
    }

    /** POST /tareas/{id}/cancelar */
    public function cancelar(string $id): void
    {
        $usuario = Auth::requerir();
        Auth::validarCsrf();

        $tarea = $this->tareaExistente((int) $id);
        $id = (int) $tarea['id'];
        if (!Tarea::puedeEditar($usuario, $tarea)) {
            Respuesta::error(403, 'Solo quien asignó la tarea puede cancelarla.');
        }

        $estadoId = $this->estadoId('Cancelado');
        $uid = (int) $usuario['id'];

        $this->enTransaccion(static function () use ($id, $uid, $estadoId, $tarea): void {
            Tarea::cambiarEstado($id, $estadoId);
            Historial::registrar($id, $uid, 'estado', $tarea['estado_nombre'], 'Cancelado');
        });

        Respuesta::redirigir("/tareas/{$id}");
    }

    /*  Ayudas internas  */

    /** La tarea o un 404. */
    private function tareaExistente(int $id): array
    {
        return Tarea::encontrar($id) ?? Respuesta::error(404, 'La tarea no existe.');
    }

    /** La tarea, si existe y el usuario puede verla (admin: todas; los demás: creadas o asignadas). */
    private function tareaVisible(array $usuario, int $id): array
    {
        $tarea = $this->tareaExistente($id);
        if (!Tarea::puedeVer($usuario, $tarea)) {
            Respuesta::error(403, 'No tienes acceso a esta tarea.');
        }
        return $tarea;
    }

    private function estadoId(string $nombre): int
    {
        return Tarea::estadoIdPorNombre($nombre) ?? Respuesta::error(500, "No existe el estado «{$nombre}».");
    }

    /** Ejecuta $trabajo dentro de una transacción y devuelve lo que este retorne. */
    private function enTransaccion(callable $trabajo): mixed
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $resultado = $trabajo();
            $pdo->commit();
            return $resultado;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** IDs de responsables enviados en el formulario: enteros positivos, sin repetir. */
    private function idsResponsables(): array
    {
        return array_values(array_unique(array_filter(
            array_map('intval', (array) ($_POST['responsables'] ?? [])),
            static fn (int $id): bool => $id > 0
        )));
    }

    private function hayArchivos(string $campo): bool
    {
        $nombres = $_FILES[$campo]['name'] ?? null;
        return is_array($nombres) && count(array_filter($nombres, static fn ($nombre): bool => $nombre !== '')) > 0;
    }

    private function vistaRetorno(): string
    {
        $vista = (string) ($_GET['volver'] ?? 'asignadas');
        return in_array($vista, self::VISTAS, true) ? $vista : 'asignadas';
    }
}
