<?php
session_start();

// Database Connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "data_chemistry";
$port = 3307; // Gamitin ang port mo

$conn = mysqli_connect($servername, $username, $password, $dbname, $port);
if (!$conn) {
    $conn = mysqli_connect($servername, $username, $password, $dbname);
}

if (isset($_POST['borrow_id'])) {
    $borrow_id = mysqli_real_escape_string($conn, $_POST['borrow_id']);
    $func = (int)$_POST['functional_qty'];
    $dmg = (int)$_POST['damaged_qty'];

    // 1. Kunin ang detalye ng hiram (Item Name at Total Qty)
    $get_info = "SELECT Item_Borrowed, quantity_borrowed FROM clients WHERE id = '$borrow_id' LIMIT 1";
    $result = mysqli_query($conn, $get_info);
    $data = mysqli_fetch_assoc($result);

    if ($data) {
        $item_name = $data['Item_Borrowed'];
        $qty_to_return = $data['quantity_borrowed'];

        // Simulan ang transaction para siguradong sabay ma-uupdate ang dalawang table
        mysqli_begin_transaction($conn);

        try {
            // A. IBALIK ANG QUANTITY SA ITEMS TABLE
            // Gagamitin ang item_name para mag-match sa inventory
            $sql_inventory = "UPDATE items SET quantity = quantity + $qty_to_return WHERE item_name = '$item_name'";
            mysqli_query($conn, $sql_inventory);

            // B. I-SAVE ANG BREAKDOWN AT STATUS SA CLIENTS TABLE
            // Imbes na i-delete, i-uupdate natin ang record para maseve ang functional/damaged data
            $sql_clients = "UPDATE clients SET 
                            functional_qty = $func, 
                            damaged_qty = $dmg, 
                            status = 'Returned' 
                            WHERE id = '$borrow_id'";
            mysqli_query($conn, $sql_clients);

            mysqli_commit($conn);
            header("Location: Borrowers(admin).php?msg=returned_success");
            exit();

        } catch (Exception $e) {
            mysqli_rollback($conn);
            header("Location: Borrowers(admin).php?msg=error");
            exit();
        }
    }
}
?>