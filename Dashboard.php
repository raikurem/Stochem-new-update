<?php
session_start();
$display_user = isset($_SESSION['username']) ? $_SESSION['username'] : "User0128";

// Database Connections
$conn_stochem = mysqli_connect("localhost", "root", "", "stochem_db");
$conn_chemistry = mysqli_connect("localhost", "root", "", "data_chemistry");

if (!$conn_stochem || !$conn_chemistry) {
    die("Database Connection Error: " . mysqli_connect_error());
}

// 1. TOTAL EQUIPMENTS
$q_equip = mysqli_query($conn_chemistry, "SELECT COUNT(*) as total FROM items");
$res_equip = mysqli_fetch_assoc($q_equip);

// 2. TOTAL BORROWERS
$q_borrow = mysqli_query($conn_chemistry, "SELECT COUNT(*) as total FROM clients"); 
$res_borrow = mysqli_fetch_assoc($q_borrow);

// 3. UNAVAILABLE COUNT (FIXED)
$q_unavail = mysqli_query($conn_chemistry, "SELECT COUNT(*) as total FROM items WHERE status = 'unavailable'");
$res_unavail = mysqli_fetch_assoc($q_unavail);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Dashboard - StoChem</title>
    
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    
    <style>
        :root { --stochem-navy: #001d3d; --stochem-blue: #003566; --stochem-accent: #0077b6; }
        body { background-color: #f0f2f5; font-family: 'Inter', sans-serif; }
        .bg-stochem-dark { background-color: var(--stochem-navy) !important; }
        .sb-sidenav-dark { background: linear-gradient(180deg, var(--stochem-navy) 0%, #000814 100%); }

        .neumorphic-card { width: 100%; max-width: 250px; height: 200px; border-radius: 30px; background: #ffffff; box-shadow: 10px 10px 20px #d1d9e6, -10px -10px 20px #ffffff; display: flex; flex-direction: column; align-items: center; justify-content: center; transition: 0.3s ease; border: none; text-decoration: none !important; color: inherit; }
        .neumorphic-card:hover { transform: translateY(-5px); }
        .card-number { font-size: 2.2rem; font-weight: 800; color: var(--stochem-blue); }
        .card-label { font-size: 0.8rem; font-weight: 700; color: #555; letter-spacing: 1px; }

        .custom-glass-card { background: #ffffff; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; border: none; }
        .stochem-header { background-color: var(--stochem-blue); color: white; padding: 1rem 1.2rem; }
        
        .table thead th { background-color: #f8f9fa; font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: #555; }
        .status-badge { padding: 4px 10px; border-radius: 8px; font-size: 0.7rem; font-weight: 700; }
        .bg-active { background-color: #e3fcef; color: #008a52; }
        .bg-unavailable { background-color: #ffe5e5; color: #d90429; } 
    </style>
</head>
<body class="sb-nav-fixed">
    <nav class="sb-topnav navbar navbar-expand navbar-dark bg-stochem-dark shadow">
        <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <a class="navbar-brand ps-3 d-flex align-items-center fw-bold fs-4" href="Dashboard.php">
    <img src="assets\img\stochem logo.png" alt="Logo" width="30" height="30" class="d-inline-block align-top me-2">
    <span>StoChem <span class="text-info">System</span></span>
        
        
    </nav>

    <div id="layoutSidenav">
        <div id="layoutSidenav_nav">
            <nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
                <div class="sb-sidenav-menu">
                   <div class="nav">
    
    
    <a class="nav-link" href="Account(admin).php">
        <div class="sb-nav-link-icon"><i class="fas fa-users-cog text-info"></i></div>
        ACCOUNTS
    </a>
    
    <a class="nav-link  active text-white" href="Dashboard.php">
        <div class="sb-nav-link-icon"><i class="fas fa-tachometer-alt text-info"></i></div>
        DASHBOARD
    </a>
    
    <a class="nav-link" href="Equipment(admin).php">
        <div class="sb-nav-link-icon"><i class="fas fa-vials text-info"></i></div>
        EQUIPMENTS
    </a>
    
    <a class="nav-link" href="Borrowers(admin).php">
        <div class="sb-nav-link-icon"><i class="fas fa-user-tag text-info"></i></div>
        BORROWERS
    </a>
    
    <a class="nav-link" href="charts.php">
        <div class="sb-nav-link-icon"><i class="fas fa-file-alt text-info"></i></div>
        REPORTS
    </a>
    
    <a class="nav-link" href="Aboutus.php">
        <div class="sb-nav-link-icon"><i class="fas fa-info-circle text-info"></i></div>
        ABOUT US
    </a>
</div>
                </div>
                <div class="sb-sidenav-footer">
                    <div class="small">Logged in as:</div>
                    <span class="text-info fw-bold"><?php echo isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Admin'; ?></span>
                </div>
            </nav>
        </div>

        <div id="layoutSidenav_content">
            <main>
                <div class="container-fluid px-4">
                    <h1 class="mt-4 fw-bold text-navy">Dashboard Overview</h1>
                    <hr class="mb-4">

                    <div class="row g-4 mb-4 justify-content-center">
                        <div class="col-xl-4 col-md-6 d-flex justify-content-center">
                            <a href="Equipment(admin).php" class="neumorphic-card">
                                <i class="fas fa-flask fa-2x mb-2 text-primary"></i>
                                <span class="card-label">EQUIPMENTS</span>
                                <div class="card-number"><?php echo $res_equip['total']; ?></div>
                            </a>
                        </div>
                        <div class="col-xl-4 col-md-6 d-flex justify-content-center">
                            <a href="Borrowers(admin).php" class="neumorphic-card">
                                <i class="fas fa-users fa-2x mb-2 text-info"></i>
                                <span class="card-label">BORROWERS</span>
                                <div class="card-number"><?php echo $res_borrow['total']; ?></div>
                            </a>
                        </div>
                        <div class="col-xl-4 col-md-6 d-flex justify-content-center">
                            <div class="neumorphic-card">
                                <i class="fas fa-exclamation-triangle fa-2x mb-2 text-danger"></i>
                                <span class="card-label">UNAVAILABLE</span>
                                <div class="card-number"><?php echo $res_unavail['total']; ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="card custom-glass-card">
                                <div class="stochem-header d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Inventory Snapshot</h6>
                                    <a href="Equipment(admin).php" class="btn btn-xs btn-outline-light btn-sm">View All</a>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th class="ps-3">Item Name</th>
                                                    <th class="text-center">Qty</th>
                                                    <th class="text-center">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
$q_snap = mysqli_query($conn_chemistry, "SELECT item, quantity, status FROM items LIMIT 6");
while($row = mysqli_fetch_assoc($q_snap)) {
    $status_display = $row['status'];
    $status_check = strtolower($status_display);

    
    if ($status_check == 'unavailable') {
        $status_class = 'bg-unavailable';
    } else {
        $status_class = 'bg-active';
    }
    
    echo "<tr>
        <td class='ps-3 fw-bold small'>{$row['item']}</td>
        <td class='text-center small'>{$row['quantity']}</td>
        <td class='text-center'><span class='status-badge {$status_class}'>{$status_display}</span></td>
    </tr>";
}
?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <div class="card custom-glass-card">
                                <div class="stochem-header">
                                    <h6 class="mb-0 fw-bold"><i class="fas fa-bell me-2"></i>Recent Borrowers</h6>
                                </div>
                                <div class="card-body">
                                    <?php
                                    $q_recent = mysqli_query($conn_chemistry, "SELECT First_Name, Last_Name, Item_Borrowed, Date FROM clients ORDER BY Date DESC LIMIT 3");
                                    if(mysqli_num_rows($q_recent) > 0) {
                                        while($act = mysqli_fetch_assoc($q_recent)) {
                                            echo "<div class='d-flex align-items-center mb-3 border-bottom pb-2'>
                                                <div class='flex-shrink-0 bg-info text-white rounded-circle d-flex align-items-center justify-content-center' style='width: 40px; height: 40px;'>
                                                    <i class='fas fa-user small'></i>
                                                </div>
                                                <div class='ms-3'>
                                                    <div class='small fw-bold'>{$act['First_Name']} {$act['Last_Name']}</div>
                                                    <div class='text-muted' style='font-size: 0.7rem;'>Borrowed: <span class='text-primary'>{$act['Item_Borrowed']}</span></div>
                                                    <div class='text-info' style='font-size: 0.65rem;'>{$act['Date']}</div>
                                                </div>
                                            </div>";
                                        }
                                    } else {
                                        echo "<p class='text-center text-muted small p-3'>No recent activity found.</p>";
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div> 
            </main><br><br>
            
            <footer class="py-4 bg-white mt-auto border-top">
                <div class="container-fluid px-4">
                    <div class="d-flex align-items-center justify-content-center small">
                        <div class="text-muted">Copyright &copy; StoChem Inventory 2026</div>
                    </div>
                </div>
            </footer>
        </div> 
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.addEventListener('DOMContentLoaded', event => {
            const sidebarToggle = document.body.querySelector('#sidebarToggle');
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', event => {
                    event.preventDefault();
                    document.body.classList.toggle('sb-sidenav-toggled');
                });
            }
        });
    </script>
</body>
</html> 