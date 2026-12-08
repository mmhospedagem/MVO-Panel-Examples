{* Fragmento incluído pelo painel em Gerenciamento, sem herdar outro layout. *}
<section class="card" data-mvo-example-server>
    <div class="card-body">
        <h2 class="h5">{'Resumo do serviço de exemplo'|ui_text|escape}</h2>
        <p class="text-muted">{'Dados locais do serviço, sem consulta à API do provedor.'|ui_text|escape}</p>
        <dl class="row mb-0">
            <dt class="col-sm-4">{'Identificador do serviço'|ui_text|escape}</dt>
            <dd class="col-sm-8">#{$moduleData.service_id|escape}</dd>
            <dt class="col-sm-4">{'Referência externa'|ui_text|escape}</dt>
            <dd class="col-sm-8">{$moduleData.external_reference|escape}</dd>
            {if $moduleData.domain ne ''}
                <dt class="col-sm-4">{'Domínio'|ui_text|escape}</dt>
                <dd class="col-sm-8">{$moduleData.domain|escape}</dd>
            {/if}
            {if $moduleData.plan ne ''}
                <dt class="col-sm-4">{'Plano do produto'|ui_text|escape}</dt>
                <dd class="col-sm-8">{$moduleData.plan|escape}</dd>
            {/if}
        </dl>
        <form method="post" action="{route name='client.services.module-action' params=['id'=>$moduleData.service_id,'operation'=>'clientSso']}" target="_blank" rel="noopener noreferrer" class="mt-3">
            <input type="hidden" name="_token" value="{$csrf_token|escape}">
            <button class="btn btn-primary" type="submit">{'Acessar painel do provedor'|ui_text|escape}</button>
        </form>
    </div>
</section>
