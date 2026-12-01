(function (wp) {
	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var ToggleControl = wp.components.ToggleControl;
	var Button = wp.components.Button;
	var Notice = wp.components.Notice;
	var Spinner = wp.components.Spinner;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;

	function parseHashcode(id) {
		if (!id) return '';
		var parts = String(id).split('/');
		return parts.length === 2 ? parts[1] : parts[0];
	}

	registerBlockType('calcopolis/embed', {
		edit: function (props) {
			var attrs = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps({ className: 'calcopolis-embed-placeholder' });

			var formsState = useState([]);
			var forms = formsState[0];
			var setForms = formsState[1];
			var loadingState = useState(true);
			var loading = loadingState[0];
			var setLoading = loadingState[1];
			var errorState = useState('');
			var error = errorState[0];
			var setError = errorState[1];
			var varsState = useState([]);
			var variables = varsState[0];
			var setVariables = varsState[1];
			var copyState = useState(false);
			var copied = copyState[0];
			var setCopied = copyState[1];
			var jsonErrorState = useState('');
			var jsonError = jsonErrorState[0];
			var setJsonError = jsonErrorState[1];

			var cfg = window.calcopolisAdmin || {};

			useEffect(function () {
				if (!cfg.ajaxUrl || !cfg.nonce) {
					setLoading(false);
					setError('reconnect');
					return;
				}
				setLoading(true);
				fetch(cfg.ajaxUrl + '?action=calcopolis_forms&published=1&nonce=' + encodeURIComponent(cfg.nonce), {
					credentials: 'same-origin'
				})
					.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
					.then(function (res) {
						setLoading(false);
						if (!res.ok || !res.j.success) {
							var err = (res.j && res.j.data && res.j.data.error) || 'error';
							setError(err);
							setForms([]);
							return;
						}
						setError('');
						setForms(res.j.data.forms || []);
					})
					.catch(function () {
						setLoading(false);
						setError('error');
						setForms([]);
					});
			}, []);

			useEffect(function () {
				var hc = parseHashcode(attrs.id);
				if (!hc || !cfg.ajaxUrl) {
					setVariables([]);
					return;
				}
				fetch(cfg.ajaxUrl + '?action=calcopolis_variables&hashcode=' + encodeURIComponent(hc) + '&nonce=' + encodeURIComponent(cfg.nonce), {
					credentials: 'same-origin'
				})
					.then(function (r) { return r.json(); })
					.then(function (j) {
						if (!j.success || !j.data) {
							setVariables([]);
							return;
						}
						var list = (j.data.variables || []).filter(function (v) { return v.overridable; });
						setVariables(list);
					})
					.catch(function () { setVariables([]); });
			}, [attrs.id]);

			useEffect(function () {
				if (!attrs.advancedJson || !String(attrs.advancedJson).trim()) {
					setJsonError('');
					return;
				}
				try {
					var parsed = JSON.parse(attrs.advancedJson);
					if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
						setJsonError(__('Advanced mode must be a JSON object.', 'calcopolis'));
					} else {
						setJsonError('');
					}
				} catch (e) {
					setJsonError(__('Invalid JSON.', 'calcopolis'));
				}
			}, [attrs.advancedJson]);

			var options = [{ label: __('— Select a form —', 'calcopolis'), value: '' }].concat(
				forms.map(function (f) {
					var id = String(f.company_id) + '/' + f.hashcode;
					return { label: f.name + ' (' + f.hashcode + ')', value: id };
				})
			);

			var advancedActive = !!(attrs.advancedJson && String(attrs.advancedJson).trim());
			var shortcode = '[calcopolis id="' + (attrs.id || '') + '"'
				+ (attrs.anchor ? ' anchor="' + attrs.anchor + '"' : '')
				+ (attrs.position ? ' position="' + attrs.position + '"' : '')
				+ (attrs.animation === false ? ' animation="no"' : '')
				+ (attrs.lazy ? ' lazy="yes"' : '')
				+ ']';

			function onSelectForm(value) {
				var match = forms.find(function (f) {
					return String(f.company_id) + '/' + f.hashcode === value;
				});
				setAttributes({
					id: value,
					formName: match ? match.name : '',
					defaults: {}
				});
			}

			function setDefault(name, value) {
				var next = Object.assign({}, attrs.defaults || {});
				if (value === '' || value === null || typeof value === 'undefined') {
					delete next[name];
				} else {
					next[name] = value;
				}
				setAttributes({ defaults: next });
			}

			function copyShortcode() {
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(shortcode).then(function () {
						setCopied(true);
						setTimeout(function () { setCopied(false); }, 1500);
					});
				}
			}

			function openPreview() {
				var hc = parseHashcode(attrs.id);
				if (!hc || !cfg.appBase) return;
				window.open(cfg.appBase + '/preview/v1/form/' + encodeURIComponent(hc), '_blank');
			}

			var sidebar = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: (cfg.i18n && cfg.i18n.publishedList) || __('List of published forms', 'calcopolis'), initialOpen: true },
					error === 'reconnect'
						? el(Notice, { status: 'error', isDismissible: false },
							el('a', { href: 'admin.php?page=calcopolis' }, (cfg.i18n && cfg.i18n.reconnect) || __('Reconnect Calcopolis', 'calcopolis'))
						)
						: null,
					loading ? el(Spinner, null) : null,
					!loading && error !== 'reconnect'
						? el(SelectControl, {
							label: __('Form', 'calcopolis'),
							value: attrs.id || '',
							options: options,
							onChange: onSelectForm
						})
						: null
				),
				el(
					PanelBody,
					{ title: __('Embed options', 'calcopolis'), initialOpen: false },
					el('p', {
						style: { marginTop: 0, marginBottom: '8px', color: '#757575', fontSize: '12px' }
					}, __('By default the form appears where you place this block. Optionally attach it to any element on the page.', 'calcopolis')),
					el(TextControl, {
						label: __('CSS Selector (optional)', 'calcopolis'),
						placeholder: __('Empty = place inline', 'calcopolis'),
						help: __('Example: #hero or .pricing-section', 'calcopolis'),
						value: attrs.anchor || '',
						onChange: function (v) { setAttributes({ anchor: v }); }
					}),
					el(SelectControl, {
						label: __('Position', 'calcopolis'),
						help: __('Used with CSS Selector: place the form before or after that element.', 'calcopolis'),
						value: attrs.position || '',
						options: [
							{ label: __('Before', 'calcopolis'), value: 'before' },
							{ label: __('After', 'calcopolis'), value: 'after' }
						],
						onChange: function (v) { setAttributes({ position: v }); }
					}),
					el(ToggleControl, {
						label: __('Loading animation', 'calcopolis'),
						checked: attrs.animation !== false,
						onChange: function (v) { setAttributes({ animation: v }); }
					}),
					el(ToggleControl, {
						label: __('Lazy load', 'calcopolis'),
						checked: !!attrs.lazy,
						onChange: function (v) { setAttributes({ lazy: v }); }
					})
				),
				el(
					PanelBody,
					{ title: __('Variable defaults', 'calcopolis'), initialOpen: false },
					advancedActive
						? el('p', null, __('Structured fields are disabled while Advanced JSON is set.', 'calcopolis'))
						: variables.map(function (v) {
							return el(TextControl, {
								key: v.name,
								label: v.value_type === 'number'
									? sprintf(
										/* translators: %s: variable name */
										__('%s (number)', 'calcopolis'),
										v.name
									)
									: v.name,
								value: attrs.defaults && attrs.defaults[v.name] != null ? String(attrs.defaults[v.name]) : '',
								placeholder: v.default != null ? String(v.default) : '',
								onChange: function (val) {
									if (v.value_type === 'number' && val !== '') {
										var n = Number(val);
										setDefault(v.name, isNaN(n) ? val : n);
									} else {
										setDefault(v.name, val);
									}
								}
							});
						}),
					el(TextareaControl, {
						label: __('Advanced (JSON object)', 'calcopolis'),
						help: __('When set, this is the sole source of variable defaults.', 'calcopolis'),
						value: attrs.advancedJson || '',
						onChange: function (v) { setAttributes({ advancedJson: v }); }
					}),
					jsonError ? el(Notice, { status: 'error', isDismissible: false }, jsonError) : null
				),
				el(
					PanelBody,
					{ title: __('Shortcode', 'calcopolis'), initialOpen: false },
					el('code', { style: { display: 'block', marginBottom: '8px', wordBreak: 'break-all' } }, shortcode),
					el(Button, { variant: 'secondary', onClick: copyShortcode },
						copied ? ((cfg.i18n && cfg.i18n.copied) || __('Copied!', 'calcopolis')) : ((cfg.i18n && cfg.i18n.copyShortcode) || __('Copy shortcode', 'calcopolis'))
					)
				)
			);

			return el(
				'div',
				blockProps,
				sidebar,
				el('div', { className: 'calcopolis-embed-card' },
					el('strong', null, __('Calcopolis', 'calcopolis')),
					el('div', null, attrs.formName || __('No form selected', 'calcopolis')),
					attrs.id ? el('code', null, attrs.id) : null,
					attrs.id
						? el(Button, { variant: 'secondary', onClick: openPreview, style: { marginTop: '8px' } }, __('Preview', 'calcopolis'))
						: null
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
