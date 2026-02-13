<?php
include "XMPplanEngine.php";

if ($_POST) {
    if (isset($_POST["createplan"])) {
        CreateNewPlan();
        echo "NEW PLAN CREATED <a href='../MultiPlanManager/plan_DL.php?filename=" . basename($_POST['desplan']) . "'>Download</a>";
    } else if ($_POST['submit'] == "Submit") {
        if (pathinfo($_FILES["srcPLAN"]["name"], PATHINFO_EXTENSION) !== 'plan'
                || pathinfo($_FILES["desPLAN"]["name"], PATHINFO_EXTENSION) !== 'plan') {
            die("Error: Bad file extension.");
        }

        $SourcePlanDIR = $_FILES["srcPLAN"]["tmp_name"];
        $TargetPlanDIR = $_FILES["desPLAN"]["tmp_name"];
        $SourcePlanXML = planCoderLoader($SourcePlanDIR, "IMPORT");
        $TargetPlanXML = planCoderLoader($TargetPlanDIR, "IMPORT");
        copy($_FILES['srcPLAN']['tmp_name'], "../MultiPlanManager/plan_temp/src_temp/" . basename($_FILES['srcPLAN']['name']));
        copy($_FILES['desPLAN']['tmp_name'], "../MultiPlanManager/plan_temp/des_temp/" . basename($_FILES['desPLAN']['name']));
    }
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html lang="en" xmlns="http://www.w3.org/1999/xhtml"> 
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=unicode">
    <meta name="keywords" content="Multi Plan Manager" />
    <meta name="description" content="Multi Plan Manager" />
    <title id='Description'>Multi Plan Manager</title>
    <link rel="stylesheet" href="../jq_files/jqwidgets/styles/jqx.base.css" type="text/css" />
	<link rel="stylesheet" href="../jq_files/jqwidgets/styles/jqx.ui-darkness.css" type="text/css" />
	<link rel="stylesheet" type="text/css" href="mpm-style.css"/>
    <script type="text/javascript" src="../jq_files/scripts/gettheme.js"></script>
    <script type="text/javascript" src="../jq_files/scripts/jquery-1.8.2.min.js"></script>
    <script type="text/javascript" src="../jq_files/jqwidgets/jqxcore.js"></script>
	<script type="text/javascript" src="../jq_files/jqwidgets/jqxdata.js"></script>
    <script type="text/javascript" src="../jq_files/jqwidgets/jqxbuttons.js"></script>
    <script type="text/javascript" src="../jq_files/jqwidgets/jqxscrollbar.js"></script>
    <script type="text/javascript" src="../jq_files/jqwidgets/jqxpanel.js"></script>
    <script type="text/javascript" src="../jq_files/jqwidgets/jqxdragdrop.js"></script>
    <script type="text/javascript" src="../jq_files/jqwidgets/jqxtree.js"></script>
    <script type="text/javascript" src="../jq_files/jqwidgets/jqxcheckbox.js"></script>
    <script type="text/javascript" src="../jq_files/jqwidgets/jqxexpander.js"></script>
    <script type="text/javascript" src="../jq_files/jqwidgets/jqxsplitter.js"></script>
	<script type="text/javascript" src="mpm-ui.js"></script>
</head>
<body style='float: center;width:75%;' >
	<table style='float: center;width:100%;'>
		<tr>
			<table style='float: center; width:100%;' >
			</table>
		</tr>
		<tr>
			<td style='float: center; width:100%;' align="center">
				<table align="center" cellpadding="10px" cellspacing="10px" width="99%">
			    	<form action="index.php" method="post" enctype="multipart/form-data">
						<tr>
							<td align="right">
								<span class='jqx-widget-content-ui-darkness'>Source Plan:</span>
								<input type="file" name="srcPLAN" id="srcPLAN">
							</td>
							<td align="left">
								<span class='jqx-widget-content-ui-darkness'>Target Plan:</span>
								<input type="file" name="desPLAN" id="desPLAN">
							</td>
						</tr>
						<tr>
							<td colspan='2' align='center'>
								<input style='float: center;' id="submit" type="submit" name="submit" value="Submit">
							</td>
						</tr>
					</form>
				</table>
			</td>
			<td align="center">
				<table style='float: left; margin-left: 0px;' align="center" cellpadding="0px" cellspacing="0px" width="99%">
				
		    		<tr>
						<td colspan='1' width=650px align="center" class='jqx-rc-t-ui-darkness jqx-widget-header-ui-darkness'>
							<h1 style='margin: 0 auto; color:#59b4d4; text-align: center;'>
								<?php
									if(isset($_POST['submit']))
									{
										echo "<span style='color:#fff;'>Source Plan: </span>".substr($_FILES["srcPLAN"]["name"],0,-5);
									}
								?>
							</h1>
						</td>
						<td></td>
						<td width=650px align="center" class='jqx-rc-t-ui-darkness jqx-widget-header-ui-darkness'>
							<h1 style='color:#ffaf0f; text-align: center;'>
								<?php
									if(isset($_POST['submit']))
									{
										echo "<span style='color:#fff;'>Target Plan: </span>".substr($_FILES["desPLAN"]["name"],0,-5);
									}
								?>
							</h1>
						</td>
					</tr>
					<tr>
						<div style='float: center;' id='jqxWidget'>
							<td colspan='1' align='center'>
							    <div id="splitterA" style='background-color:black;float: left; margin-left: 0px;' class='jqx-rc-b-ui-darkness'>
									<div>
										<div id='treeA' style='background-color:black;float: left; margin-left: 0px;'>
							                <ul>
												<?php
												if(isset($_POST['submit']))
												{
													echo generatePlanDisplay($SourcePlanXML,"src");
												}
												?>
											</ul>
							            </div>
									</div>
									<div align="left" id="ContentPanelA"></div>
								</div>
							</td>
							<td colspan='1' align='center'>
								<div style='margin-left: 10px; margin-right: 10px; float: center;'>
									<div style='margin-top: 10px;'>
					                    <input type="button" id='Display' value="DEBUG" />
										<input style='margin-top: 10px;border-color: #FF0000;border-style: solid;border-width: 2px;padding: 1px;'type="button" id='Remove' value="Remove >>" />
					                    <input style='margin-top: 10px;'type="button" id='ExpandAllsrc' value="Expand Source" />
					                    <input style='margin-top: 10px;'type="button" id='CollapseAllsrc' value="Collapse Source" />
					                    <input style='margin-top: 10px;'type="button" id='ExpandAlldes' value="Expand Target" />
					                    <input style='margin-top: 10px;'type="button" id='CollapseAlldes' value="Collapse Target" />
					                </div>
									<div>
										<form action="index.php" method="post" >
											<div style='margin-top: 10px;'>
												<input type="hidden" id="adors" name="adors" value="">
												<input type="hidden" id="groups" name="groups" value="">
												<input type="hidden" id="srcplan" name="srcplan" value="<?php echo $_FILES["srcPLAN"]["name"]; ?>">
												<input type="hidden" id="desplan" name="desplan" value="<?php echo $_FILES["desPLAN"]["name"]; ?>">
												<input type="hidden" id="createplan" name="createplan" value="createplan">
						                		<input type="submit" id="CreatePlan" value="CreatePlan"/>
						               		</div>
										</form>
					            	</div>
								</div>
							</td>
							<td colspan='1' align='center'>	
								<div id="splitterB" style='float: left;'class='jqx-rc-b-ui-darkness'>
									<div>
										<div  id="treeB" style='float: left; margin-left: 0px;'>
							                <ul>
												<?php
												if(isset($_POST['submit']))
												{
													echo generatePlanDisplay($TargetPlanXML,"");
												}
												?>
											</ul>
							            </div>
									</div>
									<div align="left" id="ContentPanelB"></div>
								</div>
							</td>
					    </div>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</body>
</html>
