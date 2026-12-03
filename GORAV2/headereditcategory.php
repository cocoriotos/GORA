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
<html lang="es">
<head>    
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="style_sheet_ops.css"/>
    <script src="tab-context.js?v=20261029-1" defer></script>
  <script src="session-timeout.js?v=20261029-3" data-session-generation="<?php echo htmlspecialchars((string) ($_SESSION['gora_session_generation'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" data-account-email="<?php echo htmlspecialchars((string) ($_SESSION['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
</head>
<header>
<nav class="navbar navbar-dark bg-dark d-flex justify-content-center" id="welcome">
<center><a id="welcome"  class="navbar-brand"><span class="username-style"><?php echo $name; ?></span><span data-i18n="header_welcome">, estás en tu Biblioteca de Contenidos Útiles</span></a></center>
</nav>
<?php include __DIR__ . "/social_links.php"; ?>

<!--<nav class="navbar navbar-dark bg-dark d-flex justify-content-between align-items-center">
     
      <div class="header-action-group">
          <a id="headerfonts" href="videolinkadminmodule.php" class="header-action-btn clear"><i class="fas fa-reply"></i> <span data-i18n="header_add_link">Adicionar Enlace</span></a>
          <a id="headerfonts" href="addcategory.php" class="header-action-btn categories"><i class="fas fa-folder-tree"></i> <span data-i18n="header_categories">Categorías</span></a>  
          <a id="headerfonts" href="closetaskscon.php" class="header-action-btn logout"><i class="fas fa-right-from-bracket"></i> <span data-i18n="header_logout">Salir</span></a>
      </div>
</nav>-->

  <!-- BOOTSTRAP -->	
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous"></link>
    <script src="https://kit.fontawesome.com/60f0db780e.js" crossorigin="anonymous"></script>
    <script>
      const headerTranslations = {
        es: { header_welcome: ', estás en tu Biblioteca de Contenidos Útiles', header_add_link: 'Adicionar Enlace', header_categories: 'Categorías', header_logout: 'Salir' },
        en: { header_welcome: ', you are in your Useful Content Library', header_add_link: 'Add Link', header_categories: 'Categories', header_logout: 'Logout' },
        pt: { header_welcome: ', você está na sua Biblioteca de Conteúdos Úteis', header_add_link: 'Adicionar Link', header_categories: 'Categorias', header_logout: 'Sair' }
      };
      function updateHeaderLang() {
        const savedLanguage = localStorage.getItem('smartshelfLang') || localStorage.getItem('moduleLang') || 'es';
        const lang = headerTranslations[savedLanguage] ? savedLanguage : 'es';
        const translations = headerTranslations[lang] || headerTranslations.es;
        document.querySelectorAll('[data-i18n]').forEach(el => {
          const key = el.getAttribute('data-i18n');
          if (translations[key] !== undefined) el.textContent = translations[key];
        });
        document.documentElement.lang = lang;
      }
      document.addEventListener('DOMContentLoaded', updateHeaderLang);
      window.addEventListener('storage', event => {
        if (event.key === 'smartshelfLang' || event.key === 'moduleLang') updateHeaderLang();
      });
    </script>
	</header>
    </html>