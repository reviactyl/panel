<style>
    #initial-page { color:rgb(var(--color-100)); background:rgb(var(--color-950)); position:fixed; inset:0; overflow:auto; font: 15px/1.5 var(--font-family); }
    #initial-page * { box-sizing:border-box; }
    #initial-page main { max-width: 75rem; margin:auto; padding: 1rem; }
    #initial-page nav { display:flex; gap:.75rem 1.5rem; flex-wrap:wrap; padding-block:1rem; border-bottom:1px solid rgb(var(--color-800)); }
    #initial-page a { color:inherit; text-decoration:none; font-weight:500; }
    #initial-page a:hover { text-decoration:underline; }
    #initial-page h1 { font-size:1.75rem; font-weight:600; margin:1.5rem 0 1rem; overflow-wrap:anywhere; }
    #initial-page section > * { display:block; background:rgb(var(--color-900)); border:1px solid rgb(var(--color-800)); border-radius:var(--radius); padding:1rem; margin-bottom:.5rem; overflow-wrap:anywhere; }
    #initial-page pre { font: 12px/1.5 monospace; white-space:pre-wrap; margin-top:0; }
    @media (min-width:1024px) {
        #initial-page main { padding-inline-start:17rem; max-width:90rem; }
        #initial-page nav { position:fixed; inset:0 auto 0 0; width:15rem; flex-direction:column; background:rgb(var(--color-900)); padding:2rem 1.5rem; }
    }
    #initial-page:not([hidden]) ~ #app { visibility:hidden; }
</style>
<div id="initial-page" hidden>
    <main>
        <nav></nav>
        <h1></h1>
        <section></section>
    </main>
</div>
<script>
    (function () {
        const page = document.getElementById('initial-page');
        const embedded = document.getElementById('reviactyl-initial-responses');
        if (!embedded || !window.__REVIACTYL_PREFETCH__ || !window.PanelUser || window.PanelConfiguration?.isUnderMaintenance) return;
        const path = location.pathname.replace(/\/+$/, '') || '/';
        const data = JSON.parse(embedded.textContent);
        const read = prefix => JSON.parse(data[Object.keys(data).find(key => key.startsWith(prefix))] || 'null');
        const languages = read('/locales/locale.json');
        if (!languages) return;
        const current = Object.values(languages)[0];
        const routes = current?.routes;
        const fallback = languages.en?.routes;
        if (!fallback) return;
        const labels = {};
        for (const group of ['index', 'account', 'server']) {
            labels[group] = { ...fallback[group], ...routes?.[group] };
        }
        const nav = page.querySelector('nav');
        const list = page.querySelector('section');
        const add = (parent, text, href) => {
            const element = document.createElement(href ? 'a' : 'div');
            if (href) element.href = href;
            element.textContent = text;
            parent.append(element);
        };
        add(nav, labels.index.dashboard, '/');
        add(nav, labels.account.overview, '/account');
        let title;
        if (path === '/') {
            try {
                if (localStorage.getItem(window.PanelUser.uuid + ':show_all_servers') === 'true') return;
            } catch { return; }
            const servers = read('/api/client?')?.data;
            if (!servers?.length) return;
            title = labels.index.dashboard;
            for (const { attributes: server } of servers) {
                add(list, server.name, '/server/' + encodeURIComponent(server.identifier));
            }
        } else if (/^\/account(?:\/(?:api|passkeys|ssh|activity))?$/.test(path)) {
            title = window.PanelUser.username;
            for (const key of ['api', 'passkeys', 'ssh', 'activity']) add(list, labels.account[key], '/account/' + key);
        } else {
            const match = path.match(/^\/server\/([^/]+)(?:\/([^/]+))?$/);
            if (!match) return;
            const base = '/server/' + match[1];
            const server = read('/api/client/servers/' + match[1] + '?include=');
            if (!server || server.attributes.status || server.attributes.is_transferring || server.attributes.is_node_under_maintenance) return;
            const screen = match[2] || 'console';
            if (!Object.prototype.hasOwnProperty.call(labels.server, screen)) return;
            const can = permission => server.meta?.is_server_owner || server.meta?.user_permissions?.some(p => p === '*' || p === permission);
            add(nav, labels.server.console, base);
            if (can('file.read')) add(nav, labels.server.files, base + '/files');
            title = server.attributes.name + ' · ' + labels.server[screen];
            if ((screen === 'schedules' && can('schedule.read')) || (screen === 'backups' && can('backup.read'))) {
                const rows = read('/api/client/servers/' + server.attributes.uuid + '/' + screen + '?')?.data;
                const namespace = 'server/' + screen;
                const key = 'no-' + screen;
                const empty = current?.[namespace]?.[key] || languages.en?.[namespace]?.[key];
                if (rows?.length === 0 && empty) add(list, empty);
                for (const { attributes: row } of rows || []) {
                    add(list, row.name, screen === 'schedules' ? base + '/schedules/' + encodeURIComponent(row.id) : null);
                }
            } else if (screen === 'settings' && can('file.sftp') && server.attributes.sftp_details) {
                const { ip, port } = server.attributes.sftp_details;
                const host = ip.includes(':') && !ip.startsWith('[') ? '[' + ip + ']' : ip;
                add(list, 'sftp://' + host + ':' + port);
                add(list, window.PanelUser.username + '.' + server.attributes.__deprecated_uuid_short);
            } else if (screen === 'network' && can('allocation.read')) {
                for (const { attributes: allocation } of server.attributes.relationships?.allocations?.data || []) {
                    add(list, (allocation.ip_alias || allocation.ip) + ':' + allocation.port);
                }
            } else if (screen === 'startup' && can('startup.read')) {
                for (const { attributes: variable } of server.attributes.relationships?.variables?.data || []) {
                    add(list, variable.name);
                }
            } else if (screen === 'files' && !location.hash && can('file.read')) {
                const files = read('/api/client/servers/' + match[1] + '/files/list?')?.data;
                const empty = current?.['server/files']?.empty || languages.en?.['server/files']?.empty;
                if (files?.length === 0 && empty) add(list, empty);
                for (const { attributes: file } of files || []) {
                    const hash = '#/' + encodeURIComponent(file.name);
                    const edit = can('file.read-content') && file.mimetype?.startsWith('text/');
                    add(list, file.name, !file.is_file ? base + '/files' + hash : edit ? base + '/files/edit' + hash : null);
                }
            } else if (screen === 'console') {
                const lines = read('/api/client/servers/' + server.attributes.uuid + '/websocket')?.data?.console_preview;
                if (lines?.length) {
                    const output = document.createElement('pre');
                    output.textContent = lines.join('\n').replace(/\x1b\[[0-9;]*m/g, '');
                    list.append(output);
                }
            }
        }
        if (!list.childElementCount) return;
        page.querySelector('h1').textContent = title;
        page.hidden = false;
        window.addEventListener('hashchange', () => page.remove(), { once: true });
    })();
</script>
