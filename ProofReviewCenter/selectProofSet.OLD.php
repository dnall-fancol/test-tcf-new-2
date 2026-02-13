<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CumulusAssetRecords.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.ProofSetAdditionalRequests.php');

$cars = new CumulusAssetRecords('cumulus_mirror_topps_proofs');
$proofSets = new ProofSets();
$proofSetsToReview = array();
//get all asset records that have been published
$selectToReview = $cars->select()
					   ->where($cars->getColumnName('Published'));

$carsToReview = $cars->fetchAll($selectToReview);

//loop through and make sure we have a proof set created for each one, otherwise skip
foreach ($carsToReview as $car)
{
	//attempt to get proofset
	$proofSet = $proofSets->fetchById($car->RECORD_ID);
	
	//if proof set found, add it to array to be displayed
	if ($proofSet)
	{
		$proofSetsToReview[$proofSet->file_name] = $proofSet->toArray();
		$proofSetsToReview[$proofSet->file_name]['check_out_user'] = $car[$cars->getColumnName('Check out User')];
		$proofSetsToReview[$proofSet->file_name]['reviewed'] = $car[$cars->getColumnName('Reviewed')];
	}
	
	//clean up
	unset($proofSet);
}

//clean up 
unset($carsToReview);

//sort by file name
ksort($proofSetsToReview);

if(isset($_REQUEST['project']) && $_REQUEST['project'] != 'Project')
    $projectToShow = $_REQUEST['project'];
else
    $projectToShow = null;
    
if(isset($_REQUEST['subset']) && $_REQUEST['subset'] != 'Subset')
    $subsetToShow = $_REQUEST['subset'];
else
    $subsetToShow = null;
    
if(isset($_REQUEST['side']) && $_REQUEST['side'] != 'Side')
    $sideToShow = $_REQUEST['side'];
else
    $sideToShow = null;
    
if(isset($_REQUEST['status']) && $_REQUEST['status'] != 'Status')
    $statusToShow = $_REQUEST['status'];
