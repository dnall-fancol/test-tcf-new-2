<%@ page language="C#" autoeventwireup="true" inherits="JobCenter_JobOutputList, App_Web_joboutputlist.aspx.8f9e57d2" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/DetailButtons.ascx" TagName="DetailButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/XMPieTitle.ascx" TagName="XMPieTitle" TagPrefix="xmpie" %>

<html xmlns="http://www.w3.org/1999/xhtml" >
<head id="Head1" runat="server">
    <xmpie:XMPieTitle ID="XMPieTitle1" runat="server" />
    <script src="/XMPieDashboard/Handlers/LoadScripts.ashx?Scripts=jQuery/jQuery-Latest.min%2cXMPiEScripts.min&BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->" language="javascript" type="text/javascript"></script>
</head>
<body onload="setDivHeight('GridDiv', true);" style="height:100%;">
    <form id="form1" runat="server" style="height:100%;">
        <xmpie:TopBlueDiv ID="TopBlueDiv1" runat="server" TitleText="Output Download" />
        <xmpie:DetailButtons ID="DetailButtons1" runat="server" />
        <iframe frameborder="0" id="DownloadJob" name="DownloadJob" height="0" width="0"></iframe>
        <div id="GridDiv" >
        <asp:GridView ID="OutputFilesGridView" runat="server" AutoGenerateColumns="false" OnRowDataBound="OutputFilesGridView_RowDataBound" AllowSorting="True" OnSorted="OutputFilesGridView_Sorted" OnSorting="OutputFilesGridView_Sorting">
            <Columns>
                <asp:TemplateField SortExpression="Name">
                    <HeaderTemplate>
                        <asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Name") %>' Width='<%# GetSortWidth("Name") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Name") %>' CommandName="sort" CommandArgument="Name">
                        </asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Name" Text="Name"></asp:LinkButton>
                    </HeaderTemplate>                    
                    <ItemTemplate>
                        <asp:HyperLink ID="NameLinkButton" runat="server"  Text='<%# Eval("Name") %>' NavigateUrl="#"></asp:HyperLink>
                        <asp:HiddenField ID="FullPath" runat="server" Value='<%# Eval("FullPath") %>' />
                    </ItemTemplate>
                </asp:TemplateField> 
                <asp:TemplateField SortExpression="Size">
                   <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" Height='<%# GetSortHeight("Size") %>' Width='<%# GetSortWidth("Size") %>' ImageUrl='<%# GetSortImage("Size") %>' CommandArgument="Size">
					    </asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="Size" meta:resourcekey="columnSizeHeader">Size</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label5" runat="server" Text='<%# Eval("Size") %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField>                               
                <asp:TemplateField SortExpression="ModifiedDate">
                    <HeaderTemplate>
					    <asp:ImageButton id="Imagebutton4" runat="server" CommandName="sort" CommandArgument="ModifiedDate" Height='<%# GetSortHeight("ModifiedDate") %>' Width='<%# GetSortWidth("ModifiedDate") %>' ImageUrl='<%# GetSortImage("ModifiedDate") %>'>
					    </asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" CommandName="sort" CommandArgument="ModifiedDate" meta:resourcekey="columnModifiedHeader">Modified</asp:LinkButton>
                    </HeaderTemplate>            
                    <ItemTemplate>
                        <asp:Label ID="Label4" runat="server" Text='<%# Eval("ModifiedDate") %>'></asp:Label>
                    </ItemTemplate>
                </asp:TemplateField> 
          </Columns> 
          <EmptyDataTemplate>
            <center><br />No output files are available for download in this job.
            </center> 
        </EmptyDataTemplate>           
        </asp:GridView>
    </div>
    </form>
</body>
</html>

