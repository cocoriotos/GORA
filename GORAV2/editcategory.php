<?php 
include "sessions.php";
include "sessionvalidation.php";
$id = $_GET['id'];
$local_username=$_SESSION['email'];
$updatedcategory = $_SESSION['updatedcategory'];
$deletedcategory = $_SESSION['deletedcategory'];
$sessiontimeoutreached = $_SESSION['sessiontimeoutreached'];
$name = $_SESSION['name'];
include "headereditcategory.php";
include "db_connection1.php";
?>

<head>	
	<script src="head.js" defer></script>	  
	<link rel="stylesheet" href="style_sheet_ops.css"/>
	<script>
		const categoryEditTranslations = {
			es: {
				editTitle: "Editar Categoría",
				category: "Categoría",
				subcategory: "Subcategoría",
				categoryPlaceholder: "Categoría",
				subcategoryPlaceholder: "Subcategoría",
				update: "Actualizar",
				cancel: "Cancelar",
				tableTitle: "Información de Categoría a Modificar",
				sessionTimeoutTitle: "Mensaje",
				sessionTimeoutText: "La sesión ha estado inactiva por más de 15 minutos. Debes iniciar sesión nuevamente.",
				accept: "Aceptar"
			},
			en: {
				editTitle: "Edit Category",
				category: "Category",
				subcategory: "Subcategory",
				categoryPlaceholder: "Category",
				subcategoryPlaceholder: "Subcategory",
				update: "Update",
				cancel: "Cancel",
				tableTitle: "Category Information to Edit",
				sessionTimeoutTitle: "Message",
				sessionTimeoutText: "Your session has been inactive for more than 15 minutes. Please sign in again.",
				accept: "OK"
			},
			pt: {
				editTitle: "Editar Categoria",
				category: "Categoria",
				subcategory: "Subcategoria",
				categoryPlaceholder: "Categoria",
				subcategoryPlaceholder: "Subcategoria",
				update: "Atualizar",
				cancel: "Cancelar",
				tableTitle: "Informações da Categoria para Editar",
				sessionTimeoutTitle: "Mensagem",
				sessionTimeoutText: "Sua sessão está inativa há mais de 15 minutos. Faça login novamente.",
				accept: "OK"
			}
		};

		function getCategoryEditLanguage() {
			const language = localStorage.getItem("smartshelfLang") || localStorage.getItem("moduleLang") || "es";
			return categoryEditTranslations[language] ? language : "es";
		}

		function categoryEditText(key) {
			return categoryEditTranslations[getCategoryEditLanguage()][key];
		}

		function applyCategoryEditTranslations() {
			const language = getCategoryEditLanguage();
			const translations = categoryEditTranslations[language];
			document.querySelectorAll("[data-edit-i18n]").forEach(element => {
				element.textContent = translations[element.dataset.editI18n];
			});
			document.querySelectorAll("[data-edit-i18n-placeholder]").forEach(element => {
				element.placeholder = translations[element.dataset.editI18nPlaceholder];
			});
			document.querySelectorAll("[data-edit-i18n-value]").forEach(element => {
				element.value = translations[element.dataset.editI18nValue];
			});
			document.querySelectorAll("[data-edit-i18n-label]").forEach(element => {
				element.dataset.label = translations[element.dataset.editI18nLabel];
			});
			document.documentElement.lang = language;
		}

		document.addEventListener("DOMContentLoaded", applyCategoryEditTranslations);
		window.addEventListener("storage", event => {
			if (event.key === "smartshelfLang" || event.key === "moduleLang") {
				applyCategoryEditTranslations();
			}
		});
	</script>
	<style>
		#edit-category-actions {
			display: flex;
			justify-content: center;
			gap: 12px;
			width: 100%;
		}

		#edit-category-actions > * {
			flex: 0 1 200px;
			min-width: 180px;
			text-align: center;
		}

		#edit-category-actions a {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			text-decoration: none;
		}

		@media (max-width: 767.98px) {
			#edit-category-page {
				padding-right: 12px !important;
				padding-left: 12px !important;
			}

			#edit-category-page .card {
				padding: 16px 12px;
			}

			#edit-category-page .edit-category-title,
			#edit-category-page .edit-category-summary-title {
				font-size: 1.4rem !important;
			}

			#edit-category-fields .form-group {
				width: 100%;
				margin-bottom: 12px;
			}

			#edit-category-fields .form-control {
				width: 100%;
				box-sizing: border-box;
				font-size: 16px;
				text-align: left !important;
			}

			#edit-category-actions input {
				font-size: 16px;
			}

			#edit-category-actions {
				flex-direction: column;
				gap: 10px;
			}

			#edit-category-actions > * {
				flex: none;
				width: 100%;
				min-width: 0;
				min-height: 48px;
				box-sizing: border-box;
			}

			.edit-category-summary,
			.edit-category-summary tbody,
			.edit-category-summary tr,
			.edit-category-summary td {
				display: block;
				width: 100%;
			}

			.edit-category-summary {
				border: 0;
			}

			.edit-category-summary thead {
				position: absolute;
				width: 1px;
				height: 1px;
				overflow: hidden;
				clip: rect(0, 0, 0, 0);
				white-space: nowrap;
			}

			.edit-category-summary tr {
				margin-bottom: 12px;
				overflow: hidden;
				border: 1px solid #dee2e6;
				border-radius: 8px;
				background: #fff;
			}

			.edit-category-summary td {
				display: flex;
				flex-direction: column;
				align-items: stretch;
				gap: 4px;
				width: 100% !important;
				padding: 10px;
				border-bottom: 1px solid #eee;
				text-align: left !important;
				overflow-wrap: anywhere;
				word-break: break-word;
			}

			.edit-category-summary td::before {
				display: block;
				content: attr(data-label);
				color: #032642;
				font-weight: 700;
				line-height: 1.3;
			}

			.edit-category-summary td:last-child {
				border-bottom: 0;
			}
		}
	</style>
