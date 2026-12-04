<?php

function financeSalesCodePart(string $value): string
{
    $ascii = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) : false;
    if ($ascii === false) {
        $ascii = strtr($value, [
            'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
            'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
            'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
            'Ç' => 'C', 'ç' => 'c', 'Ñ' => 'N', 'ñ' => 'n',
        ]);
    }
    $letters = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $ascii));
    if (strlen($letters) < 3) {
        throw new InvalidArgumentException('El nombre y el apellido deben tener al menos tres letras para generar el código.');
    }

    return substr($letters, 0, 3);
}

function financeSellerPhoneE164(mysqli $conn, string $countryCode, string $phone): string
{
    $countryCode = strtoupper(trim($countryCode));
    if (!preg_match('/\A[A-Z]{2}\z/', $countryCode)) {
        throw new InvalidArgumentException('Seleccione un país válido.');
    }

    $countryStmt = $conn->prepare(
        'SELECT dialing_code FROM gora_countries WHERE country_code = ? LIMIT 1'
    );
    $countryStmt->bind_param('s', $countryCode);
    $countryStmt->execute();
    $country = $countryStmt->get_result()->fetch_assoc();
    $countryStmt->close();
    if (!$country || !preg_match('/\A[1-9][0-9]{0,3}\z/', (string) $country['dialing_code'])) {
        throw new InvalidArgumentException('Seleccione un país válido.');
    }

    $phone = trim($phone);
    $dialingCode = (string) $country['dialing_code'];
    if (!preg_match('/\A[0-9]{1,15}\z/', $phone)
        || strlen($dialingCode) + strlen($phone) > 15) {
        throw new InvalidArgumentException('El número telefónico no es válido para el país seleccionado.');
    }

    return '+' . $dialingCode . $phone;
}

