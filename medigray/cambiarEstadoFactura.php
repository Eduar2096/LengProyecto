<?php
include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

// --- POST de CAMBIAR ESTADO = modificar estado de factura ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnCambiarEstado'])) {
    require_once $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';
    
    $idFactura = (int)$_POST['idFactura'];
    $nuevoEstado = $_POST['nuevoEstado'];
    $motivoCambio = $_POST['motivoCambio'] ?? '';

    if ($idFactura > 0 && !empty($nuevoEstado)) {
        // Obtener estado actual
        $sqlActual = "SELECT ESTADO FROM FACTURACION WHERE FACTURACION_ID_FACTURA_PK = :id_factura";
        $stidActual = oci_parse($conn, $sqlActual);
        oci_bind_by_name($stidActual, ':id_factura', $idFactura);
        oci_execute($stidActual);
        $facturaActual = oci_fetch_assoc($stidActual);
        $estadoAnterior = $facturaActual['ESTADO'];
        oci_free_statement($stidActual);

        // Actualizar estado
        $sql = "UPDATE FACTURACION 
                SET ESTADO = :nuevo_estado,
                    FECHA_MODIFICACION = SYSDATE,
                    MOTIVO_CAMBIO = :motivo_cambio
                WHERE FACTURACION_ID_FACTURA_PK = :id_factura";
                
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ':id_factura', $idFactura);
        oci_bind_by_name($stid, ':nuevo_estado', $nuevoEstado);
        oci_bind_by_name($stid, ':motivo_cambio', $motivoCambio);

        if (!oci_execute($stid, OCI_NO_AUTO_COMMIT)) {
            $e = oci_error($stid);
            oci_rollback($conn);
            oci_free_statement($stid);
            header('Location: ../FacturacionAdmin.php?err=' . urlencode($e['message']));
            exit;
        }

        // Registrar en historial (opcional)
        $sqlHistorial = "INSERT INTO HISTORIAL_FACTURAS (
                            FACTURACION_ID_FACTURA_FK,
                            CAMPO_MODIFICADO,
                            VALOR_ANTERIOR,
                            VALOR_NUEVO,
                            FECHA_CAMBIO,
                            MOTIVO_CAMBIO
                        ) VALUES (
                            :id_factura,
                            'ESTADO',
                            :estado_anterior,
                            :estado_nuevo,
                            SYSDATE,
                            :motivo
                        )";
        
        $stidHistorial = oci_parse($conn, $sqlHistorial);
        oci_bind_by_name($stidHistorial, ':id_factura', $idFactura);
        oci_bind_by_name($stidHistorial, ':estado_anterior', $estadoAnterior);
        oci_bind_by_name($stidHistorial, ':estado_nuevo', $nuevoEstado);
        oci_bind_by_name($stidHistorial, ':motivo', $motivoCambio);
        oci_execute($stidHistorial, OCI_NO_AUTO_COMMIT);
        oci_free_statement($stidHistorial);

        oci_commit($conn);
        oci_free_statement($stid);
        
        header('Location: ../FacturacionAdmin.php?ok=1&estado_changed=' . $idFactura);
        exit;
    } else {
        header('Location: ../FacturacionAdmin.php?err=' . urlencode('Datos incompletos para cambiar estado'));
        exit;
    }
}

