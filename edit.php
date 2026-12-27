<?php
require 'auth_check.php';
require 'connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT CourseID, CourseName, Description, ImageURL, ImageFile, ImageAlt,
            Level, DurationWeeks, DepartmentID
     FROM Course WHERE CourseID = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$levels = ['Beginner', 'Intermediate', 'Advanced'];
$departments = $pdo->query(
    'SELECT DepartmentID, DepartmentName FROM Department ORDER BY DepartmentName'
)->fetchAll();
$deptIds = array_map('intval', array_column($departments, 'DepartmentID'));

$errors      = [];
$name        = $record['CourseName'];
$description = $record['Description'] ?? '';
$level       = $record['Level'];
$weeks       = (string) $record['DurationWeeks'];
$deptId      = (string) $record['DepartmentID'];
$imageUrl    = $record['ImageURL'] ?? '';
$imageAlt    = $record['ImageAlt'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level       = trim($_POST['level'] ?? '');
    $weeks       = trim($_POST['weeks'] ?? '');
    $deptId      = trim($_POST['department'] ?? '');
    $imageUrl    = trim($_POST['image_url'] ?? '');
    $imageAlt    = trim($_POST['image_alt'] ?? '');

    if ($name === '' || mb_strlen($name) > 150) {
        $errors[] = 'Course name is required (max 150 characters).';
    }
    if (!in_array($level, $levels, true)) {
        $errors[] = 'Please choose a valid level.';
    }
    $weeksInt = filter_var($weeks, FILTER_VALIDATE_INT);
    if ($weeksInt === false || $weeksInt < 1) {
        $errors[] = 'Duration must be a whole number of weeks (1 or more).';
    }
    $deptInt = filter_var($deptId, FILTER_VALIDATE_INT);
    if ($deptInt === false || !in_array($deptInt, $deptIds, true)) {
        $errors[] = 'Please choose a valid department.';
    }
    if ($imageUrl !== '' && !filter_var($imageUrl, FILTER_VALIDATE_URL)) {
        $errors[] = 'Image URL is not a valid URL.';
    }

    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $imageFile = null;
    $imagePath = null;
    $mime = null;
    $file = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }
    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE Course
                 SET CourseName = :name,
                     Description = :description,
                     ImageURL = :url,
                     ImageFile = COALESCE(:image, ImageFile),
                     ImageAlt = :alt,
                     Level = :level,
                     DurationWeeks = :weeks,
                     DepartmentID = :dept
                 WHERE CourseID = :id'
            );
            $stmt->execute([
                'name'        => $name,
                'description' => $description,
                'url'         => $imageUrl === '' ? null : $imageUrl,
                'image'       => $imageFile, // NULL keeps the current image
                'alt'         => $imageAlt === '' ? null : $imageAlt,
                'level'       => $level,
                'weeks'       => $weeksInt,
                'dept'        => $deptInt,
                'id'          => $id,
            ]);
            if ($imageFile !== null && !empty($record['ImageFile'])) {
                $oldPath = __DIR__ . '/uploads/'
                    . basename($record['ImageFile']);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Course - StudyNest</title>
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
    <h2>Edit Course</h2>

    <?php if ($errors): ?>
        <ul class="errors">
        <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <label for="name">Course name</label>
        <input type="text" id="name" name="name"
               value="<?= htmlspecialchars($name) ?>">

        <label for="description">Description</label>
        <textarea id="description" name="description"><?= htmlspecialchars($description) ?></textarea>

        <label for="department">Department</label>
        <select id="department" name="department">
            <option value="">Choose department</option>
            <?php foreach ($departments as $d): ?>
                <option value="<?= (int) $d['DepartmentID'] ?>"
                    <?= (string) $d['DepartmentID'] === (string) $deptId ? 'selected' : '' ?>>
                    <?= htmlspecialchars($d['DepartmentName']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="level">Level</label>
        <select id="level" name="level">
            <option value="">Choose level</option>
            <?php foreach ($levels as $l): ?>
                <option value="<?= htmlspecialchars($l) ?>"
                    <?= $level === $l ? 'selected' : '' ?>>
                    <?= htmlspecialchars($l) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="weeks">Duration (weeks)</label>
        <input type="text" id="weeks" name="weeks"
               value="<?= htmlspecialchars($weeks) ?>">

        <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
        <input type="file" id="file" name="file"
               accept="image/jpeg,image/png,image/webp">

        <label for="image_url">Image URL (optional)</label>
        <input type="text" id="image_url" name="image_url"
               value="<?= htmlspecialchars($imageUrl) ?>">

        <label for="image_alt">Image description (optional)</label>
        <input type="text" id="image_alt" name="image_alt"
               value="<?= htmlspecialchars($imageAlt) ?>">

        <button type="submit">Save changes</button>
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