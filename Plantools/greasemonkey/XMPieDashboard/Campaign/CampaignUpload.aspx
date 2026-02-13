<%@ page language="C#" autoeventwireup="true" inherits="Campaign_CampaignUpload, App_Web_campaignupload.aspx.c1567390" masterpagefile="~/DashboardNoHeaderMaster.master" stylesheettheme="Default" enablesessionstate="ReadOnly" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
         
<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">

	<%--------------------------------------- Upload ---------------------------------------%>
    <div id="contUpload" class="defaultGridDiv" >
	    <xmpie:TopBlueDiv ID="CampaignTopBlueDiv" runat="server" />
		<xmpie:EditButtons ID="EditButtons1" runat="server" />
		<xmpie:StatusBar ID="StatusBar1" runat="server" />
		<xmpie:ValidationSum ID="ValidationSum1" runat="server" />
		<table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px; table-layout:fixed;">
			<tr>
				<td style="width:180px;">
					<asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="New Campaign Name:"></asp:Label>
					<span class='RedFont'>*</span>               
				</td>
				<td>
					<asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" MaxLength="50"></asp:TextBox>
					<asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Campaign Name must be entered."
						ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
					</asp:RequiredFieldValidator>
				</td>
			</tr> 	    
			<tr >
				<td>
					<asp:Label ID="CampaignFileLabel" runat="server" CssClass="form-prompt" 
						Text="Package File:" ></asp:Label>
					<span class='RedFont'>*</span>
				</td>
				<td>
					 <telerik:RadUpload ID="RadUpload1" runat="server" Width="600px" InputSize="60" 
										ControlObjectsVisibility="None"
										EnableFileInputSkinning="false"
										OnClientFileSelected="OnSelectCPKG"  
										AllowedFileExtensions=".cpkg"/>
					<asp:CustomValidator ID="CustomValidator1" runat="server" display="None" EnableClientScript="False"/>
					<asp:customvalidator runat="server" id="UploadCustomValidator" display="None" 
										 clientvalidationfunction="ValidateRadUpload1" 
										 OnServerValidate="UploadCustomValidator_ServerValidate" 
										 ErrorMessage="The campaign package must have a '.cpkg' extension."/>
			</td>
			</tr>
			<tr>
				<td>&nbsp;</td>
				<td>
					<span class="smallformtext">You may only choose a Campaign Package file (*.cpkg)</span>
				</td>
			</tr>
			<tr class="<%=(ViewBag.ShowProgress == true ? "Hid" : "")%>">
				<td>&nbsp;</td>
				<td>
						<telerik:radprogressmanager id="RadProgressManager1" runat="server" />
						<telerik:radprogressarea id="UploadProgress" OnClientProgressUpdating="UpdateUploadProgress" runat="server" 
											  DisplayCancelButton="true" Culture="en-us"
											  ProgressIndicators="TotalProgressPercent,TotalProgress, TimeElapsed, TimeEstimated, TotalProgressBar, CurrentFileName, RequestSize" />
						<telerik:radprogressarea runat="server" id="ServerProgress" onclientprogressupdating="UpdateServerProgress">
							<progresstemplate>
								<%--------------------------------------- Processing ---------------------------------------%>

									<div class="uploadCpkgMain">
			
										<div class="progressFrame">

											<div class="progressFrameTop Relative">
												<div id="ProgressBarTxtInfo" class="ProgressBarTxtInfo">
													Processing
												</div>
											</div>
				
											<div class="contCpkgUploadProgress">

												<div class="processingTitle">Processing...</div>
												<asp:image id="CustomProgress" runat="server" imageurl="~/Images/upload-waiting.gif" />
					
												<div class="contProgressBar">
													<div class="ProgressBarFrame Round">
														<div class="ProgressBarFrameInner Round">
															<div style="width:0%;" class="ProgressBarDyn RoundLeft"></div>
														</div>
													</div>
													<div class="ProgressBarNumInfo">
														Processing <span id="ProgressBarNumInfo">0%</span>
													</div>
												</div>
											</div>
				
										</div>

									</div>

								<%--------------------------------------- Processing ---------------------------------------%>
							</progresstemplate>
						</telerik:radprogressarea>
				</td> 
			</tr>
			<tr class="<%=(ViewBag.ShowProgress == true ? "" : "Hid")%>">
				<td>&nbsp;</td>
				<td>
					<div id="contProcessingAfterLoad">
						<%-- Html from <div class="uploadCpkgMain"> --%>
					</div>
				</td> 
			</tr>
			  <tr>
				  <td colspan="2">
						
				  </td>
			  </tr>
			</table>
    </div>
	<%--------------------------------------- Upload ---------------------------------------%>
	<%--------------------------------------- Done ---------------------------------------%>
	<div id="contDone" class="Hid">
		<div class="TopBlueDiv">
			<div class="sectionHead" style="float:left;">
				<span class="paddingLeft_5" name="TitleLabel"></span>
			</div>
		</div>
		<div class="ButtonsDiv">
			<input id="btnClose" type="button" class="Button" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')"  style="height:21px;" 
					value="Close" onclick="OnClose();" />
		</div>

		<div class="uploadCpkgTitle">
			Upload Campaign: <span id="titleDone">Done</span>
		</div>
		<div class="uploadCpkgMainDone">
			<div id="contDoneText">
				You've completed the Upload Campaign wizard. 
				<%if (!string.IsNullOrEmpty(ViewBag.LnkRurl)){ %>
					<div>
						You can create a personalized web site by <a id="lnkRurl" href="" class="lnk">Adapting the Campaign for the Web</a>.
						<a class="HelpButton" target="_blank" href="<%=XMPieDashboard.OnlineHelp.Instance.GetHelpFilePathBySectionID("010")%>"></a>
					</div>
				<%} %>
			</div>
			<div id="contErrorText" class="Hid" style="color:Red;">
			</div>
			<div>
				<br />
				<a id="lnkBackToList" href="" class="lnk">Close Window</a>
			</div>

		</div>

	</div>
	<%--------------------------------------- Done ---------------------------------------%>

