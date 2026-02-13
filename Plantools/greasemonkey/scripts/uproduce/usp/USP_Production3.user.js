// ==UserScript==
// @name        USP Production3
// @namespace   USP Production3
// @include     http://192.168.14.138/XMPieDashboard/Document/DocumentDetails.aspx?AccountID=*&AccountName=USP&CampaignID=*&CampaignName=*&DocumentID=*&DocumentName=*
// @include     http://192.168.14.138/XMPieDashboard/Document/DocumentProcessPrint.aspx?AccountID=*&AccountName=USP*
// @include     http://192.168.14.138/XMPieDashboard/Document/DocumentDetails.aspx?AccountID=*&AccountName=USP&CampaignID=*&CampaignName=*&DocumentID=*&DocumentName=*
// @include     http://192.168.14.138/XMPieDashboard/Document/DocumentProcessPrint.aspx?AccountID=*&AccountName=USP*

// @require     http://toppscardfactory.rex3.com/plantools/greasemonkey/resources/xmpiejquery.js
// @updateURL	https://toppscardfactory.rex3.com/plantools/greasemonkey/scripts/uproduce/usp/USP_Production3.user.js
// @downloadURL	https://toppscardfactory.rex3.com/plantools/greasemonkey/scripts/uproduce/usp/USP_Production3.user.js
// @version     2.0
// @grant       none
// ==/UserScript==


//Vars
var selectedDB = "";
var isSeed = false;
var isSample = false;
var recordQty = 0;

//Needed to reset the imposition settings (bug)
if($("#ctl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList option[value='1']").attr("selected")=="selected"){
	setImpo("production");
	setImpo("proof");
}

/**********************************
*								  *
*		JOB OPTIONS UI			  *
*								  *
*	Our custom UI div that we	  *
*	append to the page			  *
*								  *
***********************************/


//Build out radio div
var optionsRadio = '<div id="processingOptionsDiv" style="padding-top:15px;padding-bottom:15px;padding-left:22px;">';
optionsRadio += '<div class="noti" id="selectNoti" style="display:none"><h3 style="color:red;padding-left:200px;margin-top:5px;margin-bottom:-23px">Select a Job type</h3></div>';
optionsRadio += '<div class="noti" id="proofNoti" style="display:none"><h3 style="color:green;padding-left:200px;margin-top:5px;margin-bottom:-23px">Proof Enabled</h3></div>';
optionsRadio += '<div class="noti" id="prodNoti" style="display:none"><h3 style="color:green;padding-left:200px;margin-top:5px;margin-bottom:-23px">Production Enabled</h3></div>';
optionsRadio += '<div class="noti" id="sampNoti" style="display:none"><h3 style="color:green;padding-left:200px;margin-top:5px;margin-bottom:-23px">Sample Enabled</h3></div>';
optionsRadio += '<div class="noti" id="seedNoti" style="display:none"><h3 style="color:green;padding-left:200px;margin-top:5px;margin-bottom:-23px">Seed Enabled</h3></div>';
optionsRadio += '<table cellpadding="5"><tr><td><span class="SectionTitle">Production Settings</span></td></tr>';
optionsRadio += '<tr><td><span>';
optionsRadio += '<input disabled="disabled" name="productionOptionsGroup" type="radio" id="customSeedOptions" value="customSeedOptions">';
optionsRadio += '</span><span><label for="customSeedOptions">Seed Job Settings</label></span></td></tr>';
optionsRadio += '<tr><td><span>';	
optionsRadio += '<input disabled="disabled" name="productionOptionsGroup" type="radio" id="customProofOptions" value="customProofOptions">';
optionsRadio += '</span><span><label for="customProofOptions">Proof Job Settings</label></span></td></tr>';
optionsRadio += '<tr><td><span>';
optionsRadio += '<input disabled="disabled" name="productionOptionsGroup" type="radio" id="customProductionOptions" value="customProductionOptions">';
optionsRadio += '</span><span><label for="customProductionOptions">Production Job Settings</label></span></td></tr>';
optionsRadio += '<tr><td><span>';
optionsRadio += '<input disabled="disabled" name="productionOptionsGroup" type="radio" id="customSampleOptions" value="customSampleOptions">';
optionsRadio += '</span><span><label for="customSampleOptions">Sample Job Settings</label></span></td></tr>';
optionsRadio += '</table></div>';


