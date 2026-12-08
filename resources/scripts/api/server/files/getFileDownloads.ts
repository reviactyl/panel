import http from '@/api/http';

export interface FileDownload {
    identifier: string;
    progress: number;
}

type DownloadResponse = FileDownload | { Identifier: string; Progress: number };

export default (uuid: string): Promise<FileDownload[]> =>
    http
        .get<{ downloads: DownloadResponse[] }>(`/api/client/servers/${uuid}/files/pull`)
        .then(({ data }) =>
            (data.downloads || []).map((download) =>
                'Identifier' in download ? { identifier: download.Identifier, progress: download.Progress } : download,
            ),
        );
