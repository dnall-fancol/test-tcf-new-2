<%@ control language="C#" autoeventwireup="true" inherits="UIControls_TopBlueDiv, App_Web_topbluediv.ascx.ccb98de5" %>
<%@ Register Assembly="XMPWebCustomControls" Namespace="XMPWebCustomControls" TagPrefix="xmp" %>
<div id="TopBlueDiv" runat="server" class="TopBlueDiv">
    <div style="float:left;" class="sectionHead">
        <asp:Label ID="TitleLabel" runat="server" class="paddingLeft_5" ></asp:Label>
    </div>
    <div style="float:right;">
        <div id="pnlCloseDialog" runat="server" visible="false">
            <asp:ImageButton ID="CloseWindowImageButton" runat="server" CausesValidation="False" 
                ImageUrl="/XMPieDashboard/Images/close-button.png" style="padding-top:5px;" 
                ImageAlign="Middle" OnClick="CloseWindowImageButton_Click"/>
            <asp:Label ID="Label1" runat="server"></asp:Label>
        </div>
        <div id="pnlShowTests" runat="server" visible="false">
            <asp:CheckBox ID="ShowTestsCheckBox" runat="server" OnCheckedChanged="ShowTestsCheckBox_CheckedChanged" AutoPostBack="True" />
            <asp:Label ID="ShowTestLabel" runat="server" Text="Show Tests" CssClass="formtext" style="padding-right:15px;"></asp:Label>
        </div>
        <div id="pnlCreditStatus" runat="server" class="CreditStatusDiv">
            <input type="hidden" id="hfJSONCreditStatus" runat="server" class="hfJSONCreditStatus" value="" />
            <input type="hidden" id="hfCreditStatusAutoRefreshIntervalInSeconds" value="<%= CreditStatusAutoRefreshIntervalInSeconds %>" />
            <input type="hidden" id="hfCreditOverallStatus" />
            <input type="hidden" id="hfEmailUsageStatus" />
            <input type="hidden" id="hfPortUsageStatus" />
            <input type="hidden" id="hfEmailUsageGeneralStatus" />
            <input type="hidden" id="hfPortUsageGeneralStatus" />
            <input type="hidden" id="hfRURLMaxUsedOverage" value="0" />
            <input type="hidden" id="hfRefreshCreditStatus" value="1" />
            <input type="hidden" id="hfSelectedCreditTab" runat="server" class="hfSelectedCreditTab" value="0" />
            <input type="hidden" id="hfIsXMS" runat="server" class="hfIsXMS" value="0" />
            <div id="CreditStatusLinkDiv" class="CreditStatusLinkDiv_HiddenContent">
                <img alt="" id="imgCreditOverallStatus" runat="server" visible="false" src="../Images/ProductionStatus/ok_18_18.png" width="18" height="18" class="Image imgCreditOverallStatus paddingLeft_5"  />
                <a id="aCreditStatus" href="javascript:void();" class="CreditStatusLink_HiddenContent">Credit Status</a>
            </div>
            <div id="CreditBlockingDiv" class="CreditBlockingDiv"></div>
            <div id="CreditContentDiv" class="CreditContentDiv" style="overflow:hidden;">
                <div id="CreditContentBannerDiv">
                    <div class="CreditStatusLinkDiv_VisibleContent">
                        <img alt="" id="img1" runat="server" visible="true" src="../Images/ProductionStatus/ok_18_18.png" width="18" height="18" class="Image imgCreditOverallStatus" style="padding-left:5px;" />
                        <a id="aCreditStatusVisible"  class="CreditStatusLink_VisibleContent">Credit Status</a>
                    </div>
                </div>
                <div class="CreditContentBackground">
                    <div id="CreditContentTopDiv" class="CreditContentTopDiv">
                        <span class="BoldText">Credit Status</span>
                        <input type="button" id="btnRefreshCreditStatus" value="Refresh Status" class="CreditRefreshStatusButton"  onmouseover="changeButton(this, 'CreditRefreshStatusButtonOver')" onmouseout="changeButton(this, 'CreditRefreshStatusButton')" />
                    </div>
                    <div style="clear:both;">
                        <div id="CreditContentLeftDiv" class="CreditContentLeftDiv">
                            <div id="CreditHideTabBorderDiv" class="CreditHideTabBorderDiv"></div>
                            <div id="EmailCreditTab" class="CreditTab CreditTabSelected">
                                <img alt="" id="imgEmailStatusMedium" src="../Images/ProductionStatus/ok_24_24.png" width="24" height="24" class="Image" style="padding-left:5px;" />
                                <a id="aEmailCredit" href="javascript:void(0);">Email Credits</a>
                            </div>
                            <div id="RURLBandwidthTab" class="CreditTab CreditTabUnSelected">
                                <img alt="" id="imgRURLStatusMedium" src="../Images/ProductionStatus/ok_24_24.png" width="24" height="24" class="Image" style="padding-left:5px;" />
                                <a id="aRURLBandwidth" href="javascript:void(0);">RURL Credits</a>
                            </div>
                            <div style="position:absolute; bottom:0; left:0px; height:25px; padding-left:44px; padding-bottom:20px;">
                                <input type="button" id="btnCloseCreditStatus" value="Close" class="CreditCloseButton" onmouseover="changeButton(this, 'CreditCloseButtonOver')" onmouseout="changeButton(this, 'CreditCloseButton')" />
                            </div>
                        </div>
                        <div id="CreditContentMiddleDiv" class="CreditContentMiddleDiv">
                            <div style="padding-left:38px;">
                                <div id="EmailCreditDiv" class="EmailCredit" style="display:none;">
                                    <div id="EmailCreditHeaderDiv" class="CreditHeaderDiv EmailCredit">
                                        <img alt="" id="imgEmailCreditStatusLarge" src="../Images/ProductionStatus/ok_40_40.png" width="40" height="40" class="Image" />
                                        <span class="Header">Email Credits</span>
                                    </div>
                                    <div class="Text CreditContentLoading">Loading...</div>
                                    <div id="EmailErrorDiv" class="CreditErrorDiv"> 
                                        <div class="Top">
                                            <div class="TitleBackground">
                                                <img alt="Email credits error" src="../Images/ProductionStatus/error_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header ErrorText">Email Credits Error</span>
                                            </div> 
                                            <div class="Wave"></div>
                                        </div> 
                                        <div class="Content">
                                        <div class="RedBoldText">
                                            Credit verification failed. Email sending may be disabled at this time.
                                        </div>
                                        <div class="Text" style="padding-top:5px;">
                                            Try again later. If error still occurs contact your system administrator.
                                        </div>
                                        </div>
                                    </div>
                                    <div id="EmailEndOfTermErrorDiv" class="CreditErrorDiv"> 
                                        <div class="Top">
                                            <div class="TitleBackground">
                                                <img alt="End Of Term" src="../Images/ProductionStatus/error_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header ErrorText">End Of Term</span>
                                            </div> 
                                            <div class="Wave"></div>
                                        </div> 
                                        <div class="Content">
                                        <div class="RedBoldText">
                                            Your XMPie Email Service subscription period has ended.
                                        </div>
                                        <div class="Text" style="padding-top:5px;">
                                            In order to send emails via the Email Service you need to purchase a new subscription plan.
                                        </div>
                                        </div>
                                    </div>
                                    <div id="EmailOverageErrorDiv" class="CreditErrorDiv"> 
                                        <div class="Top">
                                            <div class="TitleBackground">
                                                <img alt="Overage error" src="../Images/ProductionStatus/error_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header ErrorText">Overage Limit Reached</span>
                                            </div>
                                        
	                                        <div class="Wave"></div>
                                        </div>
                                        <div class="Content">  
                                            <div class="Text">
                                                You have sent 
                                                <span class="lblEmailUsedOverage"></span>
                                                <!--[if IE 7]>&nbsp;<![endif]-->email messages beyond the purchased credits.
                                                <a href="javascript:void(0);" class="SeeDetails Link EmailSeeDetails">See details</a>
                                            </div> 
                                            <div class="RedBoldText" style="padding-top:10px; padding-bottom:10px;">
                                                This overage must be paid immediately.<br />
                                                Email sending is disabled.
                                            </div>
                                            <%--<div>
                                                <span class="RedBoldText">Note: </span>
                                                <span class="Text">The email overage limit was reached due to</span>
                                                <span class="RedBoldText">on-demand emails</span><br />
                                                <span class="Text">(probably due to referral emails in a viral web campaign).</span>
                                            </div>--%>
                                            <div style="margin-top:25px;">
                                                <input type="button" value="Buy additional email credits" class="CreditWideButton btnBuyEmailAdditionalCredits" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
                                            </div>
                                        </div>
                                    </div>
                                    <div id="EmailPeriodicErrorDiv" class="CreditErrorDiv">
                                        <div class="Top ">
                                        <div class=" TitleBackground">
                                            <img alt="Periodic error" src="../Images/ProductionStatus/error_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                            <span class="Header ErrorText" style="vertical-align:middle;">Periodic Payment Overdue</span>
                                        </div>
	                                    <div class="Wave"></div>
                                        </div>
                                        <div class="Content">
                                        
                                              
                                            <div class="RedBoldText" style="padding-top:10px; padding-bottom:10px;">
                                                Please pay periodic charge. Email sending is disabled at this time.
                                            </div>
                                            <div style="padding-top:20px;">
                                                <input type="button" value="Pay periodic charge" class="CreditWideButton btnPayEmailPeriodicCharge" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
                                            </div>
                                            
                                        </div>    
                                    </div>
                                    <div id="EmailOverageWarningDiv" class="CreditWarningDiv">
                                        <div class="Top" >
                                            <div class="TitleBackground">
                                                <img alt="Overage warning" src="../Images/ProductionStatus/warning_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header WarningText">Overage Warning</span>
                                            </div>
                                            <div class="Wave" ></div>
                                        </div>
                                        <div class="Content">
                                            <div class="Text">
                                                <span>You have sent</span>
                                                <span class="lblEmailUsedOverage"></span>
                                                <span><!--[if IE 7]>&nbsp;<![endif]-->email messages beyond the purchased credits</span>
                                                <a href="javascript:void(0);" class="SeeDetails Link EmailSeeDetails">See details</a><br />
                                                <span>The overage charge is added to the next periodic payment. It should be paid before</span>
                                                <span id="lblEmailNextPeriodPaymentDate"></span>
                                                <span>.</span>
                                            </div>
                                            <div style="padding-top: 10px; padding-bottom:10px;">
                                                <input type="button" value="Buy additional email credits" class="CreditWideButton btnBuyEmailAdditionalCredits" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
                                            </div>
                                            <div class="Text">
                                                <span>Up to</span>
                                                <span id="lblEmailRemainingOverage"></span> 
                                                <span><!--[if IE 7]>&nbsp;<![endif]-->email messages may still be sent at this time. This is your 
                                                <a href="javascript:void(0);" class="Link EmailPlanDetails" style="font-size:10pt;">plan's</a> overage allowance.</span><br />
                                                <span class="RedBoldText">Email sending will be disabled if the overage limit is reached.</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="EmailPeriodicWarningDiv" class="CreditWarningDiv">
                                        <div class="Top">        
                                            <div class="TitleBackground">
                                                <img alt="Periodic warning" src="../Images/ProductionStatus/warning_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header WarningText">Periodic Payment Due</span>
                                            </div>
	                                        <div class="Wave"></div>
                                        </div>
                                        <div class="Content">                                           
                                            <div class="Text">
                                                Periodic payment is due by 
                                                <span id="lblEmailPaymentDate"></span>
                                                <span>.</span><br />
                                                Payment include overage charge (if occurred) in pervious period.
                                            </div>
                                            <div style="padding-top:10px;">
                                                <input type="button" value="Pay periodic payments" class="CreditWideButton btnPayEmailPeriodicCharge" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
                                            </div>
                                        </div>
                                    </div>
                                    <div id="EmailEndOfTermWarningDiv" class="CreditErrorDiv"> 
                                        <div class="Top">
                                            <div class="TitleBackground">
                                                <img alt="End Of Term" src="../Images/ProductionStatus/warning_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header WarningText">End Of Term Warning</span>
                                            </div> 
                                            <div class="Wave"></div>
                                        </div> 
                                        <div class="Content">
                                        <div class="Text">
                                            Your XMPie Email Service subscription will end by 
                                            <span id="lblSubscriptionEndDate"></span>.
                                        </div>
                                        <div class="Text" style="padding-top:5px;">
                                            In order to continue sending emails via the Email Service, please renew your subscription plan.
                                        </div>
                                        </div>
                                    </div>
                                    <div id="RemainingEmailsDiv" style="line-height:12pt;">
                                        <div>
                                            <span class="Header BlueText">Remaining Emails:</span>
                                            <span id="lblRemainingEmails" class="Text"></span>
                                            <a href="javascript:void(0);" class="SeeDetails Link EmailSeeDetails">See details</a>
                                        </div>
                                        <div id="RemainingEmailsBuyCreditsDiv" style="padding-top:10px; padding-bottom:15px; display:none;">
                                            <input type="button" value="Buy additional email credits" class="CreditWideButton btnBuyEmailAdditionalCredits" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
                                        </div>
                                        <div class="Text" style="padding-top:10px;">
                                            <span>Reset to</span>
                                            <span id="lblEmailPrepaid"></span>
                                            <span><!--[if IE 7]>&nbsp;<![endif]-->on</span>
                                            <span id="lblEmailNextPeriodActivationDate"></span>
                                        </div>
                                       <%--<div class="Text">
                                            Remaining credits will be rolled over to the next period according to the plan.
                                        </div>--%>
                                    </div>
                                    <div id="EmailNotInitDiv">
                                        <div>
                                            <span class="Header NotInitText">Emails Credit: </span>
                                            <span class="Text">Not Initialized</span>
                                        </div>
                                        <div class="Text">
                                            Email sending is disabled till a subscription is purchased and activated. <br />
                                            Activate the Email credits via Delivery Provider screen in the Settings section.
                                        </div>
                                    </div>
                                    <div id="AccountExpirationErrorDiv" class="AccountExpirationErrorDiv CreditErrorDiv" style="padding-top:10px; display:none;">
                                        <div class="Top">
                                            <div class="TitleBackground">
                                                <img alt="Expiration error" src="../Images/ProductionStatus/error_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header ErrorText">Account Annual Charge Overdue</span>
                                            </div>
	                                        <div class="Wave"></div>
                                        </div>
                                        <div class="Content">  
                                            <div>
                                                <span class="Header BlueText">Delivery Provider:</span>
                                                <span class="lblDeliveryProviderName Text"></span>
                                            </div>
                                            <div style="padding-top:5px;">
                                                <span class="Header BlueText">License:</span>
                                                <span class="lblLicenseKey Text"></span>
                                            </div>
                                            <div class="Text" style="padding-top:10px;">
                                                This account expired on <span class="lblExpirationDate"></span>.<br />
                                                The account will be deleted completely one month after the expiration date. <br />
                                                To continue using this account for another year, please pay the annual charge.
                                            </div>
                                            <div style="margin-top:25px;">
                                                <input type="button" value="Pay account's annual charge" class="CreditWideButton btnPayAccountAnnualCharge" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
                                            </div>
                                        </div>
                                    </div>
                                    <div id="AccountExpirationWarningDiv" class="AccountExpirationWarningDiv CreditWarningDiv" style="padding-top:10px; display:none;">
                                        <div class="Top">
                                            <div class="TitleBackground">
                                                <img alt="Expiration warning" src="../Images/ProductionStatus/warning_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header WarningText">Account Annual Charge Due</span>
                                            </div>
	                                        <div class="Wave"></div>
                                        </div>
                                        <div class="Content">  
                                            <div>
                                                <span class="Header BlueText">Delivery Provider:</span>
                                                <span class="lblDeliveryProviderName Text"></span>
                                            </div>
                                            <div style="padding-top:5px;">
                                                <span class="Header BlueText">License:</span>
                                                <span class="lblLicenseKey Text"></span>
                                            </div>
                                            <div class="Text" style="padding-top:10px;">
                                                This account expired on <span class="lblExpirationDate"></span>.<br />
                                                To continue using this account for another year, please pay the annual charge. 
                                            </div>
                                            <div style="margin-top:25px;">
                                                <input type="button" value="Pay account's annual charge" class="CreditWideButton btnPayAccountAnnualCharge" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div id="RURLBandwidthDiv" class="RURLBandwidth" style="display:none;">
                                    <div id="RURLBandwidthHeaderDiv" class="CreditHeaderDiv RURLBandwidth">
                                        <img alt="" id="imgRURLCreditStatusLarge" src="../Images/ProductionStatus/ok_40_40.png" width="40" height="40" class="Image" />
                                        <span class="Header">RURL Credits</span>
                                        <span style="padding-bottom:5px;">
                                            <xmp:InfoPopup runat="server" Text="RURL Credits represent the number of live RURLs across all active campaigns." ButtonImageUrl="../Images/ProductionStatus/question_mark_icon.gif"></xmp:InfoPopup>
                                        </span>
                                    </div>
                                    <div class="Text CreditContentLoading">Loading...</div>
                                    <div id="RURLErrorDiv" class="CreditErrorDiv">
                                         <div class="Top ">
                                         
                                            <div class="TitleBackground" >
                                                <img alt="RURL Credits Error" src="../Images/ProductionStatus/error_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header ErrorText">RURL Credits Error</span>
                                            </div>
	                                        <div class="Wave"></div>
                                        </div>
                                        <div class="Content">
                                            <div class="Text">
                                                Try again later. If error still occurs contact your system administrator.
                                            </div>                                            
                                        </div>     
                                    </div>
                                    <div id="RURLOverageErrorDiv" class="CreditErrorDiv">
			                            <div class="Top">                                     
                                            <div class="TitleBackground">
                                                <img alt="Overage error" src="../Images/ProductionStatus/error_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header ErrorText">Overage Limit Reached</span>
                                            </div>
				                            <div class="Wave"></div>
			                            </div>
			                            <div class="Content">
                                            <div class="Text" style="margin-top:10px;">
                                                RURL Credit usage  
                                                <span class="lblRURLUsedOverage"></span>
                                                <!--[if IE 7]>&nbsp;<![endif]-->RURLs beyond the purchased credits.
                                                <a href="javascript:void(0);" class="SeeDetails Link RurlSeeDetails">See details</a>
                                            </div> 
                                            <div class="RedBoldText" style="margin-top:10px; margin-bottom:10px;">
                                                This overage must be paid immediately.<br />
                                                Joining current web campaigns & creating new campaigns may be disabled.
                                            </div>
                                            <div>
                                                <span class="RedBoldText">Note: </span>
                                                <span class="Text">The RURL Credits overage limit was reached (probably due to</span>
                                                <span class="RedBoldText">joining responses</span>
                                                <span class="Text">,<br />e.g. responses of users who joined to campaigns in a viral web campaign).</span>
                                            </div>
                                            <div style="margin-top:25px;">
                                                <input type="button" value="Buy additional RURL Credits" class="CreditWideButton btnBuyRURLAdditionalCredits" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
                                                <span class="Text" style="padding-left:10px; padding-right:10px;">or</span>
                                                <input type="button" value="Tear-down unneeded sites" class="CreditWideButton btnTearDownSites" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" /><br />
                                            </div>
                                            <div class="SmallText" style="padding-left:260px;">
                                                (Delete unneeded RURLs from ports)
                                            </div>
			                            </div>                                            
                                    </div>
                                    <div id="RURLPeriodicErrorDiv" class="CreditErrorDiv">
                                        <div class="Top" >
                                            <div class="TitleBackground" >
                                                <img alt="Periodic error" src="../Images/ProductionStatus/error_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header ErrorText">Periodic Payment Overdue</span>
                                            </div><div class="Wave"></div>
                                        </div>
                                        <div class="Content">  
                                            <div class="RedBoldText" style="padding-top:10px; padding-bottom:10px;">
                                                Please pay periodic charge. Joining current web campaigns & creating new campaigns may be blocked.
                                            </div>
                                            <div style="padding-top:10px;">
                                                <input type="button" value="Pay periodic charge" class="CreditWideButton btnPayRURLPeriodicCharge" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
                                            </div>
                                        </div>
                                    </div>
                                    <div id="RURLOverageWarningDiv" class="CreditWarningDiv">
                                        <div class="Top">
                                            <div class="TitleBackground">
                                                <img alt="Overage warning" src="../Images/ProductionStatus/warning_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header WarningText">Overage Warning</span>
                                            </div><div class="Wave"></div>
                                        </div>
                                        <div class="Content">
                                            <div class="Text">
                                            <span>Current RURL usage exceeds by</span>
                                            <span class="lblRURLUsedOverage"></span>
                                            <span><!--[if IE 7]>&nbsp;<![endif]-->beyond your plan's credit.</span>
                                            <a href="javascript:void(0);" class="SeeDetails Link RurlSeeDetails">See details</a><br />
                                            <span>The overage charge is added to the next periodic payment. It should be paid before</span>
                                            <span class="lblRURLNextPeriodPaymentDate"></span>
                                            <span>.</span>
                                        </div>
                                            <div style="padding-top: 10px; padding-bottom:10px;">
                                            <input type="button" value="Buy additional RURL Credits" class="CreditWideButton btnBuyEmailAdditionalCredits" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
                                        </div>
                                            <div class="Text">
                                            <span>Up to</span>
                                            <span id="lblRURLRemainingOverage"></span>
                                            <span><!--[if IE 7]>&nbsp;<![endif]-->RURLs may still be added to your campaigns at this time. <br />
                                                This is your <a href="javascript:void(0);" class="Link RurlPlanDetails" style="font-size:10pt;">plan's</a> credits overage allowance.<br />
                                            </span>   
                                        </div>
                                            <div class="RedBoldText">
                                            Joining current web campaigns & creating new campaigns will be blocked if the overage limit<br />is reached.
                                        </div>
                                        </div>
                                    </div>
                                    <div id="RURLPeriodicWarningDiv" class="CreditWarningDiv">
									    <div class="Top">
                                            <div class="TitleBackground">
                                                <img alt="Periodic warning" src="../Images/ProductionStatus/warning_24_24.png" width="24" height="24" class="Image" style="padding-bottom:5px;" />
                                                <span class="Header WarningText">Periodic Payment Due</span>
                                            </div>
										    <div class="Wave"></div>
									    </div>
									    <div class="Content">
                                            <div class="Text">
                                                Periodic payment is due by
                                                <span id="lblRURLPaymentDate"></span>
                                                <span>.</span><br />
                                                Payment include overage charge (if occurred) in pervious period.
                                            </div>
                                            <div style="padding-top:10px;">
                                                <input type="button" value="Pay periodic payments" class="CreditWideButton btnPayRURLPeriodicCharge" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
                                            </div>
									    </div>
                                    </div>
                                    <div id="RemainingRURLsDiv" style="line-height:12pt;">
                                        <div>
                                            <span class="Header BlueText">Recommended Maximum Capacity:</span>
                                            <span id="lblRURLPrepaid" class="Text"></span>
                                            <span class="Text"><!--[if IE 7]>&nbsp;<![endif]-->RURLs</span>
                                        </div>
                                        <div style="padding-top:5px;">
                                            <span class="Header BlueText">Current Capacity Usage:</span>
                                            <span id="lblUsedRURLs" class="Text"></span>
                                            <span class="Text"><!--[if IE 7]>&nbsp;<![endif]-->RURLs</span>
                                        </div>
