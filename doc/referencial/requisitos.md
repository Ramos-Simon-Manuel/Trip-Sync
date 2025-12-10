# 📋 Requisitos funcionales y no funcionales – TripSync

Este documento recoge los requisitos funcionales y no funcionales del proyecto **TripSync**,
una aplicación web para la planificación colaborativa de viajes en grupo.
---

## 1. Roles en TripSync

En TripSync el sistema de roles es **sencillo y flexible**:

- **Admin (Administrador del viaje):**
  - El admin es el usuario que crea el viaje.
  - El admin siempre es también un participante del viaje.
  - Solo puede haber un admin por viaje (identificado por el campo `admin_actual` en la base de datos).
  - El admin tiene **control total** sobre todos los elementos y configuraciones del viaje.
  - El admin puede invitar a otros usuarios como participantes.
  - **Nota técnica:** El sistema permite cambiar el `admin_actual`, El viaje mantiene el registro del creador original en el campo `creado_por`.

- **Participantes:**
  - Usuarios invitados al viaje por el admin que aceptan la invitación.
  - Pueden participar plenamente en el viaje: proponer elementos, subir fotos, votar en votaciones abiertas.
  - Son colaboradores activos, pero ciertas acciones críticas (aprobar propuestas, abrir votaciones, cambiar visibilidad del viaje) requieren permisos de admin.
  - Todos los participantes tienen los mismos permisos básicos (no hay distinción entre tipos de participantes).
  - Pueden crear propuestas en cualquier momento; estas propuestas las recibe únicamente el admin y no se notifican al resto hasta que el admin decida abrir una votación consultiva.

---

## 2. Sistema de Votaciones

- Las **votaciones** en TripSync son de tipo **consultativo**.
- Solo el admin puede iniciar una votación, si lo considera relevante o conveniente.
- Las votaciones permiten al admin consultar la opinión de los participantes sobre una propuesta (añadir, modificar, eliminar elementos, tomar decisiones grupales, etc.).
- El resultado de la votación es **informativo**; la decisión final siempre la toma el admin.
- El admin puede decidir si ejecutar una propuesta en función de los votos obtenidos.
- Los participantes pueden votar sobre cualquier votación abierta, pero no tienen poder de decisión final.
- El admin puede iniciar votaciones sobre cualquier propuesta (actividades, destinos, alojamientos).
- El sistema registra el historial de votaciones, propuestas y resultados para transparencia y trazabilidad.

### 2.1 Flujo de propuestas y decisión

1. **Emisión:** Cualquier participante puede crear y enviar una propuesta.
2. **Recepción:** La propuesta se entrega únicamente al admin y queda en estado «en revisión por admin».
3. **Revisión del admin:** El admin puede (a) aprobar directamente, (b) rechazar, (c) solicitar cambios, o (d) abrir una votación consultiva.
4. **Votación consultiva (opcional):** Si el admin abre votación, el sistema notifica a todos los participantes.
5. **Cierre de votación:** Al finalizar, el admin recibe el resultado (carácter informativo) y decide si aplica o no la propuesta.
6. **Trazabilidad:** Todo el ciclo (emisión, revisión, votación si aplica, resolución) queda registrado en el historial del viaje.

---

## 3. Estados del Viaje

- Los viajes pueden tener tres estados:
  - **Planificando**: El viaje está en preparación, se pueden añadir, modificar y eliminar elementos libremente.
  - **En curso**: El viaje está realizándose, las actividades y gastos se actualizan en tiempo real.
    - Tambien se podra añadir, modificar y eliminar elementos libremente.
  - **Finalizado**: El viaje ya se ha realizado, solo se pueden hacer ajustes o valoraciones finales.

- Los estados seran gestionado mediante un EventListener ViajeEstadoListener.php.

---

## 4. Estructura de los Viajes

Los viajes en TripSync están compuestos por varias secciones principales:

### 4.1 Resumen

- Vista general del viaje, generada automáticamente.
- Incluye elementos clave: destinos, actividades, alojamientos, participantes, presupuesto, álbum de fotos.
- El resumen se actualiza dinámicamente según los cambios realizados en el viaje.
- Un viaje no se podra hacer publico hasta que este finalizado, el sitema gestionara la publicacion de este una vez terminado, y segun config del admin.
- Los participantes simpre podran ver el viaje en todas sus fase y dejarlo guardado.

