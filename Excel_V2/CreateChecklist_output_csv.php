<?php

class CreateChecklistOutputCSV extends CreateChecklistOutput {

    public function __construct($new_file_name) {
        $fp = fopen($new_file_name, "w");
        $doc = array();
        $column_heads = array (
            'Title'=>0,'CardNumber'=>1,'ImageFront'=>2,'ImageBack'=>3,'Year'=>4,'Team'=>5,
            'TeamLogo'=>6, 'Name'=>7,'FirstName'=>8,'LastName'=>9,'SKU'=>10,'nodeReferenceId'=>11,'Order'=>12
        );

        foreach($column_heads as $kh=>$ch) {
            $doc[0][$ch] = $kh;
        }

        foreach(self::$components as $component) {
            $subsets = self::$subsetsTable->fetchByComponent($component, 'name');
            foreach($subsets as $subset) {
                $res_subject = self::get_subjects_res($subset['id']);
                $subjects = array();
                while($subject = mysql_fetch_assoc($res_subject)) {
                    $subject['card_number'] = trim($subject['card_number']);
                    if(empty($subject['card_number']))
                        $subject['card_number'] = self::find_card_number($subject['card_id'], $subject['plate_number']);
                    $subjects[] = $subject;
                }
                usort($subjects, array('CreateChecklistOutput', 'sort_subjects_card_num'));
                $subjects_in_sub = array();
                foreach($subjects as $subject) {
                    $unq_name_str = "{$subject['card_id']}-{$subject['player_name']}";

                    // if a player with this name was already shown on panel, skip
                    if(isset($subjects_in_sub[$unq_name_str])) {
                        if($subjects_in_sub[$unq_name_str]['plate_number'] == $subject['plate_number'] &&
                            $subjects_in_sub[$unq_name_str]['card_number'] == $subject['card_number']) {
                            continue;
                        } else if($subjects_in_sub[$unq_name_str]['plate_number'] != $subject['plate_number'] &&
                            $subjects_in_sub[$unq_name_str]['card_number'] == $subject['card_number']) {
                            continue;
                        }
                    }

                    $year = '20'.substr(self::$project['code'], 0, 2);

                    if(!empty($subject['card_title']))
                        $doc[$this->current_row][$column_heads['Title']] = "{$subject['card_title']}";
                    else
                        $doc[$this->current_row][$column_heads['Title']] = "{$year} {$subject['player_name']}";

                    $doc[$this->current_row][$column_heads['CardNumber']] = "{$subject['card_number']}";
                    $doc[$this->current_row][$column_heads['ImageFront']] = '';
                    $doc[$this->current_row][$column_heads['ImageBack']] = '';
                    $doc[$this->current_row][$column_heads['Year']] = "{$year}";
                    $doc[$this->current_row][$column_heads['Team']] = "{$subject['team']}";
                    $doc[$this->current_row][$column_heads['TeamLogo']] = '';
                    $doc[$this->current_row][$column_heads['Name']] = "{$subject['player_name']}";
                    $doc[$this->current_row][$column_heads['FirstName']] = "{$subject['first_name']}";
                    $doc[$this->current_row][$column_heads['LastName']] = "{$subject['last_name']}";
                    $doc[$this->current_row][$column_heads['SKU']] = '';
                    $doc[$this->current_row][$column_heads['nodeReferenceId']] = "{nodeReferenceId}";
                    $doc[$this->current_row][$column_heads['Order']] = '';

                    $subjects_in_sub[$unq_name_str] = $subject;
                    $this->current_row++;
                }
            }
        }

        foreach ($doc as $row) {
            //fputcsv($fp, $row);
            self::fputcsv_custom($fp, $row);
        }

        fclose($fp);
    }

    // fputcsv() doesn't always enclose values in quotes and doesn't have a setting to force it to
    // Had to roll our own function to always force csv values to be enclosed in double quotes
    public static function fputcsv_custom($file_handle, $data_array, $enclosure = '"',
                                          $field_sep = ",", $record_sep = "\n") {
        self::csv_esc(false, $enclosure);
        $data_array=array_map(array( 'CreateChecklistOutputCSV', 'csv_esc' ),$data_array);
        $imploded_row_str = "";

        // the reson for not just imploding is because they only want columns with values to be quoted
        // if column is empty don't quote it
        foreach($data_array as $da) {
            if(!empty($da)) {
                $imploded_row_str .= "\"{$da}\",";
            } else {
                $imploded_row_str .= ",";
            }
        }
        // get rid of trailing comma that creates a phantom column
        $imploded_row_str = substr($imploded_row_str, 0, -1);
        $final_column_str = $imploded_row_str;

        return fputs($file_handle, $final_column_str . $record_sep);
    }

    public static function csv_esc($in, $enclosure=false) {
        static $enc;
        if ($enclosure===false) {
            return str_replace($enc, '""', $in);
        }
        $enc=$enclosure;
    }
}

?>