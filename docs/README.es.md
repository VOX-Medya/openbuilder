# OpenBuilder

[English](../README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · **Español** · [Français](README.fr.md)

Un complemento gratuito y con licencia GPL para el plugin gratuito Elementor:
maquetador de temas, formularios, popups, plantillas de bucle, etiquetas
dinámicas, widgets de WooCommerce, código personalizado, fuentes e iconos
personalizados.

Un sitio creado con el complemento de pago sigue funcionando después de
desactivarlo: OpenBuilder lee los mismos nombres de widgets, claves de ajustes,
tipos de plantilla, índice de condiciones, ajustes de popups, campos de
formulario y nombres de etiquetas dinámicas. No se convierte nada.

OpenBuilder es un proyecto independiente y no está afiliado a Elementor Ltd.

## Estado

Versión 0.1.0, en desarrollo, sin publicar. Comprobado con WordPress 7.2,
PHP 8.3 y Elementor 4.4.3, con 292 pruebas de integración.

## Qué incluye

- **Maquetador de temas:** plantillas de cabecera, pie, entrada individual,
  archivo, resultados de búsqueda, 404, sección, producto, archivo de productos
  y elemento de bucle, con condiciones de visualización y ubicaciones del tema.
  Las condiciones se editan en la pantalla del maquetador o dentro del editor.
- **Transferencia de kits:** exportar, importar y revertir plantillas de tema
  con sus condiciones mediante kits de Elementor, sin el complemento de pago.
- **Pantallas de administración:** ancho completo con una cabecera común y compacta.
- **Widgets:** los 113 nombres de widgets clásicos del complemento de pago,
  incluidos los de WooCommerce, con las mismas claves de ajustes.
- **Formularios:** widget de formulario, tipos de campo y formularios de varios
  pasos. Acciones tras el envío: correo, correo 2, redirección, webhook, Slack,
  Discord, registro de actividad, CF7DB, popup, guardar envíos y los servicios
  de email marketing Mailchimp, ActiveCampaign, GetResponse, ConvertKit,
  MailerLite, Drip y MailPoet. Una pantalla de envíos con filtros,
  acciones en lote y exportación a CSV.
- **Popups:** disparadores, reglas de tiempo y condiciones de visualización.
- **Bucle:** plantillas de bucle, Loop Grid, Loop Carousel, filtro de taxonomía
  y búsqueda.
- **Etiquetas dinámicas:** los 59 nombres de etiquetas del complemento de pago,
  etiquetas de ACF y SCF, 12 etiquetas `ob-*` adicionales y opciones de salida
  (valor alternativo, recorte, buscar y reemplazar, formato).
- **Efectos:** condiciones de visualización por elemento (con 13 condiciones
  adicionales), efectos de movimiento, elementos fijos, scroll snap y
  transiciones de página.
- **Herramientas del sitio:** CSS personalizado, atributos personalizados,
  código personalizado, fuentes y conjuntos de iconos personalizados, gestor de
  roles (edición solo de contenido), interruptores de módulos, un análisis de
  migración y comandos de WP-CLI.
- **El código personalizado existente sigue funcionando:** los hooks de
  formularios, condiciones del tema y popups del complemento de pago se lanzan
  con sus nombres originales. Consulta la
  [guía para desarrolladores](developers.md) (en inglés).

## Requisitos

- WordPress 6.8 o superior y PHP 7.4 o superior
- El plugin gratuito Elementor, 3.30 o superior (probado hasta 4.4.3)

## Instalación

1. Instala y activa el plugin gratuito Elementor.
2. Copia la carpeta `openbuilder` en `wp-content/plugins/` y activa
   OpenBuilder.
3. Abre **OpenBuilder** en el menú de administración.

## Migrar desde el complemento de pago

1. Activa OpenBuilder junto al complemento de pago. En este modo OpenBuilder se
   hace a un lado y solo muestra sus propias pantallas.
2. Abre **OpenBuilder > Migration check** y ejecuta el análisis. Enumera los
   widgets y funciones de pago que usan tus páginas y cuáles de ellos muestra
   OpenBuilder. No se cambia nada.
3. Desactiva el complemento de pago. Tus plantillas, popups, formularios y
   condiciones se usan tal como están.
4. Las acciones de email marketing leen sus claves de API en **Elementor >
   Ajustes > Integraciones**. Las claves guardadas allí antes siguen
   funcionando.

Puedes volver atrás en cualquier momento, porque no se convierte nada.

## Idiomas

- Inglés (idioma de origen) y turco (completo, 3.991 textos).
- Alemán, español y francés: los textos propios de OpenBuilder (3.623) son
  traducciones asistidas por máquina que ningún hablante nativo ha revisado
  todavía. Las etiquetas compartidas con Elementor vienen de su paquete de
  idioma.
- En los demás idiomas, las etiquetas compartidas se toman del paquete de
  idioma de Elementor. Los textos propios de OpenBuilder siguen en inglés por
  ahora.
- Para añadir un idioma, traduce `languages/openbuilder.pot`. Consulta
  [Translations](developers.md#translations).

## Documentación

- [Guía para desarrolladores](developers.md) (en inglés): hooks, compatibilidad
  con los hooks del complemento de pago, interruptores de módulos, WP-CLI,
  servicios de email marketing y traducciones
- [Biblioteca de plantillas](template-library.md) (en inglés)
- [Promociones de pago eliminadas](promotions.md) (en inglés)
- [Registro de cambios](../CHANGELOG.md) (en inglés)
- [Material de terceros](../THIRD-PARTY.md) (en inglés)

## Carencias conocidas

- El diálogo de condiciones de una plantilla se abre en el editor desde los
  ajustes de la plantilla. No está en el menú Publicar ni se ofrece tras la
  primera publicación.
- No hay Notas ni flujo de edición de widgets globales.
- No se reproducen las rutas REST del complemento de pago para los envíos de
  formularios. Las rutas de OpenBuilder están en `openbuilder/v1/submissions`.
- Las acciones de email marketing están cubiertas por pruebas con respuestas
  simuladas de los servicios. Aún no se han ejecutado con cuentas reales.
- Los scripts y estilos se entregan minificados (`*.min.js`, `*.min.css`). Con
  `SCRIPT_DEBUG` activado se cargan los archivos fuente legibles. `npm run build`
  vuelve a generar los archivos minificados.
- WordPress 6.8 se probó con Elementor 4.1 a 4.4.3. PHP 7.4 solo se revisó con
  un análisis estático, sin ejecutarlo. Elementor
  3.30 es la versión más baja en la que la parte pública, la administración y el
  editor se comprobaron sin errores con todos los widgets (2026-12-14). Por debajo,
  OpenBuilder muestra un aviso y queda desactivado.
- La biblioteca MX Icons está desactivada y no va en el ZIP de publicación hasta
  aclarar su licencia. Las pantallas de administración usan iconos Lucide. Consulta `THIRD-PARTY.md`.
- Conjuntos de iconos: Lucide (activado por defecto), Tabler y Phosphor (desactivados
  por defecto) están en el selector de iconos, cada uno con su interruptor en Módulos.
  Una página recibe solo el SVG en línea de los iconos que usa. Licencias: `THIRD-PARTY.md`.

## Licencia

GPL-3.0-or-later. Consulta `LICENSE`.
