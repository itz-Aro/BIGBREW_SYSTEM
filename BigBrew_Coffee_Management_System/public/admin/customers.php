// Placeholder for public/admin/customers.php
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
  <title>Customers - Admin</title>
  <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
  <header>
    <h2>Customers</h2>
    <div>
      <a href="dashboard.php">Dashboard</a>
      <a href="../logout.php">Logout</a>
    </div>
  </header>
  <main>
    <form id="custForm">
      <input type="hidden" name="id">
      <label>Name: <input name="name" required></label>
      <label>Phone: <input name="phone"></label>
      <label>Notes: <textarea name="notes"></textarea></label>
      <button>Save</button>
    </form>

    <div id="customers">Loading...</div>
  </main>

<script src="../assets/js/app.js"></script>
<script>
async function loadCustomers() {
  const res = await fetch('../api/customers.php');
  const j = await res.json();
  const list = j.customers || [];
  document.getElementById('customers').innerHTML = list.map(c=>`<div>
    <strong>${c.name}</strong> ${c.phone ? ' — ' + c.phone : ''}
    <button data-id="${c.id}" class="edit">Edit</button>
    <button data-id="${c.id}" class="delete">Delete</button>
  </div>`).join('');
  document.querySelectorAll('.edit').forEach(b=>{
    b.addEventListener('click', ()=> {
      const c = list.find(x=>x.id==b.dataset.id);
      const f = document.getElementById('custForm');
      f.id.value = c.id; f.name.value = c.name; f.phone.value = c.phone; f.notes.value = c.notes;
    });
  });
  document.querySelectorAll('.delete').forEach(b=>{
    b.addEventListener('click', async ()=>{
      if (!confirm('Delete customer?')) return;
      const res = await fetch('../api/customers.php', { method:'DELETE', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id:b.dataset.id})});
      const j = await res.json();
      if (j.success) loadCustomers(); else alert(j.error);
    });
  });
}

document.getElementById('custForm').addEventListener('submit', async (e)=> {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target).entries());
  const method = data.id ? 'PUT' : 'POST';
  const res = await fetch('../api/customers.php', { method, headers:{'Content-Type':'application/json'}, body:JSON.stringify(data)});
  const j = await res.json();
  if (j.success) { e.target.reset(); loadCustomers(); } else alert(j.error);
});

loadCustomers();
</script>
</body>
</html>
