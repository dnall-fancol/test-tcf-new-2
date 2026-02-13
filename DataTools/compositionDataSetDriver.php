<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.LicensorSeparations.php');
require_once('../includes/class.ProofSets.php');

define('IS_EPACE_STAGING', (TCF_APP_ENV === 'PROD') ? false : true);

$projectClass = new Projects();
$subsetsClass = new Subsets();
$licensorSeparationsClass = new LicensorSeparations(); //DEV

$projects = $projectClass->fetchActiveAndNotShipped();
$project_array = array();
$project_code_array = array();

$cps = "";
foreach($projects as $project)
{
    $project_array[$project->id] = $project->code." - ".$project->name;
    $project_code_array[$project->id] = $project->code;
}
asort($project_array);
$response = "";
$selected_component = "";
$selected_subset = "";
$selected_board = "";
if(!empty($_POST["component"]))
{
    $selected_component = $_POST["component"];
}
if(!empty($_POST["subsetIds"]))
{
    $selected_subset = $_POST["subsetIds"];
}
if(!empty($_POST["boardNums"])) {
    $selected_board = $_POST["boardNums"];
}

$licensor_separations = $licensorSeparationsClass->fetchActive('separation ASC'); //DEV
$licensor_separations_array = array();

foreach($licensor_separations as $i => $licensor_separation)
{
    $licensor_separations_array[$i]['id'] = $licensor_separation->id;
    $licensor_separations_array[$i]['separation'] = $licensor_separation->separation;
}

function webGet($_url, $_postData)
{
    set_time_limit(600);
    $ch = curl_init();
    if ($ch === false) throw new Exception(curl_error($ch));
    curl_setopt($ch, CURLOPT_TIMEOUT_MS, 10000000);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $_postData);
    curl_setopt($ch, CURLOPT_URL, $_url);
    $result = curl_exec($ch);
    if (curl_errno($ch))
    {
        echo curl_error($ch);
        return FALSE;
    }
    else
    {
        curl_close($ch);
    }
    return $result;
}

function getEditCardVariableTable($subID)
{
        $cardsClass = new Cards();
        $cards = $cardsClass->fetchBySubset($subID, TRUE);
        $subsetPanelsClass = new SubsetPanels();
        $subsetPanels = $subsetPanelsClass->fetchPanelsBySubsetId($subID, 'panel_code');
        $cardOptions = "";
        $panelCodeOptions = "";

        foreach($cards as $card)
        {
            $cardOptions .= "<option value=\"".$card->id."\">".$card->topps_card_id."</option>";
        }
        foreach($subsetPanels as $subsetPanel)
        {
            $panelCodeOptions .= "<option value=\"".$subsetPanel->id."\">".$subsetPanel->panel_code."</option>";
        }

        $editVariableTable = '<div id="editCardVariableTable" style="margin-top:-10px;margin-bottom:-10px">
                    <table style="width:auto;height:auto;" align="center" cellpadding="0" cellspacing="0" border="0">
                        <tr valign="middle">
                            <td><b>Card ID</b></td>
                            <td>
                                <select name="cardId" id="cardId">
                                    '.$cardOptions.'
                                </select>
                            </td>
                            <td><b>Panel Code</b></td>
                            <td>
                                <select name="subsetPanelId" id="subsetPanelId">
                                    '.$panelCodeOptions.'
                                </select>
                            </td>
                            <td style="valign:middle"><input style="margin-top:-2px" type="button" class="button2" value="Edit Card Data" onclick="editCardVariables()"></td>
                        </tr></table></div>';
        return $editVariableTable;
}

function advancedDataTools($subID)
{
        $subsetsClass = new Subsets();
        $comp_id_temp = $subsetsClass->fetchById($subID);
        $comp_id = $comp_id_temp->component_id;
        $dataRepo_shorcut = '<input style="margin-top:-2px;" type="button" class="button2" value="Data Distributor"';
        $dataRepo_shorcut .= ' onclick="window.open(\'/DataRepository/dataRepositoryDistributor.php?component='.$comp_id.'-'.$subID.'\',\'Data Repository Distributor|_blank\')">';
        $puBackVar_shortcut = '<input style="margin-top:-2px;" type="button" class="button2" value="PU Bk Var"';
        $puBackVar_shortcut .= ' onclick="window.open(\'/DataTools/pickupPerformerBack.php?component='.$comp_id.'-'.$subID.'\',\'Pickup Performer|_blank\')">';
        return $dataRepo_shorcut."</td><td>".$puBackVar_shortcut;
}

function multiPanelSubInks($subID)
{
        $subsetsClass = new Subsets();
        $comp_id_temp = $subsetsClass->fetchById($subID);
        $comp_id = $comp_id_temp->component_id;

        $SubInk = "<a target='Subset Panels|Subset Inks|_blank' ";
        $SubInk .= "href='http://toppslicensor.rex3.com/ink/subsets_list.asp?ctlSearchFor=&simpleSrchTypeComboNot=&a=integrated&id=1&criteria=and&type1=&value11=".$subID."&field1=id&option1=Equals&not1='>
                        <img class='subInks_open' src='../images/SubInks.png' alt='INKS' title='Subset Inks'></a>";
        return $SubInk;
}

