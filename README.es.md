[English](README.md) | **Español**

<img src="assets/img/voclab.svg" alt="VocLab" height="150">

# VocLab

[![DOI](https://zenodo.org/badge/DOI/10.5281/zenodo.24729365.svg)](https://doi.org/10.5281/zenodo.24729365) [![Demostración](https://img.shields.io/badge/Demostración-VocLab-blue)](https://gicd4.atica.um.es/voclab) [![AI Assisted - Human Led](https://img.shields.io/badge/AI%20Assisted-Human%20Led-00897B)](#uso-responsable-de-la-inteligencia-artificial)

**Aplicación web de código abierto para la gestión de vocabularios controlados.**

## Demostración en línea

Existe una **[instalación de demostración de VocLab](https://gicd4.atica.um.es/voclab)**. Esta instalación de demostración está alojada en la Universidad de Murcia con fines docentes y únicamente permite la consulta de los vocabularios configurados como públicos. Las funcionalidades de creación, edición y administración de vocabularios no están disponibles para los visitantes. Su dirección y disponibilidad podrán cambiar en el futuro.

## Descripción general

VocLab es una aplicación web para la creación, edición, validación, consulta y publicación de vocabularios controlados, como tesauros, taxonomías, esquemas de conceptos y otros sistemas de organización del conocimiento.

Combina un modelo de datos tabular sencillo con tecnologías de la Web Semántica, proporcionando un entorno accesible para la elaboración de vocabularios sin que los usuarios necesiten conocimientos avanzados de RDF o de la sintaxis de SKOS.

VocLab está orientado a la docencia, la investigación y las aplicaciones prácticas en los ámbitos de la organización del conocimiento, las ciencias de la información, la recuperación de información, la Web Semántica, Linked Data y las Humanidades Digitales.

La interfaz de usuario está disponible en español e inglés, independientemente de los idiomas utilizados en los vocabularios.

## Principales funcionalidades

### Creación y edición de vocabularios

- Importación de vocabularios desde archivos CSV, TSV, Turtle, N-Triples y RDF/XML.
- Edición del contenido de los vocabularios mediante una interfaz tabular integrada, similar a una hoja de cálculo.
- Edición individual de recursos desde sus fichas de consulta mediante un formulario modal.
- Búsqueda por etiquetas para establecer relaciones internas, incluida la edición de conceptos específicos.
- Gestión multilingüe de etiquetas preferentes, alternativas y ocultas.
- Documentación de conceptos mediante definiciones, notas de alcance y notaciones.
- Organización de conceptos mediante relaciones jerárquicas y asociativas.
- Soporte de estructuras polijerárquicas y colecciones anidadas.
- Establecimiento de correspondencias semánticas con vocabularios externos mediante las cinco propiedades de correspondencia de SKOS.
- Incorporación de propiedades RDF adicionales mediante la columna multivaluada `otherProperties`.
- Configuración de espacios de nombres adicionales mediante pares de prefijo y URI.

### Validación y consistencia

- Comprobación de la estructura de los vocabularios y los identificadores de los recursos.
- Detección de identificadores duplicados y referencias a recursos inexistentes.
- Validación de la información lingüística y los códigos de idioma.
- Detección de ciclos jerárquicos y relaciones semánticas inconsistentes.
- Revisión y corrección de errores de validación mediante el editor integrado.
- Validación de los cambios realizados desde las fichas antes de guardarlos, con errores junto a cada campo y detección de conflictos entre ediciones simultáneas.
- Generación, almacenamiento y descarga de informes de importación RDF, con estadísticas, advertencias y errores.

### Consulta y visualización

- Consulta alfabética.
- Navegación jerárquica.
- Consulta mediante colecciones.
- Fichas detalladas de los recursos.
- Ficha del esquema de conceptos como punto de entrada al vocabulario, con sus metadatos y conceptos superiores.
- Presentación tabular de propiedades RDF adicionales, con URI abreviadas y descripciones anidadas de nodos en blanco.
- Búsqueda en el contenido de los vocabularios.
- Visualización interactiva mediante grafos.
- Estadísticas e indicadores estructurales de los vocabularios.
- Exportación de datos estadísticos para su análisis posterior.

### Interoperabilidad y publicación

- Exportación de vocabularios en formatos tabulares separados por comas y tabuladores.
- Exportación de vocabularios como SKOS/RDF mediante Turtle y RDF/XML.
- Conservación de propiedades y clases RDF adicionales, literales con idioma o tipo de dato y estructuras de nodos en blanco compartidos.
- Generación automática de propiedades SKOS complementarias y relaciones jerárquicas inversas.
- Establecimiento de correspondencias con otros sistemas de organización del conocimiento.
- Publicación de vocabularios validados para su consulta y descarga pública sin necesidad de identificación.
- Interfaces de consulta compatibles con un subconjunto de las API JSKOS y Skosmos.
- Recuperación de recursos, búsqueda, navegación, colecciones, estadísticas y correspondencias mediante la API.
- Documentación interactiva con Swagger UI y definiciones OpenAPI.

### Gestión de usuarios y vocabularios

- Entorno multiusuario.
- Roles de administrador y usuario ordinario.
- Creación individual y masiva de cuentas de usuario.
- Gestión de permisos de acceso a los vocabularios.
- Vocabularios públicos y privados.
- Recuperación de contraseñas mediante correo electrónico.
- Perfil personal para modificar el nombre completo, correo electrónico, idioma preferido y contraseña.
- Interfaz de usuario multilingüe y ampliable.

## API de consulta

VocLab incorpora dos interfaces de consulta: un subconjunto de la API JSKOS, disponible en `/api/jskos/`, y un subconjunto de la API Skosmos, disponible en `/api/skosmos/`.

Las interfaces ofrecen 36 operaciones: 11 JSKOS y 25 Skosmos. Permiten descubrir vocabularios, recuperar recursos, consultar etiquetas y relaciones, recorrer jerarquías y colecciones, realizar búsquedas y obtener índices alfabéticos, estadísticas y correspondencias.

La API proporciona acceso sin autenticación únicamente a los vocabularios públicos que han superado la validación. No permite crear, modificar ni eliminar vocabularios.

Las operaciones JSKOS devuelven JSON con las estructuras correspondientes a cada operación, incluidos recursos JSKOS y sugerencias OpenSearch. Las operaciones de datos RDF de Skosmos admiten JSON-LD, Turtle y RDF/XML; las demás operaciones tienen sus formatos JSON o JSON-LD definidos.

Cada instalación dispone de documentación interactiva en `/api/docs/`, donde pueden consultarse los parámetros y ejecutarse peticiones. Las rutas indicadas son relativas a la raíz de instalación de VocLab.

La documentación se muestra en el idioma seleccionado cuando existe la traducción correspondiente y utiliza el inglés como alternativa. Pueden añadirse traducciones mediante archivos `docs/api/openapi.{idioma}.json`; la versión principal en inglés se encuentra en `docs/api/openapi.json`.

[Consultar la documentación interactiva de la instalación de demostración](https://gicd4.atica.um.es/voclab/api/docs/).

## Modelo de datos y estándares

VocLab utiliza un modelo de datos tabular basado en [SKOS (Simple Knowledge Organization System)](https://www.w3.org/TR/skos-reference/), una recomendación del W3C para la representación de sistemas de organización del conocimiento.

El modelo de datos interno permite representar conceptos, esquemas de conceptos, colecciones, etiquetas léxicas multilingües, propiedades descriptivas, relaciones semánticas y correspondencias con vocabularios externos.

VocLab establece un puente entre la gestión de datos tabulares y las tecnologías de la Web Semántica, permitiendo trabajar con vocabularios controlados en un entorno familiar y generar conjuntos de datos RDF interoperables.

La importación RDF convierte los recursos SKOS seleccionados al modelo interno de VocLab. La columna opcional `otherProperties` conserva propiedades y clases adicionales, literales con idioma o tipo de dato y estructuras conectadas de nodos en blanco. Los espacios de nombres permiten utilizar formas abreviadas en la edición y visualización.

La selección de recursos y las transformaciones del modelo SKOS pueden producir omisiones o advertencias. Los informes de importación permiten revisar estas operaciones.

La sintaxis y los procedimientos de edición se describen en el [apartado de propiedades RDF adicionales del manual de usuario](docs/user-guide.es.md#otras-propiedades-rdf-otherproperties).

## Ámbitos de aplicación

VocLab puede utilizarse en diversos contextos docentes, científicos y profesionales:

- Elaboración y mantenimiento de tesauros y taxonomías.
- Diseño de vocabularios controlados y estructuras de clasificación.
- Organización de recursos terminológicos multilingües.
- Desarrollo de sistemas facetados de organización del conocimiento.
- Interoperabilidad semántica entre vocabularios.
- Preparación de conjuntos de datos SKOS para aplicaciones Linked Data.
- Elaboración de vocabularios para grafos de conocimiento.
- Análisis de estructuras conceptuales y relaciones semánticas.
- Enseñanza y aprendizaje de la organización del conocimiento y las tecnologías de la Web Semántica.

## Demostración en línea

La Universidad de Murcia dispone de una instalación de VocLab accesible en línea:

**[Acceder a VocLab](https://gicd4.atica.um.es/voclab)**

Los vocabularios públicos pueden consultarse y descargarse sin necesidad de iniciar sesión.

## Requisitos del sistema

Para una nueva instalación se recomienda el siguiente entorno:

| Componente | Requisito |
|---|---|
| Servidor web | Apache HTTP Server 2.4 |
| Entorno de ejecución | PHP 8.4 |
| Base de datos | MySQL 8.4 LTS |
| Extensiones PHP | PDO MySQL, XMLReader, DOM y mbstring |
| Acceso seguro | HTTPS |
| Servicio de correo | Postfix u otro agente de transferencia de correo compatible con sendmail |

La extensión PHP `intl` es opcional: permite utilizar ordenación lingüística y nombres de idiomas localizados en las operaciones que la aprovechan.

Todas las bibliotecas externas requeridas por la aplicación están incluidas en la distribución.

**No es necesario utilizar Composer, npm ni realizar una instalación adicional de las dependencias de la aplicación.**

## Instalación rápida

1. Descargar la última versión de VocLab o clonar este repositorio.
2. Copiar los archivos de la aplicación al servidor web, conservando la estructura de directorios y los archivos `.htaccess`.
3. Crear una base de datos MySQL y una cuenta de usuario específica para acceder a ella.
4. Copiar la plantilla de configuración:

   ```bash
   cp config/config.example.php config/config.php
   ```

5. Editar `config/config.php` para establecer los datos de conexión a la base de datos, la URL de la aplicación y los parámetros del correo electrónico.
6. Acceder a la URL de la aplicación mediante un navegador web.
7. Completar la configuración inicial de la cuenta de administrador.

VocLab inicializa automáticamente las tablas necesarias al establecer la conexión con una base de datos nueva y vacía.

Para obtener instrucciones detalladas, información sobre la configuración del sistema y recomendaciones de seguridad, consultar el [Manual de instalación y administración](docs/installation-admin.es.md).

## Documentación

La documentación está disponible en español e inglés.

| Documento | Español | English |
|---|---|---|
| Manual de usuario | [Manual de usuario](docs/user-guide.es.md) | [User Guide](docs/user-guide.en.md) |
| Instalación y administración | [Manual de instalación y administración](docs/installation-admin.es.md) | [Installation and Administration Manual](docs/installation-admin.en.md) |
| Referencia de la API | [OpenAPI en español](docs/api/openapi.es.json) | [OpenAPI in English](docs/api/openapi.json) |

El manual de usuario describe el modelo de datos de VocLab y los procedimientos de creación, edición, validación, consulta, visualización y exportación de vocabularios.

El manual de instalación y administración aborda los requisitos del sistema, la instalación, la configuración, la gestión de usuarios, la personalización, la seguridad y el mantenimiento de la aplicación.

## Vocabularios de ejemplo

La distribución incluye varios vocabularios de ejemplo que permiten explorar VocLab y comprobar sus funcionalidades de importación, edición, validación, visualización y exportación.

| Vocabulario | Formato | Archivo |
|---|---|---|
| Vocabulario de tipos de recursos de COAR | CSV | [coar.csv](docs/examples/coar.csv) |
| IPTC Media Topics | CSV | [iptc.csv](docs/examples/iptc.csv) |
| Tesauro de la UNESCO | CSV | [unesco-thesaurus.csv](docs/examples/unesco-thesaurus.csv) |
| Tesauro de la UNESCO | RDF/XML | [unesco.rdf](docs/examples/unesco.rdf) |
| Tesauro de economía STW, enriquecido con correspondencias externas | Turtle | [stw_enriched.ttl](docs/examples/stw_enriched.ttl) |

Consultar la [documentación de los vocabularios de ejemplo](docs/examples/README.md) para obtener información sobre sus fuentes originales, licencias y modificaciones realizadas.

Los vocabularios de ejemplo están sujetos a sus respectivas licencias, independientemente de la licencia del software VocLab.

## Tecnologías y dependencias

VocLab está desarrollado utilizando PHP, MySQL, HTML, CSS y JavaScript.

La distribución incluye las siguientes bibliotecas externas:

| Biblioteca | Finalidad |
|---|---|
| [Bootstrap](https://getbootstrap.com/) | Interfaz de usuario adaptable. |
| [Bootstrap Icons](https://icons.getbootstrap.com/) | Iconos de la interfaz. |
| [Tabulator](https://tabulator.info/) | Edición interactiva de datos tabulares. |
| [D3.js](https://d3js.org/) | Visualización de grafos y datos. |
| [PHPMailer](https://github.com/PHPMailer/PHPMailer) | Envío de correo electrónico. |
| [HARDf](https://github.com/pietercolpaert/hardf) | Procesamiento de datos RDF. |
| [Tabler Icons](https://tabler.io/icons) | Iconos SVG de las vistas de consulta, incorporados localmente. |
| [Swagger UI](https://github.com/swagger-api/swagger-ui) | Documentación interactiva de la API a partir de OpenAPI. |

La versión de HARDf incluida en la distribución incorpora modificaciones y un analizador RDF/XML desarrollado específicamente para VocLab.

Las bibliotecas externas conservan sus licencias originales. Puede consultarse información adicional en el archivo [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).

## Autor

**Juan-Antonio Pastor-Sánchez**

Universidad de Murcia, España.

ORCID: [0000-0002-1677-1059](https://orcid.org/0000-0002-1677-1059)

Sus ámbitos de investigación y docencia incluyen la organización
del conocimiento, la recuperación de información, los vocabularios
controlados, las tecnologías de la Web Semántica, Linked Data
y los grafos de conocimiento.

## Citación

Si se utiliza VocLab en actividades de investigación, docencia o desarrollo de software, se recomienda citar la versión específica utilizada.

Los metadatos para la citación del software están disponibles en el archivo [CITATION.cff](CITATION.cff).

Cuando esté disponible, debe incluirse el DOI asociado a la versión correspondiente.

## Uso responsable de la inteligencia artificial

El desarrollo de VocLab ha contado con la asistencia de herramientas de inteligencia artificial generativa como apoyo en el diseño, la programación, la revisión del código, la resolución de problemas técnicos y la elaboración de documentación.

El diseño conceptual, las decisiones sobre la arquitectura y las funcionalidades, así como la revisión, adaptación, integración y validación del código, se realizan bajo supervisión humana.

La utilización de estas herramientas responde a un compromiso con el uso responsable, crítico y transparente de la inteligencia artificial en el desarrollo de software, manteniendo la responsabilidad humana sobre la calidad, el funcionamiento y la evolución del proyecto.

## Licencia

VocLab se distribuye bajo la [licencia MIT](LICENSE).

Las bibliotecas externas y los vocabularios de ejemplo están sujetos a sus respectivas licencias.

## Sugerencias y contribuciones

Se agradece la comunicación de errores, las sugerencias de mejora y las contribuciones al desarrollo de VocLab.

Utilizar la sección **Issues** del repositorio de GitHub para informar de problemas, proponer mejoras o plantear nuevas funcionalidades.
