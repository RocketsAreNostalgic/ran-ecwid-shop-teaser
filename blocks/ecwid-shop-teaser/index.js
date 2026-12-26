/**
 * Editor side of the Shop Teaser block: its settings, and a live preview of the shop's products.
 *
 * It registers the block and saves no HTML, because PHP renders the page. Products and
 * categories come from this plugin's own REST routes, so the Ecwid token never reaches
 * the browser. The settings use some WordPress components that are still marked as
 * experimental, so check them against each new WordPress version.
 */

import apiFetch from '@wordpress/api-fetch';
import {
	ColorPalette,
	InspectorControls,
	LineHeightControl,
	useBlockProps,
	useSettings,
	__experimentalFontAppearanceControl as FontAppearanceControl,
	__experimentalUnitControl as BlockEditorUnitControl,
} from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import {
	Button,
	ColorIndicator,
	ComboboxControl,
	Dropdown,
	FontSizePicker,
	PanelBody,
	RangeControl,
	Spinner,
	TextControl,
	ToggleControl,
	__experimentalBoxControl as BoxControl,
	__experimentalParseQuantityAndUnitFromRawValue as parseQuantityAndUnitFromRawValue,
	__experimentalToggleGroupControl as ToggleGroupControl,
	__experimentalToggleGroupControlOption as ToggleGroupControlOption,
	__experimentalToolsPanel as ToolsPanel,
	__experimentalToolsPanelItem as ToolsPanelItem,
	__experimentalUnitControl as ComponentsUnitControl,
} from '@wordpress/components';
import {
	createElement as el,
	Fragment,
	useEffect,
	useMemo,
	useState,
} from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import './editor.css';
import './style.css';

const UnitControl = BlockEditorUnitControl || ComponentsUnitControl;

const IMAGE_ASPECT_RATIO_OPTIONS = [
	{ label: __('Landscape 3:2', 'ran-shop-teaser-for-ecwid'), value: '3 / 2' },
	{ label: __('Square 1:1', 'ran-shop-teaser-for-ecwid'), value: '1 / 1' },
	{ label: __('Portrait 4:5', 'ran-shop-teaser-for-ecwid'), value: '4 / 5' },
];
const IMAGE_FIT_OPTIONS = [
	{ label: __('Crop to fill', 'ran-shop-teaser-for-ecwid'), value: 'cover' },
	{ label: __('Fit inside', 'ran-shop-teaser-for-ecwid'), value: 'contain' },
];
const IMAGE_SHAPE_OPTIONS = [
	{
		label: __('Square corners', 'ran-shop-teaser-for-ecwid'),
		value: 'square',
	},
	{ label: __('Soft corners', 'ran-shop-teaser-for-ecwid'), value: 'soft' },
	{ label: __('Round', 'ran-shop-teaser-for-ecwid'), value: 'round' },
];
const TEXT_ALIGN_OPTIONS = [
	{ label: __('Align left', 'ran-shop-teaser-for-ecwid'), value: 'left' },
	{ label: __('Align center', 'ran-shop-teaser-for-ecwid'), value: 'center' },
	{ label: __('Align right', 'ran-shop-teaser-for-ecwid'), value: 'right' },
];
const TITLE_SIZE_OPTIONS = [
	{
		label: __('Small', 'ran-shop-teaser-for-ecwid'),
		shortLabel: 'S',
		value: 'small',
	},
	{
		label: __('Medium', 'ran-shop-teaser-for-ecwid'),
		shortLabel: 'M',
		value: 'medium',
	},
	{
		label: __('Large', 'ran-shop-teaser-for-ecwid'),
		shortLabel: 'L',
		value: 'large',
	},
	{
		label: __('Extra Large', 'ran-shop-teaser-for-ecwid'),
		shortLabel: 'XL',
		value: 'x-large',
	},
];
const TITLE_TRANSFORM_OPTIONS = [
	{
		label: __('Uppercase', 'ran-shop-teaser-for-ecwid'),
		shortLabel: 'AA',
		value: 'uppercase',
	},
	{
		label: __('Normal case', 'ran-shop-teaser-for-ecwid'),
		shortLabel: 'Aa',
		value: 'none',
	},
	{
		label: __('Lowercase', 'ran-shop-teaser-for-ecwid'),
		shortLabel: 'aa',
		value: 'lowercase',
	},
	{
		label: __('Capitalize', 'ran-shop-teaser-for-ecwid'),
		shortLabel: 'Ab',
		value: 'capitalize',
	},
];
const PRICE_SIZE_OPTIONS = [
	{
		label: __('Small', 'ran-shop-teaser-for-ecwid'),
		shortLabel: 'S',
		value: 'small',
	},
	{
		label: __('Medium', 'ran-shop-teaser-for-ecwid'),
		shortLabel: 'M',
		value: 'medium',
	},
	{
		label: __('Large', 'ran-shop-teaser-for-ecwid'),
		shortLabel: 'L',
		value: 'large',
	},
	{
		label: __('Extra Large', 'ran-shop-teaser-for-ecwid'),
		shortLabel: 'XL',
		value: 'x-large',
	},
];

const IMAGE_SHAPE_VALUES = {
	square: '0',
	soft: '0.5rem',
	round: '999rem',
};
const TITLE_SIZE_VALUES = {
	small: '0.875rem',
	medium: '1.25rem',
	large: '1.5rem',
	'x-large': '2rem',
};
const PRICE_SIZE_VALUES = {
	small: '0.875rem',
	medium: '1rem',
	large: '1.125rem',
	'x-large': '1.25rem',
};
const LINE_HEIGHT_TOKEN_VALUES = {
	low: '1.1',
	small: '1.1',
	normal: '1.4',
	medium: '1.4',
	high: '1.7',
	large: '1.7',
};
const FONT_STYLE_OPTIONS = [{ value: 'normal' }, { value: 'italic' }];
const FONT_WEIGHT_OPTIONS = [
	{ value: '100' },
	{ value: '200' },
	{ value: '300' },
	{ value: '400' },
	{ value: '500' },
	{ value: '600' },
	{ value: '700' },
	{ value: '800' },
	{ value: '900' },
];
const TITLE_FONT_SIZE_PRESETS = TITLE_SIZE_OPTIONS.map(function (option) {
	return {
		name: option.label,
		slug: option.value,
		size: TITLE_SIZE_VALUES[option.value],
	};
});
const PRICE_FONT_SIZE_PRESETS = PRICE_SIZE_OPTIONS.map(function (option) {
	return {
		name: option.label,
		slug: option.value,
		size: PRICE_SIZE_VALUES[option.value],
	};
});
const DEFAULT_TITLE_FONT_SIZE_PRESET = 'medium';
const DEFAULT_PRICE_FONT_SIZE_PRESET = 'small';
const EMPTY_BOX_VALUES = {};
const DEFAULT_WRAPPER_SPACING_VALUE = '0px';
const DEFAULT_WRAPPER_SPACING_VALUES = {
	top: DEFAULT_WRAPPER_SPACING_VALUE,
	right: DEFAULT_WRAPPER_SPACING_VALUE,
	bottom: DEFAULT_WRAPPER_SPACING_VALUE,
	left: DEFAULT_WRAPPER_SPACING_VALUE,
};
const CARD_WIDTH_UNITS = [
	{ value: 'rem', label: 'rem', default: 18 },
	{ value: 'px', label: 'px', default: 240 },
	{ value: 'em', label: 'em', default: 16 },
	{ value: '%', label: '%', default: 100 },
	{ value: 'vw', label: 'vw', default: 25 },
];
const CARD_SPACING_UNITS = [
	{ value: 'rem', label: 'rem', default: 1.5 },
	{ value: 'px', label: 'px', default: 24 },
	{ value: 'em', label: 'em', default: 1.5 },
];
const WRAPPER_SPACING_UNITS = [
	{ value: 'px', label: 'px', default: 0 },
	{ value: 'rem', label: 'rem', default: 0 },
	{ value: 'em', label: 'em', default: 0 },
	{ value: '%', label: '%', default: 0 },
];
const PRODUCT_GRID_ICON = el(
	'svg',
	{
		'aria-hidden': 'true',
		focusable: 'false',
		viewBox: '0 0 24 24',
		xmlns: 'http://www.w3.org/2000/svg',
	},
	el('path', {
		d: 'M5.5 4h13l1.5 4.5H4L5.5 4Z',
		fill: 'currentColor',
	}),
	el('path', {
		d: 'M5 10h4v4H5v-4Zm5 0h4v4h-4v-4Zm5 0h4v4h-4v-4ZM5 15h4v5H5v-5Zm5 0h4v5h-4v-5Zm5 0h4v5h-4v-5Z',
		fill: 'currentColor',
	})
);
const TOOLS_PANEL_DROPDOWN_MENU_PROPS = {
	popoverProps: {
		placement: 'left-start',
		offset: 259,
	},
};
const DEFAULT_PRESENTATION_ATTRIBUTES = {
	gridGap: 1.5,
	imageAspectRatio: '3 / 2',
	imageFit: 'cover',
	imageShape: 'square',
	imageWidth: 18,
	imageWidthValue: '18rem',
	textAlign: 'center',
	textColor: '',
	titleColor: '',
	descriptionColor: '',
	titleSize: 'medium',
	titleCustomSize: 0,
	titleFontStyle: '',
	titleFontWeight: '',
	titleLineHeight: '',
	titleTransform: 'uppercase',
	priceSize: 'small',
	priceCustomSize: 0,
	priceFontStyle: '',
	priceFontWeight: '',
	priceLineHeight: '',
	priceColor: '',
};

/**
 * Make one placeholder for each card in the loading preview.
 *
 * @param {number|string} limit Maximum products chosen for the block.
 * @return {Array<undefined>} From 1 to 24 empty items, or 3 when the limit is not a number.
 */
function getPreviewItems(limit) {
	const parsed = parseInt(limit, 10);
	const count = Number.isNaN(parsed) ? 3 : Math.min(Math.max(parsed, 1), 24);

	return Array.from({ length: count });
}

/**
 * Keep a saved setting only if the control still offers it.
 *
 * @param {*}                      value    Saved setting.
 * @param {Array<{value: string}>} options  Choices to check against.
 * @param {string}                 fallback Value to use otherwise.
 * @return {string} Allowed value.
 */
function getOptionValue(value, options, fallback) {
	return options.some(function (option) {
		return option.value === value;
	})
		? value
		: fallback;
}

