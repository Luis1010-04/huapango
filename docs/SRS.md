# SRS — Sistema de Gestión de Concursos de Huapango

**Especificación de Requerimientos de Software · Versión 1.7 (borrador para revisión)**
Primer caso de uso: XLII Concurso Nacional de Huapango Profesional, Nicolás Flores, Hidalgo, 5 y 6 de febrero de 2027.
Autor del producto: Luis (administrador técnico). Fecha: 28-nov-2026.

> **La convocatoria 2027 es la fuente de verdad** para reglas del concurso (categorías, documentos, cuota, premios, rubros). Este SRS es la fuente de verdad del sistema. Si `REQUERIMIENTOS.md`, `ARQUITECTURA.md` o `DISENO.md` lo contradicen, manda este SRS. Lo marcado **[SUPUESTO]** no está confirmado y debe validarse.

---

## 1. Introducción

### 1.1 Propósito
Sustituir las tarjetas de papel, las sumas a mano y las edecanes que corren entre mesas por un sistema que gestiona inscripción y pago, recibe las calificaciones de los jurados, calcula, ordena y propone quién avanza, y deja todo auditable.

### 1.2 Alcance del MVP
- Funciona en **red local sin internet**: laptop con Windows como servidor, router, y tabletas o celulares como clientes.
- Cubre importación del pre-registro, inscripción, caja, armado automático de bloques con autorización, calificación por hoja de bloque, auditoría, reuniones de evaluación, fases de premiación, pantallas de escena y pública, reportes imprimibles, certificados (CSV) y respaldos.
- Diseñado para reutilizarse en otros concursos mediante configuración (categorías, estilos, rubros, premios, cuota).
- **Fuera del MVP:** HTTPS, escaneo de QR, impresión automática de certificados (se entrega CSV), gestión de los tríos de amenización musical, guardado de copias digitales de documentos.

### 1.3 Definiciones
| Término | Significado |
|---|---|
| Pareja | Dos integrantes que bailan juntos. Se inscribe en **una** categoría y **un** estilo. |
| Pre-registro | Registro en línea (Google Forms). Llega al sistema como CSV, **sin número de tarjeta**. |
| Tarjeta | Tarjeta física preimpresa con el número de pareja. Se asigna en la mesa. |
| Estilo | Tamaulipeco, Veracruzano, Queretano, Hidalguense, Potosino, Poblano (configurable). |
| Categoría | **Infantil** (6 a 12), **Juvenil** (13 a 17), **Adulto** (18 en adelante). Edades cumplidas al día del concurso. Configurable por concurso. |
| Mesa | Puesto de inscripción. **Una mesa por categoría** (3 mesas). |
| Caja | Puesto donde se verifica y se recibe el pago de la cuota. |
| Bloque | Grupo de parejas que suben y bailan a la vez. Tamaño **variable**. Lo arma el sistema y debe estar **autorizado** por el Auditor y el Encargado de evento antes de llamarse. |
| Hoja de bloque | Una hoja por jurado y por bloque, con una fila por pareja y una columna por rubro. |
| Ronda | Todas las eliminatorias de todos los estilos, o todas las semifinales, etc. |
| Reunión de evaluación | Pausa pactada al terminar cada ronda donde se revisan datos y se decide quién pasa. |
| Grupo / municipio | Origen de la pareja. **Municipio obligatorio**; grupo opcional (se espera que todos lo indiquen). Se usan para repartir bloques. |
| Borrado lógico | Cambiar el estado a inactivo; nunca se elimina físicamente. |

---

## 2. Operación del evento

### 2.1 Fases del concurso
1. **Preparación:** configuración, usuarios, importación del pre-registro, armado de mesas.
2. **Inscripción y pago:** mesas por categoría y caja, a partir del inicio (16:00 del primer día). Solo parejas **pagadas** pueden entrar a bloques.
3. **Eliminatorias**, estilo por estilo y en secuencia (los bloques los arma el sistema y los autorizan AUD y ENC antes de llamarse) (ej. queretano 8 bloques, veracruzano 8, tamaulipeco 8, potosino 4, poblano 6, hidalguense 8). Los jurados califican; **no se decide nada** todavía.
4. **Reunión de evaluación 1:** se cuenta, se audita y se decide quién pasa a semifinal.
5. **Semifinales**, estilo por estilo, empezando por el primero que se llamó.
6. **Reunión de evaluación 2:** se decide quién pasa a la final.
7. **Final por estilo y categoría:** se determina el **1.er lugar de cada estilo en cada categoría** (6 estilos × 3 categorías = 18 ganadores).
8. **Campeón de campeones, uno por categoría:** bailan los seis ganadores de estilo de esa categoría. Salen 3 campeones (infantil, juvenil, adulto).
9. **Cierre:** resultados finales, resumen de premios, CSV de certificados, respaldo final.

Solo se premia lo que dice la convocatoria. El evento dura dos días (5 y 6 de febrero); el reparto de fases por día es configurable **[PENDIENTE]**. Las rondas finales pueden ocurrir de madrugada: las sesiones no deben caducar por inactividad (configurable).

