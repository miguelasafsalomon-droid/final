<?php
session_start();
require_once "conexion.php";
if ($_SERVER["REQUEST_METHOD"] !== "POST") { header("Location: login.html"); exit; }
$email = trim($_POST["email"] ?? "");
$pass = $_POST["contraseña"] ?? "";
$stmt = $conn->prepare("SELECT id_usuario,nombre,email,`contraseña` FROM usuario WHERE email=? LIMIT 1");
$stmt->bind_param("s",$email); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$ok = false;
if ($user) {
    $stored = $user["contraseña"];
    if (password_verify($pass,$stored)) $ok = true;
    elseif (hash_equals($stored,$pass)) {
        $ok = true; $newHash=password_hash($pass,PASSWORD_DEFAULT);
        $up=$conn->prepare("UPDATE usuario SET `contraseña`=? WHERE id_usuario=?");
        $up->bind_param("si",$newHash,$user["id_usuario"]); $up->execute(); $up->close();
    }
}
$stmt->close(); $conn->close();
if (!$ok) { echo "<script>alert('Correo o contraseña incorrectos.');location.href='login.html';</script>"; exit; }
session_regenerate_id(true);
$_SESSION["usuario"]=$user["email"]; $_SESSION["id_usuario"]=(int)$user["id_usuario"]; $_SESSION["nombre"]=$user["nombre"];
header("Location: unidad_animales.html"); exit;
?>