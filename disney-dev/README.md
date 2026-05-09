# disney.dev (PHP + XAMPP)

Modern Disney character app with:

- Signup/Login using MySQL database
- Protected dashboard
- Animated text and card transitions
- Light/Dark mode toggle
- Disney music link
- Character cards with image + movie links + Disney API link

## Run in XAMPP

1. Put project in `c:\xampp\htdocs\disney-dev`
2. Start **Apache** and **MySQL** in XAMPP
3. Open phpMyAdmin and import `database.sql`
4. Visit:
  - `http://localhost/disney-dev/signup.php`
  - then login at `http://localhost/disney-dev/login.php`

## Zip file

PowerShell command:

```powershell
Compress-Archive -Path "c:\xampp\htdocs\disney-dev\*" -DestinationPath "c:\xampp\htdocs\disney-dev.zip" -Force
```

# ✨ disney.dev — Setup Guide

A magical PHP + MySQL developer portal with animated UI, dark/light mode, and full authentication.

---

## 📋 Requirements

- **XAMPP** (Apache + MySQL + PHP 8.0+)
- A modern web browser (Chrome, Firefox, Edge, Safari)

---

## 🚀 Quick Setup

### 1. Copy Project Files

Place the `disney-dev` folder inside your XAMPP `htdocs` directory:

```
C:\xampp\htdocs\disney-dev\      ← Windows
/Applications/XAMPP/htdocs/disney-dev/  ← macOS
/opt/lampp/htdocs/disney-dev/    ← Linux
```

### 2. Start XAMPP

Open **XAMPP Control Panel** and start:

- ✅ Apache
- ✅ MySQL

### 3. Create the Database

1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **"New"** in the left sidebar
3. Name the database: `disney_dev` → click **Create**
4. Click the **disney_dev** database → click **Import** tab
5. Choose `disney_db.sql` from this project folder → click **Go**

### 4. Configure Database (if needed)

Edit `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // your MySQL username
define('DB_PASS', '');       // your MySQL password (empty by default in XAMPP)
define('DB_NAME', 'disney_dev');
```

Also update `SITE_URL`:

```php
define('SITE_URL', 'http://localhost/disney-dev');
```

### 5. Open in Browser

Visit: **[http://localhost/disney-dev](http://localhost/disney-dev)**

---

## 🗂️ Project Structure

```
disney-dev/
├── config/
│   └── database.php         ← DB config & helper functions
├── includes/
│   └── auth.php             ← Session & auth helpers
├── api/
│   ├── login.php            ← POST /api/login.php
│   ├── register.php         ← POST /api/register.php
│   ├── logout.php           ← GET  /api/logout.php
│   └── user.php             ← GET  /api/user.php (protected)
├── assets/
│   ├── css/style.css        ← All styles (dark/light, animations)
│   └── js/main.js           ← UI interactions, form handling
├── index.php                ← Login & Sign Up page
├── dashboard.php            ← Protected dashboard
├── disney_db.sql            ← Database schema + seed
└── README.md                ← This file
```

---

## 🔌 API Endpoints


| Method | Endpoint          | Description            | Auth Required |
| ------ | ----------------- | ---------------------- | ------------- |
| POST   | /api/login.php    | Login with credentials | No            |
| POST   | /api/register.php | Create new account     | No            |
| GET    | /api/logout.php   | End session            | Yes           |
| GET    | /api/user.php     | Get current user info  | Yes           |


### Example: Login Request

```json
POST /api/login.php
{
  "login": "admin",
  "password": "password",
  "remember": false
}
```

### Example: Register Request

```json
POST /api/register.php
{
  "username": "mickey",
  "email": "mickey@disney.dev",
  "full_name": "Mickey Mouse",
  "password": "Magic2024",
  "confirm_password": "Magic2024"
}
```

---

## ✨ Features

- 🌙 **Dark / Light Mode** — toggle with persistence via localStorage
- 🎵 **Music Link** — links to Disney Spotify playlist
- 💫 **Animated Letters** — title letters dance individually
- ⭐ **Starfield Background** — dynamic star particles
- 🔐 **Secure Auth** — bcrypt hashing, session regeneration, CSRF-safe
- 📱 **Responsive** — mobile-friendly layout
- 🔑 **Password Strength Meter** — real-time feedback
- ✨ **Magic Particles** — sparkle effects on interactions

---

## 🔒 Security Notes

- Passwords hashed with **bcrypt** (cost 12)
- **PDO prepared statements** prevent SQL injection
- Session ID regenerated on login
- Input sanitized with `strip_tags` + `htmlspecialchars`
- HTTP-only cookies for session management

---

## 🎨 Fonts Used

- **Cinzel Decorative** — display headings (Google Fonts)
- **Cinzel** — labels & UI text (Google Fonts)
- **Lato** — body text (Google Fonts)

*Loaded from Google Fonts CDN — requires internet connection.*

---

*✦ disney.dev — Where Magic Meets Code ✦*