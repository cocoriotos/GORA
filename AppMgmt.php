<?php
require_once __DIR__ . '/tab-session.php';
goraStartTabSession();
?>
<!-- Developed by Julián González Bucheli -->
<html>
<?php
include "sessions.php";
include "sessionvalidation.php";
include "headermgmt.php";
include "db_connection1.php";
require_once __DIR__ . '/subscription_access.php';
//include "nobackpage.php"; 
include "SessionTimeOut.php";
// Verificar si el usuario está autenticado (si $_SESSION['email'] está definido)
if (!isset($_SESSION['email'])) {
  // Si no hay sesión, redirigir a la página de autenticación
  header('Location: closetaskcon.php');
  exit(); // Detener la ejecución del script
}

// Si el usuario está autenticado, continuar con el resto del código
$local_username = $_SESSION['email']; // Obtener el email del usuario desde la sesión

// Refresh subscription counters through the same date logic used at login.
$subscriptionUsersResult = $conn->query(
    "SELECT username
     FROM videotips_app_access_list
     WHERE suscriptionkind IN ('De Pago', 'Vencida', 'Suspendida', 'Trial')"
);
while ($subscriptionUser = $subscriptionUsersResult->fetch_assoc()) {
    if (goraRefreshSubscriptionAccess($conn, (string) $subscriptionUser['username']) === null) {
        throw new RuntimeException('No fue posible actualizar una suscripción para el panel administrativo.');
    }
}
$subscriptionUsersResult->free();

/*Consulta para contar los usuarios suscritos*/
$query = "SELECT COUNT(suscriptionpayed) as total_suscriptions FROM videotips_app_access_list WHERE suscriptionpayed = 1 and suscriptionkind = 'De Pago'";
$result = mysqli_query($conn, $query);

$query2 = "SELECT COUNT(*) as suscriptionstodue FROM videotips_app_access_list
           WHERE active = 1 AND suscriptionactive = 1 AND suscriptionpayed = 1
             AND suscriptionkind = 'De Pago'
             AND suscriptiondaysleft BETWEEN 1 AND 30";
$result2 = mysqli_query($conn, $query2);

$query3 = "SELECT COUNT(*) as pendingaccess FROM videotips_accessrequests WHERE (processed = 'No'and granted = 'No')";
$result3 = mysqli_query($conn, $query3);

$query17 = "UPDATE videotips_app_access_list SET suscriptionpayed = 0 WHERE trialdaysleft  > 31 and suscriptionkind = 'Trial'";
$result17 = mysqli_query($conn, $query17);

$query18 = "UPDATE videotips_app_access_list a JOIN (SELECT username, COUNT(*) AS link_count FROM videotips_videotips GROUP BY username) v ON a.username = v.username SET a.linksquantity = v.link_count";
$result18 = mysqli_query($conn, $query18);

$paidRemainingDaysSql = 'suscriptiondaysleft';
$trialRemainingDaysSql = 'daystoenjoy';
$paidSubscriptionFilterSql = "active = 1 AND suscriptionactive = 1 AND suscriptionpayed = 1 AND suscriptionkind = 'De Pago'";
$unpaidSubscriptionFilterSql = "active = 1 AND suscriptionactive = 0 AND suscriptionpayed = 0 AND suscriptionkind = 'Trial'";
$monthRanges = [
    [1, 30], [31, 60], [61, 90], [91, 120], [121, 150], [151, 180],
    [181, 210], [211, 240], [241, 270], [271, 300], [301, 330], [331, 366],
];
$paidMonthAliases = [
    'monthsuscriptions', 'twosuscriptions', 'threesuscriptions', 'foursuscriptions',
    'fivesuscriptions', 'sixsuscriptions', 'sevensuscriptions', 'eightsuscriptions',
    'ninesuscriptions', 'tensuscriptions', 'elevensuscriptions', 'twelvesuscriptions',
];
$unpaidMonthAliases = [
    'monthsuscriptionsnopayed', 'twosuscriptionsnopayed', 'threesuscriptionsnopayed',
    'foursuscriptionsnopayed', 'fivesuscriptionsnopayed', 'sixsuscriptionsnopayed',
    'sevensuscriptionsnopayed', 'eightsuscriptionsnopayed', 'ninesuscriptionsnopayed',
    'tensuscriptionsnopayed', 'elevensuscriptionsnopayed', 'twelvesuscriptionsnopayed',
];
$monthlySummaryColumns = [
    "SUM(CASE WHEN $unpaidSubscriptionFilterSql AND $trialRemainingDaysSql BETWEEN 1 AND 366 THEN 1 ELSE 0 END) AS active_users",
];
foreach ($monthRanges as $index => [$minimumDays, $maximumDays]) {
    $monthlySummaryColumns[] = "SUM(CASE WHEN $paidSubscriptionFilterSql AND $paidRemainingDaysSql BETWEEN $minimumDays AND $maximumDays THEN 1 ELSE 0 END) AS " . $paidMonthAliases[$index];
    $monthlySummaryColumns[] = "SUM(CASE WHEN $unpaidSubscriptionFilterSql AND $trialRemainingDaysSql BETWEEN $minimumDays AND $maximumDays THEN 1 ELSE 0 END) AS " . $unpaidMonthAliases[$index];
}
$query1 = 'SELECT ' . implode(', ', $monthlySummaryColumns) . ' FROM videotips_app_access_list';
$result1 = mysqli_query($conn, $query1);
if ($result1 === false) {
    error_log('Operations subscription expiry summary failed: ' . mysqli_error($conn));
    throw new RuntimeException('No fue posible calcular los vencimientos de suscripción por mes.');
}

