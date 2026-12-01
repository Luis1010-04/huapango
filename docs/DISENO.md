# Sistema de Gestión de Concursos de Huapango — Diseño del MVP

**Versión 0.3** · Complementa `SRS.md` v1.2 y `REQUERIMIENTOS.md` v0.4 (qué hace) y `ARQUITECTURA.md` (cómo se construye).
**Referencia visual ya hecha:** lienzo con las vistas de ejemplo del juez y del capturador: https://claude.ai/artifact/9QUgfqwoNRbu1XaMvBatDx
*(Esos ejemplos fijaron colores y estructura; este documento los amplía a todos los roles y estados. Donde difieran, manda este documento.)*

> Los wireframes de texto muestran **estructura y contenido**, no medidas finales. Los identificadores `J-02`, `O-03`, etc. son los nombres de pantalla; `RF-…` y `CA-…` remiten a `REQUERIMIENTOS.md`.

---

## 0. Cambios del 28-nov-2026 (convocatoria 2027)

**Capturador de mesa (C):** la mesa es una **categoría** (Mesa Infantil, Mesa Juvenil, Mesa Adulto), no un estilo. El **estilo se elige** con seis botones grandes. Primera acción: **buscar pre-registro por nombre**; al elegirlo se precargan los datos. Lista de documentos según la categoría de cada integrante (infantil y juvenil: acta, CURP, foto, pre-registro; adulto: INE, foto, pre-registro), con casillas de "recibido". Banner de alerta cuando la categoría calculada no coincide con la mesa ("Esta pareja es Adulto, llévala a la mesa Adulto"). Etiqueta "Definida por sistema / por capturador" y observación obligatoria al cambiarla. Campo de número de tarjeta en grande, con rechazo de duplicados y rango. Botón "Imprimir hoja de confirmación y pago".

**Cobrador / Caja (K), nueva:** un buscador grande por **número de tarjeta** (y por nombre). Ficha de la pareja en solo lectura con estado, cuota ($300) y botones **"Marcar pagado"** (genera folio) y **"Devolver a mesa"** (con motivo). Resumen "Corte de caja" con total y lista de folios. Sin edición de datos.

**Organizador de escena (O):** al armar bloques solo aparecen parejas **pagadas**; las demás se muestran bloqueadas con insignia "Sin pago".

**Administrador técnico:** pantalla de **importar CSV** del pre-registro con vista previa, filas con error y botón "Confirmar importación".

**Premios:** pantalla de configuración con la tabla de la convocatoria (por categoría: 1.er lugar por estilo y adicional de campeón de campeones), con total y comparación contra la bolsa anunciada. El bloque de campeón de campeones muestra los seis estilos de una categoría.

**Fuera del diseño:** tríos de amenización musical. Categoría "Pequeños huapangueritos" eliminada de las pantallas.

**Segundo ajuste del 28-nov:**
- **Jurado:** las filas se identifican **solo con el número de tarjeta** (sin nombres, municipio ni grupo). Se elimina el botón "Solicitar corrección"; tras enviar, la hoja queda bloqueada.
- **Maestro de ceremonia:** encabezado Estilo · Categoría · Bloque N y, por pareja, **municipio o grupo** (con número). Sin nombres.
- **Pantalla pública / invitados:** una sola vista con "En tarima" y "Siguiente bloque", solo bloques autorizados.
- **Auditor:** padrón con filtros (categoría, estilo, pago, municipio o grupo) y vista de **bloques generados** con advertencias (mismo grupo, números consecutivos), botones "Autorizar" e "Imprimir". El **Encargado** tiene el mismo botón de autorizar.
- **Organizador:** botón "Generar bloques" con vista previa y semilla; no puede llamar bloques no autorizados.
- **Capturador:** municipio obligatorio y grupo opcional con autocompletado.

---

## 0.1 Cambios del 24-nov-2026

> El diseño visual sigue en pausa por decisión del equipo; esto solo fija **qué debe contener cada pantalla** para cuando se retome.

**Pantalla del jurado (J):** ahora es **una tabla de bloque completo**. Una fila por pareja (número de tarjeta en grande), una columna por rubro y un total por fila que se calcula al momento. Entrada de enteros con teclado numérico grande o selector; la tabla debe caber en tableta sin desplazarse para bloques de hasta 8 filas. Antes de enviar, un resumen de celdas vacías. Un único botón "Enviar hoja". Las parejas ausentes aparecen atenuadas y "No presentada". Estado "Pausa de evaluación" cuando no hay nada que calificar. Hojas previas en solo lectura; botón "Solicitar corrección" tras enviar. La pantalla anterior de "pareja en pista" queda descartada.

**Pantalla del maestro de ceremonia (MC), nueva:** texto muy grande y legible a distancia. Encabezado: **Estilo · Categoría · Bloque N**. Debajo, las parejas con número y nombres. Sin menús, sin datos de puntaje; se actualiza sola al llamar el bloque.