<%--                                        <div>
                                            <span class="Header BlueText">Remaining RURL Credits:</span>
                                            <span id="lblRemainingRURLs" class="Text"></span>
                                            <span><!--[if IE 7]>&nbsp;<![endif]-->RURLs</span>
                                            <a href="javascript:void(0);" class="SeeDetails Link RurlSeeDetails">See details</a>
                                        </div>
                                        <div id="RemainingRURLsBuyCreditsDiv" style="padding-top:10px; padding-bottom:10px;">
                                            <input type="button" value="Buy additional RURL Credits" class="CreditWideButton btnBuyRURLAdditionalCredits" onmouseover="changeButton(this, 'CreditWideButtonOver')" onmouseout="changeButton(this, 'CreditWideButton')" />
                                        </div>
                                        <div id="RURLMaxUsedOverageNoteDiv" style="padding-top:15px;">
                                            <span class="RedBoldText">Note:</span>
                                            <span class="Text">Previously, during this plan period, you exceeded your plan’s credits by</span>
                                            <span id="lblRURLMaxUsedOverage" class="Text"></span> 
                                            <span class="Text"><!--[if IE 7]>&nbsp;<![endif]-->RURLs.</span><br />
                                            <span class="Text">The overage charge is added to the next periodic payment. It should be paid before</span>
                                            <span class="lblRURLNextPeriodPaymentDate Text"></span>
                                            <span>.</span>
                                        </div>--%>
                                    </div>
                                    <div id="RURLNotInitDiv">
                                        <div>
                                            <span class="Header NotInitText">RURL credit:</span>
                                            <span class="Text">Not Initialized</span>
                                        </div>
                                        <div class="Text">
                                            Web site creation is disabled till a subscription is purchased and activated. <br />
                                            Activate the Response URL credit via Delivery Provider screen in the Settings section.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div id="BlockingAllDiv" class="BlockingAllDiv"></div>
            <div id="RefreshStatusProgressDialogDiv" class="DestroyDialogPanel" style="overflow:hidden;">      
                <div id="RefreshStatusProgressDiv" class="CreditDialogDiv" style="width:100%;display:none;">
                    <div class="CreditDialogContent">
                        <div class="LoadingDisplay" >
                            <div><img src="../Images/ajax-loader.gif" alt="Refresh Status" /></div>
                            <div style="padding-top:20px;">Refreshing Status</div>
                        </div>
                        <div class="NoteDiv" >
                            <span class="SmallText8">
                                Refreshing status may take seconds... To stop the refresh operation and return to the
                                uProduce server activities, click the 'Cancel refresh' button.
                            </span>
                        </div>
                        <div class="ButtonsContainer" style="margin-top:10px;">
                            <div style="float:right; margin-right:10px; margin-top:15px;padding-bottom:13px;">
                                <input type="button" id="btnCancelRefreshStatus" value="Cancel Refresh" class="CreditCancelRefreshButton" onmouseover="changeButton(this, 'CreditCancelRefreshButtonOver')" onmouseout="changeButton(this, 'CreditCancelRefreshButton')" />
                            </div>
                        </div>
                    </div>
                </div>
            </div> 
        </div>
    </div>
</div>

<script type="text/javascript" language="javascript">
$(document).ready(function()
{
    var showCreditStatus = "<%= ShowCreditStatus %>";
    if (showCreditStatus.toLowerCase() == "true")
        InitCreditStatus();
});
</script>


                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   