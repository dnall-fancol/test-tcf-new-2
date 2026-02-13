<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CumulusAssetRecords.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.ProofSetPages.php');

//init vars
$cumulusRecordId = '';
$cumulusVaultFilePath = '';
$proofSetId = '';
$gotoURL = '';
$basePath = '\\\\teraserver\\cumulus_vault$\\'; //default vault path
$roundNumber = 0;

//set record id from request
if (isset($_REQUEST['recordId']))
{
	$cumulusRecordId = $_REQUEST['recordId'];
}

//set a base path to override (or pass empty to ignore default)
if (isset($_REQUEST['basePath']))
{
	$basePath = $_REQUEST['basePath'];
}

//set file path from request
if (isset($_REQUEST['filePath']))
{
	$cumulusVaultFilePath = $basePath . $_REQUEST['filePath'];
}

//set file path from request
if (isset($_REQUEST['gotoURL']))
{
	$gotoURL = $_REQUEST['gotoURL'];
}

$logFile = @fopen('createProofSetFromCumulusAsset.log', 'a+');

try
{
	@fwrite($logFile, date('Y-m-d H:i:s') . ': File called with paramaters: ' . "\n");
	@fwrite($logFile, date('Y-m-d H:i:s') . ': recordId: ' . $cumulusRecordId . "\n");
	@fwrite($logFile, date('Y-m-d H:i:s') . ': filePath: ' . $cumulusVaultFilePath . "\n");
	@fwrite($logFile, date('Y-m-d H:i:s') . ': gotoURL: ' . $gotoURL . "\n");
	
	//error if no record id
	if (!strlen($cumulusRecordId))
	{
		throw new Exception('Missing required parameter: recordId');
	}
	
	//get asset records table
	$cars = new CumulusAssetRecords('cumulus_mirror_topps_proofs');
	
	//attempt to fetch record by id from asset records table
	$car = $cars->fetchById($cumulusRecordId);
	
	//if the record is not found, it may be because the file was just added to cumulus and
	//the mirror has yet to be updated. In this case, we'll wait for 30 seconds and try again.
	if (!$car)
	{
		set_time_limit(60);
		sleep(30);
		$car = $cars->fetchById($cumulusRecordId);
	}
	
	//if the record is still not found, then we will assume there is a bigger problem, and we will throw an error
	if (!$car)
	{
		throw new Exception('Proof set not found in Cumulus mirror with ID: ' . $cumulusRecordId);
	}
	
	//get file name
	$fileName = $car[$cars->getColumnName('AssetName')];
	//attempt to get round # from file name
	preg_match('/_R[0-9]+\.pdf/i', $fileName, $matches);
	if (count($matches) < 1)
	{
		throw new Exception('Round number not found in file name: ' . $fileName);
	}
	if (count($matches) > 1)
	{
		throw new Exception('Round number potentially found more than once in file name: ' . $fileName);
	}
	$roundNumber = substr($matches[0], 2, 1);

	
	//get proof sets table
	$proofSets = new ProofSets();
	
	//attempt to fetch record by file name form proof sets table
	$proofSet = $proofSets->fetchByCumulusRecordId($cumulusRecordId);
	
	//if the proof set record is already in the proof sets table, 
	//then just set the $proofSetId var,
	//otherwise parse the file and build the records
	//adn set the $proofSetId var to the id of the new proof set
	if ($proofSet)
	{
		$proofSetId = $proofSet['id'];
	}
	else
	{
		set_time_limit(300);

		$textData = getTextFromPDF($cumulusVaultFilePath, $car[$cars->getColumnName('AssetName')]);
	
		$pages = parseTextPages($textData);
	
		$proofSetId = createProofSet($car, $pages, $cumulusVaultFilePath, $roundNumber);
		@fwrite($logFile, date('Y-m-d H:i:s') . ': Proof Set created with ID: ' . $proofSetId . "\n");
	}

	@fwrite($logFile, date('Y-m-d H:i:s') . ': Proof Set found. Returning Proof Set ID: ' . $proofSetId . "\n");

	if (strlen($gotoURL))
	{
		header('location: ' . $gotoURL . '?id=' . $proofSetId);
		exit;
	}
	else
	{
		//use API class once we get things cleared up with 2 CumulusAssetRecrods includes
		header('Content-type: text/xml', true, 200);
		header('Pragma: no-cache');
		echo '<?xml version="1.0" encoding="UTF-8" ?>
		<proofSet>
			<id><![CDATA[' . $proofSetId . ']]></id>
			<error>0</error>
			<message></message>
		</proofSet>
		';
	}
}
catch (Exception $e)
{
	//log the error
	@fwrite($logFile, date('Y-m-d H:i:s') . ': ERROR: ' . $e->getMessage() . "\n");
	
	if (strlen($gotoURL))
	{
		header('location: ' . $gotoURL . '?error=' . urlencode($e->getMessage()));
		exit;
	}
	else
	{
		//use API class once we get things cleared up with 2 CumulusAssetRecrods includes
		header('Content-type: text/xml', true, 200);
		header('Pragma: no-cache');
		echo '<?xml version="1.0" encoding="UTF-8" ?>
		<proofSet>
			<error>1</error>
			<message><![CDATA[' . utf8_encode($e->getMessage()) . ']]></message>
		</proofSet>
		';
	}
}

