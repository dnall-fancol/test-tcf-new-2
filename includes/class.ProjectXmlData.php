<?php
require_once('class.XmlTeamsServer.php');
require_once('class.Projects.php');
require_once('class.Components.php');
require_once('class.Subsets.php');

class ProjectXmlData
{
	protected $db;
	protected $xml;
	protected $cacheDir;
	protected $cacheTime = 10800;
	public $projectId;
	public $projectCode;
	public $data;
	
	
	/************************
		Examples Arguments
		
		$arg = array( 'id'			=> 123 );
		$arg = array( 'code'		=> '99ZZZZ' );
		$arg = array( 'subset_id'	=> 12345 );
		$arg = array( 'check_cache'	=> false );
		
	************************/
	
	
	public function __construct($args) {
		$this->db		= Zend_Registry::get('dbCardFactory');
		$this->xml		= new XmlTeamsServer();
		$this->cacheDir = PATH_APPLICATION_BASE .'includes/xml_teams_cache/';
		
		if (!file_exists($this->cacheDir)) {
			mkdir($this->cacheDir, 0777, true);
		}
		
		$projectTable = new Projects();
		$checkCache = true;
		
		if(isset($args['id'])){
			$this->setProjectInfo($projectTable->fetchById($args['id']));
		}else
		if(isset($args['code'])){
			$this->setProjectInfo($projectTable->fetchByCode($args['code']));
		}else
		if(isset($args['subset_id'])){
			$this->setProjectInfo($projectTable->fetchBySubsetId($args['subset_id']));
		}

		if(isset($args['check_cache'])){
			$checkCache = filter_var($args['check_cache'], FILTER_VALIDATE_BOOLEAN);
		}
		
		if(isset($this->projectId)){
			$this->getProjectData($checkCache);
		}else{
			throw new exception('invalid project');
		}
	}
	
	public function setProjectInfo($project){
		if(isset($project->id))		$this->projectId	= $project->id;
		if(isset($project->code))	$this->projectCode	= $project->code;
	}
	
	public function getProjectData($checkCache){
		$cachefile = $this->cacheDir.$this->projectId.'.json';

		// Serve from the cache if it is younger than $cachetime
		if (file_exists($cachefile) && time() - $this->cacheTime < filemtime($cachefile) && $checkCache == true) {
			$this->data = json_decode(file_get_contents($cachefile));
		}else{
			$this->data = $this->xml->getProjectDataById($this->projectId);
			if($this->data != null) file_put_contents($cachefile, json_encode($this->data));
		}
	}
	
	public function getCardStats($tcId){
		//if(!isset($this->data->stats->$tcId)) return null;
		//return $this->data->stats->$tcId;
		if(!isset($this->data->stats->$tcId)) return null;
		return $this->data->stats->$tcId;
	}

	public function getCardVitals($tcId){
		if(!isset($this->data->vitals->$tcId)) return null;
		return $this->data->vitals->$tcId;
	}

	public function getSubsetStats($subsetId){
		return null;
	}
}


?>