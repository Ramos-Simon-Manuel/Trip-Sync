# Casos de uso principales – TripSync

## 1. Gestión de usuarios

### CU1. Registrarse en TripSync
- **Actor:** Invitado
- **Objetivo:** Crear una cuenta en la plataforma.
- **Precondiciones:** No disponer de una cuenta previa.
- **Flujo principal:**
  1. El invitado abre el formulario de registro.
  2. Introduce nombre, alias y contraseña.
  3. El sistema valida los datos y crea la cuenta.
  4. Se inicia sesión automáticamente y se redirige al panel principal.
- **Resultado esperado:** Usuario registrado y autenticado en la plataforma.

---

### CU2. Iniciar sesión
- **Actor:** Usuario registrado
- **Objetivo:** Autenticarse para acceder al panel personal.
- **Precondiciones:** Tener credenciales válidas.
- **Flujo principal:**
  1. El usuario abre el formulario de inicio de sesión.
  2. Introduce alias/correo y contraseña.
  3. El sistema valida las credenciales.
  4. Se crea/renueva la sesión y se muestra el panel.
- **Resultado esperado:** Sesión iniciada con acceso al panel personalizado.

---

### CU3. Actualizar perfil
- **Actor:** Usuario autenticado
- **Objetivo:** Modificar datos personales o avatar.
- **Precondiciones:** Estar autenticado.
- **Flujo principal:**
  1. Accede a la sección «Mi perfil».
  2. Cambia los datos necesarios (nombre, alias, bio, avatar).
  3. Guarda la modificación.
  4. El sistema persiste los cambios y actualiza la marca temporal.
- **Resultado esperado:** Perfil actualizado y visible en futuros viajes e invitaciones.

---

### CU3.1. Configurar privacidad individual
- **Actor:** Usuario autenticado
- **Objetivo:** Establecer qué información personal será visible cuando participe en viajes públicos.
- **Precondiciones:** Estar autenticado.
- **Flujo principal:**
  1. Accede a la sección «Configuración de privacidad» dentro de su perfil.
  2. Revisa las opciones disponibles:
     - **Perfil**: Pública (muestra nombre real y avatar) o Privada (aparece como "Participante X")
  3. Selecciona el nivel de privacidad deseado.
  4. Guarda la configuración; el sistema actualiza `usuarios.config_privacidad` (JSONB).
  5. El sistema muestra un resumen explicando cómo se verá su información en viajes públicos.
- **Resultado esperado:** Configuración de privacidad actualizada y aplicada automáticamente a todos los viajes públicos donde participe.
- **Notas:**
  - La configuración NO afecta a viajes privados (todos los participantes ven información completa).
  - Cambios en la configuración se reflejan inmediatamente en viajes públicos existentes.
  - Si elimina su cuenta, la anonimización es permanente ("Usuario eliminado").

---

### CU4. Explorar viajes públicos
- **Actor:** Invitado o usuario autenticado no participante
- **Objetivo:** Consultar viajes que el grupo ha publicado.
- **Precondiciones:** Existir viajes finalizados con visibilidad pública.
- **Flujo principal:**
  1. Desde la portada pública, pulsa «Explorar viajes públicos» para ir al listado.
  2. Selecciona un viaje y revisa su resumen público.
  3. Navega por secciones marcadas como públicas (destinos, actividades, álbum, etc.).
  4. **El sistema aplica filtrado de privacidad individual**:
     - Participantes con perfil privado aparecen como "Participante 1", "Participante 2", etc.
     - Imágenes de usuarios con configuración privada no se muestran
     - Comentarios de usuarios con configuración privada están ocultos
     - Gastos de usuarios con configuración privada muestran "Participante X" pero mantienen importes
  5. Si quiere colaborar, solicita invitación o registro.
