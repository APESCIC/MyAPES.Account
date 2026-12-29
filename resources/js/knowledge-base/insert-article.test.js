import assert from 'node:assert/strict';
import test from 'node:test';
import { buildArticleLinkHtml } from './insert-article.js';

test('buildArticleLinkHtml escapes unsafe characters', () => {
    const html = buildArticleLinkHtml('Help <script>', 'https://example.test/a"b');
    assert.equal(html, '<a href="https://example.test/a&quot;b">Help &lt;script></a>');
});