### 2.2 Ciclo de un bloque
1. El organizador de escena **llama un bloque ya autorizado**. Las pantallas de jurados, de maestros de ceremonia y la pantalla pública se actualizan; la pública muestra además el bloque siguiente.
2. Las parejas suben, se acomodan, saludan al jurado. Sin cronómetro: lo decide la dirección en vivo.
3. El organizador **pasa lista** (marca presentes). Una ausente queda *no presentada*, con motivo. Si llega a tiempo, se reactiva (solo ORG, con registro).
4. Suena un trío en vivo: **una sola pieza** por bloque (o dos, según criterio), con **una única evaluación**.
5. Cada jurado llena su hoja de bloque (todas las parejas a la vez) y la **envía una sola vez**.
6. El organizador verifica que llegaron todas las hojas. El auditor revisa en vivo.
7. El bloque queda **Calificado** y el organizador llama al siguiente.

### 2.3 Estados
- **Bloque:** Borrador (propuesta del sistema) → **Autorizado** (AUD + ENC) → Llamado → En calificación → Calificado → Auditado → Decidido. Un bloque no autorizado no aparece en ninguna pantalla.
- **Hoja de jurado:** Vacía → Parcial → Enviada → Auditada. Una hoja enviada solo se modifica por corrección autorizada, **antes** de que el resultado quede decidido.
- **Inscripción:** Pre-registrada (sin número) → Registrada (con tarjeta) → Documentos verificados → Hoja impresa → Confirmada (firmada) → **Pagada**. Una pre-registrada que no llega permanece sin número.
- **Pareja en competencia:** Pagada = *Activa* → (No presentada | Eliminada de la competencia | Ganadora). Inactivo es un estado, nunca un borrado.

---

## 3. Roles y mínimo privilegio

Principio: **todo está prohibido por defecto**. Cada rol solo ve y hace lo que su trabajo exige, y esto se valida **en el servidor**.

| # | Rol | Quién es | Hace |
|---|---|---|---|
| 1 | **Administrador técnico (ADT)** | Luis | Instala, configura la plataforma, crea usuarios y PIN, importa el CSV del pre-registro, restaura respaldos, resuelve fallas. No decide sobre el concurso. |
| 2 | **Encargado de evento (ENC)** | Jefe del evento en lo físico | Coordina jurados y bloques. **Autoriza bloques con AUD.** Decide excepciones: reabrir bloque, reactivar pareja, anular un pago. Visto bueno final en la revisión general. |
| 3 | **Organizador de escena (ORG)** | Control de escena | Genera y ajusta bloques con parejas pagadas (antes de autorizarlos), llama bloques autorizados, pasa lista, verifica llegada de hojas, avanza al siguiente. No acepta resultados. |
| 4 | **Auditor (AUD)** | Persona aparte | Ve **todas las parejas registradas** (filtros por categoría y estilo) y los bloques armados, imprime reportes, **autoriza bloques junto con ENC**, revisa hojas en vivo y, en las reuniones de evaluación, acepta o corrige la lista de quien avanza. **Nunca modifica una calificación.** |
| 5 | **Jurado (JUR)** | Jueces | Califica la hoja de su bloque **sin ver nombres** (solo número de tarjeta), la envía **una sola vez** y consulta sus hojas previas en solo lectura. No corrige ni solicita correcciones. |
| 6 | **Maestro de ceremonia (MC)** | Conductores | Pantalla de solo lectura: estilo, categoría, número de bloque y municipio o grupo de cada pareja. **Sin nombres.** |
| 7 | **Capturador de mesa (CAP)** | Inscripción | Inscribe parejas en **su mesa (una categoría)**, eligiendo el estilo en el formulario. |
| 8 | **Cobrador / Caja (COB)** | Caja | Busca la pareja por número, verifica sus datos y registra el pago. No edita datos de la pareja. |
| — | **Pantalla pública / invitados** | Proyector y público | Sin login, por enlace. Muestra las parejas en tarima y las del bloque siguiente (solo bloques autorizados). |

Separación de funciones: quien controla la escena (ORG) no acepta resultados (AUD/ENC). Quien captura (CAP) no cobra (COB), y quien cobra no edita datos. ADT no participa en decisiones del concurso. Edecanes y parejas no son usuarios.

---

## 4. Módulos

### Antes y al inicio del evento
- **M01 Configuración del concurso:** estilos, categorías y rangos de edad, fecha de corte de edad, rubros (orden y pesos), cuota, tamaño de bloque por defecto, parejas que pasan por bloque, tabla de premios.
- **M02 Usuarios y accesos:** ocho roles, PIN, mesas, tokens.
- **M03 Inscripciones:** importación del pre-registro y tres mesas por categoría (ver 5.3).
- **M16 Caja y pago:** verificación y cobro por número de pareja (ver 5.4).
- **M04 Armado de bloques:** el sistema los genera por estilo y categoría con reparto aleatorio y restricciones; AUD y ENC los autorizan.

### Durante el evento
- **M05 Control de escena.**
- **M06 Panel del jurado:** hoja completa del bloque.
- **M07 Pantalla del maestro de ceremonia.**
- **M08 Captura de papel (respaldo).**