- **Resultado esperado:** Viaje consultado en modo solo lectura respetando la configuración de visibilidad de secciones y la privacidad individual de cada participante.
- **Notas:**
  - El sistema mantiene coherencia en pseudónimos: el mismo usuario siempre es "Participante X" dentro de un viaje.
  - Los presupuestos y totales se muestran correctamente aunque algunos participantes estén anonimizados.

---

## 2. Gestión de viajes

### CU5. Crear viaje colaborativo
- **Actor:** Usuario autenticado (viajero admin)
- **Objetivo:** Crear un nuevo viaje privado para gestionarlo en grupo.
- **Precondiciones:** Estar autenticado.
- **Flujo principal:**
  1. Accede a «Crear viaje».
  2. Rellena título, fechas, descripción inicial y presupuesto estimado.
  3. Envía el formulario.
  4. El sistema crea el registro en `viajes`, asigna estado `planificando`, visibilidad `privado`, establece `admin_actual` apuntando al creador y añade al creador en `participantes` con `es_admin = true`.
- **Resultado esperado:** Viaje creado y disponible en el panel de gestión.

---

### CU6. Cambiar viaje a estado en curso
- **Actor:** Viajero (admin)
- **Objetivo:** Marcar que el viaje ha comenzado.
- **Precondiciones:** Viaje existente en estado `planificando`.
- **Flujo principal:**
  1. El viajero accede a la configuración del viaje.
  2. Solicita el cambio de estado a `en_curso` mediante acción rápida o propuesta (según política del equipo).
  3. El sistema valida permisos y actualiza `viajes.estado`.
  4. Se registra el cambio en el historial del viaje.
- **Resultado esperado:** Viaje marcado como «en curso» y visible en paneles de seguimiento.

---

### CU7. Finalizar viaje
- **Actor:** Viajero (admin)
- **Objetivo:** Cerrar el viaje para consolidar información y permitir su publicación.
- **Precondiciones:** Viaje en estado `en_curso` y al menos un viajero disponible.
- **Flujo principal:**
   1. Cualquier participante (viajero o acompañante) puede crear una propuesta de finalización.
   2. El sistema notifica inicialmente solo al admin (la propuesta queda «en revisión por admin»).
   3. El admin revisa y puede: aprobar, rechazar, solicitar cambios o abrir una votación consultiva.
   4. Si abre votación, se notifica a los votantes elegibles; al cierre, el admin recibe el resultado (informativo) y decide. Si aprueba, el sistema cambia el estado a `finalizado` y registra la resolución.
- **Resultado esperado:** Viaje finalizado con registro de la decisión y fecha de cierre.

---

### CU8. Publicar viaje finalizado
- **Actor:** Viajero (admin)
- **Objetivo:** Hacer visible el viaje para invitados y usuarios externos.
- **Precondiciones:** Viaje en estado `finalizado`.
- **Flujo principal:**
   1. Un participante puede crear una propuesta de cambio de visibilidad; el admin puede iniciarla o formalizar la propuesta.
   2. El sistema notifica inicialmente solo al admin.
   3. El admin puede aprobar/rechazar directamente o abrir una votación consultiva; si la abre, al cierre recibe el resultado (informativo) y decide.
   4. Si el admin aprueba, `viajes.visibilidad` cambia a `publico` y se actualiza el resumen público mostrando solo las secciones visibles.
   5. **El sistema aplica configuración de privacidad individual**:
     - Consulta `usuarios.config_privacidad` de cada participante
     - Usuarios con `perfil: privada` aparecen como "Participante 1", "Participante 2", etc.
     - Usuarios con `imagenes: privada` tienen sus fotos ocultas en vista pública
     - Usuarios con `comentarios: privada` tienen sus comentarios ocultos en vista pública
     - Usuarios con `gastos: privada` aparecen anonimizados en gastos pero se mantiene el importe
- **Resultado esperado:** Viaje disponible en el catálogo público con contenido filtrado por visibilidad de secciones y privacidad individual de participantes.
- **Notas:**
  - Los gastos de usuarios privados mantienen el importe visible para integridad del presupuesto.
  - Los pseudónimos ("Participante X") son secuenciales y consistentes dentro del mismo viaje.

