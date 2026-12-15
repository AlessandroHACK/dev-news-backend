# WP Dev News — Backend headless

Backend de **Dev News**, un sitio de noticias de tecnología. WordPress se usa solo como CMS headless: el contenido se gestiona desde `/wp-admin` y se sirve por la REST API a un frontend en **Next.js**, que es quien renderiza el sitio.

Todo el entorno corre en Docker (WordPress + MariaDB + phpMyAdmin).

## Stack

| Servicio    | Imagen                    | Puerto por defecto |
| ----------- | ------------------------- | ------------------ |
| WordPress   | `wordpress:php8.3-apache` | `8080`             |
| Base de datos | `mariadb:11`            | interno            |
| phpMyAdmin  | `phpmyadmin:latest`       | `8081`             |

## Estructura

```
wp-dev-news/
├── docker-compose.yml
├── .env.example
└── wp-content/
    ├── plugins/
    │   ├── dev-news-core/          # Plugin propio: lógica headless
    │   ├── advanced-custom-fields/
    │   └── disable-gutenberg/
    └── themes/
        └── dev-news-headless/      # Tema mínimo que redirige al frontend
```

Solo `themes`, `plugins` y `uploads` se montan desde el repositorio. El núcleo de WordPress vive en un volumen de Docker y no se versiona.

## Puesta en marcha

Requisitos: Docker y Docker Compose.

1. Clona el repositorio y crea tu archivo de entorno:

   ```bash
   cp .env.example .env
   ```

2. Cambia las contraseñas en `.env`:

   ```env
   DB_NAME=wordpress
   DB_USER=wordpress
   DB_PASSWORD=change_me
   DB_ROOT_PASSWORD=change_me_root

   WP_PORT=8080
   PMA_PORT=8081
   WP_DEBUG=1
   ```

3. Levanta los contenedores:

   ```bash
   docker compose up -d
   ```

4. Abre http://localhost:8080/wp-admin y completa la instalación de WordPress.

5. En el panel:
   - **Apariencia → Temas:** activa **Dev News Headless**.
   - **Plugins:** activa **Dev News Core** (al activarlo crea las categorías del sitio), **Advanced Custom Fields** y **Disable Gutenberg**.
   - **Ajustes → Enlaces permanentes:** elige cualquier opción distinta de "Simple" para que `/wp-json` funcione con URLs limpias.

phpMyAdmin queda disponible en http://localhost:8081.

### Comandos útiles

```bash
docker compose logs -f wordpress   # ver logs de WordPress
docker compose down                # detener los contenedores
docker compose down -v             # detener y borrar la base de datos y el núcleo de WP
```

## Tema `dev-news-headless`

WordPress no renderiza ninguna página pública. Cualquier visita al frontend de WordPress se redirige (302) a la misma ruta en Next.js. `/wp-admin` y `/wp-json` siguen funcionando con normalidad.

La URL del frontend se define con la constante `HEADLESS_FRONTEND_URL` (por defecto `http://localhost:3000`). Para cambiarla, defínela en `wp-config.php`:

```php
define( 'HEADLESS_FRONTEND_URL', 'https://mi-frontend.com' );
```

En producción conviene cambiar la redirección a 301 en `themes/dev-news-headless/index.php`.

## Plugin `dev-news-core`

Contiene la lógica headless del sitio.

### Categorías fijas

Al activar el plugin se crean estas categorías si no existen:

| Slug           | Nombre         |
| -------------- | -------------- |
| `desarrollo`   | Desarrollo     |
| `ia`           | IA             |
| `industria`    | Industria      |
| `cloud-devops` | Cloud & DevOps |

### Campos extra en la REST API

`GET /wp-json/wp/v2/posts` incluye dos campos adicionales, para que el frontend no necesite `_embed` ni peticiones extra:

```json
{
  "featured_image": {
    "alt": "Texto alternativo",
    "sizes": {
      "thumbnail": { "url": "...", "width": 150, "height": 150 },
      "medium":    { "url": "...", "width": 300, "height": 200 },
      "large":     { "url": "...", "width": 1024, "height": 683 },
      "full":      { "url": "...", "width": 1920, "height": 1280 }
    }
  },
  "category": {
    "id": 3,
    "name": "Cloud & DevOps",
    "slug": "cloud-devops"
  }
}
```

- `featured_image` es `null` si el post no tiene imagen destacada. Solo aparecen los tamaños que existen.
- `category` es la primera categoría del post (la que usa Next para armar la URL `/categoria/post`), o `null` si no tiene.

### Filtrar posts por slug de categoría

```
GET /wp-json/wp/v2/posts?category_slug=ia
```

Evita tener que buscar primero el ID de la categoría.

## Endpoints de ejemplo

```bash
# Últimos posts
curl "http://localhost:8080/wp-json/wp/v2/posts"

# Posts de una categoría
curl "http://localhost:8080/wp-json/wp/v2/posts?category_slug=desarrollo"

# Un post por slug
curl "http://localhost:8080/wp-json/wp/v2/posts?slug=mi-post"

# Categorías
curl "http://localhost:8080/wp-json/wp/v2/categories"
```

## Frontend

El frontend en Next.js está en un repositorio aparte y consume esta API en `http://localhost:8080/wp-json`.
