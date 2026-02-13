<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');


$target = '';

if (isset($_GET['target'])) {
    $target = $_GET['target'];
    delete($target);
}

function delete($target){        
    try{
        $db = new PDO('mysql:host=192.168.14.22;dbname=cumulus_queue;charset=utf8', 'rexadmin', 'toppsendadmin');
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

            try {
 
                $stmt = $db->prepare("DELETE FROM importer WHERE id=".$target);
                $stmt->execute();
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch(PDOException $ex) {
                echo "Ocurrió un error<br>";
                echo $ex->getMessage();
                exit;
            }
    }catch (Exception $e){
        echo $e->getMessage();	
    }
}

