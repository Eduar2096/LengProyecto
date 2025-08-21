<?php
include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

function ConsultarFacturacionAdminModel($offset = 0, $limit = 100)
{
    try {
        include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

        // Usar vista SQL existente como en ProductosAdmin.php
        $sql = "SELECT * FROM VW_FACTURACION_LISTAR";
        $stid = oci_parse($conn, $sql);
        oci_execute($stid);

        $facturacion = [];
        while ($row = oci_fetch_assoc($stid)) {
            $facturacion[] = $row;
        }

        oci_free_statement($stid);
        oci_close($conn);

        return $facturacion;
    } catch (Exception $error) {
        return null;
    }
}

function ConsultarContactosAdminModel()
{
    try {
        include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

        // Usar vista SQL existente como en ProductosAdmin.php
        $sql = "SELECT * FROM VW_CONTACTOS_LISTAR";
        $stid = oci_parse($conn, $sql);
        oci_execute($stid);

        $contactos = [];
        while ($row = oci_fetch_assoc($stid)) {
            $contactos[] = $row;
        }

        oci_free_statement($stid);
        oci_close($conn);

        return $contactos;
    } catch (Exception $error) {
        return null;
    }
}
// --- POST de ELIMINAR = desactivar factura (ANULADA) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['idFacturaEliminar'])) {
    require_once $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';
    $id = (int)$_POST['idFacturaEliminar'];

    if ($id > 0) {
        $sql  = "UPDATE FACTURACION
                 SET ESTADO = 'ANULADA'
                 WHERE FACTURACION_ID_FACTURA_PK = :ID";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ':ID', $id);

        if (!oci_execute($stid, OCI_NO_AUTO_COMMIT)) {
            $e = oci_error($stid);
            oci_rollback($conn);
            oci_free_statement($stid);
            header('Location: ../FacturacionAdmin.php?err=' . urlencode($e['message']));
            exit;
        }
        oci_commit($conn);
        oci_free_statement($stid);
    }
    header('Location: ../FacturacionAdmin.php?ok=1');
    exit;
}

?>
