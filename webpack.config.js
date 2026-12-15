const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: {
		'admin-notice': path.resolve( __dirname, 'src/admin-notice/index.js' ),
		'jotform-block': path.resolve( __dirname, 'src/jotform-block/init.js' ),
	},
};
