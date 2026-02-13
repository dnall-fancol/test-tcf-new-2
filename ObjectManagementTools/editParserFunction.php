<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.SubsetVariables.php');
	$subsetVariableId = $_REQUEST["subsetVariableID"];
	$userID = $_REQUEST["userID"];
	

	if($us)

	if($subsetVariableId == "")
	{
		throw new Exception('Missing required parameter: subsetVariableID');
		exit;
	}
	if($userID == ""){
		throw new Exception('Missing required parameter: userID1');
	}
	$subsetVariablesClass = new Subsetvariables();
	
	
	//Adding Variable Name to page for display purposes - Marco
	$currentVariable = $subsetVariablesClass->fetchById($subsetVariableId);
	$variableName = $currentVariable->name;
	

	
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html  xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Add/Edit Parser for Variable</title>
		<script language="javascript" type="text/javascript" src="../script/edit_area_full.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script language="javascript" type="text/javascript">
			function trim (str, charlist) 
			{
			    str += '';
			    
			    if (!charlist) {
			         whitespace = " \n\r\t\f\x0b\xa0\u2000\u2001\u2002\u2003\u2004\u2005\u2006\u2007\u2008\u2009\u200a\u200b\u2028\u2029\u3000";
			    } else {
			        charlist += '';
			        whitespace = charlist.replace(/([\[\]\(\)\.\?\/\*\{\}\+\$\^\:])/g, '$1');    }
			    
			    l = str.length;
			    for (i = 0; i < l; i++) {
			        if (whitespace.indexOf(str.charAt(i)) === -1) {            str = str.substring(i);
			            break;
			        }
			    }
			        l = str.length;
			    for (i = l - 1; i >= 0; i--) {
			        if (whitespace.indexOf(str.charAt(i)) === -1) {
			            str = str.substring(0, i + 1);
			            break;        }
			    }
			    
			    return whitespace.indexOf(str.charAt(0)) === -1 ? str : '';
			}
			editAreaLoader.init(
									{
										id : "textarea_1",
										start_highlight : true,
										allow_toggle: false,
										language: "en",
										syntax: "php",
										toolbar : "save, |, search, go_to_line, fullscreen, |, undo, redo, |, change_smooth_selection, highlight, reset_highlight, word_wrap, |, syntax_selection, |, help",
										syntax_selection_allow: "css,html,js,php,python,vb,xml,c,cpp,sql,basic,pas",
										show_line_colors: true,
										save_callback : "saveParser",
										submit_callback : "validateFrmEditParser"
									}
								);
			function saveParser(id, content)
			{
				if(content == "")
				{
					alert('Content is empty');
					return false;
				}
				else
				{
					var obj = {
							  	method: 'get',
								url: 'requestHandler.php',
								onSuccess:cbFunc
							  }
				
					var myRequest = new Request(obj);
					myRequest.send('fetch=updateParserDefinition&id='+<?php echo $subsetVariableId; ?>+'&userID='+<?php echo $userID; ?>+'&definition='+trim(encodeURIComponent(content)));
				}
			}
			function validateFrmEditParser(id)
			{
				//alert(document.getElementById(id).value);
				/*if(document.getElementById(id).value == "")
				{
					alert('Please enter data parser definition');
					return false;
				}
				else
				{*/
					var obj = {
							  	method: 'get',
								url: 'requestHandler.php',
								onSuccess:saveAndExit
							  }
				
					var myRequest = new Request(obj);
					myRequest.send('fetch=updateParserDefinition&id='+<?php echo $subsetVariableId; ?>+'&userID='+<?php echo $userID; ?>+'&definition='+trim(encodeURIComponent(document.getElementById(id).value)));
				//}
			}
			function cbFunc(responseText, responseXML)
			{
				var response = trim(unescape(responseText));
				document.getElementById('message').innerHTML = response;	
			}; 
			function saveAndExit(responseText, responseXML)
			{
				var response = trim(unescape(responseText));
				document.getElementById('message').innerHTML = response;
				parent.focus();
				self.close();	
			};
			function exitToParent()
			{
				parent.focus();
				self.close();
			};
			function openTester()
			{
				var url='parserTester.php?subsetVariableId='+<?php echo $subsetVariableId; ?>;    
				window.open(url,'parserTester', 'status=0,toolbar=0,location=0,menubar=0,directories=0,resizable=1,scrollbars=1,height=550,width=600');
			};
		</script>
	</head>
	<body>
		<br/><br/>
		<div align="center">
			<fieldset style="border: 2px solid #781351;width: 90em;align:center;">
				<legend style="background: #ffa20c;border: 2px solid #781351;padding: 2px 6px"><strong>Add/Edit Parser<?php echo " - ".$variableName; ?></strong></legend>
				<div id="message" align="center"></div>
				<br/>
				<form name="frmEditParser" method="post" action="">
					<textarea id="textarea_1" name="content" cols="200" rows="40">
					<?php
						$is_exists = $subsetVariablesClass->fetchById($subsetVariableId);
						if(count($is_exists) > 0)
						{
							echo $is_exists->data_parser_definition;
						}
					?>
					</textarea>
					<br/><br/>
					<input type="submit" name="btnSubmit" id="btnSubmit" value="Exit with Save">
					<input type="button" name="btnExit" id="btnExit" value="Exit without Save" onclick="exitToParent();">
					<input type="button" name="btnTest" id="btnTest" value="Test Parser" onclick="openTester()">
				</form>
			</fieldset>
		</div>
	</body>
</html>