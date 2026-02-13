<%@ page language="C#" autoeventwireup="true" inherits="Asset_AssetUpload, App_Web_assetupload.aspx.d0db31c4" masterpagefile="~/DashboardNoHeaderMaster.master" stylesheettheme="Default" enablesessionstate="ReadOnly" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
         
<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="AssetTopBlueDiv" runat="server" />
    <uc1:EditButtons ID="EditButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
    <table border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td style="width:90px">
                <asp:Label ID="AssetFileLabel" runat="server" CssClass="form-prompt" Text="Asset File:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                 <telerik:RadUpload ID="RadUpload1" runat="server" Width="600px" InputSize="60" 
                                    ControlObjectsVisibility="None"
                                    EnableFileInputSkinning="false" 
                                    FocusOnLoad="true" />
                <asp:customvalidator runat="server" id="UploadCustomValidator" display="None" 
                                     clientvalidationfunction="ValidateRadUpload1" 
                                     OnServerValidate="UploadCustomValidator_ServerValidate" 
                                     ErrorMessage="Asset file must be entered."/>
                                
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
                <asp:Label ID="AssetTypeLabel" runat="server" Text="You may choose a zip package (*.zip) or any single asset file (*.jpg, *.gif, *.eps, *.bmp, *.swf, etc.)"></asp:Label>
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
        source['errormessage'] = "Asset file must be entered.";
    }
    else if (fileInputs[0].value.indexOf('.zip') > 0 && '<%= IsNewAsset %>' == 'False')
    {     
        arguments.IsValid = false;
        source['errormessage'] = "The file type selected in Asset File is not supported. You may choose any single asset file (*.jpg, *.gif, *.eps, *.bmp, *.swf, etc.)";
    }
}
</script>           
</asp:content>





