.DEFAULT_GOAL := help
.PHONY: help build up down restart install vendor-install cc fixtures schema schema-update sh logs php composer test

COMPOSE = docker compose
PHP     = $(COMPOSE) exec php

##
## Démarrage
##

help: ## Affiche cette aide
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| sort \
		| awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-15s\033[0m %s\n", $$1, $$2}'

build: ## Construit les images Docker
	$(COMPOSE) build --no-cache

up: ## Démarre les conteneurs en arrière-plan
	$(COMPOSE) up -d

down: ## Arrête et supprime les conteneurs
	$(COMPOSE) down

restart: down up ## Redémarre les conteneurs

install: ## Installation complète : build → up → composer (avec cache) → schema → fixtures → tailwind
install: build up vendor-install
	$(PHP) php bin/console doctrine:database:create --if-not-exists
	$(PHP) php bin/console doctrine:schema:update --force
	$(PHP) php bin/console doctrine:fixtures:load --no-interaction
	$(PHP) sh -c "cd /srv/app && php bin/console tailwind:build"
	@echo ""
	@echo "\033[32m✓ AdminBundle est prêt !\033[0m"
	@echo "\033[36m→ http://localhost:8081/login\033[0m"
	@echo "\033[36m→ admin@example.com / admin\033[0m"

vendor-install: ## Installe les dépendances Composer (ignoré si vendor/ est à jour)
	@if [ ! -d app/vendor ] || [ app/composer.json -nt app/vendor ]; then \
		echo "\033[33m→ Installation Composer...\033[0m" ; \
		$(PHP) composer install --working-dir=/srv/app ; \
	else \
		echo "\033[32m✓ vendor/ à jour — installation ignorée\033[0m" ; \
	fi

##
## Base de données
##

schema: ## Synchronise le schéma Doctrine (crée ou met à jour)
	$(PHP) php bin/console doctrine:schema:update --force

fixtures: ## Recharge les fixtures (recrée la base, conserve vendor/)
	$(PHP) php bin/console doctrine:database:drop --force --if-exists
	$(PHP) php bin/console doctrine:database:create
	$(PHP) php bin/console doctrine:schema:update --force
	$(PHP) php bin/console doctrine:fixtures:load --no-interaction

##
## Symfony
##

cc: ## Vide le cache Symfony
	$(PHP) php bin/console cache:clear

tailwind: ## Compile Tailwind CSS (une fois, sans watch)
	$(PHP) sh -c "cd /srv/app && php bin/console tailwind:build"

tailwind-watch: ## Compile Tailwind CSS en mode watch
	$(PHP) sh -c "cd /srv/app && php bin/console tailwind:build --watch"

##
## Utilitaires
##

sh: ## Shell dans le conteneur PHP
	$(PHP) sh

logs: ## Logs en temps réel
	$(COMPOSE) logs -f

php: ## Exécute une commande PHP (ex: make php CMD="php -v")
	$(PHP) $(CMD)

composer: ## Exécute composer dans l'app (ex: make composer CMD="require foo/bar")
	$(PHP) composer --working-dir=/srv/app $(CMD)

##
## Tests
##

TEST_DB = postgresql://app:app@db:5432/app_test?serverVersion=16\&charset=utf8

test: ## Lance les tests fonctionnels (APP_ENV=test, DB=app_test)
	$(PHP) sh -c "DATABASE_URL='$(TEST_DB)' php /srv/app/bin/console doctrine:database:create --if-not-exists --env=test"
	$(PHP) sh -c "DATABASE_URL='$(TEST_DB)' php /srv/app/bin/console doctrine:schema:update --force --env=test"
	$(PHP) php /srv/app/vendor/bin/phpunit --configuration /srv/phpunit.xml.dist
