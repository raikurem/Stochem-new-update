<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$database = "data_chemistry";

$connection = new mysqli($servername, $username, $password, $database);

if ($connection->connect_error) {
    die("Connection failed: " . $connection->connect_error);
}

$error_msg = "";
$success_msg = "";  

// --- LOGIC PARA SA ADD, UPDATE, AT DELETE ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // 1. ADD ITEM
    if (isset($_POST['add_item_action'])) {
        $item = $connection->real_escape_string($_POST['item']);
        $quantity = $connection->real_escape_string($_POST['quantity']);
        $condition = $connection->real_escape_string($_POST['condition']);
        $status = strtoupper($connection->real_escape_string($_POST['status']));

        if (!empty($item)) {
            $sql = "INSERT INTO items (item, quantity, `condition`, status) VALUES ('$item', '$quantity', '$condition', '$status')";
            if ($connection->query($sql)) {
                header("Location: " . $_SERVER['PHP_SELF'] . "?msg=added");
                exit;
            }
        }
    }

    // 2. UPDATE ITEM
    if (isset($_POST['update_id'])) {
        $update_id = $_POST['update_id'];
        $item = $connection->real_escape_string($_POST['item']);
        $quantity = $connection->real_escape_string($_POST['quantity']);
        $condition = $connection->real_escape_string($_POST['condition']);
        $status = strtoupper($connection->real_escape_string($_POST['status']));

        $sql = "UPDATE items SET item = '$item', quantity = '$quantity', `condition` = '$condition', status = '$status' WHERE id = '$update_id'";
        if ($connection->query($sql)) {
            header("Location: " . $_SERVER['PHP_SELF'] . "?msg=updated");
            exit;
        }
    }
}

// 3. DELETE ITEM
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $sql = "DELETE FROM items WHERE id = '$delete_id'";
    if ($connection->query($sql)) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=deleted");
        exit;
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'added') $success_msg = "Item added successfully.";
    if ($_GET['msg'] == 'updated') $success_msg = "Item updated successfully.";
    if ($_GET['msg'] == 'deleted') $success_msg = "Item deleted successfully.";
}

