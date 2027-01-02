# ANZMTT

## Setup

### Back-end

1. `cp .env.example .env`
2. `sail up -d`
3. `sail composer install`
4. `sail artisan migrate:fresh`

### Front-end

1. `npm ci`
2. `npm run build`
