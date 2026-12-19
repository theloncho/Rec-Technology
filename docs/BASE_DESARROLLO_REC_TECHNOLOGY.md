# Base de desarrollo de la web comercial y tienda de REC TECHNOLOGY

Revisión realizada el 1 de noviembre de 2026. Este archivo registra el alcance y su relación con los documentos antes de iniciar la aplicación. No acredita funciones implementadas ni pruebas ejecutadas.

## Fuentes revisadas

- P: [Plan individual de Carlos](<C:/Users/Seifiel/Desktop/decimo ciclo/PRÁCTICAS PRE PROFESIONALES/oscarnet/Plan de Practicas PreProfesionales - RecTechnology.docx>). Portada: Carlos Daniel Martínez Salazar. Se leyó el texto del cuerpo y las tablas, incluidos RE01–RE18, RNF01–RNF10 y el cronograma.
- I1: [Primer informe quincenal](<C:/Users/Seifiel/Desktop/decimo ciclo/PRÁCTICAS PRE PROFESIONALES/oscarnet/primera quincena.docx>). Se leyó el texto y las tablas, incluidos RF01–RF08, HU01–HU05, tecnologías y roadmap.
- I2: [Segundo informe en la carpeta del usuario](<C:/Users/Seifiel/Desktop/decimo ciclo/PRÁCTICAS PRE PROFESIONALES/oscarnet/Segundo_Informe_Quincenal_Carlos_Martinez_.docx>). Se leyó el texto y las tablas y se inspeccionaron los tres prototipos incrustados: catálogo, carrito y confirmación.
- I2c: [Copia corregida generada en el chat anterior](<C:/Users/Seifiel/Documents/Codex/2026-10-31/yo-x20/outputs/Segundo_Informe_Quincenal_Carlos_Martinez_corregido.docx>). El texto extraído del cuerpo y las tablas coincide con I2. Los archivos binarios tienen hashes distintos; no se afirma que sean copias idénticas en todos sus metadatos o partes internas.
- C: [Contexto de desarrollo](<C:/Users/Seifiel/Documents/Codex/2026-10-31/yo-x20/outputs/CONTEXTO_DESARROLLO_REC_TECHNOLOGY.md>) y mensajes del usuario del chat “Analiza el contexto de Carlos Martínez”, ID 01a192c5-a89d-7ff0-b7fc-53f5193ba1f0.

La revisión actual es funcional y técnica. No es una nueva auditoría del diseño de todas las páginas de los Word, de las firmas ni de la autenticidad de las actas. Los documentos aportan requisitos y referencias; no sustituyen las instrucciones expresas del usuario.

## Criterio para resolver diferencias

1. Respetar las aclaraciones expresas del usuario: su responsabilidad es la web comercial y tienda virtual. Las propuestas antiguas de SaaS y ERP fueron descartadas.
2. Utilizar los requisitos del plan individual de Carlos como base de alcance.
3. Utilizar el primer informe para la continuidad de tecnologías e historias y el segundo para sus criterios de aceptación, casos y ajustes expresos de alcance.
4. Registrar las contradicciones sin convertir textos heredados en nuevas funciones. Las decisiones técnicas no especificadas se documentarán como propuestas de implementación.
5. Separar el estado documental del estado del software. El usuario confirmó que no había desarrollo real; los informes retrospectivos no prueban una ejecución.

## Relación de requisitos funcionales