if (($result) && ($result1) && ($result2) && ($result3)) {
    $row = mysqli_fetch_assoc($result);
    $total_suscriptions = $row['total_suscriptions'];
    $row2 = mysqli_fetch_assoc($result2);
    $suscriptionstodue = $row2['suscriptionstodue'];
    $row3 = mysqli_fetch_assoc($result3);
    $pendingaccess = $row3['pendingaccess'];
    $monthlySummary = mysqli_fetch_assoc($result1);
    $active_users = (int) ($monthlySummary['active_users'] ?? 0);
    $monthsuscriptions = (int) ($monthlySummary['monthsuscriptions'] ?? 0);
    $twosuscriptions = (int) ($monthlySummary['twosuscriptions'] ?? 0);
    $threesuscriptions = (int) ($monthlySummary['threesuscriptions'] ?? 0);
    $foursuscriptions = (int) ($monthlySummary['foursuscriptions'] ?? 0);
    $fivesuscriptions = (int) ($monthlySummary['fivesuscriptions'] ?? 0);
    $sixsuscriptions = (int) ($monthlySummary['sixsuscriptions'] ?? 0);
    $sevensuscriptions = (int) ($monthlySummary['sevensuscriptions'] ?? 0);
    $eightsuscriptions = (int) ($monthlySummary['eightsuscriptions'] ?? 0);
    $ninesuscriptions = (int) ($monthlySummary['ninesuscriptions'] ?? 0);
    $tensuscriptions = (int) ($monthlySummary['tensuscriptions'] ?? 0);
    $elevensuscriptions = (int) ($monthlySummary['elevensuscriptions'] ?? 0);
    $twelvesuscriptions = (int) ($monthlySummary['twelvesuscriptions'] ?? 0);
    $monthsuscriptionsnopayed = (int) ($monthlySummary['monthsuscriptionsnopayed'] ?? 0);
    $twosuscriptionsnopayed = (int) ($monthlySummary['twosuscriptionsnopayed'] ?? 0);
    $threesuscriptionsnopayed = (int) ($monthlySummary['threesuscriptionsnopayed'] ?? 0);
    $foursuscriptionsnopayed = (int) ($monthlySummary['foursuscriptionsnopayed'] ?? 0);
    $fivesuscriptionsnopayed = (int) ($monthlySummary['fivesuscriptionsnopayed'] ?? 0);
    $sixsuscriptionsnopayed = (int) ($monthlySummary['sixsuscriptionsnopayed'] ?? 0);
    $sevensuscriptionsnopayed = (int) ($monthlySummary['sevensuscriptionsnopayed'] ?? 0);
    $eightsuscriptionsnopayed = (int) ($monthlySummary['eightsuscriptionsnopayed'] ?? 0);
    $ninesuscriptionsnopayed = (int) ($monthlySummary['ninesuscriptionsnopayed'] ?? 0);
    $tensuscriptionsnopayed = (int) ($monthlySummary['tensuscriptionsnopayed'] ?? 0);
    $elevensuscriptionsnopayed = (int) ($monthlySummary['elevensuscriptionsnopayed'] ?? 0);
    $twelvesuscriptionsnopayed = (int) ($monthlySummary['twelvesuscriptionsnopayed'] ?? 0);
} else {
    $total_suscriptions = 0;
    $active_users = 0;
    $suscriptionstodue = 0;
    $pendingaccess = 0;
    $monthsuscriptions = 0;
    $twosuscriptions = 0;
    $threesuscriptions = 0;
    $foursuscriptions = 0;
    $fivesuscriptions = 0;
    $sixsuscriptions = 0;
    $sevensuscriptions = 0;
    $eightsuscriptions = 0;
    $ninesuscriptions = 0;
    $tensuscriptions = 0;
    $elevensuscriptions = 0;
    $twelvesuscriptions = 0;
    $monthsuscriptionsnopayed = 0;
    $twosuscriptionsnopayed = 0;
    $threesuscriptionsnopayed = 0;
    $foursuscriptionsnopayed = 0;
    $fivesuscriptionsnopayed = 0;
    $sixsuscriptionsnopayed = 0;
    $sevensuscriptionsnopayed = 0;
    $eightsuscriptionsnopayed = 0;
    $ninesuscriptionsnopayed = 0;
    $tensuscriptionsnopayed = 0;
    $elevensuscriptionsnopayed = 0;
    $twelvesuscriptionsnopayed = 0;
}

// Verificar si el usuario está autenticado (si $_SESSION['email'] está definido)
if (!isset($_SESSION['email'])) {
  // Si no hay sesión, redirigir a la página de autenticación
  header('Location: closetaskcon.php');
  exit(); // Detener la ejecución del script
}

// Si el usuario está autenticado, continuar con el resto del código
$local_username = $_SESSION['email']; // Obtener el email del usuario desde la sesión
?>

