<?php
include('../db_connect.php');

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT"); 
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: /ims_project/login_admin.php");
    exit;
}


if (isset($_POST['addItem'])) {
  $name = $_POST['item_name'];
  $category = $_POST['category_id'];
  $quantity = $_POST['stock_quantity'];
  $price = $_POST['unit_price'];

  $sql = "INSERT INTO items (item_name, category_id, stock_quantity, unit_price, created_at)
          VALUES ('$name', '$category', '$quantity', '$price', NOW())";

  if ($conn->query($sql)) {
    header("Location: items.php?success=1");
    exit;
  } else {
    echo "Error: " . $conn->error;
  }
}


if (isset($_GET['delete'])) {
  $id = intval($_GET['delete']);
  $conn->query("DELETE FROM items WHERE item_id = $id");
  header("Location: items.php?deleted=1");
  exit;
}


if (isset($_POST['updateItem'])) {
  $id = $_POST['item_id'];
  $name = $_POST['item_name'];
  $category = $_POST['category_id'];
  $quantity = $_POST['stock_quantity'];
  $price = $_POST['unit_price'];

  $sql = "UPDATE items SET 
          item_name='$name', 
          category_id='$category', 
          stock_quantity='$quantity', 
          unit_price='$price'
          WHERE item_id='$id'";

  if ($conn->query($sql)) {
    header("Location: items.php?updated=1");
    exit;
  } else {
    echo "Error: " . $conn->error;
  }
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Items · Inventory System</title>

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
          <li class="nav-item"><a class="nav-link" href="index.php"><span data-feather="home"></span> Dashboard</a></li>
          <li class="nav-item"><a class="nav-link active" href="items.php"><span data-feather="shopping-cart"></span> Items</a></li>
          <li class="nav-item"><a class="nav-link" href="#"><span data-feather="users"></span> Categories</a></li>
          <li class="nav-item"><a class="nav-link" href="#"><span data-feather="bar-chart-2"></span> Reports</a></li>
        </ul>
      </div>
    </nav>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">

      <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success mt-3">✅ Item added successfully!</div>
      <?php elseif (isset($_GET['deleted'])): ?>
        <div class="alert alert-danger mt-3">🗑️ Item deleted successfully!</div>
      <?php elseif (isset($_GET['updated'])): ?>
        <div class="alert alert-info mt-3">✏️ Item updated successfully!</div>
      <?php endif; ?>

      <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Manage Items</h1>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addItemModal">+ Add Item</button>
      </div>

      <div class="table-responsive">
        <table id="itemsTable" class="table table-striped table-bordered table-sm align-middle">
          <thead class="table-dark">
            <tr>
              <th>#</th>
              <th>Item Name</th>
              <th>Category</th>
              <th>Quantity</th>
              <th>Price</th>
              <th>Date Added</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $sql = "SELECT * FROM items ORDER BY created_at ASC";
            $result = $conn->query($sql);
            $i = 1;

            if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>
                        <td>$i</td>
                        <td>{$row['item_name']}</td>
                        <td>{$row['category_id']}</td>
                        <td>{$row['stock_quantity']}</td>
                        <td>{$row['unit_price']}</td>
                        <td>{$row['created_at']}</td>
                        <td>
                        <button class='btn btn-sm btn-warning editBtn'
                            data-id='{$row['item_id']}'
                            data-name='{$row['item_name']}'
                            data-cat='{$row['category_id']}'
                            data-qty='{$row['stock_quantity']}'
                            data-price='{$row['unit_price']}'>Edit</button>
                        <a href='items.php?delete={$row['item_id']}' 
                            class='btn btn-sm btn-danger' 
                            onclick='return confirm(\"Delete this item?\")'>Delete</a>
                        </td>
                    </tr>";
                $i++;
            }
            } else {
            echo "<tr><td colspan='7' class='text-center'>No data found</td></tr>";
            }
            $conn->close();
            ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</div>


<div class="modal fade" id="addItemModal" tabindex="-1" aria-labelledby="addItemLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add New Item</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3"><label>Item Name</label><input type="text" name="item_name" class="form-control" required></div>
        <div class="mb-3"><label>Category ID</label><input type="text" name="category_id" class="form-control" required></div>
        <div class="mb-3"><label>Quantity</label><input type="number" name="stock_quantity" class="form-control" required></div>
        <div class="mb-3"><label>Unit Price</label><input type="number" step="0.01" name="unit_price" class="form-control" required></div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="addItem" class="btn btn-primary">Add Item</button>
      </div>
    </form>
  </div>
</div>


<div class="modal fade" id="editItemModal" tabindex="-1" aria-labelledby="editItemLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Item</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="item_id" id="edit_id">
        <div class="mb-3"><label>Item Name</label><input type="text" name="item_name" id="edit_name" class="form-control" required></div>
        <div class="mb-3"><label>Category ID</label><input type="text" name="category_id" id="edit_cat" class="form-control" required></div>
        <div class="mb-3"><label>Quantity</label><input type="number" name="stock_quantity" id="edit_qty" class="form-control" required></div>
        <div class="mb-3"><label>Unit Price</label><input type="number" step="0.01" name="unit_price" id="edit_price" class="form-control" required></div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="updateItem" class="btn btn-success">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script src="/ims_project/assets/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/feather-icons@4.28.0/dist/feather.min.js"></script>

<style>
  .alert {
    transition: opacity 0.5s ease-in-out, transform 0.5s ease-in-out;
  }
</style>

<script>


  
  $(document).ready(function() {
    feather.replace();

    const table = $('#itemsTable').DataTable({
      order: [[0, 'desc']]
    });

    // Global search for DataTables
    $('#globalSearch').on('keyup', function() {
      table.search(this.value).draw();
    });

    // Handle edit button click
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
<script>

  fetch(window.location.href, { method: 'HEAD', cache: 'no-store' })
    .then(() => {
      <?php if (!isset($_SESSION['username'])): ?>
        window.location.href = '../../login_admin.php';
      <?php endif; ?>
    });
</script>
