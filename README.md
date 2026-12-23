<p align="center"><a href="https://www.concept24.ro" target="_blank"><img src="https://www.concept24.ro/images/settings/cRMRwgu8VIrFOtTQYJbAOzRkhV8jdMOL8Yy7qQcJ.png" width="400" alt="C24 CMS"></a></p>

# Category Attributes

A Laravel Nova field for choosing which attributes a product category uses and which of them appear as filters in the product list.

> Part of the **C24CMS** e-commerce platform. The field works with the platform's own models and tables (listed under *Requirements*), so it is not a general purpose field.

## Requirements

| | Versions |
|---|---|
| PHP | 8.2 or newer |
| Laravel | 11.23 – 13 |
| Laravel Nova | 4 and 5 |
| Platform models | `App\Modules\Catalog\Models\Attribute`, `AttributeGroup` |

## Installation

```bash
composer require concept24/category-v2-attribute
```

The service provider is discovered automatically; there is nothing to publish.

## Usage

```php
use Concept24\CategoryV2Attribute\CategoryV2Attribute;

CategoryV2Attribute::make(__('Attributes and filters'), 'attributes_filters')
    ->options($model)      // the category being edited, or null on create
    ->hideFromIndex(),
```

The field shows the attribute groups with the attributes the category may receive: those without a category and those assigned to the category or to one of its ancestors. An attribute without a group cannot be chosen.

The groups are read through `Cache::flexible()`, which needs Laravel 11.23 or newer.

## Order of groups and attributes

The order column is read from the `$sortable['order_column_name']` property of `AttributeGroup`. If it is not set, `order_column` is used.

## Static helpers

They let other code (imports, APIs) read and write the same value as the field.

| Method | Result |
|---|---|
| `categoryIds($model)` | the ids of the category and of all its ancestors |
| `assignableGroups(array $categoryIds)` | the attribute groups, each with the attributes that can be chosen |
| `checkedFilterIds(?array $value)` | the ids of the filters whose box is ticked (a filter can be in the list without being ticked) |
| `withCheckedFilters(array $value, array $ids)` | the same value, with exactly those filters ticked |
| `valueFromForm(array $formValues)` | the value to save, built from the form values |

## Versions

| Version | Changes |
|---|---|
| 3.0.3 | Works on both Nova 4 and Nova 5 |
| 3.0.2 | Laravel 13; static helpers for use outside the form; Nova 5 only |

## License

MIT
