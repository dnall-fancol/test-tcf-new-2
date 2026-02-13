var AttentionBox = new function(){

	this.container   = null;
	this.modal       = null;
	this.timerHandle = null;
	this.callback    = null;
	this.isShaking   = false;
	this.isIE6	     = (jQuery.browser.msie && jQuery.browser.version == "6.0");
	var self         = this;
    this.should_reposition = true;

	this.showMessage = function(message, options)
	{
		if (this.container != null)
		{
			this.shake();
			return;
		}

		if (options && options.modal)
		{
			this.modal = this.generatModalPanel((options) ? options.modalcolor : null);
			jQuery(document.body).append(this.modal);
		}

		this.container = jQuery(document.createElement("div")).attr("class", "attention-box");
		var inputsrow  = this.generateInputsRow((options && options.inputs) ? options.inputs : null);
		var messagerow = jQuery(document.createElement("div")).attr("class", "message").append(message);
		var buttonsrow = this.generateButtonsRow((options && options.buttons) ? options.buttons : [{caption : "Okay"}]);
		self.callback  = (options) ? options.callback : null;

        if(options && options.should_reposition === false)
            self.should_reposition = false;
        else
            self.should_reposition = true;

		if (this.isIE6)
		{
			messagerow.addClass("bubbleie6");
			this.container.addClass("attention-box-ie6");
		}
		else
		{
			messagerow.addClass("bubble");
		}

		this.container.append(messagerow).append(inputsrow).append(buttonsrow).hide();
		jQuery(document.body).append(this.container);

		if (this.modal)
		{
			this.modal.fadeTo(400, 0.5);
		}

		this.center(this);
		this.container.fadeIn(200, this.bindListeners);
	};

	this.bindListeners = function()
	{
        if(self.should_reposition) {
            jQuery(window  ).bind("scroll", self.onResize);
        }

		jQuery(window  ).bind("resize", self.onResize);
		jQuery(document).bind("keyup" , self.onKeyup);
	};

	this.unbindListeners = function()
	{
        if(self.should_reposition) {
		    jQuery(window  ).unbind("scroll", self.onResize);
        }

		jQuery(window  ).unbind("resize", self.onResize);
		jQuery(document).unbind("keyup" , self.onKeyup );
	};

	this.onResize = function()
	{
		if (self.container)
			self.center(self, true);

		if (self.modal)
			self.modal.css("height", jQuery("body").outerHeight());
	};

	this.onKeyup = function(e)
	{
		if (self.container && self.container != null && e.keyCode == 27)
		{
			self.closeWindow(e, true);
		}
		e.result = true;
		return true;
	};

	this.shake = function()
	{
		if (this.container != null && !this.isShaking)
		{
			self.isShaking = true;
			this.container.effect("shake", { times: 2, direction: "up" }, 100, function(){ self.isShaking = false; });
			return;
		}
	};

	this.center = function(self, animate)
	{
		var top  = ( jQuery(window).height() - self.container.height()) / 2 + jQuery(window).scrollTop () + "px";
		var left = ( jQuery(window).width () - self.container.width ()) / 2 + jQuery(window).scrollLeft() + "px";

		if (animate)
		{
			clearTimeout(this.timerHandle);
			this.timerHandle = setTimeout(function()
			{
				self.container.animate({ "top": top, "left": left }, 600, "easeInOutExpo");
			}, 300);
		}
		else
		{
			self.container.css("top", top);
    		self.container.css("left", left);
    	}
	};

	this.generateButtonsRow = function(buttons)
	{
		var container = jQuery(document.createElement("div")).attr("class", "buttons");

		for (var i = buttons.length - 1; i >= 0; i--)
		{
			var item   = buttons[i];
			var button = jQuery(document.createElement("button")).text(item.caption);

			if (item.important && item.important == true)
				button.attr("class", "important");

			if (this.isIE6)
				button.addClass("ie6IsCrap");

			if (item.cancel && item.cancel == true)
				button.attr("cancel", "yes");

			button.bind("click", self.closeWindow);
			container.append(button);
		}

		return container;
	};

	this.closeWindow = function(e, isCancelled)
	{
		isCancelled = (isCancelled || jQuery(e.target).attr("cancel") == "yes");

		if (!isCancelled)
		{
			var requiredAndEmpty = self.container.find("input[value=][req=yes]");
			if (requiredAndEmpty.length != 0)
			{
				jQuery(requiredAndEmpty).effect("highlight", {color: "#FFA3A3"}, 2000);
				return;
			}

			var textboxes = self.container.find("input");
            var selects = self.container.find("select");
			var inputs    = [];

			if (textboxes.length > 0)
			{
				for (var i = 0; i < textboxes.length; i++)
				{
					var element = jQuery(textboxes[i]);
					inputs[i] = { caption: element.attr("rel"), value: element.val(), checked: element.attr("checked") };
				}
			}

            var inputSizePlus = inputs.length - 1;

            if (selects.length > 0)
			{
			     for (var j = 0; j < selects.length; j++)
				 {
    			     var element2 = jQuery(selects[j]);
    				 inputs[++inputSizePlus] = { value: element2.val(), selected_name: $(element2).find(":selected").html() };
                 }
			}

		}

		if (self.modal)
			self.modal.fadeOut(200);

		self.container.fadeOut(200, function(){
			self.container.detach();
			self.container = null;

			self.unbindListeners();

			if (self.modal)
			{
				self.modal.detach();
				self.modal = null;
			}

			if (self.callback)
			{
				var c = self.callback;
				self.callback = null;
				window.setTimeout(function()
				{
					if (isCancelled)
					{
						c("CANCELLED");
					}
					else
					{
						c(jQuery(e.target).text(), inputs);
					}
				}, 0);
			}
		});
	};

	this.generateInputsRow = function(inputs)
	{
		if (!inputs || inputs.length == 0)
			return;

		var container = jQuery(document.createElement("div")).attr("class","input-container");

		for (var i = 0; i < inputs.length; i++)
		{
			var item = inputs[i];

			var label = jQuery(document.createElement("label")).attr("for", i).append(item.caption);

            var pos = item.value.indexOf("checker");
            var pos2 = item.value.indexOf("selecter");
            var pos3 = item.value.indexOf("frameSel");
            var pos4 = item.value.indexOf("toppsCoordSel");
            var pos5 = item.value.indexOf("rexCoordSel");
			var pos6 = item.value.indexOf("asstBrandManagerSel");
			var pos7 = item.value.indexOf("artDirectorSel");
			var pos8 = item.value.indexOf("leadDesignerSel");
			var pos9 = item.value.indexOf("subjectListEditorSel");
            var pos10 = item.value.indexOf("multiSelecter");
			var pos11 = item.value.indexOf("sportCatSel");
			var pos12 = item.value.indexOf("compoName");
			var pos13 = item.value.indexOf("copySubProject");
			var pos14 = item.value.indexOf("copySubComponent");
            var pos15 = item.value.indexOf("vendorsel");
            var pos16 = item.value.indexOf("cropsterCheckBox");
            var pos17 = item.value.indexOf("panelDesignerSel");
            var pos18 = item.value.indexOf("generalSelect");
            var pos19 = item.value.indexOf("hidden");
            var pos20 = item.value.indexOf("number");

            if (pos>=0) {
                var posFindnum = item.value.indexOf("1");
//alert(item.value)
                if (posFindnum>=0) {
                    var input = jQuery(document.createElement("input")).attr({"type": "checkbox", "name" : i, "rel" : item.caption, "checked" : "yes" });
                } else {
                    var input = jQuery(document.createElement("input")).attr({"type": "checkbox", "name" : i, "rel" : item.caption, "checked" : "" });
                }

            } else if (pos2>=0) {
                // if selecter is set
                var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption });

                var selectValCheckArr = item.value.split("~~");
                var selectValCheck = selectValCheckArr[1];

                if (item.caption === "Card Type") {
                    buildCardTypeSelect(input, selectValCheck);
                } else if (selectValCheck === "Manual Design"
                    || selectValCheck === "Manual Prepress"
                    || selectValCheck === "Automatic"
                    || selectValCheck === "newCompositionMethod"
                    || selectValCheck === "newBackCompositionMethod") {
                    buildCompositionMethodSelect(input, selectValCheck)
                }
				else if (selectValCheck == "Conventional")
                {
                    $("<option>").attr("value", "Conventional").text("Conventional").appendTo(input);
                    $("<option>").attr("value", "Digital").text("Digital").appendTo(input);
                }
				else if (selectValCheck == "Digital")
                {
					$("<option>").attr("value", "Digital").text("Digital").appendTo(input);
                    $("<option>").attr("value", "Conventional").text("Conventional").appendTo(input);
                }
				else if (selectValCheck == "newPrintMethod")
                {
                    $("<option>").attr("value", "Conventional").text("Conventional").appendTo(input);
                    $("<option>").attr("value", "Digital").text("Digital").appendTo(input);
                }
                else if (selectValCheck == "newVendor")
                {
                    var vendors = get_vendors();
                    $("<option>").attr("value", '').text('Vendors').appendTo(input);
                    $.each(vendors, function() {
                        $("<option>").attr("value", this.company).text(this.company).appendTo(input);
                    });
                }
            } else if (pos15>=0) {
                    var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption });
                    $("<option>").attr("value", '').text('Vendors').appendTo(input);
	                var vendors = get_vendors();
                    var v_arr = item.value.split("~~");
                    var selected_vendor = v_arr[1];

                    $.each(vendors, function() {
                        var selected_v = '';

                        if(this.company == selected_vendor)
                            selected_v = 'selected';

                        $("<option>").attr("value", this.company).attr("selected", selected_v).text(this.company).appendTo(input);
                    });
            } else if (pos17>=0) {
                var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption });
                var v_arr = item.value.split("~~");
                var selected_user_id = v_arr[1];
                var designers = get_subset_panel_designers();
                $("<option>").attr("value", '').text('Designers').appendTo(input);
                $.each(designers, function() {
                    var selected_designer = '';

                    if(this.id == selected_user_id) {
                        selected_designer = 'selected';
                    }
                    $("<option/>").attr("value", this.id).attr("selected", selected_designer).text(this.initial_name).appendTo(input);
                });
            } else if (pos3>=0) {
                // if selecter is set
                var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption });

                var selectValCheckArr = item.value.split("~~");
                var selectValCheck = selectValCheckArr[2];
                var projetCode = selectValCheckArr[1];

                if(selectValCheckArr.length > 2)
                {
                    $("<option>").attr("value", selectValCheckArr[2]).text(selectValCheckArr[2]).appendTo(input);
                }
                else
                {
                    $("<option>").attr("value", "").text("").appendTo(input);
                }

                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=getCropsterFrames&projectCode=" + projetCode + "",
                               dataType: "text",
                               success: function(msg) {

                                    var returnedMsgArr = msg.split("~~");

                                    for(var m = 0; m < returnedMsgArr.length; m++)
                                    {
                                        $("<option>").attr("value", returnedMsgArr[m]).text(returnedMsgArr[m]).appendTo(input);
                                    }
                               }
                         });


            } else if (pos4>=0) {
                // if selecter is set
                var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption });

                var selectValCheckArr = item.value.split("~~");

                if(selectValCheckArr.length > 1)
                {
                    if(selectValCheckArr[1] != "") {
                        $("<option>").attr("value", selectValCheckArr[1]).text(selectValCheckArr[1]).appendTo(input);
                        coordi1 = selectValCheckArr[1];
                    } else {
                        coordi1 = "";
                    }
                }

                $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=getToppsCoordinators",
                               dataType: "text",
                               success: function(msg) {

                                    var returnedMsgArr = msg.split("~~");

                                    for(var n = 0; n < returnedMsgArr.length; n++)
                                    {
                                        if(returnedMsgArr[n] != "" && coordi1 != returnedMsgArr[n])
                                        {
                                            if(returnedMsgArr[n] != 'Topps Coordinator')
                                                $("<option>").attr("value", returnedMsgArr[n]).text(returnedMsgArr[n]).appendTo(input);
                                        }
                                    }
                               }
                         });


            } else if (pos5>=0) {
                // if selecter is set
                var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption });

                var selectValCheckArr = item.value.split("~~");

                if(selectValCheckArr.length > 1)
                {
                    if(selectValCheckArr[1] != "") {
                        $("<option>").attr("value", selectValCheckArr[1]).text(selectValCheckArr[1]).appendTo(input);
                        coordi1 = selectValCheckArr[1];
                    } else {
                        coordi1 = "";
                    }
                }

                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=getRexCoordinators",
                               dataType: "text",
                               success: function(msg) {

                                    var returnedMsgArr = msg.split("~~");

                                    for(var n = 0; n < returnedMsgArr.length; n++)
                                    {
                                        if(returnedMsgArr[n] != "" && coordi1 != returnedMsgArr[n])
                                        {
                                            if(returnedMsgArr[n] != 'Topps Coordinator')
                                                $("<option>").attr("value", returnedMsgArr[n]).text(returnedMsgArr[n]).appendTo(input);
                                        }

                                    }
                               }
                         });

            } else if (pos6>=0) {
                // if selecter is set
                var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption });

                var selectValCheckArr = item.value.split("~~");

                if(selectValCheckArr.length > 1)
                {
                    if(selectValCheckArr[1] != "") {
                        $("<option>").attr("value", selectValCheckArr[1]).text(selectValCheckArr[1]).appendTo(input);
                        coordi1 = selectValCheckArr[1];
                    } else {
                        coordi1 = "";
                    }
                }

                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=getAsstBrandManagers",
                               dataType: "text",
                               success: function(msg) {

                                    var returnedMsgArr = msg.split("~~");

                                    for(var n = 0; n < returnedMsgArr.length; n++)
                                    {
                                        if(returnedMsgArr[n] != "" && coordi1 != returnedMsgArr[n])
                                        {
                                            if(returnedMsgArr[n] != 'Topps Coordinator')
                                                $("<option>").attr("value", returnedMsgArr[n]).text(returnedMsgArr[n]).appendTo(input);
                                        }

                                    }
                               }
                         });


            } else if (pos7>=0) {
                // if selecter is set
                var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption });

                var selectValCheckArr = item.value.split("~~");

                if(selectValCheckArr.length > 1)
                {
                    if(selectValCheckArr[1] != "") {
                        $("<option>").attr("value", selectValCheckArr[1]).text(selectValCheckArr[1]).appendTo(input);
                        coordi1 = selectValCheckArr[1];
                    } else {
                        coordi1 = "";
                    }
                }

                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=getArtDirectors",
                               dataType: "text",
                               success: function(msg) {

                                    var returnedMsgArr = msg.split("~~");

                                    for(var n = 0; n < returnedMsgArr.length; n++)
                                    {
                                        if(returnedMsgArr[n] != "" && coordi1 != returnedMsgArr[n])
                                        {
                                            if(returnedMsgArr[n] != 'Topps Coordinator')
                                                $("<option>").attr("value", returnedMsgArr[n]).text(returnedMsgArr[n]).appendTo(input);
                                        }

                                    }
                               }
                         });


            } else if (pos8>=0) {
                // if selecter is set
                var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption });

                var selectValCheckArr = item.value.split("~~");

                if(selectValCheckArr.length > 1)
                {
                    if(selectValCheckArr[1] != "") {
                        $("<option>").attr("value", selectValCheckArr[1]).text(selectValCheckArr[1]).appendTo(input);
                        coordi1 = selectValCheckArr[1];
                    } else {
                        coordi1 = "";
                    }
                }

                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=getLeadDesigners",
                               dataType: "text",
                               success: function(msg) {

                                    var returnedMsgArr = msg.split("~~");

                                    for(var n = 0; n < returnedMsgArr.length; n++)
                                    {
                                        if(returnedMsgArr[n] != "" && coordi1 != returnedMsgArr[n])
                                        {
                                            if(returnedMsgArr[n] != 'Topps Coordinator')
                                                $("<option>").attr("value", returnedMsgArr[n]).text(returnedMsgArr[n]).appendTo(input);
                                        }

                                    }
                               }
                         });


            } else if (pos9>=0){
				// if selecter is set
                var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption });

                var selectValCheckArr = item.value.split("~~");

                if(selectValCheckArr.length > 1)
                {
                    if(selectValCheckArr[1] != "") {
                        $("<option>").attr("value", selectValCheckArr[1]).text(selectValCheckArr[1]).appendTo(input);
                        coordi1 = selectValCheckArr[1];
                    } else {
                        coordi1 = "";
                    }
                }

                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=getSubjectListEditor",
                               dataType: "text",
                               success: function(msg) {

                                    var returnedMsgArr = msg.split("~~");

                                    for(var n = 0; n < returnedMsgArr.length; n++)
                                    {
                                        if(returnedMsgArr[n] != "" && coordi1 != returnedMsgArr[n])
                                        {
                                            if(returnedMsgArr[n] != 'Topps Coordinator')
                                                $("<option>").attr("value", returnedMsgArr[n]).text(returnedMsgArr[n]).appendTo(input);
                                        }

                                    }
                               }
                         });
			} else if (pos10>=0) {
    			var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption,"multiple":"multiple" });
    			var selectValCheckArr = item.value.split("~~");

				$.each(eval(selectValCheckArr[1]), function() {
					if(this.location == undefined){
						if(this.name=="Silo Plate"){
	    					$("<option>").attr("value",this.value).attr("selected","selected").text(this.name).appendTo(input);
	    				}else{
	    					$("<option>").attr("value",this.value).text(this.name).appendTo(input);
	    				}
					}
				});
            } else if (pos11>=0) {
	                var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption });
	                var selectValCheckArr = item.value.split("~~");

                    $.ajax({
                           type: "POST",
                           async: false,
                           url: "Save.php",
                           data: "type=getProjectCategories",
                           dataType: "json",
                           success: function(msg) {
								$.each(msg, function() {
									if(selectValCheckArr.length > 1 && selectValCheckArr[1] != "" && selectValCheckArr[1] == this.name) {
										$("<option>").attr("value", this.id).attr("selected", "selected").text(this.name).appendTo(input);
									} else {
										$("<option>").attr("value", this.id).text(this.name).appendTo(input);
									}
								});
                           }
                     });
			} else if (pos12>=0) {
				var selectValCheckArr = item.value.split("~~");
                item.value = selectValCheckArr[1];

    			var input = jQuery(document.createElement("input")).attr({"type": "text", "autocomplete": "off", "name" : i, "rel" : item.caption, "maxlength" : 31 });

                if (item.value)
				    input.attr("value", item.value);
            } else if (pos13>=0) {
                var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption, "class" : "copySubsetProject" });
                var selectValCheckArr = item.value.split("~~");

                $.ajax({
                       type: "POST",
                       async: false,
                       url: "../includes/projectPickerSelects.php",
                       data: "getProjects=1&projectId=" + selectValCheckArr[1] + "",
                       dataType: "text",
                       success: function(msg) {
							$(input).append(msg);
                       }
                 });
			} else if (pos14>=0) {
                var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption, "class" : "copySubsetComponent" });
                var selectValCheckArr = item.value.split("~~");

                $.ajax({
                       type: "POST",
                       async: false,
                       url: "../includes/projectPickerSelects.php",
                       data: "projectId=" + selectValCheckArr[1] + "&componentId=" + selectValCheckArr[2] + "",
                       dataType: "text",
                       success: function(msg) {
						   $(input).append(msg);
                       }
                 });
			} else if (pos16>=0) {
				var tmp = item.value.split('_')
				if (tmp[1]>0) {
                    var input = jQuery(document.createElement("input")).attr("id", tmp[2]).attr({"type": "checkbox", "name" : i, "rel" : item.caption, "checked" : "yes" });
                } else {
                    var input = jQuery(document.createElement("input")).attr("id", tmp[2]).attr({"type": "checkbox", "name" : i, "rel" : item.caption, "checked" : "" });
                }





			} else if (pos18>=0) {
    			var input = jQuery(document.createElement("select")).attr({"name" : i, "rel" : item.caption });
    			var selectValCheckArr = item.value.split("~~");

				$.each(eval(selectValCheckArr[1]), function() {
					if(this.location == undefined){
                        $("<option>").attr("value",this.value).text(this.name).appendTo(input);
					}
				});
            } else if (pos19>=0){

                var input = jQuery(document.createElement("input")).attr({"type": "hidden", "name" : i, "rel" : item.caption });
                var inputValCheckArr = item.value.split("~~");

                if (inputValCheckArr[1])
				    input.attr("value", inputValCheckArr[1]);
            } else if (pos20>=0){

                var input = jQuery(document.createElement("input")).attr({"type": "number", "name" : i, "rel" : item.caption });
                var inputValCheckArr = item.value.split("~~");

                if (inputValCheckArr[1])
				    input.attr("value", inputValCheckArr[1]);
            } else {

                var input = jQuery(document.createElement("input")).attr({"type": "text", "autocomplete": "off", "name" : i, "rel" : item.caption });

                if (item.value)
				    input.attr("value", item.value);
            }

			if (item.required && item.required == true)
				input.attr("req","yes");

            if (item.disabled && item.disabled == 'disabled')
                input.attr("disabled","disabled");

            if (pos19<0)
			container.append(label);

			if (item.error)
				label.append("<span class=\"error\">" + item.error + "</span>");

			container.append(input.wrap("<div></div>").parent());

		}

		return container;
	};

	this.generatModalPanel = function(modalcolor)
	{
		var result = jQuery(document.createElement("div")).attr("class", "attention-box-modal").fadeTo(0,0).css("height", jQuery(window).height());

		if (modalcolor)
			result.css({ "background-color": modalcolor});

		if (this.isIE6)
		{
			result.css("position", "absolute");
			result.css("height", jQuery("body").outerHeight());
		}

		return result;
	};
};

