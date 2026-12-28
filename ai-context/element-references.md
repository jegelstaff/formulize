# Element references

Formulize has to find every place that refers to an element, for the usage report, for cleaning up after a delete, and for renaming a handle. Those places are declared once. When you add something that refers to an element, declare it, or those three features will miss it.

- **Settings and tables:** add the location to `$modversion['formulize_element_references']` in `xoops_version.php`, or to the element type handler's `static $eleValueReferences`. `formulizeElementReferences` (`class/elementReferences.php`) reads both. Never write a per-class scanner.
- **Function and method parameters:** give any new function or method that takes an element an `@formulizeElement` line in its docblock. `formulizeElementParameters` (`class/elementParameters.php`) reads them, so a rename can update quoted handles passed to them in any code. A method is matched by name alone, so never tag a method whose name another class uses. See [Declaring parameters that take elements](../docs/element_parameters.md).
- **Linked element sources:** read and write them only through `formulize_linkedSourceParts()` and `formulize_linkedSourceString()`. Never `explode()` them yourself.

## Settings that name groups

Groups are declared the same way, separately, in two kinds. Copying group permissions, template group syncing, deleting a group and database sync all find them through `formulizeGroupReferences` (`class/groupReferences.php`).

- **A setting that names groups inside a value,** such as a list of ids in an element's options or a custom button: `$modversion['formulize_group_references']`, and each element type's `static $eleValueGroupReferences`. Declare it with its shape, or a copied group won't get it. The shape matters most when no groups are left, because empty can mean everyone. The class's docblock lists them.
- **A table with a row for each group that's given something,** such as permissions, menu links and per-group filters: `$modversion['formulize_group_rows']`, with the columns that hold a group's id and how its rows are copied. `copyRows()` and `deleteRows()` work from it, so a new table of this kind needs only its declaration, and no code in `copyGroupPermissions()` or `deleteGroupById()`. Rows that aren't what a group is given, such as its members and the entries it owns, are declared too, as never copied, so that they're deleted with the group.

`tests/group_references_test.php` checks that every declared table and column is in the database.

## Dependency methods

`getElementDependencies()`, each element type's `getEleValueDependencies()`, and the `convertDependenciesForImport()` / `Export()` and `convertEleValueDependenciesForImport()` / `Export()` methods look unused, because the usage report and renaming read the declarations above instead. [Configuration as code](../docs/configuration_as_code.md) relies on them. Don't remove or narrow them when you change how references are handled, and check that an export still writes handles and an import still accepts them if a storage format moves to ids.
