function vld_project_code(code) {
	return (str_len_equals(code, 6)) ? true : false;
}

function str_len_greater(str, len) {
	return (str.length > len) ? true : false;
}

// checks if the number of characters in string equals the argument
function str_len_equals(str, len) {
	return (str.length === len) ? true : false;
}