<?php

if (!function_exists('Vitals')){
function Vitals($key,$vitals)
{
	
	switch ($key)
	{
	
		//Height
		case "HT":
			if(isset($vitals["HT:"]))		return $vitals["HT:"];
			if(isset($vitals["Hgt"]))		return $vitals["Hgt"];
			if(isset($vitals["HT'"]))		return $vitals["HT'"];
			if(isset($vitals["HT"]))		return $vitals["HT"];
			if(isset($vitals["Ht"]))		return $vitals["Ht"];
			if(isset($vitals["Ht'"]))		return $vitals["Ht'"];
			if(isset($vitals["HT-"]))		return $vitals["HT-"];
			if(isset($vitals["height"]))	return $vitals["height"];
			if(isset($vitals["height_"]))	return $vitals["height_"];
			if(isset($vitals["Height"]))	return $vitals["Height"];
			if(isset($vitals["Height_"]))	return $vitals["Height_"];
		  break;
		  
		//Weight
		case "WT":
			if(isset($vitals["Weight"]))	return $vitals["Weight"];
			if(isset($vitals["Weight_"]))	return $vitals["Weight_"];
			if(isset($vitals["weight"]))	return $vitals["weight"];
			if(isset($vitals["weight_"]))	return $vitals["weight_"];
			if(isset($vitals["Wgt"]))		return $vitals["Wgt"];
			if(isset($vitals["WT"]))		return $vitals["WT"];
			if(isset($vitals["Wt"]))		return $vitals["Wt"];
			if(isset($vitals["wt"]))		return $vitals["wt"];
		  break;
		
		//Bats
		case "BT":
			if(isset($vitals["BBats"]))		return $vitals["BBats"];
			if(isset($vitals["Bats"]))		return $vitals["Bats"];
			if(isset($vitals["BATS"]))		return $vitals["BATS"];
			if(isset($vitals["bats"]))		return $vitals["bats"];
			if(isset($vitals["BT"]))		return $vitals["BT"];
			if(isset($vitals["bt"]))		return $vitals["bt"];
			if(isset($vitals["Bat"]))		return $vitals["Bat"];
		  break;
		
		//Throws
		case "TH":
			if(isset($vitals["TThrows"]))	return $vitals["TThrows"];
			if(isset($vitals["Throws"]))	return $vitals["Throws"];
			if(isset($vitals["throws"]))	return $vitals["throws"];
			if(isset($vitals["THROWS"]))	return $vitals["THROWS"];
			if(isset($vitals["th"]))		return $vitals["th"];
			if(isset($vitals["TH"]))		return $vitals["TH"];
			if(isset($vitals["Thr"]))		return $vitals["Thr"];
		  break;
		
		//Born
		case "BORN":
			if(isset($vitals["Born"]))		return $vitals["Born"];
			if(isset($vitals["Born_"]))		return $vitals["Born_"];
			if(isset($vitals["brn_"]))		return $vitals["brn_"];
			if(isset($vitals["born_"]))		return $vitals["born_"];
			if(isset($vitals["BORN"]))		return $vitals["BORN"];
			if(isset($vitals["born"]))		return $vitals["born"];
			if(isset($vitals["born_"]))		return $vitals["born_"];
			if(isset($vitals["Born_long"]))	return $vitals["Born_long"];
			if(isset($vitals["dob"]))		return $vitals["dob"];
		  break;
		
		//Home
		case "HOME":
			if(isset($vitals["HM"]))				return $vitals["HM"];
			if(isset($vitals["Hometown"]))			return $vitals["Hometown"];
			if(isset($vitals["hometown"]))			return $vitals["hometown"];
			if(isset($vitals["Hometown_"]))			return $vitals["Hometown_"];
			if(isset($vitals["hometown_"]))			return $vitals["Hometown_"];
			if(isset($vitals["Home"]))				return $vitals["Home"];
			if(isset($vitals["HOME"]))				return $vitals["HOME"];
			if(isset($vitals["Home_"]))				return $vitals["Home_"];
			if(isset($vitals["home_"]))				return $vitals["home_"];
			if(isset($vitals["home"]))				return $vitals["home"];
			if(isset($vitals["POB-state-long"]))	return $vitals["POB-state-long"];
			if(isset($vitals["Residence"]))			return $vitals["Residence"];
		  break;
		
		//Acquired
		case "ACQ":
			if(isset($vitals["Acquired"]))	return $vitals["Acquired"];
			if(isset($vitals["AC"]))		return $vitals["AC"];
			if(isset($vitals["Ac"]))		return $vitals["Ac"];
			if(isset($vitals["Acqu"]))		return $vitals["Acqu"];
			if(isset($vitals["acquired"]))	return $vitals["acquired"];
			if(isset($vitals["ACQUIRED"]))	return $vitals["ACQUIRED"];
			if(isset($vitals["ACQ"]))		return $vitals["ACQ"];
			if(isset($vitals["acq"]))		return $vitals["acq"];
			if(isset($vitals["Acq"]))		return $vitals["Acq"];
		  break;
		  
		//Drafted 
		case "DR":
			if(isset($vitals["DRL"]))		return $vitals["DRL"];
			if(isset($vitals["drf_"]))		return $vitals["drf_"];
			if(isset($vitals["DR"]))		return $vitals["DR"];
			if(isset($vitals["DRAFTED"]))	return $vitals["DRAFTED"];
			if(isset($vitals["drafted"]))	return $vitals["drafted"];
			if(isset($vitals["Drafted"]))	return $vitals["Drafted"];
			if(isset($vitals["drafted_"]))	return $vitals["drafted_"];
			if(isset($vitals["Drafted_"]))	return $vitals["Drafted_"];
			if(isset($vitals["Drafted_S"]))	return $vitals["Drafted_S"];
			if(isset($vitals["drafted2"]))	return $vitals["drafted2"];
			if(isset($vitals["Draft"]))		return $vitals["Draft"];
			if(isset($vitals["draft"]))		return $vitals["draft"];
			if(isset($vitals["draft_"]))	return $vitals["draft_"];
			if(isset($vitals["DD"]))		return $vitals["DD"];
		  break;
		  
		//College
		case "COL":
			if(isset($vitals["College"]))	return $vitals["College"];
			if(isset($vitals["Col"]))		return $vitals["Col"];
			if(isset($vitals["col"]))		return $vitals["col"];
			if(isset($vitals["COLLEGE"]))	return $vitals["COLLEGE"];
			if(isset($vitals["COL"]))		return $vitals["COL"];
			if(isset($vitals["college"]))	return $vitals["college"];
		  break;
		  
		//Played With
		case "PW":
			if(isset($vitals["PlayedWith"]))return $vitals["PlayedWith"];
			if(isset($vitals["played_with"]))return $vitals["played_with"];
		  break;
		
		//Years Pro In NFL
		case "YRSPRO":
			if(isset($vitals["Yrs_Pro"]))	return $vitals["Yrs_Pro"];
			if(isset($vitals["experience"]))return $vitals["experience"];
			if(isset($vitals["Years_In_NFL"]))return $vitals["Years_In_NFL"];
		  break;
		
		//Age
		case "AGE":
			if(isset($vitals["Age"]))		return $vitals["Age"];
			if(isset($vitals["age"]))		return $vitals["age"];
			if(isset($vitals["AGE"]))		return $vitals["AGE"];
		  break;

		//Twitter
		case "TW":
			if(isset($vitals["twitter"]))	return $vitals["twitter"];
		  break;

		//High School
		case "HS":
			if(isset($vitals["HS"]))	return $vitals["HS"];
			if(isset($vitals["HS_"]))	return $vitals["HS_"];
			if(isset($vitals["hs"]))	return $vitals["hs"];
			if(isset($vitals["hs_"]))	return $vitals["hs_"];
			if(isset($vitals["Hs"]))	return $vitals["Hs"];
			if(isset($vitals["Hs_"]))	return $vitals["Hs_"];
			if(isset($vitals["highschool"]))	return $vitals["highschool"];
			if(isset($vitals["high_school"]))	return $vitals["high_school"];

		  break;
	}

	return '';
}}

?>