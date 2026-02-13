// ==UserScript==
// @name        Topps_uProduce_Job_Filter
// @namespace   Topps_uProduce_Job_Filter
// @include     http://192.168.14.194/XMPieDashboard/Document/DocumentProcessINDD.aspx?AccountID=*&AccountName=Topps+Card+Factory*
// @require     http://ajax.googleapis.com/ajax/libs/jquery/1.8.2/jquery.min.js
// @grant       GM_getValue
// @grant       GM_setValue
// @version     1
// ==/UserScript==

//alert('Skipping table refresh');
function updateBleed(){
	var seperateFiles = $('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PDFMultiSingleCheckBox').attr('checked');
		
	if(seperateFiles=="checked")
	{
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedYTextBox').attr('value','0');
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedXTextBox').attr('value','0');
	}
	else
	{
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedYTextBox').attr('value','0.188');
		$('#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_BleedXTextBox').attr('value','0.188');
	}
}

updateBleed();

GM_setValue( 'most_recent_job' , $(location).attr('href') );


//adjust recipients filters
$('#aSkip').click();
$('#ctl00_RightContentplaceholder_ProductionRecipient1_FilterTypeFilterTR > td').css('display','none');
$('#ctl00_RightContentplaceholder_ProductionRecipient1_rbFilterTypeQuery').attr('checked',true);
$('#ctl00_RightContentplaceholder_ProductionRecipient1_txtRecipientQuery').css('width','390px').css('height','110px');
$("#ctl00_RightContentplaceholder_ProductionPrintAdvanced1_ddlJobOptions option[value='TOPPS']").attr("selected", "selected");	

var DocHeader = $('#ctl00_RightContentplaceholder_DocTopBlueDiv_TitleLabel').text();
var templateSide = DocHeader.substr(-3);

// Disable auto compression selection for separate files
$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_PDFMultiSingleCheckBox').change(function () {
	$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_NoCompressionRadioButton').click();
	updateBleed();
});

//AUTO COMPOSED FRONT/BACK SELECTION
if(templateSide == "CRB" || templateSide == "BK")
{
	$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORRadioButton').click();
	$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORDropDownList option[value='Composed_BK']").attr("selected", "selected");	
}
else
if(templateSide == "CRF" || templateSide == "FR")
{
	$('#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORRadioButton').click();
	$("#ctl00_RightContentplaceholder_ProductionPrintProduction1_FileNamingADORDropDownList option[value='Composed_FR']").attr("selected", "selected");	
}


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
$('#ctl00_RightContentplaceholder_ProductionRecipient1_ucRecipientTable_hfState').parent().css('display','none');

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
