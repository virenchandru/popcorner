# PRODUCT REQUIREMENTS DOCUMENT (PRD)
# PopCorner — Movie & TV Series Discovery and Review Platform

| Document Information | Details |
|---|---|
| Project Name | PopCorner |
| Document Version | 1.1 |
| Project Type | Web Application |
| Development Stage | MVP |
| Development Team | 2 Developers |
| Design Tool | Figma |

---

# 1. PROJECT OVERVIEW

## 1.1 Product Description

PopCorner is a web-based platform for discovering movies and TV series, viewing detailed entertainment information, and sharing opinions through ratings and reviews.

Inspired by platforms such as IMDb and Letterboxd, PopCorner combines entertainment discovery with user-generated ratings and reviews in one platform.

## 1.2 Problem Statement

Movie and TV series enthusiasts often use multiple platforms to discover entertainment content, access information, and read other viewers' opinions.

PopCorner aims to provide a centralized platform where users can discover movies and TV series, explore their details, and share their experiences.

## 1.3 Product Goals

- Provide an accessible platform for discovering movies and TV series.
- Display detailed information about entertainment content.
- Allow registered users to submit ratings and reviews.
- Provide user authentication and personal accounts.
- Deliver a clean, responsive, and user-friendly interface.

## 1.4 Target Users

- Movie enthusiasts.
- TV series enthusiasts.
- People looking for entertainment recommendations.
- Users who enjoy rating and reviewing movies and TV series.

---

# 2. TECHNOLOGY STACK

| Component | Technology |
|---|---|
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Backend | Native PHP |
| Database | PostgreSQL |
| Database Access | PHP PDO (pdo_pgsql) |
| External API | TMDB API |
| Version Control | Git & GitHub |
| UI/UX Design | Figma |

## 2.1 Application Architecture

PopCorner uses a client-server architecture.

Application workflow:

1. Users interact with the frontend through a web browser.
2. The frontend sends HTTP requests to the PHP backend.
3. The backend processes requests and handles application logic.
4. The backend retrieves or stores user-generated data in PostgreSQL.
5. The backend communicates with TMDB to retrieve movie and TV metadata.
6. The backend returns responses in JSON format.
7. The frontend displays the returned data.

**Security requirement:** TMDB API credentials and database credentials must remain on the backend. They must never be exposed in frontend JavaScript.

---

# 3. PROJECT SCOPE

## 3.1 Must Have — MVP

The following features are required for the initial release:

1. Homepage.
2. Movie catalog.
3. TV series catalog.
4. Movie detail page.
5. TV series detail page.
6. Search movies and TV series.
7. User registration.
8. User login and logout.
9. Submit ratings.
10. Submit reviews.
11. Display user ratings and reviews.

## 3.2 Should Have — If Time Allows

1. User profile.
2. Personal watchlist.
3. Edit profile information.
4. Additional responsive refinements.

## 3.3 Out of Scope

The following features will not be implemented in the initial MVP:

- Social media feed.
- Direct messaging or chat.
- AI recommendation engine.
- Subscription or payment system.
- Video streaming.
- Advanced analytics dashboard.
- Admin content management system.

---

# 4. FUNCTIONAL REQUIREMENTS

## FR-01: Homepage

The homepage must:

- Display PopCorner branding.
- Provide navigation to Home, Movies, and TV Series.
- Provide a search interface.
- Display featured or popular movies.
- Display popular TV series.
- Provide access to Login and Register.
- Allow users to navigate to content detail pages.

## FR-02: Movie Catalog

The movie catalog must:

- Display a collection of movies.
- Show movie posters and titles.
- Display relevant metadata such as release year and rating when available.
- Allow users to open movie detail pages.

## FR-03: TV Series Catalog

The TV series catalog must:

- Display a collection of TV series.
- Show series posters and titles.
- Display relevant metadata such as first air date and rating when available.
- Allow users to open TV series detail pages.

## FR-04: Content Detail

Each movie or TV series detail page must display:

- Poster or backdrop image.
- Title.
- Overview or synopsis.
- Release date or first air date.
- Genre.
- TMDB rating when available.
- PopCorner user ratings.
- User reviews.

Authenticated users must be able to:

- Submit a rating.
- Submit a review.
- Add content to their watchlist if implemented.

## FR-05: Search

Users must be able to:

- Search movies and TV series.
- Enter keywords through the search field.
- View matching results.
- Open selected content detail pages.

## FR-06: User Registration

Users must be able to create an account using:

- Username.
- Email.
- Password.
- Password confirmation.

Requirements:

- Validate required input.
- Validate email format.
- Prevent duplicate email registrations.
- Store passwords securely using password hashing.

## FR-07: User Login and Logout

Users must be able to:

- Log in using email and password.
- Maintain an authenticated session.
- Log out securely.

Unauthenticated users must not be allowed to submit ratings or reviews.

## FR-08: Ratings

Authenticated users can submit ratings for movies and TV series.

Requirements:

- Rating scale: 1–10.
- One rating per user per content item.
- Users can update their existing ratings.
- Display aggregate PopCorner ratings when available.

## FR-09: Reviews

Authenticated users can submit reviews.

Requirements:

- Each review must be associated with a user and content item.
- Review content cannot be empty.
- One review per user per content item for the MVP.
- Display username, review content, and submission date.
- Users must be authenticated to submit reviews.

## FR-10: User Profile (Optional)

The profile page may display:

- Username.
- Email.
- User reviews.
- User ratings.
- Personal watchlist.

## FR-11: Watchlist (Optional)

Authenticated users can:

- Add movies or TV series to their watchlist.
- View saved content.
- Remove content from their watchlist.

---

# 5. UI/UX REQUIREMENTS

Figma designs provided by the team are the primary visual reference for frontend implementation.

The frontend implementation must follow the approved Figma designs as closely as possible.

Requirements:

- Consistent branding across pages.
- Consistent typography, spacing, and color usage.
- Clear and intuitive navigation.
- Responsive layouts for desktop and mobile.
- Readable content hierarchy.
- Appropriate loading, empty, and error states.
- Consistent movie and TV series card components.
- Reusable UI components where appropriate.

The frontend developer must not independently redesign approved interfaces without team agreement.

## 5.1 Required Pages

| Page | Description | Priority |
|---|---|---|
| Home | Featured content and discovery | Must Have |
| Movies | Movie catalog | Must Have |
| TV Series | TV series catalog | Must Have |
| Detail | Movie or TV series information | Must Have |
| Login | User authentication | Must Have |
| Register | Account creation | Must Have |
| Profile | User information | Optional |
| Watchlist | Saved content | Optional |

---

# 6. DATABASE REQUIREMENTS

The application uses **PostgreSQL** as its relational database management system.

PHP must access PostgreSQL through PDO using the `pdo_pgsql` extension.

## 6.1 Database: users

| Column | PostgreSQL Type | Description |
|---|---|---|
| id | BIGINT GENERATED ALWAYS AS IDENTITY | Primary key |
| username | VARCHAR(50) | User display name |
| email | VARCHAR(255) | Unique email |
| password | VARCHAR(255) | Hashed password |
| created_at | TIMESTAMPTZ | Account creation date |

Constraints:
- Primary key on `id`.
- Unique constraint on `email`.
- Required fields must not accept NULL.

## 6.2 Database: ratings

| Column | PostgreSQL Type | Description |
|---|---|---|
| id | BIGINT GENERATED ALWAYS AS IDENTITY | Primary key |
| user_id | BIGINT | Reference to users |
| tmdb_id | INTEGER | TMDB content ID |
| media_type | VARCHAR(10) | movie or tv |
| rating | SMALLINT | Rating from 1–10 |
| created_at | TIMESTAMPTZ | Creation date |
| updated_at | TIMESTAMPTZ | Last update |

