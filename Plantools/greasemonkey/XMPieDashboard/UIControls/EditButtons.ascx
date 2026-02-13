<%@ control language="C#" autoeventwireup="true" inherits="UIControls_EditButtons, App_Web_editbuttons.ascx.ccb98de5" %>
<asp:Panel ID="EditButtonsPanel" runat="server" CssClass="ButtonsDiv">
    <asp:HiddenField ID="RadWindowHiddenField" runat="server" />
    <asp:HiddenField ID="FinishLoadPrintProductionHiddenField" runat="server" Value="0" />
    <input type="hidden" runat="server" id="hfDisableSubmitButton" value="0" />
    <table border="0" cellspacing="0" cellpadding="2">
        <tr> 
            <td style="height: 16px" id="CancelTD" runat="server">
                <asp:Button ID="CancelButton" runat="server" Text="Cancel" CssClass="Button" 
                            height="21px" CausesValidation="false"
                            meta:resourcekey="CancelButtonResource" 
                            OnClick="CancelButton_Click" TabIndex="1" />
            </td>
            <td style="height: 16px" id="SaveTD" runat="server">
                <asp:Button ID="SaveButton" runat="server" Text="Save" CssClass="Button SubmitButton" 
                            height="21px" 
                            meta:resourcekey="SaveButtonResource" 
                            OnClick="SaveButton_Click" />
            </td>                   
            <td style="height: 16px" id="TestTD" runat="server" visible="false">
                <asp:Button ID="TestButton" runat="server" Text="Test" CssClass="Button TestButton" 
                            height="21px" 
                            onmouseover="changeButton(this, 'ButtonOver')" 
                            onmouseout="changeButton(this, 'Button')" 
                            meta:resourcekey="TestButtonResource" 
                            OnClick="TestButton_Click" TabIndex="2" />
            </td>
            <td style="height: 16px" id="RefreshQueuesTD" runat="server" visible="false">
                <asp:Button ID="RefreshQueuesButton" runat="server" Text="Refresh Queues" CssClass="ButtonLarge" 
                            height="21px" 
                            onmouseover="changeButton(this, 'ButtonLargeOver')" 
                            onmouseout="changeButton(this, 'ButtonLarge')" 
                            meta:resourcekey="RefreshQueuesButtonResource" 
                            OnClick="RefreshQueuesButton_Click" TabIndex="3" />
            </td>            
            <asp:PlaceHolder runat="server" ID="PlaceHolderExtraButtons" ></asp:PlaceHolder>
        </tr>
    </table>  	           
</asp:Panel>

<script language="javascript" type="text/javascript">     
$(document).ready(function()
{
    var $submitButton = $("#<%= SaveButton.ClientID %>");
    $submitButton.mouseover(function()
    {   
        $submitButton.removeClass("<%= SaveButtonCssClass %>");
        $submitButton.addClass("<%= SaveButtonCssClass %>Over");
    });
        
    $submitButton.mouseout(function()
    { 
        $submitButton.removeClass("<%= SaveButtonCssClass %>Over");
        $submitButton.addClass("<%= SaveButtonCssClass %>");
    });

    var $cancelButton = $("#<%= CancelButton.ClientID %>");
    $cancelButton.mouseover(function()
    {   
        $cancelButton.removeClass("<%= CancelButtonCssClass %>");
        $cancelButton.addClass("<%= CancelButtonCssClass %>Over");
    });
        
    $cancelButton.mouseout(function()
    { 
        $cancelButton.removeClass("<%= CancelButtonCssClass %>Over");
        $cancelButton.addClass("<%= CancelButtonCssClass %>");
    });
    
    if ($("#<%= hfDisableSubmitButton.ClientID %>").val() == "0")
        EnableButton("SubmitButton");
    else
        DisableButton("SubmitButton");
});

//Close RadWindow and send parameters to parent window    
function CloseWindowAndSendParameters()
{
    var radWindowHiddenField = document.getElementById('<%= RadWindowHiddenField.ClientID %>');
    GetRadWindow().close(radWindowHiddenField.value);
}
    
function DelaySaveButton()
{
    var finishLoadPrintProductionHiddenField = document.getElementById('<%= FinishLoadPrintProductionHiddenField.ClientID %>');
    
    while (1)
    {
        if (finishLoadPrintProductionHiddenField.value == "0")
            setTimeout ( "if (finishLoadPrintProductionHiddenField.value == '1') return true;", 5000);
        else
            return true;
    }
}

function FinishLoadPrintProduction()
{
    document.getElementById('<%= FinishLoadPrintProductionHiddenField.ClientID %>').value = "1";
}

//Close jQuery Dialog and send parameters to parent window     
function EmailMarketing_CloseWindowAfterCreatingNewDocument()
{
    var documentID = $.$("hfDocumentID").val();
    var documentName = $.$("hfDocumentName").val();
    var $ddlDocument = null;

    if (window.parent.$("#divNewDocumentMenu1").is(":visible"))
    {
        $ddlDocument = window.parent.$(".EmailMarketing_Document1DropDownList");
    }
    else if (window.parent.$("#divNewDocumentMenu2").is(":visible"))
    {
        $ddlDocument = window.parent.$(".EmailMarketing_Document2DropDownList");
    }

    $ddlDocument.append("<option value='" + documentID + "'>" + documentName + "</option>");
    $ddlDocument.val(documentID);

    var addedNewDocuments = window.parent.$(".hfAddedNewDocuments").val();
    if (addedNewDocuments != "")
        window.parent.$(".hfAddedNewDocuments").val(addedNewDocuments + "," + documentID);
    else
        window.parent.$(".hfAddedNewDocuments").val(documentID);

    EmailMarketing_CloseDocumentDialog();
}   
                                           
</script> 