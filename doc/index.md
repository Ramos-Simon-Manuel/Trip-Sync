# Índice de la documentación — TripSync

Una guía rápida para localizar la documentación principal del proyecto. Los enlaces son relativos al directorio `doc/`.

---

## Documentos principales

-  [Requisitos](referencial/requisitos.md) — Requisitos funcionales y no funcionales del proyecto.
-  [Tecnologías usadas](referencial/tecnologias_usadas.md) — Resumen de las tecnologías, librerías y servicios empleados.
-  [Modelo de Entidades](referencial/entidades.md) — ERD, normalización y relaciones entre las tablas.
-  [Casos de uso](referencial/casos_uso.md) — Flujos de usuario y escenarios relevantes.

---

## Documentación técnica

-  [Índice técnico](tecnica/index-doc-tecnica.md) — Portal al resto de la documentación técnica (configuración, controladores, scripts, etc.).
  - Nota: `tecnica/index-doc-tecnica.md` actúa como índice del subdirectorio `doc/tecnica/`.

---

## Base de datos (carpeta `bbdd/`)
Archivos de referencia y utilidades para trabajar con la base de datos:

- `edr-inicial.sql` — Script SQL con la definición inicial del esquema (tablas y relaciones). Útil como punto de partida para migraciones o revisiones.
- `edr-tablas-trip_sync.drawio` — Diagrama visual (Draw.io) del modelo de tablas; abrir con Draw.io o exportar a PNG/SVG para documentación.
- `backup-seed_trip_sync.sql` — Script de datos de ejemplo (seed) para poblar la base con registros de prueba y facilitar pruebas locales.
- `backup-structura-trip_sync.sql` — Respaldo de la estructura actual de la base de datos sin datos, útil para restaurar el esquema en otro entorno.
---

### Mapa de navegación (flujo entre pantallas)

```mermaid
flowchart LR
%% Agrupación por áreas funcionales
subgraph PUBLIC[🌐 Público]
    HOME[🏠 Home/Portada]
    EXPLORAR[🔍 Explorar públicos]
    VER_PUBLICO[👁️ Viaje público]
end

subgraph AUTH[🔐 Autenticación]
    LOGIN[🚪 Login/Registro]
    PERFIL[👤 Mi perfil]
    PRIVACIDAD[🔒 Config. privacidad]
    EDITAR_PERFIL[✏️ Editar perfil]
end

subgraph DASHBOARD[📊 Dashboard]
    PANEL[🏠 Panel principal]
end

subgraph VIAJES[✈️ Gestión de Viajes]
    CREAR[➕ Crear viaje]
    LISTADO[📋 Mis viajes]
    RESUMEN[📄 Resumen viaje]
    EDITAR_VIAJE[✏️ Editar viaje]
    
    %% Subsecciones del viaje
    DESTINOS[🏖️ Destinos]
    ACTIVIDADES[🎯 Actividades]
    ALOJAMIENTOS[🏨 Alojamientos]
    ALBUM[📸 Álbum]
end

subgraph COLABORACION[👥 Colaboración]
    PARTICIPANTES[👥 Participantes]
    INVITAR[📧 Invitar]
    PROPUESTAS[💡 Propuestas]
    VOTAR[🗳️ Votar propuesta]
    RESPONDER_INV[📬 Responder invitación]
end

subgraph FINANZAS[💰 Finanzas]
    FINANZAS_HOME[💼 Resumen financiero]
    GASTOS[🧾 Gastos]
    PRESUPUESTO[💹 Presupuesto]
    BOTE[🏦 Bote común]
    LIQUIDACIONES[⚖️ Liquidaciones]
end

%% Flujo principal de navegación
HOME -->|Explorar| EXPLORAR
HOME -->|Login/Registro| LOGIN
LOGIN -->|Éxito| PANEL

%% Desde Dashboard
PANEL -->|Crear viaje| CREAR
PANEL -->|Mis viajes| LISTADO
PANEL -->|Explorar públicos| EXPLORAR
PANEL -->|Avatar/Perfil| PERFIL

%% Gestión de viajes
CREAR -->|Guardar| RESUMEN
LISTADO -->|Ver viaje| RESUMEN
EXPLORAR -->|Ver público| VER_PUBLICO

%% Desde resumen del viaje (hub central)
RESUMEN -->|Destinos| DESTINOS
RESUMEN -->|Actividades| ACTIVIDADES
RESUMEN -->|Alojamientos| ALOJAMIENTOS
RESUMEN -->|Álbum| ALBUM
RESUMEN -->|Participantes| PARTICIPANTES
RESUMEN -->|Propuestas| PROPUESTAS
RESUMEN -->|Finanzas| FINANZAS_HOME
RESUMEN -->|Editar| EDITAR_VIAJE

%% Colaboración
PARTICIPANTES -->|Invitar| INVITAR
PROPUESTAS -->|Votar| VOTAR
INVITAR -.->|Email externo| RESPONDER_INV
RESPONDER_INV -->|Aceptar| RESUMEN

%% Finanzas (submódulo)
FINANZAS_HOME -->|Gastos| GASTOS
FINANZAS_HOME -->|Presupuesto| PRESUPUESTO
FINANZAS_HOME -->|Bote| BOTE
FINANZAS_HOME -->|Liquidaciones| LIQUIDACIONES

%% Perfil y configuración
PERFIL -->|Editar| EDITAR_PERFIL
PERFIL -->|Privacidad| PRIVACIDAD

%% Vuelta al hub
DESTINOS -->|Volver| RESUMEN
ACTIVIDADES -->|Volver| RESUMEN
ALOJAMIENTOS -->|Volver| RESUMEN
ALBUM -->|Volver| RESUMEN
PARTICIPANTES -->|Volver| RESUMEN
PROPUESTAS -->|Volver| RESUMEN
FINANZAS_HOME -->|Volver| RESUMEN

%% Navegación transversal
LISTADO -.->|Breadcrumb| PANEL
RESUMEN -.->|Breadcrumb| LISTADO

%% Estilos
classDef publicStyle fill:#5f5e25
classDef authStyle fill:#8B4F40
classDef dashboardStyle fill:##c49645
classDef viajesStyle fill:#1d235e
classDef colaboracionStyle fill:#42702e
classDef finanzasStyle fill:#3A4F67

class HOME,EXPLORAR,VER_PUBLICO publicStyle
class LOGIN,PERFIL,PRIVACIDAD,EDITAR_PERFIL authStyle
class PANEL dashboardStyle
class CREAR,LISTADO,RESUMEN,EDITAR_VIAJE,DESTINOS,ACTIVIDADES,ALOJAMIENTOS,ALBUM viajesStyle
class PARTICIPANTES,INVITAR,PROPUESTAS,VOTAR,RESPONDER_INV colaboracionStyle
class FINANZAS_HOME,GASTOS,PRESUPUESTO,BOTE,LIQUIDACIONES finanzasStyle
```

---