// 4. BORROW ITEM LOGIC
if (isset($_POST['borrow_btn'])) {
    // Kunin ang mga general info
    $fname = $connection->real_escape_string($_POST['fname']);
    $lname = $connection->real_escape_string($_POST['lname']);
    $section = $connection->real_escape_string($_POST['section']);
    $teacher = $connection->real_escape_string($_POST['teacher']);
    $borrow_date = $connection->real_escape_string($_POST['date']);
    $return_date = $connection->real_escape_string($_POST['returnDate']);
    
    // Arrays para sa items
    $item_names = $_POST['item_names'];
    $quantities = $_POST['quantities'];

    $errors = [];

    // Validation (Stock Check)
    for ($i = 0; $i < count($item_names); $i++) {
        $item = $connection->real_escape_string($item_names[$i]);
        $qty = intval($quantities[$i]);

        $check_stock = $connection->query("SELECT quantity FROM items WHERE item = '$item'");
        $row = $check_stock->fetch_assoc();
        
        if ($row && $qty > $row['quantity']) {
            $errors[] = "Insufficient stock for: $item (Available: " . $row['quantity'] . ")";
        }
    }

    // Kung walang error, i-save sa 'clients' table
    if (empty($errors)) {
        for ($i = 0; $i < count($item_names); $i++) {
            $item = $connection->real_escape_string($item_names[$i]);
            $qty = intval($quantities[$i]);

            // Sinunod ang Column Names base sa screenshot: First_Name, Last_Name, Section, Item_Borrowed, quantity_borrowed, Date, returnDate
            $sql = "INSERT INTO clients (First_Name, Last_Name, Section, teacher, Item_Borrowed, quantity_borrowed, Date, returnDate) 
                    VALUES ('$fname', '$lname', '$section', '$teacher', '$item', '$qty', '$borrow_date', '$return_date')";
            
            if ($connection->query($sql)) {
                // I-update ang quantity at i-set sa UNAVAILABLE kung 0 na
                $update_sql = "UPDATE items 
                               SET quantity = quantity - $qty, 
                                   status = IF(quantity - $qty <= 0, 'UNAVAILABLE', status) 
                               WHERE item = '$item'";
                $connection->query($update_sql);
            }
        }
        echo "<script>window.location.href='Equipment(admin).php?msg=borrowed';</script>";
        exit;
    } else {
        $error_msg = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Equipments - StoChem Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <style>
       
    .btn-edit-custom, .btn-delete-custom {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        font-size: 0.85rem;
        white-space: nowrap; /* Iwasan ang pag-wrap ng text sa loob ng button */
    }

    /* Sa maliliit na screen (Mobile/Sidebar Open), itago ang text at ipakita lang ang icon */
    @media (max-width: 768px) {
        .btn-edit-custom span, .btn-delete-custom span {
            display: none; /* Itatago ang text na "Edit" at "Delete" */
        }
        .btn-edit-custom, .btn-delete-custom {
            padding: 8px 12px;
            width: 40px; /* Gawing square buttons */
        }
        .gap-2 {
            gap: 5px !important;
        }
    }
        :root { --stochem-navy: #001d3d; --stochem-blue: #003566; --stochem-accent: #0077b6; }
        body { background-color: #f0f2f5; font-family: 'Inter', sans-serif; }
        .bg-stochem-dark { background-color: var(--stochem-navy) !important; }
        .sb-sidenav-dark { background: linear-gradient(180deg, var(--stochem-navy) 0%, #000814 100%); }
        .custom-glass-card { background: #ffffff; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; border: none; }
        .stochem-header { background-color: var(--stochem-blue); color: white; padding: 1.2rem; }
        .status-pill { padding: 5px 12px; border-radius: 10px; font-size: 0.75rem; font-weight: 700; }
        .bg-success {
    background-color: #189ece !important; /* Eksaktong kulay ng Available status */
    color: white !important;
    text-transform: uppercase;
    font-weight: bold;
}
        .bg-poor { background-color: #fff3e0; color: #ef6c00; } 
        .bg-normal { background-color: #f0f2f5; color: #6c757d; }
        .badge-available { background-color: #198754; color: white; } 
        .badge-unavailable { background-color: #dc3545; color: white; }
        .uppercase-input { text-transform: uppercase; }
        .btn-edit-custom { background-color: #ffc107; color: #000; border: none; font-weight: bold; border-radius: 8px; padding: 6px 15px; transition: 0.3s; height: 38px; }
        .btn-delete-custom { background-color: #dc3545; color: #fff; border: none; font-weight: bold; border-radius: 8px; padding: 6px 15px; transition: 0.3s; text-decoration: none; display: inline-flex; align-items: center; height: 38px; }
        .btn-delete-custom:hover { background-color: #a71d2a; color: white; }
        .modal-content { border-radius: 20px; border: none; }
        .status-functional {
    background-color: #149ec8; /* Light green background */
    color: #f6f6f6;            /* Dark green text */
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 600;
}

.status-nonfunctional {
    background-color: #f8d7da; /* Light red background */
    color: #721c24;            /* Dark red text */
    padding: 4px 8px;
    border-radius: 4px;
}
        
        
    </style>
</head>
<body class="sb-nav-fixed">
    <nav class="sb-topnav navbar navbar-expand navbar-dark bg-stochem-dark shadow">
        <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <a class="navbar-brand ps-3 d-flex align-items-center fw-bold fs-4" href="Dashboard.php">
            <img src="assets/img/stochem logo.png" alt="Logo" width="30" height="30" class="d-inline-block align-top me-2">
            <span>StoChem <span class="text-info">System</span></span>
        </a>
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
    
    <a class="nav-link" href="Dashboard.php">
        <div class="sb-nav-link-icon"><i class="fas fa-tachometer-alt text-info"></i></div>
        DASHBOARD
    </a>
    
    <a class="nav-link  active text-white" href="Equipment(admin).php">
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
                    <div class="d-flex justify-content-between align-items-center">
                        <h1 class="mt-4 fw-bold text-navy">Equipment Inventory</h1>

                        <div class="mt-4">
                            <button class="btn btn-info text-white rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#itemListModal">
        <i class="fas fa-list me-1"></i> Item List
    </button>
                            <button class="btn btn-info text-white rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#borrowModal">
    <i class="fas fa-hand-holding me-2"></i> Borrow Item
</button>
                            
                            <button class="btn btn-success shadow-sm rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addItemModal">
                                <i class="fas fa-plus me-2"></i>Add New Item
                            </button>
                        </div>
                    </div><br>

                    
                    <hr class="mb-4">

                    

                    <div class="card custom-glass-card mb-4">
                        <div class="stochem-header">
                            <?php if(!empty($success_msg)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> <?php echo $success_msg; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if(!empty($error_msg)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <strong>Error!</strong><br> <?php echo $error_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
                            <h5 class="mb-0 fw-bold"><i class="fas fa-clipboard-list me-2 text-info"></i>Available Items List</h5>

                        </div>
                        <div class="card-body p-4">
                            <div class="table-responsive">
                            <table id="datatablesSimple" class="table table-hover align-middle w-100">
                                <thead>
                <tr>
                    <th style="width: 5%;">ID</th>
                    <th style="width: 10%;">Image</th>
                    <th style="width: 30%;">Item Name</th>
                    <th class="text-center" style="width: 10%;">Qty</th>
                    <th class="text-center" style="width: 15%;">Condition</th>
                    <th class="text-center" style="width: 15%;">Status</th>
                    <th class="text-center" style="width: 15%;">Action</th>
                </tr>
            </thead>
                                <tbody>
    <?php 
    $sql = "SELECT * FROM items";
    $result = $connection->query($sql);
    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()){
            $itemId = $row['id'] ?? $row['ID']; 
            $itemName = $row['item'];
            
            // --- LOGIC PARA SA PICTURE MAPPING ---
$imagePath = "assets/img/default.png"; // Default image kung walang match


if (stripos($itemName, 'Hoffman') !== false) {
    $imagePath = "assets/img/Hoffman Electrolysis Apparatus.jpg";
} elseif (stripos($itemName, 'Electrolysis') !== false) {
    $imagePath = "assets/img/Electrolysis apparatus.jpg";
} elseif (stripos($itemName, 'Electronic Balance') !== false) {
    $imagePath = "assets/img/Dual-Display-One-thousand-Electronic-Balance.jpg";
} elseif (stripos($itemName, 'Pocket Scale') !== false) {
    $imagePath = "assets/img/Electronic pocket scale.jpg";
} elseif (stripos($itemName, 'Stopwatch') !== false) {
    $imagePath = "assets/img/Stopwatch(Digitaal).jpg";
} elseif (stripos($itemName, 'Molecular Model') !== false) {
    $imagePath = "assets/img/Molecular Model set.webp";
} elseif (stripos($itemName, 'Orbital') !== false || stripos($itemName, 'Atom Model') !== false) {
    $imagePath = "assets/img/Orbital Atom model.jpg";
} elseif (stripos($itemName, 'Cork borer') !== false) {
    $imagePath = "assets/img/Cork borer.jpg";
} elseif (stripos($itemName, 'Mortar') !== false) {
    $imagePath = "assets/img/mortar-and-pestle.jpg";
} elseif (stripos($itemName, 'Brush') !== false) {
    $imagePath = "assets/img/Test tubes Brush.jpg";
} elseif (stripos($itemName, 'Beaker') !== false) {
    $imagePath = "assets/img/1.jpg";
} elseif (stripos($itemName, 'Erlenmeyer') !== false) {
    $imagePath = "assets/img/Erlenmeyer Flask.jpg";
} elseif (stripos($itemName, 'Volumetric Flask') !== false) {
    $imagePath = "assets/img/Volumetric Flask 250 mL.jpg";
} elseif (stripos($itemName, 'Graduated Cylinder') !== false) {
    $imagePath = "assets/img/Graduated-Cylinder.jpg";
} elseif (stripos($itemName, 'Test Tube') !== false) {
    $imagePath = "assets/img/2.webp";
} elseif (stripos($itemName, 'Watch Glass') !== false) {
    $imagePath = "assets/img/Watch Glass.jpg";
} elseif (stripos($itemName, 'Petri Dish') !== false) {
    $imagePath = "assets/img/Petri Dish.jpg";
} elseif (stripos($itemName, 'Evaporating Dish') !== false) {
    $imagePath = "assets/img/Evaporating Dish 75 mL.jpg";
} elseif (stripos($itemName, 'Vial') !== false) {
    $imagePath = "assets/img/VIAL.jpeg";
} elseif (stripos($itemName, 'Amber') !== false) {
    $imagePath = "assets/img/Reagent Bottle (Amber).webp";
} elseif (stripos($itemName, 'Transparent') !== false || stripos($itemName, 'Reagent Bottle') !== false) {
    $imagePath = "assets/img/Reagent Bottle Transparent Glass (250 mL).webp";
} elseif (stripos($itemName, 'Funnel') !== false) {
    $imagePath = "assets/img/12.jpg";
} elseif (stripos($itemName, 'Wash Bottle') !== false) {
    $imagePath = "assets/img/3.jpg";
} elseif (stripos($itemName, 'Thermometer') !== false) {
    $imagePath = "assets/img/Alcohol Thermometer.jpg";
} elseif (stripos($itemName, 'Stirring Rod') !== false) {
    $imagePath = "assets/img/stirring rod.jpg";
} elseif (stripos($itemName, 'Bunsen') !== false) {
    $imagePath = "assets/img/Bunsen Burner (Glass Type).jpg";
} elseif (stripos($itemName, 'Alcohol Burner') !== false) {
    $imagePath = "assets/img/Alcohol Burner (Glass, 150 mL).jpg";
} elseif (stripos($itemName, 'Weigh Dishes') !== false) {
    $imagePath = "assets/img/Hexagonal Weigh Dishes Set (50 mL).jpg";
} 
elseif (stripos($itemName, 'Goggles') !== false) {
    $imagePath = "assets/img/Safety Goggles.jpg";
} elseif (stripos($itemName, 'Gloves') !== false) {
    $imagePath = "assets/img/Hand Gloves for Solvent and Acid.jpg";
}


            // --- CONDITION AND STATUS COLOR LOGIC ---
            $c = strtolower($row['condition']);
$condClass = "bg-secondary"; // Default na kulay (Gray)

// Baguhin ang 'bg-excellent' sa 'bg-success' para maging Green gaya ng Available status
if(strpos($c, 'functional') !== false) {
    $condClass = "bg-success"; 
}

// Para sa mga sira o damaged
if(strpos($c, 'poor') !== false || strpos($c, 'broken') !== false || strpos($c, 'damage') !== false) {
    $condClass = "bg-danger"; 
}
            $s = strtoupper($row['status']);
            $statClass = "badge-available";
            if($s == 'UNAVAILABLE' || strpos($s,'OUT')!==false) $statClass = "badge-unavailable";

            $safeItemName = addslashes($row['item']);
            $jsEdit = "editItem('$itemId', '$safeItemName', '".$row['quantity']."', '".addslashes($row['condition'])."', '".addslashes($row['status'])."')";


            
    ?>
            <tr>
                <td class="fw-bold"><?php echo $itemId; ?></td>
                <td class="text-center">
                    <img src="<?php echo $imagePath; ?>" alt="item" width="60" height="50" class="img-thumbnail shadow-sm" style="object-fit: cover;">
                </td>
                <td class="fw-bold text-navy"><?php echo htmlspecialchars($row['item']); ?></td>
                <td class="text-center"><?php echo $row['quantity']; ?></td>
                <td class="text-center"><span class="status-pill <?php echo $condClass; ?>"><?php echo $row['condition']; ?></span></td>
                
                <td class="text-center"><span class="badge <?php echo $statClass; ?>"><?php echo $s; ?></span></td>
                <td class="text-center">
    <div class="d-flex justify-content-center gap-2">
        <button class="btn-edit-custom" data-bs-toggle="modal" data-bs-target="#editItemModal" onclick="<?php echo $jsEdit; ?>">
            <i class="fas fa-edit"></i> <span>Edit</span>
        </button>
        
        <a href="?delete_id=<?php echo $itemId; ?>" class="btn-delete-custom" onclick="return confirm('Sigurado ka bang gusto mong burahin ang item na ito?')">
            <i class="fas fa-trash"></i> <span>Delete</span>
        </a>
    </div>
</td>
            </tr>
    <?php 
        } 
    } 
    ?>
</tbody>
                            </table>
                        </div>
                    </div>
                </div>
                </div>
            </main>
        </div>
    </div><br><br><br>

            <footer class="py-4 bg-white mt-auto border-top">
                <div class="container-fluid px-4 text-center small text-muted">
                    Copyright &copy; StoChem Inventory 2026
                </div>
            </footer>
        </div> 
    </div>

    <div class="modal fade" id="addItemModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold">Add New Equipment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <input type="hidden" name="add_item_action" value="1">
                    <div class="modal-body p-4">
                        <div class="mb-3"><label class="form-label fw-bold small">Item Name</label><input type="text" class="form-control" name="item" required></div>
                        <div class="row">
                            <div class="col-6 mb-3"><label class="form-label fw-bold small">Quantity</label><input type="number" class="form-control" name="quantity" required></div>
                        </div>
                        <div class="form-group">
    <label for="edit_condition">Condition:</label>
    <select name="condition" id="edit_condition" class="form-control" required>
        <option value="Functional">Functional</option>
        <option value="Damaged">Damaged</option>
        
    </select>
</div>
                        <div class="form-group">
    <label for="status">Status:</label>
    <select name="status" id="status" class="form-control" required>
    
        <option value="Available">Available</option>
        <option value="Unavailable">Unavailable</option>
    </select>
</div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-success rounded-pill px-4">Save Item</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editItemModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">Edit Equipment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body p-4">
                        <input type="hidden" id="update_id" name="update_id">
                        <div class="mb-3"><label class="form-label fw-bold small">Item Name</label><input type="text" class="form-control" id="edit_item" name="item" required></div>
                        <div class="row">
                            <div class="col-6 mb-3"><label class="form-label fw-bold small">Quantity</label><input type="number" class="form-control" id="edit_quantity" name="quantity" required></div>
                        </div>
                        <div class="form-group">
    <label for="edit_condition">Condition:</label>
    <select name="condition" id="edit_condition" class="form-control" required>
        <option value="Functional">Functional</option>
        <option value="Damaged">Damaged</option>
        
    </select>
</div>
                        <div class="form-group">
    <label for="status">Status:</label>
    <select name="status" id="status" class="form-control" required>
        <option value="Available">Available</option>
        <option value="Unavailable">Unavailable</option>
    </select>
</div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary rounded-pill px-4">Update Changes</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="borrowModal" tabindex="-1" aria-labelledby="borrowModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-primary text-white" style="border-radius: 15px 15px 0 0;">
                <h5 class="modal-title fw-bold" id="borrowModalLabel">
                    <i class="fas fa-hand-holding-heart me-2"></i>Borrow Equipment
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="small fw-bold text-secondary">First Name</label>
                            <input type="text" name="fname" class="form-control" placeholder="Enter first name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold text-secondary">Last Name</label>
                            <input type="text" name="lname" class="form-control" placeholder="Enter last name" required>
                        </div>
                        <div class="col-md-6">
    <label class="small fw-bold text-secondary">Section</label>
    <input type="text" name="section" class="form-control" placeholder="Enter section" required>
</div>

<div class="col-md-6">
    <label class="small fw-bold text-secondary">Science Teacher</label>
    <select name="teacher" class="form-select" required>
        <option value="" disabled selected>-- Select Teacher --</option>
        <option value="Aganan, Abegail G">Aganan, Abegail G</option>
        <option value="Agripa, Diana Jean M.">Agripa, Diana Jean M.</option>
        <option value="Alcantara, Helen D.">Alcantara, Helen D.</option>
        <option value="Almodiente, Marie Ann E.">Almodiente, Marie Ann E.</option>
        <option value="Antiquiera, Marites S.">Antiquiera, Marites S.</option>
        <option value="Balbastro, Anna Loraine C.">Balbastro, Anna Loraine C.</option>
        <option value="Boado, Rosalyn M.">Boado, Rosalyn M.</option>
        <option value="Clet, Lea С.">Clet, Lea С.</option>
        <option value="De Vera, Christelle A.">De Vera, Christelle A.</option>
        <option value="Dilidili, Laarni Jane M.">Dilidili, Laarni Jane M.</option>
        <option value="Frial, Lenie C.">Frial, Lenie C.</option>
        <option value="Hita, Noemi M.">Hita, Noemi M.</option>
        <option value="Irene, Liezelle H.">Irene, Liezelle H.</option>
        <option value="Lagamayo, John Paul B.">Lagamayo, John Paul B.</option>|
        <option value="Lauigan, Liezl S.">Lauigan, Liezl S.</option>
        <option value="Lejano, Marilou S.">Lejano, Marilou S.</option>
        <option value="Mola, Mary Joy P.">Mola, Mary Joy P.</option>
        <option value="Mola, Nardo Bernardo C.">Mola, Nardo Bernardo C.</option>
        <option value="Montoya, Ma. Cristina R.">Montoya, Ma. Cristina R.</option>
        <option value="Mullet, Dana Meriz Dane R. Cuesta">Mullet, Dana Meriz Dane R. Cuesta</option>
        <option value="Munar, Judy Ann O.">Munar, Judy Ann O.</option>
        <option value="Noay, John Christian Orestes H.">Noay, John Christian Orestes H.</option>
        <option value="Opalla, Juvy Lyn G.">Opalla, Juvy Lyn G.</option>
        <option value="Ornacho, Dominic E.">Ornacho, Dominic E.</option>
        <option value="Parilla, Kevin O.">Parilla, Kevin O.</option>
        <option value="Penales, Rommel D.">Penales, Rommel D.</option>
        <option value="Ramirez, Ramil L. Ii">Ramirez, Ramil L. Ii</option>
        <option value="Robiso, Limuel B.">Robiso, Limuel B.</option>
        <option value="Sari, Jayvee T.">Sari, Jayvee T.</option>
        <option value="Tronco, Juncarl G.">Tronco, Juncarl G.</option>
        <option value="Vergara, Trizia Faye D.">Vergara, Trizia Faye D.</option>
        <option value="Vibal, Romwel">Vibal, Romwel</option>
        <option value="Pestaño, Karen B.">Pestaño, Karen B.</option>
    </select>
</div>
                        <div class="col-md-6">
                            <label class="small fw-bold text-secondary">Borrow Date</label>
                            <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" readonly required>
                        </div>
                        <div class="col-md-6 mb-3">
    <label class="form-label fw-bold small">Return Date</label>
    <input type="date" 
           class="form-control" 
           id="return_date" 
           name="returnDate" 
           onchange="validateReturnDate()" 
           required>
</div>
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-bold mb-3 text-primary"><i class="fas fa-list me-2"></i>Items to Borrow</h6>
                    
                    <div id="items-container">
                        <div class="item-row card p-3 mb-2 shadow-sm border-0 bg-light">
                            <div class="row align-items-center">
                                <div class="col-md-2 text-center">
                                    <div class="bg-white p-1 border rounded" style="height: 80px; display: flex; align-items: center; justify-content: center;">
                                        <img src="assets/img/placeholder.png" class="item-preview" style="max-width: 100%; max-height: 70px; object-fit: contain;">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="small fw-bold">Select Item</label>
                                    <select name="item_names[]" class="form-select item-selector" required onchange="updateItemPreview(this)">
                                        <option value="" data-img="assets/img/placeholder.png">-- Select Item --</option>
                                        <?php
                                        // Array map para sa images (siguraduhin na tama ang path)
                                        $image_map = [
    "Electrolysis Apparatus" => "assets/img/Electrolysis apparatus.jpg",
    "Student Type Glass Part of Hoffman for Electrolysis Apparatus" => "assets/img/Hoffman Electrolysis Apparatus.jpg",
    "Electronic Balance" => "assets/img/Dual-Display-One-thousand-Electronic-Balance.jpg",
    "Electronic Pocket Scale" => "assets/img/Electronic pocket scale.jpg",
    "Stopwatch (Digital)" => "assets/img/Stopwatch(Digitaal).jpg",
    "Student Organic Chemistry Molecular Model Set" => "assets/img/Molecular Model set.webp",
    "Sublevels Orbital of the Atom Models Tools" => "assets/img/Orbital Atom model.jpg",
    "Cork Borers" => "assets/img/Cork borer.jpg",
    "Mortar and Pestle" => "assets/img/mortar-and-pestle.jpg",
    "Test Tube Brush" => "assets/img/Test tubes Brush.jpg",
    "Beakers (25ml, 50ml, 100ml, 150ml)" => "assets/img/1.jpg",
    "Erlenmeyer Flask 250mL" => "assets/img/Erlenmeyer Flask.jpg",
    "Volumetric Flask 250ml" => "assets/img/Volumetric Flask 250 mL.jpg",
    "Graduated Cylinder (10mL, 100mL)" => "assets/img/Graduated-Cylinder.jpg",
    "Test Tubes" => "assets/img/2.webp",
    "Watch Glass" => "assets/img/Watch Glass.jpg",
    "Petri Dish" => "assets/img/Petri Dish.jpg",
    "Evaporating Dish 75mL" => "assets/img/Evaporating Dish 75 mL.jpg",
    "Vial (25mL, 50mL)" => "assets/img/VIAL.jpeg",
    "Reagent Bottle (Amber)" => "assets/img/Reagent Bottle (Amber).webp",
    "Reagent Bottle (Transparent Glass, 250 mL)" => "assets/img/Reagent Bottle Transparent Glass (250 mL).webp",
    "Glass Funnels" => "assets/img/Glass Funnel.jpg", 
    "Wash Bottles" => "assets/img/3.jpg",
    "Alcohol Thermometer" => "assets/img/Alcohol Thermometer.jpg",
    "Stirring Rod" => "assets/img/stirring rod.jpg",
    "Bunsen Burner (Glass Type)" => "assets/img/Bunsen Burner (Glass Type).jpg",
    "Alcohol Burner (Glass, 150 mL)" => "assets/img/Alcohol Burner (Glass, 150 mL).jpg",
    "Hexagonal Weigh Dishes Set (50 mL)" => "assets/img/Hexagonal Weigh Dishes Set (50 mL).jpg",
    "Safety Goggles" => "assets/img/Safety Goggles.jpg",
    "Hand Gloves for Solvent and Acid" => "assets/img/Hand Gloves.jpg" 
];
                                        $items_sql = "SELECT item, quantity FROM items WHERE quantity > 0 AND status = 'AVAILABLE'";
                                        $items_res = $connection->query($items_sql);
                                        while($item = $items_res->fetch_assoc()) {
                                            $name = $item['item'];
                                            $img = isset($image_map[$name]) ? $image_map[$name] : "assets/img/placeholder.png";
                                            echo "<option value='".htmlspecialchars($name)."' data-img='{$img}' data-max='{$item['quantity']}'>".htmlspecialchars($name)." (Stock: {$item['quantity']})</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="small fw-bold">Qty</label>
                                    <input type="number" name="quantities[]" class="form-control qty-input" min="1" value="1" required>
                                </div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="btn btn-outline-danger btn-sm border-0 mt-3 remove-item-btn">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-outline-primary btn-sm mt-3 fw-bold rounded-pill px-3" id="add-more-items">
                        <i class="fas fa-plus me-1"></i> Add Another Item
                    </button>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="borrow_btn" class="btn btn-primary rounded-pill px-4 shadow">Confirm Borrowing</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="itemListModal" tabindex="-1" aria-labelledby="itemListModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="itemListModalLabel">StoChem - Item Catalog</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-pills mb-3 justify-content-center" id="pills-tab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="pills-apparatus-tab" data-bs-toggle="pill" data-bs-target="#pills-apparatus" type="button">Apparatus</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="pills-equipments-tab" data-bs-toggle="pill" data-bs-target="#pills-equipments" type="button">Equipments</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="pills-glassware-tab" data-bs-toggle="pill" data-bs-target="#pills-glassware" type="button">Glassware</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="pills-safety-tab" data-bs-toggle="pill" data-bs-target="#pills-safety" type="button">Safety Equipment</button>
                    </li>
                </ul>

                <hr>

                <div class="tab-content" id="pills-tabContent">
                    <div class="tab-pane fade show active" id="pills-apparatus" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Image</th>
                                        <th>Item Name</th>
                                        <th>Description</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><img src="assets/img/Electrolysis apparatus.jpg" width="80" class="img-thumbnail"></td>
                                        <td class="fw-bold">Electrolysis Apparatus</td>
                                        <td class="small text-muted">A device designed to break down chemical compounds using direct electric current.</td>
                                    </tr>

                                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Hoffman Electrolysis Apparatus.jpg" alt="Hoffman" width="80"  class="img-thumbnail">
                        </td>
                        <td class="fw-bold text-navy">Student Type Glass Part of Hoffman for Electrolysis Apparatus</td>
                        <td class="text-muted small pe-4">An "H"-shaped unit typically constructed from borosilicate glass for chemical resistance...</td>
                    </tr>
                                    </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pills-equipments" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Image</th>
                                        <th>Item Name</th>
                                        <th>Description</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><img src="assets/img/Dual-Display-One-thousand-Electronic-Balance.jpg" width="80" class="img-thumbnail"></td>
                                        <td class="fw-bold">Electronic Balance</td>
                                        <td class="small text-muted">A high-precision lab instrument used to measure the mass of materials.</td>
                                    </tr>

                                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Electronic pocket scale.jpg" alt="Pocket Scale" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Electronic Pocket Scale</td>
                        <td class="text-muted small pe-4">A compact, high-precision, battery-powered weighing device designed for portability and accuracy.</td>
                    </tr>
                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Stopwatch(Digitaal).jpg" alt="Stopwatch" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Stopwatch (Digital)</td>
                        <td class="text-muted small pe-4">A battery-powered electronic timing device that measures elapsed time with high precision, typically displaying results in numerical format on an LCD or LED screen.</td>
                    </tr>
                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Molecular Model set.webp" alt="Molecular Model" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Student Organic Chemistry Molecular Model Set</td>
                        <td class="text-muted small pe-4">A hands-on, physical tool comprising color-coded plastic atoms and connectors (bonds) used to construct 3D representations of molecules.</td>
                    </tr>
                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Orbital Atom model.jpg" alt="Atom Model" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Sublevels Orbital of the Atom Models Tools</td>
                        <td class="text-muted small pe-4"> A 3D educational tool designed for students to construct atomic structures, specifically focusing on (s) and (p) orbitals and their electron configurations. It uses color-coded components and 12, often reusable, models to help students visualize electron positions along \(x\), \(y\), and \(z\) axes.</td>
                    </tr>
                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Cork borer.jpg" alt="Cork" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Cork Borers</td>
                        <td class="text-muted small pe-4">A metal tool, typically made of brass or nickel-plated brass, used in laboratories to cut precise, cylindrical holes through cork or rubber stoppers. They are essential for inserting glass tubing, thermometers, or funnels into stoppers, often sold in nested sets of various diameters with a solid pin for removing the bored material. </td>
                    </tr>
                    <tr>
                        <td class="text-center py-3">
                            <img src="assets/img/mortar-and-pestle.jpg" alt="Mortar" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Mortar and Pestle</td>
                        <td class="text-muted small pe-4">Used for crushing and grinding ingredients into a fine powder or paste.</td>
                    </tr>
                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Test tubes Brush.jpg" alt="Tube Brush" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Test Tube Brush</td>
                        <td class="text-muted small pe-4">A specialized cleaning tool designed to scrub the interior of test tubes and narrow-mouthed laboratory glassware.</td>
                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pills-glassware" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Image</th>
                                        <th>Item Name</th>
                                        <th>Description</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                        <td class="text-center py-3">
                             <img src="assets/img/1.jpg" alt="Beaker" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Beakers (25ml, 50ml, 100ml, 150ml)</td>
                        <td class="text-muted small pe-4">A cylindrical container used for mixing, stirring, and heating liquids in laboratories.</td>
                    </tr>

                                    <tr>
                        <td class="text-center py-3">
                            <img src="assets/img/Erlenmeyer Flask.jpg" alt="Erlenmeyer Flask" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Erlenmeyer Flask 250mL</td>
                        <td class="text-muted small pe-4">A conical flasks with wide flat bottoms and tapered necks. The flasks are designed for a variety of laboratory liquid handling applications, including pouring, mixing, storage, and suspension cell culture.</td>
                    </tr>

                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Volumetric Flask 250 mL.jpg" alt="Volumetric Flask" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Volumetric Flask 250ml </td>
                        <td class="text-muted small pe-4"> Also called graduated flasks or measuring flasks, are items of laboratory glassware or plasticware calibrated and labelled to contain a specified volume of reagents, solvents, or other liquids.</td>
                    </tr>

                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Graduated-Cylinder.jpg" alt="Graduated Cylinder" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Graduated Cylinder (10mL, 100mL)</td>
                        <td class="text-muted small pe-4">Essential laboratory tools used for precise liquid volume measurements, featuring narrow, calibrated, and often spouted designs. 10 mL cylinders offer (0.1mL) graduations for high accuracy, while 100 mL versions use (1mL) graduations, typically made from borosilicate glass or polypropylene.</td>
                    </tr>

                    <tr>
                        <td class="text-center py-3">
                            <img src="assets/img/2.webp" alt="Test Tube" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Test Tubes</td>
                        <td class="text-muted small pe-4">Slender containers used to hold small amounts of material for experiments or analysis.</td>
                    </tr>

                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Watch Glass.jpg" alt="Watch Glass" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Watch Glass</td>
                        <td class="text-muted small pe-4">A shallow, circular, concave piece of glass (or plastic) used in laboratories to evaporate liquids, weigh solids, heat small substances, or cover beakers to prevent contamination while allowing gas exchange.</td>
                    </tr>

                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Petri Dish.jpg" alt="Petri Dish" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Petri Dish</td>
                        <td class="text-muted small pe-4">A shallow, cylindrical, lidded container—typically 5–14 cm in diameter, made of clear glass or plastic—used by biologists to culture microorganisms and cells on nutrient-rich agar, as well as to observe growth, conduct experiments, or handle samples.</td>
                    </tr>

                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Evaporating Dish 75 mL.jpg" alt="Evaporating Dish" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Evaporating Dish 75mL</td>
                        <td class="text-muted small pe-4">A  laboratory vessel designed to evaporate excess solvents—usually water—from solutions to produce concentrated solutions or solid precipitates.</td>
                    </tr>

                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\VIAL.jpeg" alt="Vial" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Vial (25mL, 50mL)</td>
                        <td class="text-muted small pe-4">A small container, typically made of borosilicate glass or plastic (like polypropylene), designed for the sterile storage, transport, or measurement of liquids, powders, or injectable medications.</td>
                    </tr>

                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Reagent Bottle (Amber).webp" alt="Reagent Bottle" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Reagent Bottle (Amber)</td>
                        <td class="text-muted small pe-4">A container used to store reagents, typically made of amber glass to protect sensitive chemicals from light exposure.</td>
                    </tr>


                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Reagent Bottle Transparent Glass (250 mL).webp" alt="Reagent Bottle" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Reagent Bottle (Transparent Glass, 250 mL)</td>
                        <td class="text-muted small pe-4">A 250 ml transparent (clear) glass reagent bottle is a durable, heat-resistant borosilicate glass container designed for storing, mixing, and handling laboratory chemicals.</td>
                    </tr>

                    <tr>
                        <td class="text-center py-3">
                             <img src="assets\img\12.jpg" alt="Glass Funnels" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Glass Funnels</td>
                        <td class="text-muted small pe-4">A conical-shaped glass tool used for transferring liquids into narrow containers and for filtering solutions when used with filter paper.
                        </td>
                     </tr>

                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\3.jpg" alt="Test Tube" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Wash Bottles</td>
                        <td class="text-muted small pe-4">A squeezable, typically LDPE plastic laboratory bottle with a nozzle used to dispense precise streams of liquids like distilled water, ethanol, or acetone for rinsing glassware and cleaning equipment. </td>
                    </tr>

                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Alcohol Thermometer.jpg" alt="Test Tube" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Alcohol Thermometer</td>
                        <td class="text-muted small pe-4">A lcohol thermometer, or spirit thermometer, is a non-toxic alternative to mercury thermometers, using colored alcohol (like ethanol) in a sealed glass tube to measure temperature; the liquid expands and rises up a narrow capillary as it heats, indicating the temperature on an etched scale, making it ideal for low-temperature ranges but less so for very high heat due to alcohol's boiling point..</td>
                    </tr>

                     <tr>
                         <td class="text-center py-3">
                             <img src="assets\img\stirring rod.jpg" alt="Weighing Scale " class="img-thumbnail shadow-sm">
                         </td>
                         <td class="fw-bold text-navy">Stirring Rod</td>
                         <td class="text-muted small pe-4">A long, thin rod used to mix solutions or suspend particles in a liquid, ensuring uniform distribution of chemicals.
                        </td>
                    </tr>
        <tr>
                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Bunsen Burner (Glass Type).jpg" alt="bunsen burner (glass type)" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Bunsen Burner (Glass Type)</td>
                        <td class="text-muted small pe-4">Burners have a number of applications in the lab, such as heating, sterilization, and combustion. A wide variety of alcohol and gas burners are available, as well as lighters and burner accessories (such as burner brakes and tripods).</td>
                    </tr>

                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Alcohol Burner (Glass, 150 mL).jpg" alt="Alcohol Burner (Glass, 150 mL)" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Alcohol Burner (Glass, 150 mL)</td>
                        <td class="text-muted small pe-4">A glass alcohol burner with a capacity of 150 mL, used for heating substances in laboratory settings.</td>
                    </tr>

                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Hexagonal Weigh Dishes Set (50 mL).jpg" alt="Hexagonal Weigh Dishes Set (50 mL)" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Hexagonal Weigh Dishes Set (50 mL)</td>
                        <td class="text-muted small pe-4">A set of hexagonal weighing dishes, typically made of glass or ceramic, used for weighing and measuring substances in laboratory settings.</td>
                    </tr>

                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pills-safety" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Image</th>
                                        <th>Item Name</th>
                                        <th>Description</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><img src="assets/img/Safety Goggles.jpg" width="80" class="img-thumbnail"></td>
                                        <td class="fw-bold">Safety Goggles</td>
                                        <td class="small text-muted">Tight-fitting eye protection from impact, dust, and splashes.</td>
                                    </tr>

                                    <tr>
                        <td class="text-center py-3">
                            <img src="assets\img\Hand Gloves for Solvent and Acid.jpg" alt="Hoffman" width="120" height="100" class="img-thumbnail shadow-sm">
                        </td>
                        <td class="fw-bold text-navy">Hand Gloves for Solvent and Acid</td>
                        <td class="text-muted small pe-4"> commonly known as chemical-resistant gloves, are specialized personal protective equipment (PPE) designed to act as a barrier between the skin and hazardous liquids, preventing chemical burns, skin absorption, and irritation.</td>
                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div> </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// Main Function para sa Image at Max Qty
function updateItemPreview(selectElement) {
    const selectedOption = selectElement.options[selectElement.selectedIndex];
    const imgPath = selectedOption.getAttribute('data-img');
    const maxQty = selectedOption.getAttribute('data-max');
    
    const row = selectElement.closest('.item-row');
    const previewImg = row.querySelector('.item-preview');
    const qtyInput = row.querySelector('.qty-input');
    
    previewImg.src = imgPath || 'assets/img/placeholder.png';
    if(maxQty) {
        qtyInput.max = maxQty;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const itemsContainer = document.getElementById('items-container');
    const addBtn = document.getElementById('add-more-items');

    // Add More Items Logic
    addBtn.addEventListener('click', function() {
        const firstRow = document.querySelector('.item-row');
        const newRow = firstRow.cloneNode(true);
        
        
        newRow.querySelector('select').selectedIndex = 0;
        newRow.querySelector('.qty-input').value = 1;
        newRow.querySelector('.qty-input').removeAttribute('max');
        newRow.querySelector('.item-preview').src = 'assets/img/placeholder.png';
        
        itemsContainer.appendChild(newRow);
    });

    // Remove Item Logic
    itemsContainer.addEventListener('click', function(e) {
        if (e.target.closest('.remove-item-btn')) {
            const allRows = document.querySelectorAll('.item-row');
            if (allRows.length > 1) {
                e.target.closest('.item-row').remove();
            } else {
                alert("At least one item is required.");
            }
        }
    });

    // Handle Borrow buttons sa loob ng Table
    const tableBorrowButtons = document.querySelectorAll('[data-bs-target="#borrowModal"]');
    tableBorrowButtons.forEach(button => {
        button.addEventListener('click', function() {
            const itemName = this.getAttribute('data-item');
            if (itemName) {
                // I-reset sa isang row lang kapag galing sa table
                const rows = document.querySelectorAll('.item-row');
                for(let i = 1; i < rows.length; i++) rows[i].remove();
                
                const select = document.querySelector('.item-selector');
                select.value = itemName;
                updateItemPreview(select);
            }
        });
    });
});
</script>

<script>
// Update preview image when selecting item
function updateItemPreview(selectElement) {
    const selectedOption = selectElement.options[selectElement.selectedIndex];
    const imgSrc = selectedOption.getAttribute('data-img');
    const previewImg = selectElement.closest('.item-row').querySelector('.item-preview');
    previewImg.src = imgSrc;
}

// Add More Items row
document.getElementById('add-more-items').addEventListener('click', function() {
    const container = document.getElementById('items-container');
    const firstRow = container.querySelector('.item-row');
    const newRow = firstRow.cloneNode(true);
    
    // Reset inputs
    newRow.querySelector('select').value = "";
    newRow.querySelector('.qty-input').value = 1;
    newRow.querySelector('.item-preview').src = "assets/img/placeholder.png";
    
    container.appendChild(newRow);
});

// Remove Row
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('fa-trash') || e.target.classList.contains('remove-item-btn')) {
        const rows = document.querySelectorAll('.item-row');
        if (rows.length > 1) {
            e.target.closest('.item-row').remove();
        } else {
            alert("At least one item is required.");
        }
    }
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Kunin ang petsa ngayon sa format na YYYY-MM-DD
    const today = new Date().toISOString().split('T')[0];
    
    // I-set ang 'min' attribute para hindi ma-click ang past dates sa calendar
    const returnInput = document.getElementById('return_date');
    if(returnInput) {
        returnInput.setAttribute('min', today);
    }
});

function validateReturnDate() {
    const returnInput = document.getElementById('return_date');
    const selectedDate = returnInput.value;
    const today = new Date().toISOString().split('T')[0];

    // Check kung ang piniling petsa ay mas maaga sa petsa ngayon
    if (selectedDate < today) {
        alert("This date cannot be selected! ");
        returnInput.value = ""; // I-clear ang maling input
    }
}
</script>
<script>
function updateItemPreview(selectElement) {
    const selectedOption = selectElement.options[selectElement.selectedIndex];
    const imgSrc = selectedOption.getAttribute('data-img');
    const maxStock = selectedOption.getAttribute('data-max');
    
    const row = selectElement.closest('.item-row');
    const previewImg = row.querySelector('.item-preview');
    const qtyInput = row.querySelector('.qty-input');
    
    previewImg.src = imgSrc;
    
    // I-set ang max value ng number input base sa stock
    if (maxStock) {
        qtyInput.setAttribute('max', maxStock);
        qtyInput.placeholder = "Max: " + maxStock;
    }
}

// Validation habang nag-i-input ng quantity
document.addEventListener('input', function(e) {
    if (e.target.classList.contains('qty-input')) {
        const val = parseInt(e.target.value);
        const max = parseInt(e.target.getAttribute('max'));
        
        if (val > max) {
            alert("Oops! You cannot borrow more than the available stock (" + max + ").");
            e.target.value = max; // I-force na bumalik sa maximum stock
        }
    }
});
</script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/umd/simple-datatables.min.js"></script>
   
    
    <script>
        // Update max quantity based sa napiling item sa dropdown
        function updateMaxQty() {
            const select = document.getElementById('borrow_select_item');
            const selectedOption = select.options[select.selectedIndex];
            const max = selectedOption.getAttribute('data-max');
            
            document.getElementById('max_qty_label').innerText = max;
            document.getElementById('borrow_qty').max = max;
            document.getElementById('borrow_qty').value = 1;
        }

        function editItem(id, item, quantity, condition, status) {
            document.getElementById('update_id').value = id;
            document.getElementById('edit_item').value = item;
            document.getElementById('edit_quantity').value = quantity;
            document.getElementById('edit_condition').value = condition;
            document.getElementById('edit_status').value = status.toUpperCase();
        }

        window.addEventListener('DOMContentLoaded', event => {
            const datatablesSimple = document.getElementById('datatablesSimple');
            if (datatablesSimple) new simpleDatatables.DataTable(datatablesSimple);
            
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