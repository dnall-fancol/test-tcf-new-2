(function ($) {
	$.StickyTableHeaders = function (el, options) {
		var base = this;

		base.$el = $(el);
		base.el = el;
		base.$el.data('StickyTableHeaders', base);

		base.init = function () {
			base.options = $.extend({}, $.StickyTableHeaders.defaultOptions, options);

			base.$el.each(function () {
				var $this = $(this);
				$this.wrap('<div class="divTableWithFloatingHeader" style="position:relative"></div>');

				var originalHeader = $('thead:first', this);
				originalHeader.before(originalHeader.clone());
				var clonedHeader = $('thead:first', this);

				clonedHeader.addClass('tableFloatingHeader');
				clonedHeader.css('position', 'fixed');
				clonedHeader.css('top', '0px');
				clonedHeader.css('left', $this.css('margin-left'));
				clonedHeader.css('display', 'none');

				originalHeader.addClass('tableFloatingHeaderOriginal');

				// enabling support for jquery.tablesorter plugin
				$this.bind('sortEnd', function (e) { base.updateCloneFromOriginal(originalHeader, clonedHeader); });
			});

			base.updateTableHeaders();
			$(window).scroll(base.updateTableHeaders);
			$(window).resize(base.updateTableHeaders);
		};

		base.updateTableHeaders = function () {
			base.$el.each(function () {
				var $this = $(this);
				var $window = $(window);

				var fixedHeaderHeight = isNaN(base.options.fixedOffset) ? base.options.fixedOffset.height() : base.options.fixedOffset;

				var originalHeader = $('.tableFloatingHeaderOriginal', this);
				var floatingHeader = $('.tableFloatingHeader', this);
				var offset = $this.offset();
				var scrollTop = $window.scrollTop() + fixedHeaderHeight;
				var scrollLeft = $window.scrollLeft();

				if ((scrollTop > offset.top) && (scrollTop < offset.top + $this.height())) {
					floatingHeader.css('top', fixedHeaderHeight + 'px');
					floatingHeader.css('margin-top', 0);
					floatingHeader.css('left', (offset.left - scrollLeft) + 'px');
					floatingHeader.css('display', 'block');

					base.updateCloneFromOriginal(originalHeader, floatingHeader);
				}
				else {
					floatingHeader.css('display', 'none');
				}
			});
		};

		base.updateCloneFromOriginal = function (originalHeader, floatingHeader) {
			// Copy cell widths and classes from original header
			$('th', floatingHeader).each(function (index) {
				$this = $(this);
				var origCell = $('th', originalHeader).eq(index);
				$this.removeClass().addClass(origCell.attr('class'));
				$this.css('width', origCell.width()+1); // +1 is a hack for border-collapse
			});

			// Copy row width from whole table
			floatingHeader.css('width', originalHeader.width());
		};

		base.init();
	};

	$.StickyTableHeaders.defaultOptions = {
		fixedOffset: 0
	};

	$.fn.stickyTableHeaders = function (options) {
		return this.each(function () {
			(new $.StickyTableHeaders(this, options));
		});
	};

})(jQuery);

$('.tableFloatingHeader th').live('click', function() {
    var th_index = $(this).index();
    $('.tableFloatingHeaderOriginal').find('th:eq('+th_index+')').trigger('click');
    $(window).trigger('scroll');
});