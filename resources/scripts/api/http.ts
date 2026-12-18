import axios, { AxiosError, AxiosHeaders, AxiosInstance, CanceledError } from 'axios';
import { store } from '@/state';
import { getPreviewToken } from '@/lib/subuserPreviewStorage';
import { clearPrefetched, takePrefetched, waitForPageData } from '@/api/prefetch';

const http: AxiosInstance = axios.create({
    withCredentials: true,
    timeout: 20000,
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
});

let sessionRequests = new AbortController();
let transition: Promise<void> | undefined;
const activeRequests = new Set<Promise<void>>();

export const getHttpSessionSignal = () => sessionRequests.signal;

export const resetHttpSession = () => {
    clearPrefetched();
    sessionRequests.abort();
    sessionRequests = new AbortController();
};

export const withHttpSessionTransition = async <T>(callback: () => Promise<T>): Promise<T> => {
    if (transition) throw new Error('A session transition is already in progress.');
    let resume!: () => void;
    transition = new Promise<void>((resolve) => {
        resume = resolve;
    });
    let timeout: ReturnType<typeof setTimeout> | undefined;
    try {
        const drained = await Promise.race([
            Promise.all([...activeRequests]).then(() => true),
            new Promise<false>((resolve) => {
                timeout = setTimeout(() => resolve(false), 500);
            }),
        ]);
        clearTimeout(timeout);
        if (!drained) resetHttpSession();
        return await callback();
    } finally {
        clearTimeout(timeout);
        transition = undefined;
        resume();
    }
};

const isBackgroundRequest = (url?: string): boolean =>
    url?.endsWith('/resources') === true ||
    url?.endsWith('/resources/history') === true ||
    url?.endsWith('/subuser-preview/heartbeat') === true ||
    url?.endsWith('/alerts') === true ||
    url?.includes('/api/client/alerts/') === true;

http.interceptors.request.use((req) => {
    const sessionSignal = sessionRequests.signal;
    req.signal = req.signal ? AbortSignal.any([sessionSignal, req.signal as AbortSignal]) : sessionSignal;
    const adapter = axios.getAdapter(req.adapter ?? http.defaults.adapter);
    req.adapter = async (config) => {
        const changesSession =
            config.url === '/sanctum/csrf-cookie' ||
            (config.method === 'post' && /^\/auth\/(?:logout|login(?:\/.*)?)$/.test(config.url || ''));
        if (transition && !changesSession) await transition;
        if (sessionSignal.aborted) throw new CanceledError('Session changed before the request was sent.');
        let finish!: () => void;
        const done = new Promise<void>((resolve) => {
            finish = resolve;
        });
        activeRequests.add(done);
        try {
            const reusable =
                (config.method ?? 'get') === 'get' &&
                !config.headers?.has('X-Subuser-Preview') &&
                config.url !== '/api/client/page-data';
            if (reusable) await waitForPageData(config.url);
            const prefetched = reusable ? await takePrefetched(http.getUri(config))?.catch(() => undefined) : undefined;
            if (prefetched && prefetched.status >= 200 && prefetched.status < 500) {
                const response = {
                    data: prefetched.body,
                    status: prefetched.status,
                    statusText: '',
                    headers: new AxiosHeaders(prefetched.headers),
                    config,
                    request: {},
                };
                const accepted = config.validateStatus ? config.validateStatus(response.status) : true;
                if (!accepted) {
                    throw new AxiosError(
                        `Request failed with status code ${response.status}`,
                        AxiosError.ERR_BAD_REQUEST,
                        config,
                        response.request,
                        response,
                    );
                }
                return response;
            }
            return await adapter(config);
        } finally {
            activeRequests.delete(done);
            finish();
        }
    };
    const previewToken = getPreviewToken();
    if (previewToken && req.url?.startsWith('/api/client')) {
        req.headers.set('X-Subuser-Preview', previewToken);
    }

    if (!isBackgroundRequest(req.url)) {
        store.getActions().progress.startContinuous();
    }

    return req;
});

