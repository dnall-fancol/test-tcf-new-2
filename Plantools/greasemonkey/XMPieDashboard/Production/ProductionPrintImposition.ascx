<%@ control language="C#" autoeventwireup="true" inherits="Production_ProductionPrintImposition, App_Web_productionprintimposition.ascx.cbb1f105" %>

<%@ Register Assembly="XMPWebCustomControls" Namespace="XMPWebCustomControls" TagPrefix="xmp" %>
<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>

<div id="ImpositionVisibilityDiv" runat="server" class="ProductionSectionPadding">
    <asp:HiddenField ID="SectionOpen" runat="server"/>
    <div id="ImpositionTitlePanel" runat="server" class="ProductionSectionTitle">
	    <img id="ImpositionImage" src="/XMPieDashboard/images/plus.gif" alt="" runat="server" style="vertical-align:middle"/>
	    <asp:Label id="ImpositionTitleLabel" runat="server" Text="Imposition" CssClass="SectionTitle"></asp:Label>
    </div>
    <div id="ImpositionPanel" runat="server" class="ProductionSectionClosed" style="display:none">
        <asp:Button runat="server" id="Imposition_ChangeMeasureButton" OnClick="ImpositionChangeMeasureButton_Click" 
            style="display:none;" CausesValidation="false"></asp:Button>
        <asp:ValidationSummary ID="ImpositionValidationSum" runat="server" CssClass="ErrorText" DisplayMode="bulletList" style="white-space:normal;" ValidationGroup=""/>
        <table border="0" cellspacing="2" cellpadding="0">
           <tr> 
               <td>
                    <asp:Label id="ImpositionTemplateLabel" runat="server" CssClass="form-prompt" text="Imposition Template:"></asp:Label>             
                </td>
                <td colspan="4">
                    <asp:DropDownList ID="ImpositionTemplateDropDownList" runat="server" CssClass="formtext">
                        <asp:ListItem Text="Disabled" Value="1"></asp:ListItem>
                        <asp:ListItem Text="Step and Repeat" Value="2"></asp:ListItem>
                        <asp:ListItem Text="Cut and Stack" Value="3"></asp:ListItem>
                    </asp:DropDownList>
                    <asp:customvalidator runat="server" id="ImpositionWithSeparateContentCustomValidator" 
                        clientvalidationfunction="ValidateImpositionWithSeparateContent" display="None" 
                        ErrorMessage="Imposition does not support the 'Separate file for each record' option. You must deselect one of these check boxes.">
                    </asp:customvalidator>  
                </td>
            </tr>

            <tr style="padding-left:20px"> 
                <td>
                    <asp:Label id="SheetNameLabel" runat="server" CssClass="form-prompt" text="Sheet Size:"></asp:Label>             
                </td>
                <td colspan="4">
                    <asp:DropDownList ID="SheetNameDropDownList" runat="server" CssClass="formtext" AutoPostBack="True" OnSelectedIndexChanged="SheetNameDropDownList_SelectedIndexChanged">
                    </asp:DropDownList>
                </td>
                <td>
                    <asp:LinkButton ID="ChangeUnitsLinkButton" runat="server" Text="Change Units"
                        CssClass="hyperlinkformtext" ToolTip="Change Units" CausesValidation="false">
                    </asp:LinkButton>
		            <telerik:RadWindow id="ChangeUnitsRadWindow" Runat="server" 
                        Skin="XMPie" EnableEmbeddedSkins="false" Modal="true"
		                VisibleStatusbar="false" VisibleTitlebar="false" VisibleOnPageLoad="false"
			            Width="400px" Height="200px" BorderColor="Black" DestroyOnClose="true"
			            NavigateUrl="/XMPieDashboard/Preferences/UserPreferences.aspx" 
			            OnClientClose="OnClientclose">
		            </telerik:RadWindow>
                </td> 
            </tr>
            <tr style="padding-left:20px"> 
                <td >
                    <asp:Label id="SheetDimensionsLabel" runat="server" CssClass="form-prompt" text="Sheet Dimensions:"></asp:Label>             
                </td>  
                <td>  
                    <asp:Label id="SheetWidthLabel" runat="server" CssClass="form-prompt" text="Width"></asp:Label>                                 
		        </td>
                <td>
                    <xmp:DecimalTextBox ID="SheetWidthTextBox" runat="server" CssClass="formtext" Width="60"></xmp:DecimalTextBox>
                    <asp:Label id="MeasurementUnitLabel10" runat="server" CssClass="form-prompt"></asp:Label>  
                    <asp:HiddenField runat="server" ID="SheetWidthHiddenField" />
                    <asp:HiddenField runat="server" ID="SheetWidthConvertedValueHiddenField" />
                    <asp:HiddenField runat="server" ID="SheetWidthInPointsHiddenField" />
                    <asp:customvalidator runat="server" id="SheetWidthRequiredCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateSheetWidthNotEmpty" 
                                                 ErrorMessage="Sheet Width must be entered." 
                                                 OnServerValidate="SheetWidthRequiredCustomValidator_ServerValidate">
                    </asp:customvalidator> 
                    <asp:customvalidator runat="server" id="SheetWidthIsNumberCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateSheetWidthIsNumber" 
                                                 ErrorMessage="Sheet Width should be a positive real number."
                                                 OnServerValidate="SheetWidthIsNumberCustomValidator_ServerValidate">
                    </asp:customvalidator>  
                    <asp:customvalidator runat="server" id="SheetWidthMaxValueCustomvalidator" display="None" 
                                                 ErrorMessage="Sheet Width cannot exceed 15552 points." 
                                                 OnServerValidate="SheetWidthMaxValueCustomvalidator_ServerValidate">
                    </asp:customvalidator>                                                               
		        </td>
                <td>  
                    <asp:Label id="SheetHeightLabel" runat="server" CssClass="form-prompt" text="Height" style="padding-left:3pt"></asp:Label>                                 
		        </td>
                <td>
                    <xmp:DecimalTextBox ID="SheetHeightTextBox" runat="server" CssClass="formtext" Width="60"></xmp:DecimalTextBox>
                    <asp:Label id="MeasurementUnitLabel1" runat="server" CssClass="form-prompt"></asp:Label>         
                    <asp:HiddenField runat="server" ID="SheetHeightHiddenField" />
                    <asp:HiddenField runat="server" ID="SheetHeightConvertedValueHiddenField" />
                    <asp:HiddenField runat="server" ID="SheetHeightInPointsHiddenField" />
                    <asp:customvalidator runat="server" id="SheetHeightRequiredCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateSheetHeightNotEmpty" 
                                                 ErrorMessage="Sheet Height must be entered." 
                                                 OnServerValidate="SheetHeightRequiredCustomValidator_ServerValidate">
                    </asp:customvalidator> 
                     <asp:customvalidator runat="server" id="SheetHeightIsNumberCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateSheetHeightIsNumber" 
                                                 ErrorMessage="Sheet Height should be a positive real number."
                                                 OnServerValidate="SheetHeightIsNumberCustomValidator_ServerValidate">
                    </asp:customvalidator> 
                    <asp:customvalidator runat="server" id="SheetHeightMaxValueCustomvalidator" display="None" 
                                                 ErrorMessage="Sheet Height cannot exceed 15552 points." 
                                                 OnServerValidate="SheetHeightMaxValueCustomvalidator_ServerValidate">
                    </asp:customvalidator>                   
                     <asp:customvalidator runat="server" id="SheetAndMarginCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateSheetDimensions" 
                                                 ErrorMessage="Margin: Width and Height values should be smaller than half of the Sheet Dimensions." 
                                                 OnServerValidate="SheetAndMarginCustomValidator_ServerValidate">
                    </asp:customvalidator> 
                    <asp:customvalidator runat="server" id="SheetWidthAndHeightMaxValueCustomvalidator" display="None" 
                                                 ErrorMessage="Sheet Width and Height cannot exceed 15552 points." 
                                                 OnServerValidate="SheetWidthAndHeightMaxValueCustomvalidator_ServerValidate">
                    </asp:customvalidator>                                         
		        </td>        		            
	        </tr>
            <tr style="padding-left:20px"> 
                <td >
                    <asp:Label id="PageDimensionsLabel" runat="server" CssClass="form-prompt" text="Page Dimensions:"></asp:Label>             
                </td>  
                <td>  
                    <asp:Label id="PageWidthLabel" runat="server" CssClass="form-prompt" text="Width"></asp:Label>                                 
		        </td>
                <td>
                    <xmp:DecimalTextBox ID="PageWidthTextBox" runat="server" CssClass="formtext" Width="60"></xmp:DecimalTextBox>
                    <asp:Label id="MeasurementUnitLabel2" runat="server" CssClass="form-prompt"></asp:Label>    
                    <asp:HiddenField runat="server" ID="PageWidthHiddenField" />
                    <asp:HiddenField runat="server" ID="PageWidthConvertedValueHiddenField" />
                    <asp:HiddenField runat="server" ID="PageWidthInPointsHiddenField" />
                    <asp:customvalidator runat="server" id="PageWidthIsNumberCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidatePageWidthIsNumber" 
                                                 ErrorMessage="Please enter a positive real number in Page Dimensions: Width. Upload a document package (*.DPKG) to automatically use the dimensions defined in the document." 
                                                 OnServerValidate="PageWidthIsNumberCustomValidator_ServerValidate">
                    </asp:customvalidator>
                     <asp:customvalidator runat="server" id="PageAndSheetWidthCompareCustomValidator" display="None" 
                                                 clientvalidationfunction="PageAndSheetWidthCompare" 
                                                 ErrorMessage="Sheet Width should be equal to or larger than the Page Width." 
                                                 OnServerValidate="PageAndSheetWidthCompareCustomValidator_ServerValidate">
                    </asp:customvalidator>
                     <asp:customvalidator runat="server" id="CutMarksAndPageDimensionsCustomvalidator" display="None" 
                                                 clientvalidationfunction="ValidatePageAndBleedDimensions" 
                                                 ErrorMessage="Cut Marks: X and Y values should be equal to or smaller than half of the Page Dimensions." 
                                                 OnServerValidate="CutMarksAndPageDimensionsCustomvalidator_ServerValidate">
                    </asp:customvalidator>  
                     <asp:customvalidator runat="server" id="PageDimensionsCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidatePageDimensions" 
                                                 ErrorMessage="Please enter positive real numbers in Page Dimensions: Width and Height. Upload a document package (*.DPKG) to automatically use the dimensions defined in the document." 
                                                 OnServerValidate="PageDimensionsCustomValidator_ServerValidate">
                    </asp:customvalidator>                                                                                         
                    <asp:HiddenField ID="DisablePageDimensions" runat="server" />
		        </td>
                <td>  
                    <asp:Label id="PageHeightLabel" runat="server" CssClass="form-prompt" text="Height" style="padding-left:3pt"></asp:Label>                                 
		        </td>
                <td>
                    <xmp:DecimalTextBox ID="PageHeightTextBox" runat="server" CssClass="formtext" Width="60"></xmp:DecimalTextBox>
                    <asp:Label id="MeasurementUnitLabel3" runat="server" CssClass="form-prompt" ></asp:Label>        
                    <asp:HiddenField runat="server" ID="PageHeightHiddenField" />
                    <asp:HiddenField runat="server" ID="PageHeightConvertedValueHiddenField" />
                    <asp:HiddenField runat="server" ID="PageHeightInPointsHiddenField" />
                    <asp:customvalidator runat="server" id="PageHeightIsNumberCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidatePageHeightIsNumber" 
                                                 ErrorMessage="Please enter a positive real number in Page Dimensions: Height. Upload a document package (*.DPKG) to automatically use the dimensions defined in the document." 
                                                 OnServerValidate="PageHeightIsNumberCustomValidator_ServerValidate">
                    </asp:customvalidator> 
                    <asp:customvalidator runat="server" id="PageAndSheetHeightCompareCustomValidator" display="None" 
                                                 clientvalidationfunction="PageAndSheetHeightCompare" 
                                                 ErrorMessage="Sheet Height should be equal to or larger than the Page Height." 
                                                 OnServerValidate="PageAndSheetHeightCompareCustomValidator_ServerValidate">
                    </asp:customvalidator>                                                                            
		        </td>        		            
	        </tr>
            <tr style="padding-left:20px"> 
                <td>
                    <asp:Label id="MarginLabel" runat="server" CssClass="form-prompt" text="Margin:"></asp:Label>             
                </td>  
                <td>  
                    <asp:Label id="MarginWidthLabel" runat="server" CssClass="form-prompt" text="Width"></asp:Label>                                 
		        </td>
                <td>
                    <xmp:DecimalTextBox ID="MarginWidthTextBox" runat="server" CssClass="formtext" Width="60"></xmp:DecimalTextBox>
                    <asp:Label id="MeasurementUnitLabel4" runat="server" CssClass="form-prompt" ></asp:Label>             
                    <asp:HiddenField runat="server" ID="MarginWidthHiddenField" />
                    <asp:HiddenField runat="server" ID="MarginWidthConvertedValueHiddenField" />
                    <asp:HiddenField runat="server" ID="MarginWidthInPointsHiddenField" />
                    <asp:customvalidator runat="server" id="MarginWidthRequiredCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateMarginWidthNotEmpty" 
                                                 ErrorMessage="Margin Width must be entered." 
                                                 OnServerValidate="MarginWidthRequiredCustomValidator_ServerValidate">
                    </asp:customvalidator>  
                    <asp:customvalidator runat="server" id="MarginWidthIsNumberCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateMarginWidthIsNumber" 
                                                 ErrorMessage="Margin Width should be a non-negative real number."
                                                 OnServerValidate="MarginWidthIsNumberCustomValidator_ServerValidate">
                    </asp:customvalidator>                                             
                    <asp:customvalidator runat="server" id="MarginWidthCustomValidator" display="None" Enabled="false"
                                         ErrorMessage="Margin: Width value should be at least 2 points when Draw Cut Marks is selected." 
                                         OnServerValidate="MarginWidthCustomValidator_ServerValidate" >
                    </asp:customvalidator>                                      
		        </td>
                <td>  
                    <asp:Label id="MarginHeightLabel" runat="server" CssClass="form-prompt" text="Height" style="padding-left:3pt"></asp:Label>                                 
		        </td>
                <td>
                    <xmp:DecimalTextBox ID="MarginHeightTextBox" runat="server" CssClass="formtext" Width="60"></xmp:DecimalTextBox>
                    <asp:Label id="MeasurementUnitLabel5" runat="server" CssClass="form-prompt" ></asp:Label>      
                    <asp:HiddenField runat="server" ID="MarginHeightHiddenField" />
                    <asp:HiddenField runat="server" ID="MarginHeightConvertedValueHiddenField" />
                    <asp:HiddenField runat="server" ID="MarginHeightInPointsHiddenField" />
                    <asp:customvalidator runat="server" id="MarginHeightRequiredCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateMarginHeightNotEmpty" 
                                                 ErrorMessage="Margin Height must be entered." 
                                                 OnServerValidate="MarginHeightRequiredCustomValidator_ServerValidate">
                    </asp:customvalidator>
                    <asp:customvalidator runat="server" id="MarginHeightIsNumberCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateMarginHeightIsNumber" 
                                                 ErrorMessage="Margin Height should be a non-negative real number."
                                                 OnServerValidate="MarginHeightIsNumberCustomValidator_ServerValidate">
                    </asp:customvalidator>                                             
                    <asp:customvalidator runat="server" id="MarginHeightCustomValidator" display="None"  
                                         ErrorMessage="Margin: Height value should be at least 2 points when Draw Cut Marks is selected." 
                                         OnServerValidate="MarginHeightCustomValidator_ServerValidate" >
                    </asp:customvalidator>                                       
		        </td>        		            
	        </tr>
            <tr style="padding-left:20px"> 
                <td>
                    <asp:Label id="GapLabel" runat="server" CssClass="form-prompt" text="Gap:"></asp:Label>             
                </td>  
                <td>  
                    <asp:Label id="GapXLabel" runat="server" CssClass="form-prompt" text="X"></asp:Label>                                 
		        </td>
                <td>
                    <xmp:DecimalTextBox ID="GapXTextBox" runat="server" CssClass="formtext" Width="60"></xmp:DecimalTextBox>
                    <asp:Label id="MeasurementUnitLabel6" runat="server" CssClass="form-prompt" ></asp:Label>                   
                    <asp:HiddenField runat="server" ID="GapXHiddenField" />
                    <asp:HiddenField runat="server" ID="GapXConvertedValueHiddenField" />
                    <asp:HiddenField runat="server" ID="GapXInPointsHiddenField" />
                    <asp:customvalidator runat="server" id="GapXRequiredCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateGapXNotEmpty" 
                                                 ErrorMessage="Gap X must be entered." 
                                                 OnServerValidate="GapXRequiredCustomValidator_ServerValidate">
                    </asp:customvalidator>    
                    <asp:customvalidator runat="server" id="GapXIsNumberCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateGapXIsNumber" 
                                                 ErrorMessage="Gap: X value should be a non-negative real number."
                                                 OnServerValidate="GapXIsNumberCustomValidator_ServerValidate">
                    </asp:customvalidator>                                                                              
		        </td>
                <td>  
                    <asp:Label id="GapYLabel" runat="server" CssClass="form-prompt" text="Y" style="padding-left:3pt"></asp:Label>                                 
		        </td>
                <td>
                    <xmp:DecimalTextBox ID="GapYTextBox" runat="server" CssClass="formtext" Width="60"></xmp:DecimalTextBox>
                    <asp:Label id="MeasurementUnitLabel7" runat="server" CssClass="form-prompt" ></asp:Label>                         
                    <asp:HiddenField runat="server" ID="GapYHiddenField" />
                    <asp:HiddenField runat="server" ID="GapYConvertedValueHiddenField" />
                    <asp:HiddenField runat="server" ID="GapYInPointsHiddenField" />
                    <asp:customvalidator runat="server" id="GapYRequiredCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateGapYNotEmpty" 
                                                 ErrorMessage="Gap Y must be entered." 
                                                 OnServerValidate="GapYRequiredCustomValidator_ServerValidate">
                    </asp:customvalidator>  
                    <asp:customvalidator runat="server" id="GapYIsNumberCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateGapYIsNumber" 
                                                 ErrorMessage="Gap: Y value should be a non-negative real number."
                                                 OnServerValidate="GapYIsNumberCustomValidator_ServerValidate">
                    </asp:customvalidator>                                                
                    <asp:customvalidator runat="server" id="GapYPageInfoCustomValidator" display="None" 
                                         ErrorMessage="Gap: Y value should be at least 8 points when Draw Page Information is selected." 
                                         OnServerValidate="GapYPageInfoCustomValidator_ServerValidate">
                    </asp:customvalidator>                          
		        </td>        		            
	        </tr>	
           <tr style="padding-left:20px"> 
                <td>
                    <asp:Label id="LogicalPagesLabel" runat="server" CssClass="form-prompt" text="Pages on Sheet:"></asp:Label>             
                </td>  
                <td>  
                    <asp:Label id="ColumnsLabel" runat="server" CssClass="form-prompt" text="Columns"></asp:Label>                                 
		        </td>
                <td>
                    <xmp:DecimalTextBox ID="NUPXTextBox" runat="server" CssClass="formtext" Width="60" DecimalDigits="0"></xmp:DecimalTextBox>
                    <asp:HiddenField runat="server" ID="NUPXHiddenField" />
                    <asp:customvalidator runat="server" id="NUPXRequiredCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateNUPXNotEmpty" 
                                                 ErrorMessage="Pages on Sheet: Columns must be entered." 
                                                 OnServerValidate="NUPXRequiredCustomValidator_ServerValidate">
                    </asp:customvalidator>                          
                    <asp:customvalidator runat="server" id="NUPXIsNumberCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateNupXIsNumber" 
                                                 ErrorMessage="Pages on Sheet: Columns should be a positive integer." 
                                                 OnServerValidate="NUPXIsNumberCustomValidator_ServerValidate">
                    </asp:customvalidator>     
		        </td>
                <td>  
                    <asp:Label id="RowsLabel" runat="server" CssClass="form-prompt" text="Rows" style="padding-left:3pt"></asp:Label>                                 
		        </td>
                <td>
                    <xmp:DecimalTextBox ID="NUPYTextBox" runat="server" CssClass="formtext" Width="60" DecimalDigits="0"></xmp:DecimalTextBox>
                    <asp:HiddenField runat="server" ID="NUPYHiddenField" />
                    <asp:customvalidator runat="server" id="NUPYRequiredCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateNUPYNotEmpty" 
                                                 ErrorMessage="Pages on Sheet: Rows must be entered." 
                                                 OnServerValidate="NUPYRequiredCustomValidator_ServerValidate">
                    </asp:customvalidator>                          
                    <asp:customvalidator runat="server" id="NUPYIsNumberCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateNupYIsNumber" 
                                                 ErrorMessage="Pages on Sheet: Rows should be a positive integer." 
                                                 OnServerValidate="NUPYIsNumberCustomValidator_ServerValidate">
                    </asp:customvalidator>     
		        </td>   
		        <td> 
                    <asp:Button ID="CalculateButton" runat="server" Text="Calculate" CssClass="WBButton" 
                                width="75px" height="21px" CausesValidation="false"
                                onmouseover="changeButton(this, 'WBButtonOver')" 
                                onmouseout="changeButton(this, 'WBButton')" 
                                meta:resourcekey="CalculateButtonResource" OnClick="CalculateButton_Click"
                                 />	
		        </td>    		            
	        </tr>	
	        <tr style="padding-left:20px">
                <td>
                    <asp:CheckBox ID="DuplexCheckBox" runat="server" CssClass="form-prompt" text="Duplex"/>
                    <asp:HiddenField runat="server" ID="DuplexHiddenField" />
                </td>            
	        </tr>		 
	        <tr style="padding-left:20px">
                <td>
                    <asp:CheckBox ID="CenterCheckBox" runat="server" CssClass="form-prompt" text="Center Pages on Sheet"/>
                    <asp:HiddenField runat="server" ID="CenterHiddenField" />
                </td>            
	        </tr>
	        <tr style="padding-left:20px">
                <td>
                    <asp:CheckBox ID="PageInfoCheckBox" runat="server" CssClass="form-prompt" text="Draw Page Information"/>
                    <asp:HiddenField runat="server" ID="PageInfoHiddenField" />
                </td>            
	        </tr>
	        <tr style="padding-left:20px">
                <td>
                    <asp:CheckBox ID="CutMarksCheckBox" runat="server" CssClass="form-prompt" text="Draw Cut Marks"/>
                    <asp:HiddenField runat="server" ID="CutMarksHiddenField" />
                </td> 
                <td >  
                    <asp:Label id="BleedXLabel" runat="server" CssClass="form-prompt" text="X"></asp:Label>                                 
		        </td>
                <td>
                    <xmp:DecimalTextBox ID="BleedXTextBox" runat="server" CssClass="formtext" Width="60"></xmp:DecimalTextBox>
                    <asp:Label id="MeasurementUnitLabel8" runat="server" CssClass="form-prompt"></asp:Label>             
                    <asp:HiddenField runat="server" ID="BleedXHiddenField" />
                    <asp:HiddenField runat="server" ID="BleedXConvertedValueHiddenField" />
                    <asp:HiddenField runat="server" ID="BleedXInPointsHiddenField" />
                    <asp:customvalidator runat="server" id="BleedXRequiredCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateBleedXNotEmpty" 
                                                 ErrorMessage="Cut Marks: X must be entered." 
                                                 OnServerValidate="BleedXRequiredCustomValidator_ServerValidate">
                    </asp:customvalidator>                            
                    <asp:customvalidator runat="server" id="BleedXIsNumberCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateBleedXIsNumber" 
                                                 ErrorMessage="Cut Marks: X should be a non-negative real number."  
                                                 OnServerValidate="BleedXIsNumberCustomValidator_ServerValidate">
                    </asp:customvalidator>                                                                                       
		        </td>
                <td>  
                    <asp:Label id="BleedYLabel" runat="server" CssClass="form-prompt" text="Y" style="padding-left:3pt"></asp:Label>                                 
		        </td>
                <td>
                    <xmp:DecimalTextBox ID="BleedYTextBox" runat="server" CssClass="formtext" Width="60"></xmp:DecimalTextBox>
                    <asp:Label id="MeasurementUnitLabel9" runat="server" CssClass="form-prompt" ></asp:Label>            
                    <asp:HiddenField runat="server" ID="BleedYHiddenField" />
                    <asp:HiddenField runat="server" ID="BleedYConvertedValueHiddenField" />
                    <asp:HiddenField runat="server" ID="BleedYInPointsHiddenField" />
                    <asp:customvalidator runat="server" id="BleedYRequiredCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateBleedYNotEmpty" 
                                                 ErrorMessage="Cut Marks: Y must be entered." 
                                                 OnServerValidate="BleedYRequiredCustomValidator_ServerValidate">
                    </asp:customvalidator> 
                    <asp:customvalidator runat="server" id="BleedYIsNumberCustomValidator" display="None" 
                                                 clientvalidationfunction="ValidateBleedYIsNumber" 
                                                 ErrorMessage="Cut Marks: Y should be a non-negative real number."  
                                                 OnServerValidate="BleedYIsNumberCustomValidator_ServerValidate">
                    </asp:customvalidator>                                                                                        
		        </td>        		                                   
	        </tr>			    			    		 	    	    		    			    		    		    			    				    			    			    			    		
        </table>
        <asp:CustomValidator ID="CustomValidator1" runat="server" Display="None" EnableClientScript="False" />
    </div>
