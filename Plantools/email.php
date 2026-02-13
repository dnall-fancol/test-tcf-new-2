<?php
require_once('../login/loginChecker.php');

if($_GET)
{
        if (!ctype_alnum($_GET['PROJECT'])) {
            die('Error: Project code not formatted correctly.');
        }

		$project = strtoupper($_GET['PROJECT']);
		
		$projectEmail_request = mysql_query(
		"SELECT projects.code, projects.id, users_rex3_pc.email AS 'rex_pc', users_tops_ab.email AS 'topps_abm', users_tops_ed.email AS 'topps_editor', projects.associate_project_manager AS 'apm'
		FROM projects
		INNER JOIN users users_rex3_pc ON users_rex3_pc.id = projects.production_coordinator
		INNER JOIN users users_tops_apm ON users_tops_apm.id = projects.associate_project_manager
		INNER JOIN users users_tops_ab ON users_tops_ab.id = projects.assistant_brand_manager
		INNER JOIN users users_tops_ed ON users_tops_ed.id = projects.subject_list_editor
		WHERE code = '".$project."'")  or die('Query failed. ' . mysql_error()); 
		
		$projectEmail_request = mysql_fetch_assoc($projectEmail_request);
		
		$rex_pc = $projectEmail_request['rex_pc'];
		// $projectEmail_request['topps_abm'];
		$sl_editor = $projectEmail_request['topps_editor'];
		
		
		$apm_request = mysql_query("Select users.email FROM users Where id = '".$projectEmail_request['apm']."'");
		$apm_request = mysql_fetch_assoc($apm_request);
		$tops_apm = $apm_request['email'];

		$body = "Hi%2C%0D%0A%0D%0A%0D%0A";
		$body .= "Thanks%2C%0D%0A";
		$body .= $User->first_name." ".$User->last_name."%0D%0A";
		$body .= "REX THREE%0D%0A";
		$body .= "15431 S.W. 14 Street%0D%0A";
		$body .= "Sunrise, FL 33326%0D%0A";
		$body .= "Tel: 954.452.8301 Ext:232%0D%0A";
		$body .= "Fax: 954.452.0569%0D%0A";
		$body .= "www.rex3.com";
		
		//mailto:cbutler@topps.com?cc=jbudke@rex3.com;msmith@topps.com&subject=14TBB1 - &Body=Hi%2C%0D%0A%0D%0A%0D%0AThanks%2C%0D%0AMarco+Ferrer%0D%0AREX+THREE%0D%0A15431+S.W.+14+Street%0D%0ASunrise%2C+FL+33326%0D%0ATel%3A+954.452.8301+Ext%3A256%0D%0AFax%3A+954.452.0569%0D%0Awww.rex3.com%0D%0A
		//$link_string = '<span style="font-size:50px">'.$project.'   <a href="mailto:'.$sl_editor.'?cc='.$rex_pc.';'.$tops_apm.'&subject='.$project.' - &Body=Hi,%0A%0A%0A%0AMarco%20Ferrer%0AREX%20THREE%0A15431%20S.W.%2014%20Street%0ASunrise,%20FL%2033326%0ATel:%20954.452.8301%20Ext:256%0AFax:%20954.452.0569%0Awww.rex3.com">EMAIL</a></span>';
		$link_string = '<span style="font-size:50px">'.$project.'   <a href="mailto:'.$sl_editor.'?cc='.$rex_pc.','.$tops_apm.',etanelli@collectfanatics.com&subject='.$project.' - &Body='.$body.'">EMAIL</a></span>';
		echo $link_string;
 
}

//<a href="mailto:test@example.com?subject=Hello&Body=This%20is%20line%20one%0A%0Athis%20is%20line%20two%0A%0Aand%20this%20is%20line%20three.">Click here to Email me</a>

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">

<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en-AU">
<head align='left'>
 <title>Project Notify</title>
 <meta http-equiv="content-type" content="application/xhtml; charset=UTF-8" />
</head>

<body>
       <form action="email.php" method="get">
          <tr>
            <td height="10" colspan='1' align='center'> Project Reps: </td>
            <td colspan='1' align='center'><input type="text" name="PROJECT" /></td>
            <td height="10" colspan='1' align='center'>
				<input type="submit" size="15"/>
            	
			</td>
          </tr>
        </form>
 </body>

</html>