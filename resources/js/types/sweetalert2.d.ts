// Build ESM tanpa CSS bawaan yang disuntikkan; tipenya sama dengan paket utama.
declare module 'sweetalert2/dist/sweetalert2.esm.js' {
    import Swal from 'sweetalert2';

    export default Swal;
}
