<?php
session_start();
require_once 'lib/config.php'; // Conexión PDO en $conexion
require_once 'lib/socialnetwork-lib.php';

// ✅ Verificación de sesión
if (!isset($_SESSION['id']) || !isset($_SESSION['usuario']) || !isset($_SESSION['avatar'])) {
    header("Location: login.php");
    exit();
}

$mensaje = "";

// ✅ Procesamiento de publicación antes del HTML
if (isset($_POST['publicar'])) {
    $publicacion = trim($_POST['publicacion']);
    $usuario_id  = $_SESSION['id'];
    $imagen_id   = null;
    $album_id    = null;
/*     var_dump($publicacion, $usuario_id); // Debugging
    die(); */

    // Evitar publicaciones vacías
    if ($publicacion !== "") {
        // Verificar o crear álbum "Publicaciones"
        $stmtAlb = $conexion->prepare("SELECT id_alb FROM albumes WHERE usuario = :usuario AND nombre = 'Publicaciones'");
        $stmtAlb->bindParam(':usuario', $usuario_id, PDO::PARAM_INT);
        $stmtAlb->execute();
        $resAlb = $stmtAlb->fetch(PDO::FETCH_ASSOC);

        if ($resAlb) {
            $album_id = $resAlb['id_alb'];
        } else {
            $stmtCreateAlb = $conexion->prepare("INSERT INTO albumes (usuario, fecha, nombre) VALUES (:usuario, NOW(), 'Publicaciones')");
            $stmtCreateAlb->bindParam(':usuario', $usuario_id, PDO::PARAM_INT);
            $stmtCreateAlb->execute();
            $album_id = $conexion->lastInsertId();
        }

        // Subir imagen si existe
        if (!empty($_FILES['foto']['tmp_name'])) {
            $fileTmp = $_FILES['foto']['tmp_name'];
            $mime = mime_content_type($fileTmp);
            $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];

            if (isset($permitidos[$mime])) {
                $ext = $permitidos[$mime];
                $nombreArchivo = uniqid() . "." . $ext;
                $destino = "publicaciones/" . $nombreArchivo;

                if (move_uploaded_file($fileTmp, $destino)) {
                    $stmtFoto = $conexion->prepare("INSERT INTO fotos (usuario, fecha, ruta, album) VALUES (:usuario, NOW(), :ruta, :album)");
                    $stmtFoto->bindParam(':usuario', $usuario_id, PDO::PARAM_INT);
                    $stmtFoto->bindParam(':ruta', $nombreArchivo, PDO::PARAM_STR);
                    $stmtFoto->bindParam(':album', $album_id, PDO::PARAM_INT);
                    $stmtFoto->execute();
                    $imagen_id = $conexion->lastInsertId();
                }
            }
        }

        // Insertar publicación
        $stmtPub = $conexion->prepare("INSERT INTO publicaciones (usuario, fecha, contenido, imagen, album, comentarios) VALUES (:usuario, :fecha, :contenido, :imagen, :album, 1)");
        $fecha = date("Y-m-d H:i:s");
        $stmtPub->bindParam(':usuario', $usuario_id, PDO::PARAM_INT);
        $stmtPub->bindParam(':fecha', $fecha, PDO::PARAM_STR);
        $stmtPub->bindParam(':contenido', $publicacion, PDO::PARAM_STR);
        $stmtPub->bindParam(':imagen', $imagen_id, PDO::PARAM_INT);
        $stmtPub->bindParam(':album', $album_id, PDO::PARAM_INT);

        if ($stmtPub->execute()) {
            header("Location: index.php");
            exit();
        } else {
            $mensaje = "❌ Error al publicar.";
        }
    } else {
        $mensaje = "⚠️ La publicación no puede estar vacía.";
    }
}
?>
<!DOCTYPE html>
<html class="no-js">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>REDSOCIAL</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/ionicons/2.0.1/css/ionicons.min.css">
  <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="dist/css/skins/_all-skins.min.css">
  <link rel="stylesheet" type="text/css" href="css/component.css" />
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.min.js"></script>
  <script src="js/jquery.jscroll.js"></script>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

<?php echo Headerb(); ?>
<?php echo Side(); ?>

