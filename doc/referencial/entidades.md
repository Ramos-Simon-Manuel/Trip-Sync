# Modelo de Entidades y Normalización – TripSync

Este documento describe el modelo de datos de TripSync, su proceso de normalización desde 1FN hasta 3FN, las desnormalizaciones aplicadas y las cardinalidades de las relaciones.

Se emplean tipos de PostgreSQL (uuid, timestamptz, jsonb, numeric).

---

## 📋 Índice

1. [Entidades del Sistema](#entidades-del-sistema)
2. [Proceso de Normalización](#proceso-de-normalización)
3. [Desnormalizaciones Controladas](#desnormalizaciones-controladas)
4. [Diagrama Entidad-Relación](#diagrama-entidad-relación)
5. [Cardinalidades de Relaciones](#cardinalidades-de-relaciones)

---

## Entidades del Sistema

### 1. Usuario (`usuarios`)
Almacena la información de cada usuario registrado en la plataforma.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único del usuario |
| correo | varchar(255) UNIQUE | Email para autenticación |
| contrasena_hash | varchar(255) | Contraseña cifrada |
| username | varchar(150) UNIQUE | Nombre de usuario |
| nombre | varchar(200) | Nombre real del usuario |
| img_avatar_url | varchar(1024) | URL de la imagen de perfil |
| bio | text | Descripción personal |
| activo | boolean | Cuenta activa o inactiva |
| config_privacidad | jsonb | Configuración de privacidad individual |
| creado_en | timestamptz | Fecha de registro |
| actualizado_en | timestamptz | Última actualización |

**Configuración de Privacidad (`config_privacidad`)**:
```json
{
  "perfil": "publica|privada",
  "imagenes": "publica|privada",
  "comentarios": "publica|privada",
  "gastos": "publica|privada"
}
```

**Nota sobre privacidad**: Cuando un viaje se hace público, los usuarios con configuración privada aparecerán anonimizados:
- Perfil privado: Nombre reemplazado por "Participante X"
- Imágenes privadas: No se muestran en vista pública
- Comentarios privados: No se muestran en vista pública
- Gastos privados: Se muestran como "Participante X" para preservar integridad de presupuestos

---

### 2. Viaje (`viajes`)
Define cada viaje colaborativo con su configuración, estado y metadata.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único del viaje |
| titulo | varchar(250) | Nombre del viaje |
| descripcion | text | Descripción detallada |
| fecha_inicio | date | Fecha de inicio |
| fecha_fin | date | Fecha de finalización |
| estado | varchar(24) | planificando, en_curso, finalizado |
| visibilidad | varchar(16) | privado, publico |
| presupuesto_total | numeric(12,2) | Presupuesto estimado |
| admin_actual | uuid FK→usuarios | Admin actual del viaje |
| configuracion | jsonb | Configuración adicional |
| creado_por | uuid FK→usuarios | Creador original |
| creado_en | timestamptz | Fecha de creación |
| actualizado_en | timestamptz | Última modificación |

**Constraints**: 
- CHECK(estado IN ('planificando','en_curso','finalizado'))
- CHECK(visibilidad IN ('privado','publico'))

---

### 3. Participante (`participantes`)
Vincula usuarios con viajes, registrando su rol y estado de participación.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único |
| viaje_id | uuid FK→viajes | Viaje asociado |
| usuario_id | uuid FK→usuarios | Usuario participante |
| es_admin | boolean | Indica si es admin |
| unido_en | timestamptz | Fecha de incorporación |
| estado_participacion | varchar(16) | invitado, aceptado, rechazado, abandonado |
| creado_en | timestamptz | Fecha de creación |
| actualizado_en | timestamptz | Última modificación |

**Constraints**: 
- UNIQUE(viaje_id, usuario_id)
- CHECK(estado_participacion IN ('invitado','aceptado','rechazado','abandonado'))

---

### 4. Destino (`destinos`)
Representa los lugares que componen el itinerario del viaje.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único |
| viaje_id | uuid FK→viajes | Viaje asociado |
| nombre | varchar(250) | Nombre del destino |
| descripcion | text | Notas del destino |
| fecha_llegada | date | Fecha de llegada |
| fecha_salida | date | Fecha de salida |
| orden | integer | Orden cronológico |
| ubicacion | jsonb | Dirección, coordenadas |
| creado_por | uuid FK→usuarios | Creador del destino |
| creado_en | timestamptz | Fecha de creación |
| actualizado_en | timestamptz | Última modificación |

---

### 5. Actividad (`actividades`)
Detalla las actividades planificadas dentro de cada destino del viaje.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único |
| viaje_id | uuid FK→viajes | Viaje asociado |
| destino_id | uuid FK→destinos | Destino donde se realiza |
| titulo | varchar(250) | Nombre de la actividad |
| descripcion | text | Descripción detallada |
| tipo | varchar(64) | restaurante, museo, ocio, cultural, naturaleza, otro |
| inicio_en | timestamptz | Fecha y hora de inicio |
| fin_en | timestamptz | Fecha y hora de fin |
| precio_estimado | numeric(12,2) | Coste estimado |
| coste_real | numeric(12,2) | Coste real |
| ubicacion | jsonb | Ubicación específica |
| estado | varchar(32) | pendiente, realizada |
| valoracion_promedio | numeric(3,1) | Valoración media 1-10 *(desnormalizado)* |
| creado_por | uuid FK→usuarios | Creador |
| creado_en | timestamptz | Fecha de creación |
| actualizado_en | timestamptz | Última modificación |

**Constraints**: 
- CHECK(estado IN ('pendiente','realizada'))
- CHECK(valoracion_promedio IS NULL OR (valoracion_promedio >= 1 AND valoracion_promedio <= 10))

---

### 6. Alojamiento (`alojamientos`)
Guarda los alojamientos reservados o propuestos para cada destino.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único |
| viaje_id | uuid FK→viajes | Viaje asociado |
| destino_id | uuid FK→destinos | Destino asociado |
| nombre | varchar(250) | Nombre del alojamiento |
| tipo | varchar(64) | hotel, hostal, apartamento, casa_rural, otro |
| direccion | text | Dirección completa |
| fecha_entrada | date | Check-in |
| fecha_salida | date | Check-out |
| precio_estimado | numeric(12,2) | Precio estimado |
| coste_real | numeric(12,2) | Coste real |
| valoracion_promedio | numeric(3,1) | Valoración media 1-10 *(desnormalizado)* |
| creado_por | uuid FK→usuarios | Creador |
| creado_en | timestamptz | Fecha de creación |
| actualizado_en | timestamptz | Última modificación |

**Constraints**: 
- CHECK(valoracion_promedio IS NULL OR (valoracion_promedio >= 1 AND valoracion_promedio <= 10))

---

### 7. Valoración (`valoraciones`)
Almacena las valoraciones individuales de participantes sobre actividades y alojamientos.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único |
| usuario_id | uuid FK→usuarios | Participante que valora |
| tipo_elemento | varchar(32) | actividad, alojamiento |
| elemento_id | uuid | ID del elemento valorado |
| puntuacion | integer | Puntuación 1-10 |
| comentario | text | Comentario opcional |
| creado_en | timestamptz | Fecha de valoración |
| actualizado_en | timestamptz | Última modificación |

**Constraints**: 
- UNIQUE(usuario_id, tipo_elemento, elemento_id)
- CHECK(tipo_elemento IN ('actividad','alojamiento'))
- CHECK(puntuacion >= 1 AND puntuacion <= 10)

---

### 8. Gasto (`gastos`)
Registra los gastos asociados al viaje.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único |
| viaje_id | uuid FK→viajes | Viaje asociado |
| tipo_relacion | varchar(32) | actividad, alojamiento, destino, otro |
| relacion_id | uuid | ID del elemento relacionado |
| pagador_id | uuid FK→usuarios | Usuario que pagó |
| importe | numeric(12,2) | Cantidad del gasto |
| categoria | varchar(64) | alojamiento, comida, transporte, actividades, otros |
| fecha | date | Fecha del gasto |
| descripcion | text | Descripción |
| liquidado | boolean | Gasto saldado |
| pagado_con_bote | boolean | Pagado desde bote común |
| creado_en | timestamptz | Fecha de registro |
| actualizado_en | timestamptz | Última modificación |

**Constraints**: 
- CHECK(tipo_relacion IS NULL OR tipo_relacion IN ('actividad','alojamiento','destino','otro'))
- CHECK(categoria IN ('alojamiento','comida','transporte','actividades','otros'))

---

### 9. Aportación al bote (`aportaciones_bote`)
Controla el dinero que cada participante aporta al bote común.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único |
| viaje_id | uuid FK→viajes | Viaje asociado |
| usuario_id | uuid FK→usuarios | Usuario que aporta |
| importe | numeric(12,2) | Cantidad aportada |
| fecha | date | Fecha de aportación |
| descripcion | text | Nota de aportación |
| creado_en | timestamptz | Fecha de registro |
| actualizado_en | timestamptz | Última modificación |

---

### 10. Imagen (`imagenes`)
Almacena las fotografías del viaje, enlazándolas con contextos específicos.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único |
| viaje_id | uuid FK→viajes | Viaje asociado |
| subido_por | uuid FK→usuarios | Usuario que subió |
| nombre_archivo | varchar(512) | Nombre original |
| url | varchar(1024) | URL imagen completa |
| miniatura_url | varchar(1024) | URL miniatura |
| tamanyo_bytes | integer | Tamaño del archivo |
| mime_type | varchar(64) | Tipo MIME |
| relacion_tipo | varchar(32) | actividad, alojamiento, destino, viaje, general |
| relacion_id | uuid | ID del elemento relacionado |
| creado_en | timestamptz | Fecha de subida |

**Constraints**: 
- CHECK(relacion_tipo IS NULL OR relacion_tipo IN ('actividad','alojamiento','destino','viaje','general'))

---

### 11. Propuesta (`propuestas`)
Centraliza las propuestas que el admin consulta mediante votaciones.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único |
| viaje_id | uuid FK→viajes | Viaje asociado |
| creado_por | uuid FK→usuarios | Creador (normalmente admin) |
| tipo | varchar(64) | destino, actividad, alojamiento, gasto, visibilidad, otro |
| objetivo_id | uuid | ID del elemento afectado |
| datos | jsonb | Datos específicos |
| estado | varchar(32) | pendiente, aprobada, rechazada, expirada |
| decision_admin | varchar(32) | aprobar, rechazar |
| creado_en | timestamptz | Fecha de creación |
| expira_en | timestamptz | Fecha de expiración |
| resuelto_en | timestamptz | Fecha de resolución |

**Constraints**: 
- CHECK(estado IN ('pendiente','aprobada','rechazada','expirada'))
- CHECK(tipo IN ('destino','actividad','alojamiento','gasto','visibilidad','otro'))
- CHECK(decision_admin IS NULL OR decision_admin IN ('aprobar','rechazar'))

---

### 12. Votación (`votaciones`)
Describe los periodos de votación organizados sobre una propuesta dentro de un viaje. Esta entidad agrupa y controla cuándo comienza y termina una votación y quién la creó.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único de la votación |
| viaje_id | uuid FK→viajes | Viaje asociado |
| propuesta_id | uuid FK→propuestas | Propuesta sobre la que se vota |
| creado_por | uuid FK→usuarios | Usuario que creó la votación (nullable) |
| estado | varchar(32) | Estado de la votación — por defecto 'abierta' |
| iniciada_en | timestamptz | Fecha y hora de inicio de la votación |
| termina_en | timestamptz | Fecha y hora de fin de la votación |

**Notas de implementación**:
- En el código (archivo `src/Entity/Votacion.php`) la entidad se mapea a la tabla `votaciones` y el constructor inicializa `iniciada_en` con la fecha actual y `termina_en` como `iniciada_en + 3 days`.

**Constraints sugeridas**:
- CHECK(estado IN ('abierta','cerrada','cancelada'))

---

### 13. Voto (`votos`)
Registra el voto emitido por un usuario dentro de una votación (sesión de votación) asociada a una propuesta.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único del voto |
| votacion_id | uuid FK→votaciones | Votación (sesión) a la que pertenece el voto |
| usuario_id | uuid FK→usuarios | Usuario que emite el voto |
| opcion | varchar(16) | Opción elegida por el usuario (p. ej. aprobar, rechazar, abstenerse) |
| creado_en | timestamptz | Fecha y hora en que se registró el voto |

**Notas de implementación**:
- En el código (`src/Entity/Voto.php`) la entidad se mapea a la tabla `votos`. El constructor inicializa `creado_en` con la fecha actual.

**Constraints sugeridas**:
- UNIQUE(votacion_id, usuario_id) — para evitar múltiples votos del mismo usuario en la misma votación
- CHECK(opcion IN ('aprobar','rechazar','abstenerse'))

---

### 14. Comentario (`comentarios`)
Reúne las conversaciones y anotaciones sobre elementos del viaje.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único |
| usuario_id | uuid FK→usuarios | Usuario que comenta |
| viaje_id | uuid FK→viajes | Viaje asociado |
| tipo_objetivo | varchar(64) | propuesta, actividad, gasto, imagen, alojamiento, destino |
| objetivo_id | uuid | ID del elemento comentado |
| cuerpo | text | Contenido del comentario |
| creado_en | timestamptz | Fecha de creación |
| actualizado_en | timestamptz | Última modificación |

**Constraints**: 
- CHECK(tipo_objetivo IN ('propuesta','actividad','gasto','imagen','alojamiento','destino'))

---

### 15. Notificación (`notificaciones`)
Gestiona los avisos internos que recibe cada usuario sobre eventos del viaje.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único |
| usuario_id | uuid FK→usuarios | Usuario receptor |
| viaje_id | uuid FK→viajes | Viaje relacionado |
| tipo | varchar(128) | Tipo de notificación |
| payload | jsonb | Datos específicos |
| leido_en | timestamptz | Fecha de lectura |
| creado_en | timestamptz | Fecha de creación |

---

### 15. Invitación (`invitaciones`)
Gestiona las invitaciones enviadas para sumar nuevos participantes a un viaje.

| Atributo | Tipo | Descripción |
|----------|------|-------------|
| id | uuid PK | Identificador único |
| viaje_id | uuid FK→viajes | Viaje al que se invita |
| email_invitado | varchar(255) | Email si no registrado |
| usuario_invitado_id | uuid FK→usuarios | Usuario si registrado |
| invitado_por | uuid FK→usuarios | Admin que invita |
| estado | varchar(32) | pendiente, aceptada, rechazada, expirada |
| enlace_invitacion | varchar(1024) | Token único |
| expira_en | timestamptz | Fecha de expiración |
| creado_en | timestamptz | Fecha de envío |

**Constraints**: 
- CHECK(estado IN ('pendiente','aceptada','rechazada','expirada'))

---

## Diagrama Entidad-Relación

### 📊 Diagrama ERD con Cardinalidades (Mermaid)

```mermaid
erDiagram
  USUARIOS ||--o{ PARTICIPANTES : "1:N participa"
  USUARIOS ||--o{ VIAJES : "1:N crea"
  USUARIOS ||--o| VIAJES : "1:1 administra"
  USUARIOS ||--o{ NOTIFICACIONES : "1:N recibe"
  USUARIOS ||--o{ VALORACIONES : "1:N valora"
  USUARIOS ||--o{ GASTOS : "1:N paga"
  USUARIOS ||--o{ APORTACIONES_BOTE : "1:N aporta"
  USUARIOS ||--o{ IMAGENES : "1:N sube"
  USUARIOS ||--o{ PROPUESTAS : "1:N propone"
  USUARIOS ||--o{ VOTACIONES : "1:N crea"
  USUARIOS ||--o{ VOTOS : "1:N vota"
  USUARIOS ||--o{ COMENTARIOS : "1:N comenta"
  USUARIOS ||--o{ INVITACIONES : "1:N invita"
  
  VIAJES ||--o{ PARTICIPANTES : "1:N incluye"
  VIAJES ||--o{ DESTINOS : "1:N organiza"
  VIAJES ||--o{ ACTIVIDADES : "1:N programa"
  VIAJES ||--o{ ALOJAMIENTOS : "1:N reserva"
  VIAJES ||--o{ GASTOS : "1:N registra"
  VIAJES ||--o{ APORTACIONES_BOTE : "1:N financia"
  VIAJES ||--o{ IMAGENES : "1:N documenta"
  VIAJES ||--o{ PROPUESTAS : "1:N propone"
  VIAJES ||--o{ VOTACIONES : "1:N genera"
  VIAJES ||--o{ COMENTARIOS : "1:N comenta"
  VIAJES ||--o{ INVITACIONES : "1:N invita"
  VIAJES ||--o{ NOTIFICACIONES : "1:N genera"
  
  DESTINOS ||--o{ ACTIVIDADES : "1:N agrupa"
  DESTINOS ||--o{ ALOJAMIENTOS : "1:N hospeda"
  DESTINOS ||--o{ GASTOS : "1:N relaciona"
  DESTINOS ||--o{ IMAGENES : "1:N vincula"
  DESTINOS ||--o{ COMENTARIOS : "1:N recibe"
  
  ACTIVIDADES ||--o{ VALORACIONES : "1:N valora"
  ACTIVIDADES ||--o{ GASTOS : "1:N asocia"
  ACTIVIDADES ||--o{ IMAGENES : "1:N vincula"
  ACTIVIDADES ||--o{ COMENTARIOS : "1:N recibe"
  
  ALOJAMIENTOS ||--o{ VALORACIONES : "1:N valora"
  ALOJAMIENTOS ||--o{ GASTOS : "1:N asocia"
  ALOJAMIENTOS ||--o{ IMAGENES : "1:N vincula"
  ALOJAMIENTOS ||--o{ COMENTARIOS : "1:N recibe"
  
  PROPUESTAS ||--o{ VOTACIONES : "1:N genera"
  PROPUESTAS ||--o{ COMENTARIOS : "1:N recibe"
  
  VOTACIONES ||--o{ VOTOS : "1:N recibe"
  
  GASTOS ||--o{ COMENTARIOS : "1:N recibe"
  IMAGENES ||--o{ COMENTARIOS : "1:N recibe"
```

---

## Cardinalidades de Relaciones

### 🔗 Tabla de Cardinalidades Completa

| Entidad Origen | Relación | Entidad Destino | Cardinalidad | Descripción |
|----------------|----------|-----------------|--------------|-------------|
| **usuarios** | crea | viajes | **1:N** | Un usuario puede crear múltiples viajes |
| **usuarios** | administra | viajes | **1:1** | Un usuario es admin de un viaje específico (admin_actual) |
| **usuarios** | participa | participantes | **1:N** | Un usuario puede participar en múltiples viajes |
| **usuarios** | valora | valoraciones | **1:N** | Un usuario puede valorar múltiples elementos |
| **usuarios** | paga | gastos | **1:N** | Un usuario puede registrar múltiples gastos |
| **usuarios** | aporta | aportaciones_bote | **1:N** | Un usuario puede hacer múltiples aportaciones |
| **usuarios** | sube | imagenes | **1:N** | Un usuario puede subir múltiples imágenes |
| **usuarios** | propone | propuestas | **1:N** | Un usuario puede crear múltiples propuestas |
| **usuarios** | crea | votaciones | **1:N** | Un usuario puede crear múltiples votaciones |
| **usuarios** | vota | votos | **1:N** | Un usuario puede votar en múltiples votaciones |
| **usuarios** | comenta | comentarios | **1:N** | Un usuario puede comentar múltiples elementos |
| **usuarios** | recibe | notificaciones | **1:N** | Un usuario puede recibir múltiples notificaciones |
| **usuarios** | invita | invitaciones | **1:N** | Un admin puede enviar múltiples invitaciones |
| **viajes** | incluye | participantes | **1:N** | Un viaje tiene múltiples participantes |
| **viajes** | organiza | destinos | **1:N** | Un viaje contiene múltiples destinos |
| **viajes** | programa | actividades | **1:N** | Un viaje programa múltiples actividades |
| **viajes** | reserva | alojamientos | **1:N** | Un viaje reserva múltiples alojamientos |
| **viajes** | registra | gastos | **1:N** | Un viaje registra múltiples gastos |
| **viajes** | financia | aportaciones_bote | **1:N** | Un viaje tiene múltiples aportaciones |
| **viajes** | documenta | imagenes | **1:N** | Un viaje documenta múltiples imágenes |
| **viajes** | propone | propuestas | **1:N** | Un viaje genera múltiples propuestas |
| **viajes** | genera | votaciones | **1:N** | Un viaje puede generar múltiples votaciones |
| **viajes** | comenta | comentarios | **1:N** | Un viaje acumula múltiples comentarios |
| **viajes** | invita | invitaciones | **1:N** | Un viaje envía múltiples invitaciones |
| **viajes** | genera | notificaciones | **1:N** | Un viaje genera múltiples notificaciones |
| **destinos** | agrupa | actividades | **1:N** | Un destino agrupa múltiples actividades |
| **destinos** | hospeda | alojamientos | **1:N** | Un destino hospeda múltiples alojamientos |
| **destinos** | relaciona | gastos | **1:N** | Un destino puede tener gastos asociados |
| **destinos** | vincula | imagenes | **1:N** | Un destino se documenta con imágenes |
| **destinos** | recibe | comentarios | **1:N** | Un destino recibe comentarios |
| **actividades** | valora | valoraciones | **1:N** | Una actividad tiene múltiples valoraciones |
| **actividades** | asocia | gastos | **1:N** | Una actividad puede tener gastos |
| **actividades** | vincula | imagenes | **1:N** | Una actividad se documenta con imágenes |
| **actividades** | recibe | comentarios | **1:N** | Una actividad recibe comentarios |
| **alojamientos** | valora | valoraciones | **1:N** | Un alojamiento tiene múltiples valoraciones |
| **alojamientos** | asocia | gastos | **1:N** | Un alojamiento puede tener gastos |
| **alojamientos** | vincula | imagenes | **1:N** | Un alojamiento se documenta con imágenes |
| **alojamientos** | recibe | comentarios | **1:N** | Un alojamiento recibe comentarios |
| **propuestas** | genera | votaciones | **1:N** | Una propuesta puede dar lugar a múltiples votaciones |
| **propuestas** | recibe | comentarios | **1:N** | Una propuesta genera comentarios |
| **votaciones** | recibe | votos | **1:N** | Una votación agrupa múltiples votos |
| **gastos** | recibe | comentarios | **1:N** | Un gasto puede tener comentarios |
| **imagenes** | recibe | comentarios | **1:N** | Una imagen puede tener comentarios |

### 📐 Notación de Cardinalidades

- **1:1** (Uno a Uno): Una entidad se relaciona con exactamente una instancia de otra entidad
  - Ejemplo: Un viaje tiene un único admin_actual
  
- **1:N** (Uno a Muchos): Una entidad se relaciona con múltiples instancias de otra entidad
  - Ejemplo: Un viaje tiene múltiples destinos
  
- **0..1** (Cero o Uno): Relación opcional
  - Ejemplo: Un destino puede tener 0 o 1 alojamiento principal
  
- **0..N** (Cero a Muchos): Relación opcional y múltiple
  - Ejemplo: Un destino puede tener 0 o más actividades

---


