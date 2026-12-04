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
				// The page knows the Bebauung; replace the provisional title from the overview link (text, not HTML).
				var title = $('#fancybox-content .planetview').attr('data-title');
				if(title) {
					$('#fancybox-title-float-main').text(title);
				}
				planetviewStart();
			},
			onClosed: function() {
				planetviewStop();
				$('#tooltip').hide();
				$('#fancybox-wrap').removeClass('planetview-modal');
			}
		});
	});


	// Touch: first tap on a Megastruktur shows its tooltip (orbit: also pauses), second tap on the same one follows the link.
	// Emulated mouse events follow touchend, so a click shortly after touchstart counts as a tap.
	var lastTouchTime = 0;
	$(document).on('touchstart', '[data-planetview-hit]', function() {
		lastTouchTime = new Date().getTime();
	});
	$(document).on('click', '[data-planetview-hit]', function(e) {
		var isTap = new Date().getTime() - lastTouchTime < 1000;
		if(!isTap || this.getAttribute('data-tapped')) {
			return true;
		}
		e.preventDefault();
		if(planetviewScene) {
			planetviewScene.tap(this);
		}
		var box = this.getBoundingClientRect();
		$('#tooltip').html($(this).attr('data-tooltip-content')).css({
			top: box.bottom + $(window).scrollTop() + 5,
			left: box.left + $(window).scrollLeft()
		}).show();
		return false;
	});
});

// Planetview: procedural Coruscant scene (docs/specs/planetview.md, "Megastrukturen: Bildsprache (Coruscant)",
// docs/adr/0001-procedural-svg-megastructures.md). The page passes the View-Model as JSON in data-scene; everything is
// drawn here as SVG in the viewBox 0..100 of the four layers of page.planetview.default.tpl.
//
// Stadtknoten: group translate(x y) rotate(rotation) scale(squash 1) = flat ellipse on the sphere; the glyph is
// counter-rotated so it is projected upright. Tier rules: PLANETVIEW_TIERS, glyphs: PLANETVIEW_GLYPHS, colours: config
// categories. Procedural details are deterministic per building (seed = element id).
// Orbitalring: ellipse around 50/50 (rx = radius, ry = radius * squash, rotate(tilt 50 50)); the whole ring lies below the
// sphere (back layer), the lower half is repeated above it (glow layer). Traffic angle = 2*PI * (phase + t / period),
// t = wall-clock seconds; sin(angle) < 0 = back half (below the sphere).
var planetviewScene = null;

var PLANETVIEW_SVG = 'http://www.w3.org/2000/svg';

// Per tier 1..5: concentric rings (fraction of the node radius), spokes, extra arc segments, city light specks, glow.
var PLANETVIEW_TIERS = [
	{ rings: [0.8, 0.4], spokes: 2, arcs: 1, specks: 14, glow: 0.2, opacity: 1 },
	{ rings: [0.85, 0.5], spokes: 2, arcs: 1, specks: 16, glow: 0.18, opacity: 0.95 },
	{ rings: [0.92, 0.62, 0.34], spokes: 3, arcs: 2, specks: 16, glow: 0.16, opacity: 0.88 },
	{ rings: [0.95, 0.7, 0.45, 0.22], spokes: 4, arcs: 2, specks: 24, glow: 0.18, opacity: 0.86 },
	{ rings: [1, 0.78, 0.56, 0.34, 0.16], spokes: 5, arcs: 3, specks: 32, glow: 0.2, opacity: 0.85 }
];

