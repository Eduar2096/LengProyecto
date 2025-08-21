<?php
$conn = oci_connect("PROYECTOLENGUAJES", "123", "localhost/XEPDB1");

if (!$conn) {
    $e = oci_error();
    echo "¡Error de conexión! " . $e['message'];
}
?>