### 4.2 Destinos

- Un viaje puede tener múltiples destinos, cada uno con:
  - Actividades asociadas.
  - Alojamientos asociados.
  - Descripción, fechas y ubicación y fotos vinculados.

#### Actividades

- Cada actividad tiene:
  - Descripción (texto largo).
  - Tipo (seleccionado de una lista predefinida).
  - Estado (pendiente o realizada).
  - Ubicación (cadena de texto).
  - Precio estimado (decimal).
  - Coste real (si aplica, se registra en la cartera).
  - Fechas asociadas.
  - Valoraciones (1-10), rellenadas por los participantes.
  - Fotos asociadas.

#### Alojamientos

- Cada alojamiento tiene:
  - Descripción (texto largo).
  - Tipo (seleccionado de una lista predefinida).
  - Ubicación (cadena de texto).
  - Precio estimado (decimal).
  - Coste real (si aplica, se registra en la cartera).
  - Fechas asociadas.
  - Valoraciones (1-10), rellenadas por los participantes.
  - Fotos asociadas.

### 4.3 Álbum

- Galería de fotos subidas por los participantes.
- Las fotos pueden asociarse a destinos, actividades y alojamientos.
- Permite organización por fecha, lugar, participante y tipo de elemento relacionado.


---

## 5. Finanzas

Las **finanzas** es una sección que centraliza la gestión económica del viaje:

### 5.1 Presupuesto Total

- Calculado automáticamente como la suma de:
  - Costes estimados de actividades y alojamientos planificados.
  - Costes anexos previstos.
- El presupuesto puede ajustarse a medida que se añaden o modifican elementos.
- El presupuesto sera consultantivo para la estimación de los costes iniciales.

### 5.2 Bote Común

- Funcionalidad opcional para los participantes.
- Permite llevar un control del dinero aportado por los participantes a un fondo común durante el viaje y los gastos pagados desde ese fondo.
- No implica pagos reales desde la app, solo registros de aportaciones y gastos para control interno.
- Los participantes pueden consultar el saldo actual del bote, el historial de aportaciones y gastos.

#### Aportaciones

- Registro de dinero ingresado al bote común por los participantes.
- Incluye:
  - Descripción (texto largo).
  - Importe (decimal).
  - Fecha y hora.
  - Pagador (referencia a participante).

#### Gastos

- Registro de dinero gastado desde el bote común por los participantes.
- Incluye:
  - Descripción (texto largo).
  - Importe (decimal).
  - Fecha y hora.
  - Pagador (referencia a participante).
  - Tipo de gasto (seleccionado de lista predefinida: "comida", "transporte", "alojamiento", etc.).
  - Los gastos estaran asociados a pagos individuales de participantes, gasto compartido entre todos o directamente al bote comun 

#### Funcionamiento y Cálculo de Saldos

- El saldo del bote común se calcula como la suma de aportaciones menos la suma de gastos.
- No existen saldos individuales; el sistema calcula automáticamente las deudas y saldos entre participantes en función de lo aportado y lo gastado.
- Ejemplo de funcionamiento:
## Ejemplo de funcionamiento del bote común y saldos individuales

### Algoritmo de cálculo implementado

El sistema utiliza un algoritmo de 3 pasos para calcular las liquidaciones finales:

1. **Calcular total de gastos realizados**: Suma todos los gastos registrados (individuales y del bote común)
2. **Calcular aportaciones al bote**: Suma todas las aportaciones de cada participante al bote común
3. **Calcular gastos individuales**: Suma todos los gastos pagados por cada participante

### Aportaciones iniciales
4 participantes aportan 25 € cada uno al bote común al inicio del viaje:
- **P1**: 25 €
- **P2**: 25 €
- **P3**: 25 €
- **P4**: 25 €
**Total bote**: 100 €

### Flujo de gastos y nuevas aportaciones

1. **P1 paga una cena de 50 € para todos (gasto individual):**  
   - Se registra como gasto individual de P1 por 50 €
   - El bote común permanece en 100 €

2. **Gasto de 60 € del bote común en entradas:**  
   - Sale del bote: 100 € - 60 € = 40 €
   - Cada participante ha consumido 15 € del bote (60 € / 4)

3. **P2 aporta 30 € adicionales al bote:**  
   - Bote: 40 € + 30 € = 70 €

