# REC Technology · Web comercial y tienda

Proyecto Laravel real creado en `C:\Users\Seifiel\Desktop\web`, siguiendo el plan individual de Carlos y los dos informes quincenales. Incluye web comercial, panel de textos y banner, catálogo, búsqueda, carrito, pedidos de demostración y consulta de estado por referencia.

El catálogo de esta instalación usa la API del Core en el puerto 8001. Para revisar las instrucciones de operación y el resultado del pedido de prueba, consulta [Integración con el Core](docs/CONTRATO_INTEGRACION.md).

## Abrir esta instalación

1. Haz doble clic en **INICIAR.cmd** y deja abierta su ventana mientras usas la web.
2. Abre **http://127.0.0.1:8000** en el navegador.
3. Para detener el servidor, pulsa Ctrl+C en esa ventana.

La primera instalación ya tiene sus dependencias, estilos compilados y base local preparados. No hace falta instalar XAMPP ni arrancar MySQL para esta versión.

## Administración

Abre **http://127.0.0.1:8000/admin/ingresar**. El acceso generado está en **storage/app/private/ACCESO_ADMIN.txt**. La contraseña es aleatoria y ese archivo está excluido de Git. No lo compartas ni lo subas al repositorio.

Desde el panel puedes editar textos institucionales, servicios, datos de contacto y el banner de inicio. La sección de pedidos de demostración permite comprobar que el receptor local recibió la solicitud y que su origen es web.

## Recorrido de prueba en modo demo

1. Entra a Tienda y busca “mouse”.
2. Abre Mouse inalámbrico y agrega dos unidades.
3. Revisa que el carrito muestre S/ 160,00.
4. Continúa con el pedido y usa un nombre ficticio, comprador@example.test y 999000111.
5. Confirma y conserva la referencia DEMO.
6. Ingresa al panel y comprueba esa misma referencia en Pedidos de demostración.

También puedes abrir **http://127.0.0.1:8000/estado-pedido** e ingresar la referencia de una solicitud local. En modo de demostración solo se muestra el estado “Recibido”; la consulta del estado real requiere que el equipo habilite el endpoint acordado en `docs/CONTRATO_INTEGRACION.md`.

La memoria USB está agotada a propósito para verificar la restricción. Los productos, imágenes e importes son ilustrativos. Esta versión no procesa pagos, ventas ni comprobantes y no está conectada a la gestión comercial real del equipo.

## Comandos en PowerShell

Ejecutar desde la raíz del proyecto. El envoltorio carga SQLite únicamente cuando le falta al PHP instalado, sin modificar el php.ini global.

```powershell
powershell -NoProfile -File tools/run.ps1 artisan --version
powershell -NoProfile -File tools/run.ps1 artisan test
powershell -NoProfile -File tools/run.ps1 artisan serve --host=127.0.0.1 --port=8000
npm.cmd run build
```

Después de editar vistas, estilos o JavaScript, recompila con npm.cmd run build. Para desarrollar con Vite puedes ejecutar npm.cmd run dev en otra terminal junto al servidor PHP.

## Preparar después de clonar

Requisitos de esta instalación: PHP 8.5 con extensiones necesarias y SQLite, Node.js 24/npm, Git y acceso a Internet para descargar dependencias. Ver composer.lock para requisitos exactos. El soporte local de SQLite incluido está adaptado a PHP para Windows con sus DLL instaladas.

```powershell
powershell -NoProfile -File tools/setup.ps1
```

Ese comando descarga una copia local verificada de Composer 2.11.1, instala versiones fijadas, crea .env y una clave si faltan, ejecuta migraciones y semilla no destructiva, compila el frontend y crea el administrador local si no existe. No reemplaza contraseñas existentes. No uses migrate:fresh sobre la base que quieras conservar.

Para crear otra cuenta administradora con contraseña ingresada de forma oculta:

```powershell
powershell -NoProfile -File tools/run.ps1 artisan rec:admin otro-correo@example.test
```

## Estructura y documentación

- app/Http/Controllers: páginas, carrito, confirmación y administración.
- app/Services: reglas de tienda y adaptadores DemoCommerceGateway, HttpCommerceGateway y CoreStorefrontGateway.
- database/demo/catalog.json: fuente ficticia sustituible, separada de la integración real.
- resources/views: vistas Blade; resources/css y resources/js: frontend de Tailwind y JavaScript.
- tests/Feature/StoreTest.php: pruebas del plan y de los casos del segundo informe.
- docs/BASE_DESARROLLO_REC_TECHNOLOGY.md: fuentes, alcance, requisitos y diferencias documentales.
- docs/ESTADO_DESARROLLO.md: lo implementado, probado y pendiente.
- docs/CONTRATO_INTEGRACION.md: contrato de la API y verificación del pedido en PostgreSQL.
- docs/evidencias: capturas reales de esta versión local.

SQLite es una decisión para el desarrollo local; el plan no fija el motor definitivo. Las claves están en .env y los datos de ejecución están excluidos de Git. Mantén la clave APP_KEY para poder leer los recibos locales cifrados existentes. No publiques esta instalación con compradores reales sin completar la integración y la preparación de producción descritas en la documentación.
