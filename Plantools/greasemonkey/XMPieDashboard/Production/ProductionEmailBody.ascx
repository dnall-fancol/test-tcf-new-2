<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionEmailBody, App_Web_productionemailbody.ascx.cbb1f105" %>

<div class="ProductionSectionPadding">
   <asp:HiddenField ID="SectionOpen" runat="server" Value="1"/>
   <div id="MessageBodyTitlePanel" runat="server" class="ProductionSectionTitle">
	    <img id="MessageBodyImage" src="/XMPieDashboard/images/minus.gif" alt="" runat="server" style="vertical-align:middle"/>
	    <asp:Label ID="MessageBodyLabel" runat="server" Text="Message Body" CssClass="SectionTitle"></asp:Label>
   </div>
   <div id="MessageBodyPanel" runat="server" class="ProductionSectionPadding">
    <div id="MessageBodyPanel1" runat="server" class="ProductionSection">
        <table border="0" cellspacing="4" cellpadding="0">
            <tr style="width:200px">
                <td colspan="2">
                    <asp:Label ID="MainDocumentTitleLabel" runat="server" CssClass="form-prompt" Text="Main Document"></asp:Label>
                </td>
            </tr>
            <tr style="width:200px; padding-left:20px;">
                <td>
                    <asp:Label ID="Document1Label" runat="server" CssClass="formtext" Text='Document: <font color="red">*</font>' Width="100"></asp:Label>
                </td>
                <td>
                    <div class="floatLeft">
                        <select id="ddlDocument1" class="formtext floatLeft">
						    <option value="0">Select a Document...</option>
						    <%  foreach (System.Data.DataRowView rowView in ViewBag.WebDocuments) { 
                                    string documentID = rowView.Row["documentID"].ToString();
                                    string documentName = rowView.Row["documentName"].ToString();
                                    bool isSelected = (documentID == ViewBag.SelectedDocumentID1);
                            %>
							    <option value="<%= documentID %>" <%=isSelected ? "selected=\"selected\"" :"" %>><%= documentName%></option>
						    <%} %>
					    </select>

                        <asp:CustomValidator ID="MainDocumentExistCustomerValidator" runat="server" 
                          ErrorMessage="Please select a Main Document." 
                          ClientValidationFunction="ValidateMainDocumentExist"
                          OnServerValidate="MainDocumentExistCustomerValidator_ServerValidate" Display="None">
                        </asp:CustomValidator> 
                        
                        <!-- Preview Document 1 -->
                        <div class="floatLeft" style="padding-left:15px;">
                            <% bool isPreviewDisabled = !ViewBag.PreviewDocumentLink1Enabled; %>
                            <a id="aPreviewLink1" class="hyperlinkformtext EmailMarketingDocumentLink <%=isPreviewDisabled ? "DisabledState" :"" %>" <%=isPreviewDisabled ? "disabled=\"disabled\"" :"" %>>Preview</a>
                        </div>  

                        <!-- Edit Document 1 --> 
                        <div class="divEditDocument floatLeft">
                            <% bool isEditDisabled = !ViewBag.EditDocumentLink1Enabled; %>
                            <a id="aEditDocumentLink1" class="hyperlinkformtext EmailMarketingDocumentLink <%=isEditDisabled ? "DisabledState" :"" %>" <%=isEditDisabled ? "disabled=\"disabled\"" :"" %>>Edit</a>
                        </div>

                        <!-- New Document 1 --> 
                        <div id="divNewDocument1" class="divNewDocument floatLeft">
                            <a id="aNewDocumentLink1" class="hyperlinkformtext EmailMarketingDocumentLink">
                                New <img alt="New Document" src="/XMPieDashboard/Images/SortDesc.gif" width="13" height="8" />
                            </a>
                            <div id="divNewDocumentMenu1" class="divNewDocumentMenu">
                                <ul class="ulDocumentMenu">
                                    <li class="liDocumentMenu"><a class="aDocumentUploadFile" href="#">Upload File</a></li>
                                    <li class="liDocumentMenu"><a class="aDocumentOnlineEditor" href="#">Online Email Editor</a></li>
                                    <li class="liDocumentMenu"><a class="aDocumentURL" href="#">URL</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </td> 
            </tr> 
            <tr id="ContentTypeTR1" style="width:200px;padding-left:20px;">
                <td>
                    <span id="lblContentTypeTitle1" class="formtext">Content Type:</span>
                </td>
                <td>
                    <span id="lblContentType1" class="formtext"><%= ViewBag.Document2ContentType %></span>
                </td>
            </tr> 
            <tr id="StorageTypeTR1" style="width:200px;padding-left:20px; padding-top:10px;">
                <td>
                    <span id="lblStorageTypeTitle1" class="formtext">Document Storage:</span>
                </td>
                <td>
                    <span id="lblStorageType1" class="formtext"><%= ViewBag.Document1StorageType %></span>
                </td>
            </tr>          
        </table>
    </div>
    <div id="MessageBodyPanel2" runat="server" class="ProductionSection">
        <table border="0" cellspacing="4" cellpadding="0">
            <tr style="width:200px">
                <td colspan="2">
                    <asp:CheckBox ID="MultiPartCheckBox" runat="server" Checked="false"/>
                    <asp:Label ID="MultiPartLabel" runat="server" Text="Send Multi-Part Message" CssClass="form-prompt"></asp:Label>
                </td>
            </tr>
            <tr style="width:200px;">
                <td style="padding-left:20px;">
                    <asp:Label ID="Document2Label" runat="server" CssClass="formtext" Text="Alternate Document:" Width="100px"></asp:Label>
                </td>
                <td style="padding-left:20px;">
                    <div class="floatLeft" style="padding-left:20px;">
                        <select id="ddlDocument2" class="formtext floatLeft">
						    <option value="0">Select a Document...</option>
						    <%  foreach (System.Data.DataRowView rowView in ViewBag.WebDocuments) { 
                                    string documentID = rowView.Row["documentID"].ToString();
                                    string documentName = rowView.Row["documentName"].ToString();
                                    bool isSelected = (documentID == ViewBag.SelectedDocumentID2);
                            %>
							    <option value="<%= documentID %>" <%=isSelected ? "selected=\"selected\"" :"" %>><%= documentName%></option>
						    <%} %>
					    </select>

                        <!-- Preview Document 2 -->
                        <div class="floatLeft" style="padding-left:15px;">
                            <% bool isPreviewDisabled = !ViewBag.PreviewDocumentLink2Enabled; %>
                            <a id="aPreviewLink2" class="hyperlinkformtext EmailMarketingDocumentLink <%=isPreviewDisabled ? "DisabledState" :"" %>" <%=isPreviewDisabled ? "disabled=\"disabled\"" :"" %>>Preview</a>
                        </div> 
                    
                        <!-- Edit Document 2 --> 
                        <div class="divEditDocument floatLeft">
                            <% bool isEditDisabled = !ViewBag.EditDocumentLink2Enabled; %>
                            <a id="aEditDocumentLink2" class="hyperlinkformtext EmailMarketingDocumentLink <%=isEditDisabled ? "DisabledState" :"" %>" <%=isEditDisabled ? "disabled=\"disabled\"" :"" %>>Edit</a>
                        </div>

                        <!-- New Document 2 --> 
                        <div id="divNewDocument2" class="divNewDocument floatLeft">
                            <a id="aNewDocumentLink2" class="hyperlinkformtext EmailMarketingDocumentLink">
                                New <img alt="New Document" src="/XMPieDashboard/Images/SortDesc.gif" width="13" height="8" />
                            </a>
                            <div id="divNewDocumentMenu2" class="divNewDocumentMenu">
                                <ul class="ulDocumentMenu">
                                    <li class="liDocumentMenu"><a class="aDocumentUploadFile" href="#">Upload File</a></li>
                                    <li class="liDocumentMenu"><a class="aDocumentOnlineEditor" href="#">Online Email Editor</a></li>
                                    <li class="liDocumentMenu"><a class="aDocumentURL" href="#">URL</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <asp:CustomValidator ID="NoEmptyMultiPartDocumentCustomValidator" runat="server" 
                      ErrorMessage="Please select a Multi-Part Document." 
                      ClientValidationFunction="ValidateNoEmptyMultiPartDocument" Display="None" 
                      OnServerValidate="NoEmptyMultiPartDocumentCustomValidator_ServerValidate">
                    </asp:CustomValidator>   
                    <asp:CustomValidator ID="NoTwoSameDocumentCustomValidator" runat="server" 
                      ErrorMessage="The Main Document and Multi-Part Document fields cannot use the same Campaign Document.
                      Please revise your selection." ClientValidationFunction="ValidateNoTwoSameDocuments" Display="None"
                      OnServerValidate="NoTwoSameDocumentCustomValidator_ServerValidate">
                    </asp:CustomValidator>   
                    <asp:CustomValidator ID="NoTwoSameDocumentTypeCustomValidator" runat="server" 
                      ErrorMessage="The Main Document and Multi-Part Document fields must have different Content Types (HTML / Text). Please revise your selection."
                      ClientValidationFunction="ValidateNoTwoSameDocumentTypes" Display="None"
                      OnServerValidate="NoTwoSameDocumentTypeCustomValidator_ServerValidate">
                    </asp:CustomValidator>   
                </td>
            </tr> 
            <tr id="ContentTypeTR2" style="width:200px;">
                <td style="padding-left:20px;">
                    <span id="lblContentTypeTitle2" class="formtext">Content Type:</span>
                </td>
                <td> 
                    <span id="lblContentType2" class="formtext"><%= ViewBag.Document2ContentType %></span>
                </td>
            </tr> 
            <tr id="StorageTypeTR2" style="width:200px;padding-top:10px;">
                <td style="padding-left:20px;">
                    <span id="lblStorageTypeTitle2" class="formtext">Document Storage:</span>
                </td>
                <td>
                    <span id="lblStorageType2" class="formtext"><%= ViewBag.Document2StorageType %></span>
                </td>
            </tr>    
        </table>
    </div>
    </div>