**Organizador de escena (O):** vista de control con la lista de parejas del bloque, casillas de presente/ausente, indicador "hojas recibidas X de N" (sin valores) y botón "Llamar siguiente bloque" que solo se activa con todas las hojas o con excepción autorizada. Sin cronómetro.

**Auditor (A):** en vivo, cola de hojas por revisar con alertas. En la reunión de evaluación, una **pantalla de aceptación** con la tabla completa (una fila por pareja, una columna por jurado, desglose por rubro al desplegar), las que pasan **remarcadas**, las dudosas marcadas, y los botones "Aceptar propuesta" y "Corregir con motivo". Registro de asistentes y acuerdos.

**Encargado de evento (E):** panel de excepciones (reabrir bloque, autorizar correcciones, reactivar pareja), revisión de categorías cambiadas a mano y visto bueno final.

**Capturador de mesa (C):** formulario con estilo fijo, categoría calculada y editable (con campo de observación obligatorio al cambiarla y etiqueta "definida por sistema / por capturador"), aviso de diferencia de edad mayor a 4 años, casillas de acta y firma de tutor, campo del número de tarjeta con confirmación en grande y alerta de duplicado o fuera de rango; impresión de hoja de confirmación.

**Pantalla pública:** fase, bloque en curso, "Pausa" y solo resultados ya decididos.

**Accesibilidad para horas largas:** modo oscuro opcional, contraste alto y avisos de batería baja en tabletas de jurado.

---

## 1. Principios de diseño

1. **El jurado nunca debe dudar.** Siempre sabe: a quién califica, qué le falta, si su envío llegó y si hay conexión.
2. **Una pantalla, una tarea.** El jurado califica; el organizador conduce; el verificador revisa. Nadie ve botones que no le tocan.
3. **Mostrar el estado, no esconderlo.** Conexión, hoja, bloque y respaldo siempre visibles, con icono **y** texto (nunca solo color).
4. **Prevenir antes que corregir.** El botón de enviar se habilita solo cuando está completo; los errores se marcan al escribirlos.
5. **Pensado para el evento:** luz exterior, una mano, prisa, tabletas de distintos tamaños, personas con poca práctica.
6. **Lo delicado cuesta un paso más.** Reabrir, corregir o confirmar piden confirmación y motivo.
7. **Español de México, lenguaje del concurso:** "pareja en pista", "bloque", "hoja", "rubro". Nada de jerga técnica en pantalla.

---

## 2. Sistema visual

### 2.1 Color

| Uso | Valor | Contraste / nota |
|---|---|---|
| Fondo | `#F5F1EA` | Cálido, descansa la vista |
| Tarjeta / superficie | `#FFFFFF` | Borde `#D9D2C3` |
| Texto principal | `#1D2433` | 14:1 sobre el fondo |
| Texto secundario | `#4F5768` | 6:1 sobre el fondo |
| Principal (acciones, selección) | `#0F5C63` | Texto blanco encima: 7:1 |
| Acento / acción primaria | `#F0A22E` | Texto `#1D2433` encima |
| Acento decorativo | `#A3174F` | Solo franja y detalles, **nunca** estados |
| Éxito | fondo `#E3F2EE`, texto `#0B4A40`, borde `#8CC7B8` | |
| Advertencia | fondo `#FFF3DC`, texto `#5E3B00`, borde `#ECC67A` | |
| Error | fondo `#FDECEA`, texto `#7A1A13`, borde `#E8A39D`, icono `#B3261E` | |
| Encabezado | `#1D2433` con texto blanco y rótulo en `#F0A22E` | |
| Franja decorativa | Repetición de `#F0A22E`, `#A3174F`, `#0F5C63` bajo el encabezado, 6 px | Inspirada en bordados de la Huasteca |

**Regla:** el color nunca es la única señal. Estado = icono + palabra + color.

### 2.2 Tipografía
- **Títulos y números grandes:** Space Grotesk (600 y 700).
- **Texto e interfaz:** Inter (400, 500, 600).
- Mínimos: texto 16 px; etiquetas 14 px; en tableta del jurado, valores de calificación 20 px; en pantalla pública, número de pareja 120 px o más.
- Los números (totales, puntajes) usan cifras tabulares para que se alineen.

### 2.3 Espaciado y forma
- Escala de 4 px (4, 8, 12, 16, 24, 32).
- Esquinas: 10 px en botones y campos, 16 px en tarjetas.
- **Área táctil mínima 48 px** en el panel del jurado (botones de calificación de 52 px recomendados); 44 px en el resto.
- Separación mínima de 8 px entre botones táctiles para evitar toques erróneos.

