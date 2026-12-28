// Loaded by the build worker only. The parent checks the manifest and supplies
// literal class names on stdin. Never accept a remote path or plugin.
const base = require('../tailwind.config.js')
const names = JSON.parse(require('node:fs').readFileSync(0, 'utf8'))

module.exports = { ...base, safelist: [...base.safelist, ...names] }
