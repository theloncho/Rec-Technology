# Estado del desarrollo al 21 de noviembre de 2026

## Comprobación posterior al tercer informe

El catálogo local de REC utiliza el Core. Sobre copias aisladas de sus bases PostgreSQL se verificaron búsqueda, carrito, envío de dos unidades por S/ 98,00, consulta del estado y repetición de la confirmación. El Core registró un pedido y un único descuento de dos unidades. La suite actual pasó 35 pruebas con 218 aserciones. Las capturas están en [catálogo](evidencias/iq03-catalogo-core.png) y [seguimiento](evidencias/iq03-estado-core.png). La habilitación comercial y la conformidad específica de HU08–HU09 permanecen pendientes.

## Registro histórico del desarrollo

Primera implementación local en `C:\Users\Seifiel\Desktop\web`, creada con el comando oficial:

```text
composer create-project laravel/laravel C:\Users\Seifiel\Desktop\web ^13.0 --prefer-dist --no-interaction
```

Se utilizó Composer 2.11.1 descargado del sitio oficial y verificado con SHA-256. No se modificó el Composer global 2.10.1 ni el php.ini global. El paquete inicial fue laravel/laravel 13.11.0; el framework resuelto y fijado por composer.lock es 13.39.0.

## Decisiones técnicas

- PHP 8.5.9, Laravel 13.39.0, Blade, Tailwind CSS 4 y JavaScript sin framework adicional. Los números exactos de dependencias quedan fijados en composer.lock y package-lock.json.
- SQLite para ejecutar esta versión local. El plan no fija motor y esta elección no determina el motor del sistema compartido del equipo.
- Vite para compilar los estilos y scripts; sin dependencia de una CDN en la interfaz.
- Sesiones en archivos cifrados y caché en archivos. Las operaciones de carrito y confirmación bloquean la sesión para serializar solicitudes del mismo comprador.
- Autenticación administrativa local de demostración, mediante el guard de Laravel y una marca is_admin. Pendiente de integración con la seguridad del proyecto grupal.
- Logo REC TECHNOLOGY entregado por Carlos e integrado con fondos transparentes: versión original en el encabezado y variante de texto claro en el pie oscuro (`public/assets/rec-technology-logo.png` y `public/assets/rec-technology-logo-inverse.png`). La paleta azul, blanca y roja de la interfaz sigue sus colores. Las ilustraciones SVG de productos y espacios son recursos de demostración, no fotografías reales.
- Navegación: Inicio, Servicios, Nosotros, Tienda y Contacto, coherente con los contenidos del plan y los prototipos del segundo informe. Sin suscripciones, planes SaaS ni comprobantes.

## Implementado y comprobado localmente

| Requisito | Resultado de esta versión |
| --- | --- |
| RE01–RE03, HU01–HU02 | Páginas comerciales, contacto, textos y banner administrables; acceso restringido |
| RE04–RE07 | Catálogo de demostración, categorías, búsqueda y ficha; productos inactivos ocultos |
| RE08–RE09 | Precio y disponibilidad del adaptador de demostración; tratamiento de agotados y error de consulta |
| RE10–RE12 | Carrito temporal, acumulación en una línea, actualización, retirada e importes en céntimos calculados en servidor |
| RE13–RE15 | Datos mínimos, revisión, revalidación y recepción en receptor local con referencia |
| RE16–RE17 | Interfaz sustituible y adaptador HTTP probado con respuestas simuladas; sin catálogo SQL independiente en la tienda |
| RE18, RNF08 | Origen web, identificador único, reintento con misma referencia y conservación ante pérdida de respuesta |
| RNF01–RNF04 | Diseño adaptable, validaciones en español, permisos administrativos, contexto y restricción de campos |
| RNF05–RNF09 | Configuración fuera del código, mensajes públicos sin detalles internos, límites de intentos y registro de incidencias sin datos del comprador |
| RNF06 | Repositorio Git local; no se ha configurado ni enviado un repositorio remoto compartido |
| RNF10 | Pruebas automatizadas y comprobación del recorrido en el navegador local |

