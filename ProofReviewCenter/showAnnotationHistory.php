<?php

require_once('../includes/config.inc.php');

if (isset($_REQUEST['proofSetId']))
	$proofSetId = $_REQUEST['proofSetId'];
else throw new Exception('Missing parameter: proofSetId');  

if (isset($_REQUEST['projectCode']))
	$projectCode = $_REQUEST['projectCode'];
else throw new Exception('Missing parameter: projectCode');  
    
if (isset($_REQUEST['fileSide'])){
    
    $fileSide = $_REQUEST['fileSide'];
    if($fileSide == 'BK') $fileSide = 'B';
    else $fileSide = 'F';
    
} else throw new Exception('Missing parameter: fileSide');
    
if($projectCode == 'Test') throw new Exception('This is an invalid project code.'); 

$proofSetInfo = mysql_query("SELECT * FROM proof_sets WHERE id='$proofSetId'");
$proofSetInfoObj = mysql_fetch_object($proofSetInfo);
$pdfPageTitle = $proofSetInfoObj->file_name;
$getAllFromProj = mysql_query("SELECT * FROM proof_set_pages WHERE proof_set_id='$proofSetId'");   

$prevPage = '';

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Update Card Variables</title>
<script src="js/jquery-1.4.2.min.js"></script>
<script src="js/jquery-ui-1.8.1.custom.min.js"></script>
<script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script> 
<link rel='stylesheet' href='../css/styles.css' type='text/css' media='all' />
<link rel='stylesheet' href='../css/login.css' type='text/css' media='all' />
<link rel='stylesheet' href='../css/form.css' type='text/css' media='all' />
<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
</head>

<body>

<div id="contatiner" style="width: 750px;">

    <?php include('../login/loginChecker.php'); ?>
    <!-- START HEADER --> 
    <div id="header"> 
    
        <!-- START LOGO --> 
        <div id="logo"> 
            <img src="../images/logo.png" title="Topps Card Factory" width="450" height="75" />        
        </div> 
        
        <!-- END LOGO --> 
    
    </div> 
    <!-- END HEADER -->

<div id="content" style="width: 750px;">

<div id="main_content" class="fullwidth"> 

<h5>Annotation history for <?php echo "$pdfPageTitle"; ?> and previous versions.</h5>

<table cellpadding="0" cellspacing="0" id="projectListTable"> 
          <thead> 
            <tr> 
              <th>Card</th> 
              <th>Panel</th> 
              <th>Side</th> 
              <th>Pg</th>
              <th>History</th>
            </tr> 
          </thead> 
          <tbody id="table_body">  
            
            
            <?php $i = 0; ?>        
            <?php while($pages = mysql_fetch_assoc($getAllFromProj)) { ?>
        		<tr class="<?php echo ($i&1) ? "odd" : ""; ?>" id="card_<?php echo $pages['id']; ?>">
        			<td><?php echo $pages['topps_card_id']; ?></td>
        			<td><?php echo $pages['card_panel_code']; ?></td>
        			<td><?php echo $pages['card_panel_side']; ?></td>
        			<td><?php echo $pages['page_number']; ?></td>
                    
                    <td>
                    
                        <?php $getAllFromCardAndProj = mysql_query("SELECT * FROM proof_set_pages WHERE project_code='$projectCode' AND topps_card_id='{$pages['topps_card_id']}' AND card_panel_side='$fileSide'"); ?>     
                
                        <?php $annoNum = 0; while($allCards = mysql_fetch_assoc($getAllFromCardAndProj)) { ?>
                         
                            <?php $getFileInfo = mysql_query("SELECT * FROM proof_sets WHERE id='{$allCards['proof_set_id']}'"); ?>  
                            
                             <?php while($fileInfo = mysql_fetch_assoc($getFileInfo)) { ?> 
                                                             
                                <?php $annotation = mysql_query("SELECT * FROM proof_set_page_annotations WHERE proof_set_page_id='{$allCards['id']}' ORDER BY dt_updated DESC");  ?>   
                                
                                    <?php
										while($anno = mysql_fetch_assoc($annotation)) {
											$getStetRes = mysql_query("SELECT * FROM proof_set_page_annotation_notes WHERE annotation_id='{$anno['id']}'");
                                            $getCommentRes = mysql_query("SELECT * FROM proof_set_page_annotation_comments WHERE annotation_id='{$anno['id']}'");
									?>
                                        <ol class="ol-main">
                                            <?php

                                                if($prevPage + 1 == $pages['page_number'])
                                                        $annoNum += 1;

                                            ?>

                                            <li value="<?php echo $annoNum; ?>">
                                            <?php
                                                $userName = $Login->getSpecificUserInfo($anno['updated_by'], 'username');
                                                $annotationDate = date("m/d/y", strtotime($anno['dt_updated']));
												if(mysql_num_rows($getStetRes) > 0) {
													echo "<del>{$anno['annotation']} <span style='color: green;'>{$annotationDate}</span> <span style='color: #067EBD;'>{$userName}</span></del>";
												} else {
													echo "{$anno['annotation']} <span style='color: green;'>{$annotationDate}</span> <span style='color: #067EBD;'>{$userName}</span>";
												}

                                            ?>
											<?php
											    while($stet = mysql_fetch_assoc($getStetRes)) {
                                                    $annotationDate = date("m/d/y", strtotime($stet['dt_updated']));
                                                    $userName = $Login->getSpecificUserInfo($stet['updated_by'], 'username');
                                                    echo "<br/><b>{$stet['note']} <span style='color: green;'>{$annotationDate}</span> <span style='color: #067EBD;'>{$userName}</span></b>";
												}
                                            ?>

                                            <?php
                                                while($comment = mysql_fetch_assoc($getCommentRes)) {
                                                    $annotationDate = date("m/d/y", strtotime($comment['date_added']));
                                                    $userName = $Login->getSpecificUserInfo($comment['user_id'], 'username');
                                                    echo "<br/><b>{$comment['comment']} <span style='color: green;'>{$annotationDate}</span> <span style='color: #067EBD;'>{$userName}</span></b>";
                                                }
                                            ?>
                                            </li>
                                        </ol>
                                    <?php } ?>
                                
                             <?php } ?>                   
                                                           					
                        <?php } ?>
                    
                    </td>
                    
        		</tr>
                <?php $i++; ?>
            <?php $prevPage = $pages['page_number']; } ?>
            
            
		</tbody>
</table>


</div>

</div>

</div>

<div id="footer" style="width: 550px;"></div> 

<script type="text/javascript">
	
    $(document).ready(function() { 
        
        $("#projectListTable").tablesorter();         
    });
    
</script>

</body>
</html>