---

### CU9. Abandonar viaje
- **Actor:** Participante (viajero o acompañante)
- **Objetivo:** Salir voluntariamente de un viaje.
- **Precondiciones:** Estar inscrito en el viaje.
- **Flujo principal:**
  1. El participante selecciona «Salir del viaje».
  2. El sistema verifica si es el último viajero; de ser así, impide la salida hasta que otro viajero asuma el rol.
  3. Si la salida es válida, se actualiza `participantes.estado_participacion` a `abandonado`.
  4. Se notifican al resto de participantes y se conservan los registros históricos (gastos, imágenes, propuestas).
- **Resultado esperado:** Participante marcado como abandonado sin pérdida de información del viaje.

---

### CU10. Eliminar viaje por consenso
**Actor:** Viajero (admin)
**Objetivo:** Borrar definitivamente un viaje.
**Precondiciones:** Viaje activo y al menos un viajero presente.
**Flujo principal:**
  1. El admin crea una propuesta de eliminación del viaje.
   2. El admin puede abrir una votación consultiva solicitando consenso (p. ej., unanimidad) como criterio interno.
   3. Tras revisar el resultado (informativo), el admin confirma o cancela. Si confirma la eliminación, el sistema elimina registros asociados (actividades, gastos, imágenes) respetando las reglas de cascada y genera una notificación final.
**Resultado esperado:** Viaje eliminado y recursos asociados depurados tras aprobación unánime.

---

## 3. Participantes e invitaciones

### CU11. Invitar usuario a un viaje
- **Actor:** Viajero
- **Objetivo:** Sumar un nuevo miembro al viaje.
- **Precondiciones:** Estar autenticado y tener permisos de viajero.
- **Flujo principal:**
  1. Accede a la sección de participantes.
  2. Busca al usuario por alias y selecciona «Invitar».
  3. El sistema crea el registro en `invitaciones` y envía una notificación interna.
- **Resultado esperado:** Invitación pendiente registrada y notificada al usuario destino.

---

### CU12. Responder a una invitación
- **Actor:** Usuario registrado invitado
- **Objetivo:** Aceptar o rechazar la invitación a un viaje.
- **Precondiciones:** Tener una invitación activa.
- **Flujo principal:**
  1. El usuario abre el centro de notificaciones.
  2. Consulta los detalles mínimos del viaje (nombre, fechas, visibilidad).
  3. Selecciona «Aceptar» o «Rechazar».
  4. El sistema actualiza `invitaciones.estado` y, si acepta, crea un registro en `participantes` con rol `acompanante`.
- **Resultado esperado:** Invitación procesada y estado sincronizado entre participantes e invitaciones.

---

### CU13. Cambiar rol de un participante
- **Actor:** Viajero (admin)
- **Objetivo:** Promocionar o degradar a un participante (viajero ↔ acompañante).
- **Precondiciones:** Participante activo en el viaje.
- **Flujo principal:**
   1. Cualquier participante puede iniciar una propuesta indicando el nuevo rol; el sistema notifica inicialmente solo al admin.
   2. El admin puede aprobar/rechazar directamente o abrir votación consultiva.
   3. Si abre votación, al cierre recibe el resultado (informativo) y decide. Si aprueba, el sistema actualiza el rol en `participantes` y registra el cambio.
   4. Se envía notificación al afectado.
- **Resultado esperado:** Rol actualizado y registrado en el historial del viaje.

---

