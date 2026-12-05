# TecnoStock | Sistema local de inventario

Aplicación web de nivel básico: PHP 8 + PDO, MySQL/MariaDB (InnoDB), HTML5, Bootstrap 5 local y JavaScript. No necesita Node.js, Composer ni internet para ejecutarse.

## Revisión y material de estudio

El proyecto y su documentación se elaboraron y revisaron con asistencia de IA. Esta revisión ordena los estilos CSS y las pruebas PHP sin cambiar la lógica de la aplicación. La guía de lectura se conserva como material de estudio complementario fuera de la carpeta de la aplicación (`Material_de_estudio/leer_codigo.md` en el ZIP). Se mantienen las pruebas, el historial de cambios y los controles de integridad. El estudiante debe comprobar y comprender el sistema y seguir las normas de su curso sobre el uso de IA.

## Actualizar desde la versión original (sin perder los datos)

1. Conserva la carpeta original y exporta la base `tecnostock` desde phpMyAdmin como respaldo.
2. Copia la nueva carpeta `TecnoStock` a `C:\xampp\htdocs\TecnoStock_Basico` (renómbrala al copiarla).
3. Abre `http://localhost/TecnoStock_Basico/`. Usa el mismo usuario. No importes nuevamente el SQL si la base ya funciona: ambas versiones usan los mismos datos y los movimientos realizados en una aparecerán en la otra.
4. Comprueba el flujo y toma nuevas evidencias. Si decides sustituir la versión original, mueve su carpeta fuera de htdocs antes de copiar la nueva. Si habías personalizado la conexión o la interfaz, conserva esos cambios por separado.

## 1. Instalación en Windows con XAMPP (desde cero)

1. Extrae el ZIP. Copia la carpeta `TecnoStock` a `C:\xampp\htdocs\TecnoStock`. Debe quedar `C:\xampp\htdocs\TecnoStock\index.php` (sin doble carpeta).
2. Abre XAMPP Control Panel y pulsa **Start** en Apache y MySQL.
3. Entra a `http://localhost/phpmyadmin/`. En la pantalla principal, selecciona **Importar**, elige `TecnoStock/sql/tecnostock.sql` y pulsa Importar/Continuar. El script crea la base `tecnostock`, cuatro tablas relacionadas y datos de demostración. Importa una sola vez en una base nueva. Si ya existe una base con ese nombre, respáldala antes de cualquier cambio; el script no la borra.
4. Abre `http://localhost/TecnoStock/` en el navegador. Si Apache usa otro puerto, agrega `:puerto` después de localhost.
5. Inicia sesión con el usuario de demostración:
   - Correo: `admin@tecnostock.local`
   - Contraseña: `TecnoDemo2026!`
6. En VS Code usa Archivo > Abrir carpeta > `C:\xampp\htdocs\TecnoStock` para leer el código. No uses Live Server para PHP.

Configuración: `app/db.php` usa 127.0.0.1, puerto 3306, base tecnostock, usuario root y contraseña vacía (configuración local habitual de XAMPP). Si tu instalación es distinta, adapta el archivo o define `TS_DB_HOST`, `TS_DB_PORT`, `TS_DB_NAME`, `TS_DB_USER`, `TS_DB_PASS`. Usa PHP 8, PDO MySQL habilitado y MySQL 8.0.16+ o MariaDB 10.4+ para que CHECK se aplique. No publiques esta instalación de demostración en internet ni uses estas credenciales fuera del laboratorio. La hora se toma del servidor de base de datos.

## 2. Recorrido del MVP

- **Productos**: resumen, listado, búsqueda por nombre/código/categoría, filtros activo/inactivo, creación, edición, desactivación y alerta de stock bajo.
- **Categorías**: registro, edición, activación y desactivación; no permite desactivar una categoría con productos activos.
- **Entrada / salida**: muestra stock, valida cantidad y registra el movimiento. La salida no puede superar el stock.
- **Historial**: fecha y hora, producto, tipo, cantidad, usuario y observación; incluye stock inicial y ajustes de edición. Un producto desactivado conserva historial y código único.
- **Cerrar sesión**: finaliza el acceso; las pantallas privadas vuelven al inicio de sesión.

