# Changelog

## 0.2.7

- Las webs nuevas requieren Core 0.0.6. La guía explica cómo recuperar el borrador privado de configuración y revisar los tres tratamientos propuestos.

## 0.2.6

- Las nuevas webs usan Core con recuperación de la instalación desde el navegador. El despliegue permite actualizar el código entre el aprovisionamiento de MySQL y el alta del administrador.

## 0.2.5

- El primer despliegue SSH crea el entorno de producción y el código de instalación en el VPS. Las releases posteriores reutilizan el archivo.

## 0.2.4

- Comprueba versiones y referencias contra el mismo índice de distribución que utiliza Composer para reconocer tags recién publicados.

## 0.2.3

- La guía de Docker selecciona el Installer que verifica el origen de los paquetes. Los repositorios de terceros conservan sus protocolos remotos.

## 0.2.2

- Comprueba en Packagist el origen de los paquetes oficiales al crear la web y antes del despliegue SSH.

## 0.2.1

- Guía de instalación actualizada para crear webs con PHP local o con Docker y Sail.
- Los README generados explican cómo arrancar un checkout desde otro equipo y recuperar una instalación existente.

## 0.2.0

- `--theme`, `--admin-theme`, `--module`, `--block-package` y `--package` aceptan listas separadas por comas y opciones repetidas. Los temas del primer elemento de cada lista quedan activos.
- Composer resuelve todos los paquetes. Core valida sus tipos y elige la composición inicial. `--module` y `--block-package` sustituyen `--modules` y `--before-after`.

## 0.0.1

- Distribución por GitHub y Composer con stubs de despliegue.

- Creación de aplicaciones Laravel con core y paquetes Composer seleccionados.
- Selección de módulos, temas, Before/After, Sail y extensiones de cualquier vendor.
- Preparación por CLI y configuración por asistente web.
- Creación temporal, protección de destinos y comprobación del distribuible.
