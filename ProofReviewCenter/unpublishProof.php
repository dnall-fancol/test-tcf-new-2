<?php
    if(isset($_REQUEST['unpublish'])) {
        require_once('../includes/config.inc.php');
        require_once('../includes/class.ProofSets.php');
        require_once('../includes/class.DashCronAPI.php');
        $proof_sets_table = new ProofSets();
        $proof_sets_table->unpublish_proof($_REQUEST['unpublish'], $_REQUEST['reason']);
        DashCronAPI::create_refresh_queue_entry_by_proof($_REQUEST['unpublish'], 55);
        exit();
    }
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Select Proof Set | Unpublish</title>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
	<script src="js/jquery-ui-1.8.1.custom.min.js"></script>
	<script src="js/attention_box-min.js"></script>
    <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
    <link href="../css/styles.css" rel="stylesheet" media="all" type="text/css" />
	<link href="css/attention_box.css" media="screen" rel="stylesheet" />

    <style type="text/css">
     #proofListTable a { text-decoration: none; }
     #proofListTable a:hover { text-decoration: underline; }
     .review { color: #000 !important; }
     .viewAnnotations { color: #067EBD !important; }
     .checkOut { color: red !important; }
	 .checkOut:hover { text-decoration: underline; cursor: pointer; }
     select { margin-right: 10px !important;}
     .viewCardList { border-bottom: none; color: #067EBD; text-decoration: none; }
     .viewCardList:hover { border-bottom: 1px dotted #067EBD; text-decoration: none !important; }
	#subsetSelect { max-width: 200px; }
	.blue-text { color: #067EBD; text-decoration: none; }
	.proof_subs {
		display: inline;
		float: right;
		color: #067EBD;
		text-decoration: none;
	}
	.proof_subs:hover {
		border-bottom: 1px dotted #067EBD;
	}
    </style>
</head>
<body>
<!-- START CONTAINER -->
 <div id="contatiner">
<?php
require_once('../includes/header.php');
require_once('../includes/config.inc.php');
require_once('class.ProofDisplayHelper.php');
$proofHelper = new ProofDisplayHelper();
$centerRes = $proofHelper->get_for_center();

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

if(isset($_REQUEST['sport']) && $_REQUEST['sport'] != 'Sport')
    $sportToShow = $_REQUEST['sport'];
else
    $sportToShow = null;

$projectsInProofSet = array();

$sportCategoryRes = mysql_query("SELECT id, name FROM project_categories");

?>
    <?php include('../includes/menu.php'); ?>

    <!-- START CONTENT -->
    <div id="content">
    <!-- START MAIN CONTEMT -->
    <div id="main_content_noUse">

<?php
if (mysql_num_rows($centerRes) > 0)
{
?>
	<div id="proof_top_info">
		<div class="left">
			<h2 style="margin-bottom: 0; display: inline">Admin Tools: Unpublish proofsets</h2>
			<a class="proof_subs" href="../Messaging/proof_subscriptions.php">Proof Subscriptions</a>
            <form style="display: block; margin-bottom: 15px;" action="" method="get">
                &nbsp;&nbsp;&nbsp;<select name="project" id="projectSelect">
                  <option <?php echo ($projectToShow == null) ? 'selected' : ''; ?> value='Project'>Project</option>
                </select>
                &nbsp;&nbsp;&nbsp;<select name="side">
                   <option <?php echo ($sideToShow == null) ? 'selected' : ''; ?> value='Side'>Side</option>
                   <option <?php echo ($sideToShow == 'FR') ? 'selected' : ''; ?> value='FR'>FR</option>
                   <option <?php echo ($sideToShow == 'BK') ? 'selected' : ''; ?> value='BK'>BK</option>
                </select>
                &nbsp;&nbsp;&nbsp;<select name="status">
                   <option <?php echo ($statusToShow == null) ? 'selected' : ''; ?> value='Status'>Status</option>
                   <option <?php echo ($statusToShow == 'Checked out') ? 'selected' : ''; ?> value='Checked out'>Checked out</option>
                   <option <?php echo ($statusToShow == 'Not checked out') ? 'selected' : ''; ?> value='Not checked out'>Not checked out</option>
                </select>
				&nbsp;&nbsp;&nbsp;<select name="sport">
					<option value='Sport'>Sport</option>
				   <?php while ($sport = mysql_fetch_assoc($sportCategoryRes)) { ?>
                   		<option <?php echo ($sportToShow == $sport['id']) ? 'selected' : ''; ?> value='<?php echo $sport['id']?>'><?php echo $sport['name']?></option>
				   <?php } ?>
                </select>
                <input class="button2" style="display: inline;" type="submit" value="Filter"/>
                <?php if($projectToShow != null || $subsetToShow != null || $sideToShow != null || $statusToShow != null) echo '<a href="selectProofSet.php" class="button2" style="display: inline; margin-left: 20px;">View All/Reset</a>'; ?>
           	</form>
		</div>
	</div>
	<div id="table_results">

	<table id="proofListTable">
    <thead>
		<tr>
			<th scope="col" width="200">Action</th>
			<th scope="col">File Name</th>
			<th scope="col">Status</th>
            <th scope="col" width="55">Date <br/> Posted</th>
		</tr>
    </thead>
    <tbody>
    <?php $i = 0; $subsetsBeingShown = Array(); ?>
	<?php
	$projectCodeOptions = Array();
	while($proofSet = mysql_fetch_assoc($centerRes))
	{
		$is_checked_out = ($proofSet['date_checked_out'] == '0000-00-00 00:00:00') ? false : true;
		$proofSetProjectCodeArr1 = explode('_', $proofSet['file_name']);
        $is_licensor = (!empty($proofSet['licensor_num'])) ? true : false;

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

	   	$query = "SELECT
                   proof_set_pages.topps_card_id,
                   proof_set_pages.project_code
                 FROM
                   proof_set_pages
                 WHERE
                   proof_set_pages.proof_set_id='{$proofSet['id']}'
				   AND proof_set_pages.is_blank='0'
                 ORDER BY
                   proof_set_pages.id DESC
                 LIMIT 1";

       $res = mysql_query($query);

       $obj = mysql_fetch_object($res);
	   $project_category_id = null;
       if(is_object($obj))
       {
           $cardInThisProofSet = $obj->topps_card_id;
           $projectForThisProofSet = $obj->project_code;

           $getSubsetRes = mysql_query("SELECT
                                           subsets.id,
                                           subsets.name,
										   projects.project_category_id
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
               $proofSetSubsetId = $objGetSub->id;
               $proofSetSubsetName = $objGetSub->name;
			   $project_category_id = $objGetSub->project_category_id;

               $projectsInProofSet["{$i}~{$projectForThisProofSet}"] = "{$proofSetSubsetId}~{$proofSetSubsetName}";

               if(!array_key_exists($proofSetSubsetId, $subsetsBeingShown) && !in_array($proofSetSubsetName, $subsetsBeingShown))
               {
                   $subsetsBeingShown["$proofSetSubsetId"] = $proofSetSubsetName;
               }
           }
       }

	   if($sportToShow != null && $project_category_id != null) {
           if($project_category_id != $sportToShow)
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
           }

           if($proofSetSide != $sideToShow)
                continue;
       }

       if($statusToShow != null)
       {
			if($is_checked_out)
				$proofSetStatus = 'Checked out';
			else
				$proofSetStatus = 'Not checked out';

           if($proofSetStatus != $statusToShow)
                continue;
       }

	?>

		<tr id="<?php echo $proofSet['id']; ?>" class="<?php echo ($i&1) ? "odd" : ""; ?>">
			<td id="<?php echo $proofSet['id']; ?>">
                <a href="javascript:;" class="unpublish">Unpublish</a>
                <input style="margin-left: 10px;" type="text" />
			</td>
			<td>
                <?php
                    if($is_licensor) {
                        echo "<img title='Licensor Proof' alt='Licensor Proof' style='width: 12px;' src=\"../images/star.png\"/>";
                    }
                    echo substr(htmlentities($proofSet['file_name']), 0, -4);
                ?>
            </td>
			<td><?php
				if ($is_checked_out)
				{
					echo 'Checked out ' . htmlentities($proofSet['check_out_user']);
                    $notCheckedOut = false;
				}
				else
				{
					echo 'Not checked out';
                    $notCheckedOut = true;
				}
				?></td>
            <td>

            <?php

                if(date("m/d/Y", strtotime($proofSet['date_published'])) == "12/31/1969")
                {
                    echo '';
                }
                else
                {
                    echo date("m/d/Y", strtotime($proofSet['date_published']));
                }

            ?>

            </td>

		</tr>
        <?php $i++; ?>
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
if(isset($projectCodeOptions)) {
    foreach($projectCodeOptions as $option) {
       echo "<script type=\"text/javascript\">";

       if($projectToShow == $option)
        echo "$(\"#projectSelect\").append(\"<option selected value='{$option}'>{$option}</option>\")";
       else
        echo "$(\"#projectSelect\").append(\"<option value='{$option}'>{$option}</option>\")";

       echo "</script>";
    }
}

?>
    </div><!-- END MAIN CONTENT -->
</div> <!-- END CONTENT -->
<script type="text/javascript">

    $(document).ready(function() {

		var file_path = '';
		var file_name = '';
        var subsetSelector = "<p style='display: inline; padding-right: 5px; padding-left: 3px;'></p> <select name='subset' id='subsetSelect'><option value='Subset'>Subset</option>";

        <?php

            $jsonProjects = json_encode($projectsInProofSet);
            echo "var jsonProjects = $jsonProjects;";

        ?>

        $('#projectSelect').bind('change', function() {

            $("#subsetSelect").empty();
            var projectCodeSelected = $(this).val();
            $('#subsetSelect').append("<option value='Subset'></option>");
            var subs = [];
            $.each(jsonProjects, function(Index,val) {
                $Indexi = Index.split('~');
                var $projCo = $Indexi[1];

                if($projCo == projectCodeSelected)
                {
                    var valSplit = val.split('~');
                    if(valSplit[1] != '')
                    {
                        if($.inArray(valSplit[0], subs) === -1) {
                            $('#subsetSelect').append("<option value='" + valSplit[0] +"'>" + valSplit[1] +"</option>");
                            subs.push(valSplit[0]);
                        }
                    }
                }
            });
        });

        <?php

            $addedArr = array();
            natsort($subsetsBeingShown);

            foreach($subsetsBeingShown as $subKey => $subVal)
            {
                if(!in_array($subVal, $addedArr))
                {
                    if($subsetToShow == $subKey)
                        echo "subsetSelector = subsetSelector + \"<option selected value='{$subKey}'>{$subVal}</option>\";";
                    else
                        echo "subsetSelector = subsetSelector + \"<option value='{$subKey}'>{$subVal}</option>\";";
                }

                $addedArr[] = $subVal;
            }

        ?>

        subsetSelector = subsetSelector + "</select>";

        $(subsetSelector).insertAfter("#projectSelect");

        $("#proofListTable").tablesorter({sortList: [[1,0]]});

        $("tr").hover(
              function () {
                $(this).children().addClass("hover");
              },
              function () {
                $(this).children().removeClass("hover");
              }
        );

        $("a.unpublish").live('click', function() {
            var proof_set_id = $(this).parent().attr('id');
            var reason = $(this).parent().children('input').val();
            if(reason == '') { alert('Please enter a note.'); return; }
            var that = this;
            $.ajax({
                type: "POST",
                url: "unpublishProof.php",
                data: "unpublish="+proof_set_id+"&reason="+reason,
                dataType: "text",
                success: function(data) {
                    $(that).parent().empty().append('Unpublished');
                }
            });
        });
    });

</script>

<?php include('../includes/footer.php'); ?>