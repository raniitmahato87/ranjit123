<?php
include("../backend/conn.php");
include("header.php");
require_once __DIR__ . '/upload_helpers.php';

$message = '';
$error = '';
$editingId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $restaurantId = (int)($_POST['restaurant_id'] ?? 0);

    if ($action === 'delete' && $restaurantId > 0) {
        $stmt = $conn->prepare('DELETE FROM restaurants WHERE restaurant_id = ?');
        $stmt->bind_param('i', $restaurantId);
        $message = $stmt->execute() ? 'Restaurant deleted successfully.' : 'Could not delete restaurant. It may already have orders.';
        $stmt->close();
    }

    if ($action === 'toggle_active' && $restaurantId > 0) {
        $isActive = (int)($_POST['is_active'] ?? 0);
        $stmt = $conn->prepare('UPDATE restaurants SET is_active = ? WHERE restaurant_id = ?');
        $stmt->bind_param('ii', $isActive, $restaurantId);
        $message = $stmt->execute() ? 'Restaurant status updated successfully.' : 'Could not update restaurant status.';
        $stmt->close();
    }

    if ($action === 'save') {
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $deliveryFee = (float)($_POST['delivery_fee'] ?? 0);
        $deliveryTimeMin = (int)($_POST['delivery_time_min'] ?? 0);
        $deliveryTimeMax = (int)($_POST['delivery_time_max'] ?? 0);
        $logoImage = trim((string)($_POST['logo_image'] ?? ''));
        $coverImage = trim((string)($_POST['cover_image'] ?? ''));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $uploadedLogo = uploadAdminImage('logo_file', 'restaurant-logos', 'restaurant-logo', $error);
        if ($uploadedLogo !== null) {
            $logoImage = $uploadedLogo;
        }

        if ($error === '') {
            $uploadedCover = uploadAdminImage('cover_file', 'restaurant-covers', 'restaurant-cover', $error);
            if ($uploadedCover !== null) {
                $coverImage = $uploadedCover;
            }
        }

        if ($name === '' || $phone === '' || $address === '' || $city === '') {
            $error = 'Restaurant name, phone, address, and city are required.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid restaurant email.';
        } elseif ($deliveryFee < 0 || $deliveryTimeMin <= 0 || $deliveryTimeMax <= 0 || $deliveryTimeMax < $deliveryTimeMin) {
            $error = 'Delivery fee and delivery time must be valid.';
        } elseif ($restaurantId > 0) {
            $stmt = $conn->prepare('
                UPDATE restaurants
                SET name = ?, description = ?, phone = ?, email = ?, address = ?, city = ?,
                    delivery_fee = ?, delivery_time_min = ?, delivery_time_max = ?,
                    logo_image = ?, cover_image = ?, is_active = ?
                WHERE restaurant_id = ?
            ');
            $stmt->bind_param(
                'ssssssdiissii',
                $name,
                $description,
                $phone,
                $email,
                $address,
                $city,
                $deliveryFee,
                $deliveryTimeMin,
                $deliveryTimeMax,
                $logoImage,
                $coverImage,
                $isActive,
                $restaurantId
            );
            $message = $stmt->execute() ? 'Restaurant updated successfully.' : 'Could not update restaurant.';
            $stmt->close();
            if ($message) {
                $editingId = 0;
            }
        } else {
            $stmt = $conn->prepare('
                INSERT INTO restaurants (
                    name, description, phone, email, address, city, delivery_fee,
                    delivery_time_min, delivery_time_max, logo_image, cover_image, is_active
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->bind_param(
                'ssssssdiissi',
                $name,
                $description,
                $phone,
                $email,
                $address,
                $city,
                $deliveryFee,
                $deliveryTimeMin,
                $deliveryTimeMax,
                $logoImage,
                $coverImage,
                $isActive
            );
            $message = $stmt->execute() ? 'Restaurant added successfully.' : 'Could not add restaurant.';
            $stmt->close();
        }
    }
}

$editingRestaurant = null;
if ($editingId > 0) {
    $stmt = $conn->prepare('SELECT * FROM restaurants WHERE restaurant_id = ?');
    $stmt->bind_param('i', $editingId);
    $stmt->execute();
    $editingRestaurant = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$restaurants = $conn->query('
    SELECT restaurant_id, name, description, phone, email, address, city, delivery_fee,
           delivery_time_min, delivery_time_max, logo_image, cover_image, rating,
           total_reviews, is_active
    FROM restaurants
    ORDER BY is_active DESC, restaurant_id DESC
');
?>

<style>
.restaurant-admin-grid { display: grid; grid-template-columns: 380px minmax(0, 1fr); gap: 20px; align-items: start; }
.restaurant-table { width: 100%; border-collapse: collapse; }
.restaurant-table th,
.restaurant-table td { padding: 12px; border-bottom: 1px solid #e6e6e6; text-align: left; vertical-align: top; }
.restaurant-table th { background: #f5f8f6; color: #1f6634; }
.restaurant-thumb { width: 74px; height: 74px; border-radius: 8px; object-fit: cover; border: 1px solid #eee; background: #fafafa; }
.restaurant-cover { width: 120px; height: 74px; border-radius: 8px; object-fit: cover; border: 1px solid #eee; background: #fafafa; }
.restaurant-media { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 8px; }
.inline-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.inline-actions form { margin: 0; }
.inline-actions a,
.inline-actions button { padding: 8px 10px; border-radius: 6px; border: 0; text-decoration: none; color: #fff; font-weight: 700; cursor: pointer; }
.inline-actions a,
.btn-green { background: #1f6634; }
.btn-gray { background: #555 !important; }
.btn-red { background: #b02a37 !important; }
.pill { display: inline-block; padding: 4px 8px; border-radius: 999px; background: #eee; font-size: 12px; font-weight: 700; }
.pill-live { background: #d4edda; color: #155724; }
.pill-hidden { background: #f8d7da; color: #721c24; }
.form-note { color:#666; font-size:13px; margin: -8px 0 14px; }
.checkbox-line { display: flex; gap: 8px; align-items: center; margin-bottom: 16px; font-weight: 700; }
.admin-alert { padding: 12px; border-radius: 8px; margin-bottom: 16px; }
.admin-alert.ok { background: #d4edda; color: #155724; }
.admin-alert.error { background: #f8d7da; color: #721c24; }
@media (max-width: 1050px) { .restaurant-admin-grid { grid-template-columns: 1fr; } }
</style>

<h1 class="admin-page-title">Manage Restaurants</h1>

<?php if ($message): ?><div class="admin-alert ok"><?php echo h($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="admin-alert error"><?php echo h($error); ?></div><?php endif; ?>

<div class="restaurant-admin-grid">
    <div class="admin-card">
        <h2><?php echo $editingRestaurant ? 'Edit Restaurant' : 'Add Restaurant'; ?></h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="restaurant_id" value="<?php echo h($editingRestaurant['restaurant_id'] ?? 0); ?>">

            <input name="name" placeholder="Restaurant name" value="<?php echo h($editingRestaurant['name'] ?? ''); ?>" required>
            <textarea name="description" placeholder="Description" rows="4"><?php echo h($editingRestaurant['description'] ?? ''); ?></textarea>
            <input name="phone" placeholder="Phone number" value="<?php echo h($editingRestaurant['phone'] ?? ''); ?>" required>
            <input name="email" type="email" placeholder="Email optional" value="<?php echo h($editingRestaurant['email'] ?? ''); ?>">
            <input name="address" placeholder="Address" value="<?php echo h($editingRestaurant['address'] ?? ''); ?>" required>
            <input name="city" placeholder="City" value="<?php echo h($editingRestaurant['city'] ?? 'Butwal'); ?>" required>
            <input name="delivery_fee" type="number" min="0" step="0.01" placeholder="Delivery fee" value="<?php echo h($editingRestaurant['delivery_fee'] ?? '50'); ?>" required>
            <input name="delivery_time_min" type="number" min="1" placeholder="Minimum delivery time" value="<?php echo h($editingRestaurant['delivery_time_min'] ?? '30'); ?>" required>
            <input name="delivery_time_max" type="number" min="1" placeholder="Maximum delivery time" value="<?php echo h($editingRestaurant['delivery_time_max'] ?? '60'); ?>" required>

            <input type="file" name="logo_file" accept="image/*">
            <div class="form-note">Logo image for restaurant cards.</div>
            <input name="logo_image" placeholder="Logo path or URL" value="<?php echo h($editingRestaurant['logo_image'] ?? ''); ?>">

            <input type="file" name="cover_file" accept="image/*">
            <div class="form-note">Cover image for restaurant detail pages.</div>
            <input name="cover_image" placeholder="Cover path or URL" value="<?php echo h($editingRestaurant['cover_image'] ?? ''); ?>">

            <label class="checkbox-line">
                <input type="checkbox" name="is_active" <?php echo (int)($editingRestaurant['is_active'] ?? 1) === 1 ? 'checked' : ''; ?>>
                Active restaurant
            </label>

            <button type="submit"><?php echo $editingRestaurant ? 'Update Restaurant' : 'Add Restaurant'; ?></button>
            <?php if ($editingRestaurant): ?>
                <a href="manage_restaurants.php" style="margin-left: 10px; color: #1f6634; font-weight: 700;">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="admin-card">
        <h2>Current Restaurants</h2>
        <table class="restaurant-table">
            <thead>
                <tr>
                    <th>Restaurant</th>
                    <th>Delivery</th>
                    <th>Status</th>
                    <th>Manage</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($restaurants && $restaurants->num_rows > 0): ?>
                    <?php while ($r = $restaurants->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong>#<?php echo (int)$r['restaurant_id']; ?> <?php echo h($r['name']); ?></strong><br>
                                <span><?php echo h($r['description']); ?></span><br>
                                <span style="color:#666;"><?php echo h($r['address']); ?>, <?php echo h($r['city']); ?></span><br>
                                <span style="color:#666;"><?php echo h($r['phone']); ?> <?php echo $r['email'] ? ' / ' . h($r['email']) : ''; ?></span>
                                <div class="restaurant-media">
                                    <img class="restaurant-thumb" src="<?php echo h(adminAssetSrc($r['logo_image'])); ?>" alt="<?php echo h($r['name']); ?> logo">
                                    <img class="restaurant-cover" src="<?php echo h(adminAssetSrc($r['cover_image'])); ?>" alt="<?php echo h($r['name']); ?> cover">
                                </div>
                            </td>
                            <td>
                                Rs. <?php echo h(number_format((float)$r['delivery_fee'], 2)); ?><br>
                                <?php echo (int)$r['delivery_time_min']; ?>-<?php echo (int)$r['delivery_time_max']; ?> min<br>
                                <span style="color:#666;">Rating <?php echo h($r['rating']); ?> (<?php echo (int)$r['total_reviews']; ?>)</span>
                            </td>
                            <td>
                                <span class="pill <?php echo (int)$r['is_active'] === 1 ? 'pill-live' : 'pill-hidden'; ?>">
                                    <?php echo (int)$r['is_active'] === 1 ? 'Active' : 'Hidden'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="inline-actions">
                                    <a href="manage_restaurants.php?edit=<?php echo (int)$r['restaurant_id']; ?>">Edit</a>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="toggle_active">
                                        <input type="hidden" name="restaurant_id" value="<?php echo (int)$r['restaurant_id']; ?>">
                                        <input type="hidden" name="is_active" value="<?php echo (int)$r['is_active'] === 1 ? 0 : 1; ?>">
                                        <button class="btn-gray" type="submit"><?php echo (int)$r['is_active'] === 1 ? 'Hide' : 'Show'; ?></button>
                                    </form>
                                    <form method="POST" onsubmit="return confirm('Delete this restaurant? Use Hide if it has real orders.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="restaurant_id" value="<?php echo (int)$r['restaurant_id']; ?>">
                                        <button class="btn-red" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4">No restaurants found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include("footer.php"); ?>
