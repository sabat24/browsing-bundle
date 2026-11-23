.PHONY: up down build logs bash test static rector rector-check cs cs-fix

PHP = docker-compose exec -u 1000 browsing

up:
	docker-compose up -d --remove-orphans

down:
	docker-compose down

build:
	docker-compose build

logs:
	docker-compose logs -f browsing

bash:
	docker-compose exec -u 1000 browsing bash

test:
	$(PHP) vendor/bin/phpunit

static:
	$(PHP) vendor/bin/phpstan analyse --memory-limit=512M && $(PHP) vendor/bin/phpcs --standard=phpcs.xml.dist

rector:
	$(PHP) vendor/bin/rector process

rector-check:
	$(PHP) vendor/bin/rector process --dry-run

cs:
	$(PHP) vendor/bin/phpcs --standard=phpcs.xml.dist

cs-fix:
	$(PHP) vendor/bin/phpcbf --standard=phpcs.xml.dist