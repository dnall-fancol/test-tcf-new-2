<?php

require_once('../includes/config.inc.php');
    
if (isset($_REQUEST['proofSetId']))
	$proofSetId = $_REQUEST['proofSetId'];
else
	throw new Exception('Missing parameter: proofSetId');
    
                    $query = "SELECT
                                proof_set_pages.topps_card_id, 
                                proof_set_pages.card_panel_side,
                                proof_set_pages.card_panel_code
                              FROM  
                                proof_sets
                              INNER JOIN
                                proof_set_pages ON proof_sets.id = proof_set_pages.proof_set_id                                    
                              WHERE 
                                proof_sets.id ='{$proofSetId}'
                              ORDER BY
                                proof_set_pages.topps_card_id";
                                
$res = mysql_query($query);
                                                                     
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Update Card Variables</title>
<script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
<link rel='stylesheet' href='../css/styles.css' type='text/css' media='all' />
<link rel='stylesheet' href='../css/login.css' type='text/css' media='all' />
<link rel='stylesheet' href='../css/form.css' type='text/css' media='all' />
</head>

<body>

<div id="contatiner" style="width: 550px;">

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

<div id="content" style="width: 550px;">

<div id="main_content" class="fullwidth"> 

<h5>Cards in Proof Set</h5>

        <div>
         
            <table cellpadding="0" cellspacing="0" id="projectListTable"> 
                      <thead> 
                        <tr> 
                          <th>Topps Card ID</th>
                          <th>Panel Side</th>
                          <th>Panel Code</th>
                        </tr> 
                      </thead> 
                      <tbody id="table_body">
                      
                        <?php
         
                             while($cardsOutForProofArr = mysql_fetch_assoc($res))
                             {
                                echo "<tr>";
                                echo "<td>{$cardsOutForProofArr['topps_card_id']}</td>";
                                echo "<td>{$cardsOutForProofArr['card_panel_side']}</td>";
                                echo "<td>{$cardsOutForProofArr['card_panel_code']}</td>";
                                echo "</tr>";
                             }
                         
                        ?>
                                                    
            		  </tbody>
            </table>    	
                           
        </div>   

</div>

</div>

</div>

<div id="footer" style="width: 550px;"></div> 

</body>
</html>