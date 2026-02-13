try {
    if (jQuery) {
        function checkIfUserLoggedIn() {
            $.ajax({
                type: "GET",
                dataType: "json",
                url: "../api/checkIfUserLoggedIn.php",
                cache: false,
                success: function(res) {
                    //console.log(res);
                    if(res && res.hasOwnProperty('isLoggedIn') && res['isLoggedIn'] === false) {
                        window.location = res['loginUrl'];
                    }
                }
            });
        }

        $(document).ready(function() {
            setInterval(checkIfUserLoggedIn,40000);
        });
    }
} catch (e) { }