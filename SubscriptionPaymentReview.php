<?php
require_once __DIR__ . '/tab-session.php';
goraStartTabSession();
require_once __DIR__ . '/sessions.php';
require_once __DIR__ . '/db_connection1.php';
require_once __DIR__ . '/subscription_payment_requests.php';
require_once __DIR__ . '/subscription_finance_helpers.php';

if (empty($_SESSION['email'])) {
    header('Location: videotrackerauth.php');
    exit();
}

$adminEmail = (string) $_SESSION['email'];
$adminStmt = $conn->prepare(
    "SELECT active, adm_role, suscriptionkind
     FROM videotips_app_access_list
     WHERE username = ?
     LIMIT 1"
);
$adminStmt->bind_param('s', $adminEmail);
$adminStmt->execute();
$admin = $adminStmt->get_result()->fetch_assoc();
$adminStmt->close();
if (!goraCanAccessAppManagement($admin)) {
    http_response_code(403);
    exit('No tiene autorización para revisar pagos.');
}

if (empty($_SESSION['subscription_payment_review_csrf'])) {
    $_SESSION['subscription_payment_review_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['subscription_payment_review_csrf'];
$flash = $_SESSION['subscription_payment_review_flash'] ?? null;
unset($_SESSION['subscription_payment_review_flash']);
$errorMessage = '';
$transactionStarted = false;

function subscriptionReviewEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function subscriptionReviewRedirect(): void
{
    header('Location: SubscriptionPaymentReview.php', true, 303);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
            throw new InvalidArgumentException('La solicitud expiró. Recargue la página e inténtelo nuevamente.');
        }

        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save_paypal_fee') {
            $feeInput = trim((string) ($_POST['fee_percent'] ?? ''));
            $fixedInput = trim((string) ($_POST['fixed_fee_usd'] ?? ''));
            if (!preg_match('/^\d{1,2}(?:\.\d{1,2})?$/D', $feeInput)
                || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $fixedInput)
            ) {
                throw new InvalidArgumentException('Ingrese una comisión porcentual y un cargo fijo válidos.');
            }
            $feePercent = (float) $feeInput;
            $fixedFee = (float) $fixedInput;
            if ($feePercent < 0 || $feePercent >= 100 || $fixedFee < 0) {
                throw new InvalidArgumentException('La comisión debe ser menor al 100% y el cargo fijo no puede ser negativo.');
            }
            $saveFee = $conn->prepare(
                'INSERT INTO gora_paypal_fee_settings
                    (settings_id, fee_percent, fixed_fee_usd, updated_by)
                 VALUES (1, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    fee_percent = VALUES(fee_percent),
                    fixed_fee_usd = VALUES(fixed_fee_usd),
                    updated_by = VALUES(updated_by)'
            );
            $saveFee->bind_param('dds', $feeInput, $fixedInput, $adminEmail);
            $saveFee->execute();
            $saveFee->close();

            $_SESSION['subscription_payment_review_flash'] = [
                'type' => 'success',
                'message' => 'La tarifa de PayPal quedó guardada.',
            ];
            subscriptionReviewRedirect();
        }

        $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
        if ($requestId === false || $requestId <= 0) {
            throw new InvalidArgumentException('El reporte de pago indicado no es válido.');
        }

        if ($action === 'approve_payment') {
            $conn->begin_transaction();
            $transactionStarted = true;
            $requestStmt = $conn->prepare(
                "SELECT username, package_name, payment_method, payment_date,
                        amount_paid, currency, payment_reference, proof_file
                 FROM gora_subscription_payment_requests
                 WHERE request_id = ? AND status = 'pending'
                 LIMIT 1
                 FOR UPDATE"
            );
            $requestStmt->bind_param('i', $requestId);
            $requestStmt->execute();
            $request = $requestStmt->get_result()->fetch_assoc();
            $requestStmt->close();
            if (!$request) {
                throw new InvalidArgumentException('El reporte ya fue revisado o no existe.');
            }

            if (empty($request['proof_file'])) {
                throw new InvalidArgumentException('El reporte no tiene un comprobante adjunto y no puede aprobarse.');
            }

            $userStmt = $conn->prepare(
                'SELECT seller_code
                 FROM videotips_app_access_list
                 WHERE username = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $userStmt->bind_param('s', $request['username']);
            $userStmt->execute();
            $user = $userStmt->get_result()->fetch_assoc();
            $userStmt->close();
            if (!$user) {
                throw new InvalidArgumentException('No se encontró el usuario asociado al reporte.');
            }

            $sellerCode = trim((string) ($user['seller_code'] ?? ''));
            $sellerStmt = $conn->prepare(
                'SELECT seller_id
                 FROM gora_finance_sellers
                 WHERE sales_code = ? AND active = 1
                 LIMIT 1
                 FOR UPDATE'
            );
            $sellerStmt->bind_param('s', $sellerCode);
            $sellerStmt->execute();
            $seller = $sellerStmt->get_result()->fetch_assoc();
            $sellerStmt->close();

            if ($seller) {
                $sellerId = (int) $seller['seller_id'];
            } else {
                $selectedSellerId = filter_var($_POST['seller_id'] ?? null, FILTER_VALIDATE_INT);
                if ($selectedSellerId === false || $selectedSellerId <= 0) {
                    throw new InvalidArgumentException('El usuario no tiene un vendedor activo asignado. Seleccione uno para aprobar el pago.');
                }

                $selectedSellerStmt = $conn->prepare(
                    'SELECT seller_id
                     FROM gora_finance_sellers
                     WHERE seller_id = ? AND active = 1
                     LIMIT 1
                     FOR UPDATE'
                );
                $selectedSellerStmt->bind_param('i', $selectedSellerId);
                $selectedSellerStmt->execute();
                $selectedSeller = $selectedSellerStmt->get_result()->fetch_assoc();
                $selectedSellerStmt->close();
                if (!$selectedSeller) {
                    throw new InvalidArgumentException('El vendedor seleccionado no existe o está inactivo.');
                }
                $sellerId = (int) $selectedSeller['seller_id'];
            }

            if (financeFindDuplicateSubscriptionSale(
                $conn,
                (string) $request['username'],
                (string) $request['package_name'],
                (string) $request['payment_date'],
                (string) $request['amount_paid'],
                (string) $request['currency'],
                (string) $request['payment_method']
            ) !== null) {
                throw new InvalidArgumentException('Este pago ya está registrado en el control financiero; no se duplicó.');
            }

            financeRecordSaleWithAllocations(
                $conn,
                (string) $request['username'],
                (string) $request['package_name'],
                (string) $request['payment_date'],
                (string) $request['amount_paid'],
                (string) $request['currency'],
                (string) $request['payment_method'],
                $request['payment_reference'] === null ? null : (string) $request['payment_reference'],
                $sellerId,
                $adminEmail,
                $requestId,
                (string) $request['proof_file']
            );

            goraApplyPaidSubscription(
                $conn,
                (string) $request['username'],
                (string) $request['package_name'],
                (string) $request['payment_date'],
                (string) ($request['payment_reference'] ?? ''),
                $requestId
            );
            if (goraRefreshSubscriptionAccess($conn, (string) $request['username']) === null) {
                throw new RuntimeException('No fue posible verificar la actualización del acceso.');
            }

            $approveStmt = $conn->prepare(
                "UPDATE gora_subscription_payment_requests
                 SET status = 'approved', reviewed_by = ?, reviewed_at = NOW(), rejection_reason = NULL
                 WHERE request_id = ? AND status = 'pending'"
            );
            $approveStmt->bind_param('si', $adminEmail, $requestId);
            $approveStmt->execute();
            if ($approveStmt->affected_rows !== 1) {
                $approveStmt->close();
                throw new RuntimeException('No fue posible marcar el reporte como aprobado.');
            }
            $approveStmt->close();
            $conn->commit();
            $transactionStarted = false;

            $_SESSION['subscription_payment_review_flash'] = [
                'type' => 'success',
                'message' => 'Pago confirmado. Las fechas y el acceso quedaron actualizados.',
            ];
            subscriptionReviewRedirect();
        }

        if ($action === 'reject_payment') {
            $reason = trim((string) ($_POST['rejection_reason'] ?? ''));
            if ($reason === '' || strlen($reason) > 500) {
                throw new InvalidArgumentException('Indique el motivo del rechazo (máximo 500 caracteres).');
            }
            $rejectStmt = $conn->prepare(
                "UPDATE gora_subscription_payment_requests
                 SET status = 'rejected', rejection_reason = ?, reviewed_by = ?, reviewed_at = NOW()
                 WHERE request_id = ? AND status = 'pending'"
            );
            $rejectStmt->bind_param('ssi', $reason, $adminEmail, $requestId);
            $rejectStmt->execute();
            $rejected = $rejectStmt->affected_rows === 1;
            $rejectStmt->close();
            if (!$rejected) {
                throw new InvalidArgumentException('El reporte ya fue revisado o no existe.');
            }
            $_SESSION['subscription_payment_review_flash'] = [
                'type' => 'success',
                'message' => 'El reporte fue rechazado y el motivo quedó registrado.',
            ];
            subscriptionReviewRedirect();
        }

        throw new InvalidArgumentException('La acción solicitada no es válida.');
    } catch (Throwable $exception) {
        if ($transactionStarted) {
            $conn->rollback();
        }
        error_log('Subscription payment review failed: ' . $exception->getMessage());
        $errorMessage = !($exception instanceof mysqli_sql_exception)
            && ($exception instanceof InvalidArgumentException || $exception instanceof RuntimeException)
            ? $exception->getMessage()
            : 'No fue posible completar la operación. Verifique la base de datos e inténtelo nuevamente.';
    }
}