/**********************************
*								  *
*		APPEARANCE				  *
*								  *
*	All the appearance changes	  *
*	made to page elements		  *
*								  *
***********************************/


//Manuipulate Appearance on load
$('#ctl00_RightContentplaceholder_ProductionRecipient1_RecipientInfoTitlePanel').parent().parent().prepend(optionsRadio);
$('#ctl00_RightContentplaceholder_ProductionRecipient1_RecipientInfoTitlePanel').removeClass('FirstProductionSectionTitle').addClass('ProductionSectionTitle');
$("#ddlRecipientTables").css('width','345');

//recipients - filter unused
$('#ctl00_RightContentplaceholder_ProductionRecipient1_PortTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionRecipient1_FilterTypeFilterTR').css('display','none');

//hide - JDF/COPIES/TRACKING/IMPOSITION panels
$('#ctl00_RightContentplaceholder_ProductionPrintJDF1_JDFTitlePanel').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintCopies1_CopiesTitlePanel').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionTracking1_TrackingTitlePanel').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionTracking1_TrackingWithoutLicensePanel').css('display','none');

//production and deployment - filter unused
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_FirstRecordAdorNameNoteLabel').remove();
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_CreateVPCRadioButton').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_CreateVPCRadioButton + label').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_ConfigurationFileDiv').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_ConfigurationFileDropDownList').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_AppendJobIDCheckBox').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_AppendJobIDCheckBox + label').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PrimaryAndSecondaryDestinationRadioButton').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PrimaryAndSecondaryDestinationRadioButton + label').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_SecondaryDestinationMessageTR').remove();
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_SecondaryDestinationLabel').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_SecondaryDestinationDropDownList').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_CopyAssetsCheckBox').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_CopyAssetsCheckBox + label').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_CopyResourcesCheckBox').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_CopyResourcesCheckBox + label').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_DeleteOutputCheckBox').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_DeleteOutputCheckBox + label').css('display','none');

//advanced parameters display - filter unused
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_AdvancedPanel').css('display','block');
$("span:contains('Transparency Implementation:')").css('display','none');
$('.Transparency').css('display','none');
$('.InDesignRendering').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_EmbedTitleTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_EmbedFontsTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_EmbedAssetsTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_EmbedResourcesTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_EmbedPPMLResourcesTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_CacheEnvDefaultTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_CacheEnvNotDefaultTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_RIPGlobalCacheTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_uProduceGlobalCacheTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_SeparateReusableContentTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_SeparateUniqueContentTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_MetadataTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_DSPerDocTR').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_LableMasterPagesTR').css('display','none');

$("#ctl00_RightContentplaceholder_ProductionPrintPolicies1_FlatteningPolicyLabel").parent().parent().css('display','none');
$("#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedTopLabel").parent().parent().css('display','none');
$("#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_chkBleedUseDoc").parent().parent().parent().css('display','none');
$("#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedTitleTR").css('display','none');
	
$('#ctl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionPanel').css('display','block');
$('#ctl00_RightContentplaceholder_ProductionPrintPolicies1_PoliciesImage').click();

/**********************************
*								  *
*			BINDS				  *
*								  *
*	All the functions bound		  *
*	to page elements			  *
*								  *
***********************************/



