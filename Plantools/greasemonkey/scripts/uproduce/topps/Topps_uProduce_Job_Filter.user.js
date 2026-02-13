// ==UserScript==
// @name        Topps_uProduce_Job_Filter
// @namespace   Topps_uProduce_Job_Filter
// @include     http://192.168.14.194/XMPieDashboard/Document/DocumentProcessINDD.aspx?AccountID=*&AccountName=Topps+Card+Factory*
// @include     http://192.168.14.194/XMPieDashboard/JobCenter/JobList.aspx?*
// @include     http://192.168.14.194/XMPieDashboard/Document/DocumentDetails.aspx?AccountID=*&AccountName=Topps+Card+Factory*
// @include     http://192.168.14.194/XMPieDashboard/*/*
// @exclude		http://192.168.14.194/XMPieDashboard/Plan/PlanGenerateProofSet.aspx*
// @exclude		http://192.168.14.194/XMPieDashboard/Document/DocumentProcessINDD.aspx?AccountID=6&AccountName=SproutLoud*
// @include     http://192.168.14.218/XMPieDashboard/Document/DocumentProcessINDD.aspx?AccountID=*&AccountName=Topps+Card+Factory*
// @include     http://192.168.14.218/XMPieDashboard/JobCenter/JobList.aspx?*
// @include     http://192.168.14.218/XMPieDashboard/Document/DocumentDetails.aspx?AccountID=*&AccountName=Topps+Card+Factory*
// @include     http://192.168.14.218/XMPieDashboard/*/*
// @exclude		http://192.168.14.218/XMPieDashboard/Plan/PlanGenerateProofSet.aspx*
// @exclude		http://192.168.14.218/XMPieDashboard/Document/DocumentProcessINDD.aspx?AccountID=6&AccountName=SproutLoud*
// @require     http://ajax.googleapis.com/ajax/libs/jquery/1.8.2/jquery.min.js
// @require     http://toppscardfactory.rex3.com/plantools/greasemonkey/filterlist.js
// @updateURL	https://toppscardfactory.rex3.com/plantools/greasemonkey/Topps_uProduce_Job_Filter.user.js
// @downloadURL	https://toppscardfactory.rex3.com/plantools/greasemonkey/Topps_uProduce_Job_Filter.user.js
// @version     1.3
// ==/UserScript==



//functions
/**********************************************************************************************************************/
function updateBleed(){
	var seperateFiles = $('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PDFMultiSingleCheckBox').attr('checked');
		
	if(seperateFiles=="checked")
	{
		//$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedYTextBox').attr('value','0');		//no longer needed. 6.5 contains a bug that doesnt honor pdf job options bleed
		//$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedXTextBox').attr('value','0');
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedTopTextBox').attr('value','0.188');
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedBottomTextBox').attr('value','0.188');
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedLeftOrInsideTextBox').attr('value','0.188');
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedRightOrOutsideTextBox').attr('value','0.188');
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_chkBleedUseDoc').attr('checked',false);
	}
	else
	{
		//$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedYTextBox').attr('value','0.188');
		//$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedXTextBox').attr('value','0.188');
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedTopTextBox').attr('value','0.188');
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedBottomTextBox').attr('value','0.188');
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedLeftOrInsideTextBox').attr('value','0.188');
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedRightOrOutsideTextBox').attr('value','0.188');
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_chkBleedUseDoc').attr('checked',false);
		
	}
}



//simulate click
$.fn.simulateClick = function() {
return this.each(function() {
    if('createEvent' in document) {
        var doc = this.ownerDocument,
            evt = doc.createEvent('MouseEvents');
        evt.initMouseEvent('click', true, true, doc.defaultView, 1, 0, 0, 0, 0, false, false, false, false, 0, null);
        this.dispatchEvent(evt);
    } else {
        this.click(); // IE
    }
});
}


