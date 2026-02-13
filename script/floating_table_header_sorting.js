$('.tableFloatingHeader th').live('click', function() {
    var th_index = $(this).index();
    $('.tableFloatingHeaderOriginal').find('th:eq('+th_index+')').trigger('click');
    $(window).trigger('scroll');
});