### Resultados
- **M09 Auditoría:** en vivo y revisión general.
- **M10 Cálculo y ranking.**
- **M11 Reunión de evaluación.**
- **M12 Fases de premiación:** semifinal, final por estilo y categoría, campeón de campeones por categoría.

### Transversales
- **M13 Respaldo y bitácora.**
- **M14 Pantalla pública / invitados:** parejas en tarima y bloque siguiente.
- **M15 Certificados (CSV por integrante).**
- **M17 Reportes e impresión:** padrón filtrable, listados de bloques, resumen de premios y corte de caja.

---

## 5. Requerimientos funcionales

### 5.1 Configuración (M01)
- RF-CFG-01 Rubros, pesos, escala, estilos y categorías son editables por el comité antes del evento. Rubros 2027, en este orden: Vestuario, Autenticidad, Coreografía, Precisión, Ritmo, Proyección escénica.
- RF-CFG-02 Tamaño de bloque por defecto y cuántas pasan por bloque se definen en la junta previa y se guardan como parámetros.
- RF-CFG-03 Al abrir el primer bloque, la configuración queda bloqueada; solo ENC puede reabrirla, con motivo.
- RF-CFG-04 **Tabla de premios** configurable por categoría: monto del 1.er lugar por estilo y monto adicional del campeón de campeones. Valores 2027: Infantil $5,000 y +$10,000; Juvenil $10,000 y +$15,000; Adulto $20,000 y +$30,000. El sistema calcula la bolsa (6 estilos × 3 categorías + 3 adicionales) y la compara con la anunciada ($265,000) para detectar errores de captura.
- RF-CFG-05 Fecha de corte de edad (5-feb-2027), cuota por pareja ($300) y rangos de edad por categoría.
- RF-CFG-06 Las fases opcionales (por ejemplo "campeón de estilo mixto" o una categoría Pequeños) existen para otros concursos y están **desactivadas** en 2027.

### 5.2 Usuarios (M02)
- RF-USR-01 ADT crea cuentas y PIN. Cada rol tiene permisos fijos.
- RF-USR-02 Sesión por dispositivo; la inactividad es configurable y se **desactiva en fases nocturnas y en pausas de evaluación**: el jurado solo se reconecta.
- RF-USR-03 Cada acción se asocia a usuario, dispositivo y hora.

### 5.3 Inscripciones (M03)

**Pre-registro**
- RF-INS-01 **Solo el ADT gestiona el alta masiva:** importa el CSV exportado de Google Forms. Ningún otro rol, tampoco ENC, puede importarlo. Cada fila crea una pareja en estado *Pre-registrada*, **sin número de tarjeta**. La importación es repetible sin duplicar y reporta filas con error o dudosas. **[PENDIENTE: ejemplo del CSV para fijar columnas]**.
- RF-INS-02 Las pre-registradas **no consumen números**. Si una pareja no llega, queda sin número y aparece en una lista de "No se presentó".
- RF-INS-03 En la mesa, el CAP **busca la pareja por nombre**, y el sistema precarga sus datos. Se admite también inscribir una pareja sin pre-registro **[SUPUESTO]**.

**Mesas por categoría**
- RF-INS-04 Hay **una mesa por categoría** (Infantil, Juvenil, Adulto). El CAP inicia sesión en su mesa. **El estilo se elige en el formulario** (o viene del pre-registro). Menos mesas, menos personal.
- RF-INS-05 Por integrante: **nombre en tres campos** (nombres, apellido paterno y apellido materno; el materno es **opcional**, los otros dos obligatorios) y edad (al día del concurso). El nombre completo son los tres campos juntos, sin hueco si falta el materno. Por pareja: estilo, **municipio (obligatorio)**, **grupo (opcional)**, teléfono, observaciones. **Municipio y grupo son texto libre**, normalizados internamente (sin acentos ni mayúsculas) y con sugerencias de los valores ya capturados, para reducir variantes de escritura. La fecha de nacimiento no se captura **[PENDIENTE: ¿usar CURP para derivar la edad?]**.
- RF-INS-06 **Regla de categoría.** El sistema calcula la categoría de cada integrante y el promedio de la pareja. Si alguno excede el límite de la categoría del promedio, **se toma la categoría del integrante mayor** y se muestra aviso (ej. 16 y 18 años → Adulto). En la práctica, la categoría de la pareja es la del integrante de mayor edad. Menores de 6 años no se aceptan salvo autorización de ENC con motivo **[SUPUESTO]**.
- RF-INS-07 Si la categoría registrada de la pareja (la calculada o, si el CAP la cambió, la elegida) **no coincide con la mesa**, el sistema avisa de forma visible: "Esta pareja corresponde a Adulto, llévala a la mesa Adulto".
- RF-INS-08 El CAP puede **cambiar la categoría**, **solo hacia categorías superiores** (por rango de edad: Infantil, Juvenil, Adulto); **bajarla requiere al ENC**. Es **obligatorio** escribir una observación. Elegir la misma categoría calculada no cuenta como cambio: queda *sistema* y no se guarda la observación. Se guarda `origen_categoria` = *sistema* o *capturador*, con la categoría original, quién y cuándo.
- RF-INS-09 Aviso (no bloquea) si la diferencia de edad entre integrantes supera **4 años** (configurable).
- RF-INS-10 **Documentos por integrante, según su categoría de edad:**
  - Infantil y Juvenil: copia de acta de nacimiento, CURP y fotografía tamaño infantil.
  - Adulto: copia de INE y fotografía tamaño infantil.
  El sistema muestra la lista correspondiente y el CAP marca cada documento como recibido. **No se guardan copias digitales**; solo la marca de "entregado". La hoja de pre-registro no es un documento requerido y el sistema no la marca.