/**
 * Fill our small set of size names with the theme's own sizes, where it has them.
 *
 * Other sizes from the theme are left out, so the choices stay the same in every theme.
 *
 * @param {Array<Object>|undefined}                           fontSizes       Font sizes from the theme.
 * @param {Array<{name: string, slug: string, size: string}>} fallbackPresets Sizes to offer when the theme has no match.
 * @return {Array<{name: string, slug: string, size: string|number}>} One size for each fallback.
 */
function getEditorFontSizePresets(fontSizes, fallbackPresets) {
	const presets = [];
	const themePresetBySlug = {};

	if (Array.isArray(fontSizes)) {
		fontSizes.forEach(function (fontSize) {
			if (!fontSize || !fontSize.slug || !fontSize.size) {
				return;
			}

			const slug = String(fontSize.slug);
			themePresetBySlug[slug] = {
				name: fontSize.name || slug,
				slug,
				size: fontSize.size,
			};
		});
	}

	fallbackPresets.forEach(function (fontSize) {
		const themePreset = themePresetBySlug[fontSize.slug];

		presets.push(
			themePreset
				? {
						name: fontSize.name,
						slug: fontSize.slug,
						size: themePreset.size,
					}
				: fontSize
		);
	});

	return presets;
}

/**
 * Turn font sizes into the choices that getOptionValue() checks against.
 *
 * @param {Array<{name: string, slug: string}>} presets Font sizes.
 * @return {Array<{label: string, value: string}>} Choices, with the slug as the value.
 */
function getFontSizeOptions(presets) {
	return presets.map(function (preset) {
		return {
			label: preset.name || preset.slug,
			value: preset.slug,
		};
	});
}

/**
 * Index font sizes by slug.
 *
 * @param {Array<{slug: string, size: string|number}>} presets Font sizes.
 * @return {Object<string, string|number>} CSS sizes by slug.
 */
function getFontSizeValues(presets) {
	return presets.reduce(function (values, preset) {
		values[preset.slug] = preset.size;
		return values;
	}, {});
}

/**
 * Refer to a theme setting, so the block follows the theme if it changes.
 *
 * @param {string} type Kind of setting, such as color.
 * @param {string} slug Slug of the setting.
 * @return {string} CSS variable.
 */
function getPresetCssVariable(type, slug) {
	return 'var(--wp--preset--' + type + '--' + slug + ')';
}

/**
 * Refer to one of the theme's font sizes, with a size to use if the theme doesn't have it.
 *
 * @param {string} slug         Font size slug.
 * @param {string} fallbackSize CSS size to use otherwise.
 * @return {string} CSS value.
 */
function getFontSizePresetCssValue(slug, fallbackSize) {
	return 'var(--wp--preset--font-size--' + slug + ', ' + fallbackSize + ')';
}

/**
 * Find which theme color a saved color refers to.
 *
 * @param {*} value Saved color.
 * @return {string} Slug, or an empty string when it is not a theme color.
 */
function getColorPresetSlug(value) {
	if (typeof value !== 'string') {
		return '';
	}

	const match = value
		.trim()
		.match(/^var\(--wp--preset--color--([a-z0-9-]+)\)$/i);

	return match ? match[1] : '';
}

/**
 * Turn a saved color into one the color picker can show, because it can't show a CSS variable.
 *
 * @param {string}                                         value   Saved color.
 * @param {Array<{slug: string, color: string}>|undefined} palette Theme colors.
 * @return {string} Color to show, or an empty string when none is set.
 */
function getColorControlValue(value, palette) {
	const slug = getColorPresetSlug(value);

	if (slug && Array.isArray(palette)) {
		const preset = palette.find(function (color) {
			return color && color.slug === slug;
		});

		if (preset && preset.color) {
			return preset.color;
		}
	}

	return value || '';
}

/**
 * Turn a picked color into the value to save.
 *
 * A theme color is saved as a reference, so the block follows the theme if it changes.
 *
 * @param {string|undefined}                               value   Picked color.
 * @param {Array<{slug: string, color: string}>|undefined} palette Theme colors.
 * @return {string} Value to save, or an empty string when the color was cleared.
 */
function getSerializableColorValue(value, palette) {
	if (!value) {
		return '';
	}

	if (Array.isArray(palette)) {
		const preset = palette.find(function (color) {
			return (
				color &&
				color.slug &&
				typeof color.color === 'string' &&
				color.color.toLowerCase() === String(value).toLowerCase()
			);
		});

		if (preset) {
			return getPresetCssVariable('color', preset.slug);
		}
	}

	return value;
}

/**
 * Keep a number within limits.
 *
 * @param {*}      value    Saved number.
 * @param {number} fallback Value to use when it is not a number.
 * @param {number} min      Lowest value allowed.
 * @param {number} max      Highest value allowed.
 * @return {number} Number within the limits, or the fallback.
 */
function getClampedNumber(value, fallback, min, max) {
	const parsed = parseFloat(value);

	if (Number.isNaN(parsed)) {
		return fallback;
	}

	return Math.min(Math.max(parsed, min), max);
}

/**
 * Turn a saved line height into one the preview can use.
 *
 * @param {string|number|undefined} value    Saved line height, which may be a preset.
 * @param {number}                  fallback Value to use when none is usable.
 * @return {string|number} CSS line height.
 */
function getLineHeightValue(value, fallback) {
	if (!value) {
		return fallback;
	}

	const normalized = getLineHeightToken(value);
	const tokenValue = LINE_HEIGHT_TOKEN_VALUES[normalized];

	if (tokenValue) {
		return tokenValue;
	}

	return getClampedNumber(normalized, fallback, 0.8, 3);
}

/**
 * Turn a line height from the control into the plain number that is saved.
 *
 * @param {string|number|Object|undefined} value New line height, which may be a preset.
 * @return {string} Number from 0.8 to 3, or an empty string when none is usable.
 */
function getLineHeightAttributeValue(value) {
	if (value && typeof value === 'object') {
		return getLineHeightAttributeValue(value.value || value.slug || '');
	}

	if (!value) {
		return '';
	}

	const normalized = getLineHeightToken(value);
	const tokenValue = LINE_HEIGHT_TOKEN_VALUES[normalized];

	if (tokenValue) {
		return tokenValue;
	}

	const parsed = parseFloat(normalized);

	if (Number.isNaN(parsed)) {
		return '';
	}

	return String(Math.min(Math.max(parsed, 0.8), 3));
}

/**
 * Reduce a reference to a line height preset to its slug.
 *
 * @param {string|number|Object} value Line height.
 * @return {string} Slug, or the value in lowercase when it is not a preset.
 */
function getLineHeightToken(value) {
	const normalized = String(value).trim().toLowerCase();
	const presetMatch =
		normalized.match(/^var:preset\|line-height\|([a-z0-9-]+)$/i) ||
		normalized.match(/^var\(--wp--preset--line-height--([a-z0-9-]+)\)$/i);

	return presetMatch ? presetMatch[1] : normalized;
}

/**
 * Turn a custom font size into CSS.
 *
 * @param {string|number|undefined} value Custom size in pixels, or 0 for none.
 * @param {number}                  max   Largest size allowed. The smallest is 8.
 * @return {string} CSS size, or an empty string when there is no custom size.
 */
function getCustomPixelSize(value, max) {
	const parsed = parseFloat(value);

	if (Number.isNaN(parsed) || parsed <= 0) {
		return '';
	}

	return Math.min(Math.max(parsed, 8), max) + 'px';
}

/**
 * Turn a saved spacing preset into the CSS variable it stands for.
 *
 * @param {*} value Saved spacing.
 * @return {string} CSS variable, or the value itself when it is not a preset. Empty when it is not text.
 */
function getSpacingPresetValue(value) {
	if (typeof value !== 'string') {
		return '';
	}

	const trimmed = value.trim();
	const presetMatch = trimmed.match(/^var:preset\|spacing\|([a-z0-9-]+)$/i);

	if (presetMatch) {
		return 'var(--wp--preset--spacing--' + presetMatch[1] + ')';
	}

	return trimmed;
}

/**
 * Read WordPress's own block spacing setting, which is missing until someone changes it.
 *
 * @param {Object} attributes Block attributes.
 * @return {string|Object|undefined} One length, or an object with top and left.
 */
function getBlockGapAttributeValue(attributes) {
	const blockGap =
		attributes.style &&
		attributes.style.spacing &&
		attributes.style.spacing.blockGap;

	return blockGap;
}

/**
 * Turn the block spacing setting into a CSS gap.
 *
 * @param {Object} attributes Block attributes.
 * @return {string} CSS gap, or an empty string when none is set.
 */
function getBlockGapValue(attributes) {
	const blockGap = getBlockGapAttributeValue(attributes);

	if (blockGap && typeof blockGap === 'object') {
		const rowGap = getSpacingPresetValue(blockGap.top);
		const columnGap = getSpacingPresetValue(blockGap.left);

		return [rowGap, columnGap].filter(Boolean).join(' ');
	}

	return getSpacingPresetValue(blockGap);
}

/**
 * Get the smallest width a card may have before the row wraps.
 *
 * @param {Object} attributes Block attributes.
 * @return {string} CSS length.
 */
function getCardWidthValue(attributes) {
	if (
		typeof attributes.imageWidthValue === 'string' &&
		attributes.imageWidthValue.trim()
	) {
		return attributes.imageWidthValue.trim();
	}

	return DEFAULT_PRESENTATION_ATTRIBUTES.imageWidthValue;
}

/**
 * Get the space between cards, from the block spacing setting or the older gridGap attribute.
 *
 * @param {Object} attributes Block attributes.
 * @return {string} CSS gap.
 */
function getCardGapValue(attributes) {
	const blockGap = getBlockGapValue(attributes);

	if (blockGap) {
		return blockGap;
	}

	return (
		getClampedNumber(
			attributes.gridGap,
			DEFAULT_PRESENTATION_ATTRIBUTES.gridGap,
			0,
			4
		) + 'rem'
	);
}

/**
 * Keep a value only if a single length field can show it. Presets and pairs can't be shown.
 *
 * @param {string}                 value    CSS value.
 * @param {string}                 fallback Length to show otherwise.
 * @param {Array<{value: string}>} units    Units the field offers.
 * @return {string} Length for the field.
 */
function getLengthControlValue(value, fallback, units) {
	if (typeof value !== 'string') {
		return fallback;
	}

	const trimmed = value.trim();
	const unitPattern = units
		.map(function (unit) {
			return unit.value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
		})
		.join('|');
	const lengthPattern = new RegExp(
		'^-?\\d*\\.?\\d+(?:' + unitPattern + ')$',
		'i'
	);

	return lengthPattern.test(trimmed) ? trimmed : fallback;
}

