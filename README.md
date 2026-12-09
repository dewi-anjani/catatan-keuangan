
# Catatan Keuangan — Personal Finance Management

A simple personal finance management web application built with PHP and MySQL. This application helps users record income and expenses, monitor their balance, and manage monthly budgets.

## Features

- User registration and login
- Secure password hashing
- Personal finance dashboard
- Income and expense tracking
- Add, edit, and delete transactions
- Transaction categories
- Search and filter transactions
- Income and expense visualization
- Monthly budget management

## Tech Stack

- PHP
- MySQL
- HTML5
- CSS3
- JavaScript
- Chart.js
- XAMPP

## Project Structure

```text
catatan-keuangan/
├── budget.php
├── dashboard.php
├── edit_transaksi.php
├── hapus_transaksi.php
├── koneksi.example.php
├── login.php
├── logout.php
├── register.php
├── style.css
├── tambah_transaksi.php
└── README.md
```

## Installation

1. Install XAMPP.
2. Clone this repository into your XAMPP `htdocs` folder.
3. Create a MySQL database named `catatan_keuangan`.
4. Import your database structure into phpMyAdmin.
5. Copy `koneksi.example.php` and rename the copy to `koneksi.php`.
6. Configure your local database credentials in `koneksi.php`.
7. Start Apache and MySQL from XAMPP.
8. Open `http://localhost/catatan-keuangan/` in your browser.

## Security Notes

- Do not upload your local `koneksi.php` file.
- Do not upload real user data or database backups.
- Use a local database configuration for development.

## Author

**Dewi Anjani**

IT & Digital Professional Portfolio

GitHub: [@dewi-anjani](https://github.com/dewi-anjani)