http.interceptors.response.use(
    (resp) => {
        if (!isBackgroundRequest(resp.config?.url ?? resp.request?.url)) {
            store.getActions().progress.setComplete();
        }

        return resp;
    },
    (error) => {
        if (!isBackgroundRequest(error.config?.url ?? error.request?.url)) {
            store.getActions().progress.setComplete();
        }

        if (error.response?.status === 401 && !window.location.pathname.startsWith('/auth')) {
            window.location.href = '/auth/login';
        }

        throw error;
    },
);

export default http;

/**
 * Converts an error into a human readable response. Mostly just a generic helper to
 * make sure we display the message from the server back to the user if we can.
 */
export function httpErrorToHuman(error: any): string {
    if (error.response && error.response.data) {
        let { data } = error.response;

        // Some non-JSON requests can still return the error as a JSON block. In those cases, attempt
        // to parse it into JSON so we can display an actual error.
        if (typeof data === 'string') {
            try {
                data = JSON.parse(data);
            } catch {
                // do nothing, bad json
            }
        }

        if (data.errors && data.errors[0] && data.errors[0].detail) {
            return data.errors[0].detail;
        }

        // Errors from agent directory, mostly just for file uploads.
        if (data.error && typeof data.error === 'string') {
            return data.error;
        }
    }

    return error.message;
}

export interface FractalResponseData {
    object: string;
    attributes: {
        [k: string]: any;
        relationships?: Record<string, FractalResponseData | FractalResponseList | null | undefined>;
    };
}

export interface FractalResponseList {
    object: 'list';
    data: FractalResponseData[];
}

export interface FractalPaginatedResponse extends FractalResponseList {
    meta: {
        pagination: {
            total: number;
            count: number;
            per_page: number;
            current_page: number;
            total_pages: number;
        };
    };
}

export interface PaginatedResult<T> {
    items: T[];
    pagination: PaginationDataSet;
}

export interface PaginationDataSet {
    total: number;
    count: number;
    perPage: number;
    currentPage: number;
    totalPages: number;
}

export function getPaginationSet(data: any): PaginationDataSet {
    return {
        total: data.total,
        count: data.count,
        perPage: data.per_page,
        currentPage: data.current_page,
        totalPages: data.total_pages,
    };
}

type QueryBuilderFilterValue = string | number | boolean | null;

export interface QueryBuilderParams<FilterKeys extends string = string, SortKeys extends string = string> {
    page?: number;
    filters?: {
        [K in FilterKeys]?: QueryBuilderFilterValue | Readonly<QueryBuilderFilterValue[]>;
    };
    sorts?: {
        [K in SortKeys]?: -1 | 0 | 1 | 'asc' | 'desc' | null;
    };
}

/**
 * Helper function that parses a data object provided and builds query parameters
 * for the Laravel Query Builder package automatically. This will apply sorts and
 * filters deterministically based on the provided values.
 */
export const withQueryBuilderParams = (data?: QueryBuilderParams): Record<string, unknown> => {
    if (!data) return {};

    const filters = Object.keys(data.filters || {}).reduce(
        (obj, key) => {
            const value = data.filters?.[key];

            return !value || value === '' ? obj : { ...obj, [`filter[${key}]`]: value };
        },
        {} as NonNullable<QueryBuilderParams['filters']>,
    );

    const sorts = Object.keys(data.sorts || {}).reduce((arr, key) => {
        const value = data.sorts?.[key];
        if (!value || !['asc', 'desc', 1, -1].includes(value)) {
            return arr;
        }

        return [...arr, (value === -1 || value === 'desc' ? '-' : '') + key];
    }, [] as string[]);

    return {
        ...filters,
        sort: !sorts.length ? undefined : sorts.join(','),
        page: data.page,
    };
};
