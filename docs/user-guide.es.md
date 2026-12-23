[English](user-guide.en.md) | **Español**

[Inicio](../README.es.md) | **Manual de usuario** | [Instalación y administración](installation-admin.es.md)

# VocLab: Manual de usuario

**Versión de VocLab:** 1.2.0
**Fecha:** Diciembre de 2026  

## Índice

- [1. Introducción](#1-introducción)
- [2. Acceso a VocLab](#2-acceso-a-voclab)
- [3. Página principal y navegación](#3-página-principal-y-navegación)
- [4. Creación de vocabularios](#4-creación-de-vocabularios)
- [5. Estructura y organización de los datos](#5-estructura-y-organización-de-los-datos)
- [6. Gestión de conceptos y etiquetas](#6-gestión-de-conceptos-y-etiquetas)
- [7. Relaciones semánticas](#7-relaciones-semánticas)
- [8. Esquemas de conceptos y colecciones](#8-esquemas-de-conceptos-y-colecciones)
- [9. Correspondencias con otros vocabularios](#9-correspondencias-con-otros-vocabularios)
- [10. Edición de vocabularios](#10-edición-de-vocabularios)
- [11. Validación y corrección de errores](#11-validación-y-corrección-de-errores)
- [12. Consulta y visualización de vocabularios](#12-consulta-y-visualización-de-vocabularios)
- [13. Estadísticas e indicadores](#13-estadísticas-e-indicadores)
- [14. Exportación de vocabularios](#14-exportación-de-vocabularios)
- [15. Eliminación de vocabularios](#15-eliminación-de-vocabularios)
- [16. Gestión de permisos y colaboradores](#16-gestión-de-permisos-y-colaboradores)
- [17. Problemas frecuentes](#17-problemas-frecuentes)
- [Anexo A. Referencia rápida de campos](#anexo-a-referencia-rápida-de-campos)
- [Anexo B. Referencia de propiedades SKOS](#anexo-b-referencia-de-propiedades-skos)
- [Anexo C. Recomendaciones para elaborar vocabularios](#anexo-c-recomendaciones-para-elaborar-vocabularios)


## 1. Introducción

VocLab es una aplicación web diseñada para facilitar la creación, edición, validación, consulta y exportación de vocabularios controlados. Permite representar vocabularios siguiendo los principios de SKOS (*Simple Knowledge Organization System*), un modelo de datos del W3C utilizado para describir sistemas de organización del conocimiento, como tesauros, taxonomías y listas de conceptos.

VocLab utiliza una estructura tabular para almacenar la información de los vocabularios. Cada fila representa un recurso, mientras que las columnas permiten indicar sus etiquetas, definiciones, notas y relaciones semánticas.

La aplicación proporciona herramientas para:

- Crear vocabularios a partir de archivos tabulares (CSV o TSV) y RDF (Turtle, N-Triples y RDF/XML).
- Editar sus contenidos mediante un editor tabular.
- Organizar los conceptos mediante relaciones jerárquicas y asociativas.
- Incorporar etiquetas en diferentes idiomas.
- Documentar los conceptos mediante definiciones y notas.
- Comprobar la validez y coherencia del vocabulario.
- Explorar los conceptos mediante diferentes visualizaciones.
- Consultar estadísticas del vocabulario.
- Exportar los resultados en formatos tabulares y RDF.

VocLab está orientada al trabajo con vocabularios estructurados, no a la edición gráfica directa de sus jerarquías. Las relaciones se definen mediante los identificadores de los recursos y posteriormente pueden explorarse visualmente.

### Conceptos básicos

Antes de utilizar VocLab conviene conocer algunos conceptos relacionados con la organización del conocimiento.

| Concepto | Descripción |
|---|---|
| Vocabulario controlado | Conjunto organizado de conceptos utilizados para representar de manera consistente un dominio de conocimiento. |
| Concepto | Unidad de conocimiento representada mediante un identificador y descrita mediante etiquetas, anotaciones y relaciones. |
| Etiqueta preferente | Denominación principal utilizada para identificar un concepto en un idioma determinado. |
| Etiqueta alternativa | Denominación equivalente que puede utilizarse para localizar un concepto, aunque no sea su forma preferente. |
| Etiqueta oculta | Variante de una denominación que facilita el acceso al concepto y que generalmente no se muestra de forma explícita al usuario. |
| Relación jerárquica | Relación entre conceptos que permite representar estructuras de mayor o menor especificidad. |
| Relación asociativa | Relación entre conceptos vinculados semánticamente que no tienen una relación en la misma línea jerárquica. |
| Esquema de conceptos | Conjunto organizado de conceptos que constituye un sistema de organización del conocimiento. |
| Colección | Agrupación de recursos utilizada para reunir conceptos u otras colecciones según un criterio determinado, sin establecer necesariamente una relación jerárquica entre ellos. |

### Permisos de usuario

VocLab distingue entre administradores (rol `admin`)  y usuarios ordinarios (rol `user`).

Los usuarios con rol `user` pueden crear vocabularios y gestionar los que tienen asignados. Esto incluye visualizarlo y editar el contenido, revisar la validación, cambiar la visibilidad, importar vocabularios, exportar los vocabularios válidos y eliminarlos.

Los administradores, con rol `admin`, pueden gestionar todos los vocabularios y las cuentas de usuario.

## 2. Acceso a VocLab

Para acceder a VocLab, abrir la correspondiente dirección web en el navegador. Para crear o modificar vocabularios es necesario autenticarse pulsando en el icono de autenticación (en la parte superior derecha de la página de inicio).

En el formulario **Iniciar sesión**, introducir el nombre de usuario (o la dirección de correo electrónico con la que se registró) y la contraseña de la cuenta. Después, pulsar **Entrar**. Si las credenciales son correctas, VocLab muestra la página principal con los vocabularios disponibles. Si no son correctas, aparece un mensaje de error y se puede intentar nuevamente.

Cuando se intenta acceder directamente a una página que requiere autenticación, VocLab muestra el formulario de inicio de sesión. Una vez autenticado, el usuario regresa a la página solicitada inicialmente, siempre que disponga de los permisos necesarios para acceder a ella.

Si se ha olvidado la contraseña, seleccionar **¿Has olvidado tu contraseña?** en el formulario de inicio de sesión. El procedimiento es el siguiente:

1. Introducir la dirección de correo electrónico asociada a la cuenta.
2. Enviar la solicitud de recuperación.
3. Consultar el correo electrónico.
4. Abrir el enlace de recuperación recibido.
5. Introducir y confirmar una nueva contraseña.
6. Guardar la nueva contraseña.

El enlace tiene una validez de **30 minutos** y solo puede utilizarse una vez. Si caduca, será necesario solicitar otro. Por motivos de seguridad, VocLab no indica si la dirección introducida corresponde a una cuenta existente. Además, limita las solicitudes repetidas para una misma cuenta durante un intervalo de 60 segundos, mientras se conserve el registro de la solicitud reciente.

VocLab dispone de una interfaz multilingüe. El usuario puede seleccionar el idioma desde el selector disponible en la interfaz. Los idiomas se muestran mediante sus nombres originales (Español, English). La distribución inicial incluye español e inglés.

El idioma seleccionado se mantiene durante la sesión. Cuando no existe una selección explícita, VocLab utiliza el idioma preferido configurado para la cuenta o el idioma predeterminado de la aplicación.

**El idioma de la interfaz es independiente de los idiomas utilizados en los vocabularios.**: Por ejemplo, se puede utilizar VocLab en español y trabajar con un vocabulario que contenga etiquetas en español, inglés y francés.

Para finalizar la sesión, pulsar sobre el icono situado en la parte superior derecha. Esta operación termina la sesión y devuelve al usuario a la página de inicio de sesión. Se recomienda cerrar la sesión cuando se utiliza un equipo compartido.

### Mi perfil

Después de iniciar sesión, pulsar sobre el nombre del usuario en la cabecera para abrir Mi perfil.

El formulario permite modificar:

- **Nombre completo:** nombre que aparece en la interfaz. No cambia el nombre de usuario utilizado para iniciar sesión.
- **Correo electrónico:** debe tener un formato válido y no estar utilizado por otra cuenta.
- **Idioma preferido:** se guarda en la cuenta y se aplica a la interfaz al guardar.
- **Contraseña:** introducir la contraseña actual y escribir la nueva en los dos campos de confirmación.

Para cambiar el correo electrónico también es necesario introducir la contraseña actual.

Si no se desea cambiar la contraseña, dejar vacíos los dos campos de nueva contraseña. Pulsar Guardar cambios para aplicar las modificaciones o Cancelar para salir sin guardarlas.

Cuando se cambia el correo electrónico o la contraseña, VocLab invalida las otras sesiones de la cuenta y los enlaces de recuperación pendientes. La sesión desde la que se realiza el cambio permanece abierta.

El perfil personal no permite modificar el nombre de usuario ni el rol. Estas operaciones corresponden a la administración de usuarios.

## 3. Página principal y navegación

La página principal de VocLab permite consultar y gestionar los vocabularios. Los listados disponibles dependen del perfil de acceso del usuario.

- **Visitantes sin autenticar**: Pueden consultar el catálogo de vocabularios públicos que han superado la validación.
- **Administradores**: Disponen de dos listados independientes, uno de vocabularios públicos y otro de vocabularios privados.
- **Usuarios autenticados**: Disponen de un listado de vocabularios públicos de otros usuarios y otro denominado **Mis vocabularios**, que incluye tanto los vocabularios propios como aquellos en los que participan como colaboradores.

Los campos mostrados en cada listado son los siguientes:

| Campo | Catálogo público | Administrador | Mis vocabularios |
|---|---|---|---|
| ID | | Sí | Sí |
| Alias | | Sí | Sí |
| Título | Sí | Sí | Sí |
| Descripción | Sí | Sí | Sí |
| Usuario creador | | Sí | |
| Idiomas | Sí | Sí | Sí |
| Fecha de creación | | Sí | Sí |
| Acciones | | Sí | Sí |

Los vocabularios se presentan inicialmente ordenados por su título. Pulsando sobre el título se accede a la consulta del vocabulario.

**Búsqueda y ordenación de vocabularios**

Cada listado dispone de un campo de búsqueda que permite filtrar sus contenidos:

- En el catálogo público se busca por título o descripción.
- En los listados del administrador se busca por alias, título, descripción o usuario creador.
- En **Mis vocabularios** se busca por alias, título o descripción.

El filtrado se realiza conforme se escribe, sin distinguir entre mayúsculas y minúsculas ni tener en cuenta las tildes. Cada listado muestra el número de vocabularios que coinciden con la búsqueda respecto al total disponible.

Los listados de gestión permiten ordenar los vocabularios por cualquiera de sus columnas de datos. Para cambiar el criterio o el sentido de la ordenación, pulsar sobre el botón correspondiente en la cabecera de la columna.

VocLab utiliza estados para indicar el resultado de la validación.

- **`válido`**: El vocabulario ha superado las comprobaciones de validación. Puede consultarse mediante las diferentes visualizaciones y exportarse.
- **`pendiente`**: El vocabulario presenta incidencias o todavía no dispone de una validación satisfactoria. Puede revisarse y editarse para corregir los problemas detectados.
- **`no válido`**: Estado contemplado por la aplicación para identificar contenidos que no superan la validación. En los procedimientos habituales de creación y edición, los vocabularios con errores se conservan como pendientes de revisión.

### Visibilidad de los vocabularios

Los vocabularios pueden ser públicos o privados.

- **`Público`**: Puede consultarse sin iniciar sesión, siempre que tenga el estado `válido`.
- **`Privado`**: Solo puede consultarse mediante los permisos correspondientes. 

Un vocabulario marcado como público no estará disponible para visitantes si todavía no ha superado la validación.

### Operaciones disponibles

Pulsar sobre el **título del vocabulario** para abrirlo. La columna **Acciones** contiene las operaciones de gestión disponibles según los permisos del usuario:

- **Editar:** permite modificar los metadatos o el contenido.
- **Permisos:** permite gestionar los colaboradores autorizados.
- **Eliminar:** permite suprimir el vocabulario, previa confirmación.

Los vocabularios pendientes de validación deben revisarse desde la edición para corregir sus errores antes de poder consultarse y exportarse.

## 4. Creación de vocabularios

### Preparación de un vocabulario

En VocLab se puede crear un vocabulario desde cero o importar uno existente. Para importarlo, se puede utilizar un archivo tabular con la estructura de VocLab (CSV, TSV, TXT o TBL) o un vocabulario SKOS en Turtle, N-Triples o RDF/XML.

1. Iniciar sesión y pulsar **Nuevo vocabulario**.
2. Introducir los metadatos del vocabulario.
3. Dejar vacío el campo **Fichero fuente** para crear un vocabulario desde cero. Para importar un vocabulario existente, seleccionar el archivo correspondiente.
4. Establecer la visibilidad y pulsar **Guardar**.

Si se deja vacío el campo **Fichero fuente**, VocLab crea un esquema de conceptos sin conceptos ni colecciones. El título se incorpora como etiqueta preferente y, si se ha introducido una descripción, esta se incorpora como definición del esquema. Ambos valores se registran en el primer idioma de la lista de idiomas disponibles. Después de guardar, abrir el editor tabular para añadir los primeros recursos.

El formulario de creación solicita los siguientes metadatos para el vocabulario.

- **Alias**: Identificador obligatorio y único del vocabulario dentro de la instalación de VocLab. Puede contener hasta 64 caracteres: letras del alfabeto latino sin caracteres acentuados, números, guiones (`-`) y guiones bajos (`_`). Se almacena en minúsculas. Ejemplo: `videojuegos-2026`. Se utiliza para generar las URLs de consulta, gestión y exportación del vocabulario. El alias es independiente del prefijo y de la URI base del vocabulario.

- **Título**: Nombre que identifica el vocabulario. Debe ser suficientemente descriptivo para reconocer su contenido. Ejemplo: ```Vocabulario de géneros de videojuegos```.

- **Descripción**: Texto que explica la finalidad y el alcance del vocabulario. Ejemplo: ```Vocabulario controlado para representar géneros de videojuegos atendiendo a sus mecánicas de juego y características narrativas.```

- **URI base**: Dirección utilizada como base para construir los identificadores de los recursos. Ejemplo: ```https://ejemplo.org/vocabularios/videojuegos/```. A partir de esta dirección y del código de un recurso, VocLab puede construir su URI, como por ejemplo: ```https://ejemplo.org/vocabularios/videojuegos/VG001```. La URI base debe tener un formato de URL válido. Conviene elegir una URI base estable, ya que forma parte de la identificación de los recursos cuando el vocabulario se exporta como RDF.

- **Prefijo**: Abreviatura obligatoria del vocabulario. Ejemplo: `vg`. Debe comenzar por una letra y contener únicamente letras del alfabeto latino sin acentos, números, guiones o guiones bajos. Se escribe sin los dos puntos finales. No puede asociarse un prefijo estándar, como `rdf` o `skos`, a un espacio de nombres diferente del que le corresponde.

- **Idiomas disponibles**: Lista de códigos de idioma utilizados en el vocabulario, separados por comas. Ejemplo: ```es,en,fr```. Estos idiomas se utilizarán para comprobar las etiquetas y los demás campos lingüísticos. El listado debe incluir todos los idiomas realmente presentes en las etiquetas definidas en el archivo.

### El proceso de importación

Durante el proceso de importación es posible que se detecten errores en la estructura o etiquetado del vocabulario. Estos errores pueden consultarse y solucionarse editando directamente los datos desde Voclab. Hasta que el vocabulario no esté libre de errores no se podrá visualizar.

Voclab realiza las siguientes comprobaciones:

| Tipo de comprobación | Ejemplos |
|---|---|
| **Estructura** | Cabecera, número de columnas y tipos de recurso. |
| **Identificación** | Códigos presentes y únicos. |
| **Etiquetas e idiomas** | Presencia de una etiqueta preferente válida, idiomas configurados y una preferente como máximo por idioma y recurso. |
| **Relaciones** | Existencia y tipo de los recursos referenciados, ausencia de ciclos y coherencia entre las relaciones jerárquicas y asociativas. |

Al importar RDF, VocLab convierte los recursos SKOS seleccionados a su estructura tabular. Las propiedades adicionales, las clases RDF adicionales y las estructuras de nodos en blanco conectadas con esas propiedades se conservan en la columna `otherProperties`. También se recuperan los espacios de nombres declarados en el documento. La selección de recursos y las transformaciones realizadas pueden producir advertencias; conviene consultar siempre el informe de importación.

Después de importar un archivo RDF, el usuario propietario del vocabulario puede consultar el **Informe de importación** disponible en la página de visualización. El informe muestra el nombre y formato del archivo, la fecha, el resultado de la validación, las estadísticas y las advertencias. Se puede descargar como TXT.

Las advertencias permiten detectar elementos omitidos o transformados durante la conversión.  VocLab conserva el informe de la última importación RDF. Las modificaciones en el editor tabular mantienen ese informe como registro de la conversión original. Si se sustituye la fuente por otra fuente RDF, se guarda el nuevo informe. Si se sustituye por un archivo tabular, se elimina el informe anterior.


## 5. Estructura y organización de los datos

VocLab utiliza un modelo tabular en el que cada fila representa un concepto, una colección o un esquema de conceptos. La primera fila del archivo contiene los nombres de las columnas.

El formato conserva las **dieciséis columnas originales**, en el orden indicado, y admite una columna final opcional denominada `otherProperties`. Los archivos anteriores de dieciséis columnas siguen siendo compatibles. Cuando se incorpora la columna adicional, el archivo contiene diecisiete columnas. Deben conservarse también las columnas cuyas celdas estén vacías.

| Columna | Contenido |
|---|---|
| `resource_type` | Tipo de recurso. |
| `code` | Identificador local del recurso. |
| `prefLabel` | Etiquetas preferentes. |
| `altLabel` | Etiquetas alternativas. |
| `hiddenLabel` | Etiquetas ocultas. |
| `notation` | Notaciones o códigos adicionales. |
| `definition` | Definiciones. |
| `scopeNote` | Notas de alcance. |
| `broader` | Códigos de los conceptos superiores. |
| `related` | Códigos de los conceptos asociados. |
| `memberOf` | Códigos de las colecciones a las que pertenece el recurso. |
| `exactMatch` | URI de conceptos externos con los que existe una correspondencia exacta. |
| `closeMatch` | URI de conceptos externos con los que existe una correspondencia aproximada. |
| `broadMatch` | URI de conceptos externos más generales. |
| `narrowMatch` | URI de conceptos externos más específicos. |
| `relatedMatch` | URI de conceptos externos con los que existe una relación asociativa. |
| `otherProperties` | Propiedades RDF adicionales; columna final opcional. |

La columna `resource_type` admite estos valores:

| Valor | Significado | Clase SKOS |
|---|---|---|
| `concept` | Concepto del vocabulario. | `skos:Concept` |
| `collection` | Colección de recursos. | `skos:Collection` |
| `conceptscheme` | Esquema de conceptos. | `skos:ConceptScheme` |

Escribir los valores de `resource_type` exactamente como aparecen en la tabla. Para consultar el significado de las cinco columnas de mapeado, véase el apartado [9. Correspondencias con otros vocabularios](#9-correspondencias-con-otros-vocabularios).

### Identificación de recursos

La columna `code` contiene el identificador local de cada recurso. Los códigos deben ser únicos dentro del vocabulario. VocLab utiliza estos identificadores para construir las URI de los recursos y establecer las relaciones internas.

Por ejemplo, con la URI base `https://ejemplo.org/coar/` y el código `c_6501`, la URI del concepto será `https://ejemplo.org/coar/c_6501`.

### Campos multivaluados

En los archivos tabulares, los valores múltiples de una misma celda se separan mediante el carácter `|`.

```text
c_8712|c_6214|c_4567
```

El mismo separador se utiliza en los campos lingüísticos:

```text
Acción@es|Action@en
```

Para incluir una barra vertical dentro del contenido de un valor, sin interpretarla como separador, se utiliza `\|`. Una barra invertida literal se representa mediante `\\`.

Por ejemplo, esta celda contiene dos valores:

```text
Información \| Documentación@es|Information Science@en
```

En el editor tabular se presentan como dos líneas:

```text
Información | Documentación@es
Information Science@en
```

En el grid se escribe la barra vertical normal dentro del contenido y se utiliza una línea por valor. VocLab aplica los escapes de almacenamiento automáticamente al guardar y los retira al mostrar el contenido.

La columna `otherProperties` reconoce además las comillas de los literales RDF. Por ejemplo, la barra de `"Información | Documentación"@es` forma parte del literal y no separa propiedades. Los escapes propios de Turtle, como `\"` para una comilla dentro del literal o `\n` para un salto de línea, conservan su significado RDF.

En un archivo CSV, las comas delimitan las columnas y las comillas internas de una celda entrecomillada se representan duplicándolas. Este entrecomillado CSV es independiente de los escapes de los valores multivaluados y de la sintaxis RDF. Para editar propiedades complejas, resulta más sencillo utilizar el grid.

### Campos con información lingüística

La sintaxis `valor@idioma` permite indicar el idioma de un valor. Por ejemplo, `artículo@es`. Si hay varios valores, se separan mediante `|`:

```text
artículo@es|journal article@en
```

Esta sintaxis se utiliza en `prefLabel`, `altLabel`, `hiddenLabel`, `definition` y `scopeNote`. VocLab también admite esta sintaxis en `notation`. En los campos lingüísticos obligatorios debe especificarse un idioma declarado entre los disponibles para el vocabulario.

### Otras propiedades RDF: `otherProperties`

La columna opcional `otherProperties` permite incorporar propiedades RDF adicionales a conceptos, colecciones y esquemas de conceptos. Se sitúa después de `relatedMatch`. El editor tabular la añade automáticamente al abrir vocabularios que todavía no la incluyen.

Cada entrada comienza por una propiedad y su objeto, utilizando sintaxis Turtle. En el grid se escribe una entrada por línea. Por ejemplo:

```turtle
dc:title "Ejemplo"@es
ex:numero "1"^^xsd:nonNegativeInteger
owl:sameAs ex:CON002
rdf:type schema:DefinedTerm
```

Para estos ejemplos, `ex` debe ser el prefijo propio del vocabulario y `dc` y `schema` deben estar configurados en sus espacios de nombres. Los prefijos estándar `rdf`, `rdfs`, `skos`, `owl` y `xsd` están disponibles automáticamente.

#### Propiedades y tipos de objeto

La propiedad se expresa mediante una URI completa entre `<…>` o un nombre abreviado con prefijo. Por ejemplo, `dc:title` representa la propiedad `http://purl.org/dc/elements/1.1/title` cuando `dc` está asociado a ese espacio de nombres.

Los objetos pueden ser:

- **Literales sin idioma**: `dc:title "Ejemplo"`.
- **Literales con idioma**: `dc:title "Ejemplo"@es`.
- **Literales con tipo de dato**: `ex:numero "1"^^xsd:nonNegativeInteger`.
- **Recursos con URI completa**: `owl:sameAs <https://ejemplo.org/recurso>`.
- **Recursos con prefijo**: `owl:sameAs ex:CON002`.
- **Nodos en blanco**, con o sin propiedades anidadas.

Los valores numéricos y booleanos también admiten las abreviaturas previstas por Turtle. Las clases adicionales pueden expresarse mediante `rdf:type`, como en `rdf:type schema:DefinedTerm`.

No se añade un punto final a la entrada. Cuando hay varias entradas en una celda, su orden se conserva. No se agrupan ni se ordenan automáticamente por el nombre de la propiedad.

#### Nodos en blanco y propiedades anidadas

Un nodo en blanco representa un recurso que no dispone de una URI propia. Puede describirse mediante corchetes:

```turtle
ex:detalle [ ex:nota "Ejemplo"@es ; ex:numero "1"^^xsd:nonNegativeInteger ]
```

Toda esta expresión debe ocupar una sola línea del editor. Dentro de los corchetes, el punto y coma separa propiedades del mismo nodo.

Dos expresiones independientes `[]` representan nodos distintos. Para compartir un nodo entre varias entradas o recursos, se utiliza un identificador explícito, como `_:comun`.

Una entrada puede incluir la referencia al nodo y sus declaraciones, separadas por puntos intermedios:

```turtle
ex:detalle _:comun . _:comun ex:nota "Prueba"@es
```

Otra entrada del mismo vocabulario puede referirse a él:

```turtle
ex:detalle _:comun
```

También se admiten estructuras con ciclos:

```turtle
ex:detalle _:comun . _:comun ex:siguiente _:otro . _:otro ex:siguiente _:comun
```

Los identificadores explícitos se comparten dentro del vocabulario. Sus nombres internos pueden cambiar durante la importación o exportación; lo que se conserva es la identidad relativa de los nodos y sus conexiones.

#### Edición y validación

Las propiedades se editan desde la columna `otherProperties`, utilizando una línea por entrada. Para modificar sus prefijos, se utiliza la sección **Espacios de nombres** de la pestaña **Metadatos**.

Si una entrada tiene sintaxis RDF incorrecta o utiliza un prefijo desconocido, el contenido se guarda, pero el vocabulario queda pendiente de revisión. No podrá visualizarse ni exportarse hasta corregir los errores. El mensaje de validación identifica el recurso y la entrada afectada.

Eliminar un prefijo utilizado por las propiedades también puede dejar el vocabulario pendiente. Para corregirlo, puede restaurarse el espacio de nombres, cambiar el prefijo utilizado o escribir la URI completa.

La validación comprueba la sintaxis RDF y la resolución de prefijos. No realiza razonamiento OWL ni comprueba las condiciones de dominio, rango o todos los valores posibles de cada tipo de dato.

#### Visualización e intercambio

La ficha muestra estas entradas al final, en la sección **Otras propiedades**, mediante una tabla de propiedad y valor. Las URI aparecen abreviadas cuando existe un prefijo aplicable, pero los enlaces mantienen como destino la URI completa. Los idiomas y tipos de datos se muestran junto a los literales.

Los nodos en blanco con propiedades se presentan mediante tablas anidadas. Si el recorrido encuentra un ciclo, se muestra una referencia al nodo en lugar de repetir indefinidamente su descripción.

Al importar RDF, las propiedades adicionales de los recursos seleccionados y sus estructuras de nodos en blanco se incorporan a esta columna. Los nombres se abrevian utilizando los espacios de nombres disponibles; si no existe un prefijo aplicable, se conserva la URI completa.

La exportación Turtle y RDF/XML conserva los términos RDF, sus idiomas, tipos de datos y conexiones entre nodos. Las clases adicionales también se conservan.

Los archivos CSV y TBL contienen la columna, pero no transportan la configuración de espacios de nombres del vocabulario. Si utilizan prefijos adicionales, será necesario configurarlos en el vocabulario de destino. Las URI completas entre `<…>` evitan esa dependencia.

Las listas RDF de colecciones ordenadas pueden conservarse mediante `skos:memberList` en `otherProperties`. Su contenido es independiente de la edición de pertenencia mediante `memberOf`: modificar esta última columna no actualiza automáticamente una lista RDF almacenada como propiedad adicional.


## 6. Gestión de conceptos y etiquetas

### Creación de conceptos

Para incorporar un concepto al vocabulario, debe añadirse una fila con el valor `concept` en la columna `resource_type`. Este tipo de recurso se corresponde con la clase ` skos:Concept`.

Por ejemplo:

| resource_type | code | prefLabel |...|
|---|---|---|---|
| concept | c_6501 | artículo@es |

Las demás columnas pueden dejarse vacías inicialmente cuando no resulte necesario incorporar información. Los conceptos pueden añadirse al archivo de origen antes de cargarlo o directamente desde el editor tabular de VocLab.

La columna `prefLabel` contiene las denominaciones principales del recurso. En SKOS corresponde a la propiedad `skos:prefLabel`.

Un concepto puede disponer de etiquetas preferentes en varios idiomas:

```text
journal article@en|artículo@es|articolo in rivista@it|article@fr
```

VocLab comprueba que no existan dos etiquetas preferentes con el mismo idioma dentro de un recurso. También exige que el recurso disponga de una etiqueta preferente válida en al menos uno de los idiomas definidos para el vocabulario.

Etiquetas alternativas

La columna `altLabel` contiene denominaciones alternativas. En SKOS corresponde con la propiedad `skos:altLabel`. Por ejemplo:

```text
article@en|journal articles@en|paper@en
```

Las etiquetas alternativas permiten incorporar sinónimos, variantes terminológicas y otras formas de denominación que facilitan la recuperación de los conceptos. No sustituyen a las etiquetas preferentes.

### Etiquetas ocultas

La columna `hiddenLabel` permite incorporar términos que pueden resultar útiles para la búsqueda, aunque normalmente no deban mostrarse como denominaciones del concepto. En SKOS corresponde a la propiedad `skos:hiddenLabel`. 

Pueden utilizarse para registrar variantes ortográficas, errores frecuentes u otras formas de acceso. Por ejemplo:

```text
articulo cientifico@es
```

Conviene utilizarlas de manera selectiva, evitando incorporar términos que puedan introducir ambigüedad innecesaria.

### Notaciones

La columna `notation` permite registrar códigos o notaciones adicionales asociados a los recursos. En SKOS se corresponde a la propiedad `skos:notation`. Por ejemplo:

```text
GEN-001
```

Las notaciones resultan útiles cuando el vocabulario emplea códigos clasificatorios, abreviaturas normalizadas o identificadores propios de un sistema. No deben confundirse con `code`, que VocLab utiliza como identificador local para establecer las relaciones internas.

### Definiciones

La columna `definition` contiene una explicación del significado del recurso. En SKOS corresponde a `skos:definition`. Ejemplo:

```text
Publicación académica que presenta resultados de una investigación o sintetiza el conocimiento sobre un tema.@es
```

Una definición debe expresar con claridad las características que permiten reconocer y distinguir el concepto. Puede incorporarse en varios idiomas utilizando el separador `|`.

### Notas de alcance

La columna `scopeNote` permite delimitar el uso de un concepto dentro del vocabulario. En SKOS corresponde a `skos:scopeNote`. Por ejemplo: 

```text
Utilizar para trabajos de investigación publicados en revistas académicas.@es
```

Las notas de alcance son especialmente útiles cuando existen conceptos próximos o pueden surgir dudas de clasificación.

## 7. Relaciones semánticas

### Relaciones jerárquicas

Las relaciones jerárquicas permiten organizar los conceptos según su nivel de generalidad o especificidad.

VocLab utiliza la columna `broader` para indicar los conceptos superiores.

Por ejemplo:

|resource_type| code | prefLabel |...| broader |...|
|---|---|---|---|---|---|
|concept| c_2659 | publicación periódica@es |...|
|concept| c_0640 | revista@es |...| c_2659 |
|concept| c_2fe3 | periódico@es |...| c_2659 |

En este ejemplo:

- `c_2659` representa el concepto general.
- `c_0640` y `c_2fe3` representan conceptos más específicos.

La columna `broader` indica el identificador del concepto superior, no su etiqueta. La aplicación reconstruye la relación inversa para representar los conceptos subordinados. Estas relaciones se corresponden con las propiedades SKOS `skos:broader` y `skos:narrower`.

### Jerarquías con varios niveles

Las relaciones pueden encadenarse para representar jerarquías de varios niveles.

Por ejemplo:

```text id="0jh0md"
publicación periódica
    │
    └── periódico
            │
            └── artículo de periódico
```

Cada concepto debe indicar en `broader` el código de su concepto superior inmediato.

### Relaciones jerárquicas múltiples

VocLab admite que un concepto tenga más de un concepto superior. En este caso, los identificadores se separan mediante `|`. Por ejemplo:

```text
c_18cf|c_1278
```

Esta posibilidad debe utilizarse cuando la estructura conceptual justifique una clasificación múltiple. No debe emplearse para representar simples relaciones de proximidad temática.

### Relaciones asociativas

La columna `related` permite establecer relaciones entre conceptos vinculados semánticamente. En SKOS corresponde a `skos:related`. Si ambos conceptos pertenecen a ramas distintas y existe una relación temática relevante, puede establecerse una relación asociativa. En la columna `related` se introduce el código del otro concepto. Ejemplo:

|resource_type| code | prefLabel |...| related |...|
|---|---|---|---|---|---|
|concept| c_ddb1 | conjunto de datos@es |...| c_ab20 |
|concept| c_ab20 | plan de gestión de datos@es |...| c_ddb1 |

**VocLab no permite establecer relaciones asociativas entre conceptos que pertenecen a una misma trayectoria jerárquica.**

Esta comprobación evita utilizar `related` para representar relaciones entre conceptos que ya están conectados mediante una cadena de relaciones jerárquicas.

### Comprobación de relaciones

Durante la validación, VocLab comprueba que los identificadores utilizados en `broader`, `related` y `memberOf` hagan referencia a recursos existentes.

También detecta determinadas inconsistencias, como:

- Referencias a códigos inexistentes.
- Ciclos en las relaciones jerárquicas.
- Relaciones asociativas entre conceptos situados en una misma trayectoria jerárquica.
- Referencias incorrectas a colecciones.
- Ciclos en las relaciones entre colecciones.

Por ejemplo, no se permite construir una jerarquía circular:

```text id="b7a69l"
c_2659 → c_0640 → c_0812 → c_2659
```

Este tipo de estructura produce un error de validación.

## 8. Esquemas de conceptos y colecciones

### 8.1. Esquema de conceptos

Cada vocabulario tiene un esquema de conceptos, identificado en RDF mediante la clase `skos:ConceptScheme`. Su URI es la **URI base definida en los metadatos del vocabulario**.

Opcionalmente, puede incorporarse una fila de tipo `conceptscheme` para describir sus etiquetas, notas y otras propiedades:

| resource_type | code | prefLabel |
|---|---|---|
| conceptscheme | cs_coar | Vocabulario controlado para tipos de recursos@es |

Se admite como máximo una fila explícita de este tipo por vocabulario.

El código de esa fila identifica el elemento dentro de la tabla, pero **no se añade a la URI base para formar la URI del esquema**. Por ejemplo, si la URI base es `https://ejemplo.org/tesauro/`, esa será también la URI del esquema, con independencia del código utilizado en la fila.

Aunque no exista una fila `conceptscheme`, VocLab representa el esquema utilizando los metadatos generales del vocabulario. La ficha de consulta utiliza el título y la descripción como información alternativa cuando faltan las etiquetas o la definición correspondientes.

Al abrir un vocabulario sin seleccionar un recurso, se muestra la ficha del esquema, con sus propiedades disponibles y sus conceptos superiores.

### 8.2. Conceptos superiores

Los conceptos sin valores en la columna `broader` se consideran conceptos raíz o de nivel superior.

| code | prefLabel | broader |
|---|---|---|
| c_ddb1 | conjunto de datos@es | |
| c_5ce6 | software@es | |

Estos conceptos aparecen como puntos de entrada en la jerarquía y en la ficha del esquema. Durante la exportación RDF, VocLab genera las relaciones `skos:topConceptOf` y `skos:hasTopConcept`.

### 8.3. Colecciones

Las colecciones permiten agrupar recursos sin establecer necesariamente una jerarquía conceptual.

Se representan mediante el tipo:

```text
collection
```

En SKOS corresponde a `skos:Collection`. Por ejemplo:

| resource_type | code | prefLabel | ...|
|---|---|---|---|
| collection | col_001 | documentos científicos@es |

Las colecciones pueden utilizarse para organizar conjuntos de conceptos de acuerdo con criterios de agrupación específicos.

La columna `memberOf` indica a qué colección pertenece un recurso. En SKOS se corresponde con la propiedad `skos:member`. Por ejemplo:

|resource_type| code | prefLabel |...| memberOf |...|
|---|---|---|---|---|---|
|concept| c_6501 | artículo@es |...| col_001 |
|concept| c_18ws | informe científico@es |...| col_001 |

Los códigos utilizados en `memberOf` deben identificar recursos de tipo `collection`.

Un recurso puede pertenecer a varias colecciones:

```text
col_001|col_003
```

VocLab también permite que una colección pertenezca a otra colección (colecciones anidadas), formando estructuras de agrupación con varios niveles, siempre que no se produzcan ciclos. Para ello también se utiliza la columna `memberOf`. Una colección puede contener tanto conceptos como otras colecciones, pero la pertenencia no es transitiva: los miembros de una subcolección no se consideran automáticamente miembros de la colección superior. Estas relaciones de pertenencia no deben confundirse con las relaciones jerárquicas entre conceptos, que se establecen mediante `broader`.



## 9. Correspondencias con otros vocabularios

Las correspondencias permiten vincular un concepto de VocLab con conceptos de otros vocabularios. En la fila del concepto, introducir la URI del concepto externo en la columna que corresponda al tipo de relación.

| Columna | Propiedad SKOS | Cuándo utilizarla |
|---|---|---|
| `exactMatch` | `skos:exactMatch` | Los conceptos son equivalentes y pueden utilizarse indistintamente en una amplia variedad de aplicaciones de recuperación de información. |
| `closeMatch` | `skos:closeMatch` | Los conceptos son suficientemente próximos para utilizarse indistintamente en algunas aplicaciones de recuperación de información. |
| `broadMatch` | `skos:broadMatch` | El concepto externo es más general que el concepto de VocLab. |
| `narrowMatch` | `skos:narrowMatch` | El concepto externo es más específico que el concepto de VocLab. |
| `relatedMatch` | `skos:relatedMatch` | Los conceptos tienen una relación asociativa. |

Estas columnas se utilizan en filas de tipo `concept`. VocLab comprueba que los identificadores de destino sean URI, IRI o URN válidos. Para introducir varios destinos en la misma celda, escribir un identificador por línea en el editor tabular. En un archivo tabular, separar los identificadores mediante `|`.

Antes de establecer una correspondencia, consultar la descripción del concepto externo y comprobar su alcance. Dos conceptos con etiquetas parecidas pueden tener significados distintos.


## 10. Edición de vocabularios

Para modificar un vocabulario, una vez iniciada la sesión de usuario, en el panel principal se mostrará un botón **Editar** en aquellos vocabularios para los que el usuario tenga permiso de edición.

Tras acceder a la edición se muestran dos pestañas **Metadatos** y **Contenido**. Estas pestañas permiten modificar tanto la información general del vocabulario como su contenido.

### Metadatos

Desde **Metadatos** es posible modificar:

- Alias.
- Título.
- Descripción.
- URI base.
- Prefijo.
- Idiomas disponibles.
- Visibilidad pública.
- Espacios de nombres adicionales.

El alias puede modificarse siempre que el nuevo valor cumpla los requisitos establecidos y no esté siendo utilizado por otro vocabulario.

La modificación del alias cambia las URLs de consulta, gestión y exportación del vocabulario, así como las URLs de sus recursos. Los enlaces que utilizan el alias anterior no se redirigen automáticamente. Por ello, se recomienda mantener el alias una vez que las URLs del vocabulario se hayan publicado o compartido.

También permite seleccionar e importar un nuevo archivo para reemplazar el contenido existente. Los cambios se guardan mediante el botón general **Guardar cambios**.

### Espacios de nombres

La sección **Espacios de nombres** permite añadir, editar y eliminar pares de prefijo y URI. Estas definiciones se utilizan para interpretar los nombres abreviados de `otherProperties`.

Por ejemplo:

| Prefijo | URI del espacio de nombres |
|---|---|
| `dc` | `http://purl.org/dc/elements/1.1/` |
| `schema` | `https://schema.org/` |

Escribir el prefijo sin los dos puntos. Los prefijos distinguen mayúsculas y minúsculas y deben comenzar por una letra; pueden contener letras del alfabeto latino sin acentos, números, guiones y guiones bajos. La URI debe ser absoluta.

Para añadir una definición, pulsar **Añadir espacio de nombres**, completar los dos campos y guarda el vocabulario. Para modificarla, editar la fila correspondiente. Para eliminarla, pulsar **Eliminar** y guardar.

Los prefijos `rdf`, `rdfs`, `skos`, `owl` y `xsd` están predefinidos y no aparecen como filas editables. El prefijo propio del vocabulario se asocia a su URI base.

No se permite guardar una configuración con prefijos duplicados o con un prefijo estándar asociado a otra URI. Antes de cambiar o eliminar una definición, comprobar si se utiliza en las propiedades del vocabulario: el cambio puede modificar su interpretación o dejarlo pendiente de revisión.

Al importar Turtle o RDF/XML se recuperan los espacios de nombres declarados. Si un prefijo importado ya existe con otra URI, VocLab conserva la definición existente y asigna una abreviatura alternativa, como `ns1`, a la definición importada. Las entradas generadas utilizan el nombre que queda configurado.


### Edición del contenido

La pestaña **Contenido** incorpora un editor tabular basado en Tabulator. Permite modificar directamente las filas y columnas del vocabulario. El editor incluye:

- Edición de celdas.
- Búsqueda global.
- Adición de filas.
- Ordenación de columnas
- Eliminación de filas seleccionadas.
- Paginación.
- Selección del número de registros visibles.

Para modificar un valor simplemente hay que localizar la fila correspondiente. A continuación, seleccionar la celda que se desea editar, introducir o modificar su contenido y confirmar la edición de la celda (pulsando Enter o seleccionando otra celda).

En el editor tabular, los campos multivaluados se presentan como listas de valores separados por saltos de línea. Esto facilita introducir diferentes etiquetas o relaciones sin tener que escribir manualmente el carácter `|`. Por ejemplo:

```text
journal article@en
artículo@es
articolo in rivista@it
article@fr
```

Al guardar los cambios, VocLab convierte estos valores separados saltos de línea al formato utilizado en el archivo tabular:

```text
journal article@en|artículo@es|articolo in rivista@it|article@fr
```

Para incorporar un nuevo recurso pulsar sobre el botón **Añadir** que corresponda a la posición donde se desee insertar. Seguidamente introducir un identificador único, añadir las etiquetas y relaciones necesarias y pulsar sobre el botón **Guardar cambios**. Las nuevas filas deben cumplir las mismas reglas requeridas para la importación de archivos.

Para eliminar un recurso hay que seleccionar la fila correspondiente, pulsar el botón **Eliminar fila seleccionada** y confirmar el borrado a través del mensaje de confirmación. Una vez confirmada la eliminación se deberá pulsar sobre el botón **Guardar los cambios**. Antes de eliminar un recurso conviene comprobar si otros conceptos lo utilizan en sus relaciones. Si se elimina un concepto que aparece como referencia en `broader`, `related` o `memberOf`, pueden producirse errores de validación.

### Búsqueda y paginación

El editor incorpora un campo de búsqueda global que permite localizar registros a partir de los valores contenidos en sus columnas. La búsqueda puede utilizarse para localizar:

- Conceptos mediante sus etiquetas.
- Recursos por su código.
- Determinadas relaciones.
- Valores presentes en otros campos.

También dispone de una opción para limpiar la búsqueda y recuperar la visualización completa de la tabla.

El editor muestra inicialmente quince registros por página. Permite seleccionar diferentes tamaños de página. También dispone de controles de navegación entre páginas. La paginación facilita trabajar con vocabularios extensos sin tener que visualizar simultáneamente todas sus filas.

### Guardado de cambios

En la pantalla de edición del vocabulario, después de modificar los metadatos o el contenido tabular, pulsar **Guardar cambios**. VocLab procesa la información y vuelve a ejecutar la validación. Si el vocabulario cumple las condiciones establecidas, su estado pasa a `válido`. Si se detectan errores, puede conservarse como `pendiente` para corregirlos posteriormente.

La edición desde la ficha de un elemento sigue un procedimiento distinto: si hay errores, conserva el formulario abierto y no guarda ningún cambio.

**Los cambios realizados en las celdas no se guardan definitivamente hasta pulsar el botón general de guardado.**

### Edición desde la ficha de un elemento

Los usuarios con permiso de edición pueden modificar un elemento directamente desde su ficha de consulta. Para ello, pulsar **Editar**. Se abrirá una ventana con los campos del vocabulario dispuestos verticalmente y sus valores actuales.

La ficha del esquema también permite editar su fila `conceptscheme`, si existe y se dispone de permisos. El formulario muestra los campos descriptivos disponibles, como etiquetas, notaciones, notas y otras propiedades RDF. Omite las relaciones jerárquicas, asociativas, de pertenencia a colecciones y las columnas de correspondencias externas.

Si el esquema se representa únicamente a partir de los metadatos generales y no existe una fila `conceptscheme`, incorporar esa fila mediante el editor tabular para poder editar su descripción desde la ficha.

Las etiquetas de los campos incluyen su nombre de columna entre paréntesis. Los valores conservan la sintaxis del archivo tabular: los campos multivaluados utilizan `|` como separador y los valores lingüísticos mantienen sus etiquetas de idioma, por ejemplo, `Bibliotecas@es|Libraries@en`. Los escapes `\|` y `\\` representan una barra vertical literal y una barra inversa, respectivamente.

#### Buscar elementos para establecer relaciones

Los campos `broader`, `narrower`, `related` y `memberOf` disponen de un botón **Buscar**. Al pulsarlo se abre un buscador superpuesto que indica el campo de destino.

La búsqueda utiliza las etiquetas preferentes, alternativas y ocultas de todos los idiomas. Los resultados muestran la etiqueta y el código del elemento.

| Campo | Elementos que pueden seleccionarse |
|---|---|
| `broader` | Conceptos genéricos |
| `narrower` | Conceptos específicos |
| `related` | Conceptos relacionados |
| `memberOf` | Colecciones |

Seleccionar un resultado con el ratón o utilizar las flechas y pulsar Intro. Desde el cajetín de búsqueda, Intro selecciona el primer resultado. El código se añade al campo correspondiente conservando los valores existentes y sin duplicarlo. Si hay más de cien coincidencias, concretar la búsqueda para reducir los resultados.

**Volver al formulario** o Escape cierran el buscador sin insertar ningún código. La selección de referencias solo modifica el formulario: no guarda todavía los cambios.

`otherProperties` y los campos de correspondencias externas no disponen de este buscador.

#### Editar conceptos específicos

El campo `narrower` aparece entre `broader` y `related` en los formularios de conceptos. Es un campo calculado: no constituye una columna adicional del CSV.

Añadir B como concepto específico de A incorpora el código de A al campo `broader` de B. Quitar B elimina únicamente esa referencia, conservando los otros conceptos genéricos que B pueda tener.

#### Guardar y corregir errores

Pulsar **Guardar** para validar el vocabulario resultante, incluidas las otras filas afectadas por las relaciones.

Si se detectan errores, no se guarda ningún cambio. El formulario conserva los valores introducidos, marca los campos afectados en rojo y muestra los mensajes junto a ellos. La ventana se desplaza al primer campo con error. Los problemas generales aparecen en un aviso visible.

Si la validación es correcta, todos los cambios se guardan juntos. La ventana se cierra y se actualizan la ficha, los listados, las jerarquías, el grafo y las estadísticas sin recargar la página. Se conserva el estado de navegación cuando es posible.

A diferencia del editor tabular, esta edición no permite guardar contenido inválido como pendiente.

**Cancelar** o la cruz de cierre descartan los cambios del formulario.

#### Cambios de código y ediciones simultáneas

Si se modifica el `code` de un concepto o colección, VocLab actualiza las referencias internas de `broader`, `related` y `memberOf`. También cambian la URI del recurso y su URL de consulta. Las correspondencias externas y las IRI escritas en `otherProperties` no se reescriben automáticamente. Revisar esas referencias antes de cambiar un identificador publicado.

En una fila `conceptscheme`, cambiar el código no modifica la URI del esquema: esta continúa siendo la URI base del vocabulario.

Si el vocabulario cambia mientras el formulario está abierto, VocLab rechaza el guardado para evitar sobrescribir otra edición. Los valores se conservan y **Guardar** queda desactivado. Copiar los cambios que se desee conservar antes de cancelar y volver a abrir el elemento. La pérdida de sesión o de permisos también impide continuar el guardado.

## 11. Validación y corrección de errores

VocLab incorpora un sistema de validación para detectar problemas que puedan afectar a la estructura o coherencia del vocabulario. La validación se ejecuta durante la creación y después de guardar modificaciones. Su finalidad es comprobar que los recursos puedan interpretarse y exportarse correctamente.

En el caso de los archivos tabulares (CSV o TBL) la aplicación comprueba que el archivo contenga las columnas esperadas. También verifica que las filas tengan el número correcto de campos. Entre los problemas que pueden detectarse se encuentran:

| Tipo de comprobación | Ejemplos |
|---|---|
| **Estructura** | Cabecera, número de columnas y tipos de recurso. |
| **Identificación** | Códigos presentes y únicos. |
| **Etiquetas e idiomas** | Presencia de una etiqueta preferente válida, idiomas configurados y una preferente como máximo por idioma y recurso. |
| **Relaciones** | Existencia y tipo de los recursos referenciados, ausencia de ciclos y coherencia entre las relaciones jerárquicas y asociativas. |

Para corregirlos es necesario revisar la estructura tabular del vocabulario.

### Errores de identificación

Los recursos deben disponer de códigos válidos y únicos. VocLab detecta:

- Identificadores vacíos.
- Identificadores duplicados.
- Tipos de recurso ausentes.
- Tipos de recurso no admitidos.

### Errores en etiquetas

Las etiquetas preferentes deben cumplir determinadas condiciones. VocLab comprueba que:

- Exista una etiqueta preferente.
- Se indique el idioma.
- El idioma esté incluido entre los disponibles.
- No se repita el idioma de una etiqueta preferente en el mismo recurso.

También comprueba los códigos de idioma utilizados en otros campos lingüísticos. Por ejemplo, si un vocabulario solo declara:

```text
es,en
```

no puede utilizar una etiqueta:

```text
article@fr
```

sin incorporar previamente `fr` a sus idiomas disponibles.

### Errores en relaciones

VocLab comprueba la coherencia de las relaciones semánticas. Entre las incidencias que puede detectar se encuentran:

- Referencias a recursos inexistentes.
- Relaciones jerárquicas circulares.
- Relaciones asociativas entre conceptos situados en la misma trayectoria jerárquica.
- Referencias a recursos que no son colecciones.
- Ciclos de pertenencia entre colecciones.

Para corregir estos problemas deben revisarse los identificadores y la estructura de las relaciones.

### Revisión de un vocabulario pendiente

Si un vocabulario queda en estado `pendiente`, el usuario puede acceder a su revisión, pero no a su visualización.

VocLab muestra los errores detectados para facilitar su localización. Los mensajes pueden incluir referencias a las líneas afectadas y a los recursos implicados. El estado del vocabulario no cambiará a `valido` hasta que se resuelvan todos los errores.

### Recomendaciones de revisión

Antes de considerar terminado un vocabulario, conviene comprobar:

- Que todos los recursos tienen identificadores únicos.
- Que las etiquetas preferentes son adecuadas.
- Que los idiomas están correctamente declarados.
- Que no existen relaciones jerárquicas circulares.
- Que las relaciones asociativas están justificadas.
- Que las referencias apuntan a recursos existentes.
- Que las definiciones y notas son coherentes.
- Que las colecciones contienen los recursos previstos.

La validación automática comprueba reglas formales y determinadas restricciones semánticas, pero no sustituye la revisión intelectual del vocabulario.

Un vocabulario puede superar las comprobaciones automáticas y contener decisiones terminológicas o conceptuales discutibles.


## 12. Consulta y visualización de vocabularios

Cuando un vocabulario es válido, VocLab permite utilizar diferentes herramientas de exploración para examinar los conceptos y sus relaciones desde distintas perspectivas.

Al abrir un vocabulario sin seleccionar un recurso, el panel de información muestra la ficha del esquema de conceptos, con sus metadatos y conceptos superiores.

Los controles de exploración se presentan mediante iconos para **A-Z**, **Jerarquía**, **Colecciones**, **Grafo** y **Estadísticas**. Situar el puntero sobre un botón o selecciónarlo con el teclado para mostrar su texto de ayuda.

En pantallas amplias, el listado de navegación y el contenido de la ficha disponen de desplazamiento independiente.

La interfaz dispone de dos áreas principales.

- **Panel de navegación**: Permite seleccionar diferentes formas de exploración del vocabulario.

- **Panel de información**: Muestra los recursos seleccionados, sus etiquetas, propiedades y relaciones. La información presentada depende del concepto o recurso que se esté consultando.

La vista **A-Z** permite consultar los recursos mediante una organización alfabética. Resulta útil para localizar conceptos por su denominación, revisar la terminología utilizada o explorar el vocabulario sin seguir su estructura jerárquica. Desde esta vista pueden seleccionarse recursos para consultar sus detalles.

La vista **Jerarquía** presenta la organización jerárquica de los conceptos. Permite explorar las relaciones entre conceptos generales y específicos. La navegación parte de los conceptos raíz, es decir, aquellos que no tienen conceptos superiores. Esta vista resulta especialmente útil para revisar la estructura general del vocabulario y la distribución de las ramas jerárquicas.

La pestaña **Colecciones** permite recorrer las colecciones y subcolecciones. Dentro de cada colección, VocLab representa las relaciones jerárquicas entre **sus conceptos miembros directos**. Si el superior de un concepto queda fuera de la colección, ese concepto puede aparecer como raíz dentro del grupo. La interfaz permite distinguir ambos tipos de recursos mediante sus controles de expansión. 

Las colecciones pueden utilizarse para representar las diferentes facetas de una taxonomía. Una taxonomía facetada organiza los conceptos mediante varias dimensiones independientes de clasificación. En VocLab, cada una de estas facetas puede representarse mediante una colección que agrupe los conceptos correspondientes. Los conceptos se incorporan a las colecciones mediante el campo `memberOf` y se organizan jerárquicamente mediante sus relaciones `broader`.

VocLab utiliza el modelo de datos de SKOS y por lo tanto no distingue formalmente entre colecciones que representan facetas y colecciones utilizadas con otras finalidades. Por tanto, esta estructura también puede utilizarse para organizar agrupaciones temáticas o selecciones de conceptos.

La opción **Grafo** permite representar visualmente los recursos y sus relaciones. Esta visualización facilita examinar la estructura del vocabulario e identificar conexiones entre conceptos. Resulta especialmente útil para observar las relaciones entre conceptos y las conexiones entre distintas áreas temáticas del vocabulario.

Al seleccionar un recurso, VocLab muestra la información disponible. Según el tipo de recurso y sus propiedades, puede incluir:

- Código e identificador.
- Etiquetas preferentes.
- Etiquetas alternativas.
- Etiquetas ocultas.
- Notaciones.
- Definiciones.
- Notas de alcance.
- Conceptos superiores.
- Conceptos subordinados.
- Relaciones asociativas.
- Colecciones.
- Identificadores externos.
- Otras propiedades RDF, con idiomas, tipos de datos y descripciones anidadas de nodos en blanco.

Solo se muestran las secciones que contienen información. Las propiedades vacías se omiten.

La línea **URI** presenta el identificador del recurso y un icono para copiarlo al portapapeles.

Las fichas de conceptos y colecciones incluyen un enlace **Esquema**. El texto muestra la URI del esquema y el enlace abre su ficha dentro de VocLab.

Los usuarios autorizados disponen de un botón **Editar** en la ficha para modificar el elemento sin abandonar la consulta. Véase [Edición desde la ficha de un elemento](#edición-desde-la-ficha-de-un-elemento).

### Acceso directo y navegación mediante URLs

VocLab utiliza URLs limpias para facilitar el acceso directo a los vocabularios y a sus recursos.

Cada vocabulario dispone de una URL basada en su alias. Por ejemplo:

```text
https://ejemplo.org/voclab/voc/videojuegos-2026
```

Los recursos pueden consultarse directamente añadiendo su código a la URL del vocabulario:

```text
https://ejemplo.org/voclab/voc/videojuegos-2026/VG001
```

Este mecanismo es independiente del tipo de recurso, por lo que puede utilizarse para consultar conceptos, colecciones y esquemas de conceptos. Los códigos que contienen determinados caracteres especiales se representan mediante una codificación compatible con las URLs.

Al seleccionar un recurso desde las vistas de navegación, las relaciones entre recursos, los resultados de búsqueda o el grafo, VocLab actualiza la URL sin necesidad de recargar la página.

Este funcionamiento permite:

- Acceder directamente a un recurso.
- Copiar y compartir la URL de un vocabulario o de un recurso.
- Guardar enlaces en los marcadores del navegador.
- Abrir recursos en nuevas pestañas.
- Utilizar los botones de avanzar y retroceder del navegador para recorrer los recursos consultados.

El acceso mediante una URL directa no modifica los permisos establecidos para el vocabulario. Si es privado, el usuario deberá autenticarse y disponer de los permisos correspondientes.

El idioma de la interfaz se gestiona independientemente de las URLs. Las direcciones de consulta de VocLab tampoco sustituyen a los identificadores URI utilizados en la representación RDF del vocabulario.


### Ordenación por notación

Activar **Ordenar por notación**, junto al título del vocabulario, para recorrer una clasificación siguiendo sus códigos. En la vista **Jerarquía**, VocLab ordena los conceptos raíz y los hijos de cada rama por su notación. En la ficha de un concepto, el mismo interruptor aplica ese criterio a las listas de conceptos superiores, subordinados y relacionados.

Cuando la opción está activa, la notación aparece en un recuadro delante de la etiqueta. Los conceptos sin notación aparecen al final de cada lista. Al desactivar el interruptor, las listas vuelven al orden por etiqueta. La vista **A-Z** mantiene su orden alfabético.

En las fichas, la notación aparece junto a la etiqueta, sin reservar una columna vacía cuando el recurso no tiene notación. El criterio también se aplica a la lista de conceptos superiores del esquema.

Activar o desactivar el interruptor conserva la posición de desplazamiento del panel de información.

### Búsqueda de recursos

La interfaz de consulta incorpora un buscador. Para realizar una búsqueda:

1. Seleccionar el idioma de búsqueda.
2. Introducir el texto.
3. Pulsar **Buscar**.
4. Examinar los resultados.
5. Seleccionar el recurso que se desea consultar.

La búsqueda permite localizar recursos mediante sus etiquetas. Puede utilizarse un idioma específico o consultar las etiquetas de todos los idiomas disponibles. La opción **Limpiar** permite borrar la consulta.

### Consulta mediante la API

Los vocabularios públicos que han superado la validación también pueden consultarse mediante las interfaces JSKOS y Skosmos, sin iniciar sesión.

La API permite recuperar recursos, consultar etiquetas y relaciones, recorrer jerarquías y colecciones, buscar términos y obtener índices, estadísticas y correspondencias. Estas interfaces son exclusivamente de consulta.

Cada instalación dispone de documentación interactiva en `/api/docs/`, relativa a la raíz de VocLab. Permite consultar los parámetros y ejecutar peticiones desde el navegador:

1. Desplegar la operación que se desea consultar.
2. Pulsar **Try it out**.
3. Introducir los parámetros.
4. Pulsar **Execute**.
5. Examinar la dirección solicitada, el estado HTTP, las cabeceras y la respuesta.

La documentación se muestra en el idioma seleccionado cuando existe una traducción y utiliza el inglés como alternativa. El idioma de la documentación es independiente de los parámetros que seleccionan los idiomas de los datos.

Puede consultarse la [documentación interactiva de la instalación de demostración](https://gicd4.atica.um.es/voclab/api/docs/), así como las definiciones [OpenAPI en español](api/openapi.es.json) y [OpenAPI en inglés](api/openapi.json).

## 13. Estadísticas e indicadores

VocLab incorpora una herramienta de análisis estadístico de los vocabularios. Para acceder a ella, visualizar un vocabulario válido y seleccionar **Estadísticas**. La aplicación calcula diferentes indicadores a partir de los recursos y relaciones existentes.

La información estadística incluye medidas relacionadas con la composición general del vocabulario:

- Número total de recursos.
- Número de conceptos.
- Número de colecciones.
- Número de esquemas de conceptos.
- Idiomas utilizados.
- Etiquetas preferentes.
- Etiquetas alternativas.
- Etiquetas ocultas.
- Notaciones.
- Definiciones.
- Notas de alcance.

VocLab también calcula información relacionada con la organización estructural del vocabulario:

- Relaciones jerárquicas.
- Relaciones asociativas.
- Relaciones de correspondencia externa.
- Conceptos raíz.
- Conceptos terminales.
- Conceptos con descendientes.
- Conceptos sin conexiones relevantes.
- Profundidad máxima de la jerarquía.
- Promedio de conceptos subordinados.

La herramienta incluye indicadores orientados a describir la cobertura de determinadas propiedades. Entre ellos se encuentran medidas relacionadas con:

- Equivalencias terminológicas.
- Conectividad de los conceptos.
- Enriquecimiento descriptivo.
- Cobertura de anotaciones.
- Ambigüedad.
- Correspondencias externas.

Estos indicadores son útiles para revisar el vocabulario, aunque deben interpretarse según sus definiciones y el dominio representado. Por ejemplo, un mayor número de relaciones asociativas no implica necesariamente un vocabulario de mayor calidad.

VocLab permite consultar información estadística relacionada con los conceptos individuales. Estos datos facilitan analizar sus características y su participación en la estructura del vocabulario. Pueden utilizarse para detectar conceptos insuficientemente documentados o con escasas relaciones.

La herramienta permite descargar información estadística en CSV. Esta funcionalidad facilita su tratamiento posterior en hojas de cálculo y herramientas de análisis de datos. Puede utilizarse para comparar diferentes versiones de un vocabulario o documentar los resultados de una actividad.


## 14. Exportación de vocabularios

VocLab permite exportar los vocabularios que han superado la validación en diferentes formatos, tanto tabulares como RDF.

| Formato | Extensión | Utilización |
|---|---|---|
| CSV | `.csv` | Edición e intercambio de datos tabulares. |
| TBL | `.tbl` | Intercambio de datos tabulados. |
| Turtle | `.ttl` | Representación RDF mediante una sintaxis textual compacta. |
| RDF/XML | `.rdf` | Representación RDF mediante XML. |

Los formatos tabulares permiten conservar y reutilizar la estructura de datos utilizada por VocLab. Los formatos RDF representan los recursos y sus relaciones mediante identificadores URI y propiedades semánticas, siguiendo el modelo SKOS. Los formatos CSV y TBL permiten descargar el contenido del vocabulario conservando su estructura de columnas.

En la página de visualización del vocabulario se encuentran los botones de descarga correspondientes a los diferentes formatos de exportación.

También es posible descargar un vocabulario mediante su URL de exportación directa, indicando el alias y el formato deseado. Por ejemplo:

```text
https://ejemplo.org/voclab/export/videojuegos-2026/csv
https://ejemplo.org/voclab/export/videojuegos-2026/tbl
https://ejemplo.org/voclab/export/videojuegos-2026/turtle
https://ejemplo.org/voclab/export/videojuegos-2026/rdfxml
```

Estas URLs están sujetas a las mismas condiciones de validación, visibilidad y permisos que las descargas realizadas desde la interfaz.

### Exportación RDF

Durante la exportación RDF, VocLab transforma los datos tabulares en una representación semántica basada en SKOS. La representación incluye el identificador URI del concepto, su tipo de recurso, sus etiquetas y su pertenencia al esquema de conceptos. Además, VocLab también genera automáticamente las declaraciones correspondientes al esquema de conceptos y a los conceptos individuales.

| Declaración o propiedad | Función |
|---|---|
| `rdf:type skos:ConceptScheme` | Identifica el esquema de conceptos. |
| `rdf:type skos:Concept` | Identifica cada recurso de tipo concepto. |
| `skos:inScheme` | Vincula cada concepto y colección con el esquema del vocabulario. |

La URI del esquema se obtiene de la URI base definida en los metadatos del vocabulario.

En las exportaciones RDF de VocLab, los conceptos y las colecciones reciben automáticamente la propiedad `skos:inScheme`, apuntando a la URI base del vocabulario. **No es necesario incorporar una columna `inScheme` en el archivo tabular**.

#### Identificación de los conceptos de nivel superior

VocLab identifica automáticamente los conceptos que no tienen ningún concepto superior indicado en la columna `broader`. Estos recursos se consideran conceptos de nivel superior del esquema. Para representarlos, genera las propiedades:

| Propiedad | Función |
|---|---|
| `skos:topConceptOf` | Relaciona un concepto de nivel superior con su esquema. |
| `skos:hasTopConcept` | Relaciona el esquema con uno de sus conceptos de nivel superior. |


#### Generación de relaciones jerárquicas y asociativas

En los archivos tabulares, las relaciones jerárquicas se indican mediante la columna `broader`, que identifica el concepto superior. Durante la exportación RDF, VocLab genera las dos direcciones de la relación:

- `skos:broader`, desde el concepto específico hacia el concepto general.
- `skos:narrower`, desde el concepto general hacia el concepto específico.

Por otro lado, cuando dos conceptos están relacionados con la propiedad `skos:related` el exportador incluye dicha relación en el fichero RDF en ambos sentidos, aunque solo se haya definido en una dirección.

#### Representación de colecciones

Cuando el vocabulario contiene colecciones, VocLab las identifica mediante la clase `skos:Collection`. Asimismo, transforma las relaciones de pertenencia indicadas en la columna `memberOf` en propiedades `skos:member`, que vinculan cada colección con sus miembros.

#### Resumen de las propiedades generadas automáticamente

| Clase o propiedad RDF/SKOS | Generación |
|---|---|
| `skos:ConceptScheme` | A partir de la URI base del vocabulario. |
| `skos:Concept` | A partir de los recursos de tipo `concept`. |
| `skos:Collection` | A partir de los recursos de tipo `collection`. |
| `skos:inScheme` | Para vincular cada concepto y colección con el esquema. |
| `skos:topConceptOf` | Para los conceptos sin relaciones `broader`. |
| `skos:hasTopConcept` | Como relación inversa desde el esquema hacia sus conceptos superiores. |
| `skos:narrower` | Como relación inversa de `skos:broader`. |
| `skos:related` | Se define en ambos sentidos aunque solo se haya incluído explícitamente en uno de los conceptos |
| `skos:member` | A partir de las relaciones `memberOf`. |

Este procedimiento permite mantener una estructura tabular sencilla, evitando que el usuario tenga que introducir información redundante. VocLab se encarga de generar las declaraciones y relaciones complementarias necesarias durante la exportación RDF.

#### Exportación de otras propiedades RDF

Las entradas de `otherProperties` se exportan conservando los recursos, literales, idiomas, tipos de datos, clases adicionales y estructuras de nodos en blanco. Turtle incluye declaraciones de prefijos; RDF/XML incorpora las declaraciones de espacios de nombres necesarias.

Las abreviaturas y los identificadores internos de los nodos en blanco pueden cambiar sin alterar el significado RDF. Para comprobar un intercambio entre herramientas, debe revisarse la conservación de los términos y sus relaciones, no únicamente la igualdad textual de los archivos.

### Condiciones de exportación

VocLab solo permite exportar vocabularios que hayan superado la validación. Si un vocabulario se encuentra pendiente de revisión, será necesario corregir los errores detectados antes de exportarlo. Además, deben cumplirse las condiciones de acceso correspondientes:

- Los usuarios autenticados pueden exportar los vocabularios que tienen asignados.
- Los administradores pueden exportar cualquier vocabulario válido.
- Los visitantes pueden exportar vocabularios públicos válidos sin iniciar sesión.

La aplicación aplica estas restricciones tanto a los formatos tabulares como a los formatos RDF.

Antes de exportar un vocabulario se recomienda comprobar:

- Que todos los recursos tienen identificadores únicos y estables.
- Que la URI base está correctamente definida.
- Que las etiquetas preferentes son adecuadas.
- Que los códigos de idioma son correctos.
- Que las relaciones jerárquicas y asociativas están justificadas.
- Que las referencias a otros recursos son válidas.
- Que las definiciones y notas proporcionan información suficiente.
- Que el vocabulario ha superado la validación.

Cuando se pretenda reutilizar el vocabulario en otras herramientas, es recomendable comprobar la representación RDF generada y verificar que las clases, propiedades e identificadores se ajustan al modelo de datos previsto. La exportación RDF transforma automáticamente los datos tabulares en una representación semántica, pero no sustituye la revisión intelectual de los conceptos y sus relaciones.


## 15. Eliminación de vocabularios

Los usuarios pueden eliminar los vocabularios de los que son propietarios. Los administradores pueden eliminar cualquier vocabulario de la instalación. Los colaboradores no pueden eliminar los vocabularios que tienen asignados. Esta operación se realiza pulsando sobre el botón **Eliminar** disponible en la entrada de cada vocabulario del panel principal de la aplicación.

Al eliminar un vocabulario también se borran sus asociaciones con los usuarios.

**IMPORTANTE: La eliminación es permanente y no puede deshacerse.**

Antes de eliminar un vocabulario se recomienda:

- Comprobar que se ha seleccionado el recurso correcto.
- Descargar una copia de los datos si el vocabulario es válido.
- Conservar los archivos originales cuando resulte necesario.
- Consultar con el responsable de la actividad si el vocabulario forma parte de un trabajo compartido.

## 16. Gestión de permisos y colaboradores

VocLab permite compartir la edición de un vocabulario con otros usuarios. El propietario del vocabulario y los administradores pueden gestionar estas autorizaciones mediante el botón **Permisos** del panel principal. Desde esta página es posible:

- Consultar los usuarios asociados al vocabulario.
- Buscar y seleccionar usuarios para incorporarlos como colaboradores.
- Desvincular colaboradores y revocar sus permisos de edición.

Los colaboradores pueden editar conceptos y colecciones, consultar los errores de validación, acceder al informe de importación y descargar o exportar el vocabulario cuando sea válido. La modificación de los metadatos, la sustitución del fichero fuente, el cambio de visibilidad, la gestión de permisos y la eliminación del vocabulario están reservados al propietario y a los administradores. El propietario no puede ser desvinculado del vocabulario.


## 17. Problemas frecuentes

**No puedo iniciar sesión**.

>Comprobar que se está utilizando el nombre de usuario o correo electrónico correcto y que la contraseña se ha introducido adecuadamente. Si no se recuerda la contraseña, utilizar el enlace de recuperación.

**No aparecen mis vocabularios.**

> Comprobar que se ha iniciado sesión con la cuenta correcta.
>
> El apartado **Mis vocabularios** muestra los vocabularios asociados al usuario.
>
>Los vocabularios públicos de otros usuarios se presentan en un apartado independiente.

**No puedo editar un vocabulario.**

> La edición requiere iniciar sesión y disponer de permisos sobre el vocabulario. Los usuarios ordinarios no pueden editar cualquier vocabulario público, sino únicamente aquellos que tienen asignados.

**El archivo CSV no se valida.**

> Comprobar la cabecera y el contenido del archivo:
>
> - La cabecera contiene las dieciséis columnas originales y, opcionalmente, `otherProperties` como última columna, con los nombres y en el orden indicados en el [apartado 5](#5-estructura-y-organización-de-los-datos).
> - Cada fila contiene el número de campos esperado y cada recurso tiene un código único.
> - Las etiquetas incluyen el código de idioma correspondiente.
> - Los valores múltiples de una celda se separan mediante `|`.
> - Las relaciones internas hacen referencia a códigos de recursos existentes.
> - Las columnas de mapeado contienen identificadores válidos y se utilizan en filas de tipo `concept`.

**Aparecen errores en las relaciones.**

>Revisar los códigos introducidos en `broader`, `related` y `memberOf`.
>
>Comprobar que todos los identificadores existen y que no se han generado relaciones circulares.
>
>También debe comprobarse que las relaciones asociativas no conectan conceptos situados en una misma trayectoria jerárquica.

**No puedo exportar un vocabulario.**

> La exportación requiere que el vocabulario tenga el estado `valid`. Si está pendiente, será necesario revisar y corregir los errores detectados.

**He modificado una celda, pero no se guardan los cambios.**

> Los cambios del editor tabular deben confirmarse mediante el botón general **Guardar cambios**. Cambiar de celda o de pestaña no equivale a guardar definitivamente el vocabulario.

**He eliminado un concepto y aparecen errores nuevos.**

>Es posible que otros recursos sigan utilizando su identificador en alguna relación. Revisar los campos `broader`, `related` y `memberOf` para eliminar o corregir las referencias al concepto eliminado.

**Un vocabulario público no está disponible sin iniciar sesión.**

> Los vocabularios públicos deben superar la validación antes de quedar disponibles para consulta anónima. Comprobar que el vocabulario está marcado como público y que su estado es `valid`.


## Anexo A. Referencia rápida de campos

| Campo | Valor o contenido | Ejemplo |
|---|---|---|
| `resource_type` | Tipo de recurso | `concept` |
| `code` | Identificador local | `VG001` |
| `prefLabel` | Etiqueta preferente | `Videojuegos de acción@es` |
| `altLabel` | Etiquetas alternativas | `Juegos de acción@es` |
| `hiddenLabel` | Etiquetas ocultas | `Accion@es` |
| `notation` | Notación adicional | `GEN-001` |
| `definition` | Definición | `Descripción del concepto@es` |
| `scopeNote` | Nota de alcance | `Utilizar para…@es` |
| `broader` | Código de un concepto superior | `VG002` |
| `related` | Códigos de conceptos asociados | `VG005\|VG006` |
| `memberOf` | Código de una colección | `COL001` |
| `exactMatch` | URI de un concepto externo con correspondencia exacta | `https://ejemplo.org/conceptos/accion` |
| `closeMatch` | URI de un concepto externo con correspondencia aproximada | `https://ejemplo.org/conceptos/juegos-de-accion` |
| `broadMatch` | URI de un concepto externo más general | `https://ejemplo.org/conceptos/videojuegos` |
| `narrowMatch` | URI de un concepto externo más específico | `https://ejemplo.org/conceptos/plataformas` |
| `relatedMatch` | URI de un concepto externo asociado | `https://ejemplo.org/conceptos/combate` |
| `otherProperties` | Propiedades y objetos RDF adicionales; columna opcional | `rdf:type schema:DefinedTerm` |

En los archivos tabulares y en el formulario de edición desde la ficha, los valores múltiples se separan mediante `|`. El editor tabular los presenta en líneas independientes. Los escapes `\|` y `\\` permiten representar barras verticales literales y barras inversas dentro de un valor.

El formulario de conceptos incluye además `narrower`, calculado a partir de las relaciones `broader`. Este campo no se añade como columna al archivo tabular.

## Anexo B. Referencia de propiedades SKOS

| Elemento de VocLab | Propiedad o clase SKOS |
|---|---|
| Concepto | `skos:Concept` |
| Esquema de conceptos | `skos:ConceptScheme` |
| Colección | `skos:Collection` |
| Etiqueta preferente | `skos:prefLabel` |
| Etiqueta alternativa | `skos:altLabel` |
| Etiqueta oculta | `skos:hiddenLabel` |
| Notación | `skos:notation` |
| Definición | `skos:definition` |
| Nota de alcance | `skos:scopeNote` |
| Concepto superior | `skos:broader` |
| Concepto subordinado | `skos:narrower` |
| Relación asociativa | `skos:related` |
| Miembro de colección | `skos:member` |
| Correspondencia exacta | `skos:exactMatch` |
| Correspondencia aproximada | `skos:closeMatch` |
| Correspondencia con un concepto externo más general | `skos:broadMatch` |
| Correspondencia con un concepto externo más específico | `skos:narrowMatch` |
| Correspondencia asociativa | `skos:relatedMatch` |


## Anexo C. Recomendaciones para elaborar vocabularios

Durante la construcción de un vocabulario controlado se recomienda aplicar los siguientes criterios.

### Identificación

- Utilizar identificadores únicos y estables.
- Evitar modificar códigos que ya se utilizan en relaciones.
- Mantener una URI base coherente.
- Definir convenciones claras para los códigos.

### Terminología

- Utilizar etiquetas preferentes claras y precisas.
- Evitar duplicidades terminológicas innecesarias.
- Incorporar etiquetas alternativas cuando faciliten la recuperación.
- Registrar los idiomas correctamente.
- Utilizar notas de alcance para resolver ambigüedades.

### Organización conceptual

- Construir jerarquías basadas en relaciones conceptuales justificadas.
- Evitar confundir la jerarquía con la asociación temática.
- Revisar las relaciones múltiples.
- Utilizar colecciones cuando sea necesario agrupar recursos sin modificar la jerarquía.
- Comprobar la coherencia entre las distintas ramas.

### Documentación

- Incorporar definiciones a los conceptos que lo requieran.
- Utilizar notas de alcance para delimitar su significado.
- Revisar las equivalencias con recursos externos.
- Mantener criterios homogéneos de descripción.

### Revisión

- Ejecutar la validación después de realizar modificaciones.
- Revisar tanto los errores automáticos como la calidad conceptual.
- Utilizar las visualizaciones para detectar problemas de organización.
- Consultar las estadísticas para identificar recursos poco documentados.
- Exportar periódicamente copias del vocabulario.

