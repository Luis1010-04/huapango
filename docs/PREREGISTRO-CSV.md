# Contrato del CSV de pre-registro

Versión 0.1 · 12-dic-2026 · **Propuesta para revisión.** Complementa [`SRS.md`](SRS.md) v1.3 §5.3 (RF-INS-01 a RF-INS-06 y RF-INS-12) y [`DATABASE.md`](DATABASE.md) (`parejas`, `integrantes`). Si se aprueba, resuelve el pendiente 1 del SRS (§10: "ejemplo de CSV de Google Forms"). Lo marcado **[PROPUESTA]** no está en el SRS y espera aprobación; lo que falta decidir está en §7.

Este documento fija qué pregunta el formulario de Google, qué columnas trae el CSV que exporta y qué hace el sistema con cada fila. No describe el código del importador ni sus endpoints: llegan en su propia tarea (ciclo 2).

## 1. Flujo

1. Las parejas llenan el formulario de Google antes del evento (§2).
2. El ADT descarga las respuestas desde Google Forms: **Respuestas → ⋮ → Descargar respuestas (.csv)**. Si Google lo entrega en un `.zip`, se descomprime. **No se abre ni se guarda con Excel** antes de importarlo: Excel puede cambiar la codificación, el separador y las fechas.
3. El ADT sube el archivo al sistema, que **valida sin guardar** y muestra el reporte por fila (válidas, dudosas, con error y duplicadas).
4. El ADT confirma la importación. Cada fila importada crea una pareja *Pre-registrada*, sin número de tarjeta (RF-INS-01, RF-INS-02).
5. La importación se puede repetir con un CSV más reciente: lo ya importado no se duplica (RF-INS-01, CA-13).

## 2. Formulario de Google

Google Forms nombra cada columna del CSV con el **título de la pregunta**, sin el de la sección. Por eso las preguntas de cada integrante llevan "Integrante 1 - " o "Integrante 2 - " en el título: dos preguntas llamadas "Edad" darían dos columnas "Edad" y no se sabría cuál es cuál. El título se escribe **exactamente** como en la tabla (guion normal `-` entre espacios). Las instrucciones para quien llena el formulario van en la descripción de la pregunta, que no aparece en el CSV.

| # | Sección | Título exacto de la pregunta | Tipo en Google Forms | Obligatoria | Validación en el formulario | Descripción (ayuda) |
|---|---|---|---|---|---|---|
| 1 | Datos de la pareja | `Estilo` | Opción múltiple | Sí | Opciones, en este orden y sin "Otro": Tamaulipeco, Veracruzano, Queretano, Hidalguense, Potosino, Poblano | Estilo en el que compite la pareja. Una pareja compite en un solo estilo. |
| 2 | Datos de la pareja | `Municipio` | Respuesta corta | Sí | Longitud: máximo 150 caracteres | Municipio de donde viene la pareja, escrito completo (por ejemplo, "Huejutla de Reyes"). |
| 3 | Datos de la pareja | `Grupo` | Respuesta corta | No | Longitud: máximo 150 caracteres | Grupo, academia o ballet con el que bailan. Si no tienen, déjalo vacío. |
| 4 | Datos de la pareja | `Teléfono de contacto` | Respuesta corta | No (ver §7) | Expresión regular, "Coincide con": `^[0-9 +()-]{1,20}$` | Teléfono a 10 dígitos; puedes usar espacios o guiones. |
| 5 | Integrante 1 | `Integrante 1 - Nombre(s)` | Respuesta corta | Sí | Longitud: máximo 100 caracteres | Como aparece en el acta de nacimiento o la INE. |
| 6 | Integrante 1 | `Integrante 1 - Apellido paterno` | Respuesta corta | Sí | Longitud: máximo 100 caracteres | |
| 7 | Integrante 1 | `Integrante 1 - Apellido materno` | Respuesta corta | No | Longitud: máximo 100 caracteres | Déjalo vacío si no tiene. |
| 8 | Integrante 1 | `Integrante 1 - Edad` | Respuesta corta | Sí | Número: "Número entero" | Años cumplidos al 5 de febrero de 2027, día del concurso. |
| 9 | Integrante 2 | `Integrante 2 - Nombre(s)` | Respuesta corta | Sí | Longitud: máximo 100 caracteres | Como aparece en el acta de nacimiento o la INE. |
| 10 | Integrante 2 | `Integrante 2 - Apellido paterno` | Respuesta corta | Sí | Longitud: máximo 100 caracteres | |
| 11 | Integrante 2 | `Integrante 2 - Apellido materno` | Respuesta corta | No | Longitud: máximo 100 caracteres | Déjalo vacío si no tiene. |
| 12 | Integrante 2 | `Integrante 2 - Edad` | Respuesta corta | Sí | Número: "Número entero" | Años cumplidos al 5 de febrero de 2027, día del concurso. |
| 13 | Observaciones | `Observaciones` | Párrafo | No | Longitud: máximo 1000 caracteres | Algo que la mesa de inscripción deba saber. |

