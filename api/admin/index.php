<?php
    include('includes/header.php');
    include('../middleware/adminMid.php');
    include('dashboard.php');

    $profitChartRows = [];
    $performanceRange = [];
    for ($i = 6; $i >= 0; $i--) {
        $dateKey = date('Y-m-d', strtotime("-$i days"));
        $performanceRange[$dateKey] = [
            'label' => date('M j', strtotime($dateKey)),
            'completed' => 0,
            'revenue' => 0,
        ];
    }

    try {
        $recentStmt = $con->prepare(
            "SELECT DATE(order_at) AS order_day, COUNT(*) AS completed_orders, SUM(grand_total) AS total_revenue
             FROM order_transac
             WHERE status = 'Completed' AND order_at >= CURRENT_DATE - INTERVAL '6 days'
             GROUP BY order_day
             ORDER BY order_day"
        );
        $recentStmt->execute();
        while ($row = $recentStmt->fetch(\PDO::FETCH_ASSOC)) {
            $key = $row['order_day'];
            if (isset($performanceRange[$key])) {
                $performanceRange[$key]['completed'] = (int) $row['completed_orders'];
                $performanceRange[$key]['revenue'] = (float) $row['total_revenue'];
            }
        }
    } catch (\PDOException $e) {
        error_log('[admin/index.php] 7-day performance query failed: ' . $e->getMessage());
    }

    $performanceLabels = array_column($performanceRange, 'label');
    $performanceCompleted = array_column($performanceRange, 'completed');
    $performanceRevenue = array_column($performanceRange, 'revenue');

    foreach ($performanceRange as $range) {
        $profitChartRows[] = [$range['label'], (float) $range['revenue']];
    }
?>

<script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js" integrity="sha384-gTMT7HjED6oToFvl4xMHppeZE/qPIiH0amv4PBH4GXmbCZQj5QgmEP1Wbgl2LJ1u" crossorigin="anonymous"></script>
<script type="text/javascript">
    google.charts.load('current', {'packages':['corechart']});
    google.charts.setOnLoadCallback(drawChart);

    function drawChart() {
        var profitData = new google.visualization.DataTable();
        profitData.addColumn('string', 'Date');
        profitData.addColumn('number', 'Profit');
        profitData.addRows(<?php echo json_encode($profitChartRows); ?>);

        var options = {
            title: '7-Day Profit Trend',
            curveType: 'function',
            legend: { position: 'top' },
            hAxis: { title: 'Date' },
            vAxis: { title: 'Profit (₱)' }
        };

        var chart = new google.visualization.LineChart(document.getElementById('curve_chart'));
        chart.draw(profitData, options);
    }
</script>


<div class="container">
    <div class="row" style="font-family: 'Poppins';">
        <div class="col-lg-8 position-relative z-index-2">
            <div class="card card-plain mb-4">
                <div class="card-body p-4">
                    <div class="row">
                        <div class="col-lg-8">
                                <h4 style="font-family: 'Poppins', sans-serif; font-size: 35px;">Dashboard</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
            <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
    <div class="card mb-2">
        <div class="card-header p-3 pt-2">
            <div class="icon icon-lg icon-shape bg-gradient-dark shadow-dark shadow text-center border-radius-xl mt-n4 position-absolute">
                <i class="material-icons opacity-10">weekend</i>
            </div>
            <div class="text-end pt-1">
                <p class="text-sm mb-0 text-capitalize">Done Today</p>
                <h4 class="mb-0"><?php echo number_format($totalDeliverToday); ?></h4>
            </div>
        </div>
        <hr class="dark horizontal my-0">
        <div class="card-footer p-3">
            <p class="mb-0"><span class="<?php echo $changeClass; ?> text-sm font-weight-bolder"><?php echo $changeText; ?></span></p>
        </div>
    </div>
</div>


            <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
    <div class="card mb-2">
        <div class="card-header p-3 pt-2 bg-transparent">
            <div class="icon icon-lg icon-shape bg-gradient-primary shadow-primary shadow text-center border-radius-xl mt-n4 position-absolute">
                <i class="material-icons opacity-10">leaderboard</i>
            </div>
            <div class="text-end pt-1">
                <p class="text-sm mb-0 text-capitalize">Pending Orders</p>
                <h4 class="mb-0"><?php echo number_format($totalOngoingOrders); ?></h4>
            </div>
        </div>
        <hr class="dark horizontal my-0">
        <div class="card-footer p-3">
            <p class="mb-0"><span class="<?php echo ($percentageChange >= 0) ? 'text-success' : 'text-danger'; ?> text-sm font-weight-bolder"><?php echo $changeTxt; ?><span style="color: black;"> compared 5 hrs ago</span></span></p>
        </div>
    </div>
</div>


<div class="col-lg-3 col-md-6 col-sm-6 mb-3">
    <div class="card mb-2">
        <div class="card-header p-3 pt-2 bg-transparent">
            <div class="icon icon-lg icon-shape bg-gradient-success shadow-success text-center border-radius-xl mt-n4 position-absolute">
                <i class="material-icons opacity-10">store</i>
            </div>
            <div class="text-end pt-1">
                <p class="text-sm mb-0 text-capitalize">Today's Profit</p>
                <h4 class="mb-0"><span style="font-family: 'Poppins', sans-serif;">₱<?php echo number_format($todayRevenue); ?>.00</span></h4>
            </div>
        </div>
        <hr class="horizontal my-0 dark">
        <div class="card-footer p-3">
            <?php
            // Format percentage change text and determine styling based on the change
            if ($yesterdayRevenue != 0) {
                $percentageChange = (($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100;
                $changeClass = ($percentageChange > 0) ? 'text-danger' : 'text-success';
                $changeSymbol = ($percentageChange > 0) ? '-' : '+';
                $changeText = sprintf('%s%.1f%% than yesterday', $changeSymbol, abs($percentageChange));
            } else {
                $changeText = 'No data yesterday';
                $changeClass = 'text-muted';
            }
            ?>
            <p class="mb-0"><span class="<?php echo $changeClass; ?> text-sm font-weight-bolder"><?php echo $changeText; ?></span></p>
        </div>
    </div>
</div>


                <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
                    <div class="card mb-2">
                        <div class="card-header p-3 pt-2 bg-transparent">
                            <div class="icon icon-lg icon-shape bg-gradient-info shadow-info text-center border-radius-xl mt-n4 position-absolute">
                                <i class="material-icons opacity-10">person_add</i>
                            </div>
                            <div class="text-end pt-1">
                                <p class="text-sm mb-0 text-capitalize ">Users</p>
                                <h4 class="mb-0 "><?php echo number_format($totalUsers); ?></h4>
                            </div>
                        </div>
                        <hr class="horizontal my-0 dark">
                        <div class="card-footer p-3">
                            <?php
                            // Example of dynamic message based on recent additions
                            if ($newUsersCount > 0) {
                                echo "<p class='mb-0'>New user registered!</p>";
                            } else {
                                echo "<p class='mb-0'>Just updated</p>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            <div id="curve_chart" style="margin-left: 40px; margin-top: 20px; margin-bottom: 20px; width: 900px; height: 500px"></div>
        </div>
    </div>
</div>
<!--------------- ALERTIFY JS --------------->
<?php include('includes/footer.php');?>
