/**
 * Campus Connect PHP Backend API Wrapper
 */
const API_BASE = 'http://localhost:8000/backend'; // Change if running on different port/host

const CampusConnect = {
    // Helper for fetch requests
    async request(endpoint, options = {}) {
        const token = localStorage.getItem('campus_connect_token');
        const headers = {
            'Content-Type': 'application/json',
            ...(token ? { 'Authorization': `Bearer ${token}` } : {})
        };
        
        try {
            const response = await fetch(`${API_BASE}${endpoint}`, {
                ...options,
                headers: { ...headers, ...options.headers }
            });
            const data = await response.json();
            
            if (data.error) {
                return { error: data.error };
            }
            return { data };
        } catch (error) {
            return { error: 'Network error or backend unreachable. Ensure PHP server is running on localhost:8000' };
        }
    },

    // Auth
    async signup(userData) {
        const res = await this.request('/auth.php?action=signup', {
            method: 'POST',
            body: JSON.stringify(userData)
        });
        if (res.data?.token) {
            localStorage.setItem('campus_connect_token', res.data.token);
        }
        return res;
    },

    async login(credentials) {
        const res = await this.request('/auth.php?action=login', {
            method: 'POST',
            body: JSON.stringify(credentials)
        });
        if (res.data?.token) {
            localStorage.setItem('campus_connect_token', res.data.token);
        }
        return res;
    },

    logout() {
        localStorage.removeItem('campus_connect_token');
        location.reload();
    },

    async getProfile() {
        return this.request('/auth.php?action=me');
    },

    // Products
    async getProducts() {
        return this.request('/products.php');
    },

    async createProduct(productData) {
        return this.request('/products.php', {
            method: 'POST',
            body: JSON.stringify(productData)
        });
    },

    // Posts
    async getPosts() {
        return this.request('/posts.php?action=get');
    },

    async createPost(content) {
        return this.request('/posts.php?action=create', {
            method: 'POST',
            body: JSON.stringify({ content })
        });
    },

    async likePost(postId) {
        return this.request('/posts.php?action=like', {
            method: 'POST',
            body: JSON.stringify({ post_id: postId })
        });
    },

    async commentPost(postId, content) {
        return this.request('/posts.php?action=comment', {
            method: 'POST',
            body: JSON.stringify({ post_id: postId, content })
        });
    },

    // Orders
    async getOrders() {
        return this.request('/orders.php');
    },

    async placeOrder(productId) {
        return this.request('/orders.php', {
            method: 'POST',
            body: JSON.stringify({ product_id: productId })
        });
    }
};