/*
//simulate click
$.fn.simulateClick = function()
{
	return this.each(function()
	{
    	if('createEvent' in document)
			{
        		var doc = this.ownerDocument,evt = doc.createEvent('MouseEvents');
        		evt.initMouseEvent('click', true, true, doc.defaultView, 1, 0, 0, 0, 0, false, false, false, false, 0, null);
        		this.dispatchEvent(evt);
    		}
			else
			{
        	this.click(); // IE
    		}
	});
}
*/




/**********************************************************************************************************************/





//set current location and if producing job set recent job
/*********************************************************************************************************************/
		var current_location = $(location).attr('href');
		if(current_location.search('DocumentProcessINDD')!= -1)
		{
			sessionStorage.setItem("most_recent_job", $(location).attr('href'));
			var CampaignHeader = $('#ctl00_LeftContentPlaceHolder_CampaignComponentsList_CampaignNameLabel').text();
			sessionStorage.setItem("most_recent_project", CampaignHeader);
		}
/**********************************************************************************************************************/





/**********************************************************************************************************************
$('#ctl00_RightContentplaceholder_EditButtons1_SaveButton').bind('click', function(){
	sessionStorage.setItem("job_submited", "true");
});
var job_submited = sessionStorage.getItem("job_submited");
**********************************************************************************************************************/


/*

if(current_location.search('PlanUpload.aspx')!= -1 | current_location.search('Topps+Card+Factory')!= -1)
{
	var project = $('#ctl00_MainContentPlaceHolder_PlanTopBlueDiv_TitleLabel').text().substr(0,6);
	
	//var file = $('.ruFileWrap').clone();
	
	//$('.ruFileWrap').after(file.contents().attr("type","text"));
	$('.ruFileWrap').ready().simulateClick();
	//$('#ctl00_MainContentPlaceHolder_RadUpload1file0').ready().simulateClick();
	//$('#ctl00_MainContentPlaceHolder_RadUpload1file0').attr("type", "text");	
	//$('#ctl00_MainContentPlaceHolder_RadUpload1file0').attr("title", project+".plan");
	//$('#ctl00_MainContentPlaceHolder_RadUpload1file0').attr("alt", project+".plan");
	//$('#ctl00_MainContentPlaceHolder_RadUpload1file0').attr("value", "M:/t/topps/CARDS/"+project+"/"+project+".plan");
	//$('#ctl00_MainContentPlaceHolder_RadUpload1file0').attr("type", "file");	

//http://192.168.14.194/XMPieDashboard/Plan/PlanUpload.aspx?AccountID=8&AccountName=Topps+Card+Factory&CampaignID=134&CampaignName=13MTSB&PlanID=127&PlanName=13MTSB.plan
}
*/



//populate recent job button
/**********************************************************************************************************************/
if(current_location.search('DocumentList')!= -1 | current_location.search('DocumentDetails')!= -1 | current_location.search('DocumentProcessINDD')!= -1)
{
	//widen the nav bar
	$('#nav > div').css('width','575px');
	//clone campaign button
	$('.JobCenter').clone().addClass('RecentJob Custom').appendTo('#nav > div');
	//reset ids to avoid conflict and rename button
	$('.RecentJob > a').attr('id','recentjob_link');
	$('.RecentJob > a > span').attr('id','recentjob_label');
	$('.RecentJob > a > span').text('Recent Job');
}
else
{
	//widen the nav bar
	$('#nav > div').css('width','575px');
	//clone campaign button
	$('.Campaign').clone().addClass('RecentJob Custom').appendTo('#nav > div');
	//reset ids to avoid conflict and rename button
	$('.RecentJob > a').attr('id','recentjob_link');
	$('.RecentJob > a > span').attr('id','recentjob_label');
	$('.RecentJob > a > span').text('Recent Job');
}
//get the most recent job produced
var recentjob = sessionStorage.getItem("most_recent_job");
//update button href with most recent job
$('#recentjob_link').attr('href',recentjob);
/**********************************************************************************************************************/
















