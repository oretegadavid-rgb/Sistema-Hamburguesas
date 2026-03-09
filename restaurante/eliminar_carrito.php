<?php
session_start();
if (isset($_POST['id_producto'])) {
    $id = (int)$_POST['id_producto'];
    if (isset($_SESSION['carrito'])) {
        foreach ($_SESSION['carrito'] as $key => $item) {
            if ($item['id_producto'] == $id) {
                unset($_SESSION['carrito'][$key]);
                break;
            }
        }
        $_SESSION['carrito'] = array_values($_SESSION['carrito']);
    }
}
header("Location: pedidos.php");
exit;
?>