### 2.4 Iconos
Línea de 1.75 a 2 px, sin relleno, sin emojis. Conjunto mínimo: conexión, candado, advertencia, éxito, reloj, impresora, USB, usuario, flecha, cámara, ojo, historial.

### 2.5 Movimiento
Casi nulo: transiciones de 150 ms. Un cambio de pareja en pista se resalta con un destello suave de 600 ms y un sonido opcional corto, **apagado por defecto**. Respetar "reducir movimiento" del dispositivo.

---

## 3. Mapa de pantallas

| ID | Pantalla | Rol | Dispositivo | Módulo |
|---|---|---|---|---|
| **J-01** | Entrada del jurado | Jurado | Tableta/celular | M06 |
| **J-02** | Calificación de la pareja en pista | Jurado | Tableta | M06 |
| **J-03** | Revisión y envío | Jurado | Tableta | M06 |
| **J-04** | Espera y fin de bloque | Jurado | Tableta | M06 |
| **O-01** | Control del evento | Organizador | Laptop | M05 |
| **O-02** | Armado de bloques | Organizador | Laptop | M04 |
| **O-03** | Parejas que siguen | Organizador, verificador, lectura | Laptop | M10 |
| **O-04** | Propuesta de avance y confirmación | Organizador | Laptop | M10 |
| **V-01** | Verificación del bloque | Verificador | Laptop/tableta | M08 |
| **V-02** | Visto bueno a la propuesta | Verificador | Laptop/tableta | M08 |
| **C-01** | Captura de hoja de papel | Capturador | Laptop | M07 |
| **C-02** | Inscripción de pareja | Capturador, organizador | Laptop | M03 |
| **A-01** | Configuración del concurso | Admin, organizador | Laptop | M01 |
| **A-02** | Usuarios y PIN | Admin | Laptop | M02 |
| **A-03** | Solicitudes, reaperturas y correcciones | Admin | Laptop | M08, M12 |
| **A-04** | Respaldo y bitácora | Admin | Laptop | M12 |
| **P-01** | Pantalla pública | Pública | Proyector/TV | M11 |
| **E-01** | Estado del sistema | Admin, organizador | Laptop | M12 |

---

## 4. Pantallas del jurado (tableta, horizontal)

### J-01 · Entrada
```
┌───────────────────────────────────────────────────────────┐
│ ▓▓▓ franja ▓▓▓                                             │
│        CONCURSO NACIONAL DE HUAPANGO PROFESIONAL           │
│                  Nicolás Flores                            │
│                                                            │
│              Número de jurado     [  3  ▾ ]                │
│              PIN                  [ • • • • ]              │
│                                                            │
│                  [   ENTRAR   ]                            │
│                                                            │
│   Si olvidaste tu PIN o se bloqueó, avisa al organizador.  │
└───────────────────────────────────────────────────────────┘
```
- Teclado numérico grande para el PIN.
- Error: "PIN incorrecto. Te quedan 2 intentos." Tras el tercero: "Tu cuenta está bloqueada. Avisa al administrador."
- Si ya hay una sesión de ese jurado: aviso "Se cerrará la sesión anterior de este jurado. ¿Continuar?" (CA-05).

### J-02 · Calificación de la pareja en pista (pantalla principal)
```
┌ Concurso · Infantil · Estilo: Huasteco ─ Jurado 3 · Bloque 2 ──── ● Conectado ┐
│ ▓▓▓ franja ▓▓▓                                                                 │
├───────────────┬────────────────────────────────────────────────────────────────┤
│ PAREJAS       │  Pareja en pista                                  TOTAL        │
│ DEL BLOQUE    │  No. 3                                             26 / 60     │
│               │                                                                │
│ ① Enviada ✓   │  Vestuario        [1][2][3][4][5][6][7][8][●9][10]      9      │
│ ② Enviada ✓   │  Coreografía      [1][2][3][4][5][6][7][●8][9][10]      8      │
│ ③ En pista ◐  │  Autenticidad     [1][2][3][4][5][6][●7][8][9][10]      7      │
│ ④ Pendiente   │  Precisión        [1][2][3][4][5][6][7][8][9][10]       —      │
│ ⑤ Pendiente   │  Ritmo            [1][2][3][4][5][6][7][8][9][10]       —      │
│               │  Proyección esc.  [1][2][3][4][5][6][7][8][9][10]       —      │
│               │                                                                │
│               │  3 de 6 rubros calificados     [ Revisar y enviar ]  (inactivo)│
└───────────────┴────────────────────────────────────────────────────────────────┘
```
**Contenido y comportamiento**
- Encabezado fijo: concurso, categoría, estilo, número de jurado, bloque, **indicador de conexión** (J-04 detalla estados).
- Lista de parejas del bloque a la izquierda: número, estado (*Pendiente*, *En pista*, *Enviada*). **Sin puntajes de nadie más.** Solo la pareja en pista es editable (RF-CAL-09, CA-14).
- Los rubros salen de la configuración: si hay 7, hay 7 filas (CA-01). Si la escala es 1 a 5, hay 5 botones.
- Cada toque se guarda al instante como parcial (CA-10). Tocar el mismo valor otra vez no lo borra; para cambiarlo se toca otro.
- Un rubro sin calificar muestra "—". El **total propio** se actualiza al vuelo.
- "Revisar y enviar" se habilita solo con todos los rubros (CA-11).
- Cambio de pareja en pista: la pantalla cambia sola con destello breve y un aviso "Ahora: pareja No. 4".
- Si el jurado tiene algo sin enviar y cambia la pareja en pista: aviso fuerte "Tienes una hoja sin enviar de la pareja No. 3" con botón para volver a ella (el organizador también lo ve en O-01).
- Medidas: botones de 52 × 52 px con 6 px de separación; fila de 64 px de alto.

