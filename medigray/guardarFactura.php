<?php
include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

// --- POST de GUARDAR = crear nueva factura ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnGuardarFactura'])) {
    require_once $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';
    
    $idPedido = (int)$_POST['idPedido'];
    $fechaFactura = $_POST['fechaFactura'];
    $total = (float)$_POST['total'];
    $tipoEntrega = $_POST['tipoEntrega'];
    $metodoPago = $_POST['metodoPago'];
    $direccionEnvio = $_POST['direccionEnvio'] ?? '';
    $notas = $_POST['notas'] ?? '';

    if ($idPedido > 0 && $total > 0) {
        // Obtener el siguiente ID de la secuencia
        $sqlSeq = "SELECT FIDE_FACTURACION_SEQ.NEXTVAL as NUEVO_ID FROM DUAL";
        $stidSeq = oci_parse($conn, $sqlSeq);
        
        if (!oci_execute($stidSeq)) {
            $e = oci_error($stidSeq);
            oci_free_statement($stidSeq);
            header('Location: ../FacturacionAdmin.php?err=' . urlencode($e['message']));
            exit;
        }
        
        $row = oci_fetch_assoc($stidSeq);
        $nuevoId = $row['NUEVO_ID'];
        oci_free_statement($stidSeq);

        // Insertar nueva factura
        $sql = "INSERT INTO FACTURACION (
                    FACTURACION_ID_FACTURA_PK,
                    PEDIDOS_ID_PEDIDO_FK,
                    FECHA_FACTURA,
                    TOTAL,
                    TIPO_ENTREGA,
                    METODO_PAGO,
                    DIRECCION_ENVIO,
                    NOTAS,
                    ESTADO,
                    FECHA_CREACION
                ) VALUES (
                    :nuevo_id,
                    :id_pedido,
                    TO_DATE(:fecha_factura, 'YYYY-MM-DD'),
                    :total,
                    :tipo_entrega,
                    :metodo_pago,
                    :direccion_envio,
                    :notas,
                    'GENERADA',
                    SYSDATE
                )";
                
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ':nuevo_id', $nuevoId);
        oci_bind_by_name($stid, ':id_pedido', $idPedido);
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

        // Actualizar estado del pedido
        $sqlPedido = "UPDATE PEDIDOS 
                      SET ESTADO = 'FACTURADO', FECHA_MODIFICACION = SYSDATE 
                      WHERE PEDIDOS_ID_PEDIDO_PK = :id_pedido";
        $stidPedido = oci_parse($conn, $sqlPedido);
        oci_bind_by_name($stidPedido, ':id_pedido', $idPedido);

        if (!oci_execute($stidPedido, OCI_NO_AUTO_COMMIT)) {
            $e = oci_error($stidPedido);
            oci_rollback($conn);
            oci_free_statement($stid);
            oci_free_statement($stidPedido);
            header('Location: ../FacturacionAdmin.php?err=' . urlencode($e['message']));
            exit;
        }

        oci_commit($conn);
        oci_free_statement($stid);
        oci_free_statement($stidPedido);
        
        header('Location: ../FacturacionAdmin.php?ok=1&factura=' . $nuevoId);
        exit;
    } else {
        header('Location: ../FacturacionAdmin.php?err=' . urlencode('Datos incompletos o incorrectos'));
        exit;
    }
}

// --- Función para obtener pedidos pendientes ---
function ObtenerPedidosPendientes()
{
    try {
        include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

        $sql = "SELECT p.PEDIDOS_ID_PEDIDO_PK, p.FECHA_PEDIDO, p.TOTAL, 
                       u.NOMBRE as CLIENTE_NOMBRE
                FROM PEDIDOS p 
                INNER JOIN USUARIOS u ON p.USUARIOS_ID_USUARIO_FK = u.USUARIOS_ID_USUARIO_PK 
                WHERE p.ESTADO = 'PENDIENTE' 
                ORDER BY p.FECHA_PEDIDO DESC";
        
        $stid = oci_parse($conn, $sql);
        oci_execute($stid);

        $pedidos = [];
        while ($row = oci_fetch_assoc($stid)) {
            $pedidos[] = $row;
        }

        oci_free_statement($stid);
        oci_close($conn);

        return $pedidos;
    } catch (Exception $error) {
        return null;
    }
}

// --- Función para obtener detalle de un pedido ---
function ObtenerDetallePedido($idPedido)
{
    try {
        include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

        $sql = "SELECT dp.CANTIDAD, dp.PRECIO_UNITARIO, p.NOMBRE as PRODUCTO_NOMBRE,
                       (dp.CANTIDAD * dp.PRECIO_UNITARIO) as SUBTOTAL
                FROM DETALLE_PEDIDO dp
                INNER JOIN PRODUCTOS p ON dp.PRODUCTOS_ID_PRODUCTO_FK = p.PRODUCTOS_ID_PRODUCTO_PK
                WHERE dp.PEDIDOS_ID_PEDIDO_FK = :id_pedido";
        
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ':id_pedido', $idPedido);
        oci_execute($stid);

        $detalles = [];
        while ($row = oci_fetch_assoc($stid)) {
            $detalles[] = $row;
        }

        oci_free_statement($stid);
        oci_close($conn);

        return $detalles;
    } catch (Exception $error) {
        return null;
    }
}
?>