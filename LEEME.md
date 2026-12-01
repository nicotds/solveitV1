# SolveIt

Pizarrón digital: escribes una operación o ecuación a mano, la IA la lee, tú la confirmas o corriges, y se resuelve paso a paso. Cada problema queda en tu historial.

## Instalar en XAMPP

1. Copia la carpeta en `C:\xampp\htdocs\solveit-simple`.
2. Enciende Apache y MySQL, e importa `sql/solveit.sql` en phpMyAdmin.
3. Copia `php/config.ejemplo.php` como `php/config.php` y pon tu API key y el puerto de MySQL.
4. Abre `http://localhost/solveit-simple/`.

## Dónde está cada cosa

| Archivo | Qué hace |
|---|---|
| `login.php`, `registro.php`, `logout.php` | Cuentas y sesión |
| `index.php` | Pizarrón, confirmación y solución |
| `historial.php` | Lista de problemas del usuario |
| `problema.php` | Un problema guardado y su nota |
| `php/auth.php`, `php/db.php` | Sesiones y conexión a MySQL |
| `php/problemas.php` | CRUD de la tabla `problemas` |
| `php/guardar_nota.php`, `php/borrar.php` | Editar la nota y borrar un problema |
| `php/leer.php` | Imagen → expresión |
| `php/resolver.php` | Expresión → solución, y la guarda |
| `php/ia.php` | Llamadas a DeepSeek |
| `php/validar.php`, `php/imagen.php` | Validación de la expresión y de la imagen |
| `js/pizarron.js` | Dibujo en el canvas |
| `js/solver.js` | Flujo leer → confirmar → resolver (`fetch`) |
| `js/solucion.js` | Muestra las fórmulas y los pasos |
| `js/acceso.js` | Ayudas de login y registro |
| `css/estilos.css` | Todo el diseño |
