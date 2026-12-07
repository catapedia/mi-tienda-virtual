<?php
require_once __DIR__ . '/conexion.php';

function procesarPagoYDespacho(PDO $pdo, int $idCompra, string $metodo, string $estadoPago, string $region): string
{
    // 1. Validar confirmación de pago antes de descontar inventario
    if ($estadoPago !== 'aprobado') {
        throw new DomainException('Pago no aprobado: no se descontó stock.');
    }

    // 2. Calcular costo de despacho según región
    $costoEnvio = ($region === 'Metropolitana') ? 3500 : 5900;

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id_producto, cantidad FROM COMPRA WHERE id_compra = ? FOR UPDATE');
        $stmt->execute([$idCompra]);
        $compra = $stmt->fetch();

        if (!$compra) {
            throw new DomainException('El pedido indicado no existe.');
        }

        // 3. Descontar stock solo si hay unidades suficientes
        $updStock = $pdo->prepare('UPDATE PRODUCTO SET stock = stock - ? WHERE id_producto = ? AND stock >= ?');
        $updStock->execute([$compra['cantidad'], $compra['id_producto'], $compra['cantidad']]);

        if ($updStock->rowCount() === 0) {
            throw new DomainException('Stock insuficiente para confirmar el envío.');
        }

        // 4. Registrar pago con envío y marcar compra como Pagado
        $insPago = $pdo->prepare('INSERT INTO PAGO (id_compra, metodo, costo_envio, estado_pago) VALUES (?, ?, ?, ?)');
        $insPago->execute([$idCompra, $metodo, $costoEnvio, $estadoPago]);

        $updCompra = $pdo->prepare("UPDATE COMPRA SET estado = 'Pagado' WHERE id_compra = ?");
        $updCompra->execute([$idCompra]);

        $pdo->commit();
        return "Pago aprobado y despacho registrado ($$costoEnvio).";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = conectar();
        echo procesarPagoYDespacho(
            $pdo,
            (int) ($_POST['id_compra'] ?? 0),
            trim($_POST['metodo'] ?? 'Webpay'),
            trim($_POST['estado_pago'] ?? ''),
            trim($_POST['region'] ?? '')
        );
    } catch (Throwable $error) {
        echo 'Error: ' . htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8');
    }
}
