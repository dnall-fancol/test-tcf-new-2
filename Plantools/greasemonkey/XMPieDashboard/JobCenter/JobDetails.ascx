<%@ Register Assembly="Telerik.Web.UI" Namespace="Telerik.Web.UI" TagPrefix="telerik" %>
<%@ Register Assembly="RadAjax.Net2" Namespace="Telerik.WebControls" TagPrefix="radA" %>

<radA:RadAjaxPanel ID="JobDetailsRadAjaxPanel" runat="server" EnableAJAX="true">

<%@ control language="C#" autoeventwireup="true" inherits="JobCenter_JobDetails, App_Web_jobdetails.ascx.8f9e57d2" %>
<%@ Register Src="../UIControls/TopBlueDiv.ascx" TagName="TopBlueDiv" TagPrefix="uc2" %>
<uc2:TopBlueDiv ID="JobDetailsTopBlueDiv" runat="server"/>
<asp:HiddenField ID="RadWindowHiddenField" runat="server" />
<div id="DetailsDiv" runat="server" style="padding-left:10px;">
    <asp:Table ID="JobDetailsTable" runat="server" style="border:0" cellspacing="4" cellpadding="0" Width="100%">
        <asp:TableRow id="GeneralTitleTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4">
                <asp:Label ID="GeneralTitleLabel" runat="server" CssClass="SectionTitle" Text="General"></asp:Label>                
            </asp:TableCell>
         </asp:TableRow>                     
         <asp:TableRow id="ObjectNamesTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="AccountTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Account:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="AccountLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
            <asp:TableCell>
                <asp:Label ID="CampaignTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Campaign:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="CampaignLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
        </asp:TableRow>  
        <asp:TableRow id="DocumentAndStationTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="DocumentTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Document Name:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="DocumentLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
            <asp:TableCell>
                <asp:Label ID="StationTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Station:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="StationLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
        </asp:TableRow>  
       <asp:TableRow id="TypeAndStatusTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="TypeTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Type:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="TypeLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
            <asp:TableCell>
                <asp:Label ID="StatusTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Status:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="StatusLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
        </asp:TableRow>
     <asp:TableRow id="SizeAndRecordsNumTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="OutputSizeTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Output Size:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="OutputSizeLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
            <asp:TableCell>
                <asp:Label ID="RecordsProcessedTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Records Processed:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="RecordsProcessedLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
         </asp:TableRow>
      <asp:TableRow id="ProductionTime1TR" runat="server">  
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="ElapsedTimeTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Production Time:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="ElapsedTimeLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
            <asp:TableCell>
                <asp:Label ID="StartedTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Started:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="StartedLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
        </asp:TableRow>  
      <asp:TableRow id="ProductionTime2TR" runat="server">  
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="SubmittedTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Submitted:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="SubmittedLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
            <asp:TableCell>
                <asp:Label ID="EndedTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Ended:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EndedLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
        </asp:TableRow> 
      <asp:TableRow id="JpegResolutionTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="JpegResolutionTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Resolution:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="JpegResolutionLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>                                                
        <asp:TableRow id="AssetSourcesTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="AssetSourcesTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Asset Sources:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell ColumnSpan="3">
                <asp:Label ID="AssetSourcesLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>    
        <asp:TableRow id="RecipientInfoTitleTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="RecipientsTitleTRLabel5" runat="server" CssClass="SectionTitle" Text="Recipients"></asp:Label>                
            </asp:TableCell>
         </asp:TableRow>                     
        <asp:TableRow id="RecipientInfoTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="RecipientInformationTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Recipient Information:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell ColumnSpan="3">
                <asp:Label ID="RecipientInformationLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>    
        <asp:TableRow id="MergeOutputTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="MergeOutputTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Merge Output:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell ColumnSpan="3">
                <asp:Label ID="MergeOutputLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>      
        <asp:TableRow id="DataSourcesTitleTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="DataSourcesTitleTRLabel" runat="server" CssClass="SectionTitle" Text="Additional Data Sources"></asp:Label>                
            </asp:TableCell>
         </asp:TableRow>                     
        <asp:TableRow id="DataSourcesTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="DataSourcesTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Data Sources:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell ColumnSpan="3">
                <asp:Label ID="DataSourcesLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>         
        <asp:TableRow id="HTMLProductionTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="HTMLProductionLabel" runat="server" CssClass="SectionTitle" Text="Production"></asp:Label>                
            </asp:TableCell>
         </asp:TableRow>                     
        <asp:TableRow id="StorageAndEmbedTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="StorageTypeTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Storage Type:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="StorageTypeLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
            <asp:TableCell>
                <asp:Label ID="EmbedTextTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Embed Text:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmbedTextLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
        </asp:TableRow>  
        <asp:TableRow id="AssetsAndResourcesTitleTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="AssetsAndResourcesTitleTRLabel" runat="server" CssClass="SectionTitle" Text="Assets & Resources"></asp:Label>                
            </asp:TableCell>
         </asp:TableRow>                     
        <asp:TableRow id="AssetsAndResourcesTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="AssetsPathTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Assets Path:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="AssetsPathLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
            <asp:TableCell>
                <asp:Label ID="ResourcesPathTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Resources Path:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="ResourcesPathLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
        </asp:TableRow> 
        <asp:TableRow id="AssetsResolvingTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding" >
                <asp:Label ID="AssetResolvingTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Assets Path Resolving:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell ColumnSpan="3">
                <asp:Label ID="AssetResolvingLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow> 
        <asp:TableRow id="ResponseURLTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="ResponseURLLabel" runat="server" CssClass="SectionTitle" Text="Response URL"></asp:Label>                
            </asp:TableCell>
         </asp:TableRow>                     
        <asp:TableRow id="OnDemandURLTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="OnDemandURLTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="On Demand URL:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell ColumnSpan="3">
                <asp:Label ID="OnDemandURLLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>                        
        <asp:TableRow id="PortResponseURLTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="DomainNameTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Domain Name:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="DomainNameLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
            <asp:TableCell>
                <asp:Label ID="FolderNameTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Alias:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="FolderNameLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>                        
        <asp:TableRow id="PortLandingPageTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="LandingPageTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Landing Page:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="LandingPageLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>
        <asp:TableRow id="PortFriendlyRedirectTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="FriendlyRedirectTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Redirect Browser To:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="FriendlyRedirectLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
            <asp:TableCell>
                <asp:Label ID="RecipientKeyPlacementTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Recipient Key Placement:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="RecipientKeyPlacementLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>
        <asp:TableRow id="DeliveryTitleTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="DeliveryTitleTRLabel" runat="server" CssClass="SectionTitle" Text="Delivery"></asp:Label>                
            </asp:TableCell>
         </asp:TableRow>   
         <asp:TableRow id="EmailProviderTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="EmailProviderTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Email Provider:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmailProviderLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>      
        </asp:TableRow>  
        <asp:TableRow id="EmailHeaderTitleTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="EmailHeaderTitleTRLabel" runat="server" CssClass="SectionTitle" Text="Message Header"></asp:Label>                
            </asp:TableCell>
         </asp:TableRow>  
         <asp:TableRow id="EmailHeaderNameTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="EmailFromNameTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="From Name:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmailFromNameLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
            <asp:TableCell>
                <asp:Label ID="EmailToNameTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="To Name:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmailToNameFromLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
        </asp:TableRow>  
        <asp:TableRow id="EmailHeaderAddressTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="EmailFromAddressTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="From Email:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmailFromAddressLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
            <asp:TableCell>
                <asp:Label ID="EmailToAddressTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="To Email:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmailToAddressLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
        </asp:TableRow>
        <asp:TableRow id="ReplyToAndCharacterSetTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="EmailReplyToTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Reply To:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmailReplyToLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
            <asp:TableCell>
                <asp:Label ID="EmailCharacterSetTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Character Set:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmailCharacterSetLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
        </asp:TableRow>   
        <asp:TableRow id="EmailSubjectTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="EmailSubjectTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Subject:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmailSubjectLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>     
        </asp:TableRow> 
        <asp:TableRow id="EmailBodyTitleTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="EmailBodyTitleTRLabel" runat="server" CssClass="SectionTitle" Text="Message Body"></asp:Label>                
            </asp:TableCell>
         </asp:TableRow>    
         <asp:TableRow id="EmailBodyDocumentTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="MainDocumentTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Main Document:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="MainDocumentLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
            <asp:TableCell>
                <asp:Label ID="MultiPartDocumentTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Multi Part Document:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="MultiPartDocumentLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
        </asp:TableRow>   
        <asp:TableRow id="EmailBodyContentTypeTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="ContentTypeTitleLabel1" runat="server" CssClass="JobDetailsTitle" Text="Content Type:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="ContentTypeLabel1" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
            <asp:TableCell>
                <asp:Label ID="ContentTypeTitleLabel2" runat="server" CssClass="JobDetailsTitle" Text="Content Type:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="ContentTypeLabel2" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
        </asp:TableRow>                   
        <asp:TableRow id="ProductionTitleTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="ProductionTitleTRLabel" runat="server" CssClass="SectionTitle" Text="Production and Deployment"></asp:Label>                
            </asp:TableCell>
         </asp:TableRow>                 
      <asp:TableRow id="OutputTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="OutputFileNameTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Output File Name:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="OutputFileNameLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>     
     <asp:TableRow id="PdfOnDemandJobOptionsTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="PdfOnDemandJobOptionsTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="PDF Export Settings:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="PdfOnDemandJobOptionsLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>    
        <asp:TableRow id="PDFMultiSingleTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="PDFMultiSingleTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Separate file for each record:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="PDFMultiSingleLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>                                        
        <asp:TableRow id="CompressionTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="CompressTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Compression:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="CompressLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow> 
        <asp:TableRow id="DestinationTypeTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="DestinationTypeTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Copy Output To:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="DestinationTypeLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>   
        <asp:TableRow id="PrimaryDestinationTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="PrimaryDestinationTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Primary Destination:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="PrimaryDestinationLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>               
        <asp:TableRow id="SecondaryDestinationTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="SecondaryDestinationTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Secondary Destination:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="SecondaryDestinationLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>
        <asp:TableRow id="CopyAssetsAndResourcesToSecondaryTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="CopyAssetsToRemoteDestinationTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Copy Assets:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="CopyAssetsToRemoteDestinationLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
            <asp:TableCell>
                <asp:Label ID="CopyResourcesToRemoteDestinationTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Copy Resources:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="CopyResourcesToRemoteDestinationLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
        </asp:TableRow>  
       <asp:TableRow id="DeleteOutputAfterCopyingTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="DeleteOutputAfterCopyingTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Delete Output After Copying:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="DeleteOutputAfterCopyingLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
            </asp:TableCell> 
      </asp:TableRow>  
      <asp:TableRow id="TrackingTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="TrackingLabel" runat="server" CssClass="SectionTitle" Text="Tracking"></asp:Label>                
            </asp:TableCell>
     </asp:TableRow>              
       <asp:TableRow id="TouchPointTR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="TouchPointTitle" runat="server" CssClass="JobDetailsTitle" Text="Touch Point:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="TouchPointText" runat="server" CssClass="JobDetailsText"></asp:Label>&nbsp;&nbsp;                
                <asp:LinkButton ID="EditTouchPointLinkButton" runat="server" Text="Edit" 
                  CssClass="hyperlinkformtext"></asp:LinkButton>
                <telerik:radwindowmanager id="JobDetails_RadWindowManager" runat="server"
                    Skin="XMPie" EnableEmbeddedSkins="false" VisibleOnPageLoad="false" Visible="true" DestroyOnClose="true">
	                <windows>
	                    <telerik:RadWindow id="TouchPointEditRadWindow" Runat="server" VisibleOnPageLoad="false"
			                Width="400px" Height="280px" Modal="true" VisibleStatusbar="false"
			                VisibleTitlebar="false" BorderColor="Black">
		                </telerik:RadWindow>
	                </windows>
                </telerik:radwindowmanager>
            </asp:TableCell>                        
        </asp:TableRow>
        <asp:TableRow id="ActivateTrackingTR" runat="server"> 
             <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="ActivateTrackingTitle" runat="server" CssClass="JobDetailsTitle" Text="Activate Tracking:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="ActivateTrackingText" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>
        </asp:TableRow> 
        <asp:TableRow id="TrackLinksTR" runat="server"> 
             <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="TrackLinksTitle" runat="server" CssClass="JobDetailsTitle" Text="Track Links:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="TrackLinksText" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>
        </asp:TableRow> 
        <asp:TableRow id="TrackedADORsTR" runat="server" VerticalAlign="Top"> 
             <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="TrackedADORsTitle" runat="server" CssClass="JobDetailsTitle" Text="Tracked ADORs:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell ColumnSpan="3" VerticalAlign="Top">
                <asp:TextBox ID="TrackedADORsText" runat="server" CssClass="JobDetailsText" 
                   TextMode="MultiLine" Rows="1" BorderWidth="0px" BorderStyle="None"
                   style="overflow:auto;" Width="700px" ReadOnly="true"></asp:TextBox>                
            </asp:TableCell>
        </asp:TableRow> 
     <asp:TableRow id="PoliciesTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="PoliciesTitleLabel" runat="server" CssClass="SectionTitle" Text="Policies"></asp:Label>                
            </asp:TableCell>
     </asp:TableRow>
     <asp:TableRow id="FontsAndAssetsPolicyTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="FontsPolicyTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="When fonts are missing:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell>
            <asp:Label ID="FontsPolicyLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell> 
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="AssetsPolicyTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="When a record has missing Assets:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell>
            <asp:Label ID="AssetsPolicyLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>            
     </asp:TableRow>
      <asp:TableRow id="StylesAndOverflowPolicyTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="StylePolicyTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="When a record has a missing style:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell>
            <asp:Label ID="StylePolicyLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
        </asp:TableCell> 
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="OverflowPolicyTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="When a record has text overflow:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell>
            <asp:Label ID="OverflowPolicyLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
        </asp:TableCell>         
     </asp:TableRow>   
      <asp:TableRow id="OutputSizeAndFlatteningPolicyTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="OutputSizePolicyTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="When a file size is 2GB or more:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell>
            <asp:Label ID="OutputSizePolicyLabel" runat="server" CssClass="JobDetailsText"></asp:Label>
        </asp:TableCell> 
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="FlatteningPolicyTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="When transparency (X-DOT) is required:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell>
            <asp:Label ID="FlatteningPolicyLabel" runat="server" CssClass="JobDetailsText"></asp:Label>
        </asp:TableCell>  
     </asp:TableRow>       
     <asp:TableRow id="CopiesTitleTR" runat="server" CssClass="SectionTitleTR"> 
        <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
            <asp:Label ID="CopiesTitleTRLabel" runat="server" CssClass="SectionTitle" Text="Copies"></asp:Label>                
        </asp:TableCell>
     </asp:TableRow>                     
     <asp:TableRow id="CopiesTr" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="CopiesTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Copies:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="CopiesLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>      
    <asp:TableRow id="ImpositionTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="ImpositionTitleLabel" runat="server" CssClass="SectionTitle" Text="Imposition"></asp:Label>                
            </asp:TableCell>
     </asp:TableRow>  
     <asp:TableRow id="ImpositionTemplateTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="ImpositionTemplateTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Imposition Template:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="3">
            <asp:Label ID="ImpositionTemplateLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>                   
     <asp:TableRow id="SheetDimensionsTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="SheetDimensionsTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Sheet Dimensions:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="3">
            <asp:Label ID="SheetDimensionsLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>
    <asp:TableRow id="PageDimensionsTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="PageDimensionsTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Page Dimensions:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="PageDimensionsLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>
    <asp:TableRow id="MarginTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="MarginTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Margin:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="MarginLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>   
    <asp:TableRow id="GapTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="GapTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Gap:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="GapLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow> 
    <asp:TableRow id="LogicalPagesTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="LogicalPagesTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Pages on Sheet:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="LogicalPagesLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>  
    <asp:TableRow id="ImpositionTrueParamsTR" runat="server">
        <asp:TableCell>
        </asp:TableCell>
        <asp:TableCell ColumnSpan="3">
            <asp:Label ID="ImpositionTrueParamsLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>                   
    <asp:TableRow id="CutMarksTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="CutMarksTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Draw Cut Marks:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="CutMarksLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>  
   <asp:TableRow id="AdvancedTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="AdvancedLabel" runat="server" CssClass="SectionTitle" Text="Advanced"></asp:Label>                
            </asp:TableCell>
     </asp:TableRow>              
       <asp:TableRow id="Embed1TR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="EmbedFontsTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Embed Complete Fonts:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmbedFontsLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
            <asp:TableCell>
                <asp:Label ID="EmbedAssetsTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Embed Assets:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmbedAssetsLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
        </asp:TableRow>
        <asp:TableRow id="Embed2TR" runat="server"> 
            <asp:TableCell CssClass="JobDetailsPadding">
                <asp:Label ID="EmbedResourcesTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Embed Resources:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmbedResourcesLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell>   
            <asp:TableCell>
                <asp:Label ID="EmbedPPMLResourcesTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Embed PPML Resources:"></asp:Label>                
            </asp:TableCell>
            <asp:TableCell>
                <asp:Label ID="EmbedPPMLResourcesLabel" runat="server" CssClass="JobDetailsText"></asp:Label>                
            </asp:TableCell> 
        </asp:TableRow>
    <asp:TableRow id="CacheEnvTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="CacheEnvTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Project Name:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="CacheEnvLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>
     <asp:TableRow id="TransparencyTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="TransparencyTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Transparency Implementation:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="TransparencyLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>
     <asp:TableRow id="RIPGlobalCacheTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="RIPGlobalCacheTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="RIP Global Cache:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="RIPGlobalCacheLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow> 
     <asp:TableRow id="uProduceGlobalCacheTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="uProduceGlobalCacheTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="uProduce Global Cache:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="uProduceGlobalCacheLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow> 
     <asp:TableRow id="PdfJobOptionsTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="PdfJobOptionsTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="PDF Export Settings:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="PdfJobOptionsLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>
     <asp:TableRow id="ImageRenderingTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="ImageRenderingTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Image Rendering:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="ImageRenderingLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>
    <asp:TableRow id="UseDocumentBleedSettingsTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="UseDocumentBleedSettingsTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Use Document Bleed Settings:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="UseDocumentBleedSettingsLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
    </asp:TableRow>   
    <asp:TableRow id="BleedTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="BleedTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Bleed:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="BleedLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>   
     <asp:TableRow id="SeparateReusableContentTR" runat="server">
        <asp:TableCell ColumnSpan="2" CssClass="JobDetailsPadding">
            <asp:Label ID="SeparateReusableContentTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Extract reusable content to external files:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell >
            <asp:Label ID="SeparateReusableContentLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>  
     <asp:TableRow id="SeparateUniqueContentTR" runat="server">
        <asp:TableCell ColumnSpan="2" CssClass="JobDetailsPadding">
            <asp:Label ID="SeparateUniqueContentTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Extract unique content to external files:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell >
            <asp:Label ID="SeparateUniqueContentLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>  
    <asp:TableRow id="MetadataTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="MetadataTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Add metadata to each record:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell >
            <asp:Label ID="MetadataLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>           
    <asp:TableRow id="DataSetPerDocTR" runat="server">
        <asp:TableCell ColumnSpan="2" CssClass="JobDetailsPadding">
            <asp:Label ID="DataSetPerDocTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Tag each record as a document group:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell >
            <asp:Label ID="DataSetPerDocLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>           
    <asp:TableRow id="LableMasterPagesTR" runat="server">
        <asp:TableCell ColumnSpan="2" CssClass="JobDetailsPadding">
            <asp:Label ID="LableMasterPagesTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Tag fixed background as a master page:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell >
            <asp:Label ID="LableMasterPagesLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>                                                                   
    <asp:TableRow id="JDFTR" runat="server" CssClass="SectionTitleTR"> 
            <asp:TableCell ColumnSpan="4" CssClass="TopBorder">
                <asp:Label ID="JDFTitleLabel" runat="server" CssClass="SectionTitle" Text="JDF"></asp:Label>                
                &nbsp;&nbsp;<asp:LinkButton ID="JDFDownloadLinkButton" runat="server" Text="Download JDF"></asp:LinkButton>
            </asp:TableCell>
     </asp:TableRow>                     
     <asp:TableRow id="JDFCopyDestinationTR" runat="server" visible="false">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="JDFCopyDestinationTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Copy to:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="3">
            <asp:Label ID="JDFCopyDestinationLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>

    <asp:TableRow id="FinishingTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="FinishingTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Finishing:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="FinishingLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>
    <asp:TableRow id="CustomerInformationTR" runat="server">
        <asp:TableCell CssClass="JobDetailsPadding">
            <asp:Label ID="CustomerInformationTitleLabel" runat="server" CssClass="JobDetailsTitle" Text="Customer Information:"></asp:Label>                
        </asp:TableCell>
        <asp:TableCell ColumnSpan="2">
            <asp:Label ID="CustomerInformationLabel" runat="server" CssClass="JobDetailsText"></asp:Label>              
        </asp:TableCell>
     </asp:TableRow>   
    </asp:Table>
