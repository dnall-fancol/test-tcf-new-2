<?php

$emailString = "

{$this->messageBody}


";

/*
$emailString .= "

	<html lang=\"en\">
<head>

	<meta content=\"text/html; charset=utf-8\" http-equiv=\"Content-Type\" />
	<title>Topps Card Factory Email</title>
	
</head>
<body marginheight=\"0\" background=\"http://dev.rex3.com/Krio/ToppsCardFactory/Excel_V2/images/bg.png\" topmargin=\"0\" marginwidth=\"0\" bgcolor=\"#E3E3E3\" offset=\"0\" leftmargin=\"0\">

<!-- wrapper table - needed as some readers strip the <html>, <head> and <body> tags -->	
<table background=\"http://dev.rex3.com/Krio/ToppsCardFactory/Excel_V2/images/bg.png\" cellspacing=\"0\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" bgcolor=\"#E3E3E3\" width=\"100%\" cellpadding=\"0\"><tr><td>
	
	<br />	
		
	<table rules=\"none\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"600\" cellpadding=\"0\"><tr><td>

		
		<table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"560\" cellpadding=\"0\"><tr>
			<td class=\"logo\" valign=\"top\" width=\"160\">
			
				<a href=\"http://toppscardfactory.rex3.com/\" style=\"color: #2A5DB0;\"><img src=\"http://dev.rex3.com/Krio/ToppsCardFactory/images/logoemail.png\" border=\"0\" height=\"50\" alt=\"\" /></a>
	
			</td>
			<td  align=\"right\" valign=\"middle\" width=\"400\">
			
				<p>
					  <a href=\"http://toppscardfactory.rex3.com/\" style=\"color: #3a3a3a; text-decoration: underline;\">Home</a> 
					| <a href=\"http://toppscardfactory.rex3.com/Dashboard/DashMain.php\" style=\"color: #3a3a3a; text-decoration: underline;\">Dashboard</a> 
					| <a href=\"http://toppscardfactory.rex3.com/Excel_V2/recentUploads.php\" style=\"color: #3a3a3a; text-decoration: underline;\">Recent Subject List Uploads</a> 
				</p>  
			
			</td>	
		</tr></table>

		
	<!-- END HEADER CONTENT -->
	
	</td></tr></table>
		
	<br />
		
	<table rules=\"none\" cellspacing=\"0\" border=\"1\" bordercolor=\"#d6d6d6\" frame=\"border\" align=\"center\" style=\"font-size: 12px; border-color: #d6d6d6 #d6d6d6 #d6d6d6 #d6d6d6; border-collapse: collapse; font-family: Arial, sans-serif; line-height: 20px; color: #666666; border-spacing: 0px; border-width: 1px 1px 1px 1px; border-style: solid solid solid solid; background: #ffffff;\" bgcolor=\"#ffffff\" width=\"600\" cellpadding=\"0\"><tr><td>
	
	<img src=\"http://dev.rex3.com/Krio/ToppsCardFactory/Excel_V2/images/module-divider-3.gif\" height=\"40\" alt=\"\" width=\"600\" />
	
	<!-- START MAIN CONTENT. ADD MODULES BELOW -->	

		<!-- Module #4 | 2 columns, 400px, 20px spacer, 120px  -->
		<table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"540\" cellpadding=\"0\">
           
            <tr>
            			
				<td valign=\"top\" width=\"400\">
                
					<p>{$this->messageBody}</p>
		
				</td>";
                
if(!empty($this->referenceLinksStr))
{
    $emailString .= "<td width=\"20\"><img src=\"http://dev.rex3.com/Krio/ToppsCardFactory/Excel_V2/images/spacer20x20.gif\" height=\"20\" alt=\"\" width=\"20\" /></td><!-- spacer column -->
    				<td valign=\"top\" width=\"120\">
    									
    					<h4 style=\"font-size: 14px; font-family: Arial, sans-serif; color: #000;\">Reference Links</h4>
    		
    					<ul style=\"padding-left: 16px; margin-left: 0;\">
                            {$this->referenceLinksStr}
    					</ul>
    				
    				</td>";
}
				
$emailString .= "</tr>
		</table>";

if(!empty($this->imagesStr))
{
    $emailString .=	"

        <!-- End Module #4 -->
	
		<img src=\"http://dev.rex3.com/Krio/ToppsCardFactory/Excel_V2/images/module-divider.gif\" height=\"61\" alt=\"\" width=\"600\" />

		<!-- Module #4 | 2 columns, 400px, 20px spacer, 120px  -->
		<table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"540\" cellpadding=\"0\">
			<tr>
			
				<td valign=\"top\" width=\"400\">
				
					<h3 style=\"font-size: 16px; font-family: Arial, sans-serif; color: #000;\">Attached Images</h3>

					{$this->imagesStr}

				</td>
				
			</tr>
		</table>

		<!-- End Module #4 -->";
}

$emailString .=	"

	<!-- END MAIN CONTENT -->

	<!--  -->				
		
		<img src=\"http://dev.rex3.com/Krio/ToppsCardFactory/Excel_V2/images/module-divider-3.gif\" height=\"40\" alt=\"\" width=\"600\" />
		
		<table cellspacing=\"0\" style=\"font-size: 12px; border-bottom: 1px solid #D0D0D0; font-family: Arial, sans-serif; line-height: 20px; color: #666666; border-top: 1px solid #D0D0D0;\" bgcolor=\"#efefef\" cellpadding=\"0\">
			<tr>
				
				<td height=\"45\" valign=\"middle\" width=\"30\">&nbsp;</td>
				
				<td height=\"45\" valign=\"middle\" width=\"120\"><b style=\"color: #333333;\">TCF quicks links:</b></td>

				
				<td height=\"45\" valign=\"middle\" width=\"25\">
					<a href=\"http://toppscardfactory.rex3.com/\" title=\"\" style=\"color: #3a3a3a; text-decoration: none;\"><img src=\"http://dev.rex3.com/Krio/ToppsCardFactory/images/icons/subjectlist.png\" border=\"0\" height=\"24\" alt=\"\" width=\"24\" /></a> 	 
				</td>
				<td height=\"45\" valign=\"middle\" width=\"88\">
					&nbsp;&nbsp;<a href=\"http://toppscardfactory.rex3.com/\" title=\"\" style=\"color: #3a3a3a; text-decoration: none;\">Homepage</a>
				</td>
				
				<td height=\"45\" valign=\"middle\" width=\"25\">
					<a href=\"http://toppscardfactory.rex3.com/ObjectManagementTools/ProjectList.php\" title=\"\" style=\"color: #3a3a3a; text-decoration: none;\"><img src=\"http://dev.rex3.com/Krio/ToppsCardFactory/images/icons/tools_32.png\" border=\"0\" height=\"24\" alt=\"\" width=\"24\" /></a>	 
				</td>

				<td height=\"45\" valign=\"middle\" width=\"88\">
					&nbsp;&nbsp;<a href=\"http://toppscardfactory.rex3.com/ObjectManagementTools/ProjectList.php\" title=\"\" style=\"color: #3a3a3a; text-decoration: none;\">Projects</a>
				</td>
				
				<td height=\"45\" valign=\"middle\" width=\"25\">
					<a href=\"http://toppscardfactory.rex3.com/Dashboard/DashMain.php\" title=\"\" style=\"color: #3a3a3a; text-decoration: none;\"><img src=\"http://dev.rex3.com/Krio/ToppsCardFactory/images/icons/board.png\" border=\"0\" height=\"24\" alt=\"\" width=\"24\" /></a>	 
				</td>
				<td height=\"45\" valign=\"middle\" width=\"88\">				 
					&nbsp;&nbsp;<a href=\"http://toppscardfactory.rex3.com/Dashboard/DashMain.php\" title=\"\" style=\"color: #3a3a3a; text-decoration: none;\">Dashboard</a>				
				</td>

				
				<td height=\"45\" valign=\"middle\" width=\"25\">
					<a href=\"http://toppscardfactory.rex3.com/ProofReviewCenter/selectProofSet.php\" title=\"\" style=\"color: #3a3a3a; text-decoration: none;\"><img src=\"http://dev.rex3.com/Krio/ToppsCardFactory/images/icons/review.png\" border=\"0\" height=\"24\" alt=\"\" width=\"24\" /></a> 	 
				</td>
				<td height=\"45\" valign=\"middle\" width=\"88\">
					&nbsp;&nbsp;<a href=\"http://toppscardfactory.rex3.com/ProofReviewCenter/selectProofSet.php\" title=\"\" style=\"color: #3a3a3a; text-decoration: none;\">Proofs</a>
				</td>
				
			</tr>
		</table>

		<img src=\"http://dev.rex3.com/Krio/ToppsCardFactory/Excel_V2/images/module-divider-3.gif\" height=\"25\" alt=\"\" width=\"600\" />
		
		<table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"540\" cellpadding=\"0\">
			<tr>

				<td width=\"20\"><img src=\"http://dev.rex3.com/Krio/ToppsCardFactory/Excel_V2/images/spacer20x20.gif\" height=\"20\" alt=\"\" width=\"20\" /></td><!-- spacer column -->
				<td align=\"left\" valign=\"top\" width=\"510\">
				
					<p>
					   This email was sent from the Topps Card Factory.
					   <a style=\"color: #2A5DB0;\" href=\"mailto:krio@rex3.com\">Report a problem</a>
					</p>
					
				</td>

			</tr>
		</table>
		
		<img src=\"http://dev.rex3.com/Krio/ToppsCardFactory/Excel_V2/images/module-divider-3.gif\" height=\"30\" alt=\"\" width=\"600\" />
			
	<!--  -->
			
	</td></tr></table>
	
	<br />
	
	<table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"560\" cellpadding=\"0\">
	<tr><td align=\"center\" valign=\"top\">
	
	<!-- START FOOTER CONTENT -->

		
		<p>Sent through the <b style=\"color: #333333;\">Topps Card Factory</b>. Powered by Rex3.</p>
	
	<!-- END FOOTER CONTENT -->
	
	</td></tr></table>
	
	<br />
		
<!-- ///////////////////////////////////// End Content  ///////////////////////////////////// -->
</td></tr></table><!-- end wrapper table-->	

</body>
</html> 

";
*/

?>