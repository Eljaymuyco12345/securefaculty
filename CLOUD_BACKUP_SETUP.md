# SecureFaculty Automated Cloud Backup & Disaster Recovery Guide

**System:** SecureFaculty (ISUFST — College of Informatics and Computing Innovations)  
**Supported Environments:** Windows (XAMPP) & Docker / Linux (PHP 8+)

This guide covers the automated 2:00 AM off-site backup pipeline, Google Drive setup via `rclone`, local testing, Windows Task Scheduler configuration, and full disaster recovery.

---

## 1. How the Automated 2:00 AM Pipeline Works

Every night at **2:00 AM**, Windows Task Scheduler invokes `bin/backup_daily.bat`, which executes `bin/cloud_backup.php`:

1. **Wrapper Execution (`bin/backup_daily.bat`)**
   - Resolves the repository root (`pushd "%~dp0.."`).
   - Locates `php` in `PATH` (or falls back to `C:\xampp\php\php.exe`).
   - Runs `php bin\cloud_backup.php` and appends console output to `storage/logs/backup_daily_task.log`.

2. **Database Snapshot & AES-256 Encryption (`bin/cloud_backup.php`)**
   - Validates `SECUREFACULTY_MASTER_KEY` (must be a 64-character hex string in `.env`).
   - Creates a fresh database snapshot via `BackupService::createBackup()` (supports both **MySQL/MariaDB** and **SQLite**).
   - Encrypts the snapshot with **AES-256-CBC** (`CryptoService::encryptFile()`) into `storage/backups/SecureFaculty_DB_YYYY-MM-DD_His.<ext>.enc` (using `Asia/Manila` timezone by default).
   - **Immediately deletes** the temporary plaintext `.sql` / `.sqlite` snapshot so no unencrypted DB dump remains on disk.

3. **Local Retention Pruning & Audit Logging**
   - Deletes local `storage/backups/SecureFaculty_DB_*.enc` (and legacy `db_backup_*.enc`) files older than `CLOUD_BACKUP_RETENTION_DAYS` (default: `30` days).
   - Writes structured logs to `storage/logs/cloud_backup.log` and records a `SYSTEM_BACKUP` event via `AuditLogger::log()`.

4. **Append-Only Cloud Upload (`rclone copy`)**
   - Uses **`rclone copy`** (strictly append-only — **never** `rclone sync` with delete) to upload:
     - `storage/backups/` (`--include "SecureFaculty_DB_*.enc"`) → `<CLOUD_BACKUP_REMOTE>/db`
     - `storage/vault/` (`*.enc` encrypted faculty documents, excluding `.gitkeep`) → `<CLOUD_BACKUP_REMOTE>/vault`
     - `public/assets/uploads/avatars/` (excluding `.gitkeep`) → `<CLOUD_BACKUP_REMOTE>/avatars`
   - If `rclone` is not yet installed on the host, the local encrypted backup still succeeds and exits with code `0` and a warning.

---

## 2. Step-by-Step `rclone` + Google Drive Setup

### Step 1: Install `rclone` on Windows
Open PowerShell or Command Prompt and run:

```powershell
winget install Rclone.Rclone
```

Open a **new** terminal window after installation so `PATH` refreshes, then verify:

```powershell
rclone version
```

### Step 2: Configure the `gdrive` Remote
Run the interactive configurator:

```powershell
rclone config
```

