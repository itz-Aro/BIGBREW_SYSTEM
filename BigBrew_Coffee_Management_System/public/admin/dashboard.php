<?php
session_start();
require_once __DIR__ . '/../../src/db.php';

// Only allow admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$pdo = get_db();

// Fetch products
$stmt = $pdo->query("SELECT * FROM products ORDER BY id ASC");
$products = $stmt->fetchAll();

// Fetch sales stats
$totalSales = $pdo->query("SELECT SUM(total_amount) FROM sales")->fetchColumn() ?? 0;
$totalTransactions = $pdo->query("SELECT COUNT(*) FROM sales")->fetchColumn() ?? 0;
$totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn() ?? 0;

// Fetch daily sales data (for chart)
$chartDataStmt = $pdo->query("
  SELECT DATE(date) AS sale_date, SUM(total_amount) AS total
  FROM sales
  GROUP BY DATE(date)
  ORDER BY DATE(date) ASC
");
$chartData = $chartDataStmt->fetchAll(PDO::FETCH_ASSOC);

// Convert to JSON for Chart.js
$dates = [];
$totals = [];
foreach ($chartData as $row) {
    $dates[] = $row['sale_date'];
    $totals[] = (float)$row['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard | BigBrew Coffee</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      background-color: #f7f3ef;
      font-family: 'Poppins', sans-serif;
      padding: 20px;
    }

    header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
    }

    h1 {
      color: #3e2723;
      font-weight: 700;
      font-size: 28px;
    }

    .logout, .btn-pos, .btn-add {
      border-radius: 8px;
      font-weight: 500;
      transition: 0.3s;
    }

    .logout, .btn-pos {
      background: #6c757d;
      color: #fff;
      padding: 8px 16px;
      border: none;
    }

    .logout:hover, .btn-pos:hover {
      background: #5a6268;
    }

    .btn-add {
      background: #795548;
      color: #fff;
      padding: 10px 20px;
      border: none;
    }

    .btn-add:hover {
      background: #5d4037;
    }

    .stats-container {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
      margin-bottom: 30px;
    }

    .stat-box {
      flex: 1;
      min-width: 220px;
      background: #fff;
      padding: 25px;
      border-radius: 12px;
      box-shadow: 0 6px 15px rgba(0,0,0,0.08);
      text-align: center;
      transition: transform 0.2s;
    }

    .stat-box:hover {
      transform: translateY(-3px);
    }

    .stat-box h2 {
      color: #4e342e;
      font-size: 26px;
      margin-bottom: 5px;
    }

    .stat-box p {
      color: #6d4c41;
      font-weight: 500;
      margin: 0;
    }

    .chart-container {
      background: #fff;
      padding: 25px;
      border-radius: 12px;
      box-shadow: 0 6px 15px rgba(0,0,0,0.08);
      margin-bottom: 40px;
    }

    table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0 8px;
    }

    th {
      background: #6d4c41;
      color: #fff;
      padding: 12px;
      font-size: 16px;
      border-radius: 8px 8px 0 0;
    }

    td {
      text-align: center;
      padding: 12px;
      background: #fff;
      color: #3e2723;
      border-radius: 6px;
      box-shadow: 0 3px 8px rgba(0,0,0,0.05);
      transition: transform 0.2s;
    }

    tr td:hover {
      transform: scale(1.02);
    }

    .btn-edit {
      background: #388e3c;
      color: #fff;
      border: none;
      padding: 6px 12px;
      border-radius: 6px;
      margin-right: 5px;
    }

    .btn-edit:hover {
      background: #2e7d32;
    }

    .btn-delete {
      background: #d32f2f;
      color: #fff;
      border: none;
      padding: 6px 12px;
      border-radius: 6px;
    }

    .btn-delete:hover {
      background: #b71c1c;
    }

    footer {
      text-align: center;
      margin-top: 50px;
      color: #6d4c41;
      font-weight: 500;
    }
  </style>
</head>
<body>

<header>
  <h1>☕ BigBrew Admin Dashboard</h1>
  <div>
    <button class="btn-pos" onclick="goToPOS()">Go to POS</button>
    <button class="logout" onclick="logoutUser()">Logout</button>
  </div>
</header>

<!-- Sales Status -->
<section class="stats-container">
  <div class="stat-box">
    <h2>₱<?= number_format((float)$totalSales, 2) ?></h2>
    <p>Total Sales</p>
  </div>
  <div class="stat-box">
    <h2><?= $totalTransactions ?></h2>
    <p>Total Transactions</p>
  </div>
  <div class="stat-box">
    <h2><?= $totalProducts ?></h2>
    <p>Total Products</p>
  </div>
</section>



<!-- Product List -->
<main>
  
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 style="color:#4e342e;">📋 Product List</h3>
    <div>
        <button class="btn-add" onclick="addProduct()">+ Add Product</button>
        <button class="btn-add" onclick="addAdmin()">+ Add Admin</button>
    </div>
</div>

  <div class="table-container">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Product Name</th>
          <th>Price (₱)</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td><?= htmlspecialchars((string)$p['id']) ?></td>
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td><?= number_format((float)$p['price'], 2) ?></td>
            <td>
              <button class="btn-edit" onclick="editProduct(<?= $p['id'] ?>)">Edit</button>
              <button class="btn-delete" onclick="deleteProduct(<?= $p['id'] ?>)">Delete</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>

<footer>
  <p>© <?= date('Y') ?> BigBrew Coffee Management System</p>
</footer>

<script>
  function goToPOS() {
    window.location.href = '../pos.php';
  }

 function logoutUser() {
    fetch('../api/auth.php', { method: 'DELETE' })
        .then(res => {
            if (!res.ok) throw new Error('Logout failed');
            return res.json();
        })
        .then(data => {
            if (data.success) {
                window.location.href = '../login.php';
            }
        })
        .catch(err => {
            console.error(err);
            alert('Error logging out. Please try again.');
        });
}

  function deleteProduct(id) {
  if (!confirm('Are you sure you want to delete this product?')) return;

  fetch('delete_product.php', {
    method: 'DELETE',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `id=${id}`
  })
  .then(res => {
    if (!res.ok) throw new Error('Failed to delete product');
    return res.text();
  })
  .then(() => {
    alert('Product deleted successfully');
    location.reload(); // reload table
  })
  .catch(err => {
    console.error(err);
    alert('Error deleting product');
  });
}



  function addProduct() {
    window.location.href = 'manage_product.php';
  }

  function editProduct(id) {
    window.location.href = 'manage_product.php?id=' + id;
  }

  function deleteProduct(id) {
    if (confirm('Are you sure you want to delete this product?')) {
      fetch('../api/delete_product.php?id=' + id, { method: 'DELETE' })
        .then(res => res.text())
        .then(() => location.reload());
    }
  }

  const ctx = document.getElementById('salesChart').getContext('2d');
  const salesChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: <?= json_encode($dates) ?>,
      datasets: [{
        label: 'Daily Sales (₱)',
        data: <?= json_encode($totals) ?>,
        borderColor: '#6d4c41',
        backgroundColor: 'rgba(121,85,72,0.2)',
        fill: true,
        tension: 0.3,
        borderWidth: 2,
        pointBackgroundColor: '#5d4037'
      }]
    },
    options: {
      scales: {
        y: {
          beginAtZero: true,
          ticks: { color: '#4e342e' }
        },
        x: {
          ticks: { color: '#4e342e' }
        }
      },
      plugins: {
        legend: { labels: { color: '#4e342e' } }
      }
    }
  });
</script>

</body>
</html>
