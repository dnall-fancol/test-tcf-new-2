<%@ page language="C#" autoeventwireup="true" inherits="Settings_CustomButtonEdit, App_Web_custombuttonedit.aspx.f634c32f" masterpagefile="~/DashboardWithLeftDivMaster.master" stylesheettheme="Default" culture="auto:en-US" uiculture="auto:en-US" %>
<%@ MasterType VirtualPath="~/DashboardWithLeftDivMaster.master" %>

<%@ Register Src="../ServerSettings/ServerSettingsComponents.ascx" TagName="ServerSettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../Settings/SettingsComponents.ascx" TagName="SettingsComponents" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/EditButtons.ascx" TagName="EditButtons" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/StatusBar.ascx" TagName="StatusBar" TagPrefix="xmpie" %>
<%@ Register Src="../UIControls/ValidationSum.ascx" TagName="ValidationSum" TagPrefix="xmpie" %>

<asp:content ID="Content1" contentplaceholderid="LeftContentPlaceHolder" runat="server">
    <xmpie:SettingsComponents id="SettingsComponentList" runat="server" Visible="false">
    </xmpie:SettingsComponents>
    <xmpie:ServerSettingsComponents id="ServerSettingsComponentsList" runat="server" Visible="false">
    </xmpie:ServerSettingsComponents>
</asp:content>
<asp:content ID="ListContent" contentplaceholderid="RightContentPlaceHolder" runat="server">    
    <xmpie:TopBlueDiv ID="CustomButtonTopBlueDiv" runat="server"/>
    <xmpie:EditButtons ID="EditButtons1" runat="server" />
    <xmpie:StatusBar ID="StatusBar1" runat="server" />
    <xmpie:ValidationSum ID="ValidationSum1" runat="server" />
    <div>
        <asp:Panel runat="server" ID="CustomButtonTypePanel">
   		    <table border="0" cellspacing="4" cellpadding="0">
               <tr>
                    <td colspan="3">
                        <asp:CheckBox ID="EnableCheckBox" runat="server" />
                        <asp:Label ID="EnableLabel" runat="server" CssClass="form-prompt" Text="Enable"></asp:Label>
                    </td>
                </tr>               		    
               <tr>
                    <td width="10"></td>
                    <td>
                        <asp:Label ID="NameLabel" runat="server" CssClass="form-prompt" Text="Label:"></asp:Label>
                        <font color='red'>*</font>
                    </td>
                    <td>
                        <asp:TextBox ID="NameTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                        <asp:RequiredFieldValidator ControlToValidate="NameTextBox" ErrorMessage="Label must be entered."
                            ID="NameRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                        </asp:RequiredFieldValidator>
                        <asp:HiddenField runat="server" ID="NameHiddenField" />
                    </td>
                </tr>   		    
   		        <tr>
	                <td width="10"></td>
                    <td>
                        <asp:Label ID="TypeLabel" runat="server" CssClass="form-prompt" Text="Type:"></asp:Label>
                        <font color='red'>*</font>
                    </td>
   		            <td>
                        <asp:DropDownList ID="CustomButtonTypeDropDownList" runat="server" CssClass="formtext">
                        </asp:DropDownList> 
                        <asp:HiddenField runat="server" ID="CustomButtonTypeHiddenField" />  		        
   		            </td>
   		        </tr>
               <tr>
                    <td width="10"></td>
                    <td>
                        <asp:Label ID="ValueLabel" runat="server" CssClass="form-prompt" Text="Value:"></asp:Label>
                        <font color='red'>*</font>                        
                    </td>
                    <td>
                        <asp:TextBox ID="ValueTextBox" runat="server" CssClass="formtext" Width="240"></asp:TextBox>
                        <asp:HiddenField runat="server" ID="ValueHiddenField" />  
                        <asp:RequiredFieldValidator ControlToValidate="ValueTextBox" ErrorMessage="Value must be entered."
                            ID="AddressRequiredFieldValidator" Display="None" runat="server" SetFocusOnError="true">
                        </asp:RequiredFieldValidator>
                    </td>
                </tr>   		        
            </table>
            <p align="left">
                <asp:Label ID="WarningLabel" runat="server" CssClass="formtext" Text="Custom Exe buttons will only be available if the dashboard client is running on the uProduce server."></asp:Label>
            </p>
         </asp:Panel>
    </div>
    <script language="javascript">

    function ChangeCustomButtonEnablement(inEnableCheckBox, inControlArray, inHiddenControlArray, inAddressValidator)
    {
        var control;
        var hiddenControl;
        for (var i = 0 ; i < inControlArray.length ; ++i)
        {
            control = document.getElementById(inControlArray[i]);
            hiddenControl = document.getElementById(inHiddenControlArray[i]);
            if (control != null)
                hiddenControl.value = control.value;
        }
    
        disabled = !document.getElementById(inEnableCheckBox).checked;
        ChangeEnablement(disabled, inControlArray);
        ValidatorEnable(document.getElementById(inAddressValidator), !disabled);
    }

    </script>
   
</asp:content>
