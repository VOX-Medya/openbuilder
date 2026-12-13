# Starter template library

OpenBuilder reads bundled Elementor exports from `templates/library/<slug>/`.
Each folder must contain a `template.json` in Elementor export format:

```json
{
  "content": [],
  "page_settings": {},
  "type": "section",
  "title": "Template title"
}
```

`content` must be an array of Elementor element data and should use widgets
available in free Elementor when the template is intended for all users.
`page_settings` is optional and defaults to an empty object.

Add a `thumbnail.png` for the template card and large preview; `thumbnail.svg`
is also accepted when a PNG is not available. An optional `meta.json` can define
a category and searchable tags:

```json
{
  "category": "Hero",
  "tags": ["headline", "intro"]
}
```

Relative image `url` values in the export are resolved against that template's
folder and served from the plugin URL when the referenced file exists there.
Use lowercase slug folder names containing letters, numbers, and hyphens only.

The source is read-only. Add or update template files in the plugin, then open
the Elementor editor's template Library and select the OpenBuilder tab.
