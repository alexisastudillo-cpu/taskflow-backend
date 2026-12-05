# TaskFlow Pro — Backend API REST (Entrega 2)

API RESTful desarrollada en **PHP 8.6 + Laravel** conectada a **PostgreSQL 16** para la gestión empresarial de proyectos, equipos y tareas con control de acceso basado en roles (`ADMIN`, `LEADER`, `MEMBER`) y auditoría de cambios.

## Arquitectura y Tecnologías
- **Framework:** Laravel (PHP 8.6)
- **Autenticación:** Laravel Sanctum (Tokens Bearer)
- **Base de Datos:** PostgreSQL 16 (`taskflow_db`)
- **Documentación OpenAPI / Swagger:** Dedoc Scramble (`/docs/api`)

## Modelo Relacional
- `users`: Usuarios del sistema con rol (`ADMIN`, `LEADER`, `MEMBER`).
- `projects`: Proyectos con líder asignado, fechas de inicio/fin y estado.
- `project_members`: Tabla pivote N:M con restricción única `(project_id, user_id)`.
- `tasks`: Tareas vinculadas a proyectos y responsables, con prioridad, estado y fecha límite.
- `task_histories`: Bitácora automática de transiciones de estado (`old_status` -> `new_status`).

## Instalación y Ejecución Local

1. Instalar dependencias:
   ```bash
   composer install