$(document).ready(function()
{
	window.setInterval(function() {
		$('.fleets').each(function() {
			var s		= $(this).data('fleet-time') - (serverTime.getTime() - startTime) / 1000;
			if(s <= 0) {
				$(this).text('-');
			} else {
				$(this).text(GetRestTimeFormat(s));
			}
		})
	}, 1000);
	
	window.setInterval(function() {
		$('.timer').each(function() {
			var s		= $(this).data('time') - (serverTime.getTime() - startTime) / 1000;
			if(s == 0) {
				window.location.href = "game.php?page=overview";
			} else {
				$(this).text(GetRestTimeFormat(s));
			}
		});
	}, 1000);
});

$(document).ready(function()
{
	// Planetview modal: the planet image opens the AJAX page in Fancybox (planets only, the link is not rendered for moons).
	$('a.planetview-open').click(function(e) {
		e.preventDefault();
		$.fancybox({
			type: 'ajax',
			href: $(this).attr('href'),
			title: $('<div>').text($(this).attr('data-title')).html(), // Fancybox renders the title as HTML; planet names are user input.
			padding: 10,
			hideOnOverlayClick: true,
			enableEscapeButton: true,
			showCloseButton: true,
			onClosed: function() {
				$('#tooltip').hide();
			}
		});
	});

	// Touch: first tap on a layer shows its tooltip, second tap on the same layer follows the link.
	// Emulated mouse events follow touchend, so a click shortly after touchstart counts as a tap.
	var lastTouchTime = 0;
	$(document).on('touchstart', '.planetview-layer', function() {
		lastTouchTime = new Date().getTime();
	});
	$(document).on('click', '.planetview-layer', function(e) {
		var layer = $(this);
		var isTap = new Date().getTime() - lastTouchTime < 1000;
		if(!isTap || layer.hasClass('planetview-tapped')) {
			return true;
		}
		e.preventDefault();
		$('.planetview-layer.planetview-tapped').removeClass('planetview-tapped');
		layer.addClass('planetview-tapped');
		var offset = layer.offset();
		$('#tooltip').html(layer.attr('data-tooltip-content')).css({
			top: offset.top + layer.outerHeight() + 5,
			left: offset.left
		}).show();
		return false;
	});
});