### J-03 · Revisión y envío
```
┌──────────────────────────────────────────────────────┐
│  Revisa tu calificación · Pareja No. 3               │
│                                                      │
│  Vestuario 9   Coreografía 8   Autenticidad 7        │
│  Precisión 9   Ritmo 8         Proyección 8          │
│                                                      │
│  TOTAL  49 / 60                                      │
│                                                      │
│  Después de enviar ya no podrás cambiarla.           │
│                                                      │
│       [ Volver y corregir ]      [ ENVIAR ]          │
└──────────────────────────────────────────────────────┘
```
- Tras el envío: botón deshabilitado al instante (evita doble toque, CA-15) y estado **"Enviando…"**.
- Éxito: "**Enviada.** Llegó al servidor a las 14:32:10." + marca ✓ en la lista.
- Sin respuesta: "**Pendiente de envío.** Está guardada en esta tableta y se enviará sola." (no vuelve a pedir enviar).

### J-04 · Estados de conexión y de espera
| Estado | Indicador (encabezado) | Mensaje |
|---|---|---|
| Conectado | ● verde + "Conectado" | — |
| Reconectando | ◐ ámbar + "Reconectando…" | "Tus calificaciones se guardan en esta tableta." |
| Sin conexión | ○ rojo + "Sin conexión" | Banner permanente: "Sin conexión. Sigue calificando; se enviarán solas al reconectar. Si tarda, usa tu tarjeta de papel." |
| Envíos pendientes | Contador "2 por enviar" junto al indicador | Se vacía al reconectar |
| Esperando pareja | Pantalla con el nombre del bloque | "Esperando a que el organizador llame a la siguiente pareja." |
| Fin de bloque | Resumen de sus hojas enviadas | "Gracias. Bloque 2 enviado. Espera el siguiente bloque." |
| Sesión cerrada | Pantalla J-01 con aviso | "Tu sesión se cerró porque se abrió en otro dispositivo." |

---

## 5. Pantallas del organizador

### O-01 · Control del evento (laptop, pantalla principal del organizador)
```
┌ Bloque 2 · Infantil · Huasteco · EN CURSO ────── ● Servidor  ● USB hace 20 s  ● Impresora ┐
├──────────────────────────────┬──────────────────────────────────────────────────────────┤
│ ORDEN DE SALIDA              │  PAREJA EN PISTA:  No. 3                                  │
│ ① Calificada                 │  [ Llamar siguiente (No. 4) ]   [ Marcar en pista ]       │
│ ② Calificada                 │                                                          │
│ ③ En pista  ◀                │  HOJAS DE LA PAREJA No. 3                                │
│ ④ Pendiente                  │  Jurado 1 ✓ enviada     Jurado 4 ◐ en curso (4 de 6)     │
│ ⑤ Pendiente                  │  Jurado 2 ✓ enviada     Jurado 5 ○ sin iniciar           │
│                              │  Jurado 3 ✓ enviada                                       │
│ [ No presentada… ]           │                                                          │
│                              │  TABLA DE AVANCE (jurado × pareja)                       │
│                              │        ①  ②  ③  ④  ⑤                                    │
│                              │   J1   ✓  ✓  ✓  ·  ·                                    │
│                              │   J2   ✓  ✓  ✓  ·  ·                                    │
│                              │   J3   ✓  ✓  ✓  ·  ·                                    │
│                              │   J4   ✓  ✓  ◐  ·  ·                                    │
│                              │   J5   ✓  ✓  ·  ·  ·                                    │
│                              │                                                          │
│                              │  [ Cerrar calificación del bloque ]  (inactivo: faltan 3) │
└──────────────────────────────┴──────────────────────────────────────────────────────────┘
```
- La barra superior resume la salud: servidor, **USB** (tiempo desde la última copia), impresora.
- "Marcar en pista" pide confirmación solo si hay hojas sin enviar de la pareja anterior (muestra cuáles).
- El botón de cierre dice **qué falta** cuando está inactivo ("Faltan 3 hojas: J4 pareja 3, J5 pareja 3…") (CA-31).
- Un jurado desconectado aparece con ○ gris y "sin conexión desde 14:30".
- Estados del bloque como línea de pasos en la parte superior: **En curso → En verificación → Por confirmar → Cerrado**.

