<?php
session_start();
if (!isset($_SESSION['books'])) {
    $_SESSION['books'] = [
        ["id" => 1, "title" => "Laravel Basics", "author" => "Ahmed Ali", "genre" => "Technology", "year" => 2024, "pages" => 250, "image_url" => "https://covers.openlibrary.org/b/id/8739161-M.jpg"],
        ["id" => 2, "title" => "Java Programming", "author" => "Mohammed Saleh", "genre" => "Technology", "year" => 2020, "pages" => 300, "image_url" => "https://covers.openlibrary.org/b/id/8091016-M.jpg"],
        ["id" => 3, "title" => "Python Data Science", "author" => "Ali Hasan", "genre" => "Science", "year" => 2019, "pages" => 180, "image_url" => "https://covers.openlibrary.org/b/id/8739161-M.jpg"]
    ];
}

$books = &$_SESSION['books'];
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

$title = $author = $genre = $year = $pages = $image_url = "";
$errors = [];
$editMode = false;
$editId = null;

function test_input($data)
{
    $data = trim($data);
    $data = htmlspecialchars($data);
    $data = stripslashes($data);
    return $data;
}

// --- Delete Logic ---
if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['delete_id'])) {
    $deleteId = (int)$_POST['delete_id'];
    $_SESSION['books'] = array_filter($_SESSION['books'], function ($book) use ($deleteId) {
        return $book['id'] !== $deleteId;
    });
    $_SESSION['books'] = array_values($_SESSION['books']);
    $_SESSION['success'] = "Book deleted successfully!";
    header("Location: index.php");
    exit();
}

// --- Add / Update Logic ---
if ($_SERVER['REQUEST_METHOD'] === "POST" && !isset($_POST['delete_id'])) {

    $current_edit_id = $_POST['edit_id'] ?? null;

    // validation title
    if (empty($_POST['title'])) {
        $errors['title'] = "Title is required.";
    } elseif (strlen(test_input($_POST['title'])) < 3 || strlen(test_input($_POST['title'])) > 120) {
        $errors['title'] = "Title must be between 3 and 120 characters.";
    } else {
        $title = test_input($_POST['title']);
    }

    // validation author
    if (empty($_POST['author'])) {
        $errors['author'] = "Author is required.";
    } elseif (str_word_count(test_input($_POST['author'])) < 2) {
        $errors['author'] = "Author must contain at least two words.";
    } else {
        $author = test_input($_POST['author']);
    }

    // validation genre
    if (empty($_POST['genre'])) {
        $errors['genre'] = "Genre is required.";
    } elseif (!in_array(test_input($_POST['genre']), $genres)) {
        $errors['genre'] = "Please select a valid genre from the list.";
    } else {
        $genre = test_input($_POST['genre']);
    }

    // validation year
    if (empty($_POST['year'])) {
        $errors['year'] = "Year is required.";
    } elseif (strlen(test_input($_POST['year'])) != 4 || test_input($_POST['year']) > date('Y') || test_input($_POST['year']) < 1000) {
        $errors['year'] = "Year must be a 4-digit number between 1000 and current year.";
    } else {
        $year = test_input($_POST['year']);
    }

    // validation pages
    if (empty($_POST['pages'])) {
        $errors['pages'] = "Pages is required.";
    } elseif (!is_numeric(test_input($_POST['pages'])) || test_input($_POST['pages']) < 1) {
        $errors['pages'] = "Pages must be a positive integer greater than 0.";
    } else {
        $pages = test_input($_POST['pages']);
    }

    // validation image_url (optional)
    $image_url = test_input($_POST['image_url'] ?? '');
    if (!empty($image_url)) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($image_url, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $errors['image_url'] = "Image URL must end with .jpg, .jpeg, .png, or .gif";
        }
    }

    if (empty($errors)) {
        // Update existing book
        if (!empty($current_edit_id)) {
            $updateId = (int)$current_edit_id;
            foreach ($books as &$book) {
                if ($book['id'] === $updateId) {
                    $book['title']  = $title;
                    $book['author'] = $author;
                    $book['genre']   = $genre;
                    $book['year']  = (int)$year;
                    $book['pages']  = (int)$pages;
                    $book['image_url'] = $image_url;
                    break;
                }
            }
            unset($book);
            $_SESSION['success'] = "Book updated successfully!";

            // Add new book
        } else {
            $maxId = 0;
            foreach ($books as $book) {
                if ($book['id'] > $maxId) $maxId = $book['id'];
            }
            $books[] = [
                "id"  => $maxId + 1,
                "title"  => $title,
                "author" => $author,
                "genre" => $genre,
                "year" => (int)$year,
                "pages" => (int)$pages,
                "image_url" => $image_url
            ];
            $_SESSION['success'] = "Book added successfully!";
        }

        header("Location: index.php");
        exit();
    }
}

