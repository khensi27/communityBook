<?php

require_once 'includes/db.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$errors  = [];
$success = '';

$categories = $conn->query("SELECT * FROM categories ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title       = sanitize($conn, $_POST['title'] ?? '');
    $description = sanitize($conn, $_POST['description'] ?? '');
    $price       = floatval($_POST['price'] ?? 0);
    $condition   = sanitize($conn, $_POST['condition'] ?? '');
    $category_id = intval($_POST['category'] ?? 0);
    $institution = sanitize($conn, $_POST['institution'] ?? '');
    $module_code = sanitize($conn, $_POST['module_code'] ?? '');
    $edition     = sanitize($conn, $_POST['edition'] ?? '');
    $seller_id   = $_SESSION['user_id'];
 
    if (empty($title))     $errors[] = "Title is required.";
    if ($price <= 0)       $errors[] = "Price must be greater than R0.";
    if ($category_id <= 0) $errors[] = "Please select a category.";
    if (empty($condition)) $errors[] = "Please select a condition.";

    if (empty($errors)) {

        $stmt = $conn->prepare(
            "INSERT INTO listings
             (seller_id, category_id, title, description, price, `condition`, institution, module_code, edition)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param("iissdssss",
            $seller_id, $category_id, $title, $description,
            $price, $condition, $institution, $module_code, $edition
        );

        if ($stmt->execute()) {

            $listing_id = $conn->insert_id;

            if (!empty($_FILES['images']['name'][0])) {

                $uploadDir = 'uploads/books/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $isPrimary = 1; 

                foreach ($_FILES['images']['tmp_name'] as $i => $tmpFile) {

                    if ($_FILES['images']['error'][$i] !== 0) continue;

                    $ext     = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
                    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                    $size    = $_FILES['images']['size'][$i];

                    if (in_array($ext, $allowed) && $size < 5000000) {

                        $filename = uniqid('book_') . '.' . $ext;
                        $destPath = $uploadDir . $filename;

                        if (move_uploaded_file($tmpFile, $destPath)) {

                            $imgStmt = $conn->prepare(
                                "INSERT INTO listing_images (listing_id, image_path, is_primary)
                                 VALUES (?, ?, ?)"
                            );
                            $imgStmt->bind_param("isi", $listing_id, $destPath, $isPrimary);
                            $imgStmt->execute();
                            $imgStmt->close();

                            $isPrimary = 0;
                        }
                    }
                }
            }

            redirect("listing.php?id=$listing_id");

        } else {
            $errors[] = "Something went wrong. Please try again.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sell a Book | Community Books</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/create-list.css">
</head>
<body>

    <nav class="navbar">
        <div class="logo">📚 CommunityBooks</div>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="browser.php">Browse</a>
            <a href="create-list.php">Sell</a>
            <a href="cart.php">Cart</a>
            <a href="logout.php" class="btn-login">Logout</a>
        </div>
    </nav>

    <div class="page-wrapper">
        <div class="form-card">

            <div class="card-header">
                <h1>Create a New Listing</h1>
                <p>Fill in the details below to list your book or resource</p>
            </div>

            <form class="listing-form" action="create-list.php"
                  method="POST" enctype="multipart/form-data">

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($errors as $e): ?>
                                <li><?= $e ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="form-section">
                    <div class="section-title">Book Details</div>

                    <div class="form-group full-width">
                        <label>Book / Item Title *</label>
                        <input type="text" name="title"
                               value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                               placeholder="e.g. Computer Science: An Overview (3rd Edition)"
                               required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category" required>
                                <option value="">-- Select Category --</option>
                                <?php
                                $categories->data_seek(0);
                                while ($cat = $categories->fetch_assoc()):
                                ?>
                                    <option value="<?= $cat['category_id'] ?>"
                                        <?= (($_POST['category'] ?? '') == $cat['category_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Condition *</label>
                            <select name="condition" required>
                                <option value="">-- Select Condition --</option>
                                <?php foreach (['new'=>'New','like_new'=>'Like New','good'=>'Good','fair'=>'Fair','poor'=>'Poor'] as $v=>$l): ?>
                                    <option value="<?= $v ?>"
                                        <?= (($_POST['condition'] ?? '') === $v) ? 'selected' : '' ?>>
                                        <?= $l ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Price (R) *</label>
                            <input type="number" name="price" min="1" step="0.01"
                                   value="<?= htmlspecialchars($_POST['price'] ?? '') ?>"
                                   placeholder="e.g. 150" required>
                        </div>
                        <div class="form-group">
                            <label>Institution</label>
                            <input type="text" name="institution"
                                   value="<?= htmlspecialchars($_POST['institution'] ?? '') ?>"
                                   placeholder="e.g. Eduvos, Wits">
                        </div>
                        <div class="form-group">
                            <label>Module Code</label>
                            <input type="text" name="module_code"
                                   value="<?= htmlspecialchars($_POST['module_code'] ?? '') ?>"
                                   placeholder="e.g. ITECA3-12">
                        </div>
                    </div>

                    <div class="form-group full-width">
                        <label>Edition</label>
                        <input type="text" name="edition"
                               value="<?= htmlspecialchars($_POST['edition'] ?? '') ?>"
                               placeholder="e.g. 3rd Edition">
                    </div>

                    <div class="form-group full-width">
                        <label>Description</label>
                        <textarea name="description" rows="4"
                                  placeholder="Describe the book — highlights, condition details, reason for selling..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                        <small class="char-count">
                            <span id="char-count">0</span> / 500 characters
                        </small>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-title">Book Images</div>
                    <div class="form-group full-width">
                        <label>Upload Images (max 5)</label>
                        <div class="upload-area" id="upload-area">
                            <div class="upload-icon">📷</div>
                            <div class="upload-text">Click to select or drag &amp; drop</div>
                            <div class="upload-hint">JPG, PNG, WEBP — max 5MB each</div>
                            <input type="file" id="images" name="images[]"
                                   accept="image/*" multiple hidden>
                        </div>
                        <div class="image-preview" id="image-preview"></div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="index.php" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-publish"> Publish Listing</button>
                </div>

            </form>
        </div>
    </div>

    <footer class="footer">
        © Copyrights: 2026 </> Coded by Khensy
    </footer>

    <script src="js/create-list.js"></script>
</body>
</html>