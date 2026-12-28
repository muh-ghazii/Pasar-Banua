<?php

namespace App\Exceptions;

use RuntimeException;

/** Midtrans tidak dapat dihubungi atau menolak permintaan. */
class PaymentGatewayException extends RuntimeException {}
