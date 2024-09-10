<template>
    <full-width-field :field="field" :errors="errors" :show-help-text="showHelpText">
        <template slot="field">
            <div class="flex bg-grey-lighter w-full">
                <div class="flex-1 text-grey-darker text-center bg-grey-light px-4 py-2 m-2">
                    <div class="border-b border-40 py-2 m-2 w-full text-left">{{ __('Lista Atribute') }}</div>
                    <div>
                        <el-input placeholder="Filter keyword" v-model="filterText">
                        </el-input>
                        <el-tree class="filter-tree" :data="field.options" :props="field.defaultProps"
                            :filter-node-method="filterNode" draggable="false" ref="tree">
                            <span class="custom-tree-node w-full" slot-scope="{ node, data }">
                                <span class="float-left">{{ node.label }}</span>
                                <span v-if="data.id > 0" class="float-right">
                                    <el-button type="text" @click="() => addAttribute(data, node)">
                                        <i class="fas fa-plus-circle"></i>
                                    </el-button>
                                </span>
                            </span>
                        </el-tree>
                    </div>
                </div>
                <div class="flex-1 text-grey-darker text-center bg-grey-light px-4 py-2 m-2">
                    <div class="border-b border-40 py-2 m-2 w-full text-left">{{ __('Atribute selectate') }}</div>

                    <el-tree :data="field.attributes_selected" :props="field.defaultProps" draggable="true"
                        :allow-drop="allowDrop" @node-drag-end="handleDragEnd" icon-class="fas fa-sort" default-expand-all>
                        <span class="custom-tree-node w-full" slot-scope="{ node, data }">
                            <span class="float-left"><i class="fas fa-sort"></i> {{ node.label }}</span>
                            <span v-if="data.id > 0" class="float-right">
                                <el-button type="text" @click="() => addToFilter(node, data)">
                                    <i class="fas fa-filter"></i>
                                </el-button>
                                <el-button type="text" @click="() => removeAttribute(node, data)">
                                    <i class="fas fa-times-circle"></i>
                                </el-button>
                            </span>
                        </span>

                    </el-tree>

                </div>
                <div class="flex-1 text-grey-darker text-center bg-grey-light px-4 py-2 m-2">
                    <div class="border-b border-40 py-2 m-2 w-full text-left">{{ __('Filtre') }}</div>
                    <el-tree :data="field.filters_selected" :props="field.defaultProps" draggable="true"
                        :allow-drop="allowDrop" @node-drag-end="handleDragEnd" icon-class="fas fa-sort" default-expand-all>
                        <span class="custom-tree-node w-full" slot-scope="{ node, data }">
                            <span class="float-left"><i class="fas fa-sort"></i> {{ node.label }}</span>
                            <span v-if="data.id > 0" class="float-right">
                                <el-button type="text" @click="() => removeAttribute(node, data)">
                                    <i class="fas fa-times-circle"></i>
                                </el-button>
                            </span>
                        </span>
                    </el-tree>
                </div>
            </div>
        </template>
    </full-width-field>
</template>

<script>
import { FormField, HandlesValidationErrors } from 'laravel-nova'
import draggable from 'vuedraggable'

export default {
    mixins: [FormField, HandlesValidationErrors],

    props: ['resourceName', 'resourceId', 'field'],

    components: {
        draggable,
    },

    data() {
        return {
            filterText: '',
            init_filters_selected: []
        };
    },

    watch: {
        filterText(val) {
            this.$refs.tree.filter(val);
        }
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
                'attributes':this.field.attributes_selected,
                'filters':this.field.filters_selected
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

            const newChild = { id: data.data.id, label: data.label, prefix: data.data.prefix, sufix: data.data.sufix, children: [] };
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

    },
}
</script>

<style>
.el-tree-node__label {
    font-size: 15px;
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