- RF-INS-11 Todo integrante menor de 18 requiere firma de tutor.
- RF-INS-12 Una pareja está en una sola categoría y un solo estilo. El sistema avisa de nombres duplicados en **todas** las mesas, y también si los dos integrantes de la misma pareja tienen el mismo nombre completo (sin distinguir acentos ni mayúsculas). Ningún aviso bloquea el alta.
- RF-INS-13 **Tarjetas preimpresas:** el CAP toma una, **teclea su número** y el sistema lo liga a la pareja. Protecciones: rechaza un número que ya esté asignado a una pareja activa o que sea de la reserva central (informa el error y **no registra** la pareja); acepta cualquier otro número libre, aunque sea del rango de otra mesa, con un aviso que no bloquea si no es del rango de su mesa (`tarjeta_fuera_de_rango`); muestra el número en grande para confirmar.
- RF-INS-14 Las tarjetas preimpresas se reparten por **rangos por mesa**: Infantil 1–250, Juvenil 251–500, Adulto 501–750, con **reserva central** 751–800 asignable solo por ENC. El rango es solo para repartir las tarjetas: el sistema no impide que una mesa use un número de otra, solo lo avisa (RF-INS-13). Total esperado: 750 (250 por categoría). Un número solo puede estar asignado a una pareja activa. Al darse de baja una pareja, su número queda libre en el sistema, pero por regla operativa no se reasigna a otra pareja salvo decisión de ENC con motivo registrado.
- RF-INS-15 Se imprime la **hoja de confirmación y pago** (PDF generado al momento, buscando la pareja por **folio**) (2 copias por defecto: participante y archivo). Lleva datos, estilo, categoría y su origen, número de tarjeta, cuota a pagar, la leyenda "verifica la ortografía de tu nombre" y espacio de firma. Al firmar, pasa a *Confirmada*.
- RF-INS-16 ENC revisa las categorías cambiadas a mano (filtro) antes de armar bloques.

### 5.4 Caja y pago (M16)
- RF-CAJ-01 COB **busca la pareja por número de tarjeta** (también por nombre) y ve sus datos en solo lectura.
- RF-CAJ-02 Si los datos tienen error, COB usa **"Devolver a mesa"** con motivo; el CAP corrige y queda registro.
- RF-CAJ-03 COB marca **Pagado**: monto (cuota configurable, $300), folio de recibo, fecha y hora, usuario. El pago es **presencial**; el sistema no maneja datos bancarios.
- RF-CAJ-04 **Solo una pareja pagada entra a bloques.** ORG ve el estado de pago al armar bloques. Una excepción (por ejemplo cortesía) la autoriza ENC con motivo **[SUPUESTO]**.
- RF-CAJ-05 Anular un pago solo lo hace ENC, con motivo (borrado lógico, queda historial).
- RF-CAJ-06 **Corte de caja:** total cobrado por cobrador y por día, con lista de folios, para cuadrar el efectivo.

### 5.5 Armado de bloques (M04)
- RF-BLQ-01 **El sistema arma los bloques** por estilo y categoría (eliminatorias, semifinal y final). El bloque de campeón de campeones mezcla los estilos de una categoría. Solo parejas **pagadas y activas**.
- RF-BLQ-02 **Reparto aleatorio con restricciones:** (a) no se agrupan **números de tarjeta consecutivos** (las parejas que se inscriben juntas reciben números seguidos); (b) **no hay más de una pareja del mismo grupo en un bloque**; (c) se evita en lo posible repetir municipio. La distancia mínima entre números y el máximo por grupo son configurables.
- RF-BLQ-03 Si una restricción no puede cumplirse (por ejemplo, un grupo con más parejas que bloques), el sistema coloca lo mínimo posible y **muestra la advertencia** en el borrador.
- RF-BLQ-04 Cada generación guarda su **semilla aleatoria** y queda registrada; el sistema conserva el historial de borradores. Regenerar un borrador antes de autorizar es posible y queda en bitácora, para evitar que se elija un reparto por conveniencia.
- RF-BLQ-05 El tamaño es variable por bloque. El sistema propone con el valor por defecto; ORG lo ajusta con motivo y registro del valor anterior. Un bloque con menos parejas no genera error.
- RF-BLQ-06 **Autorización:** un bloque requiere la aprobación de **AUD y ENC** para pasar de *Borrador* a *Autorizado*. Cualquier cambio posterior lo regresa a *Borrador*. Solo bloques autorizados pueden llamarse y mostrarse en pantallas.
- RF-BLQ-07 El número de parejas que pasan por bloque viene de la configuración y es editable con motivo. **No es editable una vez que el bloque empezó a calificarse.**
- RF-BLQ-08 Si hay empate en la frontera, el sistema **no decide**: marca "por resolver".

