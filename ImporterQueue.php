<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers", "origin, content-type, accept, authorization");
header("Access-Control-Allow-Credentials", "true");
header("Access-Control-Allow-Methods", "GET, POST, PUT, DELETE, OPTIONS, HEAD");
header("Access-Control-Allow-Origin: https://imagefactory.rex3.com/importer/");
header("Content-Type: application/json; charset=UTF-8");



$db = new PDO('mysql:host=192.168.14.22;dbname=cumulus_queue;charset=utf8', 'rexadmin', 'toppsendadmin');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

try {
	$stmt = $db->prepare("SELECT * FROM importer ");
	$stmt->execute();
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $ex) {
    echo "Ocurrió un error<br>";
    echo $ex->getMessage();
    exit;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($rows);

?> 