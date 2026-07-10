<?php
include("../backend/conn.php");

// Get food ID from URL
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Fetch food from database
$sql = "SELECT * FROM foods WHERE id = $id";
$result = $conn->query($sql);

$food = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Food Details</title>

    <style>
        body {
            font-family: Arial;
            padding: 20px;
        }

        .box {
            border: 1px solid #ddd;
            padding: 20px;
            width: 300px;
            border-radius: 10px;
        }

        .price {
            color: green;
            font-size: 20px;
        }
    </style>
</head>

<body>

<?php if($food) { ?>

<div class="box">
    <h2><?php echo $food['name']; ?></h2>

    <p><?php echo $food['description']; ?></p>

    <p class="price">Rs <?php echo $food['price']; ?></p>

    <button onclick="orderFood()">Order Now</button>
</div>

<?php } else { ?>
    <h2>Food not found</h2>
<?php } ?>

<script>
function orderFood() {
    alert("Order placed successfully!");
}
</script>

</body>
</html>