Constraints:
- Foreign key on `user_id`.
- Unique constraint on `user_id`, `tmdb_id`, and `media_type`.
- Rating must be between 1 and 10.
- Media type must be either `movie` or `tv`.

## 6.3 Database: reviews

| Column | PostgreSQL Type | Description |
|---|---|---|
| id | BIGINT GENERATED ALWAYS AS IDENTITY | Primary key |
| user_id | BIGINT | Reference to users |
| tmdb_id | INTEGER | TMDB content ID |
| media_type | VARCHAR(10) | movie or tv |
| content | TEXT | Review content |
| created_at | TIMESTAMPTZ | Creation date |
| updated_at | TIMESTAMPTZ | Last update |

Constraints:
- Foreign key on `user_id`.
- Unique constraint on `user_id`, `tmdb_id`, and `media_type`.
- Review content cannot be empty.
- Media type must be either `movie` or `tv`.

## 6.4 Database: watchlists (Optional)

| Column | PostgreSQL Type | Description |
|---|---|---|
| id | BIGINT GENERATED ALWAYS AS IDENTITY | Primary key |
| user_id | BIGINT | Reference to users |
| tmdb_id | INTEGER | TMDB content ID |
| media_type | VARCHAR(10) | movie or tv |
| created_at | TIMESTAMPTZ | Date added |

Constraints:
- Foreign key on `user_id`.
- Unique constraint on `user_id`, `tmdb_id`, and `media_type`.
- Media type must be either `movie` or `tv`.

## 6.5 Database Design Notes

- Movies and TV series are identified through `tmdb_id` and `media_type`.
- The application does not need to duplicate the entire TMDB catalog in PostgreSQL.
- Use appropriate foreign keys and constraints.
- Use database transactions for operations that require multiple related database changes.
- Use indexes where they improve query performance.

---

# 7. API REQUIREMENTS

The backend must expose JSON-based API endpoints for frontend communication.

## 7.1 Authentication

| Method | Endpoint | Purpose |
|---|---|---|
| POST | /api/register | Register account |
| POST | /api/login | Authenticate user |
| POST | /api/logout | End session |
| GET | /api/profile | Retrieve current user |

## 7.2 Content

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /api/movies | Retrieve movie catalog |
| GET | /api/tv | Retrieve TV catalog |
| GET | /api/search?q=keyword | Search content |
| GET | /api/detail?tmdb_id=ID&media_type=movie | Retrieve content details |

## 7.3 Ratings and Reviews

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /api/ratings?tmdb_id=ID&media_type=movie | Retrieve ratings |
| POST | /api/ratings | Submit or update rating |
| GET | /api/reviews?tmdb_id=ID&media_type=movie | Retrieve reviews |
| POST | /api/reviews | Submit review |

## 7.4 Watchlist (Optional)

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /api/watchlist | Retrieve watchlist |
| POST | /api/watchlist | Add content |
| DELETE | /api/watchlist | Remove content |

The exact request and response formats must be agreed upon by both developers before integration.

---

# 8. NON-FUNCTIONAL REQUIREMENTS

## NFR-01: Security

- Passwords must be hashed using PHP `password_hash()`.
- Password verification must use `password_verify()`.
- Database queries must use PDO prepared statements.
- Validate user input on the backend.
- Protect authenticated endpoints.
- Use secure session handling.
- Protect against SQL injection and cross-site scripting.
- Do not expose TMDB API credentials or database credentials.

## NFR-02: Performance

- Avoid unnecessary API requests.
- Load content efficiently.
- Use appropriate image sizes.
- Avoid unnecessary JavaScript dependencies.
- Use pagination or limited result sets when appropriate.

## NFR-03: Usability

- Navigation must be intuitive.
- Forms must provide clear validation feedback.
- Buttons must have clear labels.
- Error and empty states must be understandable.

## NFR-04: Compatibility

- Support modern desktop browsers.
- Support common mobile screen sizes.
- Maintain responsive layouts.

## NFR-05: Maintainability

- Separate frontend and backend code.
- Use reusable components and functions.
- Keep the project structure organized.
- Use Git branches for independent development.

