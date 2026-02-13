<?php
require_once('../login/loginChecker.php');
require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Users.php');
@session_start();
$currentByUserId = $_SESSION['Login']['UserID'];
$projectsTable = new Projects();
$projects = $projectsTable->fetchActive('code ASC');
$usersTable = new Users();
$users = $usersTable->fetchAllActiveUsers();
$subscriptions = mysql_query("SELECT 
							  	CONCAT(u.first_name, ' ', u.last_name) AS user_subscribing_to_name,
							    u.id AS user_subscribing_to_id,
							    p.code AS project_subscribing_to_code,
							    p.id AS project_subscribing_to_id,
							    pas.id AS sub_id
							  FROM 
							  	proof_assignment_subscriptions pas
							  INNER JOIN users u ON pas.user_subscribing_to = u.id
							  INNER JOIN projects p ON pas.project_subscribing_to = p.id
							  WHERE
							  	pas.user_id='{$currentByUserId}'
							  ORDER BY
								u.first_name");
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF:: Messaging Center Proof Notifications</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="css/msging.css" type="text/css" media="screen" title="custom" charset="utf-8" />
        <style type="text/css">
        .openProject { border-bottom: none; color: #067EBD; text-decoration: none; }
        .openProject:hover { border-bottom: 1px dotted #067EBD; text-decoration: none !important; }
        #main_content { min-height: 350px;}
		h6 { display: block; margin-top: 20px !important; }
		#resetPrefs {
			text-decoration: none;
			color: #666;
		}
		#resetPrefs:hover {
			text-decoration: underline;
		}
		select { margin: 0px 4px !important; }
		.notification_sub:hover {
			color: red;
			cursor: pointer;
		}
        </style>
	</head>
<body>
 <div id="contatiner"> 

<?php include('../includes/header.php'); ?>

<?php include('../includes/menu.php'); ?>
  
<!-- START CONTENT --> 
    <div id="content"> 
         
<!-- START MAIN CONTEMT --> 
    <div id="main_content" class="fullwidth"> 
    
    <?php include('message_menu.php'); ?>	

<div id="messaging_center">	

<h4 class="head" style="display: block; clear: both; padding-top: 15px;">Proof Notifications</h4>

	<h6>Your proof notifications</h6>
	<p>
		<?php
			if(mysql_num_rows($subscriptions) == 0) echo "You have not setup any notifications.";
			while($subscription = mysql_fetch_assoc($subscriptions)) {
				echo "<span id=\"{$subscription['sub_id']}\" class=\"notification_sub\">{$subscription['user_subscribing_to_name']} :: {$subscription['project_subscribing_to_code']}</span> <br/>";
			}
		?>
	</p>
	
	<h6>Add a new notification</h6>
	
	<p>Notify me when 
		<select id="user_subscribing_to">
			<?php
				echo "<option value=\"0\"></option>";
				foreach($users as $user) {
					if(stripos($user['company'], 'rex') === false)
						echo "<option value=\"{$user['id']}\">{$user['first_name']} {$user['last_name']}</option>";
				}
			?>
		</select> 
		receives a proof assignment for 
		<select id="project_subscribing_to">
			<?php
				echo "<option value=\"0\"></option>";
				foreach($projects as $project) {
					echo "<option value=\"{$project['id']}\">{$project['code']}</option>";
				}
			?>
		</select>
		.
	</p>

</div> <!-- END MESSAGING CENTER -->
</div><!-- END MAIN CONTENT --> 
</div> 
<!-- END CONTENT -->
<script type="text/javascript">
	$(document).ready(function() {
		var user_subscribing_to = 0;
		var project_subscribing_to = 0;
		var user_id = <?php echo "\"{$currentByUserId}\""; ?>;
		
		function save_new_subscription() {
			project_subscribing_to = $("#project_subscribing_to").val();
			user_subscribing_to = $("#user_subscribing_to").val();
			if(project_subscribing_to != 0 && user_subscribing_to != 0) {
				$.ajax({
                       type: "GET",
                       async: true,
					   cache: false,
                       url: "proof_subscriptions_save.php",
                       data: "user_id=" + user_id + "&project_subscribing_to=" + project_subscribing_to + "&user_subscribing_to=" + user_subscribing_to + "",
                       dataType: "text",
                       success: function() {
					   		window.location = "proof_subscriptions.php";
                       }
                 });
			}
		}
		
		$("#project_subscribing_to").change(function() {
			save_new_subscription();
		});
		
		$("#user_subscribing_to").change(function() {
			save_new_subscription();
		});
		
		$(".notification_sub").click(function() {
			var delete_id = $(this).attr('id');
			$.ajax({
                   type: "GET",
                   async: true,
				   cache: false,
                   url: "proof_subscriptions_save.php",
                   data: "delete=" + delete_id + "",
                   dataType: "text",
                   success: function() {
				   		window.location = "proof_subscriptions.php";
                   }
             });
		})
	});
</script>
<?php include('../includes/footer.php'); ?>