</div>

<telerik:RadCodeBlock ID="RadCodeBlock1" runat="server">
<script language="javascript" type="text/javascript">
Sys.Application.add_load(function() 
{
    OnLoadPrintProduction();
});

function SelectCustomSheetName(inSheetNameDropDown)
{
    var sheetNameDropDown = document.getElementById(inSheetNameDropDown);
    sheetNameDropDown.selectedIndex = sheetNameDropDown.options.length - 1;
}

function ChangeImpositionEnablement(inMainControlArray, inHiddenControlArray,  
                                    inCutMarksCheckBox, inSubControlArray, inSubHiddenControlArray,  
                                    inPageDimensionsControlArray)
{
    SaveHiddenValues(inMainControlArray, inHiddenControlArray);

    var disabled = !IsImpositionEnabled();
    ChangeEnablement(disabled, inMainControlArray);
    if (disabled)
        ChangeEnablement(disabled, inSubControlArray);
    else
        ChangeBleedEnablement(inCutMarksCheckBox, inSubControlArray, inSubHiddenControlArray);
    
    if ((!disabled) &&
        (document.getElementById('<%= DisablePageDimensions.ClientID %>').value == "1"))
        ChangeEnablement(true, inPageDimensionsControlArray);
    else
        ChangeEnablement(disabled, inPageDimensionsControlArray);
}

