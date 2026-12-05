<?php
require_once __DIR__ . '/tab-session.php';
goraStartTabSession();
require_once __DIR__ . '/db_connection1.php';
require_once __DIR__ . '/subscription_finance_helpers.php';

$countriesResult = $conn->query(
    'SELECT country_code, dialing_code, country_name_es
     FROM gora_countries
     ORDER BY country_name_es'
);
if (!$countriesResult) {
    error_log('Unable to load public seller registration countries: ' . $conn->error);
    http_response_code(500);
    exit('No fue posible cargar la lista de países. Intente más tarde.');
}
$countries = $countriesResult->fetch_all(MYSQLI_ASSOC);
$countriesResult->free();

if (empty($_SESSION['seller_registration_csrf'])) {
    $_SESSION['seller_registration_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['seller_registration_csrf'];
$notice = $_SESSION['seller_registration_flash'] ?? null;
unset($_SESSION['seller_registration_flash']);
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $postedToken = $_POST['csrf_token'] ?? null;
        if (!is_string($postedToken) || !hash_equals($csrfToken, $postedToken)) {
            throw new InvalidArgumentException('La solicitud expiró. Recargue la página e inténtelo de nuevo.');
        }

        $captcha = $_POST['captcha'] ?? null;
        if (!is_string($captcha)
            || !isset($_SESSION['captcha'])
            || strtolower(trim($captcha)) !== strtolower((string) $_SESSION['captcha'])) {
            unset($_SESSION['captcha']);
            throw new InvalidArgumentException('El CAPTCHA es incorrecto o expiró. Recargue la página e inténtelo de nuevo.');
        }
        unset($_SESSION['captcha']);

        $fieldNames = ['first_name', 'last_name', 'document_number', 'email', 'country_code', 'phone'];
        $fields = [];
        foreach ($fieldNames as $fieldName) {
            $value = $_POST[$fieldName] ?? null;
            if (!is_string($value)) {
                throw new InvalidArgumentException('Complete todos los campos del formulario.');
            }
            $fields[$fieldName] = trim($value);
        }

        $phoneE164 = financeSellerPhoneE164($conn, $fields['country_code'], $fields['phone']);
        $salesCode = financeCreateSeller(
            $conn,
            $fields['first_name'],
            $fields['last_name'],
            $fields['document_number'],
            $fields['email'],
            $phoneE164,
            'public_registration'
        );

        $subject = 'Su código promocional de GORA';
        $message = "Hola {$fields['first_name']} {$fields['last_name']},\n\n"
            . "Su registro como vendedor fue completado correctamente.\n"
            . "Su código promocional es: {$salesCode}\n\n"
            . "Puede compartir este código para que sus referidos lo usen al registrarse en GORA.\n\n"
            . "Saludos,\nEquipo GORA";
        $headers = "From: GORA <adm@solicionespro.com>\r\n"
            . "Reply-To: adm@solicionespro.com\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . 'X-Mailer: PHP/' . phpversion();
        $emailSent = mail($fields['email'], $subject, $message, $headers);
        if (!$emailSent) {
            error_log('Could not send seller promotion code confirmation to ' . $fields['email']);
        }

        $_SESSION['seller_registration_flash'] = [
            'type' => $emailSent ? 'success' : 'warning',
            'message' => $emailSent
                ? 'Registro completado. Enviamos su código promocional por correo electrónico.'
                : 'El registro se completó, pero no fue posible enviar el correo. Guarde su código promocional:',
            'sales_code' => $salesCode,
        ];
        header('Location: seller_registration.php', true, 303);
        exit();
    } catch (InvalidArgumentException $exception) {
        $errorMessage = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log('Public seller registration failed: ' . $exception->getMessage());
        $errorMessage = 'No fue posible completar el registro. Verifique sus datos e inténtelo nuevamente.';
    }
}

function sellerRegistrationEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registro de vendedores | GORA</title>
    <link rel="icon" href="GORA.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="style_sheet_auth.css?v=20261116">
    <script src="tab-context.js?v=20261029-1" defer></script>
    <style>
        .seller-registration-container { max-width: 520px; }
        .seller-registration-container .login-header { margin-bottom: 20px; }
        .seller-registration-intro { margin-top: 12px; color: var(--t2); font-size: .95rem; }
        .seller-registration-container .input-group { margin-bottom: 12px; }
        .seller-registration-container .captcha-image { margin: 4px auto; }
        .seller-registration-notice {
            margin-bottom: 18px;
            padding: 12px 14px;
            border: 1px solid rgba(75, 124, 247, .35);
            border-radius: 14px;
            background: rgba(75, 124, 247, .12);
            color: var(--t1);
        }
        .seller-registration-notice.warning,
        .seller-registration-notice.error {
            border-color: rgba(255, 126, 126, .35);
            background: rgba(150, 35, 48, .18);
            color: #ffd9dc;
        }
        .seller-registration-code {
            display: block;
            margin-top: 5px;
            color: var(--accent-h);
            font-size: 1.15rem;
            font-weight: 700;
        }
        .seller-registration-cancel {
            display: block;
            margin-top: 12px;
            text-align: center;
            text-decoration: none;
        }
    </style>
</head>
<body>
<div class="login-container seller-registration-container">
    <div class="login-header">
        <img src="GORA.ico" alt="GORA Logo" class="logo">
        <h1>Registro de vendedores</h1>
        <?php include __DIR__ . '/social_links.php'; ?>
        <p class="seller-registration-intro">Complete sus datos para generar su código promocional de GORA.</p>
    </div>

    <?php if (is_array($notice)): ?>
        <div class="seller-registration-notice <?php echo sellerRegistrationEscape($notice['type'] ?? 'success'); ?>" role="status">
            <?php echo sellerRegistrationEscape($notice['message'] ?? ''); ?>
            <?php if (!empty($notice['sales_code'])): ?>
                <span class="seller-registration-code"><?php echo sellerRegistrationEscape($notice['sales_code']); ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if ($errorMessage !== ''): ?>
        <div class="seller-registration-notice error" role="alert"><?php echo sellerRegistrationEscape($errorMessage); ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="on">
        <input type="hidden" name="csrf_token" value="<?php echo sellerRegistrationEscape($csrfToken); ?>">
        <div class="input-group">
            <i class="fas fa-user" aria-hidden="true"></i>
            <input name="first_name" maxlength="100" autocomplete="given-name" placeholder="Nombre" aria-label="Nombre" required>
        </div>
        <div class="input-group">
            <i class="fas fa-user" aria-hidden="true"></i>
            <input name="last_name" maxlength="100" autocomplete="family-name" placeholder="Apellido" aria-label="Apellido" required>
        </div>
        <div class="input-group">
            <i class="fas fa-id-card" aria-hidden="true"></i>
            <input name="document_number" inputmode="numeric" pattern="[0-9]{4,50}" maxlength="50" autocomplete="off" placeholder="Número de documento" aria-label="Número de documento" required>
        </div>
        <div class="input-group">
            <i class="fas fa-envelope" aria-hidden="true"></i>
            <input type="email" name="email" maxlength="254" autocomplete="email" placeholder="Correo electrónico" aria-label="Correo electrónico" required>
        </div>
        <div class="input-group">
            <i class="fas fa-globe" aria-hidden="true"></i>
            <select name="country_code" aria-label="País" required>
                <option value="" selected disabled>País</option>
                <?php foreach ($countries as $country): ?>
                    <option value="<?php echo sellerRegistrationEscape($country['country_code']); ?>">
                        <?php echo sellerRegistrationEscape($country['country_name_es'] . ' (+' . $country['dialing_code'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="input-group">
            <i class="fas fa-phone" aria-hidden="true"></i>
            <input type="tel" name="phone" inputmode="numeric" pattern="[0-9]{1,15}" maxlength="15" autocomplete="tel-national" placeholder="Número sin código de país" aria-label="Número sin código de país" required>
        </div>
        <img class="captcha-image" src="captcha.php" alt="CAPTCHA">
        <input type="text" name="captcha" placeholder="Ingrese el CAPTCHA" aria-label="Ingrese el CAPTCHA" autocomplete="off" required>
        <button class="btn-login" type="submit">Registrarme y generar código</button>
    </form>

    <a class="btn-login seller-registration-cancel" href="index.php">Volver a GORA</a>
</div>
</body>
</html>
