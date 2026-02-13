var qTipTag = "a,label,input,th";
var qTipX = 0; 
var qTipY = 25; 
var offsetX_new="";

tooltip = {
  name : "qTip",
  offsetX : qTipX,
  offsetY : qTipY,
  tip : null
}

tooltip.init = function () {
	var tipNameSpaceURI = "http://www.w3.org/1999/xhtml";
	if(!tipContainerID){ var tipContainerID = "qTip";}
	var tipContainer = document.getElementById(tipContainerID);

	if(!tipContainer) {
	  tipContainer = document.createElementNS ? document.createElementNS(tipNameSpaceURI, "div") : document.createElement("div");
		tipContainer.setAttribute("id", tipContainerID);
	  document.getElementsByTagName("body").item(0).appendChild(tipContainer);
	}
	
	if (!document.getElementById) return;
	this.tip = document.getElementById (this.name);
	if (this.tip) document.onmousemove = function (evt) {tooltip.move (evt)};

	var a, sTitle, elements;
	
	var elementList = qTipTag.split(",");
	for(var j = 0; j < elementList.length; j++)
	{	
		elements = document.getElementsByTagName(elementList[j]);
		if(elements)
		{
			for (var i = 0; i < elements.length; i ++)
			{
				a = elements[i];
				sTitle = a.getAttribute("title");				
				if(sTitle)
				{
					a.setAttribute("tiptitle", sTitle);
					a.removeAttribute("title");
					a.removeAttribute("alt");
                    
                    if ($(a).is('.tooltip')) {
    					a.onmouseover = function() {
    						var html_add=this.getAttribute('tiptitle');
    						offsetX_new=html_add.length;
    //						alert (offsetX_new);
    						html_add='<div  class="out"><div class="in">'+html_add+'</div></div';
    						tooltip.show(html_add)
    //						tooltip.show(this.getAttribute('tiptitle'))
    						};
                    }  
                      
					a.onmouseout = function() {tooltip.hide()};
				}
			}
		}
	}
}

tooltip.move = function (evt) {
	var x=0, y=0;
	if (document.all) {//IE
		x = (document.documentElement && document.documentElement.scrollLeft) ? document.documentElement.scrollLeft : document.body.scrollLeft;
		y = (document.documentElement && document.documentElement.scrollTop) ? document.documentElement.scrollTop : document.body.scrollTop;
		x += window.event.clientX;
		y += window.event.clientY;
		
	} else {//Good Browsers
		x = evt.pageX;
		y = evt.pageY;
	
	}
	if (offsetX_new>=0 && offsetX_new<=4)
		offsetX_new=-10;
	if (offsetX_new>5 && offsetX_new<=9)
		offsetX_new=-15;
	if (offsetX_new>=10 && offsetX_new<=13)
		offsetX_new=-35;
	if (offsetX_new>=14 && offsetX_new<=17)
		offsetX_new=-40;
	if (offsetX_new>=18 && offsetX_new<=21)
		offsetX_new=-50;
	if (offsetX_new>=22 && offsetX_new<=25)
		offsetX_new=-65;
	if (offsetX_new>=26 && offsetX_new<=29)
		offsetX_new=-70;
	if (offsetX_new>=30)
		offsetX_new=-75;
		this.tip.style.left = (x +offsetX_new+ this.offsetX) + "px";
	//else
		//this.tip.style.left = (x +this.offsetX) + "px";
	this.tip.style.top = (y + this.offsetY) + "px";
}

tooltip.show = function (text) {
	if (!this.tip) return;
	this.tip.innerHTML = text;
	this.tip.style.display = "block";
}

tooltip.hide = function () {
	if (!this.tip) return;
	this.tip.innerHTML = "";
	this.tip.style.display = "none";
}

window.onload = function () {
	tooltip.init ();
}