/**
 * Nama komponen Inertia berbentuk `<Modul>/<Path>`, mis. `Identity/Auth/AdminLogin`.
 * Halaman tiap modul hidup di `Modules/<Modul>/resources/js/pages/<Path>.svelte`.
 */
export function pageModulePath(name: string): string {
    const [moduleName, ...segments] = name.split('/');

    if (!moduleName || segments.length === 0) {
        throw new Error(`Nama halaman tidak valid: "${name}"`);
    }

    return `../../Modules/${moduleName}/resources/js/pages/${segments.join('/')}.svelte`;
}
