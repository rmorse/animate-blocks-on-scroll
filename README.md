# Animate Blocks On Scroll

Adds an "Animation" panel to every block's settings in the block editor, which saves [sal.js](https://github.com/mciastek/sal) data attributes (`data-sal`, `data-sal-duration`, `data-sal-delay`, `data-sal-easing`) on the block. On the front end, sal.js animates those blocks as they scroll into view.

- sal.js and sal.css load only on pages with a block that uses them.
- Anything at least 1% on screen animates in, on page load or as it scrolls into view. sal.js's own default (half of the element in view) left rows of blocks just inside the window blank.
- With reduced motion (`prefers-reduced-motion: reduce`), sal.js is switched off and every block is simply shown.

## Settings

sal.js's options come from the `abos_sal_options` filter, as JSON-encodable values:

```php
add_filter( 'abos_sal_options', function ( $options ) {
	$options['threshold']  = 0.2;             // Default 0.01.
	$options['rootMargin'] = '0% 0% -10% 0%';
	return $options;
} );
```

See [sal.js's options](https://github.com/mciastek/sal#options). `disabled` is set by the plugin for reduced motion.

## Development

The editor panel is built from `src/` with `npm run build` (`@wordpress/scripts`); `build/` is committed.
