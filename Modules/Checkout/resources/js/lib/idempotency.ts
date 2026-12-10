/**
 * Idempotency-Key untuk POST /api/v1/checkout (FSD §3). Kunci yang sama dipakai ulang selama isi
 * pesanan tidak berubah, sehingga klik ganda atau kirim ulang setelah koneksi putus tidak membuat
 * order kedua. Isi berubah berarti pesanan baru, jadi kuncinya baru.
 */
export class IdempotencyKeys {
    private fingerprint: string | null = null;
    private key: string | null = null;

    constructor(private readonly generate: () => string = () => crypto.randomUUID()) {}

    keyFor(body: Record<string, unknown>): string {
        const fingerprint = JSON.stringify(Object.keys(body).sort().map((name) => [name, body[name]]));

        if (this.key === null || fingerprint !== this.fingerprint) {
            this.fingerprint = fingerprint;
            this.key = this.generate();
        }

        return this.key;
    }
}