function ChangeBleedEnablement(inCutMarksCheckBox, inControlArray, 
                               inHiddenControlArray)
{
    SaveHiddenValues(inControlArray, inHiddenControlArray);
    
    disabled = !document.getElementById(inCutMarksCheckBox).checked;
    ChangeEnablement(disabled, inControlArray);
}

function ImpositionDivChangeVisibility(formatName, inImpositionDiv)
{
	if(formatName != 'PPML' && formatName != 'VIPP' && formatName != 'PS' && 
	   formatName != 'VPS' && formatName != 'PDF' && formatName != 'PDFVT1')
	{
		inImpositionDiv.style.display = 'none';
	    HandleImpositionEnablement();
    }
	else
		inImpositionDiv.style.display = 'block';
}

function ValidateSheetDimensions(source, arguments)
{
    var sheetWidth = document.getElementById('<%= SheetWidthTextBox.ClientID %>');
    var marginWidth = document.getElementById('<%= MarginWidthTextBox.ClientID %>');
    var sheetHeight = document.getElementById('<%= SheetHeightTextBox.ClientID %>');
    var marginHeight = document.getElementById('<%= MarginHeightTextBox.ClientID %>');
    
    if ((IsImpositionEnabled()) && 
        (sheetWidth.value.replace(/\s*/g,"") != "") &&
        (sheetHeight.value.replace(/\s*/g,"") != "") &&
        (marginWidth.value.replace(/\s*/g,"") != "") &&
        (marginHeight.value.replace(/\s*/g,"") != ""))
    {           
        if ((sheetWidth.value *1 <= marginWidth.value*2) || 
            (sheetHeight.value *1 <= marginHeight.value*2))
            arguments.IsValid = false;
        else
            arguments.IsValid = true;
    }
    else
        arguments.IsValid = true;
    
}

