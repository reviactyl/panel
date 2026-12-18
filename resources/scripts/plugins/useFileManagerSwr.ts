import { getHttpSessionSignal } from '@/api/http';
import { getPreviewToken } from '@/lib/subuserPreviewStorage';
import { isRecyclePath } from '@/components/server/files/recyclePaths';
import useSWR from 'swr';
import loadDirectory, { FileObject } from '@/api/server/files/loadDirectory';
import { cleanDirectoryPath } from '@/helpers';
import { ServerContext } from '@/state/server';

export const getDirectorySwrKey = (uuid: string, directory: string): string => `${uuid}:files:${directory}`;

let prepared:
    | { serverId: string; uuid: string; session: AbortSignal; expires: number; request: Promise<FileObject[]> }
    | undefined;

const matches = (uuid: string) =>
    prepared?.uuid === uuid &&
    prepared.session === getHttpSessionSignal() &&
    prepared.expires > Date.now() &&
    !getPreviewToken();

export const prepareRootDirectory = (serverId: string, uuid: string) => {
    if (getPreviewToken() || matches(uuid)) return;
    const request = loadDirectory(uuid, '/');
    const candidate = { serverId, uuid, session: getHttpSessionSignal(), expires: Infinity, request };
    prepared = candidate;
    const discard = () => {
        if (prepared === candidate) prepared = undefined;
    };
    void request.then(() => {
        candidate.expires = Date.now() + 1500;
        setTimeout(discard, 1500);
    }, discard);
};

export const waitForPreparedRootDirectory = (serverId: string) =>
    prepared?.serverId === serverId && matches(prepared.uuid) ? prepared.request : undefined;

export const readDirectory = (uuid: string, directory: string) => {
    if (isRecyclePath(directory)) return Promise.resolve([]);
    if (directory === '/' && prepared && matches(uuid)) {
        const { request } = prepared;
        prepared = undefined;
        return request;
    }
    return loadDirectory(uuid, directory);
};

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const directory = ServerContext.useStoreState((state) => state.files.directory);

    return useSWR<FileObject[]>(
        getDirectorySwrKey(uuid, directory),
        () => readDirectory(uuid, cleanDirectoryPath(directory)),
        {
            focusThrottleInterval: 30000,
            revalidateOnMount: false,
            refreshInterval: 0,
            errorRetryCount: 2,
        },
    );
};
