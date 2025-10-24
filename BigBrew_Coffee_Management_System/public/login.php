<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'] ?? 'clerk';
    header("Location: " . ($role === 'admin' ? "admin/dashboard.php" : "pos.php"));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BigBrew Login</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<style>
body {
    background-color: #f7f3ef;
    font-family: 'Poppins', sans-serif;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    margin: 0;
}

.login-box {
    background: #fff;
    padding: 40px 30px;
    border-radius: 12px;
    box-shadow: 0 6px 15px rgba(0,0,0,0.08);
    width: 350px;
    text-align: center;
}

.login-box h1 {
    color: #3e2723;
    font-weight: 700;
    margin-bottom: 25px;
    font-size: 28px;
}

.login-box form label {
    display: block;
    text-align: left;
    color: #4e342e;
    margin-top: 15px;
    font-weight: 500;
}

.login-box input {
    width: 100%;
    padding: 10px;
    margin-top: 5px;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
    transition: border 0.3s;
}

.login-box input:focus {
    border-color: #795548;
}

.login-box button {
    margin-top: 20px;
    width: 100%;
    padding: 12px;
    background: #795548;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-weight: 500;
    transition: background 0.3s;
}

.login-box button:hover {
    background: #5d4037;
}

.msg {
    margin-top: 15px;
    min-height: 20px;
    color: #d32f2f;
    font-weight: 500;
}
</style>
</head>
<body>
<div class="login-box">
    <h1>☕ BigBrew</h1>
    <form id="loginForm">
        <label>Username
            <input type="text" name="username" required>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button type="submit">Login</button>
        <div id="msg" class="msg"></div>
    </form>
</div>

<script>
document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.target;
    const data = {
        username: form.username.value.trim(),
        password: form.password.value.trim()
    };

    try {
        const res = await fetch('api/auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const json = await res.json();
        if (json.success) {
            window.location = json.role === 'admin' ? 'admin/dashboard.php' : 'pos.php';
        } else {
            document.getElementById('msg').textContent = json.error || 'Invalid credentials';
        }
    } catch (err) {
        document.getElementById('msg').textContent = 'Connection error. Please try again.';
        console.error(err);
    }
});
</script>
</body>
</html>