// Centre symbols, stroked paths in a box of -1..1 (y down).
var PLANETVIEW_GLYPHS = {
	1: 'M-0.75 -0.25 Q0 -0.95 0.75 -0.25 M0 -0.62 L0 0.85',	// metal mine: pickaxe
	2: 'M0 -0.85 L0.55 -0.2 L0 0.85 L-0.55 -0.2 Z M-0.55 -0.2 L0.55 -0.2',	// crystal mine: crystal
	3: 'M0 -0.85 Q0.65 0 0.55 0.3 A0.55 0.55 0 0 1 -0.55 0.3 Q-0.65 0 0 -0.85 Z',	// deuterium: drop
	6: 'M0 -0.5 L0 0.7 M0 -0.5 Q-0.4 -0.75 -0.85 -0.5 L-0.85 0.7 Q-0.4 0.45 0 0.7 Q0.4 0.45 0.85 0.7 L0.85 -0.5 Q0.4 -0.75 0 -0.5',	// university: book
	12: 'M0.2 -0.85 L-0.45 0.1 L0.05 0.1 L-0.2 0.85 L0.45 -0.1 L-0.05 -0.1 Z',	// fusion reactor: lightning
	14: 'M0 -0.42 A0.42 0.42 0 1 1 0 0.42 A0.42 0.42 0 1 1 0 -0.42 M0 -0.85 L0 -0.55 M0 0.55 L0 0.85 M-0.85 0 L-0.55 0 M0.55 0 L0.85 0 M-0.6 -0.6 L-0.39 -0.39 M0.39 0.39 L0.6 0.6 M0.6 -0.6 L0.39 -0.39 M-0.39 0.39 L-0.6 0.6',	// robot factory: gear
	22: 'M-0.6 -0.6 L0.6 -0.6 L0.6 0.6 L-0.6 0.6 Z M-0.6 -0.6 L0.6 0.6 M0.6 -0.6 L-0.6 0.6',	// metal storage: crate
	23: 'M0 -0.8 L0.7 -0.4 L0.7 0.4 L0 0.8 L-0.7 0.4 L-0.7 -0.4 Z M-0.7 -0.4 L0 0 L0.7 -0.4 M0 0 L0 0.8',	// crystal storage: cube
	24: 'M-0.5 -0.75 L0.5 -0.75 L0.5 0.75 L-0.5 0.75 Z M-0.5 -0.25 L0.5 -0.25 M-0.5 0.25 L0.5 0.25',	// deuterium tank: barrel
	31: 'M-0.3 -0.85 L0.3 -0.85 M-0.15 -0.85 L-0.15 -0.2 L-0.65 0.75 L0.65 0.75 L0.15 -0.2 L0.15 -0.85 M-0.4 0.28 L0.4 0.28',	// research lab: flask
	33: 'M0 -0.78 A0.78 0.78 0 1 1 0 0.78 A0.78 0.78 0 1 1 0 -0.78 M-0.78 0 L0.78 0 M0 -0.78 Q-0.48 0 0 0.78 Q0.48 0 0 -0.78',	// terraformer: globe
	44: 'M0 -0.9 Q0.38 -0.4 0.26 0.4 L-0.26 0.4 Q-0.38 -0.4 0 -0.9 Z M-0.26 0.05 L-0.55 0.65 L-0.26 0.45 M0.26 0.05 L0.55 0.65 L0.26 0.45 M0 0.48 L0 0.85',	// missile silo: rocket
	0: 'M0 -0.5 A0.5 0.5 0 1 1 0 0.5 A0.5 0.5 0 1 1 0 -0.5'	// fallback: circle
};

function planetviewToggleClass(el, name, on) {
	var classes = (' ' + (el.getAttribute('class') || '') + ' ').replace(' ' + name + ' ', ' ');
	el.setAttribute('class', $.trim(on ? classes + name : classes));
}

function planetviewEl(parent, name, attrs) {
	var el = document.createElementNS(PLANETVIEW_SVG, name);
	for(var key in attrs) {
		if(attrs.hasOwnProperty(key)) {
			el.setAttribute(key, attrs[key]);
		}
	}
	if(parent) {
		parent.appendChild(el);
	}
	return el;
}

// Deterministic pseudo-random numbers 0..1 (LCG), seeded per building.
function planetviewRandom(seed) {
	var state = (seed * 2654435761) % 4294967296;
	return function() {
		state = (state * 1664525 + 1013904223) % 4294967296;
		return state / 4294967296;
	};
}

function planetviewArc(r, from, to) {
	var x1 = r * Math.cos(from), y1 = r * Math.sin(from), x2 = r * Math.cos(to), y2 = r * Math.sin(to);
	return 'M' + x1.toFixed(3) + ' ' + y1.toFixed(3) + ' A' + r.toFixed(3) + ' ' + r.toFixed(3) + ' 0 ' + (to - from > Math.PI ? 1 : 0) + ' 1 ' + x2.toFixed(3) + ' ' + y2.toFixed(3);
}

function planetviewFloat(n) {
	return n.toFixed(3);
}

function PlanetviewScene(scene) {
	var self = this;
	this.scene = scene;
	this.data = $.parseJSON(scene.attr('data-scene') || '{}');
	this.traffic = [];
	this.visuals = {};
	this.frame = null;
	this.pausedAt = null;
	this.offset = 0; // milliseconds spent paused, keeps the motion continuous after a pause
	this.reducedMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

	this.back = scene.find('.planetview-svg-back')[0];
	this.city = scene.find('.planetview-svg-city')[0];
	this.glow = scene.find('.planetview-svg-glow')[0];
	this.hit = scene.find('.planetview-svg-hit')[0];
	this.draw();

	// Delegation uses the attribute data-planetview-hit: jQuery 1.8 class selectors do not match SVG elements
	// (className is an SVGAnimatedString), so tooltip.js (.tooltip) cannot be used; the handlers below mirror it.
	// Hover: tooltip, brighter; hover over an Orbitalring pauses all motion until the mouse leaves the scene.
	scene.on('mouseenter.planetview', '[data-planetview-hit]', function() {
		$('#tooltip').html(this.getAttribute('data-tooltip-content')).show();
		self.highlight(this.getAttribute('data-element-id'), true);
		if(this.getAttribute('data-planetview-hit') === 'orbit') {
			self.pause();
		}
	});
	scene.on('mousemove.planetview', '[data-planetview-hit]', function(e) {
		var tip = $('#tooltip'), x = e.pageX + 20, y = e.pageY + 20;
		if($(window).width() - (x + tip.width()) < 20) {
			x = e.pageX - tip.width() - 20;
		}
		if($(window).height() - (y + tip.height()) < 20) {
			y = e.pageY - tip.height() - 20;
		}
		tip.css({ top: y, left: x });
	});
	scene.on('mouseleave.planetview', '[data-planetview-hit]', function() {
		$('#tooltip').hide();
		if(!this.getAttribute('data-tapped')) {
			self.highlight(this.getAttribute('data-element-id'), false);
		}
	});
	scene.on('mouseleave.planetview', function() {
		self.resume();
	});
	// Touch: a tap on the scene outside a Megastruktur resumes the motion and clears the tapped state.
	scene.on('touchstart.planetview', function(e) {
		if(!$(e.target).closest('[data-planetview-hit]').length) {
			self.tap(null);
			self.resume();
			$('#tooltip').hide();
		}
	});
}