### 5.6 Control de escena (M05)
- RF-ESC-01 ORG llama un bloque **autorizado**; las pantallas JUR, MC y pública se actualizan solas.
- RF-ESC-02 ORG marca parejas presentes; una ausente queda *no presentada* con motivo corto y sale de la hoja del jurado; se conserva su registro.
- RF-ESC-03 Si llega a tiempo, solo ORG la reactiva, con registro.
- RF-ESC-04 ORG ve cuántas hojas llegaron (sin ver sus valores) y avanza solo con todas recibidas, o con excepción autorizada por ENC.
- RF-ESC-05 Sin cronómetros obligatorios.
- RF-ESC-06 Incidencias libres se registran en bitácora **[SUPUESTO]**.

### 5.7 Panel del jurado (M06)
- RF-JUR-01 Pantalla = hoja completa: **filas por pareja** identificadas **solo por el número de tarjeta** (grande) y **columnas por rubro** (en el orden configurado), más total. **No se muestran nombres, municipio ni grupo**, para evitar preferencias **[SUPUESTO: tampoco municipio ni grupo]**. El servidor no envía esos datos a este rol.
- RF-JUR-02 Captura **solo números enteros**. El total por fila se calcula al instante.
- RF-JUR-03 El jurado llena celdas en cualquier orden; se guarda automáticamente en el dispositivo y en el servidor.
- RF-JUR-04 Antes de enviar, el sistema muestra celdas vacías o fuera de rango. Cada pareja se califica **una sola vez**: **un solo envío por bloque**, idempotente con folio único.
- RF-JUR-05 Observación opcional por pareja.
- RF-JUR-06 Puede ver sus hojas previas en **solo lectura**.
- RF-JUR-07 **Una hoja enviada no se corrige.** No existe "solicitar corrección" ni apelación.
- RF-JUR-08 Ve qué números están presentes y cuáles no.
- RF-JUR-09 Mismos rubros, escala y pesos para todos.
- RF-JUR-10 Si hay falla de red, las capturas se guardan y se envían al volver; hay respaldo en papel.

### 5.8 Maestro de ceremonia (M07)
- RF-MC-01 Muestra únicamente: **estilo, categoría, número de bloque** y, por pareja, su **municipio o grupo** (con el número de tarjeta **[SUPUESTO]**). Ej.: "Hidalguense · Infantil · Bloque 3".
- RF-MC-02 **No muestra nombres**, calificaciones, ranking, hojas recibidas ni quién pasa. Sin controles.

### 5.9 Captura de papel (M08)
- RF-PAP-01 Si falla una tableta, un capturador transcribe la hoja física; queda marcada como "capturada de papel" con quién la pasó. Se revisa por AUD.

### 5.10 Auditoría (M09)
- RF-AUD-01 **En vivo:** AUD revisa cada hoja conforme llega, con alertas por faltantes, fuera de rango o valores atípicos.
- RF-AUD-02 **Revisión general:** al terminar las eliminatorias de todos los estilos, AUD y ENC revisan las parejas con puntaje alto que pasarían; el sistema marca empatadas o cercanas a la frontera. **[PENDIENTE: ¿incluye las de la frontera por debajo?]**.
- RF-AUD-03 AUD **no** modifica calificaciones. Puede corregir la lista de quienes avanzan, con motivo.
- RF-AUD-04 AUD ve **todas las parejas registradas** con filtros por categoría, estilo, estado de pago y municipio o grupo, y ve los **bloques que arma el sistema**, antes y después de autorizarlos.
- RF-AUD-05 Una hoja con falla técnica comprobada (ilegible o con pérdida de datos) se trata como excepción por ENC, con acta **[PENDIENTE: confirmar si se permite]**.

### 5.11 Cálculo y ranking (M10)
- RF-CAL-01 Total por rubro = valor × peso; total de la fila por jurado = suma; total de pareja = suma de jurados.
- RF-CAL-02 La tabla de resultados muestra una fila por pareja, columna por jurado, desglose por rubro y marca clara de quienes pasan.
- RF-CAL-03 Empates: se resuelve por prioridad de rubros y/o mayoría de jurados según configuración; si persiste, bloque de desempate (cuenta solo la última ronda). **El sistema no resuelve un empate por defecto.**
- RF-CAL-04 Cálculo con **dos rutas independientes**; si difieren, no deja avanzar.
- RF-CAL-05 Casos de prueba con respuestas conocidas se corren antes del evento; el simulacro compara con cálculo manual.

### 5.12 Reunión de evaluación (M11)
- RF-REU-01 Fase propia al final de cada ronda. Pantalla de jurados: "Pausa, nada que calificar".
- RF-REU-02 El sistema presenta la **propuesta completa** (quién pasa, dudosas remarcadas). AUD y ENC la **aceptan o corrigen**; el registro guarda asistentes, casos, decisión y motivo.
- RF-REU-03 Sin decisión registrada, una pareja "por resolver" no entra a la siguiente fase.
- RF-REU-04 Reuniones: tras eliminatorias, tras semifinales, y tras la final por estilo y categoría, para confirmar los 18 ganadores antes del campeón de campeones **[SUPUESTO]**.

