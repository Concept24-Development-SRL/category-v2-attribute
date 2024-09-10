<?php

namespace Concept24\CategoryV2Attribute;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeGroup;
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

    public function options($model=null)
    {
       
        $groups = AttributeGroup::with('attributes')->whereHas('attributes', function ($query) use ($model) {
            $query->where('category_id', $model->id)->orWhere('category_id', $model->parent_id)
                  ->orWhereNull('category_id');
        })->get();
      
        $options = collect();
        $attributes_selected = collect();

        $attributesCat = collect();
        $selectedGroups = [];
        if ($model && $model->attributes_filters)
        {
            $attributes_filters = collect($model->attributes_filters)->map(function($row) {
                return (object) $row;
            });
            
            $attributesCat = isset($attributes_filters['id']->attributes) ? collect($attributes_filters['id']->attributes) : [];

            $selectedGroups = isset($model->attributes_filters['tree_grouped_attributes']) ? $model->attributes_filters['tree_grouped_attributes'] : [];
        }

        foreach($groups as $group){
            $array = [];
            $array = [
                'id'=>null,
                'group_id'=>$group->id,
                'label' => ucfirst(strtolower($group->name)),
                'children' => [],
            ];
            //Se afiseaza doar atributele care au alocata categoria curenta sau cele care nu au nicio categorie alocata
            $attributes = $group->attributes->filter(function ($attribute) use ($model){
                return $attribute->category_id == $model->id || $attribute->category_id == null || $attribute->category_id == $model->parent_id;
            });
          
            foreach($attributes as $att)
            {
                $array['children'][]=[
                    'id'=>$att->id,
                    'group_id'=>$group->id,
                    'label' => strtolower($att->name),
                    'prefix'=>$att->prefix,
                    'sufix'=>$att->sufix,
                ];
            }

            $options->push($array);
        } //endforeach

        $selectedGroupsIds = [];
        if ($selectedGroups)
        {
            foreach ($selectedGroups as $selectedGroup)
            {
                $group = AttributeGroup::find($selectedGroup['group_id']);
                if($group)
                {
                    $array_fill = [];
                    $array_fill = [
                        'id'=>null,
                        'group_id'=>$group->id,
                        'label' => ucfirst(strtolower($group->name)),
                        'children' => $selectedGroup['children'],
                    ];
                    $selectedGroupsIds[$group->id] = $group->id;
                }
                if(!empty($array_fill))
                    $attributes_selected->push($array_fill);
            }
        }
        foreach ($options as $option)
        {
            if (!isset($selectedGroupsIds[$option['group_id']]))
            {
                $option['children'] = [];
                $attributes_selected->push($option);
            }
        }
        $defaultProps = [
            'children'=>'children',
            'label'=>'label',
        ];
        //dd($attributes_selected->toArray());
        return
            $this->withMeta([
                'options'=>$options->toArray(),
                'defaultProps'=> $defaultProps,
                'attributes_selected' => $attributes_selected->toArray(),
                'filters_selected' => [],
                'display_values' => $model?$model->attributes_filters:[],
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
        $formValues = json_decode($request->$requestAttribute,true);

        $fieldValue = [];

        if (!$formValues || !count($formValues))
            return;
        $treeAttributes = [];
        $treeGroupedAttributes = [];
        $treeFilters = isset($formValues['filters'])?$formValues['filters']:[];
        foreach($formValues as $type=>$values){
            foreach($values as $val){
                $type = strtolower($type);
                if ($type == 'filters')
                    $fieldValue[$type][] = $val['id'];

                if ($type == 'attributes')
                {
                    if (isset($val['children']) && count($val['children']) > 0)
                    {
                        foreach ($val['children'] as $child)
                        {
                            $fieldValue[$type][] = $child['id'];
                            $treeAttributes[] = $child;
                        }
                        $treeGroupedAttributes[] = $val;
                    }
                }
            } //endforeach
        } //endforeach
       
        $data = [
            'tree'=>[
                'filters' => $treeFilters,
                'attributes' => $treeAttributes,
            ],
            'id' => $fieldValue,
            'tree_grouped_attributes' => $treeGroupedAttributes,
        ];

        $model->attributes_filters = $data;
    }
}