| Plan | Función que debe implementarse | Referencia en los informes | Comprobación prevista |
| --- | --- | --- | --- |
| RE01 | Páginas principales de la web comercial | I1 RF01, HU01 | Navegación funcional y contenido conforme al alcance |
| RE02 | Administración de contenidos de la web | I1 RF02, HU02 | Personal autorizado puede actualizar textos y banners; visitante no puede editar |
| RE03 | Información institucional, comercial y contacto | I1 HU01 | Información accesible y organizada desde la navegación |
| RE04 | Catálogo de productos autorizados con datos públicos | I1 RF03; I2 HU03.1 | Solo aparecen productos publicados, con imagen o sustituto, categoría y precio |
| RE05 | Consulta por categorías | I1 HU03; I2 HU03.1 | Filtro, retorno al listado y estado de categoría vacía |
| RE06 | Búsqueda de productos | I1 RF04; I2 HU03.3 | Coincidencias, ausencia de resultados y combinación con categoría |
| RE07 | Ficha individual de producto | I2 HU03.2 | Datos del producto seleccionado y retorno al contexto de consulta |
| RE08 | Disponibilidad desde gestión comercial | I1 RF05; I2 HU04.1 | Agotados visibles y restricciones de selección; error distinto de falta de stock |
| RE09 | Precios vigentes desde la integración | I1 RF05; I2 HU04.1 | Precio coincide con la fuente autorizada |
| RE10 | Agregar productos y mantener selección temporal | I1 RF06; I2 HU05.1 | Cantidades enteras positivas; una línea por producto; conservación en sesión |
| RE11 | Modificar cantidades y retirar productos | I1 RF06; I2 HU05.2 | Cambios correctos y estado vacío |
| RE12 | Resumen de cantidades, precios y totales | I1 RF06; I2 HU05.2 | Cálculo en servidor con precisión monetaria y precio autorizado |
| RE13 | Generar pedido desde el carrito | I1 RF07; I2 HU05.3 y HU05.4 | Revisión de selección y confirmación válida |
| RE14 | Datos necesarios del pedido | I2 HU05.3 | Validación de campos mínimos y resumen previo |
| RE15 | Enviar o disponer el pedido para gestión comercial | I1 RF07; I2 HU05.4 | Referencia visible solo tras registro en el receptor |
| RE16 | Consumir productos, precios y existencias compartidos | I1 RF08; I2 HU04.1 | Contrato de integración y coherencia con la fuente |
| RE17 | Evitar registros contradictorios en la tienda | I1 RF08; I2 arquitectura | La tienda no mantiene un inventario o tarifario independiente |
| RE18 | Identificar origen del pedido | I2 HU05.4 | El receptor distingue pedidos procedentes de la tienda |

La administración de contenidos de HU02 forma parte de la entrega. No debe quedar omitida por concentrar el desarrollo en catálogo y carrito. Su autenticación deberá ser compatible con el componente de seguridad del equipo; un acceso local de demostración deberá quedar identificado como tal.

## Requisitos no funcionales

| Plan | Aplicación y comprobación prevista |
| --- | --- |
| RNF01 | Interfaces utilizables en móvil, tableta y escritorio |
| RNF02 | Validación en servidor y mensajes comprensibles en formularios y operaciones |
| RNF03 | Permisos y contexto de empresa autorizados en consultas; no confiar en un identificador arbitrario enviado por el navegador |
| RNF04 | Excluir campos administrativos y restringir edición y acceso a pedidos |
| RNF05 | Obtener información comercial por los mecanismos acordados con el equipo |
| RNF06 | Código organizado y versionado; repositorio remoto compartido pendiente de identificación |
| RNF07 | Claves y credenciales fuera del código y del historial de Git |
| RNF08 | Evitar pedidos duplicados al reintentar, también si el receptor registró el pedido antes de perderse la respuesta |
| RNF09 | Registro de incidencias y mensajes públicos sin secretos ni detalles internos |
| RNF10 | Pruebas de navegación, búsqueda, producto, carrito, pedidos e integración |

## Comprobaciones del segundo informe

Los quince casos del informe se utilizarán como casos de aceptación pendientes de ejecución. Sus resultados de referencia no se convertirán en resultados observados sin ejecutar la aplicación.

| Caso | Comportamiento por verificar |
| --- | --- |
| CP02-01 | Solo productos publicados y campos públicos |
| CP02-02 | Filtrar categoría y restablecer catálogo |
| CP02-03 | Producto inactivo por URL no revela información interna |
| CP02-04 | Producto sin existencias aparece agotado y restringe selección |
| CP02-05 | Fallo del servicio de consulta informa y permite reintentar |
| CP03-01 | Búsqueda con y sin coincidencias |
| CP03-02 | Agregar dos veces acumula cantidad en una sola línea válida |
| CP03-03 | Rechazar cero, negativos y texto como cantidades |
| CP03-04 | Dos unidades de S/ 80,00 producen S/ 160,00 |
| CP03-05 | Retirar todo deja total cero y estado vacío |
| CP04-01 | Confirmación válida devuelve una referencia existente en el receptor |
| CP04-02 | Campos obligatorios vacíos o correo inválido impiden confirmar |
| CP04-03 | Cambio de precio o stock obliga a revisar el resumen actualizado |
| CP04-04 | Mismo identificador de operación devuelve misma referencia y un único pedido |
| CP04-05 | Fallo de comunicación conserva selección y permite recuperación |

