import { beforeEach, describe, expect, it, vi } from 'vitest';
import http from '@/api/http';
import getFileDownloads from './getFileDownloads';

vi.mock('@/api/http', () => ({ default: { get: vi.fn() } }));

beforeEach(() => vi.mocked(http.get).mockReset());

describe('getFileDownloads', () => {
    it('normalizes the real Agent response so active downloads can be matched by identifier', async () => {
        vi.mocked(http.get).mockResolvedValue({
            data: {
                downloads: [
                    { Identifier: 'first', Progress: 0.25, Status: 'downloading' },
                    { Identifier: 'second', Progress: 0.75, Status: 'downloading' },
                ],
            },
        });

        await expect(getFileDownloads('server-uuid')).resolves.toEqual([
            { identifier: 'first', progress: 0.25 },
            { identifier: 'second', progress: 0.75 },
        ]);
        expect(http.get).toHaveBeenCalledWith('/api/client/servers/server-uuid/files/pull');
    });

    it('preserves lowercase responses', async () => {
        const downloads = [{ identifier: 'first', progress: 0.5 }];
        vi.mocked(http.get).mockResolvedValue({ data: { downloads } });
        await expect(getFileDownloads('server-uuid')).resolves.toEqual(downloads);
    });

    it('returns no downloads when the Agent omits an empty list', async () => {
        vi.mocked(http.get).mockResolvedValue({ data: {} });
        await expect(getFileDownloads('server-uuid')).resolves.toEqual([]);
    });
});
