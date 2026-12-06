# ThesisHub API

The API mirrors the web application's rules. It uses the same policies, the
same state machine, and the same validation; only the response format changes
(JSON and status codes instead of redirects and flashes).

Base URL: `http://127.0.0.1:8000/api`

## Authentication

The API uses **Laravel Sanctum** personal access tokens.

1. Exchange credentials for a token:

   ```bash
   curl -X POST http://127.0.0.1:8000/api/auth/token \
     -H "Accept: application/json" \
     -H "Content-Type: application/json" \
     -d '{"email":"chair@thesishub.test","password":"password","device_name":"postman"}'
   ```

   ```json
   {
     "token": "1|laravel_sanctum_...",
     "token_type": "Bearer",
     "user": { "id": 1, "name": "Chair", "email": "chair@thesishub.test", "role": "chair" }
   }
   ```

2. Send the token on every protected request:

   ```bash
   curl http://127.0.0.1:8000/api/proposals \
     -H "Accept: application/json" \
     -H "Authorization: Bearer 1|laravel_sanctum_..."
   ```

3. Revoke the current token:

   ```bash
   curl -X DELETE http://127.0.0.1:8000/api/auth/token \
     -H "Authorization: Bearer 1|laravel_sanctum_..."
   ```

First-party browser requests (same origin, session cookie) are also accepted
through `statefulApi()`, which is how the chair's queue page polls
`/api/queue/status` without a token.

Disabled accounts cannot obtain a token. A failed login returns `422` with a
field error rather than revealing whether the email exists.

## Endpoints

| Method | Path | Purpose | Success |
| --- | --- | --- | --- |
| POST | `/auth/token` | Exchange email + password for a token | `200` |
| DELETE | `/auth/token` | Revoke the current token | `200` |
| GET | `/user` | Current authenticated user and role | `200` |
| GET | `/proposals` | Paginated proposal list (chair/adviser scope) | `200` |
| POST | `/proposals` | Create a draft proposal | `201` |
| GET | `/proposals/{proposal}` | Show one proposal | `200` |
| PUT | `/proposals/{proposal}` | Update title, abstract, specialization | `200` |
| DELETE | `/proposals/{proposal}` | Delete an untouched draft | `204` |
| POST | `/proposals/{proposal}/submit` | Submit a draft (runs duplicate guard) | `200` |
| POST | `/similarity/preview` | Compare a title against the archive | `200` |
| GET | `/queue/status` | Chair queue counts and adviser load | `200` |

### `GET /proposals`

Query parameters: `status`, `search`, `specialization_id`, `term_id`,
`per_page` (max 50).

```json
{
  "data": [
    {
      "id": 12,
      "group": { "id": 3, "code": "BSIT-G1", "program": "BSIT", "leader": "Student A", "adviser": "Adviser One", "status": "forming" },
      "specialization": { "id": 2, "name": "Web & Mobile Systems" },
      "title": "Campus Shuttle Route Information Board",
      "abstract": "...",
      "status": "draft",
      "status_label": "Draft",
      "version": 1,
      "similarity_score": null,
      "submitted_at": null,
      "decided_at": null,
      "decided_by": null,
      "decision_notes": null,
      "matches": []
    }
  ],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 15, "total": 1 }
}
```

### `POST /proposals`

```json
{
  "group_id": 3,
  "specialization_id": 2,
  "title": "Campus Shuttle Route Information Board",
  "abstract": "An abstract of at least 150 characters explaining the problem, the users, and the proposed solution."
}
```

Validation: `group_id` and `specialization_id` must exist; `title` is 10–255
characters; `abstract` is 150–5000 characters. The title is normalised and
tokenised on write so the similarity engine can compare it immediately.

### `PUT /proposals/{proposal}`

Same fields as create (without `group_id`). Only the owning student may update,
and only while the proposal is a **draft** or **revision**. A submitted or
decided proposal is evidence and cannot be edited through the API or the web UI.

### `DELETE /proposals/{proposal}`

Returns `204 No Content`. Only the owning student may delete, and only while
the proposal is still a **draft**. Child proposals are detached before the row
is removed; tokens, matches, comments, and attachments cascade.

Attempting to delete someone else's draft returns `403`. Attempting to delete a
submitted or revision proposal returns `403` as well.

### `POST /proposals/{proposal}/submit`

Runs the shared state machine. Possible responses:

- `200` — submitted, returns the updated resource.
- `409` — a blocking duplicate was found. The body includes `verdict`,
  `highest`, and the offending `matches`.
- `422` — the transition is not legal from the current status.

### `POST /similarity/preview`

```json
{ "title": "Campus Shuttle Route Information Board", "exclude_proposal_id": 12 }
```

```json
{
  "verdict": "warn",
  "highest": 0.5123,
  "matches": [
    { "title": "Shuttle Route Display for the Main Campus", "score": 0.5123, "meta": "2025 · Approved" }
  ]
}
```

`exclude_proposal_id` is optional and is used when editing an existing
proposal. Previewing does not write a match; submission re-runs the guard and
records the result.

## Security measures

- **Authentication:** Sanctum bearer tokens, or a same-origin session through
  `statefulApi()`. No endpoint except `/auth/token` is public.
- **Authorization:** every proposal action calls `Gate::authorize()` against
  `ProposalPolicy`. Role checks are separate from lifecycle checks.
- **Input validation:** `$request->validate()` / Form Requests with typed rules
  (existence checks, length bounds, enum membership).
- **Rate limiting:** `throttle:api` (60 requests/minute per user or IP),
  `throttle:similarity-preview` (30/minute), and `throttle:login` (5/minute) on
  the token exchange.
- **Mass-assignment safety:** models use explicit `$fillable` lists; tokens are
  generated server-side.
- **Error shape:** `shouldRenderJsonWhen` in `bootstrap/app.php` keeps API
  errors as JSON. Validation errors return `422` with a `message` and `errors`
  map; authentication failures return `401`; authorization failures return
  `403`.
- **No sensitive data in responses:** the token is returned once at exchange
  time; user responses include id, name, email, and role only.

## HTTP status codes used

| Code | Meaning |
| --- | --- |
| `200` | Success |
| `201` | Created |
| `204` | Deleted, no body |
| `401` | Missing or invalid token |
| `403` | Authenticated but not allowed |
| `404` | Resource not found |
| `409` | Duplicate title blocks submission |
| `422` | Validation or illegal transition |
| `429` | Rate limit exceeded |
