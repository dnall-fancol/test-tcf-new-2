<%@ page language="C#" autoeventwireup="true" inherits="Production_ProductionUnitsBalance, App_Web_productionunitsbalance.aspx.cbb1f105" masterpagefile="~/DashboardMaster.master" stylesheettheme="Default" uiculture="auto:en-US" culture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardMaster.master" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>

<asp:content ID="ListContent" contentplaceholderid="MainContentPlaceHolder" runat="server">
    <uc2:TopBlueDiv ID="ProductionBalanceTopBlueDiv" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <asp:Table ID="PerpetualMessageTable" runat="server" width="100%" Visible="false">
        <asp:TableRow runat="server" CssClass="TextAlignCenterTR">
            <asp:TableCell>
                <br /><asp:Label ID="PerpetualLabel" runat="server" Text="This XMPie uProduce server has unlimited production units."></asp:Label>
            </asp:TableCell>
        </asp:TableRow>
    </asp:Table>
    <div id="GridDiv" >
    <asp:GridView ID="ProductionBalanceGridView" runat="server" AutoGenerateColumns="False" 
                  DataSourceID="ProductionBalanceObjectDataSource" 
                  OnRowDataBound="ProductionBalanceGridView_RowDataBound">
        <Columns>
            <asp:TemplateField SortExpression="LoadingDate" HeaderStyle-CssClass="NameHeader">
               <HeaderTemplate>
				    <asp:LinkButton id="Linkbutton2" runat="server" Text="Loading Date"></asp:LinkButton>
                </HeaderTemplate>            
                <ItemTemplate>
                    <img id="Img1" src="/XmpieDashboard/images/listicons/list-balance.gif" width="24" alt="" runat="server" style="vertical-align:middle"/>
                    <asp:Label ID="LoadingDateLabel" runat="server" Text='<%# Eval("LoadingDate") %>' style="vertical-align:middle;"></asp:Label>
                    <asp:Label ID="RealExpirationDateLabel" runat="server" Text='<%# Eval("RealExpirationDate") %>' Visible="false"></asp:Label>
                </ItemTemplate>
            </asp:TemplateField>
            <asp:BoundField DataField="ExpirationDays" HeaderText="Expiration" />
            <asp:BoundField DataField="ExpirationDate" HeaderText="Expiration Date" />
            <asp:BoundField DataField="UnitsNum" HeaderText="Units Amount" />
            <asp:BoundField DataField="UsedUnits" HeaderText="Units Used" />
            <asp:BoundField DataField="RemainingUnits" HeaderText="Units Remaining" />
            <asp:BoundField DataField="Comment" HeaderText="Comment" />
            <asp:TemplateField>
               <HeaderTemplate>
				    <asp:Label id="IsValidTitleLabel" runat="server" Text="Valid"></asp:Label>
                </HeaderTemplate>            
                <ItemTemplate>
                    <asp:Label ID="IsValidLabel" runat="server" Text='<%# Eval("IsValid") %>' Visible="false"></asp:Label>
                    <img id="IsValidImage" src='<%# GetIsValidImage(Convert.ToBoolean(Eval("IsValid"))) %>' width="16" height="16" alt="" runat="server" style="vertical-align:middle;"/>                    
                </ItemTemplate>
            </asp:TemplateField>
        </Columns>
        <EmptyDataTemplate>
            <center><br />No information is available for the balance of production units.
             </center>
        </EmptyDataTemplate>
    </asp:GridView>
    <br />
    <table width="100%" border="0" cellspacing="4" cellpadding="0" style="padding-left:5px;">
        <tr>
            <td>
                <asp:Label ID="AvailableProductionUnitsTitleLabel" runat="server" Text="Total available production units:" CssClass="form-prompt"></asp:Label>
                <asp:Label ID="AvailableProductionUnitsLabel" runat="server" CssClass="formtext"></asp:Label>
            </td>
        </tr>
        <tr>
            <td>
                <asp:Label ID="DeficitNoteLabel" runat="server" CssClass="form-prompt" Visible="false" ForeColor="Red" 
                    Text="Your account is in deficit. Please contact XMPie Support to purchase more production units."></asp:Label>
            </td>
        </tr>
     </table>
 </div>

    <asp:ObjectDataSource ID="ProductionBalanceObjectDataSource" runat="server" SelectMethod="GetList"
        TypeName="XMPieDashboard.ProductionBalance">
    </asp:ObjectDataSource>
</asp:content>