if (!empty($_POST["btnSubmit"]))
{
    try
    {
        //set cps
        if (!empty($_POST["cps"]))
        {
            $cps = $_POST["cps"];
        }
        //validate cps
        if ($cps != 'F' && $cps != 'B')
        {
            throw new Exception("Invalid Card Panel Side");
        }

        $postedSubsetIds = (isset($_POST['subsetIds'])) ? trim($_POST["subsetIds"]) : '';
        $postedBoardNums = (isset($_POST['boardNums'])) ? trim($_POST["boardNums"]) : '';
        $string_array = '';

        if (!empty($postedSubsetIds)) {
            $string_array .= "&subsetIds[]={$postedSubsetIds}";
        }

        if (!empty($postedBoardNums)) {
            $string_array .= "&boardNums[]={$postedBoardNums}";
        }

        $url = URL_APPLICATION_BASE."api/createCompositionDataSet.php";

        $setProductionLockFront = 0;
        if($cps == 'F' && !empty($_REQUEST["setProductionLock"]))
        {
            $setProductionLockFront = 1;
        }
        $setProductionLockBack = 0;
        if($cps == 'B' && !empty($_REQUEST["setProductionLock"]))
        {
            $setProductionLockBack = 1;
        }
        $setAltLockFront = 0;
        if($cps == 'F' && !empty($_REQUEST["setAltLock"]))
        {
            $setProductionLockFront = 1;
        }
        $setAltLockBack = 0;
        if($cps == 'B' && !empty($_REQUEST["setAltLock"]))
        {
            $setProductionLockBack = 1;
        }

        //we will initially exclude approved for both sides
        $excludeApprovedFront = 1;
        $excludeApprovedBack = 1;
        //if we want to include approved, we will do so for both sides so nothing is excluded regardless of chosen side
        //also, the create script will not bother to get the CPS status for each card, thus improving performance
        if (!empty($_REQUEST["includeApproved"]))
        {
            $excludeApprovedFront = 0;
            $excludeApprovedBack = 0;
        }
        else
        {
            //if we are not including approved, and we are getting a data set for fronts, then we will prevent approved backs from being excluded.
            //otherwise, we will not get front data for approved backs.
            if($cps == 'F')
            {
                $excludeApprovedBack = 0;
            }
            //if we are not including approved, and we are getting a data set for backs, then we will prevent approved fronts from being excluded.
            //otherwise, we will not get back data for approved fronts.
            if($cps == 'B')
            {
                $excludeApprovedFront = 0;
            }
        }

        $post_data = "projectId=" . $_POST["projectId"] . $string_array
                   . "&setProductionLockFront=" . $setProductionLockFront . "&setProductionLockBack=" . $setProductionLockBack
                   . "&setAltLockFront=" . $setAltLockFront . "&setAltLockBack=" . $setAltLockBack
                   . "&excludeApprovedFront=" . $excludeApprovedFront . "&excludeApprovedBack=" . $excludeApprovedBack;

        set_time_limit(60);
        $Response = webGet($url, $post_data);

        if ($Response === FALSE)
        {
            echo "<br>Failed ---- happens on time out mostly -- check server";
        }

        $subsetvarsSelect = '';
        $SubsetOSLE = '';
        $SubsetShow = '';
        $Subsetlinks = '';

        if (!empty($_POST['subsetIds'])) {
            $subsetIds = (int)$_POST["subsetIds"];
            $SubsetpanelCode_request = mysql_query("SELECT panel_code, id  FROM subset_panels WHERE subset_id='{$subsetIds}'");
            $editVarsPath = "\"/ObjectManagementTools/manageSubsetPanelVariables.php?subpanelID=";
            $SubsetPanelOptions = "";

            if(!empty($SubsetpanelCode_request))
            {
                $panelcount=0;
                while(($row = mysql_fetch_assoc($SubsetpanelCode_request)))
                {
                    $panelcount++;
                    $SubsetPanelOptions .= "<option value=" . $editVarsPath . $row['id'] . "&userID=" . $UserID . "\">Panel - " . $row['panel_code'] . " Variables</option>";
                    $singlepanelref = $row['id'];
                }
            }

            $subsetvarsSelect = "<form>
                                <p align='center'>
                                    <b>Select Panel Variables: </b>
                                        <select id='subsetpanelvars' name='subsetpanelvars'>"
                . $SubsetPanelOptions .
                "</select>
                                    <input type=\"button\" style=\"padding: 1px 1px;margin-left:5px;\" value=\"Edit\" name=\"btnEdit\" id=\"btnEdit\" class=\"button\" onclick='return validateVariableEdit();'/>
                                </p>
                            </form>";

            $SubsetOSLE = "<a target='TCF :: Subject List View|_blank' href=\"/Dashboard/SubjectListView.php?subsetId=" .$_POST["subsetIds"] . "\">
                        <img class='osle_open' src='../images/SL.png' alt='OSLE' title='OSLE'></a>";
            $SubsetShow ="";
            if($panelcount>1)
            {
                $SubsetInks = multiPanelSubInks($_POST["subsetIds"]);
            }
            else
            {
                $SubsetInks = "<a target='Subset Panels|Subset Inks|_blank' href=http://toppslicensor.rex3.com/ink/subset_inks_list.asp?mastertable=subset_panels&masterkey1=" .$singlepanelref . ">
            <img class='subInks_open' src='../images/SubInks.png' alt='INKS' title='Subset Inks'></a>";
            }

            $SubsetShow .= "<img id='show_EDR' class='' style='width: 25px;' title='Show EDR' onclick='showEDR(".$_REQUEST["subsetIds"].")' src='../images/edr.png'/>";

            if($cps != ''){
                $SubsetShow .= "<img id='show_LS' class='' style='width: 25px;' title='Licensor Separations' onclick='Licensor_Separations(".$_REQUEST["subsetIds"].")' src='../images/LS.png'/>";
            }

            $projectIdContactsLink = (isset($_REQUEST['projectId'])) ? $_REQUEST["projectId"] : "";

            $contactLists = '<a target="_blank" href="../ContactLists/index.php?projectId='. $projectIdContactsLink .'" title="Contact Lists">
            <img src="../images/icons/email_32.png" title="Contact Lists"></a>';

            $Subsetlinks = $SubsetOSLE."    ".$SubsetInks."    ".$SubsetShow."    ".$contactLists;
        }

        $Sxe = new SimpleXMLElement(utf8_encode( $Response ), LIBXML_NOERROR | LIBXML_NOWARNING);
        if($Sxe->error == 1 )
        {
            $response = "<font color=\"#FF0000\"><b>".$Sxe->message."</b></font><b><br>".$subsetvarsSelect.$SubsetOSLE.$SubsetShow."</b>";
        }
        if($Sxe->error == 0 )
        {
            if (!empty($selected_subset)) {
                $getEditCardVarsTable = getEditCardVariableTable($selected_subset);
            } else {
                $getEditCardVarsTable = '';
            }

            $response = "<font color=\"#FF0000\"><b>A new data composition set has been created with ID - <a id='dataLink' href=" . URL_APPLICATION_BASE . "DataTools/compositionDataSetDetail.php?id=" .
                $Sxe->compositionDataSet["id"]." target='framename|_blank'>". $Sxe->compositionDataSet["id"]."</a></b></font>" . $subsetvarsSelect.$getEditCardVarsTable.$Subsetlinks;
        }

        $advDataTools = '';

        if(!empty($_REQUEST['subsetIds'])) {
            $advDataTools = advancedDataTools($_REQUEST["subsetIds"]);
        }

        $response = str_replace("</tr></table></div>","<td>".$advDataTools."</td></tr></table></div>",$response);

        if (!empty($_POST['subsetIds'])) {
            if($subset = $subsetsClass->fetchById($_POST["subsetIds"])) {
                $subset->setTemplateBillingType($_REQUEST['cps'], $_REQUEST['templateType'], $User->id);
                $subset->save();
            }
        }
    }
    catch (Exception $e)
    {
        $response = "<font color=\"#FF0000\"><b>".$e->getMessage()."</b></font>";
    }
}

