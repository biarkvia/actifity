# Web Application for Efficient Organization of Sports Activities

Welcome to the **Web Application for Efficient Organization of Sports Activities**. This project focuses on designing, implementing, and testing a responsive web application for efficient management of sports sections, events, and group lessons. Users can register, book or cancel their participation, filter available activities by sport type, difficulty, or location, and receive real-time notifications. Organizers have access to dedicated dashboards to create, manage, and update activities, as well as to communicate with participants.

![Docker](https://img.shields.io/badge/Docker-ready-blue)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4)
![License](https://img.shields.io/badge/license-MIT-green)

---

## Table of Contents
- [Running the Application with Docker](#running-the-application-with-docker-recommended-for-testing--reviewers)
- [Requirements (for manual setup)](#requirements-for-manual-setup)
- [Asset Building with Vite](#asset-building-with-vite)
- [Database Migrations](#database-migrations)
- [Key Features](#key-features)

---

## Running the Application with Docker *(recommended for testing)*

The easiest way to run this project is via **Docker**.  
It automatically sets up **PHP**, **Apache**, **MySQL**, and imports the preconfigured database dump  
`database/actifity.sql`.

### Prerequisites

Make sure you have installed:

- [**Docker Desktop**](https://www.docker.com/products/docker-desktop/) - for Windows / macOS
- or **Docker Engine + Docker Compose** - for Linux

### Quick Start

```bash
git clone https://github.com/biarkvia/actifity.git
cd actifity
docker compose up -d
```

Once the build completes, open your browser and navigate to: [http://localhost:8080](http://localhost:8080)

You should see the application running immediately.

### What Happens Automatically

When you run `docker compose up -d`, Docker will:

- Build a **PHP + Apache** container
- Start a **MySQL 8.0** database container
- Decrypt the encrypted database dump `database/actifity.sql.gpg` using the passphrase
- Import the decrypted SQL automatically on the first launch
- Remove the plain .sql file after import for security
- Expose the application on **port 8080**

No manual setup or configuration required - the entire environment is ready to use!

### Stopping the Containers

To stop all running containers:

```bash
docker compose down
```

### Rebuilding After Code Changes

If you modify the source code or configuration files, rebuild the images:

```bash
docker compose build --no-cache
docker compose up -d
```

### Troubleshooting *(optional)*

If you encounter a **403 Forbidden** error when accessing the site:

- If you are using Windows, ensure that file sharing is enabled for your Docker drive (C:).
- Ensure the `www/` directory exists and contains `index.php`.
- Rebuild the container to refresh the Apache configuration:

```bash
docker compose build --no-cache
docker compose up -d
```

If the database fails to import, verify that your SQL dump file  
`database/actifity.sql` exists and is readable by Docker.

**That’s it!**  
Your application should now be up and running inside Docker without any manual configuration.

---

## Requirements (for manual setup)

To run this application locally, make sure you have the following tools installed:

- **PHP 8.2+**  
  Main backend language used in the application. Required for running the Nette framework.
- **Composer 2.8+**  
  PHP dependency manager. Used to install and autoload backend libraries.
- **MySQL 8.0+**  
  Relational database used for storing all application data.
- **Node.js 22+**  
  JavaScript runtime used for running the frontend build tools (Vite).
- **Yarn 1.22+**  
  Package manager for installing JavaScript/SCSS dependencies.

### Installation (manual, without Docker)

Run all dependencies and build frontend:

```bash
composer install &&
yarn &&
yarn build
```

### Configuration

1. Ensure the following directories are writable by the web server user:
    - `temp/`
    - `log/`
    - `www/dist/`

## Running the Application

### WAMP Server

1. Install and start **WAMP** (Windows Apache MySQL PHP).
2. Place the project folder in the `www` directory (e.g., `C:\wamp64\www\actifity`).
3. Open **WAMP Virtual Host Management** (from WAMP menu in the system tray) and create a new virtual host:
    - **Name**: `actifity.local`
    - **Folder**: `C:/wamp64/www/actifity/www`
4. Confirm changes and then add `actifity.local` to your system's `hosts` file: `127.0.0.1 actifity.local`
5. Add **right-click on the WAMP icon → Tools → Restart DNS**.
6. Open your browser and navigate to: http://actifity.local

> **Note for WAMP users:**  
> In `config/extensions.neon`, comment out the line
> ```neon
> db:
>    ...  
>    #host=db
> ```

---

## Asset Building with Vite

This project uses **[Vite](https://vitejs.dev/)** to build and serve frontend assets.

Vite is fast and modern, supports hot module replacement (HMR), and integrates well with Nette, Symfony, and other PHP backends.

### Production build (for deployment)

To build the frontend assets for production:

```bash
yarn build
```

If you haven’t installed dependencies yet, run everything in one shot:

```bash
yarn && yarn build
```

In development mode, you can start the Vite dev server:

```bash
yarn dev
```

---

## Database Migrations

### Create a new database

Before generating or running migrations, ensure that the database exists.  
You can create it using tools like **Adminer**, **PhpMyAdmin**, or the MySQL console - or use the provided test database named `actifity`.

For example, using Adminer:
- Go to http://localhost/phpmyadmin/
- Log in to your MySQL server
- Enter the name of the new database (e.g. `actifity`)
- Click **Create**

Alternatively, via MySQL CLI:
```bash
mysql -u root -p -e "CREATE DATABASE actifity CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### Importing the Encrypted Database Dump

After creating the database, you should import an existing **encrypted SQL dump** into it using **Adminer**.

### Option 1 - Interactive Decryption (will ask for password)

```bash
gpg -o database/actifity.sql -d database/actifity.sql.gpg
```

### Option 2 - Non-Interactive Decryption (using environment variable)

```bash
DB_DUMP_PASSPHRASE="topsecret"
gpg --batch --yes --pinentry-mode loopback \
  --passphrase "$DB_DUMP_PASSPHRASE" \
  -o database/actifity.sql -d database/actifity.sql.gpg
````

### Importing via Adminer

- Open **Adminer** in your browser.
- Select the database **`actifity`** (it will appear in the left panel).
- Go to the **Import** tab.
- Choose the decrypted file ``database/actifity.sql``:
- Click **Execute**

### Generate a new migration (if you have modified entities or their structure)

```bash
rm -rf temp/cache &&
rm -rf temp/proxies &&
php bin/console migrations:diff &&
yes | php bin/console migrations:migrate
```

### Execute all pending migrations

```bash
yes | php bin/console migrations:migrate
```

---

## Inspecting Registered API Routes

This project includes a **built-in console command** for listing all registered API routes  
(using **Contributte API Router**) that have a corresponding *Presenter* class.

You can use the following command:

```bash
php www/index.php router:dump
```

The output will display a **formatted table** containing each API endpoint,  
its corresponding presenter, and the allowed HTTP methods.

**Tip:**  

    Only presenters that actually exist under  
    `App\Modules\ApiModule\Presenters\*Presenter.php`  
    will be displayed - missing or unimplemented routes are automatically skipped.

This command is useful for verifying which **REST endpoints** are active  
and ensuring your **routing configuration** matches your implemented presenters.

---

## Key Features

1. **Frontend**: Use modern frontend technologies (e.g., React) and choose an appropriate stack.
2. **Backend**: Use a robust framework (Symfony recommended) with REST API endpoints.
3. **Requirements**: Gather user and organizer requirements; define core features to address usability gaps (simplified booking, comprehensive filters, multi-sport support).
4. **Architecture**: Design a scalable, modular architecture including:
    - User accounts (registration, profile edit/delete)
    - Booking system (sign-up, cancel for sections, events, group lessons)
    - Advanced filtering (sport type, difficulty, location)
    - Organizer dashboard (CRUD for activities, notifications)
5. **Implementation**: Build a responsive application with RESTful communication between frontend and backend.
6. **Testing & Evaluation**: Conduct usability testing with real users and organizers, collect feedback, and iterate.
7. **Demonstration**: Showcase key use cases and flows to validate functionality.

---

Thank you for using this project. If you find it useful or have any questions about the installation, please consider leaving feedback or contributing [here](mailto:biarkvia@cvut.cz)!

---

## End of Documentation

### Author Information

**Author:** Viachaslau Biarko  