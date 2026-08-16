const TOKEN = import.meta.env.VITE_API_TOKEN ?? '';

async function request(method, path, body = null) {
    const res = await fetch(`/api${path}`, {
        method,
        headers: {
            'Content-Type': 'application/json',
            'X-API-Token': TOKEN,
        },
        body: body ? JSON.stringify(body) : null,
    });

    if (!res.ok) {
        const err = await res.json().catch(() => ({ error: res.statusText }));
        throw new Error(err.error ?? 'Request failed');
    }

    const ct = res.headers.get('content-type') ?? '';
    return ct.includes('application/json') ? res.json() : res.blob();
}

export const api = {
    getClusters: (params = {}) =>
        request('GET', '/clusters?' + new URLSearchParams(params)),

    getCluster: (id) => request('GET', `/clusters/${id}`),

    archiveCluster: (clusterId) =>
        request('POST', `/clusters/${clusterId}/archive`),

    rescoreClusters: () => request('POST', '/clusters/rescore'),

    getScoringInfo: () => request('GET', '/scoring/info'),

    getTagProposals: (params = {}) =>
        request('GET', '/tag-proposals?' + new URLSearchParams(params)),

    promoteTagProposal: (id) => request('POST', `/tag-proposals/${id}/promote`),

    generateLinkedIn: (clusterId) =>
        request('POST', `/clusters/${clusterId}/generate/linkedin`),

    generateArticle: (clusterId) =>
        request('POST', `/clusters/${clusterId}/generate/article`),

    getReports: (params = {}) =>
        request('GET', '/reports?' + new URLSearchParams(params)),

    getReport: (id) => request('GET', `/reports/${id}`),

    getGenerators: () => request('GET', '/reports/generators'),

    ingestReport: (data) => request('POST', '/reports/ingest', data),

    deleteReport: (id) => request('DELETE', `/reports/${id}`),

    approveReport: (id) => request('POST', `/reports/${id}/approve`),

    archiveReport: (id) => request('POST', `/reports/${id}/archive`),

    unarchiveReport: (id) => request('POST', `/reports/${id}/unarchive`),

    getPublications: (params = {}) =>
        request('GET', '/publications?' + new URLSearchParams(params)),

    updatePublication: (id, data) =>
        request('PATCH', `/publications/${id}`, data),

    exportPublication: (id) => request('GET', `/publications/${id}/export`),

    archivePublication: (id) => request('POST', `/publications/${id}/archive`),

    unarchivePublication: (id) => request('POST', `/publications/${id}/unarchive`),
};
