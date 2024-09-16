<template>
    <FieldWrapper>
        <div class="py-6 px-0 w-full" :class="fieldClasses">
            <slot name="field"></slot>
            <help-text class="help-text mt-2" v-if="showHelpText"> {{ field.helpText }} </help-text>
        </div>
    </FieldWrapper>
</template>

<script>
// import { HandlesValidationErrors } from 'laravel-nova'

export default {
    // mixins: [HandlesValidationErrors],

    props: {
        field: { type: Object, required: true },
        fieldName: { type: String },
        showHelpText: { type: Boolean, default: true },
        showErrors: { type: Boolean, default: true },
        fullWidthContent: { type: Boolean, default: false },
    },

    computed: {
        fieldLabel() {
            if (this.fieldName === '') {
                return ''
            }

            return this.fieldName || this.field.singularLabel || this.field.name
        },

        fieldClasses() {
            return this.fullWidthContent ? 'w-full' : 'w-full'
        },
    },
}
</script>
