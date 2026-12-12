# Glosario — Sistema de Gestión de Concursos de Huapango

Versión 1.0 · 28-nov-2026 · Alineado con `SRS.md` v1.2 y la convocatoria del XLII Concurso Nacional de Huapango Profesional (Nicolás Flores, 5 y 6 de febrero de 2027).

---

## 1. El concurso

| Término | Qué significa |
|---|---|
| **Huapango** | Género musical y baile tradicional de la Huasteca, interpretado por un trío (violín, jarana huapanguera y guitarra quinta). |
| **Convocatoria** | Documento oficial del concurso con fechas, cuota, categorías, estilos, premios y reglas. Es la fuente de verdad de las reglas. |
| **Pareja** | Dos integrantes que bailan juntos. Es la unidad que se inscribe, se califica y se premia. |
| **Integrante** | Cada una de las dos personas de una pareja. Los certificados se emiten por integrante. |
| **Estilo** | Variante regional del huapango: Tamaulipeco, Veracruzano, Queretano, Hidalguense, Potosino y Poblano. Una pareja compite en un solo estilo. |
| **Categoría** | Grupo por edad: **Infantil** (6 a 12), **Juvenil** (13 a 17) y **Adulto** (18 en adelante), con edades cumplidas al día del concurso. Una pareja compite en una sola. |
| **Fecha de corte de edad** | Día al que se calcula la edad (5 de febrero de 2027). |
| **Rubro** | Aspecto que el jurado califica: Vestuario, Autenticidad, Coreografía, Precisión, Ritmo y Proyección escénica. |
| **Peso (de un rubro)** | Multiplicador de un rubro en el total. En 2027 todos valen 1. |
| **Trío** | Grupo musical que toca en vivo durante el bloque. No se gestiona en el sistema. |
| **Jornada** | Cada uno de los dos días del evento. |

---

## 2. Inscripción y pago

| Término | Qué significa |
|---|---|
| **Pre-registro** | Registro en línea (Google Forms) hecho antes del evento. Llega al sistema como archivo CSV, sin número de tarjeta. |
| **CSV** | Archivo de texto con datos en columnas, que abre Excel. Se usa para importar el pre-registro y para exportar los certificados. |
| **Hoja de pre-registro** | Comprobante impreso del formulario en línea que la pareja lleva a la mesa. |
| **Importación del pre-registro** | Carga del CSV del formulario. Cada fila resulta **válida**, **dudosa** (se importa con avisos para revisarla), **duplicada** (ya estaba; no se importa) o **con error** (no se importa). Ver [`PREREGISTRO-CSV.md`](PREREGISTRO-CSV.md). |
| **Mesa de inscripción** | Puesto donde se registra a las parejas. Hay **tres, una por categoría**; el estilo se elige en el formulario. |
| **Capturador (CAP)** | Persona que atiende una mesa y registra a las parejas. |
| **Tarjeta** | Tarjeta física preimpresa con el **número de pareja**. La portan los participantes y es la identificación en todo el evento. |
| **Número de pareja / de tarjeta** | Identificador de la pareja. Se asigna en la mesa, se teclea y el sistema valida que no se repita. Es único entre parejas activas. |
| **Rango de tarjetas** | Bloque de números repartido a cada mesa para evitar duplicados. Hay además una reserva central. |
| **Origen de la categoría** | Marca de quién fijó la categoría: "definida por sistema" o "definida por capturador" (con observación obligatoria). |
| **Regla de categoría** | Se promedia la edad de los dos integrantes; si alguno excede el límite de esa categoría, se toma la del integrante mayor (ej. 16 y 18 años → Adulto). |
| **Documentos requeridos** | Infantil y juvenil: acta, CURP, foto y hoja de pre-registro. Adulto: INE, foto y hoja de pre-registro. El sistema solo marca "recibido"; no guarda copias. |
| **Firma de tutor** | Firma del padre, madre o tutor de todo integrante menor de 18 años. |
| **Hoja de confirmación y pago** | Hoja impresa con los datos de la pareja, su número y la cuota. La firma el participante y se usa en la caja. |
| **Cuota de inscripción** | $300 por pareja, pagada de forma presencial. |
| **Caja / Cobrador (COB)** | Puesto y persona que verifica los datos y marca la pareja como **Pagada**. Sin pago no hay bloque. |
| **Folio de recibo** | Número del comprobante de pago, ligado a la pareja. |
| **Corte de caja** | Resumen del dinero cobrado por cobrador y por día. |
| **Devolver a mesa** | Acción de la caja cuando los datos tienen un error: regresa la ficha al capturador. |

