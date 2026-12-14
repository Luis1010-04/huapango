# Makefile del monorepo huapango.
# Requiere: GNU Make, Docker con Compose v2 y un shell POSIX (WSL/Linux; también Git Bash).
# Uso: make help            Perfil: make <objetivo> PROFILE=dev|evento (por defecto, COMPOSE_PROFILES de .env)

.DEFAULT_GOAL := help
SHELL := /bin/sh

# Git Bash (Windows) reescribe rutas tipo /var/... al invocar docker.exe; esto lo evita. Sin efecto en Linux/WSL.
export MSYS_NO_PATHCONV := 1

# Lee COMPOSE_PROFILES, HTTP_PORT, DB_DATABASE... de .env si existe.
-include .env

PROFILE ?= $(if $(COMPOSE_PROFILES),$(COMPOSE_PROFILES),dev)

ifeq ($(PROFILE),dev)
APP_SERVICE := app
else ifeq ($(PROFILE),evento)
APP_SERVICE := app-evento
else
$(error PROFILE / COMPOSE_PROFILES debe ser "dev" o "evento" (valor actual: "$(PROFILE)"))
endif

DC         := COMPOSE_PROFILES=$(PROFILE) docker compose
DC_ALL     := docker compose --profile dev --profile evento
EXEC       := $(DC) exec -T $(APP_SERVICE)
EXEC_IT    := $(DC) exec $(APP_SERVICE)
ARTISAN    := $(EXEC) php artisan
BACKUP_DIR := backups

# Falla con mensaje claro si falta un binario de desarrollo en vendor/bin (volumen api-vendor del contenedor).
define require_bin
@$(EXEC) test -f vendor/bin/$(1) || { echo "ERROR: falta $(1) en vendor/bin. Ejecuta: make vendor"; exit 1; }
endef

.PHONY: help setup up down restart build ps logs shell tinker psql migrate seed fresh desbloquear test lint \
	    lint-fix analyse docs ci backup restore clean \
	    _docker _env _deps _dev _running _db_running _restore_file

## ---------------------------------------------------------------------------
## Ayuda
## ---------------------------------------------------------------------------

help: ## Muestra esta ayuda (objetivos y perfil activo)
	@echo "Uso: make <objetivo> [PROFILE=dev|evento]   Perfil actual: $(PROFILE)"
	@echo
	@awk 'BEGIN {FS = ":.*## "} /^[a-z][a-zA-Z_-]*:.*## / {printf "  %-10s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

## ---------------------------------------------------------------------------
## Ciclo de vida
## ---------------------------------------------------------------------------

setup: _docker ## Primera instalación: .env, imágenes, dependencias, APP_KEY, migraciones y docs
	@set -e; \
	if [ ! -f .env ]; then \
	    cp .env.example .env; \
	    pass=$$(od -An -N24 -tx1 /dev/urandom | tr -d ' \n'); \
	    sed -i "s/^DB_PASSWORD=.*/DB_PASSWORD=$$pass/" .env; \
	    if [ "$$(uname -s)" = Linux ] && [ "$$(id -u)" != 0 ]; then \
	        sed -i "s/^APP_UID=.*/APP_UID=$$(id -u)/; s/^APP_GID=.*/APP_GID=$$(id -g)/" .env; \
	    fi; \
	    echo "-> .env creado (contrasena de base aleatoria; APP_UID/APP_GID del usuario en Linux/WSL)"; \
	fi; \
	if [ ! -f api/.env ]; then cp api/.env.example api/.env; echo "-> api/.env creado"; fi
	$(DC) build
	@if [ "$(PROFILE)" = dev ]; then \
	    echo "-> Instalando dependencias de Composer (dev)"; \
	    $(DC) run --rm --no-deps -T $(APP_SERVICE) composer install --no-interaction --prefer-dist --no-progress; \
	fi
	@set -e; \
	if grep -q '^APP_KEY=$$' api/.env; then \
	    key=$$($(DC) run --rm --no-deps -T $(APP_SERVICE) php artisan key:generate --show --no-ansi | tr -d '\r'); \
	    sed -i "s|^APP_KEY=.*|APP_KEY=$$key|" api/.env; \
	    echo "-> APP_KEY generada en api/.env"; \
	fi
	$(DC) up -d --wait
	$(ARTISAN) migrate --force
	$(ARTISAN) l5-swagger:generate
	@echo "Listo. API: http://localhost:$(or $(HTTP_PORT),8080)/up   Swagger: http://localhost:$(or $(HTTP_PORT),8080)/api/documentation"

up: _docker _env ## Levanta los servicios del perfil activo y espera a que estén sanos (en dev, sincroniza vendor/)
	$(DC) up -d --wait
	@$(MAKE) --no-print-directory _deps PROFILE=$(PROFILE)
	@echo "API: http://localhost:$(or $(HTTP_PORT),8080)/up   Swagger: http://localhost:$(or $(HTTP_PORT),8080)/api/documentation"

