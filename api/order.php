<?php
session_start();

if (!isset($_SESSION['auth'])) {
    $_SESSION['message'] = "Please login first";
    header('Location: index.php');
    exit();
}

include('includes/header.php');
include('includes/orderbar.php');
include('functions/userFunctions.php');

// Get all active products
$products = getAllActive("product");
$categoriesResult = getAllActive("categories");

// Normalize categories into an array
$categories = is_array($categoriesResult) ? $categoriesResult : [];

function determineSizeType($label) {
    $label = strtolower((string)$label);
    if (strpos($label, 'gallon') !== false) {
        return 'gallon';
    }
    if (strpos($label, 'liter') !== false || strpos($label, 'litre') !== false || strpos($label, 'ml') !== false || strpos($label, 'bottle') !== false) {
        return 'liter';
    }
    return 'general';
}
?>

<link rel="stylesheet" href="assets/css/order.css">
<script src="assets/js/toggle.js"></script>

<section class="p-5 p-md-5 mt-2 text-sm-start" id="Order">
    <div class="container" style="margin-top: 60px;">
        <div class="row">
            <div class="col-md-10">
                <h1 style="font-family: 'Suez One', sans-serif; color: #013D67;">
                    <i class="fas fa-shopping-bag"></i> Order Here!
                </h1>
            </div>
        </div>
        
        <div class="row">
            <div class="sizes mt-2" id="sizes">
                <h3 id="sizehead" style="font-weight: bold; font-family: 'Poppins', sans-serif;">Products</h3>
                <hr>
            </div>
            <?php if(!empty($categories)): ?>
            <div class="category-selection card shadow-sm p-3 mb-4">
                <h5 class="mb-3 text-center" style="font-weight: bold; font-family: 'Poppins', sans-serif; color: #013D67;">Choose a Category</h5>
                <div class="d-flex flex-wrap gap-3 justify-content-center">
                    <?php foreach($categories as $category): ?>
                        <?php $categoryType = determineSizeType($category['name']); ?>
                        <label class="category-pill mb-0" data-category-type="<?= $categoryType; ?>">
                            <input type="radio" name="globalCategory" value="<?= $category['id'] ?>" class="global-category-radio" hidden>
                            <span>
                                <strong><?= $category['name'] ?></strong>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <form action="functions/order_code.php" method="POST" id="orderForm">
                <input type="hidden" name="selectedCategory" id="selectedCategory" value="">
                <?php if(!empty($products)): ?>
                    <div id="productPrompt" class="category-prompt card shadow-sm mb-4 text-center">
                        <div class="card-body p-4">
                            <h5 id="productPromptText" class="mb-0" style="font-family: 'Poppins', sans-serif; color: #013D67;">Select a category to view available products.</h5>
                        </div>
                    </div>
                    <div class="row justify-content-center" id="productGrid" style="display: none;">
                        <?php foreach($products as $product): ?>
                            <?php $productSizeType = determineSizeType($product['size']); ?>
                            <div class="col-md-3 col-9 product-data" style="margin-bottom: 20px; margin-right: -20px;">
                                <?php if($product['quantity'] > 0): ?>
                                    <div class="product-card" data-size-type="<?= $productSizeType; ?>" onclick="selectProduct(this, <?= $product['id'] ?>)">
                                        <input type="radio" name="selectedProduct" 
                                               class="product-radio" 
                                               value="<?= $product['id'] ?>" 
                                               style="display: none;"
                                               required>
                                        <div class="card changeBorder">
                                            <img src="uploads/<?= $product['image'] ?>" 
                                                 class="card-img-top" 
                                                 alt="Product Image" 
                                                 style="height: 200px; border-radius: 10px;">
                                            <div class="card-body" style="border: none;">
                                                <h5 class="card-title text-center" style="font-size: 22px; font-family: 'Poppins', sans-serif; font-weight: bold;">
                                                    <?= $product['name'] ?>
                                                </h5>
                                                <h6 class="card-title text-center" style="font-size: 18px; font-family: 'Poppins', sans-serif; font-weight: bold;">
                                                    ₱ <?= $product['selling_price'] ?>.00
                                                </h6>
                                                <h6 class="card-title text-center" style="font-size: 16px; font-family: 'Poppins', sans-serif; color: #013D67;">
                                                    <?= $product['size'] ?>
                                                </h6>
                                                <h6 class="card-title text-center" style="font-size: 16px; font-family: 'Poppins', sans-serif; color: #013D67;">
                                                    Stock: <?= $product['quantity'] ?>
                                                </h6>
                                                
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="card shadow-sm rounded-3 p-3 mt-3 text-center" style="font-family: 'Poppins'">
                                        <span><?= $product['name'] ?> is not available.</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="col-12">
                        <div class="card shadow-sm rounded-3 p-3 mt-3 text-center" style="font-family: 'Poppins'">
                            <span>No products available at the moment.</span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="card" id="quantitybox">
                    <div class="addqty">
                        <div class="row align-items-center">
                            <div class="col-lg-9 col-5" style="margin-left: 40px">
                                <h2 style="font-weight: bold; font-family: 'Poppins', sans-serif;">Quantity</h2>
                            </div>
                            <div class="col-md-3 col-4" style="width: 180px">
                                <div class="input-group">
                                    <button type="button" class="input-group-text decrement-btn">-</button>
                                    <input type="text" class="form-control bg-white text-center quantityInput" 
                                           name="selectedQuantity" value="1" min="1" max="100">
                                    <button type="button" class="input-group-text increment-btn">+</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-md btn-block" name="cartBtn" 
                    style="background-color: #AAD7F6; color: #013D67; 
                    font-family: 'Poppins', sans-serif; font-size: 24px; font-weight: bold;
                    width: 100%;margin-top: 20px;">
                    Add Item to Cart
                </button>
            </form>
        </div>
    </div>
