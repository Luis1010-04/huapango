# Sistema de Gestión de Concursos de Huapango — Requerimientos del MVP

**Versión 0.5** · Primer evento objetivo: Concurso Nacional de Huapango Profesional, Nicolás Flores, Hidalgo
**Documentos hermanos:** `ARQUITECTURA.md` (cómo se construye) · `DISENO.md` (cómo se ve y se usa)

> Este documento es la fuente de verdad de **qué** debe hacer el sistema. Todo lo marcado como **[SUPUESTO]** no lo ha confirmado el comité y debe validarse antes del evento (ver sección 14).

## 0. Cambios del 28-nov-2026 (la convocatoria 2027 es la fuente de verdad)

> **Manda `SRS.md` v1.2.** Lo siguiente sustituye cualquier enunciado contrario en el cuerpo de este documento.

- **Categorías:** solo **Infantil (6–12), Juvenil (13–17) y Adulto (18+)**, edades cumplidas al día del concurso (5-feb-2027). **Se elimina Pequeños huapangueritos** (queda como opción configurable para otros concursos).
- **Regla de categoría de la pareja:** promedio de edades; si un integrante excede el límite, se toma la categoría del **mayor** (16 y 18 → Adulto) con aviso. En la práctica equivale a la categoría del integrante mayor.
- **Mesas de inscripción por categoría** (3 mesas), no por estilo. El estilo se elige en el formulario. Si la pareja corresponde a otra categoría, el sistema avisa a qué mesa llevarla.
- **Documentos:** infantil y juvenil: acta, CURP, foto, hoja de pre-registro; adulto: INE, foto, hoja de pre-registro. Solo se marca "recibido"; no se guardan copias.
- **Pre-registro** (Google Forms): llega como **CSV**, sin número de tarjeta. El número se asigna en la mesa; quien no llega queda sin número.
- **Nuevo rol Cobrador/Caja:** busca por número, verifica datos y marca **Pagado** (cuota $300 por pareja, presencial, con folio). **Solo parejas pagadas entran a bloques.** Corte de caja por cobrador.
- **Premiación:** se premia solo lo de la convocatoria: **1.er lugar por estilo en cada categoría** ($5,000 / $10,000 / $20,000) y **campeón de campeones por categoría** (+$10,000 / +$15,000 / +$30,000). Bolsa total $265,000. Se elimina el "campeón de estilo mixto" (queda como fase opcional desactivada).
- **Fallo inapelable** (convocatoria §VII): sin apelaciones tras la decisión; solo corrección de error material por ENC.
- **Rubros 2027 en orden:** Vestuario, Autenticidad, Coreografía, Precisión, Ritmo, Proyección escénica.
- **Fuera del MVP:** tríos de amenización musical.

**Segundo ajuste del 28-nov (v1.2 del SRS):**
- **El jurado no ve nombres**, solo el número de tarjeta (y, por prudencia, tampoco municipio ni grupo), para evitar preferencias. Califica **una sola vez** por pareja; **no hay corrección ni "solicitar corrección"**. No existe apelación.
- **Maestro de ceremonia:** ve estilo, categoría, número de bloque y **municipio o grupo** de cada pareja. **Sin nombres.**
- **Pantalla pública = invitados** (una sola vista): parejas en tarima y bloque siguiente, **solo bloques autorizados** por Auditor y Encargado de evento.
- **El sistema arma los bloques** por estilo y categoría, con reparto **aleatorio**, sin números de tarjeta consecutivos y **sin dos parejas del mismo grupo** en un bloque. Municipio obligatorio y grupo opcional en el registro. Los bloques requieren **autorización de AUD + ENC**.
- **Auditor:** ve todas las parejas registradas con filtros por categoría y estilo, ve los bloques que arma el sistema e **imprime reportes** (nuevo módulo M17).

---

## 0.1 Cambios del 24-nov-2026 (parcialmente superados por lo anterior)

> **Manda `SRS.md` v1.0.** Esta lista resume lo que cambia aquí; donde el cuerpo de este documento diga otra cosa, vale lo siguiente y lo del SRS.

**Roles (8 + 2 vistas):** ver SRS §3. Administrador técnico, Encargado de evento, Organizador de escena, Auditor, Jurado, Maestro de ceremonia, Capturador de mesa y **Cobrador/Caja** (nuevo el 28-nov); más Solo lectura y Pantalla pública. Mínimo privilegio, validado en servidor.

**Jurado:** ya no hay "pareja en pista". Todas las parejas del bloque bailan a la vez y el jurado llena **una hoja por bloque** (filas = parejas, columnas = rubros), con **un solo envío**. Una sola evaluación por bloque aunque suenen dos piezas. Solo enteros, observación opcional, hojas previas en solo lectura, "Solicitar corrección".

**Bloques:** tamaño **variable** (4, 5, 6, 8…), editable por bloque con motivo. Parejas que pasan por bloque: se decide en la junta previa, editable con motivo, y **no editable una vez iniciada la calificación**. Sin cronómetro de llamado; ORG pasa lista y marca ausentes.

**Flujo del evento:** eliminatorias de **todos** los estilos → **reunión de evaluación** → semifinales → reunión → finales. Los bloques se *califican* en vivo; **quién pasa se decide una sola vez por ronda** en la reunión, por AUD + ENC. El estado "En verificación / Por confirmar" por bloque se sustituye por **Calificado → Auditado → Decidido**.

**Premiación:** ver arriba (28-nov). Se premia lo que dice la convocatoria 2027: 1.er lugar por estilo y categoría y campeón de campeones por categoría.

**Inscripciones:** ver arriba (28-nov): tres mesas por categoría, pre-registro por CSV, caja y pago.

**Certificados:** CSV con **una fila por integrante** y tipo de certificado.

**Borrado lógico** en todo el sistema: solo cambia el estado a inactivo, con fecha, usuario y motivo.

**Pantalla del maestro de ceremonia:** estilo, categoría, número de bloque y números/nombres de parejas; nada más.

**Pendientes:** ver SRS §10.

---

## 0.1 Qué cambió respecto a la versión 0.2

- Se agrega el rol **Verificador** (QA del evento): revisa los datos antes de cerrar cada bloque.
- Se agrega el **panel de parejas que siguen** (interno) y la **pantalla pública**, ambos dentro del MVP.
- Se separan **Administrador** y **Organizador** (antes aparecían juntos).
- Se formaliza la **logística del evento** (sección 5): línea de tiempo, ciclo de un bloque, estados y contingencias.
- Cada módulo declara qué usuarios lo usan y qué necesita cada uno (secciones 3 y 4).
- Servidor definido: **laptop con Windows**.

---

## 1. Propósito y alcance

### 1.1 Propósito
Centralizar en una red local la calificación de un concurso de baile de huapango: calificaciones de los jurados desde tableta, suma automática, ranking, desempate, verificación de datos y armado de los bloques siguientes. Objetivos: eliminar errores de suma, quitar a los edecanes la carga de recoger tarjetas y acelerar la decisión de qué parejas avanzan.