Follow the exact answers at each prompt:
1. `n/s/q>` → **`n`** (New remote)
2. `name>` → **`gdrive`** *(must be `gdrive` to match `CLOUD_BACKUP_REMOTE=gdrive:SecureFaculty_Backups`)*
3. `Storage>` → **`drive`** *(Google Drive)*
4. `client_id>` → press **Enter** *(leave blank, or enter your own Google Cloud OAuth Client ID)*
5. `client_secret>` → press **Enter** *(leave blank)*
6. `scope>` → **`1`** *(Full access to all files)*
7. `service_account_file>` → press **Enter** *(leave blank)*
8. `Edit advanced config?` → **`n`**
9. `Continue using the shared client_id anyway?` → **`y`** *(for long-term production use, create your own free OAuth `client_id` at `https://rclone.org/drive/#making-your-own-client-id`)*
10. `Use web browser to automatically authenticate rclone with remote?` → **`y`** *(sign in to the backup Google account in the browser window that opens and click **Allow**)*
11. `Configure this as a Shared Drive (Team Drive)?` → **`n`** *(unless using a Shared Drive)*
12. `Keep this "gdrive" remote?` → **`y`**
13. `e/n/d/r/c/s/q>` → **`q`** *(Quit config)*

### Step 3: Verify Google Drive Connectivity
Test listing the root of your remote:

```powershell
rclone lsd gdrive:
```

You should see your Google Drive top-level folders without errors.

### Step 4: Configure `.env`
Ensure your `.env` file (copied from `.env.example`) includes:

```ini
CLOUD_BACKUP_REMOTE=gdrive:SecureFaculty_Backups
CLOUD_BACKUP_RETENTION_DAYS=30
RCLONE_BINARY=rclone
```

> [!TIP]
> If `rclone.exe` is not in the system `PATH` for Task Scheduler, set `RCLONE_BINARY` to its full path (for example, `C:\Program Files\rclone\rclone.exe`).

---

## 3. Testing Locally Right Now

Run these commands from the repository root (`c:\Panoy SSD\testfork` or your deployment directory):

- **Dry-run (local encrypted snapshot + preview pruning & `rclone copy` commands without uploading or deleting old backups):**
  ```powershell
  php bin/cloud_backup.php --dry-run
  ```

- **Local-only backup (creates encrypted DB snapshot and runs retention pruning, skips `rclone` upload):**
  ```powershell
  php bin/cloud_backup.php --no-sync
  ```

- **Safe smoke test (combines both):**
  ```powershell
  php bin/cloud_backup.php --dry-run --no-sync
  ```

- **View CLI options:**
  ```powershell
  php bin/cloud_backup.php --help
  ```

Check `storage/backups/` for the generated `db_backup_*.enc` file (and verify no plaintext `.sql`/`.sqlite` file remains), and inspect `storage/logs/cloud_backup.log` for `[INFO]`/`[WARN]`/`[ERROR]` entries.

---

## 4. Scheduling at 2:00 AM in Windows Task Scheduler

1. Open **Task Scheduler** (`Win + R` → `taskschd.msc`).
2. Click **Create Task...** (not Basic Task, so background execution options are available).
3. **General** tab:
   - **Name:** `SecureFaculty Daily Cloud Backup`
   - Select **"Run whether user is logged on or not"**.
   - Use the **same Windows user account** that ran `rclone config` (so `rclone` finds `%APPDATA%\rclone\rclone.conf`).
   - Check **"Run with highest privileges"** if XAMPP/MySQL requires elevated access.
4. **Triggers** tab:
   - Click **New...** → **Daily** → Start time: **`2:00:00 AM`** → Recur every `1` days → **OK**.
5. **Actions** tab:
   - Click **New...** → Action: **Start a program**.
   - **Program/script:** Browse to `bin\backup_daily.bat` inside your SecureFaculty directory (e.g., `C:\xampp\htdocs\SecureFaculty\bin\backup_daily.bat`).
   - *(Optional)* **Start in:** your SecureFaculty root directory (though `backup_daily.bat` automatically resolves it via `pushd "%~dp0.."`).
6. **Settings** tab:
   - Ensure **"Allow task to be run on demand"** is checked.
7. Click **OK** and enter the Windows account password when prompted.

**Verify the scheduled task:** Right-click `SecureFaculty Daily Cloud Backup` → **Run**, then check `storage/logs/backup_daily_task.log` and `storage/logs/cloud_backup.log`.