$ERQProjectList = ProofSet::projectERQList();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<script type="text/javascript">
			var selected_component = "<?php echo $selected_component;?>";
			var selected_subset = "<?php echo $selected_subset;?>";
			var selected_board = "<?php echo $selected_board;?>";
			var user_id = "<?php echo $UserID;?>";
		</script>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<script type="text/javascript" src="../script/script.js?v3=6"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen"/>
		<title>Create Composition Data Set</title>
        <style type="text/css">
            #subject_list_wrapper { display: block; }
            #comp_method_flag_wrap { color: red; }
            #editCardVariableTable { margin-left: 35px; }
			#btnCopy,#btnEdit{cursor:pointer;}
            #templateTypeWrap { display: none; }

            form .button {
                color: black;
                border: 1px solid black;
            }

            form .button:disabled {
                color: darkgrey;
                border: 1px solid darkgrey;
            }

            #processComposedLoading {
                display: none;
            }
            .row{
                display: -webkit-box;
                display: -ms-flexbox;
                display: flex;
                -ms-flex-wrap: wrap;
                flex-wrap: wrap;
            }
            .col-4{
                -webkit-box-flex: 0;
                -ms-flex: 0 0 33.333333%;
                flex: 0 0 33.333333%;
                max-width: 33.333333%;
            }
            .btn-blue{
                position: relative;
                bottom: 0px;
                padding: 5px 15px;
            }
            .btn-blue:hover{
                /* background-color: #2d9ad3;  */
                color: #000 !important;
                /* text-shadow: none; */
            }
            .btn-gray{
                position: absolute;
                bottom: 0px; left: 70px;
                padding: 5px 15px;
                background-color: #D6D6D6;
                color: #067ebd !important;
                text-shadow: none;
            }
            .btn-gray:hover{
                background-color: #F5F5F5;
            }
            .btn-add{
                cursor: pointer;
            }
            .d-none{
                display: none;
            }
            a.disabled {
                pointer-events: none;
                color: #ccc;
            }

            .cap-routing-flag { font-weight: 900; color: red; font-size: 13px; }
        </style>
        <script type="text/javascript" src="../script/jquery-2.0.3.min.js"></script>
        <script>
        // Putting jQuery into no-conflict mode.
        var $j = jQuery.noConflict();
        // $j is now an alias to the jQuery function; creating the new alias is optional.
        </script>
	</head>
	<body onload="">
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>
	    	<?php include('../includes/menu.php'); ?>
			<div id="content">
				<form name="frmDataSetDriver" id="frmDataSetDriver" method="post" action="">
					<table align="center" cellpadding="0" cellspacing="0" width="auto">
						<tbody>
                        <tr>
                            <td colspan="2" align="center">
                                <div id='data_tools' style="text-align: center; float: left; width: 50%;">
                                    <?php
                                    if($response!="")
                                    {
                                        echo $response;
                                    }
                                    ?>
                                </div>

                                <div id="templateTypeWrap" style="text-align: center; float: left; width: 50%;">
                                    <label style="display: inline;" for="templateType">Template Billing</label>
                                    <select name="templateType" id="templateType">
                                        <option value="0"></option>
                                        <option value="2">Simple</option>
                                        <option value="3">Complex</option>
                                        <option value="1">Variation</option>
                                        <option value="9">Manual</option>
                                    </select>
                                    <div id="templateTypeUser"></div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td width="20%"><b>Project</b></td>
                            <td>
                                <select name="projectId" id="project" onchange="return ifToolsExist();">
                                    <option value="" selected>Select Project</option>
                                    <?php
                                    foreach ($project_array as $project_id => $project_name)
                                    {
                                        echo "<option value=\"".$project_id."\"";
                                        if(isset($_POST) && !empty($_POST) && $_POST["projectId"]==$project_id)
                                        {
                                            echo " selected";
                                        }
                                        echo ">".$project_name."</option>";
                                    }
                                    ?>
                                </select>
                                <span id="comp_method_flag_wrap"></span>
                                <div id="subject_list_wrapper"></div>
                            </td>
                        </tr>
                        <tr>
                            <td width="20%">
                                <b>Select Subset</b>
                                <span id="boardDescWrap" style="display: none;"><br/>
                                &nbsp;&nbsp;&nbsp;&nbsp;<b>Or Board</b></span>
                            </td>
                            <td>
                                <div id="divSubsetMultiSelect">
                                    <select name="subset" id="subset_placeholder">
                                        <option value="">Select Subset</option>
                                    </select>
                                </div>
                                <div id="divBoardMultiSelect" style="margin-top: 5px; display: none;">
                                    <select name="board" id="board_placeholder">
                                        <option value="">Select Board</option>
                                    </select>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td width="20%"><b>Select Card Panel Side</b></td>
                            <td>
                                <div id="divCPSMultiSelect">
                                    <select name="cps" id="cps">
                                        <option value="">Select Card Panel Side</option>
                                        <option <?php if ($cps == "F") echo " selected "; ?> value="F">Front</option>
                                        <option <?php if ($cps == "B") echo " selected "; ?> value="B">Back</option>
                                    </select>
                                </div>
                            </td>
                        </tr>
                        <tr style="display:none">
                            <td width="20%">&nbsp;</td>
                            <td align="left">
                                <input type="checkbox" name="setProductionLock" id="setProductionLock" value="1">
                                <label for="setProductionLock" style="display: inline"><b>Set Production Lock</b></label>
                            </td>
                        </tr>
                        <tr style="display:none">
                            <td width="20%">&nbsp;</td>
                            <td align="left">
                                <input type="checkbox" name="setAltLock" id="setAltLock" value="1">
                                <label for="setAltLock" style="display: inline"><b>Set ALT Lock</b></label>
                            </td>
                        </tr>
                        <tr>
                            <td width="20%">&nbsp;<span id="cap-routing-flag" class="cap-routing-flag"></span></td>
                            <td align="left">
                                <input type="checkbox" name="includeApproved" id="includeApproved" value="1">
                                <label for="includeApproved" style="display: inline"><b>Include Approved</b></label>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="1" align="left">
                                <input type="button"
                                       value="Process Composed"
                                       name="btnProcessComposed"
                                       id="btnProcessComposed"
                                       class="button"
                                       disabled="disabled"/>

                                <br/>

                                <input type="checkbox"
                                       name="trapOff"
                                       id="trapOff"
                                       value="">

                                <label for="trapOff" style="display: inline;">Trap Off</label>

                                <img src="../Messaging/images/loading.gif" alt="Loading..." id="processComposedLoading">
                            </td>

                            <td colspan="1" align="right"><input type="submit" value="Create Data Set" name="btnSubmit" id="btnSubmit" class="button" onclick="return validateFrmDataSetDriver();"/></td>
                        </tr>

                        <!-- DEV -->
                        <tr id="saveNotesTR" class="d-none">
                            <td colspan="3" align="right" class="padding-top: 10px !important;">
                                <label for="" style="color: #666666; float: left;">Composition</label>
                                <input type="hidden" id="compositios_notes_id" value=""/>
                                <span class="composition_notes" data-type="query" style="float: left; margin-left: 65px;"><img style="width: 10px;" class="d-none cn_query" src="../images/accept.png"/>Show Query Notes</span>
                                <span class="composition_notes" data-type="comp"><img style="width: 10px;" class="d-none cn_comp" src="../images/accept.png"/>Show Composition Notes</span>
                                <div class="container" style="display: block ruby; margin-top: 12px;">
                                    <label for="composition_query" style="color: #666666;">Query</label>
                                    <textarea id="composition_query" name="composition_query" rows="3" cols="40"></textarea>
                                    <label for="composition_note" style="color: #666666;">Notes</label>
                                    <textarea id="composition_note" name="composition_note" rows="3" cols="40"></textarea>

                                    <p id='target_composition_note' class="d-none" style='white-space:pre'></p>
                                    <p id='target_composition_query' class="d-none" style='white-space:pre'></p>

                                    <input type="button" value="Save Composition" name="btnSubmitComposition" id="btnSubmiComposition" class="button" style="position: relative; bottom: 7px;" onclick="return saveComposition();"/>
                                </div>
                            </td>
                        </tr>
						</tbody>
					</table>
				</form>
                <div id="dataCollectionWrap">
                    <fieldset><legend><h3>Data Collection</h3></legend>
                        <div>
                            <div style="aligh: center">Add Hours:<br>
                                <table>
                                <tr>
                                <td><label for="dataCollection_job">Job*</label></td>
                                <td>
                                <input type="text" name="dataCollection[job]" id="dataCollection_job" value="" />
                                </td>
                                <td><label for="dataCollection_jobPart">Job Part*</label></td>
                                <td>
                                <input type="text" name="dataCollection[jobPart]" id="dataCollection_jobPart" value="" />
                                </td>
                                <td><label for="dataCollection_board">Board</label></td>
                                <td>
                                <input type="text" name="dataCollection[board]" id="dataCollection_board" value="" />
                                </td>
                                </tr>
                                <tr>
                                <td><label for="dataCollection_activityCode">Activity*</label></td>
                                <td>
                                <select name="dataCollection[activityCode]" id="dataCollection_activityCode">
                                    <option value="17025">17025 - Template Setup ADOR</option>
                                    <option value="17035">17035 - Revise Card Data</option>
                                    <option value="17080">17080 - Topps Data Processing</option>
                                    <option value="A51">A51 - Design Mastering</option>
                                </select>
                                </td>
                                <td><label for="dataCollection_actualHours"># Hours*</label></td>
                                <td>
                                <input type="text" name="dataCollection[actualHours]" id="dataCollection_actualHours" />
                                </td>
                                <td><label for="dataCollection_notes">Note</label></td>
                                <td>
                                <input type="text" name="dataCollection[notes]" id="dataCollection_notes" />
                                </td>
                                </tr>
                                </table>
                                <input type="hidden" name="dataCollection[side]" id="dataCollection_side" value="" />
                                <input type="hidden" name="dataCollection[user]" id="dataCollection_user" value="<?php echo htmlentities($User->getFirstInitialLastName()); ?>" />
                                <?php if (TCF_APP_ENV === 'PROD') { ?>
                                    <input type="hidden" name="dataCollection[employee]" id="dataCollection_employee" value="<?php echo htmlentities($User['epace_employee_id']); ?>" />

                                    <button type="button" name="dataCollection_addJobCost"
                                        <?php if (!strlen($User['epace_employee_id'])) echo ' disabled '; ?>
                                        id="dataCollection_addJobCost">Add JobCost</button>
                                        <?php if (!strlen($User['epace_employee_id'])) echo ' You are not able to add jobCosts, because your user record does not have an EPace Employee ID assinged. '; ?>
                                <?php } ?>
                            </div>
                            <div>Current Hours:
                                <table>
                                    <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Date</th>
                                        <th>Activity</th>
                                        <th># Hours</th>
                                        <th>Note</th>
                                    </tr>
                                    </thead>
                                    <tbody id="dataCollectionJobCosts">
                                    </tbody>
                                </table>
                                Total Hours: <span id="dataCollection_totalHours"></span>
                            </div>
                        </div>
                    </fieldset>
                </div>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>
	</body>
