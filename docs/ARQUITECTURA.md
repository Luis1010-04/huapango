# Sistema de Gestión de Concursos de Huapango — Arquitectura del MVP

> **Nota (1-dic-2026):** el stack de este documento (Node.js + Fastify, SQLite, migraciones `.sql`, Vitest) está **reemplazado por el [ADR-0001](adr/0001-stack-laravel-postgres-docker.md)** (Laravel 13, PHP 8.4, PostgreSQL 17, Docker); de aquí solo siguen vigentes las reglas de negocio.

**Versión 0.3** · Complementa `SRS.md` v1.2 y `REQUERIMIENTOS.md` v0.4 (qué hace) y `DISENO.md` (cómo se ve).
**Servidor:** laptop con Windows · **Red:** local, sin internet · **Dispositivos:** navegadores en tabletas, celulares y laptops.

> Los identificadores `RF-…`, `RNF-…`, `CA-…` y `M0x` remiten a `REQUERIMIENTOS.md`. Lo marcado como **[DECISIÓN]** es una elección propuesta que se puede cambiar, pero conviene hacerlo antes de escribir código.

---

## 0. Cambios del 28-nov-2026 (convocatoria 2027)

1. **Categorías por configuración**, ya no codificadas: tres en 2027 (Infantil 6–12, Juvenil 13–17, Adulto 18+). La edad se evalúa a una **fecha de corte** configurable. Regla de categoría de pareja en el núcleo de dominio: promedio con elevación a la categoría del integrante mayor; pruebas con casos límite (16/18, 12/13, 5/8).
2. **Pre-registro.** Entidad `preregistro` importada desde CSV (UTF-8, columnas mapeables por configuración). Importación **idempotente** (clave: marca de tiempo + nombres normalizados) con reporte de errores. Una pareja pre-registrada no tiene `tarjeta`.
3. **Mesas por categoría.** `mesa(categoria, rango_tarjetas)`. El estilo es un campo del formulario. Detección de duplicados de integrantes en todas las mesas con un índice normalizado (sin acentos ni mayúsculas).
4. **Caja.** Entidad `pago(pareja, monto, folio, cobrador, fecha, estado)` con folio único. Restricción de dominio: no se asigna a un `bloque` una pareja sin pago vigente. Anulación lógica solo por ENC.
5. **Rol COB** en la matriz de políticas (ahora ocho roles). Sin acceso de edición a datos de la pareja; acción "devolver a mesa" genera una tarea para el CAP.
6. **Premios.** Tabla `premio(categoria, tipo, monto)` y validación de la bolsa. La fase "campeón de campeones" se arma **por categoría** con los ganadores de cada estilo; las fases opcionales (campeón de estilo mixto) quedan como configuración desactivada.
7. **Datos personales.** Sin almacenar copias de documentos ni fotografías; solo marcas booleanas por documento. Respaldos cifrados en la copia USB si contienen datos de menores.
8. **Fallo inapelable.** Tras `Decidido`, solo una acción `correccion_error_material` (ENC, con motivo y acta) puede cambiar un resultado.

9. **Privacidad por rol en el servidor.** DTOs distintos: `HojaJuradoDTO` (solo número de tarjeta), `PantallaMCDTO` (estilo, categoría, bloque, municipio o grupo, número) y `PantallaPublicaDTO` (parejas en tarima y bloque siguiente). Ninguno incluye nombres ni calificaciones. Se prueba por inspección de respuestas.
10. **Generador de bloques.** Función pura en el núcleo de dominio: entradas (parejas pagadas, estilo, categoría, tamaño, restricciones, **semilla**), salida (bloques y advertencias). Aleatoriedad con PRNG sembrado y reproducible. Restricciones: distancia mínima entre números de tarjeta y máximo de parejas por grupo; heurística con reintentos y reporte de lo no cumplido. Cada generación se guarda con su semilla.
11. **Autorización de bloques.** `bloque.estado` incluye *Autorizado*; requiere dos aprobaciones distintas (AUD y ENC). Cualquier edición invalida las aprobaciones. Los canales WebSocket de JUR, MC y pública solo reciben bloques autorizados.
12. **Normalización de grupos y municipios** (catálogo y autocompletado) para que la restricción de grupo no falle por variantes de escritura.
13. **Sin corrección de hojas por el jurado:** se elimina la entidad `solicitud_correccion`. Solo queda la excepción técnica de ENC (pendiente de confirmar).
14. **Reportes imprimibles** (PDF o HTML de impresión) con registro en bitácora.

> Las secciones siguientes se mantienen salvo donde contradigan este apartado.

---