// --- POST de DESACTIVAR = anular factura (no eliminar) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnDesactivarFactura'])) {
    require_once $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';
    
    $idFactura = (int)$_POST['idFactura'];
    $motivoAnulacion = $_POST['motivoAnulacion'] ?? 'Anulación administrativa';

    if ($idFactura > 0) {
        $sql = "UPDATE FACTURACION 
                SET ESTADO = 'ANULADA',
                    FECHA_ANULACION = SYSDATE,
                    MOTIVO_ANULACION = :motivo_anulacion
                WHERE FACTURACION_ID_FACTURA_PK = :id_factura
                AND ESTADO != 'ANULADA'";
                
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ':id_factura', $idFactura);
        oci_bind_by_name($stid, ':motivo_anulacion', $motivoAnulacion);

        if (!oci_execute($stid, OCI_NO_AUTO_COMMIT)) {
            $e = oci_error($stid);
            oci_rollback($conn);
            oci_free_statement($stid);
            header('Location: ../FacturacionAdmin.php?err=' . urlencode($e['message']));
            exit;
        }

        oci_commit($conn);
        oci_free_statement($stid);
        
        header('Location: ../FacturacionAdmin.php?ok=1&anulada=' . $idFactura);
        exit;
    } else {
        header('Location: ../FacturacionAdmin.php?err=' . urlencode('ID de factura inválido'));
        exit;
    }
}

// --- Función para obtener estados disponibles ---
function ObtenerEstadosDisponibles()
{
    return [
        'GENERADA' => 'Generada',
        'PENDIENTE' => 'Pendiente de Pago',
        'PAGADA' => 'Pagada',
        'ENVIADA' => 'Enviada',
        'ENTREGADA' => 'Entregada',
        'COMPLETADA' => 'Completada',
        'ANULADA' => 'Anulada'
    ];
}

// --- Función para validar transiciones de estado ---
function ValidarCambioEstado($estadoActual, $estadoNuevo)
{
    $transicionesValidas = [
        'GENERADA' => ['PENDIENTE', 'PAGADA', 'ANULADA'],
        'PENDIENTE' => ['PAGADA', 'ANULADA'],
        'PAGADA' => ['ENVIADA', 'COMPLETADA', 'ANULADA'],
        'ENVIADA' => ['ENTREGADA', 'COMPLETADA'],
        'ENTREGADA' => ['COMPLETADA'],
        'COMPLETADA' => [], // Estado final
        'ANULADA' => [] // Estado final
    ];

    return isset($transicionesValidas[$estadoActual]) && 
           in_array($estadoNuevo, $transicionesValidas[$estadoActual]);
}

// --- Función para obtener facturas por estado ---
function ObtenerFacturasPorEstado($estado)
{
    try {
        include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

        $sql = "SELECT f.*, p.PEDIDOS_ID_PEDIDO_PK, u.NOMBRE as CLIENTE_NOMBRE
                FROM FACTURACION f
                INNER JOIN PEDIDOS p ON f.PEDIDOS_ID_PEDIDO_FK = p.PEDIDOS_ID_PEDIDO_PK
                INNER JOIN USUARIOS u ON p.USUARIOS_ID_USUARIO_FK = u.USUARIOS_ID_USUARIO_PK
                WHERE f.ESTADO = :estado
                ORDER BY f.FECHA_FACTURA DESC";
        
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ':estado', $estado);
        oci_execute($stid);

        $facturas = [];
        while ($row = oci_fetch_assoc($stid)) {
            $facturas[] = $row;
        }

        oci_free_statement($stid);
        oci_close($conn);

        return $facturas;
    } catch (Exception $error) {
        return [];
    }
}

// --- Función para obtener estadísticas de estados ---
function ObtenerEstadisticasEstados()
{
    try {
        include $_SERVER["DOCUMENT_ROOT"] . '/LengProyecto/medigray/config/conexion.php';

        $sql = "SELECT ESTADO, COUNT(*) as CANTIDAD, SUM(TOTAL) as TOTAL_MONTO
                FROM FACTURACION
                GROUP BY ESTADO
                ORDER BY ESTADO";
        
        $stid = oci_parse($conn, $sql);
        oci_execute($stid);

        $estadisticas = [];
        while ($row = oci_fetch_assoc($stid)) {
            $estadisticas[] = $row;
        }

        oci_free_statement($stid);
        oci_close($conn);

        return $estadisticas;
    } catch (Exception $error) {
        return [];
    }
}
?>