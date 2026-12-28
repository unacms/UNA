// Run in a clean, matching UNA checkout on the operator's trusted build host.
// Reads a bounded manifest on stdin. No template uploads or listening socket.
'use strict'

const crypto = require('node:crypto')
const { execFileSync } = require('node:child_process')
const path = require('node:path')

const utility = /^(?:(?:sm|md|lg|xl|2xl|dark|rtl|ltr|hover|focus|focus-visible|disabled|active|group-hover|motion-safe|motion-reduce):){0,4}!?-?[a-z][a-z0-9-]*(?:\.[0-9]+)?(?:\/[0-9]+)?$/

async function main () {
  const chunks = []
  let bytes = 0
  for await (const chunk of process.stdin) {
    bytes += chunk.length
    if (bytes > 128 * 1024) throw new Error('Manifest too large')
    chunks.push(chunk)
  }
  const manifest = JSON.parse(Buffer.concat(chunks).toString('utf8'))
  const names = manifest?.utilities
  if (manifest?.format !== 1 || !Array.isArray(names) || !names.length || names.length > 1024 ||
      !names.every(name => typeof name === 'string' && name.length <= 96 && utility.test(name))) {
    throw new Error('Invalid utility manifest')
  }

  // Use the same CLI, content scan and minification as build:tailwind-min.
  const pkg = require.resolve('tailwindcss/package.json')
  const cli = path.resolve(path.dirname(pkg), require(pkg).bin.tailwindcss)
  const css = execFileSync(process.execPath, [
    cli, '-i', 'template/css/tailwind.css', '-c', 'scripts/tailwind-compiler.config.js', '--minify'
  ], {
    cwd: path.resolve(__dirname, '..'),
    env: { ...process.env, NODE_ENV: 'production' },
    input: JSON.stringify([...new Set(names)]),
    encoding: 'utf8',
    maxBuffer: 4 * 1024 * 1024,
    timeout: 60000
  })
  if (!css.trim()) throw new Error('Empty stylesheet')
  const sha256 = crypto.createHash('sha256').update(css).digest('hex')
  process.stdout.write(JSON.stringify({ format: 1, sha256, css }) + '\n')
}

main().catch(() => {
  console.error('Tailwind compilation failed. Check the utility manifest and the builder checkout.')
  process.exitCode = 1
})
