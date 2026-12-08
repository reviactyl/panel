import { describe, expect, it } from 'vitest';
import { encodePathSegments, hashToPath } from './helpers';

describe('hashToPath', () => {
    it.each(['#/logs/%', '#/logs/%2', '#/logs/%GG', '#/logs/%E0%A4%A'])(
        'recovers malformed fragment %s to the root directory',
        (hash) => {
            expect(hashToPath(hash)).toBe('/');
        },
    );

    it.each(['', '#/'])('opens the root directory for %s', (hash) => {
        expect(hashToPath(hash)).toBe('/');
    });

    it.each(['/logs/100%', '/logs/%25', '/logs/%2F', '/logs/café #1'])(
        'decodes encoded path %s exactly once',
        (path) => {
            expect(hashToPath(`#${encodePathSegments(path)}`)).toBe(path);
        },
    );
});