else
    $statusToShow = null;

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Select Proof Set</title>
<script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
<script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
<script type="text/javascript" src="js/fancybox/jquery.fancybox-1.3.1.pack.js"></script> 
<script type="text/javascript" src="js/fancybox/jquery.easing-1.3.pack.js"></script> 
<link href="../css/styles.css" rel="stylesheet" media="all" type="text/css" /> 
<style type="text/css">
     #proofListTable a { text-decoration: none; }
     #proofListTable a:hover { text-decoration: underline; }
     .review { color: #000 !important; }
     .viewAnnotations { color: #067EBD !important; }
     .checkOut { color: red !important; }
     select { margin-right: 10px !important;}
     .requestsList {
    
            margin-left: 20px !important;
            padding-left: 0 !important;
            list-style-type: decimal; 
            margin-top: 10px;
        }
</style>
<link rel="stylesheet" href="js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
</head>

<body>
<!-- START CONTAINER -->    
 <div id="contatiner"> 
    
    <?php include('../includes/header.php'); ?>
    
    <?php include('../includes/menu.php'); ?>
    
    <!-- START CONTENT --> 
    <div id="content"> 
    <!-- START MAIN CONTEMT --> 
    <div id="main_content_noUse"> 
        

 
<?php
if (count($proofSetsToReview))
{
?>
	<div id="proof_top_info"> 
		<div class="left">
			<h2 style="margin-bottom: 0;">Please click on a proof set to review</h2>
           <form action="" method="get" style="margin-bottom: 15px;">
                Project&nbsp;&nbsp;&nbsp;<select name="project" id="projectSelect"> 
                  <option <?php echo ($projectToShow == null) ? 'selected' : ''; ?> value='Project'>Project</option>
                   
                   
                </select>
                Side&nbsp;&nbsp;&nbsp;<select name="side">
                   <option <?php echo ($sideToShow == null) ? 'selected' : ''; ?> value='Side'>Side</option>                    
                   <option <?php echo ($sideToShow == 'FR') ? 'selected' : ''; ?> value='FR'>FR</option>
                   <option <?php echo ($sideToShow == 'BK') ? 'selected' : ''; ?> value='BK'>BK</option>
                </select>
                <input class="button2" style="display: inline;" type="submit" value="Filter"/>
                <?php if($projectToShow != null || $sideToShow != null || $statusToShow != null) echo '<a href="proofSetList.php" class="button2" style="display: inline; margin-left: 20px;">View All/Reset</a>'; ?>   
		
           	</form>
            </div>  
	</div>
	<div id="table_results">        
		<!-- START TABLE --> 
	<table id="proofListTable">
        <thead>
    		<tr>
    			<th scope="col">Action</th>
    			<th scope="col">File Name</th>
                <th scope="col">Proofset Notes</th>
                <th scope="col">Total CPS</th>
                <th scope="col">Approved</th>
                <th scope="col">Rejected</th>
                <th scope="col">Return Date</th>
                <th scope="col">Returned By</th>
    		</tr>
        </thead> 
        <tbody>       
	<?php
    
    $subsetsBeingShown = Array();                    
    $projectCodeOptions = Array();
	
    foreach ($proofSetsToReview as $proofSet)
	{
       if (!$proofSet['reviewed'])
	   {
		  continue;
	   }
       
       $proofSetProjectCodeArr1 = explode('_', $proofSet['file_name']);
                       
       
       
	   $query = "SELECT
                                    proof_set_pages.topps_card_id,
                                    proof_set_pages.project_code
                                  FROM  
                                    proof_set_pages                                      
                                  WHERE 
                                    proof_set_pages.proof_set_id='{$proofSet['id']}'
                                  ORDER BY
                                    proof_set_pages.id DESC
                                  LIMIT 1";
                                                
                        $res = mysql_query($query);
                                   
                        $obj = mysql_fetch_object($res);
                                        
                        if(is_object($obj))
                        {                            
                            $cardInThisProofSet = $obj->topps_card_id;
                            $projectForThisProofSet = $obj->project_code;
                            
                            $getSubsetRes = mysql_query("SELECT 
                                                            subsets.id,
                                                            subsets.name,
                                                            projects.active
                                                         FROM
                                                            cards
                                                         INNER JOIN
                                                            subsets ON cards.subset_id = subsets.id
                                                         INNER JOIN
                                                            components ON subsets.component_id = components.id
                                                         INNER JOIN
                                                            projects ON components.project_id = projects.id
                                                         WHERE
                                                            cards.topps_card_id='$cardInThisProofSet' AND projects.code='$projectForThisProofSet'");
                            
                            $objGetSub = mysql_fetch_object($getSubsetRes); 
                            
                            if(is_object($objGetSub))
                            {
                                // show proofs for only active projects
                                if($objGetSub->active != 1)
                                    continue;
                                    
                                $proofSetSubsetId = $objGetSub->id;
                                $proofSetSubsetName = $objGetSub->name;
                                
                                if(!array_key_exists($proofSetSubsetId, $subsetsBeingShown))
                                    $subsetsBeingShown["$proofSetSubsetId"] = $proofSetSubsetName;
                            }
                        }   
       
       					if(!in_array($proofSetProjectCodeArr1[0], $projectCodeOptions))
					       {
					            if($proofSetProjectCodeArr1[0] == $projectToShow)
					                array_unshift($projectCodeOptions, $proofSetProjectCodeArr1[0]);
					            else
					            {                                    
					                $projectCodeOptions[] = $proofSetProjectCodeArr1[0];
					            }
					       }
       
	   if($projectToShow != null)
       {
           $proofSetProjectCodeArr = explode('_', $proofSet['file_name']);
           $proofSetProjectCode = $proofSetProjectCodeArr[0];
           
           if($proofSetProjectCode != $projectToShow)
                continue;
       }
       
       if($subsetToShow != null)
       {       
           if(!isset($proofSetSubsetId) || empty($proofSetSubsetId) || !is_object($objGetSub))
                continue;
             
           if($proofSetSubsetId != $subsetToShow)
                continue;
       }
       
       if($sideToShow != null)
       {
           $proofSetSideArr = explode('_', $proofSet['file_name']);
           
           foreach($proofSetSideArr as $val1)
           {
                if(strpos($val1, 'FR') !== false)
                {
                    $proofSetSide = 'FR';
                }
                else if(strpos($val1, 'BK') !== false)
                {
                    $proofSetSide = 'BK';
                }
                else if(strpos($val1, 'FB') !== false)
                {
                    $proofSetSide = 'FB';
                }
           }
           
           if($proofSetSide != $sideToShow && ($proofSetSide != 'FB'))
                continue;
       }
       
       if($statusToShow != null)
       {
        
           $proofSetStatusArr = explode('_', $proofSet['reviewed']);
           
           foreach($proofSetStatusArr as $val2)
           {
                if ($proofSet['reviewed'])
				{
					$proofSetStatus = 'Reviewed';
				}
				else if (strlen(trim($proofSet['check_out_user'])))
				{
					$proofSetStatus = 'Checked out';
				}
				else
				{
					$proofSetStatus = 'Not checked out';
				}
           }
           
           if($proofSetStatus != "Reviewed")
                continue;
       }
	   
	?>
		<tr>
			<td><?php 
				if ($proofSet['reviewed'])
				{
					echo '<a class="viewAnnotations" href="getProofSetAnnotations.php?id=' 
						. htmlentities($proofSet['id']) 
						. '">View Annotations</a>'; 
				}	
				?></td>
			<td><?php echo substr(htmlentities($proofSet['file_name']), 0, strpos($proofSet['file_name'], '.')); ?></td>
                
             <td>
                <?php 
				
                    $proofNotesTable = new ProofSetAdditionalRequests();
                    $proofNotes = $proofNotesTable->fetchByProofSetId($proofSet['id']);
                    
                    if(count($proofNotes) > 0)
                    {
                        echo "<a href='#notes_{$proofSet['id']}' class='openNotes'>Requests</a>";
                        
                        echo "<div style=\"display: none;\">
                    
                                    <form id=\"notes_{$proofSet['id']}\" method=\"post\" action=\"\">  
                                    
                                        <h4>Notes</h4><ol class=\"requestsList\">"; 
                                        
                                        foreach($proofNotes as $note)
                                        {
                                            echo "<li>{$note['request']}</li>";
                                        }  
                                                                      
                        echo "      </ol></form>
                              </div>";
                    }
                                    
                ?>
            </td>
            <td><?php echo $proofSets->fetchTotalCPSInProof($proofSet['id']); ?></td>
            <td><?php echo $proofSets->fetchTotalCPSApprovedInProof($proofSet['id']); ?></td>
            <td><?php echo $proofSets->fetchTotalCPSRejectedInProof($proofSet['id']); ?></td>
            <td><?php $dateCheckedIn = date("m/d/y" , strtotime($proofSet['date_checked_in'])); if($dateCheckedIn == '12/31/69') echo ''; else echo $dateCheckedIn; ?></td>
		    <td>
                        <?php 
                                $fullNameArrProd = explode(' ', $Login->getSpecificUserInfo($proofSet['updated_by'], 'Full Name')); 
                                
                                if(is_array($fullNameArrProd) && count($fullNameArrProd) > 1)
                                    echo $fullNameArrProd[0][0] . ". " . $fullNameArrProd[1];
                        ?>
                    </td>
        </tr>
	<?php
	}
	?>
    </tbody>
	</table>
    </div>
<?php
}
else
{
?>
	<div id="proof_top_info"> 
		<div class="left">
			<h2>There are currently no proof sets under review.</h2>
			
		</div>  
	</div>
<?php
}
?>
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
        
        var subsetSelector = "<p style='display: inline; padding-right: 5px; padding-left: 3px;'>Subset</p> <select name='subset' id='subsetSelect'><option value='Subset'>Subset</option>";
        subsetsIds = new Array();

        <?php
            
            natsort($subsetsBeingShown);
        
            foreach($subsetsBeingShown as $subKey => $subVal)
            {
                if($subsetToShow == $subKey) 
                    echo "subsetSelector = subsetSelector + \"<option selected value='{$subKey}'>{$subVal}</option>\";";
                else
                    echo "subsetSelector = subsetSelector + \"<option value='{$subKey}'>{$subVal}</option>\";";

				echo "subsetsIds.push('{$subKey}');";
            }
        
        ?>

        subsetSelector = subsetSelector + "</select>";
        
        $(subsetSelector).insertAfter("#projectSelect");
        
        
        $("#proofListTable").tablesorter(); 
        
        $("tr").hover(
                  function () {
                    $(this).children().addClass("hover");
                  },
                  function () {
                    $(this).children().removeClass("hover");
                  }
        );
        
        
        var projectsArr = new Array();
        
        <?php
            foreach($projectCodeOptions as $option)
            {   
                if($projectToShow == $option) 
                    $selectedOne = $option;
                else 
                    echo "projectsArr.push('$option');";
            }
            
            if(isset($selectedOne))
                echo "projectsArr.unshift('$selectedOne');";
        ?>
        
        <?php if(isset($selectedOne)) { ?>  
            $("#projectSelect").append("<option selected value='" + projectsArr[0] + "'>" + projectsArr[0] + "</option>");
        <?php } ?>
        
        $.each(projectsArr, function() {
            
            if(this != projectsArr[0])
                $("#projectSelect").append("<option value='" + this + "'>" + this + "</option>");
        });   

		<?php if($projectToShow) { ?>
			
			subsetsStr = '';
			
			$.each(subsetsIds, function() {
				
				subsetsStr = subsetsStr + "" + this + ",";
			});
			
			setupSubsetFilter('<?php echo $projectToShow; ?>', subsetsStr);
		<?php } ?>
             
		$("#projectSelect").live("change", function() {
			
			var subsetsStr = '';
			var projectCode = $(this).val();
			
			$.each(subsetsIds, function() {
				
				subsetsStr = subsetsStr + "" + this + ",";
			});
			
			setupSubsetFilter(projectCode, subsetsStr);
		});
		
		function setupSubsetFilter(projectCode, subsetsStr)
		{
			$("#subsetSelect").fadeOut().empty();
			$("#subsetSelect").append("<option value='Subset'></option>");
			
			$.ajax({
                   type: "POST",
                   url: "class.ProofReview.php",
                   data: "filterSubsets=1&projectCode=" + projectCode + "&subsetsList=" + subsetsStr + "",
                   dataType: "json",
                   success: function(json) {
                    	var iterate = 0;
                       $.each(json, function() {
	
						 $("#subsetSelect").append("<option value='" + this['id'] + "'>" + this['name'] + "</option>");
						
						iterate++;
					   });   
					   
						if(iterate == 0)
							$("#subsetSelect").append("<option selected value='Subset'>No subsets found</option>");
							
					  $("#subsetSelect").fadeIn();                                                      			
                   }
             });
		}
        
        $(".openNotes").fancybox({
                        	'scrolling'		: 'no',
                        	'titleShow'		: false,
                            'autoDimensions': false,
                            'width'         : 500,
                            'height'        : 450,
                            'onStart'		: function() {
                                
                                                        
                        	},
                        	'onClosed'		: function() {
                        	   
                        	                                   
                        	}
                    });
        
    });
            
</script>

</body>
</html>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               