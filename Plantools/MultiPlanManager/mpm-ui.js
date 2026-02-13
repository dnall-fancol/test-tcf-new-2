     $(document).ready(function () {

            var theme = getTheme();


			$('#Display').jqxButton({ height: '25px', width: '100px', theme: 'ui-darkness' });
			$('#Remove').jqxButton({ height: '25px', width: '100px', theme: 'ui-darkness' });
			$('#CreatePlan').jqxButton({ height: '25px', width: '100px', theme: 'ui-darkness' });
			$('#submit').jqxButton({ height: '25px', width: '60px', theme: 'ui-darkness' });
			$('#ExpandAllsrc').jqxButton({ height: '25px', width: '100px', theme: 'ui-darkness' });
            $('#CollapseAllsrc').jqxButton({ height: '25px', width: '100px', theme: 'ui-darkness' });
			$('#ExpandAlldes').jqxButton({ height: '25px', width: '100px', theme: 'ui-darkness' });
            $('#CollapseAlldes').jqxButton({ height: '25px', width: '100px',theme: 'ui-darkness' });
						
			$("#splitterA").jqxSplitter({ theme: 'ui-darkness', width: '650px', height: '700px', panels: [{resizable: false, size: '200px'}]});
			$('#ContentPanelA').jqxPanel({ scrollBarSize: 17 ,theme: 'ui-darkness'});
			$("#panelContentContentPanelA").removeClass('jqx-widget-content jqx-widget-content-ui-darkness');
			$("#splitterA").removeClass('jqx-widget-content jqx-widget-content-ui-darkness');
			
			$("#splitterB").jqxSplitter({ theme: 'ui-darkness', width: '650px', height: '700px', panels: [{resizable: false, size: '200px'}]});			
			$('#ContentPanelB').jqxPanel({ scrollBarSize: 17 ,theme: 'ui-darkness'});
			$("#panelContentContentPanelB").removeClass('jqx-widget-content jqx-widget-content-ui-darkness');
			$("#splitterB").removeClass('jqx-widget-content jqx-widget-content-ui-darkness')
			
			
			
			
			
			
			
						// Create jqxTree
			
            $('#treeA').jqxTree({ allowDrag: true, allowDrop: false, height: '700px', width: '100%', theme:'ui-darkness',
                dragStart: function (item) {
                    if (item.label == "test")
						return false;
                },
                dragEnd: function (item, dropItem, args, dropPosition, tree) {
						if (dropItem == "treeB")
						{return false;}
					var sourceador = item.label+"";

					//if dragged item is a group
					if(item.subtreeElement != null)
					{
						var itemnew = $("#treeA").jqxTree('getItem', $('li[groupid][id=\'src'+sourceador+'\']')[0]);
						//search for groups that already have that name in the desti tree
						var destiFindGR = $("#treeB").find('li[groupid][groupname=\''+sourceador.toUpperCase()+'\']');
						//if you find the group name already exist
						if (destiFindGR.length>0)
						{
							//ask for new group name
							var newname = prompt("Group name already exists please adjust name:",sourceador);
							//if user input is cancel then kill current drag
							if(newname==null)	
							{return false;
							}
							//check the user input and if it is the same/empty/or exists as well continue to request new name
							while($("#treeB").find('li[groupid][groupname=\''+newname.toUpperCase()+'\']').length>0 || $("#treeB").find('li[groupid][newname=\''+newname.toUpperCase()+'\']').length>0  || newname=="" || sourceador==newname)
							{var newname = prompt("Group name already exists please adjust name:",sourceador);}	

						}

						
						//now check all the group items to see if their names are alreadsy taken
						var objectHTMLCollection = itemnew.subtreeElement.children;
						string = [].map.call( objectHTMLCollection,
									function(node){return node.textContent || node.innerText || "";}).join("|");
						var groupedAdors = string.split("|");
						var foundadors = "";
						
						for (var i=0;i<groupedAdors.length;i++)
						{
							var destiFind = $("#treeB").find('li[adorname=\''+(groupedAdors[i]).toUpperCase()+'\']');
							if (destiFind.length>0)
							{
								foundadors += groupedAdors[i]+"\n";
							}
						}
						if(foundadors!="")
						{
							alert("The following adors already exist in the destination plan:\n\n"+foundadors);
							return false;
						}
						if(newname)
						{
							itemnew.label = newname;
							item.label = newname;
							itemnew.id = newname;
							item.id = newname;
							$('span[id=\'arrowsrc'+sourceador+'\'] ~ div').html(newname);
							//$('span[id=\'arrowsrc'+sourceador+'\'] ~ div').attr('newname', newname.toUpperCase());
							$('li[groupid][id=\'src'+sourceador+'\']').attr('newname', newname.toUpperCase());
						}
					}									
					else
					//if item being dragged is just an ador check name 
					if(item.subtreeElement == null)
					{
						var destiFind = $("#treeB").find('li[adorname=\''+sourceador.toUpperCase()+'\']');
						if (destiFind.length>0)
						{	alert('Ador already exists');
							return false;}
					}
					//limit area and position of drop to prevent groups in groups and adors in adors
					if (dropPosition != "inside" && item.subtreeElement != null && dropItem.level == '1')
						{return false;}else
					if (dropPosition == "inside" && item.subtreeElement != null)
						{return false;}else
					if (dropPosition == "inside" && dropItem.subtreeElement == null)
						{return false;}
                }
			});
		
			$('#treeA').bind('dragEnd', function (event) {$('#treeB').jqxTree('render');}); 
			$('#treeB').jqxTree({ allowDrag: true, allowDrop: true, height: '700px',width: '100%', theme:'ui-darkness',
				dragEnd: function (item, dropItem, args, dropPosition, tree) {
					if (dropPosition != "inside" && item.subtreeElement != null && dropItem.level == '1')
						{return false;}else
					if (dropPosition == "inside" && item.subtreeElement != null)
						{return false;}else
					if (dropPosition == "inside" && dropItem.subtreeElement == null)
						{return false;}
                }
            });
			
			
			////display ador treeA
			$('#treeA').bind('select', function (event) {
					var item = $('#treeA').jqxTree('getSelectedItem');
					var sourceador = item.label;
					if(item.subtreeElement != null)
					{
						var objectHTMLCollection = item.subtreeElement.children;
						string = [].map.call( objectHTMLCollection,
									function(node){return node.textContent || node.innerText || "";}).join("|");
						var groupedAdors = string.split("|");
						var foundadors = "<div style='font-size: 16px;font-weight: 900'>Groups Contents:</div><br>";
						for (var i=0;i<groupedAdors.length;i++)
						{foundadors += groupedAdors[i]+"<br>";}
					}					
					else
					if(item.subtreeElement == null)
					{
						var foundadors = $("#treeA").find('li[adorname=\"'+sourceador.toUpperCase()+'\"]').attr('assignment');
						foundadors = "<pre>"+foundadors.substring(5)+"</pre>";
					}			 
			 		$('#ContentPanelA').jqxPanel('clearcontent');
					$("#ContentPanelA").jqxPanel('append',"<div style='margin: 10px;'>" + foundadors + "</div>");
			});
			
			
			////display ador treeB
			$('#treeB').bind('select', function (event) {
					var item = $('#treeB').jqxTree('getSelectedItem');
					var sourceador = item.label;
					if(item.subtreeElement != null)
					{
						//now check all the group items to see if their names are alreadsy taken
						var objectHTMLCollection = item.subtreeElement.children;
						string = [].map.call( objectHTMLCollection,
									function(node){return node.textContent || node.innerText || "";}).join("|");
						var groupedAdors = string.split("|");
						var foundadors = "<div style='font-size: 16px;font-weight: 900'>Groups Contents:</div><br>";
						for (var i=0;i<groupedAdors.length;i++)
						{foundadors += groupedAdors[i]+"<br>";}
					}					
					else
					if(item.subtreeElement == null)
					{
						var foundadors = $("#treeB").find('li[adorname=\"'+sourceador.toUpperCase()+'\"]').attr('assignment');
						foundadors = "<pre>"+foundadors.substring(5)+"</pre>";
					}			 
			 		$('#ContentPanelB').jqxPanel('clearcontent');
					$("#ContentPanelB").jqxPanel('append',"<div style='margin: 10px;'>" + foundadors + "</div>");
            });
			
			
			//BUTTONS
			
			
			// Expand All
            $('#ExpandAllsrc').click(function () {$('#treeA').jqxTree('expandAll');});
			$('#ExpandAlldes').click(function () {$('#treeB').jqxTree('expandAll');});

            // Collapse All
            $('#CollapseAllsrc').click(function () {$('#treeA').jqxTree('collapseAll');});
            $('#CollapseAlldes').click(function () {$('#treeB').jqxTree('collapseAll');});
			
			// Remove 
            $('#Remove').click(function () {
                var selectedItem = $('#treeB').jqxTree('selectedItem');
                if (selectedItem != null)
				{
					var con = confirm("Are you sure you want to delete\n"+selectedItem.label);
					if(con==true)
					{
                    	$('#treeB').jqxTree('removeItem', selectedItem.element, false);
                   		$('#treeB').jqxTree('render');					
					}
					else{
						return false;
					}
				}
            });
			
			
			//display element to source
  			$('#Display').click(function (event) {
				var items = $('#treeB').jqxTree('getItems');
  			     //alert("Selected: " + items.toSource());
				 document.write(items.toSource());
 			});
    		
			
			//create string and pass to planEngine	
			$('#CreatePlan').click(function (event) {
				$('#treeB').jqxTree('render');
				var items = $('#treeB').jqxTree('getItems');
				var poststringAdors = "";
				var poststringGroups = "";
				var newGroupIds = 0;
				for (var i=0;i<items.length;i++)
				{
					// if the item is a group
					if(items[i]['subtreeElement']!= null)
					{
						newGroupIds++;
						if((items[i]['id']).substring(0,3)=="src")
						{
							poststringGroups += "||"+(items[i]['id']).substring(3)+"|"+newGroupIds;
						}else{
							poststringGroups += "||"+items[i]['id']+"|"+newGroupIds;
						}
					}
					// if the item is an ador
					var ADRorigin = $("#treeB").find('li[adorname=\"'+(items[i]['label']).toUpperCase()+'\"]').attr('originplan');
					if(ADRorigin=="")
					{
						ADRorigin = "des";
					}
					if(items[i]['subtreeElement']==null)
					{
						if(items[i]['parentId']!=0 && items[i]['parentId']!="null" && items[i]['parentId']!='0' && items[i]['parentId']!=null && (items[i]['parentId']).length>1)
						{
							poststringAdors += "||"+items[i]['label']+"|"+newGroupIds+"|"+ADRorigin;	
						}else{
							poststringAdors += "||"+items[i]['label']+"|"+items[i]['parentId']+"|"+ADRorigin;		
						}
					}					
				}	
				document.getElementById("adors").value = poststringAdors;
				document.getElementById("groups").value = poststringGroups;	
				document.getElementById("create").value = "createplan";
 			});
			
			
			$('li[adortype=Text]').prepend("<span class='entypo-doc-text' style='height: 15px; border: medium none; background-color: transparent; float: left; width: 14px; margin-top: 4px;margin-left: 2px;  margin-right: -2px;'></span>");
			$('li[adortype=Graphic]').prepend("<span class='entypo-picture' style='height: 15px; border: medium none; background-color: transparent; float: left; width: 14px; margin-top: 4px;margin-left: -1px; margin-right: 1px;'></span>");
			$('li[adortype=Visible]').prepend("<span class='entypo-eye' style='height: 15px; border: medium none; background-color: transparent; float: left; width: 14px; margin-top: 4px;'></span>");
			$('li[adortype=Style]').prepend("<span class='entypo-brush' style='height: 15px; border: medium none; background-color: transparent; float: left; width: 14px; margin-top: 4px;'></span>");	
			$('li[groupid] > div').css('font-weight', '900');
			$('li[groupid] > div').css('background-color', '#262626');	
			
			$('#splitterA').bind('expanded',function (event) { 
			$('#ContentPanelA').jqxPanel('width',443);
			});
			
			$('#splitterA').bind('collapsed', function (event) {
			$('#ContentPanelA').jqxPanel('width',643);
			});
			
			$('#splitterB').bind('expanded',function (event) { 
			$('#ContentPanelB').jqxPanel('width',443);
			});
			
			$('#splitterB').bind('collapsed', function (event) {
			$('#ContentPanelB').jqxPanel('width',643);
			});
			

			
		});