//Recipient Table
$('#ddlRecipientTables').bind('DOMNodeInserted DOMNodeRemoved', function(event) {
    if (event.type == 'DOMNodeInserted') {
		selectedDB = $("#ctl00_RightContentplaceholder_ProductionRecipient1_ddlRecipientDataSource").find("option").filter(":selected").text();
		selectedDB = selectedDB.substring(0,selectedDB.length-4);
		
		$("#ddlRecipientTables option[value='"+selectedDB+"']").attr("selected", "selected");
		//setting selected table in hidden field
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_ucRecipientTable_hfSelectedRecipientTable").val(selectedDB);
		
		initializeUSP_DefaultSettings();
		
		if(selectedDB.toUpperCase().indexOf("SAMPLE")!= -1){
			isSeed = false;
			isSample = true;
			toggleProcessingOptions();
		}else	if(selectedDB.toUpperCase().indexOf("SEED")!= -1){
			isSample = false;
			isSeed = true;
			toggleProcessingOptions();
		} else {
			isSample = false;
			isSeed = false;
			toggleProcessingOptions();
		}
		
		updateQuery();
	}
});

//Recipient Count
$("#ctl00_RightContentplaceholder_ProductionRecipient1_ucRecipientTable_lblRecipientsCount").bind('DOMNodeInserted DOMNodeRemoved', function(event) {
		updateQuery();
});

//Seed options function
$('#customSeedOptions').change(function () {
		$(".noti").css("display","none");
		$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORDropDownList option[value='JobName_Seed']").attr("selected", "selected");	
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangePartRadioButton").removeAttr('checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangeAllRadioButton").attr('checked','checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangeAllRadioButton").click();
		setImpo("seed");
});