function PageAndSheetWidthCompare(source, arguments)
{
    var disablePageDimensions = document.getElementById('<%= DisablePageDimensions.ClientID %>');
    var sheetWidth = document.getElementById('<%= SheetWidthTextBox.ClientID %>');
    var pageWidth = document.getElementById('<%= PageWidthTextBox.ClientID %>');
    
    if ((IsImpositionEnabled()) && 
        (disablePageDimensions.value == "1") &&
        ((sheetWidth.value * 1) < (pageWidth.value *1) ))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function PageAndSheetHeightCompare(source, arguments)
{
    var disablePageDimensions = document.getElementById('<%= DisablePageDimensions.ClientID %>');
    var sheetHeight = document.getElementById('<%= SheetHeightTextBox.ClientID %>');
    var pageHeight = document.getElementById('<%= PageHeightTextBox.ClientID %>');
    
    if ((IsImpositionEnabled()) && 
        (disablePageDimensions.value == "1") &&    
        ((sheetHeight.value * 1) < (pageHeight.value * 1)))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateSheetWidthIsNumber(source, arguments)
{
    var sheetWidth = document.getElementById('<%= SheetWidthTextBox.ClientID %>');
    if ((IsImpositionEnabled()) && 
        (sheetWidth.value.replace(/\s*/g,"") != ""))
    {
        if (isPositiveFloat(sheetWidth.value))
            arguments.IsValid = true;
        else
            arguments.IsValid = false;
    }
    else
    {
        arguments.IsValid = true;
    }              
}

function ValidateSheetHeightIsNumber(source, arguments)
{
    var sheetHeight = document.getElementById('<%= SheetHeightTextBox.ClientID %>');
    if ((IsImpositionEnabled()) && 
        (sheetHeight.value.replace(/\s*/g,"") != ""))
    {
        if (isPositiveFloat(sheetHeight.value))
            arguments.IsValid = true;
        else
            arguments.IsValid = false;
    }
    else
    {
        arguments.IsValid = true;
    }    
}

function ValidateNupYIsNumber(source, arguments)
{
    var nupY = document.getElementById('<%= NUPYTextBox.ClientID %>');
    if ((IsImpositionEnabled()) && 
        (nupY.value.replace(/\s*/g,"") != ""))
    {
        if (isPositiveInteger(nupY.value))
            arguments.IsValid = true;
        else
            arguments.IsValid = false;
    }
    else
    {
        arguments.IsValid = true;
    }    
}

function ValidateNupXIsNumber(source, arguments)
{
    var nupX = document.getElementById('<%= NUPXTextBox.ClientID %>');
    if ((IsImpositionEnabled()) && 
        (nupX.value.replace(/\s*/g,"") != ""))
    {
        if (isPositiveInteger(nupX.value))
            arguments.IsValid = true;
        else
            arguments.IsValid = false;
    }
    else
    {
        arguments.IsValid = true;
    }    
}

function ValidateMarginWidthIsNumber(source, arguments)
{
    var marginWidth = document.getElementById('<%= MarginWidthTextBox.ClientID %>');
    if ((IsImpositionEnabled()) && 
        (marginWidth.value.replace(/\s*/g,"") != ""))
    {
        if (isNonNegativeFloat(marginWidth.value))
            arguments.IsValid = true;
        else
            arguments.IsValid = false;
    }
    else
    {
        arguments.IsValid = true;
    }              
}

function ValidateMarginHeightIsNumber(source, arguments)
{
    var marginHeight = document.getElementById('<%= MarginHeightTextBox.ClientID %>');
    if ((IsImpositionEnabled()) && 
        (marginHeight.value.replace(/\s*/g,"") != ""))
    {
        if (isNonNegativeFloat(marginHeight.value))
            arguments.IsValid = true;
        else
            arguments.IsValid = false;
    }
    else
    {
        arguments.IsValid = true;
    }              
}

function ValidateGapXIsNumber(source, arguments)
{
    var gapX = document.getElementById('<%= GapXTextBox.ClientID %>');
    if ((IsImpositionEnabled()) && 
        (gapX.value.replace(/\s*/g,"") != ""))
    {
        if (isNonNegativeFloat(gapX.value))
            arguments.IsValid = true;
        else
            arguments.IsValid = false;
    }
    else
    {
        arguments.IsValid = true;
    }              
}

function ValidateGapYIsNumber(source, arguments)
{
    var gapY = document.getElementById('<%= GapYTextBox.ClientID %>');
    if ((IsImpositionEnabled()) && 
        (gapY.value.replace(/\s*/g,"") != ""))
    {
        if (isNonNegativeFloat(gapY.value))
            arguments.IsValid = true;
        else
            arguments.IsValid = false;
    }
    else
    {
        arguments.IsValid = true;
    }              
}

function ValidateBleedYIsNumber(source, arguments)
{
    var cutMarks = document.getElementById('<%= CutMarksCheckBox.ClientID %>');
    var bleedY = document.getElementById('<%= BleedYTextBox.ClientID %>');
    if ((IsImpositionEnabled()) && 
        (cutMarks.checked) && 
        (bleedY.value.replace(/\s*/g,"") != ""))
    {
        if (isNonNegativeFloat(bleedY.value))
            arguments.IsValid = true;
        else
            arguments.IsValid = false;
    }
    else
    {
        arguments.IsValid = true;
    }              
}

function ValidateBleedXIsNumber(source, arguments)
{
    var cutMarks = document.getElementById('<%= CutMarksCheckBox.ClientID %>');
    var bleedX = document.getElementById('<%= BleedXTextBox.ClientID %>');
    if ((IsImpositionEnabled()) && 
        (cutMarks.checked) && 
        (bleedX.value.replace(/\s*/g,"") != ""))
    {
        if (isNonNegativeFloat(bleedX.value))
            arguments.IsValid = true;
        else
            arguments.IsValid = false;
    }
    else
    {
        arguments.IsValid = true;
    }              
}

function ValidateBleedXNotEmpty(source, arguments)
{
    var cutMarks = document.getElementById('<%= CutMarksCheckBox.ClientID %>');
    var bleedX = document.getElementById('<%= BleedXTextBox.ClientID %>');

    if ((IsImpositionEnabled()) && 
        (cutMarks.checked) && 
        (bleedX.value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateBleedYNotEmpty(source, arguments)
{
    var cutMarks = document.getElementById('<%= CutMarksCheckBox.ClientID %>');
    var bleedY = document.getElementById('<%= BleedYTextBox.ClientID %>');

    if ((IsImpositionEnabled()) && 
        (cutMarks.checked) && 
        (bleedY.value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}


function ValidatePageWidthIsNumber(source, arguments)
{
    var disablePageDimensions = document.getElementById('<%= DisablePageDimensions.ClientID %>');
    var pageWidth = document.getElementById('<%= PageWidthTextBox.ClientID %>');
    if ((IsImpositionEnabled()) && 
        (disablePageDimensions.value == "0") &&
        (pageWidth.value.replace(/\s*/g,"") != ""))
    {
        if (isPositiveFloat(pageWidth.value))
            arguments.IsValid = true;
        else
            arguments.IsValid = false;
    }            
    else
    {
        arguments.IsValid = true;
    }              
}

function ValidatePageHeightIsNumber(source, arguments)
{
    var disablePageDimensions = document.getElementById('<%= DisablePageDimensions.ClientID %>');
    var pageHeight = document.getElementById('<%= PageHeightTextBox.ClientID %>');
    if ((IsImpositionEnabled()) && 
        (disablePageDimensions.value == "0") &&
        (pageHeight.value.replace(/\s*/g,"") != ""))
    {
        if (isPositiveFloat(pageHeight.value))
            arguments.IsValid = true;
        else
            arguments.IsValid = false;
    }
    else
    {
        arguments.IsValid = true;
    }    
}

function ValidatePageAndBleedDimensions(source, arguments)
{
    var disablePageDimensions = document.getElementById('<%= DisablePageDimensions.ClientID %>');
    var pageWidth = document.getElementById('<%= PageWidthTextBox.ClientID %>');
    var pageHeight = document.getElementById('<%= PageHeightTextBox.ClientID %>');
    var bleedX = document.getElementById('<%= BleedXTextBox.ClientID %>');
    var bleedY = document.getElementById('<%= BleedYTextBox.ClientID %>');
    var cutMarks = document.getElementById('<%= CutMarksCheckBox.ClientID %>');

    if ((IsImpositionEnabled()) && 
        (disablePageDimensions.value == "1") &&    
        (pageWidth.value.replace(/\s*/g,"") != "") && 
        (pageHeight.value.replace(/\s*/g,"") != "") &&
        cutMarks.checked)
    {
        if (((pageWidth.value*1) < (bleedX.value*2)) || 
            ((pageHeight.value*1) < (bleedY.value*2)))
            arguments.IsValid = false;
        else
            arguments.IsValid = true;
    }
    else
    {
        arguments.IsValid = true;
    }
}

function ValidatePageDimensions(source, arguments)
{
    var pageWidth = document.getElementById('<%= PageWidthTextBox.ClientID %>');
    var pageHeight = document.getElementById('<%= PageHeightTextBox.ClientID %>');

    var pageWidthValue = pageWidth.value;
    var pageHeightValue = pageHeight.value;
    
    if ((IsImpositionEnabled()) && 
        (((pageWidthValue.replace(/\s*/g,"") != "" && isPositiveFloat(pageWidthValue)) && (pageHeightValue.replace(/\s*/g,"") == "")) ||
        ((pageWidthValue.replace(/\s*/g,"") == "") && (pageHeightValue.replace(/\s*/g,"") != "" && isPositiveFloat(pageHeightValue)))))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateSheetHeightNotEmpty(source, arguments)
{
    var sheetHeight = document.getElementById('<%= SheetHeightTextBox.ClientID %>');

    if ((IsImpositionEnabled()) && 
        (sheetHeight.value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateSheetWidthNotEmpty(source, arguments)
{
    var sheetWidth = document.getElementById('<%= SheetWidthTextBox.ClientID %>');

    if ((IsImpositionEnabled()) && 
        (sheetWidth.value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateMarginWidthNotEmpty(source, arguments)
{
    var marginWidth = document.getElementById('<%= MarginWidthTextBox.ClientID %>');

    if ((IsImpositionEnabled()) && 
        (marginWidth.value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateMarginHeightNotEmpty(source, arguments)
{
    var marginHeight = document.getElementById('<%= MarginHeightTextBox.ClientID %>');

    if ((IsImpositionEnabled()) && 
        (marginHeight.value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateGapXNotEmpty(source, arguments)
{
    var gapX = document.getElementById('<%= GapXTextBox.ClientID %>');

    if ((IsImpositionEnabled()) && 
        (gapX.value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateGapYNotEmpty(source, arguments)
{
    var gapY = document.getElementById('<%= GapYTextBox.ClientID %>');

    if ((IsImpositionEnabled()) && 
        (gapY.value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateNUPXNotEmpty(source, arguments)
{
    var nupX = document.getElementById('<%= NUPXTextBox.ClientID %>');

    if ((IsImpositionEnabled()) && 
        (nupX.value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateNUPYNotEmpty(source, arguments)
{
    var cutMarksCheckBox = document.getElementById('<%= CutMarksCheckBox.ClientID %>');
    var nupY = document.getElementById('<%= NUPYTextBox.ClientID %>');

    if ((IsImpositionEnabled()) && 
        (cutMarksCheckBox.checked) &&  
        (nupY.value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function BleedXRequiredCustomValidator(source, arguments)
{
    var cutMarksCheckBox = document.getElementById('<%= CutMarksCheckBox.ClientID %>');
    var bleedX = document.getElementById('<%= BleedXTextBox.ClientID %>');

    if ((IsImpositionEnabled()) &&
        (cutMarksCheckBox.checked) &&  
        (bleedX.value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function BleedYRequiredCustomValidator(source, arguments)
{
    var bleedY = document.getElementById('<%= BleedYTextBox.ClientID %>');

    if ((IsImpositionEnabled()) && 
        (bleedY.value.replace(/\s*/g,"") == ""))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}


function ValidateImpositionWithSeparateContent(source, arguments)
{
    var separateContent = document.getElementById('<%= PDFMultiSingleClientID %>');

    if ((IsImpositionEnabled()) && 
        (separateContent != null) && 
        (separateContent.checked))
        arguments.IsValid = false;
    else
        arguments.IsValid = true;
}

function ValidateCalculateParameters(inValidatorArray)
{
    var isValid = true;
    for (var i = 0 ; i < inValidatorArray.length ; ++i)
    {
        validator = document.getElementById(inValidatorArray[i]);
        if (validator != null)
        {
            ValidatorValidate(validator);
            isValid = isValid && validator['isvalid'];
        }
    }
    isValid = ValidateBleed() && isValid;
    if (!isValid)
    {
        ValidationSummaryOnSubmit();
        return false;
    }
    else
        return true;
}

function <%=this.ClientID %>_OnChangeMeasurementUnit(inControlArray, inHiddenControlArray)
{
    SaveHiddenValues(inControlArray, inHiddenControlArray);
    $('#<%= Imposition_ChangeMeasureButton.ClientID %>').click();
}

function <%=this.ClientID %>_ValidateOneDocumentPerSheet()
{
    var useImposition = IsImpositionEnabled();
    var txtNUPX = document.getElementById('<%= NUPXTextBox.ClientID %>');
    var txtNUPY = document.getElementById('<%= NUPYTextBox.ClientID %>');
    
    if (!useImposition || !txtNUPX || !txtNUPY)
        return;
    
    if (useImposition && txtNUPX.value == '1' && txtNUPY.value == '1')
        AddConfirmationMessage('The Imposition options will print one document per sheet.');
}

function IsImpositionEnabled()
{
    return ($('#<%= ImpositionTemplateDropDownList.ClientID %> option:selected').val() !== "1");
}

function OnClientclose(sender, eventArgs)
{
    window.setTimeout(RunJsFunctionsOnCloseRadWindow, 50);
}
</script>
</telerik:RadCodeBlock>

<telerik:RadAjaxManagerProxy ID="RadAjaxManagerProxy1" runat="server">
    <AjaxSettings>
        <telerik:AjaxSetting AjaxControlID="SheetNameDropDownList">
            <UpdatedControls>
                <telerik:AjaxUpdatedControl ControlID="ImpositionVisibilityDiv"></telerik:AjaxUpdatedControl>
            </UpdatedControls>
        </telerik:AjaxSetting>
        <telerik:AjaxSetting AjaxControlID="CalculateButton">
            <UpdatedControls>
                <telerik:AjaxUpdatedControl ControlID="ImpositionVisibilityDiv"></telerik:AjaxUpdatedControl>
            </UpdatedControls>
        </telerik:AjaxSetting>
        <telerik:AjaxSetting AjaxControlID="Imposition_ChangeMeasureButton">
            <UpdatedControls>
                <telerik:AjaxUpdatedControl ControlID="ImpositionVisibilityDiv"></telerik:AjaxUpdatedControl>
            </UpdatedControls>
        </telerik:AjaxSetting>
    </AjaxSettings>
</telerik:RadAjaxManagerProxy>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                           