// --- Edit Mode ---
if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    foreach ($books as $book) {
        if ($book['id'] === $editId) {
            $editMode = true;
            $title = $book['title'];
            $author = $book['author'];
            $genre = $book['genre'];
            $year = $book['year'];
            $pages = $book['pages'];
            $image_url = $book['image_url'] ?? '';
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>book library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }

        .card {
            border: none;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }

        .book-cover {
            width: 50px;
            height: 70px;
            object-fit: cover;
            border-radius: 4px;
        }
    </style>
</head>

<body>
    <div class="container mt-5">
        <h2 class="text-center mb-4"> book library</h2>

        <!-- Error Alert -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                Please fix the errors below before submitting.
            </div>
        <?php endif; ?>

        <!-- Success Alert -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <div class="row">

            <div class="col-md-4">
                <div class="card p-4">
                    <h4><?= $editMode ? "Edit Book" : "Add New Book" ?></h4>
                    <hr>
                    <form action="index.php" method="POST">
                        <?php if ($editMode): ?>
                            <input type="hidden" name="edit_id" value="<?= $editId ?>">
                        <?php endif; ?>

                        <!-- Title -->
                        <div class="mb-3">
                            <label class="form-label">Book Title</label>
                            <input type="text" name="title"
                                class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                                value="<?= htmlspecialchars($title) ?>">
                            <div class="invalid-feedback"><?= $errors['title'] ?? '' ?></div>
                        </div>

                        <!-- Author -->
                        <div class="mb-3">
                            <label class="form-label">Author</label>
                            <input type="text" name="author"
                                class="form-control <?= isset($errors['author']) ? 'is-invalid' : '' ?>"
                                value="<?= htmlspecialchars($author) ?>">
                            <div class="invalid-feedback"><?= $errors['author'] ?? '' ?></div>
                        </div>

                        <!-- Genre -->
                        <div class="mb-3">
                            <label class="form-label">Genre</label>
                            <select name="genre" class="form-select <?= isset($errors['genre']) ? 'is-invalid' : '' ?>">
                                <option value="">-- Select --</option>
                                <?php foreach ($genres as $g): ?>
                                    <option value="<?= $g ?>" <?= $genre === $g ? 'selected' : '' ?>><?= $g ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= $errors['genre'] ?? '' ?></div>
                        </div>

                        <!-- Year  -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Year</label>
                                <input type="number" name="year"
                                    class="form-control <?= isset($errors['year']) ? 'is-invalid' : '' ?>"
                                    value="<?= htmlspecialchars($year) ?>">
                                <div class="invalid-feedback"><?= $errors['year'] ?? '' ?></div>
                            </div>
                            <!-- Pages -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Pages</label>
                                <input type="number" name="pages"
                                    class="form-control <?= isset($errors['pages']) ? 'is-invalid' : '' ?>"
                                    value="<?= htmlspecialchars($pages) ?>">
                                <div class="invalid-feedback"><?= $errors['pages'] ?? '' ?></div>
                            </div>
                        </div>

                        <!-- Image URL -->
                        <div class="mb-3">
                            <label class="form-label">Cover Image URL <span class="text-muted">(optional)</span></label>
                            <input type="text" name="image_url"
                                class="form-control <?= isset($errors['image_url']) ? 'is-invalid' : '' ?>"
                                placeholder="https://example.com/cover.jpg" value="<?= htmlspecialchars($image_url) ?>">
                            <div class="invalid-feedback"><?= $errors['image_url'] ?? '' ?></div>
                            <div class="form-text">Must end with .jpg, .jpeg, .png, or .gif</div>
                        </div>

                        <button type="submit" class="btn <?= $editMode ? 'btn-warning' : 'btn-primary' ?> w-100">
                            <?= $editMode ? "Update Changes" : "Save Book" ?>
                        </button>
                        <?php if ($editMode): ?>
                            <a href="index.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card p-4">
                    <h4>Book List</h4>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover table-bordered mt-3">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Cover</th>
                                    <th>Title</th>
                                    <th>Author</th>
                                    <th>Genre</th>
                                    <th>Year</th>
                                    <th>Pages</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($books)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">No books found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($books as $book): ?>
                                        <tr>
                                            <td><?= $book['id'] ?></td>
                                            <td>
                                                <?php if (!empty($book['image_url'])): ?>
                                                    <img src="<?= htmlspecialchars($book['image_url']) ?>" class="book-cover"
                                                        alt="Cover">
                                                <?php else: ?>
                                                    <span class="text-muted">No image</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><strong><?= htmlspecialchars($book['title']) ?></strong></td>
                                            <td><?= htmlspecialchars($book['author']) ?></td>
                                            <td><span
                                                    class="badge bg-info text-dark"><?= htmlspecialchars($book['genre']) ?></span>
                                            </td>
                                            <td><?= $book['year'] ?></td>
                                            <td><?= $book['pages'] ?></td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    <a href="?edit_id=<?= $book['id'] ?>"
                                                        class="btn btn-sm btn-outline-warning">Edit</a>
                                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                                        data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                        data-id="<?= $book['id'] ?>">
                                                        Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this book? This action cannot be undone.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" action="index.php">
                        <input type="hidden" name="delete_id" id="deleteBookId">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        var deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function(event) {
            var button = event.relatedTarget;
            var id = button.getAttribute('data-id');
            document.getElementById('deleteBookId').value = id;
        });
    </script>
</body>

</html>