@fclose($logFile);

/********************************************
BEGIN SUPPORTING FUNCTIONS
********************************************/

function getTextFromPDF($cumulusVaultFilePath, $cumulusAssetName)
{
	$workingFolder = './working/';

	//error if asset vault file location is not specified
	if (!strlen($cumulusVaultFilePath))
	{
		throw new Exception('Missing required parameter: filePath');
	}
	
	//set up additional paths based on file name
	$workingFilePath = $workingFolder . $cumulusAssetName;
	$textFilePath = $workingFilePath . '.txt';
	
	//error if source file is not accessible
	if (!file_exists($cumulusVaultFilePath))
	{
		throw new Exception('Source file does not exist at specified path: ' . $cumulusVaultFilePath);
	}
	
	//before copying, delete proof set PDF file from working path if it exists there
	if (file_exists($workingFilePath))
	{
		if (unlink($workingFilePath) === false)
		{
			throw new Exception('Error removing existing working proof set file: ' . $workingFilePath);
		}
	}
	
	//before copying, delete proof set text file from working path if it exists there
	if (file_exists($textFilePath))
	{
		if (unlink($textFilePath) === false)
		{
			throw new Exception('Error removing existing working text file: ' . $textFilePath);
		}
	}
	
	//copy proof set PDF to working
	if (copy($cumulusVaultFilePath, $workingFilePath) === false)
	{
		throw new Exception('Error copying file to working folder: ' . $cumulusVaultFilePath);
	}
	
	//build command to be executed
	$command = 'pdftotext "' . $workingFilePath . '" "' . $textFilePath . '"';

	//execute command
	exec($command, $execLog, $execReturnStatus);

	//error on any return status other than 0
	if ($execReturnStatus != 0)
	{
		throw new Exception('Error executing pdftotext. Return status: ' . $execReturnStatus . ', Log: ' . print_r($execLog, 1));
	}
	
	//error if proof set text was not created
	if (!file_exists($textFilePath))
	{
		throw new Exception('Error parsing proof set file to text: ' . print_r($execLog,1));
	}
	
	//read text from file
	$textData = file_get_contents($textFilePath);

	//validate read
	if ($textData === false)
	{
		throw new Exception('Error reading text file: ' . $textFilePath);
	}
	
	if (!strlen($textData))
	{
		throw new Exception('Error converting PDF to text; text file is empty');
	}
	
	//clean up, error if working proof set PDF cannot be removed
	if (file_exists($workingFilePath))
	{
		if (unlink($workingFilePath) === false)
		{
			throw new Exception('Error removing existing working proof set file: ' . $workingFilePath);
		}
	}
	
	//clean up, error if working proof set text cannot be removed
	if (file_exists($textFilePath))
	{
		if (unlink($textFilePath) === false)
		{
			throw new Exception('Error removing existing working text file: ' . $textFilePath);
		}
	}
	
	return $textData;
}

