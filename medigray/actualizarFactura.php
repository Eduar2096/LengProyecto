<?php
include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

// --- POST de ACTUALIZAR = modificar datos de factura ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnActualizarFactura'])) {
    require_once $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';
    
    $idFactura = (int)$_POST['idFactura'];
    $fechaFactura = $_POST['fechaFactura'];
    $total = (float)$_POST['total'];
    $tipoEntrega = $_POST['tipoEntrega'];
    $metodoPago = $_POST['metodoPago'];
    $direccionEnvio = $_POST['direccionEnvio'] ?? '';
    $notas = $_POST['notas'] ?? '';

    if ($idFactura > 0) {
        $sql = "UPDATE FACTURACION 
                SET FECHA_FACTURA = TO_DATE(:fecha_factura, 'YYYY-MM-DD'),
                    TOTAL = :total,
                    TIPO_ENTREGA = :tipo_entrega,
                    METODO_PAGO = :metodo_pago,
                    DIRECCION_ENVIO = :direccion_envio,
                    NOTAS = :notas,
                    FECHA_MODIFICACION = SYSDATE
                WHERE FACTURACION_ID_FACTURA_PK = :id_factura
                AND ESTADO != 'ANULADA'";
                
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ':id_factura', $idFactura);
        oci_bind_by_name($stid, ':fecha_factura', $fechaFactura);
        oci_bind_by_name($stid, ':total', $total);
        oci_bind_by_name($stid, ':tipo_entrega', $tipoEntrega);
        oci_bind_by_name($stid, ':metodo_pago', $metodoPago);
        oci_bind_by_name($stid, ':direccion_envio', $direccionEnvio);
        oci_bind_by_name($stid, ':notas', $notas);

        if (!oci_execute($stid, OCI_NO_AUTO_COMMIT)) {
            $e = oci_error($stid);
            oci_rollback($conn);
            oci_free_statement($stid);
            header('Location: ../FacturacionAdmin.php?err=' . urlencode($e['message']));
            exit;
        }

        oci_commit($conn);
        oci_free_statement($stid);
        
        header('Location: ../FacturacionAdmin.php?ok=1&updated=' . $idFactura);
        exit;
    } else {
        header('Location: ../FacturacionAdmin.php?err=' . urlencode('ID de factura inválido'));
        exit;
    }
}

// --- Función para obtener datos de una factura específica ---
function ObtenerFacturaPorId($idFactura)
{
    try {
        include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

        $sql = "SELECT f.*, p.PEDIDOS_ID_PEDIDO_PK, u.NOMBRE as CLIENTE_NOMBRE
                FROM FACTURACION f
                INNER JOIN PEDIDOS p ON f.PEDIDOS_ID_PEDIDO_FK = p.PEDIDOS_ID_PEDIDO_PK
                INNER JOIN USUARIOS u ON p.USUARIOS_ID_USUARIO_FK = u.USUARIOS_ID_USUARIO_PK
                WHERE f.FACTURACION_ID_FACTURA_PK = :id_factura";
        
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ':id_factura', $idFactura);
        oci_execute($stid);

        $factura = oci_fetch_assoc($stid);

        oci_free_statement($stid);
        oci_close($conn);

        return $factura;
    } catch (Exception $error) {
        return null;
    }
}

// --- Función para validar si una factura se puede editar ---
function PuedeEditarFactura($idFactura)
{
    try {
        include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

        $sql = "SELECT ESTADO FROM FACTURACION WHERE FACTURACION_ID_FACTURA_PK = :id_factura";
        
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ':id_factura', $idFactura);
        oci_execute($stid);

        $factura = oci_fetch_assoc($stid);

        oci_free_statement($stid);
        oci_close($conn);

        // Solo se puede editar si está en estado GENERADA o PENDIENTE
        return $factura && in_array($factura['ESTADO'], ['GENERADA', 'PENDIENTE']);
    } catch (Exception $error) {
        return false;
    }
}

// --- Función para obtener historial de cambios (opcional) ---
function ObtenerHistorialFactura($idFactura)
{
    try {
        include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

        $sql = "SELECT h.FECHA_CAMBIO, h.CAMPO_MODIFICADO, h.VALOR_ANTERIOR, h.VALOR_NUEVO, h.USUARIO_MODIFICACION
                FROM HISTORIAL_FACTURAS h
                WHERE h.FACTURACION_ID_FACTURA_FK = :id_factura
                ORDER BY h.FECHA_CAMBIO DESC";
        
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ':id_factura', $idFactura);
        oci_execute($stid);

        $historial = [];
        while ($row = oci_fetch_assoc($stid)) {
            $historial[] = $row;
        }

        oci_free_statement($stid);
        oci_close($conn);

        return $historial;
    } catch (Exception $error) {
        return [];
    }
}
?>