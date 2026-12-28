# Instalación en producción (Debian 13, Docker)

`docker-compose.yml` es para desarrollo. En un servidor se usa **`compose.prod.yml`**: FrankenPHP con HTTPS automático, PostgreSQL 17 sin puerto publicado y clave propia.

Requisitos: un dominio que apunte al servidor y los puertos 80 y 443 abiertos.

## 1. Docker

```bash
apt update && apt install -y docker.io docker-compose
```

## 2. Copiar el sistema (desde el equipo que tiene el repositorio)

```bash
git archive main cgp-laravel | ssh SERVIDOR 'mkdir -p /opt && tar -x -C /opt'
```

Los comandos siguientes van en el servidor, dentro de `/opt/cgp-laravel`.

## 3. Configurar

```bash
install -m 600 .env.prod.example .env
sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|; s|^DB_PASSWORD=.*|DB_PASSWORD=$(openssl rand -hex 24)|" .env
sed -i "s|cgp.example.com|SU_DOMINIO|g" .env
```

## 4. Levantar, crear las tablas y el administrador

```bash
docker compose -f compose.prod.yml up -d --build
docker compose -f compose.prod.yml exec app php artisan migrate --force
docker compose -f compose.prod.yml exec app php artisan cgp:admin
```

`cgp:admin` pregunta los datos y la clave. No use `--defecto` en un servidor público.

## 5. Copias diarias

```bash
echo '30 2 * * * root /opt/cgp-laravel/deploy/respaldo.sh' > /etc/cron.d/cgp-respaldo
```

Quedan en `/var/backups/cgp`. Para restaurar:

```bash
docker compose -f compose.prod.yml exec -T db pg_restore -U cgp -d cgp --clean --if-exists < base-FECHA.dump
docker compose -f compose.prod.yml exec -T app tar -C /app/storage -xz < archivos-FECHA.tar.gz
```

## Actualizar a una versión nueva

Repetir el paso 2 (no toca `.env` ni los datos) y luego:

```bash
docker compose -f compose.prod.yml up -d --build
docker compose -f compose.prod.yml exec app php artisan migrate --force
```

## Cambiar de dominio

Apuntar el dominio nuevo al servidor, poner su nombre en `SERVER_NAME` y `APP_URL` dentro de `.env` y ejecutar `docker compose -f compose.prod.yml up -d`. El certificado se pide solo y los datos se conservan.
