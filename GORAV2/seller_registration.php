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
    <style>
        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            padding: 24px;
            display: grid;
            place-items: center;
            background: #f3f6f9;
            color: #172b3a;
            font: 16px/1.5 Arial, sans-serif;
        }
        main {
            width: min(100%, 560px);
            padding: 28px;
            border: 1px solid #dfe7ed;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 8px 26px rgba(3, 38, 66, .08);
        }
        h1 { margin: 0 0 8px; color: #032642; font-size: 1.7rem; }
        p { color: #526676; }
        form { display: grid; gap: 14px; }
        label { display: grid; gap: 5px; font-weight: 600; }
        input, select {
            width: 100%;
            min-height: 44px;
            padding: 10px 12px;
            border: 1px solid #c9d4de;
            border-radius: 8px;
            background: #fff;
            color: #172b3a;
            font: inherit;
        }
        button {
            min-height: 46px;
            border: 0;
            border-radius: 8px;
            background: #0f766e;
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }
        button:hover { background: #115e59; }
        .notice { margin: 0 0 16px; padding: 12px; border-radius: 8px; }
        .success { background: #e8f7ef; color: #155d36; }
        .warning, .error { background: #fff0ef; color: #8a1f17; }
        .code { display: block; margin-top: 6px; font-size: 1.3rem; font-weight: 700; }
        .captcha { width: 160px; height: 50px; border: 1px solid #dfe7ed; }
        .back-link { display: inline-block; margin-top: 20px; color: #032642; }
        @media (max-width: 480px) { body { padding: 14px; } main { padding: 20px; } }
    </style>
</head>
<body>
<main>
    <h1>Registro de vendedores</h1>
    <p>Complete sus datos para generar su código promocional de GORA.</p>

    <?php if (is_array($notice)): ?>
        <div class="notice <?php echo sellerRegistrationEscape($notice['type'] ?? 'success'); ?>" role="status">
            <?php echo sellerRegistrationEscape($notice['message'] ?? ''); ?>
            <?php if (!empty($notice['sales_code'])): ?>
                <span class="code"><?php echo sellerRegistrationEscape($notice['sales_code']); ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if ($errorMessage !== ''): ?>
        <div class="notice error" role="alert"><?php echo sellerRegistrationEscape($errorMessage); ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="on">
        <input type="hidden" name="csrf_token" value="<?php echo sellerRegistrationEscape($csrfToken); ?>">
        <label>Nombre
            <input name="first_name" maxlength="100" autocomplete="given-name" required>
        </label>
        <label>Apellido
            <input name="last_name" maxlength="100" autocomplete="family-name" required>
        </label>
        <label>Número de documento
            <input name="document_number" inputmode="numeric" pattern="[0-9]{4,50}" maxlength="50" autocomplete="off" required>
        </label>
        <label>Correo electrónico
            <input type="email" name="email" maxlength="254" autocomplete="email" required>
        </label>
        <label>País
            <select name="country_code" required>
                <option value="">Seleccione su país</option>
                <?php foreach ($countries as $country): ?>
                    <option value="<?php echo sellerRegistrationEscape($country['country_code']); ?>">
                        <?php echo sellerRegistrationEscape($country['country_name_es'] . ' (+' . $country['dialing_code'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Número telefónico (sin código de país)
            <input type="tel" name="phone" inputmode="numeric" pattern="[0-9]{1,15}" maxlength="15" autocomplete="tel-national" required>
        </label>
        <label for="captcha">Verificación de seguridad</label>
        <img class="captcha" src="captcha.php" alt="CAPTCHA">
        <input id="captcha" name="captcha" autocomplete="off" required>
        <button type="submit">Registrarme y generar código</button>
    </form>

    <a class="back-link" href="index.php">Volver a GORA</a>
</main>
</body>
</html>
