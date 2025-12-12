// Main JavaScript for Smart Bites

document.addEventListener('DOMContentLoaded', function() {
    // Initialize the application
    initApp();
    
    // Load popular menu items
    loadPopularMenu();
    
    // Handle contact form submission
    handleContactForm();
    
    // Smooth scrolling for navigation links
    initSmoothScrolling();
    
    // Initialize cart functionality
    initCart();
});

// Initialize the application
function initApp() {
    console.log('Smart Bites application initialized');
    
    // Add fade-in animation to elements
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in-up');
            }
        });
    }, observerOptions);
    
    // Observe all cards and sections
    document.querySelectorAll('.card, section').forEach(el => {
        observer.observe(el);
    });
}

// Load popular menu items
function loadPopularMenu() {
    const popularMenuContainer = document.getElementById('popular-menu');
    if (!popularMenuContainer) return;
    
    // Sample menu data (in real app, this would come from API)
    const popularItems = [
        {
            id: 1,
            name: 'Margherita Pizza',
            price: 12.99,
            image: 'assets/images/Margherita Pizza.jpeg',
            description: 'Classic tomato sauce with mozzarella cheese',
            category: 'Pizza'
        },
        {
            id: 2,
            name: 'Chicken Burger',
            price: 8.99,
            image: 'assets/images/Chicken Burger.jpeg',
            description: 'Grilled chicken with fresh vegetables',
            category: 'Burgers'
        },
        {
            id: 3,
            name: 'Caesar Salad',
            price: 6.99,
            image: 'assets/images/Caesar Salad',
            description: 'Fresh romaine lettuce with caesar dressing',
            category: 'Salads'
        },
        {
            id: 4,
            name: 'Pasta Carbonara',
            price: 11.99,
            image: 'assets/images/Pasta Carbonara.jpeg',
            description: 'Creamy pasta with bacon and parmesan',
            category: 'Pasta'
        }
    ];
    
    popularMenuContainer.innerHTML = popularItems.map(item => `
        <div class="col-lg-3 col-md-6">
            <div class="card menu-item h-100">
                <img src="${item.image}" class="card-img-top" alt="${item.name}">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">${item.name}</h5>
                    <p class="card-text text-muted">${item.description}</p>
                    <div class="mt-auto">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="menu-price">$${item.price}</span>
                            <span class="badge bg-secondary">${item.category}</span>
                        </div>
                        <button class="btn btn-primary w-100" onclick="addToCart(${item.id})">
                            <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `).join('');
}

// Handle contact form submission
function handleContactForm() {
    const contactForm = document.getElementById('contact-form');
    if (!contactForm) return;
    
    contactForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(contactForm);
        const data = {
            name: formData.get('name') || contactForm.querySelector('input[type="text"]').value,
            email: formData.get('email') || contactForm.querySelector('input[type="email"]').value,
            subject: formData.get('subject') || contactForm.querySelectorAll('input[type="text"]')[1].value,
            message: formData.get('message') || contactForm.querySelector('textarea').value
        };
        
        // Show loading state
        const submitBtn = contactForm.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Sending...';
        submitBtn.disabled = true;
        
        // Simulate API call
        setTimeout(() => {
            // Reset form
            contactForm.reset();
            
            // Show success message
            showNotification('Message sent successfully! We\'ll get back to you soon.', 'success');
            
            // Reset button
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 2000);
    });
}

// Initialize smooth scrolling
function initSmoothScrolling() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// Cart functionality
let cart = JSON.parse(localStorage.getItem('smartBitesCart')) || [];

function initCart() {
    updateCartBadge();
}

function addToCart(itemId) {
    // Find item in popular items (in real app, this would be from API)
    const popularItems = [
        { id: 1, name: 'Margherita Pizza', price: 12.99 },
        { id: 2, name: 'Chicken Burger', price: 8.99 },
        { id: 3, name: 'Caesar Salad', price: 6.99 },
        { id: 4, name: 'Pasta Carbonara', price: 11.99 }
    ];
    
    const item = popularItems.find(item => item.id === itemId);
    if (!item) return;
    
    // Check if item already in cart
    const existingItem = cart.find(cartItem => cartItem.id === itemId);
    
    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({
            id: item.id,
            name: item.name,
            price: item.price,
            quantity: 1
        });
    }
    
    // Save to localStorage
    localStorage.setItem('smartBitesCart', JSON.stringify(cart));
    
    // Update cart badge
    updateCartBadge();
    
    // Show notification
    showNotification(`${item.name} added to cart!`, 'success');
}

function updateCartBadge() {
    const cartCount = cart.reduce((total, item) => total + item.quantity, 0);
    
    // Update cart badge in navigation if it exists
    const cartBadge = document.querySelector('.cart-badge');
    if (cartBadge) {
        cartBadge.textContent = cartCount;
        cartBadge.style.display = cartCount > 0 ? 'flex' : 'none';
    }
}

function getCartTotal() {
    return cart.reduce((total, item) => total + (item.price * item.quantity), 0);
}

// Notification system
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `alert alert-${type === 'success' ? 'success' : 'info'} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 100px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

// Search functionality
function searchMenu(query) {
    // In a real app, this would make an API call
    console.log('Searching for:', query);
    
    // Show loading state
    const searchResults = document.getElementById('search-results');
    if (searchResults) {
        searchResults.innerHTML = '<div class="text-center"><div class="spinner"></div><p>Searching...</p></div>';
    }
    
    // Simulate search delay
    setTimeout(() => {
        // Update results (in real app, this would be actual search results)
        if (searchResults) {
            searchResults.innerHTML = '<p class="text-muted">Search functionality would be implemented here.</p>';
        }
    }, 1000);
}

// Order tracking
function trackOrder(orderId) {
    // In a real app, this would make an API call to get order status
    const statuses = ['pending', 'preparing', 'ready', 'delivered'];
    const randomStatus = statuses[Math.floor(Math.random() * statuses.length)];
    
    return {
        orderId: orderId,
        status: randomStatus,
        estimatedDelivery: new Date(Date.now() + 30 * 60 * 1000).toLocaleTimeString()
    };
}

// Utility functions
function formatPrice(price) {
    return `tk${parseFloat(price).toFixed(2)}`;
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Export functions for use in other scripts
window.SmartBites = {
    addToCart,
    getCartTotal,
    showNotification,
    searchMenu,
    trackOrder,
    formatPrice,
    formatDate
}; 