<script language="javascript" type="text/javascript">
var CloseUrl = "";
var RurlUrl = "";
var phCampaignID = "phXMPieCampaignID";

function ValidateRadUpload1(source, arguments)
{
    var radUpload = $find('<%= RadUpload1.ClientID %>');   
    var fileInputs = radUpload.getFileInputs();   
    
    if (fileInputs[0].value.length == 0) 
    {
        arguments.IsValid = false;
        source['errormessage'] = "Package file must be entered.";
    }
    else
    {
       arguments.IsValid = radUpload.validateExtensions();
       source['errormessage'] = "The campaign package must have a '.cpkg' extension.";
    }
    
    //Check if another Campaign with the same name alreay exists in DB.
    var campaignName = '';
    var nameTextBox = document.getElementById('<%= NameTextBox.ClientID %>');
    if (nameTextBox)
        campaignName = nameTextBox.value;

    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    
    var postData = {'Method': 'IsCampaignNameExist', 
                    'AccountID': '<%= AccountID %>', 
                    'CampaignName': campaignName};
                        
    var jsonResult = GetSynchJSON(url, postData);
  
    if (jsonResult.result.toLowerCase() == 'true')
    {
        arguments.IsValid = false;
        source['errormessage'] = "Another Campaign with the same name already exists.";
    }
}
function GetCampStatus(RequestId)
{ 
	//Get Status from Server:
	var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': 'GetCreateFromCPKGResult', 
                    'AccountID': '<%= AccountID %>', 
                    'RequestId': RequestId};
	var jsonResult = GetSynchJSON(url, postData);

	//Read Json result:
    var status = jsonResult.m_Status;
    var message = jsonResult.m_Message;
    var campaignID = jsonResult.m_CampaignID;
    var progress = jsonResult.m_Progress;

	//Update Progress
    SetProgressInfo(progress, message);

    //Status= 1 - WAITING; 2 - IN_PROGRESS; 3 - COMPLETED; 4 - FAILED
    if (status == "3") //COMPLETED
		ShowDone(campaignID, message);
    else if (status == "4") //FAILED
    	ShowError(message);
    else  //IN_PROGRESS call again
		setTimeout(function () { GetCampStatus(RequestId); }, 1000);
}
var i=1;
function SetProgressInfo(progress, message) {
	var contProcessingAfterLoad = $("#contProcessingAfterLoad");
	contProcessingAfterLoad.find(".ProgressBarDyn").css("width", progress + "%");
	contProcessingAfterLoad.find("#ProgressBarNumInfo").html(progress + "%");

	if(progress=="100" && (message==null || message==""))
		message = "Done";
	contProcessingAfterLoad.find("#ProgressBarTxtInfo").html(message);
}

function CheckUploadStatus(RequestId) {
	GetCampStatus(RequestId);
}

//Show Done:
function ShowDone(campaignID, msgWarning) {
	$("#contUpload").hide();
    $("#contDone").show();

	CloseUrl = CloseUrl.replace(phCampaignID, campaignID);
	RurlUrl = RurlUrl.replace(phCampaignID, campaignID);
	
	$("#lnkBackToList").attr("href",CloseUrl);
	$("#lnkRurl").attr("href",RurlUrl);

	//Show Warning:
	if(msgWarning!=null && msgWarning!="")
	{
		$("#contErrorText").show().html(msgWarning);
		$("#lnkRurl").closest("div").hide();
	}

}

//Show Error:
function ShowError(message) {
	$("#contUpload").hide();
    $("#contDone").show();

	$("#titleDone").html("Error").css("color","Red");
	$("#contDoneText").hide();
	$("#contErrorText").show().html(message);

	$("#lnkBackToList").click(function(){window.close();});
	$("#btnClose").click(function(){window.close();});
}

function OnClose()
{
	if(CloseUrl!=null && CloseUrl!="")
		window.location.href=CloseUrl;
	else
		window.close();
}

//CloseUrl:
CloseUrl = '<%=(!string.IsNullOrEmpty(ViewBag.CloseUrl) ? ViewBag.CloseUrl : "") %>';
$("#lnkBackToList").attr("href",CloseUrl);

//RurlUrl:
RurlUrl = '<%=(!string.IsNullOrEmpty(ViewBag.LnkRurl) ? ViewBag.LnkRurl : "") %>';

//ShowProgress:
var ShowProgress = '<%=ViewBag.ShowProgress == true ? "1" : "0"%>' == '1';

$(document).ready(function () {
	//RequestId - for checking status:
	var RequestId = '<%=(!string.IsNullOrEmpty(ViewBag.RequestId)) ? ViewBag.RequestId : "" %>';
	if (RequestId != null && RequestId != '') {
		CheckUploadStatus(RequestId);
	}

	//TitleLabel:
	$("*[name=TitleLabel]").html($("*[id$=TitleLabel]").html());

	//ShowProgress - Get Html from telerik - because of telerik (progresstemplate) need to show progress before and after page load
	if(ShowProgress)
	{
		$("#contProcessingAfterLoad").html($(".uploadCpkgMain").html()).addClass("uploadCpkgMain");
	}
});

</script>       
</asp:content>