<div class="content-wrapper">
  <section class="content">
    <div class="row">
      <div class="col-md-8">
        <!-- Caja publicación -->
        <div class="box box-primary direct-chat direct-chat-warning">
          <div class="box-header with-border">
            <h3 class="box-title">¿Qué estás pensando?</h3>
            <button type="button" class="btn btn-box-tool" data-widget="collapse">
              <i class="fa fa-minus"></i>
            </button>
          </div>
          <div class="box-footer">

            <?php if ($mensaje): ?>
              <div class="alert alert-warning"><?= $mensaje ?></div>
            <?php endif; ?>

            <form action="" method="POST" enctype="multipart/form-data" id="form-publicar">
              <div class="input-group">
              <textarea name="publicacion" placeholder="¿Qué estás pensando?"
                  class="form-control" rows="3" required></textarea>
              <br>
              <input type="file" name="foto" id="file-1"
                 class="inputfile inputfile-1"
                 accept="image/jpeg,image/png,image/gif"/>
              <label for="file-1">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="17" viewBox="0 0 20 17">
                <path d="M10 0l-5.2 4.9h3.3v5.1h3.8v-5.1h3.3l-5.2-4.9z"/>
                </svg> 
                <span>Sube una foto</span>
              </label>
              <br>
              <button type="button" name="publicar" class="btn btn-primary btn-flat" id="publicar-btn">Publicar</button>
              </div>
            </form>
          </div>
        </div>
        <!-- Scroll publicaciones -->
        <div class="scroll">
          <?php require_once 'publicaciones.php'; ?>
        </div>
        <script>
        $(document).ready(function() {
          $('.scroll').jscroll({
            loadingHtml: '<img src="images/invisible.png" alt="Loading" />'
          });
        });
        </script>
      </div>

      <!-- Columna derecha -->
      <div class="col-md-4">
        <!-- Solicitudes de amistad -->
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title">Solicitudes de amistad</h3>
          </div>
          <div class="box-body">
            <ul class="products-list product-list-in-box">
              <?php
              $stmtAmigos = $conexion->prepare("SELECT * FROM amigos WHERE para = :usuario_id AND estado = 0 ORDER BY id_ami DESC LIMIT 4");
              $stmtAmigos->bindParam(':usuario_id', $_SESSION['id'], PDO::PARAM_INT);
              $stmtAmigos->execute();
              $resAmigos = $stmtAmigos->fetchAll(PDO::FETCH_ASSOC);

              foreach ($resAmigos as $am) {
                  $stmtUse = $conexion->prepare("SELECT * FROM usuarios WHERE id_use = :id_use");
                  $stmtUse->bindParam(':id_use', $am['de'], PDO::PARAM_INT);
                  $stmtUse->execute();
                  $us = $stmtUse->fetch(PDO::FETCH_ASSOC);
              ?>
              <li class="item">
                <div class="product-img">
                  <img src="avatars/<?php echo htmlspecialchars($us['avatar']); ?>" alt="Avatar">
                </div>
                <div class="product-info">
                  <?php echo htmlspecialchars($us['usuario']); ?>
                  <a href="solicitud.php?action=aceptar&id=<?php echo (int)$am['id_ami']; ?>">
                    <span class="label label-success pull-right">Aceptar</span>
                  </a><br>
                  <a href="solicitud.php?action=rechazar&id=<?php echo (int)$am['id_ami']; ?>">
                    <span class="label label-danger pull-right">Rechazar</span>
                  </a>
                  <span class="product-description">
                    <?php echo htmlspecialchars($us['sexo']); ?>
                  </span>
                </div>
              </li>
              <?php } ?>
            </ul>
          </div>
        </div>
      </div>

      <!-- Últimos registrados -->
      <div class="col-md-4">
        <div class="box box-danger">
          <div class="box-header with-border">
            <h3 class="box-title">Últimos registrados</h3>
          </div>
          <div class="box-body no-padding">
            <ul class="users-list clearfix">
              <?php
              $stmtReg = $conexion->prepare("SELECT id_use, avatar, usuario, fecha_reg FROM usuarios ORDER BY id_use DESC LIMIT 8");
              $stmtReg->execute();
              $resReg = $stmtReg->fetchAll(PDO::FETCH_ASSOC);
              foreach ($resReg as $reg) {
              ?>
                <li>
                  <img src="avatars/<?php echo htmlspecialchars($reg['avatar']); ?>" alt="User Image" width="100" height="200">
                  <a class="users-list-name" href="perfil.php?id=<?php echo (int)$reg['id_use']; ?>"><?php echo htmlspecialchars($reg['usuario']); ?></a>
                  <span class="users-list-date"><?php echo htmlspecialchars($reg['fecha_reg']); ?></span>
                </li>
              <?php } ?>
            </ul>
          </div>
        </div>
      </div>

    </div>
  </section>
</div>

<div class="control-sidebar-bg"></div>
</div>

<script src="bootstrap/js/bootstrap.min.js"></script>
<script src="plugins/fastclick/fastclick.js"></script>
<script src="dist/js/app.min.js"></script>
<script src="plugins/sparkline/jquery.sparkline.min.js"></script>
<script src="plugins/slimScroll/jquery.slimscroll.min.js"></script>
<script src="js/custom-file-input.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
              document.getElementById('publicar-btn').addEventListener('click', function(event) {
              Swal.fire({
                title: '¿Estás seguro?',
                text: 'Estás a punto de publicar esto. ¿Quieres continuar?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, publicar',
                cancelButtonText: 'Cancelar',
              }).then((result) => {
                if (result.isConfirmed) {
                // Create a hidden submit button and click it
                const submitBtn = document.createElement('input');
                submitBtn.type = 'submit';
                submitBtn.name = 'publicar';
                submitBtn.style.display = 'none';
                document.getElementById('form-publicar').appendChild(submitBtn);
                submitBtn.click();
                }
              });
              });
</script>
</body>
</html>
