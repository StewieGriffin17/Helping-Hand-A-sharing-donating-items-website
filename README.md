# Helping_Hand

**Helping_Hand** is a PHP/MySQL web application for sharing/donating items. It contains frontend pages (HTML/CSS/JS), server-side PHP scripts for authentication and item management, and several image assets.

---

## Project Overview

This is a donation / community-sharing website where users can register, sign in, add donated items, and browse available items. The UI is done with HTML/CSS. Backend logic is implemented using PHP and MySQL.

## Features

- User registration (`signUp.html` → `signup.php`) — passwords are hashed using `password_hash` in the current code.
- Login (`signIn.html` → `signin.php`) — session-based authentication (file has `session_start()`).
- Dashboard for logged-in users (`dashboard.php`) with an Add Donation form.
- Public item listing served by `fetch_items.php` (returns JSON) and `items.html`.
- Static public pages: `home.html`, `items.html`, `new.html`.
- Assets and images located under `assets/` and `images/`.


## Tech Stack

- PHP (native, no framework)
- MySQL
- HTML, CSS, JavaScript
- Tailwind


## Project Structure (key files)

```
Helping_Hand/
├─ dashboard.php   
├─ db.php            
├─ fetch_items.php  
├─ signup.php          
├─ signin.php      
├─ home.html           
├─ items.html          
├─ new.html             
├─ script.js            
├─ styles.css / form.css
├─ tailwind.config.js  
├─ assets/ images/     
```

<!-- ---------------------- -->
## 🖼️ Screenshots

### Home Page

 <img src="/ss/Home1.PNG"/>
 <img src="/ss/Home2.PNG"/>
 <img src="/ss/Home3.PNG"/>


### Auth Page

<table>
 <tr>
   <td> <img  src="/ss/signin.PNG"/></td>
   <td> <img  src="/ss/signup.PNG"/></td>
 
 </tr> 
</table>

### New User Dashboard Page

 <img src="/ss/userDashboardNew.PNG"/>

### Existing User Dashboard Page

 <img src="/ss/userDashboard.PNG"/>

### Item lising Page

 <img src="ss/listing.PNG"/>

### Listed Items

<img src="/ss/items.PNG"/>

### Item Details

<img src="/ss/details.PNG"/>
<!-- ---------------------- -->

## Prerequisites

- PHP 7.4+
- MySQL
- A local server stack (**XAMPP**)

## Installation & Run (Local)

1. **Install XAMPP and start **Apache** and **MySQL**.

2. **Copy project folder** into your server document root:
   - XAMPP: `C:\xampp\htdocs\Helping_Hand` (Windows)

3. **Create the database**
   - Open `http://localhost/phpmyadmin`
   - Create a database named `user_auth` (the default in `db.php`) or pick another name and update `db.php`.

4. **Create tables**
   - There is no `.sql` file in the repository. Below (in **Database Schema**) you will find `CREATE TABLE` statements you can run in phpMyAdmin → SQL tab.

5. **Update `db.php`** (if you changed DB name, username, password):

```php
<?php
$servername = "localhost";
$username = "root";
$password = "";      // set your DB password
$dbname = "user_auth";  // or the database name you created

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
```

6. **Open the app** in your browser:

```
http://localhost/Helping_Hand/home.html
```

7. **Test flows**:
   - Register via `signUp.html`, then log in via `signIn.html`.
   - Visit dashboard after login and try adding a donation.
   - Browse `items.html` which calls `fetch_items.php` to show items.


## Database Schema (Suggested)

During analysis the code references these tables: `users`, `items`, `donated_items`, `borrowed_items`, `requests`, `session`.

Below is a suggested SQL schema you can import or run in phpMyAdmin. 
```sql
-- users
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- items
CREATE TABLE items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  item_name VARCHAR(255) NOT NULL,
  description TEXT,
  image_url VARCHAR(255),
  price DECIMAL(10,2) DEFAULT 0,
  category VARCHAR(100),
  status VARCHAR(50) DEFAULT 'available',
  owner_contact VARCHAR(100),
  location VARCHAR(255),
  address TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- donated_items (optional / for tracking)
CREATE TABLE donated_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  donor_id INT,
  donated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
  FOREIGN KEY (donor_id) REFERENCES users(id) ON DELETE SET NULL
);

-- borrowed_items (optional / for tracking borrowing)
CREATE TABLE borrowed_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  borrower_id INT,
  borrowed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  returned_at TIMESTAMP NULL,
  status VARCHAR(50) DEFAULT 'borrowed',
  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
  FOREIGN KEY (borrower_id) REFERENCES users(id) ON DELETE SET NULL
);

-- requests (user requests for items)
CREATE TABLE requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  item_id INT,
  message TEXT,
  status VARCHAR(50) DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

-- session table (if you prefer DB-backed sessions)
CREATE TABLE session (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id VARCHAR(128) NOT NULL,
  user_id INT,
  data LONGTEXT,
  last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

```


## API Endpoints & Pages

- `fetch_items.php` — returns JSON array of items. Used by `items.html` and possibly `home.html`.
- `signup.php` — handles `POST` from registration form.
- `signin.php` — handles `POST` from login form (note: file contains placeholders).
- `dashboard.php` — protected page (requires `$_SESSION['user_id']`) and handles adding donations.


## Contributing

1. Fork the repo
2. Create a feature branch (`git checkout -b feat/your-change`)
3. Commit your changes (`git commit -m "Add feature"`)
4. Push and open a Pull Request


## License
```
MIT License
Copyright (c) 2025

Permission is hereby granted, free of charge, to any person obtaining a copy
...
```