Los resultados de integración de esta tabla corresponden al adaptador de demostración o a respuestas HTTP simuladas. No acreditan conexión con el código de los otros practicantes.

## Incremento de seguimiento de pedidos (21 de noviembre)

- Se añadió una página pública para consultar el estado con la referencia del pedido y un enlace desde la confirmación.
- El modo demo consulta pedidos locales de la empresa configurada y muestra únicamente el estado `Recibido` y su fecha, sin exponer datos de contacto ni productos.
- El adaptador HTTP contempla `GET /orders/{reference}` y cuatro estados normalizados. Es una propuesta pendiente de acuerdo con el practicante responsable del sistema de gestión; todavía no prueba el estado real.
- La interfaz no inventa avance posterior a la recepción ni muestra comprobantes. Los pedidos locales siguen identificados como demostración.
- Comprobación de este incremento: `npm run build` y `php -l` en los archivos PHP modificados concluyeron correctamente. La página devolvió HTTP 200 con una referencia local existente y mostró “Recibido”; una referencia inexistente mostró el mensaje sin resultados. La respuesta no incluyó datos de contacto. No se probó una API compartida.

## Validación ejecutada

- PHPUnit mediante `php artisan test`: 29 pruebas, 199 comprobaciones, todas aprobadas en la ejecución final registrada de esta entrega.
- Los tests de `tests/Feature/StoreTest.php` cubren los quince casos funcionales CP02-01–CP04-05 del segundo informe, además de contenidos, archivos de banner, permisos, contexto de empresa, CSRF, límites de intentos y contrato HTTP.
- `composer check-platform-reqs`: requisitos de plataforma satisfechos con la configuración SQLite local.
- `composer audit`: sin avisos de vulnerabilidad en las dependencias instaladas en esta ejecución.
- `npm audit --omit=optional`: sin vulnerabilidades reportadas en esta ejecución.
- `npm run build`: compilación de Vite y Tailwind completada.
- Rutas y vistas Blade compiladas correctamente. Inicio respondió HTTP 200.
- Navegador: catálogo → ficha de mouse → dos unidades → carrito S/ 160,00 → formulario con contactos ficticios → referencia local → verificación de la misma referencia en el panel administrativo.
- Navegador: ingreso administrativo y guardado de contenidos confirmados; catálogo y menú móvil revisados a 390 px. Vista de escritorio revisada a 1440 px. No se realizó una matriz completa de navegadores físicos.

Las pruebas automatizadas utilizan SQLite en memoria y datos ficticios. No alteran la base local de uso. El pedido creado al revisar el navegador permanece como ejemplo en el receptor local; no es un pedido comercial real.

## Pendiente para integrar y entregar a la empresa

1. Acordar y probar la API o servicios comunes con los responsables de productos, precios, existencias y pedidos. Ver `CONTRATO_INTEGRACION.md`.
2. Conectar autenticación, permisos y contexto autorizado con el componente de seguridad del equipo.
3. Obtener catálogo, imágenes, identidad gráfica y contenidos definitivos autorizados. Los productos y precios actuales son ejemplos.
4. Confirmar reglas de datos del comprador y tratamiento de stock. No añadir impuestos, entregas, descuentos o cobros por inferencia.
5. Validar con gerencia los textos institucionales y las reglas de tratamiento/retención de datos. La página de uso de datos es una explicación del entorno de demostración, no una validación institucional.
6. Repetir los casos con el receptor real, completar pruebas conjuntas, revisión con el supervisor, capturas finales, manuales y acta de entrega.
7. Definir alojamiento, dominio, HTTPS, configuración de producción, respaldos y despliegue. Esta versión solo fue ejecutada localmente.

No se han modificado los Word o PDF de las prácticas ni se ha atribuido a fechas pasadas el desarrollo realizado en esta entrega.