<script type="text/javascript">
//74 Marco
//45 Maureen
//50 Jess
//51 Kelly
//if(user_id=="74" || user_id=="45" || user_id=="50" || user_id=="51")
var licensor_separations = <?php echo json_encode($licensor_separations_array) ?>; // DEV
if(user_id != "25")
{
    window.addEvent('domready', function() {
		document.id('cps').addEvent('change', function() {
            dataToolsShowTemplateIfReady();
        });
    });
}
else
{
    window.addEvent('domready', function() {
        var sl_wrapper = document.id('subject_list_wrapper');

        var get_sl_req = new Request({
            url: "../Excel_V2/class.SLMisc.php",
            method: 'post',
            onRequest: function(){
                sl_wrapper.set('text', 'Loading SL...');
            },
            onSuccess: function(responseText){
                sl_wrapper.set('html', responseText);
            },
            onFailure: function(){
                sl_wrapper.set('text', 'Cannot load SL at this time');
            }
        });

        document.id('project').addEvent('change', function(event) {
            event.stop();
            dataToolsShowTemplateIfReady();
            get_sl_req.send('display_sl_download_link_with_name=' + this.get('value'));
        });

        document.id('cps').addEvent('change', function() {
            dataToolsShowTemplateIfReady();
        });
    });
}
</script>
<!-- DEV -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" />

<script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>

