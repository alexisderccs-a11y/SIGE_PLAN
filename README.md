# SIGEPLAN — Sistema de Gestión de Planificaciones Académicas

Resumen
-------
SIGEPLAN es una aplicación PHP light para la gestión de planificaciones académicas. Permite a los docentes crear y enviar sus planificaciones, y al personal administrativo (admins/gestores) revisar, aprobar o rechazar dichas planificaciones.

Objetivos principales
- Permitir a docentes crear planificaciones académicas asociadas a materias, horas y aulas.
- Permitir a administradores revisar, aprobar o rechazar planificaciones.
- Mantener un historial simple por planificación y mostrar notificaciones al docente sobre decisiones.

Estructura del proyecto (resumen)
- `vista/` — vistas públicas (paneles, formularios, tablas). Importantes:
  - `vista/planificaciones.php` — lista principal con filtros (Todas / Pendientes / Aprobadas / Rechazadas).
  - `vista/crear_planificacion.php` — formulario de creación para docentes y administradores.
  - `vista/editar_planificacion.php` — formulario de edición (acceso restringido según rol).
  - `vista/inicio_pa.php` — dashboard administrativo.
  - `vista/inicio_profesor.php` — dashboard específico para docentes (muestra sólo sus planificaciones y actividad reciente).
  - `vista/componentes/header.php` — header común con navegación y logo.

- `procesamiento/` — lógica del servidor (acciones, autenticación y acceso a DB).
  - `login_action.php` — login y creación de usuario de prueba (ver "Usuarios de prueba").
  - `crear_planificacion_action.php`, `editar_planificacion_action.php`, `planificacion_actions.php` — controladores para crear/editar/aprobar/rechazar/borrar.
  - `planificacion_service.php` — helpers para obtener datos maestros y listar planificaciones.
  - `db_pdo.php` — conexión PDO (configurar según tu entorno).

Base de datos
--------------
La aplicación usa una base de datos relacional (el proyecto incluye consultas PDO). Tablas relevantes:
- `planificaciones` (periodo, uc_id, docente_id, pnf_id, sede_id, semana_id, cant_estudiantes, aprobado)
- `horarios_planificados` (planificacion_id, dia, hora_id, aula_id)
- `docente` (id, nombre, apellido)
- `unidad_curricular`, `pnf`, `sedes`, `aulas`, `horario_academico`, `semana_clase` (tablas maestras)

Usuarios y roles
-----------------
- `admin` / gestor: puede ver todas las planificaciones, aprobar/rechazar/borrar y editar.
- `profesor`: puede crear planificaciones, ver sólo las planificaciones que le pertenecen, y editar sólo las suyas.

Usuarios de prueba
------------------
- Profesor de prueba (creado en el login de desarrollo):
  - Usuario: `maria1012`
  - Contraseña: `678910`
  - Al iniciar sesión, se asegura que exista la entrada de `Maria Rodriguez` en la tabla `docente` y se guarda `$_SESSION['docente_id']`.

- Admin real: usa las credenciales almacenadas en la tabla `usuarios` de la base de datos (si existe una cuenta admin). El login también soporta migración de claves planas a hash.

Flujo de trabajo (resumen)
-------------------------
1. Profesor inicia sesión -> redirigido a `inicio_profesor.php`.
2. Crea una planificación desde `crear_planificacion.php` (si es profesor, su `docente_id` se adjunta automáticamente).
3. La planificación queda con estado `0` (Pendiente).
4. Un admin revisa la lista en `planificaciones.php` y puede `Aprobar` (aprobado=1) o `Rechazar` (aprobado=2).
5. El profesor ve en su dashboard la notificación de la última decisión y las actividades recientes.

Seguridad y validaciones
------------------------
- Las acciones sensibles (`approve`, `reject`, `delete`) sólo pueden ejecutarlas administradores (ver `planificacion_actions.php`).
- Para evitar manipulación, cuando un usuario tiene rol `profesor` la acción de crear planificaciones fuerza el `docente_id` desde `$_SESSION['docente_id']`.
- Las rutas usan sesiones seguras iniciadas por `procesamiento/session_manager.php`.

Assets y rutas
---------------
- Logo: `vista/assets/unexca_logo_blanco.png` (el header referencia la ruta absoluta `/hello/vista/assets/unexca_logo_blanco.png`). Si tu proyecto corre en otra carpeta, actualiza el `src` en `vista/componentes/header.php`.
- CSS principal: `vista/estilos/styles_panel.css`.

Cómo ejecutar localmente (Laragon / XAMPP / WAMP)
------------------------------------------------
1. Copia la carpeta del proyecto a tu `www` o `htdocs` (ej. `C:\laragon\www\hello`).
2. Asegúrate que el servidor web apunta a la carpeta `hello` y que PHP y MySQL están activos.
3. Importa el SQL si tienes un volcado (`backup_incripcion_2025_proyV2_db.sql`) o crea las tablas necesarias según el esquema.
4. Ajusta la conexión en `procesamiento/db_pdo.php` con tus credenciales.
5. Accede a `http://localhost/hello/vista/login.php`.

