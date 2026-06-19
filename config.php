<?php
$host = '127.0.0.1'; // خليها هكا بالأرقام حسن من localhost
$port = '3307';      // ⚠️ يلا لقيتي ف MAMP رقم آخر (مثلا 3306 أو 7888) بدليه هنا!
$dbname = 'ismo_skillswap';
$username = 'root';
$password = '';  // ف الماك ضروري تكتب root ف الباسورد

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>