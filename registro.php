<?php
header("Content-Type: application/json; charset=utf-8");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = null;

try {
    require_once "conexion.php";

    $data = json_decode(file_get_contents("php://input"), true);
    if (!is_array($data)) {
        throw new Exception("No se recibieron los datos.");
    }

    $nombre    = trim($data["nombre"] ?? "");
    $email     = trim($data["email"] ?? "");
    $pass      = $data["contraseña"] ?? "";
    $fecha_nac = $data["fecha_nac"] ?? "";
    $pais      = trim($data["pais"] ?? "");
    $nivel     = filter_var($data["nivel"] ?? null, FILTER_VALIDATE_INT);

    if (!preg_match("/^[\p{L}]+(?:[ '-][\p{L}]+)*$/u", $nombre)) {
        throw new Exception("El nombre solo puede contener letras y espacios.");
    }

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 30) {
        throw new Exception("El nombre debe tener entre 2 y 30 caracteres.");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("El correo electrónico no es válido.");
    }

    if (
        strlen($pass) < 8 ||
        strlen($pass) > 64 ||
        !preg_match("/[A-Z]/", $pass) ||
        !preg_match("/[a-z]/", $pass) ||
        !preg_match("/[0-9]/", $pass) ||
        !preg_match("/[^A-Za-z0-9]/", $pass)
    ) {
        throw new Exception("La contraseña no cumple los requisitos.");
    }

    $fecha = DateTime::createFromFormat("!Y-m-d", $fecha_nac);
    if (
        !$fecha ||
        $fecha->format("Y-m-d") !== $fecha_nac ||
        $fecha_nac > "2015-12-31"
    ) {
        throw new Exception("La fecha de nacimiento debe ser del 31 de diciembre de 2015 o anterior.");
    }

    if ($pais === "") {
        throw new Exception("Selecciona un país.");
    }

    if ($nivel === false || $nivel < 1 || $nivel > 5) {
        throw new Exception("Selecciona un nivel válido.");
    }

    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $fecha_registro = date("Y-m-d");

    $conn->begin_transaction();

    $stmt = $conn->prepare(
        "INSERT INTO usuario (nombre, email, `contraseña`, fecha_registro, fecha_nac, pais, nivel)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("ssssssi", $nombre, $email, $hash, $fecha_registro, $fecha_nac, $pais, $nivel);
    $stmt->execute();

    $id = $conn->insert_id;

    $p = $conn->prepare(
        "INSERT INTO progreso (porcentaje, experiencia, racha, fecha_registro, id_usuario, id_curso)
         VALUES (0, 0, 0, ?, ?, 1)"
    );
    $p->bind_param("si", $fecha_registro, $id);
    $p->execute();

    $conn->commit();

    echo json_encode([
        "estado"  => true,
        "mensaje" => "Usuario registrado correctamente."
    ]);
} catch (Throwable $e) {
    if ($conn instanceof mysqli) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }
    }

    http_response_code(400);

    $msg = ($e instanceof mysqli_sql_exception && $e->getCode() == 1062)
        ? "Ese correo ya está registrado."
        : $e->getMessage();

    echo json_encode([
        "estado"  => false,
        "mensaje" => $msg
    ], JSON_UNESCAPED_UNICODE);
}
?>