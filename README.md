# ServEasy

Sistema web de citas y órdenes de servicio para un negocio pequeño de servicio técnico a domicilio (electricidad, plomería y mecánica).

Flujo que cubre: **Cita → Orden de servicio → Materiales usados → Cobro → Reporte**.

Es de uso interno: lo usan el dueño del negocio (Admin) y sus técnicos. Los clientes no tienen cuenta; el negocio agenda la cita por ellos.

## Objetivo

Centralizar en una sola aplicación la agenda, las órdenes de servicio, el inventario y los cobros, y darle al dueño reportes de ingresos, servicios más pedidos, desempeño por técnico y clientes con pagos pendientes.

## Tecnologías

| Capa | Tecnología |
|---|---|
| Backend | Laravel 13, PHP 8.3 o superior |
| Base de datos | MySQL (migraciones y Eloquent) |
| Interfaz | Blade + Bootstrap 5.3 y Bootstrap Icons (por CDN) |
| Mapas | Leaflet + OpenStreetMap (por CDN) |
| PDF | barryvdh/laravel-dompdf |
| Excel | maatwebsite/excel 4.x |
| API REST | Nominatim (OpenStreetMap), sin llave ni cuenta |

No se necesita Node ni `npm install`: Bootstrap y Leaflet se cargan por CDN, así que se requiere internet para que se vean los estilos y los mapas.

## Requisitos

| Requisito | Notas |
|---|---|
| PHP 8.3 o superior | Con las extensiones `curl`, `mbstring`, `openssl`, `pdo_mysql`, `gd`, `zip` y `xml` |
| Composer 2 | Para instalar las dependencias |
| MySQL o MariaDB | XAMPP incluye ambos |
| Conexión a internet | Para `composer install`, Bootstrap, mapas y la API de direcciones |

### Preparar el entorno en Windows con XAMPP (si aún no lo tienes)

1. **Instalar XAMPP** con PHP 8.3 o superior y encender **MySQL** desde su panel de control. Apache no es necesario: la aplicación usa el servidor de `php artisan serve`.
2. **Activar extensiones de PHP.** En el panel de XAMPP, `Config` → `PHP (php.ini)`. Quitar el `;` del inicio de estas líneas si lo tienen y guardar:
   ```
   extension=curl
   extension=gd
   extension=mbstring
   extension=openssl
   extension=pdo_mysql
   extension=zip
   ```
3. **Agregar PHP al Path de Windows** para poder usar `php` en la terminal: Variables de entorno → `Path` → Nuevo → `C:\xampp\php`. Abrir una terminal nueva y comprobar con `php -v`.
4. **Instalar Composer** desde https://getcomposer.org (instalador de Windows). Comprobar con `composer --version`.

## Instalación paso a paso

1. **Obtener el código.** Descomprimir el `.zip` (o clonar el repositorio) y abrir una terminal en la carpeta del proyecto. Debe verse el archivo `artisan`.

2. **Instalar dependencias:**
   ```
   composer install
   ```
   Si marca una extensión faltante (por ejemplo `gd` o `zip`), activarla en `php.ini` y repetir el comando.

3. **Crear el archivo de entorno:**
   ```
   copy .env.example .env        (Windows)
   cp .env.example .env          (Linux / Mac)
   ```

4. **Generar la llave de la aplicación:**
   ```
   php artisan key:generate
   ```