## 0.1 Cambios del 24-nov-2026

Impactos en la arquitectura derivados del SRS v1.0:

1. **Roles y políticas.** La matriz rol×acción×estado pasa a siete roles (ocho desde el 28-nov, con COB) (ADT, ENC, ORG, AUD, JUR, MC, CAP) más dos vistas. Mínimo privilegio con **denegar por defecto**; cada endpoint y cada canal WebSocket declara los roles permitidos. MC recibe un canal propio con un DTO que **no contiene calificaciones**. ORG recibe solo el estado de llegada de hojas, no sus valores.
2. **Modelo de hoja.** `hoja` = (jurado, bloque) con N filas `calificacion(pareja, rubro, valor)`. Envío único idempotente (folio UUID) de toda la hoja. Validación en servidor: enteros, rango, filas = parejas presentes del bloque.
3. **Bloque.** `bloque` tiene `fase` (eliminatoria, semifinal, final_categoria, campeon_estilo, campeon_campeones), `tamano` variable, `pasan` editable hasta iniciar calificación, y relación N:M con parejas (los bloques finales mezclan categorías o estilos). Estados: Borrador, Listo, Llamado, En calificación, Calificado, Auditado, Decidido.
4. **Decisión por ronda.** Nueva entidad `reunion_evaluacion` y `decision_avance(pareja, fase_origen, resultado, motivo, usuario)`. Una pareja `por_resolver` nunca se promueve automáticamente. El motor de dominio **propone** (ranking, empates, frontera) y no persiste avances sin decisión.
5. **Borrado lógico.** Todas las tablas llevan `estado` activo/inactivo, `creado_por`, `modificado_por`, `motivo`; sin `DELETE` en la capa de datos (se impide con permisos y pruebas). La bitácora encadenada por hash registra cada cambio con valor anterior y nuevo.
6. **Inscripciones.** Tabla `tarjeta(numero, rango_mesa, estado, pareja_id)` con restricción única; un número es único entre parejas activas. Campo `origen_categoria` y `categoria_original`. Ya no se genera QR (fase posterior).
7. **Sesiones.** El tiempo de inactividad es configurable y se suspende en fases nocturnas y en la reunión de evaluación; las tabletas solo se reconectan, sin pedir PIN de nuevo.
8. **Cálculo doble.** Dos implementaciones independientes de total y ranking en el núcleo de dominio; si difieren, se bloquea el avance (RF-CAL-04). Suite de pruebas con empates y bloques de tamaño variable.
9. **Exportación.** Generador de CSV UTF-8 con BOM, una fila por integrante.
10. **Tiempo real.** Eventos: `bloque_llamado`, `hoja_recibida` (solo contador para ORG), `pausa_evaluacion`, `fase_cambiada`. Sin cronómetros en servidor.

> Las secciones siguientes se mantienen salvo donde contradigan este apartado.

---

## 1. Visión general

```
                        RED LOCAL SIN INTERNET (router dedicado, WPA2/WPA3)

   ┌─────────────┐   ┌─────────────┐   ┌──────────────┐   ┌───────────────┐
   │ Tabletas de │   │ Organizador │   │ Verificador  │   │ Pantalla      │
   │ 5 jurados   │   │ Capturador  │   │ Admin        │   │ pública       │
   │ (navegador) │   │ (navegador) │   │ (navegador)  │   │ (/publico)    │
   └──────┬──────┘   └──────┬──────┘   └──────┬───────┘   └──────┬────────┘
          │  HTTP + WebSocket                  │                  │
          └──────────────┬─────────────────────┴──────────────────┘
                         │   Wi-Fi  /  cable al router
              ┌──────────▼───────────────────────────────────────────────┐
              │ LAPTOP SERVIDOR (Windows)           IP fija 192.168.50.10 │
              │                                                          │
              │  ┌────────────────────────────────────────────────────┐  │
              │  │ Servidor de aplicación (Node.js + Fastify)          │  │
              │  │  · API REST          · Eventos en tiempo real (WS)  │  │
              │  │  · Autenticación     · Política de permisos         │  │
              │  │  · Sirve la app web  · Trabajos: impresión, copias  │  │
              │  │  ┌──────────────────────────────────────────────┐   │  │
              │  │  │ NÚCLEO DE DOMINIO (puro, sin E/S)            │   │  │
              │  │  │ cálculo · ranking · desempate · estados      │   │  │
              │  │  └──────────────────────────────────────────────┘   │  │
              │  └───────────────┬─────────────────────┬──────────────┘  │
              │                  │                     │                 │
              │         ┌────────▼───────┐    ┌────────▼────────┐        │
              │         │ SQLite (WAL)   │    │ Diario JSONL    │        │
              │         │ datos.db       │    │ (solo agregar)  │        │
              │         └────────┬───────┘    └────────┬────────┘        │
              └──────────────────┼─────────────────────┼─────────────────┘
                                 │                     │
                  copia cada 60 s│                     │ cada evento
                      ┌──────────▼──────┐     ┌────────▼──────────┐
                      │ USB de respaldo │     │ Impresora (bitácora│
                      │                 │     │ en papel)          │
                      └─────────────────┘     └───────────────────┘

   LAPTOP DE RESERVA: misma instalación + última copia, apagada o en espera.
```

