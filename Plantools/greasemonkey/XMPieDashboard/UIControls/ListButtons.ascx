<%@ control language="C#" autoeventwireup="true" inherits="ListButtons, App_Web_listbuttons.ascx.ccb98de5" %>
<div id="ListButtons" class="ButtonsDiv">
   <table border="0" cellspacing="0" cellpadding="0" width="100%">
      <tr>
        <td style="text-align:left">
            <table border="0" cellspacing="0" cellpadding="2">
                <tr> 
                    <td  id="SelectAllTD" runat="server"><asp:Button ID="SelectAllButton" runat="server" Text="Select All" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="SelectAllButtonResource" OnClick="SelectAllButton_Click"/></td>
                    <td  id="UnselectAllTD" runat="server"><asp:Button ID="UnSelectAllButton" runat="server" Text="Unselect" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="UnelectAllButtonResource" OnClick="UnSelectAllButton_Click"/></td>
                    <td  id="NewTD" runat="server"><asp:Button ID="NewButton" runat="server" Text="New" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="NewButtonResource" OnClick="NewButton_Click"/></td>
                    <td  id="DuplicateTD" runat="server" visible="false"><asp:Button ID="DuplicateButton" runat="server" Text="Duplicate" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="DuplicateButtonResource" OnClick="DuplicateButton_Click"/></td>
                    <td  id="UploadTD" runat="server" visible="false"><asp:Button ID="UploadButton" runat="server" Text="Upload" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="UploadButtonResource" OnClick="UploadButton_Click"/></td>
                    <td  id="AdaptForWebTD" runat="server" visible="false"><asp:Button ID="AdaptForWebButton" runat="server" Text="Adapt for Web" CssClass="Button110" height="21px" onmouseover="changeButton(this, 'ButtonOver110')" onmouseout="changeButton(this, 'Button110')" meta:resourcekey="AdaptForWebButtonResource" OnClick="AdaptForWebButton_Click"/></td>
                    <td  id="RefreshTD" runat="server" visible="false"><asp:Button ID="RefreshButton" runat="server" Text="Refresh" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="RefreshButtonResource" OnClick="RefreshButton_Click"/></td>
                    <td  id="DeleteTD" runat="server"><asp:Button ID="DeleteButton" runat="server" Text="Delete" CssClass="Button DeleteButton" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="DeleteButtonResource" OnClick="DeleteButton_Click" /></td>
                    <td  id="AbortTD" runat="server" visible="false"><asp:Button ID="AbortButton" runat="server" Text="Abort" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="AbortButtonResource" OnClick="AbortButton_Click" /></td>
                    <td  id="MoveUpTD" runat="server" visible="false"><asp:Button ID="MoveUpButton" runat="server" Text="Move Up" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="MoveUpButtonResource" OnClick="MoveUpButton_Click"/></td>
                    <td  id="MoveDownTD" runat="server" visible="false"><asp:Button ID="MoveDownButton" runat="server" Text="Move Down" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="MoveDownButtonResource" OnClick="MoveDownButton_Click"/></td>
                    <td  id="ActivateTD" runat="server" visible="false"><asp:Button ID="ActivateButton" runat="server" Text="Activate" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="ActivateButtonResource" OnClick="ActivateButton_Click"/></td>
                    <td  id="DeactivateTD" runat="server" visible="false"><asp:Button ID="DeactivateButton" runat="server" Text="Deactivate" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="DeactivateButtonResource" OnClick="DeactivateButton_Click"/></td>
                    <td  id="BackTD" runat="server" visible="false"><asp:Button ID="BackButton" runat="server" Text="Back" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="BackButtonResource" OnClick="BackButton_Click"/></td>
                    <td  id="SuspendTD" runat="server" visible="false"><asp:Button ID="SuspendButton" runat="server" Text="Suspend" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="SuspendButtonResource" OnClick="SuspendButton_Click"/></td>
                    <td  id="ResumeTD" runat="server" visible="false"><asp:Button ID="ResumeButton" runat="server" Text="Resume" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="ResumeButtonResource" OnClick="ResumeButton_Click"/></td>
                    <td  id="ClearTD" runat="server" visible="false"><asp:Button ID="ClearButton" runat="server" Text="Clear" CssClass="Button" height="21px" onmouseover="changeButton(this, 'ButtonOver')" onmouseout="changeButton(this, 'Button')" meta:resourcekey="ClearButtonResource" OnClick="ClearButton_Click" Tooltip="Clear Cache"/></td>
                    <asp:PlaceHolder runat="server" ID="PlaceHolderExtraButtons" ></asp:PlaceHolder>
                </tr>
            </table>
        </td> 
        <td id="PagingTextTD" runat="server" visible="false" style="text-align:right;padding-right:5px;float:right;">
            <table border="0" cellspacing="0" cellpadding="4" style="margin-right:0px;">
                <tr>
                    <td><asp:Button ID="SelectPageButton" runat="server" OnClick="SelectPageButton_Click" style="display:none;" /></td>
                    <td><span class="sectionHead">Page</span></td>
                    <td><asp:TextBox ID="txtSelectedPage" runat="server" Width="40px" Text="1"></asp:TextBox></td>
                    <td><span class="sectionHead">of</span></td>
                    <td><asp:Label ID="lblTotalPageCount" runat="server" CssClass="sectionHead"></asp:Label></td>
                    <td><asp:Button ID="btnGo" runat="server" Text="Go" CssClass="GoButton" height="21px" style="margin-right:20px;" onmouseover="changeButton(this, 'GoButtonOver')" onmouseout="changeButton(this, 'GoButton')" /></td>
                    <td><asp:ImageButton ID="FirstPageImageButton" runat="server" ImageUrl="~/Images/first.gif" OnClick="FirstButton_Click" /></td>
                    <td><asp:ImageButton ID="PreviousPageImageButton" runat="server" ImageUrl="~/Images/prev.gif" OnClick="PreviousButton_Click" /></td>
                    <td><asp:ImageButton ID="NextPageImageButton" runat="server" ImageUrl="~/Images/next.gif" OnClick="NextButton_Click" /></td>
                    <td><asp:ImageButton ID="LastPageImageButton" runat="server" ImageUrl="~/Images/last.gif" OnClick="LastButton_Click" /></td>
                </tr>
            </table>
        </td>
      </tr>
   </table>  	           
</div>

<script language="javascript" type="text/javascript">
$(document).ready(function()
{
    $("#<%= txtSelectedPage.ClientID %>").keyup(function(event)
    {
        selectPage(event);
    });
    
    $("#<%= btnGo.ClientID %>").click(function()
    {
        $("#<%= SelectPageButton.ClientID %>").click();
    });
});

function selectPage(e) 
{ 
    var nav = window.Event ? true : false; 
    var $selectPageButton = $("#<%= SelectPageButton.ClientID %>");
    
    if ((nav && e && typeof(e.which) != "undefined" && e.which == 13) || 
        (event && event.keyCode == 13)) 
    { 
        $selectPageButton.click();
    } 
} 

</script>