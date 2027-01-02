// Day.js and the plugins needed by time labels and forms. Each language stays
// separate so the preloader can include just the viewer's locale.
import { cpSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { rollup } from 'rollup';
import commonjs from '@rollup/plugin-commonjs';
import resolve from '@rollup/plugin-node-resolve';
import { minify } from 'uglify-js';

const dir = 'plugins_public/dayjs';
mkdirSync(dir, { recursive: true });
cpSync('node_modules/dayjs/LICENSE', dir + '/LICENSE');
cpSync('node_modules/dayjs/locale', dir + '/locale', {
    recursive: true,
    filter: file => !file.endsWith('.ts'),
});
const source = file => readFileSync('node_modules/dayjs/' + file, 'utf8');
const head = [source('dayjs.min.js')];
const globals = { 'chart.js': 'Chart', dayjs: 'dayjs' };
for (const plugin of ['relativeTime', 'utc', 'localizedFormat', 'weekOfYear', 'weekYear', 'isoWeek', 'advancedFormat', 'preParsePostFormat']) {
    const name = 'dayjs_plugin_' + plugin;
    const file = 'plugin/' + plugin + '.js';
    head.push(source(file), 'dayjs.extend(' + name + ')');
    globals['dayjs/' + file] = name;
}
writeFileSync(dir + '/dayjs.min.js', head.join(';\n') + ';\n');

// The adapter shares the preloaded instance. Its custom parser and quarter
// arithmetic are only needed on pages using charts.
const adapter = await rollup({
    input: 'node_modules/chartjs-adapter-dayjs-4/dist/chartjs-adapter-dayjs-4.esm.js',
    external: Object.keys(globals),
    plugins: [resolve({ browser: true }), commonjs()],
});
const { output } = await adapter.generate({ format: 'iife', globals });
await adapter.close();
const result = minify(output[0].code);
if (result.error)
    throw result.error;
writeFileSync('plugins_public/chartjs-adapter-dayjs.min.js', result.code + '\n');
