# MT-Villa: Service Management and Notification System for Mutiara Tijarah

This is a complete PHP + MySQL prototype with a forest theme.

## Default Admin Login
Email: `owner@admin.com`
Password: `Admin@123`

## How to run using XAMPP
1. Extract this folder and rename it to `mt_villa`.
2. Put the folder inside `C:\xampp\htdocs\`.
3. Start **Apache** and **MySQL** in XAMPP.
4. Open `http://localhost/phpmyadmin`.
5. Import `database.sql`.
6. Open the system at `http://localhost/mt_villa/`.

## Email rules
- Admin: `@admin.com`
- Customer: `@gmail.com`
- Housekeeper: `@staff.com` and only admin can register housekeeper.

## Password rules
- At least 8 characters
- At least one uppercase and lowercase letter
- At least one number
- At least one valid special character: `~ ! ? @ # $ % ^ & * _ - + ( ) [ ] { } > < / \ | " ' . , : ;`

## Notification note
The system stores notifications in the database. WhatsApp is provided as a direct WhatsApp link for demo purpose. Real WhatsApp API, SMTP email, and SMS gateway can be added later.