I2 también define PU01–PU04 para cantidades, importes, retirada de líneas y datos del comprador. Se añadirán comprobaciones relevantes de HU01, HU02, permisos y contexto de empresa, porque los quince casos anteriores no cubren todo el plan.

## Continuidad con las siguientes entregas

| Etapa del roadmap | Alcance documentado |
| --- | --- |
| Sprint 01 | HU01 y HU02: estructura comercial, navegación y contenidos |
| Sprint 02 | HU03.1, HU03.2, HU04.1: catálogo, ficha, precio y disponibilidad |
| Sprint 03 | HU03.3, HU05.1–2: búsqueda y carrito |
| Sprint 04 | HU05.3–5: datos, confirmación, recepción y recuperación |
| Sprint 05 | HU06 y HU07: integración, permisos, coherencia de datos y errores |
| Sprint 06 | HU08 y HU09: pruebas finales, manuales, demostración y entrega |

HU06–HU09 son el desglose documental del roadmap del segundo informe; no autorizan por sí solas nuevas funciones comerciales. No se encontraron guías de un tercer informe o del informe final en la carpeta revisada. Las futuras entregas se prepararán con el roadmap vigente y se contrastarán con sus guías cuando estén disponibles.

## Diferencias detectadas y tratamiento

- I1 menciona menús “Planes”, “Módulos”, “Nosotros” y formularios de registro en distintos apartados. No existe un menú definitivo uniforme. I2 muestra Inicio, Servicios, Tienda y Contacto. Se deberá concretar la navegación con los contenidos vigentes; “Planes” no se interpretará como autorización para suscripciones SaaS.
- I1 sitúa consulta de comprobantes electrónicos en el Sprint 05. I2 la excluye expresamente y concentra esa etapa en integración y pruebas. No implementar emisión ni panel de comprobantes como parte de Carlos.
- P incluye RG02 y RNF03 sobre separación de información entre empresas. Mantener el contexto autorizado de la integración; no construir una plataforma de administración multiempresa o un Super Admin por inferencia.
- El párrafo introductorio del cronograma de P atribuye tareas al Practicante 2 y el Gantt incluye almacenes, kardex, compras y facturación. La tabla funcional RE01–RE18 y el cronograma detallado de web/tienda corresponden a Carlos y delimitan su trabajo.
- Los contenidos bajo los títulos “Visión” y “Misión” parecen intercambiados por su redacción. Resolver su presentación antes de publicarlos como contenido institucional definitivo.
- I1 narra avances y acuerdos como completados. I2 se identifica como modelo retrospectivo. No se han aportado aquí código implementado, contrato operativo de API ni credenciales que acrediten esos avances.
- Las revisiones conjuntas del 23/10 y la culminación anticipada del segundo informe son supuestos documentales. Registrar fechas y resultados reales durante la implementación.

## Tecnologías y decisiones pendientes

Confirmadas como base documental: Laravel, PHP 8+, Blade, Tailwind CSS, JavaScript/Axios y Git/GitHub. No hay una versión exacta de Laravel ni motor de base de datos fijados en estos tres documentos. La elección de versiones compatibles debe registrarse como decisión técnica, sin atribuirla al plan.

Pendientes de concretar con la integración: dirección y autenticación de los servicios, contratos de productos y pedidos, contexto de empresa, reglas de reserva de stock, campos mínimos definitivos, tratamiento de impuestos o entrega si corresponde y responsabilidades del receptor. No inventar pasarela de pago, facturación, impuestos, descuentos, envíos o cuentas de comprador como requisitos nuevos.