### Cálculo de liquidaciones finales

**Paso 1: Total de gastos realizados**
- Gasto cena: 50 €
- Gasto entradas: 60 €
- **Total gastos**: 110 €

**Paso 2: Aportaciones al bote por participante**
- P1: 25 €
- P2: 25 € + 30 € = 55 €
- P3: 25 €
- P4: 25 €
- **Total aportado**: 130 €

**Paso 3: Gastos individuales por participante**
- P1: 50 € (cena)
- P2: 0 €
- P3: 0 €
- P4: 0 €
- **Total gastado individualmente**: 50 €

**Cálculo de participación en gastos totales:**
Cada participante debería haber contribuido: 110 € / 4 = 27,5 €

**Balance final por participante:**
- P1: Ha aportado 25 € + ha gastado 50 € = 75 € total contribuido. Debería 27,5 € → **Excedente de 47,5 €**
- P2: Ha aportado 55 € + ha gastado 0 € = 55 € total contribuido. Debería 27,5 € → **Excedente de 27,5 €**
- P3: Ha aportado 25 € + ha gastado 0 € = 25 € total contribuido. Debería 27,5 € → **Déficit de 2,5 €**
- P4: Ha aportado 25 € + ha gastado 0 € = 25 € total contribuido. Debería 27,5 € → **Déficit de 2,5 €**

**Liquidaciones necesarias:**
- P3 debe pagar 2,5 € a P1
- P4 debe pagar 2,5 € a P1
- P1 debe pagar 22,5 € a P2 (ajuste por aportación adicional de P2 al bote)
 

  - El sistema hara los calculos automaticamente y mostrara el saldo del bote comun, y el importe que deberia aportar cada participante para cubrir los gastos previstos.
  - Al finalizar el viaje, se muestra un resumen de aportaciones, gastos y saldo final del bote común.

- Si un gasto individual se realiza por un participante, debe registrarse en el bote común para el cálculo correcto del saldo y las deudas entre participantes (por ejemplo, si uno paga una cena para todos, el sistema calcula cuánto corresponde a cada uno).

- Todos los costes de actividades y alojamientos planificados se suman al presupuesto total, pero solo se registran en el bote común cuando se realizan y se pagan durante el viaje.

- El sistema prevé y avisa cuando el saldo del bote es insuficiente para futuros gastos, sugiriendo cuánto debe aportar cada participante según lo gastado y aportado previamente.

---

## 6. Configuración de Privacidad Individual

Cada usuario tiene control total sobre su privacidad personal, independientemente de la visibilidad del viaje:

### 6.1 Configuración Personal de Privacidad

- **Cada usuario puede configurar su nivel de privacidad** con dos opciones:
  - **Pública**: Sus datos personales, se muestran cuando el viaje se hace público.
  - **Privada**: Sus datos se ocultan en viajes públicos, manteniendo la privacidad incluso si el admin hace el viaje público.

### 6.2 Elementos Afectados por la Configuración de Privacidad

Cuando un usuario configura su privacidad como **privada**, los siguientes elementos quedan ocultos en viajes públicos:

- **Perfil del usuario**: Nombre, foto de perfil, bio y username no se muestran.
- **Imágenes subidas**: Las fotos del usuario no aparecen en el álbum público del viaje.
- **Comentarios**: Todos los comentarios realizados por el usuario quedan ocultos.
- **Gastos individuales**: Los gastos pagados por el usuario no se muestran con su identidad real.
- **Valoraciones**: Las valoraciones individuales no se muestran asociadas al usuario.

### 6.3 Anonimización en Viajes Públicos

Para **preservar la integridad de los datos** sin revelar identidades privadas:

- Los usuarios con configuración **privada** se representan mediante **pseudónimos anónimos**:

Participantes visibles:
- Juan Pérez (público) ✅
- María García (público) ✅
- Participante 1 (privado, nombre real oculto) 🔒
- Participante 2 (privado, nombre real oculto) 🔒


### 6.4 Comportamiento Interno vs. Público

- **Vista interna (participantes del viaje)**: Todos los participantes ven la información completa de todos los miembros, independientemente de la configuración de privacidad.
- **Vista pública (usuarios externos)**: Solo se muestran los datos de usuarios con configuración **pública**. Los usuarios privados aparecen anonimizados.

### 6.5 Opciones de Configuración