- **Sin categoría ni número de tarjeta.** La categoría la calcula el sistema con las edades (RF-INS-06) y el número se asigna en la mesa (RF-INS-02, RF-INS-13).
- **Sin fecha de nacimiento ni CURP:** el SRS pide la edad al día del concurso (RF-INS-05; pendiente 6 del SRS).
- **Edad:** Google Forms admite una sola validación por pregunta. "Número entero" evita decimales y texto; el rango (de 0 a 120, y el mínimo de 6 para competir) lo revisa el sistema (§4).
- La fecha de la descripción de "Edad" es la fecha de corte del concurso (`concursos.fecha_corte_edad`). En otra edición se cambia la descripción, no el título.
- **Aviso de privacidad:** el formulario lo muestra en su descripción, porque se capturan datos de menores (RN-07). Su texto está pendiente (SRS §10, pendiente 13).

**Configuración del formulario** (Configuración → Respuestas):

- **No permitir editar después de enviar.** Al editar, Google cambia la marca temporal de la respuesta, y una respuesta ya importada parecería nueva.
- **No limitar a una respuesta:** exigiría una cuenta de Google para llenarlo. Los envíos repetidos los detecta el sistema (§4).
- **No recopilar correos electrónicos**, salvo que se decida enviar al participante una copia de sus respuestas (§7). Si se activa, aparece la columna "Dirección de correo electrónico", que el importador ignora.
- **No cambiar el título de una pregunta** una vez que haya respuestas: cambia el encabezado de su columna y el importador rechazaría el archivo. Si hace falta cambiarlo, primero se actualiza este contrato.

## 3. Columnas del CSV

Google Forms antepone la columna **`Marca temporal`** (fecha y hora de envío) y después pone una columna por pregunta, en el orden del formulario. El importador busca cada columna por su encabezado, así que el orden no importa.

| Encabezado exacto | Se guarda en | Tipo | Obligatoria | Reglas |
|---|---|---|---|---|
| `Marca temporal` | Solo en la clave de importación (§5) | Texto | Sí (la pone Google) | Se usa tal cual, sin interpretarla como fecha. |
| `Estilo` | `parejas.estilo_id` | Texto | Sí | Uno de los estilos activos del concurso. Se compara con el nombre del estilo sin distinguir mayúsculas ni acentos. |
| `Municipio` | `parejas.municipio` | Texto, hasta 150 | Sí | Texto libre (RF-INS-05). |
| `Grupo` | `parejas.grupo` | Texto, hasta 150 | No | Vacío se guarda como nulo. |
| `Teléfono de contacto` | `parejas.telefono` | Texto, hasta 20 | No | Solo dígitos, espacios, `+`, `(`, `)` y `-`, como en el alta de la mesa. |
| `Integrante 1 - Nombre(s)` | `integrantes.nombres` (posición 1) | Texto, hasta 100 | Sí | |
| `Integrante 1 - Apellido paterno` | `integrantes.apellido_paterno` (posición 1) | Texto, hasta 100 | Sí | |
| `Integrante 1 - Apellido materno` | `integrantes.apellido_materno` (posición 1) | Texto, hasta 100 | No | Vacío se guarda como nulo. |
| `Integrante 1 - Edad` | `integrantes.edad` (posición 1) | Entero | Sí | De 0 a 120; mínimo 6 para competir (§4). |
| `Integrante 2 - Nombre(s)` | `integrantes.nombres` (posición 2) | Texto, hasta 100 | Sí | |
| `Integrante 2 - Apellido paterno` | `integrantes.apellido_paterno` (posición 2) | Texto, hasta 100 | Sí | |
| `Integrante 2 - Apellido materno` | `integrantes.apellido_materno` (posición 2) | Texto, hasta 100 | No | Vacío se guarda como nulo. |
| `Integrante 2 - Edad` | `integrantes.edad` (posición 2) | Entero | Sí | De 0 a 120; mínimo 6 para competir (§4). |
| `Observaciones` | `parejas.observaciones` | Texto, hasta 1000 | No | Puede traer comas, comillas y saltos de línea. |

