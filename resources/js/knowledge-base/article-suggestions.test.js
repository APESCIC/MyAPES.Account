import assert from 'node:assert/strict';
import test from 'node:test';
import { shouldSuggestArticles } from './article-suggestions.js';

test('suggestions wait for at least three characters', () => {
    assert.equal(shouldSuggestArticles('ab'), false);
    assert.equal(shouldSuggestArticles('abc'), true);
});