### O-02 · Armado de bloques
```
┌ Bloques ───────────────── [ Proponer bloques ] [ + Bloque vacío ] ─ Filtros: Categoría ▾ Estilo ▾ ┐
│ SIN ASIGNAR (3)      │ BLOQUE 1  Infantil·Huasteco  [Listo]      │ BLOQUE 2  Infantil·Huasteco     │
│ ┌──────────────┐     │ ① Pareja 07  ② Pareja 12  ③ Pareja 03     │ ① Pareja 05  ② Pareja 09 …      │
│ │ Pareja 21    │     │ ④ Pareja 18  ⑤ Pareja 02                  │                                 │
│ └──────────────┘     │ [ Sortear orden ]  [ Abrir bloque ]       │ …                               │
└──────────────────────────────────────────────────────────────────────────────────────────────────┘
```
- Arrastrar y soltar parejas entre bloques; flechas para reordenar (alternativa al arrastre para uso táctil).
- Cada bloque muestra su categoría, estilo, número de parejas y estado.
- Advertencias: "Bloque con 3 parejas (lo normal son 5)", "Mezcla de estilos", "Pareja de otra categoría".
- Las parejas de un bloque en curso o cerrado no se pueden mover.

### O-03 · Parejas que siguen (panel interno)
```
┌ Parejas que siguen ───────────────────────── Categoría ▾  Estilo ▾ ─────────────────────────────┐
│ EMBUDO:  Inscritas 40 → Presentes 38 → Bloques cerrados 5 de 8 → Siguen 10 → Semifinal 0 de 2     │
├──────────────────────────────────────────────────────────────────────────────────────────────────┤
│ BLOQUE 1 · Infantil·Huasteco · CERRADO                                                           │
│   ✓ Pareja 12   1.º  248 pts   → Semifinal 1 · posición por sortear      [Confirmada]            │
│   ✓ Pareja 03   2.º  245 pts   → Semifinal 1 · posición por sortear      [Confirmada]            │
│ BLOQUE 2 · Infantil·Huasteco · POR CONFIRMAR                                                      │
│   ◐ Pareja 09   1.º  251 pts   → Por asignar                  [Propuesta · con visto bueno]      │
│   ⚠ Parejas 05 y 14  empate en 2.º lugar   [ Crear bloque de desempate ]                         │
│ BLOQUE 3 · … EN VERIFICACIÓN                                                                      │
├──────────────────────────────────────────────────────────────────────────────────────────────────┤
│ [ Armar siguiente bloque con las parejas confirmadas ]                                           │
└──────────────────────────────────────────────────────────────────────────────────────────────────┘
```
- Una fila por pareja que avanza: número, lugar, puntaje, **destino** y **estado de la decisión** (*Propuesta*, *Con visto bueno*, *Confirmada*) (RF-PAN-01, RF-PAN-02).
- Los empates pendientes se resaltan con advertencia y un botón directo.
- Desplegable por pareja: desglose por jurado y rubro.
- El rol **solo lectura** ve esta pantalla solo con bloques cerrados (CA-39).

### O-04 · Propuesta de avance y confirmación
```
┌ Bloque 2 · Propuesta de avance ──────────────────────────────────────────────┐
│ RANKING                                                                      │
│  1.º Pareja 09   251   J1 50  J2 49  J3 52  J4 50  J5 50                     │
│  2.º Pareja 05   247   …                                                     │
│  3.º Pareja 14   247   …        ⚠ Empate con la 2.ª (margen 0)               │
│  4.º Pareja 02   240                                                         │
│  5.º Pareja 18   236                                                         │
│                                                                              │
│  Desempate aplicado: prioridad de rubros → persiste el empate                │
│  Visto bueno del verificador: ✓ aprobado 14:41 (Verificador)                 │
│                                                                              │
│  [ Crear bloque de desempate ]        [ Confirmar: avanza Pareja 09 ]        │
└──────────────────────────────────────────────────────────────────────────────┘
```
- El botón "Confirmar" está inactivo sin visto bueno y dice por qué (CA-23).
- Siempre se muestra qué desempate se aplicó y por qué (RF-RNK-10).
- Confirmar abre un diálogo con la lista final y pide la clave del organizador.

---

## 6. Pantallas del verificador

