# Calling UNA services from PHP

[Find a module or service in the PHP reference](service-calls.md#module-lookup). The reference lists the arguments in call order, their defaults and any PHP return type. Select a signature to read the implementation and the examples or return values its author documented.

## Find the implementing method

1. Start with the module's registered name. For example, `bx_posts` uses `BxPostsModule`.
2. Search that class for the method. If it does not define the method, follow the parent link. Posts inherits `GetTitle` through `BxBaseModTextModule` from `BxBaseModGeneralModule`. It overrides `GetTimelinePost`, so use the Posts signature for that call.
3. Pass the suffix after `service` as the second argument to `bx_srv`. Both `GetTitle` and `get_title` select `serviceGetTitle`. Pass the arguments as an ordered array. Omit trailing optional arguments to use their defaults.

For example, after checking that the viewer can read the post, a caller can obtain its title with the following code.

```php
$sTitle = '';
if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts') && bx_is_srv('bx_posts', 'get_title'))
    $sTitle = bx_srv('bx_posts', 'get_title', [$iPostId]);
```

The inherited implementation returns an empty string when the field lookup fails. Other modules can return different data for the same service name. Check the implementation before relying on a return type or exposing a value to a visitor.

## Call a service outside the main module class

The fourth argument is the class suffix after the module's registered `class_prefix`. It defaults to `Module`. For the system prefix `Bx`, the suffix `TemplServiceCategory` selects [BxTemplServiceCategory](../template/scripts_templ/BxTemplServiceCategory.php). Its [base class](service-calls.md#bxbaseservicecategory) defines `CategoriesList`.

```php
if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts') &&
    bx_is_srv('system', 'categories_list', 'TemplServiceCategory')) {
    $mixedCategories = bx_srv('system', 'categories_list',
        ['bx_posts_cats', ['show_empty_categories' => true]], 'TemplServiceCategory');
}
```

The category service can return a site block or app data depending on the request. The active template can override a base implementation.

## Check access separately

The index describes source code. A site can disable modules or supply overrides. A successful `bx_is_srv` lookup establishes that the method exists. The caller must still enforce the relevant content visibility and action permissions.

[BxDolService](../inc/classes/BxDolService.php) checks separate lists for external, guest and macro calls. An entry in the PHP index grants none of these permissions. Use the [API v2 guide](api-v2.md) for HTTP endpoints.

## Refresh the reference

Install the development dependencies with Composer. From the repository root, run the following command in the PHP service.

```sh
docker compose exec -T -w /opt/una php php scripts/service_functions.php --reference > docs/service-calls.md
```

Review the diff with the source changes. The generator uses the PHP parser installed with PHPUnit and reads source without starting UNA or executing module installers. It scans core and Studio classes, base templates, module classes and module template overrides. It lists each public instance implementation once under its declaring class. Interface contracts, abstract declarations, static helpers, update packs and vendor libraries are outside the index. The module lookup includes packages with a main module class. Language packs without one have no entry.

Keep descriptions, examples, parameter meanings and return values in the method's PHPDoc so the signature link opens them alongside the code. The existing `-i` option still processes saved grep output.
