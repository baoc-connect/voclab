[English](installation-admin.en.md) | **Español**

[Inicio](../README.es.md) | [Manual de usuario](user-guide.es.md) | **Instalación y administración**

# VocLab: Manual de instalación y administración

**Versión 1.2.0**  
**Fecha:** Diciembre de 2026

## Índice

1. [Introducción](#introduccion)
2. [Arquitectura general del sistema](#arquitectura)
3. [Requisitos del sistema](#requisitos)
4. [Instalación y configuración](#instalacion)
5. [Primera ejecución](#primer-acceso)
6. [Administración de usuarios](#usuarios)
7. [Administración de vocabularios](#vocabularios)
8. [Personalización de VocLab](#personalizacion)
9. [Seguridad](#seguridad)
10. [Copias de seguridad y mantenimiento](#mantenimiento)
11. [Resolución de problemas](#problemas)
12. [Comprobación final de la instalación](#comprobacion-final)

<a name="introduccion"></a>

## 1. Introducción

### 1.1. ¿Qué es VocLab?

VocLab es una aplicación web para crear, editar, validar, consultar y publicar vocabularios controlados. Admite la importación de fuentes tabulares y RDF, la edición mediante una tabla y la exportación a formatos tabulares y SKOS/RDF.

### 1.2. Roles de usuario

VocLab contempla dos roles:

- **Administrador (`admin`).** Puede crear, modificar y eliminar cuentas, asignar roles y gestionar todos los vocabularios registrados.
- **Usuario (`user`).** Puede crear vocabularios y gestionar aquellos que tiene asignados.

Los visitantes pueden consultar sin iniciar sesión los vocabularios públicos que hayan superado la validación.

### 1.3. Alcance de este manual

Este manual describe los requisitos, la instalación, la configuración y las tareas habituales de administración de VocLab. También explica cómo personalizar la interfaz, mantener las bibliotecas, realizar copias y resolver incidencias.

La preparación de los archivos de origen, la edición de conceptos y relaciones y el uso de las vistas de consulta se explican en el *Manual de usuario de VocLab*.

<a name="arquitectura"></a>

## 2. Arquitectura general del sistema

### 2.1. Arquitectura de la aplicación

El navegador proporciona la interfaz de consulta y edición. PHP ejecuta la lógica de la aplicación y se conecta a MySQL mediante PDO. MySQL almacena las cuentas, sus asignaciones y los vocabularios. El correo de recuperación se envía mediante un agente local.

### 2.2. Organización del código

| Directorio | Contenido |
|---|---|
| Raíz de la aplicación | Páginas PHP que dan acceso a las distintas funciones de VocLab. |
| `.htaccess` | Reglas de reescritura de URLs de Apache. |
| `app/` | Lógica de aplicación, autenticación, gestión de datos, importación, validación y exportación. |
| `assets/css/` | Estilos CSS propios de VocLab. |
| `assets/img/` | Imágenes, logotipos y recursos gráficos. |
| `assets/js/` | Funciones JavaScript de la aplicación. |
| `assets/vendor/` | Bibliotecas de terceros incluidas en la distribución. |
| `config/` | Configuración de la instalación. |
| `docs/` | Manuales y vocabularios de ejemplo. |
| `docs/api/` | Definición OpenAPI de la API y sus traducciones. |
| `lang/` | Traducciones de la interfaz. |
| `sql/` | Esquema inicial y scripts de actualización de la base de datos. |

### 2.3. Bibliotecas utilizadas

| Biblioteca | Función |
|---|---|
| Bootstrap | Diseño adaptable y componentes de interfaz. |
| Bootstrap Icons | Iconografía de botones, menús y otros elementos visuales. |
| Tabler Icons | Iconos SVG incorporados localmente en los controles de consulta. |
| Tabulator | Presentación y edición de datos tabulares. |
| D3.js | Visualización de estructuras y relaciones. |
| PHPMailer | Envío de correos electrónicos. |
| HARDf | Lectura de Turtle y N-Triples. La versión distribuida incorpora un analizador RDF/XML desarrollado para VocLab que utiliza XMLReader y DOM. |
| Swagger UI | Documentación interactiva de la API a partir de las definiciones OpenAPI. |

Las dependencias se incluyen en la distribución, por lo que la instalación no requiere ejecutar Composer, npm ni procesos de compilación.

Algunas bibliotecas se cargan inicialmente desde un CDN y disponen de una alternativa local. Swagger UI utiliza sus archivos locales en `assets/vendor/swagger-ui/`; los iconos Tabler de las vistas de consulta se incorporan como SVG en la interfaz.

Conservar las bibliotecas y sus avisos de licencia al copiar o actualizar la aplicación. La relación de componentes y licencias se encuentra en [THIRD_PARTY_NOTICES.md](../THIRD_PARTY_NOTICES.md).

<a name="requisitos"></a>

## 3. Requisitos del sistema

### 3.1. Requisitos técnicos

Para una instalación nueva se recomienda la siguiente configuración:

- **Apache HTTP Server 2.4**, con soporte para PHP y con los módulos `mod_authz_core` y `mod_rewrite` habilitados. La configuración del directorio debe permitir la aplicación de las reglas de reescritura de URLs y de protección de acceso definidas en los archivos `.htaccess` distribuidos con VocLab.
- **PHP 8.4**, con sesiones y las extensiones `pdo_mysql` y `mbstring`.
- **MySQL 8.4 LTS**.
- **HTTPS**, con un certificado TLS válido.
- **Postfix** u otro agente de correo compatible con `sendmail`, para la recuperación de contraseñas.

La importación RDF/XML requiere **`XMLReader` y `DOM`** en el entorno PHP que ejecuta VocLab. La aplicación también utiliza funciones de `filter`, `hash`, `json`, `pcre` y `ctype`, habitualmente disponibles en las instalaciones de PHP 8.4.

La extensión `mbstring` se utiliza en operaciones de tratamiento de texto, incluidos los índices alfabéticos de la API.

La extensión `intl` es opcional. Cuando está disponible, permite utilizar ordenación lingüística y nombres de idiomas localizados en las operaciones que la aprovechan. Su ausencia no impide utilizar la API.

Las versiones indicadas son las recomendadas para instalaciones nuevas. Si se utiliza otra combinación de servidor y versiones, debe comprobarse en el entorno de destino.

### 3.2. Configuración de PHP

Revisar los límites de subida, memoria y tiempo de ejecución del PHP que atiende las peticiones web. Como punto de partida para archivos de hasta 20 MB se pueden utilizar estos valores:

```ini
upload_max_filesize = 20M
post_max_size = 24M
memory_limit = 256M
max_execution_time = 120
```

`post_max_size` debe ser superior a `upload_max_filesize`. Ajustar los límites a los recursos del servidor y al tamaño de los vocabularios que se prevé importar.

### 3.3. Requisitos de acceso

Para instalar VocLab se necesita acceso al directorio de publicación, permisos para crear o configurar la base de datos y acceso a la configuración del servidor o asistencia de su administrador. Para habilitar la recuperación de contraseñas también hace falta un servicio de correo operativo.

Una vez completada la instalación, las operaciones habituales de administración se realizan desde la interfaz web.

<a name="instalacion"></a>

## 4. Instalación y configuración

### 4.1. Preparación de la instalación

Preparar Apache, PHP y MySQL según el apartado de requisitos. VocLab puede desplegarse en la raíz de un sitio o en un subdirectorio, por ejemplo, `https://ejemplo.org/voclab`.

Completar la configuración inicial de la cuenta administradora antes de abrir el acceso al público.

### 4.2. Copia de los archivos

Descomprimir la distribución y copiar su contenido al directorio correspondiente del servidor web. En una instalación de Apache sobre Ubuntu podría utilizarse, por ejemplo:

```text
/var/www/html/voclab/
```

Conservar la estructura de directorios. Comprobar que se han transferido los archivos PHP, los recursos de `assets/`, las bibliotecas de `assets/vendor/`, la configuración, el esquema SQL y los archivos ocultos `.htaccess`.

### 4.3. Creación de la base de datos

Crear una base de datos independiente y una cuenta MySQL específica para VocLab. En el siguiente ejemplo, sustituir el marcador de contraseña por una clave propia:

```sql
CREATE DATABASE voclab
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

CREATE USER 'voclab_user'@'localhost'
IDENTIFIED BY 'SUSTITUIR_POR_UNA_CLAVE_PROPIA';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, INDEX, REFERENCES
ON voclab.*
TO 'voclab_user'@'localhost';
```

Si MySQL está en otro servidor, adaptar el origen desde el que se autoriza la conexión. Si la base de datos y la cuenta las proporciona el servicio de alojamiento, utilizar los datos facilitados para esa instalación.

### 4.4. Configuración general

Editar `config/config.php` con los datos de conexión a MySQL, la URL pública y los datos del remitente del correo. Ejemplo:

```php
<?php

return [
    'db_host' => 'localhost',
    'db_name' => 'voclab',
    'db_user' => 'voclab_user',
    'db_pass' => 'SUSTITUIR_POR_LA_CLAVE_CONFIGURADA',
    'db_charset' => 'utf8mb4',

    'app_name' => 'voclab',
    'app_url' => 'https://ejemplo.org/voclab',

    'mail_from' => 'noreply@ejemplo.org',
    'mail_from_name' => 'VocLab',
];
```

| Parámetro | Descripción |
|---|---|
| `db_host` | Dirección del servidor MySQL. |
| `db_name` | Nombre de la base de datos. |
| `db_user` | Usuario de conexión a MySQL. |
| `db_pass` | Contraseña del usuario MySQL. |
| `db_charset` | Juego de caracteres utilizado en la conexión. |
| `app_name` | Identificador de la aplicación. |
| `app_url` | URL pública completa, sin barra final. Se utiliza para construir los enlaces de recuperación y las direcciones anunciadas por el servicio de capacidades JSKOS. |
| `mail_from` | Dirección de correo utilizada como remitente. |
| `mail_from_name` | Nombre que figura como remitente. |

El fichero contiene las credenciales de la base de datos. Debe quedar protegido frente al acceso web y mantenerse fuera de cualquier copia pública del repositorio que incluya la configuración de una instalación real.

### 4.5. Inicialización de la base de datos

Cuando se utiliza una base de datos nueva y vacía, VocLab crea automáticamente las tablas a partir de `sql/schema.sql` durante la primera conexión. El esquema inicial incluye las tablas de usuarios, vocabularios, asignaciones y recuperación de contraseñas, además de una cuenta inicial de administrador.

Para actualizar una instalación que ya contiene datos, seguir el procedimiento del apartado [Copias de seguridad y mantenimiento](#mantenimiento).

### 4.6. Configuración del correo electrónico

VocLab utiliza PHPMailer y un agente local compatible con `sendmail`, como Postfix. La biblioteca se incluye en `assets/vendor/phpmailer/`. El ejecutable utilizado es:

```text
/usr/sbin/sendmail
```

Comprobar que el agente está operativo, que el proceso PHP puede ejecutar `sendmail` y que el remitente de `config/config.php` es válido para el servidor de correo. Este mecanismo permite enviar los mensajes sin almacenar credenciales SMTP en VocLab.

Una vez creada una cuenta de prueba:

1. Abrir el formulario de inicio de sesión.
2. Seleccionar **¿Has olvidado tu contraseña?**
3. Introducir el correo de la cuenta de prueba y solicitar la recuperación.
4. Comprobar que llega el mensaje y que el enlace abre la instalación correcta.
5. Completar el cambio de contraseña y verificar que se puede iniciar sesión con la nueva clave.

Si el correo no llega, consultar los registros del agente y comprobar la carpeta de correo no deseado del destinatario.

### 4.7. Protección de directorios

Conservar los archivos `.htaccess` de los directorios internos y comprobar que Apache aplica sus reglas. Antes de abrir la instalación, verificar que se rechaza el acceso web directo a `config/config.php` y a los demás archivos internos protegidos.

Guardar fuera del directorio público los volcados de MySQL, las copias de configuración y los archivos temporales con datos de la aplicación.

### 4.8. Configuración de las URLs

VocLab utiliza URLs limpias mediante el módulo `mod_rewrite` de Apache. Las reglas de reescritura se encuentran en el archivo `.htaccess` situado en la raíz de la aplicación.

En instalaciones sobre Debian o Ubuntu, comprobar que el módulo está habilitado:

```bash
sudo apache2ctl -M | grep rewrite_module
```

Si no está habilitado, ejecutar:

```bash
sudo a2enmod rewrite 
sudo apache2ctl configtest
sudo systemctl reload apache2
```

La configuración de Apache correspondiente al directorio de instalación debe permitir las directivas de reescritura y de protección de acceso utilizadas en los archivos `.htaccess`. Esto puede realizarse mediante `AllowOverride FileInfo AuthConfig` o una configuración equivalente.

Comprobar que se ha copiado el archivo `.htaccess` de la raíz de VocLab, además de los archivos `.htaccess` de los directorios internos.

Las URLs se generan teniendo en cuenta la ruta de instalación de la aplicación, por lo que VocLab puede desplegarse tanto en la raíz de un sitio web como en un subdirectorio.

Los principales patrones de URLs son los siguientes:

| URL | Función |
|---|---|
| `/` | Página principal. |
| `/voc/` | Listado de vocabularios. |
| `/voc/{alias}` | Consulta de un vocabulario. |
| `/voc/{alias}/{code}` | Consulta de un recurso del vocabulario. |
| `/admin/voc` | Gestión de vocabularios. |
| `/admin/voc/new` | Creación de vocabularios. |
| `/admin/voc/{alias}/edit` | Edición de un vocabulario. |
| `/admin/voc/{alias}/permissions` | Gestión de permisos y colaboradores. |
| `/admin/voc/{alias}/delete` | Eliminación de un vocabulario. |
| `/export/{alias}/{format}` | Exportación de un vocabulario. |
| `/admin/users` | Gestión de usuarios. |
| `/admin/users/new` | Creación de usuarios. |
| `/admin/users/{id}/edit` | Edición de un usuario. |
| `/admin/users/{id}/delete` | Eliminación de un usuario. |
| `/admin/setup` | Configuración inicial del administrador. |
| `/login` | Inicio de sesión. |
| `/logout` | Cierre de sesión. |
| `/forgot-password` | Solicitud de recuperación de contraseña. |
| `/reset-password?token=...` | Restablecimiento de contraseña. |
| `/language` | Cambio del idioma de la interfaz. |
| `/account/profile` | Perfil personal del usuario autenticado. |
| `/api/jskos/...` | Operaciones de consulta de la interfaz JSKOS. |
| `/api/skosmos/...` | Operaciones de consulta de la interfaz Skosmos. |
| `/api/docs/` | Documentación interactiva de la API. |
| `/docs/api/openapi.json` | Definición OpenAPI principal en inglés. |
| `/docs/api/openapi.es.json` | Definición OpenAPI en español. |

Los patrones indicados son relativos a la raíz de instalación de VocLab.

El acceso a las operaciones de gestión está condicionado por la autenticación y los permisos del usuario. Las operaciones de eliminación requieren peticiones POST y están protegidas mediante tokens CSRF.

Las URLs tradicionales basadas en archivos PHP y parámetros de consulta se mantienen por compatibilidad con los enlaces existentes.

### 4.9. API de consulta y documentación interactiva

VocLab incorpora dos interfaces de consulta: un subconjunto de la API JSKOS en `/api/jskos/` y un subconjunto de la API Skosmos en `/api/skosmos/`. Las rutas son relativas a la raíz de instalación.

La distribución implementa 36 operaciones: 11 JSKOS y 25 Skosmos. Su referencia detallada se mantiene en los archivos OpenAPI, evitando duplicar en este manual la descripción de cada parámetro.

La API ofrece acceso sin autenticación únicamente a vocabularios públicos que hayan superado la validación. Iniciar sesión no amplía la visibilidad de los datos disponibles mediante estas interfaces.

Las consultas utilizan GET. OPTIONS permite las comprobaciones CORS. La API no permite crear, modificar ni eliminar vocabularios.

Las operaciones de datos RDF de Skosmos admiten JSON-LD, Turtle y RDF/XML. El parámetro `format` tiene prioridad sobre la negociación mediante la cabecera `Accept`. Las demás operaciones utilizan los formatos definidos en su referencia.

Los principales archivos y directorios son:

| Archivo o directorio | Función |
|---|---|
| `api.php` | Entrada de las peticiones JSKOS y Skosmos. |
| `app/api_*.php` | Consultas, validación de parámetros y construcción de respuestas. |
| `api_docs.php` | Página pública de documentación interactiva. |
| `docs/api/openapi.json` | Referencia principal en inglés. |
| `docs/api/openapi.es.json` | Referencia en español. |
| `assets/vendor/swagger-ui/` | Archivos locales de Swagger UI y sus avisos de licencia. |

Para comprobar la instalación:

1. Abrir `/api/jskos/status` y verificar que anuncia las direcciones de la instalación correcta.
2. Abrir `/api/docs/` y comprobar que aparecen los grupos JSKOS y Skosmos.
3. Ejecutar una consulta sobre un vocabulario público y válido.
4. Comprobar que la documentación cambia entre español e inglés mediante el selector de idioma.

Los ejemplos incluidos utilizan vocabularios y alias de la instalación de demostración. En otras instalaciones deben sustituirse por los identificadores de los vocabularios disponibles.

La referencia puede consultarse directamente en [OpenAPI en español](api/openapi.es.json) y [OpenAPI en inglés](api/openapi.json).

<a name="primer-acceso"></a>

## 5. Primera ejecución

### 5.1. Configuración inicial del administrador

El esquema inicial crea una cuenta `admin` con la contraseña pendiente de configurar. Al abrir VocLab por primera vez se muestra un formulario para introducir el nombre completo, la dirección de correo y la contraseña, que debe confirmarse.

El identificador `admin` es fijo durante este procedimiento. Una vez guardados los datos se habilita el inicio de sesión con la nueva contraseña.

### 5.2. Inicio de sesión

Acceder con el nombre de usuario o el correo electrónico y la contraseña. La aplicación muestra las operaciones disponibles según el rol de la cuenta.

### 5.3. Comprobación inicial

1. Iniciar y cerrar sesión con la cuenta de administrador.
2. Abrir **Gestión de usuarios** y crear una cuenta de prueba.
3. Importar un CSV o TSV, editarlo, validar su contenido y exportarlo.
4. Importar un vocabulario RDF/XML y comprobar que se puede volver a abrir y descargar su informe de importación.
5. Cambiar el idioma de la interfaz y probar la recuperación de contraseña.

<a name="usuarios"></a>

## 6. Administración de usuarios

### 6.1. Acceso a la gestión de usuarios

Los usuarios con rol `admin` disponen de la sección **Gestión de usuarios**. Desde allí pueden consultar, crear, modificar y eliminar cuentas. La lista distingue entre administradores y usuarios ordinarios y muestra las acciones disponibles para cada cuenta.

### 6.2. Creación de usuarios

El formulario permite crear una cuenta o un lote de cuentas, por ejemplo, al inicio de una práctica docente. Introducir una línea por usuario, con seis campos separados por comas y en este orden:

```text
username,full_name,email,password,role,preferred_language
```

Ejemplo de dos registros:

```csv
alu001,Ana García,ana.garcia@ejemplo.org,ClaveTemporal01,user,es
alu002,Luis Pérez,luis.perez@ejemplo.org,ClaveTemporal02,user,es
```

| Campo | Descripción |
|---|---|
| `username` | Identificador utilizado para iniciar sesión. |
| `full_name` | Nombre completo del usuario. |
| `email` | Dirección de correo electrónico. |
| `password` | Contraseña inicial, con al menos ocho caracteres. |
| `role` | Rol de usuario, `admin` o `user`. |
| `preferred_language` | Idioma preferido de la interfaz. |

Introducir los registros en **Gestión de usuarios**, ejecutar la creación y revisar el resultado. VocLab comprueba los campos obligatorios, el formato del correo, los roles y los duplicados. Si detecta errores en el lote, informa de las incidencias y detiene la creación de las cuentas.

### 6.3. Recomendaciones para entornos docentes

Utilizar una convención de identificadores que facilite reconocer los lotes, por ejemplo, `alu001`, `alu002` y `alu003`. Asignar a cada estudiante una cuenta individual con rol `user`, contraseña propia y dirección de correo válida. Entregar las credenciales iniciales de forma individual y reservar el rol `admin` a las personas responsables de la instalación.

### 6.4. Modificación de usuarios

En **Gestión de usuarios**, elegir **Editar** junto a la cuenta correspondiente. El formulario permite modificar el identificador, el nombre completo, el correo, el rol y el idioma preferido.

Para cambiar la contraseña, introducir y confirmar la nueva. Si se dejan vacíos los dos campos de contraseña, se conserva la existente. Guardar el formulario para aplicar los cambios.

### 6.5. Asignación de roles

Asignar `admin` concede permisos globales sobre las cuentas y los vocabularios. Asignar `user` limita la gestión a los vocabularios que tenga asignados esa persona. La cuenta inicial `admin` tiene restricciones que protegen su identificador y su rol.

### 6.6. Eliminación de usuarios

Localizar la cuenta en **Gestión de usuarios**, seleccionar **Eliminar** y confirmar. VocLab bloquea la eliminación de la cuenta inicial `admin` y de las cuentas que todavía tienen vocabularios asociados.

Revisar esas asociaciones antes de eliminar una cuenta. La interfaz de esta versión carece de una operación específica para transferir vocabularios entre usuarios. La eliminación de una cuenta es permanente.

### 6.7. Perfil personal

Cualquier usuario autenticado puede acceder a **Mi perfil** pulsando sobre su nombre en la cabecera. La ruta correspondiente es `/account/profile`.

El formulario permite modificar el nombre completo, correo electrónico, idioma preferido y contraseña de la propia cuenta. No permite cambiar el nombre de usuario ni el rol.

El correo electrónico debe tener un formato válido y no estar utilizado por otra cuenta. Para cambiar el correo o la contraseña se requiere la contraseña actual.

La nueva contraseña debe introducirse y confirmarse. Si ambos campos nuevos quedan vacíos, se conserva la existente.

Al guardar, VocLab actualiza la información de la sesión y aplica el idioma preferido seleccionado. Los cambios de correo o contraseña invalidan las otras sesiones de la cuenta y los enlaces de recuperación pendientes, manteniendo activa la sesión utilizada para realizar el cambio.

La gestión administrativa de cuentas continúa disponible en **Gestión de usuarios**.

<a name="vocabularios"></a>

## 7. Administración de vocabularios

### 7.1. Acceso a los vocabularios

La página principal muestra los vocabularios accesibles para el usuario.

Los administradores disponen de dos listados independientes para gestionar los vocabularios públicos y privados. Ambos muestran el ID, alias, título, descripción, usuario creador, idiomas disponibles, fecha de creación y operaciones disponibles.

Los listados permiten buscar por alias, título, descripción o usuario creador y ordenar los resultados por cualquiera de sus columnas de datos. Estas funciones facilitan la gestión de instalaciones con un elevado número de vocabularios y usuarios.

Los usuarios ordinarios disponen de un listado de vocabularios públicos y otro con los vocabularios propios o asignados como colaboradores.

El funcionamiento de los listados y las operaciones disponibles se describe en el [Manual de usuario de VocLab](user-guide.es.md).

### 7.2. Creación de vocabularios

Para crear un vocabulario, seleccionar **Nuevo vocabulario**, completar sus metadatos, adjuntar opcionalmente un archivo de origen, elegir la visibilidad y guardar. VocLab procesa el contenido y ejecuta las comprobaciones de validación correspondientes. Si no se proporciona un archivo de origen, se crea un vocabulario que contiene únicamente un esquema de conceptos.

| Campo | Descripción |
|---|---|
| Alias | Identificador obligatorio y único dentro de la instalación. Admite hasta 64 caracteres ASCII: letras, números, guiones y guiones bajos. |
| Título | Nombre del vocabulario. |
| Descripción | Información sobre su contenido y finalidad. |
| URI base | Identificador utilizado como base para los URI de los recursos. |
| Prefijo | Abreviatura obligatoria del vocabulario, sin los dos puntos finales. |
| Idiomas | Idiomas utilizados en sus contenidos. |
| Archivo de origen | Archivo tabular o RDF opcional con los datos que se van a incorporar. |
| Visibilidad | Indica si el vocabulario podrá consultarse públicamente cuando sea válido. |

Los alias se almacenan en minúsculas y su unicidad se garantiza mediante una restricción de la base de datos. Se utilizan para generar las URLs de consulta, gestión y exportación de los vocabularios. No forman parte de los identificadores RDF de sus recursos.

La modificación del alias cambia las URLs del vocabulario y de todos sus recursos. Los enlaces basados en el alias anterior no se redirigen automáticamente. Por ello, se recomienda mantener los alias de los vocabularios cuyos enlaces se hayan publicado o compartido.

### 7.3. Importación y almacenamiento

VocLab admite fuentes tabulares en CSV y TSV, y vocabularios RDF en Turtle (`.ttl`), N-Triples (`.nt`) y RDF/XML (`.rdf`, `.xml` o `.rdfxml`). El importador convierte los recursos y las propiedades SKOS que reconoce al CSV interno de VocLab. Este CSV es la base de la edición y la validación después de importar un RDF.

MySQL almacena los metadatos del vocabulario, el nombre del archivo y el contenido tabular utilizado para la edición. Las fuentes RDF se convierten al CSV interno de VocLab. También se conserva un informe JSON con el resultado de la validación, estadísticas y advertencias, que puede consultarse desde la vista del vocabulario y descargarse como TXT.

El contenido tabular convertido no sustituye a una copia del documento RDF original. Cuando sea necesario conservar este último, debe archivarse por separado.

VocLab conserva el informe de la última importación RDF. Las modificaciones en el editor tabular mantienen ese informe. Al sustituir el archivo de origen por otro RDF, se guarda el informe de la nueva importación. Al sustituirlo por un archivo tabular, se elimina el informe RDF anterior.

#### Configuración y espacios de nombres

La tabla `voclab_vocabularies` incluye el campo nullable `settings`, de tipo JSON. Este campo permite almacenar configuraciones adicionales por vocabulario sin incorporar una columna de base de datos para cada opción nueva.

Actualmente contiene los espacios de nombres adicionales. Por ejemplo:

```json
{
  "namespaces": {
    "dc": "http://purl.org/dc/elements/1.1/",
    "schema": "https://schema.org/"
  }
}
```

El valor `NULL` representa ausencia de configuración personalizada. El prefijo propio y la URI base siguen almacenándose en sus campos específicos y son obligatorios.

Los espacios de nombres estándar `rdf`, `rdfs`, `skos`, `owl` y `xsd` están definidos por la aplicación y no necesitan almacenarse en `settings`. Los propietarios y administradores gestionan los prefijos adicionales desde la edición del vocabulario.

La importación RDF combina los espacios de nombres antes de generar el CSV. Si encuentra un prefijo asociado a otra URI, conserva la definición existente y asigna un alias a la importada. La configuración resultante se guarda junto al contenido.

El formato tabular mantiene las dieciséis columnas originales y admite una columna final opcional `otherProperties`. Los archivos anteriores siguen siendo compatibles. Esta columna forma parte del contenido tabular, no de `settings`.

La sintaxis, edición y visualización de las propiedades adicionales se describen en el [manual de usuario](user-guide.es.md#otras-propiedades-rdf-otherproperties).


### 7.4. Edición de vocabularios

Desde la edición se pueden actualizar tanto los metadatos como el contenido. Hay dos operaciones principales:

- **Sustituir el archivo de origen.** Permite incorporar un archivo tabular o RDF que reemplace el contenido del vocabulario.
- **Editar la tabla.** Permite modificar los registros directamente desde la interfaz con el editor basado en Tabulator.

Al guardar, VocLab comprueba de nuevo el contenido. El *Manual de usuario de VocLab* describe el funcionamiento del editor.

Los usuarios autorizados también pueden editar recursos desde sus fichas de consulta. Esta modalidad valida el vocabulario resultante antes de guardar y rechaza los cambios si existen errores. Las modificaciones de varias filas se almacenan en una única transacción y se comprueba que el vocabulario no haya cambiado desde la apertura del formulario.

La funcionalidad incorpora `vocabulary_resource_editor.php` en la raíz, `app/vocabulary_resource_editor.php` y los scripts `assets/js/vocabulary_resource_editor.js` y `assets/js/vocabulary_resource_picker.js`. Al actualizar la instalación deben copiarse junto con los demás archivos modificados. Esta mejora no requiere cambios adicionales en el esquema de la base de datos.

### 7.5. Validación

La validación comprueba la estructura de los datos, los identificadores, las etiquetas y los idiomas. También revisa las referencias entre recursos, las relaciones jerárquicas y asociativas y la pertenencia a colecciones.

VocLab informa de las incidencias para que puedan corregirse. Los vocabularios que superan las comprobaciones se identifican como válidos. Si hay errores pendientes de corrección, revisar el informe de validación antes de publicar o exportar.

### 7.6. Publicación de vocabularios

Los vocabularios privados requieren los permisos de consulta correspondientes. Para que un vocabulario esté disponible sin iniciar sesión, debe estar **marcado como público** y **haber superado la validación**.

El administrador puede cambiar la visibilidad desde la edición del vocabulario.

Los vocabularios públicos y válidos también quedan disponibles mediante las interfaces JSKOS y Skosmos. La API aplica las condiciones de visibilidad pública aunque la petición proceda de una sesión autenticada.

El alias identifica el vocabulario en las rutas Skosmos y puede utilizarse como selector adicional en las operaciones que lo admiten. Modificarlo también afecta a los enlaces de API basados en ese alias.

### 7.7. Exportación de vocabularios

| Formato | Descripción |
|---|---|
| CSV | Datos tabulares separados por comas. |
| TBL | Datos tabulares separados por tabuladores. |
| Turtle | Representación RDF en sintaxis Turtle. |
| RDF/XML | Representación RDF en sintaxis XML. |

La exportación requiere que el vocabulario sea válido y que el usuario disponga de permisos de consulta. Los vocabularios públicos válidos también pueden exportarse sin iniciar sesión.

En las exportaciones Turtle y RDF/XML, VocLab utiliza la URI base como identificador del esquema y genera automáticamente `skos:inScheme` tanto para los conceptos como para las colecciones.

### 7.8. Eliminación de vocabularios

Desde el listado, localizar el vocabulario, seleccionar **Eliminar** y confirmar. La operación elimina también sus asociaciones con las cuentas de usuario.

Antes de eliminar un vocabulario que deba conservarse, realizar una exportación o verificar que existe una copia de seguridad. La interfaz no dispone de una operación para deshacer la eliminación.

<a name="personalizacion"></a>

## 8. Personalización de VocLab

### 8.1. Personalización de la interfaz

Realizar las personalizaciones en los archivos propios de VocLab. Mantener una copia de los cambios para poder reaplicarlos al actualizar la aplicación.

### 8.2. Estilos visuales

Los estilos propios se encuentran en `assets/css/style.css`. Este archivo permite adaptar colores, tipografía, espaciado, cabeceras y componentes de la interfaz. Para ajustar el diseño, añadir o modificar las reglas de VocLab que complementan a Bootstrap.

Comprobar los cambios tanto en pantallas de escritorio como en dispositivos móviles.

### 8.3. Logotipo y recursos gráficos

Los recursos gráficos se encuentran en `assets/img/`. Para sustituir un logotipo, se puede conservar el nombre del fichero y mantener las referencias existentes. Si se le asigna otro nombre, actualizar las referencias en la interfaz.

El formato SVG resulta apropiado para logotipos que se muestran a distintas resoluciones.

### 8.4. Componentes de la interfaz

Los componentes comunes, como la cabecera y el área de identificación del usuario, se generan principalmente desde `app/layout.php`. Este archivo también centraliza la carga de las hojas de estilo y las bibliotecas JavaScript. Los cambios en estos componentes pueden requerir conocimientos de PHP y HTML. Una vez aplicados, comprobar el funcionamiento de la navegación y el acceso a la aplicación.

### 8.5. Personalización de textos e idiomas

La distribución incluye traducciones al español y al inglés en `lang/es.php` y `lang/en.php`. Cada archivo contiene las claves que utiliza la aplicación y sus valores traducidos:

```php
return [
    'language_name' => 'Español',
    'save' => 'Guardar',
    'cancel' => 'Cancelar',
    // ...
];
```

Para cambiar un texto, editar su valor y conservar la clave. Por ejemplo:

```php
'save' => 'Guardar cambios',
```

Para añadir un idioma:

1. Copiar uno de los archivos existentes y asignarle el código del idioma, por ejemplo, `lang/fr.php`.
2. Indicar el nombre del idioma en su propia lengua mediante `language_name`, por ejemplo, `Français`.
3. Traducir los valores y conservar los identificadores de todas las claves.
4. Guardar el archivo y comprobar que el idioma aparece en el selector.

VocLab detecta los archivos de idioma en `lang/`. Si falta `language_name`, utiliza el código del archivo como nombre alternativo. Los idiomas de la interfaz se gestionan de forma independiente de los idiomas disponibles en cada vocabulario.

#### Traducción de la documentación de la API

Los textos de la interfaz y la referencia de la API se traducen por separado.

La versión principal de la referencia está en inglés y se almacena en `docs/api/openapi.json`. Las traducciones utilizan el patrón `docs/api/openapi.{idioma}.json`, con el mismo código empleado en el archivo de `lang/`.

Por ejemplo:

| Interfaz | Referencia de la API |
|---|---|
| `lang/en.php` | `docs/api/openapi.json` |
| `lang/es.php` | `docs/api/openapi.es.json` |
| `lang/it.php` | `docs/api/openapi.it.json` |
| `lang/fr.php` | `docs/api/openapi.fr.json` |

Para incorporar una traducción de la referencia:

1. Copiar la definición principal y asignarle el nombre correspondiente al idioma.
2. Traducir los títulos, resúmenes y descripciones.
3. Conservar las rutas, identificadores, nombres de parámetros, tipos, restricciones, referencias internas y estructuras de respuesta.
4. Mantener los ejemplos de datos y mensajes reales de la API, salvo que se adapten expresamente a otros datos válidos.
5. Validar el documento OpenAPI y comprobar su presentación en `/api/docs/`.

La página selecciona automáticamente el documento correspondiente al idioma de la interfaz. Si no existe un archivo legible para ese idioma, utiliza la referencia principal en inglés.

Añadir un idioma a `lang/` no obliga a traducir también la API. Si la traducción de la referencia se incorpora posteriormente, se utilizará automáticamente sin modificar PHP.

El idioma de la documentación no cambia los datos devueltos por la API. Los parámetros de idioma de cada operación continúan controlando la consulta y presentación de los datos.

### 8.6. Personalización de las bibliotecas

Mantener las personalizaciones en hojas de estilo o scripts propios de VocLab. De este modo se pueden sustituir las versiones de Bootstrap, Tabulator u otras bibliotecas en `assets/vendor/` sin perder los cambios de la instalación.

<a name="seguridad"></a>

## 9. Seguridad

### 9.1. Autenticación y sesiones

VocLab utiliza sesiones PHP para identificar a los usuarios autenticados. Las funciones administrativas requieren el rol `admin`. Las operaciones sobre vocabularios comprueban los permisos de acceso correspondientes. Servir la aplicación mediante HTTPS para proteger las credenciales y las sesiones durante la conexión.

### 9.2. Contraseñas

VocLab almacena las contraseñas mediante hashes generados con las funciones de PHP. Los administradores pueden establecer nuevas contraseñas al crear o modificar cuentas. Utilizar contraseñas propias para cada cuenta y entregar las credenciales iniciales de forma individual.

### 9.3. Recuperación de contraseñas

Desde **¿Has olvidado tu contraseña?**, el usuario puede solicitar un enlace temporal por correo electrónico. El enlace contiene un token, tiene una validez de **30 minutos** y admite un solo uso. VocLab aplica un intervalo de **60 segundos** a las solicitudes repetidas para una misma cuenta mientras se conserve el registro correspondiente.

Después de restablecer la contraseña, las sesiones anteriores se invalidan al comprobarse nuevamente su estado. Los tokens caducados se eliminan al procesar una nueva solicitud de recuperación.

### 9.4. Protección frente a operaciones no autorizadas

VocLab verifica los permisos de las cuentas e incorpora controles CSRF para las operaciones que modifican información. La configuración de Apache debe aplicar las restricciones de acceso descritas en el apartado [Instalación y configuración](#instalacion).

### 9.5. Recomendaciones de seguridad

Limitar el rol `admin` a quienes lo necesiten, proteger la configuración local y guardar las copias fuera del directorio público. Mantener actualizados el servidor y las bibliotecas y revisar sus registros cuando aparezcan incidencias.

<a name="mantenimiento"></a>

## 10. Copias de seguridad y mantenimiento

### 10.1. Elementos que deben conservarse

| Elemento | Contenido |
|---|---|
| Base de datos MySQL | Cuentas, roles, preferencias, hashes de contraseña, vocabularios, contenido tabular, asignaciones, configuración por vocabulario e informes de importación. |
| Archivos de la aplicación | Código PHP, configuración local, estilos, imágenes, scripts, traducciones de interfaz, definiciones OpenAPI y sus traducciones, bibliotecas y avisos de licencia. |

Para poder recuperar la instalación es necesario conservar ambos componentes. Mantener protegidos los archivos de configuración y los volcados, ya que contienen credenciales o datos de las cuentas.

### 10.2. Copia de seguridad de MySQL

Si se dispone de acceso a la terminal, se puede generar una copia con `mysqldump`:

```bash
mysqldump \
  -u usuario_mysql \
  -p \
  --single-transaction \
  --default-character-set=utf8mb4 \
  voclab > voclab_backup.sql
```

Sustituir `usuario_mysql` y `voclab` por los nombres de la instalación. El comando solicita la contraseña y genera un fichero con la estructura y los datos de la base.

Guardar el fichero fuera del directorio público. La fecha en el nombre ayuda a identificar las copias, por ejemplo, `voclab_backup_2026-11-26.sql`.

### 10.3. Restauración de la base de datos

Para ensayar la restauración, utilizar una base de datos de pruebas previamente creada y una cuenta con los permisos necesarios:

```bash
mysql \
  -u usuario_mysql \
  -p \
  voclab_restauracion < voclab_backup.sql
```

Sustituir `usuario_mysql` y `voclab_restauracion` por los valores del entorno de destino. Comprobar que la copia corresponde a la versión de VocLab que se va a ejecutar. Después de la importación, verificar el acceso de los usuarios y la consulta de vocabularios e informes.

### 10.4. Actualización de VocLab

1. Guardar una copia de MySQL y de los archivos de la aplicación.
2. Conservar la configuración local y las personalizaciones.
3. Revisar los cambios de la nueva distribución, incluidos los del esquema MySQL.
4. Aplicar las instrucciones de actualización de la versión y sustituir los archivos de la aplicación.
5. Restaurar o adaptar la configuración local.
6. Comprobar el inicio de sesión, la consulta de los vocabularios existentes y las funciones afectadas por la actualización.

`sql/schema.sql` se utiliza para inicializar instalaciones nuevas. Para actualizar una instalación con datos se deben aplicar los cambios de esquema correspondientes a la versión que se despliega.

**Actualización de la versión 1.0.0 a la versión 1.1.0**

La versión 1.1.0 incorpora el campo obligatorio y único `alias` y el campo JSON nullable `settings` en la tabla `voclab_vocabularies`.

Para actualizar una instalación existente, ejecutar el script `sql/upgrade_1.0.0_to_1.1.0.sql` sobre la base de datos de VocLab.

El script realiza las siguientes operaciones:

- Añade el campo `alias` a la tabla de vocabularios.
- Asigna automáticamente un alias a cada vocabulario existente utilizando su ID (`voc1`, `voc2`, etc.).
- Establece el carácter obligatorio y único del campo.
- Añade el campo `settings JSON NULL` para las configuraciones adicionales por vocabulario.

La actualización conserva los identificadores, contenidos, permisos y fechas de los vocabularios existentes.

Antes de ejecutar el script, realizar una copia de seguridad e interrumpir temporalmente el acceso a la aplicación. La actualización del esquema y la sustitución de los archivos PHP deben realizarse como parte del mismo proceso de mantenimiento.

El script debe ejecutarse una sola vez. No es necesario aplicarlo en instalaciones nuevas, cuyo esquema ya incluye ambos campos.

Si los cambios de `alias` ya se aplicaron durante el desarrollo y únicamente falta `settings`, comprobar primero la estructura de la tabla y aplicar solo la modificación pendiente:

```sql
ALTER TABLE voclab_vocabularies
    ADD COLUMN settings JSON NULL AFTER import_report;
```

Esta sentencia únicamente corresponde a instalaciones donde la columna todavía no existe.

Después de completar la actualización, comprobar la consulta, creación y edición de vocabularios. Los alias asignados automáticamente pueden modificarse desde la edición de los metadatos.

En una instalación anterior a los informes RDF persistentes, comprobar que el esquema incluye `import_report` y aplicar la actualización correspondiente si falta. Después, importar un vocabulario RDF y verificar la consulta y la descarga TXT del informe.

La versión 1.1.0 incorpora también un sistema de URLs limpias basado en los alias de los vocabularios. Durante la actualización se debe copiar el nuevo archivo `.htaccess` de la raíz de la aplicación, habilitar `mod_rewrite` y comprobar que Apache aplica las reglas de reescritura y de protección de los directorios internos.

**Actualización de la versión 1.1.0 a la versión 1.2.0**

La versión 1.2.0 incorpora las interfaces de consulta JSKOS y Skosmos, la documentación interactiva, el perfil personal y mejoras de consulta y presentación.

La actualización desde una instalación estándar de la versión 1.1.0 no requiere modificaciones adicionales del esquema MySQL. Deben conservarse la base de datos existente y la configuración local.

El procedimiento es:

1. Realizar una copia de seguridad de MySQL y de los archivos.
2. Conservar `config/config.php` y las personalizaciones de la instalación.
3. Copiar los archivos de la nueva distribución, incluidos los PHP, CSS, JavaScript, traducciones y archivos `.htaccess`.
4. Incorporar `assets/vendor/swagger-ui/`, las definiciones de `docs/api/` y los avisos de licencia correspondientes.
5. Conservar o adaptar las traducciones locales de la interfaz y de la documentación de la API.
6. Comprobar las cuentas y vocabularios existentes, el perfil personal, las API y la documentación interactiva.

La cuenta de base de datos conserva los permisos requeridos por la instalación existente. No es necesario volver a ejecutar el esquema de inicialización ni el script de actualización de 1.0.0 a 1.1.0.

### 10.5. Actualización de bibliotecas

Consultar el repositorio oficial de la biblioteca, descargar una versión compatible, conservar una copia de los archivos incluidos en VocLab y ensayar la sustitución en un entorno de pruebas.

Verificar las funciones afectadas por el cambio. Por ejemplo, el editor tabular al actualizar Tabulator, las visualizaciones al actualizar D3.js, el correo al actualizar PHPMailer y la importación RDF al actualizar Hardf.

Al actualizar Swagger UI, comprobar la carga de las definiciones en los idiomas disponibles y la ejecución de peticiones desde la documentación. Conservar los avisos de licencia y verificar la compatibilidad con la versión OpenAPI utilizada por VocLab.

### 10.6. Registros de errores

Ante una incidencia, consultar los registros de Apache, PHP, MySQL o del agente de correo, según la función afectada. En Apache sobre Ubuntu, el registro de errores puede consultarse con:

```bash
sudo tail -n 50 /var/log/apache2/error.log
```

La ubicación real depende de la configuración del servidor. Si PHP se ejecuta mediante PHP-FPM, consultar también el registro de ese servicio.

<a name="problemas"></a>

## 11. Resolución de problemas

| Incidencia | Qué comprobar |
|---|---|
| Fallo al conectar con MySQL o al crear las tablas | Revisar los datos de `config/config.php`, la disponibilidad de MySQL y los permisos de la cuenta. Comprobar si la base se ha inicializado parcialmente. |
| El archivo no se puede subir | Revisar su tamaño y los límites de subida del PHP que ejecuta VocLab. |
| Falla una importación RDF/XML | Comprobar que PHP tiene habilitados `XMLReader` y `DOM`. Revisar el mensaje de importación y el registro de errores. |
| El informe RDF no aparece | Comprobar si la última fuente era RDF y si se ha aplicado el esquema correspondiente a la versión instalada. |
| El correo de recuperación no llega | Revisar la dirección de la cuenta, el remitente y los registros del agente de correo. |
| El enlace de recuperación no funciona | Verificar `app_url` y utilizar el enlace completo. Si ha caducado o ya se ha utilizado, solicitar otro. |
| No se puede eliminar una cuenta | Comprobar si es la cuenta inicial `admin` o si aún tiene vocabularios asociados. |
| Un vocabulario público no aparece o no se puede exportar | Revisar la validación, la visibilidad y los permisos de consulta. |
| Faltan estilos, iconos o controles | Comprobar que se copiaron los archivos de `assets/` y que el navegador no está utilizando una versión anterior en caché. |
| Las rutas de la API no se encuentran | Comprobar el `.htaccess` de la raíz, `mod_rewrite`, los archivos PHP y la ruta de instalación utilizada en la petición. |
| Un vocabulario no aparece en la API | Comprobar que es público, válido y que el alias o la URI solicitados son correctos. La sesión autenticada no habilita el acceso a vocabularios privados mediante la API. |
| Swagger UI no se inicia | Comprobar `api_docs.php`, los archivos de `assets/vendor/swagger-ui/` y los errores de carga del navegador. |
| La definición OpenAPI no se carga | Comprobar que el JSON existe, es legible y válido, y que sus referencias internas son correctas. |
| La documentación aparece en inglés con otro idioma seleccionado | Comprobar si existe el archivo `openapi.{idioma}.json`. El inglés es la alternativa prevista cuando falta la traducción. |
| Una consulta de ejemplo no devuelve resultados | Adaptar el alias y las URI a los vocabularios de la instalación y revisar los parámetros de búsqueda e idioma. |

<a name="comprobacion-final"></a>

## 12. Comprobación final de la instalación

- [ ] Apache sirve VocLab mediante HTTPS y bloquea el acceso a los archivos internos protegidos.
- [ ] La configuración local contiene la URL pública y permite conectarse a MySQL.
- [ ] Se ha configurado la cuenta inicial y se puede crear una cuenta de prueba.
- [ ] Se pueden importar, editar, validar, consultar y exportar vocabularios.
- [ ] Se ha probado la importación RDF/XML y la reapertura y descarga del informe.
- [ ] Se ha probado el correo de recuperación con una cuenta de prueba.
- [ ] Se ha guardado una copia de los archivos y de MySQL y se ha ensayado su restauración.
- [ ] Apache tiene habilitado `mod_rewrite` y aplica las reglas de reescritura de URLs.
- [ ] Se ha comprobado el acceso directo a vocabularios y recursos, las operaciones de gestión mediante URLs limpias y la navegación con el historial del navegador.
- [ ] La extensión PHP `mbstring` está disponible en el entorno que ejecuta la aplicación.
- [ ] El perfil personal permite guardar los datos y cambiar la contraseña de una cuenta de prueba.
- [ ] `/api/jskos/status` anuncia las direcciones correctas de la instalación.
- [ ] Las interfaces JSKOS y Skosmos permiten consultar vocabularios públicos y válidos.
- [ ] `/api/docs/` carga la documentación y permite ejecutar consultas.
- [ ] Las definiciones OpenAPI en español e inglés están disponibles.
- [ ] La documentación utiliza el inglés cuando no existe una traducción para el idioma seleccionado.