//Proof options function
$('#customProofOptions').change(function () {
		$("#selectNoti").css("display","none");
		$("#prodNoti").css("display","none");
	  $("#sampNoti").css("display","none");
		$("#proofNoti").css("display","block");
		$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORDropDownList option[value='JobName_Proof']").attr("selected", "selected");
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeQuery").removeAttr('checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeTable").attr('checked','checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeTable").click();	

		$("#ctl00_RightContentplaceholder_ProductionRecipient1_txtRecipientQuery").attr('rows','2');
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_txtRecipientQuery").val('');
    $("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangeAllRadioButton").attr('checked','checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangeAllRadioButton").click();
	  //$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangeAllRadioButton").removeAttr('checked');
		//$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangePartRadioButton").attr('checked','checked');
		//$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangePartRadioButton").click();
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_FromTextBox").attr('value','1');
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_ToTextBox").attr('value','6');
		
		setImpo("proof");
		splitToBatches(false);
});

//Production options function
$('#customProductionOptions').change(function () {
		$("#selectNoti").css("display","none");
		$("#proofNoti").css("display","none");
	  $("#sampNoti").css("display","none");
		$("#prodNoti").css("display","block");
		$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORDropDownList option[value='JobName_2Up']").attr("selected", "selected");	
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangePartRadioButton").removeAttr('checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangeAllRadioButton").attr('checked','checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangeAllRadioButton").click();
		setImpo("production");
		updateQuery();
});

//Production options function
$('#customSampleOptions').change(function () {
		$("#selectNoti").css("display","none");
		$("#proofNoti").css("display","none");
	  $("#prodNoti").css("display","none");
		$("#sampNoti").css("display","block");
		$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORDropDownList option[value='JobName_Sample']").attr("selected", "selected");	
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangePartRadioButton").removeAttr('checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangeAllRadioButton").attr('checked','checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_RangeAllRadioButton").click();
		setImpo("production");
		updateQuery();
});

/***********************************
*								   *
*			FUNCTIONS			   *
*								   *
*	All the functions used		   *
*	to manipulate page fields	   *
*								   *
*		- use of unsafe window	   *
*		  present 				   *
*								   *
*	splitToBatches(bool)		   *
*	updateQuery()				   *
*	toggleProcessingOptions()	   *
*	setImpo(jobType)			   *
*	getRecordQty()				   *
*	initializeUSP_DefaultSettings()*
*								   *
*								   *	
************************************/

/*
 *	the asp auto generated functions did not work with the newer versions of firefox 
 *	so we replaced them with these 3 local functions
 */
function myValidatorEnable(r,n) {
    r.disabled = (n != false);
}

function myChangeValidatorEnablement(n,t){
  var r,i;
  if(t!=null)
    for(i=0;i<t.length;++i)
      r=document.getElementById(t[i]),r!=null&&myValidatorEnable(r,n)
}

function myChangeControlAndValidatorEnablementByRadio(n,t,i){
  var r=document.getElementById(n);
  r!=null && (disabled=!r.checked, ChangeEnablement(disabled,t), myChangeValidatorEnablement(!disabled,i));
}

function splitToBatches(bool){
	if(bool==true){
		$('#ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitJobCheckBox').attr('checked','true');
		unsafeWindow.ChangeControlAndValidatorEnablementByRadio('ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitJobCheckBox',['ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitRecordsNumTextBox','ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitTypeDropDownList','ctl00_RightContentplaceholder_ProductionRecipientRange1_cbMergeOutput'],['ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitRecordsNumRequiredFieldValidator','ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitRecordsNumCompareValidator']);
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitTypeDropDownList option[value='1']").attr("selected", "selected");	
		recordQty = getRecordQty();
		batchQty = Math.ceil(recordQty / 10000);
		$("#ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitRecordsNumTextBox").val(batchQty);
	}else{
		$('#ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitJobCheckBox').removeAttr('checked');
		myChangeControlAndValidatorEnablementByRadio('ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitJobCheckBox',['ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitRecordsNumTextBox','ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitTypeDropDownList','ctl00_RightContentplaceholder_ProductionRecipientRange1_cbMergeOutput'],['ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitRecordsNumRequiredFieldValidator','ctl00_RightContentplaceholder_ProductionRecipientRange1_SplitRecordsNumCompareValidator']);
	}
}

function updateQuery(){
	recordQty = getRecordQty();
	if(recordQty > 10000){
		$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORDropDownList option[value='JobName_2Up']").attr("selected", "selected");	
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeTable").removeAttr('checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeQuery").attr('checked','checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeQuery").click();
		
		dbQuery = "Select \*\nFrom \@\["+selectedDB+"\] Where BATCH_ID \= \'1\'";
		//$("#ctl00_RightContentplaceholder_ProductionRecipient1_txtRecipientQuery").attr('rows','');
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_txtRecipientQuery").val(dbQuery);
		splitToBatches(true);
		
	}else{
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeQuery").removeAttr('checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeTable").attr('checked','checked');
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeTable").click();		
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_txtRecipientQuery").attr('rows','2');
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_txtRecipientQuery").val('');
		splitToBatches(false);
	}


	if(selectedDB.toUpperCase().indexOf("SEED") == -1 && selectedDB.toUpperCase().indexOf("SAMPLE") == -1){
		//var query = "SELECT * FROM @[USP 159290 Winter 2017 Cell 560 Drop 2] 
		var randomIds = getRandomRecordIds();
		var query = "SELECT \*\nFROM \@\["+selectedDB+"\] WHERE \[Presort Sequence\] IN \(";

			for(var i = 0; i < randomIds.length; i++){
				query += "\'"+randomIds[i]+"\'";
				if(i != randomIds.length - 1){
					query += ","
				}
			}

		query += "\)";
		$("#ctl00_RightContentplaceholder_ProductionRecipient1_txtRecipientQuery").val(query);
	}

}

function getRandomRecordIds(){
	var max = getRecordQty();
	var min = 0;	
	var result = [];

	if(max != NaN && max > 6 && max != undefined){
		while(result.length < 5){
			var ranInt = Math.floor(Math.random()*(max-min+1)+min);
			if(result.indexOf(ranInt) == -1){
				result.push(ranInt);
			}
		}
  }
	return result;
}


