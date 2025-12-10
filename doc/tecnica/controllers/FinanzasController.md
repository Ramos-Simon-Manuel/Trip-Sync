# FinanzasController - Documentación Técnica

### Ir a: [Índice General](../index-doc-tecnica.md)

## Descripción General

El `FinanzasController` gestiona todas las funcionalidades financieras de los viajes en TripSync, incluyendo presupuesto, gastos, bote común, aportaciones y liquidaciones entre participantes.

**Namespace:** `App\Controller\Finanzas`  
**Ruta base:** `/finanzas`  
**Archivo:** `src/Controller/Finanzas/FinanzasController.php`  
**Dependencias:**
- `EntityManagerInterface`: Para persistencia de datos.
- `ViajeRepository`, `ParticipanteRepository`, `UsuarioRepository`, `GastoRepository`, `AportacionBoteRepository`, `ActividadRepository`, `AlojamientoRepository`: Repositorios para acceder a datos.
- `PermisosViajeService`: Para verificar permisos de acceso.
- `LoggerInterface`: Para logging.

## Métodos del Controlador

### __construct()

**Descripción:** Constructor que inyecta todas las dependencias necesarias.

**Parámetros:**
- `EntityManagerInterface $entityManager`
- `ViajeRepository $viajeRepository`
- `ParticipanteRepository $participanteRepository`
- `UsuarioRepository $usuarioRepository`
- `LoggerInterface $logger`
- `GastoRepository $gastoRepository`
- `AportacionBoteRepository $aportacionBoteRepository`
- `ActividadRepository $actividadRepository`
- `AlojamientoRepository $alojamientoRepository`
- `PermisosViajeService $permisosViajeService`

---

### index()

**Ruta:** `/finanzas/{id}`  
**Método HTTP:** GET  
**Nombre de ruta:** `finanzas_index`  
**Requisitos:** ROLE_USER

**Descripción:** Vista principal de finanzas del viaje, mostrando resumen general.

**Parámetros:**
- `string $id`: ID del viaje.

**Lógica:**
- Verifica permisos del usuario.
- Calcula totales de gastos, bote, gastos por categoría/usuario.
- Calcula presupuesto estimado basado en actividades y alojamientos.
- Calcula balances por usuario.
- Renderiza `finanzas/index.html.twig`.

**Respuesta:** Página principal de finanzas.

---

### presupuesto()

**Ruta:** `/finanzas/{id}/presupuesto`  
**Método HTTP:** GET  
**Nombre de ruta:** `finanzas_presupuesto`  
**Requisitos:** ROLE_USER

**Descripción:** Gestión del presupuesto del viaje.

**Parámetros:**
- `string $id`: ID del viaje.

**Lógica:**
- Calcula presupuesto por persona basado en actividades y alojamientos.
- Renderiza `finanzas/presupuesto.html.twig`.

**Respuesta:** Página de presupuesto.

---

### cartera()

**Ruta:** `/finanzas/{id}/cartera`  
**Método HTTP:** GET  
**Nombre de ruta:** `finanzas_cartera`  
**Requisitos:** ROLE_USER

**Descripción:** Vista de la cartera de gastos del viaje.

**Parámetros:**
- `string $id`: ID del viaje.

**Lógica:**
- Obtiene gastos, calcula totales y estadísticas.
- Calcula balances por usuario incluyendo bote y gastos compartidos.
- Crea formulario para nuevo gasto.
- Renderiza `finanzas/gastos/gastos.html.twig`.

**Respuesta:** Página de cartera de gastos.

---

### crearGasto()

**Ruta:** `/finanzas/{id}/gastos/crear`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `finanzas_gastos_crear`  
**Requisitos:** ROLE_USER

**Descripción:** Crear un nuevo gasto para el viaje.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Crea y maneja formulario `GastoForm`.
- Valida y persiste el gasto.
- Redirige a cartera.

**Respuesta:** Formulario o redirección.

---

### editarGasto()

**Ruta:** `/finanzas/{id}/gastos/{gastoId}/editar`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `finanzas_gastos_editar`  
**Requisitos:** ROLE_USER