### 1.2 Contexto operativo actual (lo que se reemplaza)
Los jurados anotan en una tarjeta de papel. Un edecán la recoge módulo por módulo y la lleva a un capturador, que suma y obtiene el ranking. Otra persona decide qué parejas pasan a semifinal y cómo se arman los nuevos bloques. Las inscripciones llegan por WhatsApp.

### 1.3 Incluye (MVP)
Configuración · inscripciones capturadas por una persona · armado de bloques · calificación por tableta en red local · captura de papel como respaldo · **verificación de datos** · ranking y desempate · bloques de desempate · **panel de parejas que siguen** · **pantalla pública** · bitácora impresa y respaldos.

### 1.4 No incluye (MVP)
Inscripciones en línea hechas por las parejas · hosting o acceso por internet · multievento en la nube · aplicación móvil nativa · doble captura obligatoria (queda opcional).

### 1.5 Principios que gobiernan todo el sistema
1. **El sistema propone, una persona decide.** Nunca avanza, descalifica ni desempata solo.
2. **Mínimo privilegio.** Cada rol solo tiene lo que necesita; lo no permitido está prohibido.
3. **Nada se borra.** Las correcciones crean un registro nuevo y conservan el anterior.
4. **Sin internet el día del evento.** Ninguna función depende de servicios externos.
5. **El papel siempre es respaldo.** Todo lo que entra se imprime y se copia.
6. **Todo es configurable.** Rubros, categorías, estilos, escalas y reglas son datos, no código.

---

## 2. Glosario

| Término | Significado |
|---|---|
| Concurso | Un evento con sus reglas, rubros, categorías y estilos. |
| Categoría | Grupo por edad (infantil, juvenil, adulto…). Configurable. |
| Estilo | Modalidad de huapango que baila la pareja. Configurable. |
| Rubro | Aspecto que se califica (vestuario, ritmo…). Configurable. |
| Bloque | Grupo de parejas que bailan y se califican juntas. Tipos: normal, semifinal, final, desempate. |
| Hoja | Calificaciones de **un jurado** a **una pareja** en un bloque (un valor por rubro). |
| Hoja enviada | Hoja que el jurado confirmó; ya no la puede cambiar. |
| Hoja verificada | Hoja revisada por el verificador. |
| Pareja en pista | La pareja que está bailando; es la única que los jurados pueden calificar. |
| Margen de empate | Diferencia máxima de puntos bajo la cual dos parejas en la frontera de avance se consideran empatadas. |
| Frontera de avance | Posición que separa a las que pasan de las que no (por ejemplo, entre la 2.ª y la 3.ª). |
| Propuesta de avance | Lista que calcula el sistema de las parejas que pasan; no es definitiva. |
| Visto bueno | Aprobación del verificador a la propuesta, previa a la confirmación. |
| Confirmación | Decisión final del organizador de quiénes avanzan. |
| Panel de parejas que siguen | Vista interna con el destino de las parejas que avanzan. |
| Pantalla pública | Vista de solo lectura para proyectar al público. |
| Bitácora | Registro impreso y digital de cada hoja enviada y cada cambio. |

---

## 3. Usuarios y qué necesita cada uno

### 3.1 Roles del sistema

| Rol | Quién | Dispositivo | Acceso |
|---|---|---|---|
| **Administrador** | Persona de confianza del comité, **distinta** del organizador | Laptop servidor | Clave propia |
| **Organizador** | Quien conduce el concurso | Laptop servidor o segunda laptop | Usuario y clave |
| **Verificador** | Persona que revisa los datos antes del cierre (QA del evento) | Laptop o tableta | Usuario y clave |
| **Capturador** | Teclea papel e inscripciones | Laptop | Usuario y clave |
| **Jurado** | Cada uno de los jurados | Tableta o celular | Número de jurado + PIN |
| **Solo lectura** | Comité o invitado que consulta | Cualquiera | Usuario y clave |
| **Pantalla pública** | No es una persona: es una pantalla o proyector | Laptop/TV | Enlace de pantalla pública, sin usuario |

Actores sin acceso al sistema: **edecán** (solo respaldo con tarjetas de papel) y **pareja** (centro de los datos).

### 3.2 Qué necesita cada rol

| Rol | Necesita ver | Necesita hacer | No puede |
|---|---|---|---|
| **Administrador** | Todo, incluido el historial | Configurar y desbloquear reglas; crear usuarios y PIN; reabrir bloques; corregir hojas enviadas (con motivo); resolver conflictos tableta/papel; restaurar respaldos | Operar el día a día (abrir/cerrar bloques, marcar pareja en pista, confirmar avance) |
| **Organizador** | Parejas, bloques, avance de hojas, ranking del bloque, panel de parejas que siguen | Armar bloques; abrir y cerrar; marcar pareja en pista; confirmar avance; crear bloques de desempate, semifinal y final; controlar la pantalla pública | Reabrir bloques; corregir hojas enviadas; cambiar reglas bloqueadas |
| **Verificador** | Todas las hojas del bloque (de todos los jurados), valores atípicos, conflictos, fotos de papel, propuesta de avance | Marcar hojas como verificadas; registrar observaciones; solicitar corrección; dar o negar el visto bueno a la propuesta | Editar calificaciones; abrir o cerrar bloques; confirmar avance |
| **Capturador** | Su pantalla de captura de papel y el formulario de inscripción | Teclear hojas de papel; capturar y editar inscripciones; adjuntar foto de hoja | Ver el ranking; cerrar bloques; cambiar reglas |
| **Jurado** | Bloque, pareja en pista, lista de parejas del bloque con su estado, **solo su propia hoja** | Calificar rubros; guardar avance parcial; revisar y enviar | Ver otros jurados o el ranking; calificar una pareja que no está en pista; cambiar una hoja enviada |
| **Solo lectura** | Resultados de bloques cerrados, panel de parejas que siguen, historial | Consultar y exportar resultados cerrados | Cualquier cambio |
| **Pantalla pública** | Bloque en curso, pareja en pista, siguiente pareja, parejas que siguen (ya confirmadas) | Nada (es solo visualización) | Mostrar puntajes (salvo que el organizador lo active) |

### 3.3 Matriz de permisos por acción
Leyenda: ✔ permitido · ✖ prohibido · P = solo lo propio · M = con motivo registrado · C = tras el cierre del bloque.

