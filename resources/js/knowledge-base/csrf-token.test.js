import assert from 'node:assert/strict';
import test from 'node:test';
import { readCsrfToken } from './csrf-token.js';

test('readCsrfToken prefers the csrf meta tag', () => {
  const doc = {
    querySelector: (selector) => {
      if (selector === 'meta[name="csrf-token"]') {
        return { getAttribute: () => 'meta-token' };
      }

      return null;
    },
    cookie: '',
  };

  assert.equal(readCsrfToken(doc), 'meta-token');
});

test('readCsrfToken falls back to the XSRF-TOKEN cookie', () => {
  const doc = {
    querySelector: () => null,
    cookie: 'XSRF-TOKEN=cookie%20token',
  };

  assert.equal(readCsrfToken(doc), 'cookie token');
});