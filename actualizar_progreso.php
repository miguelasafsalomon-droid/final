<?php
session_start();
header("Content-Type: application/json; charset=utf-8");
require_once "conexion.php";
if (!isset($_SESSION["id_usuario"])) { http_response_code(401); echo json_encode(["success"=>false,"mensaje"=>"Debes iniciar sesión."]); exit; }
$data=json_decode(file_get_contents("php://input"),true);
$xp=max(0,min(1000,(int)($data["experienciaGanada"]??0)));
$porcentaje=max(0,min(100,(int)($data["porcentajeGanado"]??0)));
$id=(int)$_SESSION["id_usuario"];
$stmt=$conn->prepare("UPDATE progreso SET experiencia=experiencia+?, porcentaje=LEAST(100,porcentaje+?), racha=racha+1 WHERE id_usuario=? AND id_curso=1");
$stmt->bind_param("iii",$xp,$porcentaje,$id); $ok=$stmt->execute();
if ($stmt->affected_rows===0) {
  $check=$conn->prepare("SELECT id_progreso FROM progreso WHERE id_usuario=? AND id_curso=1");
  $check->bind_param("i",$id);$check->execute();$exists=$check->get_result()->num_rows>0;
  if(!$exists){$fecha=date("Y-m-d");$ins=$conn->prepare("INSERT INTO progreso(porcentaje,experiencia,racha,fecha_registro,id_usuario,id_curso) VALUES(?,?,1,?,?,1)");$ins->bind_param("iisi",$porcentaje,$xp,$fecha,$id);$ok=$ins->execute();}
}
echo json_encode(["success"=>$ok,"experienciaGanada"=>$xp],JSON_UNESCAPED_UNICODE);
$stmt->close();$conn->close();
?>