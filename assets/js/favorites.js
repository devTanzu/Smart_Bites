// Favorite items array
let favoriteItems = [];

// Load data on page load
document.addEventListener('DOMContentLoaded', function() {
    loadFavoriteItems();
});

function loadFavoriteItems() {
    const container = document.getElementById('favorite-items-container');
    
    // Show loading state
    container.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3">Loading your favorites...</p>
        </div>
    `;

    // Fetch favorites from API
    fetch('php/api/favorites.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=get'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            favoriteItems = data.favorites || [];
            if (favoriteItems.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="fas fa-utensils fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No favorite items yet</h5>
                        <p class="text-muted">Start adding menu items to your favorites to see them here.</p>
                        <button class="btn btn-primary" onclick="browseMenu()">
                            <i class="fas fa-plus me-2"></i>Browse Menu
                        </button>
                    </div>
                `;
            } else {
                container.innerHTML = `
                    <div class="row">
                        ${favoriteItems.map(item => `
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100 favorite-item-card">
                                    <img src="${item.image || 'assets/images/' + item.name.replace(/[^A-Za-z0-9 ]/g, '') + '.jpeg'}" 
                                         class="card-img-top" 
                                         alt="${item.name}"
                                         onerror="this.src='assets/images/logo.jpeg'">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between mb-2">
                                            <h6 class="card-title mb-0">${item.name}</h6>
                                            <span class="badge bg-secondary">${item.category_name || 'Menu Item'}</span>
                                        </div>
                                        <p class="card-text small text-muted mb-3">${item.description || ''}</p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="menu-price">$${parseFloat(item.price).toFixed(2)}</span>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-primary" onclick="addToCart(${item.id})" title="Add to cart">
                                                    <i class="fas fa-cart-plus"></i>
                                                </button>
                                                <button class="btn btn-outline-danger" onclick="removeFromFavorites(${item.id})" title="Remove from favorites">
                                                    <i class="fas fa-heart-broken"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                `;
            }
        } else {
            container.innerHTML = `
                <div class="text-center py-5">
                    <i class="fas fa-exclamation-circle fa-3x text-danger mb-3"></i>
                    <h5 class="text-danger">Error loading favorites</h5>
                    <p class="text-muted">${data.message || 'Please try again later.'}</p>
                    <button class="btn btn-primary" onclick="loadFavoriteItems()">
                        <i class="fas fa-sync me-2"></i>Retry
                    </button>
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        container.innerHTML = `
            <div class="text-center py-5">
                <i class="fas fa-exclamation-circle fa-3x text-danger mb-3"></i>
                <h5 class="text-danger">Error loading favorites</h5>
                <p class="text-muted">Please try again later.</p>
                <button class="btn btn-primary" onclick="loadFavoriteItems()">
                    <i class="fas fa-sync me-2"></i>Retry
                </button>
            </div>
        `;
    });
}

function addToCart(itemId) {
    fetch('php/api/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=add&item_id=${itemId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message || 'Added to cart!', 'success');
        } else {
            showNotification(data.message || 'Error adding to cart', 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error adding to cart', 'danger');
    });
}

function removeFromFavorites(id) {
    if (confirm('Remove this item from favorites?')) {
        fetch('php/api/favorites.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=toggle&item_id=${id}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadFavoriteItems(); // Reload the favorites list
                showNotification('Removed from favorites', 'info');
            } else {
                showNotification(data.message || 'Error removing from favorites', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error removing from favorites', 'danger');
        });
    }
}

function browseMenu() {
    window.location.href = 'menu.php';
}

function showNotification(message, type = 'success') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 3000);
}