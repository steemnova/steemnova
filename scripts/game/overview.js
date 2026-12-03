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
		// Square scene: 760px, at most 90% of viewport width and height, minus Fancybox chrome (2 * (padding + margin),
		// title below the box) so Fancybox does not shrink the box and clip the scene. Fancybox measures AJAX content
		// before the fragment's stylesheet is loaded, so the size is passed explicitly.
		var padding = 10, margin = 20, chrome = 2 * (padding + margin);
		var size = Math.floor(Math.min(760,
			Math.min($(window).width() * 0.9, $(window).width() - chrome),
			Math.min($(window).height() * 0.9, $(window).height() - chrome - 40)));
		$.fancybox({
			margin: margin,
			autoDimensions: false,
			width: size,
			height: size,
			scrolling: 'no',
			type: 'ajax',
			href: $(this).attr('href'),
			title: $('<div>').text($(this).attr('data-title')).html(), // Fancybox renders the title as HTML; planet names are user input.
			padding: padding,
			hideOnOverlayClick: true,
			enableEscapeButton: true,
			showCloseButton: true,
			onStart: function() {
				// dark space frame for the Planetview only (styles in planetview.css)
				$('#fancybox-wrap').addClass('planetview-modal');
			},
			onComplete: function() {
				planetviewStart();
			},
			onClosed: function() {
				planetviewStop();
				$('#tooltip').hide();
				$('#fancybox-wrap').removeClass('planetview-modal');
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
		if(layer.hasClass('planetview-orbit') && planetviewScene) {
			planetviewScene.pause();
		}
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

// Planetview orbit animation (see docs/specs/planetview.md, "Orbit-Animation").
// Angle = 2*PI * (phase + t / period) with t = wall-clock seconds, so stations stand elsewhere on every opening.
// Orbit ellipse: x = 50 + radius * cos(angle), y = 50 + radius * squash * sin(angle) (percent of the scene);
// sin(angle) < 0 is the upper half = behind the sphere.
var planetviewScene = null;

function PlanetviewScene(scene) {
	var self = this;
	this.scene = scene;
	this.items = [];
	this.frame = null;
	this.pausedAt = null;
	this.offset = 0; // milliseconds spent paused, keeps the motion continuous after a pause
	this.reducedMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

	scene.find('.planetview-orbit').each(function() {
		var el = $(this);
		self.items.push({
			el: el,
			radius: parseFloat(el.attr('data-radius')),
			squash: parseFloat(el.attr('data-squash')),
			period: parseFloat(el.attr('data-period')),
			phase: parseFloat(el.attr('data-phase'))
		});
	});

	// Hover over an orbit Megastruktur pauses all orbits until the mouse leaves the scene.
	scene.on('mouseenter.planetview', '.planetview-orbit', function() {
		self.pause();
	});
	scene.on('mouseleave.planetview', function() {
		self.resume();
	});
	// Touch: a tap on the scene outside an orbit Megastruktur resumes the orbits.
	scene.on('touchstart.planetview', function(e) {
		if(!$(e.target).closest('.planetview-orbit').length) {
			self.resume();
		}
	});
}

PlanetviewScene.prototype.render = function(now) {
	var t = (now - this.offset) / 1000;
	for(var i = 0; i < this.items.length; i++) {
		var item = this.items[i];
		if(!(item.period > 0)) {
			continue;
		}
		var angle = 2 * Math.PI * (item.phase + t / item.period);
		var depth = Math.sin(angle); // -1 back (top) .. 1 front (bottom)
		var front = depth >= 0;
		var scale = 0.85 + 0.15 * (depth + 1) / 2;
		var brightness = 0.55 + 0.45 * (depth + 1) / 2;
		var transform = 'translate(-50%,-50%) scale(' + scale.toFixed(3) + ')';
		item.el[0].style.left = (50 + item.radius * Math.cos(angle)).toFixed(3) + '%';
		item.el[0].style.top = (50 + item.radius * item.squash * depth).toFixed(3) + '%';
		item.el[0].style.webkitTransform = transform;
		item.el[0].style.transform = transform;
		item.el[0].style.filter = 'brightness(' + brightness.toFixed(3) + ')';
		item.el[0].style.webkitFilter = item.el[0].style.filter;
		item.el[0].style.zIndex = front ? 5000 : -1;
		if(item.front !== front) {
			item.front = front;
			item.el.toggleClass('planetview-orbit-back', !front);
		}
	}
	if(!this.ready) {
		this.ready = true;
		this.scene.find('.planetview-orbit').addClass('planetview-orbit-ready');
	}
};

PlanetviewScene.prototype.start = function() {
	var self = this;
	this.render(new Date().getTime());
	if(this.reducedMotion || !window.requestAnimationFrame || !this.items.length) {
		return;
	}
	var tick = function() {
		if(self.pausedAt === null) {
			self.render(new Date().getTime());
		}
		self.frame = window.requestAnimationFrame(tick);
	};
	this.frame = window.requestAnimationFrame(tick);
};

PlanetviewScene.prototype.stop = function() {
	if(this.frame !== null && window.cancelAnimationFrame) {
		window.cancelAnimationFrame(this.frame);
	}
	this.frame = null;
	this.scene.off('.planetview');
};

PlanetviewScene.prototype.pause = function() {
	if(this.pausedAt === null) {
		this.pausedAt = new Date().getTime();
	}
};

PlanetviewScene.prototype.resume = function() {
	if(this.pausedAt !== null) {
		this.offset += new Date().getTime() - this.pausedAt;
		this.pausedAt = null;
	}
};

function planetviewStart() {
	planetviewStop();
	var scene = $('#fancybox-content .planetview-scene');
	if(scene.length) {
		planetviewScene = new PlanetviewScene(scene.first());
		planetviewScene.start();
	}
}

function planetviewStop() {
	if(planetviewScene) {
		planetviewScene.stop();
		planetviewScene = null;
	}
}
