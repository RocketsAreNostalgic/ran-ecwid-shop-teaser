export default {
	extends: ['@rocketsarenostalgic/quality-config/stylelint/wordpress'],
	rules: {
		// Prettier removes the blank line the shared rule wants before the first rule
		// in a media query. Every other position keeps the shared setting.
		'rule-empty-line-before': [
			'always',
			{ except: ['first-nested'], ignore: ['after-comment'] },
		],
		// The shared rule rejects BEM's `__` and `--`. These class names are in
		// rendered block markup and theme CSS can target them, so they can't change.
		'selector-class-pattern':
			'^[a-z][a-z0-9]*(?:-[a-z0-9]+)*(?:__[a-z0-9]+(?:-[a-z0-9]+)*)?(?:--[a-z0-9]+(?:-[a-z0-9]+)*)?$',
	},
};
