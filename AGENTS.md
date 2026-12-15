<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

<haramainos-documentation-sync-rules>
# HaramainOS — Aturan Wajib Update Dokumentasi `.agents/`

Setiap kali ada perubahan fitur, halaman, route web, alur penggunaan, atau endpoint API pada aplikasi **HaramainOS**, Anda **WAJIB** memperbarui dokumen terkait di folder `.agents/` sebelum menyelesaikan tugas:

1. **Perubahan halaman / menu / route web** → update `.agents/SITEMAP_DAN_KONEKSI_HALAMAN.md`.
2. **Perubahan fitur per halaman** → update `.agents/fitur.md`.
3. **Perubahan alur penggunaan / SOP user** → update `.agents/tutorial_haramainos.html`.
4. **Perubahan endpoint REST API (`/api/v1/*`) atau kontrak JSON** → update `.agents/API_DOCUMENTATION.md`.
5. **Perubahan arsitektur inti / skema database besar** → update `.agents/BLUEPRINT_HARAMAINOS.md`.

Lihat detail lengkap aturan pada `.agents/ATURAN_UPDATE_AGENTS.md`. Selalu gunakan nama brand **HaramainOS** secara konsisten.
</haramainos-documentation-sync-rules>
