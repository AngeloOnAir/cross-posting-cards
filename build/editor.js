(function (blocks, element, i18n, components, blockEditor, apiFetch) {
  var el  = element.createElement;
  var __  = i18n.__;
  var SSR = window.wp.serverSideRender;

  var TextControl       = components.TextControl;
  var ToggleControl     = components.ToggleControl;
  var SelectControl     = components.SelectControl;
  var ComboboxControl   = components.ComboboxControl;
  var PanelBody         = components.PanelBody;
  var Notice            = components.Notice;
  var InspectorControls = blockEditor.InspectorControls;
  var useBlockProps     = blockEditor.useBlockProps;
  var useState          = element.useState;

  var selectors   = (window.cpcBlockData && Array.isArray(window.cpcBlockData.acfSelectors))
    ? window.cpcBlockData.acfSelectors : [];
  var settingsUrl = (window.cpcBlockData && window.cpcBlockData.settingsUrl)
    ? window.cpcBlockData.settingsUrl : '';
  var globalExcerptChars = (window.cpcBlockData && Number.isFinite(window.cpcBlockData.globalExcerptChars))
    ? window.cpcBlockData.globalExcerptChars : 240;

  blocks.registerBlockType('cpc/cross-posting-card', {
    edit: function (props) {
      var a = props.attributes || {};
      var targetPostId = Number.isFinite(a.target_post_id) ? a.target_post_id : 0;
      var targetTitle  = a.target_title || '';
      var targetUrl    = a.target_url || '';
      var acfKey       = a.acf_key || '';
      // -1 (or any negative value) means: use the global setting.
      var excerptChars = Number.isFinite(a.excerpt_chars) ? a.excerpt_chars : -1;
      var showButton   = !!a.show_button;
      var buttonLabel  = a.button_label || '';

      var optionsState = useState([]);
      var searchOptions = optionsState[0];
      var setSearchOptions = optionsState[1];

      var pickerOptions = searchOptions.slice();
      if (targetPostId > 0 && !pickerOptions.some(function (o) { return o.value === String(targetPostId); })) {
        pickerOptions.unshift({
          value: String(targetPostId),
          label: targetTitle || ('#' + targetPostId)
        });
      }

      function searchPosts(input) {
        var query = (input || '').trim();
        if (query.length < 2 || !apiFetch) {
          return;
        }
        apiFetch({
          path: '/wp/v2/search?search=' + encodeURIComponent(query) + '&type=post&per_page=20'
        }).then(function (results) {
          if (!Array.isArray(results)) {
            return;
          }
          setSearchOptions(results.map(function (item) {
            return {
              value: String(item.id),
              label: item.title + (item.subtype ? ' (' + item.subtype + ')' : '')
            };
          }));
        }).catch(function () {
          setSearchOptions([]);
        });
      }

      var selectOptions = [{ label: __('— Select ACF field —', 'cross-posting-cards'), value: '' }]
        .concat(selectors.map(function (k) { return { label: k, value: k }; }));

      var ssrAttrs = {
        target_post_id: targetPostId,
        target_title: targetTitle,
        target_url: targetUrl,
        acf_key: acfKey,
        excerpt_chars: excerptChars,
        show_button: showButton,
        button_label: buttonLabel
      };

      // Editor wrapper: standard block props (align/spacing/className).
      // The server render skips its own wrapper in the editor to avoid nesting.
      var blockProps = useBlockProps();

      return el(
        'div',
        blockProps,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: __('Target content', 'cross-posting-cards'), initialOpen: true },

            ComboboxControl && el(ComboboxControl, {
              label: __('Target post or page', 'cross-posting-cards'),
              help: __('Type at least 2 characters and choose a published post or page. This takes precedence over ACF fields.', 'cross-posting-cards'),
              placeholder: __('Search published content…', 'cross-posting-cards'),
              value: targetPostId > 0 ? String(targetPostId) : null,
              options: pickerOptions,
              onFilterValueChange: searchPosts,
              onChange: function (val) {
                var id = parseInt(val || '0', 10);
                if (isNaN(id) || id <= 0) {
                  props.setAttributes({ target_post_id: 0, target_title: '' });
                  return;
                }
                var found = pickerOptions.filter(function (o) { return o.value === String(id); })[0];
                props.setAttributes({
                  target_post_id: id,
                  target_title: found ? found.label : ''
                });
              }
            }),

            el(TextControl, {
              type: 'url',
              label: __('Target URL (optional)', 'cross-posting-cards'),
              help: __('Used only if no post is selected above. Must point to a local published post or page.', 'cross-posting-cards'),
              value: targetUrl,
              onChange: function (val) { props.setAttributes({ target_url: val || '' }); }
            }),

            el(SelectControl, {
              label: __('ACF relationship field on this content (optional)', 'cross-posting-cards'),
              help: __('Advanced/legacy: an ACF post object or relationship field on the current content. Used only if no target is selected above.', 'cross-posting-cards'),
              value: acfKey,
              options: selectOptions,
              onChange: function (val) { props.setAttributes({ acf_key: val || '' }); }
            }),

            selectors.length === 0 && el(
              Notice,
              { status: 'info', isDismissible: false },
              settingsUrl
                ? el('span', null,
                    __('No ACF excerpt fields configured. The card will use the target content; you can add excerpt fields in Settings → Cross-posting Cards.', 'cross-posting-cards'),
                    ' ',
                    el('a', { href: settingsUrl, target: '_blank', rel: 'noopener' }, __('Open settings', 'cross-posting-cards'))
                  )
                : __('No ACF excerpt fields configured. The card will use the target content; you can add excerpt fields in Settings → Cross-posting Cards.', 'cross-posting-cards')
            )
          ),
          el(
            PanelBody,
            { title: __('Card options', 'cross-posting-cards'), initialOpen: true },

            el(TextControl, {
              type: 'number',
              label: __('Excerpt length (characters)', 'cross-posting-cards'),
              help: __('Empty = global setting (%d characters). 0 = no trimming.', 'cross-posting-cards')
                .replace('%d', String(globalExcerptChars)),
              placeholder: String(globalExcerptChars),
              value: excerptChars >= 0 ? String(excerptChars) : '',
              min: 0,
              onChange: function (val) {
                if (val === '' || val === null || typeof val === 'undefined') {
                  props.setAttributes({ excerpt_chars: -1 });
                  return;
                }
                var n = parseInt(val, 10);
                if (isNaN(n) || n < 0) {
                  props.setAttributes({ excerpt_chars: -1 });
                  return;
                }
                props.setAttributes({ excerpt_chars: n });
              }
            }),

            el(ToggleControl, {
              label: __('Show button', 'cross-posting-cards'),
              checked: showButton,
              onChange: function (val) { props.setAttributes({ show_button: !!val }); }
            }),

            el(TextControl, {
              label: __('Button label', 'cross-posting-cards'),
              help: __('Leave empty to use the default label.', 'cross-posting-cards'),
              placeholder: __('Learn more', 'cross-posting-cards'),
              value: buttonLabel,
              onChange: function (val) { props.setAttributes({ button_label: val || '' }); }
            })
          )
        ),
        el(SSR, { block: 'cpc/cross-posting-card', attributes: ssrAttrs })
      );
    },
    save: function () { return null; }
  });
})(window.wp.blocks, window.wp.element, window.wp.i18n, window.wp.components, window.wp.blockEditor, window.wp.apiFetch);
