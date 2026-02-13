<?php require_once('../login/loginChecker.php'); ?>
<div id="header">
    <div id="logo">
        <img src="../images/logo.png" title="Topps Card Factory"/>
    </div>
</div>
<script type="text/javascript">
    try {
        if (jQuery) {
            $(document).ready(function () {
                var headerSearchInput = $('#header_search_input');
                if (headerSearchInput.length > 0) {
                    headerSearchInput.keypress(function (e) {
                        var keycode = (e.keyCode ? e.keyCode : e.which);
                        if (keycode == '13') {
                            $.getJSON(
                                '../Search/headerSearch.php',
                                {q: headerSearchInput.val()},
                                parseHeaderSearchResults
                            )
                        }
                    });
                    headerSearchInput.focus(function () {
                        $(this).css({opacity: 1});
                    }).blur(function () {
                        $(this).css({opacity: .1});
                    });
                }

                $('#header_search_input_wrap').show();
            });

            function parseHeaderSearchResults(results) {
                var header_search_results = $('#header_search_results');
                header_search_results.empty();
                $.each(results, function () {
                    header_search_results.append('<li><a target="_blank" href="' + this.link + '">' + this.text + '</a></li>');
                });
                header_search_results.show(0, function () {
                    $('html, body').animate({
                            scrollTop: $("#header_search_results").offset().top
                        },
                        200
                    );
                });

            }

            var inFormOrLink;
            $('a').live('click', function () {
                inFormOrLink = true;
            });
            $('form').bind('submit', function () {
                inFormOrLink = true;
            });

            $(window).bind("unload", function () {
                if (inFormOrLink == true) {
                    return inFormOrLink;
                } else {
                    $.ajax({
                        type: "POST",
                        async: true,
                        url: "<?php echo str_replace('http://', 'https://', URL_APPLICATION_BASE); ?>includes/deleteUserSessionEntry.php",
                        data: "deleteUserSessionEntry=1",
                    });
                }
            });
        }
    }
    catch (e) {
    }

    try {
        if (MooTools && !jQuery) {
            var inFormOrLink;
            $$('a').addEvent('click', function () {
                inFormOrLink = true;
            });
            $$('form').addEvent('submit', function () {
                inFormOrLink = true;
            });

            $(window).addEvent("unload", function () {
                if (inFormOrLink == true) {
                    return inFormOrLink;
                }
                else {
                    var obj = {
                        method: 'post',
                        url: '<?php echo str_replace('http://', 'https://', URL_APPLICATION_BASE); ?>includes/deleteUserSessionEntry.php'
                    }

                    var myRequest = new Request(obj);
                    myRequest.send('deleteUserSessionEntry=1');
                }
            });
        }
    }
    catch (ee) {
    }
</script>