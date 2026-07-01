# Suplos – Módulo de Licitaciones

Prueba Técnica · Desarrollador FullStack Junior

**Stack:** PHP 7+ · Eloquent ORM standalone · Vue.js 2.6 · Axios · Bootstrap 5.2 · MySQL/MariaDB

---

## Estructura del Proyecto

```
suplos-mvc/
├── api/                        # Backend – API REST con patrón MVC
│   ├── bd/
│   │   └── script.sql          # Script de base de datos con los 49.022 registros UNSPSC incluidos
│   ├── public/
│   │   └── uploads/            # Aquí se guardan los archivos PDF/ZIP subidos
│   ├── src/
│   │   ├── Config/
│   │   │   └── Database.php    # Configuración de la conexión con Eloquent
│   │   ├── Controllers/
│   │   │   ├── OfertaController.php
│   │   │   └── ActividadController.php
│   │   ├── Models/
│   │   │   ├── Oferta.php
│   │   │   ├── Actividad.php
│   │   │   └── OfertaDocumento.php
│   │   └── Views/
│   │       └── JsonView.php    # Vista técnica que formatea todas las respuestas JSON
│   ├── .htaccess
│   ├── composer.json
│   └── index.php               # Front Controller y enrutador
│
└── frontend/                   # Frontend desacoplado
    ├── css/
    │   └── styles.css
    ├── js/
    │   ├── config.js           # URL base de la API (cambiar si es necesario)
    │   ├── listado.js
    │   ├── crear.js
    │   ├── editar.js
    │   └── detalle.js
    ├── index.html              # Listado de ofertas
    ├── crear.html              # Formulario de creación
    ├── editar.html             # Formulario de edición con carga de documentos
    └── detalle.html            # Vista de detalle con pestañas
```

---

## Requisitos

- PHP 7.4 o superior
- MySQL 5.7+ o MariaDB 10.3+
- Composer instalado
- XAMPP o Laragon con MySQL activo

---

## Pasos para ejecutar el proyecto

### 1. Crear la base de datos

1. Abrir **phpMyAdmin** en `http://localhost/phpmyadmin`
2. Crear una base de datos llamada: `suplos_licitaciones`
3. Seleccionarla, ir a **Importar** y subir el archivo `api/bd/script.sql`

El script crea las 3 tablas y carga automáticamente los 49.022 registros de la maestra UNSPSC de bienes y servicios de Naciones Unidas.

> **Credenciales:** El proyecto viene configurado para XAMPP con usuario `root` y contraseña vacía. Si su configuración es diferente, editar `api/src/Config/Database.php`.

---

### 2. Instalar dependencias del backend

```bash
cd api
composer install --ignore-platform-req=ext-gd
```

Esto instala:
- `illuminate/database` — Eloquent ORM standalone
- `phpoffice/phpspreadsheet` — Para generar el reporte Excel

---

### 3. Levantar el servidor PHP

```bash
cd api
php -S localhost:8000
```

Para verificar que funciona, abrir en el navegador: `http://localhost:8000/oferta/index`
Debe responder con un JSON.

---

### 4. Abrir el frontend

**Opción A:** Doble clic en `frontend/index.html` para abrirlo directo en el navegador.

**Opción B:** Levantar un servidor local en otra terminal:

```bash
cd frontend
php -S localhost:3000
```

Luego abrir: `http://localhost:3000`

---

## Endpoints disponibles

| Método | Ruta                | Descripción                                  |
|--------|---------------------|----------------------------------------------|
| GET    | `/oferta/index`     | Listado paginado con filtros                 |
| POST   | `/oferta/store`     | Crear nueva oferta                           |
| GET    | `/oferta/show/{id}` | Detalle de oferta con documentos             |
| POST   | `/oferta/update`    | Editar oferta y cargar documentos            |
| GET    | `/oferta/excel`     | Exportar listado a Excel desde el backend    |
| GET    | `/actividad/index`  | Listado de actividades UNSPSC para el select |

---

## Notas

- La carpeta `vendor/` no se incluye en el repositorio. Ejecutar `composer install` antes de correr el proyecto.
- La carpeta `api/public/uploads/` se crea automáticamente cuando se sube el primer documento.

-Decidi usar vue como libreria con archivo cdn co como modulo ya que el El PDF dice explícitamente:

"Sin frameworks ni CMS" y "Frontend construido únicamente con: Vue.js 2.6+, Axios, Bootstrap 5.2+, Html/css3"

Si usas SFC(vue con mudulo para spa) necesitos obligatoriamente:

Node.js + npm
Vue CLI o Vite para compilar los .vue
Un proceso de build (npm run build) osea framework

Eso técnicamente es usar un toolchain/framework de frontend, y el evaluador tendría que instalar Node, correr npm install, npm run build, etc. — pasos extra que la prueba no menciona.
Con CDN en cambio:

El evaluador solo abre el HTML en el navegador
Cero dependencias de Node
Cumple exactamente lo que pide: Vue 2.6 + Axios + Bootstrap + HTML/CSS3
Es más fácil de revisar el código directamente


- Para mejorar al seguridad en bases de datos especificamente en constraseñas más adelante(en producción), se podría instalar un paquete pequeño como vlucas/phpdotenv mediante Composer. Eso permitiría crear un archivo .env en la raíz (que no se sube a GitHub) y cambiar tu código a algo más seguro como:
'password' => $_ENV['DB_PASSWORD']

- Dado que PHP nativo no procesa archivos adjuntos fácilmente usando el método PUT o PATCH, mapearlo a través de un POST el UPDATE usando $_POST y $_FILES es la solución más limpia y compatible para editar con adjuntos.


