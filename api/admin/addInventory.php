<?php
include('includes/messages.php');
    include('includes/header.php');
    include('../middleware/adminMid.php');
    
?>
<!--------------- ADD CATEGORY PAGE --------------->
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card mt-4">
<div class="card-header d-flex justify-content-between align-items-center">
    <h4 style="font-family: 'Poppins', sans-serif; font-size: 35px;">Add New Product</h4>
    <a href="inventory.php" class="btn BlueBtn"><i class="fas fa-arrow-left"></i> Back to Inventory</a>
</div>
<div class="card-body">
    <?php include('includes/messages.php'); ?>
<!-- Update form fields with validation -->
<form action="codes.php" method="POST" enctype="multipart/form-data">
<div class="row" style="font-family: 'Poppins', sans-serif;">
    <div class="col-md-6 mb-3">
        <label>Name</label>
        <input type="text" class="form-control" name="name" required>
    </div>
    <div class="col-md-6 mb-3">
        <label>Size</label>
        <input type="text" class="form-control" name="size" required>
    </div>
    <div class="col-md-6 mb-3">
        <label>Initial Stock Quantity</label>
        <input type="number" class="form-control" name="quantity" min="0" required>
    </div>
    <div class="col-md-6 mb-3">
        <label>Selling Price</label>
        <div class="input-group">
            <span class="input-group-text">₱</span>
            <input type="number" class="form-control" name="selling_price" step="0.01" required>
        </div>
    </div>
    <div class="col-md-12 mb-3">
        <label>Product Image</label>
        <input type="file" class="form-control" name="image" accept="image/*" required>
    </div>
    <div class="col-md-12 mb-3">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="status" id="status">
            <label class="form-check-label" for="status">
                Available for Sale
            </label>
        </div>
    </div>
</div>
                            <!--------------- SAVE BUTTON--------------->
                            <div class="col-md-6 text-end">
                                <button type="submit" class="btn BlueBtn mt-2 md-w-10" name="addInventory_button" id="addCategSave">Save</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
</div>
        </div>
    </div>
</div>
<!--------------- FOOTER --------------->
<?php include('includes/footer.php');?>