down: _docker _env ## Detiene y elimina los contenedores del perfil activo (conserva la base)
	$(DC) down

restart: _docker _env ## Reinicia los contenedores del perfil activo
	$(DC) restart

build: _docker _env ## Construye las imágenes del perfil activo
	$(DC) build

ps: _docker _env ## Estado de los contenedores
	$(DC) ps

logs: _docker _env ## Sigue los logs (opcional: S=servicio, TAIL=200)
	$(DC) logs -f --tail=$(or $(TAIL),200) $(S)

## ---------------------------------------------------------------------------
## Dependencias de Composer (perfil dev): vendor/ vive en el volumen api-vendor, no en api/vendor
## ---------------------------------------------------------------------------

.PHONY: vendor
vendor: _dev _running ## Instala vendor/ según composer.lock (make up lo hace solo si falta o cambió el lock)
	@$(EXEC) test -w vendor || { echo "ERROR: el volumen api-vendor no es escribible. Reconstruye la imagen: make build && make up"; exit 1; }
	$(EXEC) composer install --no-interaction --prefer-dist --no-progress
	@$(EXEC) touch vendor/composer/installed.json

## ---------------------------------------------------------------------------
## Acceso a contenedores
## ---------------------------------------------------------------------------

shell: _running ## Abre una shell en el contenedor del API
	$(EXEC_IT) sh

tinker: _running ## Abre Laravel Tinker
	$(EXEC_IT) php artisan tinker

psql: _db_running ## Abre psql en la base de datos de la aplicación
	$(DC) exec db sh -c 'psql -U "$$POSTGRES_USER" -d "$$POSTGRES_DB"'

## ---------------------------------------------------------------------------
## Base de datos
## ---------------------------------------------------------------------------

migrate: _running ## Ejecuta las migraciones pendientes
	$(ARTISAN) migrate --force

seed: _running ## Ejecuta seeders (opcional: SEEDER=DevelopmentSeeder)
	$(ARTISAN) db:seed --force $(if $(SEEDER),--class=$(SEEDER))

fresh: _dev _running ## Borra y recrea la base con seeders (solo perfil dev)
	$(ARTISAN) migrate:fresh --seed

# USUARIO, QUIEN y MOTIVO viajan como variables de entorno con su texto literal ($(value ...)): make no
# expande un "$" del motivo, sus comillas no rompen la receta y el sh del contenedor pasa cada uno
# como un solo argumento.
desbloquear: export DESBLOQUEO_USUARIO = $(value USUARIO)
desbloquear: export DESBLOQUEO_QUIEN = $(value QUIEN)
desbloquear: export DESBLOQUEO_MOTIVO = $(value MOTIVO)
desbloquear: _running ## Quita el bloqueo por intentos: make desbloquear USUARIO=<username> QUIEN=<ADT o ENC activo> MOTIVO="..."
	@test -n "$$DESBLOQUEO_USUARIO" && test -n "$$DESBLOQUEO_QUIEN" && test -n "$$DESBLOQUEO_MOTIVO" || \
	    { echo 'ERROR: uso: make desbloquear USUARIO=<username> QUIEN=<username de un ADT o ENC activo> MOTIVO="..."'; exit 1; }
	$(DC) exec -T -e DESBLOQUEO_USUARIO -e DESBLOQUEO_QUIEN -e DESBLOQUEO_MOTIVO $(APP_SERVICE) \
	    sh -c 'php artisan usuarios:desbloquear "$$DESBLOQUEO_USUARIO" --quien="$$DESBLOQUEO_QUIEN" --motivo="$$DESBLOQUEO_MOTIVO"'

backup: _db_running ## Respalda la base (pg_dump, formato custom) en backups/
	@mkdir -p $(BACKUP_DIR)
	@set -e; \
	f="$(BACKUP_DIR)/huapango-$$(date -u +%Y%m%dT%H%M%SZ).dump"; \
	if ! $(DC) exec -T db sh -c 'pg_dump -U "$$POSTGRES_USER" -d "$$POSTGRES_DB" --format=custom --no-owner' > "$$f"; then \
	    rm -f "$$f"; echo "ERROR: fallo pg_dump"; exit 1; \
	fi; \
	test -s "$$f" || { rm -f "$$f"; echo "ERROR: el respaldo quedo vacio"; exit 1; }; \
	echo "Respaldo creado: $$f ($$(wc -c < "$$f" | tr -d ' ') bytes)"

restore: _restore_file _db_running ## Restaura un respaldo: make restore FILE=backups/<archivo>.dump (pide confirmación)
	@if [ "$(CONFIRM)" != "yes" ]; then \
	    printf "Se REEMPLAZARA el contenido de la base '%s' con %s. Escribe 'si' para continuar: " "$(DB_DATABASE)" "$(FILE)"; \
	    read ans; [ "$$ans" = "si" ] || { echo "Cancelado."; exit 1; }; \
	fi
	$(DC) exec -T db sh -c 'pg_restore -U "$$POSTGRES_USER" -d "$$POSTGRES_DB" --clean --if-exists --no-owner --single-transaction' < "$(FILE)"
	@echo "Restauracion completada desde $(FILE)"