PlanetviewScene.prototype.highlight = function(elementId, on) {
	var list = this.visuals[elementId] || [];
	for(var i = 0; i < list.length; i++) {
		planetviewToggleClass(list[i], 'planetview-hover', on);
	}
};

// First tap on a hit area: mark it (second tap navigates), highlight it, pause.
PlanetviewScene.prototype.tap = function(el) {
	var self = this;
	$(this.hit).find('[data-tapped]').each(function() {
		this.removeAttribute('data-tapped');
		self.highlight(this.getAttribute('data-element-id'), false);
	});
	if(el) {
		el.setAttribute('data-tapped', '1');
		this.highlight(el.getAttribute('data-element-id'), true);
		this.pause();
	}
};

PlanetviewScene.prototype.register = function(elementId, el) {
	(this.visuals[elementId] = this.visuals[elementId] || []).push(el);
};

PlanetviewScene.prototype.draw = function() {
	var data = this.data, i;
	var defs = planetviewEl(this.glow, 'defs', {});
	this.defineFilters(defs);

	var cityGradient = planetviewEl(planetviewEl(this.city, 'defs', {}), 'radialGradient', { id: 'planetview-city' });
	planetviewEl(cityGradient, 'stop', { offset: '0', 'stop-color': '#07060a', 'stop-opacity': '0.62' });
	planetviewEl(cityGradient, 'stop', { offset: '0.5', 'stop-color': '#0b0809', 'stop-opacity': '0.35' });
	planetviewEl(cityGradient, 'stop', { offset: '1', 'stop-color': '#0b0809', 'stop-opacity': '0' });

	var nodes = {}, surface = [], orbits = [];
	var list = data.megastructures || [];
	for(i = 0; i < list.length; i++) {
		if(list[i].slotType === 'surface') {
			surface.push(list[i]);
			nodes[list[i].elementId] = list[i];
		} else {
			orbits.push(list[i]);
		}
	}
	surface.sort(function(a, b) { return a.zIndex - b.zIndex; });

	// Stadtknoten, city patches and Netzlinien lie on the sphere: clip them to its disc.
	var radius = planetviewFloat((data.sphereDiameter || 70) / 2);
	planetviewEl(planetviewEl(planetviewEl(this.city, 'defs', {}), 'clipPath', { id: 'planetview-sphere-clip' }), 'circle', { cx: 50, cy: 50, r: radius });
	this.surface = planetviewEl(this.glow, 'g', { 'clip-path': 'url(#planetview-sphere-clip)' });
	this.cityGroup = planetviewEl(this.city, 'g', { 'clip-path': 'url(#planetview-sphere-clip)' });

	this.drawUrbanization(data.urbanization || {}, parseFloat(radius));
	this.drawNetwork(data.network || [], nodes);
	for(i = 0; i < surface.length; i++) {
		this.drawNode(surface[i]);
	}
	for(i = 0; i < orbits.length; i++) {
		this.drawOrbit(orbits[i]);
	}
};

