# USM-CODER

Plataforma de exámenes de programación para cursos universitarios. Los
profesores crean pruebas con preguntas de programación, los estudiantes las
resuelven en un editor en el navegador y el código se corrige automáticamente
con [Judge0](https://judge0.com) contra tests unitarios. Las pruebas se pueden
rendir en **Safe Exam Browser (SEB)**.

Hecho con Laravel 12, Monaco, Pyodide y Judge0.

## Desarrollo local

Requisitos: PHP 8.2+ con Composer, Node.js 18+ y una instancia de Judge0.

```bash
composer install && npm install
cp .env.example .env              # configurar JUDGE_API_URL y JUDGE_API_KEY
php artisan key:generate
php artisan migrate
composer dev                      # servidor + cola + logs + Vite
```

Para probar la conexión con Judge0, abre `/test-judge0`.

## Despliegue (Docker)

Requisitos: Ubuntu 22.04 con Docker. El stack completo (Laravel, Nginx, Judge0,
PostgreSQL y Redis) está en `docker-compose.yml`.

**1. Preparar el servidor (una sola vez).** Judge0 necesita cgroup v1:

```bash
echo 'GRUB_CMDLINE_LINUX_DEFAULT="$GRUB_CMDLINE_LINUX_DEFAULT systemd.unified_cgroup_hierarchy=0"' \
  | sudo tee /etc/default/grub.d/99-judge0-cgroup-v1.cfg
sudo update-grub && sudo reboot
curl -fsSL https://get.docker.com | sudo sh
```

**2. Instalar.**

```bash
git clone https://github.com/Br1-Filippi/USM-CODER.git && cd USM-CODER
cp .env.example .env              # APP_URL y los tres secretos (openssl rand -hex 24)
docker compose up -d
```

Al arrancar, el contenedor crea la base de datos, genera `APP_KEY` y corre las
migraciones.

**3. Actualizar.**

```bash
git pull && docker compose up -d --build
```

Respalda `database/database.sqlite` y `.env`.

El modo interactivo de Python solo funciona con HTTPS.

### Problemas comunes

- **Entregas atascadas en "Processing":** el servidor volvió a cgroup v2.
  Revisa el paso 1.
- **La app no llega a Judge0:** no uses `php artisan config:cache`, porque deja
  vacías sus variables. Si ya lo corriste:
  `docker compose exec app php artisan config:clear`.
- **Falla el modo interactivo:** un proxy está agregando una cabecera
  `Cross-Origin-Embedder-Policy`. Solo debe enviarla Laravel.

## Tests

```bash
composer test
```

## Licencia

MIT.
