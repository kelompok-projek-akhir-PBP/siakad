import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig( ({ mode }) => {
	const env = loadEnv(mode, process.cwd(), '');
	const host = env.SERVER_HOST || 'localhost';

	return {
	    plugins: [
	        laravel({
	            input: ['resources/css/app.css', 'resources/js/app.js'],
	            refresh: true,
	            fonts: [
	                bunny('Instrument Sans', {
	                    weights: [400, 500, 600],
	                    optimizedFallbacks: false,
	                }),
	            ],
	        }),
	        tailwindcss(),
	    ],
	    server: {
	    	host: host,
	    	cors: true,
	    	origin: env.SERVER_HOST ? `http://${env.SERVER_HOST}:5173` : undefined,
	    	hmr: {
	    		host: host,
	    	},
	        watch: {
	            ignored: ['**/storage/framework/views/**'],
	        },
	    },
	};
});
