<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Teams.php');
require_once('../includes/class.Users.php');


$usersTable = new Users();

$message = '';
$city = '';
if (isset($_GET['name'])) {
    $city = (isset($_GET["city"])) ? $_GET["city"] : '';
    $name = $_GET['name'];

    mysql_query("START TRANSACTION");
    if ($name != '') {
        $message = insert($city, $name);
    }else{
        $message = '<center><font color="#FF0000"><big><strong>Please insert City and Team.</strong></big></font></center>'; 
    }

}

    function insert($city, $name){    

        try{

            $team_id = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $city.$name));
            $select = "SELECT count(id) as count_row FROM teams WHERE id = '" . $team_id . "'";
            $count_exist = mysql_fetch_assoc(mysql_query($select));

            if($count_exist['count_row'] > 0){
                $message = '<center><font color="#FF0000"><big><strong>Team ID already exists:'. $team_id .'.</strong></big></font></center>';
            }else{
                $string_query = "INSERT INTO teams 
                                            (id, city, name) 
                                    VALUES 
                                            ('". $team_id ."', '".$city."', '".$name."')"; 

                if(mysql_query($string_query)){            
                    $message = '<center><font color="#1ea727"><big><strong>The team "'.$city.' '.$name.'" was inserted successfully.</strong></big></font></center>';
                }else{	
                    $message = '<center><font color="#FF0000"><big><strong>Error try to insert.</strong></big></font></center>';
                }
            }
           
            mysql_query("COMMIT");
        }catch (Exception $e){
            mysql_query("ROLLBACK");
            echo $e->getMessage();	
        }
        return $message;
    }

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Teams</title>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <link href="../ProofReviewCenter/css/tooltip.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.4.custom.js"></script>
        <script src="../ProofReviewCenter/js/attention_box.js"></script>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/css/jquery-ui-1.8.2.custom.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <link rel="stylesheet" href="../css/dash_project_details.css" type="text/css" />
  
        <style>
            .divTableWithFloatingHeader{
                top: 25px;
            }
            .dataTables_paginate,
            .dataTables_info{
                margin-top: 25px;
            }
            #divAddTeams input{
                margin-right: 20px;    
                margin-left: 7px;
            }
            .d-none{
                display: none;
            }
            .alert-message{
                margin-top: 10px;
                font-weight: 600;
            }
            fieldset {
                display: block;
                margin-inline-start: 2px;
                margin-inline-end: 2px;
                padding-block-start: 0.35em;
                padding-inline-start: 0.75em;
                padding-inline-end: 0.75em;
                padding-block-end: 0.625em;
                min-inline-size: min-content;
                border-width: 1px;
                border-style: groove;
                border-color: rgb(192, 192, 192);
                border-image: initial;
            }

        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <fieldset>
                <legend>Add a Team:</legend>
                <div style="display: flex; height: 28px; line-height: 28px;" id="divAddTeams">
                    City: 
                    <input type="text" name="city" id="team_city" value=""/>
                    Name: 
                    <input type="text" name="name" id="team_name" value=""/>
                    <button type="submit" id="addTeam" class="btn btn-success" style="font-size: 12px;">Add Team</button>

                    
                </div>

            </fieldset>
           <!-- <hr/> -->

            <div class="alert-message"><?php echo  $message;?></div>
            <table cellpadding="0" cellspacing="0" id="teamDetailTable">
                      <thead>
                        <tr>
                            <th id="dash_id" class="removable">ID</th>
                            <th id="dash_city" class="removable">City</th>
                            <th id="dash_name" class="removable">Name</th>
                        </tr>
                    </thead>
                      <tbody id="table_body">
                        <?php
                                $teams = mysql_query("SELECT id, city, name, updated_by, dt_updated FROM teams ORDER BY id");
								while($team = mysql_fetch_assoc($teams))
								{
                        ?>
                                    <tr class="teamRow" id="team_<?php echo $team['id']; ?>">
                                        <td> <?php echo $team['id']; ?> </td>
                                        <td> <?php echo $team['city']; ?> </td>
                                        <td> <?php echo $team['name']; ?> </td>
                                    </tr>
                        <?php } ?>        
                    </tbody>
            </table>

        </div>
</div>

<script type="text/javascript">
 

    function isNumber(n) {
        return !isNaN(parseFloat(n)) && isFinite(n);
    }

    $(document).ready(function() {
		var ctrlPressed = false;
		$(window).keydown(function(evt) {
		  if (evt.which == 17) { // ctrl
		    ctrlPressed = true;
		  }
		}).keyup(function(evt) {
		  if (evt.which == 17) { // ctrl
		    ctrlPressed = false;
		  }
		});

		
        history.pushState(null, "", "Teams.php");

       implementDatatables();

       function implementDatatables()
       {
                    $("#teamDetailTable").dataTable({
                		// "aaSorting": [],
                        // "aaSorting": [[1,'asc']],
                        "aaSorting": [[0,'asc']],
                        "iDisplayLength": 999999,
                        "aoColumns": [
                        null,
                        null,
                        null
						// { "bVisible": false }
                		],
                        "bAutoWidth": false,
                        "oLanguage": {
                			"sLengthMenu": 'Display <select>'+
								'<option value="99999">All</option>'+
                				'<option value="15">15</option>'+
                				'<option value="30">30</option>'+
                				'<option value="45">45</option>'+
                			 	'</select> records'
                		}
                	});
                $("#teamDetailTable").stickyTableHeaders();
       }

       
		$("#teamDetailTable_length").append($("#DashFilters"));

        $("#teamDetailTable").find("tr").find(".all_approved").each(function() {
            $(this).parent().addClass("green");
        });

        $('#addTeam').click(function () {
           
            if($('#team_name').val() != ''){
                    window.location = "Teams.php?city="+$('#team_city').val()+"&name="+$('#team_name').val();  
            }

        })
        

});
</script>

<script type="text/javascript" src="../script/jquery.stickytableheaders.js"></script>
<script type="text/javascript" src="../script/hide_headers_and_footers.js"></script>

<?php include('../includes/footer.php'); ?>