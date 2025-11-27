<?php 
    include('includes/header.php');
    include('../middleware/adminMid.php');
?>
<!--------------- EDIT CATEGORY PAGE --------------->
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <?php
                if(isset($_GET['id'])){
                    $id = (int) $_GET['id'];
                    $message = null;

                    if ($id > 0) {
                        try {
                            $stmt = $con->prepare('SELECT * FROM usermessage WHERE msg_id = :id LIMIT 1');
                            $stmt->execute(['id' => $id]);
                            $message = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
                        } catch (PDOException $e) {
                            error_log('[messageDetails] failed to load message: ' . $e->getMessage());
                        }
                    }

                    if($message){
                        $createdAtDisplay = af_format_local_datetime($message['created_at'] ?? null, 'Asia/Manila', 'UTC', 'F j, Y g:i A');
            ?>  
                        <div class="card mt-4">
                            <div class="card-header">
                                <h4 style="font-family: 'Poppins', sans-serif; font-size: 35px;">Message Details</h4>
                            </div>
                                <div class="card-body" style="font-family: 'Poppins'; margin-top:-40px;">
                                    <!--------------- FORM--------------->
                                    <div class="row">
                                        <div class="col-md-3 text-center">
                                            <div class="card shadow-sm rounded-3 p-2 mt-4">
                                                <h4>Message ID #<?= $id ?></h4>
                                                <br>
                                                <h6 class="detailOd"><?= htmlspecialchars($createdAtDisplay); ?></h6>
                                            </div>
                                            <div class="card shadow-sm rounded-3 p-2 mt-4">
                                                <h4>Sender Details</h4>
                                                <br>
                                                <h6 class="detailOd"><?= htmlspecialchars($message['name']); ?></h6>
                                                <h6 class="detailOd"><?= htmlspecialchars($message['email']); ?></h6>
                                            </div>
                                        </div>
                                        <div class="col-md-9 text-center">
                                            <div class="card shadow-sm rounded-3 p-2 mt-4">
                                                <h4>Subject</h4>
                                                <br>
                                                <h6 class="detailOd" style="background-color: #F2F5F7; border-radius: 10px; padding: 10px"><?= htmlspecialchars($message['subject']); ?></h6>
                                            </div>
                                            <div class="card shadow-sm rounded-3 p-2 mt-4">
                                                <h4>Message</h4>
                                                <br>
                                                <h6 class="detailOd" style="background-color: #F2F5F7; border-radius: 10px; padding: 10px"><?= nl2br(htmlspecialchars($message['message'])); ?></h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
            <?php
                    }else{
                        ?>
                        <div class="card shadow-sm rounded-3 p-3 mt-3 text-center" style="font-family: 'Poppins'">
                            <span>Message not found!</span>
                        </div>
                        <?php
                    }
                } else{
                    ?>
                    <div class="card shadow-sm rounded-3 p-3 mt-3 text-center" style="font-family: 'Poppins'">
                        <span>ID missing from url!</span>
                    </div>
                    <?php
                }
            ?>
            </div>
        </div>
    </div>
</div>
<!--------------- FOOTER --------------->
<?php include('includes/footer.php');?>
