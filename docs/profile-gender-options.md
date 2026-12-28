# Change or hide gender options in Studio

The **Gender** field is optional on a stock People profile. The choices come from a shared data list called **Sex** in the English version of Studio. Profile forms, search filters and ad targeting have separate visibility controls.

## Add a choice

1. In **Studio → Forms → Data Lists**, choose **System** under **Module** and **Sex** under **Data list**.
2. Open **Actions → Add New Item**. Enter a title such as **Nonbinary**. Use the language selector to fill in a title for each installed language.
3. Leave **Use empty value for this item** unchecked so the choice can be saved. Select **Add** and reload the list.
4. Check a test profile and **People search**. The same choice should appear in both places.

To change the wording of an existing choice, use **Edit Item** on that row. A label change affects everyone who selected that value. Add a separate item for a different meaning. Keep an empty option for people who prefer to leave the field unanswered.

## Hide the field

In **Studio → Forms**, choose the module and form below. Open **Manage fields** for each display and turn off **Gender**. Open **Search Forms** separately to turn off **Gender** in the corresponding filters.

| Where to check | Module | Form or search form | Displays |
| --- | --- | --- | --- |
| Profile entry | People | People | Add Person, Edit Person |
| Profile details | People | People | View Person, Full View Person |
| People filters | People | People search | Search Fields |
| Ad targeting, if installed | Ads | Ads | With Price and With Price and Year, both Add and Edit |
| Ad filters, if installed | Ads | Ads Search | Search Fields |

Check any custom displays or search forms your site adds. Disabling a field leaves existing values in storage. Before removing a list item, decide how to handle profiles and ads that already use it.

## Verify the result

Use a test member to create or edit a profile, save it and reopen it. Check the public profile and its Info tab as another viewer. Open People search and expand the filters. If you kept the field, try the new choice and clear it again. If you hid it, confirm the filter is gone too. Repeat the check in each site language and in any installed apps.
