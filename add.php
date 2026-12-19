<?php
require __DIR__ . '/connect.php';

$errors = [];
$title = '';
$description = '';
$imageUrl = '';
$imageAlt = '';
$level = '';
$lengthWeeks = '';
$categoryId = '';

$levels = ['Beginner', 'Intermediate', 'Advanced'];

$categories = $pdo->query(
    'SELECT CategoryID, CategoryName FROM Category ORDER BY CategoryName'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $imageUrl = trim($_POST['image_url'] ?? '');
    $imageAlt = trim($_POST['image_alt'] ?? '');
    $level = $_POST['level'] ?? '';
    $lengthWeeks = trim($_POST['length_weeks'] ?? '');
    $categoryId = trim($_POST['category_id'] ?? '');

    if ($title === '' || mb_strlen($title) > 100) {
        $errors[] = 'Title is required and must be 100 characters or fewer.';
    }
    if (mb_strlen($description) > 255) {
        $errors[] = 'Description must be 255 characters or fewer.';
    }
    if ($imageUrl !== '' && (mb_strlen($imageUrl) > 255 || !filter_var($imageUrl, FILTER_VALIDATE_URL))) {
        $errors[] = 'Image URL must be a valid web address of 255 characters or fewer.';
    }
    if (mb_strlen($imageAlt) > 255) {
        $errors[] = 'Image description must be 255 characters or fewer.';
    }
    if (!in_array($level, $levels, true)) {
        $errors[] = 'Choose a valid level.';
    }

    $weeks = filter_var($lengthWeeks, FILTER_VALIDATE_INT);
    if ($weeks === false || $weeks < 1 || $weeks > 104) {
        $errors[] = 'Length must be a whole number of weeks between 1 and 104.';
    }

    $catId = filter_var($categoryId, FILTER_VALIDATE_INT);
    if ($catId === false || $catId < 1) {
        $errors[] = 'Choose a category.';
    } else {
        $check = $pdo->prepare('SELECT 1 FROM Category WHERE CategoryID = :id');
        $check->execute(['id' => $catId]);
        if (!$check->fetch()) {
            $errors[] = 'That category does not exist.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO Course
               (Title, Description, ImageURL, ImageAlt, Level, LengthWeeks, CategoryID)
             VALUES
               (:title, :description, :image_url, :image_alt, :level, :weeks, :category_id)'
        );
        $stmt->execute([
            'title'       => $title,
            'description' => $description === '' ? null : $description,
            'image_url'   => $imageUrl === '' ? null : $imageUrl,
            'image_alt'   => $imageAlt === '' ? null : $imageAlt,
            'level'       => $level,
            'weeks'       => $weeks,
            'category_id' => $catId,
        ]);
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Course - StudyNest</title>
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
    <h2>Add Course</h2>

    <?php if ($errors): ?>
      <ul class="errors">
        <?php foreach ($errors as $error): ?>
          <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <form method="post">
      <label for="title">Title</label>
      <input type="text" id="title" name="title" value="<?= htmlspecialchars($title) ?>">

      <label for="description">Description</label>
      <textarea id="description" name="description"><?= htmlspecialchars($description) ?></textarea>

      <label for="image_url">Image URL</label>
      <input type="text" id="image_url" name="image_url" value="<?= htmlspecialchars($imageUrl) ?>">

      <label for="image_alt">Image description</label>
      <input type="text" id="image_alt" name="image_alt" value="<?= htmlspecialchars($imageAlt) ?>">

      <label for="level">Level</label>
      <select id="level" name="level">
        <option value="">-- Choose --</option>
        <?php foreach ($levels as $l): ?>
          <option value="<?= htmlspecialchars($l) ?>" <?= $level === $l ? 'selected' : '' ?>>
            <?= htmlspecialchars($l) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label for="length_weeks">Length (weeks)</label>
      <input type="text" id="length_weeks" name="length_weeks" value="<?= htmlspecialchars($lengthWeeks) ?>">

      <label for="category_id">Category</label>
      <select id="category_id" name="category_id">
        <option value="">-- Choose --</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['CategoryID'] ?>" <?= (string) $categoryId === (string) $cat['CategoryID'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($cat['CategoryName']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <button type="submit">Add</button>
    </form>
  </main>
</body>
</html>