/**
 * Read one of WordPress's spacing settings, such as padding.
 *
 * @param {Object} attributes Block attributes.
 * @param {string} key        Setting to read, either padding or margin.
 * @return {Object<string, string>|undefined} Value for each side, when set.
 */
function getSpacingSideValue(attributes, key) {
	return (
		attributes.style &&
		attributes.style.spacing &&
		attributes.style.spacing[key]
	);
}

/**
 * Copy the block's style with one spacing setting changed, or removed when the value is empty.
 *
 * @param {Object}                  attributes Block attributes.
 * @param {string}                  key        Setting to change, such as padding or blockGap.
 * @param {string|Object|undefined} value      New value.
 * @return {Object} Style attribute to save.
 */
function getStyleWithSpacingValue(attributes, key, value) {
	const currentStyle =
		attributes.style && typeof attributes.style === 'object'
			? attributes.style
			: {};
	const currentSpacing =
		currentStyle.spacing && typeof currentStyle.spacing === 'object'
			? currentStyle.spacing
			: {};
	const nextSpacing = { ...currentSpacing };

	if (
		value === undefined ||
		value === null ||
		value === '' ||
		(typeof value === 'object' && !Object.keys(value).length)
	) {
		delete nextSpacing[key];
	} else {
		nextSpacing[key] = value;
	}

	return {
		...currentStyle,
		spacing: nextSpacing,
	};
}

/**
 * Copy the block's style without some of its spacing settings.
 *
 * @param {Object}        attributes Block attributes.
 * @param {Array<string>} keys       Settings to remove.
 * @return {Object} Style attribute to save.
 */
function getStyleWithoutSpacingValues(attributes, keys) {
	const currentStyle =
		attributes.style && typeof attributes.style === 'object'
			? attributes.style
			: {};
	const currentSpacing =
		currentStyle.spacing && typeof currentStyle.spacing === 'object'
			? currentStyle.spacing
			: {};
	const nextSpacing = { ...currentSpacing };

	keys.forEach(function (key) {
		delete nextSpacing[key];
	});

	if (Object.keys(nextSpacing).length) {
		return {
			...currentStyle,
			spacing: nextSpacing,
		};
	}

	const nextStyle = { ...currentStyle };
	delete nextStyle.spacing;

	return nextStyle;
}

/**
 * Add padding or margin to the preview's inline style, one side at a time.
 *
 * @param {Object<string, string|number>} styles     Styles to add to. This object is changed.
 * @param {Object}                        attributes Block attributes.
 * @param {string}                        key        Setting to read, either padding or margin.
 * @param {string}                        property   Start of the CSS property name.
 * @return {Object<string, string|number>} The same styles.
 */
function addBoxSpacingStyles(styles, attributes, key, property) {
	const value = getSpacingSideValue(attributes, key);

	if (!value || typeof value !== 'object') {
		return styles;
	}

	const sideProperties = {
		top: property + 'Top',
		right: property + 'Right',
		bottom: property + 'Bottom',
		left: property + 'Left',
	};

	Object.keys(sideProperties).forEach(function (side) {
		const spacingValue = getSpacingPresetValue(value[side]);

		if (spacingValue) {
			styles[sideProperties[side]] = spacingValue;
		}
	});

	return styles;
}

/**
 * Split a length into its number and unit, so a slider can change the number alone.
 *
 * @param {string} value         CSS length.
 * @param {string} fallbackUnit  Unit to use when it has none.
 * @param {number} fallbackValue Number to use when it has none.
 * @return {{quantity: number, unit: string}} Number and unit.
 */
function getParsedCssLength(value, fallbackUnit, fallbackValue) {
	if (parseQuantityAndUnitFromRawValue) {
		const parsed = parseQuantityAndUnitFromRawValue(value);
		const quantity = parseFloat(parsed[0]);

		return {
			quantity: Number.isNaN(quantity) ? fallbackValue : quantity,
			unit: parsed[1] || fallbackUnit,
		};
	}

	const match = String(value || '').match(/^(-?\d*\.?\d+)([a-z%]*)$/i);

	return {
		quantity: match ? parseFloat(match[1]) : fallbackValue,
		unit: match && match[2] ? match[2] : fallbackUnit,
	};
}

/**
 * Choose slider limits that make sense for the unit of a card's width.
 *
 * @param {string} unit CSS unit.
 * @return {{max: number, step: number}} Slider settings.
 */
function getCardWidthRangeConfig(unit) {
	if ('%' === unit || 'vw' === unit) {
		return { max: 100, step: 1 };
	}

	if ('rem' === unit || 'em' === unit) {
		return { max: 40, step: 0.1 };
	}

	return { max: 800, step: 1 };
}

/**
 * Choose slider limits that make sense for the unit of the space between cards.
 *
 * @param {string} unit CSS unit.
 * @return {{max: number, step: number}} Slider settings.
 */
function getCardSpacingRangeConfig(unit) {
	if ('rem' === unit || 'em' === unit) {
		return { max: 8, step: 0.1 };
	}

	return { max: 128, step: 1 };
}

/**
 * Line photos up with the text below them.
 *
 * @param {string} textAlign Text alignment.
 * @return {string} CSS margin.
 */
function getImageMarginInline(textAlign) {
	if (textAlign === 'left') {
		return '0 auto';
	}

	if (textAlign === 'right') {
		return 'auto 0';
	}

	return 'auto';
}

/**
 * Get a photo shape's name in a form that fits a narrow button.
 *
 * @param {string} value Photo shape.
 * @return {string} Translated label.
 */
function getImageShapeShortLabel(value) {
	if (value === 'square') {
		return __('Square', 'ran-shop-teaser-for-ecwid');
	}

	if (value === 'soft') {
		return __('Soft', 'ran-shop-teaser-for-ecwid');
	}

	return __('Round', 'ran-shop-teaser-for-ecwid');
}

/**
 * Build the inline style that makes the preview look like the page.
 *
 * The page gets its style from EcwidProductGrid::get_presentation_style() in PHP,
 * so change both together.
 *
 * @param {Object}        attributes                 Block attributes.
 * @param {Object}        editorSettings             Theme settings read by the editor.
 * @param {Array<Object>} [editorSettings.fontSizes] Theme's font sizes.
 * @return {Object<string, string|number>} CSS variables and spacing.
 */
function getPresentationStyle(attributes, editorSettings = {}) {
	const titleFontSizePresets = getEditorFontSizePresets(
		editorSettings.fontSizes,
		TITLE_FONT_SIZE_PRESETS
	);
	const priceFontSizePresets = getEditorFontSizePresets(
		editorSettings.fontSizes,
		PRICE_FONT_SIZE_PRESETS
	);
	const titleSizeOptions = getFontSizeOptions(titleFontSizePresets);
	const priceSizeOptions = getFontSizeOptions(priceFontSizePresets);
	const titleSizeValues = getFontSizeValues(titleFontSizePresets);
	const priceSizeValues = getFontSizeValues(priceFontSizePresets);
	const textAlign = getOptionValue(
		attributes.textAlign,
		TEXT_ALIGN_OPTIONS,
		'center'
	);
	const imageShape = getOptionValue(
		attributes.imageShape,
		IMAGE_SHAPE_OPTIONS,
		'square'
	);
	const titleSize = getOptionValue(
		attributes.titleSize,
		titleSizeOptions,
		DEFAULT_TITLE_FONT_SIZE_PRESET
	);
	const priceSize = getOptionValue(
		attributes.priceSize,
		priceSizeOptions,
		DEFAULT_PRICE_FONT_SIZE_PRESET
	);
	const imageMarginInline = getImageMarginInline(textAlign);
	const legacyTextColor = attributes.textColor || '';
	const titleColor =
		attributes.titleColor || attributes.descriptionColor || legacyTextColor;
	const priceColor = attributes.priceColor || legacyTextColor;
	const blockGap = getBlockGapValue(attributes);

	const styles = {
		'--ran-ecwid-shop-teaser--image-aspect-ratio': getOptionValue(
			attributes.imageAspectRatio,
			IMAGE_ASPECT_RATIO_OPTIONS,
			'3 / 2'
		),
		'--ran-ecwid-shop-teaser--image-object-fit': getOptionValue(
			attributes.imageFit,
			IMAGE_FIT_OPTIONS,
			'cover'
		),
		'--ran-ecwid-shop-teaser--image-border-radius':
			IMAGE_SHAPE_VALUES[imageShape],
		'--ran-ecwid-shop-teaser--card-inline-size':
			getCardWidthValue(attributes),
		'--ran-ecwid-shop-teaser--image-margin-inline': imageMarginInline,
		'--ran-ecwid-shop-teaser--text-align': textAlign,
		'--ran-ecwid-shop-teaser--title-font-size':
			getCustomPixelSize(attributes.titleCustomSize, 96) ||
			titleSizeValues[titleSize] ||
			getFontSizePresetCssValue(titleSize, '1.25rem'),
		'--ran-ecwid-shop-teaser--title-font-style': getOptionValue(
			attributes.titleFontStyle,
			FONT_STYLE_OPTIONS,
			'normal'
		),
		'--ran-ecwid-shop-teaser--title-font-weight': getOptionValue(
			attributes.titleFontWeight,
			FONT_WEIGHT_OPTIONS,
			'800'
		),
		'--ran-ecwid-shop-teaser--title-line-height': getLineHeightValue(
			attributes.titleLineHeight,
			1.18
		),
		'--ran-ecwid-shop-teaser--title-text-transform': getOptionValue(
			attributes.titleTransform,
			TITLE_TRANSFORM_OPTIONS,
			'uppercase'
		),
		'--ran-ecwid-shop-teaser--price-font-size':
			getCustomPixelSize(attributes.priceCustomSize, 64) ||
			priceSizeValues[priceSize] ||
			getFontSizePresetCssValue(priceSize, '0.875rem'),
		'--ran-ecwid-shop-teaser--price-font-style': getOptionValue(
			attributes.priceFontStyle,
			FONT_STYLE_OPTIONS,
			'normal'
		),
		'--ran-ecwid-shop-teaser--price-font-weight': getOptionValue(
			attributes.priceFontWeight,
			FONT_WEIGHT_OPTIONS,
			'400'
		),
		'--ran-ecwid-shop-teaser--price-line-height': getLineHeightValue(
			attributes.priceLineHeight,
			1.4
		),
	};

	if (blockGap) {
		styles['--ran-ecwid-shop-teaser--gap'] = blockGap;
	} else if (
		Number.isFinite(Number.parseFloat(attributes.gridGap)) &&
		Math.abs(
			Number.parseFloat(attributes.gridGap) -
				DEFAULT_PRESENTATION_ATTRIBUTES.gridGap
		) > 0.0001
	) {
		styles['--ran-ecwid-shop-teaser--gap'] =
			getClampedNumber(
				attributes.gridGap,
				DEFAULT_PRESENTATION_ATTRIBUTES.gridGap,
				0,
				4
			) + 'rem';
	}

	if (titleColor) {
		styles['--ran-ecwid-shop-teaser--title-color'] = titleColor;
	}

	if (priceColor) {
		styles['--ran-ecwid-shop-teaser--price-color'] = priceColor;
	}

	addBoxSpacingStyles(styles, attributes, 'padding', 'padding');
	addBoxSpacingStyles(styles, attributes, 'margin', 'margin');

	return styles;
}

