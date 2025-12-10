-- TripSync schema for PostgreSQL
-- Sistema basado en Admin con votaciones consultivas
-- Requires PostgreSQL 13+ (for generated columns and JSONB conveniences)
CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- Tabla: usuarios
-- Funcionalidad: Almacena la información de cada usuario registrado en la plataforma
-- NOTA: config_privacidad controla visibilidad en viajes públicos (perfil, imagenes, comentarios, gastos)
CREATE TABLE usuarios (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    correo varchar(255) NOT NULL UNIQUE,
    contrasena_hash NOT NULL varchar(255),
    username varchar(150) NOT NULL UNIQUE,
    nombre varchar(200) NOT NULL,
    img_avatar_url varchar(1024),
    bio text,
    activo boolean NOT NULL DEFAULT true,
    config_privacidad jsonb NOT NULL DEFAULT '{"perfil": "privada", "imagenes": "privada", "comentarios": "privada", "gastos": "privada"}'::jsonb,
    creado_en timestamptz NOT NULL DEFAULT now(),
    actualizado_en timestamptz NOT NULL DEFAULT now()
);

-- Tabla: viajes
-- Funcionalidad: Define cada viaje colaborativo con su configuración, estado y metadata
CREATE TABLE viajes (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    titulo varchar(250) NOT NULL,
    descripcion text,
    fecha_inicio date,
    fecha_fin date,
    estado varchar(24) NOT NULL DEFAULT 'planificando',
    visibilidad varchar(16) NOT NULL DEFAULT 'privado',
    presupuesto_total numeric(12,2),
    admin_actual uuid REFERENCES usuarios(id),
    configuracion jsonb,
    creado_por uuid REFERENCES usuarios(id),
    creado_en timestamptz NOT NULL DEFAULT now(),
    actualizado_en timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT chk_viajes_estado CHECK (estado IN ('planificando','en_curso','finalizado')),
    CONSTRAINT chk_viajes_visibilidad CHECK (visibilidad IN ('privado','publico'))
);

-- Tabla: participantes
-- Funcionalidad: Vincula usuarios con viajes, registrando su rol y estado de participación
CREATE TABLE participantes (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    viaje_id uuid NOT NULL REFERENCES viajes(id) ON DELETE CASCADE,
    usuario_id uuid NOT NULL REFERENCES usuarios(id),
    es_admin boolean NOT NULL DEFAULT false,
    unido_en timestamptz NOT NULL DEFAULT now(),
    estado_participacion varchar(16) NOT NULL DEFAULT 'aceptado',
    creado_en timestamptz NOT NULL DEFAULT now(),
    actualizado_en timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT uq_participantes_viaje_usuario UNIQUE (viaje_id, usuario_id),
    CONSTRAINT chk_participantes_estado CHECK (estado_participacion IN ('invitado','aceptado','rechazado','abandonado'))
);

-- Tabla: destinos
-- Funcionalidad: Representa los lugares que componen el itinerario del viaje
CREATE TABLE destinos (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    viaje_id uuid NOT NULL REFERENCES viajes(id) ON DELETE CASCADE,
    nombre varchar(250) NOT NULL,
    descripcion text,
    fecha_llegada date,
    fecha_salida date,
    orden integer,
    ubicacion jsonb,
    creado_por uuid REFERENCES usuarios(id),
    creado_en timestamptz NOT NULL DEFAULT now(),
    actualizado_en timestamptz NOT NULL DEFAULT now()
);

-- Tabla: actividades
-- Funcionalidad: Detalla las actividades planificadas dentro de cada destino del viaje
-- NOTA: valoracion_promedio es un campo desnormalizado para optimización (violación controlada de 3FN)
CREATE TABLE actividades (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    viaje_id uuid NOT NULL REFERENCES viajes(id) ON DELETE CASCADE,
    destino_id uuid REFERENCES destinos(id) ON DELETE SET NULL,
    titulo varchar(250) NOT NULL,
    descripcion text,
    tipo varchar(64),
    inicio_en timestamptz,
    fin_en timestamptz,
    precio_estimado numeric(12,2),
    coste_real numeric(12,2),
    ubicacion jsonb,
    estado varchar(32) NOT NULL DEFAULT 'pendiente',
    valoracion_promedio numeric(3,1),
    creado_por uuid REFERENCES usuarios(id),
    creado_en timestamptz NOT NULL DEFAULT now(),
    actualizado_en timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT chk_actividades_estado CHECK (estado IN ('pendiente','realizada')),
    CONSTRAINT chk_actividades_valoracion CHECK (valoracion_promedio IS NULL OR (valoracion_promedio >= 1 AND valoracion_promedio <= 10))
);