// Urbanisierung (slice 1d.2), drawn once below the Stadtknoten (never per frame). From the view model (PlanetView):
// Stadt-Tönung (city layer, normal blending: small spots per Ballung, grain-thresholded and frayed by one SVG filter,
// faded towards the atmosphere rim, opacity and size ~ strength; skipped for gas), Lichterteppich (reddish specks
// concentrated in the Ballungen, three paths twinkling slowly, static with reduced motion), fine Liniennetz and Nebenknoten (small ring
// complexes projected onto the sphere like Stadtknoten). Light elements go into the screen-blended glow layer.
PlanetviewScene.prototype.drawUrbanization = function(urban, radius) {
	var list = urban.nodes || [], lines = urban.lines || [], strength = urban.strength || 0, i, j;
	if(!list.length) {
		return;
	}
	var gas = !!urban.gas, dim = gas ? 0.5 : 1;
	var random = planetviewRandom(Math.round(list[0].x * 1000 + list[0].y * 7));
	var project = function(x, y) {
		var dx = x - 50, dy = y - 50, r = Math.min(0.995, Math.sqrt(dx * dx + dy * dy) / radius);
		return { squash: Math.sqrt(1 - r * r), rotation: Math.atan2(dy, dx) * 180 / Math.PI, r: r };
	};

	// Clumps: one to three dense Ballungen per Nebenknoten (offset towards nothing, squashed towards the rim like the node).
	var clumps = [];
	for(i = 0; i < list.length; i++) {
		var p = project(list[i].x, list[i].y), cos = Math.cos(p.rotation * Math.PI / 180), sin = Math.sin(p.rotation * Math.PI / 180);
		var k = 1 + Math.floor(random() * (1 + 2 * strength) + list[i].brightness);
		for(j = 0; j < k; j++) {
			var ca = random() * 2 * Math.PI, cd = j === 0 ? 0 : 1.2 + random() * 2.8;
			var cu = cd * Math.cos(ca) * p.squash, cv = cd * Math.sin(ca);
			clumps.push({ x: list[i].x + cu * cos - cv * sin, y: list[i].y + cu * sin + cv * cos, r: 0.9 + random() * 1.6 + list[i].size * 0.6, squash: p.squash, cos: cos, sin: sin, rotation: p.rotation, weight: list[i].brightness });
		}
	}

	if(urban.tint) {
		// Stadt-Tönung: many small soft spots summed up, then thresholded against fine noise (feTurbulence) inside one
		// filter, so only dense areas turn solid and the edges fray into grain. Low strength: lights dominate.
		var defs = planetviewEl(this.city, 'defs', {});
		var spot = planetviewEl(defs, 'radialGradient', { id: 'planetview-urban-spot' });
		planetviewEl(spot, 'stop', { offset: '0', 'stop-color': '#000', 'stop-opacity': '0.9' });
		planetviewEl(spot, 'stop', { offset: '0.5', 'stop-color': '#000', 'stop-opacity': '0.5' });
		planetviewEl(spot, 'stop', { offset: '1', 'stop-color': '#000', 'stop-opacity': '0' });
		var rim = planetviewEl(defs, 'radialGradient', { id: 'planetview-urban-rim', cx: 50, cy: 50, r: radius, gradientUnits: 'userSpaceOnUse' });
		planetviewEl(rim, 'stop', { offset: '0.86', 'stop-color': '#fff' });
		planetviewEl(rim, 'stop', { offset: '0.985', 'stop-color': '#000' });
		var mask = planetviewEl(defs, 'mask', { id: 'planetview-urban-mask', maskUnits: 'userSpaceOnUse', x: 0, y: 0, width: 100, height: 100 });
		planetviewEl(mask, 'circle', { cx: 50, cy: 50, r: radius, fill: 'url(#planetview-urban-rim)' });
		var grain = planetviewEl(defs, 'filter', { id: 'planetview-urban-grain', filterUnits: 'userSpaceOnUse', x: 0, y: 0, width: 100, height: 100, 'color-interpolation-filters': 'sRGB' });
		planetviewEl(grain, 'feTurbulence', { type: 'fractalNoise', baseFrequency: 0.35, numOctaves: 2, seed: 7, result: 'warp' });
		planetviewEl(grain, 'feDisplacementMap', { 'in': 'SourceAlpha', in2: 'warp', scale: 2.4, xChannelSelector: 'R', yChannelSelector: 'G', result: 'frayed' });
		planetviewEl(grain, 'feTurbulence', { type: 'fractalNoise', baseFrequency: 3, numOctaves: 2, seed: 3, result: 'fine' });
		planetviewEl(grain, 'feColorMatrix', { 'in': 'fine', type: 'matrix', values: '0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  1.6 0 0 0 -0.3', result: 'noise' });
		planetviewEl(grain, 'feComposite', { 'in': 'frayed', in2: 'noise', operator: 'arithmetic', k1: 0, k2: planetviewFloat(1.2 + 1.4 * strength), k3: -0.6, k4: 0, result: 'alpha' });
		planetviewEl(grain, 'feFlood', { 'flood-color': '#1a0c06', result: 'color' });
		planetviewEl(grain, 'feComposite', { 'in': 'color', in2: 'alpha', operator: 'in' });
		var tint = planetviewEl(planetviewEl(this.cityGroup, 'g', { 'class': 'planetview-urban-tint', mask: 'url(#planetview-urban-mask)', opacity: planetviewFloat(Math.min(0.95, 0.3 + 0.65 * strength)) }), 'g', { filter: 'url(#planetview-urban-grain)' });
		// Dense planets: a faint veil over everything, so the remaining nature patches stay muted.
		if(strength > 0.75) {
			planetviewEl(tint, 'circle', { cx: 50, cy: 50, r: radius, fill: '#000', 'fill-opacity': planetviewFloat((strength - 0.75) * 2.4) });
		}
		for(i = 0; i < clumps.length; i++) {
			var c = clumps[i], tr = c.r * (1 + 1.2 * strength) + 3 * Math.pow(strength, 3);
			planetviewEl(tint, 'ellipse', {
				cx: 0, cy: 0, rx: planetviewFloat(tr * Math.max(0.35, c.squash)), ry: planetviewFloat(tr), fill: 'url(#planetview-urban-spot)',
				transform: 'translate(' + planetviewFloat(c.x) + ' ' + planetviewFloat(c.y) + ') rotate(' + planetviewFloat(c.rotation) + ')'
			});
		}
	}

	var group = planetviewEl(this.surface, 'g', { 'class': 'planetview-urban' });

	// Lichterteppich: dense reddish specks inside each clump plus a sparse halo, squashed towards the rim.
	var carpet = ['', '', ''];
	for(i = 0; i < clumps.length; i++) {
		var cl = clumps[i], count = 10 + Math.round(22 * cl.weight + 10 * strength);
		for(j = 0; j < count; j++) {
			var a = random() * 2 * Math.PI, d = cl.r * (j % 4 === 0 ? 1.8 : 1) * Math.pow(random(), 0.8);
			var u = d * Math.cos(a) * cl.squash, v = d * Math.sin(a);
			var sx = cl.x + u * cl.cos - v * cl.sin, sy = cl.y + u * cl.sin + v * cl.cos;
			if(Math.pow(sx - 50, 2) + Math.pow(sy - 50, 2) > Math.pow(radius * 0.97, 2)) {
				continue;
			}
			carpet[j % 3] += 'M' + planetviewFloat(sx) + ' ' + planetviewFloat(sy) + 'h' + (j % 5 === 0 ? '0.18' : '0');
		}
	}
	var lights = planetviewEl(group, 'g', { 'stroke-linecap': 'round', fill: 'none', opacity: planetviewFloat(dim * 0.8) });
	var tones = ['#e0401e', '#ff6a2a', '#ff9a4a'];
	for(i = 0; i < 3; i++) {
		if(carpet[i]) {
			planetviewEl(lights, 'path', { d: carpet[i], stroke: tones[i], 'stroke-width': planetviewFloat(0.11 + i * 0.04), 'class': 'planetview-twinkle planetview-twinkle-' + i });
		}
	}

	// Liniennetz: fine straight lines.
	var path = '';
	for(i = 0; i < lines.length; i++) {
		path += 'M' + planetviewFloat(lines[i].x1) + ' ' + planetviewFloat(lines[i].y1) + 'L' + planetviewFloat(lines[i].x2) + ' ' + planetviewFloat(lines[i].y2);
	}
	if(path) {
		planetviewEl(group, 'path', { d: path, fill: 'none', stroke: '#e8a463', 'stroke-width': 0.07, 'stroke-opacity': planetviewFloat(dim * (0.3 + 0.3 * strength)) });
	}

	// Nebenknoten: one or two thin concentric rings plus a dot.
	for(i = 0; i < list.length; i++) {
		var n = list[i], q = project(n.x, n.y), nr = n.size / 2;
		var g = planetviewEl(group, 'g', {
			transform: 'translate(' + planetviewFloat(n.x) + ' ' + planetviewFloat(n.y) + ') rotate(' + planetviewFloat(q.rotation) + ') scale(' + planetviewFloat(q.squash) + ' 1)',
			stroke: '#f0b070', fill: 'none', opacity: planetviewFloat(n.brightness), 'stroke-width': 0.07
		});
		planetviewEl(g, 'circle', { r: planetviewFloat(nr) });
		if(nr > 0.45) {
			planetviewEl(g, 'circle', { r: planetviewFloat(nr * 0.55), 'stroke-dasharray': planetviewFloat(nr * 0.5) + ' ' + planetviewFloat(nr * 0.2) });
		}
		planetviewEl(g, 'circle', { r: 0.1, fill: '#ffd9a8', stroke: 'none' });
	}
};