| Acción | Admin | Org. | Verif. | Capt. | Jurado | Lectura |
|---|---|---|---|---|---|---|
| Editar configuración antes de iniciar | ✔ | ✔ | ✖ | ✖ | ✖ | ✖ |
| Desbloquear configuración iniciada | ✔M | ✖ | ✖ | ✖ | ✖ | ✖ |
| Crear usuarios, roles y PIN | ✔ | PIN ✔ | ✖ | ✖ | ✖ | ✖ |
| Capturar o editar inscripciones | ✔ | ✔ | ✖ | ✔ | ✖ | ✖ |
| Autorizar excepción de edad o categoría | ✔ | ✔ | ✖ | ✖ | ✖ | ✖ |
| Dar de baja / marcar no presentada | ✔ | ✔ | ✖ | ✖ | ✖ | ✖ |
| Armar y editar bloques (antes de abrir) | ✔ | ✔ | ✖ | ✖ | ✖ | ✖ |
| Abrir y cerrar bloque | ✖ | ✔ | ✖ | ✖ | ✖ | ✖ |
| Marcar pareja en pista | ✖ | ✔ | ✖ | ✖ | ✖ | ✖ |
| Calificar desde tableta | ✖ | ✖ | ✖ | ✖ | P | ✖ |
| Teclear hoja de papel | ✔ | ✖ | ✖ | ✔ | ✖ | ✖ |
| Resolver conflicto tableta vs papel | ✔ | ✖ | ✖ | ✖ | ✖ | ✖ |
| Verificar hojas / observaciones | ✖ | ✖ | ✔ | ✖ | ✖ | ✖ |
| Visto bueno a la propuesta de avance | ✖ | ✖ | ✔ | ✖ | ✖ | ✖ |
| Ver hojas de todos los jurados | ✔ | ✔ | ✔ | ✖ | ✖ | C |
| Ver ranking del bloque | ✔ | ✔ | ✔ | ✖ | ✖ | C |
| Confirmar quiénes avanzan | ✖ | ✔ | ✖ | ✖ | ✖ | ✖ |
| Crear bloque de desempate / semifinal / final | ✖ | ✔ | ✖ | ✖ | ✖ | ✖ |
| Reabrir bloque cerrado | ✔M | ✖ | ✖ | ✖ | ✖ | ✖ |
| Corregir hoja ya enviada | ✔M | ✖ | ✖ | ✖ | ✖ | ✖ |
| Ver historial de cambios | ✔ | ✔ | ✔ | ✖ | ✖ | ✔ |
| Controlar pantalla pública | ✔ | ✔ | ✖ | ✖ | ✖ | ✖ |
| Exportar resultados (PDF, CSV) | ✔ | ✔ | ✖ | ✖ | ✖ | C |
| Imprimir bitácora y fichas | ✔ | ✔ | ✖ | ✔ | ✖ | ✖ |
| Restaurar desde respaldo | ✔ | ✖ | ✖ | ✖ | ✖ | ✖ |

Reglas de control: separación de funciones (quien opera no puede alterar un resultado cerrado); doble llave en lo delicado (clave de administrador + motivo); el jurado y el capturador nunca ven el ranking; un PIN con tres intentos fallidos se bloquea hasta que el administrador lo libere.

---

## 4. Módulos

Leyenda de la tabla: **E** = edita/opera · **V** = solo ve · **A** = aprueba/decide.

| # | Módulo | Admin | Org. | Verif. | Capt. | Jurado | Lectura | Pública |
|---|---|---|---|---|---|---|---|---|
| M01 | Configuración del concurso | E | E | — | — | — | — | — |
| M02 | Usuarios y accesos | E | PIN | — | — | — | — | — |
| M03 | Inscripciones y padrón | E | E | — | E | — | — | — |
| M04 | Armado de bloques | E | E | V | — | — | — | — |
| M05 | Control del evento | V | E | V | — | — | — | — |
| M06 | Panel del jurado | — | V (avance) | V | — | E | — | — |
| M07 | Captura de papel | E | — | V | E | — | — | — |
| M08 | Verificación de datos | V | V | E/A | — | — | — | — |
| M09 | Cálculo y ranking | V | V | V | — | — | V (C) | — |
| M10 | Avance, desempate y panel de parejas que siguen | A (reabrir) | E/A | A (visto bueno) | — | — | V | — |
| M11 | Pantalla pública y consulta | E | E | — | — | — | V | V |
| M12 | Respaldo, bitácora y reportes | E | E | V | — | — | V (C) | — |

### M01 Configuración del concurso
- **Para qué:** fijar las reglas que el sistema aplicará.
- **Datos que necesita:** nombre, sede, fecha; escala (mín/máx); rubros (nombre, peso, prioridad de desempate); categorías (rango de edad); estilos; parejas por bloque; parejas que avanzan; margen de empate; método de total; método de desempate; quórum de jurados; umbral de valor atípico; opciones de pantalla pública.
- **Salida:** acta de reglas exportable (PDF) para firmar antes del evento.
- **Candado:** se bloquea al abrir el primer bloque.

### M02 Usuarios y accesos
- **Para qué:** crear cuentas, asignar roles y PIN, y controlar sesiones.
- **Datos:** usuarios (rol, clave cifrada), jurados (número, nombre, PIN cifrado), sesiones, intentos fallidos.

### M03 Inscripciones y padrón
- **Para qué:** tener el padrón completo y validado antes del evento.
- **Entrada:** datos que llegan por WhatsApp, capturados por una persona, o un CSV.
- **Salida:** ficha por pareja (PDF) con número, categoría, estilo, bloque y orden de salida.

### M04 Armado de bloques
- **Para qué:** agrupar parejas en bloques y definir el orden de salida.
- **Regla:** agrupa por categoría y estilo en el tamaño configurado; orden por sorteo; el organizador ajusta a mano.

### M05 Control del evento
- **Para qué:** conducir el concurso en vivo: abrir bloque, llamar pareja, marcar pareja en pista, ver avance de hojas por jurado, cerrar bloque.

### M06 Panel del jurado
- **Para qué:** que el jurado califique desde su tableta (ver `DISENO.md`, pantalla J-02).
- **Garantías:** guardado parcial, reenvío automático, confirmación de recepción, aislamiento total entre jurados.

### M07 Captura de papel
- **Para qué:** respaldo si falla una tableta o la red. Tabla igual a la tarjeta física con validación en vivo.

### M08 Verificación de datos (rol Verificador)
- **Para qué:** que alguien distinto de quien opera y de quien captura revise los datos antes de cerrar.
- **Qué revisa:** completitud (todas las hojas de todas las parejas presentes); rangos; valores atípicos; conflictos tableta/papel; coincidencia de hojas de papel con su foto; alertas de empate en la frontera.
- **Salida:** hojas marcadas como verificadas, observaciones y el visto bueno a la propuesta de avance.

### M09 Cálculo y ranking
- **Para qué:** sumar, ordenar y desempatar sin intervención humana. Módulo aislado y probado automáticamente.

### M10 Avance, desempate y panel de parejas que siguen
- **Para qué:** convertir el ranking en una decisión y en el siguiente bloque.
- **Flujo:** propuesta → visto bueno del verificador → confirmación del organizador → panel de parejas que siguen → armado del bloque siguiente (o bloque de desempate).

### M11 Pantalla pública y consulta
- **Para qué:** informar al público y al comité sin exponer datos sensibles.

### M12 Respaldo, bitácora y reportes
- **Para qué:** que nada se pierda y todo se pueda reconstruir a mano. Impresión de cada hoja, copia a USB cada minuto, historial de cambios y acta de resultados.

---

## 5. Logística del evento

### 5.1 Línea de tiempo

