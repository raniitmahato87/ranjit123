<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodHub Nepal - Menu</title>

    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:Arial,sans-serif;
        }

        body{
            background:#f5f5f5;
        }

        /* Navbar */
        .navbar{
            background:#fff;
            padding:15px 50px;
            display:flex;
            justify-content:space-between;
            align-items:center;
            box-shadow:0 2px 10px rgba(0,0,0,.1);
        }

        .logo{
            display:flex;
            align-items:center;
        }

        .logo img{
            width:70px;
            margin-right:10px;
        }

        .logo h1{
            color:#198754;
        }

        .nav-links a{
            text-decoration:none;
            margin:0 15px;
            color:#333;
            font-weight:bold;
            transition:.3s;
        }

        .nav-links a:hover,
        .nav-links .active{
            color:#198754;
        }

        .btn-login{
            background:#198754;
            color:#fff;
            padding:10px 20px;
            border:none;
            border-radius:5px;
            cursor:pointer;
        }

        /* Hero */
        .hero{
            background:#222;
            color:#fff;
            text-align:center;
            padding:60px;
        }

        .hero h1{
            font-size:50px;
            margin-bottom:10px;
        }

        .hero p{
            font-size:20px;
        }

        /* Filter */
        #filters{
            display:flex;
            justify-content:center;
            gap:15px;
            padding:30px;
            flex-wrap:wrap;
        }

        #filters button{
            border:none;
            background:#fff;
            padding:10px 20px;
            border-radius:30px;
            cursor:pointer;
            box-shadow:0 2px 10px rgba(0,0,0,.15);
            transition:.3s;
        }

        #filters button:hover,
        #filters button.active{
            background:#198754;
            color:#fff;
        }

        /* Cards */
        .grid{
            width:1350px;
            margin:auto;
            display:grid;
            grid-template-columns:repeat(4,1fr);
            gap:25px;
            padding-bottom:40px;
        }

        .card{
            background:#fff;
            border-radius:10px;
            overflow:hidden;
            box-shadow:0 5px 15px rgba(0,0,0,.1);
            transition:.3s;
        }

        .card:hover{
            transform:translateY(-8px);
        }

        .card img{
            width:100%;
            height:230px;
            object-fit:cover;
        }

        .info{
            padding:15px;
        }

        .info h3{
            margin-bottom:5px;
        }

        .info p{
            color:#666;
        }

        .price{
            color:#198754;
            font-size:22px;
            font-weight:bold;
            margin:12px 0;
        }

        .btns{
            display:flex;
            gap:10px;
        }

        .cart,
        .order{
            flex:1;
            border:none;
            padding:10px;
            border-radius:5px;
            cursor:pointer;
        }

        .cart{
            border:2px solid #198754;
            background:#fff;
            color:#198754;
        }

        .order{
            background:#198754;
            color:#fff;
        }

        .cart:hover{
            background:#198754;
            color:#fff;
        }

        .order:hover{
            background:#146c43;
        }

        .loading{
            text-align:center;
            padding:40px 0;
            color:#666;
        }

        @media (max-width: 1400px){
            .grid{ width: 92%; }
        }
        @media (max-width: 1100px){
            .grid{ grid-template-columns: repeat(3, 1fr); }
        }
        @media (max-width: 860px){
            .grid{ grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 540px){
            .grid{ grid-template-columns: 1fr; }
        }
    </style>

</head>

<body>

<nav class="navbar">
    <div class="logo">
        <img src="../images/logo.png">
        <h1>FoodHub Nepal</h1>
    </div>

    <div class="nav-links">
        <a href="home.html">Home</a>
        <a href="restaurants.html">Restaurants</a>
        <a href="menu.html" class="active">Menu</a>
        <a href="order.html">Order</a>
        <a href="contact.html">Contact</a>
    </div>

    <button class="btn-login" onclick="window.location.href='login.html'">Login</button>
</nav>

<section class="hero">
    <h1>Our Menu</h1>
    <p>Choose your favorite food from the best restaurants.</p>
</section>

<div id="filters"></div>

<div class="loading" id="loading" style="display:none;">Loading menu...</div>
<div class="grid" id="grid"></div>

<script src="../assets/js/foodhub-api.js"></script>
<script>
    const filtersEl = document.getElementById('filters');
    const gridEl = document.getElementById('grid');
    const loadingEl = document.getElementById('loading');

    let currentCategory = 'All';
    let foodsCache = [];

    function getApiBase() {
        const loc = window.location;
        if (loc.pathname.includes('/foodhub/')) {
            return `${loc.origin}/${loc.pathname.split('/foodhub/')[0].replace(/\/$/, '')}/api/`;
        }
        return new URL('./api/', loc.href).href;
    }

    const API_BASE = getApiBase();

    function escapeHtml(text) {
        return String(text ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '<')
            .replace(/>/g, '>')
            .replace(/"/g, '"')
            .replace(/'/g, '&#039;');
    }

    function formatPrice(food){
        const price = food.discount_price && Number(food.discount_price) > 0 ? Number(food.discount_price) : Number(food.price || 0);
        return `Rs. ${price}`;
    }

    function buildFilters(foods) {
        const categories = ['All', ...new Set(foods.map(f => f.category).filter(Boolean))];
        filtersEl.innerHTML = '';

        categories.forEach(category => {
            const btn = document.createElement('button');
            btn.textContent = category;
            if (category === 'All') btn.classList.add('active');
            btn.onclick = () => {
                currentCategory = category;
                [...filtersEl.querySelectorAll('button')].forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                renderFoods();
            };
            filtersEl.appendChild(btn);
        });
    }

    async function fetchFoods(){
        loadingEl.style.display = 'block';
        gridEl.innerHTML = '';

        try {
            const res = await fetch(`${API_BASE}food.php`);
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.error || 'Failed to fetch foods');
            }

            foodsCache = Array.isArray(data.data) ? data.data : [];
            buildFilters(foodsCache);
            renderFoods();
        } catch (e) {
            gridEl.innerHTML = `<div class="loading" style="padding:20px;color:#d32f2f;">${escapeHtml(e.message)}</div>`;
            filtersEl.innerHTML = '';
        } finally {
            loadingEl.style.display = 'none';
        }
    }

    function renderFoods(){
        gridEl.innerHTML = '';

        const filtered = currentCategory === 'All'
            ? foodsCache
            : foodsCache.filter(f => (f.category || '').trim() === currentCategory);

        if (filtered.length === 0) {
            gridEl.innerHTML = '<div class="loading" style="padding:20px;">No items found.</div>';
            return;
        }

        filtered.forEach(food => {
            const card = document.createElement('div');
            card.className = 'card';

            const imgSrc = food.image ? food.image : '../images/diamond.png';
            const restaurantName = food.restaurant_name || 'Restaurant';
            const category = food.category || '';

            card.innerHTML = `
                <img src="${escapeHtml(imgSrc)}" alt="${escapeHtml(food.name)}">
                <div class="info">
                    <h3>${escapeHtml(food.name)}</h3>
                    <p>${escapeHtml(restaurantName)}${category ? ' • ' + escapeHtml(category) : ''}</p>
                    <div class="price">${escapeHtml(formatPrice(food))}</div>
                    <div class="btns">
                        <button class="cart" data-food-id="${food.food_id}" data-restaurant-id="${food.restaurant_id}" onclick="handleAddToCart(this)">Add to Cart</button>
                        <button class="order" data-food-id="${food.food_id}" data-restaurant-id="${food.restaurant_id}" onclick="handleOrderNow(this)">Order Now</button>
                    </div>
                </div>
            `;

            gridEl.appendChild(card);
        });
    }

    window.handleAddToCart = async function(btn){
        const foodId = Number(btn.getAttribute('data-food-id'));
        const restaurantId = Number(btn.getAttribute('data-restaurant-id'));

        try {
            const res = await FoodHubAPI.addToCart(foodId, restaurantId, 1);
            if (!res.ok) throw new Error(res.error || 'Failed to add to cart');
            alert('Added to cart');
        } catch (e) {
            alert(e.message || 'Failed to add to cart');
        }
    }

    window.handleOrderNow = async function(btn){
        const foodId = Number(btn.getAttribute('data-food-id'));
        const restaurantId = Number(btn.getAttribute('data-restaurant-id'));

        try {
            const addRes = await FoodHubAPI.addToCart(foodId, restaurantId, 1);
            if (!addRes.ok) throw new Error(addRes.error || 'Failed to add item for ordering');

            sessionStorage.setItem('currentRestaurant', String(restaurantId));
            sessionStorage.setItem('orderData', JSON.stringify({}));
            sessionStorage.removeItem('pendingOrderItem');
            sessionStorage.setItem('restaurant_id', String(restaurantId));

            // Go to checkout (place order page)
            window.location.href = 'foodhub/order.html';

        } catch (e) {
            alert(e.message || 'Order failed');
        }
    }

    fetchFoods();
</script>

</body>
</html>

