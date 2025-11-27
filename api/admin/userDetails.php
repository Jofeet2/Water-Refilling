<?php 
    include('includes/header.php');
    include('../middleware/adminMid.php');

    $userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $userRow = null;
    $userError = null;

    if ($userId) {
        try {
            $stmt = $con->prepare('SELECT * FROM users WHERE user_id = :id LIMIT 1');
            $stmt->execute(['id' => $userId]);
            $userRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if (!$userRow) {
                $userError = 'User not found.';
            }
        } catch (PDOException $e) {
            error_log('[admin/userDetails.php] ' . $e->getMessage());
            $userError = 'Unable to load user details. Please try again later.';
        }
    } else {
        $userError = 'ID missing or invalid in the URL.';
    }
?>
<!--------------- EDIT CATEGORY PAGE --------------->
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <?php if ($userRow): ?>
                        <div class="card mt-4">
                        <div class="card-header">
                            <h4 style="font-family: 'Poppins', sans-serif; font-size: 35px;">User Details</h4>
                        </div>
                            <div class="card-body">
                                <!--------------- FORM--------------->
                                <div class="row" style="font-family: 'Poppins', sans-serif;">
                                        <div class="col-md-6 mb-3"> 
                                            <div class="form-group">
                                                <input type="hidden" name="category_id" value="<?=$userRow['user_id']; ?>">
                                                <label for="">Name</label>
                                                <input type="text" value="<?=$userRow['name']; ?>" class="form-control" name="name" id="name" disabled>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-3"> 
                                            <div class="form-group">
                                                <label for="">Email</label>
                                                <input type="text" value="<?=$userRow['email']; ?>" class="form-control" name="email" disabled>
                                            </div>
                                        </div>
                                        <div class="col-md-12 mb-3"> 
                                            <div class="form-group">
                                                <label for="">Phone</label>
                                                <input type="text" value="<?=$userRow['phone']; ?>" class="form-control" name="phone" disabled>
                                            </div>
                                        </div>
                                        <div class="col-md-12 mb-3"> 
                                            <div class="form-group">
                                                <label for="">Address</label>
                                                <textarea class="form-control" name="address" id="description" rows="3" disabled><?=$userRow['address']; ?></textarea>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-3"> 
                                            <div class="form-group form-check">
                                            <input type="checkbox" <?= $userRow['role'] ? "checked":""?> class="form-check-input CheckMe" name="status" disabled id="status">
                                                <label for="">Role (Check if Admin) </label><br>
                                            </div>
                                        </div>
                                    </div>
                            </div>
                        </div>
            <?php elseif ($userError): ?>
                <div class="alert alert-danger mt-4" role="alert">
                    <?= htmlspecialchars($userError); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<!--------------- FOOTER --------------->
<?php include('includes/footer.php');?>
