# 🎓 School Management System

A comprehensive school management system for private schools, academies, and colleges in Malawi. Handles students, fees, marks, report cards, and class rankings in one beautiful interface.

![PHP](https://img.shields.io/badge/PHP-8.x-blue)
![MySQL](https://img.shields.io/badge/MySQL-8.x-orange)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?logo=html5&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?logo=javascript&logoColor=black)

---

## ✨ Features

### 🔐 Multi-Role Login
- **Admin** — full access
- **Teacher** — students, classes, marks, results, class ranking
- **Cashier** — students, classes, fees, reports, receipts

Role-based access with **Access Denied** page for unauthorized access.

### 🎨 Modern Dashboard
- 7-day fee collection bar chart
- Recent fee payments panel
- Recent students panel
- 4 stat cards (Total Students, Classes, Today's Fees, Total Collected)
- Role-aware menu and role badge

### 👨‍🎓 Students
- Register with auto student code (`STD-0001`)
- Gender, DOB, class, parent name, parent phone
- View all students

### 🏫 Classes
- Add classes (Form 1–4, Grade 1–8, etc.)
- Set **term fee** per class
- Student count per class

### 💰 Fees
- Record fee payments
- Payment methods: **Cash, Mpamba, Airtel Money, NB Bank**
- Auto receipt number (`RCP-YYYYMMDD-0001`)
- Auto receipt printing with colored badge
- Term filter (Term 1 / 2 / 3)

### 🧾 Reprint Receipts
- Search by student name or receipt number
- Date range filter
- Reprint any past receipt

### 📝 Marks Entry
- Enter marks per subject per term
- Auto-grade (A ≥ 80, B ≥ 70, C ≥ 60, D ≥ 50, F < 50)
- Update or delete marks
- Subject suggestions

### 📄 Student Results / Report Card
- Pick one student and term
- Show all subjects with marks and grades
- Total, average %, overall grade
- **Class position** (e.g., 3 / 20)
- Print beautifully formatted report card

### 🏆 Class Ranking
- Rank all students in a class by average
- 🥇 🥈 🥉 highlighted top 3
- One-click **View** to open individual report card
- Print full class results sheet

### 📊 Reports
- Date range filter
- Total collected and breakdown per payment method
- Payments list
- **Student fee balances** (expected vs paid vs owed)

### 👨‍🏫 Staff Management
- Add teachers, cashiers, admins
- Hashed passwords
- Update name / role / password
- Delete staff (except main admin)

### 🔐 Change Password
- Each staff member can change their own password

---

## 🛠️ Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP (mysqli) |
| Database | MySQL |
| Frontend | HTML5, CSS3, JavaScript |
| Server | XAMPP (Apache) |

---

## 🚀 Installation

1. Clone this repo into `C:\xampp\htdocs\school_system`
2. Start **Apache** and **MySQL** in XAMPP
3. Open `http://localhost/phpmyadmin`
4. Create a database called **`school_system`**
5. Import the SQL file (`database.sql`)
6. Open `http://localhost/school_system/`

### Default Logins

| Username | Password | Role |
|---|---|---|
| `admin` | `admin123` | Admin |
| `teacher1` | `teacher123` | Teacher |
| `cashier1` | `cashier123` | Cashier |

> ⚠️ Change passwords immediately after first login.

---

## 📁 Project Structure
