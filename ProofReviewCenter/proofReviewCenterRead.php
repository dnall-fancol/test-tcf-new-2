<?php

        include('conn.php');
        $id = mysql_real_escape_string($_GET['id']);
        $res = mysql_query("SELECT * FROM proof_sets WHERE id='$id'");
        $obj = mysql_fetch_object($res);
        
        if(is_object($obj)) {
            $filename = $obj->file_name;
        } else {
            $id = 'Error loading document. Please try again at a later time.';
            $filename = '';
        }

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd"> 
<html xmlns="http://www.w3.org/1999/xhtml"> 
<head> 
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" /> 
<title>Proof Review Center</title>  
<link href="../css/styles.css" rel="stylesheet" media="all" type="text/css" /> 
<link href="css/proof_review_center.css" rel="stylesheet" media="all" type="text/css" /> 
<link href="css/attention_box.css" media="screen" rel="stylesheet" />
<script src="js/jquery-1.4.2.min.js"></script>
<script src="js/jquery-ui-1.8.1.custom.min.js"></script>
<script src="js/attention_box-min.js"></script>

</head>  
<body> 
 
<!-- START CONTAINER -->    
 <div id="contatiner"> 
    
    <?php include('../includes/header.php'); ?>
    
    <?php include('../includes/menu.php'); ?>
    
    <!-- START CONTENT --> 
    <div id="content"> 
    
    <div id="proof_top_info"> 
        <div class="left">
            <h2>Proofset: <?php echo $id; ?> &nbsp; &raquo; &nbsp; PDF File: <?php echo $filename; ?></h2>
            
        </div>  

    </div>
    
    <!-- START SECONDARY CONTENT -->    
    <div class="secondary_content"> 
 
		<!-- START SIDEBAR --> 
   		<div class="sidebar"> 
 
        <h1 class="h1">Options</h1> 
            <p style="text-align: center; padding-top: 10px;">Read only version.</p>
            <a id="export_to_csv" class="button2" href="#" title="">Export to CSV</a>
            <a id="reload_proof" class="button2" href="#" title="">Refresh Proof</a> 
                                   
        </div> 
       <!-- END SIDEBAR --> 
    
    </div> 
    <!-- END SECONDARY CONTEMT --> 
     
    <!-- START MAIN CONTEMT --> 
    <div id="main_content"> 
        
        <div id="table_results">        
            <!-- START TABLE --> 
            <table> 
              <thead> 
                <tr> 
                  <th width="25">Status</th> 
                  <th width="45">Card ID</th> 
                  <th width="35">Panel</th>
                  <th width="30">Side</th> 
                  <th>Annotations</th>  
                </tr> 
              </thead> 
              <tbody id="rowsContainer"> 
                                                  
              </tbody> 
            </table>         
        </div>
                           
    </div><!-- END MAIN CONTENT --> 
 
</div> <!-- END CONTENT --> 

</div> <!-- END CONTAINER -->
 
 
<!-- START FOOTER --> 
<div id="footer"> 
    <p>Copyright &copy; 2010 Topps. All Rights Reserved | Powered by <a href="http://www.rex3.com">Rex3</a>
</div> 
<!-- END FOOTER --> 

<script type="text/javascript">
	
    $(document).ready(function() {
	   
        $.ajax({
               type: "POST",
               url: "class.ProofReview.php",
               data: "showAll=1&proofSetID=<?php echo $_GET['id']; ?>",
               dataType: "html",
               success: function(msg) {
                                                    
                $("#rowsContainer").empty();
                $("#rowsContainer").append(msg);     
                remove_read_only();             
               }
         });      
	});
    
    function remove_read_only() {
                                
        $(".deleteAnnotation").remove();            
        $(".showAnnotationBox").remove(); 
        $("input:checkbox").remove(); 
        $("td:first-child  ").remove(); 
        $("td:last-child  ").remove();            
    }     
        
    $("#reload_proof").click(reload_proof);
    
    function reload_proof() {
                                
        $.ajax({
               type: "POST",
               url: "class.ProofReview.php",
               data: "showAll=1&proofSetID=<?php echo $_GET['id']; ?>",
               dataType: "html",
               success: function(msg) {
                                                    
                $("#rowsContainer").empty();
                $("#rowsContainer").append(msg);
                remove_read_only();                                 
               }
         });
         
    } 
    
    $('#export_to_csv').live('click', function() {
        	   
        $.ajax({
               type: "POST",
               url: "class.ProofReview.php",
               data: "csv=1&proofSetID=<?php echo $_GET['id']; ?>",
               dataType: "html",
               success: function(msg) { 
                                    
                    document.location = msg;
                                                                                                                         
               }
         });       
	});    
         
        
</script>   

    </body> 
</html>