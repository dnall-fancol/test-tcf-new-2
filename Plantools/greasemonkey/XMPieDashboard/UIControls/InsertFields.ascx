<%@ control language="C#" autoeventwireup="true" inherits="UIControls_InsertFields, App_Web_insertfields.ascx.ccb98de5" %>

<div>
    <asp:HiddenField ID="hfFieldType" runat="server" />
    <div id="InsertFieldsTitleDiv" class="InsertFieldsTitleDiv">
        <asp:Label ID="lblInsertFieldTitle" runat="server" Text="Click to Insert a Field" Font-Bold="true"></asp:Label>
    </div>
    <div id="InsertFieldsDiv" class="InsertFieldsDiv">
        <asp:DataList ID="dlFields" runat="server">
            <ItemTemplate>
                <asp:LinkButton ID="lblField" runat="server" CssClass="InsertFieldLinkButton" ForeColor="#18578b" CausesValidation="false"></asp:LinkButton>
            </ItemTemplate>
        </asp:DataList>
    </div>
</div>

<script language="javascript" type="text/javascript">
$(document).ready(function()
{
    SetInsertFieldsDivHeight();
});

function SetInsertFieldsDivHeight()
{
    var insertFieldsFirstTD = document.getElementById('InsertFieldsFirstTD');
    
    var insertFieldsTitleDiv = document.getElementById('InsertFieldsTitleDiv');
    var insertFieldsDiv = document.getElementById('InsertFieldsDiv');
    
    if (!insertFieldsDiv || !insertFieldsTitleDiv)
        return; 
    
    insertFieldsTitleDiv.style.display = "block";

   	if (insertFieldsFirstTD)
   	{
	    var insertFieldsFirstTDHeight = insertFieldsFirstTD.offsetHeight;
	    var insertFieldsTitleTRHeight = insertFieldsTitleDiv.offsetHeight;
	    insertFieldsDiv.style.height = insertFieldsFirstTDHeight - insertFieldsTitleTRHeight + "px";
	}
	
   	insertFieldsDiv.style.display = "block";
}

//Global parameters for start and end position of text selection
var textBox_SelectionStart = 0;
var textBox_SelectionEnd = 0;

function InsertFieldButton_Click(inFieldValue)
{   
    var fieldPrefix = "{{";
    var fieldSuffix = "}}";
    var hfFieldType = document.getElementById('<%= hfFieldType.ClientID %>');
    
    if (hfFieldType && hfFieldType.value == '2') //DB field
    {
        fieldPrefix = "[[";
        fieldSuffix = "]]";
    }
    
    if (controlHasFocusClientID != "")
    { 
        if (ValidateInsertFieldControl() == false)
            return;
        
        var selectedTextBox = document.getElementById(controlHasFocusClientID);
        GetSelectionStartAndEnd(selectedTextBox);
         
        var regex = /&apos;/g;
        inFieldValue = inFieldValue.replace(regex, "'");
        
        //Firefox and Mozila support
        if (selectedTextBox.selectionStart != undefined)
        {
            selectedTextBox.value = selectedTextBox.value.substr(0, textBox_SelectionStart)
                + fieldPrefix + inFieldValue + fieldSuffix + selectedTextBox.value.substr(textBox_SelectionEnd);
        }
        //IE support
        else if (document.selection && document.selection.createRange())
        {
            if (document.selection.createRange().text.length > 0)
            { 
                document.selection.createRange().text = fieldPrefix + inFieldValue + fieldSuffix;
            }
            else //textBox_SelectionStart == textBox_SelectionEnd
            {
            	selectedTextBox.value = selectedTextBox.value.substr(0, textBox_SelectionStart)
            	    + fieldPrefix + inFieldValue + fieldSuffix + selectedTextBox.value.substr(textBox_SelectionStart);  
            }
        }
        //Safari on MAC and other browsers
        else 
        {
            selectedTextBox.value = selectedTextBox.value.substr(0, textBox_SelectionStart)
                + fieldPrefix + inFieldValue + fieldSuffix + selectedTextBox.value.substr(textBox_SelectionEnd);
        }
  
        var fieldValue = inFieldValue.toString();
        var fieldValueLength = fieldValue.length + 4;
        SetCaretPosition(selectedTextBox,textBox_SelectionStart + fieldValueLength);        
    }
}

function ValidateInsertFieldControl()
{
    var insertFieldControlHasFocus = false;
        
    for (var i=0 ; i < InsertFieldsControlArray.length; i++)
    {
        if (controlHasFocusClientID == InsertFieldsControlArray[i])
            insertFieldControlHasFocus = true;
    }
        
    if (insertFieldControlHasFocus == false)
    {
        alert(insertFieldsErrorMessage);
        return false;
    }
}

function GetSelectionStartAndEnd(inSelectedTextBox)
{   
    //Firefox and Mozila support
    if (inSelectedTextBox.selectionStart != undefined)
    {
        textBox_SelectionStart = inSelectedTextBox.selectionStart;
        textBox_SelectionEnd = inSelectedTextBox.selectionEnd;
    }
    //IE support
    else if (document.selection && document.selection.createRange())
    {
        inSelectedTextBox.focus();
        var sel = document.selection.createRange();
        var textSelectionLength = sel.text.length;
        
        if (inSelectedTextBox.type == "text") //TextBox (with one row)
        {		
            sel.moveStart ('character', -inSelectedTextBox.value.length);
            //moveStart(unit, count) - Move the starting point of the text range by the specified
            //number of units. The unit parameter can have the following values:
            //character, word, sentence, or textedit. A value of textedit moves the insertion point
            //to the start or end of the original range. The count parameter specifies the number of
            //units to move the insertion point. Negative values move the insertion point backward.
            //Positive values move the insertion point forward.
            textBox_SelectionStart = sel.text.length - textSelectionLength;
            textBox_SelectionEnd = textBox_SelectionStart + textSelectionLength;
        }
        else if (inSelectedTextBox.type == "textarea")
        {
            var clone = sel.duplicate();
            sel.collapse(true);
            //collapse(start) - Reduces the length of the text range to zero, creating an insertion point.
            //If start is true, the insertion point goes to the beginning of the range.
            clone.moveToElementText(inSelectedTextBox);
            //moveToElementText(element) - Move the text range's start and end points to enclose
            //the HTML element as specified by the element variable.
            clone.setEndPoint('EndToEnd', sel);
            //setEndPoint(type, comparison) - Set the boundary point of the text range to the
            //boundary point of another text range, stored in the comparison variable. 
            //The type parameter specifies the boundary points, and can have the following values:
            //StartToEnd, StartToStart, EndToStart, or EndToEnd.
            textBox_SelectionStart = clone.text.length;
            textBox_SelectionEnd = textBox_SelectionStart + textSelectionLength;
        }
    }
    //Safari on MAC and other browsers
    else 
    {
        textBox_SelectionStart = inSelectedTextBox.value.length;
        textBox_SelectionEnd = inSelectedTextBox.value.length;
    }  
}
						
function SetCaretPosition(input, pos)
{	
    if(input.setSelectionRange)	//FireFox and Mozila
    {		
        input.focus();		
        input.setSelectionRange(pos,pos);
    }	
    else if (input.createTextRange)  //IE
    {		
        var range = input.createTextRange();
        range.collapse(true);
        range.moveEnd('character', pos);
        range.moveStart('character', pos);		
        range.select();	
    }
}
</script>