/**
 * Show the block's settings and a live preview of its products.
 *
 * @param {Object}   props               Component props.
 * @param {Object}   props.attributes    Block attributes.
 * @param {Function} props.setAttributes Saves changed block attributes.
 * @return {Object} Editor view of the block.
 */
function EcwidProductGridEdit(props) {
	const attributes = props.attributes;
	const settings = useSettings('color.palette', 'typography.fontSizes');
	const editorSettings = {
		colorPalette: settings[0],
		fontSizes: settings[1],
	};
	const blockProps = useBlockProps({
		className: 'ran-ecwid-shop-teaser-editor alignwide',
		style: getPresentationStyle(attributes, editorSettings),
	});
	const refreshingState = useState(false);
	const isRefreshing = refreshingState[0];
	const setIsRefreshing = refreshingState[1];
	const previewProductsState = useState([]);
	const previewProducts = previewProductsState[0];
	const setPreviewProducts = previewProductsState[1];
	const previewLoadingState = useState(false);
	const isPreviewLoading = previewLoadingState[0];
	const setIsPreviewLoading = previewLoadingState[1];
	const previewMessageState = useState('');
	const previewMessage = previewMessageState[0];
	const setPreviewMessage = previewMessageState[1];

	/**
	 * Save a setting that has to be a whole number, or 0 when the field is empty.
	 *
	 * @param {string}                       name  Attribute to change.
	 * @param {string|number|null|undefined} value New value.
	 */
	function setNumberAttribute(name, value) {
		const parsed = parseInt(value, 10);
		props.setAttributes({
			[name]: Number.isNaN(parsed) ? 0 : parsed,
		});
	}

	/**
	 * Put card width and all spacing back to their defaults.
	 */
	function resetDimensionSettings() {
		props.setAttributes({
			gridGap: DEFAULT_PRESENTATION_ATTRIBUTES.gridGap,
			imageWidth: DEFAULT_PRESENTATION_ATTRIBUTES.imageWidth,
			imageWidthValue: DEFAULT_PRESENTATION_ATTRIBUTES.imageWidthValue,
			style: getStyleWithoutSpacingValues(attributes, [
				'blockGap',
				'padding',
				'margin',
			]),
		});
	}

	/**
	 * Put photo ratio, fit and shape back to their defaults.
	 */
	function resetImageSettings() {
		props.setAttributes({
			imageAspectRatio: DEFAULT_PRESENTATION_ATTRIBUTES.imageAspectRatio,
			imageFit: DEFAULT_PRESENTATION_ATTRIBUTES.imageFit,
			imageShape: DEFAULT_PRESENTATION_ATTRIBUTES.imageShape,
		});
	}

	/**
	 * Put text alignment, colors and type back to their defaults.
	 */
	function resetTypographySettings() {
		props.setAttributes({
			textAlign: DEFAULT_PRESENTATION_ATTRIBUTES.textAlign,
			textColor: DEFAULT_PRESENTATION_ATTRIBUTES.textColor,
			titleColor: DEFAULT_PRESENTATION_ATTRIBUTES.titleColor,
			descriptionColor: DEFAULT_PRESENTATION_ATTRIBUTES.descriptionColor,
			titleSize: DEFAULT_PRESENTATION_ATTRIBUTES.titleSize,
			titleCustomSize: DEFAULT_PRESENTATION_ATTRIBUTES.titleCustomSize,
			titleFontStyle: DEFAULT_PRESENTATION_ATTRIBUTES.titleFontStyle,
			titleFontWeight: DEFAULT_PRESENTATION_ATTRIBUTES.titleFontWeight,
			titleLineHeight: DEFAULT_PRESENTATION_ATTRIBUTES.titleLineHeight,
			titleTransform: DEFAULT_PRESENTATION_ATTRIBUTES.titleTransform,
			priceSize: DEFAULT_PRESENTATION_ATTRIBUTES.priceSize,
			priceCustomSize: DEFAULT_PRESENTATION_ATTRIBUTES.priceCustomSize,
			priceFontStyle: DEFAULT_PRESENTATION_ATTRIBUTES.priceFontStyle,
			priceFontWeight: DEFAULT_PRESENTATION_ATTRIBUTES.priceFontWeight,
			priceLineHeight: DEFAULT_PRESENTATION_ATTRIBUTES.priceLineHeight,
			priceColor: DEFAULT_PRESENTATION_ATTRIBUTES.priceColor,
		});
	}

	/**
	 * Load the products again without waiting for this plugin's saved copy to expire.
	 *
	 * This replaces the saved copy, so visitors get the new products too.
	 */
	function refreshProductCache() {
		if (!attributes.categoryId || isRefreshing) {
			return;
		}

		setIsRefreshing(true);
		setIsPreviewLoading(true);

		apiFetch({
			path: '/ran-ecwid-shop-teaser/v1/ecwid-shop-teaser/refresh',
			method: 'POST',
			data: {
				categoryId: attributes.categoryId,
				limit: attributes.limit || 12,
				showUnavailable: !!attributes.showUnavailable,
				cacheTtl: attributes.cacheTtl || 300,
				staticFallbackEnabled:
					attributes.staticFallbackEnabled !== false,
			},
		})
			.then(function (response) {
				setPreviewProducts(response.products || []);
				setPreviewMessage(response.message || '');
			})
			.catch(function (error) {
				setPreviewMessage(
					error && error.message
						? error.message
						: __(
								'Product cache refresh failed.',
								'ran-shop-teaser-for-ecwid'
							)
				);
			})
			.finally(function () {
				setIsRefreshing(false);
				setIsPreviewLoading(false);
			});
	}

	useEffect(
		function () {
			let isCurrent = true;

			if (!attributes.categoryId) {
				setPreviewProducts([]);
				setPreviewMessage('');
				return function () {
					isCurrent = false;
				};
			}

			setIsPreviewLoading(true);
			setPreviewMessage('');

			apiFetch({
				path: '/ran-ecwid-shop-teaser/v1/ecwid-shop-teaser/preview',
				method: 'POST',
				data: {
					categoryId: attributes.categoryId,
					limit: attributes.limit || 12,
					showUnavailable: !!attributes.showUnavailable,
					cacheTtl: attributes.cacheTtl || 300,
					staticFallbackEnabled:
						attributes.staticFallbackEnabled !== false,
				},
			})
				.then(function (response) {
					if (!isCurrent) {
						return;
					}

					setPreviewProducts(response.products || []);
					setPreviewMessage(response.message || '');
				})
				.catch(function (error) {
					if (!isCurrent) {
						return;
					}

					setPreviewProducts([]);
					setPreviewMessage(
						error && error.message
							? error.message
							: __(
									'Product preview could not be loaded.',
									'ran-shop-teaser-for-ecwid'
								)
					);
				})
				.finally(function () {
					if (isCurrent) {
						setIsPreviewLoading(false);
					}
				});

			return function () {
				isCurrent = false;
			};
		},
		[
			attributes.categoryId,
			attributes.limit,
			attributes.showUnavailable,
			attributes.cacheTtl,
			attributes.staticFallbackEnabled,
			setIsPreviewLoading,
			setPreviewMessage,
			setPreviewProducts,
		]
	);

	return el(
		Fragment,
		null,
		el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{
					title: __('Ecwid products', 'ran-shop-teaser-for-ecwid'),
					initialOpen: true,
				},
				el(
					'div',
					{ className: 'ran-ecwid-shop-teaser-editor__category' },
					el(CategoryControl, {
						categoryId: attributes.categoryId,
						onChange(value) {
							setNumberAttribute('categoryId', value);
						},
					})
				),
				el(RangeControl, {
					label: __('Maximum products', 'ran-shop-teaser-for-ecwid'),
					value: attributes.limit || 12,
					min: 1,
					max: 24,
					onChange(value) {
						setNumberAttribute('limit', value);
					},
				}),
				el(ToggleControl, {
					label: __(
						'Show unavailable products',
						'ran-shop-teaser-for-ecwid'
					),
					checked: !!attributes.showUnavailable,
					onChange() {
						props.setAttributes({
							showUnavailable: !attributes.showUnavailable,
						});
					},
				}),
				el(RangeControl, {
					label: __(
						'Fresh cache seconds',
						'ran-shop-teaser-for-ecwid'
					),
					value: attributes.cacheTtl || 300,
					min: 60,
					max: 86400,
					step: 60,
					onChange(value) {
						setNumberAttribute('cacheTtl', value);
					},
				}),
				el(ToggleControl, {
					label: __(
						'Allow filter-provided fallback products',
						'ran-shop-teaser-for-ecwid'
					),
					checked: attributes.staticFallbackEnabled !== false,
					onChange() {
						props.setAttributes({
							staticFallbackEnabled:
								attributes.staticFallbackEnabled === false,
						});
					},
				}),
				el(
					Button,
					{
						className: 'ran-ecwid-shop-teaser-editor__reset-button',
						variant: 'secondary',
						disabled: !attributes.categoryId || isRefreshing,
						isBusy: isRefreshing,
						onClick: refreshProductCache,
					},
					isRefreshing
						? __('Refreshing…', 'ran-shop-teaser-for-ecwid')
						: __('Refresh Ecwid data', 'ran-shop-teaser-for-ecwid')
				)
			)
		),
		el(
			InspectorControls,
			{ group: 'styles' },
			el(DimensionsToolsPanel, {
				attributes,
				onReset: resetDimensionSettings,
				setAttributes: props.setAttributes,
			}),
			el(ImagesToolsPanel, {
				attributes,
				onReset: resetImageSettings,
				setAttributes: props.setAttributes,
			}),
			el(TypographyToolsPanel, {
				attributes,
				editorSettings,
				onReset: resetTypographySettings,
				setAttributes: props.setAttributes,
			})
		),
		el(
			'div',
			blockProps,
			el(ProductGridPreview, {
				attributes,
				editorSettings,
				isLoading: isPreviewLoading,
				message: previewMessage,
				products: previewProducts,
			})
		)
	);
}

