import { test } from 'node:test'
import assert from 'node:assert/strict'
import sizes from '../settings/image-sizes.js'

const { deviceSizes, imageSizes, optimizerWidth } = sizes
const allowed = [...imageSizes, ...deviceSizes]

test('an entry cover cap between configured sizes never sends an invalid optimizer request', () => {
    assert.equal(optimizerWidth(1920, 1280), 1200)
    assert.equal(optimizerWidth(828, 1280), 828)
    assert.equal(optimizerWidth(1920, 640), 640)
    assert.equal(optimizerWidth(1920, 1), Math.min(...allowed))
})

test('preserves all supported sizes and stays inside the cap when a smaller variant exists', () => {
    for (const width of allowed) {
        assert.equal(optimizerWidth(width), width)
        for (const cap of [32, 500, 640, 1280, 1920]) {
            const expected = Math.max(...allowed.filter(w => w <= width && w <= cap))
            assert.equal(optimizerWidth(width, cap), expected)
        }
    }
})