<script type="text/javascript">
// Template Billing - BEGIN
    // use jQuery instead of $j here to avooid a conflict with MooTools
    jQuery( document ).on( "change", "#templateType", function() {
        $j.ajax({
          async: false,
          type: 'POST',
          url: 'templateBillingHelper_setTemplateBillingType.php',
          dataType: 'json',
          data: { subsetId: $j('#subset').val(),
                  cps: $j('#cps').val(),
                  templateType: $j('#templateType').val(),
                  user: '<?php echo htmlentities($User->id); ?>' },
          beforeSend:function(){
             // this is where we append a loading image
             $j('#templateTypeUser').html('<div class="loading"><img src="/images/spinner.gif" alt="Loading..." /></div>');
          },
          success:function(data){
            console.log(data);

            if (data.error)
            {
                alert(data.message);
            }
            else
            {
                $j('#templateTypeUser').html('Saved!');
            }
          }
        });
    });

// Template Billing - END
</script>
<script type="text/javascript">
    erqProjectList = <?php echo json_encode($ERQProjectList); ?>;

    function isOnERQList() {
        let projectCode = getProjectCode()
        return (projectCode && erqProjectList.includes(projectCode))
    }

    function getProjectCode() {
        let sel = document.getElementById('project')
        let text = sel.options[sel.selectedIndex].text
        return text.split(' - ').shift().trim()
    }

    // Data Collection - BEGIN

    // load DC onload
    $j(document).ready(function(){
        fetchSubsetMultiSelectList();
        fetchBoardMultiSelectList();

        if ($j('#project').val().length > 0)
        {
            loadDC_project();
        }
        if ($j('#subset').val().length > 0)
        {
            loadDC_subset();
        }
        if ($j('#cps').val().length > 0)
        {
            loadDC_cps();
        }
        if ($j('#board').length > 0)
        {
            loadDC_board();
        }
        if ($j('#subset').val().length > 0 && $j('#cps').val().length > 0){ // DEV
            $j('#saveNotesTR').removeClass('d-none');
            showCountCompositionNotes();
        }
        getJobCosts();
    });

    // load DC on project change
    $j('#project').change(function(){
        if ($j('#project').val().length > 0)
        {
            loadDC_project();
            getJobCosts();

            //DEV
            if ($j('#subset').val().length > 0 && $j('#cps').val().length > 0){
                $j('#saveNotesTR').removeClass('d-none');
                showCountCompositionNotes();
            }else{
                $j('#saveNotesTR').addClass('d-none');
            }
        }else{
            $j('#saveNotesTR').addClass('d-none');
        }
    });

    // load DC on subset change
    // use jQuery instead of $j here to avooid a conflict with MooTools
    jQuery( document ).on( "change", "#subset", function() {
        if ($j('#subset').val().length > 0)
        {
            getGroupCompSettings()
            loadDC_subset();
            getJobCosts();
        }else{
            $j('#saveNotesTR').addClass('d-none');  //DEV
        }

        //DEV
        setTimeout(function() {
            if ($j('#cps').val().length > 0)
            {
                $j('#show_LS').removeClass('d-none');
            }else{
                $j('#show_LS').addClass('d-none');
            }
        }, 100);

        });

    // load DC on cps change
    $j('#cps').change(function(){
        if ($j('#cps').val().length > 0)
        {
            getGroupCompSettings()
            loadDC_cps();
            getJobCosts();
            $j('#show_LS').removeClass('d-none');  //DEV
            if ($j('#subset').val().length > 0){
                $j('#saveNotesTR').removeClass('d-none');  //DEV
                showCountCompositionNotes();
            }else{
                $j('#saveNotesTR').addClass('d-none');
            }
        }else{
            $j('#show_LS').addClass('d-none'); //DEV
            $j('#saveNotesTR').addClass('d-none');  //DEV
        }
    });

    // load DC on board change
    $j('#dataCollection_board').change(function(){
        if ($j('#board').val().length > 0)
        {
            getGroupCompSettings()
            loadDC_board();
            getJobCosts();
        }
    });

    $j('#dataCollection_addJobCost').click(function() {
        $j.ajax({
          async: false,
          type: 'POST',
          url: 'dataCollectionHelper_addJobCost.php',
          dataType: 'json',
          data: { job: $j('#dataCollection_job').val(),
                  jobPart: $j('#dataCollection_jobPart').val(),
                  activityCode: $j('#dataCollection_activityCode').val(),
                  actualHours: $j('#dataCollection_actualHours').val(),
                  side: $j('#dataCollection_side').val(),
                  user: $j('#dataCollection_user').val(),
                  employee: $j('#dataCollection_employee').val(),
                  notes: $j('#dataCollection_notes').val() },
          // beforeSend:function(){
          //   // this is where we append a loading image
          //   $('#ajax-panel').html('<div class="loading"><img src="/images/loading.gif" alt="Loading..." /></div>');
          // },
          success:function(data){
            console.log(data);

            if (data.error)
            {
                alert(data.message);
            }
            else
            {
                $j('#dataCollection_actualHours').val('');
                getJobCosts();
            }
          }
        });
    });
    $j('.composition_notes').click(function() {
        var subset_id = $('#subset').val();
        var subset_side = $('#cps').val();
        var type = $(this).data("type");

            $.ajax({
                type: "GET",
                async: true,
                url: "_actionShowCompositionNotes.php",
                data: "subset_id="+subset_id+"&subset_side="+subset_side+"&type="+type,
                dataType: "json",
                success: function(msg) {
                    console.log(msg);
                    if(msg['data'] == ""){

                        swal({
                            title: "Error!",
                            type: "error",
                            timer: 8000,
                            showConfirmButton: false,
                            showCancelButton: true,
                            }, function(){
                                swal.close();
                        });
                    }else{
                        var titles = '';
                        if(type == "query"){
                            titles = "Query Notes";
                        }else{
                            titles = "Composition Notes";
                        }
                        swal({
                            title: titles,
                            type: "",
                            timer: 100,
                            width: 800,
                            showConfirmButton: false,
                            showCancelButton: true,
                            closeOnConfirm: false,
                            inputType: 'textarea',
                            inputPlaceholder: '',
                            inputValue: '',
                            }, function(isConfirm){
                                $('.sweet-alert fieldset textarea').remove();
                                $('.sweet-alert fieldset p').remove();
                                $('.sweet-alert fieldset hr').remove();
                                $('.sweet-alert fieldset h3').remove();
                                $('.sweet-alert fieldset button').remove();
                                $('.sweet-alert fieldset').append('<div class="" id="listCompositionNotes" style="font-size: 10px;"></div>');
                                $("#listCompositionNotes").html(msg['composition']);
                        })

                    }
                },error: function (msg) {
                    swal({
                        title: "Something happened!",
                        type: "error",
                        text: "Please contact the developers",
                        timer: 8000,
                        showConfirmButton: false,
                        showCancelButton: true,
                        }, function(){
                            $('.sweet-alert fieldset textarea').remove();
                            $('.sweet-alert fieldset .btn').remove();
                            swal.close();
                    });
                }
            });
        });

    function loadDC_project() {
        $j('#dataCollection_job').val('');
        $j('#dataCollection_jobPart').val('');
        $j('#dataCollection_board').val('');

        let $compMethodFlagWap = $j('#comp_method_flag_wrap')
        let $capRoutingFlag = $j('#cap-routing-flag')
        $compMethodFlagWap.empty()
        $capRoutingFlag.empty()

        let $selProject = $j('#project');
        let selProjectId = $selProject.val();

        if (selProjectId) {
            $j.ajax({
                url: '_loadProjectDetails.php',
                data: {
                    projectId: selProjectId,
                },
                dataType: 'json',
                success: function (data) {
                    if (data.hasOwnProperty('result')) {
                        let capRoutingTextFlags = []

                        if (data.result.tier !== null) {
                            capRoutingTextFlags.push(`Tier ${data.result.tier}`)
                        }

                        if (data.result.clean_proofing) {
                            capRoutingTextFlags.push('CAP Routing')
                        }

                        $capRoutingFlag.text(capRoutingTextFlags.join(' | '))

                        if (data.result.composition_system === 'CLOUDFLOW_CLOUD') {
                            $compMethodFlagWap.text('NEW CLOUD')
                        } else if (data.result.composition_system === 'RAMPAGE') {
                            $compMethodFlagWap.text('OLD RAMPAGE')
                        } else {
                            $compMethodFlagWap.text('ERROR LOADING COMP SYSTEM')
                        }
                    }
                }
            });

            $j.ajax({
                url: 'dataCollectionHelper_getJob.php?projectId=' + selProjectId,
                dataType: 'json',
                success: function (data) {
                    $j('#dataCollection_job').val(data.result);
                }
            });
        }
    }

    function loadDC_subset()
    {
        $j('#dataCollection_jobPart').val('');
        let subsetVal = $j('#subset').val()

        if (subsetVal) {
            $j.ajax({
                async: false,
                url: 'dataCollectionHelper_getJobPart.php?subsetId='+subsetVal,
                dataType: 'json',
                success:function(data){
                    console.log(data);

                    $j('#dataCollection_jobPart').val(data.result);
                }
            });
        }
    }

    function loadDC_cps()
    {
        $j('#dataCollection_side').val($j('#cps').val());
    }

    function loadDC_board()
    {
        $j('#dataCollection_jobPart').val('');
        let projectVal = $j('#project').val()
        let boardVal = $j('#dataCollection_board').val()

        if (projectVal && boardVal) {
            $j.ajax({
                async: false,
                url: 'dataCollectionHelper_getJobPart.php?projectId='+projectVal+'&board='+boardVal,
                dataType: 'json',
                success:function(data){
                    console.log(data);

                    $j('#dataCollection_jobPart').val(data.result);
                }
            });
        }
    }

    function getJobCosts()
    {
        $j('.jobCostRow').replaceWith('');
        let jobVal = $j('#dataCollection_job').val()
        let jpVal = $j('#dataCollection_jobPart').val()
        let sideVal = $j('#dataCollection_side').val()

        if (jobVal && jpVal && sideVal) {
            $j.ajax({
                async: false,
                url: 'dataCollectionHelper_getJobCosts.php?job='+jobVal+'&jobPart='+jpVal+'&side='+sideVal,
                dataType: 'json',
                success:function(data){
                    console.log(data);

                    var totalHours = 0.0;

                    if (data.result.length)
                    {
                        $j('#dataCollection_activityCode option:eq(1)').attr("selected",true);

                        $j.each(data.result,function(i,row){
                            $j('<tr>').attr('id',row.id).attr('class', 'jobCostRow').
                            append($j('<td>').text(row.user)).
                            append($j('<td>').text(row.date)).
                            append($j('<td>').append('<a href="http://epace<?php echo (IS_EPACE_STAGING) ? 'staging': ''; ?>.rex3.com/epace/company:public/object/JobJobCost/detail/' + row.id + '" target="_blank">' + row.activity + '</a>')).
                            append($j('<td>').text(row.hours)).
                            append($j('<td>').text(row.note)).appendTo('#dataCollectionJobCosts');

                            totalHours += Number(row.hours);

                            console.log(row);
                        });
                    }
                    else
                    {
                        $j('#dataCollection_activityCode option:first').attr("selected",true);

                        $j('<tr>').attr('id','0').attr('class', 'jobCostRow').
                        append($j('<td colspan="5" align="center">').text('No jobCosts found.')).
                        appendTo('#dataCollectionJobCosts');
                    }


                    $j('#dataCollection_totalHours').text(totalHours);

                }
            });
        }
    }


    //DEV
    function showEDR(subset){

        var pId = $j('#project').val();
        console.log($j('#project').val());

        var projs = <?php echo json_encode($project_code_array);?>;
        var proj = projs[pId];

        $j.ajax({
            type: "GET",
            async: true,
            url: "../ProofReviewCenter/_actionConfirmFileExist.php",
            data: "project="+proj+"&subset="+subset,
            dataType: "json",
            success: function(msg) {
                if(msg['file'] != ''){
                    var  directory = msg['file'];
                    window.open(directory,'_blank');
                }else if(msg['files'] != ''){
                    swal({
                        title: "Sorry",
                        text: " The EDRs was not found. ",
                        type: "error",
                        timer: 100,
                        showConfirmButton: false,
                        showCancelButton: true,

                        inputType: 'textarea',
                        inputPlaceholder: '',
                        inputValue: '',
                        }, function(){

                            $('.sweet-alert fieldset textarea').remove();
                            $('.sweet-alert fieldset .edr_links').remove();
                            var strappend = '<div class="edr_links"><br/><ul>';
                            $.each( msg['files'], function( key, value ) {
                                if(value.includes('.pdf') == true){
                                    strappend+='<li><a href="http://170.55.134.215/'+project+'/'+project+'_EDRs/'+value+'" download="" target="_blank">'+value+'</a><li>';
                                }
                            });
                            strappend += '</ul></div>';
                            $('.sweet-alert fieldset').append(strappend);
                    });
                }else{
                    swal({
                        title: "Error!",
                        text: "The EDRs not exist.",
                        type: "error",
                        timer: 3000,
                        showConfirmButton: false
                        }, function(){
                            swal.close();
                    });
                }

            },error: function (msg) {
                swal({
                    title: "Error!",
                    text: "The EDRs not exist.",
                    type: "error",
                    timer: 3000,
                    showConfirmButton: false
                    }, function(){
                        swal.close();
                });
            }
        });
    }

    // DEV
    function Licensor_Separations(subset){

        var html_  = '<div class="row">';
        var ls_array = [];
        var cps = $("#cps").val();
        var lc_w = 0;

        $.ajax({
            type: "GET",
            async: true,
            url: "getSubsetLicensorSeparations.php",
            data: "subset="+subset+"&cps="+cps,
            dataType: "text",
            success: function(msg) {
                // console.log(msg);    
                ls_array = JSON.parse(msg);

                var html_for_pu_wrapper = createHTMLFancyBox(subset, cps, ls_array);

                $.fancybox(
                    html_for_pu_wrapper.html(),
                    {
                        'autoDimensions'	: false,
                        'width'         	: 500,
                        'height'        	: 500,
                        'onComplete': function(){
                        },
                        'onClosed'		: function() {
                            $("#fancybox-wrap #handler").remove();
                        }
                    }
                );

            }
        });

    };

    // DEV
    function showCountCompositionNotes(){

        var subset_id = $('#subset').val();
        var subset_side = $('#cps').val();

        $.ajax({
            type: "GET",
            async: true,
            url: "_actionShowCompositionNotes.php",
            data: "subset_id="+subset_id+"&subset_side="+subset_side,
            dataType: "json",
            success: function(msg) {
                console.log(msg);
                if(msg['query'] > 0){
                    $j('.cn_query').removeClass('d-none');
                }else{
                    $j('.cn_query').addClass('d-none');
                }


                if(msg['composition'] > 0){
                    $j('.cn_comp').removeClass('d-none');
                }else{
                    $j('.cn_comp').addClass('d-none');
                }

            },error: function (msg) {
                swal({
                    title: "Something happened!",
                    type: "error",
                    text: "Please contact the developers",
                    timer: 8000,
                    showConfirmButton: false,
                    showCancelButton: true,
                    }, function(){
                        $('.sweet-alert fieldset textarea').remove();
                        $('.sweet-alert fieldset .btn').remove();
                        swal.close();
                });
            }
        });

    };


    // DEV
    function delete_note(id){

        if (confirm('Are you sure?')) {
            var subset_id = $('#subset').val();
            var subset_side = $('#cps').val();
            $.ajax({
                type: "GET",
                async: true,
                url: "_actionShowCompositionNotes.php",
                data: "subset_id="+subset_id+"&subset_side="+subset_side+"&type=delete"+"&id="+id,
                dataType: "json",
                success: function(msg) {
                    $j('.div-note-'+id).addClass('d-none');

                    if(msg['query'] > 0){
                        $j('.cn_query').removeClass('d-none');
                    }else{
                        $j('.cn_query').addClass('d-none');
                    }


                    if(msg['composition'] > 0){
                        $j('.cn_comp').removeClass('d-none');
                    }else{
                        $j('.cn_comp').addClass('d-none');
                    }

                },error: function (msg) {
                    swal({
                        title: "Something happened!",
                        type: "error",
                        text: "Please contact the developers",
                        timer: 8000,
                        showConfirmButton: false,
                        showCancelButton: true,
                        }, function(){
                            $('.sweet-alert fieldset textarea').remove();
                            $('.sweet-alert fieldset .btn').remove();
                            swal.close();
                    });
                }
            });
        }
    };


    // DEV
    function edit_note(id){

        if (confirm('Are you sure you want to update??')) {
            swal.close();
            $('#compositios_notes_id').val(id);
            var list_composition_query = $j('.div-note-'+id+' .list_composition_query').text();
            var list_composition_note = $j('.div-note-'+id+' .list_composition_note').text();
            $('#composition_query').val(list_composition_query);
            $('#composition_note').val(list_composition_note);

            var subset_id = $('#subset').val();
            var subset_side = $('#cps').val();

        }
    };

    function createHTMLFancyBox(subset, cps, ls_array){

        var html_  = '<div class="row" style="height: 68%; overflow: scroll; overflow-x: hidden;" ><ul style="column-count: 3; width: 100%;">';

        $.each(licensor_separations, function( index, value ) {
                var check = (ls_array.indexOf( Number(value['id']) ) > -1 ) ? "checked" : "";
                html_ += '<li><input type="checkbox" id="ls_'+value['id']+'" class="ls_checked" name="'+value['separation']+'" style="margin-right: 10px;" '+check+'/><label class="main_label" style="margin-right: 5px;">'+value['separation']+'</label></li>';
            });

            html_ += '</ul>';
            // lc_w = 120 + lc_w * 10 ;

            cps = "'"+cps+"'";
            var html_for_pu_wrapper = $('<div class="pu_wrapper" id="pu_wrapper"/>');
            var html_for_pu_inner = $('<div class="pu_wrapper" style="height: 90%;"/>');
            html_for_pu_inner.append('<h3>Subset Licensor Separations</h3>');
            html_for_pu_inner.append('<p><b>'+$("#project option:selected" ).text()+'</b></p>');
            html_for_pu_inner.append('<p><b>'+$("#subset option:selected" ).text()+'</b></p>');
            html_for_pu_inner.append('<p><b>Panel Side - '+$("#cps option:selected" ).text()+'</b></p><br/>');
            html_for_pu_inner.append('<p>Keep Selected Separations</p><br/>');
            // DEV html_for_pu_inner.append('<div id="save_new_separation" style="top: 80px; left: 200px; position: absolute; padding: 5px;"></div><div style="position: absolute; right: 200px; top: 80px;""><input id="new_separation" name="new_separation" placeholder="New separation to remove" style="margin-right: 100px; position: absolute; padding: 5px;"/> <a class="button2 btn-blue btn-add disabled" style="margin-top: -1px; right: -190px;"" onclick="addSeparation('+subset+', '+cps+', ['+ls_array+'] )">Add</a></div>');
            html_for_pu_inner.append(html_);
            html_for_pu_inner.append('<br/>');
            html_for_pu_inner.append('<a class="button2 btn-blue" onclick="saveLS('+subset+', '+cps+')" style="position: absolute; bottom: 0px; padding: 5px 15px;">Save</a>');
            html_for_pu_inner.append('<a class="button2 btn-gray" onclick="cancelLS()">Cancel</a>');
            html_for_pu_inner.append('</div>');
            html_for_pu_wrapper.append(html_for_pu_inner);

            return html_for_pu_wrapper;

    }

    function cancelLS(){
        $.fancybox.close();
    }

    function saveLS(subset, cps){
        var ls_checked = [];
        $('.ls_checked:checked').each(function(){
            ls_checked.push($(this).attr("id").replace('ls_',''));
        });

        $.ajax({
            type: "GET",
            async: true,
            url: "saveSubsetLicensorSeparations.php",
            data: "subset="+subset+"&cps="+cps+"&target="+ls_checked,
            dataType: "text",
            success: function(msg) {
                $.fancybox.close();
            }
        });
    }


    function addSeparation(subset, cps, ls_array){
        $j('#save_new_separation').html('<div class="loading"><img src="/images/spinner.gif" alt="Loading..." /></div>');
        $.ajax({
            type: "GET",
            async: true,
            url: "saveSeparations.php",
            data: "separation="+$('#new_separation').val(),
            dataType: "json",
            success: function(msg) {
                licensor_separations = msg;
                var html_for_pu_wrapper = createHTMLFancyBox(subset, cps, ls_array);
                $('.pu_wrapper').empty();
                $('.pu_wrapper').append(html_for_pu_wrapper);
                $j('#save_new_separation').html('Saved!');
                $(".btn-add").addClass('disabled');
            }
        });
    }

    // DEV
    function saveComposition(){

        var subset_id = $('#subset').val();
        var subset_side = $('#cps').val();
        var composition_query = $('#composition_query').val();
        var composition_note = $('#composition_note').val();

        var content = document.getElementById('composition_query').value;
        document.getElementById('target_composition_query').innerText = content;
        var content = document.getElementById('composition_note').value;
        document.getElementById('target_composition_note').innerText = content;

        composition_query = $('#target_composition_query').html();
        composition_note = $('#target_composition_note').html();
        var id = $('#compositios_notes_id').val();

        if(subset_id > 0 && cps != '' && (composition_query != '' ||  composition_note != '')){
            $.ajax({
                type: "GET",
                async: true,
                url: "saveComposition.php",
                data: "subset_id="+subset_id+"&subset_side="+subset_side+"&composition_query="+composition_query+"&composition_note="+composition_note+"&id="+id,
                dataType: "text",
                success: function(msg) {
                    $('#composition_query').val('');
                    $('#composition_note').val('');
                    $('#compositios_notes_id').val('');
                }
            });
        }
    }

    jQuery(document).on("keyup", "#new_separation", function () {
        if( $('#new_separation').val().length > 0){
            $(".btn-add").removeClass('disabled');
        }else{
            $(".btn-add").addClass('disabled');
        }
    })

    function getGroupCompSettings() {
        let req = {
            side: $('#cps').val(),
            project_id: getProjectId(),
            subset_id: getSubsetId(),
            board: getBoardNum()
        }

        if (!req.project_id || (!req.subset_id && !req.board) || !req.side) {
            return
        }

        $.get(
            '_groupCompSettings.php',
            req,
            function (settings) {
                if (settings) {
                    if (settings.hasOwnProperty('trap_off')) {
                        if (settings.trap_off) {
                            setTrapOff(true)
                        } else {
                            setTrapOff(false)
                        }
                    }
                }
            },
            'json'
        )
    }

