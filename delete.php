<?php
require 'auth_check.php';
require 'connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT CourseID, CourseName, ImageFile FROM Course WHERE CourseID = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM Course WHERE CourseID = :id');
        $del->execute(['id' => $id]);

        if (!empty($record['ImageFile'])) {
            $path = __DIR__ . '/uploads/'
                . basename($record['ImageFile']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Delete Course - StudyNest</title>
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
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </nav>

  <main>
    <h2>Delete Course</h2>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <p>Are you sure you want to delete
       <strong><?= htmlspecialchars($record['CourseName']) ?></strong>?</p>
    <form method="post">
        <button type="submit">Yes, delete</button>
        <a href="index.php">Cancel</a>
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