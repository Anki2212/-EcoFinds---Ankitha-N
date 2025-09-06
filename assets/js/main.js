// TradeHub - Main JavaScript File

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initViewToggle();
    initProductActions();
    initCart();
    initNotifications();
    initSearch();
    initFilters();
    initAnimations();
});

// View Toggle (Grid/List)
function initViewToggle() {
    const viewBtns = document.querySelectorAll('.view-btn');
    const productsContainer = document.getElementById('products-container');
    
    viewBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            // Remove active class from all buttons
            viewBtns.forEach(b => b.classList.remove('active'));
            // Add active class to clicked button
            this.classList.add('active');
            
            // Toggle view
            const view = this.dataset.view;
            if (view === 'list') {
                productsContainer.classList.add('list-view');
            } else {
                productsContainer.classList.remove('list-view');
            }
        });
    });
}

// Product Actions (Favorites, Quick View, etc.)
function initProductActions() {
    // Favorite buttons
    document.querySelectorAll('.favorite-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.dataset.productId;
            toggleFavorite(productId, this);
        });
    });
    
    // Quick view buttons
    document.querySelectorAll('.quick-view-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.dataset.productId;
            showQuickView(productId);
        });
    });
}

// Toggle Favorite
function toggleFavorite(productId, button) {
    if (!isLoggedIn()) {
        showNotification('Please login to add favorites', 'warning');
        return;
    }
    
    const icon = button.querySelector('i');
    const isFavorited = icon.classList.contains('fas');
    
    fetch('api/favorites.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: isFavorited ? 'remove' : 'add',
            product_id: productId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (isFavorited) {
                icon.classList.remove('fas');
                icon.classList.add('far');
                button.style.color = '';
            } else {
                icon.classList.remove('far');
                icon.classList.add('fas');
                button.style.color = '#ef4444';
            }
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred', 'error');
    });
}

// Quick View Modal
function showQuickView(productId) {
    fetch(`api/products.php?id=${productId}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            createQuickViewModal(data.product);
        } else {
            showNotification('Product not found', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred', 'error');
    });
}

// Create Quick View Modal
function createQuickViewModal(product) {
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>${product.title}</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="product-details">
                    <div class="product-image">
                        <img src="${product.primary_image || 'assets/images/placeholder.jpg'}" alt="${product.title}">
                    </div>
                    <div class="product-info">
                        <div class="product-price">
                            <span class="current-price">₹${formatPrice(product.price)}</span>
                            ${product.original_price ? `<span class="original-price">₹${formatPrice(product.original_price)}</span>` : ''}
                        </div>
                        <p class="product-description">${product.description}</p>
                        <div class="product-meta">
                            <span><strong>Category:</strong> ${product.category_name}</span>
                            <span><strong>Condition:</strong> ${product.condition_type.replace('_', ' ')}</span>
                            <span><strong>Seller:</strong> ${product.seller_username}</span>
                            <span><strong>Location:</strong> ${product.location}</span>
                        </div>
                        <div class="product-actions">
                            <button class="btn btn-primary add-to-cart" data-product-id="${product.id}">
                                <i class="fas fa-shopping-cart"></i> Add to Cart
                            </button>
                            <button class="btn btn-outline favorite-btn" data-product-id="${product.id}">
                                <i class="far fa-heart"></i> Add to Favorites
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Add event listeners
    modal.querySelector('.modal-close').addEventListener('click', () => {
        modal.remove();
    });
    
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.remove();
        }
    });
    
    // Add to cart button
    modal.querySelector('.add-to-cart').addEventListener('click', function() {
        addToCart(product.id);
        modal.remove();
    });
    
    // Favorite button
    modal.querySelector('.favorite-btn').addEventListener('click', function() {
        toggleFavorite(product.id, this);
    });
}

// Add to Cart
function addToCart(productId, quantity = 1) {
    if (!isLoggedIn()) {
        showNotification('Please login to add items to cart', 'warning');
        return;
    }
    
    fetch('api/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'add',
            product_id: productId,
            quantity: quantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            updateCartCount();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred', 'error');
    });
}

// Update Cart Count
function updateCartCount() {
    if (!isLoggedIn()) return;
    
    fetch('api/cart.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const cartCount = document.getElementById('cart-count');
            if (cartCount) {
                cartCount.textContent = data.count;
                cartCount.style.display = data.count > 0 ? 'block' : 'none';
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Cart Management
function initCart() {
    updateCartCount();
}

// Notifications
function initNotifications() {
    // Create notification container
    const notificationContainer = document.createElement('div');
    notificationContainer.id = 'notification-container';
    notificationContainer.className = 'notification-container';
    document.body.appendChild(notificationContainer);
}

// Show Notification
function showNotification(message, type = 'info') {
    const container = document.getElementById('notification-container');
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${getNotificationIcon(type)}"></i>
            <span>${message}</span>
        </div>
        <button class="notification-close">&times;</button>
    `;
    
    container.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
    
    // Close button
    notification.querySelector('.notification-close').addEventListener('click', () => {
        notification.remove();
    });
}

// Get notification icon
function getNotificationIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    return icons[type] || 'info-circle';
}

