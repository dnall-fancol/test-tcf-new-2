<?php


require_once('../includes/config.inc.php');
require_once('../includes/class.API.v2.php');

//declare vars and define defaults
$subsetId = "";
$api = new API();

//set vars from request
if (!empty($_REQUEST['subsetId']))
{
	$subsetId = $_REQUEST['subsetId'];
}

try
{
	if (!strlen($subsetId))
	{
		throw new Exception("Missing parameter: subsetId");
	}
	
	//set libxml to use internal errors so php wargings wont be displayed
	//we can use libxml_get_errors() later to iterate through for debugging
	libxml_use_internal_errors(true);
	
	//set the body from our main function for this particular page
	$api->setBody(cumulusGetSubsetAnnotations($subsetId));
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());	

	//we can use libxml_get_errors() here to iterate through for debugging
}

//use the api class to set the xml headers and display the xml
$api->displayResult();


function cumulusGetSubsetAnnotations($subsetId)
{
	$db = Zend_Registry::get('dbCardFactory');
	$imageAnnotations = array();

	$query = $db->select()->from('proof_set_page_annotations', array('annotation', 'category_id', 'dt_added', 'annotation_id' => 'id'))
			->join('card_images', 'card_images.card_panel_id = proof_set_page_annotations.card_panel_id
									AND card_images.card_panel_side = proof_set_page_annotations.card_panel_side', array('image_name'))
			->join('card_panels', 'card_panels.id = card_images.card_panel_id', array('board'))
			->join('cards', 'cards.id = card_panels.card_id', array())
			->join('proof_set_pages', 'proof_set_pages.id = proof_set_page_annotations.proof_set_page_id', array())
			->join('proof_sets', 'proof_sets.id = proof_set_pages.proof_set_id', array())
			->joinLeft('users', 'users.id = proof_set_page_annotations.updated_by', array('username'))
			->where('NOT proof_set_page_annotations.force_close')
			->where('NOT proof_set_page_annotations.is_verified')
			->where('NOT proof_set_page_annotations.is_stetted')
			->where('NOT (proof_set_page_annotations.is_ok_with_corx AND proof_set_page_annotations.is_ok_with_corx)')
			->where('cards.active')
			->where('cards.subset_id = ?', $subsetId)
			->order('card_images.image_name')
			->order('proof_set_page_annotations.dt_added');
	$stmt = $db->query($query);
	$rows = $stmt->fetchAll();
	foreach ($rows as $row)
	{
		$imageAnnotations[$row['image_name']][] = $row;
	}

	$xml = "<CardImages>";
	foreach ($imageAnnotations as $imageName => $rows)
	{
		$xml .= "<CardImage name=\"" . API::xmlencode($imageName) . "\" board=\"" . API::xmlencode($rows[0]['board']) . "\">";
		$xml .= "<Annotations count=\"" . count($imageAnnotations[$imageName]) . "\">";
		foreach ($rows as $row)
		{
			$xml .= "<Annotation 
						id=\"" . API::xmlencode($row['annotation_id']) . "\"
						category_id=\"" . API::xmlencode($row['category_id']) . "\"
						user=\"" . API::xmlencode($row['username']) . "\"
						date=\"" . API::xmlencode(strtotime($row['dt_added'])) . "\"
						><![CDATA[";
			$xml .= $row['annotation'];
			$xml .= "]]></Annotation>";
		}

		$xml .= "</Annotations>";
		$xml .= "</CardImage>";

	}
	$xml .= "</CardImages>";

	return $xml;

}