registerBlockType('ran/ecwid-shop-teaser', {
	icon: PRODUCT_GRID_ICON,
	edit: EcwidProductGridEdit,

	save() {
		return null;
	},
});

let categoriesRequest = null;

/**
 * Load the store's categories once per editor session, and retry after a failure.
 *
 * @return {Promise<Array<{id: number, label: string}>>} Categories.
 */
function loadCategories() {
	if (!categoriesRequest) {
		categoriesRequest = apiFetch({
			path: '/ran-ecwid-shop-teaser/v1/ecwid-shop-teaser/categories',
		}).catch(function (error) {
			categoriesRequest = null;
			throw error;
		});
	}

	return categoriesRequest;
}

/**
 * Choose a category by name, or by ID when the list isn't available.
 *
 * @param {Object}   props            Component props.
 * @param {number}   props.categoryId Selected category ID.
 * @param {Function} props.onChange   Called with the new category ID.
 * @return {Object} Category control.
 */
function CategoryControl(props) {
	const [categories, setCategories] = useState(null);

	useEffect(function () {
		let isCurrent = true;

		loadCategories()
			.catch(function () {
				return [];
			})
			.then(function (loaded) {
				if (isCurrent) {
					setCategories(loaded);
				}
			});

		return function () {
			isCurrent = false;
		};
	}, []);

	const value = props.categoryId ? String(props.categoryId) : null;

	// ComboboxControl compares options by identity, so a new array on every
	// render would move the highlight back to the first match.
	const options = useMemo(
		function () {
			const listed = (categories || []).map(function (category) {
				return { value: String(category.id), label: category.label };
			});

			if (
				value &&
				!listed.some(function (option) {
					return option.value === value;
				})
			) {
				listed.unshift({
					value,
					label: sprintf(
						/* translators: %s: Ecwid category ID. */
						__(
							'Category %s (not found in your shop)',
							'ran-shop-teaser-for-ecwid'
						),
						value
					),
				});
			}

			return listed;
		},
		[categories, value]
	);

	if (!categories) {
		return el(
			'p',
			{ role: 'status' },
			el(Spinner),
			__('Loading Ecwid categories', 'ran-shop-teaser-for-ecwid')
		);
	}

	if (!categories.length) {
		return el(TextControl, {
			label: __('Ecwid category ID', 'ran-shop-teaser-for-ecwid'),
			help: __(
				'Your Ecwid categories could not be listed, so enter the ID instead.',
				'ran-shop-teaser-for-ecwid'
			),
			type: 'number',
			value: props.categoryId || '',
			onChange: props.onChange,
		});
	}

	return el(ComboboxControl, {
		__next40pxDefaultSize: true,
		label: __('Ecwid category', 'ran-shop-teaser-for-ecwid'),
		value,
		options,
		onChange: props.onChange,
	});
}

/**
 * Show the products, or placeholders while they load, with a line saying what's shown.
 *
 * @param {Object}        props                Component props.
 * @param {Object}        props.attributes     Block attributes.
 * @param {Object}        props.editorSettings Theme settings read by the editor.
 * @param {boolean}       props.isLoading      Whether products are loading.
 * @param {string}        props.message        Message for the editor, such as why there are no products.
 * @param {Array<Object>} props.products       Product cards.
 * @return {Object} Preview.
 */
function ProductGridPreview(props) {
	const attributes = props.attributes;
	const editorSettings = props.editorSettings || {};
	const products = props.products || [];
	const isLoading = props.isLoading;
	const message = props.message || '';
	const previewLabel = attributes.categoryId
		? __('Ecwid category preview', 'ran-shop-teaser-for-ecwid')
		: __('Choose an Ecwid category', 'ran-shop-teaser-for-ecwid');
	const statusLabel = isLoading
		? __('Loading Ecwid products', 'ran-shop-teaser-for-ecwid')
		: previewLabel;
	let countLabel = __('Not set', 'ran-shop-teaser-for-ecwid');

	if (attributes.categoryId) {
		countLabel = products.length
			? products.length + ' / ' + (attributes.limit || 12)
			: '#' + attributes.categoryId;
	}

	return el(
		Fragment,
		null,
		el(
			'div',
			{ className: 'ran-ecwid-shop-teaser-editor__meta' },
			el('span', null, statusLabel),
			el('span', null, countLabel)
		),
		message
			? el(
					'p',
					{ className: 'ran-ecwid-shop-teaser-editor__message' },
					message
				)
			: null,
		products.length && !isLoading
			? el(ProductCardGrid, {
					products,
					style: getPresentationStyle(attributes, editorSettings),
				})
			: el(SkeletonGrid, {
					limit: attributes.limit || 3,
					style: getPresentationStyle(attributes, editorSettings),
				})
	);
}

/**
 * Choose the proportions of the photos.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.value    Selected ratio.
 * @param {Function} props.onChange Called with the new ratio.
 * @return {Object} Ratio setting.
 */
function ImageRatioControl(props) {
	return el(DisplayToggleControl, {
		label: __('Image ratio', 'ran-shop-teaser-for-ecwid'),
		options: IMAGE_ASPECT_RATIO_OPTIONS.map(function (option) {
			return {
				label: option.label,
				shortLabel: option.value.replace(' / ', ':'),
				value: option.value,
			};
		}),
		value: props.value,
		onChange: props.onChange,
	});
}

/**
 * Choose square, soft or round corners for the photos.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.value    Selected shape.
 * @param {Function} props.onChange Called with the new shape.
 * @return {Object} Shape setting.
 */
function ImageShapeControl(props) {
	return el(DisplayToggleControl, {
		label: __('Image shape', 'ran-shop-teaser-for-ecwid'),
		options: IMAGE_SHAPE_OPTIONS.map(function (option) {
			return {
				label: option.label,
				shortLabel: getImageShapeShortLabel(option.value),
				value: option.value,
			};
		}),
		value: props.value,
		onChange: props.onChange,
	});
}

/**
 * Choose whether photos are cropped to fill their space or shown whole.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.value    Selected fit.
 * @param {Function} props.onChange Called with the new fit.
 * @return {Object} Fit setting.
 */
function ImageFitControl(props) {
	return el(DisplayToggleControl, {
		label: __('Image fit', 'ran-shop-teaser-for-ecwid'),
		options: IMAGE_FIT_OPTIONS.map(function (option) {
			return {
				label: option.label,
				shortLabel:
					option.value === 'cover'
						? __('Crop', 'ran-shop-teaser-for-ecwid')
						: __('Fit', 'ran-shop-teaser-for-ecwid'),
				value: option.value,
			};
		}),
		value: props.value,
		onChange: props.onChange,
	});
}

/**
 * Offer a few choices as a row of buttons, with short labels that still have a full name for screen readers.
 *
 * @param {Object}                                                    props          Component props.
 * @param {string}                                                    props.label    Visible label.
 * @param {Array<{label: string, shortLabel: string, value: string}>} props.options  Choices.
 * @param {string}                                                    props.value    Selected choice.
 * @param {Function}                                                  props.onChange Called with the new choice.
 * @return {Object} Labeled row of buttons.
 */
function DisplayToggleControl(props) {
	return el(
		'div',
		{ className: 'ran-ecwid-shop-teaser-editor__segmented-field' },
		el(
			'p',
			{
				className:
					'components-base-control__label ran-ecwid-shop-teaser-editor__control-label',
			},
			props.label
		),
		el(
			ToggleGroupControl,
			{
				__next40pxDefaultSize: true,
				hideLabelFromVision: true,
				isBlock: true,
				label: props.label,
				size: '__unstable-large',
				value: props.value,
				onChange: props.onChange,
			},
			props.options.map(function (option) {
				return el(ToggleGroupControlOption, {
					'aria-label': option.label,
					key: option.value,
					label: option.shortLabel || option.label,
					value: option.value,
				});
			})
		)
	);
}

/**
 * Group the settings for card width, the space between cards, padding and margin.
 *
 * @param {Object}   props               Component props.
 * @param {Object}   props.attributes    Block attributes.
 * @param {Function} props.onReset       Called to put them all back to their defaults.
 * @param {Function} props.setAttributes Saves changed block attributes.
 * @return {Object} Settings panel.
 */
function DimensionsToolsPanel(props) {
	const attributes = props.attributes;
	const cardWidthLabel = __('Card min width', 'ran-shop-teaser-for-ecwid');
	const cardGapLabel = __('Card gap', 'ran-shop-teaser-for-ecwid');
	const wrapperPaddingLabel = __(
		'Wrapper padding',
		'ran-shop-teaser-for-ecwid'
	);
	const wrapperMarginLabel = __(
		'Wrapper margin',
		'ran-shop-teaser-for-ecwid'
	);

	return el(
		PanelBody,
		{
			initialOpen: true,
			title: __('Dimensions', 'ran-shop-teaser-for-ecwid'),
		},
		el(
			'div',
			{ className: 'ran-ecwid-shop-teaser-editor__dimension-field' },
			el(CardWidthControl, {
				label: cardWidthLabel,
				value: getCardWidthValue(attributes),
				onChange(value) {
					if (!value) {
						props.setAttributes({
							imageWidth:
								DEFAULT_PRESENTATION_ATTRIBUTES.imageWidth,
							imageWidthValue:
								DEFAULT_PRESENTATION_ATTRIBUTES.imageWidthValue,
						});
						return;
					}

					props.setAttributes({
						imageWidthValue: value,
					});
				},
			})
		),
		el(
			'div',
			{ className: 'ran-ecwid-shop-teaser-editor__dimension-field' },
			el(CardGapControl, {
				label: cardGapLabel,
				value: getLengthControlValue(
					getCardGapValue(attributes),
					DEFAULT_PRESENTATION_ATTRIBUTES.gridGap + 'rem',
					CARD_SPACING_UNITS
				),
				onChange(value) {
					if (!value) {
						props.setAttributes({
							gridGap: DEFAULT_PRESENTATION_ATTRIBUTES.gridGap,
							style: getStyleWithSpacingValue(
								attributes,
								'blockGap',
								''
							),
						});
						return;
					}

					props.setAttributes({
						style: getStyleWithSpacingValue(
							attributes,
							'blockGap',
							value
						),
					});
				},
			})
		),
		el(
			'div',
			{ className: 'ran-ecwid-shop-teaser-editor__dimension-field' },
			el(LinkedByDefaultBoxControl, {
				__next40pxDefaultSize: true,
				allowReset: false,
				label: wrapperPaddingLabel,
				defaultValues: DEFAULT_WRAPPER_SPACING_VALUES,
				units: WRAPPER_SPACING_UNITS,
				values: getSpacingSideValue(attributes, 'padding'),
				onChange(value) {
					if (!value) {
						props.setAttributes({
							style: getStyleWithSpacingValue(
								attributes,
								'padding',
								''
							),
						});
						return;
					}

					props.setAttributes({
						style: getStyleWithSpacingValue(
							attributes,
							'padding',
							value
						),
					});
				},
			})
		),
		el(
			'div',
			{ className: 'ran-ecwid-shop-teaser-editor__dimension-field' },
			el(LinkedByDefaultBoxControl, {
				__next40pxDefaultSize: true,
				allowReset: false,
				label: wrapperMarginLabel,
				defaultValues: DEFAULT_WRAPPER_SPACING_VALUES,
				units: WRAPPER_SPACING_UNITS,
				values: getSpacingSideValue(attributes, 'margin'),
				onChange(value) {
					if (!value) {
						props.setAttributes({
							style: getStyleWithSpacingValue(
								attributes,
								'margin',
								''
							),
						});
						return;
					}

					props.setAttributes({
						style: getStyleWithSpacingValue(
							attributes,
							'margin',
							value
						),
					});
				},
			})
		),
		el(
			'div',
			{ className: 'ran-ecwid-shop-teaser-editor__dimension-field' },
			el(
				Button,
				{
					className: 'ran-ecwid-shop-teaser-editor__reset-button',
					variant: 'secondary',
					onClick: props.onReset,
				},
				__('Reset dimensions', 'ran-shop-teaser-for-ecwid')
			)
		)
	);
}