function buildCardTypeSelect(input, selectOptionCardTypeName) {
    if (selectOptionCardTypeName
        && (typeof selectOptionCardTypeName === 'string' || selectOptionCardTypeName instanceof String)) {
        selectOptionCardTypeName = selectOptionCardTypeName.trim()
    }

    let cardTypeNames = [
        "Normal",
        "2 Hinged Book",
        "3 Hinged Book",
        "4 Hinged Book",
        "5 Hinged Book",
        "6 Hinged Book",
        "Spined",
        "Gatefold Spined Bookcard",
        '1-Sided',
        '6 Hinged Book Front Only',
        '8 Hinged Book - Fronts and Backs',
    ]

    for (const cardTypeName of cardTypeNames) {
        let $option = $("<option>")
            .attr("value", cardTypeName)
            .text(cardTypeName)

        if (selectOptionCardTypeName && selectOptionCardTypeName === cardTypeName) {
            $option.attr("selected", "selected")
        }

        $option.appendTo(input)
    }
}

function buildCompositionMethodSelect($input, selectOptionCompositionMethodName) {
    if (selectOptionCompositionMethodName
        && (typeof selectOptionCompositionMethodName === 'string' || selectOptionCompositionMethodName instanceof String)) {
        selectOptionCompositionMethodName = selectOptionCompositionMethodName.trim()
    }

    let names = [
        "Automatic",
        'Manual Design',
        'Manual Prepress',
    ]

    let hasSelected = false

    for (const name of names) {
        let $option = $("<option>")
            .attr("value", name)
            .text(name)

        if (selectOptionCompositionMethodName && selectOptionCompositionMethodName === name) {
            $option.attr("selected", "selected")
            hasSelected = true
        }

        $option.appendTo($input)
    }

    if (hasSelected) {
        $input.val(selectOptionCompositionMethodName)
    }
}

function get_vendors() {
    var vendors = [];

    $.ajax({
        type: "POST",
        async: false,
        url: "../Dashboard/DashMiscInfo.php",
        data: "get_vendor_list=1",
        dataType: "json",
        success: function(data) {
            vendors = data;
        }
    });

    return vendors;
}

function get_subset_panel_designers() {
    var designers = [];

    $.ajax({
        type: "POST",
        async: false,
        url: "../Dashboard/DashMiscInfo.php",
        data: "get_subset_panel_designers=1",
        dataType: "json",
        success: function(data) {
            designers = data;
        }
    });

    return designers;
}
