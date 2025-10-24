// Placeholder for public/kitchen.php
<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Kitchen - BigBrew</title>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
  <header>
    <h2>Kitchen Board</h2>
    <div>
      <a href="pos.php">POS</a>
      <a href="logout.php">Logout</a>
    </div>
  </header>
  <main>
    <div id="orders"></div>
  </main>

<script src="assets/js/app.js"></script>
<script>
async function fetchOrders() {
  const res = await fetch('api/orders.php?status=pending');
  const j = await res.json();
  renderOrders(j.orders || []);
}
function renderOrders(list) {
  const el = document.getElementById('orders');
  el.innerHTML = '';
  if (!list.length) { el.innerHTML = '<p>No pending orders</p>'; return; }
  list.forEach(o=>{
    const card = document.createElement('div');
    card.className = 'order-card';
    card.innerHTML = `<div><strong>${o.order_number}</strong> — ${o.status} — ${o.created_at}</div>
      <div>Items: ${o.items.map(it => `${it.qty}x ${it.name}`).join(', ')}</div>
      <div>
        <button data-id="${o.id}" data-status="preparing">Preparing</button>
        <button data-id="${o.id}" data-status="ready">Ready</button>
        <button data-id="${o.id}" data-status="completed">Complete</button>
      </div>`;
    el.appendChild(card);
  });
  el.querySelectorAll('button').forEach(b=>{
    b.addEventListener('click', async ()=> {
      const id=b.dataset.id, status=b.dataset.status;
      const res = await fetch('api/orders.php', { method:'PATCH', headers:{'Content-Type':'application/json'}, body: JSON.stringify({order_id:id,status})});
      const j = await res.json();
      if (j.success) fetchOrders();
      else alert(j.error || 'Failed');
    });
  });
}

fetchOrders();
setInterval(fetchOrders, 7000);
</script>
</body>
</html>
