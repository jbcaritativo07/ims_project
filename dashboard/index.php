<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: /ims_project/login_admin.php");
    exit;
}
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard · Inventory System</title>

    <link href="/ims_project/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="/ims_project/dashboard/dashboard.css" rel="stylesheet">
  </head>
  <body>
    
<header class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
  <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3" href="#">Inventory System</a>
  <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" 
          data-bs-toggle="collapse" data-bs-target="#sidebarMenu" 
          aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
  </button>
  <input class="form-control form-control-light w-100" type="text" id="globalSearch" placeholder="Search items..." aria-label="Search">
  <div class="navbar-nav">
    <div class="nav-item text-nowrap">
      <a class="nav-link px-3" href="..\logout.php">Sign out</a>
    </div>
  </div>
</header>

<div class="container-fluid">
  <div class="row">
    <!-- Sidebar -->
    <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
      <div class="position-sticky pt-3">
        <ul class="nav flex-column">
          <li class="nav-item"><a class="nav-link active" href="#"><span data-feather="home"></span> Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="items.php"><span data-feather="shopping-cart"></span> Items</a></li>
          <li class="nav-item"><a class="nav-link" href="#"><span data-feather="users"></span> Categories</a></li>
          <li class="nav-item"><a class="nav-link" href="#"><span data-feather="bar-chart-2"></span> Reports</a></li>
        </ul>
      </div>
    </nav>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Dashboard</h1>
      </div>

      <?php
      include('../db_connect.php');

      $stock_sql = "SELECT item_name, stock_quantity FROM items ORDER BY created_at ASC";
      $stock_result = $conn->query($stock_sql);

      $itemNames = [];
      $quantities = [];

      while ($row = $stock_result->fetch_assoc()) {
        $itemNames[] = $row['item_name'];
        $quantities[] = (int)$row['stock_quantity'];
      }

      $sales_sql = "
        SELECT 
          MONTH(purchase_date) AS month, 
          SUM(total_amount) AS total_sales 
        FROM purchases 
        WHERE YEAR(purchase_date) = YEAR(CURDATE())
        GROUP BY MONTH(purchase_date)
        ORDER BY MONTH(purchase_date)
      ";

      $sales_result = $conn->query($sales_sql);
      $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
      $salesData = array_fill(0, 12, 0);

      while ($row = $sales_result->fetch_assoc()) {
        $salesData[$row['month'] - 1] = (float)$row['total_sales'];
      }

      $revenue_result = $conn->query("SELECT SUM(total_amount) AS total FROM purchases");
      $revenue = $revenue_result->fetch_assoc()['total'] ?? 0;

      $sales_count = $conn->query("SELECT COUNT(*) AS total FROM purchases")->fetch_assoc()['total'] ?? 0;
      $customer_count = $conn->query("SELECT COUNT(DISTINCT user_id) AS total FROM purchases")->fetch_assoc()['total'] ?? 0;
      $pending_deliveries = $conn->query("SELECT COUNT(*) AS total FROM deliveries WHERE status = 'pending'")->fetch_assoc()['total'] ?? 0;

      $conn->close();
      ?>

      <!-- TOP DASHBOARD CARDS -->
      <div class="row g-4 mb-4">
        <div class="col-md-3">
          <div class="card text-white bg-success shadow-sm p-3">
            <h6 class="text-uppercase mb-1">Revenue</h6>
            <h3>₱<?= number_format($revenue, 2) ?></h3>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card text-white bg-primary shadow-sm p-3">
            <h6 class="text-uppercase mb-1">Sales</h6>
            <h3><?= $sales_count ?></h3>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card text-white bg-info shadow-sm p-3">
            <h6 class="text-uppercase mb-1">Customers</h6>
            <h3><?= $customer_count ?></h3>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card text-white bg-warning shadow-sm p-3">
            <h6 class="text-uppercase mb-1">Pending Deliveries</h6>
            <h3><?= $pending_deliveries ?></h3>
          </div>
        </div>
      </div>

      <!-- CHARTS -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="card shadow-sm border-0">
            <div class="card-header bg-light fw-bold">Monthly Sales Overview</div>
            <div class="card-body"><canvas id="salesChart" height="130"></canvas></div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="card shadow-sm border-0">
            <div class="card-header bg-danger text-white fw-bold">Low Stock Items</div>
            <div class="card-body" style="overflow-x: auto;"><canvas id="stockChart" height="130"></canvas></div>
          </div>
        </div>
      </div>

      <!-- RECENT ITEMS + PURCHASE HISTORY -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="card shadow-sm border-0">
            <div class="card-header bg-light fw-bold">Recent Items</div>
            <div class="card-body" style="max-height: 350px; overflow-y: auto;">
              <table class="table table-striped table-sm align-middle">
                <thead class="table-light">
                  <tr>
                    <th>#</th>
                    <th>Item Name</th>
                    <th>Category</th>
                    <th>Quantity</th>
                    <th>Price</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  include('../db_connect.php');
                  $sql = "SELECT * FROM items ORDER BY created_at DESC LIMIT 8";
                  $result = $conn->query($sql);
                  $i = 1;
                  while ($row = $result->fetch_assoc()) {
                    echo "<tr>
                            <td>$i</td>
                            <td>{$row['item_name']}</td>
                            <td>{$row['category_id']}</td>
                            <td>{$row['stock_quantity']}</td>
                            <td>₱" . number_format($row['unit_price'], 2) . "</td>
                          </tr>";
                    $i++;
                  }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="col-md-6">
          <div class="card shadow-sm border-0">
            <div class="card-header bg-light fw-bold">Purchase History</div>
            <div class="card-body" style="max-height: 350px; overflow-y: auto;">
              <table class="table table-striped table-sm align-middle">
                <thead class="table-light">
                  <tr>
                    <th>#</th>
                    <th>Purchase ID</th>
                    <th>Delivery Date</th>
                    <th>Status</th>
                    <th>Total</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $sql = "SELECT p.purchase_id, d.delivery_date, d.status, p.total_amount 
                          FROM purchases p
                          LEFT JOIN deliveries d ON p.purchase_id = d.purchase_id
                          ORDER BY p.purchase_id DESC
                          LIMIT 8";
                  $result = $conn->query($sql);
                  $i = 1;
                  while ($row = $result->fetch_assoc()) {
                    $status = strtolower($row['status']);
                    $badge = match ($status) {
                      'pending' => "<span class='badge bg-warning text-dark'>Pending</span>",
                      'completed' => "<span class='badge bg-success'>Delivered</span>",
                      'cancelled' => "<span class='badge bg-danger'>Cancelled</span>",
                      default => "<span class='badge bg-secondary'>N/A</span>"
                    };
                    echo "<tr>
                            <td>$i</td>
                            <td>{$row['purchase_id']}</td>
                            <td>{$row['delivery_date']}</td>
                            <td>{$badge}</td>
                            <td>₱" . number_format($row['total_amount'], 2) . "</td>
                          </tr>";
                    $i++;
                  }
                  $conn->close();
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </main>

  </div>
