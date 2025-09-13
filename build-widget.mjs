#!/usr/bin/env node

import { build } from 'vite';
import { resolve } from 'path';
import { fileURLToPath } from 'url';
import { dirname } from 'path';
import fs from 'fs';
import crypto from 'crypto';

const __filename = fileURLToPath(import.meta.url);
const __dirname = dirname(__filename);

const WIDGET_DIR = resolve(__dirname, 'resources/js/widget');
const OUTPUT_DIR = resolve(__dirname, 'public/widget');

console.log('🚀 Building NoteTaker Widget...');

// Clean output directory
if (fs.existsSync(OUTPUT_DIR)) {
    fs.rmSync(OUTPUT_DIR, { recursive: true });
}
fs.mkdirSync(OUTPUT_DIR, { recursive: true });

// Build configuration
const buildConfig = {
    root: WIDGET_DIR,
    build: {
        outDir: OUTPUT_DIR,
        emptyOutDir: true,
        lib: {
            entry: resolve(WIDGET_DIR, 'main.ts'),
            name: 'NoteTakerWidget',
            fileName: (format) => `widget.${format}.js`,
            formats: ['iife', 'es']
        },
        rollupOptions: {
            output: {
                assetFileNames: (assetInfo) => {
                    const info = assetInfo.name.split('.');
                    const ext = info[info.length - 1];
                    if (/png|jpe?g|svg|gif|tiff|bmp|ico/i.test(ext)) {
                        return `assets/images/[name].[hash][extname]`;
                    }
                    if (/css/i.test(ext)) {
                        return `assets/[name].[hash][extname]`;
                    }
                    return `assets/[name].[hash][extname]`;
                }
            }
        },
        minify: 'terser',
        terserOptions: {
            compress: {
                drop_console: true,
                drop_debugger: true
            }
        },
        sourcemap: false,
        target: 'es2015'
    },
    define: {
        'process.env.NODE_ENV': '"production"'
    }
};

try {
    // Build the widget
    await build(buildConfig);
    
    // Generate asset manifest
    const manifest = generateAssetManifest(OUTPUT_DIR);
    fs.writeFileSync(
        resolve(OUTPUT_DIR, 'manifest.json'),
        JSON.stringify(manifest, null, 2)
    );
    
    // Generate widget loader script
    generateLoaderScript(OUTPUT_DIR, manifest);
    
    // Generate integrity hashes
    generateIntegrityHashes(OUTPUT_DIR);
    
    console.log('✅ Widget build completed successfully!');
    console.log(`📦 Output directory: ${OUTPUT_DIR}`);
    console.log('📋 Generated files:');
    
    const files = fs.readdirSync(OUTPUT_DIR, { recursive: true });
    files.forEach(file => {
        if (typeof file === 'string') {
            const stats = fs.statSync(resolve(OUTPUT_DIR, file));
            if (stats.isFile()) {
                const size = (stats.size / 1024).toFixed(2);
                console.log(`   - ${file} (${size} KB)`);
            }
        }
    });
    
} catch (error) {
    console.error('❌ Build failed:', error);
    process.exit(1);
}

function generateAssetManifest(outputDir) {
    const manifest = {
        version: process.env.npm_package_version || '1.0.0',
        buildTime: new Date().toISOString(),
        assets: {}
    };
    
    const files = fs.readdirSync(outputDir, { recursive: true });
    
    files.forEach(file => {
        if (typeof file === 'string') {
            const fullPath = resolve(outputDir, file);
            const stats = fs.statSync(fullPath);
            
            if (stats.isFile() && !file.endsWith('.json')) {
                const content = fs.readFileSync(fullPath);
                const hash = crypto.createHash('sha256').update(content).digest('hex').substring(0, 8);
                
                manifest.assets[file] = {
                    size: stats.size,
                    hash,
                    integrity: `sha256-${crypto.createHash('sha256').update(content).digest('base64')}`
                };
            }
        }
    });
    
    return manifest;
}

function generateLoaderScript(outputDir, manifest) {
    const loaderScript = `
(function() {
    'use strict';
    
    var WIDGET_BASE_URL = window.NOTETAKER_WIDGET_URL || '/widget';
    var MANIFEST = ${JSON.stringify(manifest, null, 2)};
    
    function loadWidget(siteId, config) {
        config = config || {};
        
        // Prevent multiple instances
        if (window.NoteTakerWidgetLoaded) {
            console.warn('NoteTaker Widget already loaded');
            return;
        }
        
        window.NoteTakerWidgetLoaded = true;
        
        // Load CSS
        var cssFile = Object.keys(MANIFEST.assets).find(f => f.endsWith('.css'));
        if (cssFile) {
            var link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = WIDGET_BASE_URL + '/assets/' + cssFile;
            link.integrity = MANIFEST.assets[cssFile].integrity;
            link.crossOrigin = 'anonymous';
            document.head.appendChild(link);
        }
        
        // Load JavaScript
        var jsFile = Object.keys(MANIFEST.assets).find(f => f.includes('widget.iife.js'));
        if (jsFile) {
            var script = document.createElement('script');
            script.src = WIDGET_BASE_URL + '/assets/' + jsFile;
            script.integrity = MANIFEST.assets[jsFile].integrity;
            script.crossOrigin = 'anonymous';
            script.onload = function() {
                if (window.NoteTakerWidget) {
                    window.NoteTakerWidget.init(siteId, config);
                }
            };
            document.head.appendChild(script);
        }
    }
    
    // Auto-initialize if data attributes are present
    document.addEventListener('DOMContentLoaded', function() {
        var script = document.querySelector('script[data-notetaker-site-id]');
        if (script) {
            var siteId = script.getAttribute('data-notetaker-site-id');
            var config = {};
            
            // Parse config from data attributes
            ['theme', 'position', 'language', 'primary-color'].forEach(function(attr) {
                var value = script.getAttribute('data-notetaker-' + attr);
                if (value) {
                    config[attr.replace('-', '_')] = value;
                }
            });
            
            loadWidget(siteId, config);
        }
    });
    
    // Expose global function
    window.NoteTakerWidget = window.NoteTakerWidget || {};
    window.NoteTakerWidget.load = loadWidget;
})();
`;
    
    fs.writeFileSync(resolve(outputDir, 'loader.js'), loaderScript.trim());
}

function generateIntegrityHashes(outputDir) {
    const hashes = {};
    const files = fs.readdirSync(outputDir, { recursive: true });
    
    files.forEach(file => {
        if (typeof file === 'string') {
            const fullPath = resolve(outputDir, file);
            const stats = fs.statSync(fullPath);
            
            if (stats.isFile() && (file.endsWith('.js') || file.endsWith('.css'))) {
                const content = fs.readFileSync(fullPath);
                const hash = crypto.createHash('sha256').update(content).digest('base64');
                hashes[file] = `sha256-${hash}`;
            }
        }
    });
    
    fs.writeFileSync(
        resolve(outputDir, 'integrity.json'),
        JSON.stringify(hashes, null, 2)
    );
}
