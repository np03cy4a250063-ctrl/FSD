<?php
require 'session_config.php';
require 'connect.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // find the user
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $user = $stmt->fetch();

    // correct password? then log in
    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];

        header('Location: index.php');
        exit;
    }

    $error = 'Incorrect username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - StudyNest</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <header class="site-header">
    <h1>StudyNest</h1>
    <p>Learn at your pace. Resources for every student.</p>
  </header>

  <nav class="main-nav">
    <ul>
      <li><a href="index.php#home">Home</a></li>
      <li><a href="index.php#courses">Courses</a></li>
      <li><a href="index.php#materials">Study Materials</a></li>
      <li><a href="index.php#media">Video &amp; Audio</a></li>
      <li><a href="index.php#announcements">Announcements</a></li>
      <li><a href="add.php">Add Course</a></li>
      <?php if (isset($_SESSION['user_id'])): ?>
        <li><a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['username']) ?>)</a></li>
      <?php else: ?>
        <li><a href="login.php">Login</a></li>
        <li><a href="register.php">Register</a></li>
      <?php endif; ?>
    </ul>
  </nav>

  <main>
    <?php if ($error): ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="post">
        <input type="text" name="username" placeholder="Username">
        <input type="password" name="password" placeholder="Password">
        <button type="submit">Login</button>
    </form>
  </main>

  <footer>
    <div class="footer-grid">
      <div>
        <h3>StudyNest</h3>
        <p>Free learning resources for students.</p>
      </div>
      <div>
        <h3>Explore</h3>
        <ul>
          <li><a href="index.php#courses">Courses</a></li>
          <li><a href="index.php#materials">Materials</a></li>
        </ul>
      </div>
      <div>
        <h3>Contact</h3>
        <p>support@studynest.edu.np</p>
        <p>Kathmandu, Nepal</p>
      </div>
    </div>
    <p class="copy">&copy; 2026 StudyNest. All rights reserved.</p>
  </footer>

</body>
</html>