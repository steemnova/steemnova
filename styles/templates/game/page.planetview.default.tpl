{block name="content"}
<link rel="stylesheet" type="text/css" href="./styles/resource/css/ingame/planetview.css">
<div class="planetview" data-title="{$LNG.pv_title|escape:'html'}: {$planetName|escape:'html'}">
	<div class="planetview-scene">
		{if $sphere.image}
		<img class="planetview-sphere" src="{$assetPath}{$sphere.image}" alt="" style="z-index:{$sphere.zIndex};" data-biome="{$sphere.biome}" data-model="{$sphere.model}">
		{/if}
		{foreach $layers as $layer}
		{$tooltip = $LNG.pv_tooltip|sprintf:$layer.name:$layer.level}
		<a href="game.php?page=buildings" class="planetview-layer tooltip{if $layer.underConstruction} planetview-under-construction{/if}{if $layer.constructionSite} planetview-construction-site{/if}" style="left:{$layer.x}%;top:{$layer.y}%;z-index:{$layer.zIndex};" data-element-id="{$layer.elementId}" data-name="{$layer.name|escape:'html'}" data-level="{$layer.level}" data-tier="{$layer.tier}" data-tooltip-content="{$tooltip|escape:'html'}" aria-label="{$tooltip|escape:'html'}">
			<img src="{$assetPath}{$layer.image}" alt="{$layer.name|escape:'html'}">
		</a>
		{/foreach}
	</div>
</div>
{/block}
