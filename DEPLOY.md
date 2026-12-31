# Dokploy deployment

Create a Compose application in Dokploy from this repository and use
`docker-compose.yml`. Configure the domain against the `app` service on port
`80`.

Set these required environment variables in Dokploy:

```dotenv
APP_KEY=base64:REPLACE_WITH_A_GENERATED_KEY
APP_URL=https://your-domain.example
DB_PASSWORD=REPLACE_WITH_A_LONG_RANDOM_PASSWORD
GOOGLE_CLIENT_ID=REPLACE_WITH_THE_OAUTH_CLIENT_ID
GOOGLE_CLIENT_SECRET=REPLACE_WITH_THE_OAUTH_CLIENT_SECRET
```

Create the Google credentials as an OAuth client of type "Web application" in
Google Cloud Console. Add `https://your-domain.example/auth/google/callback` as
an authorized redirect URI.

Generate `APP_KEY` locally instead of inventing one:

```bash
php artisan key:generate --show
```

Optional variables include `APP_NAME`, `APP_TIMEZONE`, `DB_DATABASE`,
`DB_USERNAME`, `LOG_LEVEL`, `MAIL_MAILER`, `MAIL_FROM_ADDRESS`, and
`MAIL_FROM_NAME`. The Compose defaults use PostgreSQL for the database and for
Laravel sessions, cache, and queues.

The application container runs migrations on startup. To load the catalog
(areas, careers, challenges, resources, job boards and the quiz), open a terminal
in the `app` container from Dokploy and run:

```bash
php artisan db:seed --force
```

Run it after the first deployment and each time the seeders get new entries. It
only adds what is missing: it does not change or delete existing records, so
edits made in the admin stay. A record that was deleted in the admin comes back,
so unpublish it instead. The company list is part of the code and needs no command.

Job postings sync every day at 06:00. To load them right away, run
`php artisan jobs:sync`.

PostgreSQL and application storage use named volumes,
so configure backups for `postgres_data` and `app_storage` in Dokploy.

After deployment, verify `https://your-domain.example/up` and inspect the app
logs for successful migrations and Supervisor startup.