### CU14. Expulsar participante
- **Actor:** Viajero (admin)
- **Objetivo:** Revocar el acceso de un participante.
- **Precondiciones:** Participante distinto del último viajero activo.
- **Flujo principal:**
   1. Se crea una propuesta de expulsión; el sistema notifica inicialmente solo al admin.
   2. El admin puede aprobar/rechazar directamente o abrir votación consultiva.
   3. Si abre votación, al cierre recibe el resultado (informativo) y decide. Si aprueba, `participantes.estado_participacion` pasa a `expulsado` y se revoca el acceso.
   4. El sistema notifica el resultado a todas las partes.
- **Resultado esperado:** Participante expulsado con registro de motivos y fecha.

---

## 4. Propuestas y votaciones

### CU15. Crear propuesta de cambio
- **Actor:** Participante (viajero o acompañante)
- **Objetivo:** Solicitar un cambio estructurado en el viaje.
- **Precondiciones:** Ser miembro aceptado del viaje.
- **Flujo principal:**
  1. Selecciona el tipo de propuesta (destino, actividad, gasto, visibilidad, invitación, etc.).
   2. Completa los datos en `propuestas.datos` y, opcionalmente, sugiere si los acompañantes deberían votar (aplicable solo si el admin abre votación).
  3. Establece fecha de expiración opcional.
   4. Envía la propuesta; el sistema crea la entrada en `propuestas` y notifica únicamente al admin. Si el admin abre votación, entonces se notificará a los votantes elegibles.
- **Resultado esperado:** Propuesta registrada y distribuida al grupo.

---

### CU16. Emitir voto sobre una propuesta
- **Actor:** Viajero (y acompañante si está permitido)
- **Objetivo:** Aprobar o rechazar una propuesta activa.
- **Precondiciones:** Propuesta con votación abierta por el admin y usuario habilitado para votar.
- **Flujo principal:**
  1. Abre la propuesta desde notificaciones o panel del viaje.
  2. Revisa el detalle y comentarios existentes.
  3. Selecciona «Aprobar» o «Rechazar» y, si desea, añade comentario.
  4. El sistema guarda el voto en `votos` y actualiza contadores.
- **Resultado esperado:** Voto registrado, visible en tiempo real para el resto del grupo (según configuración).

---

### CU17. Resolver propuesta (flujo consultivo)
**Actor:** Sistema
**Objetivo:** Calcular el resultado informativo de una votación y notificar al admin.
**Precondiciones:** Fecha límite alcanzada o todos los votantes han respondido (si hubo votación).
**Flujo principal:**
 1. Calcula los totales de votos y genera un resultado consultivo.
 2. Registra `propuestas.resultado_consultivo`, `resuelto_en` y emite notificación al admin.
 3. No aplica cambios automáticamente; queda a decisión del admin.
 4. Si el admin aprueba, el sistema aplica el cambio correspondiente (crear actividad, actualizar visibilidad, etc.) y registra la resolución final.
**Resultado esperado:** Propuesta con resultado consultivo registrado y cambios aplicados solo tras decisión explícita del admin.

---

### CU18. Configurar visibilidad de una sección
- **Actor:** Viajero
- **Objetivo:** Hacer pública o privada una sección concreta (destinos, actividades, álbum, finanzas).
- **Precondiciones:** Viaje `finalizado` o en curso según política del grupo.
- **Flujo principal:**
  1. Se lanza una propuesta indicando la sección y la visibilidad deseada; el sistema notifica inicialmente solo al admin.
  2. El admin puede aprobar/rechazar directamente o abrir una votación consultiva.
  3. Si abre votación, al cierre recibe el resultado (informativo) y decide. Si aprueba, el sistema actualiza la configuración y recalcula el resumen público.
- **Resultado esperado:** Sección con la visibilidad actualizada y registro en el historial.

---

## 5. Contenido del viaje

### CU19. Añadir destino al viaje
- **Actor:** Viajero
- **Objetivo:** Registrar un nuevo destino dentro del itinerario.
- **Precondiciones:** Viaje existente.
- **Flujo principal:**
  1. Accede a la sección de destinos.
  2. Introduce nombre, fechas de llegada/salida, descripción y orden.
  3. Guarda el destino.
