<%@ page language="C#" autoeventwireup="true" inherits="Font_FontUpload, App_Web_fontupload.aspx.b122f0a6" masterpagefile="~/DashboardNoHeaderMaster.master" stylesheettheme="Default" enablesessionstate="ReadOnly" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
         
<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <xmpie:TopBlueDiv ID="FontTopBlueDiv" runat="server" />
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
    <table border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td style="width:120px">
                <asp:Label ID="FontFileLabel" runat="server" CssClass="form-prompt" Text="New Font File:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                 <telerik:RadUpload ID="RadUpload1" runat="server" Width="600px" InputSize="60"
                                ControlObjectsVisibility="None"
                                EnableFileInputSkinning="false" 
                                FocusOnLoad="true"
                                AllowedFileExtensions=".zip,.ttf,.otf,.pfm,.pfb"/>
                <asp:CustomValidator ID="CustomValidator1" runat="server" display="None" EnableClientScript="False"/>
                <asp:customvalidator runat="server" id="UploadCustomValidator" display="None" 
                                     clientvalidationfunction="ValidateRadUpload1" 
                                     OnServerValidate="UploadCustomValidator_ServerValidate" 
                                     ErrorMessage="You must choose either a zip file or a font file of type ttf, otf, pfm, or pfb.">
                </asp:customvalidator>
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
            <td colspan="2" style="white-space:normal">
                <asp:Label ID="FontTypeLabel" runat="server" Text="You may choose a zip package (*.zip) or any single font file"></asp:Label><br/>
                <asp:Label ID="FontType1Label" runat="server" Text="(TrueType - *.ttf, OpenType - *.otf or Type 1 - *.pfb, *.pfm)"></asp:Label><br/><br/>
                <asp:Label ID="FontType2Label" runat="server" Text="<b>Note:</b> For Type 1 fonts, you must first upload the *.pfb file."></asp:Label><br/><br/>
                <asp:Label ID="Copyright1Label" runat="server" Text="Restrictions apply to copying font software for use by another user."></asp:Label><br />
                <asp:Label ID="Copyright2Label" runat="server" Text="You are required to comply with applicable copyright laws and the terms of your license agreement."></asp:Label>
            </td>
          </tr>
        </table>
     </div>
<script language="javascript" type="text/javascript">
function ValidateRadUpload1(source, arguments)
{
    var radUpload = $find('<%= RadUpload1.ClientID %>');   
    var fileInputs = radUpload.getFileInputs(); 
    
    if (fileInputs[0].value.length == 0) 
    {
        arguments.IsValid = false;
        source['errormessage'] = "Font file must be entered.";
    }
    else
    {
       arguments.IsValid = radUpload.validateExtensions();
       source['errormessage'] = "You must choose either a zip file or a font file of type ttf, otf, pfm, or pfb.";
    }
}

</script>       
</asp:content>




