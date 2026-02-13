<?php




$grep_file = file_get_contents('grep.txt');
$text_file = file_get_contents('text.txt');

$grep_array = explode("\n",$grep_file);

//var_dump($grep_array);

$manipulated_text = $text_file;

foreach($grep_array as $search)
{
	//$pattern = '/(?<!<i>)'.$search.'(?!=<\/i>)/ig';

	$manipulated_text =  str_replace($search,"<i>".$search."</i>",$manipulated_text);
	//echo $search."<br/>";
}

file_put_contents('output.txt',$manipulated_text);




















 ?>