<?php

namespace Concept24\CategoryV2Attribute;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeGroup;
use Illuminate\Support\Facades\Cache;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Http\Requests\NovaRequest;

class CategoryV2Attribute extends Field
{
    /**
     * The field's component.
     *
     * @var string
     */
    public $component = 'category-v2-attribute';

    public function options($model = null)
    {
        $cacheKey = 'attribute_groups_' . ($model ? $model->id : 'default');
        $groups = Cache::flexible($cacheKey, [5, 86400], function () use ($model) {
            return AttributeGroup::with([
            'attributes' => function ($query) {
                $query->orderBy('order');
            }])
            ->whereHas('attributes', function ($query) use ($model) {
                $query->where('category_id', $model->id)
                ->orWhere('category_id', $model->parent_id)
                ->orWhereNull('category_id');
            })
            ->orderBy('order')
            ->get();
        });

        $selectedGroups = [];
        if ($model && $model->attributes_filters) {
            $selectedGroups = $model->attributes_filters['tree_grouped_attributes'] ?? [];
        }

        $options = collect();
        foreach ($groups as $group) {
            $array = [
                'id' => null,
                'group_id' => $group->id,
                'label' => ucfirst(strtolower($group->name)),
                'children' => [],
            ];

            //Se afiseaza doar atributele care au alocata categoria curenta sau cele care nu au nicio categorie alocata
            $attributes = $group->attributes->filter(function ($attribute) use ($model) {
                return $attribute->category_id == $model->id || $attribute->category_id == null || $attribute->category_id == $model->parent_id;
            });

            foreach ($attributes as $att) {
                $array['children'][] = [
                    'id' => $att->id,
                    'group_id' => $group->id,
                    'label' => strtolower($att->name),
                    'prefix' => $att->prefix,
                    'sufix' => $att->sufix,
                ];
            }

            $options->push($array);
        } //endforeach

        $selectedGroupsIds = [];
        $attributesSelected = collect();

        foreach ($selectedGroups as $selectedGroup) {
            $group = $groups->firstWhere('id', $selectedGroup['group_id']);

            if (!$group) {
                continue;
            }

            $selectedGroupsIds[$group->id] = $group->id;
            $attributesSelected->push([
                'id' => null,
                'group_id' => $group->id,
                'label' => ucfirst(strtolower($group->name)),
                'children' => $selectedGroup['children'],
            ]);
        }

        foreach ($options as $option) {
            if (isset($selectedGroupsIds[$option['group_id']])) {
                continue;
            }

            $option['children'] = [];
            $attributesSelected->push($option);
        }

        return $this->withMeta([
            'options' => $options->toArray(),
            'defaultProps' => [
                'children' => 'children',
                'label' => 'label',
            ],
            'attributes_selected' => $attributesSelected->toArray(),
            'filters_selected' => [],
            'display_values' => $model ? $model->attributes_filters : [],
        ]);
    }

    /**
     * Hydrate the given attribute on the model based on the incoming request.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @param  string  $requestAttribute
     * @param  object  $model
     * @param  string  $attribute
     * @return void
     */
    protected function fillAttributeFromRequest(NovaRequest $request,$requestAttribute, $model,$attribute)
    {
        $formValues = json_decode($request->$requestAttribute, true);

        if (!$formValues || !count($formValues)){
            return;
        }

        $fieldValue = [];
        $treeAttributes = [];
        $treeGroupedAttributes = [];
        foreach ($formValues as $type => $values) {
            foreach ($values as $index => $val) {
                $type = strtolower($type);
                if ($type == 'filters'){
                    $fieldValue[$type][] = $val['id'];

                    if (!array_key_exists( 'checked', $val )){
                        $formValues['filters'][$index]['checked'] = false;
                    }
                }

                if ($type == 'attributes') {
                    if (isset($val['children']) && count($val['children']) > 0) {
                        foreach ($val['children'] as $child) {
                            $fieldValue[$type][] = $child['id'];
                            $treeAttributes[] = $child;
                        }
                        $treeGroupedAttributes[] = $val;
                    }
                }
            } //endforeach
        } //endforeach

        $data = [
            'id' => $fieldValue,
            'tree' => [
                'filters' => $formValues['filters'] ?? [],
                'attributes' => $treeAttributes,
            ],
            'tree_grouped_attributes' => $treeGroupedAttributes,
        ];

        $model->attributes_filters = $data;
    }
}
