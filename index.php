<?php
session_start();

if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/index.php");
        exit();
    } elseif ($_SESSION['role'] === 'staff') {
        header("Location: staff/staff_dashboard.php");
        exit();
    }
}
?>

<?php include('header.php'); ?>

<main class="d-flex justify-content-center align-items-center" style="height: 80vh;">
  <div class="text-center">
    <h1 class="mb-4">Login as</h1>

    <a href="login_admin.php?role=Admin" class="btn btn-primary btn-lg m-2">Admin</a>
    <a href="login_staff.php?role=Staff" class="btn btn-secondary btn-lg m-2">Staff</a>
  </div>
</main>

<?php include('footer.php'); ?>
