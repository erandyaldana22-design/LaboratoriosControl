# LabControl

Sistema web para administrar tres laboratorios de cómputo (HTML, CSS, JavaScript, PHP 7.4+ y MySQL).

## Archivo de inicio HTML\nLa carpeta incluye `index.html` como documento de entrada predeterminado. Este archivo redirige a `index.php`, donde inicia la aplicación PHP. Para que el sistema completo funcione, el servidor debe tener PHP y MySQL configurados.\n\n## Instalación en AMPPS
1. Copia la carpeta `labcontrol` dentro de `Ampps/www/`.
2. En AMPPS enciende **Apache** y **MySQL**.
3. Abre `http://localhost/phpmyadmin`, crea la base `labcontrol` (cotejamiento `utf8mb4_general_ci`).
4. Selecciona esa base, pestaña **Importar**, y elige `sql/labcontrol.sql`.
5. Revisa `config.php` (AMPPS usa normalmente usuario `root` y contraseña `mysql`; XAMPP, contraseña vacía).
6. Entra a `http://localhost/labcontrol/`.

## Horarios
Si la base ya estaba instalada, importa **solo** `sql/horarios.sql` (crea la tabla y carga los laboratorios 2 y 3). En una instalación nueva, importa `labcontrol.sql` y después `horarios.sql`.
El docente ve sus clases si su nombre de cuenta coincide con el del horario (en cualquier orden) o si el encargado lo vincula; el alumno las ve por el **grupo** de su perfil (ej. 5 AMP).

## Exportar
Excel (.xlsx, varias hojas) requiere la extensión `zip` de PHP (viene activada en AMPPS y en casi todos los hostings). PDF abre una vista de impresión: pulsa *Imprimir / Guardar como PDF*.

## Primer acceso
- Correo: `encargado@labcontrol.local`
- Contraseña: `Encargado2026!` (el sistema obliga a cambiarla)

Alumnos y docentes se registran en "Crea una". El encargado cambia roles y restablece contraseñas en **Usuarios**.

## Subir al hosting
1. Crea la base de datos y su usuario en el panel del hosting (el nombre puede llevar un prefijo).
2. Importa `sql/labcontrol.sql` con phpMyAdmin **antes** de publicar los archivos.
3. Edita `config.php` con host, nombre, usuario y contraseña del hosting.
4. Sube los archivos (incluidos los `.htaccess`) a `public_html` o a una subcarpeta.
5. Entra de inmediato y cambia la contraseña del encargado. Activa HTTPS.

## GitHub
`config.php` está en `.gitignore` para no publicar contraseñas. Tu compañero debe copiar `config.example.php` como `config.php`.

## Manual de uso
| Acción | Dónde | Quién |
|---|---|---|
| Ver estado y filtrar | Mapa | Todos |
| Ver ficha y programas | Mapa → computadora → Ficha técnica | Todos |
| Registrar entrada / salida | Mapa o Bitácora | Todos (cada quien su registro) |
| Reportar falla | Botón "Reportar error" | Todos |
| Seguimiento de tickets | Incidencias → ticket | Encargado |
| Equipos, programas, usuarios | Menú Administración | Encargado |
| Historial de todos | Bitácora | Encargado |
| Ver horarios (encargado: todos; docente: sus clases y grupos; alumno: sus clases y docentes) | Horarios | Todos |
| Capturar el horario del Laboratorio 1 | Horarios → pestaña Laboratorio 1 → Agregar clase | Encargado |
| Exportar usos, incidencias, historiales y horarios a Excel o PDF | Exportar datos (también en la ficha de cada equipo y en Usuarios) | Encargado |

Colores: verde disponible, azul en uso, amarillo con observación, rojo fuera de servicio.
Un equipo con un ticket sin resolver se ve amarillo, o rojo si se marcó "fuera de servicio".

## Estructura
- `*.php`: pantallas · `includes/`: conexión, sesión y planos · `api/`: actualización en vivo
- `assets/`: CSS y JavaScript · `sql/`: base de datos
- Para mover computadoras en el plano, edita `includes/planos.php`.