**Descripción:** Editar un gasto existente.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $gastoId`: ID del gasto.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Encuentra y edita el gasto.
- Maneja formulario.
- Actualiza y redirige.

**Respuesta:** Formulario o redirección.

---

### eliminarGasto()

**Ruta:** `/finanzas/{id}/gastos/{gastoId}/eliminar`  
**Método HTTP:** POST  
**Nombre de ruta:** `finanzas_gastos_eliminar`  
**Requisitos:** ROLE_USER

**Descripción:** Eliminar un gasto existente.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $gastoId`: ID del gasto.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Verifica CSRF y elimina el gasto.
- Redirige a cartera.

**Respuesta:** Redirección.

---

### boteComun()

**Ruta:** `/finanzas/{id}/bote`  
**Método HTTP:** GET  
**Nombre de ruta:** `finanzas_bote`  
**Requisitos:** ROLE_USER

**Descripción:** Vista del bote común del viaje.

**Parámetros:**
- `string $id`: ID del viaje.

**Lógica:**
- Obtiene aportaciones y calcula totales.
- Calcula bote disponible restando gastos pagados con bote.
- Renderiza vista del bote.

**Respuesta:** Página del bote común.

---

### nuevaAportacion()

**Ruta:** `/finanzas/{id}/bote/nueva`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `finanzas_bote_nueva`  
**Requisitos:** ROLE_USER

**Descripción:** Crear una nueva aportación al bote.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Maneja formulario de aportación.
- Persiste la aportación.

**Respuesta:** Formulario o redirección.

---

### editarAportacion()

**Ruta:** `/finanzas/{id}/bote/{aportacionId}/editar`  
**Método HTTP:** GET, POST  
**Nombre de ruta:** `finanzas_bote_editar`  
**Requisitos:** ROLE_USER

**Descripción:** Editar una aportación existente.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $aportacionId`: ID de la aportación.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Edita y actualiza la aportación.

**Respuesta:** Formulario o redirección.

---

### eliminarAportacion()

**Ruta:** `/finanzas/{id}/bote/{aportacionId}/eliminar`  
**Método HTTP:** POST  
**Nombre de ruta:** `finanzas_bote_eliminar`  
**Requisitos:** ROLE_USER

**Descripción:** Eliminar una aportación.

**Parámetros:**
- `string $id`: ID del viaje.
- `string $aportacionId`: ID de la aportación.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Elimina la aportación tras verificar CSRF.

**Respuesta:** Redirección.

---

### aportarBote()

**Ruta:** `/finanzas/{id}/bote/aportar`  
**Método HTTP:** POST  
**Nombre de ruta:** `finanzas_bote_aportar`  
**Requisitos:** ROLE_USER

**Descripción:** Registrar una nueva aportación al bote común.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Valida cantidad y concepto.
- Crea y persiste la aportación.

**Respuesta:** Redirección.

---

### liquidaciones()

**Ruta:** `/finanzas/{id}/liquidaciones`  
**Método HTTP:** GET  
**Nombre de ruta:** `finanzas_liquidaciones`  
**Requisitos:** ROLE_USER

**Descripción:** Liquidaciones financieras entre participantes, considerando bote común.

**Parámetros:**
- `string $id`: ID del viaje.
- `Request $request`: Solicitud HTTP.

**Lógica:**
- Calcula balances, costes por persona, liquidaciones.
- Usa algoritmo para equilibrar con bote.
- Calcula aportaciones sugeridas.
- Renderiza `finanzas/liquidaciones.html.twig`.

**Respuesta:** Página de liquidaciones.

---

### calcularLiquidacionesSimple() (privado)

**Descripción:** Algoritmo para calcular liquidaciones considerando el bote común.

**Parámetros:**
- `array $balances`: Balances de participantes.
- `float $saldoBote`: Saldo disponible del bote.

**Lógica:**
- Usa bote para reducir balances positivos.
- Distribuye resto del bote equitativamente.
- Calcula transacciones entre participantes.

**Retorna:** Array de liquidaciones.

---

