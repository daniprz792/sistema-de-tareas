# Sistema de Tickets — guía del proyecto

Base funcional con **login, cierre de sesión e inicio protegido**. Todo lo demás se construye
siguiendo el mismo patrón.

## 1. Poner en marcha

```bash
composer dump-autoload                  # genera vendor/autoload.php (solo la 1ª vez o si agregas carpetas)
mysql -u root < database/schema.sql     # o importar el archivo en phpMyAdmin
php tools/probar_db.php                 # debe decir "Conexión OK"
php tools/crear_usuario.php "Tu Nombre" tu@correo.com "Clave1234" admin
```

Abrir **http://localhost/Ticket/** (Apache con `mod_rewrite` y `AllowOverride All`).
El `.htaccess` de la raíz manda todo a `public/`; el de `public/` manda todo a `index.php`.

> La configuración (BD) está en `.env`. Hay un ejemplo en `.env.example`.
> El proyecto detecta solo su carpeta (`BASE_URL`). Por eso en las vistas **nunca** se escribe
> `href="/login"`, sino `href="<?= url('login') ?>"`. En los controladores sí se usa
> `Respuesta::redirigir('/login')`, que agrega la carpeta automáticamente.

## 2. Estructura

```
Ticket/
├── public/                 ÚNICA carpeta visible desde el navegador
│   ├── index.php           punto de entrada: toda petición pasa por aquí
│   ├── .htaccess           (Apache) redirige todo a index.php
│   ├── css/  js/  img/
├── routes/web.php          lista de URLs -> controlador@método
├── src/                    código PHP (namespace App\)
│   ├── bootstrap.php       autoload, .env, sesión, función e()
│   ├── config.php          configuración leída de .env
│   ├── Database.php        conexión PDO única
│   ├── Router.php          resuelve la URL y llama al controlador
│   ├── Respuesta.php       vista(), redirigir(), error(), json()
│   ├── Auth.php            sesión, permisos y CSRF
│   ├── Controllers/        reciben la petición y deciden qué responder
│   ├── Models/             TODO el SQL vive aquí
│   └── Views/              HTML (plantillas PHP)
│       ├── layouts/        app.php (con sesión) / invitado.php (sin sesión)
│       ├── auth/login.php
│       ├── home.php
│       └── error.php
├── database/schema.sql     script de la base de datos
├── tools/                  scripts de consola
└── _referencia_tareas/     código anterior del módulo de tareas (NO se carga; para consultar)
```

## 3. Cómo viaja una petición (ejemplo: login)

1. Navegador → `POST /login`
2. `public/index.php` carga `bootstrap.php` y `routes/web.php`
3. `Router` encuentra `/login` → `LoginController::login()`
4. El controlador valida CSRF, lee `$_POST` y llama a `Usuario::porEmail()` (modelo)
5. Si la clave es correcta → `Auth::iniciarSesion()` y `Respuesta::redirigir('/')`
6. Si no → `Respuesta::vista('auth/login', [...], 'invitado')` con el error

## 4. Receta para agregar un módulo (ej. Tickets / Tareas)

1. **BD**: agrega las tablas al final de `database/schema.sql` y ejecútalas.
2. **Modelo** `src/Models/Ticket.php`: métodos estáticos con SQL preparado (`?`).
3. **Controlador** `src/Controllers/TicketController.php`: cada método empieza con
   `$u = Auth::requerir();` y, si es POST, `Auth::validarCsrf();`.
4. **Vistas** `src/Views/tickets/index.php`, `.../ver.php`: solo HTML + `<?= e($dato) ?>`.
   No pongas `<html>`, `<head>` ni la barra: eso ya lo pone el layout.
5. **Rutas** en `routes/web.php`.
6. **Enlace** en `src/Views/home.php`.

En `_referencia_tareas/` está el código que ya se había escrito para tareas (controlador, modelo,
servicios y vistas). Sirve de base; al pasarlo hay que:
- mover las vistas a `src/Views/tareas/` y dejar solo el contenido (quitar `<html>`, `<head>`, barra),
- cambiar `Respuesta::vista('tareas', ...)` por `Respuesta::vista('tareas/index', ...)`,
- cambiar el rol `'admin_liga'` por `'admin'`,
- crear las tablas que usa (`estados`, `tareas`, `tarea_responsables`, `tarea_observaciones`,
  `tarea_historial`, `adjuntos`, `cola_correos`) y la carpeta `storage/uploads`.

## 5. Reglas que no se rompen

- Todo lo que se imprime en HTML va con `e()`.
- Todo SQL con consultas preparadas; nunca concatenar `$_POST`/`$_GET`.
- Todo formulario POST lleva `<input type="hidden" name="csrf" value="<?= e($csrf) ?>">`.
- Los permisos se validan en el **servidor** (controlador), no solo ocultando botones.
- Contraseñas siempre con `password_hash()` / `password_verify()`.
- Nada de lógica ni SQL dentro de `public/`.