| Cuándo | Qué se hace | Responsable |
|---|---|---|
| 4 a 2 semanas antes | Conseguir las bases del concurso. Junta de jurados: rubros, escala, margen de empate, orden de desempate, quórum, cuántas parejas pasan a semifinal y final. **Firmar el acta de reglas.** Cotizar equipo. | Comité, administrador |
| 2 semanas antes | Instalar el sistema en la laptop servidor y en la de reserva. Configurar router y red. Crear usuarios, jurados y PIN. Imprimir tarjetas de respaldo para todos los módulos. | Administrador |
| 1 semana antes | Cierre de inscripciones. Captura del padrón. Propuesta de bloques y sorteo del orden. | Capturador, organizador |
| 3 días antes | **Simulacro completo** con datos falsos: 5 jurados, varios bloques, un empate provocado, una falla de red y un corte de luz. | Todos |
| 1 día antes | Congelar la configuración. Respaldo inicial. Probar impresora y USB. Cargar tabletas. Imprimir fichas y orden de salida. | Administrador |
| Día del concurso, montaje | Router, servidor, no break, tabletas. Prueba de conectividad. Cada jurado inicia sesión. Apertura con el acta de reglas a la vista. | Administrador, organizador |
| Durante el concurso | Ciclo de bloque (5.3), repetido para cada bloque. | Organizador, jurados, verificador |
| Cierre del día | Respaldo final. Exportar resultados (PDF y CSV). Imprimir el acta de resultados. Guardar la USB. | Administrador, organizador |

### 5.2 Puestos físicos el día del evento

| Puesto | Quién | Equipo |
|---|---|---|
| Mesa de control | Organizador | Laptop servidor (o segunda laptop), impresora, no break |
| Mesa de verificación | Verificador | Laptop o tableta |
| Mesa de captura | Capturador | Laptop |
| Mesa del administrador | Administrador | Acceso a laptop servidor; llaves y respaldos |
| Panel de jurados | 5 jurados **[SUPUESTO]** | 1 tableta o celular por jurado, tarjetas de papel de respaldo |
| Edecán de respaldo | 1 o más | Tarjetas de papel; solo actúa si falla la red |
| Pantalla pública | — | Laptop/TV/proyector abierta en `/publico` |

### 5.3 Ciclo de un bloque

| Paso | Quién | Qué hace | Qué hace el sistema | Condición |
|---|---|---|---|---|
| 1. Preparar | Organizador | Confirma qué parejas están presentes; marca no presentadas | Actualiza el bloque (puede quedar con menos parejas) | Bloque en *Listo* |
| 2. Abrir | Organizador | Abre el bloque | Notifica a los jurados; solo un bloque puede estar en curso | Ningún otro bloque en curso |
| 3. Llamar | Organizador | Llama a la siguiente pareja | Pantalla pública muestra "Siguiente" | — |
| 4. En pista | Organizador | Marca la pareja en pista | Habilita su hoja a los jurados en menos de 2 s | Pareja anterior calificada o saltada |
| 5. Calificar | Jurados | Califican rubros (el vestuario al subir) | Guarda cada valor como parcial | Solo la pareja en pista |
| 6. Enviar | Jurados | Revisan y envían | Confirma recepción, bloquea la hoja, imprime la bitácora | Todos los rubros calificados |
| 7. Repetir | — | Pasos 3 a 6 para cada pareja | — | — |
| 8. Verificar | Verificador | Revisa hojas, atípicos, conflictos; marca verificadas | Calcula el ranking y señala alertas | Todas las hojas enviadas |
| 9. Proponer | Sistema | — | Genera la propuesta de avance y alertas de empate | Hojas verificadas |
| 10. Visto bueno | Verificador | Aprueba o devuelve la propuesta | Registra la decisión | — |
| 11. Confirmar | Organizador | Confirma quiénes avanzan; o crea bloque de desempate | Registra la decisión | Visto bueno dado |
| 12. Cerrar | Organizador | Cierra el bloque | Bloquea calificaciones; actualiza panel y pantalla pública | Avance confirmado |
| 13. Siguiente | Organizador | Arma el bloque siguiente con las parejas que siguen | Propone la composición | — |

### 5.4 Estados

**Bloque:** `Borrador` → `Listo` → `En curso` → `En verificación` → `Por confirmar` → `Cerrado`.
El administrador puede reabrir un bloque `Cerrado` (vuelve a `En curso`, con motivo). Un desempate crea un bloque nuevo; no reabre el original.

**Pareja dentro de un bloque:** `Pendiente` → `Llamada` → `En pista` → `Calificada`. Alternativas: `No presentada`, `Descalificada`.

**Hoja (jurado × pareja):** `Vacía` → `Parcial` → `Enviada` → `Verificada`. Alternativa: `Corregida` (por el administrador, con motivo).

**Resultado de la pareja:** `Sin resultado` → `Propuesta` → `Con visto bueno` → `Avanza` / `No avanza` / `Empate pendiente`.

### 5.5 Reglas de avance
1. Por bloque pasan las N mejores **[SUPUESTO: 2 de 5]**.
2. Mayor total gana, aunque la diferencia sea de un punto, salvo que esté dentro del margen de empate.
3. Dentro del margen: se aplica el desempate configurado (prioridad de rubros, mayoría de jurados, o ambos en el orden definido).
4. Si persiste: **empate pendiente** y se ofrece crear un **bloque de desempate** con solo esas parejas. En ese bloque cuenta únicamente esa ronda; si vuelve a empatar, se crea otro, y decide siempre la más reciente.
5. Las parejas que avanzan quedan en el **panel de parejas que siguen** y en la **pantalla pública** solo cuando el organizador confirma.
6. **Semifinal y final:** el organizador las arma con las parejas que avanzaron; el sistema propone la composición **[SUPUESTO: se agrupa por categoría y estilo, tamaño de bloque configurable, orden por sorteo]**. Cuántas pasan a cada fase lo define el comité.

### 5.6 Contingencias de logística

| Situación | Regla |
|---|---|
| Pareja no se presenta | El organizador la marca *No presentada* con motivo; el bloque sigue con menos parejas. |
| Pareja descalificada | Organizador o administrador, con motivo. Sus hojas se conservan pero se excluye del ranking. |
| Pareja en pista equivocada | El organizador la corrige si aún no hay envíos; si ya los hay, lo hace el administrador con motivo. |
| Un jurado se equivoca después de enviar | Avisa al organizador; el administrador corrige con motivo (bloque abierto) o reabre (bloque cerrado). |
| Falla una tableta | Tarjeta de papel; el edecán la lleva al capturador, que la teclea. |
| Falla la red completa | Todos los jurados pasan a papel; capturador teclea en la laptop. |
| Falla la laptop servidor | Se cambia a la laptop de reserva con la última copia; las hojas impresas permiten reconstruir. |
| Corte de luz | El no break da tiempo de cerrar el bloque en curso. |
| Jurado ausente | Aplica el quórum definido por el comité **[PENDIENTE]**; el sistema avisa si el bloque no lo alcanza. |
| Pareja interrumpida o que debe repetir | Regla del comité **[PENDIENTE]**; el sistema permite que el administrador reabra la hoja de esa pareja con motivo. |
| Reclamo de una pareja | Solo lectura u organizador consulta el desglose por jurado y rubro; si procede, el administrador reabre con motivo. |