$feeSettings = goraGetPaypalFeeSettings($conn);
$requestsStmt = $conn->prepare(
    'SELECT r.request_id, r.username, r.package_name, r.payment_method, r.payment_date,
            r.amount_paid, r.currency, r.price_cop, r.exchange_rate, r.paypal_fee_percent,
            r.paypal_fixed_fee_usd, r.quoted_amount, r.payment_reference, r.status,
            r.rejection_reason, r.reviewed_by, r.reviewed_at, r.created_at, a.seller_code
     FROM gora_subscription_payment_requests r
     LEFT JOIN videotips_app_access_list a ON a.username = r.username
     ORDER BY r.status = \'pending\' DESC, r.request_id DESC
     LIMIT 100'
);
$requestsStmt->execute();
$requests = $requestsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$requestsStmt->close();

$activeSellers = [];
$sellerByCode = [];
$sellerOptionsStmt = $conn->prepare(
    'SELECT seller_id, first_name, last_name, sales_code
     FROM gora_finance_sellers
     WHERE active = 1
     ORDER BY last_name, first_name'
);
$sellerOptionsStmt->execute();
$sellerOptions = $sellerOptionsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$sellerOptionsStmt->close();
foreach ($sellerOptions as $sellerOption) {
    $activeSellers[] = $sellerOption;
    $sellerByCode[(string) $sellerOption['sales_code']] = $sellerOption;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Revisión de pagos de suscripción | GORA</title>
    <link rel="icon" href="GORA.ico" type="image/x-icon">
    <link rel="stylesheet" href="style_sheet_ops.css">
    <script src="whatsapp-support.js?v=1" defer></script>
    <script src="tab-context.js?v=20261029-1" defer></script>
    <script src="session-timeout.js?v=20261029-3" data-session-generation="<?php echo subscriptionReviewEscape($_SESSION['gora_session_generation'] ?? ''); ?>" data-account-email="<?php echo subscriptionReviewEscape($adminEmail); ?>" defer></script>
    <style>
        body { margin: 0; padding: 24px; background: #f3f7f8; color: #10283d; font-family: Arial, sans-serif; }
        main { max-width: 1280px; margin: auto; }
        .review-card { margin: 18px 0; padding: 22px; border-radius: 12px; background: #fff; box-shadow: 0 8px 26px rgba(3, 38, 66, .08); }
        .review-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; align-items: end; }
        label { display: grid; gap: 6px; font-weight: 600; }
        input, textarea, button { padding: 10px; font: inherit; }
        input, textarea { border: 1px solid #b8c5cc; border-radius: 6px; }
        button, .review-link { border: 0; border-radius: 6px; padding: 10px 14px; background: #087c52; color: #fff; cursor: pointer; text-decoration: none; }
        button.reject { background: #a52f36; }
        .notice { padding: 12px; border-radius: 6px; background: #e4f5ea; }
        .notice.error { background: #fde9e8; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 10px; border: 1px solid #d5dfe3; text-align: left; vertical-align: top; }
        th { background: #032642; color: #fff; }
        .actions { min-width: 220px; display: grid; gap: 8px; }
        @media (max-width: 700px) {
            body { padding: 12px; }
            .review-header { display: flex; flex-direction: column; align-items: stretch; gap: 10px; }
            .review-header .review-link { display: block; width: 100%; box-sizing: border-box; text-align: center; }
            .recent-reports-wrap { overflow: visible; }
            .recent-reports-table,
            .recent-reports-table tbody,
            .recent-reports-table tbody tr,
            .recent-reports-table tbody td {
                display: block;
                width: 100%;
                box-sizing: border-box;
            }
            .recent-reports-table { border-collapse: separate; background: transparent; }
            .recent-reports-table thead {
                position: absolute;
                width: 1px;
                height: 1px;
                overflow: hidden;
                clip: rect(0, 0, 0, 0);
                white-space: nowrap;
            }
            .recent-reports-table tbody tr {
                margin: 0 0 14px;
                overflow: hidden;
                border: 1px solid #d5dfe3;
                border-radius: 10px;
                background: #fff;
            }
            .recent-reports-table tbody td {
                padding: 10px 12px;
                border: 0;
                border-bottom: 1px solid #e6ecef;
                overflow-wrap: anywhere;
                word-break: break-word;
            }
            .recent-reports-table tbody td[data-mobile-label]::before {
                display: block;
                margin-bottom: 4px;
                color: #032642;
                font-weight: 700;
                content: attr(data-mobile-label);
            }
            .recent-reports-table tbody td[colspan]::before { content: none; }
            .recent-reports-table tbody td:last-child { border-bottom: 0; }
            .recent-reports-table .actions { min-width: 0; width: 100%; }
            .recent-reports-table .actions button,
            .recent-reports-table .actions select,
            .recent-reports-table .actions textarea {
                width: 100%;
                min-width: 0;
                box-sizing: border-box;
            }
        }
    </style>
</head>
<body>
<main>
    <header class="review-header">
        <h1>Revisión de reportes de pago</h1>
        <a class="review-link" href="SubscriptionFinance.php">Volver a control financiero</a>
        <a class="review-link" href="AppMgmt.php?section=Administration">Administración</a>
    </header>

    <?php if ($flash): ?>
        <p class="notice" role="status"><?php echo subscriptionReviewEscape($flash['message'] ?? ''); ?></p>
    <?php endif; ?>
    <?php if ($errorMessage !== ''): ?>
        <p class="notice error" role="alert"><?php echo subscriptionReviewEscape($errorMessage); ?></p>
    <?php endif; ?>

    <section class="review-card">
        <h2>Tarifa de PayPal</h2>
        <p>Ingrese la comisión real de su cuenta. Se usará para cotizar el total en USD; no se inventa una tarifa por defecto.</p>
        <form method="post" class="review-grid">
            <input type="hidden" name="csrf_token" value="<?php echo subscriptionReviewEscape($csrfToken); ?>">
            <input type="hidden" name="action" value="save_paypal_fee">
            <label>Comisión porcentual (%)
                <input type="number" name="fee_percent" min="0" max="99.99" step="0.01"
                    value="<?php echo $feeSettings ? number_format((float) $feeSettings['fee_percent'], 2, '.', '') : ''; ?>" required>
            </label>
            <label>Cargo fijo por transacción (USD)
                <input type="number" name="fixed_fee_usd" min="0" step="0.01"
                    value="<?php echo subscriptionReviewEscape($feeSettings['fixed_fee_usd'] ?? ''); ?>" required>
            </label>
            <button type="submit">Guardar tarifa</button>
        </form>
        <?php if ($feeSettings): ?>
            <p>Configurada: <?php echo number_format((float) $feeSettings['fee_percent'], 2, '.', ''); ?>% + USD <?php echo goraFormatSubscriptionMoney($feeSettings['fixed_fee_usd'], 'USD'); ?></p>
        <?php else: ?>
            <p class="notice error">Hasta guardar la comisión, no se podrán generar cotizaciones PayPal.</p>
        <?php endif; ?>
    </section>

    <section class="review-card">
        <h2>Reportes recientes</h2>
        <div class="table-wrap recent-reports-wrap">
            <table class="recent-reports-table">
                <thead><tr>
                    <th>Fecha de reporte</th><th>Usuario</th><th>Plan</th><th>Pago</th>
                    <th>Referencia</th><th>Comprobante</th><th>Estado / revisión</th><th>Acción</th>
                </tr></thead>
                <tbody>
                <?php if (!$requests): ?>
                    <tr><td colspan="8">No hay reportes de pago.</td></tr>
                <?php else: foreach ($requests as $request): ?>
                    <tr>
                        <td data-mobile-label="Fecha de reporte"><?php echo subscriptionReviewEscape($request['created_at']); ?><br>Pago: <?php echo subscriptionReviewEscape($request['payment_date']); ?></td>
                        <td data-mobile-label="Usuario"><?php echo subscriptionReviewEscape($request['username']); ?></td>
                        <td data-mobile-label="Plan"><?php echo subscriptionReviewEscape($request['package_name']); ?></td>
                        <td data-mobile-label="Pago">
                            <?php echo subscriptionReviewEscape($request['payment_method']); ?><br>
                            Reportado: <?php echo subscriptionReviewEscape($request['currency']); ?> <?php echo goraFormatSubscriptionMoney($request['amount_paid'], $request['currency']); ?><br>
                            Precio COP: COP <?php echo goraFormatSubscriptionMoney($request['price_cop'], 'COP'); ?><br>
                            <?php if ($request['payment_method'] === 'PayPal'): ?>
                                TRM: COP <?php echo number_format((float) $request['exchange_rate'], 4, ',', '.'); ?> por USD<br>
                                Cotizado: USD <?php echo goraFormatSubscriptionMoney($request['quoted_amount'], 'USD'); ?><br>
                                Comisión: <?php echo number_format((float) $request['paypal_fee_percent'], 2, '.', ''); ?>% + USD <?php echo goraFormatSubscriptionMoney($request['paypal_fixed_fee_usd'], 'USD'); ?>
                            <?php endif; ?>
                        </td>
                        <td data-mobile-label="Referencia"><?php echo subscriptionReviewEscape($request['payment_reference'] ?? '—'); ?></td>
                        <td data-mobile-label="Comprobante"><a href="SubscriptionPaymentProof.php?id=<?php echo (int) $request['request_id']; ?>" target="_blank" rel="noopener">Ver comprobante</a></td>
                        <td data-mobile-label="Estado / revisión">
                            <?php echo subscriptionReviewEscape($request['status']); ?>
                            <?php if ($request['reviewed_by']): ?>
                                <br><?php echo subscriptionReviewEscape($request['reviewed_by']); ?> — <?php echo subscriptionReviewEscape($request['reviewed_at']); ?>
                            <?php endif; ?>
                            <?php if ($request['rejection_reason']): ?>
                                <br>Motivo: <?php echo subscriptionReviewEscape($request['rejection_reason']); ?>
                            <?php endif; ?>
                        </td>
                        <td data-mobile-label="Acción">
                            <?php if ($request['status'] === 'pending'): ?>
                                <form method="post" class="actions">
                                    <input type="hidden" name="csrf_token" value="<?php echo subscriptionReviewEscape($csrfToken); ?>">
                                    <input type="hidden" name="request_id" value="<?php echo (int) $request['request_id']; ?>">
                                    <?php
                                    $requestSellerCode = trim((string) ($request['seller_code'] ?? ''));
                                    $assignedSeller = $sellerByCode[$requestSellerCode] ?? null;
                                    ?>
                                    <?php if ($assignedSeller): ?>
                                        <p>Vendedor asignado: <?php echo subscriptionReviewEscape($assignedSeller['sales_code'] . ' — ' . $assignedSeller['first_name'] . ' ' . $assignedSeller['last_name']); ?></p>
                                    <?php else: ?>
                                        <label>Vendedor (obligatorio)
                                            <select name="seller_id" required>
                                                <option value="">Seleccione vendedor</option>
                                                <?php foreach ($activeSellers as $sellerOption): ?>
                                                    <option value="<?php echo (int) $sellerOption['seller_id']; ?>">
                                                        <?php echo subscriptionReviewEscape($sellerOption['sales_code'] . ' — ' . $sellerOption['first_name'] . ' ' . $sellerOption['last_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                        <?php if (!$activeSellers): ?>
                                            <p class="notice error">No hay vendedores activos. Registre o active un vendedor en el control financiero antes de aprobar.</p>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <button type="submit" name="action" value="approve_payment" <?php echo (!$assignedSeller && !$activeSellers) ? 'disabled' : ''; ?>>Confirmar pago y activar</button>
                                    <textarea name="rejection_reason" maxlength="500" placeholder="Motivo obligatorio para rechazar"></textarea>
                                    <button class="reject" type="submit" name="action" value="reject_payment">Rechazar reporte</button>
                                </form>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
