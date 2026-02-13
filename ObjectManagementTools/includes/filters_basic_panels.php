<div id="top-horizontal-filters">
    
        <form class="basic_filter" method="get" action="ProjectDetail.php">
		
				<label>Project:</label>
					<select class="drop" name="id">
                    <?php while($row = mysql_fetch_assoc($dbResult)) { ?>
                        
                        	<option <?php if( isset($_GET['project_id']) && $_GET['project_id'] == $row['id']) echo 'selected'; ?> value="<?php echo $row['id']; ?>"><?php echo $row['code']; ?> &nbsp;</option>
                        
                    <?php } ?>						
					</select>
                    
                    <input type="submit" id="submit" class="button" value="Submit" />
			
		</form>
        
        <form class="basic_filter" method="get" action="ComponentDetail.php">
		
				<label>Component:</label>
					<select class="drop" name="id">
                     <?php while($rowComp = mysql_fetch_assoc($dbResComp)) { ?>
            
                            <option <?php if(isset($component_id) && $component_id == $rowComp['id']) echo 'selected'; ?> value="<?php echo $rowComp['id']; ?>"><?php echo $rowComp['name']; ?> &nbsp;</option>
            
                    <?php } ?>				
					</select>
                    
                    <input type="hidden" name="project_id" value="<?php echo $_GET['project_id']; ?>"/>
                    <input type="hidden" name="component_id" value="<?php if(isset($component_id)) echo $component_id; ?>"/>
		
			     	<input type="submit" id="submit" class="button" value="Submit" />
			
		</form>
         
        <form class="basic_filter" method="get" action="SubsetDetail.php">
		
				<label>Subset:</label>
					<select class="drop" name="id">
                    
                    <?php while($rowSub = mysql_fetch_assoc($dbRes)) { ?>
                    
                    	<option <?php if( isset($id) && $id == $rowSub['id']) echo 'selected'; ?> value="<?php echo $rowSub['id']; ?>"><?php echo $rowSub['name']; ?> &nbsp;</option>
                    
                    <?php } ?>
                    
					</select>
                    
                    <input type="hidden" name="project_id" value="<?php echo $_GET['project_id']; ?>"/>
                    <input type="hidden" name="component_id" value="<?php if(isset($component_id)) echo $component_id; ?>"/>
                    		
			     	<input type="submit" id="submit" class="button" value="Submit" />
			
		</form>
        
        <?php if(mysql_num_rows($dbResPanels) != 0) { ?>  
        <form class="basic_filter" method="get" action="CardList.php">
		
				<label>Panel:</label>
					<select class="drop" name="panel_id">
                    
                    <?php while($rowSubPanels = mysql_fetch_assoc($dbResPanels)) { ?>
                    
                    	<option <?php if(isset($_GET['panel_id']) && $_GET['panel_id'] == $rowSubPanels['id']) echo 'selected'; ?> value="<?php echo $rowSubPanels['id']; ?>"><?php echo $rowSubPanels['panel_code']; ?> &nbsp;</option>
                    
                    <?php } ?>
             
					</select>
                    
                    <input type="hidden" name="id" value="<?php echo $_GET['id']; ?>"/>       
			        <input type="hidden" name="project_id" value="<?php echo $_GET['project_id']; ?>"/>
                    <input type="hidden" name="component_id" value="<?php if(isset($component_id)) echo $component_id; ?>"/>
                    		
			     	<input type="submit" id="submit" class="button" value="Submit" />
			
		</form>
        <?php } else echo 'No panels to select'; ?>
    
    </div>