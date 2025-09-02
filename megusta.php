<?php 
session_start();
include 'lib/config.php'; // Aquí $conexion es PDO

// Validar que haya sesión y POST
if (!isset($_POST['id']) || !isset($_SESSION['id'])) {
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$post = (int) $_POST['id'];       // Convertir a número para seguridad
$usuario = (int) $_SESSION['id'];

// Verificar si ya dio "me gusta"
$stmt = $conexion->prepare("SELECT 1 FROM likes WHERE post = :post AND usuario = :usuario");
$stmt->execute([':post' => $post, ':usuario' => $usuario]);

if ($stmt->rowCount() == 0) {
    // Insertar like
    $conexion->prepare("INSERT INTO likes (usuario, post, fecha) VALUES (:usuario, :post, NOW())")
             ->execute([':usuario' => $usuario, ':post' => $post]);

    $conexion->prepare("UPDATE publicaciones SET likes = likes + 1 WHERE id_pub = :post")
             ->execute([':post' => $post]);

    $accion = "like";
} else {
    // Quitar like
    $conexion->prepare("DELETE FROM likes WHERE post = :post AND usuario = :usuario")
             ->execute([':post' => $post, ':usuario' => $usuario]);

    $conexion->prepare("UPDATE publicaciones SET likes = likes - 1 WHERE id_pub = :post")
             ->execute([':post' => $post]);

    $accion = "unlike";
}

// Consultar likes actualizados
$stmt = $conexion->prepare("SELECT likes FROM publicaciones WHERE id_pub = :post");
$stmt->execute([':post' => $post]);
$likes = $stmt->fetchColumn();

// Texto e icono dinámico
$megusta = $accion === "like" 
    ? "<i class='fa fa-thumbs-o-up'></i> No me gusta" 
    : "<i class='fa fa-thumbs-o-up'></i> Me gusta";

$datos = [
    'likes' => " ($likes)",
    'text'  => $megusta
];

echo json_encode($datos);
?>