// Glow per tier (1..5) plus a soft glow for Netzlinien and traffic: blurred copy merged under the sharp graphic.
PlanetviewScene.prototype.defineFilters = function(defs) {
	var add = function(id, deviation, strength) {
		var filter = planetviewEl(defs, 'filter', { id: id, x: '-50%', y: '-50%', width: '200%', height: '200%' });
		planetviewEl(filter, 'feGaussianBlur', { 'in': 'SourceGraphic', stdDeviation: deviation, result: 'blur' });
		var transfer = planetviewEl(filter, 'feComponentTransfer', { 'in': 'blur', result: 'glow' });
		planetviewEl(transfer, 'feFuncA', { type: 'linear', slope: strength });
		var merge = planetviewEl(filter, 'feMerge', {});
		planetviewEl(merge, 'feMergeNode', { 'in': 'glow' });
		planetviewEl(merge, 'feMergeNode', { 'in': 'SourceGraphic' });
	};
	for(var tier = 1; tier <= 5; tier++) {
		add('planetview-glow-' + tier, PLANETVIEW_TIERS[tier - 1].glow, 0.35 + tier * 0.06);
	}
	add('planetview-glow-line', 0.2, 0.7);
	add('planetview-glow-light', 0.35, 1.6);
};

PlanetviewScene.prototype.color = function(megastructure) {
	return (this.data.categories || {})[megastructure.category] || '#ffb02e';
};

