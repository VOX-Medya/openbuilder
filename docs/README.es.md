# OpenBuilder: la alternativa gratuita y de código abierto a Elementor Pro

[English](../README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · **Español** · [Français](README.fr.md)

**OpenBuilder es un plugin gratuito de WordPress, con licencia GPL, que añade
las funciones profesionales de un maquetador de páginas de pago al plugin
gratuito Elementor.** Estas funciones son un maquetador de temas, formularios,
popups, plantillas de bucle, etiquetas dinámicas, widgets de WooCommerce,
efectos de movimiento, código personalizado, fuentes e iconos personalizados.
Lee los mismos nombres de widgets, ajustes y plantillas que Elementor Pro, por
lo que un sitio existente con Elementor Pro conserva su diseño al cambiar: no
se convierte nada y no se necesita una clave de licencia ni una renovación anual.

> OpenBuilder es un proyecto independiente. No está afiliado a Elementor Ltd., ni
> cuenta con su respaldo o patrocinio. «Elementor» y «Elementor Pro» son marcas
> registradas de sus respectivos propietarios y se mencionan aquí únicamente para
> describir la compatibilidad.

---

## Por qué cambiar

| | **OpenBuilder** | Elementor Pro |
|---|---|---|
| Precio | **Gratis, para cualquier número de sitios** | Licencia anual de pago, desde $60 al año para un sitio¹ |
| Licencia | GPL-3.0-or-later, todo el código es público | GPL, se vende como suscripción |
| Clave de licencia o cuenta | **Ninguna** | Necesaria para las actualizaciones y la biblioteca de plantillas |
| Número de sitios | **Ilimitado** | Según el plan (1, 3 o 25 sitios, y más en los planes para agencias)¹ |
| Cuando dejas de pagar | No hay nada que interrumpir | Finalizan las actualizaciones y el soporte |
| Widgets Pro en el plugin gratuito Elementor | 113 widgets, incluidos los de WooCommerce | Incluidos |
| Tus páginas, plantillas, popups y formularios Pro existentes | **Se conservan tal cual, no se convierte nada** | n/a |
| Avisos de actualización en el editor y la administración | **Eliminados** | n/a |
| Pruebas automatizadas | 744 pruebas de integración | No son públicas |

¹ elementor.com/pricing, consultado el 15 de diciembre de 2026. Los precios y los planes pueden cambiar.

**En resumen:** si pagas por Elementor Pro únicamente por el maquetador de
temas, los formularios, los popups y los widgets Pro, OpenBuilder te ofrece las
mismas funciones gratis y conserva las páginas que ya has creado.

## Qué añade OpenBuilder al plugin gratuito Elementor

- **Maquetador de temas.** Plantillas de cabecera, pie de página, entrada
  individual, página individual, archivo, resultados de búsqueda, 404, sección,
  producto, archivo de productos y elemento de bucle, con condiciones de
  visualización y ubicaciones del tema. Puedes editar las condiciones en la
  pantalla del maquetador de temas o dentro del editor.
- **Maquetador de formularios.** Un widget de formulario con todos los tipos de
  campo, formularios de varios pasos y una pantalla de envíos con filtros,
  acciones en lote y exportación CSV.
  - Acciones tras el envío: correo electrónico, un segundo correo electrónico,
    redirección, webhook, Slack, Discord, registro de actividad, popup, Collect
    Submissions y CF7DB.
  - Marketing por correo electrónico: Mailchimp, ActiveCampaign, GetResponse,
    ConvertKit, MailerLite, Drip y MailPoet.
- **Maquetador de popups.** Disparadores, reglas de tiempo y condiciones de
  visualización.
- **Maquetador de bucles.** Plantillas de bucle, Loop Grid, Loop Carousel,
  filtro de taxonomía y búsqueda.
- **113 widgets Pro** con sus nombres habituales y las mismas claves de
  controles. Incluyen Posts, Portfolio, Slides, Nav Menu, Price Table, Countdown,
  Flip Box, Animated Headline, Gallery, Media Carousel, Table of Contents y los
  widgets de WooCommerce.
- **Etiquetas dinámicas.** Los 59 nombres de etiquetas conocidos, etiquetas de
  ACF y SCF, 12 etiquetas `ob-*` adicionales y opciones de salida: valor
  alternativo, recortar, buscar y reemplazar, y formato.
- **Efectos.** Efectos de movimiento, elementos fijos, ajuste de desplazamiento,
  transiciones de página y condiciones de visualización de elementos, con 13
  condiciones adicionales.
- **Herramientas del sitio.** CSS personalizado, atributos personalizados,
  código personalizado, fuentes personalizadas, conjuntos de iconos
  personalizados y Adobe Fonts. También incluye un gestor de roles con edición
  solo del contenido, interruptores de módulos, un análisis de migración y
  comandos de WP-CLI.
- **Iconos incluidos.** Conjuntos de iconos Lucide, Tabler y Phosphor en el
  selector de iconos. Cada página carga únicamente el SVG en línea de los iconos
  que utiliza.
- **Kits.** Exporta, importa y revierte plantillas de tema junto con sus
  condiciones de visualización.
- **El código personalizado solo está en la versión de GitHub.** El paquete de
  WordPress.org no lo incluye, porque el directorio no admite plugins nuevos que permitan insertar scripts.
  El complemento gratuito [OpenBuilder Code](https://github.com/VOX-Medya/openbuilder/releases) lo recupera allí.
- **El código personalizado creado para el complemento premium puede seguir
  funcionando.** Activa el módulo «Premium Add-on Hooks» (`pro-hooks`),
  desactivado en las instalaciones nuevas: sus hooks de formulario, condiciones de tema y popup se
  ejecutan con sus nombres originales. Consulta la
  [guía para desarrolladores](developers.md).

## Cambiar desde Elementor Pro en cuatro pasos

1. **Instala OpenBuilder en el sitio tal como está, con Elementor Pro todavía
   activo.** No hace falta desactivar nada antes. Mientras ambos estén activos,
   OpenBuilder mantiene apagada su capa de compatibilidad: Elementor Pro muestra
   tus páginas exactamente igual que antes y OpenBuilder solo muestra sus
   propias pantallas.
2. **Ejecuta la comprobación de migración** en **OpenBuilder › Migration check**.
   Enumera los widgets Pro y las funciones que utilizan tus páginas e indica
   cuáles de ellos muestra OpenBuilder. No cambia nada.
3. **Desactiva Elementor Pro.** OpenBuilder continúa con los mismos datos: tus
   plantillas, popups, formularios, condiciones y etiquetas dinámicas funcionan
   tal cual. Cuando hayas revisado el sitio, puedes borrar Elementor Pro.
4. **Conserva tus integraciones de formularios.** Las acciones de marketing por
   correo electrónico leen sus claves de API de **Elementor › Settings › Integrations**,
   así que las claves que guardaste allí anteriormente seguirán funcionando.

Puedes volver atrás en cualquier momento, porque no se convirtió nada.

## Requisitos

- WordPress 6.8 o superior y PHP 7.4 o superior.
- El plugin gratuito Elementor, versión 3.30 o superior (probado hasta 4.4.3).

## Instalación

1. Instala y activa el plugin gratuito Elementor.
2. Copia la carpeta `openbuilder` en `wp-content/plugins/` y activa
   OpenBuilder.
3. Abre **OpenBuilder** en el menú de administración.

## Estado y pruebas

- **Versión:** 1.2.3, estable (24 de diciembre de 2026; primera versión 1.0.0 el 15 de diciembre de 2026).
- **Comprobado con:** WordPress 7.2, PHP 8.3 y Elementor 4.4.3.
- **Pruebas automatizadas:** 744 pruebas de integración.
- **Comprobación de paridad:** muestra las mismas páginas con Elementor Pro y
  OpenBuilder desde una sola base de datos y compara el HTML.
- **Sitios activos:** en diciembre de 2026, la persona encargada del
  mantenimiento utiliza OpenBuilder en 100 sitios activos.

## Preguntas frecuentes

**¿OpenBuilder es realmente gratuito?**
Sí. Es software GPL sin nivel de pago, clave de licencia, cuenta ni límite en el
número de sitios. Si te ayuda a ahorrar dinero, puedes
[apoyar el proyecto](https://buymeacoffee.com/mehmetaksoy).

**¿Necesito Elementor Pro?**
No. OpenBuilder solo necesita el plugin gratuito Elementor de WordPress.org.

**¿Se estropearán mis páginas de Elementor Pro al cambiar?**
Están diseñadas para que eso no ocurra. OpenBuilder lee los mismos nombres de
widgets, claves de ajustes, tipos de plantilla, condiciones de visualización,
ajustes de popup, campos de formulario y nombres de etiquetas dinámicas, por lo
que muestra lo que ya está guardado. Ejecuta primero la comprobación de
migración: te muestra qué utiliza tu sitio y qué cubre OpenBuilder antes de que
cambies nada.

**¿Puedo instalar OpenBuilder en un sitio con Elementor Pro activo?**
Sí, es la forma prevista de cambiar. Instala y activa OpenBuilder con Elementor
Pro todavía activo; su panel indica entonces que funciona junto a Elementor Pro.
Mientras Elementor Pro esté activo, OpenBuilder no cambia nada en tus páginas.
Cuando desactivas Elementor Pro, OpenBuilder muestra las mismas plantillas,
popups, formularios y condiciones a partir de la misma base de datos. Lo
comprobamos en una copia de un sitio real en cinco idiomas: con los dos plugins
activos, 40 páginas salieron iguales que con Elementor Pro solo; tras desactivar
Elementor Pro, su texto visible no cambió (comprobado con la versión 1.0.0); y al volver a activar Elementor Pro
regresaron las páginas originales. Después puedes borrar Elementor Pro. No tiene
rutina de desinstalación (comprobado con la versión 4.4.3), así que borrarlo
solo elimina sus archivos y tu contenido se queda en la base de datos.

**¿Puedo volver a Elementor Pro?**
Sí. No se convierte nada, así que puedes volver a activar Elementor Pro en
cualquier momento.

**¿Funciona con WooCommerce?**
Sí. Se incluyen plantillas de producto y de archivo de productos, así como
widgets de producto, carrito, finalizar compra y mini carrito.

**¿OpenBuilder está creado por Elementor?**
No. Es un proyecto independiente de código abierto y no está afiliado a
Elementor Ltd.

**¿Qué idiomas admite?**
El inglés y el turco están completos. El alemán, el español y el francés están
incluidos como traducciones asistidas por máquinas. Las etiquetas que
OpenBuilder comparte con Elementor proceden de los paquetes de idioma de
Elementor en todos los idiomas.

## Idiomas

- **Inglés** (idioma de origen) y **turco**: completos, 4.174 cadenas.
- **Alemán, español y francés:** los textos propios de OpenBuilder (3.806
  cadenas) son traducciones asistidas por máquinas que todavía no ha revisado
  ningún hablante nativo. Las etiquetas compartidas con Elementor proceden de
  sus paquetes de idioma.
- **Todos los demás idiomas:** las etiquetas que OpenBuilder comparte con
  Elementor se toman de los paquetes de idioma de Elementor. Por ahora, los
  textos propios de OpenBuilder se mantienen en inglés.
- **Añadir un idioma:** traduce `languages/openbuilder.pot`. Consulta
  [Traducciones](developers.md#translations).

## Documentación

- [Guía para desarrolladores](developers.md) ([Türkçe](developers.tr.md)):
  hooks, compatibilidad con hooks premium, interruptores de módulos, WP-CLI,
  servicios de marketing por correo electrónico y traducciones.
- [OpenBuilder frente a Elementor Pro](openbuilder-vs-elementor-pro.md) (en inglés)
- [Biblioteca de plantillas](template-library.md)
- [Avisos de actualización que OpenBuilder elimina](promotions.md)
- [Registro de cambios](../CHANGELOG.md)
- [Material de terceros](../THIRD-PARTY.md)

## Carencias conocidas

- **Rutas REST:** no se reproducen las rutas REST propias del complemento
  premium para los envíos de formularios. Las rutas de OpenBuilder están en
  `openbuilder/v1/submissions`.
- **Servicios de marketing por correo electrónico:** las acciones están
  cubiertas por pruebas con respuestas simuladas de los servicios. Todavía no
  se han probado con cuentas activas.
- **Versiones anteriores:** WordPress 6.8 se probó con Elementor 4.1 a 4.4.3.
  PHP 7.4 solo se comprobó mediante un análisis estático, no se ejecutó.
- **Versión mínima de Elementor:** 3.30 es la versión más antigua con la que se
  comprobó que la parte pública, la administración y el editor funcionaban sin
  problemas con todos los widgets. Con una versión anterior de Elementor,
  OpenBuilder muestra un aviso y permanece desactivado.

## Desarrollo

    # Integration tests against a test site with Elementor and OpenBuilder active
    OB_WP_LOAD=/path/to/wp-load.php phpunit

    # Coding standards (needs WordPress Coding Standards)
    composer install && composer lint

    # Translation template and language files
    wp i18n make-pot . languages/openbuilder.pot --exclude=vendor,tests,node_modules,tools
    wp i18n make-mo languages && wp i18n make-php languages && wp i18n make-json languages

    # Rebuild the minified scripts and styles (esbuild; run npm install once)
    npm run build

    # Rebuild the admin icon sprite (tools/admin-icons.txt) and the icon sets
    # from the pinned lucide-static, @tabler/icons and @phosphor-icons/core packages
    node tools/build-admin-icons.mjs
    npm run build:icon-sets

- **Archivos minificados:** los scripts y estilos se distribuyen minificados
  (`*.min.js`, `*.min.css`) junto a sus fuentes legibles. Con `SCRIPT_DEBUG`
  activado, se cargan las fuentes.
- **Comprobación de paridad:** consulta `tests/parity/`.
- **Archivo zip de la versión:** `.distignore` enumera lo que se excluye
  (dependencias de desarrollo, pruebas y herramientas de compilación).

## Apoya el proyecto

OpenBuilder está creado y mantenido por [Mehmet Aksoy](https://mehmetaksoy.dev/).
Si ha sustituido una licencia de pago para ti,
una [donación](https://buymeacoffee.com/mehmetaksoy) ayuda a mantenerlo. Añadir una estrella
al repositorio también ayuda a otras personas a encontrarlo.

## Licencia

GPL-3.0-or-later. Consulta `LICENSE`.