/**
 * Group the settings for how photos look.
 *
 * @param {Object}   props               Component props.
 * @param {Object}   props.attributes    Block attributes.
 * @param {Function} props.onReset       Called to put them all back to their defaults.
 * @param {Function} props.setAttributes Saves changed block attributes.
 * @return {Object} Settings panel.
 */
function ImagesToolsPanel(props) {
	const attributes = props.attributes;
	const panelId = 'ran-ecwid-shop-teaser-images';

	return el(
		ToolsPanel,
		{
			dropdownMenuProps: TOOLS_PANEL_DROPDOWN_MENU_PROPS,
			label: __('Images', 'ran-shop-teaser-for-ecwid'),
			panelId,
			resetAll: props.onReset,
		},
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return (
						getOptionValue(
							attributes.imageAspectRatio,
							IMAGE_ASPECT_RATIO_OPTIONS,
							'3 / 2'
						) !== DEFAULT_PRESENTATION_ATTRIBUTES.imageAspectRatio
					);
				},
				isShownByDefault: false,
				label: __('Image ratio', 'ran-shop-teaser-for-ecwid'),
				onDeselect() {
					props.setAttributes({
						imageAspectRatio:
							DEFAULT_PRESENTATION_ATTRIBUTES.imageAspectRatio,
					});
				},
				panelId,
			},
			el(ImageRatioControl, {
				value: getOptionValue(
					attributes.imageAspectRatio,
					IMAGE_ASPECT_RATIO_OPTIONS,
					'3 / 2'
				),
				onChange(value) {
					props.setAttributes({
						imageAspectRatio: value,
					});
				},
			})
		),
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return (
						getOptionValue(
							attributes.imageFit,
							IMAGE_FIT_OPTIONS,
							'cover'
						) !== DEFAULT_PRESENTATION_ATTRIBUTES.imageFit
					);
				},
				isShownByDefault: false,
				label: __('Image fit', 'ran-shop-teaser-for-ecwid'),
				onDeselect() {
					props.setAttributes({
						imageFit: DEFAULT_PRESENTATION_ATTRIBUTES.imageFit,
					});
				},
				panelId,
			},
			el(ImageFitControl, {
				value: getOptionValue(
					attributes.imageFit,
					IMAGE_FIT_OPTIONS,
					'cover'
				),
				onChange(value) {
					props.setAttributes({
						imageFit: value,
					});
				},
			})
		),
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return (
						getOptionValue(
							attributes.imageShape,
							IMAGE_SHAPE_OPTIONS,
							'square'
						) !== DEFAULT_PRESENTATION_ATTRIBUTES.imageShape
					);
				},
				isShownByDefault: false,
				label: __('Image shape', 'ran-shop-teaser-for-ecwid'),
				onDeselect() {
					props.setAttributes({
						imageShape: DEFAULT_PRESENTATION_ATTRIBUTES.imageShape,
					});
				},
				panelId,
			},
			el(ImageShapeControl, {
				value: getOptionValue(
					attributes.imageShape,
					IMAGE_SHAPE_OPTIONS,
					'square'
				),
				onChange(value) {
					props.setAttributes({
						imageShape: value,
					});
				},
			})
		)
	);
}

/**
 * Set the smallest card width with a field or a slider.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.label    Visible label.
 * @param {string}   props.value    CSS length.
 * @param {Function} props.onChange Called with the new length, or an empty string to reset it.
 * @return {Object} Width setting.
 */
function CardWidthControl(props) {
	const parsedValue = getParsedCssLength(props.value, 'rem', 18);
	const rangeConfig = getCardWidthRangeConfig(parsedValue.unit);

	return el(
		'div',
		{ className: 'ran-ecwid-shop-teaser-editor__range-unit-field' },
		el(FieldControlLabel, { label: props.label }),
		el(
			'div',
			{ className: 'ran-ecwid-shop-teaser-editor__range-unit-control' },
			el(UnitControl, {
				__next40pxDefaultSize: true,
				__unstableInputWidth: '88px',
				hideLabelFromVision: true,
				label: props.label,
				min: 0,
				units: CARD_WIDTH_UNITS,
				value: props.value,
				onChange: props.onChange,
			}),
			el(RangeControl, {
				__next40pxDefaultSize: true,
				hideLabelFromVision: true,
				label: props.label,
				max: rangeConfig.max,
				min: 0,
				step: rangeConfig.step,
				value: parsedValue.quantity,
				withInputField: false,
				onChange(value) {
					if (value === undefined) {
						props.onChange('');
						return;
					}

					props.onChange(value + parsedValue.unit);
				},
			})
		)
	);
}

/**
 * Set the space between cards with a field or a slider.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.label    Visible label.
 * @param {string}   props.value    CSS length.
 * @param {Function} props.onChange Called with the new length, or an empty string to reset it.
 * @return {Object} Spacing setting.
 */
function CardGapControl(props) {
	const parsedValue = getParsedCssLength(props.value, 'rem', 1.5);
	const rangeConfig = getCardSpacingRangeConfig(parsedValue.unit);

	return el(
		'div',
		{ className: 'ran-ecwid-shop-teaser-editor__range-unit-field' },
		el(FieldControlLabel, { label: props.label }),
		el(
			'div',
			{ className: 'ran-ecwid-shop-teaser-editor__range-unit-control' },
			el(UnitControl, {
				__next40pxDefaultSize: true,
				__unstableInputWidth: '88px',
				hideLabelFromVision: true,
				label: props.label,
				min: 0,
				units: CARD_SPACING_UNITS,
				value: props.value,
				onChange: props.onChange,
			}),
			el(RangeControl, {
				__next40pxDefaultSize: true,
				hideLabelFromVision: true,
				label: props.label,
				max: rangeConfig.max,
				min: 0,
				step: rangeConfig.step,
				value: parsedValue.quantity,
				withInputField: false,
				onChange(value) {
					if (value === undefined) {
						props.onChange('');
						return;
					}

					props.onChange(value + parsedValue.unit);
				},
			})
		)
	);
}

/**
 * Show WordPress's box control with its four sides linked to begin with.
 *
 * The control decides that from the first values it gets, so it starts with none
 * and gets the saved ones once it's on the page.
 *
 * @param {Object}                           props               Component props.
 * @param {Object<string, string>|undefined} props.values        Saved value for each side.
 * @param {Object<string, string>}           props.defaultValues Values to show when none are saved.
 * @param {Function}                         props.onChange      Called with the new values.
 * @return {Object} Box control. It also gets any other props.
 */
function LinkedByDefaultBoxControl(props) {
	const initialValuesState = useState(EMPTY_BOX_VALUES);
	const currentValues =
		props.values || props.defaultValues || EMPTY_BOX_VALUES;
	const renderedValues = initialValuesState[0];
	const setRenderedValues = initialValuesState[1];

	useEffect(
		function () {
			setRenderedValues(currentValues);
		},
		[currentValues, setRenderedValues]
	);

	return el(BoxControl, {
		...props,
		values: renderedValues,
		onChange(value) {
			setRenderedValues(value || EMPTY_BOX_VALUES);
			props.onChange(value);
		},
	});
}

/**
 * Group the settings for product names and prices.
 *
 * @param {Object}   props                Component props.
 * @param {Object}   props.attributes     Block attributes.
 * @param {Object}   props.editorSettings Theme settings read by the editor.
 * @param {Function} props.onReset        Called to put them all back to their defaults.
 * @param {Function} props.setAttributes  Saves changed block attributes.
 * @return {Object} Settings panel.
 */
