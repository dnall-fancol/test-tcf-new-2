<?php

class ProofArchive 
{
	public static function getProjectsWithProofs()
	{
		
	}
	
	public static function getSubsetsWithProofs($projectId)
	{
		
	}	
	
}

if(isset($_REQUEST['ajax']))
{
	if(isset($_REQUEST['getProjectsWithProofs']))
	{
		$response = ProofArchive::getProjectsWithProofs();
	}
	else if(isset($_REQUEST['getSubsetsWithProofs']))
	{
		$response = ProofArchive::getSubsetsWithProofs($_REQUEST['getSubsetsWithProofs']);
	}
}

?>