// Netzlinien: quadratic curves bowed away from the sphere centre (great circle look), below the Stadtknoten.
PlanetviewScene.prototype.drawNetwork = function(network, nodes) {
	var group = planetviewEl(this.surface, 'g', { 'class': 'planetview-network', filter: 'url(#planetview-glow-line)' });
	for(var i = 0; i < network.length; i++) {
		var a = nodes[network[i][0]], b = nodes[network[i][1]];
		if(!a || !b) {
			continue;
		}
		var mx = (a.x + b.x) / 2, my = (a.y + b.y) / 2;
		var cx = mx + (mx - 50) * 0.18, cy = my + (my - 50) * 0.18;
		planetviewEl(group, 'path', {
			d: 'M' + planetviewFloat(a.x) + ' ' + planetviewFloat(a.y) + ' Q' + planetviewFloat(cx) + ' ' + planetviewFloat(cy) + ' ' + planetviewFloat(b.x) + ' ' + planetviewFloat(b.y),
			fill: 'none', stroke: this.color(a), 'stroke-width': 0.1, 'stroke-opacity': 0.75, 'stroke-dasharray': '2.4 0.4 0.6 0.4'
		});
	}
};

PlanetviewScene.prototype.drawNode = function(node) {
	var R = node.diameter / 2, color = this.color(node), random = planetviewRandom(node.elementId);
	var transform = 'translate(' + planetviewFloat(node.x) + ' ' + planetviewFloat(node.y) + ') rotate(' + planetviewFloat(node.rotation) + ') scale(' + planetviewFloat(node.squash) + ' 1)';
	var i;

	if(node.constructionSite) {
		// Bauplatz: faint dashed ring, no city patch, no glow.
		var site = planetviewEl(this.surface, 'g', { transform: transform, 'class': 'planetview-node' + (node.underConstruction ? ' planetview-pulse' : '') });
		planetviewEl(site, 'circle', { r: planetviewFloat(R * 0.85), fill: 'none', stroke: color, 'stroke-width': 0.14, 'stroke-opacity': 0.85, 'stroke-dasharray': '0.6 0.5' });
		planetviewEl(site, 'circle', { r: 0.25, fill: color, 'fill-opacity': 0.45 });
		this.register(node.elementId, site);
		this.drawNodeHit(node, transform, R);
		return;
	}

	var tier = PLANETVIEW_TIERS[Math.max(1, Math.min(5, node.tier)) - 1];
	var stroke = 0.09 + node.tier * 0.008;

	// Dark sealed city surface (normal blending, so it darkens bright biomes).
	var patch = planetviewEl(this.cityGroup, 'ellipse', { cx: 0, cy: 0, rx: planetviewFloat(R * (node.tier <= 2 ? 1.1 : 1.3)), ry: planetviewFloat(R * (node.tier <= 2 ? 1.1 : 1.3)), transform: transform, fill: 'url(#planetview-city)', 'class': 'planetview-city' });
	this.register(node.elementId, patch);

	var outer = planetviewEl(this.surface, 'g', { transform: transform, filter: 'url(#planetview-glow-' + node.tier + ')' });
	var group = planetviewEl(outer, 'g', { 'class': 'planetview-node', opacity: tier.opacity, stroke: color, fill: 'none', 'stroke-linecap': 'round' });
	this.register(node.elementId, group);

	// City light specks inside the patch.
	var specks = planetviewEl(group, 'g', { fill: color, stroke: 'none', opacity: 0.45 });
	for(i = 0; i < tier.specks; i++) {
		var sa = random() * 2 * Math.PI, sr = R * (0.15 + (node.tier <= 2 ? 1.5 : 1.05) * Math.sqrt(random()));
		planetviewEl(specks, 'circle', { cx: planetviewFloat(sr * Math.cos(sa)), cy: planetviewFloat(sr * Math.sin(sa)), r: planetviewFloat(0.04 + random() * 0.07) });
	}

	// Concentric rings: the outermost always closed, inner ones partly broken into arc segments.
	for(i = 0; i < tier.rings.length; i++) {
		var r = R * tier.rings[i], width = stroke * (i === 0 ? 1.1 : 0.55 + random() * 0.35);
		if(i === 0 || random() < 0.35) {
			planetviewEl(group, 'circle', { r: planetviewFloat(r), 'stroke-width': planetviewFloat(width), 'stroke-dasharray': random() < 0.3 ? planetviewFloat(r * 0.35) + ' ' + planetviewFloat(r * 0.08) : 'none' });
		} else {
			var start = random() * 2 * Math.PI, pieces = 2 + Math.floor(random() * 3), step = 2 * Math.PI / pieces;
			for(var p = 0; p < pieces; p++) {
				var from = start + p * step;
				planetviewEl(group, 'path', { d: planetviewArc(r, from, from + step * (0.55 + random() * 0.35)), 'stroke-width': planetviewFloat(width) });
			}
		}
	}

	// Bogensegmente: thick short arcs hugging the outer rings.
	for(i = 0; i < tier.arcs; i++) {
		var ar = R * (tier.rings[Math.floor(random() * Math.min(2, tier.rings.length))] + 0.07), af = random() * 2 * Math.PI;
		planetviewEl(group, 'path', { d: planetviewArc(ar, af, af + 0.4 + random() * 0.9), 'stroke-width': planetviewFloat(stroke * 2), 'stroke-opacity': 0.5 });
	}

	// Higher tiers: small off-centre satellite rings inside the complex.
	for(i = 0; i < node.tier - 2; i++) {
		var oa = random() * 2 * Math.PI, od = R * (0.45 + random() * 0.35), orr = R * (0.12 + random() * 0.1);
		planetviewEl(group, 'circle', { cx: planetviewFloat(od * Math.cos(oa)), cy: planetviewFloat(od * Math.sin(oa)), r: planetviewFloat(orr), 'stroke-width': planetviewFloat(stroke * 0.8) });
	}

	// Speichen: radial lines from the inner ring outwards, some reaching beyond the complex.
	var inner = R * tier.rings[tier.rings.length - 1];
	for(i = 0; i < tier.spokes; i++) {
		var angle = random() * 2 * Math.PI, length = R * (i % 2 === 0 ? 1.1 + random() * 0.7 : tier.rings[0]);
		planetviewEl(group, 'line', {
			x1: planetviewFloat(inner * Math.cos(angle)), y1: planetviewFloat(inner * Math.sin(angle)),
			x2: planetviewFloat(length * Math.cos(angle)), y2: planetviewFloat(length * Math.sin(angle)),
			'stroke-width': planetviewFloat(stroke * 0.7)
		});
	}

	// Centre symbol, counter-rotated so the projection shows it upright.
	var size = Math.max(R * 0.13, 0.55);
	var glyph = planetviewEl(group, 'g', { transform: 'rotate(' + planetviewFloat(-node.rotation) + ') scale(' + planetviewFloat(size) + ')', opacity: 0.6 });
	planetviewEl(glyph, 'path', { d: PLANETVIEW_GLYPHS[node.elementId] || PLANETVIEW_GLYPHS[0], 'stroke-width': planetviewFloat(0.09 / size), 'stroke-linejoin': 'round', stroke: '#ffeed6' });

	// Im Bau: pulsing ring around the complex.
	if(node.underConstruction) {
		planetviewEl(group, 'circle', { r: planetviewFloat(R * 1.12), 'stroke-width': planetviewFloat(stroke * 1.2), stroke: '#ffeed6', 'class': 'planetview-pulse' });
	}

	this.drawNodeHit(node, transform, R);
};

