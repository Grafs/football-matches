const defaultConfig = require('@wordpress/scripts/config/webpack.config');
const path = require('path');
const { CleanWebpackPlugin } = require('clean-webpack-plugin');
const CopyPlugin = require('copy-webpack-plugin');

// Filter out CleanWebpackPlugin from default config to preserve source files
const filteredPlugins = defaultConfig.plugins.filter(
	plugin => !(plugin instanceof CleanWebpackPlugin)
);

// Add CopyPlugin to preserve block.json
filteredPlugins.push(
	new CopyPlugin({
		patterns: [
			{
				from: path.resolve(process.cwd(), 'includes/blocks/football-block/block.json'),
				to: path.resolve(process.cwd(), 'includes/blocks/football-block'),
			},
		],
	})
);

module.exports = {
	...defaultConfig,
	entry: {
		index: path.resolve(process.cwd(), 'includes/blocks/football-block/src', 'index.js'),
	},
	output: {
		path: path.resolve(process.cwd(), 'includes/blocks/football-block'),
		filename: '[name].js',
		clean: false, // Don't clean output directory
	},
	plugins: filteredPlugins,
};
