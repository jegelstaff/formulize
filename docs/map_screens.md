---
layout: default
permalink: documentation/map_screens/
title: Map screens
---

# Map screens

A map screen shows the entries in a form on a map. Each entry can be a pin, placed by a latitude and a longitude, or an area, such as a parcel of land or a delivery zone. Clicking a pin or an area shows its name, an optional description, and a link to the entry. People can also add entries from the map, by clicking where the new entry goes, or by drawing its area.

## Making a map of points

The form needs three things:

- **A latitude and a longitude.** Use two Number Boxes, with at least 6 decimal places. A Number Box with no decimal places rounds every point to the nearest degree, which moves it by up to 100 km.
- **A name for each entry,** such as a Place name. It's the heading of each pin's popup.
- **A description, if you want one.** It shows in the popup, under the name.

Then make the screen:

1. On the form's **Screens** tab, click **Create a new Screen**, give it a name, and choose **Map** as the kind of screen.
2. Save, and open the **Map Options** tab.
3. Under **Show entries as**, choose **Points**, then choose the latitude, longitude, label and description elements.
4. Save your changes.

Entries with no latitude or longitude are left off the map.

## Making a map of areas

Each entry's area is drawn in a **Map Shape** element.

1. Make a map screen as above, and on its **Map Options** tab, under **Show entries as**, choose **Areas**.
2. Choose the Map Shape element, and a label element, and save. If the form has no Map Shape element yet, leave **Add a new Map Shape element to the form** chosen, and one called Area is added to the form when you save. You can rename it on the form's **Elements** tab.

Entries with no area are left off the map. When the map is zoomed out so far that an area would be too small to see, it shows as a pin instead, and turns back into the area as you zoom in. A large area stays an area for longer than a small one.

## The other settings

On the **Map Options** tab:

- **Filters** put search boxes above the map, so people can narrow down which entries it shows. They work like the search boxes at the top of a list's columns.
- **Fundamental filters** always apply, and people can't see or change them. Use them for a map that is only ever about some of the entries, such as this year's.
- **View Entry Screen** is the form screen that opens from the link in a popup. Leave it on the default to use the form's default form screen.
- **Where should entries open?** In the drawer, the form slides in from the side, and the map stays beside it. On the full form screen, the form takes the place of the map, and the map comes back when the person leaves the form.
- **Add button text** is the text of the button that adds entries from the map. Leave it blank for no button.
- **Map Tiles** is the imagery the map is drawn on: streets, terrain, or satellite pictures, or a tile service of your own.

Whatever the screen's settings, people only see the entries their permissions allow.

## Adding entries from the map

This is what people see on a map with an Add button.

On a map of points, they click the button, then click the map where the new entry goes. The form opens with the latitude and longitude filled in. Pressing Esc, or clicking the button again, cancels.

On a map of areas, they click the button, then click the map at each corner of the new area. To finish, they click the first corner again, press Enter, or click **Finish the area**. Backspace, or **Remove the last corner**, takes back the last corner. The form opens with the area filled in.

The form doesn't have to show the latitude and longitude, or the Map Shape element. If it doesn't, the point or area is still saved with the entry.

## The Map Shape element

In a form, a Map Shape element is a small map. To draw an area, click **Draw the area**, then click the map at each corner, and click the first corner again to finish. Once there's an area:

- drag a corner to move it
- drag the point halfway between two corners to add a corner there
- right-click a corner to remove it
- click **Clear** to start again

On the element's **Options** tab you can choose the map's imagery, its height in the form, and where it starts for an entry with no area yet. In a list, the element shows how many corners each area has.

## The size of an area

A new Map Shape element comes with a **Map Shape Area** element, called "Size of the area", straight after it on the form. It holds the size of each entry's area, in hectares, and it's worked out whenever the entry is saved. Nobody types it.

- **In a list,** it's a column like any other. You can sort by it, search it, and add up the sizes with the list's calculations.
- **On a map,** choose it as the map screen's description element, to show each area's size in its popup.
- **To use another unit,** open the element's **Options** tab and choose acres, square kilometres, square miles or square metres, and how many decimal places to keep. Then click **Update the sizes**, so the entries already saved are worked out in the new unit.
- **To show the size in two units,** add another Map Shape Area element, and choose the Map Shape element it measures.
- **If you don't need the size,** delete the element.

## If something isn't working

- **There's no Add button.** Check that the screen has Add button text. The button only appears for people who can add entries to the form, and whose groups can see the latitude and longitude elements, or the Map Shape element. If the screen has a custom top template, it needs to print `$addButton`. The default templates do.
- **A new pin isn't where it was clicked.** Check the decimal places of the latitude and longitude Number Boxes, and give them at least 6.
- **An entry isn't on the map.** Check that it has a latitude and a longitude, or an area, and that the screen's fundamental filters let it through.

## Using AI

An AI assistant connected through MCP can make and change map screens with the `create_map_screen` and `update_map_screen` tools, Map Shape elements with `create_map_shape_element` and `update_map_shape_element`, and the size of an area with `create_map_shape_area_element` and `update_map_shape_area_element`. See the [MCP reference](/ai/mcp-reference).
