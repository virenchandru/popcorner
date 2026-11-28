# PopCorner

A web-based platform for discovering movies and TV series, viewing detailed information, and sharing user ratings and reviews.

## Features (MVP)

- Homepage with branding and navigation
- Movie and TV series catalog
- Detail pages with poster, overview, metadata
- Search functionality
- User registration and authentication (session-based)
- User ratings and reviews
- Data persistence in PostgreSQL
- TMDB API integration for external content

## Setup

### Prerequisites

- PHP 8.2 with PDO_pgsql extension
- PostgreSQL 15
- Composer
- Docker (optional for local dev)

### Installation

1. Clone repository:
   git clone https://github.com/archaicpetra23/popcorner.git
   cd popcorner

2. Install PHP dependencies:
   composer install

3. Copy environment example and set up database credentials:
   cp .env.example .env
   Edit .env with PostgreSQL connection details and TMDB API key

4. Create database and run migrations:
   php migrate.php

5. Start development server (built-in PHP server):
   php -S localhost:8000 -t public

### Docker (optional)

docker-compose up -d
docker exec -it popcorner_app php migrate.php

## Usage

- Frontend: served from /public directory
- API endpoints are available under /api
- Access the application at http://localhost:8000

## API Endpoints

Refer to backend/API_CONTRACT.md for detailed request/response specifications.

## Testing

Basic endpoint test using curl:

curl -X GET http://localhost:8000/api/movies?page=1

## Contributing

- Work on separate feature branches (e.g., feature/backend-api)
- Commit frequently with clear messages
- Submit Pull Requests for review before merging into main
- Do not commit .env or API keys

## License

MIT License