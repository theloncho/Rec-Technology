# Integración de la web con REC Technology CORE

La web local consulta el catálogo de REC mediante la API del Core. La verificación posterior al IQ03 recorrió también el envío y seguimiento de un pedido sobre copias aisladas de las bases PostgreSQL.

## Configuración

```dotenv
COMMERCE_DRIVER=core
COMMERCE_URL=https://servidor-core.example/api/v1/storefront
COMMERCE_TOKEN=llave-de-tienda-virtual-generada-para-la-empresa
COMMERCE_ORDERS_ENABLED=false
```

La llave se genera y queda asociada a una empresa desde el panel del CORE. Se envía como `Authorization: Bearer ...`; no se envía `X-Company-ID`, pues el CORE resuelve la empresa a partir de la llave. Los valores reales solo se guardan en `.env`, nunca en el navegador o el repositorio. Se exige HTTPS fuera de local/testing. El CORE también requiere empresa activa, base tenant aprovisionada, módulo `storefront_api` habilitado y llave vigente.

## Catálogo

La web solicita `GET /categories`, que entrega un árbol, y `GET /products?per_page=100&page=N`, recorriendo la paginación del CORE. Adapta SKU a identificador de producto, precio efectivo a céntimos, existencias a cantidades enteras, categorías a una lista plana e imagen primaria autorizada o sustituto local.

El CORE devuelve productos activos con `sku`, `effective_price`, `price_includes_tax`, `tax_classification`, `currency_code`, `available_stock` y `category`. No existe un indicador separado de publicación en esta API: los productos activos se exponen a la tienda. La empresa debe validar en el CORE qué productos activa antes de emitir una llave para el catálogo. La adaptación admite hasta 5000 productos por sincronización. La tienda opera en PEN y cantidades enteras; otra moneda o un producto sin precio detiene la lectura en vez de inventar valores.

## Pedidos

Cuando se habilite, la web enviará `external_reference` con el UUID estable del checkout, los datos de contacto y `items` con SKU y cantidad. No enviará un total autorizado ni un precio desde el navegador. El CORE resuelve la lista de precios y almacén configurados en la llave.

La creación está deshabilitada por defecto (`COMMERCE_ORDERS_ENABLED=false`). **El endpoint actual del CORE registra el pedido como venta confirmada y descuenta existencias dentro de la transacción.** Antes de habilitarlo, Fredy y el supervisor deben confirmar que ese es el flujo esperado para una solicitud de tienda que no cobra en línea, además del tratamiento de precios e impuestos.

El CORE hace replay idempotente buscando `external_reference`; la web conserva y reenvía la misma operación pendiente después de un timeout. El precio mostrado se compara con el total confirmado por el CORE. Antes de permitir el envío debe comprobarse que ambos totales coinciden exactamente, incluidos impuestos y redondeos.

## Consulta de estado

La respuesta actual de `GET /orders/{externalReference}` incluye datos del comprador, líneas y total. La web solo toma la referencia, el estado y la fecha; no presenta esos datos personales. Estados mapeados: `confirmed` a `received`, `completed` a `completed` y `cancelled` a `cancelled`. La ruta debe probarse con referencias existentes y no pertenecientes a la empresa antes de publicar la consulta.

## Operación local y comprobación del IQ03

Abre `/tienda` y busca M170. La web lee las categorías, precio e imagen desde el Core local del puerto 8001. En la instalación de REC el envío está desactivado y la disponibilidad depende de los ingresos registrados en el almacén. Los precios cargados son referenciales.

En la copia de verificación se habilitó el envío, se asignaron cinco unidades de prueba al mouse y se solicitaron dos a S/ 49,00. En la pantalla de confirmación se revisaron cantidad y total y se enviaron los datos de contacto de prueba. El enlace de la confirmación llevó a la consulta de estado. La misma referencia produjo un único pedido confirmado por S/ 98,00 y un saldo de tres unidades. El reenvío al Core devolvió la confirmación existente. El original de REC conservó cero pedidos con esa referencia.

## Modo demostración

`DemoCommerceGateway` usa `database/demo/catalog.json` y pedidos `demo_orders`. No implementa ventas, inventario real, reservas, pagos o facturación. La referencia demo acredita únicamente el recorrido local y no debe presentarse como recepción en el CORE.

## Semana 10 · Consulta privada del comprobante

Desde la confirmación o el seguimiento del pedido, el comprador puede abrir **Ver comprobante electrónico** mientras su sesión conserve el recibo de esa compra. La web comprueba el recibo antes de consultar el Core. Lee el campo `electronic_document` de `GET /orders/{externalReference}` y presenta el tipo, número, fecha de emisión en hora peruana y estado del último documento asociado. La API de tienda solo entrega esos campos. El seguimiento público continúa mostrando el estado del pedido.

Verificación local con la API real en copias aisladas de PostgreSQL: la sesión compradora vio primero el estado pendiente y después la boleta de prueba BQA1-00000042 con estado «Aceptado con observaciones». Se usó un registro de prueba sin emisión fiscal. Otra sesión recibió HTTP 404 al abrir la misma URL y el seguimiento público omitió el número de boleta. La suite de la web pasó 39 pruebas con 239 aserciones.
