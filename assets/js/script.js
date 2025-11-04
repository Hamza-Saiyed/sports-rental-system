// Sports Rental System JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Mobile Navigation Toggle
    const navToggle = document.querySelector('.nav-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (navToggle) {
        navToggle.addEventListener('click', function() {
            navMenu.style.display = navMenu.style.display === 'flex' ? 'none' : 'flex';
        });
    }

    // Cart Count Update
    function updateCartCount() {
        const cart = JSON.parse(localStorage.getItem('cart') || '[]');
        const rentalCart = JSON.parse(localStorage.getItem('rentalCart') || '[]');
        const totalCount = cart.length + rentalCart.length;
        
        const cartCountElements = document.querySelectorAll('.cart-count');
        cartCountElements.forEach(element => {
            element.textContent = totalCount;
        });
    }

    // Initialize cart count
    updateCartCount();

    // Product Card Interactions
    const productCards = document.querySelectorAll('.product-card');
    productCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // Form Validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let valid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.style.borderColor = '#EF4444';
                } else {
                    field.style.borderColor = '';
                }
            });

            if (!valid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });
    });

    // Price Formatting
    function formatPrice(price) {
        return '₹' + parseInt(price).toLocaleString('en-IN');
    }

    // Date Picker for Rental System
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        // Set min date to today
        const today = new Date().toISOString().split('T')[0];
        input.min = today;
        
        // For end date inputs, set min date based on start date
        if (input.id === 'rental_end_date' || input.name === 'rental_end_date') {
            const startDateInput = document.querySelector('#rental_start_date, [name="rental_start_date"]');
            if (startDateInput) {
                startDateInput.addEventListener('change', function() {
                    input.min = this.value;
                });
            }
        }
    });

    // Rental Duration Calculator
    function calculateRentalDuration() {
        const startDate = document.getElementById('rental_start_date');
        const endDate = document.getElementById('rental_end_date');
        const durationDisplay = document.getElementById('rental_duration');
        const totalPriceDisplay = document.getElementById('rental_total_price');
        const dailyRate = parseFloat(document.getElementById('daily_rate')?.value || 0);

        if (startDate && endDate && startDate.value && endDate.value) {
            const start = new Date(startDate.value);
            const end = new Date(endDate.value);
            const duration = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
            
            if (duration > 0) {
                if (durationDisplay) {
                    durationDisplay.textContent = duration + ' days';
                }
                
                if (totalPriceDisplay && dailyRate > 0) {
                    const totalPrice = duration * dailyRate;
                    totalPriceDisplay.textContent = formatPrice(totalPrice);
                }
            }
        }
    }

    // Attach date change listeners
    const rentalDateInputs = document.querySelectorAll('#rental_start_date, #rental_end_date');
    rentalDateInputs.forEach(input => {
        input.addEventListener('change', calculateRentalDuration);
    });

    // Image Preview for File Uploads
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const previewId = this.getAttribute('data-preview');
                if (previewId) {
                    const preview = document.getElementById(previewId);
                    if (preview) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            preview.src = e.target.result;
                            preview.style.display = 'block';
                        };
                        reader.readAsDataURL(file);
                    }
                }
            }
        });
    });

    // Search Functionality
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        let timeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                // Trigger search (this would typically make an AJAX call)
                console.log('Searching for:', this.value);
            }, 500);
        });
    }

    // Loading States
    function setLoadingState(button, isLoading) {
        if (isLoading) {
            button.disabled = true;
            const originalText = button.textContent;
            button.setAttribute('data-original-text', originalText);
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
        } else {
            button.disabled = false;
            const originalText = button.getAttribute('data-original-text');
            if (originalText) {
                button.textContent = originalText;
            }
        }
    }

    // Add loading states to form submissions
    forms.forEach(form => {
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
            form.addEventListener('submit', function() {
                setLoadingState(submitButton, true);
            });
        }
    });

    // Toast Notifications
    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(toast);
        
        // Add styles
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? '#10B981' : '#EF4444'};
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            z-index: 10000;
            transform: translateX(100%);
            transition: transform 0.3s ease;
        `;
        
        setTimeout(() => {
            toast.style.transform = 'translateX(0)';
        }, 100);
        
        setTimeout(() => {
            toast.style.transform = 'translateX(100%)';
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 300);
        }, 3000);
    }

    // Add to Cart Functionality
    window.addToCart = function(productId, type = 'buy') {
        const cartKey = type === 'rent' ? 'rentalCart' : 'cart';
        const cart = JSON.parse(localStorage.getItem(cartKey) || '[]');
        
        // Check if product already in cart
        const existingItem = cart.find(item => item.id === productId);
        if (existingItem) {
            existingItem.quantity += 1;
        } else {
            cart.push({
                id: productId,
                quantity: 1,
                addedAt: new Date().toISOString()
            });
        }
        
        localStorage.setItem(cartKey, JSON.stringify(cart));
        updateCartCount();
        showToast('Item added to cart!', 'success');
    };

    // Remove from Cart
    window.removeFromCart = function(productId, type = 'buy') {
        const cartKey = type === 'rent' ? 'rentalCart' : 'cart';
        const cart = JSON.parse(localStorage.getItem(cartKey) || '[]');
        const updatedCart = cart.filter(item => item.id !== productId);
        
        localStorage.setItem(cartKey, JSON.stringify(updatedCart));
        updateCartCount();
        showToast('Item removed from cart!', 'success');
        
        // Reload if we're on a cart page
        if (window.location.pathname.includes('cart')) {
            window.location.reload();
        }
    };

    // Update Quantity
    window.updateQuantity = function(productId, change, type = 'buy') {
        const cartKey = type === 'rent' ? 'rentalCart' : 'cart';
        const cart = JSON.parse(localStorage.getItem(cartKey) || '[]');
        const item = cart.find(item => item.id === productId);
        
        if (item) {
            item.quantity += change;
            if (item.quantity <= 0) {
                window.removeFromCart(productId, type);
                return;
            }
            
            localStorage.setItem(cartKey, JSON.stringify(cart));
            updateCartCount();
            
            // Update display if on cart page
            const quantityDisplay = document.querySelector(`[data-product="${productId}"] .quantity-value`);
            if (quantityDisplay) {
                quantityDisplay.textContent = item.quantity;
            }
            
            // Update totals
            updateCartTotals();
        }
    };

    // Update Cart Totals
    function updateCartTotals() {
        // This would typically calculate and update cart totals
        // For now, we'll just update the count
        updateCartCount();
    }

    // Initialize all functionality
    updateCartCount();
});

// Utility Functions
const SportRent = {
    // Format currency
    formatCurrency: (amount) => {
        return '₹' + parseInt(amount).toLocaleString('en-IN');
    },
    
    // Calculate rental total
    calculateRentalTotal: (dailyRate, days, deposit = 0) => {
        const subtotal = dailyRate * days;
        const total = subtotal + deposit;
        return {
            subtotal: subtotal,
            deposit: deposit,
            total: total
        };
    },
    
    // Validate email
    validateEmail: (email) => {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    },
    
    // Validate phone
    validatePhone: (phone) => {
        const re = /^[6-9]\d{9}$/;
        return re.test(phone.replace(/\D/g, ''));
    },
    
    // Debounce function for search
    debounce: (func, wait) => {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
};