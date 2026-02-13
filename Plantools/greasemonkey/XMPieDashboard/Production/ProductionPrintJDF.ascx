<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionPrintJDF, App_Web_productionprintjdf.ascx.cbb1f105" %>
<div class="ProductionSectionPadding">
<asp:HiddenField ID="SectionOpen" runat="server" Value="0"/>
<div id="JDFTitlePanel" runat="server" class="ProductionSectionTitle">
	<img id="JDFImage" src="/XMPieDashboard/images/plus.gif" alt="" runat="server" style="vertical-align:middle"/>
	<asp:Label ID="JDFTitleLabel" runat="server" Text="JDF" CssClass="SectionTitle"></asp:Label>
</div>
<div id="JDFPanel" runat="server" class="ProductionSectionClosed" style="display:none">
    <table border="0" cellspacing="2" cellpadding="0">
       <tr> 
            <td colspan="4">
                <asp:CheckBox ID="UseJDFCheckBox" runat="server" CssClass="form-prompt" text="Create JDF"/>
            </td>
        </tr>
        <tr style="padding-left:30px"> 
            <td>
                <asp:CheckBox ID="CopyCheckBox" runat="server" CssClass="form-prompt" text="Copy To:"/>
                <asp:HiddenField runat="server" ID="CopyHiddenField" />
            </td>
            <td colspan="3">
                <asp:DropDownList ID="NetworkPathDropDownList" runat="server" CssClass="formtext" width="150px">
                </asp:DropDownList>
                <asp:Label ID="NoNetworkPathLabel" runat="server" CssClass="formtext" Visible="false"></asp:Label>                
            </td> 
        </tr>
        <tr style="padding-left:10px"> 
            <td colspan="4">
                <asp:Label id="FinishingLabel" runat="server" CssClass="form-prompt" text="Finishing:"></asp:Label>                                 
            </td>
        </tr> 
        <tr style="padding-left:30px"> 
            <td>
                <asp:Label id="StaplingLabel" runat="server" CssClass="form-prompt" text="Stapling:"></asp:Label>                                 
            </td>
            <td>
                <asp:RadioButton ID="NoStaplingRadioButton" runat="server" Text="No Stapling" CssClass="formtext" GroupName="Stapling"/>
                <asp:HiddenField runat="server" ID="NoStaplingHiddenField" />
                <asp:RadioButton ID="SideStitchingRadioButton" runat="server" Text="Side Stitching" CssClass="formtext" GroupName="Stapling"/>
                <asp:HiddenField runat="server" ID="SideStitchingHiddenField" />
                <asp:RadioButton ID="SaddleStitchingRadioButton" runat="server" Text="Saddle Stitching" CssClass="formtext" GroupName="Stapling"/>
                <asp:HiddenField runat="server" ID="SaddleStitchingHiddenField" />
            </td> 
        </tr>          
        <tr style="padding-left:30px"> 
            <td>
                <asp:Label id="StitchesNumberLabel" runat="server" CssClass="form-prompt" text="Stitches Number:"></asp:Label>                                 
            </td>
            <td>
                <asp:TextBox ID="StitchesNumberTextBox" runat="server" CssClass="formtext" Width="150px"></asp:TextBox>            
                <asp:HiddenField runat="server" ID="StitchesNumberHiddenField" />
                <asp:RequiredFieldValidator ControlToValidate="StitchesNumberTextBox" 
                            ErrorMessage="Stitches Number must be entered." Enabled="false"
                            ID="StitchesNumberRequiredFieldValidator" Display="None" runat="server">
                </asp:RequiredFieldValidator>                
                <asp:CompareValidator ID="StitchesNumberCompareValidator" runat="server" ControlToValidate="StitchesNumberTextBox"
                                     ErrorMessage="Stitches Number should be a positive integer." Display="None" Enabled="false"
                                     Operator="GreaterThan" Type="Integer" ValueToCompare="0">
                </asp:CompareValidator>
            </td> 
        </tr>                                
        <tr style="padding-left:30px"> 
            <td>
                <asp:Label id="BindingSideLabel" runat="server" CssClass="form-prompt" text="Binding Side:"></asp:Label>                                 
            </td>
            <td>
                 <asp:DropDownList ID="BindingSideDropDownList" runat="server" CssClass="formtext">
                    <asp:ListItem Value="" Text="No Binding"></asp:ListItem>
                    <asp:ListItem Value="Left" Text="Left"></asp:ListItem>
                    <asp:ListItem Value="Top" Text="Top"></asp:ListItem>
                    <asp:ListItem Value="Bottom" Text="Bottom"></asp:ListItem>
                    <asp:ListItem Value="Right" Text="Right"></asp:ListItem>                    
                </asp:DropDownList>
            </td> 
        </tr>  
        <tr style="padding-left:15px"> 
            <td colspan="4">
                <asp:Label id="CustomerInformationLabel" runat="server" CssClass="form-prompt" text="Customer Information:"></asp:Label>                                 
            </td>
        </tr>                     
        <tr style="padding-left:30px"> 
            <td>
                <asp:Label id="BillingCodeLabel" runat="server" CssClass="form-prompt" text="Billing Code:"></asp:Label>                                 
            </td>
            <td>
                <asp:TextBox ID="BillingCodeTextBox" runat="server" CssClass="formtext" Width="150px"></asp:TextBox>            
                <asp:HiddenField runat="server" ID="BillingCodeHiddenField" />
            </td> 
        </tr>        
        <tr style="padding-left:30px"> 
            <td>
                <asp:Label id="CustomerIDLabel" runat="server" CssClass="form-prompt" text="Customer ID:"></asp:Label>                                 
            </td>
            <td>
                <asp:TextBox ID="CustomerIDTextBox" runat="server" CssClass="formtext" Width="150px"></asp:TextBox>            
                <asp:HiddenField runat="server" ID="CustomerIDHiddenField" />
            </td> 
        </tr>        
        <tr style="padding-left:30px"> 
            <td>
                <asp:Label id="OrderIDLabel" runat="server" CssClass="form-prompt" text="Customer Order ID:"></asp:Label>                                 
            </td>
            <td>
                <asp:TextBox ID="OrderIDTextBox" runat="server" CssClass="formtext" Width="150px"></asp:TextBox>            
                <asp:HiddenField runat="server" ID="OrderIDHiddenField" />
            </td> 
        </tr>      
    </table>
</div>
</div>   
<script language="javascript" type="text/javascript">
function ChangeJDFEnablement(inJDFCheckBox, inCopyCheckBox, inCopyHiddenField, inCopyDropDown, 
                             inMainControlArray, inHiddenControlArray)
{
    SaveHiddenValues(inMainControlArray, inHiddenControlArray);
    SaveHiddenValues([inCopyCheckBox],[inCopyHiddenField]); 

    var disabled = !document.getElementById(inJDFCheckBox).checked;
    ChangeEnablement(disabled, inMainControlArray);
    
    if (document.getElementById(inCopyDropDown) == null)
        document.getElementById(inCopyCheckBox).disabled = true;
    else
        document.getElementById(inCopyCheckBox).disabled = disabled;
    
    HandleStaplingChange();
}
</script>