// Search functionality
function initSearch() {
    const searchForm = document.querySelector('.search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const searchInput = this.querySelector('input[name="search"]');
            if (searchInput.value.trim() === '') {
                e.preventDefault();
                showNotification('Please enter a search term', 'warning');
            }
        });
    }
}

// Filters
function initFilters() {
    const filterForm = document.querySelector('.filters-form');
    if (filterForm) {
        // Auto-submit on filter change
        const filterInputs = filterForm.querySelectorAll('select, input');
        filterInputs.forEach(input => {
            input.addEventListener('change', function() {
                filterForm.submit();
            });
        });
    }
}

// Animations
function initAnimations() {
    // Intersection Observer for fade-in animations
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in');
            }
        });
    }, {
        threshold: 0.1
    });
    
    // Observe product cards
    document.querySelectorAll('.product-card').forEach(card => {
        observer.observe(card);
    });
}

// Utility Functions
function isLoggedIn() {
    return document.body.classList.contains('logged-in') || 
           (typeof window.user !== 'undefined' && window.user);
}

function formatPrice(price) {
    return new Intl.NumberFormat('en-IN').format(price);
}

function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('en-IN', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

// Load More Products
function loadMoreProducts() {
    const loadMoreBtn = document.getElementById('load-more-btn');
    if (!loadMoreBtn) return;
    
    let currentPage = 1;
    const productsContainer = document.getElementById('products-container');
    
    loadMoreBtn.addEventListener('click', function() {
        this.classList.add('loading');
        this.innerHTML = '<div class="spinner"></div> Loading...';
        
        currentPage++;
        const url = new URL(window.location);
        url.searchParams.set('page', currentPage);
        
        fetch(url.toString())
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newProducts = doc.querySelectorAll('.product-card');
            
            newProducts.forEach(product => {
                productsContainer.appendChild(product);
            });
            
            this.classList.remove('loading');
            this.innerHTML = 'Load More Products';
            
            if (newProducts.length === 0) {
                this.style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            this.classList.remove('loading');
            this.innerHTML = 'Load More Products';
            showNotification('Failed to load more products', 'error');
        });
    });
}

// Initialize load more
loadMoreProducts();

// Add CSS for notifications and modals
const style = document.createElement('style');
style.textContent = `
    .notification-container {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 10000;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    
    .notification {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        min-width: 300px;
        animation: slideIn 0.3s ease-out;
    }
    
    .notification-success {
        background-color: #10b981;
        color: white;
    }
    
    .notification-error {
        background-color: #ef4444;
        color: white;
    }
    
    .notification-warning {
        background-color: #f59e0b;
        color: white;
    }
    
    .notification-info {
        background-color: #3b82f6;
        color: white;
    }
    
    .notification-content {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .notification-close {
        background: none;
        border: none;
        color: inherit;
        font-size: 1.25rem;
        cursor: pointer;
        padding: 0;
        margin-left: 1rem;
    }
    
    .modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10000;
        animation: fadeIn 0.3s ease-out;
    }
    
    .modal-content {
        background-color: white;
        border-radius: 12px;
        max-width: 600px;
        width: 90%;
        max-height: 80vh;
        overflow-y: auto;
        animation: slideIn 0.3s ease-out;
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.5rem;
        border-bottom: 1px solid #e5e7eb;
    }
    
    .modal-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #6b7280;
    }
    
    .modal-body {
        padding: 1.5rem;
    }
    
    .product-details {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
    }
    
    @media (max-width: 768px) {
        .product-details {
            grid-template-columns: 1fr;
        }
        
        .notification {
            min-width: 250px;
        }
    }
    
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
`;
document.head.appendChild(style);