---

## 3. Bloques y escena

| Término | Qué significa |
|---|---|
| **Bloque** | Grupo de parejas del mismo estilo y categoría que suben al escenario y bailan a la vez. Su tamaño es variable (4, 5, 6, 8…). |
| **Tamaño de bloque** | Número de parejas de un bloque. Lo define la junta previa y puede ajustarse con motivo. |
| **Parejas que pasan** | Cuántas avanzan de cada bloque a la siguiente fase (por ejemplo, 2). |
| **Generación de bloques** | Reparto automático y aleatorio de las parejas pagadas. Evita números consecutivos y más de una pareja del mismo grupo por bloque. |
| **Semilla** | Valor que reproduce exactamente el mismo reparto aleatorio. Se guarda para poder auditarlo. |
| **Borrador (de bloques)** | Propuesta del sistema todavía no autorizada. No aparece en las pantallas. |
| **Autorizado** | Bloque aprobado por el Auditor y el Encargado de evento. Solo así puede llamarse y mostrarse. |
| **Llamar al bloque** | Acción del organizador que sube a las parejas y actualiza las pantallas de jurado, maestro y pública. |
| **Pase de lista** | Marcar qué parejas están presentes. La ausente queda *No presentada*, con motivo. |
| **No presentada** | Pareja que no llegó al llamado. Sale de la hoja del jurado pero se conserva su registro. |
| **Grupo** | Conjunto, escuela o academia de la que viene la pareja. Opcional. Se usa para repartir los bloques. |
| **Municipio** | Lugar de origen de la pareja. Obligatorio. |
| **Pantalla del maestro de ceremonia** | Vista de solo lectura con estilo, categoría, número de bloque y municipio o grupo de cada pareja. Sin nombres. |
| **Pantalla pública / invitados** | Vista sin login con las parejas en tarima y las del bloque siguiente (solo bloques autorizados). |

---

## 4. Calificación y resultados

| Término | Qué significa |
|---|---|
| **Jurado (JUR)** | Persona que califica. En 2027 son 5 jurados. Su fallo es inapelable. |
| **Hoja de bloque** | Tabla única por jurado y por bloque: una fila por pareja (solo el número de tarjeta) y una columna por rubro. |
| **Envío de hoja** | Acción única con la que el jurado entrega su hoja. Después no puede corregirla. |
| **Total de fila** | Suma de los rubros de una pareja en la hoja de un jurado. |
| **Total de pareja** | Suma de los totales de todos los jurados. |
| **Calificado** | Estado de un bloque cuando todas las hojas llegaron. Todavía no se decide quién pasa. |
| **Ronda** | Conjunto de bloques de una misma fase para todos los estilos (por ejemplo, todas las eliminatorias). |
| **Eliminatoria** | Primera ronda: se califican todos los bloques de todos los estilos. |
| **Semifinal** | Ronda siguiente, solo con las parejas que pasaron. |
| **Final por estilo y categoría** | Ronda que define al **1.er lugar** de cada estilo en cada categoría (18 ganadores). |
| **Frontera** | Límite entre las parejas que pasan y las que no. |
| **Empate** | Igualdad de puntaje en la frontera. El sistema **nunca lo resuelve solo**: lo marca "por resolver". |
| **Por resolver** | Pareja con empate o duda que no avanza hasta que haya una decisión registrada. |
| **Bloque de desempate** | Bloque adicional entre parejas empatadas. Cuenta solo su última ronda. |
| **Reunión de evaluación** | Pausa pactada al terminar una ronda donde se revisan datos y se decide quién pasa. También es descanso para los jurados. |
| **Propuesta** | Lista de quién pasa, calculada por el sistema. Una persona la acepta o la corrige. |
| **Revisión general** | Revisión final, de Auditor y Encargado, de las parejas con puntaje alto antes de decidir. |
| **Cálculo doble** | Dos cálculos independientes del total; si difieren, el sistema no deja avanzar. |

---

## 5. Premiación