### 5.13 Premiación (M12)
- RF-PRE-01 Cadena 2027: eliminatorias → semifinal → **final por estilo y categoría (1.er lugar)** → **campeón de campeones por categoría**.
- RF-PRE-02 El sistema arma cada fase a partir de los ganadores de la anterior; una persona confirma.
- RF-PRE-03 **Solo se premia lo indicado en la convocatoria.** El sistema calcula el **resumen de premios a entregar** (ganador, monto) a partir de la tabla de RF-CFG-04.
- RF-PRE-04 El fallo es **inapelable**: **no existe apelación ni solicitud de revisión de calificaciones**. Solo una falla técnica comprobada puede tratarse por excepción de ENC, con acta **[PENDIENTE]**.

### 5.14 Respaldo y bitácora (M13)
- RF-RES-01 Bitácora encadenada por hash, pendiente de implementar (ver DATABASE.md §10); las hojas nunca se borran; una corrección crea un registro nuevo con motivo.
- RF-RES-02 Respaldos: disco, bitácora JSONL, copia USB cada 60 s, impresión de cada hoja, laptop de reserva, UPS.

### 5.15 Pantalla pública / invitados (M14)
- RF-PUB-01 Sin login (enlace). Es la misma vista para público e invitados.
- RF-PUB-02 Muestra **las parejas que están en tarima** y las **del bloque siguiente**, solo de bloques **autorizados** por AUD y ENC. Sin nombres **[SUPUESTO]**: número de tarjeta y municipio o grupo.
- RF-PUB-03 Muestra "Pausa" en las reuniones de evaluación. **No muestra calificaciones**; mostrar resultados decididos queda como opción **[PENDIENTE]**.

### 5.15b Reportes e impresión (M17)
- RF-REP-01 Padrón de parejas imprimible, filtrable por categoría, estilo, municipio o grupo y estado de pago.
- RF-REP-02 Listado de bloques (borrador o autorizados), por estilo y categoría, imprimible.
- RF-REP-03 Resumen de premios a entregar y corte de caja.
- RF-REP-04 Cada impresión queda en bitácora (quién y cuándo).

### 5.16 Certificados (M15)
- RF-CER-01 CSV (UTF-8 con BOM, compatible con Excel) con **una fila por integrante** (cada pareja genera dos).
- RF-CER-02 Columnas: nombre completo, número de pareja, categoría, origen de categoría, estilo, municipio o grupo, tipo de certificado, lugar.
- RF-CER-03 Tipos: **participación** (todos), **1.er lugar de estilo y categoría** y **campeón de campeones**. Firma predefinida; los ganadores llevan otro formato.
- RF-CER-04 La impresión se hace después con combinación de correspondencia o macro (entregable aparte).

---

## 6. Reglas de negocio, borrado lógico y trazabilidad
- RN-01 **Nada se borra físicamente.** Parejas, bloques, hojas, usuarios, pagos y configuraciones cambian de estado con fecha, usuario y motivo (el registro de fecha, usuario y motivo queda en la bitácora).
- RN-02 Una pareja que no avanza queda *Eliminada de la competencia*; sus datos siguen para auditoría y certificados.
- RN-03 Solo ENC puede reactivar una pareja o un bloque, o anular un pago, con motivo. Si el número de la pareja ya está asignado a otra pareja activa, ENC asigna un número libre (de preferencia de la reserva) con motivo, y queda en bitácora.
- RN-04 Los cambios de categoría, tamaño de bloque, pasan por bloque, pagos y reactivaciones guardan valor anterior y nuevo.
- RN-05 La configuración se bloquea al abrir el primer bloque.
- RN-06 Sin pago no hay bloque. Sin número de tarjeta no hay pago.
- RN-07 Se guardan solo las marcas de documentos recibidos, no copias. Se informa un aviso de privacidad por tratarse de datos de menores.

---

## 7. Matriz de permisos (mínimo privilegio)

Leyenda: **V** ver · **C** crear/capturar · **E** editar · **A** aprobar/aceptar · **S** solicitar · **—** sin acceso.

| Módulo | ADT | ENC | ORG | AUD | JUR | MC | CAP | COB |
|---|---|---|---|---|---|---|---|---|
| M01 Configuración | V,E | V,E (con motivo) | V | — | — | — | V (solo lo que necesita la captura: estilos, categorías, rangos de edad, cuota y su mesa) | — |
| M02 Usuarios y accesos | C,E | V | — | — | — | — | — | — |
| M03 Inscripciones | C (importar CSV; no ve las parejas) | V,E,A (todas las mesas, también inactivas) | V (todas las mesas, perfil reducido) | V (todas las mesas, también inactivas; filtros, imprime) | — | — | V,C,E (su mesa) | V (todas las mesas, perfil reducido) |
| M16 Caja y pago | — | V,A (anular, excepciones) | V (solo estado de pago) | V | — | — | — | C,E (sus cobros) |
| M04 Armado de bloques | — | V,A (autoriza, imprime) | C,E (solo pagadas) | V,A (autoriza, imprime) | — | — | — | — |
| M05 Control de escena | — | V,A (excepciones) | C,E | V | — | — | — | — |
| M06 Panel del jurado | — | — | — | — | V,C (solo su hoja, sin nombres) | — | — | — |
| M07 Pantalla MC | — | — | — | — | — | V | — | — |
| M08 Captura de papel | — | V,A | — | V | — | — | C | — |
| M09 Auditoría | — | V,A (visto bueno final) | — | V,C,A | — | — | — | — |
| M10 Cálculo y ranking | — | V | — (solo estado de hojas) | V | — | — | — | — |
| M11 Reunión de evaluación | — | V,A | — | V,C,A | — | — | — | — |
| M12 Premiación | — | V,A | V | V,A | — | — | — | — |
| M13 Respaldo y bitácora | V,E (restaurar) | V | — | V | — | — | — | — |
| M14 Pantalla pública / invitados | E (enlace) | V | — | — | — | — | — | — |
| M15 Certificados (CSV) | — | V,C | — | V | — | — | — | — |
| M17 Reportes e impresión | — | V,C | V (listado de bloques) | V,C | — | — | — | V,C (su corte de caja) |

