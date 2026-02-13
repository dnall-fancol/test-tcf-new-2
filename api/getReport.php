<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.php');

abstract class GetReport {
    protected $projectId;
    protected $reportId;
    protected $csv;
    protected $show_sources = false;
        
    function __construct($projectId = null, $reportId = null, $csv = null) {
        $this->projectId = $projectId;
        $this->reportId = $reportId;
        $this->csv = $csv;
        GetReport::confirmId($this->projectId, 'projectId');
        GetReport::confirmId($this->reportId, 'reportId');
        
        $this->rows = $this->fetchRows($this->setReportQuery($this->projectId));        
        if(GetReport::confirmId($this->csv, 'csv', 1)) GetReport::createCSV($this->rows);
        echo GetReport::createXML($this->rows, $this->show_sources);
    }
    
    static function confirmId($id, $type, $flag = null) {        
        if (!$id && $flag === 1) {
            return false;
        }
        else if (!$id) { 
            API::displayError("Missing parameter: $type"); 
        } else {
            return true;
        }
    }

    function fetchRows($query) {
        global $dbCardFactory;
        return $dbCardFactory->query($query)->fetchAll();
    }
    
    static function createXML($rows, $show_sources = false) {
        $xml = new xmlWriter();
            $xml->openMemory();
            
            $xml->startDocument('1.0', 'UTF-8');
            $xml->startElement('root');
            	$xml->startElement('report');
            	$xml->writeAttribute('id', '1');
            		$xml->startElement('columns');
            	
            		$columns = array_flip(array_keys($rows[0]));

                    if($show_sources) {
                        $count_col = count($columns);
                        $columns['Source Comp'] = $count_col;
                        $columns['Source Subset'] = $count_col+1;
                    }
            		
            		foreach ($columns as $name => $id) {
            			$xml->startElement('column');
            			$xml->writeAttribute('id', $id);
            				$xml->startElement('label');
            				$xml->writeCData($name);
            				$xml->endElement(); //column
            			$xml->endElement(); //column
            		}
            
            		$xml->endElement(); //columns
            
            		$xml->startElement('rows');
            		
            		foreach ($rows as $row) {
            			$xml->startElement('row');

                        if($show_sources) {
                            $row['Source Comp'] = '';
                            $row['Source Subset'] = '';

                            if(!empty($row['Pick Up Image'])) {
                                $exp_proj = explode("_", $row['Pick Up Image']);

                                if(count($exp_proj) == 2) {
                                    $project_code = substr($exp_proj[0], 0, 6);
                                    $topps_card_id = substr($exp_proj[1], 0, 4);
                                } else {
                                    $project_code = substr($row['ImgName'], 0, 6);
                                    $topps_card_id = substr($row['Pick Up Image'], 0, 4);
                                }

                                $res_info = mysql_query("SELECT su.name subset_name, co.name component_name
                                                         FROM projects pr
                                                         INNER JOIN components co ON pr.id = co.project_id
                                                         INNER JOIN subsets su ON co.id = su.component_id
                                                         INNER JOIN cards ca ON su.id = ca.subset_id
                                                         WHERE
                                                             pr.code='{$project_code}'
                                                             AND ca.topps_card_id='{$topps_card_id}'
                                                         ORDER BY ca.active DESC
                                                         LIMIT 1");

                                $info_row = mysql_fetch_assoc($res_info);

                                if($info_row) {
                                    $row['Source Comp'] = $info_row['component_name'];
                                    $row['Source Subset'] = $info_row['subset_name'];
                                }
                            }
                        }
            			
            			foreach ($row as $column => $value) {
							//set the encoding to UTF-8 if the string does not already have that encoding
							if (mb_detect_encoding($value) != 'UTF-8')
								$value = utf8_encode($value);

            				$xml->startElement('column');
            				$xml->writeAttribute('id', $columns[$column]);
            					$xml->startElement('value');
            					$xml->writeCData($value);
            					$xml->endElement(); //value
            				$xml->endElement(); //column
            			}
            			
            			$xml->endElement(); //row
            		}
            		
            		$xml->endElement(); //rows
            
            	$xml->endElement(); //report
            $xml->writeElement('error', '0');
            $xml->writeElement('message', '');
            $xml->endElement(); //root
            
            //echo '<pre>';
            //print_r($rows);
            
            header('Content-type: text/xml');
            header('Pragma: no-cache');
            return $xml->outputMemory();        
    }
    
    static function createCSV($rows) {
        header('Content-type: text/csv');
    	header('Content-Disposition: attachment; filename="' .date('Y-m-d-s') . '.csv"');
    	
    	//headers
    	echo GetReport::array2csv(array_keys($rows[0]));
    	
    	foreach ($rows as $row) {
    		echo GetReport::array2csv($row);
    	}

    	exit;        
    }
    
    static function array2csv(Array $values){
    	$row = '';
    	
    	foreach ($values as $value) {
    		$row .= GetReport::getCsvValue($value) . ',';
    	}
    	
    	//truncate trailing comma and return
    	return substr($row, 0, -1) . "\n";
    }
    
    static function getCsvValue($value) {
    	if (strpos($value, ',') === false 
    			&& strpos($value, '"') === false
    			&& strpos($value, "\n") === false) {
    		return $value;
    	} else {
    		return '"' . str_replace('"', '""', $value) . '"';
    	}
    }

    abstract public function setReportQuery($projectId);
}

class ImageStatusDetailReport extends GetReport {
    public function __construct($projectId = null, $reportId = null, $csv = null) {
        $this->show_sources = true;
        parent::__construct($projectId, $reportId, $csv);
    }

