# Imena Finance

Money lending and credit scoring management system with a **separate React frontend** and **Node.js/Express MVC backend**, connected to Neon PostgreSQL.

## Project structure

```text
backend/
  src/
    config/       PostgreSQL connection and transaction helpers
    models/       Database queries and domain operations
    controllers/  Request validation and HTTP responses
    views/        JSON response representations for REST clients
    routes/       REST endpoint definitions
    middleware/   Authentication, role and company approval checks
    app.js        Express configuration
    server.js     API entry point
  sql/schema.sql
frontend/
  src/            React portals and styles
  index.html
```

## Run locally

1. Copy `backend/.env.example` to `backend/.env`; configure `DATABASE_URL` and a long random `JWT_SECRET`. The real connection string is private and ignored by Git.
2. Install dependencies from the project root: `npm --prefix backend install` and `npm --prefix frontend install`.
3. Create/update the PostgreSQL schema: `npm --prefix backend run migrate`.
4. Create your first administrator: `npm --prefix backend run create-admin`, then follow the prompts.
5. Run the API with `npm --prefix backend run dev` and the UI with `npm --prefix frontend run dev` in separate terminals.
6. Open `http://localhost:5173`; the REST API is at `http://localhost:4000/api`.

## Portals

- **Admin:** approve or decline company registrations; manage users and companies; verify borrower identity.
- **Company:** register and wait for approval, then create loan products, review applications, view loans, record disbursements and repayments.
- **Borrower:** register, browse approved lenders and products, apply after identity verification, and view applications, balances, receipts, and an indicative score.

For sample Rwanda demo data (admin, approved and pending companies, borrowers, loan products, and one sample application), run `npm --prefix backend run seed-demo`. It prints generated passwords only for accounts created on that run. Save them securely; rerunning the seed does not reset existing passwords.

## REST MVC

The backend has separate model, controller, view, and route layers. Models read and write PostgreSQL, controllers validate requests and coordinate the model calls, views shape the JSON returned by the API, and route files map REST URLs and methods to controllers. Since this is a REST API, backend `views/` are JSON representations; the actual interactive screens are in the separate React `frontend/` app. Server creation starts in `backend/src/server.js`, which loads the Express app configured in `backend/src/app.js`.

## Database

`backend/sql/schema.sql` defines accounts, roles, onboarding, customers, products, applications, loans, disbursements, repayments, and credit history. The migration is safe to rerun. It was applied to the Neon database configured in `backend/.env`.

## API and Postman

API endpoints use the `/api` prefix. Protected routes require `Authorization: Bearer <token>`. Import `backend/postman_collection.json`; the login request saves its token as a collection variable. The Company Product CRUD Demo shows create, read, update, and soft delete on the same loan product. Follow [docs/postman-crud-demo.md](docs/postman-crud-demo.md) for the step-by-step Postman walkthrough, request bodies, expected responses, and safety notes. Other routes cover registration/login, admin account/company/KYC management, approved lender listings, company lending operations, borrower applications and payments, and `/customer/credit-score`.

## Docker

Configure `backend/.env`, run the migration, and create an administrator first. Then run `docker compose up --build`. The frontend is at `http://localhost:5173` and the backend at `http://localhost:4000`.

Security includes bcrypt password hashing, expiring JWTs, role authorization, prepared SQL queries, Helmet headers, request size limits, and authentication rate limiting. The credit score is a classroom heuristic, not a credit bureau score or automated lending decision. Rotate the Neon password shared in the earlier chat and use a production-grade JWT secret before deployment.
