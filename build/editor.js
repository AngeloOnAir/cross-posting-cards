(function (blocks, element, i18n, components, blockEditor) {
  var el  = element.createElement;
  var __  = i18n.__;
  var SSR = window.wp.serverSideRender;

  var TextControl       = components.TextControl;
  var ToggleControl     = components.ToggleControl;
  var SelectControl     = components.SelectControl;
  var PanelBody         = components.PanelBody;
  var Notice            = components.Notice;
  var InspectorControls = blockEditor.InspectorControls;
  var useBlockProps     = blockEditor.useBlockProps;

  var selectors   = (window.cpcBlockData && Array.isArray(window.cpcBlockData.acfSelectors))
    ? window.cpcBlockData.acfSelectors : [];
  var settingsUrl = (window.cpcBlockData && window.cpcBlockData.settingsUrl)
    ? window.cpcBlockData.settingsUrl : '';

  blocks.registerBlockType('cpc/cross-posting-card', {
    edit: function (props) {
      var a = props.attributes || {};
      var acfKey       = a.acf_key || '';
      var excerptChars = Number.isFinite(a.excerpt_chars) ? a.excerpt_chars : 240;
      var showButton   = !!a.show_button;
      var buttonLabel  = a.button_label || __('Learn more', 'cross-posting-cards');

      var selectOptions = [{ label: __('— Select ACF field —', 'cross-posting-cards'), value: '' }]
        .concat(selectors.map(function (k) { return { label: k, value: k }; }));

      var ssrAttrs = {
        acf_key: acfKey,
        excerpt_chars: parseInt(excerptChars, 10) || 0,
        show_button: !!showButton,
        button_label: buttonLabel
      };

      // Wrapper editor → fa sì che il blockGap/margini standard si applichino
      var blockProps = useBlockProps();

      return el(
        'div',
        blockProps,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: __('Cross-posting Card', 'cross-posting-cards'), initialOpen: true },

            selectors.length === 0 && el(
              Notice,
              { status: 'warning', isDismissible: false },
              settingsUrl
                ? el('span', null,
                    __('No ACF selectors found. Add them in Settings → Cross-posting Cards.', 'cross-posting-cards'),
                    ' ',
                    el('a', { href: settingsUrl, target: '_blank', rel: 'noopener' }, __('Open settings', 'cross-posting-cards'))
                  )
                : __('No ACF selectors found. Add them in Settings → Cross-posting Cards.', 'cross-posting-cards')
            ),

            el(SelectControl, {
              label: __('Preferred ACF field (target)', 'cross-posting-cards'),
              value: acfKey,
              options: selectOptions,
              onChange: function (val) { props.setAttributes({ acf_key: val || '' }); }
            }),

            el(TextControl, {
              type: 'number',
              label: __('Excerpt length (characters)', 'cross-posting-cards'),
              help: __('0 = no trimming', 'cross-posting-cards'),
              value: String(excerptChars),
              min: 0,
              onChange: function (val) {
                var n = parseInt(val || '0', 10);
                if (isNaN(n) || n < 0) n = 0;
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
})(window.wp.blocks, window.wp.element, window.wp.i18n, window.wp.components, window.wp.blockEditor);