**Reglas finas:**
- JUR nunca ve calificaciones de otros jurados, resultados, **nombres, municipio ni grupo**.
- MC no ve nombres ni nada fuera de bloque, estilo, categoría y municipio o grupo.
- ORG no ve valores de las hojas, solo si llegaron o no.
- AUD no modifica calificaciones; si hay hoja errónea, ENC autoriza la corrección.
- COB no edita datos de la pareja; los devuelve a mesa con motivo.
- CAP solo opera en su mesa y no ve pagos. Una pareja de otra mesa no existe para él: el sistema responde como si el folio no estuviera registrado.
- **Consulta de parejas (M03):** las parejas dadas de baja (inactivas) solo las ven ENC y AUD. ENC, AUD y CAP ven la ficha completa; ORG y COB, un **perfil reducido** sin teléfono, observaciones, observación de la categoría, quién registró, documentos ni firma de tutor. ADT, JUR y MC no consultan parejas.
- ADT restaura respaldos pero no decide sobre resultados.
- No hay corrección de hojas enviadas por los jurados. Un bloque solo se muestra en pantallas si AUD y ENC lo autorizaron.

---

## 8. Requerimientos no funcionales
- RNF-01 **Disponibilidad:** 99 % durante el evento, medido. Reconexión automática.
- RNF-02 **Exactitud:** el cálculo debe coincidir con el manual en el 100 % de los casos de prueba.
- RNF-03 **Red:** Wi‑Fi cerrado WPA2/3, IP fija del servidor, HTTP en MVP, acceso por URL.
- RNF-04 **Offline en cliente:** cola local con reenvío idempotente.
- RNF-05 **Usabilidad en tableta:** celdas grandes táctiles, contraste alto, pensado para estar horas sentado.
- RNF-06 **Seguridad:** PIN por usuario, bloqueo por intentos, permisos validados en servidor, bitácora inmutable.
- RNF-07 **Rendimiento:** respuesta menor a 1 s con 10 jurados y 750 parejas.
- RNF-08 **Instalación:** carpeta portátil, servicio de Windows, reserva con copia lista.
- RNF-09 **Auditoría:** cualquier cifra reproducible a mano con las hojas impresas.
- RNF-10 **Datos personales:** se minimizan (sin copias de documentos) y se protegen con acceso por rol.

---

## 9. Criterios de aceptación (selección)
- CA-01 Con 3 mesas capturando a la vez, no se entrega el mismo número de tarjeta.
- CA-02 La pareja de 16 y 18 años se clasifica **Adulto** y el sistema muestra aviso; si se captura en la mesa Juvenil, avisa que debe ir a la mesa Adulto.
- CA-03 Cambiar categoría sin observación es rechazado; con observación queda `origen_categoria = capturador`.
- CA-04 Un bloque de 4 y otro de 8 parejas generan hojas con 4 y 8 filas.
- CA-05 Una hoja enviada no se puede editar y no existe botón ni ruta para solicitar corrección.
- CA-06 La respuesta del servidor a MC no contiene nombres ni calificaciones; la de JUR no contiene nombres, municipio ni grupo (verificado por inspección).
- CA-07 Con una pareja "por resolver", no se arma la siguiente fase sin decisión registrada.
- CA-08 El bloque de campeón de campeones con 6 parejas (una por estilo) no genera advertencia.
- CA-09 El CSV de certificados abre en Excel con acentos y eñes, con 2 filas por pareja.
- CA-10 Cualquier eliminación visible en pantalla deja el registro intacto con estado inactivo.
- CA-11 Sin red por 2 minutos, el jurado sigue capturando y al volver la hoja se sincroniza sin duplicados.
- CA-12 Simulacro: 3 bloques calculados a mano coinciden al 100 % con el sistema.
- CA-13 Importar dos veces el mismo CSV no duplica parejas; las pre-registradas quedan sin número.
- CA-14 Una pareja sin pago no puede asignarse a un bloque; tras marcar Pagado, sí.
- CA-15 COB no puede editar nombres ni edades; "Devolver a mesa" regresa la ficha al CAP.
- CA-16 La tabla de premios 2027 suma $265,000; si se cambia un monto, el sistema muestra la diferencia.
- CA-17 Adulto muestra lista de documentos (INE, foto); infantil y juvenil (acta, CURP, foto).
- CA-18 Corte de caja: la suma de folios por cobrador coincide con el total.