</div>

<input type="hidden" id="hfCampaignID" runat="server" value="<%= CampaignID %>" />
<input type="hidden" id="hfDocument1DropDownValues" class="hfDocument1DropDownValues" runat="server" />
<input type="hidden" id="hfDocument2DropDownValues" class="hfDocument2DropDownValues" runat="server" />
<input type="hidden" id="hfDocument1SelectedValue" class="hfDocument1SelectedValue" runat="server" value="0" />
<input type="hidden" id="hfDocument2SelectedValue" class="hfDocument2SelectedValue" runat="server" value="0" />

<script type="text/javascript" language="javascript" src="../Scripts/UserControlsJS/ProductionEmailBody.min.js?BuildNum=<%= XMPieDashboard.Utils.GetBuildNumber() %>"></script>

<script language="javascript" type="text/javascript">
$(document).ready(function () 
{
    ProductionEmailBody_Controls();
    ProductionEmailBody_InitEvents("<%= DocumentEditDialogURL %>",
        "<%= DocumentUploadFileDialogURL %>",
        "<%= DocumentOnlineEditorDialogURL %>",
        "<%= DocumentURLDialogURL %>", 
        "<%= PreviewEmailDocumentURL %>",
        '<%= Session["UserID"] %>');
});

//ASP.NET VALIDATORS 
function ValidateMainDocumentExist(source, arguments) 
{
    var document1SelectedValue = $("#ddlDocument1").find('option').filter(':selected').val();
    arguments.IsValid = (parseInt(document1SelectedValue) > 0)
}

