function ScheduleHealthBar(bar) {
    this.bar = bar;
}

ScheduleHealthBar.prototype.showBar = function() {
    var wrap = $('#healthBarWrap_'+this.bar.scheduleId);

    if(wrap.length) {
        wrap.progressbar({
            value: this.bar.percentComplete
        });

        wrap.find(".ui-progressbar-value").css({
            "background": '#'+this.bar.statusColor
        });
    }
}

function getHealthBars(scheduleIds) {
    $.getJSON('script-schedule-health-bar.php', { scheduleIds : scheduleIds.join(',') }, function(bars) {
        $.each(bars, function() {
            var bar = new ScheduleHealthBar(this);
            bar.showBar();
        });
    });
}