<?php

namespace Concept24\CategoryV2Attribute;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeGroup;
use Illuminate\Support\Collection;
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

    /**
     * Categoria și toți strămoșii ei (părinte, bunic etc.): o categorie de nivel 3+ moștenește atributele
     * setate pe categoria rădăcină.
     *
     * @return list<int>
     */
    public static function categoryIds($model = null): array
    {
        $categoryIds = [];
        $ancestor    = $model;
        while ($ancestor) {
            $categoryIds[] = $ancestor->id;
            $ancestor      = $ancestor->loadMissing('parent')->parent;
        }

        return $categoryIds;
    }

    /**
     * Grupurile de atribute cu atributele pe care le poate primi categoria: cele fără categorie sau setate pe
     * categorie ori pe un strămoș. Un atribut fără grup nu se poate alege. Folosit de câmp și de MCP (CategoryWriter).
     */
    public static function assignableGroups(array $categoryIds): Collection
    {
        // coloana de ordine a magazinului: `order_column` sau, pe platforma veche, `order`
        $orderColumn = (new AttributeGroup)->sortable['order_column_name'] ?? 'order_column';

        return AttributeGroup::with([
            'attributes' => function ($query) use ($orderColumn) {
                $query->orderBy($orderColumn);
            }])
            ->whereHas('attributes', function ($query) use ($categoryIds) {
                $query->whereIn('category_id', $categoryIds)
                    ->orWhereNull('category_id');
            })
            ->orderBy($orderColumn)
            ->get()
            ->each(fn (AttributeGroup $group) => $group->setRelation('attributes', $group->attributes->filter(
                fn ($attribute) => $attribute->category_id == null || in_array($attribute->category_id, $categoryIds)
            )->values()));
    }

    public function options($model = null)
    {
        $categoryIds = self::categoryIds($model);

        $cacheKey = 'attribute_groups_'.($model ? $model->id : 'default');
        $groups   = Cache::flexible($cacheKey, [5, 86400], fn () => self::assignableGroups($categoryIds));

        $selectedGroups = [];
        if ($model && $model->attributes_filters) {
            $selectedGroups = $model->attributes_filters['tree_grouped_attributes'] ?? [];
        }

        $options = collect();
        foreach ($groups as $group) {
            $array = [
                'id'       => null,
                'group_id' => $group->id,
                'label'    => ucfirst(strtolower($group->name)),
                'children' => [],
            ];

            // atributele sunt deja filtrate pe categorie și strămoși (assignableGroups)
            foreach ($group->attributes as $att) {
                $array['children'][] = [
                    'id'       => $att->id,
                    'group_id' => $group->id,
                    'label'    => strtolower($att->name),
                    'prefix'   => $att->prefix,
                    'sufix'    => $att->sufix,
                ];
            }

            $options->push($array);
        } // endforeach

        $selectedGroupsIds  = [];
        $attributesSelected = collect();

        foreach ($selectedGroups as $selectedGroup) {
            $group = $groups->firstWhere('id', $selectedGroup['group_id']);

            if (! $group) {
                continue;
            }

            $selectedGroupsIds[$group->id] = $group->id;
            $attributesSelected->push([
                'id'       => null,
                'group_id' => $group->id,
                'label'    => ucfirst(strtolower($group->name)),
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
            'options'      => $options->toArray(),
            'defaultProps' => [
                'children' => 'children',
                'label'    => 'label',
            ],
            'attributes_selected' => $attributesSelected->toArray(),
            'filters_selected'    => [],
            'display_values'      => $model ? $model->attributes_filters : [],
        ]);
    }

    /**
     * Hydrate the given attribute on the model based on the incoming request.
     */
    protected function fillAttributeFromRequest(NovaRequest $request, $requestAttribute, $model, $attribute): void
    {
        $formValues = json_decode($request->$requestAttribute, true);

        if (! $formValues || ! count($formValues)) {
            return;
        }

        $model->attributes_filters = self::valueFromForm($formValues);
    }

    /**
     * Filtrele bifate ale unei categorii (caseta de lângă filtru, separată de prezența lui în listă).
     *
     * @param  array<string, mixed>|null  $value  `attributes_filters`
     * @return list<int>
     */
    public static function checkedFilterIds(?array $value): array
    {
        return collect($value['tree']['filters'] ?? [])
            ->filter(fn ($filter) => is_array($filter) && filter_var($filter['checked'] ?? false, FILTER_VALIDATE_BOOLEAN))
            ->map(fn (array $filter) => (int) $filter['id'])->values()->all();
    }

    /**
     * `attributes_filters` cu bifele date; orice refacere a listei de filtre le reia de aici, altfel s-ar pierde.
     *
     * @param  array<string, mixed>  $value
     * @param  list<int>  $ids
     * @return array<string, mixed>
     */
    public static function withCheckedFilters(array $value, array $ids): array
    {
        foreach ($value['tree']['filters'] ?? [] as $i => $filter) {
            $value['tree']['filters'][$i]['checked'] = in_array((int) $filter['id'], $ids, true);
        }

        return $value;
    }

    /**
     * Valoarea salvată în `site_categories.attributes_filters` din selecția formularului:
     * `{filters: [items], attributes: [grupuri cu children]}`. Aceeași formulă pentru CMS și MCP (CategoryWriter),
     * ca o categorie salvată pe oricare cale să aibă exact același JSON.
     */
    public static function valueFromForm(array $formValues): array
    {
        $fieldValue            = [];
        $treeAttributes        = [];
        $treeGroupedAttributes = [];
        foreach ($formValues as $type => $values) {
            foreach ($values as $index => $val) {
                $type = strtolower($type);
                if ($type == 'filters') {
                    $fieldValue[$type][] = $val['id'];

                    if (! array_key_exists('checked', $val)) {
                        $formValues['filters'][$index]['checked'] = false;
                    }
                }

                if ($type == 'attributes') {
                    if (isset($val['children']) && count($val['children']) > 0) {
                        foreach ($val['children'] as $child) {
                            $fieldValue[$type][] = $child['id'];
                            $treeAttributes[]    = $child;
                        }
                        $treeGroupedAttributes[] = $val;
                    }
                }
            } // endforeach
        } // endforeach

        $data = [
            'id'   => $fieldValue,
            'tree' => [
                'filters'    => $formValues['filters'] ?? [],
                'attributes' => $treeAttributes,
            ],
            'tree_grouped_attributes' => $treeGroupedAttributes,
        ];

        return $data;
    }
}
