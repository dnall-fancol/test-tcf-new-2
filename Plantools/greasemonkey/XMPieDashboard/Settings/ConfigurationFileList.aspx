<%@ page language="C#" autoeventwireup="true" inherits="Settings_ConfigurationFileList, App_Web_configurationfilelist.aspx.f634c32f" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../Settings/SettingsComponents.ascx" TagName="SettingsComponents" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/ListButtons.ascx" TagName="ListButtons" TagPrefix="uc1" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <uc1:SettingsComponents id="SettingsComponentList" runat="server">
    </uc1:SettingsComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="ConfigurationFileTopBlueDiv" runat="server" TitleText="Configuration Files" />
    <uc1:ListButtons ID="ListButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    
    <div id="GridDiv" >
        <asp:GridView ID="ConfigurationFileGridView" runat="server" AutoGenerateColumns="False" 
                      DataKeyNames="SettingID" DataSourceID="ConfigurationFileObjectDataSource" 
                      AllowSorting="true" OnSorted="ConfigurationFileGridView_Sorted" OnDataBound="ConfigurationFileGridView_DataBound">
            <Columns>
                <asp:TemplateField SortExpression="Name" HeaderStyle-CssClass="NameHeader">
                    <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name" meta:resourcekey="Imagebutton1Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name" meta:resourcekey="columnNameHeader">Name</asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
					    <asp:CheckBox id="SelectBox" runat="server" meta:resourcekey="SelectBoxResource1" Width="16px"></asp:CheckBox>
                        <img id="Img1" src="/XmpieDashboard/images/listicons/list-configuration-file.gif" width="24" alt="" runat="server" style="vertical-align:middle"/>
                        <asp:Label ID="NameLabel" runat="server" Text='<%# Server.HtmlEncode(Convert.ToString(Eval("Name"))) %>' meta:resourcekey="Label1Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
                <asp:TemplateField SortExpression="SettingID">
                   <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("SettingID") %>' Width='<%# GetSortWidth("SettingID") %>' ImageUrl='<%# GetSortImage("SettingID") %>' CommandName="sort" CommandArgument="SettingID" meta:resourcekey="Imagebutton2Resource1">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="SettingID" meta:resourcekey="columnIDHeader">ID</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label4" runat="server" Text='<%# Eval("SettingID") %>' meta:resourcekey="Label4Resource1"></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>
            </Columns>
            <EmptyDataTemplate>
                <center><br />No configuration file was defined.<br /><br />
                Click <i>Upload</i> to upload a new configuration file. 
                </center>
            </EmptyDataTemplate>
        </asp:GridView>
     </div>
    <asp:ObjectDataSource ID="ConfigurationFileObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.ConfigurationFile" SortParameterName="SortExpression">
    </asp:ObjectDataSource>
</asp:content>