---

## 6. Requerimientos de usuario (historias)

### Organizador
- **HU-01** Como organizador, quiero configurar rubros, categorías, estilos y reglas antes de empezar, para que el sistema aplique el reglamento y no mi memoria.
- **HU-02** Quiero ver el padrón completo y armar bloques con una propuesta automática que pueda ajustar.
- **HU-03** Quiero abrir un bloque, llamar a la pareja y marcarla en pista, para que los jurados vean al instante a quién califican.
- **HU-04** Quiero ver en tiempo real qué jurado ya envió qué pareja, para saber cuándo puedo cerrar.
- **HU-05** Quiero revisar la propuesta de avance con su desglose y confirmarla, para que la decisión final sea mía.
- **HU-06** Quiero crear con un botón un bloque de desempate, para llamar a esas parejas sin armar nada a mano.
- **HU-07** Quiero controlar qué muestra la pantalla pública.

### Administrador
- **HU-08** Quiero crear usuarios y PIN y restablecerlos, para controlar quién entra.
- **HU-09** Quiero corregir una hoja enviada o reabrir un bloque con motivo registrado, para resolver errores sin perder la huella.
- **HU-10** Quiero restaurar el sistema desde un respaldo, para recuperarme de una falla.

### Verificador
- **HU-11** Como verificador, quiero ver todas las hojas de un bloque con sus alertas, para detectar errores antes del cierre.
- **HU-12** Quiero marcar hojas como verificadas y dejar observaciones, para que quede constancia de lo que revisé.
- **HU-13** Quiero dar o negar el visto bueno a la propuesta de avance, para que ninguna decisión pase sin una segunda revisión.

### Jurado
- **HU-14** Quiero entrar con mi número y PIN, para que nadie califique en mi lugar.
- **HU-15** Quiero calificar con botones grandes la pareja en pista, para hacerlo mientras bailan.
- **HU-16** Quiero guardar avance parcial (vestuario al subir, resto durante el baile).
- **HU-17** Quiero revisar antes de enviar y recibir confirmación clara de que llegó.

### Capturador
- **HU-18** Quiero teclear una tarjeta de papel con la misma estructura y que el sistema marque errores.
- **HU-19** Quiero capturar inscripciones en un formulario validado, con número de pareja automático.

### Solo lectura y público
- **HU-20** Como invitado del comité, quiero consultar resultados cerrados sin poder cambiarlos.
- **HU-21** Como público, quiero ver en pantalla qué parejas siguen al próximo bloque.

---

## 7. Requerimientos funcionales

### 7.1 Configuración (RF-CFG)
- **RF-CFG-01** Crear concurso con nombre, sede, fecha y escala (por defecto 1 a 10).
- **RF-CFG-02** Crear, renombrar, reordenar y quitar rubros; no hay número fijo.
- **RF-CFG-03** Cada rubro: nombre, peso en la suma (defecto 1) y prioridad de desempate (opcional; vacío = no participa).
- **RF-CFG-04** Avisar y no permitir iniciar si dos rubros tienen la misma prioridad.
- **RF-CFG-05** Lista de categorías con edad mínima y máxima.
- **RF-CFG-06** Lista de estilos.
- **RF-CFG-07** Parejas por bloque (5), parejas que avanzan (2), margen de empate (0).
- **RF-CFG-08** Método de total: suma (defecto), promedio o descartar extremos.
- **RF-CFG-09** Método de desempate: prioridad de rubros, mayoría de jurados, o ambos en el orden elegido.
- **RF-CFG-10** Quórum mínimo de jurados por bloque y umbral de valor atípico (puntos de diferencia entre jurados).
- **RF-CFG-11** Opciones de la pantalla pública (mostrar puntajes: apagado por defecto).
- **RF-CFG-12** Al abrir el primer bloque se bloquean rubros, pesos, prioridades y reglas; solo el administrador los reabre, con motivo.
- **RF-CFG-13** Exportar el acta de reglas en PDF para firmarla.

### 7.2 Usuarios (RF-USR)
- **RF-USR-01** Crear usuarios con rol y clave; claves cifradas.
- **RF-USR-02** Crear, restablecer y desactivar el PIN de cada jurado.
- **RF-USR-03** Tres intentos fallidos bloquean al usuario hasta que el administrador lo libere; cada intento queda registrado.
- **RF-USR-04** Un jurado solo puede tener una sesión activa; una segunda sesión cierra la primera y avisa al organizador.
- **RF-USR-05** Las sesiones de organizador, administrador y verificador caducan por inactividad **[SUPUESTO: 15 min]**; la del jurado dura el bloque.

### 7.3 Inscripciones (RF-INS)
- **RF-INS-01** Formulario: integrantes, edades, municipio o grupo, categoría, estilo, teléfono, observaciones.
- **RF-INS-02** Número de pareja automático y sin repetir.
- **RF-INS-03** Validar edad contra categoría; excepciones con motivo, autorizadas por organizador o administrador.
- **RF-INS-04** Validar estilo existente y detectar posibles duplicados.
- **RF-INS-05** Editar, dar de baja o marcar no presentada, conservando historial.
- **RF-INS-06** Importar parejas desde CSV con reporte de errores por fila.
- **RF-INS-07** Ficha PDF por pareja (número, categoría, estilo, bloque, orden de salida).

### 7.4 Bloques y control del evento (RF-BLQ)
- **RF-BLQ-01** Proponer bloques agrupando por categoría y estilo, con orden por sorteo.
- **RF-BLQ-02** Mover parejas entre bloques, cambiar orden y crear bloques vacíos.
- **RF-BLQ-03** Estados del bloque: ver 5.4. Tipos: normal, semifinal, final, desempate.
- **RF-BLQ-04** Un bloque de desempate guarda referencia al bloque que lo originó.
- **RF-BLQ-05** Solo un bloque en curso a la vez.
- **RF-BLQ-06** Llamar a la siguiente pareja y marcar la pareja en pista; los jurados ven el cambio en menos de 2 s.
- **RF-BLQ-07** Mostrar al organizador una tabla de avance: jurado × pareja con el estado de cada hoja.
- **RF-BLQ-08** Crear bloques de semifinal y final con las parejas que avanzaron.

### 7.5 Panel del jurado (RF-CAL)
- **RF-CAL-01** Inicio de sesión con número de jurado y PIN.
- **RF-CAL-02** Mostrar categoría, estilo, bloque, pareja en pista y lista de parejas con su estado (sin puntajes ajenos).
- **RF-CAL-03** Calificar cada rubro con botones táctiles dentro de la escala.
- **RF-CAL-04** Guardar cada valor al tocarlo (parcial).
- **RF-CAL-05** Permitir cambiar valores mientras la hoja no se haya enviado.
- **RF-CAL-06** Habilitar el envío solo con todos los rubros calificados; pedir confirmación.
- **RF-CAL-07** Tras el envío: confirmación de recepción, hoja bloqueada, bitácora impresa.
- **RF-CAL-08** Si se pierde la conexión: conservar lo capturado, indicar el estado de conexión y reenviar al reconectar **sin duplicados** (folio único por envío).
- **RF-CAL-09** Solo permitir calificar la pareja en pista y mientras el bloque esté en curso (validado en el servidor).
- **RF-CAL-10** El jurado nunca ve calificaciones de otros jurados ni el ranking.

