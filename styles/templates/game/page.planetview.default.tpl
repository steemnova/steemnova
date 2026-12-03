{block name="content"}
<link rel="stylesheet" type="text/css" href="./styles/resource/css/ingame/planetview.css">
{* Placement: surface images stand with their bottom centre on the slot (rotated by tilt around it), orbit images are centred on their orbit position (set by overview.js). Numbers use %F (locale independent). *}
{$sphereOffset = 50 - $scene.sphereDiameter / 2}
<div class="planetview" data-title="{$LNG.pv_title|escape:'html'}: {$planetName|escape:'html'}">
	<div class="planetview-scene">
		<svg class="planetview-orbit-lines planetview-orbit-lines-back" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
			{foreach $orbits as $orbit}
			<path d="M {(50 - $orbit.radius)|string_format:'%.2F'} 50 A {$orbit.radius|string_format:'%.2F'} {($orbit.radius * $orbit.squash)|string_format:'%.2F'} 0 0 1 {(50 + $orbit.radius)|string_format:'%.2F'} 50" data-orbit="{$orbit.name|escape:'html'}"/>
			{/foreach}
		</svg>
		{if $sphere.image}
		<img class="planetview-sphere" src="{$assetPath}{$sphere.image}" alt="" style="left:{$sphereOffset|string_format:'%.2F'}%;top:{$sphereOffset|string_format:'%.2F'}%;width:{$scene.sphereDiameter|string_format:'%.2F'}%;z-index:{$sphere.zIndex};" data-biome="{$sphere.biome}" data-model="{$sphere.model}">
		{/if}
		<svg class="planetview-orbit-lines planetview-orbit-lines-front" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
			{foreach $orbits as $orbit}
			<path d="M {(50 - $orbit.radius)|string_format:'%.2F'} 50 A {$orbit.radius|string_format:'%.2F'} {($orbit.radius * $orbit.squash)|string_format:'%.2F'} 0 0 0 {(50 + $orbit.radius)|string_format:'%.2F'} 50" data-orbit="{$orbit.name|escape:'html'}"/>
			{/foreach}
		</svg>
		{foreach $layers as $layer}
		{$tooltip = $LNG.pv_tooltip|sprintf:$layer.name:$layer.level}
		{$stateClasses = ''}
		{if $layer.underConstruction}{$stateClasses = "`$stateClasses` planetview-under-construction"}{/if}
		{if $layer.constructionSite}{$stateClasses = "`$stateClasses` planetview-construction-site"}{/if}
		{if $layer.slotType == 'surface'}
		<a href="game.php?page=buildings" class="planetview-layer planetview-surface tooltip{$stateClasses}" style="left:{$layer.x|string_format:'%.2F'}%;top:{$layer.y|string_format:'%.2F'}%;width:{$layer.size|string_format:'%.2F'}%;z-index:{$layer.zIndex};transform:translate(-50%,-100%) rotate({$layer.tilt|string_format:'%.2F'}deg);-webkit-transform:translate(-50%,-100%) rotate({$layer.tilt|string_format:'%.2F'}deg);" data-element-id="{$layer.elementId}" data-name="{$layer.name|escape:'html'}" data-level="{$layer.level}" data-tier="{$layer.tier}" data-tooltip-content="{$tooltip|escape:'html'}" aria-label="{$tooltip|escape:'html'}">
			<img src="{$assetPath}{$layer.image}" alt="{$layer.name|escape:'html'}">
		</a>
		{else}
		<a href="game.php?page=buildings" class="planetview-layer planetview-orbit tooltip{$stateClasses}" style="width:{$layer.size|string_format:'%.2F'}%;" data-orbit="{$layer.orbit|escape:'html'}" data-radius="{$layer.radius|string_format:'%.4F'}" data-squash="{$layer.squash|string_format:'%.4F'}" data-period="{$layer.period|string_format:'%.4F'}" data-phase="{$layer.phase|string_format:'%.4F'}" data-element-id="{$layer.elementId}" data-name="{$layer.name|escape:'html'}" data-level="{$layer.level}" data-tier="{$layer.tier}" data-tooltip-content="{$tooltip|escape:'html'}" aria-label="{$tooltip|escape:'html'}">
			<img src="{$assetPath}{$layer.image}" alt="{$layer.name|escape:'html'}">
		</a>
		{/if}
		{/foreach}
	</div>
</div>
{/block}