---

- CA-19 El auditor filtra el padrón por categoría y estilo e imprime el listado.
- CA-20 En 100 bloques generados con datos de prueba, ningún bloque tiene números consecutivos ni dos parejas del mismo grupo (cuando es posible); si no es posible, se muestra advertencia.
- CA-21 Un bloque en *Borrador* no aparece en las pantallas de JUR, MC ni pública; tras la autorización de AUD y ENC, sí. Cualquier cambio lo regresa a *Borrador*.
- CA-22 La pantalla pública muestra las parejas en tarima y las del siguiente bloque autorizado.
- CA-23 Regenerar un borrador de bloques deja registro con su semilla.

## 10. Pendientes y supuestos
1. **Ejemplo de CSV de Google Forms** (columnas) para definir la importación.
2. Reparto de fases entre los dos días (5 y 6 de febrero) y hora de cierre de inscripciones.
3. ¿Se aceptan parejas sin pre-registro? **[SUPUESTO: sí]**.
4. Integrante menor de 6 años: **[SUPUESTO: no se acepta salvo autorización de ENC]**.
5. Cortesías o exentos de pago: **[SUPUESTO: los autoriza ENC con motivo]**.
6. ¿Usar la **CURP** para derivar la edad al día del concurso? (reduce errores de captura; requiere aviso de privacidad).
7. **[RESUELTO]** Rangos de tarjetas por mesa: Infantil 1–250, Juvenil 251–500, Adulto 501–750; reserva central 751–800 asignable solo por ENC (ver RF-INS-14).
8. Jurado presidente y quórum si falta un jurado.
9. Alcance de la revisión general: ¿incluye las parejas por debajo de la frontera?
10. Reunión de evaluación tras la final por estilo y categoría **[SUPUESTO]**; registro de incidencias en bitácora **[SUPUESTO]**.
11. Tope de parejas por semifinal y resumen de cuántas pasan por estilo **[PROPUESTA]**.
12. Si los campeones de años anteriores pueden volver a competir: la convocatoria no lo menciona; el sistema no lo restringe.
13. Copias de la hoja de confirmación (2 por defecto) y aviso de privacidad.
14. Plantilla de certificados y macro de impresión: entregable posterior.
15. Jurado: ¿se oculta también municipio y grupo? **[SUPUESTO: sí]**. Maestro de ceremonia: ¿ve el número de tarjeta? **[SUPUESTO: sí]**. Pantalla pública: ¿sin nombres? **[SUPUESTO: sí]**; ¿muestra resultados decididos?
16. Distancia mínima entre números de tarjeta en un bloque (por defecto: no consecutivos) y máximo de parejas por grupo (por defecto: 1).
17. Municipio y grupo: **decidido** texto libre normalizado (sin catálogo). Revisar si los errores de escritura afectan el reparto de bloques por grupo.
18. ¿Se permite una excepción de ENC por falla técnica de una hoja?

---

## Historial de cambios
- **1.7** · 15-dic-2026 · La hoja de pre-registro deja de ser un documento requerido (RF-INS-10, CA-17). Nombre del integrante en tres campos, con el apellido materno opcional (RF-INS-05). Solo el ADT gestiona el alta masiva por CSV; antes también ENC (RF-INS-01). Aviso si los dos integrantes se llaman igual (RF-INS-12). Consulta de parejas: alcance por mesa, inactivas solo para ENC y AUD, y perfil reducido para ORG y COB (§7).
- **1.6** · 14-dic-2026 · El CAP solo puede cambiar la categoría hacia una superior; bajarla requiere al ENC (RF-INS-08). Antes podía elegir cualquiera. Elegir la categoría calculada no cuenta como cambio (RF-INS-08). El aviso de mesa compara con la categoría registrada, no con la calculada (RF-INS-07).
- **1.5** · 12-dic-2026 · Un número libre que no es del rango de la mesa del capturador (de otra mesa o de ninguna) se acepta con el aviso `tarjeta_fuera_de_rango`, que no bloquea (RF-INS-13, RF-INS-14). En 1.4 se aceptaba sin aviso.
- **1.4** · 11-dic-2026 · Cualquier mesa puede usar cualquier número libre, aunque sea del rango de otra, sin aviso; un número de la reserva central se **rechaza** y la pareja no se registra (RF-INS-13, RF-INS-14). Antes, un número de otra mesa o de la reserva solo se avisaba.
- **1.3** · 1-dic-2026 · Rangos de tarjetas por mesa (Infantil 1–250, Juvenil 251–500, Adulto 501–750) y reserva central 751–800 solo para ENC (RF-INS-14, pendiente 7); al darse de baja una pareja su número queda libre, sin reasignación automática (RF-INS-14, RN-03); matriz del capturador: M01 `V` (solo lo que necesita la captura) y M03 `V,C,E` (su mesa) (§7); "enlace" de la pantalla pública en lugar de "token" (§3, RF-PUB-01, §7).