- **Resultado esperado:** Destino creado en `destinos` asociado al viaje.

---

### CU20. Gestionar actividad por fases
- **Actor:** Participante con permisos (viajero o acompañante sobre su contenido)
- **Objetivo:** Documentar planificación, experiencia y evaluación de una actividad.
- **Precondiciones:** Actividad existente o propuesta aprobada.
- **Flujo principal:**
  1. Crear o abrir la actividad.
  2. Completar la fase de planificación (objetivos, preparativos).
  3. Durante la ejecución, añadir notas en fase experiencia.
  4. Tras finalizar, registrar la evaluación con valoración y recomendaciones.
- **Resultado esperado:** Actividad con información completa y estados temporales documentados.

---

### CU21. Añadir alojamiento
- **Actor:** Viajero
- **Objetivo:** Registrar un alojamiento asociado a un destino o al viaje.
- **Precondiciones:** Viaje existente.
- **Flujo principal:**
  1. Accede a la sección de alojamientos.
  2. Introduce nombre, dirección, fechas y coste.
  3. Guarda los datos; el sistema crea el registro en `alojamientos`.
- **Resultado esperado:** Alojamiento vinculado al viaje y (opcionalmente) a un destino concreto.

---

### CU22. Registrar comentario contextual
- **Actor:** Participante
- **Objetivo:** Dejar observaciones en una propuesta, gasto, actividad u otro elemento.
- **Precondiciones:** Ser miembro del viaje.
- **Flujo principal:**
  1. Abre el elemento objetivo (actividad, propuesta, gasto, etc.).
  2. Escribe el comentario.
  3. Envía el comentario; el sistema lo guarda en `comentarios` con referencia al objetivo.
- **Resultado esperado:** Comentario registrado y visible para el resto de participantes.

---

## 6. Gestión financiera

### CU23. Definir presupuesto del viaje
- **Actor:** Viajero
- **Objetivo:** Establecer o actualizar el presupuesto total.
- **Precondiciones:** Viaje creado.
- **Flujo principal:**
  1. Accede a la sección «Cartera».
  2. Introduce importe global o por persona.
  3. Confirma cambios; el sistema actualiza `viajes.presupuesto_total` y recalcula umbrales.
- **Resultado esperado:** Presupuesto actualizado con alertas configuradas.

---

### CU24. Registrar gasto compartido
- **Actor:** Participante
- **Objetivo:** Añadir un gasto asociado al viaje.
- **Precondiciones:** Viaje activo.
- **Flujo principal:**
  1. Accede a «Gastos».
  2. Introduce importe, categoría, fecha, pagador y elemento relacionado (destino, actividad, alojamiento u «otro»).
  3. Indica si se pagó con el bote común.
  4. Guarda; el sistema crea el registro en `gastos` y recalcula saldos.
- **Resultado esperado:** Gasto registrado y saldos individuales actualizados.

---

### CU25. Registrar aportación al bote común
- **Actor:** Participante
- **Objetivo:** Documentar un ingreso en el fondo común.
- **Precondiciones:** Viaje activo.
- **Flujo principal:**
  1. Accede a «Bote común».
  2. Indica importe, fecha y descripción.
  3. Guarda; el sistema crea una entrada en `aportaciones_bote` y actualiza el saldo del bote.
- **Resultado esperado:** Aportación registrada y saldo del bote actualizado.

---

### CU26. Consultar saldos y liquidaciones
- **Actor:** Participante
- **Objetivo:** Revisar quién debe a quién y en qué importe.
- **Precondiciones:** Existir gastos y/o aportaciones registradas.
- **Flujo principal:**
  1. Accede al panel financiero.
  2. El sistema calcula saldos individuales considerando gastos pagados y uso del bote.
  3. Presenta un resumen de deudas y excedentes por participante.
- **Resultado esperado:** Vista consolidada de saldos para facilitar la liquidación final.