function financeCreateSeller(
    mysqli $conn,
    string $firstName,
    string $lastName,
    string $documentNumber,
    string $email,
    string $phone,
    string $createdBy
): string {
    $firstName = trim($firstName);
    $lastName = trim($lastName);
    $documentNumber = trim($documentNumber);
    $email = trim($email);

    if ($firstName === '' || $lastName === '' || strlen($firstName) > 100 || strlen($lastName) > 100) {
        throw new InvalidArgumentException('Ingrese un nombre y apellido válidos (máximo 100 caracteres cada uno).');
    }
    if (!preg_match('/\A[0-9]{4,50}\z/', $documentNumber)) {
        throw new InvalidArgumentException('Ingrese el número de identificación completo, con al menos cuatro dígitos.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        throw new InvalidArgumentException('Ingrese una dirección de correo electrónico válida.');
    }
    if (!preg_match('/\A\+[1-9][0-9]{7,14}\z/', $phone)) {
        throw new InvalidArgumentException('El número telefónico no es válido para el país seleccionado.');
    }

    $duplicateStmt = $conn->prepare(
        'SELECT seller_id FROM gora_finance_sellers
         WHERE document_number = ? OR email = ? LIMIT 1'
    );
    $duplicateStmt->bind_param('ss', $documentNumber, $email);
    $duplicateStmt->execute();
    $duplicateStmt->store_result();
    $duplicateExists = $duplicateStmt->num_rows > 0;
    $duplicateStmt->close();
    if ($duplicateExists) {
        throw new InvalidArgumentException('El número de identificación o el correo ya está registrado para otro vendedor.');
    }

    $documentLast4 = substr($documentNumber, -4);
    $salesCode = financeSalesCodePart($firstName)
        . financeSalesCodePart($lastName)
        . $documentLast4;
    $codeStmt = $conn->prepare('SELECT seller_id FROM gora_finance_sellers WHERE sales_code = ? LIMIT 1');
    $codeStmt->bind_param('s', $salesCode);
    $codeStmt->execute();
    $codeStmt->store_result();
    $codeExists = $codeStmt->num_rows > 0;
    $codeStmt->close();
    if ($codeExists) {
        throw new InvalidArgumentException('El código generado ya existe. Verifique que el vendedor no esté registrado.');
    }

    $stmt = $conn->prepare(
        'INSERT INTO gora_finance_sellers
            (first_name, last_name, document_number, document_last4, sales_code, email, phone, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'ssssssss',
        $firstName,
        $lastName,
        $documentNumber,
        $documentLast4,
        $salesCode,
        $email,
        $phone,
        $createdBy
    );
    $stmt->execute();
    $stmt->close();

    return $salesCode;
}

function financeAmountFromInput(string $input): array
{
    if (!preg_match('/^\d{1,11}(?:\.\d{1,2})?$/D', $input)) {
        throw new InvalidArgumentException('El importe debe ser positivo y tener hasta dos decimales.');
    }

    $parts = explode('.', $input, 2);
    $whole = (int) $parts[0];
    $fraction = isset($parts[1]) ? (int) str_pad($parts[1], 2, '0') : 0;
    $cents = $whole * 100 + $fraction;
    if ($cents <= 0) {
        throw new InvalidArgumentException('El importe debe ser mayor que cero.');
    }

    return [$cents, $whole . '.' . str_pad((string) $fraction, 2, '0', STR_PAD_LEFT)];
}

function financeAmountFromCents(int $cents): string
{
    return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
}

function financeSplitAmount(int $amountCents): array
{
    $percentages = [
        'investment' => ['percentage' => '10.00', 'whole_percent' => 10],
        'seller' => ['percentage' => '10.00', 'whole_percent' => 10],
        'fedsal' => ['percentage' => '40.00', 'whole_percent' => 40],
        'julgon' => ['percentage' => '40.00', 'whole_percent' => 40],
    ];
    $shares = [];
    $allocatedCents = 0;
    foreach ($percentages as $type => $details) {
        $numerator = $amountCents * $details['whole_percent'];
        $shares[$type] = [
            'percentage' => $details['percentage'],
            'amount_cents' => intdiv($numerator, 100),
            'remainder' => $numerator % 100,
        ];
        $allocatedCents += $shares[$type]['amount_cents'];
    }

    $types = array_keys($shares);
    usort($types, static function (string $left, string $right) use ($shares, $percentages): int {
        $remainderComparison = $shares[$right]['remainder'] <=> $shares[$left]['remainder'];
        return $remainderComparison !== 0
            ? $remainderComparison
            : array_search($left, array_keys($percentages), true) <=> array_search($right, array_keys($percentages), true);
    });

    $remainingCents = $amountCents - $allocatedCents;
    for ($index = 0; $index < $remainingCents; $index++) {
        $shares[$types[$index]]['amount_cents']++;
    }

    $allocations = [];
    foreach ($percentages as $type => $details) {
        $allocations[] = [$type, $details['percentage'], $shares[$type]['amount_cents']];
    }

    return $allocations;
}

function financeFindDuplicateSubscriptionSale(
    mysqli $conn,
    string $userEmail,
    string $packageName,
    string $paymentDate,
    string $amount,
    string $currency,
    string $paymentMethod
): ?array {
    $stmt = $conn->prepare(
        'SELECT p.payment_id, p.payment_request_id
         FROM gora_subscription_sales p
         WHERE p.user_email = ? AND p.package_name = ? AND p.payment_date = ?
           AND p.amount = ? AND p.currency = ? AND p.payment_method = ?
           AND (p.payment_request_id IS NULL OR EXISTS (
               SELECT 1
               FROM gora_subscription_payment_requests r
               WHERE r.request_id = p.payment_request_id AND r.status = \'approved\'
           ))
         LIMIT 1
         FOR UPDATE'
    );
    $stmt->bind_param('ssssss', $userEmail, $packageName, $paymentDate, $amount, $currency, $paymentMethod);
    $stmt->execute();
    $duplicate = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return is_array($duplicate) ? $duplicate : null;
}

function financeFindMatchingPendingPaymentRequest(
    mysqli $conn,
    string $userEmail,
    string $packageName,
    string $paymentDate,
    string $amount,
    string $currency,
    string $paymentMethod
): ?array {
    $stmt = $conn->prepare(
        "SELECT request_id, payment_reference
         FROM gora_subscription_payment_requests
         WHERE username = ? AND package_name = ? AND payment_date = ?
           AND amount_paid = ? AND currency = ? AND payment_method = ?
           AND status = 'pending'
         ORDER BY request_id
         LIMIT 2
         FOR UPDATE"
    );
    $stmt->bind_param('ssssss', $userEmail, $packageName, $paymentDate, $amount, $currency, $paymentMethod);
    $stmt->execute();
    $matches = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (count($matches) > 1) {
        throw new InvalidArgumentException('Hay varios reportes pendientes con estos datos. Revise los reportes antes del registro manual.');
    }

    return $matches[0] ?? null;
}

function financeFindMatchingRejectedPaymentRequest(
    mysqli $conn,
    string $userEmail,
    string $packageName,
    string $paymentDate,
    string $amount,
    string $currency,
    string $paymentMethod,
    ?string $paymentReference
): ?array {
    $stmt = $conn->prepare(
        "SELECT request_id, payment_reference
         FROM gora_subscription_payment_requests
         WHERE username = ? AND package_name = ? AND payment_date = ?
           AND amount_paid = ? AND currency = ? AND payment_method = ?
           AND status = 'rejected'
         ORDER BY request_id DESC
         FOR UPDATE"
    );
    $stmt->bind_param('ssssss', $userEmail, $packageName, $paymentDate, $amount, $currency, $paymentMethod);
    $stmt->execute();
    $matches = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($matches as $match) {
        $rejectedReference = $match['payment_reference'];
        if ($paymentReference === null
            || $rejectedReference === null
            || hash_equals((string) $rejectedReference, $paymentReference)
        ) {
            return $match;
        }
    }

    return null;
}

function financeRecordSaleWithAllocations(
    mysqli $conn,
    string $userEmail,
    string $packageName,
    string $paymentDate,
    string $amountInput,
    string $currency,
    string $paymentMethod,
    ?string $paymentReference,
    int $sellerId,
    string $recordedBy,
    ?int $paymentRequestId,
    string $proofFile
): int {
    [$amountCents, $amount] = financeAmountFromInput($amountInput);
    $paymentMonth = substr($paymentDate, 0, 7);
    $saleStmt = $conn->prepare(
        'INSERT INTO gora_subscription_sales
            (user_email, package_name, payment_date, payment_month, amount, currency,
             payment_method, payment_reference, seller_id, recorded_by, payment_request_id, proof_file)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $saleStmt->bind_param(
        'ssssssssisis',
        $userEmail,
        $packageName,
        $paymentDate,
        $paymentMonth,
        $amount,
        $currency,
        $paymentMethod,
        $paymentReference,
        $sellerId,
        $recordedBy,
        $paymentRequestId,
        $proofFile
    );
    $saleStmt->execute();
    $paymentId = (int) $conn->insert_id;
    $saleStmt->close();

    $allocationStmt = $conn->prepare(
        'INSERT INTO gora_subscription_allocations
            (payment_id, allocation_type, percentage, amount, currency, payment_month, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    foreach (financeSplitAmount($amountCents) as [$allocationType, $percentage, $allocationCents]) {
        $allocationAmount = financeAmountFromCents($allocationCents);
        $allocationStatus = $allocationCents === 0 ? 'not_applicable' : 'pending';
        $allocationStmt->bind_param(
            'issssss',
            $paymentId,
            $allocationType,
            $percentage,
            $allocationAmount,
            $currency,
            $paymentMonth,
            $allocationStatus
        );
        $allocationStmt->execute();
    }
    $allocationStmt->close();

    return $paymentId;
}