// Data Collection - END
</script>
    <script type="text/javascript">
        function getProjectId() {
            let projectInput = document.getElementById('project')
            return +projectInput.value
        }

        function getSubsetId() {
            let subsetInput = document.getElementById('subset')
            let subsetVal = null

            if (subsetInput && subsetInput.value) {
                subsetVal = +subsetInput.value
            }

            return subsetVal
        }

        function getBoardNum() {
            let boardInput = document.getElementById('board')
            let boardVal = null

            if (boardInput && boardInput.value) {
                boardVal = +boardInput.value
            }

            return boardVal
        }

        function getCPS() {
            let cpsInput = document.getElementById('cps')
            return cpsInput.value
        }

        function getTrapOff() {
            let trapOffInput = document.getElementById('trapOff')
            return trapOffInput.checked
        }

        function setTrapOff(checked) {
            let trapOffInput = document.getElementById('trapOff')
            trapOffInput.checked = checked
        }

        /**
         * This section runs the Process Composed button
         */
        (() => {
            let $processComposedInput,
                $processComposedLoading,
                sendingCommand = false;

            function processComposed() {
                let projectId = getProjectId()
                let subsetId = getSubsetId()
                let boardNum = getBoardNum()
                let cps = getCPS()
                let trapOff = getTrapOff()

                if (!projectId) {
                    newBox.error("Please select a project")
                    document.getElementById('project').focus()
                    return false
                }

                if (!subsetId && !boardNum) {
                    newBox.error("Please select a subset or board")
                    document.getElementById('subset').focus()
                    return false
                }

                sendingCommand = true
                setProcessComposedDisabledStatus()
                let endpoint = "_driverProcessComposed.php"

                if (isOnERQList()) {
                    endpoint = "_driverProcessComposedExtQ.php"
                }

                jQuery.post(
                    endpoint,
                    {
                        projectId: projectId,
                        subsetId: subsetId,
                        boardNum: boardNum,
                        cps: cps,
                        trapOff: trapOff,
                    },
                    function (res) {
                        sendingCommand = false

                        if (!res || !res.hasOwnProperty('error') || res.error) {
                            if (res.hasOwnProperty('message')) {
                                alert('Error: ' + res.message)
                            } else {
                                alert('An unknown error occurred. Please contact dev.')
                            }
                        } else if (res.hasOwnProperty('message')) {
                            alert(res.message)
                        } else {
                            alert('Process composed command has been sent to cloudflow.')
                        }

                        setProcessComposedDisabledStatus()
                    }, 'json')
                    .fail(function () {
                        alert("An unknown error occurred, please contact Dev.")
                    })
            }

            function setProcessComposedDisabledStatus() {
                let projectId = getProjectId()
                let subsetId = getSubsetId()
                let boardNum = getBoardNum()

                $processComposedInput.attr('disabled', 'disabled')

                if (projectId && (subsetId || boardNum) && !sendingCommand && isOnERQList()) {
                    $processComposedInput.removeAttr('disabled')
                }

                if (sendingCommand) {
                    $processComposedLoading.show()
                } else {
                    $processComposedLoading.hide()
                }
            }

            window.addEvent('load', function () {
                $processComposedInput = jQuery(document).find('#btnProcessComposed')
                $processComposedLoading = jQuery(document).find('#processComposedLoading')

                jQuery(document).on("change", "#project", function () {
                    setProcessComposedDisabledStatus()
                })

                jQuery(document).on("change", "#subset", function () {
                    setProcessComposedDisabledStatus()
                })

                jQuery(document).on("change", "#board", function () {
                    setProcessComposedDisabledStatus()
                })

                $processComposedInput.click(function () {
                    processComposed()
                })

                setProcessComposedDisabledStatus()
            });
        })();
    </script>
</html>