---

## 7. Álbum e imágenes

### CU27. Subir imagen y asociarla a un elemento
- **Actor:** Participante
- **Objetivo:** Añadir material gráfico al viaje.
- **Precondiciones:** Estar autenticado y pertenecer al viaje.
- **Flujo principal:**
  1. Selecciona «Subir imagen» desde el álbum general o un elemento concreto.
  2. Elige el archivo; el sistema valida formato y tamaño.
  3. TripSync optimiza la imagen (miniatura, compresión) y la almacena.
  4. El participante decide asociarla a un destino, actividad, alojamiento o mantenerla general.
- **Resultado esperado:** Imagen almacenada en `imagenes` y visible según asociaciones seleccionadas.

---

### CU28. Reasignar u ocultar imagen
- **Actor:** Viajero (y propietario de la imagen para reasignar)
- **Objetivo:** Cambiar el contexto o visibilidad de una imagen existente.
- **Precondiciones:** Imagen registrada.
- **Flujo principal:**
  1. Abre la imagen desde el álbum.
  2. Modifica las asociaciones (`relacion_tipo`, `relacion_id`) o lanza una propuesta para ocultarla/eliminarla.
  3. Si precisa aprobación (ocultar/eliminar), los viajeros votan.
  4. Al aprobarse, el sistema actualiza la imagen o la elimina físicamente.
- **Resultado esperado:** Imagen con asociaciones actualizadas o retirada del viaje según la decisión.

---

### CU29. Filtrar álbum por contexto
- **Actor:** Participante o invitado (según visibilidad)
- **Objetivo:** Encontrar imágenes relacionadas con un contexto específico.
- **Precondiciones:** Existir imágenes registradas.
- **Flujo principal:**
  1. Abre el álbum.
  2. Aplica filtros por actividad, destino, autor o rango de fechas.
  3. El sistema muestra solo las imágenes que cumplen los criterios.
- **Resultado esperado:** Galería filtrada para facilitar la consulta y reutilización de imágenes.

---

## 8. Comunicación y seguimiento

### CU30. Consultar notificaciones internas
- **Actor:** Usuario autenticado
- **Objetivo:** Revisar novedades relacionadas con sus viajes.
- **Precondiciones:** Tener notificaciones generadas (invitaciones, votos, comentarios, gastos, etc.).
- **Flujo principal:**
  1. Abre el centro de notificaciones.
  2. Filtra por tipo o estado si es necesario.
  3. Lee el detalle y marca como leída o navega al elemento asociado.
- **Resultado esperado:** Bandeja de notificaciones al día y navegación rápida a los elementos relevantes.

---

### CU31. Revisar historial de decisiones del viaje
- **Actor:** Participante
- **Objetivo:** Consultar eventos pasados para auditar decisiones.
- **Precondiciones:** Viaje con propuestas, votos o cambios registrados.
- **Flujo principal:**
  1. Accede al módulo de historial.
  2. Filtra por tipo de evento (propuesta, voto, gasto, comentario).
  3. Revisa los registros con fecha, autor y resultado.
- **Resultado esperado:** Historial accesible que respalda la trazabilidad del viaje.

---

### CU32. Habilitar voto de acompañantes en una propuesta
- **Actor:** Viajero creador de la propuesta
- **Objetivo:** Permitir que acompañantes participen en la votación de un cambio concreto.
- **Precondiciones:** Propuesta en borrador.
- **Flujo principal:**
  1. Durante la creación de la propuesta, marca la opción «Permitir voto de acompañantes».
  2. El sistema incluye a los acompañantes en la lista de votantes.
  3. Los acompañantes reciben notificación y pueden emitir voto informativo.
  4. El resultado es consultivo; se registran también los votos de acompañantes si están habilitados y el admin toma la decisión final.
- **Resultado esperado:** Propuesta configurada con participación ampliada sin alterar la regla de decisión principal.

---

