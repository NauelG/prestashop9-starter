const path = require('path');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');

module.exports = (env, argv) => {
  const isProd = argv.mode === 'production';

  return {
    entry: './_dev/ts/theme.ts',

    output: {
      // JS lands in assets/js/
      path: path.resolve(__dirname, 'assets', 'js'),
      filename: 'theme.js',
      clean: false,
    },

    resolve: {
      extensions: ['.ts', '.js'],
    },

    module: {
      rules: [
        // TypeScript → esbuild-loader (faster than ts-loader)
        {
          test: /\.ts$/,
          loader: 'esbuild-loader',
          options: {
            loader: 'ts',
            target: 'es2015',
          },
        },
        // SCSS → MiniCssExtractPlugin + postcss (autoprefixer) + sass
        {
          test: /\.scss$/,
          use: [
            MiniCssExtractPlugin.loader,
            'css-loader',
            'postcss-loader',
            {
              loader: 'sass-loader',
              options: {
                // Use the modern Dart Sass compiler API (legacy JS API is
                // deprecated and removed in Dart Sass 2.0).
                api: 'modern-compiler',
              },
            },
          ],
        },
      ],
    },

    plugins: [
      // CSS extracted to assets/css/ (one level up from output.path)
      new MiniCssExtractPlugin({
        filename: '../css/theme.css',
      }),
    ],

    // No source maps in production
    devtool: isProd ? false : 'cheap-module-source-map',
  };
};