### V-01 · Verificación del bloque
```
┌ Verificación · Bloque 2 · 25 de 25 hojas enviadas ──────────────── [ Pedir corrección ] ┐
│ FILTRO: ☑ Solo alertas (4)        Jurado ▾    Pareja ▾                                   │
├───────────────────────────────────────────────────────────────────────────────────────────┤
│        Pareja ①     Pareja ②     Pareja ③     Pareja ④      Pareja ⑤                      │
│ J1     49 ✓         47 ✓         50 ✓         45 ✓          46 ✓                          │
│ J2     48 ✓         47 ✓         49 ✓         44 ✓          47 ✓                          │
│ J3     50 ✓         46 ✓         ⚠ 38  atípico  45 ✓        46 ✓                          │
│ J4     49 ✓         48 ✓         50 ✓         ⚠ papel sin foto 47 ✓                       │
│ J5     49 ✓         47 ✓         49 ✓         45 ✓          46 ✓                          │
├───────────────────────────────────────────────────────────────────────────────────────────┤
│ Hoja seleccionada: J3 · Pareja ③  (tableta, 14:12:05)                                     │
│ Vestuario 7 · Coreografía 6 · Autenticidad 6 · Precisión 6 · Ritmo 6 · Proyección 7       │
│ Mediana de los demás jurados: 49 (diferencia 11, umbral 8)                                │
│ Observación: [____________________________]   [ Marcar verificada ]  [ Dejar observación ]│
└───────────────────────────────────────────────────────────────────────────────────────────┘
```
- Alertas posibles: faltante, fuera de rango, **atípico**, conflicto tableta/papel, papel sin foto, empate en la frontera (RF-VER-03).
- Aviso permanente: **"Un valor atípico no es un error. Solo se señala."** (RF-VER-09).
- El verificador **no tiene campos editables en calificaciones**; solo observaciones y verificación.
- "Pedir corrección" crea una solicitud para el administrador con el motivo.
- Barra de avance: "18 de 25 hojas verificadas".

### V-02 · Visto bueno
Muestra la misma propuesta que O-04 (solo lectura) con dos botones: **[ Aprobar propuesta ]** y **[ Devolver con motivo ]**. Tras aprobar queda "Con visto bueno" y se avisa al organizador.

---

## 7. Pantallas del capturador y de inscripciones

### C-01 · Captura de hoja de papel
Ya diseñada en el lienzo de referencia. Reglas adicionales:
- Encabezado igual al papel: número de jurado, nombre, bloque, estilo.
- Columnas generadas con los rubros configurados; total automático.
- Celda fuera de rango en **rojo** con texto "Debe ir de 1 a 10"; celda faltante en **ámbar**; avisos arriba de la tabla.
- Tab y Enter avanzan; al final de la fila pasa a la siguiente pareja.
- Conflicto con una hoja de tableta: diálogo "Ya existe una hoja de tableta de este jurado para esta pareja. Se enviará al administrador para resolverlo." (RF-CAP-05).
- Adjuntar foto de la hoja firmada (obligatorio si la configuración lo exige).
- El capturador **no ve** ranking ni totales de otras hojas.

### C-02 · Inscripción de pareja
```
┌ Nueva pareja ───────────────────────────────────────────────┐
│ No. de pareja: 23 (automático)                              │
│ Integrante 1  [nombre completo]  Edad [ 9 ]                 │
│ Integrante 2  [nombre completo]  Edad [ 10 ]                │
│ Municipio o grupo [______________]   Teléfono [__________]  │
│ Categoría [ Infantil ▾ ]   Estilo [ Huasteco ▾ ]            │
│ Observaciones [__________________________________]          │
│                                                             │
│ ✓ Edades dentro de Infantil (4 a 12)                        │
│ ⚠ Posible duplicado: pareja 11 con el mismo teléfono        │
│                  [ Cancelar ]  [ Guardar y ver ficha ]      │
└─────────────────────────────────────────────────────────────┘
```
- Validaciones al escribir, con mensajes claros (CA-06, CA-07).
- Excepción de edad: botón "Autorizar excepción" visible solo para organizador y administrador, con motivo.
- Tras guardar: vista previa de la **ficha PDF** (número, categoría, estilo, bloque, orden de salida).
- Lista de parejas con búsqueda, filtros y estado.

---

## 8. Pantallas del administrador

### A-01 · Configuración
Secciones en pestañas: **Concurso · Rubros · Categorías y estilos · Reglas de avance · Pantalla pública**.
- **Rubros:** lista ordenable; cada fila con nombre, peso (1 por defecto) y prioridad de desempate (vacía = no participa). Duplicados de prioridad se marcan en rojo con el texto "Dos rubros tienen la misma prioridad".
- **Reglas de avance:** parejas por bloque, parejas que avanzan, margen de empate, método de total, método de desempate, quórum, umbral de atípico.
- Barra inferior: "Configuración **abierta**" con botón **[ Exportar acta de reglas (PDF) ]** y **[ Bloquear e iniciar concurso ]**.
- Cuando está bloqueada: todos los campos en gris con candado y la leyenda "Bloqueada desde el 14:02. Solo el administrador puede desbloquearla, con motivo."