Los límites de longitud son los de las columnas de la base y los del alta en la mesa.

**Formato del archivo**

- **Codificación UTF-8.** Una marca BOM al inicio se ignora. Si el archivo no es UTF-8 válido, se rechaza completo (`codificacion_invalida`).
- **Separador coma** y comillas dobles según RFC 4180: un campo con coma, comillas o salto de línea va entre comillas, y una comilla dentro del campo se escribe doble (`""`). Fin de línea LF o CRLF.
- **La primera fila son los encabezados.** Cada fila siguiente es una pareja (RF-INS-01). Las filas se numeran como en la hoja de cálculo: el encabezado es la fila 1 y la primera pareja, la fila 2. Una fila con saltos de línea dentro de las comillas sigue siendo una sola fila.
- **Encabezados:** se comparan sin distinguir mayúsculas, acentos ni espacios repetidos o en los extremos. Si falta una columna del contrato, o una aparece dos veces, se rechaza el archivo completo y no se importa nada (`columna_faltante`, `columna_repetida`). Una columna que no está en el contrato (por ejemplo, "Dirección de correo electrónico") se ignora y el reporte la menciona.
- Una fila con más o menos campos que el encabezado es una fila con error (`fila_mal_formada`). Las filas completamente vacías se ignoran.
- **[PROPUESTA] Límite:** 2 MB y 3,000 filas de datos (se esperan unas 750 parejas). Un archivo mayor se rechaza completo (`archivo_demasiado_grande`).

## 4. Validación de cada fila

**Limpieza previa** en todos los campos de texto: se quitan los blancos de los extremos y cada racha de blancos (espacio, tabulador, NBSP, salto de línea) se vuelve un espacio. En `Observaciones` se conservan los saltos de línea. **[PROPUESTA]** Acentos, eñes y mayúsculas se guardan como vienen: la pareja revisa la ortografía de su nombre en la hoja de confirmación (RF-INS-15). Un campo que queda vacío tras la limpieza cuenta como vacío.

Las comparaciones (estilo, duplicados, parecidos) usan el **texto normalizado**, igual que `normalizar_texto()` de la base: minúsculas, sin acentos y con los blancos ya limpios (`DATABASE.md` §2).

Cada fila tiene **un solo resultado**, en este orden: con error, duplicada, dudosa o válida. El reporte da todos los motivos de la fila, cada uno con su columna.

**Errores** (la fila no se importa):

| Código | Cuándo |
|---|---|
| `fila_mal_formada` | La fila tiene más o menos campos que el encabezado. |
| `campo_obligatorio` | Está vacía la marca temporal, el estilo, el municipio, o el nombre, el apellido paterno o la edad de un integrante. |
| `estilo_desconocido` | El estilo no es uno de los estilos activos del concurso. |
| `edad_invalida` | La edad no es un número entero ("doce", "12 años", "12.5") o pasa de 120. Solo se aceptan dígitos. |
| `edad_fuera_de_rango` | Un integrante tiene menos de 6 años, la edad mínima de la menor categoría. Mismo código y regla que el alta en la mesa (5 y 8 años → rechazo). Ver §7. |
| `texto_demasiado_largo` | Un campo pasa su límite (§3). |
| `telefono_invalido` | El teléfono trae algo distinto de dígitos, espacios, `+`, `(`, `)` o `-`. |