Los usuarios pueden modificar su configuración de privacidad en cualquier momento desde su perfil:

- **Privacidad por defecto**: Los nuevos usuarios tienen configuración **privada** por defecto.

---

## 7. Otros Detalles Importantes
- Las valoraciones de actividades y alojamientos son libres y por puntuación de 1 a 5, rellenadas por los participantes.
- No se asocian fotos a los gastos.
- El historial de cambios, votaciones y propuestas queda registrado para consulta y transparencia.

---

## 7. Aspectos Legales Básicos

TripSync cumple con las normativas básicas de protección de datos personales vigentes en la Unión Europea.

### 7.1 Consentimiento y RGPD

- **Consentimiento explícito**: Al registrarse, el usuario debe aceptar expresamente los términos y condiciones y la política de privacidad.
- **Información clara**: La política de privacidad especifica qué datos se recopilan, cómo se usan y con quién se comparten.
- **Base legal**: El tratamiento de datos se basa en el consentimiento del usuario y la ejecución del contrato de servicio.

### 7.2 Derechos del Usuario (RGPD)

Los usuarios tienen los siguientes derechos sobre sus datos personales:

- **Derecho de acceso**: Consultar qué datos personales almacena el sistema.
- **Derecho de rectificación**: Modificar datos personales erróneos o incompletos (mediante edición de perfil).
- **Derecho de supresión** (derecho al olvido): Eliminar permanentemente su cuenta y datos asociados.
- **Derecho de portabilidad**: Exportar sus datos en formato estructurado (JSON/CSV).
- **Derecho de oposición**: Oponerse al tratamiento de sus datos para fines específicos.

### 7.3 Retención y Eliminación de Datos

- **Eliminación de cuenta**: Cuando un usuario elimina su cuenta:
  - Sus datos personales (nombre, email, bio, avatar) se eliminan o anonimizan.
  - Sus contribuciones a viajes (comentarios, gastos) se mantienen con autoría anonimizada ("Usuario eliminado") para preservar integridad del viaje.
  - Sus aportaciones financieras se mantienen para liquidaciones correctas.
- **Viajes huérfanos**: Si todos los participantes eliminan sus cuentas, el viaje se archiva pero no se elimina (trazabilidad).

### 7.4 Política de Privacidad

- La aplicación incluye una **Política de Privacidad** accesible desde el pie de página.
- El contenido especifica:
  - Datos recopilados (correo, nombre, avatar, datos del viaje).
  - Finalidad del tratamiento (gestión de viajes, comunicación entre participantes).
  - Base legal del tratamiento (consentimiento, ejecución de contrato).
  - Derechos del usuario y cómo ejercerlos.
  - Medidas de seguridad implementadas.
  - Ausencia de transferencias internacionales de datos.

---

## 8. Gestión de Casos Especiales

### 8.1 Abandono del Admin

**Problema**: El admin quiere abandonar el viaje pero es el único con ese rol.

**Solución implementada**:
1. El sistema **no permite** al admin abandonar sin transferir su rol antes.
2. Cuando el admin intenta abandonar, se muestra un mensaje:
   - "Debes designar a otro participante como admin antes de abandonar el viaje."
3. El admin debe seleccionar a un participante activo y transferirle el rol.
4. Tras la transferencia, el ex-admin pasa a ser participante normal.
5. Solo entonces puede abandonar el viaje si lo desea.

**Caso extremo**: Si el admin es el único participante:
- Puede abandonar libremente (el viaje queda sin participantes).
- El viaje se marca como "archivado" pero no se elimina (preservación de datos).

### 8.2 Expulsión de Participantes

**Problema**: Un participante genera conflictos o no colabora.

**Solución implementada**:
1. El admin puede **remover participantes** del viaje en cualquier momento.
2. Efectos de la expulsión:
   - El usuario pierde acceso inmediato al viaje.
   - Sus contribuciones previas (comentarios, gastos, fotos) **se mantienen** con autoría anonimizada como "Participante eliminado".
   - Sus aportaciones al bote común y gastos registrados **se conservan** para mantener integridad financiera.
   - Deudas/créditos pendientes deben liquidarse antes de la expulsión (el admin debe regularizar).
3. El usuario expulsado recibe una notificación informándole.
4. El usuario expulsado **no puede volver a unirse** al mismo viaje (bloqueado).

### 8.3 Eliminación de Cuenta de Usuario

