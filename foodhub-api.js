// FoodHub Frontend Utilities

class FoodHubAPI {
    static BASE_URL = '../api/';

    // Authentication
    static async login(email, password) {
        const formData = new FormData();
        formData.append('email', email);
        formData.append('password', password);
        return this.post('login.php', formData);
    }

    static async signup(name, email, phone, password, confirmPassword) {
        const formData = new FormData();
        formData.append('name', name);
        formData.append('email', email);
        formData.append('phone', phone);
        formData.append('password', password);
        formData.append('confirm_password', confirmPassword);
        return this.post('signup.php', formData);
    }

    static async logout() {
        return this.post('logout.php', new FormData());
    }

    static async getSession() {
        return this.get('session.php');
    }

    // User Profile
    static async getProfile() {
        return this.get('profile.php');
    }

    static async updateProfile(profileData) {
        return this.post('profile.php', JSON.stringify(profileData), { 'Content-Type': 'application/json' });
    }

    // Cart
    static async getCart() {
        return this.get('cart.php');
    }

    static async addToCart(foodId, restaurantId, quantity = 1) {
        return this.post('cart.php', JSON.stringify({ food_id: foodId, restaurant_id: restaurantId, quantity }), { 'Content-Type': 'application/json' });
    }

    static async updateCartItem(cartId, quantity) {
        return this.post('cart.php', JSON.stringify({ cart_id: cartId, quantity }), { 'Content-Type': 'application/json' }, 'PUT');
    }

    static async clearCart() {
        return this.delete('cart.php');
    }

    // Restaurants
    static async getRestaurants(city = null) {
        const url = city ? `restaurants.php?city=${city}` : 'restaurants.php';
        return this.get(url);
    }

    static async getRestaurant(id) {
        return this.get(`restaurants.php?id=${id}`);
    }

    // Foods
    static async getFoods(restaurantId = null, categoryId = null) {
        let url = 'food.php';
        if (restaurantId) url += `?restaurant_id=${restaurantId}`;
        if (categoryId) url += (restaurantId ? '&' : '?') + `category_id=${categoryId}`;
        return this.get(url);
    }

    static async getFood(id) {
        return this.get(`food.php?food_id=${id}`);
    }

    // Search
    static async search(query, restaurantId = null) {
        let url = `search.php?q=${encodeURIComponent(query)}`;
        if (restaurantId) url += `&restaurant_id=${restaurantId}`;
        return this.get(url);
    }

    // Orders
    static async placeOrder(orderData) {
        return this.post('order.php', JSON.stringify(orderData), { 'Content-Type': 'application/json' });
    }

    static async getOrders(status = null, limit = 20, offset = 0) {
        let url = `orders.php?limit=${limit}&offset=${offset}`;
        if (status) url += `&status=${status}`;
        return this.get(url);
    }

    static async trackOrder(id) {
        return this.get(`track.php?order_id=${id}`);
    }

    // Reviews
    static async getReviews(foodId) {
        return this.get(`reviews.php?food_id=${foodId}`);
    }

    static async addReview(reviewData) {
        return this.post('reviews.php', JSON.stringify(reviewData), { 'Content-Type': 'application/json' });
    }

    // Helper methods
    static async get(endpoint) {
        try {
            const response = await fetch(this.BASE_URL + endpoint);
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return { ok: false, error: error.message };
        }
    }

    static async post(endpoint, data, headers = {}, method = 'POST') {
        try {
            const options = {
                method,
                body: data instanceof FormData ? data : data
            };

            if (!(data instanceof FormData)) {
                options.headers = headers;
            }

            const response = await fetch(this.BASE_URL + endpoint, options);
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return { ok: false, error: error.message };
        }
    }

    static async delete(endpoint) {
        try {
            const response = await fetch(this.BASE_URL + endpoint, { method: 'DELETE' });
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return { ok: false, error: error.message };
        }
    }
}

// Cart Management
class CartManager {
    static STORAGE_KEY = 'cartItems';

    static addItem(foodId, restaurantId, food) {
        let items = this.getItems();
        
        // Remove items from different restaurants
        items = items.filter(item => item.restaurant_id === restaurantId);

        const existing = items.find(item => item.food_id === foodId);
        if (existing) {
            existing.quantity += 1;
        } else {
            items.push({
                food_id: foodId,
                restaurant_id: restaurantId,
                quantity: 1,
                ...food
            });
        }

        this.saveItems(items);
        this.notifyUpdate();
        return items;
    }

    static removeItem(foodId) {
        let items = this.getItems();
        items = items.filter(item => item.food_id !== foodId);
        this.saveItems(items);
        this.notifyUpdate();
        return items;
    }

    static updateQuantity(foodId, quantity) {
        let items = this.getItems();
        const item = items.find(i => i.food_id === foodId);
        if (item) {
            if (quantity <= 0) {
                items = items.filter(i => i.food_id !== foodId);
            } else {
                item.quantity = quantity;
            }
        }
        this.saveItems(items);
        this.notifyUpdate();
        return items;
    }

    static getItems() {
        const items = localStorage.getItem(this.STORAGE_KEY);
        return items ? JSON.parse(items) : [];
    }

    static saveItems(items) {
        localStorage.setItem(this.STORAGE_KEY, JSON.stringify(items));
    }

    static clear() {
        localStorage.removeItem(this.STORAGE_KEY);
        this.notifyUpdate();
    }

    static getTotal() {
        return this.getItems().reduce((sum, item) => sum + (item.price * item.quantity), 0);
    }

    static getCount() {
        return this.getItems().reduce((sum, item) => sum + item.quantity, 0);
    }

    static notifyUpdate() {
        document.dispatchEvent(new Event('cartUpdate'));
        window.updateCartCountEvent?.();
    }
}

// Validation
class Validator {
    static isEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    static isPhone(phone) {
        return /^\d{10,15}$/.test(phone);
    }

    static isStrongPassword(password) {
        return password.length >= 6;
    }

    static isEmpty(value) {
        return !value || value.trim() === '';
    }
}

// Notification
class Notification {
    static show(message, type = 'info', duration = 3000) {
        const notificationId = 'notification-' + Date.now();
        const styles = {
            info: 'background: #e3f2fd; color: #1976d2; border: 1px solid #1976d2;',
            success: 'background: #f1f8e9; color: #388e3c; border: 1px solid #388e3c;',
            error: 'background: #ffebee; color: #d32f2f; border: 1px solid #d32f2f;',
            warning: 'background: #fff3e0; color: #f57c00; border: 1px solid #f57c00;'
        };

        const html = `
            <div id="${notificationId}" style="position: fixed; top: 20px; right: 20px; padding: 15px 20px; border-radius: 6px; ${styles[type] || styles.info} z-index: 10000;">
                ${message}
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', html);

        setTimeout(() => {
            const el = document.getElementById(notificationId);
            if (el) el.remove();
        }, duration);
    }

    static success(message) {
        this.show(message, 'success');
    }

    static error(message) {
        this.show(message, 'error', 4000);
    }

    static info(message) {
        this.show(message, 'info');
    }
}

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { FoodHubAPI, CartManager, Validator, Notification };
}