function parseTextPages($textData)
{
	$pages = explode("", $textData); // is page end (break) separator returned from pdftotext
	$pagesArr = array();

	//parse text on each page
	foreach ($pages as $key => $page)
	{
		//skip the last page because explode will add a 
		//page with no content after the last page end separator
		if (count($pages) == ($key + 1))
		{
			continue;
		}
	
		$pageData = array();
		$pageNumber = $key + 1;
		$pageContents = str_replace(' ', '', $page);
		$pageContents = str_replace("\n", '', $pageContents);

		/*get project code from page*/
		//we should have exactly four matches, with index 2 containing the value that we want
		preg_match('/(\[ProjectCode:)([^]]*)(])/i', $pageContents, $matches);

		//error if more than four matches - multiple found
		if (count($matches) > 4)
		{
			throw new Exception('Multiple matches found for Project Code ID on page: ' . $pageNumber);
		}
		
		//error if less than four matches - nothing found
		if (count($matches) < 4)
		{
			throw new Exception('No matches found for Project Code on page: ' . $pageNumber);
		}
		
		//the element with index 2 will contain our value (make sure to remove surrounding whitespace)
		//$pageData['projectCode'] = substr(trim($matches[2]),0,6); //this will not be reliable until we are checking agianst known codes
		$pageData['projectCode'] = strtoupper(trim($matches[2]));
		
		//validate project code
		if (strlen($pageData['projectCode']) != 6)
		{
			throw new Exception('Invalid Project Code on page ' . $pageNumber . ' (must be six characters): ' . $pageData['projectCode']);
		}
		
		/*get card id from page*/
		//we should have exactly four matches, with index 2 containing the value that we want
		preg_match('/(\[CardID:)([^]]*)(])/i', $pageContents, $matches);
		
		//error if more than four matches - multiple found
		if (count($matches) > 4)
		{
			throw new Exception('Multiple matches found for Card ID on page: ' . $pageNumber);
		}
		
		//error if less than four matches - nothing found
		if (count($matches) < 4)
		{
			throw new Exception('No matches found for Card ID on page: ' . $pageNumber);
		}
		
		//the element with index 2 will contain our value (make sure to remove surrounding whitespace)
		$pageData['cardId'] = trim($matches[2]);
		
		//check for card id with "common"
		if (stristr($pageData['cardId'], 'common') !== false)
		{
			//$pageData['cardId'] = '_CMN';
			//first four should be leo's generated card id for common
			$pageData['cardId'] = substr($pageData['cardId'], 0 , 4);
			$pageData['common'] = 1;
		}
		else
		{
			$pageData['common'] = 0;
		}
		
		//validate card id
		if (strlen($pageData['cardId']) != 4)
		{
			throw new Exception('Invalid Card ID on page ' . $pageNumber . ' (must be four characters): ' . $pageData['cardId']);
		}

        /*get card side from page*/
        //we should have exactly four matches, with index 2 containing the value that we want
        preg_match('/(\[CardSide:)([^]]*)(])/i', $pageContents, $matches);

        //error if more than four matches - multiple found
        if (count($matches) > 4)
        {
            throw new Exception('Multiple matches found for Card Side on page: ' . $pageNumber);
        }

        //error if less than four matches - nothing found
        if (count($matches) < 4)
        {
            throw new Exception('No matches found for Card Side on page: ' . $pageNumber);
        }

        //the element with index 2 will contain our value (make sure to remove surrounding whitespace)
        $pageData['cardSide'] = trim($matches[2]);

        //accept FR or F but convert FR to F
        if ($pageData['cardSide'] == 'FR')
        {
            $pageData['cardSide'] = 'F';
        }

        //accept BK or B but convert BK to B
        if ($pageData['cardSide'] == 'BK')
        {
            $pageData['cardSide'] = 'B';
        }

        //make sure card side is upper case before comparison/writing to db
        $pageData['cardSide']  = strtoupper($pageData['cardSide']);

        //validate card side
        if ($pageData['cardSide'] != 'F' && $pageData['cardSide'] != 'B')
        {
            throw new Exception('Invalid Card Side on page ' . $pageNumber . ' (must be F or B): ' . $pageData['cardSide']);
        }

        /*get panel code from page*/
        //we should have exactly four matches, with index 2 containing the value that we want
        preg_match('/(\[PanelCode:)([^]]*)(])/i', $pageContents, $matches);

        //error if more than four matches - multiple found
        if (count($matches) > 4)
        {
            throw new Exception('Multiple matches found for Panel Code on page: ' . $pageNumber);
        }
        else
        //error if less than four matches - nothing found - default to A
        if (count($matches) < 4)
        {
            $pageData['panelCode'] = 'A';
        }
        else
        {
            //the element with index 2 will contain our value (make sure to remove surrounding whitespace)
            //make sure panel code is upper case before comparison/writing to db
            $pageData['panelCode'] = strtoupper(trim($matches[2]));
        }

		//add page to array
		$pagesArr[$pageNumber] = $pageData;
	}

	return $pagesArr;
}