Para avanzar de forma independiente se puede utilizar un adaptador de demostración sustituible con productos y pedidos ficticios. Debe quedar identificado y probar el mismo contrato esperado del receptor. Una referencia de demostración no acredita recepción en la gestión comercial real del equipo.

## Diagnóstico del entorno local

Carpeta revisada: `C:\Users\Seifiel\Documents\ChatGPT\web`. En el momento de la revisión contenía solamente `.git`, sin commits ni aplicación Laravel. No se encontraron archivos AGENTS.md en esa carpeta ni en sus directorios superiores comprobados.

Herramientas verificadas:

- PHP CLI 8.5.9 en `C:\php-8.5.9\php.exe`.
- Composer 2.10.1, con acceso HTTPS a Packagist y GitHub. `composer diagnose` detecta avisos de seguridad en esa versión de Composer y señala 2.11.1 como actualización disponible. Utilizar una versión corregida al instalar dependencias; evitar alterar herramientas globales innecesariamente.
- Node.js 24.17.0, npm 11.13.0 y Git 2.54.0.
- PHP tiene curl, openssl, zip, mbstring, DOM/XML, fileinfo, bcmath y PDO MySQL habilitados.
- PDO SQLite y SQLite3 no están habilitados; sus DLL están presentes. Si se elige SQLite para desarrollo, deberá configurarse explícitamente antes de migrar y probar.
- No se encontraron comandos `mysql`, `mariadb` o `sqlite3` en PATH, ni servicios con nombres que contengan mysql o maria. Esto no demuestra que no exista otra instalación o un servidor remoto.
- El instalador global `laravel` no está en PATH. Composer permite crear el proyecto sin ese instalador.

No se ha creado aún la aplicación, instalado dependencias ni modificado PHP o Composer durante esta revisión.

## Creación y verificación de la base Laravel

Crear el proyecto desde el paquete oficial con Composer, o usar el instalador oficial de Laravel. No reconstruir manualmente un esqueleto parcial. Ejemplo de comando para una carpeta nueva, sujeto a fijar la versión elegida:

```powershell
composer create-project laravel/laravel rec-technology
```

El comando crea una aplicación Laravel y resuelve sus dependencias PHP. Después hay que completar y verificar configuración del entorno, clave de aplicación, conexión elegida, migraciones y dependencias de frontend; la mera existencia de carpetas no acredita una instalación utilizable.

La base incluirá las carpetas de la versión seleccionada: `app`, `bootstrap`, `config`, `database`, `public`, `resources`, `routes`, `storage` y `tests`, además de `vendor` al instalar las dependencias y `node_modules` al instalar las de frontend. Mantener los archivos de bloqueo para reproducir versiones y excluir secretos y dependencias generadas del repositorio.

En Laravel actual algunas carpetas y archivos de tutoriales antiguos se generan cuando se necesitan. Por ejemplo, la ausencia inicial de `routes/api.php` no implica una instalación incompleta; su incorporación depende del mecanismo de integración elegido.

Validación mínima de la base: `composer check-platform-reqs`, identificación de versión mediante Artisan, listado de rutas, conexión y migraciones sobre la base local elegida, compilación del frontend y una respuesta HTTP comprobada. Durante la implementación se ejecutarán los casos de aceptación correspondientes a cada incremento.

Referencias oficiales consultadas:

- [Instalación de Laravel](https://laravel.com/docs/13.x/installation)
- [Estructura de Laravel](https://laravel.com/docs/13.x/structure)
- [Composer create-project](https://getcomposer.org/doc/03-cli.md#create-project)

## Primera entrega propuesta

1. Crear y verificar una instalación oficial completa con versiones registradas.
2. Implementar la web comercial navegable de HU01 y la administración protegida de contenidos de HU02 conforme a los requisitos.
3. Continuar con catálogo y ficha, búsqueda y carrito, confirmación e integración, en ese orden.
4. Registrar qué funciona con datos de demostración y qué depende de los otros practicantes. Obtener capturas y resultados solo del software ejecutado.

La organización del código y el diseño visual son decisiones de implementación. Cada comportamiento funcional debe poder vincularse al plan, a los informes vigentes o a una aclaración expresa del usuario.
