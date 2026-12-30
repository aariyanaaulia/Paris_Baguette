# Paris Baguette Malaysia – Website

## 1. Project Overview

Paris Baguette Malaysia is a web-based bakery and café website developed to provide customers with a convenient online shopping and loyalty experience.

The website allows customers to explore bakery products, place orders, manage their accounts, and participate in a loyalty rewards programme. It also provides an administration system for managing website operations efficiently.

The website also incorporates a gamification system called **SweetQuest**, which encourages customer engagement through loyalty points, challenges, badges, leaderboards, performance graphs, personalised avatars and mystery squad rewards.

## 2. Project Objectives

- Develop a user-friendly and attractive bakery website.
- Allow customers to browse and purchase bakery products online.
- Provide customer account and order management features.
- Implement a loyalty points and rewards redemption system.
- Introduce individual and squad challenges to encourage customer engagement.
- Provide badge achievements to reward customer milestones.
- Display customer rankings through a leaderboard.
- Provide performance graphs to monitor customer achievements and progress.
- Allow customers to personalise their profiles using bakery-themed avatars.
- Introduce mystery squad rewards to encourage teamwork and participation.
- Allow administrators to manage products, categories, customers, orders, rewards and challenges.

## 3. Technologies Used

| Technology | Purpose |
|---|---|
| HTML | Website structure |
| CSS | Website styling and layout |
| PHP | Server-side programming |
| MySQL | Database management |
| JavaScript | Interactive website functions |
| Bootstrap | Responsive website design |
| XAMPP | Local development environment |
| phpMyAdmin | Database administration |

## 4. Website Features

### 4.1 Customer Features

- **Homepage:** Displays the website introduction and featured products.
- **About Us:** Provides information about Paris Baguette.
- **Product Catalogue:** Allows customers to browse, search and filter bakery products by category.
- **Shopping Cart:** Allows customers to add products and manage quantities.
- **Checkout:** Enables customers to place orders and select payment methods.
- **Customer Login and Registration:** Provides customer account access.
- **Order History:** Allows customers to view their previous orders.
- **My Profile:** Displays customer information, account details and personalised avatar.
- **SweetQuest Rewards:** Allows customers to redeem available rewards using accumulated loyalty points.
- **My Rewards:** Displays customers' reward redemption history and request statuses.
- **SweetQuest Challenges:** Allows customers to complete individual and squad challenges to earn additional bonus points.
- **Squad System:** Allows customers to create squads, invite friends and complete group challenges together.
- **Badges:** Rewards customers with achievements for completing specific milestones.
- **Leaderboard:** Displays customer rankings based on accumulated loyalty points. Customers can view their positions and compare their achievements with other SweetQuest members.
- **Performance Graph:** Provides a visual representation of customer achievements and activities over time. It displays Sweet Points accumulated and challenges completed through monthly graphical reports.
- **Avatars:** Allows customers to personalise their profiles by selecting bakery-themed avatar designs, including croissants, cupcakes and cakes.
- **Mystery Squad Rewards:** Provides surprise rewards when squad members successfully complete group challenges. Rewards may include additional SweetQuest points awarded to participating squad members.

### 4.2 Administrator Features

The administration system allows administrators to manage website operations, including:

- **Admin Dashboard:** Displays an overview of website activities.
- **Product Management:** Allows administrators to add, edit and delete products.
- **Category Management:** Manages product categories.
- **Customer Management:** Displays and manages customer information.
- **Order Management:** Allows administrators to monitor and manage customer orders.
- **Rewards Management:** Allows administrators to manage available rewards.
- **Redemption Management:** Allows administrators to review and update reward redemption requests.
- **Challenge Management:** Allows administrators to create, update and manage individual and squad challenges.
- **Reports and Sales Information:** Provides access to sales and transaction information.

## 5. Database Information

**Database Name:** `paris_baguette_db`

**Database File:** `paris_baguette_db.sql`

The SQL file contains the database structure and records required for the website.

### Database Import Instructions

1. Open XAMPP Control Panel.
2. Start Apache and MySQL.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Create a new database named `paris_baguette_db`.
5. Select the newly created database.
6. Click the **Import** tab.
7. Choose the `paris_baguette_db.sql` file.
8. Click **Import** or **Go**.
9. Wait until the database import is completed successfully.

### Main Database Tables

The database includes tables for managing different website functions, such as:

- `users` – Stores customer and administrator account information.
- `categories` – Stores product categories.
- `products` – Stores bakery product information.
- `transactions` – Stores customer transaction records.
- `transaction_items` – Stores products included in each transaction.
- `rewards` – Stores available rewards.
- `redemptions` – Stores customer reward redemption requests.
- `points_history` – Records loyalty points earned and used.
- `badges` – Stores available badge achievements.
- `customer_badges` – Records badges earned by customers.
- `challenges` – Stores individual and squad challenges.
- `challenge_progress` – Tracks individual challenge progress.
- `squads` – Stores squad information.
- `squad_members` – Records customers participating in squads.
- `squad_challenge_progress` – Tracks squad challenge progress.
- `squad_mystery_rewards` – Records mystery rewards awarded to completed squads.



## 6. Installation and Setup Guide

Follow these steps to run the Paris Baguette website locally.

### Step 1: Install XAMPP

Download and install XAMPP on your computer.

Start the following services:

- Apache
- MySQL

### Step 2: Download the Project

1. Open the GitHub repository.
2. Click the green **Code** button.
3. Select **Download ZIP**.
4. Extract the downloaded ZIP file.

### Step 3: Move the Project Folder

1. Locate the extracted `Paris_Baguette` folder.
2. Copy the project folder into the XAMPP `htdocs` directory.
3. Rename the folder to `paris_baguette` if necessary.

Example directory:

`C:\xampp\htdocs\paris_baguette`

Ensure the project folder name matches the URL used to access the website.

### Step 4: Import the Database

1. Open `http://localhost/phpmyadmin`.
2. Create a database named `paris_baguette_db`.
3. Select the database.
4. Click the **Import** tab.
5. Upload `paris_baguette_db.sql`.
6. Click **Go** and wait for the import to finish.

### Step 5: Configure Database Connection

Open `db.php` and configure the database connection according to your local XAMPP settings.

Example configuration:

```php
<?php
$conn = new mysqli(
    "localhost",
    "root",
    "",
    "paris_baguette_db"
);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>
```

**Note:** The database username and password may differ depending on the local MySQL configuration.

### Step 6: Run the Website

Open your web browser and enter:

`http://localhost/paris_baguette/`

The Paris Baguette homepage should appear.

## 7. Admin Login Credentials

The administrator account is provided for testing and demonstration purposes.

- **Admin Email:** [aariyana.aulia@gmail.com]
- **Password:** [aariyanaaulia]

**Admin Login Page:**

`http://localhost/paris_baguette/login.php`

**Admin Dashboard:**

`http://localhost/paris_baguette/admin/dashboard.php`

**Note:** Ensure that the administrator account has been created in the database before attempting to log in. Do not publish actual administrator passwords in a public GitHub repository.

## 8. Project Folder Structure

The following shows the main project files and directories:

```text
Paris_Baguette/
│
├── admin/
│   ├── dashboard.php
│   ├── products.php
│   ├── categories.php
│   ├── customers.php
│   ├── orders.php
│   ├── rewards.php
│   └── images/
│
├── images/
|
│
├── about.php
├── cart.php
├── challenges_customer.php
├── checkout.php
├── db.php
├── index.php
├── leaderboard.php
├── performance_graph.php
├── login.php
├── logout.php
├── my_profile.php
├── my_rewards.php
├── order_history.php
├── products.php
├── register.php
├── rewards.php
│
├── paris_baguette_db.sql
└── README.md
```

## 9. Important Notes

- XAMPP is required to run the website locally.
- Apache and MySQL must be running before accessing the website.
- The database must be imported before using database-related functions.
- The `db.php` file must contain the correct database connection settings.
- Customer and administrator accounts must be registered or configured in the database.
- SweetQuest features depend on the correct database structure and recorded customer activities.
- Mystery Squad Rewards require the relevant database table and checkout functionality.
- Avatar images must be stored in the correct project image directory.
- GitHub is used to store and share the project source code. It does not execute PHP or MySQL.
- Administrator login credentials should not be published in a public repository.
- Always export and upload the latest SQL database after making database structure changes.

## 10. Project Repository

**GitHub Repository:**

https://github.com/aariyanaaulia/Paris_Baguette

## 11. Conclusion

The Paris Baguette Malaysia website was developed to provide customers with a convenient online shopping platform and an engaging loyalty programme. The website integrates product browsing, online ordering, customer account management, rewards redemption, individual and squad challenges, and badge achievements.

Furthermore, the SweetQuest gamification system introduces additional features such as leaderboards, performance graphs, personalised avatars and mystery squad rewards. These features aim to encourage customer participation, friendly competition, teamwork and continuous engagement with the loyalty programme.

The administration system also provides essential tools for managing products, categories, customers, orders, rewards and challenges.

Overall, this project demonstrates the practical application of web development technologies, particularly PHP and MySQL, in developing an interactive and functional bakery and café website.