5. **Crear la base de datos.** En phpMyAdmin (http://localhost/phpmyadmin) o en MySQL, crear una base vacía llamada `serveasy` con cotejamiento `utf8mb4_unicode_ci`.

6. **Revisar `.env`** (ver la sección siguiente). Con XAMPP por defecto no hace falta cambiar nada más.

7. **Crear las tablas y los datos de prueba:**
   ```
   php artisan migrate --seed
   ```

8. **Enlazar el almacenamiento de las fotos** (una sola vez):
   ```
   php artisan storage:link
   ```

9. **Iniciar la aplicación:**
   ```
   php artisan serve
   ```
   Dejar la terminal abierta y abrir http://localhost:8000. Iniciar sesión con un usuario de prueba (ver más abajo).

### Comprobar que todo funciona

Entrar como `admin` y revisar:

- **Inicio:** tarjetas de citas de hoy, ingresos del mes, por cobrar y órdenes pendientes.
- **Calendario:** citas en la semana actual (las del seeder se generan cerca de la fecha en que se ejecuta).
- **Inventario:** 15 artículos, 3 con stock bajo en rojo.
- **Reportes:** los botones PDF y Excel descargan un archivo.

### Volver a usar el sistema otro día

La instalación se hace una sola vez. Después: encender MySQL, ejecutar `php artisan serve` dentro de la carpeta del proyecto y abrir http://localhost:8000. Para apagarlo, `Ctrl + C` en la terminal.

## Variables de entorno (`.env`)

| Variable | Valor | Para qué sirve |
|---|---|---|
| `APP_LOCALE` | `es` | Fechas y mensajes en español |
| `APP_URL` | `http://localhost:8000` | Dirección de la aplicación |
| `DB_CONNECTION` | `mysql` | Tipo de base de datos |
| `DB_HOST` | `127.0.0.1` | Servidor de MySQL |
| `DB_PORT` | `3306` | Puerto de MySQL |
| `DB_DATABASE` | `serveasy` | Nombre de la base |
| `DB_USERNAME` | `root` | Usuario de MySQL (en XAMPP) |
| `DB_PASSWORD` | vacío | Contraseña de MySQL (en XAMPP va vacía) |
| `SESSION_DRIVER` | `database` | Las sesiones se guardan en la tabla `sessions` |
| `CACHE_STORE` | `database` | El caché se guarda en la tabla `cache` |

El sistema no usa llaves ni credenciales de servicios externos. Si MySQL usa otro puerto o contraseña, ajustar las variables `DB_*`.

## Migraciones, seeders y factories

```
php artisan migrate                 # crea las tablas
php artisan migrate:fresh --seed    # borra todo, recrea las tablas y carga los datos de prueba
php artisan db:seed                 # solo ejecuta los seeders
php artisan db:seed --class=MaterialSeeder   # un seeder en particular
```

Orden en que corre `DatabaseSeeder` (importa porque unos dependen de otros):

1. `AdminSeeder`: usuario administrador.
2. `TecnicoSeeder`: un técnico fijo y 10 aleatorios (con `TecnicoFactory` y `UsuarioFactory`).
3. `ClienteSeeder`: 20 clientes (con `ClienteFactory`).
4. `MaterialSeeder`: 15 artículos de inventario con datos fijos, 3 de ellos con stock bajo a propósito.
5. `CitaSeeder`: 15 citas (con `CitaFactory`); necesita técnicos y clientes ya creados.

Los seeders usan `updateOrCreate` donde corresponde, así que el administrador y el técnico fijo no se duplican si se vuelven a ejecutar.

## Usuarios de prueba

Son cuentas de desarrollo creadas por los seeders. Cámbialas si el sistema se llega a usar en serio.

| Rol | Usuario | Contraseña | Qué puede hacer |
|---|---|---|---|
| Admin | `admin` | `admin123` | Todo: dashboard, calendario, órdenes, cobros, técnicos, inventario y reportes |
| Técnico (con permiso de agendar) | `tecnico` | `tecnico123` | Ver sus citas, crear y editar citas, registrar el trabajo de sus órdenes |
| Técnicos aleatorios | generados por Faker | `123456` | Ven solo sus citas; el permiso de agendar varía |

## Estructura de carpetas

```
app/
  Exports/ReporteExport.php          Libro de Excel de los reportes
  Http/
    Controllers/                     Lógica de cada módulo
    Middleware/VerificarRol.php      Middleware 'rol' (admin / tecnico)
  Models/                            Modelos Eloquent
  Policies/CitaPolicy.php            Permisos sobre las citas
  Providers/AppServiceProvider.php   Gate 'gestionar-tecnicos'
bootstrap/app.php                    Registro del alias del middleware
database/
  factories/                         Datos falsos para pruebas
  migrations/                        Estructura de la base de datos
  seeders/                           Datos iniciales
resources/views/
  layouts/app.blade.php              Plantilla base (menú lateral)
  components/                        alerta, modal-confirmar, nav-item, stat-card
  auth/ citas/ clientes/ inventario/ ordenes/ reportes/ tecnicos/
  dashboard.blade.php
routes/web.php                       Todas las rutas
storage/app/public/ordenes/          Fotos de las órdenes (se muestran con storage:link)
```

## Módulos y funcionalidades

| Módulo | Controlador | Modelos | Qué hace |
|---|---|---|---|
| Acceso | `AuthController` | Usuario | Inicio y cierre de sesión, redirección según el rol |
| Dashboard | `DashboardController` | Cita, OrdenServicio, Pago | Citas de hoy, ingresos del mes, por cobrar y órdenes pendientes |
| Calendario y citas | `CitaController` | Cita, Cliente | Calendario semanal, modal de nueva/editar cita, alta de cliente al vuelo, aviso de empalme de horario, búsqueda de dirección con pin en mapa |
| Clientes | `ClienteController` | Cliente | Alta, edición y búsqueda por nombre o teléfono |
| Órdenes | `OrdenController` | OrdenServicio, OrdenFoto, MaterialUsado | Estados de la orden, datos del vehículo (solo mecánico), fotos antes y después, materiales usados con descuento y devolución de stock, mapa del servicio |
| Cobros | `PagoController` | Pago | Pagos parciales; el saldo se calcula, no se guarda |
| Técnicos | `TecnicoController` | Tecnico, Usuario | CRUD, desactivación en lugar de borrado, búsqueda, ordenamiento, restablecer contraseña |
| Inventario | `MaterialController` | Material | CRUD, filtros, stock bajo en rojo y entradas de stock |
| Reportes | `ReporteController` | Pago, Cita, OrdenServicio | Ingresos por periodo, servicios más pedidos, ingresos por técnico, clientes con saldo; exportación a PDF y Excel |

### Reglas de negocio importantes

- Los **materiales** descuentan stock al registrarse en una orden; las **herramientas** solo se registran.
- Al **cancelar** una orden se devuelve el stock, y una orden cancelada no se puede reactivar.
- Al usar un material se guarda su costo de ese momento (`costo_unitario_al_momento`), para que cambios de precio no alteren órdenes anteriores.
- **Total** = mano de obra + materiales. **Saldo** = total − pagos.
- **Por cobrar** = suma de los saldos de las órdenes en estado *Completada*. El dashboard y los reportes usan el mismo método (`OrdenServicio::conSaldoPendiente()`), por eso siempre coinciden.
- Un técnico no se borra, se desactiva (`activo = false`) para conservar su historial, y no puede iniciar sesión.

## Base de datos

| Tabla | Campos principales |
|---|---|
| `usuarios` | id, nombre, usuario, password, rol (admin / tecnico), activo |
| `tecnicos` | id, usuario_id, especialidad, telefono, correo, puede_agendar |
| `clientes` | id, nombre, telefono, direccion, notas |
| `citas` | id, cliente_id, tecnico_id, tipo_servicio, inicio, fin, direccion, latitud, longitud, estado |
| `ordenes_servicio` | id, cita_id, descripcion_trabajo, vehiculo_marca, vehiculo_modelo, vehiculo_anio, vehiculo_placas, mano_obra, total, estado_orden, fecha |
| `orden_fotos` | id, orden_id, tipo (antes / despues), ruta |
| `materiales` | id, nombre, categoria, tipo (material / herramienta), unidad, costo_unitario, stock, stock_minimo |
| `materiales_usados` | id, orden_id, material_id, cantidad, costo_unitario_al_momento |
| `pagos` | id, orden_id, monto, metodo, fecha |

Además, Laravel crea las tablas `sessions` y `cache` (sesiones y caché en base de datos), junto con las tablas de trabajos en cola que incluye por defecto.

### Relaciones entre modelos

| Relación | Tipo |
|---|---|
| Usuario – Tecnico | Un usuario tiene un técnico (`hasOne`) |
| Tecnico – Cita | Un técnico tiene muchas citas (`hasMany`) |
| Cliente – Cita | Un cliente tiene muchas citas (`hasMany`) |
| Cita – OrdenServicio | Una cita tiene una orden (`hasOne`) |
| OrdenServicio – Pago, MaterialUsado, OrdenFoto | Una orden tiene muchos de cada uno (`hasMany`) |
| Material – MaterialUsado | Un material aparece en muchos usos (`hasMany`) |

## Autenticación

- Guard `web` con driver de **sesión** y provider `eloquent` que apunta al modelo `App\Models\Usuario` (`config/auth.php`).
- `AuthController::login` valida los datos, llama a `Auth::attempt()` y, si las credenciales son correctas, rechaza a los usuarios con `activo = false`. Después regenera la sesión (`session()->regenerate()`) para evitar fijación de sesión.
- `logout` cierra la sesión del guard e invalida el token CSRF.
- La ruta de login tiene `throttle:5,1`: máximo 5 intentos por minuto, contra ataques de fuerza bruta.
- Las rutas del sistema están dentro de `Route::middleware('auth')`, y las de login dentro de `guest`.
- Las contraseñas se guardan con hash gracias al cast `hashed` del modelo `Usuario`.
- Todos los formularios llevan `@csrf`.

## Autorización

- **Middleware** `VerificarRol` (alias `rol` en `bootstrap/app.php`): `->middleware('rol:admin')` devuelve 403 si el usuario no tiene ese rol. Protege dashboard, reportes, inventario y cobros.
- **Gate** `gestionar-tecnicos` (en `AppServiceProvider`): solo el rol admin; se aplica en `TecnicoController`.
- **Policy** `CitaPolicy`:
  - `create`: admin, o técnico con `puede_agendar`.
  - `update`: admin, o el técnico dueño de la cita. Las órdenes, fotos y materiales reutilizan esta regla a través de su cita.
- **Directivas Blade** `@can('create', \App\Models\Cita::class)` y `@can('update', $cita)` muestran u ocultan botones del calendario.
- Un técnico solo ve sus citas y sus órdenes: el filtro se aplica en el controlador, no solo en la vista.

## Exportación de archivos

En **Reportes**, los botones **PDF** y **Excel** descargan los mismos datos que se ven en pantalla, con el mismo rango de fechas.

- PDF: `barryvdh/laravel-dompdf` con la vista `reportes/pdf.blade.php`.
- Excel: `maatwebsite/excel` con `App\Exports\ReporteExport` (una sola hoja con las 4 secciones).

## Consumo de API REST

El sistema consume **Nominatim** (https://nominatim.openstreetmap.org), la API de búsqueda de OpenStreetMap. No requiere llave ni cuenta.

- **Modal de cita:** el botón **Buscar** consulta la API desde el navegador (`fetch`) y muestra hasta 5 direcciones. Al elegir una, aparece un mapa con un pin que se puede arrastrar para ajustar el punto exacto. Las coordenadas se guardan en `citas.latitud` y `citas.longitud`. La dirección escrita por el usuario no se modifica.
- **Orden de servicio:** muestra el mapa con las coordenadas guardadas y el botón **Cómo llegar**. Si la cita no tiene coordenadas (por ejemplo, las del seeder), `OrdenController::ubicar()` consulta la API desde Laravel con `Http::get()` y guarda el resultado 30 días en caché. Si la API falla, simplemente no se muestra el mapa.
- Nominatim permite una consulta por segundo y prohíbe el autocompletado por cada tecla; por eso la búsqueda es con botón.

### Nota para Windows con XAMPP o Herd

La consulta que hace Laravel puede fallar con `cURL error 60` si PHP no tiene certificados. Solución:

1. Descargar https://curl.se/ca/cacert.pem y guardarlo en una carpeta fija.
2. Ejecutar `php --ini` para ver cuál `php.ini` se está usando.
3. Agregar al final de ese `php.ini`:
   ```
   curl.cainfo="RUTA\cacert.pem"
   openssl.cafile="RUTA\cacert.pem"
   ```
4. Reiniciar `php artisan serve` (y Apache, si aplica).

La búsqueda de direcciones del modal no depende de esto, porque la hace el navegador.

## Problemas comunes

| Síntoma | Causa y solución |
|---|---|
| El sitio no carga (`ERR_CONNECTION_REFUSED`) | `php artisan serve` no está corriendo; ejecutarlo y dejar la terminal abierta |
| `php` no se reconoce como comando | Falta agregar `C:\xampp\php` al Path de Windows |
| Error de conexión a la base | MySQL apagado, o `.env` con otro nombre de base |
| Error `Unknown column` o tabla no encontrada | Falta ejecutar `php artisan migrate --seed` |
| Las fotos no se ven | Falta `php artisan storage:link` |
| Sin estilos ni mapas | No hay internet (Bootstrap y Leaflet por CDN) |
| El Excel o PDF no se genera | Falta una extensión de PHP (`gd`, `zip`, `xml` o `mbstring`) |
| El mapa de una orden no aparece | La consulta de direcciones falló; ver la nota de certificados |
| Paginación con flechas enormes | Debe usarse `links('pagination::bootstrap-5')` |
| Quiero empezar de cero | `php artisan migrate:fresh --seed` (borra todos los datos y recarga los de prueba) |

## Autor

José Eduardo López Martínez 359645
Proyecto final de Aplicaciones Web Interactivas.