**Problema**: Un usuario elimina su cuenta pero participó en viajes activos.

**Solución implementada**:
1. **Anonimización automática**:
   - Datos personales (nombre, email, bio, avatar) se eliminan de la tabla `usuarios`.
   - Se reemplaza por "Usuario eliminado [ID]" en las referencias.
2. **Preservación de integridad**:
   - Comentarios: Aparecen como "Usuario eliminado".
   - Gastos: Se mantienen con pseudónimo "Participante X" (según config de privacidad).
   - Imágenes: Se mantienen sin autor identificable.
   - Valoraciones: Se conservan sin identificar al autor.
3. **Liquidaciones financieras**:
   - Si el usuario tiene deudas pendientes, se le muestra un resumen antes de confirmar.
   - Se recomienda saldar deudas antes de eliminar la cuenta.
   - Si hay crédito a favor, se informa para coordinación con otros participantes.

### 8.4 Conflictos Financieros

**Problema**: Disputas sobre gastos registrados.

**Solución básica**:
1. El historial de cambios en gastos queda registrado (auditoría básica)
2. Para liquidaciones finales, se recomienda revisión conjunta antes de cerrar el viaje.

---

## 9. Requisitos funcionales
Los requisitos funcionales describen los comportamientos y servicios que debe ofrecer el sistema.

### RF1. Gestión de usuarios
- RF1.1 Registro de nuevos usuarios.
- RF1.2 Inicio y cierre de sesión.
- RF1.3 Edición y eliminación de perfil de usuario.
- RF1.4 Invitar a otros usuarios a viajes como participantes.
- RF1.5 Unirse a viajes mediante invitación.
- RF1.6 Ver y explorar viajes públicos finalizados creados por otros usuarios.
- RF1.7 Guardar viajes públicos como favoritos para seguimiento.
- RF1.8 Configurar privacidad personal (pública/privada) desde el perfil de usuario.
- RF1.9 Cambiar configuración de privacidad en cualquier momento con efecto retroactivo.
- RF1.10 Establecer configuración de privacidad privada por defecto para nuevos usuarios.

### RF2. Roles y gestión de participantes
- RF2.1 Asignar automáticamente el rol de "Admin" al creador del viaje.
- RF2.2 Permitir al admin designar a otro participante como nuevo admin en cualquier momento.
- RF2.3 Garantizar que solo exista un admin por viaje a la vez.
- RF2.4 Permitir al admin invitar y gestionar participantes del viaje.
- RF2.5 Permitir a los participantes proponer elementos, comentar y subir fotos.
- RF2.6 Requerir intervención del admin para modificar, eliminar o aprobar elementos del viaje.
- RF2.7 Registrar salidas de participantes y transferencias de admin manteniendo el historial.

### RF3. Gestión de viajes
- RF3.1 Crear, editar y eliminar viajes (solo admin).
- RF3.2 Configurar visibilidad pública del viaje solo cuando esté finalizado (solo admin).
- RF3.3 Publicar automáticamente el viaje según configuración del admin al finalizar.
- RF3.4 Ver lista de viajes propios (admin y participantes) y viajes públicos.
- RF3.5 Consultar el resumen automático del viaje con elementos configurados como públicos.
- RF3.6 Clonar viajes y transferir la copia a otro usuario (admin).
- RF3.7 Cambiar el estado del viaje (planificando, en curso, finalizado) sin poder retroceder (solo admin).

### RF4. Sistema de votaciones
- RF4.1 Permitir al admin iniciar votaciones consultivas sobre cualquier aspecto del viaje.
- RF4.2 Permitir a los participantes votar en votaciones abiertas.
- RF4.3 Registrar resultados de votaciones con carácter informativo.
- RF4.4 Permitir al admin tomar la decisión final independientemente del resultado.
- RF4.5 Mantener historial completo de votaciones, propuestas y resultados.
- RF4.6 Permitir que cualquier participante emita propuestas que serán recibidas inicialmente solo por el admin.
- RF4.7 Notificar únicamente al admin al crearse una propuesta y no al resto hasta que el admin decida abrir una votación.
- RF4.8 Permitir al admin aprobar, rechazar o solicitar cambios sobre una propuesta sin necesidad de votación.
- RF4.9 Si el admin abre una votación, notificar al resto de participantes elegibles y, al cierre, entregar el resultado al admin para su decisión final.