## 3. Archivos

| Archivo | Función |
|---|---|
| `index.php` | Controlador HTTP, navegación y selección de vistas |
| `views/` | Siete pantallas HTML/PHP con formularios y tablas Bootstrap |
| `app/db.php` | Conexión PDO y configuración |
| `app/inventory.php` | Consultas preparadas, reglas, validaciones y transacciones |
| `app/web.php` | Escape HTML, CSRF, redirecciones y mensajes |
| `assets/app.js` | Validación cliente y stock estimado |
| `assets/style.css` | Diseño responsivo propio |
| `assets/bootstrap.min.css` | Bootstrap 5.3.6, copia local |
| `sql/tecnostock.sql` | Modelo, restricciones y datos iniciales |
| `docs/analisis.md` | Análisis, modelo relacional y trazabilidad |
| `docs/pruebas.md` | Casos, pasos, resultados esperados y evidencia pendiente |
| `docs/guion_video.md` | Guion de exposición de 4:50 minutos |
| `docs/verificacion.txt` | Resultados reales obtenidos en el entorno de generación |
| `tests/unit.php` | Pruebas unitarias, sin base de datos |
| `tests/integration.php` | Pruebas de integración contra una base separada |

## 4. Pruebas desde PowerShell

Con XAMPP encendido y la carpeta abierta, ejecuta:

```powershell
cd C:\xampp\htdocs\TecnoStock
C:\xampp\php\php.exe tests/unit.php
```

Para las pruebas de integración crea una base exclusiva con el mismo script, cambiando solo el nombre de base:

```powershell
(Get-Content .\sql\tecnostock.sql -Raw -Encoding UTF8).Replace('CREATE DATABASE IF NOT EXISTS tecnostock ', 'CREATE DATABASE IF NOT EXISTS tecnostock_pruebas ').Replace('USE tecnostock;', 'USE tecnostock_pruebas;') | Set-Content -Encoding UTF8 .\sql\tecnostock_pruebas.sql
```

Importa `sql/tecnostock_pruebas.sql` por phpMyAdmin en una base nueva. Después:

```powershell
$env:TS_DB_NAME='tecnostock_pruebas'
C:\xampp\php\php.exe tests/integration.php
Remove-Item Env:TS_DB_NAME
```

Si PowerShell agrega BOM y phpMyAdmin no importa, guarda el script generado como UTF-8 sin BOM desde VS Code. Las pruebas de integración generan registros únicos y no tocan `tecnostock`. Para evidencias, captura los resultados de terminal y realiza los pasos manuales indicados en `docs/pruebas.md`.

**Estado de verificación de la revisión:** sintaxis PHP y JavaScript revisadas; 17 pruebas unitarias aprobadas. No había servidor MySQL/MariaDB ni controlador PDO MySQL en el entorno de generación, de modo que la importación SQL, pruebas de integración y recorrido de interfaz con base real deben completarse en XAMPP. No se afirma que esos ensayos ya hayan pasado.

## 5. GitHub y video

El ZIP incluye un archivo `TecnoStock-historial.bundle` fuera de la carpeta de la aplicación, con commits reales de elaboración y revisión asistida del código. Para conservar el historial, instala Git y ejecuta desde la carpeta donde extrajiste el ZIP:

```powershell
git clone .\TecnoStock-historial.bundle TecnoStock-repo
cd TecnoStock-repo
git log --oneline
```

Puedes trabajar en la copia clonada y copiarla a htdocs (la protección de Apache evita servir archivos internos). Crea un repositorio vacío en GitHub y ejecuta:

```powershell
git remote add origin https://github.com/TU-USUARIO/TecnoStock.git
git push -u origin main
```

Sustituye TU-USUARIO. Si el repositorio es privado, da acceso al docente. No incluyas contraseñas personales ni configuraciones sensibles. Graba tú mismo el video individual (máximo 5 minutos) con el guion y comparte un enlace accesible al docente. Comprueba que ambos enlaces funcionan antes de entregar. No se ha publicado un repositorio ni grabado un video en tu nombre.
