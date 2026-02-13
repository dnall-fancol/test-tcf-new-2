<span id="project_info_holder"> 
    <b>Project:</b>
    <select id="project_sell_sheet_select">
        <option value="0">Project</option>
        <?php
            $dir = "\\\\192.168.14.202\\main\\t\\topps\CARDS\\Sales_Images"; 
            
            $glob = glob($dir."\\*");
            foreach ($glob as $path) {
                $file = basename($path);
                $code = current(explode('_', $file));
                $projects[$code] = $code;
            }

            foreach($projects as $project_) {
                if(strpos($project_, '.') === false){
                    if(isset($project_id) && $project_ == $project_id){
                        $selected = " selected='selected' ";
                        $project_code = $project_['code'];
                    }else
                        $selected = '';
                    echo "<option {$selected} value='{$project_}'>{$project_}</option>";
                }
            }
        ?>
    </select>
    
    <b id="component_select_label_wrap">Subset:</b>
    <select id="component_select">        
    <?php 
        echo "<option value=''>Select</option>";

        if($project_code != ''){
            
            $image = '';  
            $files = glob($dir."\\{$project_code}*");
            $subsets = array();
            $images_arr = array();
            $subsetsTable = new Subsets();

            foreach($files as $files_) {    
                if($files_ == "." || $files_ == ".." || $files_ == ".DS_Store") continue;   
                if(is_dir($dir.'\\'.$files_)) continue; 
                    
                    $img = str_replace($dir.'\\', '', $files_);
                    $image = substr($img , 0, 11);
                    $subset = $subsetsTable->getByCardName($image); 

                    if(isset($subset->name)){
                        
                        $images_arr[$subset->name][] = $img;  
                        if(substr_count($files_, '.psd') > 0)continue;
                        if (!in_array($subset->name, $subsets)) {
                            array_push($subsets, $subset->name);

                            if($subset->id == $subset_id)
                                $selected = " selected='selected' ";
                            else
                                $selected = '';
                                
                            echo "<option {$selected} value='{$subset->id}'>{$subset->name}</option>";
                        }
                    }
            }
        }

    ?>
    </select>
</span>