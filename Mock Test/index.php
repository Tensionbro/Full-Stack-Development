<?php
require_once __DIR__ . '/connect.php';
// Insert movie into database
if (isset($_POST['submit'])) {
    $title = trim($_POST['title'] ?? '');
    $rating = $_POST['rating'] ?? '';
    // Validate input
    if (
        !empty($title) &&
        filter_var($rating, FILTER_VALIDATE_INT) !== false &&
        $rating >= 1 &&
        $rating <= 5
    ) {
        // Prepared statement
        $sql = "INSERT INTO exam_movies (title, rating)
                VALUES (:title, :rating)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':title' => $title,
            ':rating' => $rating
        ]);
        // Redirect to index.php
        header("Location: index.php");
        exit();
    }
}
// Retrieve all movies
$sql = "SELECT * FROM exam_movies ORDER BY movieID DESC";
$stmt = $pdo->query($sql);
$movies = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Movie Collection</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>My Movie Collection</h1>
    <!-- Movie Form -->
    <form method="POST" action="">
        <label for="title">Movie Title:</label>
        <input
            type="text"
            id="title"
            name="title"
            placeholder="Enter movie title"
            required
        >
        <label for="rating">Rating:</label>
        <select name="rating" id="rating" required>
            <option value="">Select Rating</option>
            <option value="1">1</option>
            <option value="2">2</option>
            <option value="3">3</option>
            <option value="4">4</option>
            <option value="5">5</option>
        </select>
        <button type="submit" name="submit">
            Add Movie
        </button>
    </form>
    <!-- Display Movies -->
    <h2>Available Movies</h2>
    <div class="movie-container">
        <?php foreach ($movies as $movie): ?>
            <div class="card">
                <h3>
                    Title:
                    <?= htmlspecialchars($movie['title']) ?>
                </h3>
                <p>
                    Movie ID:
                    <?= htmlspecialchars((string)$movie['movieID']) ?>
                </p>
                <p>
                    Rating:
                    <?= htmlspecialchars((string)$movie['rating']) ?>
                </p>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