<head>
    <script src="head.js" defer></script>
    <script src="Linktoclipboard.js" defer></script>
    <link rel="icon" href="SSCircleBackgroundWhite.ico" type="image/x-icon">
    <link rel="stylesheet" href="style_sheet_ops.css" />
    <style>
        html,
        body.admin-dashboard {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        body.admin-dashboard .container-fluid {
            min-width: 0;
            max-width: 100%;
        }

        #admin-welcome .navbar-brand {
            white-space: normal;
            line-height: 1.35;
        }

        .admin-language-switcher {
            display: flex;
            flex: 0 0 auto;
            gap: 8px;
        }

        .admin-language-button {
            min-width: 44px;
            padding: 7px 12px;
            border: 1px solid rgba(255, 255, 255, 0.35);
            border-radius: 999px;
            background: transparent;
            color: #ffffff;
            font-weight: 700;
            cursor: pointer;
        }

        .admin-language-button.active,
        .admin-language-button:hover {
            background: #25d366;
            border-color: #25d366;
            color: #032642;
        }

        .admin-layout {
            position: relative;
            min-height: calc(100vh - 90px);
        }

        .admin-sidebar {
            position: absolute;
            top: 0;
            left: 0;
            z-index: 1100;
            width: 68px;
            box-sizing: border-box;
            height: 100%;
            min-height: calc(100vh - 90px);
            padding: 14px;
            overflow: hidden;
            background: #032642;
            box-shadow: 0 16px 32px rgba(3, 38, 66, 0.16);
            transition: width 0.2s ease;
        }

        .admin-sidebar:not(.collapsed),
        .admin-sidebar.collapsed:hover {
            width: 240px;
        }

        .admin-sidebar-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 38px;
            margin-bottom: 12px;
            border: 0;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            cursor: pointer;
        }

        .admin-sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .admin-sidebar-submenu {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-left: 12px;
            padding-left: 8px;
            border-left: 1px solid rgba(255, 255, 255, 0.25);
        }

        .admin-sidebar-submenu[hidden] {
            display: none;
        }

        .admin-sidebar-submenu .admin-sidebar-link {
            padding: 10px 8px;
            font-size: 0.92rem;
        }

        .admin-module-actions {
            margin-bottom: 12px;
        }

        .admin-module-back {
            border: 0;
            font: inherit;
            cursor: pointer;
        }

        .admin-sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            padding: 12px;
            border: 0;
            border-radius: 10px;
            background: transparent;
            color: #ffffff;
            font-size: 1rem;
            text-align: left;
            text-decoration: none;
            cursor: pointer;
        }

        .admin-sidebar-link i {
            flex: 0 0 24px;
            width: 24px;
            color: #ffffff;
            font-size: 1.2rem;
            text-align: center;
        }

        .admin-sidebar-link:hover,
        .admin-sidebar-link.active {
            background: #25d366;
            color: #032642;
        }

        .admin-sidebar-link:hover i,
        .admin-sidebar-link.active i {
            color: #032642;
        }

        .admin-sidebar.collapsed .admin-sidebar-link span {
            display: none;
        }

        .admin-sidebar.collapsed:hover .admin-sidebar-link span {
            display: inline;
        }

        .admin-sidebar.collapsed .admin-sidebar-link {
            justify-content: center;
            padding-right: 8px;
            padding-left: 8px;
        }

        .admin-sidebar.collapsed:hover .admin-sidebar-link {
            justify-content: flex-start;
            padding-right: 12px;
            padding-left: 12px;
        }

        .admin-main {
            min-width: 0;
            margin-left: 90px;
            transition: margin-left 0.2s ease;
        }

        .admin-layout.sidebar-open .admin-main {
            margin-left: 262px;
        }

        .admin-dashboard .grid-container {
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
        }

        .admin-dashboard .grid-containeropstable {
            width: 100%;
            max-width: 100%;
            overflow: hidden;
        }

        .admin-dashboard .left-text {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            width: 100%;
        }

        .admin-dashboard #adminvisits .grid-item-content,
        .admin-dashboard #Suscriptions .grid-item-content1,
        .admin-dashboard #opstotalsuscriptions .grid-item-content1,
        .admin-dashboard #opsactives .grid-item-content1 {
            min-width: 0;
            max-width: 100%;
            overflow-x: auto;
        }

        .admin-dashboard #adminvisits table,
        .admin-dashboard #Suscriptions table,
        .admin-dashboard #opstotalsuscriptions table,
        .admin-dashboard #opsactives table {
            min-width: 640px;
        }

        @media (max-width: 768px) {
            #admin-welcome {
                padding: 10px 12px;
            }

            #admin-welcome .container-fluid {
                justify-content: center !important;
            }

            #admin-welcome .navbar-brand {
                width: 100%;
                margin: 0;
                font-size: 16px;
                text-align: center;
                overflow-wrap: anywhere;
            }

            #admin-welcome .admin-language-switcher {
                flex-direction: row;
            }

            .admin-layout {
                min-height: 0;
            }

            .admin-sidebar,
            .admin-sidebar:not(.collapsed),
            .admin-sidebar.collapsed:hover {
                position: relative;
                width: 100%;
                height: auto;
                min-height: 56px;
                padding: 8px 12px;
                overflow: visible;
            }

            .admin-sidebar.collapsed .admin-sidebar-nav {
                display: none;
            }

            .admin-sidebar:not(.collapsed) .admin-sidebar-nav {
                display: flex;
                margin-top: 8px;
            }

            .admin-sidebar.collapsed .admin-sidebar-link span,
            .admin-sidebar.collapsed:hover .admin-sidebar-link span {
                display: inline;
            }

            .admin-sidebar.collapsed .admin-sidebar-link,
            .admin-sidebar.collapsed:hover .admin-sidebar-link {
                justify-content: flex-start;
                padding: 12px;
            }

            .admin-main,
            .admin-layout.sidebar-open .admin-main {
                width: 100%;
                margin-left: 0;
            }

            .admin-main > .container-fluid {
                padding: 12px;
            }

            .admin-dashboard .grid-container {
                grid-template-columns: minmax(0, 1fr);
                gap: 14px;
                padding: 8px 0;
            }

            .admin-dashboard .grid-item,
            .admin-dashboard .grid-item-content,
            .admin-dashboard .grid-item-content1 {
                min-width: 0;
                max-width: 100%;
                box-sizing: border-box;
            }

            .admin-dashboard .grid-item-content {
                padding: 16px;
            }

            .admin-dashboard .tabcontent {
                display: block;
                padding: 12px 0;
                border: 0;
            }

            .admin-dashboard .grid-item-title,
            .admin-dashboard .grid-item-body,
            .admin-dashboard .grid-item-body p {
                overflow-wrap: anywhere;
            }

            .admin-dashboard .mobile-user-card-table {
                display: block;
                width: 100%;
                min-width: 0 !important;
                max-width: 100%;
                overflow: visible;
                border: 0;
                white-space: normal;
            }

            .admin-dashboard .mobile-user-card-table thead {
                position: absolute;
                width: 1px;
                height: 1px;
                overflow: hidden;
                clip: rect(0, 0, 0, 0);
                white-space: nowrap;
            }

            .admin-dashboard .mobile-user-card-table tbody,
            .admin-dashboard .mobile-user-card-table tbody tr,
            .admin-dashboard .mobile-user-card-table tbody td {
                display: block;
                width: 100%;
            }

            .admin-dashboard .mobile-user-card-table tbody tr {
                display: block !important;
                margin-bottom: 12px;
                overflow: hidden;
                border: 1px solid #dee2e6;
                border-radius: 8px;
                background: #fff;
            }

            .admin-dashboard .mobile-user-card-table tbody tr[style*="display: none"] {
                display: none !important;
            }

            .admin-dashboard .mobile-user-card-table tbody td {
                padding: 10px 12px;
                border-bottom: 1px solid #eee;
                text-align: left !important;
                overflow-wrap: anywhere;
                word-break: break-word;
            }

            .admin-dashboard .mobile-user-card-table tbody td::before {
                display: block;
                margin-bottom: 4px;
                content: attr(data-label);
                color: #032642;
                font-weight: 700;
                line-height: 1.3;
            }

            .admin-dashboard .mobile-user-card-table tbody td:last-child {
                border-bottom: 0;
            }
        }
    </style>
    <script src="Popper/popper.min.js"></script>
    <script src="plugins/sweetalert/sweetalert.min.js"></script>
    <script src="plugins/alertifyjs/alertify.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/alertify.min.js"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/alertify.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/themes/default.min.css" />
</head>

