<div id="top-horizontal-filters">
    
        <form class="basic_filter" method="get" action="ProjectDetail.php">
		
				<label>Project:</label>
					<select class="drop" name="id">
                   
                    <?php foreach ($projectsList as $rowProjects) { ?>
                        
                        	<option <?php if( isset($code) && $code == $rowProjects['code']) echo 'selected'; ?> value="<?php echo $rowProjects['id']; ?>"><?php echo $rowProjects['code']; ?> &nbsp;</option>
                        
                    <?php } ?>						
					</select>
                    
		          <input type="submit" id="submit" class="button" value="Submit" />
		</form>
        
        <?php if(count($projectsList) != 0) { ?>  
         <form class="basic_filter" style="display: inline;" method="get" action="ComponentDetail.php">
		
				<label>Component:</label>
					<select class="drop" name="id">
                     <?php foreach ($componentsList as $rowComp) { ?>
            
                            <option value="<?php echo $rowComp['id']; ?>"><?php echo $rowComp['name']; ?> &nbsp;</option>
            
                    <?php } ?>				
					</select>
                    <input type="hidden" name="project_id" value="<?php echo $_GET['id']; ?>"/>
                  
		          <input type="submit" id="submit" class="button" value="Submit" />
                  
		</form>
      <?php } else echo 'No Components to select'; ?>
    </div>