### 7.6 Captura de papel (RF-CAP)
- **RF-CAP-01** Seleccionar jurado y bloque; tabla igual a la hoja física con una columna por rubro y total automático.
- **RF-CAP-02** Validación en vivo: fuera de rango (rojo), celda faltante (ámbar), pareja inexistente o repetida.
- **RF-CAP-03** Navegación con Tab y Enter.
- **RF-CAP-04** Marcar origen (tableta o papel) y quién capturó.
- **RF-CAP-05** Si ya hay hoja de tableta del mismo jurado y pareja, exigir resolver el conflicto (lo resuelve el administrador).
- **RF-CAP-06** Doble captura opcional con señalamiento de diferencias.
- **RF-CAP-07** Adjuntar foto de la hoja original, visible para el verificador.

### 7.7 Verificación (RF-VER)
- **RF-VER-01** Cuando todas las hojas de un bloque estén enviadas, el bloque pasa a *En verificación* y el verificador recibe aviso.
- **RF-VER-02** Mostrar al verificador una tabla de hojas por jurado y pareja, con total por hoja.
- **RF-VER-03** Señalar automáticamente: hojas faltantes, valores fuera de rango, **valores atípicos** (total de una pareja que difiere de la mediana de los jurados en más del umbral), conflictos tableta/papel, papel sin foto, alertas de empate en la frontera.
- **RF-VER-04** Marcar cada hoja como *Verificada* o dejar una **observación** con texto.
- **RF-VER-05** Solicitar corrección: genera una solicitud visible para el administrador; el verificador no puede editar.
- **RF-VER-06** Un bloque no puede pasar a *Por confirmar* mientras haya hojas sin verificar **[configurable; activo por defecto]**.
- **RF-VER-07** El verificador ve la propuesta de avance con su desglose y da **visto bueno** o la **devuelve** con motivo.
- **RF-VER-08** Toda acción del verificador queda en el historial.
- **RF-VER-09** Un valor atípico no es un error: solo se señala; ni el sistema ni el verificador cambian calificaciones.

### 7.8 Cálculo, ranking y desempate (RF-RNK)
- **RF-RNK-01** Total del jurado por pareja = Σ (valor del rubro × peso del rubro).
- **RF-RNK-02** Total de la pareja según el método configurado (suma, promedio o descartar extremos).
- **RF-RNK-03** Ranking de mayor a menor total.
- **RF-RNK-04** Si dos parejas en la frontera difieren en un valor ≤ margen de empate, aplicar el desempate.
- **RF-RNK-05** Desempate por prioridad de rubros: se compara el rubro de prioridad 1 (suma entre jurados); si persiste, el de prioridad 2, y así.
- **RF-RNK-06** Desempate por mayoría de jurados: gana la pareja que superó a la otra en más jurados.
- **RF-RNK-07** Si el empate persiste: **empate pendiente** y se ofrece crear bloque de desempate.
- **RF-RNK-08** En el bloque de desempate solo cuenta su propia ronda; decide la más reciente; todas quedan en historial.
- **RF-RNK-09** El sistema nunca decide por sí solo.
- **RF-RNK-10** Mostrar el desglose de cada total (jurado × rubro) para reproducirlo a mano.

### 7.9 Avance y panel de parejas que siguen (RF-AVA, RF-PAN)
- **RF-AVA-01** Un bloque solo puede cerrarse con todas las hojas enviadas, verificadas, propuesta con visto bueno y avance confirmado.
- **RF-AVA-02** Al cerrar se bloquean las calificaciones; solo el administrador reabre, con motivo.
- **RF-PAN-01** Panel interno "Parejas que siguen" por bloque, con estado: *Propuesta*, *Con visto bueno*, *Confirmada*.
- **RF-PAN-02** Para cada pareja que avanza, mostrar su **destino** (bloque siguiente y posición) o "Por asignar".
- **RF-PAN-03** Mostrar alertas de empate pendiente y bloques de desempate creados.
- **RF-PAN-04** Filtros por categoría y estilo y un resumen de embudo: inscritas → presentes → bloques → semifinal → final.
- **RF-PAN-05** Botón "Armar siguiente bloque" con las parejas que siguen (solo organizador).
- **RF-PAN-06** Visible para organizador, administrador, verificador y solo lectura (este último, solo bloques cerrados).

### 7.10 Pantalla pública (RF-PUB)
- **RF-PUB-01** Dirección `/publico` sin usuario; se entra con el enlace de pantalla pública que genera el administrador.
- **RF-PUB-02** Mostrar bloque en curso, pareja en pista y siguiente pareja.
- **RF-PUB-03** Mostrar las **parejas que siguen** solo después de que el organizador confirme.
- **RF-PUB-04** No mostrar puntajes salvo que el organizador lo active.
- **RF-PUB-05** El organizador puede poner la pantalla en pausa o en modo de bienvenida.
- **RF-PUB-06** Legible a distancia (proyector); actualización en menos de 2 s; si pierde conexión muestra el último estado con indicador.

### 7.11 Bitácora y respaldo (RF-AUD)
- **RF-AUD-01** Imprimir cada hoja enviada en la impresora de la laptop servidor.
- **RF-AUD-02** Guardar cada calificación en disco antes de confirmarla y copiar a una USB cada minuto.
- **RF-AUD-03** Historial de toda modificación a hojas enviadas, configuración bloqueada y decisiones de avance: usuario, fecha y hora, valor anterior y nuevo, motivo.
- **RF-AUD-04** Historial **encadenado** (cada registro incluye una firma del anterior) para detectar manipulaciones.
- **RF-AUD-05** Exportar resultados por bloque y del concurso a PDF y CSV.
- **RF-AUD-06** Restaurar desde un respaldo (solo administrador).

---

## 8. Requerimientos no funcionales

