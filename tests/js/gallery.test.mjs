import test from 'node:test'
import assert from 'node:assert/strict'
import { SWIPE_THRESHOLD, stepPhoto, swipeDirection } from '../../resources/js/lib/gallery.ts'

test('stepPhoto moves forward and wraps around at the end', () => {
  assert.equal(stepPhoto(0, 1, 3), 1)
  assert.equal(stepPhoto(2, 1, 3), 0)
})

test('stepPhoto moves backward and wraps around at the start', () => {
  assert.equal(stepPhoto(1, -1, 3), 0)
  assert.equal(stepPhoto(0, -1, 3), 2)
})

test('stepPhoto keeps a single photo or an empty gallery at zero', () => {
  assert.equal(stepPhoto(0, 1, 1), 0)
  assert.equal(stepPhoto(0, -1, 1), 0)
  assert.equal(stepPhoto(0, 1, 0), 0)
})

test('stepPhoto normalizes an index outside the gallery', () => {
  assert.equal(stepPhoto(5, 1, 3), 0)
  assert.equal(stepPhoto(5, -1, 3), 1)
})

test('swipeDirection returns next on left swipe and previous on right swipe', () => {
  assert.equal(swipeDirection(-SWIPE_THRESHOLD, 10), 1)
  assert.equal(swipeDirection(SWIPE_THRESHOLD, -10), -1)
})

test('swipeDirection ignores short, vertical and diagonal gestures', () => {
  assert.equal(swipeDirection(-(SWIPE_THRESHOLD - 1), 0), 0)
  assert.equal(swipeDirection(0, 120), 0)
  assert.equal(swipeDirection(-60, 80), 0)
  assert.equal(swipeDirection(-60, 60), 0)
})
