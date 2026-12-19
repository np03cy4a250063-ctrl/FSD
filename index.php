<?php
  require_once 'functions.php';
  require_once 'connect.php';

  $stmt = $pdo->prepare(
    'SELECT c.CourseID, c.Title, c.Description, c.ImageURL, c.ImageAlt,
            c.Level, c.LengthWeeks, cat.CategoryName
     FROM Course c
     JOIN Category cat ON cat.CategoryID = c.CategoryID
     ORDER BY c.CourseID DESC'
  );
  $stmt->execute();
  $rows = $stmt->fetchAll();

  // Turn database rows into the same shape your functions already use
  $featuredCourses = [];
  foreach ($rows as $row) {
    $featuredCourses[] = [
      "id"          => (int) $row['CourseID'],
      "title"       => $row['Title'],
      "description" => $row['Description'] ?? '',
      "image"       => $row['ImageURL'] ?? '',
      "alt"         => $row['ImageAlt'] ?? $row['Title'],
      "category"    => [
        "Level"   => $row['Level'],
        "Length"  => (int) $row['LengthWeeks'],
        "Subject" => $row['CategoryName']
      ]
    ];
  }

  $beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");
  $courseSummaries = getCourseSummaries($featuredCourses);
  $totalWeeks      = getTotalWeeks($featuredCourses);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>StudyNest - Student Learning Resource Platform</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <!-- HEADER -->
  <header class="site-header">
    <h1>StudyNest</h1>
    <p>Learn at your pace. Resources for every student.</p>
  </header>

  <!-- NAVIGATION -->
  <nav class="main-nav">
    <ul>
      <li><a href="#home">Home</a></li>
      <li><a href="#courses">Courses</a></li>
      <li><a href="#materials">Study Materials</a></li>
      <li><a href="#media">Video &amp; Audio</a></li>
      <li><a href="#announcements">Announcements</a></li>
      <li><a href="add.php">Add Course</a></li>
    </ul>
  </nav>

  <!-- PAGE LAYOUT: main + sidebar (CSS Grid) -->
  <div class="page-layout">

    <main>

      <!-- HOME / INTRO -->
      <section id="home" class="intro">
        <figure>
          <img src="https://picsum.photos/seed/students/900/400" alt="Students studying together in a library">
          <figcaption>Students collaborating in the campus library.</figcaption>
        </figure>
        <h2>Welcome to StudyNest</h2>
        <p>StudyNest gives students one place to find courses, notes, tutorials and multimedia lessons. Pick a subject below and start learning today.</p>
      </section>

      <!-- COURSES: from the database -->
      <section id="courses">
        <h2>Popular Courses</h2>
        <div class="card-row">
          <?php if (!$featuredCourses): ?>
            <p>No records found.</p>
          <?php endif; ?>

          <?php foreach ($featuredCourses as $course): ?>
            <article class="card">
              <?php if ($course["image"] !== ''): ?>
                <img src="<?= htmlspecialchars($course["image"]) ?>" alt="<?= htmlspecialchars($course["alt"]) ?>">
              <?php endif; ?>
              <h3><?= htmlspecialchars($course["title"]) ?></h3>
              <p><?= htmlspecialchars($course["description"]) ?></p>
              <span class="tag"><?= htmlspecialchars($course["category"]["Subject"]) ?> &middot; <?= htmlspecialchars($course["category"]["Level"]) ?></span>
              <a href="#">View course</a>
              <a href="edit.php?id=<?= (int) $course["id"] ?>">Edit</a>
              <a href="delete.php?id=<?= (int) $course["id"] ?>">Delete</a>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- BEGINNER COURSES -->
      <section id="beginner">
        <h2>Beginner Courses</h2>
        <div class="card-row">
          <?php foreach ($beginnerCourses as $course): ?>
            <article class="card">
              <?php if ($course["image"] !== ''): ?>
                <img src="<?= htmlspecialchars($course["image"]) ?>" alt="<?= htmlspecialchars($course["alt"]) ?>">
              <?php endif; ?>
              <h3><?= htmlspecialchars($course["title"]) ?></h3>
              <p><?= htmlspecialchars($course["description"]) ?></p>
              <span class="tag"><?= formatDuration($course["category"]["Length"]) ?></span>
              <a href="#">View course</a>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- COURSE AT A GLANCE -->
      <section id="glance">
        <h2>Course at a glance</h2>
        <ul>
          <?php foreach ($courseSummaries as $summary): ?>
            <li><?= htmlspecialchars($summary) ?></li>
          <?php endforeach; ?>
        </ul>
      </section>

      <!-- TOTAL STUDY TIME -->
      <section id="total">
        <p class="total-time">Total study time: <?= formatDuration($totalWeeks) ?></p>
      </section>

      <!-- STUDY MATERIALS: Grid -->
      <section id="materials">
        <h2>Study Materials</h2>
        <div class="resource-grid">
          <article class="resource wide">
            <h3>Lecture Notes</h3>
            <ul>
              <li>Introduction to HTML (PDF)</li>
              <li>CSS Flexbox Cheat Sheet</li>
              <li>CSS Grid Quick Guide</li>
            </ul>
          </article>
          <article class="resource">
            <h3>Past Papers</h3>
            <ul>
              <li>2024 Mid-term</li>
              <li>2025 Final</li>
            </ul>
          </article>
          <article class="resource">
            <h3>Tutorials</h3>
            <ul>
              <li>Build a Webpage</li>
              <li>Responsive Design</li>
            </ul>
          </article>
          <article class="resource">
            <h3>Useful Links</h3>
            <ul>
              <li><a href="https://developer.mozilla.org" target="_blank">MDN Web Docs</a></li>
              <li><a href="https://www.w3schools.com" target="_blank">W3Schools</a></li>
              <li><a href="https://www.khanacademy.org" target="_blank">Khan Academy</a></li>
            </ul>
          </article>
        </div>
      </section>

      <!-- MULTIMEDIA -->
      <section id="media">
        <h2>Video &amp; Audio Lessons</h2>

        <article class="media-item">
          <h3>Video Lesson: Introduction</h3>
          <video controls poster="https://picsum.photos/seed/video/800/400">
            <source src="https://www.w3schools.com/html/mov_bbb.mp4" type="video/mp4">
            Your browser does not support the video tag.
          </video>
        </article>

        <article class="media-item">
          <h3>Audio Lesson: Study Tips Podcast</h3>
          <audio controls>
            <source src="https://www.w3schools.com/html/horse.ogg" type="audio/ogg">
            <source src="https://www.w3schools.com/html/horse.mp3" type="audio/mpeg">
            Your browser does not support the audio element.
          </audio>
        </article>
      </section>

    </main>

    <!-- SIDEBAR -->
    <aside>
      <section id="announcements" class="side-box">
        <h2>Announcements</h2>
        <ul>
          <li>New Web Development module added.</li>
          <li>Mid-term revision week starts Monday.</li>
          <li>Library open until 8 PM.</li>
        </ul>
      </section>

      <section class="side-box">
        <h2>Quick Links</h2>
        <ul>
          <li><a href="#courses">Browse courses</a></li>
          <li><a href="#materials">Download notes</a></li>
          <li><a href="#media">Watch lessons</a></li>
        </ul>
      </section>

      <section class="side-box">
        <h2>Study Tip</h2>
        <img src="https://picsum.photos/seed/tip/300/180" alt="Notebook and pen on a desk">
        <p>Study in 25-minute blocks, then take a 5-minute break.</p>
      </section>
    </aside>

  </div>

  <!-- FOOTER: Grid -->
  <footer>
    <div class="footer-grid">
      <div>
        <h3>StudyNest</h3>
        <p>Free learning resources for students.</p>
      </div>
      <div>
        <h3>Explore</h3>
        <ul>
          <li><a href="#courses">Courses</a></li>
          <li><a href="#materials">Materials</a></li>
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