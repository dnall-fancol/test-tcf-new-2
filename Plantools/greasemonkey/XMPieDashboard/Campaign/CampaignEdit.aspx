<%@ page language="C#" autoeventwireup="true" inherits="Campaign_CampaignEdit, App_Web_campaignedit.aspx.c1567390" masterpagefile="~/DashboardMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardMaster.master" %>

<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="CampaignTopBlueDiv" runat="server" TitleText="Edit Campaign" />
    <uc1:EditButtons ID="EditButtons1" runat="server" />
    <div id="GridDiv" class="defaultGridDiv" >
    <xmpie:StatusBar ID="StatusBar1" runat="server" /> 
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
    <asp:DetailsView ID="CampaignDetailsView" runat="server" AutoGenerateRows="False" 
                     DataSourceID="CampaignObjectDataSource" DataKeyNames="CampaignID"
                     CellSpacing="4" >
        <Fields>
            <asp:TemplateField HeaderText="Name:&lt;font color=&quot;red&quot;&gt;*&lt;/font&gt;" HeaderStyle-Width="120">
                <EditItemTemplate>
                    <asp:TextBox ID="Name" runat="server" Text='<%# Bind("Name") %>' Width="250" MaxLength="50" CssClass="formtext txtCampaignName"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="Name" ErrorMessage="Campaign Name must be entered."
                        ID="RequiredFieldValidator1" Display="None" runat="server" SetFocusOnError="true">
                    </asp:RequiredFieldValidator>
                </EditItemTemplate>
                <InsertItemTemplate>
                    <asp:TextBox ID="Name" runat="server" Text='<%# Bind("Name") %>' Width="250" MaxLength="50"></asp:TextBox>
                    <asp:RequiredFieldValidator ControlToValidate="Name" ErrorMessage="Campaign Name must be entered." CssClass="formtext"
                        ID="RequiredFieldValidator1" Display="None" runat="server" SetFocusOnError="true">
                    </asp:RequiredFieldValidator>
                </InsertItemTemplate>
                <ItemTemplate>
                    <asp:Label ID="Name" runat="server" Text='<%# Bind("Name") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:BoundField DataField="CreatedByName" HeaderText="Created By:" InsertVisible="False" ReadOnly="True"/>
            <asp:BoundField DataField="CreatedDate" HtmlEncode="False" HeaderText="Created:" InsertVisible="False" ReadOnly="True"/>
            <asp:BoundField DataField="ModifiedByName" HeaderText="Modified By:" InsertVisible="False" ReadOnly="True"/>
            <asp:BoundField DataField="ModifiedDate" HeaderText="Modified:" HtmlEncode="False" InsertVisible="False" ReadOnly="True"/>
            <asp:TemplateField HeaderText="Comments:" HeaderStyle-VerticalAlign="Top">
                <EditItemTemplate>
                    <asp:TextBox ID="Comments" runat="server" TextMode="multiLine" rows="4" Width="250" Text='<%# Bind("Description") %>'></asp:TextBox>
                </EditItemTemplate>
                <InsertItemTemplate>
                    <asp:TextBox ID="Comments" runat="server" TextMode="multiLine" rows="4" Width="250" Text='<%# Bind("Description") %>'></asp:TextBox>
                </InsertItemTemplate>
                <ItemTemplate>
                    <asp:Label ID="Comments" runat="server" Text='<%# Bind("Description") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
        </Fields>
    </asp:DetailsView>
    <div id="pnlEmailSettings" runat="server" class="ProductionSectionTitle" style="margin-top:10px; padding-left:5px;">
        <div class="form-prompt">
            <span>Email - Placeholders Settings</span>
            <span style="padding-left:20px;">Unsubscribe Web address</span>
            <span class="OptOutADORLabel" style="padding-left:30px;">(Set to ADOR XMPie.Email.Commercial.UnsubscribeURL)</span>
        </div>
        <div id="UnsubscribeRadioButtonsDiv" style="padding-top:5px; padding-left:30px;">
            <div style="margin-top:5px;">
                <asp:RadioButton ID="rbAccountUnsubcribe" runat="server" Text="Use Account’s settings" CssClass="formtext" GroupName="rbUnsubcribe" />
            </div>
            <div style="margin-top:5px;">
                <asp:RadioButton ID="rbGenericUnsubscribe" runat="server" Text="Use the generic Unsubscribe page" GroupName="rbUnsubcribe" />
            </div>
            <div style="margin-top:5px;">
                <asp:RadioButton ID="rbCustomUnsubscribe" runat="server" Text="Custom" CssClass="formtext" GroupName="rbUnsubcribe" />
                <asp:TextBox ID="txtCustomUnsubscribe" CssClass="formtext" runat="server" style="margin-left:20px; vertical-align:middle;" Width="500px"></asp:TextBox>
                <asp:CustomValidator ID="UnsubscribeCustomValidator" runat="server" Display="None"
                    ErrorMessage="Please specify a valid Web Address in the Custom field for the Unsubscribe Web Address option in the Email Settings section." ValidateEmptyText="true"
                    ControlToValidate="txtCustomUnsubscribe" ClientValidationFunction="ValidateUnsubscribe"
                    OnServerValidate="txtCustomUnsubscribe_ServerValidate">
                </asp:CustomValidator>
            </div>
            <div style="margin-top:5px;">
                <asp:RadioButton ID="rbDefaultUnsubscribe" runat="server" Text="Use defaults of delivery provider’s" CssClass="formtext" GroupName="rbUnsubcribe" />
                <%--<a class="HelpItemLink HelpButton" rel=""></a>--%>
                <div style="margin-left:30px;">
                    <b>Supported Email Service Providers:</b> Exact Target.<br />
                    Note: The following Delivery Providers are not supported - SMTP, ExactTarget Enhanced and XMPie Email Service Enhanced.
                </div>
            </div>
        </div>
    </div>
    </div>
    <asp:ObjectDataSource ID="CampaignObjectDataSource" runat="server" SelectMethod="Get" OnInserted="CampaignObjectDataSource_Inserted"
                          TypeName="XMPieDashboard.Campaign" InsertMethod="Create" UpdateMethod="Update">
        <SelectParameters>
            <asp:QueryStringParameter Name="inCampaignID" QueryStringField="CampaignID" Type="string" />
        </SelectParameters>
        <InsertParameters>
            <asp:QueryStringParameter Name="inAccountID" QueryStringField="AccountID" Type="string" />
        </InsertParameters>
     </asp:ObjectDataSource>
 
<script type="text/javascript" language="javascript">
$(document).ready(function()
{
    var $txtCustomUnsubscribe = $("#<%= txtCustomUnsubscribe.ClientID %>");
    $("#<%= rbAccountUnsubcribe.ClientID %>").click(function()
    {
        $txtCustomUnsubscribe.attr("disabled", "disabled");
    });
    
    $("#<%= rbCustomUnsubscribe.ClientID %>").click(function()
    {
        $txtCustomUnsubscribe.removeAttr("disabled");
    });
    
    $("#<%= rbDefaultUnsubscribe.ClientID %>").click(function()
    {
        $txtCustomUnsubscribe.attr("disabled", "disabled");
    });
});

function ValidateUnsubscribe(source, arguments)
{
    if (!$("#<%= rbCustomUnsubscribe.ClientID %>").is(':checked'))
        return;
        
    if ($.trim($("#<%= txtCustomUnsubscribe.ClientID %>").val()) == "")
        arguments.IsValid = false;
}
</script>
</asp:content>

