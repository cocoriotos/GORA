<?php
require_once __DIR__ . '/tab-session.php';
goraStartTabSession();
?>
<!DOCTYPE html>
<?php
include "sessions.php";
include "sessionvalidation.php";
$name = $_SESSION['name'];
?>
<html lang="us"> 
<head>    
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="style_sheet_ops.css"/>
    <script src="tab-context.js?v=20261029-1" defer></script>
    <script src="session-timeout.js?v=20261029-3" data-session-generation="<?php echo htmlspecialchars((string) ($_SESSION['gora_session_generation'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" data-account-email="<?php echo htmlspecialchars((string) ($_SESSION['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
</head>
<header>
    <nav class="navbar navbar-dark bg-dark d-flex justify-content-center" id="welcome">
    <center><a id="welcome" href="videolinkadminmodule.php" class="navbar-brand"><span class="username-style"><?php echo $name; ?></span>, éstas en tu Biblioteca de Contenidos Útiles</a></center>
    </nav>
    <?php include __DIR__ . "/social_links.php"; ?>

    <!--<nav class="navbar navbar-dark bg-dark d-flex justify-content-between align-items-center">      
          
                <div class="d-flex flex-wrap flex-grow-1">
                    <a id="headerfonts" href="addcategory.php" class="btn" style="background-color: #FFF9CC ; color: black; font-weight: bold; margin-right: 10px;"><i class="fas fa-reply"></i> Category</a>
                    <a id="headerfonts" href="videolinkadminmodule.php" class="btn" style="background-color: rgb(214, 243, 255); color: black; font-weight: bold; margin-right: 10px;"><i class="fa fa-link"></i> Adicionar Enlace</a>
                    <a id="headerfonts" href="closetaskscon.php" class="btn btn-danger" style="background-color: #9A97F5; color: black; font-weight: bold; margin-left: 10px; margin-right: 20px;"><i class="fas fa-sign-out-alt"></i> Salir</a>
              </div>
    </nav>-->
    
  <!-- BOOTSTRAP -->	
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous"></link>
    <script src="https://kit.fontawesome.com/60f0db780e.js" crossorigin="anonymous"></script>
</header>
</html>