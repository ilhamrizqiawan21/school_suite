/** Keep same-application requests inside the installation's URL prefix. */
export function appUrl(path: string): string {
    const base = typeof document === 'undefined' ? ''
        : document.querySelector<HTMLMetaElement>('meta[name="app-base-path"]')?.content?.replace(/\/+$/, '') ?? '';
    if (!base || !path.startsWith('/') || path.startsWith('//')
        || path === base || path.startsWith(`${base}/`) || path.startsWith(`${base}?`) || path.startsWith(`${base}#`)) return path;

    return `${base}${path}`;
}
