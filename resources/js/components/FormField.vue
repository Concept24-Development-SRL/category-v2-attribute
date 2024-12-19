<template>
    <FullWidthField :field="field" :errors="errors" :show-help-text="showHelpText" full-width-content="true">
        <template #field>

            <div class="flex bg-grey-lighter w-full">
                <div class="flex-1 text-grey-darker text-center bg-grey-light px-4 py-2 m-2">
                    <div class="border-b border-40 py-2 m-2 w-full text-left">{{ __('Lista Atribute') }}</div>
                    <div>
                        <el-input placeholder="Filter keyword" v-model="filterText">
                        </el-input>
                        <div class="custom-tree-container">
                            <el-tree :data="field.options" :props="field.defaultProps" :filter-node-method="filterNode" draggable="false" ref="tree">
                                <template #default="{ node, data }">
                                    <span class=" custom-tree-node w-full">
                                        <span>{{ node.label }}</span>
                                        <template v-if="data.id > 0">
                                            <el-button size="small" type="text" class="ml-3 w-10" @click="() => addAttribute(data, node)">
                                                <span class="w-5">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                                        <path d="M3.9 54.9C10.5 40.9 24.5 32 40 32l432 0c15.5 0 29.5 8.9 36.1 22.9s4.6 30.5-5.2 42.5L320 320.9 320 448c0 12.1-6.8 23.2-17.7 28.6s-23.8 4.3-33.5-3l-64-48c-8.1-6-12.8-15.5-12.8-25.6l0-79.1L9 97.3C-.7 85.4-2.8 68.8 3.9 54.9z" />
                                                    </svg>
                                                </span>
                                            </el-button>
                                        </template>
                                    </span>
                                </template>
                            </el-tree>
                        </div>
                    </div>
                </div>
                <div class="flex-1 text-grey-darker text-center bg-grey-light px-4 py-2 m-2">
                    <div class="border-b border-40 py-2 m-2 w-full text-left">{{ __('Atribute selectate') }}</div>

                    <el-tree :data="field.attributes_selected" :props="field.defaultProps" draggable="true" :allow-drop="allowDrop" @node-drag-end="handleDragEnd" icon-class="fas fa-sort" default-expand-all>
                        <template #default="{ node, data }">
                            <span class="custom-tree-node w-full">
                                <span class="float-left"><i class="fas fa-sort"></i> {{ node.label }}</span>
                                <span v-if="data.id > 0" class="float-right">
                                    <el-button type="text" @click="() => addToFilter(node, data)">
                                        <span class="w-5">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                                <path d="M3.9 54.9C10.5 40.9 24.5 32 40 32l432 0c15.5 0 29.5 8.9 36.1 22.9s4.6 30.5-5.2 42.5L320 320.9 320 448c0 12.1-6.8 23.2-17.7 28.6s-23.8 4.3-33.5-3l-64-48c-8.1-6-12.8-15.5-12.8-25.6l0-79.1L9 97.3C-.7 85.4-2.8 68.8 3.9 54.9z" />
                                            </svg>
                                        </span>
                                    </el-button>
                                    <el-button type="text" @click="() => removeAttribute(node, data)">
                                        <span class="w-5">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                                <path d="M256 48a208 208 0 1 1 0 416 208 208 0 1 1 0-416zm0 464A256 256 0 1 0 256 0a256 256 0 1 0 0 512zM175 175c-9.4 9.4-9.4 24.6 0 33.9l47 47-47 47c-9.4 9.4-9.4 24.6 0 33.9s24.6 9.4 33.9 0l47-47 47 47c9.4 9.4 24.6 9.4 33.9 0s9.4-24.6 0-33.9l-47-47 47-47c9.4-9.4 9.4-24.6 0-33.9s-24.6-9.4-33.9 0l-47 47-47-47c-9.4-9.4-24.6-9.4-33.9 0z" />
                                            </svg>
                                        </span>
                                    </el-button>
                                </span>
                            </span>
                        </template>

                    </el-tree>

                </div>
                <div class="flex-1 text-grey-darker text-center bg-grey-light px-4 py-2 m-2">
                    <div class="border-b border-40 py-2 m-2 w-full text-left">{{ __('Filtre') }}</div>
                    <el-tree :data="field.filters_selected" :props="field.defaultProps" draggable="true" :allow-drop="allowDrop" @node-drag-end="handleDragEnd" icon-class="fas fa-sort" default-expand-all>
                        <template #default="{ node, data }">
                            <span class="custom-tree-node w-full">
                                <el-checkbox v-model="data.checked" @change="onChangeCheckedFilter">{{ node.label }}</el-checkbox>
                                <!-- <span class="float-left"><i class="fas fa-sort"></i> {{ node.label }}</span> -->
                                <span v-if="data.id > 0" class="float-right">
                                    <el-button type="text" @click="() => removeAttribute(node, data)">
                                        <span class="w-5">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                                <path d="M256 48a208 208 0 1 1 0 416 208 208 0 1 1 0-416zm0 464A256 256 0 1 0 256 0a256 256 0 1 0 0 512zM175 175c-9.4 9.4-9.4 24.6 0 33.9l47 47-47 47c-9.4 9.4-9.4 24.6 0 33.9s24.6 9.4 33.9 0l47-47 47 47c9.4 9.4 24.6 9.4 33.9 0s9.4-24.6 0-33.9l-47-47 47-47c9.4-9.4 9.4-24.6 0-33.9s-24.6-9.4-33.9 0l-47 47-47-47c-9.4-9.4-24.6-9.4-33.9 0z" />
                                            </svg>
                                        </span>
                                    </el-button>
                                </span>
                            </span>
                        </template>
                    </el-tree>
                </div>
            </div>
        </template>
    </FullWidthField>