function TypographyToolsPanel(props) {
	const attributes = props.attributes;
	const editorSettings = props.editorSettings || {};
	const colorPalette = Array.isArray(editorSettings.colorPalette)
		? editorSettings.colorPalette
		: undefined;
	const titleFontSizePresets = getEditorFontSizePresets(
		editorSettings.fontSizes,
		TITLE_FONT_SIZE_PRESETS
	);
	const priceFontSizePresets = getEditorFontSizePresets(
		editorSettings.fontSizes,
		PRICE_FONT_SIZE_PRESETS
	);
	const titleSizeOptions = getFontSizeOptions(titleFontSizePresets);
	const priceSizeOptions = getFontSizeOptions(priceFontSizePresets);
	const titleSizeValues = getFontSizeValues(titleFontSizePresets);
	const priceSizeValues = getFontSizeValues(priceFontSizePresets);
	const panelId = 'ran-ecwid-shop-teaser-typography';

	/**
	 * Save a font size as a preset when it matches one, or as a custom size when it doesn't.
	 *
	 * An empty size goes back to the default preset.
	 *
	 * @param {string|number|undefined} newValue               New size.
	 * @param {Object|undefined}        selectedFontSize       Preset that was picked, when the picker says so.
	 * @param {Object}                  config                 Which text the size is for.
	 * @param {string}                  config.sizeAttribute   Attribute that holds the preset.
	 * @param {string}                  config.customAttribute Attribute that holds the custom size.
	 * @param {number}                  config.customMax       Largest custom size, in pixels.
	 * @param {string}                  config.defaultValue    Default preset.
	 * @param {Array<Object>}           config.fontSizes       Presets to match against.
	 */
	function setFontSizeAttributes(newValue, selectedFontSize, config) {
		const matchedFontSize =
			selectedFontSize && selectedFontSize.slug
				? selectedFontSize
				: config.fontSizes.find(function (fontSize) {
						return (
							fontSize &&
							fontSize.slug &&
							String(fontSize.size) === String(newValue)
						);
					});

		if (matchedFontSize && matchedFontSize.slug) {
			props.setAttributes({
				[config.sizeAttribute]: matchedFontSize.slug,
				[config.customAttribute]: 0,
			});
			return;
		}

		const parsed = parseFloat(newValue);

		if (!newValue || Number.isNaN(parsed)) {
			props.setAttributes({
				[config.sizeAttribute]: config.defaultValue,
				[config.customAttribute]: 0,
			});
			return;
		}

		props.setAttributes({
			[config.customAttribute]: Math.min(
				Math.max(parsed, 8),
				config.customMax
			),
		});
	}

	return el(
		ToolsPanel,
		{
			dropdownMenuProps: TOOLS_PANEL_DROPDOWN_MENU_PROPS,
			label: __('Typography', 'ran-shop-teaser-for-ecwid'),
			panelId,
			resetAll: props.onReset,
		},
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return (
						getOptionValue(
							attributes.textAlign,
							TEXT_ALIGN_OPTIONS,
							'center'
						) !== DEFAULT_PRESENTATION_ATTRIBUTES.textAlign
					);
				},
				isShownByDefault: false,
				label: __('Text alignment', 'ran-shop-teaser-for-ecwid'),
				onDeselect() {
					props.setAttributes({
						textAlign: DEFAULT_PRESENTATION_ATTRIBUTES.textAlign,
					});
				},
				panelId,
			},
			el(TextAlignmentControl, {
				value: getOptionValue(
					attributes.textAlign,
					TEXT_ALIGN_OPTIONS,
					'center'
				),
				onChange(value) {
					props.setAttributes({
						textAlign: value || 'center',
					});
				},
			})
		),
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return (
						!!attributes.titleColor ||
						!!attributes.descriptionColor ||
						!!attributes.textColor
					);
				},
				isShownByDefault: false,
				label: __('Product title color', 'ran-shop-teaser-for-ecwid'),
				onDeselect() {
					props.setAttributes({
						titleColor: DEFAULT_PRESENTATION_ATTRIBUTES.titleColor,
						descriptionColor:
							DEFAULT_PRESENTATION_ATTRIBUTES.descriptionColor,
						textColor: DEFAULT_PRESENTATION_ATTRIBUTES.textColor,
					});
				},
				panelId,
			},
			el(ColorDropdownControl, {
				colors: colorPalette,
				label: __('Product title color', 'ran-shop-teaser-for-ecwid'),
				value: getColorControlValue(
					attributes.titleColor ||
						attributes.descriptionColor ||
						attributes.textColor ||
						'',
					colorPalette
				),
				onChange(value) {
					props.setAttributes({
						titleColor: getSerializableColorValue(
							value,
							colorPalette
						),
					});
				},
			})
		),
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return (
						getOptionValue(
							attributes.titleTransform,
							TITLE_TRANSFORM_OPTIONS,
							'uppercase'
						) !== DEFAULT_PRESENTATION_ATTRIBUTES.titleTransform
					);
				},
				isShownByDefault: false,
				label: __(
					'Product title letter case',
					'ran-shop-teaser-for-ecwid'
				),
				onDeselect() {
					props.setAttributes({
						titleTransform:
							DEFAULT_PRESENTATION_ATTRIBUTES.titleTransform,
					});
				},
				panelId,
			},
			el(TextCaseControl, {
				value: getOptionValue(
					attributes.titleTransform,
					TITLE_TRANSFORM_OPTIONS,
					'uppercase'
				),
				onChange(value) {
					props.setAttributes({
						titleTransform: value || 'none',
					});
				},
			})
		),
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return (
						!!attributes.titleCustomSize ||
						getOptionValue(
							attributes.titleSize,
							titleSizeOptions,
							DEFAULT_TITLE_FONT_SIZE_PRESET
						) !== DEFAULT_PRESENTATION_ATTRIBUTES.titleSize
					);
				},
				isShownByDefault: false,
				label: __(
					'Product title font size',
					'ran-shop-teaser-for-ecwid'
				),
				onDeselect() {
					props.setAttributes({
						titleCustomSize:
							DEFAULT_PRESENTATION_ATTRIBUTES.titleCustomSize,
						titleSize: DEFAULT_PRESENTATION_ATTRIBUTES.titleSize,
					});
				},
				panelId,
			},
			el(FontSizeControl, {
				fontSizes: titleFontSizePresets,
				label: __(
					'Product title font size',
					'ran-shop-teaser-for-ecwid'
				),
				value: getFontSizeControlValue({
					customMax: 96,
					customValue: attributes.titleCustomSize || 0,
					fallbackSize: '1.25rem',
					sizeValues: titleSizeValues,
					value: getOptionValue(
						attributes.titleSize,
						titleSizeOptions,
						DEFAULT_TITLE_FONT_SIZE_PRESET
					),
				}),
				onChange(newValue, selectedFontSize) {
					setFontSizeAttributes(newValue, selectedFontSize, {
						customAttribute: 'titleCustomSize',
						customMax: 96,
						defaultValue: DEFAULT_PRESENTATION_ATTRIBUTES.titleSize,
						fontSizes: titleFontSizePresets,
						sizeAttribute: 'titleSize',
					});
				},
			})
		),
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return (
						!!attributes.titleFontStyle ||
						!!attributes.titleFontWeight
					);
				},
				isShownByDefault: false,
				label: __(
					'Product title font weight',
					'ran-shop-teaser-for-ecwid'
				),
				onDeselect() {
					props.setAttributes({
						titleFontStyle:
							DEFAULT_PRESENTATION_ATTRIBUTES.titleFontStyle,
						titleFontWeight:
							DEFAULT_PRESENTATION_ATTRIBUTES.titleFontWeight,
					});
				},
				panelId,
			},
			el(FontWeightControl, {
				fontStyle: attributes.titleFontStyle || undefined,
				fontWeight: attributes.titleFontWeight || undefined,
				label: __(
					'Product title font weight',
					'ran-shop-teaser-for-ecwid'
				),
				onChange(value) {
					props.setAttributes({
						titleFontStyle: value.fontStyle || '',
						titleFontWeight: value.fontWeight || '',
					});
				},
			})
		),
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return !!attributes.titleLineHeight;
				},
				isShownByDefault: false,
				label: __(
					'Product title line height',
					'ran-shop-teaser-for-ecwid'
				),
				onDeselect() {
					props.setAttributes({
						titleLineHeight:
							DEFAULT_PRESENTATION_ATTRIBUTES.titleLineHeight,
					});
				},
				panelId,
			},
			el(LineHeightField, {
				label: __(
					'Product title line height',
					'ran-shop-teaser-for-ecwid'
				),
				value: attributes.titleLineHeight || undefined,
				onChange(value) {
					props.setAttributes({
						titleLineHeight: getLineHeightAttributeValue(value),
					});
				},
			})
		),
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return !!attributes.priceColor || !!attributes.textColor;
				},
				isShownByDefault: false,
				label: __('Pricing color', 'ran-shop-teaser-for-ecwid'),
				onDeselect() {
					props.setAttributes({
						priceColor: DEFAULT_PRESENTATION_ATTRIBUTES.priceColor,
						textColor: DEFAULT_PRESENTATION_ATTRIBUTES.textColor,
					});
				},
				panelId,
			},
			el(ColorDropdownControl, {
				colors: colorPalette,
				label: __('Pricing color', 'ran-shop-teaser-for-ecwid'),
				value: getColorControlValue(
					attributes.priceColor || attributes.textColor || '',
					colorPalette
				),
				onChange(value) {
					props.setAttributes({
						priceColor: getSerializableColorValue(
							value,
							colorPalette
						),
					});
				},
			})
		),
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return (
						!!attributes.priceCustomSize ||
						getOptionValue(
							attributes.priceSize,
							priceSizeOptions,
							DEFAULT_PRICE_FONT_SIZE_PRESET
						) !== DEFAULT_PRESENTATION_ATTRIBUTES.priceSize
					);
				},
				isShownByDefault: false,
				label: __('Pricing font size', 'ran-shop-teaser-for-ecwid'),
				onDeselect() {
					props.setAttributes({
						priceCustomSize:
							DEFAULT_PRESENTATION_ATTRIBUTES.priceCustomSize,
						priceSize: DEFAULT_PRESENTATION_ATTRIBUTES.priceSize,
					});
				},
				panelId,
			},
			el(FontSizeControl, {
				fontSizes: priceFontSizePresets,
				label: __('Pricing font size', 'ran-shop-teaser-for-ecwid'),
				value: getFontSizeControlValue({
					customMax: 64,
					customValue: attributes.priceCustomSize || 0,
					fallbackSize: '0.875rem',
					sizeValues: priceSizeValues,
					value: getOptionValue(
						attributes.priceSize,
						priceSizeOptions,
						DEFAULT_PRICE_FONT_SIZE_PRESET
					),
				}),
				onChange(newValue, selectedFontSize) {
					setFontSizeAttributes(newValue, selectedFontSize, {
						customAttribute: 'priceCustomSize',
						customMax: 64,
						defaultValue: DEFAULT_PRESENTATION_ATTRIBUTES.priceSize,
						fontSizes: priceFontSizePresets,
						sizeAttribute: 'priceSize',
					});
				},
			})
		),
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return (
						!!attributes.priceFontStyle ||
						!!attributes.priceFontWeight
					);
				},
				isShownByDefault: false,
				label: __('Pricing font weight', 'ran-shop-teaser-for-ecwid'),
				onDeselect() {
					props.setAttributes({
						priceFontStyle:
							DEFAULT_PRESENTATION_ATTRIBUTES.priceFontStyle,
						priceFontWeight:
							DEFAULT_PRESENTATION_ATTRIBUTES.priceFontWeight,
					});
				},
				panelId,
			},
			el(FontWeightControl, {
				fontStyle: attributes.priceFontStyle || undefined,
				fontWeight: attributes.priceFontWeight || undefined,
				label: __('Pricing font weight', 'ran-shop-teaser-for-ecwid'),
				onChange(value) {
					props.setAttributes({
						priceFontStyle: value.fontStyle || '',
						priceFontWeight: value.fontWeight || '',
					});
				},
			})
		),
		el(
			ToolsPanelItem,
			{
				hasValue() {
					return !!attributes.priceLineHeight;
				},
				isShownByDefault: false,
				label: __('Pricing line height', 'ran-shop-teaser-for-ecwid'),
				onDeselect() {
					props.setAttributes({
						priceLineHeight:
							DEFAULT_PRESENTATION_ATTRIBUTES.priceLineHeight,
					});
				},
				panelId,
			},
			el(LineHeightField, {
				label: __('Pricing line height', 'ran-shop-teaser-for-ecwid'),
				value: attributes.priceLineHeight || undefined,
				onChange(value) {
					props.setAttributes({
						priceLineHeight: getLineHeightAttributeValue(value),
					});
				},
			})
		)
	);
}