## 9. Privacidad y cumplimiento RGPD

### CU33. Consultar política de privacidad
- **Actor:** Invitado o usuario autenticado
- **Objetivo:** Revisar cómo TripSync trata los datos personales.
- **Precondiciones:** Ninguna.
- **Flujo principal:**
  1. Accede al enlace «Política de Privacidad» en el pie de página.
  2. Lee la información sobre:
     - Datos recopilados (correo, nombre, avatar, datos del viaje)
     - Finalidad del tratamiento (gestión de viajes, comunicación entre participantes)
     - Base legal (consentimiento, ejecución de contrato)
     - Derechos del usuario (acceso, rectificación, supresión, portabilidad)
     - Medidas de seguridad implementadas
     - Sistema de privacidad individual en viajes públicos
- **Resultado esperado:** Usuario informado sobre el tratamiento de datos según RGPD.

---

### CU34. Ejercer derecho de acceso a datos personales
- **Actor:** Usuario autenticado
- **Objetivo:** Consultar qué datos personales almacena el sistema.
- **Precondiciones:** Estar autenticado.
- **Flujo principal:**
  1. Accede a «Configuración de cuenta» → «Mis datos personales».
  2. Solicita copia de sus datos mediante botón «Descargar mis datos».
  3. El sistema genera archivo JSON/CSV con:
     - Datos de perfil (correo, nombre, username, bio, avatar)
     - Configuración de privacidad
     - Lista de viajes donde participa
     - Gastos registrados
     - Imágenes subidas
     - Comentarios realizados
  4. Descarga el archivo generado.
- **Resultado esperado:** Usuario obtiene copia completa de sus datos personales en formato portable.

---

### CU35. Ejercer derecho de supresión (derecho al olvido)
- **Actor:** Usuario autenticado
- **Objetivo:** Eliminar permanentemente su cuenta y datos personales.
- **Precondiciones:** Estar autenticado, no ser el único admin de viajes activos.
- **Flujo principal:**
  1. Accede a «Configuración de cuenta» → «Eliminar cuenta».
  2. Lee advertencia sobre consecuencias:
     - Datos personales serán eliminados o anonimizados
     - Contribuciones a viajes se mantendrán como "Usuario eliminado"
     - Gastos pendientes deben saldarse antes
  3. Confirma eliminación escribiendo su contraseña.
  4. El sistema:
     - Verifica que no es el único admin de viajes activos
     - Elimina datos personales (`nombre`, `correo`, `bio`, `avatar`)
     - Anonimiza permanentemente registros en `gastos`, `comentarios`, `imagenes`
     - Marca cuenta como inactiva (`usuarios.activo = false`)
  5. Cierra la sesión automáticamente.
- **Resultado esperado:** Cuenta eliminada con anonimización permanente de contribuciones para preservar integridad de viajes.
- **Notas:**
  - Si es admin único, debe transferir el rol antes de eliminar cuenta.
  - Gastos y aportaciones se mantienen con pseudónimo para liquidaciones correctas.

---

### CU36. Modificar configuración de privacidad en viaje público existente
- **Actor:** Usuario autenticado participante
- **Objetivo:** Cambiar su configuración de privacidad y ver el efecto en viajes públicos.
- **Precondiciones:** Participar en al menos un viaje público.
- **Flujo principal:**
  1. Usuario accede a «Configuración de privacidad».
  2. Cambia configuración (ej: `perfil: publica` → `perfil: privada`).
  3. Guarda cambios; sistema actualiza `usuarios.config_privacidad`.
  4. Sistema muestra mensaje: "Tus cambios se aplicarán inmediatamente en todos los viajes públicos donde participes".
  5. Usuario navega a un viaje público donde participa.
  6. Comprueba en vista pública que aparece como "Participante X" según nueva configuración.
- **Resultado esperado:** Cambios de privacidad reflejados inmediatamente en viajes públicos sin afectar viajes privados.

---
