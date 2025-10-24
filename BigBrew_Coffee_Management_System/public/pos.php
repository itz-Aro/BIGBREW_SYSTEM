<?php
session_start();
require_once __DIR__ . '/../src/db.php';

// ✅ Only admin or clerk can access
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'clerk'])) {
    header('Location: login.php');
    exit;
}

$pdo = get_db();
$stmt = $pdo->query("SELECT * FROM products ORDER BY id ASC");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>BigBrew POS</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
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
      margin-bottom: 25px;
    }

    h1 {
      color: #3e2723;
      font-weight: 700;
      font-size: 28px;
    }

    .logout, .dashboard {
      background: #6c757d;
      color: white;
      border: none;
      border-radius: 6px;
      padding: 8px 15px;
      font-weight: 500;
      margin-left: 5px;
    }

    .dashboard {
      background: #5d4037;
    }

    .dashboard:hover {
      background: #4e342e;
    }

    .product-list {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
      gap: 20px;
      margin-bottom: 40px;
    }

    .product {
      background: white;
      border-radius: 10px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      text-align: center;
      padding: 15px;
      transition: all 0.3s ease;
    }

    .product:hover {
      transform: translateY(-5px);
      box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    }

    .product h3 {
      color: #4e342e;
      font-size: 18px;
      margin-bottom: 8px;
    }

    .product p {
      color: #5d4037;
      font-size: 16px;
      margin-bottom: 10px;
    }

    .product button {
      background: #795548;
      color: white;
      border: none;
      padding: 8px 12px;
      border-radius: 6px;
      cursor: pointer;
      transition: 0.3s;
    }

    .product button:hover {
      background: #5d4037;
    }

    .cart {
      background: #ffffff;
      border-radius: 10px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      padding: 20px;
    }

    .cart h2 {
      color: #3e2723;
      font-weight: 600;
      margin-bottom: 15px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 15px;
    }

    th {
      background: #6d4c41;
      color: white;
      padding: 10px;
      text-align: center;
    }

    td {
      text-align: center;
      padding: 10px;
      border-bottom: 1px solid #ddd;
      color: #3e2723;
    }

    tfoot td {
      font-weight: bold;
    }

    .btn-clear {
      background: #d32f2f;
      color: white;
      border: none;
      border-radius: 6px;
      padding: 10px 15px;
      margin-right: 10px;
    }

    .btn-clear:hover {
      background: #b71c1c;
    }

    .btn-checkout {
      background: #388e3c;
      color: white;
      border: none;
      border-radius: 6px;
      padding: 10px 15px;
    }

    .btn-checkout:hover {
      background: #2e7d32;
    }

    .btn-remove {
      background: #e64a19;
      border: none;
      color: white;
      padding: 5px 8px;
      border-radius: 4px;
      cursor: pointer;
    }

    .btn-remove:hover {
      background: #bf360c;
    }
  </style>
</head>
<body>

<header>
  <h1>☕ BigBrew POS System</h1>
  <div>
    <?php if ($_SESSION['user']['role'] === 'admin'): ?>
      <button class="dashboard" onclick="window.location.href='admin/dashboard.php'">Dashboard</button>
    <?php endif; ?>
    <button class="logout" onclick="logoutUser()">Logout</button>
  </div>
</header>

<main>
  <div class="product-list" id="productList">
    <?php foreach ($products as $p): ?>
      <div class="product">
        <h3><?= htmlspecialchars($p['name']) ?></h3>
        <p>₱<?= number_format((float)$p['price'], 2) ?></p>
        <button onclick="addToCart(<?= $p['id'] ?>, '<?= htmlspecialchars($p['name']) ?>', <?= (float)$p['price'] ?>)">Add to Cart</button>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="cart">
    <h2>🛒 Current Order</h2>
    <table id="cartTable">
      <thead>
        <tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th><th>Action</th></tr>
      </thead>
      <tbody></tbody>
      <tfoot>
        <tr><td colspan="3">Total</td><td id="total">₱0.00</td><td></td></tr>
      </tfoot>
    </table>
    <button class="btn-clear" onclick="clearCart()">Clear</button>
    <button class="btn-checkout" onclick="checkout()">Checkout</button>
  </div>
</main>

<script>
  let cart = [];

  function addToCart(id, name, price) {
    const existing = cart.find(item => item.id === id);
    if (existing) {
      existing.qty++;
    } else {
      cart.push({id, name, price, qty: 1});
    }
    renderCart();
  }

  function removeFromCart(id) {
    cart = cart.filter(item => item.id !== id);
    renderCart();
  }

  function clearCart() {
    if (confirm('Clear all items?')) {
      cart = [];
      renderCart();
    }
  }

  function renderCart() {
    const tbody = document.querySelector('#cartTable tbody');
    tbody.innerHTML = '';
    let total = 0;
    cart.forEach(item => {
      const tr = document.createElement('tr');
      const subtotal = item.price * item.qty;
      total += subtotal;
      tr.innerHTML = `
        <td>${item.name}</td>
        <td>${item.qty}</td>
        <td>₱${item.price.toFixed(2)}</td>
        <td>₱${subtotal.toFixed(2)}</td>
        <td><button class="btn-remove" onclick="removeFromCart(${item.id})">X</button></td>
      `;
      tbody.appendChild(tr);
    });
    document.getElementById('total').textContent = '₱' + total.toFixed(2);
  }

  async function checkout() {
  if (cart.length === 0) return alert('Cart is empty.');

  const total = cart.reduce((sum, i) => sum + i.price * i.qty, 0);

  const confirmCheckout = confirm(`Proceed with checkout?\nTotal: ₱${total.toFixed(2)}`);
  if (!confirmCheckout) return;

  try {
    const res = await fetch('api/add_sale.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ cart, total })
    });

    const data = await res.json();

    if (data.success) {
      alert(`✅ Sale recorded successfully!\nTotal: ₱${total.toFixed(2)}`);
      cart = [];
      renderCart();
    } else {
      alert('❌ Failed to record sale: ' + (data.error || 'Unknown error'));
    }
  } catch (err) {
    console.error(err);
    alert('⚠️ Connection error while saving sale.');
  }
}


  async function logoutUser() {
    await fetch('api/auth.php', { method: 'DELETE' });
    window.location = 'login.php';
  }
</script>

</body>
</html>