### RF5. Estructura y gestión de destinos
- RF5.1 Añadir, editar y eliminar destinos con descripción, fechas y ubicación (solo admin).
- RF5.2 Asociar actividades y alojamientos a cada destino.
- RF5.3 Vincular comentarios y fotos a destinos.
- RF5.4 Actualizar dinámicamente el resumen del viaje según cambios en destinos.

### RF6. Gestión de actividades
- RF6.1 Crear, editar y eliminar actividades asociadas a destinos (solo admin).
- RF6.2 Registrar descripción, tipo, estado (pendiente/realizada), ubicación y fechas.
- RF6.3 Definir precio estimado y registrar coste real asociado a la cartera.
- RF6.4 Permitir a participantes valorar actividades (escala 1-5).
- RF6.5 Asociar fotos a actividades.

### RF7. Gestión de alojamientos
- RF7.1 Crear, editar y eliminar alojamientos asociados a destinos (solo admin).
- RF7.2 Registrar descripción, tipo, ubicación y fechas.
- RF7.3 Definir precio estimado y registrar coste real asociado a la cartera.
- RF7.4 Permitir a participantes valorar alojamientos (escala 1-5).
- RF7.5 Asociar fotos a alojamientos.

### RF8. Gestión financiera y cartera
- RF8.1 Calcular automáticamente el presupuesto total sumando costes estimados de actividades y alojamientos.
- RF8.2 Ajustar dinámicamente el presupuesto al añadir o modificar elementos.
- RF8.3 Gestionar el bote común: registrar aportaciones de participantes.
- RF8.4 Registrar gastos desde el bote común y gastos individuales de participantes.
- RF8.5 Calcular automáticamente saldo del bote común (aportaciones - gastos).
- RF8.6 Calcular deudas y saldos entre participantes según lo aportado y gastado.
- RF8.7 Sugerir importes que debe aportar cada participante para equilibrar cuentas.
- RF8.9 Mostrar resumen financiero del viaje con aportaciones, gastos.
- RF8.10 Asociar gastos a tipos predefinidos (comida, transporte, alojamiento, etc.).

### RF9. Álbum y sistema de imágenes
- RF9.1 Permitir a todos los participantes subir imágenes al álbum del viaje.
- RF9.2 Asociar imágenes a destinos, actividades y alojamientos.
- RF9.3 Generar automáticamente thumbnails y optimizar imágenes para web.

### RF10. Notificaciones y comunicación
- RF10.1 Generar notificaciones internas para invitaciones, cambios y votaciones.
- RF10.2 Permitir a los participantes comentar en cualquier elemento del viaje.
- RF10.3 Mostrar panel de notificaciones para usuarios registrados.
- RF10.4 Permitir marcar notificaciones como leídas.
- RF10.5 Registrar comentarios contextuales vinculados a elementos específicos.

### RF11. Historial y trazabilidad
- RF12.1 Registrar historial de cambios en el viaje.
- RF12.2 Mantener registro completo de propuestas y votaciones.
- RF12.3 Garantizar transparencia y trazabilidad de todas las decisiones.
- RF12.4 Permitir consulta del historial en cualquier momento.

### RF12. Configuración de privacidad individual 

- RF12.1 Permitir a cada usuario configurar su privacidad individual con opciones: "pública" o "privada".
- RF12.2 Ocultar perfil del usuario (nombre, foto) en viajes públicos si configuración de perfil es privada, mostrando pseudónimos tipo "Participante 1", "Participante 2", etc.
- RF12.3 Mantener integridad financiera mostrando importes sin revelar identidad de usuarios privados.
- RF12.4 Mostrar información completa de todos los participantes en vista interna del viaje (solo afecta vistas públicas).
- RF12.5 Aplicar anonimización solo en vista pública del viaje para usuarios externos.
- RF12.6 Asignar pseudónimos consistentes a usuarios privados en cada viaje público (algoritmo basado en orden de IDs).

