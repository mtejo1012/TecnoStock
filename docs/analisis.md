# TecnoStock — análisis y diseño
Taller de Sistemas de Información | Caso 1 | Evaluación individual

## 1. Problema, objetivo y alcance
TecnoStock comercializa accesorios tecnológicos y utiliza una planilla que permite códigos duplicados, diferencias de existencias y falta de claridad del stock real. Se propone centralizar el catálogo y registrar cada cambio de existencias en una aplicación web local. La meta es que el encargado consulte datos consistentes y pueda identificar productos bajo el mínimo.

**Actor único:** encargado de inventario. Inicia sesión, administra productos y categorías, consulta existencias y registra movimientos. El sistema identifica al responsable mediante su sesión, no mediante un usuario elegido en el formulario.

**Dentro del alcance:** acceso, administración de productos y categorías, búsqueda, movimientos, alertas, persistencia relacional y validaciones. **Fuera del alcance:** ventas, compras a proveedores, pagos, facturación, múltiples bodegas y registro público de usuarios. Se utiliza un usuario previamente registrado.

## 2. Requerimientos y trazabilidad
| ID | Requerimiento funcional | Implementación | Evidencia a obtener |
|---|---|---|---|
| RF01 | Iniciar y cerrar sesión con usuario activo | index.php; authenticate() | T01–T02, M01 |
| RF02 | Registrar producto con todos los atributos solicitados | saveProduct(), formulario producto | T03–T04, M02 |
| RF03 | Consultar catálogo y estado | products(), página products | M02, M06 |
| RF04 | Buscar por nombre, código o categoría | products() con LIKE y parámetros | T05–T07, M03 |
| RF05 | Modificar precio, descripción, categoría, stock actual y mínimo | saveProduct(); ajuste auditado | T14, M04 |
| RF06 | Desactivar productos sin borrarlos | deactivateProduct() | T16–T17, M06 |
| RF07 | Registrar entradas y salidas con actualización automática | registerMovement(), applyMovement() | T08–T13, T15, M05 |
| RF08 | Mostrar alerta si stock actual < mínimo | lowStock(), tabla y contador | T09–T10, M05 |
| RF09 | Administrar categorías y su estado | saveCategory(), toggleCategory() | T18–T19, M07 |
| RF10 | Consultar historial de movimientos | página history, JOIN | T16, T20, M05–M06 |

RF09 y RF10 se incorporan para apoyar la responsabilidad del encargado y la trazabilidad, aunque no son pantallas enumeradas explícitamente en el producto mínimo.

## 3. Reglas de negocio
| ID | Regla del caso | Control | Prueba |
|---|---|---|---|
| RN01 | Código de producto no repetido | UNIQUE (codigo), mayúsculas y mensaje de duplicado | T04 |
| RN02 | Precio y cantidades no negativos | CHECK, tipos adecuados, validación PHP y JS; movimiento exige cantidad positiva (cero no modifica existencias) | Unitarias, T12, T21 |
| RN03 | Movimiento con fecha, tipo, cantidad, producto y usuario | NOT NULL, ENUM, FK, fecha automática, sesión | T03, T15, M05 |
| RN04 | Salida no deja stock negativo | Validación con SELECT FOR UPDATE y cálculo de stock; CHECK | T11, T13, T21 |
| RN05 | Producto con movimientos se desactiva, no se borra | UPDATE estado=0; FK RESTRICT; sin función de borrado | T16, T22 |
| RN06 | Actualizar stock tras cada movimiento válido | INSERT movimiento y UPDATE producto dentro de una transacción InnoDB | T08–T10, T15, T20 |

Decisiones complementarias: no registrar movimientos sobre productos inactivos, no asignar categorías inactivas y no desactivar una categoría mientras tenga productos activos. Los ajustes de stock desde la edición también generan un movimiento con observación automática; de esa forma el stock inicial y todos los cambios quedan auditados.

## 4. Requerimientos no funcionales
- RNF01 Usabilidad: etiquetas, mensajes, navegación consistente, interfaz responsiva con Bootstrap local.
- RNF02 Integridad: PK, FK, UNIQUE, CHECK, transacciones y control de concurrencia sobre el producto.
- RNF03 Seguridad básica: hash de contraseña, sesiones, CSRF en operaciones POST, consultas preparadas, escape de salida, acceso restringido a archivos internos mediante Apache.
- RNF04 Portabilidad y mantenibilidad: PHP 8 + PDO, servidor local XAMPP, script SQL reproducible, separación por responsabilidad, instrucciones y pruebas.

