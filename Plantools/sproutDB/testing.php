<?php
exit();


function proofCoderLoader($impo,$col,$bt)
{
					
					if($impo=="4-up")
					{
						$prooftemplate = file_get_contents("../sproutDB/proof_template/4up_batch.proof");
						$prooftemplate = str_replace("utf-8","utf-16",$prooftemplate);
						$prooftemplate = str_replace("VARIABLE BT",$bt,$prooftemplate);
						
						$prooftemplate = str_replace("row1",$col['col1']['1'],$prooftemplate);
						$prooftemplate = str_replace("row2",$col['col2']['1'],$prooftemplate);
						$prooftemplate = str_replace("row3",$col['col3']['1'],$prooftemplate);
						$prooftemplate = str_replace("row4",$col['col4']['1'],$prooftemplate);
						$prooftemplate = str_replace("row1_2",$col['col1']['2'],$prooftemplate);
						$prooftemplate = str_replace("row2_2",$col['col2']['2'],$prooftemplate);
						$prooftemplate = str_replace("row3_2",$col['col3']['2'],$prooftemplate);
						$prooftemplate = str_replace("row4_2",$col['col4']['2'],$prooftemplate);
						
						$proofExport_for_write = mb_convert_encoding($prooftemplate,"unicode","UTF-8");
						file_put_contents("../sproutDB/4-up/proof/4-up_".$bt.".proof",$proofExport_for_write);
					}
					else
					if($impo=="2-up")
					{
						$prooftemplate = file_get_contents("../sproutDB/proof_template/4up_batch.proof");
						$prooftemplate = str_replace("utf-8","utf-16",$prooftemplate);
						$prooftemplate = str_replace("VARIABLE BT",$bt,$prooftemplate);
						
						$prooftemplate = str_replace("row1",$col['col1']['1'],$prooftemplate);
						$prooftemplate = str_replace("row2",$col['col2']['1'],$prooftemplate);
						$prooftemplate = str_replace("row1_2",$col['col1']['2'],$prooftemplate);
						$prooftemplate = str_replace("row2_2",$col['col2']['2'],$prooftemplate);
						
						$proofExport_for_write = mb_convert_encoding($prooftemplate,"unicode","UTF-8");
						file_put_contents("../sproutDB/2-up/proof/2-up_".$bt.".proof",$proofExport_for_write);
					}
}





if($_GET)
{
	

$bt = $_GET['bt'];	
$qty = $_GET['qty'];	
$impo_type = $_GET['impo'];

if($impo_type=="2-up")
{
	$outputDB = "batchName,leftSide,rightSide\n";
	
	if($qty%2>0)
	{
		$qty = $qty+1;
	}
	
	$halfway = $qty/2;
	
	$i=1;
	while($i<=$halfway)
	{
		$outputDB .= $bt.",".$i.",".($i+$halfway)."\n";
		$i++;
	}
	
	$colvalues=array(
		"col1"=>Array(
					"1"=> "1",
					"2"=> "2",),
		"col2"=>Array(
					"1"=> ($halfway+1),
					"2"=> ($halfway+2),)
	);
	
}
else
if($impo_type=="4-up")
{
	$outputDB = "batchName,upperleft,upperright,lowerleft,lowerright\n";

	if($qty%4==1)
	{
		$qty = $qty+3;
	}
	else
	if($qty%4==2)
	{
		$qty = $qty+2;
	}
	else
	if($qty%4==3)
	{
		$qty = $qty+1;
	}	
	
	$quarterway = $qty/4;
	
	$i=1;$r=1;
	while($i<=$quarterway)
	{
		$row1=$i; //$r[].=$row1;
		$row2=($i+$quarterway);//$r[].=$row2;
		$row3=($row2+$quarterway);//$r[].=$row3;
		$row4=($row3+$quarterway);//$r[].=$row4;
		
		$outputDB .= $bt.",".$row1.",".$row2.",".$row3.",".$row4."\n";
		$i++;
	}
	$colvalues=array(
		"col1"=>Array(
					"1"=> "1",
					"2"=> "2",),
		"col2"=>Array(
					"1"=> ($quarterway+1),
					"2"=> ($quarterway+2),),
		"col3"=>Array(
					"1"=> (($quarterway*2)+1),
					"2"=> (($quarterway*2)+2),),
		"col4"=>Array(
					"1"=> (($quarterway*3)+1),
					"2"=> (($quarterway*3)+2),),
	);
}


//echo str_replace("\n","<br>",$outputDB);

$VARIABLE_CSV = "../sproutDB/".$_GET['impo']."/".$_GET['bt'].".csv";
$VARIABLE_CSVHandle = fopen($VARIABLE_CSV, 'w') or die("can't open file");
fwrite($VARIABLE_CSVHandle, $outputDB);
fclose($VARIABLE_CSVHandle);
proofCoderLoader($impo_type,$colvalues,$bt);


echo "NEW SPROUT MAILING DB CREATED <a href='../sproutDB/sprout_DL.php?file=db&impo=".$_GET['impo']."&filename=".$_GET['bt'].".csv"."'>Download</a><br><br>";
echo "NEW SPROUT PROOF SET CREATED <a href='../sproutDB/sprout_DL.php?file=proof&impo=".$_GET['impo']."&filename=".$_GET['impo']."_".$_GET['bt'].".proof"."'>Download</a><br><br>";
}

?>
        <form action="index.php" method="get">
        <tr>
            <td height="10" colspan='1' align='center'>BT#:</td>
            <td colspan='1' align='center'><input type="text" name="bt" value="<?php if(isset($_GET['bt'])){echo $_GET['bt'];}else{echo "";}?>"/></td><br>
		</tr>
		<tr>
			<td height="10" colspan='1' align='center'>JOB QTY:</td>
			<td colspan='1' align='center'><input type="text" name="qty" value="<?php if(isset($_GET['qty'])){echo $_GET['qty'];}else{echo "";}?>"/></td><br>
		</tr>
		<tr>	
			<td colspan='1' align='center'>
				<input type="radio" name="impo" value="2-up"<?php if(isset($_GET['impo'])&& $_GET['impo']=="2-up"){echo "checked=\"\"";}else{echo "";}?>> 2-up<br>
				<input type="radio" name="impo" value="4-up"<?php if(isset($_GET['impo'])&& $_GET['impo']=="4-up"){echo "checked=\"\"";}else{echo "";}?>> 4-up<br>
			</td>
		</tr>
		<tr>
            <td height="10" colspan='1' align='center'>
				<input type="submit" size="15"/>
            </td>
         </tr>
        </form>