<?php
declare(strict_types=1);
session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$adminName = htmlspecialchars($_SESSION['admin_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FoodHub Admin</title>
<style>
body { margin: 0; font-family: Arial, sans-serif; background: #f4f4f4; color: #333; }
.admin-navbar { background: #1f6634; color: #fff; display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 14px 24px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.12); }
.admin-navbar a, .admin-navbar span { color: #fff; text-decoration: none; font-weight: 600; }
.admin-navbar a:hover { opacity: .85; }
.admin-navbar .nav-links { display: flex; flex-wrap: wrap; gap: 12px; }
.admin-navbar .site-link { background: #fff; color: #1f6634; padding: 8px 12px; border-radius: 6px; }
.admin-user { margin-left: auto; display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
.admin-content { max-width: 1200px; width: 100%; margin: 24px auto; padding: 0 24px 40px; }
.admin-page-title { font-size: 28px; margin-bottom: 18px; color: #1f6634; }
.admin-card { background: #fff; border-radius: 10px; padding: 24px; box-shadow: 0 4px 18px rgba(0,0,0,.06); }
.admin-card form input,
.admin-card form select,
.admin-card form textarea { width: 100%; padding: 12px; margin-bottom: 16px; border: 1px solid #ccc; border-radius: 8px; font-size: 16px; }
.admin-card form button { background: #1f6634; color: #fff; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-weight: 700; }
.admin-card form button:hover { opacity: .95; }
.admin-note { margin-top: 16px; color: #1f6634; }
@media (max-width: 900px) { .admin-navbar { justify-content: center; } .admin-user { width: 100%; justify-content: center; } }
</style>
</head>
<body>
<div class="admin-navbar">
  <a href="dashboard.php" style="font-size: 18px;">FoodHub Admin</a>
  <div class="nav-links">
    <a href="dashboard.php">Dashboard</a>
    <a href="orders.php">Orders</a>
    <a href="manage_food.php">Manage Menu</a>
    <a href="manage_restaurants.php">Manage Restaurants</a>
  </div>
  <div class="admin-user">
    <span>Hi, <?php echo $adminName; ?></span>
    <a href="../foodhub/home.html" class="site-link">View Website</a>
    <a href="logout.php" class="site-link">Logout</a>
  </div>
</div>
<div class="admin-content">
