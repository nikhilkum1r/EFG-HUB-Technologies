<?php

namespace App\Services\Ledger;

use DomainException;

/** A posting the ledger refuses. The message is safe to show to staff. */
class LedgerException extends DomainException {}
