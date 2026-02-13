<?php
require_once('../login/loginChecker.php');
require_once('../ProofReviewCenter/class.Proof.php');
require_once('../includes/class.ProofSetAdditionalRequests.php');
require_once('../includes/class.Projects.php');

if(!isset($_GET['impositionId'])) die('No impositionId provided.');
if(!isset($_GET['side'])) die('No side provided.');

$proofs = Proof::get_proofs_by_impo($_GET['impositionId'], $_GET['side']);

if(!count($proofs)) die('No proofs could be found for this imposition side.');

$latestProof = array_pop($proofs);
$latestProof->get_proofed_by();

if(!$latestProof->is_returned) die('The latest proof set for this imposition has not been returned yet.');

$addlReqT = new ProofSetAdditionalRequests();

$errors = array();

if(isset($_POST) && isset($_POST['impo_request'])) {
    $requestText = trim($_POST['impo_request']['request']);
    if(empty($requestText)) $errors[] = 'Please enter a request.';
    if(!count($errors)) {
        $addlReq = array (
            'proof_set_id' => $_POST['impo_request']['proof_set_id'],
            'request' => $requestText,
            'updated_by' => $User->id
        );
        $addlReqT->insert($addlReq);

        require_once('Zend/Mail.php');
        require_once('Zend/Mail/Transport/Smtp.php');

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $mail->setFrom("noreply@rex3.com", "Topps Card Factory");

        if(TCF_APP_ENV == 'PROD') {
            $projectsT = new Projects();
            $project = $projectsT->fetchById($latestProof->project_id);
            if($project) {
                $coordinator = $project->get_coordinator();
                $mail->addTo($coordinator->email, $coordinator->first_name.' '.$coordinator->last_name);
            } else {
                $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
            }
        } else {
            $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
        }

        $mail->setSubject("Instant Imposition Annotation - {$latestProof->file_name}");
        $emailBody = "A new instant imposition annotation has been added to {$latestProof->file_name} <br/><br/>";
        $emailBody .= $User->getFirstInitialLastName().": ".$requestText."<br/><br/>";
        $emailBody .= "<a href='".URL_APPLICATION_BASE."ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$latestProof->project_id}&display_by=imposition&imposition_id={$latestProof->imposition_id}&panel_side={$_GET['side']}'>View the annotation center</a>";

        $mail->setBodyHtml($emailBody);
        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }
}

$requests = $addlReqT->fetchByImpositionIdAndSide($latestProof->imposition_id, $latestProof->card_panel_side);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>TCF</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <style type="text/css">

        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h3>Imposition requests</h3>
            <ol class="ol-main">
                <?php
                if(!$requests || !count($requests)) {
                    echo "<li>No requests have been submitted.</li>";
                } else {
                    foreach($requests as $request) {
                        $addressed_disp = (empty($request->is_addressed)) ? 'Not Addressed' : "Addressed";
                        echo "<li>
                             {$request->dt_updated_str}
                             - {$request->updated_by_user->username}
                             - {$addressed_disp}
                             - {$request->request}</li>";
                    }
                }
                ?>
            </ol>
            <h3>Add another request</h3>
            <?php if(count($errors)) { ?><span style="color: red;"><?php echo implode(' | ', $errors); ?></span><?php } ?>
            <form method="post" action="">
                <textarea name="impo_request[request]" style="width: 250px; height: 55px;"></textarea>
                <input type="hidden" value="<?php echo $latestProof->id; ?>" name="impo_request[proof_set_id]"/>
                <input style="clear: both; display: block; margin-top: 15px;" type="Submit" value="Add Request"/>
            </form>
        </div>
    </div>
    <script type="text/javascript">

    </script>
<?php include('../includes/footer.php'); ?>