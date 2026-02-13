<%@ control language="C#" autoeventwireup="true" inherits="Document_DocumentTextStream, App_Web_documenttextstream.ascx.49b3123a" %>

<%@ Register Src="~/RadControls/Editor/RadEditor.ascx" TagName="RadEditor" TagPrefix="xmpie" %>

<%-- Not in Table to Fix Telerik Align Bug 21912 --%>
<div style="padding-left: 10px; width:500px; padding-top:5px;">
    <div class="EditorTitleRow">
		<div class="EditorTitleCol1">
			<asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Document Name:"></asp:Label>
            <span class='RedFont'>*</span>
		</div>
		<div class="EditorTitleCol2">
			 <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext EditorDocName" Width="300px" ></asp:TextBox>
            <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Please specify a valid Document Name."
                ID="NameRequiredFieldValidator" Display="None" runat="server">
            </asp:RequiredFieldValidator>
            <asp:CustomValidator ID="NameCustomValidator" runat="server" ErrorMessage="Document Name is too long. Please specify a Document Name with up to 255 characters."
                ClientValidationFunction="ValidateDocumentName" ControlToValidate="NameTextBox"
                Display="None" OnServerValidate="DocumentNameCustomValidator_ServerValidate"></asp:CustomValidator>
		</div>
	</div>
	<div class="EditorTitleRow">
		<div class="EditorTitleCol1">
			<asp:Label ID="ContentTypeTitleLabel" runat="server" CssClass="form-prompt" Text="Content Type:"></asp:Label>
		</div>
		<div class="EditorTitleCol2">
			<asp:DropDownList ID="ContentTypeDropDownList" runat="server" CssClass="formtext" 
                OnSelectedIndexChanged="ContentTypeDropDownList_SelectedIndexChanged" AutoPostBack="true">
            </asp:DropDownList>
            <asp:Label ID="ContentTypeLabel" runat="server" CssClass="formtext" Visible="false"></asp:Label>
		</div>
	</div>
	<div class="EditorTitleRow">
		<div class="EditorTitleCol1">
			<asp:Label ID="DocumentContentsLabel" runat="server" CssClass="form-prompt" Text="Document Contents:"></asp:Label>
            <span class='RedFont'>*</span>
		</div>
		<div class="EditorTitleCol2">

		</div>
	</div>

</div>

<input type="hidden" id="hfContentType" runat="server" value="" />
<input type="hidden" id="hfPreviewEmailDocumentURL" runat="server" value="" />

<div class="contRadEditor">
    <xmpie:RadEditor ID="ucRadEditor" runat="server" />
    <asp:CustomValidator ID="EmptyDocumentContentCustomValidator" runat="server" ErrorMessage="Document Contents must be entered."
        ClientValidationFunction="ValidateDocumentContentIsNotEmpty" Display="None" 
        OnServerValidate="EmptyDocumentContentCustomValidator_ServerValidate">
    </asp:CustomValidator>
    <asp:CustomValidator ID="HtmlIsNotValidCustomValidator" runat="server" ErrorMessage="The Document could not be saved. Some of the HTML tags may be corrupt."
        ClientValidationFunction="ValidateDocumentContentIsNotValid" Display="None" 
        OnServerValidate="HtmlIsNotValidCustomValidator_ServerValidate">
    </asp:CustomValidator>
</div>

<script type="text/javascript" language="javascript">

var UrlResourceFormat = '<%=UrlResourceFormat%>';

$(document).ready(function()
{
    $(".PreviewButton").click(function()
    {
        //if there are no ports for this campaign, do not open preview page
        if (!IsCampaignHasPorts($("#hfCampaignID").val(), "0"))
        {
            alert("Preview is only available for Port as a recipient source.\nThis Campaign has no available Ports.\n\nDefine / resume a Port in Campaign menu > Ports.");
            return false;
        }

        OnClickPreviewButton();
        return false;
    });
});

function OpenPreviewPage()
{
    var url = $.$("hfPreviewEmailDocumentURL").val();
    url += "&DocumentName=" + encodeURIComponent($.$("NameTextBox").val()) + 
           "&IsHTMLDocument=" + (($.$("hfContentType").val().toLowerCase() == "html") ? "1" : "0");

    WindowPopup(url, "PreviewEmailDocument" + (Math.round(Math.random() * 312312)), "800px", "600px");
}

function OnClickPreviewButton()
{
    OnlineEmailEditor_SaveDocumentContentInSession();
    OpenPreviewPage();
}

function OnlineEmailEditor_SaveDocumentContentInSession()
{
    var isHtmlDocument = ($.$("hfContentType").val().toString().toLowerCase() == "html");
    var documentContent = (isHtmlDocument ? RadEditor_GetHtmlContent() : RadEditor_GetTextContent());

    //if it is a new document, save the document content in session 
    var url = "/XMPieDashboard/Handlers/AjaxHandler.ashx";
    var postData = {'Method': 'SaveOnlineEditorDocumentContentInSession',  
                    'DocumentContent': documentContent,
                    'IsHtmlDocument': (isHtmlDocument ? "1" : "0")};
    GetSynchJSON(url, postData);
}

function ValidateDocumentName(source, arguments)
{
    var documentNameTextBox = document.getElementById('<%= NameTextBox.ClientID %>');
    
    if (documentNameTextBox.value.length > 255)
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateDocumentContentIsNotEmpty(source, arguments)
{
    var isHtmlDocument = ($.$("hfContentType").val().toString().toLowerCase() == "html");
    var documentContent = (isHtmlDocument ? RadEditor_GetHtmlContent() : RadEditor_GetTextContent());
    arguments.IsValid = (documentContent != "");
}

function ValidateDocumentContentIsNotValid(source, arguments)
{
    var isHtmlDocument = ($.$("hfContentType").val().toString().toLowerCase() == "html");
    var documentContent = (isHtmlDocument ? RadEditor_GetHtmlContent() : RadEditor_GetTextContent());

    if (documentContent.indexOf("&lt;html") == 0)
    {
        arguments.IsValid = false;
        return;
    }

    arguments.IsValid = true;
}
</script>