### RF13. Portada pública y exploración
- RF13.1 La portada pública (/) será una página informativa accesible a invitados y usuarios, sin requerir autenticación.
- RF13.2 La portada mostrará CTAs visibles para: Explorar viajes públicos, Crear cuenta y Iniciar sesión.
- RF13.3 La portada no realizará consultas de viajes ni listará resultados; el listado reside en la página de Exploración.
- RF13.4 La página Explorar listará únicamente viajes con visibilidad pública y estado finalizado, ordenados por fecha de creación descendente.
- RF13.5 El CTA “Explorar” de la portada navegará a la página de Explorar manteniendo una experiencia coherente para invitados.
- RF13.6 En vistas públicas de viajes (resumen público), se aplicarán las reglas de privacidad individual descritas en RF12.

---

## 11. Requisitos no funcionales

Los requisitos no funcionales definen restricciones y criterios de calidad para el sistema, asegurando robustez, seguridad, facilidad de uso y mantenibilidad.

### RNF1. Usabilidad
- RNF1.1 La interfaz será intuitiva, amigable y fácil de usar.
- RNF1.2 El diseño será responsive y se adaptará correctamente a dispositivos móviles y escritorio.
- RNF1.3 La aplicación estará disponible, al menos, en español.
- RNF1.4 El sistema facilitará la comprensión del sistema de roles y permisos.

### RNF2. Seguridad
- RNF2.1 El acceso a datos personales y sensibles estará protegido mediante autenticación segura.
- RNF2.2 Las contraseñas se almacenarán cifradas (hash seguro).
- RNF2.3 Todas las comunicaciones entre cliente y servidor utilizarán HTTPS.
- RNF2.4 Los usuarios solo podrán ver y modificar los datos de los viajes en los que participan.
- RNF2.5 Las imágenes y archivos subidos estarán protegidos por control de permisos.
- RNF2.6 Solo el admin tendrá permisos de modificación y eliminación de elementos del viaje.
- RNF2.7 El sistema respetará la configuración de privacidad individual de cada usuario.
- RNF2.8 Los datos de usuarios con privacidad privada no serán accesibles en vistas públicas.
- RNF2.9 La anonimización de usuarios privados será consistente y no permitirá identificación inversa.

### RNF3. Mantenibilidad
- RNF3.1 El código seguirá estándares reconocidos de desarrollo y estará debidamente documentado.
- RNF3.2 Se emplearán herramientas de documentación automática (PHPDoc, JSDoc o equivalentes).
- RNF3.3 El sistema permitirá fácil actualización y extensión de funcionalidades.

### RNF4. Portabilidad y despliegue
- RNF4.1 El sistema podrá desplegarse en un VPS estándar con Apache y PostgreSQL.
- RNF4.2 La aplicación será compatible con Docker para facilitar entornos de desarrollo, pruebas y producción.
- RNF4.3 El sistema será multiplataforma, accesible desde cualquier navegador moderno.

### RNF5. Rendimiento y escalabilidad
- RNF5.1 La aplicación responderá de forma ágil, incluso con viajes que contengan múltiples destinos, actividades y alojamientos.
- RNF5.2 El sistema permitirá gestionar grandes volúmenes de imágenes sin degradar la experiencia de usuario.
- RNF5.3 Los cálculos financieros automáticos se realizarán en tiempo real sin retrasos perceptibles.

### RNF6. Integridad y fiabilidad
- RNF6.1 El sistema garantizará la integridad referencial de los datos (imágenes, comentarios asociados no se perderán por errores).
- RNF6.2 El sistema prevendrá la pérdida accidental de información: si el admin abandona, debe ceder el rol a otro participante.
- RNF6.3 Las propuestas, votaciones y cambios quedarán registrados permanentemente en el historial del viaje.
- RNF6.4 Los viajes solo se eliminarán por decisión explícita del admin.

### RNF7. Privacidad y confidencialidad
- RNF7.1 Se respetará la configuración de privacidad de cada viaje y sección.
- RNF7.2 Los datos confidenciales de los usuarios y viajes nunca se mostrarán públicamente sin permiso explícito del admin.
- RNF7.3 Los viajes solo serán públicos si están finalizados y el admin lo configura así.
- RNF7.4 Los participantes siempre podrán ver el viaje en todas sus fases independientemente de la configuración pública.
- RNF7.5 Se respetará la configuración de privacidad individual de cada usuario en viajes públicos.
- RNF7.6 Los usuarios con configuración privada no serán identificables en vistas públicas.
- RNF7.7 El sistema mantendrá la integridad de datos financieros sin comprometer la privacidad individual.
- RNF7.8 Los cambios en configuración de privacidad se aplicarán inmediatamente sin afectar datos internos.

---