## 5. Modelo relacional
```
CATEGORIA (1) ────── (N) PRODUCTO (1) ────── (N) MOVIMIENTO (N) ────── (1) USUARIO
```
Una categoría puede tener cero o muchos productos; cada producto tiene una categoría. Un producto puede tener cero o muchos movimientos; cada movimiento corresponde a un producto. Un usuario puede registrar cero o muchos movimientos; cada movimiento tiene un responsable.

| Tabla | Clave primaria | Claves foráneas / únicas | Atributos principales |
|---|---|---|---|
| usuario | id_usuario INT UNSIGNED | correo UNIQUE | nombre VARCHAR(100), correo VARCHAR(150), clave VARCHAR(255), estado TINYINT |
| categoria | id_categoria INT UNSIGNED | nombre UNIQUE | nombre VARCHAR(80), descripcion VARCHAR(255), estado TINYINT |
| producto | id_producto INT UNSIGNED | id_categoria FK; codigo UNIQUE | codigo VARCHAR(40), nombre VARCHAR(100), descripcion VARCHAR(500), precio DECIMAL(12,2), stock_actual y stock_minimo INT, estado TINYINT |
| movimiento | id_movimiento INT UNSIGNED | id_producto FK, id_usuario FK | fecha_hora DATETIME, tipo ENUM(entrada,salida), cantidad INT, observacion VARCHAR(255) |

**Normalización:** 1FN: atributos atómicos, una fila por entidad o movimiento. 2FN: cada tabla tiene PK simple, los atributos dependen de la clave completa. 3FN: los datos de categoría y usuario no se repiten en producto ni movimiento; sus relaciones se representan con FK. El stock actual es un valor materializado derivable de movimientos para facilitar la consulta y se mantiene coherente por transacción; no se duplican datos descriptivos. La cantidad se define como entera positiva, precio DECIMAL evita errores de representación de dinero en la base y estado 0/1 permite desactivación lógica.

**Integridad y concurrencia:** se bloquea la fila de producto con SELECT FOR UPDATE en cada cambio de stock. Se comprueba el nuevo valor, se inserta el movimiento y se actualiza la cantidad. Si falla cualquiera de las operaciones, ROLLBACK revierte las modificaciones. Si el stock cambia durante una edición, se conserva el valor más reciente si no se pretendía ajustarlo o se rechaza el ajuste obsoleto. Esta garantía corresponde a operaciones por la aplicación; no se deben modificar las tablas manualmente en producción.

## 6. Arquitectura
Navegador (HTML5, Bootstrap, JS) → Apache/PHP (index.php y funciones de aplicación) → PDO con parámetros → MySQL/MariaDB (InnoDB). La respuesta vuelve como HTML. JavaScript orienta al usuario; las reglas se vuelven a validar en PHP y la base añade restricciones. Después de una modificación exitosa se redirige por GET para evitar reenvíos accidentales al recargar.

## 7. Cobertura de la rúbrica
| Criterio | Máximo | Material disponible | Pendiente de demostrar |
|---|---:|---|---|
| Análisis y requerimientos | 15 | Este documento y trazabilidad | Evidencias de ejecución |
| Base de datos e integridad | 25 | Modelo, script SQL, transacciones | Importación y pruebas con MySQL real |
| Funciones del MVP | 30 | Código PHP/HTML completo | Recorrido de punta a punta en XAMPP |
| Interfaz y validaciones | 10 | Bootstrap, CSS, JS, validaciones PHP | Capturas y prueba móvil |
| Pruebas y calidad | 10 | Scripts, resultados unitarios, historial Git | Integración y registro de evidencias |
| Video | 10 | Guion de 4:50 | Grabar, publicar y entregar enlace |

Fuentes del alcance: Caso 1 – Sistema de inventario para TecnoStock, secciones 1–10; Rúbrica de evaluación – Caso 1, páginas 1–3 (archivos entregados por la asignatura). No se adjudica puntaje anticipadamente: la evaluación depende de la ejecución y el video.
