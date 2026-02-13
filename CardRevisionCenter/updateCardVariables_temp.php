<?php

require_once('conn.php');

if (isset($_REQUEST['projectId']))
	$projectId = $_REQUEST['projectId'];
else   
    throw new Exception('Missing parameter: projectId');  

if (isset($_REQUEST['cardId']))
	$cardId = $_REQUEST['cardId'];
else
	throw new Exception('Missing parameter: cardId');
    
if (isset($_REQUEST['panelId']))
	$panelId = $_REQUEST['panelId'];
else
	throw new Exception('Missing parameter: panelId');
    
if (isset($_REQUEST['subsetId']))
	$subsetId = $_REQUEST['subsetId'];
else
	throw new Exception('Missing parameter: subsetId');
    
if (isset($_REQUEST['topps_card_id']))
	$topps_card_id = $_REQUEST['topps_card_id'];
else
	throw new Exception('Missing parameter: topps_card_id');

                     
                $variableRes = mysql_query("    SELECT
                                                    card_variables.id AS cardVariableId,
                                                    card_variables.variable_value,
                                                    cards.topps_card_id,
                                                    cards.id, 
                                                    subset_variables.name, 
                                                    subset_variables.composition_data_target_field,
                                                    subset_variables.source_table
                                                FROM 
                                                    cards
                                                    INNER JOIN card_panels ON cards.id = card_panels.card_id
                                                    INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
                                                    INNER JOIN subset_variables ON subset_panels.id = subset_variables.subset_panel_id
                                                    INNER JOIN card_variables ON subset_variables.id = card_variables.subset_variable_id
                                                WHERE 
                                                    cards.subset_id='$subsetId'
                                                    AND
                                                    card_variables.card_panel_id='$panelId'
                                                    AND 
                                                    subset_variables.source_table = ''
                                                    AND 
                                                    card_variables.is_locked != '1'
                                                GROUP BY subset_variables.name");

                $cardImageRes = mysql_query("   SELECT 
                                                    *
                                                FROM 
                                                    card_images
                                                WHERE 
                                                    card_images.card_panel_id='$panelId'");
                                                  

if(isset($_POST['save'])) {
    
    if(isset($_POST['cardVariables'])) {
        
        foreach($_POST['cardVariables'] as $varKey => $varVal) {
            
            mysql_query("UPDATE card_variables SET variable_value='" . mysql_real_escape_string($varVal) . "' WHERE id='$varKey'");
        }
    }
    
    if(isset($_POST['imageVariables'])) {
        
        foreach($_POST['imageVariables'] as $imgKey => $imgVal) {
            
            if(isset($_POST['needsRetouching'][$imgKey]))
                $needsRetouching = 1;
            else 
                $needsRetouching = 0;
                
            if(isset($_POST['needsRecropping'][$imgKey]))
                $needsRecropping = 1;
            else 
                $needsRecropping = 0;
                
            mysql_query("UPDATE card_images SET needs_retouching='$needsRetouching', needs_recropping='$needsRecropping'  WHERE id='$imgKey'");
        }
    } 
    
    Header("Location: updateCardVariables.php?projectId={$projectId}&cardId={$cardId}&subsetId={$subsetId}&panelId={$panelId}&topps_card_id={$topps_card_id}&isPopoup=1&edited=1");
    exit();
                  
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Update Card Variables</title>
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

<?php
	if(isset($_GET['edited'])) { 
    
        echo '
        The changes have been applied.
        
        <br/>
        
        <form method="post">
        <input type="button" class="button2" value="Close Window"
        onclick="window.close()">
        </form>'; 
    }
?>

<h5>Card Variables</h5>

<form id="form1" name="form1" method="post" action="">
	<input type="hidden" name="projectId" value="<?php echo htmlentities($projectId); ?>" />
	<input type="hidden" name="cardId" value="<?php echo htmlentities($cardId); ?>" />    
    <input type="hidden" name="subsetId" value="<?php echo htmlentities($subsetId); ?>" />
    <input type="hidden" name="panelId" value="<?php echo htmlentities($panelId); ?>" />
    <input type="hidden" name="topps_card_id" value="<?php echo htmlentities($topps_card_id); ?>" />

	
<?php

if(mysql_num_rows($variableRes) == 0) {
    
    echo "<div class='error_message round'>No variables found for the card panel $panelId</div>";
    
    if(mysql_num_rows($variableRes) == 0 && mysql_num_rows($cardImageRes) == 0) { echo '<form method="post"><input type="button" class="button2" value="Close Window" onclick="window.close()"/></form>'; } 
    
}  else {

while ($variableRow = mysql_fetch_assoc($variableRes)) {
    
$targetField = $variableRow['composition_data_target_field'];

if(!empty($targetField)) {
    
        $checkTargetSizeRes = mysql_query("SHOW COLUMNS IN composition_data_records");    
        $targetFieldSize = 0;
    
        while($checkTargetRow = mysql_fetch_assoc($checkTargetSizeRes)) {
        
            if($checkTargetRow['Field'] == $targetField) {
                
               if($checkTargetRow['Type'] == 'text') { 
                   
                   $targetFieldSize = 1; 
                   break;
               }
            }
        
        }   

} else {
    
    $targetFieldSize = 0;    
}

    
?>

        <div>
		
			<label style="padding-top: 2px; padding-bottom: 4px; margin-bottom: 0; text-transform: capitalize;"><?php echo htmlentities($variableRow['name']); ?></label>
            
            <?php if($targetFieldSize == 1) { ?>
            <textarea style="padding-top: 0; margin-top: 0; height: 100px; width: 400px;" name="cardVariables[<?php echo $variableRow['cardVariableId'];?>]"><?php echo htmlentities($variableRow['variable_value']); ?></textarea>
            <?php } else { ?>
			<input style="width: 400px;" type="text" name="cardVariables[<?php echo $variableRow['cardVariableId'];?>]"  value="<?php echo htmlentities($variableRow['variable_value']); ?>"/>
            <?php } ?>
            
        </div>
		
<?php
    
    }
    
    
    echo "<br/><br/><hr/>";

}
?>
	
    
<?php if(mysql_num_rows($cardImageRes) > 0) { ?>

	<h5>Card Images</h5>
    
    <table cellpadding="0" cellspacing="0" style="width: 480px;"> 
          <thead> 
		<tr>
            <th scope="col">Card ID</th>
            <th scope="col">Side</th>
			<th scope="col">Position</th>
			<th scope="col">Needs Retouching?</th>
			<th scope="col">Needs Recropping?</th>
		</tr>
        
        </thead> 
          <tbody> 
        
    <?php while ($cardImageRow = mysql_fetch_assoc($cardImageRes)) { ?>

		<tr>
            <td><?php echo htmlentities($topps_card_id); ?></td>
			<td><?php echo htmlentities($cardImageRow['card_panel_side']); ?></td>
            <td><?php echo htmlentities($cardImageRow['image_position']); ?></td>
            
			<td>
			<input type="checkbox" name="needsRetouching[<?php echo htmlentities($cardImageRow['id']); ?>]" 
				<?php if ($cardImageRow['needs_retouching']) echo ' checked '; ?>
				id="needsRetouching[<?php echo htmlentities($cardImageRow['id']); ?>]" value="1" /></label></td>
			<td>
			<input type="checkbox" name="needsRecropping[<?php echo htmlentities($cardImageRow['id']); ?>]" 
				<?php if ($cardImageRow['needs_recropping']) echo ' checked '; ?>
				id="needsRecropping[<?php echo htmlentities($cardImageRow['id']); ?>]" value="1" /></label></td>
            
            <input type="hidden" name="imageVariables[<?php echo htmlentities($cardImageRow['id']); ?>]"/>
		</tr>
        
    <?php } ?>

	</tbody>
</table>
    
<?php } ?>
    
	<p>
	<?php if(mysql_num_rows($variableRes) > 0 || mysql_num_rows($cardImageRes) > 0) { ?><input type="submit" name="save" class="button2" value="Update" /><?php } ?>
	</p>

</form>

</div>

</div>

</div>

<div id="footer" style="width: 550px;"></div> 

</body>
</html>