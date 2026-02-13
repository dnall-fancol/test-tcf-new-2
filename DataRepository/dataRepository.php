<?php
header('Content-Type: text/html; charset=utf-8');

require_once('../login/loginChecker.php');
require_once("../includes/class.Projects.php");
require_once("../includes/class.Subsets.php");
require_once("../includes/class.DataUploadParser.php");
require_once("../includes/class.DashCronAPI.php");

$projectId = NULL;
$dataContent = NULL;
$dataFormat = NULL;
$dataType = NULL;
$dataNote = NULL;
$errors = array();
$warnings = array();
$messages = array();

if(isset($_GET['request_for_text_message_id']) &&
    !empty($_GET['request_for_text_message_id']) &&
    is_numeric($_GET['request_for_text_message_id'])) {
    require_once("../includes/class.Messages.php");
    $messagesTable = new Messages();
    $message_ = $messagesTable->fetchByIdZ($_GET['request_for_text_message_id']);
    if($message_ && !$message_['is_addressed']) {
        $message_->close_request_for_text_on_click($User);
    }
}

if (!empty($_GET['projectId']))
{
	$projectId = $_GET['projectId'];
}

if (!empty($_GET['success']))
{
	$messages[] = "Data has been inserted successfully.";
}

//get active projects
$activeProjects = array();
$projects = new Projects();
$projectRowset = $projects->fetchActiveAndNotShipped();
if ($projectRowset)
{
	foreach ($projectRowset as $projectRow)
	{
		//store by project code for sorting
		$activeProjects[$projectRow["code"]] = $projectRow->toArray();
	}
}
//sort by project code
ksort($activeProjects);

if (!empty($_POST["submitForReview"])
	|| !empty($_POST["submitToRepository"]))
{
	$projectId = $_POST["projectId"];
	$dataContent = $_POST["dataContent"];
	$dataFormat = $_POST["dataFormat"];
	$dataType = $_POST["dataType"];
	$dataNote = $_POST["dataNote"];

	if (!$projectId)
	{
		$errors[] = "A project must be selected.";
	}
	else
	{
		try
		{
			$dup = new DataUploadParser($projectId,
									 $dataContent,
									 $dataFormat,
									 $dataType,
									 $dataNote);

			$warnings = $dup->getWarnings();
		}
		catch (Exception $e)
		{
			//$errors[] = $e->getMessage();
		}
	}
}

if (!empty($_POST["submitForReview"]))
{

	if (!$dup)
	{
		$errors[] = "An error occured.";
	}
	else if (!$dup->getParsedData())
	{
		$errors[] = "No valid data was found.";
	}

	if ($errors)
	{
		require_once("template.uploadData.upload.php");
	}
	else
	{
		require_once("template.uploadData.verify.php");
	}
}
else if (!empty($_POST["submitToRepository"]))
{
	try
	{
		$dup->insertData($_SESSION["Login"]["UserID"]);
		$dataContent = NULL;

		if($User->is_rex_user()) {
			if(isset($_POST['notify_users'])) @notifyNewUpload($dup);
		}else{
			@notifyNewUpload($dup);
		}

		header("location: ?success=1&projectId=" . $projectId);
		exit;
	}
	catch(Exception $e)
	{
		$errors[] = $e->getMessage();
	}
	require_once("template.uploadData.upload.php");
}
else
{
	require_once("template.uploadData.upload.php");
}