</section>

<script>
// Product selection functionality
let selectedProductId = null;
let selectedCategoryId = null;
let selectedCategoryType = null;

function selectProduct(element, productId) {
    if (!selectedCategoryId) {
        alert("Please select a category first");
        return;
    }

    const cardCategoryType = element.dataset.sizeType || 'general';
    if (selectedCategoryType && selectedCategoryType !== 'general' && cardCategoryType !== selectedCategoryType) {
        alert("This product is not available for the selected category");
        return;
    }

    // Reset all product cards
    document.querySelectorAll('.product-card').forEach(card => {
        card.classList.remove('selected');
        card.querySelector('.product-radio').checked = false;
    });
    
    // Select the clicked product
    element.classList.add('selected');
    element.querySelector('.product-radio').checked = true;
    selectedProductId = productId;
}

function clearCategorySelection() {
    selectedCategoryId = null;
    selectedCategoryType = null;
    selectedProductId = null;
    $('#selectedCategory').val('');
    $('.global-category-radio').prop('checked', false);
    $('.category-pill').removeClass('selected');
    $('.product-card').removeClass('selected');
    $('.product-radio').prop('checked', false);
    filterProductsByCategory(null);
}

function filterProductsByCategory(categoryType) {
    const grid = document.getElementById('productGrid');
    const prompt = document.getElementById('productPrompt');
    const promptText = document.getElementById('productPromptText');
    let visibleCount = 0;
    const hasCategory = Boolean(categoryType);

    document.querySelectorAll('.product-data').forEach(wrapper => {
        const card = wrapper.querySelector('.product-card');
        if (!card) {
            return;
        }
        const productType = card.dataset.sizeType || 'general';
        const matches = hasCategory && (categoryType === 'general' || productType === categoryType);
        wrapper.style.display = matches ? '' : 'none';
        if (matches) {
            visibleCount++;
        }
    });

    document.querySelectorAll('.product-card').forEach(card => {
        card.classList.remove('selected');
        card.querySelector('.product-radio').checked = false;
    });
    selectedProductId = null;

    if (grid) {
        grid.style.display = hasCategory && visibleCount > 0 ? '' : 'none';
    }

    if (prompt) {
        if (!hasCategory) {
            prompt.style.display = 'block';
            if (promptText) {
                promptText.textContent = 'Select a category to view available products.';
            }
        } else if (visibleCount === 0) {
            prompt.style.display = 'block';
            if (promptText) {
                promptText.textContent = 'No products available for this category.';
            }
        } else {
            prompt.style.display = 'none';
        }
    }
}

// Quantity control
$(document).ready(function() {
    $('.global-category-radio').on('click', function(e) {
        const value = $(this).val();
        if (selectedCategoryId === value) {
            e.preventDefault();
            clearCategorySelection();
        }
    });

    $('.global-category-radio').on('change', function() {
        selectedCategoryId = $(this).val();
        const pill = $(this).closest('.category-pill');
        selectedCategoryType = pill.data('category-type') || 'general';
        $('.category-pill').removeClass('selected');
        pill.addClass('selected');
        $('#selectedCategory').val(selectedCategoryId);
        filterProductsByCategory(selectedCategoryType);
    });

    $('.increment-btn').click(function(e) {
        e.preventDefault();
        var qtyInput = $(this).siblings('.quantityInput');
        var qty = parseInt(qtyInput.val()) || 0;
        
        if (qty < 100) {
            qtyInput.val(qty + 1);
        } else {
            alert("Maximum quantity is 100");
        }
    });

    $('.decrement-btn').click(function(e) {
        e.preventDefault();
        var qtyInput = $(this).siblings('.quantityInput');
        var qty = parseInt(qtyInput.val()) || 1;
        
        if (qty > 1) {
            qtyInput.val(qty - 1);
        }
    });
    
    // Form validation
    $('#orderForm').submit(function(e) {
        if (!selectedProductId) {
            e.preventDefault();
            alert("Please select a product");
            return false;
        }
        
        if (!selectedCategoryId) {
            e.preventDefault();
            alert("Please select a category option");
            return false;
        }
        
        return true;
    });
});
</script>

<style>
.product-card {
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid transparent;
    border-radius: 10px;
    padding: 5px;
}

.product-card.selected {
    border-color: #6FC7EA;
    background-color: #f8f9fa;
}

.changeBorder {
    border: 2px solid transparent;
    border-radius: 11px;
    transition: all 0.3s ease;
}

.product-card.selected .changeBorder {
    border-color: #6FC7EA;
}

.category-selection {
    border: 2px dashed rgba(1, 61, 103, 0.2);
    border-radius: 16px;
    background-color: #f8fbff;
}

.category-pill {
    border: 2px solid rgba(1, 61, 103, 0.2);
    border-radius: 14px;
    padding: 10px 18px;
    cursor: pointer;
    transition: all 0.2s ease;
    font-family: 'Poppins', sans-serif;
    color: #013D67;
    display: inline-flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}

.category-pill.selected,
.category-pill:hover {
    border-color: #6FC7EA;
    background-color: rgba(173, 215, 246, 0.25);
}

.category-pill span {
    display: inline-block;
    line-height: 1.2;
}

.category-prompt {
    border: 2px dashed rgba(1, 61, 103, 0.2);
    border-radius: 16px;
    background-color: #f8fbff;
}
</style>

<?php include('includes/footer.php'); ?>