**Duplicadas** (la fila no se importa; no es un error):

| Código | Cuándo |
|---|---|
| `ya_importada` | La clave de importación de la fila (§5) ya existe: es la misma respuesta de Google, importada antes o repetida en el mismo archivo (RF-INS-01, CA-13). |
| `reenvio` **[PROPUESTA]** | La marca temporal es otra, pero el estilo y los dos integrantes (nombre normalizado, en cualquier orden) coinciden con una pareja activa del concurso o con una fila anterior del archivo que sí se importa: la pareja llenó el formulario dos veces. El reporte dice con qué fila o pareja coincide. Ver §7. |

**Avisos** (la fila es **dudosa**: se importa y el reporte la lista para revisarla; como en el alta, los avisos no bloquean):

| Código | Cuándo |
|---|---|
| `diferencia_edad` | La diferencia de edad entre los integrantes pasa de `concursos.diferencia_edad_maxima` (4 años, RF-INS-09). Una diferencia de exactamente 4 no avisa. |
| `nombre_duplicado` | Un integrante tiene el mismo nombre normalizado que un integrante de otra pareja activa del concurso, de cualquier mesa, o de una fila anterior del archivo que sí se importa (RF-INS-12). Puede ser la misma persona en otra pareja o alguien con el mismo nombre. |
| `municipio_parecido` **[PROPUESTA]** | El municipio normalizado es distinto de uno ya registrado (en la base o en una fila anterior que sí se importa), pero se le parece: uno contiene al otro como palabras completas ("Huejutla" y "Huejutla de Reyes"), o su similitud de trigramas (`pg_trgm`) es de 0.5 o más. Avisa porque el municipio sirve para repartir bloques (RF-INS-05). No corrige el texto: "Tampico" y "Tampico Alto" son municipios distintos. |
| `grupo_parecido` **[PROPUESTA]** | Lo mismo con el grupo, que sirve para no poner dos parejas del mismo grupo en un bloque (CA-20). |

Dos valores con el mismo texto normalizado ("Semillero Huasteco del Río" y "Semillero Huasteco del Rio") no avisan: la base ya los trata como el mismo (columnas `*_norm`).

El importador **no calcula la categoría** ni avisa de ella: lo hace la mesa al registrar (RF-INS-06, RF-INS-07). Tampoco revisa la mesa ni la tarjeta, que no existen en el pre-registro.

## 5. Qué hace el importador

| Resultado | ¿Se importa? | Qué pasa |
|---|---|---|
| **Válida** | Sí | Crea la pareja y sus dos integrantes. |
| **Dudosa** | Sí | Igual que una válida. El reporte la lista con sus avisos para que el ADT la revise, y la mesa vuelve a avisar al registrarla. |
| **Duplicada** | No | No cambia nada. El reporte dice con qué fila o pareja coincide. |
| **Con error** | No | El reporte da la fila, la columna y el motivo. Se corrige la respuesta (o el CSV) y se vuelve a importar; la pareja también puede registrarse en la mesa sin pre-registro (RF-INS-03). |
| **Archivo con error** | Ninguna fila | `codificacion_invalida`, `columna_faltante`, `columna_repetida`, `archivo_demasiado_grande` o un archivo sin filas de datos. |

**La pareja que crea:** `estado_inscripcion = preregistrada`, `origen_registro = preregistro` y `estado = activa`. No tiene tarjeta, folio, mesa, categoría (vigente ni calculada), promedio ni diferencia de edad, ni capturador (`registrada_por` nulo): todo eso lo completa la mesa al registrarla (RF-INS-03 a RF-INS-13). Sus integrantes van en las posiciones 1 y 2, con su edad, sin categoría por edad y con todas las marcas de documentos y la firma de tutor en `false`.

