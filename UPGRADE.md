# Upgrade guide: Bootstrap 5 and jQuery 4

This guide covers the move of the backend and installer to Bootstrap 5 and the move of the backend and frontend to
jQuery 4. Read it before you update a client project that has custom backend modules, custom frontend modules or its
own theme.

Source pull requests:

- #472 and #474: backend and installer on Bootstrap 5
- #483: unused npm packages removed
- #484: jQuery 4, jstree 3, Tom Select, jquery-migrate removed
- #485: native Bootstrap 5 JavaScript API instead of the jQuery bridge

## 1. After deploying

Import the core backend translations once on every existing environment:

```bash
bin/console forkcms:locale:import -f src/Backend/Core/Installer/Data/locale.xml
```

This step is manual because the changed translations live in the Fork CMS core:

- The installer only reads `src/Backend/Core/Installer/Data/locale.xml` on a fresh install, so an existing database
  keeps the old translations.
- The deploy only imports the `locale.xml` files in `migrations/`. That folder belongs to each client project, not to
  the Fork CMS template, so core changes never come with a migration.

You can also add the changed items to a `migrations/*/locale.xml` file in the client project, so the deploy imports
them. The import picks up:

- the forgot password link in the failed login error (`InvalidEmailPasswordCombination`), which now uses `data-bs-*`
  attributes
- the new `TimeAgo*` labels

The deploy already runs `forkcms:cache:clear`, which rebuilds the navigation cache with the new `allow_move` key that
the pages tree needs. Outside a deploy, for example on a local copy, run `bin/console forkcms:cache:clear` yourself.

## 2. Backend templates (Bootstrap 3 to 5)

Core templates, the form theme (`Core/Layout/Templates/FormLayout.html.twig`, based on `bootstrap_5_layout`), the
PHP generated data grid markup and the `{% seo %}` tag already use Bootstrap 5. Update the templates of custom
backend modules the same way.

| Bootstrap 3 / Fork | Bootstrap 5 |
|---|---|
| `data-toggle`, `data-target`, `data-dismiss` | `data-bs-toggle`, `data-bs-target`, `data-bs-dismiss` |
| `panel`, `panel-heading`, `panel-body` | `card`, `card-header`, `card-body` |
| `btn-default` | `btn-secondary` |
| `.form-group` | `mb-4` |
| `.form-inline` | `row g-2` with `col-auto` columns, or an `input-group` |
| `.page-header` | `border-bottom pb-2 mt-5 mb-4` |
| `.has-error` on a form row | `is-invalid` on the field |
| `.has-error` on a tab | `text-bg-danger` on the tab link |

- The backend no longer styles `.form-group`, `.form-inline`, `.page-header` and `.has-error`. Custom templates that
  still use them lose their spacing and error colors, they do not throw errors.
- Bootstrap 5 no longer blocks the default action of a dismiss button. Give every `data-bs-dismiss` button
  `type="button"`, otherwise Cancel inside a form submits that form. The `buttonIcon` macro does this for you.
- `btn-input` is a new button size at the height of a form control. Use it for a button next to a select.

### Icons

The backend moved from Font Awesome 4 to Font Awesome 6. The `fa fa-*` classes still work, but Font Awesome 6 dropped
the Font Awesome 4 names with an `-o` suffix and a few others. Check the icons of custom modules, for example
`fa-pencil-square-o` becomes `fa-pen-to-square`.

## 3. Backend JavaScript

### Bootstrap modals, tabs and tooltips

Core calls the native Bootstrap 5 API through new helpers in `src/Backend/Core/Js/backend.js`:

```js
jsBackend.modal.show('#myDialog')
jsBackend.modal.hide('#myDialog')
jsBackend.tabs.show('a[href="#tabContent"]')
```

The helpers take a selector, an element or a jQuery object. They handle every match and do nothing when nothing
matches, like the jQuery bridge. For tooltips, use `new bootstrap.Tooltip(element)` or
`bootstrap.Tooltip.getOrCreateInstance(element)`.

The jQuery bridge (`$(el).modal()`, `.tab()`, `.tooltip()`) still works in this release, so custom modules keep
working. Move them to the helpers anyway: Bootstrap 6 drops the bridge.

Do not add `<body data-bs-no-jquery>` yet. It also stops Bootstrap from sending its events through jQuery, so every
jQuery handler such as `.on('shown.bs.modal', ...)` stops firing.

Native `show()` fires `show.bs.modal` synchronously. Bind your event handlers before you call `show()`.

### Removed jQuery plugins

