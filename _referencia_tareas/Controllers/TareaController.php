<?php
namespace App\Controllers;

use App\{Auth, Database, Respuesta};
use App\Models\{Tarea, Usuario};
use App\Services\{Archivos, Historial, Notificador};

final class TareaController
{
    public function index(): void
    {
        $u = Auth::requerir();
        $filtros = [
            'estado_id'      => (int) ($_GET['estado_id'] ?? 0),
            'responsable_id' => (int) ($_GET['responsable_id'] ?? 0),
            'desde'          => $_GET['desde'] ?? '',
            'hasta'          => $_GET['hasta'] ?? '',
        ];
        Respuesta::vista('tareas', [
            'usuario' => $u,
            'tareas'  => Tarea::listar($u, $filtros),
            'filtros' => $filtros,
            'csrf'    => Auth::csrf(),
            'usuarios'=> Usuario::activos(),
            'estados' => Tarea::estados(),
        ]);
    }

    public function ver(string $id): void
    {
        $u = Auth::requerir();
        $id = (int) $id;
        $tarea = $this->cargarAutorizada($u, $id);

        Respuesta::vista('tarea', [
            'usuario'       => $u,
            'tarea'         => $tarea,
            'observaciones' => Tarea::observaciones($id),
            'historial'     => Historial::deTarea($id),
            'csrf'          => Auth::csrf(),
            'estados'       => Tarea::estados(),
        ]);
    }

    public function crear(): void
    {
        $u = Auth::requerir();
        Auth::validarCsrf();

        $titulo  = trim($_POST['titulo'] ?? '');
        $desc    = trim($_POST['descripcion'] ?? '');
        $entrega = $_POST['fecha_entrega'] ?? '';
        $resp    = array_values(array_unique(array_map('intval', $_POST['responsables'] ?? [])));

        $fecha = \DateTime::createFromFormat('Y-m-d', $entrega);
        if ($titulo === '' || !$resp || !$fecha || $fecha->format('Y-m-d') !== $entrega) {
            Respuesta::json(['error' => 'Datos inválidos'], 422);
        }

        if (!Usuario::todosActivos($resp)) {
            Respuesta::json(['error' => 'Responsable inválido'], 422);
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $id = Tarea::crear($titulo, $desc, $entrega, $u['id']);
            Tarea::asignar($id, $resp);
            Historial::registrar($id, $u['id'], 'creada', null, $titulo);
            Notificador::tareaAsignada($id, $titulo, $resp);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        Archivos::guardarVarios('adjuntos', $id, null, $u['id']);
        Respuesta::redirigir("/tareas/{$id}");
    }

    public function cambiarEstado(string $id): void
    {
        $u = Auth::requerir();
        Auth::validarCsrf();
        $id = (int) $id;
        $tarea = $this->cargarAutorizada($u, $id);

        $nuevoId = (int) ($_POST['estado_id'] ?? 0);
        $nuevoNombre = Tarea::nombreEstado($nuevoId);
        if ($nuevoNombre === null) {
            Respuesta::json(['error' => 'Estado inválido'], 422);
        }

        if ((int) $tarea['estado_id'] !== $nuevoId) {
            $pdo = Database::pdo();
            $pdo->beginTransaction();
            try {
                Tarea::cambiarEstado($id, $nuevoId);
                Historial::registrar($id, $u['id'], 'estado', $tarea['estado_nombre'], $nuevoNombre);
                $pdo->commit();
            } catch (\Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
        }
        Respuesta::redirigir("/tareas/{$id}");
    }

    public function observar(string $id): void
    {
        $u = Auth::requerir();
        Auth::validarCsrf();
        $id = (int) $id;
        $this->cargarAutorizada($u, $id);

        $texto = trim($_POST['texto'] ?? '');
        if ($texto === '') {
            Respuesta::json(['error' => 'La observación está vacía'], 422);
        }

        $obsId = Tarea::agregarObservacion($id, $u['id'], $texto);
        Historial::registrar($id, $u['id'], 'observacion', null, $texto);
        Archivos::guardarVarios('evidencias', $id, $obsId, $u['id']);
        Respuesta::redirigir("/tareas/{$id}");
    }

    /** Existe + el usuario tiene permiso. Se valida SIEMPRE en el servidor. */
    private function cargarAutorizada(array $u, int $id): array
    {
        $tarea = Tarea::encontrar($id);
        if (!$tarea) {
            Respuesta::json(['error' => 'No encontrada'], 404);
        }
        if ($u['rol'] !== 'admin_liga'
            && !Tarea::esResponsable($id, $u['id'])
            && (int) $tarea['creado_por'] !== (int) $u['id']) {
            Respuesta::json(['error' => 'Prohibido'], 403);
        }
        return $tarea;
    }
}