</template>

<script>
    import { DependentFormField, HandlesValidationErrors } from 'laravel-nova'
    import { VueDraggableNext } from 'vue-draggable-next'
    import FullWidthField from "./FullWidthField.vue";
    import {
        Check,
        Delete,
        Edit,
        Message,
        Search,
        Star,
    } from '@element-plus/icons-vue'
    export default {

        mixins: [DependentFormField, HandlesValidationErrors],

        props: ['resourceName', 'resourceId', 'field'],

        components: {
            FullWidthField,
            draggable: VueDraggableNext,
        },

        data() {
            return {
                filterText: '',
                init_filters_selected: [],
                defaultProps: {
                    children: 'children',
                    label: 'label',
                },
                data: [
                    {
                        id: 1,
                        label: 'Level one 1',
                        children: [
                            {
                                id: 4,
                                label: 'Level two 1-1',
                                children: [
                                    {
                                        id: 9,
                                        label: 'Level three 1-1-1',
                                    },
                                    {
                                        id: 10,
                                        label: 'Level three 1-1-2',
                                    },
                                ],
                            },
                        ],
                    },
                    {
                        id: 2,
                        label: 'Level one 2',
                        children: [
                            {
                                id: 5,
                                label: 'Level two 2-1',
                            },
                            {
                                id: 6,
                                label: 'Level two 2-2',
                            },
                        ],
                    },
                    {
                        id: 3,
                        label: 'Level one 3',
                        children: [
                            {
                                id: 7,
                                label: 'Level two 3-1',
                            },
                            {
                                id: 8,
                                label: 'Level two 3-2',
                            },
                        ],
                    },
                ]
            };
        },

        watch: {
            filterText(val) {
                this.$refs.tree.filter(val);
            }
        },
        created() {
            // this.setInitialValue();
        },
        methods: {
            /*
             * Set the initial, internal value for the field.
             */
            setInitialValue() {

                var defaultValue = '';

                if (this.field.value) {
                    var val = this.field.value;
                    val.tree.attributes = this.field.attributes_selected;

                    defaultValue = JSON.stringify(val.tree);
                    //this.field.attributes_selected = val.tree.attributes;
                    if (val.tree.filters == undefined) {
                        this.field.filters_selected = this.init_filters_selected;
                    }
                    else {
                        this.field.filters_selected = val.tree.filters;
                    }
                }

                this.value = defaultValue;
            },

            /*
             * Fill the given FormData object with the field's internal value.
             */
            fill(formData) {
                formData.append(this.field.attribute, this.value || '')
            },

            /*
             * Update the field's internal value.
             */
            handleChange(value) {
                this.value = value
            },

            /*
             * Filter List
             *
             * @param data
             */
            filterNode(value, data) {
                if (!value) return true;
                return data.label.indexOf(value) !== -1;
            },

            /*
             *
             * Add Attribute
             * @param data
             */
            addAttribute(data) {
                var canAdd = this.canAddData(data, this.field.attributes_selected);

                if (canAdd == false)
                    return;
                const newChild = { id: data.id, label: data.label, prefix: data.prefix, sufix: data.sufix, children: [] };
                //console.log(newChild);
                for (var i = 0; i < this.field.attributes_selected.length; i++) {
                    if (this.field.attributes_selected[i].group_id == data.group_id && this.field.attributes_selected[i].children !== undefined) {
                        this.field.attributes_selected[i].children.push(newChild);
                    }
                }

                //COMMON PROBLEM: added attributes were not saving
                this.value = JSON.stringify({
                    'attributes': this.field.attributes_selected,
                    'filters': this.field.filters_selected
                });
            },

            /*
             * Remove element from list
             * @param node
             * @param data
             */
            removeAttribute(node, data) {
                const parent = node.parent;
                const children = parent.data.children || parent.data;
                const index = children.findIndex(d => d.id === data.id);
                children.splice(index, 1);

                var values = JSON.parse(this.value);
                values.attributes = this.field.attributes_selected;
                values.filters = this.field.filters_selected;
                this.value = JSON.stringify(values);
            },

            /*
             * Add to filters list
             * @param data
             */
            addToFilter(data) {
                var canAdd = this.canAddData(data, this.field.filters_selected);
                if (canAdd == false)
                    return;

                const newChild = {
                    id: data.data.id,
                    label: data.label,
                    prefix: data.data.prefix,
                    sufix: data.data.sufix,
                    children: [],
                };
                //console.log(data);
                //console.log(newChild);
                this.field.filters_selected.push(newChild);

                var values = JSON.parse(this.value);
                values.filters = this.field.filters_selected;

                this.value = JSON.stringify(values);
            },

            /*
             * Allow to drop only for next or prev.
             * @param draggingNode
             * @param dropNode
             * @param type
             * @returns {boolean}
             */
            allowDrop(draggingNode, dropNode, type) {
                return type !== 'inner';
            },

            /*
            * Handle Drag event End
            */

            handleDragEnd(draggingNode, dropNode, dropType, ev) {
                var values = JSON.parse(this.value);
                values.attributes = this.field.attributes_selected;
                console.log(values.attributes);
                values.filters = this.field.filters_selected;
                this.value = JSON.stringify(values);
            },



            /*
             * Check if node is already added
             *
             * @param data
             * @param array
             * @returns {boolean}
             */
            canAddData(data, array) {
                if (typeof data.data === "undefined")
                    var compair = data.id
                else
                    var compair = data.data.id

                var i = null;
                var j = null;

                for (i = 0; array.length > i; i += 1) {
                    for (j = 0; array[i]['children'].length > j; j += 1) {
                        if (array[i]['children'][j].id == compair) {
                            return false;
                        }
                    }

                }

                return true;
            },

            onChangeCheckedFilter() {
                var values = JSON.parse(this.value);
                values.filters = this.field.filters_selected;

                this.value = JSON.stringify(values);
            }
        },
    }
</script>

<style>
    .el-tree-node__label {
        font-size: 15px;
    }

    .dark .custom-tree-node svg {
        fill: #fff;
    }

    .custom-tree-node {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 15px;
        padding-right: 0px;
        margin-top: 10px;
        margin-bottom: 10px;
    }
</style>