| Removed | Replacement |
|---|---|
| `$.fn.keyValueBox`, `$.fn.tagsBox` | Tom Select, like the core tag fields |
| bootstrap-tagsinput | Tom Select (`js/vendors/tom-select.complete.min.js`) |
| jQuery cropper (`$(el).cropper()`) | cropperjs (`new Cropper(element, options)`) |
| CKEditor jQuery adapter (`.ckeditor()`, `.ckeditorGet()`, the `.val()` override) | `jsBackend.ckeditor.replace(element)`, `jsBackend.ckeditor.getData(element)`, `jsBackend.ckeditor.setData(element, data)` |
| `js/vendors/jquery.fine-uploader.min.js` | `js/vendors/fine-uploader.min.js` with `qq.FineUploader` |
| `jsBackend.layout.showBrowserWarning` | none |

A custom module that still calls a removed plugin fails with `$(...).pluginName is not a function`.

### Date fields

Backend date fields are native `<input type="date">` fields instead of the jQuery UI datepicker. They submit the date
as `Y-m-d`. Update custom JavaScript or PHP that expects another date format from those fields.

### Pages and media folder tree

jstree 0.9.9a (`Pages/Js/jstree/*`, `$.tree`) is replaced by jstree 3.3.

- The tree markup changed: no `<ins>` elements, new `data-allow-move` and `data-allow-children` attributes, and media
  library folders no longer nest a `div`.
- `_tree.scss` only overrides the jstree default theme. Custom styles for the old tree markup no longer apply.
- The open and closed state moves from the `jstree_*` cookies to localStorage. Users see a collapsed tree once after
  the update.

## 4. jQuery 4 (backend and frontend)

jQuery 4.0 replaces jQuery 3.5, and jquery-migrate is no longer loaded. jQuery UI stays, on 1.14.2.

Replace these calls in custom modules and themes:

| Removed | Replacement |
|---|---|
| `$.trim(value)` | `value.trim()` |
| `$.isArray(value)` | `Array.isArray(value)` |
| `$.isFunction(value)` | `typeof value === 'function'` |
| `$.parseJSON(json)` | `JSON.parse(json)` |
| `$.now()` | `Date.now()` |
| `$.isNumeric`, `$.type` | plain JavaScript checks |
| `.live()`, `.die()` | `$(document).on(event, selector, handler)`, `.off()` |
| `.size()` | `.length` |
| `.andSelf()` | `.addBack()` |
| `$.browser` | feature detection |

- `.attr('checked')`, `.attr('disabled')` and `.attr('selected')` return the HTML attribute, not the current state.
  Use `.prop()` to read or set the state.
- `:disabled` now uses the native selector, which also matches the options of a disabled `<select>`. Check
  `option.disabled` when you need the option itself.

## 5. Frontend and themes

- typeahead and Bloodhound are removed: `js/vendors/typeahead.bundle.min.js`, the typeahead styles in `Search.css` and
  the theme's `_twitter-typeahead.scss`. The search field uses Tom Select.
- `jsFrontend.search.livesuggest()` takes the search term as an argument.
- `$.fn.shareMenu` is removed.
- The Bootstrap theme uses Bootstrap 5 markup in the core macros, `data-bs-toggle` on the profile login dropdown and
  `text-bg-secondary rounded-pill` on badges. Update overridden theme templates that still use Bootstrap 3 or 4
  classes.

## 6. Removed files and packages

If a custom module or theme loads one of these files or packages, remove the reference or replace it:

- Vendor files: `js/vendors/bootstrap.min.js`, `js/vendors/bootstrap-accessibility.min.js`,
  `js/vendors/bootstrap-tagsinput.min.js`, `js/vendors/jquery-migrate.min.js`, `js/vendors/jquery.fine-uploader.min.js`,
  `js/vendors/slick.min.js`, `js/vendors/typeahead.bundle.min.js`, the Font Awesome 4 fonts
- npm packages: bootstrap-sass, Bootstrap 4, popper.js 1, Font Awesome 4, bootstrap-tagsinput,
  bootstrap-accessibility-plugin, lodash, highcharts, `@fancyapps/fancybox`, `slick-carousel`,
  `postcss-easing-gradients`, `postcss-preset-env`, `requestanimationframe`
- The unused Fork frontend theme

## 7. Checklist for a client project

1. Search custom templates for `data-toggle`, `data-dismiss`, `data-target`, `panel`, `btn-default`, `form-group`,
   `form-inline`, `page-header` and `has-error`.
2. Search custom JavaScript for the removed jQuery functions and plugins in sections 3 and 4.
3. Replace `$(el).modal(...)`, `.tab(...)` and `.tooltip(...)` with the helpers in section 3.
4. Run the locale import in section 1 after the deploy.
5. Click through every custom backend screen with the browser console open.