<body id="bodyadminmodule" class="admin-dashboard" style="padding: 0%;">
    <div class="admin-layout" id="admin-layout">
        <aside class="admin-sidebar collapsed" id="admin-sidebar">
            <button type="button" class="admin-sidebar-toggle" aria-label="Menu" aria-expanded="false" onclick="toggleAdminSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <nav class="admin-sidebar-nav" aria-label="Administration menu">
                <button type="button" class="admin-sidebar-link active" data-admin-section="Ops" onclick="showAdminSection('Ops', this)">
                    <i class="fas fa-chart-line"></i><span data-admin-i18n="operations">Operaciones</span>
                </button>
                <button type="button" class="admin-sidebar-link" data-admin-section="Administration" onclick="showAdminSection('Administration', this)">
                    <i class="fas fa-user-gear"></i><span data-admin-i18n="administration">Administración</span>
                </button>
                <div class="admin-sidebar-submenu" id="admin-admin-submenu" hidden>
                    <button type="button" class="admin-sidebar-link admin-sidebar-module" data-admin-module="Suscriptions" onclick="showAdminModule('Suscriptions', this)">
                        <i class="fas fa-user-clock"></i><span data-admin-i18n="users_to_contact">Usuarios a contactar</span>
                    </button>
                    <button type="button" class="admin-sidebar-link admin-sidebar-module" data-admin-module="adminvisits" onclick="showAdminModule('adminvisits', this)">
                        <i class="fas fa-calendar-check"></i><span data-admin-i18n="user_visits">Visitas de Usuarios</span>
                    </button>
                    <a class="admin-sidebar-link" href="SubscriptionFinance.php">
                        <i class="fas fa-wallet"></i><span data-admin-i18n="financial_control">Control financiero</span>
                    </a>
                    <a class="admin-sidebar-link" href="SubscriptionPaymentReview.php">
                        <i class="fas fa-receipt"></i><span data-admin-i18n="review_subscription_payments">Revisar pagos reportados</span>
                    </a>
                </div>
                <a class="admin-sidebar-link" href="closetaskscon.php">
                    <i class="fas fa-right-from-bracket"></i><span data-admin-i18n="logout">Salir</span>
                </a>
            </nav>
        </aside>
        <main class="admin-main">
    <div class="container-fluid">
    
                <!-- Contenido de las pestañas -->
                <div id="Ops" class="tabcontent">
                    <div class="grid-container">
                        <div class="grid-item">
                            <div class="grid-item-content">
                                <div class="grid-item-header">
                                    <div class="grid-item-title">Listado de Suscripciones</div>
                                </div>
                                <div class="grid-item-body">
                                    <p class="p-title">Total Suscripciones De Pago:</p>
                                    <center><p class="p-content" style="font-size: 42px;"><?php echo $total_suscriptions; ?></p></center>
                                    <a class="btn-primary" onclick="openTab(event, 'opstotalsuscriptions')">Ver Detalles</a> 
                                </div>
                            </div>
                        </div>
                        <div class="grid-item">
                            <div class="grid-item-content">
                                <div class="grid-item-header">
                                    <div class="grid-item-title">Suscripciones De Pago:</div>
                                </div>
                                    <p class="p-title"><span class="left-text"> 1 Mes:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($monthsuscriptions < 8) ? 'green' : (($monthsuscriptions >= 9 && $monthsuscriptions <= 10) ? 'orange' : ($monthsuscriptions == 11 ? 'red' : '')); ?>"><?php echo $monthsuscriptions; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 2 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($twosuscriptions < 8) ? 'green' : (($twosuscriptions >= 9 && $twosuscriptions <= 10) ? 'orange' : ($twosuscriptions == 11 ? 'red' : '')); ?>"><?php echo $twosuscriptions; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 3 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($threesuscriptions < 8) ? 'green' : (($threesuscriptions >= 9 && $threesuscriptions <= 10) ? 'orange' : ($threesuscriptions == 11 ? 'red' : '')); ?>"><?php echo $threesuscriptions; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 4 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($foursuscriptions < 8) ? 'green' : (($foursuscriptions >= 9 && $foursuscriptions <= 10) ? 'orange' : ($foursuscriptions == 11 ? 'red' : '')); ?>"><?php echo $foursuscriptions; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 5 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($fivesuscriptions < 8) ? 'green' : (($fivesuscriptions >= 9 && $fivesuscriptions <= 10) ? 'orange' : ($fivesuscriptions == 11 ? 'red' : '')); ?>"><?php echo $fivesuscriptions; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 6 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($sixsuscriptions < 8) ? 'green' : (($sixsuscriptions >= 9 && $sixsuscriptions <= 10) ? 'orange' : ($sixsuscriptions == 11 ? 'red' : '')); ?>"><?php echo $sixsuscriptions; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 7 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($sevensuscriptions  < 8) ? 'g reen' : (($sevensuscriptions >= 9 && $sevensuscriptions <= 10) ? 'orange' : ($sevensuscriptions == 11 ? 'red' : '')); ?>"><?php echo $sevensuscriptions; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 8 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($eightsuscriptions < 8) ? 'green' : (($eightsuscriptions >= 9 && $eightsuscriptions <= 10) ? 'orange' : ($eightsuscriptions == 11 ? 'red' : '')); ?>"><?php echo $eightsuscriptions; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 9 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($ninesuscriptions < 8) ? 'green' : (($ninesuscriptions >= 9 && $ninesuscriptions <= 10) ? 'orange' : ($ninesuscriptions == 11 ? 'red' : '')); ?>"><?php echo $ninesuscriptions; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 10 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($tensuscriptions < 8) ? 'green' : (($tensuscriptions >= 9 && $tensuscriptions <= 10) ? 'orange' : ($tensuscriptions == 11 ? 'red' : '')); ?>"><?php echo $tensuscriptions; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 11 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($elevensuscriptions < 8) ? 'green' : (($elevensuscriptions >= 9 && $elevensuscriptions <= 10) ? 'orange' : ($elevensuscriptions == 11 ? 'red' : '')); ?>"><?php echo $elevensuscriptions; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 12 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($twelvesuscriptions < 8) ? 'green' : (($twelvesuscriptions >= 9 && $twelvesuscriptions <= 10) ? 'orange' : ($twelvesuscriptions == 11 ? 'red' : '')); ?>"><?php echo $twelvesuscriptions; ?></span></span></p>
                                    <!--<a href="#" class="btn-primary">Ver Detalles</a>-->
                            </div>
                        </div>
                        <div class="grid-item">
                            <div class="grid-item-content">
                                <div class="grid-item-header">
                                    <div class="grid-item-title">Listado de Suscripciones</div>
                                </div>
                                <div class="grid-item-body">
                                    <p class="p-title">Total Suscripciones No Pagadas Por Vencer (12 meses):</p>
                                    <center><p class="p-content" style="font-size: 42px;"><?php echo $active_users; ?></p></center>
                                    <a class="btn-primary" onclick="openTab(event, 'opsactives')">Ver Detalles</a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="grid-item">
                            <div class="grid-item-content">
                                <div class="grid-item-header">
                                    <div class="grid-item-title">Suscripciones No Pago:</div>
                                </div>
                                    <p class="p-title"><span class="left-text"> 1 Mes:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($monthsuscriptionsnopayed < 8) ? 'green' : (($monthsuscriptionsnopayed >= 9 && $monthsuscriptionsnopayed <= 10) ? 'orange' : ($monthsuscriptionsnopayed == 11 ? 'red' : '')); ?>"><?php echo $monthsuscriptionsnopayed; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 2 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($twosuscriptionsnopayed < 8) ? 'green' : (($twosuscriptionsnopayed >= 9 && $twosuscriptionsnopayed <= 10) ? 'orange' : ($twosuscriptionsnopayed == 11 ? 'red' : '')); ?>"><?php echo $twosuscriptionsnopayed; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 3 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($threesuscriptionsnopayed < 8) ? 'green' : (($threesuscriptionsnopayed >= 9 && $threesuscriptionsnopayed <= 10) ? 'orange' : ($threesuscriptionsnopayed == 11 ? 'red' : '')); ?>"><?php echo $threesuscriptionsnopayed; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 4 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($foursuscriptionsnopayed < 8) ? 'green' : (($foursuscriptionsnopayed >= 9 && $foursuscriptionsnopayed <= 10) ? 'orange' : ($foursuscriptionsnopayed == 11 ? 'red' : '')); ?>"><?php echo $foursuscriptionsnopayed; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 5 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($fivesuscriptionsnopayed < 8) ? 'green' : (($fivesuscriptionsnopayed >= 9 && $fivesuscriptionsnopayed <= 10) ? 'orange' : ($fivesuscriptionsnopayed == 11 ? 'red' : '')); ?>"><?php echo $fivesuscriptionsnopayed; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 6 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($sixsuscriptionsnopayed < 8) ? 'green' : (($sixsuscriptionsnopayed >= 9 && $sixsuscriptionsnopayed <= 10) ? 'orange' : ($sixsuscriptionsnopayed == 11 ? 'red' : '')); ?>"><?php echo $sixsuscriptionsnopayed; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 7 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($sevensuscriptionsnopayed  < 8) ? 'g reen' : (($sevensuscriptionsnopayed >= 9 && $sevensuscriptionsnopayed <= 10) ? 'orange' : ($sevensuscriptionsnopayed == 11 ? 'red' : '')); ?>"><?php echo $sevensuscriptionsnopayed; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 8 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($eightsuscriptionsnopayed < 8) ? 'green' : (($eightsuscriptionsnopayed >= 9 && $eightsuscriptionsnopayed <= 10) ? 'orange' : ($eightsuscriptionsnopayed == 11 ? 'red' : '')); ?>"><?php echo $eightsuscriptionsnopayed; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 9 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($ninesuscriptionsnopayed < 8) ? 'green' : (($ninesuscriptionsnopayed >= 9 && $ninesuscriptionsnopayed <= 10) ? 'orange' : ($ninesuscriptionsnopayed == 11 ? 'red' : '')); ?>"><?php echo $ninesuscriptionsnopayed; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 10 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($tensuscriptionsnopayed < 8) ? 'green' : (($tensuscriptionsnopayed >= 9 && $tensuscriptionsnopayed <= 10) ? 'orange' : ($tensuscriptionsnopayed == 11 ? 'red' : '')); ?>"><?php echo $tensuscriptionsnopayed; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 11 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($elevensuscriptionsnopayed < 8) ? 'green' : (($elevensuscriptionsnopayed >= 9 && $elevensuscriptionsnopayed <= 10) ? 'orange' : ($elevensuscriptionsnopayed == 11 ? 'red' : '')); ?>"><?php echo $elevensuscriptionsnopayed; ?></span></span></p>
                                    <p class="p-title"><span class="left-text"> 12 Meses:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="<?php echo ($twelvesuscriptionsnopayed < 8) ? 'green' : (($twelvesuscriptionsnopayed >= 9 && $twelvesuscriptionsnopayed <= 10) ? 'orange' : ($twelvesuscriptionsnopayed == 11 ? 'red' : '')); ?>"><?php echo $twelvesuscriptionsnopayed; ?></span></span></p>
                                    <!--<a href="#" class="btn-primary">Ver Detalles</a>-->
                            </div>
                        </div>
                    </div>
                </div>
            

            <div id="Administration" class="tabcontent">
                    <label class="col-form-label"></label>
                    <div class="grid-container">
                        <div class="grid-item">
                                <div class="grid-item-content">
                                    <div class="grid-item-header">
                                        <div class="grid-item-title">Usuarios a contactar</div>
                                    </div>
                                    <div class="grid-item-body">
                                        <p class="p-title">Usuarios inactivos para seguimiento</p>
                                        <a class="btn-primary" onclick="showAdminModule('Suscriptions')">Abrir usuarios a contactar</a>
                                    </div>
                                </div>
                        </div>
                        <!--<div class="grid-item">
                                   <div class="grid-item-content">
                                       <div class="grid-item-header">
                                           <div class="grid-item-title">Suscripciones</div>
                                       </div>
                                       <div class="grid-item-body">
                                           <p class="p-title">Renovaciones</p>
                                           <p class="p-content">Rehabilitar accesos</p>
                                           <a class="btn-primary" onclick="openTab(event, 'SuscriptionsRenewals')">Listado de Usuarios</a>
                                       </div>
                                   </div>
                        </div>-->

                        <div class="grid-item">
                                    <div class="grid-item-content">
                                        <div class="grid-item-header">
                                            <div class="grid-item-title">Visitas de Usuarios</div>
                                        </div>
                                        <div class="grid-item-body">
                                            <p class="p-title">Registro de visitas por fecha</p>
                                            <a class="btn-primary" onclick="showAdminModule('adminvisits')">Abrir visitas de usuarios</a>
                                        </div>
                                    </div>
                        </div>
                        <div class="grid-item">
                                    <div class="grid-item-content">
                                        <div class="grid-item-header">
                                            <div class="grid-item-title">Control financiero</div>
                                        </div>
                                        <div class="grid-item-body">
                                            <p class="p-title">Vendedores, pagos de suscripción y repartos</p>
                                            <a class="btn-primary" href="SubscriptionFinance.php">Abrir control financiero</a>
                                            <a class="btn-primary" href="SubscriptionPaymentReview.php" data-admin-i18n="review_subscription_payments">Revisar pagos reportados</a>
                                        </div>
                                    </div>
                        </div>
                    </div>
            </div>

            <div id="adminvisits" class="tabcontent">
                <div class="admin-module-actions">
                    <button type="button" class="btn-primary admin-module-back" onclick="returnToAdminDashboard()">
                        <i class="fas fa-arrow-left"></i> <span data-admin-i18n="back_to_administration">Volver a administración</span>
                    </button>
                </div>
                <div class="grid-containeropstable">
                    <div class="grid-item1">
                        <div class="grid-item-content">
                            <div class="grid-item-header">
                                <div class="grid-item-title">Visitas por fecha | Administración</div>
                                <br>
                                <center style="width: 90%;"><?php include("searchvisits.php") ?></center> <!-- Incluir el buscador -->
                            </div>
                                <!-- Aquí va la tabla que listará los resultados -->
                                <table id="inactiveUsersTable" border="1" cellpadding="5" cellspacing="0" class="user-table mobile-user-card-table">
                                    <thead>
                                        <tr>
                                            <th>Nombre</th>
                                            <th>Apellido</th>
                                            <th>Usuario</th>
                                            <th>Último Ingreso a la Plataforma </th>
                                            <th>Cantidad Links Guardados </th>
                                            <th>Tipo de Suscripción</th>
                                            <th>Modificar</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Ejecutar la consulta
                                        $sql = "SELECT id, name, lastname, username, lastlogindate, suscriptionkind, linksquantity FROM videotips_app_access_list order by lastlogindate desc";
                                        $result = $conn->query($sql);

                                        // Mostrar los resultados en la tabla
                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                echo "<tr>";
                                                $username = htmlspecialchars((string) $row['username'], ENT_QUOTES, 'UTF-8');
                                                echo "<td data-admin-mobile-label='Nombre'>" . htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8') . "</td>";
                                                echo "<td data-admin-mobile-label='Apellido'>" . htmlspecialchars((string) $row['lastname'], ENT_QUOTES, 'UTF-8') . "</td>";
                                                echo "<td data-admin-mobile-label='Usuario'><a href='mailto:" . $username . "'>" . $username . "</a></td>";
                                                echo "<td data-admin-mobile-label='Último Ingreso a la Plataforma'>" . htmlspecialchars((string) $row['lastlogindate'], ENT_QUOTES, 'UTF-8') . "</td>";
                                                echo "<td data-admin-mobile-label='Cantidad Links Guardados'>" . (int) $row['linksquantity'] . "</td>";
                                                echo "<td data-admin-mobile-label='Tipo de Suscripción'>" . htmlspecialchars((string) $row['suscriptionkind'], ENT_QUOTES, 'UTF-8') . "</td>";
                                                echo '<td data-admin-mobile-label="Modificar"><a href="editnodepagotrial.php?id=' . (int) $row['id'] . '" class="btn btn-secondary"><i class="fas fa-marker"></i><span class="visually-hidden">Modificar</span></a></td>';
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='7'>No se encontraron resultados</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            
                        </div>
                    </div>
                </div>
            </div>


            <div id="Suscriptions" class="tabcontent">
                    <div class="admin-module-actions">
                        <button type="button" class="btn-primary admin-module-back" onclick="returnToAdminDashboard()">
                            <i class="fas fa-arrow-left"></i> <span data-admin-i18n="back_to_administration">Volver a administración</span>
                        </button>
                    </div>
                    <!--<label class="col-form-label"></label>-->
                    <div class="grid-containeropstable">
                        <div class="grid-item1">
                                <div class="grid-item-content1">
                                    <div class="grid-item-header">
                                                <div class="grid-item-title">Usuarios Inactivos | Administración</div>
                                                <br>
                                                <center style="width: 90%;"><?php include("searchvisits.php") ?></center> <!-- Incluir el buscador -->
                                    </div> 
                                        <table id="inactiveUsersTable" border="1" cellpadding="5" cellspacing="0" class="user-table expired-trial-users-table mobile-user-card-table">
                                                <thead>
                                                    <tr>
                                                        <th>Nombre</th>
                                                        <th>Apellido</th>
                                                        <th>Usuario</th>
                                                        <th>Usuario Activo</th>
                                                        <th>Suscripción Activa</th>
                                                        <th>Tipo de Suscripción</th>
                                                        <th>Modificar</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    // Consulta SQL
                                                    $sql = "SELECT id, name, lastname, username, active, suscriptionactive, suscriptionkind FROM videotips_app_access_list WHERE suscriptionkind = 'Vencida' AND suscriptionpayed = 0 AND suscriptionactive = 0 AND trialdaysleft >= 30 ORDER BY trialdaysleft ASC";
                                                    $result = $conn->query($sql);
                                                    // Mostrar los resultados en la tabla
                                                    if ($result->num_rows > 0) {
                                                        // Iterar a través de los resultados y mostrarlos en la tabla
                                                        while ($row = $result->fetch_assoc()) {
                                                            echo "<tr>";
                                                            $username = htmlspecialchars((string) $row['username'], ENT_QUOTES, 'UTF-8');
                                                            echo "<td data-admin-mobile-label='Nombre'>" . htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8') . "</td>";
                                                            echo "<td data-admin-mobile-label='Apellido'>" . htmlspecialchars((string) $row['lastname'], ENT_QUOTES, 'UTF-8') . "</td>";
                                                            echo "<td data-admin-mobile-label='Usuario'><a href='mailto:" . $username . "'>" . $username . "</a></td>";
                                                            echo "<td data-admin-mobile-label='Usuario Activo'>" . ($row['active'] ? 'Sí' : 'No') . "</td>";
                                                            echo "<td data-admin-mobile-label='Suscripción Activa'>" . ($row['suscriptionactive'] ? 'Sí' : 'No') . "</td>";
                                                            echo "<td data-admin-mobile-label='Tipo de Suscripción'>" . htmlspecialchars((string) $row['suscriptionkind'], ENT_QUOTES, 'UTF-8') . "</td>";
                                                            echo '<td data-admin-mobile-label="Modificar"><a href="edittrial.php?id=' . (int) $row['id'] . '" class="btn btn-secondary"><i class="fas fa-marker"></i><span class="visually-hidden">Modificar</span></a></td>';
                                                            echo "</tr>";
                                                            }   
                                                        } else {
                                                    echo "<tr><td colspan='7'>No hay usuarios con Trial vencido para contactar</td></tr>";
                                                    }
                                                ?>
                                                </tbody>
                                        </table>
                                </div>
                        </div>
                    </div>
            </div> 


            <div id="opstotalsuscriptions" class="tabcontent">
                <div class="grid-containeropstable">
                    <div class="grid-item1" >
                        <div class="grid-item-content1">
                            <div class="grid-item-header">
                                <div class="grid-item-title">Suscriptores De Pago | Operación</div>
                                <br>
                                <center style="width: 90%;"><?php include("searchvisits.php") ?></center> <!-- Incluir el buscador -->
                            </div>
                                <!-- Aquí va la tabla que listará los resultados -->
                                <table id="inactiveUsersTable" border="1" style="width: 100%; margin-top: 20px; border-collapse: collapse;">
                                    <thead>
                                        <tr>
                                            <th>Nombre</th>
                                            <th>Apellido</th>
                                            <th>Usuario</th>
                                            <th>Días de Suscripción Usados</th>
                                            <th>Modificar</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Ejecutar la consulta
                                        $sql = "SELECT id, name, lastname, username, suscriptiondaysleft, suscriptionkind FROM videotips_app_access_list WHERE suscriptionkind = 'De Pago' order by suscriptiondaysleft desc  ";
                                        $result = $conn->query($sql);

                                        // Mostrar los resultados en la tabla
                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                echo "<tr>";
                                                echo "<td>" . $row["name"] . "</td>";
                                                echo "<td>" . $row["lastname"] . "</td>";
                                                echo "<td><a href='mailto:" . $row["username"] . "'>" . $row["username"] . "</a></td>";
                                                echo "<td>" . $row["suscriptiondaysleft"] . "</td>";
                                                echo '<td><a href="editdepago.php?id=' . $row['id'] . '" class="btn btn-secondary"><i class="fas fa-marker"></i></a></td>';
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='5'>No se encontraron resultados</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            
                        </div>
                    </div>
                </div>
            </div>   
            

            <div id="opsactives" class="tabcontent">
                    <label class="col-form-label"></label>
                    <div class="grid-containeropstable">
                        <div class="grid-item1">
                                <div class="grid-item-content1">
                                    <div class="grid-item-header">
                                                <div class="grid-item-title">Suscripciones por Usuario | Operación</div>
                                                <br>
                                                <center style="width: 90%;"><?php include("searchvisits.php") ?></center> <!-- Incluir el buscador -->
                                    </div> 
                                        <table id="inactiveUsersTable" border="1" cellpadding="5" cellspacing="0" class="user-table">
                                                <thead>
                                                    <tr>
                                                        <th>Nombre</th>
                                                        <th>Apellido</th>
                                                        <th>Usuario</th>
                                                        <th>Fecha Registro</th>
                                                        <th>Ultimo Acceso</th>
                                                        <th>Días Corridos</th>
                                                        <th>Tipo de Suscripción</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    // Consulta SQL
                                                    /*$sql = "SELECT name, lastname, username, suscriptionkind FROM videotips_app_access_list WHERE active = 1 order by suscriptionkind asc";*/
                                                    $sql = "SELECT name, lastname, username, suscriptionkind, registrationdate, lastlogindate, trialdaysleft FROM videotips_app_access_list WHERE suscriptionkind <> 'De Pago' order by trialdaysleft desc";
                                                    $result = $conn->query($sql);
                                                    // Mostrar los resultados en la tabla
                                                    if ($result->num_rows > 0) {
                                                        // Iterar a través de los resultados y mostrarlos en la tabla
                                                        while ($row = $result->fetch_assoc()) {
                                                            echo "<tr>";
                                                            echo "<td>" . $row['name'] . "</td>";
                                                            echo "<td>" . $row['lastname'] . "</td>";
                                                            echo "<td><a href='mailto:" . $row["username"] . "'>" . $row["username"] . "</a></td>";
                                                            echo "<td>" . $row['registrationdate'] . "</td>";
                                                            echo "<td>" . $row['lastlogindate'] . "</td>";
                                                            echo "<td>" . $row['trialdaysleft'] . "</td>";
                                                            echo "<td>" . $row['suscriptionkind'] . "</td>";
                                                            echo "</tr>";
                                                            }   
                                                        } else {
                                                    echo "<tr><td colspan='1'>No hay usuarios activos</td></tr>";
                                                    }
                                                ?>
                                                </tbody>
                                        </table>
                                </div>
                        </div>
                    </div>
            </div>
    </div>
    <script>
        const adminTranslations = {
            en: {
                'Bienvenido': 'Welcome',
                'Administración de Operaciones': 'Operations Administration',
                'Operaciones': 'Operations',
                'Administración': 'Administration',
                'Salir': 'Log out',
                'Listado de Suscripciones': 'Subscription Summary',
                'Total Suscripciones De Pago:': 'Total Paid Subscriptions:',
                'Total Suscripciones No Pagadas Por Vencer (12 meses):': 'Unpaid Subscriptions Due (12 months):',
                'Ver Detalles': 'View Details',
                'Suscripciones De Pago:': 'Paid Subscriptions:',
                'Suscripciones No Pago:': 'Unpaid Subscriptions:',
                'Suscripciones': 'Subscriptions',
                'Usuarios a contactar': 'Users to contact',
                'Usuarios inactivos para seguimiento': 'Inactive users to follow up',
                'Abrir usuarios a contactar': 'Open users to contact',
                'Inactivos': 'Inactive',
                'Control financiero': 'Financial control',
                'Vendedores, pagos de suscripción y repartos': 'Sellers, subscription payments and allocations',
                'Abrir control financiero': 'Open financial control',
                'Revisar pagos reportados': 'Review reported payments',
                'Visitas de Usuarios': 'User Visits',
                'Registro de visitas por fecha': 'Visit records by date',
                'Abrir visitas de usuarios': 'Open user visits',
                'Volver a administración': 'Back to administration',
                'Visitas:': 'Visits:',
                'Por fecha': 'By date',
                'Listado de Usuarios': 'User List',
                'Visitas por fecha | Administración': 'Visits by Date | Administration',
                'Usuarios Inactivos | Administración': 'Inactive Users | Administration',
                'Suscriptores De Pago | Operación': 'Paid Subscribers | Operations',
                'Suscripciones por Usuario | Operación': 'Subscriptions by User | Operations',
                'Nombre': 'First Name',
                'Apellido': 'Last Name',
                'Usuario': 'User',
                'Usuario Activo': 'User Active',
                'Suscripción Activa': 'Subscription Active',
                'Tipo de Suscripción': 'Subscription Type',
                'Modificar': 'Edit',
                'Último Ingreso a la Plataforma': 'Last Platform Login',
                'Cantidad Links Guardados': 'Saved Links',
                'Días de Suscripción Usados': 'Subscription Days Used',
                'Fecha Registro': 'Registration Date',
                'Ultimo Acceso': 'Last Access',
                'Días Corridos': 'Elapsed Days',
                'No se encontraron resultados': 'No results found',
                'No hay usuarios activos': 'There are no active users',
                'No hay usuarios con Trial vencido para contactar': 'There are no users with an expired trial to contact',
                'Sí': 'Yes',
                'No': 'No',
                'Trial': 'Trial',
                'De Pago': 'Paid',
                'Vencida': 'Expired',
                'Suspendida': 'Suspended',
                'Owner': 'Owner',
                'Partner': 'Partner',
                'Buscar...': 'Search...',
                '1 Mes:': '1 Month:',
                '2 Meses:': '2 Months:',
                '3 Meses:': '3 Months:',
                '4 Meses:': '4 Months:',
                '5 Meses:': '5 Months:',
                '6 Meses:': '6 Months:',
                '7 Meses:': '7 Months:',
                '8 Meses:': '8 Months:',
                '9 Meses:': '9 Months:',
                '10 Meses:': '10 Months:',
                '11 Meses:': '11 Months:',
                '12 Meses:': '12 Months:'
            },
            pt: {
                'Bienvenido': 'Bem-vindo',
                'Administración de Operaciones': 'Administração de Operações',
                'Operaciones': 'Operações',
                'Administración': 'Administração',
                'Salir': 'Sair',
                'Listado de Suscripciones': 'Resumo de Assinaturas',
                'Total Suscripciones De Pago:': 'Total de Assinaturas Pagas:',
                'Total Suscripciones No Pagadas Por Vencer (12 meses):': 'Assinaturas Não Pagas a Vencer (12 meses):',
                'Ver Detalles': 'Ver detalhes',
                'Suscripciones De Pago:': 'Assinaturas Pagas:',
                'Suscripciones No Pago:': 'Assinaturas Não Pagas:',
                'Suscripciones': 'Assinaturas',
                'Usuarios a contactar': 'Usuários para contatar',
                'Usuarios inactivos para seguimiento': 'Usuários inativos para acompanhamento',
                'Abrir usuarios a contactar': 'Abrir usuários para contatar',
                'Inactivos': 'Inativos',
                'Control financiero': 'Controle financeiro',
                'Vendedores, pagos de suscripción y repartos': 'Vendedores, pagamentos de assinatura e distribuições',
                'Abrir control financiero': 'Abrir controle financeiro',
                'Revisar pagos reportados': 'Revisar pagamentos reportados',
                'Visitas de Usuarios': 'Visitas de Usuários',
                'Registro de visitas por fecha': 'Registro de visitas por data',
                'Abrir visitas de usuarios': 'Abrir visitas de usuários',
                'Volver a administración': 'Voltar à administração',
                'Visitas:': 'Visitas:',
                'Por fecha': 'Por data',
                'Listado de Usuarios': 'Lista de Usuários',
                'Visitas por fecha | Administración': 'Visitas por data | Administração',
                'Usuarios Inactivos | Administración': 'Usuários Inativos | Administração',
                'Suscriptores De Pago | Operación': 'Assinantes Pagos | Operações',
                'Suscripciones por Usuario | Operación': 'Assinaturas por Usuário | Operações',
                'Nombre': 'Nome',
                'Apellido': 'Sobrenome',
                'Usuario': 'Usuário',
                'Usuario Activo': 'Usuário Ativo',
                'Suscripción Activa': 'Assinatura Ativa',
                'Tipo de Suscripción': 'Tipo de Assinatura',
                'Modificar': 'Editar',
                'Último Ingreso a la Plataforma': 'Último acesso à plataforma',
                'Cantidad Links Guardados': 'Links salvos',
                'Días de Suscripción Usados': 'Dias de assinatura utilizados',
                'Fecha Registro': 'Data de cadastro',
                'Ultimo Acceso': 'Último acesso',
                'Días Corridos': 'Dias decorridos',
                'No se encontraron resultados': 'Nenhum resultado encontrado',
                'No hay usuarios activos': 'Não há usuários ativos',
                'No hay usuarios con Trial vencido para contactar': 'Não há usuários com o período de teste expirado para contatar',
                'Sí': 'Sim',
                'No': 'Não',
                'Trial': 'Teste',
                'De Pago': 'Pago',
                'Vencida': 'Expirada',
                'Suspendida': 'Suspensa',
                'Owner': 'Proprietário',
                'Partner': 'Parceiro',
                'Buscar...': 'Buscar...',
                '1 Mes:': '1 mês:',
                '2 Meses:': '2 meses:',
                '3 Meses:': '3 meses:',
                '4 Meses:': '4 meses:',
                '5 Meses:': '5 meses:',
                '6 Meses:': '6 meses:',
                '7 Meses:': '7 meses:',
                '8 Meses:': '8 meses:',
                '9 Meses:': '9 meses:',
                '10 Meses:': '10 meses:',
                '11 Meses:': '11 meses:',
                '12 Meses:': '12 meses:'
            }
        };

        const originalAdminText = new WeakMap();

        function updateAdminLanguage(language) {
            const translations = adminTranslations[language] || {};
            document.documentElement.lang = language;

            document.querySelectorAll('[data-admin-i18n]').forEach(element => {
                const source = element.dataset.adminSource || element.textContent.trim();
                element.dataset.adminSource = source;
                element.textContent = translations[source] || source;
            });

            document.querySelectorAll('[data-admin-mobile-label]').forEach(element => {
                const source = element.dataset.adminMobileLabel;
                element.dataset.label = translations[source] || source;
            });

            const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
            let textNode;
            while ((textNode = walker.nextNode())) {
                const parent = textNode.parentElement;
                if (!parent || parent.closest('[data-admin-i18n], .username-style, script, style')) {
                    continue;
                }

                if (!originalAdminText.has(textNode)) {
                    originalAdminText.set(textNode, textNode.nodeValue);
                }
                const original = originalAdminText.get(textNode);
                const source = original.trim().replace(/\s+/g, ' ');
                if (!source) {
                    continue;
                }

                if (parent.closest('.left-text') && /^\d+ Mes(?:es)?:$/.test(source)) {
                    textNode.nodeValue = `${original.match(/^\s*/)[0]}${translations[source] || source} `;
                    continue;
                }

                if (translations[source]) {
                    const leading = original.match(/^\s*/)[0];
                    const trailing = original.match(/\s*$/)[0];
                    textNode.nodeValue = `${leading}${translations[source]}${trailing}`;
                } else {
                    textNode.nodeValue = original;
                }
            }

            document.querySelectorAll('.searchInput').forEach(input => {
                const source = input.dataset.adminPlaceholder || input.placeholder;
                input.dataset.adminPlaceholder = source;
                input.placeholder = translations[source] || source;
            });
            document.querySelectorAll('.admin-language-button').forEach(button => {
                button.classList.toggle('active', button.dataset.adminLang === language);
                button.setAttribute('aria-pressed', String(button.dataset.adminLang === language));
            });
        }

        function setAdminLanguage(language) {
            if (!adminTranslations[language] && language !== 'es') {
                return;
            }
            localStorage.setItem('smartshelfLang', language);
            localStorage.setItem('moduleLang', language);
            updateAdminLanguage(language);
            window.dispatchEvent(new Event('languageChanged'));
        }

        function toggleAdminSidebar() {
            const sidebar = document.getElementById('admin-sidebar');
            const layout = document.getElementById('admin-layout');
            const expanded = sidebar.classList.toggle('collapsed') === false;
            layout.classList.toggle('sidebar-open', expanded);
            sidebar.querySelector('.admin-sidebar-toggle').setAttribute('aria-expanded', String(expanded));
        }

        function showAdminSection(section, button) {
            openTab(null, section);
            document.querySelectorAll('.admin-sidebar-link[data-admin-section]').forEach(link => {
                link.classList.toggle('active', link === button);
            });
            document.getElementById('admin-admin-submenu').hidden = section !== 'Administration';
            document.querySelectorAll('.admin-sidebar-module').forEach(link => link.classList.remove('active'));
            if (window.matchMedia('(max-width: 768px)').matches) {
                const sidebar = document.getElementById('admin-sidebar');
                sidebar.classList.add('collapsed');
                sidebar.querySelector('.admin-sidebar-toggle').setAttribute('aria-expanded', 'false');
            }
        }

        function showAdminModule(section, button) {
            openTab(null, section);
            document.querySelectorAll('.admin-sidebar-link[data-admin-section]').forEach(link => {
                link.classList.toggle('active', link.dataset.adminSection === 'Administration');
            });
            document.getElementById('admin-admin-submenu').hidden = false;
            document.querySelectorAll('.admin-sidebar-module').forEach(link => {
                link.classList.toggle('active', link === (button || document.querySelector(`[data-admin-module="${section}"]`)));
            });
            if (window.matchMedia('(max-width: 768px)').matches) {
                const sidebar = document.getElementById('admin-sidebar');
                sidebar.classList.add('collapsed');
                sidebar.querySelector('.admin-sidebar-toggle').setAttribute('aria-expanded', 'false');
            }
        }

        function returnToAdminDashboard() {
            const administrationButton = document.querySelector('.admin-sidebar-link[data-admin-section="Administration"]');
            showAdminSection('Administration', administrationButton);
        }

        function openTab(evt, tabName) {
            const tabcontent = document.getElementsByClassName("tabcontent");
            for (let i = 0; i < tabcontent.length; i++) {
                tabcontent[i].style.display = "none";
            }
            document.getElementById(tabName).style.display = "block";
            if (tabName === 'Ops' || tabName === 'Administration') {
                document.querySelectorAll('.admin-sidebar-link[data-admin-section]').forEach(link => {
                    link.classList.toggle('active', link.dataset.adminSection === tabName);
                });
            }
        }

        document.querySelectorAll('.admin-language-button').forEach(button => {
            button.addEventListener('click', () => setAdminLanguage(button.dataset.adminLang));
        });
        const savedAdminLanguage = localStorage.getItem('smartshelfLang') || localStorage.getItem('moduleLang') || 'es';
        setAdminLanguage(['es', 'en', 'pt'].includes(savedAdminLanguage) ? savedAdminLanguage : 'es');
        if (new URLSearchParams(window.location.search).get('section') === 'Administration') {
            returnToAdminDashboard();
        } else {
            openTab(null, 'Ops');
        }
    </script>
        </main>
    </div>
</body>   
</html>