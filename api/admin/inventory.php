<?php
    include('includes/header.php');
    include('../middleware/adminMid.php');
    include('includes/messages.php');
?>
<!--------------- INVENTORY MANAGEMENT PAGE --------------->
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card mt-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 style="font-family: 'Poppins', sans-serif; font-size: 35px;">Inventory Management</h4>
                    <a href="addProduct.php" class="btn BlueBtn"><i class="fas fa-plus"></i> Add New Product</a>
                </div>
                <div class="card-body">
</div>
                    <!--------------- INVENTORY TABLE --------------->
                    <table class="table text-center">
                        <thead>
                            <tr>
                                <th class="d-none d-lg-table-cell">ID</th>
                                <th>Product Name</th>
                                <th class="d-none d-lg-table-cell">Size</th>
                                <th class="d-none d-lg-table-cell">Image</th>
                                <th>Stock Quantity</th>
                                <th>Stock Status</th>
                                <th class="d-none d-lg-table-cell">Last Updated</th>
                                <th>Edit</th>
                                <th>Delete</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                                // GET PRODUCT INVENTORY DATA
                                $products = getData("product");
                                if(!empty($products)) {
                                    foreach($products as $item) {
                                        $stockStatus = $item['quantity'] > 0 ? "<span class='text-success'>In Stock</span>" : "<span class='text-danger'>Out of Stock</span>";
                            ?>
                                        <tr style="vertical-align: middle;">
                                            <td class="d-none d-lg-table-cell"><?= $item['id']; ?></td>
                                            <td><?= $item['name']; ?></td>
                                            <td class="d-none d-lg-table-cell"><?= $item['size']; ?></td>
                                            <td class="d-none d-lg-table-cell">
                                                <img src="../uploads/<?= $item['image']; ?>" 
                                                     width="50px" height="50px" 
                                                     alt="<?= $item['name']; ?>">
                                            </td>
                                            <td><?= $item['quantity']; ?></td>
                                            <td><?= $stockStatus; ?></td>
                                            <?php
                                                $rawUpdatedAt = $item['updated_at'] ?? $item['created_at'] ?? null;
                                                $updatedAtDisplay = af_format_local_datetime($rawUpdatedAt);
                                            ?>
                                            <td class="d-none d-lg-table-cell"><?= htmlspecialchars($updatedAtDisplay); ?></td>
                                            <td>
                                                <a href="editInventory.php?id=<?= $item['id']; ?>" 
                                                   class="btn BlueBtn">
                                                   Restock/Edit
                                                </a>
                                            </td>
                                            <td>
                                                <form action="codes.php" method="POST">
                                                    <input type="hidden" name="product_id" 
                                                           value="<?= $item['id']; ?>">
                                                    <button type="submit" class="btn RedBtn" 
                                                            name="deleteProduct_button">
                                                        Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                            <?php
                                    }
                                } else {
                            ?>
                                    <tr>
                                        <td colspan="9"><br>No inventory records found</td>
                                    </tr>
                            <?php
                                }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<!--------------- FOOTER --------------->
<?php include('includes/footer.php'); ?>
