<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM Course WHERE CourseID = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$departments = $pdo->query(
    'SELECT DepartmentID, DepartmentName FROM Department ORDER BY DepartmentName'
)->fetchAll();
$levels = ['Beginner', 'Intermediate', 'Advanced'];

$errors = [];
$name = $record['CourseName'];
$description = $record['Description'] ?? '';
$imageUrl = $record['ImageURL'] ?? '';
$imageAlt = $record['ImageAlt'] ?? '';
$courseLink = $record['CourseLink'] ?? '';
$level = $record['Level'];
$weeks = (string) $record['DurationWeeks'];
$departmentId = (string) $record['DepartmentID'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $imageUrl = trim($_POST['image_url'] ?? '');
    $imageAlt = trim($_POST['image_alt'] ?? '');
    $courseLink = trim($_POST['course_link'] ?? '');
    $level = $_POST['level'] ?? '';
    $weeks = trim($_POST['weeks'] ?? '');
    $departmentId = trim($_POST['department_id'] ?? '');

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Course name is required (max 100 characters).';
    }
    if (mb_strlen($description) > 255) {
        $errors[] = 'Description must be 255 characters or fewer.';
    }
    if ($imageUrl !== '' && (mb_strlen($imageUrl) > 255 || !filter_var($imageUrl, FILTER_VALIDATE_URL))) {
        $errors[] = 'Image URL must be a valid link (max 255 characters).';
    }
    if (mb_strlen($imageAlt) > 255) {
        $errors[] = 'Image alt text must be 255 characters or fewer.';
    }
    if ($courseLink !== '' && (mb_strlen($courseLink) > 255 || !filter_var($courseLink, FILTER_VALIDATE_URL))) {
        $errors[] = 'Course link must be a valid link (max 255 characters).';
    }
    if (!in_array($level, $levels, true)) {
        $errors[] = 'Please choose a valid level.';
    }

    $weeksInt = filter_var($weeks, FILTER_VALIDATE_INT);
    if ($weeksInt === false || $weeksInt < 1 || $weeksInt > 104) {
        $errors[] = 'Duration must be a whole number from 1 to 104.';
    }

    $deptInt = filter_var($departmentId, FILTER_VALIDATE_INT);
    if ($deptInt === false || !in_array($deptInt, array_column($departments, 'DepartmentID'))) {
        $errors[] = 'Please choose a valid department.';
    }

    // ---- Secure image upload ----
    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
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
                 SET CourseName = :name, Description = :description, ImageURL = :image_url,
                     ImageFile = COALESCE(:image_file, ImageFile),
                     ImageAlt = :image_alt, CourseLink = :course_link, Level = :level,
                     DurationWeeks = :weeks, DepartmentID = :dept
                 WHERE CourseID = :id'
            );
            $stmt->execute([
                'name'        => $name,
                'description' => $description === '' ? null : $description,
                'image_url'   => $imageUrl === '' ? null : $imageUrl,
                'image_file'  => $imageFile, // NULL keeps the current image
                'image_alt'   => $imageAlt === '' ? null : $imageAlt,
                'course_link' => $courseLink === '' ? null : $courseLink,
                'level'       => $level,
                'weeks'       => $weeksInt,
                'dept'        => $deptInt,
                'id'          => $id,
            ]);

            // Remove the old file after the new one is saved
            if ($imageFile !== null && !empty($record['ImageFile'])) {
                $oldPath = __DIR__ . '/uploads/' . basename($record['ImageFile']);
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
      <li><a href="index.php">Home</a></li>
      <li><a href="add.php">Add Course</a></li>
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
      <input type="text" id="name" name="name" value="<?= htmlspecialchars($name) ?>">

      <label for="description">Description</label>
      <textarea id="description" name="description"><?= htmlspecialchars($description) ?></textarea>

      <label for="image_url">Image URL</label>
      <input type="text" id="image_url" name="image_url" value="<?= htmlspecialchars($imageUrl) ?>">

      <label for="image_alt">Image alt text</label>
      <input type="text" id="image_alt" name="image_alt" value="<?= htmlspecialchars($imageAlt) ?>">

      <label for="course_link">Course link</label>
      <input type="text" id="course_link" name="course_link" value="<?= htmlspecialchars($courseLink) ?>">

      <label for="level">Level</label>
      <select id="level" name="level">
        <option value="">-- Choose --</option>
        <?php foreach ($levels as $l): ?>
          <option value="<?= htmlspecialchars($l) ?>" <?= $level === $l ? 'selected' : '' ?>>
            <?= htmlspecialchars($l) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label for="weeks">Duration (weeks)</label>
      <input type="text" id="weeks" name="weeks" value="<?= htmlspecialchars($weeks) ?>">

      <label for="department_id">Department</label>
      <select id="department_id" name="department_id">
        <option value="">-- Choose --</option>
        <?php foreach ($departments as $d): ?>
          <option value="<?= (int) $d['DepartmentID'] ?>"
            <?= $departmentId === (string) $d['DepartmentID'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($d['DepartmentName']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
      <input type="file" id="file" name="file"
             accept="image/jpeg,image/png,image/webp">

      <button type="submit">Save changes</button>
    </form>
  </main>
</body>
</html>