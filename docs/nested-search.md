# Nested fields in extended search

A module can opt its main entry search into fields from a nested form. For example, People can show a Skills section in extended search. Searching for a skill returns people, with each matching person listed once.

## Enable a section

1. Enable the nested input on the parent view display and on the add or edit display. Enable the fields to search on the child form and its view display.
2. In the parent form's existing `sys_objects_form.params` array, set `searchable_nested_forms` to a list of input names or registered child form objects. Keep the other parameters. A module that ships this setting must supply it in install SQL and a migration.
3. Clear the database cache and verify the search form as a reader of each intended membership level.

For example, this PHP fragment shows the parent parameter before serialization for the People form.

```php
$aParams['searchable_nested_forms'] = ['skills'];
```

On a stock site this feature stays off. Enabling it does not require resetting existing search fields. Nested fields are resolved for the reader separately from the saved list. The main search object, content info object and module must share a name.

## Which fields appear

The parent input must be a visible nested form. Its registered child must belong to that parent and module, with a matching form template, a table, a primary key and a `content_id` column pointing to the entry. The child view display follows the usual `<object>_view` convention. The parent input name cannot contain the reserved separator `__`.

Only enable forms whose child records inherit entry visibility. This feature does not implement additional row-level permissions specific to a custom module. The resolver excludes fields with individual privacy settings, fields hidden from the reader on the view display, identifiers and fields without a searchable column. Location searches use separate metadata and are unsupported.

## Query behavior

The form and API use `nested__<input>__<column>`, for example `nested__skills__skill_name`. The server selects the operator from the field type. A blank section adds no condition to the entry query. Conditions in one section must match the same child row. Conditions in different sections must each match. Filtering happens before pagination.

For a large child table, index `content_id` and check the query plan with representative data. Text searches use the same substring matching as other extended search fields.
