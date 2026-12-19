# REC Technology

Aplicación local Laravel/PHP, Blade, Tailwind y JavaScript. Raíz del proyecto: esta carpeta.

- Leer `docs/BASE_DESARROLLO_REC_TECHNOLOGY.md`, `docs/ESTADO_DESARROLLO.md` y `docs/CONTRATO_INTEGRACION.md` para conservar alcance y distinguir implementación comprobada de documentos retrospectivos.
- El alcance de Carlos es web comercial y tienda. No añadir SaaS, suscripciones, ERP, inventario interno, facturación ni cobros sin instrucción expresa.
- Usar Composer y Artisan oficiales; mantener la estructura estándar y los archivos lock.
- PHP local necesita SQLite mediante `tools/run.ps1`; no modificar globalmente PHP sin necesidad. Ejemplo: `powershell -NoProfile -File tools/run.ps1 artisan test`.
- Mantener `COMMERCE_DRIVER=demo` identificado. Los datos en `database/demo/catalog.json` y la tabla `demo_orders` pertenecen a la demostración, no al sistema de los compañeros.
- No incorporar `.env`, contraseñas, claves, pedidos, sesiones o datos personales en Git. El acceso local generado se encuentra en `storage/app/private/ACCESO_ADMIN.txt`, ignorado.
- Antes de finalizar cambios de comportamiento ejecutar pruebas relevantes. Cambios de vistas, CSS o JS requieren `npm.cmd run build` y comprobación visual.
- Los informes no demuestran una ejecución real. Registrar solamente pruebas y evidencias que efectivamente se ejecuten.
