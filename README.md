# TecnoStock | Sistema de gestión de inventario

## Descripción del proyecto

TecnoStock es una aplicación web desarrollada para la asignatura de Sistemas de Información, cuyo objetivo es facilitar la administración de productos y el control de existencias de una empresa dedicada a la comercialización de accesorios tecnológicos.

El sistema permite centralizar la información del inventario, evitar códigos duplicados, registrar movimientos y mantener actualizado el stock de los productos.

## Funcionalidades

- Inicio y cierre de sesión.
- Registro, consulta y edición de productos.
- Búsqueda por nombre, código y categoría.
- Administración de categorías.
- Desactivación de productos.
- Registro de entradas y salidas de existencias.
- Actualización automática del stock.
- Alertas de stock bajo.
- Historial de movimientos.
- Validaciones de datos.

## Tecnologías utilizadas

- HTML5.
- CSS.
- Bootstrap.
- JavaScript.
- PHP 8.
- PDO.
- MySQL / MariaDB.
- XAMPP.
- Visual Studio Code.
- GitHub.

## Base de datos

La base de datos está compuesta por cuatro tablas relacionadas:

- Usuario.
- Categoría.
- Producto.
- Movimiento.

Se utilizan claves primarias, claves foráneas y restricciones para mantener la integridad de la información.

## Instalación y ejecución

1. Descargar el repositorio.
2. Copiar la carpeta del proyecto dentro de `C:\xampp\htdocs`.
3. Iniciar Apache y MySQL desde XAMPP.
4. Acceder a phpMyAdmin.
5. Importar el archivo `sql/tecnostock.sql` para una instalación nueva.
6. Abrir el proyecto desde localhost utilizando el nombre de la carpeta correspondiente.

### Usuario de demostración

- Correo: `admin@tecnostock.local`
- Contraseña: `TecnoDemo2026!`

## Estructura del proyecto

- `app/`: conexión a la base de datos y lógica del sistema.
- `assets/`: estilos CSS, Bootstrap y JavaScript.
- `docs/`: documentación y requerimientos.
- `sql/`: script de creación de la base de datos.
- `tests/`: pruebas del sistema.
- `views/`: interfaces y formularios.
- `Evidencias/`: capturas del funcionamiento, código y base de datos.
- `index.php`: archivo principal de la aplicación.

## Pruebas de funcionamiento

Se realizaron comprobaciones manuales en un servidor local mediante XAMPP, verificando las funcionalidades principales y las reglas de negocio establecidas en el caso.

Las evidencias se encuentran disponibles en la carpeta correspondiente y los casos de prueba están documentados en `docs/pruebas.md`.

## Desarrollo y aprendizaje

El proyecto se realizó como parte de una actividad académica individual, utilizando inteligencia artificial como herramienta de apoyo para la generación, revisión y comprensión del código.

Durante el proceso participé activamente en la instalación, configuración, modificación y comprobación del sistema, realizando pruebas de funcionamiento y verificando el cumplimiento de los requerimientos establecidos en la rúbrica.

Esta experiencia permitió aplicar y reforzar conocimientos relacionados con el desarrollo web, las bases de datos relacionales y la gestión de sistemas de información.

## Información académica

- Carrera: Ingeniería Informática.
- Asignatura: Sistemas de Información.
- Proyecto: Caso 1 — TecnoStock.
- Modalidad: Individual.
- Año: 2026.
