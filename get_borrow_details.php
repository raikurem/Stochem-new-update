<?php
include('db_connect.php');

if(isset($_GET['id'])) {
    $id = $_GET['id'];
    // Siguraduhin na ang table name at column names ay tama
    $query = "SELECT id, item_borrowed, qty FROM borrowers WHERE id = '$id'";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);

    echo json_encode($data); // Ipapasa ang data pabalik sa JavaScript
}
?>