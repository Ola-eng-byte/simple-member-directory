# Simple Member Directory

A demo WordPress plugin with a custom MySQL table and a searchable directory.

## Install
1. Upload the zip under Plugins > Add New > Upload Plugin, then activate.
2. Add members from the Members menu.
3. Put `[member_directory]` on a page. Use pretty permalinks.

## What it shows
- Table creation with `dbDelta`
- Prepared queries with `$wpdb`
- Nonce and capability checks, input sanitising, output escaping

## Limits
No editing, deleting or pagination. Shows the first 50 matches.
