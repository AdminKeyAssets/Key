const mix = require('laravel-mix');

mix.js('resources/js/admin.js', 'public/js').vue({ version: 2 })
    .version();