PlanetviewScene.prototype.link = function(megastructure) {
	var link = planetviewEl(this.hit, 'a', {});
	link.setAttribute('href', this.data.href);
	link.setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:href', this.data.href);
	link.setAttribute('aria-label', megastructure.tooltip);
	return link;
};

PlanetviewScene.prototype.hitAttributes = function(megastructure, attrs, kind) {
	attrs['class'] = 'planetview-hit planetview-hit-' + kind;
	attrs['data-planetview-hit'] = kind;
	attrs['data-element-id'] = megastructure.elementId;
	attrs['data-tier'] = megastructure.tier;
	attrs['data-tooltip-content'] = $('<div>').text(megastructure.tooltip).html();
	return attrs;
};

// Hit area of a Stadtknoten: the projected ellipse.
PlanetviewScene.prototype.drawNodeHit = function(node, transform, R) {
	planetviewEl(this.link(node), 'ellipse', this.hitAttributes(node, { cx: 0, cy: 0, rx: planetviewFloat(Math.max(R, 2.2)), ry: planetviewFloat(Math.max(R, 2.2)), transform: transform }, 'node'));
};

PlanetviewScene.prototype.drawOrbit = function(orbit) {
	var color = this.color(orbit), rx = orbit.radius, ry = orbit.radius * orbit.squash;
	var tilt = 'rotate(' + planetviewFloat(orbit.tilt) + ' 50 50)';
	var tier = Math.max(1, Math.min(5, orbit.tier));
	var site = orbit.constructionSite;
	var front = 'M' + planetviewFloat(50 + rx) + ' 50 A' + planetviewFloat(rx) + ' ' + planetviewFloat(ry) + ' 0 0 1 ' + planetviewFloat(50 - rx) + ' 50';
	var ring = {
		fill: 'none', stroke: color,
		'stroke-width': planetviewFloat(site ? 0.1 : 0.05 + tier * 0.015),
		'stroke-opacity': site ? 0.35 : (0.22 + tier * 0.06) * (orbit.radius > 43 ? 1 : 0.8)
	};
	if(site) {
		ring['stroke-dasharray'] = '1 0.8';
	} else if(orbit.radius > 43) {
		// Outer rings dashed, so neighbouring rings of the same colour stay distinguishable.
		ring['stroke-dasharray'] = '4 0.8 0.6 0.8';
	}
	var layers = [this.back, this.glow], groups = [], i;
	for(i = 0; i < 2; i++) {
		var attrs = { transform: tilt, 'class': 'planetview-ring' + (orbit.underConstruction ? ' planetview-pulse' : '') };
		if(!site) {
			attrs.filter = 'url(#planetview-glow-' + tier + ')';
		}
		var group = planetviewEl(layers[i], 'g', attrs);
		var path = $.extend({}, ring);
		if(i === 0) {
			path.cx = 50; path.cy = 50; path.rx = planetviewFloat(rx); path.ry = planetviewFloat(ry);
			path['stroke-opacity'] = ring['stroke-opacity'] * 0.7;
			planetviewEl(group, 'ellipse', path);
		} else {
			path.d = front;
			planetviewEl(group, 'path', path);
		}
		// Higher tiers: a fainter companion lane just outside the main ring.
		if(!site && tier >= 3) {
			var lane = 0.6 + (tier - 3) * 0.2;
			var companion = { fill: 'none', stroke: color, 'stroke-width': 0.05, 'stroke-opacity': 0.25, 'stroke-dasharray': tier >= 4 ? '3 0.6' : 'none' };
			if(i === 0) {
				companion.cx = 50; companion.cy = 50; companion.rx = planetviewFloat(rx + lane); companion.ry = planetviewFloat(ry + lane * orbit.squash);
				planetviewEl(group, 'ellipse', companion);
			} else {
				companion.d = 'M' + planetviewFloat(50 + rx + lane) + ' 50 A' + planetviewFloat(rx + lane) + ' ' + planetviewFloat(ry + lane * orbit.squash) + ' 0 0 1 ' + planetviewFloat(50 - rx - lane) + ' 50';
				planetviewEl(group, 'path', companion);
			}
		}
		this.register(orbit.elementId, group);
		groups.push(group);
	}

	// Traffic: one light per unit, evenly spaced; drawn in both layers, the visible one depends on the angle.
	var count = site ? 0 : orbit.traffic;
	for(i = 0; i < count; i++) {
		var lights = [];
		for(var l = 0; l < 2; l++) {
			var light = planetviewEl(groups[l], 'g', { filter: 'url(#planetview-glow-light)' });
			planetviewEl(light, 'circle', { r: 0.32, fill: color, 'fill-opacity': 0.8 });
			planetviewEl(light, 'circle', { r: 0.13, fill: '#fff4e0' });
			lights.push(light);
		}
		this.traffic.push({ back: lights[0], front: lights[1], rx: rx, ry: ry, period: orbit.period, phase: orbit.phase + i / count, front_: null });
	}

	// Hit area: wide invisible stroke along the front half.
	var hit = planetviewEl(this.link(orbit), 'g', { transform: tilt });
	planetviewEl(hit, 'path', this.hitAttributes(orbit, { d: front }, 'orbit'));
};