**Clave de importación:** SHA-256 de `marca temporal | nombre normalizado del integrante 1 | nombre normalizado del integrante 2`, en el orden de la fila. Cada exportación de la misma respuesta da la misma clave, así que reimportar no duplica (RF-INS-01, CA-13). Si la marca temporal llegara en otro formato (por ejemplo, exportando desde la hoja de cálculo en lugar del formulario), la clave cambiaría, pero la fila caería en `reenvio`.

- La clave debe ser **única en la base** por concurso (AGENTS.md §8: la integridad va en la base).
- No puede guardarse en `parejas.idempotency_key`: su índice único es por `registrada_por`, que en una importación es nulo, y un índice único de PostgreSQL no compara nulos.
- Dónde vive (la tabla `preregistros` prevista en `DATABASE.md` §11 o una columna nueva) lo decide la tarea del importador.

**Nunca modifica ni inactiva parejas que ya existen.** Si una respuesta cambia en Google después de importarla, su pareja no cambia; si una respuesta desaparece del CSV, su pareja sigue. Las correcciones se hacen en la mesa.

**Dos pasos, una transacción.** Validar no guarda nada y devuelve el reporte. Al confirmar, el sistema vuelve a validar contra la base, porque la mesa u otra importación pudieron crear parejas entretanto. Después importa las válidas y las dudosas en **una sola transacción**: entran todas o ninguna. Usa un bloqueo por concurso para que dos importaciones simultáneas no creen la misma pareja.

**Bitácora:** una entrada por importación confirmada (`preregistro.importacion`) con quién, cuándo, nombre y SHA-256 del archivo, y cuántas filas hubo de cada resultado. **Sin nombres ni otros datos personales.**

**[PROPUESTA] El archivo no se guarda:** trae datos de menores (RN-07). Entre validar y confirmar, no queda en disco: la confirmación vuelve a recibir el archivo y se compara su SHA-256 con el que se validó. Sus filas tampoco van a los logs.

**Quién importa:** el ADT (matriz del SRS §7, M03: "C (importar CSV)"). Ver §7 sobre el ENC.

## 6. Ejemplo y resultado esperado

[`api/tests/fixtures/preregistro/preregistro-ejemplo.csv`](../api/tests/fixtures/preregistro/preregistro-ejemplo.csv) tiene 20 parejas inventadas (filas 2 a 21). El resultado esperado al importarlo en un concurso sin parejas es:

| Fila | Caso | Resultado | Motivo |
|---|---|---|---|
| 2 | Infantil (8 y 10), "Huejutla de Reyes" | Válida | |
| 3 | Acentos y eñes (Peña Ordóñez, Muñoz Ibáñez) | Válida | |
| 4 | Apellido materno vacío en los dos integrantes | Válida | |
| 5 | Edades 6 y 7 (edad mínima), sin grupo | Válida | |
| 6 | Edades 5 y 8 | Con error | `edad_fuera_de_rango` (integrante 1) |
| 7 | Edades 17 y 18 | Válida | La mesa calculará Adulto |
| 8 | Edades 12 y 19 | Dudosa | `diferencia_edad` (7 años) |
| 9 | Espacios dobles y en los extremos, edad `" 28 "` | Válida | Se limpian los espacios |
| 10 | Mayúsculas mezcladas ("jOSÉ luis", "RAMÍREZ"); edades 45 y 41 | Válida | Se guardan como vienen; una diferencia de 4 no avisa |
| 11 | "Huejutla" y "Semillero Huasteco del Rio" (sin acento) | Dudosa | `municipio_parecido` con la fila 2; el grupo normalizado es el mismo y no avisa |
| 12 | Copia exacta de la fila 3 | Duplicada | `ya_importada` (fila 3) |
| 13 | Mismos integrantes y estilo que la fila 4, otra marca temporal | Duplicada | `reenvio` (fila 4) |
| 14 | Municipio y apellido paterno del integrante 2 vacíos | Con error | `campo_obligatorio` (2 columnas) |
| 15 | Edad "doce" | Con error | `edad_invalida` (integrante 1) |
| 16 | Comillas en el grupo; coma y salto de línea en observaciones | Válida | |
| 17 | Sin teléfono | Válida | |
| 18 | Estilo "Huasteco" | Con error | `estilo_desconocido` |
| 19 | Adulto (52 y 50), teléfono con `+52` | Válida | |
| 20 | Juvenil (13 y 16) | Válida | |
| 21 | El integrante 1 es el mismo de la fila 19, con otra pareja y otro estilo | Dudosa | `nombre_duplicado` (fila 19) |

