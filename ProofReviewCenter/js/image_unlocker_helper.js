$('.unlockImages').live('click', function() {
    var $that_a = $(this);
    var $that_psp_row = $that_a.closest('tr');
    var card_panel_id = $that_a.attr('data-card-panel-id');
    var card_panel_side = $that_a.attr('data-card-panel-side');
    var proof_set_page_id = $that_psp_row.attr('id');

    var cpsImageUnlocker = new ImageUnlocker({
        cardPanelId: card_panel_id,
        cardPanelSide: card_panel_side,
        anchor: $that_a,
        proofSetPageId: proof_set_page_id
    });

    cpsImageUnlocker.initPopup();
});