PlanetviewScene.prototype.render = function(now) {
	var t = (now - this.offset) / 1000;
	for(var i = 0; i < this.traffic.length; i++) {
		var item = this.traffic[i];
		if(!(item.period > 0)) {
			continue;
		}
		var angle = 2 * Math.PI * (item.phase + t / item.period);
		var x = 50 + item.rx * Math.cos(angle), y = 50 + item.ry * Math.sin(angle);
		var front = Math.sin(angle) >= 0;
		var position = 'translate(' + x.toFixed(3) + ' ' + y.toFixed(3) + ')';
		item.back.setAttribute('transform', position);
		item.front.setAttribute('transform', position);
		if(item.front_ !== front) {
			item.front_ = front;
			item.back.style.display = front ? 'none' : '';
			item.front.style.display = front ? '' : 'none';
		}
	}
};

PlanetviewScene.prototype.start = function() {
	var self = this;
	this.render(new Date().getTime());
	if(this.reducedMotion || !window.requestAnimationFrame || !this.traffic.length) {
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
		this.scene.attr('data-paused', '1');
	}
};

PlanetviewScene.prototype.resume = function() {
	if(this.pausedAt !== null) {
		this.offset += new Date().getTime() - this.pausedAt;
		this.pausedAt = null;
		this.scene.removeAttr('data-paused');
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
