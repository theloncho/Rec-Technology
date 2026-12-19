# Informe de pruebas de la semana 12

**REC TECHNOLOGY S.A.C. — Web comercial y tienda virtual**

El caso de la semana 12 cubre navegación, catálogo, búsqueda, carrito, pedidos, permisos y adaptación a distintos dispositivos. La verificación se ejecutó el 19 de diciembre de 2026 en la web Laravel local, conectada a la API del Core y al almacén de pruebas `WEB-PRUEBA`.

## Resultados

| Caso | Comprobación ejecutada | Resultado |
| --- | --- | --- |
| 01. Catálogo y búsqueda | Buscar M170, aplicar una categoría compatible y buscar un término sin coincidencias. | El catálogo mostró el mouse, respetó el filtro y ofreció volver al catálogo cuando no hubo resultados. |
| 02. Límites del carrito | Solicitar más unidades que las disponibles y revisar la ficha cuando parte del saldo ya estaba en el carrito. | El servidor rechazó la cantidad excesiva. La ficha mostró el límite restante y dio acceso al carrito cuando se alcanzó. |
| 03. Edición del carrito | Agregar una segunda memoria USB, volver a una unidad, agregar un SSD y retirarlo. | La cantidad se acumuló en una línea. El carrito recalculó el total después de cada cambio y quedó en S/ 82,00. |
| 04. Datos de la compra | Intentar confirmar con un teléfono sin dígitos y sin consentimiento. | La web marcó ambos campos y conservó la selección. |
| 05. Pedido integrado | Confirmar un mouse Logitech M170 y una memoria Kingston DataTraveler de 64 GB. | El Core registró el pedido V-000005 por S/ 82,00, el mismo importe del resumen de la web. |
| 06. Reintento | Volver a enviar la confirmación del mismo pedido. | La web devolvió la misma referencia. El Core conservó un único pedido y un movimiento de venta por producto. |
| 07. Stock entre sesiones | Revisar un carrito con dos unidades de mouse antes de que otra sesión compre una. Confirmarlo después de la compra. | La web devolvió la selección desactualizada al carrito y el Core no registró el segundo pedido. |
| 08. Recuperación | Simular la pérdida de la respuesta después de registrar el pedido y la caída del catálogo. | El carrito volvió a la pantalla de recuperación. Se recuperó la confirmación original sin duplicar la compra. |
| 09. Carrito vacío | Abrir el carrito sin productos mientras el catálogo está indisponible. | La página mostró el estado vacío y el total de S/ 0,00. |
| 10. Cuenta y comprobante | Comprobar el estado pendiente, emitir una boleta Beta y abrirla tras iniciar una sesión nueva. | Mis pedidos mostró V-000005 y abrió la boleta BQA1-00000004 por S/ 82,00. |
| 11. Permisos | Abrir la URL privada desde otra sesión y consultar la referencia en el seguimiento público. | La URL privada devolvió HTTP 404. El seguimiento público omitió el número de boleta. |
| 12. Adaptación | Revisar la ficha en Edge de escritorio y capturar la versión emulada de iPhone 16, de 393 píxeles CSS de ancho. | La imagen, el precio y los controles de compra se mostraron dentro del ancho emulado. [Captura de la ficha móvil](evidencias/semana12-ficha-movil.png). |

## Incidencias corregidas en la web

- **Recuperación del pedido.** El carrito ahora lleva a la pantalla de recuperación si hay una confirmación pendiente. La recuperación sigue disponible si el catálogo está fuera de servicio.
- **Carrito vacío.** La web evita consultar el catálogo cuando no hay productos que cotizar.
- **Cantidades disponibles.** La ficha descuenta las unidades que ya están en el carrito para calcular cuántas se pueden agregar. La edición en el carrito usa el saldo vigente como máximo.
- **Teléfono de contacto.** La validación exige al menos seis dígitos y admite espacios y separadores habituales.
- **Pantallas angostas.** Se ajustaron las columnas de ficha y confirmación al ancho disponible. Los controles de la ficha pueden pasar a la línea siguiente.

## Evidencia del pedido integrado

| Dato | Resultado |
| --- | --- |
| Referencia web | `ee61a438-809c-479e-bf5a-5a2db80a2638` |
| Pedido en el Core | V-000005 |
| Total confirmado | S/ 82,00 |
| Mouse Logitech M170 en WEB-PRUEBA | De 2 a 1 unidad |
| Memoria USB Kingston de 64 GB en WEB-PRUEBA | De 4 a 3 unidades |
| Comprobante Beta | BQA1-00000004 |

La boleta se generó con la simulación Beta local del Core. La compra de prueba se conserva como evidencia en el entorno local. Los cambios de código se aplicaron en la web.

La suite final de la web registró **44 pruebas aprobadas y 332 aserciones**. Se compiló el frontend con Vite. La prueba en pantalla móvil se realizó mediante emulación, y la pérdida de respuesta se reprodujo en una prueba automatizada con el receptor de demostración.
