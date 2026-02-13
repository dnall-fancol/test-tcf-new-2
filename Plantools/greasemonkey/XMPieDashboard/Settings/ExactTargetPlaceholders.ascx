<%@ control language="C#" autoeventwireup="true" inherits="Settings_ExactTargetPlaceholders, App_Web_exacttargetplaceholders.ascx.f634c32f" %>

<style type="text/css">
    .ETPlaceholderDiv
    {
    	clear:both;
    	padding-top:5px;
    }
    
    .ETPlaceholderTitleDiv
    {
    	float:left; 
    	width:140px;
    }
    
    .ETPlaceholderValueDiv
    {
    	float:left; 
    	width:230px;
    }
    
    .ETPlaceholderAdorDiv
    {
    	float:left;
    }
</style>

<div style="margin-top:20px; padding-left:10px;">
    <div class="form-prompt">Placeholders Settings</div>
    <div class="formtext" style="margin-top:10px; line-height:15px;">
        The values set below will be used to verify that commercial emails contain data required by<br />the U.S. Federal CAN-SPAM Act and similar anti-spam laws in other countries.  Check your country’s regulations.<br />
        The values will be read from the Email Service Provider.<br />
        The values can be used or overwritten at the <b>account and campaign level.</b>
    </div>
    <div class="form-prompt" style="margin-top:15px;">Physical Address</div>
    <div style=" padding-left:30px; margin-top:5px;">
        <div class="ETPlaceholderDiv">
            <div class="form-prompt ETPlaceholderTitleDiv">Business Name:</div>
            <div class="formtext ETPlaceholderValueDiv">%%member_busname%%</div>
            <div class="OptOutADORLabel ETPlaceholderAdorDiv">(Set to ADOR XMPie.Email.Sender.BusinessName)</div>
        </div>
        <div class="ETPlaceholderDiv">
            <div class="form-prompt ETPlaceholderTitleDiv">Address:</div>
            <div class="formtext ETPlaceholderValueDiv">%%member_addr%%</div>
            <div class="OptOutADORLabel ETPlaceholderAdorDiv">(Set to ADOR XMPie.Email.Sender.Address)</div>
        </div>
        <div class="ETPlaceholderDiv">
            <div class="form-prompt ETPlaceholderTitleDiv">City:</div>
            <div class="formtext ETPlaceholderValueDiv">%%member_city%%</div>
            <div class="OptOutADORLabel ETPlaceholderAdorDiv">(Set to ADOR XMPie.Email.Sender.City)</div>
        </div>
        <div class="ETPlaceholderDiv">
            <div class="form-prompt ETPlaceholderTitleDiv">State:</div>
            <div class="formtext ETPlaceholderValueDiv">%%member_state%%</div>
            <div class="OptOutADORLabel ETPlaceholderAdorDiv">(Set to ADOR XMPie.Email.Sender.State)</div>
        </div>
        <div class="ETPlaceholderDiv">
            <div class="form-prompt ETPlaceholderTitleDiv">ZIP Code:</div>
            <div class="formtext ETPlaceholderValueDiv">%%member_postalcode%%</div>
            <div class="OptOutADORLabel ETPlaceholderAdorDiv">(Set to ADOR XMPie.Email.Sender.ZIPCode)</div>
        </div>
        <div class="ETPlaceholderDiv">
            <div class="form-prompt ETPlaceholderTitleDiv">Country:</div>
            <div class="formtext ETPlaceholderValueDiv">%%member_country%%</div>
            <div class="OptOutADORLabel ETPlaceholderAdorDiv">(Set to ADOR XMPie.Email.Sender.Country)</div>
        </div>
    </div>    
</div>