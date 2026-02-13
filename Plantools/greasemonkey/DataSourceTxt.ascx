<%@ control language="C#" autoeventwireup="true" inherits="DataSource_DataSourceTxt, App_Web_datasourcetxt.ascx.82cb3b16" %>
<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>

<asp:Panel ID="EditPanel" runat="server">
    <table border="0" cellspacing="4" cellpadding="0" style="padding-left:10px;">
        <tr id="NameTR" runat="server">
            <td style="width:150px;">
                <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Data Source Name:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext"></asp:TextBox>
                <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Data Source Name must be entered."
                    ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td>
        </tr>
        <tr id="FileTR" runat="server">
            <td style="width:150px;">
                <asp:Label ID="FileLabel" runat="server" CssClass="form-prompt" 
                    Text="Separated Values<br />Text file:" >
                </asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>
                 <telerik:RadUpload ID="RadUpload1" runat="server" Width="600px" InputSize="60"
                                    ControlObjectsVisibility="None"
                                    EnableFileInputSkinning="false" 
                                    OnClientFileSelected="OnSelectTXT"
                                    AllowedFileExtensions=".csv,.txt,.zip"/>
                <asp:CustomValidator ID="CustomValidator1" runat="server" display="None" EnableClientScript="False"/>
                <asp:customvalidator runat="server" id="UploadCustomValidator" display="None" 
                                     clientvalidationfunction="ValidateRadUpload1" 
                                     OnServerValidate="UploadCustomValidator_ServerValidate" 
                                     ErrorMessage="You must select files of type Seperated Values Text (*.csv, *.txt) or *.zip.">
                </asp:customvalidator>
           </td>
        </tr>
        <tr id="FileProgressTR" runat="server">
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
        <tr id="DelimiterTR" runat="server">
            <td style="width:150px;">
                <asp:Label ID="Label1" runat="server" CssClass="form-prompt" Text="Delimiter:"></asp:Label>
                <span class='RedFont'>*</span>
            </td>
            <td>                
                <asp:RadioButton runat="server" id="CommaDelimiterRadioButton" Text="Comma" GroupName="DelimiterType"/>
                <asp:RadioButton runat="server" id="SemicolonDelimiterRadioButton" Text="Semicolon" GroupName="DelimiterType"/>
                <asp:RadioButton runat="server" id="TabDelimiterRadioButton" Text="Tab" GroupName="DelimiterType"/>
                <asp:RadioButton runat="server" id="SpaceDelimiterRadioButton" Text="Space" GroupName="DelimiterType"/>
                <asp:RadioButton runat="server" id="OtherDelimiterRadioButton" Text="Other:" GroupName="DelimiterType"/>
                <asp:TextBox ID="Delimiter" runat="server" CssClass="formtext" width="20" Enabled="false" MaxLength="1"></asp:TextBox>&nbsp;
                <asp:RequiredFieldValidator ControlToValidate="Delimiter" ErrorMessage="Delimiter must be entered."
                    ID="DelimiterValidator" Enabled="false" Display="None" runat="server" SetFocusOnError="true">
                </asp:RequiredFieldValidator>
            </td> 
        </tr>
    </table>
</asp:Panel>

<asp:Panel ID="ViewPanel" runat="server">
    <table width="100%" border="0" cellspacing="4" cellpadding="0">
        <tr>
            <td class="formdivider" colspan="2">&nbsp;</td>
        </tr>    
        <tr>
            <td style="width:150px;">
                <asp:Label ID="FileNameTitleLabel" runat="server" CssClass="form-prompt" Text="Database:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="FileNameLabel" runat="server" CssClass="formtext"></asp:Label>
             </td>
        </tr>
        <tr>
            <td style="width:150px;">
                <asp:Label ID="DelimiterTitleLabel" runat="server" CssClass="form-prompt" Text="Delimiter:"></asp:Label>
            </td>
            <td>
                <asp:Label ID="DelimiterLabel" runat="server" CssClass="formtext"></asp:Label>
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

    var dataSourceName = "";
    var $nameTextBox = $("#<%= NameTextBox.ClientID %>");
    if ($nameTextBox)
        dataSourceName = $nameTextBox.val();
        
    var validationResult = ValidateDataSourceRadUpload(radUpload, 
        $("#hfDataSourceID").val(),
        dataSourceName, 
        "Separated Values Text", 
        $("#hfCampaignID").val(), 
        "You must select files of type Seperated Values Text (*.csv, *.txt) or *.zip.");
       
    arguments.IsValid = validationResult.result;
    source['errormessage'] = validationResult.message;
}

function ChangeDelimiterFieldEnablement(inDelimiterRadio, inDelimiterField, inValidator)
{                      
    var delimiterRadioButton = document.getElementById(inDelimiterRadio);      
    var disabled = !delimiterRadioButton.checked;           

    var delimiterField = document.getElementById(inDelimiterField);  
    delimiterField.disabled = disabled;        
    ValidatorEnable(document.getElementById(inValidator), !disabled);
}
</script>       