| ID | Requerimiento |
|---|---|
| RNF-RED-01 | Funciona sin internet. Ninguna función del evento depende de servicios externos. |
| RNF-RED-02 | Router dedicado, red propia con contraseña, canal fijo; no se usa el wifi del lugar. |
| RNF-RED-03 | Los jurados acceden desde el navegador, sin instalar apps, por una dirección fija. |
| RNF-RED-04 | Soporta al menos 12 dispositivos simultáneos. |
| RNF-DIS-01 | Una falla de red no detiene el concurso: existe el plan de papel. |
| RNF-DIS-02 | No break para laptop servidor y router, mínimo 30 minutos. |
| RNF-DIS-03 | Cada calificación se escribe en disco antes de confirmarse. |
| RNF-DIS-04 | Tras un reinicio inesperado, recupera el estado en menos de 2 minutos. |
| RNF-DIS-05 | Laptop de reserva con copia reciente. |
| RNF-REN-01 | Un valor tocado se guarda y confirma en menos de 1 s. |
| RNF-REN-02 | Un cambio de pareja en pista llega a todos en menos de 2 s. |
| RNF-REN-03 | El ranking se calcula en menos de 3 s. |
| RNF-SEG-01 | Autorización validada **en el servidor**, nunca solo en pantalla. |
| RNF-SEG-02 | PIN y claves cifrados (hash con sal); límite de intentos. |
| RNF-SEG-03 | Red con contraseña y sin conexión a internet. |
| RNF-USA-01 | Panel del jurado usable con una mano, botones ≥ 48 px, alto contraste bajo luz exterior. |
| RNF-USA-02 | Un jurado sin experiencia califica su primera pareja sin instrucciones tras un ensayo de 10 minutos. |
| RNF-USA-03 | Interfaz en español de México; errores en lenguaje claro con qué hacer. |
| RNF-MAN-01 | Rubros, categorías, estilos y reglas son datos de configuración. |
| RNF-MAN-02 | Las reglas de cálculo están aisladas y con pruebas automáticas. |
| RNF-MAN-03 | Instalación documentada en Windows de máximo 30 minutos. |
| RNF-MAN-04 | El modelo incluye el identificador de concurso desde el inicio. |
| RNF-AUD-01 | Todo ranking es reproducible a mano desde las hojas impresas. |
| RNF-AUD-02 | Las calificaciones enviadas no se borran. |

---

## 9. Reglas de negocio

- **RN-01** Gana el mayor total, aunque la diferencia sea de un punto, salvo que esté dentro del margen de empate.
- **RN-02** Dentro del margen se aplica el desempate configurado.
- **RN-03** Si el empate persiste se crea un bloque de desempate; solo cuenta esa ronda; se repite cuantas veces haga falta.
- **RN-04** El sistema propone; el verificador da el visto bueno; el organizador confirma.
- **RN-05** Rubros, pesos, prioridades y reglas se bloquean al abrir el primer bloque.
- **RN-06** El comité define y firma las reglas antes del evento.
- **RN-07** Quien opera el evento no puede corregir un resultado cerrado.
- **RN-08** Un jurado solo califica a la pareja en pista y solo con el bloque en curso.
- **RN-09** Una pareja descalificada o no presentada no cuenta en el ranking, pero se conservan sus hojas.

---

## 10. Modelo de datos

Todas las tablas llevan `concurso_id`, `creado_en` y `modificado_en`.

| Entidad | Campos principales | Notas |
|---|---|---|
| Concurso | nombre, sede, fecha, escala mín/máx, parejas por bloque, parejas que avanzan, margen de empate, método de total, método de desempate, quórum, umbral de atípico, mostrar puntajes en pública, estado de configuración | Un registro por evento |
| Categoría | nombre, edad mín, edad máx, orden | Editable |
| Estilo | nombre, orden | Editable |
| Rubro | nombre, peso (1), prioridad de desempate (opcional), orden, activo | Se bloquea al iniciar |
| Pareja | número, integrante 1 (nombre, edad), integrante 2 (nombre, edad), municipio o grupo, teléfono, categoría, estilo, estado, observaciones | Estados: inscrita, presente, no presentada, baja, descalificada |
| Usuario | nombre, rol, clave (hash), activo, bloqueado | Roles: administrador, organizador, verificador, capturador, solo lectura |
| Jurado | número, nombre, PIN (hash), categorías asignadas, activo, bloqueado | |
| Sesión | usuario o jurado, dispositivo, inicio, último movimiento, activa | Una activa por jurado |
| Bloque | número, categoría, estilo, tipo, fase, bloque origen, estado, orden en la cola | Tipos: normal, semifinal, final, desempate |
| Pareja en bloque | bloque, pareja, orden de salida, estado, resultado | Resultado: sin resultado, avanza, no avanza, empate pendiente |
| Calificación | bloque, pareja, jurado, rubro, valor, estado (parcial, enviada, corregida), origen (tableta, papel), capturado por, **folio de envío** | Un registro por rubro |
| Hoja de papel | bloque, jurado, archivo de foto, capturado por | Opcional |
| Verificación | bloque, pareja, jurado, estado (verificada), verificador, fecha | Una por hoja |
| Observación | bloque, pareja, jurado, autor, texto, estado (abierta, atendida) | Del verificador |
| Solicitud de corrección | bloque, hoja, solicitante, motivo, estado, atendida por | Al administrador |
| Visto bueno | bloque, propuesta, verificador, decisión (aprobada, devuelta), motivo, fecha | Previo a la confirmación |
| Resultado de bloque | bloque, pareja, total, posición, detalle de desempate, confirmado por, fecha | Se genera al confirmar |
| Historial | entidad, id del registro, usuario, valor anterior, valor nuevo, motivo, firma encadenada, fecha | Solo se agrega |
| Pantalla | enlace, estado (activa, pausa, bienvenida), modo | Para `/publico` |

### 10.1 Formato de importación CSV de parejas
Columnas en este orden, con encabezado: `integrante1_nombre, integrante1_edad, integrante2_nombre, integrante2_edad, municipio_o_grupo, telefono, categoria, estilo, observaciones`. Se rechazan filas con categoría o estilo inexistente y se muestra un reporte por fila antes de importar.

---

## 11. Criterios de aceptación

Formato Dado / Cuando / Entonces. Todos se prueban en el simulacro.

### Configuración y usuarios
- **CA-01** Dado un concurso nuevo, cuando se agrega un séptimo rubro, entonces la hoja del jurado y la tabla del capturador muestran siete columnas y el total suma los siete.
- **CA-02** Dados dos rubros con prioridad 1, cuando se intenta iniciar, entonces el sistema lo impide y los señala.
- **CA-03** Dado un bloque abierto, cuando alguien intenta agregar o quitar un rubro, entonces se impide salvo que el administrador lo desbloquee con motivo.
- **CA-04** Dado un PIN incorrecto tres veces, entonces el jurado queda bloqueado y solo el administrador lo libera; los intentos quedan registrados.
- **CA-05** Dada una segunda sesión del mismo jurado, entonces la primera se cierra y el organizador recibe aviso.

### Inscripciones y bloques
- **CA-06** Dos parejas capturadas seguidas reciben números distintos y consecutivos.
- **CA-07** Dado un integrante de 14 años en infantil de 4 a 12, entonces se alerta y solo se guarda con autorización y motivo.
- **CA-08** Dadas 13 parejas de la misma categoría y estilo con bloques de 5, entonces se proponen tres bloques ajustables a mano.
- **CA-09** Dado un bloque en curso, cuando se intenta abrir otro, entonces se impide.

