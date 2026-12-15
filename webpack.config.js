/**
 * @wordpress/scripts met vaste ingangen: de publieke site, het beheer en de blokken.
 */
const defaultConfig = require('@wordpress/scripts/config/webpack.config');
const path = require('path');

const config = Array.isArray(defaultConfig) ? defaultConfig[0] : defaultConfig;

module.exports = {
	...config,
	entry: {
		frontend: path.resolve(__dirname, 'assets/src/frontend/index.js'),
		admin: path.resolve(__dirname, 'assets/src/admin/index.js'),
		blocks: path.resolve(__dirname, 'assets/src/blocks/index.js'),
	},
};
