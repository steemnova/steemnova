{block name="content"}
<link rel="stylesheet" type="text/css" href="./styles/resource/css/ingame/planetview.css">
{* Procedural Coruscant scene (slice 1c.2): overview.js draws Stadtknoten, Netzlinien and Orbitalringe as SVG from data-scene
   into the layers below (see docs/adr/0001-procedural-svg-megastructures.md). Layer order (z-index):
   back (-1: Orbitalring back halves + back traffic) < sphere (0) < city (1: dark city patches) < glow (2: rings, lines,
   front orbit halves, additive blending) < hit (3: invisible hit areas with tooltip and link). Numbers use %F (locale independent). *}
{$sphereOffset = 50 - $scene.sphereDiameter / 2}
<div class="planetview" data-title="{$LNG.pv_title|escape:'html'}: {$planetName|escape:'html'}">
	<div class="planetview-scene" data-scene="{$sceneJson|escape:'html'}">
		<svg class="planetview-svg planetview-svg-back" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"></svg>
		{if $sphere.image}
		<img class="planetview-sphere" src="{$assetPath}{$sphere.image}" alt="" style="left:{$sphereOffset|string_format:'%.2F'}%;top:{$sphereOffset|string_format:'%.2F'}%;width:{$scene.sphereDiameter|string_format:'%.2F'}%;z-index:{$sphere.zIndex};" data-biome="{$sphere.biome}" data-model="{$sphere.model}">
		{/if}
		<svg class="planetview-svg planetview-svg-city" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"></svg>
		<svg class="planetview-svg planetview-svg-glow" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"></svg>
		<svg class="planetview-svg planetview-svg-hit" viewBox="0 0 100 100" preserveAspectRatio="none"></svg>
	</div>
</div>
{/block}
