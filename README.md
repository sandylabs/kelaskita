# Kelaskita

Kelaskita is a web-based online learning platform designed to simplify classroom management for both teachers (admins) and students. The project is built using native PHP, featuring a structured system for managing courses, modules, quizzes, and users.

## 🚀 Key Features

-   **Course & Module Management:** Admins can create, manage, and delete courses, as well as add learning modules that can contain text content or embedded YouTube videos.
-   **Quiz Management:** Each module can have multiple-choice quizzes that can be added, edited, and deleted by the admin.
-   **User Management:** Admins have full control to view the list of users, change user roles (admin or student), and reset passwords.
-   **Student Enrollment & Learning:** Students can register and enroll in courses. In the learning space, students can access course materials, take quizzes, and view their quiz results and scores.
-   **Admin Dashboard:** An informative dashboard displays key statistics such as total users, total courses, and monthly user registrations using graphical charts.
-   **Authentication System:** A secure login and registration system using PHP sessions, with role-based access control for `admin` and `student` users.

## 🛠️ Technologies Used

-   **Backend:** Native PHP
-   **Database:** MySQL / MariaDB
-   **Frontend:**
    -   HTML5, CSS3, JavaScript
    -   **Chart.js** for data visualization on the admin dashboard.
    -   **TinyMCE** for the rich text editor for module content.
    -   **Font Awesome** for icons.
-   **Hosting:** Can be hosted on any web server that supports PHP and MySQL.

## ⬇️ Installation

To get a local copy of the project up and running, follow these simple steps.

### Prerequisites

Make sure you have the following installed:
-   A web server (e.g., **Apache** or **Nginx**).
-   PHP version 7.4 or later.
-   A **MySQL** or **MariaDB** database server.

### Steps

1.  **Clone the Repository**
    ```sh
    git clone [https://github.com/your-username/kelaskita.git](https://github.com/sandylabs/kelaskita.git)
    cd kelaskita
    ```

2.  **Database Configuration**
    -   Create a new database in MySQL named `kelaskita`.
    -   Import the database schema from the file `database.sql` (assuming it exists). If not, you will need to manually create the tables based on the queries found in the PHP files.
    -   Open the `includes/koneksi.php` file and update the database credentials if necessary.
    ```php
    <?php
    $host = 'localhost';
    $user = 'root'; // Replace with your database user
    $password = ''; // Replace with your database password
    $database = 'kelaskita';

    $conn = mysqli_connect($host, $user, $password, $database);

    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }
    ?>
    ```

3.  **Run the Application**
    -   Move the `kelaskita` folder to your web server's root directory (e.g., `htdocs` for XAMPP).
    -   Access the project in your browser at `http://localhost/kelaskita`.

## 🤝 Contribution

Contributions are what make the open-source community such an amazing place to learn, inspire, and create. Any contributions you make are **greatly appreciated**.

If you have a suggestion that would make this better, please fork the repository and create a pull request. You can also simply open an issue with the tag "enhancement".

1.  Fork the Project
2.  Create your Feature Branch (`git checkout -b feature/AmazingFeature`)
3.  Commit your Changes (`git commit -m 'Add some AmazingFeature'`)
4.  Push to the Branch (`git push origin feature/AmazingFeature`)
5.  Open a Pull Request

## 📄 License

Distributed under the MIT License. See `LICENSE` for more information.

## ✉️ Contact

Muhammad Sandi Haikal - muhammadsandi1919@gmail.com

Project Link: [https://github.com/sandylabs/kelaskita](https://github.com/sandylabs/kelaskita)