function createProofSet(CumulusAssetRecord $car, Array $pages, $cumulusVaultFilePath, $roundNumber)
{
	if (!count($pages))
	{
		throw new Exception('Error creating proof set: no pages.');
	}
	
	//get proof sets table
	$proofSets = new ProofSets();

	$proofSets->getAdapter()->beginTransaction();
	
	$colAssetName = $car->getTable()->getColumnName('AssetName');

	try
	{
		$insertData['cumulus_record_id'] = $car['RECORD_ID'];
		$insertData['file_name'] = $car[$colAssetName];
		$insertData['file_path'] = $cumulusVaultFilePath;
		$insertData['date_published'] = date('Y-m-d H:i:s');
		$insertData['version'] = $roundNumber;
        
        $file_name_array = explode("_", $insertData['file_name']);
        $projectCodeDb = $file_name_array[0];
        $res = mysql_query("SELECT * FROM projects WHERE code='$projectCodeDb'");
        
        if(mysql_num_rows($res) > 0)
        {
            $obj = mysql_fetch_object($res);
            
            if(is_object($obj))
            {
                $coordinatorUserId = $obj->production_coordinator_topps;
                
                if($coordinatorUserId == '' || $coordinatorUserId == '0')
                    $coordinatorUserId = '0';
                    
                $insertData['assigned_to'] = $coordinatorUserId;
            }                        
		}
        
		$proofSetId = $proofSets->insert($insertData);
		
		if (!$proofSetId)
		{
			throw new Exception('Error creating proof set: insert failed.');
		}
		
		$proofSetPagesTable = new ProofSetPages();
		
		foreach ($pages as $pageNumber => $pageData)
		{
			$insertData = array();
			$insertData['proof_set_id'] = $proofSetId;
			$insertData['page_number'] = $pageNumber;
			$insertData['project_code'] = $pageData['projectCode'];
            $insertData['topps_card_id'] = $pageData['cardId'];
            $insertData['card_panel_code'] = $pageData['panelCode'];
			$insertData['card_panel_side'] = $pageData['cardSide'];
			$insertData['common'] = $pageData['common'];
			
			//get the version of this particular card
			//version + 1 of latest appearance in proof_set_pages
			$query = "SELECT MAX(proof_set_pages.version) AS max_version 
						FROM proof_set_pages
						INNER JOIN proof_sets ON proof_sets.id = proof_set_pages.proof_set_id
						WHERE proof_set_pages.project_code = '{$insertData['project_code']}'
						AND proof_set_pages.topps_card_id = '{$insertData['card_panel_code']}'
						AND proof_sets.date_published != '0000-00-00 00:00:00'";
						
			$stmt = $proofSetPagesTable->getAdapter()->query($query);
			$row = $stmt->fetchAll();
			if (!$row || $row[0]["max_version"] == NULL)
			{
				$insertData['version'] = 1;
			}
			else
			{
				$insertData['version'] = $row[0]["max_version"] + 1;
			}		
			
			$proofSetPagesTable->insert($insertData);
		}
		
		$proofSets->getAdapter()->commit();
	}
	catch (Exception $e)
	{
		$proofSets->getAdapter()->rollback();
		throw $e;
	}
	
	return $proofSetId;
}

?>
