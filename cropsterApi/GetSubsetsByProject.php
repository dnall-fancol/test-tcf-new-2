<?php
error_reporting(0);
require_once('../includes/config.inc.php');
require_once('../includes/class.CropsterAPI.php');
header("Access-Control-Allow-Origin: *");
//header("Access-Control-Allow-Origin: https://cp-mwa-042.chili-publish-sandbox.online");
$projectId = null;
$cropsterApi = new CropsterAPI(); 

//get theproject id
if (!empty($_REQUEST['projectId']) && filter_var($_REQUEST['projectId'], FILTER_VALIDATE_INT )){
    $projectId = $_REQUEST['projectId'];
    getSubsetsByProjectId($projectId);
}

if (!$projectId) throw new Exception('Missing parameter: projectId');

function getSubsetsByProjectId($projectId){
    try{    
        $projectsTable     = new Projects();
        $subsetsTable      = new Subsets();

        $project = $projectsTable->fetchById($projectId);
        $subsets = $subsetsTable->fetchByProject($projectId,'', null  );

        $xml=array();
        $xml['project']=array();
        $xml['project']['id'] = utf8_encode( $project->id );
        $xml['project']['code'] = utf8_encode( $project->code );
        //---------------------------

        $xml['subsets']=array();

        foreach( $subsets as $subset ){
            $arr['id'] = $subset->id;
            $arr['name'] = $subset->name;
            $arr['component_id'] = $subset->getComponent()->id;
            $arr['component_name'] = $subset->getComponent()->name;
            $xml['subsets'][] = $arr;
        }

    }catch( Exception $e)
    {
        $xml = '[{"code":0, "label":"Server Response: Error."}]';
    }
    echo json_encode($xml);
}



