<?php

declare(strict_types=1);

namespace Modules\SharedKernel\Domain\Exceptions;

use DomainException;

/** Gambar unggahan ditolak (threat model T11). Pesannya aman ditampilkan ke admin. */
class UnsafeImage extends DomainException {}
