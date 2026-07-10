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

function fetchOptions(mysqli $conn, string $table, string $idColumn): array {
    $items = [];
    $result = $conn->query("SELECT $idColumn, name FROM $table ORDER BY name");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
    }
    return $items;
}

$restaurants = fetchOptions($conn, 'restaurants', 'restaurant_id');
$categories = fetchOptions($conn, 'categories', 'category_id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $foodId = (int)($_POST['food_id'] ?? 0);
        if ($foodId > 0) {
            $stmt = $conn->prepare('DELETE FROM foods WHERE food_id = ?');
            $stmt->bind_param('i', $foodId);
            $message = $stmt->execute() ? 'Menu item deleted successfully.' : 'Could not delete menu item.';
            $stmt->close();
        }
    }

    if ($action === 'save') {
        $foodId = (int)($_POST['food_id'] ?? 0);
        $restaurantId = (int)($_POST['restaurant_id'] ?? 0);
        $categoryIdValue = trim((string)($_POST['category_id'] ?? ''));
        $categoryId = $categoryIdValue === '' ? null : (int)$categoryIdValue;
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $price = (float)($_POST['price'] ?? 0);
        $discountPriceValue = trim((string)($_POST['discount_price'] ?? ''));
        $discountPrice = $discountPriceValue === '' ? null : (float)$discountPriceValue;
        $image = trim((string)($_POST['image'] ?? ''));

        $uploadedImage = uploadAdminImage('image_file', 'food-images', 'food', $error);
        if ($uploadedImage !== null) {
            $image = $uploadedImage;
        }
        $isVegetarian = isset($_POST['is_vegetarian']) ? 1 : 0;
        $isVegan = isset($_POST['is_vegan']) ? 1 : 0;
        $isSpicy = isset($_POST['is_spicy']) ? 1 : 0;
        $availability = isset($_POST['availability']) ? 1 : 0;

        if ($restaurantId <= 0 || $name === '' || $price <= 0) {
            $error = 'Restaurant, item name, and price are required.';
        } elseif ($error === '' && $foodId > 0) {
            $stmt = $conn->prepare('
                UPDATE foods
                SET restaurant_id = ?, category_id = ?, name = ?, description = ?, price = ?,
                    discount_price = ?, image = ?, is_vegetarian = ?, is_vegan = ?, is_spicy = ?, availability = ?
                WHERE food_id = ?
            ');
            $stmt->bind_param(
                'iissddsiiiii',
                $restaurantId,
                $categoryId,
                $name,
                $description,
                $price,
                $discountPrice,
                $image,
                $isVegetarian,
                $isVegan,
                $isSpicy,
                $availability,
                $foodId
            );
            $message = $stmt->execute() ? 'Menu item updated successfully.' : 'Could not update menu item.';
            $stmt->close();
            $editingId = 0;
        } elseif ($error === '') {
            $stmt = $conn->prepare('
                INSERT INTO foods (
                    restaurant_id, category_id, name, description, price, discount_price, image,
                    is_vegetarian, is_vegan, is_spicy, availability
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->bind_param(
                'iissddsiiii',
                $restaurantId,
                $categoryId,
                $name,
                $description,
                $price,
                $discountPrice,
                $image,
                $isVegetarian,
                $isVegan,
                $isSpicy,
                $availability
            );
            $message = $stmt->execute() ? 'Menu item added successfully.' : 'Could not add menu item.';
            $stmt->close();
        }
    }
}

$editingItem = null;
if ($editingId > 0) {
    $stmt = $conn->prepare('SELECT * FROM foods WHERE food_id = ?');
    $stmt->bind_param('i', $editingId);
    $stmt->execute();
    $editingItem = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$foods = $conn->query('
    SELECT f.food_id, f.name, f.description, f.price, f.discount_price, f.image,
           f.is_vegetarian, f.is_vegan, f.is_spicy, f.availability,
           r.name AS restaurant_name, c.name AS category_name
    FROM foods f
    JOIN restaurants r ON f.restaurant_id = r.restaurant_id
    LEFT JOIN categories c ON f.category_id = c.category_id
    ORDER BY f.updated_at DESC, f.food_id DESC
');
?>

<style>
.admin-grid { display: grid; grid-template-columns: 380px minmax(0, 1fr); gap: 20px; align-items: start; }
.menu-table { width: 100%; border-collapse: collapse; }
.menu-table th, .menu-table td { padding: 12px; border-bottom: 1px solid #e6e6e6; text-align: left; vertical-align: top; }
.menu-table th { background: #f5f8f6; color: #1f6634; }
.menu-flags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
.pill { display: inline-block; padding: 4px 8px; border-radius: 999px; background: #eee; font-size: 12px; font-weight: 700; }
.pill-live { background: #d4edda; color: #155724; }
.pill-hidden { background: #f8d7da; color: #721c24; }
.inline-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.inline-actions a, .inline-actions button { padding: 8px 10px; border-radius: 6px; border: 0; text-decoration: none; color: #fff; font-weight: 700; cursor: pointer; }
.inline-actions a { background: #1f6634; }
.inline-actions button { background: #b02a37; }
.checkbox-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 16px; }
.checkbox-row label { display: flex; gap: 8px; align-items: center; font-weight: 700; }
.admin-alert { padding: 12px; border-radius: 8px; margin-bottom: 16px; }
.admin-alert.ok { background: #d4edda; color: #155724; }
.admin-alert.error { background: #f8d7da; color: #721c24; }
@media (max-width: 1000px) { .admin-grid { grid-template-columns: 1fr; } }
</style>

<h1 class="admin-page-title">Manage Menu Items</h1>

<?php if ($message): ?><div class="admin-alert ok"><?php echo h($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="admin-alert error"><?php echo h($error); ?></div><?php endif; ?>

<div class="admin-grid">
    <div class="admin-card">
        <h2><?php echo $editingItem ? 'Edit Menu Item' : 'Add Menu Item'; ?></h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="food_id" value="<?php echo h($editingItem['food_id'] ?? 0); ?>">

            <select name="restaurant_id" required>
                <option value="">Select restaurant</option>
                <?php foreach ($restaurants as $restaurant): ?>
                    <option value="<?php echo (int)$restaurant['restaurant_id']; ?>" <?php echo (int)($editingItem['restaurant_id'] ?? 0) === (int)$restaurant['restaurant_id'] ? 'selected' : ''; ?>>
                        <?php echo h($restaurant['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="category_id">
                <option value="">No category</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo (int)$category['category_id']; ?>" <?php echo (int)($editingItem['category_id'] ?? 0) === (int)$category['category_id'] ? 'selected' : ''; ?>>
                        <?php echo h($category['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input name="name" placeholder="Food name" value="<?php echo h($editingItem['name'] ?? ''); ?>" required>
            <textarea name="description" placeholder="Description" rows="4"><?php echo h($editingItem['description'] ?? ''); ?></textarea>
            <input name="price" type="number" min="1" step="0.01" placeholder="Price" value="<?php echo h($editingItem['price'] ?? ''); ?>" required>
            <input name="discount_price" type="number" min="0" step="0.01" placeholder="Discount price optional" value="<?php echo h($editingItem['discount_price'] ?? ''); ?>">
            <div style="margin-bottom: 16px;">
                <input type="file" name="image_file" accept="image/*">
                <div style="color:#666; font-size:13px; margin-top:6px;">Upload new image (optional). If uploaded, it will replace current image.</div>
            </div>
            <input name="image" placeholder="Image path or URL" value="<?php echo h($editingItem['image'] ?? ''); ?>">

            <div class="checkbox-row">
                <label><input type="checkbox" name="availability" <?php echo (int)($editingItem['availability'] ?? 1) === 1 ? 'checked' : ''; ?>> Available</label>
                <label><input type="checkbox" name="is_vegetarian" <?php echo (int)($editingItem['is_vegetarian'] ?? 0) === 1 ? 'checked' : ''; ?>> Vegetarian</label>
                <label><input type="checkbox" name="is_vegan" <?php echo (int)($editingItem['is_vegan'] ?? 0) === 1 ? 'checked' : ''; ?>> Vegan</label>
                <label><input type="checkbox" name="is_spicy" <?php echo (int)($editingItem['is_spicy'] ?? 0) === 1 ? 'checked' : ''; ?>> Spicy</label>
            </div>

            <button type="submit"><?php echo $editingItem ? 'Update Item' : 'Add Item'; ?></button>
            <?php if ($editingItem): ?>
                <a href="manage_food.php" style="margin-left: 10px; color: #1f6634; font-weight: 700;">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="admin-card">
        <h2>Current Menu</h2>
        <table class="menu-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Restaurant</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Manage</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($foods && $foods->num_rows > 0): ?>
                    <?php while ($food = $foods->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong>#<?php echo (int)$food['food_id']; ?> <?php echo h($food['name']); ?></strong><br>
                                <span><?php echo h($food['description']); ?></span>
                                <?php if (!empty($food['image'])): ?>
                                    <div style="margin-top:8px;">
                                        <img src="<?php echo h(adminAssetSrc($food['image'])); ?>" alt="<?php echo h($food['name']); ?>" style="width:60px; height:60px; object-fit:cover; border-radius:8px; border:1px solid #eee;">
                                    </div>
                                <?php endif; ?>
                                <div class="menu-flags">
                                    <?php if ((int)$food['is_vegetarian'] === 1): ?><span class="pill">Vegetarian</span><?php endif; ?>
                                    <?php if ((int)$food['is_vegan'] === 1): ?><span class="pill">Vegan</span><?php endif; ?>
                                    <?php if ((int)$food['is_spicy'] === 1): ?><span class="pill">Spicy</span><?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo h($food['restaurant_name']); ?><br><span><?php echo h($food['category_name'] ?? 'No category'); ?></span></td>
                            <td>
                                Rs. <?php echo h(number_format((float)$food['price'], 2)); ?>
                                <?php if ($food['discount_price'] !== null): ?><br><span>Discount: Rs. <?php echo h(number_format((float)$food['discount_price'], 2)); ?></span><?php endif; ?>
                            </td>
                            <td>
                                <span class="pill <?php echo (int)$food['availability'] === 1 ? 'pill-live' : 'pill-hidden'; ?>">
                                    <?php echo (int)$food['availability'] === 1 ? 'Available' : 'Hidden'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="inline-actions">
                                    <a href="manage_food.php?edit=<?php echo (int)$food['food_id']; ?>">Edit</a>
                                    <form method="POST" onsubmit="return confirm('Delete this menu item?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="food_id" value="<?php echo (int)$food['food_id']; ?>">
                                        <button type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">No menu items found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include("footer.php"); ?>
