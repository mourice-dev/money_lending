# Postman CRUD demonstration

This walkthrough demonstrates **Create, Read, Update, and Delete** on one resource: a company loan product. The endpoints are protected, so use an **approved company account**. The collection is [backend/postman_collection.json](../backend/postman_collection.json).

## Start and import

1. Start PostgreSQL access and both app services. The API should respond at `http://localhost:4000/api/health` with `{"status":"ok"}`.
2. In Postman, choose **Import**, select `backend/postman_collection.json`, and open the imported **Imena Finance API** collection.
3. The collection variable `baseUrl` defaults to `http://localhost:4000/api`.
4. In **Company portal → Login as approved company**, replace `paste-password-here` with the password for `inkingi.owner@imena.test`, then send the request. The test script saves the returned JWT in the collection variable `token`.
5. Run the requests in **Company Product CRUD Demo** from 1 through 6. The create request automatically saves the new product ID as `productId`.

Use the approved demo company, not the pending company. Protected company routes return `403` until an administrator approves that company.

## CRUD requests

Every request below sends `Authorization: Bearer {{token}}` through collection authorization.

### Create — `POST /company/products`

```http
POST http://localhost:4000/api/company/products
Content-Type: application/json
Authorization: Bearer <company-token>
```

```json
{
  "productName": "Postman CRUD Demo",
  "description": "Temporary product used to demonstrate API CRUD.",
  "minAmount": 50000,
  "maxAmount": 250000,
  "interestRate": 8.5,
  "penaltyRate": 1.5,
  "defaultTerm": 3,
  "maxTerm": 6,
  "requiresCollateral": false
}
```

Expected: **201 Created**, with a response such as `{"id":17,"message":"Loan product created."}`. The Postman test saves `17` to `{{productId}}` automatically.

### Read one — `GET /company/products/:id`

```http
GET http://localhost:4000/api/company/products/{{productId}}
```

Expected: **200 OK** and the product JSON. Product fields returned from PostgreSQL use `snake_case`, such as `product_name`, `min_amount_rwf`, and `is_active`.

### Update — `PUT /company/products/:id`

```http
PUT http://localhost:4000/api/company/products/{{productId}}
Content-Type: application/json
```

`PUT` sends the complete editable product representation:

```json
{
  "productName": "Postman CRUD Demo Updated",
  "description": "Updated through PUT in Postman.",
  "minAmount": 60000,
  "maxAmount": 300000,
  "interestRate": 9,
  "penaltyRate": 1.5,
  "defaultTerm": 3,
  "maxTerm": 9,
  "requiresCollateral": false,
  "isActive": true
}
```

Expected: **200 OK**. The follow-up read request checks that the new product name was saved.

### Delete — `DELETE /company/products/:id`

```http
DELETE http://localhost:4000/api/company/products/{{productId}}
```

Expected: **200 OK** with a deactivation message. Delete is a **soft delete**: it sets `is_active` to `false`, so the public borrower catalog hides the product while existing applications and loan records keep their product history. The next GET confirms the product still exists with `is_active: false`.

The collection includes an optional final **Restore product** PUT request. Run it to set `isActive` back to `true` after the presentation.

## Other API methods in this project

| Method | Example | Purpose |
| --- | --- | --- |
| `GET` | `/api/admin/users` | Read the admin user list |
| `POST` | `/api/auth/register/customer` | Create a borrower account |
| `POST` | `/api/customer/applications` | Submit a borrower loan request |
| `PATCH` | `/api/admin/companies/:id/status` | Partially update company approval or activation |
| `PATCH` | `/api/company/applications/:id` | Change an application review status |
| `PUT` | `/api/company/products/:id` | Replace editable loan product fields |
| `DELETE` | `/api/company/products/:id` | Deactivate a company loan product |

Do not run **Submit loan application**, **Approve company**, **Disburse loan**, or **Record repayment** as a harmless CRUD demo: these create real business records or change real account/loan state in the configured database. The collection names those requests accordingly so you can choose when to send them.

## Common responses

- `400 Bad Request`: invalid fields, amount range, or loan terms. The response body has an `error` message.
- `401 Unauthorized`: login again and use the current bearer token.
- `403 Forbidden`: wrong role, unapproved company, or borrower KYC not verified.
- `404 Not Found`: the resource does not exist or belongs to another company.

