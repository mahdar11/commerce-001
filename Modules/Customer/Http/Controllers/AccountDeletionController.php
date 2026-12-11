<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Notifications\ConfirmAccountDeletion;
use Modules\Customer\Infrastructure\Services\AccountDeletion;

/**
 * Hapus akun (NFR-10): minta link lewat email, buka link, tekan tombol hapus, lalu akun nonaktif
 * selama masa tunggu dan masih bisa dibatalkan. Membuka link saja
 * tidak menghapus apa pun, karena pemindai email sering membuka link otomatis. AccountCannotBeDeleted
 * dipetakan ke error "account" oleh CustomerServiceProvider.
 */
final class AccountDeletionController
{
    public function __construct(private readonly AccountDeletion $deletion) {}

    public function show(Request $request): Response
    {
        $customer = $this->customer($request);

        return Inertia::render('Customer/Account/Delete', [
            'email' => $customer->email,
            'blockers' => $this->deletion->blockers($customer->id),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = $this->customer($request);
        $this->deletion->sendConfirmation($customer);

        return to_route('customer.account-deletion.show')->with(
            'flash.success',
            "Link konfirmasi sudah dikirim ke {$customer->email}. Link berlaku ".ConfirmAccountDeletion::VALID_MINUTES.' menit.',
        );
    }

    /** Dijaga auth:web + signed. */
    public function confirm(Request $request, string $customer, string $hash): Response
    {
        $current = $this->ownerOfLink($request, $customer, $hash);

        return Inertia::render('Customer/Account/DeleteConfirm', [
            'email' => $current->email,
            'blockers' => $this->deletion->blockers($current->id),
            // URL bertanda tangan yang sama, dikirim ulang dengan method DELETE.
            'action' => $request->getRequestUri(),
        ]);
    }

    /** Dijaga auth:web + signed. Hanya guard web yang keluar: sesi admin di peramban ini tetap utuh. */
    public function destroy(Request $request, string $customer, string $hash): RedirectResponse
    {
        $scheduled = $this->deletion->schedule($this->ownerOfLink($request, $customer, $hash)->id);

        Auth::guard('web')->logout();
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return to_route('customer.login')->with(
            'flash.success',
            "Akun Anda dinonaktifkan dan akan dihapus pada {$scheduled->deletionDate()}. Masuk sebelum itu bila ingin membatalkan.",
        );
    }

    /** Satu-satunya halaman untuk akun dalam masa tunggu (HoldAccountPendingDeletion). */
    public function pending(Request $request): Response|RedirectResponse
    {
        $customer = $this->customer($request);
        if ($customer->deletion_scheduled_at === null) {
            return to_route('customer.account');
        }

        return Inertia::render('Customer/Account/DeletionPending', [
            'email' => $customer->email,
            'scheduled_at' => $customer->deletion_scheduled_at->toIso8601String(),
        ]);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $cancelled = $this->deletion->cancel($this->customer($request)->id);
        $redirect = to_route('customer.account');

        return $cancelled ? $redirect->with('flash.success', 'Penghapusan dibatalkan. Akun Anda aktif kembali.') : $redirect;
    }

    /** Link hanya berlaku untuk akun yang sedang login dan email saat link dibuat. */
    private function ownerOfLink(Request $request, string $ulid, string $hash): Customer
    {
        $customer = $this->customer($request);
        abort_unless(hash_equals($customer->ulid, $ulid) && hash_equals(sha1($customer->email), $hash), 403);

        return $customer;
    }

    private function customer(Request $request): Customer
    {
        $customer = $request->user('web');
        abort_unless($customer instanceof Customer, 403);

        return $customer;
    }
}