function toggleProcessingOptions(){
	if(isSeed == true){
		$('#customSeedOptions').removeAttr('disabled');
		$('#customProductionOptions').attr('disabled','disabled');
		$('#customProofOptions').attr('disabled','disabled');
		$('#customSampleOptions').attr('disabled','disabled');
		$('#customSeedOptions').click();
		$("#seedNoti").css("display","block");
	}else{
		$('#customSeedOptions').attr('disabled','disabled').removeAttr('checked');
		$('#customProductionOptions').removeAttr('disabled').removeAttr('checked');
		$('#customSampleOptions').removeAttr('disabled').removeAttr('checked');
		$('#customProofOptions').removeAttr('disabled').removeAttr('checked');
		$("#seedNoti").css("display","none");
		$("#proofNoti").css("display","none");
		$("#prodNoti").css("display","none");
		$("#sampNoti").css("display","none");
		$("#selectNoti").css("display","block");
		
		if(isSample == true){
			$('#customSampleOptions').removeAttr('disabled');
		  $('#customProductionOptions').removeAttr('checked');
		  $('#customProofOptions').removeAttr('checked');
		  $('#customSeedOptions').removeAttr('checked');
		  $('#customSampleOptions').click();
			$("#selectNoti").css("display","none");
		  $("#sampNoti").css("display","block");
			
		}
		
	}
}

function setImpo(jobType){
	if(jobType == "seed"){
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList option[value='1']").removeAttr("selected");
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList option[value='3']").attr("selected", "selected");
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_SheetNameDropDownList option[value='A4']").removeAttr("selected");
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_SheetNameDropDownList option[value='Custom']").attr("selected", "selected");
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList").trigger("change");
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_SheetWidthTextBox").attr('value','17');
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_SheetHeightTextBox").attr('value','14');
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_NUPXTextBox").attr('value','2');
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_NUPYTextBox").attr('value','1');
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_DuplexCheckBox").attr("checked", "checked");
	}else if(jobType == "proof"){
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList option[value='3']").removeAttr("selected");
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList option[value='1']").attr("selected", "selected");
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList").trigger( "change" );
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_NUPXTextBox").attr('value','2');
	}else if(jobType == "production"){
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList option[value='1']").removeAttr("selected");
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList option[value='3']").attr("selected", "selected");
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_SheetNameDropDownList option[value='A4']").removeAttr("selected");
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_SheetNameDropDownList option[value='Custom']").attr("selected", "selected");
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList").trigger( "change" );
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_SheetWidthTextBox").attr('value','17');
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_SheetHeightTextBox").attr('value','14');
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_NUPXTextBox").attr('value','2');
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_NUPYTextBox").attr('value','1');
			$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_DuplexCheckBox").attr("checked", "checked");
	}
}

function getRecordQty(){
	return Number($("#ctl00_RightContentplaceholder_ProductionRecipient1_ucRecipientTable_lblRecipientsCount").text());
}

function initializeUSP_DefaultSettings(){
	$("#ctl00_RightContentplaceholder_ProductionRecipient1_SchemaDataList_ctl00_ddlDataSource option[value='1995']").attr("selected", "selected");
	$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORRadioButton').click();
	$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PrimaryDestinationRadioButton').click();
	$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_PrimaryDestinationDropDownList option[value='68']").attr("selected", "selected");
	$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_ddlJobPriority option[value='Low']").attr("selected", "selected");
	$("#ctl00_RightContentplaceholder_ProductionPrintPolicies1_FontsPolicyDropDownList option[value='2']").attr("selected", "selected");	
	$("#ctl00_RightContentplaceholder_ProductionPrintPolicies1_AssetsPolicyDropDownList option[value='2']").attr("selected", "selected");	
	$("#ctl00_RightContentplaceholder_ProductionPrintPolicies1_OverflowPolicyDropDownList option[value='2']").attr("selected", "selected");	
	$("#ctl00_RightContentplaceholder_ProductionPrintPolicies1_OutputSizePolicyDropDownList option[value='2']").attr("selected", "selected");	
	$("#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_ddlJobOptions option[value='463_XMPiEQualityHigh']").attr("selected", "selected");
	$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_chkBleedUseDoc').attr('checked',false);
}