//topps ticket filter
/**********************************************************************************************************************/
if(current_location.search('DocumentProcessINDD')!= -1 && current_location.search('Topps')!= -1)
{
	updateBleed();
	//adjust recipients filters
	$('#aSkip').click();
	$('#ctl00_RightContentplaceholder_ProductionRecipient1_FilterTypeFilterTR > td').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeQuery').attr('checked',true);
	$('#ctl00_RightContentplaceholder_ProductionRecipient1_txtRecipientQuery').css('width','390px').css('height','110px');
	$("#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_ddlJobOptions option[value='TOPPS']").attr("selected", "selected");	
	
	var DocHeader = $('#ctl00_RightContentplaceholder_DocTopBlueDiv_TitleLabel').text();
	var templateSide = DocHeader.substr(-3);
	var templateSide2 = DocHeader.substr(-2);
	
	
	//AUTO COMPOSED FRONT/BACK SELECTION
	if(templateSide == "CRB" || templateSide2 == "_B" || templateSide == "_BK")
	{
		$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORRadioButton').click();
		$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORDropDownList option[value='Composed_BK']").attr("selected", "selected");	
	}
	else
	if(templateSide == "CRF" || templateSide2 == "_F" || templateSide == "_FR" || templateSide == "CVR" || templateSide == "INS")
	{
		$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORRadioButton').click();
		$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORDropDownList option[value='Composed_FR']").attr("selected", "selected");	
	}
	
	// Disable auto compression selection for separate files
	$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PDFMultiSingleCheckBox').change(function () {
		$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_NoCompressionRadioButton').click();
		updateBleed();
	});
	
	
	
	$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PPMLSecondaryDestinationHasContentCustomValidator').parent().addClass('filter_destination_td');
	$('.filter_destination_td').parent().prepend('<td><span class="form-prompt">Destination Filter:</span></td>');
	$('.filter_destination_td').append("<input style='margin-left: -20px; width:325px;' id='filterdes_input' name='regexp'><script language='javascript' type='text/javascript'>$('#filterdes_input').bind('keyup', function(){$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PrimaryDestinationDropDownList option').css('display','');var filter_input = $('#filterdes_input').val().toUpperCase();if(filter_input!=''){var dis_des = 'none';}else{var dis_des = '';}$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PrimaryDestinationDropDownList option:contains(\"'+filter_input+'\"):first').attr('selected', 'selected');$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PrimaryDestinationDropDownList option').not(':contains(\"'+filter_input+'\")').css('display', dis_des);});</script>");
	
	

	
	
	$('#filterdes_input').bind('click',function(){
		$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PrimaryDestinationRadioButton').simulateClick();
		//$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_DeleteOutputCheckBox').attr('checked',true);
	});
	
	
	
	
	
	
	
	



	
	
	
	
	
	
	
	
	
	
	
	
	/*
	function(){
	option[value=\"'+num+'\"]')
	function(){var filter_input = $('#filterdes_input').val();$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_PrimaryDestinationDropDownList > options:contains('"+filter_input+"'):first").attr("selected", "selected");}
	
	$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PrimaryDestinationDropDownList option[value=\"500\"]').attr('selected', 'selected');	
		var filter_input = $('#filterdes_input').val());
		
		$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_PrimaryDestinationDropDownList > options:contains('"+filter_input+"'):first").attr("selected", "selected");
	}
	
	
	$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PrimaryDestinationDropDownList option').css('display','none');
	*/
	
	
	//set fail on overflow and missing fonts as default
	$("#ctl00_RightContentplaceholder_ProductionPrintPolicies1_FontsPolicyDropDownList option[value='2']").attr("selected", "selected");	
	$("#ctl00_RightContentplaceholder_ProductionPrintPolicies1_OverflowPolicyDropDownList option[value='2']").attr("selected", "selected");	
	
	//hide - JDF/COPIES/TRACKING/IMPOSITION panels
	$('#ctl00_RightContentplaceholder_ProductionPrintJDF1_JDFTitlePanel').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionPrintCopies1_CopiesTitlePanel').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionTracking1_TrackingTitlePanel').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionTracking1_TrackingWithoutLicensePanel').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionPrintImposition1_ImpositionTitlePanel').css('display','none');
	
	//recipients - filter unused
	$('#ctl00_RightContentplaceholder_ProductionRecipient1_PortTR').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeTable').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeTable + label').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionRecipient1_ucRecipientTable_hfState').parent().css('display','none');          // skip button
	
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
	//$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_DeleteOutputCheckBox').attr('checked',true);
	$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_NewDestinationLinkTR').attr( 'style','' );
	
	
	var des_tr = $('#ctl00_RightContentplaceholder_ProductionPrintProduction1_NewDestinationLinkTR').clone().attr( 'style','' );
	
	$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_NewDestinationLinkTR').after(des_tr);
	//$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_FFPMQueuesTR').css('display','inline !important');
	
	
	
	
	
	//job policies - filter unused
	$('#ctl00_RightContentplaceholder_ProductionPrintPolicies1_PoliciesPanel').css('display','block');
	$('#ctl00_RightContentplaceholder_ProductionPrintPolicies1_AssetsPolicyLabel').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionPrintPolicies1_AssetsPolicyDropDownList').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionPrintPolicies1_StylePolicyLabel').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionPrintPolicies1_StylePolicyDropDownList').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionPrintPolicies1_OutputSizePolicyTR').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionPrintPolicies1_FlatteningPolicyLabel').css('display','none');
	$('#ctl00_RightContentplaceholder_ProductionPrintPolicies1_FlatteningPolicyDropDownList').css('display','none');
	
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
}
else
//topps document details
if(current_location.search('DocumentDetails')!= -1 && current_location.search('Topps')!= -1)
{
	$('#ctl00_RightContentplaceholder_DetailButtons1_ProofTD').css('display','none');
	$('#ctl00_RightContentplaceholder_DetailButtons1_DeployTD').css('display','none');
	
	/*
	if(job_submited == "true")
	{
		$('#ctl00_DashboardHeader_JobCenterHyperlink').click();
	}
	*/

}
/**********************************************************************************************************************/



	var recentproject = sessionStorage.getItem("most_recent_project");
	var desDropdownState = $("#ctl00_RightContentplaceholder_DestinationTypeDropDownList option[value='2']").attr("selected");
	if( desDropdownState != "selected")
	{
		$("#ctl00_RightContentplaceholder_DestinationTypeDropDownList option[value='2']").attr("selected", "selected");
		$("#ctl00_RightContentplaceholder_DestinationTypeDropDownList").change();
	}
	
	$("#ctl00_RightContentplaceholder_DestinationControl_AddressTextBox").css('width','900px');
	//$("#ctl00_RightContentplaceholder_DestinationControl_AddressTextBox").attr('value','\\\\desktopserver\\main\\t\\topps\CARDS\\{PROJECT}\\{PROJECT}_RampageHotFolders\\');
	$("#ctl00_RightContentplaceholder_DestinationControl_ExampleLabel")
			.html('<i style="font-size:15px">for example: </i><i style="font-size:20px">\\\\desktopserver\\main\\t\\topps\\CARDS\\<span style="color:red">'+recentproject+'</span>\\<span style="color:red">'+recentproject+'</span>_RampageHotFolders\\<span style="color:red">{RAMPAGE_NAME}</span></i>')
	
	
	
	





/**********************************************************************************************************************
else
//job list
if(current_location.search('JobList')!= -1)
{
	if(job_submited == "true")
	{sessionStorage.setItem("job_submited", "false");}
}
**********************************************************************************************************************/