### Panel del jurado
- **CA-10** Dado un jurado que calificó el vestuario al subir, cuando cierra y reabre la pantalla, entonces el valor sigue guardado como parcial.
- **CA-11** Dado un rubro sin calificar, entonces el botón de envío está deshabilitado; con todos pide confirmación y al aceptar muestra recepción.
- **CA-12** Dada una pérdida de red durante la captura, cuando vuelve, entonces los datos se reenvían solos, sin duplicados, y la pantalla lo indica.
- **CA-13** Dado un jurado con sesión, entonces no puede ver calificaciones ajenas ni el ranking.
- **CA-14** Dado un intento de enviar la calificación de una pareja que no está en pista (por manipulación del navegador), entonces el servidor lo rechaza.
- **CA-15** Dado un doble toque en "Enviar", entonces se guarda una sola hoja.

### Captura de papel
- **CA-16** Un valor de 12 en escala 1 a 10 marca la celda en rojo y no permite guardar.
- **CA-17** Dado que ya existe hoja de tableta para el mismo jurado y pareja, entonces se exige resolver el conflicto y se registra la decisión.
- **CA-18** Dada una doble captura con diferencia, entonces se señala la celda que difiere.

### Verificación (nuevo)
- **CA-19** Dado un bloque con todas las hojas enviadas, entonces pasa a *En verificación* y el verificador recibe aviso.
- **CA-20** Dado un total de pareja que difiere de la mediana más que el umbral, entonces la hoja aparece señalada como atípica, sin modificarse.
- **CA-21** Dado un verificador, cuando intenta editar una calificación, entonces el sistema lo impide.
- **CA-22** Dada una hoja sin verificar, cuando el organizador intenta pasar a *Por confirmar*, entonces el sistema lo impide y muestra cuáles faltan.
- **CA-23** Dada una propuesta devuelta por el verificador, entonces el organizador no puede confirmarla hasta un nuevo visto bueno.
- **CA-24** Una solicitud de corrección del verificador aparece en la bandeja del administrador.

### Cálculo y avance
- **CA-25** Dada una pareja con 8, 9, 7, 8, 9 y 9 y pesos en 1, el total del jurado es 50.
- **CA-26** Dados totales 51 y 50 con margen 0, pasa la de 51 sin desempate.
- **CA-27** Dados dos totales de 50 y el rubro de prioridad 1 con suma 5 contra 3, se propone la de 5.
- **CA-28** Dado un empate persistente, se marca empate pendiente y se ofrece crear el bloque de desempate con solo esas parejas.
- **CA-29** Dado un bloque de desempate calificado, la decisión usa solo esa ronda; si empata, se puede crear otro.
- **CA-30** Una propuesta no se aplica hasta que el organizador la confirma.
- **CA-31** Con un jurado sin enviar todas sus hojas, el organizador no puede cerrar y se muestra qué falta.
- **CA-32** Con el bloque cerrado, nadie puede cambiar una calificación salvo el administrador, reabriendo con motivo.
- **CA-33** El organizador no puede reabrir bloques ni corregir hojas enviadas.

### Panel de parejas que siguen y pantalla pública (nuevo)
- **CA-34** Dada una propuesta sin confirmar, el panel interno la muestra como *Propuesta* o *Con visto bueno*, y la pantalla pública **no** la muestra.
- **CA-35** Dada una confirmación, el panel interno muestra a las parejas con su destino y la pantalla pública las muestra en menos de 2 s.
- **CA-36** Con "mostrar puntajes" apagado, la pantalla pública no muestra ningún puntaje.
- **CA-37** Dada una dirección `/publico` sin un enlace de pantalla pública válido, no se muestra contenido.
- **CA-38** Dada la pantalla pública sin conexión, muestra el último estado con un indicador visible.
- **CA-39** Dado el rol solo lectura, el panel muestra únicamente bloques cerrados.

### Respaldo y auditoría
- **CA-40** Una hoja enviada genera la impresión con jurado, pareja, valores, total y hora.
- **CA-41** Dada una desconexión brusca de la laptop, al encender recupera el estado sin perder calificaciones confirmadas.
- **CA-42** Dado el ranking de un bloque, cada total se reproduce a mano con las hojas impresas.
- **CA-43** Dada una modificación directa a la base de datos, la verificación de la cadena del historial detecta la alteración.
- **CA-44** Dado un respaldo, el administrador puede restaurar y el sistema vuelve al estado de esa copia.

---

## 12. Plan de pruebas (QA del software)

Independiente del rol Verificador del evento. Se ejecuta antes del evento.

| Prueba | Qué valida |
|---|---|
| Unitarias del módulo de cálculo | Suma con pesos, promedio, descartar extremos, margen, desempate por rubros y por mayoría, empate pendiente, desempates encadenados |
| Casos límite | Bloque de 4, 3 o 1 pareja; pareja descalificada; todos empatados; pesos distintos; escala 1 a 5 |
| Permisos | Cada rol intenta cada acción de la matriz 3.3; el servidor debe rechazar lo prohibido |
| Concurrencia | 5 jurados enviando al mismo tiempo; doble envío; reintentos |
| Red | Apagar el wifi de una tableta, del router y reconectar |
| Energía | Desconectar la laptop; verificar recuperación y no break |
| Respaldo | Restaurar en la laptop de reserva y comparar totales |
| Simulacro completo | Concurso falso de punta a punta, con empate provocado, semifinal y final, con las personas reales que operarán |
| Usabilidad | Un jurado sin experiencia califica tras 10 minutos de ensayo |

---

## 13. Fases

- **MVP (primer evento):** todo lo descrito en este documento.
- **Fase 2:** doble captura mejorada, ficha PDF más completa, pantalla pública con más modos, importación de inscripciones desde un servicio externo.
- **Fase 3:** versión instalable para otros concursos con plantillas de configuración y varios eventos en una instalación.

---

## 14. Supuestos y pendientes por confirmar

**Con el comité (antes del evento):**
- [ ] Bases oficiales de Nicolás Flores: categorías, edades y estilos aceptados.
- [ ] Lista final de rubros, pesos y escala (se supuso 1 a 10).
- [ ] Margen de empate y orden de desempate, por escrito y firmado.
- [ ] Total por pareja: suma, promedio o descartar extremos.
- [ ] Número de jurados por bloque (se supuso 5) y **quórum** si falta uno.
- [ ] Tamaño de bloque y parejas que avanzan (se supuso 5 y 2).
- [ ] Cuántas parejas pasan a semifinal y a final, y si la semifinal mezcla estilos.
- [ ] Regla para una pareja interrumpida o que debe repetir.
- [ ] Si la pantalla pública puede mostrar puntajes.

**De diseño:**
- [ ] Umbral de "valor atípico".
- [ ] Si el verificador ve el ranking antes del cierre (se supuso que sí, solo en verificación).
- [ ] Tiempo de inactividad para cerrar sesión (se supuso 15 minutos).
- [ ] Quién custodia las claves del administrador.
- [ ] Si el rol solo lectura se usa en el primer evento.
- [ ] Si hay un jurado presidente con permisos distintos.

**De equipo:**
- [ ] Laptop servidor con Windows y laptop de reserva · router dedicado · tabletas o celulares (¿los jurados tienen? ¿se prestan?) · impresora · no break · memorias USB · fecha del simulacro.
