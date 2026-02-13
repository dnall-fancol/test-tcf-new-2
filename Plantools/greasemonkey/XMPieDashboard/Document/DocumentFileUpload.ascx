<%@ control language="C#" autoeventwireup="true" inherits="Document_DocumentFileUpload, App_Web_documentfileupload.ascx.49b3123a" %>
<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>

<asp:HiddenField ID="IsPrintOnlyOrUProduceLEHiddenField" runat="server" Value="0"/>
<asp:HiddenField ID="IsUProduceEMediaHiddenField" runat="server" Value="0"/>
<asp:Panel ID="EditPanel" runat="server">
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px;">
        <tr>
            <td>
                <asp:Label ID="FileUploadLabel" runat="server" Text="File to Upload:" CssClass="form-prompt"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                 <telerik:RadUpload ID="RadUpload1" runat="server" Width="600px" InputSize="60"
                                    ControlObjectsVisibility="None"
                                    EnableFileInputSkinning="false" 
                                    FocusOnLoad="true"
                                    OnClientFileSelected="OnSelectDocFile"
                                    AllowedFileExtensions=".dpkg,.indd,.html,.htm,.txt,.sms,.xlim,.psd,.zip"/>
                <asp:CustomValidator ID="CustomValidator1" runat="server" display="None" EnableClientScript="False"/>
                <asp:customvalidator runat="server" id="UploadCustomValidator" display="None" 
                                     clientvalidationfunction="ValidateRadUpload1" 
                                     OnServerValidate="UploadCustomValidator_ServerValidate" 
                                     ErrorMessage="The file type selected in File to Upload is not supported. You may upload a document
                                     package (*.dpkg, *.zip) or a layout file (*.indd, *.htm, *.html, *.txt, *.xlim, *.psd)">
                </asp:customvalidator>
           </td>
        </tr>
        <tr>
            <td style="width:160px;">&nbsp;</td>
            <td>
                <asp:Label ID="DocumentTypeLabel" runat="server" CssClass="smallformtext" Text="You may upload a document package (*.dpkg, *.zip) or a layout file (*.indd, *.htm, *.html, *.txt, *.xlim, *.psd)."></asp:Label><br/>
                <asp:Label ID="LayoutCompatabilityLabel" runat="server" CssClass="smallformtext" Text="<b>Note: </b>If you choose a layout file, it will not be tested for compatibility against the plan file."></asp:Label>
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
            <td style="width:150px">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Document Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="300px"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Please specify a valid Document Name."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
                <asp:CustomValidator ID="NameCustomValidator" runat="server" ErrorMessage="Document Name is too long. Please specify a Document Name with up to 255 characters." ClientValidationFunction="ValidateDocumentName" ControlToValidate="NameTextBox" Display="None" OnServerValidate="DocumentNameCustomValidator_ServerValidate" SetFocusOnError="True"></asp:CustomValidator>
            </td>
        </tr>
    </table>
            
</asp:Panel>
<script language="javascript" type="text/javascript">
function ClearUploadFile()
{
    $find('<%= RadUpload1.ClientID %>').clearFileInputAt(0);
}
function ValidateRadUpload1(source, arguments)
{
    var radUpload = $find('<%= RadUpload1.ClientID %>');   
    var fileInputs = radUpload.getFileInputs(); 
      
    if (fileInputs[0].value.length == 0) 
    {
        arguments.IsValid = false;
        source['errormessage'] = "Please specify a file to upload";
    }
    else
    {
       arguments.IsValid = radUpload.validateExtensions();
       if (document.getElementById('<%= IsPrintOnlyOrUProduceLEHiddenField.ClientID %>').value == "1")
          source['errormessage'] = "The file type selected in File to Upload is not supported. You may upload a document package (*.dpkg) or a layout file (*.indd, *.xlim, *.psd)";
      else if (document.getElementById('<%= IsUProduceEMediaHiddenField.ClientID %>').value == "1")
          source['errormessage'] = "The file type selected in File to Upload is not supported. You may upload a documentpackage (*.dpkg, *.zip) or a layout file (*.html, *.htm, *.txt, *.sms, *.xlim, *.psd)";
      else
          source['errormessage'] = "The file type selected in File to Upload is not supported. You may upload a document package (*.dpkg, *.zip) or a layout file (*.indd, *.htm, *.html, *.txt, *.xlim, *.psd)";
        
      var isEmailDocument = "<%= IsEmailDocument %>";
      if (isEmailDocument.toLowerCase() == "true")
          source['errormessage'] = "The file type selected in File to Upload is not supported. You may upload a zip file or a layout file (*.html, *.htm, *.txt)";
    }
    
    //Check if another Document with the same name alreay exists in DB.
    var documentName = '';
    var nameTextBox = document.getElementById('<%= NameTextBox.ClientID %>');
    if (nameTextBox)
        documentName = nameTextBox.value;
    
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    
    var postData = {'Method': 'IsDocumentNameExist', 
                    'CampaignID': $("#hfCampaignID").val(), 
                    'DocumentID': $("#hfDocumentID").val(),
                    'DocumentName': documentName};
                    
    var jsonResult = GetSynchJSON(url, postData);
     
    if (jsonResult.result.toLowerCase() == 'true')
    {
        arguments.IsValid = false;
        source['errormessage'] = "Another Document with the same name already exists.";
    }
}

function ValidateDocumentName(source, arguments)
{
    var documentNameTextBox = document.getElementById('<%= NameTextBox.ClientID %>');
    
    if (documentNameTextBox.value.length > 255)
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

</script>              