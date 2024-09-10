<template>
    <div class="flex border-b border-40 leading-none" :field="field">
        <div class="flex bg-grey-lighter w-full">
            <div class="flex-1 text-grey-darker text-left bg-grey-light px-4 py-2 m-2">
                <div class="border-b border-40 py-2 m-2 w-full text-left">{{ __('Atribute selectate') }}</div>
                <div v-show="field.display_values.tree.attributes.length==0" class="px-2 py-2">{{ __('Niciun atribut selectat') }}</div>
                <div v-for="attr in field.display_values.tree.attributes" class="px-2 py-2">
                    <i class="far fa-check-circle text-success"></i>  {{ attr.label }}
                </div>
            </div>
            <div class="flex-1 text-grey-darker text-left bg-grey-light px-4 py-2 m-2">
                <div class="border-b border-40 py-2 m-2 w-full text-left">{{ __('Filtre selectate') }}</div>
                <div v-for="attr in field.display_values.tree.filters" class="px-2 py-2">
                    <i class="far fa-filter text-success"></i> {{ attr.label }}
                </div>
            </div>
        </div>

    </div>
</template>

<script>
export default {
    props: ['resource', 'resourceName', 'resourceId', 'field'],
}
</script>
<style>
    .bg-blue{
        background-color: #3490dc;
    }
    .bg-blue-light{
        background-color: #6cb2eb;
    }
    .bg-blue-dark{
        background-color: #2779bd;
    }
    .py-2{
        padding-top: 0.5rem;
        padding-bottom: 0.5rem;
    }

    .px-2{
        padding-right: 0.5rem;
        padding-left: 0.5rem;
    }
    .px-4{
        padding-right: 1rem;
        padding-left: 1rem;
    }

    .m-2{
        margin: 0.5rem;
    }
</style>
