<?php
// Change the password below to your desired admin password
$password = 'Admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "<b>Password:</b> $password<br><b>Hash:</b> $hash";
?>