</div>

<asp:Button ID="btnNewTouchPoint" runat="server" OnClick="btnNewTouchPoint_Click" style="display:none;"/>

<script language="javascript" type="text/javascript">   
    //Close RadWindow and send parameters to parent window     
    function CloseWindowAndSendParameters()
    {
        var radWindowHiddenField = document.getElementById('<%= RadWindowHiddenField.ClientID %>');
        if (radWindowHiddenField != null)
            GetRadWindow().close(radWindowHiddenField.value);
    }

    function TouchPoint_OnClientShow(sender, eventArgs) 
    {
        ClearInterval("<%= AutoRefreshTimerClientID %>");
    }

    function TouchPoint_OnClientClose(sender, eventArgs) 
    {
        StartInterval("<%= AutoRefreshTimerClientID %>"); 
        window.setTimeout(function() {OnClientCloseForTouchPoint(sender, eventArgs);}, 50); 
    }
    
    function OnClientCloseForTouchPoint(sender, eventArgs)
    {
        var arg = eventArgs.get_argument();
        var radWindowHiddenField = document.getElementById('<%= RadWindowHiddenField.ClientID %>');
        if (radWindowHiddenField != null && arg != null)
            radWindowHiddenField.value = arg;

        var btnNewTouchPoint = document.getElementById('<%= btnNewTouchPoint.ClientID %>');
        __doPostBack(btnNewTouchPoint.name, '');
   }                                   
</script> 

</radA:RadAjaxPanel>                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            