## ---------------------------------------------------------------------------
## Calidad
## ---------------------------------------------------------------------------

test: _dev _running ## Pruebas con Pest contra PostgreSQL (opcional: ARGS="--filter=...")
	$(call require_bin,pest)
	$(ARTISAN) config:clear --quiet
	$(EXEC) vendor/bin/pest $(ARGS)

lint: _dev _running ## Revisa el estilo con Pint (sin modificar archivos)
	$(call require_bin,pint)
	$(EXEC) vendor/bin/pint --test

lint-fix: _dev _running ## Corrige el estilo con Pint
	$(call require_bin,pint)
	$(EXEC) vendor/bin/pint

analyse: _dev _running ## Análisis estático con Larastan (PHPStan)
	$(call require_bin,phpstan)
	$(EXEC) vendor/bin/phpstan analyse --memory-limit=1G --no-progress

docs: _running ## Genera la especificación OpenAPI (Swagger UI en /api/documentation)
	$(ARTISAN) l5-swagger:generate

ci: _dev _running ## Corre localmente lo mismo que CI: validate, lint, analyse, test y audit
	$(EXEC) composer validate --strict --no-check-publish
	@$(MAKE) --no-print-directory lint analyse test PROFILE=$(PROFILE)
	$(EXEC) composer audit

## ---------------------------------------------------------------------------
## Limpieza
## ---------------------------------------------------------------------------

clean: _docker _env ## Elimina contenedores, red y cachés locales. VOLUMES=1 borra también la base (pide confirmación)
	@if [ "$(VOLUMES)" = "1" ]; then \
	    if [ "$(CONFIRM)" != "yes" ]; then \
	        printf "Se BORRARAN los volumenes (base de datos y storage del evento). Escribe 'si' para continuar: "; \
	        read ans; [ "$$ans" = "si" ] || { echo "Cancelado."; exit 1; }; \
	    fi; \
	    $(DC_ALL) down --remove-orphans --volumes; \
	else \
	    $(DC_ALL) down --remove-orphans; \
	fi
	rm -rf api/.phpunit.cache api/bootstrap/cache/*.php api/storage/framework/views/*.php \
	    api/storage/framework/cache/data/* api/storage/api-docs/*.json

## ---------------------------------------------------------------------------
## Verificaciones internas (fallan con mensaje claro)
## ---------------------------------------------------------------------------

_docker:
	@command -v docker >/dev/null 2>&1 || { echo "ERROR: no se encontro 'docker'. Instala Docker Desktop (con integracion WSL) o Docker Engine."; exit 1; }
	@docker info >/dev/null 2>&1 || { echo "ERROR: Docker no responde. Inicia Docker Desktop o el servicio docker."; exit 1; }
	@docker compose version >/dev/null 2>&1 || { echo "ERROR: falta Docker Compose v2 ('docker compose')."; exit 1; }

_env:
	@test -f .env || { echo "ERROR: falta .env en la raiz. Ejecuta: make setup"; exit 1; }
	@test -f api/.env || { echo "ERROR: falta api/.env. Ejecuta: make setup"; exit 1; }

# Lo llama make up (dev): instala vendor/ si falta o si composer.lock es más nuevo que la última instalación.
_deps:
	@if [ "$(PROFILE)" = dev ] && ! $(EXEC) sh -c 'test -f vendor/autoload.php && test ! composer.lock -nt vendor/composer/installed.json'; then \
	    echo "-> vendor/ falta o composer.lock cambio: instalando dependencias de Composer"; \
	    $(MAKE) --no-print-directory vendor PROFILE=$(PROFILE); \
	fi

_dev:
	@test "$(PROFILE)" = dev || { echo "ERROR: este objetivo solo esta disponible en el perfil dev (actual: $(PROFILE))."; exit 1; }

_running: _docker _env
	@$(DC) ps --status running --services 2>/dev/null | grep -qx '$(APP_SERVICE)' || { echo "ERROR: el servicio '$(APP_SERVICE)' no esta corriendo. Ejecuta: make up"; exit 1; }

_restore_file:
	@test -n "$(FILE)" || { echo "ERROR: indica el archivo: make restore FILE=$(BACKUP_DIR)/huapango-AAAAMMDDTHHMMSSZ.dump"; exit 1; }
	@test -f "$(FILE)" || { echo "ERROR: no existe el archivo $(FILE)"; exit 1; }

_db_running: _docker _env
	@$(DC) ps --status running --services 2>/dev/null | grep -qx 'db' || { echo "ERROR: la base de datos no esta corriendo. Ejecuta: make up"; exit 1; }