/**
 * Choose whether text lines up left, center or right.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.value    Selected alignment.
 * @param {Function} props.onChange Called with the new alignment.
 * @return {Object} Alignment setting.
 */
function TextAlignmentControl(props) {
	return el(
		'div',
		{ className: 'ran-ecwid-shop-teaser-editor__typography-field' },
		el(
			'p',
			{
				className:
					'components-base-control__label ran-ecwid-shop-teaser-editor__control-label',
			},
			__('Text alignment', 'ran-shop-teaser-for-ecwid')
		),
		el(
			ToggleGroupControl,
			{
				__next40pxDefaultSize: true,
				hideLabelFromVision: true,
				isBlock: true,
				label: __('Text alignment', 'ran-shop-teaser-for-ecwid'),
				size: '__unstable-large',
				value: props.value,
				onChange: props.onChange,
			},
			TEXT_ALIGN_OPTIONS.map(function (option) {
				return el(ToggleGroupControlOption, {
					'aria-label': option.label,
					key: option.value,
					label: el('span', {
						'aria-hidden': 'true',
						className:
							'ran-ecwid-shop-teaser-editor__align-icon is-align-' +
							option.value,
					}),
					value: option.value,
				});
			})
		)
	);
}

/**
 * Choose a color from a button that opens the theme's palette.
 *
 * @param {Object}                  props          Component props.
 * @param {string}                  props.label    Visible label.
 * @param {Array<Object>|undefined} props.colors   Theme colors.
 * @param {string}                  props.value    Color to show, or an empty string for none.
 * @param {Function}                props.onChange Called with the new color, or undefined when it is cleared.
 * @return {Object} Color setting.
 */
function ColorDropdownControl(props) {
	return el(
		'div',
		{ className: 'ran-ecwid-shop-teaser-editor__typography-field' },
		el(Dropdown, {
			className: 'ran-ecwid-shop-teaser-editor__color-dropdown',
			contentClassName: 'ran-ecwid-shop-teaser-editor__color-popover',
			popoverProps: {
				placement: 'left-start',
				offset: 36,
				shift: true,
			},
			renderToggle(dropdownProps) {
				return el(
					Button,
					{
						'aria-expanded': dropdownProps.isOpen,
						className:
							'block-editor-panel-color-gradient-settings__dropdown ran-ecwid-shop-teaser-editor__color-button',
						onClick: dropdownProps.onToggle,
					},
					el(ColorIndicator, {
						className:
							'block-editor-panel-color-gradient-settings__color-indicator',
						colorValue: props.value || undefined,
					}),
					el(
						'span',
						{
							className:
								'block-editor-panel-color-gradient-settings__color-name',
						},
						props.label
					)
				);
			},
			renderContent() {
				return el(ColorPalette, {
					clearable: true,
					colors: props.colors,
					onChange: props.onChange,
					value: props.value,
				});
			},
		})
	);
}

/**
 * Choose the letter case of product names.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.value    Selected case.
 * @param {Function} props.onChange Called with the new case, or none when nothing is selected.
 * @return {Object} Letter case setting.
 */
function TextCaseControl(props) {
	return el(
		'div',
		{ className: 'ran-ecwid-shop-teaser-editor__typography-field' },
		el(
			ToggleGroupControl,
			{
				__next40pxDefaultSize: true,
				hideLabelFromVision: false,
				isBlock: true,
				label: __('Letter case', 'ran-shop-teaser-for-ecwid'),
				size: '__unstable-large',
				value: props.value,
				onChange(value) {
					props.onChange(value || 'none');
				},
			},
			TITLE_TRANSFORM_OPTIONS.map(function (option) {
				return el(ToggleGroupControlOption, {
					'aria-label': option.label,
					key: option.value,
					label: option.shortLabel || option.label,
					value: option.value,
				});
			})
		)
	);
}

/**
 * Choose a font size from the presets or a slider.
 *
 * @param {Object}        props           Component props.
 * @param {string}        props.label     Visible label.
 * @param {Array<Object>} props.fontSizes Presets to offer.
 * @param {string|number} props.value     Current CSS size.
 * @param {Function}      props.onChange  Called with the new size, and with the preset when one was picked.
 * @return {Object} Font size setting.
 */
function FontSizeControl(props) {
	return el(
		'div',
		{ className: 'ran-ecwid-shop-teaser-editor__typography-field' },
		el(FieldControlLabel, { label: props.label }),
		el(FontSizePicker, {
			fontSizes: props.fontSizes,
			label: props.label,
			size: '__unstable-large',
			units: ['px'],
			value: props.value,
			withReset: false,
			withSlider: true,
			onChange: props.onChange,
		})
	);
}

/**
 * Choose a font weight.
 *
 * @param {Object}           props            Component props.
 * @param {string}           props.label      Visible label.
 * @param {string|undefined} props.fontStyle  Current font style.
 * @param {string|undefined} props.fontWeight Current font weight.
 * @param {Function}         props.onChange   Called with an object that has fontStyle and fontWeight.
 * @return {Object} Font weight setting.
 */
function FontWeightControl(props) {
	return el(
		'div',
		{ className: 'ran-ecwid-shop-teaser-editor__typography-field' },
		el(FieldControlLabel, { label: props.label }),
		el(FontAppearanceControl, {
			hasFontStyles: false,
			hasFontWeights: true,
			label: props.label,
			size: '__unstable-large',
			value: {
				fontStyle: props.fontStyle,
				fontWeight: props.fontWeight,
			},
			onChange: props.onChange,
		})
	);
}

/**
 * Choose a line height.
 *
 * @param {Object}           props          Component props.
 * @param {string}           props.label    Visible label.
 * @param {string|undefined} props.value    Current line height.
 * @param {Function}         props.onChange Called with the new line height.
 * @return {Object} Line height setting.
 */
function LineHeightField(props) {
	return el(
		'div',
		{ className: 'ran-ecwid-shop-teaser-editor__typography-field' },
		el(FieldControlLabel, { label: props.label }),
		el(LineHeightControl, {
			__unstableInputWidth: 'auto',
			label: props.label,
			size: '__unstable-large',
			value: props.value,
			onChange: props.onChange,
		})
	);
}

/**
 * Show a setting's label in the same style as WordPress's own.
 *
 * @param {Object} props       Component props.
 * @param {string} props.label Visible label.
 * @return {Object|null} Label, or null when there is no text.
 */
function FieldControlLabel(props) {
	if (!props.label) {
		return null;
	}

	return el(
		'p',
		{
			className:
				'components-base-control__label ran-ecwid-shop-teaser-editor__control-label',
		},
		props.label
	);
}

/**
 * Get the size for the font size control to show: a custom one first, then the preset.
 *
 * @param {Object}                        props              Current settings.
 * @param {string|number}                 props.customValue  Custom size in pixels, or 0 for none.
 * @param {number}                        props.customMax    Largest custom size, in pixels.
 * @param {Object<string, string|number>} props.sizeValues   CSS sizes by slug.
 * @param {string}                        props.value        Selected preset.
 * @param {string}                        props.fallbackSize CSS size to use when the preset has none.
 * @return {string|number} CSS size.
 */
function getFontSizeControlValue(props) {
	const customSize = getCustomPixelSize(props.customValue, props.customMax);

	return (
		customSize ||
		props.sizeValues[props.value] ||
		getFontSizePresetCssValue(props.value, props.fallbackSize)
	);
}

/**
 * Show products much as the page does, but without links or the label for unavailable ones.
 *
 * @param {Object}        props          Component props.
 * @param {Array<Object>} props.products Product cards.
 * @param {Object}        props.style    Inline style for the grid.
 * @return {Object} Grid of products.
 */
function ProductCardGrid(props) {
	return el(
		'div',
		{
			className: 'ran-ecwid-shop-teaser',
			style: props.style,
		},
		props.products.map(function (product) {
			return el(
				'article',
				{
					className: 'ran-ecwid-shop-teaser-card',
					key: product.id || product.url || product.name,
				},
				el(
					'span',
					{
						className: 'ran-ecwid-shop-teaser-card__media',
					},
					el('img', {
						src: product.image_url,
						alt: product.image_alt || product.name,
						loading: 'lazy',
					})
				),
				el(
					'h3',
					{
						className: 'ran-ecwid-shop-teaser-card__title',
					},
					product.name
				),
				product.price
					? el(
							'p',
							{
								className: 'ran-ecwid-shop-teaser-card__price',
							},
							product.price
						)
					: null
			);
		})
	);
}

/**
 * Show empty cards in place of products, so the layout can be seen before they load.
 *
 * @param {Object}        props       Component props.
 * @param {number|string} props.limit How many cards to show.
 * @param {Object}        props.style Inline style for the grid.
 * @return {Object} Grid of empty cards.
 */
function SkeletonGrid(props) {
	const items = getPreviewItems(props.limit);

	return el(
		'div',
		{
			className: 'ran-ecwid-shop-teaser ran-ecwid-shop-teaser--skeleton',
			style: props.style,
		},
		items.map(function (_, index) {
			return el(
				'article',
				{
					className:
						'ran-ecwid-shop-teaser-card ran-ecwid-shop-teaser-card--skeleton',
					key: index,
				},
				el('span', {
					className: 'ran-ecwid-shop-teaser-card__media',
					'aria-hidden': 'true',
				}),
				el('span', {
					className: 'ran-ecwid-shop-teaser-card__title',
					'aria-hidden': 'true',
				}),
				el('span', {
					className: 'ran-ecwid-shop-teaser-card__price',
					'aria-hidden': 'true',
				})
			);
		})
	);
}
