(function () {
    function startOrder(item) {
        if (!item || !item.itemName || !item.restaurantName || !item.price) {
            alert('Order item is missing.');
            return;
        }

        const orderItem = {
            food_id: item.foodId ? Number(item.foodId) : null,
            restaurant_id: item.restaurantId ? Number(item.restaurantId) : null,
            name: item.itemName,
            price: Number(item.price),
            restaurant_name: item.restaurantName,
            quantity: 1
        };

        sessionStorage.setItem('pendingOrderItem', JSON.stringify(orderItem));
        sessionStorage.setItem('orderData', JSON.stringify({ custom: 1 }));

        if (orderItem.restaurant_id) {
            sessionStorage.setItem('restaurant_id', String(orderItem.restaurant_id));
        } else {
            sessionStorage.removeItem('restaurant_id');
        }

        window.location.href = item.checkoutUrl || 'order.html';
    }

    window.FoodHubOrder = { startOrder };
})();