---

# 9. TEAM RESPONSIBILITIES

## 9.1 Frontend Developer — Viren

Responsibilities:

- Implement the approved Figma designs.
- Develop HTML page structures.
- Develop CSS styling and responsive layouts.
- Implement frontend JavaScript interactions.
- Build reusable UI components.
- Connect frontend pages to backend APIs.
- Test frontend functionality.
- Prepare frontend documentation.

## 9.2 Backend Developer — Teammate

Responsibilities:

- Design and create the PostgreSQL database.
- Configure PHP PDO PostgreSQL connection.
- Develop Native PHP backend.
- Implement authentication and sessions.
- Integrate TMDB API.
- Develop movie and TV endpoints.
- Implement ratings and reviews.
- Implement watchlist if time allows.
- Validate backend input and secure database operations.
- Test backend endpoints.

## 9.3 Shared Responsibilities

- Agree on API request and response formats.
- Review integration results.
- Test the entire application.
- Fix bugs.
- Prepare project documentation.
- Prepare final demonstration.

---

# 10. DEVELOPMENT TIMELINE

## Day 1 — Foundation and Main UI

**Frontend:**
- Repository and folder structure.
- Homepage.
- Navbar.
- Movie and TV cards.
- Initial responsive layout.

**Backend:**
- PHP project setup.
- PostgreSQL setup.
- Database schema.
- PDO PostgreSQL connection.
- TMDB API connection.
- Initial content endpoint.

## Day 2 — Main Pages and Authentication

**Frontend:**
- Movie catalog.
- TV catalog.
- Content detail page.
- Login page.
- Register page.

**Backend:**
- Registration endpoint.
- Login and logout.
- Session handling.
- Movie and TV detail endpoints.
- Search endpoint.

## Day 3 — User Interaction and Integration

**Frontend:**
- Search interaction.
- Rating interface.
- Review interface.
- Connect frontend to backend.

**Backend:**
- Ratings endpoint.
- Reviews endpoint.
- Database validation.
- API testing.

## Day 4 — Testing and Finalization

**Both developers:**
- Integration testing.
- Fix frontend and backend bugs.
- Responsive adjustments.
- Verify authentication and review functionality.
- Prepare README documentation.
- Prepare final demonstration.

Optional features must not delay completion of core MVP requirements.

---

# 11. GITHUB COLLABORATION RULES

- `main` must contain stable code.
- Each developer works on a separate feature branch.
- Frontend branch: `feature/frontend-home` or other frontend-specific branches.
- Backend branch: `feature/backend-api` or other backend-specific branches.
- Commit changes regularly with descriptive messages.
- Use Pull Requests before merging into `main`.
- Avoid modifying the same files simultaneously.
- Never commit `.env` files, API keys, or database passwords.
- Keep shared API contracts documented.

---

# 12. MVP ACCEPTANCE CRITERIA

The MVP is considered complete when:

- [ ] Homepage loads correctly.
- [ ] Navbar navigation works.
- [ ] Movie catalog displays content.
- [ ] TV series catalog displays content.
- [ ] Movie and TV detail pages display information.
- [ ] Search returns matching results.
- [ ] Users can register.
- [ ] Users can log in and log out.
- [ ] Authenticated users can submit ratings.
- [ ] Authenticated users can submit reviews.
- [ ] Reviews are stored and displayed correctly.
- [ ] Data is stored and retrieved from PostgreSQL.
- [ ] TMDB API credentials are not exposed in frontend code.
- [ ] Core pages work on desktop and mobile.
- [ ] No critical integration errors remain.

---

# 13. PROJECT SUCCESS CRITERIA

PopCorner successfully delivers its MVP when users can discover movies and TV series, access content details, create accounts, and participate by submitting ratings and reviews through a functional web application.

The application must use the agreed technology stack and follow the approved Figma design.

**Final Priority:** Deliver a working, integrated MVP within four days. Optional features and additional visual refinements must not compromise core functionality.
