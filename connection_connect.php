<?php 
// $servername = "localhost";
// $username = "root";
// $password  = "";
// $dbname = "housinghub";
$username = "db26_080";
$password  = "db26_080";
$dbname = "db26_080_project12";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


?>