    function setReportQuery($projectId) {
        $query = "SELECT
						co.name AS Component,
						su.name AS Subset,
						image_name AS ImgName,
						cs.card_number AS `Card No`,
						CONCAT(cs.first_name, ' ', cs.last_name, ' ', cs.team) AS `Subject`,
						cs.form AS Form,
						IF(LENGTH(ci.image_received),'','Missing') AS ImageStatus,
                        IF(NOT ci.hide_from_cropster AND (LENGTH(ci.cropster_data) = 0 OR ci.cropster_data IS NULL),'No','Yes') AS `Cropster Done`,
						ci.cropster_notes AS `Cropster Notes`,
						ci.image_received AS `Date Received`,
						ci.pickup_image AS `Pick Up Image`
					FROM
						card_images ci
						INNER JOIN card_panels cp ON cp.id = ci.card_panel_id
						INNER JOIN subset_panels sp ON sp.id = cp.subset_panel_id
						INNER JOIN cards ca ON ca.id = cp.card_id
						INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id
						                               AND cs.subject_number = ci.card_subject_number
						INNER JOIN subsets su ON su.id = ca.subset_id
						INNER JOIN components co ON co.id = su.component_id
					WHERE co.project_id = {$projectId}
					      AND ca.active
					ORDER BY co.name, su.name";

        return $query;
    } 
}

class ImageStatusSummaryReport extends GetReport {
    function setReportQuery($projectId) {
        $query = "	SELECT 
						components.name AS Component, 
						subsets.name AS Subset, 
						(Count(topps_card_id & card_panel_side & image_position)) AS ImagesExpected,
						(Sum(If(IsNull(image_received),0,1))) AS ImageReceived,
						If(((Count(topps_card_id & panel_code & card_panel_side & image_position)) - Sum(If(IsNull(cropster_data),0,1)) - Sum(If(hide_from_cropster,1,0))) < 0, 0,
						((Count(topps_card_id & panel_code & card_panel_side & image_position)) - Sum(If(IsNull(cropster_data),0,1)) - Sum(If(hide_from_cropster,1,0)))) AS `Cropster Needed`,
						((Count(topps_card_id & panel_code & card_panel_side & image_position)) - (Sum(If(IsNull(image_received),0,1)))) AS Missing 
					FROM (cards 
						INNER JOIN (subsets INNER JOIN components ON subsets.component_id = components.id) ON cards.subset_id = subsets.id) 
						INNER JOIN card_panels ON cards.id = card_panels.card_id
						INNER JOIN card_images ON card_panels.id = card_images.card_panel_id
						INNER JOIN subset_panels ON subset_panels.id = card_panels.subset_panel_id
					WHERE components.project_id = " . addslashes($projectId) . " 
					AND cards.active
					GROUP BY components.name, subsets.name
					ORDER BY components.name, subsets.name
					";
        return $query;
    } 
}

class SubjectListDetailReport extends GetReport {
    function setReportQuery($projectId) {
                    
        $query = "	SELECT                        						
                        cards.topps_card_id AS 'Topps Card ID',
                        CASE
                            WHEN cards.active = 0 THEN REPLACE(cards.active,0,'No')
                            WHEN cards.active = 1 THEN REPLACE(cards.active,1,'Yes')
                            ELSE NULL
                        END AS Active,
                        cards.card_number AS 'Card Number',
                        cards.player_first_name AS 'First Name',
                        cards.player_last_name AS 'Last Name',
                        cards.player_team AS Team,
                        cards.player_position AS Position,
                        cards.form_number AS Form,   
                        cards.card_orientation AS Orientation,
                        subsets.name AS 'Subset Name',
                        cards.revision_notes AS Notes,
                        cards.pickup_info AS 'Pickup Info',   
                        cards.card_title AS Title,
                        cards.pickup_image_front AS 'Image F',
                        cards.pickup_image_back AS 'Image B',
                        cards.pickup_variables_front AS 'Vars F',
                        cards.pickup_variables_back AS 'Vars B',
                        cards.pickup_side_front AS 'Side F',
                        cards.pickup_side_back AS 'Side B'                  
                	FROM cards 
                    INNER JOIN subsets ON cards.subset_id = subsets.id
                    INNER JOIN components ON subsets.component_id = components.id
					WHERE components.project_id = " . addslashes($projectId) . "
					ORDER BY cards.topps_card_id, subsets.name 
					";               
     
        return $query;
    } 
}

$csv = isset($_REQUEST['csv']) ? 1 : 0;

 if (!isset($_REQUEST['reportId'])) {
    GetReport::confirmId($_REQUEST['reportId'] = null, 'reportId');
 }
 else if($_REQUEST['reportId'] == 1) {
    $ImageStatusDetailReport = new ImageStatusDetailReport($_REQUEST['projectId'], $_REQUEST['reportId'], $csv);
 }
 else if ($_REQUEST['reportId'] == 2) {
    $ImageStatusSummaryReport = new ImageStatusSummaryReport($_REQUEST['projectId'], $_REQUEST['reportId'], $csv);
 }
 else if ($_REQUEST['reportId'] == 3) {
    $ImageStatusSummaryReport = new SubjectListDetailReport($_REQUEST['projectId'], $_REQUEST['reportId'], $csv);
 }

?>