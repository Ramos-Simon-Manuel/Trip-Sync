# TripSync

**Proyecto Final - Desarrollo de Aplicaciones Web (DAW)**

TripSync es una aplicación web diseñada para la planificación colaborativa de viajes en grupo. Permite a los usuarios organizar destinos, actividades, presupuestos, gestionar gastos compartidos y crear un álbum fotográfico de cada experiencia. El proyecto implementa un sistema de roles (admin/participantes), votaciones consultivas, y control granular de privacidad individual.

## 🚀 Características principales

- **Gestión colaborativa de viajes** con roles diferenciados
- **Sistema financiero automático** para gastos compartidos y liquidaciones
- **Álbum contextualizado** con asociación de imágenes a destinos/actividades
- **Sistema de propuestas y votaciones** consultivas
- **Control de privacidad individual** y anonimización
- **Cumplimiento RGPD** completo

## 📋 Requisitos del sistema

- **PHP 8.1+**
- **Composer**
- **PostgreSQL 13+**
- **Servidor web** (Apache/Nginx) o usar el servidor integrado de Symfony

## ⚙️ Instalación y configuración

### 1. Clonar el repositorio
```bash
git clone https://github.com/Ramos-Simon-Manuel/Trip-Sync.git
cd TripSync
```

### 2. Instalar dependencias
```bash
composer install
```

### 3. Configurar base de datos
Crea un archivo `.env.local` en la raíz del proyecto con la configuración de tu base de datos:

```env
# .env.local
DATABASE_URL="postgresql://usuario:contraseña@localhost:5432/trip_sync?serverVersion=13&charset=utf8"

# Opcional: Activar modo desarrollo para contraseñas (solo para pruebas)
DEV_VALIDACION_PASSWORD=true
```

### 4. Crear la base de datos y ejecutar migraciones
```bash
php bin/console doctrine:database:create
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### 5. Poblar la base de datos (opcional)
En la carpeta `doc/bbdd/` encontrarás archivos SQL para poblar la base de datos con datos de prueba:

```bash
# Importar estructura y datos de ejemplo
psql -U usuario -d trip_sync -f doc/bbdd/backup-seed_trip_sync-v.1.sql
```

### 6. Iniciar el servidor de desarrollo
```bash
symfony server:start
```

La aplicación estará disponible en `http://localhost:8000/home`

## 📚 Documentación

La documentación completa del proyecto se encuentra en la carpeta `doc/`:

- **`doc/referencial/`**: Requisitos funcionales, tecnologías usadas y casos de uso
- **`doc/bbdd/`**: Scripts SQL para estructura y datos de prueba
- **`doc/tecnica/`**: Documentación técnica de controladores, servicios y templates

### Archivos destacados:
- [`doc/referencial/requisitos.md`](doc/referencial/requisitos.md): Requisitos funcionales y no funcionales completos
- [`doc/referencial/tecnologias_usadas.md`](doc/referencial/tecnologias_usadas.md): Stack tecnológico utilizado


## 🧪 Datos de prueba

Para facilitar las pruebas, puedes usar los archivos SQL en `doc/bbdd/`:
- `backup-structura-trip_sync-v.1.sql`: Solo estructura de tablas
- `backup-seed_trip_sync-v.1.sql`: Estructura + datos de ejemplo

## 🏗️ Arquitectura

TripSync implementa una arquitectura MVC con Symfony, estructurada en capas:
- **Presentación**: Twig Templates + JavaScript + Bootstrap 5
- **Controladores**: Controladores especializados por funcionalidad
- **Servicios**: Lógica de negocio (PermisosService, PrivacidadService, etc.)
- **Datos**: Entidades Doctrine + PostgreSQL

## 📄 Licencia

Proyecto académico desarrollado como Trabajo de Fin de Ciclo (TFC) del Grado Superior en Desarrollo de Aplicaciones Web.

---
