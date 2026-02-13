<?php
require_once('../login/loginChecker.php');

if($_POST)
{
		$oldName = basename(trim($_POST['oldname']));
		$newName = basename(trim($_POST['newname']));
		$project = substr($oldName,0,6);

        if (!ctype_alnum($project)) {
            die('Error: Project code not formatted correctly.');
        }

		$project_path = '//192.168.14.202/main/t/topps/CARDS/'.$project.'/';

        if (!file_exists($project_path)) {
            die('Error: Project directory does not exist.');
        }

		$subsetdb_update = mysql_query("UPDATE subsets
										SET rampage_name = '".mysql_real_escape_string($newName)."'
										WHERE rampage_name = '".mysql_real_escape_string($oldName)."'")OR die(mysql_error());
										
		$CropsterFrames = $project_path.$project."_"."CropsterFrames".'/'.$oldName;
		$EDRs = $project_path.$project."_"."EDRs".'/'.$oldName;
		$Licensors = $project_path.$project."_"."Licensors".'/'.$oldName;
		$Manual_Composition = $project_path.$project."_"."Manual_Composition".'/'.$oldName;
		$Masters = $project_path.$project."_"."Masters".'/'.$oldName;
		$PDF_Proofs = $project_path.$project."_"."PDF_Proofs".'/'.$oldName;
		$RampageHotFolders = $project_path.$project."_"."RampageHotFolders".'/'.$oldName;
		$Revisions = $project_path.$project."_"."Revisions".'/'.$oldName;
		$Tagged_Text = $project_path.$project."_"."Tagged_Text".'/'.$oldName;
		$Templates = $project_path.$project."_"."Templates".'/'.$oldName;
		$UImage = $project_path.$project."_"."UImage".'/'.$oldName;
		$Variable_Assets = $project_path.$project."_"."Variable_Assets".'/'.$oldName;
		
		
		//Fatima request - dont rename EDR/MASTER/TEMPLATES 
		
		if(file_exists($CropsterFrames))
		{
			rename($CropsterFrames,str_replace($oldName,$newName,$CropsterFrames));
		}
		else
		{
			mkdir(str_replace($oldName,$newName,$CropsterFrames),0,true);
		}
		
		
		
		if(file_exists($EDRs))
		{
			rename($EDRs,str_replace($oldName,$newName,$EDRs));
		}
		else
		{
			mkdir(str_replace($oldName,$newName,$EDRs),0,true);
		}
		
		
		
		if(file_exists($Licensors))
		{
			rename($Licensors,str_replace($oldName,$newName,$Licensors));
		}
		else
		{
			mkdir(str_replace($oldName,$newName,$Licensors),0,true);
		}
		
		
		
		if(file_exists($Manual_Composition))
		{
			rename($Manual_Composition,str_replace($oldName,$newName,$Manual_Composition));
		}
		else
		{
			mkdir(str_replace($oldName,$newName,$Manual_Composition),0,true);
		}
		
		
		
		if(file_exists($Masters))
		{
			rename($Masters,str_replace($oldName,$newName,$Masters));
		}
		else
		{
			mkdir(str_replace($oldName,$newName,$Masters),0,true);
		}
		
		
		
		if(file_exists($PDF_Proofs))
		{
			rename($PDF_Proofs,str_replace($oldName,$newName,$PDF_Proofs));
		}
		else
		{
			mkdir(str_replace($oldName,$newName,$PDF_Proofs),0,true);
		}
		
		
		
		if(file_exists($RampageHotFolders))
		{
			rename($RampageHotFolders,str_replace($oldName,$newName,$RampageHotFolders));
		}
		else
		{
			mkdir(str_replace($oldName,$newName,$RampageHotFolders),0,true);
		}
		
		
		
		if(file_exists($Revisions))
		{
			rename($Revisions,str_replace($oldName,$newName,$Revisions));
		}
		else
		{
			mkdir(str_replace($oldName,$newName,$Revisions),0,true);
		}
		
		
		
		if(file_exists($Tagged_Text))
		{
			rename($Tagged_Text,str_replace($oldName,$newName,$Tagged_Text));
		}
		else
		{
			mkdir(str_replace($oldName,$newName,$Tagged_Text),0,true);
		}
		
		
		
		if(file_exists($Templates))
		{
			rename($Templates,str_replace($oldName,$newName,$Templates));
		}
		else
		{
			mkdir(str_replace($oldName,$newName,$Templates),0,true);
		}
		
		
		
		if(file_exists($UImage))
		{
			rename($UImage,str_replace($oldName,$newName,$UImage));
		}
		else
		{
			mkdir(str_replace($oldName,$newName,$UImage),0,true);
		}
		
		
		
		if(file_exists($Variable_Assets))
		{
			rename($Variable_Assets,str_replace($oldName,$newName,$Variable_Assets));
		}
		else
		{
			mkdir(str_replace($oldName,$newName,$Variable_Assets),0,true);
		}
}


?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">

<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en-AU">
<head align='left'>
 <title>Update Subset Rampage Name</title>
 <meta http-equiv="content-type" content="application/xhtml; charset=UTF-8" />
</head>
<span style="color:#D64242;"></span>
<body>
	<?php
	if($_POST)
	{
		echo '<span style="font-size:25px;font-weight:bolder">
				<li><span style="color:#D64242;">'.$oldName."</span> <span style='font-size:15px'>--- CHANGED TO --->></span> <span style='color:#0072FF;'>".$newName.'</span></li>
				<li>1. Create a new job in Rampage with your new name</li>
				<li>2. Process the subset inks</li>
				</span>
				<br/>
				<br/>
				<br/>';
	}
	else
	{
		echo '<span style="font-size:25px;font-weight:bolder">
				<li>1. Close Indesign and any documents associated with the subset.</li>
				<li>2. Copy the rampage name exactly how it is shown on the Ink Site.</li>
				<img src="sub_name.jpg"/>
				<li>3. Paste the Rampage name into the "old" field</li>
				<li>4. Enter your new rampage name and submit.</li>
				</span>
				<br/>
				<br/>
				<br/>';
	}
	?>
       <form method="post">
          <tr>
            <td height="10" colspan='1' align='center'>Old Rampage Name</td>
            <td colspan='1'align='center'><input type="text"  style="width:500px;" name="oldname" /></td>
			<br/>
			<br/>
			<br/>
		  </tr>
		  <tr>
			<td height="10" colspan='1' align='center'>New Rampage Name</td>
			<td colspan='1' align='center'><input type="text" maxlength="42" style="width:500px;" name="newname" /></td>
		  </tr>
		  <tr>
            <td height="10" colspan='1' align='center'>
				<input type="submit" value="Submit" size="15"/>
			</td>
          </tr>
        </form>
 </body>

</html>