- **Primera importación:** 11 válidas y 3 dudosas (14 parejas y 28 integrantes creados), 2 duplicadas y 4 con error.
- **Segunda importación del mismo archivo:** ninguna pareja creada; 16 duplicadas (15 `ya_importada` y 1 `reenvio`) y las mismas 4 con error (CA-13).

## 7. Pendientes

1. **Formato real de la exportación.** Antes de implementar el importador, hay que exportar el formulario real con respuestas inventadas y confirmar los encabezados, el formato de la marca temporal, el uso de comillas, el fin de línea y si llega en `.zip`. El ejemplo de `api/tests/fixtures/preregistro/` es sintético.
2. **Copia para el participante.** La "hoja de pre-registro" es un documento que la pareja lleva a la mesa (RF-INS-10). Google Forms solo envía una copia de las respuestas si recopila el correo, lo que añade la columna "Dirección de correo electrónico" y un dato personal más. ¿Se recopila el correo o la pareja imprime la confirmación de otra forma?
3. **Aviso de privacidad:** texto (SRS §10, pendiente 13) y si su aceptación es una pregunta obligatoria (añadiría una columna).
4. **Teléfono:** ¿obligatorio en el formulario? En la base y en el alta es opcional.
5. **Edad o fecha de nacimiento:** el SRS pide la edad (RF-INS-05); si se decide usar la CURP (SRS §10, pendiente 6), cambian las preguntas 8 y 12.
6. **Menor de 6 años:** se propone `edad_fuera_de_rango` (error, como en el alta). Si se implementa la excepción de ENC (RF-INS-06 y SRS §10, pendiente 4, ambos **[SUPUESTO]**), podría importarse como dudosa.
7. **Reenvío del formulario:** se propone no importarlo (`reenvio`), para no dejar una pareja de más en la lista de "No se presentó" (RF-INS-02). La alternativa es importarlo como dudosa con `nombre_duplicado`. Con la propuesta, una corrección hecha en el segundo envío se pierde y la hace la mesa.
8. **Mismas dos personas en otro estilo:** hoy queda dudosa (`nombre_duplicado` en los dos integrantes). RF-INS-12 dice que una pareja está en un solo estilo, pero no si las mismas personas pueden inscribirse dos veces.
9. **Quién importa:** RF-INS-01 dice "ADT (o ENC)", pero en la matriz del SRS §7 el ENC no tiene "C" en M03. Hay que corregir uno de los dos.
10. **Mayúsculas:** se propone guardarlas como vienen. La alternativa es convertir nombres a formato de nombre propio, con cuidado de partículas como "de la".
11. **Nombres sin letras** (por ejemplo, "12345"): sigue abierto, igual que en el alta de la mesa.
12. **Umbral de "parecido":** 0.5 es un punto de partida que se calibra con datos reales. En el ejemplo, dos grupos distintos que comparten una palabra ("Huapangueros de la Loma" y "Pequeños Huapangueros") tienen 0.42.
13. **Esquema de la importación:** dónde vive la clave de importación (§5) y si cada pareja guarda de qué importación salió. Llega con la tarea del importador.
14. **SRS:** al aprobar este contrato, RF-INS-01 debe enlazarlo y el pendiente 1 del SRS (§10) quedar resuelto. Conviene hacerlo después de integrar el PR #6, que también cambia la versión y el historial del SRS.
