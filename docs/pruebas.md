# Plan de pruebas y evidencias

## Resultado real disponible
`docs/verificacion.txt` contiene la salida de las 17 pruebas unitarias ejecutadas, verificación sintáctica PHP y JavaScript y diagnóstico de disponibilidad de PDO. Las pruebas de integración están escritas, pero pendientes de ejecutar en XAMPP con MySQL/MariaDB y PDO MySQL. Los siguientes resultados son **esperados**, no resultados observados.

## Pruebas automáticas de integración
Ejecutar `tests/integration.php` según README. El script crea un código aleatorio TEST-... en la base `tecnostock_pruebas` y encadena las operaciones.

| ID | Operación/dato de prueba | Resultado esperado |
|---|---|---|
| T01 | Correo y clave demo válidos | Usuario autenticado |
| T02 | Clave incorrecta | Sin acceso |
| T03 | Producto, stock inicial 10, mínimo 5 | Registro y movimiento inicial +10 |
| T04 | Repetir código | Excepción UNIQUE, no duplicado |
| T05–T07 | Buscar por código, nombre, categoría | Producto encontrado |
| T08 | Entrada 4 | Stock 14 |
| T09 | Salida 9 | Stock 5, sin alerta |
| T10 | Salida 1 | Stock 4, alerta |
| T11 | Salida 5 con stock 4 | Rechazo, stock y movimientos sin cambios |
| T12 | Cantidad 0 y -1 | Rechazo |
| T13 | Salida 4 con stock 4 | Stock 0 permitido |
| T14 | Cambiar categoría, descripción, precio 1234.50, mínimo 7, stock 6 | Datos actualizados, ajuste +6 |
| T15 | Usuario inexistente en movimiento | FK rechaza; transacción revertida |
| T16 | Desactivar producto | Inactivo, fuera del catálogo activo, historial conservado |
| T17 | Entrada a producto inactivo | Rechazo |
| T18 | Crear, editar, desactivar categoría vacía | Cambios persistidos |
| T19 | Desactivar categoría con activos | Rechazo |
| T20 | Sumar entradas menos salidas | Igual a stock 6 |
| T21 | SQL directo: stock -1 | CHECK rechaza |
| T22 | SQL directo: DELETE producto con movimientos | FK RESTRICT rechaza |

## Recorrido manual (interfaz)
Usar base `tecnostock` y datos iniciales. Si ya se ejecutó la demostración, usa un código distinto o una base de demostración nueva. Completa el registro con resultado real, estado y captura. No publiques datos personales.

| ID | Pasos | Resultado esperado | Resultado real / evidencia |
|---|---|---|---|
| M01 | Abrir URL sin sesión; probar clave incorrecta y luego correcta | Login obligatorio; error claro; inventario al ingresar | Pendiente |
| M02 | Crear DEMO-001, Teclado USB, categoría Periféricos, descripción Teclado básico, precio 12990, stock 10, mínimo 5; intentar duplicar el código | Alta y listado; duplicado rechazado | Pendiente |
| M03 | Buscar sucesivamente DEMO-001, Teclado USB y Periféricos | Se encuentra el producto por los tres criterios | Pendiente |
| M04 | Editar precio 11990, descripción Teclado compacto, categoría Cables y adaptadores, mínimo 5, stock 12 | Cambios visibles y movimiento ajuste +2 | Pendiente |
| M05 | Entrada 3 → 15; salida 11 → 4; volver al catálogo; intentar salida 5; revisar historial | Stock bajo; rechazo sin cambios; fecha, tipo, cantidad y usuario visibles | Pendiente |
| M06 | Desactivar DEMO-001, filtrar Todos/Desactivados y abrir historial | Estado desactivado; historial permanece; no aparece en selección de movimientos | Pendiente |
| M07 | Crear categoría Demo, cambiar descripción, desactivar y reactivar; intentar desactivar Periféricos | Cambios válidos; categoría con productos activos protegida | Pendiente |
| M08 | Crear con precio -1, stock -1, nombre vacío; repetir con JS deshabilitado | Cliente y servidor rechazan; no se guarda producto inválido | Pendiente |
| M09 | Reducir ventana a 375 px; revisar menú, formulario y tabla | Formularios adaptables y tabla con desplazamiento horizontal | Pendiente |
| M10 | Cerrar sesión y abrir URL de historial directamente | Redirección lógica al formulario de acceso; sin datos privados | Pendiente |

## Comprobación de integridad en phpMyAdmin
En SQL de `tecnostock`, consultar discrepancias (resultado esperado: cero filas):

```sql
SELECT p.codigo,p.stock_actual,
       COALESCE(SUM(CASE WHEN m.tipo='entrada' THEN m.cantidad ELSE -m.cantidad END),0) AS stock_calculado
FROM producto p LEFT JOIN movimiento m ON m.id_producto=p.id_producto
GROUP BY p.id_producto,p.codigo,p.stock_actual
HAVING p.stock_actual <> stock_calculado;
```

Guarda capturas de catálogo con alerta, historial, rechazo de duplicado, salida excesiva, vista móvil, terminal de pruebas y consulta de integridad. Identifica cada captura por caso, fecha y resultado observado. Registra cualquier falla y corrígela antes de publicar. El log real de Git documenta la elaboración; añade nuevos commits con los cambios propios.
