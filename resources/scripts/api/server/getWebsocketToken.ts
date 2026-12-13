import http from '@/api/http';

interface Response {
    token: string;
    socket: string;
    consolePreview?: string[];
}

export default (server: string): Promise<Response> => {
    return new Promise((resolve, reject) => {
        http.get(`/api/client/servers/${server}/websocket`)
            .then(({ data }) =>
                resolve({
                    token: data.data.token,
                    socket: data.data.socket,
                    consolePreview: data.data.console_preview,
                }),
            )
            .catch(reject);
    });
};
