<%@ page language="C#" autoeventwireup="true" inherits="JobCenter_JobMessages, App_Web_jobmessages.aspx.8f9e57d2" culture="auto:en-US" uiculture="auto:en-US" %>

<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">

<html xmlns="http://www.w3.org/1999/xhtml" >
<head runat="server">
    <style type="text/css">
        html, body
        {
	        height: 100%;
	        width: 100%;
	        margin: 0px 0px 0px 0px;
	        padding: 0px 0px 0px 0px; 
	        overflow: auto;
        }
        DIV.TopBlueDiv
        {
            BORDER-RIGHT: 0px;
            border-left:none;
            BORDER-TOP: 0px;
            LEFT: 0px;
            VISIBILITY: visible;
            /* OVERFLOW: hidden; */
            BORDER-LEFT: 0px;
            BORDER-BOTTOM: 0px;
            TOP: 0px;
            VERTICAL-ALIGN:middle;
            BACKGROUND-COLOR: #e8f3f7;
            
	        color: #214057;
	        font-size: 12px;
	        font-weight: bold;
	        line-height: 1.5em;
	        padding:0 8px;
	        height:24px;
        }
        .sectionHead
        {
            FONT-WEIGHT: bold;
            font-size: 12px;
            COLOR: #214057;
            FONT-STYLE: normal;
            FONT-FAMILY: Verdana, Arial,  sans-serif;
        }
        .listHeader
        {
            FONT: 12px Verdana, Arial,  sans-serif;
            COLOR: #4e4e4e;
            BORDER-TOP-STYLE: none;
            BORDER-TOP-COLOR: #ffffff;
            BORDER-RIGHT-STYLE: none;
            BORDER-LEFT-STYLE: none;
            HEIGHT: 22px;
            BORDER-RIGHT-COLOR: #666666;
            background-color:#ffffff;
            BORDER-LEFT-COLOR: #ffffff;
        }

        .listHeader th
        {
            BORDER-BOTTOM: solid 1px #ffffff;
        	
        }

        .listHeader a
        {
	        color: #18578b;
	        font-weight: normal;
	        font-size: 11px;
	    }
        .listtext td
        {
            FONT: 12px  Verdana, Arial,  sans-serif;
            HEIGHT: 20px;
            padding-right:10px;
            padding-left:10px;
            border-left: solid 1px #d8ecf6; 
            border-right: solid 1px #d8ecf6; 
            border-bottom: solid 1px #d8ecf6; 
        }
    </style>
    <meta http-equiv="Content-Type" content="text/html"  />
    <script src="/XMPieDashboard/Handlers/LoadScripts.ashx?Scripts=jQuery/jQuery-Latest.min%2cXMPiEScripts.min&BuildNum=<!-- #include virtual='/XmpieDashboard/BuildNumber.txt' -->" language="javascript" type="text/javascript"></script>
    <title></title>