### A-02 · Usuarios y PIN
Tabla de usuarios y jurados: rol, estado (activo, bloqueado), último acceso, sesión activa. Acciones: crear, restablecer PIN, desbloquear, desactivar, **cerrar sesión**.

### A-03 · Solicitudes, reaperturas y correcciones
Bandeja con tres tipos: *solicitud de corrección* (del verificador), *conflicto tableta/papel*, *solicitud de reapertura*. Cada una muestra el contexto (hoja, valores) y las acciones permitidas. **Todo cambio exige motivo escrito** y muestra antes/después antes de aplicar.

### A-04 · Respaldo y bitácora
Estado de copias (última, destino, tamaño), botón **Restaurar desde copia**, verificación de la **cadena del historial** (✓ íntegra / ✗ alterada), reimpresión de bitácora, exportación del concurso.

---

## 9. Pantalla pública (P-01)

Un solo lienzo de pantalla completa, sin barras ni botones, con modos que cambia el organizador.

```
 MODO "EN PISTA"                                   MODO "PAREJAS QUE SIGUEN"
┌────────────────────────────────────────┐        ┌────────────────────────────────────────┐
│ ▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓ │        │ ▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓ │
│  CATEGORÍA INFANTIL · HUASTECO         │        │  BLOQUE 2 · PAREJAS QUE SIGUEN         │
│  Bloque 2                              │        │                                        │
│                                        │        │   No. 09   Nombres de la pareja        │
│        PAREJA EN PISTA                 │        │   No. 05   Nombres de la pareja        │
│              3                         │        │                                        │
│     Nombres de los integrantes         │        │   Pasan a la SEMIFINAL                 │
│     Municipio o grupo                  │        │                                        │
│                                        │        │                                        │
│  Siguiente: No. 4                      │        │                                        │
└────────────────────────────────────────┘        └────────────────────────────────────────┘
```

| Modo | Muestra | Cuándo |
|---|---|---|
| **Bienvenida** | Nombre del concurso, sede, franja decorativa | Antes de empezar y en pausas |
| **En pista** | Categoría, estilo, bloque, número y nombres de la pareja, la siguiente | Mientras hay pareja en pista |
| **Parejas que siguen** | Números y nombres de las que avanzan y a qué fase pasan | **Solo** tras la confirmación del organizador (CA-34, CA-35) |
| **Pausa** | "Regresamos en unos minutos" | Lo decide el organizador |

- **Sin puntajes** por defecto (CA-36). Si el organizador activa "mostrar puntajes", se muestra solo el total de cada pareja que avanza.
- Texto a distancia: número de pareja a 120 px o más; nombres a 48 px o más; contraste alto. Dos temas, **claro** y **oscuro**, a elegir en configuración.
- Si pierde conexión: se queda con el último estado y aparece una marca discreta "Sin conexión" en una esquina (CA-38). **Nunca** muestra una pantalla de error del navegador (el service worker mantiene la última vista).
- El organizador controla la pantalla desde O-01 con cuatro botones: *Bienvenida · En pista · Parejas que siguen · Pausa*.

---

## 10. Estado del sistema (E-01)

Cuadrícula de tarjetas: servidor, red (dispositivos conectados), jurados (cada uno con último latido), bloque en curso, hojas por estado, **USB** (última copia y alerta), **impresora**, hora del servidor, cadena del historial. Cada tarjeta es verde, ámbar o roja **con texto** ("USB desconectada desde hace 3 min").

---

## 11. Mensajes (microcopia)

| Situación | Mensaje |
|---|---|
| Envío correcto | "Enviada. Llegó al servidor a las {hora}." |
| Envío pendiente | "Pendiente de envío. Está guardada en esta tableta y se enviará sola." |
| Sin conexión | "Sin conexión. Sigue calificando; se enviarán solas al reconectar. Si tarda, usa tu tarjeta de papel." |
| Rubros incompletos | "Falta calificar: {rubros}." |
| Pareja ya no está en pista | "Esta pareja ya no está en pista. Espera a que el organizador llame a la siguiente." |
| PIN incorrecto | "PIN incorrecto. Te quedan {n} intentos." |
| Cuenta bloqueada | "Tu cuenta está bloqueada. Avisa al administrador." |
| Hoja ya enviada | "Esta hoja ya fue enviada. Si hay un error, avisa al organizador." |
| Cierre no permitido | "No se puede cerrar el bloque: faltan {n} hojas ({detalle})." |
| Hoja sin verificar | "Faltan {n} hojas por verificar." |
| Sin visto bueno | "Falta el visto bueno del verificador." |
| Valor fuera de rango | "Debe ir de {mín} a {máx}." |
| Empate | "Empate en el lugar {n} entre las parejas {a} y {b}. Se necesita un bloque de desempate." |
| Acción delicada | "Esta acción queda registrada con tu nombre, la hora y el motivo." |
| Copia en USB | "Sin respaldo en USB desde hace {tiempo}. Conecta o revisa la USB." |
| Impresora | "La impresora no responde. Las hojas se guardan y se reimprimirán." |
| Configuración bloqueada | "Bloqueada desde {hora}. Solo el administrador puede desbloquearla, con motivo." |