function ValidateNoEmptyMultiPartDocument(source, arguments)
{
    var document2SelectedValue = $("#ddlDocument2").find('option').filter(':selected').val();
    var isMultiPartChecked = $.$("MultiPartCheckBox").is(':checked');

    if (isMultiPartChecked)
    {
        if (document2SelectedValue == selectDocumentListItem)
            arguments.IsValid = false;
        else
            arguments.IsValid = true;
    }
    else
        arguments.IsValid = true;
}

function ValidateNoTwoSameDocuments(source, arguments)
{
    var document1SelectedValue = $("#ddlDocument1").find('option').filter(':selected').val();
    var document2SelectedValue = $("#ddlDocument2").find('option').filter(':selected').val();
    var isMultiPartChecked = $.$("MultiPartCheckBox").is(':checked');

    if (document2SelectedValue != selectDocumentListItem && isMultiPartChecked)
    {
        if (document1SelectedValue == document2SelectedValue)
            arguments.IsValid = false;
        else
            arguments.IsValid = true;
    }
}

function ValidateNoTwoSameDocumentTypes(source, arguments)
{
    var document1SelectedValue = $("#ddlDocument1").find('option').filter(':selected').val();
    var document2SelectedValue = $("#ddlDocument2").find('option').filter(':selected').val();
    var contentType1 = $("#lblContentType1").html();
    var contentType2 = $("#lblContentType2").html(); 
    var isMultiPartChecked = $.$("MultiPartCheckBox").is(':checked');
            
    if (document2SelectedValue != selectDocumentListItem && isMultiPartChecked)
    {
        if (contentType1 == contentType2)
            arguments.IsValid = false;
        else
            arguments.IsValid = true;
    }
}
</script>