<?php
session_start();
require_once __DIR__ . '/../../src/db.php';

// Only admin can access
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$pdo = get_db();
$id = $_GET['id'] ?? null;
$product = null;

// If editing existing product
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) {
        die("Product not found.");
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $price = (float)($_POST['price'] ?? 0);

    if ($name === '' || $price <= 0) {
        $error = "Please fill all fields correctly.";
    } else {
        if ($id) {
            // Update existing product
            $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ? WHERE id = ?");
            $stmt->execute([$name, $price, $id]);
            $success = "Product updated successfully!";
        } else {
            // Insert new product
            $stmt = $pdo->prepare("INSERT INTO products (name, price) VALUES (?, ?)");
            $stmt->execute([$name, $price]);
            $success = "New product added successfully!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?= $id ? 'Edit Product' : 'Add Product' ?> | BigBrew Coffee</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <style>
    body {
      background-color: #f7f3ef;
      font-family: 'Poppins', sans-serif;
      padding: 20px;
    }

    .container {
      max-width: 600px;
      margin: 60px auto;
      background: white;
      border-radius: 15px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
      padding: 30px;
    }

    h2 {
      color: #3e2723;
      text-align: center;
      margin-bottom: 25px;
      font-weight: 700;
    }

    label {
      color: #4e342e;
      font-weight: 500;
    }

    .form-control {
      border-radius: 8px;
      padding: 10px;
    }

    .btn-submit {
      background: #795548;
      color: white;
      border: none;
      padding: 10px 15px;
      border-radius: 8px;
      width: 100%;
      font-weight: 500;
      margin-top: 15px;
      transition: 0.3s;
    }

    .btn-submit:hover {
      background: #5d4037;
    }

    .btn-back {
      background: #6c757d;
      color: white;
      border: none;
      border-radius: 8px;
      width: 100%;
      padding: 10px;
      margin-top: 10px;
      transition: 0.3s;
    }

    .btn-back:hover {
      background: #5a6268;
    }

    .alert {
      margin-top: 10px;
    }
  </style>
</head>
<body>

<div class="container">
  <h2><?= $id ? '✏️ Edit Product' : '➕ Add New Product' ?></h2>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <?php if (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <form method="post">
    <div class="mb-3">
      <label for="name" class="form-label">Product Name</label>
      <input type="text" class="form-control" id="name" name="name" required
             value="<?= htmlspecialchars($product['name'] ?? '') ?>">
    </div>

    <div class="mb-3">
      <label for="price" class="form-label">Price (₱)</label>
      <input type="number" step="0.01" min="1" class="form-control" id="price" name="price" required
             value="<?= htmlspecialchars($product['price'] ?? '') ?>">
    </div>

    <button type="submit" class="btn-submit"><?= $id ? 'Update Product' : 'Add Product' ?></button>
    <button type="button" class="btn-back" onclick="window.location.href='dashboard.php'">← Back to Dashboard</button>
  </form>
</div>

</body>
</html>