-- Tabla: alojamientos
-- Funcionalidad: Guarda los alojamientos reservados o propuestos para cada destino
-- NOTA: valoracion_promedio es un campo desnormalizado para optimización (violación controlada de 3FN)
CREATE TABLE alojamientos (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    viaje_id uuid NOT NULL REFERENCES viajes(id) ON DELETE CASCADE,
    destino_id uuid REFERENCES destinos(id) ON DELETE SET NULL,
    nombre varchar(250) NOT NULL,
    tipo varchar(64),
    direccion text,
    fecha_entrada date,
    fecha_salida date,
    precio_estimado numeric(12,2),
    coste_real numeric(12,2),
    valoracion_promedio numeric(3,1),
    creado_por uuid REFERENCES usuarios(id),
    creado_en timestamptz NOT NULL DEFAULT now(),
    actualizado_en timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT chk_alojamientos_valoracion CHECK (valoracion_promedio IS NULL OR (valoracion_promedio >= 1 AND valoracion_promedio <= 10))
);

-- Tabla: valoraciones
-- Funcionalidad: Almacena las valoraciones individuales de participantes sobre actividades y alojamientos
CREATE TABLE valoraciones (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    usuario_id uuid NOT NULL REFERENCES usuarios(id),
    tipo_elemento varchar(32) NOT NULL,
    elemento_id uuid NOT NULL,
    puntuacion integer NOT NULL,
    comentario text,
    creado_en timestamptz NOT NULL DEFAULT now(),
    actualizado_en timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT uq_valoraciones_usuario_elemento UNIQUE (usuario_id, tipo_elemento, elemento_id),
    CONSTRAINT chk_valoraciones_tipo CHECK (tipo_elemento IN ('actividad','alojamiento')),
    CONSTRAINT chk_valoraciones_puntuacion CHECK (puntuacion >= 1 AND puntuacion <= 10)
);

-- Tabla: gastos
-- Funcionalidad: Registra los gastos asociados al viaje
CREATE TABLE gastos (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    viaje_id uuid NOT NULL REFERENCES viajes(id) ON DELETE CASCADE,
    tipo_relacion varchar(32),
    relacion_id uuid,
    pagador_id uuid NOT NULL REFERENCES usuarios(id),
    importe numeric(12,2) NOT NULL,
    categoria varchar(64) NOT NULL,
    fecha date NOT NULL,
    descripcion text,
    liquidado boolean NOT NULL DEFAULT false,
    pagado_con_bote boolean NOT NULL DEFAULT false,
    creado_en timestamptz NOT NULL DEFAULT now(),
    actualizado_en timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT chk_gastos_tipo CHECK (tipo_relacion IS NULL OR tipo_relacion IN ('actividad','alojamiento','destino','otro')),
    CONSTRAINT chk_gastos_categoria CHECK (categoria IN ('alojamiento','comida','transporte','actividades','otros'))
);

-- Tabla: aportaciones_bote
-- Funcionalidad: Controla el dinero que cada participante aporta al bote común
CREATE TABLE aportaciones_bote (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    viaje_id uuid NOT NULL REFERENCES viajes(id) ON DELETE CASCADE,
    usuario_id uuid NOT NULL REFERENCES usuarios(id),
    importe numeric(12,2) NOT NULL,
    fecha date NOT NULL,
    descripcion text,
    creado_en timestamptz NOT NULL DEFAULT now(),
    actualizado_en timestamptz NOT NULL DEFAULT now()
);