| Término | Qué significa |
|---|---|
| **1.er lugar por estilo y categoría** | Pareja ganadora de un estilo dentro de una categoría. Reciben $5,000 (infantil), $10,000 (juvenil) o $20,000 (adulto). |
| **Campeón de campeones** | Pareja que gana entre los seis ganadores de estilo de **una misma categoría**. Hay tres. Recibe un monto adicional: $10,000, $15,000 o $30,000. |
| **Bolsa** | Total de premios anunciado: $265,000. El sistema suma la tabla para comprobarlo. |
| **Certificado de participación** | Constancia para todos los integrantes. |
| **Certificado de ganador** | Constancia de 1.er lugar de estilo y categoría o de campeón de campeones. Tiene otro formato. |
| **Fallo inapelable** | La decisión del jurado no se puede apelar. El sistema no incluye apelaciones. |

---

## 6. Roles

| Rol | Qué hace |
|---|---|
| **Administrador técnico (ADT)** | Instala y configura el sistema, crea usuarios y PIN, importa el CSV, restaura respaldos. No decide sobre el concurso. |
| **Encargado de evento (ENC)** | Jefe del evento en lo físico. Autoriza bloques con el auditor, reactiva parejas, anula pagos, da el visto bueno final. |
| **Organizador de escena (ORG)** | Genera y ajusta bloques, los llama, pasa lista y avanza al siguiente. No acepta resultados. |
| **Auditor (AUD)** | Ve el padrón y los bloques, autoriza bloques con el encargado, revisa hojas y acepta o corrige quién avanza. Nunca modifica una calificación. |
| **Jurado (JUR)** | Califica su hoja, sin ver nombres. |
| **Maestro de ceremonia (MC)** | Conduce el evento. Solo ve estilo, categoría, bloque y municipio o grupo. |
| **Capturador de mesa (CAP)** | Inscribe parejas en su mesa. |
| **Cobrador / Caja (COB)** | Verifica y registra pagos. No edita datos. |
| **Pantalla pública / invitados** | Vista sin login para el público. No es un usuario. |
| **Edecán** | Apoyo físico del evento. No usa el sistema. |
| **Mínimo privilegio** | Principio: cada rol solo ve y hace lo que su trabajo exige; todo lo demás está prohibido por defecto. |
| **Separación de funciones** | Quien opera la escena no valida resultados; quien captura no cobra. |

---

## 7. Términos del sistema

| Término | Qué significa |
|---|---|
| **MVP** | Producto mínimo viable: la primera versión con lo indispensable para operar el concurso. |
| **SRS** | Especificación de Requerimientos de Software: el documento que define qué debe hacer el sistema. |
| **Requerimiento funcional (RF)** | Algo que el sistema debe hacer. Se identifica como RF-… |
| **Requerimiento no funcional (RNF)** | Una cualidad del sistema: velocidad, seguridad, disponibilidad. |
| **Criterio de aceptación (CA)** | Prueba concreta para dar un requerimiento por cumplido. |
| **Módulo (M01…M17)** | Bloque funcional del sistema, como inscripciones, caja o auditoría. |
| **Red local** | Red del evento (router y laptop) sin internet. |
| **Servidor** | Laptop con Windows donde corre el sistema y se guardan los datos. |
| **Tableta / cliente** | Dispositivo del usuario que se conecta al servidor desde el navegador. |
| **Borrado lógico** | Marcar un registro como inactivo sin eliminarlo, con fecha, usuario y motivo. |
| **Bitácora** | Registro de cada acción: quién, cuándo, qué cambió y por qué. |
| **Hash encadenado** | Técnica para detectar si la bitácora fue alterada. |
| **Idempotente** | Que repetir una acción no la duplica (por ejemplo, reenviar una hoja o reimportar un CSV). |
| **Offline / sin red** | La tableta guarda lo capturado y lo envía al recuperar la conexión. |
| **Respaldo** | Copia de los datos (disco, USB, impresión) para no perder información. |
| **UPS** | Batería de respaldo que mantiene encendido el equipo si se va la luz. |
| **PIN** | Clave corta de acceso de cada usuario. |
| **Enlace de pantalla pública** | Dirección con un código que permite ver la pantalla pública sin usuario. |
| **Aviso de privacidad** | Texto que informa cómo se tratan los datos personales, importante por participar menores. |
| **[SUPUESTO] / [PENDIENTE]** | Marcas del SRS: un supuesto aún sin confirmar y una decisión que falta por tomar. |