/*	Event listener when content is changed
$('#ddlRecipientTables').bind('DOMNodeInserted DOMNodeRemoved', function(event) {
    if (event.type == 'DOMNodeInserted') {
        alert('Content added! Current content:' + '\n\n' + this.innerHTML);
    } else {
        alert('Content removed! Current content:' + '\n\n' + this.innerHTML);
    }
});
*/

/*



$("#ctl00_RightContentplaceholder_ProductionRecipient1_ddlRecipientDataSource").change(function () {
			//alert(Number($("#ctl00_RightContentplaceholder_ProductionRecipient1_ucRecipientTable_lblRecipientsCount").text()));
			
			//alert(Number($("#ctl00_RightContentplaceholder_ProductionRecipient1_ucRecipientTable_lblRecipientsCount").text()));

});



$("#ddlRecipientTables").change(function () {
			//alert(Number($("#ctl00_RightContentplaceholder_ProductionRecipient1_ucRecipientTable_lblRecipientsCount").text()));
			//updateQuery();
			//alert(Number($("#ctl00_RightContentplaceholder_ProductionRecipient1_ucRecipientTable_lblRecipientsCount").text()));

});



	$('#ctl00_RightContentplaceholder_ProductionRecipient1_ddlRecipientDataSource').change(function () {

		
		currentDataSourceId = $("#ctl00_RightContentplaceholder_ProductionRecipient1_ddlRecipientDataSource").find("option").filter(":selected").val();
		alert(currentDataSourceId);
		$('.hfDataSourceID').val(currentDataSourceId)
		alert($('.hfDataSourceID').val());
	});
//Seed options function


	$('#customSeedOptions').change(function () {
		//$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_NoCompressionRadioButton').click();
		//$("#ctl00_RightContentplaceholder_ProductionRecipient1_ddlRecipientDataSource").change();
		
		selectedDB = $("#ctl00_RightContentplaceholder_ProductionRecipient1_ddlRecipientDataSource").find("option").filter(":selected").text();
		selectedDB = selectedDB.substring(0,selectedDB.length-4);
		dbTableOptionHTML = '<option selected="selected" value='+selectedDB+'>'+selectedDB+'</option>';
		//currentTableSelection = $("#ddlRecipientTables").find("option").filter(":selected");
		//currentTableSelection.attr(
		//$('#ddlRecipientTables').prepend(dbTableOptionHTML);
		$('#ddlRecipientTables').find("option").filter(":first-child").after(dbTableOptionHTML);
		
		//alert(selectedTable);

	});
*/


/*	Event listener when content is changed
$('#ddlRecipientTables').bind('DOMNodeInserted DOMNodeRemoved', function(event) {
    if (event.type == 'DOMNodeInserted') {
        alert('Content added! Current content:' + '\n\n' + this.innerHTML);
    } else {
        alert('Content removed! Current content:' + '\n\n' + this.innerHTML);
    }
});
*/


/*
function setImpo(jobType){
		switch(jobType)
			{
			case "seed":
				$("#ctl00_ddlDataSourcectl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList option[value='1']").removeAttr("selected");
				$("#ctl00_ddlDataSourcectl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList option[value='3']").attr("selected", "selected");
				$("#ctl00_ddlDataSourcectl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList").change();
				$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_SheetWidthTextBox").attr('value','17');
				$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_SheetHeightTextBox").attr('value','13.88');
				$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_NUPXTextBox").attr('value','1');
				$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_NUPYTextBox").attr('value','1');
			  break;
			case "proof":
				$("#ctl00_ddlDataSourcectl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList option[value='1']").attr("selected", "selected");
			  break;
			case "production":
				$("#ctl00_ddlDataSourcectl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTemplateDropDownList option[value='3']").attr("selected", "selected");
				$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_SheetWidthTextBox").attr('value','17');
				$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_SheetHeightTextBox").attr('value','13.88');
				$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_NUPXTextBox").attr('value','2');
				$("#ctl00_RightContentplaceholder_ProductionPrintImposition1_NUPYTextBox").attr('value','1');
			  break;
			}


}*/
