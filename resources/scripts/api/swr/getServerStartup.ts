import useSWR, { SWRConfiguration, SWRResponse } from 'swr';
import http, { FractalResponseList } from '@/api/http';
import { rawDataToServerEggVariable } from '@/api/transformers';
import { ServerEggVariable } from '@/api/server/types';

interface Response {
    invocation: string;
    variables: ServerEggVariable[];
    dockerImages: Record<string, string>;
    isCustomImage?: boolean;
}

export default (
    uuid: string,
    initialData?: Response | null,
    config?: SWRConfiguration<Response>,
): SWRResponse<Response> =>
    useSWR(
        [uuid, '/startup'],
        async (): Promise<Response> => {
            const { data } = await http.get(`/api/client/servers/${uuid}/startup`);

            const variables = ((data as FractalResponseList).data || []).map(rawDataToServerEggVariable);

            return {
                variables,
                invocation: data.meta.startup_command,
                dockerImages: data.meta.docker_images || {},
                isCustomImage: data.meta.docker_image_is_custom,
            };
        },
        { fallbackData: initialData || undefined, revalidateOnMount: true, errorRetryCount: 3, ...(config || {}) },
    );