**Idea central:** un solo programa en una sola laptop guarda la verdad. Todo lo demás son navegadores que muestran y envían. Si el programa se cae, los datos ya están en disco, en la USB y en papel.

---

## 2. Decisiones de arquitectura

| # | Decisión | Elección **[DECISIÓN]** | Por qué | Alternativa descartada |
|---|---|---|---|---|
| A1 | Estilo | **Monolito** local en un solo proceso | Un servidor, un respaldo, una falla posible; el evento no justifica más | Microservicios (más piezas que pueden fallar) |
| A2 | Lenguaje | **TypeScript** en servidor y cliente | Mismos tipos de datos de punta a punta; fácil de generar con un agente de código | Python + JS (dos lenguajes) |
| A3 | Servidor web | **Node.js 22 LTS + Fastify** | Ligero, rápido, validación integrada | Express (menos estructurado) |
| A4 | Base de datos | **SQLite** en modo WAL | Un archivo, sin instalar nada, transaccional, fácil de respaldar; 12 usuarios no la saturan | PostgreSQL (instalar y administrar un servicio en Windows) |
| A5 | Tiempo real | **WebSocket**, con *polling* cada 3 s como respaldo | Cambios de pareja en pista en menos de 2 s (RNF-REN-02) | Solo *polling* (más lento y más tráfico) |
| A6 | Cliente | **React + Vite + Tailwind**, compilado a archivos estáticos que sirve el mismo servidor | Interfaz táctil rápida; sin segundo servidor | Apps nativas (instalar en cada tableta) |
| A7 | Funcionamiento sin red momentánea | **IndexedDB** en la tableta (cola de envíos) + *service worker* para la carga de la app | Reenvío automático sin duplicados (RF-CAL-08) | Nada (se pierden envíos) |
| A8 | Reglas de negocio | **Núcleo de dominio puro** (sin base de datos ni red), con pruebas | Lo más crítico se prueba aislado (RNF-MAN-02) | Cálculo mezclado con consultas |
| A9 | Impresión | PDF generado por el servidor + **SumatraPDF portable** por línea de comandos | Imprime sin intervención en Windows | Diálogo de impresión del navegador (requiere clic) |
| A10 | Cifrado en la red | **HTTP** sobre red Wi-Fi con contraseña, en el MVP | Un certificado local complica las tabletas; la red está cerrada y sin internet | HTTPS con certificado propio (fase 2) |
| A11 | Instalación | Carpeta **portable** (incluye `node.exe`), arranque con `.bat` y servicio con NSSM | Instalar en menos de 30 minutos (RNF-MAN-03) | Instalador complejo |
| A12 | Autenticación | Sesión por **cookie** con identificador aleatorio guardado en la base | Se puede cerrar una sesión desde el servidor (RF-USR-04) | JWT sin estado (no se puede revocar) |

---

## 3. Red y equipo

### 3.1 Topología
- **Router dedicado**, con la conexión a internet **desconectada**. Contraseña WPA2 o WPA3; WPS apagado; panel de administración con clave propia.
- **Laptop servidor por cable de red** al router; las tabletas por Wi-Fi.
- **IP fija** para el servidor (reservada en el router) y dirección de acceso `http://192.168.50.10:8080`. Se imprime en un cartel con **código QR** para cada tableta.
- Canal Wi-Fi **fijo** (no automático), en la banda que mejor cubra el recinto. Probar la cobertura en el sitio, en el lugar de los jurados.
- Si hay más de una sala o la cobertura es dudosa, un segundo punto de acceso conectado por cable al mismo router.

### 3.2 Dispositivos
| Dispositivo | Cantidad | Notas |
|---|---|---|
| Laptop servidor | 1 | Windows, batería sana, conectada al no break |
| Laptop de reserva | 1 | Misma instalación, copia reciente |
| Router | 1 (+1 de repuesto si es posible) | Con no break |
| Tabletas o celulares | 5 + 1 de repuesto | Cargados; navegador actualizado |
| Impresora | 1 | Conectada a la laptop servidor por USB |
| USB de respaldo | 2 | Una conectada, una de repuesto |
| No break | 1 mínimo | Laptop + router, autonomía ≥ 30 min |
| Laptops/PC de apoyo | 2 a 3 | Organizador, capturador, verificador |