Tono: claro, breve, sin culpar al usuario, siempre diciendo **qué hacer**.

---

## 12. Flujos de uso

**Jurado:** J-01 entrar → J-04 esperando → J-02 califica la pareja en pista (parcial al tocar) → J-03 revisa y envía → vuelve a J-04 hasta la siguiente pareja → fin de bloque.

**Organizador y verificador (por bloque):** O-02 arma → O-01 abre, llama, marca en pista, observa el avance → V-01 verifica → O-04/V-02 propuesta y visto bueno → O-04 confirma (o crea desempate) → O-03 panel de parejas que siguen → P-01 pantalla pública muestra las que pasan → O-02 arma el siguiente bloque.

**Administrador (excepciones):** A-03 recibe solicitud → revisa antes/después → aplica con motivo → queda en historial.

---

## 13. Accesibilidad y condiciones de uso

- **Luz exterior:** contraste ≥ 7:1 en texto principal del jurado; sin grises claros sobre fondo claro; brillo de tabletas al máximo (instrucción en el manual).
- **Una mano:** controles principales al alcance del pulgar; sin gestos complicados (sin arrastrar ni tocar dos veces para calificar).
- **Teclado:** todo el panel de organizador, capturador y verificador funciona con Tab, Enter y Esc, con foco visible (contorno de 3 px en `#F0A22E`).
- **Etiquetas y lectores de pantalla:** botones y campos con etiqueta; los botones de calificación indican "Vestuario 9"; el estado seleccionado se anuncia.
- **No solo color:** todo estado lleva icono y texto.
- **Reducir movimiento:** se respeta la preferencia del dispositivo.
- **Texto ampliable:** la interfaz soporta aumento del 150 % sin romperse.
- **Idioma:** `lang="es-MX"`.

---

## 14. Dispositivos y adaptación

| Pantalla | Dispositivo objetivo | Orientación | Adaptación |
|---|---|---|---|
| Jurado (J-xx) | Tableta 8 a 11" | Horizontal | En celular (vertical): la lista de parejas pasa a una franja superior y los rubros se apilan |
| Organizador, verificador, admin | Laptop ≥ 1280 px | Horizontal | En tableta, la lista lateral se colapsa |
| Capturador | Laptop ≥ 1280 px | Horizontal | Tabla con desplazamiento horizontal si no cabe |
| Pantalla pública | TV o proyector 16:9, 1920 × 1080 | Horizontal | Escala proporcional |

---

## 15. Componentes reutilizables

`EncabezadoConcurso` · `FranjaDecorativa` · `IndicadorConexion` · `BarraSalud` (servidor, USB, impresora) · `FilaRubro` (etiqueta + botones + valor) · `BotonCalificacion` · `ListaParejasBloque` · `TablaAvance` (jurado × pareja) · `TablaCaptura` · `TarjetaPareja` · `TarjetaBloque` · `LineaDePasos` (estados del bloque) · `Insignia` (estado con icono y texto) · `AlertaVerificacion` · `PanelDesglose` · `DialogoConfirmacionConMotivo` · `DialogoClave` · `Toast` · `BannerPermanente` · `PantallaPublica` (modos).

Cada componente debe tener estados definidos: normal, foco, seleccionado, deshabilitado, error, cargando.

---

## 16. Pendientes de diseño

- [ ] Confirmar con el comité los **nombres exactos de los rubros** y la escala, para el texto final de las pantallas.
- [ ] Decidir si la pantalla pública usa tema **claro u oscuro** según el recinto.
- [ ] Logotipo del concurso y paleta oficial, si la hay (hoy se usa la paleta propuesta).
- [ ] Si el jurado puede **ver la hoja de una pareja anterior** ya enviada (solo lectura) o solo su estado.
- [ ] Sonido al cambiar de pareja en pista: sí o no (propuesto: no).
- [ ] Prueba de usabilidad con 2 o 3 jurados reales y una tableta, antes del simulacro.
- [ ] Diseñar el **manual de una página** y las **tarjetas de papel de respaldo** (misma estructura que las pantallas).
- [ ] Actualizar el lienzo de ejemplo para incluir los estados de conexión, la pantalla de verificación y la pantalla pública.
