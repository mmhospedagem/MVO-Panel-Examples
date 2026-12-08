{extends file="layout.tpl"}
{block name="title"}{$page_title|escape}{/block}
{block name="content"}
<section>
    <h1>{$page_title|escape}</h1>
    <p>{$message|escape}</p>
</section>
{/block}
