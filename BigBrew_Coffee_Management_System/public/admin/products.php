// Placeholder for public/admin/products.php
<?php
session_start();
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Products - Admin</title>
  <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
  <header>
    <h2>Products</h2>
    <div>
      <a href="dashboard.php">Dashboard</a>
      <a href="../logout.php">Logout</a>
    </div>
  </header>
  <main>
    <section>
      <h3>Add / Edit Product</h3>
      <form id="productForm">
        <input type="hidden" name="id" value="">
        <label>Name: <input name="name" required></label>
        <label>Category: <input name="category" required></label>
        <label>Price: <input name="base_price" type="number" step="0.01" required></label>
        <label>Description: <textarea name="description"></textarea></label>
        <label>Active: <select name="is_active"><option value="1">Yes</option><option value="0">No</option></select></label>
        <button type="submit">Save</button>
      </form>
    </section>

    <section>
      <h3>Products</h3>
      <div id="prodList">Loading...</div>
    </section>
  </main>

<script src="../assets/js/app.js"></script>
<script>
async function loadProducts() {
  const res = await fetch('../api/products.php');
  const j = await res.json();
  const list = j.products || [];
  const el = document.getElementById('prodList');
  el.innerHTML = list.map(p=>`<div>
    <strong>${p.name}</strong> (${p.category}) — ₱${parseFloat(p.base_price).toFixed(2)}
    <button data-id="${p.id}" class="edit">Edit</button>
    <button data-id="${p.id}" class="delete">Delete</button>
  </div>`).join('');
  el.querySelectorAll('.edit').forEach(b=> b.addEventListener('click', ()=> {
    const id=b.dataset.id;
    const prod = list.find(x=>x.id==id);
    const f = document.getElementById('productForm');
    f.id.value = prod.id; f.name.value = prod.name; f.category.value = prod.category; f.base_price.value = prod.base_price; f.description.value = prod.description; f.is_active.value = prod.is_active;
  }));
  el.querySelectorAll('.delete').forEach(b=> b.addEventListener('click', async ()=>{
    if (!confirm('Delete product?')) return;
    const res = await fetch('../api/products.php', { method:'DELETE', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id:b.dataset.id})});
    const j = await res.json();
    if (j.success) loadProducts(); else alert(j.error || 'Failed');
  }));
}

document.getElementById('productForm').addEventListener('submit', async (e)=> {
  e.preventDefault();
  const fd = new FormData(e.target);
  const data = Object.fromEntries(fd.entries());
  data.base_price = parseFloat(data.base_price)||0;
  const method = data.id ? 'PUT' : 'POST';
  const res = await fetch('../api/products.php', { method, headers:{'Content-Type':'application/json'}, body:JSON.stringify(data) });
  const j = await res.json();
  if (j.success) { loadProducts(); e.target.reset(); } else alert(j.error || 'Failed');
});

loadProducts();
</script>
</body>
</html>