</div>

<!-- Scripts -->
<script src="/ims_project/assets/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/feather-icons@4.28.0/dist/feather.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  const months = <?php echo json_encode($months); ?>;
  const salesData = <?php echo json_encode($salesData); ?>;
  const itemNames = <?php echo json_encode($itemNames); ?>;
  const stockQuantities = <?php echo json_encode($quantities); ?>;

  const salesCtx = document.getElementById('salesChart').getContext('2d');
  new Chart(salesCtx, {
    type: 'line',
    data: {
      labels: months,
      datasets: [{
        label: 'Sales (₱)',
        data: salesData,
        borderColor: '#5e72e4',
        backgroundColor: 'rgba(94, 114, 228, 0.1)',
        borderWidth: 2,
        tension: 0.4,
        fill: true,
        pointRadius: 0
      }]
    },
    options: {
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, ticks: { color: '#6c757d' } },
        x: { ticks: { color: '#6c757d' } }
      }
    }
  });

  const stockCtx = document.getElementById('stockChart').getContext('2d');

  const lowStockItems = itemNames
    .map((name, i) => ({ name, value: stockQuantities[i] }))
    .filter(item => item.value <= 10)
    .sort((a, b) => a.value - b.value);
  const filteredNames = lowStockItems.map(i => i.name);
  const filteredValues = lowStockItems.map(i => i.value);

  const barColors = filteredValues.map(qty =>
    qty <= 3 ? 'rgba(220,53,69,0.8)' : 'rgba(255,193,7,0.8)'
  );

  let stockChart = new Chart(stockCtx, {
    type: 'bar',
    data: {
      labels: filteredNames,
      datasets: [{
        label: 'Low Stock Level',
        data: filteredValues,
        backgroundColor: barColors,
        borderRadius: 6
      }]
    },
    options: {
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, ticks: { color: '#6c757d' } },
        x: { ticks: { color: '#6c757d' } }
      }
    }
  });

  const sortSelect = document.getElementById('sortStock');
  if (sortSelect) {
    sortSelect.addEventListener('change', function () {
      let sortedData = [...lowStockItems];

      if (this.value === 'asc') {
        sortedData.sort((a, b) => a.value - b.value);
      } else if (this.value === 'desc') {
        sortedData.sort((a, b) => b.value - a.value);
      }

      // Update chart
      stockChart.data.labels = sortedData.map(i => i.name);
      stockChart.data.datasets[0].data = sortedData.map(i => i.value);
      stockChart.update();
    });
  }

  $(document).ready(function() {
    feather.replace();

    const table = $('#itemsTable').DataTable({
      order: [[0, 'desc']]
    });

    $('#globalSearch').on('keyup', function() {
      table.search(this.value).draw();
    });

    $(document).on('click', '.editBtn', function() {
      $('#edit_id').val($(this).data('id'));
      $('#edit_name').val($(this).data('name'));
      $('#edit_cat').val($(this).data('cat'));
      $('#edit_qty').val($(this).data('qty'));
      $('#edit_price').val($(this).data('price'));
      $('#editItemModal').modal('show');
    });

    const alertBox = $('.alert');
    if (alertBox.length > 0) {
      setTimeout(() => {
        alertBox.css({
          opacity: '0',
          transform: 'translateY(-10px)'
        });
        setTimeout(() => alertBox.alert('close'), 500); 
      }, 3000);
    }
  });
</script>





</body>
</html>