function notifyNewUpload(DataUploadParser $dup)
{
	$rexCoordEmail = '';
	$rexCoordName = '';
	$assocManagerEmail = '';
	$assocManagerName = '';
	$uploadUserEmail = '';
	$uploadUserName = '';
    $subsetsClass = new Subsets();

	require_once("../includes/class.Users.php");
	$users = new Users();
    @session_start();

	$uploadUser = $users->fetchById($_SESSION["Login"]["UserID"]);

	if ($uploadUser)
	{
		$uploadUserEmail = $uploadUser["email"];
		$uploadUserName = trim($uploadUser["first_name"] . ' ' . $uploadUser["last_name"]);

		if (empty($uploadUserName))
		{
			$uploadUserName = $uploadUser["username"];
		}
	}


	if ($dup->getProject()->production_coordinator)
	{
		$rexCoordinator = $users->fetchById($dup->getProject()->production_coordinator);
		if ($rexCoordinator)
		{
			$rexCoordEmail = $rexCoordinator["email"];
			$rexCoordName = trim($rexCoordinator["first_name"] . ' ' . $rexCoordinator["last_name"]);
		}

		if (empty($rexCoordName))
		{
			$rexCoordName = $rexCoordinator["username"];
		}
	}

	if ($dup->getProject()->associate_project_manager)
	{
		$associate_project_manager = $users->fetchById($dup->getProject()->associate_project_manager);
		if ($associate_project_manager)
		{
			$assocManagerEmail = $associate_project_manager["email"];
			$assocManagerName = trim($associate_project_manager["first_name"] . ' ' . $associate_project_manager["last_name"]);
		}

		if (empty($assocManagerName))
		{
			$assocManagerName = $associate_project_manager["username"];
		}
	}

	$subject = 'New data entered in Data Repository for ' . $dup->getProject()->code;

	$message = 'New Text has been entered into Data Repository for the following:<br><br>';
	$message .= '<b>Project Name:</b> ' . htmlentities($dup->getProject()->name) . '<br><br>';
	$message .= '<b>Subset(s):</b> ';
	if (!count($dup->getSubsets()))
	{
		$message .= '(not yet defined)<br><br>';
	}
	else
	{
		$message .= '<ul>';
		foreach ($dup->getSubsets() as $subsetId => $subsetName)
		{
            $subset_ = $subsetsClass->fetchById($subsetId);
            $component_ = $subset_->getComponent();
            $project_ = $component_->getProject();
			$message .= '<li>';
			$message .= '<a href="'.URL_APPLICATION_BASE.'DataRepository/dataRepositoryReport.php?project='.$project_->id.'&component='.$component_->id.'-'.$subset_->id.'&type=&sort_by=&btnSubmit=Show+Status">';
			$message .= htmlentities($subsetName);
			$message .= '</a></li>';
		}
		$message .= '</ul>';
	}
	if (strlen(trim($dup->getNote())))
	{
		$message .= '<b>Note:</b> ' . htmlentities($dup->getNote()) . '<br><br>';
	}
	$message .= 'This data was uploaded by: ' . $uploadUserName;

	require_once('Zend/Mail.php');
	require_once('Zend/Mail/Transport/Smtp.php');
	// Create transport
	$transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
	Zend_Mail::setDefaultTransport($transport);

	$mail = new Zend_Mail();

	if (TCF_APP_ENV == 'PROD')
	{
		if(!empty($rexCoordEmail))
			if($rexCoordEmail != $uploadUserEmail) $mail->addTo($rexCoordEmail, $rexCoordName);

		if(!empty($assocManagerEmail))
			if($assocManagerEmail != $uploadUserEmail) $mail->addTo($assocManagerEmail, $assocManagerName);

        if('vsita@collectfanatics.com' !== $uploadUserEmail) $mail->addTo('vsita@collectfanatics.com', 'Vincent Sita');
        if('dnall@collectfanatics.com' !== $uploadUserEmail) $mail->addCc('dnall@collectfanatics.com', 'Daniel Nall');
        if('fcisneros@collectfanatics.com' !== $uploadUserEmail) $mail->addCc('fcisneros@collectfanatics.com', 'Francisco Cisneros');
        if('cmarrero@collectfanatics.com' !== $uploadUserEmail) $mail->addCc('cmarrero@collectfanatics.com', 'Christian Marrero');

        $topps_coord = $dup->getProject()->production_coordinator_topps;
        $topps_coord_email = null;

        if($topps_coord) {
            $topps_coord = $users->fetchById($topps_coord);
            if($topps_coord) {
                $topps_coord_email = $topps_coord['email'];
                if($topps_coord['email'] != $uploadUserEmail) $mail->addCc($topps_coord['email'], "{$topps_coord['first_name']} {$topps_coord['last_name']}");
            }
        }

		if('ETanelli@collectfanatics.com' != $uploadUserEmail && 'ETanelli@collectfanatics.com' != $assocManagerEmail && 'ETanelli@collectfanatics.com' != $topps_coord_email) $mail->addCc('ETanelli@collectfanatics.com', 'Evan Tanelli');
	}
	else
	{
		$subject  = 'TESTING - ' . $subject;
	}

	//$mail->addCc('krio@rex3.com', 'Kevin Rio');

    if(!empty($uploadUserEmail))
        $mail->addTo($uploadUserEmail, $uploadUserName);

	$mail->setFrom('noreply@rex3.com', 'TCF Data Repository');
	$mail->setSubject($subject);
	$mail->setBodyHtml($message);

	try {
		$mail->send();
	} catch (Exception $e) {
		error_log($e);
		$notT = new Notifications();
		$notT->createFromZendMail($mail);
	}
}


?>
