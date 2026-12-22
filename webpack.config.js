const path = require("path");
const defaultConfig = require("@wordpress/scripts/config/webpack.config");
const MiniCSSExtractPlugin = require("mini-css-extract-plugin");
const webpack = require("webpack");

/**
 * src/inspector.js imports ResponsiveAlignControl straight from the `controls`
 * submodule, so that control's free `eb_conditional_localize` read is compiled
 * into dist/index.js, not dist/modules.js. Nothing prints that global any more
 * (see config/localize.js), so it is rebound here exactly as in
 * config/modules.webpack.config.js, or the responsive buttons would throw a
 * ReferenceError.
 */
const localizeModule = path.resolve(__dirname, "config/localize.js");

const plugins = defaultConfig.plugins.filter(
	(plugin) =>
		plugin.constructor.name != "MiniCssExtractPlugin" &&
		plugin.constructor.name != "CleanWebpackPlugin"
);

let allEntries = {
	dist: "./src/index.js",
};

const config = {
	...defaultConfig,
	entry: allEntries,
	module: {
		...defaultConfig.module,
		rules: [
			// Same pre-loader as the controls build: turns `window?.eb_conditional_localize`
			// into the free name before ProvidePlugin runs.
			{
				test: /\.[jt]sx?$/,
				include: path.resolve(__dirname, "controls", "src"),
				enforce: "pre",
				use: [path.resolve(__dirname, "config/localize-loader.js")],
			},
			...defaultConfig.module.rules,
		],
	},
	output: {
		path: path.resolve(__dirname),
		filename: "[name]/index.js",
	},
	plugins: [
		...plugins,
		new MiniCSSExtractPlugin({
			filename: "dist/style.css",
		}),
		new webpack.ProvidePlugin({
			EssentialBlocksLocalize: [localizeModule, "EssentialBlocksLocalize"],
			eb_conditional_localize: [localizeModule, "eb_conditional_localize"],
			EssentialBlocksProLocalize: [localizeModule, "EssentialBlocksProLocalize"],
		}),
	],
};

module.exports = config;
