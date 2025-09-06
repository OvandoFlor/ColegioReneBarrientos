<?php
$host = "localhost";
$user = "root";
$port = 3307;
$nombrebase = "proyectopoveda";

$con = new mysqli($host, $user, '', $nombrebase, $port);

if($con->connect_error) {
    die("Conexión fallida: " . $con->connect_error);
}

$con->set_charset("utf8");

?>