# DigitalOcean Database Setup

This project can use DigitalOcean Managed MySQL instead of a local MySQL server.

## Local Environment

Set these values in `.env`. Do not commit real credentials.

```env
DB_CONNECTION=mysql
DB_HOST=your-cluster.db.ondigitalocean.com
DB_PORT=25060
DB_DATABASE=alumni_platform
DB_USERNAME=doadmin
DB_PASSWORD=your_database_password
MYSQL_ATTR_SSL_CA=/absolute/path/to/ca-certificate.crt
```

On Windows, use forward slashes for the certificate path:

```env
MYSQL_ATTR_SSL_CA="G:/ca_certificate/ca-certificate.crt"
```

After updating `.env`, clear Laravel's cached config:

```powershell
php artisan config:clear
php artisan migrate:status
```

If `migrate:status` shows the migration list, Laravel is connected to the
DigitalOcean database.

## Trusted Sources

DigitalOcean Managed Databases require trusted sources when public access is
restricted. Add the public IP address of the machine or deployed app that needs
database access.

For local development, use the current public internet IP of the development
machine, not the private LAN IP.

## Migrating Local Data

Export the local MySQL database:

```powershell
mysqldump --host=127.0.0.1 --port=3306 --user=root --password --single-transaction --routines --triggers --set-gtid-purged=OFF alumni_platform > storage/app/database-backups/alumni_platform_local_to_digitalocean.sql
```

Import into DigitalOcean:

```powershell
mysql --host=your-cluster.db.ondigitalocean.com --port=25060 --user=doadmin --password --ssl-ca="G:/ca_certificate/ca-certificate.crt" alumni_platform < storage/app/database-backups/alumni_platform_local_to_digitalocean.sql
```

Then verify the migrated data:

```powershell
php artisan migrate:status
php artisan tinker --execute="dump(['users' => \App\Models\User::count(), 'postings' => \App\Models\Posting::count(), 'events' => \App\Models\Event::count()]);"
```

## Deployment Notes

When deploying the Laravel app, add the same database values as environment
variables in the hosting provider. Do not copy local `.env` into the repository.
