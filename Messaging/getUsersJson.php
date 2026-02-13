<?php
	
    require_once('../includes/config.inc.php');
    require_once('../includes/class.Users.php');
    
    $searchString = mysql_real_escape_string($_GET['q']);
    $usersTable = new Users();
    $users = $usersTable->searchUsers($searchString);
    
    $i = 0;
    
    foreach ($users as $user)
    {
    	$final_users[$i]['email'] = $user['email'];
        $final_users[$i]['name'] = $user['first_name'] . ' ' . $user['last_name'];
        $final_users[$i]['id'] = $user['id'];
                                       
        $i++;
    }
   
   $final = array($final_users);
   header('Content-type: application/json');
   echo json_encode($final);
   die();
    
?>