</head>
<body onload="setDivHeight('GridDiv', true);" onresize="setDivHeight('GridDiv', true)">
    <form id="form1" runat="server">
        <uc2:TopBlueDiv ID="MessageTopBlueDiv" runat="server" />
        <div id="GridDiv" >
        <asp:GridView ID="MessageGridView" runat="server" AutoGenerateColumns="False" 
                  DataSourceID="MessageObjectDataSource" AllowPaging="true" PageSize="10" 
                  DataKeyNames="MessageID" AllowSorting="true" OnSorted="MessageGridView_Sorted"
                  cellpadding="5" BorderStyle="None" GridLines="None" width="100%">
            <HeaderStyle CssClass="listHeader" HorizontalAlign="Left" BackColor="#dbebf2" />
            <RowStyle CssClass="listtext" BackColor="#ffffff" /> 
            <SelectedRowStyle CssClass="ListtextSelected" BackColor="#d7f4f4" />
            <AlternatingRowStyle CssClass="listtext" BackColor="#fafafa" />    
        <Columns>
            <asp:TemplateField SortExpression="Index">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton1" runat="server" Height='<%# GetSortHeight("Index") %>' Width='<%# GetSortWidth("Index") %>' ImageUrl='<%# GetSortImage("Index") %>' CommandName="sort" CommandArgument="Index" meta:resourcekey="Imagebutton1Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton1" runat="server" CommandName="sort" CommandArgument="Index" meta:resourcekey="columnIDHeader">#</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label1" runat="server" Text='<%# Eval("Index") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="MessageTime">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton2" runat="server" Height='<%# GetSortHeight("MessageTime") %>' Width='<%# GetSortWidth("MessageTime") %>' ImageUrl='<%# GetSortImage("MessageTime") %>' CommandName="sort" CommandArgument="MessageTime" meta:resourcekey="Imagebutton2Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton2" runat="server" CommandName="sort" CommandArgument="MessageTime" meta:resourcekey="columnDateHeader">Date</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label2" runat="server" Text='<%# Eval("MessageTime") %>' style="white-space:nowrap;"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Text">
                <HeaderTemplate>
					<asp:ImageButton id="Imagebutton3" runat="server" Height='<%# GetSortHeight("Text") %>' Width='<%# GetSortWidth("Text") %>' ImageAlign="bottom" ImageUrl='<%# GetSortImage("Text") %>' CommandName="sort" CommandArgument="Text" meta:resourcekey="Imagebutton3Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton3" runat="server" CommandName="sort" CommandArgument="Text" meta:resourcekey="columnNameHeader">Message</asp:LinkButton>
                </HeaderTemplate>                    
                <ItemTemplate>
                    <asp:Label ID="Label3" runat="server" Text='<%# Eval("Text") %>'></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Severity">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton4" runat="server" CommandName="sort" Height='<%# GetSortHeight("Severity") %>' Width='<%# GetSortWidth("Severity") %>' ImageUrl='<%# GetSortImage("Severity") %>' CommandArgument="Severity" meta:resourcekey="Imagebutton4Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton4" runat="server" CommandName="sort" CommandArgument="Severity" meta:resourcekey="columnModifiedByHeader">Severity</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label4" runat="server" Text='<%# "<nobr>" + Eval("Severity") + "</nobr>"  %>' meta:resourcekey="Label4Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Context">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton5" runat="server" CommandName="sort" Height='<%# GetSortHeight("Context") %>' Width='<%# GetSortWidth("Context") %>' ImageUrl='<%# GetSortImage("Context") %>' CommandArgument="Context" meta:resourcekey="Imagebutton5Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton5" runat="server" CommandName="sort" CommandArgument="Context" meta:resourcekey="columnCreatedHeader">Context</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label5" runat="server" Text='<%# "<nobr>" + Eval("Context") + "</nobr>" %>' meta:resourcekey="Label5Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:TemplateField SortExpression="Station">
               <HeaderTemplate>
					<asp:ImageButton id="Imagebutton6" runat="server" CommandName="sort" Height='<%# GetSortHeight("Station") %>' Width='<%# GetSortWidth("Station") %>' ImageUrl='<%# GetSortImage("Station") %>' CommandArgument="Station" meta:resourcekey="Imagebutton6Resource1">
					</asp:ImageButton><asp:LinkButton id="Linkbutton6" runat="server" CommandName="sort" CommandArgument="Station" meta:resourcekey="columnCreatedHeader">Station</asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="Label6" runat="server" Text='<%# "<nobr>" + Eval("Station") + "</nobr>" %>' meta:resourcekey="Label6Resource1"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
        </Columns>
    </asp:GridView>
    </div>
    <asp:ObjectDataSource ID="MessageObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.Message" SortParameterName="SortExpression">
        <SelectParameters>
            <asp:QueryStringParameter Name="inJobID" QueryStringField="JobID" Type="string" />
            <asp:SessionParameter Name="inUserID" SessionField="UserID" Type="string" />
        </SelectParameters>
    </asp:ObjectDataSource>    
    

    </form>
</body>
</html>
