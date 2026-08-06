import { defineConfig } from 'vite';
import { fileURLToPath } from 'node:url';

const r = (p) => fileURLToPath(new URL(p, import.meta.url));

export default defineConfig({
	root: r('..'),
	css: {
		preprocessorOptions: {
			scss: {
				api: 'modern-compiler',
			},
		},
	},
	build: {
		outDir: 'assets',
		assetsDir: '',
		emptyOutDir: false,
		sourcemap: false,
		minify: 'esbuild',
		cssMinify: true,
		rollupOptions: {
			input: {
				'zoot-stock-admin': r('./js-src/zoot-stock-admin.js'),
				'zoot-stock-front': r('./js-src/zoot-stock-front.js'),
				'zoot-stock-login': r('./js-src/zoot-stock-login.js'),
			},
			output: {
				entryFileNames: 'js/[name].min.js',
				assetFileNames: (assetInfo) => {
					const name =
						typeof assetInfo.name === 'string'
							? assetInfo.name
							: Array.isArray(assetInfo.names) && assetInfo.names[0]
								? assetInfo.names[0]
								: '';
					if (name && name.endsWith('.css')) {
						return 'css/' + name.replace(/\.css$/, '.min.css');
					}
					return 'assets/' + (name || 'asset[extname]');
				},
			},
		},
	},
});
