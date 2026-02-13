$('a.view_licensor').live('click', function(e) {
    var strWindowFeatures = "menubar=no,toolbar=no,location=no,resizable=yes,scrollbars=yes,status=yes,width=800,height=670";
    window.open($(this).attr('href'), "Licensor", strWindowFeatures);
    e.preventDefault();
    return false;
});