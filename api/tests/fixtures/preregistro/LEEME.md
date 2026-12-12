# CSV de ejemplo del pre-registro

`preregistro-ejemplo.csv` imita la exportación de Google Forms descrita en
[`docs/PREREGISTRO-CSV.md`](../../../../docs/PREREGISTRO-CSV.md): mismo encabezado, UTF-8 sin BOM, separador coma,
todos los campos entre comillas y una pareja por fila (20 parejas, filas 2 a 21). El resultado esperado de
cada fila está en §6 de ese documento; las pruebas del importador lo usarán como caso base.

**Todos los datos son inventados.** Los nombres y apellidos se combinaron al azar, y los grupos no existen.
Los teléfonos empiezan con `000`, que no es una clave de larga distancia válida en México, así que no son de
nadie. Los municipios sí existen: son lugares, no datos personales. No agregues aquí datos de personas
reales.

La marca temporal (`dd/mm/aaaa hh:mm:ss`) es ilustrativa: el formato real se confirmará con una exportación
del formulario (pendiente 1 de §7 del documento). El importador no la interpreta como fecha.

Si cambias una fila, actualiza la tabla de §6 del documento en el mismo commit.
