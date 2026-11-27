<?php
namespace App\Controllers;

use App\{Auth, Respuesta};
use App\Models\Tarea;
use App\Services\Historial;

final class HomeController
{
    /** GET / — panel de inicio */
    public function index(): void
    {
        $usuario = Auth::requerir(); // si no hay sesión, redirige a /login

        // Semana actual de lunes a domingo
        $lunes = new \DateTimeImmutable('monday this week');
        $domingo = $lunes->modify('+6 days');

        Respuesta::vista('home', [
            'titulo' => 'Inicio',
            'menuActivo' => 'inicio',
            'usuario' => $usuario,
            'conteos' => Tarea::conteos($usuario),
            'proximas' => Tarea::proximasEntregas($usuario, 5),
            'revision' => Tarea::porRevisar($usuario, 4),
            'lunes' => $lunes,
            'entregasSemana' => Tarea::entregasPorDia($usuario, $lunes->format('Y-m-d'), $domingo->format('Y-m-d')),
            'cumplimiento' => Tarea::cumplimientoMes($usuario),
            'actividad' => Historial::reciente($usuario, 6),
        ]);
    }
}