---

## 5. Key Escrow & Fire Disaster Recovery Checklist

> [!CAUTION]
> **Critical:** Every `.enc` file in `storage/vault/` and `storage/backups/` is encrypted with `SECUREFACULTY_MASTER_KEY` from `.env`. **If `SECUREFACULTY_MASTER_KEY` is lost, all backups and vault documents are permanently unrecoverable.**

### A. Off-Campus Key Escrow (Do This Immediately)
- [ ] Copy `SECUREFACULTY_MASTER_KEY` (the 64-character hex value) from `.env`.
- [ ] Store it in **at least two off-campus locations** separate from the Google Drive backup folder:
  - Physical sealed envelope in an off-site / Dean's fireproof safe.
  - Institutional password manager or encrypted hardware key.
- [ ] **Never** upload `.env` or `SECUREFACULTY_MASTER_KEY` into `gdrive:SecureFaculty_Backups`.

### B. Fresh Server Disaster Recovery Steps (XAMPP or Docker)
If the primary server is destroyed or corrupted:

1. **Provision a new host**
   - Install PHP 8+, MySQL/MariaDB (via XAMPP or Docker), and `rclone` (`winget install Rclone.Rclone` on Windows or `apt install rclone` on Linux).
   - Deploy the SecureFaculty codebase.

2. **Restore `.env` and `SECUREFACULTY_MASTER_KEY`**
   - Copy `.env.example` to `.env`.
   - Set `DB_DRIVER`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `CLOUD_BACKUP_REMOTE`.
   - Paste your escrowed 64-character hex `SECUREFACULTY_MASTER_KEY` into `.env`.

3. **Download encrypted backups from Google Drive**
   - Re-configure `rclone` (`rclone config` → `gdrive`), then run:
     ```powershell
     rclone copy gdrive:SecureFaculty_Backups/db ./storage/backups
     rclone copy gdrive:SecureFaculty_Backups/vault ./storage/vault
     rclone copy gdrive:SecureFaculty_Backups/avatars ./public/assets/uploads/avatars
     ```

4. **Decrypt the latest database snapshot using `CryptoService`**
   - Identify the newest `db_backup_YYYYMMDD_His.<ext>.enc` file in `storage/backups/`.
   - Decrypt it with `CryptoService::decryptFileToMemory()`:

   - **For MySQL/MariaDB (`.sql.enc`):**
     ```powershell
     php -r "require 'app/Services/CryptoService.php'; $data = CryptoService::decryptFileToMemory('storage/backups/db_backup_YYYYMMDD_His.sql.enc'); if ($data === null) { fwrite(STDERR, \"Decryption failed\n\"); exit(1); } file_put_contents('storage/backups/restored_db.sql', $data);"
     ```
   - **For SQLite (`.sqlite.enc`):**
     ```powershell
     php -r "require 'app/Services/CryptoService.php'; $data = CryptoService::decryptFileToMemory('storage/backups/db_backup_YYYYMMDD_His.sqlite.enc'); if ($data === null) { fwrite(STDERR, \"Decryption failed\n\"); exit(1); } file_put_contents('storage/securefaculty.sqlite', $data);"
     ```

5. **Import the database (MySQL/MariaDB only)**
   ```powershell
   mysql -u root -p securefaculty_db < storage/backups/restored_db.sql
   del storage\backups\restored_db.sql
   ```
   *(In Docker, pipe `restored_db.sql` into the database container's `mysql` / `mariadb` client, then delete `restored_db.sql`.)*

6. **Verify restoration**
   - Log into SecureFaculty and open a faculty certificate in the Vault to confirm Just-in-Time decryption (`CryptoService::decryptFileToMemory()`) works with the restored `SECUREFACULTY_MASTER_KEY`.
   - Confirm user avatars load and re-enable the 2:00 AM Windows Task Scheduler job.