-- Tabla: imagenes
-- Funcionalidad: Almacena las fotografías del viaje
CREATE TABLE imagenes (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    viaje_id uuid NOT NULL REFERENCES viajes(id) ON DELETE CASCADE,
    subido_por uuid REFERENCES usuarios(id),
    nombre_archivo varchar(512),
    url varchar(1024),
    miniatura_url varchar(1024),
    tamanyo_bytes integer,
    mime_type varchar(64),
    relacion_tipo varchar(32),
    relacion_id uuid,
    creado_en timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT chk_imagenes_relacion CHECK (
        relacion_tipo IS NULL OR relacion_tipo IN ('actividad','alojamiento','destino','viaje','general')
    )
);

-- Tabla: propuestas
-- Funcionalidad: Centraliza las propuestas que el admin consulta mediante votaciones (carácter consultivo)
CREATE TABLE propuestas (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    viaje_id uuid NOT NULL REFERENCES viajes(id) ON DELETE CASCADE,
    creado_por uuid NOT NULL REFERENCES usuarios(id),
    tipo varchar(64) NOT NULL,
    objetivo_id uuid,
    datos jsonb NOT NULL,
    estado varchar(32) NOT NULL DEFAULT 'pendiente',
    decision_admin varchar(32),
    creado_en timestamptz NOT NULL DEFAULT now(),
    expira_en timestamptz,
    resuelto_en timestamptz,
    CONSTRAINT chk_propuestas_estado CHECK (estado IN ('pendiente','aprobada','rechazada','expirada')),
    CONSTRAINT chk_propuestas_tipo CHECK (tipo IN ('destino','actividad','alojamiento','gasto','visibilidad','otro')),
    CONSTRAINT chk_propuestas_decision CHECK (decision_admin IS NULL OR decision_admin IN ('aprobar','rechazar'))
);

-- Tabla: votos
-- Funcionalidad: Registra el voto emitido por cada participante (carácter consultivo)
CREATE TABLE votos (
    propuesta_id uuid NOT NULL REFERENCES propuestas(id) ON DELETE CASCADE,
    usuario_id uuid NOT NULL REFERENCES usuarios(id),
    opcion varchar(16) NOT NULL,
    comentario text,
    creado_en timestamptz NOT NULL DEFAULT now(),
    PRIMARY KEY (propuesta_id, usuario_id),
    CONSTRAINT chk_votos_opcion CHECK (opcion IN ('aprobar','rechazar'))
);

-- Tabla: comentarios
-- Funcionalidad: Reúne las conversaciones y anotaciones sobre elementos del viaje
CREATE TABLE comentarios (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    usuario_id uuid NOT NULL REFERENCES usuarios(id),
    viaje_id uuid NOT NULL REFERENCES viajes(id) ON DELETE CASCADE,
    tipo_objetivo varchar(64) NOT NULL,
    objetivo_id uuid NOT NULL,
    cuerpo text NOT NULL,
    creado_en timestamptz NOT NULL DEFAULT now(),
    actualizado_en timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT chk_comentarios_tipo CHECK (tipo_objetivo IN ('propuesta','actividad','gasto','imagen','alojamiento','destino'))
);

-- Tabla: notificaciones
-- Funcionalidad: Gestiona los avisos internos que recibe cada usuario
CREATE TABLE notificaciones (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    usuario_id uuid NOT NULL REFERENCES usuarios(id),
    viaje_id uuid REFERENCES viajes(id) ON DELETE SET NULL,
    tipo varchar(128) NOT NULL,
    payload jsonb NOT NULL,
    leido_en timestamptz,
    creado_en timestamptz NOT NULL DEFAULT now()
);

-- Tabla: invitaciones
-- Funcionalidad: Gestiona las invitaciones enviadas por el admin para sumar participantes
CREATE TABLE invitaciones (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    viaje_id uuid NOT NULL REFERENCES viajes(id) ON DELETE CASCADE,
    email_invitado varchar(255),
    usuario_invitado_id uuid REFERENCES usuarios(id),
    invitado_por uuid NOT NULL REFERENCES usuarios(id),
    estado varchar(32) NOT NULL DEFAULT 'pendiente',
    enlace_invitacion varchar(1024),
    expira_en timestamptz,
    creado_en timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT chk_invitaciones_estado CHECK (estado IN ('pendiente','aceptada','rechazada','expirada'))
);