### 3.3 Configuración de Windows (lista de verificación)
- [ ] Zona horaria **Ciudad de México** y hora correcta (sin internet no se sincroniza sola; verificarla el día anterior).
- [ ] Plan de energía **Alto rendimiento**; suspensión e hibernación **desactivadas**; la pantalla puede apagarse, el equipo no.
- [ ] **Pausar actualizaciones** de Windows durante la semana del evento.
- [ ] IP fija en el adaptador de red o reserva en el router.
- [ ] Regla de **firewall** que permita el puerto 8080 solo en la red privada.
- [ ] Perfil de red marcado como **Privada**.
- [ ] Exclusión del antivirus para la carpeta `datos\` (evita bloqueos del archivo de la base).
- [ ] Impresora predeterminada configurada y probada con una hoja de prueba.
- [ ] Servicio de Windows (NSSM) con **reinicio automático** si el programa se cierra.
- [ ] Inicio de sesión automático para que el servicio arranque tras un corte de luz.
- [ ] Contraseña de Windows distinta de las del sistema; la custodia el administrador.

### 3.4 Tabletas y celulares
- Abrir la dirección una vez y **agregarla a la pantalla de inicio**.
- Desactivar el bloqueo automático de pantalla durante el evento (el sistema además pide a la pantalla mantenerse encendida).
- Activar "No molestar" para que no salten notificaciones sobre el panel.
- Modo restringido a una sola app si el dispositivo lo permite (anclaje de pantalla en Android, Acceso guiado en iPad).

---

## 4. Componentes del servidor

### 4.1 Estructura del proyecto

```
concurso-huapango/
├─ packages/
│  ├─ core/            ← NÚCLEO DE DOMINIO (TypeScript puro, sin E/S)
│  │   ├─ calculo.ts       total del jurado, total de la pareja
│  │   ├─ ranking.ts       ordenar, frontera, margen de empate
│  │   ├─ desempate.ts     por prioridad de rubros, por mayoría, encadenado
│  │   ├─ estados.ts       máquinas de estado de bloque, pareja y hoja
│  │   ├─ atipicos.ts      detección de valores atípicos
│  │   └─ *.test.ts        pruebas (Vitest)
│  └─ shared/          ← tipos y esquemas (Zod) usados por servidor y cliente
├─ apps/
│  ├─ server/
│  │   ├─ src/
│  │   │   ├─ index.ts           arranque
│  │   │   ├─ db/                conexión, migraciones, consultas
│  │   │   ├─ auth/              sesiones, PIN, bloqueo
│  │   │   ├─ policy/            matriz rol × acción × estado (única fuente)
│  │   │   ├─ routes/            una carpeta por módulo (M01…M12)
│  │   │   ├─ realtime/          WebSocket, secuencia de eventos
│  │   │   ├─ jobs/              impresión, respaldo, verificación de cadena
│  │   │   └─ audit/             historial encadenado
│  │   └─ migrations/            archivos .sql numerados
│  └─ web/
│      ├─ src/
│      │   ├─ roles/             jurado/ organizador/ capturador/ verificador/ admin/ publico/
│      │   ├─ components/        botones de calificación, tabla de captura, tarjetas
│      │   ├─ offline/           cola de envíos (IndexedDB), reintentos
│      │   └─ sw.ts              service worker (carga de la app)
├─ scripts/
│  ├─ instalar.ps1       prepara carpetas, servicio, firewall
│  ├─ iniciar.bat        arranque manual
│  ├─ respaldo.ps1       copia manual de emergencia
│  └─ simulacro.ts       carga datos de prueba (concurso falso)
└─ docs/                REQUERIMIENTOS.md · ARQUITECTURA.md · DISENO.md
```

**Regla de oro:** `packages/core` no importa nada del servidor ni de la base de datos. Recibe datos, devuelve resultados. Así el cálculo se prueba sin levantar nada y se puede reproducir a mano (RNF-AUD-01).

### 4.2 Módulos y rutas
Cada módulo de `REQUERIMIENTOS.md` tiene su carpeta de rutas y sus pantallas.

| Módulo | Ruta base de la API | Pantallas (rol) |
|---|---|---|
| M01 Configuración | `/api/config` | Admin, Organizador |
| M02 Usuarios | `/api/usuarios`, `/api/jurados` | Admin |
| M03 Inscripciones | `/api/parejas` | Capturador, Organizador |
| M04 Bloques | `/api/bloques` | Organizador |
| M05 Control | `/api/control` | Organizador |
| M06 Jurado | `/api/jurado/*` | Jurado |
| M07 Captura papel | `/api/papel` | Capturador |
| M08 Verificación | `/api/verificacion` | Verificador |
| M09 Ranking | `/api/ranking` | Org., Verif., Admin |
| M10 Avance y panel | `/api/avance`, `/api/panel` | Org., Verif., Lectura |
| M11 Pública | `/api/publico`, página `/publico` | Pantalla pública |
| M12 Respaldo y reportes | `/api/respaldo`, `/api/reportes` | Admin, Org. |

---

## 5. Base de datos

SQLite con estas opciones **[DECISIÓN]**:

| Opción | Valor | Motivo |
|---|---|---|
| `journal_mode` | `WAL` | Lecturas sin bloquear escrituras |
| `synchronous` | `FULL` | Una escritura confirmada ya está en disco (RNF-DIS-03) |
| `foreign_keys` | `ON` | Integridad entre tablas |
| `busy_timeout` | 5000 ms | Evita errores si dos solicitudes coinciden |
| Escritor | **Una sola conexión de escritura**, en transacciones cortas | SQLite admite un escritor a la vez; con 12 clientes basta |

### 5.1 Restricciones que protegen los datos
- `calificacion`: índice **único parcial** `(bloque_id, pareja_id, jurado_id, rubro_id) WHERE vigente = 1`. Solo una calificación vigente por celda; una corrección marca la anterior como no vigente y crea una nueva.
- `calificacion.folio_envio`: único. Un reintento con el mismo folio devuelve el resultado anterior, no crea otro registro.
- `bloque`: índice único parcial que impide más de un bloque con estado `en_curso`.
- `pareja_en_bloque`: índice único parcial que impide más de una pareja `en_pista` por bloque.
- Los estados son listas cerradas (`CHECK`) y solo cambian por funciones de `estados.ts`.
- `historial`: no tiene `UPDATE` ni `DELETE` en el código; un *trigger* de la base los rechaza.
- Rubros, pesos y prioridades: un *trigger* impide cambiarlos si la configuración está bloqueada.

### 5.2 Modelo
Ver sección 10 de `REQUERIMIENTOS.md`. Todas las tablas llevan `concurso_id`, `creado_en` y `modificado_en` (RNF-MAN-04). Las migraciones son archivos `.sql` numerados que se aplican al arrancar.

---

## 6. Flujos críticos

### 6.1 Envío confiable de una hoja (RF-CAL-06 a RF-CAL-08)

```
Tableta                                   Servidor
  │ 1. Jurado toca "Enviar"                  │
  │ 2. Genera folio (UUID) y lo guarda       │
  │    en IndexedDB (cola de envíos)         │
  │ 3. POST /api/jurado/enviar {folio, …} ──▶│
  │                                          │ 4. Valida sesión, rol y estado:
  │                                          │    bloque en curso, pareja en pista,
  │                                          │    todos los rubros presentes,
  │                                          │    hoja no enviada
  │                                          │ 5. Transacción: marca "enviada",
  │                                          │    escribe el diario JSONL (fsync)
  │                                          │ 6. Responde 200 {folio, hora}
  │◀── 7. Confirmación ──────────────────────│ 7. En segundo plano: imprime,
  │ 8. Borra el envío de la cola             │    avisa al organizador por WS
  │                                          │
  │ Si no hay respuesta:                     │
  │ 9. Reintenta cada 2 s, 4 s, 8 s…         │ 10. Mismo folio → responde lo ya guardado
  │    Pantalla: "Pendiente de envío"        │     (no duplica)
```

**Garantías:**
1. La pantalla solo dice **"Enviada"** cuando el servidor confirma.
2. Un folio se procesa **una sola vez**, aunque llegue diez.
3. La confirmación se envía **después** de escribir en disco; la impresión y los avisos no la retrasan.
4. Si la tableta se apaga con envíos pendientes, la cola sigue en IndexedDB y se reenvía al volver a entrar.

### 6.2 Pareja en pista (RF-BLQ-06)
1. Organizador → `POST /api/control/pareja-en-pista`.
2. Transacción: la anterior pasa a `calificada` (o `saltada`), la nueva a `en_pista`.
3. El servidor emite el evento `pareja_en_pista` por WebSocket con un número de secuencia.
4. Las tabletas actualizan en menos de 2 s; la pantalla pública también.

### 6.3 Cierre de bloque (RF-AVA-01)
`en_curso` → (todas las hojas enviadas) → `en_verificacion` → (todas verificadas) → cálculo y propuesta → visto bueno → confirmación → `cerrado`. Cada transición exige precondiciones validadas en una sola transacción; si falta algo, la respuesta indica exactamente qué (CA-22, CA-31).

### 6.4 Desempate (RF-RNK-07, RF-RNK-08)
`ranking.ts` devuelve una de tres cosas por cada pareja de la frontera: `gana`, `pierde` o `empate_pendiente`. Si hay `empate_pendiente`, la ruta `/api/avance/desempate` crea un bloque tipo `desempate` con `bloque_origen_id` apuntando al original y solo esas parejas. El cálculo de una pareja en un bloque de desempate usa **únicamente** las calificaciones de ese bloque.

### 6.5 Verificación (RF-VER)
Al llegar la última hoja, el servidor corre `atipicos.ts` y guarda las alertas. El verificador ve la tabla; marcar una hoja como verificada escribe en `verificacion` y en `historial`. El verificador **no tiene ninguna ruta que modifique `calificacion`**: el permiso no existe en la política.

---

## 7. Tiempo real

- **Canal:** `GET /ws` con la cookie de sesión. Al conectar, el cliente envía el último número de secuencia que vio.
- **Secuencia:** cada evento lleva un número creciente. Si el cliente perdió eventos, el servidor reenvía los faltantes o, si son muchos, un resumen del estado actual.
- **Respaldo:** si el WebSocket no conecta, el cliente consulta `/api/estado?desde=<seq>` cada 3 s.
- **Latido:** cada 10 s en ambos sentidos; sin latido por 25 s, el indicador de conexión se pone en rojo.

| Evento | Quién lo recibe |
|---|---|
| `pareja_en_pista`, `bloque_estado` | Jurados, organizador, verificador, pública |
| `hoja_enviada` | Organizador, verificador, admin |
| `alerta_verificacion`, `solicitud_correccion` | Verificador, admin |
| `propuesta_lista`, `visto_bueno`, `avance_confirmado` | Organizador, verificador, lectura; pública solo `avance_confirmado` |
| `pantalla_modo` | Pantalla pública |
| `sesion_cerrada`, `config_bloqueada` | Afectados |

Cada evento se filtra por rol en el servidor; un jurado no recibe eventos con datos ajenos.

---

## 8. Seguridad

### 8.1 Autenticación
- **PIN del jurado:** de 4 a 6 dígitos, guardado con *hash* y sal (Argon2id o bcrypt). Límite de **3 intentos**; luego el usuario se bloquea hasta que el administrador lo libere (RF-USR-03).
- **Usuarios** (organizador, capturador, verificador, admin, lectura): contraseña con *hash*; clave propia para acciones delicadas (reconfirmación al reabrir, desbloquear o corregir).
- **Sesión:** cookie `HttpOnly` y `SameSite=Strict`, con identificador aleatorio de 256 bits guardado en la tabla `sesion`. Una sola sesión activa por jurado (RF-USR-04). Caducidad por inactividad según el rol (RF-USR-05).
- **Pantalla pública:** token largo en la dirección, generado por el administrador; solo permite leer el estado público.

### 8.2 Autorización
- **Una sola fuente:** `policy/` contiene la matriz rol × acción × estado de `REQUERIMIENTOS.md` 3.3. Cada ruta llama a `autorizar(usuario, accion, contexto)` antes de hacer nada.
- **En el servidor, siempre.** Que un botón no aparezca en pantalla no es una protección (CA-14).
- **Prueba automática de la matriz:** un test recorre todos los roles contra todas las acciones y falla si algo permitido es rechazado o algo prohibido es aceptado.
- **Datos propios del jurado:** las consultas del jurado siempre llevan `jurado_id` tomado de la sesión, nunca de lo que envía el cliente.

### 8.3 Integridad del historial
- Cada registro de `historial` guarda `firma = SHA-256(firma_anterior + contenido)`.
- Una verificación de la cadena corre cada 5 minutos y bajo demanda; si algo no coincide, aparece una alerta roja al administrador (CA-43).
- Al **cerrar cada bloque** se imprime en la bitácora la **última firma**. Aunque alguien con acceso total a la base recalculara toda la cadena, no coincidiría con lo impreso.

### 8.4 Límites honestos
- Sin HTTPS, alguien con la contraseña de la red podría observar el tráfico. Por eso la red es cerrada, la contraseña la conocen pocas personas y el tráfico no incluye claves de usuarios fuera del inicio de sesión. HTTPS con certificado propio queda para la fase 2.
- Quien tenga **acceso físico y sesión de Windows** de la laptop servidor puede alterar el archivo de la base. La mitigación es **física y de procedimiento** (quién tiene la laptop, quién tiene las llaves) más la cadena firmada y la bitácora impresa.
- Ningún sistema es infalible: el papel impreso permite comparar contra lo que dice el sistema.

---

## 9. Respaldo y recuperación

### 9.1 Capas (RF-AUD-02)

| Capa | Qué | Frecuencia | Dónde |
|---|---|---|---|
| 1. Base de datos | `datos.db` en modo WAL, `synchronous=FULL` | Cada escritura | Disco de la laptop |
| 2. Diario | Archivo `diario-AAAAMMDD.jsonl`, una línea por evento (solo se agrega, con `fsync`) | Cada evento | Disco de la laptop |
| 3. Copia en caliente | Copia consistente con la API de respaldo de SQLite | Cada **60 s** | USB; también a una segunda carpeta del disco |
| 4. Instantáneas | Copias con fecha, conservadas | Al cerrar cada bloque y cada hora | USB |
| 5. Papel | Hoja impresa por cada envío; última firma al cerrar bloque | Cada envío | Impresora |
| 6. Equipo de reserva | Laptop con la instalación y la última copia | Se actualiza al cerrar cada bloque | Otra laptop |

### 9.2 Detección de problemas
- Si la **USB no está**, la barra de estado del administrador y del organizador se pone **roja** ("Sin respaldo en USB") y se muestra cuánto tiempo lleva sin copiarse.
- Si **la última copia tiene más de 3 minutos**, alerta amarilla; más de 10, roja.
- Si **la impresora falla**, la hoja se guarda como PDF en `bitacora\` y se encola; hay un botón "Reimprimir pendientes".

### 9.3 Recuperación
| Falla | Acción | Tiempo objetivo |
|---|---|---|
| El programa se cierra | El servicio lo reinicia solo; recupera estado | < 2 min (RNF-DIS-04) |
| Corte de luz | El no break da tiempo de cerrar el bloque; al volver la luz arranca solo | < 2 min |
| Laptop servidor dañada | Pasar a la laptop de reserva: copiar la última copia de la USB, arrancar, cambiar la IP fija | < 10 min **[meta]** |
| Archivo de base corrupto | Restaurar la última copia de la USB y reaplicar el diario | < 10 min |
| Todo falla | Reconstruir resultados a mano con las hojas impresas | Plan de papel |

**La restauración la hace el administrador** (RF-AUD-06), con un procedimiento impreso de una página.

---

## 10. Impresión (RF-AUD-01)

1. Al confirmarse un envío, se crea un registro en `trabajo_impresion` con el contenido de la hoja.
2. Un proceso en segundo plano genera un PDF (jurado, pareja, bloque, valores, total, hora, folio) y lo manda a la impresora predeterminada con SumatraPDF (`-print-to-default -silent`).
3. Si falla, se reintenta con espera creciente; el PDF queda en `bitacora\` de todos modos.
4. Al cerrar un bloque se imprime además el **acta del bloque**: ranking, desglose, decisión, firma de la cadena.
5. La impresión **nunca bloquea** la confirmación al jurado.

---

## 11. Rendimiento y capacidad

- Carga esperada: 5 jurados enviando casi al mismo tiempo cada pocos minutos, 3 a 5 personas más consultando, 1 pantalla pública. Es **muy baja** para Node y SQLite.
- Objetivos medibles: guardar un valor < 1 s (RNF-REN-01), cambio de pareja < 2 s, ranking < 3 s.
- Cuello de botella real: **la red Wi-Fi y las tabletas**, no el servidor. Por eso las pruebas de cobertura en el sitio son más importantes que las de rendimiento del servidor.

---

## 12. Pruebas y calidad

| Nivel | Qué | Herramienta | Meta |
|---|---|---|---|
| Unitarias | `packages/core`: totales, pesos, desempates, estados | Vitest | 100 % de las reglas de `REQUERIMIENTOS.md` 7.8 |
| Política | Matriz completa de permisos | Vitest | Todas las celdas de 3.3 |
| Integración | Rutas con base de datos en memoria | Vitest + Fastify `inject` | Cada CA de 11 que aplique |
| Concurrencia | 5 jurados enviando a la vez, doble envío, reintentos | Script de carga | Cero duplicados, cero pérdidas |
| Extremo a extremo | Un concurso falso completo | Playwright + `simulacro.ts` | Pasa de inscripción a final |
| Físicas | Apagar wifi, router, laptop; quitar USB; desconectar impresora | Manual, con lista | Plan de contingencia funciona |

Cada **criterio de aceptación** (CA-01 a CA-44) debe tener al menos una prueba automática o una prueba manual escrita en el simulacro.

---

## 13. Observabilidad

- **Página de estado** `/estado` (solo admin y organizador): conexión de cada jurado (último latido), bloque en curso, hojas por estado, última copia en USB, estado de la impresora, hora del servidor, resultado de la cadena del historial.
- **Registros** (`logs\`) con rotación diaria: solicitudes, errores, accesos fallidos, transiciones de estado.
- **Indicador de conexión** en cada pantalla, con tres estados: conectado, reconectando, sin conexión.

---

## 14. Plan de construcción por hitos

Para entregar a un agente de código, en orden. Cada hito termina con pruebas verdes.

| Hito | Contenido | Listo cuando |
|---|---|---|
| **H0** Base | Repositorio, TypeScript, migraciones, base SQLite con opciones de 5, servidor que arranca, registros | El servidor arranca y responde `/estado` |
| **H1** Núcleo | `packages/core`: cálculo, ranking, desempate, estados, atípicos | Pruebas unitarias de CA-25 a CA-29 |
| **H2** Acceso | Usuarios, jurados, PIN, sesiones, política de permisos, historial encadenado | CA-04, CA-05, CA-33, CA-43 y prueba de la matriz |
| **H3** Configuración y padrón | M01, M03, M04 con validaciones | CA-01 a CA-09 |
| **H4** Evento en vivo | M05, M06, tiempo real, cola de envíos en la tableta | CA-10 a CA-15 |
| **H5** Papel y verificación | M07, M08 | CA-16 a CA-24 |
| **H6** Avance y pantallas | M09, M10, panel de parejas que siguen, pantalla pública | CA-26 a CA-39 |
| **H7** Respaldo e impresión | Diario, copia a USB, impresión, alertas, restauración, reportes | CA-40 a CA-44 |
| **H8** Empaque y simulacro | Carpeta portable, `instalar.ps1`, NSSM, manual de una página, simulacro completo | Instalación en 30 minutos en una laptop limpia; simulacro con las personas reales |

**Recomendación de proceso:** pedir al agente un hito a la vez, con `REQUERIMIENTOS.md`, este documento y la sección correspondiente de `DISENO.md` como contexto, y exigir que las pruebas del hito pasen antes de seguir.

---

## 15. Riesgos técnicos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Wi-Fi saturado o con cobertura débil | Jurados sin conexión | Router propio, canal fijo, prueba en sitio, tabletas de repuesto, cola local, plan de papel |
| Windows se actualiza o se suspende en pleno evento | Servidor caído | Pausar actualizaciones, desactivar suspensión, servicio con reinicio |
| Corte de luz | Pérdida de datos | No break, escritura `FULL`, diario, USB, papel |
| Base de datos corrupta | Pérdida de estado | Copia cada minuto, diario reaplicable, laptop de reserva |
| Impresora sin papel o desconectada | Sin bitácora | Alerta, PDFs en disco, reimpresión |
| Error en el cálculo | Resultado incorrecto | Núcleo aislado con pruebas, desglose reproducible a mano, verificador |
| Cambio de reglas a media competencia | Resultados no comparables | Candado de configuración, acta firmada |
| Hora del servidor incorrecta | Historial con fechas erróneas | Verificar la hora el día anterior; mostrar la hora del servidor en la barra de estado |
| Tableta robada o prestada con sesión abierta | Calificación por otra persona | PIN, sesión única, bloqueo de pantalla, el organizador puede cerrar una sesión |
| Dependencia de una persona que sabe operar todo | Si falta, nadie resuelve | Manual de una página, ensayo con el equipo, administrador y suplente |
| Agente de código genera cambios no probados | Fallas ocultas | Hitos pequeños, pruebas por hito, simulacro completo, congelar el código una semana antes |

---

## 16. Decisiones pendientes de arquitectura

- [ ] Confirmar **Node.js + SQLite** como stack, o si quien construirá domina otro.
- [ ] Marca y modelo de **impresora**, y si imprimirá en cada envío o solo al cerrar bloque (más papel, más respaldo).
- [ ] Si el **verificador** usa laptop propia o comparte la del organizador.
- [ ] Si se requiere **HTTPS** en el primer evento.
- [ ] Dirección IP y nombre de la red definitivos.
- [ ] Quién será **administrador** y quién su suplente.
- [ ] Número real de **dispositivos** (para dimensionar el router).
- [ ] Si el **simulacro** se hace en el sitio del evento (recomendado, para probar cobertura).