</head>
<body id="bodyadminmodule">
<div id="edit-category-page" class="container-fluid p-0">
	<div class="row justify-content-start">
		<div class="col-md-12">
			 <?php 
					/*$query = "select * from videotips_viodetipscategory1 where category = '$category' and username='$local_username'";*/
					$query = "select * from videotips_viodetipscategory where id ='$id'";
					$result_link = mysqli_query($conn,$query);
					$link = mysqli_fetch_array($result_link);
			 ?>
			<div class="card card-body">
				<form id="edit-category-form" action="updatecategory.php" method="POST">
					<center><label for="title" class="col-form-label edit-category-title" style="color: black; font-size: 28px;"><strong data-edit-i18n="editTitle">Editar Categoría</strong></label></center>
						<div id="edit-category-fields" class="row justify-content-center">
							<input type="hidden" name="id" value="<?php echo $link['id']; ?>">
							<!--<div class="form-group col-md-4">
								<label for="id" class="col-form-label" style="color: black;"><strong>Id</strong></label><br>	
								<input id="videolink" class="form-control" style="text-align: center;" type="text" name="id" class="form-control" placeholder="ID" autofocus value ="<?php echo $link['id'];?>"readonly></input><br>
							</div>-->
							<div class="form-group col-md-4">
								<label for="maincategory" class="col-form-label" style="color: black;"><strong data-edit-i18n="category">Categoría</strong></label><br>
								<input id="maincategory" class="form-control" style="text-align: center;" type="text" name="maincategory" placeholder="Categoría" data-edit-i18n-placeholder="categoryPlaceholder" required autofocus value ="<?php echo $link['maincategory'];?>"></input><br>
							</div>
							<div class="form-group col-md-4">
								<label for="category" class="col-form-label" style="color: black;"><strong data-edit-i18n="subcategory">Subcategoría</strong></label><br>
								<input id="category" class="form-control" style="text-align: center;" type="text" name="category" placeholder="Subcategoría" data-edit-i18n-placeholder="subcategoryPlaceholder" required autofocus value ="<?php echo $link['category'];?>"></input><br>
							</div>
							</div>
						<div id="edit-category-actions">
							<input id="save_link" type="submit" class="btn btn-success btn-block" name="update_category" value="Actualizar" data-edit-i18n-value="update">
							<a href="addcategory.php" class="btn btn-success btn-block" data-edit-i18n="cancel">Cancelar</a>
						</div>
				</form>
		    </div>
        </div>	
		
		<div class="col-md-12">
			<br>
			<div class="card card-body">
					<center><label for="maincategory" class="edit-category-summary-title" style="color: black; font-size: 28px;"><strong data-edit-i18n="tableTitle">Información de Categoría a Modificar</strong></label></center>
					<table id="autosearch" class="display edit-category-summary">
						<thead id="tableswhite">
							<tr>
								<!--<th style="width: 33.33%;">ID</th>-->
								<th style="width: 50%;" data-edit-i18n="category">Categoría</th>
								<th style="width: 50%;" data-edit-i18n="subcategory">Subcategoría</th>
							</tr>
						</thead>
						<tbody>
							<?php 
							/*$query1 = "select * from videotips_viodetipscategory1 where category = '$category' and username = '$local_username'";*/
							$query1 = "select * from videotips_viodetipscategory where id = '$id'";
							$result_link1 = mysqli_query($conn,$query1);
							while($link = mysqli_fetch_array($result_link1)) { ?>
							<tr>
								<!--<td style="width: 33.33%;"><?php /*echo $link['id'] */?></td>-->
								<td style="width: 50%;" data-edit-i18n-label="category"><?php echo $link['maincategory'] ?></td>
								<td style="width: 50%;" data-edit-i18n-label="subcategory"><?php echo $link['category'] ?></td>
							</tr>
							<?php }?>
							</tbody>
					</table>
			</div>	
		</div>
	</div>
</div>
<br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br>
</body>

<?php


if ($sessiontimeoutreached  == 1){
	
	
	echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
    echo "<script>
    document.addEventListener('DOMContentLoaded', function() {
      Swal.fire({
        title: categoryEditText('sessionTimeoutTitle'),
        text: categoryEditText('sessionTimeoutText'),
        icon: 'error',
        confirmButtonText: categoryEditText('accept'),
        customClass: {
          popup: 'custom-swal-popup',
          title: 'custom-swal-title',
          content: 'custom-swal-content',
          confirmButton: 'custom-swal-confirm-button'
        },
        timer: 1500, // 1500 milisegundos = 1.5 segundos
        timerProgressBar: true, // Muestra una barra de progreso
        didOpen: () => {
          Swal.showLoading(); // Muestra un indicador de carga
        },
        willClose: () => {
        }
      });
    });
 	 </script>";  
}
?>
<?php include ("footer.php")?>