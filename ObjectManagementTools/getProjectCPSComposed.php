<?php

    include("../includes/config.inc.php");
    include("../includes/class.Projects.php");
    
    $projectsTable = new Projects();
    $project = $projectsTable->fetchById($_REQUEST['projectId']);
    
    $res = mysql_query("SELECT * FROM proof_set_pages WHERE project_code='{$project['code']}'");
    
    $projectInfoArr['totalComposed'] = mysql_num_rows($res); 
        
    echo json_encode($projectInfoArr); 
    
    //echo $project->numComposedCombined;
?>