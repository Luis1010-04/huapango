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

## 7. Pendientes

1. **Formato real de la exportación.** Antes de implementar el importador, hay que exportar el formulario real con respuestas inventadas y confirmar los encabezados, el formato de la marca temporal, el uso de comillas, el fin de línea y si llega en `.zip`. El ejemplo de `api/tests/fixtures/preregistro/` es sintético.
2. **Copia para el participante.** La "hoja de pre-registro" es un documento que la pareja lleva a la mesa (RF-INS-10). Google Forms solo envía una copia de las respuestas si recopila el correo, lo que añade la columna "Dirección de correo electrónico" y un dato personal más. ¿Se recopila el correo o la pareja imprime la confirmación de otra forma?
3. **Aviso de privacidad:** texto (SRS §10, pendiente 13) y si su aceptación es una pregunta obligatoria (añadiría una columna).
4. **Teléfono:** ¿obligatorio en el formulario? En la base y en el alta es opcional.
5. **Edad o fecha de nacimiento:** el SRS pide la edad (RF-INS-05); si se decide usar la CURP (SRS §10, pendiente 6), cambian las preguntas 8 y 12.
