const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: {
		'admin-notice': path.resolve( __dirname, 'src/admin-notice/index.js' ),
		connect: path.resolve( __dirname, 'src/connect/index.js' ),
		'form-picker': path.resolve( __dirname, 'src/form-picker/index.js' ),
		'jotform-block': path.resolve( __dirname, 'src/jotform-block/init.js' ),
		'jotform-embed-view': path.resolve(
			__dirname,
			'src/jotform-block/view.js'
		),
	},
};
