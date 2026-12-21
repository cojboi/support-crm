# Support CRM · Laravel ticket API

A local REST API for a support desk. Each ticket tracks a customer label, subject, priority, agent, status and version. The workflow is open → assigned → resolved → open.

## Start from a clean checkout

Use Linux, PHP 8.3 with SQLite, XML and mbstring, Composer 2 and GNU sed. Internet access is needed for dependencies. The installer creates a Laravel 12 app inside a new crm directory. It refuses to overwrite an existing directory.

```sh
sh setup.sh
cd crm
php artisan serve --host=127.0.0.1
```

The script registers [routes](api.php), generates a local staff token, migrates SQLite and runs [feature tests](TicketTest.php). Keep the generated crm directory and its .env private.

In a second terminal inside crm:

```sh
TOKEN=$(sed -n 's/^STAFF_TOKEN=//p' .env)
curl -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' \
  -H 'Content-Type: application/json' -d '{"customer":"Demo","subject":"Missing receipt","priority":"urgent"}' \
  http://127.0.0.1:8000/api/tickets
```

## API

Send the same authentication and JSON headers on each request.

| Method | Path | Purpose |
|---|---|---|
| GET | /api/tickets?state=open&priority=urgent | Filter tickets, 20 per page |
| GET | /api/tickets/1 | Read one ticket and its current version |
| POST | /api/tickets | Create an open ticket at version 1 |
| PATCH | /api/tickets/1 | Assign with {"version":1,"state":"assigned","agent":"Ada"} |
| PATCH | /api/tickets/1 | Resolve with {"version":2,"state":"resolved"} |

A conditional update checks the last known version and state before writing. Reload on HTTP 409. Invalid inputs return 422. A shared token is for local demonstration only. Real deployment needs individual staff identities, audit history and stronger role separation.
