<%@ page language="C#" autoeventwireup="true" inherits="Settings_ConfigurationFileUpload, App_Web_configurationfileupload.aspx.f634c32f" masterpagefile="~/DashboardNoHeaderMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="/XMPieDashboard/UIControls/XMPieTitle.ascx" TagName="XMPieTitle" TagPrefix="uc3" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
         
<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="ConfigurationFileTopBlueDiv" runat="server" />
    <uc1:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" >

    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />

 	<table border="0" cellspacing="4" cellpadding="0" style="width:100%;padding-left:10px">
       <tr>
            <td style="width:180px">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Configuration File Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Configuration Name must be entered."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
                <asp:RegularExpressionValidator ID="NameRegularExpressionValidator" runat="server" 
                            ControlToValidate="NameTextBox" SetFocusOnError="true" Display="None"
                            ErrorMessage="Configuration file name cannot contain any of the following characters: '<, >, /, \, |, :, *, ?, &quot; '" 
                            ValidationExpression="[^<>/\\\|:\*\?]*" > 
                </asp:RegularExpressionValidator>
            </td>
        </tr> 	    
        <tr>
            <td style="width:180px">
                <asp:Label ID="ConfigurationFileLabel" runat="server" CssClass="form-prompt" 
                           Text="Configuration File:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                 <telerik:RadUpload ID="RadUpload1" runat="server" Width="600px" InputSize="60" 
                                ControlObjectsVisibility="None"
                                EnableFileInputSkinning="false" 
                                OnClientFileSelected="OnSelectStub"
                                AllowedFileExtensions=".dfe"/>
               <asp:customvalidator runat="server" id="UploadCustomValidator" display="None" 
                                    clientvalidationfunction="ValidateRadUpload1" 
                                    OnServerValidate="UploadCustomValidator_ServerValidate" 
                                    ErrorMessage="The Configuration File must have a '.dfe' extension."/>                                
           </td>
        </tr>
        <tr>
            <td style="width:160px;">&nbsp;</td>
            <td>                                
                <telerik:radprogressmanager id="RadProgressManager1" runat="server" />
                <telerik:radprogressarea id="UploadProgress" onclientprogressupdating="UpdateUploadProgress" runat="server" 
                                      DisplayCancelButton="true" Culture="en-us"
                                      ProgressIndicators="TotalProgressPercent,TotalProgress, TimeElapsed, TimeEstimated, TotalProgressBar, CurrentFileName, RequestSize" />
                 <telerik:radprogressarea runat="server" id="ServerProgress" onclientprogressupdating="UpdateServerProgress">
                    <progresstemplate>
                        <div class="ProgressAreaDiv" style="text-align:center;">
                            <table class="ProgressAreaTable" style="margin:auto">
                                <tr>
                                    <td>
                                        <asp:label id="Processing" runat="server" Text="Processing..."></asp:label>
                                    </td>
                                 </tr> 
                                 <tr>                                   
                                    <td>
                                        <asp:image id="CustomProgress" runat="server" imageurl="~/Images/upload-waiting.gif" />
                                    </td>
                                 </tr> 
                            </table>
                        </div>
                    </progresstemplate>
                </telerik:radprogressarea>
            </td> 
          </tr>
          <tr>
            <td colspan="2">
                <asp:Label ID="ConfigurationFileMessageLabel" runat="server" Text="Select a Digital Front End (DFE) configuration file."></asp:Label>
            </td>
          </tr>
        </table>
        <asp:CustomValidator ID="CustomValidator1" runat="server" Display="None" EnableClientScript="False"/>
        </div>
<script language="javascript" type="text/javascript">
function ValidateRadUpload1(source, arguments)
{
    var radUpload = $find('<%= RadUpload1.ClientID %>');   
    var fileInputs = radUpload.getFileInputs(); 

    if (fileInputs[0].value.length == 0) 
    {
        arguments.IsValid = false;
        source['errormessage'] = "Configuration file must be entered.";
    }
    else
    {
       arguments.IsValid = radUpload.validateExtensions();
       source['errormessage'] = "The Configuration File must have a '.dfe' extension.";
    }
}
</script>           
</asp:content>






