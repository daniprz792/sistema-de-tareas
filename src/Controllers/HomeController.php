<?php
namespace App\Controllers;

use App\{Auth, Respuesta};

final class HomeController
{
    /** GET / */
    public function index(): void
    {
        $u = Auth::requerir(); // si no hay sesión, redirige a /login

        Respuesta::vista('home', ['titulo' => 'Inicio', 'usuario' => $u]);
    }
}
