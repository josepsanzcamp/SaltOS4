# Dashboard

## When to set the layout

The `layout` of groups, apps and widgets is optional. The dashboard reads it in `__dashboard_helper()` in `code/apps/dashboard/php/dashboard.php`, and an item without `layout` is not shown in the dashboard. A layout that is not valid throws an error and breaks the whole dashboard.

A new app should set `layout` for its group, for its button when it has the `menu` permission and for each widget with the `widget` permission. An app such as `login` with no menu button needs no layout.

## Grid coordinates

Use a quoted string `"x,y,w,h"` with four integers and no spaces. The column `x` and row `y` start at zero. Width `w` and height `h` are positive, and `x + w` must fit in the 12 columns. The `position` field controls ordering separately.

## Finding free space

Check the layouts in all installed manifests, including widgets. Choose unused rectangles. To append below everything, use the largest existing `y + h` as the first free row. For example, if that row is 19, place a group at `"0,19,4,2"` and its button at `"0,21,1,1"`. Coordinates are relative to the whole grid, including for buttons in a group.

## Verify the dashboard

After `make setuponly`, sign in with a user who has the relevant permissions. Check that the dashboard loads, that the new items appear without overlapping existing items and that the app button opens the intended list. If the dashboard fails, check the layouts of all active groups, menu apps and widgets. If an item is missing, check that it has a layout.
