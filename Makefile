.PHONY: up down restart build migrate test logs shell fresh

SERVICE ?= auth

# ===== INFRASTRUCTURE =====

up:
	docker compose up -d

down:
	docker compose down --remove-orphans

restart:
	docker compose restart $(SERVICE)

build:
	docker compose build --no-cache

# ===== DATABASE =====

migrate:
	docker compose exec $(SERVICE) php artisan migrate --force

migrate-fresh:
	docker compose exec $(SERVICE) php artisan migrate:fresh --force

# ===== TESTING =====

test:
	docker compose exec $(SERVICE) ./vendor/bin/pest

# ===== LOGS =====

logs:
	docker compose logs -f $(SERVICE)

# ===== SHELL =====

shell:
	docker compose exec $(SERVICE) sh

# ===== FULL RESET =====

fresh:
	docker compose down -v
	docker compose up -d --build
