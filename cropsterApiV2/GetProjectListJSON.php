<?php
error_reporting(0);
try{
    require_once('../includes/config.inc.php');
    require_once('../includes/class.CropsterApi.php');
    header("Access-Control-Allow-Origin: *");

    $projectsTable = new Projects();
    $projects = $projectsTable->fetchActiveAndNotShipped();
    if( $projects )
    {
        foreach( $projects as $project)
        {
            $projectIds[$project->code] = $project->id;
            $projectNames[$project->code] = $project->name;
        }
        ksort($projectIds);
        $strRes='';

        foreach ($projectIds as $projectCode => $projectId)
        {

            $array['code']= utf8_encode($projectId);
            $array['projectcode'] = $projectCode;
            $array['label']= $projectCode . ' - ' . substr($projectNames[$projectCode], 0,45);
            $strRes .= json_encode($array).',';
        }
        $projects = rtrim($strRes,',');
        print_r( '['.$projects.']' );
    }else{
        echo '[{"code":0, "projectcode":0, "label":"Server Response: No Projects were found."}]';
    }
}catch( Exception $e ){
    echo '[{"code":0, "label":"Server Response: Error."}]';
}
?>