import { useDeepCompareMemo } from '@/plugins/useDeepCompareMemo';
import { ServerContext } from '@/state/server';
import { useStoreState } from '@/state/hooks';

type Context = string | string[] | (string | number | null | object)[];

function getSWRKey(context: Context, prefix: string | null): string {
    const key = (Array.isArray(context) ? context : [context]).map((value) => JSON.stringify(value)).join(':');

    if (!key.trim().length) {
        throw new Error('Must provide a valid context key to "useSWRKey".');
    }

    return `swr::${prefix ? `${prefix}:` : ''}${key.trim()}`;
}

function useSWRKey(context: Context, prefix: string | null = null): string {
    return useDeepCompareMemo(() => getSWRKey(context, prefix), [context, prefix]);
}

const getUserSWRKey = (context: Context, uuid?: string) => getSWRKey(context, `user:${uuid}`);

function useServerSWRKey(context: Context): string {
    const uuid = ServerContext.useStoreState((state) => state.server.data?.uuid);

    return useSWRKey(context, `server:${uuid}`);
}

function useUserSWRKey(context: Context): string {
    const uuid = useStoreState((state) => state.user.data?.uuid);

    return useDeepCompareMemo(() => getUserSWRKey(context, uuid), [context, uuid]);
}

export default useSWRKey;
export { getUserSWRKey, useServerSWRKey, useUserSWRKey };
