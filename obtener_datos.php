<?php
session_start();
header("Content-Type: application/json; charset=utf-8");
require_once "conexion.php";

if (!isset($_SESSION["id_usuario"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "mensaje" => "No hay sesión iniciada"
    ]);
    exit;
}

$id = (int)$_SESSION["id_usuario"];

$sql = "SELECT
            u.nombre,
            u.email,
            u.nivel,
            u.pais,
            u.fecha_registro AS fecha_registro_usuario,
            u.fecha_nac,
            p.porcentaje,
            p.experiencia,
            p.racha
        FROM usuario u
        LEFT JOIN progreso p
            ON u.id_usuario = p.id_usuario
            AND p.id_curso = 1
        WHERE u.id_usuario = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$fila = $stmt->get_result()->fetch_assoc();

echo json_encode(
    $fila
        ? ["success" => true, "datos" => $fila]
        : ["success" => false, "mensaje" => "Perfil no encontrado"],
    JSON_UNESCAPED_UNICODE
);

$stmt->close();
$conn->close();
?>