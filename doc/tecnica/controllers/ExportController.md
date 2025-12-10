# ExportController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `ExportController` permite a los usuarios exportar todos sus datos personales en formato JSON conforme al RGPD (Artículo 20: Portabilidad de datos).

**Namespace:** `App\Controller\RGPD`  
**Ruta base:** `/rgpd/export`  
**Archivo:** `src/Controller/RGPD/ExportController.php`  
**Dependencias:**
- `LoggerInterface`: Para logging.
- `EntityManagerInterface`: Para consultas.
- `ViajeRepository`, `GastoRepository`, `ActividadRepository`, `NotificacionRepository`, `InvitacionRepository`: Repositorios para recopilar datos.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta las dependencias necesarias.

**Parámetros:**
- `LoggerInterface $logger`
- `EntityManagerInterface $em`
- `ViajeRepository $viajeRepo`
- `GastoRepository $gastoRepo`
- `ActividadRepository $actividadRepo`
- `NotificacionRepository $notificacionRepo`
- `InvitacionRepository $invitacionRepo`

---

### exportar()

**Ruta:** `/rgpd/export/`  
**Método HTTP:** GET  
**Nombre de ruta:** `rgpd_exportar`

**Descripción:** Exporta todos los datos personales del usuario en JSON.

**Lógica:**
- Recopila información personal.
- Obtiene viajes donde participa.
- Recopila gastos pagados, actividades creadas, notificaciones, invitaciones.
- Genera JSON con datos estructurados.
- Retorna archivo de descarga con headers apropiados.
- Registra exportación en logs.

**Datos exportados:**
- Información personal (ID, nombre, email, etc.)
- Viajes (con rol del usuario)
- Gastos realizados
- Actividades creadas
- Notificaciones
- Invitaciones enviadas/recibidas

**Respuesta:** Archivo JSON descargable.

---

