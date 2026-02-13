
<div id="top-horizontal-filters">
    
        <form class="basic_filter" method="get" action="ProjectDetail.php">
		
				<label>Project:</label>
					<select class="drop" name="id">
                    <?php foreach ($projectsList as $rowProjects) { ?>
                        
                        	<option <?php if(isset($project_id) && $project_id == $rowProjects['id']) echo 'selected'; ?> value="<?php echo $rowProjects['id']; ?>"><?php echo $rowProjects['code']; ?> &nbsp;</option>
                        
                    <?php } ?>						
					</select>
                    
                    <input type="submit" id="submit" class="button" value="Submit" />
			
		</form>
    
    </div>
